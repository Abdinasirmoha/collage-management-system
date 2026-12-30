<?php
/**
 * Called by JavaScript when the user clicks "Stay logged in" on the
 * expiry warning. Resets the inactivity timer and replies with JSON.
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

header('Content-Type: application/json');

if (is_logged_in()) {
    $_SESSION['last_activity'] = time();
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false]);
}
