<?php
// Include header
require_once 'includes/header.php';

// Handle quick enquiry form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quick_enquiry'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $message = sanitize($_POST['message']);
    $subject = "Quick Home Page Enquiry";

    if (empty($name) || empty($email) || empty($phone) || empty($message)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO enquiries (name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'unread')");
            $stmt->execute([$name, $email, $phone, $subject, $message]);
            $success_message = "Thank you! Your enquiry has been submitted. We will contact you soon.";
        } catch (PDOException $e) {
            $error_message = "An error occurred while submitting your enquiry. Please try again.";
        }
    }
}

// Fetch notices from the database
$notices_stmt = $pdo->query("SELECT * FROM notices ORDER BY is_pinned DESC, created_at DESC LIMIT 3");
$notices = $notices_stmt->fetchAll();
?>

<!-- Hero Section -->
<section class="hero-premium">
    <div class="hero-premium-overlay"></div>
    <div class="hero-container">
        <div class="hero-premium-content-wrapper">
            <div class="hero-premium-content">
                <span class="playful-badge" style="background: var(--pink-color); color: #ffffff; margin-bottom: 15px;"><i class="fa-solid fa-star"></i> Welcome to Creative Nursery</span>
                <h1 style="font-size: 3.8rem; line-height: 1.1; font-weight: 800; text-shadow: 0 2px 10px rgba(0,0,0,0.2); margin-bottom: 15px; color: #ffffff;">Where Little <br><span style="color: var(--yellow-color);">Dreams Begin!</span></h1>
                <p style="font-size: 1.25rem; line-height: 1.6; margin: 15px 0 35px; text-shadow: 0 1px 5px rgba(0,0,0,0.15); font-weight: 600; color: rgba(255, 255, 255, 0.95);">A magical, colorful and safe space where your child learns through play, grows with love, and shines every day.</p>
                <div class="hero-cta-buttons">
                    <a href="admission.php" class="hero-btn-primary" style="padding: 14px 28px; font-size: 1rem; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-file-signature"></i> Apply Admission
                    </a>
                    <a href="about.php" class="hero-btn-secondary" style="padding: 14px 28px; font-size: 1rem; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-face-smile"></i> Learn More
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Bottom Features Bar -->
        <div class="hero-features-bar">
            <div class="hero-feature-item">
                <div class="hero-feature-icon-box" style="background: rgba(255, 95, 162, 0.1); color: var(--pink-color);">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div class="hero-feature-text">
                    <h3>Quality Education</h3>
                    <p>Play-based foundation</p>
                </div>
            </div>
            <div class="hero-feature-item">
                <div class="hero-feature-icon-box" style="background: rgba(107, 203, 119, 0.1); color: var(--green-color);">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <div class="hero-feature-text">
                    <h3>Caring Mentors</h3>
                    <p>Experienced teachers</p>
                </div>
            </div>
            <div class="hero-feature-item">
                <div class="hero-feature-icon-box" style="background: rgba(110, 198, 255, 0.1); color: var(--sky-blue);">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div class="hero-feature-text">
                    <h3>Safe & Secured</h3>
                    <p>CCTV & GPS fleet</p>
                </div>
            </div>
            <div class="hero-feature-item">
                <div class="hero-feature-icon-box" style="background: rgba(255, 159, 67, 0.1); color: var(--orange-color);">
                    <i class="fa-solid fa-child"></i>
                </div>
                <div class="hero-feature-text">
                    <h3>Active Growth</h3>
                    <p>Sports, arts & theatre</p>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Wave Separator: Sky Gradient -> White welcome -->
<div class="section-wave" style="background-image: url('data:image/svg+xml;utf8,<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; viewBox=&quot;0 0 1440 100&quot; preserveAspectRatio=&quot;none&quot;><path fill=&quot;%23ffffff&quot; d=&quot;M0,32L120,42.7C240,53,480,75,720,74.7C960,75,1200,53,1320,42.7L1440,32L1440,100L1320,100C1200,100,960,100,720,100C480,100,240,100,120,100L0,100Z&quot;></path></svg>'); background-color: transparent; height: 60px; margin-top: -60px; position: relative; z-index: 15;"></div>

