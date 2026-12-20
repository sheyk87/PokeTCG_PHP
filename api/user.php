<?php
// C:\xampp\htdocs\poketcg\api\user.php
// Endpoints de gestión de perfil, avatares, emblemas y perfil público

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../server/EmblemEvaluator.php';
require_once __DIR__ . '/auth.php';

send_cors_headers();

$currentUser = get_current_user_from_token();
if (!$currentUser) {
    send_json(['error' => 'Unauthorized'], 401);
}

$reqUri = $_SERVER['REQUEST_URI'];
$uri = parse_url($reqUri, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$publicDir = realpath(__DIR__ . '/..');

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

// Helper: parsear lista de cosméticos desbloqueados manualmente para un usuario
function get_user_unlocked_cosmetics_flat($freshUser) {
    if (!$freshUser || empty($freshUser['unlocked_cosmetics'])) return [];
    $parsed = is_string($freshUser['unlocked_cosmetics'])
        ? json_decode($freshUser['unlocked_cosmetics'], true)
        : $freshUser['unlocked_cosmetics'];
    if (!is_array($parsed)) return [];
    $flat = [];
    foreach ($parsed as $k => $v) {
        if (is_array($v)) {
            foreach ($v as $sub) {
                if (is_string($sub)) $flat[] = $sub;
            }
        } elseif (is_string($v)) {
            $flat[] = $v;
        }
    }
    return $flat;
}

// Helper: validar avatar contra catálogo real + victorias o desbloqueo administrativo
function validate_user_avatar($avatar, $freshUser, $publicDir) {
    $iconsDir = $publicDir . '/Assets/Icons';
    $files = file_exists($iconsDir) ? array_diff(scandir($iconsDir), ['.', '..']) : [];
    $images = array_values(array_filter($files, function($f) {
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true);
    }));

    $defaultAvatar = 'pikachu-.webp';
    $sortedIcons = array_values(array_filter($images, function($x) use ($defaultAvatar) { return $x !== $defaultAvatar; }));
    sort($sortedIcons);
    array_unshift($sortedIcons, $defaultAvatar);

    $iconFileName = str_replace('Icons/', '', trim((string)$avatar));
    if (strpos($iconFileName, '/') !== false || strpos($iconFileName, '\\') !== false || strpos($iconFileName, '..') !== false) {
        return ['ok' => false, 'code' => 400, 'error' => 'Invalid avatar icon name'];
    }

    $iconIndex = array_search($iconFileName, $sortedIcons, true);
    if ($iconIndex === false) {
        return ['ok' => false, 'code' => 400, 'error' => 'Invalid avatar icon name'];
    }

    $normalizedAvatar = 'Icons/' . $iconFileName;
    $normalVictories = $freshUser ? (int)($freshUser['normal_victories'] ?? 0) : 0;
    $unlockedList = get_user_unlocked_cosmetics_flat($freshUser);
    $isManuallyUnlocked = in_array($normalizedAvatar, $unlockedList, true);

    if ($iconIndex > 0 && $normalVictories < ($iconIndex * 3) && !$isManuallyUnlocked) {
        return [
            'ok' => false,
            'code' => 403,
            'error' => "Avatar is locked. Requires " . ($iconIndex * 3) . " wins, but you have {$normalVictories}."
        ];
    }

    return ['ok' => true, 'avatar' => $normalizedAvatar];
}

// GET /api/user/profile
if ($method === 'GET' && ($action === 'profile' || (strpos($reqUri, 'profile') !== false && strpos($reqUri, 'public') === false && strpos($reqUri, 'update') === false))) {
    $profile = DB::getUserProfileData($currentUser['id']);
    send_json($profile);
}

// POST /api/user/profile/update
if ($method === 'POST' && ($action === 'update_profile' || strpos($uri, 'profile/update') !== false)) {
    $body = get_json_body();
    $freshUser = DB::findUserById($currentUser['id']);

    // Obtener emblemas desbloqueados del usuario
    $userDbEmblems = DB::getUserEmblems($currentUser['id']);
    $unlockedEmblems = [];
    foreach ($userDbEmblems as $e) {
        if (!empty($e['unlocked_at'])) {
            $unlockedEmblems[$e['emblem_id']] = true;
        }
    }
    $validEmblemIds = array_flip(array_column(EmblemEvaluator::getEmblemsConfig(), 'id'));

    $validatedData = [
        'avatar' => null,
        'title' => null,
        'featured_emblem_1' => null,
        'featured_emblem_2' => null,
        'featured_emblem_3' => null
    ];

    // 1. Validar avatar si fue enviado
    if (!empty($body['avatar'])) {
        $avCheck = validate_user_avatar($body['avatar'], $freshUser, $publicDir);
        if (!$avCheck['ok']) {
            send_json(['error' => $avCheck['error']], $avCheck['code']);
        }
        $validatedData['avatar'] = $avCheck['avatar'];
    }

    // 2. Validar título: debe ser 'Novato' o un emblema desbloqueado por el usuario
    if (isset($body['title']) && $body['title'] !== null && trim((string)$body['title']) !== '') {
        $reqTitle = trim((string)$body['title']);
        if ($reqTitle !== 'Novato' && !isset($unlockedEmblems[$reqTitle])) {
            send_json(['error' => 'Título bloqueado o inválido. Debes desbloquear el emblema correspondiente.'], 403);
        }
        $validatedData['title'] = sanitize_string($reqTitle);
    }

    // 3. Validar emblemas destacados (1..3): deben existir y estar desbloqueados
    foreach (['featured_emblem_1', 'featured_emblem_2', 'featured_emblem_3'] as $slot) {
        if (!empty($body[$slot])) {
            $embId = trim((string)$body[$slot]);
            if (!isset($validEmblemIds[$embId])) {
                send_json(['error' => "Emblema inválido en {$slot}."], 400);
            }
            if (!isset($unlockedEmblems[$embId])) {
                send_json(['error' => "El emblema \"{$embId}\" no está desbloqueado en tu cuenta."], 403);
            }
            $validatedData[$slot] = $embId;
        }
    }

    DB::updateUserProfile($currentUser['id'], $validatedData);
    send_json(['success' => true, 'profile' => $validatedData]);
}

