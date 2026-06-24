<?php
require_once 'includes/db.php';

$error = '';
$student = null;
$result = null;
$marks = [];

$roll_no = isset($_GET['roll_no']) ? sanitize($_GET['roll_no']) : '';
$term = isset($_GET['term']) ? sanitize($_GET['term']) : 'Final Term Exam';

if ($roll_no !== '') {
    try {
        // Query student
        $stmt = $pdo->prepare("SELECT * FROM students WHERE roll_no = ? LIMIT 1");
        $stmt->execute([$roll_no]);
        $student = $stmt->fetch();
        
        if (!$student) {
            $error = 'No student found with Roll Number: ' . $roll_no;
        } else {
            // Query results
            $stmt = $pdo->prepare("SELECT r.*, s.name as student_name, s.class as student_class FROM results r JOIN students s ON s.id = r.student_id WHERE s.roll_no = ? AND r.term = ? LIMIT 1");
            $stmt->execute([$roll_no, $term]);
            $result = $stmt->fetch();
            
            if (!$result) {
                $error = 'No results found for student with Roll Number ' . $roll_no . ' under ' . $term;
            } else {
                $marks = json_decode($result['marks_json'], true);
            }
        }
    } catch (Exception $e) {
        $error = 'An error occurred while fetching results: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Results Lookup - <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Custom Styling for the Results page */
    .results-search-container {
      max-width: 980px;
      margin: 20px auto 60px;
      padding: 0 20px;
    }
    .search-card {
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.4);
      border-radius: 16px;
      padding: 35px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
      margin-bottom: 40px;
    }
    .search-title {
      font-size: 2.2rem;
      font-weight: 800;
      color: #0b1a30;
      margin-bottom: 8px;
      text-align: center;
    }
    .search-subtitle {
      font-size: 1.05rem;
      color: #64748b;
      margin-bottom: 28px;
      text-align: center;
    }
    .search-form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr auto;
      gap: 20px;
      align-items: center;
    }
    @media (max-width: 768px) {
      .search-form-grid {
        grid-template-columns: 1fr;
      }
    }
    .form-group-custom {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .form-group-custom label {
      font-weight: 650;
      font-size: 0.95rem;
      color: #334155;
    }
    .form-input-custom {
      padding: 14px 18px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 1rem;
      background: white;
      transition: all 0.2s ease;
    }
    .form-input-custom:focus {
      outline: none;
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }
    .btn-search-custom {
      background: #0066cc;
      color: white;
      border: none;
      padding: 14px 30px;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      height: 50px;
      margin-top: 26px;
      transition: all 0.2s ease;
      justify-content: center;
    }
    @media (max-width: 768px) {
      .btn-search-custom {
        margin-top: 0;
      }
    }
    .btn-search-custom:hover {
      background: #0052a3;
      transform: translateY(-1px);
    }
    
    /* Report Card Styles */
    .report-card-wrap {
      background: #fff;
      border: 3px solid #0f172a;
      border-radius: 16px;
      padding: 45px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.06);
      position: relative;
    }
    .report-card-header {
      text-align: center;
      border-bottom: 2px solid #e2e8f0;
      padding-bottom: 24px;
      margin-bottom: 24px;
    }
    .report-card-header .school-logo-icon {
      font-size: 3.5rem;
      color: #eab308;
      margin-bottom: 12px;
    }
    .report-card-header h2 {
      font-size: 2.4rem;
      font-weight: 850;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin: 0 0 8px;
    }
    .report-card-header p {
      font-size: 1rem;
      color: #475569;
      margin: 4px 0;
    }
    .report-title-strip {
      background: #0f172a;
      color: #fff;
      text-align: center;
      padding: 10px;
      font-weight: 750;
      font-size: 1.2rem;
      letter-spacing: 2px;
      text-transform: uppercase;
      margin-bottom: 28px;
      border-radius: 6px;
    }
    .student-info-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 18px;
      margin-bottom: 35px;
      background: #f8fafc;
      padding: 24px;
      border-radius: 12px;
      border: 1px dashed #cbd5e1;
    }
    @media (max-width: 600px) {
      .student-info-grid {
        grid-template-columns: 1fr;
      }
    }
    .info-item {
      display: flex;
      font-size: 1.05rem;
    }
    .info-label {
      width: 150px;
      font-weight: 700;
      color: #475569;
    }
    .info-value {
      color: #0f172a;
      flex: 1;
    }
    .marks-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 35px;
    }
    .marks-table th, .marks-table td {
      border: 1px solid #cbd5e1;
      padding: 14px 18px;
      text-align: left;
    }
    .marks-table th {
      background: #f1f5f9;
      font-weight: 750;
      color: #0f172a;
      text-transform: uppercase;
      font-size: 0.9rem;
      letter-spacing: 0.5px;
    }
    .marks-table td {
      font-size: 1rem;
    }
    .marks-table tr:hover {
      background: #f8fafc;
    }
    .summary-box-wrap {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      margin-bottom: 45px;
    }
    @media (max-width: 600px) {
      .summary-box-wrap {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    .summary-box {
      border: 1px solid #cbd5e1;
      padding: 20px;
      text-align: center;
      border-radius: 10px;
      background: #f8fafc;
      box-shadow: inset 0 1px 3px rgba(0,0,0,0.02);
    }
    .summary-title {
      font-size: 0.85rem;
      font-weight: 700;
      color: #64748b;
      text-transform: uppercase;
      margin-bottom: 8px;
    }
    .summary-value {
      font-size: 1.6rem;
      font-weight: 850;
      color: #0f172a;
    }
    .status-pass {
      color: #16a34a;
    }
    .status-fail {
      color: #dc2626;
    }
    
    .signatures-section {
      display: flex;
      justify-content: space-between;
      margin-top: 70px;
      padding-top: 25px;
      border-top: 1.5px solid #e2e8f0;
    }
    .sig-line {
      text-align: center;
      width: 200px;
    }
    .sig-line .line {
      border-bottom: 1px solid #0f172a;
      height: 40px;
      margin-bottom: 10px;
    }
    .sig-line .label {
      font-size: 0.9rem;
      font-weight: 700;
      color: #475569;
    }
    
    .action-row {
      display: flex;
      justify-content: flex-end;
      gap: 15px;
      margin-top: 25px;
    }
    .btn-print {
      background: #0f172a;
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 8px;
      font-weight: 650;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 10px;
      transition: all 0.2s ease;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
    }
    .btn-print:hover {
      background: #1e293b;
      transform: translateY(-1px);
    }
    
    /* Print Styles */
    @media print {
      body {
        background: #fff !important;
        color: #000 !important;
      }
      .navbar, .footer, .results-search-container .search-card, .action-row, .btn-print {
        display: none !important;
      }
      .results-search-container {
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
      }
      .report-card-wrap {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
      }
    }
  </style>
</head>
<body>
  <?php include 'includes/header.php'; ?>

  <!-- Page Hero Section -->
  <section class="page-hero">
      <div class="container">
          <div class="page-hero-title">
              <h1>Academic Results</h1>
              <ul class="breadcrumb">
                  <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                  <li class="breadcrumb-item active">Results</li>
              </ul>
          </div>
      </div>
  </section>

  <main class="results-search-container">
    <div class="search-card">
      <h1 class="search-title">Academic Results Portal</h1>
      <p class="search-subtitle">Access your play school child's academic reports and grades online.</p>
      
      <form method="GET" action="results.php">
        <div class="search-form-grid">
          <div class="form-group-custom">
            <label for="roll_no">Student Roll Number</label>
            <input type="text" name="roll_no" id="roll_no" class="form-input-custom" placeholder="e.g. 2026001" value="<?php echo htmlspecialchars($roll_no, ENT_QUOTES, 'UTF-8'); ?>" required />
          </div>
          
          <div class="form-group-custom">
            <label for="term">Select Term</label>
            <select name="term" id="term" class="form-input-custom">
              <option value="Final Term Exam" <?php echo $term === 'Final Term Exam' ? 'selected' : ''; ?>>Final Term Exam</option>
              <option value="Mid Term Exam" <?php echo $term === 'Mid Term Exam' ? 'selected' : ''; ?>>Mid Term Exam</option>
            </select>
          </div>
          
          <button type="submit" class="btn-search-custom">
            <i class="fa-solid fa-magnifying-glass"></i> Search Report
          </button>
        </div>
      </form>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger" style="margin-bottom: 40px; border-radius: 8px; padding: 18px; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5;">
        <i class="fa-solid fa-circle-exclamation" style="margin-right: 8px;"></i>
        <?php echo sanitize($error); ?>
      </div>
    <?php endif; ?>

    <?php if ($student && $result): ?>
      <div class="report-card-wrap">
        <div class="report-card-header">
          <div class="school-logo-icon">
            <i class="fa-solid fa-graduation-cap"></i>
          </div>
          <h2><?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></h2>
          <p><?php echo isset($sys_settings['school_address']) ? sanitize($sys_settings['school_address']) : '123 Education Lane, Creative Valley, CA 90210'; ?></p>
          <p>Email: <?php echo isset($sys_settings['school_email']) ? sanitize($sys_settings['school_email']) : 'info@creativebanta.edu'; ?> | Phone: <?php echo isset($sys_settings['school_phone']) ? sanitize($sys_settings['school_phone']) : '+1 (555) 019-2834'; ?></p>
        </div>
        
        <div class="report-title-strip">
          Academic Marksheet (<?php echo sanitize($result['term']); ?>)
        </div>
        
        <div style="display: flex; gap: 20px; align-items: stretch; margin-bottom: 35px; flex-wrap: wrap;">
          <div class="student-info-grid" style="flex-grow: 1; margin-bottom: 0; display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; background: #f8fafc; padding: 24px; border-radius: 12px; border: 1px dashed #cbd5e1; flex: 1; min-width: 280px;">
            <div class="info-item">
              <span class="info-label">Student Name:</span>
              <span class="info-value"><strong><?php echo sanitize($student['name']); ?></strong></span>
            </div>
            <div class="info-item">
              <span class="info-label">Roll Number:</span>
              <span class="info-value"><?php echo sanitize($student['roll_no']); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">Class:</span>
              <span class="info-value"><?php echo sanitize($student['class']); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">Father's Name:</span>
              <span class="info-value"><?php echo sanitize($student['father_name'] ?? 'N/A'); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">Mother's Name:</span>
              <span class="info-value"><?php echo sanitize($student['mother_name'] ?? 'N/A'); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">Address:</span>
              <span class="info-value"><?php echo sanitize($student['address'] ?? 'N/A'); ?></span>
            </div>
          </div>
          <div class="report-photo-card" style="width: 130px; border: 1px dashed #cbd5e1; border-radius: 12px; background: #f8fafc; padding: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <img src="<?php echo !empty($student['photo_path']) && file_exists($student['photo_path']) ? sanitize($student['photo_path']) : 'assets/images/default-avatar.png'; ?>" style="width: 100%; height: 130px; object-fit: cover; border-radius: 8px; border: 1px solid #cbd5e1;" alt="Student Photo">
          </div>
        </div>
        
        <table class="marks-table">
          <thead>
            <tr>
              <th>Subject / Activity Name</th>
              <th style="width: 130px; text-align: center;">Max Marks</th>
              <th style="width: 130px; text-align: center;">Passing Marks</th>
              <th style="width: 160px; text-align: center;">Marks Obtained</th>
              <th style="width: 130px; text-align: center;">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($marks as $subject => $details): 
              $max = $details['max'] ?? 100;
              $obtained = $details['marks'] ?? 0;
              $pass_min = ceil($max * 0.4); // 40% passing
              $sub_status = $obtained >= $pass_min ? 'Pass' : 'Fail';
            ?>
              <tr>
                <td><strong><?php echo sanitize($subject); ?></strong></td>
                <td style="text-align: center;"><?php echo sanitize($max); ?></td>
                <td style="text-align: center;"><?php echo $pass_min; ?></td>
                <td style="text-align: center; font-weight: 700; color: #0b1a30;"><?php echo sanitize($obtained); ?></td>
                <td style="text-align: center;">
                  <span style="font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 0.85rem; 
                    background: <?php echo $sub_status === 'Pass' ? '#dcfce7; color: #15803d;' : '#fee2e2; color: #b91c1c;'; ?>">
                    <?php echo $sub_status; ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        
        <div class="summary-box-wrap">
          <div class="summary-box">
            <div class="summary-title">Total Marks</div>
            <div class="summary-value"><?php echo sanitize($result['total_marks']); ?></div>
          </div>
          <div class="summary-box">
            <div class="summary-title">Percentage</div>
            <div class="summary-value"><?php echo sanitize($result['percentage']); ?>%</div>
          </div>
          <div class="summary-box">
            <div class="summary-title">Grade</div>
            <div class="summary-value" style="color: #0066cc;"><?php echo sanitize($result['grade']); ?></div>
          </div>
          <div class="summary-box">
            <div class="summary-title">Result Status</div>
            <div class="summary-value <?php echo $result['status'] === 'pass' ? 'status-pass' : 'status-fail'; ?>">
              <?php echo strtoupper(sanitize($result['status'])); ?>
            </div>
          </div>
        </div>
        
        <div class="signatures-section">
          <div class="sig-line">
            <div class="line"></div>
            <div class="label">Class Teacher</div>
          </div>
          <div class="sig-line">
            <div class="line"></div>
            <div class="label">Exam In-Charge</div>
          </div>
          <div class="sig-line">
            <div class="line"></div>
            <div class="label">Principal Signature</div>
          </div>
        </div>
      </div>
      
      <div class="action-row">
        <button onclick="window.print()" class="btn-print">
          <i class="fa-solid fa-print"></i> Print Report Card
        </button>
      </div>
    <?php endif; ?>
  </main>

  <?php include 'includes/footer.php'; ?>
</body>
</html>
