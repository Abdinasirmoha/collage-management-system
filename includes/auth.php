<?php
/**
 * Session, login, logout, remember-me and session-expiry logic.
 * This file must be included after config/connection.php and includes/functions.php.
 */

// Start the session once, with safe cookie settings, before any output.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Tells whether a user is currently logged in.
 * return bool true when a user id is stored in the session
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Returns the logged in user's basic details from the session.
 * return array|null the session user data, or null when nobody is logged in
 */
function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'user_type' => $_SESSION['user_type'],
        'first_name' => $_SESSION['first_name'],
        'last_name' => $_SESSION['last_name'],
        'profile_picture' => $_SESSION['profile_picture'],
    ];
}

/**
 * Sends the visitor to the login page when nobody is logged in.
 */
function require_login() {
    if (!is_logged_in()) {
        redirect(BASE_URL . 'login.php');
    }
}

/**
 * Stops the page for any user whose type is not in the allowed list.
 * param string|array $roles one role name or a list of allowed role names
 */
function require_role($roles) {
    require_login();
    $roles = (array)$roles;
    if (!in_array($_SESSION['user_type'], $roles, true)) {
        http_response_code(403);
        die('Access denied. Your account does not have permission to view this page.');
    }
}

/**
 * Sends headers that stop the browser from caching a protected page,
 * so the Back button cannot show it again after logout.
 */
function send_no_cache_headers() {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/**
 * Removes the saved remember-me token for a user from the database.
 * param mysqli $conn database connection
 * param int $user_id the user whose token is removed
 */
function clear_remember_token_in_db($conn, $user_id) {
    $stmt = mysqli_prepare($conn, 'UPDATE users SET remember_token_hash = NULL, remember_expires = NULL WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Creates a new random remember-me token, saves only its hash, and
 * sends the raw token to the browser in a 30 day HttpOnly cookie.
 * param mysqli $conn database connection
 * param int $user_id the user to remember
 */
function set_remember_cookie($conn, $user_id) {
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $expires_at = date('Y-m-d H:i:s', time() + 30 * 24 * 60 * 60);

    $stmt = mysqli_prepare($conn, 'UPDATE users SET remember_token_hash = ?, remember_expires = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'ssi', $hash, $expires_at, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    setcookie('remember_token', $token, [
        'expires' => time() + 30 * 24 * 60 * 60,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Starts a logged-in session for a user row fetched from the users table.
 * Regenerates the session id to protect against session fixation.
 * param mysqli $conn database connection
 * param array $user a row from the users table
 * param bool $remember whether to also set a remember-me cookie
 */
function login_user($conn, $user, $remember) {
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['profile_picture'] = $user['profile_picture'];
    $_SESSION['last_activity'] = time();

    // A harmless marker cookie: if this survives but the session data is
    // gone, the session was garbage collected and must count as expired.
    setcookie('cms_logged_in', '1', [
        'expires' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if ($remember) {
        set_remember_cookie($conn, $user['id']);
    }
}

/**
 * Logs a visitor back in automatically from a valid remember-me cookie.
 * Only runs when there is no active session and no expiry marker cookie,
 * so a session that just expired is never silently restored.
 * param mysqli $conn database connection
 */
function attempt_remember_login($conn) {
    if (is_logged_in() || isset($_COOKIE['cms_logged_in']) || empty($_COOKIE['remember_token'])) {
        return;
    }

    $token = $_COOKIE['remember_token'];
    $hash = hash('sha256', $token);

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE remember_token_hash = ? AND remember_expires > NOW() AND user_status = 'Active' LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $hash);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($user) {
        login_user($conn, $user, true);
    } else {
        setcookie('remember_token', '', ['expires' => time() - 3600, 'path' => '/']);
    }
}

/**
 * Clears everything that keeps a user logged in: session data and cookies.
 * Used both by a normal logout and by a forced session expiry.
 * param mysqli $conn database connection
 */
function destroy_login_state($conn) {
    $user_id = $_SESSION['user_id'] ?? null;
    if ($user_id) {
        clear_remember_token_in_db($conn, $user_id);
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();

    setcookie('cms_logged_in', '', ['expires' => time() - 3600, 'path' => '/']);
    setcookie('remember_token', '', ['expires' => time() - 3600, 'path' => '/']);
}

/**
 * Checks the 5 minute (configurable) inactivity timeout on every
 * dashboard request and sends an expired session to session_expired.php.
 * param mysqli $conn database connection
 */
function enforce_session_timeout($conn) {
    $timeout_minutes = (int) get_setting($conn, 'session_timeout_minutes', 5);
    $timeout_seconds = max(1, $timeout_minutes) * 60;

    if (isset($_SESSION['user_id'])) {
        if (time() - $_SESSION['last_activity'] > $timeout_seconds) {
            destroy_login_state($conn);
            redirect(BASE_URL . 'session_expired.php');
        }
        $_SESSION['last_activity'] = time();
        return;
    }

    // No active session, but the marker cookie is still there: it expired
    // between requests (for example the session file was garbage collected).
    if (isset($_COOKIE['cms_logged_in'])) {
        destroy_login_state($conn);
        redirect(BASE_URL . 'session_expired.php');
    }
}
