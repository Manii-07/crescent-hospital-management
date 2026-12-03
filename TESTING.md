# Verification record

Tested locally on 1 December 2026 using XAMPP Apache, PHP 8.3.36 and MariaDB 10.11.16 at `http://localhost/Hospital_Management/`.

## Executed

- Imported `database/hospital_management.sql` successfully using XAMPP's MySQL command-line client against a new `hospital_management` database. The script did not modify other databases.
- Confirmed the homepage returns HTTP 200 through Apache.
- Ran syntax checks across every PHP file with `C:\xampp\php\php.exe -l`.
- Ran `tests/smoke.php`: **162 checks passed**. It uses actual HTTP requests, separate session cookies and real MySQL writes, then deletes only its randomized test records and report files.

The integration suite verifies:

| Area | Executed checks |
| --- | --- |
| Public site | All public pages respond; referenced local navigation and asset paths exist |
| Authentication | Admin and doctor logins; two patient registrations/logins; logout; invalid email rejection |
| Access control | Guest redirects; incorrect-role 403; separate doctor and patient ownership checks; inactive account loses access |
| Doctors | Admin creates credentials and weekly schedules; edits fee/profile without resetting password; deactivates account |
| Departments | Create, read and edit; delete an unused department; reject deletion with dependent doctors |
| Booking | Schedule-derived slots; Pending initial status; duplicate slot, past date, invalid time and department mismatch rejected |
| Database integrity | Direct conflicting INSERT rejected by the unique constraint; patient cannot book two doctors at the same time |
| Statuses | Admin approval/rejection; assigned doctor completion; future completion rejected; own future cancellation; cancelled slot reused |
| Clinical notes | Assigned doctor records diagnosis and treatment on an elapsed approved visit |
| Reports | Valid PDF upload and metadata persistence; own patient view/download; other doctor/patient denied; fake PDF rejected |
| File protection | Apache rejects direct access to the uploaded PDF with HTTP 403 |
| CSRF | Invalid token rejects a mutation with HTTP 403 |
| Profiles/settings | Patient edits persist; hospital settings update and are restored after test |
| Contact | Form persists a contact message |
| Protected pages | Admin, doctor and patient panel pages respond without PHP error output |

The tests intentionally trigger foreign-key and unique-key exceptions. These may appear in Apache's error log as handled database exceptions; the interface returns a meaningful validation message. They are not uncaught PHP errors.

## Not executed / limitations

- **Browser screenshots and interactive desktop/mobile visual inspection were not completed.** Automatic approval review blocked the headless Chrome launch. Responsive CSS was implemented and HTTP responses were checked, but this does not substitute for visual browser testing.
- The phpMyAdmin **GUI import** was not exercised. The same SQL file imported successfully with the local MySQL client.
- Automated tests do not prove behavior under high concurrent load. They verify duplicate submission handling and the database uniqueness guarantee, not a load test.
- PDF tests verify upload validation and authorized byte delivery, not rendering in every browser PDF viewer or antivirus scanning.
- The CLI initial administrator setup is provided for the owner to choose credentials. Integration tests create temporary administrator accounts and verify login; no permanent administrator or published default password is left behind.

## Manual checks before presenting

1. Run `scripts/create_admin.php`, sign in, and assign passwords to the seeded fictional doctors.
2. View the homepage and public pages at desktop width and around 390 px mobile width. Check the mobile Menu button, readable cards, photo cropping and keyboard focus.
3. Repeat a patient booking in the browser; test the department/doctor/date refresh and confirmation message.
4. Open each role's dashboard and inspect table scrolling at mobile width.
5. Upload a real, readable PDF, open it in the patient's browser and download it. Also try a file above 5 MB to verify your Apache/PHP upload limits.
6. Set optional social URLs under Hospital settings if you need social links for the demonstration.

## Repeat the integration checks

```powershell
& C:\xampp\php\php.exe tests\smoke.php
```

For another local URL:

```powershell
& C:\xampp\php\php.exe tests\smoke.php http://localhost:8080/Hospital_Management
```

The script does not need an existing admin password. It inserts temporary credentials with securely hashed random passwords, uses them only during the test, and removes them afterward.
