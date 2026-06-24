<?php
// Include header
require_once 'includes/header.php';

// Fetch staff members
$staff_stmt = $pdo->query("SELECT * FROM staff ORDER BY display_order ASC, name ASC");
$staff_members = $staff_stmt->fetchAll();
?>

<!-- Page Hero Section -->
<section class="page-hero" style="margin-bottom: 0; border-bottom: none;">
    <div class="container">
        <div class="page-hero-title">
            <h1>About Our School</h1>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">About Us</li>
            </ul>
        </div>
    </div>
</section>

<!-- Wave Separator below Hero -->
<div class="section-wave wave-white-to-light" style="background-color: #0d2c54; height: 50px; margin-top: -2px;"></div>

<!-- Our Story Section -->
<section class="welcome-section" id="story" style="background-color: var(--bg-white); padding-top: 50px; padding-bottom: 50px;">
    <div class="container welcome-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 50px; align-items: center;">
        <div class="welcome-image">
            <img src="assets/images/about_welcome_3d.png" alt="Creative Nursery Story" style="max-width: 100%; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-lg); border: 4px solid var(--pink-color);">
        </div>
        <div class="welcome-content">
            <span class="playful-badge" style="background: rgba(255, 95, 162, 0.1); color: var(--pink-color);"><i class="fa-solid fa-book-open"></i> Our Story</span>
            <h2 style="font-size: 2.8rem; line-height: 1.2; color: var(--primary-color); margin-bottom: 20px;">Fostering Love for Learning Since 2012</h2>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 15px; font-weight: 500;">
                Founded in 2012, Creative Nursery was born out of a simple but powerful vision: to create a safe, warm, and highly engaging space where early childhood education is guided by play, exploration, and emotional development.
            </p>
            <p style="font-size: 1.1rem; line-height: 1.7; color: #475569; margin-bottom: 15px; font-weight: 500;">
                Over the last decade, we have grown from a small family-run play school into a premium international preschool, trusted by thousands of loving parents. We combine best practices from the Finnish early education system, Montessori standards, and Reggio Emilia frameworks to create a holistic program that develops creative thinkers and confident students.
            </p>
        </div>
    </div>
</section>

<!-- Wave Separator: White to Light -->
<div class="section-wave wave-white-to-light" style="background-color: var(--bg-white); height: 50px; margin-top: -1px;"></div>

<!-- Mission & Vision -->
<section class="welcome-section" id="vision-mission" style="padding-top: 40px; padding-bottom: 60px; background-color: var(--bg-light);">
    <div class="container">
        <div class="section-header" style="margin-bottom: 40px;">
            <span class="playful-badge">Our Foundation</span>
            <h2>Nurturing Young Minds & Values</h2>
            <p>Our educational model focuses on early childhood cognitive expansion, helping toddlers build strong social skills, emotional security, and logical reasoning.</p>
        </div>

        <div class="programs-grid" style="margin-top: 0;">
            <div class="program-card green">
                <div class="program-icon"><i class="fa-solid fa-bullseye"></i></div>
                <h3 style="margin-bottom: 12px;">Our Mission</h3>
                <p style="font-size: 0.95rem; line-height: 1.6; color: var(--text-muted);">To cultivate academic excellence, critical thinking, and social responsibility in a safe, creative, and welcoming space. We prepare students to become lifelong learners and active global citizens.</p>
            </div>
            
            <div class="program-card pink">
                <div class="program-icon"><i class="fa-solid fa-eye"></i></div>
                <h3 style="margin-bottom: 12px;">Our Vision</h3>
                <p style="font-size: 0.95rem; line-height: 1.6; color: var(--text-muted);">To be a leading center of education recognized for innovation, comprehensive character development, and academic success. We aim to nurture leaders who can dynamically navigate the world.</p>
            </div>

            <div class="program-card orange">
                <div class="program-icon"><i class="fa-solid fa-heart"></i></div>
                <h3 style="margin-bottom: 12px;">Our Core Values</h3>
                <p style="font-size: 0.95rem; line-height: 1.6; color: var(--text-muted);">Integrity, Innovation, Inclusivity, and Resilience. These core pillars guide our community behaviors, classroom routines, sport activities, and administrative actions daily.</p>
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: Light to White -->
<div class="section-wave wave-light-to-white" style="background-color: var(--bg-light); height: 50px; margin-top: -1px;"></div>

