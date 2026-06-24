<?php
// Public Digital Library page
require_once 'includes/header.php';

$success_message = '';
$error_message = '';

// Fetch library items
$library_items = [];
try {
    $stmt = $pdo->query("SELECT * FROM library_items ORDER BY created_at DESC");
    $library_items = $stmt->fetchAll();
} catch (Exception $e) {
    // If table missing, show friendly message
    $error_message = 'Digital Library is not available yet. Please import/update the database tables (schema.sql) for library_items.';
}

// Fetch class list for filter
$classes = get_class_names($pdo);

$selected_class = isset($_GET['class']) ? sanitize($_GET['class']) : '';
$selected_subject = isset($_GET['subject']) ? sanitize($_GET['subject']) : '';

// If filters provided, re-filter server-side
if (!empty($library_items)) {
    if ($selected_class !== '') {
        $library_items = array_values(array_filter($library_items, function ($it) use ($selected_class) {
            return isset($it['class']) && $it['class'] === $selected_class;
        }));
    }
    if ($selected_subject !== '') {
        $library_items = array_values(array_filter($library_items, function ($it) use ($selected_subject) {
            return isset($it['subject']) && $it['subject'] === $selected_subject;
        }));
    }
}

$subjects = [];
if (!empty($library_items)) {
    foreach ($library_items as $it) {
        if (!empty($it['subject'])) {
            $subjects[$it['subject']] = true;
        }
    }
    $subjects = array_keys($subjects);
    sort($subjects);
}
?>

