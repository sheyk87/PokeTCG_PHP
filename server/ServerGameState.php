<?php
// C:\xampp\htdocs\poketcg\server\ServerGameState.php
// Motor autoritativo del estado de combate para PokeTCG Duel Arena (PHP Version)

require_once __DIR__ . '/CardLoader.php';
require_once __DIR__ . '/EffectEngine.php';

class ServerGameState {
    public $matchId;
    public $p1Id;
    public $p2Id;
    public $goesFirstId;
    public $turnOwnerId;
    public $phase; // 'setup', 'active', 'must-promote-p1', 'must-promote-p2', 'game-over'
    public $turnNumber;
    public $winnerId;
    public $gameOverReason;
    public $startTime;
    public $turnStartTime;
    public $lastActionTime;
    public $pendingTurnEnd;

    public $players = [];
    public $matchStats = [];

    public function __construct($matchId, $p1Id, $p1Name, $p1Deck, $p2Id, $p2Name, $p2Deck, $goesFirstId) {
        $this->matchId = $matchId;
        $this->p1Id = $p1Id;
        $this->p2Id = $p2Id;
        $this->goesFirstId = $goesFirstId;
        $this->turnOwnerId = $goesFirstId;
        $this->phase = 'setup';
        $this->turnNumber = 1;
        $this->winnerId = null;
        $this->gameOverReason = '';
        $this->startTime = time();
        $this->turnStartTime = time();
        $this->lastActionTime = time();
        $this->pendingTurnEnd = false;

        $this->players = [
            $p1Id => $this->initPlayerState($p1Id, $p1Name, $p1Deck),
            $p2Id => $this->initPlayerState($p2Id, $p2Name, $p2Deck)
        ];

        $this->matchStats = [
            $p1Id => $this->initMatchStats(),
            $p2Id => $this->initMatchStats()
        ];
    }

    private function initMatchStats() {
        return [
            'maxDamageDealt' => 0,
            'kosThisTurn' => 0,
            'maxKosInTurn' => 0,
            'benchKos' => 0,
            'healedDamage' => 0,
            'statusEffectsApplied' => 0,
            'energiesAttachedOrMovedThisTurn' => 0,
            'maxEnergiesAttachedOrMovedInTurn' => 0,
            'retreatsThisTurn' => 0,
            'maxRetreatsInTurn' => 0,
            'cardsDrawnOrSearchedThisTurn' => 0,
            'maxCardsDrawnOrSearchedInTurn' => 0,
            'coinHeadsStreak' => 0,
            'maxCoinHeadsStreak' => 0,
            'coinTailsStreak' => 0,
            'maxCoinTailsStreak' => 0,
            'evolutionsToStage2' => 0,
            'lastAttackerCardId' => null,
            'hadEpicComeback' => false,
            'survivedAt10Hp' => false
        ];
    }

    private function initPlayerState($playerId, $name, $shuffledDeck) {
        $loader = CardLoader::getInstance();
        $deck = [];
        foreach ($shuffledDeck as $idx => $entry) {
            $card = $loader->getCardById($entry['cardId']);
            if ($card) {
                $deck[] = [
                    'instanceId' => "{$playerId}-card-" . ($idx + 1),
                    'card' => $card,
                    'damage' => 0,
                    'attachedEnergy' => [],
                    'specialCondition' => null,
                    'turnPlaced' => 0
                ];
            }
        }

        $hand = [];
        for ($i = 0; $i < 7; $i++) {
            if (!empty($deck)) {
                $hand[] = array_shift($deck);
            }
        }

        $prizes = [];
        for ($i = 0; $i < 6; $i++) {
            if (!empty($deck)) {
                $prizes[] = array_shift($deck);
            }
        }

        return [
            'playerId' => $playerId,
            'name' => $name,
            'deck' => $deck,
            'hand' => $hand,
            'prizes' => $prizes,
            'discard' => [],
            'active' => null,
            'activeTrainer' => null,
            'bench' => [null, null, null, null, null],
            'energyAttachedThisTurn' => false,
            'retreatedThisTurn' => false
        ];
    }

    public function getPlayerState($playerId) {
        return isset($this->players[$playerId]) ? $this->players[$playerId] : null;
    }

    public function getOpponentState($playerId) {
        $opId = ($playerId === $this->p1Id) ? $this->p2Id : $this->p1Id;
        return isset($this->players[$opId]) ? $this->players[$opId] : null;
    }

    public function checkEnergyRequirements($costArray, $attachedEnergies) {
        if (empty($costArray)) return true;

        $required = [];
        foreach ($costArray as $type) {
            $required[$type] = ($required[$type] ?? 0) + 1;
        }

        $attached = [];
        foreach ($attachedEnergies as $eCard) {
            $name = $eCard['name'];
            if ($name === 'Double Colorless Energy') {
                $attached['Colorless'] = ($attached['Colorless'] ?? 0) + 2;
            } else {
                $type = str_replace(' Energy', '', $name);
                $attached[$type] = ($attached[$type] ?? 0) + 1;
            }
        }

        foreach ($required as $type => $reqCount) {
            if ($type !== 'Colorless') {
                $hasCount = $attached[$type] ?? 0;
                if ($hasCount < $reqCount) return false;
                $attached[$type] -= $reqCount;
            }
        }

        if (isset($required['Colorless'])) {
            $neededColorless = $required['Colorless'];
            $remainingTotal = 0;
            foreach ($attached as $type => $cnt) {
                $remainingTotal += $cnt;
            }
            if ($remainingTotal < $neededColorless) return false;
        }

        return true;
    }

    public function recordFlips($playerId, $flips) {
        if (!isset($this->matchStats[$playerId])) return;
        $pStats = &$this->matchStats[$playerId];
        foreach ($flips as $isHeads) {
            if ($isHeads) {
                $pStats['coinHeadsStreak']++;
                $pStats['coinTailsStreak'] = 0;
                if ($pStats['coinHeadsStreak'] > $pStats['maxCoinHeadsStreak']) {
                    $pStats['maxCoinHeadsStreak'] = $pStats['coinHeadsStreak'];
                }
            } else {
                $pStats['coinTailsStreak']++;
                $pStats['coinHeadsStreak'] = 0;
                if ($pStats['coinTailsStreak'] > $pStats['maxCoinTailsStreak']) {
                    $pStats['maxCoinTailsStreak'] = $pStats['coinTailsStreak'];
                }
            }
        }
    }

