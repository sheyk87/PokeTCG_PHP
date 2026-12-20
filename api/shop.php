<?php
// C:\xampp\htdocs\poketcg\api\shop.php
// Endpoints para Tienda Pokémon, Economía de PokeCoins, Desbloqueo de Cartas y Generador de Sobres (Pack Opening)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';

send_cors_headers();

$reqUri = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

// Helper para calcular precio de carta según rareza
function get_card_single_price($rarity) {
    $r = strtolower(trim((string)$rarity));
    if (strpos($r, 'secret') !== false || strpos($r, 'hyper') !== false || strpos($r, 'special illustration') !== false || strpos($r, 'illustration rare') !== false || strpos($r, 'crown') !== false || strpos($r, 'gold') !== false) {
        return 1800;
    }
    if (strpos($r, 'ultra') !== false || strpos($r, 'double') !== false || strpos($r, 'ace spec') !== false || strpos($r, 'radiant') !== false || strpos($r, 'promo') !== false) {
        return 900;
    }
    if (strpos($r, 'holo') !== false || strpos($r, 'prism') !== false || strpos($r, 'shiny') !== false) {
        return 450;
    }
    if (strpos($r, 'rare') !== false) {
        return 200;
    }
    if (strpos($r, 'uncommon') !== false) {
        return 75;
    }
    return 25; // Common por defecto
}

// Helper para calcular reembolso de PokeCoins al reciclar una carta repetida (Economía equilibrada: ~30-35% de retorno)
function get_card_duplicate_refund($rarity) {
    $r = strtolower(trim((string)$rarity));
    if (strpos($r, 'secret') !== false || strpos($r, 'hyper') !== false || strpos($r, 'special illustration') !== false || strpos($r, 'illustration rare') !== false || strpos($r, 'crown') !== false || strpos($r, 'gold') !== false) {
        return 100;
    }
    if (strpos($r, 'ultra') !== false || strpos($r, 'double') !== false || strpos($r, 'ace spec') !== false || strpos($r, 'radiant') !== false || strpos($r, 'promo') !== false) {
        return 50;
    }
    if (strpos($r, 'holo') !== false || strpos($r, 'prism') !== false || strpos($r, 'shiny') !== false) {
        return 25;
    }
    if (strpos($r, 'rare') !== false) {
        return 10;
    }
    if (strpos($r, 'uncommon') !== false) {
        return 3;
    }
    return 1; // Common por defecto (1 moneda de reciclaje)
}

// Helper para clasificar cartas por rareza para la apertura de sobres
function categorize_set_cards($setCards) {
    $buckets = [
        'common' => [],
        'uncommon' => [],
        'rare' => [],
        'rare_holo' => [],
        'ultra_rare' => [],
        'secret' => []
    ];

    foreach ($setCards as $c) {
        $r = strtolower(trim((string)($c['rarity'] ?? '')));
        if (strpos($r, 'secret') !== false || strpos($r, 'hyper') !== false || strpos($r, 'special illustration') !== false || strpos($r, 'illustration rare') !== false || strpos($r, 'crown') !== false || strpos($r, 'gold') !== false) {
            $buckets['secret'][] = $c;
        } elseif (strpos($r, 'ultra') !== false || strpos($r, 'double') !== false || strpos($r, 'ace spec') !== false || strpos($r, 'radiant') !== false) {
            $buckets['ultra_rare'][] = $c;
        } elseif (strpos($r, 'holo') !== false || strpos($r, 'prism') !== false || strpos($r, 'shiny') !== false) {
            $buckets['rare_holo'][] = $c;
        } elseif (strpos($r, 'rare') !== false) {
            $buckets['rare'][] = $c;
        } elseif (strpos($r, 'uncommon') !== false) {
            $buckets['uncommon'][] = $c;
        } else {
            $buckets['common'][] = $c;
        }
    }

    return $buckets;
}

