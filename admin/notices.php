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

// Handle Add Notice Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_notice'])) {
    $title = sanitize($_POST['title']);
    $content = sanitize($_POST['content']);
    $is_pinned = isset($_POST['is_pinned']) ? (int)$_POST['is_pinned'] : 0;
    $file_path = null;

    if (empty($title) || empty($content)) {
        $error = "Title and Content are required fields.";
    } else {
        // Handle File Upload
        if (isset($_FILES['notice_file']) && $_FILES['notice_file']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['notice_file']['tmp_name'];
            $file_name = $_FILES['notice_file']['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

            if (in_array($file_ext, $allowed_exts)) {
                $upload_dir = '../uploads/notices/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $new_file_name = 'notice_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                $file_path = 'uploads/notices/' . $new_file_name;

                if (!move_uploaded_file($file_tmp, '../' . $file_path)) {
                    $file_path = null;
                    $error = "Failed to save the uploaded attachment.";
                }
            } else {
                $error = "Invalid attachment type. Only JPG, PNG, GIF, and PDF files are allowed.";
            }
        }

        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO notices (title, content, is_pinned, image_path) VALUES (?, ?, ?, ?)");
                $stmt->execute([$title, $content, $is_pinned, $file_path]);
                $_SESSION['flash_success'] = "Notice published successfully!";
                create_notification($pdo, "New notice published: $title", 'notice', 'notices.php', 'all');
                redirect('notices.php');
            } catch (PDOException $e) {
                $error = "Failed to add notice: " . $e->getMessage();
            }
        }
    }
}

// Handle Edit Notice Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_notice'])) {
    $id = (int)$_POST['id'];
    $title = sanitize($_POST['title']);
    $content = sanitize($_POST['content']);
    $is_pinned = isset($_POST['is_pinned']) ? (int)$_POST['is_pinned'] : 0;
    $remove_file = isset($_POST['remove_file']) ? (int)$_POST['remove_file'] : 0;

    if (empty($id) || empty($title) || empty($content)) {
        $error = "Title and Content are required fields.";
    } else {
        try {
            // Get current file path
            $current_stmt = $pdo->prepare("SELECT image_path FROM notices WHERE id = ?");
            $current_stmt->execute([$id]);
            $current_file = $current_stmt->fetchColumn();
            $file_path = $current_file;

            // Handle file removal
            if ($remove_file && !empty($current_file)) {
                if (file_exists('../' . $current_file)) {
                    unlink('../' . $current_file);
                }
                $file_path = null;
            }

            // Handle New File Upload
            if (isset($_FILES['notice_file']) && $_FILES['notice_file']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['notice_file']['tmp_name'];
                $file_name = $_FILES['notice_file']['name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

                if (in_array($file_ext, $allowed_exts)) {
                    $upload_dir = '../uploads/notices/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    $new_file_name = 'notice_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                    $new_file_path = 'uploads/notices/' . $new_file_name;

                    if (move_uploaded_file($file_tmp, '../' . $new_file_path)) {
                        // Delete old file if exists
                        if (!empty($current_file) && file_exists('../' . $current_file)) {
                            unlink('../' . $current_file);
                        }
                        $file_path = $new_file_path;
                    } else {
                        $error = "Failed to save the new attachment.";
                    }
                } else {
                    $error = "Invalid attachment type. Only JPG, PNG, GIF, and PDF files are allowed.";
                }
            }

            if (empty($error)) {
                $stmt = $pdo->prepare("UPDATE notices SET title = ?, content = ?, is_pinned = ?, image_path = ? WHERE id = ?");
                $stmt->execute([$title, $content, $is_pinned, $file_path, $id]);
                $_SESSION['flash_success'] = "Notice updated successfully!";
                redirect('notices.php');
            }
        } catch (PDOException $e) {
            $error = "Failed to update notice: " . $e->getMessage();
        }
    }
}

