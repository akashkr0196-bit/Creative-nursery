<?php
// Include admin header layout
require_once 'includes/admin-header.php';

$success = '';
$error = '';

// Check for session flash messages
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $school_name = sanitize($_POST['school_name']);
    $school_email = sanitize($_POST['school_email']);
    $school_phone = sanitize($_POST['school_phone']);
    $school_address = sanitize($_POST['school_address']);
    $about_summary = sanitize($_POST['about_summary']);
    $facebook_url = sanitize($_POST['facebook_url']);
    $twitter_url = sanitize($_POST['twitter_url']);
    $youtube_url = sanitize($_POST['youtube_url']);

    if (empty($school_name) || empty($school_email) || empty($school_phone) || empty($school_address) || empty($about_summary)) {
        $error = "All metadata fields are required.";
    } else {
        try {
            // Update settings table
            $stmt = $pdo->prepare("UPDATE settings SET 
                school_name = ?, 
                school_email = ?, 
                school_phone = ?, 
                school_address = ?, 
                about_summary = ?, 
                facebook_url = ?, 
                twitter_url = ?, 
                youtube_url = ? 
                WHERE id = 1");
            
            $stmt->execute([
                $school_name, 
                $school_email, 
                $school_phone, 
                $school_address, 
                $about_summary, 
                $facebook_url, 
                $twitter_url, 
                $youtube_url
            ]);

            $_SESSION['flash_success'] = "Portal settings updated successfully!";
            redirect('settings.php');
        } catch (PDOException $e) {
            $error = "Failed to save settings: " . $e->getMessage();
        }
    }
}

// Fetch current settings (re-query to ensure fresh data)
$settings_stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$current_settings = $settings_stmt->fetch();
?>

<!-- Title Area -->
<div style="margin-bottom: 30px;">
    <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Portal Settings</h2>
    <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Configure global parameters, contact information, social links, and public profile descriptions.</p>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Main Settings Card Layout -->
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Global School Information</h2>
    </div>

    <form action="" method="POST">
        <!-- Name, Phone, Email Row -->
        <div style="display: grid; grid-template-columns: 1.2fr 0.9fr 0.9fr; gap: 20px; margin-bottom: 15px;">
            <div class="form-group">
                <label for="school_name">School Name</label>
                <input type="text" id="school_name" name="school_name" class="form-control" value="<?php echo isset($current_settings['school_name']) ? sanitize($current_settings['school_name']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="school_phone">Contact Phone</label>
                <input type="text" id="school_phone" name="school_phone" class="form-control" value="<?php echo isset($current_settings['school_phone']) ? sanitize($current_settings['school_phone']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="school_email">Contact Email</label>
                <input type="email" id="school_email" name="school_email" class="form-control" value="<?php echo isset($current_settings['school_email']) ? sanitize($current_settings['school_email']) : ''; ?>" required>
            </div>
        </div>

        <!-- Address Textarea -->
        <div class="form-group">
            <label for="school_address">Campus Physical Address</label>
            <textarea id="school_address" name="school_address" class="form-control" rows="3" required><?php echo isset($current_settings['school_address']) ? sanitize($current_settings['school_address']) : ''; ?></textarea>
        </div>

        <!-- About Description -->
        <div class="form-group">
            <label for="about_summary">School Summary (Home / Footer Welcome Note)</label>
            <textarea id="about_summary" name="about_summary" class="form-control" rows="5" required><?php echo isset($current_settings['about_summary']) ? sanitize($current_settings['about_summary']) : ''; ?></textarea>
            <span style="font-size: 0.8rem; color: var(--admin-text-muted);">This text appears on the homepage welcome note and footer biography sections.</span>
        </div>

        <!-- Social Media Profiles -->
        <div class="admin-card-header" style="margin-top: 40px; margin-bottom: 20px;">
            <h2>Social Media Links</h2>
        </div>

        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 15px;">
            <div class="form-group">
                <label for="facebook_url"><i class="fa-brands fa-facebook" style="color: #1877f2;"></i> Facebook Link</label>
                <input type="url" id="facebook_url" name="facebook_url" class="form-control" placeholder="https://facebook.com/..." value="<?php echo isset($current_settings['facebook_url']) ? sanitize($current_settings['facebook_url']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="twitter_url"><i class="fa-brands fa-twitter" style="color: #1da1f2;"></i> Twitter Link</label>
                <input type="url" id="twitter_url" name="twitter_url" class="form-control" placeholder="https://twitter.com/..." value="<?php echo isset($current_settings['twitter_url']) ? sanitize($current_settings['twitter_url']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="youtube_url"><i class="fa-brands fa-youtube" style="color: #ff0000;"></i> Youtube Channel Link</label>
                <input type="url" id="youtube_url" name="youtube_url" class="form-control" placeholder="https://youtube.com/..." value="<?php echo isset($current_settings['youtube_url']) ? sanitize($current_settings['youtube_url']) : ''; ?>">
            </div>
        </div>

        <!-- Actions -->
        <div class="form-actions" style="margin-top: 30px; border-top: 1px solid var(--admin-border); padding-top: 20px;">
            <button type="submit" name="save_settings" class="btn btn-primary" style="padding: 12px 30px; font-size: 1rem;">
                <i class="fa-solid fa-floppy-disk"></i> Save Portal Settings
            </button>
        </div>
    </form>
</div>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
