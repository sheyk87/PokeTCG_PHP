<?php
// C:\xampp\htdocs\poketcg\server\EmblemEvaluator.php
// Evaluador de Logros y Emblemas para PokeTCG Duel Arena (PHP Version)

require_once __DIR__ . '/../db.php';

class EmblemEvaluator {

    public static $EMBLEM_IMAGES = [
        'Maestro Fuego' => 'charizardemblem.png',
        'Maestro Agua' => 'megablastoiseemblem.png',
        'Maestro Planta' => 'megavenusauremblem.png',
        'Maestro Eléctrico' => 'pikachuemblem.png',
        'Maestro Psíquico' => 'mewtwoemblem.png',
        'Maestro Lucha' => 'megalucarioemblem.png',
        'Maestro Incoloro' => 'eeveeemblem.png',
        'Purista de Básicos' => 'wishiwashiemblem.png',
        'Maestro Evolutivo' => 'garchompemblem.png',
        'Arquetipo Híbrido' => 'arceusemblem.png',
        'Purista Energético' => 'dialgaemblem.png',
        'Sin Ayuda Extrema' => 'mabosstiffemblem.png',
        'Victoria Impecable' => 'shinymewemblem.png',
        'Impacto Devastador' => 'buzzwoleemblem.png',
        'Golpe Múltiple' => 'articunozapdosmoltresemblem.png',
        'Sniper de Banca' => 'greninjaemblem.png',
        'Ataque Relámpago' => 'roaringmoonemblem.png',
        'Mazo Exhausto (Deckout)' => 'giratinaemblem.png',
        'Remontada Épica' => 'ho-ohemblem.png',
        'Al Borde del Abismo' => 'suicuneemblem.png',
        'En la Cuerda Floja' => 'celebiemblem.png',
        'Muro Inquebrantable' => 'lugiaemblem.png',
        'Iniciante Casual' => 'sobbleemblem.png',
        'Veterano Casual' => 'mantykeemblem.png',
        'Leyenda Casual' => 'alcremieemblem.png',
        'Racha Casual I' => 'oricorioemblem.png',
        'Racha Casual II' => 'sprigatitofuecocoandquaxlyemblem.png',
        'Racha Casual III' => 'koraidon&miraidonemblem.png',
        'Gladiador I' => 'megasceptileemblem.png',
        'Gladiador II' => 'megacharizardyemblem.png',
        'Gladiador III' => 'shinymegagengaremblem.png',
        'Racha de Fuego I' => 'megablazikenemblem.png',
        'Racha de Fuego II' => 'ironvaliantemblem.png',
        'Racha de Fuego III' => 'palkiaemblem.png',
        'Rango Pokéball' => 'meowthemblem.png',
        'Rango Superball' => 'alolandugtrioemblem.png',
        'Rango Ultraball' => 'solgaleoemblem.png',
        'Rango Masterball' => 'lunalaemblem.png',
        'Señor de las Alteraciones' => 'gholdengoemblem.png',
        'Acelerador de Energía' => 'pikachuver.2emblem.png',
        'Especialista en Retiradas' => 'megapinsiremblem.png',
        'Control del Mazo' => 'shayminemblem.png',
        'Moneda de la Suerte' => 'megagardevoiremblem.png',
        'Constancia Diaria' => 'megaaltariaemblem.png',
        'Camaleón' => 'smeargleemblem.png',
        'Duelo Amistoso' => 'megagyaradosemblem.png',
        'El Golpe del David' => 'ogerponemblem.png',
        'Maldición del Dado' => 'mewemblem.png'
    ];

