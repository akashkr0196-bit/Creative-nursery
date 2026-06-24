<?php
require_once 'includes/admin-header.php';

$error = '';
$success = '';

// Load buses and routes
$buses = [];
$routes = [];
try {
    $buses = $pdo->query("SELECT * FROM bus_vehicles ORDER BY id DESC")->fetchAll();
    $routes = $pdo->query("SELECT r.*, v.bus_label FROM bus_routes r JOIN bus_vehicles v ON v.id = r.bus_id ORDER BY r.id DESC")->fetchAll();
} catch (Exception $e) {
    $error = 'Transport Tracking is not available. Ensure schema.sql is imported.';
}

$students = [];
try {
    $students = $pdo->query("SELECT id, roll_no, name, class FROM students ORDER BY " . get_class_order_field('class') . ", roll_no ASC")->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Add bus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_bus'])) {
    $bus_label = sanitize($_POST['bus_label'] ?? '');
    $plate_no = sanitize($_POST['plate_no'] ?? '');
    if ($bus_label === '') {
        $error = 'Bus label required.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO bus_vehicles (bus_label, plate_no) VALUES (?, ?)");
            $stmt->execute([$bus_label, $plate_no ?: null]);
            $_SESSION['flash_success'] = 'Bus added.';
            redirect('transport.php');
        } catch (Exception $e) {
            $error = 'Failed to add bus: ' . $e->getMessage();
        }
    }
}

// Assign student to bus (simple mapping)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['map_student'])) {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $bus_id = (int)($_POST['bus_id'] ?? 0);
    $stop_name = sanitize($_POST['stop_name'] ?? '');

    if ($student_id <= 0 || $bus_id <= 0) {
        $error = 'Student and Bus required.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO student_bus_map (student_id, bus_id, stop_name) VALUES (?, ?, ?) 
                                    ON DUPLICATE KEY UPDATE stop_name = VALUES(stop_name)");
            $stmt->execute([$student_id, $bus_id, $stop_name ?: null]);
            $_SESSION['flash_success'] = 'Student mapped to bus.';
            redirect('transport.php');
        } catch (Exception $e) {
            $error = 'Failed mapping: ' . $e->getMessage();
        }
    }
}

$mapped = [];
try {
    $mapped = $pdo->query("SELECT sbm.*, s.roll_no, s.name, v.bus_label FROM student_bus_map sbm JOIN students s ON s.id = sbm.student_id JOIN bus_vehicles v ON v.id = sbm.bus_id ORDER BY sbm.id DESC")->fetchAll();
} catch (Exception $e) {}

// View latest GPS for buses
$gps = [];
try {
    $gps = $pdo->query("SELECT g.bus_id, v.bus_label, g.latitude, g.longitude, g.tracked_at
                         FROM gps_tracks g
                         JOIN bus_vehicles v ON v.id = g.bus_id
                         WHERE g.id IN (SELECT MAX(id) FROM gps_tracks GROUP BY bus_id)
                         ORDER BY g.tracked_at DESC")->fetchAll();
} catch (Exception $e) {}
?>

<div style="margin-bottom: 30px;">
    <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Transport / GPS Tracking</h2>
    <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Manage buses and show latest GPS positions.</p>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo sanitize($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo sanitize($error); ?></div><?php endif; ?>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Add Bus</h2></div>
    <form method="POST">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
            <div class="form-group">
                <label>Bus Label</label>
                <input type="text" name="bus_label" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Plate No</label>
                <input type="text" name="plate_no" class="form-control" placeholder="ABC-123">
            </div>
        </div>
        <div class="form-actions" style="margin-top: 18px;">
            <button type="submit" name="add_bus" class="btn btn-primary" style="padding: 12px 26px;">Add Bus</button>
        </div>
    </form>
</div>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Map Students to Bus</h2></div>
    <form method="POST">
        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:16px;">
            <div class="form-group">
                <label>Student</label>
                <select name="student_id" class="form-control" required>
                    <option value="">Select student</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?php echo (int)$s['id']; ?>"><?php echo sanitize($s['roll_no'].' - '.$s['name'].' ('.$s['class'].')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Bus</label>
                <select name="bus_id" class="form-control" required>
                    <option value="">Select bus</option>
                    <?php foreach ($buses as $b): ?>
                        <option value="<?php echo (int)$b['id']; ?>"><?php echo sanitize($b['bus_label']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Stop Name</label>
                <input type="text" name="stop_name" class="form-control" placeholder="Main Stop">
            </div>
        </div>
        <div class="form-actions" style="margin-top: 18px;">
            <button type="submit" name="map_student" class="btn btn-primary" style="padding: 12px 26px;">Map Student</button>
        </div>
    </form>
</div>

<div class="admin-card" style="margin-bottom: 20px;">
    <div class="admin-card-header"><h2>Mapped Students</h2></div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr><th>Roll No</th><th>Student</th><th>Bus</th><th>Stop</th></tr></thead>
            <tbody>
                <?php foreach ($mapped as $m): ?>
                    <tr>
                        <td><strong><?php echo sanitize($m['roll_no']); ?></strong></td>
                        <td><?php echo sanitize($m['name']); ?></td>
                        <td><?php echo sanitize($m['bus_label']); ?></td>
                        <td><?php echo !empty($m['stop_name']) ? sanitize($m['stop_name']) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($mapped)): ?>
                    <tr><td colspan="4" style="text-align:center; color: var(--admin-text-muted); padding: 30px;">No mappings yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card-header"><h2>Latest GPS</h2></div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead><tr><th>Bus</th><th>Latitude</th><th>Longitude</th><th>Tracked At</th></tr></thead>
            <tbody>
                <?php foreach ($gps as $g): ?>
                    <tr>
                        <td><?php echo sanitize($g['bus_label']); ?></td>
                        <td><?php echo sanitize($g['latitude']); ?></td>
                        <td><?php echo sanitize($g['longitude']); ?></td>
                        <td><?php echo !empty($g['tracked_at']) ? sanitize($g['tracked_at']) : 'N/A'; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($gps)): ?>
                    <tr><td colspan="4" style="text-align:center; color: var(--admin-text-muted); padding: 30px;">No GPS tracks yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>

