<?php
/**
 * Logs the user out: clears the session and all login cookies, then
 * sends them back to the login page with a success message.
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

send_no_cache_headers();

destroy_login_state($conn);

// Start a fresh session only so the flash message can be shown once.
session_start();
set_flash('success', 'You have been logged out successfully.');

redirect(BASE_URL . 'login.php');
