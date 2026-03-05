-- ============================================================
-- Employee Management System (EMS) - Database Schema
-- SAST Demo Application
-- ============================================================

CREATE DATABASE IF NOT EXISTS ems_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ems_db;

-- ============================================================
-- Table: users
-- ============================================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL,
    role        ENUM('admin', 'employee') NOT NULL DEFAULT 'employee',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Table: employees
-- ============================================================
DROP TABLE IF EXISTS employees;
CREATE TABLE employees (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL,
    phone       VARCHAR(20),
    position    VARCHAR(100),
    salary      DECIMAL(15,2),
    department  VARCHAR(100),
    status      ENUM('active','inactive','on_leave') DEFAULT 'active',
    hired_date  DATE,
    address     TEXT,
    notes       TEXT,
    created_by  INT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- Table: audit_log (for demo)  
-- ============================================================
DROP TABLE IF EXISTS audit_log;
CREATE TABLE audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    action      VARCHAR(100),
    detail      TEXT,
    ip_address  VARCHAR(45),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Seed Data: Users
-- NOTE: Passwords stored as plain MD5 (intentional vulnerability)
-- admin123 => 0192023a7bbd73250516f069df18b500
-- user123  => 9dd4e461268c8034f5c8564e155c67a6
-- ============================================================
INSERT INTO users (username, password, full_name, email, role) VALUES
('admin',   MD5('admin123'),  'Quản Trị Viên',    'admin@company.local',   'admin'),
('user',    MD5('user123'),   'Nguyễn Văn An',    'an.nguyen@company.local','employee'),
('hrmanager','hr123pass',     'Trần Thị Bình',    'binh.tran@company.local','admin');

-- ============================================================
-- Seed Data: Employees
-- ============================================================
INSERT INTO employees (full_name, email, phone, position, salary, department, status, hired_date, address, notes, created_by) VALUES
('Nguyễn Văn An',       'an.nguyen@company.local',    '0901234567', 'Software Engineer',       18000000, 'IT',          'active',   '2022-01-15', 'Hà Nội',     'Nhân viên xuất sắc Q1/2024', 1),
('Trần Thị Bích',       'bich.tran@company.local',    '0912345678', 'HR Manager',              22000000, 'HR',          'active',   '2021-06-01', 'Hà Nội',     NULL,                        1),
('Lê Văn Cường',        'cuong.le@company.local',     '0923456789', 'Senior Developer',        30000000, 'IT',          'active',   '2020-03-20', 'TP.HCM',     NULL,                        1),
('Phạm Thị Dung',       'dung.pham@company.local',    '0934567890', 'Accountant',              15000000, 'Finance',     'active',   '2023-02-10', 'Đà Nẵng',    NULL,                        1),
('Hoàng Văn Em',        'em.hoang@company.local',     '0945678901', 'Marketing Specialist',    14000000, 'Marketing',   'inactive', '2021-09-05', 'Hà Nội',     'Đã nghỉ việc',              1),
('Vũ Thị Phương',       'phuong.vu@company.local',    '0956789012', 'Business Analyst',        20000000, 'IT',          'active',   '2022-07-18', 'TP.HCM',     NULL,                        1),
('Đặng Minh Quân',      'quan.dang@company.local',    '0967890123', 'DevOps Engineer',         25000000, 'IT',          'active',   '2021-11-30', 'Hà Nội',     NULL,                        1),
('Bùi Thị Hoa',         'hoa.bui@company.local',      '0978901234', 'Designer',                13000000, 'Marketing',   'on_leave', '2023-04-12', 'Cần Thơ',    'Đang nghỉ thai sản',        1),
('Ngô Quốc Hùng',       'hung.ngo@company.local',     '0989012345', 'Project Manager',         35000000, 'IT',          'active',   '2019-08-25', 'Hà Nội',     NULL,                        1),
('Tô Thị Lan',          'lan.to@company.local',       '0990123456', 'Finance Director',        45000000, 'Finance',     'active',   '2018-12-01', 'TP.HCM',     NULL,                        1);
