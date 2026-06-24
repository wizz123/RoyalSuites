# The Royal Suites — Hotel Management System

A full-stack PHP hotel administration panel with guest portal.

## Tech Stack

- **Backend:** PHP 8.1+ with PDO/MySQL
- **Database:** MySQL 8.0+ (or MariaDB 10.5+)
- **Frontend:** Vanilla HTML/CSS/JS — no framework required
- **Icons:** Tabler Icons (CDN)
- **Fonts:** Cormorant Garamond + Inter (Google Fonts CDN)

## Features

### Admin Portal
- **Dashboard** — live stats, recent bookings, quick-approve/reject
- **Bookings** — full reservation management with filters, search, pagination
- **Check-ins** — arrivals list with one-click check-in/check-out
- **Cancellations** — audit trail for cancelled and rejected bookings
- **Admin Accounts** — Super Admin can create, edit, suspend, and delete staff admins with granular permissions
- **Suites & Rooms** — live inventory with floor, capacity, and rate info
- **Analytics** — occupancy snapshots and booking lifecycle breakdown
- **Audit Logs** — full admin activity log with IP tracking
- **Settings** — panel configuration (Super Admin only)
- **Profile** — any admin can update their info and change password

### Guest Portal
- Register and sign in with remember-me (30 days)
- Browse available suites and book with date-conflict validation
- View upcoming, active, and past bookings with reference numbers

## Quick Setup

### 1. Database

```sql
-- Run the schema file in MySQL:
mysql -u root -p < database_schema.sql
```

Or import `database_schema.sql` via phpMyAdmin.

### 2. Configuration

Edit `php/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'royal_suites');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

### 3. Deploy

Upload all files to your web server's document root (e.g. `/var/www/html/royal-suites/` or a subdirectory).

Make sure:
- PHP 8.1+ is installed with `pdo_mysql` extension
- Apache mod_rewrite is enabled (`a2enmod rewrite`)
- The `php/` directory is not web-accessible (`.htaccess` handles this)

### 4. First Login

Navigate to `login.php` and use the Admin tab:

| Field    | Value                  |
|----------|------------------------|
| Email    | `admin@royalsuites.ph` |
| Password | `Admin@1234`           |

**Change this password immediately** via My Profile → Change Password.

### 5. Delete setup_password.php

After setup, delete `setup_password.php` from the server. It is a utility file only and should not be publicly accessible in production.

## Directory Structure

```
royal-suites/
├── css/
│   └── style.css          ← All styles (single file)
├── php/
│   ├── config.php          ← DB connection, auth helpers, utilities
│   └── layout.php          ← Sidebar, topbar, footer partials
├── index.php               ← Entry point (redirects to login or dashboard)
├── login.php               ← Admin + Guest login (tab-based)
├── register.php            ← Guest registration
├── logout.php              ← Clears session and cookie
├── dashboard.php           ← Admin dashboard
├── bookings.php            ← Reservation management
├── checkins.php            ← Arrival management
├── cancellations.php       ← Cancellation log
├── admins.php              ← Staff admin CRUD (Super Admin only)
├── suites.php              ← Room inventory
├── analytics.php           ← Stats overview
├── auditlogs.php           ← Admin activity log
├── settings.php            ← System settings (Super Admin only)
├── profile.php             ← Admin profile + password change
├── guest_dashboard.php     ← Guest booking overview
├── book.php                ← Suite booking form
├── database_schema.sql     ← Full DB schema with seed data
├── .htaccess               ← Security + performance rules
└── RoyalLogo.png           ← Hotel logo
```

## Security

- CSRF tokens on all forms
- Bcrypt password hashing (cost 12)
- Session regeneration on login
- HttpOnly + SameSite=Lax cookies
- Prepared statements for all DB queries
- Role-based access control (super_admin / staff_admin)
- Audit log for all admin actions with IP recording
- Directory listing disabled via .htaccess
- SQL files blocked from public access

## Production Checklist

- [ ] Change default super admin password
- [ ] Set strong MySQL credentials in `config.php`
- [ ] Enable HTTPS and uncomment HSTS header in `.htaccess`
- [ ] Uncomment HTTP→HTTPS redirect in `.htaccess`
- [ ] Delete `setup_password.php`
- [ ] Move `php/config.php` above webroot if possible
- [ ] Set `display_errors = Off` in php.ini
- [ ] Configure regular database backups
