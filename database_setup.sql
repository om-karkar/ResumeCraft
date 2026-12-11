-- IMPORTANT: Run this in phpMyAdmin > resumecraft > SQL.
-- Password must be VARCHAR(255), because password_hash() produces hashes longer than MD5.
ALTER TABLE users MODIFY Password VARCHAR(255) NOT NULL;

-- Run this once in phpMyAdmin > resumecraft > SQL.
-- Your existing users table must contain U_Name, Email and Password.

ALTER TABLE users ADD COLUMN Profile_Photo VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS resumes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(255) NOT NULL,
    title VARCHAR(120) NOT NULL DEFAULT 'My Resume',
    data LONGTEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_resumes_user_email (user_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