// POST /api/user/update-avatar
if ($method === 'POST' && ($action === 'update_avatar' || strpos($uri, 'update-avatar') !== false)) {
    $body = get_json_body();
    $avatar = isset($body['avatar']) ? $body['avatar'] : '';
    if (empty($avatar)) send_json(['error' => 'Missing avatar parameter'], 400);

    $freshUser = DB::findUserById($currentUser['id']);
    $avCheck = validate_user_avatar($avatar, $freshUser, $publicDir);
    if (!$avCheck['ok']) {
        send_json(['error' => $avCheck['error']], $avCheck['code']);
    }

    DB::execute("UPDATE users SET avatar = ? WHERE id = ?", [$avCheck['avatar'], $currentUser['id']]);
    send_json(['success' => true, 'avatar' => $avCheck['avatar']]);
}

// GET /api/user/emblems
if ($method === 'GET' && ($action === 'emblems' || strpos($uri, 'emblems') !== false)) {
    $userDbEmblems = DB::getUserEmblems($currentUser['id']);
    $userEmblemsMap = [];
    foreach ($userDbEmblems as $e) {
        $userEmblemsMap[$e['emblem_id']] = $e;
    }

    $configs = EmblemEvaluator::getEmblemsConfig();
    $fullEmblemsList = [];

    foreach ($configs as $config) {
        $id = $config['id'];
        $dbRecord = isset($userEmblemsMap[$id]) ? $userEmblemsMap[$id] : null;
        $fullEmblemsList[] = [
            'emblem_id' => $id,
            'category' => $config['category'],
            'description' => $config['description'],
            'target_value' => $config['target'],
            'image_file' => isset(EmblemEvaluator::$EMBLEM_IMAGES[$id]) ? EmblemEvaluator::$EMBLEM_IMAGES[$id] : 'pikachuemblem.png',
            'progress' => $dbRecord ? (int)$dbRecord['progress'] : 0,
            'unlocked_at' => $dbRecord ? $dbRecord['unlocked_at'] : null
        ];
    }

    send_json($fullEmblemsList);
}

// GET /api/user/public-profile?id=...
if ($method === 'GET' && ($action === 'public_profile' || strpos($uri, 'public-profile') !== false)) {
    $targetId = isset($_GET['id']) ? $_GET['id'] : '';
    if (empty($targetId)) send_json(['error' => 'Missing user ID'], 400);

    $profile = DB::getUserProfileData($targetId);
    if (!$profile) send_json(['error' => 'User not found'], 404);

    $userDbEmblems = DB::getUserEmblems($targetId);
    $userEmblemsMap = [];
    foreach ($userDbEmblems as $e) {
        $userEmblemsMap[$e['emblem_id']] = $e;
    }

    $configs = EmblemEvaluator::getEmblemsConfig();
    $fullEmblemsList = [];

    foreach ($configs as $config) {
        $id = $config['id'];
        $dbRecord = isset($userEmblemsMap[$id]) ? $userEmblemsMap[$id] : null;
        $fullEmblemsList[] = [
            'emblem_id' => $id,
            'category' => $config['category'],
            'description' => $config['description'],
            'target_value' => $config['target'],
            'image_file' => isset(EmblemEvaluator::$EMBLEM_IMAGES[$id]) ? EmblemEvaluator::$EMBLEM_IMAGES[$id] : 'pikachuemblem.png',
            'progress' => $dbRecord ? (int)$dbRecord['progress'] : 0,
            'unlocked_at' => $dbRecord ? $dbRecord['unlocked_at'] : null
        ];
    }

    send_json(['profile' => $profile, 'emblems' => $fullEmblemsList]);
}

send_json(['error' => 'Endpoint not found'], 404);
