<?php
// C:\xampp\htdocs\poketcg\api\online_duel.php
// Endpoint REST para Multijugador por HTTP Polling en WebHosting sin Consola (OWASP Secure)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../server/CardLoader.php';
require_once __DIR__ . '/../server/EffectEngine.php';
require_once __DIR__ . '/../server/EmblemEvaluator.php';
require_once __DIR__ . '/../server/ServerGameState.php';

require_once __DIR__ . '/auth.php';

send_cors_headers();

// 1. Verificar autenticación del usuario mediante token
if (!function_exists('get_authenticated_user')) {
    function get_authenticated_user() {
        $user = get_current_user_from_token();
        if (!$user) {
            send_json(['error' => 'Unauthorized or invalid session token'], 401);
        }
        return $user;
    }
}

// 2. Auxiliares de cola de mensajes
if (!function_exists('enqueue_message')) {
    function enqueue_message($userId, $msgType, $payload, $matchId = null) {
        DB::query(
            "INSERT INTO online_messages (match_id, user_id, msg_type, payload, created_at) VALUES (?, ?, ?, ?, NOW())",
            [$matchId, $userId, $msgType, json_encode($payload, JSON_UNESCAPED_UNICODE)]
        );
    }
}

if (!function_exists('fetch_user_messages')) {
    function fetch_user_messages($userId) {
        $messages = DB::query(
            "SELECT id, match_id, msg_type, payload FROM online_messages WHERE user_id = ? ORDER BY id ASC",
            [$userId]
        );

        if (!empty($messages)) {
            $ids = array_map(function($m) { return (int)$m['id']; }, $messages);
            $inClause = implode(',', $ids);
            DB::query("DELETE FROM online_messages WHERE id IN ($inClause)");
        }

        $result = [];
        foreach ($messages as $m) {
            $result[] = [
                'type' => $m['msg_type'],
                'payload' => json_decode($m['payload'], true)
            ];
        }
        return $result;
    }
}

if (!function_exists('expand_and_shuffle_deck')) {
    function expand_and_shuffle_deck($deckTemplate) {
        $flatDeck = [];
        foreach ($deckTemplate as $item) {
            $count = isset($item['count']) ? (int)$item['count'] : 1;
            for ($i = 0; $i < $count; $i++) {
                $flatDeck[] = ['cardId' => $item['cardId']];
            }
        }
        shuffle($flatDeck);
        return $flatDeck;
    }
}

if (!function_exists('can_play_ranked')) {
    function can_play_ranked($p1, $p2) {
        if ($p1['category'] === $p2['category']) return true;

        $c1 = $p1['category']; $l1 = (int)$p1['level'];
        $c2 = $p2['category']; $l2 = (int)$p2['level'];

        if (($c1 === 'Principiante' && $l1 === 3 && $c2 === 'Great' && $l2 === 1) ||
            ($c2 === 'Principiante' && $l2 === 3 && $c1 === 'Great' && $l1 === 1)) return true;

        if (($c1 === 'Great' && $l1 === 4 && $c2 === 'Experto' && $l2 === 1) ||
            ($c2 === 'Great' && $l2 === 4 && $c1 === 'Experto' && $l1 === 1)) return true;

        if (($c1 === 'Experto' && $l1 === 5 && $c2 === 'Veterano' && $l2 === 1) ||
            ($c2 === 'Experto' && $l2 === 5 && $c1 === 'Veterano' && $l1 === 1)) return true;

        if (($c1 === 'Veterano' && $l1 === 5 && $c2 === 'Ultra' && $l2 === 1) ||
            ($c2 === 'Veterano' && $l2 === 5 && $c1 === 'Ultra' && $l1 === 1)) return true;

        return false;
    }
}

