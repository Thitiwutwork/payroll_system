-- =========================================
-- Payroll Management System Database
-- =========================================

CREATE DATABASE IF NOT EXISTS `payroll_db`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE `payroll_db`;

-- แผนก
CREATE TABLE `departments` (
  `dept_id` int(11) NOT NULL AUTO_INCREMENT,
  `dept_name` varchar(100) NOT NULL,
  PRIMARY KEY (`dept_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `departments` VALUES (1,'ฝ่ายบุคคล'),(2,'ฝ่ายไอที'),(3,'ฝ่ายการตลาด'),(4,'ฝ่ายบัญชี');

-- พนักงาน
CREATE TABLE `employees` (
  `emp_id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_code` varchar(20) NOT NULL UNIQUE,
  `fingerprint_id` varchar(20) DEFAULT NULL UNIQUE COMMENT 'ID ในเครื่องสแกนนิ้ว',
  `fullname` varchar(150) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `position` varchar(100) DEFAULT '',
  `base_salary` decimal(10,2) NOT NULL DEFAULT 0.00,
  `daily_wage` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'ค่าจ้างรายวัน (คำนวณจาก base_salary/30)',
  `work_start` time DEFAULT '08:00:00',
  `work_end` time DEFAULT '17:00:00',
  `ot_rate` decimal(5,2) DEFAULT 1.50 COMMENT 'อัตราค่า OT (x เท่าของรายชั่วโมง)',
  `active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`emp_id`),
  KEY `dept_id` (`dept_id`),
  CONSTRAINT `fk_emp_dept` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`dept_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `employees` (`emp_code`,`fingerprint_id`,`fullname`,`dept_id`,`position`,`base_salary`,`daily_wage`,`work_start`,`work_end`) VALUES
('EMP001','FP001','สมชาย ใจดี',2,'นักพัฒนาซอฟต์แวร์',35000.00,1166.67,'08:30:00','17:30:00'),
('EMP002','FP002','สมหญิง รักงาน',1,'เจ้าหน้าที่ HR',28000.00,933.33,'08:00:00','17:00:00'),
('EMP003','FP003','วิชัย เก่งมาก',3,'นักการตลาด',30000.00,1000.00,'09:00:00','18:00:00'),
('EMP004','FP004','นภา สดใส',4,'นักบัญชี',32000.00,1066.67,'08:00:00','17:00:00');

-- บันทึกการลงเวลา
CREATE TABLE `attendance` (
  `att_id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_id` int(11) NOT NULL,
  `att_date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `source` enum('fingerprint','manual','import') DEFAULT 'fingerprint' COMMENT 'แหล่งที่มาของข้อมูล',
  `late_minutes` int(11) DEFAULT 0,
  `ot_hours` decimal(4,2) DEFAULT 0.00,
  `note` varchar(255) DEFAULT '',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`att_id`),
  UNIQUE KEY `unique_att` (`emp_id`,`att_date`),
  KEY `emp_id` (`emp_id`),
  CONSTRAINT `fk_att_emp` FOREIGN KEY (`emp_id`) REFERENCES `employees` (`emp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ประวัติเงินเดือน
CREATE TABLE `payroll` (
  `payroll_id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_id` int(11) NOT NULL,
  `pay_month` varchar(7) NOT NULL COMMENT 'YYYY-MM',
  `work_days` int(11) DEFAULT 0,
  `absent_days` int(11) DEFAULT 0,
  `late_minutes` int(11) DEFAULT 0,
  `ot_hours` decimal(6,2) DEFAULT 0.00,
  `base_salary` decimal(10,2) DEFAULT 0.00,
  `ot_pay` decimal(10,2) DEFAULT 0.00,
  `deduct_late` decimal(10,2) DEFAULT 0.00,
  `deduct_absent` decimal(10,2) DEFAULT 0.00,
  `net_salary` decimal(10,2) DEFAULT 0.00,
  `status` enum('draft','approved') DEFAULT 'draft',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`payroll_id`),
  UNIQUE KEY `unique_payroll` (`emp_id`,`pay_month`),
  KEY `emp_id` (`emp_id`),
  CONSTRAINT `fk_payroll_emp` FOREIGN KEY (`emp_id`) REFERENCES `employees` (`emp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- users
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `fullname` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','hr') DEFAULT 'hr',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `users` VALUES (1,'admin','ผู้ดูแลระบบ','1234','admin'),(2,'hr','ฝ่ายบุคคล','1234','hr');
