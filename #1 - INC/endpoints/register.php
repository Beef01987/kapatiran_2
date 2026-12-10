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

$fullName = trim((string)($_POST['full_name'] ?? ''));
$username = strtolower(trim((string)($_POST['username'] ?? '')));
$email    = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');
$lokalId  = (int)($_POST['lokal_id'] ?? 0);
$cfoGroup = trim((string)($_POST['cfo_group'] ?? 'Kadiwa'));
$purok    = trim((string)($_POST['purok'] ?? ''));
$grupo    = trim((string)($_POST['grupo'] ?? ''));

if ($fullName === '' || !preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
    http_response_code(422);
    echo json_encode(['message' => 'Enter your full name and a valid username (3–30 characters: letters, numbers, dots, or underscores).']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['message' => 'Please enter a valid email address.']);
    exit;
}

if (
    strlen($password) < 8 ||
    !preg_match('/[A-Z]/', $password) ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[0-9]/', $password) ||
    !preg_match('/[^a-zA-Z0-9]/', $password)
) {
    http_response_code(422);
    echo json_encode(['message' => 'Password must be at least 8 characters and include uppercase, lowercase, a number, and a symbol.']);
    exit;
}

if ($lokalId <= 0 || $purok === '' || $grupo === '' || !in_array($cfoGroup, ['Kadiwa', 'Binhi', 'Buklod'], true)) {
    http_response_code(422);
    echo json_encode(['message' => 'Please complete your Lokal, CFO Group, Purok, and Grupo details.']);
    exit;
}

// Block duplicate username or email
$dup = $pdo->prepare('SELECT username, email FROM users WHERE LOWER(username) = :u OR LOWER(email) = :e LIMIT 1');
$dup->execute([':u' => $username, ':e' => $email]);
$existing = $dup->fetch();
if ($existing) {
    http_response_code(409);
    $msg = strtolower($existing['username']) === $username
        ? 'That username is already taken. Please select one of the available suggestions.'
        : 'An account with this email address already exists.';
    echo json_encode(['message' => $msg]);
    exit;
}

// Upload Attendance QR Photo to Supabase Storage ('kapatiran-media' bucket) if configured, or local fallback
$qrPhotoUrl = null;
if (isset($_FILES['qr_photo']) && $_FILES['qr_photo']['error'] === UPLOAD_ERR_OK) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES['qr_photo']['tmp_name']) ?: '';
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extMap[$mime])) {
        http_response_code(422);
        echo json_encode(['message' => 'QR photo must be JPG, PNG, or WEBP.']);
        exit;
    }

    $objectPath = 'qr_codes/' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $extMap[$mime];
    $supabaseUrl = rtrim((string)getenv('SUPABASE_URL'), '/');
    $supabaseKey = (string)getenv('SUPABASE_SERVICE_KEY');

    if ($supabaseUrl !== '' && $supabaseKey !== '') {
        $ch = curl_init("{$supabaseUrl}/storage/v1/object/kapatiran-media/{$objectPath}");
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$supabaseKey}",
                "apikey: {$supabaseKey}",
                "Content-Type: {$mime}",
            ],
            CURLOPT_POSTFIELDS     => file_get_contents($_FILES['qr_photo']['tmp_name']),
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            $qrPhotoUrl = "{$supabaseUrl}/storage/v1/object/public/kapatiran-media/{$objectPath}";
        } else {
            http_response_code(500);
            echo json_encode(['message' => 'Could not upload QR photo to Supabase Storage.']);
            exit;
        }
    } else {
        $localDir = __DIR__ . '/../uploads/qr_codes';
        if (!is_dir($localDir)) {
            mkdir($localDir, 0755, true);
        }
        $localFile = basename($objectPath);
        move_uploaded_file($_FILES['qr_photo']['tmp_name'], $localDir . '/' . $localFile);
        $qrPhotoUrl = 'uploads/qr_codes/' . $localFile;
    }
}

// First registered account automatically becomes active 'super_admin'
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$role   = ($totalUsers === 0) ? 'super_admin' : 'user';
$status = ($totalUsers === 0) ? 'active' : 'pending';

$ins = $pdo->prepare(
    'INSERT INTO users (full_name, username, email, password_hash, lokal_id, cfo_group, purok, grupo, qr_photo_url, role, account_status)
     VALUES (:name, :uname, :email, :hash, :lokal, :cfo, :purok, :grupo, :qr, :role, :status)
     RETURNING user_id'
);
$ins->execute([
    ':name'   => $fullName,
    ':uname'  => $username,
    ':email'  => $email,
    ':hash'   => password_hash($password, PASSWORD_DEFAULT),
    ':lokal'  => $lokalId,
    ':cfo'    => $cfoGroup,
    ':purok'  => $purok,
    ':grupo'  => $grupo,
    ':qr'     => $qrPhotoUrl,
    ':role'   => $role,
    ':status' => $status,
]);
$newUserId = (int)$ins->fetchColumn();

if ($status === 'active') {
    setKapatiranCookie($newUserId);
}

http_response_code(201);
echo json_encode([
    'message' => $role === 'super_admin'
        ? 'Super Admin account activated!'
        : 'Account submitted! Awaiting office Admin verification.',
    'role'    => $role,
    'status'  => $status,
]);