    public function processAction($playerId, $action) {
        if ($this->phase === 'game-over') {
            return ['valid' => false, 'reason' => 'La partida ya ha finalizado.'];
        }

        $this->lastActionTime = time();
        if (isset($action['action']) && is_array($action['action'])) {
            $action = $action['action'];
        }
        $actionType = isset($action['actionType']) ? $action['actionType'] : (isset($action['type']) ? $action['type'] : '');
        $player = &$this->players[$playerId];
        $opponent = &$this->players[($playerId === $this->p1Id) ? $this->p2Id : $this->p1Id];

        if ($actionType === 'SURRENDER') {
            return $this->handleSurrender($player);
        }

        if (strpos($actionType, 'MANUAL_') === 0) {
            if ($actionType === 'MANUAL_PASS_TURN') {
                if ($this->turnOwnerId !== $playerId) return ['valid' => false, 'reason' => 'No es tu turno.'];
                if ($this->phase !== 'active') return ['valid' => false, 'reason' => 'No puedes pasar turno durante la fase de preparación o promoción.'];
            }
            return $this->handleManualAction($player, $opponent, $action);
        }

        if ($this->phase === 'setup') {
            if (!in_array($actionType, ['PLACE_ACTIVE', 'PLACE_BENCH', 'MULLIGAN', 'MANUAL_CARD_MOVEMENT'])) {
                return ['valid' => false, 'reason' => "Acción no permitida en preparación: {$actionType}"];
            }
        }

        if ($this->phase === 'must-promote-p1' || $this->phase === 'must-promote-p2') {
            $mustId = ($this->phase === 'must-promote-p1') ? $this->p1Id : $this->p2Id;
            if ($playerId !== $mustId) return ['valid' => false, 'reason' => 'Debes esperar a que el oponente promueva su Pokémon.'];
            if ($actionType !== 'PROMOTE_BENCH') return ['valid' => false, 'reason' => 'Debes promover un Pokémon de la banca.'];
        }

        if ($this->phase === 'active' && $this->turnOwnerId !== $playerId) {
            return ['valid' => false, 'reason' => 'No es tu turno.'];
        }

        switch ($actionType) {
            case 'PLACE_ACTIVE': return $this->handlePlaceActive($player, $action);
            case 'PLACE_BENCH': return $this->handlePlaceBench($player, $action);
            case 'MULLIGAN': return $this->handleMulligan($player);
            case 'ATTACH_ENERGY': return $this->handleAttachEnergy($player, $action);
            case 'EVOLVE': return $this->handleEvolve($player, $action);
            case 'PLAY_TRAINER': return $this->handlePlayTrainer($player, $opponent, $action);
            case 'RETREAT': return $this->handleRetreat($player, $action);
            case 'ATTACK': return $this->handleAttack($player, $opponent, $action);
            case 'BENCH_TO_ACTIVE': return $this->handleBenchToActive($player, $action);
            case 'PROMOTE_BENCH': return $this->handlePromoteBench($player, $action);
            case 'END_TURN': return $this->handleEndTurn($player);
            default: return ['valid' => false, 'reason' => "Acción desconocida: {$actionType}"];
        }
    }

    private function handlePlaceActive(&$player, $action) {
        if ($player['active'] !== null) return ['valid' => false, 'reason' => 'Ya tienes un Pokémon Activo.'];
        $instId = $action['instanceId'];
        $handIdx = $this->findHandIndex($player['hand'], $instId);
        if ($handIdx === -1) return ['valid' => false, 'reason' => 'Carta no encontrada en tu mano.'];

        $cardInst = $player['hand'][$handIdx];
        $subtypes = $cardInst['card']['subtypes'] ?? (isset($cardInst['card']['subtype']) ? [$cardInst['card']['subtype']] : []);
        if (($cardInst['card']['supertype'] ?? '') !== 'Pokémon' || !in_array('Basic', $subtypes)) {
            return ['valid' => false, 'reason' => 'Solo puedes colocar un Pokémon Básico como activo.'];
        }

        array_splice($player['hand'], $handIdx, 1);
        $cardInst['turnPlaced'] = $this->turnNumber;
        $player['active'] = $cardInst;

        $this->checkSetupCompletion();
        return ['valid' => true, 'events' => [['type' => 'ACTIVE_PLACED', 'playerId' => $player['playerId'], 'instanceId' => $instId]]];
    }

    private function handlePlaceBench(&$player, $action) {
        $instId = $action['instanceId'];
        $slotIdx = isset($action['benchIndex']) ? (int)$action['benchIndex'] : -1;
        if ($slotIdx < 0 || $slotIdx > 4) return ['valid' => false, 'reason' => 'Posición de banca inválida.'];
        if ($player['bench'][$slotIdx] !== null) return ['valid' => false, 'reason' => 'Esa posición de la banca está ocupada.'];

        $handIdx = $this->findHandIndex($player['hand'], $instId);
        if ($handIdx === -1) return ['valid' => false, 'reason' => 'Carta no encontrada en tu mano.'];

        $cardInst = $player['hand'][$handIdx];
        if (($cardInst['card']['supertype'] ?? '') !== 'Pokémon' || ($cardInst['card']['subtype'] ?? '') !== 'Basic') {
            return ['valid' => false, 'reason' => 'Solo puedes colocar un Pokémon Básico en la banca.'];
        }

        array_splice($player['hand'], $handIdx, 1);
        $cardInst['turnPlaced'] = $this->turnNumber;
        $player['bench'][$slotIdx] = $cardInst;

        return ['valid' => true, 'events' => [['type' => 'BENCH_PLACED', 'playerId' => $player['playerId'], 'instanceId' => $instId, 'benchIndex' => $slotIdx]]];
    }

    private function handleMulligan(&$player) {
        $player['mulliganCount'] = ($player['mulliganCount'] ?? 0) + 1;
        $cardsToDraw = max(1, 7 - $player['mulliganCount']);

        foreach ($player['hand'] as $inst) {
            $player['deck'][] = $inst;
        }
        $player['hand'] = [];
        shuffle($player['deck']);

        for ($i = 0; $i < $cardsToDraw; $i++) {
            if (!empty($player['deck'])) {
                $player['hand'][] = array_shift($player['deck']);
            }
        }

        $hasBasic = false;
        foreach ($player['hand'] as $hCard) {
            $card = $hCard['card'] ?? null;
            if ($card && ($card['supertype'] ?? '') === 'Pokémon') {
                $st = $card['subtype'] ?? ($card['subtypes'][0] ?? '');
                if ($st === 'Basic') {
                    $hasBasic = true;
                    break;
                }
            }
        }

        if (!$hasBasic && (count($player['hand']) <= 1 || $player['mulliganCount'] >= 6)) {
            $this->phase = 'game-over';
            $this->winnerId = ($player['playerId'] === $this->p1Id) ? $this->p2Id : $this->p1Id;
            $this->gameOverReason = "{$player['name']} no tiene Pokémon Básicos en su mazo para iniciar el combate.";
        }

        return ['valid' => true, 'events' => [['type' => 'MULLIGAN_RESOLVED', 'playerId' => $player['playerId'], 'handSize' => count($player['hand']), 'hasBasic' => $hasBasic]]];
    }