<!-- Welcome (About) Section -->
<section class="welcome-section" style="background: #ffffff; padding: 50px 0 50px;">
    <div class="container welcome-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: center;">
        <div class="welcome-image" style="position: relative; animation: floating_illustration 5s ease-in-out infinite;">
            <img src="assets/images/about_welcome_3d.png" alt="Creative Nursery Kids Illustration" style="max-width: 100%; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-lg); border: 4px solid var(--sky-blue);" loading="lazy">
            <div style="position: absolute; bottom: -15px; right: -15px; background: var(--pink-color); color: #ffffff; padding: 12px 22px; border-radius: 50px; font-weight: bold; box-shadow: var(--shadow-md); font-size: 0.95rem;"><i class="fa-solid fa-heart"></i> Child-First Approach</div>
        </div>
        
        <div class="welcome-content">
            <span class="playful-badge" style="background-color: rgba(107, 203, 119, 0.1); color: var(--green-color);"><i class="fa-solid fa-child-reaching"></i> Who We Are</span>
            <h2 style="font-size: 2.8rem; line-height: 1.2; color: var(--primary-color); margin-bottom: 20px;">A Joyful Learning Environment for Every Child</h2>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 15px; font-weight: 500;">
                <?php echo isset($sys_settings['about_summary']) ? sanitize($sys_settings['about_summary']) : 'Welcome to Creative Nursery, where we foster curiosity, creativity, and emotional growth. We believe every child is unique and deserves a nurturing atmosphere to learn, play, and succeed.'; ?>
            </p>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 25px; font-weight: 500;">
                Our teaching philosophy blends structured early academics with creative free-play, physical development, and social-emotional growth, preparing young minds for a bright future.
            </p>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 30px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-check-circle" style="color: var(--green-color); font-size: 1.3rem;"></i>
                    <span style="font-weight: 600; color: var(--primary-color);">Safe & Secured Campus</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-check-circle" style="color: var(--pink-color); font-size: 1.3rem;"></i>
                    <span style="font-weight: 600; color: var(--primary-color);">Play-Based Learning</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-check-circle" style="color: var(--orange-color); font-size: 1.3rem;"></i>
                    <span style="font-weight: 600; color: var(--primary-color);">Creative Arts & Music</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-check-circle" style="color: var(--sky-blue); font-size: 1.3rem;"></i>
                    <span style="font-weight: 600; color: var(--primary-color);">Experienced Mentors</span>
                </div>
            </div>
            
            <a href="about.php" class="btn btn-primary" style="background: var(--pink-color); color: #ffffff; border-radius: 30px; padding: 12px 28px; font-weight: 600; box-shadow: 0 5px 15px rgba(255,95,162,0.3); border: none;">Read Our Story</a>
        </div>
    </div>
</section>

<!-- Wave Separator: White welcome -> Light blue programs -->
<div class="section-wave wave-white-to-light"></div>

<!-- Programs Grid Section -->
<section class="welcome-section" id="programs" style="background: var(--bg-light); padding: 50px 0 50px;">
    <div class="container">
        <div class="section-header" style="text-align: center; margin-bottom: 50px;">
            <span class="playful-badge" style="background-color: rgba(255, 159, 67, 0.1); color: var(--orange-color);"><i class="fa-solid fa-school"></i> Our Programs</span>
            <h2 style="font-size: 2.8rem; color: var(--primary-color); margin-top: 10px;">Tailored Learning for Every Age</h2>
            <p style="color: var(--text-muted); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">We guide kids through age-appropriate curriculums to nurture physical, cognitive, and social development.</p>
        </div>
        
        <div class="programs-grid">
            <!-- Play Group -->
            <div class="program-card green">
                <div class="program-icon"><i class="fa-solid fa-baby"></i></div>
                <h3 style="color: var(--primary-color); margin-bottom: 12px; font-size: 1.4rem;">Play Group</h3>
                <p style="font-size: 0.92rem; color: var(--text-muted); margin-bottom: 15px; font-weight: 600;">Age: 1.5 - 2.5 Years</p>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Sensory discovery, basic motor skills coordination, and social play in a colorful, protective environment.</p>
            </div>
            
            <!-- Nursery -->
            <div class="program-card pink">
                <div class="program-icon"><i class="fa-solid fa-shapes"></i></div>
                <h3 style="color: var(--primary-color); margin-bottom: 12px; font-size: 1.4rem;">Nursery</h3>
                <p style="font-size: 0.92rem; color: var(--text-muted); margin-bottom: 15px; font-weight: 600;">Age: 2.5 - 3.5 Years</p>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Early language expression, shapes sorting, basic coloring, tracing, and active circle time coordination.</p>
            </div>
            
            <!-- LKG -->
            <div class="program-card orange">
                <div class="program-icon"><i class="fa-solid fa-cubes"></i></div>
                <h3 style="color: var(--primary-color); margin-bottom: 12px; font-size: 1.4rem;">LKG</h3>
                <p style="font-size: 0.92rem; color: var(--text-muted); margin-bottom: 15px; font-weight: 600;">Age: 3.5 - 4.5 Years</p>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Introduction to alphabets phonics, basic arithmetic numbers, vocabulary building, and structured crafts.</p>
            </div>
            
            <!-- UKG -->
            <div class="program-card yellow">
                <div class="program-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                <h3 style="color: var(--primary-color); margin-bottom: 12px; font-size: 1.4rem;">UKG</h3>
                <p style="font-size: 0.92rem; color: var(--text-muted); margin-bottom: 15px; font-weight: 600;">Age: 4.5 - 5.5 Years</p>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Reading simple sentences, addition/subtraction basics, storytelling, GK, and primary school readiness preparation.</p>
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: Light blue programs -> White events -->
<div class="section-wave wave-light-to-white"></div>

