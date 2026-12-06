<?php
/**
 * Shared Page Footer
 */

declare(strict_types=1);
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <strong>HostelHub</strong> &mdash; Campus Hostel Room Booking &amp; Maintenance Portal
            <p class="footer-meta">ICT353 Software Engineering &bull; Group Eight &bull; Built with PHP 8+, MySQL &amp; Paystack Sandbox</p>
        </div>
        <div class="footer-links">
            <a href="<?= e(app_url('public/index.php')) ?>">Find Hostels</a>
            <?php if (is_logged_in()): ?>
                <a href="<?= e(app_url(dashboard_path_for_role((string) $_SESSION['role']))) ?>">My Dashboard</a>
            <?php else: ?>
                <a href="<?= e(app_url('public/login.php')) ?>">Student / Manager Login</a>
                <a href="<?= e(app_url('public/register.php')) ?>">Create Account</a>
            <?php endif; ?>
        </div>
    </div>
</footer>

<script src="<?= e(app_url('public/js/app.js')) ?>"></script>
</body>
</html>