    private function handleAttachEnergy(&$player, $action) {
        if ($player['energyAttachedThisTurn']) return ['valid' => false, 'reason' => 'Ya has unido una carta de Energía en este turno.'];

        $energyInstId = $action['energyInstanceId'];
        $targetInstId = $action['targetInstanceId'];

        $handIdx = $this->findHandIndex($player['hand'], $energyInstId);
        if ($handIdx === -1) return ['valid' => false, 'reason' => 'Energía no encontrada en tu mano.'];

        $energyCard = $player['hand'][$handIdx]['card'];
        if (($energyCard['supertype'] ?? '') !== 'Energy') return ['valid' => false, 'reason' => 'La carta seleccionada no es de Energía.'];

        $targetPkmn = $this->findPokemonByInstanceId($player, $targetInstId);
        if (!$targetPkmn) return ['valid' => false, 'reason' => 'Pokémon objetivo no encontrado en tu campo.'];

        array_splice($player['hand'], $handIdx, 1);
        $targetPkmn['attachedEnergy'][] = $energyCard;
        $player['energyAttachedThisTurn'] = true;

        $pStats = &$this->matchStats[$player['playerId']];
        $pStats['energiesAttachedOrMovedThisTurn']++;
        if ($pStats['energiesAttachedOrMovedThisTurn'] > $pStats['maxEnergiesAttachedOrMovedInTurn']) {
            $pStats['maxEnergiesAttachedOrMovedInTurn'] = $pStats['energiesAttachedOrMovedThisTurn'];
        }

        return ['valid' => true, 'events' => [['type' => 'ENERGY_ATTACHED', 'playerId' => $player['playerId'], 'energyInstanceId' => $energyInstId, 'targetInstanceId' => $targetInstId]]];
    }

    private function handleEvolve(&$player, $action) {
        $evolutionInstId = $action['evolutionInstanceId'];
        $targetInstId = $action['targetInstanceId'];

        $handIdx = $this->findHandIndex($player['hand'], $evolutionInstId);
        if ($handIdx === -1) return ['valid' => false, 'reason' => 'Carta de evolución no encontrada en tu mano.'];

        $evoCard = $player['hand'][$handIdx]['card'];
        if (($evoCard['supertype'] ?? '') !== 'Pokémon') return ['valid' => false, 'reason' => 'La carta elegida no es un Pokémon.'];

        $targetPkmn = &$this->findPokemonRefByInstanceId($player, $targetInstId);
        if (!$targetPkmn) return ['valid' => false, 'reason' => 'Pokémon objetivo no encontrado.'];

        if ($targetPkmn['turnPlaced'] === $this->turnNumber) {
            return ['valid' => false, 'reason' => 'No puedes evolucionar un Pokémon en el mismo turno en que fue jugado.'];
        }

        $evolvesFrom = isset($evoCard['evolvesFrom']) ? $evoCard['evolvesFrom'] : null;
        if (empty($evolvesFrom) || strcasecmp($evolvesFrom, $targetPkmn['card']['name']) !== 0) {
            return ['valid' => false, 'reason' => "{$evoCard['name']} no evoluciona de {$targetPkmn['card']['name']}."];
        }

        array_splice($player['hand'], $handIdx, 1);

        // Mantener energías y daño acumulado
        $targetPkmn['card'] = $evoCard;
        $targetPkmn['specialCondition'] = null; // Las condiciones especiales se curan al evolucionar
        $targetPkmn['turnPlaced'] = $this->turnNumber;

        if (($evoCard['subtype'] ?? '') === 'Stage 2') {
            $this->matchStats[$player['playerId']]['evolutionsToStage2']++;
        }

        return ['valid' => true, 'events' => [['type' => 'POKEMON_EVOLVED', 'playerId' => $player['playerId'], 'evolutionInstanceId' => $evolutionInstId, 'targetInstanceId' => $targetInstId]]];
    }

    private function handlePlayTrainer(&$player, &$opponent, $action) {
        $instId = $action['instanceId'];
        $handIdx = $this->findHandIndex($player['hand'], $instId);
        if ($handIdx === -1) return ['valid' => false, 'reason' => 'Entrenador no encontrado en tu mano.'];

        $trainerCard = $player['hand'][$handIdx]['card'];
        if (($trainerCard['supertype'] ?? '') !== 'Trainer') return ['valid' => false, 'reason' => 'La carta no es un Entrenador.'];

        $targetDetails = isset($action['targetDetails']) ? $action['targetDetails'] : null;

        $res = EffectEngine::executeTrainerEffect(
            $trainerCard['name'],
            $player,
            $opponent,
            $targetDetails,
            function(&$pState, $cnt) { return $this->drawCards($pState, $cnt); }
        );

        $playedCardInst = array_splice($player['hand'], $handIdx, 1)[0];
        if (!empty($player['activeTrainer'])) {
            $player['discard'][] = $player['activeTrainer'];
        }
        $player['activeTrainer'] = $playedCardInst;

        return ['valid' => true, 'events' => [['type' => 'TRAINER_PLAYED', 'playerId' => $player['playerId'], 'cardName' => $trainerCard['name'], 'details' => $res['details']]]];
    }

    private function handleRetreat(&$player, $action) {
        if ($player['retreatedThisTurn']) return ['valid' => false, 'reason' => 'Ya te has retirado en este turno.'];
        if ($player['active'] === null) return ['valid' => false, 'reason' => 'No tienes un Pokémon Activo.'];

        $benchIdx = isset($action['benchIndex']) ? (int)$action['benchIndex'] : -1;
        if (!isset($player['bench'][$benchIdx]) || $player['bench'][$benchIdx] === null) {
            return ['valid' => false, 'reason' => 'Posición de banca vacía o inválida.'];
        }

        $activePkmn = &$player['active'];
        $activeConds = self::normalizeConditions($activePkmn['specialCondition'] ?? null);
        if (in_array('paralyzed', $activeConds) || in_array('asleep', $activeConds)) {
            return ['valid' => false, 'reason' => 'Un Pokémon dormido o paralizado no puede retirarse.'];
        }

        $retreatCost = isset($activePkmn['card']['retreatCost']) ? count($activePkmn['card']['retreatCost']) : 0;
        if (count($activePkmn['attachedEnergy']) < $retreatCost) {
            return ['valid' => false, 'reason' => "Requiere {$retreatCost} de energía para retirarse."];
        }

        // Descartar costo de retirada
        for ($i = 0; $i < $retreatCost; $i++) {
            $discarded = array_pop($activePkmn['attachedEnergy']);
            $player['discard'][] = $discarded;
        }

        $oldActive = $player['active'];
        $newActive = $player['bench'][$benchIdx];

        $oldActive['specialCondition'] = null;
        $newActive['specialCondition'] = null;

        $player['active'] = $newActive;
        $player['bench'][$benchIdx] = $oldActive;
        $player['retreatedThisTurn'] = true;

        $pStats = &$this->matchStats[$player['playerId']];
        $pStats['retreatsThisTurn']++;
        if ($pStats['retreatsThisTurn'] > $pStats['maxRetreatsInTurn']) {
            $pStats['maxRetreatsInTurn'] = $pStats['retreatsThisTurn'];
        }

        return ['valid' => true, 'events' => [['type' => 'RETREATED', 'playerId' => $player['playerId'], 'benchIndex' => $benchIdx]]];
    }

