<?php
// Include database connection (starts session)
require_once '../includes/db.php';

// Secure the script - verify admin session
check_admin_login();

// Set HTTP download headers for CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=student_records_' . date('Ymd') . '.csv');

// Prevent browser caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Open the output stream
$output = fopen('php://output', 'w');

// Write the Excel / CSV Column Headers
fputcsv($output, [
    'Roll Number', 
    'Student Name', 
    'Class', 
    'Father Name', 
    'Mother Name', 
    'Email Address', 
    'Phone Number', 
    'WhatsApp Number', 
    'Aadhar Card Number', 
    'Home Address', 
    'Status', 
    'Date Registered'
]);

try {
    // Fetch all student records
    $stmt = $pdo->query("SELECT roll_no, name, class, father_name, mother_name, email, phone, whatsapp_no, aadhar_no, address, status, created_at FROM students ORDER BY " . get_class_order_field('class') . ", roll_no ASC");
    
    // Write student records row by row
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Format date registered
        $row['created_at'] = date('Y-m-d H:i:s', strtotime($row['created_at']));
        fputcsv($output, $row);
    }
} catch (PDOException $e) {
    // Write database error inside CSV for easy diagnostic
    fputcsv($output, ["Database Error: " . $e->getMessage()]);
}

// Close output stream
fclose($output);
exit();
?>
