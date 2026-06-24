<?php
// Verification Script - Creative Nursery

// 1. Database Connection Check & Session Start
require_once 'includes/db.php';

echo "<h1>Starting System Verification Check</h1>";
echo "<h3>1. Checking Database Connectivity...</h3>";

if (isset($pdo) && $pdo instanceof PDO) {
    echo "<p style='color: green;'>✔ Connection to Database 'creative_school_db' established successfully.</p>";
} else {
    echo "<p style='color: red;'>✘ Connection failed or connection variable not defined.</p>";
    exit;
}

// 2. Checking Table Existence
echo "<h3>2. Checking Table Schemas...</h3>";
$required_tables = [
    'admins', 'admissions', 'admit_cards', 'attendance_records',
    'bus_routes', 'bus_vehicles', 'enquiries', 'exam_results', 'exams',
    'fee_assignments', 'fee_heads', 'fee_payments', 'gallery', 'gps_tracks',
    'homework', 'homework_submissions', 'library_items', 'message_threads',
    'messages', 'notices', 'parent_accounts', 'parent_students',
    'ptm_bookings', 'results', 'settings', 'staff', 'student_accounts',
    'student_bus_map', 'students', 'teacher_accounts', 'teacher_classes',
    'timetable_slots', 'timetables'
];

try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $all_tables_exist = true;
    foreach ($required_tables as $table) {
        if (in_array($table, $tables)) {
            echo "<p style='color: green;'>✔ Table '$table' exists.</p>";
        } else {
            echo "<p style='color: red;'>✘ Table '$table' is missing.</p>";
            $all_tables_exist = false;
        }
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>✘ Failed to list tables: " . $e->getMessage() . "</p>";
    $all_tables_exist = false;
}

// 3. Checking directory upload permissions
echo "<h3>3. Checking Upload Folders and Write Permissions...</h3>";
$upload_directories = [
    'uploads/',
    'uploads/admissions/',
    'uploads/notices/',
    'uploads/homework/',
    'uploads/library/',
    'uploads/gallery/',
    'uploads/staff/',
    'uploads/settings/',
    'uploads/receipts/',
    'uploads/profiles/',
    'uploads/submissions/'
];

$all_dirs_writable = true;
foreach ($upload_directories as $dir) {
    if (file_exists($dir)) {
        if (is_writable($dir)) {
            echo "<p style='color: green;'>✔ Directory '$dir' exists and is writable.</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Directory '$dir' exists but is NOT writable (check OS folder permissions).</p>";
            $all_dirs_writable = false;
        }
    } else {
         echo "<p style='color: red;'>✘ Directory '$dir' does not exist.</p>";
         $all_dirs_writable = false;
    }
}

echo "<h3>System Verification Complete!</h3>";
if ($all_tables_exist && $all_dirs_writable) {
    echo "<h2 style='color: green;'>✔ All checks passed! System is 100% demo and school-use ready.</h2>";
} else {
    echo "<h2 style='color: red;'>✘ Some checks failed. Please resolve the errors above.</h2>";
}
?>
