<?php
// Include admin header layout (verifies login, connects DB)
require_once 'includes/admin-header.php';

$success = '';
$error = '';

// Handle session flash messages
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// 1. CLEAR LOGS ACTION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_logs'])) {
    try {
        $pdo->exec("DELETE FROM login_audit_logs");
        $_SESSION['flash_success'] = "All login audit logs cleared successfully.";
        redirect('audit-logs.php');
    } catch (PDOException $e) {
        $error = "Failed to clear logs: " . $e->getMessage();
    }
}

// 2. SEARCH & FILTERS SETUP
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$role_filter = isset($_GET['role']) ? sanitize($_GET['role']) : '';

$params = [];
$where_clauses = [];

if ($search !== '') {
    $where_clauses[] = "(username LIKE ? OR ip_address LIKE ? OR user_agent LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status !== '') {
    $where_clauses[] = "status = ?";
    $params[] = $status;
}

if ($role_filter !== '') {
    $where_clauses[] = "role = ?";
    $params[] = $role_filter;
}

$where_sql = '';
if (count($where_clauses) > 0) {
    $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
}

// 3. PAGINATION
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 50;
$offset = ($page - 1) * $limit;

try {
    // Count total rows matching filters
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM login_audit_logs $where_sql");
    $count_stmt->execute($params);
    $total_rows = $count_stmt->fetchColumn();
    $total_pages = ceil($total_rows / $limit);
    if ($page > $total_pages && $total_pages > 0) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }

    // Fetch matching log entries
    $logs_stmt = $pdo->prepare("SELECT * FROM login_audit_logs $where_sql ORDER BY id DESC LIMIT $limit OFFSET $offset");
    $logs_stmt->execute($params);
    $logs = $logs_stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database search error: " . $e->getMessage();
    $logs = [];
    $total_rows = 0;
    $total_pages = 0;
}
?>

<!-- Title Area with Actions -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Login Audit Logs</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Monitor system authentication attempts, check IP locations, track logins, and investigate suspicious activities.</p>
    </div>
    
    <?php if ($total_rows > 0): ?>
        <form method="POST" action="" onsubmit="return confirm('Are you sure you want to permanently clear all login audit logs? This action cannot be undone.');">
            <button type="submit" name="clear_logs" class="btn btn-danger" style="display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-trash-can"></i> Clear All Logs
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

<!-- Filter & Search Card -->
<div class="admin-card" style="margin-bottom: 25px; padding: 20px;">
    <form method="GET" action="audit-logs.php" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 15px; align-items: end;">
        <div>
            <label style="font-size: 0.85rem; font-weight: 600; color: var(--admin-text-dark); display: block; margin-bottom: 6px;">Search Log Parameters</label>
            <div style="position: relative;">
                <input type="text" name="search" class="form-control" placeholder="Search username, IP address, or browser..." value="<?php echo sanitize($search); ?>" style="padding-left: 35px;">
                <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--admin-text-muted);"></i>
            </div>
        </div>
        
        <div>
            <label style="font-size: 0.85rem; font-weight: 600; color: var(--admin-text-dark); display: block; margin-bottom: 6px;">User Role</label>
            <select name="role" class="form-control">
                <option value="">All Roles</option>
                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="teacher" <?php echo $role_filter === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Student</option>
                <option value="parent" <?php echo $role_filter === 'parent' ? 'selected' : ''; ?>>Parent</option>
            </select>
        </div>
        
        <div>
            <label style="font-size: 0.85rem; font-weight: 600; color: var(--admin-text-dark); display: block; margin-bottom: 6px;">Status</label>
            <select name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="success" <?php echo $status === 'success' ? 'selected' : ''; ?>>Success</option>
                <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
            </select>
        </div>
        
        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary" style="height: 42px;"><i class="fa-solid fa-filter"></i> Filter</button>
            <?php if ($search !== '' || $status !== '' || $role_filter !== ''): ?>
                <a href="audit-logs.php" class="btn btn-secondary" style="height: 42px; display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-rotate"></i> Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Logs Data Card -->
