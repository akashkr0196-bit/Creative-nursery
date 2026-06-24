<?php
// Include admin header layout
require_once 'includes/admin-header.php';

// Create uploads/settings directory if it doesn't exist
$upload_dir = '../uploads/settings';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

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

// Default SVG Stamp and Signature generators if no image uploaded
function get_default_stamp_svg($school_name) {
    return 'data:image/svg+xml;utf8,' . rawurlencode('
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" width="120" height="120">
        <circle cx="60" cy="60" r="54" fill="none" stroke="%230c5bbb" stroke-width="1.5" stroke-dasharray="3,2" />
        <circle cx="60" cy="60" r="50" fill="none" stroke="%230c5bbb" stroke-width="1" />
        <circle cx="60" cy="60" r="34" fill="none" stroke="%230c5bbb" stroke-width="1" />
        <path id="textPathStamp" d="M 60,10 A 50,50 0 1,1 59.9,10" fill="none" />
        <text fill="%230c5bbb" font-family="Outfit, Arial" font-size="8.5" font-weight="bold" letter-spacing="0.5">
            <textPath href="%23textPathStamp" startOffset="0%">' . strtoupper($school_name) . ' • RANCHI • STUDERY •</textPath>
        </text>
        <text x="60" y="58" fill="%230c5bbb" font-family="Fredoka, Arial" font-size="10" font-weight="bold" text-anchor="middle">OFFICIAL</text>
        <text x="60" y="70" fill="%230c5bbb" font-family="Fredoka, Arial" font-size="10" font-weight="bold" text-anchor="middle">STAMP</text>
    </svg>
    ');
}

function get_default_signature_svg() {
    return 'data:image/svg+xml;utf8,' . rawurlencode('
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 60" width="120" height="60">
        <path d="M 15,35 C 30,10 40,55 55,25 C 70,-5 80,45 95,20 C 105,10 100,30 115,25" fill="none" stroke="%230c5bbb" stroke-width="2" stroke-linecap="round" />
        <circle cx="60" cy="30" r="28" fill="none" stroke="%230c5bbb" stroke-width="0.75" stroke-dasharray="2,2" opacity="0.5" />
    </svg>
    ');
}

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_idcard_settings'])) {
    $footer_quote = sanitize($_POST['footer_quote']);
    $logo_path = $sys_settings['logo_path'] ?? '';
    $stamp_path = $sys_settings['stamp_path'] ?? '';
    $signature_path = $sys_settings['signature_path'] ?? '';

    // Handle Logo Upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logo_tmp = $_FILES['logo']['tmp_name'];
        $logo_name = $_FILES['logo']['name'];
        $logo_ext = strtolower(pathinfo($logo_name, PATHINFO_EXTENSION));
        $allowed_exts = ['png', 'jpg', 'jpeg'];
        
        if (in_array($logo_ext, $allowed_exts)) {
            $logo_dest = $upload_dir . '/logo_' . time() . '.' . $logo_ext;
            if (move_uploaded_file($logo_tmp, $logo_dest)) {
                if (!empty($sys_settings['logo_path']) && file_exists('../' . $sys_settings['logo_path'])) {
                    unlink('../' . $sys_settings['logo_path']);
                }
                $logo_path = 'uploads/settings/' . basename($logo_dest);
            } else {
                $error = "Failed to save logo image.";
            }
        } else {
            $error = "Invalid logo format. Only PNG, JPG, JPEG allowed.";
        }
    }

    // Handle Stamp Upload
    if (empty($error) && isset($_FILES['stamp']) && $_FILES['stamp']['error'] === UPLOAD_ERR_OK) {
        $stamp_tmp = $_FILES['stamp']['tmp_name'];
        $stamp_name = $_FILES['stamp']['name'];
        $stamp_ext = strtolower(pathinfo($stamp_name, PATHINFO_EXTENSION));
        $allowed_exts = ['png', 'jpg', 'jpeg'];
        
        if (in_array($stamp_ext, $allowed_exts)) {
            $stamp_dest = $upload_dir . '/stamp_' . time() . '.' . $stamp_ext;
            if (move_uploaded_file($stamp_tmp, $stamp_dest)) {
                if (!empty($sys_settings['stamp_path']) && file_exists('../' . $sys_settings['stamp_path'])) {
                    unlink('../' . $sys_settings['stamp_path']);
                }
                $stamp_path = 'uploads/settings/' . basename($stamp_dest);
            } else {
                $error = "Failed to save school stamp image.";
            }
        } else {
            $error = "Invalid stamp format. Only PNG, JPG, JPEG allowed.";
        }
    }

    // Handle Signature Upload
    if (empty($error) && isset($_FILES['signature']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
        $signature_tmp = $_FILES['signature']['tmp_name'];
        $signature_name = $_FILES['signature']['name'];
        $signature_ext = strtolower(pathinfo($signature_name, PATHINFO_EXTENSION));
        $allowed_exts = ['png', 'jpg', 'jpeg'];
        
        if (in_array($signature_ext, $allowed_exts)) {
            $signature_dest = $upload_dir . '/signature_' . time() . '.' . $signature_ext;
            if (move_uploaded_file($signature_tmp, $signature_dest)) {
                if (!empty($sys_settings['signature_path']) && file_exists('../' . $sys_settings['signature_path'])) {
                    unlink('../' . $sys_settings['signature_path']);
                }
                $signature_path = 'uploads/settings/' . basename($signature_dest);
            } else {
                $error = "Failed to save signature image.";
            }
        } else {
            $error = "Invalid signature format. Only PNG, JPG, JPEG allowed.";
        }
    }

    if (empty($error)) {
        try {
            $update_stmt = $pdo->prepare("UPDATE settings SET logo_path = ?, stamp_path = ?, signature_path = ?, footer_quote = ? WHERE id = 1");
            $update_stmt->execute([$logo_path, $stamp_path, $signature_path, $footer_quote]);
            
            $_SESSION['flash_success'] = "ID Card settings updated successfully!";
            // Fetch updated settings
            $settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
            $sys_settings = $settings_stmt->fetch();
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch filter options
$classes = get_class_names($pdo);

$sessions_stmt = $pdo->query("SELECT DISTINCT session FROM students WHERE session IS NOT NULL AND session != '' ORDER BY session DESC");
$sessions = $sessions_stmt->fetchAll(PDO::FETCH_COLUMN);

// Handle Search and Filter Query
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$class_filter = isset($_GET['class']) ? sanitize($_GET['class']) : '';
$session_filter = isset($_GET['session']) ? sanitize($_GET['session']) : '';

$query = "SELECT * FROM students WHERE status = 'active'";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR roll_no LIKE ? OR admission_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($class_filter)) {
    $query .= " AND class = ?";
    $params[] = $class_filter;
}

if (!empty($session_filter)) {
    $query .= " AND session = ?";
    $params[] = $session_filter;
}

$query .= " ORDER BY " . get_class_order_field('class') . ", roll_no ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Counts for statistic cards
$total_students_stmt = $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'");
$total_students_count = $total_students_stmt->fetchColumn();

// Check system configs for logo/stamp/signature
$logo_status = !empty($sys_settings['logo_path']) && file_exists('../' . $sys_settings['logo_path']);
$stamp_status = !empty($sys_settings['stamp_path']) && file_exists('../' . $sys_settings['stamp_path']);
$signature_status = !empty($sys_settings['signature_path']) && file_exists('../' . $sys_settings['signature_path']);
?>

<link rel="stylesheet" href="../assets/css/id-card.css">
<!-- html2pdf dependency for direct PDF download -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<!-- Title Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Student ID Cards</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Generate, preview, print, and download PDF identity cards for enrolled students.</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <button class="btn" style="background-color: var(--admin-sidebar-bg); color: #ffffff;" onclick="toggleSettingsPanel()">
            <i class="fa-solid fa-gears"></i> Setup Stamp & Signature
        </button>
    </div>
</div>

<!-- Alert notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- ERP Stats Counters -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 25px;">
    <div class="admin-card" style="border-left: 4px solid var(--admin-primary); padding: 15px 20px; display: flex; align-items: center; gap: 15px; margin: 0;">
        <div style="width: 50px; height: 50px; border-radius: 50%; background: rgba(13, 44, 84, 0.1); display: flex; align-items: center; justify-content: center; color: var(--admin-primary); font-size: 1.5rem;">
            <i class="fa-solid fa-user-graduate"></i>
        </div>
        <div>
            <h3 style="font-size: 1.75rem; font-weight: 700; margin: 0; color: var(--admin-primary);"><?php echo $total_students_count; ?></h3>
            <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0;">Total Active Students</p>
        </div>
    </div>

    <div class="admin-card" style="border-left: 4px solid #10b981; padding: 15px 20px; display: flex; align-items: center; gap: 15px; margin: 0;">
        <div style="width: 50px; height: 50px; border-radius: 50%; background: rgba(16, 185, 129, 0.1); display: flex; align-items: center; justify-content: center; color: #10b981; font-size: 1.5rem;">
            <i class="fa-solid fa-square-check"></i>
        </div>
        <div>
            <h3 id="selected-counter" style="font-size: 1.75rem; font-weight: 700; margin: 0; color: #10b981;">0</h3>
            <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0;">Selected for Bulk Action</p>
        </div>
    </div>

    <div class="admin-card" style="border-left: 4px solid #c99e10; padding: 15px 20px; display: flex; align-items: center; gap: 15px; margin: 0;">
        <div style="width: 50px; height: 50px; border-radius: 50%; background: rgba(201, 158, 16, 0.1); display: flex; align-items: center; justify-content: center; color: #c99e10; font-size: 1.5rem;">
            <i class="fa-solid fa-circle-nodes"></i>
        </div>
        <div style="flex-grow: 1;">
            <h4 style="font-size: 0.95rem; font-weight: 700; margin: 0 0 5px 0; color: var(--admin-primary);">Setup Verification</h4>
            <div style="display: flex; gap: 10px; font-size: 0.72rem; font-weight: 700;">
                <span style="color: <?php echo $logo_status ? '#10b981' : '#ef4444'; ?>;"><i class="fa-solid <?php echo $logo_status ? 'fa-check' : 'fa-xmark'; ?>"></i> Logo</span>
                <span style="color: <?php echo $stamp_status ? '#10b981' : '#f59e0b'; ?>;"><i class="fa-solid <?php echo $stamp_status ? 'fa-check' : 'fa-circle-info'; ?>"></i> Stamp</span>
                <span style="color: <?php echo $signature_status ? '#10b981' : '#f59e0b'; ?>;"><i class="fa-solid <?php echo $signature_status ? 'fa-check' : 'fa-circle-info'; ?>"></i> Signature</span>
            </div>
        </div>
    </div>
</div>

<!-- Settings & Uploads Collapse Panel -->
<div id="settingsPanel" class="admin-card" style="display: none; border: 1.5px solid var(--admin-border); margin-bottom: 25px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid var(--admin-border); padding-bottom: 10px;">
        <h3 style="font-family: var(--font-heading); color: var(--admin-primary); margin: 0;"><i class="fa-solid fa-sliders"></i> ID Card Branding Settings</h3>
        <button class="btn btn-sm" style="background: transparent; color: var(--admin-text-muted);" onclick="toggleSettingsPanel()">
            <i class="fa-solid fa-xmark"></i> Close
        </button>
    </div>
    <form method="POST" enctype="multipart/form-data">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 20px;">
            <div class="form-group">
                <label>School Logo (Circular/Square PNG)</label>
                <?php if ($logo_status): ?>
                    <div style="margin-bottom: 5px; display: flex; align-items: center; gap: 8px;">
                        <img src="../<?php echo sanitize($sys_settings['logo_path']); ?>" style="height: 35px; border-radius: 50%; border: 1px solid #ddd; background: #fff; padding: 2px;">
                        <span style="font-size: 0.8rem; color: #10b981;"><i class="fa-solid fa-circle-check"></i> Logo Uploaded</span>
                    </div>
                <?php else: ?>
                    <span style="font-size: 0.8rem; color: #ef4444; display: block; margin-bottom: 5px;"><i class="fa-solid fa-triangle-exclamation"></i> Using default logo</span>
                <?php endif; ?>
                <input type="file" name="logo" class="form-control" accept="image/*">
            </div>

            <div class="form-group">
                <label>School Stamp (PNG with Transparent BG)</label>
                <?php if ($stamp_status): ?>
                    <div style="margin-bottom: 5px; display: flex; align-items: center; gap: 8px;">
                        <img src="../<?php echo sanitize($sys_settings['stamp_path']); ?>" style="height: 35px; border: 1px solid #ddd; background: #fff; padding: 2px;">
                        <span style="font-size: 0.8rem; color: #10b981;"><i class="fa-solid fa-circle-check"></i> Stamp Uploaded</span>
                    </div>
                <?php else: ?>
                    <span style="font-size: 0.8rem; color: #f59e0b; display: block; margin-bottom: 5px;"><i class="fa-solid fa-circle-info"></i> Using default dynamic stamp</span>
                <?php endif; ?>
                <input type="file" name="stamp" class="form-control" accept="image/*">
            </div>

            <div class="form-group">
                <label>Principal Signature (PNG Transparent BG)</label>
                <?php if ($signature_status): ?>
                    <div style="margin-bottom: 5px; display: flex; align-items: center; gap: 8px;">
                        <img src="../<?php echo sanitize($sys_settings['signature_path']); ?>" style="height: 35px; border: 1px solid #ddd; background: #fff; padding: 2px;">
                        <span style="font-size: 0.8rem; color: #10b981;"><i class="fa-solid fa-circle-check"></i> Signature Uploaded</span>
                    </div>
                <?php else: ?>
                    <span style="font-size: 0.8rem; color: #f59e0b; display: block; margin-bottom: 5px;"><i class="fa-solid fa-circle-info"></i> Using default dynamic signature</span>
                <?php endif; ?>
                <input type="file" name="signature" class="form-control" accept="image/*">
            </div>
        </div>
        
        <div class="form-group" style="margin-bottom: 20px;">
            <label for="footer_quote">ID Card Footer Slogan / Quote</label>
            <input type="text" id="footer_quote" name="footer_quote" class="form-control" value="<?php echo isset($sys_settings['footer_quote']) ? sanitize($sys_settings['footer_quote']) : '"Learn well today, live well tomorrow"'; ?>" required>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" name="update_idcard_settings" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save Configuration
            </button>
        </div>
    </form>
</div>

<!-- Search & Filters Container -->
<div class="admin-card" style="padding: 15px 20px; margin-bottom: 25px;">
    <form method="GET" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 15px; align-items: end;">
        <div class="form-group" style="margin: 0;">
            <label for="search-box">Search Student</label>
            <input type="text" id="search-box" name="search" class="form-control" placeholder="Search by name, roll number, or ID..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        
        <div class="form-group" style="margin: 0;">
            <label for="class-select">Filter Class</label>
            <select id="class-select" name="class" class="form-control">
                <option value="">-- All Classes --</option>
                <?php foreach ($classes as $cl): ?>
                    <option value="<?php echo htmlspecialchars($cl); ?>" <?php echo $class_filter === $cl ? 'selected' : ''; ?>><?php echo htmlspecialchars($cl); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group" style="margin: 0;">
            <label for="session-select">Filter Session</label>
            <select id="session-select" name="session" class="form-control">
                <option value="">-- All Sessions --</option>
                <?php foreach ($sessions as $ses): ?>
                    <option value="<?php echo htmlspecialchars($ses); ?>" <?php echo $session_filter === $ses ? 'selected' : ''; ?>><?php echo htmlspecialchars($ses); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </button>
            <?php if (!empty($search) || !empty($class_filter) || !empty($session_filter)): ?>
                <a href="id-cards.php" class="btn btn-danger" style="display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-xmark"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Bulk Selection Print Form -->
<form id="bulkForm" action="bulk-id-cards.php" method="POST" target="_blank">
    <!-- Students List Table Card -->
    <div class="admin-card">
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" id="check-all" onclick="toggleSelectAll(this)">
                        </th>
                        <th>Student ID / Roll</th>
                        <th>Photo</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Father's Name</th>
                        <th>Session</th>
                        <th>Address</th>
                        <th style="width: 180px; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($students)): ?>
                        <?php foreach ($students as $student): ?>
                            <?php 
                            // Construct address
                            $full_address = $student['address'];
                            if (empty($full_address) && !empty($student['village_area'])) {
                                $full_address = 'Vill-' . $student['village_area'];
                                if (!empty($student['post_office'])) $full_address .= ', Po-' . $student['post_office'];
                                if (!empty($student['police_station'])) $full_address .= ', Ps-' . $student['police_station'];
                                if (!empty($student['district'])) $full_address .= ', ' . $student['district'];
                                if (!empty($student['state'])) $full_address .= ', ' . $student['state'];
                            }
                            ?>
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>" onclick="updateSelectedCount()">
                                </td>
                                <td>
                                    <span style="font-size: 0.85rem; display: block; color: var(--admin-text-muted);">ID: <strong><?php echo !empty($student['admission_no']) ? sanitize($student['admission_no']) : 'N/A'; ?></strong></span>
                                    <span style="font-size: 0.85rem; display: block;">Roll: <strong><?php echo sanitize($student['roll_no']); ?></strong></span>
                                </td>
                                <td>
                                    <?php if (!empty($student['photo_path']) && file_exists('../' . $student['photo_path'])): ?>
                                        <img src="../<?php echo sanitize($student['photo_path']); ?>" style="width: 45px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;">
                                    <?php else: ?>
                                        <div style="width: 45px; height: 50px; background: #e2e8f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #94a3b8;"><i class="fa-solid fa-user" style="font-size: 1.25rem;"></i></div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo sanitize($student['name']); ?></strong></td>
                                <td><span class="badge badge-info"><?php echo sanitize($student['class']); ?></span></td>
                                <td><?php echo sanitize($student['father_name']); ?></td>
                                <td><span class="badge badge-accent"><?php echo !empty($student['session']) ? sanitize($student['session']) : '2025-26'; ?></span></td>
                                <td style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo sanitize($full_address); ?>">
                                    <?php echo !empty($full_address) ? sanitize($full_address) : '<span style="color: var(--admin-text-muted); font-style: italic;">N/A</span>'; ?>
                                </td>
                                <td style="text-align: center;">
                                    <!-- JSON data helper for preview modal -->
                                    <?php 
                                    $student_json = json_encode([
                                        'id' => $student['id'],
                                        'roll_no' => $student['roll_no'],
                                        'admission_no' => $student['admission_no'],
                                        'name' => $student['name'],
                                        'class' => $student['class'],
                                        'phone' => $student['phone'],
                                        'father_name' => $student['father_name'],
                                        'whatsapp_no' => $student['whatsapp_no'],
                                        'address' => $student['address'],
                                        'photo_path' => $student['photo_path'],
                                        'session' => $student['session'],
                                        'village_area' => $student['village_area'],
                                        'post_office' => $student['post_office'],
                                        'police_station' => $student['police_station'],
                                        'district' => $student['district'],
                                        'state' => $student['state']
                                    ]);
                                    ?>
                                    <button type="button" class="btn btn-sm btn-primary" style="display: inline-flex; align-items: center; gap: 4px;" onclick='previewIdCard(<?php echo htmlspecialchars($student_json, ENT_QUOTES, 'UTF-8'); ?>)'>
                                        <i class="fa-solid fa-eye"></i> Preview
                                    </button>
                                    <a href="print-id-card.php?id=<?php echo $student['id']; ?>" target="_blank" class="btn btn-sm btn-accent" style="display: inline-flex; align-items: center; justify-content: center; padding: 6px 10px;" title="Print Card">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: var(--admin-text-muted); padding: 30px;">
                                No active students found matching search filters.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bulk Sticky Print Control Panel -->
    <div id="bulkPrintBar" style="display: none; position: fixed; bottom: 0; left: 260px; right: 0; background: #0d2c54; color: #ffffff; padding: 15px 30px; box-shadow: 0 -4px 15px rgba(0,0,0,0.2); z-index: 100; align-items: center; justify-content: space-between; border-top: 2px solid var(--admin-border); transition: all 0.3s;">
        <div style="display: flex; align-items: center; gap: 15px;">
            <div style="background: rgba(255,255,255,0.1); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #10b981; font-size: 1.25rem;">
                <i class="fa-solid fa-address-card"></i>
            </div>
            <div>
                <h4 style="margin: 0; font-size: 1rem; color: #ffffff;">Bulk Print Queue</h4>
                <p style="margin: 0; font-size: 0.8rem; color: rgba(255,255,255,0.7);"><span id="queue-count" style="font-weight: 700; color: #10b981;">0</span> students selected for ID Card generation.</p>
            </div>
        </div>
        <div style="display: flex; gap: 10px;">
            <button type="button" class="btn" style="background: transparent; border: 1px solid rgba(255,255,255,0.4); color: #ffffff;" onclick="clearBulkQueue()">
                Cancel
            </button>
            <button type="submit" class="btn" style="background: var(--admin-success); color: var(--admin-text-light); display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-print"></i> Generate Bulk ID Cards
            </button>
        </div>
    </div>
</form>

<!-- Modal: ID Card Preview & Actions -->
<div id="previewIdCardModal" class="modal-premium-overlay" style="display: none;">
    <div class="modal-premium-content" style="max-width: 420px; border-radius: 20px; overflow: hidden; padding: 0;">
        <div style="background: var(--admin-sidebar-bg); color: #ffffff; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-family: var(--font-heading); font-size: 1.15rem;"><i class="fa-solid fa-address-card"></i> Identity Card Preview</h3>
            <button type="button" style="background: transparent; border: none; color: #ffffff; font-size: 1.2rem; cursor: pointer;" onclick="closeModal('previewIdCardModal')">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <!-- Live Render Container -->
        <div style="padding: 25px; display: flex; justify-content: center; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
            <div id="preview-id-card-content" class="id-card">
                <!-- Pink Header -->
                <div class="id-card-header">
                    <img id="preview-school-logo" src="../<?php echo !empty($sys_settings['logo_path']) ? sanitize($sys_settings['logo_path']) : 'assets/images/logo.png'; ?>" alt="Logo" class="id-card-logo">
                    <div class="id-card-header-text">
                        <h1 class="id-card-school-name"><?php echo sanitize($sys_settings['school_name'] ?? 'CREATIVE NURSERY'); ?></h1>
                        <p class="id-card-subtitle-address"><?php echo sanitize($sys_settings['school_address'] ?? 'Main Road Banta, Silli, Ranchi'); ?></p>
                        <p class="id-card-subtitle-managed">Run & managed by DISHA trust of education</p>
                    </div>
                </div>
                
                <!-- Contact Sub-strip -->
                <div class="id-card-contact-strip">
                    Contact : <?php echo sanitize($sys_settings['school_phone'] ?? '7488217032'); ?>
                </div>
                
                <!-- Subheader Bar for Student ID & Session -->
                <div class="id-card-subheader">
                    <span>Student Id : <strong id="preview-student-id">CNB2024055</strong></span>
                    <span>SESSION <strong id="preview-session">2025-26</strong></span>
                </div>
                
                <!-- Card Body -->
                <div class="id-card-body">
                    <!-- Badge Capsule -->
                    <div class="id-card-badge-container">
                        <span class="id-card-badge">Identity Card</span>
                    </div>
                    
                    <!-- Photo with Stamp Overlay -->
                    <div class="id-card-photo-wrapper">
                        <!-- Custom dynamic SVG stamp circle -->
                        <img class="id-card-stamp-overlay" src="<?php echo !empty($sys_settings['stamp_path']) ? '../' . sanitize($sys_settings['stamp_path']) : get_default_stamp_svg($sys_settings['school_name'] ?? 'CREATIVE NURSERY'); ?>" alt="Stamp">
                        
                        <img id="preview-photo" class="id-card-photo" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' fill='%2394a3b8'><circle cx='50' cy='35' r='20'/><path d='M 15,85 C 15,60 30,55 50,55 C 70,55 85,60 85,85 Z'/></svg>" alt="Student Photo">
                    </div>
                    
                    <!-- Student Name -->
                    <h2 id="preview-name" class="id-card-student-name">BIPIN KUMHAR</h2>
                    
                    <!-- Student Info Grid -->
                    <div class="id-card-details">
                        <div class="id-card-detail-row">
                            <span class="id-card-detail-label">Father/Guardian</span>
                            <span class="id-card-detail-separator">:</span>
                            <span id="preview-father" class="id-card-detail-value">Radhesyam Kumhar</span>
                        </div>
                        
                        <div class="id-card-detail-row-split">
                            <div class="id-card-detail-row">
                                <span class="id-card-detail-label" style="width: 50px;">Class</span>
                                <span class="id-card-detail-separator">:</span>
                                <span id="preview-class" class="id-card-detail-value">LKG</span>
                            </div>
                            <div class="id-card-detail-row">
                                <span class="id-card-detail-label" style="width: 60px;">Roll No. -</span>
                                <span id="preview-roll" class="id-card-detail-value">04</span>
                            </div>
                        </div>
                        
                        <div class="id-card-detail-row">
                            <span class="id-card-detail-label">Address</span>
                            <span class="id-card-detail-separator">:</span>
                            <span id="preview-address" class="id-card-detail-value" style="font-size: 0.72rem; font-weight: 600; line-height: 1.25;">Vill-Banta, Po- Banta Hazam, Ps-Silli, Ranchi, Jharkhand</span>
                        </div>
                        
                        <div class="id-card-detail-row">
                            <span class="id-card-detail-label">Contact</span>
                            <span class="id-card-detail-separator">:</span>
                            <span id="preview-contact" class="id-card-detail-value">7061964557</span>
                        </div>
                    </div>
                    
                    <!-- Bottom QR & Signature Row -->
                    <div class="id-card-bottom-row">
                        <!-- QR Code Box -->
                        <div class="id-card-qrcode-box">
                            <img id="preview-qrcode" src="" alt="QR Code">
                        </div>
                        
                        <!-- Principal Signature Box -->
                        <div class="id-card-signature-box">
                            <img class="id-card-signature-img" src="<?php echo !empty($sys_settings['signature_path']) ? '../' . sanitize($sys_settings['signature_path']) : get_default_signature_svg(); ?>" alt="Signature">
                            <span class="id-card-signature-label">Principal Signature</span>
                        </div>
                    </div>
                </div>
                
                <!-- Pink Footer -->
                <div class="id-card-footer">
                    <p class="id-card-footer-quote"><?php echo isset($sys_settings['footer_quote']) ? sanitize($sys_settings['footer_quote']) : '"Learn well today, live well tomorrow"'; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Modal Action Buttons -->
        <div style="padding: 15px 20px; display: flex; gap: 10px; justify-content: flex-end; background: #ffffff;">
            <button type="button" class="btn" style="background-color: var(--admin-text-muted); color: var(--admin-text-light);" onclick="closeModal('previewIdCardModal')">
                Close
            </button>
            <button type="button" class="btn btn-primary" id="modal-download-pdf-btn">
                <i class="fa-solid fa-download"></i> Download PDF
            </button>
            <button type="button" class="btn btn-accent" id="modal-print-btn">
                <i class="fa-solid fa-print"></i> Print ID Card
            </button>
        </div>
    </div>
</div>

<script>
// Toggle Settings Setup Panel
function toggleSettingsPanel() {
    const panel = document.getElementById('settingsPanel');
    if (panel.style.display === 'none') {
        panel.style.display = 'block';
        panel.scrollIntoView({ behavior: 'smooth' });
    } else {
        panel.style.display = 'none';
    }
}

// Bulk Selection and Controls
function toggleSelectAll(master) {
    const checkboxes = document.querySelectorAll('input[name="student_ids[]"]');
    checkboxes.forEach(cb => {
        cb.checked = master.checked;
    });
    updateSelectedCount();
}

function updateSelectedCount() {
    const checkedBoxes = document.querySelectorAll('input[name="student_ids[]"]:checked');
    const totalSelected = checkedBoxes.length;
    
    // Update stats cards and counters
    document.getElementById('selected-counter').innerText = totalSelected;
    document.getElementById('queue-count').innerText = totalSelected;
    
    // Toggle bulk control bar display
    const bulkBar = document.getElementById('bulkPrintBar');
    if (totalSelected > 0) {
        bulkBar.style.display = 'flex';
        // Adjust for sidebar width
        adjustBulkBarWidth();
    } else {
        bulkBar.style.display = 'none';
        document.getElementById('check-all').checked = false;
    }
}

function adjustBulkBarWidth() {
    const sidebar = document.querySelector('.admin-sidebar');
    const bulkBar = document.getElementById('bulkPrintBar');
    if (sidebar && bulkBar) {
        const sidebarWidth = sidebar.offsetWidth;
        bulkBar.style.left = sidebarWidth + 'px';
    }
}

// Adjust bulk bar position on resize
window.addEventListener('resize', adjustBulkBarWidth);

function clearBulkQueue() {
    const checkboxes = document.querySelectorAll('input[name="student_ids[]"]');
    checkboxes.forEach(cb => {
        cb.checked = false;
    });
    document.getElementById('check-all').checked = false;
    updateSelectedCount();
}

// Modal open/close helpers
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Swap content for dynamic preview
function previewIdCard(student) {
    const studId = student.admission_no || student.roll_no;
    document.getElementById('preview-student-id').innerText = studId;
    document.getElementById('preview-session').innerText = student.session || '2025-26';
    
    // Handle Photo Fallback
    const photoImg = document.getElementById('preview-photo');
    if (student.photo_path) {
        photoImg.src = '../' + student.photo_path;
    } else {
        photoImg.src = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 120' fill='%23cbd5e1'><rect width='100' height='120' fill='%23f1f5f9'/><circle cx='50' cy='45' r='20' fill='%2394a3b8'/><path d='M 10,110 C 10,80 25,75 50,75 C 75,75 90,80 90,110 Z' fill='%2394a3b8'/></svg>";
    }
    
    document.getElementById('preview-name').innerText = student.name.toUpperCase();
    document.getElementById('preview-father').innerText = student.father_name || 'N/A';
    document.getElementById('preview-class').innerText = student.class || 'N/A';
    document.getElementById('preview-roll').innerText = student.roll_no || 'N/A';
    
    // Address Assembler
    let addressStr = student.address || '';
    if (!addressStr && student.village_area) {
        addressStr = 'Vill-' + student.village_area;
        if (student.post_office) addressStr += ', Po-' + student.post_office;
        if (student.police_station) addressStr += ', Ps-' + student.police_station;
        if (student.district) addressStr += ', ' + student.district;
        if (student.state) addressStr += ', ' + student.state;
        if (student.pin_code) addressStr += ' - ' + student.pin_code;
    }
    document.getElementById('preview-address').innerText = addressStr || 'N/A';
    
    // Contact Info Fallback
    document.getElementById('preview-contact').innerText = student.phone || student.whatsapp_no || 'N/A';
    
    // Generate QR Code dynamically containing ID, Name, Class, and Roll
    const qrData = "ID: " + studId + "\nName: " + student.name + "\nClass: " + student.class + "\nRoll: " + student.roll_no;
    document.getElementById('preview-qrcode').src = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" + encodeURIComponent(qrData);
    
    // Map Print & PDF Action triggers dynamically
    document.getElementById('modal-print-btn').onclick = function() {
        window.open('print-id-card.php?id=' + student.id, '_blank');
    };
    
    document.getElementById('modal-download-pdf-btn').onclick = function() {
        downloadPDF(student.name);
    };
    
    openModal('previewIdCardModal');
}

// Download PDF using html2pdf
function downloadPDF(studentName) {
    const element = document.getElementById('preview-id-card-content');
    
    // Settings configuration for html2pdf to generate card-sized PDF
    const opt = {
        margin:       0,
        filename:     'ID_Card_' + studentName.replace(/\s+/g, '_') + '.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 3, useCORS: true }, // Higher scale for ultra-sharp rendering
        jsPDF:        { unit: 'in', format: [3.65, 5.75], orientation: 'portrait' } // Exact credit-card margin ratio
    };
    
    // Temporarily apply print classes to fix shadows/rounded borders in PDF output
    element.style.boxShadow = 'none';
    element.style.border = '1.5px solid #0c5bbb';
    
    html2pdf().set(opt).from(element).save().then(() => {
        // Restore screen shadows after generation finishes
        element.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.12)';
        element.style.border = '1px solid rgba(0, 0, 0, 0.15)';
    });
}
</script>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
