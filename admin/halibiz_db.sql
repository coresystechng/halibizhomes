-- Database schema

 CREATE TABLE IF NOT EXISTS contact_inquiries (
   id INT UNSIGNED NOT NULL AUTO_INCREMENT,
   source_page VARCHAR(20) NULL,
   name VARCHAR(120) NOT NULL,
   email VARCHAR(190) NOT NULL,
   phone VARCHAR(50) NOT NULL,
   subject VARCHAR(120) NULL,
   message TEXT NOT NULL,
   ip_address VARCHAR(45) NULL,
   user_agent VARCHAR(255) NULL,
   created_at DATETIME NOT NULL,
   PRIMARY KEY (id),
   INDEX idx_created_at (created_at)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 CREATE TABLE IF NOT EXISTS realtor_applications (
   id INT UNSIGNED NOT NULL AUTO_INCREMENT,
   name VARCHAR(120) NOT NULL,
   email VARCHAR(190) NOT NULL,
   phone VARCHAR(50) NOT NULL,
   address VARCHAR(255) NOT NULL,
   about TEXT NOT NULL,
   ip_address VARCHAR(45) NULL,
   user_agent VARCHAR(255) NULL,
   created_at DATETIME NOT NULL,
   PRIMARY KEY (id),
   INDEX idx_created_at (created_at)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

 CREATE TABLE IF NOT EXISTS admin_users (
   id INT UNSIGNED NOT NULL AUTO_INCREMENT,
   username VARCHAR(80) NOT NULL,
   password_hash VARCHAR(255) NOT NULL,
   created_at DATETIME NOT NULL,
   PRIMARY KEY (id),
   UNIQUE KEY uniq_username (username)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
