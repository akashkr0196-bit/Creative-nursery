<?php
// Ensure $sys_settings is available
if (!isset($sys_settings)) {
    $settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $sys_settings = $settings_stmt->fetch();
}
?>
    <!-- Playful Wave Border for Footer -->
    <div class="section-wave" style="background-image: url('data:image/svg+xml;utf8,<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; viewBox=&quot;0 0 1440 100&quot; preserveAspectRatio=&quot;none&quot;><path fill=&quot;%230d2c54&quot; d=&quot;M0,48L120,42.7C240,37,480,27,720,32C960,37,1200,59,1320,69.3L1440,80L1440,100L1320,100C1200,100,960,100,720,100C480,100,240,100,120,100L0,100Z&quot;></path></svg>'); background-color: transparent; height: 50px; margin-bottom: -1px;"></div>

    <!-- Footer Section -->
    <footer>
        <div class="container footer-grid">
            <!-- School Brand Column -->
            <div class="footer-brand">
                <h3>
                    <img src="assets/images/logo.png" alt="Creative Nursery Logo" class="footer-logo-img">
                    <?php 
                    $name_parts = explode(' ', isset($sys_settings['school_name']) ? $sys_settings['school_name'] : 'Creative Nursery');
                    $first_word = array_shift($name_parts);
                    $rest_words = implode(' ', $name_parts);
                    echo sanitize($first_word) . ' <span>' . sanitize($rest_words) . '</span>';
                    ?>
                </h3>
                <p>
                    <?php echo isset($sys_settings['about_summary']) ? sanitize(substr($sys_settings['about_summary'], 0, 150)) . '...' : 'Fostering excellence and leadership in a creative educational environment.'; ?>
                </p>
                <div class="social-links">
                    <?php if (!empty($sys_settings['facebook_url'])): ?>
                        <a href="<?php echo sanitize($sys_settings['facebook_url']); ?>" class="social-link" target="_blank" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($sys_settings['twitter_url'])): ?>
                        <a href="<?php echo sanitize($sys_settings['twitter_url']); ?>" class="social-link" target="_blank" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($sys_settings['youtube_url'])): ?>
                        <a href="<?php echo sanitize($sys_settings['youtube_url']); ?>" class="social-link" target="_blank" aria-label="Youtube"><i class="fa-brands fa-youtube"></i></a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Links Column -->
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="academics.php">Academics</a></li>
                    <li><a href="notices.php">Notices</a></li>
                    <li><a href="gallery.php">Gallery</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                </ul>
            </div>

            <!-- Academic Links Column -->
            <div class="footer-col">
                <h4>Information</h4>
                <ul class="footer-links">
                    <li><a href="academics.php#curriculum">Curriculum</a></li>
                    <li><a href="academics.php#facilities">Facilities</a></li>
                    <li><a href="about.php#principal">Principal's Message</a></li>
                    <li><a href="about.php#staff">Staff Directory</a></li>
                    <li><a href="contact.php#enquiry">Online Enquiry</a></li>
                </ul>
            </div>

            <!-- Contact Details Column -->
            <div class="footer-col">
                <h4>Contact Us</h4>
                <div class="footer-contact-item">
                    <i class="fa-solid fa-location-dot"></i>
                    <span><?php echo isset($sys_settings['school_address']) ? sanitize($sys_settings['school_address']) : '123 Education Lane, Creative Valley, CA 90210'; ?></span>
                </div>
                <div class="footer-contact-item">
                    <i class="fa-solid fa-phone"></i>
                    <span><?php echo isset($sys_settings['school_phone']) ? sanitize($sys_settings['school_phone']) : '+1 (555) 019-2834'; ?></span>
                </div>
                <div class="footer-contact-item">
                    <i class="fa-solid fa-envelope"></i>
                    <span><?php echo isset($sys_settings['school_email']) ? sanitize($sys_settings['school_email']) : 'info@creativebanta.edu'; ?></span>
                </div>
            </div>
        </div>

        <div class="container footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?>. All Rights Reserved.</p>
            <div class="footer-bottom-links">
                <a href="privacy-policy.php">Privacy Policy</a> | 
                <a href="terms.php">Terms & Conditions</a> | 
                <a href="admin/login.php">Staff Login</a>
            </div>
        </div>
    </footer>

    <!-- Main JavaScript file -->
    <script src="assets/js/main.js"></script>
</body>
</html>
