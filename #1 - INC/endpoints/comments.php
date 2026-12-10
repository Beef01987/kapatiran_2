<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

if (!isset($_SESSION['user_id']) || ($_SESSION['account_status'] ?? '') !== 'verified') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Only verified members can comment on posts.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$postId = (int)($input['post_id'] ?? 0);
$commentText = trim($input['comment_text'] ?? '');

if ($postId <= 0 || $commentText === '' || mb_strlen($commentText) > 500) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Comment must be between 1 and 500 characters.']);
    exit;
}

$stmt = $pdo->prepare('INSERT INTO post_comments (post_id, user_id, comment_text) VALUES (:post_id, :user_id, :comment_text)');
$stmt->execute([
    ':post_id' => $postId,
    ':user_id' => (int)$_SESSION['user_id'],
    ':comment_text' => $commentText
]);

http_response_code(201);
echo json_encode(['status' => 'success', 'message' => 'Comment posted.']);