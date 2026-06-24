# Creative Nursery School Portal - Documentation

Welcome to the **Creative Nursery School Portal**, a complete School Management System designed for early education, play schools, and nursery schools. This project features a beautiful public-facing website and four dedicated portals: Student, Parent, Teacher, and Administrator.

---

## 🛠️ Technology Stack
* **Frontend:** HTML5, CSS3 (Vanilla), JavaScript, FontAwesome Icons
* **Backend:** PHP (OOP & PDO)
* **Database:** MySQL / MariaDB

---

## 📂 Project Directory Structure

* 📂 **`admin/`** — Files for the Administrative Control Panel.
* 📂 **`assets/`** — Global assets including CSS stylesheets, JavaScript files, and theme images.
* 📂 **`includes/`** — Shared layout elements (`header.php`, `footer.php`) and database connection (`db.php`).
* 📂 **`uploads/`** — Target directories for user-uploaded files (admissions, gallery, homework, library, staff, receipts, profiles, etc.). *Currently cleaned of demo files and ready for use.*
* 📄 **`index.php`** — Public website home page.
* 📄 **`schema.sql`** — The single SQL template file containing the complete database structure and master settings.
* 📄 **`test_db_check.php`** — A verification script to check database connectivity and write permissions.

---

## ⚙️ How to Setup & Run (Local Installation)

### Prerequisites
1. Install **XAMPP** (or WampServer / MAMP).
2. Ensure Apache and MySQL modules are running.

### Installation Steps
1. **Copy Project Files:**
   Place the project folder `CREATIVE NURSERY` inside your server's public directory (e.g., `C:\xampp\htdocs\`).

2. **Create and Import Database:**
   * Open your browser and go to `http://localhost/phpmyadmin/`.
   * Create a new database named `creative_school_db` with collation `utf8mb4_general_ci`.
   * Click on the **Import** tab, select the **`schema.sql`** file from the project root, and click **Go**.

3. **Database Configuration:**
   If you use different MySQL credentials, open **`includes/db.php`** and update the parameters:
   ```php
   $db_host = 'localhost';
   $db_name = 'creative_school_db';
   $db_user = 'root'; // Change if different
   $db_pass = '';     // Change if different
   ```

4. **Verify installation:**
   Open `http://localhost/CREATIVE NURSERY/test_db_check.php` in your browser. It will confirm if all tables exist and upload folder permissions are configured correctly.

5. **Access the Website:**
   Go to `http://localhost/CREATIVE NURSERY/` to view the live website.

---

## 🔑 Login Credentials

Since the database has been cleaned of demo data, you can log in using the pre-configured administrator accounts to generate portals for students, parents, and teachers.

### 1. Administrative Panel (`admin/login.php`)
* **Admin Login:**
  * **Username:** `admin`
  * **Password:** `admin123`
* **Superadmin Login:**
  * **Username:** `superadmin`
  * **Password:** `admin123`

### 2. Portals (Student, Parent, Teacher)
* **Generating credentials:**
  * Log in as the Admin.
  * Go to **Teachers** or **Students** management page.
  * Add a new student/teacher. The system will automatically generate a custom username and a temporary password (e.g., `student123` or `teacher123`).
  * You can view and print their login credentials slip using the **Print Credentials** button.
  * Upon their first login, users will be prompted to set a private password.

---

## 🌟 Key Features

### 1. Public Website
* **Home Page:** Dynamic announcement banners, hero section, key highlights, and interactive sections.
* **About Us:** Information about the school's story, principal's message, vision/mission, and educators.
* **Academics:** Public timetables, curriculum breakdown, exam schedules, and academic calendar.
* **Admissions:** Interactive online application form.
* **Notices & Search:** Live keyword-searchable notice board.
* **Results Lookup:** Direct portal to check final term report cards.
* **Contact Us:** Interactive contact details, map location, and secure online enquiry form.

### 2. Admin Portal
* Approve/reject online admission applications.
* Manage student, teacher, and parent profiles.
* Assign classes, generate timetables, and schedule exams.
* Assign fee structures, generate invoices, and record fee payments.
* Manage the notices board and digital library books.
* Monitor login audit logs for portal security.
* Reset forgotten passwords for any student, parent, or teacher.

### 3. Teacher Portal
* Record and edit daily student attendance.
* Assign and manage homework tasks.
* Upload e-books and worksheets to the digital library.
* Publish exam scores and report cards.

### 4. Parent Portal
* View their children's real-time attendance, results, and timetables.
* Track homework assignments and view submission feedback.
* Review pending fee assignments and online receipts.
* Book online slots for Parent-Teacher Meetings (PTM).
* Track school transport van route, driver details, and contact numbers.

### 5. Student Portal
* Access assigned class timetables and exam dates.
* View daily homework details and submit responses.
* Access free resources, coloring sheets, and ebooks in the Digital Library.
* View report cards and performance trends.