// Handle Delete Notice Request
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        // Fetch notice to get file path
        $notice_stmt = $pdo->prepare("SELECT image_path FROM notices WHERE id = ?");
        $notice_stmt->execute([$delete_id]);
        $notice_file = $notice_stmt->fetchColumn();

        // Delete notice row
        $stmt = $pdo->prepare("DELETE FROM notices WHERE id = ?");
        $stmt->execute([$delete_id]);

        // Delete file if exists
        if (!empty($notice_file) && file_exists('../' . $notice_file)) {
            unlink('../' . $notice_file);
        }

        $_SESSION['flash_success'] = "Notice deleted successfully!";
        redirect('notices.php');
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Failed to delete notice.";
        redirect('notices.php');
    }
}

// Fetch all notices
$all_notices_stmt = $pdo->query("SELECT * FROM notices ORDER BY is_pinned DESC, created_at DESC");
$notices = $all_notices_stmt->fetchAll();
?>

<!-- Header Section with Add Button -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Manage Notices & Announcements</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Publish, modify, and manage circular updates shown on the home page notice board.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addNoticeModal')">
        <i class="fa-solid fa-plus"></i> Add New Notice
    </button>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Notices List Card -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th>Notice Details</th>
                    <th style="width: 150px;">Attachment</th>
                    <th style="width: 120px;">Pinned</th>
                    <th style="width: 150px;">Date Created</th>
                    <th style="width: 180px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($notices)): ?>
                    <?php foreach ($notices as $notice): ?>
                        <tr>
                            <td>#<?php echo $notice['id']; ?></td>
                            <td>
                                <strong><?php echo sanitize($notice['title']); ?></strong><br>
                                <span style="font-size: 0.85rem; color: var(--admin-text-muted); display: block; margin-top: 4px; max-width: 450px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?php echo sanitize($notice['content']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($notice['image_path'])): ?>
                                    <?php 
                                    $ext = strtolower(pathinfo($notice['image_path'], PATHINFO_EXTENSION));
                                    if ($ext === 'pdf'): ?>
                                        <a href="../<?php echo $notice['image_path']; ?>" target="_blank" style="color: #ef4444; font-weight: bold; display: inline-flex; align-items: center; gap: 5px;">
                                            <i class="fa-solid fa-file-pdf" style="font-size: 1.15rem;"></i> PDF Document
                                        </a>
                                    <?php else: ?>
                                        <a href="../<?php echo $notice['image_path']; ?>" target="_blank" style="color: var(--admin-info); font-weight: bold; display: inline-flex; align-items: center; gap: 5px;">
                                            <i class="fa-solid fa-image" style="font-size: 1.15rem;"></i> Image File
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-muted); font-style: italic;">No attachment</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($notice['is_pinned']): ?>
                                    <span class="badge badge-success"><i class="fa-solid fa-thumbtack"></i> Pinned</span>
                                <?php else: ?>
                                    <span class="badge badge-info">Standard</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($notice['created_at'])); ?></td>
                            <td style="text-align: center;">
                                <button class="btn btn-accent btn-sm" onclick="editNoticeWithFile(<?php echo $notice['id']; ?>, '<?php echo addslashes(sanitize($notice['title'])); ?>', '<?php echo addslashes(sanitize($notice['content'])); ?>', <?php echo $notice['is_pinned']; ?>, '<?php echo $notice['image_path'] ? $notice['image_path'] : ''; ?>')">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </button>
                                <a href="notices.php?delete=<?php echo $notice['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('Are you sure you want to delete this notice?');">
                                    <i class="fa-solid fa-trash-can"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--admin-text-muted); padding: 30px;">
                            No announcements posted yet. Click "Add New Notice" to create one.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ================= ADD NOTICE MODAL ================= -->
