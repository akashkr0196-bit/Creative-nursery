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

// Get selected exam ID
$selected_exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : null;

// Fetch all exams for dropdown
$exams = [];
try {
    $exams = $pdo->query("SELECT * FROM exams ORDER BY exam_date DESC")->fetchAll();
    if (!$selected_exam_id && count($exams) > 0) {
        $selected_exam_id = $exams[0]['id'];
    }
} catch (Exception $e) {
    // Silent fail
}

// Fetch selected exam details
$selected_exam = null;
if ($selected_exam_id) {
    $exam_stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ? LIMIT 1");
    $exam_stmt->execute([$selected_exam_id]);
    $selected_exam = $exam_stmt->fetch();
}

// Handle Generate Individual Admit Card
if (isset($_GET['generate_student_id']) && $selected_exam_id) {
    $student_id = intval($_GET['generate_student_id']);
    try {
        $stmt = $pdo->prepare("INSERT INTO admit_cards (exam_id, student_id, file_path) 
                               VALUES (?, ?, ?) 
                               ON DUPLICATE KEY UPDATE generated_at = CURRENT_TIMESTAMP");
        // We set the print link path as the file_path
        $print_path = "print-admit-card.php?exam_id={$selected_exam_id}&student_id={$student_id}";
        $stmt->execute([$selected_exam_id, $student_id, $print_path]);
        
        $_SESSION['flash_success'] = "Admit card generated successfully!";
        redirect("admit-cards.php?exam_id=" . $selected_exam_id);
    } catch (Exception $e) {
        $error = "Failed to generate admit card: " . $e->getMessage();
    }
}

// Handle Generate All Pending
if (isset($_POST['generate_all_pending']) && $selected_exam) {
    try {
        // Fetch all students in this class
        $students_stmt = $pdo->prepare("SELECT id FROM students WHERE class = ? AND status = 'active'");
        $students_stmt->execute([$selected_exam['class']]);
        $class_students = $students_stmt->fetchAll();

        $count = 0;
        foreach ($class_students as $std) {
            $print_path = "print-admit-card.php?exam_id={$selected_exam_id}&student_id={$std['id']}";
            $stmt = $pdo->prepare("INSERT IGNORE INTO admit_cards (exam_id, student_id, file_path) VALUES (?, ?, ?)");
            $stmt->execute([$selected_exam_id, $std['id'], $print_path]);
            if ($stmt->rowCount() > 0) {
                $count++;
            }
        }
        
        $_SESSION['flash_success'] = "Successfully generated {$count} new admit cards!";
        redirect("admit-cards.php?exam_id=" . $selected_exam_id);
    } catch (Exception $e) {
        $error = "Error batch generating: " . $e->getMessage();
    }
}

// Fetch students in this class and check admit card status
$students = [];
if ($selected_exam) {
    try {
        $students_stmt = $pdo->prepare("
            SELECT s.*, ac.id AS admit_card_id, ac.generated_at 
            FROM students s
            LEFT JOIN admit_cards ac ON ac.student_id = s.id AND ac.exam_id = ?
            WHERE s.class = ? AND s.status = 'active'
            ORDER BY s.roll_no ASC
        ");
        $students_stmt->execute([$selected_exam_id, $selected_exam['class']]);
        $students = $students_stmt->fetchAll();
    } catch (Exception $e) {
        $error = "Error loading students list: " . $e->getMessage();
    }
}
?>

<!-- Title section -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Admit Cards Center</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Generate, manage, and print student examination entrance slips.</p>
    </div>
    <?php if ($selected_exam && count($students) > 0): ?>
        <form method="POST" action="">
            <button type="submit" name="generate_all_pending" class="btn btn-primary">
                <i class="fa-solid fa-gears"></i> Generate All Pending
            </button>
        </form>
    <?php endif; ?>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Filter Selector -->
<div class="admin-card" style="margin-bottom: 30px; padding: 20px;">
    <form method="GET" action="" style="display: flex; align-items: center; gap: 15px;">
        <label for="exam-select" style="font-weight: 700; color: var(--admin-primary);">Select Scheduled Exam:</label>
        <select id="exam-select" name="exam_id" class="form-control" style="width: 300px; margin-bottom: 0;" onchange="this.form.submit()">
            <?php if (count($exams) > 0): ?>
                <?php foreach ($exams as $ex): ?>
                    <option value="<?php echo $ex['id']; ?>" <?php echo $selected_exam_id === $ex['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($ex['exam_name'] . ' (' . $ex['class'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            <?php else: ?>
                <option value="">-- No Scheduled Exams Found --</option>
            <?php endif; ?>
        </select>
        <noscript><button type="submit" class="btn btn-secondary">Filter</button></noscript>
    </form>
</div>

<!-- Students and Admit Cards List -->
<div class="admin-card">
    <div class="admin-card-header">
        <h2>
            <?php 
            if ($selected_exam) {
                echo "Students List - " . htmlspecialchars($selected_exam['exam_name']) . " (" . htmlspecialchars($selected_exam['class']) . ")";
            } else {
                echo "Entrance Slips Roster";
            }
            ?>
        </h2>
    </div>
    
    <div style="padding: 20px; overflow-x: auto;">
        <table class="admin-table" style="min-width: 700px;">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th>Class</th>
                    <th>Status</th>
                    <th>Generated Date</th>
                    <th style="width: 220px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($selected_exam && count($students) > 0): ?>
                    <?php foreach ($students as $std): ?>
                        <tr>
                            <td style="font-weight: 700; color: var(--admin-primary);">
                                <?php echo htmlspecialchars($std['roll_no']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($std['name']); ?>
                            </td>
                            <td>
                                <span class="badge badge-accent" style="font-size: 0.85rem; padding: 4px 8px; border-radius: 4px;">
                                    <?php echo htmlspecialchars($std['class']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($std['admit_card_id']): ?>
                                    <span style="color: #16a34a; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                        <i class="fa-solid fa-circle-check"></i> Generated
                                    </span>
                                <?php else: ?>
                                    <span style="color: #d97706; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                        <i class="fa-solid fa-circle-question"></i> Pending
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="color: var(--admin-text-muted); font-size: 0.9rem;">
                                <?php echo $std['generated_at'] ? date('d M, Y h:i A', strtotime($std['generated_at'])) : '-'; ?>
                            </td>
                            <td style="text-align: center; display: flex; justify-content: center; gap: 10px;">
                                <?php if ($std['admit_card_id']): ?>
                                    <a href="print-admit-card.php?exam_id=<?php echo $selected_exam_id; ?>&student_id=<?php echo $std['id']; ?>" 
                                       target="_blank" 
                                       class="btn btn-sm" 
                                       style="background-color: rgba(13, 44, 84, 0.08); color: var(--admin-primary); border: 1px solid var(--admin-border);">
                                        <i class="fa-solid fa-print"></i> Print Slip
                                    </a>
                                    <a href="?exam_id=<?php echo $selected_exam_id; ?>&generate_student_id=<?php echo $std['id']; ?>" 
                                       class="btn btn-sm" 
                                       style="background-color: #f1f5f9; color: var(--admin-text-muted); border: 1px solid var(--admin-border);" 
                                       title="Re-Generate Admit Card">
                                        <i class="fa-solid fa-arrows-rotate"></i> Regenerate
                                    </a>
                                <?php else: ?>
                                    <a href="?exam_id=<?php echo $selected_exam_id; ?>&generate_student_id=<?php echo $std['id']; ?>" 
                                       class="btn btn-primary btn-sm" 
                                       style="width: 100%;">
                                        <i class="fa-solid fa-bolt"></i> Generate
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: var(--admin-text-muted);">
                            <i class="fa-solid fa-id-card" style="font-size: 2.5rem; display: block; margin-bottom: 12px; opacity: 0.5;"></i>
                            <?php 
                            if (!$selected_exam) {
                                echo "Please select or schedule an examination first.";
                            } else {
                                echo "No active students registered in class: " . htmlspecialchars($selected_exam['class']);
                            }
                            ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>
