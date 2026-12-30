<?php
/**
 * Public site left sidebar, built from the pages table.
 * Expects $conn to already exist.
 */
?>
<aside class="sidebar">
    <h3>Quick Links</h3>
    <ul>
        <?php foreach (get_sidebar_pages($conn) as $page): ?>
            <li><a href="<?php echo e(build_page_url($page)); ?>"><?php echo e($page['title']); ?></a></li>
        <?php endforeach; ?>
    </ul>
</aside>