// Generador de 1 sobre de 10 cartas con distribución física oficial
function generate_booster_pack($buckets, $allCards) {
    $pack = [];

    // 1. 5 Comunes
    $commonPool = !empty($buckets['common']) ? $buckets['common'] : $allCards;
    for ($i = 0; $i < 5; $i++) {
        $c = $commonPool[array_rand($commonPool)];
        $c['isFoil'] = false;
        $c['slotType'] = 'common';
        $pack[] = $c;
    }

    // 2. 3 Poco Comunes
    $uncommonPool = !empty($buckets['uncommon']) ? $buckets['uncommon'] : $allCards;
    for ($i = 0; $i < 3; $i++) {
        $c = $uncommonPool[array_rand($uncommonPool)];
        $c['isFoil'] = false;
        $c['slotType'] = 'uncommon';
        $pack[] = $c;
    }

    // 3. 1 Reverse Foil Slot (cualquier carta con acabado brillante inverso)
    $reversePool = $allCards;
    $revCard = $reversePool[array_rand($reversePool)];
    $revCard['isFoil'] = true;
    $revCard['isReverseFoil'] = true;
    $revCard['slotType'] = 'reverse_foil';
    $pack[] = $revCard;

    // 4. 1 Rare o Superior Slot (The Hit)
    $roll = random_int(1, 100);
    $hitCard = null;
    $hitType = 'rare';

    if ($roll <= 70) {
        // 70% Rare Regular
        if (!empty($buckets['rare'])) {
            $hitCard = $buckets['rare'][array_rand($buckets['rare'])];
            $hitType = 'rare';
        }
    } elseif ($roll <= 90) {
        // 20% Rare Holo
        if (!empty($buckets['rare_holo'])) {
            $hitCard = $buckets['rare_holo'][array_rand($buckets['rare_holo'])];
            $hitType = 'rare_holo';
        }
    } elseif ($roll <= 97) {
        // 7% Ultra Rare / EX / V
        if (!empty($buckets['ultra_rare'])) {
            $hitCard = $buckets['ultra_rare'][array_rand($buckets['ultra_rare'])];
            $hitType = 'ultra_rare';
        }
    } else {
        // 3% Secret / Dorada / Special Illustration
        if (!empty($buckets['secret'])) {
            $hitCard = $buckets['secret'][array_rand($buckets['secret'])];
            $hitType = 'secret';
        }
    }

    // Fallbacks si la categoría elegida está vacía en este set
    if (!$hitCard) {
        if (!empty($buckets['ultra_rare'])) {
            $hitCard = $buckets['ultra_rare'][array_rand($buckets['ultra_rare'])];
            $hitType = 'ultra_rare';
        } elseif (!empty($buckets['rare_holo'])) {
            $hitCard = $buckets['rare_holo'][array_rand($buckets['rare_holo'])];
            $hitType = 'rare_holo';
        } elseif (!empty($buckets['rare'])) {
            $hitCard = $buckets['rare'][array_rand($buckets['rare'])];
            $hitType = 'rare';
        } else {
            $hitCard = $allCards[array_rand($allCards)];
            $hitType = 'rare';
        }
    }

    $hitCard['isFoil'] = ($hitType !== 'rare');
    $hitCard['slotType'] = 'hit';
    $hitCard['hitTier'] = $hitType;
    $pack[] = $hitCard;

    return $pack;
}

// -------------------------------------------------------------
// ENDPOINTS DE LA TIENDA
// -------------------------------------------------------------

// Verificar usuario autenticado
$user = get_current_user_from_token();
if (!$user) {
    send_json(['error' => 'Unauthorized', 'message' => 'Debes iniciar sesión para acceder a la Tienda.'], 401);
}

// 1. GET /api/shop/collection (o ?action=collection)
if ($method === 'GET' && ($action === 'collection' || strpos($reqUri, 'shop/collection') !== false)) {
    try {
        $coins = DB::getUserCoins($user['id']);
        $tickets = DB::getUserBoosterTickets($user['id']);
        $collection = DB::getUserCollection($user['id']);
        send_json([
            'success' => true,
            'coins' => $coins,
            'boosterTickets' => $tickets,
            'unlockedCardIds' => $collection
        ]);
    } catch (Throwable $e) {
        send_json(['error' => $e->getMessage()], 500);
    }
}