<!-- Campus Life Section: Events, Sports, Clubs, and Transport -->
<section class="welcome-section" id="events" style="background-color: #ffffff; padding-top: 50px; padding-bottom: 50px;">
    <div class="container">
        <div class="section-header" style="text-align: center; margin-bottom: 50px;">
            <span class="playful-badge" style="background-color: rgba(110, 198, 255, 0.1); color: var(--royal-blue);"><i class="fa-solid fa-calendar-days"></i> School Life</span>
            <h2 style="font-size: 2.8rem; color: var(--primary-color); margin-top: 10px;">Events & Celebrations</h2>
            <p style="color: var(--text-muted); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">We host regular celebrations, talent competitions, science displays, and parent-teacher interactive meets.</p>
        </div>
        
        <div class="features-grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; margin-bottom: 30px;">
            <div class="feature-card" style="background: var(--bg-white); border: 2px solid var(--border-color); box-shadow: var(--shadow-sm); overflow: hidden; padding: 0; border-radius: var(--border-radius-lg);">
                <img src="assets/images/annual_day_3d.png" alt="Annual Day" style="width: 100%; height: 180px; object-fit: cover;" loading="lazy">
                <div style="padding: 20px;">
                    <h3 style="color: var(--primary-color); margin-top: 0; font-size: 1.25rem;">Annual Cultural Festival</h3>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 8px;"><i class="fa-solid fa-calendar"></i> December 15</p>
                    <p style="font-size: 0.95rem; line-height: 1.4; color: #475569;">A showcase of drama, music, dance performances, and art galleries organized by students across all grades.</p>
                </div>
            </div>
            
            <div class="feature-card" style="background: var(--bg-white); border: 2px solid var(--border-color); box-shadow: var(--shadow-sm); overflow: hidden; padding: 0; border-radius: var(--border-radius-lg);">
                <img src="assets/images/science_3d.png" alt="Science Exhibition" style="width: 100%; height: 180px; object-fit: cover;" loading="lazy">
                <div style="padding: 20px;">
                    <h3 style="color: var(--primary-color); margin-top: 0; font-size: 1.25rem;">Science & Tech Exhibition</h3>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 8px;"><i class="fa-solid fa-calendar"></i> February 28</p>
                    <p style="font-size: 0.95rem; line-height: 1.4; color: #475569;">Students present practical science models, coding applications, robotics demonstrations, and green ecology models.</p>
                </div>
            </div>
 
            <div class="feature-card" style="background: var(--bg-white); border: 2px solid var(--border-color); box-shadow: var(--shadow-sm); overflow: hidden; padding: 0; border-radius: var(--border-radius-lg);">
                <img src="assets/images/about_welcome_3d.png" alt="PTM Meeting" style="width: 100%; height: 180px; object-fit: cover;" loading="lazy">
                <div style="padding: 20px;">
                    <h3 style="color: var(--primary-color); margin-top: 0; font-size: 1.25rem;">Parent-Teacher Meet</h3>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 8px;"><i class="fa-solid fa-calendar"></i> Every Term End</p>
                    <p style="font-size: 0.95rem; line-height: 1.4; color: #475569;">Regular face-to-face reviews between mentors and parents to discuss student development plans and academic progress.</p>
                </div>
            </div>
        </div>
        <div style="text-align: center; margin-top: 20px;">
            <a href="gallery.php" class="btn btn-secondary" style="border-radius: 30px; padding: 10px 25px;">View Event Gallery</a>
        </div>
    </div>
</section>
 
