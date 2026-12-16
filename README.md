# BloodLink - Blood Donor Finder (PHP + MySQL MVC)

**Course Project:** Blood Donor Finder (BloodLink)  
**Institution:** American International University-Bangladesh (AIUB)  
**Technologies:** PHP 8+ (PDO), MySQL / MariaDB (XAMPP), HTML5, CSS3, JavaScript

---

## Project Overview

BloodLink is a role-based web application that connects blood donors, patients, and partner hospitals/blood banks using a PHP MVC architecture and MySQL database:
- **Role-Based Access Control (RBAC)** via PHP sessions across 4 user roles: **Admin**, **Donor**, **Patient**, and **Hospital**.
- **Admin Verification Gatekeeping**: Blood requests start as `Pending` and must be approved by an Admin before donors can respond. New hospital registrations also require Admin approval.
- **Urgent Matching & Click-to-Call**: Matching donors see approved requests for their blood group and can respond with `"I can donate"`, while patients see donor responses and can call directly.
- **Hospital Blood Stock & Low-Stock Alerts**: Track stock bags across all 8 blood groups with automatic alerts when any group drops below 5 bags.
- **Donation Camps & Verified History**: Hospitals publish upcoming camps and verify completed donations (transactional update to donor history and last donation date).
- **Server-Side Validation & PDO Prepared Statements**: All forms validate input server-side, passwords use `password_hash()` / `password_verify()`, and all SQL queries use PDO prepared statements.

---

## Setup in XAMPP (MySQL + Apache)

1. Copy/place the `BloodLink-Mid` folder inside `C:\xampp\htdocs\`.
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin`.
4. Click the **Import** tab (or **SQL** tab), select `database.sql` from this project root, and click **Import / Go**.
   - This creates the `bloodlink` database, all 7 tables, and sample demo data.
5. If your MySQL username/password differs from XAMPP defaults (`root` with empty password), edit `config/database.php`.
6. Visit `http://localhost/BloodLink-Mid/public/` (or `http://localhost/BloodLink-Mid/`).

---

## Project Structure

```text
BloodLink-Mid/
├── config/
│   ├── database.php                  # Shared PDO MySQL connection
│   └── helpers.php                   # Escaping, flash messages, session auth, validation
├── controllers/
│   ├── AdminController.php           # Admin dashboard, user management, requests, reports
│   ├── AuthController.php            # Login, registration, logout, demo role switch
│   ├── DonorController.php           # Donor dashboard, profile, matching requests, history
│   ├── HospitalController.php        # Blood stock, camps CRUD, verify donations, profile
│   ├── PatientController.php         # Post request, search donors, my requests, responses
│   └── PublicController.php          # Public home page & upcoming camps
├── models/
│   ├── BloodRequest.php              # Blood requests, responses & report queries
│   ├── BloodStock.php                # Hospital blood stock queries
│   ├── Camp.php                      # Donation camps CRUD queries
│   ├── DonationHistory.php           # Verified donation history queries
│   ├── DonationVerification.php      # Pending verification & transactional verify/reject
│   └── User.php                      # User auth, profile, filtering & donor search queries
├── views/
│   ├── partials/
│   │   ├── header.php                # Shared header, role nav, demo bar & flash banner
│   │   └── footer.php                # Shared footer
│   ├── public/                       # home.php, login.php, register.php, camps.php
│   ├── admin/                        # dashboard.php, users.php, requests.php, reports.php
│   ├── donor/                        # dashboard.php, profile.php, requests.php, history.php
│   ├── hospital/                     # stock.php, camps.php, verify.php, profile.php
│   └── patient/                      # post-request.php, search-donors.php, my-requests.php, edit-request.php, responses.php
├── public/
│   ├── assets/
│   │   ├── style.css                 # Flat & minimal red-accent stylesheet
│   │   └── app.js                    # Progressive UI helpers (donor fields toggle, error clear)
│   └── index.php                     # Front controller / router
├── index.php                         # Redirects to public/index.php
├── database.sql                      # phpMyAdmin / MySQL import file (schema + seed data)
└── README.md
```

---

## Demo Accounts & Credentials (Seeded in `database.sql`)

You can log in manually on the **Login** page or use the top **Quick Switch Role** bar:

| Role | Name | Email | Password | Details |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | MD Woasi Afzal (Admin) | `admin@bloodlink.org` | `admin` | Dhaka |
| **Donor** | MD Sabit Rahman | `sabit@bloodlink.org` | `donor` | Dhaka (`O+`, Active) |
| **Donor** | Riftia Bin Rafi | `rafi@bloodlink.org` | `donor` | Chattogram (`A+`, Active) |
| **Donor** | Meherab Hossain Emon | `meherab@bloodlink.org` | `donor` | Narayanganj (`B+`, Active) |
| **Patient** | Rahat Khan | `patient@bloodlink.org` | `patient` | Dhaka |
| **Patient** | Nusrat Jahan | `nusrat@bloodlink.org` | `patient` | Chattogram |
| **Hospital** | Dhaka Medical College Hospital | `hospital@bloodlink.org` | `hospital` | Dhaka |
| **Hospital** | Chattogram Medical College Hospital | `cmch@bloodlink.org` | `hospital` | Chattogram |
