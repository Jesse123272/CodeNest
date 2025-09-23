<?php
// Database operations for repositories without any output

function getRepositoryById($pdo, $repo_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM repositories WHERE id = ?");
        $stmt->execute([$repo_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

function getUserRepositoryById($pdo, $repo_id, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM repositories WHERE id = ? AND owner_id = ?");
        $stmt->execute([$repo_id, $user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

function updateRepositoryTimestamp($pdo, $repo_id) {
    try {
        $stmt = $pdo->prepare("UPDATE repositories SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$repo_id]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}