<section class="welcome-section" id="sports" style="padding-top: 50px; padding-bottom: 50px; background: #ffffff;">
    <div class="container welcome-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: center;">
        <div class="welcome-image" style="animation: floating_illustration 5s ease-in-out infinite;">
            <img src="assets/images/sports_3d.png" alt="Sports Field" style="border-radius: var(--border-radius-lg); box-shadow: var(--shadow-lg); border: 4px solid var(--green-color); max-width:100%;" loading="lazy">
        </div>
        <div class="welcome-content">
            <span class="playful-badge" style="background-color: rgba(107, 203, 119, 0.1); color: var(--green-color);"><i class="fa-solid fa-basketball"></i> Physical Health</span>
            <h2 style="font-size: 2.8rem; line-height: 1.2; color: var(--primary-color); margin-bottom: 20px;">Physical Development & Games</h2>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 15px; font-weight: 500;">At <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?>, physical health is prioritized alongside academic learning. We provide child-safe sports spaces and qualified mentors to guide kids.</p>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 25px; font-weight: 500;">Our sports facilities include soft-surface play zones, mini football fields, basketball rings, and gymnastics mats, ensuring safe, healthy fun for active kids.</p>
            <div style="margin-top: 20px;">
                <a href="facilities.php" class="btn btn-primary" style="background: var(--green-color); color: #ffffff; border-radius: 30px; padding: 12px 28px; font-weight: 600; box-shadow: 0 5px 15px rgba(107,203,119,0.3); border: none;">Explore Sports Arena</a>
            </div>
        </div>
    </div>
</section>
 
<section class="welcome-section" id="clubs" style="background-color: var(--bg-light); border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color); padding-top: 50px; padding-bottom: 50px;">
    <div class="container">
        <div class="section-header" style="text-align: center; margin-bottom: 50px;">
            <span class="playful-badge" style="background-color: rgba(255, 95, 162, 0.1); color: var(--pink-color);"><i class="fa-solid fa-shapes"></i> Hobby Clubs</span>
            <h2 style="font-size: 2.8rem; color: var(--primary-color); margin-top: 10px;">Student Clubs & Societies</h2>
            <p style="color: var(--text-muted); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">Nurturing individual interests, creative abilities, and teamwork through student-driven hobby groups.</p>
        </div>
        
        <div class="features-grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
            <div class="feature-card" style="background: var(--bg-white); border: 2px solid var(--border-color); box-shadow: var(--shadow-sm); padding: 25px; border-radius: var(--border-radius-lg);">
                <div class="feature-icon" style="background: rgba(14, 165, 233, 0.1); color: #0ea5e9;"><i class="fa-solid fa-robot"></i></div>
                <h3 style="font-size: 1.25rem; margin-top: 15px; color: var(--primary-color);">Robotics & Coding</h3>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Hands-on coding, building basic robotics blocks, and working on computational thinking games.</p>
            </div>
            
            <div class="feature-card" style="background: var(--bg-white); border: 2px solid var(--border-color); box-shadow: var(--shadow-sm); padding: 25px; border-radius: var(--border-radius-lg);">
                <div class="feature-icon" style="background: rgba(236, 72, 153, 0.1); color: #ec4899;"><i class="fa-solid fa-palette"></i></div>
                <h3 style="font-size: 1.25rem; margin-top: 15px; color: var(--primary-color);">Art & Crafts</h3>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Painting, sketching, clay sculpting, and creative visual installations for annual exhibitions.</p>
            </div>
 
            <div class="feature-card" style="background: var(--bg-white); border: 2px solid var(--border-color); box-shadow: var(--shadow-sm); padding: 25px; border-radius: var(--border-radius-lg);">
                <div class="feature-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;"><i class="fa-solid fa-music"></i></div>
                <h3 style="font-size: 1.25rem; margin-top: 15px; color: var(--primary-color);">Music & Theatre</h3>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Vocal training, learning musical instruments, rhymes singing, and acting drama events.</p>
            </div>
 
            <div class="feature-card" style="background: var(--bg-white); border: 2px solid var(--border-color); box-shadow: var(--shadow-sm); padding: 25px; border-radius: var(--border-radius-lg);">
                <div class="feature-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;"><i class="fa-solid fa-seedling"></i></div>
                <h3 style="font-size: 1.25rem; margin-top: 15px; color: var(--primary-color);">Eco-Warriors</h3>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Promoting recycling, school campus gardening, flower planting, and water saving habits.</p>
            </div>
        </div>
    </div>
</section>
 