    public static function getEmblemsConfig() {
        return [
            ['id' => 'Maestro Fuego', 'category' => 'elemental', 'target' => 25, 'description' => 'Ganar 25 partidas con un mazo compuesto únicamente por Pokémon y Energías de tipo Fuego.'],
            ['id' => 'Maestro Agua', 'category' => 'elemental', 'target' => 25, 'description' => 'Ganar 25 partidas con un mazo compuesto únicamente por Pokémon y Energías de tipo Agua.'],
            ['id' => 'Maestro Planta', 'category' => 'elemental', 'target' => 25, 'description' => 'Ganar 25 partidas con un mazo compuesto únicamente por Pokémon y Energías de tipo Planta.'],
            ['id' => 'Maestro Eléctrico', 'category' => 'elemental', 'target' => 25, 'description' => 'Ganar 25 partidas con un mazo compuesto únicamente por Pokémon y Energías de tipo Rayo.'],
            ['id' => 'Maestro Psíquico', 'category' => 'elemental', 'target' => 25, 'description' => 'Ganar 25 partidas con un mazo compuesto únicamente por Pokémon y Energías de tipo Psíquico.'],
            ['id' => 'Maestro Lucha', 'category' => 'elemental', 'target' => 25, 'description' => 'Ganar 25 partidas con un mazo compuesto únicamente por Pokémon y Energías de tipo Lucha.'],
            ['id' => 'Maestro Incoloro', 'category' => 'elemental', 'target' => 25, 'description' => 'Ganar 25 partidas con un mazo compuesto únicamente por Pokémon de tipo Incoloro.'],
            ['id' => 'Purista de Básicos', 'category' => 'elemental', 'target' => 1, 'description' => 'Ganar una partida utilizando un mazo que no contenga ningún Pokémon de Fase 1 o Fase 2 (solo Básicos).'],
            ['id' => 'Maestro Evolutivo', 'category' => 'elemental', 'target' => 1, 'description' => 'Ganar una partida habiendo evolucionado exitosamente a 3 Pokémon a su Fase 2 dentro de la misma partida.'],
            ['id' => 'Arquetipo Híbrido', 'category' => 'elemental', 'target' => 1, 'description' => 'Ganar una partida con un mazo que combine al menos 4 tipos de energía distintas.'],
            ['id' => 'Purista Energético', 'category' => 'elemental', 'target' => 10, 'description' => 'Ganar 10 partidas sin incluir ninguna carta de Energía Especial en el mazo.'],
            ['id' => 'Sin Ayuda Extrema', 'category' => 'elemental', 'target' => 1, 'description' => 'Ganar una partida utilizando un mazo con 10 o menos cartas de Entrenador.'],

            ['id' => 'Victoria Impecable', 'category' => 'combate', 'target' => 1, 'description' => 'Ganar una partida sin que el rival robe ninguna carta de Premio (6-0).'],
            ['id' => 'Impacto Devastador', 'category' => 'combate', 'target' => 1, 'description' => 'Realizar un único ataque de 300 o más de daño en un solo turno.'],
            ['id' => 'Golpe Múltiple', 'category' => 'combate', 'target' => 1, 'description' => 'Dejar Fuera de Combate a 2 o más Pokémon rivales en el mismo turno.'],
            ['id' => 'Sniper de Banca', 'category' => 'combate', 'target' => 1, 'description' => 'Dejar Fuera de Combate a un total acumulado de 3 Pokémon que se encontraban en la Banca rival.'],
            ['id' => 'Ataque Relámpago', 'category' => 'combate', 'target' => 1, 'description' => 'Ganar una partida en 4 turnos o menos.'],
            ['id' => 'Mazo Exhausto (Deckout)', 'category' => 'combate', 'target' => 1, 'description' => 'Ganar una partida provocando que el rival se quede sin cartas en su mazo.'],
            ['id' => 'Remontada Épica', 'category' => 'combate', 'target' => 1, 'description' => 'Ganar una partida habiendo estado 1 a 6 abajo en cartas de Premio.'],
            ['id' => 'Al Borde del Abismo', 'category' => 'combate', 'target' => 1, 'description' => 'Sobrevivir al ataque del rival dejando a tu Pokémon Activo con 10 PV o menos y ganar en tu siguiente turno.'],
            ['id' => 'En la Cuerda Floja', 'category' => 'combate', 'target' => 1, 'description' => 'Ganar la partida en el turno exacto en el que te quedaba solo 1 carta en tu mazo.'],
            ['id' => 'Muro Inquebrantable', 'category' => 'combate', 'target' => 1, 'description' => 'Curar un total acumulado de 500 de daño a tus Pokémon en una sola partida.'],

            ['id' => 'Iniciante Casual', 'category' => 'especial', 'target' => 50, 'description' => 'Ganar 50 partidas en Modo Casual.'],
            ['id' => 'Veterano Casual', 'category' => 'especial', 'target' => 100, 'description' => 'Ganar 100 partidas en Modo Casual.'],
            ['id' => 'Leyenda Casual', 'category' => 'especial', 'target' => 250, 'description' => 'Ganar 250 partidas en Modo Casual.'],
            ['id' => 'Racha Casual I', 'category' => 'especial', 'target' => 10, 'description' => 'Conseguir una racha de 10 victorias seguidas en Modo Casual.'],
            ['id' => 'Racha Casual II', 'category' => 'especial', 'target' => 25, 'description' => 'Conseguir una racha de 25 victorias seguidas en Modo Casual.'],
            ['id' => 'Racha Casual III', 'category' => 'especial', 'target' => 50, 'description' => 'Conseguir una racha de 50 victorias seguidas en Modo Casual.'],

            ['id' => 'Gladiador I', 'category' => 'especial', 'target' => 50, 'description' => 'Ganar 50 partidas en Modo Ranked.'],
            ['id' => 'Gladiador II', 'category' => 'especial', 'target' => 100, 'description' => 'Ganar 100 partidas en Modo Ranked.'],
            ['id' => 'Gladiador III', 'category' => 'especial', 'target' => 250, 'description' => 'Ganar 250 partidas en Modo Ranked.'],
            ['id' => 'Racha de Fuego I', 'category' => 'especial', 'target' => 10, 'description' => 'Conseguir una racha de 10 victorias seguidas en Modo Ranked.'],
            ['id' => 'Racha de Fuego II', 'category' => 'especial', 'target' => 25, 'description' => 'Conseguir una racha de 25 victorias seguidas en Modo Ranked.'],
            ['id' => 'Racha de Fuego III', 'category' => 'especial', 'target' => 50, 'description' => 'Conseguir una racha de 50 victorias seguidas en Modo Ranked.'],
            ['id' => 'Rango Pokéball', 'category' => 'especial', 'target' => 1, 'description' => 'Alcanzar el rango Experto.'],
            ['id' => 'Rango Superball', 'category' => 'especial', 'target' => 1, 'description' => 'Alcanzar el rango Veterano.'],
            ['id' => 'Rango Ultraball', 'category' => 'especial', 'target' => 1, 'description' => 'Alcanzar el rango Ultra.'],
            ['id' => 'Rango Masterball', 'category' => 'especial', 'target' => 1, 'description' => 'Alcanzar la máxima división (Maestro).'],

            ['id' => 'Señor de las Alteraciones', 'category' => 'combate', 'target' => 50, 'description' => 'Infligir condiciones de estado 50 veces.'],
            ['id' => 'Acelerador de Energía', 'category' => 'combate', 'target' => 1, 'description' => 'Unir o mover 4 o más cartas de Energía en un solo turno.'],
            ['id' => 'Especialista en Retiradas', 'category' => 'combate', 'target' => 1, 'description' => 'Cambiar de Pokémon Activo 3 o más veces en el mismo turno.'],
            ['id' => 'Control del Mazo', 'category' => 'combate', 'target' => 1, 'description' => 'Buscar o robar 10 o más cartas de tu mazo en un solo turno.'],
            ['id' => 'Moneda de la Suerte', 'category' => 'combate', 'target' => 1, 'description' => 'Acertar 4 lanzamientos de moneda seguidos ("Caras").'],

            ['id' => 'Constancia Diaria', 'category' => 'especial', 'target' => 1, 'description' => 'Jugar al menos una partida diaria durante 7 días consecutivos.'],
            ['id' => 'Camaleón', 'category' => 'especial', 'target' => 1, 'description' => 'Ganar al menos una partida con 10 mazos guardados totalmente diferentes.'],
            ['id' => 'Duelo Amistoso', 'category' => 'especial', 'target' => 20, 'description' => 'Completar 20 partidas en salas privadas.'],
            ['id' => 'El Golpe del David', 'category' => 'especial', 'target' => 1, 'description' => 'Dar el golpe final para ganar utilizando un Pokémon Básico de bajo daño.'],
            ['id' => 'Maldición del Dado', 'category' => 'especial', 'target' => 1, 'description' => 'Perder 5 lanzamientos de moneda seguidos ("Cruz").']
        ];
    }

