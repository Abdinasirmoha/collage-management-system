-- College Management System database
-- Jamhuriya University of Science & Technology - Faculty of Computer Science & IT
-- This file creates the whole database from scratch and can be re-imported safely.

CREATE DATABASE IF NOT EXISTS college_management_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE college_management_db;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------
-- Table: users
-- Holds every login account (Admin, Teacher, Student).
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    sex ENUM('Male','Female') NOT NULL,
    username VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    user_type ENUM('Admin','Teacher','Student') NOT NULL,
    user_status ENUM('Active','Not Active') NOT NULL DEFAULT 'Not Active',
    remember_token_hash VARCHAR(255) DEFAULT NULL,
    remember_expires DATETIME DEFAULT NULL,
    reset_requested TINYINT(1) NOT NULL DEFAULT 0,
    reset_token_hash VARCHAR(255) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table: departments
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS departments;
CREATE TABLE departments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_departments_code (code)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table: teachers
-- A teacher may or may not have a login account (user_id).
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS teachers;
CREATE TABLE teachers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED DEFAULT NULL,
    department_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    sex ENUM('Male','Female') NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    qualification VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_teachers_user_id (user_id),
    KEY fk_teachers_department (department_id),
    CONSTRAINT fk_teachers_department FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_teachers_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table: students
