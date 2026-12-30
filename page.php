<?php
/**
 * Shows one published page from the pages table (page.php?slug=about).
 */
require_once 'config/connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

attempt_remember_login($conn);

$slug = $_GET['slug'] ?? '';

$stmt = mysqli_prepare($conn, "SELECT * FROM pages WHERE slug = ? AND status = 'Published' LIMIT 1");
mysqli_stmt_bind_param($stmt, 's', $slug);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$page = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$page_title = $page ? $page['title'] : 'Page Not Found';

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="content">
    <div class="card">
        <?php if ($page): ?>
            <h1><?php echo e($page['title']); ?></h1>
            <div><?php echo $page['content']; // content is written by Admin and may contain simple HTML ?></div>
        <?php else: ?>
            <h1>Page Not Found</h1>
            <p>Sorry, the page you are looking for does not exist.</p>
            <p><a href="<?php echo BASE_URL; ?>index.php">&larr; Back to Home</a></p>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
