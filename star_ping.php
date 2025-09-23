<?php
// Lightweight debug endpoint for AJAX connectivity checks
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = [];
if ($method === 'POST') {
    // read POST body (form or raw)
    if (!empty($_POST)) {
        $body = $_POST;
    } else {
        $raw = file_get_contents('php://input');
        $body = $raw ? ['raw' => $raw] : [];
    }
}

// Append a debug line to star_ping.log
try {
    $line = date('c') . ' | ' . $method . ' | ' . json_encode($body) . PHP_EOL;
    file_put_contents(__DIR__ . '/star_ping.log', $line, FILE_APPEND | LOCK_EX);
} catch (Exception $e) {
    // ignore
}

echo json_encode([
    'success' => true,
    'method' => $method,
    'received' => $body,
    'session_user_id' => isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
    'csrf_token' => isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : null,
]);

exit;
