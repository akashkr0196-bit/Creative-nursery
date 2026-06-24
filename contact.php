<?php
// Include header
require_once 'includes/header.php';

// Handle enquiry form submission
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_enquiry'])) {
    $honeypot = isset($_POST['honeypot_field']) ? $_POST['honeypot_field'] : '';
    
    if (!empty($honeypot)) {
        // Silently treat as success to fool bots
        $success_msg = "Your message has been sent successfully. We will get back to you shortly!";
    } else {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $subject = sanitize($_POST['subject']);
        $message = sanitize($_POST['message']);

        // Validation
        if (empty($name) || empty($email) || empty($phone) || empty($subject) || empty($message)) {
            $error_msg = "Please fill in all the fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = "Please enter a valid email address.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO enquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'unread')");
                $stmt->execute([$name, $email, $phone, $subject, $message]);
                $success_msg = "Your message has been sent successfully. We will get back to you shortly!";
            } catch (PDOException $e) {
                $error_msg = "There was an error sending your message. Please try again later.";
            }
        }
    }
}
?>

<!-- Page Hero Section -->
<section class="page-hero" style="margin-bottom: 0; border-bottom: none;">
    <div class="container">
        <div class="page-hero-title">
            <h1>Contact Us</h1>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Contact</li>
            </ul>
        </div>
    </div>
</section>

<!-- Wave Separator below Hero -->
<div class="section-wave wave-white-to-light" style="background-color: #0d2c54; height: 50px; margin-top: -2px;"></div>