    private function handleAttack(&$player, &$opponent, $action) {
        if ($player['active'] === null) return ['valid' => false, 'reason' => 'No tienes un Pokémon Activo para atacar.'];
        if ($opponent['active'] === null) return ['valid' => false, 'reason' => 'El oponente no tiene Pokémon Activo.'];

        $attackIdx = isset($action['attackIndex']) ? (int)$action['attackIndex'] : 0;
        $attacks = isset($player['active']['card']['attacks']) ? $player['active']['card']['attacks'] : [];

        if (!isset($attacks[$attackIdx])) return ['valid' => false, 'reason' => 'Ataque seleccionado inválido.'];

        $attack = $attacks[$attackIdx];
        if (!$this->checkEnergyRequirements($attack['cost'] ?? [], $player['active']['attachedEnergy'])) {
            return ['valid' => false, 'reason' => 'Energías insuficientes para realizar este ataque.'];
        }

        $activeConds = self::normalizeConditions($player['active']['specialCondition'] ?? null);
        if (in_array('asleep', $activeConds) || in_array('paralyzed', $activeConds)) {
            return ['valid' => false, 'reason' => 'Un Pokémon dormido o paralizado no puede atacar.'];
        }

        if (in_array('confused', $activeConds)) {
            $flip = (rand(0, 1) === 1);
            $this->recordFlips($player['playerId'], [$flip]);
            if (!$flip) {
                $player['active']['damage'] += 30;
                $hp = intval($player['active']['card']['hp'] ?? 0);
                $events = [[
                    'type' => 'CONFUSION_SELF_DAMAGE',
                    'playerId' => $player['playerId'],
                    'damage' => 30,
                    'message' => '¡El Pokémon está Confundido! Salió cruz en la moneda, el ataque no se realiza y recibe 30 puntos de daño a sí mismo.'
                ]];
                if ($hp > 0 && $player['active']['damage'] >= $hp) {
                    $events[] = $this->handleKnockout($opponent, $player, 'active', null);
                }
                $this->switchTurn();
                return ['valid' => true, 'events' => $events];
            }
        }

        $baseDmg = intval($attack['damage'] ?? 0);
        $events = [];

        // Procesar efectos de ataque
        $effects = EffectEngine::parseAttackText($attack['text'] ?? '');
        $finalDmg = $baseDmg;

        foreach ($effects as $eff) {
            if ($eff['type'] === 'coin_extra_damage') {
                $flips = [rand(0, 1) === 1];
                $this->recordFlips($player['playerId'], $flips);
                if ($flips[0]) $finalDmg += $eff['extraDmg'];
            } elseif ($eff['type'] === 'damage_multiplier') {
                $flips = [];
                $heads = 0;
                for ($c = 0; $c < $eff['coins']; $c++) {
                    $isH = rand(0, 1) === 1;
                    $flips[] = $isH;
                    if ($isH) $heads++;
                }
                $this->recordFlips($player['playerId'], $flips);
                $finalDmg = $heads * $eff['damagePerHead'];
            } elseif ($eff['type'] === 'direct_status') {
                $opponent['active']['specialCondition'] = $eff['condition'];
                $this->matchStats[$player['playerId']]['statusEffectsApplied']++;
            } elseif ($eff['type'] === 'coin_status') {
                $flips = [rand(0, 1) === 1];
                $this->recordFlips($player['playerId'], $flips);
                if ($flips[0]) {
                    $opponent['active']['specialCondition'] = $eff['condition'];
                    $this->matchStats[$player['playerId']]['statusEffectsApplied']++;
                }
            } elseif ($eff['type'] === 'self_damage') {
                $player['active']['damage'] += $eff['damage'];
            }
        }

        // Aplicar debilidades y resistencias
        $opCard = $opponent['active']['card'];
        $atkType = isset($player['active']['card']['types'][0]) ? $player['active']['card']['types'][0] : 'Colorless';

        if (isset($opCard['weaknesses'])) {
            foreach ($opCard['weaknesses'] as $w) {
                if ($w['type'] === $atkType) {
                    $finalDmg *= 2;
                }
            }
        }

        if (isset($opCard['resistances'])) {
            foreach ($opCard['resistances'] as $r) {
                if ($r['type'] === $atkType) {
                    $finalDmg = max(0, $finalDmg - 30);
                }
            }
        }

        $opponent['active']['damage'] += $finalDmg;
        $this->matchStats[$player['playerId']]['lastAttackerCardId'] = $player['active']['card']['id'];

        if ($finalDmg > $this->matchStats[$player['playerId']]['maxDamageDealt']) {
            $this->matchStats[$player['playerId']]['maxDamageDealt'] = $finalDmg;
        }

        $events[] = [
            'type' => 'ATTACK_PERFORMED',
            'attackerId' => $player['playerId'],
            'attackName' => $attack['name'],
            'damageDealt' => $finalDmg
        ];

        // Verificar KO en activo oponente
        $opHp = intval($opponent['active']['card']['hp'] ?? 0);
        if ($opponent['active']['damage'] >= $opHp) {
            $events[] = $this->handleKnockout($player, $opponent, 'active', null);
        }

        // Pasar el turno tras atacar si no hay KOs pendientes
        if ($this->phase === 'active') {
            $this->switchTurn();
        }

        return ['valid' => true, 'events' => $events];
    }

    private function handleKnockout(&$attacker, &$victim, $zone, $index) {
        $koCardInst = ($zone === 'active') ? $victim['active'] : $victim['bench'][$index];
        $victim['discard'][] = $koCardInst['card'];

        foreach ($koCardInst['attachedEnergy'] as $eCard) {
            $victim['discard'][] = $eCard;
        }

        if ($zone === 'active') {
            $victim['active'] = null;
        } else {
            $victim['bench'][$index] = null;
            $this->matchStats[$attacker['playerId']]['benchKos']++;
        }

        // Robar carta de premio
        if (!empty($attacker['prizes'])) {
            $prizeCard = array_shift($attacker['prizes']);
            $attacker['hand'][] = $prizeCard;
        }

        $this->matchStats[$attacker['playerId']]['kosThisTurn']++;

        // Verificar si la víctima se quedó sin premios (victoria por premios)
        if (empty($attacker['prizes'])) {
            $this->phase = 'game-over';
            $this->winnerId = $attacker['playerId'];
            $this->gameOverReason = '¡Ha tomado todas las cartas de premio!';
            return ['type' => 'GAME_OVER', 'winnerId' => $attacker['playerId'], 'reason' => $this->gameOverReason];
        }

        // Verificar si la víctima no tiene Pokémon en banca (victoria inmediata)
        $hasBench = false;
        foreach ($victim['bench'] as $b) {
            if ($b !== null) { $hasBench = true; break; }
        }

        if ($zone === 'active' && !$hasBench) {
            $this->phase = 'game-over';
            $this->winnerId = $attacker['playerId'];
            $this->gameOverReason = 'El oponente no tiene más Pokémon en combate.';
            return ['type' => 'GAME_OVER', 'winnerId' => $attacker['playerId'], 'reason' => $this->gameOverReason];
        }

        if ($zone === 'active' && $hasBench) {
            $this->phase = ($victim['playerId'] === $this->p1Id) ? 'must-promote-p1' : 'must-promote-p2';
        }

        return ['type' => 'KNOCKOUT', 'victimId' => $victim['playerId'], 'zone' => $zone, 'index' => $index];
    }

