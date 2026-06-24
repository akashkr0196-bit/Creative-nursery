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

// Handle Add Exam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_exam'])) {
    $class = sanitize($_POST['class']);
    $exam_name = sanitize($_POST['exam_name']);
    $exam_date = sanitize($_POST['exam_date']);

    if (empty($class) || empty($exam_name) || empty($exam_date)) {
        $error = "All fields are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO exams (class, exam_name, exam_date) VALUES (?, ?, ?)");
            $stmt->execute([$class, $exam_name, $exam_date]);
            $_SESSION['flash_success'] = "Exam scheduled successfully!";
            redirect('exams.php');
        } catch (PDOException $e) {
            $error = "Failed to add exam: " . $e->getMessage();
        }
    }
}

// Handle Delete Exam
if (isset($_GET['delete'])) {
    $exam_id = intval($_GET['delete']);
    try {
        // First delete dependent exam results to maintain referential integrity
        $stmt_results = $pdo->prepare("DELETE FROM exam_results WHERE exam_id = ?");
        $stmt_results->execute([$exam_id]);

        // Then delete admit cards
        $stmt_admits = $pdo->prepare("DELETE FROM admit_cards WHERE exam_id = ?");
        $stmt_admits->execute([$exam_id]);

        // Now delete the exam itself
        $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
        $stmt->execute([$exam_id]);

        $_SESSION['flash_success'] = "Exam and its associated records deleted successfully!";
        redirect('exams.php');
    } catch (PDOException $e) {
        $error = "Failed to delete exam: " . $e->getMessage();
    }
}

// Fetch all scheduled exams
$exams = [];
try {
    $stmt = $pdo->query("SELECT * FROM exams ORDER BY exam_date DESC");
    $exams = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching exams: " . $e->getMessage();
}

$classes_list = get_class_names($pdo);
?>

<!-- Header Section -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Exam Schedule Setup</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Configure term examinations, dates, and class-wise schedules.</p>
    </div>
    <div>
        <button onclick="openModal('addExamModal')" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Schedule New Exam
        </button>
    </div>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Exams List Card -->
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Scheduled Examinations</h2>
    </div>
    <div style="padding: 20px; overflow-x: auto;">
        <table class="admin-table" style="min-width: 600px;">
            <thead>
                <tr>
                    <th>Exam Name</th>
                    <th>Class</th>
                    <th>Exam Date</th>
                    <th>Created At</th>
                    <th style="width: 150px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($exams) > 0): ?>
                    <?php foreach ($exams as $exam): ?>
                        <tr>
                            <td style="font-weight: 700; color: var(--admin-primary);">
                                <?php echo htmlspecialchars($exam['exam_name']); ?>
                            </td>
                            <td>
                                <span class="badge badge-accent" style="font-size: 0.85rem; padding: 4px 8px; border-radius: 4px;">
                                    <?php echo htmlspecialchars($exam['class']); ?>
                                </span>
                            </td>
                            <td>
                                <i class="fa-solid fa-calendar-days" style="color: var(--admin-accent); margin-right: 6px;"></i>
                                <?php echo date('d M, Y', strtotime($exam['exam_date'])); ?>
                            </td>
                            <td style="color: var(--admin-text-muted); font-size: 0.9rem;">
                                <?php echo date('d M, Y h:i A', strtotime($exam['created_at'])); ?>
                            </td>
                            <td style="text-align: center;">
                                <a href="?delete=<?php echo $exam['id']; ?>" 
                                   onclick="return confirmDelete('Are you sure you want to delete this exam? This will also remove all associated results and generated admit cards!')" 
                                   class="btn btn-sm" 
                                   style="background-color: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5;">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 40px; color: var(--admin-text-muted);">
                            <i class="fa-solid fa-book-open" style="font-size: 2.5rem; display: block; margin-bottom: 12px; opacity: 0.5;"></i>
                            No examinations scheduled yet. Click the button above to add one.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Schedule Exam -->
<div id="addExamModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Schedule New Examination</h3>
            <span class="modal-close" onclick="closeModal('addExamModal')">&times;</span>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="exam_name">Examination Name</label>
                    <input type="text" id="exam_name" name="exam_name" class="form-control" placeholder="e.g. First Term Examination, Final Term, Mid Term" required>
                </div>
                
                <div class="form-group">
                    <label for="class">Select Class</label>
                    <select id="class" name="class" class="form-control" required>
                        <option value="">-- Choose Class --</option>
                        <?php foreach ($classes_list as $cls): ?>
                            <option value="<?php echo $cls; ?>"><?php echo $cls; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="exam_date">Exam Commencement Date</label>
                    <input type="date" id="exam_date" name="exam_date" class="form-control" required>
                </div>
            </div>

            <div class="modal-footer" style="padding: 15px 24px; border-top: 1px solid var(--admin-border); display: flex; justify-content: flex-end; gap: 12px; background-color: var(--admin-bg);">
                <button type="button" onclick="closeModal('addExamModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" name="add_exam" class="btn btn-primary">Schedule Exam</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>
