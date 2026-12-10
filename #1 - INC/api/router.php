<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// 1. Route /api/*.php requests to /endpoints/*.php
if (str_starts_with($path, '/api/')) {
    $endpoint = basename($path);
    $target = __DIR__ . '/../endpoints/' . $endpoint;
    if ($endpoint !== '' && str_ends_with($endpoint, '.php') && is_file($target)) {
        require $target;
        exit;
    }
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['message' => 'API endpoint not found.']);
    exit;
}

// 2. Route / and root *.php pages (index.php, feed.php, account.php, chat.php, etc.)
$page = ($path === '/' || $path === '') ? 'index.php' : basename($path);
$pageFile = __DIR__ . '/../' . $page;

if (str_ends_with($page, '.php') && is_file($pageFile)) {
    require $pageFile;
    exit;
}

http_response_code(404);
echo '404 Not Found';