-- A student may or may not have a login account (user_id).
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS students;
CREATE TABLE students (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED DEFAULT NULL,
    department_id INT UNSIGNED NOT NULL,
    student_no VARCHAR(20) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    sex ENUM('Male','Female') NOT NULL,
    date_of_birth DATE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    class_name VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_students_user_id (user_id),
    UNIQUE KEY uq_students_student_no (student_no),
    KEY fk_students_department (department_id),
    CONSTRAINT fk_students_department FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table: courses
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS courses;
CREATE TABLE courses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED DEFAULT NULL,
    code VARCHAR(20) NOT NULL,
    title VARCHAR(150) NOT NULL,
    credit_hours TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_courses_code (code),
    KEY fk_courses_department (department_id),
    KEY fk_courses_teacher (teacher_id),
    CONSTRAINT fk_courses_department FOREIGN KEY (department_id) REFERENCES departments(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_courses_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table: marks
-- One row per student per course.
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS marks;
CREATE TABLE marks (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    coursework DECIMAL(4,1) NOT NULL DEFAULT 0,
    midterm DECIMAL(4,1) NOT NULL DEFAULT 0,
    final_exam DECIMAL(4,1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_marks_student_course (student_id, course_id),
    KEY fk_marks_course (course_id),
    CONSTRAINT fk_marks_student FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_marks_course FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_marks_coursework CHECK (coursework >= 0 AND coursework <= 20),
    CONSTRAINT chk_marks_midterm CHECK (midterm >= 0 AND midterm <= 30),
    CONSTRAINT chk_marks_final CHECK (final_exam >= 0 AND final_exam <= 50)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table: news
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS news;
CREATE TABLE news (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    category ENUM('News','Event','Notice') NOT NULL DEFAULT 'News',
    publish_date DATE NOT NULL,
    status ENUM('Published','Draft') NOT NULL DEFAULT 'Published',
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table: pages
-- Drives the horizontal menu and the sidebar on the public site.
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS pages;
CREATE TABLE pages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    link VARCHAR(150) DEFAULT NULL,
    show_in_menu TINYINT(1) NOT NULL DEFAULT 1,
    show_in_sidebar TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    status ENUM('Published','Draft') NOT NULL DEFAULT 'Published',
    PRIMARY KEY (id),
    UNIQUE KEY uq_pages_slug (slug)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Table: settings
-- Simple key/value site settings.
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS settings;
CREATE TABLE settings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(50) NOT NULL,
    setting_value VARCHAR(500) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_settings_key (setting_key)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =================================================================
-- Sample data
-- =================================================================

-- Settings ---------------------------------------------------------
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'Jamhuriya University'),
('site_slogan', 'Knowledge for a Better Future'),
('banner_title', 'Welcome to Jamhuriya University of Science & Technology'),
('banner_text', 'Faculty of Computer Science & IT - College Management System'),
('address', 'Wadajir District, Mogadishu, Somalia'),
('phone', '+252 61 1234567'),
('email', 'info@example.com'),
('footer_text', 'Jamhuriya University of Science & Technology. All rights reserved.'),
('session_timeout_minutes', '5');

-- Departments --------------------------------------------------------
INSERT INTO departments (id, name, code, description) VALUES
(1, 'Computer Science', 'CS', 'Department of Computer Science'),
(2, 'Information Technology', 'IT', 'Department of Information Technology'),
(3, 'Business Administration', 'BA', 'Department of Business Administration'),
(4, 'Engineering', 'ENG', 'Department of Engineering');

-- Users ----------------------------------------------------------------
-- Password hashes below were produced by really running password_hash()
-- in PHP and confirmed with password_verify() before being pasted here.
INSERT INTO users (id, first_name, last_name, sex, username, password, phone, email, profile_picture, user_type, user_status, created_at) VALUES
(1, 'Abdirahman', 'Warsame', 'Male', 'admin', '$2y$12$hR5sqXWS4X..OVPmV1AVNu9fXe12374mQ3A5n15XSKuOcbZgCYjim', '+252611000001', 'admin@example.com', NULL, 'Admin', 'Active', NOW()),
(2, 'Khadija', 'Nur', 'Female', 'teacher', '$2y$12$ssyeO2hTzUOicccZHMIAnOHT5Uqg0r8ChNuXi1CWESQlnJv1YiAPi', '+252611000002', 'teacher@example.com', NULL, 'Teacher', 'Active', NOW()),
(3, 'Mohamed', 'Ali', 'Male', 'student', '$2y$12$69siJ9Yw5.n.FEebmmf7SuPLHlsfEuJuY7xQCdmhm5Ug1./.lV2gW', '+252611000003', 'student@example.com', NULL, 'Student', 'Active', NOW());

-- Teachers ---------------------------------------------------------------
-- Teacher #1 (Khadija Nur) is linked to the demo teacher login (user_id = 2).
INSERT INTO teachers (id, user_id, department_id, full_name, sex, phone, email, qualification) VALUES
(1, 2, 1, 'Khadija Nur', 'Female', '+252611000002', 'teacher@example.com', 'PhD Computer Science'),
(2, NULL, 1, 'Abdullahi Farah', 'Male', '+252611000010', 'abdullahi.farah@example.com', 'MSc Software Engineering'),
(3, NULL, 2, 'Fadumo Jama', 'Female', '+252611000011', 'fadumo.jama@example.com', 'MSc Information Technology'),
(4, NULL, 3, 'Hassan Yusuf', 'Male', '+252611000012', 'hassan.yusuf@example.com', 'MBA Business Administration'),
(5, NULL, 4, 'Ikran Abdi', 'Female', '+252611000013', 'ikran.abdi@example.com', 'MSc Civil Engineering');

-- Students -----------------------------------------------------------------
-- Student #1 (Mohamed Ali) is linked to the demo student login (user_id = 3).
INSERT INTO students (id, user_id, department_id, student_no, full_name, sex, date_of_birth, phone, email, class_name) VALUES
(1, 3, 1, 'JUST-2023-001', 'Mohamed Ali', 'Male', '2001-03-14', '+252611000003', 'student@example.com', 'CS Year 2 - A'),
(2, NULL, 1, 'JUST-2023-002', 'Amina Said', 'Female', '2001-07-22', '+252611000020', 'amina.said@example.com', 'CS Year 2 - A'),
(3, NULL, 1, 'JUST-2023-003', 'Yusuf Omar', 'Male', '2000-11-05', '+252611000021', 'yusuf.omar@example.com', 'CS Year 2 - A'),
(4, NULL, 1, 'JUST-2023-004', 'Sahra Abdullahi', 'Female', '2001-01-30', '+252611000022', 'sahra.abdullahi@example.com', 'CS Year 2 - B'),
(5, NULL, 1, 'JUST-2023-005', 'Cali Nur', 'Male', '2000-09-17', '+252611000023', 'cali.nur@example.com', 'CS Year 2 - B'),
(6, NULL, 2, 'JUST-2023-006', 'Hodan Mohamud', 'Female', '2001-05-02', '+252611000024', 'hodan.mohamud@example.com', 'IT Year 2 - A'),
(7, NULL, 2, 'JUST-2023-007', 'Abdiqani Hassan', 'Male', '2000-12-19', '+252611000025', 'abdiqani.hassan@example.com', 'IT Year 2 - A'),
(8, NULL, 2, 'JUST-2023-008', 'Nasteho Ali', 'Female', '2001-02-11', '+252611000026', 'nasteho.ali@example.com', 'IT Year 2 - A'),
(9, NULL, 2, 'JUST-2023-009', 'Mustafe Warsame', 'Male', '2000-08-08', '+252611000027', 'mustafe.warsame@example.com', 'IT Year 2 - B'),
(10, NULL, 3, 'JUST-2023-010', 'Deeqa Farah', 'Female', '2001-04-25', '+252611000028', 'deeqa.farah@example.com', 'BA Year 1 - A'),
(11, NULL, 3, 'JUST-2023-011', 'Zakariye Jama', 'Male', '2000-10-13', '+252611000029', 'zakariye.jama@example.com', 'BA Year 1 - A'),
(12, NULL, 3, 'JUST-2023-012', 'Faduma Yusuf', 'Female', '2001-06-07', '+252611000030', 'faduma.yusuf@example.com', 'BA Year 1 - B'),
(13, NULL, 4, 'JUST-2023-013', 'Omar Abdi', 'Male', '2000-07-29', '+252611000031', 'omar.abdi@example.com', 'ENG Year 1 - A'),
(14, NULL, 4, 'JUST-2023-014', 'Ayaan Mohamed', 'Female', '2001-09-16', '+252611000032', 'ayaan.mohamed@example.com', 'ENG Year 1 - A'),
(15, NULL, 4, 'JUST-2023-015', 'Bashir Nur', 'Male', '2000-03-21', '+252611000033', 'bashir.nur@example.com', 'ENG Year 1 - B');

-- Courses ------------------------------------------------------------------
INSERT INTO courses (id, department_id, teacher_id, code, title, credit_hours) VALUES
(1, 1, 1, 'CS101', 'Introduction to Programming', 3),
(2, 1, 1, 'CS201', 'Data Structures and Algorithms', 3),
(3, 1, 2, 'CS301', 'Database Systems', 3),
(4, 2, 3, 'IT101', 'Web Application Development', 3),
(5, 2, 3, 'IT201', 'Computer Networks', 3),
(6, 3, 4, 'BA101', 'Principles of Management', 3),
(7, 3, 4, 'BA201', 'Financial Accounting', 3),
(8, 4, 5, 'ENG101', 'Engineering Mechanics', 3);

-- Marks ----------------------------------------------------------------------
INSERT INTO marks (student_id, course_id, coursework, midterm, final_exam) VALUES
(1, 1, 18, 26, 44),
(1, 2, 16, 22, 40),
(2, 1, 15, 20, 38),
(2, 2, 14, 18, 35),
(3, 1, 20, 28, 48),
(3, 2, 19, 27, 46),
(4, 1, 12, 16, 30),
(4, 2, 13, 17, 32),
(5, 1, 17, 24, 42),
(6, 4, 18, 25, 43),
(6, 5, 16, 22, 39),
(7, 4, 14, 19, 34),
(7, 5, 15, 20, 36),
(8, 4, 19, 26, 45),
(9, 5, 12, 15, 28),
(10, 6, 16, 21, 38),
(11, 6, 14, 18, 33),
(12, 7, 17, 23, 41),
(13, 8, 15, 19, 35),
(14, 8, 18, 24, 42);

-- News -------------------------------------------------------------------
INSERT INTO news (title, body, category, publish_date, status) VALUES
('New Semester Registration Opens', 'Registration for the new semester is now open for all departments. Students should visit the registrar office or use the student portal to complete registration before the deadline.', 'Notice', '2026-01-05', 'Published'),
('Annual Tech Exhibition 2026', 'The Faculty of Computer Science & IT will host its annual technology exhibition showcasing student projects in software engineering, networking and artificial intelligence.', 'Event', '2026-01-12', 'Published'),
('Mid-Term Examination Schedule Released', 'The mid-term examination timetable for all faculties has been published. Students are advised to check their class pages for exact dates and venues.', 'Notice', '2026-01-18', 'Published'),
('University Signs Partnership with Local Industry', 'Jamhuriya University has signed a memorandum of understanding with several local companies to provide internship opportunities for graduating students.', 'News', '2026-01-22', 'Published'),
('Guest Lecture on Cloud Computing', 'A guest lecture on modern cloud computing practices will be held for Computer Science and IT students, presented by an industry professional.', 'Event', '2026-01-28', 'Published');

-- Pages ----------------------------------------------------------------------
INSERT INTO pages (id, title, slug, content, link, show_in_menu, show_in_sidebar, sort_order, status) VALUES
(1, 'Home', 'home', 'Welcome to the home page.', 'index.php', 1, 0, 1, 'Published'),
(2, 'News', 'news', 'Latest news and events.', 'news.php', 1, 1, 2, 'Published'),
(3, 'About Us', 'about', '<p>Jamhuriya University of Science & Technology (JUST) is a leading institution of higher learning in Somalia. The Faculty of Computer Science & IT is committed to producing skilled graduates ready for the modern technology industry.</p><p>Our mission is to deliver quality education through modern teaching methods, practical training and strong industry partnerships.</p>', NULL, 1, 1, 3, 'Published'),
(4, 'Admission', 'admission', '<p>Admission to Jamhuriya University is open to all qualified high school graduates. Applicants must submit their academic certificates, a national ID copy and complete the admission form at the registrar office.</p><p>For more information about programs, fees and intake dates, please contact the admissions office.</p>', NULL, 1, 1, 4, 'Published'),
(5, 'Contact Us', 'contact', '<p>You can reach the university through the address, phone number and email listed in the footer of this website, or by visiting the campus during office hours, Sunday to Thursday, 8:00 AM to 4:00 PM.</p>', NULL, 1, 1, 5, 'Published');
