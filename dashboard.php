<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require 'config.php';
if (!isset($_SESSION['user_id'])) {
     header('Location: /auth.php');
     exit;
}
$user_id = $_SESSION['user_id'];

// Star/unstar actions are handled centrally by star.php (AJAX endpoint)

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user repositories
$stmt = $pdo->prepare("SELECT * FROM repositories WHERE owner_id = ? ORDER BY updated_at DESC");
$stmt->execute([$user_id]);
$repositories = $stmt->fetchAll();

// Initialize optional arrays used later so templates won't raise undefined variable notices
$notifications = [];
$pending_prs = [];
$top_contributors = [];
$recent_views = [];

// Get starred repositories (work with either repo_id or repository_id in stars table)
$starsCol = get_stars_repo_column();
$stmt = $pdo->prepare("SELECT r.*, u.username as owner_username FROM repositories r JOIN stars s ON r.id = s." . $starsCol . " JOIN users u ON r.owner_id = u.id WHERE s.user_id = ? ORDER BY s.created_at DESC");
$stmt->execute([$user_id]);
$starred_repos = $stmt->fetchAll();

// Get activity (recent commits, issues, etc.)
$stmt = $pdo->prepare("(SELECT 'commit' as type, c.message, c.created_at, r.name as repo_name, r.id as repo_id FROM commits c JOIN branches b ON c.branch_id = b.id JOIN repositories r ON b.repo_id = r.id WHERE c.author_id = ? ORDER BY c.created_at DESC LIMIT 10) UNION (SELECT 'issue' as type, i.title as message, i.created_at, r.name as repo_name, r.id as repo_id FROM issues i JOIN repositories r ON i.repo_id = r.id WHERE i.author_id = ? ORDER BY i.created_at DESC LIMIT 10) ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$user_id, $user_id]);
$activities = $stmt->fetchAll();

// Get repository languages statistics
$language_stats = [];
if (count($repositories) > 0) {
    // Simulate language statistics based on repositories
    $language_stats = [
        'PHP' => 45,
        'JavaScript' => 30,
        'CSS' => 15,
        'HTML' => 10
    ];
}

// Get contribution data for the last 30 days
$contributions = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $contributions[$date] = rand(0, 3);
}

// Get user's followers and following counts
$followers_count = 0;
$following_count = 0;

// Check if followers table exists
$tableExists = false;
try {
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'followers'");
    $stmt->execute();
    $tableExists = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    $tableExists = false;
}

// Notifications (if table exists)
$notifications = [];
$notifications_table = false;
try {
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'notifications'");
    $stmt->execute();
    $notifications_table = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    $notifications_table = false;
}
if ($notifications_table) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 6");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll();
    } catch (PDOException $e) {
        $notifications = [];
    }
}

// Pending pull requests assigned to or authored by user (if table exists)
$pending_prs = [];
$prs_table = false;
try {
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'pull_requests'");
    $stmt->execute();
    $prs_table = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    $prs_table = false;
}
if ($prs_table) {
    try {
        $stmt = $pdo->prepare("SELECT pr.*, r.name as repo_name FROM pull_requests pr JOIN repositories r ON pr.repo_id = r.id WHERE (pr.author_id = ? OR pr.assignee_id = ?) AND pr.status = 'open' ORDER BY pr.created_at DESC LIMIT 6");
        $stmt->execute([$user_id, $user_id]);
        $pending_prs = $stmt->fetchAll();
    } catch (PDOException $e) {
        $pending_prs = [];
    }
}

