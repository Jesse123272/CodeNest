<?php
// Simple DB-level test harness for star/unstar behavior.
// Usage: php tests/test_star.php
// It will ensure a test user and repository exist, then perform a star and an unstar
// against the DB (using the same SQL logic as the application) and print the
// repository's stars_count before/after.

require_once __DIR__ . '/../config.php';

echo "Running star helper tests...\n";

$username = 'test_star_user';
$email = 'test_star_user@example.com';

try {
    // Ensure test user exists
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user) {
        $user_id = $user['id'];
        echo "Found existing user id={$user_id}\n";
    } else {
        // Detect password column name (some schemas use 'password_hash')
        $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN, 0);
        if (in_array('password_hash', $cols)) {
            $pwdCol = 'password_hash';
        } elseif (in_array('password', $cols)) {
            $pwdCol = 'password';
        } else {
            $pwdCol = null; // fallback
        }

        if ($pwdCol) {
            $sql = "INSERT INTO users (username, email, $pwdCol, created_at) VALUES (?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username, $email, password_hash('password', PASSWORD_DEFAULT)]);
        } else {
            // No password column discovered, insert minimal fields
            $stmt = $pdo->prepare('INSERT INTO users (username, email, created_at) VALUES (?, ?, NOW())');
            $stmt->execute([$username, $email]);
        }
        $user_id = $pdo->lastInsertId();
        echo "Created test user id={$user_id}\n";
    }

    // Ensure test repository exists (owned by test user)
    $repoName = 'test_star_repo';
    $stmt = $pdo->prepare('SELECT id FROM repositories WHERE name = ? AND owner_id = ?');
    $stmt->execute([$repoName, $user_id]);
    $repo = $stmt->fetch();
    if ($repo) {
        $repo_id = $repo['id'];
        echo "Found existing repo id={$repo_id}\n";
    } else {
        $stmt = $pdo->prepare('INSERT INTO repositories (owner_id, name, description, visibility, created_at, updated_at, stars_count) VALUES (?, ?, ?, ?, NOW(), NOW(), 0)');
        $stmt->execute([$user_id, $repoName, 'Repository for star tests', 'public']);
        $repo_id = $pdo->lastInsertId();
        echo "Created test repo id={$repo_id}\n";
    }

    $pdo->commit();

    // Detect stars table column name for repo id (repository_id or repo_id)
    $starCols = $pdo->query("SHOW COLUMNS FROM stars")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (in_array('repository_id', $starCols)) {
        $starRepoCol = 'repository_id';
    } elseif (in_array('repo_id', $starCols)) {
        $starRepoCol = 'repo_id';
    } else {
        $starRepoCol = 'repository_id';
    }

    // Helper functions for star/unstar (inline to keep test self-contained)
    function db_star(PDO $pdo, $user_id, $repo_id) {
        $pdo->beginTransaction();
        try {
            global $starRepoCol;
            $sql = "INSERT IGNORE INTO stars (user_id, $starRepoCol) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $repo_id]);
            if ($stmt->rowCount() > 0) {
                $stmt2 = $pdo->prepare('UPDATE repositories SET stars_count = stars_count + 1 WHERE id = ?');
                $stmt2->execute([$repo_id]);
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    function db_unstar(PDO $pdo, $user_id, $repo_id) {
        $pdo->beginTransaction();
        try {
            global $starRepoCol;
            $sql = "DELETE FROM stars WHERE user_id = ? AND $starRepoCol = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $repo_id]);
            if ($stmt->rowCount() > 0) {
                $stmt2 = $pdo->prepare('UPDATE repositories SET stars_count = GREATEST(0, stars_count - 1) WHERE id = ?');
                $stmt2->execute([$repo_id]);
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    // Clean any previous state for deterministic test
    $stmt = $pdo->prepare("DELETE FROM stars WHERE user_id = ? AND $starRepoCol = ?");
    $stmt->execute([$user_id, $repo_id]);
    $stmt = $pdo->prepare("UPDATE repositories SET stars_count = (SELECT COUNT(*) FROM stars WHERE $starRepoCol = repositories.id) WHERE id = ?");
    $stmt->execute([$repo_id]);

    // Read initial count
    $stmt = $pdo->prepare('SELECT stars_count FROM repositories WHERE id = ?');
    $stmt->execute([$repo_id]);
    $before = $stmt->fetchColumn();
    echo "Initial stars_count = {$before}\n";

    // Star
    db_star($pdo, $user_id, $repo_id);
    $stmt2 = $pdo->prepare('SELECT stars_count FROM repositories WHERE id = ?');
    $stmt2->execute([$repo_id]);
    $after_star = $stmt2->fetchColumn();
    echo "After star, stars_count = {$after_star}\n";

    // Unstar
    db_unstar($pdo, $user_id, $repo_id);
    $stmt2->execute([$repo_id]);
    $after_unstar = $stmt2->fetchColumn();
    echo "After unstar, stars_count = {$after_unstar}\n";

    echo "Test completed.\n";

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Database error: " . $e->getMessage() . "\n";
    exit(1);
}
