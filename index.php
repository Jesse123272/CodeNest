<?php
// Start session and handle database connection
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'github_clone');
define('DB_USER', 'root');
define('DB_PASS', '');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Utility functions
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Handle form submissions
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $errors[] = "Invalid CSRF token";
    } else if (isset($_POST['signup'])) {
        // Sign up logic
        $username = sanitize_input($_POST['username']);
        $email = sanitize_input($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
            $errors[] = "Please fill in all fields";
        } else if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        } else if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        } else if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[^a-zA-Z\\d]).{8,}$/', $password)) {
            $errors[] = "Password must be at least 8 characters long and include uppercase, lowercase, number, and special character.";
        } else {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);

            if ($stmt->rowCount() > 0) {
                $errors[] = "Username or email already exists";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
                if ($stmt->execute([$username, $email, $password_hash])) {
                    $success = "Account created successfully! You can now sign in.";
                } else {
                    $errors[] = "Error creating account. Please try again.";
                }
            }
        }
    }
}

$csrf_token = generate_csrf_token();

// Get popular repositories for display
$popular_repos = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.username as owner_username 
        FROM repositories r 
        JOIN users u ON r.owner_id = u.id 
        ORDER BY r.stars_count DESC, r.updated_at DESC 
        LIMIT 6
    ");
    $stmt->execute();
    $popular_repos = $stmt->fetchAll();
} catch (Exception $e) {
    // If repositories table doesn't exist yet, we'll just show an empty list
    $popular_repos = [];
}