    private function handleBenchToActive(&$player, $action) {
        $benchIdx = (int)$action['benchIndex'];
        if (!isset($player['bench'][$benchIdx]) || $player['bench'][$benchIdx] === null) {
            return ['valid' => false, 'reason' => 'Posición de banca vacía.'];
        }

        $oldAct = $player['active'];
        $player['active'] = $player['bench'][$benchIdx];
        $player['bench'][$benchIdx] = $oldAct;

        return ['valid' => true, 'events' => [['type' => 'BENCH_PROMOTED', 'playerId' => $player['playerId'], 'benchIndex' => $benchIdx]]];
    }

    private function handlePromoteBench(&$player, $action) {
        $benchIdx = (int)$action['benchIndex'];
        if (!isset($player['bench'][$benchIdx]) || $player['bench'][$benchIdx] === null) {
            return ['valid' => false, 'reason' => 'Debes elegir un Pokémon válido de tu banca.'];
        }

        $player['active'] = $player['bench'][$benchIdx];
        $player['bench'][$benchIdx] = null;
        $this->phase = 'active';

        return ['valid' => true, 'events' => [['type' => 'NEW_ACTIVE_PROMOTED', 'playerId' => $player['playerId'], 'benchIndex' => $benchIdx]]];
    }

    private function handleEndTurn(&$player) {
        $this->switchTurn();
        return ['valid' => true, 'events' => [['type' => 'TURN_ENDED', 'playerId' => $player['playerId']]]];
    }

    private function handleSurrender(&$player) {
        $op = $this->getOpponentState($player['playerId']);
        $this->phase = 'game-over';
        $this->winnerId = $op['playerId'];
        $this->gameOverReason = "{$player['name']} se ha rendido.";

        return ['valid' => true, 'events' => [['type' => 'SURRENDERED', 'winnerId' => $op['playerId'], 'reason' => $this->gameOverReason]]];
    }

    private function findAndRemoveCardInstance(&$player, &$opponent, $instId) {
        if (empty($instId)) return null;

        // Search player hand
        foreach ($player['hand'] as $i => $card) {
            if (isset($card['instanceId']) && $card['instanceId'] === $instId) {
                array_splice($player['hand'], $i, 1);
                return $card;
            }
        }
        // Search player active
        if ($player['active'] && isset($player['active']['instanceId']) && $player['active']['instanceId'] === $instId) {
            $c = $player['active'];
            $player['active'] = null;
            return $c;
        }
        // Search player bench
        foreach ($player['bench'] as $i => $card) {
            if ($card && isset($card['instanceId']) && $card['instanceId'] === $instId) {
                $player['bench'][$i] = null;
                return $card;
            }
        }
        // Search player discard
        foreach ($player['discard'] as $i => $card) {
            $cId = is_array($card) ? ($card['instanceId'] ?? ($card['id'] ?? '')) : '';
            if ($cId === $instId) {
                array_splice($player['discard'], $i, 1);
                return is_array($card) ? $card : ['instanceId' => $instId, 'card' => CardLoader::getInstance()->getCardById($instId)];
            }
        }
        // Search player activeTrainer
        if (!empty($player['activeTrainer']) && isset($player['activeTrainer']['instanceId']) && $player['activeTrainer']['instanceId'] === $instId) {
            $c = $player['activeTrainer'];
            $player['activeTrainer'] = null;
            return $c;
        }
        // Search opponent activeTrainer
        if (!empty($opponent['activeTrainer']) && isset($opponent['activeTrainer']['instanceId']) && $opponent['activeTrainer']['instanceId'] === $instId) {
            $c = $opponent['activeTrainer'];
            $opponent['activeTrainer'] = null;
            return $c;
        }
        return null;
    }

    private function handleManualCardMovement(&$player, &$opponent, $action) {
        $instId = isset($action['cardInstanceId']) ? $action['cardInstanceId'] : '';
        $targetSide = isset($action['targetSide']) ? $action['targetSide'] : 'player';
        $targetZone = isset($action['targetZone']) ? $action['targetZone'] : 'active';
        $targetIndex = isset($action['targetIndex']) ? (int)$action['targetIndex'] : 0;

        if ($targetSide === 'opponent') {
            return ['valid' => false, 'reason' => 'No puedes mover ni modificar las cartas del oponente.'];
        }

        $targetPlayer = &$player;
        $cardInst = $this->findAndRemoveCardInstance($player, $opponent, $instId);

        if (!$cardInst) {
            return ['valid' => false, 'reason' => 'Carta no encontrada en ninguna zona.'];
        }

        if ($cardInst) {
            if ($targetZone === 'active') {
                if ($targetPlayer['active'] !== null) {
                    $oldActive = $targetPlayer['active'];
                    $targetPlayer['active'] = $cardInst;
                    $targetPlayer['hand'][] = $oldActive;
                } else {
                    $targetPlayer['active'] = $cardInst;
                }
            } elseif ($targetZone === 'bench') {
                if ($targetIndex >= 0 && $targetIndex < 5) {
                    if ($targetPlayer['bench'][$targetIndex] !== null) {
                        $oldBench = $targetPlayer['bench'][$targetIndex];
                        $targetPlayer['bench'][$targetIndex] = $cardInst;
                        $targetPlayer['hand'][] = $oldBench;
                    } else {
                        $targetPlayer['bench'][$targetIndex] = $cardInst;
                    }
                } else {
                    $targetPlayer['hand'][] = $cardInst;
                }
            } elseif ($targetZone === 'discard') {
                if (!empty($cardInst['attachedEnergy']) && is_array($cardInst['attachedEnergy'])) {
                    foreach ($cardInst['attachedEnergy'] as $eCard) {
                        $targetPlayer['discard'][] = $eCard;
                    }
                    $cardInst['attachedEnergy'] = [];
                }
                $targetPlayer['discard'][] = $cardInst;
            } elseif ($targetZone === 'hand') {
                if (!empty($cardInst['attachedEnergy']) && is_array($cardInst['attachedEnergy'])) {
                    foreach ($cardInst['attachedEnergy'] as $eCard) {
                        $targetPlayer['hand'][] = $eCard;
                    }
                    $cardInst['attachedEnergy'] = [];
                }
                $targetPlayer['hand'][] = $cardInst;
            } elseif ($targetZone === 'prizes') {
                $targetPlayer['prizes'][] = $cardInst;
            } elseif ($targetZone === 'deck') {
                $targetPlayer['deck'][] = $cardInst;
            } elseif ($targetZone === 'activeTrainer' || $targetZone === 'trainer') {
                if (!empty($targetPlayer['activeTrainer'])) {
                    $targetPlayer['discard'][] = $targetPlayer['activeTrainer'];
                }
                $targetPlayer['activeTrainer'] = $cardInst;
            }
        }

        $this->checkSetupCompletion();
        return ['valid' => true, 'events' => [['type' => 'MANUAL_ACTION_EXECUTED', 'action' => 'MANUAL_CARD_MOVEMENT']]];
    }