// 2. POST /api/shop/buy-pack (o ?action=buy_pack)
if ($method === 'POST' && ($action === 'buy_pack' || strpos($reqUri, 'buy-pack') !== false || strpos($reqUri, 'buy_pack') !== false)) {
    $body = get_json_body();
    $setId = isset($body['setId']) ? trim($body['setId']) : '';
    $packType = isset($body['packType']) && $body['packType'] === 'box' ? 'box' : 'single';
    $paymentType = isset($body['paymentType']) && $body['paymentType'] === 'ticket' ? 'ticket' : 'coins';

    if (empty($setId) || !preg_match('/^[a-zA-Z0-9\-_.]+$/', $setId)) {
        send_json(['error' => 'Invalid set ID'], 400);
    }

    if ($paymentType === 'ticket') {
        $packType = 'single';
        $cost = 0;
        $packsCount = 1;
    } else {
        $cost = ($packType === 'box') ? 900 : 100;
        $packsCount = ($packType === 'box') ? 10 : 1;
    }

    // Verificar archivo del set
    $setFilePath = __DIR__ . "/../cards/en/{$setId}.json";
    if (!file_exists($setFilePath)) {
        send_json(['error' => "El set {$setId} no existe en la base de datos de cartas."], 404);
    }

    $setJson = file_get_contents($setFilePath);
    $setCards = json_decode($setJson, true);
    if (empty($setCards) || !is_array($setCards)) {
        send_json(['error' => "No se pudieron cargar las cartas del set {$setId}."], 500);
    }

    try {
        // Categorizar cartas
        $buckets = categorize_set_cards($setCards);
        $existingCollection = DB::getUserCollection($user['id']);
        $existingSet = array_flip($existingCollection);

        // Control de bloqueo: Si la colección ya está completada al 100%, no permitir comprar más sobres
        $totalInSet = count($setCards);
        $ownedInSet = 0;
        foreach ($setCards as $sc) {
            if (isset($existingSet[$sc['id']])) {
                $ownedInSet++;
            }
        }

        if ($totalInSet > 0 && $ownedInSet >= $totalInSet) {
            send_json([
                'error' => "¡Colección Completada! Ya posees el 100% de las cartas ({$ownedInSet}/{$totalInSet}) de la expansión {$setId}. No es necesario ni posible comprar más sobres de este set."
            ], 400);
        }

        $packs = [];
        $allPulledCards = [];
        $newCardsCount = 0;
        $totalRefundCoins = 0;

        for ($p = 0; $p < $packsCount; $p++) {
            $packCards = generate_booster_pack($buckets, $setCards);
            foreach ($packCards as &$c) {
                $isNew = !isset($existingSet[$c['id']]);
                $c['isNew'] = $isNew;
                if ($isNew) {
                    $existingSet[$c['id']] = true; // Marcar para siguientes cartas del mismo sobre/caja
                    $newCardsCount++;
                    $c['refundCoins'] = 0;
                } else {
                    $refund = get_card_duplicate_refund($c['rarity'] ?? 'Common');
                    $c['refundCoins'] = $refund;
                    $totalRefundCoins += $refund;
                }
                $allPulledCards[] = $c;
            }
            $packs[] = [
                'packIndex' => $p + 1,
                'cards' => $packCards
            ];
        }

        // Ejecutar transacción atómica de compra/canje en BD (incluyendo reembolso por repetidas)
        $txResult = DB::buyPackTransaction($user['id'], $setId, $packType, $paymentType, $cost, $allPulledCards, $totalRefundCoins);

        // Calcular si tras esta compra la colección quedó 100% completada
        $finalOwnedInSet = 0;
        foreach ($setCards as $sc) {
            if (isset($existingSet[$sc['id']])) {
                $finalOwnedInSet++;
            }
        }
        $isSetCompleted = ($totalInSet > 0 && $finalOwnedInSet >= $totalInSet);

        send_json([
            'success' => true,
            'packType' => $packType,
            'paymentType' => $paymentType,
            'setId' => $setId,
            'cost' => $cost,
            'coins' => $txResult['coins'],
            'boosterTickets' => $txResult['booster_tickets'],
            'newCardsCount' => $newCardsCount,
            'totalRefundCoins' => $totalRefundCoins,
            'packs' => $packs,
            'allPulledCards' => $allPulledCards,
            'isSetCompleted' => $isSetCompleted,
            'setOwnedCount' => $finalOwnedInSet,
            'setTotalCards' => $totalInSet
        ]);
    } catch (Throwable $e) {
        send_json(['error' => $e->getMessage()], 400);
    }
}

