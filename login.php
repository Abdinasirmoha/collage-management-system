<?php
/**
 * Login page: checks the password, starts the session and, when asked,
 * sets a Remember Me cookie.
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

send_no_cache_headers();
attempt_remember_login($conn);

if (is_logged_in()) {
    redirect(BASE_URL . 'dashboard/index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Your form session expired. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember_me']);

        if ($username === '' || $password === '') {
            $error = 'Please enter your username and password.';
        } else {
            $stmt = mysqli_prepare($conn, 'SELECT * FROM users WHERE username = ? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 's', $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$user || !password_verify($password, $user['password'])) {
                // Same message for an unknown username or a wrong password.
                $error = 'Incorrect username or password.';
            } elseif ($user['user_status'] !== 'Active') {
                $error = 'Your account is waiting for Admin approval. Please try again later.';
            } else {
                login_user($conn, $user, $remember);
                set_flash('success', 'Welcome back, ' . $user['first_name'] . '!');
                redirect(BASE_URL . 'dashboard/index.php');
            }
        }
    }
}

$csrf_token = generate_csrf_token();
$flash = get_flash();
$page_title = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - College Management System</title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-box">
        <h1>Login</h1>
        <p class="auth-sub">College Management System</p>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo e($flash['type']); ?>"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required value="<?php echo e($username); ?>" autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="form-group checkbox-row">
                <input type="checkbox" id="remember_me" name="remember_me" value="1">
                <label for="remember_me" style="margin:0;font-weight:normal;">Remember Me</label>
            </div>

            <button type="submit" class="btn btn-primary">Submit</button>
        </form>

        <p class="auth-links">
            <a href="register.php">Sign Up</a> | <a href="forgot_password.php">Forgot Password?</a>
        </p>

        <div class="demo-note">
            <strong>Demo accounts:</strong><br>
            Admin: admin / Admin@123<br>
            Teacher: teacher / Teacher@123<br>
            Student: student / Student@123
        </div>

        <p class="auth-links"><a href="<?php echo BASE_URL; ?>index.php">&larr; Back to Home</a></p>
    </div>
</div>
</body>
</html>
