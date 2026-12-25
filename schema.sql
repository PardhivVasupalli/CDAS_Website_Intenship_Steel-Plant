CREATE DATABASE IF NOT EXISTS delay_analysis_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE delay_analysis_system;

CREATE TABLE IF NOT EXISTS users (
 emp_no VARCHAR(30) PRIMARY KEY,
 password VARCHAR(255) NOT NULL,
 emp_name VARCHAR(100) NOT NULL,
 dept VARCHAR(100) NOT NULL,
 designation VARCHAR(100) NOT NULL DEFAULT '',
 role ENUM('sys_admin','dept_admin','ppm_admin','dept_user','ppm_user') NOT NULL DEFAULT 'dept_user',
 active ENUM('Yes','No') NOT NULL DEFAULT 'Yes',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS equipment_master (
 id INT AUTO_INCREMENT PRIMARY KEY,
 shop_code VARCHAR(30) NOT NULL,
 shop_desc VARCHAR(120) NOT NULL,
 eqpt_code VARCHAR(50) NOT NULL,
 eqpt_name VARCHAR(150) NOT NULL,
 sub_eqpt_code VARCHAR(50) DEFAULT NULL,
 sub_eqpt_name VARCHAR(150) DEFAULT NULL,
 is_conveyor TINYINT(1) NOT NULL DEFAULT 0,
 is_demo TINYINT(1) NOT NULL DEFAULT 0,
 UNIQUE KEY uq_equipment (shop_code,eqpt_code,sub_eqpt_code),
 INDEX idx_shop (shop_code), INDEX idx_eqpt (eqpt_code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS delays_data (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 shop_code VARCHAR(30) NOT NULL,
 shop_desc VARCHAR(120) NOT NULL,
 eqpt_code VARCHAR(50) NOT NULL,
 eqpt_name VARCHAR(150) NOT NULL,
 sub_eqpt_code VARCHAR(50) DEFAULT NULL,
 sub_eqpt_name VARCHAR(150) DEFAULT NULL,
 agency VARCHAR(40) NOT NULL,
 delay_from DATETIME NOT NULL,
 delay_upto DATETIME NOT NULL,
 delay_duration_minutes INT NOT NULL,
 delay_desc TEXT NOT NULL,
 entered_by VARCHAR(30) NULL,
 source_file VARCHAR(100) NULL,
 source_row INT NULL,
 source_record LONGTEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_delay_user FOREIGN KEY (entered_by) REFERENCES users(emp_no),
 UNIQUE KEY uq_delay_source (source_file,source_row),
 INDEX idx_delay_from (delay_from), INDEX idx_delay_shop (shop_code), INDEX idx_delay_eqpt (eqpt_code)
) ENGINE=InnoDB;

-- Demo login: employee number admin / password admin123
INSERT IGNORE INTO users(emp_no,password,emp_name,dept,designation,role,active)
VALUES('admin','$2y$10$w/8N55Y87pYqSqXK0L4A5uiMSK1oPQEsW/uy6moiAECRun9pwEDdu','CDAS Administrator','IT & ERP','System Administrator','sys_admin','Yes');

