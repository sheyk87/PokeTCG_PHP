<?php
// C:\xampp\htdocs\poketcg\server\EffectEngine.php
// Motor de efectos de ataques y cartas de Entrenador para el servidor autoritativo

class EffectEngine {

    /**
     * Parsea el texto del ataque de una carta y extrae los efectos mecánicos
     */
    public static function parseAttackText($text) {
        $effects = [];
        if (empty($text)) return $effects;

        // 1. Multiplicadores de daño basados en monedas (ej: 10x o 30x)
        if (preg_match('/flip (\d+) coins?.*does (\d+)(?:\s+damage)?\s+times the number of heads/i', $text, $m)) {
            $effects[] = [
                'type' => 'damage_multiplier',
                'coins' => (int)$m[1],
                'damagePerHead' => (int)$m[2]
            ];
        }

        // 2. Daño extra por moneda (ej: 20+ o 30+)
        if (preg_match('/flip a coin.*if heads, this attack does (\d+)(?:\s+damage)?\s+(?:plus|\+)\s+(\d+)\s+(?:more\s+)?damage/i', $text, $m) ||
            preg_match('/flip a coin.*if heads, this attack does (\d+)(?:\s+damage)?\s+and\s+(\d+)\s+more\s+damage/i', $text, $m)) {
            $effects[] = [
                'type' => 'coin_extra_damage',
                'baseDmg' => (int)$m[1],
                'extraDmg' => (int)$m[2]
            ];
        }

        // 3. Aplicación de estado por moneda
        if (preg_match('/flip a coin.*if heads, (?:the )?Defending Pok[eé]mon is now (Confused|Asleep|Paralyzed|Poisoned)/i', $text, $m)) {
            $effects[] = [
                'type' => 'coin_status',
                'condition' => strtolower($m[1])
            ];
        } else {
            // 4. Aplicación directa de estado (sin moneda)
            if (preg_match('/(?:the )?Defending Pok[eé]mon is now (Confused|Asleep|Paralyzed|Poisoned)/i', $text, $m)) {
                $effects[] = [
                    'type' => 'direct_status',
                    'condition' => strtolower($m[1])
                ];
            }
        }

        // 5. Prevención de daño (Withdraw / Fly)
        if (preg_match('/flip a coin.*prevent all damage done to (?:[A-Za-z]+|this Pok[eé]mon) during your opponent\'s next turn/i', $text)) {
            $effects[] = ['type' => 'coin_prevent_damage'];
        }

        // 6. Prevención de daño y efectos (Agility / Barrier)
        if (preg_match('/flip a coin.*prevent all effects of attacks, including damage, done to (?:[A-Za-z]+|this Pok[eé]mon) during your opponent\'s next turn/i', $text)) {
            $effects[] = ['type' => 'coin_prevent_all'];
        }

        // 7. Reducción de precisión en defensor (Sand-Attack / Smokescreen)
        if (preg_match('/if the Defending Pok[eé]mon tries to attack.*flips a coin.*if tails, that attack does nothing/i', $text)) {
            $effects[] = ['type' => 'accuracy_debuff'];
        }

        // 8. Auto daño
        if (preg_match('/does (\d+)\s+damage to itself/i', $text, $m)) {
            $effects[] = [
                'type' => 'self_damage',
                'damage' => (int)$m[1]
            ];
        }

        // 9. Daño a la Banca
        if (preg_match('/does (\d+)\s+damage to each Benched Pok[eé]mon/i', $text, $m) ||
            preg_match('/does (\d+)\s+damage to each of your opponent\'s Benched Pok[eé]mon/i', $text, $m)) {
            $effects[] = [
                'type' => 'bench_damage',
                'damage' => (int)$m[1]
            ];
        }

        return $effects;
    }

