# Crescent Hospital Management System

A full-stack Web Programming project for managing hospital appointments and medical reports. Crescent Hospital and its seeded records are fictional.

**PHP · MySQL/MariaDB · HTML · CSS · JavaScript · XAMPP**

## Features

| Area | Capabilities |
| --- | --- |
| Public website | Browse departments, filter active doctors, see consultation fees and send a contact message. |
| Patient portal | Register, book an available slot, follow appointment status and view or download medical reports. |
| Doctor workspace | Review assigned appointments, record clinical notes and upload PDF reports. |
| Admin workspace | Manage doctors and schedules, departments, appointments, messages and hospital settings. |

A typical demo starts with a patient booking a slot. An administrator approves it, the assigned doctor uploads a PDF, and the patient opens the report in their portal.

[Setup](#local-setup) · [Testing](TESTING.md) · [Viva preparation](VIVA_PREPARATION.md)

## Technologies

- HTML5, CSS3 and vanilla JavaScript; no frontend build process or CDN dependency.
- Native PHP 8.1+ with PDO prepared statements and PHP sessions.
- MySQL 8.0.16+ or MariaDB 10.4+ (XAMPP's database is MariaDB).
- Apache with `.htaccess` support, as provided by XAMPP.
- PHP extensions: `pdo_mysql`, `mbstring`, `fileinfo`; `curl` for the integration test.
- All photos, styles and scripts are stored locally. Internet access is not required to run the application.

## Local setup

1. Install XAMPP with PHP 8.1 or later. Start Apache and MySQL in its Control Panel.
2. Copy this project into `C:\xampp\htdocs\Hospital_Management`.
3. Visit `http://localhost/phpmyadmin`, select **Import**, choose `database/hospital_management.sql`, and click **Import/Go**. The SQL creates and selects `hospital_management`, all nine tables, six departments and hospital settings.
4. Import once into a fresh database. The SQL deliberately does not drop existing tables or data. Back up an existing installation before replacing it.
5. Check `config/database.php`: defaults are host `127.0.0.1`, database `hospital_management`, user `root`, and an empty password (standard local XAMPP settings). Change these defaults if your MySQL account differs. Environment variables `HMS_DB_HOST`, `HMS_DB_NAME`, `HMS_DB_USER`, `HMS_DB_PASSWORD` override them; Apache must receive those variables too.
6. Open PowerShell inside the project directory and create the first administrator. Choose a name, email and password when prompted.

   ```powershell
   & C:\xampp\php\php.exe scripts\create_admin.php
   ```
7. Optionally run:

   ```powershell
   & C:\xampp\php\php.exe scripts\seed_demo.php
   ```

   Choose a password for the three fictional doctors. Their emails are `ayesha@crescent.example`, `omar@crescent.example` and `sara@crescent.example`. The script skips seeding if any doctor already exists. `--locked` seeds the same profiles using an undisclosed random password; the admin can assign new passwords later.
8. Visit `http://localhost/Hospital_Management/`. If you use a different folder name, use that name in the URL; internal links adjust automatically.

No Composer, Node.js, Python, framework, external backend, or package installation is needed.

## Project structure

```text
Hospital_Management/
  index.php, about.php, doctors.php, departments.php, services.php, contact.php
  login.php, register.php, logout.php, report.php
  config/database.php          PDO database connection
  includes/                    Shared helpers, authentication, layouts and role-aware views
  admin/                       Dashboard; doctors, patients, departments, appointments,
                               reports, contact messages and hospital settings
  doctor/                      Dashboard; assigned appointments, patient history and reports
  patient/                     Dashboard; booking, own appointments/reports and profile
  assets/css/style.css         Responsive public and dashboard styling
  assets/js/script.js          Mobile navigation, confirmations, availability refresh
  assets/images/               Local hospital photographs
  uploads/reports/             Randomly named PDFs; Apache denies direct access
  database/hospital_management.sql
  scripts/create_admin.php     CLI-only first admin setup
  scripts/seed_demo.php        Optional fictional doctors and weekly schedules
  tests/smoke.php              Real HTTP/MySQL integration tests with cleanup
  README.md, VIVA_PREPARATION.md, TESTING.md
```

Small role entry files set `$role` and load an explicit shared view. Shared views avoid duplicating tables and forms while still checking the logged-in role and ownership. There is no framework or dynamic file inclusion from user input.

## Using the application

### Patient registration and booking

1. Select **Patient portal → Create an account**.
2. Supply your name, email, phone, gender, date of birth, address and matching passwords.
3. Sign in, open **Book appointment**, and select a department, doctor and date.
4. Choose an available time, enter a reason, and submit. Without JavaScript, use **Check availability** after each selection.
5. The appointment starts as **Pending**. The admin can approve or reject it. View its current status under **My appointments**.
6. Cancel your own future Pending/Approved visits when needed. Completed and past visits cannot be cancelled by patients.
7. View or download reports under **Medical reports**, and edit your details or change your password under **My profile**.

### Admin

- **Doctors → Add doctor:** enter a name, unique email, initial password, department, specialization, qualification, biography and fee. Enable working days, start/end times and slot lengths (10–120 minutes). Give credentials to the doctor privately; no email service is connected.
- **Edit & schedule:** update details or assign a new password. Leave the password field blank to preserve the current password. Existing appointments remain valid when availability changes.
- **Deactivate:** prevents the doctor from logging in and accepting new bookings. Existing appointment history and reports remain intact. Review outstanding appointments before deactivation. Reactivation is supported.
- **Departments:** create and edit departments; delete only those without doctors. Foreign keys enforce this rule.
- **Patients:** search patients, open individual profiles, and review appointment history and reports.
- **Appointments:** search by patient/doctor/reference and filter by date/status. Review details, approve or reject Pending visits, and cancel Pending/Approved visits.
- **Reports:** view reports and their patient, doctor and appointment associations. Doctors associate them by selecting an appointment during upload.
- **Messages:** read contact submissions and mark them read. Reply separately using your email application; the project does not send email.
- **Hospital settings:** update hospital name, address, email, phone, introduction and optional social links. Social links are shown only when configured, avoiding fake destinations.

### Doctor

- View only your assigned appointments and patients.
- Open **View details / notes** on an Approved or Completed appointment to record diagnosis and treatment after its scheduled time.
- Mark an Approved appointment **Completed** once its scheduled time has arrived.
- Under **Medical reports**, select one of your Approved/Completed visits and upload a PDF with a title. The appointment identifies both the patient and doctor, preventing incorrect associations.
- Authorized history and reports contain only visits assigned to you, even if the patient has seen another doctor.

## Database relationships

| Table | Purpose and relationships |
| --- | --- |
| `users` | Shared credentials, role, active flag and name/email. Unique email. |
| `patients` | One-to-one with `users` through unique `user_id`; personal/contact details. |
| `doctors` | One-to-one with `users`; belongs to one department. |
| `departments` | One department has many doctors. |
| `doctor_schedules` | One doctor has up to seven weekly schedule rows; ISO weekdays 1–7. |
| `appointments` | Links one patient and doctor, date/time, reason, status and clinical notes. |
| `medical_reports` | Each report belongs to one appointment, which identifies its patient and doctor. |
| `contact_messages` | Public contact submissions and read/unread state. |
| `settings` | One row for editable hospital information and optional social URLs. |

All record tables have auto-increment primary keys and creation timestamps. `settings` intentionally uses the fixed singleton ID `1`. Foreign keys preserve relationships and prevent deleting referenced records. Doctor deactivation is used instead of deleting medical history. Reports do not duplicate patient and doctor IDs; they inherit both through the appointment.

### Booking and status rules

- All appointment times use `Asia/Karachi`; bookings can be made up to 180 days ahead.
- Only active doctors in the selected department can be booked.
- Slots are generated from the doctor's weekday start/end and slot duration. Times in the past or outside a schedule cannot be booked.
- A transaction locks the selected doctor row while availability is checked and the appointment is inserted.
- Generated column `occupied` is `1` for Pending, Approved and Completed records, and `NULL` for Rejected/Cancelled records.
- Unique keys on `(doctor_id, date, time, occupied)` and `(patient_id, date, time, occupied)` prevent simultaneous duplicate bookings, including a patient booking two doctors at exactly the same time. Multiple `NULL` values permit reuse of rejected/cancelled slots.
- Admin transitions: Pending → Approved/Rejected/Cancelled, Approved → Cancelled.
- Doctor transition: Approved → Completed (only at or after scheduled time).
- Patient transitions: own future Pending/Approved → Cancelled.
- Final statuses cannot be reopened; book a new appointment instead.

## Authentication and security

`password_hash()` stores salted hashes, and `password_verify()` checks passwords. PHP session cookies carry a session identifier, with HttpOnly and SameSite=Lax; Secure is enabled when running over HTTPS. The session ID changes on login. Every protected request reloads the active user, checks the role, and applies record ownership conditions. Deactivated users immediately lose access.

Forms use a session CSRF token and state changes use POST. Output is escaped with `htmlspecialchars()`. Database values go through prepared statements. Allowed statuses and dynamic SQL choices are restricted in code. Password changes require the patient's current password. A simple session-based login delay limits repeated attempts; it is not a distributed rate limiter.

PDF uploads require a `.pdf` extension, PDF MIME type, `%PDF-` signature and a maximum of 5 MB. Random filenames prevent filename collisions and unsafe paths. Apache denies all direct requests to `uploads/reports`; `report.php` checks the current user's authorization before streaming a file. Reports use private/no-store cache headers. This is type validation, not antivirus scanning.

The root `.htaccess` configures the upload limits for Apache mod_php. If your PHP handler ignores these settings, set `upload_max_filesize=5M` and `post_max_size=6M` in `C:\xampp\php\php.ini` and restart Apache. Keep `.htaccess` enabled: serving through PHP's built-in server does not enforce the direct-file protections and is not supported for this project.

## Testing

With Apache and MySQL running:

```powershell
& C:\xampp\php\php.exe tests\smoke.php
```

The test uses randomly named fictional users and departments, exercises real HTTP forms and MySQL persistence, and removes its own records/files afterward. It does not delete your hospital records. Run against a development installation. For a different local URL, pass it as the first argument. See `TESTING.md` for the results and remaining manual checks.

## Troubleshooting

- **Could not load page:** start MySQL, import the SQL and verify `config/database.php` credentials. Check `C:\xampp\apache\logs\error.log`.
- **Apache/MySQL won't start:** resolve port conflicts in XAMPP; use your configured Apache port in the URL.
- **No available times:** verify the doctor is active and has a schedule for that weekday. Try a future weekday. Fully booked or past slots are hidden.
- **Doctor cannot sign in:** for preseeded locked profiles, assign a password under the admin's Edit doctor screen.
- **Form expired:** refresh the page to obtain a fresh CSRF token, then submit again.
- **PDF upload failed:** check the 5 MB application limit, PHP upload settings and folder write permissions.
- **Department cannot be deleted:** move its doctors to another department first, or retain it for historical consistency.

## Design and assets

The organization of care navigation was inspired by https://my.clevelandclinic.org/; no Cleveland Clinic branding, text or assets were copied. The navy/teal identity, layout and interface copy are original to this demonstration project.

Photos downloaded from Unsplash and stored locally:

- Doctor portrait: https://images.unsplash.com/photo-1612349317150-e413f6a5b16d
- Hospital interior: https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d

Photographs illustrate the site and are not portraits of the fictional seeded doctors. Review the [Unsplash license](https://unsplash.com/license) if reusing the project outside your coursework.
