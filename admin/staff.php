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

// Handle Add Staff Member Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $name = sanitize($_POST['name']);
    $designation = sanitize($_POST['designation']);
    $qualification = sanitize($_POST['qualification']);
    $display_order = (int)$_POST['display_order'];

    // File Upload handling
    $image = $_FILES['image'];
    $image_path = '';

    if (empty($name) || empty($designation) || empty($qualification)) {
        $error = "All textual fields are required.";
    } elseif ($image['error'] !== UPLOAD_ERR_OK) {
        $error = "Please upload a staff profile image.";
    } else {
        // Validate image type
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        $file_name = $image['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_exts)) {
            $error = "Invalid image type. Only JPG, JPEG, PNG, and WEBP formats are allowed.";
        } else {
            // Generate unique filename
            $new_filename = 'staff_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
            
            // Upload directory relative to admin/ is '../uploads/staff/'
            $upload_dir = '../uploads/staff/';
            $target_file = $upload_dir . $new_filename;

            if (move_uploaded_file($image['tmp_name'], $target_file)) {
                // Save path relative to root: 'uploads/staff/filename.ext'
                $image_path = 'uploads/staff/' . $new_filename;

                try {
                    $stmt = $pdo->prepare("INSERT INTO staff (name, designation, qualification, image_path, display_order) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $designation, $qualification, $image_path, $display_order]);
                    $_SESSION['flash_success'] = "Staff member added successfully!";
                    redirect('staff.php');
                } catch (PDOException $e) {
                    // Clean up uploaded file if DB fails
                    unlink($target_file);
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Failed to upload profile image.";
            }
        }
    }
}

// Handle Edit Staff Member Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_staff'])) {
    $id = (int)$_POST['id'];
    $name = sanitize($_POST['name']);
    $designation = sanitize($_POST['designation']);
    $qualification = sanitize($_POST['qualification']);
    $display_order = (int)$_POST['display_order'];

    if (empty($id) || empty($name) || empty($designation) || empty($qualification)) {
        $error = "All textual fields are required.";
    } else {
        try {
            // Retrieve current image path first
            $stmt = $pdo->prepare("SELECT image_path FROM staff WHERE id = ?");
            $stmt->execute([$id]);
            $current_staff = $stmt->fetch();
            $image_path = $current_staff['image_path'];

            // Handle optional new image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $image = $_FILES['image'];
                $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
                $file_ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));

                if (in_array($file_ext, $allowed_exts)) {
                    $new_filename = 'staff_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                    $upload_dir = '../uploads/staff/';
                    $target_file = $upload_dir . $new_filename;

                    if (move_uploaded_file($image['tmp_name'], $target_file)) {
                        // Delete old image if exists
                        if (!empty($image_path) && file_exists('../' . $image_path)) {
                            unlink('../' . $image_path);
                        }
                        $image_path = 'uploads/staff/' . $new_filename;
                    }
                }
            }

            // Update database record
            $stmt = $pdo->prepare("UPDATE staff SET name = ?, designation = ?, qualification = ?, image_path = ?, display_order = ? WHERE id = ?");
            $stmt->execute([$name, $designation, $qualification, $image_path, $display_order, $id]);
            $_SESSION['flash_success'] = "Staff member updated successfully!";
            redirect('staff.php');
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Handle Delete Staff Member Request
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        // Fetch image path to delete file from directory
        $stmt = $pdo->prepare("SELECT image_path FROM staff WHERE id = ?");
        $stmt->execute([$delete_id]);
        $member = $stmt->fetch();

        if ($member) {
            // Delete image file
            if (!empty($member['image_path']) && file_exists('../' . $member['image_path'])) {
                unlink('../' . $member['image_path']);
            }

            // Delete database row
            $del_stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
            $del_stmt->execute([$delete_id]);
            $_SESSION['flash_success'] = "Staff member removed successfully!";
        } else {
            $_SESSION['flash_error'] = "Staff record not found.";
        }
        redirect('staff.php');
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Failed to remove staff record.";
        redirect('staff.php');
    }
}

// Fetch all staff members
$all_staff_stmt = $pdo->query("SELECT * FROM staff ORDER BY display_order ASC, name ASC");
$staff = $all_staff_stmt->fetchAll();
?>