// Top contributors across your repositories (best-effort)
$top_contributors = [];
try {
    $stmt = $pdo->prepare("SELECT u.username, COUNT(*) as commits FROM commits c JOIN branches b ON c.branch_id = b.id JOIN repositories r ON b.repo_id = r.id JOIN users u ON c.author_id = u.id WHERE r.owner_id = ? GROUP BY u.id ORDER BY commits DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $top_contributors = $stmt->fetchAll();
} catch (PDOException $e) {
    $top_contributors = [];
}

// Recently viewed repositories stored in session (best-effort UX)
$recent_views = $_SESSION['recent_views'] ?? [];

if ($tableExists) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as followers FROM followers WHERE following_id = ?");
        $stmt->execute([$user_id]);
        $followers_count = $stmt->fetch()['followers'];

        $stmt = $pdo->prepare("SELECT COUNT(*) as following FROM followers WHERE follower_id = ?");
        $stmt->execute([$user_id]);
        $following_count = $stmt->fetch()['following'];
    } catch (PDOException $e) {
        // If there's an error, set counts to 0
        $followers_count = 0;
        $following_count = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CodeNest</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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
            --text-heading: #1f2328;
            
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
            --gray: #eaeef2;
            --gray-dark: #8c959f;
            
            /* Shadows */
            --box-shadow: 0 1px 2px rgba(0,0,0,0.05), 0 1px 4px rgba(0,0,0,0.05);
            --box-shadow-hover: 0 1px 2px rgba(0,0,0,0.1), 0 2px 8px rgba(0,0,0,0.1);
            
            /* Contribution Graph Colors */
            --contribution-level-0: #ebedf0;
            --contribution-level-1: #9be9a8;
            --contribution-level-2: #40c463;
            --contribution-level-3: #30a14e;
            --contribution-level-4: #216e39;
            
            /* Transitions */
            --transition: all 0.2s ease-in-out;
            --transition-fast: all 0.1s ease-in-out;
        }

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
            --text-heading: #f0f6fc;
            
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
            --gray: #21262d;
            --gray-dark: #6e7681;
            
            /* Shadows */
            --box-shadow: 0 1px 2px rgba(0,0,0,0.3), 0 1px 4px rgba(0,0,0,0.3);
            --box-shadow-hover: 0 1px 2px rgba(0,0,0,0.4), 0 2px 8px rgba(0,0,0,0.4);
            
            /* Contribution Graph Colors */
            --contribution-level-0: #161b22;
            --contribution-level-1: #0e4429;
            --contribution-level-2: #006d32;
            --contribution-level-3: #26a641;
            --contribution-level-4: #39d353;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-primary);
            line-height: 1.5;
            font-size: 14px;
            transition: var(--transition);
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 16px;
        }

        a {
            text-decoration: none;
            color: var(--primary-blue);
            transition: var(--transition);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            border: 1px solid transparent;
            transition: var(--transition);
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
            background-color: var(--success-green-dark);
            text-decoration: none;
            transform: translateY(-2px);
            box-shadow: var(--box-shadow-hover);
        }

        .dark-theme .btn-primary:hover {
            background-color: #2ea44f;
        }

        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 0;
            left: -260px;
            width: 260px;
            height: 100vh;
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            box-shadow: var(--box-shadow);
            padding: 24px 0;
            z-index: 1000;
            transition: left 0.3s ease;
        }

        .sidebar.active {
            left: 0;
        }

        .sidebar-header {
            padding: 0 24px 24px;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 16px;
        }

        .sidebar-header h2 {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 24px;
            color: var(--text-primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: var(--transition);
        }

        .sidebar-link:hover {
            background: var(--gray-light);
        }

        .dark-theme .sidebar-link:hover {
            background: #21262d;
        }

        .sidebar-link.active {
            background: #ddf4ff;
            color: var(--primary-blue);
        }

        .dark-theme .sidebar-link.active {
            background: rgba(56, 139, 253, 0.15);
            color: #58a6ff;
        }

        .sidebar-link i {
            width: 20px;
            text-align: center;
        }

        .sidebar-divider {
            height: 1px;
            background: var(--border-color);
            margin: 8px 0;
        }

        /* Overlay for sidebar */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            display: none;
        }

        .sidebar-overlay.active {
            display: block;
        }

        /* Header Styles (use site-wide variables) */
        .header {
            background: var(--header-bg);
            color: var(--text-inverse);
            border-bottom: 1px solid rgba(255,255,255,0.03);
            padding: 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: var(--transition);
        }

        .header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 16px;
            min-height: 60px;
        }

        .logo {
            display: flex;
            align-items: center;
            font-size: 20px;
            font-weight: 600;
            color: var(--primary-blue);
            text-decoration: none;
            gap: 8px;
        }

        .logo:hover {
            text-decoration: none;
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
            padding: 8px 0;
            transition: var(--transition);
        }

        .dark-theme .nav-links a {
            color: #8b949e;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: var(--text-heading);
        }

        .dark-theme .nav-links a:hover,
        .dark-theme .nav-links a.active {
            color: var(--text-primary);
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: var(--gray-light);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 6px 12px;
            width: 300px;
            transition: var(--transition);
        }

        .dark-theme .search-box {
            background-color: #0d1117;
            border: 1px solid #30363d;
        }

        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            color: var(--text-primary);
            width: 100%;
            font-size: 14px;
        }

        .user-menu {
            position: relative;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: var(--gray-light);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .dark-theme .user-avatar {
            background-color: #21262d;
            border: 1px solid #30363d;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-avatar:hover {
            border-color: var(--primary-blue);
        }

        .dropdown {
            position: relative;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            box-shadow: var(--box-shadow-hover);
            min-width: 200px;
            z-index: 1000;
            margin-top: 8px;
        }

        .dropdown-content a {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-primary);
            text-decoration: none;
            font-size: 14px;
            transition: var(--transition);
        }

        .dropdown-content a:hover {
            background-color: var(--gray-light);
        }

        .dark-theme .dropdown-content a:hover {
            background-color: #21262d;
        }

        .divider {
            height: 1px;
            background-color: var(--border-color);
            margin: 4px 0;
        }

        .sign-out {
            color: #cf222e !important;
        }

        .dark-theme .sign-out {
            color: #ff7b72 !important;
        }

        /* Dashboard Container */
        .dashboard-container {
            margin-left: 0;
            padding: 24px;
            max-width: 1280px;
            margin: 0 auto;
            transition: var(--transition);
        }

        .dashboard-header {
            margin-bottom: 24px;
            padding: 24px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: var(--gray-light);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .dark-theme .profile-avatar {
            background-color: #21262d;
            border: 1px solid #30363d;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .profile-info h1 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--text-heading);
        }

        .dark-theme .profile-info h1 {
            color: var(--text-primary);
        }

        .profile-info p {
            color: var(--text-secondary);
            margin-bottom: 16px;
        }

        .user-stats {
            display: flex;
            gap: 32px;
        }

        .user-stat {
            text-align: center;
        }

        .user-stat-value {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-heading);
        }

        .dark-theme .user-stat-value {
            color: var(--text-primary);
        }

        .user-stat-label {
            font-size: 14px;
            color: var(--text-secondary);
        }

        /* Dashboard Tabs */
        .dashboard-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 8px;
        }

        .tab {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            color: var(--text-secondary);
            transition: var(--transition);
        }

        .tab:hover {
            color: var(--text-primary);
        }

        .tab.active {
            background-color: var(--gray-light);
            color: var(--text-heading);
        }

        .dark-theme .tab.active {
            background-color: #21262d;
            color: var(--text-primary);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Cards */
        .card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            margin-bottom: 24px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: var(--box-shadow-hover);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            border-bottom: 1px solid var(--border-color);
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
            font-weight: 600;
            color: var(--text-heading);
        }

        .dark-theme .card-title {
            color: var(--text-primary);
        }

        .card-body {
            padding: 16px;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .action-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 24px 16px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--box-shadow);
        }

        .action-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--box-shadow-hover);
            border-color: var(--primary-blue);
        }

        .action-icon {
            font-size: 24px;
            margin-bottom: 12px;
        }

        .action-title {
            font-weight: 500;
            color: var(--text-primary);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            border-radius: 6px;
            background-color: var(--gray-light);
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .dark-theme .stat-card {
            background-color: #21262d;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--box-shadow);
        }

        .stat-icon {
            font-size: 24px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--text-heading);
        }

        .dark-theme .stat-value {
            color: var(--text-primary);
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-secondary);
        }

        /* Achievements */
        .achievements-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .achievement-item {
            display: flex;
            gap: 12px;
            padding: 12px;
            border-radius: 6px;
            background-color: var(--gray-light);
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .dark-theme .achievement-item {
            background-color: #21262d;
        }

        .achievement-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--box-shadow);
        }

        .achievement-icon {
            font-size: 20px;
            align-self: flex-start;
        }

        .achievement-content {
            flex: 1;
        }

        .achievement-title {
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--text-heading);
        }

        .dark-theme .achievement-title {
            color: var(--text-primary);
        }

        .achievement-desc {
            font-size: 13px;
            color: var(--text-secondary);
        }

        /* Progress */
        .progress-container {
            margin-bottom: 16px;
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .progress-bar {
            height: 8px;
            background-color: var(--gray);
            border-radius: 4px;
            overflow: hidden;
        }

        .dark-theme .progress-bar {
            background-color: #30363d;
        }

        .progress-fill {
            height: 100%;
            background-color: var(--success-green);
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        .dark-theme .progress-fill {
            background-color: #238636;
        }

        /* Contribution Graph */
        .contribution-graph {
            padding: 16px 0;
        }

        .graph-header {
            margin-bottom: 12px;
        }

        .graph-weeks {
            display: flex;
            gap: 2px;
            margin-bottom: 8px;
        }

        .graph-week {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .graph-day {
            width: 12px;
            height: 12px;
            border-radius: 2px;
            background-color: var(--contribution-level-0);
        }

        .graph-day.level-1 {
            background-color: var(--contribution-level-1);
        }

        .graph-day.level-2 {
            background-color: var(--contribution-level-2);
        }

        .graph-day.level-3 {
            background-color: var(--contribution-level-3);
        }

        .graph-day.level-4 {
            background-color: var(--contribution-level-4);
        }

        .graph-legend {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .legend-item {
            width: 12px;
            height: 12px;
            border-radius: 2px;
        }

        /* Language Stats */
        .language-stats {
            display: flex;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 16px;
            background-color: var(--gray);
        }

        .dark-theme .language-stats {
            background-color: #30363d;
        }

        .language-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .language-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .language-color {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        /* Activity */
        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .activity-item {
            padding: 12px;
            border-radius: 6px;
            background-color: var(--gray-light);
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .dark-theme .activity-item {
            background-color: #21262d;
        }

        .activity-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--box-shadow);
        }

        .activity-type {
            font-weight: 600;
            color: var(--text-heading);
            margin-bottom: 4px;
        }

        .dark-theme .activity-type {
            color: var(--text-primary);
        }

        .activity-message {
            font-size: 14px;
            margin-bottom: 4px;
        }

        .activity-repo {
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: 4px;
        }

        .activity-time {
            font-size: 12px;
            color: var(--text-secondary);
        }

        /* Repositories */
        .repo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px;
        }

        .repo-card {
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 16px;
            background-color: var(--card-bg);
            transition: var(--transition);
        }

        .repo-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--box-shadow-hover);
            border-color: var(--primary-blue);
        }

        .repo-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .repo-name {
            font-weight: 600;
            color: var(--primary-blue);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .repo-name:hover {
            text-decoration: underline;
        }

        .repo-visibility {
            font-size: 12px;
            padding: 2px 6px;
            border-radius: 12px;
            background-color: var(--gray);
            color: var(--text-secondary);
        }

        .dark-theme .repo-visibility {
            background-color: #30363d;
        }

        .repo-description {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .repo-meta {
            display: flex;
            gap: 16px;
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: 12px;
        }

        .repo-actions {
            display: flex;
            justify-content: flex-end;
        }

        .star-button {
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            background: transparent;
            color: var(--text-primary);
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition);
        }

        .dark-theme .star-button {
            border-color: #30363d;
            color: #c9d1d9;
        }

        .star-button:hover {
            background-color: var(--gray-light);
        }

        .dark-theme .star-button:hover {
            background-color: #30363d;
        }

        .star-button.starred {
            background-color: var(--highlight-purple);
            color: white;
            border-color: var(--highlight-purple);
        }

        .dark-theme .star-button.starred {
            background-color: #8250df;
            border-color: #8250df;
        }

        .star-button.starred:hover {
            background-color: #7043c5;
            border-color: #7043c5;
        }

        .dark-theme .star-button.starred:hover {
            background-color: #7043c5;
            border-color: #7043c5;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 48px 0;
        }

        .empty-state h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-heading);
        }

        .dark-theme .empty-state h3 {
            color: var(--text-primary);
        }

        .empty-state p {
            color: var(--text-secondary);
            margin-bottom: 16px;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-heading);
        }

        .dark-theme .form-label {
            color: var(--text-primary);
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            background-color: var(--card-bg);
            color: var(--text-primary);
            font-size: 14px;
            transition: var(--transition);
        }

        .dark-theme .form-control {
            background-color: #0d1117;
            border: 1px solid #30363d;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(9, 105, 218, 0.15);
        }

        .dark-theme .form-control:focus {
            border-color: #58a6ff;
            box-shadow: 0 0 0 3px rgba(88, 166, 255, 0.3);
        }

        .form-check {
            display: flex;
            align-items: center;
        }

        .form-check-input {
            margin-right: 8px;
        }

        .modal-footer {
            padding: 16px;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1001;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--card-bg);
            border-radius: 6px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            border: 1px solid var(--border-color);
        }

        .modal-header {
            padding: 16px;
            border-bottom: 1px solid var(--border-color);
        }

        .modal-title {
            margin: 0;
            font-size: 20px;
            color: var(--text-heading);
        }

        .dark-theme .modal-title {
            color: var(--text-primary);
        }

        .close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--text-secondary);
        }

        .modal-body {
            padding: 16px;
        }

        /* Responsive */
        @media (min-width: 992px) {
            .sidebar {
                left: -260px;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .dashboard-container {
                margin-left: 0;
            }
        }

        @media (min-width: 992px) and (min-width: 992px) {
            .dashboard-container.expanded {
                margin-left: 260px;
            }
        }

        @media (max-width: 991px) {
            .sidebar {
                left: -260px;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .dashboard-container {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-wrap: wrap;
                padding: 12px;
            }
            
            .nav-links {
                order: 3;
                width: 100%;
                padding-top: 12px;
                gap: 16px;
            }
            
            .search-box {
                width: 180px;
            }
            
            .repo-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .user-stats {
                gap: 16px;
            }
            
            .user-profile {
                flex-direction: column;
                text-align: center;
            }
            
            .user-stats {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>
                <i class="fas fa-code-branch"></i>
                CodeNest
            </h2>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-link active">
                <i class="fas fa-home"></i>
                Dashboard
            </a>
            <a href="explore.php" class="sidebar-link">
                <i class="fas fa-compass"></i>
                Explore
            </a>
            <a href="marketplace.php" class="sidebar-link">
                <i class="fas fa-store"></i>
                Marketplace
            </a>
            <a href="issues.php" class="sidebar-link">
                <i class="fas fa-exclamation-circle"></i>
                Issues
            </a>
            <div class="sidebar-divider"></div>
            <a href="profile.php" class="sidebar-link">
                <i class="fas fa-user"></i>
                Your profile
            </a>
            <a href="#" class="sidebar-link">
                <i class="fas fa-book"></i>
                Your repositories
            </a>
            <a href="#" class="sidebar-link">
                <i class="fas fa-star"></i>
                Starred repos
            </a>
            <div class="sidebar-divider"></div>
            <a href="settings.php" class="sidebar-link">
                <i class="fas fa-cog"></i>
                Settings
            </a>
            <a href="logout.php" class="sidebar-link">
                <i class="fas fa-sign-out-alt"></i>
                Sign out
            </a>
        </nav>
    </div>
    
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <header class="header">
        <div class="header-container">
            <a class="logo" id="logoToggle" href="/index.php">
                <img class="site-logo" src="/assets/logo.svg" alt="CodeNest logo" width="32" height="32" style="margin-right:8px;">
                CodeNest
            </a>
            <nav class="nav-links">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="explore.php">Explore</a>
                <a href="marketplace.php">Marketplace</a>
                <a href="issues.php">Issues</a>
            </nav>
            <div class="search-box">
                <i class="fas fa-search" style="color: var(--text-secondary);"></i>
                <input type="text" placeholder="Search CodeNest">
            </div>
            <div class="user-menu">
                <div class="dropdown">
                    <div class="user-avatar" id="userDropdownBtn">
                        <?php if (!empty($user['avatar']) && file_exists($user['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar">
                        <?php else: ?>
                            <i class="fas fa-user" style="color: var(--text-secondary);"></i>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-content" id="userDropdown">
                        <a href="profile.php" data-action="open-profile"><i class="fas fa-user-circle" style="margin-right: 8px;"></i>Your profile</a>
                        <a href="#" data-action="open-repos"><i class="fas fa-book" style="margin-right: 8px;"></i>Your repositories</a>
                        <a href="#" data-action="open-stars"><i class="fas fa-star" style="margin-right: 8px;"></i>Your stars</a>
                        <div class="divider"></div>
                        <a href="settings.php" data-action="open-settings"><i class="fas fa-cog" style="margin-right: 8px;"></i>Settings</a>
                        <a href="/logout.php" class="sign-out" data-action="sign-out"><i class="fas fa-sign-out-alt" style="margin-right: 8px;"></i>Sign out</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-container">
        <div class="dashboard-header">
            <div class="user-profile">
                <div class="profile-avatar">
                    <?php if (!empty($user['avatar']) && file_exists($user['avatar'])): ?>
                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar">
                    <?php else: ?>
                        <i class="fas fa-user" style="color: var(--text-secondary); font-size: 24px;"></i>
                    <?php endif; ?>
                </div>
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($user['name'] ?: $user['username']); ?></h1>
                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                    <div class="user-stats">
                        <div class="user-stat">
                            <div class="user-stat-value"><?php echo count($repositories); ?></div>
                            <div class="user-stat-label">Repositories</div>
                        </div>
                        <div class="user-stat">
                            <div class="user-stat-value"><?php echo $followers_count; ?></div>
                            <div class="user-stat-label">Followers</div>
                        </div>
                        <div class="user-stat">
                            <div class="user-stat-value"><?php echo $following_count; ?></div>
                            <div class="user-stat-label">Following</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-tabs">
            <div class="tab active" data-tab="home">
                <i class="fas fa-home"></i>
                Home
            </div>
            <div class="tab" data-tab="repositories">
                <i class="fas fa-book"></i>
                Repositories
            </div>
            <div class="tab" data-tab="starred">
                <i class="fas fa-star"></i>
                Starred
            </div>
            <div class="tab" data-tab="activity">
                <i class="fas fa-history"></i>
                Activity
            </div>
        </div>

                <!-- Home Tab -->
                <div id="home-tab" class="tab-content active">
                        <!-- Hero Section with Rotating Quotes -->
                        <section class="dashboard-hero" style="background:linear-gradient(90deg,#f6f8fa 60%,#eaeef2 100%);border-radius:18px;padding:36px 32px 32px 32px;box-shadow:0 2px 16px rgba(9,105,218,0.06);margin-bottom:32px;display:flex;flex-wrap:wrap;align-items:center;gap:32px;">
                            <div style="flex:2;min-width:260px;">
                                <h1 style="font-size:2.2rem;font-weight:800;color:#0969da;margin-bottom:10px;letter-spacing:-1px;">Welcome to CodeNest</h1>
                                <div id="rotating-quote" style="font-size:1.18rem;color:#24292f;font-weight:500;min-height:48px;transition:opacity 0.4s;">
                                    "Collaboration is the key to innovation."
                                </div>
                                <div style="margin-top:18px;display:flex;gap:18px;flex-wrap:wrap;">
                                    <span style="background:#eaeef2;color:#0969da;padding:7px 18px;border-radius:18px;font-weight:600;font-size:1rem;box-shadow:0 1px 4px rgba(9,105,218,0.04);">Open Source</span>
                                    <span style="background:#fbefff;color:#8250df;padding:7px 18px;border-radius:18px;font-weight:600;font-size:1rem;box-shadow:0 1px 4px rgba(130,80,223,0.04);">Team Collaboration</span>
                                    <span style="background:#dafbe1;color:#2da44e;padding:7px 18px;border-radius:18px;font-weight:600;font-size:1rem;box-shadow:0 1px 4px rgba(46,164,79,0.04);">Secure & Reliable</span>
                                    <span style="background:#fff1e5;color:#bd561d;padding:7px 18px;border-radius:18px;font-weight:600;font-size:1rem;box-shadow:0 1px 4px rgba(189,86,29,0.04);">Modern UI</span>
                                </div>
                            </div>
                            <div style="flex:1;min-width:220px;text-align:center;">
                                <img src="/assets/logo.svg" alt="CodeNest" width="110" height="110" class="site-logo" style="box-shadow:0 4px 24px rgba(9,105,218,0.10);background:#fff;border-radius:18px;">
                                <div style="font-size:1.05rem;color:#636c76;margin-top:12px;">"Where the world builds software together."</div>
                            </div>
                        </section>
                        <script>
                        // Rotating quotes for hero section
                        const quotes = [
                            '"Collaboration is the key to innovation."',
                            '"Great things in business are never done by one person." – Steve Jobs',
                            '"CodeNest empowers teams to build, share, and grow together."',
                            '"Your code, your community, your future."',
                            '"Open source is changing the world—one pull request at a time."',
                            '"Security, speed, and simplicity—all in one place."',
                            '"Build. Collaborate. Succeed."',
                            '"The best way to predict the future is to invent it." – Alan Kay'
                        ];
                        let quoteIdx = 0;
                        setInterval(() => {
                            const el = document.getElementById('rotating-quote');
                            if (!el) return;
                            el.style.opacity = 0;
                            setTimeout(() => {
                                quoteIdx = (quoteIdx + 1) % quotes.length;
                                el.textContent = quotes[quoteIdx];
                                el.style.opacity = 1;
                            }, 400);
                        }, 4200);
                        </script>
                        <!-- End Hero Section -->
                        <h2 style="font-size: 24px; font-weight: 600; margin-bottom: 24px; color: var(--text-heading);">
                                Welcome back, <?php echo htmlspecialchars($user['name'] ?: $user['username']); ?>! 👋
                        </h2>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <div class="action-card" onclick="document.querySelector('.tab[data-tab=repositories]').click()">
                    <div class="action-icon" style="color: var(--primary-blue);">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="action-title">New Repository</div>
                </div>
                <div class="action-card" onclick="document.querySelector('.tab[data-tab=starred]').click()">
                    <div class="action-icon" style="color: var(--highlight-purple);">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="action-title">Starred Repos</div>
                </div>
                <div class="action-card" onclick="window.location.href='explore.php'">
                    <div class="action-icon" style="color: var(--success-green);">
                        <i class="fas fa-compass"></i>
                    </div>
                    <div class="action-title">Explore</div>
                </div>
                <div class="action-card" onclick="window.location.href='settings.php'">
                    <div class="action-icon" style="color: var(--accent-orange);">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div class="action-title">Settings</div>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-bottom: 24px;">
                <!-- Progress -->
                <?php
                $fields = [
                    !empty($user['name']),
                    !empty($user['bio']),
                    !empty($user['location']),
                    !empty($user['website']),
                    !empty($user['twitter']),
                    (!empty($user['avatar']) && file_exists($user['avatar']))
                ];
                $filled = array_sum($fields);
                $total = count($fields);
                $percent = $total > 0 ? round(($filled / $total) * 100) : 0;
                ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-circle"></i>
                            Profile Completion
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="progress-container">
                            <div class="progress-header">
                                <span>Complete your profile</span>
                                <span><?php echo $percent; ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percent; ?>%"></div>
                            </div>
                        </div>
                        <p style="margin-top: 12px; font-size: 13px; color: var(--text-secondary);">
                            <?php if ($percent < 100): ?>
                                Add more information to your profile to help others discover and connect with you.
                            <?php else: ?>
                                Your profile is complete! Great job!
                            <?php endif; ?>
                        </p>
                        <a href="settings.php" class="btn btn-outline" style="margin-top: 12px;">
                            <i class="fas fa-edit"></i> Edit Profile
                        </a>
                    </div>
                </div>
                
                <!-- Contribution Graph -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-bar"></i>
                            Contributions
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="contribution-graph">
                            <div class="graph-header">
                                <span style="font-size: 12px; color: var(--text-secondary);">Last 30 days</span>
                            </div>
                            <div class="graph-weeks">
                                <?php 
                                $dates = array_keys($contributions);
                                foreach (array_chunk($dates, 7, true) as $week): ?>
                                    <div class="graph-week">
                                        <?php foreach ($week as $date): 
                                            $count = $contributions[$date];
                                        ?>
                                            <div class="graph-day <?php 
                                                if ($count == 0) echo '';
                                                else if ($count <= 1) echo 'level-1';
                                                else if ($count <= 2) echo 'level-2';
                                                else if ($count <= 3) echo 'level-3';
                                                else echo 'level-4';
                                            ?>" title="<?php echo $count; ?> contributions on <?php echo date('M j, Y', strtotime($date)); ?>"></div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="graph-legend">
                                <span style="color: var(--text-secondary);">Less</span>
                                <div class="legend-item" style="background-color: var(--contribution-level-0);"></div>
                                <div class="legend-item" style="background-color: var(--contribution-level-1);"></div>
                                <div class="legend-item" style="background-color: var(--contribution-level-2);"></div>
                                <div class="legend-item" style="background-color: var(--contribution-level-3);"></div>
                                <div class="legend-item" style="background-color: var(--contribution-level-4);"></div>
                                <span style="color: var(--text-secondary);">More</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-tachometer-alt"></i>
                            Quick Stats
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon" style="color: var(--primary-blue);">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div>
                                    <div class="stat-value"><?php echo count($repositories); ?></div>
                                    <div class="stat-label">Repositories</div>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon" style="color: var(--highlight-purple);">
                                    <i class="fas fa-star"></i>
                                </div>
                                <div>
                                    <div class="stat-value"><?php echo count($starred_repos); ?></div>
                                    <div class="stat-label">Starred</div>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon" style="color: var(--success-green);">
                                    <i class="fas fa-code-branch"></i>
                                </div>
                                <div>
                                    <div class="stat-value">
                                        <?php 
                                        $total_forks = 0;
                                        foreach ($repositories as $repo) {
                                            $total_forks += $repo['forks_count'] ?? 0;
                                        }
                                        echo $total_forks;
                                        ?>
                                    </div>
                                    <div class="stat-label">Forks</div>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon" style="color: var(--accent-orange);">
                                    <i class="fas fa-exclamation-circle"></i>
                                </div>
                                <div>
                                    <div class="stat-value">
                                        <?php 
                                        $total_issues = 0;
                                        foreach ($repositories as $repo) {
                                            $total_issues += $repo['issues_count'] ?? 0;
                                        }
                                        echo $total_issues;
                                        ?>
                                    </div>
                                    <div class="stat-label">Issues</div>
                                </div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border-color);">
                            <h4 style="margin-bottom: 12px; font-size: 14px; font-weight: 600; color: var(--text-heading);">Recent Achievements</h4>
                            <div class="achievements-list">
                                <?php if (count($repositories) > 0): ?>
                                    <div class="achievement-item">
                                        <div class="achievement-icon" style="color: var(--success-green);">
                                            <i class="fas fa-check-circle"></i>
                                        </div>
                                        <div class="achievement-content">
                                            <div class="achievement-title">First Repository</div>
                                            <div class="achievement-desc">Created your first repository</div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (count($starred_repos) > 0): ?>
                                    <div class="achievement-item">
                                        <div class="achievement-icon" style="color: var(--highlight-purple);">
                                            <i class="fas fa-star"></i>
                                        </div>
                                        <div class="achievement-content">
                                            <div class="achievement-title">Stargazer</div>
                                            <div class="achievement-desc">Starred your first repository</div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($total_forks > 0): ?>
                                    <div class="achievement-item">
                                        <div class="achievement-icon" style="color: var(--primary-blue);">
                                            <i class="fas fa-code-branch"></i>
                                        </div>
                                        <div class="achievement-content">
                                            <div class="achievement-title">Fork Master</div>
                                            <div class="achievement-desc">Contributed to other projects</div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- New: Notifications, Pending PRs and Top Contributors -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; margin-top: 8px; margin-bottom: 24px;">
                <!-- Notifications -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-bell"></i> Notifications</h3>
                        <a href="notifications.php" class="btn btn-outline">View all</a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($notifications)): ?>
                            <div class="activity-list">
                                <?php foreach ($notifications as $note): ?>
                                    <div class="activity-item">
                                        <div class="activity-message"><?php echo htmlspecialchars($note['message']); ?></div>
                                        <div class="activity-time"><?php echo date('M j, Y', strtotime($note['created_at'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <h3>No notifications</h3>
                                <p>We'll show important updates here.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Pending PRs -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-code-branch"></i> Pending Pull Requests</h3>
                        <a href="pull_requests.php" class="btn btn-outline">Manage</a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($pending_prs)): ?>
                            <div class="activity-list">
                                <?php foreach ($pending_prs as $pr): ?>
                                    <div class="activity-item">
                                        <div class="activity-message"><?php echo htmlspecialchars($pr['title'] ?? 'Pull request'); ?></div>
                                        <div class="activity-repo"><?php echo htmlspecialchars($pr['repo_name']); ?></div>
                                        <div class="activity-time"><?php echo date('M j, Y', strtotime($pr['created_at'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <h3>No pending pull requests</h3>
                                <p>Pull requests assigned to you will appear here.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Top Contributors -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-users"></i> Top Contributors</h3>
                        <button class="btn btn-outline" id="invite-collab-btn">Invite</button>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($top_contributors)): ?>
                            <div class="language-list">
                                <?php foreach ($top_contributors as $c): ?>
                                    <div class="language-item">
                                        <div style="flex:1;"><strong><?php echo htmlspecialchars($c['username']); ?></strong> — <?php echo intval($c['commits']); ?> commits</div>
                                        <div><a href="/profile.php?user=<?php echo urlencode($c['username']); ?>">View</a></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <h3>No contributors yet</h3>
                                <p>Contributors to your repositories will be shown here.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Views -->
            <div class="card" style="margin-bottom:24px;">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-eye"></i> Recently Viewed</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_views)): ?>
                        <div class="repo-grid">
                            <?php foreach ($recent_views as $rv): ?>
                                <div class="repo-card">
                                    <div class="repo-header">
                                        <a href="repo.php?id=<?php echo intval($rv['repo_id']); ?>" class="repo-name"><?php echo htmlspecialchars($rv['repo_name']); ?></a>
                                    </div>
                                    <div class="repo-meta"><span><?php echo htmlspecialchars($rv['when']); ?></span></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>No recently viewed repos</h3>
                            <p>Your recently viewed repositories will appear here for quick access.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-bottom: 24px;">
                <!-- Language Stats -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-code"></i>
                            Top Languages
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($language_stats)): ?>
                            <div class="language-stats">
                                <?php 
                                $total = array_sum($language_stats);
                                foreach ($language_stats as $lang => $percent): 
                                    $width = ($percent / $total) * 100;
                                ?>
                                    <div class="language-bar" style="width: <?php echo $width; ?>%; background-color: 
                                        <?php 
                                        switch($lang) {
                                            case 'JavaScript': echo '#f1e05a'; break;
                                            case 'PHP': echo '#4F5D95'; break;
                                            case 'CSS': echo '#563d7c'; break;
                                            case 'HTML': echo '#e34c26'; break;
                                            default: echo '#ccc';
                                        }
                                        ?>;" title="<?php echo $lang; ?>: <?php echo $percent; ?>%"></div>
                                <?php endforeach; ?>
                            </div>
                            <div class="language-list">
                                <?php foreach ($language_stats as $lang => $percent): ?>
                                    <div class="language-item">
                                        <div class="language-color" style="background-color: 
                                            <?php 
                                            switch($lang) {
                                                case 'JavaScript': echo '#f1e05a'; break;
                                                case 'PHP': echo '#4F5D95'; break;
                                                case 'CSS': echo '#563d7c'; break;
                                                case 'HTML': echo '#e34c26'; break;
                                                default: echo '#ccc';
                                            }
                                            ?>;"></div>
                                        <span><?php echo $lang; ?> <?php echo $percent; ?>%</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: var(--text-secondary);">No language data available.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-history"></i>
                            Recent Activity
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($activities) > 0): ?>
                            <div class="activity-list recent-activity">
                                <?php foreach (array_slice($activities, 0, 8) as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-type"><?php echo htmlspecialchars(ucfirst($activity['type'])); ?></div>
                                        <div class="activity-message"><?php echo htmlspecialchars($activity['message']); ?></div>
                                        <div class="activity-repo">in <?php echo htmlspecialchars($activity['repo_name']); ?></div>
                                        <div class="activity-time"><?php echo date('M j', strtotime($activity['created_at'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <h3>No recent activity</h3>
                                <p>Your recent activities will appear here.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Repositories -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-book"></i>
                        Recently Updated Repositories
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (count($repositories) > 0): ?>
                        <div class="repo-grid">
                            <?php foreach (array_slice($repositories, 0, 3) as $repo): ?>
                                <div class="repo-card">
                                    <div class="repo-header">
                                        <a href="repo.php?id=<?php echo $repo['id']; ?>" class="repo-name">
                                            <i class="fas fa-book"></i>
                                            <?php echo htmlspecialchars($repo['name']); ?>
                                        </a>
                                        <span class="repo-visibility"><?php echo ucfirst($repo['visibility']); ?></span>
                                    </div>
                                    <div class="repo-description">
                                        <?php echo !empty($repo['description']) ? htmlspecialchars($repo['description']) : 'No description provided.'; ?>
                                    </div>
                                    <div class="repo-meta">
                                        <span><i class="fas fa-star" style="margin-right: 4px;"></i> <span class="stars-count"><?php echo $repo['stars_count'] ?? 0; ?></span></span>
                                        <span><i class="fas fa-code-branch" style="margin-right: 4px;"></i> <?php echo $repo['forks_count'] ?? 0; ?></span>
                                        <span>Updated <?php echo date('M j', strtotime($repo['updated_at'])); ?></span>
                                    </div>
                                    <div class="repo-actions">
                                        <?php
                                        // Use helper to check if user has starred this repo; default conservative = not starred
                                        $is_starred = false;
                                        if (isset($_SESSION['user_id'])) {
                                            $is_starred = is_repo_starred($_SESSION['user_id'], $repo['id']);
                                        }
                                        ?>
                                        <button class="star-button <?php echo $is_starred ? 'starred' : ''; ?>" 
                                                data-repo-id="<?php echo $repo['id']; ?>"
                                                aria-pressed="<?php echo $is_starred ? 'true' : 'false'; ?>">
                                            <i class="fas fa-star"></i>
                                            <span class="star-text"><?php echo $is_starred ? 'Unstar' : 'Star'; ?></span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>No repositories yet</h3>
                            <p>Create your first repository to get started.</p>
                            <button class="btn btn-primary" id="create-first-repo">
                                <i class="fas fa-plus"></i> Create repository
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recommended Repositories -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-thumbs-up"></i>
                        Recommended Repositories
                    </h3>
                </div>
                <div class="card-body">
                    <?php
                    // Get some recommended repositories (popular public repos from other users)
                    $stmt = $pdo->prepare("
                        SELECT r.*, u.username as owner_username 
                        FROM repositories r 
                        JOIN users u ON r.owner_id = u.id 
                        WHERE r.visibility = 'public' AND r.owner_id != ?
                        ORDER BY r.stars_count DESC 
                        LIMIT 3
                    ");
                    $stmt->execute([$user_id]);
                    $recommended_repos = $stmt->fetchAll();
                    ?>
                    
                    <?php if (count($recommended_repos) > 0): ?>
                        <div class="repo-grid">
                            <?php foreach ($recommended_repos as $repo): ?>
                                <div class="repo-card">
                                    <div class="repo-header">
                                        <a href="repo.php?id=<?php echo $repo['id']; ?>" class="repo-name">
                                            <i class="fas fa-book"></i>
                                            <?php echo htmlspecialchars($repo['owner_username'] . '/' . $repo['name']); ?>
                                        </a>
                                        <span class="repo-visibility"><?php echo ucfirst($repo['visibility']); ?></span>
                                    </div>
                                    <div class="repo-description">
                                        <?php echo !empty($repo['description']) ? htmlspecialchars($repo['description']) : 'No description provided.'; ?>
                                    </div>
                                    <div class="repo-meta">
                                        <span><i class="fas fa-star" style="margin-right: 4px;"></i> <?php echo $repo['stars_count'] ?? 0; ?></span>
                                        <span><i class="fas fa-code-branch" style="margin-right: 4px;"></i> <?php echo $repo['forks_count'] ?? 0; ?></span>
                                        <span>Updated <?php echo date('M j', strtotime($repo['updated_at'])); ?></span>
                                    </div>
                                    <div class="repo-actions">
                                        <?php
                                        $is_starred = false;
                                        if (isset($_SESSION['user_id'])) {
                                            $is_starred = is_repo_starred($_SESSION['user_id'], $repo['id']);
                                        }
                                        ?>
                                        <button class="star-button <?php echo $is_starred ? 'starred' : ''; ?>" 
                                                data-repo-id="<?php echo $repo['id']; ?>"
                                                aria-pressed="<?php echo $is_starred ? 'true' : 'false'; ?>">
                                            <i class="fas fa-star"></i>
                                            <span class="star-text"><?php echo $is_starred ? 'Unstar' : 'Star'; ?></span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>No recommendations yet</h3>
                            <p>Check back later for recommended repositories.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Repositories Tab -->
        <div id="repositories-tab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-book"></i>
                        Your Repositories
                    </h3>
                    <button class="btn btn-primary" id="open-create-repo">
                        <i class="fas fa-plus"></i> New
                    </button>
                </div>
                <div class="card-body">
                    <?php if (count($repositories) > 0): ?>
                        <div class="repo-grid">
                            <?php foreach ($repositories as $repo): ?>
                                <div class="repo-card">
                                    <div class="repo-header">
                                        <a href="repo.php?id=<?php echo $repo['id']; ?>" class="repo-name">
                                            <?php echo htmlspecialchars($repo['name']); ?>
                                        </a>
                                        <span class="repo-visibility"><?php echo ucfirst($repo['visibility']); ?></span>
                                    </div>
                                    <div class="repo-description">
                                        <?php echo !empty($repo['description']) ? htmlspecialchars($repo['description']) : 'No description provided.'; ?>
                                    </div>
                                    <div class="repo-meta">
                                        <span><i class="fas fa-star" style="margin-right: 4px;"></i> <?php echo $repo['stars_count'] ?? 0; ?></span>
                                        <span><i class="fas fa-code-branch" style="margin-right: 4px;"></i> <?php echo $repo['forks_count'] ?? 0; ?></span>
                                        <span>Updated <?php echo date('M j', strtotime($repo['updated_at'])); ?></span>
                                    </div>
                                    <div class="repo-actions">
                                        <button class="btn btn-outline btn-sm edit-repo-btn" 
                                                data-id="<?php echo $repo['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($repo['name']); ?>"
                                                data-description="<?php echo htmlspecialchars($repo['description']); ?>"
                                                data-visibility="<?php echo $repo['visibility']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-outline btn-sm delete-repo-btn" data-id="<?php echo $repo['id']; ?>">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                        <?php
                                        $is_starred = false;
                                        if (isset($_SESSION['user_id'])) {
                                            $is_starred = is_repo_starred($_SESSION['user_id'], $repo['id']);
                                        }
                                        ?>
                                        <button class="btn btn-outline btn-sm star-button <?php echo $is_starred ? 'starred' : ''; ?>" 
                                                data-repo-id="<?php echo $repo['id']; ?>"
                                                aria-pressed="<?php echo $is_starred ? 'true' : 'false'; ?>">
                                            <i class="fas fa-star"></i>
                                            <span class="star-text"><?php echo $is_starred ? 'Unstar' : 'Star'; ?></span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>You don't have any repositories yet</h3>
                            <p>Create your first repository to get started.</p>
                            <button class="btn btn-primary" id="open-create-repo-empty">
                                <i class="fas fa-plus"></i> Create repository
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Starred Tab -->
        <div id="starred-tab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-star"></i>
                        Starred Repositories
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (count($starred_repos) > 0): ?>
                        <div class="repo-grid">
                            <?php foreach ($starred_repos as $repo): ?>
                                <div class="repo-card">
                                    <div class="repo-header">
                                        <a href="repo.php?id=<?php echo $repo['id']; ?>" class="repo-name">
                                            <?php echo htmlspecialchars($repo['owner_username'] . '/' . $repo['name']); ?>
                                        </a>
                                        <span class="repo-visibility"><?php echo ucfirst($repo['visibility']); ?></span>
                                    </div>
                                    <div class="repo-description">
                                        <?php echo !empty($repo['description']) ? htmlspecialchars($repo['description']) : 'No description provided.'; ?>
                                    </div>
                                    <div class="repo-meta">
                                        <span><i class="fas fa-star" style="margin-right: 4px;"></i> <span class="stars-count"><?php echo $repo['stars_count'] ?? 0; ?></span></span>
                                        <span><i class="fas fa-code-branch" style="margin-right: 4px;"></i> <?php echo $repo['forks_count'] ?? 0; ?></span>
                                        <span>Updated <?php echo date('M j', strtotime($repo['updated_at'])); ?></span>
                                    </div>
                                    <div class="repo-actions">
                                        <?php
                                        $is_starred = false;
                                        if (isset($_SESSION['user_id'])) {
                                            $is_starred = is_repo_starred($_SESSION['user_id'], $repo['id']);
                                        }
                                        ?>
                                        <button class="btn btn-outline btn-sm star-button <?php echo $is_starred ? 'starred' : ''; ?>" 
                                                data-repo-id="<?php echo $repo['id']; ?>"
                                                aria-pressed="<?php echo $is_starred ? 'true' : 'false'; ?>">
                                            <i class="fas fa-star"></i>
                                            <span class="star-text"><?php echo $is_starred ? 'Unstar' : 'Star'; ?></span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>You haven't starred any repositories yet</h3>
                            <p>Star repositories to save them for later and show your appreciation.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Activity Tab -->
        <div id="activity-tab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-history"></i>
                        Your Activity
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (count($activities) > 0): ?>
                        <div class="activity-list">
                            <?php foreach ($activities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-type"><?php echo htmlspecialchars($activity['type']); ?></div>
                                    <div class="activity-message"><?php echo htmlspecialchars($activity['message']); ?></div>
                                    <div class="activity-repo">in <?php echo htmlspecialchars($activity['repo_name']); ?></div>
                                    <div class="activity-time"><?php echo date('M j, Y', strtotime($activity['created_at'])); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>No activity yet</h3>
                            <p>Your activities will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Repository Modal -->
    <div id="repo-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modal-title">Create Repository</h2>
            </div>
            <div class="modal-body">
                <form id="repo-form">
                    <input type="hidden" id="repo-id">
                    <div class="form-group">
                        <label class="form-label">Repository name *</label>
                        <input type="text" id="repo-name" class="form-control" placeholder="e.g. my-awesome-project">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea id="repo-description" class="form-control" placeholder="A short description of your repository"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Visibility</label>
                        <select id="repo-visibility" class="form-control">
                            <option value="public">Public</option>
                            <option value="private">Private</option>
                        </select>
                    </div>
                    <div class="form-group" id="repo-readme-container">
                        <div class="form-check">
                            <input type="checkbox" id="repo-readme" class="form-check-input">
                            <label for="repo-readme">Add a README file</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeRepoModal()">Cancel</button>
                <button type="button" class="btn btn-primary" id="repo-submit-btn" onclick="createRepository()">Create Repository</button>
            </div>
        </div>
    </div>

    <!-- Invite Collaborator Modal -->
    <div id="invite-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Invite Collaborator</h2>
            </div>
            <div class="modal-body">
                <form id="invite-form">
                    <div class="form-group">
                        <label class="form-label">Collaborator username or email</label>
                        <input type="text" id="invite-identifier" class="form-control" placeholder="e.g. username or email">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Repository</label>
                        <select id="invite-repo" class="form-control">
                            <?php foreach ($repositories as $r): ?>
                                <option value="<?php echo intval($r['id']); ?>"><?php echo htmlspecialchars($r['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeInviteModal()">Cancel</button>
                <button type="button" class="btn btn-primary" id="invite-submit">Send Invite</button>
            </div>
        </div>
    </div>

    <!-- Create Issue Modal -->
    <div id="issue-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Create Issue</h2>
            </div>
            <div class="modal-body">
                <form id="issue-form">
                    <div class="form-group">
                        <label class="form-label">Title</label>
                        <input type="text" id="issue-title" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Repository</label>
                        <select id="issue-repo" class="form-control">
                            <?php foreach ($repositories as $r): ?>
                                <option value="<?php echo intval($r['id']); ?>"><?php echo htmlspecialchars($r['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea id="issue-desc" class="form-control" rows="4"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeIssueModal()">Cancel</button>
                <button type="button" class="btn btn-primary" id="issue-submit">Create Issue</button>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar
        const logoToggle = document.getElementById('logoToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const dashboardContainer = document.querySelector('.dashboard-container');
        
        logoToggle.addEventListener('click', function(e) {
            e.preventDefault();
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
            dashboardContainer.classList.toggle('expanded');
        });
        
        // Close sidebar when clicking on overlay
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            dashboardContainer.classList.remove('expanded');
        });

        // Tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Remove active class from all tabs
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                // Add active class to clicked tab
                this.classList.add('active');
                
                // Hide all tab content
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.remove('active');
                });
                
                // Show corresponding content
                const tabName = this.getAttribute('data-tab');
                document.getElementById(tabName + '-tab').classList.add('active');
            });
        });

        // User dropdown
        const userDropdownBtn = document.getElementById('userDropdownBtn');
        const userDropdown = document.getElementById('userDropdown');
        // Toggle dropdown
        if (userDropdownBtn) {
            userDropdownBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (!userDropdown) return;
                userDropdown.style.display = userDropdown.style.display === 'block' ? 'none' : 'block';
            });
        }

        // Make dropdown links actionable and close dropdown after click
        if (userDropdown) {
            userDropdown.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function(evt) {
                    // Close dropdown on any click
                    userDropdown.style.display = 'none';

                    const href = this.getAttribute('href') || '';
                    const action = this.dataset.action || '';

                    // If link has a real href (not just '#'), let the browser navigate
                    if (href && href !== '#' && href !== 'javascript:void(0)') {
                        // allow normal navigation
                        return;
                    }

                    // Prevent default for in-page actions
                    evt.preventDefault();

                    // Map data-action values to behaviors
                    switch (action) {
                        case 'open-profile':
                            window.location.href = '/profile.php';
                            break;
                        case 'open-repos':
                            // Switch to Repositories tab
                            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                            const repoTab = document.querySelector('.tab[data-tab="repositories"]');
                            if (repoTab) repoTab.classList.add('active');
                            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                            document.getElementById('repositories-tab').classList.add('active');
                            break;
                        case 'open-stars':
                            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                            const starredTab = document.querySelector('.tab[data-tab="starred"]');
                            if (starredTab) starredTab.classList.add('active');
                            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                            document.getElementById('starred-tab').classList.add('active');
                            break;
                        case 'open-settings':
                            window.location.href = '/settings.php';
                            break;
                        case 'sign-out':
                            window.location.href = '/logout.php';
                            break;
                        default:
                            // If no action, just hide dropdown
                            break;
                    }
                });
            });
        }

        // Close dropdown if clicked outside
        window.addEventListener('click', (e) => {
            if (userDropdown && !userDropdownBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.style.display = 'none';
            }
        });

        // Create repository functionality
        function createRepository() {
            const name = document.getElementById('repo-name').value;
            const description = document.getElementById('repo-description').value;
            const visibility = document.getElementById('repo-visibility').value;
            const readme = document.getElementById('repo-readme').checked ? 1 : 0;
            
            if (!name.trim()) {
                alert('Repository name is required.');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'create');
            formData.append('name', name);
            formData.append('description', description);
            formData.append('visibility', visibility);
            formData.append('readme', readme);
            
            fetch('repo_crud.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeRepoModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while creating the repository.');
            });
        }

        // Edit repository functionality
        function editRepository() {
            const repoId = document.getElementById('repo-id').value;
            const name = document.getElementById('repo-name').value;
            const description = document.getElementById('repo-description').value;
            const visibility = document.getElementById('repo-visibility').value;
            
            if (!name.trim()) {
                alert('Repository name is required.');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'edit');
            formData.append('repo_id', repoId);
            formData.append('name', name);
            formData.append('description', description);
            formData.append('visibility', visibility);
            
            fetch('repo_crud.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeRepoModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the repository.');
            });
        }

        // Delete repository functionality
        function deleteRepository(repoId) {
            if (!confirm('Are you sure you want to delete this repository? This action cannot be undone.')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('repo_id', repoId);
            
            fetch('repo_crud.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while deleting the repository.');
            });
        }

        // Star handling is delegated to shared footer script

        // Repository modal functionality
        function openRepoModal(mode, repo = null) {
            const modal = document.getElementById('repo-modal');
            const title = document.getElementById('modal-title');
            const submitBtn = document.getElementById('repo-submit-btn');
            
            // Reset form
            document.getElementById('repo-form').reset();
            document.getElementById('repo-id').value = '';
            
            if (mode === 'create') {
                title.textContent = 'Create Repository';
                submitBtn.textContent = 'Create Repository';
                submitBtn.onclick = createRepository;
                document.getElementById('repo-readme-container').style.display = 'block';
            } else if (mode === 'edit' && repo) {
                title.textContent = 'Edit Repository';
                submitBtn.textContent = 'Update Repository';
                submitBtn.onclick = editRepository;
                
                // Fill form with existing data
                document.getElementById('repo-id').value = repo.id;
                document.getElementById('repo-name').value = repo.name;
                document.getElementById('repo-description').value = repo.description;
                document.getElementById('repo-visibility').value = repo.visibility;
                document.getElementById('repo-readme-container').style.display = 'none';
            }
            
            modal.style.display = 'flex';
        }
        
        function closeRepoModal() {
            document.getElementById('repo-modal').style.display = 'none';
        }

        // Event listeners for repository operations
        document.getElementById('open-create-repo')?.addEventListener('click', () => {
            openRepoModal('create');
        });

        document.getElementById('open-create-repo-empty')?.addEventListener('click', () => {
            openRepoModal('create');
        });

        document.getElementById('create-first-repo')?.addEventListener('click', () => {
            openRepoModal('create');
        });

        // Edit repository buttons
        document.querySelectorAll('.edit-repo-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const repo = {
                    id: btn.getAttribute('data-id'),
                    name: btn.getAttribute('data-name'),
                    description: btn.getAttribute('data-description'),
                    visibility: btn.getAttribute('data-visibility')
                };
                openRepoModal('edit', repo);
            });
        });

        // Delete repository buttons
        document.querySelectorAll('.delete-repo-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const repoId = btn.getAttribute('data-id');
                deleteRepository(repoId);
            });
        });

        // Star/Unstar functionality
        document.querySelectorAll('.star-button').forEach(button => {
            button.addEventListener('click', function() {
                const repoId = this.getAttribute('data-repo-id');
                const isStarred = this.classList.contains('starred');
                const action = isStarred ? 'unstar' : 'star';
                
                const formData = new FormData();
                formData.append('action', action);
                formData.append('repo_id', repoId);
                formData.append('csrf_token', <?php echo json_encode($_SESSION['csrf_token']); ?>);

                fetch('star.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update button state
                        if (data.starred) {
                            this.classList.add('starred');
                            this.innerHTML = '<i class="fas fa-star"></i> <span class="star-text">Unstar</span>';
                        } else {
                            this.classList.remove('starred');
                            this.innerHTML = '<i class="fas fa-star"></i> <span class="star-text">Star</span>';
                        }
                        
                        // Update star count if displayed by finding nearest repo-card or any matching element
                        const card = this.closest('.repo-card');
                        if (card) {
                            const countEl = card.querySelector('.stars-count');
                            if (countEl) countEl.textContent = data.stars_count;
                        } else {
                            // fallback: update any global stars-counts for this repo id
                            document.querySelectorAll(`.stars-count`).forEach(el => {
                                // if element is within an element that references this repo id, update
                                const parentCard = el.closest('.repo-card');
                                if (parentCard && parentCard.querySelector(`[data-repo-id]`) && parentCard.querySelector(`[data-repo-id]`).getAttribute('data-repo-id') === repoId) {
                                    el.textContent = data.stars_count;
                                }
                            });
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
            });
        });
    </script>
</body>
</html>
</html>