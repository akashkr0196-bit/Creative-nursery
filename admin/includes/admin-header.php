<?php
// Include core database connection (starts session)
require_once '../includes/db.php';

// Secure the admin pages - verify administrator login
check_admin_login();

// Fetch settings for global school name representation
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();

// Identify active menu page for link highlighting
$current_admin_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin Panel</title>
    <!-- Admin Styling CSS -->
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/notifications.css">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="loading-active">

    <!-- Modern ERP Preloader -->
    <div id="preloader" class="preloader-overlay">
        <div class="preloader-card">
            <img src="../assets/images/logo.png" alt="Creative Nursery Logo" class="preloader-logo">
            <div class="preloader-spinner-wrapper">
                <div class="preloader-spinner"></div>
            </div>
            <p class="preloader-text">Loading ERP Panel...</p>
        </div>
    </div>


    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <img src="../assets/images/logo.png" alt="Creative Nursery Logo" class="admin-brand-logo-img">
            <div class="brand-text">
                <?php 
                $name_parts = explode(' ', isset($sys_settings['school_name']) ? $sys_settings['school_name'] : 'Creative School');
                echo sanitize($name_parts[0]);
                ?>
                <span>Admin Panel</span>
            </div>
        </div>
        
        <div class="sidebar-menu-wrapper">
            <ul class="sidebar-menu">
                <!-- Section: Overview -->
                <li class="menu-category">Overview</li>
                <li>
                    <a href="dashboard.php" class="sidebar-link <?php echo $current_admin_page === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-chart-line"></i> <span>Dashboard</span>
                    </a>
                </li>

                <!-- Section: Academics -->
                <li class="menu-category">Academic Office</li>
                <li>
                    <a href="attendance.php" class="sidebar-link <?php echo $current_admin_page === 'attendance.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-calendar-check"></i> <span>Attendance</span>
                    </a>
                </li>
                <li>
                    <a href="timetable.php" class="sidebar-link <?php echo $current_admin_page === 'timetable.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-calendar-days"></i> <span>Timetable</span>
                    </a>
                </li>
                <li>
                    <a href="homework.php" class="sidebar-link <?php echo $current_admin_page === 'homework.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-clipboard-list"></i> <span>Homework / Tasks</span>
                    </a>
                </li>
                <li>
                    <a href="library.php" class="sidebar-link <?php echo $current_admin_page === 'library.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-book"></i> <span>Digital Library</span>
                    </a>
                </li>

                <!-- Section: Exams -->
                <li class="menu-category">Exams & Grading</li>
                <li>
                    <a href="exams.php" class="sidebar-link <?php echo $current_admin_page === 'exams.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-book-open"></i> <span>Exams Setup</span>
                    </a>
                </li>
                <li>
                    <a href="results.php" class="sidebar-link <?php echo $current_admin_page === 'results.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-chart-simple"></i> <span>Exams & Results</span>
                    </a>
                </li>
                <li>
                    <a href="admit-cards.php" class="sidebar-link <?php echo $current_admin_page === 'admit-cards.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-id-card"></i> <span>Admit Cards</span>
                    </a>
                </li>

                <!-- Section: Management -->
                <li class="menu-category">Administration</li>
                <li>
                    <a href="admissions.php" class="sidebar-link <?php echo $current_admin_page === 'admissions.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-file-signature"></i> <span>Admissions</span>
                        <?php
                        $pending_adm_stmt = $pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'pending'");
                        $pending_adm_count = $pending_adm_stmt->fetchColumn();
                        if ($pending_adm_count > 0) {
                            echo '<span class="badge badge-accent">' . $pending_adm_count . '</span>';
                        }
                        ?>
                    </a>
                </li>
                <li>
                    <a href="id-cards.php" class="sidebar-link <?php echo $current_admin_page === 'id-cards.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-address-card"></i> <span>Student ID Cards</span>
                    </a>
                </li>
                <li>
                    <a href="fees.php" class="sidebar-link <?php echo $current_admin_page === 'fees.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-file-invoice-dollar"></i> <span>Fee Management</span>
                    </a>
                </li>
                <li>
                    <a href="transport.php" class="sidebar-link <?php echo $current_admin_page === 'transport.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-location-dot"></i> <span>Transport / GPS</span>
                    </a>
                </li>

                <!-- Section: Directory -->
                <li class="menu-category">People</li>
                <li>
                    <a href="staff.php" class="sidebar-link <?php echo $current_admin_page === 'staff.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-users"></i> <span>Manage Staff (About Us)</span>
                    </a>
                </li>
                <li>
                    <a href="teachers.php" class="sidebar-link <?php echo $current_admin_page === 'teachers.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-chalkboard-user"></i> <span>Manage Teachers</span>
                    </a>
                </li>
                <li>
                    <a href="students.php" class="sidebar-link <?php echo $current_admin_page === 'students.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-graduation-cap"></i> <span>Manage Students</span>
                    </a>
                </li>
                <li>
                    <a href="messaging.php" class="sidebar-link <?php echo $current_admin_page === 'messaging.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-message"></i> <span>Messaging</span>
                    </a>
                </li>

                <!-- Section: Content -->
                <li class="menu-category">Website Content</li>
                <li>
                    <a href="notices.php" class="sidebar-link <?php echo $current_admin_page === 'notices.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-bullhorn"></i> <span>Notices & News</span>
                    </a>
                </li>
                <li>
                    <a href="gallery.php" class="sidebar-link <?php echo $current_admin_page === 'gallery.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-images"></i> <span>Manage Gallery</span>
                    </a>
                </li>
                <li>
                    <a href="enquiries.php" class="sidebar-link <?php echo $current_admin_page === 'enquiries.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-envelope-open-text"></i> <span>Enquiries</span>
                        <?php
                        $unread_stmt = $pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'unread'");
                        $unread_count = $unread_stmt->fetchColumn();
                        if ($unread_count > 0) {
                            echo '<span class="badge badge-danger">' . $unread_count . '</span>';
                        }
                        ?>
                    </a>
                </li>
                <li>
                    <a href="settings.php" class="sidebar-link <?php echo $current_admin_page === 'settings.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-gears"></i> <span>Portal Settings</span>
                    </a>
                </li>
                <li>
                    <a href="audit-logs.php" class="sidebar-link <?php echo $current_admin_page === 'audit-logs.php' ? 'active' : ''; ?>">
                        <i class="fa-solid fa-shield-halved"></i> <span>Login Audit Logs</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-profile-card">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
            </div>
            <div class="profile-info">
                <h4><?php echo sanitize($_SESSION['admin_username']); ?></h4>
                <p>System Admin</p>
            </div>
            <a href="logout.php" class="btn-logout-sidebar" title="Log Out">
                <i class="fa-solid fa-power-off"></i>
            </a>
        </div>
    </aside>

    <!-- Main Workspace Container -->
    <main class="admin-main">
        <!-- Top bar containing hamburger toggler and profiles -->
        <header class="admin-topbar">
            <button id="toggle-sidebar" class="btn btn-primary btn-sm" style="display: none; background-color: var(--admin-sidebar-bg);">
                <i class="fa-solid fa-bars"></i> Menu
            </button>
            <div style="flex-grow: 1;">
                <a href="../index.php" target="_blank" class="btn btn-sm" style="background-color: var(--admin-border); color: var(--admin-primary); display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-globe"></i> View Public Site
                </a>
            </div>
            
            <!-- Notification Bell -->
            <div class="notif-bell-wrapper">
                <button id="notif-bell-btn" class="notif-bell-btn" title="Notifications">
                    <i class="fa-solid fa-bell"></i>
                    <span id="notif-badge" class="notif-badge hidden"></span>
                </button>
                <div id="notif-dropdown" class="notif-dropdown">
                    <div class="notif-dropdown-header">
                        <h4><i class="fa-solid fa-bell" style="margin-right: 6px;"></i> Notifications</h4>
                        <button id="notif-mark-all-read" class="notif-mark-read">Mark all read</button>
                    </div>
                    <div id="notif-dropdown-body" class="notif-dropdown-body">
                        <div class="notif-empty">
                            <i class="fa-regular fa-bell-slash"></i>
                            No notifications yet
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-profile">
                <span style="color: var(--admin-text-muted);">Welcome,</span>
                <span style="color: var(--admin-primary);"><?php echo sanitize($_SESSION['admin_username']); ?></span>
                <div class="admin-avatar">
                    <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
                </div>
            </div>
        </header>

        <!-- Script triggers for mobile sidebar responsive toggler inline styling -->
        <style>
            @media (max-width: 992px) {
                #toggle-sidebar {
                    display: block !important;
                }
            }
        </style>