<div class="admin-card" style="padding: 0; overflow: hidden; margin-bottom: 40px;">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 80px;">Log ID</th>
                    <th style="width: 180px;">Date & Time</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>IP Address</th>
                    <th>User Agent / Browser Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($logs) === 0): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--admin-text-muted); padding: 50px;">
                            <i class="fa-solid fa-shield-halved" style="font-size: 2.2rem; color: var(--admin-border); margin-bottom: 12px; display: block;"></i>
                            No login audit logs found matching the filters.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><span style="font-size: 0.85rem; color: var(--admin-text-muted);">#<?php echo $log['id']; ?></span></td>
                            <td>
                                <strong style="font-size: 0.88rem;"><?php echo date('M d, Y', strtotime($log['attempted_at'])); ?></strong>
                                <div style="font-size: 0.78rem; color: var(--admin-text-muted);"><?php echo date('h:i A', strtotime($log['attempted_at'])); ?></div>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div class="admin-avatar" style="width: 28px; height: 28px; font-size: 0.85rem;">
                                        <?php echo strtoupper(substr($log['username'], 0, 1)); ?>
                                    </div>
                                    <strong><?php echo sanitize($log['username']); ?></strong>
                                </div>
                            </td>
                            <td>
                                <?php
                                $role_colors = [
                                    'admin' => 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
                                    'teacher' => 'background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0;',
                                    'student' => 'background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;',
                                    'parent' => 'background: #f5f3ff; color: #5b21b6; border: 1px solid #ddd6fe;'
                                ];
                                $style = $role_colors[strtolower($log['role'])] ?? 'background: var(--admin-bg); color: var(--admin-text-dark);';
                                ?>
                                <span class="badge" style="text-transform: capitalize; padding: 4px 10px; font-size: 0.78rem; font-weight: 600; border-radius: 4px; <?php echo $style; ?>">
                                    <?php echo sanitize($log['role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (strtolower($log['status']) === 'success'): ?>
                                    <span class="badge badge-success" style="display: inline-flex; align-items: center; gap: 4px;"><i class="fa-solid fa-circle-check"></i> Success</span>
                                <?php else: ?>
                                    <span class="badge badge-danger" style="display: inline-flex; align-items: center; gap: 4px;"><i class="fa-solid fa-circle-exclamation"></i> Failed</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <code style="background: var(--admin-bg); padding: 4px 8px; border-radius: 4px; font-size: 0.85rem; border: 1px solid var(--admin-border);">
                                    <?php echo sanitize($log['ip_address']); ?>
                                </code>
                            </td>
                            <td>
                                <div style="max-width: 320px; font-size: 0.82rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--admin-text-dark);" title="<?php echo sanitize($log['user_agent']); ?>">
                                    <?php
                                    $ua = $log['user_agent'];
                                    if (strpos($ua, 'Chrome') !== false) {
                                        echo '<i class="fa-brands fa-chrome" style="color: #4285f4; margin-right: 4px;"></i> Chrome';
                                    } elseif (strpos($ua, 'Safari') !== false) {
                                        echo '<i class="fa-brands fa-safari" style="color: #00bcd4; margin-right: 4px;"></i> Safari';
                                    } elseif (strpos($ua, 'Firefox') !== false) {
                                        echo '<i class="fa-brands fa-firefox-browser" style="color: #ff9800; margin-right: 4px;"></i> Firefox';
                                    } elseif (strpos($ua, 'Edge') !== false) {
                                        echo '<i class="fa-brands fa-edge" style="color: #0078d7; margin-right: 4px;"></i> Edge';
                                    } else {
                                        echo '<i class="fa-solid fa-globe" style="color: var(--admin-text-muted); margin-right: 4px;"></i> Other/API';
                                    }
                                    // Append trimmed user agent
                                    echo ' (' . substr(sanitize($ua), 0, 45) . '...)';
                                    ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination Render -->
    <?php if ($total_pages > 1): ?>
        <style>
            .pagination-container {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 15px 24px;
                border-top: 1px solid var(--admin-border);
                flex-wrap: wrap;
                gap: 12px;
                background-color: var(--admin-card-bg);
            }
            .pagination-info {
                font-size: 0.9rem;
                color: var(--admin-text-muted);
            }
            .pagination-list {
                display: flex;
                gap: 6px;
                list-style: none;
                margin: 0;
                padding: 0;
            }
            .pagination-item a {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 34px;
                height: 34px;
                padding: 0 8px;
                border-radius: var(--radius-sm);
                border: 1px solid var(--admin-border);
                color: var(--admin-text-dark);
                text-decoration: none;
                font-size: 0.88rem;
                font-weight: 500;
                transition: var(--transition);
                background-color: var(--admin-card-bg);
            }
            .pagination-item a:hover {
                border-color: var(--admin-primary);
                color: var(--admin-primary);
                background-color: var(--admin-bg);
            }
            .pagination-item.active a {
                background-color: var(--admin-primary);
                border-color: var(--admin-primary);
                color: white;
            }
            .pagination-item.disabled a {
                opacity: 0.5;
                pointer-events: none;
                background-color: var(--admin-bg);
            }
        </style>
        
        <div class="pagination-container">
            <div class="pagination-info">
                Showing <strong><?php echo $offset + 1; ?></strong> to <strong><?php echo min($offset + $limit, $total_rows); ?></strong> of <strong><?php echo $total_rows; ?></strong> logs
            </div>
            <ul class="pagination-list">
                <!-- First Page -->
                <li class="pagination-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status); ?>&page=1" title="First Page"><i class="fa-solid fa-angles-left"></i></a>
                </li>
                
                <!-- Prev Page -->
                <li class="pagination-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status); ?>&page=<?php echo $page - 1; ?>" title="Previous"><i class="fa-solid fa-angle-left"></i></a>
                </li>
                
                <!-- Numbered Pages -->
                <?php
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                for ($p = $start_page; $p <= $end_page; $p++):
                ?>
                    <li class="pagination-item <?php echo $p === $page ? 'active' : ''; ?>">
                        <a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status); ?>&page=<?php echo $p; ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
                
                <!-- Next Page -->
                <li class="pagination-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status); ?>&page=<?php echo $page + 1; ?>" title="Next"><i class="fa-solid fa-angle-right"></i></a>
                </li>
                
                <!-- Last Page -->
                <li class="pagination-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <a href="?search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status); ?>&page=<?php echo $total_pages; ?>" title="Last Page"><i class="fa-solid fa-angles-right"></i></a>
                </li>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
