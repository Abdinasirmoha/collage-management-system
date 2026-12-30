<?php
/**
 * Public site footer. Expects $conn and $settings (from header.php) to exist.
 */
if (!isset($settings)) {
    $settings = get_all_settings($conn);
}
?>
</div><!-- /.page-layout -->
</div><!-- /.container -->

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <p><?php echo e($settings['footer_text'] ?? ''); ?></p>
        </div>
        <div>
            <p>
                <?php echo e($settings['address'] ?? ''); ?> |
                <?php echo e($settings['phone'] ?? ''); ?> |
                <a href="mailto:<?php echo e($settings['email'] ?? ''); ?>"><?php echo e($settings['email'] ?? ''); ?></a>
            </p>
        </div>
    </div>
</footer>

<script src="<?php echo BASE_URL; ?>js/main.js"></script>
</body>
</html>
