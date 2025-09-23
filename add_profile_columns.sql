-- Script to add missing columns and tables to existing databases

-- Add missing profile columns to users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS name VARCHAR(100) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS location VARCHAR(100) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS website VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS twitter VARCHAR(100) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL;

-- Add missing columns to repositories table
ALTER TABLE repositories ADD COLUMN IF NOT EXISTS stars_count INT DEFAULT 0;
ALTER TABLE repositories ADD COLUMN IF NOT EXISTS forks_count INT DEFAULT 0;
ALTER TABLE repositories ADD COLUMN IF NOT EXISTS watchers_count INT DEFAULT 0;
ALTER TABLE repositories ADD COLUMN IF NOT EXISTS issues_count INT DEFAULT 0;

-- Create stars table if it doesn't exist
CREATE TABLE IF NOT EXISTS stars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    repo_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (repo_id) REFERENCES repositories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_star (user_id, repo_id)
);

-- Create forks table if it doesn't exist
CREATE TABLE IF NOT EXISTS forks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    original_repo_id INT NOT NULL,
    forked_repo_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (original_repo_id) REFERENCES repositories(id) ON DELETE CASCADE,
    FOREIGN KEY (forked_repo_id) REFERENCES repositories(id) ON DELETE CASCADE
);

-- Create password_reset_tokens table if it doesn't exist
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(100) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_token (token)
);