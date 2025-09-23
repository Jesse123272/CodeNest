<?php
// Prevent any output before JSON
ob_start();

require 'config.php';

if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    header('Location: /auth.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid request'];

try {
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $visibility = $_POST['visibility'] ?? 'public';
        if ($name === '') {
            $response['message'] = 'Repository name is required.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO repositories (owner_id, name, description, visibility) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $name, $description, $visibility]);
                $repo_id = $pdo->lastInsertId();
                // If README requested, create a README.md file in uploads/ or a repo-specific folder
                if (!empty($_POST['readme']) && $repo_id) {
                    $repoDir = __DIR__ . '/uploads/repos/repo_' . $repo_id;
                    if (!is_dir($repoDir)) {
                        mkdir($repoDir, 0777, true);
                    }
                    $readmePath = $repoDir . "/README.md";
                    file_put_contents($readmePath, "# $name\n\n$description\n\nRepository created on CodeNest.");
                }
                $response = ['success' => true, 'message' => 'Repository created successfully.'];
            } catch (PDOException $e) {
                $response['message'] = 'Error creating repository: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'edit') {
        $repo_id = intval($_POST['repo_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $visibility = $_POST['visibility'] ?? 'public';
        if ($repo_id && $name !== '') {
            try {
                $stmt = $pdo->prepare("UPDATE repositories SET name=?, description=?, visibility=? WHERE id=? AND owner_id=?");
                $stmt->execute([$name, $description, $visibility, $repo_id, $user_id]);
                $response = ['success' => true, 'message' => 'Repository updated successfully.'];
            } catch (PDOException $e) {
                $response['message'] = 'Error updating repository: ' . $e->getMessage();
            }
        } else {
            $response['message'] = 'Invalid data.';
        }
    } elseif ($action === 'delete') {
        $repo_id = intval($_POST['repo_id'] ?? 0);
        if ($repo_id) {
            try {
                $stmt = $pdo->prepare("DELETE FROM repositories WHERE id=? AND owner_id=?");
                $stmt->execute([$repo_id, $user_id]);
                $response = ['success' => true, 'message' => 'Repository deleted successfully.'];
            } catch (PDOException $e) {
                $response['message'] = 'Error deleting repository: ' . $e->getMessage();
            }
        } else {
            $response['message'] = 'Invalid repository.';
        }

    } elseif ($action === 'star' || $action === 'unstar') {
        // Star/unstar feature was removed. Return a clear response without calling deleted helpers.
        $response = ['success' => false, 'message' => 'Star/unstar feature has been removed.'];
        
    } elseif ($action === 'upload_file') {
        $repo_id = intval($_POST['repo_id'] ?? 0);
        
        if (!$repo_id) {
            $response['message'] = 'Repository ID is required.';
        } else {
            try {
                // Check if user owns the repository
                $stmt = $pdo->prepare("SELECT id, name, owner_id FROM repositories WHERE id = ?");
                $stmt->execute([$repo_id]);
                $repo = $stmt->fetch();
                
                if (!$repo || ($repo['owner_id'] != $user_id)) {
                    $response['message'] = 'Repository not found or access denied.';
                } else if (!isset($_FILES['file'])) {
                    $response['message'] = 'No file uploaded.';
                } else {
                    $file = $_FILES['file'];
                    
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $response['message'] = 'File upload error.';
                    } else {
                        // Create directory for this repository if it doesn't exist
                        $repo_dir = __DIR__ . '/uploads/repos/repo_' . $repo_id;
                        if (!is_dir($repo_dir)) {
                            mkdir($repo_dir, 0777, true);
                        }
                        
                        // Move uploaded file
                        $file_path = $repo_dir . '/' . basename($file['name']);
                        if (move_uploaded_file($file['tmp_name'], $file_path)) {
                            // Update repository timestamp
                            $stmt = $pdo->prepare("UPDATE repositories SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                            $stmt->execute([$repo_id]);
                            
                            // Record the file in database (optional)
                            $response = [
                                'success' => true, 
                                'message' => 'File uploaded successfully.',
                                'filename' => basename($file['name']),
                                'file_path' => $file_path
                            ];
                        } else {
                            $response['message'] = 'Failed to save file.';
                        }
                    }
                }
            } catch (PDOException $e) {
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
    }
} catch (Exception $e) {
    error_log("Server error: " . $e->getMessage());
    $response = ['success' => false, 'message' => 'Server error: ' . $e->getMessage()];
}

// Clear any previous output and send JSON response
ob_end_clean();
header('Content-Type: application/json');
echo json_encode($response);