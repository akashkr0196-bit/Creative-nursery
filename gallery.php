<?php
// Include header
require_once 'includes/header.php';

// Fetch gallery items from database
$gallery_stmt = $pdo->query("SELECT * FROM gallery ORDER BY created_at DESC");
$gallery_items = $gallery_stmt->fetchAll();
?>

<!-- Page Hero Section -->
<section class="page-hero" style="margin-bottom: 0; border-bottom: none;">
    <div class="container">
        <div class="page-hero-title">
            <h1>Campus Gallery</h1>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Gallery</li>
            </ul>
        </div>
    </div>
</section>

<!-- Wave Separator below Hero -->
<div class="section-wave wave-white-to-light" style="background-color: #0d2c54; height: 50px; margin-top: -2px;"></div>

<!-- Custom styles for Gallery Polaroid Layout -->
<style>
    .gallery-filter {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-bottom: 40px;
        flex-wrap: wrap;
    }
    
    .gallery-filter .filter-btn {
        padding: 10px 24px;
        font-weight: 700;
        font-size: 0.95rem;
        border-radius: 30px;
        border: 2px solid var(--border-color);
        background-color: var(--bg-white);
        color: var(--text-dark);
        cursor: pointer;
        transition: var(--transition);
        font-family: var(--font-heading);
    }
    .gallery-filter .filter-btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }
    
    /* Category-specific active styles */
    .gallery-filter .filter-btn[data-filter="all"].active,
    .gallery-filter .filter-btn[data-filter="all"]:hover {
        background-color: var(--pink-color);
        color: #ffffff;
        border-color: var(--pink-color);
    }
    .gallery-filter .filter-btn[data-filter="Academics"].active,
    .gallery-filter .filter-btn[data-filter="Academics"]:hover {
        background-color: var(--green-color);
        color: #ffffff;
        border-color: var(--green-color);
    }
    .gallery-filter .filter-btn[data-filter="Sports"].active,
    .gallery-filter .filter-btn[data-filter="Sports"]:hover {
        background-color: var(--orange-color);
        color: #ffffff;
        border-color: var(--orange-color);
    }
    .gallery-filter .filter-btn[data-filter="Events"].active,
    .gallery-filter .filter-btn[data-filter="Events"]:hover {
        background-color: var(--yellow-color);
        color: var(--primary-color);
        border-color: var(--yellow-color);
    }

    /* Polaroid Layout Cards */
    .gallery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 30px;
    }

    .gallery-item {
        background-color: #ffffff;
        border-radius: var(--border-radius-md);
        padding: 12px 12px 18px 12px;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
        transition: var(--transition);
        cursor: pointer;
        display: flex;
        flex-direction: column;
        height: auto;
    }
    
    .gallery-item-image-wrapper {
        width: 100%;
        height: 220px;
        overflow: hidden;
        border-radius: var(--border-radius-sm);
        margin-bottom: 12px;
        background-color: var(--bg-light);
    }
    
    .gallery-item-image-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: var(--transition);
    }
    
    .gallery-item:hover {
        transform: translateY(-8px) rotate(1.5deg);
        box-shadow: var(--shadow-lg);
    }
    
    /* Slight alternating rotations for scrap-book feel */
    .gallery-item:nth-child(2n) {
        transform: rotate(-0.5deg);
    }
    .gallery-item:nth-child(2n):hover {
        transform: translateY(-8px) rotate(-1.5deg);
    }
    
    .gallery-item:hover .gallery-item-image-wrapper img {
        transform: scale(1.05);
    }
    
    .gallery-caption-title {
        font-family: var(--font-heading);
        font-size: 1.15rem;
        color: var(--primary-color);
        font-weight: 700;
        margin: 0 0 6px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .gallery-caption-cat {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-block;
    }
    
    /* Category Specific colors */
    .gallery-item[data-category="Academics"] .gallery-caption-cat { color: var(--green-color); }
    .gallery-item[data-category="Sports"] .gallery-caption-cat { color: var(--orange-color); }
    .gallery-item[data-category="Events"] .gallery-caption-cat { color: var(--pink-color); }
</style>

<!-- Filterable Gallery Section -->
<section class="welcome-section" style="padding-top: 40px; padding-bottom: 80px; background-color: var(--bg-light);">
    <div class="container">
        <div class="section-header" style="margin-bottom: 40px;">
            <span class="playful-badge">Campus Snapshots</span>
            <h2>Moments at <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></h2>
            <p>Take a visual tour of our campus events, classroom activities, and sports achievements.</p>
        </div>

        <!-- Category Filter Buttons -->
        <div class="gallery-filter">
            <button class="filter-btn active" data-filter="all">All Photos</button>
            <button class="filter-btn" data-filter="Academics">Academics</button>
            <button class="filter-btn" data-filter="Sports">Sports</button>
            <button class="filter-btn" data-filter="Events">Events</button>
        </div>

        <!-- Photo Grid -->
        <div class="gallery-grid">
            <?php if (!empty($gallery_items)): ?>
                <?php foreach ($gallery_items as $item): ?>
                    <div class="gallery-item" data-category="<?php echo sanitize($item['category']); ?>">
                        <div class="gallery-item-image-wrapper">
                            <img src="<?php echo sanitize($item['image_path']); ?>" alt="<?php echo sanitize($item['title']); ?>" loading="lazy">
                        </div>
                        <h4 class="gallery-caption-title"><?php echo sanitize($item['title']); ?></h4>
                        <span class="gallery-caption-cat"><?php echo sanitize($item['category']); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Default Placeholder Gallery Images if DB is empty -->
                <div class="gallery-item" data-category="Academics">
                    <div class="gallery-item-image-wrapper">
                        <img src="assets/images/science_3d.png" alt="Science Lab Experiment" loading="lazy">
                    </div>
                    <h4 class="gallery-caption-title">Chemistry Practical Session</h4>
                    <span class="gallery-caption-cat">Academics</span>
                </div>

                <div class="gallery-item" data-category="Sports">
                    <div class="gallery-item-image-wrapper">
                        <img src="assets/images/sports_3d.png" alt="Basketball Team Match" loading="lazy">
                    </div>
                    <h4 class="gallery-caption-title">Inter-School Basketball Finals</h4>
                    <span class="gallery-caption-cat">Sports</span>
                </div>

                <div class="gallery-item" data-category="Events">
                    <div class="gallery-item-image-wrapper">
                        <img src="assets/images/annual_day_3d.png" alt="Annual Prize Distribution" loading="lazy">
                    </div>
                    <h4 class="gallery-caption-title">Annual Day Prize Distribution</h4>
                    <span class="gallery-caption-cat">Events</span>
                </div>

                <div class="gallery-item" data-category="Academics">
                    <div class="gallery-item-image-wrapper">
                        <img src="assets/images/smartclass_3d.png" alt="Smart Classroom Lecture" loading="lazy">
                    </div>
                    <h4 class="gallery-caption-title">Interactive Smart Class Session</h4>
                    <span class="gallery-caption-cat">Academics</span>
                </div>

                <div class="gallery-item" data-category="Sports">
                    <div class="gallery-item-image-wrapper">
                        <img src="assets/images/sports_3d.png" alt="Athletic Sports Meet" loading="lazy">
                    </div>
                    <h4 class="gallery-caption-title">Annual Athletics Track Event</h4>
                    <span class="gallery-caption-cat">Sports</span>
                </div>

                <div class="gallery-item" data-category="Events">
                    <div class="gallery-item-image-wrapper">
                        <img src="assets/images/science_3d.png" alt="School Exhibition Hall" loading="lazy">
                    </div>
                    <h4 class="gallery-caption-title">Science Exhibition Project Displays</h4>
                    <span class="gallery-caption-cat">Events</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Lightbox Modal container -->
<div class="lightbox" id="lightbox">
    <span class="lightbox-close" id="lightbox-close">&times;</span>
    <img class="lightbox-content" id="lightbox-img" src="" alt="Zoomed View">
    <div class="lightbox-caption" id="lightbox-caption"></div>
</div>

<?php
// Include footer
require_once 'includes/footer.php';
?>
