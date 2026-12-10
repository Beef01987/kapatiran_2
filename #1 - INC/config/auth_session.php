<?php
declare(strict_types=1);

function khSecretKey(): string
{
    return getenv('APP_SECRET') ?: 'change-this-to-a-long-random-secret-key-in-vercel';
}

function setKapatiranCookie(int $userId): void
{
    $exp = time() + (86400 * 7); // 7 days
    $payload = $userId . '|' . $exp;
    $sig = hash_hmac('sha256', $payload, khSecretKey());
    $token = base64_encode($payload . '|' . $sig);

    setcookie('kh_auth', $token, [
        'expires'  => $exp,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clearKapatiranCookie(): void
{
    setcookie('kh_auth', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function getAuthenticatedUser(PDO $pdo): ?array
{
    $raw = $_COOKIE['kh_auth'] ?? '';
    if ($raw === '') {
        return null;
    }

    $decoded = base64_decode($raw, true);
    if (!$decoded || substr_count($decoded, '|') !== 2) {
        return null;
    }

    [$userIdStr, $expStr, $sig] = explode('|', $decoded, 3);
    if ((int)$expStr < time()) {
        return null;
    }

    $expected = hash_hmac('sha256', $userIdStr . '|' . $expStr, khSecretKey());
    if (!hash_equals($expected, $sig)) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, username, email, role, account_status, locale_congregation, district
         FROM users WHERE user_id = :id LIMIT 1'
    );
    $stmt->execute([':id' => (int)$userIdStr]);
    $user = $stmt->fetch();

    if (!$user || $user['account_status'] !== 'active') {
        return null;
    }

    return $user;
}

function requireRole(PDO $pdo, array $allowedRoles): array
{
    $user = getAuthenticatedUser($pdo);
    if (!$user) {
        http_response_code(401);
        echo json_encode(['message' => 'Please sign in first.']);
        exit;
    }
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        echo json_encode(['message' => 'You do not have permission to perform this action.']);
        exit;
    }
    return $user;
}
