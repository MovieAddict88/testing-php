# Student Management System

A lightweight, responsive Student Management System built with plain PHP and MySQL. This system allows teachers to manage students, grades, and attendance, and provides a portal for parents to view their child's progress. A key feature is the QR code-based attendance system.

## Features

*   **Teacher & Parent Accounts:** Separate registration and login flows for teachers and parents.
*   **Dynamic Class Management:** Teachers can manage grades, create sections, and add custom subjects.
*   **Student Management:** Add, view, and search for students. Includes pagination for large rosters.
*   **QR Code Attendance:**
    *   Generate unique, downloadable QR codes for each student.
    *   Teachers can scan QR codes using their device's camera via a modal in the dashboard.
    *   Attendance is logged with a timestamp, subject, and teacher.
*   **Parent Dashboard:**
    *   Parents can view their child's assigned grade, section, and attendance history.
    *   Includes an in-app notification center for attendance alerts.
*   **Responsive UI:** Modern, mobile-friendly interface built with Bootstrap 5.
*   **Auto-Installer:** A simple, web-based installer (`install.php`) to set up the database and configuration.

## Technical Stack

*   **Backend:** PHP 7.4+ (Plain PHP, no frameworks)
*   **Database:** MySQL / MariaDB
*   **Frontend:** Bootstrap 5, Feather Icons
*   **Libraries (Manual/CDN):**
    *   `phpqrcode` (placeholder) for QR code generation.
    *   `html5-qrcode` for the browser-based scanner.

---

## Installation

This system includes an automatic installer to make setup as easy as possible.

1.  **Upload Files:** Upload all the project files to your web hosting server (e.g., via FTP on InfinityFree).
2.  **Create a Database:** On your hosting control panel (like cPanel), create a new, empty MySQL database. You will also need to create a database user and assign it to the database with full privileges. Note down the **database name**, **username**, and **password**.
3.  **Run the Installer:**
    *   Navigate to `https://your-domain.com/install.php` in your web browser.
    *   The installer will first show a pre-check list. Click **"Start Installation"**.
    *   On the next screen, enter the database credentials you created in the previous step.
    *   Click **"Create Config & Install"**. The script will create the `config.php` file, set up all the necessary database tables, and seed initial data.
4.  **IMPORTANT: Delete the Installer:** For security reasons, you **must** delete the `install.php` file from your server after the installation is complete.
5.  **Login:** You can now log in using the default seeded accounts.

---

## Default Accounts

The installer seeds the database with a default admin/teacher account to get you started.

*   **Teacher Login:**
    *   Go to `login_teacher.php`.
    *   **Username:** `admin` (This is a placeholder, you should register a proper teacher account)
    *   **Password:** `admin123`

*Note: The primary administrative functions are performed by the first registered teacher. It is recommended to register a new teacher account immediately after installation for full functionality.*

---

## Important Notes & Limitations

*   **Development Environment:** This application was developed without a live PHP testing environment. While every effort was made to ensure the code is correct, it has not been executed or debugged. You may encounter issues during deployment that require troubleshooting.
*   **Email Notifications:** The email notification feature (using PHPMailer) **could not be implemented**. The development environment prevented the addition of the necessary library files. The system is structured to support it, but the email-sending code itself is absent.
*   **QR Code Library:** Due to file count limitations in the development environment, a placeholder for the `phpqrcode` library was used. The `qr_generate.php` script is written to use this library, but you may need to ensure the full library is correctly placed at `vendor/phpqrcode/qrlib.php` on your server.

---

This project was created by Jules, an AI software engineer.