    public static function normalizeConditions($sc) {
        if (empty($sc)) return [];
        if (is_array($sc)) return array_values(array_filter($sc));
        if (is_string($sc)) return [$sc];
        return [];
    }

    private function handleManualStatusChange(&$player, &$opponent, $action) {
        $targetSide = isset($action['targetSide']) ? $action['targetSide'] : 'player';
        $targetZone = isset($action['targetZone']) ? $action['targetZone'] : 'active';
        $targetIndex = isset($action['targetIndex']) ? (int)$action['targetIndex'] : 0;
        $condition = isset($action['condition']) ? $action['condition'] : null;

        if ($targetSide === 'opponent') {
            return ['valid' => false, 'reason' => 'No puedes modificar los estados del oponente.'];
        }

        if ($targetZone === 'active') {
            $targetPkmn = &$player['active'];
        } elseif ($targetZone === 'bench' && isset($player['bench'][$targetIndex])) {
            $targetPkmn = &$player['bench'][$targetIndex];
        }

        if (!$targetPkmn) return ['valid' => false, 'reason' => 'Pokémon objetivo no encontrado.'];

        $currentConditions = self::normalizeConditions($targetPkmn['specialCondition'] ?? null);

        if (!$condition || $condition === 'none' || $condition === 'clear') {
            $targetPkmn['specialCondition'] = null;
        } else {
            $rotationConditions = ['asleep', 'paralyzed', 'confused'];
            if (in_array($condition, $rotationConditions)) {
                if (in_array($condition, $currentConditions)) {
                    $currentConditions = array_values(array_filter($currentConditions, function($c) use ($condition) {
                        return $c !== $condition;
                    }));
                } else {
                    $currentConditions = array_values(array_filter($currentConditions, function($c) use ($rotationConditions) {
                        return !in_array($c, $rotationConditions);
                    }));
                    $currentConditions[] = $condition;
                }
            } else {
                if (in_array($condition, $currentConditions)) {
                    $currentConditions = array_values(array_filter($currentConditions, function($c) use ($condition) {
                        return $c !== $condition;
                    }));
                } else {
                    $currentConditions[] = $condition;
                }
            }
            $targetPkmn['specialCondition'] = $currentConditions;
        }

        return ['valid' => true, 'events' => [['type' => 'SPECIAL_CONDITION_CHANGED', 'playerId' => $player['playerId']]]];
    }

    private function handleManualDamageChange(&$player, &$opponent, $action) {
        $targetSide = isset($action['targetSide']) ? $action['targetSide'] : 'player';
        $targetZone = isset($action['targetZone']) ? $action['targetZone'] : 'active';
        $targetIndex = isset($action['targetIndex']) ? (int)$action['targetIndex'] : 0;
        $amount = isset($action['amount']) ? (int)$action['amount'] : 0;

        if ($targetSide === 'opponent') {
            return ['valid' => false, 'reason' => 'No puedes modificar el daño del Pokémon del oponente.'];
        }

        if ($targetZone === 'active') {
            $targetPkmn = &$player['active'];
        } elseif ($targetZone === 'bench' && isset($player['bench'][$targetIndex])) {
            $targetPkmn = &$player['bench'][$targetIndex];
        }

        if (!$targetPkmn) return ['valid' => false, 'reason' => 'Pokémon objetivo no encontrado.'];

        $targetPkmn['damage'] = max(0, intval($targetPkmn['damage']) + $amount);

        // Verificar KO manual
        $hp = intval($targetPkmn['card']['hp'] ?? 0);
        if ($hp > 0 && $targetPkmn['damage'] >= $hp) {
            if ($targetSide === 'opponent') {
                $attacker = &$player;
            } else {
                $attacker = &$opponent;
            }
            $this->handleKnockout($attacker, $targetPlayer, $targetZone, $targetIndex);
        }

        return ['valid' => true, 'events' => [['type' => 'DAMAGE_CHANGED', 'targetSide' => $targetSide, 'targetZone' => $targetZone, 'damage' => $targetPkmn['damage']]]];
    }

    private function handleManualAction(&$player, &$opponent, $action) {
        $aType = $action['actionType'];
        if ($aType === 'MANUAL_PASS_TURN') {
            $this->switchTurn();
            return ['valid' => true, 'events' => [['type' => 'TURN_PASSED_MANUALLY', 'playerId' => $player['playerId']]]];
        }
        if ($aType === 'MANUAL_CARD_MOVEMENT') {
            return $this->handleManualCardMovement($player, $opponent, $action);
        }
        if ($aType === 'MANUAL_STATUS_CHANGE') {
            return $this->handleManualStatusChange($player, $opponent, $action);
        }
        if ($aType === 'MANUAL_DAMAGE_CHANGE') {
            return $this->handleManualDamageChange($player, $opponent, $action);
        }
        if ($aType === 'MANUAL_ATTACH_ENERGY') {
            return $this->handleManualAttachEnergy($player, $opponent, $action);
        }
        if ($aType === 'MANUAL_DISCARD_ENERGY') {
            return $this->handleManualDiscardEnergy($player, $opponent, $action);
        }
        if ($aType === 'MANUAL_DRAW') {
            $count = isset($action['count']) ? (int)$action['count'] : 1;
            $drawn = $this->drawCards($player, $count);
            return ['valid' => true, 'events' => [['type' => 'MANUAL_DRAW_RESOLVED', 'playerId' => $player['playerId'], 'count' => count($drawn)]]];
        }
        if ($aType === 'MANUAL_TAKE_PRIZE') {
            $prizeIdx = isset($action['prizeIndex']) ? (int)$action['prizeIndex'] : 0;
            if (isset($player['prizes'][$prizeIdx])) {
                $pCard = array_splice($player['prizes'], $prizeIdx, 1);
                if (!empty($pCard)) {
                    $player['hand'][] = $pCard[0];
                }
            }
            return ['valid' => true, 'events' => [['type' => 'MANUAL_TAKE_PRIZE_RESOLVED', 'playerId' => $player['playerId']]]];
        }
        if ($aType === 'MANUAL_EVOLVE') {
            return $this->handleManualEvolveAction($player, $opponent, $action);
        }
        if ($aType === 'MANUAL_EXAMINE_DECK') {
            return ['valid' => true, 'events' => [['type' => 'DECK_EXAMINED', 'playerId' => $player['playerId']]]];
        }
        if ($aType === 'MANUAL_SHUFFLE') {
            shuffle($player['deck']);
            return ['valid' => true, 'events' => [['type' => 'MANUAL_SHUFFLE_RESOLVED', 'playerId' => $player['playerId']]]];
        }
        if ($aType === 'MANUAL_FLIP_COIN') {
            $flip = (random_int(0, 1) === 1);
            $this->recordFlips($player['playerId'], [$flip]);
            return ['valid' => true, 'events' => [['type' => 'COIN_FLIPPED', 'playerId' => $player['playerId'], 'isHeads' => $flip]]];
        }
        return ['valid' => true, 'events' => [['type' => 'MANUAL_ACTION_EXECUTED', 'action' => $aType]]];
    }

