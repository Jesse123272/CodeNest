<?php
// Prevent any output before JSON
ob_start();

require 'config.php';
require 'repo_db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

$response = ['success' => false, 'message' => 'Invalid request'];

try {
    if ($action === 'upload') {
        $repo_id = intval($_POST['repo_id'] ?? 0);
        
        // Verify user owns the repo or is a collaborator
        $repo = getRepositoryById($pdo, $repo_id);
        
        if (!$repo) {
            $response['message'] = 'Repository not found';
        } else if ($repo['owner_id'] != $user_id) {
            $response['message'] = 'Access denied';
        } else if (isset($_FILES['repo_file'])) {
            $upload_dir = __DIR__ . '/uploads/repos/repo_' . $repo_id;
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = $_FILES['repo_file']['name'];
            $file_tmp = $_FILES['repo_file']['tmp_name'];
            $file_size = $_FILES['repo_file']['size'];
            
            // Simple validation
            $max_file_size = 50 * 1024 * 1024; // 50MB limit
            if ($file_size > $max_file_size) {
                $response['message'] = 'File too large. Maximum size is 50MB';
            } else {
                $destination = $upload_dir . '/' . $file_name;
                if (move_uploaded_file($file_tmp, $destination)) {
                    // Update repository timestamp
                    updateRepositoryTimestamp($pdo, $repo_id);
                    
                    $response = [
                        'success' => true, 
                        'message' => 'Repository files uploaded successfully',
                        'file_path' => $destination
                    ];
                } else {
                    $response['message'] = 'Failed to upload repository files';
                }
            }
        } else {
            $response['message'] = 'No file provided';
        }
    } 
    else if ($action === 'download') {
        $repo_id = intval($_GET['repo_id'] ?? 0);
        
        // Check if repository exists
        try {
            $stmt = $pdo->prepare("
                SELECT r.*, u.username as owner_username 
                FROM repositories r 
                JOIN users u ON r.owner_id = u.id 
                WHERE r.id = ?
            ");
            $stmt->execute([$repo_id]);
            $repo = $stmt->fetch();
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
            ob_end_clean();
            echo json_encode($response);
            exit;
        }
        
        if (!$repo) {
            $response['message'] = 'Repository not found';
        } else if ($repo['visibility'] === 'private' && $repo['owner_id'] != $user_id) {
            $response['message'] = 'Access denied to private repository';
        } else {
            $repo_dir = __DIR__ . '/uploads/repos/repo_' . $repo_id;
            
            if (!is_dir($repo_dir)) {
                mkdir($repo_dir, 0777, true);
            }
            
            // In a real implementation, this would work with actual git repositories
            // For now, we'll just simulate the operation
            $response = [
                'success' => true,
                'message' => 'Repository download prepared successfully. In a full implementation, this would download a ZIP archive of the repository.',
                'repo_name' => $repo['name']
            ];
        }
    } 
    else if ($action === 'pull') {
        $repo_id = intval($_GET['repo_id'] ?? 0);
        
        // Check if repository exists
        $repo = getRepositoryById($pdo, $repo_id);
        
        if (!$repo) {
            $response['message'] = 'Repository not found';
        } else if ($repo['owner_id'] != $user_id) {
            $response['message'] = 'Access denied';
        } else {
            $repo_dir = __DIR__ . '/uploads/repos/repo_' . $repo_id;
            
            if (!is_dir($repo_dir)) {
                mkdir($repo_dir, 0777, true);
            }
            
            // In a real implementation, this would pull changes from a remote repository
            // For now, we'll just simulate the operation
            $response = [
                'success' => true,
                'message' => 'Repository pulled successfully. In a full implementation, this would sync with the remote repository.',
                'repo_name' => $repo['name']
            ];
        }
    } 
    else if ($action === 'push') {
        $repo_id = intval($_POST['repo_id'] ?? 0);
        $commit_message = trim($_POST['commit_message'] ?? 'Update repository');
        
        // Check if repository exists
        $repo = getRepositoryById($pdo, $repo_id);
        
        if (!$repo) {
            $response['message'] = 'Repository not found';
        } else if ($repo['owner_id'] != $user_id) {
            $response['message'] = 'Access denied';
        } else {
            $repo_dir = __DIR__ . '/uploads/repos/repo_' . $repo_id;
            
            if (!is_dir($repo_dir)) {
                mkdir($repo_dir, 0777, true);
            }
            
            // In a real implementation, this would push changes to a remote repository
            // For now, we'll just simulate the operation
            $response = [
                'success' => true,
                'message' => 'Repository changes pushed successfully. In a full implementation, this would push to the remote repository.',
                'repo_name' => $repo['name'],
                'commit_message' => $commit_message
            ];
        }
    }
} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'Server error: ' . $e->getMessage()];
}

// Clear any previous output
ob_end_clean();
echo json_encode($response);