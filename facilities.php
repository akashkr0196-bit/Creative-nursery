<?php
// Include header
require_once 'includes/header.php';
?>

<!-- Page Hero Section -->
<section class="page-hero" style="margin-bottom: 0; border-bottom: none;">
    <div class="container">
        <div class="page-hero-title">
            <h1>Our School Facilities</h1>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Facilities</li>
            </ul>
        </div>
    </div>
</section>

<!-- Wave Separator below Hero -->
<div class="section-wave wave-white-to-light" style="background-color: #0d2c54; height: 50px; margin-top: -2px;"></div>

<!-- CSS Styles for Facilities Layout -->
<style>
    .facility-grid-item {
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        gap: 60px;
        align-items: center;
    }
    .facility-grid-item.reverse {
        grid-template-columns: 0.9fr 1.1fr;
    }
    .facility-grid-item.reverse .welcome-image {
        grid-column: 1;
    }
    .facility-grid-item.reverse .welcome-content {
        grid-column: 2;
    }
    .facility-image-frame {
        width: 100%;
        object-fit: cover;
        height: 380px;
        border-radius: var(--border-radius-lg);
        box-shadow: var(--shadow-lg);
        transition: var(--transition);
    }
    .facility-grid-item:hover .facility-image-frame {
        transform: scale(1.03);
    }
    
    @media (max-width: 992px) {
        .facility-grid-item, .facility-grid-item.reverse {
            grid-template-columns: 1fr;
            gap: 30px;
        }
        .facility-grid-item.reverse .welcome-image {
            grid-column: auto;
        }
        .facility-grid-item.reverse .welcome-content {
            grid-column: auto;
        }
        .facility-image-frame {
            height: 300px;
        }
    }
</style>

<!-- Main Header Intro -->
<section class="welcome-section" style="padding-top: 40px; padding-bottom: 20px; background-color: var(--bg-light);">
    <div class="container">
        <div class="section-header" style="margin-bottom: 0;">
            <span class="playful-badge">Campus Infrastructure</span>
            <h2>Modern Infrastructure for Holistic Growth</h2>
            <p>Our campus is equipped with state-of-the-art facilities designed to support academic excellence, scientific discovery, creative arts, and athletic development.</p>
        </div>
    </div>
</section>

<!-- Facility 1: Smart Classrooms (Light Blue Background) -->
<section class="welcome-section" style="background-color: var(--bg-light); padding-top: 20px; padding-bottom: 60px;">
    <div class="container">
        <div class="facility-grid-item">
            <div class="welcome-content">
                <span class="playful-badge" style="background: rgba(107, 203, 119, 0.1); color: var(--green-color);">01. Learning Spaces</span>
                <h3 style="font-size: 2.2rem; margin: 10px 0 15px; color: var(--primary-color);">Interactive Smart Classrooms</h3>
                <p>Our classrooms are spacious, air-conditioned, and ergonomically designed to provide a comfortable learning environment. Each room is equipped with interactive smartboards, high-resolution projectors, and high-speed internet access to facilitate modern multimedia teaching methods.</p>
                <p>This setup allows teachers to present complex academic concepts visually, making lessons engaging and highly interactive for students of all age groups.</p>
            </div>
            <div class="welcome-image">
                <img class="facility-image-frame" src="assets/images/smartclass_3d.png" alt="Smart Classrooms" style="border: 8px solid var(--green-color);">
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: Light to White -->
<div class="section-wave wave-light-to-white" style="background-color: var(--bg-light); height: 50px; margin-top: -1px;"></div>

<!-- Facility 2: Science & Tech Labs (White Background) -->
<section class="welcome-section" style="background-color: var(--bg-white); padding-top: 40px; padding-bottom: 60px;">
    <div class="container">
        <div class="facility-grid-item reverse">
            <div class="welcome-content">
                <span class="playful-badge" style="background: rgba(255, 95, 162, 0.1); color: var(--pink-color);">02. Research & Exploration</span>
                <h3 style="font-size: 2.2rem; margin: 10px 0 15px; color: var(--primary-color);">Advanced Science & Technology Labs</h3>
                <p>We host fully equipped Physics, Chemistry, and Biology laboratories that allow students to perform experimental research under the supervision of qualified instructors.</p>
                <p>In addition, our state-of-the-art Computer and Robotics Lab features modern computing systems, programming frameworks, and robotics building kits, encouraging computational thinking and early hands-on engineering skills.</p>
            </div>
            <div class="welcome-image">
                <img class="facility-image-frame" src="assets/images/science_3d.png" alt="Science & Tech Labs" style="border: 8px solid var(--pink-color);">
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: White to Pink -->
<div class="section-wave wave-white-to-pink" style="background-color: var(--bg-white); height: 50px; margin-top: -1px;"></div>

