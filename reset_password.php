<?php
/**
 * Lets a user set a new password using the one-time link the Admin gave
 * them. The link's token is only ever stored as a hash in the database.
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$user = null;
$error = '';
$done = false;

if ($token !== '') {
    $hash = hash('sha256', $token);
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE reset_token_hash = ? AND reset_expires > NOW() LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $hash);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

if (!$user) {
    $error = 'This reset link is invalid or has expired. Please ask the Admin for a new one.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Your form session expired. Please try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (!is_valid_password($password)) {
            $error = 'Password must be at least 8 characters with an uppercase letter, a lowercase letter and a number.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, reset_requested = 0, reset_token_hash = NULL, reset_expires = NULL, remember_token_hash = NULL, remember_expires = NULL WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $password_hash, $user['id']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $done = true;
        }
    }
}

$csrf_token = generate_csrf_token();
$page_title = 'Reset Password';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password - College Management System</title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-box">
        <h1>Reset Password</h1>

        <?php if ($done): ?>
            <div class="alert alert-success">Your password has been changed. You can now log in with the new password.</div>
            <p class="auth-links"><a href="login.php">Go to Login</a></p>
        <?php elseif ($error && !$user): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
            <p class="auth-links"><a href="forgot_password.php">Request a new link</a></p>
        <?php else: ?>
            <p class="auth-sub">Hello <?php echo e($user['first_name']); ?>, choose a new password.</p>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
            <form method="post" action="reset_password.php?token=<?php echo e($token); ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">
                <input type="hidden" name="token" value="<?php echo e($token); ?>">
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" required minlength="8">
                    <p class="hint">At least 8 characters, with uppercase, lowercase and a number.</p>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary">Save New Password</button>
            </form>
        <?php endif; ?>

        <p class="auth-links"><a href="login.php">&larr; Back to Login</a></p>
    </div>
</div>
</body>
</html>
