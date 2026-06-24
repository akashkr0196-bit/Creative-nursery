<?php
// Include admin header layout
require_once 'includes/admin-header.php';

$success = '';
$error = '';

// Check for session flash messages
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Handle Student Password Reset
if (isset($_GET['reset_student_password'])) {
    $student_id = (int)$_GET['reset_student_password'];
    try {
        $acc_stmt = $pdo->prepare("SELECT * FROM student_accounts WHERE student_id = ? LIMIT 1");
        $acc_stmt->execute([$student_id]);
        $acc = $acc_stmt->fetch();
        
        if ($acc) {
            $temp_pass = 'STD' . rand(10000, 99999);
            $hashed = password_hash($temp_pass, PASSWORD_DEFAULT);
            $up = $pdo->prepare("UPDATE student_accounts SET password = ?, temp_password = ?, first_login_changed = 0, failed_attempts = 0, lockout_until = NULL WHERE student_id = ?");
            $up->execute([$hashed, $temp_pass, $student_id]);
            
            $credentials_to_show = [
                'type' => 'student',
                'name' => $_GET['student_name'] ?? 'Student',
                'username' => $acc['username'],
                'temp_password' => $temp_pass,
                'acc_id' => $student_id
            ];
            $success = "Student password reset successfully! New credentials below.";
        } else {
            $error = "Student account does not exist.";
        }
    } catch (PDOException $e) {
        $error = "Action failed: " . $e->getMessage();
    }
}

// Handle Parent Password Reset
if (isset($_GET['reset_parent_password'])) {
    $parent_id = (int)$_GET['reset_parent_password'];
    try {
        $acc_stmt = $pdo->prepare("SELECT * FROM parent_accounts WHERE id = ? LIMIT 1");
        $acc_stmt->execute([$parent_id]);
        $acc = $acc_stmt->fetch();
        
        if ($acc) {
            $temp_pass = 'PRN' . rand(10000, 99999);
            $hashed = password_hash($temp_pass, PASSWORD_DEFAULT);
            $up = $pdo->prepare("UPDATE parent_accounts SET password = ?, temp_password = ?, first_login_changed = 0, failed_attempts = 0, lockout_until = NULL WHERE id = ?");
            $up->execute([$hashed, $temp_pass, $parent_id]);
            
            $credentials_to_show = [
                'type' => 'parent',
                'name' => $acc['parent_name'],
                'username' => $acc['phone'],
                'temp_password' => $temp_pass,
                'acc_id' => $parent_id
            ];
            $success = "Parent password reset successfully! New credentials below.";
        } else {
            $error = "Parent account does not exist.";
        }
    } catch (PDOException $e) {
        $error = "Action failed: " . $e->getMessage();
    }
}

