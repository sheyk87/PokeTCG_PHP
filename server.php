<?php
// C:\xampp\htdocs\poketcg\server.php
// Servidor Daemon de WebSockets en PHP Autoritativo en Tiempo Real para PokeTCG Duel Arena
// Ejecutar desde la consola de Windows o XAMPP con: php server.php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/server/CardLoader.php';
require_once __DIR__ . '/server/EffectEngine.php';
require_once __DIR__ . '/server/EmblemEvaluator.php';
require_once __DIR__ . '/server/ServerGameState.php';

set_time_limit(0);
ob_implicit_flush();

echo "===========================================================\n";
echo "  POKÉMON TCG DUEL ARENA - SERVIDORES WEBSOCKETS EN PHP\n";
echo "  Puerto: " . WS_PORT . "\n";
echo "===========================================================\n";

$host = '0.0.0.0';
$port = WS_PORT;

$serverSocket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
socket_set_option($serverSocket, SOL_SOCKET, SO_REUSEADDR, 1);
if (!@socket_bind($serverSocket, $host, $port)) {
    die("Error: No se pudo enlazar el socket al puerto {$port}. ¿Ya hay un proceso escuchando?\n");
}
socket_listen($serverSocket);

$clients = [$serverSocket];
$clientData = []; // socketId => ['socket' => resource, 'user' => array, 'matchId' => string, 'handshake' => bool]
$queue = [];      // Array de ['user' => array, 'deckId' => string, 'socketId' => string]
$rankedQueue = [];// Array de ['user' => array, 'deckId' => string, 'socketId' => string, 'category' => string, 'level' => int]
$matches = [];    // matchId => ['p1' => array, 'p2' => array, 'gameState' => ServerGameState, 'isRanked' => bool, 'isPrivate' => bool]
$privateRooms = []; // roomId => ['creator' => array, 'password' => string, 'deckId' => string, 'socketId' => string]

function generateSocketId($socket) {
    return (int)$socket;
}

