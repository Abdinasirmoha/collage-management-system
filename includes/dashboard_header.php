<?php
/**
 * Dashboard layout header: sidebar menu and top bar.
 * Expects $conn, require_login()/require_role() and enforce_session_timeout()
 * to have already run, and $page_title to be set by the including page.
 */
$user = current_user();
$current_script = basename($_SERVER['PHP_SELF']);
$timeout_minutes = (int) get_setting($conn, 'session_timeout_minutes', 5);

// Each menu item: label, file, and which roles may see it.
$menu_items = [
    ['label' => 'Dashboard Home', 'file' => 'index.php', 'roles' => ['Admin', 'Teacher', 'Student']],
    ['label' => 'Users', 'file' => 'users.php', 'roles' => ['Admin']],
    ['label' => 'Departments', 'file' => 'departments.php', 'roles' => ['Admin']],
    ['label' => 'Teachers', 'file' => 'teachers.php', 'roles' => ['Admin']],
    ['label' => 'Students', 'file' => 'students.php', 'roles' => ['Admin']],
    ['label' => 'Courses', 'file' => 'courses.php', 'roles' => ['Admin']],
    ['label' => 'Marks', 'file' => 'marks.php', 'roles' => ['Admin', 'Teacher', 'Student']],
    ['label' => 'News', 'file' => 'news.php', 'roles' => ['Admin']],
    ['label' => 'Pages', 'file' => 'pages.php', 'roles' => ['Admin']],
    ['label' => 'Settings', 'file' => 'settings.php', 'roles' => ['Admin']],
    ['label' => 'My Profile', 'file' => 'profile.php', 'roles' => ['Admin', 'Teacher', 'Student']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($page_title ?? 'Dashboard'); ?> - Control Panel</title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
<script>var CMS_SESSION_TIMEOUT_MINUTES = <?php echo (int)$timeout_minutes; ?>;</script>
</head>
<body>

<div class="dash-wrapper">
    <aside class="dash-sidebar">
        <div class="brand">College Management</div>
        <button type="button" class="menu-toggle">&#9776; Menu</button>
        <ul>
            <?php foreach ($menu_items as $item): ?>
                <?php if (in_array($user['user_type'], $item['roles'], true)): ?>
                    <li>
                        <a href="<?php echo BASE_URL; ?>dashboard/<?php echo e($item['file']); ?>"
                           class="<?php echo $current_script === $item['file'] ? 'active' : ''; ?>">
                           <?php echo e($item['label']); ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </aside>

    <div class="dash-main">
        <div class="dash-topbar">
            <h2 style="margin:0;font-size:18px;"><?php echo e($page_title ?? 'Dashboard'); ?></h2>
            <div class="dash-user">
                <img src="<?php echo e(profile_picture_url($user['profile_picture'])); ?>" alt="Profile picture">
                <div>
                    <div class="name"><?php echo e($user['first_name'] . ' ' . $user['last_name']); ?></div>
                    <div class="role"><?php echo e($user['user_type']); ?></div>
                </div>
                <a class="logout-link" href="<?php echo BASE_URL; ?>logout.php">Logout</a>
            </div>
        </div>
        <div class="dash-content">
