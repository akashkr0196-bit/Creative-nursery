<?php
/**
 * Creative Nursery - System Verification & Status
 * Run this to verify everything is working correctly
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start verification
$checks = [
    'status' => 'success',
    'database' => 'checking...',
    'tables' => [],
    'permissions' => [],
    'message' => ''
];

// Database Connection Check
require_once 'includes/db.php';

if (isset($pdo) && $pdo instanceof PDO) {
    $checks['database'] = 'CONNECTED ✓';
    
    // Check tables
    try {
        $required_tables = ['admins', 'enquiries', 'gallery', 'notices', 'settings', 'staff'];
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($required_tables as $table) {
            $checks['tables'][$table] = in_array($table, $tables) ? 'EXISTS ✓' : 'MISSING ✗';
        }
        
        // Check admin
        $admin_stmt = $pdo->query("SELECT COUNT(*) as count FROM admins");
        $admin_result = $admin_stmt->fetch();
        $checks['admin_count'] = $admin_result['count'] . ' admin(s)';
        
        // Check notices
        $notices_stmt = $pdo->query("SELECT COUNT(*) as count FROM notices");
        $notices_result = $notices_stmt->fetch();
        $checks['notices_count'] = $notices_result['count'] . ' notice(s)';
        
    } catch (PDOException $e) {
        $checks['status'] = 'error';
        $checks['message'] = 'Database Error: ' . $e->getMessage();
    }
} else {
    $checks['status'] = 'error';
    $checks['database'] = 'CONNECTION FAILED ✗';
    $checks['message'] = 'Cannot connect to database. Check includes/db.php configuration.';
}

// Check upload directories
$upload_dirs = ['uploads/', 'uploads/gallery/', 'uploads/staff/'];
foreach ($upload_dirs as $dir) {
    if (file_exists($dir)) {
        $checks['permissions'][$dir] = is_writable($dir) ? 'WRITABLE ✓' : 'READ-ONLY ⚠';
    } else {
        $checks['permissions'][$dir] = 'MISSING ✗';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Creative Nursery - System Status</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 600px; margin: 50px auto; background: white; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); padding: 40px; }
        h1 { color: #333; margin-bottom: 30px; text-align: center; }
        .status-item { margin: 20px 0; padding: 15px; background: #f5f5f5; border-left: 4px solid #667eea; border-radius: 5px; }
        .status-item strong { color: #333; }
        .status-item .value { color: #667eea; font-weight: bold; }
        .success { border-left-color: #27ae60; color: #27ae60; }
        .error { border-left-color: #e74c3c; color: #e74c3c; }
        .warning { border-left-color: #f39c12; color: #f39c12; }
        .button-group { text-align: center; margin-top: 30px; }
        .btn { display: inline-block; padding: 12px 30px; margin: 10px; border: none; border-radius: 5px; text-decoration: none; font-size: 16px; cursor: pointer; }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #764ba2; }
        .note { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎓 Creative Nursery - System Status</h1>
        
        <div class="status-item <?php echo $checks['status'] === 'success' ? 'success' : 'error'; ?>">
            <strong>Overall Status:</strong> 
            <span class="value"><?php echo $checks['status'] === 'success' ? '✓ ALL SYSTEMS GO' : '✗ ERROR DETECTED'; ?></span>
        </div>

        <div class="status-item <?php echo strpos($checks['database'], 'CONNECTED') !== false ? 'success' : 'error'; ?>">
            <strong>Database Connection:</strong> 
            <span class="value"><?php echo $checks['database']; ?></span>
        </div>

        <?php if (!empty($checks['admin_count'])): ?>
        <div class="status-item success">
            <strong>Admin Accounts:</strong> 
            <span class="value"><?php echo $checks['admin_count']; ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($checks['notices_count'])): ?>
        <div class="status-item success">
            <strong>Sample Data:</strong> 
            <span class="value"><?php echo $checks['notices_count']; ?></span>
        </div>
        <?php endif; ?>

        <h3 style="margin-top: 25px; color: #333;">Database Tables:</h3>
        <?php foreach ($checks['tables'] as $table => $status): ?>
        <div class="status-item <?php echo strpos($status, 'EXISTS') !== false ? 'success' : 'error'; ?>">
            <strong><?php echo ucfirst($table); ?>:</strong> 
            <span class="value"><?php echo $status; ?></span>
        </div>
        <?php endforeach; ?>

        <h3 style="margin-top: 25px; color: #333;">Upload Directories:</h3>
        <?php foreach ($checks['permissions'] as $dir => $status): ?>
        <div class="status-item <?php echo strpos($status, 'WRITABLE') !== false ? 'success' : (strpos($status, 'MISSING') !== false ? 'error' : 'warning'); ?>">
            <strong><?php echo $dir; ?>:</strong> 
            <span class="value"><?php echo $status; ?></span>
        </div>
        <?php endforeach; ?>

        <?php if ($checks['status'] === 'error'): ?>
        <div class="note">
            <strong>⚠️ Error Detected:</strong><br>
            <?php echo $checks['message']; ?>
        </div>
        <?php else: ?>
        <div class="note">
            <strong>✓ Website is Live!</strong><br>
            Login with credentials: <br>
            <strong>Username:</strong> admin<br>
            <strong>Password:</strong> admin123<br>
            <a href="admin/login.php" style="color: #667eea; text-decoration: none;">Go to Admin Panel →</a>
        </div>
        <?php endif; ?>

        <div class="button-group">
            <a href="index.php" class="btn btn-primary">View Website</a>
            <a href="admin/login.php" class="btn btn-primary">Admin Panel</a>
        </div>
    </div>
</body>
</html>
