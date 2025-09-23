<?php
// Web-run version of the star/unstar DB test. Intended for local dev only.
// Usage: Start dev server and visit http://localhost:8888/tests/run_test_web.php
// This script performs the same steps as tests/test_star.php and prints results as HTML.

require_once __DIR__ . '/../config.php';

header('Content-Type: text/html; charset=utf-8');

echo '<!doctype html><html><head><meta charset="utf-8"><title>Star Test (web)</title></head><body><pre>';

$username = 'test_star_user_web';
$email = 'test_star_user_web@example.com';

try {
    // Print table schema diagnostics to debug why INSERT may be failing
    try {
        $sc = $pdo->query("SHOW CREATE TABLE stars")->fetch(PDO::FETCH_ASSOC);
        if ($sc) {
            echo "\n--- stars table create ---\n" . htmlspecialchars($sc['Create Table']) . "\n\n";
        }
    } catch (Exception $ex) {
        echo "Could not read stars table schema: " . htmlspecialchars($ex->getMessage()) . "\n";
    }
    try {
        $sc2 = $pdo->query("SHOW CREATE TABLE repositories")->fetch(PDO::FETCH_ASSOC);
        if ($sc2) {
            echo "\n--- repositories table create ---\n" . htmlspecialchars($sc2['Create Table']) . "\n\n";
        }
    } catch (Exception $ex) {
        echo "Could not read repositories table schema: " . htmlspecialchars($ex->getMessage()) . "\n";
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user) {
        $user_id = $user['id'];
        echo "Found existing user id={$user_id}\n";
    } else {
        // Detect password column name
        $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN, 0);
        if (in_array('password_hash', $cols)) {
            $pwdCol = 'password_hash';
        } elseif (in_array('password', $cols)) {
            $pwdCol = 'password';
        } else {
            $pwdCol = null;
        }

        if ($pwdCol) {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, $pwdCol, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$username, $email, password_hash('password', PASSWORD_DEFAULT)]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (username, email, created_at) VALUES (?, ?, NOW())');
            $stmt->execute([$username, $email]);
        }
        $user_id = $pdo->lastInsertId();
        echo "Created test user id={$user_id}\n";
    }

    $repoName = 'test_star_repo_web';
    $stmt = $pdo->prepare('SELECT id FROM repositories WHERE name = ? AND owner_id = ?');
    $stmt->execute([$repoName, $user_id]);
    $repo = $stmt->fetch();
    if ($repo) {
        $repo_id = $repo['id'];
        echo "Found existing repo id={$repo_id}\n";
    } else {
        $stmt = $pdo->prepare('INSERT INTO repositories (owner_id, name, description, visibility, created_at, updated_at, stars_count) VALUES (?, ?, ?, ?, NOW(), NOW(), 0)');
        $stmt->execute([$user_id, $repoName, 'Repository for star tests (web)', 'public']);
        $repo_id = $pdo->lastInsertId();
        echo "Created test repo id={$repo_id}\n";
    }

    $pdo->commit();

    // Detect stars table repo column and clean previous state
    $starCols = $pdo->query("SHOW COLUMNS FROM stars")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (in_array('repository_id', $starCols)) {
        $starRepoCol = 'repository_id';
    } elseif (in_array('repo_id', $starCols)) {
        $starRepoCol = 'repo_id';
    } else {
        $starRepoCol = 'repo_id';
    }

    $del = $pdo->prepare("DELETE FROM stars WHERE user_id = ? AND $starRepoCol = ?");
    $del->execute([$user_id, $repo_id]);
    $stmt = $pdo->prepare("UPDATE repositories SET stars_count = (SELECT COUNT(*) FROM stars WHERE $starRepoCol = repositories.id) WHERE id = ?");
    $stmt->execute([$repo_id]);

    $stmt = $pdo->prepare('SELECT stars_count FROM repositories WHERE id = ?');
    $stmt->execute([$repo_id]);
    $before = $stmt->fetchColumn();
    echo "Initial stars_count = {$before}\n";

    // Star
    $pdo->beginTransaction();
    $ins = $pdo->prepare("INSERT IGNORE INTO stars (user_id, $starRepoCol) VALUES (?, ?)");
    $ins->execute([$user_id, $repo_id]);
    if ($ins->rowCount() > 0) {
        $stmt2 = $pdo->prepare('UPDATE repositories SET stars_count = stars_count + 1 WHERE id = ?');
        $stmt2->execute([$repo_id]);
    }
    $pdo->commit();

    // Diagnostic: how many rows exist in stars for this user/repo?
    $diag = $pdo->prepare("SELECT COUNT(*) FROM stars WHERE user_id = ? AND $starRepoCol = ?");
    $diag->execute([$user_id, $repo_id]);
    $stars_rows = $diag->fetchColumn();
    echo "Stars table rows for this user/repo: {$stars_rows}\n";

    $stmt2 = $pdo->prepare('SELECT stars_count FROM repositories WHERE id = ?');
    $stmt2->execute([$repo_id]);
    $after_star = $stmt2->fetchColumn();
    echo "After star, stars_count = {$after_star}\n";

    // Unstar
    $pdo->beginTransaction();
    $del2 = $pdo->prepare("DELETE FROM stars WHERE user_id = ? AND $starRepoCol = ?");
    $del2->execute([$user_id, $repo_id]);
    if ($del2->rowCount() > 0) {
        $stmt2 = $pdo->prepare('UPDATE repositories SET stars_count = GREATEST(0, stars_count - 1) WHERE id = ?');
        $stmt2->execute([$repo_id]);
    }

    $pdo->commit();

    // Diagnostic: rows in stars after unstar
    $diag->execute([$user_id, $repo_id]);
    $stars_rows_after = $diag->fetchColumn();
    echo "Stars table rows after unstar for this user/repo: {$stars_rows_after}\n";

    $stmt = $pdo->prepare('SELECT stars_count FROM repositories WHERE id = ?');
    $stmt->execute([$repo_id]);
    $after_unstar = $stmt->fetchColumn();
    echo "After unstar, stars_count = {$after_unstar}\n";

    echo "\nTest completed.";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . htmlspecialchars($e->getMessage());
}

echo '</pre></body></html>';