// Handle Add Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $roll_no = sanitize($_POST['roll_no']);
    $name = sanitize($_POST['name']);
    $class = sanitize($_POST['class']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $father_name = sanitize($_POST['father_name']);
    $mother_name = sanitize($_POST['mother_name']);
    $whatsapp_no = sanitize($_POST['whatsapp_no']);
    $aadhar_no = sanitize($_POST['aadhar_no']);
    $address = sanitize($_POST['address']);
    $status = sanitize($_POST['status']);

    if (empty($roll_no) || empty($name) || empty($class)) {
        $error = "Roll Number, Name, and Class are required fields.";
    } else {
        try {
            // Check if roll number already exists
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE roll_no = ?");
            $check_stmt->execute([$roll_no]);
            if ($check_stmt->fetchColumn() > 0) {
                $error = "Roll Number '$roll_no' is already registered to another student.";
            } else {
                // Insert new student record
                $insert_stmt = $pdo->prepare("INSERT INTO students (roll_no, name, class, email, phone, father_name, mother_name, whatsapp_no, aadhar_no, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $insert_stmt->execute([$roll_no, $name, $class, $email, $phone, $father_name, $mother_name, $whatsapp_no, $aadhar_no, $address, $status]);
                
                $_SESSION['flash_success'] = "Student registered successfully!";
                redirect('students.php');
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Handle Edit Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_student'])) {
    $id = (int)$_POST['id'];
    $roll_no = sanitize($_POST['roll_no']);
    $name = sanitize($_POST['name']);
    $class = sanitize($_POST['class']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $father_name = sanitize($_POST['father_name']);
    $mother_name = sanitize($_POST['mother_name']);
    $whatsapp_no = sanitize($_POST['whatsapp_no']);
    $aadhar_no = sanitize($_POST['aadhar_no']);
    $address = sanitize($_POST['address']);
    $status = sanitize($_POST['status']);

    if (empty($id) || empty($roll_no) || empty($name) || empty($class)) {
        $error = "All textual fields are required.";
    } else {
        try {
            // Check if roll number already exists for a different student
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE roll_no = ? AND id != ?");
            $check_stmt->execute([$roll_no, $id]);
            if ($check_stmt->fetchColumn() > 0) {
                $error = "Roll Number '$roll_no' is already registered to another student.";
            } else {
                $photo_path = null;
                if (isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['student_photo']['tmp_name'];
                    $file_name = $_FILES['student_photo']['name'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png'];
                    
                    if (in_array($file_ext, $allowed)) {
                        // Fetch old photo to delete
                        $old_stmt = $pdo->prepare("SELECT photo_path FROM students WHERE id = ?");
                        $old_stmt->execute([$id]);
                        $old_photo = $old_stmt->fetchColumn();
                        if (!empty($old_photo) && file_exists('../' . $old_photo)) {
                            @unlink('../' . $old_photo);
                        }
                        
                        $new_file_name = 'std_profile_' . $id . '_' . time() . '.' . $file_ext;
                        $upload_dir = '../uploads/profiles/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        $target_path = $upload_dir . $new_file_name;
                        
                        if (move_uploaded_file($file_tmp, $target_path)) {
                            $photo_path = 'uploads/profiles/' . $new_file_name;
                        }
                    }
                }

                // Update database record
                if ($photo_path !== null) {
                    $update_stmt = $pdo->prepare("UPDATE students SET roll_no = ?, name = ?, class = ?, email = ?, phone = ?, father_name = ?, mother_name = ?, whatsapp_no = ?, aadhar_no = ?, address = ?, status = ?, photo_path = ?, doc_photo = ? WHERE id = ?");
                    $update_stmt->execute([$roll_no, $name, $class, $email, $phone, $father_name, $mother_name, $whatsapp_no, $aadhar_no, $address, $status, $photo_path, $photo_path, $id]);
                } else {
                    $update_stmt = $pdo->prepare("UPDATE students SET roll_no = ?, name = ?, class = ?, email = ?, phone = ?, father_name = ?, mother_name = ?, whatsapp_no = ?, aadhar_no = ?, address = ?, status = ? WHERE id = ?");
                    $update_stmt->execute([$roll_no, $name, $class, $email, $phone, $father_name, $mother_name, $whatsapp_no, $aadhar_no, $address, $status, $id]);
                }
                
                $_SESSION['flash_success'] = "Student records updated successfully!";
                redirect('students.php');
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Handle Delete Student
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        $del_stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $del_stmt->execute([$delete_id]);
        $_SESSION['flash_success'] = "Student record deleted successfully!";
        redirect('students.php');
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Failed to delete student record.";
        redirect('students.php');
    }
}

// Fetch all students
$all_students_stmt = $pdo->query("SELECT *, (SELECT parent_id FROM parent_students WHERE student_id = students.id LIMIT 1) AS parent_id FROM students ORDER BY " . get_class_order_field('class') . ", roll_no ASC");
$students = $all_students_stmt->fetchAll();
?>

<!-- Title Area with Actions -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Manage Student Records</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Register new students, modify details, change enrollment status, and maintain school rosters.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addStudentModal')">
        <i class="fa-solid fa-user-plus"></i> Register New Student
    </button>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Credentials Pop-up -->
<?php if (isset($credentials_to_show) && $credentials_to_show): ?>
    <div class="admin-card alert alert-success" style="margin-bottom: 25px; display: flex; flex-direction: column; gap: 15px; border-left: 5px solid var(--admin-success); background-color: #ecfdf5; border-color: #a7f3d0; color: #065f46;">
        <div>
            <h4 style="margin: 0 0 5px 0; color: #065f46;"><i class="fa-solid fa-key"></i> Temporary Login Credentials Created</h4>
            <p style="margin: 0; font-size: 0.92rem; color: #047857;">Please print or copy these credentials for <strong><?php echo sanitize($credentials_to_show['name']); ?></strong>:</p>
            <ul style="margin: 10px 0 0 20px; font-size: 0.92rem; padding: 0; color: #047857;">
                <li><strong>Username / ID:</strong> <code style="background: rgba(0,0,0,0.05); padding: 2px 6px; border-radius: 3px;"><?php echo sanitize($credentials_to_show['username']); ?></code></li>
                <li><strong>Temporary Password:</strong> <code style="background: rgba(0,0,0,0.05); padding: 2px 6px; border-radius: 3px;"><?php echo sanitize($credentials_to_show['temp_password']); ?></code></li>
            </ul>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <a href="print-credentials.php?type=<?php echo $credentials_to_show['type']; ?>&id=<?php echo $credentials_to_show['acc_id']; ?>" target="_blank" class="btn btn-sm" style="background: #0d2c54; color: white;"><i class="fa-solid fa-print"></i> Print Credentials Slip</a>
            <a href="students.php" class="btn btn-sm btn-secondary">Dismiss</a>
        </div>
    </div>
<?php endif; ?>

<!-- Students List Card -->
<div class="admin-card">
    <!-- Export Options -->
    <div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; justify-content: flex-end;">
        <a href="export_students.php" class="btn btn-primary btn-sm" style="background-color: #10b981; display: inline-flex; align-items: center; gap: 6px;">
            <i class="fa-solid fa-file-excel"></i> Export Excel (CSV)
        </a>
        <a href="print_students.php" target="_blank" class="btn btn-primary btn-sm" style="background-color: #0d2c54; display: inline-flex; align-items: center; gap: 6px;">
            <i class="fa-solid fa-file-pdf"></i> Export / Print PDF
        </a>
    </div>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th>Class</th>
                    <th>Father's Name</th>
                    <th>Mother's Name</th>
                    <th>Contact Info</th>
                    <th>Aadhar No</th>
                    <th>Address</th>
                    <th style="width: 100px; text-align: center;">Status</th>
                    <th style="width: 120px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($students)): ?>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><strong><?php echo sanitize($student['roll_no']); ?></strong></td>
                            <td><strong><?php echo sanitize($student['name']); ?></strong></td>
                            <td><span class="badge badge-info"><?php echo sanitize($student['class']); ?></span></td>
                            <td><?php echo !empty($student['father_name']) ? sanitize($student['father_name']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?></td>
                            <td><?php echo !empty($student['mother_name']) ? sanitize($student['mother_name']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?></td>
                            <td>
                                <span style="font-size: 0.85rem; display: block;"><i class="fa-solid fa-phone"></i> <?php echo !empty($student['phone']) ? sanitize($student['phone']) : 'N/A'; ?></span>
                                <?php if (!empty($student['whatsapp_no'])): ?>
                                    <span style="font-size: 0.85rem; display: block; color: #25d366;"><i class="fa-brands fa-whatsapp"></i> <?php echo sanitize($student['whatsapp_no']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo !empty($student['aadhar_no']) ? sanitize($student['aadhar_no']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?></td>
                            <td style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo sanitize($student['address']); ?>">
                                <?php echo !empty($student['address']) ? sanitize($student['address']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($student['status'] === 'active'): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; flex-direction: column; gap: 4px; align-items: stretch;">
                                    <button class="btn btn-accent btn-sm" style="padding: 4px 8px; font-size: 0.8rem;" onclick="editStudent(<?php echo $student['id']; ?>, '<?php echo addslashes(sanitize($student['roll_no'])); ?>', '<?php echo addslashes(sanitize($student['name'])); ?>', '<?php echo addslashes(sanitize($student['class'])); ?>', '<?php echo addslashes(sanitize($student['email'])); ?>', '<?php echo addslashes(sanitize($student['phone'])); ?>', '<?php echo addslashes(sanitize($student['father_name'])); ?>', '<?php echo addslashes(sanitize($student['mother_name'])); ?>', '<?php echo addslashes(sanitize($student['whatsapp_no'])); ?>', '<?php echo addslashes(sanitize($student['aadhar_no'])); ?>', '<?php echo addslashes(sanitize($student['address'])); ?>', '<?php echo $student['status']; ?>', '<?php echo addslashes(sanitize($student['photo_path'])); ?>')">
                                        <i class="fa-solid fa-user-pen"></i> Edit
                                    </button>
                                    <a href="print-credentials.php?type=student&id=<?php echo $student['id']; ?>" target="_blank" class="btn btn-sm" style="background-color: var(--admin-primary); color: white; padding: 4px 8px; font-size: 0.8rem; text-decoration: none; border-radius: 4px; text-align: center;" title="Print Student Slip">
                                        <i class="fa-solid fa-print"></i> Student Slip
                                    </a>
                                    <?php if (!empty($student['parent_id'])): ?>
                                        <a href="print-credentials.php?type=parent&id=<?php echo $student['parent_id']; ?>" target="_blank" class="btn btn-sm" style="background-color: var(--admin-accent); color: white; padding: 4px 8px; font-size: 0.8rem; text-decoration: none; border-radius: 4px; text-align: center;" title="Print Parent Slip">
                                            <i class="fa-solid fa-print"></i> Parent Slip
                                        </a>
                                    <?php endif; ?>
                                    <a href="students.php?reset_student_password=<?php echo $student['id']; ?>&student_name=<?php echo urlencode($student['name']); ?>" class="btn btn-sm" style="background-color: #f59e0b; color: white; padding: 4px 8px; font-size: 0.8rem; text-decoration: none; border-radius: 4px; text-align: center;" onclick="return confirm('Reset this student\'s password?')" title="Reset Student Password">
                                        <i class="fa-solid fa-key"></i> Reset Student Pwd
                                    </a>
                                    <?php if (!empty($student['parent_id'])): ?>
                                        <a href="students.php?reset_parent_password=<?php echo $student['parent_id']; ?>" class="btn btn-sm" style="background-color: #8b5cf6; color: white; padding: 4px 8px; font-size: 0.8rem; text-decoration: none; border-radius: 4px; text-align: center;" onclick="return confirm('Reset the parent\'s password?')" title="Reset Parent Password">
                                            <i class="fa-solid fa-key"></i> Reset Parent Pwd
                                        </a>
                                    <?php endif; ?>
                                    <a href="students.php?delete=<?php echo $student['id']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size: 0.8rem;" onclick="return confirmDelete('Are you sure you want to delete this student record?');" title="Delete">
                                        <i class="fa-solid fa-trash-can"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" style="text-align: center; color: var(--admin-text-muted); padding: 30px;">
                            No student records found. Click "Register New Student" to get started.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ================= REGISTER STUDENT MODAL ================= -->
<div class="modal" id="addStudentModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Register New Student</h3>
            <span class="modal-close" onclick="closeModal('addStudentModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form action="" method="POST">
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="roll_no">Roll Number / ID</label>
                        <input type="text" id="roll_no" name="roll_no" class="form-control" placeholder="e.g. 2026001" required>
                    </div>
                    <div>
                        <label for="class">Class / Grade</label>
                        <select id="class" name="class" class="form-control" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach (get_class_names($pdo) as $cls): ?>
                                <option value="<?php echo sanitize($cls); ?>"><?php echo sanitize($cls); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="name">Student Full Name</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="Enter full name" required>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="father_name">Father's Name</label>
                        <input type="text" id="father_name" name="father_name" class="form-control" placeholder="Father's full name">
                    </div>
                    <div>
                        <label for="mother_name">Mother's Name</label>
                        <input type="text" id="mother_name" name="mother_name" class="form-control" placeholder="Mother's full name">
                    </div>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="email">Email Address (Optional)</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="student@example.com">
                    </div>
                    <div>
                        <label for="phone">Phone Number (Optional)</label>
                        <input type="tel" id="phone" name="phone" class="form-control" placeholder="e.g. 555-0199">
                    </div>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="whatsapp_no">WhatsApp Number</label>
                        <input type="tel" id="whatsapp_no" name="whatsapp_no" class="form-control" placeholder="e.g. 555-0155">
                    </div>
                    <div>
                        <label for="aadhar_no">Aadhar Card Number</label>
                        <input type="text" id="aadhar_no" name="aadhar_no" class="form-control" placeholder="e.g. 1234-5678-9012">
                    </div>
                </div>
                <div class="form-group">
                    <label for="address">Home Physical Address</label>
                    <textarea id="address" name="address" class="form-control" rows="2" placeholder="Enter full address details"></textarea>
                </div>
                <div class="form-group">
                    <label for="status">Enrollment Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active">Active (Enrolled)</option>
                        <option value="inactive">Inactive (Suspended/Withdrawn)</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeModal('addStudentModal')">Cancel</button>
                    <button type="submit" name="add_student" class="btn btn-primary">Register Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT STUDENT MODAL ================= -->
<div class="modal" id="editStudentModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Student Record</h3>
            <span class="modal-close" onclick="closeModal('editStudentModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form action="" method="POST" id="editStudentForm" enctype="multipart/form-data">
                <input type="hidden" name="id">
                <div class="form-group" style="display: grid; grid-template-columns: 80px 1fr; gap: 15px; align-items: center; margin-bottom: 20px; border-bottom: 1px dashed var(--admin-border); padding-bottom: 15px;">
                    <div>
                        <img id="edit-photo-preview" src="../assets/images/default-avatar.png" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 2px solid var(--admin-border);" alt="Student Photo">
                    </div>
                    <div>
                        <label for="edit-photo" style="font-weight: 650; display: block; margin-bottom: 6px;">Student Photo (Official Record)</label>
                        <input type="file" id="edit-photo" name="student_photo" class="form-control" accept="image/*" onchange="previewImage(this, 'edit-photo-preview')">
                    </div>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="edit-roll_no">Roll Number / ID</label>
                        <input type="text" id="edit-roll_no" name="roll_no" class="form-control" required>
                    </div>
                    <div>
                        <label for="edit-class">Class / Grade</label>
                        <select id="edit-class" name="class" class="form-control" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach (get_class_names($pdo) as $cls): ?>
                                <option value="<?php echo sanitize($cls); ?>"><?php echo sanitize($cls); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit-name">Student Full Name</label>
                    <input type="text" id="edit-name" name="name" class="form-control" required>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="edit-father_name">Father's Name</label>
                        <input type="text" id="edit-father_name" name="father_name" class="form-control">
                    </div>
                    <div>
                        <label for="edit-mother_name">Mother's Name</label>
                        <input type="text" id="edit-mother_name" name="mother_name" class="form-control">
                    </div>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="edit-email">Email Address</label>
                        <input type="email" id="edit-email" name="email" class="form-control">
                    </div>
                    <div>
                        <label for="edit-phone">Phone Number</label>
                        <input type="tel" id="edit-phone" name="phone" class="form-control">
                    </div>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label for="edit-whatsapp_no">WhatsApp Number</label>
                        <input type="tel" id="edit-whatsapp_no" name="whatsapp_no" class="form-control">
                    </div>
                    <div>
                        <label for="edit-aadhar_no">Aadhar Card Number</label>
                        <input type="text" id="edit-aadhar_no" name="aadhar_no" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit-address">Home Physical Address</label>
                    <textarea id="edit-address" name="address" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label for="edit-status">Enrollment Status</label>
                    <select id="edit-status" name="status" class="form-control">
                        <option value="active">Active (Enrolled)</option>
                        <option value="inactive">Inactive (Suspended/Withdrawn)</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeModal('editStudentModal')">Cancel</button>
                    <button type="submit" name="edit_student" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