if (!function_exists('start_http_match')) {
    function start_http_match($p1User, $p1DeckId, $p2User, $p2DeckId, $isRanked, $isPrivate) {
        $matchId = 'match-' . bin2hex(random_bytes(8));

        $d1 = DB::query('SELECT cards, box_image, coin_front, coin_back, card_back FROM decks WHERE id = ?', [$p1DeckId]);
        $d2 = DB::query('SELECT cards, box_image, coin_front, coin_back, card_back FROM decks WHERE id = ?', [$p2DeckId]);

        $deck1 = !empty($d1) ? (is_string($d1[0]['cards']) ? json_decode($d1[0]['cards'], true) : $d1[0]['cards']) : [];
        $deck2 = !empty($d2) ? (is_string($d2[0]['cards']) ? json_decode($d2[0]['cards'], true) : $d2[0]['cards']) : [];

        $deck1Custom = [
            'boxImage' => $d1[0]['box_image'] ?? 'Decks/pokeball.png',
            'coinFront' => $d1[0]['coin_front'] ?? 'Coins/show(62).png',
            'coinBack' => $d1[0]['coin_back'] ?? 'Coins/coin-back.png',
            'cardBack' => $d1[0]['card_back'] ?? 'pokemon_card_backside.png'
        ];
        $deck2Custom = [
            'boxImage' => $d2[0]['box_image'] ?? 'Decks/pokeball.png',
            'coinFront' => $d2[0]['coin_front'] ?? 'Coins/show(62).png',
            'coinBack' => $d2[0]['coin_back'] ?? 'Coins/coin-back.png',
            'cardBack' => $d2[0]['card_back'] ?? 'pokemon_card_backside.png'
        ];

        $shuffledDeck1 = expand_and_shuffle_deck($deck1);
        $shuffledDeck2 = expand_and_shuffle_deck($deck2);

        $goesFirstId = (rand(0, 1) === 1) ? $p1User['id'] : $p2User['id'];

        // Cancelar partidas activas anteriores y limpiar mensajes residuales de ambos usuarios
        DB::query("UPDATE online_matches SET status = 'cancelled' WHERE status = 'active' AND (p1_id IN (?, ?) OR p2_id IN (?, ?))", [$p1User['id'], $p2User['id'], $p1User['id'], $p2User['id']]);
        DB::query("DELETE FROM online_messages WHERE user_id IN (?, ?)", [$p1User['id'], $p2User['id']]);

        $gameState = new ServerGameState($matchId, $p1User['id'], $p1User['name'], $shuffledDeck1, $p2User['id'], $p2User['name'], $shuffledDeck2, $goesFirstId);

        $serializedState = base64_encode(serialize($gameState));

        DB::query(
            "INSERT INTO online_matches (id, p1_id, p2_id, p1_deck_id, p2_deck_id, is_ranked, is_private, game_state, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())",
            [$matchId, $p1User['id'], $p2User['id'], $p1DeckId, $p2DeckId, $isRanked ? 1 : 0, $isPrivate ? 1 : 0, $serializedState]
        );

        $u1State = $gameState->players[$p1User['id']];
        $u2State = $gameState->players[$p2User['id']];

        enqueue_message($p1User['id'], 'MATCH_START', [
            'matchId' => $matchId,
            'opponentName' => $p2User['name'],
            'localPlayerId' => $p1User['id'],
            'p1Id' => $gameState->p1Id,
            'p2Id' => $gameState->p2Id,
            'goesFirst' => ($goesFirstId === $p1User['id']),
            'isRanked' => $isRanked,
            'playerDeckCustom' => $deck1Custom,
            'opponentDeckCustom' => $deck2Custom,
            'hand' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u1State['hand']),
            'prizes' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u1State['prizes']),
            'deck' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u1State['deck']),
            'opponentHandSize' => count($u2State['hand']),
            'opponentPrizesSize' => count($u2State['prizes']),
            'opponentDeckSize' => count($u2State['deck'])
        ], $matchId);

        enqueue_message($p2User['id'], 'MATCH_START', [
            'matchId' => $matchId,
            'opponentName' => $p1User['name'],
            'localPlayerId' => $p2User['id'],
            'p1Id' => $gameState->p1Id,
            'p2Id' => $gameState->p2Id,
            'goesFirst' => ($goesFirstId === $p2User['id']),
            'isRanked' => $isRanked,
            'playerDeckCustom' => $deck2Custom,
            'opponentDeckCustom' => $deck1Custom,
            'hand' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u2State['hand']),
            'prizes' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u2State['prizes']),
            'deck' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u2State['deck']),
            'opponentHandSize' => count($u1State['hand']),
            'opponentPrizesSize' => count($u1State['prizes']),
            'opponentDeckSize' => count($u1State['deck'])
        ], $matchId);
    }
}

