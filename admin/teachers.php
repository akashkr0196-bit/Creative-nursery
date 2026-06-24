<?php
// Include admin header layout (verifies login, connects DB)
require_once 'includes/admin-header.php';

$success = '';
$error = '';
$credentials_to_show = null;

// Handle session flash messages
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// 1. ADD TEACHER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_teacher'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);

    if (empty($name)) {
        $error = "Teacher Name is required.";
    } else {
        try {
            // Generate Employee ID
            $count = $pdo->query("SELECT COUNT(*) FROM teacher_accounts")->fetchColumn();
            $emp_id = 'EMP' . (100 + $count + 1);
            
            // Ensure uniqueness
            $check = $pdo->prepare("SELECT COUNT(*) FROM teacher_accounts WHERE employee_id = ?");
            $check->execute([$emp_id]);
            while ($check->fetchColumn() > 0) {
                $emp_id = 'EMP' . rand(103, 999);
                $check->execute([$emp_id]);
            }

            // Generate Temp Password
            $temp_pass = 'TCH' . rand(10000, 99999);
            $hashed_pass = password_hash($temp_pass, PASSWORD_DEFAULT);

            // Insert Record
            $ins = $pdo->prepare("INSERT INTO teacher_accounts (teacher_name, employee_id, email, phone, password, temp_password, first_login_changed, failed_attempts, lockout_until) VALUES (?, ?, ?, ?, ?, ?, 0, 0, NULL)");
            $ins->execute([$name, $emp_id, $email ?: null, $phone ?: null, $hashed_pass, $temp_pass]);
            $new_teacher_id = $pdo->lastInsertId();

            $credentials_to_show = [
                'name' => $name,
                'employee_id' => $emp_id,
                'temp_password' => $temp_pass,
                'teacher_acc_id' => $new_teacher_id
            ];
            $success = "Teacher account successfully created with Employee ID: $emp_id.";
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// 2. EDIT TEACHER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_teacher'])) {
    $id = (int)$_POST['id'];
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $emp_id = sanitize($_POST['employee_id']);

    if (empty($id) || empty($name) || empty($emp_id)) {
        $error = "Name and Employee ID are required.";
    } else {
        try {
            // Check employee_id uniqueness (excluding self)
            $check = $pdo->prepare("SELECT COUNT(*) FROM teacher_accounts WHERE employee_id = ? AND id != ?");
            $check->execute([$emp_id, $id]);
            if ($check->fetchColumn() > 0) {
                $error = "Employee ID '$emp_id' is already assigned to another teacher.";
            } else {
                $up = $pdo->prepare("UPDATE teacher_accounts SET teacher_name = ?, employee_id = ?, email = ?, phone = ? WHERE id = ?");
                $up->execute([$name, $emp_id, $email ?: null, $phone ?: null, $id]);
                $_SESSION['flash_success'] = "Teacher account updated successfully!";
                redirect('teachers.php');
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// 3. RESET PASSWORD
if (isset($_GET['reset_password'])) {
    $reset_id = (int)$_GET['reset_password'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM teacher_accounts WHERE id = ? LIMIT 1");
        $stmt->execute([$reset_id]);
        $teacher = $stmt->fetch();

        if ($teacher) {
            $temp_pass = 'TCH' . rand(10000, 99999);
            $hashed = password_hash($temp_pass, PASSWORD_DEFAULT);

            $up = $pdo->prepare("UPDATE teacher_accounts SET password = ?, temp_password = ?, first_login_changed = 0, failed_attempts = 0, lockout_until = NULL WHERE id = ?");
            $up->execute([$hashed, $temp_pass, $reset_id]);

            $credentials_to_show = [
                'name' => $teacher['teacher_name'],
                'employee_id' => $teacher['employee_id'],
                'temp_password' => $temp_pass,
                'teacher_acc_id' => $reset_id
            ];
            $success = "Password reset successfully! New credentials below.";
        } else {
            $error = "Teacher account not found.";
        }
    } catch (PDOException $e) {
        $error = "Action failed: " . $e->getMessage();
    }
}

// 4. UNLOCK ACCOUNT
if (isset($_GET['unlock'])) {
    $unlock_id = (int)$_GET['unlock'];
    try {
        $up = $pdo->prepare("UPDATE teacher_accounts SET failed_attempts = 0, lockout_until = NULL WHERE id = ?");
        $up->execute([$unlock_id]);
        $_SESSION['flash_success'] = "Teacher account successfully unlocked.";
        redirect('teachers.php');
    } catch (PDOException $e) {
        $error = "Action failed: " . $e->getMessage();
    }
}

// 5. DELETE TEACHER
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM teacher_accounts WHERE id = ?");
        $stmt->execute([$delete_id]);
        $_SESSION['flash_success'] = "Teacher account permanently deleted.";
        redirect('teachers.php');
    } catch (PDOException $e) {
        $error = "Failed to delete teacher account (it may be linked to timetables or classes): " . $e->getMessage();
    }
}

// 6. FETCH TEACHERS WITH SEARCH
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$query = "SELECT * FROM teacher_accounts";
$params = [];

if ($search !== '') {
    $query .= " WHERE teacher_name LIKE ? OR employee_id LIKE ? OR phone LIKE ? OR email LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
}
$query .= " ORDER BY teacher_name ASC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $teachers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Failed to load teachers list: " . $e->getMessage();
    $teachers = [];
}
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;"><i class="fa-solid fa-chalkboard-user"></i> Manage Teacher Accounts</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Administrative control for teacher profiles, credentials, lockouts, and credential sheet generation.</p>
    </div>
    <button class="btn btn-primary" onclick="openAddModal()"><i class="fa-solid fa-plus"></i> Add New Teacher</button>
</div>

<!-- Success/Error Alerts -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" style="margin-bottom: 20px;"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" style="margin-bottom: 20px;"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Credentials Overlay display -->
<?php if ($credentials_to_show): ?>
    <div class="alert alert-success" style="border-left: 6px solid #10b981; background: #ecfdf5; color: #065f46; margin-bottom: 25px; padding: 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <h4 style="margin: 0 0 10px; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;"><i class="fa-solid fa-circle-check" style="color: #10b981;"></i> Teacher Account Configured!</h4>
        <p style="margin: 0 0 15px; font-size: 0.92rem;">Login credentials for <strong><?php echo sanitize($credentials_to_show['name']); ?></strong> have been generated.</p>
        
        <div class="credentials-box" style="background: white; border: 1px solid #cbd5e1; border-radius: 6px; padding: 15px; margin-bottom: 15px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 0.92rem;">
                <span style="color: #64748b;">Teacher Employee ID:</span>
                <strong><?php echo sanitize($credentials_to_show['employee_id']); ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.92rem;">
                <span style="color: #64748b;">Temporary Password:</span>
                <strong><code><?php echo sanitize($credentials_to_show['temp_password']); ?></code></strong>
            </div>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <a href="print-credentials.php?type=teacher&id=<?php echo $credentials_to_show['teacher_acc_id']; ?>" target="_blank" class="btn btn-sm" style="background: #0d2c54; color: white;"><i class="fa-solid fa-print"></i> Print Credentials Slip</a>
            <a href="teachers.php" class="btn btn-sm btn-secondary">Dismiss</a>
        </div>
    </div>
<?php endif; ?>

<!-- Search Bar -->
<div class="admin-card" style="margin-bottom: 25px; padding: 15px;">
    <form method="GET" action="teachers.php" style="display: flex; gap: 10px; align-items: center;">
        <div style="flex-grow: 1; position: relative;">
            <input type="text" name="search" class="form-control" placeholder="Search by name, employee ID, phone, or email..." value="<?php echo sanitize($search); ?>" style="padding-left: 35px;">
            <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--admin-text-muted);"></i>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
        <?php if ($search !== ''): ?>
            <a href="teachers.php" class="btn btn-secondary"><i class="fa-solid fa-rotate"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Teachers Table -->
<div class="admin-card" style="padding: 0;">
    <div class="table-responsive">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Employee ID</th>
                <th>Teacher Name</th>
                <th>Contact</th>
                <th>Status</th>
                <th>Password</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($teachers) === 0): ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--admin-text-muted); padding: 40px;">No teacher accounts found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($teachers as $teacher): ?>
                    <?php 
                    $is_locked = false;
                    $lockout_text = 'Active';
                    $lockout_class = 'badge-success';
                    
                    if ($teacher['lockout_until'] !== null) {
                        $lockout_time = strtotime($teacher['lockout_until']);
                        if ($lockout_time > time()) {
                            $is_locked = true;
                            $lockout_text = 'Locked';
                            $lockout_class = 'badge-danger';
                        }
                    }
                    ?>
                    <tr>
                        <td><strong style="color: var(--admin-primary);"><?php echo sanitize($teacher['employee_id'] ?: 'N/A'); ?></strong></td>
                        <td>
                            <div style="font-weight: 600;"><?php echo sanitize($teacher['teacher_name']); ?></div>
                        </td>
                        <td>
                            <div style="font-size: 0.88rem;"><?php echo sanitize($teacher['phone'] ?: '—'); ?></div>
                            <div style="font-size: 0.8rem; color: var(--admin-text-muted);"><?php echo sanitize($teacher['email'] ?: '—'); ?></div>
                        </td>
                        <td>
                            <span class="badge <?php echo $lockout_class; ?>"><?php echo $lockout_text; ?></span>
                            <?php if ($is_locked): ?>
                                <br><a href="teachers.php?unlock=<?php echo $teacher['id']; ?>" style="color: var(--admin-accent); font-weight: 600; font-size: 0.78rem; text-decoration: none;" title="Unlock immediately"><i class="fa-solid fa-lock-open"></i> Unlock</a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($teacher['first_login_changed'] == 1): ?>
                                <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Changed</span>
                            <?php else: ?>
                                <span class="badge badge-warning"><i class="fa-solid fa-circle-exclamation"></i> Pending</span>
                                <?php if (!empty($teacher['temp_password'])): ?>
                                    <div style="font-size: 0.75rem; color: var(--admin-text-muted); margin-top: 4px;">Temp: <code style="background: var(--admin-bg); padding: 2px 6px; border-radius: 3px;"><?php echo sanitize($teacher['temp_password']); ?></code></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end;">
                                <a href="print-credentials.php?type=teacher&id=<?php echo $teacher['id']; ?>" target="_blank" class="btn btn-sm" style="background-color: var(--admin-primary); color: white;" title="Print Credentials Sheet">
                                    <i class="fa-solid fa-print"></i>
                                </a>
                                <button class="btn btn-sm" style="background-color: var(--admin-border); color: var(--admin-primary);" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($teacher)); ?>)" title="Edit Details">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <a href="teachers.php?reset_password=<?php echo $teacher['id']; ?>" class="btn btn-sm" style="background-color: var(--admin-accent); color: white;" onclick="return confirm('Reset this teacher\'s password?')" title="Reset Password">
                                    <i class="fa-solid fa-key"></i>
                                </a>
                                <a href="teachers.php?delete=<?php echo $teacher['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Permanently delete this teacher account?')" title="Delete Account">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- ADD MODAL -->
