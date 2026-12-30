<?php
/**
 * Home page: banner, welcome text, departments and latest news.
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

attempt_remember_login($conn);

$settings = get_all_settings($conn);
$page_title = 'Home';

$departments = [];
$result = mysqli_query($conn, 'SELECT * FROM departments ORDER BY name ASC');
while ($row = mysqli_fetch_assoc($result)) {
    $departments[] = $row;
}

$latest_news = [];
$result = mysqli_query($conn, "SELECT * FROM news WHERE status = 'Published' ORDER BY publish_date DESC LIMIT 3");
while ($row = mysqli_fetch_assoc($result)) {
    $latest_news[] = $row;
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="content">

    <div class="banner">
        <h1><?php echo e($settings['banner_title'] ?? 'Welcome'); ?></h1>
        <p><?php echo e($settings['banner_text'] ?? ''); ?></p>
    </div>

    <div class="card">
        <h2>Our Departments</h2>
        <div class="dept-grid">
            <?php foreach ($departments as $dept): ?>
                <div class="card">
                    <span class="code"><?php echo e($dept['code']); ?></span>
                    <h3><?php echo e($dept['name']); ?></h3>
                    <p style="color:var(--muted);margin:0;"><?php echo e($dept['description']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h2>Latest News</h2>
        <div class="news-list">
            <?php if (empty($latest_news)): ?>
                <p class="empty-state">No news has been published yet.</p>
            <?php endif; ?>
            <?php foreach ($latest_news as $item): ?>
                <div class="news-item">
                    <span class="category-badge"><?php echo e($item['category']); ?></span>
                    <strong><a href="<?php echo BASE_URL; ?>news.php?id=<?php echo (int)$item['id']; ?>"><?php echo e($item['title']); ?></a></strong>
                    <p class="news-meta"><?php echo e(date('F j, Y', strtotime($item['publish_date']))); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <p style="margin-top:12px;"><a href="<?php echo BASE_URL; ?>news.php">View all news &rarr;</a></p>
    </div>

</div>
<?php include 'includes/footer.php'; ?>