if (!function_exists('resolve_http_match_end')) {
    function resolve_http_match_end($matchRow, ServerGameState $gameState, $winnerId, $reason) {
        DB::query("UPDATE online_matches SET status = 'completed', winner_id = ?, reason = ? WHERE id = ?", [$winnerId, $reason, $matchRow['id']]);

        $p1User = DB::findUserById($matchRow['p1_id']);
        $p2User = DB::findUserById($matchRow['p2_id']);

        if (!$p1User || !$p2User) return;

        $duration = time() - $gameState->startTime;
        $isRanked = (bool)$matchRow['is_ranked'];
        $isPrivate = (bool)$matchRow['is_private'];

        $p1Result = ($p1User['id'] === $winnerId) ? 'won' : 'lost';
        $p2Result = ($p2User['id'] === $winnerId) ? 'won' : 'lost';

        $p1RankedData = null;
        $p2RankedData = null;

        if (!$isPrivate) {
            if ($isRanked) {
                DB::recordBattle($p1User['id'], $p2User['name'], $p1Result, $duration, true, $p1User['ranked_category'] ?? 'Principiante', $p1User['ranked_level'] ?? 1, $p2User['id'], $p2User['ranked_category'] ?? 'Principiante', $p2User['ranked_level'] ?? 1, 'Ranked Deck', $isPrivate);
                DB::recordBattle($p2User['id'], $p1User['name'], $p2Result, $duration, true, $p2User['ranked_category'] ?? 'Principiante', $p2User['ranked_level'] ?? 1, $p1User['id'], $p1User['ranked_category'] ?? 'Principiante', $p1User['ranked_level'] ?? 1, 'Ranked Deck', $isPrivate);

                $p1RankedData = DB::updateRankedStats($p1User['id'], $p1Result);
                $p2RankedData = DB::updateRankedStats($p2User['id'], $p2Result);
            } else {
                DB::recordBattle($p1User['id'], $p2User['name'], $p1Result, $duration, false, $p1User['ranked_category'] ?? 'Principiante', $p1User['ranked_level'] ?? 1, $p2User['id'], $p2User['ranked_category'] ?? 'Principiante', $p2User['ranked_level'] ?? 1, 'Casual Deck', $isPrivate);
                DB::recordBattle($p2User['id'], $p1User['name'], $p2Result, $duration, false, $p2User['ranked_category'] ?? 'Principiante', $p2User['ranked_level'] ?? 1, $p1User['id'], $p1User['ranked_category'] ?? 'Principiante', $p1User['ranked_level'] ?? 1, 'Casual Deck', $isPrivate);
            }
        }

        // Evaluación de emblemas
        EmblemEvaluator::evaluateUserEmblems($p1User['id'], $gameState->matchStats[$p1User['id']], $gameState->players[$p1User['id']], $p1Result, count($gameState->players[$p2User['id']]['prizes']), $gameState->turnNumber, $reason, count($gameState->players[$p1User['id']]['deck']), $isRanked, $isPrivate);
        EmblemEvaluator::evaluateUserEmblems($p2User['id'], $gameState->matchStats[$p2User['id']], $gameState->players[$p2User['id']], $p2Result, count($gameState->players[$p1User['id']]['prizes']), $gameState->turnNumber, $reason, count($gameState->players[$p2User['id']]['deck']), $isRanked, $isPrivate);

        $overMsg = function($wId, $rData) use ($reason, $isRanked) {
            return [
                'winnerId' => $wId,
                'reason' => $reason,
                'isRanked' => $isRanked,
                'rankedStats' => $rData ? [
                    'category' => $rData['ranked_category'],
                    'level' => $rData['ranked_level'],
                    'consecutiveWins' => $rData['consecutive_wins'],
                    'consecutiveLosses' => $rData['consecutive_losses'],
                    'masterRankedWins' => $rData['master_ranked_wins'],
                    'isPromotion' => !empty($rData['isPromotion']),
                    'promotionType' => $rData['promotionType'] ?? '',
                    'isDemotion' => !empty($rData['isDemotion']),
                    'demotionType' => $rData['demotionType'] ?? ''
                ] : null
            ];
        };

        enqueue_message($p1User['id'], 'MATCH_OVER', $overMsg($winnerId, $p1RankedData), $matchRow['id']);
        enqueue_message($p2User['id'], 'MATCH_OVER', $overMsg($winnerId, $p2RankedData), $matchRow['id']);
    }
}

