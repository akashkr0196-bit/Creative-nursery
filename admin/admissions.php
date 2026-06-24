<?php
// Include admin header layout (session security checked here)
require_once 'includes/admin-header.php';

$success = '';
$error = '';
$credentials_to_show = null; // Holds credentials generated after approval

// Check for session flash messages
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// ----------------------------------------------------
// 1. HELPERS & FILE UPLOAD HANDLER
// ----------------------------------------------------
function uploadDoc($file_key, $application_no, $field_name) {
    if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES[$file_key]['tmp_name'];
        $orig_name = $_FILES[$file_key]['name'];
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        if (!in_array($ext, $allowed_exts)) {
            return ['error' => "Invalid file format for $field_name. Allowed: JPG, PNG, PDF, DOC."];
        }
        
        $upload_dir = '../uploads/admissions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Clean name
        $new_name = str_replace('-', '_', $application_no) . '_' . $file_key . '_' . time() . '.' . $ext;
        $dest = $upload_dir . $new_name;
        
        if (move_uploaded_file($tmp_name, $dest)) {
            return ['path' => 'uploads/admissions/' . $new_name];
        } else {
            return ['error' => "Failed to save file for $field_name."];
        }
    }
    return ['path' => null];
}

// ----------------------------------------------------
// 2. FORM ACTIONS (ADD / EDIT)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_admission'])) {
    $action_type = sanitize($_POST['action_type']); // 'add' or 'edit'
    $admission_id = isset($_POST['admission_id']) ? (int)$_POST['admission_id'] : 0;
    
    // Core Fields
    $name = sanitize($_POST['name']);
    $class = sanitize($_POST['class']);
    $session = sanitize($_POST['session']);
    $admission_date = sanitize($_POST['admission_date']);
    $gender = sanitize($_POST['gender']);
    $dob = sanitize($_POST['dob']);
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $blood_group = sanitize($_POST['blood_group']);
    $aadhar_no = sanitize($_POST['aadhar_no']);
    $category = sanitize($_POST['category']);
    $religion = sanitize($_POST['religion']);
    
    $father_name = sanitize($_POST['father_name']);
    $father_education = sanitize($_POST['father_education']);
    $father_occupation = sanitize($_POST['father_occupation']);
    $father_phone = sanitize($_POST['father_phone']);
    $phone = $father_phone; 
    
    $mother_name = sanitize($_POST['mother_name']);
    $mother_education = sanitize($_POST['mother_education']);
    $mother_phone = sanitize($_POST['mother_phone']);
    $whatsapp_no = sanitize($_POST['whatsapp_no']);
    $email = sanitize($_POST['email']);
    
    $village_area = sanitize($_POST['village_area']);
    $post_office = sanitize($_POST['post_office']);
    $police_station = sanitize($_POST['police_station']);
    $district = sanitize($_POST['district']);
    $state = sanitize($_POST['state']);
    $pin_code = sanitize($_POST['pin_code']);
    
    $address = trim("$village_area, PO $post_office, PS $police_station, $district, $state - $pin_code");
    
    $prev_school_name = sanitize($_POST['prev_school_name']);
    $prev_class = sanitize($_POST['prev_class']);
    $prev_tc_no = sanitize($_POST['prev_tc_no']);
    
    $status = sanitize($_POST['status']);
    
    $doc_photo = null;
    $doc_aadhaar = null;
    $doc_birth_cert = null;
    $doc_tc = null;
    $doc_caste = null;
    
    if ($action_type === 'add') {
        // Generate dynamic application number ADM-YYYY-XXXXX
        $year = date('Y');
        $is_unique = false;
        $application_no = '';
        while (!$is_unique) {
            $random_code = sprintf("%05d", mt_rand(1, 99999));
            $application_no = "ADM-{$year}-{$random_code}";
            $dup_check = $pdo->prepare("SELECT COUNT(*) FROM admissions WHERE application_no = ?");
            $dup_check->execute([$application_no]);
            if ($dup_check->fetchColumn() == 0) {
                $is_unique = true;
            }
        }
    } else {
        $stmt = $pdo->prepare("SELECT application_no, doc_photo, doc_aadhaar, doc_birth_cert, doc_tc, doc_caste FROM admissions WHERE id = ?");
        $stmt->execute([$admission_id]);
        $existing = $stmt->fetch();
        $application_no = $existing['application_no'];
        
        $doc_photo = $existing['doc_photo'];
        $doc_aadhaar = $existing['doc_aadhaar'];
        $doc_birth_cert = $existing['doc_birth_cert'];
        $doc_tc = $existing['doc_tc'];
        $doc_caste = $existing['doc_caste'];
    }
    
    // File uploads handling
    $upload1 = uploadDoc('doc_photo', $application_no, 'Student Photo');
    if (isset($upload1['error'])) { $error = $upload1['error']; }
    elseif ($upload1['path']) { $doc_photo = $upload1['path']; }
    
    $upload2 = uploadDoc('doc_aadhaar', $application_no, 'Aadhaar');
    if (isset($upload2['error'])) { $error = $upload2['error']; }
    elseif ($upload2['path']) { $doc_aadhaar = $upload2['path']; }
    
    $upload3 = uploadDoc('doc_birth_cert', $application_no, 'Birth Certificate');
    if (isset($upload3['error'])) { $error = $upload3['error']; }
    elseif ($upload3['path']) { $doc_birth_cert = $upload3['path']; }
    
    $upload4 = uploadDoc('doc_tc', $application_no, 'TC');
    if (isset($upload4['error'])) { $error = $upload4['error']; }
    elseif ($upload4['path']) { $doc_tc = $upload4['path']; }
    
    $upload5 = uploadDoc('doc_caste', $application_no, 'Caste Certificate');
    if (isset($upload5['error'])) { $error = $upload5['error']; }
    elseif ($upload5['path']) { $doc_caste = $upload5['path']; }
    
    if (empty($error)) {
        try {
            if ($action_type === 'add') {
                $stmt = $pdo->prepare("INSERT INTO admissions (
                    application_no, name, class, session, admission_date, gender, dob, age, blood_group, aadhar_no, category, religion,
                    father_name, father_education, father_occupation, father_phone, phone,
                    mother_name, mother_education, mother_phone, whatsapp_no, email,
                    village_area, post_office, police_station, district, state, pin_code, address,
                    prev_school_name, prev_class, prev_tc_no,
                    doc_photo, doc_aadhaar, doc_birth_cert, doc_tc, doc_caste, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmt->execute([
                    $application_no, $name, $class, $session, $admission_date, $gender, $dob, $age, $blood_group, $aadhar_no, $category, $religion,
                    $father_name, $father_education, $father_occupation, $father_phone, $phone,
                    $mother_name, $mother_education, $mother_phone, $whatsapp_no, $email,
                    $village_area, $post_office, $police_station, $district, $state, $pin_code, $address,
                    $prev_school_name, $prev_class, $prev_tc_no,
                    $doc_photo, $doc_aadhaar, $doc_birth_cert, $doc_tc, $doc_caste, $status
                ]);
                $_SESSION['flash_success'] = "Admission application successfully registered! Application No: <strong>$application_no</strong>";
                create_notification($pdo, "New admission application received: $name ($class) - Application No: $application_no", 'admission', 'admissions.php', 'admin');
            } else {
                $stmt = $pdo->prepare("UPDATE admissions SET 
                    name = ?, class = ?, session = ?, admission_date = ?, gender = ?, dob = ?, age = ?, blood_group = ?, aadhar_no = ?, category = ?, religion = ?,
                    father_name = ?, father_education = ?, father_occupation = ?, father_phone = ?, phone = ?,
                    mother_name = ?, mother_education = ?, mother_phone = ?, whatsapp_no = ?, email = ?,
                    village_area = ?, post_office = ?, police_station = ?, district = ?, state = ?, pin_code = ?, address = ?,
                    prev_school_name = ?, prev_class = ?, prev_tc_no = ?,
                    doc_photo = ?, doc_aadhaar = ?, doc_birth_cert = ?, doc_tc = ?, doc_caste = ?, status = ?
                    WHERE id = ?");
                
                $stmt->execute([
                    $name, $class, $session, $admission_date, $gender, $dob, $age, $blood_group, $aadhar_no, $category, $religion,
                    $father_name, $father_education, $father_occupation, $father_phone, $phone,
                    $mother_name, $mother_education, $mother_phone, $whatsapp_no, $email,
                    $village_area, $post_office, $police_station, $district, $state, $pin_code, $address,
                    $prev_school_name, $prev_class, $prev_tc_no,
                    $doc_photo, $doc_aadhaar, $doc_birth_cert, $doc_tc, $doc_caste, $status,
                    $admission_id
                ]);
                $_SESSION['flash_success'] = "Admission details updated successfully.";
            }
            redirect("admissions.php");
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// ----------------------------------------------------
// 3. EXCEL (CSV) IMPORT ACTION
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_csv'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($file, "r")) !== FALSE) {
            $header = fgetcsv($handle, 1000, ",");
            foreach($header as $key => $val) {
                $header[$key] = strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $val)));
            }
            
            $success_count = 0;
            $error_count = 0;
            
            try {
                $pdo->beginTransaction();
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $row = array_combine($header, $data);
                    
                    $name = isset($row['student name']) ? sanitize($row['student name']) : (isset($row['name']) ? sanitize($row['name']) : '');
                    $class = isset($row['class']) ? sanitize($row['class']) : 'Play Group';
                    $phone = isset($row['phone number']) ? sanitize($row['phone number']) : (isset($row['phone']) ? sanitize($row['phone']) : '');
                    $father = isset($row['father name']) ? sanitize($row['father name']) : '';
                    $mother = isset($row['mother name']) ? sanitize($row['mother name']) : '';
                    $whatsapp = isset($row['whatsapp number']) ? sanitize($row['whatsapp number']) : '';
                    $email = isset($row['email address']) ? sanitize($row['email address']) : '';
                    $aadhar = isset($row['aadhar number']) ? sanitize($row['aadhar number']) : '';
                    $address = isset($row['home address']) ? sanitize($row['home address']) : '';
                    $gender = isset($row['gender']) ? sanitize($row['gender']) : '';
                    $dob = isset($row['dob']) && !empty($row['dob']) ? date('Y-m-d', strtotime($row['dob'])) : null;
                    $session = isset($row['session']) ? sanitize($row['session']) : date('Y') . '-' . (date('Y') + 1);
                    
                    if (empty($name) || empty($phone)) {
                        $error_count++;
                        continue;
                    }
                    
                    // Generate application number
                    $year = date('Y');
                    $is_unique = false;
                    $application_no = '';
                    while (!$is_unique) {
                        $random_code = sprintf("%05d", mt_rand(1, 99999));
                        $application_no = "ADM-{$year}-{$random_code}";
                        $dup_check = $pdo->prepare("SELECT COUNT(*) FROM admissions WHERE application_no = ?");
                        $dup_check->execute([$application_no]);
                        if ($dup_check->fetchColumn() == 0) {
                            $is_unique = true;
                        }
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO admissions (
                        application_no, name, class, phone, father_name, mother_name, whatsapp_no, email, aadhar_no, address, gender, dob, session, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                    $stmt->execute([$application_no, $name, $class, $phone, $father, $mother, $whatsapp, $email, $aadhar, $address, $gender, $dob, $session]);
                    $success_count++;
                }
                $pdo->commit();
                $_SESSION['flash_success'] = "Successfully imported $success_count applications! Errors/skipped rows: $error_count.";
                redirect("admissions.php");
            } catch (Exception $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $error = "Failed to import CSV: " . $e->getMessage();
            }
            fclose($handle);
        }
    } else {
        $error = "Please choose a valid CSV file.";
    }
}

