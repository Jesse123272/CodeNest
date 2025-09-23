-- =========================================================
-- github_clone.sql  (CANONICAL)
-- This file is the canonical SQL schema and seed data for the project.
-- Other SQL scripts in the repo (migrations/, create_*.sql) are kept
-- for reference or targeted migrations. Apply destructive ALTERs only
-- after creating a backup and reviewing the migration notes below.
-- =========================================================
-- github_clone.sql
CREATE DATABASE IF NOT EXISTS github_clone;
USE github_clone;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255),
    google_id VARCHAR(100) UNIQUE,
    avatar_url VARCHAR(255) DEFAULT 'default-avatar.png',
    name VARCHAR(100) NULL,
    bio TEXT NULL,
    location VARCHAR(100) NULL,
    website VARCHAR(255) NULL,
    twitter VARCHAR(100) NULL,
    avatar VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Repositories table
CREATE TABLE repositories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    visibility ENUM('public', 'private') DEFAULT 'public',
    is_fork TINYINT(1) DEFAULT 0,
    stars_count INT DEFAULT 0,
    forks_count INT DEFAULT 0,
    watchers_count INT DEFAULT 0,
    issues_count INT DEFAULT 0,
    default_branch VARCHAR(100) DEFAULT 'main',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_repo (owner_id, name)
);

-- Add indexes for better query performance
CREATE INDEX idx_repositories_owner ON repositories(owner_id);
CREATE INDEX idx_repositories_name ON repositories(name);
CREATE INDEX idx_issues_repo_state ON issues(repo_id, state);
CREATE INDEX idx_stars_user_repo ON stars(user_id, repo_id);
CREATE INDEX idx_forks_original ON forks(original_repo_id);
CREATE INDEX idx_commits_author ON commits(author_id);

-- Branches table
CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    repo_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    latest_commit_hash VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (repo_id) REFERENCES repositories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_branch (repo_id, name)
);

-- Commits table
CREATE TABLE commits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NOT NULL,
    hash VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    author_id INT NOT NULL,
    parent_hash VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_commit_hash (hash)
);

-- Issues table
CREATE TABLE issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    repo_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    body TEXT,
    author_id INT NOT NULL,
    assignee_id INT,
    state ENUM('open', 'closed') DEFAULT 'open',
    is_locked TINYINT(1) DEFAULT 0,
    comment_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    closed_at TIMESTAMP NULL,
    FOREIGN KEY (repo_id) REFERENCES repositories(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Comments table
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    issue_id INT NOT NULL,
    author_id INT NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Stars table (for repositories)
CREATE TABLE stars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    repo_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (repo_id) REFERENCES repositories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_star (user_id, repo_id)
);

-- Forks table
CREATE TABLE forks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    original_repo_id INT NOT NULL,
    forked_repo_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (original_repo_id) REFERENCES repositories(id) ON DELETE CASCADE,
    FOREIGN KEY (forked_repo_id) REFERENCES repositories(id) ON DELETE CASCADE
);

-- Password reset tokens table
CREATE TABLE password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(100) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_token (token)
);

-- Insert sample data
INSERT INTO users (username, email, password_hash, bio, location) VALUES
('octocat', 'octocat@github.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'The iconic GitHub Octocat', 'San Francisco, CA'),
('testuser', 'test@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Just a test user', 'Internet');

INSERT INTO repositories (owner_id, name, description, stars_count, forks_count, issues_count) VALUES
(1, 'Hello-World', 'My first repository on GitHub!', 1523, 342, 12),
(1, 'Spoon-Knife', 'This repo is for demonstration purposes only.', 10567, 2134, 3),
(2, 'test-repo', 'A test repository', 5, 1, 0);

INSERT INTO branches (repo_id, name, latest_commit_hash) VALUES
(1, 'main', '6dcb09b5b57875f334f61aebed695e2e4193db5e'),
(1, 'development', '6dcb09b5b57875f334f61aebed695e2e4193db5e'),
(2, 'main', '6dcb09b5b57875f334f61aebed695e2e4193db5e');

INSERT INTO commits (branch_id, hash, message, author_id, parent_hash) VALUES
(1, '6dcb09b5b57875f334f61aebed695e2e4193db5e', 'Initial commit', 1, NULL);

INSERT INTO issues (repo_id, title, body, author_id, state, comment_count) VALUES
(1, 'Found a bug', 'I think there might be an issue with the login functionality', 2, 'open', 2),
(1, 'Feature request', 'Could you add dark mode?', 2, 'open', 0);

INSERT INTO comments (issue_id, author_id, body) VALUES
(1, 1, 'Thanks for reporting this. Can you provide more details?'),
(1, 2, 'Sure, I''ll create a detailed bug report with steps to reproduce.');

SELECT * FROM stars WHERE user_id = <your_user_id> AND repo_id = <repo_id>;
SELECT stars_count FROM repositories WHERE id = <repo_id>;

-- =========================================================
-- Additional canonical SQL consolidated from other scripts
-- This file is the canonical SQL for initializing the schema.
-- Other scripts in the repo are kept for reference but the
-- master copy is this file.
-- =========================================================

-- Followers table (from create_followers_table.sql)
CREATE TABLE IF NOT EXISTS followers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    follower_id INT NOT NULL,
    following_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_follow (follower_id, following_id)
);

-- Profile and repository column additions (from add_profile_columns.sql)
-- These ALTER statements are idempotent when supported by your MySQL
-- version. If your MySQL does not support IF NOT EXISTS for ALTER
-- statements, run these checks manually before applying.
ALTER TABLE users ADD COLUMN IF NOT EXISTS name VARCHAR(100) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS location VARCHAR(100) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS website VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS twitter VARCHAR(100) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL;

ALTER TABLE repositories ADD COLUMN IF NOT EXISTS stars_count INT DEFAULT 0;
ALTER TABLE repositories ADD COLUMN IF NOT EXISTS forks_count INT DEFAULT 0;
ALTER TABLE repositories ADD COLUMN IF NOT EXISTS watchers_count INT DEFAULT 0;
ALTER TABLE repositories ADD COLUMN IF NOT EXISTS issues_count INT DEFAULT 0;

-- Ensure a stars table exists; the canonical column here is `repo_id`.
-- CREATE TABLE IF NOT EXISTS stars (
--     id INT AUTO_INCREMENT PRIMARY KEY,
--     user_id INT NOT NULL,
--     repo_id INT NOT NULL,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
--     FOREIGN KEY (repo_id) REFERENCES repositories(id) ON DELETE CASCADE,
--     UNIQUE KEY unique_star (user_id, repo_id)
-- );

-- Migration notes (from migrations/fix_stars_table.sql)
-- This section contains checks and guidance to normalize the stars table
-- to use `repository_id` as the canonical column if you prefer that.
-- Review and BACKUP your database before running ALTER statements.

-- 1) Check for inconsistent rows where repository_id != repo_id
-- SELECT COUNT(*) AS mismatches FROM stars WHERE repository_id <> repo_id;

-- 2) Inspect problematic rows if mismatches > 0
-- SELECT id, user_id, repository_id, repo_id, created_at FROM stars WHERE repository_id <> repo_id LIMIT 50;

-- 3) If mismatches = 0 (or after manual reconciliation), you can drop the redundant column:
-- ALTER TABLE stars DROP COLUMN repo_id;

-- 4) Verify final table shape:
-- SHOW CREATE TABLE stars;