    /**
     * Ejecuta cartas de Entrenador personalizadas en el estado de combate
     */
    public static function executeTrainerEffect($name, &$player, &$opponent, $targetDetails, $drawCardsCallable) {
        switch ($name) {
            case 'Bill':
                $drawn = $drawCardsCallable($player, 2);
                return [
                    'success' => true,
                    'effect' => 'BILL',
                    'details' => ['drawnCards' => $drawn, 'deckSize' => count($player['deck'])]
                ];

            case 'Professor Oak':
                $discardIds = [];
                foreach ($player['hand'] as $inst) {
                    $discardIds[] = $inst['card']['id'];
                    $player['discard'][] = $inst['card'];
                }
                $player['hand'] = [];
                $drawn = $drawCardsCallable($player, 7);
                return [
                    'success' => true,
                    'effect' => 'PROFESSOR_OAK',
                    'details' => ['discardIds' => $discardIds, 'oakDrawn' => $drawn, 'deckSize' => count($player['deck'])]
                ];

            case 'Potion':
                if (!$targetDetails) return ['success' => false, 'reason' => 'Debes elegir un Pokémon objetivo.'];
                $side = $targetDetails['side'];
                $zone = $targetDetails['zone'];
                $index = isset($targetDetails['index']) ? $targetDetails['index'] : null;

                $targetState = ($side === 'player') ? $player : $opponent;
                $pkmn = ($zone === 'active') ? $targetState['active'] : (isset($targetState['bench'][$index]) ? $targetState['bench'][$index] : null);
                if (!$pkmn) return ['success' => false, 'reason' => 'El Pokémon objetivo no existe.'];

                $healAmt = min($pkmn['damage'], 20);
                $pkmn['damage'] = max(0, $pkmn['damage'] - 20);

                if ($zone === 'active') {
                    if ($side === 'player') $player['active'] = $pkmn;
                    else $opponent['active'] = $pkmn;
                } else {
                    if ($side === 'player') $player['bench'][$index] = $pkmn;
                    else $opponent['bench'][$index] = $pkmn;
                }

                return [
                    'success' => true,
                    'effect' => 'POTION',
                    'details' => ['targetSide' => $side, 'zone' => $zone, 'index' => $index, 'healAmt' => $healAmt]
                ];

            case 'Super Potion':
                if (!$targetDetails || !isset($targetDetails['energyId'])) {
                    return ['success' => false, 'reason' => 'Debes elegir una energía para descartar.'];
                }
                $side = $targetDetails['side'];
                $zone = $targetDetails['zone'];
                $index = isset($targetDetails['index']) ? $targetDetails['index'] : null;
                $energyId = $targetDetails['energyId'];

                $targetState = ($side === 'player') ? $player : $opponent;
                $pkmn = ($zone === 'active') ? $targetState['active'] : (isset($targetState['bench'][$index]) ? $targetState['bench'][$index] : null);
                if (!$pkmn) return ['success' => false, 'reason' => 'El Pokémon objetivo no existe.'];

                $energyIdx = -1;
                foreach ($pkmn['attachedEnergy'] as $eIdx => $eCard) {
                    if ($eCard['id'] === $energyId || (isset($eCard['instanceId']) && $eCard['instanceId'] === $energyId)) {
                        $energyIdx = $eIdx;
                        break;
                    }
                }
                if ($energyIdx === -1) return ['success' => false, 'reason' => 'La energía seleccionada no está unida a ese Pokémon.'];

                $energyCard = array_splice($pkmn['attachedEnergy'], $energyIdx, 1)[0];
                $player['discard'][] = $energyCard;

                $healAmt = min($pkmn['damage'], 40);
                $pkmn['damage'] = max(0, $pkmn['damage'] - 40);

                if ($zone === 'active') {
                    if ($side === 'player') $player['active'] = $pkmn;
                    else $opponent['active'] = $pkmn;
                } else {
                    if ($side === 'player') $player['bench'][$index] = $pkmn;
                    else $opponent['bench'][$index] = $pkmn;
                }

                return [
                    'success' => true,
                    'effect' => 'SUPER_POTION',
                    'details' => ['targetSide' => $side, 'zone' => $zone, 'index' => $index, 'healAmt' => $healAmt, 'discardedEnergyId' => isset($energyCard['id']) ? $energyCard['id'] : $energyId]
                ];

            case 'Switch':
                if (!$targetDetails || !isset($targetDetails['benchIndex'])) {
                    return ['success' => false, 'reason' => 'Debes seleccionar un Pokémon de la banca.'];
                }
                $benchIndex = (int)$targetDetails['benchIndex'];
                $oldAct = $player['active'];
                $newAct = isset($player['bench'][$benchIndex]) ? $player['bench'][$benchIndex] : null;

                if (!$oldAct || !$newAct) return ['success' => false, 'reason' => 'Pokémon inválidos para Cambio.'];

                $player['active'] = $newAct;
                $player['bench'][$benchIndex] = $oldAct;
                $player['active']['specialCondition'] = null;
                $oldAct['specialCondition'] = null;

                return [
                    'success' => true,
                    'effect' => 'SWITCH',
                    'details' => ['benchIndex' => $benchIndex]
                ];

            case 'Gust of Wind':
                if (!$targetDetails || !isset($targetDetails['benchIndex'])) {
                    return ['success' => false, 'reason' => 'Debes seleccionar un Pokémon de la banca del oponente.'];
                }
                $benchIndex = (int)$targetDetails['benchIndex'];
                $oldAct = $opponent['active'];
                $newAct = isset($opponent['bench'][$benchIndex]) ? $opponent['bench'][$benchIndex] : null;

                if (!$oldAct || !$newAct) return ['success' => false, 'reason' => 'Pokémon oponentes inválidos para Ráfaga de Viento.'];

                $opponent['active'] = $newAct;
                $opponent['bench'][$benchIndex] = $oldAct;
                $opponent['active']['specialCondition'] = null;
                $oldAct['specialCondition'] = null;

                return [
                    'success' => true,
                    'effect' => 'GUST_OF_WIND',
                    'details' => ['benchIndex' => $benchIndex]
                ];

            case 'Energy Removal':
                if (!$opponent['active'] || empty($opponent['active']['attachedEnergy'])) {
                    return ['success' => false, 'reason' => 'El Pokémon activo del oponente no tiene energía unida.'];
                }
                $removedEnergy = array_pop($opponent['active']['attachedEnergy']);
                $opponent['discard'][] = $removedEnergy;
                return [
                    'success' => true,
                    'effect' => 'ENERGY_REMOVAL',
                    'details' => ['removedEnergyId' => isset($removedEnergy['id']) ? $removedEnergy['id'] : null]
                ];

            case 'Full Heal':
                if (!$player['active'] || empty($player['active']['specialCondition'])) {
                    return ['success' => false, 'reason' => 'Tu Pokémon activo no tiene condiciones especiales.'];
                }
                $oldCondition = $player['active']['specialCondition'];
                $player['active']['specialCondition'] = null;
                return [
                    'success' => true,
                    'effect' => 'FULL_HEAL',
                    'details' => ['oldCondition' => $oldCondition]
                ];

            default:
                return ['success' => false, 'reason' => "Efecto de entrenador no soportado: {$name}"];
        }
    }
}