// Handshake RFC 6455
function performHandshake($socket, $headers, $socketId, &$clientData) {
    if (preg_match("/Sec-WebSocket-Key:\s*(.*)\r\n/i", $headers, $matches)) {
        $key = trim($matches[1]);
        $acceptKey = base64_encode(pack('H*', sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11')));
        $upgrade  = "HTTP/1.1 101 Switching Protocols\r\n" .
                    "Upgrade: websocket\r\n" .
                    "Connection: Upgrade\r\n" .
                    "Sec-WebSocket-Accept: $acceptKey\r\n\r\n";
        socket_write($socket, $upgrade, strlen($upgrade));
        $clientData[$socketId]['handshake'] = true;

        // Extraer token de la URL si viene en la petición HTTP
        if (preg_match("/GET \/\?token=([^\s]+)/i", $headers, $tokenMatch) || preg_match("/GET \/ws\?token=([^\s]+)/i", $headers, $tokenMatch)) {
            $token = trim($tokenMatch[1]);
            $userRows = DB::query("SELECT user_id FROM sessions WHERE token = ?", [$token]);
            if (!empty($userRows)) {
                $user = DB::findUserById($userRows[0]['user_id']);
                if ($user) {
                    $clientData[$socketId]['user'] = $user;
                    echo "[Handshake] Cliente autenticado: {$user['name']} ({$user['id']})\n";
                }
            }
        }
        return true;
    }
    return false;
}

// Decodificar marco WebSocket
function unmaskFrame($payload) {
    $length = ord($payload[1]) & 127;
    if ($length === 126) {
        $masks = substr($payload, 4, 4);
        $data = substr($payload, 8);
    } elseif ($length === 127) {
        $masks = substr($payload, 10, 4);
        $data = substr($payload, 14);
    } else {
        $masks = substr($payload, 2, 4);
        $data = substr($payload, 6);
    }
    $text = '';
    for ($i = 0; $i < strlen($data); ++$i) {
        $text .= $data[$i] ^ $masks[$i % 4];
    }
    return $text;
}

// Codificar marco WebSocket para enviar
function maskFrame($text) {
    $b1 = 0x80 | (0x1 & 0x0f);
    $length = strlen($text);

    if ($length <= 125) {
        $header = pack('CC', $b1, $length);
    } elseif ($length > 125 && $length < 65536) {
        $header = pack('CCn', $b1, 126, $length);
    } else {
        $header = pack('CCN', $b1, 127, $length);
    }
    return $header . $text;
}

function sendToSocket($socket, $data) {
    $msg = is_array($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : $data;
    $frame = maskFrame($msg);
    @socket_write($socket, $frame, strlen($frame));
}

function broadcastQueueStatus(&$queue, &$clientData) {
    $count = count($queue);
    foreach ($queue as $q) {
        $sId = $q['socketId'];
        if (isset($clientData[$sId])) {
            sendToSocket($clientData[$sId]['socket'], [
                'type' => 'QUEUE_STATUS',
                'payload' => ['onlineCount' => $count]
            ]);
        }
    }
}

function broadcastRankedQueueStatus(&$rankedQueue, &$clientData) {
    $count = count($rankedQueue);
    foreach ($rankedQueue as $q) {
        $sId = $q['socketId'];
        if (isset($clientData[$sId])) {
            sendToSocket($clientData[$sId]['socket'], [
                'type' => 'RANKED_QUEUE_STATUS',
                'payload' => ['onlineCount' => $count]
            ]);
        }
    }
}

function expandAndShuffleDeck($deckTemplate) {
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

function canPlayRanked($p1, $p2) {
    if ($p1['category'] === $p2['category']) return true;

    $c1 = $p1['category']; $l1 = $p1['level'];
    $c2 = $p2['category']; $l2 = $p2['level'];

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

function tryMatchmaking(&$queue, &$matches, &$clientData) {
    if (count($queue) < 2) return;

    $p1Idx = 0;
    $p2Idx = -1;

    for ($i = 1; $i < count($queue); $i++) {
        if ($queue[$i]['user']['id'] !== $queue[$p1Idx]['user']['id']) {
            $p2Idx = $i;
            break;
        }
    }

    if ($p2Idx === -1) return;

    $p2 = array_splice($queue, $p2Idx, 1)[0];
    $p1 = array_splice($queue, $p1Idx, 1)[0];

    broadcastQueueStatus($queue, $clientData);
    startMatch($p1, $p2, false, false, $matches, $clientData);
}

function tryRankedMatchmaking(&$rankedQueue, &$matches, &$clientData) {
    if (count($rankedQueue) < 2) return;

    for ($i = 0; $i < count($rankedQueue); $i++) {
        $p1 = $rankedQueue[$i];
        $p2Idx = -1;

        for ($j = 0; $j < count($rankedQueue); $j++) {
            if ($j !== $i && $rankedQueue[$j]['user']['id'] !== $p1['user']['id'] && canPlayRanked($p1, $rankedQueue[$j])) {
                $p2Idx = $j;
                break;
            }
        }

        if ($p2Idx !== -1) {
            $p2 = array_splice($rankedQueue, $p2Idx, 1)[0];
            $p1Idx = array_search($p1, $rankedQueue);
            if ($p1Idx !== false) array_splice($rankedQueue, $p1Idx, 1);

            broadcastRankedQueueStatus($rankedQueue, $clientData);
            startMatch($p1, $p2, true, false, $matches, $clientData);
            return;
        }
    }
}

function startMatch($p1, $p2, $isRanked, $isPrivate, &$matches, &$clientData) {
    $matchId = 'match-' . bin2hex(random_bytes(8));

    $d1 = DB::query('SELECT cards, box_image, coin_front, coin_back, card_back FROM decks WHERE id = ?', [$p1['deckId']]);
    $d2 = DB::query('SELECT cards, box_image, coin_front, coin_back, card_back FROM decks WHERE id = ?', [$p2['deckId']]);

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

    $shuffledDeck1 = expandAndShuffleDeck($deck1);
    $shuffledDeck2 = expandAndShuffleDeck($deck2);

    $goesFirstId = (rand(0, 1) === 1) ? $p1['user']['id'] : $p2['user']['id'];

    $gameState = new ServerGameState($matchId, $p1['user']['id'], $p1['user']['name'], $shuffledDeck1, $p2['user']['id'], $p2['user']['name'], $shuffledDeck2, $goesFirstId);

    $matches[$matchId] = [
        'id' => $matchId,
        'p1' => $p1,
        'p2' => $p2,
        'gameState' => $gameState,
        'isRanked' => $isRanked,
        'isPrivate' => $isPrivate,
        'startTime' => time()
    ];

    if (isset($clientData[$p1['socketId']])) $clientData[$p1['socketId']]['matchId'] = $matchId;
    if (isset($clientData[$p2['socketId']])) $clientData[$p2['socketId']]['matchId'] = $matchId;

    $s1 = $clientData[$p1['socketId']]['socket'] ?? null;
    $s2 = $clientData[$p2['socketId']]['socket'] ?? null;

    $u1State = $gameState->players[$p1['user']['id']];
    $u2State = $gameState->players[$p2['user']['id']];

    if ($s1) {
        sendToSocket($s1, [
            'type' => 'MATCH_START',
            'payload' => [
                'matchId' => $matchId,
                'opponentName' => $p2['user']['name'],
                'localPlayerId' => $p1['user']['id'],
                'p1Id' => $gameState->p1Id,
                'p2Id' => $gameState->p2Id,
                'goesFirst' => ($goesFirstId === $p1['user']['id']),
                'isRanked' => $isRanked,
                'playerDeckCustom' => $deck1Custom,
                'opponentDeckCustom' => $deck2Custom,
                'hand' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u1State['hand']),
                'prizes' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u1State['prizes']),
                'deck' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u1State['deck']),
                'opponentHandSize' => count($u2State['hand']),
                'opponentPrizesSize' => count($u2State['prizes']),
                'opponentDeckSize' => count($u2State['deck'])
            ]
        ]);
    }

    if ($s2) {
        sendToSocket($s2, [
            'type' => 'MATCH_START',
            'payload' => [
                'matchId' => $matchId,
                'opponentName' => $p1['user']['name'],
                'localPlayerId' => $p2['user']['id'],
                'p1Id' => $gameState->p1Id,
                'p2Id' => $gameState->p2Id,
                'goesFirst' => ($goesFirstId === $p2['user']['id']),
                'isRanked' => $isRanked,
                'playerDeckCustom' => $deck2Custom,
                'opponentDeckCustom' => $deck1Custom,
                'hand' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u2State['hand']),
                'prizes' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u2State['prizes']),
                'deck' => array_map(function($c) { return ['cardId' => $c['card']['id'], 'instanceId' => $c['instanceId']]; }, $u2State['deck']),
                'opponentHandSize' => count($u1State['hand']),
                'opponentPrizesSize' => count($u1State['prizes']),
                'opponentDeckSize' => count($u1State['deck'])
            ]
        ]);
    }

    echo "[Matchmaker] Partida iniciada: {$p1['user']['name']} vs {$p2['user']['name']} (ID: {$matchId})\n";
}

