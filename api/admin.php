<?php
// C:\xampp\htdocs\poketcg\api\admin.php
// Endpoints de Administración y Moderación (OWASP A01: Control de Acceso por Roles)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../server/EmblemEvaluator.php';
require_once __DIR__ . '/auth.php';

send_cors_headers();

$currentUser = get_current_user_from_token();
if (!$currentUser) {
    send_json(['error' => 'Unauthorized'], 401);
}

$userRole = isset($currentUser['role']) ? $currentUser['role'] : 'user';
if ($userRole !== 'admin' && $userRole !== 'moderator') {
    send_json(['error' => 'Forbidden'], 403);
}

$reqUri = $_SERVER['REQUEST_URI'];
$uri = parse_url($reqUri, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

// 1. GET /api/admin/users
if ($method === 'GET' && ($action === 'users' || strpos($reqUri, 'admin/users') !== false || rtrim($uri, '/') === '/api/admin.php') && $action !== 'history') {
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $users = DB::getAllUsersForModeration($q);
    send_json($users);
}

// 2. POST /api/admin/user/ban
if ($method === 'POST' && ($action === 'ban' || strpos($uri, 'user/ban') !== false)) {
    $body = get_json_body();
    $userId = isset($body['userId']) ? $body['userId'] : '';
    $durationHours = isset($body['durationHours']) ? (float)$body['durationHours'] : 0;
    $reason = isset($body['reason']) ? sanitize_string($body['reason']) : '';

    if (empty($userId)) send_json(['error' => 'Missing userId'], 400);

    $targetUser = DB::findUserById($userId);
    if (!$targetUser) send_json(['error' => 'Target user not found'], 404);

    if ($userRole === 'moderator' && in_array($targetUser['role'], ['admin', 'moderator'])) {
        send_json(['error' => 'Hierarchical role error. You cannot moderate other moderators or admins.'], 403);
    }

    $banExpiresAt = null;
    if ($durationHours === -1.0) {
        $banExpiresAt = '9999-12-31 23:59:59';
    } elseif ($durationHours > 0) {
        $banExpiresAt = date('Y-m-d H:i:s', time() + (int)round($durationHours * 3600));
    }

    DB::updateUserBanStatus($userId, $banExpiresAt, $reason ?: null);

    if ($banExpiresAt) {
        DB::execute("DELETE FROM sessions WHERE user_id = ?", [$userId]);
    }

    send_json(['success' => true]);
}

// 3. DELETE /api/admin/user/delete
if ($method === 'DELETE' && ($action === 'delete' || strpos($uri, 'user/delete') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can delete users.'], 403);
    $targetId = isset($_GET['id']) ? $_GET['id'] : '';
    if (empty($targetId)) send_json(['error' => 'Missing user ID'], 400);

    if ($targetId === $currentUser['id']) send_json(['error' => 'You cannot delete yourself.'], 400);

    DB::deleteUserFromSystem($targetId);
    DB::execute("DELETE FROM sessions WHERE user_id = ?", [$targetId]);
    send_json(['success' => true]);
}

// 4. POST /api/admin/user/role
if ($method === 'POST' && ($action === 'role' || strpos($uri, 'user/role') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can change roles.'], 403);
    $body = get_json_body();
    $userId = isset($body['userId']) ? $body['userId'] : '';
    $role = isset($body['role']) ? $body['role'] : '';

    if (empty($userId) || empty($role)) send_json(['error' => 'Missing parameters'], 400);
    if (!in_array($role, ['user', 'moderator', 'admin'])) send_json(['error' => 'Invalid role value'], 400);

    DB::execute("UPDATE users SET role = ? WHERE id = ?", [$role, $userId]);
    send_json(['success' => true, 'role' => $role]);
}

// 5. POST /api/admin/user/economy (Modificar Monedas y Tickets)
if ($method === 'POST' && ($action === 'economy' || strpos($uri, 'user/economy') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can modify user coins and tickets.'], 403);
    $body = get_json_body();
    $userId = isset($body['userId']) ? $body['userId'] : '';
    $coins = isset($body['coins']) ? max(0, (int)$body['coins']) : 0;
    $boosterTickets = isset($body['boosterTickets']) ? max(0, (int)$body['boosterTickets']) : 0;

    if (empty($userId)) send_json(['error' => 'Missing userId parameter'], 400);

    $targetUser = DB::findUserById($userId);
    if (!$targetUser) send_json(['error' => 'User not found'], 404);

    DB::execute("UPDATE users SET coins = ?, booster_tickets = ? WHERE id = ?", [$coins, $boosterTickets, $userId]);
    send_json(['success' => true, 'coins' => $coins, 'boosterTickets' => $boosterTickets]);
}

// 6. GET /api/admin/user/history
if ($method === 'GET' && ($action === 'history' || strpos($uri, 'user/history') !== false)) {
    $targetId = isset($_GET['id']) ? $_GET['id'] : '';
    if (empty($targetId)) send_json(['error' => 'Missing target user ID'], 400);

    $history = DB::getUserBattleHistory($targetId);
    send_json($history);
}

// 7. POST /api/admin/user/update-stats (compatible con /api/admin/mock/update-stats)
if ($method === 'POST' && (in_array($action, ['user_stats', 'mock_stats'], true) || strpos($uri, 'user/update-stats') !== false || strpos($uri, 'mock/update-stats') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can edit user statistics.'], 403);
    $body = get_json_body();
    $userId = isset($body['userId']) ? trim((string)$body['userId']) : '';
    $sData = isset($body['statsData']) && is_array($body['statsData']) ? $body['statsData'] : null;

    if (empty($userId) || !$sData) send_json(['error' => 'Missing arguments'], 400);

    $targetUser = DB::findUserById($userId);
    if (!$targetUser) send_json(['error' => 'Target user not found'], 404);
    if (!empty($targetUser['is_deleted'])) send_json(['error' => 'Cannot edit a deleted user'], 400);

    $name = isset($sData['name']) ? sanitize_string($sData['name']) : $targetUser['name'];
    if ($name === '' || mb_strlen($name) > 100) {
        send_json(['error' => 'Invalid display name (must be 1 to 100 characters)'], 400);
    }

    $allowedCategories = ['Principiante', 'Great', 'Experto', 'Veterano', 'Ultra', 'Maestro'];
    $rankedCategory = isset($sData['ranked_category']) ? trim((string)$sData['ranked_category']) : $targetUser['ranked_category'];
    if (!in_array($rankedCategory, $allowedCategories, true)) {
        send_json(['error' => 'Invalid ranked_category value'], 400);
    }

    $victories = isset($sData['victories']) ? max(0, (int)$sData['victories']) : (int)$targetUser['victories'];
    $rankedLevel = isset($sData['ranked_level']) ? max(1, (int)$sData['ranked_level']) : (int)$targetUser['ranked_level'];
    $consecutiveWins = isset($sData['consecutive_wins']) ? max(0, (int)$sData['consecutive_wins']) : (int)$targetUser['consecutive_wins'];
    $consecutiveLosses = isset($sData['consecutive_losses']) ? max(0, (int)$sData['consecutive_losses']) : (int)$targetUser['consecutive_losses'];
    $masterRankedWins = isset($sData['master_ranked_wins']) ? max(0, (int)$sData['master_ranked_wins']) : (int)$targetUser['master_ranked_wins'];
    $casualPlayed = isset($sData['casual_played']) ? max(0, (int)$sData['casual_played']) : (int)$targetUser['casual_played'];
    $casualWon = isset($sData['casual_won']) ? max(0, (int)$sData['casual_won']) : (int)$targetUser['casual_won'];
    $rankedPlayed = isset($sData['ranked_played']) ? max(0, (int)$sData['ranked_played']) : (int)$targetUser['ranked_played'];
    $rankedWon = isset($sData['ranked_won']) ? max(0, (int)$sData['ranked_won']) : (int)$targetUser['ranked_won'];
    $maxDamage = isset($sData['max_damage']) ? max(0, (int)$sData['max_damage']) : (int)$targetUser['max_damage'];
    $coins = isset($sData['coins']) ? max(0, (int)$sData['coins']) : (int)$targetUser['coins'];
    $tickets = isset($sData['booster_tickets']) ? max(0, (int)$sData['booster_tickets']) : (int)$targetUser['booster_tickets'];

    DB::execute("
        UPDATE users
        SET name = ?, victories = ?, ranked_category = ?, ranked_level = ?,
            consecutive_wins = ?, consecutive_losses = ?, master_ranked_wins = ?,
            casual_played = ?, casual_won = ?, ranked_played = ?, ranked_won = ?, max_damage = ?,
            coins = ?, booster_tickets = ?
        WHERE id = ?
    ", [
        $name, $victories, $rankedCategory, $rankedLevel,
        $consecutiveWins, $consecutiveLosses, $masterRankedWins,
        $casualPlayed, $casualWon, $rankedPlayed, $rankedWon,
        $maxDamage, $coins, $tickets, $userId
    ]);

    send_json([
        'success' => true,
        'user' => DB::getUserProfileData($userId)
    ]);
}

// 8. POST /api/admin/user/update-cosmetics (compatible con /api/admin/mock/update-cosmetics)
if ($method === 'POST' && (in_array($action, ['user_cosmetics', 'mock_cosmetics'], true) || strpos($uri, 'user/update-cosmetics') !== false || strpos($uri, 'mock/update-cosmetics') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can edit user cosmetics.'], 403);
    $body = get_json_body();
    $userId = isset($body['userId']) ? trim((string)$body['userId']) : '';
    $cosmetics = isset($body['cosmetics']) && is_array($body['cosmetics']) ? $body['cosmetics'] : null;

    if (empty($userId) || $cosmetics === null) send_json(['error' => 'Missing arguments'], 400);

    $tUser = DB::findUserById($userId);
    if (!$tUser) send_json(['error' => 'Target user not found'], 404);
    if (!empty($tUser['is_deleted'])) send_json(['error' => 'Cannot edit a deleted user'], 400);

    // Validar lista blanca de cosméticos existentes en Assets para prevenir inyección/path traversal
    $publicDir = realpath(__DIR__ . '/..');
    $allowedDirs = ['Icons', 'Coins', 'Sleeves', 'Decks'];
    $validCosmetics = [];
    foreach ($cosmetics as $item) {
        if (!is_string($item)) continue;
        $item = trim($item);
        if (strpos($item, '..') !== false || strpos($item, '\\') !== false) continue;
        $parts = explode('/', $item);
        if (count($parts) !== 2 || !in_array($parts[0], $allowedDirs, true)) continue;
        $fullPath = $publicDir . '/Assets/' . $parts[0] . '/' . $parts[1];
        if (is_file($fullPath)) {
            $validCosmetics[] = $parts[0] . '/' . $parts[1];
        }
    }
    $validCosmetics = array_values(array_unique($validCosmetics));

    // Si el avatar actual del usuario ya no está desbloqueado (ni por victorias normales ni manualmente), resetear al avatar por defecto
    $defaultAvatar = 'Icons/pikachu-.webp';
    $curAvatar = $tUser['avatar'] ?? $defaultAvatar;
    if (!empty($curAvatar) && $curAvatar !== $defaultAvatar && !in_array($curAvatar, $validCosmetics, true)) {
        $iconsDir = $publicDir . '/Assets/Icons';
        $files = file_exists($iconsDir) ? array_diff(scandir($iconsDir), ['.', '..']) : [];
        $images = array_values(array_filter($files, function($f) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true);
        }));
        $defaultIconName = 'pikachu-.webp';
        $sortedIcons = array_values(array_filter($images, function($x) use ($defaultIconName) { return $x !== $defaultIconName; }));
        sort($sortedIcons);
        array_unshift($sortedIcons, $defaultIconName);

        $curIconFile = str_replace('Icons/', '', $curAvatar);
        $curIndex = array_search($curIconFile, $sortedIcons, true);
        $normalVictories = (int)($tUser['normal_victories'] ?? 0);
        $earnedByWins = ($curIndex !== false && ($curIndex === 0 || $normalVictories >= ($curIndex * 3)));

        if (!$earnedByWins) {
            DB::execute("UPDATE users SET avatar = ? WHERE id = ?", [$defaultAvatar, $userId]);
            $curAvatar = $defaultAvatar;
        }
    }

    DB::execute("UPDATE users SET unlocked_cosmetics = ? WHERE id = ?", [json_encode($validCosmetics, JSON_UNESCAPED_SLASHES), $userId]);
    send_json(['success' => true, 'cosmetics' => $validCosmetics, 'avatar' => $curAvatar]);
}

// 9. POST /api/admin/user/update-emblem (compatible con /api/admin/mock/update-emblem)
if ($method === 'POST' && (in_array($action, ['user_emblem', 'mock_emblem'], true) || strpos($uri, 'user/update-emblem') !== false || strpos($uri, 'mock/update-emblem') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can edit user emblems.'], 403);
    $body = get_json_body();
    $userId = isset($body['userId']) ? trim((string)$body['userId']) : '';
    $emblemId = isset($body['emblemId']) ? trim((string)$body['emblemId']) : '';
    $progress = isset($body['progress']) ? max(0, (int)$body['progress']) : 0;
    $isUnlocked = !empty($body['isUnlocked']);

    if (empty($userId) || empty($emblemId)) send_json(['error' => 'Missing arguments'], 400);

    $targetUser = DB::findUserById($userId);
    if (!$targetUser) send_json(['error' => 'Target user not found'], 404);
    if (!empty($targetUser['is_deleted'])) send_json(['error' => 'Cannot edit a deleted user'], 400);

    // Validar emblemId contra el catálogo oficial
    $validEmblemIds = array_column(EmblemEvaluator::getEmblemsConfig(), 'id');
    if (!in_array($emblemId, $validEmblemIds, true)) {
        send_json(['error' => 'Invalid emblemId'], 400);
    }

    DB::updateEmblemProgress($userId, $emblemId, $progress, $isUnlocked);
    send_json(['success' => true]);
}

// 10. POST /api/admin/user/batch-emblems (Actualización masiva en 1 transacción)
if ($method === 'POST' && (in_array($action, ['user_emblems_batch', 'mock_emblems_batch'], true) || strpos($uri, 'user/batch-emblems') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can edit user emblems.'], 403);
    $body = get_json_body();
    $userId = isset($body['userId']) ? trim((string)$body['userId']) : '';
    $mode = isset($body['mode']) ? trim((string)$body['mode']) : '';

    if (empty($userId) || !in_array($mode, ['unlock_all', 'lock_all'], true)) {
        send_json(['error' => 'Missing or invalid arguments (mode must be unlock_all or lock_all)'], 400);
    }

    $targetUser = DB::findUserById($userId);
    if (!$targetUser) send_json(['error' => 'Target user not found'], 404);
    if (!empty($targetUser['is_deleted'])) send_json(['error' => 'Cannot edit a deleted user'], 400);

    $configs = EmblemEvaluator::getEmblemsConfig();
    $batch = [];
    foreach ($configs as $cfg) {
        $batch[] = [
            'emblem_id' => $cfg['id'],
            'progress' => ($mode === 'unlock_all') ? (int)$cfg['target'] : 0,
            'is_unlocked' => ($mode === 'unlock_all')
        ];
    }

    DB::updateEmblemsBatch($userId, $batch);
    send_json(['success' => true, 'updatedCount' => count($batch)]);
}

// 11. GET /api/admin/user/collection (Colección de cartas y catálogo de sets)
if ($method === 'GET' && ($action === 'user_collection' || strpos($uri, 'user/collection') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can inspect collections.'], 403);
    $targetId = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
    if (empty($targetId)) send_json(['error' => 'Missing target user ID'], 400);

    $targetUser = DB::findUserById($targetId);
    if (!$targetUser) send_json(['error' => 'Target user not found'], 404);

    $unlockedCardIds = DB::getUserCollection($targetId);

    // Listar sets disponibles en cards/en/ enriquecidos con nombres de Sets/en.json
    $setsMetaMap = [];
    $setsMetaPath = __DIR__ . '/../Sets/en.json';
    if (is_file($setsMetaPath)) {
        $metaList = json_decode((string)file_get_contents($setsMetaPath), true);
        if (is_array($metaList)) {
            foreach ($metaList as $m) {
                if (!empty($m['id'])) {
                    $setsMetaMap[$m['id']] = [
                        'name' => $m['name'] ?? $m['id'],
                        'series' => $m['series'] ?? '',
                        'releaseDate' => $m['releaseDate'] ?? ''
                    ];
                }
            }
        }
    }

    $cardsDir = __DIR__ . '/../cards/en';
    $sets = [];
    if (is_dir($cardsDir)) {
        $files = array_diff(scandir($cardsDir), ['.', '..']);
        foreach ($files as $f) {
            if (strtolower(pathinfo($f, PATHINFO_EXTENSION)) !== 'json') continue;
            $sid = pathinfo($f, PATHINFO_FILENAME);
            $meta = $setsMetaMap[$sid] ?? null;
            $sets[] = [
                'id' => $sid,
                'name' => $meta ? $meta['name'] : $sid,
                'series' => $meta ? $meta['series'] : '',
                'releaseDate' => $meta ? $meta['releaseDate'] : ''
            ];
        }
        usort($sets, function($a, $b) {
            return strcmp($a['releaseDate'] ?: $a['id'], $b['releaseDate'] ?: $b['id']);
        });
    }

    send_json([
        'unlockedCardIds' => $unlockedCardIds,
        'sets' => $sets
    ]);
}

// 12. POST /api/admin/user/update-cards (Otorgar/revocar carta individual o set completo)
if ($method === 'POST' && ($action === 'user_cards_update' || strpos($uri, 'user/update-cards') !== false)) {
    if ($userRole !== 'admin') send_json(['error' => 'Forbidden. Only administrators can edit user cards.'], 403);
    $body = get_json_body();
    $userId = isset($body['userId']) ? trim((string)$body['userId']) : '';
    $mode = isset($body['mode']) ? trim((string)$body['mode']) : '';

    if (empty($userId) || !in_array($mode, ['toggle', 'unlock_set', 'lock_set'], true)) {
        send_json(['error' => 'Missing or invalid arguments'], 400);
    }

    $targetUser = DB::findUserById($userId);
    if (!$targetUser) send_json(['error' => 'Target user not found'], 404);
    if (!empty($targetUser['is_deleted'])) send_json(['error' => 'Cannot edit a deleted user'], 400);

    if ($mode === 'toggle') {
        $cardId = isset($body['cardId']) ? trim((string)$body['cardId']) : '';
        $setId = isset($body['setId']) ? trim((string)$body['setId']) : '';
        $unlocked = !empty($body['unlocked']);

        if (empty($cardId) || !preg_match('/^[a-zA-Z0-9\-_.]+$/', $cardId)) {
            send_json(['error' => 'Invalid cardId'], 400);
        }
        if (empty($setId) && strpos($cardId, '-') !== false) {
            $setId = substr($cardId, 0, strrpos($cardId, '-'));
        }
        if (empty($setId) || !preg_match('/^[a-zA-Z0-9\-_.]+$/', $setId)) {
            send_json(['error' => 'Invalid setId'], 400);
        }

        // Validar que la carta exista realmente en el archivo del set
        $setPath = __DIR__ . "/../cards/en/{$setId}.json";
        if (!is_file($setPath)) send_json(['error' => 'Set not found'], 404);
        $setCards = json_decode((string)file_get_contents($setPath), true);
        $exists = false;
        if (is_array($setCards)) {
            foreach ($setCards as $sc) {
                if (isset($sc['id']) && $sc['id'] === $cardId) {
                    $exists = true;
                    break;
                }
            }
        }
        if (!$exists) send_json(['error' => 'Card not found in set'], 404);

        DB::updateUserCardsBatch($userId, [$cardId], $unlocked);
        send_json(['success' => true, 'cardId' => $cardId, 'unlocked' => $unlocked]);
    }

    // unlock_set / lock_set
    $setId = isset($body['setId']) ? trim((string)$body['setId']) : '';
    if (empty($setId) || !preg_match('/^[a-zA-Z0-9\-_.]+$/', $setId)) {
        send_json(['error' => 'Invalid setId'], 400);
    }

    $setPath = __DIR__ . "/../cards/en/{$setId}.json";
    if (!is_file($setPath)) send_json(['error' => 'Set not found'], 404);
    $setCards = json_decode((string)file_get_contents($setPath), true);
    if (!is_array($setCards) || empty($setCards)) send_json(['error' => 'Set has no cards'], 400);

    $cardIds = [];
    foreach ($setCards as $sc) {
        if (!empty($sc['id']) && is_string($sc['id'])) {
            $cardIds[] = $sc['id'];
        }
    }

    $updatedCount = DB::updateUserCardsBatch($userId, $cardIds, $mode === 'unlock_set');
    send_json([
        'success' => true,
        'setId' => $setId,
        'mode' => $mode,
        'updatedCount' => $updatedCount,
        'unlockedCardIds' => DB::getUserCollection($userId)
    ]);
}

send_json(['error' => 'Endpoint not found'], 404);