<div class="modal" id="addNoticeModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Post New Announcement</h3>
            <span class="modal-close" onclick="closeModal('addNoticeModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Notice Title</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="Enter notice heading" required>
                </div>
                <div class="form-group">
                    <label for="content">Notice Content</label>
                    <textarea id="content" name="content" class="form-control" rows="5" placeholder="Enter detailed notice details here..." required></textarea>
                </div>
                <div class="form-group">
                    <label for="notice_file">Attach Image or PDF (Optional)</label>
                    <input type="file" id="notice_file" name="notice_file" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
                    <span style="font-size: 0.8rem; color: var(--admin-text-muted); display: block; margin-top: 5px;">
                        Allowed formats: JPG, PNG, GIF, PDF. Max size: 5MB.
                    </span>
                </div>
                <div class="form-group">
                    <label for="is_pinned">Priority Pinning</label>
                    <select id="is_pinned" name="is_pinned" class="form-control">
                        <option value="0">Standard Notice</option>
                        <option value="1">Pin to top of Noticeboard</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeModal('addNoticeModal')">Cancel</button>
                    <button type="submit" name="add_notice" class="btn btn-primary">Publish Notice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= EDIT NOTICE MODAL ================= -->
<div class="modal" id="editNoticeModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Announcement</h3>
            <span class="modal-close" onclick="closeModal('editNoticeModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form action="" method="POST" id="editNoticeForm" enctype="multipart/form-data">
                <input type="hidden" name="id">
                <div class="form-group">
                    <label for="edit-title">Notice Title</label>
                    <input type="text" id="edit-title" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit-content">Notice Content</label>
                    <textarea id="edit-content" name="content" class="form-control" rows="5" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Current Attachment</label>
                    <div id="edit-current-attachment" style="margin-bottom: 10px; font-size: 0.9rem;"></div>
                    <div id="remove-file-checkbox-container" style="display: none; margin-bottom: 12px;">
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="remove_file" value="1"> Remove current attachment
                        </label>
                    </div>
                    
                    <label for="edit-notice-file">Upload New Attachment (Replaces current)</label>
                    <input type="file" id="edit-notice-file" name="notice_file" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
                </div>

                <div class="form-group">
                    <label for="edit-pinned">Priority Pinning</label>
                    <select id="edit-pinned" name="is_pinned" class="form-control">
                        <option value="0">Standard Notice</option>
                        <option value="1">Pin to top of Noticeboard</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeModal('editNoticeModal')">Cancel</button>
                    <button type="submit" name="edit_notice" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Custom Javascript wrapper to populate current attachment data in edit modal
function editNoticeWithFile(id, title, content, isPinned, filePath) {
    const form = document.getElementById('editNoticeForm');
    if (form) {
        form.querySelector('[name="id"]').value = id;
        form.querySelector('[name="title"]').value = title;
        form.querySelector('[name="content"]').value = content;
        form.querySelector('[name="is_pinned"]').value = isPinned;

        // Reset check box
        const removeCheckbox = form.querySelector('[name="remove_file"]');
        if (removeCheckbox) removeCheckbox.checked = false;

        const attachmentContainer = document.getElementById('edit-current-attachment');
        const removeContainer = document.getElementById('remove-file-checkbox-container');

        if (filePath && filePath !== "") {
            const ext = filePath.split('.').pop().toLowerCase();
            let linkHtml = "";
            if (ext === 'pdf') {
                linkHtml = `<a href="../${filePath}" target="_blank" style="color: #ef4444; font-weight: bold;"><i class="fa-solid fa-file-pdf"></i> View Current PDF</a>`;
            } else {
                linkHtml = `<a href="../${filePath}" target="_blank" style="color: var(--admin-info); font-weight: bold;"><i class="fa-solid fa-image"></i> View Current Image</a>`;
            }
            attachmentContainer.innerHTML = linkHtml;
            removeContainer.style.display = 'block';
        } else {
            attachmentContainer.innerHTML = `<span style="color: var(--admin-text-muted); font-style: italic;">None</span>`;
            removeContainer.style.display = 'none';
        }

        openModal('editNoticeModal');
    }
}
</script>

<!-- Automatic open modal shortcut from shortcuts on dashboard -->
<?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            openModal('addNoticeModal');
        });
    </script>
<?php endif; ?>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
