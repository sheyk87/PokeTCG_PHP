<?php
// C:\xampp\htdocs\poketcg\db.php
// Gestor de Base de Datos MySQL PDO con Consultas Preparadas (Seguridad OWASP A03)

require_once __DIR__ . '/config.php';

class DB {
    private static $pdo = null;

    /**
     * Obtiene la instancia singleton de PDO con manejo de errores y UTF-8.
     * Conecta directamente a DB_NAME para máxima compatibilidad con hosting compartido,
     * evitando ejecutar CREATE DATABASE ni DDL en cada petición HTTP.
     */
    public static function getPDO() {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $pdoOptions = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ];
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $autoInit = defined('DB_AUTO_INIT') ? (bool)DB_AUTO_INIT : false;

        try {
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $pdoOptions);
        } catch (PDOException $e) {
            // Código 1049: Unknown database -> crear solo si DB_AUTO_INIT está habilitado (local/dev)
            $errCode = isset($e->errorInfo[1]) ? (int)$e->errorInfo[1] : (int)$e->getCode();
            if ($autoInit && $errCode === 1049) {
                try {
                    $safeDbName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)DB_NAME);
                    $dsnNoDb = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
                    $tempPdo = new PDO($dsnNoDb, DB_USER, DB_PASS, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                    ]);
                    $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $tempPdo = null;

                    self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $pdoOptions);
                    self::initDB();
                    return self::$pdo;
                } catch (PDOException $e2) {
                    error_log("[Database Init Error] " . $e2->getMessage());
                    throw new Exception("Error al inicializar la base de datos MySQL.");
                }
            }

            error_log("[Database Error] " . $e->getMessage());
            throw new Exception("Error al conectar con la base de datos MySQL.");
        }

        // En desarrollo (DB_AUTO_INIT = true), ejecutar initDB una única vez usando archivo marcador
        if ($autoInit) {
            $markerFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'poketcg_db_init_' . md5(DB_HOST . '|' . DB_NAME) . '.lock';
            if (!file_exists($markerFile)) {
                self::initDB();
                @file_put_contents($markerFile, date('c'), LOCK_EX);
            }
        }

        return self::$pdo;
    }

    /**
     * Definición de Mazos Iniciales (Starter Decks)
     */
    public static function getStarterDecks() {
        return [
            [
                'name' => 'Overgrowth (Grass/Water Starter)',
                'cards' => [
                    ['cardId' => 'base1-2', 'count' => 2],   // Blastoise
                    ['cardId' => 'base1-42', 'count' => 3],  // Wartortle
                    ['cardId' => 'base1-63', 'count' => 4],  // Squirtle
                    ['cardId' => 'base1-30', 'count' => 3],  // Ivysaur
                    ['cardId' => 'base1-44', 'count' => 4],  // Bulbasaur
                    ['cardId' => 'base1-69', 'count' => 4],  // Weedle
                    ['cardId' => 'base1-33', 'count' => 3],  // Kakuna
                    ['cardId' => 'base1-17', 'count' => 1],  // Beedrill
                    ['cardId' => 'base1-91', 'count' => 4],  // Bill
                    ['cardId' => 'base1-88', 'count' => 2],  // Professor Oak
                    ['cardId' => 'base1-94', 'count' => 4],  // Potion
                    ['cardId' => 'base1-95', 'count' => 2],  // Switch
                    ['cardId' => 'base1-99', 'count' => 14], // Grass Energy
                    ['cardId' => 'base1-102', 'count' => 14] // Water Energy
                ]
            ],
            [
                'name' => 'Zap! (Lightning/Psychic Starter)',
                'cards' => [
                    ['cardId' => 'base1-1', 'count' => 2],   // Alakazam
                    ['cardId' => 'base1-32', 'count' => 3],  // Kadabra
                    ['cardId' => 'base1-43', 'count' => 4],  // Abra
                    ['cardId' => 'base1-58', 'count' => 4],  // Pikachu
                    ['cardId' => 'base1-14', 'count' => 1],  // Raichu
                    ['cardId' => 'base1-53', 'count' => 4],  // Magnemite
                    ['cardId' => 'base1-9', 'count' => 2],   // Magneton
                    ['cardId' => 'base1-10', 'count' => 2],  // Mewtwo
                    ['cardId' => 'base1-31', 'count' => 2],  // Jynx
                    ['cardId' => 'base1-91', 'count' => 4],  // Bill
                    ['cardId' => 'base1-93', 'count' => 2],  // Gust of Wind
                    ['cardId' => 'base1-92', 'count' => 4],  // Energy Removal
                    ['cardId' => 'base1-100', 'count' => 14],// Lightning Energy
                    ['cardId' => 'base1-101', 'count' => 12] // Psychic Energy
                ]
            ]
        ];
    }

    /**
     * Inicialización automática del esquema de tablas en MySQL
     */
    public static function initDB() {
        $pdo = self::getPDO();

        // 1. Tabla Users
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id VARCHAR(255) PRIMARY KEY,
                email VARCHAR(255) UNIQUE NOT NULL,
                name VARCHAR(255) NOT NULL,
                victories INT DEFAULT 0,
                ranked_category VARCHAR(50) DEFAULT 'Principiante',
                ranked_level INT DEFAULT 1,
                consecutive_wins INT DEFAULT 0,
                consecutive_losses INT DEFAULT 0,
                master_ranked_wins INT DEFAULT 0,
                avatar VARCHAR(255) DEFAULT 'Icons/pikachu-.webp',
                featured_emblem_1 VARCHAR(50) DEFAULT NULL,
                featured_emblem_2 VARCHAR(50) DEFAULT NULL,
                featured_emblem_3 VARCHAR(50) DEFAULT NULL,
                title VARCHAR(255) DEFAULT 'Novato',
                casual_played INT DEFAULT 0,
                casual_won INT DEFAULT 0,
                ranked_played INT DEFAULT 0,
                ranked_won INT DEFAULT 0,
                max_damage INT DEFAULT 0,
                max_win_streak_casual INT DEFAULT 0,
                max_win_streak_ranked INT DEFAULT 0,
                current_win_streak_casual INT DEFAULT 0,
                current_win_streak_ranked INT DEFAULT 0,
                role VARCHAR(20) DEFAULT 'user',
                coins INT DEFAULT 500,
                is_mock TINYINT(1) DEFAULT 0,
                ban_expires_at DATETIME DEFAULT NULL,
                ban_reason VARCHAR(255) DEFAULT NULL,
                unlocked_cosmetics TEXT DEFAULT NULL,
                is_deleted TINYINT(1) DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // Migración suave: asegurar columnas coins y booster_tickets en tabla users
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN coins INT DEFAULT 500");
        } catch (Throwable $e) {
            // Ya existe la columna
        }
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN booster_tickets INT DEFAULT 0");
        } catch (Throwable $e) {
            // Ya existe la columna
        }

        // 2. Tabla Decks
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS decks (
                id VARCHAR(255) PRIMARY KEY,
                user_id VARCHAR(255) NOT NULL,
                name VARCHAR(255) NOT NULL,
                cards JSON NOT NULL,
                is_starter TINYINT(1) DEFAULT 0,
                box_image VARCHAR(255) DEFAULT 'Decks/pokeball.png',
                coin_front VARCHAR(255) DEFAULT 'Coins/show(62).png',
                coin_back VARCHAR(255) DEFAULT 'Coins/coin-back.png',
                card_back VARCHAR(255) DEFAULT 'pokemon_card_backside.png',
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 3. Tabla Battles
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS battles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id VARCHAR(255) NOT NULL,
                opponent_name VARCHAR(255) NOT NULL,
                result ENUM('won', 'lost') NOT NULL,
                duration INT NOT NULL,
                is_ranked TINYINT(1) DEFAULT 0,
                user_category VARCHAR(50) DEFAULT NULL,
                user_level INT DEFAULT NULL,
                opponent_id VARCHAR(255) DEFAULT NULL,
                opponent_category VARCHAR(50) DEFAULT NULL,
                opponent_level INT DEFAULT NULL,
                deck_name VARCHAR(255) DEFAULT NULL,
                is_private TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 4. Tabla User Emblems
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS user_emblems (
                user_id VARCHAR(255) NOT NULL,
                emblem_id VARCHAR(255) NOT NULL,
                progress INT DEFAULT 0,
                unlocked_at TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (user_id, emblem_id),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 5. Tabla Sessions
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sessions (
                token VARCHAR(255) PRIMARY KEY,
                user_id VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 6. Tabla Online Queues (HTTP Polling)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS online_queues (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id VARCHAR(255) NOT NULL,
                deck_id VARCHAR(255) NOT NULL,
                queue_type ENUM('normal', 'ranked') DEFAULT 'normal',
                category VARCHAR(50) DEFAULT 'Principiante',
                level INT DEFAULT 1,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY idx_online_queue_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 7. Tabla Online Private Rooms (HTTP Polling)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS online_private_rooms (
                room_id VARCHAR(50) PRIMARY KEY,
                creator_id VARCHAR(255) NOT NULL,
                deck_id VARCHAR(255) NOT NULL,
                password VARCHAR(255) DEFAULT '',
                status ENUM('waiting', 'matched', 'cancelled') DEFAULT 'waiting',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 8. Tabla Online Matches (HTTP Polling)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS online_matches (
                id VARCHAR(255) PRIMARY KEY,
                p1_id VARCHAR(255) NOT NULL,
                p2_id VARCHAR(255) NOT NULL,
                p1_deck_id VARCHAR(255) NOT NULL,
                p2_deck_id VARCHAR(255) NOT NULL,
                is_ranked TINYINT(1) DEFAULT 0,
                is_private TINYINT(1) DEFAULT 0,
                game_state LONGTEXT NOT NULL,
                status ENUM('active', 'completed') DEFAULT 'active',
                winner_id VARCHAR(255) DEFAULT NULL,
                reason VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 9. Tabla Online Messages (HTTP Polling)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS online_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                match_id VARCHAR(255) DEFAULT NULL,
                user_id VARCHAR(255) NOT NULL,
                msg_type VARCHAR(50) NOT NULL,
                payload LONGTEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_online_msg_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 10. Tabla User Cards (Colección de cartas desbloqueadas / Pack Opening)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS user_cards (
                user_id VARCHAR(255) NOT NULL,
                card_id VARCHAR(100) NOT NULL,
                unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                times_pulled INT DEFAULT 1,
                PRIMARY KEY (user_id, card_id),
                KEY idx_user_cards_user (user_id),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 11. Tabla Shop Transactions (Historial de Compras en la Tienda)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS shop_transactions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id VARCHAR(255) NOT NULL,
                item_type ENUM('pack', 'box', 'single_card') NOT NULL,
                item_id VARCHAR(100) NOT NULL,
                cost INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_shop_tx_user (user_id),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    /**
     * Consulta auxiliar con parámetros preparados
     */
    public static function query($sql, $params = []) {
        $stmt = self::getPDO()->prepare($sql);
        $stmt->execute($params);
        if (preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE|ALTER|CREATE|DROP)/i', $sql)) {
            return [];
        }
        return $stmt->fetchAll();
    }

    /**
     * Ejecuta INSERT/UPDATE/DELETE y devuelve el número de filas afectadas
     */
    public static function execute($sql, $params = []) {
        $stmt = self::getPDO()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Buscar usuario por ID
     */
    public static function findUserById($userId) {
        $rows = self::query("SELECT * FROM users WHERE id = ?", [$userId]);
        if (empty($rows)) return null;
        $user = $rows[0];

        // Obtener victorias online normales (casual, no ranked)
        $vRows = self::query(
            "SELECT COUNT(*) as victories FROM battles WHERE user_id = ? AND result = 'won' AND is_ranked = 0",
            [$userId]
        );
        $user['normal_victories'] = !empty($vRows) ? (int)$vRows[0]['victories'] : 0;
        $user['coins'] = (int)($user['coins'] ?? 500);
        $user['booster_tickets'] = (int)($user['booster_tickets'] ?? 0);
        return $user;
    }

    /**
     * Buscar usuario por Email
     */
    public static function findUserByEmail($email) {
        $rows = self::query("SELECT * FROM users WHERE email = ?", [$email]);
        return !empty($rows) ? $rows[0] : null;
    }

    /**
     * Registrar o Iniciar Sesión de Usuario
     */
    public static function registerOrLoginUser($id, $email, $name) {
        $user = self::findUserById($id);
        if (!$user) {
            // Verificar si es el primer usuario para asignarle rol Admin
            $countRows = self::query("SELECT COUNT(*) as count FROM users");
            $isFirstUser = (int)$countRows[0]['count'] === 0;
            $role = $isFirstUser ? 'admin' : 'user';
            $isMock = (strpos($id, 'mock-') === 0) ? 1 : 0;

            self::execute(
                "INSERT INTO users (id, email, name, victories, avatar, role, is_mock, coins, booster_tickets) VALUES (?, ?, ?, 0, ?, ?, ?, 500, 0)",
                [$id, $email, $name, 'Icons/pikachu-.webp', $role, $isMock]
            );

            $user = [
                'id' => $id,
                'email' => $email,
                'name' => $name,
                'victories' => 0,
                'avatar' => 'Icons/pikachu-.webp',
                'role' => $role,
                'is_mock' => $isMock,
                'ban_expires_at' => null,
                'ban_reason' => null,
                'unlocked_cosmetics' => null,
                'coins' => 500,
                'booster_tickets' => 0,
                'is_deleted' => 0
            ];

            // Sembrar mazos iniciales
            $starterDecks = self::getStarterDecks();
            foreach ($starterDecks as $i => $deck) {
                $deckId = "starter-{$id}-" . ($i + 1);
                self::execute(
                    "INSERT INTO decks (id, user_id, name, cards, is_starter, box_image, coin_front, coin_back, card_back) VALUES (?, ?, ?, ?, TRUE, ?, ?, ?, ?)",
                    [
                        $deckId, $id, $deck['name'], json_encode($deck['cards']),
                        'Decks/pokeball.png', 'Coins/show(62).png', 'Coins/coin-back.png', 'pokemon_card_backside.png'
                    ]
                );
                // Desbloquear cartas iniciales en user_cards
                foreach ($deck['cards'] as $c) {
                    self::execute(
                        "INSERT INTO user_cards (user_id, card_id, times_pulled) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE times_pulled = times_pulled + ?",
                        [$id, $c['cardId'], $c['count'], $c['count']]
                    );
                }
            }
        } else {
            // Asegurar que usuarios existentes tengan sus cartas starter sembradas
            self::ensureStarterCardsUnlocked($id);
        }
        return $user;
    }

    /**
     * Asegura que el usuario tenga sembradas las cartas de los mazos starter en user_cards
     */
    public static function ensureStarterCardsUnlocked($userId) {
        $countRows = self::query("SELECT COUNT(*) as count FROM user_cards WHERE user_id = ?", [$userId]);
        if (empty($countRows) || (int)$countRows[0]['count'] === 0) {
            $starterDecks = self::getStarterDecks();
            foreach ($starterDecks as $deck) {
                foreach ($deck['cards'] as $c) {
                    self::execute(
                        "INSERT INTO user_cards (user_id, card_id, times_pulled) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE times_pulled = times_pulled + ?",
                        [$userId, $c['cardId'], $c['count'], $c['count']]
                    );
                }
            }
        }
    }

    /**
     * Obtener colección de cartas desbloqueadas de un usuario
     */
    public static function getUserCollection($userId) {
        self::ensureStarterCardsUnlocked($userId);
        $rows = self::query("SELECT card_id FROM user_cards WHERE user_id = ?", [$userId]);
        $cardIds = [];
        foreach ($rows as $r) {
            $cardIds[] = $r['card_id'];
        }
        return $cardIds;
    }

    /**
     * Obtener saldo de PokeCoins
     */
    public static function getUserCoins($userId) {
        $rows = self::query("SELECT coins FROM users WHERE id = ?", [$userId]);
        if (empty($rows)) return 0;
        return (int)($rows[0]['coins'] ?? 500);
    }

    /**
     * Sumar PokeCoins al usuario
     */
    public static function addCoins($userId, $amount) {
        $amount = (int)$amount;
        self::execute("UPDATE users SET coins = GREATEST(0, COALESCE(coins, 0) + ?) WHERE id = ?", [$amount, $userId]);
        return self::getUserCoins($userId);
    }

    /**
     * Obtener cantidad de Tickets de Sobre Gratis del usuario
     */
    public static function getUserBoosterTickets($userId) {
        $rows = self::query("SELECT booster_tickets FROM users WHERE id = ?", [$userId]);
        if (empty($rows)) return 0;
        return (int)($rows[0]['booster_tickets'] ?? 0);
    }

    /**
     * Agregar o deducir Booster Tickets al usuario
     */
    public static function addBoosterTickets($userId, $amount) {
        $amount = (int)$amount;
        self::execute("UPDATE users SET booster_tickets = GREATEST(0, COALESCE(booster_tickets, 0) + ?) WHERE id = ?", [$amount, $userId]);
        return self::getUserBoosterTickets($userId);
    }

    /**
     * Transacción de Compra de Sobres / Caja / Canje con Ticket (incluye reembolso por repetidas)
     */
    public static function buyPackTransaction($userId, $setId, $packType, $paymentType, $cost, $pulledCards, $refundCoins = 0) {
        $pdo = self::getPDO();
        $pdo->beginTransaction();
        try {
            // 1. Bloquear y verificar saldo / tickets
            $stmt = $pdo->prepare("SELECT coins, booster_tickets FROM users WHERE id = ? FOR UPDATE");
            $stmt->execute([$userId]);
            $u = $stmt->fetch();
            if (!$u) {
                throw new Exception("Usuario no encontrado.");
            }

            $currentCoins = (int)($u['coins'] ?? 0);
            $currentTickets = (int)($u['booster_tickets'] ?? 0);

            if ($paymentType === 'ticket') {
                if ($currentTickets < 1) {
                    throw new Exception("No tienes Tickets de Sobre Gratis disponibles.");
                }
                // Deducir 1 ticket
                $pdo->prepare("UPDATE users SET booster_tickets = booster_tickets - 1 WHERE id = ?")->execute([$userId]);
                $itemType = 'ticket_pack';
                $actualCost = 0;
            } else {
                if ($currentCoins < $cost) {
                    throw new Exception("Saldo insuficiente. Tienes {$currentCoins} 🪙 y se requieren {$cost} 🪙.");
                }
                // Deducir monedas
                $pdo->prepare("UPDATE users SET coins = coins - ? WHERE id = ?")->execute([$cost, $userId]);
                $itemType = ($packType === 'box') ? 'box' : 'pack';
                $actualCost = $cost;
            }

            // Acreditar reembolso automático por cartas repetidas
            $refundCoins = (int)$refundCoins;
            if ($refundCoins > 0) {
                $pdo->prepare("UPDATE users SET coins = coins + ? WHERE id = ?")->execute([$refundCoins, $userId]);
            }

            // 2. Registrar cartas en user_cards
            $stmtCard = $pdo->prepare("
                INSERT INTO user_cards (user_id, card_id, times_pulled) 
                VALUES (?, ?, 1) 
                ON DUPLICATE KEY UPDATE times_pulled = times_pulled + 1
            ");
            foreach ($pulledCards as $card) {
                $cId = is_array($card) ? ($card['id'] ?? '') : $card;
                if (!empty($cId)) {
                    $stmtCard->execute([$userId, $cId]);
                }
            }

            // 3. Registrar transacción
            $stmtTx = $pdo->prepare("INSERT INTO shop_transactions (user_id, item_type, item_id, cost) VALUES (?, ?, ?, ?)");
            $stmtTx->execute([$userId, $itemType, "set-{$setId}", $actualCost]);

            $pdo->commit();
            return [
                'coins' => self::getUserCoins($userId),
                'booster_tickets' => self::getUserBoosterTickets($userId)
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Transacción de Compra de Carta Singular
     */
    public static function buySingleCardTransaction($userId, $cardId, $cost) {
        $pdo = self::getPDO();
        $pdo->beginTransaction();
        try {
            // 1. Bloquear y verificar saldo
            $stmt = $pdo->prepare("SELECT coins FROM users WHERE id = ? FOR UPDATE");
            $stmt->execute([$userId]);
            $u = $stmt->fetch();
            if (!$u) {
                throw new Exception("Usuario no encontrado.");
            }
            $currentCoins = (int)($u['coins'] ?? 0);
            if ($currentCoins < $cost) {
                throw new Exception("Saldo insuficiente. Tienes {$currentCoins} 🪙 y se requieren {$cost} 🪙.");
            }

            // 2. Deducir saldo
            $newCoins = $currentCoins - $cost;
            $stmtUpdate = $pdo->prepare("UPDATE users SET coins = ? WHERE id = ?");
            $stmtUpdate->execute([$newCoins, $userId]);

            // 3. Registrar carta en user_cards
            $stmtCard = $pdo->prepare("
                INSERT INTO user_cards (user_id, card_id, times_pulled) 
                VALUES (?, ?, 1) 
                ON DUPLICATE KEY UPDATE times_pulled = times_pulled + 1
            ");
            $stmtCard->execute([$userId, $cardId]);

            // 4. Registrar transacción
            $stmtTx = $pdo->prepare("INSERT INTO shop_transactions (user_id, item_type, item_id, cost) VALUES (?, ?, ?, ?)");
            $stmtTx->execute([$userId, 'single_card', "card-{$cardId}", $cost]);

            $pdo->commit();
            return $newCoins;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Obtener Mazos del Usuario
     */
    public static function getUserDecks($userId) {
        $rows = self::query("SELECT * FROM decks WHERE user_id = ?", [$userId]);
        foreach ($rows as &$r) {
            if (is_string($r['cards'])) {
                $r['cards'] = json_decode($r['cards'], true);
            }
            $r['is_starter'] = (bool)$r['is_starter'];
        }
        return $rows;
    }

    /**
     * Guardar o Actualizar Mazo de Usuario
     */
    public static function saveUserDeck($deckId, $userId, $name, $cardsJson, $boxImage = null, $coinFront = null, $coinBack = null, $cardBack = null) {
        if (!$boxImage) $boxImage = 'Decks/pokeball.png';
        if (!$coinFront) $coinFront = 'Coins/show(62).png';
        if (!$coinBack) $coinBack = 'Coins/coin-back.png';
        if (!$cardBack) $cardBack = 'pokemon_card_backside.png';

        $rows = self::query("SELECT id FROM decks WHERE id = ? AND user_id = ?", [$deckId, $userId]);
        if (!empty($rows)) {
            self::execute(
                "UPDATE decks SET name = ?, cards = ?, box_image = ?, coin_front = ?, coin_back = ?, card_back = ? WHERE id = ? AND user_id = ?",
                [$name, $cardsJson, $boxImage, $coinFront, $coinBack, $cardBack, $deckId, $userId]
            );
        } else {
            self::execute(
                "INSERT INTO decks (id, user_id, name, cards, is_starter, box_image, coin_front, coin_back, card_back) VALUES (?, ?, ?, ?, FALSE, ?, ?, ?, ?)",
                [$deckId, $userId, $name, $cardsJson, $boxImage, $coinFront, $coinBack, $cardBack]
            );
        }
        return [
            'id' => $deckId,
            'user_id' => $userId,
            'name' => $name,
            'cards' => json_decode($cardsJson, true),
            'box_image' => $boxImage,
            'coin_front' => $coinFront,
            'coin_back' => $coinBack,
            'card_back' => $cardBack
        ];
    }

    /**
     * Eliminar Mazo de Usuario (No inicial)
     */
    public static function deleteUserDeck($deckId, $userId) {
        return self::execute("DELETE FROM decks WHERE id = ? AND user_id = ? AND is_starter = FALSE", [$deckId, $userId]);
    }

    /**
     * Registrar resultado de batalla
     */
    public static function recordBattle($userId, $opponentName, $result, $duration, $isRanked = false, $userCategory = null, $userLevel = null, $opponentId = null, $opponentCategory = null, $opponentLevel = null, $deckName = null, $isPrivate = false) {
        self::execute("
            INSERT INTO battles (
                user_id, opponent_name, result, duration, 
                is_ranked, user_category, user_level, 
                opponent_id, opponent_category, opponent_level,
                deck_name, is_private
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $userId, $opponentName, $result, $duration,
            $isRanked ? 1 : 0, $userCategory, $userLevel,
            $opponentId, $opponentCategory, $opponentLevel,
            $deckName, $isPrivate ? 1 : 0
        ]);

        if ($result === 'won') {
            self::execute("UPDATE users SET victories = victories + 1 WHERE id = ?", [$userId]);
        }
    }

    /**
     * Obtener Historial de Batallas del Usuario
     */
    public static function getUserBattleHistory($userId) {
        return self::query("SELECT * FROM battles WHERE user_id = ? ORDER BY created_at DESC", [$userId]);
    }

    /**
     * Clasificación General Casual
     */
    public static function getLeaderboard() {
        return self::query("
            SELECT name, 
                (SELECT COUNT(*) FROM battles WHERE battles.user_id = users.id AND battles.result = 'won' AND battles.is_ranked = 0) as victories,
                (SELECT COUNT(*) FROM battles WHERE battles.user_id = users.id AND battles.is_ranked = 0) as total_games 
            FROM users 
            ORDER BY victories DESC, name ASC 
            LIMIT 250
        ");
    }

    /**
     * Posición en la Clasificación del Usuario
     */
    public static function getUserLeaderboardPosition($userId) {
        $user = self::findUserById($userId);
        if (!$user) return ['position' => 0, 'victories' => 0];

        $vRows = self::query(
            "SELECT COUNT(*) as victories FROM battles WHERE user_id = ? AND result = 'won' AND is_ranked = 0",
            [$userId]
        );
        $normalVictories = !empty($vRows) ? (int)$vRows[0]['victories'] : 0;

        $rows = self::query("
            SELECT COUNT(*) as count FROM (
                SELECT u.id, u.name, 
                    (SELECT COUNT(*) FROM battles b WHERE b.user_id = u.id AND b.result = 'won' AND b.is_ranked = 0) as victories
                FROM users u
            ) as temp
            WHERE victories > ? OR (temp.victories = ? AND temp.name < ?)
        ", [$normalVictories, $normalVictories, $user['name']]);

        return [
            'position' => ((int)$rows[0]['count']) + 1,
            'victories' => $normalVictories
        ];
    }

    /**
     * Configuración del Sistema de Rangos Competitivos
     */
    public static function getRankConfig() {
        return [
            'Principiante' => ['maxLevel' => 3, 'winsNeeded' => 3, 'lossesLimit' => 3, 'nextCategory' => 'Great', 'prevCategory' => null],
            'Great'        => ['maxLevel' => 4, 'winsNeeded' => 4, 'lossesLimit' => 4, 'nextCategory' => 'Experto', 'prevCategory' => 'Principiante'],
            'Experto'      => ['maxLevel' => 5, 'winsNeeded' => 5, 'lossesLimit' => 5, 'nextCategory' => 'Veterano', 'prevCategory' => 'Great'],
            'Veterano'     => ['maxLevel' => 5, 'winsNeeded' => 5, 'lossesLimit' => 5, 'nextCategory' => 'Ultra', 'prevCategory' => 'Experto'],
            'Ultra'        => ['maxLevel' => 5, 'winsNeeded' => 5, 'lossesLimit' => 5, 'nextCategory' => 'Maestro', 'prevCategory' => 'Veterano'],
            'Maestro'      => ['maxLevel' => 0, 'winsNeeded' => 0, 'lossesLimit' => 10, 'nextCategory' => null, 'prevCategory' => 'Ultra']
        ];
    }

    /**
     * Actualizar Estadísticas y Nivel Competitivo tras una Partida Ranked
     */
    public static function updateRankedStats($userId, $result) {
        $user = self::findUserById($userId);
        if (!$user) return null;

        $category = $user['ranked_category'] ?: 'Principiante';
        $level = ($user['ranked_level'] === null || $user['ranked_level'] === false) ? 1 : (int)$user['ranked_level'];
        $wins = (int)($user['consecutive_wins'] ?: 0);
        $losses = (int)($user['consecutive_losses'] ?: 0);
        $masterWins = (int)($user['master_ranked_wins'] ?: 0);

        $prevCategory = $category;
        $prevLevel = $level;

        $isPromotion = false;
        $promotionType = '';
        $isDemotion = false;
        $demotionType = '';

        $rankConfig = self::getRankConfig();
        if (!isset($rankConfig[$category])) {
            return array_merge($user, [
                'isPromotion' => false, 'promotionType' => '',
                'isDemotion' => false, 'demotionType' => ''
            ]);
        }
        $config = $rankConfig[$category];

        if ($result === 'won') {
            $losses = 0;
            // Recompensa base por victoria en Ranked (+100 PokeCoins)
            self::addCoins($userId, 100);

            if ($category === 'Maestro') {
                $masterWins += 1;
            } else {
                $wins += 1;
                if ($wins >= $config['winsNeeded']) {
                    $wins = 0;
                    $isPromotion = true;
                    if ($level >= $config['maxLevel']) {
                        $category = $config['nextCategory'];
                        $level = ($category === 'Maestro') ? 0 : 1;
                        $promotionType = 'category';
                        // Recompensa especial por ascenso de categoría (+500 PokeCoins + 3 Booster Tickets 🎟️)
                        self::addCoins($userId, 500);
                        self::addBoosterTickets($userId, 3);
                    } else {
                        $level += 1;
                        $promotionType = 'level';
                        // Recompensa por ascenso de nivel (+150 PokeCoins + 1 Booster Ticket 🎟️)
                        self::addCoins($userId, 150);
                        self::addBoosterTickets($userId, 1);
                    }
                }
            }
        } else if ($result === 'lost') {
            $wins = 0;
            $losses += 1;
            if ($losses >= $config['lossesLimit']) {
                $losses = 0;
                if ($category === 'Maestro') {
                    $category = 'Ultra';
                    $level = 5;
                } else {
                    if ($level === 1) {
                        if ($config['prevCategory']) {
                            $category = $config['prevCategory'];
                            $level = $rankConfig[$category]['maxLevel'];
                        } else {
                            $level = 1;
                        }
                    } else {
                        $level -= 1;
                    }
                }
            }

            if ($category !== $prevCategory) {
                $isDemotion = true;
                $demotionType = 'category';
            } else if ($level !== $prevLevel) {
                $isDemotion = true;
                $demotionType = 'level';
            }
        }

        self::execute("
            UPDATE users 
            SET ranked_category = ?, ranked_level = ?, consecutive_wins = ?, consecutive_losses = ?, master_ranked_wins = ?
            WHERE id = ?
        ", [$category, $level, $wins, $losses, $masterWins, $userId]);

        return array_merge($user, [
            'ranked_category' => $category,
            'ranked_level' => $level,
            'consecutive_wins' => $wins,
            'consecutive_losses' => $losses,
            'master_ranked_wins' => $masterWins,
            'isPromotion' => $isPromotion,
            'promotionType' => $promotionType,
            'isDemotion' => $isDemotion,
            'demotionType' => $demotionType
        ]);
    }

    /**
     * Tabla de Clasificación Competitiva (Ranked Leaderboard)
     */
    public static function getRankedLeaderboard($categoryFilter = null, $levelFilter = null) {
        $sql = "
            SELECT id, name, victories, ranked_category, ranked_level, consecutive_wins, master_ranked_wins,
              (SELECT COUNT(*) FROM battles WHERE battles.user_id = users.id AND battles.is_ranked = 1) as total_games
            FROM users
            WHERE 1=1
        ";
        $params = [];

        if ($categoryFilter && $categoryFilter !== 'all') {
            $sql .= " AND ranked_category = ?";
            $params[] = $categoryFilter;
        }

        if ($levelFilter && $levelFilter !== 'all') {
            $sql .= " AND ranked_level = ?";
            $params[] = (int)$levelFilter;
        }

        $sql .= "
            ORDER BY 
              CASE ranked_category
                WHEN 'Maestro' THEN 6
                WHEN 'Ultra' THEN 5
                WHEN 'Veterano' THEN 4
                WHEN 'Experto' THEN 3
                WHEN 'Great' THEN 2
                WHEN 'Principiante' THEN 1
                ELSE 0
              END DESC,
              ranked_level DESC,
              master_ranked_wins DESC,
              consecutive_wins DESC,
              name ASC
            LIMIT 250
        ";

        return self::query($sql, $params);
    }

    /**
     * Resumen Estadístico de Rangos
     */
    public static function getRankedStatsSummary() {
        $rows = self::query("
            SELECT ranked_category, COUNT(*) as count 
            FROM users 
            GROUP BY ranked_category
        ");

        $summary = [
            'Principiante' => 0,
            'Great'        => 0,
            'Experto'      => 0,
            'Veterano'     => 0,
            'Ultra'        => 0,
            'Maestro'      => 0
        ];

        foreach ($rows as $r) {
            if (isset($summary[$r['ranked_category']])) {
                $summary[$r['ranked_category']] = (int)$r['count'];
            }
        }

        return $summary;
    }

    /**
     * Obtener datos de perfil completos
     */
    public static function getUserProfileData($userId) {
        $rows = self::query("SELECT * FROM users WHERE id = ?", [$userId]);
        if (empty($rows)) return null;

        $user = $rows[0];
        $deckRows = self::query("
            SELECT deck_name, COUNT(*) as count 
            FROM battles 
            WHERE user_id = ? AND deck_name IS NOT NULL AND deck_name != ''
            GROUP BY deck_name 
            ORDER BY count DESC 
            LIMIT 1
        ", [$userId]);

        $user['most_used_deck'] = !empty($deckRows) ? $deckRows[0]['deck_name'] : 'Ninguno';
        return $user;
    }

    /**
     * Actualizar datos del perfil
     */
    public static function updateUserProfile($userId, $data) {
        $avatar = isset($data['avatar']) ? $data['avatar'] : null;
        $title = isset($data['title']) ? $data['title'] : null;
        $e1 = isset($data['featured_emblem_1']) ? $data['featured_emblem_1'] : null;
        $e2 = isset($data['featured_emblem_2']) ? $data['featured_emblem_2'] : null;
        $e3 = isset($data['featured_emblem_3']) ? $data['featured_emblem_3'] : null;

        self::execute("
            UPDATE users 
            SET avatar = COALESCE(?, avatar),
                title = COALESCE(?, title),
                featured_emblem_1 = ?,
                featured_emblem_2 = ?,
                featured_emblem_3 = ?
            WHERE id = ?
        ", [$avatar, $title, $e1, $e2, $e3, $userId]);
    }

    /**
     * Emblemas de Usuario
     */
    public static function getUserEmblems($userId) {
        return self::query("SELECT * FROM user_emblems WHERE user_id = ?", [$userId]);
    }

    /**
     * Actualizar Progreso de Emblema
     */
    public static function updateEmblemProgress($userId, $emblemId, $progress, $isUnlocked) {
        $rows = self::query("SELECT * FROM user_emblems WHERE user_id = ? AND emblem_id = ?", [$userId, $emblemId]);
        $unlockedAt = $isUnlocked ? date('Y-m-d H:i:s') : null;

        if (empty($rows)) {
            self::execute("
                INSERT INTO user_emblems (user_id, emblem_id, progress, unlocked_at)
                VALUES (?, ?, ?, ?)
            ", [$userId, $emblemId, $progress, $unlockedAt]);
        } else {
            $existing = $rows[0];
            $newUnlockedAt = $isUnlocked ? ($existing['unlocked_at'] ?: date('Y-m-d H:i:s')) : null;
            self::execute("
                UPDATE user_emblems
                SET progress = ?, unlocked_at = ?
                WHERE user_id = ? AND emblem_id = ?
            ", [$progress, $newUnlockedAt, $userId, $emblemId]);
        }
    }

    /**
     * Actualizar Progreso de Múltiples Emblemas en una sola transacción (Batch)
     */
    public static function updateEmblemsBatch($userId, array $emblemsData) {
        if (empty($emblemsData)) return;
        $pdo = self::getPDO();
        $now = date('Y-m-d H:i:s');

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO user_emblems (user_id, emblem_id, progress, unlocked_at)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    progress = VALUES(progress),
                    unlocked_at = IF(VALUES(unlocked_at) IS NOT NULL, COALESCE(unlocked_at, VALUES(unlocked_at)), NULL)
            ");

            foreach ($emblemsData as $item) {
                $emblemId = (string)$item['emblem_id'];
                $progress = max(0, (int)$item['progress']);
                $unlockedAt = !empty($item['is_unlocked']) ? $now : null;
                $stmt->execute([$userId, $emblemId, $progress, $unlockedAt]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Moderación: Cambiar ban status
     */
    public static function updateUserBanStatus($userId, $banExpiresAt, $banReason) {
        self::execute("UPDATE users SET ban_expires_at = ?, ban_reason = ? WHERE id = ?", [$banExpiresAt, $banReason, $userId]);
    }

    /**
     * Moderación: Eliminación lógica
     */
    public static function deleteUserFromSystem($userId) {
        self::execute("DELETE FROM decks WHERE user_id = ?", [$userId]);
        self::execute("DELETE FROM user_emblems WHERE user_id = ?", [$userId]);
        self::execute("
            UPDATE users 
            SET is_deleted = TRUE, 
                name = '[Usuario Eliminado]', 
                email = '[Eliminado]', 
                victories = 0, 
                ranked_category = 'Principiante',
                ranked_level = 1,
                consecutive_wins = 0, 
                consecutive_losses = 0, 
                master_ranked_wins = 0, 
                avatar = 'Icons/pikachu-.webp', 
                title = 'Novato', 
                featured_emblem_1 = NULL, 
                featured_emblem_2 = NULL, 
                featured_emblem_3 = NULL,
                casual_played = 0,
                casual_won = 0,
                ranked_played = 0,
                ranked_won = 0,
                max_damage = 0
            WHERE id = ?
        ", [$userId]);
    }

    /**
     * Moderación: Obtener lista de usuarios
     */
    public static function getAllUsersForModeration($searchQuery = '') {
        $sql = "SELECT id, email, name, role, is_mock, ban_expires_at, ban_reason, is_deleted, coins, booster_tickets FROM users";
        $params = [];
        if (!empty(trim($searchQuery))) {
            $sql .= " WHERE name LIKE ? OR id LIKE ? OR email LIKE ?";
            $wild = '%' . trim($searchQuery) . '%';
            $params = [$wild, $wild, $wild];
        }
        $sql .= " ORDER BY is_deleted ASC, role DESC, name ASC";
        return self::query($sql, $params);
    }

    /**
     * Administración: Otorgar o revocar múltiples cartas en user_cards dentro de una sola transacción
     */
    public static function updateUserCardsBatch($userId, array $cardIds, $unlock = true) {
        if (empty($cardIds)) return 0;
        $pdo = self::getPDO();
        $pdo->beginTransaction();
        try {
            $count = 0;
            if ($unlock) {
                $stmt = $pdo->prepare("
                    INSERT INTO user_cards (user_id, card_id, times_pulled)
                    VALUES (?, ?, 1)
                    ON DUPLICATE KEY UPDATE times_pulled = GREATEST(times_pulled, 1)
                ");
                foreach ($cardIds as $cid) {
                    $stmt->execute([$userId, (string)$cid]);
                    $count++;
                }
            } else {
                $stmt = $pdo->prepare("DELETE FROM user_cards WHERE user_id = ? AND card_id = ?");
                foreach ($cardIds as $cid) {
                    $stmt->execute([$userId, (string)$cid]);
                    $count += $stmt->rowCount();
                }
            }
            $pdo->commit();
            return $count;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Limpieza automática (Garbage Collection) de tablas volátiles y sesiones expiradas
     */
    public static function cleanupVolatileTables() {
        $lifetimeDays = defined('SESSION_LIFETIME_DAYS') ? max(1, (int)SESSION_LIFETIME_DAYS) : 30;
        try {
            self::execute("DELETE FROM sessions WHERE last_active < NOW() - INTERVAL ? DAY", [$lifetimeDays]);
            self::execute("DELETE FROM online_queues WHERE updated_at < NOW() - INTERVAL 5 MINUTE");
            self::execute("DELETE FROM online_private_rooms WHERE status = 'waiting' AND created_at < NOW() - INTERVAL 30 MINUTE");
            self::execute("DELETE FROM online_private_rooms WHERE status IN ('matched', 'cancelled') AND created_at < NOW() - INTERVAL 24 HOUR");
            self::execute("DELETE FROM online_messages WHERE created_at < NOW() - INTERVAL 1 HOUR");
            self::execute("UPDATE online_matches SET status = 'completed', reason = 'abandoned_timeout' WHERE status = 'active' AND updated_at < NOW() - INTERVAL 2 HOUR");
        } catch (Throwable $e) {
            error_log("[DB GC Warning] " . $e->getMessage());
        }
    }

    /**
     * Ejecuta GC probabilísticamente (~2%) con enfriamiento mínimo de 10 minutos para evitar sobrecarga
     */
    public static function maybeRunGarbageCollection() {
        try {
            if (random_int(1, 50) !== 1) return;
        } catch (Throwable $e) {
            return;
        }
        $gcLock = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'poketcg_gc_' . md5(DB_HOST . '|' . DB_NAME) . '.lock';
        if (file_exists($gcLock) && (time() - filemtime($gcLock)) < 600) {
            return;
        }
        @file_put_contents($gcLock, (string)time(), LOCK_EX);
        self::cleanupVolatileTables();
    }
}