<!-- Contact Form & Info Grid -->
<section class="welcome-section" style="padding-top: 40px; padding-bottom: 60px; background-color: var(--bg-light);">
    <div class="container contact-grid">
        <!-- Contact Info Card -->
        <div class="contact-info-card" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%); border-radius: var(--border-radius-lg); padding: 40px; box-shadow: var(--shadow-lg);">
            <span class="playful-badge" style="background: rgba(255, 255, 255, 0.15); color: #ffffff;">Get In Touch</span>
            <h3 style="color: #ffffff; font-size: 2rem; margin: 15px 0 20px;">Contact Details</h3>
            <p style="margin-bottom: 35px; color: rgba(255, 255, 255, 0.85); font-size: 0.95rem; line-height: 1.6;">Have questions about admissions, academic programs, or life at our campus? Reach out directly or send us a query using the online form.</p>
            
            <div class="contact-detail-item" style="margin-bottom: 30px; gap: 20px;">
                <div class="contact-detail-icon" style="width: 50px; height: 50px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><i class="fa-solid fa-location-dot" style="color: var(--yellow-color); font-size: 1.25rem;"></i></div>
                <div class="contact-detail-text">
                    <h4 style="color: #ffffff; font-size: 1.1rem; margin-bottom: 6px;">Campus Address</h4>
                    <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.95rem; line-height: 1.5;"><?php echo isset($sys_settings['school_address']) ? sanitize($sys_settings['school_address']) : '123 Education Lane, Creative Valley, CA 90210'; ?></p>
                </div>
            </div>

            <div class="contact-detail-item" style="margin-bottom: 30px; gap: 20px;">
                <div class="contact-detail-icon" style="width: 50px; height: 50px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><i class="fa-solid fa-phone" style="color: var(--green-color); font-size: 1.25rem;"></i></div>
                <div class="contact-detail-text">
                    <h4 style="color: #ffffff; font-size: 1.1rem; margin-bottom: 6px;">Phone Number</h4>
                    <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.95rem; line-height: 1.5;"><a href="tel:<?php echo isset($sys_settings['school_phone']) ? sanitize($sys_settings['school_phone']) : '+1 (555) 019-2834'; ?>" style="color: #ffffff; text-decoration: none; font-weight: bold;"><?php echo isset($sys_settings['school_phone']) ? sanitize($sys_settings['school_phone']) : '+1 (555) 019-2834'; ?></a></p>
                </div>
            </div>

            <div class="contact-detail-item" style="margin-bottom: 30px; gap: 20px;">
                <div class="contact-detail-icon" style="width: 50px; height: 50px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><i class="fa-solid fa-envelope" style="color: var(--pink-color); font-size: 1.25rem;"></i></div>
                <div class="contact-detail-text">
                    <h4 style="color: #ffffff; font-size: 1.1rem; margin-bottom: 6px;">Email Address</h4>
                    <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.95rem; line-height: 1.5;"><a href="mailto:<?php echo isset($sys_settings['school_email']) ? sanitize($sys_settings['school_email']) : 'info@creativebanta.edu'; ?>" style="color: #ffffff; text-decoration: none;"><?php echo isset($sys_settings['school_email']) ? sanitize($sys_settings['school_email']) : 'info@creativebanta.edu'; ?></a></p>
                </div>
            </div>

            <div class="contact-detail-item" style="gap: 20px;">
                <div class="contact-detail-icon" style="width: 50px; height: 50px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;"><i class="fa-solid fa-clock" style="color: var(--yellow-color); font-size: 1.25rem;"></i></div>
                <div class="contact-detail-text">
                    <h4 style="color: #ffffff; font-size: 1.1rem; margin-bottom: 6px;">Administrative Hours</h4>
                    <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.95rem; line-height: 1.5;">Mon - Sat: 8:00 AM - 4:00 PM<br>Sunday: Closed</p>
                </div>
            </div>
        </div>

        <!-- Enquiry Contact Form Card -->
        <div class="contact-form-card" id="enquiry-form" style="border-radius: var(--border-radius-lg); padding: 40px; border: 2px solid var(--border-color); box-shadow: var(--shadow-md);">
            <span class="playful-badge" style="background: rgba(255, 95, 162, 0.1); color: var(--pink-color);">Send Enquiry</span>
            <h3 style="font-size: 2rem; margin: 15px 0 10px; color: var(--primary-color);">Have a Question?</h3>
            <p style="margin-bottom: 30px; font-size: 0.95rem; color: var(--text-muted);">Fill out the form below, and our support team will reply within 24 business hours.</p>

            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success" style="border-radius: var(--border-radius-sm); font-weight: bold;"><i class="fa-solid fa-circle-check"></i> <?php echo $success_msg; ?></div>
            <?php endif; ?>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger" style="border-radius: var(--border-radius-sm); font-weight: bold;"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo $error_msg; ?></div>
            <?php endif; ?>

            <form action="#enquiry-form" method="POST">
                <div class="form-group" style="display:none;">
                    <label for="honeypot_field">Leave this field blank</label>
                    <input type="text" id="honeypot_field" name="honeypot_field" value="" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="contact-name" style="font-weight: 700; color: var(--primary-color); font-size: 0.9rem;">Full Name</label>
                    <input type="text" id="contact-name" name="name" class="form-control" placeholder="Enter Full Name" required style="border-radius: 12px; border: 2px solid var(--border-color); padding: 12px 16px; background-color: var(--bg-white);">
                </div>
                
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="contact-email" style="font-weight: 700; color: var(--primary-color); font-size: 0.9rem;">Email Address</label>
                        <input type="email" id="contact-email" name="email" class="form-control" placeholder="example@mail.com" required style="border-radius: 12px; border: 2px solid var(--border-color); padding: 12px 16px; background-color: var(--bg-white);">
                    </div>
                    <div>
                        <label for="contact-phone" style="font-weight: 700; color: var(--primary-color); font-size: 0.9rem;">Phone Number</label>
                        <input type="tel" id="contact-phone" name="phone" class="form-control" placeholder="Enter Phone Number" required style="border-radius: 12px; border: 2px solid var(--border-color); padding: 12px 16px; background-color: var(--bg-white);">
                    </div>
                </div>

                <div class="form-group">
                    <label for="contact-subject" style="font-weight: 700; color: var(--primary-color); font-size: 0.9rem;">Subject of Inquiry</label>
                    <input type="text" id="contact-subject" name="subject" class="form-control" placeholder="e.g. Admission Enquiry, General Questions" required style="border-radius: 12px; border: 2px solid var(--border-color); padding: 12px 16px; background-color: var(--bg-white);">
                </div>

                <div class="form-group">
                    <label for="contact-message" style="font-weight: 700; color: var(--primary-color); font-size: 0.9rem;">Message Details</label>
                    <textarea id="contact-message" name="message" class="form-control" rows="5" placeholder="Write details of your query here..." required style="border-radius: 12px; border: 2px solid var(--border-color); padding: 12px 16px; background-color: var(--bg-white); font-family: var(--font-body);"></textarea>
                </div>

                <button type="submit" name="submit_enquiry" class="btn btn-apply-admission" style="padding: 12px 32px; font-size: 1rem; border: none; cursor: pointer;">Send Inquiry</button>
            </form>
        </div>
    </div>
</section>

<!-- Wave Separator: Light to White -->
<div class="section-wave wave-light-to-white" style="background-color: var(--bg-light); height: 50px; margin-top: -1px;"></div>

<!-- Map Section -->
<section style="background-color: var(--bg-white); padding: 40px 0 80px 0;">
    <div class="container">
        <div class="section-header" style="margin-bottom: 40px;">
            <span class="playful-badge">Our Location</span>
            <h2>Find Us On The Map</h2>
            <p>We are situated in Silli, Silli block of Ranchi, Jharkhand. Come visit our campus to check our facilities first-hand.</p>
        </div>
        <div class="map-container" style="border: 8px solid var(--green-color); border-radius: var(--border-radius-lg); overflow: hidden; box-shadow: var(--shadow-lg);">
            <iframe src="https://maps.google.com/maps?q=23.298655,85.801821&amp;z=15&amp;output=embed" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
</section>

<?php
// Include footer
require_once 'includes/footer.php';
?>