<div id="add-modal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fa-solid fa-chalkboard-user"></i> Add New Teacher Account</h3>
            <span class="modal-close" onclick="closeAddModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" action="teachers.php">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="add-name">Teacher Name</label>
                    <input type="text" id="add-name" name="name" class="form-control" required placeholder="Enter full name">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="add-email">Email Address</label>
                    <input type="email" id="add-email" name="email" class="form-control" placeholder="Enter email address">
                </div>
                <div class="form-group" style="margin-bottom: 25px;">
                    <label for="add-phone">Mobile Number</label>
                    <input type="text" id="add-phone" name="phone" class="form-control" placeholder="Enter mobile number">
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeAddModal()">Cancel</button>
                    <button type="submit" name="add_teacher" class="btn btn-primary">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT MODAL -->
<div id="edit-modal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fa-solid fa-user-pen"></i> Edit Teacher Account</h3>
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" action="teachers.php">
                <input type="hidden" id="edit-id" name="id">
                
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="edit-emp-id">Employee ID</label>
                    <input type="text" id="edit-emp-id" name="employee_id" class="form-control" required readonly style="background-color: var(--admin-border);">
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="edit-name">Teacher Name</label>
                    <input type="text" id="edit-name" name="name" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="edit-email">Email Address</label>
                    <input type="email" id="edit-email" name="email" class="form-control">
                </div>
                <div class="form-group" style="margin-bottom: 25px;">
                    <label for="edit-phone">Mobile Number</label>
                    <input type="text" id="edit-phone" name="phone" class="form-control">
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" name="edit_teacher" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    window.openModal('add-modal');
}
function closeAddModal() {
    window.closeModal('add-modal');
}
function openEditModal(teacher) {
    document.getElementById('edit-id').value = teacher.id;
    document.getElementById('edit-emp-id').value = teacher.employee_id;
    document.getElementById('edit-name').value = teacher.teacher_name;
    document.getElementById('edit-email').value = teacher.email || '';
    document.getElementById('edit-phone').value = teacher.phone || '';
    window.openModal('edit-modal');
}
function closeEditModal() {
    window.closeModal('edit-modal');
}
</script>

<style>
.btn-text {
    background: none;
    border: none;
    cursor: pointer;
    padding: 0;
    text-decoration: none;
}
.btn-text:hover {
    text-decoration: underline;
}
</style>
<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
