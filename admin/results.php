<?php
require_once 'includes/admin-header.php';

$success = '';
$error = '';

// Fetch exams
$exams = [];
try {
    $exams = $pdo->query("SELECT * FROM exams ORDER BY exam_date DESC, id DESC")->fetchAll();
} catch (Exception $e) {
    $error = 'Result module not available. Ensure schema.sql is imported.';
}

// Create exam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_exam'])) {
    $class = sanitize($_POST['class'] ?? '');
    $exam_name = sanitize($_POST['exam_name'] ?? '');
    $exam_date = sanitize($_POST['exam_date'] ?? '');

    if ($class === '' || $exam_name === '') {
        $error = 'Class and exam name are required.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO exams (class, exam_name, exam_date, created_by_teacher_id) VALUES (?, ?, ?, NULL)");
            $stmt->execute([$class, $exam_name, $exam_date ?: null]);
            $_SESSION['flash_success'] = 'Exam created successfully.';
            create_notification($pdo, "New exam created: $exam_name for $class", 'result', 'results.php', 'admin');
            redirect('results.php');
        } catch (Exception $e) {
            $error = 'Failed to create exam: ' . $e->getMessage();
        }
    }
}

// Upload marks/results (basic)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_results'])) {
    $exam_id = (int)($_POST['exam_id'] ?? 0);
    if ($exam_id <= 0) {
        $error = 'Exam id is required.';
    } else {
        try {
            foreach ($_POST['marks'] ?? [] as $student_id => $val) {
                $student_id_int = (int)$student_id;
                $marks = $val === '' ? null : (float)$val;
                $grade = sanitize(($_POST['grades'][$student_id] ?? '') ?: '');
                $grade = $grade !== '' ? $grade : null;

                $stmt = $pdo->prepare("INSERT INTO exam_results (exam_id, student_id, marks, grade) VALUES (?, ?, ?, ?) 
                                        ON DUPLICATE KEY UPDATE marks = VALUES(marks), grade = VALUES(grade), created_at=CURRENT_TIMESTAMP");
                $stmt->execute([$exam_id, $student_id_int, $marks, $grade]);
            }
            $_SESSION['flash_success'] = 'Marks/results saved successfully.';
            create_notification($pdo, 'Exam results have been published and saved.', 'result', 'results.php', 'admin');
            redirect('results.php');
        } catch (Exception $e) {
            $error = 'Failed to save results: ' . $e->getMessage();
        }
    }
}

// Helpers for UI
$classes = get_class_names($pdo);

$students = [];
try {
    $students = $pdo->query("SELECT id, roll_no, name, class FROM students ORDER BY " . get_class_order_field('class') . ", roll_no ASC")->fetchAll();
} catch (Exception $e) { $students = []; }

$selected_exam_id = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : (count($exams) ? (int)$exams[0]['id'] : 0);
$results_for_selected = [];
try {
    if ($selected_exam_id > 0) {
        $stmt = $pdo->prepare("SELECT er.*, s.roll_no, s.name FROM exam_results er JOIN students s ON s.id = er.student_id WHERE er.exam_id = ?");
        $stmt->execute([$selected_exam_id]);
        $results_for_selected = $stmt->fetchAll();
    }
} catch (Exception $e) {}

$existing = [];
foreach ($results_for_selected as $r) {
    $existing[(int)$r['student_id']] = $r;
}
?>

<div style="margin-bottom: 30px;">
    <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Exams & Results (Admin)</h2>
    <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Create exams and enter marks/grades.</p>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo sanitize($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo sanitize($error); ?></div><?php endif; ?>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Create Exam</h2></div>
    <form method="POST">
        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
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
                <label>Exam Name</label>
                <input type="text" name="exam_name" class="form-control" placeholder="e.g. Mid Term" required>
            </div>
            <div class="form-group">
                <label>Exam Date</label>
                <input type="date" name="exam_date" class="form-control">
            </div>
        </div>
        <div class="form-actions" style="margin-top: 18px;">
            <button type="submit" name="create_exam" class="btn btn-primary" style="padding: 12px 26px;">Create Exam</button>
        </div>
    </form>
</div>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Choose Exam</h2></div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr><th>ID</th><th>Class</th><th>Name</th><th>Date</th><th>Pick</th></tr>
            </thead>
            <tbody>
                <?php foreach ($exams as $ex): ?>
                    <tr>
                        <td>#<?php echo (int)$ex['id']; ?></td>
                        <td><span class="badge badge-info"><?php echo sanitize($ex['class']); ?></span></td>
                        <td><?php echo sanitize($ex['exam_name']); ?></td>
                        <td><?php echo !empty($ex['exam_date']) ? sanitize($ex['exam_date']) : 'N/A'; ?></td>
                        <td>
                            <a class="btn btn-accent btn-sm" href="results.php?exam_id=<?php echo (int)$ex['id']; ?>">Select</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($selected_exam_id > 0): ?>
<div class="admin-card">
    <div class="admin-card-header"><h2>Enter Marks</h2></div>
    <form method="POST">
        <input type="hidden" name="exam_id" value="<?php echo (int)$selected_exam_id; ?>">
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Marks</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                        <?php
                            $existingRow = $existing[(int)$s['id']] ?? null;
                            $marksVal = $existingRow ? $existingRow['marks'] : '';
                            $gradeVal = $existingRow ? $existingRow['grade'] : '';
                        ?>
                        <tr>
                            <td><strong><?php echo sanitize($s['roll_no']); ?></strong></td>
                            <td><?php echo sanitize($s['name']); ?></td>
                            <td><span class="badge badge-info"><?php echo sanitize($s['class']); ?></span></td>
                            <td style="width: 150px;">
                                <input type="number" step="0.01" name="marks[<?php echo (int)$s['id']; ?>]" class="form-control" value="<?php echo htmlspecialchars((string)$marksVal, ENT_QUOTES, 'UTF-8'); ?>">
                            </td>
                            <td style="width: 150px;">
                                <input type="text" name="grades[<?php echo (int)$s['id']; ?>]" class="form-control" placeholder="A/B/C" value="<?php echo htmlspecialchars((string)$gradeVal, ENT_QUOTES, 'UTF-8'); ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="form-actions" style="margin-top: 18px;">
            <button type="submit" name="save_results" class="btn btn-primary" style="padding: 12px 26px;">Save Results</button>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once 'includes/admin-footer.php'; ?>

