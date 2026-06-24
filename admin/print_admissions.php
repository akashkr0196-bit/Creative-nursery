<?php
// Include database connection
require_once '../includes/db.php';

// Verify admin login session
check_admin_login();

// Fetch school configuration settings
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();

// Get filter status from URL
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$allowed_statuses = ['pending', 'approved', 'rejected'];

if (!in_array($status_filter, $allowed_statuses)) {
    $status_filter = '';
}

// Fetch applications list
try {
    if ($status_filter) {
        $stmt = $pdo->prepare("SELECT * FROM admissions WHERE status = ? ORDER BY created_at DESC");
        $stmt->execute([$status_filter]);
    } else {
        $stmt = $pdo->query("SELECT * FROM admissions ORDER BY created_at DESC");
    }
    $applications = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission Applications Print View - <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative School'; ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --font-heading: 'Outfit', sans-serif;
            --font-body: 'Inter', sans-serif;
            --text-dark: #0f172a;
            --border-color: #cbd5e1;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: var(--font-body);
            color: var(--text-dark);
            background-color: #ffffff;
            padding: 40px;
            font-size: 11px;
            line-height: 1.4;
        }
        .print-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px double var(--border-color);
            padding-bottom: 20px;
        }
        .print-header h1 {
            font-family: var(--font-heading);
            font-size: 24px;
            color: #0d2c54;
            margin-bottom: 5px;
        }
        .print-header p {
            font-size: 13px;
            color: #475569;
        }
        .meta-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        .print-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .print-table th, .print-table td {
            border: 1px solid var(--border-color);
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
        }
        .print-table th {
            background-color: #f1f5f9;
            font-weight: 700;
            color: #0f172a;
        }
        .print-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .status-approved {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .status-rejected {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        /* Print Styles - Optimization for physical papers */
        @media print {
            body {
                padding: 0;
                font-size: 10px;
            }
            .no-print {
                display: none;
            }
            .print-header h1 {
                font-size: 20px;
            }
            .print-table th {
                background-color: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        /* Floating Print Action Overlay (Hidden during printing) */
        .print-control-overlay {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background-color: rgba(13, 44, 84, 0.9);
            color: #ffffff;
            padding: 15px 25px;
            border-radius: 30px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.3);
            display: flex;
            gap: 15px;
            align-items: center;
            z-index: 1000;
        }
        .print-btn {
            background-color: #c99e10;
            color: #0f172a;
            border: none;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            cursor: pointer;
            font-size: 11px;
            transition: all 0.2s ease;
        }
        .print-btn:hover {
            background-color: #b0890b;
        }
        .close-btn {
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
            font-size: 11px;
        }
        .close-btn:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <!-- Floating Trigger Controls (Omitted on printout) -->
    <div class="print-control-overlay no-print">
        <span>Admission Applications PDF View</span>
        <button class="print-btn" onclick="window.print()">Print / Save PDF</button>
        <a href="javascript:window.close()" class="close-btn">Close View</a>
    </div>

    <!-- Header area -->
    <div class="print-header">
        <h1><?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></h1>
        <p>Online Admission Applications Report (<?php echo $status_filter ? ucfirst($status_filter) : 'All'; ?>)</p>
    </div>

    <div class="meta-info">
        <div><strong>Total Records:</strong> <?php echo count($applications); ?></div>
        <div><strong>Report Date:</strong> <?php echo date('F d, Y - h:i A'); ?></div>
    </div>

    <!-- Print Table -->
    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 12%;">Application No</th>
                <th style="width: 15%;">Student Name</th>
                <th style="width: 8%;">Class</th>
                <th style="width: 15%;">Father's Name</th>
                <th style="width: 15%;">Mother's Name</th>
                <th style="width: 12%;">Phone Number</th>
                <th style="width: 11%;">Aadhar Number</th>
                <th style="width: 8%; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($applications)): ?>
                <?php foreach ($applications as $app): ?>
                    <tr>
                        <td><strong><?php echo sanitize($app['application_no']); ?></strong></td>
                        <td><strong><?php echo sanitize($app['name']); ?></strong></td>
                        <td><?php echo sanitize($app['class']); ?></td>
                        <td><?php echo sanitize($app['father_name']); ?></td>
                        <td><?php echo sanitize($app['mother_name']); ?></td>
                        <td>
                            <?php echo sanitize($app['phone']); ?>
                            <?php if (!empty($app['whatsapp_no'])): ?>
                                <br><span style="color: #059669;">WA: <?php echo sanitize($app['whatsapp_no']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo !empty($app['aadhar_no']) ? preg_replace('/(\d{4})(\d{4})(\d{4})/', '$1-$2-$3', sanitize($app['aadhar_no'])) : 'N/A'; ?>
                        </td>
                        <td style="text-align: center;">
                            <span class="status-badge status-<?php echo $app['status']; ?>">
                                <?php echo sanitize($app['status']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px; color: #64748b;">No records found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>
