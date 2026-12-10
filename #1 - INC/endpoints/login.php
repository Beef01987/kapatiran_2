<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$loginId  = strtolower(trim((string)($input['login_id'] ?? $input['email'] ?? '')));
$password = (string)($input['password'] ?? '');

$stmt = $pdo->prepare(
    'SELECT user_id, full_name, username, password_hash, role, account_status
     FROM users
     WHERE LOWER(username) = :id OR LOWER(email) = :id
     LIMIT 1'
);
$stmt->execute([':id' => $loginId]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['message' => 'Invalid username/email or password.']);
    exit;
}

if ($user['account_status'] === 'pending') {
    http_response_code(403);
    echo json_encode(['message' => 'Your account is awaiting office Admin verification.']);
    exit;
}

if ($user['account_status'] !== 'active') {
    http_response_code(403);
    echo json_encode(['message' => 'Your account is inactive or suspended.']);
    exit;
}

setKapatiranCookie((int)$user['user_id']);
echo json_encode([
    'message' => 'Welcome back, ' . $user['full_name'] . '!',
    'role'    => $user['role'],
]);