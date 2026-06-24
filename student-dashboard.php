<?php
require_once 'includes/db.php';

// Verify student is logged in and password changed
check_portal_login('student');

$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$student_roll = $_SESSION['student_roll'];
$student_class = $_SESSION['student_class'];

$success = '';
$error = '';

// Get active tab (default: overview)
$active_tab = isset($_GET['tab']) ? sanitize($_GET['tab']) : 'overview';

// Ensure directories exist
if (!file_exists('uploads/profiles')) {
    mkdir('uploads/profiles', 0777, true);
}
if (!file_exists('uploads/submissions')) {
    mkdir('uploads/submissions', 0777, true);
}

// 1. Fetch student full details
try {
    $stmt = $pdo->prepare("SELECT s.*, sa.username FROM students s JOIN student_accounts sa ON s.id = sa.student_id WHERE s.id = ? LIMIT 1");
    $stmt->execute([$student_id]);
    $student_info = $stmt->fetch();
    
    if ($student_info) {
        $student_name = $student_info['name'];
        $student_roll = $student_info['roll_no'];
        $student_class = $student_info['class'];
    }
} catch (Exception $e) {
    $error = "Failed to load profile details: " . $e->getMessage();
}

// ================= Handle POST Actions =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    

    
    // B. Change Password
    if (isset($_POST['change_password'])) {
        $curr_pass = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $conf_pass = $_POST['confirm_password'];
        
        if (empty($curr_pass) || empty($new_pass) || empty($conf_pass)) {
            $error = "All password fields are required.";
        } elseif ($new_pass !== $conf_pass) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_pass) < 6) {
            $error = "New password must be at least 6 characters long.";
        } else {
            try {
                $pw_stmt = $pdo->prepare("SELECT password FROM student_accounts WHERE student_id = ? LIMIT 1");
                $pw_stmt->execute([$student_id]);
                $hash = $pw_stmt->fetchColumn();
                
                if ($hash && password_verify($curr_pass, $hash)) {
                    $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
                    $update_pw = $pdo->prepare("UPDATE student_accounts SET password = ? WHERE student_id = ?");
                    $update_pw->execute([$new_hash, $student_id]);
                    $success = "Password changed successfully!";
                } else {
                    $error = "Incorrect current password.";
                }
            } catch (Exception $e) {
                $error = "Failed to update password: " . $e->getMessage();
            }
        }
    }
    
    // C. Submit Homework
    if (isset($_POST['submit_homework'])) {
        $hw_id = intval($_POST['homework_id']);
        $submitted_text = sanitize($_POST['submitted_text']);
        $sub_file_path = null;
        
        if (empty($submitted_text) && (!isset($_FILES['homework_file']) || $_FILES['homework_file']['error'] !== UPLOAD_ERR_OK)) {
            $error = "Please write standard answers or attach a PDF/image file.";
        } else {
            if (isset($_FILES['homework_file']) && $_FILES['homework_file']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['homework_file']['tmp_name'];
                $file_name = time() . '_' . basename($_FILES['homework_file']['name']);
                $target_path = 'uploads/submissions/' . $file_name;
                
                if (move_uploaded_file($file_tmp, $target_path)) {
                    $sub_file_path = $target_path;
                }
            }
            
            try {
                // Check for existing submission
                $chk_stmt = $pdo->prepare("SELECT id, submitted_file_path FROM homework_submissions WHERE homework_id = ? AND student_id = ?");
                $chk_stmt->execute([$hw_id, $student_id]);
                $existing = $chk_stmt->fetch();
                
                if ($existing) {
                    if (!$sub_file_path) {
                        $sub_file_path = $existing['submitted_file_path'];
                    } else {
                        // Delete old file
                        if (!empty($existing['submitted_file_path']) && file_exists($existing['submitted_file_path'])) {
                            @unlink($existing['submitted_file_path']);
                        }
                    }
                    $up_stmt = $pdo->prepare("UPDATE homework_submissions SET submitted_text = ?, submitted_file_path = ?, submitted_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $up_stmt->execute([$submitted_text, $sub_file_path, $existing['id']]);
                } else {
                    $in_stmt = $pdo->prepare("INSERT INTO homework_submissions (homework_id, student_id, submitted_text, submitted_file_path) VALUES (?, ?, ?, ?)");
                    $in_stmt->execute([$hw_id, $student_id, $submitted_text, $sub_file_path]);
                }
                
                $success = "Homework submitted successfully!";
            } catch (Exception $e) {
                $error = "Failed to submit assignment: " . $e->getMessage();
            }
        }
    }
}

// ================= Fetch Student Data =================

// 1. Attendance Counts & Logs
$present_count = 0;
$absent_count = 0;
$late_count = 0;
$attendance_pct = 100.0;
$attendance_records = [];

try {
    $att_stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM attendance_records WHERE student_id = ? GROUP BY status");
    $att_stmt->execute([$student_id]);
    $att_counts = $att_stmt->fetchAll();
    
    foreach ($att_counts as $row) {
        if ($row['status'] === 'present') $present_count = intval($row['count']);
        elseif ($row['status'] === 'absent') $absent_count = intval($row['count']);
        elseif ($row['status'] === 'late') $late_count = intval($row['count']);
    }
    
    $total_days = $present_count + $absent_count + $late_count;
    if ($total_days > 0) {
        $attendance_pct = round((($present_count + $late_count) / $total_days) * 100, 1);
    }
    
    $logs_stmt = $pdo->prepare("SELECT * FROM attendance_records WHERE student_id = ? ORDER BY date DESC");
    $logs_stmt->execute([$student_id]);
    $attendance_records = $logs_stmt->fetchAll();
} catch (Exception $e) {}

// 2. Homework Lists & Pending Count
$pending_homework = [];
$completed_homework = [];
$pending_hw_count = 0;

