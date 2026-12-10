<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

$raw = trim((string)($_GET['username'] ?? ''));
$clean = strtolower(preg_replace('/[^a-zA-Z0-9._]/', '', $raw));

if (strlen($clean) < 3 || strlen($clean) > 30) {
    echo json_encode([
        'available'   => false,
        'message'     => 'Username must be 3–30 characters (letters, numbers, dots, or underscores).',
        'suggestions' => [],
    ]);
    exit;
}

$stmt = $pdo->prepare('SELECT 1 FROM users WHERE LOWER(username) = :u LIMIT 1');
$stmt->execute([':u' => $clean]);
$exists = (bool)$stmt->fetchColumn();

if (!$exists) {
    echo json_encode([
        'available'   => true,
        'username'    => $clean,
        'message'     => '@' . $clean . ' is available!',
        'suggestions' => [],
    ]);
    exit;
}

// Generate candidate variations and verify against Supabase so none are already taken
$yearSuffix = date('y');
$candidates = [
    $clean . $yearSuffix,
    $clean . '_' . random_int(10, 99),
    $clean . '.ph',
    'ka_' . $clean,
    $clean . '_' . random_int(100, 999),
    $clean . '.inc',
];

$suggestions = [];
foreach ($candidates as $cand) {
    $cand = substr($cand, 0, 30);
    if ($cand === $clean || in_array($cand, $suggestions, true)) {
        continue;
    }
    $stmt->execute([':u' => $cand]);
    if (!$stmt->fetchColumn()) {
        $suggestions[] = $cand;
    }
    if (count($suggestions) >= 4) {
        break;
    }
}

echo json_encode([
    'available'   => false,
    'username'    => $clean,
    'message'     => '@' . $clean . ' is already taken. Try one of these available usernames:',
    'suggestions' => $suggestions,
]);