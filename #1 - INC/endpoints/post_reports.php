<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit;
}

$userStmt = $pdo->prepare(
    'SELECT user_id, lokal_id, role, account_status
     FROM users
     WHERE user_id = :id LIMIT 1'
);
$userStmt->execute([':id' => (int)$_SESSION['user_id']]);
$currentUser = $userStmt->fetch();

if (!$currentUser or $currentUser['account_status'] !== 'verified') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Only verified members can report or moderate posts.']);
    exit;
}

$isMod = in_array($currentUser['role'], ['moderator', 'admin'], true);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$isMod) {
        echo json_encode(['status' => 'success', 'reports' => []]);
        exit;
    }

    if ($currentUser['role'] === 'admin') {
        $stmt = $pdo->query(
            "SELECT pr.report_id, pr.post_id, pr.reason, pr.created_at,
                    p.content, p.media_type,
                    author.full_name AS author_name,
                    l.lokal_name,
                    reporter.full_name AS reporter_name
             FROM post_reports pr
             JOIN posts p ON pr.post_id = p.post_id
             JOIN users author ON p.user_id = author.user_id
             JOIN lokals l ON author.lokal_id = l.lokal_id
             JOIN users reporter ON pr.reported_by = reporter.user_id
             WHERE pr.status = 'open' AND p.is_deleted = 0
             ORDER BY pr.created_at DESC
             LIMIT 30"
        );
        $reports = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT pr.report_id, pr.post_id, pr.reason, pr.created_at,
                    p.content, p.media_type,
                    author.full_name AS author_name,
                    l.lokal_name,
                    reporter.full_name AS reporter_name
             FROM post_reports pr
             JOIN posts p ON pr.post_id = p.post_id
             JOIN users author ON p.user_id = author.user_id
             JOIN lokals l ON author.lokal_id = l.lokal_id
             JOIN users reporter ON pr.reported_by = reporter.user_id
             WHERE pr.status = 'open' AND p.is_deleted = 0 AND author.lokal_id = :lokal_id
             ORDER BY pr.created_at DESC
             LIMIT 30"
        );
        $stmt->execute([':lokal_id' => (int)$currentUser['lokal_id']]);
        $reports = $stmt->fetchAll();
    }

    echo json_encode(['status' => 'success', 'reports' => $reports]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON payload.']);
        exit;
    }

    $action = $input['action'] ?? 'report';

    if ($action === 'report') {
        $postId = (int)($input['post_id'] ?? 0);
        $reason = trim($input['reason'] ?? 'Inappropriate content');

        if ($postId <= 0 or mb_strlen($reason) > 255) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Invalid report details.']);
            exit;
        }

        $checkStmt = $pdo->prepare('SELECT post_id FROM posts WHERE post_id = :pid AND is_deleted = 0 LIMIT 1');
        $checkStmt->execute([':pid' => $postId]);
        if (!$checkStmt->fetch()) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Post not found or already removed.']);
            exit;
        }

        try {
            $ins = $pdo->prepare('INSERT INTO post_reports (post_id, reported_by, reason) VALUES (:pid, :uid, :reason)');
            $ins->execute([
                ':pid' => $postId,
                ':uid' => (int)$currentUser['user_id'],
                ':reason' => $reason !== '' ? $reason : 'Inappropriate content'
            ]);
            http_response_code(201);
            echo json_encode(['status' => 'success', 'message' => 'Post reported to Lokal Moderators.']);
        } catch (PDOException $e) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'You have already reported this post.']);
        }
        exit;
    }

    if ($action === 'delete_post') {
        if (!$isMod) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Moderator privileges required.']);
            exit;
        }

        $postId = (int)($input['post_id'] ?? 0);
        if ($postId <= 0) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Invalid post ID.']);
            exit;
        }

        $delPost = $pdo->prepare('UPDATE posts SET is_deleted = 1 WHERE post_id = :pid');
        $delPost->execute([':pid' => $postId]);

        $resRep = $pdo->prepare("UPDATE post_reports SET status = 'resolved' WHERE post_id = :pid");
        $resRep->execute([':pid' => $postId]);

        echo json_encode(['status' => 'success', 'message' => 'Post removed and associated reports resolved.']);
        exit;
    }

    if ($action === 'dismiss_report') {
        if (!$isMod) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Moderator privileges required.']);
            exit;
        }

        $reportId = (int)($input['report_id'] ?? 0);
        if ($reportId <= 0) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Invalid report ID.']);
            exit;
        }

        $disStmt = $pdo->prepare("UPDATE post_reports SET status = 'resolved' WHERE report_id = :rid");
        $disStmt->execute([':rid' => $reportId]);

        echo json_encode(['status' => 'success', 'message' => 'Post report dismissed.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
// END OF FILE: api/post_reports.php