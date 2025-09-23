<?php
require 'config.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS followers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        follower_id INT NOT NULL,
        following_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_follow (follower_id, following_id)
    )";
    
    $pdo->exec($sql);
    echo "Followers table created successfully.";
} catch (PDOException $e) {
    echo "Error creating followers table: " . $e->getMessage();
}
?>