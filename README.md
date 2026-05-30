# HealthSync - Healthcare Appointment & Health Record Management System

A production-quality, responsive Healthcare Appointment and Clinical Record Management System built from scratch. This project is constructed without frameworks, utilizing pure HTML5, CSS3, ES6+ Javascript, jQuery (for select AJAX helpers), and PHP 7.4+ with MySQL (connected securely via PDO).

---

## 🌟 Key Features
- **Role-based Authentication:** Custom workflows and directories for Patients, Doctors, and Administrators with session-state checks (`auth_check.php`).
- **Interactive Booking:** Live calendar time slot lookups via AJAX to prevent schedule overlaps and double-bookings.
- **Health history timeline:** Merged chronological records of patient consultations and medical file uploads.
- **Medical record uploads:** Secure patient and doctor file uploads (PDF, JPG, PNG) validating sizes, extensions, and server-side MIME types.
- **Real-time Notifications:** In-navbar alerts bell and dropdown overlay showing unread message badges.
- **Admin Control Panel:** Complete directory audits, account activation/deactivation triggers, and division-based statistics charts written purely in HTML/CSS (no external charting JS libraries).
- **Security Defenses:** CSRF token verification per form post, prepared PDO statement binding to stop SQL injection, BCRYPT password hashing, and HTML output sanitizing to block XSS attacks.

---

## 📂 Project Structure
```text
/HealthCare
│   db_setup.sql              # MySQL database schema and seed data
│   index.php                 # Public gateway landing page
│   README.md                 # Setup manual and account listing
│
├───api
│       get_availability.php  # GET availability slots (JSON)
│       get_notifications.php  # GET latest alerts (JSON)
│       mark_notification.php # POST toggle read status (JSON)
│       search_doctors.php    # GET doctor searches (JSON)
│       update_status.php     # POST update appointment status (JSON)
│
├───assets
│   ├───css
│   │       admin.css         # Styling for admin statistics & charts
│   │       auth.css          # Styling for register/login interfaces
│   │       dashboard.css     # Styling for grids, timelines & forms
│   │       style.css         # Global variables, buttons & modal overlays
│   │
│   ├───images
│   │       default-avatar.png # Default profile photo fallback
│   │
│   └───js
│           appointments.js   # AJAX slot fetchers
│           main.js           # Toast triggers & confirmation modals
│           notifications.js  # Alerts manager bell
│           validation.js     # Form field rules checks
│
├───auth
│       login.php             # Login processing
│       logout.php            # Session destruction
│       register.php          # Account sign-up (Patient vs Doctor)
│
├───includes
│       auth_check.php        # Session timeouts and permissions guards
│       db.php                # Database PDO connections helper
│       footer.php            # Modals, toasts, and scripts references
│       functions.php         # Secure uploads & global utilities
│       header.php            # Navbar, bell badges, and sidebars
│
├───uploads
│   ├───medical_records       # Destination for prescriptions & clinical files
│   └───profile_photos        # Destination for user avatar uploads
│
├───patient
│       book_appointment.php
│       browse_doctors.php
│       dashboard.php
│       health_history.php
│       medical_records.php
│       my_appointments.php
│       profile.php
│       reschedule.php
│       upload_record.php
│
├───doctor
│       add_diagnosis.php
│       appointment_detail.php
│       availability.php
│       dashboard.php
│       my_appointments.php
│       patient_records.php
│       profile.php
│
└───admin
        dashboard.php
        manage_appointments.php
        manage_records.php
        manage_users.php
        reports.php
```

---

## 🛠️ Installation & Setup Instructions

### 1. Database Import
1. Start your local web server environment (e.g., WAMP, XAMPP, or MAMP) and ensure MySQL is running.
2. Open **phpMyAdmin** in your browser (`http://localhost/phpmyadmin`).
3. Click on the **SQL** tab.
4. Open [db_setup.sql](file:///d:/CodeStufz/RealSpringProject/HealthCare/db_setup.sql) in a text editor, copy its entire contents, paste it into the phpMyAdmin SQL command box, and click **Go**.
   - This creates the database `healthcare_db` and seeds all default tables, availability logs, patient history, and demo profiles.

### 2. Connection Settings
- The database connection is handled in [includes/db.php](file:///d:/CodeStufz/RealSpringProject/HealthCare/includes/db.php).
- By default, it connects to local MySQL with the user `root` and an empty password `""`:
  ```php
  $host = '127.0.0.1';
  $db   = 'healthcare_db';
  $user = 'root';
  $pass = ''; // Adjust if WAMP/XAMPP uses a custom MySQL root password
  ```

### 3. Deploy and Serve
There are two ways to launch the app locally:
- **Option A (PHP Built-in Server):**
  1. Open a terminal inside the project directory: `d:\CodeStufz\RealSpringProject\HealthCare`
  2. Run the command:
     ```bash
     php -S localhost:8000
     ```
  3. Open your browser and navigate to `http://localhost:8000`.

- **Option B (WAMP/XAMPP Directory):**
  1. Copy the entire folder into your local web root directory (e.g., `C:\wamp64\www\healthcare-system` or `C:\xampp\htdocs\healthcare-system`).
  2. Open your browser and navigate to `http://localhost/healthcare-system/index.php`.

---

## 🔐 Demonstration & Test Accounts

You can immediately log in and test all system modules using these seeded accounts:

| Role | Email Address | Password | Details |
| :--- | :--- | :--- | :--- |
| **System Administrator** | `admin@health.com` | `admin123` | System oversight, user control, audit removals, division charts |
| **Patient A** | `patient1@health.com` | `patient123` | John Doe. Upcoming schedule, bookings panel, timeline view |
| **Patient B** | `patient2@health.com` | `patient123` | Jane Smith. Medical records archive, file upload tests |
| **Doctor A** | `doctor1@health.com` | `doctor123` | Dr. Alice Gregory (Cardiology). Hours schedule, patient chart logs |
| **Doctor B** | `doctor2@health.com` | `doctor123` | Dr. Bob Williams (Pediatrics). Accept/reject request toggles |
| **Doctor C** | `doctor3@health.com` | `doctor123` | Dr. Charlie Brown (General Medicine). Multi-day availability |
