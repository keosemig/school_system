-- School Management System: schema + demo seed data
-- Import with phpMyAdmin (select the database first). Default logins: admin / admin123, teacher1 / admin123
CREATE DATABASE IF NOT EXISTS school_sms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_sms_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS grades, attendance, students, teachers, classes, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','teacher') NOT NULL DEFAULT 'teacher',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  class_name VARCHAR(50) NOT NULL,
  section VARCHAR(20) NOT NULL,
  room_number VARCHAR(20) NULL,
  capacity INT NOT NULL DEFAULT 30,
  subjects VARCHAR(255) NOT NULL DEFAULT '',
  UNIQUE KEY uq_class_section (class_name, section)
) ENGINE=InnoDB;

CREATE TABLE teachers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  phone VARCHAR(25) NULL,
  specialty VARCHAR(100) NULL,
  CONSTRAINT fk_teacher_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_code VARCHAR(20) NOT NULL UNIQUE,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  class_id INT NOT NULL,
  dob DATE NOT NULL,
  gender ENUM('Female','Male','Other') NOT NULL DEFAULT 'Other',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_student_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  class_id INT NOT NULL,
  date DATE NOT NULL,
  status ENUM('Present','Absent','Late') NOT NULL,
  UNIQUE KEY uq_student_date (student_id, date),
  CONSTRAINT fk_att_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  CONSTRAINT fk_att_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE grades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_name VARCHAR(50) NOT NULL,
  term VARCHAR(30) NOT NULL,
  score DECIMAL(5,2) NOT NULL,
  UNIQUE KEY uq_grade (student_id, subject_name, term),
  CONSTRAINT fk_grade_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Seed data ----------
-- password for both accounts: admin123
INSERT INTO users (username, password_hash, role) VALUES
('admin',    '$2y$12$pbLjIq7qiUHGwIQsiPhxHOZ/Nr551FkZjQUSJm4Ie0L3rH4FgJjhy', 'admin'),
('teacher1', '$2y$12$pbLjIq7qiUHGwIQsiPhxHOZ/Nr551FkZjQUSJm4Ie0L3rH4FgJjhy', 'teacher');

INSERT INTO classes (class_name, section, room_number, capacity, subjects) VALUES
('Grade 8',  'A', '101', 35, 'Mathematics, English, Science, History'),
('Grade 9',  'A', '102', 35, 'Mathematics, English, Science, History'),
('Grade 10', 'A', '201', 30, 'Mathematics, English, Science, History');

INSERT INTO teachers (user_id, first_name, last_name, email, phone, specialty) VALUES
(2,    'Sophea', 'Chan',  'sophea.chan@school.test', '012 345 678', 'Mathematics'),
(NULL, 'Dara',   'Kim',   'dara.kim@school.test',    '012 456 789', 'English'),
(NULL, 'Vanna',  'Sok',   'vanna.sok@school.test',   '012 567 890', 'Science');

INSERT INTO students (student_code, first_name, last_name, class_id, dob, gender) VALUES
('STD-2026-001','Sokha','Chea',1,'2012-03-14','Female'),('STD-2026-002','Maly','Prum',1,'2012-07-02','Female'),
('STD-2026-003','Rithy','Heng',1,'2012-11-21','Male'),('STD-2026-004','Sreyneang','Lim',1,'2012-01-30','Female'),
('STD-2026-005','Vireak','Tep',2,'2011-05-09','Male'),('STD-2026-006','Chanthy','Meas',2,'2011-09-17','Female'),
('STD-2026-007','Bopha','Ouk',2,'2011-12-05','Female'),('STD-2026-008','Samnang','Yim',2,'2011-02-26','Male'),
('STD-2026-009','Kunthea','Roth',3,'2010-04-11','Female'),('STD-2026-010','Piseth','Nhem',3,'2010-08-23','Male'),
('STD-2026-011','Davy','Keo',3,'2010-10-08','Female'),('STD-2026-012','Rotha','Sao',3,'2010-06-15','Male');

-- Attendance: today and the previous 6 days (random mix)
INSERT INTO attendance (student_id, class_id, date, status)
SELECT s.id, s.class_id, CURDATE() - INTERVAL d.n DAY,
       CASE WHEN RAND() < 0.82 THEN 'Present' WHEN RAND() < 0.5 THEN 'Late' ELSE 'Absent' END
FROM students s
CROSS JOIN (SELECT 0 AS n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6) d;

-- Grades: Term 1, four subjects each
INSERT INTO grades (student_id, subject_name, term, score)
SELECT s.id, sub.name, 'Term 1', ROUND(52 + RAND() * 46, 2)
FROM students s
CROSS JOIN (SELECT 'Mathematics' AS name UNION SELECT 'English' UNION SELECT 'Science' UNION SELECT 'History') sub;