    public static function isMonoType($cards, $requiredType) {
        $hasRequired = false;
        foreach ($cards as $inst) {
            $card = isset($inst['card']) ? $inst['card'] : (isset($inst['supertype']) ? $inst : null);
            if (!$card) continue;

            $supertype = isset($card['supertype']) ? $card['supertype'] : '';
            if ($supertype === 'Pokémon') {
                $types = isset($card['types']) ? $card['types'] : [];
                if (!in_array($requiredType, $types)) return false;
                $hasRequired = true;
            } else if ($supertype === 'Energy') {
                if ($card['name'] === 'Double Colorless Energy') {
                    if ($requiredType !== 'Colorless') return false;
                } else {
                    if (stristr($card['name'], $requiredType) === false) return false;
                }
                $hasRequired = true;
            }
        }
        return $hasRequired;
    }

    public static function evaluateUserEmblems($userId, $matchStats, $playerState, $result, $opponentPrizesLeft, $turnNumber, $gameOverReason, $playerDeckSize, $isRanked, $isPrivate) {
        try {
            $user = DB::getUserProfileData($userId);
            if (!$user) return;

            $currentEmblems = DB::getUserEmblems($userId);
            $emblemsMap = [];
            foreach ($currentEmblems as $e) {
                $emblemsMap[$e['emblem_id']] = $e;
            }

            // Las partidas privadas SOLAMENTE evalúan el emblema "Duelo Amistoso"
            if ($isPrivate) {
                $emblem = isset($emblemsMap['Duelo Amistoso']) ? $emblemsMap['Duelo Amistoso'] : null;
                if (!$emblem || empty($emblem['unlocked_at'])) {
                    $curProg = $emblem ? (int)$emblem['progress'] + 1 : 1;
                    $target = 20;
                    $isUnlocked = $curProg >= $target;
                    DB::updateEmblemProgress($userId, 'Duelo Amistoso', min($curProg, $target), $isUnlocked);
                }
                return;
            }

            // Actualizar acumulados de usuario
            $casualPlayed = (int)$user['casual_played'];
            $casualWon = (int)$user['casual_won'];
            $rankedPlayed = (int)$user['ranked_played'];
            $rankedWon = (int)$user['ranked_won'];
            $maxDamage = max((int)$user['max_damage'], (int)($matchStats['maxDamageDealt'] ?? 0));

            $maxWinStreakCasual = (int)$user['max_win_streak_casual'];
            $currentWinStreakCasual = (int)$user['current_win_streak_casual'];
            $maxWinStreakRanked = (int)$user['max_win_streak_ranked'];
            $currentWinStreakRanked = (int)$user['current_win_streak_ranked'];

            if ($isRanked) {
                $rankedPlayed++;
                if ($result === 'won') {
                    $rankedWon++;
                    $currentWinStreakRanked++;
                    if ($currentWinStreakRanked > $maxWinStreakRanked) $maxWinStreakRanked = $currentWinStreakRanked;
                } else {
                    $currentWinStreakRanked = 0;
                }
            } else {
                $casualPlayed++;
                if ($result === 'won') {
                    $casualWon++;
                    $currentWinStreakCasual++;
                    if ($currentWinStreakCasual > $maxWinStreakCasual) $maxWinStreakCasual = $currentWinStreakCasual;
                    // Recompensa de economía por victoria en Casual (+50 PokeCoins)
                    DB::addCoins($userId, 50);
                } else {
                    $currentWinStreakCasual = 0;
                }
            }

            DB::execute("
                UPDATE users 
                SET casual_played = ?, casual_won = ?, ranked_played = ?, ranked_won = ?,
                    max_damage = ?, max_win_streak_casual = ?, max_win_streak_ranked = ?,
                    current_win_streak_casual = ?, current_win_streak_ranked = ?
                WHERE id = ?
            ", [
                $casualPlayed, $casualWon, $rankedPlayed, $rankedWon,
                $maxDamage, $maxWinStreakCasual, $maxWinStreakRanked,
                $currentWinStreakCasual, $currentWinStreakRanked,
                $userId
            ]);

            $updatedUser = DB::getUserProfileData($userId);

            // Obtener todas las cartas del jugador para análisis de mazo
            $allCards = [];
            if (!empty($playerState['active'])) $allCards[] = $playerState['active'];
            if (!empty($playerState['bench'])) {
                foreach ($playerState['bench'] as $b) { if ($b) $allCards[] = $b; }
            }
            if (!empty($playerState['hand'])) {
                foreach ($playerState['hand'] as $h) { if ($h) $allCards[] = $h; }
            }
            if (!empty($playerState['deck'])) {
                foreach ($playerState['deck'] as $d) { if ($d) $allCards[] = $d; }
            }
            if (!empty($playerState['discard'])) {
                foreach ($playerState['discard'] as $dis) { if ($dis) $allCards[] = ['card' => $dis]; }
            }

            $configs = self::getEmblemsConfig();
            foreach ($configs as $config) {
                $id = $config['id'];
                $emblem = isset($emblemsMap[$id]) ? $emblemsMap[$id] : null;

                if ($emblem && !empty($emblem['unlocked_at'])) continue;

                $currentProgress = $emblem ? (int)$emblem['progress'] : 0;
                $evalRes = null;

                // Evaluación lógica individual de emblema
                if ($id === 'Maestro Fuego' && $result === 'won' && self::isMonoType($allCards, 'Fire')) $evalRes = ['progressIncrement' => 1];
                elseif ($id === 'Maestro Agua' && $result === 'won' && self::isMonoType($allCards, 'Water')) $evalRes = ['progressIncrement' => 1];
                elseif ($id === 'Maestro Planta' && $result === 'won' && self::isMonoType($allCards, 'Grass')) $evalRes = ['progressIncrement' => 1];
                elseif ($id === 'Maestro Eléctrico' && $result === 'won' && self::isMonoType($allCards, 'Lightning')) $evalRes = ['progressIncrement' => 1];
                elseif ($id === 'Maestro Psíquico' && $result === 'won' && self::isMonoType($allCards, 'Psychic')) $evalRes = ['progressIncrement' => 1];
                elseif ($id === 'Maestro Lucha' && $result === 'won' && self::isMonoType($allCards, 'Fighting')) $evalRes = ['progressIncrement' => 1];
                elseif ($id === 'Maestro Incoloro' && $result === 'won' && self::isMonoType($allCards, 'Colorless')) $evalRes = ['progressIncrement' => 1];
                elseif ($id === 'Purista de Básicos' && $result === 'won') {
                    $onlyBasics = true;
                    foreach ($allCards as $inst) {
                        if (isset($inst['card']['supertype']) && $inst['card']['supertype'] === 'Pokémon' && ($inst['card']['subtype'] ?? '') !== 'Basic') {
                            $onlyBasics = false;
                            break;
                        }
                    }
                    if ($onlyBasics) $evalRes = ['progress' => 1];
                }
                elseif ($id === 'Maestro Evolutivo' && $result === 'won' && ($matchStats['evolutionsToStage2'] ?? 0) >= 3) $evalRes = ['progress' => 1];
                elseif ($id === 'Victoria Impecable' && $result === 'won' && $opponentPrizesLeft === 6) $evalRes = ['progress' => 1];
                elseif ($id === 'Impacto Devastador' && ($matchStats['maxDamageDealt'] ?? 0) >= 300) $evalRes = ['progress' => 1];
                elseif ($id === 'Golpe Múltiple' && ($matchStats['maxKosInTurn'] ?? 0) >= 2) $evalRes = ['progress' => 1];
                elseif ($id === 'Sniper de Banca' && ($matchStats['benchKos'] ?? 0) >= 3) $evalRes = ['progress' => 1];
                elseif ($id === 'Ataque Relámpago' && $result === 'won' && $turnNumber <= 8) $evalRes = ['progress' => 1];
                elseif ($id === 'Mazo Exhausto (Deckout)' && $result === 'won' && (strpos($gameOverReason, 'Mazo') !== false || strpos($gameOverReason, 'Deck Out') !== false)) $evalRes = ['progress' => 1];
                elseif ($id === 'Remontada Épica' && $result === 'won' && !empty($matchStats['hadEpicComeback'])) $evalRes = ['progress' => 1];
                elseif ($id === 'Al Borde del Abismo' && $result === 'won' && !empty($matchStats['survivedAt10Hp'])) $evalRes = ['progress' => 1];
                elseif ($id === 'En la Cuerda Floja' && $result === 'won' && $playerDeckSize === 1) $evalRes = ['progress' => 1];
                elseif ($id === 'Muro Inquebrantable' && ($matchStats['healedDamage'] ?? 0) >= 500) $evalRes = ['progress' => 1];
                elseif ($id === 'Iniciante Casual') $evalRes = ['progress' => $updatedUser['casual_won']];
                elseif ($id === 'Veterano Casual') $evalRes = ['progress' => $updatedUser['casual_won']];
                elseif ($id === 'Leyenda Casual') $evalRes = ['progress' => $updatedUser['casual_won']];
                elseif ($id === 'Racha Casual I') $evalRes = ['progress' => $updatedUser['max_win_streak_casual']];
                elseif ($id === 'Racha Casual II') $evalRes = ['progress' => $updatedUser['max_win_streak_casual']];
                elseif ($id === 'Racha Casual III') $evalRes = ['progress' => $updatedUser['max_win_streak_casual']];
                elseif ($id === 'Gladiador I') $evalRes = ['progress' => $updatedUser['ranked_won']];
                elseif ($id === 'Gladiador II') $evalRes = ['progress' => $updatedUser['ranked_won']];
                elseif ($id === 'Gladiador III') $evalRes = ['progress' => $updatedUser['ranked_won']];
                elseif ($id === 'Racha de Fuego I') $evalRes = ['progress' => $updatedUser['max_win_streak_ranked']];
                elseif ($id === 'Racha de Fuego II') $evalRes = ['progress' => $updatedUser['max_win_streak_ranked']];
                elseif ($id === 'Racha de Fuego III') $evalRes = ['progress' => $updatedUser['max_win_streak_ranked']];
                elseif ($id === 'Rango Pokéball' && in_array($updatedUser['ranked_category'], ['Experto', 'Veterano', 'Ultra', 'Maestro'])) $evalRes = ['progress' => 1];
                elseif ($id === 'Rango Superball' && in_array($updatedUser['ranked_category'], ['Veterano', 'Ultra', 'Maestro'])) $evalRes = ['progress' => 1];
                elseif ($id === 'Rango Ultraball' && in_array($updatedUser['ranked_category'], ['Ultra', 'Maestro'])) $evalRes = ['progress' => 1];
                elseif ($id === 'Rango Masterball' && $updatedUser['ranked_category'] === 'Maestro') $evalRes = ['progress' => 1];
                elseif ($id === 'Señor de las Alteraciones' && ($matchStats['statusEffectsApplied'] ?? 0) > 0) $evalRes = ['progressIncrement' => $matchStats['statusEffectsApplied']];
                elseif ($id === 'Acelerador de Energía' && ($matchStats['maxEnergiesAttachedOrMovedInTurn'] ?? 0) >= 4) $evalRes = ['progress' => 1];
                elseif ($id === 'Especialista en Retiradas' && ($matchStats['maxRetreatsInTurn'] ?? 0) >= 3) $evalRes = ['progress' => 1];
                elseif ($id === 'Control del Mazo' && ($matchStats['maxCardsDrawnOrSearchedInTurn'] ?? 0) >= 10) $evalRes = ['progress' => 1];
                elseif ($id === 'Moneda de la Suerte' && ($matchStats['maxCoinHeadsStreak'] ?? 0) >= 4) $evalRes = ['progress' => 1];
                elseif ($id === 'Duelo Amistoso' && $isPrivate) $evalRes = ['progressIncrement' => 1];
                elseif ($id === 'Maldición del Dado' && ($matchStats['maxCoinTailsStreak'] ?? 0) >= 5) $evalRes = ['progress' => 1];

                if ($evalRes !== null) {
                    if (isset($evalRes['progress'])) {
                        $currentProgress = $evalRes['progress'];
                    } elseif (isset($evalRes['progressIncrement'])) {
                        $currentProgress += $evalRes['progressIncrement'];
                    }

                    $isUnlocked = $currentProgress >= $config['target'];
                    $finalProgress = min($currentProgress, $config['target']);
                    DB::updateEmblemProgress($userId, $id, $finalProgress, $isUnlocked);
                }
            }
        } catch (Exception $err) {
            error_log("[EmblemEvaluator Error] " . $err->getMessage());
        }
    }
}
