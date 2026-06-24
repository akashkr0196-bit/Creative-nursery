<?php
require_once 'includes/admin-header.php';

$success = '';
$error = '';

// Load fee heads + class list for simple UI
$fee_heads = [];
try {
    $fee_heads = $pdo->query("SELECT * FROM fee_heads ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    $error = 'Fee Management is not available. Ensure schema.sql is imported (tables: fee_heads, fee_assignments, fee_payments).';
}

$students = [];
try {
    $students = $pdo->query("SELECT id, roll_no, name, class FROM students ORDER BY " . get_class_order_field('class') . ", roll_no ASC")->fetchAll();
} catch (Exception $e) {
    $error = $error ?: 'Fee Management is not available (students table missing/unreachable).';
}

// Handle assignment creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_fee'])) {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $fee_head_id = (int)($_POST['fee_head_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $due_date = sanitize($_POST['due_date'] ?? '');

    if ($student_id <= 0 || $fee_head_id <= 0 || $amount <= 0) {
        $error = 'Student, fee head, and amount are required.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO fee_assignments (student_id, fee_head_id, amount, due_date, status) VALUES (?, ?, ?, ?, 'due')");
            $stmt->execute([$student_id, $fee_head_id, $amount, $due_date ?: null]);
            $_SESSION['flash_success'] = 'Fee assigned successfully.';
            create_notification($pdo, 'New fee of ₹' . number_format($amount) . ' assigned to student.', 'fee', 'fees.php', 'admin');
            redirect('fees.php');
        } catch (Exception $e) {
            $error = 'Failed to assign fee: ' . $e->getMessage();
        }
    }
}

// Fetch assignments with joins
$assignments = [];
try {
    $stmt = $pdo->query("SELECT fa.id, s.roll_no, s.name AS student_name, s.class, fh.name AS fee_head, fa.amount, fa.due_date, fa.status, fa.created_at
                          FROM fee_assignments fa
                          JOIN students s ON s.id = fa.student_id
                          JOIN fee_heads fh ON fh.id = fa.fee_head_id
                          ORDER BY fa.created_at DESC");
    $assignments = $stmt->fetchAll();
} catch (Exception $e) {
    // handled by $error
}
?>

<div style="margin-bottom: 30px; display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Fee Management</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Assign fees and track payments. (Assign + payment can be extended.)</p>
    </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?php echo sanitize($success); ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo sanitize($error); ?></div><?php endif; ?>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Assign Fee</h2></div>
    <form method="POST" action="">
        <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap: 16px;">
            <div class="form-group">
                <label>Student</label>
                <select name="student_id" class="form-control" required>
                    <option value="">Select student</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?php echo (int)$s['id']; ?>"><?php echo sanitize($s['roll_no'] . ' - ' . $s['name'] . ' (' . $s['class'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Fee Head</label>
                <select name="fee_head_id" class="form-control" required>
                    <option value="">Select fee head</option>
                    <?php foreach ($fee_heads as $fh): ?>
                        <option value="<?php echo (int)$fh['id']; ?>"><?php echo sanitize($fh['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Amount</label>
                <input type="number" step="0.01" name="amount" class="form-control" placeholder="e.g. 2500" required>
            </div>
            <div class="form-group">
                <label>Due Date</label>
                <input type="date" name="due_date" class="form-control">
            </div>
        </div>

        <div class="form-actions" style="margin-top: 18px;">
            <button type="submit" name="assign_fee" class="btn btn-primary" style="padding: 12px 26px;">
                <i class="fa-solid fa-file-invoice-dollar"></i> Assign Fee
            </button>
        </div>
    </form>
</div>

<div class="admin-card">
    <div class="admin-card-header"><h2>Fee Assignments</h2></div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student</th>
                    <th>Class</th>
                    <th>Fee Head</th>
                    <th>Amount</th>
                    <th>Due Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($assignments)): ?>
                    <?php foreach ($assignments as $a): ?>
                        <tr>
                            <td><strong><?php echo sanitize($a['roll_no']); ?></strong></td>
                            <td><?php echo sanitize($a['student_name']); ?></td>
                            <td><span class="badge badge-info"><?php echo sanitize($a['class']); ?></span></td>
                            <td><?php echo sanitize($a['fee_head']); ?></td>
                            <td><?php echo sanitize($a['amount']); ?></td>
                            <td><?php echo !empty($a['due_date']) ? sanitize($a['due_date']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?></td>
                            <td style="text-align:center;">
                                <?php if ($a['status'] === 'paid'): ?>
                                    <span class="badge badge-success">Paid</span>
                                <?php elseif ($a['status'] === 'partial'): ?>
                                    <span class="badge badge-warning">Partial</span>
                                <?php elseif ($a['status'] === 'cancelled'): ?>
                                    <span class="badge badge-danger">Cancelled</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Due</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center; color: var(--admin-text-muted); padding: 30px;">No fee assignments found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>

