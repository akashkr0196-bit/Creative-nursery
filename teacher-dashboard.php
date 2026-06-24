<?php
require_once 'includes/db.php';

// Verify teacher is logged in and password changed
check_portal_login('teacher');

$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'];

// Get active tab (default: overview)
$active_tab = isset($_GET['tab']) ? sanitize($_GET['tab']) : 'overview';

$success = '';
$error = '';

// Check and create upload directories
if (!file_exists('uploads/homework')) {
    mkdir('uploads/homework', 0777, true);
}
if (!file_exists('uploads/library')) {
    mkdir('uploads/library', 0777, true);
}

// Fetch teacher's classes
$class_stmt = $pdo->prepare("SELECT class FROM teacher_classes WHERE teacher_id = ?");
$class_stmt->execute([$teacher_id]);
$teacher_classes = $class_stmt->fetchAll(PDO::FETCH_COLUMN);

// If no classes are assigned, default assign Nursery, LKG, and UKG to this teacher so they have data to work with!
if (empty($teacher_classes)) {
    $teacher_classes = ['Nursery', 'LKG', 'UKG'];
    try {
        $insert_tc = $pdo->prepare("INSERT IGNORE INTO teacher_classes (teacher_id, class) VALUES (?, ?)");
        foreach ($teacher_classes as $tc) {
            $insert_tc->execute([$teacher_id, $tc]);
        }
    } catch (Exception $e) {
        // Fail silently
    }
}

// Helper to determine Grade based on marks
function calculateGrade($marks) {
    if ($marks >= 90) return 'A+';
    if ($marks >= 80) return 'A';
    if ($marks >= 70) return 'B';
    if ($marks >= 60) return 'C';
    if ($marks >= 50) return 'D';
    return 'F';
}

// ================= Handle POST Actions based on Tab =================

// 1. Attendance Marking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $attendance_class = sanitize($_POST['attendance_class']);
    $attendance_date = sanitize($_POST['attendance_date']);
    $status_array = $_POST['status'] ?? []; // student_id => status

    if (empty($attendance_class) || empty($attendance_date)) {
        $error = "Class and Date are required.";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO attendance_records (student_id, class, date, status, marked_by_teacher_id) 
                                   VALUES (?, ?, ?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by_teacher_id = VALUES(marked_by_teacher_id)");
            foreach ($status_array as $std_id => $status) {
                $stmt->execute([$std_id, $attendance_class, $attendance_date, $status, $teacher_id]);
            }
            $pdo->commit();
            $success = "Attendance marked successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to mark attendance: " . $e->getMessage();
        }
    }
}

// 2. Create Homework
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_homework'])) {
    $hw_class = sanitize($_POST['class']);
    $hw_subject = sanitize($_POST['subject']);
    $hw_title = sanitize($_POST['title']);
    $hw_description = sanitize($_POST['description']);
    $hw_due_date = sanitize($_POST['due_date']);
    $attachment_path = null;

    if (empty($hw_class) || empty($hw_subject) || empty($hw_title) || empty($hw_due_date)) {
        $error = "Class, Subject, Title, and Due Date are required.";
    } else {
        // Handle file upload
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $file_name = time() . '_' . basename($_FILES['attachment']['name']);
            $target_file = 'uploads/homework/' . $file_name;
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
                $attachment_path = $target_file;
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO homework (class, subject, title, description, assigned_by_teacher_id, due_date, attachment_path) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$hw_class, $hw_subject, $hw_title, $hw_description, $teacher_id, $hw_due_date, $attachment_path]);
            $success = "Homework assignment created successfully!";
        } catch (Exception $e) {
            $error = "Failed to create homework: " . $e->getMessage();
        }
    }
}

// 3. Create Test / Exam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_test'])) {
    $exam_class = sanitize($_POST['class']);
    $exam_name = sanitize($_POST['exam_name']);
    $exam_date = sanitize($_POST['exam_date']);

    if (empty($exam_class) || empty($exam_name) || empty($exam_date)) {
        $error = "All fields are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO exams (class, exam_name, exam_date, created_by_teacher_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$exam_class, $exam_name, $exam_date, $teacher_id]);
            $success = "Exam scheduled successfully!";
        } catch (Exception $e) {
            $error = "Failed to schedule exam: " . $e->getMessage();
        }
    }
}

// 4. Enter / Publish Marks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_marks'])) {
    $exam_id = intval($_POST['exam_id']);
    $marks_array = $_POST['marks'] ?? []; // student_id => score

    if (!$exam_id) {
        $error = "Invalid exam selection.";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO exam_results (exam_id, student_id, marks, grade) 
                                   VALUES (?, ?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE marks = VALUES(marks), grade = VALUES(grade)");
            foreach ($marks_array as $std_id => $score) {
                if ($score === '') continue; // Skip blank inputs
                $score = floatval($score);
                $grade = calculateGrade($score);
                $stmt->execute([$exam_id, $std_id, $score, $grade]);
            }
            $pdo->commit();
            $success = "Marks published successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to publish marks: " . $e->getMessage();
        }
    }
}

// 5. Create Notice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_notice'])) {
    $notice_title = sanitize($_POST['title']);
    $notice_content = sanitize($_POST['content']);
    $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;

    if (empty($notice_title) || empty($notice_content)) {
        $error = "Title and Content are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO notices (title, content, is_pinned) VALUES (?, ?, ?)");
            $stmt->execute([$notice_title, $notice_content, $is_pinned]);
            $success = "Notice board announcement posted!";
        } catch (Exception $e) {
            $error = "Failed to create notice: " . $e->getMessage();
        }
    }
}

// 6. Upload Study Materials
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_material'])) {
    $mat_title = sanitize($_POST['title']);
    $mat_type = sanitize($_POST['item_type']);
    $mat_class = sanitize($_POST['class']);
    $mat_subject = sanitize($_POST['subject']);
    $external_url = sanitize($_POST['external_url']);
    $file_path = null;

    if (empty($mat_title) || empty($mat_class) || empty($mat_subject)) {
        $error = "Title, Class, and Subject are required.";
    } else {
        // Handle file upload
        if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === UPLOAD_ERR_OK) {
            $file_name = time() . '_' . basename($_FILES['material_file']['name']);
            $target_file = 'uploads/library/' . $file_name;
            if (move_uploaded_file($_FILES['material_file']['tmp_name'], $target_file)) {
                $file_path = $target_file;
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO library_items (title, item_type, class, subject, file_path, external_url, uploaded_by_teacher_id) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$mat_title, $mat_type, $mat_class, $mat_subject, $file_path, $external_url, $teacher_id]);
            $success = "Study material uploaded to digital library successfully!";
        } catch (Exception $e) {
            $error = "Failed to upload study material: " . $e->getMessage();
        }
    }
}

// 7. Send Direct Message to Parent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_direct_message'])) {
    $thread_id = intval($_POST['thread_id']);
    $msg_content = sanitize($_POST['message_content']);

    if (!$thread_id || empty($msg_content)) {
        $error = "Message content is required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO messages (thread_id, sender_role, sender_id, content) VALUES (?, 'teacher', ?, ?)");
            $stmt->execute([$thread_id, $teacher_id, $msg_content]);
            $success = "Message sent to parent!";
        } catch (Exception $e) {
            $error = "Failed to send message: " . $e->getMessage();
        }
    }
}

// 8. Class Broadcast Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['broadcast_message'])) {
    $broadcast_class = sanitize($_POST['broadcast_class']);
    $broadcast_content = sanitize($_POST['broadcast_content']);

    if (empty($broadcast_class) || empty($broadcast_content)) {
        $error = "Class and Message content are required.";
    } else {
        try {
            // Fetch all parent threads for parents of students in this class
            $threads_stmt = $pdo->prepare("
                SELECT mt.id 
                FROM message_threads mt
                JOIN parent_students ps ON ps.parent_id = mt.parent_id
                JOIN students s ON s.id = ps.student_id
                WHERE s.class = ? AND mt.teacher_id = ?
            ");
            $threads_stmt->execute([$broadcast_class, $teacher_id]);
            $target_threads = $threads_stmt->fetchAll(PDO::FETCH_COLUMN);

            if (count($target_threads) > 0) {
                $stmt = $pdo->prepare("INSERT INTO messages (thread_id, sender_role, sender_id, content) VALUES (?, 'teacher', ?, ?)");
                foreach ($target_threads as $th_id) {
                    $stmt->execute([$th_id, $teacher_id, "[Broadcast - {$broadcast_class}] " . $broadcast_content]);
                }
                $success = "Broadcast message sent to " . count($target_threads) . " parent threads!";
            } else {
                $error = "No active parent communication threads found for class: $broadcast_class.";
            }
        } catch (Exception $e) {
            $error = "Broadcast failed: " . $e->getMessage();
        }
    }
}