<!-- Custom Styles for Faculty & Leadership -->
<style>
    /* Faculty & Leadership Styling */
    .leader-highlight-container {
        display: flex;
        justify-content: center;
        margin-bottom: 50px;
    }

    .leader-card {
        display: grid;
        grid-template-columns: 320px 1fr;
        background-color: var(--bg-white);
        border-radius: var(--border-radius-lg);
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        border: 4px solid var(--pink-color); /* Pink border for leader */
        max-width: 850px;
        width: 100%;
        transition: var(--transition);
    }

    .leader-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 25px 50px rgba(110, 198, 255, 0.25);
    }

    .leader-img-wrapper {
        width: 100%;
        height: 100%;
        min-height: 350px;
        overflow: hidden;
        background-color: var(--bg-light);
    }

    .leader-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: var(--transition);
    }

    .leader-info {
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .leader-badge {
        align-self: start;
        background-color: var(--pink-color);
        color: #ffffff;
        padding: 6px 18px;
        font-size: 0.85rem;
        font-weight: 700;
        text-transform: uppercase;
        border-radius: 50px;
        margin-bottom: 20px;
        letter-spacing: 1px;
        box-shadow: 0 4px 10px rgba(255, 95, 162, 0.25);
    }

    .leader-name {
        font-family: var(--font-heading);
        font-size: 2rem;
        color: var(--primary-color);
        margin-bottom: 8px;
        font-weight: 800;
    }

    .leader-designation {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--sky-blue);
        margin-bottom: 18px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .leader-qualification {
        color: var(--text-muted);
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
    }

    /* Staff Grid Styling */
    .staff-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 30px;
        margin-top: 20px;
    }

    .staff-card {
        background-color: var(--bg-white);
        border-radius: var(--border-radius-md);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border-color);
        overflow: hidden;
        transition: var(--transition);
        display: flex;
        flex-direction: column;
    }

    .staff-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-lg);
    }

    /* Alternating colorful top borders for staff */
    .staff-card:nth-child(4n+1) { border-top: 6px solid var(--pink-color); }
    .staff-card:nth-child(4n+2) { border-top: 6px solid var(--yellow-color); }
    .staff-card:nth-child(4n+3) { border-top: 6px solid var(--green-color); }
    .staff-card:nth-child(4n+4) { border-top: 6px solid var(--orange-color); }

    .staff-img-wrapper {
        width: 100%;
        height: 280px;
        overflow: hidden;
        background-color: var(--bg-light);
    }

    .staff-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: var(--transition);
    }

    .staff-card:hover .staff-img, .leader-card:hover .leader-img {
        transform: scale(1.06);
    }

    .staff-info {
        padding: 24px;
        text-align: center;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .staff-name {
        font-family: var(--font-heading);
        font-size: 1.25rem;
        color: var(--primary-color);
        margin-bottom: 6px;
        font-weight: 700;
    }

    .staff-designation {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--text-muted);
        margin-bottom: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .staff-qualification {
        color: var(--primary-color);
        font-weight: 600;
        font-size: 0.85rem;
        border-top: 1px dashed var(--border-color);
        padding-top: 12px;
        margin-top: auto;
    }

    @media (max-width: 992px) {
        .leader-card {
            grid-template-columns: 1fr;
        }
        .leader-img-wrapper {
            height: 300px;
            min-height: auto;
        }
        .leader-info {
            padding: 30px;
            text-align: center;
            align-items: center;
        }
        .leader-badge {
            align-self: center;
        }
    }
</style>

<!-- Principal's Message Section -->
<section class="welcome-section" id="principal" style="background-color: var(--bg-white); padding-top: 40px; padding-bottom: 60px;">
    <div class="container welcome-grid">
        <div class="welcome-image" style="display: flex; align-items: center;">
            <img src="assets/images/library_3d.png" alt="Creative Learning" loading="lazy" style="border-radius: var(--border-radius-lg); border: 8px solid var(--sky-blue); box-shadow: var(--shadow-md); object-fit: cover; height: 380px; width: 100%;">
        </div>
        
        <div class="welcome-content">
            <span class="playful-badge">Leadership Message</span>
            <h2 style="font-size: 2.5rem; margin-bottom: 20px; color: var(--primary-color);">Message from our Principal</h2>
            <p><strong>Dear Parents, Students, and Friends,</strong></p>
            <p>Welcome to <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?>. As principal, I am incredibly proud of our vibrant, active school community. Our dedication to academic brilliance is matched only by our desire to foster true kindness, mutual respect, and collaborative creativity.</p>
            <p>Every child possesses unique strengths and individual genius. Our dedicated staff works tirelessly to recognize these talents, providing personalized mentoring and robust educational frameworks that stretch student capacities while offering nurturing guidance.</p>
            <p>We welcome you to partner with us on this exceptional educational adventure as we cultivate a community of creative thinkers and impact-driven problem solvers.</p>
            
            <div style="background: rgba(110, 198, 255, 0.08); padding: 20px; border-radius: 20px; border-left: 5px solid var(--sky-blue); margin-top: 25px;">
                <p style="margin-bottom: 0;"><strong>Warmest regards,</strong></p>
                <span style="font-family: var(--font-heading); color: var(--primary-color); font-size: 1.35rem; display: block; margin: 5px 0;">Dr. Sarah Jenkins</span>
                <span style="font-size: 0.9rem; color: var(--text-muted);">Principal, <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?></span>
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: White to Light -->
<div class="section-wave wave-white-to-light" style="background-color: var(--bg-white); height: 50px; margin-top: -1px;"></div>

<!-- Why Choose Us Section -->
<section class="welcome-section" id="why-choose-us" style="background-color: var(--bg-light); padding-top: 40px; padding-bottom: 60px;">
    <div class="container">
        <div class="section-header" style="text-align: center; margin-bottom: 50px;">
            <span class="playful-badge" style="background-color: rgba(107, 203, 119, 0.1); color: var(--green-color);"><i class="fa-solid fa-circle-question"></i> Why Choose Us</span>
            <h2 style="font-size: 2.8rem; color: var(--primary-color); margin-top: 10px;">Why Families Choose Our School</h2>
            <p style="color: var(--text-muted); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">We build a solid foundation for your child's educational journey through specialized mentoring, safe campuses, and global standards.</p>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; margin-top: 40px;">
            <div style="background: var(--bg-white); padding: 30px; border-radius: var(--border-radius-lg); border-top: 4px solid var(--pink-color); box-shadow: var(--shadow-sm);">
                <div style="background: rgba(255, 95, 162, 0.1); color: var(--pink-color); width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 20px;"><i class="fa-solid fa-graduation-cap"></i></div>
                <h3 style="color: var(--primary-color); font-size: 1.25rem; margin-bottom: 12px;">Finnish Play Model</h3>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Our curriculum blends structured play, sensory development, and cognitive math concepts modeled after Finland's highly acclaimed early-years system.</p>
            </div>
            
            <div style="background: var(--bg-white); padding: 30px; border-radius: var(--border-radius-lg); border-top: 4px solid var(--green-color); box-shadow: var(--shadow-sm);">
                <div style="background: rgba(107, 203, 119, 0.1); color: var(--green-color); width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 20px;"><i class="fa-solid fa-shield-halved"></i></div>
                <h3 style="color: var(--primary-color); font-size: 1.25rem; margin-bottom: 12px;">CCTV & GPS Safe Transit</h3>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">We maintain a 100% secure campus with complete CCTV coverage, strict visitor control protocols, and GPS-tracked school buses for safe pick-and-drop.</p>
            </div>
            
            <div style="background: var(--bg-white); padding: 30px; border-radius: var(--border-radius-lg); border-top: 4px solid var(--sky-blue); box-shadow: var(--shadow-sm);">
                <div style="background: rgba(110, 198, 255, 0.1); color: var(--sky-blue); width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 20px;"><i class="fa-solid fa-children"></i></div>
                <h3 style="color: var(--primary-color); font-size: 1.25rem; margin-bottom: 12px;">Montessori Integration</h3>
                <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">Our classrooms are custom-designed with child-height tables, open toy cabinets, and sensory activity bins, encouraging self-guided discovery and independence.</p>
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: Light to White -->
<div class="section-wave wave-light-to-white" style="background-color: var(--bg-light); height: 50px; margin-top: -1px;"></div>

<!-- Staff Directory Section -->
<section class="staff-section" id="educators" style="background-color: var(--bg-white); padding-top: 40px; padding-bottom: 80px;">
    <div class="container">
        <div class="section-header">
            <span class="playful-badge">Our Educators</span>
            <h2>Our Faculty & Leadership</h2>
            <p>Meet our highly qualified team of teachers and educators who inspire learning and guide students every day.</p>
        </div>

        <?php
        // Separate Leader and Normal Staff
        $leader = null;
        $normal_staff = [];

        if (!empty($staff_members)) {
            foreach ($staff_members as $member) {
                if ($member['display_order'] == 1 || stripos($member['designation'], 'Director') !== false || stripos($member['designation'], 'Principal') !== false || stripos($member['designation'], 'Founder') !== false) {
                    if (!$leader) {
                        $leader = $member;
                        continue;
                    }
                }
                $normal_staff[] = $member;
            }
            if (!$leader && !empty($staff_members)) {
                $leader = array_shift($normal_staff);
            }
        }
        ?>

        <?php if ($leader): ?>
            <!-- Highlighted Leadership Card -->
            <div class="leader-highlight-container">
                <div class="leader-card">
                    <div class="leader-img-wrapper">
                        <img class="leader-img" src="<?php echo sanitize($leader['image_path']); ?>" alt="<?php echo sanitize($leader['name']); ?>" loading="lazy">
                    </div>
                    <div class="leader-info">
                        <div class="leader-badge">Leadership</div>
                        <h3 class="leader-name"><?php echo sanitize($leader['name']); ?></h3>
                        <div class="leader-designation"><?php echo sanitize($leader['designation']); ?></div>
                        <div class="leader-qualification"><i class="fa-solid fa-graduation-cap"></i> <?php echo sanitize($leader['qualification']); ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($normal_staff)): ?>
            <!-- Responsive Grid for Remaining Staff -->
            <div class="staff-grid">
                <?php foreach ($normal_staff as $member): ?>
                    <div class="staff-card">
                        <div class="staff-img-wrapper">
                            <img class="staff-img" src="<?php echo sanitize($member['image_path']); ?>" alt="<?php echo sanitize($member['name']); ?>" loading="lazy">
                        </div>
                        <div class="staff-info">
                            <div>
                                <h3 class="staff-name"><?php echo sanitize($member['name']); ?></h3>
                                <div class="staff-designation"><?php echo sanitize($member['designation']); ?></div>
                            </div>
                            <div class="staff-qualification"><?php echo sanitize($member['qualification']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- Fallback if database table is empty -->
            <?php if (!$leader): ?>
                <div class="staff-grid">
                    <div class="staff-card">
                        <div class="staff-img-wrapper">
                            <img class="staff-img" src="https://images.unsplash.com/photo-1544717305-2782549b5136?q=80&w=400&auto=format&fit=crop" alt="Robert Vance" loading="lazy">
                        </div>
                        <div class="staff-info">
                            <div>
                                <h3 class="staff-name">Robert Vance</h3>
                                <div class="staff-designation">Head of Science</div>
                            </div>
                            <div class="staff-qualification">M.Sc in Physics, Harvard</div>
                        </div>
                    </div>
                    
                    <div class="staff-card">
                        <div class="staff-img-wrapper">
                            <img class="staff-img" src="https://images.unsplash.com/photo-1580894732444-8fecef2271ff?q=80&w=400&auto=format&fit=crop" alt="Emily Watson" loading="lazy">
                        </div>
                        <div class="staff-info">
                            <div>
                                <h3 class="staff-name">Emily Watson</h3>
                                <div class="staff-designation">Maths Instructor</div>
                            </div>
                            <div class="staff-qualification">B.Ed in Mathematics, Stanford</div>
                        </div>
                    </div>

                    <div class="staff-card">
                        <div class="staff-img-wrapper">
                            <img class="staff-img" src="https://images.unsplash.com/photo-1573497019940-1c28c88b4f3e?q=80&w=400&auto=format&fit=crop" alt="Linda Alvarez" loading="lazy">
                        </div>
                        <div class="staff-info">
                            <div>
                                <h3 class="staff-name">Linda Alvarez</h3>
                                <div class="staff-designation">Art & Design Head</div>
                            </div>
                            <div class="staff-qualification">MFA, Yale School of Art</div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php
// Include footer
require_once 'includes/footer.php';
?>
