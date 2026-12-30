CREATE DATABASE IF NOT EXISTS um_queue CHARACTER SET utf8mb4;
USE um_queue;
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('student','staff','admin') NOT NULL, full_name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, status ENUM('pending','active','rejected','disabled') NOT NULL DEFAULT 'pending', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id), UNIQUE(user_id), student_no VARCHAR(30) NULL UNIQUE, student_type ENUM('old','new','transferee') NOT NULL, course VARCHAR(100) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE offices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE service_windows (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  office_id INT UNSIGNED NOT NULL, FOREIGN KEY (office_id) REFERENCES offices(id), name VARCHAR(60) NOT NULL, is_active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id), UNIQUE(user_id), office_id INT UNSIGNED NOT NULL, FOREIGN KEY (office_id) REFERENCES offices(id)
) ENGINE=InnoDB;
CREATE TABLE staff_assignments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NOT NULL, FOREIGN KEY (staff_id) REFERENCES staff(id), window_id INT UNSIGNED NOT NULL, FOREIGN KEY (window_id) REFERENCES service_windows(id), started_at DATETIME NOT NULL, ended_at DATETIME NULL
) ENGINE=InnoDB;
CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE, prefix VARCHAR(5) NOT NULL UNIQUE, status ENUM('open','paused','closed') NOT NULL DEFAULT 'closed'
) ENGINE=InnoDB;
CREATE TABLE workflow_steps (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  service_id INT UNSIGNED NOT NULL, FOREIGN KEY (service_id) REFERENCES services(id), student_type ENUM('old','new','transferee') NOT NULL, step_no INT NOT NULL, title VARCHAR(150) NOT NULL, window_id INT UNSIGNED NULL, FOREIGN KEY (window_id) REFERENCES service_windows(id), UNIQUE(service_id,student_type,step_no)
) ENGINE=InnoDB;
CREATE TABLE enrollment_schedules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_year VARCHAR(9) NOT NULL, semester ENUM('first','second','summer') NOT NULL, opens_at DATETIME NOT NULL, closes_at DATETIME NOT NULL, UNIQUE(school_year,semester)
) ENGINE=InnoDB;
CREATE TABLE queue_counters (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  service_id INT UNSIGNED NOT NULL, FOREIGN KEY (service_id) REFERENCES services(id), queue_date DATE NOT NULL, last_number INT NOT NULL DEFAULT 0, UNIQUE(service_id,queue_date)
) ENGINE=InnoDB;
-- active_key blocks two open tickets for the same student and service.
CREATE TABLE queues (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL, FOREIGN KEY (student_id) REFERENCES students(id), service_id INT UNSIGNED NOT NULL, FOREIGN KEY (service_id) REFERENCES services(id), schedule_id INT UNSIGNED NULL, FOREIGN KEY (schedule_id) REFERENCES enrollment_schedules(id), queue_date DATE NOT NULL, number INT NOT NULL, is_priority TINYINT NOT NULL DEFAULT 0, status ENUM('active','completed','cancelled','expired') NOT NULL DEFAULT 'active', checked_in_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, active_key VARCHAR(30) AS (IF(status='active', CONCAT(student_id,'-',service_id), NULL)) STORED UNIQUE, UNIQUE(service_id,queue_date,number)
) ENGINE=InnoDB;
CREATE TABLE queue_transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  queue_id INT UNSIGNED NOT NULL, FOREIGN KEY (queue_id) REFERENCES queues(id), step_id INT UNSIGNED NOT NULL, FOREIGN KEY (step_id) REFERENCES workflow_steps(id), window_id INT UNSIGNED NULL, FOREIGN KEY (window_id) REFERENCES service_windows(id), staff_id INT UNSIGNED NULL, FOREIGN KEY (staff_id) REFERENCES staff(id), status ENUM('waiting','called','serving','processing','ready','on_hold','returned','skipped','completed','cancelled') NOT NULL DEFAULT 'waiting', queued_at DATETIME NOT NULL, called_at DATETIME NULL, started_at DATETIME NULL, finished_at DATETIME NULL, INDEX(step_id,status,queued_at)
) ENGINE=InnoDB;
CREATE TABLE queue_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id INT UNSIGNED NOT NULL, FOREIGN KEY (transaction_id) REFERENCES queue_transactions(id), user_id INT UNSIGNED NULL, FOREIGN KEY (user_id) REFERENCES users(id), status ENUM('waiting','called','serving','processing','ready','on_hold','returned','skipped','completed','cancelled') NOT NULL, note VARCHAR(255) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE priority_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL, FOREIGN KEY (student_id) REFERENCES students(id), category ENUM('pwd','pregnant','senior','other') NOT NULL, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', reviewed_by INT UNSIGNED NULL, FOREIGN KEY (reviewed_by) REFERENCES users(id), created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id), message VARCHAR(255) NOT NULL, read_at DATETIME NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL, body TEXT NOT NULL, is_active TINYINT NOT NULL DEFAULT 1, created_by INT UNSIGNED NOT NULL, FOREIGN KEY (created_by) REFERENCES users(id), created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL, FOREIGN KEY (user_id) REFERENCES users(id), action VARCHAR(50) NOT NULL, detail VARCHAR(255) NOT NULL DEFAULT '', ip VARCHAR(45) NOT NULL DEFAULT '', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(action,detail,created_at)
) ENGINE=InnoDB;
CREATE TABLE system_settings (name VARCHAR(50) PRIMARY KEY, value VARCHAR(255) NOT NULL) ENGINE=InnoDB;

INSERT INTO users (role,full_name,email,password_hash,status) VALUES ('admin','System Administrator','admin@um.local','$2y$10$LKkNyCeUR7A7s2PoVeBiI.mJtpbvbGUjvvCsiWDtebsPLN00munnG','active');
INSERT INTO system_settings VALUES ('priority_ratio','2');
INSERT INTO offices (id,name) VALUES (1,'Enrollment Office'),(2,'Presidents & Chief Academic Officer Office'),(3,'Cashier'),(4,'Accounting Office');
INSERT INTO service_windows (id,office_id,name) VALUES (1,1,'Window 10'),(2,1,'Window 11'),(3,1,'Window 12'),(4,2,'ID Payment Counter'),(5,3,'Window 1'),(6,4,'Window 5');
INSERT INTO services (id,name,prefix) VALUES (1,'Enrollment','ENR');
INSERT INTO workflow_steps (service_id,student_type,step_no,title,window_id) VALUES
(1,'old',1,'Submit previous registration card and ID',3),
(1,'old',2,'Receive and fill out the new registration card',3),
(1,'old',3,'Pay for your ID',4),
(1,'old',4,'Card checking and Accounting encoding',2),
(1,'old',5,'Down payment',5),
(1,'old',6,'Submit card and receipt; get approved copy',1),
(1,'old',7,'UM ID card',6);
