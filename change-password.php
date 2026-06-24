<?php
require_once 'includes/db.php';

// Determine if any portal user is logged in
$logged_in = false;
$role = '';
$user_id = null;
$username = '';

if (isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true) {
    $logged_in = true;
    $role = 'student';
    $user_id = $_SESSION['student_id'];
    $username = $_SESSION['student_roll'];
} elseif (isset($_SESSION['parent_logged_in']) && $_SESSION['parent_logged_in'] === true) {
    $logged_in = true;
    $role = 'parent';
    $user_id = $_SESSION['parent_id'];
    $username = $_SESSION['parent_name'];
} elseif (isset($_SESSION['teacher_logged_in']) && $_SESSION['teacher_logged_in'] === true) {
    $logged_in = true;
    $role = 'teacher';
    $user_id = $_SESSION['teacher_id'];
    $username = $_SESSION['teacher_name'];
}

// Redirect if not logged in
if (!$logged_in) {
    redirect('index.php');
}

// Redirect if they have already changed their password
if (isset($_SESSION['first_login_changed']) && $_SESSION['first_login_changed'] == 1) {
    if ($role === 'student') redirect('student-dashboard.php');
    if ($role === 'parent') redirect('parent-dashboard.php');
    if ($role === 'teacher') redirect('teacher-dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_pwd_btn'])) {
    $new_pass = $_POST['new_password'];
    $conf_pass = $_POST['confirm_password'];

    if (empty($new_pass) || empty($conf_pass)) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($new_pass) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($new_pass !== $conf_pass) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            if ($role === 'student') {
                $stmt = $pdo->prepare("UPDATE student_accounts SET password = ?, temp_password = NULL, first_login_changed = 1 WHERE student_id = ?");
                $stmt->execute([$hashed, $user_id]);
                $_SESSION['first_login_changed'] = 1;
                $_SESSION['flash_success'] = 'Password changed successfully! Welcome to your student portal.';
                redirect('student-dashboard.php');
            } elseif ($role === 'parent') {
                $stmt = $pdo->prepare("UPDATE parent_accounts SET password = ?, temp_password = NULL, first_login_changed = 1 WHERE id = ?");
                $stmt->execute([$hashed, $user_id]);
                $_SESSION['first_login_changed'] = 1;
                $_SESSION['flash_success'] = 'Password changed successfully! Welcome to your parent portal.';
                redirect('parent-dashboard.php');
            } elseif ($role === 'teacher') {
                $stmt = $pdo->prepare("UPDATE teacher_accounts SET password = ?, temp_password = NULL, first_login_changed = 1 WHERE id = ?");
                $stmt->execute([$hashed, $user_id]);
                $_SESSION['first_login_changed'] = 1;
                $_SESSION['flash_success'] = 'Password changed successfully! Welcome to your teacher portal.';
                redirect('teacher-dashboard.php');
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch settings for global school name
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$sys_settings = $settings_stmt->fetch();
$school_name = isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Setup Password - <?php echo $school_name; ?></title>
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
    .alert-info {
      background: #eff6ff;
      border: 1px solid #bfdbfe;
      color: #1e3a8a;
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 0.9rem;
    }
  </style>
</head>
<body>
  <?php include 'includes/header.php'; ?>

  <main class="login-container">
    <div class="login-card-custom">
      <div class="login-header-custom">
        <img src="assets/images/logo.png" alt="<?php echo $school_name; ?> Logo" class="login-logo-img">
        <h2>Setup New Password</h2>
        <p>This is your first login. Please choose a strong password to secure your account.</p>
      </div>

      <div class="alert-info">
        <i class="fa-solid fa-user-shield"></i> Logging in as <strong><?php echo ucfirst($role); ?>: <?php echo sanitize($username); ?></strong>.
      </div>

      <?php if ($error): ?>
        <div class="alert-error">
          <i class="fa-solid fa-circle-exclamation"></i>
          <?php echo sanitize($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="change-password.php">
        <div class="form-group">
          <label for="new_password">New Password</label>
          <div class="input-wrapper">
            <i class="fa-solid fa-key"></i>
            <input type="password" name="new_password" id="new_password" class="input-control" placeholder="Minimum 6 characters" required autofocus />
          </div>
        </div>

        <div class="form-group">
          <label for="confirm_password">Confirm New Password</label>
          <div class="input-wrapper">
            <i class="fa-solid fa-lock"></i>
            <input type="password" name="confirm_password" id="confirm_password" class="input-control" placeholder="Retype new password" required />
          </div>
        </div>

        <button type="submit" name="change_pwd_btn" class="btn-submit-login">
          <i class="fa-solid fa-check"></i> Save & Continue
        </button>
      </form>
    </div>
  </main>

  <?php include 'includes/footer.php'; ?>
</body>
</html>