<section class="welcome-section" id="transport" style="padding-top: 50px; padding-bottom: 50px; background: #ffffff;">
    <div class="container welcome-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: center;">
        <div class="welcome-content">
            <span class="playful-badge" style="background-color: rgba(110, 198, 255, 0.1); color: var(--sky-blue);"><i class="fa-solid fa-bus"></i> Transport Fleet</span>
            <h2 style="font-size: 2.8rem; line-height: 1.2; color: var(--primary-color); margin-bottom: 20px;">GPS-Tracked Safe School Bus</h2>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 15px; font-weight: 500;">We maintain a fleet of clean, modern, GPS-enabled school buses covering all major sectors of the city to provide safe transport for students.</p>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 25px; font-weight: 500;">Each bus has trained speed control systems, first-aid boxes, emergency exits, and is managed by certified drivers. Parents can track the live location of buses in real-time.</p>
            <div style="margin-top: 20px;">
                <a href="admission.php" class="btn btn-primary" style="background: var(--sky-blue); color: #ffffff; border-radius: 30px; padding: 12px 28px; font-weight: 600; box-shadow: 0 5px 15px rgba(110,198,255,0.3); border: none;">Check Route Availability</a>
            </div>
        </div>
        <div class="welcome-image" style="animation: floating_illustration 5.5s ease-in-out infinite;">
            <img src="assets/images/school_bus_3d.png" alt="School Bus" style="border-radius: var(--border-radius-lg); box-shadow: var(--shadow-lg); border: 4px solid var(--sky-blue); max-width: 100%;" loading="lazy">
        </div>
    </div>
</section>

<!-- Wave Separator: White -> Pink Activities/Testimonials -->
<div class="section-wave wave-white-to-pink"></div>

<!-- Activities Section -->
<section class="welcome-section" id="activities" style="background: #fff0f5; padding: 50px 0 50px;">
    <div class="container">
        <div class="section-header" style="text-align: center; margin-bottom: 50px;">
            <span class="playful-badge" style="background-color: rgba(236, 72, 153, 0.1); color: var(--pink-color);"><i class="fa-solid fa-palette"></i> Creative Play</span>
            <h2 style="font-size: 2.8rem; color: var(--primary-color); margin-top: 10px;">Vibrant Creative Activities</h2>
            <p style="color: var(--text-muted); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">Nurturing physical coordination, artistic talent, self-expression, and storytelling skills.</p>
        </div>
        
        <div class="activities-grid">
            <!-- Activity 1: Drawing -->
            <div class="activity-card" style="border-radius: var(--border-radius-lg); overflow: hidden;">
                <div class="activity-img-wrapper">
                    <img src="assets/images/primary_3d.png" alt="Drawing & Painting" loading="lazy">
                </div>
                <div class="activity-info">
                    <h3 style="color: var(--primary-color); margin-top:0; font-size: 1.3rem;">Drawing & Sketching</h3>
                    <p style="font-size: 0.95rem; line-height: 1.5; color: #475569; margin-bottom:0;">Kids explore colors, draw shapes, and paint using non-toxic watercolors to boost creativity and motor control.</p>
                </div>
            </div>
            
            <!-- Activity 2: Music & Dance -->
            <div class="activity-card" style="border-radius: var(--border-radius-lg); overflow: hidden;">
                <div class="activity-img-wrapper">
                    <img src="assets/images/annual_day_3d.png" alt="Music & Theatre" loading="lazy">
                </div>
                <div class="activity-info">
                    <h3 style="color: var(--primary-color); margin-top:0; font-size: 1.3rem;">Music & Dance</h3>
                    <p style="font-size: 0.95rem; line-height: 1.5; color: #475569; margin-bottom:0;">Learning children's rhymes, singing, playing small percussion bells, and coordinated movement sessions.</p>
                </div>
            </div>
            
            <!-- Activity 3: Play & Sports -->
            <div class="activity-card" style="border-radius: var(--border-radius-lg); overflow: hidden;">
                <div class="activity-img-wrapper">
                    <img src="assets/images/sports_3d.png" alt="Playground Activities" loading="lazy">
                </div>
                <div class="activity-info">
                    <h3 style="color: var(--primary-color); margin-top:0; font-size: 1.3rem;">Playground & Sports</h3>
                    <p style="font-size: 0.95rem; line-height: 1.5; color: #475569; margin-bottom:0;">Running lanes, mini-soccer, balance beams, and jumping pits to develop motor skills and team coordination.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="welcome-section" id="testimonials" style="background: #fff0f5; padding: 50px 0 80px; border-top: 1px dashed rgba(255, 95, 162, 0.15); margin-bottom:-2px;">
    <div class="container">
        <div class="section-header" style="text-align: center; margin-bottom: 50px;">
            <span class="playful-badge" style="background-color: rgba(255, 95, 162, 0.15); color: var(--pink-color);"><i class="fa-solid fa-heart"></i> Testimonials</span>
            <h2 style="font-size: 2.8rem; color: var(--primary-color); margin-top: 10px;">What Loving Parents Say</h2>
            <p style="color: var(--text-muted); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">Read honest reviews, trust, and happiness from our proud parent community.</p>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
            <!-- Review 1 -->
            <div class="testimonial-card-premium" style="border-radius: var(--border-radius-lg);">
                <div style="color: var(--yellow-color); font-size: 1.25rem; margin-bottom: 15px;">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p class="parent-quote">"Creative Nursery has been a magical home for my daughter Aaradhya. The teachers are incredibly patient, the classrooms are so colorful, and she looks forward to going to school every single morning! Her speech and social confidence have grown leaps and bounds."</p>
                <div class="parent-profile">
                    <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?q=80&w=150&auto=format&fit=crop" class="parent-avatar" alt="Parent Avatar">
                    <div class="parent-info">
                        <h4 style="color: var(--primary-color);">Neha Sharma</h4>
                        <span>Mother of Aaradhya (Nursery)</span>
                    </div>
                </div>
            </div>
            
            <!-- Review 2 -->
            <div class="testimonial-card-premium" style="border-radius: var(--border-radius-lg);">
                <div style="color: var(--yellow-color); font-size: 1.25rem; margin-bottom: 15px;">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p class="parent-quote">"We were anxious about selecting a play school for our son Kabir, but the experience at Creative Nursery has been exceptional. From the GPS-tracked bus to the healthy dining menu, everything is meticulously designed with a child-first mindset."</p>
                <div class="parent-profile">
                    <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=150&auto=format&fit=crop" class="parent-avatar" alt="Parent Avatar">
                    <div class="parent-info">
                        <h4 style="color: var(--primary-color);">Rajesh Verma</h4>
                        <span>Father of Kabir (LKG)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: Pink -> White Admissions -->