<!-- Facility 3: Sports Infrastructure (Pink/Lavender Background) -->
<section class="welcome-section" style="background-color: #fff0f5; padding-top: 40px; padding-bottom: 60px;">
    <div class="container">
        <div class="facility-grid-item">
            <div class="welcome-content">
                <span class="playful-badge" style="background: rgba(255, 159, 67, 0.1); color: var(--orange-color);">03. Health & Fitness</span>
                <h3 style="font-size: 2.2rem; margin: 10px 0 15px; color: var(--primary-color);">Comprehensive Sports Arena</h3>
                <p>Physical fitness is a core component of our holistic education model. Our campus features standard basketball courts, a synthetic turf soccer field, track-and-field lanes, and outdoor recreational yards.</p>
                <p>Under the mentorship of professional sports coaches, students participate in regular training routines, preparing them for regional athletic competitions while building endurance and teamwork.</p>
            </div>
            <div class="welcome-image">
                <img class="facility-image-frame" src="assets/images/sports_3d.png" alt="Sports Arena" style="border: 8px solid var(--orange-color);">
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: Pink to White -->
<div class="section-wave wave-pink-to-white" style="background-color: #fff0f5; height: 50px; margin-top: -1px;"></div>

<!-- Facility 4: Digital Library (White Background) -->
<section class="welcome-section" style="background-color: var(--bg-white); padding-top: 40px; padding-bottom: 60px;">
    <div class="container">
        <div class="facility-grid-item reverse">
            <div class="welcome-content">
                <span class="playful-badge" style="background: rgba(30, 91, 180, 0.1); color: var(--royal-blue);">04. Knowledge Resource</span>
                <h3 style="font-size: 2.2rem; margin: 10px 0 15px; color: var(--primary-color);">Rich Library & E-Resource Center</h3>
                <p>Our library houses a collection of over 15,000 physical books, references, periodicals, and academic journals. It is designed with comfortable, quiet reading zones and group study chambers.</p>
                <p>The library also includes a Digital Resource portal where students can access academic databases, e-books, and global research portals to supplement their classroom learning.</p>
            </div>
            <div class="welcome-image">
                <img class="facility-image-frame" src="assets/images/library_3d.png" alt="Digital Library" style="border: 8px solid var(--royal-blue);">
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: White to Light -->
<div class="section-wave wave-white-to-light" style="background-color: var(--bg-white); height: 50px; margin-top: -1px;"></div>

<!-- Facility 5: Dining & Health Care (Light Blue Background) -->
<section class="welcome-section" style="background-color: var(--bg-light); padding-top: 40px; padding-bottom: 80px;">
    <div class="container">
        <div class="facility-grid-item">
            <div class="welcome-content">
                <span class="playful-badge" style="background: rgba(255, 217, 61, 0.15); color: #b78a00;">05. Safety & Well-being</span>
                <h3 style="font-size: 2.2rem; margin: 10px 0 15px; color: var(--primary-color);">Modern Dining Hall & Medical Clinic</h3>
                <p>Our modern dining hall serves fresh, hygienically prepared meals planned by pediatric nutritionists to support child growth. The preparation area follows strict food safety regulations.</p>
                <p>Additionally, a dedicated medical clinic staffed by a registered full-time nurse is available on campus to handle minor injuries, health checks, and emergency first-aid needs instantly.</p>
            </div>
            <div class="welcome-image">
                <img class="facility-image-frame" src="assets/images/dining_clinic_3d.png" alt="Dining and Clinic" style="border: 8px solid var(--yellow-color);">
            </div>
        </div>
    </div>
</section>

<?php
// Include footer
require_once 'includes/footer.php';
?>
