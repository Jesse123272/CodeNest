<?php
// config.php

// Turn on output buffering to prevent any accidental output
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'github_clone');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// Google OAuth configuration (replace with your actual credentials)
if (!defined('GOOGLE_CLIENT_ID')) define('GOOGLE_CLIENT_ID', 'your-google-client-id');
if (!defined('GOOGLE_CLIENT_SECRET')) define('GOOGLE_CLIENT_SECRET', 'your-google-client-secret');
if (!defined('GOOGLE_REDIRECT_URI')) define('GOOGLE_REDIRECT_URI', 'http://localhost/github-clone/auth.php');

// Application configuration
if (!defined('BASE_URL')) define('BASE_URL', 'http://localhost/github-clone/');
if (!defined('SITE_NAME')) define('SITE_NAME', 'GitHub Clone');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";port=3306;dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Clear any previous output
    ob_end_clean();
    die(json_encode(['success' => false, 'message' => 'Database connection failed.']));
}

// Automatically add missing password_hash column to users table if it does not exist
// Automatically add missing profile columns to users table if they do not exist

// Professional: Add missing profile columns only if not present
$profileColumns = [
    'name' => 'VARCHAR(100) NULL',
    'bio' => 'TEXT NULL',
    'location' => 'VARCHAR(100) NULL',
    'website' => 'VARCHAR(255) NULL',
    'twitter' => 'VARCHAR(100) NULL',
    'avatar' => 'VARCHAR(255) NULL',
];

try {
    $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN, 0);
    foreach ($profileColumns as $col => $type) {
        if (!in_array($col, $cols)) {
            $pdo->query("ALTER TABLE users ADD COLUMN $col $type");
        }
    }
} catch (PDOException $e) {
    // Table might not exist yet
}

// Create followers table if it doesn't exist
try {
    $pdo->query("
        CREATE TABLE IF NOT EXISTS followers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            follower_id INT NOT NULL,
            following_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_follow (follower_id, following_id)
        )
    ");
} catch (PDOException $e) {
    error_log("Error creating followers table: " . $e->getMessage());
    // Ignore if table creation fails
}


// Check if there are any tables with repository_id column that might be causing issues
try {
    $stmt = $pdo->prepare("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE COLUMN_NAME = 'repository_id' AND TABLE_SCHEMA = ?");
    $stmt->execute([DB_NAME]);
    $tables = $stmt->fetchAll();
    
    // If we find tables with repository_id, we might need to fix them
    foreach ($tables as $table) {
        // For now, we'll just log this information
        error_log("Table with repository_id found: " . $table['TABLE_NAME']);
    }
} catch (PDOException $e) {
    // Ignore errors here
}


if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: $url");
        exit;
    }
}

if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

// Determine which column the stars table uses for the repository id and expose helpers
if (!function_exists('get_stars_repo_column')) {
    function get_stars_repo_column() {
        global $pdo;
        static $col = null;
        if ($col !== null) return $col;
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM stars")->fetchAll(PDO::FETCH_COLUMN, 0);
            if (in_array('repository_id', $cols)) {
                $col = 'repository_id';
            } elseif (in_array('repo_id', $cols)) {
                $col = 'repo_id';
            } else {
                // default to repository_id (matches schema used when creating the table)
                $col = 'repository_id';
            }
        } catch (PDOException $e) {
            // If anything goes wrong, default to repository_id
            $col = 'repository_id';
        }
        return $col;
    }
}

if (!function_exists('is_repo_starred')) {
    function is_repo_starred($user_id, $repo_id) {
        global $pdo;
        $col = get_stars_repo_column();
        try {
            $stmt = $pdo->prepare("SELECT id FROM stars WHERE user_id = ? AND $col = ?");
            $stmt->execute([$user_id, $repo_id]);
            return $stmt->fetch() ? true : false;
        } catch (PDOException $e) {
            // If the query fails treat as not starred to keep UI default conservative
            return false;
        }
    }
}

// Ensure a CSRF token exists for the session so client-side scripts can read it
if (empty($_SESSION['csrf_token'])) {
    // generate_csrf_token is defined above
    generate_csrf_token();
}

// Check if user is logged in for protected pages
$current_page = basename($_SERVER['PHP_SELF']);
$protected_pages = ['dashboard.php', 'repo.php'];

if (in_array($current_page, $protected_pages) && !is_logged_in()) {
    redirect('auth.php');
}

// Create stars table if it doesn't exist (use repository_id as canonical column)
try {
    $pdo->query("
        CREATE TABLE IF NOT EXISTS stars (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            repository_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (repository_id) REFERENCES repositories(id) ON DELETE CASCADE,
            UNIQUE KEY unique_star (user_id, repository_id)
        )
    ");
} catch (PDOException $e) {
    error_log("Error creating stars table: " . $e->getMessage());
    // Ignore if table creation fails
}

// Flush output buffer
ob_end_flush();
?>