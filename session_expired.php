<?php
/**
 * Shown after enforce_session_timeout() ends an inactive session.
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

send_no_cache_headers();
$page_title = 'Session Expired';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Session Expired - College Management System</title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-box expired-box">
        <div class="icon">&#9201;</div>
        <h1>Session Expired</h1>
        <p>You were logged out automatically after a period of inactivity, to keep your account safe.</p>
        <a class="btn btn-primary" href="<?php echo BASE_URL; ?>login.php">Login Again</a>
    </div>
</div>
</body>
</html>
