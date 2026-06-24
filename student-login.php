<?php
require_once 'includes/db.php';

$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();
$school_name = isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery';

$error = '';
if (isset($_GET['timeout'])) {
    $error = 'Your session has expired due to inactivity. Please log in again.';
}

if (isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true) {
    redirect('student-dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password']; // Don't sanitize password to preserve special characters
    $remember = isset($_POST['remember_me']);

    if (empty($username) || empty($password)) {
        $error = 'Please enter both Student ID and password.';
    } else {
        // 1. Check lockout status
        $lockout_seconds = check_lockout($pdo, 'student_accounts', 'username', $username);
        if ($lockout_seconds !== false) {
            $mins = ceil($lockout_seconds / 60);
            $error = "This account is temporarily locked due to too many failed attempts. Please try again in $mins minutes.";
            log_login_attempt($pdo, $username, 'student', 'locked');
        } else {
            try {
                $stmt = $pdo->prepare("SELECT sa.*, s.name, s.roll_no, s.class 
                                       FROM student_accounts sa 
                                       JOIN students s ON s.id = sa.student_id 
                                       WHERE sa.username = ? LIMIT 1");
                $stmt->execute([$username]);
                $account = $stmt->fetch();

                if ($account && password_verify($password, $account['password'])) {
                    // Reset lockout
                    handle_successful_login($pdo, 'student_accounts', 'username', $username);
                    
                    // Session security & values
                    session_regenerate_id(true);
                    $_SESSION['student_logged_in'] = true;
                    $_SESSION['student_id'] = $account['student_id'];
                    $_SESSION['student_name'] = $account['name'];
                    $_SESSION['student_roll'] = $account['roll_no'];
                    $_SESSION['student_class'] = $account['class'];
                    $_SESSION['first_login_changed'] = (int)$account['first_login_changed'];
                    
                    // Prevent hijack sessions
                    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];

                    // Log audit
                    log_login_attempt($pdo, $username, 'student', 'success');

                    // Remember Me cookie setup
                    if ($remember) {
                        setup_remember_me($pdo, 'student', $account['student_id']);
                    }

                    redirect('student-dashboard.php');
                } else {
                    // Handle failure and lockout checks
                    $is_locked = handle_failed_login($pdo, 'student_accounts', 'username', $username);
                    log_login_attempt($pdo, $username, 'student', 'failed');
                    
                    if ($is_locked) {
                        $error = 'Invalid Student ID or password. Account has been locked out for 15 minutes due to 5 failed attempts.';
                    } else {
                        $error = 'Invalid Student ID or password.';
                    }
                }
            } catch (Exception $e) {
                $error = 'Login error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Student Login - <?php echo $school_name; ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .login-container {
      max-width: 480px;
      margin: 140px auto 80px;
      padding: 0 20px;
    }
    .login-card-custom {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.5);
      border-radius: 16px;
      padding: 40px;
      box-shadow: 0 10px 45px rgba(0, 0, 0, 0.08);
    }
    .login-header-custom {
      text-align: center;
      margin-bottom: 30px;
    }
    .login-logo-img {
      width: 72px;
      height: 72px;
      object-fit: contain;
      margin: 0 auto 16px;
      display: block;
    }
    .login-header-custom .icon-box {
      width: 60px;
      height: 60px;
      background: rgba(13, 44, 84, 0.05);
      color: var(--primary-color);
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      font-size: 1.8rem;
      margin: 0 auto 16px;
    }
    .login-header-custom h2 {
      font-size: 1.8rem;
      font-weight: 800;
      color: var(--primary-color);
      margin: 0 0 6px;
    }
    .login-header-custom p {
      font-size: 0.95rem;
      color: var(--text-muted);
    }
    .form-group {
      margin-bottom: 20px;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .form-group label {
      font-weight: 650;
      font-size: 0.9rem;
      color: #334155;
    }
    .input-wrapper {
      position: relative;
    }
    .input-wrapper i {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
    }
    .input-control {
      width: 100%;
      padding: 12px 16px 12px 42px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 1rem;
      transition: all 0.2s ease;
    }
    .input-control:focus {
      outline: none;
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }
    .btn-submit-login {
      background: var(--primary-color);
      color: white;
      border: none;
      padding: 14px;
      width: 100%;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      margin-top: 10px;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    .btn-submit-login:hover {
      background: var(--primary-light);
      transform: translateY(-1px);
    }
    .alert-error {
      background: #fee2e2;
      border: 1px solid #fca5a5;
      color: #b91c1c;
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 0.95rem;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .login-helper {
      margin-top: 24px;
      padding: 16px;
      background: #f8fafc;
      border-radius: 8px;
      border: 1px dashed #e2e8f0;
      font-size: 0.85rem;
      color: #64748b;
    }
    .login-helper strong {
      color: var(--primary-color);
    }
  </style>
</head>
<body>
  <?php include 'includes/header.php'; ?>

  <main class="login-container">
    <div class="login-card-custom">
      <div class="login-header-custom">
        <img src="assets/images/logo.png" alt="<?php echo $school_name; ?> Logo" class="login-logo-img">
        <h2>Student Login</h2>
        <p>Access your school portal dashboard & library</p>
      </div>

      <?php if ($error): ?>
        <div class="alert-error">
          <i class="fa-solid fa-circle-exclamation"></i>
          <?php echo sanitize($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="student-login.php">
        <div class="form-group">
          <label for="username">Student ID</label>
          <div class="input-wrapper">
            <i class="fa-solid fa-id-card"></i>
            <input type="text" name="username" id="username" class="input-control" placeholder="e.g. STD2026001" required />
          </div>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-wrapper">
            <i class="fa-solid fa-lock"></i>
            <input type="password" name="password" id="password" class="input-control" placeholder="Enter password" required />
          </div>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 20px;">
          <input type="checkbox" name="remember_me" id="remember_me" style="width: auto; cursor: pointer;" />
          <label for="remember_me" style="font-weight: 500; font-size: 0.9rem; color: #475569; cursor: pointer; user-select: none; margin: 0;">Remember Me</label>
        </div>

        <button type="submit" class="btn-submit-login">
          <i class="fa-solid fa-sign-in-alt"></i> Login to Portal
        </button>
      </form>

      <div class="login-helper">
        <i class="fa-solid fa-circle-info"></i> <strong>Portal Access:</strong><br>
        Please contact the school administration office to obtain your Student ID and login credentials.
      </div>
    </div>
  </main>

  <?php include 'includes/footer.php'; ?>
</body>
</html>
