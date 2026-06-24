<?php
// Include database connection (starts session)
require_once '../includes/db.php';

// Verify admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    redirect('login.php');
}

// Redirect if already changed
if (isset($_SESSION['admin_first_login_changed']) && $_SESSION['admin_first_login_changed'] === 1) {
    redirect('dashboard.php');
}

$error = '';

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
            $stmt = $pdo->prepare("UPDATE admins SET password = ?, temp_password = NULL, first_login_changed = 1 WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['admin_id']]);
            
            $_SESSION['admin_first_login_changed'] = 1;
            $_SESSION['flash_success'] = 'Administrator password changed successfully!';
            redirect('dashboard.php');
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Password - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="login-body">

    <div class="login-card">
        <div class="login-header">
            <img src="../assets/images/logo.png" alt="Creative Nursery Logo" style="height: 72px; width: auto; margin-bottom: 12px; display: block; margin-left: auto; margin-right: auto;">
            <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-top: 5px;">
                Secure Administration
            </h2>
            <p>Setup your new secure admin password</p>
        </div>

        <div class="alert alert-info" style="margin-bottom: 20px; font-size: 0.9rem; padding: 10px 14px; border-radius: var(--radius-sm); background-color: #cff4fc; color: #055160; border: 1px solid #b6effb;">
            <i class="fa-solid fa-circle-info"></i> First login detected for <strong><?php echo sanitize($_SESSION['admin_username']); ?></strong>. Please update your password to proceed.
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px; font-weight: 500; font-size: 0.9rem; padding: 10px 14px; border-radius: var(--radius-sm); background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7;">
                <i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Minimum 6 characters" required autofocus>
            </div>

            <div class="form-group" style="margin-bottom: 25px;">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Retype new password" required>
            </div>

            <button type="submit" name="change_pwd_btn" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 1rem; border-radius: var(--radius-sm); font-weight: 600;">
                Save & Continue <i class="fa-solid fa-check"></i>
            </button>
        </form>
    </div>

</body>
</html>
