<?php
// C:\xampp\htdocs\poketcg\api\cosmetics.php
// Endpoints para listar recursos cosméticos y guardar coordenadas del editor de escenarios

require_once __DIR__ . '/../config.php';

send_cors_headers();

$reqUri = $_SERVER['REQUEST_URI'];
$uri = parse_url($reqUri, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$publicDir = realpath(__DIR__ . '/..');

// Helper para listar imágenes en directorio
function list_images_in_dir($dirPath) {
    if (!file_exists($dirPath)) return [];
    $files = array_diff(scandir($dirPath), ['.', '..']);
    $images = array_values(array_filter($files, function($f) {
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif']);
    }));
    sort($images);
    return $images;
}

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

// 1. GET /api/profile/icons
if ($method === 'GET' && ($action === 'icons' || strpos($reqUri, 'profile/icons') !== false)) {
    send_json(list_images_in_dir($publicDir . '/Assets/Icons'));
}

// 2. GET /api/coins
if ($method === 'GET' && ($action === 'coins' || strpos($uri, 'coins') !== false)) {
    send_json(list_images_in_dir($publicDir . '/Assets/Coins'));
}

// 3. GET /api/sleeves
if ($method === 'GET' && ($action === 'sleeves' || strpos($uri, 'sleeves') !== false)) {
    send_json(list_images_in_dir($publicDir . '/Assets/Sleeves'));
}

// 4. GET /api/battlefields
if ($method === 'GET' && ($action === 'battlefields' || strpos($uri, 'battlefields') !== false)) {
    send_json(list_images_in_dir($publicDir . '/Assets/Battlefields'));
}

// 4b. GET /api/cosmetics.php?action=decks (Cajas de mazos)
if ($method === 'GET' && $action === 'decks') {
    send_json(list_images_in_dir($publicDir . '/Assets/Decks'));
}

// 5. POST /api/save-positions (Solo Administradores - OWASP A01)
if ($method === 'POST' && ($action === 'save_positions' || strpos($uri, 'save-positions') !== false)) {
    require_once __DIR__ . '/../db.php';
    require_once __DIR__ . '/auth.php';

    $currentUser = get_current_user_from_token();
    if (!$currentUser) {
        send_json(['error' => 'Unauthorized'], 401);
    }
    if (($currentUser['role'] ?? 'user') !== 'admin') {
        send_json(['error' => 'Forbidden. Only administrators can save battlefield positions.'], 403);
    }

    $body = get_json_body();
    $theme = isset($body['theme']) ? trim((string)$body['theme']) : '';
    $positions = isset($body['positions']) && is_array($body['positions']) ? $body['positions'] : null;

    if (empty($theme) || !$positions) {
        send_json(['error' => 'Missing theme or positions data'], 400);
    }
    if (mb_strlen($theme) > 150 || strpos($theme, '..') !== false || strpos($theme, '/') !== false || strpos($theme, '\\') !== false) {
        send_json(['error' => 'Invalid theme name'], 400);
    }

    $jsonPath = $publicDir . '/Assets/Battlefields/positions.json';
    $current = [];
    if (file_exists($jsonPath)) {
        $raw = file_get_contents($jsonPath);
        $current = json_decode($raw, true) ?: [];
    }

    $current[$theme] = $positions;
    $written = @file_put_contents($jsonPath, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    if ($written === false) {
        send_json(['error' => 'Failed to write positions.json'], 500);
    }

    send_json(['success' => true]);
}

send_json(['error' => 'Endpoint not found'], 404);
