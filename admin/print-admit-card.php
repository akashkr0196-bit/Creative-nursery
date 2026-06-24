<?php
require_once '../includes/db.php';

// Authorize access for Admin, Student, or Parent session
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['student_logged_in']) && !isset($_SESSION['parent_logged_in'])) {
    die("Unauthorized access. Please login to your portal.");
}

$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

if (!$exam_id || !$student_id) {
    die("Invalid request parameters.");
}

try {
    // Fetch student information
    $student_stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
    $student_stmt->execute([$student_id]);
    $student = $student_stmt->fetch();

    // Fetch exam information
    $exam_stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ? LIMIT 1");
    $exam_stmt->execute([$exam_id]);
    $exam = $exam_stmt->fetch();

    // Fetch school settings
    $settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $sys_settings = $settings_stmt->fetch();

    if (!$student || !$exam) {
        die("Record not found.");
    }
} catch (Exception $e) {
    die("System Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admit Card - <?php echo htmlspecialchars($student['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Outfit', 'Helvetica Neue', Arial, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 20px;
            color: #1e293b;
        }

        .admit-card-print-container {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            border: 2px solid #0d2c54;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            position: relative;
        }

        /* Branding Header */
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .school-brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .school-brand img {
            height: 65px;
            width: auto;
            object-fit: contain;
        }

        .school-info h2 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 800;
            color: #0d2c54;
        }

        .school-info p {
            margin: 3px 0 0;
            font-size: 0.85rem;
            color: #64748b;
        }

        .badge-title {
            background-color: #0d2c54;
            color: #ffffff;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Main Admit Details Grid */
        .student-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            background: #f8fafc;
            padding: 24px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .detail-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .detail-value {
            font-size: 1.05rem;
            font-weight: 600;
            color: #0f172a;
        }

        /* Exam info block */
        .exam-info-card {
            border: 1.5px dashed #c99e10;
            background-color: rgba(201, 158, 16, 0.05);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .exam-meta h3 {
            margin: 0 0 5px;
            font-size: 1.25rem;
            color: #0d2c54;
        }

        .exam-meta p {
            margin: 0;
            font-size: 0.95rem;
            color: #475569;
        }

        /* Guidelines */
        .rules-container {
            margin-bottom: 40px;
        }

        .rules-container h4 {
            margin: 0 0 12px;
            font-size: 1rem;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 6px;
        }

        .rules-list {
            margin: 0;
            padding-left: 20px;
            font-size: 0.85rem;
            color: #475569;
            line-height: 1.6;
        }

        .rules-list li {
            margin-bottom: 6px;
        }

        /* Signatures block */
        .signatures-row {
            display: flex;
            justify-content: space-between;
            margin-top: 60px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .sig-box {
            text-align: center;
            width: 200px;
        }

        .sig-line {
            border-top: 1.5px solid #0f172a;
            margin-top: 30px;
            padding-top: 8px;
            font-size: 0.85rem;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
        }

        /* Print Trigger floating button */
        .print-btn-bar {
            max-width: 800px;
            margin: 20px auto 0;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .btn-print {
            background-color: #0d2c54;
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 10px rgba(13,44,84,0.15);
        }

        .btn-print:hover {
            background-color: #1b4d8f;
        }

        /* Print Media Styles */
        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
            }
            .admit-card-print-container {
                border: 2px solid #000000;
                box-shadow: none;
                padding: 30px;
            }
            .print-btn-bar {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="admit-card-print-container">
        <!-- Branding Header -->
        <div class="card-header">
            <div class="school-brand">
                <img src="../assets/images/logo.png" alt="School Logo">
                <div class="school-info">
                    <h2><?php echo htmlspecialchars($sys_settings['school_name'] ?? 'Creative Nursery'); ?></h2>
                    <p><?php echo htmlspecialchars($sys_settings['school_address'] ?? 'School Campus Address'); ?></p>
                    <p>Phone: <?php echo htmlspecialchars($sys_settings['school_phone'] ?? ''); ?> | Email: <?php echo htmlspecialchars($sys_settings['school_email'] ?? ''); ?></p>
                </div>
            </div>
            <div class="badge-title">
                Admit Card
            </div>
        </div>

        <!-- Student details -->
        <div class="student-details-grid">
            <div class="detail-item">
                <span class="detail-label">Student Name</span>
                <span class="detail-value"><?php echo htmlspecialchars($student['name']); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Roll Number</span>
                <span class="detail-value"><?php echo htmlspecialchars($student['roll_no']); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Registered Class</span>
                <span class="detail-value"><?php echo htmlspecialchars($student['class']); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Guardian/Father's Name</span>
                <span class="detail-value"><?php echo htmlspecialchars($student['father_name'] ?? 'N/A'); ?></span>
            </div>
        </div>

        <!-- Exam scheduling details -->
        <div class="exam-info-card">
            <div class="exam-meta">
                <span class="detail-label" style="color: #b0890b;">Target Examination</span>
                <h3><?php echo htmlspecialchars($exam['exam_name']); ?></h3>
                <p><i class="fa-solid fa-clock"></i> Commencing: <strong><?php echo date('d F, Y', strtotime($exam['exam_date'])); ?></strong></p>
            </div>
            <div style="font-size: 2.2rem; color: #c99e10;">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
        </div>

        <!-- Rules guidelines -->
        <div class="rules-container">
            <h4>Instructions for the Candidate</h4>
            <ul class="rules-list">
                <li>Candidates must print and carry a physical copy of this Admit Card to the examination hall.</li>
                <li>Please report to the examination center at least 15 minutes before the scheduled time.</li>
                <li>Digital diaries, smartwatches, smartphones, or any electronics are strictly prohibited in the exam hall.</li>
                <li>No candidate will be allowed to enter the exam room after 15 minutes of exam commencement.</li>
                <li>Please bring your own writing and geometry kits. Borrowing materials during exams is not permitted.</li>
            </ul>
        </div>

        <!-- Signatures layout -->
        <div class="signatures-row">
            <div class="sig-box">
                <div class="sig-line">Controller of Exams</div>
            </div>
            <div class="sig-box">
                <div class="sig-line">School Principal</div>
            </div>
        </div>
    </div>

    <!-- Print control bar -->
    <div class="print-btn-bar">
        <button onclick="window.print()" class="btn-print">
            <i class="fa-solid fa-print"></i> Print Entrance Slip
        </button>
    </div>

</body>
</html>