// Limpieza de colas caducadas (housekeeping)
if (!function_exists('cleanup_expired_entries')) {
    function cleanup_expired_entries() {
        // Eliminar entradas de cola inactivas por más de 5 minutos
        DB::query("DELETE FROM online_queues WHERE updated_at < NOW() - INTERVAL 5 MINUTE");
        // Eliminar mensajes viejos leídos/abandonados (más de 10 minutos)
    }
}

if (!function_exists('process_matchmaking_queues')) {
    function process_matchmaking_queues() {
        // 1. Procesar Cola Normal (Casual)
        $normalQueued = DB::query("SELECT user_id, deck_id FROM online_queues WHERE queue_type = 'normal' ORDER BY id ASC");
        while (count($normalQueued) >= 2) {
            $p1Entry = array_shift($normalQueued);
            $p2Entry = array_shift($normalQueued);

            $p1User = DB::findUserById($p1Entry['user_id']);
            $p2User = DB::findUserById($p2Entry['user_id']);

            if ($p1User && $p2User) {
                DB::query("DELETE FROM online_queues WHERE user_id IN (?, ?)", [$p1User['id'], $p2User['id']]);
                start_http_match($p1User, $p1Entry['deck_id'], $p2User, $p2Entry['deck_id'], false, false);
            }
        }

        // 2. Procesar Cola Clasificada (Ranked)
        $rankedQueued = DB::query("SELECT user_id, deck_id, category, level FROM online_queues WHERE queue_type = 'ranked' ORDER BY id ASC");
        $matchedUserIds = [];

        for ($i = 0; $i < count($rankedQueued); $i++) {
            $p1 = $rankedQueued[$i];
            if (in_array($p1['user_id'], $matchedUserIds)) continue;

            for ($j = $i + 1; $j < count($rankedQueued); $j++) {
                $p2 = $rankedQueued[$j];
                if (in_array($p2['user_id'], $matchedUserIds)) continue;

                if (can_play_ranked($p1, $p2)) {
                    $p1User = DB::findUserById($p1['user_id']);
                    $p2User = DB::findUserById($p2['user_id']);

                    if ($p1User && $p2User) {
                        $matchedUserIds[] = $p1['user_id'];
                        $matchedUserIds[] = $p2['user_id'];
                        DB::query("DELETE FROM online_queues WHERE user_id IN (?, ?)", [$p1User['id'], $p2User['id']]);
                        start_http_match($p1User, $p1['deck_id'], $p2User, $p2['deck_id'], true, false);
                        break;
                    }
                }
            }
        }
    }
}

// -------------------------------------------------------------
// CONTROLADOR PRINCIPAL DE PETICIONES HTTP
// -------------------------------------------------------------
$user = get_authenticated_user();
$body = get_json_body();

$type = sanitize_string($body['action'] ?? ($body['type'] ?? ($_REQUEST['action'] ?? ($_REQUEST['type'] ?? 'POLL'))));
$payload = isset($body['payload']) && is_array($body['payload']) ? $body['payload'] : (isset($_REQUEST['payload']) && is_array($_REQUEST['payload']) ? $_REQUEST['payload'] : $_REQUEST);

cleanup_expired_entries();

