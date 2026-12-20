<?php
// C:\xampp\htdocs\poketcg\api\decks.php
// Endpoints para gestión de mazos (Obtener, Guardar con validación de cosméticos y Eliminar)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';

send_cors_headers();

$currentUser = get_current_user_from_token();
if (!$currentUser) {
    send_json(['error' => 'Unauthorized'], 401);
}

$reqUri = $_SERVER['REQUEST_URI'];
$uri = parse_url($reqUri, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$publicDir = realpath(__DIR__ . '/..');

// GET /api/decks - Obtener mazos del usuario
if ($method === 'GET' && ($action === '' || $action === 'list' || strpos($reqUri, 'decks.php') !== false) && $action !== 'save' && $action !== 'delete') {
    $decks = DB::getUserDecks($currentUser['id']);
    send_json($decks);
}

// Helper: extraer cosméticos desbloqueados manualmente del usuario
function get_deck_unlocked_cosmetics($freshUser) {
    if (!$freshUser || empty($freshUser['unlocked_cosmetics'])) return [];
    $parsed = is_string($freshUser['unlocked_cosmetics'])
        ? json_decode($freshUser['unlocked_cosmetics'], true)
        : $freshUser['unlocked_cosmetics'];
    if (!is_array($parsed)) return [];
    $flat = [];
    foreach ($parsed as $v) {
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

// Helper optimizado: cargar definiciones solo de los sets usados por el mazo
function load_cards_metadata_for_deck(array $cardIds, $publicDir) {
    $setCache = [];
    $meta = [];
    foreach ($cardIds as $cid) {
        $pos = strrpos($cid, '-');
        if ($pos === false) continue;
        $setId = substr($cid, 0, $pos);
        if (!preg_match('/^[a-zA-Z0-9\-_.]+$/', $setId)) continue;
        if (!array_key_exists($setId, $setCache)) {
            $path = $publicDir . "/cards/en/{$setId}.json";
            $map = [];
            if (is_file($path)) {
                $arr = json_decode((string)file_get_contents($path), true);
                if (is_array($arr)) {
                    foreach ($arr as $c) {
                        if (isset($c['id'])) $map[$c['id']] = $c;
                    }
                }
            }
            $setCache[$setId] = $map;
        }
        if (isset($setCache[$setId][$cid])) {
            $meta[$cid] = $setCache[$setId][$cid];
        }
    }
    return $meta;
}

// POST /api/decks/save - Guardar o actualizar mazo con validación de cosméticos y reglas TCG
if ($method === 'POST' && ($action === 'save' || strpos($reqUri, 'save') !== false)) {
    $body = get_json_body();
    $id = isset($body['id']) ? trim((string)$body['id']) : '';
    $name = isset($body['name']) ? sanitize_string($body['name']) : '';
    $cards = isset($body['cards']) && is_array($body['cards']) ? $body['cards'] : null;

    $boxImage = isset($body['boxImage']) ? trim((string)$body['boxImage']) : 'Decks/pokeball.png';
    $coinFront = isset($body['coinFront']) ? trim((string)$body['coinFront']) : 'Coins/show(62).png';
    $coinBack = isset($body['coinBack']) ? trim((string)$body['coinBack']) : 'Coins/coin-back.png';
    $cardBack = isset($body['cardBack']) ? trim((string)$body['cardBack']) : 'pokemon_card_backside.png';

    if (empty($id) || mb_strlen($id) > 120 || empty($name) || mb_strlen($name) > 100 || $cards === null) {
        send_json(['error' => 'Missing or invalid deck parameters'], 400);
    }

    // Impedir sobrescribir un mazo Starter
    $existingDeck = DB::query("SELECT is_starter FROM decks WHERE id = ? AND user_id = ?", [$id, $currentUser['id']]);
    if (!empty($existingDeck) && !empty($existingDeck[0]['is_starter'])) {
        send_json(['error' => 'Los mazos iniciales (Starter) son de solo lectura.'], 403);
    }

    // Validar cartas: estructura, propiedad en colección (user_cards), máximo 60 cartas y máximo 4 copias (excepto Energías Básicas)
    $ownedCards = array_flip(DB::getUserCollection($currentUser['id']));
    $normalizedCards = [];
    $cardIdsToCheck = [];
    $totalCards = 0;

    foreach ($cards as $entry) {
        if (!is_array($entry) || empty($entry['cardId'])) continue;
        $cid = trim((string)$entry['cardId']);
        $cnt = isset($entry['count']) ? (int)$entry['count'] : 0;
        if (!preg_match('/^[a-zA-Z0-9\-_.]+$/', $cid) || $cnt < 1) {
            send_json(['error' => "Entrada de carta inválida: {$cid}"], 400);
        }
        if (!isset($ownedCards[$cid])) {
            send_json(['error' => "La carta {$cid} no está desbloqueada en tu colección."], 403);
        }
        if (isset($normalizedCards[$cid])) {
            $normalizedCards[$cid] += $cnt;
        } else {
            $normalizedCards[$cid] = $cnt;
            $cardIdsToCheck[] = $cid;
        }
        $totalCards += $cnt;
    }

    if ($totalCards > 60) {
        send_json(['error' => "Un mazo no puede tener más de 60 cartas (enviadas: {$totalCards})."], 400);
    }

    // Validar límite de 4 copias por carta (excepto Energías Básicas)
    if (!empty($cardIdsToCheck)) {
        $cardsMeta = load_cards_metadata_for_deck($cardIdsToCheck, $publicDir);
        foreach ($normalizedCards as $cid => $cnt) {
            if ($cnt > 4) {
                $meta = $cardsMeta[$cid] ?? null;
                $isBasicEnergy = $meta && (($meta['supertype'] ?? '') === 'Energy') && in_array('Basic', $meta['subtypes'] ?? [], true);
                if (!$isBasicEnergy) {
                    $cName = $meta['name'] ?? $cid;
                    send_json(['error' => "Regla TCG: máximo 4 copias permitidas para \"{$cName}\" (enviadas: {$cnt})."], 400);
                }
            }
        }
    }

    $cleanCardsList = [];
    foreach ($normalizedCards as $cid => $cnt) {
        $cleanCardsList[] = ['cardId' => $cid, 'count' => $cnt];
    }

    $freshUser = DB::findUserById($currentUser['id']);
    $normalVictories = $freshUser ? (int)$freshUser['normal_victories'] : 0;
    $unlockedCosmetics = get_deck_unlocked_cosmetics($freshUser);

    // 1. Validar Box Image
    if (!empty($boxImage)) {
        $boxes = [
            'Decks/pokeball.png',
            'Decks/superball.png',
            'Decks/ultraball.png',
            'Decks/masterball.png',
            'Decks/amorball.png',
            'Decks/parkball.png'
        ];
        $normalizedBox = (strpos($boxImage, 'Decks/') === 0) ? $boxImage : 'Decks/' . $boxImage;
        $boxIndex = array_search($normalizedBox, $boxes, true);
        if ($boxIndex === false) {
            send_json(['error' => 'Diseño de caja inválido.'], 400);
        }
        $isUnlockedBox = in_array($normalizedBox, $unlockedCosmetics, true);
        if ($boxIndex > 0 && $normalVictories < ($boxIndex * 10) && !$isUnlockedBox) {
            send_json(['error' => "Diseño de caja bloqueado. Requiere " . ($boxIndex * 10) . " victorias."], 403);
        }
        $boxImage = $normalizedBox;
    }

    // 2. Validar Coin Back
    if (!empty($coinBack)) {
        $defaultCoinBack = 'coin-back.png';
        $coinsDir = $publicDir . '/Assets/Coins';
        $files = file_exists($coinsDir) ? array_diff(scandir($coinsDir), ['.', '..']) : [];

        $backCoinsList = array_values(array_filter($files, function($f) {
            return in_array($f, ['coin-back.png', 'coin-back2.png', 'coin-back3.png'], true);
        }));
        sort($backCoinsList);

        $sortedBacks = [$defaultCoinBack];
        foreach ($backCoinsList as $c) {
            if ($c !== $defaultCoinBack) $sortedBacks[] = $c;
        }

        $coinBackFile = str_replace('Coins/', '', $coinBack);
        $backIndex = array_search($coinBackFile, $sortedBacks, true);
        if ($backIndex === false) {
            send_json(['error' => 'Cara de moneda back inválida.'], 400);
        }
        $normalizedCoinBack = 'Coins/' . $coinBackFile;
        $isUnlockedBack = in_array($normalizedCoinBack, $unlockedCosmetics, true);
        if ($backIndex > 0 && $normalVictories < ($backIndex * 10) && !$isUnlockedBack) {
            send_json(['error' => "Cara de moneda back bloqueada. Requiere " . ($backIndex * 10) . " victorias."], 403);
        }
        $coinBack = $normalizedCoinBack;
    }

    // 3. Validar Card Back (Sleeve)
    if (!empty($cardBack)) {
        $defaultSleeve = 'pokemon_card_backside.png';
        $sleevesDir = $publicDir . '/Assets/Sleeves';
        $files = file_exists($sleevesDir) ? array_diff(scandir($sleevesDir), ['.', '..']) : [];

        $sleevesList = array_values(array_filter($files, function($f) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true);
        }));
        sort($sleevesList);

        $allSleeves = [$defaultSleeve];
        foreach ($sleevesList as $s) {
            $allSleeves[] = 'Sleeves/' . $s;
        }

        $sleeveIndex = array_search($cardBack, $allSleeves, true);
        if ($sleeveIndex === false) {
            send_json(['error' => 'Funda (Sleeve) inválida.'], 400);
        }
        $isUnlockedSleeve = in_array($cardBack, $unlockedCosmetics, true);
        if ($sleeveIndex > 0 && $normalVictories < ($sleeveIndex * 3) && !$isUnlockedSleeve) {
            send_json(['error' => "Funda (Sleeve) bloqueada. Requiere " . ($sleeveIndex * 3) . " victorias."], 403);
        }
    }

    // 4. Validar Coin Front
    if (!empty($coinFront)) {
        $defaultCoinFront = 'Coins/show(62).png';
        $coinsDir = $publicDir . '/Assets/Coins';
        $iconsDir = $publicDir . '/Assets/Icons';

        $coinFiles = file_exists($coinsDir) ? array_diff(scandir($coinsDir), ['.', '..']) : [];
        $iconFiles = file_exists($iconsDir) ? array_diff(scandir($iconsDir), ['.', '..']) : [];

        $coinFrontsList = array_values(array_filter($coinFiles, function($f) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true) && !in_array($f, ['coin-back.png', 'coin-back2.png', 'coin-back3.png'], true);
        }));

        $iconFrontsList = array_values(array_filter($iconFiles, function($f) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true);
        }));

        $defaultCoinFileName = 'show(62).png';
        sort($coinFrontsList);
        sort($iconFrontsList);

        $allCoins = [$defaultCoinFront];
        foreach ($coinFrontsList as $c) {
            if ($c !== $defaultCoinFileName) $allCoins[] = 'Coins/' . $c;
        }
        foreach ($iconFrontsList as $i) {
            $allCoins[] = 'Icons/' . $i;
        }

        $coinFrontIndex = array_search($coinFront, $allCoins, true);
        if ($coinFrontIndex === false) {
            send_json(['error' => 'Cara de moneda front inválida.'], 400);
        }
        $isUnlockedFront = in_array($coinFront, $unlockedCosmetics, true);
        if ($coinFrontIndex > 0 && $normalVictories < ($coinFrontIndex * 3) && !$isUnlockedFront) {
            send_json(['error' => "Cara de moneda front bloqueada. Requiere " . ($coinFrontIndex * 3) . " victorias."], 403);
        }
    }

    $saved = DB::saveUserDeck($id, $currentUser['id'], $name, json_encode($cleanCardsList), $boxImage, $coinFront, $coinBack, $cardBack);
    send_json($saved);
}

// POST /api/decks/delete - Eliminar mazo de usuario
if ($method === 'POST' && strpos($uri, 'delete') !== false) {
    $body = get_json_body();
    $id = isset($body['id']) ? $body['id'] : '';
    if (empty($id)) send_json(['error' => 'Missing deck id'], 400);

    DB::deleteUserDeck($id, $currentUser['id']);
    send_json(['success' => true]);
}

send_json(['error' => 'Endpoint not found'], 404);