// 9. Update Teacher Profile & Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['teacher_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $new_pass = $_POST['new_password'];

    if (empty($name) || empty($email) || empty($phone)) {
        $error = "Name, Email, and Phone are required.";
    } else {
        try {
            if (!empty($new_pass)) {
                $hashed_pass = password_hash($new_pass, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE teacher_accounts SET teacher_name = ?, email = ?, phone = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $hashed_pass, $teacher_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE teacher_accounts SET teacher_name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $teacher_id]);
            }
            $_SESSION['teacher_name'] = $name;
            $teacher_name = $name;
            $success = "Profile updated successfully!";
        } catch (Exception $e) {
            $error = "Profile update failed: " . $e->getMessage();
        }
    }
}

// ================= Fetch Data for Dashboard View =================

// Fetch stats card variables
$total_classes_count = count($teacher_classes);
$student_count = 0;
$pending_homework_count = 0;
$upcoming_exams_count = 0;
$todays_classes_count = 0;

try {
    // Student Count in teacher classes
    $placeholders = implode(',', array_fill(0, count($teacher_classes), '?'));
    $std_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class IN ($placeholders) AND status = 'active'");
    $std_count_stmt->execute($teacher_classes);
    $student_count = $std_count_stmt->fetchColumn();

    // Pending Homework (due date >= today)
    $hw_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM homework WHERE assigned_by_teacher_id = ? AND due_date >= CURDATE()");
    $hw_count_stmt->execute([$teacher_id]);
    $pending_homework_count = $hw_count_stmt->fetchColumn();

    // Upcoming Exams
    $exam_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM exams WHERE class IN ($placeholders) AND exam_date >= CURDATE()");
    $exam_count_stmt->execute($teacher_classes);
    $upcoming_exams_count = $exam_count_stmt->fetchColumn();

    // Today's classes count
    $day_name = date('l');
    $today_classes_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM timetable_slots ts 
        JOIN timetables t ON t.id = ts.timetable_id 
        WHERE ts.day_of_week = ? AND ts.teacher_id = ?
    ");
    $today_classes_stmt->execute([$day_name, $teacher_id]);
    $todays_classes_count = $today_classes_stmt->fetchColumn();

} catch (Exception $e) {
    // Fallback
}
// Fetch school settings
$settings_stmt = $pdo->query("SELECT school_name FROM settings WHERE id = 1");
$school_name = $settings_stmt->fetchColumn();
if (!$school_name) {
    $school_name = 'Creative Nursery';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - <?php echo sanitize($school_name); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-container {
            max-width: 100%;
            width: 95%;
            margin: 130px auto 60px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
        }

        /* Sidebar Navigation styling */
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
            font-size: 1.2rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 0 0 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            padding-bottom: 10px;
        }

        .portal-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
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

        /* Workspace panel cards */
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
        }

        .welcome-card p {
            color: rgba(255, 255, 255, 0.85);
            margin: 0;
            font-size: 1.05rem;
        }

        /* Premium Dashboard Summary Stats Grid */
        .portal-stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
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
            margin: 0 0 4px;
            font-weight: 700;
        }

        .portal-stat-info span {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--primary-color);
        }

        .portal-stat-icon {
            font-size: 1.8rem;
            color: var(--secondary-color);
        }

        /* Portal Forms and Cards */
        .portal-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 30px;
            box-shadow: var(--shadow-sm);
        }

        .portal-card h3 {
            font-size: 1.25rem;
            font-weight: 750;
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: 20px;
            border-bottom: 1.5px solid #f1f5f9;
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Forms styling */
        .portal-form-group {
            margin-bottom: 20px;
        }

        .portal-form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            font-size: 0.9rem;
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
            box-shadow: 0 0 0 3px rgba(201, 158, 16, 0.15);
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

        /* Tables */
        .portal-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .portal-table th, .portal-table td {
            border: 1px solid var(--border-color);
            padding: 12px 16px;
            text-align: left;
            font-size: 0.92rem;
        }

        .portal-table th {
            background-color: #f8fafc;
            font-weight: 700;
            color: var(--text-dark);
        }

        .portal-table tbody tr:hover {
            background-color: #fcfcfc;
        }

        /* Custom Alert banners */
        .portal-alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-weight: 550;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
        }

        .portal-alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .portal-alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        /* Chat window components */
        .chat-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 20px;
            height: 500px;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            overflow: hidden;
        }

        .chat-sidebar {
            background: #f8fafc;
            border-right: 1px solid var(--border-color);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .chat-thread-link {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-color);
            text-decoration: none;
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: all 0.2s ease;
        }

        .chat-thread-link:hover, .chat-thread-link.active {
            background: rgba(13, 44, 84, 0.05);
        }

        .chat-body {
            display: flex;
            flex-direction: column;
            background: #ffffff;
            height: 100%;
        }

        .chat-history {
            flex-grow: 1;
            overflow-y: auto;
            padding: 20px;
            background: #fafafa;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .chat-bubble {
            max-width: 75%;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .chat-bubble-sent {
            background-color: var(--primary-color);
            color: #ffffff;
            align-self: flex-end;
        }

        .chat-bubble-received {
            background-color: #f1f5f9;
            color: var(--text-dark);
            align-self: flex-start;
            border: 1px solid var(--border-color);
        }

        /* Responsive Layout collapse */
        @media (max-width: 992px) {
            .dashboard-container {
                grid-template-columns: 1fr;
            }

            .portal-stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .portal-stats-grid {
                grid-template-columns: 1fr;
            }
            .chat-layout {
                grid-template-columns: 1fr;
                height: auto;
            }
            .chat-sidebar {
                max-height: 150px;
            }
        }
    </style>
</head>
<body>

    <?php include 'includes/header.php'; ?>

    <main class="dashboard-container">
        
        <!-- Left Sidebar portal navigation menu -->
        <aside class="sidebar-portal">
            <div>
                <h3>Teacher Portal</h3>
                <ul class="portal-menu">
                    <li><a href="?tab=overview" class="portal-menu-link <?php echo $active_tab === 'overview' ? 'active' : ''; ?>"><i class="fa-solid fa-gauge"></i> Overview</a></li>
                    <li><a href="?tab=attendance" class="portal-menu-link <?php echo $active_tab === 'attendance' ? 'active' : ''; ?>"><i class="fa-solid fa-calendar-check"></i> Attendance</a></li>
                    <li><a href="?tab=homework" class="portal-menu-link <?php echo $active_tab === 'homework' ? 'active' : ''; ?>"><i class="fa-solid fa-clipboard-list"></i> Homework</a></li>
                    <li><a href="?tab=timetable" class="portal-menu-link <?php echo $active_tab === 'timetable' ? 'active' : ''; ?>"><i class="fa-solid fa-calendar-days"></i> Timetable</a></li>
                    <li><a href="?tab=exams" class="portal-menu-link <?php echo $active_tab === 'exams' ? 'active' : ''; ?>"><i class="fa-solid fa-file-invoice"></i> Exams & Marks</a></li>
                    <li><a href="?tab=students" class="portal-menu-link <?php echo $active_tab === 'students' ? 'active' : ''; ?>"><i class="fa-solid fa-user-graduate"></i> Student Manager</a></li>
                    <li><a href="?tab=notices" class="portal-menu-link <?php echo $active_tab === 'notices' ? 'active' : ''; ?>"><i class="fa-solid fa-bullhorn"></i> Notice Board</a></li>
                    <li><a href="?tab=materials" class="portal-menu-link <?php echo $active_tab === 'materials' ? 'active' : ''; ?>"><i class="fa-solid fa-folder-open"></i> Study Materials</a></li>
                    <li><a href="?tab=messages" class="portal-menu-link <?php echo $active_tab === 'messages' ? 'active' : ''; ?>"><i class="fa-solid fa-comments"></i> Messaging</a></li>
                    <li><a href="?tab=profile" class="portal-menu-link <?php echo $active_tab === 'profile' ? 'active' : ''; ?>"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
                </ul>
            </div>
            <div style="margin-top: auto; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px; text-align: center;">
                <span style="font-size: 0.8rem; color: rgba(255,255,255,0.6);">Logged in as:</span>
                <div style="font-weight: 700; margin-top: 3px; font-size: 0.95rem;"><?php echo htmlspecialchars($teacher_name); ?></div>
            </div>
        </aside>

        <!-- Right Workspace panel containing forms and summaries -->
        <section class="workspace-panel">
            
            <!-- Greeting Banner -->
            <div class="welcome-card">
                <div>
                    <h1>Welcome, <?php echo htmlspecialchars($teacher_name); ?>!</h1>
                    <p>Access Play School tools, manage your syllabus, and track grade results.</p>
                </div>
                <a href="logout-portal.php" class="portal-btn" style="background-color: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fa-solid fa-power-off"></i> Logout Portal
                </a>
            </div>

            <!-- Stats grid (always display at top of workspace for pro look) -->
            <div class="portal-stats-grid">
                <div class="portal-stat-card">
                    <div class="portal-stat-info">
                        <h4>Assigned Classes</h4>
                        <span><?php echo $total_classes_count; ?></span>
                    </div>
                    <div class="portal-stat-icon"><i class="fa-solid fa-school"></i></div>
                </div>
                <div class="portal-stat-card">
                    <div class="portal-stat-info">
                        <h4>Today's Sessions</h4>
                        <span><?php echo $todays_classes_count; ?></span>
                    </div>
                    <div class="portal-stat-icon"><i class="fa-solid fa-calendar-day"></i></div>
                </div>
                <div class="portal-stat-card">
                    <div class="portal-stat-info">
                        <h4>My Students</h4>
                        <span><?php echo $student_count; ?></span>
                    </div>
                    <div class="portal-stat-icon"><i class="fa-solid fa-user-graduate"></i></div>
                </div>
                <div class="portal-stat-card">
                    <div class="portal-stat-info">
                        <h4>Pending Homework</h4>
                        <span><?php echo $pending_homework_count; ?></span>
                    </div>
                    <div class="portal-stat-icon"><i class="fa-solid fa-clipboard-question"></i></div>
                </div>
                <div class="portal-stat-card">
                    <div class="portal-stat-info">
                        <h4>Upcoming Exams</h4>
                        <span><?php echo $upcoming_exams_count; ?></span>
                    </div>
                    <div class="portal-stat-icon"><i class="fa-solid fa-scroll"></i></div>
                </div>
            </div>

            <!-- Alert notification messages -->
            <?php if (!empty($success)): ?>
                <div class="portal-alert portal-alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="portal-alert portal-alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <!-- ================= Render Workspace Section based on Tab ================= -->

            <?php if ($active_tab === 'overview'): ?>
                <!-- VIEW 1: OVERVIEW / DASHBOARD SUMMARY -->
                <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 30px;">
                    
                    <!-- Today's Schedule -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-calendar-check"></i> Today's Schedule: <?php echo date('l'); ?></h3>
                        <?php 
                        $sched_stmt = $pdo->prepare("
                            SELECT ts.*, t.class 
                            FROM timetable_slots ts 
                            JOIN timetables t ON t.id = ts.timetable_id 
                            WHERE ts.day_of_week = ? AND ts.teacher_id = ?
                            ORDER BY ts.period_no ASC
                        ");
                        $sched_stmt->execute([$day_name, $teacher_id]);
                        $today_sessions = $sched_stmt->fetchAll();
                        ?>
                        <?php if (count($today_sessions) > 0): ?>
                            <table class="portal-table">
                                <thead>
                                    <tr>
                                        <th>Period</th>
                                        <th>Class</th>
                                        <th>Subject</th>
                                        <th>Time Slot</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($today_sessions as $sess): ?>
                                        <tr>
                                            <td><strong>Period <?php echo $sess['period_no']; ?></strong></td>
                                            <td><span class="badge" style="background-color: #f1f5f9; color: var(--primary-color); font-weight: bold;"><?php echo htmlspecialchars($sess['class']); ?></span></td>
                                            <td><strong><?php echo htmlspecialchars($sess['subject']); ?></strong></td>
                                            <td>
                                                <?php 
                                                $sess_times = [
                                                    1 => '09:00 AM - 09:45 AM',
                                                    2 => '09:45 AM - 10:30 AM',
                                                    3 => '10:45 AM - 11:30 AM',
                                                    4 => '11:30 AM - 12:15 PM',
                                                    5 => '01:00 PM - 01:45 PM',
                                                    6 => '01:45 PM - 02:30 PM'
                                                ];
                                                echo $sess_times[$sess['period_no']] ?? '';
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p style="color: var(--text-muted); font-style: italic;">No classes scheduled for you today.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Right sidebar links -->
                    <div style="display: flex; flex-direction: column; gap: 30px;">
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-link"></i> Portal Quicklinks</h3>
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <a href="?tab=attendance" class="portal-btn portal-btn-secondary" style="justify-content: flex-start; text-decoration: none;"><i class="fa-solid fa-user-check"></i> Mark Daily Attendance</a>
                                <a href="?tab=homework" class="portal-btn portal-btn-secondary" style="justify-content: flex-start; text-decoration: none;"><i class="fa-solid fa-book-open"></i> Review Class Homework</a>
                                <a href="?tab=exams" class="portal-btn portal-btn-secondary" style="justify-content: flex-start; text-decoration: none;"><i class="fa-solid fa-chart-line"></i> Enter Exam Grades</a>
                                <a href="?tab=messages" class="portal-btn portal-btn-secondary" style="justify-content: flex-start; text-decoration: none;"><i class="fa-solid fa-envelope"></i> Open Parent Chat Board</a>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_tab === 'attendance'): ?>
                <!-- VIEW 2: ATTENDANCE MODULE -->
                <?php 
                $att_class = isset($_GET['att_class']) ? sanitize($_GET['att_class']) : ($teacher_classes[0] ?? '');
                $att_date = isset($_GET['att_date']) ? sanitize($_GET['att_date']) : date('Y-m-d');
                
                $students_list = [];
                if (!empty($att_class)) {
                    $std_stmt = $pdo->prepare("SELECT id, roll_no, name, photo_path FROM students WHERE class = ? AND status = 'active' ORDER BY roll_no ASC");
                    $std_stmt->execute([$att_class]);
                    $students_list = $std_stmt->fetchAll();
                }

                // Fetch existing attendance values for these students on this date
                $existing_attendance = [];
                if (count($students_list) > 0) {
                    $ex_stmt = $pdo->prepare("SELECT student_id, status FROM attendance_records WHERE class = ? AND date = ?");
                    $ex_stmt->execute([$att_class, $att_date]);
                    $existing_attendance = $ex_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                }
                ?>
                
                <div class="portal-card" style="margin-bottom: 30px;">
                    <h3><i class="fa-solid fa-user-check"></i> Mark Daily Attendance</h3>
                    <form method="GET" action="" style="display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end; margin-bottom: 25px;">
                        <input type="hidden" name="tab" value="attendance">
                        
                        <div class="portal-form-group" style="margin-bottom: 0; flex: 1; min-width: 150px;">
                            <label for="att_class">Select Class</label>
                            <select id="att_class" name="att_class" class="portal-form-control" onchange="this.form.submit()">
                                <?php foreach ($teacher_classes as $tc): ?>
                                    <option value="<?php echo $tc; ?>" <?php echo $att_class === $tc ? 'selected' : ''; ?>><?php echo $tc; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="portal-form-group" style="margin-bottom: 0; flex: 1; min-width: 150px;">
                            <label for="att_date">Date</label>
                            <input type="date" id="att_date" name="att_date" class="portal-form-control" value="<?php echo $att_date; ?>" onchange="this.form.submit()">
                        </div>
                    </form>

                    <form method="POST" action="?tab=attendance">
                        <input type="hidden" name="attendance_class" value="<?php echo htmlspecialchars($att_class); ?>">
                        <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($att_date); ?>">
                        
                        <table class="portal-table">
                            <thead>
                                <tr>
                                    <th>Roll No</th>
                                    <th>Student Name</th>
                                    <th style="width: 250px; text-align: center;">Mark Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($students_list) > 0): ?>
                                    <?php foreach ($students_list as $std): 
                                        $saved_status = $existing_attendance[$std['id']] ?? 'present';
                                    ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($std['roll_no']); ?></strong></td>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <img src="<?php echo !empty($std['photo_path']) && file_exists($std['photo_path']) ? htmlspecialchars($std['photo_path']) : 'assets/images/default-avatar.png'; ?>" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; border: 1px solid var(--portal-border, #cbd5e1);" alt="Student Photo">
                                                    <span><?php echo htmlspecialchars($std['name']); ?></span>
                                                </div>
                                            </td>
                                            <td style="text-align: center;">
                                                <div style="display: flex; justify-content: center; gap: 15px;">
                                                    <label style="font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 4px;">
                                                        <input type="radio" name="status[<?php echo $std['id']; ?>]" value="present" <?php echo $saved_status === 'present' ? 'checked' : ''; ?>> Pres
                                                    </label>
                                                    <label style="font-weight: 600; cursor: pointer; color: #dc2626; display: flex; align-items: center; gap: 4px;">
                                                        <input type="radio" name="status[<?php echo $std['id']; ?>]" value="absent" <?php echo $saved_status === 'absent' ? 'checked' : ''; ?>> Abs
                                                    </label>
                                                    <label style="font-weight: 600; cursor: pointer; color: #d97706; display: flex; align-items: center; gap: 4px;">
                                                        <input type="radio" name="status[<?php echo $std['id']; ?>]" value="leave" <?php echo $saved_status === 'leave' ? 'checked' : ''; ?>> Leave
                                                    </label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 30px;">
                                            No students found in class: <?php echo htmlspecialchars($att_class); ?>.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        
                        <?php if (count($students_list) > 0): ?>
                            <div style="margin-top: 25px; text-align: right;">
                                <button type="submit" name="save_attendance" class="portal-btn">
                                    <i class="fa-solid fa-floppy-disk"></i> Submit Attendance Sheet
                                </button>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- History Log Card -->
                <div class="portal-card">
                    <h3><i class="fa-solid fa-clock-rotate-left"></i> Attendance History (Recent 15 Sheets)</h3>
                    <?php 
                    $history_stmt = $pdo->prepare("
                        SELECT date, class, 
                               SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS pres_c,
                               SUM(CASE WHEN status='absent' THEN 1 ELSE 0 END) AS abs_c,
                               SUM(CASE WHEN status='leave' THEN 1 ELSE 0 END) AS leave_c
                        FROM attendance_records 
                        WHERE marked_by_teacher_id = ?
                        GROUP BY date, class 
                        ORDER BY date DESC, class ASC 
                        LIMIT 15
                    ");
                    $history_stmt->execute([$teacher_id]);
                    $history = $history_stmt->fetchAll();
                    ?>
                    <?php if (count($history) > 0): ?>
                        <table class="portal-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Class</th>
                                    <th>Present Count</th>
                                    <th>Absent Count</th>
                                    <th>Leave Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td><strong><?php echo date('d M, Y', strtotime($h['date'])); ?></strong></td>
                                        <td><span class="badge" style="background-color: #f1f5f9; color: var(--primary-color); font-weight: bold;"><?php echo htmlspecialchars($h['class']); ?></span></td>
                                        <td style="color: #16a34a; font-weight: 700;"><?php echo $h['pres_c']; ?> Students</td>
                                        <td style="color: #dc2626; font-weight: 700;"><?php echo $h['abs_c']; ?> Students</td>
                                        <td style="color: #d97706; font-weight: 700;"><?php echo $h['leave_c']; ?> Students</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="color: var(--text-muted); font-style: italic;">No attendance sheet history recorded by you yet.</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($active_tab === 'homework'): ?>
                <!-- VIEW 3: HOMEWORK MANAGEMENT -->
                <?php 
                $sel_hw_id = isset($_GET['hw_id']) ? intval($_GET['hw_id']) : null;
                $submissions = [];
                
                if ($sel_hw_id) {
                    $sub_stmt = $pdo->prepare("
                        SELECT hs.*, s.name AS student_name, s.roll_no 
                        FROM homework_submissions hs
                        JOIN students s ON s.id = hs.student_id
                        WHERE hs.homework_id = ?
                        ORDER BY hs.submitted_at DESC
                    ");
                    $sub_stmt->execute([$sel_hw_id]);
                    $submissions = $sub_stmt->fetchAll();
                }

                // Fetch all homework posted by this teacher
                $my_homework = $pdo->prepare("SELECT * FROM homework WHERE assigned_by_teacher_id = ? ORDER BY due_date DESC");
                $my_homework->execute([$teacher_id]);
                $homework_list = $my_homework->fetchAll();
                ?>

                <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 30px;">
                    
                    <!-- Create Homework Form -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-circle-plus"></i> Create Homework Task</h3>
                        <form method="POST" action="?tab=homework" enctype="multipart/form-data">
                            
                            <div class="portal-form-group">
                                <label for="class">Target Class</label>
                                <select id="class" name="class" class="portal-form-control" required>
                                    <option value="">-- Choose Class --</option>
                                    <?php foreach ($teacher_classes as $tc): ?>
                                        <option value="<?php echo $tc; ?>"><?php echo $tc; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="portal-form-group">
                                <label for="subject">Subject / Activity Area</label>
                                <input type="text" id="subject" name="subject" class="portal-form-control" placeholder="e.g. Maths, Art, Handwriting" required>
                            </div>

                            <div class="portal-form-group">
                                <label for="title">Topic / Title</label>
                                <input type="text" id="title" name="title" class="portal-form-control" placeholder="e.g. Coloring Page 4, Alphabet Tracing" required>
                            </div>

                            <div class="portal-form-group">
                                <label for="description">Instructions Description</label>
                                <textarea id="description" name="description" class="portal-form-control" rows="4" placeholder="Detail the homework guidelines here..."></textarea>
                            </div>

                            <div class="portal-form-group">
                                <label for="due_date">Due Date</label>
                                <input type="date" id="due_date" name="due_date" class="portal-form-control" required>
                            </div>

                            <div class="portal-form-group">
                                <label for="attachment">Attachment File (PDF/Image/Optional)</label>
                                <input type="file" id="attachment" name="attachment" class="portal-form-control">
                            </div>

                            <button type="submit" name="create_homework" class="portal-btn" style="width: 100%; justify-content: center;">
                                <i class="fa-solid fa-paper-plane"></i> Publish Homework Assignment
                            </button>
                        </form>
                    </div>

                    <!-- View Assigned & Submissions -->
                    <div style="display: flex; flex-direction: column; gap: 30px;">
                        
                        <!-- List of Homework -->
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-clipboard-list"></i> Assigned Homework</h3>
                            <?php if (count($homework_list) > 0): ?>
                                <div style="display: flex; flex-direction: column; gap: 10px; max-height: 250px; overflow-y: auto;">
                                    <?php foreach ($homework_list as $hw): ?>
                                        <div style="border: 1px solid var(--border-color); border-radius: 8px; padding: 15px; 
                                                    background: <?php echo $sel_hw_id === $hw['id'] ? '#f0f9ff' : '#ffffff'; ?>;
                                                    border-color: <?php echo $sel_hw_id === $hw['id'] ? '#0284c7' : 'var(--border-color)'; ?>;">
                                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                                <strong style="color: var(--primary-color);"><?php echo htmlspecialchars($hw['title']); ?> (<?php echo htmlspecialchars($hw['class']); ?>)</strong>
                                                <span style="font-size: 0.8rem; color: #dc2626; font-weight: 700;">Due: <?php echo date('d M', strtotime($hw['due_date'])); ?></span>
                                            </div>
                                            <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 4px;"><?php echo htmlspecialchars($hw['subject']); ?></div>
                                            <div style="margin-top: 10px; display: flex; justify-content: space-between; align-items: center;">
                                                <?php if ($hw['attachment_path']): ?>
                                                    <a href="<?php echo htmlspecialchars($hw['attachment_path']); ?>" target="_blank" style="font-size: 0.8rem; color: var(--secondary-color); font-weight: 600;"><i class="fa-solid fa-file-arrow-down"></i> View PDF</a>
                                                <?php else: ?>
                                                    <span style="font-size: 0.8rem; color: #cbd5e1; font-style: italic;">No attachment</span>
                                                <?php endif; ?>
                                                
                                                <a href="?tab=homework&hw_id=<?php echo $hw['id']; ?>" class="portal-btn" style="padding: 6px 12px; font-size: 0.8rem;">
                                                    Check Submissions <i class="fa-solid fa-chevron-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="color: var(--text-muted); font-style: italic;">No homework assignments created yet.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Submissions card -->
                        <?php if ($sel_hw_id): 
                            $target_hw_title = $pdo->query("SELECT title FROM homework WHERE id = $sel_hw_id")->fetchColumn();
                        ?>
                            <div class="portal-card">
                                <h3><i class="fa-solid fa-users"></i> Submissions: <?php echo htmlspecialchars($target_hw_title); ?></h3>
                                <div style="max-height: 250px; overflow-y: auto;">
                                    <?php if (count($submissions) > 0): ?>
                                        <table class="portal-table" style="font-size: 0.85rem;">
                                            <thead>
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Note / Text</th>
                                                    <th>Attachment</th>
                                                    <th>Submitted At</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($submissions as $sub): ?>
                                                    <tr>
                                                        <td><strong><?php echo htmlspecialchars($sub['student_name']); ?></strong><br><span style="font-size:0.75rem; color:var(--text-muted);">Roll: <?php echo htmlspecialchars($sub['roll_no']); ?></span></td>
                                                        <td><?php echo nl2br(htmlspecialchars($sub['submitted_text'] ?? '')); ?></td>
                                                        <td>
                                                            <?php if ($sub['submitted_file_path']): ?>
                                                                <a href="<?php echo htmlspecialchars($sub['submitted_file_path']); ?>" target="_blank" style="color:var(--secondary-color); font-weight:bold;"><i class="fa-solid fa-file-pdf"></i> View File</a>
                                                            <?php else: ?>
                                                                -
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo date('d M, h:i A', strtotime($sub['submitted_at'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php else: ?>
                                        <p style="color: var(--text-muted); font-style: italic;">No student has submitted this homework assignment yet.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($active_tab === 'timetable'): ?>
                <!-- VIEW 4: CLASS TIMETABLE -->
                <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px;">
                    
                    <!-- Today's Schedule -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-calendar-day"></i> Today's Schedule: <?php echo date('l'); ?></h3>
                        <?php if (count($today_sessions) > 0): ?>
                            <div style="display: flex; flex-direction: column; gap: 12px;">
                                <?php foreach ($today_sessions as $sess): ?>
                                    <div style="background-color: #f8fafc; border-left: 4px solid var(--secondary-color); padding: 15px; border-radius: 8px; border: 1px solid var(--border-color); border-left-width: 4px;">
                                        <div style="display: flex; justify-content: space-between; align-items: center;">
                                            <span style="font-weight: 700; font-size: 1rem; color: var(--primary-color);">Period <?php echo $sess['period_no']; ?></span>
                                            <span class="badge" style="background: rgba(13,44,84,0.05); color: var(--primary-color); font-weight: bold;"><?php echo htmlspecialchars($sess['class']); ?></span>
                                        </div>
                                        <div style="font-weight: 600; font-size: 0.95rem; margin-top: 5px;"><?php echo htmlspecialchars($sess['subject']); ?></div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 4px;">
                                            <i class="fa-solid fa-clock"></i> <?php echo $sess_times[$sess['period_no']] ?? ''; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: var(--text-muted); font-style: italic;">No sessions scheduled for you today.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Weekly Timetable Grid -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-calendar-week"></i> Weekly Timetable Grid</h3>
                        <?php 
                        // Fetch all timetable slots for this teacher across all classes
                        $all_slots_stmt = $pdo->prepare("
                            SELECT ts.*, t.class 
                            FROM timetable_slots ts 
                            JOIN timetables t ON t.id = ts.timetable_id 
                            WHERE ts.teacher_id = ?
                            ORDER BY ts.period_no ASC
                        ");
                        $all_slots_stmt->execute([$teacher_id]);
                        $all_slots = $all_slots_stmt->fetchAll();

                        $weekly_grid = [];
                        foreach ($all_slots as $as) {
                            $weekly_grid[$as['day_of_week']][$as['period_no']] = $as;
                        }
                        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                        ?>
                        <div style="overflow-x: auto;">
                            <table class="portal-table" style="font-size: 0.85rem; min-width: 600px;">
                                <thead>
                                    <tr>
                                        <th>Day</th>
                                        <?php for ($p = 1; $p <= 6; $p++): ?>
                                            <th style="text-align: center;">Per <?php echo $p; ?></th>
                                        <?php endfor; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($days as $dy): ?>
                                        <tr>
                                            <td style="font-weight: 700; background: #f8fafc;"><?php echo $dy; ?></td>
                                            <?php for ($p = 1; $p <= 6; $p++): ?>
                                                <td style="text-align: center; vertical-align: middle; height: 50px;">
                                                    <?php if (isset($weekly_grid[$dy][$p])): 
                                                        $w_slot = $weekly_grid[$dy][$p];
                                                    ?>
                                                        <div style="background-color: #eff6ff; padding: 4px; border-radius: 4px; border-left: 2.5px solid #2563eb;">
                                                            <strong><?php echo htmlspecialchars($w_slot['subject']); ?></strong>
                                                            <div style="font-size: 0.72rem; color: var(--text-muted);"><?php echo htmlspecialchars($w_slot['class']); ?></div>
                                                        </div>
                                                    <?php else: ?>
                                                        <span style="color: #cbd5e1; font-style: italic; font-size: 0.75rem;">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endfor; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_tab === 'exams'): ?>
                <!-- VIEW 5: EXAM & MARKS -->
                <?php 
                $sel_exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : null;
                $exam_students = [];
                $exam_details = null;
                $exam_results_map = [];

                if ($sel_exam_id) {
                    $exam_stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ? LIMIT 1");
                    $exam_stmt->execute([$sel_exam_id]);
                    $exam_details = $exam_stmt->fetch();

                    if ($exam_details) {
                        // Fetch active students in class of this exam
                        $st_stmt = $pdo->prepare("SELECT id, roll_no, name FROM students WHERE class = ? AND status = 'active' ORDER BY roll_no ASC");
                        $st_stmt->execute([$exam_details['class']]);
                        $exam_students = $st_stmt->fetchAll();

                        // Fetch existing marks
                        $res_stmt = $pdo->prepare("SELECT student_id, marks FROM exam_results WHERE exam_id = ?");
                        $res_stmt->execute([$sel_exam_id]);
                        $exam_results_map = $res_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                    }
                }

                // Fetch exams created by this teacher
                $my_exams_stmt = $pdo->prepare("SELECT * FROM exams WHERE created_by_teacher_id = ? ORDER BY exam_date DESC");
                $my_exams_stmt->execute([$teacher_id]);
                $my_exams = $my_exams_stmt->fetchAll();
                ?>

                <div style="display: grid; grid-template-columns: 1fr 1.3fr; gap: 30px;">
                    
                    <!-- Create Test Form -->
                    <div style="display: flex; flex-direction: column; gap: 30px;">
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-plus-circle"></i> Create / Schedule Test</h3>
                            <form method="POST" action="?tab=exams">
                                <div class="portal-form-group">
                                    <label for="class">Select Class</label>
                                    <select id="class" name="class" class="portal-form-control" required>
                                        <option value="">-- Choose Class --</option>
                                        <?php foreach ($teacher_classes as $tc): ?>
                                            <option value="<?php echo $tc; ?>"><?php echo $tc; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="portal-form-group">
                                    <label for="exam_name">Test / Exam Name</label>
                                    <input type="text" id="exam_name" name="exam_name" class="portal-form-control" placeholder="e.g. Unit Test 1, First Semester Maths" required>
                                </div>
                                <div class="portal-form-group">
                                    <label for="exam_date">Exam Date</label>
                                    <input type="date" id="exam_date" name="exam_date" class="portal-form-control" required>
                                </div>
                                <button type="submit" name="create_test" class="portal-btn" style="width: 100%; justify-content: center;">
                                    <i class="fa-solid fa-calendar-check"></i> Schedule Test
                                </button>
                            </form>
                        </div>

                        <!-- Scheduled Test List -->
                        <div class="portal-card">
                            <h3><i class="fa-solid fa-list-check"></i> Select Scheduled Test</h3>
                            <?php if (count($my_exams) > 0): ?>
                                <div style="display: flex; flex-direction: column; gap: 10px; max-height: 250px; overflow-y: auto;">
                                    <?php foreach ($my_exams as $ex): ?>
                                        <a href="?tab=exams&exam_id=<?php echo $ex['id']; ?>" 
                                           style="display: block; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; text-decoration: none; color: inherit;
                                                  background: <?php echo $sel_exam_id === $ex['id'] ? '#f0f9ff' : '#ffffff'; ?>;
                                                  border-color: <?php echo $sel_exam_id === $ex['id'] ? '#0284c7' : 'var(--border-color)'; ?>;">
                                            <div style="font-weight: 700; color: var(--primary-color);"><?php echo htmlspecialchars($ex['exam_name']); ?></div>
                                            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); margin-top: 5px;">
                                                <span>Class: <strong><?php echo htmlspecialchars($ex['class']); ?></strong></span>
                                                <span>Date: <?php echo date('d M, Y', strtotime($ex['exam_date'])); ?></span>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="color: var(--text-muted); font-style: italic;">No scheduled tests found.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Enter Marks Workspace -->
                    <div class="portal-card">
                        <?php if ($exam_details): ?>
                            <h3><i class="fa-solid fa-pen-to-square"></i> Enter Marks: <?php echo htmlspecialchars($exam_details['exam_name']); ?></h3>
                            <p style="font-size:0.9rem; color:var(--text-muted); margin-bottom: 20px;">Class: <strong><?php echo htmlspecialchars($exam_details['class']); ?></strong> | Max Marks: 100</p>
                            
                            <form method="POST" action="?tab=exams&exam_id=<?php echo $sel_exam_id; ?>">
                                <input type="hidden" name="exam_id" value="<?php echo $sel_exam_id; ?>">
                                <table class="portal-table" style="font-size:0.9rem;">
                                    <thead>
                                        <tr>
                                            <th>Roll No</th>
                                            <th>Student Name</th>
                                            <th style="width: 150px; text-align: center;">Marks (out of 100)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($exam_students) > 0): ?>
                                            <?php foreach ($exam_students as $std): 
                                                $saved_mark = $exam_results_map[$std['id']] ?? '';
                                            ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($std['roll_no']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($std['name']); ?></td>
                                                    <td>
                                                        <input type="number" step="0.1" name="marks[<?php echo $std['id']; ?>]" 
                                                               class="portal-form-control" style="text-align: center; padding: 6px;" 
                                                               min="0" max="100" placeholder="Enter Score" 
                                                               value="<?php echo htmlspecialchars($saved_mark); ?>">
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 25px;">
                                                    No active students in class: <?php echo htmlspecialchars($exam_details['class']); ?>.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                                
                                <?php if (count($exam_students) > 0): ?>
                                    <div style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center;">
                                        <!-- Result summary stats -->
                                        <div style="font-size: 0.85rem; color: var(--text-muted);">
                                            <?php 
                                            // Compute simple stats
                                            $scores = array_filter($exam_results_map, 'is_numeric');
                                            if (count($scores) > 0) {
                                                $avg = round(array_sum($scores) / count($scores), 1);
                                                $top = max($scores);
                                                echo "Class Average: <strong>{$avg}</strong> | Top Score: <strong>{$top}</strong>";
                                            }
                                            ?>
                                        </div>
                                        <button type="submit" name="publish_marks" class="portal-btn">
                                            <i class="fa-solid fa-circle-check"></i> Publish Marks Sheet
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </form>
                        <?php else: ?>
                            <div style="text-align: center; padding: 60px; color: var(--text-muted);">
                                <i class="fa-solid fa-file-invoice" style="font-size: 3.5rem; opacity: 0.3; margin-bottom: 15px; display: block;"></i>
                                <h4 style="margin:0 0 5px; color:var(--primary-color);">No Test Selected</h4>
                                <p style="margin:0; font-size:0.9rem;">Select a test from the scheduled list on the left to grade students.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($active_tab === 'students'): ?>
                <!-- VIEW 6: STUDENT MANAGEMENT -->
                <?php 
                $sel_class = isset($_GET['sel_class']) ? sanitize($_GET['sel_class']) : ($teacher_classes[0] ?? '');
                $class_students = [];

                if (!empty($sel_class)) {
                    $std_list_stmt = $pdo->prepare("
                        SELECT s.*, sa.username 
                        FROM students s
                        LEFT JOIN student_accounts sa ON sa.student_id = s.id
                        WHERE s.class = ? AND s.status = 'active'
                        ORDER BY s.roll_no ASC
                    ");
                    $std_list_stmt->execute([$sel_class]);
                    $class_students = $std_list_stmt->fetchAll();
                }

                $sel_std_id = isset($_GET['std_profile_id']) ? intval($_GET['std_profile_id']) : null;
                $profile_student = null;
                $parent_profile = null;

                if ($sel_std_id) {
                    $prof_stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
                    $prof_stmt->execute([$sel_std_id]);
                    $profile_student = $prof_stmt->fetch();

                    if ($profile_student) {
                        // Fetch mapped parent details
                        $parent_stmt = $pdo->prepare("
                            SELECT pa.*, ps.relation 
                            FROM parent_accounts pa 
                            JOIN parent_students ps ON ps.parent_id = pa.id 
                            WHERE ps.student_id = ? LIMIT 1
                        ");
                        $parent_stmt->execute([$sel_std_id]);
                        $parent_profile = $parent_stmt->fetch();
                    }
                }
                ?>

                <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 30px;">
                    
                    <!-- Class students list -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-user-graduate"></i> Class Directory</h3>
                        
                        <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end; margin-bottom: 20px;">
                            <input type="hidden" name="tab" value="students">
                            <div class="portal-form-group" style="margin-bottom: 0; flex: 1;">
                                <label for="sel_class">Filter Class</label>
                                <select id="sel_class" name="sel_class" class="portal-form-control" onchange="this.form.submit()">
                                    <?php foreach ($teacher_classes as $tc): ?>
                                        <option value="<?php echo $tc; ?>" <?php echo $sel_class === $tc ? 'selected' : ''; ?>><?php echo $tc; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>

                        <table class="portal-table" style="font-size: 0.9rem;">
                            <thead>
                                <tr>
                                    <th>Roll No</th>
                                    <th>Name</th>
                                    <th>Portal Account</th>
                                    <th style="width: 100px; text-align: center;">Profile</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($class_students) > 0): ?>
                                    <?php foreach ($class_students as $std): ?>
                                        <tr style="background: <?php echo $sel_std_id === $std['id'] ? '#f0f9ff' : 'transparent'; ?>;">
                                            <td><strong><?php echo htmlspecialchars($std['roll_no']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($std['name']); ?></td>
                                            <td>
                                                <?php if ($std['username']): ?>
                                                    <span style="font-size:0.8rem; color:#16a34a; font-weight:700;"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($std['username']); ?></span>
                                                <?php else: ?>
                                                    <span style="font-size:0.8rem; color:#94a3b8; font-style:italic;"><i class="fa-solid fa-triangle-exclamation"></i> No login account</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: center;">
                                                <a href="?tab=students&sel_class=<?php echo urlencode($sel_class); ?>&std_profile_id=<?php echo $std['id']; ?>" 
                                                   class="portal-btn" style="padding: 6px 10px; font-size: 0.8rem;">
                                                    <i class="fa-solid fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 25px;">
                                            No active students in class: <?php echo htmlspecialchars($sel_class); ?>.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Student Detail Profile Card -->
                    <div class="portal-card">
                        <?php if ($profile_student): ?>
                            <h3><i class="fa-solid fa-address-card"></i> Student Detailed Profile</h3>
                            
                            <div style="display: flex; flex-direction: column; gap: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px;">
                                <div style="display: flex; justify-content: space-between;">
                                    <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">Student Name</span>
                                    <strong style="color:var(--primary-color); font-size:1.1rem;"><?php echo htmlspecialchars($profile_student['name']); ?></strong>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">Roll Number</span>
                                    <strong><?php echo htmlspecialchars($profile_student['roll_no']); ?></strong>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">Class</span>
                                    <strong><?php echo htmlspecialchars($profile_student['class']); ?></strong>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">Aadhar Card Number</span>
                                    <strong><?php echo htmlspecialchars($profile_student['aadhar_no'] ?? 'Not Recorded'); ?></strong>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">Residential Address</span>
                                    <span style="text-align: right; max-width: 60%; font-size: 0.9rem; font-weight: 600;"><?php echo htmlspecialchars($profile_student['address'] ?? 'Not Recorded'); ?></span>
                                </div>
                            </div>

                            <h4 style="margin: 0 0 15px; color: var(--secondary-color); font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">Parent / Guardian Contact Details</h4>
                            <?php if ($parent_profile): ?>
                                <div style="display: flex; flex-direction: column; gap: 15px;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">Guardian Name</span>
                                        <strong><?php echo htmlspecialchars($parent_profile['parent_name']); ?> (<?php echo htmlspecialchars($parent_profile['relation'] ?? 'Guardian'); ?>)</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">Contact Phone</span>
                                        <strong><?php echo htmlspecialchars($parent_profile['phone'] ?? 'Not Recorded'); ?></strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">Email Address</span>
                                        <strong><?php echo htmlspecialchars($parent_profile['email'] ?? 'Not Recorded'); ?></strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="color:var(--text-muted); font-size:0.8rem; font-weight:700; text-transform:uppercase;">WhatsApp Notification No</span>
                                        <strong style="color: #25d366;"><i class="fa-brands fa-whatsapp"></i> <?php echo htmlspecialchars($profile_student['whatsapp_no'] ?? 'Not Recorded'); ?></strong>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p style="color: var(--text-muted); font-style: italic; font-size: 0.9rem;">No mapped parent account records found for this student. Setup maps in the Admin console.</p>
                            <?php endif; ?>
                            
                        <?php else: ?>
                            <div style="text-align: center; padding: 60px; color: var(--text-muted);">
                                <i class="fa-solid fa-user-tag" style="font-size: 3.5rem; opacity: 0.3; margin-bottom: 15px; display: block;"></i>
                                <h4 style="margin:0 0 5px; color:var(--primary-color);">No Student Selected</h4>
                                <p style="margin:0; font-size:0.9rem;">Select a student from the directory roster to view detailed profiles and parent contacts.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($active_tab === 'notices'): ?>
                <!-- VIEW 7: NOTICE BOARD -->
                <div style="display: grid; grid-template-columns: 1fr 1.3fr; gap: 30px;">
                    
                    <!-- Create Notice Form -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-plus-circle"></i> Create Announcement</h3>
                        <form method="POST" action="?tab=notices">
                            <div class="portal-form-group">
                                <label for="title">Announcement Title</label>
                                <input type="text" id="title" name="title" class="portal-form-control" placeholder="e.g. Sports Day Meet postponement" required>
                            </div>
                            <div class="portal-form-group">
                                <label for="content">Notice Content Detail</label>
                                <textarea id="content" name="content" class="portal-form-control" rows="6" placeholder="Write notice content details here..." required></textarea>
                            </div>
                            <div class="portal-form-group" style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" id="is_pinned" name="is_pinned" style="width: 18px; height: 18px; cursor: pointer;">
                                <label for="is_pinned" style="margin-bottom: 0; cursor: pointer; font-weight: 600;">Pin notice to top of public notice board</label>
                            </div>
                            <button type="submit" name="create_notice" class="portal-btn" style="width: 100%; justify-content: center;">
                                <i class="fa-solid fa-bullhorn"></i> Publish Notice Circular
                            </button>
                        </form>
                    </div>

                    <!-- List of Notices -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-clipboard-list"></i> Posted Announcements</h3>
                        <?php 
                        $all_notices = $pdo->query("SELECT * FROM notices ORDER BY is_pinned DESC, created_at DESC LIMIT 10")->fetchAll();
                        ?>
                        <div style="display: flex; flex-direction: column; gap: 15px; max-height: 480px; overflow-y: auto;">
                            <?php if (count($all_notices) > 0): ?>
                                <?php foreach ($all_notices as $nt): ?>
                                    <div style="border: 1px solid var(--border-color); border-radius: 8px; padding: 18px; position: relative; 
                                                background: <?php echo $nt['is_pinned'] ? '#fffbeb' : '#ffffff'; ?>;
                                                border-left: 4px solid <?php echo $nt['is_pinned'] ? '#d97706' : 'var(--primary-color)'; ?>;">
                                        <?php if ($nt['is_pinned']): ?>
                                            <span style="position: absolute; top: 15px; right: 15px; font-size: 0.8rem; color: #d97706; font-weight: 700;">
                                                <i class="fa-solid fa-thumbtack"></i> Pinned
                                            </span>
                                        <?php endif; ?>
                                        <strong style="font-size: 1rem; color: var(--primary-color); display: block; max-width: 80%;"><?php echo htmlspecialchars($nt['title']); ?></strong>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo date('d M, Y h:i A', strtotime($nt['created_at'])); ?></span>
                                        <p style="font-size: 0.9rem; color: #334155; margin-top: 10px; line-height: 1.5;"><?php echo nl2br(htmlspecialchars($nt['content'])); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="color: var(--text-muted); font-style: italic;">No notice board postings found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_tab === 'materials'): ?>
                <!-- VIEW 8: STUDY MATERIALS / NOTES UPLOADER -->
                <?php 
                // Fetch materials uploaded by this teacher
                $my_mat_stmt = $pdo->prepare("SELECT * FROM library_items WHERE uploaded_by_teacher_id = ? ORDER BY id DESC");
                $my_mat_stmt->execute([$teacher_id]);
                $my_materials = $my_mat_stmt->fetchAll();

                // Handle delete material
                if (isset($_GET['delete_material'])) {
                    $del_mat_id = intval($_GET['delete_material']);
                    try {
                        // Fetch file path to delete from server
                        $f_path_stmt = $pdo->prepare("SELECT file_path FROM library_items WHERE id = ? AND uploaded_by_teacher_id = ?");
                        $f_path_stmt->execute([$del_mat_id, $teacher_id]);
                        $f_path = $f_path_stmt->fetchColumn();

                        if ($f_path && file_exists($f_path)) {
                            unlink($f_path);
                        }

                        $del_stmt = $pdo->prepare("DELETE FROM library_items WHERE id = ? AND uploaded_by_teacher_id = ?");
                        $del_stmt->execute([$del_mat_id, $teacher_id]);
                        $_SESSION['flash_success'] = "Study material removed from digital library!";
                        redirect("?tab=materials");
                    } catch (Exception $e) {
                        $error = "Failed to delete: " . $e->getMessage();
                    }
                }
                ?>

                <div style="display: grid; grid-template-columns: 1fr 1.3fr; gap: 30px;">
                    
                    <!-- Upload form -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-cloud-arrow-up"></i> Upload Study Material</h3>
                        <form method="POST" action="?tab=materials" enctype="multipart/form-data">
                            
                            <div class="portal-form-group">
                                <label for="title">Title / Name</label>
                                <input type="text" id="title" name="title" class="portal-form-control" placeholder="e.g. Nursery Rhymes PDF, Alphabets Video" required>
                            </div>
                            
                            <div class="portal-form-group">
                                <label for="item_type">Material Category Type</label>
                                <select id="item_type" name="item_type" class="portal-form-control" required>
                                    <option value="pdf">PDF E-Book / Syllabus</option>
                                    <option value="ebook">Notes / Document</option>
                                    <option value="link">External Web Link / Video URL</option>
                                </select>
                            </div>

                            <div class="portal-form-group">
                                <label for="class">Select Target Class</label>
                                <select id="class" name="class" class="portal-form-control" required>
                                    <option value="All">All Classes (General Library)</option>
                                    <?php foreach ($teacher_classes as $tc): ?>
                                        <option value="<?php echo $tc; ?>"><?php echo $tc; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="portal-form-group">
                                <label for="subject">Subject / Activity Name</label>
                                <input type="text" id="subject" name="subject" class="portal-form-control" placeholder="e.g. Science, Music, General" required>
                            </div>

                            <div class="portal-form-group">
                                <label for="material_file">Upload File (PDF / Notes / Image)</label>
                                <input type="file" id="material_file" name="material_file" class="portal-form-control">
                            </div>

                            <div class="portal-form-group">
                                <label for="external_url">External Video / Website URL (If category type is 'Link')</label>
                                <input type="url" id="external_url" name="external_url" class="portal-form-control" placeholder="https://youtube.com/watch?...">
                            </div>

                            <button type="submit" name="upload_material" class="portal-btn" style="width: 100%; justify-content: center;">
                                <i class="fa-solid fa-arrow-up-from-bracket"></i> Upload Material to Library
                            </button>
                        </form>
                    </div>

                    <!-- My uploaded list -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-folder-open"></i> Uploaded Study Notes</h3>
                        <div style="overflow-x: auto; max-height: 480px;">
                            <table class="portal-table" style="font-size: 0.85rem;">
                                <thead>
                                    <tr>
                                        <th>Material Info</th>
                                        <th>Target</th>
                                        <th>Source File</th>
                                        <th style="width: 70px; text-align: center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($my_materials) > 0): ?>
                                        <?php foreach ($my_materials as $mat): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($mat['title']); ?></strong><br>
                                                    <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Type: <?php echo htmlspecialchars($mat['item_type']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge" style="background-color: #f1f5f9; color: var(--primary-color); font-weight: bold; font-size: 0.75rem;"><?php echo htmlspecialchars($mat['class']); ?></span><br>
                                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($mat['subject']); ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($mat['file_path']): ?>
                                                        <a href="<?php echo htmlspecialchars($mat['file_path']); ?>" target="_blank" style="color:var(--secondary-color); font-weight:bold;"><i class="fa-solid fa-file-pdf"></i> View File</a>
                                                    <?php elseif ($mat['external_url']): ?>
                                                        <a href="<?php echo htmlspecialchars($mat['external_url']); ?>" target="_blank" style="color:var(--secondary-color); font-weight:bold;"><i class="fa-solid fa-link"></i> Web Link</a>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td style="text-align: center;">
                                                    <a href="?tab=materials&delete_material=<?php echo $mat['id']; ?>" 
                                                       onclick="return confirmDelete('Remove this study material from the digital library?')"
                                                       style="color: #dc2626;" title="Delete Resource">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 30px;">
                                                You haven't uploaded any study materials yet.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_tab === 'messages'): ?>
                <!-- VIEW 9: MESSAGING PLATFORM -->
                <?php 
                $sel_thread_id = isset($_GET['thread_id']) ? intval($_GET['thread_id']) : null;
                $chat_messages = [];
                $chat_thread = null;

                if ($sel_thread_id) {
                    // Fetch thread details
                    $th_details_stmt = $pdo->prepare("
                        SELECT mt.*, pa.parent_name, s.name AS student_name 
                        FROM message_threads mt
                        JOIN parent_accounts pa ON pa.id = mt.parent_id
                        LEFT JOIN students s ON s.id = mt.student_id
                        WHERE mt.id = ? AND mt.teacher_id = ? LIMIT 1
                    ");
                    $th_details_stmt->execute([$sel_thread_id, $teacher_id]);
                    $chat_thread = $th_details_stmt->fetch();

                    if ($chat_thread) {
                        // Fetch messages inside this thread
                        $c_msg_stmt = $pdo->prepare("
                            SELECT * FROM messages 
                            WHERE thread_id = ? 
                            ORDER BY id ASC
                        ");
                        $c_msg_stmt->execute([$sel_thread_id]);
                        $chat_messages = $c_msg_stmt->fetchAll();
                    }
                }

                // Fetch active threads for this teacher
                $my_threads = [];
                try {
                    $th_stmt = $pdo->prepare("
                        SELECT mt.id, pa.parent_name, s.name AS student_name,
                               (SELECT content FROM messages WHERE thread_id = mt.id ORDER BY id DESC LIMIT 1) AS last_content
                        FROM message_threads mt
                        JOIN parent_accounts pa ON pa.id = mt.parent_id
                        LEFT JOIN students s ON s.id = mt.student_id
                        WHERE mt.teacher_id = ?
                        ORDER BY mt.created_at DESC
                    ");
                    $th_stmt->execute([$teacher_id]);
                    $my_threads = $th_stmt->fetchAll();
                } catch (Exception $e) {
                    // Fallback
                }
                ?>
                
                <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 30px; margin-bottom: 30px;">
                    
                    <!-- Direct Chat Layout -->
                    <div class="portal-card">
                        <h3><i class="fa-solid fa-comments"></i> Parent Communication Board</h3>
                        <div class="chat-layout">
                            <!-- Chat Sidebar Threads list -->
                            <div class="chat-sidebar">
                                <?php if (count($my_threads) > 0): ?>
                                    <?php foreach ($my_threads as $th): ?>
                                        <a href="?tab=messages&thread_id=<?php echo $th['id']; ?>" 
                                           class="chat-thread-link <?php echo $sel_thread_id === $th['id'] ? 'active' : ''; ?>">
                                            <strong style="font-size: 0.9rem; color: var(--primary-color);"><i class="fa-solid fa-user-circle"></i> <?php echo htmlspecialchars($th['parent_name']); ?></strong>
                                            <?php if ($th['student_name']): ?>
                                                <span style="font-size:0.75rem; color:var(--text-muted);">Ref Student: <?php echo htmlspecialchars($th['student_name']); ?></span>
                                            <?php endif; ?>
                                            <span style="font-size:0.8rem; color:#475569; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:200px;">
                                                <?php echo htmlspecialchars($th['last_content'] ?? 'Click to open chat'); ?>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p style="color:var(--text-muted); font-style:italic; padding: 20px; text-align:center; font-size:0.85rem;">No active parent threads found.</p>
                                <?php endif; ?>
                            </div>

                            <!-- Chat Messages viewport -->
                            <div class="chat-body">
                                <?php if ($chat_thread): ?>
                                    <div class="chat-history" id="teacherChatHistory">
                                        <?php foreach ($chat_messages as $m): 
                                            $is_sent = $m['sender_role'] === 'teacher';
                                            $sender_name = $is_sent ? 'You (Teacher)' : ($m['sender_role'] === 'parent' ? $chat_thread['parent_name'] : 'Administrator');
                                        ?>
                                            <div style="display: flex; flex-direction: column; align-items: <?php echo $is_sent ? 'flex-end' : 'flex-start'; ?>;">
                                                <span style="font-size:0.7rem; color:var(--text-muted); font-weight:700; margin-bottom:2px;"><?php echo htmlspecialchars($sender_name); ?></span>
                                                <div class="chat-bubble <?php echo $is_sent ? 'chat-bubble-sent' : 'chat-bubble-received'; ?>">
                                                    <?php echo nl2br(htmlspecialchars($m['content'])); ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <!-- Input bar -->
                                    <form method="POST" action="?tab=messages&thread_id=<?php echo $sel_thread_id; ?>" style="display:flex; gap:10px; padding:15px; border-top:1px solid var(--border-color); margin-bottom:0;">
                                        <input type="hidden" name="thread_id" value="<?php echo $sel_thread_id; ?>">
                                        <input type="text" name="message_content" class="portal-form-control" style="margin-bottom:0;" placeholder="Type reply as teacher..." required autocomplete="off">
                                        <button type="submit" name="send_direct_message" class="portal-btn">
                                            Send <i class="fa-solid fa-paper-plane"></i>
                                        </button>
                                    </form>
                                    
                                    <script>
                                        document.addEventListener('DOMContentLoaded', () => {
                                            const ch = document.getElementById('teacherChatHistory');
                                            if (ch) ch.scrollTop = ch.scrollHeight;
                                        });
                                    </script>
                                <?php else: ?>
                                    <div style="flex-grow:1; display:flex; flex-direction:column; align-items:center; justify-content:center; padding: 40px; color:var(--text-muted);">
                                        <i class="fa-solid fa-comments-dollar" style="font-size: 3rem; opacity:0.3; margin-bottom:10px;"></i>
                                        <p style="font-size:0.9rem;">Select a parent thread from the left panel to begin chatting.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Class Broadcast Announcement -->
                    <div class="portal-card" style="height: fit-content;">
                        <h3><i class="fa-solid fa-bullhorn"></i> Send Class Broadcast</h3>
                        <form method="POST" action="?tab=messages">
                            <div class="portal-form-group">
                                <label for="broadcast_class">Select Target Class</label>
                                <select id="broadcast_class" name="broadcast_class" class="portal-form-control" required>
                                    <option value="">-- Choose Class --</option>
                                    <?php foreach ($teacher_classes as $tc): ?>
                                        <option value="<?php echo $tc; ?>"><?php echo $tc; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="portal-form-group">
                                <label for="broadcast_content">Broadcast Message</label>
                                <textarea id="broadcast_content" name="broadcast_content" class="portal-form-control" rows="5" placeholder="Type a message to be broadcasted to all parents of the selected class..." required></textarea>
                            </div>
                            
                            <button type="submit" name="broadcast_message" class="portal-btn" style="width: 100%; justify-content: center;">
                                <i class="fa-solid fa-tower-broadcast"></i> Send Broadcast Message
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Online class Google Meet / Zoom Links Card (Future Integration Mock) -->
                <div class="portal-card">
                    <h3><i class="fa-solid fa-video"></i> Digital Virtual Classes (Future Integration)</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div style="border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; text-align: center; background-color:#f0fdf4;">
                            <div style="font-size: 2.2rem; color: #15803d; margin-bottom: 8px;"><i class="fa-solid fa-camera"></i></div>
                            <strong style="color: #15803d; font-size: 1.1rem; display: block; margin-bottom: 5px;">Google Meet Link</strong>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 15px;">Establish a quick Google Meet classroom room for students.</p>
                            <a href="https://meet.google.com/new" target="_blank" class="portal-btn" style="background-color: #15803d;"><i class="fa-solid fa-plus-circle"></i> Create Room</a>
                        </div>
                        <div style="border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; text-align: center; background-color:#eff6ff;">
                            <div style="font-size: 2.2rem; color: #1d4ed8; margin-bottom: 8px;"><i class="fa-solid fa-video-slash"></i></div>
                            <strong style="color: #1d4ed8; font-size: 1.1rem; display: block; margin-bottom: 5px;">Zoom Meeting Room</strong>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 15px;">Integrate Zoom meetings slot directly with student calendars.</p>
                            <a href="https://zoom.us/start/webmeeting" target="_blank" class="portal-btn" style="background-color: #1d4ed8;"><i class="fa-solid fa-arrow-up-right-from-square"></i> Host Zoom</a>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_tab === 'profile'): ?>
                <!-- VIEW 10: TEACHER PROFILE SETTINGS -->
                <?php 
                $me = $pdo->prepare("SELECT * FROM teacher_accounts WHERE id = ? LIMIT 1");
                $me->execute([$teacher_id]);
                $profile = $me->fetch();
                ?>
                <div class="portal-card" style="max-width: 600px; margin: 0 auto;">
                    <h3><i class="fa-solid fa-user-gear"></i> Profile & Security Settings</h3>
                    <form method="POST" action="?tab=profile">
                        <div class="portal-form-group">
                            <label for="teacher_name">Teacher Display Name</label>
                            <input type="text" id="teacher_name" name="teacher_name" class="portal-form-control" value="<?php echo htmlspecialchars($profile['teacher_name']); ?>" required>
                        </div>
                        
                        <div class="portal-form-group">
                            <label for="email">Portal Username Email</label>
                            <input type="email" id="email" name="email" class="portal-form-control" value="<?php echo htmlspecialchars($profile['email']); ?>" required>
                        </div>

                        <div class="portal-form-group">
                            <label for="phone">Contact Phone</label>
                            <input type="text" id="phone" name="phone" class="portal-form-control" value="<?php echo htmlspecialchars($profile['phone']); ?>" required>
                        </div>

                        <div class="portal-form-group" style="border-top: 1px solid var(--border-color); padding-top: 20px; margin-top: 20px;">
                            <label for="new_password">Change Portal Password (Leave blank to keep current)</label>
                            <input type="password" id="new_password" name="new_password" class="portal-form-control" placeholder="Enter new password">
                        </div>

                        <button type="submit" name="update_profile" class="portal-btn" style="width: 100%; justify-content: center; margin-top: 10px;">
                            <i class="fa-solid fa-floppy-disk"></i> Update Profile Credentials
                        </button>
                    </form>
                </div>

            <?php endif; ?>

        </section>

    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
