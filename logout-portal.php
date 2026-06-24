<?php
require_once 'includes/db.php';

// Clear remember me tokens
if (isset($_SESSION['student_id'])) {
    clear_remember_me($pdo, 'student', $_SESSION['student_id']);
}
if (isset($_SESSION['parent_id'])) {
    clear_remember_me($pdo, 'parent', $_SESSION['parent_id']);
}
if (isset($_SESSION['teacher_id'])) {
    clear_remember_me($pdo, 'teacher', $_SESSION['teacher_id']);
}

// Unset student portal sessions
unset($_SESSION['student_logged_in']);
unset($_SESSION['student_id']);
unset($_SESSION['student_name']);
unset($_SESSION['student_roll']);
unset($_SESSION['student_class']);

// Unset parent portal sessions
unset($_SESSION['parent_logged_in']);
unset($_SESSION['parent_id']);
unset($_SESSION['parent_name']);

// Unset teacher portal sessions
unset($_SESSION['teacher_logged_in']);
unset($_SESSION['teacher_id']);
unset($_SESSION['teacher_name']);

// Redirect to home page
redirect('index.php');
?>
