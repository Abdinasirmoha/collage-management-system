<?php
/**
 * Forgot password request page. Works without email: it only flags the
 * account so an Admin can approve the reset and hand over a one-time link.
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

attempt_remember_login($conn);

$submitted = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Your form session expired. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($username === '' || $email === '') {
            $error = 'Please enter both your username and email.';
        } else {
            // Flag the request if the account exists; say nothing either way.
            $stmt = mysqli_prepare($conn, 'UPDATE users SET reset_requested = 1 WHERE username = ? AND email = ?');
            mysqli_stmt_bind_param($stmt, 'ss', $username, $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $submitted = true;
        }
    }
}

$csrf_token = generate_csrf_token();
$page_title = 'Forgot Password';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - College Management System</title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-box">
        <h1>Forgot Password</h1>
        <p class="auth-sub">Enter your username and email to request a reset.</p>

        <?php if ($submitted): ?>
            <div class="alert alert-success">
                If an account matches those details, your request has been sent to the Admin.
                You will be given a reset link to use here once it is approved.
            </div>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
            <form method="post" action="forgot_password.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required value="<?php echo e($_POST['username'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required value="<?php echo e($_POST['email'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn btn-primary">Submit Request</button>
            </form>
        <?php endif; ?>

        <p class="auth-links"><a href="login.php">&larr; Back to Login</a></p>
    </div>
</div>
</body>
</html>
