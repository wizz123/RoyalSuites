-- ============================================================
--  The Royal Suites — Admin Panel
--  database/schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS royal_suites
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE royal_suites;

-- ── Admins ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(120)  NOT NULL,
  email         VARCHAR(180)  NOT NULL UNIQUE,
  phone         VARCHAR(30)   DEFAULT NULL,
  password_hash VARCHAR(255)  NOT NULL,
  role          ENUM('super_admin','staff_admin') NOT NULL DEFAULT 'staff_admin',
  status        ENUM('active','suspended')        NOT NULL DEFAULT 'active',

  -- per-account permission overrides (staff_admin only)
  can_approve_bookings   TINYINT(1) NOT NULL DEFAULT 1,
  can_manage_checkins    TINYINT(1) NOT NULL DEFAULT 1,
  can_handle_cancellations TINYINT(1) NOT NULL DEFAULT 0,

  created_by    INT UNSIGNED  DEFAULT NULL,  -- super admin who created this account
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Guests ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS guests (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name  VARCHAR(120) NOT NULL,
  email      VARCHAR(180) NOT NULL,
  phone      VARCHAR(30)  DEFAULT NULL,
  password_hash VARCHAR(255) DEFAULT NULL,
  remember_token_hash VARCHAR(255) DEFAULT NULL,
  remember_token_expires_at DATETIME DEFAULT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Suites / Rooms ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS suites (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120)  NOT NULL,
  suite_type  VARCHAR(60)   DEFAULT NULL,
  floor       TINYINT       DEFAULT NULL,
  capacity    TINYINT       NOT NULL DEFAULT 2,
  rate_per_night DECIMAL(10,2) NOT NULL,
  status      ENUM('available','maintenance','occupied') NOT NULL DEFAULT 'available',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Bookings ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS bookings (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference_no   VARCHAR(20)  NOT NULL UNIQUE,
  guest_id       INT UNSIGNED NOT NULL,
  suite_id       INT UNSIGNED NOT NULL,
  check_in_date  DATE         NOT NULL,
  check_out_date DATE         NOT NULL,
  guests_count   TINYINT      NOT NULL DEFAULT 1,
  total_amount   DECIMAL(10,2) NOT NULL DEFAULT 0,
  status         ENUM('pending','approved','rejected','checked_in','checked_out','cancelled')
                   NOT NULL DEFAULT 'pending',
  notes          TEXT         DEFAULT NULL,
  reviewed_by    INT UNSIGNED DEFAULT NULL,  -- admin who approved/rejected
  reviewed_at    DATETIME     DEFAULT NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  FOREIGN KEY (guest_id)    REFERENCES guests(id)  ON DELETE CASCADE,
  FOREIGN KEY (suite_id)    REFERENCES suites(id)  ON DELETE CASCADE,
  FOREIGN KEY (reviewed_by) REFERENCES admins(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Audit log ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_logs (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED DEFAULT NULL,
  action     VARCHAR(80)  NOT NULL,
  target     VARCHAR(120) DEFAULT NULL,
  detail     TEXT         DEFAULT NULL,
  ip_address VARCHAR(45)  DEFAULT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Seed: default super admin ──────────────────────────────────
-- Password: Admin@1234  (change immediately after setup)
INSERT IGNORE INTO admins
  (full_name, email, phone, password_hash, role, status)
VALUES (
  'Rafael Dela Cruz',
  'admin@royalsuites.ph',
  '+63 917 000 0001',
  '$2y$12$F6e90vDjvLdVZwGaqvq5TOo2obwTP8DfRZ9omg8SpzHuMrs4kCWhC',
  'super_admin',
  'active'
);

-- ── Seed: sample suite data ────────────────────────────────────
INSERT IGNORE INTO suites (name, suite_type, floor, capacity, rate_per_night, status) VALUES
  ('Royal Suite A',    'Royal Suite',  5, 2, 12500.00, 'available'),
  ('Royal Suite B',    'Royal Suite',  5, 2, 12500.00, 'occupied'),
  ('Penthouse Suite',  'Penthouse',    7, 4, 25000.00, 'available'),
  ('Garden Suite',     'Garden Suite', 2, 2,  8500.00, 'available'),
  ('Deluxe Room 1',    'Deluxe',       1, 2,  4500.00, 'available'),
  ('Deluxe Room 2',    'Deluxe',       1, 2,  4500.00, 'maintenance');
