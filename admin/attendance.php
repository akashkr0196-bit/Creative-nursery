<?php
require_once 'includes/admin-header.php';

$success = '';
$error = '';

// Load students
$students = [];
try {
    $students = $pdo->query("SELECT id, roll_no, name, class, photo_path FROM students ORDER BY " . get_class_order_field('class') . ", roll_no ASC")->fetchAll();
} catch (Exception $e) {
    $error = 'Attendance module not available. Ensure schema.sql is imported.';
}

// Ensure a class list exists
$classes = get_class_names($pdo);

// Handle marking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $class = sanitize($_POST['class'] ?? '');
    $date = sanitize($_POST['date'] ?? '');

    if ($class === '' || $date === '') {
        $error = 'Class and date are required.';
    } else {
        $marked = 0;
        try {
            $teacher_id = (int)($_SESSION['admin_id'] ?? 0); // placeholder; can map to teacher later

            $stmt = $pdo->prepare("SELECT id FROM students WHERE class = ? AND roll_no = ? LIMIT 1");
            $upsert = $pdo->prepare("INSERT INTO attendance_records (student_id, class, date, status, marked_by_teacher_id) VALUES (?, ?, ?, ?, ?) 
                                      ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by_teacher_id = VALUES(marked_by_teacher_id), marked_at = CURRENT_TIMESTAMP");

            foreach ($_POST['status'] ?? [] as $student_id => $status) {
                $student_id_int = (int)$student_id;
                $status = sanitize($status);
                if (!in_array($status, ['present', 'absent', 'late'], true)) continue;
                $upsert->execute([$student_id_int, $class, $date, $status, $teacher_id]);
                $marked++;
            }

            $_SESSION['flash_success'] = 'Attendance marked successfully for ' . $date . ' (' . $class . ').';
            redirect('attendance.php');
        } catch (Exception $e) {
            $error = 'Failed to mark attendance: ' . $e->getMessage();
        }
    }
}

// Fetch existing records for filters
$filter_class = isset($_GET['class']) ? sanitize($_GET['class']) : '';
$filter_date = isset($_GET['date']) ? sanitize($_GET['date']) : '';
$records = [];
try {
    if ($filter_class !== '' && $filter_date !== '') {
        $stmt = $pdo->prepare("SELECT ar.*, s.roll_no, s.name FROM attendance_records ar JOIN students s ON s.id = ar.student_id WHERE ar.class = ? AND ar.date = ? ORDER BY s.roll_no ASC");
        $stmt->execute([$filter_class, $filter_date]);
        $records = $stmt->fetchAll();
    }
} catch (Exception $e) {
    // ignore
}
?>

<div style="margin-bottom: 30px;">
    <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Attendance</h2>
    <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Mark attendance by class and date.</p>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo sanitize($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
<?php endif; ?>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Mark Attendance</h2></div>

    <form method="POST" action="">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label>Class / Grade</label>
                <select name="class" class="form-control" required>
                    <option value="">Select class</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?php echo sanitize($c); ?>"><?php echo sanitize($c); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Date</label>
                <input type="date" name="date" class="form-control" required>
            </div>
        </div>

        <div style="margin-top: 18px;">
            <h3 style="margin:0 0 12px; font-size:1rem;">Student Status</h3>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Student</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // For simplicity, show all students; admin will choose class and only post matching statuses.
                        foreach ($students as $s):
                        ?>
                            <tr>
                                <td><strong><?php echo sanitize($s['roll_no']); ?></strong></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="<?php echo !empty($s['photo_path']) && file_exists('../' . $s['photo_path']) ? sanitize('../' . $s['photo_path']) : '../assets/images/default-avatar.png'; ?>" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; border: 1px solid var(--admin-border, #cbd5e1);" alt="Student Photo">
                                        <span><?php echo sanitize($s['name']); ?> <span class="badge badge-info"><?php echo sanitize($s['class']); ?></span></span>
                                    </div>
                                </td>
                                <td style="width: 240px;">
                                    <select name="status[<?php echo (int)$s['id']; ?>]" class="form-control">
                                        <option value="present">Present</option>
                                        <option value="late">Late</option>
                                        <option value="absent">Absent</option>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="form-actions" style="margin-top: 18px;">
            <button type="submit" name="mark_attendance" class="btn btn-primary" style="padding: 12px 26px;">
                <i class="fa-solid fa-check-double"></i> Save Attendance
            </button>
        </div>
    </form>
</div>

<?php require_once 'includes/admin-footer.php'; ?>

