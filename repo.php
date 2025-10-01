<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// repo.php
require 'config.php';

// Get repository data
$repo_id = $_GET['id'] ?? null;
if (!$repo_id) {
    echo '<div class="container">';
    echo '<div class="error-card">';
    echo '<h2>Repository not specified</h2>';
    echo '<p>Please select a repository from your <a href="dashboard.php">dashboard</a>.</p>';
    echo '</div>';
    echo '</div>';
    include 'templates/footer.php';
    exit;
}

$stmt = $pdo->prepare("
    SELECT r.*, u.username as owner_username 
    FROM repositories r 
    JOIN users u ON r.owner_id = u.id 
    WHERE r.id = ?
");
$stmt->execute([$repo_id]);
$repo = $stmt->fetch();

if (!$repo) {
    echo '<div class="container">';
    echo '<div class="error-card">';
    echo '<h2>Repository not found</h2>';
    echo '<p>The repository you are looking for does not exist or you do not have access.<br><a href="dashboard.php">Back to dashboard</a></p>';
    echo '</div>';
    echo '</div>';
    include 'templates/footer.php';
    exit;
}

// Get repository branches
$stmt = $pdo->prepare("SELECT * FROM branches WHERE repo_id = ?");
$stmt->execute([$repo_id]);
$branches = $stmt->fetchAll();

// Get repository issues
$stmt = $pdo->prepare("
    SELECT i.*, u.username as author_username 
    FROM issues i 
    JOIN users u ON i.author_id = u.id 
    WHERE i.repo_id = ? 
    ORDER BY i.created_at DESC
");
$stmt->execute([$repo_id]);
$issues = $stmt->fetchAll();

// Get repository commits
$stmt = $pdo->prepare("
    SELECT c.*, u.username as author_username 
    FROM commits c 
    JOIN users u ON c.author_id = u.id 
    JOIN branches b ON c.branch_id = b.id 
    WHERE b.repo_id = ? 
    ORDER BY c.created_at DESC 
    LIMIT 10
");
$stmt->execute([$repo_id]);
$commits = $stmt->fetchAll();

// Star functionality removed

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    if (isset($_FILES['repo_file']) && $_FILES['repo_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/repositories/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = basename($_FILES['repo_file']['name']);
        $targetPath = $uploadDir . 'repo_' . $repo_id . '_' . $fileName;
        
        if (move_uploaded_file($_FILES['repo_file']['tmp_name'], $targetPath)) {
            // Update repository last modified time
            $stmt = $pdo->prepare("UPDATE repositories SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$repo_id]);
            $uploadSuccess = "File uploaded successfully!";
        } else {
            $uploadError = "Failed to upload file.";
        }
    } else {
        $uploadError = "No file selected or upload error.";
    }
}

// Handle repository operations
$operationMessage = null;
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'download':
            $operationMessage = [
                'type' => 'success',
                'text' => 'In a real implementation, this would download the repository as a ZIP file.'
            ];
            break;
        case 'pull':
            $operationMessage = [
                'type' => 'success',
                'text' => 'In a real implementation, this would sync your local repository with the server.'
            ];
            break;
        case 'push':
            $operationMessage = [
                'type' => 'success',
                'text' => 'In a real implementation, this would push your changes to the server.'
            ];
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($repo['name']); ?> - CodeNest</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --primary-blue: #0969da;
        --primary-blue-dark: #064998;
        --success-green: #2da44e;
        --success-green-dark: #22863a;
        --highlight-purple: #7c3aed;
        --accent-orange: #fd8c73;
        --text-primary: #1f2328;
        --text-secondary: #636c76;
        --border-color: #d0d7de;
        --header-bg: #f6f8fa;
        --white: #ffffff;
        --gray-light: #f6f8fa;
        --gray: #eaeef2;
        --gray-dark: #8c959f;
        --box-shadow: 0 1px 2px rgba(0,0,0,0.05), 0 1px 4px rgba(0,0,0,0.05);
        --box-shadow-hover: 0 1px 2px rgba(0,0,0,0.1), 0 2px 8px rgba(0,0,0,0.1);
    }
    
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }
    
    body {
        background: var(--white);
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif;
        color: var(--text-primary);
        line-height: 1.5;
    }
    
    .container {
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 16px;
    }
    
    /* Sidebar Styles */
    .sidebar {
        position: fixed;
        top: 0;
        left: -260px;
        width: 260px;
        height: 100vh;
        background: var(--white);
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
        transition: background 0.2s;
    }

    .sidebar-link:hover {
        background: var(--gray-light);
    }

    .sidebar-link.active {
        background: #ddf4ff;
        color: var(--primary-blue);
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
    
    /* Header Styles (use site-wide dark header) */
    .header {
        background: var(--header-bg);
        color: var(--text-inverse);
        border-bottom: 1px solid rgba(255,255,255,0.03);
        padding: 16px 0;
        position: sticky;
        top: 0;
        z-index: 100;
    }
    
    .header-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 16px;
    }
    
    .logo {
        display: flex;
        align-items: center;
        color: var(--primary-blue);
        text-decoration: none;
        font-size: 24px;
        font-weight: 600;
        gap: 8px;
        cursor: pointer;
    }
    
    .logo img {
        height: 32px;
        margin-right: 8px;
    }
    
    .nav-links {
        display: flex;
        gap: 24px;
    }
    
    .nav-links a {
        color: var(--text-secondary);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s;
        font-size: 14px;
    }
    
    .nav-links a:hover {
        color: var(--text-primary);
    }
    
    .auth-buttons {
        display: flex;
        gap: 12px;
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 5px 16px;
        border-radius: 6px;
        font-weight: 500;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid;
        text-decoration: none;
    }
    
    .btn-outline {
        background: transparent;
        border-color: var(--border-color);
        color: var(--text-primary);
    }
    
    .btn-outline:hover {
        background-color: var(--gray-light);
        border-color: var(--border-color);
    }
    
    .btn-primary {
        background-color: var(--success-green);
        color: white;
        border-color: var(--success-green);
    }
    
    .btn-primary:hover {
        background-color: var(--success-green-dark);
        border-color: var(--success-green-dark);
    }
    
    /* Repository Header */
    .repo-header {
        background: var(--header-bg);
        padding: 24px 0;
        border-bottom: 1px solid var(--border-color);
    }
    
    .repo-header-container {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 16px;
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 16px;
    }
    
    .repo-path {
        font-size: 24px;
        font-weight: 400;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
    }
    
    .repo-owner {
        font-weight: 600;
        color: var(--text-primary);
        text-decoration: none;
    }
    
    .repo-owner:hover {
        text-decoration: underline;
    }
    
    .repo-name {
        font-weight: 600;
        color: var(--text-primary);
    }
    
    .repo-meta {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-left: auto;
    }
    
    .visibility-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 2em;
        font-size: 12px;
        font-weight: 500;
        background-color: var(--gray-light);
        color: var(--text-secondary);
    }
    
    /* Star UI removed */
    
    .download-btn {
        margin-left: 12px;
        border: 1px solid var(--border-color);
        color: var(--text-primary);
        background: var(--white);
    }
    
    .download-btn:hover {
        background: var(--gray-light);
    }
    
    .upload-btn {
        margin-left: 12px;
        border: 1px solid var(--border-color);
        color: var(--text-primary);
        background: var(--white);
    }
    
    .upload-btn:hover {
        background: var(--gray-light);
    }
    
    /* Tab Navigation */
    .tab-bar {
        display: flex;
        background: var(--white);
        border-bottom: 1px solid var(--border-color);
        overflow-x: auto;
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 16px;
    }
    
    .tab {
        padding: 12px 16px;
        cursor: pointer;
        border-bottom: 2px solid transparent;
        font-weight: 500;
        transition: all 0.2s;
        color: var(--text-secondary);
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        white-space: nowrap;
    }
    
    .tab:hover {
        color: var(--text-primary);
    }
    
    .tab.active {
        color: var(--text-primary);
        border-bottom: 2px solid var(--text-primary);
    }
    
    .counter {
        background: var(--gray-light);
        padding: 2px 6px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }
    
    /* Main Content */
    .repo-container {
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px 16px;
    }
    
    .repo-content {
        display: flex;
        gap: 24px;
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 16px;
    }
    
    .repo-main {
        flex: 1;
        min-width: 0;
    }
    
    .repo-sidebar {
        width: 300px;
        flex-shrink: 0;
    }
    
    /* Cards */
    .card {
        background: var(--white);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        padding: 16px;
        margin-bottom: 16px;
        box-shadow: var(--box-shadow);
    }
    
    .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
        padding-bottom: 8px;
        border-bottom: 1px solid var(--border-color);
    }
    
    .card-title {
        font-size: 16px;
        font-weight: 600;
        margin: 0;
    }
    
    .card-body {
        font-size: 14px;
        color: var(--text-secondary);
    }
    
    .card-footer {
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
    }
    
    /* Readme */
    .readme-header {
        font-size: 16px;
        font-weight: 600;
        padding: 8px 12px;
        background: var(--gray-light);
        border-radius: 6px;
        margin-bottom: 16px;
        display: inline-block;
    }
    
    .readme-content {
        line-height: 1.6;
    }
    
    .readme-content h1,
    .readme-content h2,
    .readme-content h3 {
        margin-top: 24px;
        margin-bottom: 16px;
        font-weight: 600;
        line-height: 1.25;
    }
    
    .readme-content h1 {
        font-size: 2em;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 0.3em;
    }
    
    .readme-content h2 {
        font-size: 1.5em;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 0.3em;
    }
    
    .readme-content p {
        margin-top: 0;
        margin-bottom: 16px;
    }
    
    .readme-content pre {
        background: var(--gray-light);
        padding: 16px;
        border-radius: 6px;
        overflow-x: auto;
        font-size: 14px;
        line-height: 1.45;
    }
    
    .readme-content code {
        font-family: ui-monospace, SFMono-Regular, "SF Mono", Consolas, "Liberation Mono", Menlo, monospace;
        font-size: 12px;
        padding: 0.2em 0.4em;
        background: var(--gray-light);
        border-radius: 6px;
    }
    
    .readme-content pre code {
        padding: 0;
        background: none;
    }
    
    .readme-content ul {
        padding-left: 24px;
        margin-bottom: 16px;
    }
    
    .readme-content li {
        margin-bottom: 8px;
    }
    
    /* List Items */
    .list-item {
        display: flex;
        align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid var(--border-color);
    }
    
    .list-item:last-child {
        border-bottom: none;
    }
    
    .list-item-icon {
        margin-right: 8px;
        color: var(--text-secondary);
        width: 16px;
        text-align: center;
    }
    
    /* Repository Operations */
    .repo-operations {
        margin-bottom: 24px;
    }
    
    .operation-buttons {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }
    
    .operation-btn {
        padding: 5px 16px;
        background: var(--white);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        cursor: pointer;
        font-weight: 500;
        font-size: 14px;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .operation-btn:hover {
        background: var(--gray-light);
        border-color: var(--border-color);
    }
    
    .upload-form {
        margin: 16px 0;
        padding: 16px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        background: var(--gray-light);
    }
    
    .form-control {
        display: block;
        width: 100%;
        padding: 8px 12px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        margin: 8px 0 16px;
        font-size: 14px;
    }
    
    .form-label {
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 4px;
        display: block;
    }
    
    .alert {
        padding: 12px 16px;
        border-radius: 6px;
        margin: 16px 0;
        font-size: 14px;
    }
    
    .alert-error {
        background-color: #ffebe9;
        border: 1px solid #ffcecb;
        color: #cf222e;
    }
    
    .alert-success {
        background-color: #dafbe1;
        border: 1px solid #ace1ba;
        color: #1a7f37;
    }
    
    .message {
        margin: 16px 0;
        padding: 12px;
        border-radius: 6px;
        font-size: 14px;
    }
    
    .message.error {
        background-color: #ffebe9;
        border: 1px solid #ffcecb;
        color: #cf222e;
    }
    
    .message.success {
        background-color: #dafbe1;
        border: 1px solid #ace1ba;
        color: #1a7f37;
    }
    
    .message.info {
        background-color: #ddf4ff;
        border: 1px solid #b2d7ff;
        color: #0969da;
    }
    
    /* Error Card */
    .error-card {
        max-width: 600px;
        margin: 80px auto;
        padding: 32px;
        background: var(--white);
        border-radius: 8px;
        border: 1px solid var(--border-color);
        text-align: center;
        box-shadow: var(--box-shadow);
    }
    
    .error-card h2 {
        color: #d73a49;
        margin-bottom: 16px;
    }
    
    .error-card p {
        margin-bottom: 16px;
        color: var(--text-secondary);
    }
    
    .error-card a {
        color: var(--primary-blue);
        text-decoration: none;
    }
    
    .error-card a:hover {
        text-decoration: underline;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .repo-content {
            flex-direction: column;
        }
        
        .repo-sidebar {
            width: 100%;
        }
        
        .repo-header-container {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .repo-meta {
            margin-left: 0;
            width: 100%;
            margin-top: 12px;
            flex-wrap: wrap;
        }
        
        .operation-buttons {
            flex-direction: column;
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
            <a href="dashboard.php" class="sidebar-link">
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

    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a class="logo" id="logoToggle" href="/index.php" title="CodeNest">
                <img class="site-logo" src="/assets/logo.svg" alt="CodeNest" width="40" height="40" style="margin-right:8px;">
                CodeNest
            </a>
            <nav class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="explore.php">Explore</a>
                <a href="marketplace.php">Marketplace</a>
                <a href="issues.php">Issues</a>
            </nav>
            <div class="auth-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="logout.php" class="btn btn-outline">Sign out</a>
                <?php else: ?>
                    <a href="auth.php" class="btn btn-outline">Sign in</a>
                    <a href="auth.php" class="btn btn-primary">Sign up</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Repository Header -->
    <section class="repo-header">
        <div class="repo-header-container">
            <div class="repo-path">
                <a href="profile.php?username=<?php echo htmlspecialchars($repo['owner_username']); ?>" class="repo-owner">
                    <?php echo htmlspecialchars($repo['owner_username']); ?>
                </a>
                <span>/</span>
                <span class="repo-name"><?php echo htmlspecialchars($repo['name']); ?></span>
                <span class="visibility-badge"><?php echo ucfirst($repo['visibility']); ?></span>
            </div>
            <div class="repo-meta">
                <span class="stars-count"><?php echo $repo['stars_count'] ?? 0; ?></span> stars
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php // Use helper: default to not starred unless DB indicates otherwise ?>
                    <?php $is_starred = is_repo_starred($_SESSION['user_id'], $repo_id); ?>
                    <button id="star-btn" class="btn btn-outline" aria-pressed="<?php echo $is_starred ? 'true' : 'false'; ?>">
                        <i class="fas fa-star"></i>
                        <span id="star-text"><?php echo $is_starred ? 'Unstar' : 'Star'; ?></span>
                    </button>
                <?php endif; ?>
                <a href="download_repo.php?id=<?php echo $repo_id; ?>" class="btn download-btn">
                    <i class="fas fa-download"></i>
                    Download
                </a>
                <?php if (isset($_SESSION['user_id']) && $repo['owner_id'] == $_SESSION['user_id']): ?>
                    <button class="btn upload-btn" id="upload-btn">
                        <i class="fas fa-upload"></i>
                        Upload
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Tab Navigation -->
    <div class="tab-bar">
        <a href="#" class="tab active" data-tab="code">
            <i class="fas fa-code"></i>
            Code
        </a>
        <a href="#" class="tab" data-tab="issues">
            <i class="fas fa-exclamation-circle"></i>
            Issues
            <span class="counter"><?php echo count($issues); ?></span>
        </a>
        <a href="#" class="tab" data-tab="pull-requests">
            <i class="fas fa-code-branch"></i>
            Pull requests
        </a>
        <a href="#" class="tab" data-tab="actions">
            <i class="fas fa-play-circle"></i>
            Actions
        </a>
        <a href="#" class="tab" data-tab="projects">
            <i class="fas fa-project-diagram"></i>
            Projects
        </a>
        <a href="#" class="tab" data-tab="wiki">
            <i class="fas fa-book"></i>
            Wiki
        </a>
        <a href="#" class="tab" data-tab="security">
            <i class="fas fa-shield-alt"></i>
            Security
        </a>
        <a href="#" class="tab" data-tab="insights">
            <i class="fas fa-chart-bar"></i>
            Insights
        </a>
    </div>

    <main class="repo-container">
        <div class="repo-content">
            <div class="repo-main">
                <?php if ($operationMessage): ?>
                    <div class="alert alert-<?php echo $operationMessage['type']; ?>">
                        <?php echo htmlspecialchars($operationMessage['text']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Repository operations section -->
                <div class="card repo-operations">
                    <div class="card-header">
                        <h3 class="card-title">Repository Operations</h3>
                    </div>
                    <div class="card-body">
                        <p>Perform various operations on this repository:</p>
                        <div class="operation-buttons">
                            <button class="operation-btn" id="pull-btn">
                                <i class="fas fa-arrow-down"></i>
                                Pull
                            </button>
                            <button class="operation-btn" id="push-btn">
                                <i class="fas fa-arrow-up"></i>
                                Push
                            </button>
                            <button class="operation-btn" id="download-btn">
                                <i class="fas fa-download"></i>
                                Download
                            </button>
                        </div>
                    </div>
                </div>
                
                <div id="message" class="message" style="display:none;"></div>
                
                <div id="upload-form" class="upload-form" style="display:none;">
                    <h4>Upload Files</h4>
                    <form id="file-upload-form" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload">
                        <input type="hidden" name="repo_id" value="<?php echo $repo_id; ?>">
                        <div class="form-group">
                            <label class="form-label" for="repo_file">Select file to upload:</label>
                            <input type="file" name="repo_file" id="repo_file" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i>
                            Upload File
                        </button>
                    </form>
                </div>
                
                <div id="commit-form" class="upload-form" style="display:none;">
                    <h4>Push Changes</h4>
                    <form id="commit-form-content">
                        <input type="hidden" name="action" value="push">
                        <input type="hidden" name="repo_id" value="<?php echo $repo_id; ?>">
                        <div class="form-group">
                            <label class="form-label" for="commit_message">Commit Message:</label>
                            <textarea name="commit_message" id="commit_message" class="form-control" rows="3" placeholder="Describe your changes..."></textarea>
                        </div>
                        <div style="display:flex;gap:12px;margin-top:12px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-arrow-up"></i>
                                Push Changes
                            </button>
                            <button type="button" id="cancel-commit" class="btn btn-outline">Cancel</button>
                        </div>
                    </form>
                </div>
                
                <div class="readme-header">
                    <i class="fas fa-book"></i>
                    README.md
                </div>
                <div class="card">
                    <div class="readme-content">
                        <h1><?php echo htmlspecialchars($repo['name']); ?></h1>
                        <p><?php echo !empty($repo['description']) ? htmlspecialchars($repo['description']) : 'No description provided.'; ?></p>
                        
                        <h2>Repository Operations</h2>
                        <p>This repository supports the following operations:</p>
                        <ul>
                            <li><strong>Upload File:</strong> Add individual files to the repository</li>
                            <li><strong>Download Repository:</strong> Download the entire repository as a ZIP file</li>
                            <li><strong>Pull Changes:</strong> Sync your local repository with the latest changes</li>
                            <li><strong>Push Changes:</strong> Upload your local changes to the repository</li>
                            <li><strong>Star Repository:</strong> Star this repository to show your appreciation</li>
                        </ul>
                        
                        <h2>Getting Started</h2>
                        <p>These instructions will get you a copy of the project up and running on your local machine for development and testing purposes.</p>
                        
                        <h3>Prerequisites</h3>
                        <p>What things you need to install the software and how to install them:</p>
                        <pre><code>npm install</code></pre>
                        
                        <h3>Installation</h3>
                        <p>A step by step series of examples that tell you how to get a development environment running:</p>
                        <pre><code>npm start</code></pre>
                        
                        <h2>Built With</h2>
                        <ul>
                            <li>PHP - Server-side scripting language</li>
                            <li>JavaScript - Client-side scripting language</li>
                            <li>MySQL - Database management system</li>
                        </ul>
                        
                        <h2>Authors</h2>
                        <ul>
                            <li><strong><?php echo htmlspecialchars($repo['owner_username']); ?></strong> - Repository owner</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="repo-sidebar">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">About</h3>
                    </div>
                    <div class="card-body">
                        <p><?php echo !empty($repo['description']) ? htmlspecialchars($repo['description']) : 'No description provided for this repository.'; ?></p>
                        
                        <div class="list-item">
                            <span class="list-item-icon">
                                <i class="fas fa-lock"></i>
                            </span>
                            <span><?php echo ucfirst($repo['visibility']); ?> repository</span>
                        </div>
                        
                        <div class="list-item">
                            <span class="list-item-icon">
                                <i class="fas fa-history"></i>
                            </span>
                            <span>Last updated: <?php echo date('M j, Y', strtotime($repo['updated_at'])); ?></span>
                        </div>
                        
                        <div class="list-item">
                            <span class="list-item-icon">
                                <i class="fas fa-calendar"></i>
                            </span>
                            <span>Created: <?php echo date('M j, Y', strtotime($repo['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Languages</h3>
                    </div>
                    <div class="card-body">
                        <div class="list-item">
                            <span class="list-item-icon">
                                <i class="fas fa-circle" style="color: #4F5D95;"></i>
                            </span>
                            <span>PHP</span>
                        </div>
                        <div class="list-item">
                            <span class="list-item-icon">
                                <i class="fas fa-circle" style="color: #f1e05a;"></i>
                            </span>
                            <span>JavaScript</span>
                        </div>
                        <div class="list-item">
                            <span class="list-item-icon">
                                <i class="fas fa-circle" style="color: #563d7c;"></i>
                            </span>
                            <span>CSS</span>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Contributors</h3>
                    </div>
                    <div class="card-body">
                        <div class="list-item">
                            <span class="list-item-icon">
                                <i class="fas fa-user"></i>
                            </span>
                            <span><?php echo htmlspecialchars($repo['owner_username']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    // Toggle sidebar
    const logoToggle = document.getElementById('logoToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    logoToggle.addEventListener('click', function(e) {
        e.preventDefault();
        sidebar.classList.toggle('active');
        sidebarOverlay.classList.toggle('active');
    });
    
    // Close sidebar when clicking on overlay
    sidebarOverlay.addEventListener('click', function() {
        sidebar.classList.remove('active');
        sidebarOverlay.classList.remove('active');
    });

    document.addEventListener('DOMContentLoaded', function() {
        // Star functionality
        const starBtn = document.getElementById('star-btn');
        if (starBtn) {
            starBtn.addEventListener('click', function() {
                const repoId = <?php echo json_encode($repo_id); ?>;
                const isStarred = this.getAttribute('aria-pressed') === 'true';
                const action = isStarred ? 'unstar' : 'star';

                const formData = new FormData();
                formData.append('repo_id', repoId);
                formData.append('action', action);
                formData.append('csrf_token', <?php echo json_encode($_SESSION['csrf_token']); ?>);

                fetch('star.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Update stars count
                        document.querySelectorAll('.stars-count').forEach(el => el.textContent = data.stars_count);

                        // Update button
                        starBtn.setAttribute('aria-pressed', data.starred ? 'true' : 'false');
                        document.getElementById('star-text').textContent = data.starred ? 'Unstar' : 'Star';
                    } else {
                        alert('Could not update star: ' + (data.message || 'unknown error'));
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Network error while updating star.');
                });
            });
        }
        
        // Upload file functionality
        const uploadBtn = document.getElementById('upload-btn');
        if (uploadBtn) {
            uploadBtn.addEventListener('click', function() {
                document.getElementById('upload-form').style.display = 'block';
                document.getElementById('commit-form').style.display = 'none';
            });
        }
        
        // Handle file upload form submission
        const uploadForm = document.getElementById('file-upload-form');
        if (uploadForm) {
            uploadForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                
                fetch('git_operations.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    const messageEl = document.getElementById('message');
                    messageEl.style.display = 'block';
                    
                    if (data.success) {
                        messageEl.className = 'message success';
                        messageEl.textContent = data.message;
                        document.getElementById('upload-form').style.display = 'none';
                        document.getElementById('repo_file').value = '';
                    } else {
                        messageEl.className = 'message error';
                        messageEl.textContent = 'Error: ' + data.message;
                    }
                    
                    // Hide message after 5 seconds
                    setTimeout(() => {
                        messageEl.style.display = 'none';
                    }, 5000);
                })
                .catch(error => {
                    const messageEl = document.getElementById('message');
                    messageEl.style.display = 'block';
                    messageEl.className = 'message error';
                    messageEl.textContent = 'Error: ' + error.message;
                    
                    setTimeout(() => {
                        messageEl.style.display = 'none';
                    }, 5000);
                });
            });
        }
        
        // Repository operations
        document.getElementById('pull-btn').addEventListener('click', function() {
            const repoId = <?php echo json_encode($repo_id); ?>;
            const messageEl = document.getElementById('message');
            messageEl.style.display = 'block';
            messageEl.className = 'message info';
            messageEl.textContent = 'Pulling repository...';
            
            fetch('git_operations.php?action=pull&repo_id=' + repoId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        messageEl.className = 'message success';
                        messageEl.textContent = data.message;
                    } else {
                        messageEl.className = 'message error';
                        messageEl.textContent = 'Error: ' + data.message;
                    }
                })
                .catch(error => {
                    messageEl.className = 'message error';
                    messageEl.textContent = 'Error pulling repository: ' + error.message;
                });
        });
        
        document.getElementById('push-btn').addEventListener('click', function() {
            document.getElementById('commit-form').style.display = 'block';
            document.getElementById('upload-form').style.display = 'none';
        });
        
        document.getElementById('download-btn').addEventListener('click', function() {
            window.location.href = 'download_repo.php?id=<?php echo $repo_id; ?>';
        });
        
        document.getElementById('cancel-commit').addEventListener('click', function() {
            document.getElementById('commit-form').style.display = 'none';
        });
        
        // Handle commit form submission
        const commitForm = document.getElementById('commit-form-content');
        if (commitForm) {
            commitForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                
                fetch('git_operations.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    const messageEl = document.getElementById('message');
                    messageEl.style.display = 'block';
                    
                    if (data.success) {
                        messageEl.className = 'message success';
                        messageEl.textContent = data.message;
                        document.getElementById('commit-form').style.display = 'none';
                        document.getElementById('commit_message').value = '';
                    } else {
                        messageEl.className = 'message error';
                        messageEl.textContent = 'Error: ' + data.message;
                    }
                    
                    // Hide message after 5 seconds
                    setTimeout(() => {
                        messageEl.style.display = 'none';
                    }, 5000);
                })
                .catch(error => {
                    const messageEl = document.getElementById('message');
                    messageEl.style.display = 'block';
                    messageEl.className = 'message error';
                    messageEl.textContent = 'Error: ' + error.message;
                    
                    setTimeout(() => {
                        messageEl.style.display = 'none';
                    }, 5000);
                });
            });
        }
    });
    </script>
</body>
</html>