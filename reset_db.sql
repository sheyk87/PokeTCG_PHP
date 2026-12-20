-- ==============================================================================
-- SCRIPT DE REINICIO DE BASE DE DATOS POKÉMON TCG
-- Ejecutar este archivo completo en phpMyAdmin o MySQL CLI
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS shop_transactions;
DROP TABLE IF EXISTS user_cards;
DROP TABLE IF EXISTS online_messages;
DROP TABLE IF EXISTS online_matches;
DROP TABLE IF EXISTS online_private_rooms;
DROP TABLE IF EXISTS online_queues;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS user_emblems;
DROP TABLE IF EXISTS battles;
DROP TABLE IF EXISTS decks;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabla Users
CREATE TABLE users (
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
    booster_tickets INT DEFAULT 0,
    is_mock TINYINT(1) DEFAULT 0,
    ban_expires_at DATETIME DEFAULT NULL,
    ban_reason VARCHAR(255) DEFAULT NULL,
    unlocked_cosmetics TEXT DEFAULT NULL,
    is_deleted TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabla Decks
CREATE TABLE decks (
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

-- 3. Tabla Battles
CREATE TABLE battles (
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

-- 4. Tabla User Emblems
CREATE TABLE user_emblems (
    user_id VARCHAR(255) NOT NULL,
    emblem_id VARCHAR(255) NOT NULL,
    progress INT DEFAULT 0,
    unlocked_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (user_id, emblem_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Tabla Sessions
CREATE TABLE sessions (
    token VARCHAR(255) PRIMARY KEY,
    user_id VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Tabla Online Queues
CREATE TABLE online_queues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(255) NOT NULL,
    deck_id VARCHAR(255) NOT NULL,
    queue_type ENUM('normal', 'ranked') DEFAULT 'normal',
    category VARCHAR(50) DEFAULT 'Principiante',
    level INT DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY idx_online_queue_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Tabla Online Private Rooms
CREATE TABLE online_private_rooms (
    room_id VARCHAR(50) PRIMARY KEY,
    creator_id VARCHAR(255) NOT NULL,
    deck_id VARCHAR(255) NOT NULL,
    password VARCHAR(255) DEFAULT '',
    status ENUM('waiting', 'matched', 'cancelled') DEFAULT 'waiting',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Tabla Online Matches
CREATE TABLE online_matches (
    id VARCHAR(255) PRIMARY KEY,
    p1_id VARCHAR(255) NOT NULL,
    p2_id VARCHAR(255) NOT NULL,
    p1_deck_id VARCHAR(255) NOT NULL,
    p2_deck_id VARCHAR(255) NOT NULL,
    is_ranked TINYINT(1) DEFAULT 0,
    is_private TINYINT(1) DEFAULT 0,
    game_state LONGTEXT NOT NULL,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    winner_id VARCHAR(255) DEFAULT NULL,
    reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Tabla Online Messages
CREATE TABLE online_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id VARCHAR(255) DEFAULT NULL,
    user_id VARCHAR(255) NOT NULL,
    msg_type VARCHAR(50) NOT NULL,
    payload LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_online_msg_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Tabla User Cards (Coleccionismo y Pack Opening)
CREATE TABLE user_cards (
    user_id VARCHAR(255) NOT NULL,
    card_id VARCHAR(100) NOT NULL,
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    times_pulled INT DEFAULT 1,
    PRIMARY KEY (user_id, card_id),
    KEY idx_user_cards_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Tabla Shop Transactions (Historial de Compras de la Tienda)
CREATE TABLE shop_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(255) NOT NULL,
    item_type ENUM('pack', 'box', 'single_card') NOT NULL,
    item_id VARCHAR(100) NOT NULL,
    cost INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_shop_tx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

