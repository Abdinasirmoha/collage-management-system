<?php
/**
 * Shared helper functions used across the whole website.
 * Keeping shared logic here avoids repeating code in every page.
 */

/**
 * Escapes a string for safe HTML output.
 * param string|null $value the raw value
 * return string safe to print inside HTML
 */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Reads one setting value from the settings table.
 * param mysqli $conn database connection
 * param string $key setting_key to look up
 * param string $default value returned when the key is missing
 * return string the setting value
 */
function get_setting($conn, $key, $default = '') {
    $stmt = mysqli_prepare($conn, 'SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $row ? $row['setting_value'] : $default;
}

/**
 * Reads all settings as one key => value array, for pages that need several.
 * param mysqli $conn database connection
 * return array associative array of settings
 */
function get_all_settings($conn) {
    $settings = [];
    $result = mysqli_query($conn, 'SELECT setting_key, setting_value FROM settings');
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

/**
 * Creates (once per session) and returns the CSRF token for forms.
 * return string the token to place in a hidden form field
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Checks a submitted CSRF token against the one stored in the session.
 * param string|null $token the token submitted by the form
 * return bool true when the token matches
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sends the browser to another page and stops the script.
 * param string $url the destination, relative to the site root
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * Stores a one-time message in the session to show after a redirect.
 * param string $type "success" or "error"
 * param string $message the text to show
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Reads and clears the flash message, if any.
 * return array|null ['type'=>..., 'message'=>...] or null when there is none
 */
function get_flash() {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Checks that a name only has letters, spaces, apostrophes and hyphens.
 * param string $name the value to check
 * return bool true when valid
 */
function is_valid_name($name) {
    return (bool) preg_match("/^[A-Za-z' -]{2,50}$/", $name);
}

/**
 * Checks that a username is 4-20 letters, numbers or underscores.
 * param string $username the value to check
 * return bool true when valid
 */
function is_valid_username($username) {
    return (bool) preg_match('/^[A-Za-z0-9_]{4,20}$/', $username);
}

/**
 * Checks password strength: 8+ chars, at least one uppercase, lowercase and digit.
 * param string $password the value to check
 * return bool true when valid
 */
function is_valid_password($password) {
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

/**
 * Checks a value is a syntactically valid email address.
 * param string $email the value to check
 * return bool true when valid
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Checks a phone number: 7-15 digits, optional leading plus sign.
 * param string $phone the value to check
 * return bool true when valid
 */
function is_valid_phone($phone) {
    return (bool) preg_match('/^\+?[0-9]{7,15}$/', $phone);
}

/**
 * Works out the next AUTO_INCREMENT value for a table, for display only.
 * The real id always comes from the database when the row is inserted.
 * param mysqli $conn database connection
 * param string $table table name (must be a known, trusted value)
 * return int the next expected id
 */
function get_next_auto_id($conn, $table) {
    $allowed = ['users', 'departments', 'teachers', 'students', 'courses', 'marks', 'news', 'pages', 'settings'];
    if (!in_array($table, $allowed, true)) {
        return 1;
    }
    $result = mysqli_query($conn, "SHOW TABLE STATUS LIKE '" . $table . "'");
    $row = mysqli_fetch_assoc($result);
    return $row ? (int)$row['Auto_increment'] : 1;
}

/**
 * Calculates the pagination offset from the current page number.
 * param int $page the current page (1-based)
 * param int $per_page rows shown on each page
 * return int the SQL OFFSET value
 */
function get_pagination_offset($page, $per_page) {
    $page = max(1, (int)$page);
    return ($page - 1) * $per_page;
}

/**
 * Builds the page-number links for a simple pager.
 * param int $current_page the active page
 * param int $total_rows how many rows match in total
 * param int $per_page rows shown on each page
 * return int total number of pages (at least 1)
 */
function get_total_pages($total_rows, $per_page) {
    return max(1, (int)ceil($total_rows / $per_page));
}

/**
 * Turns total marks into a letter grade.
 * param float $total marks out of 100
 * return string letter grade A, B, C, D or F
 */
function calculate_grade($total) {
    if ($total >= 90) return 'A';
    if ($total >= 80) return 'B';
    if ($total >= 70) return 'C';
    if ($total >= 60) return 'D';
    return 'F';
}

/**
 * Validates the common fields shared by the registration form and the
 * admin's user form, including username/email uniqueness in the database.
 * param mysqli $conn database connection
 * param array $data posted form values
 * param array $allowed_types user types this form is allowed to set
 * param int|null $exclude_id current row id to ignore on an edit, or null when adding
 * param bool $require_password whether a password must be supplied
 * return array field_name => error_message for every invalid field
 */
function validate_user_fields($conn, $data, $allowed_types, $exclude_id = null, $require_password = true) {
    $errors = [];

    if (!is_valid_name($data['first_name'] ?? '')) {
        $errors['first_name'] = 'First name must be 2-50 letters, spaces, apostrophes or hyphens.';
    }
    if (!is_valid_name($data['last_name'] ?? '')) {
        $errors['last_name'] = 'Last name must be 2-50 letters, spaces, apostrophes or hyphens.';
    }
    if (!in_array($data['sex'] ?? '', ['Male', 'Female'], true)) {
        $errors['sex'] = 'Please select a sex.';
    }

    if (!is_valid_username($data['username'] ?? '')) {
        $errors['username'] = 'Username must be 4-20 letters, numbers or underscores.';
    } else {
        $sql = 'SELECT id FROM users WHERE username = ?' . ($exclude_id ? ' AND id != ?' : '');
        $stmt = mysqli_prepare($conn, $sql);
        if ($exclude_id) {
            mysqli_stmt_bind_param($stmt, 'si', $data['username'], $exclude_id);
        } else {
            mysqli_stmt_bind_param($stmt, 's', $data['username']);
        }
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $errors['username'] = 'This username is already taken.';
        }
        mysqli_stmt_close($stmt);
    }

    if ($require_password || !empty($data['password'])) {
        if (!is_valid_password($data['password'] ?? '')) {
            $errors['password'] = 'Password must be at least 8 characters with an uppercase letter, a lowercase letter and a number.';
        } elseif (($data['password'] ?? '') !== ($data['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }
    }

    if (!is_valid_phone($data['phone'] ?? '')) {
        $errors['phone'] = 'Phone must be 7-15 digits, optionally starting with +.';
    }

    if (!is_valid_email($data['email'] ?? '')) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $sql = 'SELECT id FROM users WHERE email = ?' . ($exclude_id ? ' AND id != ?' : '');
        $stmt = mysqli_prepare($conn, $sql);
        if ($exclude_id) {
            mysqli_stmt_bind_param($stmt, 'si', $data['email'], $exclude_id);
        } else {
            mysqli_stmt_bind_param($stmt, 's', $data['email']);
        }
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $errors['email'] = 'This email is already registered.';
        }
        mysqli_stmt_close($stmt);
    }

    if (!in_array($data['user_type'] ?? '', $allowed_types, true)) {
        $errors['user_type'] = 'Please select a valid user type.';
    }
    if (!in_array($data['user_status'] ?? '', ['Active', 'Not Active'], true)) {
        $errors['user_status'] = 'Please select a valid status.';
    }

    return $errors;
}

/**
 * Validates and stores an uploaded profile picture under a random name.
 * param array $file one entry from $_FILES
 * return array ['ok'=>bool, 'filename'=>string|null, 'error'=>string|null]
 */
function handle_profile_picture_upload($file) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null, 'error' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'The picture could not be uploaded.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['ok' => false, 'filename' => null, 'error' => 'The picture must be 2 MB or smaller.'];
    }

    $allowed_mimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $image_info = @getimagesize($file['tmp_name']);
    if ($image_info === false || !isset($allowed_mimes[$image_info['mime']])) {
        return ['ok' => false, 'filename' => null, 'error' => 'The picture must be a real JPG, PNG or WEBP image.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $real_mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!isset($allowed_mimes[$real_mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'The picture type could not be verified.'];
    }

    $extension = $allowed_mimes[$real_mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'filename' => null, 'error' => 'The picture could not be saved.'];
    }

    return ['ok' => true, 'filename' => $filename, 'error' => null];
}

/**
 * Builds the URL for a user's profile picture, or a default avatar.
 * param string|null $filename the stored profile_picture value
 * return string a URL ready to put in an <img src="">
 */
function profile_picture_url($filename) {
    if (!empty($filename) && file_exists(UPLOAD_DIR . $filename)) {
        return UPLOAD_URL . $filename;
    }
    return BASE_URL . 'images/default-avatar.svg';
}

/**
 * Reads the published pages that should appear in the horizontal menu.
 * param mysqli $conn database connection
 * return array list of page rows, ordered by sort_order
 */
function get_menu_pages($conn) {
    $pages = [];
    $result = mysqli_query($conn, "SELECT * FROM pages WHERE show_in_menu = 1 AND status = 'Published' ORDER BY sort_order ASC");
    while ($row = mysqli_fetch_assoc($result)) {
        $pages[] = $row;
    }
    return $pages;
}

/**
 * Reads the published pages that should appear in the left sidebar.
 * param mysqli $conn database connection
 * return array list of page rows, ordered by sort_order
 */
function get_sidebar_pages($conn) {
    $pages = [];
    $result = mysqli_query($conn, "SELECT * FROM pages WHERE show_in_sidebar = 1 AND status = 'Published' ORDER BY sort_order ASC");
    while ($row = mysqli_fetch_assoc($result)) {
        $pages[] = $row;
    }
    return $pages;
}

/**
 * Builds the link for one page row: its own link column, or page.php?slug=...
 * param array $page a row from the pages table
 * return string a URL relative to the site root
 */
function build_page_url($page) {
    if (!empty($page['link'])) {
        return BASE_URL . $page['link'];
    }
    return BASE_URL . 'page.php?slug=' . urlencode($page['slug']);
}

/**
 * Builds a "page x of y" set of links that keeps the other query parameters.
 * param int $current_page active page
 * param int $total_pages total number of pages
 * param array $query_params other GET parameters to keep in the links
 * return string ready-to-print HTML for the pager
 */
function render_pagination($current_page, $total_pages, $query_params = []) {
    if ($total_pages <= 1) {
        return '';
    }
    $html = '<div class="pagination">';
    for ($i = 1; $i <= $total_pages; $i++) {
        $params = $query_params;
        $params['page'] = $i;
        $url = '?' . http_build_query($params);
        $active = $i === (int)$current_page ? ' active' : '';
        $html .= '<a class="page-link' . $active . '" href="' . e($url) . '">' . $i . '</a>';
    }
    $html .= '</div>';
    return $html;
}