<div class="section-wave wave-pink-to-white"></div>

<!-- Admissions Section -->
<section class="welcome-section" id="admissions-cta" style="background: #ffffff; padding: 60px 0 80px;">
    <div class="container welcome-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: center;">
        <div class="welcome-content">
            <span class="playful-badge" style="background-color: rgba(107, 203, 119, 0.1); color: var(--green-color);"><i class="fa-solid fa-file-circle-check"></i> Admissions Open 2026-27</span>
            <h2 style="font-size: 2.8rem; line-height: 1.2; color: var(--primary-color); margin-bottom: 20px;">Join the Creative Nursery Family</h2>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 20px; font-weight: 500;">
                Admissions are currently open for Play Group, Nursery, LKG, and UKG levels. We follow a simple, child-friendly evaluation process to ensure a happy transition for your little learner.
            </p>
            
            <h3 style="font-size: 1.3rem; color: var(--primary-color); margin-bottom: 12px;"><i class="fa-solid fa-compass" style="color: var(--pink-color); margin-right: 8px;"></i> 3-Step Simple Enrollment</h3>
            <ul style="list-style: none; padding: 0; margin: 0 0 25px; display: flex; flex-direction: column; gap: 10px;">
                <li style="display: flex; gap: 10px; align-items: flex-start; font-size: 0.98rem; line-height: 1.4; color: #475569;"><span style="background: var(--pink-color); color: white; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 700; flex-shrink:0;">1</span> <span><strong>Submit Quick Enquiry:</strong> Fill out the online form or visit our campus.</span></li>
                <li style="display: flex; gap: 10px; align-items: flex-start; font-size: 0.98rem; line-height: 1.4; color: #475569;"><span style="background: var(--green-color); color: white; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 700; flex-shrink:0;">2</span> <span><strong>Child Interaction & Visit:</strong> An informal interaction session with coordinators.</span></li>
                <li style="display: flex; gap: 10px; align-items: flex-start; font-size: 0.98rem; line-height: 1.4; color: #475569;"><span style="background: var(--sky-blue); color: white; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 700; flex-shrink:0;">3</span> <span><strong>Seat Booking & Verification:</strong> Submit birth certificate and secure admission.</span></li>
            </ul>
            
            <a href="admission.php" class="btn btn-primary" style="background: var(--pink-color); color: #ffffff; border-radius: 30px; padding: 14px 32px; font-weight: 600; box-shadow: 0 5px 15px rgba(255,95,162,0.3); border: none; font-size: 1.05rem;">Apply Online Now</a>
        </div>
        <div class="welcome-image" style="animation: floating_illustration 5.5s ease-in-out infinite;">
            <img src="assets/images/hero_3d_illustration.png" alt="Creative Nursery Admissions Illustration" style="max-width: 100%; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-lg); border: 4px solid var(--pink-color);" loading="lazy">
        </div>
    </div>
