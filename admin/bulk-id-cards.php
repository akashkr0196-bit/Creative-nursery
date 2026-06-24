<?php
// Include database connection and auth
require_once '../includes/db.php';
check_admin_login();

// Fetch settings
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();

// Retrieve Student IDs from POST or GET
$student_ids = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_ids'])) {
    $student_ids = array_map('intval', $_POST['student_ids']);
} elseif (isset($_GET['student_ids']) && is_array($_GET['student_ids'])) {
    $student_ids = array_map('intval', $_GET['student_ids']);
} elseif (isset($_GET['id'])) {
    $student_ids = [(int)$_GET['id']];
}

if (empty($student_ids)) {
    die("No students selected for ID Card generation.");
}

// Fetch all selected student details in one query
$in_clause = implode(',', array_fill(0, count($student_ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM students WHERE id IN ($in_clause) AND status = 'active' ORDER BY " . get_class_order_field('class') . ", roll_no ASC");
$stmt->execute($student_ids);
$students = $stmt->fetchAll();

if (empty($students)) {
    die("No active student records found matching selection.");
}

// Default SVGs for Stamp and Signature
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Print ID Cards (<?php echo count($students); ?>)</title>
    <!-- Load shared ID Card styling -->
    <link rel="stylesheet" href="../assets/css/id-card.css">
    <style>
        body {
            background: #f1f5f9;
            margin: 0;
            padding: 20px;
            font-family: 'Outfit', sans-serif;
        }

        /* Screen Control Bar */
        .print-control-bar {
            background: #ffffff;
            padding: 12px 24px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .btn-control {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 8px 20px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }

        .btn-print {
            background-color: var(--admin-success);
            color: var(--admin-text-light);
        }

        .btn-print:hover {
            background-color: #059669;
        }

        .btn-close {
            background-color: #64748b;
            color: #ffffff;
        }

        .btn-close:hover {
            background-color: #475569;
        }

        /* Widescreen Bulk Layout Grid */
        .bulk-print-grid {
            display: grid;
            grid-template-columns: repeat(2, 350px);
            gap: 25px;
            justify-content: center;
            max-width: 800px;
            margin: 0 auto;
        }

        @media print {
            .print-control-bar {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .bulk-print-grid {
                display: grid;
                grid-template-columns: repeat(2, 350px) !important;
                gap: 15px 30px !important;
                width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .id-card {
                box-shadow: none !important;
                border: 1.5px solid #0c5bbb !important;
                page-break-inside: avoid !important;
                margin-bottom: 20px !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <!-- Screen Control Bar (Excluded from Print) -->
    <div class="print-control-bar no-print">
        <div>
            <h4 style="margin: 0; color: #1e293b;">Bulk ID Card Generator</h4>
            <p style="margin: 0; font-size: 0.8rem; color: #64748b;">Ready to print <strong><?php echo count($students); ?></strong> ID cards.</p>
        </div>
        <div style="display: flex; gap: 10px;">
            <button class="btn-control btn-print" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Print Queue
            </button>
            <button class="btn-control btn-close" onclick="window.close()">
                Close Window
            </button>
        </div>
    </div>

    <!-- Bulk ID Cards Print Grid -->
    <div class="bulk-print-grid">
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
                if (!empty($student['pin_code'])) $full_address .= ' - ' . $student['pin_code'];
            }

            // Generate QR Code data
            $qr_data = "ID: " . (!empty($student['admission_no']) ? $student['admission_no'] : $student['roll_no']) . "\nName: " . $student['name'] . "\nClass: " . $student['class'] . "\nRoll: " . $student['roll_no'];
            $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qr_data);
            ?>
            <div class="id-card">
                <!-- Pink Header -->
                <div class="id-card-header">
                    <img src="../<?php echo !empty($sys_settings['logo_path']) ? sanitize($sys_settings['logo_path']) : 'assets/images/logo.png'; ?>" alt="Logo" class="id-card-logo">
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
                    <span>Student Id : <strong><?php echo !empty($student['admission_no']) ? sanitize($student['admission_no']) : sanitize($student['roll_no']); ?></strong></span>
                    <span>SESSION <strong><?php echo !empty($student['session']) ? sanitize($student['session']) : '2025-26'; ?></strong></span>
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
                        
                        <?php if (!empty($student['photo_path']) && file_exists('../' . $student['photo_path'])): ?>
                            <img class="id-card-photo" src="../<?php echo sanitize($student['photo_path']); ?>" alt="Student Photo">
                        <?php else: ?>
                            <img class="id-card-photo" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 120' fill='%23cbd5e1'><rect width='100' height='120' fill='%23f1f5f9'/><circle cx='50' cy='45' r='20' fill='%2394a3b8'/><path d='M 10,110 C 10,80 25,75 50,75 C 75,75 90,80 90,110 Z' fill='%2394a3b8'/></svg>" alt="Student Photo">
                        <?php endif; ?>
                    </div>
                    
                    <!-- Student Name -->
                    <h2 class="id-card-student-name"><?php echo strtoupper(sanitize($student['name'])); ?></h2>
                    
                    <!-- Student Info Grid -->
                    <div class="id-card-details">
                        <div class="id-card-detail-row">
                            <span class="id-card-detail-label">Father/Guardian</span>
                            <span class="id-card-detail-separator">:</span>
                            <span class="id-card-detail-value"><?php echo !empty($student['father_name']) ? sanitize($student['father_name']) : 'N/A'; ?></span>
                        </div>
                        
                        <div class="id-card-detail-row-split">
                            <div class="id-card-detail-row">
                                <span class="id-card-detail-label" style="width: 50px;">Class</span>
                                <span class="id-card-detail-separator">:</span>
                                <span class="id-card-detail-value"><?php echo sanitize($student['class']); ?></span>
                            </div>
                            <div class="id-card-detail-row">
                                <span class="id-card-detail-label" style="width: 60px;">Roll No. -</span>
                                <span class="id-card-detail-value"><?php echo sanitize($student['roll_no']); ?></span>
                            </div>
                        </div>
                        
                        <div class="id-card-detail-row">
                            <span class="id-card-detail-label">Address</span>
                            <span class="id-card-detail-separator">:</span>
                            <span class="id-card-detail-value" style="font-size: 0.72rem; font-weight: 600; line-height: 1.25;"><?php echo !empty($full_address) ? sanitize($full_address) : 'N/A'; ?></span>
                        </div>
                        
                        <div class="id-card-detail-row">
                            <span class="id-card-detail-label">Contact</span>
                            <span class="id-card-detail-separator">:</span>
                            <span class="id-card-detail-value"><?php echo !empty($student['phone']) ? sanitize($student['phone']) : (!empty($student['whatsapp_no']) ? sanitize($student['whatsapp_no']) : 'N/A'); ?></span>
                        </div>
                    </div>
                    
                    <!-- Bottom QR & Signature Row -->
                    <div class="id-card-bottom-row">
                        <!-- QR Code Box -->
                        <div class="id-card-qrcode-box">
                            <img src="<?php echo $qr_url; ?>" alt="QR Code">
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
        <?php endforeach; ?>
    </div>

    <!-- Auto trigger browser print dialog -->
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 600);
        });
    </script>
</body>
</html>
