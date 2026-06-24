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

// Get selected class or default to Nursery
$selected_class = isset($_GET['class']) ? sanitize($_GET['class']) : 'Nursery';

// Fetch all teachers for dropdown
$teachers = [];
try {
    $teacher_stmt = $pdo->query("SELECT * FROM teacher_accounts ORDER BY teacher_name ASC");
    $teachers = $teacher_stmt->fetchAll();
} catch (Exception $e) {
    // Fail silently
}

// Fetch or create timetable for the class
$timetable_id = null;
try {
    $tt_stmt = $pdo->prepare("SELECT id FROM timetables WHERE class = ? LIMIT 1");
    $tt_stmt->execute([$selected_class]);
    $tt = $tt_stmt->fetch();
    
    if ($tt) {
        $timetable_id = $tt['id'];
    } else {
        // Create a default timetable record for this class
        $create_stmt = $pdo->prepare("INSERT INTO timetables (class, academic_year) VALUES (?, '2026-2027')");
        $create_stmt->execute([$selected_class]);
        $timetable_id = $pdo->lastInsertId();
    }
} catch (Exception $e) {
    $error = "Error initializing timetable: " . $e->getMessage();
}

// Handle Add/Update Time Slot
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_slot'])) {
    $day = sanitize($_POST['day_of_week']);
    $period = intval($_POST['period_no']);
    $subject = sanitize($_POST['subject']);
    $teacher_id = intval($_POST['teacher_id']);

    if (empty($day) || empty($period) || empty($subject)) {
        $error = "All fields are required.";
    } else {
        try {
            // Upsert timetable slot
            $stmt = $pdo->prepare("INSERT INTO timetable_slots (timetable_id, day_of_week, period_no, subject, teacher_id) 
                                   VALUES (?, ?, ?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE subject = VALUES(subject), teacher_id = VALUES(teacher_id)");
            $stmt->execute([$timetable_id, $day, $period, $subject, $teacher_id]);
            
            $_SESSION['flash_success'] = "Timetable slot updated successfully!";
            redirect("timetable.php?class=" . urlencode($selected_class));
        } catch (Exception $e) {
            $error = "Failed to save slot: " . $e->getMessage();
        }
    }
}

// Handle Delete Time Slot
if (isset($_GET['delete_slot']) && $timetable_id) {
    $slot_id = intval($_GET['delete_slot']);
    try {
        $stmt = $pdo->prepare("DELETE FROM timetable_slots WHERE id = ? AND timetable_id = ?");
        $stmt->execute([$slot_id, $timetable_id]);
        $_SESSION['flash_success'] = "Slot deleted successfully!";
        redirect("timetable.php?class=" . urlencode($selected_class));
    } catch (Exception $e) {
        $error = "Failed to delete slot: " . $e->getMessage();
    }
}

// Fetch all slots for this timetable
$slots = [];
$grid = [];
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$periods = [1, 2, 3, 4, 5, 6]; // 6 periods daily

if ($timetable_id) {
    try {
        $slots_stmt = $pdo->prepare("SELECT ts.*, ta.teacher_name 
                                     FROM timetable_slots ts 
                                     LEFT JOIN teacher_accounts ta ON ta.id = ts.teacher_id 
                                     WHERE ts.timetable_id = ? 
                                     ORDER BY ts.period_no ASC");
        $slots_stmt->execute([$timetable_id]);
        $slots = $slots_stmt->fetchAll();
        
        // Arrange slots in a day/period grid map
        foreach ($slots as $slot) {
            $grid[$slot['day_of_week']][$slot['period_no']] = $slot;
        }
    } catch (Exception $e) {
        $error = "Error loading slots: " . $e->getMessage();
    }
}

// Available classes list
$classes_list = get_class_names($pdo);
?>

<!-- Title and Add Button -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Class Timetables</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Manage period slots, teachers, and weekly schedules class-wise.</p>
    </div>
    <div>
        <button onclick="openModal('addSlotModal')" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Add Time Slot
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

<!-- Class Selection Filter Card -->
<div class="admin-card" style="margin-bottom: 30px; padding: 20px;">
    <form method="GET" action="" style="display: flex; align-items: center; gap: 15px;">
        <label for="class-select" style="font-weight: 700; color: var(--admin-primary);">Select Class:</label>
        <select id="class-select" name="class" class="form-control" style="width: 200px; margin-bottom: 0;" onchange="this.form.submit()">
            <?php foreach ($classes_list as $cls): ?>
                <option value="<?php echo $cls; ?>" <?php echo $selected_class === $cls ? 'selected' : ''; ?>>
                    <?php echo $cls; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-secondary">Filter</button></noscript>
    </form>
</div>

<!-- Timetable Grid -->
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Weekly Schedule Grid: <?php echo htmlspecialchars($selected_class); ?></h2>
    </div>
    
    <div style="overflow-x: auto; padding: 20px;">
        <table class="admin-table" style="min-width: 800px; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="width: 120px; background-color: var(--admin-border);">Day</th>
                    <?php for ($p = 1; $p <= 6; $p++): ?>
                        <th style="text-align: center; background-color: var(--admin-border);">
                            Period <?php echo $p; ?>
                            <span style="display: block; font-size: 0.75rem; font-weight: normal; color: var(--admin-text-muted);">
                                <?php 
                                // Mock period times
                                $times = [
                                    1 => '09:00 - 09:45',
                                    2 => '09:45 - 10:30',
                                    3 => '10:45 - 11:30',
                                    4 => '11:30 - 12:15',
                                    5 => '01:00 - 01:45',
                                    6 => '01:45 - 02:30'
                                ];
                                echo $times[$p];
                                ?>
                            </span>
                        </th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($days as $day): ?>
                    <tr>
                        <td style="font-weight: 700; background-color: #f8fafc; color: var(--admin-primary); border-right: 2px solid var(--admin-border);">
                            <?php echo $day; ?>
                        </td>
                        <?php for ($p = 1; $p <= 6; $p++): ?>
                            <td style="text-align: center; vertical-align: middle; height: 90px; padding: 8px; border: 1px solid var(--admin-border);">
                                <?php if (isset($grid[$day][$p])): 
                                    $slot = $grid[$day][$p];
                                ?>
                                    <div style="background-color: rgba(13, 44, 84, 0.05); padding: 8px; border-radius: 6px; border-left: 3px solid var(--admin-primary);">
                                        <div style="font-weight: 700; color: var(--admin-primary); font-size: 0.95rem;">
                                            <?php echo htmlspecialchars($slot['subject']); ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-top: 4px;">
                                            <i class="fa-solid fa-chalkboard-user"></i> <?php echo htmlspecialchars($slot['teacher_name'] ?? 'Not Assigned'); ?>
                                        </div>
                                        <div style="margin-top: 8px; display: flex; justify-content: center; gap: 8px;">
                                            <a href="?class=<?php echo urlencode($selected_class); ?>&delete_slot=<?php echo $slot['id']; ?>" 
                                               onclick="return confirmDelete('Are you sure you want to remove this timetable slot?')"
                                               style="color: #dc2626; font-size: 0.8rem;" title="Delete Slot">
                                                <i class="fa-solid fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #cbd5e1; font-size: 0.85rem; font-style: italic;">Free Slot</span>
                                <?php endif; ?>
                            </td>
                        <?php endfor; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Add Slot -->
<div id="addSlotModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Add / Manage Time Slot</h3>
            <span class="modal-close" onclick="closeModal('addSlotModal')">&times;</span>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <input type="hidden" name="class" value="<?php echo htmlspecialchars($selected_class); ?>">
                
                <div class="form-group">
                    <label for="day_of_week">Day of the Week</label>
                    <select id="day_of_week" name="day_of_week" class="form-control" required>
                        <?php foreach ($days as $day): ?>
                            <option value="<?php echo $day; ?>"><?php echo $day; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="period_no">Period Slot</label>
                    <select id="period_no" name="period_no" class="form-control" required>
                        <?php for ($p = 1; $p <= 6; $p++): ?>
                            <option value="<?php echo $p; ?>">Period <?php echo $p; ?> (<?php echo $times[$p]; ?>)</option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="subject">Subject / Activity Name</label>
                    <input type="text" id="subject" name="subject" class="form-control" placeholder="e.g. English, Math, Playtime, Lunch" required>
                </div>
                
                <div class="form-group">
                    <label for="teacher_id">Assigned Teacher</label>
                    <select id="teacher_id" name="teacher_id" class="form-control" required>
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>">
                                <?php echo htmlspecialchars($teacher['teacher_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="modal-footer" style="padding: 15px 24px; border-top: 1px solid var(--admin-border); display: flex; justify-content: flex-end; gap: 12px; background-color: var(--admin-bg);">
                <button type="button" onclick="closeModal('addSlotModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" name="save_slot" class="btn btn-primary">Save Slot</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>
