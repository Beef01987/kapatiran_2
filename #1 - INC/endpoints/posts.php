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

$userStmt = $pdo->prepare('SELECT user_id, lokal_id, role, account_status FROM users WHERE user_id = :id LIMIT 1');
$userStmt->execute([':id' => (int)$_SESSION['user_id']]);
$user = $userStmt->fetch();

if (!$user) {
    http_response_code(401);
    echo json_encode(['message' => 'User session invalid.']);
    exit;
}

$userId = (int)$user['user_id'];
$lokalId = (int)$user['lokal_id'];
$isVerified = ($user['account_status'] === 'verified');
$isMod = ($isVerified && in_array($user['role'], ['moderator', 'admin'], true));

function containsProfanity(string $text): bool
{
    $blocked = ['putangina', 'gago', 'tarantado', 'ulol', 'bobo', 'fuck', 'shit'];
    $lower = mb_strtolower($text);
    foreach ($blocked as $word) {
        if (str_contains($lower, $word)) {
            return true;
        }
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $filter = $_GET['filter'] ?? 'all';

    $where = 'WHERE p.is_deleted = 0';
    if ($filter === 'announcements') {
        $where .= " AND p.post_type = 'announcement'";
    } elseif ($filter === 'media') {
        $where .= " AND (p.post_type = 'media' OR EXISTS (SELECT 1 FROM post_media pm WHERE pm.post_id = p.post_id) OR (p.media_path IS NOT NULL AND p.media_path <> ''))";
    }

    $sql = "SELECT p.post_id, p.user_id, p.content, p.post_type, p.is_pinned,
                   p.media_type, p.media_path,
                   DATE_FORMAT(p.created_at, '%b %d, %Y %h:%i %p') AS created_at,
                   u.full_name, u.cfo_group, l.lokal_name
            FROM posts p
            JOIN users u ON p.user_id = u.user_id
            JOIN lokals l ON p.lokal_id = l.lokal_id
            $where
            ORDER BY p.is_pinned DESC, p.created_at DESC, p.post_id DESC
            LIMIT 40";

    $posts = $pdo->query($sql)->fetchAll();

    if ($posts) {
        $postIds = array_map(static fn(array $row): int => (int)$row['post_id'], $posts);
        $placeholders = implode(',', array_fill(0, count($postIds), '?'));

        $mediaStmt = $pdo->prepare(
            "SELECT media_id, post_id, media_type, media_path, sort_order
             FROM post_media
             WHERE post_id IN ($placeholders)
             ORDER BY sort_order ASC, media_id ASC"
        );
        $mediaStmt->execute($postIds);
        $mediaByPost = [];
        foreach ($mediaStmt->fetchAll() as $m) {
            $mediaByPost[(int)$m['post_id']][] = [
                'media_id'   => (int)$m['media_id'],
                'media_type' => $m['media_type'],
                'media_path' => $m['media_path'],
            ];
        }

        $hasPostComments = $pdo->query("SHOW TABLES LIKE 'post_comments'")->fetch();
        $commentTable = $hasPostComments ? 'post_comments' : 'comments';

        $commentStmt = $pdo->prepare(
            "SELECT c.comment_id, c.post_id, c.comment_text, u.full_name
             FROM {$commentTable} c
             JOIN users u ON c.user_id = u.user_id
             WHERE c.post_id IN ($placeholders)
             ORDER BY c.created_at ASC, c.comment_id ASC"
        );
        $commentStmt->execute($postIds);
        $commentsByPost = [];
        foreach ($commentStmt->fetchAll() as $c) {
            $commentsByPost[(int)$c['post_id']][] = $c;
        }

        foreach ($posts as &$post) {
            $pid = (int)$post['post_id'];
            if (!empty($mediaByPost[$pid])) {
                $post['media_items'] = $mediaByPost[$pid];
            } elseif (!empty($post['media_path']) && in_array($post['media_type'], ['image', 'video'], true)) {
                $post['media_items'] = [[
                    'media_id'   => 0,
                    'media_type' => $post['media_type'],
                    'media_path' => $post['media_path'],
                ]];
            } else {
                $post['media_items'] = [];
            }
            $post['comments'] = $commentsByPost[$pid] ?? [];
        }
        unset($post);
    }

    echo json_encode(['posts' => $posts]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isVerified) {
        http_response_code(403);
        echo json_encode(['message' => 'Only verified members can publish posts.']);
        exit;
    }

    $content = trim((string)($_POST['content'] ?? ''));
    if ($content === '' || mb_strlen($content) > 2000) {
        http_response_code(422);
        echo json_encode(['message' => 'Post content must be between 1 and 2,000 characters.']);
        exit;
    }

    if (containsProfanity($content)) {
        http_response_code(422);
        echo json_encode(['message' => 'Post blocked by profanity filter.']);
        exit;
    }

    $requestedType = (string)($_POST['post_type'] ?? '');
    $isPinned = ($isMod && ($_POST['is_pinned'] ?? '0') === '1') ? 1 : 0;

    $uploadedFiles = [];
    if (isset($_FILES['media'])) {
        if (is_array($_FILES['media']['name'])) {
            $count = count($_FILES['media']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['media']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $uploadedFiles[] = [
                    'name'     => $_FILES['media']['name'][$i],
                    'type'     => $_FILES['media']['type'][$i],
                    'tmp_name' => $_FILES['media']['tmp_name'][$i],
                    'error'    => $_FILES['media']['error'][$i],
                    'size'     => $_FILES['media']['size'][$i],
                ];
            }
        } elseif ($_FILES['media']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadedFiles[] = $_FILES['media'];
        }
    }

    if (count($uploadedFiles) > 10) {
        http_response_code(422);
        echo json_encode(['message' => 'You can attach up to 10 photos or videos per post.']);
        exit;
    }

    $allowedMimes = [
        'image/jpeg' => ['type' => 'image', 'ext' => 'jpg'],
        'image/png'  => ['type' => 'image', 'ext' => 'png'],
        'image/webp' => ['type' => 'image', 'ext' => 'webp'],
        'video/mp4'  => ['type' => 'video', 'ext' => 'mp4'],
        'video/webm' => ['type' => 'video', 'ext' => 'webm'],
    ];

    $maxImageBytes = 8 * 1024 * 1024;
    $maxVideoBytes = 40 * 1024 * 1024;

    $validatedFiles = [];
    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($uploadedFiles as $idx => $file) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            http_response_code(422);
            echo json_encode(['message' => 'One of the files failed to upload (error code ' . $file['error'] . ').']);
            exit;
        }

        $detectedMime = $finfo->file($file['tmp_name']) ?: '';
        if (!isset($allowedMimes[$detectedMime])) {
            http_response_code(422);
            echo json_encode(['message' => 'Unsupported file format for "' . $file['name'] . '". Allowed: JPG, PNG, WEBP, MP4, WEBM.']);
            exit;
        }

        $meta = $allowedMimes[$detectedMime];
        $limit = ($meta['type'] === 'video') ? $maxVideoBytes : $maxImageBytes;
        if ((int)$file['size'] > $limit) {
            $mb = $meta['type'] === 'video' ? '40 MB' : '8 MB';
            http_response_code(422);
            echo json_encode(['message' => '"' . $file['name'] . '" exceeds the ' . $mb . ' limit.']);
            exit;
        }

        $validatedFiles[] = [
            'tmp_name'   => $file['tmp_name'],
            'media_type' => $meta['type'],
            'ext'        => $meta['ext'],
            'sort_order' => $idx,
        ];
    }

    if ($isMod && $requestedType === 'announcement') {
        $dbPostType = 'announcement';
    } elseif (!empty($validatedFiles)) {
        $dbPostType = 'media';
    } else {
        $dbPostType = 'thought';
    }

    $uploadDir = __DIR__ . '/../uploads/posts';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        http_response_code(500);
        echo json_encode(['message' => 'Server could not create upload directory.']);
        exit;
    }

    $savedDiskPaths = [];
    $savedMediaRows = [];

    try {
        foreach ($validatedFiles as $vf) {
            $filename = 'post_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $vf['ext'];
            $destPath = $uploadDir . '/' . $filename;
            if (!move_uploaded_file($vf['tmp_name'], $destPath)) {
                throw new RuntimeException('Failed to store uploaded file on server.');
            }
            $savedDiskPaths[] = $destPath;
            $savedMediaRows[] = [
                'media_type' => $vf['media_type'],
                'media_path' => 'uploads/posts/' . $filename,
                'sort_order' => $vf['sort_order'],
            ];
        }

        $pdo->beginTransaction();

        $firstType = $savedMediaRows[0]['media_type'] ?? null;
        $firstPath = $savedMediaRows[0]['media_path'] ?? null;

        $insertPost = $pdo->prepare(
            'INSERT INTO posts (user_id, lokal_id, content, post_type, is_pinned, media_type, media_path)
             VALUES (:uid, :lid, :content, :ptype, :pinned, :mtype, :mpath)'
        );
        $insertPost->execute([
            ':uid'     => $userId,
            ':lid'     => $lokalId,
            ':content' => $content,
            ':ptype'   => $dbPostType,
            ':pinned'  => $isPinned,
            ':mtype'   => $firstType,
            ':mpath'   => $firstPath,
        ]);

        $newPostId = (int)$pdo->lastInsertId();

        if ($savedMediaRows) {
            $insertMedia = $pdo->prepare(
                'INSERT INTO post_media (post_id, media_type, media_path, sort_order)
                 VALUES (:pid, :mtype, :mpath, :sorder)'
            );
            foreach ($savedMediaRows as $mr) {
                $insertMedia->execute([
                    ':pid'    => $newPostId,
                    ':mtype'  => $mr['media_type'],
                    ':mpath'  => $mr['media_path'],
                    ':sorder' => $mr['sort_order'],
                ]);
            }
        }

        $pdo->commit();

        echo json_encode([
            'message'     => $dbPostType === 'announcement' ? 'Lokal announcement published.' : 'Post published to the community feed.',
            'post_id'     => $newPostId,
            'post_type'   => $dbPostType,
            'media_count' => count($savedMediaRows),
        ]);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($savedDiskPaths as $diskPath) {
            if (is_file($diskPath)) {
                @unlink($diskPath);
            }
        }
        http_response_code(500);
        echo json_encode(['message' => 'Could not publish post: ' . $e->getMessage()]);
        exit;
    }
}

http_response_code(405);
echo json_encode(['message' => 'Method not allowed.']);
// END OF FILE: api/posts.php