<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['message' => 'Authentication required.']);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT user_id, lokal_id, role, account_status
     FROM users
     WHERE user_id = :id LIMIT 1'
);
$stmt->execute([':id' => (int)$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if (!$currentUser || $currentUser['account_status'] !== 'verified' || !in_array($currentUser['role'], ['moderator', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['message' => 'Moderator privileges required.']);
    exit;
}

$isAdmin = ($currentUser['role'] === 'admin');
$modLokalId = (int)$currentUser['lokal_id'];

function pickUsersEnumValue(PDO $pdo, string $column, array $preferred, string $fallback): string
{
    $col = $pdo->query("SHOW COLUMNS FROM users LIKE '{$column}'")->fetch();
    $colType = (string)($col['Type'] ?? '');
    if (preg_match("/^enum\((.*)\)$/i", $colType, $m)) {
        preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $m[1], $vals);
        $allowed = array_map(static fn(string $v): string => stripslashes($v), $vals[1]);
        foreach ($preferred as $candidate) {
            if (in_array($candidate, $allowed, true)) {
                return $candidate;
            }
        }
        return $allowed[0] ?? $fallback;
    }
    return $fallback;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $scope = ($_GET['scope'] ?? 'lokal') === 'all' ? 'all' : 'lokal';

    if ($isAdmin || $scope === 'all') {
        $q = $pdo->query(
            "SELECT u.user_id, u.full_name, u.email, u.role, u.account_status, u.cfo_group, u.purok, u.grupo,
                    DATE_FORMAT(u.created_at, '%b %d, %Y %h:%i %p') AS created_at,
                    l.lokal_name
             FROM users u
             JOIN lokals l ON u.lokal_id = l.lokal_id
             ORDER BY CASE WHEN u.account_status NOT IN ('verified', 'suspended') THEN 0
                           WHEN u.account_status = 'verified' THEN 1
                           ELSE 2 END,
                      u.created_at DESC, u.user_id DESC"
        );
        $members = $q->fetchAll();
    } else {
        $q = $pdo->prepare(
            "SELECT u.user_id, u.full_name, u.email, u.role, u.account_status, u.cfo_group, u.purok, u.grupo,
                    DATE_FORMAT(u.created_at, '%b %d, %Y %h:%i %p') AS created_at,
                    l.lokal_name
             FROM users u
             JOIN lokals l ON u.lokal_id = l.lokal_id
             WHERE u.lokal_id = :lid
             ORDER BY CASE WHEN u.account_status NOT IN ('verified', 'suspended') THEN 0
                           WHEN u.account_status = 'verified' THEN 1
                           ELSE 2 END,
                      u.created_at DESC, u.user_id DESC"
        );
        $q->execute([':lid' => $modLokalId]);
        $members = $q->fetchAll();
    }

    foreach ($members as &$m) {
        if (!in_array($m['account_status'], ['verified', 'suspended'], true)) {
            $m['account_status'] = 'pending';
        }
    }
    unset($m);

    echo json_encode(['members' => $members]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $targetId = (int)($input['user_id'] ?? 0);
    $action   = (string)($input['action'] ?? '');

    if ($targetId <= 0 || !in_array($action, ['approve', 'suspend'], true)) {
        http_response_code(422);
        echo json_encode(['message' => 'Invalid member update request.']);
        exit;
    }

    if ($targetId === (int)$currentUser['user_id']) {
        http_response_code(422);
        echo json_encode(['message' => 'You cannot modify your own account status.']);
        exit;
    }

    $newStatus = ($action === 'approve')
        ? pickUsersEnumValue($pdo, 'account_status', ['verified', 'active', 'approved'], 'verified')
        : pickUsersEnumValue($pdo, 'account_status', ['suspended', 'banned', 'inactive'], 'suspended');

    $upd = $pdo->prepare('UPDATE users SET account_status = :status WHERE user_id = :uid');
    $upd->execute([':status' => $newStatus, ':uid' => $targetId]);

    if ($upd->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['message' => 'Member not found or status unchanged.']);
        exit;
    }

    echo json_encode([
        'message' => $action === 'approve'
            ? 'Member approved! They can now post and join fellowship chat rooms.'
            : 'Member account suspended.'
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['message' => 'Method not allowed.']);
// END OF FILE: api/moderator.php