<?php
require_once 'includes/db.php';

// Verify parent is logged in and password changed
check_portal_login('parent');

$parent_id = $_SESSION['parent_id'];
$parent_name = $_SESSION['parent_name'];

$success = '';
$error = '';

// Get active tab (default: overview)
$active_tab = isset($_GET['tab']) ? sanitize($_GET['tab']) : 'overview';

// 1. Fetch children mapped to this parent account
$children = [];
try {
    $stmt = $pdo->prepare("SELECT s.* FROM parent_students ps 
                           JOIN students s ON s.id = ps.student_id 
                           WHERE ps.parent_id = ?");
    $stmt->execute([$parent_id]);
    $children = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Failed to load child accounts: " . $e->getMessage();
}

// 2. Determine active child
$active_child_id = isset($_GET['child_id']) ? intval($_GET['child_id']) : (isset($_SESSION['active_child_id']) ? $_SESSION['active_child_id'] : null);

if (!$active_child_id && !empty($children)) {
    $active_child_id = $children[0]['id'];
}
$_SESSION['active_child_id'] = $active_child_id;

$child = null;
foreach ($children as $c) {
    if ($c['id'] == $active_child_id) {
        $child = $c;
        break;
    }
}

// If child not found but children exist, fallback
if (!$child && !empty($children)) {
    $child = $children[0];
    $active_child_id = $child['id'];
    $_SESSION['active_child_id'] = $active_child_id;
}

// Ensure upload directories exist
if (!file_exists('uploads/receipts')) {
    mkdir('uploads/receipts', 0777, true);
}

// ================= Handle POST Actions =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $child) {
    
    // A. Pay Fee (Simulated Card Payment)
    if (isset($_POST['pay_fee'])) {
        $fa_id = intval($_POST['fee_assignment_id']);
        $amount_to_pay = floatval($_POST['pay_amount']);
        $payment_method = sanitize($_POST['payment_method']);
        
        if ($amount_to_pay <= 0) {
            $error = "Invalid payment amount.";
        } else {
            try {
                // Fetch assignment details
                $fa_stmt = $pdo->prepare("SELECT amount, student_id FROM fee_assignments WHERE id = ? LIMIT 1");
                $fa_stmt->execute([$fa_id]);
                $fa_rec = $fa_stmt->fetch();
                
                if ($fa_rec && $fa_rec['student_id'] == $active_child_id) {
                    $total_amount = floatval($fa_rec['amount']);
                    
                    // Fetch existing payments
                    $pay_chk = $pdo->prepare("SELECT SUM(paid_amount) as total_paid FROM fee_payments WHERE fee_assignment_id = ?");
                    $pay_chk->execute([$fa_id]);
                    $existing_paid = floatval($pay_chk->fetchColumn());
                    
                    $remaining = $total_amount - $existing_paid;
                    
                    if ($amount_to_pay > $remaining) {
                        $error = "Payment amount exceeds the pending balance of $" . number_format($remaining, 2);
                    } else {
                        $pdo->beginTransaction();
                        
                        // Insert Payment
                        $txn_ref = 'TXN' . rand(100000, 999999);
                        $receipt_path = 'uploads/receipts/receipt_' . $fa_id . '_' . time() . '.pdf';
                        
                        // Touch a mock receipt file
                        file_put_contents($receipt_path, "%PDF-1.4 mock paid receipt transaction ref: $txn_ref. Child: " . $child['name']);
                        
                        $ins_pay = $pdo->prepare("INSERT INTO fee_payments (fee_assignment_id, paid_amount, payment_method, transaction_ref, receipt_file_path) VALUES (?, ?, ?, ?, ?)");
                        $ins_pay->execute([$fa_id, $amount_to_pay, $payment_method, $txn_ref, $receipt_path]);
                        
                        // Recalculate status
                        $new_total_paid = $existing_paid + $amount_to_pay;
                        if ($new_total_paid >= $total_amount) {
                            $new_status = 'paid';
                        } else {
                            $new_status = 'partial';
                        }
                        
                        $up_fa = $pdo->prepare("UPDATE fee_assignments SET status = ? WHERE id = ?");
                        $up_fa->execute([$new_status, $fa_id]);
                        
                        $pdo->commit();
                        $success = "Payment simulated successfully! Transaction Ref: $txn_ref. Mock receipt generated.";
                    }
                } else {
                    $error = "Fee assignment not found or mismatch.";
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = "Payment failed: " . $e->getMessage();
            }
        }
    }

    // B. Send Message to Teacher
    if (isset($_POST['send_message'])) {
        $teacher_id = intval($_POST['teacher_id']);
        $message_content = sanitize($_POST['message_content']);
        
        if (empty($message_content) || !$teacher_id) {
            $error = "Message content and teacher selection are required.";
        } else {
            try {
                // Find or create thread
                $th_stmt = $pdo->prepare("SELECT id FROM message_threads WHERE parent_id = ? AND teacher_id = ? AND student_id = ? LIMIT 1");
                $th_stmt->execute([$parent_id, $teacher_id, $active_child_id]);
                $thread_id = $th_stmt->fetchColumn();
                
                if (!$thread_id) {
                    $ins_th = $pdo->prepare("INSERT INTO message_threads (parent_id, teacher_id, student_id) VALUES (?, ?, ?)");
                    $ins_th->execute([$parent_id, $teacher_id, $active_child_id]);
                    $thread_id = $pdo->lastInsertId();
                }
                
                // Insert message
                $ins_msg = $pdo->prepare("INSERT INTO messages (thread_id, sender_role, sender_id, content) VALUES (?, 'parent', ?, ?)");
                $ins_msg->execute([$thread_id, $parent_id, $message_content]);
                
                $success = "Message sent successfully!";
            } catch (Exception $e) {
                $error = "Failed to send message: " . $e->getMessage();
            }
        }
    }

    // C. Book PTM Meeting
    if (isset($_POST['book_ptm'])) {
        $teacher_id = intval($_POST['teacher_id']);
        $booking_date = sanitize($_POST['booking_date']);
        $booking_time = sanitize($_POST['booking_time']);
        $remarks = sanitize($_POST['remarks']);
        
        if (empty($booking_date) || empty($booking_time) || !$teacher_id) {
            $error = "Teacher, Date, and Time are required for PTM booking.";
        } else {
            try {
                $ins_ptm = $pdo->prepare("INSERT INTO ptm_bookings (parent_id, student_id, teacher_id, booking_date, booking_time, status, remarks) 
                                           VALUES (?, ?, ?, ?, ?, 'pending', ?)");
                $ins_ptm->execute([$parent_id, $active_child_id, $teacher_id, $booking_date, $booking_time, $remarks]);
                
                $success = "PTM meeting appointment request submitted successfully!";
            } catch (Exception $e) {
                $error = "Failed to book meeting: " . $e->getMessage();
            }
        }
    }
}

// ================= Fetch Data for Selected Child =================
$attendance_pct = 100.0;
$present_count = 0;
$absent_count = 0;
$late_count = 0;
$attendance_alert = false;
$attendance_records = [];

$pending_hw_count = 0;
$homework_list = [];

$upcoming_exams_count = 0;
$upcoming_exams = [];

$new_notices_count = 0;
$categorized_notices = [
    'Holiday' => [],
    'Exam' => [],
    'PTM' => [],
    'Reminder' => [],
    'General' => []
];

$results_summary = [];

$fee_assignments = [];
$total_fees = 0.0;
$paid_fees = 0.0;
$pending_fees = 0.0;

$timetable_slots = [];
$weekly_timetable = [];

$teachers_list = [];
$message_threads = [];
$ptm_bookings = [];

$bus_info = null;

if ($child) {
    $class = $child['class'];
    
    // 1. Fetch Attendance counters
    try {
        $att_stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM attendance_records WHERE student_id = ? GROUP BY status");
        $att_stmt->execute([$active_child_id]);
        $att_counts = $att_stmt->fetchAll();
        
        foreach ($att_counts as $row) {
            if ($row['status'] === 'present') $present_count = intval($row['count']);
            elseif ($row['status'] === 'absent') $absent_count = intval($row['count']);
            elseif ($row['status'] === 'late') $late_count = intval($row['count']);
        }
        $total_days = $present_count + $absent_count + $late_count;
        if ($total_days > 0) {
            $attendance_pct = round((($present_count + $late_count) / $total_days) * 100, 1);
            if ($attendance_pct < 75.0) {
                $attendance_alert = true;
            }
        }
        
        // Fetch detailed logs
        $logs_stmt = $pdo->prepare("SELECT * FROM attendance_records WHERE student_id = ? ORDER BY date DESC");
        $logs_stmt->execute([$active_child_id]);
        $attendance_records = $logs_stmt->fetchAll();
    } catch (Exception $e) {}

    // 2. Fetch Homework
    try {
        $hw_stmt = $pdo->prepare("
            SELECT hw.*, hs.submitted_at 
            FROM homework hw 
            LEFT JOIN homework_submissions hs ON hw.id = hs.homework_id AND hs.student_id = ?
            WHERE hw.class = ? 
            ORDER BY hw.due_date ASC
        ");
        $hw_stmt->execute([$active_child_id, $class]);
        $homework_list = $hw_stmt->fetchAll();
        
        foreach ($homework_list as $hw) {
            if (!$hw['submitted_at'] && strtotime($hw['due_date']) >= strtotime(date('Y-m-d'))) {
                $pending_hw_count++;
            }
        }
    } catch (Exception $e) {}

    // 3. Fetch Upcoming Exams
    try {
        $ex_stmt = $pdo->prepare("SELECT * FROM exams WHERE class = ? AND exam_date >= CURDATE() ORDER BY exam_date ASC");
        $ex_stmt->execute([$class]);
        $upcoming_exams = $ex_stmt->fetchAll();
        $upcoming_exams_count = count($upcoming_exams);
    } catch (Exception $e) {}

    // 4. Fetch Notices
    try {
        $nt_stmt = $pdo->prepare("SELECT * FROM notices ORDER BY id DESC LIMIT 15");
        $nt_stmt->execute();
        $all_notices = $nt_stmt->fetchAll();
        $new_notices_count = count($all_notices);
        
        foreach ($all_notices as $notice) {
            $title = strtolower($notice['title']);
            $content = strtolower($notice['content']);
            
            if (strpos($title, 'holiday') !== false || strpos($content, 'holiday') !== false || strpos($title, 'vacation') !== false || strpos($content, 'vacation') !== false) {
                $categorized_notices['Holiday'][] = $notice;
            } elseif (strpos($title, 'exam') !== false || strpos($content, 'exam') !== false || strpos($title, 'test') !== false || strpos($content, 'test') !== false) {
                $categorized_notices['Exam'][] = $notice;
            } elseif (strpos($title, 'ptm') !== false || strpos($content, 'ptm') !== false || strpos($title, 'meeting') !== false || strpos($content, 'meeting') !== false) {
                $categorized_notices['PTM'][] = $notice;
            } elseif (strpos($title, 'fee') !== false || strpos($content, 'fee') !== false || strpos($title, 'reminder') !== false || strpos($content, 'reminder') !== false) {
                $categorized_notices['Reminder'][] = $notice;
            } else {
                $categorized_notices['General'][] = $notice;
            }
        }
    } catch (Exception $e) {}

    // 5. Fetch Results
    try {
        $res_stmt = $pdo->prepare("SELECT * FROM results WHERE student_id = ? ORDER BY id ASC");
        $res_stmt->execute([$active_child_id]);
        $results_summary = $res_stmt->fetchAll();
    } catch (Exception $e) {}

    // 6. Fetch Fee Structure
    try {
        $fee_stmt = $pdo->prepare("
            SELECT fa.*, fh.name as fee_head, fh.description as fee_desc 
            FROM fee_assignments fa 
            JOIN fee_heads fh ON fa.fee_head_id = fh.id 
            WHERE fa.student_id = ? 
            ORDER BY fa.due_date ASC
        ");
        $fee_stmt->execute([$active_child_id]);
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
    } catch (Exception $e) {}

    // 7. Fetch Timetable
    $current_day = date('l');
    try {
        $tt_stmt = $pdo->prepare("
            SELECT ts.* 
            FROM timetable_slots ts 
            JOIN timetables t ON ts.timetable_id = t.id 
            WHERE t.class = ? AND ts.day_of_week = ? 
            ORDER BY ts.period_no ASC
        ");
        $tt_stmt->execute([$class, $current_day]);
        $timetable_slots = $tt_stmt->fetchAll();
        
        // Fetch all slots
        $all_slots_stmt = $pdo->prepare("
            SELECT ts.* 
            FROM timetable_slots ts 
            JOIN timetables t ON ts.timetable_id = t.id 
            WHERE t.class = ? 
            ORDER BY ts.period_no ASC
        ");
        $all_slots_stmt->execute([$class]);
        $all_slots = $all_slots_stmt->fetchAll();
        foreach ($all_slots as $slot) {
            $weekly_timetable[$slot['day_of_week']][$slot['period_no']] = $slot['subject'];
        }
    } catch (Exception $e) {}

    // 8. Fetch Teachers, Messages & PTM Requests
    try {
        $teachers_list = $pdo->query("SELECT * FROM teacher_accounts ORDER BY teacher_name ASC")->fetchAll();
        
        $th_stmt = $pdo->prepare("
            SELECT mt.*, ta.teacher_name, ta.email 
            FROM message_threads mt 
            JOIN teacher_accounts ta ON ta.id = mt.teacher_id 
            WHERE mt.parent_id = ? AND mt.student_id = ?
        ");
        $th_stmt->execute([$parent_id, $active_child_id]);
        $threads = $th_stmt->fetchAll();
        
        foreach ($threads as $t) {
            $msg_stmt = $pdo->prepare("SELECT * FROM messages WHERE thread_id = ? ORDER BY sent_at ASC");
            $msg_stmt->execute([$t['id']]);
            $t['messages'] = $msg_stmt->fetchAll();
            $message_threads[] = $t;
        }
        
        $ptm_stmt = $pdo->prepare("
            SELECT pb.*, ta.teacher_name 
            FROM ptm_bookings pb 
            JOIN teacher_accounts ta ON ta.id = pb.teacher_id 
            WHERE pb.parent_id = ? AND pb.student_id = ? 
            ORDER BY pb.booking_date DESC
        ");
        $ptm_stmt->execute([$parent_id, $active_child_id]);
        $ptm_bookings = $ptm_stmt->fetchAll();
    } catch (Exception $e) {}

    // 9. Fetch Transport Location
    try {
        $trans_stmt = $pdo->prepare("
            SELECT sbm.stop_name, bv.bus_label, bv.plate_no, bv.driver_name, bv.driver_phone, br.route_name 
            FROM student_bus_map sbm 
            JOIN bus_vehicles bv ON bv.id = sbm.bus_id 
            JOIN bus_routes br ON br.bus_id = bv.id 
            WHERE sbm.student_id = ? LIMIT 1
        ");
        $trans_stmt->execute([$active_child_id]);
        $bus_info = $trans_stmt->fetch();
    } catch (Exception $e) {}
}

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
    <title>Parent Dashboard - <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></title>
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

        @media (max-width: 992px) {
            .dashboard-container {
                grid-template-columns: 1fr;
            }
        }

        /* Sidebar Portal */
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

        /* Child Selector Panel */
        .child-selector-strip {
            display: flex;
            gap: 16px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .child-selector-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 14px 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            flex: 1;
            min-width: 200px;
            max-width: 320px;
        }

        .child-selector-card.active, .child-selector-card:hover {
            border-color: var(--secondary-color);
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .child-selector-card.active {
            background: rgba(234, 179, 8, 0.05);
            border-width: 2px;
        }

        .child-selector-card .child-avatar {
            width: 44px;
            height: 44px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.25rem;
            font-family: 'Fredoka', sans-serif;
        }

        .child-selector-card.active .child-avatar {
            background: var(--secondary-color);
            color: var(--text-dark);
        }

        .child-selector-details h4 {
            font-size: 0.95rem;
            font-weight: 750;
            margin: 0 0 3px;
        }

        .child-selector-details p {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin: 0;
            font-weight: 600;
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
            transition: transform 0.2s ease;
        }

        .portal-stat-card:hover {
            transform: translateY(-2px);
        }

        .portal-stat-info h4 {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: var(--text-muted);
            margin: 0 0 6px;
            font-weight: 700;
        }

        .portal-stat-info span {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--primary-color);
            font-family: 'Fredoka', sans-serif;
            display: block;
        }

        .portal-stat-icon {
            font-size: 1.8rem;
            color: var(--secondary-color);
            opacity: 0.85;
        }

        /* Warning alert banner */
        .attendance-alert-banner {
            background-color: #fef2f2;
            border: 1px solid #fee2e2;
            color: #b91c1c;
            border-radius: 12px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            font-weight: 700;
            font-size: 0.95rem;
        }

        .attendance-alert-banner i {
            font-size: 1.5rem;
        }

        /* Widgets grid */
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

        /* Custom tables */
        .table-custom {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .table-custom th, .table-custom td {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.9rem;
        }

        .table-custom th {
            background-color: #f8fafc;
            font-weight: 750;
            color: var(--primary-color);
        }

        /* Forms */
        .portal-form-group {
            margin-bottom: 20px;
        }

        .portal-form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            font-size: 0.95rem;
            color: #334155;
        }

        .portal-form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .portal-form-control:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(234, 179, 8, 0.15);
        }

        .portal-btn {
            background-color: var(--primary-color);
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .portal-btn:hover {
            background-color: var(--primary-light);
            transform: translateY(-1px);
        }

        .portal-btn-secondary {
            background-color: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        .portal-btn-secondary:hover {
            background-color: #e2e8f0;
        }

        /* Attendance Progress Ring & Counters Layout */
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

        .badge-present { background-color: #dcfce7; color: #15803d; }
        .badge-absent { background-color: #fee2e2; color: #b91c1c; }
        .badge-late { background-color: #fef9c3; color: #a16207; }
        .badge-due { background-color: #fee2e2; color: #b91c1c; }
        .badge-paid { background-color: #dcfce7; color: #15803d; }
        .badge-partial { background-color: #eff6ff; color: #1d4ed8; }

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
        }

        .period-time {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--primary-color);
            background: rgba(13, 44, 84, 0.06);
            padding: 6px 12px;
            border-radius: 20px;
        }

        /* Weekly timetable grid */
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

        /* Results report cards */
        .term-results-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        @media (max-width: 768px) {
            .term-results-grid {
                grid-template-columns: 1fr;
            }
        }

        .term-result-card {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .term-result-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1.5px solid #f1f5f9;
            padding-bottom: 8px;
        }

        .term-result-header h4 {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--primary-color);
            margin: 0;
        }

        .results-summary-row {
            display: flex;
            gap: 12px;
        }

        .results-summary-badge {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            border-radius: 6px;
            text-align: center;
            flex: 1;
        }

        .results-summary-badge .label {
            font-size: 0.65rem;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 700;
            display: block;
        }

        .results-summary-badge .val {
            font-size: 1rem;
            font-weight: 800;
            color: var(--primary-color);
        }

        .result-actions-flex {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 5px;
        }

        .btn-view-result {
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.8rem;
        }

        /* Fee Summary elements */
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

        /* Fee Pay Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-content-card {
            background: #ffffff;
            border-radius: 16px;
            width: 100%;
            max-width: 500px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            animation: modalSlideUp 0.3s ease;
        }

        @keyframes modalSlideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--primary-color);
            margin: 0;
        }

        .modal-close-btn {
            background: none;
            border: none;
            font-size: 1.25rem;
            color: #64748b;
            cursor: pointer;
        }

        .btn-receipt-download {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--primary-color);
            background: rgba(13, 44, 84, 0.05);
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .btn-receipt-download:hover {
            background: rgba(13, 44, 84, 0.1);
        }

        /* Notices Categorization Board */
        .notice-category-strip {
            display: flex;
            gap: 10px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 12px;
            margin-bottom: 24px;
            overflow-x: auto;
        }

        .notice-cat-btn {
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

        .notice-cat-btn.active, .notice-cat-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .notices-display-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .notice-board-card {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 22px;
            background: #ffffff;
            transition: transform 0.2s ease;
        }

        .notice-board-card:hover {
            transform: translateX(4px);
        }

        .notice-board-card h4 {
            font-size: 1rem;
            font-weight: 800;
            margin: 0 0 8px;
            color: var(--primary-color);
        }

        .notice-board-card p {
            font-size: 0.88rem;
            color: #475569;
            line-height: 1.45;
            margin: 0 0 12px;
        }

        /* Chat bubbles */
        .communication-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 992px) {
            .communication-grid {
                grid-template-columns: 1fr;
            }
        }

        .chat-box-wrap {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            height: 420px;
            display: flex;
            flex-direction: column;
            background: #f8fafc;
        }

        .chat-header {
            background: #ffffff;
            padding: 14px 20px;
            border-bottom: 1px solid var(--border-color);
            border-radius: 12px 12px 0 0;
            font-weight: 750;
            font-size: 0.95rem;
            color: var(--primary-color);
        }

        .chat-body-logs {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .chat-bubble {
            max-width: 80%;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.88rem;
            line-height: 1.4;
        }

        .chat-bubble.parent {
            align-self: flex-end;
            background: var(--primary-color);
            color: white;
            border-bottom-right-radius: 2px;
        }

        .chat-bubble.teacher {
            align-self: flex-start;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid var(--border-color);
            border-bottom-left-radius: 2px;
        }

        .chat-bubble-time {
            font-size: 0.65rem;
            opacity: 0.75;
            display: block;
            text-align: right;
            margin-top: 4px;
            font-weight: 600;
        }

        .chat-footer-form {
            background: #ffffff;
            padding: 14px;
            border-top: 1px solid var(--border-color);
            border-radius: 0 0 12px 12px;
        }

        .chat-input-row {
            display: flex;
            gap: 10px;
        }

        .chat-input-row textarea {
            flex: 1;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 0.9rem;
            resize: none;
            height: 38px;
            box-sizing: border-box;
        }

        .chat-input-row textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .btn-chat-send {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 0 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-chat-send:hover {
            background: var(--primary-light);
        }

        .ptm-table-list {
            margin-top: 20px;
            max-height: 250px;
            overflow-y: auto;
            border: 1px solid var(--border-color);
            border-radius: 8px;
        }

        /* Real-time transport simulation */
        .transport-tracking-box {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
        }

        @media (max-width: 992px) {
            .transport-tracking-box {
                grid-template-columns: 1fr;
            }
        }

        .live-map-simulator-panel {
            background: #f1f5f9;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            height: 300px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .tracking-route-path {
            position: absolute;
            width: 80%;
            height: 4px;
            background: #cbd5e1;
            top: 50%;
            left: 10%;
            transform: translateY(-50%);
            border-radius: 2px;
        }

        .tracking-stop-point {
            position: absolute;
            width: 16px;
            height: 16px;
            background: var(--primary-color);
            border: 3px solid white;
            border-radius: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            box-shadow: var(--shadow-sm);
        }

        .tracking-stop-point.start { left: 10%; }
        .tracking-stop-point.mid { left: 50%; }
        .tracking-stop-point.end { left: 90%; }

        .tracking-stop-label {
            position: absolute;
            font-size: 0.75rem;
            font-weight: 700;
            color: #64748b;
            top: 60%;
            transform: translateX(-50%);
            white-space: nowrap;
        }

        .tracking-stop-label.start { left: 10%; }
        .tracking-stop-label.mid { left: 50%; }
        .tracking-stop-label.end { left: 90%; }

        .tracking-bus-icon {
            position: absolute;
            width: 32px;
            height: 32px;
            background: var(--secondary-color);
            color: var(--text-dark);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            top: 50%;
            transform: translate(-50%, -50%);
            box-shadow: 0 4px 10px rgba(234, 179, 8, 0.4);
            animation: busMove 8s infinite alternate ease-in-out;
            z-index: 10;
        }

        @keyframes busMove {
            0% { left: 10%; }
            50% { left: 50%; }
            100% { left: 75%; }
        }

        .tracking-eta-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: #16a34a;
            color: white;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 750;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Profile details */
        .profile-flex-layout {
            display: grid;
            grid-template-columns: 1fr 2.5fr;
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
            height: fit-content;
        }

        .avatar-img-wrapper {
            width: 120px;
            height: 120px;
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
            font-size: 4.5rem;
            color: #94a3b8;
        }

        .profile-avatar-card h4 {
            font-size: 1.2rem;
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

        /* Downloads previews */
        .downloads-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        @media (max-width: 768px) {
            .downloads-grid {
                grid-template-columns: 1fr;
            }
        }

        .download-action-card {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            background: #f8fafc;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            transition: all 0.2s ease;
        }

        .download-action-card:hover {
            border-color: var(--secondary-color);
            box-shadow: var(--shadow-sm);
            transform: translateY(-1px);
        }

        .download-action-card i {
            font-size: 2.2rem;
            color: var(--primary-color);
        }

        .download-action-card h4 {
            font-size: 0.95rem;
            font-weight: 750;
            margin: 0;
        }

        .download-action-card p {
            font-size: 0.8rem;
            color: #64748b;
            margin: 0 0 6px;
        }

        .printable-card-preview {
            border: 2px dashed #cbd5e1;
            padding: 24px;
            border-radius: 12px;
            background: #ffffff;
            margin-top: 25px;
            display: none;
        }

        .printable-card-preview.active {
            display: block;
        }

        .id-card-frame {
            border: 2px solid #0f172a;
            border-radius: 10px;
            width: 320px;
            padding: 20px;
            background: #fff;
            margin: 0 auto;
            position: relative;
            box-shadow: var(--shadow-md);
        }

        .id-card-header {
            text-align: center;
            border-bottom: 2px solid var(--secondary-color);
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .id-card-header h5 {
            font-size: 0.85rem;
            font-weight: 800;
            color: var(--primary-color);
            text-transform: uppercase;
            margin: 0;
        }

        .id-card-header p {
            font-size: 0.6rem;
            color: #64748b;
            margin: 1px 0 0;
            font-weight: 600;
        }

        .id-card-body {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .id-card-avatar {
            width: 70px;
            height: 70px;
            border-radius: 4px;
            border: 1.5px solid #cbd5e1;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
        }

        .id-card-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .id-card-avatar i {
            font-size: 2.5rem;
            color: #cbd5e1;
        }

        .id-card-details {
            font-size: 0.72rem;
            flex: 1;
        }

        .id-card-details table {
            width: 100%;
        }

        .id-card-details td {
            padding: 3px 0;
        }

        .id-card-details td.lbl {
            font-weight: 700;
            color: #475569;
            width: 80px;
        }

        .admit-card-frame {
            border: 2px solid #0f172a;
            padding: 30px;
            background: #ffffff;
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 0 auto;
        }

        .bonafide-frame {
            border: 1px solid #cbd5e1;
            padding: 40px;
            background: #ffffff;
            font-family: 'Times New Roman', Times, serif;
            max-width: 650px;
            margin: 0 auto;
            line-height: 1.8;
            font-size: 1.05rem;
            text-align: justify;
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

        /* Media Query for clean card printing */
        @media print {
            body * {
                visibility: hidden;
            }
            .printable-card-preview.active, .printable-card-preview.active * {
                visibility: visible;
            }
            .printable-card-preview.active {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .printable-card-preview.active button {
                display: none !important;
            }
            .printable-card-preview.active h4 {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="dashboard-container">
        
        <!-- Sidebar Menu Panel -->
        <aside class="sidebar-portal">
            <div>
                <h3>Parent Portal</h3>
                <ul class="portal-menu">
                    <li>
                        <a href="parent-dashboard.php?tab=overview" class="portal-menu-link <?php echo $active_tab === 'overview' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-gauge"></i> Dashboard Home
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=progress" class="portal-menu-link <?php echo $active_tab === 'progress' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-graduation-cap"></i> Academic Progress
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=attendance" class="portal-menu-link <?php echo $active_tab === 'attendance' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-calendar-check"></i> Attendance Details
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=fees" class="portal-menu-link <?php echo $active_tab === 'fees' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-credit-card"></i> Fee Management
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=homework" class="portal-menu-link <?php echo $active_tab === 'homework' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-book-open"></i> Homework & Timetable
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=notices" class="portal-menu-link <?php echo $active_tab === 'notices' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-bullhorn"></i> Notices Board
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=communication" class="portal-menu-link <?php echo $active_tab === 'communication' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-message"></i> Teacher Chat & PTM
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=transport" class="portal-menu-link <?php echo $active_tab === 'transport' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-bus"></i> Transport Tracking
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=profile" class="portal-menu-link <?php echo $active_tab === 'profile' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-user-circle"></i> Student Profile
                        </a>
                    </li>
                    <li>
                        <a href="parent-dashboard.php?tab=downloads" class="portal-menu-link <?php echo $active_tab === 'downloads' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-download"></i> Downloads Center
                        </a>
                    </li>
                </ul>
            </div>
            
            <a href="logout-portal.php" class="btn-logout-portal" style="margin-top: auto;">
                <i class="fa-solid fa-power-off"></i> Log Out
            </a>
        </aside>

        <!-- Workspace Panel -->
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

            <!-- Child Selector Panel -->
            <?php if (!empty($children)): ?>
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 750; color: var(--primary-color); margin-top: 0; margin-bottom: 12px; font-family:'Outfit', sans-serif;">Select Child Profile:</h3>
                    <div class="child-selector-strip">
                        <?php foreach ($children as $c): ?>
                            <a href="parent-dashboard.php?tab=<?php echo $active_tab; ?>&child_id=<?php echo $c['id']; ?>" class="child-selector-card <?php echo $c['id'] == $active_child_id ? 'active' : ''; ?>">
                                <div class="child-avatar">
                                    <?php echo strtoupper(substr($c['name'], 0, 1)); ?>
                                </div>
                                <div class="child-selector-details">
                                    <h4><?php echo sanitize($c['name']); ?></h4>
                                    <p><?php echo sanitize($c['class']); ?> | Roll: <?php echo sanitize($c['roll_no']); ?></p>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Active Child Workspaces -->
            <?php if (!$child): ?>
                <div class="portal-card" style="text-align: center; padding: 50px;">
                    <i class="fa-solid fa-circle-exclamation" style="font-size: 3rem; color: #94a3b8; margin-bottom: 16px;"></i>
                    <h2 style="color: var(--primary-color);">No Child Profiles Associated</h2>
                    <p style="color: #64748b; margin-top: 8px;">Please contact the school office to associate your children with this parent email.</p>
                </div>
            <?php else: ?>

                <!-- Tab: Overview -->
                <?php if ($active_tab === 'overview'): ?>
                    <!-- Welcome Card -->
                    <div class="welcome-card">
                        <div>
                            <h1>Welcome back, <?php echo sanitize($parent_name); ?>!</h1>
                            <p>Currently viewing profile of: <strong><?php echo sanitize($child['name']); ?></strong> (<?php echo sanitize($child['class']); ?>)</p>
                        </div>
                    </div>

                    <!-- Low attendance alert banner -->
                    <?php if ($attendance_alert): ?>
                        <div class="attendance-alert-banner">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <div>
                                Attendance Alert: <?php echo sanitize($child['name']); ?>'s attendance is currently <strong><?php echo $attendance_pct; ?>%</strong>, which is below the minimum required 75%. Please ensure regular attendance.
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Top Stats Cards -->
                    <div class="portal-stats-grid">
                        <div class="portal-stat-card">
                            <div class="portal-stat-info">
                                <h4>Child & Class</h4>
                                <span><?php echo sanitize($child['name']); ?></span>
                                <small style="color: #64748b; font-weight:600;"><?php echo sanitize($child['class']); ?></small>
                            </div>
                            <div class="portal-stat-icon"><i class="fa-solid fa-child"></i></div>
                        </div>
                        <div class="portal-stat-card">
                            <div class="portal-stat-info">
                                <h4>Attendance %</h4>
                                <span style="color: <?php echo $attendance_alert ? '#dc2626' : '#16a34a'; ?>;"><?php echo $attendance_pct; ?>%</span>
                            </div>
                            <div class="portal-stat-icon"><i class="fa-solid fa-calendar-check"></i></div>
                        </div>
                        <div class="portal-stat-card">
                            <div class="portal-stat-info">
                                <h4>Fee Due</h4>
                                <span>$<?php echo number_format($pending_fees, 2); ?></span>
                            </div>
                            <div class="portal-stat-icon"><i class="fa-solid fa-credit-card"></i></div>
                        </div>
                        <div class="portal-stat-card">
                            <div class="portal-stat-info">
                                <h4>Upcoming Exam</h4>
                                <span><?php echo $upcoming_exams_count; ?> Scheduled</span>
                            </div>
                            <div class="portal-stat-icon"><i class="fa-solid fa-file-invoice"></i></div>
                        </div>
                        <div class="portal-stat-card">
                            <div class="portal-stat-info">
                                <h4>New Notices</h4>
                                <span><?php echo $new_notices_count; ?> Posted</span>
                            </div>
                            <div class="portal-stat-icon"><i class="fa-solid fa-bullhorn"></i></div>
                        </div>
                    </div>

                    <!-- Widgets Grid -->
                    <div class="widgets-grid">
                        <!-- Daily Timetable Widget -->
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-calendar-day"></i> Today's Schedule</h3>
                            <?php if (!empty($timetable_slots)): ?>
                                <div class="timetable-timeline">
                                    <?php foreach ($timetable_slots as $slot): ?>
                                        <div class="timetable-period-item">
                                            <div class="period-number"><?php echo $slot['period_no']; ?></div>
                                            <div class="period-info">
                                                <h4><?php echo sanitize($slot['subject']); ?></h4>
                                                <p>Class Lecture</p>
                                            </div>
                                            <div class="period-time">
                                                <?php 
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
                                <p style="color: #64748b; font-style: italic;"><i class="fa-solid fa-couch"></i> No scheduled lectures for today (weekend or break).</p>
                            <?php endif; ?>
                        </div>

                        <!-- Notices Widget -->
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-bullhorn"></i> Latest Notices</h3>
                            <div class="timetable-timeline">
                                <?php 
                                $preview_notices = array_slice(array_merge(
                                    $categorized_notices['Holiday'], 
                                    $categorized_notices['Exam'], 
                                    $categorized_notices['PTM'],
                                    $categorized_notices['Reminder']
                                ), 0, 3);
                                if (!empty($preview_notices)):
                                    foreach ($preview_notices as $not):
                                ?>
                                    <div class="timetable-period-item" style="border-left: 4px solid var(--secondary-color);">
                                        <div class="period-info">
                                            <h4 style="margin: 0 0 2px;"><?php echo sanitize($not['title']); ?></h4>
                                            <p><?php echo substr(sanitize($not['content']), 0, 80); ?>...</p>
                                        </div>
                                        <a href="parent-dashboard.php?tab=notices" class="btn-receipt-download">Read</a>
                                    </div>
                                <?php 
                                    endforeach;
                                else:
                                ?>
                                    <p style="color: #64748b; font-style: italic;">No specific alerts or notices.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                <!-- Tab: Progress -->
                <?php elseif ($active_tab === 'progress'): ?>
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-graduation-cap"></i> Child Academic Progress (Results)</h3>
                        
                        <?php if (!empty($results_summary)): ?>
                            <div class="term-results-grid">
                                <?php foreach ($results_summary as $res): ?>
                                    <div class="term-result-card">
                                        <div class="term-result-header">
                                            <h4><?php echo sanitize($res['term']); ?></h4>
                                            <span class="badge <?php echo $res['status'] === 'pass' ? 'badge-present' : 'badge-absent'; ?>">
                                                <?php echo strtoupper(sanitize($res['status'])); ?>
                                            </span>
                                        </div>
                                        <div class="results-summary-row">
                                            <div class="results-summary-badge">
                                                <span class="label">Total Score</span>
                                                <span class="val"><?php echo sanitize($res['total_marks']); ?></span>
                                            </div>
                                            <div class="results-summary-badge">
                                                <span class="label">Percentage</span>
                                                <span class="val"><?php echo sanitize($res['percentage']); ?>%</span>
                                            </div>
                                            <div class="results-summary-badge">
                                                <span class="label">Grade</span>
                                                <span class="val"><?php echo sanitize($res['grade']); ?></span>
                                            </div>
                                        </div>
                                        <div class="result-actions-flex">
                                            <a href="results.php?roll_no=<?php echo $child['roll_no']; ?>&term=<?php echo urlencode($res['term']); ?>" target="_blank" class="btn-view-result portal-btn">
                                                View Result
                                            </a>
                                            <a href="results.php?roll_no=<?php echo $child['roll_no']; ?>&term=<?php echo urlencode($res['term']); ?>" target="_blank" class="btn-view-result portal-btn portal-btn-secondary" onclick="window.open(this.href); return false;">
                                                Download Marksheet
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #64748b; font-style: italic;">No academic report card marks published yet.</p>
                        <?php endif; ?>
                    </div>

                <!-- Tab: Attendance -->
                <?php elseif ($active_tab === 'attendance'): ?>
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-calendar-check"></i> Monthly Attendance Chart</h3>
                        
                        <div class="attendance-flex">
                            <div class="progress-ring-box">
                                <svg width="150" height="150" viewBox="0 0 150 150">
                                    <circle cx="75" cy="75" r="65" stroke="#cbd5e1" stroke-width="12" fill="transparent" />
                                    <circle cx="75" cy="75" r="65" stroke="<?php echo $attendance_alert ? '#dc2626' : 'var(--secondary-color)'; ?>" stroke-width="12" fill="transparent"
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
                                    <span class="label">Late/Leave Days</span>
                                </div>
                            </div>
                        </div>

                        <?php if ($attendance_alert): ?>
                            <div class="attendance-alert-banner" style="margin-bottom: 25px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <div>
                                    Attendance Alert: Attendance is below 75%. Please contact the class coordinator.
                                </div>
                            </div>
                        <?php endif; ?>

                        <h3><i class="fa-solid fa-clock-rotate-left"></i> Attendance Logs History</h3>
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
                            <p style="color: #64748b; font-style: italic;">No attendance logs loaded.</p>
                        <?php endif; ?>
                    </div>

                <!-- Tab: Fees -->
                <?php elseif ($active_tab === 'fees'): ?>
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-wallet"></i> Fee Management</h3>
                        <div class="fee-stats-bar">
                            <div class="fee-stat-card">
                                <span class="val">$<?php echo number_format($total_fees, 2); ?></span>
                                <span class="lbl">Total Fee</span>
                            </div>
                            <div class="fee-stat-card">
                                <span class="val" style="color: #15803d;">$<?php echo number_format($paid_fees, 2); ?></span>
                                <span class="lbl">Paid Fee</span>
                            </div>
                            <div class="fee-stat-card">
                                <span class="val" style="color: #b91c1c;">$<?php echo number_format($pending_fees, 2); ?></span>
                                <span class="lbl">Pending Fee</span>
                            </div>
                        </div>

                        <h3><i class="fa-solid fa-file-invoice"></i> Fee Ledger Details</h3>
                        <?php if (!empty($fee_assignments)): ?>
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Fee Head</th>
                                        <th>Amount</th>
                                        <th>Paid Amount</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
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
                                                    <span class="badge badge-paid">Paid</span>
                                                <?php elseif ($fa['status'] === 'partial'): ?>
                                                    <span class="badge badge-partial">Partial</span>
                                                <?php else: ?>
                                                    <span class="badge badge-due">Due</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($fa['status'] !== 'paid'): ?>
                                                    <button onclick="openPaymentModal(<?php echo $fa['id']; ?>, '<?php echo sanitize($fa['fee_head']); ?>', <?php echo $fa['balance']; ?>)" class="portal-btn" style="padding: 6px 12px; font-size: 0.8rem;">
                                                        Pay Now
                                                    </button>
                                                <?php endif; ?>

                                                <?php if (!empty($fa['payments'])): ?>
                                                    <?php foreach ($fa['payments'] as $pay): ?>
                                                        <?php if (!empty($pay['receipt_file_path']) && file_exists($pay['receipt_file_path'])): ?>
                                                            <a href="<?php echo sanitize($pay['receipt_file_path']); ?>" target="_blank" class="btn-receipt-download" style="margin-left: 5px;">
                                                                <i class="fa-solid fa-download"></i> Receipt
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p style="color: #64748b; font-style: italic;">No fee assignments found.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Payment Modal -->
                    <div class="modal-overlay" id="paymentModal">
                        <div class="modal-content-card">
                            <div class="modal-header">
                                <h3 id="modalFeeTitle">Simulate Card Payment</h3>
                                <button class="modal-close-btn" onclick="closePaymentModal()">&times;</button>
                            </div>
                            <form method="POST" action="parent-dashboard.php?tab=fees">
                                <input type="hidden" name="fee_assignment_id" id="modalFeeId">
                                <div class="portal-form-group">
                                    <label>Amount to Pay ($)</label>
                                    <input type="number" name="pay_amount" id="modalFeeAmount" class="portal-form-control" step="0.01" required>
                                </div>
                                <div class="portal-form-group">
                                    <label>Payment Method</label>
                                    <select name="payment_method" class="portal-form-control">
                                        <option value="Visa Card">Visa Credit Card</option>
                                        <option value="Master Card">Mastercard</option>
                                        <option value="UPI / GPay">GPay / UPI</option>
                                    </select>
                                </div>
                                <div class="portal-form-group">
                                    <label>Card Number</label>
                                    <input type="text" class="portal-form-control" placeholder="4111 2222 3333 4444" required>
                                </div>
                                <div class="portal-form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <label>Expiry Date</label>
                                        <input type="text" class="portal-form-control" placeholder="MM/YY" required>
                                    </div>
                                    <div>
                                        <label>CVV</label>
                                        <input type="password" class="portal-form-control" placeholder="123" maxlength="3" required>
                                    </div>
                                </div>
                                <div class="form-actions-row">
                                    <button type="submit" name="pay_fee" class="portal-btn">
                                        <i class="fa-solid fa-credit-card"></i> Pay Now (Simulation)
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <script>
                        function openPaymentModal(faId, title, balance) {
                            document.getElementById('modalFeeId').value = faId;
                            document.getElementById('modalFeeTitle').innerText = 'Pay Component: ' + title;
                            document.getElementById('modalFeeAmount').value = balance;
                            document.getElementById('modalFeeAmount').max = balance;
                            document.getElementById('paymentModal').classList.add('active');
                        }
                        function closePaymentModal() {
                            document.getElementById('paymentModal').classList.remove('active');
                        }
                    </script>

                <!-- Tab: Homework -->
                <?php elseif ($active_tab === 'homework'): ?>
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-book-open"></i> Assigned Homework</h3>
                        <?php if (!empty($homework_list)): ?>
                            <table class="table-custom" style="margin-bottom: 40px;">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Homework Topic</th>
                                        <th>Due Date</th>
                                        <th>Completion Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($homework_list as $hw): ?>
                                        <tr>
                                            <td><strong><?php echo sanitize($hw['subject']); ?></strong></td>
                                            <td>
                                                <strong><?php echo sanitize($hw['title']); ?></strong><br>
                                                <small style="color: #64748b;"><?php echo sanitize($hw['description']); ?></small>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($hw['due_date'])); ?></td>
                                            <td>
                                                <?php if ($hw['submitted_at']): ?>
                                                    <span class="badge badge-present"><i class="fa-solid fa-circle-check"></i> Submitted</span>
                                                <?php else: ?>
                                                    <span class="badge badge-due"><i class="fa-solid fa-clock"></i> Pending</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p style="color: #64748b; font-style: italic; margin-bottom: 40px;">No homework logs reported.</p>
                        <?php endif; ?>

                        <h3><i class="fa-solid fa-calendar-days"></i> Class Timetable (Weekly Schedule)</h3>
                        <div class="timetable-table-wrapper">
                            <table class="timetable-grid-table">
                                <thead>
                                    <tr>
                                        <th>Day</th>
                                        <th>Period 1<br><small>09:00-09:45 AM</small></th>
                                        <th>Period 2<br><small>09:45-10:30 AM</small></th>
                                        <th>Period 3<br><small>10:45-11:30 AM</small></th>
                                        <th>Period 4<br><small>11:30-12:15 PM</small></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($days as $day): ?>
                                        <tr>
                                            <td class="day-name"><strong><?php echo $day; ?></strong></td>
                                            <?php for ($p = 1; $p <= 4; $p++): ?>
                                                <?php 
                                                $subj = $weekly_timetable[$day][$p] ?? 'Free / Assembly';
                                                $is_today = ($day === $current_day) && ($subj !== 'Free / Assembly');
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

                <!-- Tab: Notices -->
                <?php elseif ($active_tab === 'notices'): ?>
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-bullhorn"></i> School Notices Board</h3>
                        
                        <div class="notice-category-strip">
                            <button class="notice-cat-btn active" onclick="filterNotice('all')">All Notices</button>
                            <button class="notice-cat-btn" onclick="filterNotice('holiday')">Holiday Notice</button>
                            <button class="notice-cat-btn" onclick="filterNotice('exam')">Exam Notice</button>
                            <button class="notice-cat-btn" onclick="filterNotice('ptm')">PTM Notice</button>
                            <button class="notice-cat-btn" onclick="filterNotice('reminder')">Fee Reminder</button>
                        </div>

                        <div class="notices-display-list" id="noticeListContainer">
                            <?php foreach ($categorized_notices as $cat => $list): ?>
                                <?php foreach ($list as $not): ?>
                                    <div class="notice-board-card" data-cat="<?php echo strtolower($cat); ?>">
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                            <span class="badge <?php 
                                                echo $cat === 'Holiday' ? 'badge-present' : ($cat === 'Exam' ? 'badge-partial' : ($cat === 'PTM' ? 'badge-late' : 'badge-due')); 
                                            ?>"><?php echo $cat; ?> Notice</span>
                                            <small style="color:#94a3b8; font-weight:600;"><i class="fa-solid fa-calendar"></i> <?php echo date('M d, Y', strtotime($not['created_at'])); ?></small>
                                        </div>
                                        <h4><?php echo sanitize($not['title']); ?></h4>
                                        <p><?php echo sanitize($not['content']); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <script>
                        function filterNotice(category) {
                            const buttons = document.querySelectorAll('.notice-cat-btn');
                            buttons.forEach(btn => btn.classList.remove('active'));
                            event.target.classList.add('active');

                            const cards = document.querySelectorAll('.notice-board-card');
                            cards.forEach(card => {
                                if (category === 'all' || card.getAttribute('data-cat') === category) {
                                    card.style.display = 'block';
                                } else {
                                    card.style.display = 'none';
                                }
                            });
                        }
                    </script>

                <!-- Tab: Communication -->
                <?php elseif ($active_tab === 'communication'): ?>
                    <div class="communication-grid">
                        
                        <!-- Chat Box -->
                        <div class="portal-card" style="padding: 20px;">
                            <h3><i class="fa-solid fa-comments"></i> Message Teacher</h3>
                            
                            <form method="POST" action="parent-dashboard.php?tab=communication" style="margin-bottom: 20px;">
                                <div class="portal-form-group" style="display: flex; gap: 10px; align-items: flex-end; margin-bottom: 0;">
                                    <div style="flex:1;">
                                        <label style="margin-bottom:6px;">Select Class Teacher</label>
                                        <select name="teacher_id" class="portal-form-control" id="chatTeacherSelect">
                                            <?php foreach ($teachers_list as $t): ?>
                                                <option value="<?php echo $t['id']; ?>"><?php echo sanitize($t['teacher_name']); ?> (<?php echo sanitize($t['email']); ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button type="button" class="portal-btn" onclick="switchChatThread()" style="height: 45px;">Open Chat</button>
                                </div>
                            </form>

                            <div style="margin-top: 15px;">
                                <?php if (!empty($message_threads)): ?>
                                    <?php foreach ($message_threads as $thread): ?>
                                        <div class="chat-box-wrap thread-panel" id="thread-chat-<?php echo $thread['teacher_id']; ?>" style="display: none;">
                                            <div class="chat-header">
                                                <i class="fa-solid fa-user-tie"></i> Conversation with <?php echo sanitize($thread['teacher_name']); ?>
                                            </div>
                                            <div class="chat-body-logs">
                                                <?php foreach ($thread['messages'] as $msg): ?>
                                                    <div class="chat-bubble <?php echo $msg['sender_role'] === 'parent' ? 'parent' : 'teacher'; ?>">
                                                        <?php echo sanitize($msg['content']); ?>
                                                        <span class="chat-bubble-time"><?php echo date('h:i A', strtotime($msg['sent_at'])); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="chat-footer-form">
                                                <form method="POST" action="parent-dashboard.php?tab=communication">
                                                    <input type="hidden" name="teacher_id" value="<?php echo $thread['teacher_id']; ?>">
                                                    <div class="chat-input-row">
                                                        <textarea name="message_content" placeholder="Type your reply here..." required></textarea>
                                                        <button type="submit" name="send_message" class="btn-chat-send">
                                                            <i class="fa-solid fa-paper-plane"></i>
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="chat-box-wrap" style="align-items:center; justify-content:center; color:#64748b; font-style:italic;">
                                        <p>No chat history. Select a teacher above to initiate a conversation thread.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- PTM Bookings -->
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-calendar-check"></i> Book PTM Meeting</h3>
                            <form method="POST" action="parent-dashboard.php?tab=communication">
                                <div class="portal-form-group">
                                    <label>Select Teacher</label>
                                    <select name="teacher_id" class="portal-form-control" required>
                                        <?php foreach ($teachers_list as $t): ?>
                                            <option value="<?php echo $t['id']; ?>"><?php echo sanitize($t['teacher_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="portal-form-group" style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                                    <div>
                                        <label>Select Date</label>
                                        <input type="date" name="booking_date" class="portal-form-control" min="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div>
                                        <label>Select Time</label>
                                        <select name="booking_time" class="portal-form-control" required>
                                            <option value="09:00 AM">09:00 AM</option>
                                            <option value="09:30 AM">09:30 AM</option>
                                            <option value="10:00 AM">10:00 AM</option>
                                            <option value="10:30 AM">10:30 AM</option>
                                            <option value="11:00 AM">11:00 AM</option>
                                            <option value="11:30 AM">11:30 AM</option>
                                            <option value="02:00 PM">02:00 PM</option>
                                            <option value="02:30 PM">02:30 PM</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="portal-form-group">
                                    <label>Meeting Agenda / Remarks</label>
                                    <textarea name="remarks" class="portal-form-control" rows="2" placeholder="e.g. Discussing midterm grades..."></textarea>
                                </div>
                                <button type="submit" name="book_ptm" class="portal-btn" style="width:100%; justify-content:center;">
                                    <i class="fa-solid fa-clock"></i> Submit PTM Appointment Request
                                </button>
                            </form>

                            <h3><i class="fa-solid fa-history"></i> Appointment History</h3>
                            <?php if (!empty($ptm_bookings)): ?>
                                <div class="ptm-table-list">
                                    <table class="table-custom">
                                        <thead>
                                            <tr>
                                                <th>Teacher</th>
                                                <th>Date & Time</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($ptm_bookings as $booking): ?>
                                                <tr>
                                                    <td><strong><?php echo sanitize($booking['teacher_name']); ?></strong></td>
                                                    <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?> | <?php echo sanitize($booking['booking_time']); ?></td>
                                                    <td>
                                                        <?php if ($booking['status'] === 'approved'): ?>
                                                            <span class="badge badge-present">Approved</span>
                                                        <?php elseif ($booking['status'] === 'rejected'): ?>
                                                            <span class="badge badge-absent">Rejected</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-late">Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p style="color: #64748b; font-style: italic; margin-top: 10px;">No PTM booking requests submitted.</p>
                            <?php endif; ?>
                        </div>

                    </div>

                    <script>
                        function switchChatThread() {
                            const teacherId = document.getElementById('chatTeacherSelect').value;
                            document.querySelectorAll('.thread-panel').forEach(p => p.style.display = 'none');
                            const activePanel = document.getElementById('thread-chat-' + teacherId);
                            if (activePanel) {
                                activePanel.style.display = 'flex';
                                const bodyLogs = activePanel.querySelector('.chat-body-logs');
                                if (bodyLogs) {
                                    bodyLogs.scrollTop = bodyLogs.scrollHeight;
                                }
                            } else {
                                alert("No previous message history found with this teacher. Submit a message using standard portal forms.");
                            }
                        }
                        
                        window.addEventListener('DOMContentLoaded', () => {
                            const thread = document.querySelector('.thread-panel');
                            if (thread) {
                                thread.style.display = 'flex';
                                const bodyLogs = thread.querySelector('.chat-body-logs');
                                if (bodyLogs) {
                                    bodyLogs.scrollTop = bodyLogs.scrollHeight;
                                }
                            }
                        });
                    </script>

                <!-- Tab: Transport -->
                <?php elseif ($active_tab === 'transport'): ?>
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-bus"></i> Real-time Transport Tracking</h3>
                        
                        <?php if ($bus_info): ?>
                            <div class="transport-tracking-box">
                                
                                <!-- Map Simulator -->
                                <div>
                                    <h4 style="margin-top:0; font-family:'Outfit', sans-serif;"><i class="fa-solid fa-map-location-dot"></i> Live Route Simulator</h4>
                                    <div class="live-map-simulator-panel">
                                        <div class="tracking-eta-badge">
                                            <i class="fa-solid fa-hourglass-half"></i> ETA: 12 Mins
                                        </div>
                                        
                                        <div class="tracking-route-path"></div>
                                        
                                        <div class="tracking-stop-point start"></div>
                                        <div class="tracking-stop-label start">Campus</div>

                                        <div class="tracking-stop-point mid"></div>
                                        <div class="tracking-stop-label mid">Stop 1</div>

                                        <div class="tracking-stop-point end"></div>
                                        <div class="tracking-stop-label end"><?php echo sanitize($bus_info['stop_name']); ?></div>

                                        <div class="tracking-bus-icon">
                                            <i class="fa-solid fa-bus"></i>
                                        </div>
                                    </div>
                                </div>

                                <!-- Driver and Vehicle Details -->
                                <div>
                                    <h4 style="margin-top:0; font-family:'Outfit', sans-serif;"><i class="fa-solid fa-id-card"></i> Vehicle & Driver Details</h4>
                                    <table class="profile-details-table" style="margin-top:0;">
                                        <tbody>
                                            <tr>
                                                <td class="field-label">Assigned Vehicle</td>
                                                <td class="field-value"><strong><?php echo sanitize($bus_info['bus_label']); ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="field-label">Plate Number</td>
                                                <td class="field-value"><?php echo sanitize($bus_info['plate_no']); ?></td>
                                            </tr>
                                            <tr>
                                                <td class="field-label">Commute Route</td>
                                                <td class="field-value"><?php echo sanitize($bus_info['route_name']); ?></td>
                                            </tr>
                                            <tr>
                                                <td class="field-label">Child Stop</td>
                                                <td class="field-value"><span class="badge badge-present"><?php echo sanitize($bus_info['stop_name']); ?></span></td>
                                            </tr>
                                            <tr>
                                                <td class="field-label">Driver Name</td>
                                                <td class="field-value"><?php echo sanitize($bus_info['driver_name']); ?></td>
                                            </tr>
                                            <tr>
                                                <td class="field-label">Driver Mobile</td>
                                                <td class="field-value"><a href="tel:<?php echo $bus_info['driver_phone']; ?>" style="color:var(--primary-color); font-weight:700;"><i class="fa-solid fa-phone"></i> <?php echo sanitize($bus_info['driver_phone']); ?></a></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        <?php else: ?>
                            <p style="color: #64748b; font-style: italic;">Your child is not registered in the school bus commute mapping system.</p>
                        <?php endif; ?>
                    </div>

                <!-- Tab: Profile -->
                <?php elseif ($active_tab === 'profile'): ?>
                    <div class="profile-flex-layout">
                        <!-- Left Avatar Card -->
                        <div class="profile-avatar-card">
                            <div class="avatar-img-wrapper">
                                <?php if (!empty($child['photo_path']) && file_exists($child['photo_path'])): ?>
                                    <img src="<?php echo sanitize($child['photo_path']); ?>" alt="Student Photo">
                                <?php else: ?>
                                    <i class="fa-solid fa-user-graduate" style="font-size:4.5rem; color:#94a3b8;"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h4><?php echo sanitize($child['name']); ?></h4>
                                <p>Roll Number: <?php echo sanitize($child['roll_no']); ?></p>
                                <p>Class: <?php echo sanitize($child['class']); ?></p>
                            </div>
                        </div>

                        <!-- Right Details Card -->
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-id-card"></i> Student Particulars</h3>
                            <table class="profile-details-table">
                                <tbody>
                                    <tr>
                                        <td class="field-label">Student Name</td>
                                        <td class="field-value"><?php echo sanitize($child['name']); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Roll Number</td>
                                        <td class="field-value"><?php echo sanitize($child['roll_no']); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Class</td>
                                        <td class="field-value"><?php echo sanitize($child['class']); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Blood Group</td>
                                        <td class="field-value"><span class="badge badge-absent" style="background:#fee2e2; color:#ef4444;"><?php echo sanitize($child['blood_group'] ?? 'O+'); ?></span></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Aadhar Number</td>
                                        <td class="field-value"><?php echo sanitize($child['aadhar_no'] ?? 'N/A'); ?></td>
                                    </tr>
                                </tbody>
                            </table>

                            <h3 style="margin-top: 30px;"><i class="fa-solid fa-user-friends"></i> Parent & Guardian Details</h3>
                            <table class="profile-details-table">
                                <tbody>
                                    <tr>
                                        <td class="field-label">Father's Name</td>
                                        <td class="field-value"><?php echo sanitize($child['father_name'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Mother's Name</td>
                                        <td class="field-value"><?php echo sanitize($child['mother_name'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Contact / Whatsapp</td>
                                        <td class="field-value"><?php echo sanitize($child['whatsapp_no'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Home Address</td>
                                        <td class="field-value"><?php echo sanitize($child['address'] ?? 'N/A'); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <!-- Tab: Downloads -->
                <?php elseif ($active_tab === 'downloads'): ?>
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-download"></i> Downloads Center</h3>
                        
                        <div class="downloads-grid">
                            
                            <!-- Marksheet -->
                            <div class="download-action-card">
                                <i class="fa-solid fa-file-pdf"></i>
                                <h4>Academic Marksheet</h4>
                                <p>Download your child's published term marksheets.</p>
                                <a href="parent-dashboard.php?tab=progress" class="portal-btn portal-btn-secondary" style="padding:6px 12px; font-size:0.8rem; width:100%; justify-content:center;">View Results</a>
                            </div>

                            <!-- Fee Receipts -->
                            <div class="download-action-card">
                                <i class="fa-solid fa-receipt"></i>
                                <h4>Fee Receipts</h4>
                                <p>Get printable transaction receipts of paid fee components.</p>
                                <a href="parent-dashboard.php?tab=fees" class="portal-btn portal-btn-secondary" style="padding:6px 12px; font-size:0.8rem; width:100%; justify-content:center;">Open Ledger</a>
                            </div>

                            <!-- Admit Card -->
                            <div class="download-action-card">
                                <i class="fa-solid fa-id-badge"></i>
                                <h4>Admit Card</h4>
                                <p>Print or download upcoming examination hall entry passes.</p>
                                <button onclick="showDocPreview('admit')" class="portal-btn" style="padding:6px 12px; font-size:0.8rem; width:100%; justify-content:center;">View Pass</button>
                            </div>

                            <!-- ID Card -->
                            <div class="download-action-card">
                                <i class="fa-solid fa-address-card"></i>
                                <h4>Student ID Card</h4>
                                <p>Generate digital identity card badge for student records.</p>
                                <button onclick="showDocPreview('idcard')" class="portal-btn" style="padding:6px 12px; font-size:0.8rem; width:100%; justify-content:center;">View ID Card</button>
                            </div>

                            <!-- Bonafide Certificate -->
                            <div class="download-action-card">
                                <i class="fa-solid fa-certificate"></i>
                                <h4>Bonafide Certificate</h4>
                                <p>Generate enrollment verification certificate for tuition verification.</p>
                                <button onclick="showDocPreview('bonafide')" class="portal-btn" style="padding:6px 12px; font-size:0.8rem; width:100%; justify-content:center;">View Certificate</button>
                            </div>

                        </div>

                        <!-- ID Card Preview -->
                        <div class="printable-card-preview" id="preview-idcard">
                            <h4 style="text-align:center; font-family:'Outfit';">Student Identity Card Badge Preview</h4>
                            <div class="id-card-frame">
                                <div class="id-card-header">
                                    <h5><?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'CREATIVE NURSERY'; ?></h5>
                                    <p>Play School & Kindergarten Portal</p>
                                </div>
                                <div class="id-card-body">
                                    <div class="id-card-avatar">
                                        <?php if (!empty($child['photo_path']) && file_exists($child['photo_path'])): ?>
                                            <img src="<?php echo sanitize($child['photo_path']); ?>" alt="Student Avatar">
                                        <?php else: ?>
                                            <i class="fa-solid fa-user-graduate" style="font-size: 2.5rem; color: #94a3b8;"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="id-card-details">
                                        <table>
                                            <tr>
                                                <td class="lbl">Name:</td>
                                                <td><?php echo sanitize($child['name']); ?></td>
                                            </tr>
                                            <tr>
                                                <td class="lbl">Roll No:</td>
                                                <td><?php echo sanitize($child['roll_no']); ?></td>
                                            </tr>
                                            <tr>
                                                <td class="lbl">Class:</td>
                                                <td><?php echo sanitize($child['class']); ?></td>
                                            </tr>
                                            <tr>
                                                <td class="lbl">Blood Group:</td>
                                                <td><?php echo sanitize($child['blood_group'] ?? 'O+'); ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                <div style="text-align: center; margin-top: 15px; font-size: 0.55rem; color:#94a3b8; font-weight:700;">
                                    Academic Year: 2026-2027
                                </div>
                            </div>
                            <div style="text-align:center; margin-top: 20px;">
                                <button onclick="window.print()" class="portal-btn"><i class="fa-solid fa-print"></i> Print ID Card</button>
                            </div>
                        </div>

                        <!-- Admit Card Preview -->
                        <div class="printable-card-preview" id="preview-admit">
                            <h4 style="text-align:center; font-family:'Outfit';">Hall Ticket / Exam Admit Card</h4>
                            <div class="admit-card-frame">
                                <div style="text-align:center; border-bottom: 2px solid #000; padding-bottom:12px; margin-bottom:18px;">
                                    <h3 style="margin:0; text-transform:uppercase; font-size:1.3rem;"><?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'CREATIVE NURSERY'; ?></h3>
                                    <p style="margin:4px 0 0; font-size:0.85rem;">EXAMINATION HALL ADMIT PASS</p>
                                </div>
                                <table style="width:100%; font-size:0.9rem; margin-bottom: 20px;">
                                    <tr>
                                        <td><strong>Student Name:</strong></td>
                                        <td><?php echo sanitize($child['name']); ?></td>
                                        <td><strong>Roll Number:</strong></td>
                                        <td><?php echo sanitize($child['roll_no']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Class:</strong></td>
                                        <td><?php echo sanitize($child['class']); ?></td>
                                        <td><strong>Session:</strong></td>
                                        <td>2026-2027</td>
                                    </tr>
                                </table>
                                <table class="table-custom" style="border:1px solid #000; font-size:0.85rem;">
                                    <thead>
                                        <tr style="background:#f1f5f9;">
                                            <th style="border:1px solid #000;">Exam Term</th>
                                            <th style="border:1px solid #000;">Scheduled Date</th>
                                            <th style="border:1px solid #000;">Timings</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td style="border:1px solid #000;">First Term Evaluation</td>
                                            <td style="border:1px solid #000;"><?php echo date('M d, Y', strtotime('+12 days')); ?></td>
                                            <td style="border:1px solid #000;">09:30 AM - 11:30 AM</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div style="margin-top:40px; display:flex; justify-content:space-between; font-size:0.8rem;">
                                    <div>
                                        <p style="border-top:1px solid #000; width:150px; text-align:center; padding-top:4px;">Parent Signature</p>
                                    </div>
                                    <div>
                                        <p style="border-top:1px solid #000; width:150px; text-align:center; padding-top:4px;">Controller of Exam</p>
                                    </div>
                                </div>
                            </div>
                            <div style="text-align:center; margin-top: 20px;">
                                <button onclick="window.print()" class="portal-btn"><i class="fa-solid fa-print"></i> Print Admit Card</button>
                            </div>
                        </div>

                        <!-- Bonafide Preview -->
                        <div class="printable-card-preview" id="preview-bonafide">
                            <h4 style="text-align:center; font-family:'Outfit';">Student Enrollment Certificate</h4>
                            <div class="bonafide-frame">
                                <div style="text-align:center; border-bottom:1px solid #cbd5e1; padding-bottom:12px; margin-bottom:30px;">
                                    <h3 style="margin:0; font-size:1.5rem;"><?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'CREATIVE NURSERY'; ?></h3>
                                    <p style="margin:4px 0 0; font-size:0.85rem; font-weight:600; color:#475569;">Valley Circle Road, Creative City, CA</p>
                                </div>
                                <div style="text-align:right; font-size:0.9rem; margin-bottom:30px;">
                                    <strong>Date:</strong> <?php echo date('M d, Y'); ?>
                                </div>
                                <h3 style="text-align:center; text-decoration:underline; font-size:1.25rem; margin-bottom:30px;">TO WHOMSOEVER IT MAY CONCERN</h3>
                                <p>
                                    This is to certify that <strong><?php echo sanitize($child['name']); ?></strong>, 
                                    Son/Daughter of Mr. <strong><?php echo sanitize($child['father_name'] ?? 'James Mercer'); ?></strong>, 
                                    is a bonafide student of <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?>, currently studying in <strong><?php echo sanitize($child['class']); ?></strong> 
                                    under Roll Number <strong><?php echo sanitize($child['roll_no']); ?></strong> during the academic session 
                                    <strong>2026-2027</strong>.
                                </p>
                                <p>
                                    According to the school registers, his/her character and conduct have been satisfactory during his/her stay at the institution.
                                </p>
                                <div style="margin-top:60px; display:flex; justify-content:flex-end;">
                                    <div style="text-align:center;">
                                        <div style="height:40px;"></div>
                                        <p style="border-top:1.5px solid #000; width:180px; font-weight:700; padding-top:4px; font-size:0.95rem;">School Principal</p>
                                    </div>
                                </div>
                            </div>
                            <div style="text-align:center; margin-top: 20px;">
                                <button onclick="window.print()" class="portal-btn"><i class="fa-solid fa-print"></i> Print Certificate</button>
                            </div>
                        </div>

                    </div>

                    <script>
                        function showDocPreview(docType) {
                            document.querySelectorAll('.printable-card-preview').forEach(p => p.classList.remove('active'));
                            document.getElementById('preview-' + docType).classList.add('active');
                            document.getElementById('preview-' + docType).scrollIntoView({ behavior: 'smooth' });
                        }
                    </script>

                <?php endif; ?>

            <?php endif; ?>

        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