</section>

<!-- Wave Separator: White -> Light blue Notices -->
<div class="section-wave wave-white-to-light"></div>

<!-- Split Notice & Quick Enquiry Section -->
<section class="home-split-section" style="background: var(--bg-light); padding: 50px 0;">
    <div class="container split-grid">
        <!-- Notices Board -->
        <div class="notice-board" style="border-radius: var(--border-radius-lg); box-shadow: var(--shadow-md); border: 1.5px solid var(--border-color); background: #ffffff; overflow:hidden;">
            <div class="notice-board-header" style="background: var(--primary-color); padding: 18px 25px;">
                <h2 style="color: #ffffff; font-size: 1.3rem; margin:0;"><i class="fa-solid fa-bell" style="color: var(--yellow-color); margin-right: 8px;"></i> Notice Board & Circulars</h2>
                <a href="academics.php#calendar" class="btn btn-primary btn-sm" style="border-radius: 20px; font-size:0.78rem; padding: 6px 14px; background: var(--pink-color); border:none; box-shadow:none;">Academic Calendar</a>
            </div>
            
            <div class="notice-list" style="padding: 25px;">
                <?php if (!empty($notices)): ?>
                    <?php foreach ($notices as $notice): ?>
                        <div class="notice-item <?php echo $notice['is_pinned'] ? 'pinned' : ''; ?>" style="border-left: 4px solid <?php echo $notice['is_pinned'] ? 'var(--pink-color)' : 'var(--sky-blue)'; ?>; padding-left:15px; margin-bottom: 20px; background: rgba(110,198,255,0.03); padding-top:10px; padding-bottom:10px; border-radius: 0 var(--border-radius-sm) var(--border-radius-sm) 0;">
                            <div class="notice-date" style="font-size:0.82rem; color: var(--text-muted); margin-bottom: 5px;">
                                <i class="fa-solid fa-calendar-days" style="color: var(--pink-color);"></i> 
                                <?php echo date('M d, Y', strtotime($notice['created_at'])); ?>
                                <?php if ($notice['is_pinned']): ?>
                                    <span style="color: var(--pink-color); margin-left: 10px; font-weight: bold;"><i class="fa-solid fa-thumbtack"></i> Pinned</span>
                                <?php endif; ?>
                            </div>
                            <div class="notice-title" style="font-size: 1.05rem; font-weight:700; color: var(--primary-color); margin-bottom: 5px;"><?php echo sanitize($notice['title']); ?></div>
                            <div class="notice-content" style="font-size: 0.92rem; line-height: 1.4; color: #475569;"><?php echo sanitize($notice['content']); ?></div>
                            <?php if (!empty($notice['image_path'])): ?>
                                <div style="margin-top: 10px;">
                                    <?php 
                                    $ext = strtolower(pathinfo($notice['image_path'], PATHINFO_EXTENSION));
                                    if ($ext === 'pdf'): ?>
                                        <a href="<?php echo $notice['image_path']; ?>" target="_blank" style="color: #ef4444; font-size: 0.85rem; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;">
                                            <i class="fa-solid fa-file-pdf"></i> View Attachment (PDF)
                                        </a>
                                    <?php else: ?>
                                        <a href="<?php echo $notice['image_path']; ?>" target="_blank" style="color: var(--primary-color); font-size: 0.85rem; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;">
                                            <i class="fa-solid fa-image"></i> View Attachment (Image)
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: var(--text-muted);">No active notices at the moment. Please check back later.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Enquiry Form -->
        <div class="quick-enquiry" id="enquiry" style="border-radius: var(--border-radius-lg); box-shadow: var(--shadow-md); border: 2px solid rgba(255, 95, 162, 0.15); background: #ffffff; padding: 30px;">
            <h3 style="font-size: 1.5rem; color: var(--primary-color); margin-bottom: 10px;"><i class="fa-solid fa-paper-plane" style="color: var(--pink-color); margin-right: 8px;"></i> Admission Enquiry</h3>
            <p style="font-size: 0.95rem; color: var(--text-muted); margin-bottom: 25px;">Looking for a seat in our school? Send us your queries, and our admissions team will get in touch with you shortly.</p>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success" style="border-radius: var(--border-radius-sm); font-size: 0.92rem;"><?php echo $success_message; ?></div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger" style="border-radius: var(--border-radius-sm); font-size: 0.92rem;"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form action="#enquiry" method="POST">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="enquiry-name" style="font-weight: 600; font-size:0.9rem; color: var(--primary-color); display:block; margin-bottom:5px;">Your Name</label>
                    <input type="text" id="enquiry-name" name="name" class="form-control" placeholder="Enter Full Name" style="border-radius: var(--border-radius-sm); border: 1.5px solid var(--border-color); padding: 10px 14px;" required>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="enquiry-email" style="font-weight: 600; font-size:0.9rem; color: var(--primary-color); display:block; margin-bottom:5px;">Email Address</label>
                    <input type="email" id="enquiry-email" name="email" class="form-control" placeholder="example@mail.com" style="border-radius: var(--border-radius-sm); border: 1.5px solid var(--border-color); padding: 10px 14px;" required>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="enquiry-phone" style="font-weight: 600; font-size:0.9rem; color: var(--primary-color); display:block; margin-bottom:5px;">Phone Number</label>
                    <input type="tel" id="enquiry-phone" name="phone" class="form-control" placeholder="Enter Phone Number" style="border-radius: var(--border-radius-sm); border: 1.5px solid var(--border-color); padding: 10px 14px;" required>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="enquiry-message" style="font-weight: 600; font-size:0.9rem; color: var(--primary-color); display:block; margin-bottom:5px;">Your Inquiry</label>
                    <textarea id="enquiry-message" name="message" class="form-control" rows="3" placeholder="How can we help you?" style="border-radius: var(--border-radius-sm); border: 1.5px solid var(--border-color); padding: 10px 14px;" required></textarea>
                </div>
                <button type="submit" name="submit_quick_enquiry" class="btn btn-primary" style="width: 100%; border-radius: 30px; padding: 12px; font-weight: 600; background: var(--pink-color); border:none; box-shadow: 0 5px 15px rgba(255,95,162,0.3);">Submit Inquiry</button>
            </form>
        </div>
    </div>