    private function handleManualAttachEnergy(&$player, &$opponent, $action) {
        $targetSide = isset($action['targetSide']) ? $action['targetSide'] : 'player';
        if ($targetSide === 'opponent') {
            return ['valid' => false, 'reason' => 'No puedes unir energías al oponente.'];
        }
        $handInstId = isset($action['handCardInstanceId']) ? $action['handCardInstanceId'] : ($action['cardInstanceId'] ?? '');
        $targetZone = isset($action['targetZone']) ? $action['targetZone'] : 'active';
        $targetIndex = isset($action['targetIndex']) ? (int)$action['targetIndex'] : 0;

        $handIdx = $this->findHandIndex($player['hand'], $handInstId);
        if ($handIdx === -1) return ['valid' => false, 'reason' => 'Carta de energía no encontrada en tu mano.'];

        $energyInst = array_splice($player['hand'], $handIdx, 1)[0];

        if ($targetZone === 'active') {
            $targetPkmn = &$player['active'];
        } elseif ($targetZone === 'bench' && isset($player['bench'][$targetIndex])) {
            $targetPkmn = &$player['bench'][$targetIndex];
        } else {
            $targetPkmn = null;
        }

        if ($targetPkmn !== null) {
            if (!isset($targetPkmn['attachedEnergy']) || !is_array($targetPkmn['attachedEnergy'])) {
                $targetPkmn['attachedEnergy'] = [];
            }
            $targetPkmn['attachedEnergy'][] = $energyInst;
        } else {
            $player['hand'][] = $energyInst;
        }

        return ['valid' => true, 'events' => [['type' => 'MANUAL_ATTACH_ENERGY_RESOLVED', 'playerId' => $player['playerId']]]];
    }

    private function handleManualDiscardEnergy(&$player, &$opponent, $action) {
        $targetSide = isset($action['targetSide']) ? $action['targetSide'] : 'player';
        $targetZone = isset($action['targetZone']) ? $action['targetZone'] : 'active';
        $targetIndex = isset($action['targetIndex']) ? (int)$action['targetIndex'] : 0;
        $energyIndex = isset($action['energyIndex']) ? (int)$action['energyIndex'] : 0;
        $destZone = isset($action['destinationZone']) ? $action['destinationZone'] : (isset($action['destination']) ? $action['destination'] : 'discard');

        if ($targetSide === 'opponent') {
            return ['valid' => false, 'reason' => 'No puedes desvincular energías del oponente.'];
        }

        $targetPlayer = &$player;
        if ($targetZone === 'active') {
            $targetPkmn = &$player['active'];
        } elseif ($targetZone === 'bench' && isset($player['bench'][$targetIndex])) {
            $targetPkmn = &$player['bench'][$targetIndex];
        }

        if (isset($targetPkmn) && $targetPkmn && isset($targetPkmn['attachedEnergy'][$energyIndex])) {
            $discarded = array_splice($targetPkmn['attachedEnergy'], $energyIndex, 1);
            if (!empty($discarded)) {
                if ($destZone === 'hand') {
                    $targetPlayer['hand'][] = $discarded[0];
                } else {
                    $targetPlayer['discard'][] = $discarded[0];
                }
            }
        }

        return ['valid' => true, 'events' => [['type' => 'MANUAL_DISCARD_ENERGY_RESOLVED', 'playerId' => $player['playerId']]]];
    }

    private function handleManualEvolveAction(&$player, &$opponent, $action) {
        $evoInstId = isset($action['evolutionInstanceId']) ? $action['evolutionInstanceId'] : ($action['cardInstanceId'] ?? '');
        $targetSide = isset($action['targetSide']) ? $action['targetSide'] : 'player';
        $targetZone = isset($action['targetZone']) ? $action['targetZone'] : 'active';
        $targetIndex = isset($action['targetIndex']) ? (int)$action['targetIndex'] : 0;

        $evoCard = $this->findAndRemoveCardInstance($player, $opponent, $evoInstId);

        if ($targetSide === 'opponent') {
            if ($targetZone === 'active') {
                $targetPkmn = &$opponent['active'];
            } elseif ($targetZone === 'bench' && isset($opponent['bench'][$targetIndex])) {
                $targetPkmn = &$opponent['bench'][$targetIndex];
            }
        } else {
            if ($targetZone === 'active') {
                $targetPkmn = &$player['active'];
            } elseif ($targetZone === 'bench' && isset($player['bench'][$targetIndex])) {
                $targetPkmn = &$player['bench'][$targetIndex];
            }
        }

        if (isset($targetPkmn) && $targetPkmn && $evoCard) {
            $targetPkmn['card'] = $evoCard['card'] ?? $evoCard;
            $targetPkmn['specialCondition'] = null;
        }

        return ['valid' => true, 'events' => [['type' => 'MANUAL_EVOLVE_RESOLVED', 'playerId' => $player['playerId']]]];
    }

