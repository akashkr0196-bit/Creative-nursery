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

// Handle Mark as Replied POST action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_reply'])) {
    $id = (int)$_POST['id'];
    try {
        $stmt = $pdo->prepare("UPDATE enquiries SET status = 'replied' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = "Enquiry marked as Replied.";
        redirect("enquiries.php?id=" . $id);
    } catch (PDOException $e) {
        $error = "Failed to update status.";
    }
}

// Handle Delete Enquiry Request
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM enquiries WHERE id = ?");
        $stmt->execute([$delete_id]);
        $_SESSION['flash_success'] = "Enquiry deleted successfully!";
        redirect('enquiries.php');
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Failed to delete enquiry.";
        redirect('enquiries.php');
    }
}

// Check if a specific enquiry is selected
$selected_enquiry = null;
if (isset($_GET['id'])) {
    $enq_id = (int)$_GET['id'];
    
    // Fetch Selected Enquiry
    $select_stmt = $pdo->prepare("SELECT * FROM enquiries WHERE id = ?");
    $select_stmt->execute([$enq_id]);
    $selected_enquiry = $select_stmt->fetch();
    
    if ($selected_enquiry) {
        // If the selected enquiry is unread, mark it as read immediately
        if ($selected_enquiry['status'] === 'unread') {
            $update_stmt = $pdo->prepare("UPDATE enquiries SET status = 'read' WHERE id = ?");
            $update_stmt->execute([$enq_id]);
            
            // Update local variable status so badge renders correctly on current load
            $selected_enquiry['status'] = 'read';
        }
    }
}

// Fetch all enquiries
$all_stmt = $pdo->query("SELECT * FROM enquiries ORDER BY created_at DESC");
$enquiries = $all_stmt->fetchAll();
?>

<!-- Title Area -->
<div style="margin-bottom: 30px;">
    <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Manage Enquiries</h2>
    <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Review admissions requests, contact feedback, and details submitted by website visitors.</p>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Main Row Layout -->
<div class="dashboard-row">
    <!-- Left panel: List of Enquiries -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>Enquiry Submissions</h2>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Sender</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($enquiries)): ?>
                        <?php foreach ($enquiries as $enq): ?>
                            <tr style="<?php echo ($selected_enquiry && $selected_enquiry['id'] === $enq['id']) ? 'background-color: rgba(201, 158, 16, 0.05); border-left: 3px solid var(--admin-accent);' : ''; ?>">
                                <td>
                                    <strong><?php echo sanitize($enq['name']); ?></strong><br>
                                    <span style="font-size: 0.8rem; color: var(--admin-text-muted);"><?php echo date('M d, Y', strtotime($enq['created_at'])); ?></span>
                                </td>
                                <td style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?php echo sanitize($enq['subject']); ?>
                                </td>
                                <td>
                                    <?php if ($enq['status'] === 'unread'): ?>
                                        <span class="badge badge-warning">Unread</span>
                                    <?php elseif ($enq['status'] === 'read'): ?>
                                        <span class="badge badge-info">Read</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Replied</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <a href="enquiries.php?id=<?php echo $enq['id']; ?>" class="btn btn-accent btn-sm">
                                        <i class="fa-solid fa-envelope-open"></i> Open
                                    </a>
                                    <a href="enquiries.php?delete=<?php echo $enq['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('Are you sure you want to delete this enquiry?');" title="Delete">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--admin-text-muted); padding: 30px;">
                                No enquiries received yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right panel: Detailed Enquiry View -->
    <div class="admin-card" style="align-self: start;">
        <div class="admin-card-header">
            <h2>Enquiry details</h2>
        </div>

        <?php if ($selected_enquiry): ?>
            <div style="background-color: var(--admin-bg); padding: 20px; border-radius: var(--radius-md); border: 1px solid var(--admin-border); margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h3 style="font-family: var(--font-heading); color: var(--admin-primary); font-size: 1.25rem; margin-bottom: 5px;">
                            <?php echo sanitize($selected_enquiry['subject']); ?>
                        </h3>
                        <p style="font-size: 0.85rem; color: var(--admin-text-muted);">
                            <i class="fa-solid fa-clock"></i> Received on: <?php echo date('M d, Y - h:i A', strtotime($selected_enquiry['created_at'])); ?>
                        </p>
                    </div>
                    <div>
                        <?php if ($selected_enquiry['status'] === 'read'): ?>
                            <span class="badge badge-info">Opened & Read</span>
                        <?php elseif ($selected_enquiry['status'] === 'replied'): ?>
                            <span class="badge badge-success">Replied</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="border-top: 1px solid var(--admin-border); padding-top: 15px; margin-bottom: 15px;">
                    <p style="font-size: 0.95rem; margin-bottom: 6px;"><strong>Sender Name:</strong> <?php echo sanitize($selected_enquiry['name']); ?></p>
                    <p style="font-size: 0.95rem; margin-bottom: 6px;"><strong>Email:</strong> <a href="mailto:<?php echo sanitize($selected_enquiry['email']); ?>" style="color: var(--admin-info); text-decoration: underline;"><?php echo sanitize($selected_enquiry['email']); ?></a></p>
                    <p style="font-size: 0.95rem;"><strong>Phone Number:</strong> <a href="tel:<?php echo sanitize($selected_enquiry['phone']); ?>" style="color: var(--admin-primary);"><?php echo sanitize($selected_enquiry['phone']); ?></a></p>
                </div>

                <div style="border-top: 1px solid var(--admin-border); padding-top: 15px; background-color: var(--admin-card-bg); padding: 15px; border-radius: var(--radius-sm); border: 1px solid var(--admin-border);">
                    <strong style="font-size: 0.9rem; color: var(--admin-text-muted); display: block; margin-bottom: 8px; text-transform: uppercase;">Message details:</strong>
                    <p style="font-size: 0.95rem; line-height: 1.6; white-space: pre-wrap;"><?php echo sanitize($selected_enquiry['message']); ?></p>
                </div>
            </div>

            <!-- Action buttons for selected enquiry -->
            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <a href="mailto:<?php echo sanitize($selected_enquiry['email']); ?>?subject=RE: <?php echo rawurlencode($selected_enquiry['subject']); ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-reply"></i> Reply via Email
                </a>
                
                <?php if ($selected_enquiry['status'] !== 'replied'): ?>
                    <form action="" method="POST" style="display: inline-block;">
                        <input type="hidden" name="id" value="<?php echo $selected_enquiry['id']; ?>">
                        <button type="submit" name="action_reply" class="btn btn-accent" style="color: var(--admin-sidebar-bg);">
                            <i class="fa-solid fa-circle-check"></i> Mark as Replied
                        </button>
                    </form>
                <?php endif; ?>
                
                <a href="enquiries.php?delete=<?php echo $selected_enquiry['id']; ?>" class="btn btn-danger" onclick="return confirmDelete('Are you sure you want to delete this enquiry?');">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </a>
            </div>
        <?php else: ?>
            <div style="text-align: center; color: var(--admin-text-muted); padding: 50px 20px;">
                <i class="fa-solid fa-envelope-open" style="font-size: 3rem; color: var(--admin-border); margin-bottom: 15px; display: block;"></i>
                Select an enquiry from the left list to view message content, mark status, and respond.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