// ----------------------------------------------------
// 4. APPROVAL WORKFLOW (AUTO-ENROLLMENT)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_approval'])) {
    $admission_id = (int)$_POST['admission_id'];
    $roll_no = sanitize($_POST['roll_no']);
    $assign_session = sanitize($_POST['assign_session']);

    if (empty($admission_id) || empty($roll_no)) {
        $error = "Application ID and Roll Number are required.";
    } else {
        try {
            // Verify if Roll Number is unique
            $check_roll = $pdo->prepare("SELECT COUNT(*) FROM students WHERE roll_no = ?");
            $check_roll->execute([$roll_no]);
            
            if ($check_roll->fetchColumn() > 0) {
                $error = "Roll Number '$roll_no' is already assigned to another student.";
            } else {
                // Fetch admission details
                $app_stmt = $pdo->prepare("SELECT * FROM admissions WHERE id = ?");
                $app_stmt->execute([$admission_id]);
                $app = $app_stmt->fetch();

                if (!$app) {
                    $error = "Application not found.";
                } elseif ($app['status'] === 'approved') {
                    $error = "Application has already been approved.";
                } else {
                    // Start database transaction
                    $pdo->beginTransaction();

                    $student_id_val = 'STD' . $roll_no;

                    // Step 1: Copy record into students table
                    $insert_student = $pdo->prepare("INSERT INTO students (
                        roll_no, student_id, name, class, email, phone, father_name, mother_name, whatsapp_no, aadhar_no, address, status,
                        admission_no, admission_date, session, gender, dob, age, blood_group, category, religion,
                        father_education, father_occupation, father_phone, mother_education, mother_phone,
                        village_area, post_office, police_station, district, state, pin_code,
                        prev_school_name, prev_class, prev_tc_no, doc_photo, doc_aadhaar, doc_birth_cert, doc_tc, doc_caste, photo_path
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    $insert_student->execute([
                        $roll_no,
                        $student_id_val,
                        $app['name'],
                        $app['class'],
                        $app['email'],
                        $app['phone'],
                        $app['father_name'],
                        $app['mother_name'],
                        $app['whatsapp_no'],
                        $app['aadhar_no'],
                        $app['address'],
                        'active',
                        $app['admission_no'] ? $app['admission_no'] : $roll_no,
                        $app['admission_date'] ? $app['admission_date'] : date('Y-m-d'),
                        $assign_session,
                        $app['gender'],
                        $app['dob'],
                        $app['age'],
                        $app['blood_group'],
                        $app['category'],
                        $app['religion'],
                        $app['father_education'],
                        $app['father_occupation'],
                        $app['father_phone'],
                        $app['mother_education'],
                        $app['mother_phone'],
                        $app['village_area'],
                        $app['post_office'],
                        $app['police_station'],
                        $app['district'],
                        $app['state'],
                        $app['pin_code'],
                        $app['prev_school_name'],
                        $app['prev_class'],
                        $app['prev_tc_no'],
                        $app['doc_photo'],
                        $app['doc_aadhaar'],
                        $app['doc_birth_cert'],
                        $app['doc_tc'],
                        $app['doc_caste'],
                        $app['doc_photo']
                    ]);
                    $student_id = $pdo->lastInsertId();

                    // Step 2: Auto-generate student portal account
                    $std_pass = 'STD' . rand(10000, 99999);
                    $insert_std_acc = $pdo->prepare("INSERT INTO student_accounts (student_id, username, password, temp_password, first_login_changed) VALUES (?, ?, ?, ?, 0)");
                    $insert_std_acc->execute([$student_id, $student_id_val, password_hash($std_pass, PASSWORD_DEFAULT), $std_pass]);

                    // Step 3: Auto-generate parent portal account
                    $parent_username = !empty($app['father_phone']) ? $app['father_phone'] : $app['phone'];
                    if (empty($parent_username)) {
                        $parent_username = '555-' . rand(1000, 9999); // Fallback unique phone format
                    }
                    $parent_email = !empty($app['email']) ? $app['email'] : null;
                    $parent_pass = 'PRN' . rand(10000, 99999);
                    
                    // Search if parent account already exists
                    $parent_id = null;
                    if (!empty($parent_username)) {
                        $parent_check = $pdo->prepare("SELECT id FROM parent_accounts WHERE phone = ?");
                        $parent_check->execute([$parent_username]);
                        $parent_id = $parent_check->fetchColumn();
                    }
                    
                    if (!$parent_id) {
                        $insert_parent = $pdo->prepare("INSERT INTO parent_accounts (parent_name, email, phone, password, temp_password, first_login_changed) VALUES (?, ?, ?, ?, ?, 0)");
                        $insert_parent->execute([
                            !empty($app['father_name']) ? $app['father_name'] : 'Parent of ' . $app['name'],
                            $parent_email,
                            $parent_username,
                            password_hash($parent_pass, PASSWORD_DEFAULT),
                            $parent_pass
                        ]);
                        $parent_id = $pdo->lastInsertId();
                    }

                    // Step 4: Map student to parent in linkage table
                    $link_parent_student = $pdo->prepare("INSERT INTO parent_students (parent_id, student_id, relation) VALUES (?, ?, 'Father') ON DUPLICATE KEY UPDATE relation = VALUES(relation)");
                    $link_parent_student->execute([$parent_id, $student_id]);

                    // Step 5: Update admissions status in DB
                    $update_status = $pdo->prepare("UPDATE admissions SET status = 'approved', admission_no = ?, roll_no = ? WHERE id = ?");
                    $update_status->execute([$roll_no, $roll_no, $admission_id]);

                    // Commit Transaction
                    $pdo->commit();

                    $credentials_to_show = [
                        'name' => $app['name'],
                        'roll_no' => $roll_no,
                        'student_id' => $student_id_val,
                        'student_pass' => $std_pass,
                        'parent_user' => $parent_username,
                        'parent_pass' => $parent_pass,
                        'student_acc_id' => $student_id,
                        'parent_acc_id' => $parent_id
                    ];
                    create_notification($pdo, "Admission approved: " . $app['name'] . " (" . $app['class'] . ") - Roll No: $roll_no", 'admission', 'admissions.php', 'admin');
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $error = "Transaction failed: " . $e->getMessage();
        }
    }
}

// ----------------------------------------------------
// 5. DIRECT ACTIONS (REJECT / DELETE / STATUS)
// ----------------------------------------------------
if (isset($_GET['action'])) {
    $action = sanitize($_GET['action']);
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($id > 0) {
        try {
            if ($action === 'reject') {
                $stmt = $pdo->prepare("UPDATE admissions SET status = 'rejected' WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['flash_success'] = "Application status set to Rejected.";
                redirect("admissions.php");
            } elseif ($action === 'waitlist') {
                $stmt = $pdo->prepare("UPDATE admissions SET status = 'waiting list' WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['flash_success'] = "Application status set to Waiting List.";
                redirect("admissions.php");
            } elseif ($action === 'delete') {
                $stmt = $pdo->prepare("DELETE FROM admissions WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['flash_success'] = "Admission record permanently deleted.";
                redirect("admissions.php");
            }
        } catch (PDOException $e) {
            $error = "Action failed: " . $e->getMessage();
        }
    }
}

// ----------------------------------------------------
// 6. STATISTICS COUNTER
// ----------------------------------------------------
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM admissions")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'pending'")->fetchColumn(),
    'approved' => $pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'approved'")->fetchColumn(),
    'rejected' => $pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'rejected'")->fetchColumn(),
    'waiting' => $pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'waiting list'")->fetchColumn(),
];

// ----------------------------------------------------
// 7. SEARCH & FILTERS CONTROLLER
// ----------------------------------------------------
$search_query = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$filter_class = isset($_GET['class']) ? sanitize($_GET['class']) : '';
$filter_status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$filter_session = isset($_GET['session']) ? sanitize($_GET['session']) : '';

$sql = "SELECT * FROM admissions WHERE 1=1";
$params = [];

if (!empty($search_query)) {
    $sql .= " AND (name LIKE ? OR father_name LIKE ? OR phone LIKE ? OR application_no LIKE ? OR admission_no LIKE ?)";
    $search_param = "%$search_query%";
    array_push($params, $search_param, $search_param, $search_param, $search_param, $search_param);
}
if (!empty($filter_class)) {
    $sql .= " AND class = ?";
    array_push($params, $filter_class);
}
if (!empty($filter_status)) {
    $sql .= " AND status = ?";
    array_push($params, $filter_status);
}
if (!empty($filter_session)) {
    $sql .= " AND session = ?";
    array_push($params, $filter_session);
}

$sql .= " ORDER BY created_at DESC";
$list_stmt = $pdo->prepare($sql);
$list_stmt->execute($params);
$applications = $list_stmt->fetchAll();

// Auto-suggest next roll number helper
$current_year = date('Y');
$roll_prefix = $current_year;
$roll_stmt = $pdo->prepare("SELECT roll_no FROM students WHERE roll_no LIKE ? ORDER BY roll_no DESC LIMIT 1");
$roll_stmt->execute([$roll_prefix . '%']);
$last_roll = $roll_stmt->fetchColumn();
$next_roll = $last_roll ? (int)$last_roll + 1 : $roll_prefix . '001';

// Classes List Helper
$classes_list = get_class_names($pdo);
?>

<style>
    /* ERP Admission Page Styling */
    .erp-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }
    .erp-stat-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        border-left: 5px solid #cbd5e1;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: transform 0.2s ease;
    }
    .erp-stat-card:hover {
        transform: translateY(-2px);
    }
    .erp-stat-card.total { border-left-color: #0d2c54; }
    .erp-stat-card.pending { border-left-color: #f59e0b; }
    .erp-stat-card.approved { border-left-color: #10b981; }
    .erp-stat-card.rejected { border-left-color: #ef4444; }
    .erp-stat-card.waiting { border-left-color: #3b82f6; }
    
    .erp-stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    .total .erp-stat-icon { background: rgba(13,44,84,0.1); color: #0d2c54; }
    .pending .erp-stat-icon { background: rgba(245,158,11,0.1); color: #f59e0b; }
    .approved .erp-stat-icon { background: rgba(16,185,129,0.1); color: #10b981; }
    .rejected .erp-stat-icon { background: rgba(239,68,68,0.1); color: #ef4444; }
    .waiting .erp-stat-icon { background: rgba(59,130,246,0.1); color: #3b82f6; }

    .erp-stat-details h4 {
        font-size: 0.85rem;
        color: #64748b;
        margin: 0 0 5px;
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: 0.3px;
    }
    .erp-stat-details span {
        font-size: 1.8rem;
        font-weight: 800;
        color: #1e293b;
        line-height: 1;
    }

    /* Actions Panel & Filters */
    .erp-control-panel {
        background: #ffffff;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        margin-bottom: 25px;
    }
    .erp-action-strip {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 15px;
        margin-bottom: 15px;
    }
    .erp-action-buttons {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .erp-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 8px 16px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
    }
    .erp-btn-primary { background: #0d2c54; color: #ffffff; }
    .erp-btn-primary:hover { background: #1b4d8f; }
    .erp-btn-success { background: #10b981; color: #ffffff; }
    .erp-btn-success:hover { background: #059669; }
    .erp-btn-warning { background: #f59e0b; color: #ffffff; }
    .erp-btn-warning:hover { background: #d97706; }
    .erp-btn-secondary { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .erp-btn-secondary:hover { background: #e2e8f0; }

    /* Filters Row */
    .erp-filters-row {
        display: grid;
        grid-template-columns: 2fr repeat(3, 1fr) auto;
        gap: 12px;
        align-items: center;
    }
    .erp-input, .erp-select {
        width: 100%;
        padding: 8px 12px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        outline: none;
        font-size: 0.9rem;
        transition: border-color 0.2s ease;
    }
    .erp-input:focus, .erp-select:focus {
        border-color: #0d2c54;
    }

    /* Admissions Table */
    .erp-table-card {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        overflow: hidden;
    }
    .erp-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .erp-table th, .erp-table td {
        padding: 14px 18px;
        border-bottom: 1px solid #cbd5e1;
    }
    .erp-table th {
        background: #f8fafc;
        font-weight: 700;
        color: #0f172a;
        font-size: 0.88rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .erp-table tr:last-child td {
        border-bottom: none;
    }
    .erp-table tr:hover {
        background: #f8fafc;
    }

    /* Table Badges */
    .erp-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .erp-badge.pending { background: #fef3c7; color: #d97706; }
    .erp-badge.approved { background: #d1fae5; color: #059669; }
    .erp-badge.rejected { background: #fee2e2; color: #dc2626; }
    .erp-badge.waiting { background: #dbeafe; color: #2563eb; }

    /* Student Cell Layout */
    .erp-student-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .erp-student-thumb {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        background: #e2e8f0;
        border: 2px solid #cbd5e1;
    }

    /* Modals & Forms Tabs */
    .erp-modal-tabs {
        display: flex;
        gap: 5px;
        border-bottom: 2px solid #cbd5e1;
        margin-bottom: 20px;
        overflow-x: auto;
        padding-bottom: 1px;
    }
    .erp-modal-tab-btn {
        background: none;
        border: none;
        padding: 10px 15px;
        font-weight: 600;
        font-size: 0.85rem;
        color: #64748b;
        cursor: pointer;
        border-bottom: 3px solid transparent;
        white-space: nowrap;
    }
    .erp-modal-tab-btn.active {
        color: #0d2c54;
        border-bottom-color: #c99e10;
    }
    
    /* Credentials Presentation Box */
    .credentials-box {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 18px;
        margin-top: 15px;
    }
    .credentials-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px dashed #e2e8f0;
    }
    .credentials-item:last-child {
        border-bottom: none;
    }
    .credentials-item strong {
        color: #0d2c54;
    }

    /* Document Link */
    .doc-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: #0d2c54;
        font-weight: 600;
        text-decoration: none;
        font-size: 0.88rem;
    }
    .doc-link:hover {
        text-decoration: underline;
    }

    @media (max-width: 992px) {
        .erp-filters-row {
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .erp-filters-row button, .erp-filters-row a {
            grid-column: span 2;
        }
    }
</style>

<!-- ERP Header -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;"><i class="fa-solid fa-graduation-cap"></i> Admission Management System</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Complete ERP workspace for registering applications, bulk imports, status evaluation, and automated student enrollment.</p>
    </div>
</div>

<!-- Credentials Generated Overlay Card -->
<?php if ($credentials_to_show): ?>
    <div class="alert alert-success" style="border-left: 6px solid #10b981; background: #ecfdf5; color: #065f46; margin-bottom: 25px; padding: 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <h4 style="margin: 0 0 10px; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;"><i class="fa-solid fa-circle-check" style="color: #10b981;"></i> Student Enrolled Successfully!</h4>
        <p style="margin: 0 0 15px; font-size: 0.92rem;">Admission approved for <strong><?php echo sanitize($credentials_to_show['name']); ?></strong> under Roll No: <strong><?php echo sanitize($credentials_to_show['roll_no']); ?></strong>. Student record copy, parent mapping, and credentials have been auto-generated.</p>
        
        <div class="credentials-box">
            <h5 style="margin: 0 0 10px; color: #1e293b; font-size: 0.9rem; text-transform: uppercase; font-weight: bold; letter-spacing: 0.3px;">Portal Access Credentials</h5>
            <div class="credentials-item">
                <span>Student ID:</span>
                <strong><?php echo sanitize($credentials_to_show['student_id']); ?></strong>
            </div>
            <div class="credentials-item">
                <span>Student Temp Password:</span>
                <strong><code><?php echo sanitize($credentials_to_show['student_pass']); ?></code></strong>
            </div>
            <div class="credentials-item" style="margin-top: 5px; padding-top: 5px; border-top: 1px solid #cbd5e1;">
                <span>Parent Username (Mobile):</span>
                <strong><?php echo sanitize($credentials_to_show['parent_user']); ?></strong>
            </div>
            <div class="credentials-item">
                <span>Parent Temp Password:</span>
                <strong><code><?php echo sanitize($credentials_to_show['parent_pass']); ?></code></strong>
            </div>
        </div>
        
        <div style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="print-credentials.php?type=student&id=<?php echo $credentials_to_show['student_acc_id']; ?>" target="_blank" class="btn btn-sm" style="background: #0d2c54; color: white;"><i class="fa-solid fa-print"></i> Print Student Slip</a>
            <a href="print-credentials.php?type=parent&id=<?php echo $credentials_to_show['parent_acc_id']; ?>" target="_blank" class="btn btn-sm" style="background: #c99e10; color: white;"><i class="fa-solid fa-print"></i> Print Parent Slip</a>
            <a href="admissions.php" class="btn btn-sm btn-secondary">Dismiss</a>
        </div>
    </div>
<?php endif; ?>

<!-- Notifications Alert -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- ERP Stats Counter Row -->
<div class="erp-stats-grid">
    <div class="erp-stat-card total">
        <div class="erp-stat-icon"><i class="fa-solid fa-folder-open"></i></div>
        <div class="erp-stat-details">
            <h4>Total Applications</h4>
            <span><?php echo $stats['total']; ?></span>
        </div>
    </div>
    <div class="erp-stat-card pending">
        <div class="erp-stat-icon"><i class="fa-solid fa-clock"></i></div>
        <div class="erp-stat-details">
            <h4>Pending</h4>
            <span><?php echo $stats['pending']; ?></span>
        </div>
    </div>
    <div class="erp-stat-card approved">
        <div class="erp-stat-icon"><i class="fa-solid fa-circle-check"></i></div>
        <div class="erp-stat-details">
            <h4>Approved</h4>
            <span><?php echo $stats['approved']; ?></span>
        </div>
    </div>
    <div class="erp-stat-card rejected">
        <div class="erp-stat-icon"><i class="fa-solid fa-circle-xmark"></i></div>
        <div class="erp-stat-details">
            <h4>Rejected</h4>
            <span><?php echo $stats['rejected']; ?></span>
        </div>
    </div>
    <div class="erp-stat-card waiting">
        <div class="erp-stat-icon"><i class="fa-solid fa-user-clock"></i></div>
        <div class="erp-stat-details">
            <h4>Waiting List</h4>
            <span><?php echo $stats['waiting']; ?></span>
        </div>
    </div>
</div>

<!-- ERP Control Panel -->
<div class="erp-control-panel">
    <!-- Action buttons strip -->
    <div class="erp-action-strip">
        <h3 style="font-family: var(--font-heading); color: var(--admin-primary); margin: 0; font-size: 1.15rem;"><i class="fa-solid fa-sliders"></i> Operations Control</h3>
        <div class="erp-action-buttons">
            <button class="erp-btn erp-btn-primary" onclick="openFormModal('add')"><i class="fa-solid fa-plus"></i> New Admission</button>
            <button class="erp-btn erp-btn-warning" onclick="openImportModal()"><i class="fa-solid fa-file-import"></i> Import Excel</button>
            <a href="export_admissions.php?status=<?php echo $filter_status; ?>" class="erp-btn erp-btn-success"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
            <a href="print_admissions.php?status=<?php echo $filter_status; ?>" target="_blank" class="erp-btn erp-btn-secondary"><i class="fa-solid fa-print"></i> Print Admission List</a>
        </div>
    </div>

    <!-- Filter Fields Form -->
    <form action="admissions.php" method="GET">
        <div class="erp-filters-row">
            <div>
                <input type="text" name="search" class="erp-input" placeholder="Search by name, adm no, mobile..." value="<?php echo htmlspecialchars($search_query); ?>">
            </div>
            <div>
                <select name="class" class="erp-select">
                    <option value="">-- Filter by Class --</option>
                    <?php foreach ($classes_list as $c): ?>
                        <option value="<?php echo $c; ?>" <?php echo $filter_class === $c ? 'selected' : ''; ?>><?php echo $c; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <select name="status" class="erp-select">
                    <option value="">-- Filter by Status --</option>
                    <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="waiting list" <?php echo $filter_status === 'waiting list' ? 'selected' : ''; ?>>Waiting List</option>
                </select>
            </div>
            <div>
                <select name="session" class="erp-select">
                    <option value="">-- Filter by Session --</option>
                    <option value="2026-2027" <?php echo $filter_session === '2026-2027' ? 'selected' : ''; ?>>2026-2027</option>
                    <option value="2025-2026" <?php echo $filter_session === '2025-2026' ? 'selected' : ''; ?>>2025-2026</option>
                </select>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="erp-btn erp-btn-primary" style="padding: 8px 12px;"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="admissions.php" class="erp-btn erp-btn-secondary" style="padding: 8px 12px;"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </div>
    </form>
</div>

<!-- ERP Data Table Listing -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Adm/App No</th>
                    <th>Student Name</th>
                    <th>Class (Session)</th>
                    <th>Father Name</th>
                    <th>Contact Phone</th>
                    <th>Status</th>
                    <th style="width: 180px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($applications)): ?>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td>
                                <strong style="color: var(--admin-primary); font-size: 0.95rem;">
                                    <?php echo !empty($app['admission_no']) ? sanitize($app['admission_no']) : sanitize($app['application_no']); ?>
                                </strong>
                            </td>
                            <td>
                                <div class="erp-student-cell">
                                    <img src="../<?php echo !empty($app['doc_photo']) ? $app['doc_photo'] : 'assets/images/default-avatar.png'; ?>" class="erp-student-thumb" alt="Photo">
                                    <div>
                                        <strong style="display: block; color: #1e293b;"><?php echo sanitize($app['name']); ?></strong>
                                        <span style="font-size: 0.78rem; color: #64748b; text-transform: capitalize;">
                                            <?php echo sanitize($app['gender']); ?> | DOB: <?php echo $app['dob'] ? $app['dob'] : 'N/A'; ?>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-info" style="font-size: 0.8rem;"><?php echo sanitize($app['class']); ?></span>
                                <span style="font-size: 0.78rem; color: #64748b; display: block; margin-top: 3px;">
                                    Session: <?php echo !empty($app['session']) ? sanitize($app['session']) : '2026-2027'; ?>
                                </span>
                            </td>
                            <td><strong><?php echo sanitize($app['father_name']); ?></strong></td>
                            <td>
                                <?php echo sanitize($app['phone']); ?>
                                <?php if (!empty($app['whatsapp_no'])): ?>
                                    <br><span style="font-size: 0.78rem; color: #25d366;"><i class="fa-brands fa-whatsapp"></i> <?php echo sanitize($app['whatsapp_no']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                $status_class = 'pending';
                                if ($app['status'] === 'approved') $status_class = 'approved';
                                elseif ($app['status'] === 'rejected') $status_class = 'rejected';
                                elseif ($app['status'] === 'waiting list') $status_class = 'waiting';
                                ?>
                                <span class="erp-badge <?php echo $status_class; ?>"><?php echo sanitize($app['status']); ?></span>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; gap: 4px; justify-content: center; flex-wrap: wrap;">
                                    <!-- View Details Button -->
                                    <button class="btn btn-primary btn-sm" style="background-color: var(--admin-info); padding: 5px 8px; font-size: 0.78rem;" onclick="viewProfileDetails(<?php echo htmlspecialchars(json_encode($app)); ?>)" title="View Profile">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    
                                    <!-- Edit Button -->
                                    <button class="btn btn-primary btn-sm" style="background-color: #3b82f6; padding: 5px 8px; font-size: 0.78rem;" onclick="openFormModal('edit', <?php echo htmlspecialchars(json_encode($app)); ?>)" title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <!-- Print Single Application -->
                                    <button class="btn btn-primary btn-sm" style="background-color: #64748b; padding: 5px 8px; font-size: 0.78rem;" onclick="printSingleApplication(<?php echo htmlspecialchars(json_encode($app)); ?>)" title="Print Form">
                                        <i class="fa-solid fa-print"></i>
                                    </button>

                                    <?php if ($app['status'] === 'pending' || $app['status'] === 'waiting list'): ?>
                                        <!-- Approve Action -->
                                        <button class="btn btn-accent btn-sm" style="padding: 5px 8px; font-size: 0.78rem; background-color: var(--admin-success);" onclick="openApprovalModal(<?php echo $app['id']; ?>, '<?php echo addslashes(sanitize($app['name'])); ?>', '<?php echo addslashes(sanitize($app['class'])); ?>', '<?php echo addslashes(sanitize($app['session'])); ?>')" title="Approve">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                        
                                        <!-- Reject Action -->
                                        <a href="admissions.php?action=reject&id=<?php echo $app['id']; ?>" class="btn btn-danger btn-sm" style="padding: 5px 8px; font-size: 0.78rem;" onclick="return confirm('Are you sure you want to REJECT this application?');" title="Reject">
                                            <i class="fa-solid fa-xmark"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- Delete Action -->
                                    <a href="admissions.php?action=delete&id=<?php echo $app['id']; ?>" class="btn btn-danger btn-sm" style="padding: 5px 8px; font-size: 0.78rem; background-color: #b91c1c;" onclick="return confirm('Delete this record permanently?');" title="Delete">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--admin-text-muted); padding: 50px;">
                            <i class="fa-solid fa-folder-open" style="font-size: 2.2rem; margin-bottom: 12px; color: var(--admin-border);"></i><br>
                            No applications match the active filters or search terms.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ================= ==================================== ================= -->
<!-- ================= MODALS SYSTEM                        ================= -->
<!-- ================= ==================================== ================= -->

<!-- 1. EXCEL IMPORT MODAL -->
<div class="modal" id="importModal">
    <div class="modal-content" style="max-width: 480px;">
        <div class="modal-header">
            <h3><i class="fa-solid fa-file-import"></i> Bulk Import Admissions</h3>
            <span class="modal-close" onclick="closeModal('importModal')">&times;</span>
        </div>
        <div class="modal-body" style="padding: 20px;">
            <form action="" method="POST" enctype="multipart/form-data">
                <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 0.85rem;">
                    <p style="margin: 0 0 5px; font-weight: bold; color: #0d2c54;"><i class="fa-solid fa-circle-info"></i> CSV Guidelines:</p>
                    <p style="margin: 0; line-height: 1.4; color: #475569;">CSV columns must include: <code>Student Name</code> (or <code>Name</code>) and <code>Phone Number</code> (or <code>Phone</code>). Optional columns: <code>Class</code>, <code>Father Name</code>, <code>Mother Name</code>, <code>WhatsApp Number</code>, <code>Email Address</code>, <code>Aadhar Number</code>, <code>Home Address</code>, <code>Gender</code>, <code>DOB</code>, <code>Session</code>.</p>
                </div>
                
                <div class="form-group">
                    <label for="csv_file">Upload CSV Excel File</label>
                    <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv" required>
                </div>
                
                <div class="form-actions" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('importModal')">Cancel</button>
                    <button type="submit" name="import_csv" class="btn btn-primary"><i class="fa-solid fa-cloud-arrow-up"></i> Start Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. APPROVE ADMISSION MODAL -->
<div class="modal" id="approveEnrollModal">
    <div class="modal-content" style="max-width: 480px;">
        <div class="modal-header">
            <h3><i class="fa-solid fa-circle-check"></i> Approve Application & Enroll</h3>
            <span class="modal-close" onclick="closeModal('approveEnrollModal')">&times;</span>
        </div>
        <div class="modal-body" style="padding: 20px;">
            <form action="" method="POST">
                <input type="hidden" name="admission_id" id="approve-id">
                
                <div style="background-color: #ecfdf5; border-left: 4px solid #10b981; padding: 12px; border-radius: 4px; margin-bottom: 20px; color: #065f46; font-size: 0.88rem;">
                    Enrolling <strong id="approve-name-text">Student</strong> in <strong id="approve-class-text">Class</strong>. This will auto-create:
                    <ul style="margin: 5px 0 0 15px; padding: 0;">
                        <li>Student record in students ledger</li>
                        <li>Student portal credentials (Roll No / Pass)</li>
                        <li>Parent portal credentials (Mobile / Pass)</li>
                        <li>Linked parent-student relationships</li>
                    </ul>
                </div>
                
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="approve-session">Academic Session</label>
                    <input type="text" name="assign_session" id="approve-session" class="form-control" value="" readonly required>
                </div>

                <div class="form-group">
                    <label for="approve-roll-no">Enrolled Student Roll Number</label>
                    <input type="text" id="approve-roll-no" name="roll_no" class="form-control" placeholder="e.g. 2026001" required value="<?php echo $next_roll; ?>">
                    <small style="color: #64748b; display: block; margin-top: 4px;">Recommended roll number has been pre-computed.</small>
                </div>

                <div class="form-actions" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('approveEnrollModal')">Cancel</button>
                    <button type="submit" name="confirm_approval" class="btn btn-accent"><i class="fa-solid fa-user-plus"></i> Enroll Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. ADD/EDIT APPLICATION MODAL -->
<div class="modal" id="formModal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3 id="form-modal-title">New Admission Form</h3>
            <span class="modal-close" onclick="closeModal('formModal')">&times;</span>
        </div>
        <div class="modal-body" style="padding: 24px;">
            <form action="" method="POST" enctype="multipart/form-data" id="admissionForm">
                <input type="hidden" name="action_type" id="form-action-type" value="add">
                <input type="hidden" name="admission_id" id="form-admission-id" value="">
                
                <!-- Multi-Tab Navigation -->
                <div class="erp-modal-tabs">
                    <button type="button" class="erp-modal-tab-btn active" onclick="switchFormTab(event, 'tab-admission')"><i class="fa-solid fa-graduation-cap"></i> Admission</button>
                    <button type="button" class="erp-modal-tab-btn" onclick="switchFormTab(event, 'tab-student')"><i class="fa-solid fa-user"></i> Student Info</button>
                    <button type="button" class="erp-modal-tab-btn" onclick="switchFormTab(event, 'tab-parent')"><i class="fa-solid fa-user-group"></i> Parents Info</button>
                    <button type="button" class="erp-modal-tab-btn" onclick="switchFormTab(event, 'tab-address')"><i class="fa-solid fa-map-location-dot"></i> Address</button>
                    <button type="button" class="erp-modal-tab-btn" onclick="switchFormTab(event, 'tab-prev-school')"><i class="fa-solid fa-school"></i> Previous School</button>
                    <button type="button" class="erp-modal-tab-btn" onclick="switchFormTab(event, 'tab-documents')"><i class="fa-solid fa-file-arrow-up"></i> Documents</button>
                </div>
                
                <!-- Tab 1: Admission Details -->
                <div class="form-tab-content" id="tab-admission">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Admission No (Auto Generated)</label>
                            <input type="text" id="form-admission-no" class="form-control" placeholder="Generated on save" readonly>
                        </div>
                        <div class="form-group">
                            <label>Admission Date *</label>
                            <input type="date" name="admission_date" id="form-admission-date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Applying For Class *</label>
                            <select name="class" id="form-class" class="form-control" required>
                                <?php foreach ($classes_list as $c): ?>
                                    <option value="<?php echo $c; ?>"><?php echo $c; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Academic Session *</label>
                            <select name="session" id="form-session" class="form-control" required>
                                <option value="2026-2027" selected>2026-2027</option>
                                <option value="2025-2026">2025-2026</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Student Details -->
                <div class="form-tab-content" id="tab-student" style="display: none;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Student Full Name *</label>
                            <input type="text" name="name" id="form-name" class="form-control" required placeholder="John Doe">
                        </div>
                        <div class="form-group">
                            <label>Gender *</label>
                            <select name="gender" id="form-gender" class="form-control" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date of Birth *</label>
                            <input type="date" name="dob" id="form-dob" class="form-control" required onchange="calculateAge(this.value)">
                        </div>
                        <div class="form-group">
                            <label>Age (Auto-calculated)</label>
                            <input type="number" name="age" id="form-age" class="form-control" readonly placeholder="Enter DOB first">
                        </div>
                        <div class="form-group">
                            <label>Blood Group</label>
                            <select name="blood_group" id="form-blood-group" class="form-control">
                                <option value="">Select Group</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Aadhaar Number (12 digits)</label>
                            <input type="text" name="aadhar_no" id="form-aadhar-no" class="form-control" placeholder="1234 5678 9012" pattern="\d{12}" title="Must be exactly 12 digits">
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category" id="form-category" class="form-control">
                                <option value="General">General</option>
                                <option value="OBC">OBC</option>
                                <option value="SC">SC</option>
                                <option value="ST">ST</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Religion</label>
                            <input type="text" name="religion" id="form-religion" class="form-control" placeholder="e.g. Hindu, Muslim, Christian">
                        </div>
                    </div>
                </div>

                <!-- Tab 3: Parent Info -->
                <div class="form-tab-content" id="tab-parent" style="display: none;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group" style="grid-column: span 2;">
                            <h4 style="border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; color: #0d2c54; margin: 0 0 10px;">Father Details</h4>
                        </div>
                        <div class="form-group">
                            <label>Father's Name *</label>
                            <input type="text" name="father_name" id="form-father-name" class="form-control" required placeholder="Father Name">
                        </div>
                        <div class="form-group">
                            <label>Father's Education</label>
                            <input type="text" name="father_education" id="form-father-education" class="form-control" placeholder="e.g. Graduate, Masters">
                        </div>
                        <div class="form-group">
                            <label>Father's Occupation</label>
                            <input type="text" name="father_occupation" id="form-father-occupation" class="form-control" placeholder="e.g. Business, Engineer">
                        </div>
                        <div class="form-group">
                            <label>Father's Mobile Number *</label>
                            <input type="text" name="father_phone" id="form-father-phone" class="form-control" required placeholder="9999999999">
                        </div>

                        <div class="form-group" style="grid-column: span 2; margin-top: 10px;">
                            <h4 style="border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; color: #0d2c54; margin: 0 0 10px;">Mother Details</h4>
                        </div>
                        <div class="form-group">
                            <label>Mother's Name *</label>
                            <input type="text" name="mother_name" id="form-mother-name" class="form-control" required placeholder="Mother Name">
                        </div>
                        <div class="form-group">
                            <label>Mother's Education</label>
                            <input type="text" name="mother_education" id="form-mother-education" class="form-control" placeholder="e.g. Graduate, HSC">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <h4 style="border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; color: #0d2c54; margin: 0 0 10px;">General Contacts</h4>
                        </div>
                        <div class="form-group">
                            <label>WhatsApp Number</label>
                            <input type="text" name="whatsapp_no" id="form-whatsapp-no" class="form-control" placeholder="WhatsApp contact">
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" id="form-email" class="form-control" placeholder="email@example.com">
                        </div>
                    </div>
                </div>

                <!-- Tab 4: Address Details -->
                <div class="form-tab-content" id="tab-address" style="display: none;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Village / Area *</label>
                            <input type="text" name="village_area" id="form-village-area" class="form-control" required placeholder="Village, Landmark">
                        </div>
                        <div class="form-group">
                            <label>Post Office *</label>
                            <input type="text" name="post_office" id="form-post-office" class="form-control" required placeholder="Post Office">
                        </div>
                        <div class="form-group">
                            <label>Police Station *</label>
                            <input type="text" name="police_station" id="form-police-station" class="form-control" required placeholder="Police Station">
                        </div>
                        <div class="form-group">
                            <label>District *</label>
                            <input type="text" name="district" id="form-district" class="form-control" required placeholder="e.g. Ranchi">
                        </div>
                        <div class="form-group">
                            <label>State *</label>
                            <input type="text" name="state" id="form-state" class="form-control" required placeholder="e.g. Jharkhand" value="Jharkhand">
                        </div>
                        <div class="form-group">
                            <label>PIN Code *</label>
                            <input type="text" name="pin_code" id="form-pin-code" class="form-control" required placeholder="834001">
                        </div>
                    </div>
                </div>

                <!-- Tab 5: Previous School Details -->
                <div class="form-tab-content" id="tab-prev-school" style="display: none;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Previous School Name</label>
                            <input type="text" name="prev_school_name" id="form-prev-school-name" class="form-control" placeholder="Enter previous school, if any">
                        </div>
                        <div class="form-group">
                            <label>Previous Class / Grade</label>
                            <input type="text" name="prev_class" id="form-prev-class" class="form-control" placeholder="e.g. LKG, Grade 4">
                        </div>
                        <div class="form-group">
                            <label>Transfer Certificate (TC) Number</label>
                            <input type="text" name="prev_tc_no" id="form-prev-tc-no" class="form-control" placeholder="e.g. TC-12345">
                        </div>
                    </div>
                </div>

                <!-- Tab 6: Documents Upload -->
                <div class="form-tab-content" id="tab-documents" style="display: none;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Student Photo</label>
                            <input type="file" name="doc_photo" class="form-control" accept="image/*">
                            <small id="prev-doc-photo" style="display: block; margin-top: 4px; color: #64748b;"></small>
                        </div>
                        <div class="form-group">
                            <label>Aadhaar Document</label>
                            <input type="file" name="doc_aadhaar" class="form-control" accept="image/*,.pdf">
                            <small id="prev-doc-aadhaar" style="display: block; margin-top: 4px; color: #64748b;"></small>
                        </div>
                        <div class="form-group">
                            <label>Birth Certificate</label>
                            <input type="file" name="doc_birth_cert" class="form-control" accept="image/*,.pdf">
                            <small id="prev-doc-birth-cert" style="display: block; margin-top: 4px; color: #64748b;"></small>
                        </div>
                        <div class="form-group">
                            <label>Transfer Certificate (TC)</label>
                            <input type="file" name="doc_tc" class="form-control" accept="image/*,.pdf">
                            <small id="prev-doc-tc" style="display: block; margin-top: 4px; color: #64748b;"></small>
                        </div>
                        <div class="form-group">
                            <label>Caste Certificate</label>
                            <input type="file" name="doc_caste" class="form-control" accept="image/*,.pdf">
                            <small id="prev-doc-caste" style="display: block; margin-top: 4px; color: #64748b;"></small>
                        </div>
                        <div class="form-group">
                            <label>Admission Status</label>
                            <select name="status" id="form-status" class="form-control" style="border: 2px solid #cbd5e1; font-weight: bold;">
                                <option value="pending" selected>Pending</option>
                                <option value="approved">Approved (Requires Enrollment)</option>
                                <option value="rejected">Rejected</option>
                                <option value="waiting list">Waiting List</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-actions" style="margin-top: 25px; border-top: 1px solid #cbd5e1; padding-top: 15px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('formModal')">Cancel</button>
                    <button type="submit" name="save_admission" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Application</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 4. VIEW PROFILE DETAILS (ADMISSION PROFILE PAGE) -->
<div class="modal" id="viewProfileModal">
    <div class="modal-content" style="max-width: 760px;">
        <div class="modal-header">
            <h3><i class="fa-solid fa-id-card"></i> Admission Application Profile</h3>
            <span class="modal-close" onclick="closeModal('viewProfileModal')">&times;</span>
        </div>
        <div class="modal-body" style="padding: 24px;">
            <!-- Profile Top Identity Banner -->
            <div style="display: flex; gap: 20px; align-items: center; background: #f8fafc; border: 1px solid #cbd5e1; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <img id="prof-photo-img" src="../assets/images/default-avatar.png" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 2px solid #cbd5e1; background: white;" alt="Student Photo">
                <div style="flex: 1;">
                    <h3 id="prof-title-name" style="margin: 0 0 5px; color: #0d2c54; font-family: var(--font-heading); font-size: 1.4rem;">John Doe</h3>
                    <span id="prof-class-badge" class="badge badge-info">Class 1</span>
                    <span style="font-size: 0.88rem; color: #64748b; margin-left: 10px;">Session: <strong id="prof-session-text">2026-2027</strong></span>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 0.78rem; text-transform: uppercase; color: #64748b; display: block; margin-bottom: 3px;">Application Status</span>
                    <span id="prof-status-badge" class="erp-badge pending">Pending</span>
                </div>
            </div>

            <!-- Profile Tabs -->
            <div class="erp-modal-tabs">
                <button type="button" class="erp-modal-tab-btn active" onclick="switchProfileTab(event, 'prof-student')">Student Details</button>
                <button type="button" class="erp-modal-tab-btn" onclick="switchProfileTab(event, 'prof-parents')">Parent Details</button>
                <button type="button" class="erp-modal-tab-btn" onclick="switchProfileTab(event, 'prof-address')">Address & History</button>
                <button type="button" class="erp-modal-tab-btn" onclick="switchProfileTab(event, 'prof-documents')">Uploaded Documents</button>
            </div>

            <!-- Profile Content: Student Details -->
            <div class="profile-tab-content" id="prof-student">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div><strong>Application / Admission Number:</strong> <span id="prof-app-no" style="font-weight: bold; color: #0d2c54;">ADM-XXXX</span></div>
                    <div><strong>Admission Date:</strong> <span id="prof-adm-date">N/A</span></div>
                    <div><strong>Gender:</strong> <span id="prof-gender">N/A</span></div>
                    <div><strong>Date of Birth:</strong> <span id="prof-dob">N/A</span></div>
                    <div><strong>Age:</strong> <span id="prof-age">N/A</span></div>
                    <div><strong>Blood Group:</strong> <span id="prof-blood">N/A</span></div>
                    <div><strong>Aadhaar Number:</strong> <span id="prof-aadhar">N/A</span></div>
                    <div><strong>Category / Caste:</strong> <span id="prof-category">General</span></div>
                    <div><strong>Religion:</strong> <span id="prof-religion">N/A</span></div>
                </div>
            </div>

            <!-- Profile Content: Parent Details -->
            <div class="profile-tab-content" id="prof-parents" style="display: none;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div><strong>Father's Name:</strong> <span id="prof-father-name">N/A</span></div>
                    <div><strong>Father's Education:</strong> <span id="prof-father-edu">N/A</span></div>
                    <div><strong>Father's Occupation:</strong> <span id="prof-father-occ">N/A</span></div>
                    <div><strong>Father's Mobile:</strong> <span id="prof-father-phone">N/A</span></div>
                    
                    <div style="grid-column: span 2; border-top: 1px solid #cbd5e1; margin-top: 5px; padding-top: 5px;"></div>
                    
                    <div><strong>Mother's Name:</strong> <span id="prof-mother-name">N/A</span></div>
                    <div><strong>Mother's Education:</strong> <span id="prof-mother-edu">N/A</span></div>
                    <div><strong>WhatsApp Number:</strong> <span id="prof-whatsapp">N/A</span></div>
                    <div><strong>Email Address:</strong> <span id="prof-email">N/A</span></div>
                </div>
            </div>

            <!-- Profile Content: Address & School -->
            <div class="profile-tab-content" id="prof-address" style="display: none;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="grid-column: span 2;">
                        <strong>Home Address:</strong>
                        <p id="prof-address-text" style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px; border-radius: 6px; margin: 5px 0 0 0; line-height: 1.4; font-size: 0.88rem;">123 Street</p>
                    </div>
                    
                    <div style="grid-column: span 2; border-top: 1px solid #cbd5e1; margin-top: 5px; padding-top: 5px;"></div>

                    <div><strong>Previous School:</strong> <span id="prof-prev-school">N/A</span></div>
                    <div><strong>Previous Class:</strong> <span id="prof-prev-class">N/A</span></div>
                    <div><strong>Transfer Certificate (TC) No:</strong> <span id="prof-prev-tc">N/A</span></div>
                </div>
            </div>

            <!-- Profile Content: Documents Links -->
            <div class="profile-tab-content" id="prof-documents" style="display: none;">
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div class="credentials-item">
                        <span>Student Photo:</span>
                        <span id="prof-doc-photo-link">Not Uploaded</span>
                    </div>
                    <div class="credentials-item">
                        <span>Aadhaar Document:</span>
                        <span id="prof-doc-aadhaar-link">Not Uploaded</span>
                    </div>
                    <div class="credentials-item">
                        <span>Birth Certificate:</span>
                        <span id="prof-doc-birth-link">Not Uploaded</span>
                    </div>
                    <div class="credentials-item">
                        <span>Transfer Certificate (TC):</span>
                        <span id="prof-doc-tc-link">Not Uploaded</span>
                    </div>
                    <div class="credentials-item">
                        <span>Caste Certificate:</span>
                        <span id="prof-doc-caste-link">Not Uploaded</span>
                    </div>
                </div>
            </div>

            <div class="form-actions" style="margin-top: 25px; border-top: 1px solid #cbd5e1; padding-top: 15px; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('viewProfileModal')">Close Profile</button>
                <button type="button" class="btn btn-primary" id="prof-print-btn"><i class="fa-solid fa-print"></i> Print Details</button>
            </div>
        </div>
    </div>
</div>

<!-- ==================================================== ================= -->
<!-- ================= PRINTING LAYOUT                    ================= -->
<!-- ==================================================== ================= -->
<!-- Print Section (A4 layout formatting) -->
<div id="printSingleFormArea" style="display: none;">
    <div class="print-container" style="font-family: Arial, sans-serif; color: #000; padding: 30px; font-size: 12px; line-height: 1.5;">
        <!-- Header -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 25px; border-bottom: 3px double #000; padding-bottom: 15px;">
            <tr>
                <td style="width: 80px; vertical-align: middle;">
                    <img src="../assets/images/logo.png" style="width: 75px; height: 75px; object-fit: contain;" alt="Logo">
                </td>
                <td style="text-align: center; vertical-align: middle;">
                    <h1 style="margin: 0 0 5px; font-size: 26px; font-weight: bold; text-transform: uppercase; color: #000; letter-spacing: 0.5px;">
                        <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'CREATIVE NURSERY'; ?>
                    </h1>
                    <p style="margin: 0; font-size: 11px; font-weight: bold; color: #555; text-transform: uppercase;">
                        <?php echo isset($sys_settings['about_summary']) ? sanitize($sys_settings['about_summary']) : 'Run & managed by DISHA trust of education'; ?>
                    </p>
                    <p style="margin: 3px 0 0; font-size: 11px; color: #000;">
                        <?php echo isset($sys_settings['school_address']) ? sanitize($sys_settings['school_address']) : 'Main Road Banta, Silli, Ranchi'; ?>
                    </p>
                </td>
                <td style="width: 85px; text-align: right; vertical-align: top;">
                    <div style="width: 80px; height: 95px; border: 1px solid #000; padding: 2px; text-align: center; font-size: 9px; line-height: 1.1;">
                        <img id="print-p-photo" src="../assets/images/default-avatar.png" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                        <span id="print-p-photo-placeholder" style="display: block; margin-top: 30px;">PASTE PHOTO<br>HERE</span>
                    </div>
                </td>
            </tr>
        </table>

        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="margin: 0; display: inline-block; border: 1.5px solid #000; padding: 6px 20px; font-size: 15px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">
                Student Admission Application Form
            </h2>
        </div>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
            <tr>
                <td style="width: 25%; padding: 6px; font-weight: bold;">Application/Adm No:</td>
                <td style="width: 25%; padding: 6px; border-bottom: 1px solid #000;"><strong id="print-p-app-no">ADM-XXXX</strong></td>
                <td style="width: 25%; padding: 6px; font-weight: bold; text-align: right;">Admission Date:</td>
                <td style="width: 25%; padding: 6px; border-bottom: 1px solid #000;" id="print-p-adm-date">YYYY-MM-DD</td>
            </tr>
            <tr>
                <td style="padding: 6px; font-weight: bold;">Admission for Class:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-class">Class 1</td>
                <td style="padding: 6px; font-weight: bold; text-align: right;">Academic Session:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-session">2026-2027</td>
            </tr>
        </table>

        <!-- Student Details Section -->
        <h3 style="background: #e2e8f0; font-size: 13px; font-weight: bold; padding: 5px 8px; margin: 0 0 12px; text-transform: uppercase; border: 1px solid #000;">
            1. Student General Details
        </h3>
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
            <tr>
                <td style="width: 20%; padding: 6px; font-weight: bold;">Student Name:</td>
                <td style="width: 80%; padding: 6px; border-bottom: 1px solid #000;" colspan="3" id="print-p-name">John Doe</td>
            </tr>
            <tr>
                <td style="width: 20%; padding: 6px; font-weight: bold;">Gender:</td>
                <td style="width: 30%; padding: 6px; border-bottom: 1px solid #000;" id="print-p-gender">Male</td>
                <td style="width: 20%; padding: 6px; font-weight: bold; text-align: right;">Date of Birth:</td>
                <td style="width: 30%; padding: 6px; border-bottom: 1px solid #000;" id="print-p-dob">YYYY-MM-DD</td>
            </tr>
            <tr>
                <td style="padding: 6px; font-weight: bold;">Age:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-age">N/A</td>
                <td style="padding: 6px; font-weight: bold; text-align: right;">Blood Group:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-blood">N/A</td>
            </tr>
            <tr>
                <td style="padding: 6px; font-weight: bold;">Aadhaar Number:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-aadhar">N/A</td>
                <td style="padding: 6px; font-weight: bold; text-align: right;">Category / Caste:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-category">General</td>
            </tr>
            <tr>
                <td style="padding: 6px; font-weight: bold;">Religion:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-religion">Hindu</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" colspan="2">&nbsp;</td>
            </tr>
        </table>

        <!-- Parent Details Section -->
        <h3 style="background: #e2e8f0; font-size: 13px; font-weight: bold; padding: 5px 8px; margin: 0 0 12px; text-transform: uppercase; border: 1px solid #000;">
            2. Parents & Contact Details
        </h3>
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
            <tr>
                <td style="width: 20%; padding: 6px; font-weight: bold;">Father's Name:</td>
                <td style="width: 80%; padding: 6px; border-bottom: 1px solid #000;" colspan="3" id="print-p-father">Father Name</td>
            </tr>
            <tr>
                <td style="width: 20%; padding: 6px; font-weight: bold;">Education:</td>
                <td style="width: 30%; padding: 6px; border-bottom: 1px solid #000;" id="print-p-father-edu">Graduate</td>
                <td style="width: 20%; padding: 6px; font-weight: bold; text-align: right;">Occupation:</td>
                <td style="width: 30%; padding: 6px; border-bottom: 1px solid #000;" id="print-p-father-occ">Business</td>
            </tr>
            <tr>
                <td style="padding: 6px; font-weight: bold;">Mother's Name:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" colspan="3" id="print-p-mother">Mother Name</td>
            </tr>
            <tr>
                <td style="width: 20%; padding: 6px; font-weight: bold;">Education:</td>
                <td style="width: 30%; padding: 6px; border-bottom: 1px solid #000;" id="print-p-mother-edu">Graduate</td>
                <td style="width: 20%; padding: 6px; border-bottom: 1px solid #000;" colspan="2">&nbsp;</td>
            </tr>
            <tr>
                <td style="padding: 6px; font-weight: bold;">Mobile Number:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-phone">9999999999</td>
                <td style="padding: 6px; font-weight: bold; text-align: right;">WhatsApp Number:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-whatsapp">N/A</td>
            </tr>
            <tr>
                <td style="padding: 6px; font-weight: bold;">Email Address:</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" id="print-p-email">parent@example.com</td>
                <td style="padding: 6px; border-bottom: 1px solid #000;" colspan="2">&nbsp;</td>
            </tr>
        </table>

        <!-- Residential Address Section -->
        <h3 style="background: #e2e8f0; font-size: 13px; font-weight: bold; padding: 5px 8px; margin: 0 0 12px; text-transform: uppercase; border: 1px solid #000;">
            3. Residential Address
        </h3>
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
            <tr>
                <td style="width: 20%; padding: 6px; font-weight: bold;">Address:</td>
                <td style="width: 80%; padding: 6px; border-bottom: 1px solid #000;" colspan="3" id="print-p-address">123 Street</td>
            </tr>
        </table>

        <!-- Previous School Details Section -->
        <h3 style="background: #e2e8f0; font-size: 13px; font-weight: bold; padding: 5px 8px; margin: 0 0 12px; text-transform: uppercase; border: 1px solid #000;">
            4. Previous School Details
        </h3>
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
            <tr>
                <td style="width: 20%; padding: 6px; font-weight: bold;">School Name:</td>
                <td style="width: 80%; padding: 6px; border-bottom: 1px solid #000;" colspan="3" id="print-p-prev-school">School Name</td>
            </tr>
            <tr>
                <td style="width: 20%; padding: 6px; font-weight: bold;">Previous Class:</td>
                <td style="width: 30%; padding: 6px; border-bottom: 1px solid #000;" id="print-p-prev-class">N/A</td>
                <td style="width: 20%; padding: 6px; font-weight: bold; text-align: right;">TC Number:</td>
                <td style="width: 30%; padding: 6px; border-bottom: 1px solid #000;" id="print-p-prev-tc">N/A</td>
            </tr>
        </table>

        <!-- Declaration Section -->
        <div style="margin-top: 45px; display: flex; justify-content: space-between;">
            <div style="width: 45%; border-top: 1px solid #000; text-align: center; padding-top: 8px; font-weight: bold;">
                Parent/Guardian Signature
            </div>
            <div style="width: 45%; border-top: 1px solid #000; text-align: center; padding-top: 8px; font-weight: bold;">
                Principal/Admissions Officer
            </div>
        </div>
    </div>
</div>

<!-- ==================================================== ================= -->
<!-- ================= JAVASCRIPT HANDLERS                ================= -->
<!-- ==================================================== ================= -->
<script>
// Tab Switching inside New/Edit form
function switchFormTab(evt, tabId) {
    const contents = document.getElementsByClassName("form-tab-content");
    for (let i = 0; i < contents.length; i++) {
        contents[i].style.display = "none";
    }
    
    const tabBtns = document.getElementsByClassName("erp-modal-tab-btn");
    for (let i = 0; i < tabBtns.length; i++) {
        tabBtns[i].classList.remove("active");
    }
    
    document.getElementById(tabId).style.display = "block";
    evt.currentTarget.classList.add("active");
}

// Tab Switching inside Profile Viewer
function switchProfileTab(evt, tabId) {
    const contents = document.getElementsByClassName("profile-tab-content");
    for (let i = 0; i < contents.length; i++) {
        contents[i].style.display = "none";
    }
    
    const tabBtns = evt.currentTarget.parentNode.getElementsByClassName("erp-modal-tab-btn");
    for (let i = 0; i < tabBtns.length; i++) {
        tabBtns[i].classList.remove("active");
    }
    
    document.getElementById(tabId).style.display = "block";
    evt.currentTarget.classList.add("active");
}

// Calculate Age from Date of birth
function calculateAge(dobString) {
    if (!dobString) return;
    const dob = new Date(dobString);
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const monthDiff = today.getMonth() - dob.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
        age--;
    }
    document.getElementById('form-age').value = age >= 0 ? age : 0;
}

// Open Excel Import Modal
function openImportModal() {
    openModal('importModal');
}

// Open Approve Confirmation Dialog
function openApprovalModal(id, name, applicantClass, session) {
    document.getElementById('approve-id').value = id;
    document.getElementById('approve-name-text').innerText = name;
    document.getElementById('approve-class-text').innerText = applicantClass;
    document.getElementById('approve-session').value = session || '2026-2027';
    openModal('approveEnrollModal');
}

// Open Form Modal (Add / Edit Context)
function openFormModal(context, data = null) {
    const title = document.getElementById('form-modal-title');
    const actType = document.getElementById('form-action-type');
    const admId = document.getElementById('form-admission-id');
    const form = document.getElementById('admissionForm');
    
    // Reset form fields
    form.reset();
    document.getElementById('form-age').value = '';
    
    // Reset file preview labels
    const docFields = ['photo', 'aadhaar', 'birth-cert', 'tc', 'caste'];
    docFields.forEach(f => {
        document.getElementById('prev-doc-' + f).innerText = '';
    });
    
    // Select first tab
    const firstTabBtn = document.querySelector(".erp-modal-tabs button");
    if (firstTabBtn) {
        firstTabBtn.click();
    }

    if (context === 'add') {
        title.innerText = "New Student Admission Application";
        actType.value = "add";
        admId.value = "";
        document.getElementById('form-admission-no').value = "Auto Generated on Save";
        document.getElementById('form-admission-date').value = "<?php echo date('Y-m-d'); ?>";
    } else if (context === 'edit' && data) {
        title.innerText = "Edit Admission Details: " + data.application_no;
        actType.value = "edit";
        admId.value = data.id;
        
        // Populate inputs
        document.getElementById('form-admission-no').value = data.admission_no || data.application_no;
        document.getElementById('form-admission-date').value = data.admission_date || data.created_at.substring(0, 10);
        document.getElementById('form-class').value = data.class;
        document.getElementById('form-session').value = data.session || '2026-2027';
        
        document.getElementById('form-name').value = data.name;
        document.getElementById('form-gender').value = data.gender || 'Male';
        document.getElementById('form-dob').value = data.dob || '';
        calculateAge(data.dob);
        document.getElementById('form-blood-group').value = data.blood_group || '';
        document.getElementById('form-aadhar-no').value = data.aadhar_no || '';
        document.getElementById('form-category').value = data.category || 'General';
        document.getElementById('form-religion').value = data.religion || '';
        
        document.getElementById('form-father-name').value = data.father_name || '';
        document.getElementById('form-father-education').value = data.father_education || '';
        document.getElementById('form-father-occupation').value = data.father_occupation || '';
        document.getElementById('form-father-phone').value = data.father_phone || data.phone || '';
        
        document.getElementById('form-mother-name').value = data.mother_name || '';
        document.getElementById('form-mother-education').value = data.mother_education || '';
        document.getElementById('form-whatsapp-no').value = data.whatsapp_no || '';
        document.getElementById('form-email').value = data.email || '';
        
        document.getElementById('form-village-area').value = data.village_area || '';
        document.getElementById('form-post-office').value = data.post_office || '';
        document.getElementById('form-police-station').value = data.police_station || '';
        document.getElementById('form-district').value = data.district || '';
        document.getElementById('form-state').value = data.state || 'Jharkhand';
        document.getElementById('form-pin-code').value = data.pin_code || '';
        
        document.getElementById('form-prev-school-name').value = data.prev_school_name || '';
        document.getElementById('form-prev-class').value = data.prev_class || '';
        document.getElementById('form-prev-tc-no').value = data.prev_tc_no || '';
        
        document.getElementById('form-status').value = data.status || 'pending';
        
        // Populate preview file names
        if (data.doc_photo) document.getElementById('prev-doc-photo').innerHTML = '<i class="fa-solid fa-image"></i> Existing: <a href="../' + data.doc_photo + '" target="_blank">' + data.doc_photo.split('/').pop() + '</a>';
        if (data.doc_aadhaar) document.getElementById('prev-doc-aadhaar').innerHTML = '<i class="fa-solid fa-file-pdf"></i> Existing: <a href="../' + data.doc_aadhaar + '" target="_blank">' + data.doc_aadhaar.split('/').pop() + '</a>';
        if (data.doc_birth_cert) document.getElementById('prev-doc-birth-cert').innerHTML = '<i class="fa-solid fa-file-pdf"></i> Existing: <a href="../' + data.doc_birth_cert + '" target="_blank">' + data.doc_birth_cert.split('/').pop() + '</a>';
        if (data.doc_tc) document.getElementById('prev-doc-tc').innerHTML = '<i class="fa-solid fa-file-pdf"></i> Existing: <a href="../' + data.doc_tc + '" target="_blank">' + data.doc_tc.split('/').pop() + '</a>';
        if (data.doc_caste) document.getElementById('prev-doc-caste').innerHTML = '<i class="fa-solid fa-file-pdf"></i> Existing: <a href="../' + data.doc_caste + '" target="_blank">' + data.doc_caste.split('/').pop() + '</a>';
    }
    
    openModal('formModal');
}

// Open Details View (Admission Profile Page)
function viewProfileDetails(app) {
    document.getElementById('prof-title-name').innerText = app.name;
    document.getElementById('prof-class-badge').innerText = app.class;
    document.getElementById('prof-session-text').innerText = app.session || '2026-2027';
    document.getElementById('prof-photo-img').src = app.doc_photo ? '../' + app.doc_photo : '../assets/images/default-avatar.png';
    
    const badge = document.getElementById('prof-status-badge');
    badge.innerText = app.status.toUpperCase();
    badge.className = 'erp-badge';
    if (app.status === 'pending') badge.classList.add('pending');
    else if (app.status === 'approved') badge.classList.add('approved');
    else if (app.status === 'rejected') badge.classList.add('rejected');
    else if (app.status === 'waiting list') badge.classList.add('waiting');

    document.getElementById('prof-app-no').innerText = app.admission_no || app.application_no;
    document.getElementById('prof-adm-date').innerText = app.admission_date || app.created_at.substring(0, 10);
    document.getElementById('prof-gender').innerText = app.gender || 'N/A';
    document.getElementById('prof-dob').innerText = app.dob || 'N/A';
    document.getElementById('prof-age').innerText = app.age || 'N/A';
    document.getElementById('prof-blood').innerText = app.blood_group || 'N/A';
    document.getElementById('prof-aadhar').innerText = app.aadhar_no ? app.aadhar_no.replace(/(\d{4})(\d{4})(\d{4})/, '$1-$2-$3') : 'N/A';
    document.getElementById('prof-category').innerText = app.category || 'General';
    document.getElementById('prof-religion').innerText = app.religion || 'N/A';

    document.getElementById('prof-father-name').innerText = app.father_name || 'N/A';
    document.getElementById('prof-father-edu').innerText = app.father_education || 'N/A';
    document.getElementById('prof-father-occ').innerText = app.father_occupation || 'N/A';
    document.getElementById('prof-father-phone').innerText = app.father_phone || app.phone || 'N/A';
    document.getElementById('prof-mother-name').innerText = app.mother_name || 'N/A';
    document.getElementById('prof-mother-edu').innerText = app.mother_education || 'N/A';
    document.getElementById('prof-whatsapp').innerText = app.whatsapp_no || 'N/A';
    document.getElementById('prof-email').innerText = app.email || 'N/A';

    document.getElementById('prof-address-text').innerText = app.address || 'N/A';
    document.getElementById('prof-prev-school').innerText = app.prev_school_name || 'N/A';
    document.getElementById('prof-prev-class').innerText = app.prev_class || 'N/A';
    document.getElementById('prof-prev-tc').innerText = app.prev_tc_no || 'N/A';

    const files = [
        { id: 'prof-doc-photo-link', path: app.doc_photo, label: 'Student Photo' },
        { id: 'prof-doc-aadhaar-link', path: app.doc_aadhaar, label: 'Aadhaar' },
        { id: 'prof-doc-birth-link', path: app.doc_birth_cert, label: 'Birth Certificate' },
        { id: 'prof-doc-tc-link', path: app.doc_tc, label: 'TC Document' },
        { id: 'prof-doc-caste-link', path: app.doc_caste, label: 'Caste Certificate' }
    ];

    files.forEach(f => {
        const span = document.getElementById(f.id);
        if (f.path) {
            span.innerHTML = '<a href="../' + f.path + '" target="_blank" class="doc-link"><i class="fa-solid fa-file-arrow-down"></i> Download / View File</a>';
        } else {
            span.innerHTML = '<span style="color: #94a3b8; font-style: italic;">Not Uploaded</span>';
        }
    });

    document.getElementById('prof-print-btn').onclick = function() {
        printSingleApplication(app);
    };

    const firstTab = document.querySelector("#viewProfileModal .erp-modal-tabs button");
    if (firstTab) firstTab.click();

    openModal('viewProfileModal');
}

// Print single application helper
function printSingleApplication(app) {
    document.getElementById('print-p-app-no').innerText = app.admission_no || app.application_no;
    document.getElementById('print-p-adm-date').innerText = app.admission_date || app.created_at.substring(0, 10);
    document.getElementById('print-p-class').innerText = app.class;
    document.getElementById('print-p-session').innerText = app.session || '2026-2027';
    document.getElementById('print-p-name').innerText = app.name;
    document.getElementById('print-p-gender').innerText = app.gender || 'N/A';
    document.getElementById('print-p-dob').innerText = app.dob || 'N/A';
    document.getElementById('print-p-age').innerText = app.age || 'N/A';
    document.getElementById('print-p-blood').innerText = app.blood_group || 'N/A';
    document.getElementById('print-p-aadhar').innerText = app.aadhar_no ? app.aadhar_no.replace(/(\d{4})(\d{4})(\d{4})/, '$1-$2-$3') : 'N/A';
    document.getElementById('print-p-category').innerText = app.category || 'General';
    document.getElementById('print-p-religion').innerText = app.religion || 'N/A';
    document.getElementById('print-p-father').innerText = app.father_name || 'N/A';
    document.getElementById('print-p-father-edu').innerText = app.father_education || 'N/A';
    document.getElementById('print-p-father-occ').innerText = app.father_occupation || 'N/A';
    document.getElementById('print-p-mother').innerText = app.mother_name || 'N/A';
    document.getElementById('print-p-mother-edu').innerText = app.mother_education || 'N/A';
    document.getElementById('print-p-phone').innerText = app.father_phone || app.phone || 'N/A';
    document.getElementById('print-p-whatsapp').innerText = app.whatsapp_no || 'N/A';
    document.getElementById('print-p-email').innerText = app.email || 'N/A';
    document.getElementById('print-p-address').innerText = app.address || 'N/A';
    document.getElementById('print-p-prev-school').innerText = app.prev_school_name || 'N/A';
    document.getElementById('print-p-prev-class').innerText = app.prev_class || 'N/A';
    document.getElementById('print-p-prev-tc').innerText = app.prev_tc_no || 'N/A';

    const photoImg = document.getElementById('print-p-photo');
    const placeholder = document.getElementById('print-p-photo-placeholder');
    if (app.doc_photo) {
        photoImg.src = '../' + app.doc_photo;
        photoImg.style.display = 'block';
        placeholder.style.display = 'none';
    } else {
        photoImg.style.display = 'none';
        placeholder.style.display = 'block';
    }

    const printContents = document.getElementById('printSingleFormArea').innerHTML;
    const originalContents = document.body.innerHTML;
    
    document.body.innerHTML = printContents;
    window.print();
    
    document.body.innerHTML = originalContents;
    window.location.reload();
}
</script>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
