<?php
require_once 'includes/admin-header.php';

$error = '';

// Load homework and students
$classes = get_class_names($pdo);

$homeworks = [];
try {
    $homeworks = $pdo->query("SELECT h.*, COUNT(hs.id) AS submission_count
                               FROM homework h
                               LEFT JOIN homework_submissions hs ON hs.homework_id = h.id
                               GROUP BY h.id
                               ORDER BY h.created_at DESC")->fetchAll();
} catch (Exception $e) {
    $error = 'Homework/Notices module not available. Ensure schema.sql is imported.';
}

// Create homework (and notices can reuse this table or notices table; keeping homework-only now)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_homework'])) {
    $class = sanitize($_POST['class'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $due_date = sanitize($_POST['due_date'] ?? '');

    if ($class === '' || $subject === '' || $title === '') {
        $error = 'Class, subject, and title are required.';
    } else {
        $attachment_path = null;
        // optional attachment
        if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg','jpeg','png','pdf','doc','docx','webp'];
            $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed, true)) {
                $new = 'homework_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $upload_dir = '../uploads/homework/';
                if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $new)) {
                    $attachment_path = 'uploads/homework/' . $new;
                }
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO homework (class, subject, title, description, assigned_by_teacher_id, due_date, attachment_path) VALUES (?, ?, ?, ?, NULL, ?, ?)");
            $stmt->execute([$class, $subject, $title, $description ?: null, $due_date ?: null, $attachment_path]);
            $_SESSION['flash_success'] = 'Homework posted successfully.';
            create_notification($pdo, "New homework assigned: $title ($subject) for $class", 'homework', 'homework.php', 'admin');
            redirect('homework.php');
        } catch (Exception $e) {
            $error = 'Failed to post homework: ' . $e->getMessage();
        }
    }
}
?>

<div style="margin-bottom: 30px;">
    <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Homework & Notices</h2>
    <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Post homework and manage submissions.</p>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo sanitize($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo sanitize($error); ?></div><?php endif; ?>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Post Homework</h2></div>
    <form method="POST" action="" enctype="multipart/form-data">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
            <div class="form-group">
                <label>Class</label>
                <select name="class" class="form-control" required>
                    <option value="">Select class</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?php echo sanitize($c); ?>"><?php echo sanitize($c); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" class="form-control" placeholder="Maths, English..." required>
            </div>
        </div>
        <div class="form-group" style="margin-top: 16px;">
            <label>Title</label>
            <input type="text" name="title" class="form-control" required>
        </div>
        <div class="form-group" style="margin-top: 16px;">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="4"></textarea>
        </div>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-top: 16px;">
            <div class="form-group">
                <label>Due Date</label>
                <input type="date" name="due_date" class="form-control">
            </div>
            <div class="form-group">
                <label>Attachment (optional)</label>
                <input type="file" name="attachment" class="form-control" accept="image/*,.pdf,.doc,.docx">
            </div>
        </div>

        <div class="form-actions" style="margin-top: 18px;">
            <button type="submit" name="create_homework" class="btn btn-primary" style="padding: 12px 26px;">
                <i class="fa-solid fa-upload"></i> Post Homework
            </button>
        </div>
    </form>
</div>

<div class="admin-card">
    <div class="admin-card-header"><h2>Posted Homework</h2></div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Class</th>
                    <th>Subject</th>
                    <th>Title</th>
                    <th>Due</th>
                    <th>Submissions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($homeworks as $h): ?>
                    <tr>
                        <td><span class="badge badge-info"><?php echo sanitize($h['class']); ?></span></td>
                        <td><?php echo sanitize($h['subject']); ?></td>
                        <td><?php echo sanitize($h['title']); ?></td>
                        <td><?php echo !empty($h['due_date']) ? sanitize($h['due_date']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?></td>
                        <td style="text-align:center;">
                            <span class="badge"><?php echo (int)$h['submission_count']; ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($homeworks)): ?>
                    <tr><td colspan="5" style="text-align:center; color: var(--admin-text-muted); padding: 30px;">No homework posted yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>

