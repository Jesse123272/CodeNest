<?php
require 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$repo_id = intval($_GET['id'] ?? 0);

if (!$repo_id) {
    die('Repository ID is required.');
}

// Check if repository exists and user has access (either owner or public repo)
$stmt = $pdo->prepare("
    SELECT r.*, u.username as owner_username 
    FROM repositories r 
    JOIN users u ON r.owner_id = u.id 
    WHERE r.id = ?
");
$stmt->execute([$repo_id]);
$repo = $stmt->fetch();

if (!$repo) {
    die('Repository not found.');
}

// Check access permissions
if ($repo['visibility'] === 'private' && $repo['owner_id'] != $user_id) {
    die('Access denied to private repository.');
}

// Repository files directory
$repo_dir = __DIR__ . '/uploads/repos/repo_' . $repo_id;

// Check if repository directory exists
if (!is_dir($repo_dir)) {
    // Create directory if it doesn't exist
    mkdir($repo_dir, 0777, true);
}

// Create a ZIP archive of the repository
$zip_file = tempnam(sys_get_temp_dir(), 'repo') . '.zip';
$zip = new ZipArchive();

if ($zip->open($zip_file, ZipArchive::CREATE) === TRUE) {
    // Add files to the ZIP archive
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($repo_dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    
    foreach ($files as $file) {
        $filePath = $file->getRealPath();
        $relativePath = substr($filePath, strlen($repo_dir) + 1);
        
        if (!$file->isDir()) {
            $zip->addFile($filePath, $relativePath);
        } else {
            if ($relativePath !== false) {
                $zip->addEmptyDir($relativePath);
            }
        }
    }
    
    $zip->close();
    
    // Set headers for file download
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $repo['name'] . '.zip"');
    header('Content-Length: ' . filesize($zip_file));
    
    // Output the file
    readfile($zip_file);
    
    // Delete the temporary file
    unlink($zip_file);
    exit;
} else {
    die('Failed to create ZIP archive.');
}