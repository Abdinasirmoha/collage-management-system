<?php
/**
 * News page: a list of published news, or one item (news.php?id=3).
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

attempt_remember_login($conn);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$single = null;

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM news WHERE id = ? AND status = 'Published' LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $single = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

$page_title = $single ? $single['title'] : 'News';

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="content">
<?php if ($id > 0): ?>

    <div class="card">
        <?php if ($single): ?>
            <span class="category-badge"><?php echo e($single['category']); ?></span>
            <h1><?php echo e($single['title']); ?></h1>
            <p class="news-meta"><?php echo e(date('F j, Y', strtotime($single['publish_date']))); ?></p>
            <p><?php echo nl2br(e($single['body'])); ?></p>
            <p><a href="<?php echo BASE_URL; ?>news.php">&larr; Back to all news</a></p>
        <?php else: ?>
            <h1>News Item Not Found</h1>
            <p><a href="<?php echo BASE_URL; ?>news.php">&larr; Back to all news</a></p>
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="card">
        <h1>News & Events</h1>
        <div class="news-list">
            <?php
            $result = mysqli_query($conn, "SELECT * FROM news WHERE status = 'Published' ORDER BY publish_date DESC");
            $has_rows = false;
            while ($item = mysqli_fetch_assoc($result)):
                $has_rows = true;
            ?>
                <div class="news-item">
                    <span class="category-badge"><?php echo e($item['category']); ?></span>
                    <strong><a href="<?php echo BASE_URL; ?>news.php?id=<?php echo (int)$item['id']; ?>"><?php echo e($item['title']); ?></a></strong>
                    <p class="news-meta"><?php echo e(date('F j, Y', strtotime($item['publish_date']))); ?></p>
                    <p><?php echo e(mb_strimwidth($item['body'], 0, 180, '...')); ?></p>
                </div>
            <?php endwhile; ?>
            <?php if (!$has_rows): ?>
                <p class="empty-state">No news has been published yet.</p>
            <?php endif; ?>
        </div>
    </div>

<?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
