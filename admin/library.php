<?php
require_once 'includes/admin-header.php';

$error = '';

// Upload library item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_library'])) {
    $title = sanitize($_POST['title'] ?? '');
    $item_type = sanitize($_POST['item_type'] ?? 'pdf');
    $class = sanitize($_POST['class'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $external_url = sanitize($_POST['external_url'] ?? '');

    $file_path = null;

    if ($title === '') {
        $error = 'Title is required.';
    } else {
        if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf','jpg','jpeg','png','webp','doc','docx','ebook'];
            if (!in_array($ext, $allowed, true) && $item_type !== 'link') {
                $error = 'Invalid file type.';
            } else {
                $new = 'library_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $upload_dir = '../uploads/library/';
                if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                if (move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $new)) {
                    $file_path = 'uploads/library/' . $new;
                }
            }
        }

        if ($item_type === 'link' && $external_url === '') {
            $error = 'External URL required for link items.';
        }

        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO library_items (title, item_type, class, subject, file_path, external_url, uploaded_by_teacher_id) VALUES (?, ?, ?, ?, ?, ?, NULL)");
                $stmt->execute([$title, $item_type, $class ?: null, $subject ?: null, $file_path, $external_url ?: null]);
                $_SESSION['flash_success'] = 'Library item uploaded.';
                redirect('library.php');
            } catch (Exception $e) {
                $error = 'Failed to upload: ' . $e->getMessage();
            }
        }
    }
}

$items = [];
try {
    $items = $pdo->query("SELECT * FROM library_items ORDER BY created_at DESC LIMIT 100")->fetchAll();
} catch (Exception $e) {
    $error = 'Library module not available. Ensure schema.sql is imported.';
}
?>

<div style="margin-bottom: 30px;">
    <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Digital Library (Admin)</h2>
    <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Upload e-books/PDFs or add external links.</p>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo sanitize($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo sanitize($error); ?></div><?php endif; ?>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Upload Library Item</h2></div>
    <form method="POST" action="" enctype="multipart/form-data">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Type</label>
                <select name="item_type" class="form-control" required>
                    <option value="pdf">PDF</option>
                    <option value="ebook">E-book</option>
                    <option value="link">External Link</option>
                </select>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px;">
            <div class="form-group">
                <label>Class</label>
                <select name="class" class="form-control">
                    <option value="">-- All Classes --</option>
                    <?php foreach (get_class_names($pdo) as $cls): ?>
                        <option value="<?php echo sanitize($cls); ?>"><?php echo sanitize($cls); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" class="form-control" placeholder="Maths">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px;">
            <div class="form-group">
                <label>File (optional)</label>
                <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,image/*">
            </div>
            <div class="form-group">
                <label>External URL (optional for link)</label>
                <input type="url" name="external_url" class="form-control" placeholder="https://...">
            </div>
        </div>

        <div class="form-actions" style="margin-top: 18px;">
            <button type="submit" name="upload_library" class="btn btn-primary" style="padding: 12px 26px;">
                <i class="fa-solid fa-cloud-upload"></i> Upload
            </button>
        </div>
    </form>
</div>

<div class="admin-card">
    <div class="admin-card-header"><h2>Recent Items</h2></div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr><th>Title</th><th>Type</th><th>Class</th><th>Subject</th><th>Created</th></tr></thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?php echo sanitize($it['title']); ?></td>
                        <td><span class="badge badge-info"><?php echo sanitize($it['item_type']); ?></span></td>
                        <td><?php echo !empty($it['class']) ? sanitize($it['class']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?></td>
                        <td><?php echo !empty($it['subject']) ? sanitize($it['subject']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?></td>
                        <td><?php echo !empty($it['created_at']) ? sanitize($it['created_at']) : 'N/A'; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                    <tr><td colspan="5" style="text-align:center; color: var(--admin-text-muted); padding: 30px;">No items.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>

