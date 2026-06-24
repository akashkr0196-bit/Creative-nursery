<?php
// Include database connection (starts session)
require_once '../includes/db.php';

// Secure the script - verify admin session
check_admin_login();

// Get filter status from URL
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$allowed_statuses = ['pending', 'approved', 'rejected'];

if (!in_array($status_filter, $allowed_statuses)) {
    $status_filter = '';
}

// Generate file name
$filename_suffix = $status_filter ? $status_filter : 'all';
$filename = 'admission_applications_' . $filename_suffix . '_' . date('Ymd') . '.csv';

// Set HTTP download headers for CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// Prevent browser caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Open output stream
$output = fopen('php://output', 'w');

// Write column headers
fputcsv($output, [
    'Application No',
    'Student Name',
    'Class',
    'Email Address',
    'Phone Number',
    'Father Name',
    'Mother Name',
    'WhatsApp Number',
    'Aadhar Card Number',
    'Home Address',
    'Status',
    'Date Applied'
]);

try {
    if ($status_filter) {
        $stmt = $pdo->prepare("SELECT application_no, name, class, email, phone, father_name, mother_name, whatsapp_no, aadhar_no, address, status, created_at FROM admissions WHERE status = ? ORDER BY created_at DESC");
        $stmt->execute([$status_filter]);
    } else {
        $stmt = $pdo->query("SELECT application_no, name, class, email, phone, father_name, mother_name, whatsapp_no, aadhar_no, address, status, created_at FROM admissions ORDER BY created_at DESC");
    }

    // Write rows
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['created_at'] = date('Y-m-d H:i:s', strtotime($row['created_at']));
        fputcsv($output, $row);
    }
} catch (PDOException $e) {
    fputcsv($output, ["Database Error: " . $e->getMessage()]);
}

fclose($output);
exit();
?>