<style>
    .library-grid {
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: 30px;
        align-items: start;
    }
    .library-items-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }
    .library-card {
        border: 2px solid var(--border-color);
        border-radius: var(--border-radius-md);
        background: var(--bg-white);
        padding: 20px;
        transition: var(--transition);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: var(--shadow-sm);
    }
    .library-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }
    
    /* Alternating border colors for files */
    .library-card:nth-child(3n+1) { border-top: 5px solid var(--pink-color); }
    .library-card:nth-child(3n+2) { border-top: 5px solid var(--green-color); }
    .library-card:nth-child(3n+3) { border-top: 5px solid var(--orange-color); }

    .library-badge {
        display: inline-block;
        padding: 4px 10px;
        font-size: 0.75rem;
        font-weight: 700;
        border-radius: 20px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .library-badge.class-tag {
        background-color: rgba(56, 189, 248, 0.1);
        color: var(--royal-blue);
    }
    .library-badge.subject-tag {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--green-color);
    }

    @media (max-width: 1200px) {
        .library-items-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 992px) {
        .library-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 600px) {
        .library-items-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Page Hero Section -->
<section class="page-hero" style="margin-bottom: 0; border-bottom: none;">
    <div class="container">
        <div class="page-hero-title">
            <h1>Digital Library</h1>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="academics.php">Academics</a></li>
                <li class="breadcrumb-item active">Digital Library</li>
            </ul>
        </div>
    </div>
</section>

<!-- Wave Separator below Hero -->
<div class="section-wave wave-white-to-light" style="background-color: #0d2c54; height: 50px; margin-top: -2px;"></div>

<!-- Library Content Section -->
<section class="welcome-section" style="padding-top: 40px; padding-bottom: 80px; background-color: var(--bg-light);">
    <div class="container">
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" style="margin-bottom: 30px;"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo sanitize($error_message); ?></div>
        <?php endif; ?>

        <div class="library-grid">
            <!-- Sidebar Filters -->
            <aside style="background: var(--bg-white); border: 2px solid var(--border-color); border-radius: var(--border-radius-lg); padding: 30px; box-shadow: var(--shadow-sm);">
                <h3 style="margin: 0 0 20px; font-size: 1.3rem; color: var(--primary-color); font-family: var(--font-heading); display: flex; align-items: center; gap: 8px;"><i class="fa-solid fa-filter" style="color: var(--pink-color); font-size: 1.1rem;"></i> Filters</h3>

                <form method="GET" action="library.php">
                    <div class="form-group">
                        <label for="class" style="font-weight: 700; color: var(--primary-color); font-size: 0.88rem; margin-bottom: 6px; display: block;">Class / Grade</label>
                        <select name="class" id="class" class="form-control" style="background-color: var(--bg-light);">
                            <option value="">All Grades</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?php echo sanitize($c); ?>" <?php echo $selected_class === $c ? 'selected' : ''; ?>><?php echo sanitize($c); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label for="subject" style="font-weight: 700; color: var(--primary-color); font-size: 0.88rem; margin-bottom: 6px; display: block;">Subject</label>
                        <select name="subject" id="subject" class="form-control" style="background-color: var(--bg-light);">
                            <option value="">All Subjects</option>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?php echo sanitize($s); ?>" <?php echo $selected_subject === $s ? 'selected' : ''; ?>><?php echo sanitize($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="margin-top: 25px; display: flex; flex-direction: column; gap: 10px;">
                        <button type="submit" class="btn btn-apply-admission" style="width: 100%; border: none; padding: 10px; font-size: 0.95rem; justify-content: center; cursor: pointer;">Apply Filters</button>
                        <a href="library.php" class="btn btn-secondary" style="width: 100%; padding: 10px; border-radius: 30px; text-align: center; font-weight: 700; color: var(--primary-color); border: 2px solid var(--primary-color); display: block; font-size: 0.95rem;">Reset Filters</a>
                    </div>
                </form>
            </aside>

            <!-- Resources List -->
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <h3 style="margin: 0; font-size: 1.4rem; color: var(--primary-color); font-family: var(--font-heading);">Resource Library</h3>
                    <span class="playful-badge" style="margin: 0; font-size: 0.8rem;"><?php echo count($library_items); ?> items</span>
                </div>

                <div class="library-items-grid">
                    <?php if (!empty($library_items) && empty($error_message)): ?>
                        <?php foreach ($library_items as $item): ?>
                            <div class="library-card">
                                <div>
                                    <div style="font-family: var(--font-heading); font-size: 1.1rem; color: var(--primary-color); font-weight: 700; margin-bottom: 10px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 3rem;"><?php echo sanitize($item['title']); ?></div>
                                    <div style="margin-bottom: 15px; display: flex; flex-wrap: wrap; gap: 8px;">
                                        <?php if (!empty($item['class'])): ?>
                                            <span class="library-badge class-tag">Grade: <?php echo sanitize($item['class']); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($item['subject'])): ?>
                                            <span class="library-badge subject-tag"><?php echo sanitize($item['subject']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div>
                                    <?php
                                        $linkHtml = '';
                                        $filePath = $item['file_path'] ?? '';
                                        $externalUrl = $item['external_url'] ?? '';

                                        if (!empty($externalUrl)) {
                                            $linkHtml = '<a href="' . sanitize($externalUrl) . '" target="_blank" class="btn btn-apply-admission" style="width: 100%; justify-content: center; padding: 10px 12px; font-size: 0.85rem; border: none; box-shadow: none;"> <i class="fa-solid fa-arrow-up-right-from-square"></i> Open Resource</a>';
                                        } elseif (!empty($filePath)) {
                                            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                                            $icon = $ext === 'pdf' ? 'fa-file-pdf' : 'fa-file';
                                            $linkHtml = '<a href="' . sanitize($filePath) . '" target="_blank" class="btn btn-apply-admission" style="width: 100%; justify-content: center; padding: 10px 12px; font-size: 0.85rem; border: none; box-shadow: none; background-color: var(--green-color); box-shadow: 0 4px 10px rgba(107, 203, 119, 0.25);"> <i class="fa-solid ' . $icon . '"></i> View File</a>';
                                        }
                                    ?>

                                    <?php if (!empty($linkHtml)): ?>
                                        <div style="margin-top: 10px;"><?php echo $linkHtml; ?></div>
                                    <?php else: ?>
                                        <div style="color: var(--text-muted); font-style: italic; font-size: 0.85rem; margin-top: 10px; text-align: center;">No attachment link</div>
                                    <?php endif; ?>

                                    <div style="margin-top: 15px; color: var(--text-muted); font-size: 0.8rem; border-top: 1px dashed var(--border-color); padding-top: 10px; display: flex; align-items: center; gap: 6px;">
                                        <i class="fa-solid fa-calendar" style="color: var(--pink-color);"></i> <?php echo !empty($item['created_at']) ? date('M d, Y', strtotime($item['created_at'])) : ''; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: 1 / -1; padding: 60px 20px; text-align: center; color: var(--text-muted); border: 3px dashed var(--border-color); border-radius: var(--border-radius-lg); background-color: var(--bg-white);">
                            <i class="fa-solid fa-book-open" style="font-size: 3rem; display: block; margin-bottom: 15px; color: var(--pink-color);"></i>
                            <h4 style="font-family: var(--font-heading); color: var(--primary-color); font-size: 1.25rem; margin-bottom: 5px;">Library Shelf is Empty</h4>
                            <p style="margin: 0; font-size: 0.95rem;">No learning resources are currently listed for selected filters.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</section>

<?php
require_once 'includes/footer.php';
?>
