<?php
// Include database connection
require_once '../includes/db.php';

// Verify admin login session
check_admin_login();

// Fetch school configuration settings
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();

// Fetch student list
$stmt = $pdo->query("SELECT * FROM students ORDER BY " . get_class_order_field('class') . ", roll_no ASC");
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Records Print View - <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative School'; ?></title>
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
        .status-active {
            background-color: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }
        .status-inactive {
            background-color: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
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
        <span>Student Records Directory PDF View</span>
        <button class="print-btn" onclick="window.print()">Print / Save PDF</button>
        <a href="javascript:window.close()" class="close-btn">Close View</a>
    </div>

    <!-- Header area -->
    <div class="print-header">
        <h1><?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></h1>
        <p>Student Academic Roster Directory</p>
    </div>

    <div class="meta-info">
        <div><strong>Total Enrolled Students:</strong> <?php echo count($students); ?></div>
        <div><strong>Report Date:</strong> <?php echo date('F d, Y - h:i A'); ?></div>
    </div>

    <!-- Print Table -->
    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 8%;">Roll No</th>
                <th style="width: 15%;">Student Name</th>
                <th style="width: 8%;">Class</th>
                <th style="width: 12%;">Father's Name</th>
                <th style="width: 12%;">Mother's Name</th>
                <th style="width: 12%;">Phone Number</th>
                <th style="width: 10%;">Aadhar Number</th>
                <th style="width: 15%;">Address</th>
                <th style="width: 8%; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($students)): ?>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><strong><?php echo sanitize($student['roll_no']); ?></strong></td>
                        <td><strong><?php echo sanitize($student['name']); ?></strong></td>
                        <td><?php echo sanitize($student['class']); ?></td>
                        <td><?php echo !empty($student['father_name']) ? sanitize($student['father_name']) : 'N/A'; ?></td>
                        <td><?php echo !empty($student['mother_name']) ? sanitize($student['mother_name']) : 'N/A'; ?></td>
                        <td>
                            <?php echo !empty($student['phone']) ? sanitize($student['phone']) : 'N/A'; ?>
                            <?php if (!empty($student['whatsapp_no'])): ?>
                                <br><span style="color: #16a34a; font-weight: 500;">WA: <?php echo sanitize($student['whatsapp_no']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo !empty($student['aadhar_no']) ? sanitize($student['aadhar_no']) : 'N/A'; ?></td>
                        <td><?php echo !empty($student['address']) ? sanitize($student['address']) : 'N/A'; ?></td>
                        <td style="text-align: center;">
                            <?php if ($student['status'] === 'active'): ?>
                                <span class="status-badge status-active">Active</span>
                            <?php else: ?>
                                <span class="status-badge status-inactive">Inactive</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" style="text-align: center;">No student records found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <script>
        // Trigger print window automatically when page loading is complete
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>
