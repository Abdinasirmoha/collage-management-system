<?php
/**
 * Public site header: <head>, top header bar and horizontal navigation.
 * Expects $conn to exist and $page_title to be set by the including page.
 */
$settings = get_all_settings($conn);
$current_script = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($page_title ?? 'Home'); ?> - <?php echo e($settings['site_name'] ?? 'College Management System'); ?></title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <div>
            <h1 class="site-title"><?php echo e($settings['site_name'] ?? 'College'); ?></h1>
            <p class="site-slogan"><?php echo e($settings['site_slogan'] ?? ''); ?></p>
        </div>
        <div class="header-actions">
            <?php if (is_logged_in()): ?>
                <a class="link-plain" href="<?php echo BASE_URL; ?>dashboard/index.php">Dashboard</a>
                <a href="<?php echo BASE_URL; ?>logout.php">Logout</a>
            <?php else: ?>
                <a class="link-plain" href="<?php echo BASE_URL; ?>login.php">Login</a>
                <a href="<?php echo BASE_URL; ?>register.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<nav class="main-nav">
    <div class="container">
        <button type="button" class="nav-toggle">&#9776; Menu</button>
        <ul>
            <?php foreach (get_menu_pages($conn) as $page): ?>
                <?php
                    $url = build_page_url($page);
                    $is_active = (basename(parse_url($url, PHP_URL_PATH)) === $current_script);
                ?>
                <li><a href="<?php echo e($url); ?>" class="<?php echo $is_active ? 'active' : ''; ?>"><?php echo e($page['title']); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>

<div class="container">
<div class="page-layout">