// 3. POST /api/shop/buy-single (o ?action=buy_single)
if ($method === 'POST' && ($action === 'buy_single' || strpos($reqUri, 'buy-single') !== false || strpos($reqUri, 'buy_single') !== false)) {
    $body = get_json_body();
    $cardId = isset($body['cardId']) ? trim((string)$body['cardId']) : '';
    $setId = isset($body['setId']) ? trim((string)$body['setId']) : '';

    if (empty($cardId) || !preg_match('/^[a-zA-Z0-9\-_.]+$/', $cardId)) {
        send_json(['error' => 'Invalid card ID'], 400);
    }

    // Derivar setId del prefijo de cardId si no fue enviado
    if (empty($setId) && strpos($cardId, '-') !== false) {
        $setId = substr($cardId, 0, strrpos($cardId, '-'));
    }

    // Resolver la carta y su rareza REAL directamente en el servidor (OWASP A04: nunca confiar en precio/rareza del cliente)
    $resolvedCard = null;
    if (!empty($setId) && preg_match('/^[a-zA-Z0-9\-_.]+$/', $setId)) {
        $setFilePath = __DIR__ . "/../cards/en/{$setId}.json";
        if (is_file($setFilePath)) {
            $setCards = json_decode((string)file_get_contents($setFilePath), true);
            if (is_array($setCards)) {
                foreach ($setCards as $sc) {
                    if (isset($sc['id']) && $sc['id'] === $cardId) {
                        $resolvedCard = $sc;
                        break;
                    }
                }
            }
        }
    }

    // Fallback: buscar por prefijo del cardId si el setId enviado no coincidía
    if (!$resolvedCard && strpos($cardId, '-') !== false) {
        $prefixSetId = substr($cardId, 0, strrpos($cardId, '-'));
        if ($prefixSetId !== $setId && preg_match('/^[a-zA-Z0-9\-_.]+$/', $prefixSetId)) {
            $fallbackPath = __DIR__ . "/../cards/en/{$prefixSetId}.json";
            if (is_file($fallbackPath)) {
                $setCards = json_decode((string)file_get_contents($fallbackPath), true);
                if (is_array($setCards)) {
                    foreach ($setCards as $sc) {
                        if (isset($sc['id']) && $sc['id'] === $cardId) {
                            $resolvedCard = $sc;
                            break;
                        }
                    }
                }
            }
        }
    }

    if (!$resolvedCard) {
        send_json(['error' => "La carta {$cardId} no existe en el catálogo oficial."], 404);
    }

    // Control de bloqueo: No permitir comprar si ya se posee la carta
    $existingCollection = DB::getUserCollection($user['id']);
    if (in_array($cardId, $existingCollection, true)) {
        send_json(['error' => "Ya posees la carta {$cardId} en tu colección."], 400);
    }

    $realRarity = isset($resolvedCard['rarity']) ? (string)$resolvedCard['rarity'] : 'Common';
    $cost = get_card_single_price($realRarity);

    try {
        $newCoins = DB::buySingleCardTransaction($user['id'], $cardId, $cost);
        send_json([
            'success' => true,
            'cardId' => $cardId,
            'rarity' => $realRarity,
            'cost' => $cost,
            'coins' => $newCoins,
            'message' => "¡Carta {$cardId} desbloqueada exitosamente!"
        ]);
    } catch (Throwable $e) {
        send_json(['error' => $e->getMessage()], 400);
    }
}

send_json(['error' => 'Endpoint not found'], 404);