// Get statistics for display
$total_repos = 0;
$total_users = 0;
$total_stars = 0;

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM repositories");
    $stmt->execute();
    $total_repos = $stmt->fetch()['count'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $total_users = $stmt->fetch()['count'];
    
    $stmt = $pdo->prepare("SELECT SUM(stars_count) as total FROM repositories");
    $stmt->execute();
    $result = $stmt->fetch();
    $total_stars = $result['total'] ?? 0;
} catch (Exception $e) {
    // Ignore errors, use default values
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CodeNest - Where the world builds software</title>
    <!-- Professional Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        /* CSS Variables for Light Theme */
        :root {
            /* Primary Colors */
            --bg-color: #f6f8fa;
            --primary-blue: #0969da;
            --primary-blue-hover: #0550ae;
            --primary-blue-light: #ddf4ff;
            --success-green: #2da44e;
            --success-green-hover: #1a7f37;
            --success-green-light: #dafbe1;
            --warning-yellow: #d4a72c;
            --warning-yellow-hover: #966300;
            --danger-red: #cf222e;
            --danger-red-hover: #a40e26;
            --danger-red-light: #ffebe9;
            
            /* Accent Colors */
            --highlight-purple: #8250df;
            --highlight-purple-light: #fbefff;
            --accent-orange: #bd561d;
            --accent-orange-light: #fff1e5;
            
            /* Text Colors */
            --text-primary: #1f2328;
            --text-secondary: #636c76;
            --text-tertiary: #6e7781;
            --text-inverse: #ffffff;
            --text-link: #0969da;
            --text-link-hover: #0550ae;
            
            /* Background Colors */
            --header-bg: #ffffff;
            --card-bg: #ffffff;
            --sidebar-bg: #ffffff;
            --overlay-bg: rgba(27, 31, 36, 0.7);
            
            /* Border Colors */
            --border-color: #d0d7de;
            --border-color-muted: #d8dee4;
            --border-color-emphasis: #8c959f;
            
            /* UI Colors */
            --white: #ffffff;
            --black: #1f2328;
            --gray-light: #f6f8fa;
            --gray-medium: #eaeef2;
            --gray-dark: #8c959f;
            
            /* Shadows */
            --shadow-sm: 0 1px 2px rgba(9, 30, 66, 0.08);
            --shadow-md: 0 3px 6px rgba(9, 30, 66, 0.15);
            --shadow-lg: 0 8px 24px rgba(9, 30, 66, 0.20);
            
            /* Gradients */
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            
            /* Transitions */
            --transition-default: all 0.2s ease-in-out;
            --transition-fast: all 0.1s ease-in-out;
        }

        /* Dark Theme Variables */
        .dark-theme {
            /* Primary Colors */
            --bg-color: #0d1117;
            --primary-blue: #58a6ff;
            --primary-blue-hover: #1f6feb;
            --primary-blue-light: rgba(56, 139, 253, 0.15);
            --success-green: #3fb950;
            --success-green-hover: #2ea043;
            --success-green-light: rgba(46, 164, 79, 0.15);
            --warning-yellow: #d29922;
            --warning-yellow-hover: #966300;
            --danger-red: #ff7b72;
            --danger-red-hover: #ff5547;
            --danger-red-light: rgba(248, 81, 73, 0.15);
            
            /* Accent Colors */
            --highlight-purple: #d2a8ff;
            --highlight-purple-light: rgba(184, 140, 226, 0.15);
            --accent-orange: #f0883e;
            --accent-orange-light: rgba(240, 136, 62, 0.15);
            
            /* Text Colors */
            --text-primary: #f0f6fc;
            --text-secondary: #8b949e;
            --text-tertiary: #6e7681;
            --text-inverse: #0d1117;
            --text-link: #58a6ff;
            --text-link-hover: #1f6feb;
            
            /* Background Colors */
            --header-bg: #161b22;
            --card-bg: #161b22;
            --sidebar-bg: #161b22;
            --overlay-bg: rgba(27, 31, 36, 0.9);
            
            /* Border Colors */
            --border-color: #30363d;
            --border-color-muted: #21262d;
            --border-color-emphasis: #6e7681;
            
            /* UI Colors */
            --white: #0d1117;
            --black: #f0f6fc;
            --gray-light: #161b22;
            --gray-medium: #21262d;
            --gray-dark: #6e7681;
            
            /* Shadows */
            --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.4);
            --shadow-md: 0 3px 6px rgba(0, 0, 0, 0.5);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.6);
        }

        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 16px;
            line-height: 1.6;
            color: var(--text-primary);
            background-color: var(--bg-color);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            transition: background-color 0.3s, color 0.3s;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-weight: 600;
            line-height: 1.25;
            margin: 0 0 1rem 0;
        }

        .mono {
            font-family: 'JetBrains Mono', 'SF Mono', Monaco, 'Cascadia Code', 'Roboto Mono', Consolas, 'Courier New', monospace;
        }

        a {
            text-decoration: none;
            color: var(--primary-blue);
            transition: var(--transition-default);
        }

        a:hover {
            text-decoration: underline;
        }

        button {
            cursor: pointer;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
        }

        .section {
            padding: 96px 0;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--black);
        }

        .dark-theme .section-title {
            color: var(--text-primary);
        }

        .section-description {
            text-align: center;
            color: var(--text-secondary);
            font-size: 1.25rem;
            max-width: 700px;
            margin: 0 auto 4rem;
            line-height: 1.5;
        }

        /* Header Styles */
        .header {
            background-color: var(--header-bg);
            padding: 16px 0;
            color: var(--text-inverse);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.3s, border-color 0.3s;
        }

        .dark-theme .header {
            background-color: #0d1117;
        }

        .header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 24px;
            font-weight: 700;
            color: var(--black);
            text-decoration: none;
        }

        .dark-theme .logo {
            color: var(--text-primary);
        }

        .logo:hover {
            text-decoration: none;
        }

        .logo svg {
            margin-right: 8px;
        }

        .nav-links {
            display: flex;
            gap: 24px;
        }

        .nav-links a {
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.2s;
            padding: 8px 0;
        }

        .dark-theme .nav-links a {
            color: #8b949e;
        }

        .nav-links a:hover {
            color: var(--black);
            text-decoration: none;
        }

        .dark-theme .nav-links a:hover {
            color: var(--text-primary);
        }

        .auth-buttons {
            display: flex;
            gap: 16px;
            align-items: center;
        }

        .theme-toggle {
            background: none;
            border: none;
            color: var(--text-primary);
            cursor: pointer;
            padding: 8px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .dark-theme .theme-toggle {
            color: #8b949e;
        }

        .theme-toggle:hover {
            background-color: var(--gray-medium);
        }

        .dark-theme .theme-toggle:hover {
            background-color: #30363d;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 16px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition-default);
            border: 1px solid;
            text-decoration: none;
        }

        .btn-outline {
            background: transparent;
            border-color: var(--border-color);
            color: var(--text-primary);
        }

        .dark-theme .btn-outline {
            border-color: #30363d;
            color: #c9d1d9;
            background: rgba(255, 255, 255, 0.1);
        }

        .btn-outline:hover {
            background: var(--gray-light);
            border-color: var(--border-color);
            text-decoration: none;
        }

        .dark-theme .btn-outline:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: #8b949e;
        }

        .btn-primary {
            background-color: var(--success-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
        }

        .dark-theme .btn-primary {
            background-color: #238636;
            border: 1px solid rgba(27, 31, 36, 0.15);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--success-green-hover);
            text-decoration: none;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .dark-theme .btn-primary:hover {
            background-color: #2ea44f;
        }

        /* Hero Section */
        .hero {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 120px 0 100px 0;
            background: linear-gradient(135deg, #0d1117 0%, #161b22 100%);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at center, rgba(88, 166, 255, 0.1) 0%, transparent 70%);
            z-index: 0;
        }

        .hero-bubbles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            overflow: hidden;
        }

        .hero-bubble {
            position: absolute;
            bottom: -100px;
            width: 20px;
            height: 20px;
            background: rgba(88, 166, 255, 0.15);
            border-radius: 50%;
            opacity: 0;
            animation: bubble-float 15s infinite ease-in;
        }

        .hero-bubble:nth-child(1) {
            left: 10%;
            animation-delay: 0s;
            width: 30px;
            height: 30px;
        }

        .hero-bubble:nth-child(2) {
            left: 20%;
            animation-delay: 2s;
            width: 20px;
            height: 20px;
        }

        .hero-bubble:nth-child(3) {
            left: 30%;
            animation-delay: 4s;
            width: 25px;
            height: 25px;
        }

        .hero-bubble:nth-child(4) {
            left: 40%;
            animation-delay: 1s;
            width: 15px;
            height: 15px;
        }

        .hero-bubble:nth-child(5) {
            left: 50%;
            animation-delay: 5s;
            width: 35px;
            height: 35px;
        }

        .hero-bubble:nth-child(6) {
            left: 60%;
            animation-delay: 3s;
            width: 20px;
            height: 20px;
        }

        .hero-bubble:nth-child(7) {
            left: 70%;
            animation-delay: 6s;
            width: 30px;
            height: 30px;
        }

        .hero-bubble:nth-child(8) {
            left: 80%;
            animation-delay: 4s;
            width: 25px;
            height: 25px;
        }

        .hero-bubble:nth-child(9) {
            left: 90%;
            animation-delay: 7s;
            width: 15px;
            height: 15px;
        }

        @keyframes bubble-float {
            0% {
                bottom: -100px;
                opacity: 0;
                transform: translateX(0);
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 0.5;
            }
            100% {
                bottom: 100%;
                opacity: 0;
                transform: translateX(20px);
            }
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }

        .hero-heading {
            color: #f0f6fc;
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
        }

        .hero-description {
            color: #8b949e;
            font-size: 1.5rem;
            margin-bottom: 2.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.4;
        }

        .hero-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            margin-bottom: 2.5rem;
        }

        .btn-hero {
            font-size: 1.1rem;
            padding: 14px 32px;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-hero-primary {
            background-color: var(--success-green);
            color: white;
            border: 1px solid rgba(27, 31, 36, 0.15);
            box-shadow: 0 2px 6px rgba(27, 31, 36, 0.08);
        }

        .btn-hero-primary:hover {
            background-color: var(--success-green-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(27, 31, 36, 0.15);
        }

        .btn-hero-outline {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            box-shadow: 0 2px 6px rgba(27, 31, 36, 0.04);
        }

        .dark-theme .btn-hero-outline {
            border: 1px solid #30363d;
            color: #c9d1d9;
        }

        .btn-hero-outline:hover {
            background: var(--gray-light);
            border: 1px solid var(--border-color);
        }

        .dark-theme .btn-hero-outline:hover {
            background: #30363d;
        }

        .search-form {
            display: flex;
            justify-content: center;
            max-width: 540px;
            margin: 0 auto 2.5rem;
        }

        .search-input {
            flex: 1;
            padding: 14px 16px;
            border: 1px solid var(--border-color);
            border-radius: 6px 0 0 6px;
            background: #fff;
            font-size: 1rem;
            outline: none;
            box-shadow: inset 0 1px 2px rgba(27, 31, 36, 0.05);
            color: var(--text-primary);
            background-color: var(--header-bg);
            transition: var(--transition-default);
        }

        .dark-theme .search-input {
            background-color: #0d1117;
            border: 1px solid #30363d;
            color: #f0f6fc;
        }

        .search-input:focus {
            border-color: var(--primary-blue);
            box-shadow: inset 0 1px 2px rgba(27, 31, 36, 0.05), 0 0 0 3px rgba(9, 105, 218, 0.15);
        }

        .dark-theme .search-input:focus {
            border-color: #58a6ff;
            box-shadow: inset 0 1px 2px rgba(27, 31, 36, 0.05), 0 0 0 3px rgba(88, 166, 255, 0.3);
        }

        .search-button {
            padding: 14px 24px;
            background: var(--primary-blue);
            color: #fff;
            border: 1px solid var(--primary-blue);
            border-radius: 0 6px 6px 0;
            font-size: 1rem;
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition-default);
        }

        .dark-theme .search-button {
            background: #1f6feb;
            border: 1px solid #1f6feb;
        }

        .search-button:hover {
            background: var(--primary-blue-hover);
        }

        .dark-theme .search-button:hover {
            background: #58a6ff;
            border: 1px solid #58a6ff;
        }

        /* Trusted Companies Section */
        .trusted-companies {
            background: #fff;
            padding: 48px 0 32px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .dark-theme .trusted-companies {
            background: var(--gray-light);
        }

        .trusted-companies-title {
            color: var(--text-secondary);
            font-size: 1.1rem;
            margin-bottom: 24px;
            text-align: center;
        }

        .company-logos {
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
            justify-content: center;
            align-items: center;
        }

        .company-logo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 80px;
            height: 32px;
            background: #fff;
            border-radius: 6px;
            border: 1px solid var(--border-color);
        }

        .dark-theme .company-logo {
            background: var(--gray-medium);
        }

        /* Features Section */
        .features {
            padding: 96px 0;
            background-color: var(--white);
        }

        .dark-theme .features {
            background-color: var(--bg-color);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            margin-top: 3rem;
        }

        .feature-card {
            background: #fff;
            border-radius: 8px;
            padding: 32px 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid var(--border-color);
        }

        .dark-theme .feature-card {
            background: var(--gray-light);
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            border-color: var(--border-color);
        }

        .feature-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            border-radius: 16px;
            margin: 0 auto 24px;
            color: white;
            font-size: 24px;
        }

        .feature-icon-purple {
            background: linear-gradient(135deg, #6554C0 0%, #8250df 100%);
        }

        .feature-icon-green {
            background: linear-gradient(135deg, #2ea44f 0%, #36B37E 100%);
        }

        .feature-icon-blue {
            background: linear-gradient(135deg, #0969da 0%, #218bff 100%);
        }

        .feature-icon-orange {
            background: linear-gradient(135deg, #fd8c73 0%, #ff8b00 100%);
        }

        .feature-icon-pink {
            background: linear-gradient(135deg, #fd73a7 0%, #ff6eb8 100%);
        }

        .feature-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: var(--black);
        }

        .dark-theme .feature-title {
            color: var(--text-primary);
        }

        .feature-description {
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* Popular Repositories Section */
        .popular-repos {
            padding: 96px 0;
            background-color: var(--gray-light);
        }

        .dark-theme .popular-repos {
            background-color: var(--white);
        }

        .repos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
            margin-top: 3rem;
        }

        .repo-card {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 16px;
            transition: box-shadow 0.3s;
        }

        .dark-theme .repo-card {
            background: var(--gray-light);
        }

        .repo-card:hover {
            box-shadow: var(--shadow-md);
        }

        .repo-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .repo-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-blue);
            text-decoration: none;
        }

        .repo-name:hover {
            text-decoration: underline;
        }

        .repo-visibility {
            font-size: 12px;
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 2px 8px;
        }

        .repo-description {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 16px;
            line-height: 1.5;
        }

        .repo-meta {
            display: flex;
            gap: 16px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .repo-meta span {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Steps Section */
        .steps {
            background: #fff;
            padding: 96px 0;
        }

        .dark-theme .steps {
            background: var(--bg-color);
        }

        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 32px;
            max-width: 900px;
            margin: 3rem auto 0;
        }

        .step-card {
            background: var(--gray-light);
            border-radius: 8px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .dark-theme .step-card {
            background: var(--gray-medium);
        }

        .step-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            border-radius: 50%;
            background: #eaecef;
            color: var(--text-primary);
            font-size: 20px;
            font-weight: bold;
        }

        .dark-theme .step-icon {
            background: var(--gray-medium);
        }

        .step-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 16px 0 8px 0;
            color: var(--black);
        }

        .dark-theme .step-title {
            color: var(--text-primary);
        }

        .step-description {
            color: var(--text-secondary);
        }

        /* Stats Section */
        .stats {
            background: #fff;
            padding: 64px 0 48px 0;
        }

        .dark-theme .stats {
            background: var(--bg-color);
        }

        .stats-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 48px;
            text-align: center;
        }

        .stat-item {
            min-width: 180px;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .stat-number-green {
            color: var(--success-green);
        }

        .stat-number-purple {
            color: var(--highlight-purple);
        }

        .stat-number-orange {
            color: var(--accent-orange);
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        /* Testimonials Section */
        .testimonials {
            background: var(--gray-light);
            padding: 96px 0;
        }

        .dark-theme .testimonials {
            background: var(--white);
        }

        .testimonial-container {
            max-width: 900px;
            margin: 3rem auto 0;
            position: relative;
        }

        .testimonial-slide {
            background: white;
            border-radius: 8px;
            padding: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            text-align: center;
            max-width: 700px;
            margin: 0 auto;
            border: 1px solid var(--border-color);
        }

        .dark-theme .testimonial-slide {
            background: var(--gray-light);
        }

        .testimonial-quote {
            font-size: 1.5rem;
            color: var(--black);
            font-style: italic;
            margin-bottom: 24px;
            line-height: 1.5;
        }

        .dark-theme .testimonial-quote {
            color: var(--text-primary);
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 12px;
            justify-content: center;
        }

        .author-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #eaecef;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            font-weight: bold;
        }

        .dark-theme .author-avatar {
            background: var(--gray-medium);
        }

        .author-name {
            font-weight: 600;
            color: var(--black);
        }

        .dark-theme .author-name {
            color: var(--text-primary);
        }

        .author-handle {
            color: var(--text-secondary);
        }

        .testimonial-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 2rem;
            color: var(--highlight-purple);
            cursor: pointer;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .testimonial-nav:hover {
            background: rgba(101, 84, 192, 0.1);
        }

        .testimonial-prev {
            left: 0;
        }

        .testimonial-next {
            right: 0;
        }

        /* Pricing Section */
        .pricing {
            background: #fff;
            padding: 96px 0;
        }

        .dark-theme .pricing {
            background: var(--bg-color);
        }

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 32px;
            max-width: 1000px;
            margin: 3rem auto 0;
        }

        .pricing-card {
            background: var(--gray-light);
            border-radius: 8px;
            padding: 40px 32px;
            text-align: center;
            border: 2px solid var(--border-color);
            position: relative;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .dark-theme .pricing-card {
            background: var(--gray-medium);
        }

        .pricing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        }

        .pricing-card-popular {
            background: #fff;
            border: 2px solid var(--highlight-purple);
            transform: scale(1.05);
        }

        .dark-theme .pricing-card-popular {
            background: var(--gray-light);
        }

        .pricing-card-popular:hover {
            transform: scale(1.05) translateY(-5px);
        }

        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--highlight-purple);
            color: #fff;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .pricing-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--black);
        }

        .dark-theme .pricing-title {
            color: var(--text-primary);
        }

        .pricing-price {
            font-size: 3rem;
            font-weight: 700;
            color: var(--black);
            margin-bottom: 16px;
        }

        .dark-theme .pricing-price {
            color: var(--text-primary);
        }

        .pricing-period {
            font-size: 1.5rem;
            color: var(--text-secondary);
        }

        .pricing-description {
            color: var(--text-secondary);
            margin-bottom: 32px;
        }

        .pricing-features {
            list-style: none;
            padding: 0;
            text-align: left;
            margin-bottom: 32px;
        }

        .pricing-features li {
            margin-bottom: 12px;
            display: flex;
            align-items: center;
        }

        .pricing-features li::before {
            content: "✓";
            color: var(--success-green);
            margin-right: 8px;
            font-weight: bold;
        }

        /* Newsletter Section */
        .newsletter {
            background: var(--gray-light);
            padding: 96px 0;
        }

        .dark-theme .newsletter {
            background: var(--white);
        }

        .newsletter-content {
            max-width: 600px;
            margin: 0 auto;
            text-align: center;
        }

        .newsletter-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--black);
        }

        .dark-theme .newsletter-title {
            color: var(--text-primary);
        }

        .newsletter-description {
            color: var(--text-secondary);
            font-size: 1.2rem;
            margin-bottom: 40px;
            line-height: 1.5;
        }

        .newsletter-form {
            display: flex;
            gap: 16px;
            max-width: 500px;
            margin: 0 auto;
        }

        .newsletter-input {
            flex: 1;
            padding: 16px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 1rem;
            outline: none;
            color: var(--text-primary);
            background-color: var(--header-bg);
        }

        .newsletter-input:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(9, 105, 218, 0.15);
        }

        .newsletter-button {
            padding: 16px 24px;
            background: var(--highlight-purple);
            color: #fff;
            border: 1px solid var(--highlight-purple);
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
        }

        .newsletter-button:hover {
            background: #7043c5;
        }

        .newsletter-note {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-top: 16px;
        }

        /* Footer */
        .footer {
            background: #fff;
            padding: 64px 0 32px 0;
            color: var(--text-secondary);
            border-top: 1px solid var(--border-color);
        }

        .dark-theme .footer {
            background: #0d1117;
            border-top: 1px solid #30363d;
        }

        .footer-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 60px;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 16px;
        }

        .footer-logo-container {
            min-width: 220px;
            flex: 1;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--black);
            margin-bottom: 16px;
            text-decoration: none;
        }

        .dark-theme .footer-logo {
            color: var(--text-primary);
        }

        .footer-logo:hover {
            text-decoration: none;
        }

        .footer-copyright {
            font-size: 0.875rem;
            margin-bottom: 20px;
            color: var(--text-secondary);
        }

        .social-links {
            display: flex;
            gap: 18px;
        }

        .social-link {
            color: var(--text-secondary);
            transition: color 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .social-link:hover {
            color: var(--black);
            text-decoration: none;
        }

        .dark-theme .social-link:hover {
            color: var(--text-primary);
        }

        .footer-links-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 50px;
            flex: 2;
        }

        .footer-column h4 {
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--black);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .dark-theme .footer-column h4 {
            color: var(--text-primary);
        }

        .footer-column ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-column ul li {
            margin-bottom: 12px;
        }

        .footer-column ul li a {
            color: var(--text-secondary);
            font-size: 0.875rem;
            text-decoration: none;
            transition: color 0.2s;
            font-weight: 400;
        }

        .footer-column ul li a:hover {
            color: var(--primary-blue);
            text-decoration: none;
        }

        .dark-theme .footer-column ul li a:hover {
            color: var(--primary-blue);
        }

        /* Alerts */
        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .alert-error {
            background-color: #ffebe9;
            border: 1px solid #ffcecb;
            color: #cf222e;
        }

        .dark-theme .alert-error {
            background-color: #490202;
            border: 1px solid #860101;
            color: #ff7373;
        }

        .alert-success {
            background-color: #dafbe1;
            border: 1px solid #ace1ba;
            color: #1a7f37;
        }

        .dark-theme .alert-success {
            background-color: #033a16;
            border: 1px solid #056423;
            color: #56d364;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-heading {
                font-size: 2.5rem;
            }

            .hero-description {
                font-size: 1.2rem;
            }

            .hero-buttons {
                flex-direction: column;
                gap: 12px;
            }

            .search-form {
                max-width: 100%;
            }

            .features-grid, .repos-grid, .steps-grid {
                grid-template-columns: 1fr;
            }

            .footer-container {
                flex-direction: column;
            }

            .footer-links-grid {
                grid-template-columns: repeat(2, 1fr);
                margin-top: 32px;
            }

            .nav-links {
                display: none;
            }

            .newsletter-form {
                flex-direction: column;
            }

            .pricing-card-popular {
                transform: scale(1);
            }

            .pricing-card-popular:hover {
                transform: translateY(-5px);
            }
            
            .stats-grid {
                gap: 24px;
            }
            
            .stat-item {
                min-width: 120px;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .section {
                padding: 64px 0;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .section-description {
                font-size: 1.1rem;
            }
        }

        /* Floating Buttons */
        .floating-btn {
            position: fixed;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: var(--primary-blue);
            color: white;
            border: none;
            font-size: 24px;
            cursor: pointer;
            box-shadow: var(--shadow-lg);
            transition: all 0.3s ease;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .floating-btn:hover {
            background-color: var(--primary-blue-hover);
            transform: scale(1.1);
        }

        .floating-signup {
            bottom: 20px;
            right: 20px;
        }

        .floating-help {
            bottom: 20px;
            left: 20px;
        }

        @media (max-width: 768px) {
            .floating-btn {
                width: 50px;
                height: 50px;
                font-size: 20px;
            }
        }
        
        /* User-friendly additions */
        .highlight {
            color: var(--primary-blue);
            font-weight: 600;
        }
        
        .cta-section {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--highlight-purple) 100%);
            color: white;
            text-align: center;
            padding: 80px 0;
        }

        .dark-theme .cta-section {
            background: linear-gradient(135deg, #1f6feb 0%, #8250df 100%);
        }
        
        .cta-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 24px;
        }
        
        .cta-description {
            font-size: 1.25rem;
            max-width: 700px;
            margin: 0 auto 40px;
            opacity: 0.9;
        }
        
        .btn-cta {
            background: white;
            color: var(--primary-blue);
            font-size: 1.25rem;
            font-weight: 600;
            padding: 16px 40px;
            border-radius: 8px;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            transition: var(--transition-default);
        }
        
        .btn-cta:hover {
            background: var(--gray-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.25);
        }

        .dark-theme .btn-cta {
            background: var(--gray-light);
        }
        
        .benefit-card {
            text-align: center;
            padding: 32px 24px;
        }
        
        .benefit-icon {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .benefit-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 16px;
        }
        
        .benefit-description {
            color: var(--text-secondary);
        }
        
        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-top: 3rem;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container header-container">
            <a href="/index.php" class="logo">
                <img class="site-logo" src="/assets/logo.svg" alt="CodeNest" width="40" height="40" style="margin-right:8px;">
                CodeNest
            </a>
            <nav class="nav-links">
                <a href="#">Product</a>
                <a href="#">Solutions</a>
                <a href="#">Open Source</a>
                <a href="#">Pricing</a>
            </nav>
            <div class="auth-buttons">
                <button class="theme-toggle" id="theme-toggle" aria-label="Toggle theme">
                    <svg width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M8 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 1.5a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z" class="sun-icon" />
                        <path d="M8 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm4.243-6.243a1 1 0 1 0-1.414 1.414 1 1 0 0 0 1.414-1.414zm-8.486 0a1 1 0 1 0-1.414 1.414 1 1 0 0 0 1.414-1.414zm1.414 8.486a1 1 0 1 0-1.414 1.414 1 1 0 0 0 1.414-1.414zm5.657 0a1 1 0 1 0-1.414 1.414 1 1 0 0 0 1.414-1.414zM3 8a1 1 0 1 0 2 0 1 1 0 0 0-2 0zm10 0a1 1 0 1 0 2 0 1 1 0 0 0-2 0z" class="sun-icon" />
                        <path d="M8 14a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm-5.657-2.343a1 1 0 1 0 1.414 1.414 1 1 0 0 0-1.414-1.414zm11.314 0a1 1 0 1 0 1.414 1.414 1 1 0 0 0-1.414-1.414zM8 2a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm2.343 1.657a1 1 0 1 0-1.414-1.414 1 1 0 0 0 1.414 1.414zm-4.686 0a1 1 0 1 0-1.414-1.414 1 1 0 0 0 1.414 1.414zM14 8a1 1 0 1 0-2 0 1 1 0 0 0 2 0z" class="moon-icon" style="display: none;" />
                    </svg>
                </button>
                <a href="auth.php" class="btn btn-outline">Sign in</a>
                <a href="auth.php" class="btn btn-primary">Sign up</a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-bubbles">
            <div class="hero-bubble"></div>
            <div class="hero-bubble"></div>
            <div class="hero-bubble"></div>
            <div class="hero-bubble"></div>
            <div class="hero-bubble"></div>
            <div class="hero-bubble"></div>
            <div class="hero-bubble"></div>
            <div class="hero-bubble"></div>
            <div class="hero-bubble"></div>
        </div>
        <div class="hero-content">
            <h1 class="hero-heading">Where the world builds software</h1>
            <p class="hero-description">Millions of developers and companies build, ship, and maintain their software on CodeNest—the collaborative development platform for everyone.</p>
            <div class="hero-buttons">
                <a href="auth.php" class="btn btn-hero btn-hero-primary">Sign up for CodeNest</a>
                <a href="auth.php" class="btn btn-hero btn-hero-outline">Sign in</a>
            </div>
            <form class="search-form">
                <input type="text" class="search-input" placeholder="Search repositories, projects, topics...">
                <button type="submit" class="search-button">Search</button>
            </form>
        </div>
    </section>

    <!-- Trusted by Companies Section -->
    <section class="trusted-companies">
        <div class="container">
            <div class="trusted-companies-title">Trusted by the world's leading organizations</div>
            <div class="company-logos">
                <div class="company-logo">Stripe</div>
                <div class="company-logo">Pinterest</div>
                <div class="company-logo">KPMG</div>
                <div class="company-logo">Mercedes</div>
                <div class="company-logo">P&G</div>
                <div class="company-logo">Telus</div>
                <div class="company-logo">LOGO</div>
                <div class="company-logo">BRAND</div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Build for developers, by developers</h2>
            <p class="section-description">Everything you need to build, deploy, and maintain your projects with confidence.</p>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon feature-icon-purple">
                        <svg width="32" height="32" fill="white" viewBox="0 0 16 16"><path d="M7.467 1.133a.75.75 0 0 1 1.066 0l6.334 6.334a.75.75 0 0 1-1.06 1.06l-.273-.273V13a2 2 0 0 1-2 2H4.466a2 2 0 0 1-2-2V8.254l-.273.273a.75.75 0 1 1-1.06-1.06zM3.466 13V7.06l4.034-4.034 4.034 4.034V13a.5.5 0 0 1-.5.5H3.966a.5.5 0 0 1-.5-.5z"></path></svg>
                    </div>
                    <h3 class="feature-title">Collaboration</h3>
                    <p class="feature-description">Host and review code, manage projects, and build software alongside millions of developers.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon feature-icon-green">
                        <svg width="32" height="32" fill="white" viewBox="0 0 16 16"><path d="M7.467.133a.75.75 0 0 1 1.066 0l6.334 6.334a.75.75 0 0 1-1.06 1.06l-.273-.273V13a2 2 0 0 1-2 2H4.466a2 2 0 0 1-2-2V7.254l-.273.273a.75.75 0 1 1-1.06-1.06zM3.466 13V7.06l4.034-4.034 4.034 4.034V13a.5.5 0 0 1-.5.5H3.966a.5.5 0 0 1-.5-.5z"></path></svg>
                    </div>
                    <h3 class="feature-title">Security</h3>
                    <p class="feature-description">Find and fix vulnerabilities before they reach production. Keep your code and secrets safe.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon feature-icon-blue">
                        <svg width="32" height="32" fill="white" viewBox="0 0 16 16"><path d="M12.5 1.5a.75.75 0 0 1 .75.75v2.086a.75.75 0 0 1-.22.53l-7.5 7.5a.75.75 0 0 1-.53.22H2.25a.75.75 0 0 1-.75-.75v-2.086a.75.75 0 0 1 .22-.53l7.5-7.5a.75.75 0 0 1 .53-.22h2.086zm-1.5 2.914L3.914 11.5H2.5v-1.414l7.086-7.086z"></path></svg>
                    </div>
                    <h3 class="feature-title">Automation</h3>
                    <p class="feature-description">Automate workflows, CI/CD, and deployments with powerful GitHub Actions and integrations.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon feature-icon-orange">
                        <svg width="32" height="32" fill="white" viewBox="0 0 16 16"><path d="M2.75 13.25a.75.75 0 0 1-.75-.75V3.75a.75.75 0 0 1 1.5 0v8.75a.75.75 0 0 1-.75.75zm3.5-2.5a.75.75 0 0 1-.75-.75V6.25a.75.75 0 0 1 1.5 0v3.75a.75.75 0 0 1-.75.75zm3.5 1.5a.75.75 0 0 1-.75-.75V4.25a.75.75 0 0 1 1.5 0v7.25a.75.75 0 0 1-.75.75zm3.5-4a.75.75 0 0 1-.75-.75V2.25a.75.75 0 0 1 1.5 0v4.25a.75.75 0 0 1-.75.75z"></path></svg>
                    </div>
                    <h3 class="feature-title">Insights</h3>
                    <p class="feature-description">Track activity, contributions, and project health with advanced analytics and reporting.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon feature-icon-pink">
                        <svg width="32" height="32" fill="white" viewBox="0 0 16 16"><path d="M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zm3.93 6.588-4.39 4.39a.75.75 0 0 1-1.06 0l-2.12-2.12a.75.75 0 1 1 1.06-1.06l1.59 1.59 3.86-3.86a.75.75 0 1 1 1.06 1.06z"></path></svg>
                    </div>
                    <h3 class="feature-title">Reliability</h3>
                    <p class="feature-description">Experience industry-leading uptime and performance with our global infrastructure.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon feature-icon-purple">
                        <svg width="32" height="32" fill="white" viewBox="0 0 16 16"><path d="M1.75 1A1.75 1.75 0 0 0 0 2.75v10.5C0 14.216.784 15 1.75 15h12.5A1.75 1.75 0 0 0 16 13.25v-10.5A1.75 1.75 0 0 0 14.25 1H1.75zM1.5 2.75a.25.25 0 0 1 .25-.25h12.5a.25.25 0 0 1 .25.25v10.5a.25.25 0 0 1-.25.25H1.75a.25.25 0 0 1-.25-.25V2.75z"/><path d="M8 4a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 8 4zM8 12a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"/></svg>
                    </div>
                    <h3 class="feature-title">Documentation</h3>
                    <p class="feature-description">Create beautiful documentation with our integrated wiki and documentation tools.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Repositories Section -->
    <section class="popular-repos">
        <div class="container">
            <h2 class="section-title">Popular repositories</h2>
            
            <div class="repos-grid">
                <?php if (count($popular_repos) > 0): ?>
                    <?php foreach ($popular_repos as $repo): ?>
                        <div class="repo-card">
                            <div class="repo-header">
                                <a href="repo.php?id=<?php echo $repo['id']; ?>" class="repo-name"><?php echo htmlspecialchars($repo['owner_username']); ?>/<?php echo htmlspecialchars($repo['name']); ?></a>
                                <span class="repo-visibility"><?php echo $repo['visibility']; ?></span>
                            </div>
                            <?php if (!empty($repo['description'])): ?>
                                <p class="repo-description"><?php echo htmlspecialchars($repo['description']); ?></p>
                            <?php endif; ?>
                            <div class="repo-meta">
                                <span><svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M8 .25a.75.75 0 0 1 .673.418l1.882 3.815 4.21.612a.75.75 0 0 1 .416 1.279l-3.046 2.97.719 4.192a.75.75 0 0 1-1.088.791L8 12.347l-3.766 1.98a.75.75 0 0 1-1.088-.79l.72-4.194L.818 6.374a.75.75 0 0 1 .416-1.28l4.21-.611L7.327.668A.75.75 0 0 1 8 .25zm0 2.445L6.615 5.513l-3.098.45 2.24 2.184-.528 3.072L8 9.724l2.772 1.495-.53-3.073 2.241-2.183-3.097-.451L8 2.695z"/></svg> <?php echo $repo['stars_count']; ?></span>
                                <span><svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M5 3.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0zm0 2.122a2.25 2.25 0 1 0-1.5 0v.878A2.25 2.25 0 0 0 5.75 8.5h1.5v2.128a2.251 2.251 0 1 0 1.5 0V8.5h1.5a2.25 2.25 0 0 0 2.25-2.25v-.878a2.25 2.25 0 1 0-1.5 0v.878a.75.75 0 0 1-.75.75h-4.5A.75.75 0 0 1 5 6.25v-.878zm3.75 7.378a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0zm-8.25-4.5a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5z"/></svg> <?php echo $repo['forks_count']; ?></span>
                                <span><svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M8 9.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/><path d="M8 0a8 8 0 1 1 0 16A8 8 0 0 1 8 0zM1.5 8a6.5 6.5 0 1 0 13 0 6.5 6.5 0 0 0-13 0z"/></svg> <?php echo $repo['issues_count']; ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No repositories found. Create your first repository to get started!</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Steps Section -->
    <section class="steps">
        <div class="container">
            <h2 class="section-title">Get started in 3 easy steps</h2>
            <p class="section-description">Begin your journey with CodeNest in minutes</p>
            
            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-icon">1</div>
                    <h3 class="step-title">Sign up</h3>
                    <p class="step-description">Create your free account in seconds and join millions of developers.</p>
                </div>
                
                <div class="step-card">
                    <div class="step-icon">2</div>
                    <h3 class="step-title">Create a repository</h3>
                    <p class="step-description">Start your first project and share your code with the world.</p>
                </div>
                
                <div class="step-card">
                    <div class="step-icon">3</div>
                    <h3 class="step-title">Collaborate & grow</h3>
                    <p class="step-description">Invite others, contribute to open source, and build your portfolio.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number stat-number-green" id="repo-count"><?php echo number_format($total_repos); ?></div>
                    <div class="stat-label">Repositories</div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-number stat-number-purple" id="user-count"><?php echo number_format($total_users); ?></div>
                    <div class="stat-label">Developers</div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-number stat-number-orange" id="star-count"><?php echo number_format($total_stars); ?></div>
                    <div class="stat-label">Stars</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials">
        <div class="container">
            <h2 class="section-title">What developers are saying</h2>
            <p class="section-description">Join thousands of satisfied developers who use CodeNest daily</p>
            
            <div class="testimonial-container">
                <div class="testimonial-slide">
                    <blockquote class="testimonial-quote">"This platform changed the way I collaborate and build software. The tools are world-class and the community is incredibly supportive! I've recommended it to all my colleagues."</blockquote>
                    <div class="testimonial-author">
                        <div class="author-avatar">O</div>
                        <div>
                            <div class="author-name">octocat</div>
                            <div class="author-handle">@github</div>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-slide" style="display: none;">
                    <blockquote class="testimonial-quote">"CodeNest has become an essential part of my development workflow. The version control features and collaboration tools have significantly improved our team's productivity."</blockquote>
                    <div class="testimonial-author">
                        <div class="author-avatar">A</div>
                        <div>
                            <div class="author-name">Alex Johnson</div>
                            <div class="author-handle">@alexj</div>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-slide" style="display: none;">
                    <blockquote class="testimonial-quote">"As an open source maintainer, CodeNest has helped me manage my projects more effectively. The issue tracking and pull request system is intuitive and powerful."</blockquote>
                    <div class="testimonial-author">
                        <div class="author-avatar">S</div>
                        <div>
                            <div class="author-name">Sarah Miller</div>
                            <div class="author-handle">@sarahm</div>
                        </div>
                    </div>
                </div>
                
                <button class="testimonial-nav testimonial-prev" id="testimonial-prev">&#8592;</button>
                <button class="testimonial-nav testimonial-next" id="testimonial-next">&#8594;</button>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2 class="cta-title">Ready to get started?</h2>
            <p class="cta-description">Join millions of developers who build, ship, and maintain their software with CodeNest.</p>
            <a href="auth.php" class="btn-cta">Sign up for free</a>
            <p style="margin-top: 20px; font-size: 1rem; opacity: 0.8;">No credit card required · Free forever</p>
        </div>
    </section>

    <!-- Pricing Section -->
    <section class="pricing">
        <div class="container">
            <h2 class="section-title">Simple, transparent pricing</h2>
            <p class="section-description">Start free and scale as you grow</p>
            
            <div class="pricing-grid">
                <!-- Free Plan -->
                <div class="pricing-card">
                    <h3 class="pricing-title">Free</h3>
                    <div class="pricing-price">$0</div>
                    <p class="pricing-description">Perfect for getting started</p>
                    <ul class="pricing-features">
                        <li>Unlimited public repositories</li>
                        <li>500 MB storage</li>
                        <li>Community support</li>
                        <li>Basic collaboration tools</li>
                    </ul>
                    <a href="auth.php" class="btn btn-outline">Get started</a>
                </div>

                <!-- Pro Plan -->
                <div class="pricing-card pricing-card-popular">
                    <div class="popular-badge">Most Popular</div>
                    <h3 class="pricing-title">Pro</h3>
                    <div class="pricing-price">$7<span class="pricing-period">/month</span></div>
                    <p class="pricing-description">For growing teams and projects</p>
                    <ul class="pricing-features">
                        <li>Everything in Free</li>
                        <li>Unlimited private repositories</li>
                        <li>5 GB storage per repository</li>
                        <li>Advanced collaboration tools</li>
                        <li>Priority support</li>
                        <li>Code review tools</li>
                    </ul>
                    <a href="auth.php" class="btn btn-primary">Start free trial</a>
                </div>

                <!-- Enterprise Plan -->
                <div class="pricing-card">
                    <h3 class="pricing-title">Enterprise</h3>
                    <div class="pricing-price">$21<span class="pricing-period">/month</span></div>
                    <p class="pricing-description">For large organizations</p>
                    <ul class="pricing-features">
                        <li>Everything in Pro</li>
                        <li>Unlimited storage</li>
                        <li>Advanced security features</li>
                        <li>24/7 premium support</li>
                        <li>Custom integrations</li>
                        <li>Enterprise-grade compliance</li>
                    </ul>
                    <a href="auth.php" class="btn btn-outline">Contact sales</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Signup Section -->
    <section class="newsletter">
        <div class="container">
            <div class="newsletter-content">
                <h2 class="newsletter-title">Stay updated</h2>
                <p class="newsletter-description">Get the latest news, updates, and tips delivered to your inbox</p>
                
                <form class="newsletter-form">
                    <input type="email" class="newsletter-input" placeholder="Your email address" required>
                    <button type="submit" class="newsletter-button">Subscribe</button>
                </form>
                <p class="newsletter-note">We respect your privacy. Unsubscribe at any time.</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-logo-container">
                <a href="/index.php" class="footer-logo">
                    <img class="site-logo" src="/assets/logo.svg" alt="CodeNest" width="40" height="40">
                    CodeNest
                </a>
                <p class="footer-copyright">&copy; 2025 CodeNest, Inc. All rights reserved.</p>
                <div class="social-links">
                    <a href="#" class="social-link" aria-label="Twitter">
                        <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M24 4.557a9.93 9.93 0 0 1-2.828.775 4.932 4.932 0 0 0 2.165-2.724c-.951.564-2.005.974-3.127 1.195A4.92 4.92 0 0 0 16.616 3c-2.73 0-4.942 2.21-4.942 4.936 0 .386.045.763.127 1.124C7.728 8.89 4.1 6.89 1.671 3.905c-.423.722-.666 1.561-.666 2.475 0 1.708.87 3.216 2.188 4.099a4.904 4.904 0 0 1-2.237-.616c-.054 2.281 1.581 4.415 3.949 4.89a4.936 4.936 0 0 1-2.224.084c.627 1.956 2.444 3.377 4.6 3.417A9.867 9.867 0 0 1 0 21.543a13.94 13.94 0 0 0 7.548 2.209c9.057 0 14.009-7.496 14.009-13.986 0-.213-.005-.425-.014-.636A9.936 9.936 0 0 0 24 4.557z"/></svg>
                    </a>
                    <a href="#" class="social-link" aria-label="Facebook">
                        <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M22.675 0h-21.35C.595 0 0 .592 0 1.326v21.348C0 23.408.595 24 1.326 24h11.495v-9.294H9.691v-3.622h3.13V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.797.143v3.24l-1.918.001c-1.504 0-1.797.715-1.797 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116C23.406 24 24 23.408 24 22.674V1.326C24 .592 23.406 0 22.675 0"/></svg>
                    </a>
                    <a href="#" class="social-link" aria-label="LinkedIn">
                        <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.327-.025-3.037-1.849-3.037-1.851 0-2.132 1.445-2.132 2.939v5.667H9.358V9h3.414v1.561h.049c.476-.899 1.637-1.849 3.37-1.849 3.602 0 4.267 2.368 4.267 5.455v6.285zM5.337 7.433a2.062 2.062 0 1 1 0-4.124 2.062 2.062 0 0 1 0 4.124zM7.119 20.452H3.554V9h3.565v11.452zM22.225 0H1.771C.792 0 0 .771 0 1.723v20.549C0 23.229.792 24 1.771 24h20.451C23.2 24 24 23.229 24 22.271V1.723C24 .771 23.2 0 22.225 0z"/></svg>
                    </a>
                    <a href="#" class="social-link" aria-label="GitHub">
                        <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.387.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.416-4.042-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.084-.729.084-.729 1.205.084 1.84 1.236 1.84 1.236 1.07 1.834 2.809 1.304 3.495.997.108-.775.418-1.305.762-1.605-2.665-.305-5.466-1.334-5.466-5.931 0-1.31.469-2.381 1.236-3.221-.124-.303-.535-1.523.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.553 3.297-1.23 3.297-1.23.653 1.653.242 2.873.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.803 5.624-5.475 5.921.43.371.823 1.102.823 2.222 0 1.606-.014 2.898-.014 3.293 0 .322.216.694.825.576C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>
                    </a>
                </div>
            </div>
            
            <div class="footer-links-grid">
                <div class="footer-column">
                    <h4>Product</h4>
                    <ul>
                        <li><a href="#">Features</a></li>
                        <li><a href="#">Security</a></li>
                        <li><a href="#">Enterprise</a></li>
                        <li><a href="#">Customer stories</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h4>Platform</h4>
                    <ul>
                        <li><a href="#">Developer API</a></li>
                        <li><a href="#">Partners</a></li>
                        <li><a href="#">Atom</a></li>
                        <li><a href="#">Electron</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Help</a></li>
                        <li><a href="#">Community Forum</a></li>
                        <li><a href="#">Professional Services</a></li>
                        <li><a href="#">Learning Lab</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h4>Company</h4>
                    <ul>
                        <li><a href="#">About</a></li>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Press</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating Buttons -->
    <button class="floating-btn floating-signup" onclick="window.location.href='auth.php'" title="Sign up">📝</button>
    <button class="floating-btn floating-help" onclick="alert('Help: Contact support@codnest.com')" title="Help">❓</button>

    <script>
        // Theme toggle functionality
        const themeToggle = document.getElementById('theme-toggle');
        const sunIcon = document.querySelector('.sun-icon');
        const moonIcon = document.querySelector('.moon-icon');
        
        // Check for saved theme preference or respect OS preference
        const savedTheme = localStorage.getItem('theme');
        const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');
        
        if (savedTheme === 'dark' || (!savedTheme && prefersDarkScheme.matches)) {
            document.body.classList.add('dark-theme');
            moonIcon.style.display = 'block';
            sunIcon.style.display = 'none';
        }
        
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-theme');
            
            if (document.body.classList.contains('dark-theme')) {
                localStorage.setItem('theme', 'dark');
                moonIcon.style.display = 'block';
                sunIcon.style.display = 'none';
            } else {
                localStorage.setItem('theme', 'light');
                moonIcon.style.display = 'none';
                sunIcon.style.display = 'block';
            }
        });
        
        // Animated statistics
        function animateStats() {
            document.querySelectorAll('.stat-number').forEach(function(el) {
                const target = +el.textContent.replace(/,/g, '');
                let count = 0;
                const increment = Math.max(1, Math.floor(target / 100));
                function update() {
                    count += increment;
                    if (count > target) count = target;
                    el.textContent = count.toLocaleString();
                    if (count < target) requestAnimationFrame(update);
                }
                update();
            });
        }
        
        window.addEventListener('DOMContentLoaded', animateStats);
        
        // Testimonials carousel
        const slides = document.querySelectorAll('.testimonial-slide');
        let currentSlide = 0;
        
        function showSlide(idx) {
            slides.forEach((slide,i)=>{
                slide.style.display = i===idx?'block':'none';
            });
        }
        
        document.getElementById('testimonial-prev').onclick = function() {
            currentSlide = (currentSlide-1+slides.length)%slides.length;
            showSlide(currentSlide);
        };
        
        document.getElementById('testimonial-next').onclick = function() {
            currentSlide = (currentSlide+1)%slides.length;
            showSlide(currentSlide);
        };
        
        showSlide(currentSlide);
        
        // Auto-advance testimonials
        setInterval(function() {
            currentSlide = (currentSlide+1)%slides.length;
            showSlide(currentSlide);
        }, 5000);
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    window.scrollTo({
                        top: target.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>