    private function processPokemonCheckup() {
        foreach ([$this->p1Id, $this->p2Id] as $pid) {
            $player = &$this->players[$pid];
            if (!$player['active']) continue;

            $conds = self::normalizeConditions($player['active']['specialCondition'] ?? null);
            if (empty($conds)) continue;

            $newConds = $conds;

            // 1. Envenenado (Poisoned): 10 de daño entre turnos
            if (in_array('poisoned', $conds)) {
                $player['active']['damage'] += 10;
            }

            // 2. Quemado (Burned): 20 de daño entre turnos + lanzamiento de moneda para curar
            if (in_array('burned', $conds)) {
                $player['active']['damage'] += 20;
                $flip = (rand(0, 1) === 1);
                if ($flip) {
                    $newConds = array_values(array_filter($newConds, function($c) { return $c !== 'burned'; }));
                }
            }

            // 3. Dormido (Asleep): Lanzamiento de moneda para despertar entre turnos
            if (in_array('asleep', $conds)) {
                $flip = (rand(0, 1) === 1);
                if ($flip) {
                    $newConds = array_values(array_filter($newConds, function($c) { return $c !== 'asleep'; }));
                }
            }

            // 4. Paralizado (Paralyzed): Se cura automáticamente tras el turno de su dueño durante el chequeo
            if (in_array('paralyzed', $conds) && $this->turnOwnerId === $pid) {
                $newConds = array_values(array_filter($newConds, function($c) { return $c !== 'paralyzed'; }));
            }

            $player['active']['specialCondition'] = empty($newConds) ? null : (count($newConds) === 1 ? $newConds[0] : $newConds);

            // Verificar si el daño de Chequeo Pokémon provocó un KO
            $hp = intval($player['active']['card']['hp'] ?? 0);
            if ($hp > 0 && $player['active']['damage'] >= $hp) {
                $opId = ($pid === $this->p1Id) ? $this->p2Id : $this->p1Id;
                $this->handleKnockout($this->players[$opId], $player, 'active', null);
            }
        }
    }

    private function switchTurn() {
        // Ejecutar Chequeo Pokémon antes de alternar de jugador
        $this->processPokemonCheckup();

        $this->turnOwnerId = ($this->turnOwnerId === $this->p1Id) ? $this->p2Id : $this->p1Id;
        $this->turnNumber++;
        $this->turnStartTime = time();

        $activePlayer = &$this->players[$this->turnOwnerId];
        $activePlayer['energyAttachedThisTurn'] = false;
        $activePlayer['retreatedThisTurn'] = false;

        $pStats = &$this->matchStats[$this->turnOwnerId];
        $pStats['kosThisTurn'] = 0;
        $pStats['energiesAttachedOrMovedThisTurn'] = 0;
        $pStats['retreatsThisTurn'] = 0;
        $pStats['cardsDrawnOrSearchedThisTurn'] = 0;

        // Robar carta al inicio del turno
        if (!empty($activePlayer['deck'])) {
            $drawn = array_shift($activePlayer['deck']);
            $activePlayer['hand'][] = $drawn;
        } else {
            // Mazo agotado (Deck Out)
            $this->phase = 'game-over';
            $this->winnerId = ($this->turnOwnerId === $this->p1Id) ? $this->p2Id : $this->p1Id;
            $this->gameOverReason = "{$activePlayer['name']} no tiene más cartas en el mazo (Deck Out).";
        }
    }

    private function checkSetupCompletion() {
        if ($this->players[$this->p1Id]['active'] !== null && $this->players[$this->p2Id]['active'] !== null) {
            $this->phase = 'active';
        }
    }

    private function drawCards(&$player, $count) {
        $drawn = [];
        for ($i = 0; $i < $count; $i++) {
            if (!empty($player['deck'])) {
                $c = array_shift($player['deck']);
                $player['hand'][] = $c;
                $drawn[] = $c['card']['id'];
            }
        }
        $pStats = &$this->matchStats[$player['playerId']];
        $pStats['cardsDrawnOrSearchedThisTurn'] += count($drawn);
        if ($pStats['cardsDrawnOrSearchedThisTurn'] > $pStats['maxCardsDrawnOrSearchedInTurn']) {
            $pStats['maxCardsDrawnOrSearchedInTurn'] = $pStats['cardsDrawnOrSearchedThisTurn'];
        }
        return $drawn;
    }

    private function findHandIndex($hand, $instId) {
        foreach ($hand as $idx => $inst) {
            if (isset($inst['instanceId']) && $inst['instanceId'] === $instId) return $idx;
        }
        return -1;
    }

    private function findPokemonByInstanceId($player, $instId) {
        if ($player['active'] && ($player['active']['instanceId'] ?? '') === $instId) return $player['active'];
        foreach ($player['bench'] as $b) {
            if ($b && ($b['instanceId'] ?? '') === $instId) return $b;
        }
        return null;
    }

    private function &findPokemonRefByInstanceId(&$player, $instId) {
        $nullRef = null;
        if ($player['active'] && ($player['active']['instanceId'] ?? '') === $instId) return $player['active'];
        foreach ($player['bench'] as $i => $b) {
            if ($b && ($b['instanceId'] ?? '') === $instId) return $player['bench'][$i];
        }
        return $nullRef;
    }

    public function getSnapshot() {
        return [
            'matchId' => $this->matchId,
            'p1Id' => $this->p1Id,
            'p2Id' => $this->p2Id,
            'turnOwnerId' => $this->turnOwnerId,
            'phase' => $this->phase,
            'turnNumber' => $this->turnNumber,
            'winnerId' => $this->winnerId,
            'gameOverReason' => $this->gameOverReason,
            'players' => [
                $this->p1Id => $this->serializePlayerState($this->players[$this->p1Id]),
                $this->p2Id => $this->serializePlayerState($this->players[$this->p2Id])
            ]
        ];
    }

    private function serializePokemon($inst) {
        if (!$inst) return null;
        $cardId = isset($inst['cardId']) ? $inst['cardId'] : (isset($inst['card']['id']) ? $inst['card']['id'] : null);
        return [
            'instanceId' => isset($inst['instanceId']) ? $inst['instanceId'] : '',
            'cardId' => $cardId,
            'card' => isset($inst['card']) ? $inst['card'] : null,
            'damage' => isset($inst['damage']) ? (int)$inst['damage'] : 0,
            'specialCondition' => isset($inst['specialCondition']) ? $inst['specialCondition'] : null,
            'attachedEnergy' => array_map(function($e) {
                return is_array($e) ? (isset($e['id']) ? $e['id'] : (isset($e['card']['id']) ? $e['card']['id'] : null)) : $e;
            }, isset($inst['attachedEnergy']) ? $inst['attachedEnergy'] : []),
            'turnPlaced' => isset($inst['turnPlaced']) ? (int)$inst['turnPlaced'] : 0
        ];
    }

    private function serializePlayerState($p) {
        return [
            'playerId' => $p['playerId'],
            'name' => $p['name'],
            'deckSize' => count($p['deck']),
            'handSize' => count($p['hand']),
            'prizesSize' => count($p['prizes']),
            'discard' => array_map(function($c) { return isset($c['id']) ? $c['id'] : (isset($c['card']['id']) ? $c['card']['id'] : null); }, $p['discard']),
            'active' => $this->serializePokemon($p['active']),
            'bench' => array_map(function($b) { return $this->serializePokemon($b); }, $p['bench']),
            'hand' => array_map(function($c) {
                return $this->serializePokemon($c);
            }, $p['hand']),
            'activeTrainer' => isset($p['activeTrainer']) ? $this->serializePokemon($p['activeTrainer']) : null,
            'energyAttachedThisTurn' => $p['energyAttachedThisTurn'],
            'retreatedThisTurn' => $p['retreatedThisTurn']
        ];
    }
}