function resolveMatchEnd($matchId, $winnerId, $reason, &$matches, &$clientData) {
    if (!isset($matches[$matchId])) return;
    $match = $matches[$matchId];
    unset($matches[$matchId]);

    $p1 = $match['p1'];
    $p2 = $match['p2'];
    $duration = time() - $match['startTime'];

    $p1Result = ($p1['user']['id'] === $winnerId) ? 'won' : 'lost';
    $p2Result = ($p2['user']['id'] === $winnerId) ? 'won' : 'lost';

    $p1RankedData = null;
    $p2RankedData = null;

    if ($match['isRanked']) {
        DB::recordBattle($p1['user']['id'], $p2['user']['name'], $p1Result, $duration, true, null, null, $p2['user']['id'], null, null, 'Ranked Deck', $match['isPrivate']);
        DB::recordBattle($p2['user']['id'], $p1['user']['name'], $p2Result, $duration, true, null, null, $p1['user']['id'], null, null, 'Ranked Deck', $match['isPrivate']);

        $p1RankedData = DB::updateRankedStats($p1['user']['id'], $p1Result);
        $p2RankedData = DB::updateRankedStats($p2['user']['id'], $p2Result);
    } else {
        DB::recordBattle($p1['user']['id'], $p2['user']['name'], $p1Result, $duration, false, null, null, $p2['user']['id'], null, null, 'Casual Deck', $match['isPrivate']);
        DB::recordBattle($p2['user']['id'], $p1['user']['name'], $p2Result, $duration, false, null, null, $p1['user']['id'], null, null, 'Casual Deck', $match['isPrivate']);
    }

    // Evaluación de emblemas autoritativa
    if ($match['gameState']) {
        $gs = $match['gameState'];
        EmblemEvaluator::evaluateUserEmblems($p1['user']['id'], $gs->matchStats[$p1['user']['id']], $gs->players[$p1['user']['id']], $p1Result, count($gs->players[$p2['user']['id']]['prizes']), $gs->turnNumber, $reason, count($gs->players[$p1['user']['id']]['deck']), $match['isRanked'], $match['isPrivate']);
        EmblemEvaluator::evaluateUserEmblems($p2['user']['id'], $gs->matchStats[$p2['user']['id']], $gs->players[$p2['user']['id']], $p2Result, count($gs->players[$p1['user']['id']]['prizes']), $gs->turnNumber, $reason, count($gs->players[$p2['user']['id']]['deck']), $match['isRanked'], $match['isPrivate']);
    }

    $s1 = $clientData[$p1['socketId']]['socket'] ?? null;
    $s2 = $clientData[$p2['socketId']]['socket'] ?? null;

    $overMsg = function($wId, $rData) use ($reason, $match) {
        return [
            'type' => 'MATCH_OVER',
            'payload' => [
                'winnerId' => $wId,
                'reason' => $reason,
                'isRanked' => $match['isRanked'],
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
            ]
        ];
    };

    if ($s1) sendToSocket($s1, $overMsg($winnerId, $p1RankedData));
    if ($s2) sendToSocket($s2, $overMsg($winnerId, $p2RankedData));

    echo "[Matchmaker] Partida finalizada: {$matchId}. Ganador: {$winnerId}\n";
}

