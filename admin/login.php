<?php
// Include db connection (starts session)
require_once '../includes/db.php';

// Redirect if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    redirect('dashboard.php');
}

$error = '';
if (isset($_GET['timeout'])) {
    $error = 'Your session has expired due to inactivity. Please log in again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_btn'])) {
    $username = sanitize($_POST['username']);
    $password = $_POST['password']; // Don't sanitize passwords as they can contain special characters
    $remember = isset($_POST['remember_me']);

    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // Check lockout status
        $lockout_seconds = check_lockout($pdo, 'admins', 'username', $username);
        if ($lockout_seconds !== false) {
            $mins = ceil($lockout_seconds / 60);
            $error = "This account is temporarily locked due to too many failed attempts. Please try again in $mins minutes.";
            log_login_attempt($pdo, $username, 'admin', 'locked');
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
                $stmt->execute([$username]);
                $admin = $stmt->fetch();

                if ($admin && password_verify($password, $admin['password'])) {
                    // Reset lockout
                    handle_successful_login($pdo, 'admins', 'username', $username);

                    // Set session variables
                    session_regenerate_id(true);
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_first_login_changed'] = (int)$admin['first_login_changed'];

                    // Prevent session hijacking
                    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];

                    // Log audit
                    log_login_attempt($pdo, $username, 'admin', 'success');

                    // Remember Me setup
                    if ($remember) {
                        setup_remember_me($pdo, 'admin', $admin['id']);
                    }

                    // Redirect to dashboard or change password
                    if ($admin['first_login_changed'] == 0) {
                        redirect('change-password.php');
                    } else {
                        redirect('dashboard.php');
                    }
                } else {
                    $is_locked = handle_failed_login($pdo, 'admins', 'username', $username);
                    log_login_attempt($pdo, $username, 'admin', 'failed');
                    
                    if ($is_locked) {
                        $error = 'Invalid username or password. Account has been locked out for 15 minutes due to 5 failed attempts.';
                    } else {
                        $error = 'Invalid username or password.';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Database error. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Creative Nursery</title>
    <!-- CSS stylesheet for Admin Panel -->
    <link rel="stylesheet" href="../assets/css/admin.css">
    <!-- Font Awesome for modern UI icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="login-body">

    <div class="login-card">
        <div class="login-header">
            <img src="../assets/images/logo.png" alt="Creative Nursery Logo" style="height: 72px; width: auto; margin-bottom: 12px; display: block; margin-left: auto; margin-right: auto;">
            <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-top: 5px;">
                Administration
            </h2>
            <p>Sign in to manage your school portal</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px; font-weight: 500; font-size: 0.9rem; padding: 10px 14px; border-radius: var(--radius-sm); background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Enter Username" required autofocus autocomplete="username">
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Enter Password" required autocomplete="current-password">
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 8px; margin-bottom: 25px;">
                <input type="checkbox" name="remember_me" id="remember_me" style="width: auto; cursor: pointer;">
                <label for="remember_me" style="font-weight: 500; font-size: 0.9rem; color: var(--admin-text-muted); cursor: pointer; user-select: none; margin: 0;">Remember Me</label>
            </div>

            <button type="submit" name="login_btn" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 1rem; border-radius: var(--radius-sm); font-weight: 600;">
                Log In <i class="fa-solid fa-right-to-bracket"></i>
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="../index.php" style="font-size: 0.9rem; color: var(--admin-text-muted); text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: var(--transition);">
                <i class="fa-solid fa-arrow-left-long"></i> Back to website
            </a>
        </div>
    </div>

</body>
</html>
