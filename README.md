# HostelHub: Campus Hostel Room Booking & Maintenance Portal

**Course:** ICT353 – Software Engineering (Level 300, BSc Information Technology Education)  
**Team:** Group Eight

## Project Overview
HostelHub is a web-based campus hostel reservation and tenant maintenance management portal built with **PHP 8+ (PDO)**, **HTML5**, **CSS3**, **Vanilla JavaScript**, **MySQL**, and **Paystack Test Sandbox** integration.

## Tech Stack
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Backend:** PHP 8+ (PDO, prepared statements, Bcrypt password hashing, CSRF tokens)
- **Database:** MySQL / MariaDB (Port `3307` on XAMPP)
- **External API:** Paystack Test Sandbox (`transaction/initialize` & `transaction/verify`)

## Core Features
1. **Role-Based Authentication:** Secure registration and login for Students, Hostel Managers, and Admins.
2. **Hostel & Room Discovery:** Instant client-side filtering by search keyword, max semester price, room type (`1-in-1` to `4-in-1`), gender policy, and distance from campus.
3. **Room Booking & Paystack Sandbox Checkout:** Atomic MySQL `FOR UPDATE` bed allocation, Paystack transaction initialization/verification, offline sandbox fallback simulation, and printable digital receipts.
4. **Maintenance Ticketing:** Tenants log repair tickets (`Plumbing`, `Electrical`, `Carpentry`, `Other`) and track statuses (*Open → In Progress → Resolved*), while Hostel Managers update ticket progress and manage hostels/rooms.
5. **Admin Control Panel:** Platform administrators approve or unpublish submitted hostels.

## Project Structure
```text
├── actions/
│   ├── admin_action.php
│   ├── auth_action.php
│   ├── book_room.php
│   ├── logout.php
│   ├── manager_action.php
│   └── verify_payment.php
├── config/
│   ├── auth_guard.php
│   └── db.php
├── public/
│   ├── css/style.css
│   ├── includes/
│   │   ├── footer.php
│   │   └── header.php
│   ├── js/app.js
│   ├── dashboard_admin.php
│   ├── dashboard_manager.php
│   ├── dashboard_student.php
│   ├── index.php
│   ├── login.php
│   ├── receipt.php
│   └── register.php
├── sql/
│   └── schema.sql
├── .gitignore
└── README.md
```

## XAMPP Local Setup (MySQL on Port 3307)
1. Start **Apache** (Port `80`) and **MySQL** (Port `3307`) in the XAMPP Control Panel.
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Click **Import** → Choose `sql/schema.sql` → Click **Go** (or **Import**).
4. Verify database `hostel_portal` was created with 5 tables (`users`, `hostels`, `rooms`, `bookings`, `maintenance_tickets`) and seed data.
5. *(Optional)* Add your Paystack Test API keys (`pk_test_...` and `sk_test_...`) in `config/db.php`. Without keys, the checkout screen offers a **Simulate Sandbox Success** option for offline testing.
6. Visit `http://localhost/ICT353-Group8-Hostel-Portal/public/index.php`.

## Demo Seed Accounts (Password: `Password123`)
- **Admin:** `admin@hostelhub.edu.gh`
- **Hostel Manager 1:** `kwame.mensah@hostelhub.edu.gh`
- **Hostel Manager 2:** `abena.osei@hostelhub.edu.gh`
- **Student 1:** `kofi.boateng@st.aamusted.edu.gh` (Student ID: `5240100440`)
- **Student 2:** `ama.serwaa@st.aamusted.edu.gh` (Student ID: `5240100445`)

## Group Eight Members
- **Addai Bright Duah** (`5240100440`)
- **Douglas Boateng** (`5240100441`)
- **Patrick Salakpi Arkoh** (`5240100442`) – Group Leader
- **Sampoalaar Damiyur Moses** (`5240100443`)
- **Twumasi Edmond Ankrah** (`5240100444`)
