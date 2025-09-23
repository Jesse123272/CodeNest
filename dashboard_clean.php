<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// dashboard.php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: /auth.php');
    exit;
}

// Get user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user repositories
$stmt = $pdo->prepare("SELECT * FROM repositories WHERE owner_id = ? ORDER BY updated_at DESC");
$stmt->execute([$user_id]);
$repositories = $stmt->fetchAll();

// Get starred repositories
$stmt = $pdo->prepare("
    SELECT r.* FROM repositories r 
    JOIN stars s ON r.id = s.repo_id 
    WHERE s.user_id = ? 
    ORDER BY s.created_at DESC
");
$stmt->execute([$user_id]);
$starred_repos = $stmt->fetchAll();

// Get activity (recent commits, issues, etc.)
$stmt = $pdo->prepare("
    (SELECT 'commit' as type, c.message, c.created_at, r.name as repo_name, r.id as repo_id
     FROM commits c 
     JOIN branches b ON c.branch_id = b.id 
     JOIN repositories r ON b.repo_id = r.id 
     WHERE c.author_id = ? 
     ORDER BY c.created_at DESC 
     LIMIT 10)
    UNION
    (SELECT 'issue' as type, i.title as message, i.created_at, r.name as repo_name, r.id as repo_id
     FROM issues i 
     JOIN repositories r ON i.repo_id = r.id 
     WHERE i.author_id = ? 
     ORDER BY i.created_at DESC 
     LIMIT 10)
    ORDER BY created_at DESC 
    LIMIT 20
");
$stmt->execute([$user_id, $user_id]);
$activities = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CodeNest</title>
    <style>
        /* ...existing CSS styles... */
    </style>
</head>
<body>
    ...existing code...
</body>
</html>
