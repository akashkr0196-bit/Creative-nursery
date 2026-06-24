<?php
require_once 'includes/db.php';
$roll = isset($_GET['roll_no']) ? sanitize($_GET['roll_no']) : '';
if ($roll === '') {
    echo 'Provide roll_no';
    exit;
}
$stmt = $pdo->prepare("SELECT s.roll_no, s.name, s.class FROM students s WHERE s.roll_no = ?");
$stmt->execute([$roll]);
$row = $stmt->fetch();
if (!$row) {
    echo 'No student';
    exit;
}
echo 'Student: ' . htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');

