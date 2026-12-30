<?php
/**
 * Database settings, base URL and the shared mysqli connection.
 * Every other file includes this one first.
 */

// --- Database settings ---------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'college_management_db');

// --- Site base URL (used to build links and redirects) -------------------
define('BASE_URL', '/college_management_system/');

// Upload folder for profile pictures, relative to the project root.
define('UPLOAD_DIR', __DIR__ . '/../uploads/profiles/');
define('UPLOAD_URL', BASE_URL . 'uploads/profiles/');

// Open one shared connection using mysqli procedural style.
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    // A plain message is enough here; detailed errors must not reach visitors.
    die('Database connection failed. Please make sure MySQL is running in XAMPP.');
}

mysqli_set_charset($conn, 'utf8mb4');
