<?php
// Include header
require_once 'includes/header.php';
?>

<!-- Page Hero Section -->
<section class="page-hero" style="margin-bottom: 0; border-bottom: none;">
    <div class="container">
        <div class="page-hero-title">
            <h1>Academic Programs</h1>
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Academics</li>
            </ul>
        </div>
    </div>
</section>

<!-- Wave Separator below Hero -->
<div class="section-wave wave-white-to-light" style="background-color: #0d2c54; height: 50px; margin-top: -2px;"></div>

<!-- Custom Styles for Academics -->
<style>
    /* Table Styling */
    .table-custom {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 20px;
    }
    .table-custom th {
        background-color: var(--primary-color);
        color: #ffffff;
        font-family: var(--font-heading);
        font-weight: 600;
        padding: 15px;
        text-align: left;
    }
    .table-custom th:first-child {
        border-top-left-radius: 15px;
        border-bottom-left-radius: 15px;
    }
    .table-custom th:last-child {
        border-top-right-radius: 15px;
        border-bottom-right-radius: 15px;
    }
    .table-custom td {
        padding: 15px;
        border-bottom: 1px dashed var(--border-color);
        font-size: 0.95rem;
    }
    .table-custom tr:last-child td {
        border-bottom: none;
    }
    .table-custom tr:hover {
        background-color: rgba(110, 198, 255, 0.05);
    }
    .period-badge {
        display: inline-block;
        padding: 6px 12px;
        font-size: 0.8rem;
        font-weight: 700;
        border-radius: 20px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .period-badge.blue { background-color: rgba(30, 91, 180, 0.1); color: var(--royal-blue); }
    .period-badge.pink { background-color: rgba(255, 95, 162, 0.1); color: var(--pink-color); }
    .period-badge.green { background-color: rgba(107, 203, 119, 0.1); color: var(--green-color); }
    .period-badge.orange { background-color: rgba(255, 159, 67, 0.1); color: var(--orange-color); }
    .period-badge.yellow { background-color: rgba(255, 217, 61, 0.1); color: #b78a00; }
</style>

<!-- Section 1: Classes & Grade Levels -->
<section class="welcome-section" id="classes" style="padding-top: 40px; padding-bottom: 60px; background-color: var(--bg-light);">
    <div class="container">
        <div class="section-header" style="margin-bottom: 40px;">
            <span class="playful-badge">Education Paths</span>
            <h2>Our Grade Levels & Programs</h2>
            <p>We offer academic courses structured to support cognitive growth and creative exploration from early childhood onwards.</p>
        </div>

        <div class="programs-grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 30px; margin-top: 0;">
            <!-- Kindergarten -->
            <div class="program-card green" style="padding: 0; text-align: left;">
                <div style="height: 180px; overflow: hidden; border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;">
                    <img src="assets/images/kindergarten_3d.png" alt="Kindergarten" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="padding: 25px;">
                    <h3 style="color: var(--primary-color); margin-top: 0; font-size: 1.4rem;">Kindergarten</h3>
                    <p style="font-size: 0.85rem; color: var(--green-color); margin-bottom: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Play Group, Nursery, LKG, UKG</p>
                    <p style="font-size: 0.95rem; line-height: 1.6; color: var(--text-muted);">Building strong foundations in social communication, language literacy, sensory perception, and motor coordination through play.</p>
                </div>
            </div>

            <!-- Primary School -->
            <div class="program-card pink" style="padding: 0; text-align: left;">
                <div style="height: 180px; overflow: hidden; border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;">
                    <img src="assets/images/primary_3d.png" alt="Primary School" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="padding: 25px;">
                    <h3 style="color: var(--primary-color); margin-top: 0; font-size: 1.4rem;">Primary School</h3>
                    <p style="font-size: 0.85rem; color: var(--pink-color); margin-bottom: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Grades 1 to 5</p>
                    <p style="font-size: 0.95rem; line-height: 1.6; color: var(--text-muted);">Nurturing basic numeracy, reading comprehension, elementary sciences, environmental awareness, and creative visual arts.</p>
                </div>
            </div>

            <!-- Middle School -->
            <div class="program-card orange" style="padding: 0; text-align: left;">
                <div style="height: 180px; overflow: hidden; border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;">
                    <img src="assets/images/middle_3d.png" alt="Middle School" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="padding: 25px;">
                    <h3 style="color: var(--primary-color); margin-top: 0; font-size: 1.4rem;">Middle School</h3>
                    <p style="font-size: 0.85rem; color: var(--orange-color); margin-bottom: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Grades 6 to 8</p>
                    <p style="font-size: 0.95rem; line-height: 1.6; color: var(--text-muted);">Transitioning to advanced mathematical logic, laboratory sciences, literature, history, and computational thinking modules.</p>
                </div>
            </div>

            <!-- High School -->
            <div class="program-card yellow" style="padding: 0; text-align: left;">
                <div style="height: 180px; overflow: hidden; border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;">
                    <img src="assets/images/high_3d.png" alt="High School" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="padding: 25px;">
                    <h3 style="color: var(--primary-color); margin-top: 0; font-size: 1.4rem;">High School</h3>
                    <p style="font-size: 0.85rem; color: #b78a00; margin-bottom: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Grades 9 to 12</p>
                    <p style="font-size: 0.95rem; line-height: 1.6; color: var(--text-muted);">Preparing students for university entrances and professional career paths, offering stream selections in Science & Commerce.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Wave Separator: Light to White -->
<div class="section-wave wave-light-to-white" style="background-color: var(--bg-light); height: 50px; margin-top: -1px;"></div>

<!-- Section 2: Curriculum Overview -->
<section class="welcome-section" id="curriculum" style="background-color: var(--bg-white); padding-top: 40px; padding-bottom: 60px;">
    <div class="container welcome-grid">
        <div class="welcome-content">
            <span class="playful-badge">Learning Ethics</span>
            <h2>A Modern Curriculum For Lifelong Success</h2>
            <p>At <?php echo isset($sys_settings['school_name']) ? sanitize($sys_settings['school_name']) : 'Creative Nursery'; ?>, we believe that education extends far beyond memorizing facts. Our curriculum is aligned with top global educational standards, focusing on project-based learning, inquiry, and practical real-world applications.</p>
            <p>We nurture students through distinct phases, adjusting our methodologies to match their cognitive development stages. Our courses integrate standard academic studies with STEM tasks, coding workshops, visual arts, and leadership coaching.</p>
            <div style="margin-top: 30px;">
                <a href="admission.php" class="btn btn-apply-admission" style="font-size: 1rem; padding: 12px 28px;">Enroll Your Child Now</a>
            </div>
        </div>
        
        <div class="welcome-image" style="display: flex; align-items: center;">
            <img src="assets/images/about_welcome_3d.png" alt="Creative Curriculum Learning" style="border-radius: var(--border-radius-lg); border: 8px solid var(--pink-color); box-shadow: var(--shadow-md); width: 100%; object-fit: cover;">
        </div>
    </div>
</section>

<!-- Wave Separator: White to Light -->
<div class="section-wave wave-white-to-light" style="background-color: var(--bg-white); height: 50px; margin-top: -1px;"></div>

<!-- Section 3: Daily Timetable -->
<section class="welcome-section" id="timetable" style="background-color: var(--bg-light); padding-top: 40px; padding-bottom: 60px;">
    <div class="container">
        <div class="section-header">
            <span class="playful-badge">Daily Routine</span>
            <h2>School Timing & Timetable</h2>
            <p>Our daily sessions are structured to optimize cognitive focus, allowing regular intervals for rest, sports, and peer interaction.</p>
        </div>

        <div style="background: var(--bg-white); border: 1px solid var(--border-color); border-radius: var(--border-radius-lg); padding: 30px; box-shadow: var(--shadow-md); overflow-x: auto;">
            <h3 style="color: var(--primary-color); margin-top: 0; margin-bottom: 20px; font-family: var(--font-heading); display: flex; align-items: center; gap: 10px;"><i class="fa-solid fa-clock" style="color: var(--pink-color);"></i> Daily Period Layout</h3>
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Period / Interval</th>
                        <th>Timings</th>
                        <th>Primary School Activity</th>
                        <th>High School Activity</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="period-badge blue">Morning Assembly</span></td>
                        <td style="color: var(--text-muted); font-weight: 500;">08:00 AM - 08:15 AM</td>
                        <td>Prayer & National Anthem</td>
                        <td>Prayer & News Reading</td>
                    </tr>
                    <tr>
                        <td><span class="period-badge pink">Period 1 & 2</span></td>
                        <td style="color: var(--text-muted); font-weight: 500;">08:15 AM - 09:35 AM</td>
                        <td>Mathematics / Literacy</td>
                        <td>Physics / Calculus</td>
                    </tr>
                    <tr>
                        <td><span class="period-badge green">Period 3 & 4</span></td>
                        <td style="color: var(--text-muted); font-weight: 500;">09:35 AM - 10:55 AM</td>
                        <td>General Sciences / Art</td>
                        <td>Chemistry / Computer Coding</td>
                    </tr>
                    <tr style="background: rgba(255, 217, 61, 0.08);">
                        <td><span class="period-badge yellow">Lunch Recess</span></td>
                        <td style="color: var(--text-muted); font-weight: 700;">10:55 AM - 11:35 AM</td>
                        <td colspan="2" style="font-weight: bold; color: var(--primary-color);">Nutrition Break & Outdoor Playground Recreation</td>
                    </tr>
                    <tr>
                        <td><span class="period-badge orange">Period 5 & 6</span></td>
                        <td style="color: var(--text-muted); font-weight: 500;">11:35 AM - 12:55 PM</td>
                        <td>Social Studies / Craft</td>
                        <td>English Literature / History</td>
                    </tr>
                    <tr>
                        <td><span class="period-badge pink">Period 7</span></td>
                        <td style="color: var(--text-muted); font-weight: 500;">12:55 PM - 01:35 PM</td>
                        <td>Music / Storytelling</td>
                        <td>Biology / Lab Practical</td>
                    </tr>
                    <tr>
                        <td><span class="period-badge blue">Co-Curricular</span></td>
                        <td style="color: var(--text-muted); font-weight: 500;">01:35 PM - 02:30 PM</td>
                        <td>Physical Training / Games</td>
                        <td>Clubs & Special Projects / Sports Coaching</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Wave Separator: Light to White -->
<div class="section-wave wave-light-to-white" style="background-color: var(--bg-light); height: 50px; margin-top: -1px;"></div>

<!-- Section 4: Exams & Evaluation -->
<section class="welcome-section" id="exams" style="background-color: var(--bg-white); padding-top: 40px; padding-bottom: 60px;">
    <div class="container welcome-grid">
        <div class="welcome-image" style="display: flex; align-items: center;">
            <img src="assets/images/smartclass_3d.png" alt="Exams" style="border-radius: var(--border-radius-lg); border: 8px solid var(--sky-blue); box-shadow: var(--shadow-md); width: 100%; object-fit: cover;">
        </div>
        <div class="welcome-content">
            <span class="playful-badge">Evaluation & Grading</span>
            <h2 style="color: var(--primary-color); margin-bottom: 20px;">Exam Term Schedules & Formats</h2>
            <p>We focus on continuous, comprehensive evaluation, combining theoretical term exams with project assignments, laboratory work, and classroom activities.</p>
            
            <div class="testimonial-card-premium" style="padding: 25px; margin-bottom: 20px; border-left: 5px solid var(--pink-color); border-radius: var(--border-radius-md);">
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px;">
                    <li><strong style="color: var(--pink-color);">1. Unit Examinations:</strong> Held bi-monthly to evaluate topic retention.</li>
                    <li><strong style="color: var(--green-color);">2. Mid-Term Evaluation:</strong> Held in November to assess first term learning.</li>
                    <li><strong style="color: var(--orange-color);">3. Final Board Evaluation:</strong> Held in May to conclude the academic session.</li>
                </ul>
            </div>
            
            <h4 style="color: var(--primary-color); margin-bottom: 10px; font-family: var(--font-heading);">Grading Guidelines</h4>
            <p style="font-size: 0.95rem; color: var(--text-muted); line-height: 1.6;">We follow a 10-point cumulative grading scale (A+ to E). Standard result report cards are published online and can be accessed by student/parent portal accounts immediately after declaration.</p>
        </div>
    </div>
</section>

<!-- Wave Separator: White to Light -->
<div class="section-wave wave-white-to-light" style="background-color: var(--bg-white); height: 50px; margin-top: -1px;"></div>

<!-- Section 5: Academic Term Calendar -->
<section class="welcome-section" id="calendar" style="background-color: var(--bg-light); padding-top: 40px; padding-bottom: 80px;">
    <div class="container welcome-grid">
        <div class="welcome-content">
            <span class="playful-badge">Operating Schedules</span>
            <h2 style="color: var(--primary-color); margin-bottom: 20px;">Annual Academic Calendar & Office Hours</h2>
            <p>Our term calendar consists of 36 weeks of active learning divided into Fall and Spring sessions, leaving proper room for vacation and rest.</p>
            
            <div style="padding: 25px; margin-bottom: 25px; background-color: var(--bg-white); border: 2px dashed var(--sky-blue); border-radius: var(--border-radius-md);">
                <h4 style="color: var(--primary-color); margin-bottom: 12px; font-family: var(--font-heading); font-size: 1.2rem; display: flex; align-items: center; gap: 8px;"><i class="fa-solid fa-phone" style="color: var(--sky-blue);"></i> Office Timing & Contacts</h4>
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px; font-size: 0.95rem;">
                    <li><strong>Office Hours:</strong> 08:00 AM to 04:00 PM (Monday - Saturday)</li>
                    <li><strong>Admissions Window:</strong> January 15 to May 10</li>
                    <li><strong>Support Helpline:</strong> +91 7488217032 / info@creativebanta.edu.in</li>
                </ul>
            </div>
            
            <h4 style="color: var(--primary-color); margin-bottom: 12px; font-family: var(--font-heading);">Important Calendar Terms</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0;"><strong>Fall Term Starts:</strong> August 15</p>
                <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0;"><strong>Winter Breaks:</strong> Dec 19 - Jan 7</p>
                <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0;"><strong>Spring Term Starts:</strong> January 8</p>
                <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0;"><strong>Summer Vacation:</strong> June 25 - Aug 1</p>
            </div>
        </div>
        
        <div class="welcome-image" style="display: flex; align-items: center;">
            <img src="assets/images/school_bus_3d.png" alt="Academic Calendar" style="border-radius: var(--border-radius-lg); border: 8px solid var(--yellow-color); box-shadow: var(--shadow-md); width: 100%; object-fit: cover;">
        </div>
    </div>
</section>

<?php
// Include footer
require_once 'includes/footer.php';
?>
