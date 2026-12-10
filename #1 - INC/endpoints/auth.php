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
$action = (string)($input['action'] ?? '');

function validateStrongPassword(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Include at least one uppercase letter (A–Z).';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Include at least one lowercase letter (a–z).';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Include at least one number (0–9).';
    }
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        return 'Include at least one special character (e.g., @, #, $, !, _).';
    }
    return null;
}

if ($action === 'register') {
    $fullName = trim((string)($input['full_name'] ?? ''));
    $username = strtolower(trim((string)($input['username'] ?? '')));
    $email    = strtolower(trim((string)($input['email'] ?? '')));
    $password = (string)($input['password'] ?? '');
    $locale   = trim((string)($input['locale_congregation'] ?? ''));

    if ($fullName === '' || !preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
        http_response_code(422);
        echo json_encode(['message' => 'Enter your full name and a valid username (3–30 chars: a-z, 0-9, dot, underscore).']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['message' => 'Please enter a valid email address.']);
        exit;
    }

    $pwError = validateStrongPassword($password);
    if ($pwError !== null) {
        http_response_code(422);
        echo json_encode(['message' => $pwError]);
        exit;
    }

    // Check duplicate username or email
    $dup = $pdo->prepare('SELECT username, email FROM users WHERE LOWER(username) = :u OR LOWER(email) = :e LIMIT 1');
    $dup->execute([':u' => $username, ':e' => $email]);
    $existing = $dup->fetch();
    if ($existing) {
        http_response_code(409);
        $msg = strtolower($existing['username']) === $username
            ? 'That username is already taken. Please pick one of the available suggestions.'
            : 'An account with this email already exists.';
        echo json_encode(['message' => $msg]);
        exit;
    }

    // Automatically make the very first registered account 'super_admin' & 'active';
    // all subsequent members start as 'user' with 'pending' office verification.
    $totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $role   = ($totalUsers === 0) ? 'super_admin' : 'user';
    $status = ($totalUsers === 0) ? 'active' : 'pending';

    $ins = $pdo->prepare(
        'INSERT INTO users (full_name, username, email, password_hash, locale_congregation, role, account_status)
         VALUES (:name, :uname, :email, :hash, :locale, :role, :status)
         RETURNING user_id'
    );
    $ins->execute([
        ':name'   => $fullName,
        ':uname'  => $username,
        ':email'  => $email,
        ':hash'   => password_hash($password, PASSWORD_DEFAULT),
        ':locale' => $locale !== '' ? $locale : null,
        ':role'   => $role,
        ':status' => $status,
    ]);
    $newId = (int)$ins->fetchColumn();

    if ($status === 'active') {
        setKapatiranCookie($newId);
    }

    http_response_code(201);
    echo json_encode([
        'message' => $role === 'super_admin'
            ? 'Super Admin account created and activated!'
            : 'Registration submitted! An office admin will verify your membership shortly.',
        'role'    => $role,
        'status'  => $status,
    ]);
    exit;
}

if ($action === 'login') {
    $loginId  = strtolower(trim((string)($input['login_id'] ?? ''))); // accepts username or email
    $password = (string)($input['password'] ?? '');

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, username, password_hash, role, account_status
         FROM users WHERE LOWER(username) = :id OR LOWER(email) = :id LIMIT 1'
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
        echo json_encode(['message' => 'Your account is still awaiting verification by an office Admin.']);
        exit;
    }

    if ($user['account_status'] !== 'active') {
        http_response_code(403);
        echo json_encode(['message' => 'This account is suspended.']);
        exit;
    }

    setKapatiranCookie((int)$user['user_id']);
    echo json_encode([
        'message' => 'Welcome back, ' . $user['full_name'] . '!',
        'role'    => $user['role'],
    ]);
    exit;
}

// SUPER ADMIN ONLY: Assign or revoke Office Admin role
if ($action === 'assign_admin_role') {
    $superAdmin = requireRole($pdo, ['super_admin']);
    $targetUserId = (int)($input['target_user_id'] ?? 0);
    $newRole = (string)($input['new_role'] ?? 'user');

    if ($targetUserId <= 0 || $targetUserId === (int)$superAdmin['user_id']) {
        http_response_code(422);
        echo json_encode(['message' => 'Select another member account to update.']);
        exit;
    }

    if (!in_array($newRole, ['admin', 'user'], true)) {
        http_response_code(422);
        echo json_encode(['message' => 'Role must be either admin or user.']);
        exit;
    }

    $upd = $pdo->prepare(
        "UPDATE users
         SET role = :role, account_status = 'active', assigned_by = :by
         WHERE user_id = :uid AND role <> 'super_admin'"
    );
    $upd->execute([
        ':role' => $newRole,
        ':by'   => (int)$superAdmin['user_id'],
        ':uid'  => $targetUserId,
    ]);

    echo json_encode([
        'message' => $newRole === 'admin'
            ? 'Member has been assigned as an Office Admin.'
            : 'Admin privileges removed; account set back to regular member.',
    ]);
    exit;
}

// SUPER ADMIN & ADMIN: Approve or suspend member accounts
if ($action === 'verify_member') {
    $actor = requireRole($pdo, ['super_admin', 'admin']);
    $targetUserId = (int)($input['target_user_id'] ?? 0);
    $newStatus = (string)($input['status'] ?? 'active');

    if (!in_array($newStatus, ['active', 'suspended'], true)) {
        http_response_code(422);
        echo json_encode(['message' => 'Invalid status.']);
        exit;
    }

    // Office admins can only manage regular 'user' accounts, never other admins or super_admin
    $roleCondition = ($actor['role'] === 'super_admin')
        ? "AND role <> 'super_admin'"
        : "AND role = 'user'";

    $upd = $pdo->prepare("UPDATE users SET account_status = :st WHERE user_id = :uid $roleCondition");
    $upd->execute([':st' => $newStatus, ':uid' => $targetUserId]);

    echo json_encode(['message' => 'Member account status updated to ' . $newStatus . '.']);
    exit;
}

if ($action === 'logout') {
    clearKapatiranCookie();
    echo json_encode(['message' => 'Signed out.']);
    exit;
}