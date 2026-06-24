<?php
require_once '../includes/db.php';

// Verify admin is logged in
check_admin_login();

$type = isset($_GET['type']) ? sanitize($_GET['type']) : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (empty($type) || $id <= 0) {
    die("Invalid request parameters.");
}

$name = '';
$username = '';
$temp_pass = '';
$login_type = '';

try {
    if ($type === 'student') {
        $stmt = $pdo->prepare("SELECT sa.*, s.name FROM student_accounts sa JOIN students s ON s.id = sa.student_id WHERE sa.id = ? OR sa.student_id = ? LIMIT 1");
        $stmt->execute([$id, $id]);
        $res = $stmt->fetch();
        if ($res) {
            $name = $res['name'];
            $username = $res['username'];
            $temp_pass = $res['temp_password'];
            $login_type = 'Student Portal';
        }
    } elseif ($type === 'parent') {
        $stmt = $pdo->prepare("SELECT * FROM parent_accounts WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        if ($res) {
            $name = $res['parent_name'];
            $username = $res['phone'];
            $temp_pass = $res['temp_password'];
            $login_type = 'Parent Portal';
        }
    } elseif ($type === 'teacher') {
        $stmt = $pdo->prepare("SELECT * FROM teacher_accounts WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        if ($res) {
            $name = $res['teacher_name'];
            $username = $res['employee_id'] ?: $res['phone'];
            $temp_pass = $res['temp_password'];
            $login_type = 'Teacher Portal';
        }
    } elseif ($type === 'admin') {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        if ($res) {
            $name = 'System Administrator (' . $res['username'] . ')';
            $username = $res['username'];
            $temp_pass = $res['temp_password'];
            $login_type = 'Administrative Control Panel';
        }
    }
} catch (PDOException $e) {
    die("Database retrieval error: " . $e->getMessage());
}

if (empty($username)) {
    die("Record not found or credentials not initialized.");
}

// Dynamically construct website base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$script_name = $_SERVER['SCRIPT_NAME'];
$project_path = str_replace('/admin/print-credentials.php', '', $script_name);
$website_url = $protocol . $host . $project_path . '/';

// Fetch settings for school logo and details
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();
$school_name = isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Credentials - <?php echo sanitize($name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap');
        
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 40px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .no-print-bar {
            width: 100%;
            max-width: 500px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            border: none;
        }

        .btn-primary {
            background-color: #0d2c54;
            color: white;
        }

        .btn-primary:hover {
            background-color: #1e40af;
        }

        .btn-secondary {
            background-color: #e2e8f0;
            color: #334155;
        }

        .btn-secondary:hover {
            background-color: #cbd5e1;
        }

        .credential-slip {
            width: 100%;
            max-width: 500px;
            background-color: white;
            border: 2px dashed #94a3b8;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            box-sizing: border-box;
            position: relative;
        }

        .slip-header {
            text-align: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }

        .school-title {
            font-size: 1.4rem;
            font-weight: 800;
            color: #0d2c54;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }

        .slip-subtitle {
            font-size: 0.85rem;
            color: #64748b;
            font-weight: 500;
            margin: 0;
            letter-spacing: 0.5px;
        }

        .slip-title {
            font-size: 1.1rem;
            color: #c99e10;
            font-weight: 700;
            margin-top: 10px;
            margin-bottom: 0;
            text-transform: uppercase;
        }

        .credential-grid {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 25px;
        }

        .credential-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px dashed #f1f5f9;
        }

        .credential-label {
            font-weight: 500;
            color: #64748b;
            font-size: 0.95rem;
        }

        .credential-value {
            font-weight: 700;
            color: #0d2c54;
            font-size: 1rem;
            text-align: right;
        }

        .value-pass {
            font-family: monospace;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 1.05rem;
        }

        .instructions {
            background-color: #fafafa;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            padding: 15px;
            font-size: 0.85rem;
            color: #475569;
            line-height: 1.5;
        }

        .instructions h4 {
            margin: 0 0 8px 0;
            color: #0d2c54;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .instructions ol {
            margin: 0;
            padding-left: 20px;
        }

        .instructions li {
            margin-bottom: 5px;
        }

        .slip-footer {
            text-align: center;
            margin-top: 25px;
            font-size: 0.75rem;
            color: #94a3b8;
            font-weight: 500;
        }

        @media print {
            body {
                background-color: white;
                padding: 0;
                display: block;
            }
            .no-print-bar {
                display: none !important;
            }
            .credential-slip {
                box-shadow: none;
                margin: 0 auto;
                border-color: #475569;
            }
        }
    </style>
</head>
<body>

    <div class="no-print-bar">
        <a href="javascript:window.close();" class="btn btn-secondary"><i class="fa-solid fa-xmark"></i> Close Window</a>
        <button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Print Slip</button>
    </div>

    <div class="credential-slip">
        <div class="slip-header">
            <h1 class="school-title"><?php echo sanitize($school_name); ?></h1>
            <p class="slip-subtitle">OFFICIAL ACCESS CREDENTIALS SHEET</p>
            <div class="slip-title"><?php echo $login_type; ?></div>
        </div>

        <div class="credential-grid">
            <div class="credential-row">
                <span class="credential-label">Name:</span>
                <span class="credential-value"><?php echo sanitize($name); ?></span>
            </div>
            <div class="credential-row">
                <span class="credential-label">Website URL:</span>
                <span class="credential-value" style="font-size: 0.9rem; font-weight: 600; color: #2563eb;"><?php echo sanitize($website_url); ?></span>
            </div>
            <div class="credential-row">
                <span class="credential-label">Username / ID:</span>
                <span class="credential-value" style="color: #2563eb;"><?php echo sanitize($username); ?></span>
            </div>
            <div class="credential-row">
                <span class="credential-label">Temporary Password:</span>
                <span class="credential-value value-pass"><?php echo sanitize($temp_pass ?: 'Already changed / Not set'); ?></span>
            </div>
        </div>

        <div class="instructions">
            <h4><i class="fa-solid fa-circle-info"></i> How to Login:</h4>
            <ol>
                <li>Open the Website URL shown above in any modern web browser.</li>
                <li>Navigate to the corresponding login page (e.g. Student / Parent / Teacher Login).</li>
                <li>Enter your Username / ID and the Temporary Password exactly as shown above.</li>
                <li><strong>Important:</strong> On your very first login, the system will prompt you to change your password for security purposes. Choose a strong, private password.</li>
            </ol>
        </div>

        <div class="slip-footer">
            Generated automatically by <?php echo sanitize($school_name); ?> ERP System. Keep this secure.
        </div>
    </div>

</body>
</html>
