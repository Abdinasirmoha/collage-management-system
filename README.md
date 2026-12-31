# College Management System

A web application built with **PHP** and **MySQL** for managing the daily work of a college: users, departments, teachers, students, courses, marks, news and website pages. Visitors see a public website. Staff and students log in to a role-based dashboard.

**University:** Jamhuriya University of Science & Technology
**Faculty:** Computer Science & IT
**Course:** Web Application Dev - PHP & MySQL
**Class:** CA23s
**Project type:** Group project (20 marks)

## Group members

| # | Name | ID |
|---|------|----|
| 1 | Abdinasir Mohamed Ibrahim ID:C1230744
| 2 | Mohamed Hussien    ID:C1230553
| 3 | Sahal
| 4 | Ahmed 

## How we prepared this project (AI disclosure)

We prepared this project with the help of AI, mainly **Claude (by Anthropic)**, used through **Claude Code**.

- We wrote the project requirements and the plan, based on our teacher's description.
- Claude helped us write the prompt, generate the PHP, SQL, CSS and JavaScript code, and test it.
- We ran the system on XAMPP, tested every feature ourselves, and reviewed the code.
- We study and understand the code, and we can explain it in the presentation.

## Features

- **Public website:** home page with header, horizontal menu, left sidebar, content area and footer. All content is read from the database.
- **Registration:** auto ID, first name, last name, sex, username, password, phone, email, profile picture, user type and user status. New accounts start as *Not Active* until the Admin approves them.
- **Login:** username, password, Remember Me, Sign Up link and Forgot Password link.
- **Logout:** destroys the session and removes all login cookies.
- **Automatic session expiry:** after 5 minutes of no activity the user sees a "session expired" page and can log in again. A warning with a "Stay logged in" button appears one minute before.
- **Forgot password:** the user sends a request, the Admin approves it and gives the user a one-time reset link that is valid for 1 hour.
- **Dashboard with 9 modules:** Users, Departments, Teachers, Students, Courses, Marks, News, Pages and Settings. Each module has search, pagination, add, edit and delete.
- **Three roles:**
  - **Admin:** full control of everything.
  - **Teacher:** manages marks only for their own courses.
  - **Student:** views only their own marks, total and grade.
- **Validation:** every form is checked in the browser and again on the server.
- **Security:** hashed passwords, prepared statements, CSRF tokens, escaped output, safe picture upload, and server-side access checks.

## Technologies

- PHP 8 (procedural style with functions) and MySQLi with prepared statements
- MySQL / MariaDB
- HTML5, CSS3 (one external stylesheet) and a little JavaScript
- XAMPP (Apache + MySQL)
- Git and GitHub

No framework, no Composer and no internet connection are needed to run it.

## Folder structure

```
college_management_system/
  index.php  page.php  news.php
  register.php  login.php  logout.php
  forgot_password.php  reset_password.php
  session_expired.php  keep_alive.php
  config/connection.php
  includes/        functions.php, auth.php, header.php, sidebar.php, footer.php,
                   dashboard_header.php, dashboard_footer.php
  dashboard/       index.php, profile.php, users.php, departments.php, teachers.php,
                   students.php, courses.php, marks.php, news.php, pages.php, settings.php
  css/style.css
  js/main.js
  images/
  uploads/profiles/
  database/college_management_db.sql
```

## Database

Database name: `college_management_db`. It has 9 tables.

| Table | Purpose |
|-------|---------|
| users | Accounts, roles, status, remember-me and password-reset tokens |
| departments | College departments |
| teachers | Teacher records, linked to users and departments |
| students | Student records, linked to users and departments |
| courses | Courses, linked to a department and a teacher |
| marks | Coursework, midterm and final marks for each student and course |
| news | News, events and notices |
| pages | Website pages, menu and sidebar links |
| settings | Site name, slogan, footer text, session timeout and more |

## Installation (XAMPP)

1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy the project folder to `C:\xampp\htdocs\college_management_system`.
3. Open `http://localhost/phpmyadmin`, click **Import**, choose `database/college_management_db.sql` and click **Go**.
4. If your MySQL has a password, edit the database settings in `config/connection.php`.
5. Open `http://localhost/college_management_system/` in your browser.

## Demo accounts

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `Admin@123` |
| Teacher | `teacher` | `Teacher@123` |
| Student | `student` | `Student@123` |

These accounts are for testing only. Change the passwords before any real use.

## Teacher requirements and where we implemented them

| Requirement | Where |
|-------------|-------|
| 1. Home page with header, horizontal navigation, left sidebar, content and footer | `index.php`, `includes/header.php`, `includes/sidebar.php`, `includes/footer.php` |
| 2. External style sheet | `css/style.css` |
| 3. Database connection page | `config/connection.php` |
| 4. User registration page | `register.php` |
| 5. Dashboard with insert, update and delete | `dashboard/` (9 modules) |
| 6. Login page with Remember Me, Sign Up and Forgot Password | `login.php`, `forgot_password.php`, `reset_password.php` |
| 7. Proper logout | `logout.php` |
| 8. Automatic session expiry | `includes/auth.php`, `session_expired.php`, `keep_alive.php`, `js/main.js` |
| Website content read from the database | `pages`, `news` and `settings` tables, used by all public pages |
| Form validation | `includes/functions.php` and the browser checks in each form |
| Cookies and sessions | `includes/auth.php`, `login.php`, `logout.php` |

## Notes

- To test the session expiry quickly, change `session_timeout_minutes` in the Settings module to 1, then set it back to 5.
- Uploaded pictures are saved in `uploads/profiles/`. PHP files cannot run there.

## Testing summary

We tested registration, approval, login, Remember Me, logout, session expiry, forgot password, all 9 modules (add, edit, delete), role restrictions, CSRF protection, script injection and dangerous file uploads.

## License

Made for education at Jamhuriya University of Science & Technology.
