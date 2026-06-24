<?php
// Include header
require_once 'includes/header.php';

// Initialize search variables
$search_query = isset($_GET['search']) ? sanitize($_GET['search']) : '';

try {
    if (!empty($search_query)) {
        // Query with search filter
        $stmt = $pdo->prepare("SELECT * FROM notices WHERE title LIKE ? OR content LIKE ? ORDER BY is_pinned DESC, created_at DESC");
        $stmt->execute(["%{$search_query}%", "%{$search_query}%"]);
    } else {
        // Fetch all notices
        $stmt = $pdo->query("SELECT * FROM notices ORDER BY is_pinned DESC, created_at DESC");
    }
    $all_notices = $stmt->fetchAll();
} catch (PDOException $e) {
    $all_notices = [];
    $error_msg = "Database error: " . $e->getMessage();
}
?>

<!-- Custom Styling for public notices page -->
<style>
    .notices-layout {
        max-width: 900px;
        margin: 40px auto 60px auto;
    }

    .search-bar-container {
        background-color: var(--bg-white);
        padding: 24px;
        border-radius: var(--border-radius-lg);
        box-shadow: var(--shadow-sm);
        border: 2px solid var(--border-color);
        margin-bottom: 40px;
        display: flex;
        gap: 15px;
        align-items: center;
    }

    .search-form {
        display: flex;
        width: 100%;
        gap: 12px;
    }

    .search-input-group {
        position: relative;
        flex-grow: 1;
    }

    .search-input-group i {
        position: absolute;
        left: 18px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        font-size: 1.1rem;
    }

    .search-control {
        width: 100%;
        padding: 12px 16px 12px 48px;
        border: 2px solid var(--border-color);
        border-radius: 30px;
        font-family: var(--font-body);
        font-size: 0.95rem;
        background-color: var(--bg-light);
        transition: var(--transition);
    }

    .search-control:focus {
        outline: none;
        border-color: var(--pink-color);
        background-color: var(--bg-white);
        box-shadow: 0 0 0 3px rgba(255, 95, 162, 0.15);
    }

    .notice-card {
        background-color: var(--bg-white);
        padding: 35px;
        border-radius: var(--border-radius-lg);
        box-shadow: var(--shadow-sm);
        border: 2px solid var(--border-color);
        margin-bottom: 30px;
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }

    .notice-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }

    .notice-card.pinned {
        border: 3px solid var(--pink-color);
        background-color: #fff0f5;
        box-shadow: 0 10px 25px rgba(255, 95, 162, 0.15);
    }
    
    /* Alternating top borders for standard notices */
    .notice-card:not(.pinned):nth-child(3n+1) { border-top: 6px solid var(--green-color); }
    .notice-card:not(.pinned):nth-child(3n+2) { border-top: 6px solid var(--orange-color); }
    .notice-card:not(.pinned):nth-child(3n+3) { border-top: 6px solid var(--sky-blue); }

    .notice-meta {
        display: flex;
        align-items: center;
        gap: 15px;
        font-size: 0.85rem;
        color: var(--text-muted);
        margin-bottom: 15px;
        flex-wrap: wrap;
        font-weight: 600;
    }

    .notice-meta span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .notice-title {
        font-family: var(--font-heading);
        font-size: 1.5rem;
        color: var(--primary-color);
        margin-bottom: 15px;
        line-height: 1.3;
    }

    .notice-content {
        color: var(--text-dark);
        font-size: 0.98rem;
        line-height: 1.65;
        white-space: pre-line;
    }

    .clear-search-btn {
        background-color: #f1f5f9;
        color: #475569;
        border: 2px solid #cbd5e1;
        border-radius: 30px;
        padding: 10px 22px;
        font-weight: 700;
        font-size: 0.9rem;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .clear-search-btn:hover {
        background-color: #e2e8f0;
        transform: translateY(-2px);
    }

    @media (max-width: 600px) {
        .search-form {
            flex-direction: column;
        }
        .search-form button {
            width: 100%;
        }
        .clear-search-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<!-- Page Hero Section -->
<section class="page-hero" style="margin-bottom: 0; border-bottom: none;">
    <div class="container">
        <div class="page-hero-title">
            <h1>Notices & Announcements</h1>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Notices</li>
            </ul>
        </div>
    </div>
</section>

<!-- Wave Separator below Hero -->
<div class="section-wave wave-white-to-light" style="background-color: #0d2c54; height: 50px; margin-top: -2px;"></div>

<!-- Content Area -->
<section class="welcome-section" style="padding-top: 40px; padding-bottom: 80px; background-color: var(--bg-light);">
    <div class="container">
        <div class="notices-layout">
            
            <!-- Search and Filter Bar -->
            <div class="search-bar-container">
                <form action="notices.php" method="GET" class="search-form">
                    <div class="search-input-group">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="search" class="search-control" placeholder="Search notices by keyword or title..." value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>
                    <button type="submit" class="btn btn-apply-admission" style="border: none; padding: 10px 24px; font-size: 0.95rem; cursor: pointer;"><i class="fa-solid fa-filter"></i> Search</button>
                    <?php if (!empty($search_query)): ?>
                        <a href="notices.php" class="clear-search-btn"><i class="fa-solid fa-rotate-left"></i> Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Notices Board Listings -->
            <div class="notices-list">
                <?php if (!empty($all_notices)): ?>
                    <?php foreach ($all_notices as $notice): ?>
                        <article class="notice-card <?php echo $notice['is_pinned'] ? 'pinned' : ''; ?>">
                            
                            <div class="notice-meta">
                                <span>
                                    <i class="fa-solid fa-calendar-day" style="color: var(--pink-color);"></i> 
                                    <?php echo date('F d, Y', strtotime($notice['created_at'])); ?>
                                </span>
                                <span>
                                    <i class="fa-solid fa-clock" style="color: var(--sky-blue);"></i> 
                                    <?php echo date('h:i A', strtotime($notice['created_at'])); ?>
                                </span>
                                <?php if ($notice['is_pinned']): ?>
                                    <span class="playful-badge" style="margin: 0; padding: 4px 12px; font-size: 0.75rem;">
                                        <i class="fa-solid fa-thumbtack"></i> Pinned
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <h2 class="notice-title"><?php echo sanitize($notice['title']); ?></h2>
                            
                            <div class="notice-content">
                                <?php echo sanitize($notice['content']); ?>
                            </div>
                            
                            <?php if (!empty($notice['image_path'])): ?>
                                <div class="notice-attachment" style="margin-top: 20px; padding-top: 20px; border-top: 2px dashed var(--border-color);">
                                    <?php 
                                    $ext = strtolower(pathinfo($notice['image_path'], PATHINFO_EXTENSION));
                                    if ($ext === 'pdf'): ?>
                                        <a href="<?php echo $notice['image_path']; ?>" target="_blank" class="btn btn-secondary" style="margin: 0; color: #ef4444; border-color: #ef4444; padding: 10px 20px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 8px; border-radius: 30px; font-weight: 700;">
                                            <i class="fa-solid fa-file-pdf" style="font-size: 1.2rem;"></i> View / Download PDF Circular
                                        </a>
                                    <?php else: ?>
                                        <div style="margin-top: 10px;">
                                            <a href="<?php echo $notice['image_path']; ?>" target="_blank" style="display: block; max-width: 320px; border-radius: var(--border-radius-md); overflow: hidden; border: 4px solid var(--border-color); margin-bottom: 12px; box-shadow: var(--shadow-sm); transition: var(--transition);">
                                                <img src="<?php echo $notice['image_path']; ?>" alt="Notice Attachment" style="width: 100%;">
                                            </a>
                                            <a href="<?php echo $notice['image_path']; ?>" target="_blank" style="font-size: 0.85rem; font-weight: 700; color: var(--primary-color); display: inline-flex; align-items: center; gap: 6px;">
                                                <i class="fa-solid fa-magnifying-glass-plus" style="color: var(--pink-color);"></i> View Full Size Image
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- No notices state -->
                    <div style="text-align: center; padding: 60px 20px; background-color: var(--bg-white); border-radius: var(--border-radius-lg); box-shadow: var(--shadow-md); border: 2px solid var(--border-color);">
                        <i class="fa-solid fa-bullhorn" style="font-size: 3.5rem; color: var(--pink-color); margin-bottom: 20px; display: block;"></i>
                        <h3 style="margin-bottom: 10px; font-family: var(--font-heading); color: var(--primary-color);">No Announcements Found</h3>
                        <p style="color: var(--text-muted); max-width: 450px; margin: 0 auto 20px auto; font-size: 0.95rem; line-height: 1.5;">
                            We couldn't find any circulars or updates matching your criteria. Try adjusting your search term or check back later for updates.
                        </p>
                        <?php if (!empty($search_query)): ?>
                            <a href="notices.php" class="btn btn-apply-admission" style="border: none; padding: 10px 24px; font-size: 0.95rem;"><i class="fa-solid fa-rotate-left"></i> View All Notices</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<?php
// Include footer
require_once 'includes/footer.php';
?>
