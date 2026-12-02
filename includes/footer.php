<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand footer-brand" href="index.php">
                <span class="brand-mark">SP</span>
                <span class="brand-name">StudentPerks <b>KG</b></span>
            </a>
            <p class="footer-copy">Making student benefits easier to find, understand, and claim.</p>
        </div>
        <div>
            <h2>Explore</h2>
            <a href="benefits.php">All benefits</a>
            <a href="benefits.php?category=software">Software &amp; tools</a>
            <a href="benefits.php?category=courses">Courses</a>
            <a href="benefits.php?category=programs">Scholarships &amp; events</a>
        </div>
        <div>
            <h2>StudentPerks</h2>
            <a href="about.php">About us</a>
            <a href="login.php">Sign in</a>
            <a href="register.php">Create account</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> StudentPerks KG</span>
        <span>Built for students in Kyrgyzstan</span>
    </div>
</footer>
<?php if (function_exists('current_user') && current_user() !== null && isset($pdo)) { require __DIR__ . '/onboarding_modal.php'; } ?>
<script src="assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
