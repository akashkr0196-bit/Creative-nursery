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

// Handle Add Gallery Photo Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_photo'])) {
    $title = sanitize($_POST['title']);
    $category = sanitize($_POST['category']);

    // File Upload handling
    $image = $_FILES['image'];
    $image_path = '';

    if (empty($title) || empty($category)) {
        $error = "Title and Category are required.";
    } elseif ($image['error'] !== UPLOAD_ERR_OK) {
        $error = "Please upload a photo.";
    } else {
        // Validate image type
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        $file_ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_exts)) {
            $error = "Invalid image type. Only JPG, JPEG, PNG, and WEBP formats are allowed.";
        } else {
            // Generate unique filename
            $new_filename = 'gallery_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
            $upload_dir = '../uploads/gallery/';
            $target_file = $upload_dir . $new_filename;

            if (move_uploaded_file($image['tmp_name'], $target_file)) {
                // Save path relative to root: 'uploads/gallery/filename.ext'
                $image_path = 'uploads/gallery/' . $new_filename;

                try {
                    $stmt = $pdo->prepare("INSERT INTO gallery (title, image_path, category) VALUES (?, ?, ?)");
                    $stmt->execute([$title, $image_path, $category]);
                    $_SESSION['flash_success'] = "Photo uploaded successfully!";
                    redirect('gallery.php');
                } catch (PDOException $e) {
                    // Clean up file if database failed
                    unlink($target_file);
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Failed to upload image file.";
            }
        }
    }
}

// Handle Delete Photo Request
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        // Fetch image path to delete file from directory
        $stmt = $pdo->prepare("SELECT image_path FROM gallery WHERE id = ?");
        $stmt->execute([$delete_id]);
        $photo = $stmt->fetch();

        if ($photo) {
            // Delete image file
            if (!empty($photo['image_path']) && file_exists('../' . $photo['image_path'])) {
                unlink('../' . $photo['image_path']);
            }

            // Delete database row
            $del_stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
            $del_stmt->execute([$delete_id]);
            $_SESSION['flash_success'] = "Photo removed from gallery successfully!";
        } else {
            $_SESSION['flash_error'] = "Photo record not found.";
        }
        redirect('gallery.php');
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Failed to delete photo.";
        redirect('gallery.php');
    }
}

// Fetch all gallery items
$gallery_items_stmt = $pdo->query("SELECT * FROM gallery ORDER BY created_at DESC");
$gallery_items = $gallery_items_stmt->fetchAll();
?>

<!-- Title Area with Actions -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Manage Campus Gallery</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Upload new campus images, organize photos by category, and delete snapshots from the public gallery page.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('addPhotoModal')">
        <i class="fa-solid fa-file-image"></i> Upload Photo
    </button>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Image Gallery Grid Card -->
<div class="admin-card">
    <?php if (!empty($gallery_items)): ?>
        <div class="admin-gallery-grid">
            <?php foreach ($gallery_items as $item): ?>
                <div class="admin-gallery-item">
                    <img src="../<?php echo sanitize($item['image_path']); ?>" alt="<?php echo sanitize($item['title']); ?>">
                    <div class="admin-gallery-info">
                        <div>
                            <p title="<?php echo sanitize($item['title']); ?>"><?php echo sanitize($item['title']); ?></p>
                            <span class="badge badge-info" style="font-size: 0.7rem; padding: 2px 6px; margin-top: 4px; display: inline-block;">
                                <?php echo sanitize($item['category']); ?>
                            </span>
                        </div>
                        <a href="gallery.php?delete=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm" style="padding: 6px 8px; border-radius: 50%; width: 32px; height: 32px; display: flex; justify-content: center; align-items: center;" onclick="return confirmDelete('Are you sure you want to delete this image?');" title="Delete image">
                            <i class="fa-solid fa-trash-can" style="font-size: 0.85rem;"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; color: var(--admin-text-muted); padding: 40px 20px;">
            <i class="fa-solid fa-images" style="font-size: 3rem; color: var(--admin-border); margin-bottom: 15px; display: block;"></i>
            No photos uploaded to the database yet. Click "Upload Photo" to build your gallery.
        </div>
    <?php endif; ?>
</div>

<!-- ================= UPLOAD PHOTO MODAL ================= -->
<div class="modal" id="addPhotoModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Upload Campus Photo</h3>
            <span class="modal-close" onclick="closeModal('addPhotoModal')">&times;</span>
        </div>
        <div class="modal-body">
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Photo Title / Caption</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Science Fair, Sports Day Goal" required>
                </div>
                <div class="form-group" style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 20px;">
                    <div>
                        <label for="image">Choose Image</label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*" onchange="previewImage(this, 'add-photo-preview')" required>
                    </div>
                    <div>
                        <label for="category">Category</label>
                        <select id="category" name="category" class="form-control" required>
                            <option value="General">General</option>
                            <option value="Academics">Academics</option>
                            <option value="Sports">Sports</option>
                            <option value="Events">Events</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <img id="add-photo-preview" class="image-preview" src="" alt="Live Preview">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeModal('addPhotoModal')">Cancel</button>
                    <button type="submit" name="add_photo" class="btn btn-primary">Upload to Gallery</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Automatic open modal shortcut from shortcuts on dashboard -->
<?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            openModal('addPhotoModal');
        });
    </script>
<?php endif; ?>

<?php
// Include admin footer layout
require_once 'includes/admin-footer.php';
?>
