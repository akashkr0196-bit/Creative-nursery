<?php
// Include database connection
require_once 'includes/db.php';

// Fetch global school settings
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();

// Determine active page name for menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></title>

    <!-- Meta Descriptions for SEO -->
    <meta name="description" content="Welcome to <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?> - Inspiring academic excellence, creative learning, and leadership skills.">
    <meta name="keywords" content="Creative Nursery, school, education, dynamic, admission, learn, academy">

    <!-- CSS Stylesheets -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Font Awesome for modern UI icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&family=Bubblegum+Sans&display=swap" rel="stylesheet">
</head>
<body class="<?php echo ($current_page === 'index.php') ? 'home-page' : 'inner-page'; ?> loading-active">

    <!-- Modern Website Preloader -->
    <div id="preloader" class="preloader-overlay">
        <div class="preloader-card">
            <img src="assets/images/logo.png" alt="Creative Nursery Logo" class="preloader-logo">
            <div class="preloader-spinner-wrapper">
                <div class="preloader-spinner"></div>
            </div>
            <p class="preloader-text">Creative Nursery</p>
        </div>
    </div>


    <!-- Playful Thin Top Info Bar -->
    <div class="school-board-header" style="background: var(--primary-color); border-bottom: 2px solid var(--pink-color); padding: 8px 0; font-size: 0.88rem;">
        <div class="container-fluid" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; max-width: 1400px; margin: 0 auto; padding: 0 20px;">
            <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                <span style="color: #ffffff;"><i class="fa-solid fa-map-marker-alt" style="color: var(--yellow-color); margin-right: 5px;"></i> <?php echo isset($sys_settings['school_address']) ? sanitize($sys_settings['school_address']) : 'Main Road Banta, Silli, Ranchi'; ?></span>
                <span style="color: #ffffff;"><i class="fa-solid fa-phone" style="color: var(--green-color); margin-right: 5px;"></i> Call us: <a href="tel:<?php echo isset($sys_settings['school_phone']) ? sanitize($sys_settings['school_phone']) : '7488217032'; ?>" style="color: var(--yellow-color); font-weight: bold; text-decoration: none;"><?php echo isset($sys_settings['school_phone']) ? sanitize($sys_settings['school_phone']) : '7488217032'; ?></a></span>
            </div>
            <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <a href="student-login.php" style="color: #ffffff; text-decoration: none; font-weight: 500; font-size: 0.82rem; background: rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 20px; transition: var(--transition);"><i class="fa-solid fa-user-graduate"></i> Student Portal</a>
                <a href="parent-login.php" style="color: #ffffff; text-decoration: none; font-weight: 500; font-size: 0.82rem; background: rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 20px; transition: var(--transition);"><i class="fa-solid fa-user-friends"></i> Parent Portal</a>
                <a href="teacher-login.php" style="color: #ffffff; text-decoration: none; font-weight: 500; font-size: 0.82rem; background: rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 20px; transition: var(--transition);"><i class="fa-solid fa-chalkboard-teacher"></i> Teacher Portal</a>
            </div>
        </div>
    </div>

    <!-- Header Navigation -->
    <header class="navbar navbar-premium">
        <div class="container-fluid nav-container">
            <!-- School Brand Logo -->
            <a href="index.php" class="logo">
                <img src="assets/images/logo.png" alt="Creative Nursery Logo" class="logo-img">
                <span class="logo-text">
                    <span class="brand-name-creative">
                        <span class="letter letter-c">C</span><span class="letter letter-r">R</span><span class="letter letter-e">E</span><span class="letter letter-a">A</span><span class="letter letter-t">T</span><span class="letter letter-i">I</span><span class="letter letter-v">V</span><span class="letter letter-e2">E</span>
                    </span>
                    <span class="brand-sub-nursery">NURSERY SCHOOL</span>
                    <span class="brand-tagline">
                        <span class="tagline-leaf tagline-leaf-left">🌿</span>
                        Where Little Dreams Begin
                        <span class="tagline-leaf tagline-leaf-right">🌿</span>
                    </span>
                </span>
            </a>


            <!-- Mobile Hamburger Button -->
            <button class="hamburger" aria-label="Toggle Navigation">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <!-- Navigation Links Wrapper -->
            <div class="nav-menu-wrapper">
                <ul class="nav-menu">
                    <li><a href="index.php" class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>">Home</a></li>
                    <!-- About Us Dropdown / Mega Menu -->
                    <li class="nav-dropdown nav-mega-dropdown">
                        <a href="javascript:void(0)" class="nav-link dropdown-toggle <?php echo ($current_page === 'about.php' || $current_page === 'facilities.php') ? 'active' : ''; ?>">
                            About Us <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                        </a>
                        <div class="mega-menu-panel">
                            <div class="mega-menu-grid">
                                <div class="mega-menu-column">
                                    <h4><i class="fa-solid fa-circle-info"></i> About Our School</h4>
                                    <ul>
                                        <li><a href="about.php#story"><i class="fa-solid fa-book-open"></i> Our Story</a></li>
                                        <li><a href="about.php#vision-mission"><i class="fa-solid fa-eye"></i> Vision & Mission</a></li>
                                        <li><a href="about.php#educators"><i class="fa-solid fa-chalkboard-user"></i> Our Educators</a></li>
                                        <li><a href="about.php#principal"><i class="fa-solid fa-message"></i> Principal's Message</a></li>
                                        <li><a href="facilities.php"><i class="fa-solid fa-building-columns"></i> School Infrastructure</a></li>
                                        <li><a href="about.php#why-choose-us"><i class="fa-solid fa-square-check"></i> Why Choose Us</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <!-- Academics Dropdown / Mega Menu -->
                    <li class="nav-dropdown nav-mega-dropdown">
                        <a href="javascript:void(0)" class="nav-link dropdown-toggle <?php echo ($current_page === 'academics.php' || $current_page === 'library.php') ? 'active' : ''; ?>">
                            Academics <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                        </a>
                        <div class="mega-menu-panel">
                            <div class="mega-menu-grid">
                                <div class="mega-menu-column">
                                    <h4><i class="fa-solid fa-school"></i> Academic Programs</h4>
                                    <ul>
                                        <li><a href="academics.php#classes"><i class="fa-solid fa-chalkboard-user"></i> Classes</a></li>
                                        <li><a href="academics.php#curriculum"><i class="fa-solid fa-book-open"></i> Curriculum</a></li>
                                        <li><a href="academics.php#timetable"><i class="fa-solid fa-calendar-days"></i> Timetable</a></li>
                                        <li><a href="library.php"><i class="fa-solid fa-book"></i> Digital Library</a></li>
                                        <li><a href="academics.php#exams"><i class="fa-solid fa-file-invoice"></i> Exam Schedule</a></li>
                                        <li><a href="academics.php#calendar"><i class="fa-solid fa-calendar-check"></i> Academic Calendar</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </li>

                    <li><a href="admission.php" class="nav-link <?php echo $current_page === 'admission.php' ? 'active' : ''; ?>">Admissions</a></li>

                    <!-- Campus Life Dropdown / Mega Menu -->
                    <li class="nav-dropdown nav-mega-dropdown">
                        <a href="javascript:void(0)" class="nav-link dropdown-toggle">
                            Campus Life <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                        </a>
                        <div class="mega-menu-panel">
                            <div class="mega-menu-grid">
                                <div class="mega-menu-column">
                                    <h4><i class="fa-solid fa-child-reaching"></i> Life At School</h4>
                                    <ul>
                                        <li><a href="index.php#events"><i class="fa-solid fa-bullhorn"></i> Events</a></li>
                                        <li><a href="index.php#sports"><i class="fa-solid fa-basketball"></i> Sports</a></li>
                                        <li><a href="index.php#clubs"><i class="fa-solid fa-people-group"></i> Clubs</a></li>
                                        <li><a href="facilities.php"><i class="fa-solid fa-building-columns"></i> Facilities</a></li>
                                        <li><a href="index.php#transport"><i class="fa-solid fa-bus"></i> Transport</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </li>

                    <li><a href="notices.php" class="nav-link <?php echo $current_page === 'notices.php' ? 'active' : ''; ?>">Notices</a></li>
                    <li><a href="results.php" class="nav-link <?php echo $current_page === 'results.php' ? 'active' : ''; ?>">Results</a></li>
                    <li><a href="gallery.php" class="nav-link <?php echo $current_page === 'gallery.php' ? 'active' : ''; ?>">Gallery</a></li>
                    <li><a href="contact.php" class="nav-link <?php echo $current_page === 'contact.php' ? 'active' : ''; ?>">Contact</a></li>
                </ul>

                <!-- Right Side Action Controls -->
                <div class="nav-actions">
                    <a href="javascript:void(0)" class="search-trigger" aria-label="Search" id="searchTriggerBtn">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </a>
                    
                    <a href="admission.php" class="btn-apply-admission">
                        Apply Admission
                    </a>
                    
                    <div class="login-portal-dropdown">
                        <a href="javascript:void(0)" class="btn-login-portal dropdown-toggle">
                            Login Portal <i class="fa-solid fa-chevron-down"></i>
                        </a>
                        <ul class="login-dropdown-menu">
                            <li><a href="student-login.php"><i class="fa-solid fa-user-graduate"></i> Student Login</a></li>
                            <li><a href="parent-login.php"><i class="fa-solid fa-user-friends"></i> Parent Login</a></li>
                            <li><a href="teacher-login.php"><i class="fa-solid fa-chalkboard-teacher"></i> Teacher Login</a></li>
                            <li><a href="admin/login.php"><i class="fa-solid fa-user-shield"></i> Admin Panel</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Search Popup Overlay -->
    <div class="search-overlay" id="searchOverlay">
        <button class="search-close-btn" id="searchCloseBtn" aria-label="Close Search">&times;</button>
        <div class="search-overlay-content">
            <h2>Search School Portal</h2>
            <form action="notices.php" method="GET" class="search-overlay-form">
                <input type="text" name="search" placeholder="Type keywords and hit Enter..." id="searchInputField" required>
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>
    </div>
