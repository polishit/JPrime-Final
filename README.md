# JPrime FitTrack – Setup Guide

## Requirements
- XAMPP (PHP 7.4+ and MySQL/MariaDB)
- A modern browser

---

## Step 1: Database Setup

1. Start **Apache** and **MySQL** in XAMPP Control Panel
2. Open your browser and go to: `http://localhost/phpmyadmin`
3. Click **Import** (top tab)
4. Click **Choose File** and select `database_setup.sql`
5. Click **Go** — this creates the `fittrack` database with all tables and sample data

---

## Step 2: Place Files in XAMPP

1. Copy the entire `fittrack_php` folder into:
   ```
   C:\xampp\htdocs\fittrack_php\
   ```

2. Verify `config.php` has the correct database credentials (defaults work for standard XAMPP):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');        // XAMPP default is empty password
   define('DB_NAME', 'fittrack');
   ```

---

## Step 3: Open the App

Navigate to: `http://localhost/fittrack_php/login.html`

**Demo credentials:**
| Username | Password | Role  |
|----------|----------|-------|
| admin    | admin123 | Admin |
| staff    | staff123 | Staff |

---

## File Structure

```
fittrack_php/
├── config.php           ← DB connection (edit credentials here)
├── api_login.php        ← Login authentication
├── api_dashboard.php    ← Dashboard stats, chart data, recent payments
├── api_members.php      ← Members CRUD (GET/POST/PUT/DELETE)
├── api_attendance.php   ← Check-in (GET/POST)
├── api_payments.php     ← Payments (GET/POST)
├── api_expenses.php     ← Expenses (GET/POST/DELETE)
├── api_plans.php        ← Plans (GET/POST/DELETE)
├── api_trainers.php     ← Trainers (GET/POST/DELETE)
│
├── login.html           ← Login page
├── dashboard.html       ← Dashboard with live charts & stats
├── members.html         ← Members table + Add/Edit/Delete
├── attendance.html      ← Daily check-in
├── payments.html        ← Payment recording & history
├── expenses.html        ← Expense tracking
├── plans.html           ← Membership plan cards
├── trainers.html        ← Trainer cards
│
├── dashboard.css        ← Main stylesheet (your original)
├── login.css            ← Login stylesheet (your original)
├── modal.css            ← Modal & form styles (new)
└── database_setup.sql   ← Run this once in phpMyAdmin
```

---

## Features Summary

| Page       | Features |
|------------|----------|
| Dashboard  | Live stats cards, Income vs Expenses bar chart (current year), Plan Distribution donut chart, Recent Payments table |
| Members    | Search by name/email/phone, filter by status, Add/Edit/Delete with modal form, auto-computes expiry date from plan duration |
| Attendance | Dropdown of active members, check-in button, duplicate prevention (once/day), live today's log |
| Payments   | Record payment modal, auto-fills plan price, live total income display, full payment history |
| Expenses   | Add expense modal with live amount preview, total expenses display, delete with confirmation |
| Plans      | Add plan card, member count per plan, soft delete (deactivates) |
| Trainers   | Add trainer card, assigned member count, soft delete |

---

## Notes
- All pages auto-refresh data periodically (every 15–30 seconds)
- Member expiry date is automatically computed: `joinDate + plan durationMonths`
- The expenses `type` ENUM has been extended to include `utilities` and `other` — update your DB if you created the table before running `database_setup.sql`
- For production, hash passwords using `password_hash()` in PHP