switch ($type) {
    case 'JOIN_QUEUE':
        $deckId = sanitize_string($payload['deckId'] ?? '');
        DB::query("REPLACE INTO online_queues (user_id, deck_id, queue_type, updated_at) VALUES (?, ?, 'normal', NOW())", [$user['id'], $deckId]);
        process_matchmaking_queues();
        break;

    case 'JOIN_RANKED_QUEUE':
        $deckId = sanitize_string($payload['deckId'] ?? '');
        $cat = $user['ranked_category'] ?? 'Principiante';
        $lvl = (int)($user['ranked_level'] ?? 1);

        DB::query("REPLACE INTO online_queues (user_id, deck_id, queue_type, category, level, updated_at) VALUES (?, ?, 'ranked', ?, ?, NOW())", [$user['id'], $deckId, $cat, $lvl]);
        process_matchmaking_queues();
        break;

    case 'LEAVE_QUEUE':
    case 'LEAVE_RANKED_QUEUE':
        DB::query("DELETE FROM online_queues WHERE user_id = ?", [$user['id']]);
        break;

    case 'CREATE_PRIVATE_ROOM':
        $deckId = sanitize_string($payload['deckId'] ?? '');
        $password = sanitize_string($payload['password'] ?? '');
        $roomId = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        DB::query("INSERT INTO online_private_rooms (room_id, creator_id, deck_id, password, status, created_at) VALUES (?, ?, ?, ?, 'waiting', NOW())", [$roomId, $user['id'], $deckId, $password]);
        enqueue_message($user['id'], 'PRIVATE_ROOM_CREATED', ['roomId' => $roomId]);
        break;

    case 'JOIN_PRIVATE_ROOM':
        $roomId = strtoupper(sanitize_string($payload['roomId'] ?? ''));
        $deckId = sanitize_string($payload['deckId'] ?? '');
        $password = sanitize_string($payload['password'] ?? '');

        $rooms = DB::query("SELECT room_id, creator_id, deck_id, password, status FROM online_private_rooms WHERE room_id = ? AND status = 'waiting'", [$roomId]);
        $roomPass = !empty($rooms) ? trim($rooms[0]['password'] ?? '') : '';
        $inputPass = trim($password ?? '');

        if (empty($rooms)) {
            enqueue_message($user['id'], 'PRIVATE_ROOM_ERROR', ['message' => 'La sala privada no existe o ya no está disponible.']);
        } elseif ($roomPass !== $inputPass) {
            enqueue_message($user['id'], 'PRIVATE_ROOM_ERROR', ['message' => 'La contraseña ingresada no coincide con la contraseña de la sala privada.']);
        } elseif ($rooms[0]['creator_id'] === $user['id']) {
            enqueue_message($user['id'], 'PRIVATE_ROOM_ERROR', ['message' => 'No puedes unirte a tu propia sala.']);
        } else {
            $creatorUser = DB::findUserById($rooms[0]['creator_id']);
            if ($creatorUser) {
                DB::query("UPDATE online_private_rooms SET status = 'matched' WHERE room_id = ?", [$roomId]);
                start_http_match($creatorUser, $rooms[0]['deck_id'], $user, $deckId, false, true);
            }
        }
        break;

    case 'CANCEL_PRIVATE_ROOM':
        $roomId = sanitize_string($payload['roomId'] ?? '');
        DB::query("UPDATE online_private_rooms SET status = 'cancelled' WHERE room_id = ? AND creator_id = ?", [$roomId, $user['id']]);
        break;

    case 'GAME_ACTION':
        $matchRows = DB::query("SELECT id, p1_id, p2_id, is_ranked, is_private, game_state FROM online_matches WHERE status = 'active' AND (p1_id = ? OR p2_id = ?) ORDER BY id DESC LIMIT 1", [$user['id'], $user['id']]);
        if (!empty($matchRows)) {
            $matchRow = $matchRows[0];
            /** @var ServerGameState $gameState */
            $gameState = unserialize(base64_decode($matchRow['game_state']));

            if ($gameState) {
                $res = $gameState->processAction($user['id'], $payload);
                $updatedSerialized = base64_encode(serialize($gameState));
                DB::query("UPDATE online_matches SET game_state = ? WHERE id = ?", [$updatedSerialized, $matchRow['id']]);

                if (!$res['valid']) {
                    enqueue_message($user['id'], 'ACTION_REJECTED', [
                        'reason' => $res['reason'],
                        'action' => $payload,
                        'stateSnapshot' => $gameState->getSnapshot()
                    ], $matchRow['id']);
                } else {
                    $updatePayload = [
                        'events' => $res['events'],
                        'stateSnapshot' => $gameState->getSnapshot()
                    ];
                    enqueue_message($matchRow['p1_id'], 'STATE_UPDATE', $updatePayload, $matchRow['id']);
                    enqueue_message($matchRow['p2_id'], 'STATE_UPDATE', $updatePayload, $matchRow['id']);

                    if ($gameState->phase === 'game-over') {
                        resolve_http_match_end($matchRow, $gameState, $gameState->winnerId, $gameState->gameOverReason);
                    }
                }
            }
        }
        break;

    case 'GAME_OVER':
    case 'SURRENDER':
        $matchRows = DB::query("SELECT id, p1_id, p2_id, is_ranked, is_private, game_state FROM online_matches WHERE status = 'active' AND (p1_id = ? OR p2_id = ?) ORDER BY id DESC LIMIT 1", [$user['id'], $user['id']]);
        if (!empty($matchRows)) {
            $matchRow = $matchRows[0];
            /** @var ServerGameState $gameState */
            $gameState = unserialize(base64_decode($matchRow['game_state']));
            if ($gameState) {
                $res = $gameState->processAction($user['id'], ['actionType' => 'SURRENDER']);
                if ($res['valid']) {
                    resolve_http_match_end($matchRow, $gameState, $gameState->winnerId, $gameState->gameOverReason);
                }
            }
        }
        break;

    case 'SEND_CHAT':
        $text = sanitize_string($payload['text'] ?? '');
        $matchRows = DB::query("SELECT id, p1_id, p2_id FROM online_matches WHERE status = 'active' AND (p1_id = ? OR p2_id = ?) ORDER BY id DESC LIMIT 1", [$user['id'], $user['id']]);
        if (!empty($matchRows) && !empty($text)) {
            $oppId = ($user['id'] === $matchRows[0]['p1_id']) ? $matchRows[0]['p2_id'] : $matchRows[0]['p1_id'];
            enqueue_message($oppId, 'CHAT_MESSAGE', ['senderId' => $user['id'], 'senderName' => $user['name'], 'text' => $text], $matchRows[0]['id']);
        }
        break;

    case 'POLL':
    default:
        // No action required
        break;
}

