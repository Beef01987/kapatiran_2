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

$userStmt =$pdo->prepare(
    'SELECT u.user_id, u.lokal_id, l.district_id, u.cfo_group, u.role, u.account_status
     FROM users u
     JOIN lokals l ON u.lokal_id = l.lokal_id
     WHERE u.user_id = :id LIMIT 1'
);
$userStmt->execute([':id' => (int)$_SESSION['user_id']]);
$currentUser =$userStmt->fetch();

if (!$currentUser or$currentUser['account_status'] !== 'verified') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Only verified members can access chat rooms.']);
    exit;
}

function containsProfanity(string $text): bool {$blocked = ['putangina', 'gago', 'tarantado', 'ulol', 'bobo', 'fuck', 'shit'];
    $lower = mb_strtolower($text);
    foreach ($blocked as$word) {
        if (str_contains($lower,$word)) {
            return true;
        }
    }
    return false;
}

function canAccessRoom(array $user, array$room): bool {
    if ($user['role'] === 'admin') {
        return true;
    }
    if ($room['room_type'] === 'lokal') {
        return (int)$room['lokal_id'] === (int)$user['lokal_id'];
    }
    if ($room['room_type'] === 'district') {
        return (int)$room['district_id'] === (int)$user['district_id'];
    }
    if ($room['room_type'] === 'cfo') {
        return ($user['role'] === 'moderator' or $room['cfo_group'] ===$user['cfo_group']);
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $roomId = (int)($_GET['room_id'] ?? 0);
    $afterId = max(0, (int)($_GET['after_id'] ?? 0));

    $roomStmt =$pdo->prepare('SELECT * FROM chat_rooms WHERE room_id = :id LIMIT 1');
    $roomStmt->execute([':id' =>$roomId]);
    $room =$roomStmt->fetch();

    if (!$room or !canAccessRoom($currentUser,$room)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'You do not have access to this chat room.']);
        exit;
    }

    $msgStmt = $pdo->prepare( 'SELECT m.message_id, m.user_id, m.message_text, m.created_at, u.full_name, u.role, u.cfo_group, l.lokal_name FROM chat_messages m JOIN users u ON m.user_id = u.user_id JOIN lokals l ON u.lokal_id = l.lokal_id WHERE m.room_id = :room_id AND m.message_id > :after_id AND m.is_deleted = 0 ORDER BY m.message_id ASC LIMIT 100' );$msgStmt->execute([':room_id' => $roomId, ':after_id' =>$afterId]);
    $messages =$msgStmt->fetchAll();

    $delStmt =$pdo->prepare('SELECT message_id FROM chat_messages WHERE room_id = :room_id AND is_deleted = 1');
    $delStmt->execute([':room_id' =>$roomId]);
    $deletedIds =$delStmt->fetchAll(PDO::FETCH_COLUMN);

    $reports = [];
    if (in_array($currentUser['role'], ['moderator', 'admin'], true)) {
        $repQuery =$pdo->query(
            "SELECT cr.report_id, cr.message_id, cr.reason, cr.created_at,
                    m.message_text, r.room_name,
                    sender.full_name AS sender_name,
                    reporter.full_name AS reporter_name
             FROM chat_reports cr
             JOIN chat_messages m ON cr.message_id = m.message_id
             JOIN chat_rooms r ON m.room_id = r.room_id
             JOIN users sender ON m.user_id = sender.user_id
             JOIN users reporter ON cr.reported_by = reporter.user_id
             WHERE cr.status = 'open' AND m.is_deleted = 0
             ORDER BY cr.created_at DESC
             LIMIT 30"
        );
        $reports =$repQuery->fetchAll();
    }

    echo json_encode([
        'status' => 'success',
        'messages' => $messages,
        'deleted_ids' => array_map('intval', $deletedIds),
        'reports' => $reports
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {$input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON payload.']);
        exit;
    }

    $action =$input['action'] ?? 'send';

    if ($action === 'send') {
        $roomId = (int)($input['room_id'] ?? 0);
        $text = trim($input['message_text'] ?? '');

        $roomStmt =$pdo->prepare('SELECT * FROM chat_rooms WHERE room_id = :id LIMIT 1');
        $roomStmt->execute([':id' =>$roomId]);
        $room =$roomStmt->fetch();

        if (!$room or !canAccessRoom($currentUser,$room)) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Access denied for this channel.']);
            exit;
        }

        if ($text === '' or mb_strlen($text) > 1000) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Message must be between 1 and 1,000 characters.']);
            exit;
        }

        if (containsProfanity($text)) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Message blocked by profanity filter.']);
            exit;
        }

        $ins = $pdo->prepare('INSERT INTO chat_messages (room_id, user_id, message_text) VALUES (:room_id, :user_id, :text)');$ins->execute([
            ':room_id' => $roomId,
            ':user_id' => (int)$currentUser['user_id'],
            ':text' => $text
        ]);

        http_response_code(201);
        echo json_encode(['status' => 'success', 'message' => 'Sent.']);
        exit;
    }

    if ($action === 'report') {
        $messageId = (int)($input['message_id'] ?? 0);
        $reason = trim($input['reason'] ?? 'Inappropriate content');

        if ($messageId <= 0 or mb_strlen($reason) > 255) {
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Invalid report details.']);
            exit;
        }

        $checkStmt =$pdo->prepare(
            'SELECT r.* FROM chat_messages m
             JOIN chat_rooms r ON m.room_id = r.room_id
             WHERE m.message_id = :mid AND m.is_deleted = 0 LIMIT 1'
        );
        $checkStmt->execute([':mid' =>$messageId]);
        $room =$checkStmt->fetch();

        if (!$room or !canAccessRoom($currentUser,$room)) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Message not found.']);
            exit;
        }

        try {
            $repStmt = $pdo->prepare('INSERT INTO chat_reports (message_id, reported_by, reason) VALUES (:mid, :uid, :reason)');$repStmt->execute([
                ':mid' => $messageId,
                ':uid' => (int)$currentUser['user_id'],
                ':reason' => $reason
            ]);
            http_response_code(201);
            echo json_encode(['status' => 'success', 'message' => 'Message reported to Lokal Moderators.']);
        } catch (PDOException $e) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'You have already reported this message.']);
        }
        exit;
    }

    if ($action === 'delete') {
        if (!in_array($currentUser['role'], ['moderator', 'admin'], true)) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Moderator privileges required.']);
            exit;
        }

        $messageId = (int)($input['message_id'] ?? 0);
        $delMsg =$pdo->prepare('UPDATE chat_messages SET is_deleted = 1 WHERE message_id = :mid');
        $delMsg->execute([':mid' =>$messageId]);

        $resRep =$pdo->prepare("UPDATE chat_reports SET status = 'resolved' WHERE message_id = :mid");
        $resRep->execute([':mid' =>$messageId]);

        echo json_encode(['status' => 'success', 'message' => 'Message removed and report resolved.']);
        exit;
    }

    if ($action === 'dismiss_report') {
        if (!in_array($currentUser['role'], ['moderator', 'admin'], true)) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Moderator privileges required.']);
            exit;
        }

        $reportId = (int)($input['report_id'] ?? 0);
        $disStmt =$pdo->prepare("UPDATE chat_reports SET status = 'resolved' WHERE report_id = :rid");
        $disStmt->execute([':rid' =>$reportId]);

        echo json_encode(['status' => 'success', 'message' => 'Report dismissed.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
// END OF FILE: api/chat.php