<?php
// Include header
require_once 'includes/header.php';

// Initialize variables
$success_msg = '';
$error_msg = '';
$lookup_result = null;
$lookup_searched = false;
$lookup_error = '';

// Helper function for document uploads on public page
function uploadPublicDoc($file_key, $application_no, $field_name) {
    if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES[$file_key]['tmp_name'];
        $orig_name = $_FILES[$file_key]['name'];
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        if (!in_array($ext, $allowed_exts)) {
            return ['error' => "Invalid file format for $field_name. Allowed: JPG, JPEG, PNG, PDF, DOC, DOCX."];
        }
        
        if ($_FILES[$file_key]['size'] > 2 * 1024 * 1024) {
            return ['error' => "$field_name file size must be less than 2MB."];
        }
        
        $upload_dir = 'uploads/admissions/';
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

// Handle admission form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_admission'])) {
    // 1. Core / Admission Details
    $class = sanitize($_POST['class']);
    $session = sanitize($_POST['session']);
    $admission_date = sanitize($_POST['admission_date']);

    // 2. Student Details
    $name = sanitize($_POST['name']);
    $gender = sanitize($_POST['gender']);
    $dob = sanitize($_POST['dob']);
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $blood_group = sanitize($_POST['blood_group']);
    $aadhar_no = sanitize($_POST['aadhar_no']);
    $category = sanitize($_POST['category']);
    $religion = sanitize($_POST['religion']);

    // 3. Parents Details
    $father_name = sanitize($_POST['father_name']);
    $father_education = sanitize($_POST['father_education']);
    $father_occupation = sanitize($_POST['father_occupation']);
    $father_phone = sanitize($_POST['father_phone']);
    $phone = $father_phone; // Set primary phone to father's phone

    $mother_name = sanitize($_POST['mother_name']);
    $mother_education = sanitize($_POST['mother_education']);
    $mother_phone = sanitize($_POST['mother_phone']);
    $whatsapp_no = sanitize($_POST['whatsapp_no']);
    $email = sanitize($_POST['email']);

    // 4. Address Details
    $village_area = sanitize($_POST['village_area']);
    $post_office = sanitize($_POST['post_office']);
    $police_station = sanitize($_POST['police_station']);
    $district = sanitize($_POST['district']);
    $state = sanitize($_POST['state']);
    $pin_code = sanitize($_POST['pin_code']);
    
    // Construct full address
    $address = trim("$village_area, PO $post_office, PS $police_station, $district, $state - $pin_code");

    // 5. Previous School Details
    $prev_school_name = sanitize($_POST['prev_school_name']);
    $prev_class = sanitize($_POST['prev_class']);
    $prev_tc_no = sanitize($_POST['prev_tc_no']);

    // Validation
    if (empty($name) || empty($class) || empty($session) || empty($admission_date) || empty($gender) || empty($dob) ||
        empty($father_name) || empty($father_phone) || empty($mother_name) ||
        empty($village_area) || empty($post_office) || empty($police_station) || empty($district) || empty($state) || empty($pin_code)) {
        $error_msg = "Please fill in all required fields marked with *.";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email address.";
    } elseif (!empty($aadhar_no) && !preg_match("/^[0-9]{12}$/", str_replace(['-', ' '], '', $aadhar_no))) {
        $error_msg = "Aadhar Number must be exactly 12 digits.";
    } else {
        $clean_aadhar = !empty($aadhar_no) ? str_replace(['-', ' '], '', $aadhar_no) : null;

        try {
            // Check if Aadhar is already registered/applied
            if (!empty($clean_aadhar)) {
                $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM admissions WHERE aadhar_no = ? AND status != 'rejected'");
                $check_stmt->execute([$clean_aadhar]);
                $already_applied = $check_stmt->fetchColumn() > 0;

                $check_student_stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE aadhar_no = ?");
                $check_student_stmt->execute([$clean_aadhar]);
                $already_student = $check_student_stmt->fetchColumn() > 0;

                if ($already_applied || $already_student) {
                    $error_msg = "An application or student record with this Aadhar Number already exists.";
                }
            }

            // Check if required files are uploaded
            if (empty($error_msg)) {
                $required_docs = [
                    'doc_photo' => 'Student Photo',
                    'doc_aadhaar' => 'Aadhaar Card',
                    'doc_birth_cert' => 'Birth Certificate'
                ];
                
                foreach ($required_docs as $key => $name) {
                    if (!isset($_FILES[$key]) || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE) {
                        $error_msg = "Please upload the $name.";
                        break;
                    } elseif ($_FILES[$key]['error'] === UPLOAD_ERR_INI_SIZE || $_FILES[$key]['error'] === UPLOAD_ERR_FORM_SIZE) {
                        $error_msg = "The $name file size exceeds the server's allowed limit.";
                        break;
                    } elseif ($_FILES[$key]['error'] !== UPLOAD_ERR_OK) {
                        $error_msg = "An error occurred while uploading the $name. Please try again.";
                        break;
                    }
                }
            }

            if (empty($error_msg)) {
                // Generate a unique Application Number: ADM-YYYY-XXXXX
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

                // File uploads handling
                $doc_photo = null;
                $doc_aadhaar = null;
                $doc_birth_cert = null;
                $doc_tc = null;
                $doc_caste = null;

                $upload1 = uploadPublicDoc('doc_photo', $application_no, 'Student Photo');
                if (isset($upload1['error'])) { $error_msg = $upload1['error']; }
                else { $doc_photo = $upload1['path']; }

                if (empty($error_msg)) {
                    $upload2 = uploadPublicDoc('doc_aadhaar', $application_no, 'Aadhaar Card');
                    if (isset($upload2['error'])) { $error_msg = $upload2['error']; }
                    else { $doc_aadhaar = $upload2['path']; }
                }

                if (empty($error_msg)) {
                    $upload3 = uploadPublicDoc('doc_birth_cert', $application_no, 'Birth Certificate');
                    if (isset($upload3['error'])) { $error_msg = $upload3['error']; }
                    else { $doc_birth_cert = $upload3['path']; }
                }

                if (empty($error_msg) && isset($_FILES['doc_tc']) && $_FILES['doc_tc']['error'] === UPLOAD_ERR_OK) {
                    $upload4 = uploadPublicDoc('doc_tc', $application_no, 'Transfer Certificate');
                    if (isset($upload4['error'])) { $error_msg = $upload4['error']; }
                    else { $doc_tc = $upload4['path']; }
                }

                if (empty($error_msg) && isset($_FILES['doc_caste']) && $_FILES['doc_caste']['error'] === UPLOAD_ERR_OK) {
                    $upload5 = uploadPublicDoc('doc_caste', $application_no, 'Caste Certificate');
                    if (isset($upload5['error'])) { $error_msg = $upload5['error']; }
                    else { $doc_caste = $upload5['path']; }
                }

                if (empty($error_msg)) {
                    // Insert application
                    $insert_stmt = $pdo->prepare("INSERT INTO admissions (
                        application_no, name, class, session, admission_date, gender, dob, age, blood_group, aadhar_no, category, religion,
                        father_name, father_education, father_occupation, father_phone, phone,
                        mother_name, mother_education, mother_phone, whatsapp_no, email,
                        village_area, post_office, police_station, district, state, pin_code, address,
                        prev_school_name, prev_class, prev_tc_no,
                        doc_photo, doc_aadhaar, doc_birth_cert, doc_tc, doc_caste, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");

                    $insert_stmt->execute([
                        $application_no, $name, $class, $session, $admission_date, $gender, $dob, $age, $blood_group, $clean_aadhar, $category, $religion,
                        $father_name, $father_education, $father_occupation, $father_phone, $phone,
                        $mother_name, $mother_education, $mother_phone, $whatsapp_no, $email,
                        $village_area, $post_office, $police_station, $district, $state, $pin_code, $address,
                        $prev_school_name, $prev_class, $prev_tc_no,
                        $doc_photo, $doc_aadhaar, $doc_birth_cert, $doc_tc, $doc_caste
                    ]);

                    $schoolName = isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery';
                    $success_msg = "<h3>Application Submitted Successfully!</h3>
                                   <p>Thank you for choosing " . $schoolName . ". Your application has been logged into our system.</p>
                                   <div class='app-number-box'>
                                       <span>Your Application Number</span>
                                       <strong>{$application_no}</strong>
                                   </div>
                                   <p style='margin-top: 15px; font-size: 0.95rem;'>Please save this application number to track your admission status below.</p>";
                    create_notification($pdo, "New online admission application from $name ($class) - App No: $application_no", 'admission', 'admissions.php', 'admin');
                }
            }
        } catch (PDOException $e) {
            $error_msg = "An error occurred while submitting your application: " . $e->getMessage();
        }
    }
}

// Handle status lookup request
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['lookup_app_no'])) {
    $app_no = sanitize($_GET['lookup_app_no']);
    $lookup_searched = true;

    if (empty($app_no)) {
        $lookup_error = "Please enter an Application Number.";
    } else {
        try {
            $lookup_stmt = $pdo->prepare("SELECT * FROM admissions WHERE application_no = ?");
            $lookup_stmt->execute([$app_no]);
            $lookup_result = $lookup_stmt->fetch();

            if (!$lookup_result) {
                $lookup_error = "No application found with Application Number: <strong>" . htmlspecialchars($app_no) . "</strong>. Please double-check and try again.";
            } else if ($lookup_result['status'] === 'approved') {
                $aadhar = $lookup_result['aadhar_no'];
                $email = $lookup_result['email'];
                $roll_no = '';

                if (!empty($aadhar)) {
                    $student_stmt = $pdo->prepare("SELECT roll_no FROM students WHERE aadhar_no = ? LIMIT 1");
                    $student_stmt->execute([$aadhar]);
                    $roll_no = $student_stmt->fetchColumn();
                }
                
                if (empty($roll_no) && !empty($email)) {
                    $student_stmt = $pdo->prepare("SELECT roll_no FROM students WHERE email = ? LIMIT 1");
                    $student_stmt->execute([$email]);
                    $roll_no = $student_stmt->fetchColumn();
                }

                $lookup_result['assigned_roll_no'] = $roll_no ? $roll_no : 'Assigned (Check with Admin)';
            }
        } catch (PDOException $e) {
            $lookup_error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!-- Custom styles for the Admission Page -->
<style>
    .admission-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 40px;
        margin-top: 40px;
        margin-bottom: 60px;
    }
    
    .form-card, .lookup-card {
        background-color: var(--bg-white);
        padding: 40px;
        border-radius: var(--border-radius-lg);
        box-shadow: var(--shadow-md);
        border: 2px solid var(--border-color);
    }

    .lookup-card {
        padding: 30px;
        align-self: start;
        border: 3px dashed var(--sky-blue);
        background-color: #f7fcff;
    }

    .form-card h2, .lookup-card h3 {
        margin-bottom: 10px;
        font-family: var(--font-heading);
        color: var(--primary-color);
    }

    .form-card p, .lookup-card p {
        color: var(--text-muted);
        margin-bottom: 30px;
        font-size: 0.95rem;
        line-height: 1.5;
    }

    /* Steps Progress Bar Indicator */
    .steps-progress {
        display: flex;
        justify-content: space-between;
        position: relative;
        margin-bottom: 45px;
        padding: 0 10px;
    }

    .progress-track {
        position: absolute;
        top: 25px;
        left: 0;
        right: 0;
        height: 6px;
        background-color: var(--border-color);
        z-index: 1;
        transform: translateY(-50%);
        border-radius: 10px;
    }

    .progress-bar-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, var(--pink-color) 0%, var(--sky-blue) 50%, var(--green-color) 100%);
        transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 10px;
    }

    .step-indicator {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 60px;
        cursor: pointer;
    }

    .step-circle {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background-color: var(--bg-white);
        border: 3px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        color: var(--text-muted);
        transition: var(--transition);
        box-shadow: var(--shadow-sm);
    }

    .step-label {
        font-size: 0.75rem;
        font-weight: 700;
        margin-top: 8px;
        color: var(--text-muted);
        text-align: center;
        white-space: nowrap;
        transition: var(--transition);
    }

    .step-indicator.active .step-circle {
        border-color: var(--pink-color);
        color: var(--pink-color);
        background-color: #fff0f5;
        transform: scale(1.15);
        box-shadow: 0 0 15px rgba(255, 95, 162, 0.35);
    }

    .step-indicator.active .step-label {
        color: var(--pink-color);
    }

    .step-indicator.completed .step-circle {
        background-color: var(--green-color);
        border-color: var(--green-color);
        color: var(--text-light);
        box-shadow: 0 4px 10px rgba(107, 203, 119, 0.3);
    }

    .step-indicator.completed .step-label {
        color: var(--green-color);
    }

    /* Form step content */
    .form-step {
        display: none;
    }

    .form-step.active {
        display: block;
        animation: fadeIn 0.4s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .required-star {
        color: #ef4444;
        font-weight: bold;
        margin-left: 3px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-grid-3 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--primary-color);
    }

    .form-control {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid var(--border-color);
        border-radius: 12px;
        font-family: var(--font-body);
        font-size: 0.95rem;
        color: var(--text-dark);
        background-color: var(--bg-light);
        transition: var(--transition);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--pink-color);
        background-color: var(--bg-white);
        box-shadow: 0 0 0 3px rgba(255, 95, 162, 0.15);
    }

    .form-control:disabled, .form-control[readonly] {
        background-color: #e2e8f0;
        color: #64748b;
        cursor: not-allowed;
        border-color: #cbd5e1;
    }

    /* File upload visual boxes */
    .file-upload-wrapper {
        position: relative;
        border: 2.5px dashed var(--border-color);
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        background-color: var(--bg-light);
        transition: var(--transition);
        cursor: pointer;
    }

    .file-upload-wrapper:hover {
        border-color: var(--pink-color);
        background-color: rgba(255, 95, 162, 0.04);
    }

    .file-upload-wrapper.has-file {
        border-color: var(--green-color);
        background-color: rgba(107, 203, 119, 0.05);
        border-style: solid;
    }

    .file-upload-wrapper input[type="file"] {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 5;
    }

    .file-upload-info {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .file-upload-info i {
        font-size: 2.2rem;
        color: var(--text-muted);
        transition: var(--transition);
    }

    .file-upload-wrapper.has-file .file-upload-info i {
        color: var(--green-color);
    }

    .file-upload-name {
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--text-dark);
    }

    .file-upload-hint {
        font-size: 0.75rem;
        color: var(--text-muted);
        font-weight: 500;
    }

    /* Navigation buttons */
    .form-navigation {
        display: flex;
        justify-content: space-between;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 2px dashed var(--border-color);
    }

    /* Error and Success alerts */
    .app-number-box {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
        color: var(--text-light);
        padding: 24px;
        border-radius: var(--border-radius-md);
        text-align: center;
        margin: 20px 0;
        box-shadow: var(--shadow-lg);
        border: 3px solid var(--pink-color);
    }

    .app-number-box span {
        display: block;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        opacity: 0.9;
        margin-bottom: 6px;
        font-weight: 700;
    }

    .app-number-box strong {
        font-family: var(--font-heading);
        font-size: 2rem;
        letter-spacing: 2px;
        color: var(--yellow-color);
    }

    .status-display {
        margin-top: 25px;
        padding: 20px;
        border-radius: var(--border-radius-md);
        border: 2px solid;
    }

    .status-pending {
        background-color: #fffbeb;
        border-color: #f59e0b;
        color: #92400e;
    }

    .status-approved {
        background-color: #ecfdf5;
        border-color: #10b981;
        color: #065f46;
    }

    .status-rejected {
        background-color: #fef2f2;
        border-color: #ef4444;
        color: #991b1b;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 14px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        border-radius: 20px;
        margin-bottom: 12px;
        letter-spacing: 0.5px;
    }

    .status-badge-pending { background-color: #f59e0b; color: white; }
    .status-badge-approved { background-color: #10b981; color: white; }
    .status-badge-rejected { background-color: #ef4444; color: white; }

    .alert {
        padding: 15px 20px;
        border-radius: 12px;
        margin-bottom: 25px;
        font-size: 0.95rem;
        font-weight: 600;
        border: 2px solid;
    }

    .alert-success {
        background-color: #ecfdf5;
        color: #065f46;
        border-color: #a7f3d0;
    }

    .alert-danger {
        background-color: #fef2f2;
        color: #991b1b;
        border-color: #fca5a5;
    }

    .field-error-msg {
        color: #ef4444;
        font-size: 0.75rem;
        margin-top: 6px;
        font-weight: 700;
        display: none;
    }

    .form-control.is-invalid {
        border-color: #ef4444;
        background-color: #fff5f5;
    }
    
    .file-upload-wrapper.is-invalid {
        border-color: #ef4444;
        background-color: #fff5f5;
    }

    @media (max-width: 992px) {
        .admission-grid {
            grid-template-columns: 1fr;
        }
        .form-row, .form-grid-3 {
            grid-template-columns: 1fr;
            gap: 0;
        }
        .steps-progress {
            overflow-x: auto;
            padding-bottom: 10px;
        }
        .step-indicator {
            min-width: 60px;
        }
    }
</style>

<!-- Page Hero Section -->
<section class="page-hero" style="margin-bottom: 0; border-bottom: none;">
    <div class="container">
        <div class="page-hero-title">
            <h1>Online Admissions</h1>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Admissions</li>
            </ul>
        </div>
    </div>
</section>

<!-- Wave Separator below Hero -->
<div class="section-wave wave-white-to-light" style="background-color: #0d2c54; height: 50px; margin-top: -2px;"></div>

<!-- Content Grid -->
<section class="container" style="padding-top: 0;">
    <div class="admission-grid">
        
        <!-- Left Side: Registration Form -->
        <div class="form-card">
            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success" style="padding: 30px; border-radius: var(--border-radius-md);">
                    <?php echo $success_msg; ?>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="admission.php" class="btn btn-primary">Submit Another Application</a>
                </div>
            <?php else: ?>
                <h2>Apply for Admission</h2>
                <p>Please fill out this online application form carefully. All applications are reviewed by the admissions board and you will be notified upon approval.</p>
                
                <?php if (!empty($error_msg)): ?>
                    <div class="alert alert-danger">
                        <i class="fa-solid fa-triangle-exclamation"></i> <?php echo $error_msg; ?>
                    </div>
                <?php endif; ?>

                <!-- Progress Tracker -->
                <div class="steps-progress">
                    <div class="progress-track">
                        <div class="progress-bar-fill" id="progressFill"></div>
                    </div>
                    <div class="step-indicator active" data-step="1">
                        <div class="step-circle"><i class="fa-solid fa-circle-info"></i></div>
                        <div class="step-label">Admission</div>
                    </div>
                    <div class="step-indicator" data-step="2">
                        <div class="step-circle"><i class="fa-solid fa-user"></i></div>
                        <div class="step-label">Student</div>
                    </div>
                    <div class="step-indicator" data-step="3">
                        <div class="step-circle"><i class="fa-solid fa-users"></i></div>
                        <div class="step-label">Parents</div>
                    </div>
                    <div class="step-indicator" data-step="4">
                        <div class="step-circle"><i class="fa-solid fa-house"></i></div>
                        <div class="step-label">Address</div>
                    </div>
                    <div class="step-indicator" data-step="5">
                        <div class="step-circle"><i class="fa-solid fa-graduation-cap"></i></div>
                        <div class="step-label">Previous</div>
                    </div>
                    <div class="step-indicator" data-step="6">
                        <div class="step-circle"><i class="fa-solid fa-file-arrow-up"></i></div>
                        <div class="step-label">Uploads</div>
                    </div>
                </div>

                <form id="admissionForm" action="admission.php" method="POST" enctype="multipart/form-data">
                    
                    <!-- STEP 1: ADMISSION DETAILS -->
                    <div class="form-step active" id="step-1">
                        <h4 style="margin-bottom: 20px; border-bottom: 2px solid var(--border-color); padding-bottom: 5px; color: var(--primary-color);">1. Admission Details</h4>
                        
                        <div class="form-grid-3">
                            <div class="form-group">
                                <label for="class">Class/Grade Applying For<span class="required-star">*</span></label>
                                <select id="class" name="class" class="form-control" required>
                                    <option value="" disabled selected>Select Class</option>
                                    <?php
                                    $classes = get_class_names($pdo);
                                    foreach ($classes as $cl) {
                                        $selected = (isset($_POST['class']) && $_POST['class'] === $cl) ? 'selected' : '';
                                        echo "<option value='" . sanitize($cl) . "' {$selected}>" . sanitize($cl) . "</option>";
                                    }
                                    ?>
                                </select>
                                <div class="field-error-msg">Class is required.</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="session">Academic Session<span class="required-star">*</span></label>
                                <select id="session" name="session" class="form-control" required>
                                    <?php
                                    $current_year = (int)date('Y');
                                    $sessions = [
                                        ($current_year) . '-' . ($current_year + 1),
                                        ($current_year + 1) . '-' . ($current_year + 2)
                                    ];
                                    foreach ($sessions as $ses) {
                                        $selected = (isset($_POST['session']) && $_POST['session'] === $ses) ? 'selected' : '';
                                        echo "<option value='{$ses}' {$selected}>{$ses}</option>";
                                    }
                                    ?>
                                </select>
                                <div class="field-error-msg">Session is required.</div>
                            </div>

                            <div class="form-group">
                                <label for="admission_date">Admission Date<span class="required-star">*</span></label>
                                <input type="date" id="admission_date" name="admission_date" class="form-control" required value="<?php echo isset($_POST['admission_date']) ? htmlspecialchars($_POST['admission_date']) : date('Y-m-d'); ?>">
                                <div class="field-error-msg">Admission date is required.</div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: STUDENT DETAILS -->
                    <div class="form-step" id="step-2">
                        <h4 style="margin-bottom: 20px; border-bottom: 2px solid var(--border-color); padding-bottom: 5px; color: var(--primary-color);">2. Student Information</h4>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Student's Full Name<span class="required-star">*</span></label>
                                <input type="text" id="name" name="name" class="form-control" placeholder="Enter Full Name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                <div class="field-error-msg">Student name is required.</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="gender">Gender<span class="required-star">*</span></label>
                                <select id="gender" name="gender" class="form-control" required>
                                    <option value="" disabled selected>Select Gender</option>
                                    <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                                <div class="field-error-msg">Gender is required.</div>
                            </div>
                        </div>

                        <div class="form-grid-3">
                            <div class="form-group">
                                <label for="dob">Date of Birth<span class="required-star">*</span></label>
                                <input type="date" id="dob" name="dob" class="form-control" required value="<?php echo isset($_POST['dob']) ? htmlspecialchars($_POST['dob']) : ''; ?>">
                                <div class="field-error-msg">Date of birth is required.</div>
                            </div>

                            <div class="form-group">
                                <label for="age">Age (Years)</label>
                                <input type="number" id="age" name="age" class="form-control" readonly placeholder="Auto calculated" value="<?php echo isset($_POST['age']) ? htmlspecialchars($_POST['age']) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="blood_group">Blood Group</label>
                                <select id="blood_group" name="blood_group" class="form-control">
                                    <option value="">Select Blood Group</option>
                                    <?php
                                    $b_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                                    foreach ($b_groups as $bg) {
                                        $selected = (isset($_POST['blood_group']) && $_POST['blood_group'] === $bg) ? 'selected' : '';
                                        echo "<option value='{$bg}' {$selected}>{$bg}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-grid-3">
                            <div class="form-group">
                                <label for="category">Category<span class="required-star">*</span></label>
                                <select id="category" name="category" class="form-control" required>
                                    <option value="" disabled selected>Select Category</option>
                                    <option value="General" <?php echo (isset($_POST['category']) && $_POST['category'] === 'General') ? 'selected' : ''; ?>>General</option>
                                    <option value="OBC" <?php echo (isset($_POST['category']) && $_POST['category'] === 'OBC') ? 'selected' : ''; ?>>OBC</option>
                                    <option value="SC" <?php echo (isset($_POST['category']) && $_POST['category'] === 'SC') ? 'selected' : ''; ?>>SC</option>
                                    <option value="ST" <?php echo (isset($_POST['category']) && $_POST['category'] === 'ST') ? 'selected' : ''; ?>>ST</option>
                                </select>
                                <div class="field-error-msg">Category is required.</div>
                            </div>

                            <div class="form-group">
                                <label for="religion">Religion<span class="required-star">*</span></label>
                                <select id="religion" name="religion" class="form-control" required>
                                    <option value="" disabled selected>Select Religion</option>
                                    <option value="Hinduism" <?php echo (isset($_POST['religion']) && $_POST['religion'] === 'Hinduism') ? 'selected' : ''; ?>>Hinduism</option>
                                    <option value="Islam" <?php echo (isset($_POST['religion']) && $_POST['religion'] === 'Islam') ? 'selected' : ''; ?>>Islam</option>
                                    <option value="Christianity" <?php echo (isset($_POST['religion']) && $_POST['religion'] === 'Christianity') ? 'selected' : ''; ?>>Christianity</option>
                                    <option value="Sikhism" <?php echo (isset($_POST['religion']) && $_POST['religion'] === 'Sikhism') ? 'selected' : ''; ?>>Sikhism</option>
                                    <option value="Buddhism" <?php echo (isset($_POST['religion']) && $_POST['religion'] === 'Buddhism') ? 'selected' : ''; ?>>Buddhism</option>
                                    <option value="Jainism" <?php echo (isset($_POST['religion']) && $_POST['religion'] === 'Jainism') ? 'selected' : ''; ?>>Jainism</option>
                                    <option value="Others" <?php echo (isset($_POST['religion']) && $_POST['religion'] === 'Others') ? 'selected' : ''; ?>>Others</option>
                                </select>
                                <div class="field-error-msg">Religion is required.</div>
                            </div>

                            <div class="form-group">
                                <label for="student-aadhar">Aadhar Number (12 digits)</label>
                                <input type="text" id="student-aadhar" name="aadhar_no" class="form-control" placeholder="0000 0000 0000" maxlength="14" value="<?php echo isset($_POST['aadhar_no']) ? htmlspecialchars($_POST['aadhar_no']) : ''; ?>">
                                <div class="field-error-msg">Aadhaar number must be exactly 12 digits.</div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 3: PARENT DETAILS -->
                    <div class="form-step" id="step-3">
                        <h4 style="margin-bottom: 20px; border-bottom: 2px solid var(--border-color); padding-bottom: 5px; color: var(--primary-color);">3. Parents Information</h4>
                        
                        <div class="form-row" style="margin-bottom: 0;">
                            <div style="background-color: var(--bg-light); padding: 15px; border-radius: var(--border-radius-sm); border-left: 4px solid var(--primary-color); margin-bottom: 20px;">
                                <h5 style="margin-bottom: 12px; color: var(--primary-color); font-size: 0.95rem;"><i class="fa-solid fa-user-tie"></i> Father's Particulars</h5>
                                
                                <div class="form-group">
                                    <label for="father_name">Father's Name<span class="required-star">*</span></label>
                                    <input type="text" id="father_name" name="father_name" class="form-control" placeholder="Father's Full Name" required value="<?php echo isset($_POST['father_name']) ? htmlspecialchars($_POST['father_name']) : ''; ?>">
                                    <div class="field-error-msg">Father's name is required.</div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="father_education">Father's Education</label>
                                        <input type="text" id="father_education" name="father_education" class="form-control" placeholder="e.g. Graduate" value="<?php echo isset($_POST['father_education']) ? htmlspecialchars($_POST['father_education']) : ''; ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="father_occupation">Occupation</label>
                                        <input type="text" id="father_occupation" name="father_occupation" class="form-control" placeholder="e.g. Business" value="<?php echo isset($_POST['father_occupation']) ? htmlspecialchars($_POST['father_occupation']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="father_phone">Father's Phone Number<span class="required-star">*</span></label>
                                    <input type="tel" id="father_phone" name="father_phone" class="form-control" placeholder="10-digit Mobile Number" required maxlength="10" value="<?php echo isset($_POST['father_phone']) ? htmlspecialchars($_POST['father_phone']) : ''; ?>">
                                    <div class="field-error-msg">Must be a valid 10-digit number.</div>
                                </div>
                            </div>

                            <div style="background-color: var(--bg-light); padding: 15px; border-radius: var(--border-radius-sm); border-left: 4px solid var(--secondary-color); margin-bottom: 20px;">
                                <h5 style="margin-bottom: 12px; color: var(--primary-color); font-size: 0.95rem;"><i class="fa-solid fa-user-plus"></i> Mother's Particulars</h5>
                                
                                <div class="form-group">
                                    <label for="mother_name">Mother's Name<span class="required-star">*</span></label>
                                    <input type="text" id="mother_name" name="mother_name" class="form-control" placeholder="Mother's Full Name" required value="<?php echo isset($_POST['mother_name']) ? htmlspecialchars($_POST['mother_name']) : ''; ?>">
                                    <div class="field-error-msg">Mother's name is required.</div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="mother_education">Mother's Education</label>
                                        <input type="text" id="mother_education" name="mother_education" class="form-control" placeholder="e.g. Intermediate" value="<?php echo isset($_POST['mother_education']) ? htmlspecialchars($_POST['mother_education']) : ''; ?>">
                                    </div>
                                    <div class="form-group" style="visibility: hidden; display: none;"></div>
                                </div>
                                <div class="form-group">
                                    <label for="mother_phone">Mother's Phone Number</label>
                                    <input type="tel" id="mother_phone" name="mother_phone" class="form-control" placeholder="10-digit Mobile Number" maxlength="10" value="<?php echo isset($_POST['mother_phone']) ? htmlspecialchars($_POST['mother_phone']) : ''; ?>">
                                    <div class="field-error-msg">Must be a valid 10-digit number.</div>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="whatsapp_no">WhatsApp Number</label>
                                <input type="tel" id="whatsapp_no" name="whatsapp_no" class="form-control" placeholder="Enter WhatsApp Number" maxlength="10" value="<?php echo isset($_POST['whatsapp_no']) ? htmlspecialchars($_POST['whatsapp_no']) : ''; ?>">
                                <div class="field-error-msg">Must be a valid 10-digit number.</div>
                            </div>
                            <div class="form-group">
                                <label for="email">Parents Email Address</label>
                                <input type="email" id="email" name="email" class="form-control" placeholder="parent-email@domain.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                <div class="field-error-msg">Enter a valid email address.</div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 4: RESIDENTIAL ADDRESS -->
                    <div class="form-step" id="step-4">
                        <h4 style="margin-bottom: 20px; border-bottom: 2px solid var(--border-color); padding-bottom: 5px; color: var(--primary-color);">4. Residential Address</h4>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="village_area">Village / Area / Street Address<span class="required-star">*</span></label>
                                <input type="text" id="village_area" name="village_area" class="form-control" placeholder="House No, Road name, Village..." required value="<?php echo isset($_POST['village_area']) ? htmlspecialchars($_POST['village_area']) : ''; ?>">
                                <div class="field-error-msg">Village/Area is required.</div>
                            </div>
                            <div class="form-group">
                                <label for="post_office">Post Office (PO)<span class="required-star">*</span></label>
                                <input type="text" id="post_office" name="post_office" class="form-control" placeholder="Enter Post Office name" required value="<?php echo isset($_POST['post_office']) ? htmlspecialchars($_POST['post_office']) : ''; ?>">
                                <div class="field-error-msg">Post office is required.</div>
                            </div>
                        </div>

                        <div class="form-grid-3">
                            <div class="form-group">
                                <label for="police_station">Police Station (PS)<span class="required-star">*</span></label>
                                <input type="text" id="police_station" name="police_station" class="form-control" placeholder="Enter Police Station name" required value="<?php echo isset($_POST['police_station']) ? htmlspecialchars($_POST['police_station']) : ''; ?>">
                                <div class="field-error-msg">Police station is required.</div>
                            </div>
                            <div class="form-group">
                                <label for="district">District<span class="required-star">*</span></label>
                                <input type="text" id="district" name="district" class="form-control" placeholder="e.g. Ranchi" required value="<?php echo isset($_POST['district']) ? htmlspecialchars($_POST['district']) : 'Ranchi'; ?>">
                                <div class="field-error-msg">District is required.</div>
                            </div>
                            <div class="form-group">
                                <label for="state">State<span class="required-star">*</span></label>
                                <input type="text" id="state" name="state" class="form-control" placeholder="e.g. Jharkhand" required value="<?php echo isset($_POST['state']) ? htmlspecialchars($_POST['state']) : 'Jharkhand'; ?>">
                                <div class="field-error-msg">State is required.</div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="pin_code">PIN Code (6 digits)<span class="required-star">*</span></label>
                                <input type="text" id="pin_code" name="pin_code" class="form-control" placeholder="835102" required maxlength="6" value="<?php echo isset($_POST['pin_code']) ? htmlspecialchars($_POST['pin_code']) : ''; ?>">
                                <div class="field-error-msg">Must be exactly 6 digits.</div>
                            </div>
                            <div class="form-group" style="visibility: hidden; display: none;"></div>
                        </div>
                    </div>

                    <!-- STEP 5: PREVIOUS SCHOOL -->
                    <div class="form-step" id="step-5">
                        <h4 style="margin-bottom: 20px; border-bottom: 2px solid var(--border-color); padding-bottom: 5px; color: var(--primary-color);">5. Previous School History (If Applicable)</h4>
                        <p style="margin-bottom: 20px; color: var(--text-muted); font-size: 0.85rem;"><i class="fa-solid fa-circle-info"></i> Leave this section blank if this is the student's first admission.</p>
                        
                        <div class="form-group">
                            <label for="prev_school_name">Previous School Name</label>
                            <input type="text" id="prev_school_name" name="prev_school_name" class="form-control" placeholder="Enter name of previous school attended" value="<?php echo isset($_POST['prev_school_name']) ? htmlspecialchars($_POST['prev_school_name']) : ''; ?>">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="prev_class">Last Class Attended</label>
                                <input type="text" id="prev_class" name="prev_class" class="form-control" placeholder="e.g. Nursery / LKG" value="<?php echo isset($_POST['prev_class']) ? htmlspecialchars($_POST['prev_class']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label for="prev_tc_no">Transfer Certificate (TC) Number</label>
                                <input type="text" id="prev_tc_no" name="prev_tc_no" class="form-control" placeholder="TC/Registration Number" value="<?php echo isset($_POST['prev_tc_no']) ? htmlspecialchars($_POST['prev_tc_no']) : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <!-- STEP 6: UPLOADS -->
                    <div class="form-step" id="step-6">
                        <h4 style="margin-bottom: 20px; border-bottom: 2px solid var(--border-color); padding-bottom: 5px; color: var(--primary-color);">6. Document Uploads</h4>
                        <p style="margin-bottom: 20px; color: var(--text-muted); font-size: 0.85rem;"><i class="fa-solid fa-circle-info"></i> Upload clear scanned copies/photos. File formats allowed: JPG, JPEG, PNG, PDF. Max size: 2MB per file.</p>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Student Photograph<span class="required-star">*</span></label>
                                <div class="file-upload-wrapper" id="upload-wrapper-photo">
                                    <input type="file" id="doc_photo" name="doc_photo" accept=".jpg,.jpeg,.png,.pdf" required>
                                    <div class="file-upload-info">
                                        <i class="fa-solid fa-image"></i>
                                        <span class="file-upload-name">Choose Student Photo</span>
                                        <span class="file-upload-hint">Drag & drop or browse</span>
                                    </div>
                                </div>
                                <div class="field-error-msg" style="display: none;">Student photo is required.</div>
                            </div>

                            <div class="form-group">
                                <label>Student Aadhaar Card (Or Receipt)<span class="required-star">*</span></label>
                                <div class="file-upload-wrapper" id="upload-wrapper-aadhar">
                                    <input type="file" id="doc_aadhaar" name="doc_aadhaar" accept=".jpg,.jpeg,.png,.pdf" required>
                                    <div class="file-upload-info">
                                        <i class="fa-solid fa-id-card"></i>
                                        <span class="file-upload-name">Choose Aadhaar Document</span>
                                        <span class="file-upload-hint">Drag & drop or browse</span>
                                    </div>
                                </div>
                                <div class="field-error-msg" style="display: none;">Aadhaar document is required.</div>
                            </div>
                        </div>

                        <div class="form-grid-3">
                            <div class="form-group">
                                <label>Birth Certificate<span class="required-star">*</span></label>
                                <div class="file-upload-wrapper" id="upload-wrapper-birth">
                                    <input type="file" id="doc_birth_cert" name="doc_birth_cert" accept=".jpg,.jpeg,.png,.pdf" required>
                                    <div class="file-upload-info">
                                        <i class="fa-solid fa-cake-candles"></i>
                                        <span class="file-upload-name">Choose Birth Cert</span>
                                        <span class="file-upload-hint">Drag & drop or browse</span>
                                    </div>
                                </div>
                                <div class="field-error-msg" style="display: none;">Birth Certificate is required.</div>
                            </div>

                            <div class="form-group">
                                <label>Transfer Certificate (TC)</label>
                                <div class="file-upload-wrapper" id="upload-wrapper-tc">
                                    <input type="file" id="doc_tc" name="doc_tc" accept=".jpg,.jpeg,.png,.pdf">
                                    <div class="file-upload-info">
                                        <i class="fa-solid fa-file-signature"></i>
                                        <span class="file-upload-name">Choose TC File</span>
                                        <span class="file-upload-hint">(Optional)</span>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Caste Certificate</label>
                                <div class="file-upload-wrapper" id="upload-wrapper-caste">
                                    <input type="file" id="doc_caste" name="doc_caste" accept=".jpg,.jpeg,.png,.pdf">
                                    <div class="file-upload-info">
                                        <i class="fa-solid fa-stamp"></i>
                                        <span class="file-upload-name">Choose Caste Cert</span>
                                        <span class="file-upload-hint">(Optional)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP NAVIGATION -->
                    <div class="form-navigation">
                        <button type="button" id="prevBtn" class="btn btn-secondary" style="margin: 0; color: var(--primary-color); border-color: var(--primary-color); display: none;"><i class="fa-solid fa-arrow-left"></i> Previous</button>
                        <button type="button" id="nextBtn" class="btn btn-primary" style="margin: 0;">Next <i class="fa-solid fa-arrow-right"></i></button>
                        <button type="submit" id="submitBtn" name="submit_admission" class="btn btn-success" style="margin: 0; background-color: #10b981; border-color: #10b981; display: none;"><i class="fa-solid fa-paper-plane"></i> Submit Application</button>
                    </div>

                </form>
            <?php endif; ?>
        </div>

        <!-- Right Side: Status Lookup -->
        <div class="lookup-card">
            <h3>Track Application</h3>
            <p>Already applied? Enter your unique Application Number to look up the current registration status of the student.</p>
            
            <form action="admission.php" method="GET">
                <div class="form-group">
                    <label for="lookup-app-no">Application Number</label>
                    <input type="text" id="lookup-app-no" name="lookup_app_no" class="form-control" placeholder="e.g. ADM-2026-12345" required value="<?php echo isset($_GET['lookup_app_no']) ? htmlspecialchars($_GET['lookup_app_no']) : ''; ?>">
                </div>
                <button type="submit" class="btn btn-secondary" style="width: 100%; margin: 0; color: var(--primary-color); border-color: var(--primary-color);">
                    <i class="fa-solid fa-magnifying-glass"></i> Check Status
                </button>
            </form>

            <?php if ($lookup_searched): ?>
                <?php if (!empty($lookup_error)): ?>
                    <div class="alert alert-danger" style="margin-top: 20px; padding: 12px 15px;">
                        <i class="fa-solid fa-circle-exclamation"></i> <?php echo $lookup_error; ?>
                    </div>
                <?php elseif ($lookup_result): ?>
                    <!-- Display Status Result -->
                    <?php if ($lookup_result['status'] === 'pending'): ?>
                        <div class="status-display status-pending">
                            <span class="status-badge status-badge-pending">Under Review</span>
                            <h4 style="color: #92400e; margin-bottom: 5px;">Application is Pending</h4>
                            <p style="margin: 0; color: #b45309; font-size: 0.85rem; line-height: 1.4;">
                                We have received your application for <strong><?php echo htmlspecialchars($lookup_result['name']); ?></strong> (<?php echo htmlspecialchars($lookup_result['class']); ?>). Our academic committee is reviewing your details. Please check back later.
                            </p>
                        </div>
                    <?php elseif ($lookup_result['status'] === 'approved'): ?>
                        <div class="status-display status-approved">
                            <span class="status-badge status-badge-approved">Approved</span>
                            <h4 style="color: #065f46; margin-bottom: 5px;">Admission Approved!</h4>
                            <p style="margin: 0 0 10px 0; color: #047857; font-size: 0.85rem; line-height: 1.4;">
                                Congratulations! The admission application for <strong><?php echo htmlspecialchars($lookup_result['name']); ?></strong> has been officially approved.
                            </p>
                            <div style="background-color: white; padding: 10px; border-radius: 4px; font-size: 0.85rem; border: 1px solid #a7f3d0; color: var(--primary-color);">
                                <strong>Assigned Roll Number:</strong> <code style="font-size: 1rem; color: var(--secondary-color);"><?php echo htmlspecialchars($lookup_result['assigned_roll_no']); ?></code>
                            </div>
                            <p style="margin: 10px 0 0 0; color: #047857; font-size: 0.8rem; line-height: 1.4;">
                                Please visit the school office with the applicant's original documents (Aadhar Card, Previous Marksheet, and Photos) to collect the fee book.
                            </p>
                        </div>
                    <?php elseif ($lookup_result['status'] === 'rejected'): ?>
                        <div class="status-display status-rejected">
                            <span class="status-badge status-badge-rejected">Rejected</span>
                            <h4 style="color: #991b1b; margin-bottom: 5px;">Admission Rejected</h4>
                            <p style="margin: 0; color: #b91c1c; font-size: 0.85rem; line-height: 1.4;">
                                We regret to inform you that the application for <strong><?php echo htmlspecialchars($lookup_result['name']); ?></strong> could not be approved at this time. Please contact the school administration office for specific details.
                            </p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- Client Side Multi-step and validation logic -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    var form = document.getElementById("admissionForm");
    if (!form) return; // If success page is shown

    var currentStep = 1;
    var totalSteps = 6;

    // elements
    var nextBtn = document.getElementById("nextBtn");
    var prevBtn = document.getElementById("prevBtn");
    var submitBtn = document.getElementById("submitBtn");
    var indicators = document.querySelectorAll(".step-indicator");
    var progressFill = document.getElementById("progressFill");

    // File input handlers
    var fileInputs = [
        { id: 'doc_photo', wrapper: 'upload-wrapper-photo', text: 'Student Photo Chosen' },
        { id: 'doc_aadhaar', wrapper: 'upload-wrapper-aadhar', text: 'Aadhaar Document Chosen' },
        { id: 'doc_birth_cert', wrapper: 'upload-wrapper-birth', text: 'Birth Certificate Chosen' },
        { id: 'doc_tc', wrapper: 'upload-wrapper-tc', text: 'TC Document Chosen' },
        { id: 'doc_caste', wrapper: 'upload-wrapper-caste', text: 'Caste Certificate Chosen' }
    ];

    fileInputs.forEach(function(item) {
        var input = document.getElementById(item.id);
        var wrapper = document.getElementById(item.wrapper);
        if (input && wrapper) {
            input.addEventListener('change', function(e) {
                if (input.files && input.files.length > 0) {
                    var filename = input.files[0].name;
                    wrapper.classList.add('has-file');
                    var nameSpan = wrapper.querySelector('.file-upload-name');
                    var icon = wrapper.querySelector('i');
                    if (nameSpan) nameSpan.textContent = filename;
                    if (icon) {
                        icon.className = 'fa-solid fa-circle-check';
                    }
                    // clear invalid styling if exists
                    wrapper.parentNode.classList.remove('is-invalid');
                    var errorMsg = wrapper.parentNode.querySelector('.field-error-msg');
                    if (errorMsg) errorMsg.style.display = 'none';
                } else {
                    wrapper.classList.remove('has-file');
                    var nameSpan = wrapper.querySelector('.file-upload-name');
                    var icon = wrapper.querySelector('i');
                    if (nameSpan) nameSpan.textContent = item.text.replace('Chosen', 'Document');
                    if (icon) {
                        if (item.id === 'doc_photo') icon.className = 'fa-solid fa-image';
                        else if (item.id === 'doc_aadhaar') icon.className = 'fa-solid fa-id-card';
                        else if (item.id === 'doc_birth_cert') icon.className = 'fa-solid fa-cake-candles';
                        else if (item.id === 'doc_tc') icon.className = 'fa-solid fa-file-signature';
                        else if (item.id === 'doc_caste') icon.className = 'fa-solid fa-stamp';
                    }
                }
            });
        }
    });

    // Auto calculate age based on DOB selection
    var dobInput = document.getElementById("dob");
    var ageInput = document.getElementById("age");
    if (dobInput && ageInput) {
        dobInput.addEventListener("change", function() {
            var dobVal = dobInput.value;
            if (dobVal) {
                var dob = new Date(dobVal);
                var today = new Date();
                var age = today.getFullYear() - dob.getFullYear();
                var m = today.getMonth() - dob.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
                    age--;
                }
                ageInput.value = age >= 0 ? age : 0;
            } else {
                ageInput.value = "";
            }
        });
    }

    // Aadhar Hyphenator helper
    var aadharInput = document.getElementById('student-aadhar');
    if (aadharInput) {
        aadharInput.addEventListener('input', function (e) {
            var value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            var matches = value.match(/\d{4,12}/g);
            var match = matches && matches[0] || '';
            var parts = [];

            for (var i=0, len=match.length; i<len; i+=4) {
                parts.push(match.substring(i, i+4));
            }

            if (parts.length > 0) {
                e.target.value = parts.join(' ');
            } else {
                e.target.value = value;
            }
        });
    }

    // Step navigation event listeners
    nextBtn.addEventListener("click", function() {
        if (validateStep(currentStep)) {
            currentStep++;
            showStep(currentStep);
        }
    });

    prevBtn.addEventListener("click", function() {
        currentStep--;
        showStep(currentStep);
    });

    // Handle progress bar clicks (only allow backward navigation or forward if validated)
    indicators.forEach(function(indicator) {
        indicator.addEventListener("click", function() {
            var targetStep = parseInt(indicator.getAttribute("data-step"));
            if (targetStep < currentStep) {
                currentStep = targetStep;
                showStep(currentStep);
            } else if (targetStep > currentStep) {
                // validate all steps between current and target
                var canNavigate = true;
                for (var s = currentStep; s < targetStep; s++) {
                    if (!validateStep(s)) {
                        canNavigate = false;
                        currentStep = s;
                        showStep(currentStep);
                        break;
                    }
                }
                if (canNavigate) {
                    currentStep = targetStep;
                    showStep(currentStep);
                }
            }
        });
    });

    function showStep(step) {
        // Show active form step
        var steps = document.querySelectorAll(".form-step");
        steps.forEach(function(stepDiv) {
            stepDiv.classList.remove("active");
        });
        document.getElementById("step-" + step).classList.add("active");

        // Update progress bar
        var progressPercent = ((step - 1) / (totalSteps - 1)) * 100;
        progressFill.style.width = progressPercent + "%";

        // Update indicators
        indicators.forEach(function(ind) {
            var indStep = parseInt(ind.getAttribute("data-step"));
            ind.classList.remove("active", "completed");
            if (indStep === step) {
                ind.classList.add("active");
            } else if (indStep < step) {
                ind.classList.add("completed");
                var icon = ind.querySelector('.step-circle i');
                if (icon) {
                    icon.className = "fa-solid fa-check";
                }
            } else {
                // Restore original icon if navigation went back
                var icon = ind.querySelector('.step-circle i');
                if (icon) {
                    if (indStep === 2) icon.className = "fa-solid fa-user";
                    else if (indStep === 3) icon.className = "fa-solid fa-users";
                    else if (indStep === 4) icon.className = "fa-solid fa-house";
                    else if (indStep === 5) icon.className = "fa-solid fa-graduation-cap";
                    else if (indStep === 6) icon.className = "fa-solid fa-file-arrow-up";
                }
            }
        });

        // Toggle buttons
        if (step === 1) {
            prevBtn.style.display = "none";
            nextBtn.style.display = "inline-block";
            submitBtn.style.display = "none";
        } else if (step === totalSteps) {
            prevBtn.style.display = "inline-block";
            nextBtn.style.display = "none";
            submitBtn.style.display = "inline-block";
        } else {
            prevBtn.style.display = "inline-block";
            nextBtn.style.display = "inline-block";
            submitBtn.style.display = "none";
        }

        // Scroll to form card
        var card = document.querySelector(".form-card");
        if (card) {
            card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function validateStep(step) {
        var stepDiv = document.getElementById("step-" + step);
        var inputs = stepDiv.querySelectorAll("[required]");
        var isValid = true;

        inputs.forEach(function(input) {
            // Check empty
            if (!input.value || input.value.trim() === "") {
                markInvalid(input);
                isValid = false;
            } else {
                clearInvalid(input);
            }

            // Specific validations
            if (input.id === 'student-aadhar' && input.value) {
                var cleanAadhar = input.value.replace(/\s+/g, '');
                if (cleanAadhar.length !== 12) {
                    markInvalid(input, "Aadhaar must be exactly 12 digits.");
                    isValid = false;
                }
            }

            if (input.type === 'email' && input.value) {
                var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(input.value)) {
                    markInvalid(input, "Enter a valid email address.");
                    isValid = false;
                }
            }

            if (input.type === 'tel' && input.value) {
                var phoneRegex = /^[0-9]{10}$/;
                if (!phoneRegex.test(input.value)) {
                    markInvalid(input, "Must be a valid 10-digit number.");
                    isValid = false;
                }
            }

            if (input.id === 'pin_code' && input.value) {
                var pinRegex = /^[0-9]{6}$/;
                if (!pinRegex.test(input.value)) {
                    markInvalid(input, "Must be a valid 6-digit PIN.");
                    isValid = false;
                }
            }
        });

        // Special check for file inputs in Step 6
        if (step === 6) {
            var fileReqs = [
                { id: 'doc_photo', wrapper: 'upload-wrapper-photo' },
                { id: 'doc_aadhaar', wrapper: 'upload-wrapper-aadhar' },
                { id: 'doc_birth_cert', wrapper: 'upload-wrapper-birth' }
            ];

            fileReqs.forEach(function(item) {
                var fileInput = document.getElementById(item.id);
                var wrapper = document.getElementById(item.wrapper);
                if (fileInput && (!fileInput.files || fileInput.files.length === 0)) {
                    wrapper.parentNode.classList.add('is-invalid');
                    var errorMsg = wrapper.parentNode.querySelector('.field-error-msg');
                    if (errorMsg) {
                        errorMsg.style.display = 'block';
                    }
                    isValid = false;
                } else {
                    wrapper.parentNode.classList.remove('is-invalid');
                    var errorMsg = wrapper.parentNode.querySelector('.field-error-msg');
                    if (errorMsg) {
                        errorMsg.style.display = 'none';
                    }
                }
            });
        }

        return isValid;
    }

    function markInvalid(input, customMsg) {
        input.classList.add("is-invalid");
        var errorMsg = input.parentNode.querySelector(".field-error-msg");
        if (errorMsg) {
            if (customMsg) {
                errorMsg.textContent = customMsg;
            }
            errorMsg.style.display = "block";
        }
        
        // Listen for input to clear error
        input.addEventListener("input", function handler() {
            clearInvalid(input);
            input.removeEventListener("input", handler);
        });
        input.addEventListener("change", function handler() {
            clearInvalid(input);
            input.removeEventListener("change", handler);
        });
    }

    function clearInvalid(input) {
        input.classList.remove("is-invalid");
        var errorMsg = input.parentNode.querySelector(".field-error-msg");
        if (errorMsg) {
            errorMsg.style.display = "none";
        }
    }
});
</script>

<?php
// Include footer
require_once 'includes/footer.php';
?>