// -------------------------------------------------------------
// RESPUESTA CON MENSAJES PENDIENTES
// -------------------------------------------------------------
process_matchmaking_queues();

// Obtener estadísticas de cola actuales
$normalQueueCount = 0;
$rankedQueueCount = 0;

$qRows = DB::query("SELECT queue_type, COUNT(*) as count FROM online_queues GROUP BY queue_type");
foreach ($qRows as $qR) {
    if ($qR['queue_type'] === 'normal') $normalQueueCount = (int)$qR['count'];
    if ($qR['queue_type'] === 'ranked') $rankedQueueCount = (int)$qR['count'];
}

$userMessages = fetch_user_messages($user['id']);

// Inyectar estado de cola en vivo para todos los usuarios
$userMessages[] = [
    'type' => 'QUEUE_STATUS',
    'payload' => ['onlineCount' => $normalQueueCount]
];
$userMessages[] = [
    'type' => 'RANKED_QUEUE_STATUS',
    'payload' => ['onlineCount' => $rankedQueueCount]
];

$activeMatch = DB::query("SELECT game_state FROM online_matches WHERE status = 'active' AND (p1_id = ? OR p2_id = ?) ORDER BY id DESC LIMIT 1", [$user['id'], $user['id']]);
$snapshot = null;
if (!empty($activeMatch)) {
    $gs = unserialize(base64_decode($activeMatch[0]['game_state']));
    if ($gs) $snapshot = $gs->getSnapshot();
}

send_json([
    'success' => true,
    'messages' => $userMessages,
    'snapshot' => $snapshot,
    'queueStats' => [
        'normal' => $normalQueueCount,
        'ranked' => $rankedQueueCount
    ]
]);