</section>

<!-- Stats Counters Section -->
<section class="stats-section" style="background: var(--bg-light); padding: 40px 0 80px;">
    <div class="container stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 30px; text-align: center;">
        <div class="stat-item" style="background: #ffffff; padding: 30px 20px; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-md); border: 2.5px solid rgba(110, 198, 255, 0.15); animation: floating_illustration 6s ease-in-out infinite;">
            <h3 class="counter" data-target="1200" style="font-size: 2.8rem; color: var(--sky-blue); margin-bottom: 5px; font-family: var(--font-heading);">0</h3>
            <p style="font-weight: 700; color: var(--primary-color); font-size: 0.95rem;">Happy Students</p>
        </div>
        <div class="stat-item" style="background: #ffffff; padding: 30px 20px; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-md); border: 2.5px solid rgba(255, 95, 162, 0.15); animation: floating_illustration 7s ease-in-out infinite;">
            <h3 class="counter" data-target="65" style="font-size: 2.8rem; color: var(--pink-color); margin-bottom: 5px; font-family: var(--font-heading);">0</h3>
            <p style="font-weight: 700; color: var(--primary-color); font-size: 0.95rem;">Qualified Teachers</p>
        </div>
        <div class="stat-item" style="background: #ffffff; padding: 30px 20px; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-md); border: 2.5px solid rgba(255, 217, 61, 0.15); animation: floating_illustration 5s ease-in-out infinite;">
            <h3 class="counter" data-target="28" style="font-size: 2.8rem; color: var(--yellow-color); margin-bottom: 5px; font-family: var(--font-heading);">0</h3>
            <p style="font-weight: 700; color: var(--primary-color); font-size: 0.95rem;">Smart Classrooms</p>
        </div>
        <div class="stat-item" style="background: #ffffff; padding: 30px 20px; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-md); border: 2.5px solid rgba(107, 203, 119, 0.15); animation: floating_illustration 6.5s ease-in-out infinite;">
            <h3 class="counter" data-target="100" style="font-size: 2.8rem; color: var(--green-color); margin-bottom: 5px; font-family: var(--font-heading);">0</h3>
            <p style="font-weight: 700; color: var(--primary-color); font-size: 0.95rem;">Success Rate %</p>
        </div>
    </div>
</section>

<?php
// Include footer
require_once 'includes/footer.php';
?>
