STUDENT ENTRY & EXIT ATTENDANCE SYSTEM
======================================

FEATURES
- Admin login with password hashing
- First-run admin account setup
- Student registration and directory
- Browser-generated QR code for each student
- Camera QR scanner and manual Student ID lookup
- ENTRY / EXIT attendance logging with server timestamp
- Prevents EXIT before first ENTRY and consecutive duplicate statuses
- Searchable, date-filtered attendance log
- Excel-compatible CSV export

REQUIREMENTS
- Windows / macOS / Linux computer
- XAMPP (Apache + MySQL + PHP 8.0 or newer recommended)
- Modern browser
- Webcam or phone camera for QR scanning
- Internet connection for the QR code and QR scanner JavaScript libraries (CDN)

INSTALLATION (XAMPP)
1. Extract the folder "student_entry_exit_system" into:
   C:\xampp\htdocs\
2. Open XAMPP Control Panel and start Apache and MySQL.
3. Open phpMyAdmin: http://localhost/phpmyadmin
4. Import database/student_attendance.sql
   (or open it in phpMyAdmin SQL tab and run the script).
5. If your MySQL username/password differs from the XAMPP default,
   edit DB_USER and DB_PASS in config.php.
6. Open: http://localhost/student_entry_exit_system/install.php
7. Create your own administrator username and password (minimum 10 characters).
8. Sign in at: http://localhost/student_entry_exit_system/login.php
9. Add students from Students page.
10. Use the QR Scanner page to record ENTRY or EXIT.

HOW TO USE
1. Add a student with a unique Student ID, e.g. STU004.
2. A QR code is generated in the student directory. Click Print to print it.
3. Open QR Scanner and press Start camera. Allow camera access.
4. Scan the student's QR code. Confirm the student details.
5. Select ENTRY when the student arrives, or EXIT when the student leaves.
6. Click Record attendance.
7. Open Attendance Logs, choose a date range, and click Export Excel CSV.
8. Open the downloaded .csv file in Microsoft Excel. Use Save As .xlsx if needed.

IMPORTANT NOTES
- QR codes contain only the Student ID, not private student details.
- Camera access normally requires localhost or HTTPS. If deployed online, configure HTTPS.
- This project is a starter/demo application. Before real campus deployment, use HTTPS,
  strong admin passwords, regular database backups, access controls and appropriate
  student-data privacy approval.
- Remove or restrict install.php after the first administrator has been created.
- The CSV file opens in Excel; it is not a native .xlsx workbook.
- Server timezone follows the PHP/MySQL server configuration. Set it correctly for your campus.
- Student records with attendance history cannot be deleted, preserving audit history.

TROUBLESHOOTING
- "Unknown database": import database/student_attendance.sql.
- Database connection error: check MySQL is running and config.php credentials.
- Camera unavailable: allow browser camera permission; use localhost or HTTPS.
- QR scanner script not loading: check internet connection (CDN dependency).
- If using a phone to scan a QR code hosted on your PC, use HTTPS and ensure the phone
  can reach the web server on the local network.