<!-- Header Title Panel -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Manage Faculty Directory</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Manage listings, teacher profiles, qualifications, and sorting layouts for the public About Us page.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addStaffModal')">
        <i class="fa-solid fa-user-plus"></i> Add Faculty Member
    </button>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Staff List Card -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 100px;">Photo</th>
                    <th>Teacher Name</th>
                    <th>Designation</th>
                    <th>Qualifications</th>
                    <th style="width: 120px; text-align: center;">Sort Order</th>
                    <th style="width: 180px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($staff)): ?>
                    <?php foreach ($staff as $member): ?>
                        <tr>
                            <td>
                                <img src="../<?php echo sanitize($member['image_path']); ?>" alt="<?php echo sanitize($member['name']); ?>" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 2px solid var(--admin-accent);">
                            </td>
                            <td><strong><?php echo sanitize($member['name']); ?></strong></td>
                            <td><span class="badge badge-info"><?php echo sanitize($member['designation']); ?></span></td>
                            <td><?php echo sanitize($member['qualification']); ?></td>
                            <td style="text-align: center;"><strong><?php echo $member['display_order']; ?></strong></td>
                            <td style="text-align: center;">
                                <button class="btn btn-accent btn-sm" onclick="editStaff(<?php echo $member['id']; ?>, '<?php echo addslashes(sanitize($member['name'])); ?>', '<?php echo addslashes(sanitize($member['designation'])); ?>', '<?php echo addslashes(sanitize($member['qualification'])); ?>', '<?php echo $member['image_path']; ?>')">
                                    <i class="fa-solid fa-user-pen"></i> Edit
                                </button>
                                <a href="staff.php?delete=<?php echo $member['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('Are you sure you want to remove this staff member? This deletes their uploaded photo.');">
                                    <i class="fa-solid fa-trash-can"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--admin-text-muted); padding: 30px;">
                            No staff profiles registered yet. Click "Add Faculty Member" to register one.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ================= ADD STAFF MODAL ================= -->
<div class="modal" id="addStaffModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add Faculty Profile</h3>
            <span class="modal-close" onclick="closeModal('addStaffModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Teacher Name</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="Dr. / Mr. / Ms. Full Name" required>
                </div>
                <div class="form-group">
                    <label for="designation">Designation</label>
                    <input type="text" id="designation" name="designation" class="form-control" placeholder="e.g. Maths Head, English Teacher" required>
                </div>
                <div class="form-group">
                    <label for="qualification">Qualifications</label>
                    <input type="text" id="qualification" name="qualification" class="form-control" placeholder="e.g. M.Sc in Mathematics, B.Ed" required>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 20px;">
                    <div>
                        <label for="image">Profile Photo</label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*" onchange="previewImage(this, 'add-staff-preview')" required>
                    </div>
                    <div>
                        <label for="display_order">Sort Order</label>
                        <input type="number" id="display_order" name="display_order" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <img id="add-staff-preview" class="image-preview" src="" alt="Live Preview">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeModal('addStaffModal')">Cancel</button>
                    <button type="submit" name="add_staff" class="btn btn-primary">Save Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT STAFF MODAL ================= -->
<div class="modal" id="editStaffModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Faculty Profile</h3>
            <span class="modal-close" onclick="closeModal('editStaffModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form action="" method="POST" id="editStaffForm" enctype="multipart/form-data">
                <input type="hidden" name="id">
                <div class="form-group">
                    <label for="edit-name">Teacher Name</label>
                    <input type="text" id="edit-name" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit-designation">Designation</label>
                    <input type="text" id="edit-designation" name="designation" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit-qualification">Qualifications</label>
                    <input type="text" id="edit-qualification" name="qualification" class="form-control" required>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 20px;">
                    <div>
                        <label for="edit-image">Profile Photo (Optional)</label>
                        <input type="file" id="edit-image" name="image" class="form-control" accept="image/*" onchange="previewImage(this, 'edit-staff-preview')">
                    </div>
                    <div>
                        <label for="edit-order">Sort Order</label>
                        <input type="number" id="edit-order" name="display_order" class="form-control" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <img id="edit-staff-preview" class="image-preview" src="" alt="Live Preview">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeModal('editStaffModal')">Cancel</button>
                    <button type="submit" name="edit_staff" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Automatic open modal shortcut from shortcuts on dashboard -->
<?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            openModal('addStaffModal');
        });
    </script>
<?php endif; ?>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