// Bucle principal de eventos de Socket SELECT
while (true) {
    $read = $clients;
    $write = null;
    $except = null;

    if (socket_select($read, $write, $except, 0, 100000) < 1) {
        continue;
    }

    if (in_array($serverSocket, $read)) {
        $newSocket = socket_accept($serverSocket);
        $clients[] = $newSocket;
        $sId = generateSocketId($newSocket);
        $clientData[$sId] = ['socket' => $newSocket, 'user' => null, 'matchId' => null, 'handshake' => false];
        echo "[Socket] Nueva conexión aceptada (ID: {$sId})\n";

        $key = array_search($serverSocket, $read);
        unset($read[$key]);
    }

    foreach ($read as $socket) {
        $sId = generateSocketId($socket);
        $data = @socket_read($socket, 4096);

        if ($data === false || strlen($data) === 0) {
            // Desconexión
            echo "[Socket] Cliente desconectado (ID: {$sId})\n";
            $key = array_search($socket, $clients);
            if ($key !== false) unset($clients[$key]);

            // Limpieza de colas
            foreach ($queue as $qIdx => $q) {
                if ($q['socketId'] === $sId) array_splice($queue, $qIdx, 1);
            }
            foreach ($rankedQueue as $qIdx => $q) {
                if ($q['socketId'] === $sId) array_splice($rankedQueue, $qIdx, 1);
            }
            unset($clientData[$sId]);
            socket_close($socket);
            continue;
        }

        if (!$clientData[$sId]['handshake']) {
            performHandshake($socket, $data, $sId, $clientData);
            continue;
        }

        $text = unmaskFrame($data);
        if (empty($text)) continue;

        $msg = json_decode($text, true);
        if (!is_array($msg) || !isset($msg['type'])) continue;

        $type = $msg['type'];
        $payload = isset($msg['payload']) ? $msg['payload'] : [];
        $user = $clientData[$sId]['user'];

        if (!$user && isset($payload['token'])) {
            $uRows = DB::query("SELECT user_id FROM sessions WHERE token = ?", [$payload['token']]);
            if (!empty($uRows)) {
                $user = DB::findUserById($uRows[0]['user_id']);
                $clientData[$sId]['user'] = $user;
            }
        }

        if ($type === 'JOIN_QUEUE') {
            if (!$user) continue;
            $deckId = $payload['deckId'] ?? '';
            $queue[] = ['user' => $user, 'deckId' => $deckId, 'socketId' => $sId];
            broadcastQueueStatus($queue, $clientData);
            tryMatchmaking($queue, $matches, $clientData);
        }

        elseif ($type === 'JOIN_RANKED_QUEUE') {
            if (!$user) continue;
            $deckId = $payload['deckId'] ?? '';
            $rankedQueue[] = [
                'user' => $user,
                'deckId' => $deckId,
                'socketId' => $sId,
                'category' => $user['ranked_category'] ?? 'Principiante',
                'level' => (int)($user['ranked_level'] ?? 1)
            ];
            broadcastRankedQueueStatus($rankedQueue, $clientData);
            tryRankedMatchmaking($rankedQueue, $matches, $clientData);
        }

        elseif ($type === 'LEAVE_QUEUE') {
            foreach ($queue as $qIdx => $q) {
                if ($q['socketId'] === $sId) array_splice($queue, $qIdx, 1);
            }
            broadcastQueueStatus($queue, $clientData);
        }

        elseif ($type === 'LEAVE_RANKED_QUEUE') {
            foreach ($rankedQueue as $qIdx => $q) {
                if ($q['socketId'] === $sId) array_splice($rankedQueue, $qIdx, 1);
            }
            broadcastRankedQueueStatus($rankedQueue, $clientData);
        }

        elseif ($type === 'GAME_ACTION') {
            if (!$user) continue;
            $mId = $clientData[$sId]['matchId'] ?? null;
            if ($mId && isset($matches[$mId])) {
                $match = &$matches[$mId];
                $res = $match['gameState']->processAction($user['id'], $payload);

                $s1 = $clientData[$match['p1']['socketId']]['socket'] ?? null;
                $s2 = $clientData[$match['p2']['socketId']]['socket'] ?? null;

                if (!$res['valid']) {
                    sendToSocket($socket, [
                        'type' => 'ACTION_REJECTED',
                        'payload' => ['reason' => $res['reason'], 'action' => $payload, 'stateSnapshot' => $match['gameState']->getSnapshot()]
                    ]);
                } else {
                    $updateMsg = [
                        'type' => 'STATE_UPDATE',
                        'payload' => ['events' => $res['events'], 'stateSnapshot' => $match['gameState']->getSnapshot()]
                    ];
                    if ($s1) sendToSocket($s1, $updateMsg);
                    if ($s2) sendToSocket($s2, $updateMsg);

                    if ($match['gameState']->phase === 'game-over') {
                        resolveMatchEnd($mId, $match['gameState']->winnerId, $match['gameState']->gameOverReason, $matches, $clientData);
                    }
                }
            }
        }

        elseif ($type === 'GAME_OVER') {
            if (!$user) continue;
            $mId = $clientData[$sId]['matchId'] ?? null;
            if ($mId && isset($matches[$mId])) {
                $match = &$matches[$mId];
                $res = $match['gameState']->processAction($user['id'], ['actionType' => 'SURRENDER']);
                if ($res['valid']) {
                    resolveMatchEnd($mId, $match['gameState']->winnerId, $match['gameState']->gameOverReason, $matches, $clientData);
                }
            }
        }
    }
}
