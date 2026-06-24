<?php
// Include admin header layout (securities verified here)
require_once 'includes/admin-header.php';

// Fetch stats counts
$notices_count = $pdo->query("SELECT COUNT(*) FROM notices")->fetchColumn();
$staff_count = $pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn();
$students_count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$gallery_count = $pdo->query("SELECT COUNT(*) FROM gallery")->fetchColumn();
$enquiries_count_pending = $pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'unread'")->fetchColumn();
$admissions_count_pending = $pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'pending'")->fetchColumn();

// Fetch recent 5 enquiries
$recent_enquiries_stmt = $pdo->query("SELECT * FROM enquiries ORDER BY created_at DESC LIMIT 5");
$recent_enquiries = $recent_enquiries_stmt->fetchAll();
?>

<!-- Title Area -->
<div style="margin-bottom: 30px;">
    <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Dashboard Overview</h2>
    <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Quick summary metrics and administrative notifications.</p>
</div>

<!-- Stat Cards Grid -->
<section class="stats-grid">
    <!-- Notices Card -->
    <div class="stat-card">
        <div class="stat-card-info">
            <h3>Notices & News</h3>
            <p><span class="counter-value" data-counter="<?php echo $notices_count; ?>">0</span></p>
        </div>
        <div class="stat-card-icon blue">
            <i class="fa-solid fa-bullhorn"></i>
        </div>
    </div>
    <!-- Staff Card -->
    <div class="stat-card">
        <div class="stat-card-info">
            <h3>Faculty Members</h3>
            <p><span class="counter-value" data-counter="<?php echo $staff_count; ?>">0</span></p>
        </div>
        <div class="stat-card-icon yellow">
            <i class="fa-solid fa-chalkboard-user"></i>
        </div>
    </div>
    <!-- Students Card -->
    <div class="stat-card">
        <div class="stat-card-info">
            <h3>Registered Students</h3>
            <p><span class="counter-value" data-counter="<?php echo $students_count; ?>">0</span></p>
        </div>
        <div class="stat-card-icon blue" style="background-color: rgba(56, 189, 248, 0.1); color: var(--accent-color);">
            <i class="fa-solid fa-graduation-cap"></i>
        </div>
    </div>
    <!-- Pending Admissions Card -->
    <div class="stat-card">
        <div class="stat-card-info">
            <h3>Pending Admissions</h3>
            <p><span class="counter-value" data-counter="<?php echo $admissions_count_pending; ?>">0</span></p>
        </div>
        <div class="stat-card-icon yellow">
            <i class="fa-solid fa-file-signature"></i>
        </div>
    </div>
    <!-- Gallery Card -->
    <div class="stat-card">
        <div class="stat-card-info">
            <h3>Gallery Photos</h3>
            <p><span class="counter-value" data-counter="<?php echo $gallery_count; ?>">0</span></p>
        </div>
        <div class="stat-card-icon green">
            <i class="fa-solid fa-images"></i>
        </div>
    </div>
    <!-- Enquiries Card -->
    <div class="stat-card">
        <div class="stat-card-info">
            <h3>Unread Enquiries</h3>
            <p><span class="counter-value" data-counter="<?php echo $enquiries_count_pending; ?>">0</span></p>
        </div>
        <div class="stat-card-icon red">
            <i class="fa-solid fa-envelope-open-text"></i>
        </div>
    </div>
</section>

<!-- Dashboard Main content grid (Split row) -->
<div class="dashboard-row">
    <!-- Left column: Recent Enquiries -->
    <div class="admin-card" style="margin-bottom: 0;">
        <div class="admin-card-header">
            <h2>Recent Admissions & Contact Enquiries</h2>
            <a href="enquiries.php" class="btn btn-primary btn-sm">View All Enquiries</a>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Sender Name</th>
                        <th>Subject</th>
                        <th>Date Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_enquiries)): ?>
                        <?php foreach ($recent_enquiries as $enq): ?>
                            <tr>
                                <td>
                                    <strong><?php echo sanitize($enq['name']); ?></strong><br>
                                    <span style="font-size: 0.8rem; color: var(--admin-text-muted);"><?php echo sanitize($enq['email']); ?></span>
                                </td>
                                <td><?php echo sanitize($enq['subject']); ?></td>
                                <td><?php echo date('M d, Y - h:i A', strtotime($enq['created_at'])); ?></td>
                                <td>
                                    <?php if ($enq['status'] === 'unread'): ?>
                                        <span class="badge badge-warning">Unread</span>
                                    <?php elseif ($enq['status'] === 'read'): ?>
                                        <span class="badge badge-info">Read</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Replied</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="enquiries.php?id=<?php echo $enq['id']; ?>" class="btn btn-accent btn-sm">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--admin-text-muted); padding: 30px;">
                                <i class="fa-solid fa-circle-info" style="font-size: 1.5rem; margin-bottom: 10px;"></i><br>
                                No inquiries received yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right column: Administrative Quick Actions -->
    <div class="admin-card" style="margin-bottom: 0; align-self: start;">
        <div class="admin-card-header">
            <h2>Quick Shortcuts</h2>
        </div>
        
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <a href="notices.php?action=add" class="btn btn-primary" style="display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 12px;">
                <i class="fa-solid fa-plus"></i> Post New Circular Notice
            </a>
            <a href="staff.php?action=add" class="btn btn-accent" style="display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 12px; color: var(--admin-sidebar-bg);">
                <i class="fa-solid fa-user-plus"></i> Add Faculty Teacher
            </a>
            <a href="students.php" class="btn btn-primary" style="display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 12px; background-color: var(--admin-info);">
                <i class="fa-solid fa-graduation-cap"></i> Register New Student
            </a>
            <a href="admissions.php" class="btn btn-primary" style="display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 12px; background-color: var(--admin-accent); color: var(--admin-sidebar-bg);">
                <i class="fa-solid fa-file-signature"></i> Review Pending Admissions
            </a>
            <a href="gallery.php?action=add" class="btn btn-primary" style="display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 12px; background-color: var(--admin-success);">
                <i class="fa-solid fa-file-image"></i> Upload Gallery Image
            </a>
            <a href="settings.php" class="btn btn-primary" style="display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 12px; background-color: var(--admin-sidebar-hover);">
                <i class="fa-solid fa-gear"></i> Edit School Info Settings
            </a>
        </div>
    </div>
</div>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
