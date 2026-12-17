-- ============================================================================
-- EVSU-OC Student Publication Office (SPO) - ACR Monitoring System
-- Database Schema & Seed Data
-- ============================================================================

CREATE DATABASE IF NOT EXISTS evsu_spo_acr
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE evsu_spo_acr;

-- 1. Users Table (SPO Adviser, Editorial Board, Staff)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    position_title VARCHAR(100) NOT NULL,
    role ENUM('admin', 'member') NOT NULL DEFAULT 'member',
    department ENUM('Administration', 'Writers Department', 'Creatives Department', 'Media Department') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_dept_active (department, is_active)
) ENGINE=InnoDB;

-- 2. Quarters & Submission Windows Table
CREATE TABLE IF NOT EXISTS quarters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quarter_name VARCHAR(50) NOT NULL UNIQUE,
    deadline DATETIME NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_quarters_active (is_active)
) ENGINE=InnoDB;

-- 3. ACR Submissions Table
CREATE TABLE IF NOT EXISTS submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    quarter_id INT NOT NULL,
    drive_link TEXT NOT NULL,
    remarks VARCHAR(255) DEFAULT NULL,
    date_submitted DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Submitted', 'Late') NOT NULL DEFAULT 'Submitted',
    is_manual_override TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_quarter (user_id, quarter_id),
    CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_quarter FOREIGN KEY (quarter_id) REFERENCES quarters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Keep audit snapshots even if a submission is later deleted.
CREATE TABLE IF NOT EXISTS submission_audit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT DEFAULT NULL,
    member_id INT NOT NULL,
    member_name VARCHAR(120) NOT NULL,
    quarter_id INT NOT NULL,
    quarter_name VARCHAR(50) NOT NULL,
    actor_user_id INT DEFAULT NULL,
    actor_name VARCHAR(120) NOT NULL,
    actor_role VARCHAR(20) NOT NULL,
    action ENUM('created', 'updated', 'deleted') NOT NULL,
    previous_values LONGTEXT DEFAULT NULL,
    new_values LONGTEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_submission_audit_member_quarter (member_id, quarter_id, created_at),
    INDEX idx_submission_audit_submission (submission_id)
) ENGINE=InnoDB;

-- ============================================================================
-- Seed Default Accounts (Default password for all seed accounts: password123)
-- ============================================================================
INSERT INTO users (full_name, email, password_hash, position_title, role, department) VALUES
('Prof. Juan Dela Cruz', 'adviser@evsu.edu.ph', '$2y$10$b0JYhqyV8YPlMB/qqlT.CuwBBkgG..r4LTexA8TVto.7nHmLitECq', 'SPO Adviser', 'admin', 'Administration'),
('Maria Clara Santos', 'eic@evsu.edu.ph', '$2y$10$b0JYhqyV8YPlMB/qqlT.CuwBBkgG..r4LTexA8TVto.7nHmLitECq', 'Editor-in-Chief (Editorial Board)', 'admin', 'Writers Department'),
('Rafael Mendoza', 'assoc.ed@evsu.edu.ph', '$2y$10$b0JYhqyV8YPlMB/qqlT.CuwBBkgG..r4LTexA8TVto.7nHmLitECq', 'Associate Editor (Editorial Board)', 'admin', 'Creatives Department'),
('Angela Reyes', 'angela.writers@evsu.edu.ph', '$2y$10$b0JYhqyV8YPlMB/qqlT.CuwBBkgG..r4LTexA8TVto.7nHmLitECq', 'Section Editor (Editorial Board)', 'member', 'Writers Department'),
('Carlo Villanueva', 'carlo.creatives@evsu.edu.ph', '$2y$10$b0JYhqyV8YPlMB/qqlT.CuwBBkgG..r4LTexA8TVto.7nHmLitECq', 'Layout Artist (Staff)', 'member', 'Creatives Department'),
('Bianca Torres', 'bianca.media@evsu.edu.ph', '$2y$10$b0JYhqyV8YPlMB/qqlT.CuwBBkgG..r4LTexA8TVto.7nHmLitECq', 'Photojournalist (Staff)', 'member', 'Media Department');

-- Seed Sample Quarter
INSERT INTO quarters (quarter_name, deadline, is_active) VALUES
('Q4 2026', '2026-12-15 23:59:59', 1);

-- ============================================================================
-- MIGRATION NOTE: If you already imported the old database.sql, run this SQL
-- in phpMyAdmin instead of re-importing the whole file:
--
-- ALTER TABLE submissions
-- ADD COLUMN is_manual_override TINYINT(1) NOT NULL DEFAULT 0 AFTER status;
-- ============================================================================