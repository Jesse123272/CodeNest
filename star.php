<?php
require 'config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	header('Content-Type: application/json');
	echo json_encode(['success' => false, 'message' => 'Method not allowed']);
	exit;
}

// Verify user is logged in
if (empty($_SESSION['user_id'])) {
	http_response_code(403);
	header('Content-Type: application/json');
	echo json_encode(['success' => false, 'message' => 'Authentication required']);
	exit;
}

$user_id = $_SESSION['user_id'];
$repo_id = $_POST['repo_id'] ?? null;
$action = $_POST['action'] ?? null; // expected 'star' or 'unstar'
$csrf = $_POST['csrf_token'] ?? null;

header('Content-Type: application/json');

if (!$repo_id || !in_array($action, ['star', 'unstar'])) {
	http_response_code(400);
	echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
	exit;
}

if (!verify_csrf_token($csrf)) {
	http_response_code(403);
	echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
	exit;
}

try {
	// Detect which column name the stars table uses for the repo id
	$starCols = $pdo->query("SHOW COLUMNS FROM stars")->fetchAll(PDO::FETCH_COLUMN, 0);
	if (in_array('repository_id', $starCols)) {
		$repoCol = 'repository_id';
	} elseif (in_array('repo_id', $starCols)) {
		$repoCol = 'repo_id';
	} else {
		// fallback to repo_id
		$repoCol = 'repo_id';
	}

	// helper SQL fragments
	$insertSql = "INSERT IGNORE INTO stars (user_id, $repoCol) VALUES (?, ?)";
	$deleteSql = "DELETE FROM stars WHERE user_id = ? AND $repoCol = ?";
	$selectSql = "SELECT id FROM stars WHERE user_id = ? AND $repoCol = ?";
	$countSql = "SELECT stars_count FROM repositories WHERE id = ?";

	// Use transaction to keep stars_count and stars table consistent
	$pdo->beginTransaction();

	if ($action === 'star') {
		// Insert ignore ensures duplicate stars are not added
		$stmt = $pdo->prepare($insertSql);
		$stmt->execute([$user_id, $repo_id]);

		// If a row was inserted, increment count
		if ($stmt->rowCount() > 0) {
			$stmt2 = $pdo->prepare("UPDATE repositories SET stars_count = stars_count + 1 WHERE id = ?");
			$stmt2->execute([$repo_id]);
		}
	} else {
		// Unstar
		$stmt = $pdo->prepare($deleteSql);
		$stmt->execute([$user_id, $repo_id]);

		if ($stmt->rowCount() > 0) {
			$stmt2 = $pdo->prepare("UPDATE repositories SET stars_count = GREATEST(0, stars_count - 1) WHERE id = ?");
			$stmt2->execute([$repo_id]);
		}
	}

	// Get updated stars_count and whether user has starred
	$stmt = $pdo->prepare($countSql);
	$stmt->execute([$repo_id]);
	$repo = $stmt->fetch();

	$stmt = $pdo->prepare($selectSql);
	$stmt->execute([$user_id, $repo_id]);
	$is_starred = $stmt->fetch() ? true : false;

	$pdo->commit();

	echo json_encode([
		'success' => true,
		'starred' => $is_starred,
		'stars_count' => $repo['stars_count'] ?? 0
	]);
	exit;
} catch (PDOException $e) {
	if ($pdo->inTransaction()) $pdo->rollBack();
	http_response_code(500);
	echo json_encode(['success' => false, 'message' => 'Database error']);
	exit;
}