try {
    $hw_stmt = $pdo->prepare("
        SELECT hw.*, hs.submitted_text, hs.submitted_file_path, hs.submitted_at 
        FROM homework hw 
        LEFT JOIN homework_submissions hs ON hw.id = hs.homework_id AND hs.student_id = ?
        WHERE hw.class = ? 
        ORDER BY hw.due_date ASC
    ");
    $hw_stmt->execute([$student_id, $student_class]);
    $all_hw = $hw_stmt->fetchAll();
    
    foreach ($all_hw as $row) {
        if ($row['submitted_at']) {
            $completed_homework[] = $row;
        } else {
            $pending_homework[] = $row;
            if (strtotime($row['due_date']) >= strtotime(date('Y-m-d'))) {
                $pending_hw_count++;
            }
        }
    }
} catch (Exception $e) {}

// 3. Upcoming Exams Count
$upcoming_exams = [];
$upcoming_exams_count = 0;

try {
    $exam_stmt = $pdo->prepare("SELECT * FROM exams WHERE class = ? AND exam_date >= CURDATE() ORDER BY exam_date ASC");
    $exam_stmt->execute([$student_class]);
    $upcoming_exams = $exam_stmt->fetchAll();
    $upcoming_exams_count = count($upcoming_exams);
} catch (Exception $e) {}

// 4. Latest Exam Result
$latest_result = null;
try {
    $res_stmt = $pdo->prepare("SELECT * FROM results WHERE student_id = ? ORDER BY id DESC LIMIT 1");
    $res_stmt->execute([$student_id]);
    $latest_result = $res_stmt->fetch();
} catch (Exception $e) {}

// 5. Fee Ledger Calculations
$fee_assignments = [];
$total_fees = 0.0;
$paid_fees = 0.0;
$pending_fees = 0.0;
$fee_status_label = 'Paid';

try {
    $fee_stmt = $pdo->prepare("
        SELECT fa.*, fh.name as fee_head, fh.description as fee_desc 
        FROM fee_assignments fa 
        JOIN fee_heads fh ON fa.fee_head_id = fh.id 
        WHERE fa.student_id = ? 
        ORDER BY fa.due_date ASC
    ");
    $fee_stmt->execute([$student_id]);
    $raw_fees = $fee_stmt->fetchAll();
    
    foreach ($raw_fees as $fa) {
        $pay_chk = $pdo->prepare("SELECT SUM(paid_amount) as total_paid FROM fee_payments WHERE fee_assignment_id = ?");
        $pay_chk->execute([$fa['id']]);
        $sum_paid = floatval($pay_chk->fetchColumn());
        
        $fa['paid_amount'] = $sum_paid;
        $fa['balance'] = floatval($fa['amount']) - $sum_paid;
        
        $pay_list = $pdo->prepare("SELECT * FROM fee_payments WHERE fee_assignment_id = ?");
        $pay_list->execute([$fa['id']]);
        $fa['payments'] = $pay_list->fetchAll();
        
        $fee_assignments[] = $fa;
        
        $total_fees += floatval($fa['amount']);
        $paid_fees += $sum_paid;
    }
    
    $pending_fees = $total_fees - $paid_fees;
    if ($pending_fees <= 0) {
        $fee_status_label = 'Paid';
    } elseif ($paid_fees > 0) {
        $fee_status_label = 'Partial';
    } else {
        $fee_status_label = 'Pending';
    }
} catch (Exception $e) {}

// 6. Today's Timetable slots
$today_timetable = [];
$current_day = date('l'); // Monday, Tuesday etc
try {
    $tt_stmt = $pdo->prepare("
        SELECT ts.* 
        FROM timetable_slots ts 
        JOIN timetables t ON ts.timetable_id = t.id 
        WHERE t.class = ? AND ts.day_of_week = ? 
        ORDER BY ts.period_no ASC
    ");
    $tt_stmt->execute([$student_class, $current_day]);
    $today_timetable = $tt_stmt->fetchAll();
} catch (Exception $e) {}

// 7. Weekly Timetable Slots
$weekly_timetable = [];
try {
    $all_slots_stmt = $pdo->prepare("
        SELECT ts.* 
        FROM timetable_slots ts 
        JOIN timetables t ON ts.timetable_id = t.id 
        WHERE t.class = ? 
        ORDER BY ts.period_no ASC
    ");
    $all_slots_stmt->execute([$student_class]);
    $all_slots = $all_slots_stmt->fetchAll();
    
    foreach ($all_slots as $slot) {
        $weekly_timetable[$slot['day_of_week']][$slot['period_no']] = $slot['subject'];
    }
} catch (Exception $e) {}

// 8. Results History (Unit Test, Half Yearly, Annual)
$all_results = [];
try {
    $results_stmt = $pdo->prepare("SELECT * FROM results WHERE student_id = ? ORDER BY id ASC");
    $results_stmt->execute([$student_id]);
    $all_results = $results_stmt->fetchAll();
} catch (Exception $e) {}

// 9. Digital Library Resources
$library_resources = [];
try {
    $lib_stmt = $pdo->prepare("SELECT * FROM library_items WHERE class = ? OR class = 'All' ORDER BY id DESC");
    $lib_stmt->execute([$student_class]);
    $library_resources = $lib_stmt->fetchAll();
} catch (Exception $e) {}

// 10. Notices (Widgets)
$latest_notices = [];
try {
    $notice_stmt = $pdo->prepare("SELECT * FROM notices ORDER BY id DESC LIMIT 5");
    $notice_stmt->execute();
    $latest_notices = $notice_stmt->fetchAll();
} catch (Exception $e) {}

// Fetch school settings
try {
    $settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $sys_settings = $settings_stmt->fetch();
} catch (Exception $e) {}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-container {
            max-width: 100%;
            width: 95%;
            margin: 140px auto 60px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
        }

        /* Sidebar Navigation */
        .sidebar-portal {
            background-color: var(--primary-color);
            border-radius: 16px;
            padding: 24px;
            color: #ffffff;
            height: fit-content;
            box-shadow: var(--shadow-md);
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .sidebar-portal h3 {
            color: #ffffff;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 0 0 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            padding-bottom: 10px;
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
        }

        .portal-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 0;
            margin: 0;
        }

        .portal-menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .portal-menu-link:hover, .portal-menu-link.active {
            background-color: var(--secondary-color);
            color: var(--text-dark) !important;
            transform: translateX(4px);
        }

        .portal-menu-link i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        /* Workspace Panels */
        .workspace-panel {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .welcome-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: #ffffff;
            border-radius: 16px;
            padding: 30px 40px;
            box-shadow: var(--shadow-md);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-card h1 {
            color: #ffffff;
            font-size: 2rem;
            font-weight: 800;
            margin: 0 0 5px;
            font-family: 'Fredoka', sans-serif;
        }

        .welcome-card p {
            color: rgba(255, 255, 255, 0.85);
            margin: 0;
            font-size: 1.05rem;
        }

        .btn-logout-portal {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-logout-portal:hover {
            background: white;
            color: var(--primary-color) !important;
            transform: translateY(-1px);
        }

        /* Top Summary Cards Grid */
        .portal-stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
        }

        @media (max-width: 1200px) {
            .portal-stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        @media (max-width: 768px) {
            .portal-stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 480px) {
            .portal-stats-grid {
                grid-template-columns: 1fr;
            }
        }

        .portal-stat-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .portal-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .portal-stat-info h4 {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: var(--text-muted);
            margin: 0 0 6px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .portal-stat-info span {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--primary-color);
            font-family: 'Fredoka', sans-serif;
        }

        .portal-stat-icon {
            font-size: 1.8rem;
            color: var(--secondary-color);
            opacity: 0.85;
        }

        /* Widgets Grid */
        .widgets-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 992px) {
            .widgets-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Portal Cards */
        .portal-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 30px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 20px;
        }

        .portal-card h3 {
            font-size: 1.25rem;
            font-weight: 750;
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: 20px;
            border-bottom: 1.5px solid #f1f5f9;
            padding-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Outfit', sans-serif;
        }

        .portal-card h3 i {
            color: var(--secondary-color);
        }

        /* Notice List styling */
        .notice-list-widget {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .notice-item-widget {
            border-left: 4px solid var(--secondary-color);
            background: #f8fafc;
            padding: 14px 18px;
            border-radius: 0 8px 8px 0;
            transition: transform 0.2s ease;
        }

        .notice-item-widget:hover {
            transform: translateX(3px);
        }

        .notice-item-widget.pinned {
            border-left-color: #ef4444;
        }

        .notice-item-widget h4 {
            font-size: 0.95rem;
            font-weight: 700;
            margin: 0 0 6px;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .notice-item-widget p {
            font-size: 0.85rem;
            color: #475569;
            margin: 0 0 8px;
            line-height: 1.4;
        }

        .notice-meta {
            font-size: 0.75rem;
            color: #94a3b8;
            font-weight: 600;
        }

        /* Timetable Timeline */
        .timetable-timeline {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .timetable-period-item {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #f8fafc;
            padding: 12px 18px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .period-number {
            width: 40px;
            height: 40px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.1rem;
            font-family: 'Fredoka', sans-serif;
        }

        .period-info {
            flex: 1;
        }

        .period-info h4 {
            font-size: 0.95rem;
            font-weight: 700;
            margin: 0 0 3px;
            color: #0f172a;
        }

        .period-info p {
            font-size: 0.8rem;
            color: #64748b;
            margin: 0;
            font-weight: 500;
        }

        .period-time {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--primary-color);
            background: rgba(13, 44, 84, 0.06);
            padding: 6px 12px;
            border-radius: 20px;
        }

        /* Horizontal/Weekly Timetable Matrix */
        .timetable-table-wrapper {
            overflow-x: auto;
        }

        .timetable-grid-table {
            width: 100%;
            border-collapse: collapse;
            text-align: center;
        }

        .timetable-grid-table th, .timetable-grid-table td {
            border: 1px solid var(--border-color);
            padding: 16px;
            font-size: 0.9rem;
        }

        .timetable-grid-table th {
            background-color: #f1f5f9;
            font-weight: 750;
            color: var(--primary-color);
        }

        .timetable-grid-table td.day-name {
            background-color: #f8fafc;
            font-weight: 700;
            color: #334155;
            text-align: left;
        }

        .timetable-grid-table td.active-subject {
            background-color: rgba(234, 179, 8, 0.08);
            font-weight: 650;
            color: #854d0e;
            border: 2px solid var(--secondary-color);
        }

        /* Attendance Progress Ring & History */
        .attendance-flex {
            display: flex;
            align-items: center;
            gap: 40px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .progress-ring-box {
            position: relative;
            width: 150px;
            height: 150px;
        }

        .progress-ring-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }

        .progress-ring-text .percent {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary-color);
            display: block;
            font-family: 'Fredoka', sans-serif;
        }

        .progress-ring-text .label {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
        }

        .attendance-counters {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            flex: 1;
        }

        .att-counter-card {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 16px 24px;
            min-width: 120px;
            text-align: center;
            flex: 1;
        }

        .att-counter-card .value {
            font-size: 1.8rem;
            font-weight: 800;
            font-family: 'Fredoka', sans-serif;
            display: block;
            margin-bottom: 4px;
        }

        .att-counter-card .label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        /* Attendance Logs list */
        .attendance-calendar-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid var(--border-color);
            border-radius: 8px;
        }

        .attendance-list-table {
            width: 100%;
            border-collapse: collapse;
        }

        .attendance-list-table th, .attendance-list-table td {
            padding: 12px 18px;
            border-bottom: 1px solid var(--border-color);
            text-align: left;
            font-size: 0.9rem;
        }

        .attendance-list-table th {
            background: #f8fafc;
            position: sticky;
            top: 0;
            z-index: 10;
            font-weight: 700;
        }

        /* Badges */
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-present {
            background-color: #dcfce7;
            color: #15803d;
        }

        .badge-absent {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        .badge-late {
            background-color: #fef9c3;
            color: #a16207;
        }

        .badge-due {
            background-color: #ffedd5;
            color: #c2410c;
        }

        .badge-paid {
            background-color: #dcfce7;
            color: #15803d;
        }

        .badge-partial {
            background-color: #eff6ff;
            color: #1d4ed8;
        }

        /* Homework Submission Collapsible Form */
        .homework-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .homework-item-card {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            background: #ffffff;
            transition: all 0.2s ease;
        }

        .homework-item-card:hover {
            border-color: #cbd5e1;
            box-shadow: var(--shadow-sm);
        }

        .hw-header-flex {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 10px;
        }

        .hw-title-box h4 {
            font-size: 1.1rem;
            font-weight: 750;
            margin: 0 0 4px;
            color: var(--primary-color);
        }

        .hw-title-box p {
            font-size: 0.8rem;
            color: #64748b;
            margin: 0;
            font-weight: 600;
        }

        .hw-date-badge {
            font-size: 0.8rem;
            font-weight: 700;
            color: #334155;
            background: #f1f5f9;
            padding: 6px 12px;
            border-radius: 6px;
        }

        .hw-desc {
            font-size: 0.9rem;
            color: #334155;
            line-height: 1.5;
            margin-bottom: 16px;
        }

        .hw-actions-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn-hw-attachment {
            font-size: 0.85rem;
            color: var(--primary-color);
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(13, 44, 84, 0.05);
            padding: 8px 14px;
            border-radius: 6px;
            transition: all 0.2s ease;
        }

        .btn-hw-attachment:hover {
            background: rgba(13, 44, 84, 0.1);
        }

        .btn-submit-toggle {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-submit-toggle:hover {
            background-color: var(--primary-light);
        }

        /* Collapse submission form */
        .submission-form-container {
            display: none;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1.5px solid #f1f5f9;
        }

        .submission-form-container.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-label-custom {
            font-weight: 700;
            font-size: 0.85rem;
            color: #334155;
            margin-bottom: 6px;
            display: block;
        }

        /* Results table & Marksheets */
        .term-results-grid {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .term-result-card {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            background: #ffffff;
        }

        .term-result-card h4 {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--primary-color);
            margin: 0;
            font-family: 'Outfit', sans-serif;
        }

        .term-result-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .results-summary-row {
            display: flex;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .results-summary-badge {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            padding: 10px 16px;
            border-radius: 8px;
            text-align: center;
            min-width: 90px;
            flex: 1;
        }

        .results-summary-badge .label {
            font-size: 0.7rem;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 700;
            display: block;
            margin-bottom: 2px;
        }

        .results-summary-badge .val {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--primary-color);
        }

        .result-actions-flex {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .btn-view-result {
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .btn-view-result:hover {
            background: var(--primary-light);
        }

        .btn-print-result {
            background: #0f172a;
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .btn-print-result:hover {
            background: #1e293b;
        }

        /* Fee ledger elements */
        .fee-stats-bar {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .fee-stat-card {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            padding: 16px 20px;
            border-radius: 12px;
            flex: 1;
            min-width: 140px;
            text-align: center;
        }

        .fee-stat-card .val {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-color);
            font-family: 'Fredoka', sans-serif;
            display: block;
            margin-bottom: 4px;
        }

        .fee-stat-card .lbl {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
        }

        .ledger-table-wrapper {
            overflow-x: auto;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .ledger-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .ledger-table th, .ledger-table td {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.9rem;
        }

        .ledger-table th {
            background-color: #f8fafc;
            font-weight: 750;
            color: var(--primary-color);
        }

        .btn-receipt {
            font-size: 0.8rem;
            color: var(--primary-color);
            font-weight: 700;
            background: rgba(13, 44, 84, 0.05);
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s ease;
        }

        .btn-receipt:hover {
            background: rgba(13, 44, 84, 0.1);
        }

        /* Digital Library Categories */
        .library-tabs-nav {
            display: flex;
            gap: 10px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 12px;
            margin-bottom: 24px;
            overflow-x: auto;
        }

        .lib-tab-btn {
            background: none;
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 650;
            color: #64748b;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s ease;
        }

        .lib-tab-btn.active, .lib-tab-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .library-cards-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        @media (max-width: 768px) {
            .library-cards-grid {
                grid-template-columns: 1fr;
            }
        }

        .lib-resource-card {
            border: 1px solid var(--border-color);
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            transition: all 0.2s ease;
        }

        .lib-resource-card:hover {
            border-color: #cbd5e1;
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        .lib-icon-wrap {
            width: 44px;
            height: 44px;
            background: rgba(13, 44, 84, 0.06);
            color: var(--primary-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .lib-item-details {
            flex: 1;
        }

        .lib-item-details h4 {
            font-size: 0.95rem;
            font-weight: 750;
            margin: 0 0 3px;
            color: #0f172a;
        }

        .lib-item-details p {
            font-size: 0.8rem;
            color: #64748b;
            margin: 0;
            font-weight: 600;
        }

        /* Profile Section Details */
        .profile-flex-layout {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        @media (max-width: 992px) {
            .profile-flex-layout {
                grid-template-columns: 1fr;
            }
        }

        .profile-avatar-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            padding: 30px;
            border-radius: 16px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
            box-shadow: var(--shadow-sm);
        }

        .avatar-img-wrapper {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid var(--secondary-color);
            box-shadow: var(--shadow-sm);
            background-color: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .avatar-img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-img-wrapper i {
            font-size: 5rem;
            color: #94a3b8;
        }

        .profile-avatar-card h4 {
            font-size: 1.25rem;
            font-weight: 800;
            margin: 0 0 2px;
            color: var(--primary-color);
            font-family: 'Fredoka', sans-serif;
        }

        .profile-avatar-card p {
            font-size: 0.85rem;
            color: #64748b;
            margin: 0;
            font-weight: 600;
        }

        .profile-details-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .profile-details-table td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.92rem;
        }

        .profile-details-table td.field-label {
            font-weight: 750;
            color: #475569;
            width: 160px;
        }

        .profile-details-table td.field-value {
            color: #0f172a;
        }

        /* Success & Error alerts */
        .alert {
            padding: 14px 20px;
            border-radius: 8px;
            font-size: 0.95rem;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .alert-success {
            background-color: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #15803d;
        }

        .alert-danger {
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
            color: #b91c1c;
        }

        .form-actions-row {
            margin-top: 15px;
            text-align: right;
        }

        /* Custom forms */
        .portal-btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
        }

        /* Modal Close Button and Layout tweaks */
        .input-file-custom {
            padding: 8px;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            width: 100%;
            box-sizing: border-box;
            background: #f8fafc;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="dashboard-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar-portal">
            <div>
                <h3>Student Portal</h3>
                <ul class="portal-menu">
                    <li>
                        <a href="student-dashboard.php?tab=overview" class="portal-menu-link <?php echo $active_tab === 'overview' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-gauge"></i> Dashboard Home
                        </a>
                    </li>
                    <li>
                        <a href="student-dashboard.php?tab=attendance" class="portal-menu-link <?php echo $active_tab === 'attendance' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-calendar-check"></i> Attendance
                        </a>
                    </li>
                    <li>
                        <a href="student-dashboard.php?tab=homework" class="portal-menu-link <?php echo $active_tab === 'homework' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-book-open"></i> Homework
                        </a>
                    </li>
                    <li>
                        <a href="student-dashboard.php?tab=timetable" class="portal-menu-link <?php echo $active_tab === 'timetable' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-calendar-days"></i> Class Timetable
                        </a>
                    </li>
                    <li>
                        <a href="student-dashboard.php?tab=results" class="portal-menu-link <?php echo $active_tab === 'results' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-graduation-cap"></i> Exams & Results
                        </a>
                    </li>
                    <li>
                        <a href="student-dashboard.php?tab=fees" class="portal-menu-link <?php echo $active_tab === 'fees' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-credit-card"></i> Fee Status
                        </a>
                    </li>
                    <li>
                        <a href="student-dashboard.php?tab=library" class="portal-menu-link <?php echo $active_tab === 'library' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-book"></i> Digital Library
                        </a>
                    </li>
                    <li>
                        <a href="student-dashboard.php?tab=profile" class="portal-menu-link <?php echo $active_tab === 'profile' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-user-circle"></i> Student Profile
                        </a>
                    </li>
                </ul>
            </div>
            
            <a href="logout-portal.php" class="btn-logout-portal" style="margin-top: auto;">
                <i class="fa-solid fa-power-off"></i> Log Out
            </a>
        </aside>

        <!-- Workspace Panel Content -->
        <section class="workspace-panel">
            
            <!-- Global Feedback Notifications -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Tab Panels -->
            <?php if ($active_tab === 'overview'): ?>
                <!-- Welcome Banner -->
                <div class="welcome-card">
                    <div>
                        <h1>Welcome Back, <?php echo sanitize($student_name); ?>!</h1>
                        <p>Academic Session: <?php echo sanitize($student_info['session'] ?? '2026-2027'); ?> | Class: <strong><?php echo sanitize($student_class); ?></strong></p>
                    </div>
                </div>

                <!-- Top Stats Cards -->
                <div class="portal-stats-grid">
                    <div class="portal-stat-card">
                        <div class="portal-stat-info">
                            <h4>Attendance %</h4>
                            <span><?php echo $attendance_pct; ?>%</span>
                        </div>
                        <div class="portal-stat-icon"><i class="fa-solid fa-calendar-check"></i></div>
                    </div>
                    <div class="portal-stat-card">
                        <div class="portal-stat-info">
                            <h4>Pending HW</h4>
                            <span><?php echo $pending_hw_count; ?></span>
                        </div>
                        <div class="portal-stat-icon"><i class="fa-solid fa-book-open"></i></div>
                    </div>
                    <div class="portal-stat-card">
                        <div class="portal-stat-info">
                            <h4>Upcoming Exams</h4>
                            <span><?php echo $upcoming_exams_count; ?></span>
                        </div>
                        <div class="portal-stat-icon"><i class="fa-solid fa-file-invoice"></i></div>
                    </div>
                    <div class="portal-stat-card">
                        <div class="portal-stat-info">
                            <h4>Latest Result</h4>
                            <span><?php echo $latest_result ? sanitize($latest_result['percentage']) . '%' : 'N/A'; ?></span>
                        </div>
                        <div class="portal-stat-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    </div>
                    <div class="portal-stat-card">
                        <div class="portal-stat-info">
                            <h4>Fee Status</h4>
                            <span class="badge <?php 
                                echo $fee_status_label === 'Paid' ? 'badge-present' : ($fee_status_label === 'Partial' ? 'badge-late' : 'badge-absent'); 
                            ?>" style="font-size:0.9rem; padding: 6px 12px; margin-top:5px;"><?php echo $fee_status_label; ?></span>
                        </div>
                        <div class="portal-stat-icon"><i class="fa-solid fa-credit-card"></i></div>
                    </div>
                </div>

                <!-- Widgets Panel Grid -->
                <div class="widgets-grid">
                    
                    <!-- Today's Timetable Widget -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-clock"></i> Today's Schedule</h3>
                        <?php if (!empty($today_timetable)): ?>
                            <div class="timetable-timeline">
                                <?php foreach ($today_timetable as $slot): ?>
                                    <div class="timetable-period-item">
                                        <div class="period-number"><?php echo $slot['period_no']; ?></div>
                                        <div class="period-info">
                                            <h4><?php echo sanitize($slot['subject']); ?></h4>
                                            <p>Class Lecture</p>
                                        </div>
                                        <div class="period-time">
                                            <?php 
                                            // Mock timing representations
                                            $timings = [
                                                1 => '09:00 - 09:45 AM',
                                                2 => '09:45 - 10:30 AM',
                                                3 => '10:45 - 11:30 AM',
                                                4 => '11:30 - 12:15 PM'
                                            ];
                                            echo $timings[$slot['period_no']] ?? 'N/A';
                                            ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #64748b; font-style: italic;"><i class="fa-solid fa-couch"></i> No scheduled periods for today (weekend or holiday!).</p>
                        <?php endif; ?>
                    </div>

                    <!-- Latest Notices Widget -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-bullhorn"></i> Latest Notices</h3>
                        <?php if (!empty($latest_notices)): ?>
                            <div class="notice-list-widget">
                                <?php foreach ($latest_notices as $notice): ?>
                                    <div class="notice-item-widget <?php echo $notice['is_pinned'] ? 'pinned' : ''; ?>">
                                        <h4>
                                            <?php if ($notice['is_pinned']): ?>
                                                <i class="fa-solid fa-thumbtack" style="color: #ef4444;"></i>
                                            <?php endif; ?>
                                            <?php echo sanitize($notice['title']); ?>
                                        </h4>
                                        <p><?php echo sanitize($notice['content']); ?></p>
                                        <div class="notice-meta">
                                            <i class="fa-solid fa-calendar"></i> <?php echo date('M d, Y', strtotime($notice['created_at'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #64748b; font-style: italic;">No notices posted currently.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Pending Homework Widget -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-book-open"></i> Pending Homework</h3>
                        <?php if (!empty($pending_homework)): ?>
                            <div class="timetable-timeline">
                                <?php foreach (array_slice($pending_homework, 0, 3) as $hw): ?>
                                    <div class="timetable-period-item" style="border-left: 4px solid var(--secondary-color);">
                                        <div class="period-info">
                                            <h4 style="margin: 0 0 2px;"><?php echo sanitize($hw['title']); ?></h4>
                                            <p><?php echo sanitize($hw['subject']); ?> | Due: <strong><?php echo date('M d, Y', strtotime($hw['due_date'])); ?></strong></p>
                                        </div>
                                        <a href="student-dashboard.php?tab=homework" class="btn-receipt" style="background: var(--primary-color); color: white;">Open</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #15803d; font-style: italic;"><i class="fa-solid fa-circle-check"></i> Hurrah! You have completed all assignments.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Study Materials Widget -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-book"></i> Study Materials</h3>
                        <?php if (!empty($library_resources)): ?>
                            <div class="timetable-timeline">
                                <?php foreach (array_slice($library_resources, 0, 3) as $lib): ?>
                                    <div class="timetable-period-item">
                                        <div class="period-number" style="background: rgba(234,179,8,0.1); color: var(--secondary-color);">
                                            <i class="<?php 
                                                echo $lib['item_type'] === 'ebook' ? 'fa-solid fa-book' : ($lib['item_type'] === 'pdf' ? 'fa-solid fa-file-pdf' : 'fa-solid fa-link'); 
                                            ?>"></i>
                                        </div>
                                        <div class="period-info">
                                            <h4><?php echo sanitize($lib['title']); ?></h4>
                                            <p><?php echo sanitize($lib['subject']); ?> | <?php echo strtoupper($lib['item_type']); ?></p>
                                        </div>
                                        <?php if ($lib['item_type'] === 'pdf' && !empty($lib['file_path'])): ?>
                                            <a href="<?php echo sanitize($lib['file_path']); ?>" target="_blank" class="btn-receipt">Open</a>
                                        <?php else: ?>
                                            <a href="<?php echo sanitize($lib['external_url']); ?>" target="_blank" class="btn-receipt">Link</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div style="text-align: right; margin-top: 15px;">
                                <a href="student-dashboard.php?tab=library" class="btn-receipt" style="font-weight:700;">View All Resources</a>
                            </div>
                        <?php else: ?>
                            <p style="color: #64748b; font-style: italic;">No learning materials loaded.</p>
                        <?php endif; ?>
                    </div>

                </div>

            <?php elseif ($active_tab === 'attendance'): ?>
                <!-- Attendance Module -->
                <div class="portal-card">
                    <h3><i class="fa-solid fa-calendar-check"></i> Attendance Module</h3>
                    
                    <div class="attendance-flex">
                        <!-- Circular progress ring -->
                        <div class="progress-ring-box">
                            <svg width="150" height="150" viewBox="0 0 150 150">
                                <circle cx="75" cy="75" r="65" stroke="#cbd5e1" stroke-width="12" fill="transparent" />
                                <circle cx="75" cy="75" r="65" stroke="var(--secondary-color)" stroke-width="12" fill="transparent"
                                        stroke-dasharray="408.4" 
                                        stroke-dashoffset="<?php echo 408.4 - (408.4 * $attendance_pct / 100); ?>"
                                        stroke-linecap="round"
                                        transform="rotate(-90 75 75)" />
                            </svg>
                            <div class="progress-ring-text">
                                <span class="percent"><?php echo $attendance_pct; ?>%</span>
                                <span class="label">Presence</span>
                            </div>
                        </div>

                        <!-- Stat counters -->
                        <div class="attendance-counters">
                            <div class="att-counter-card">
                                <span class="value" style="color: #15803d;"><?php echo $present_count; ?></span>
                                <span class="label">Present Days</span>
                            </div>
                            <div class="att-counter-card">
                                <span class="value" style="color: #b91c1c;"><?php echo $absent_count; ?></span>
                                <span class="label">Absent Days</span>
                            </div>
                            <div class="att-counter-card">
                                <span class="value" style="color: #a16207;"><?php echo $late_count; ?></span>
                                <span class="label">Leave/Late</span>
                            </div>
                        </div>
                    </div>

                    <!-- History logs -->
                    <h3><i class="fa-solid fa-clock-rotate-left"></i> Attendance History Logs</h3>
                    <?php if (!empty($attendance_records)): ?>
                        <div class="attendance-calendar-list">
                            <table class="attendance-list-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Day</th>
                                        <th>Attendance Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendance_records as $log): ?>
                                        <tr>
                                            <td><strong><?php echo date('M d, Y', strtotime($log['date'])); ?></strong></td>
                                            <td><?php echo date('l', strtotime($log['date'])); ?></td>
                                            <td>
                                                <?php if ($log['status'] === 'present'): ?>
                                                    <span class="badge badge-present"><i class="fa-solid fa-circle-check"></i> Present</span>
                                                <?php elseif ($log['status'] === 'absent'): ?>
                                                    <span class="badge badge-absent"><i class="fa-solid fa-circle-xmark"></i> Absent</span>
                                                <?php else: ?>
                                                    <span class="badge badge-late"><i class="fa-solid fa-circle-minus"></i> Leave</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="color: #64748b; font-style: italic;">No attendance history logs recorded.</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($active_tab === 'homework'): ?>
                <!-- Homework Panel -->
                <div class="portal-card">
                    <h3><i class="fa-solid fa-book-open"></i> Pending Homework</h3>
                    
                    <?php if (!empty($pending_homework)): ?>
                        <div class="homework-list">
                            <?php foreach ($pending_homework as $hw): ?>
                                <div class="homework-item-card">
                                    <div class="hw-header-flex">
                                        <div class="hw-title-box">
                                            <h4><?php echo sanitize($hw['title']); ?></h4>
                                            <p><?php echo sanitize($hw['subject']); ?></p>
                                        </div>
                                        <div class="hw-date-badge">
                                            <i class="fa-solid fa-clock"></i> Due Date: <strong><?php echo date('M d, Y', strtotime($hw['due_date'])); ?></strong>
                                        </div>
                                    </div>
                                    <div class="hw-desc">
                                        <?php echo nl2br(sanitize($hw['description'])); ?>
                                    </div>
                                    <div class="hw-actions-bar">
                                        <?php if (!empty($hw['attachment_path']) && file_exists($hw['attachment_path'])): ?>
                                            <a href="<?php echo sanitize($hw['attachment_path']); ?>" target="_blank" class="btn-hw-attachment">
                                                <i class="fa-solid fa-file-pdf"></i> Download PDF Attachment
                                            </a>
                                        <?php else: ?>
                                            <span></span>
                                        <?php endif; ?>
                                        <button class="btn-submit-toggle" onclick="toggleSubmission(<?php echo $hw['id']; ?>)">
                                            <i class="fa-solid fa-paper-plane"></i> Submit Answers
                                        </button>
                                    </div>

                                    <!-- Collapsible submission form -->
                                    <div class="submission-form-container" id="form-hw-<?php echo $hw['id']; ?>">
                                        <form method="POST" action="student-dashboard.php?tab=homework" enctype="multipart/form-data">
                                            <input type="hidden" name="homework_id" value="<?php echo $hw['id']; ?>">
                                            
                                            <div class="portal-form-group">
                                                <label class="form-label-custom">Written Answers / Comments</label>
                                                <textarea name="submitted_text" class="portal-form-control" rows="4" placeholder="Type your answers or text submission here..."></textarea>
                                            </div>
                                            <div class="portal-form-group">
                                                <label class="form-label-custom">Attachment PDF/Image</label>
                                                <input type="file" name="homework_file" class="input-file-custom">
                                            </div>
                                            <div class="form-actions-row">
                                                <button type="submit" name="submit_homework" class="portal-btn">
                                                    <i class="fa-solid fa-circle-check"></i> Submit Homework Online
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 30px; background: #f0fdf4; border: 1px dashed #bbf7d0; border-radius: 12px; color: #15803d;">
                            <i class="fa-solid fa-circle-check" style="font-size: 2.5rem; margin-bottom: 12px;"></i>
                            <h4 style="margin: 0 0 6px;">All Homework Completed!</h4>
                            <p style="margin: 0; font-size: 0.9rem;">You have no pending homework tasks assigned to your class.</p>
                        </div>
                    <?php endif; ?>

                    <h3 style="margin-top: 40px;"><i class="fa-solid fa-clock-rotate-left"></i> Submitted Homework History</h3>
                    <?php if (!empty($completed_homework)): ?>
                        <div class="homework-list">
                            <?php foreach ($completed_homework as $hw): ?>
                                <div class="homework-item-card" style="border-left: 4px solid #16a34a; background: #f8fafc;">
                                    <div class="hw-header-flex">
                                        <div class="hw-title-box">
                                            <h4><?php echo sanitize($hw['title']); ?></h4>
                                            <p><?php echo sanitize($hw['subject']); ?></p>
                                        </div>
                                        <span class="badge badge-present"><i class="fa-solid fa-circle-check"></i> Submitted</span>
                                    </div>
                                    <div class="hw-desc" style="color: #64748b; font-size:0.85rem; border-bottom: 1px dashed #e2e8f0; padding-bottom:10px; margin-bottom:10px;">
                                        <strong>Task Description:</strong> <?php echo sanitize($hw['description']); ?>
                                    </div>
                                    <div style="font-size: 0.9rem; color: #334155; margin-bottom:10px;">
                                        <strong>Your Answers:</strong><br>
                                        <?php echo nl2br(sanitize($hw['submitted_text'])); ?>
                                    </div>
                                    <div class="hw-actions-bar" style="margin-top: 10px;">
                                        <div class="notice-meta">
                                            <i class="fa-solid fa-calendar"></i> Submitted at: <?php echo date('M d, Y h:i A', strtotime($hw['submitted_at'])); ?>
                                        </div>
                                        <?php if (!empty($hw['submitted_file_path'])): ?>
                                            <a href="<?php echo sanitize($hw['submitted_file_path']); ?>" target="_blank" class="btn-receipt">
                                                <i class="fa-solid fa-file-pdf"></i> View Submitted File
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #64748b; font-style: italic;">No completed submissions yet.</p>
                    <?php endif; ?>
                </div>

                <script>
                    function toggleSubmission(hwId) {
                        const form = document.getElementById('form-hw-' + hwId);
                        form.classList.toggle('active');
                    }
                </script>

            <?php elseif ($active_tab === 'timetable'): ?>
                <!-- Timetable Panel -->
                <div class="portal-card">
                    <h3><i class="fa-solid fa-calendar-days"></i> Class Weekly Timetable</h3>
                    
                    <div class="timetable-table-wrapper">
                        <table class="timetable-grid-table">
                            <thead>
                                <tr>
                                    <th>Day / Week</th>
                                    <th>Period 1<br><small>09:00 - 09:45 AM</small></th>
                                    <th>Period 2<br><small>09:45 - 10:30 AM</small></th>
                                    <th>Period 3<br><small>10:45 - 11:30 AM</small></th>
                                    <th>Period 4<br><small>11:30 - 12:15 PM</small></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($days as $day): ?>
                                    <tr>
                                        <td class="day-name"><strong><?php echo $day; ?></strong></td>
                                        <?php for ($p = 1; $p <= 4; $p++): ?>
                                            <?php 
                                            $subj = $weekly_timetable[$day][$p] ?? 'Free Period';
                                            $is_today = ($day === $current_day) && ($subj !== 'Free Period');
                                            ?>
                                            <td class="<?php echo $is_today ? 'active-subject' : ''; ?>">
                                                <?php echo sanitize($subj); ?>
                                            </td>
                                        <?php endfor; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($active_tab === 'results'): ?>
                <!-- Results & Exams Section -->
                <div class="portal-card">
                    <h3><i class="fa-solid fa-graduation-cap"></i> Academic Result Card Summary</h3>
                    
                    <?php if (!empty($all_results)): ?>
                        <div class="term-results-grid">
                            <?php foreach ($all_results as $res): ?>
                                <div class="term-result-card">
                                    <div class="term-result-header">
                                        <h4><?php echo sanitize($res['term']); ?></h4>
                                        <span class="badge <?php echo $res['status'] === 'pass' ? 'badge-present' : 'badge-absent'; ?>">
                                            <?php echo strtoupper(sanitize($res['status'])); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="results-summary-row">
                                        <div class="results-summary-badge">
                                            <span class="label">Total Marks</span>
                                            <span class="val"><?php echo sanitize($res['total_marks']); ?></span>
                                        </div>
                                        <div class="results-summary-badge">
                                            <span class="label">Percentage</span>
                                            <span class="val"><?php echo sanitize($res['percentage']); ?>%</span>
                                        </div>
                                        <div class="results-summary-badge">
                                            <span class="label">Overall Grade</span>
                                            <span class="val"><?php echo sanitize($res['grade']); ?></span>
                                        </div>
                                    </div>

                                    <div class="result-actions-flex">
                                        <a href="results.php?roll_no=<?php echo $student_roll; ?>&term=<?php echo urlencode($res['term']); ?>" target="_blank" class="btn-view-result">
                                            <i class="fa-solid fa-eye"></i> View Result Report
                                        </a>
                                        <a href="results.php?roll_no=<?php echo $student_roll; ?>&term=<?php echo urlencode($res['term']); ?>" target="_blank" class="btn-print-result" onclick="window.open(this.href); return false;">
                                            <i class="fa-solid fa-file-pdf"></i> Download Marksheet PDF
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #64748b; font-style: italic;">No academic report card marks published yet.</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($active_tab === 'fees'): ?>
                <!-- Fees Section -->
                <div class="portal-card">
                    <h3><i class="fa-solid fa-wallet"></i> Student Fee Structure</h3>
                    
                    <div class="fee-stats-bar">
                        <div class="fee-stat-card">
                            <span class="val" style="color: var(--primary-color);">$<?php echo number_format($total_fees, 2); ?></span>
                            <span class="lbl">Total Fees Assigned</span>
                        </div>
                        <div class="fee-stat-card">
                            <span class="val" style="color: #15803d;">$<?php echo number_format($paid_fees, 2); ?></span>
                            <span class="lbl">Total Paid Amount</span>
                        </div>
                        <div class="fee-stat-card">
                            <span class="val" style="color: #b91c1c;">$<?php echo number_format($pending_fees, 2); ?></span>
                            <span class="lbl">Total Pending Balance</span>
                        </div>
                    </div>

                    <h3><i class="fa-solid fa-list-check"></i> Fee Ledger Details</h3>
                    <?php if (!empty($fee_assignments)): ?>
                        <div class="ledger-table-wrapper">
                            <table class="ledger-table">
                                <thead>
                                    <tr>
                                        <th>Fee Component</th>
                                        <th>Assigned Amount</th>
                                        <th>Paid Amount</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Action / Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($fee_assignments as $fa): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo sanitize($fa['fee_head']); ?></strong><br>
                                                <small style="color: #64748b;"><?php echo sanitize($fa['fee_desc']); ?></small>
                                            </td>
                                            <td>$<?php echo number_format($fa['amount'], 2); ?></td>
                                            <td>$<?php echo number_format($fa['paid_amount'], 2); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($fa['due_date'])); ?></td>
                                            <td>
                                                <?php if ($fa['status'] === 'paid'): ?>
                                                    <span class="badge badge-present">Paid</span>
                                                <?php elseif ($fa['status'] === 'partial'): ?>
                                                    <span class="badge badge-late">Partial</span>
                                                <?php else: ?>
                                                    <span class="badge badge-absent">Due</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($fa['payments'])): ?>
                                                    <?php foreach ($fa['payments'] as $pay): ?>
                                                        <?php if (!empty($pay['receipt_file_path']) && file_exists($pay['receipt_file_path'])): ?>
                                                            <a href="<?php echo sanitize($pay['receipt_file_path']); ?>" target="_blank" class="btn-receipt" style="margin-bottom: 5px;">
                                                                <i class="fa-solid fa-download"></i> Receipt (<?php echo sanitize($pay['transaction_ref']); ?>)
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="javascript:void(0)" onclick="alert('Print receipt trigger: Ref <?php echo sanitize($pay['transaction_ref']); ?>. Amount: $<?php echo sanitize($pay['paid_amount']); ?> paid via <?php echo sanitize($pay['payment_method']); ?>.')" class="btn-receipt" style="margin-bottom: 5px;">
                                                                <i class="fa-solid fa-print"></i> Print Receipt
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <span style="color: #64748b; font-size: 0.85rem; font-style: italic;">No receipt</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="color: #64748b; font-style: italic;">No fee schedules assigned to your account.</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($active_tab === 'library'): ?>
                <!-- Digital Library resources -->
                <div class="portal-card">
                    <h3><i class="fa-solid fa-book"></i> Digital Library Resources</h3>
                    
                    <div class="library-tabs-nav">
                        <button class="lib-tab-btn active" onclick="filterLib('all')">All Materials</button>
                        <button class="lib-tab-btn" onclick="filterLib('ebook')">E-books</button>
                        <button class="lib-tab-btn" onclick="filterLib('pdf')">PDF Notes</button>
                        <button class="lib-tab-btn" onclick="filterLib('assignment')">Assignments</button>
                        <button class="lib-tab-btn" onclick="filterLib('paper')">Question Bank</button>
                    </div>

                    <?php if (!empty($library_resources)): ?>
                        <div class="library-cards-grid" id="library-container">
                            <?php foreach ($library_resources as $lib): ?>
                                <?php 
                                // Categorize for filtering
                                $cat = 'notes';
                                $title_lower = strtolower($lib['title']);
                                if ($lib['item_type'] === 'ebook') {
                                    $cat = 'ebook';
                                } elseif (strpos($title_lower, 'paper') !== false || strpos($title_lower, 'exam') !== false || strpos($title_lower, 'quiz') !== false) {
                                    $cat = 'paper';
                                } elseif (strpos($title_lower, 'assignment') !== false || strpos($title_lower, 'sheet') !== false || strpos($title_lower, 'workbook') !== false) {
                                    $cat = 'assignment';
                                } else {
                                    $cat = 'pdf';
                                }
                                ?>
                                <div class="lib-resource-card" data-cat="<?php echo $cat; ?>">
                                    <div class="lib-icon-wrap">
                                        <i class="<?php 
                                            echo $lib['item_type'] === 'ebook' ? 'fa-solid fa-book' : ($lib['item_type'] === 'pdf' ? 'fa-solid fa-file-pdf' : 'fa-solid fa-link'); 
                                        ?>"></i>
                                    </div>
                                    <div class="lib-item-details">
                                        <h4><?php echo sanitize($lib['title']); ?></h4>
                                        <p><?php echo sanitize($lib['subject']); ?> | <?php echo strtoupper($lib['item_type']); ?></p>
                                    </div>
                                    
                                    <?php if ($lib['item_type'] === 'pdf' && !empty($lib['file_path'])): ?>
                                        <a href="<?php echo sanitize($lib['file_path']); ?>" target="_blank" class="btn-receipt" style="background: var(--primary-color); color: white;">Download</a>
                                    <?php else: ?>
                                        <a href="<?php echo sanitize($lib['external_url']); ?>" target="_blank" class="btn-receipt" style="background: var(--primary-color); color: white;">Open Link</a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #64748b; font-style: italic;">No learning materials cataloged for your class.</p>
                    <?php endif; ?>
                </div>

                <script>
                    function filterLib(category) {
                        // Highlight button
                        const buttons = document.querySelectorAll('.lib-tab-btn');
                        buttons.forEach(btn => btn.classList.remove('active'));
                        event.target.classList.add('active');

                        // Filter cards
                        const cards = document.querySelectorAll('.lib-resource-card');
                        cards.forEach(card => {
                            if (category === 'all' || card.getAttribute('data-cat') === category) {
                                card.style.display = 'flex';
                            } else {
                                card.style.display = 'none';
                            }
                        });
                    }
                </script>

            <?php elseif ($active_tab === 'profile'): ?>
                <!-- Profile Section details -->
                <div class="profile-flex-layout">
                    
                    <!-- Left Photo Card -->
                    <div class="profile-avatar-card">
                        <div class="avatar-img-wrapper">
                            <?php if (!empty($student_info['photo_path']) && file_exists($student_info['photo_path'])): ?>
                                <img src="<?php echo sanitize($student_info['photo_path']); ?>" alt="Student Photo">
                            <?php else: ?>
                                <i class="fa-solid fa-user-graduate" style="font-size: 5rem; color: #94a3b8;"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <h4><?php echo sanitize($student_name); ?></h4>
                            <p>Roll No: <?php echo sanitize($student_roll); ?></p>
                            <p>Class: <?php echo sanitize($student_class); ?></p>
                        </div>
                        

                    </div>

                    <!-- Right Particulars and Credentials Card -->
                    <div>
                        <div class="portal-card" style="margin-bottom: 30px;">
                            <h3><i class="fa-solid fa-id-card"></i> Student Particulars</h3>
                            <table class="profile-details-table">
                                <tbody>
                                    <tr>
                                        <td class="field-label">Student Name</td>
                                        <td class="field-value"><?php echo sanitize($student_name); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Class Assigned</td>
                                        <td class="field-value"><?php echo sanitize($student_class); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Roll Number</td>
                                        <td class="field-value"><?php echo sanitize($student_roll); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Academic Session</td>
                                        <td class="field-value"><?php echo sanitize($student_info['session'] ?? '2026-2027'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Aadhar Number</td>
                                        <td class="field-value"><?php echo sanitize($student_info['aadhar_no'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Student Email</td>
                                        <td class="field-value"><?php echo sanitize($student_info['email'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Student Contact</td>
                                        <td class="field-value"><?php echo sanitize($student_info['phone'] ?? 'N/A'); ?></td>
                                    </tr>
                                </tbody>
                            </table>

                            <h3 style="margin-top: 30px;"><i class="fa-solid fa-user-friends"></i> Parent / Guardian Contact Details</h3>
                            <table class="profile-details-table">
                                <tbody>
                                    <tr>
                                        <td class="field-label">Father's Name</td>
                                        <td class="field-value"><?php echo sanitize($student_info['father_name'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Mother's Name</td>
                                        <td class="field-value"><?php echo sanitize($student_info['mother_name'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Parent Whatsapp No</td>
                                        <td class="field-value"><?php echo sanitize($student_info['whatsapp_no'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Residential Address</td>
                                        <td class="field-value"><?php echo sanitize($student_info['address'] ?? 'N/A'); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Change Password Card -->
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-lock"></i> Change Portal Password</h3>
                            <form method="POST" action="student-dashboard.php?tab=profile">
                                <div class="portal-form-group">
                                    <label class="form-label-custom">Current Password</label>
                                    <input type="password" name="current_password" class="portal-form-control" placeholder="Enter current password" required>
                                </div>
                                <div class="portal-form-group">
                                    <label class="form-label-custom">New Password</label>
                                    <input type="password" name="new_password" class="portal-form-control" placeholder="At least 6 characters long" required>
                                </div>
                                <div class="portal-form-group">
                                    <label class="form-label-custom">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="portal-form-control" placeholder="Retype new password" required>
                                </div>
                                <div class="form-actions-row">
                                    <button type="submit" name="change_password" class="portal-btn">
                                        <i class="fa-solid fa-key"></i> Update Security Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>

            <?php endif; ?>

        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
