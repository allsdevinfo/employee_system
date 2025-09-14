-- Create database and use
CREATE DATABASE IF NOT EXISTS employee_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE employee_system;

-- employees
CREATE TABLE IF NOT EXISTS employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    line_uuid VARCHAR(255) UNIQUE NOT NULL,
    line_user_id VARCHAR(255),
    name VARCHAR(100),
    phone VARCHAR(20),
    position_id INT,
    department_id INT,
    salary DECIMAL(10,2) DEFAULT 0.00,
    start_date DATE,
    status ENUM('pending', 'active', 'inactive') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_line_uuid (line_uuid),
    INDEX idx_status (status)
);

-- positions
CREATE TABLE IF NOT EXISTS positions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    base_salary DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- departments
CREATE TABLE IF NOT EXISTS departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- attendance
CREATE TABLE IF NOT EXISTS attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    check_in TIMESTAMP NULL,
    check_out TIMESTAMP NULL,
    check_in_lat DECIMAL(10, 8),
    check_in_lng DECIMAL(11, 8),
    check_out_lat DECIMAL(10, 8),
    check_out_lng DECIMAL(11, 8),
    work_hours DECIMAL(5,2) DEFAULT 0.00,
    overtime_hours DECIMAL(5,2) DEFAULT 0.00,
    date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id),
    INDEX idx_employee_date (employee_id, date),
    INDEX idx_date (date)
);

-- leave_types
CREATE TABLE IF NOT EXISTS leave_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    max_days_per_year INT DEFAULT 0,
    requires_approval BOOLEAN DEFAULT TRUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- leave_requests
CREATE TABLE IF NOT EXISTS leave_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    days_requested INT NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT NULL,
    approved_at TIMESTAMP NULL,
    file_attachment VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id),
    FOREIGN KEY (leave_type_id) REFERENCES leave_types(id),
    INDEX idx_employee_status (employee_id, status),
    INDEX idx_dates (start_date, end_date)
);

-- benefits
CREATE TABLE IF NOT EXISTS benefits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    benefit_type ENUM('vacation', 'sick', 'personal', 'maternity', 'other') NOT NULL,
    total_days INT DEFAULT 0,
    used_days INT DEFAULT 0,
    remaining_days INT GENERATED ALWAYS AS (total_days - used_days) STORED,
    year INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id),
    UNIQUE KEY unique_employee_benefit_year (employee_id, benefit_type, year),
    INDEX idx_employee_year (employee_id, year)
);

-- admins
CREATE TABLE IF NOT EXISTS admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('super_admin', 'admin', 'hr') DEFAULT 'admin',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- system_settings
CREATE TABLE IF NOT EXISTS system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- FKs
ALTER TABLE employees 
  ADD CONSTRAINT fk_emp_pos FOREIGN KEY (position_id) REFERENCES positions(id),
  ADD CONSTRAINT fk_emp_dep FOREIGN KEY (department_id) REFERENCES departments(id);

-- Seed data
INSERT INTO positions (name, description, base_salary) VALUES
('พนักงานเสิร์ฟ', 'พนักงานให้บริการลูกค้า', 15000.00),
('พนักงานครัว', 'พนักงานปรุงอาหาร', 18000.00),
('หัวหน้าแผนก', 'หัวหน้าแผนกและควบคุมการทำงาน', 25000.00),
('ผู้จัดการ', 'ผู้จัดการร้าน', 35000.00)
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO departments (name, description) VALUES
('แผนกบริการ', 'แผนกให้บริการลูกค้า'),
('แผนกครัว', 'แผนกปรุงอาหาร'),
('แผนกจัดการ', 'แผนกบริหารจัดการ')
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO leave_types (name, max_days_per_year, requires_approval, description) VALUES
('ลาป่วย', 30, TRUE, 'การลาเนื่องจากเจ็บป่วย'),
('ลากิจ', 15, TRUE, 'การลาเพื่อธุระส่วนตัว'),
('ลาพักร้อน', 10, TRUE, 'การลาพักร้อนประจำปี'),
('ลาฉุกเฉิน', 5, TRUE, 'การลาเหตุฉุกเฉิน'),
('ลาบวช', 7, TRUE, 'การลาเพื่อบวช'),
('ลาคลอด', 90, TRUE, 'การลาคลอดบุตร')
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO admins (username, password_hash, name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ผู้ดูแลระบบ', 'admin@example.com', 'super_admin')
ON DUPLICATE KEY UPDATE username=VALUES(username);

INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('restaurant_name', 'เซียนล่าหม่าล่า', 'ชื่อร้าน'),
('restaurant_lat', '13.8841009', 'พิกัด latitude ของร้าน'),
('restaurant_lng', '100.6145768', 'พิกัด longitude ของร้าน'),
('check_in_radius', '100', 'รัศมีสำหรับเช็คอิน (เมตร)'),
('work_start_time', '16:00:00', 'เวลาเริ่มงาน'),
('work_end_time', '00:00:00', 'เวลาเลิกงาน'),
('overtime_rate', '1.5', 'อัตราค่าแรงล่วงเวลา'),
('line_channel_access_token', 'REPLACE_ME', 'LINE Channel Access Token'),
('line_channel_secret', 'REPLACE_ME', 'LINE Channel Secret'),
('liff_id', 'REPLACE_ME', 'LIFF Application ID')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);

-- Haversine function (km)
DROP FUNCTION IF EXISTS haversine_km;
DELIMITER $$
CREATE FUNCTION haversine_km(lat1 DECIMAL(10,8), lon1 DECIMAL(11,8),
                             lat2 DECIMAL(10,8), lon2 DECIMAL(11,8))
RETURNS DECIMAL(10,4)
DETERMINISTIC
BEGIN
  DECLARE r INT DEFAULT 6371;
  RETURN 2 * r * ASIN(SQRT(
    POWER(SIN(RADIANS((lat2-lat1)/2)),2) +
    COS(RADIANS(lat1)) * COS(RADIANS(lat2)) *
    POWER(SIN(RADIANS((lon2-lon1)/2)),2)
  ));
END$$
DELIMITER ;

-- Daily summary view
CREATE OR REPLACE VIEW v_attendance_daily AS
SELECT a.employee_id, a.date,
       MIN(a.check_in) AS first_in,
       MAX(a.check_out) AS last_out,
       SUM(a.work_hours) AS total_hours,
       SUM(a.overtime_hours) AS total_ot
FROM attendance a
GROUP BY a.employee_id, a.date;

-- Optional log to prevent duplicate annual benefit generation
CREATE TABLE IF NOT EXISTS benefit_year_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year INT NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
