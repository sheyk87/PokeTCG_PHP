# 🃏 Pokémon TCG Duel Arena & Encyclopedia

Aplicación web completa de **Pokémon Trading Card Game (TCG)** desarrollada en **PHP 8+**, **MySQL (PDO)** y **JavaScript Vanilla (ES6+)**. Incluye combates locales contra Inteligencia Artificial, multijugador online en tiempo real (Casual, Competitivo/Ranked y Salas Privadas), Tienda con apertura de sobres (Booster Packs), Colección de cartas sobre **177 expansiones (20.776 cartas)**, Constructor de Mazos, Enciclopedia, **48 Emblemas/Logros**, Editor de Escenarios y Panel de Administración y Moderación con control de acceso por roles (RBAC).

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?logo=javascript&logoColor=black)
![Apache](https://img.shields.io/badge/Apache-mod__rewrite-D22128?logo=apache&logoColor=white)
![Security](https://img.shields.io/badge/Security-OWASP%20Top%2010-2ecc71)

---

## 📑 Tabla de Contenidos

1. [Características Principales](#-características-principales)
2. [Arquitectura del Sistema](#-arquitectura-del-sistema)
3. [Estructura de Directorios](#-estructura-de-directorios)
4. [Esquema de Base de Datos (Mermaid)](#-esquema-de-base-de-datos-mermaid)
5. [Referencia de Endpoints API REST](#-referencia-de-endpoints-api-rest)
6. [Instalación en Local (XAMPP / LAMP)](#-instalación-en-local-xampp--lamp)
7. [Despliegue en Hosting Compartido (cPanel / InfinityFree / Hostinger)](#-despliegue-en-hosting-compartido-cpanel--infinityfree--hostinger)
8. [Seguridad (OWASP Top 10)](#-seguridad-owasp-top-10)
9. [Solución de Problemas (Troubleshooting)](#-solución-de-problemas-troubleshooting)

---

## ✨ Características Principales

### 🎮 Modos de Juego y Motor Autoritativo
- **Vs I.A.**: Partidas locales contra oponente controlado por inteligencia artificial (`js/duel.js`).
- **Sala Online Casual**: Emparejamiento automático por cola online (`online_queues`).
- **Modo Competitivo (Ranked)**: 6 divisiones competitivas (`Principiante`, `Great`, `Experto`, `Veterano`, `Ultra`, `Maestro`), niveles internos, rachas de victorias/derrotas y matchmaking por cercanía de rango.
- **Salas Privadas**: Creación y unión a duelos amistosos mediante código de sala y contraseña opcional.
- **Motor de Juego Autoritativo en Servidor**: Validación de reglas, turnos, ataques, evoluciones, condiciones de estado y efectos ejecutados desde el servidor (`server/ServerGameState.php`, `server/EffectEngine.php`).
- **Doble Transporte Multijugador**:
  - **HTTP Polling REST** (`api/online_duel.php`): Funciona en cualquier **hosting compartido** sin necesidad de consola SSH ni procesos en segundo plano.
  - **WebSocket Daemon RFC 6455** (`server.php`): Alternativa en tiempo real para servidores locales o VPS con acceso CLI.
- **Sistema de Gritos Pokémon (Cries — Web Audio API)**:
  - Biblioteca de **1.351 gritos oficiales** (`cries/*.ogg`): Pokédex Nacional `1`–`1025` + **326 formas alternas** `10001`–`10326` (Megaevoluciones, formas regionales de Alola/Galar/Hisui/Paldea, Gigantamax/VMAX, Primigenios y formas de combate) con caché LRU en memoria (`js/cryManager.js`, `js/cryFormMap.js`).
  - Integrado en **Combate (Local y Online)** (entrada a Activo/Banca, evolución, ataque, retirada/cambio y efecto K.O. con tono grave/lento), **Enciclopedia** (al inspeccionar + botón 🔊), **Editor de Mazos** (al inspeccionar y al añadir cartas con anti-spam) y **Tienda** (cartas nuevas/raras al abrir sobres y compra de Singles).
  - **Configuración Granular + Previsualización en Vivo**: control de volumen (0%–100%), presets rápidos, switches independientes para cada sección y sub-evento, y ejemplos interactivos en el modal de Configuración.

### 🛒 Tienda Pokémon (PokéShop), Economía y Colección
- **Catálogo de 177 expansiones / 20.776 cartas** (`Sets/en.json` y `cards/en/*.json`), incluyendo la serie *Mega Evolution* hasta *Delta Reign* (`me6`) y *30th Celebration* (`me55` / `me55c`).
- **Economía Dual**: **PokéCoins (🪙)** (500 iniciales al registrarse) y **Tickets de Sobre (🎟️)**.
- **Apertura de Sobres (Booster Packs)**:
  - **Sobre Individual**: 100 🪙 o 1 🎟️ (10 cartas: 5 Comunes, 3 Poco Comunes, 1 Reverse Foil, 1 Hit con probabilidades: 70% Rare, 20% Rare Holo, 7% Ultra Rare, 3% Secret/Special Illustration).
  - **Caja de 10 Sobres (Booster Box)**: 900 🪙 (100 cartas).
  - **Compra de Cartas Individuales (Singles)**: Precios escalados por rareza (25 🪙 Common hasta 1.800 🪙 Secret/Gold).
- **Reciclaje de Repetidas**: Las cartas duplicadas obtenidas en sobres devuelven automáticamente PokéCoins según rareza.
- **Bloqueo de Set Completo**: Al alcanzar el 100% de cartas de una expansión, el sistema impide gastar monedas/tickets extra en ese set.
- **Transacciones Atómicas**: Uso de transacciones MySQL con bloqueo pesimista (`SELECT ... FOR UPDATE`) para evitar condiciones de carrera (doble gasto).

### 🎴 Constructor de Mazos y Enciclopedia
- **2 Mazos Iniciales Automáticos**: Al registrarse, cada usuario recibe *Overgrowth (Grass/Water Starter)* y *Zap! (Lightning/Psychic Starter)* junto con sus cartas desbloqueadas en `user_cards`.
- **Personalización Cosmética de Mazos**: Caja del mazo (`Decks`), cara y cruz de moneda (`Coins`) y fundas (`Sleeves`) con desbloqueo progresivo por victorias casuales y/o desbloqueo manual administrativo.
- **Enciclopedia Completa**: Explorador interactivo con búsqueda, filtros por expansión, tipo, rareza y vista detallada de cada carta.

### 🏆 Perfil, 48 Emblemas y Clasificaciones
- **48 Emblemas Evaluables** (`server/EmblemEvaluator.php`) divididos en 3 categorías:
  - `elemental` (12 emblemas: Maestros de tipo, Purista de Básicos, Maestro Evolutivo, etc.).
  - `combate` (15 emblemas: Victoria Impecable 6-0, Impacto Devastador 300+, Deckout, Remontada Épica, etc.).
  - `especial` (21 emblemas: Rachas, Gladiador Ranked, Rangos Pokéball/Masterball, Duelo Amistoso, etc.).
- **Perfil Público y Personalizable**: Selección de avatar, título y hasta 3 emblemas destacados visibles para otros jugadores.
- **Leaderboards en Vivo**: Clasificación Casual y Competitiva filtrable por categoría y nivel, además de monitor de jugadores en línea y últimas batallas recientes.
- **Historial de Combates**: Registro detallado con rival, tipo de partida, resultado, mazo utilizado y fecha.
- **Editor de Escenarios (Battlefields)**: Herramienta visual para ajustar coordenadas del tablero y persistirlas en `Assets/Battlefields/positions.json`.
- **Reglamento Integrado**: Acceso directo a las reglas oficiales (`Reglas/cri_rulebook_latam.pdf`) y guía interactiva de la arena.

### 🛡️ Panel de Administración y Moderación (RBAC)
- **Control Jerárquico de Roles**: `admin` > `moderator` > `user`. El primer usuario registrado en una base de datos vacía recibe automáticamente el rol `admin`.
- **Moderación (Admins y Moderadores)**:
  - Buscador por nombre, ID o correo electrónico.
  - Suspensiones (Ban) temporales (1h, 12h, 24h, 7d, 30d) o permanentes con motivo e **invalidación inmediata de sesiones activas**.
  - Inspección del historial de batallas de cualquier usuario.
  - Protección jerárquica: los moderadores no pueden sancionar a administradores ni a otros moderadores.
- **Administración Avanzada (Solo Administradores)**:
  - Gestión de saldo (**PokéCoins** y **Tickets de Sobre**) con botones de incremento rápido.
  - Cambio de roles (`user`, `moderator`, `admin`).
  - Eliminación lógica anonimizada (`is_deleted = 1`) que limpia mazos, emblemas y sesiones sin corromper el historial de los oponentes.
  - **Consola de Edición de Usuarios (Reales y Mock)**:
    - Edición completa de estadísticas (nombre en pantalla, victorias totales, partidas casuales/ranked, categoría y nivel ranked, rachas, daño máximo, monedas y tickets).
    - Habilitación/revocación manual de **cosméticos ampliados** (Avatares, Monedas, Fundas y Cajas de Mazo) validada contra lista blanca de archivos reales en `Assets/`.
    - Gestión individual y masiva en lote (*Habilitar Todos* / *Bloquear Todos* en una sola transacción SQL) de los **48 emblemas**.
    - **Editor de Colección de Cartas (`user_cards`)**: selector por expansión (177 sets), buscador por nombre/ID, activación/revocación individual y acciones masivas (*Desbloquear Set* / *Revocar Set*) en una sola transacción.

---

## 🏗️ Arquitectura del Sistema

```mermaid
flowchart LR
    subgraph Client["Cliente Web (SPA - HTML5 / CSS3 / Vanilla JS)"]
        UI["index.php + index.css"]
        APP["js/app.js<br/>(Auth, Perfil, Admin, Navegación)"]
        DUEL["js/duel.js & js/onlineDuel.js<br/>(Vs IA / Multijugador)"]
        SHOP["js/shop.js & js/deckbuilder.js<br/>(Tienda / Mazos / Enciclopedia)"]
    end

    subgraph WebServer["Servidor Apache + PHP 8+"]
        HT[".htaccess<br/>(URL Rewrite + Auth Header)"]
        API["api/*.php<br/>(REST JSON Endpoints)"]
        ENGINE["server/<br/>(ServerGameState, EffectEngine,<br/>CardLoader, EmblemEvaluator)"]
        WS["server.php<br/>(WebSocket Daemon Opcional)"]
        DBLayer["db.php<br/>(PDO Singleton + Transacciones)"]
    end

    subgraph Storage["Persistencia y Activos"]
        MYSQL[("MySQL / MariaDB<br/>(11 Tablas InnoDB)")]
        CARDS["cards/en/*.json<br/>(177 Expansiones)"]
        ASSETS["Assets/ & cries/<br/>(Imágenes, Tableros y 1.351 Cries)"]
    end

    UI --> APP & DUEL & SHOP
    APP & DUEL & SHOP -- "HTTPS / Fetch + Bearer Token" --> HT
    HT --> API
    DUEL -. "WS Opcional (Local/VPS)" .-> WS
    API --> ENGINE
    WS --> ENGINE
    API & ENGINE & WS --> DBLayer
    DBLayer --> MYSQL
    ENGINE & API --> CARDS
    UI & API --> ASSETS
```

---

## 📁 Estructura de Directorios

```text
poketcg/
├── index.php                  # Interfaz principal SPA (14 pantallas y modales)
├── index.css                  # Estilos globales, diseño responsive y temas
├── config.example.php         # Plantilla segura de configuración (copiar como config.php)
├── .gitignore                 # Excluye config.php, .env, logs y temporales de Git
├── db.php                     # Capa de acceso a datos PDO, GC automático y transacciones
├── schema.sql                 # Esquema SQL completo de la base de datos (11 tablas)
├── reset_db.sql               # Script auxiliar para reinicio de base de datos
├── server.php                 # Servidor daemon WebSocket RFC 6455 (opcional CLI)
├── .htaccess                  # Reglas mod_rewrite, cabeceras OWASP y bloqueo de archivos sensibles
├── api/
│   ├── auth.php               # Google OAuth, Login Mock, validación Bearer y sesión
│   ├── user.php               # Perfil propio/público, actualización de avatar y emblemas
│   ├── admin.php              # Moderación, bans, roles, economía y edición de usuarios
│   ├── decks.php              # CRUD de mazos con validación de cosméticos desbloqueados
│   ├── shop.php               # Colección, apertura de sobres/cajas y compra de singles
│   ├── online_duel.php        # Matchmaking, salas privadas y motor online por HTTP Polling
│   ├── leaderboard.php        # Rankings Casual y Competitivo + estadísticas personales
│   ├── history.php            # Historial de combates del usuario autenticado
│   ├── server_status.php      # Jugadores activos, colas en vivo y batallas recientes
│   └── cosmetics.php          # Catálogo de iconos, monedas, fundas y posiciones de tablero
├── server/
│   ├── ServerGameState.php    # Máquina de estados autoritativa de duelos TCG
│   ├── EffectEngine.php       # Motor de efectos de ataques y cartas de Entrenador
│   ├── EmblemEvaluator.php    # Catálogo y evaluación automática de los 48 emblemas
│   └── CardLoader.php         # Cargador y caché en memoria de cartas desde JSON
├── js/
│   ├── app.js                 # Controlador principal (sesión, perfil, leaderboard, admin)
│   ├── duel.js                # Motor local de duelos Vs I.A.
│   ├── onlineDuel.js          # Cliente multijugador online (HTTP Polling / WebSocket)
│   ├── deckbuilder.js         # Constructor de mazos y personalización cosmética
│   ├── shop.js                # Tienda Pokémon, animaciones de sobres y colección
│   ├── encyclopedia.js        # Buscador y visor de enciclopedia de cartas
│   ├── battlefieldEditor.js   # Editor visual de coordenadas de escenarios
│   ├── database.js            # Carga asíncrona de catálogo JSON en cliente
│   ├── cryManager.js          # Motor Web Audio API de gritos Pokémon con caché LRU y anti-spam
│   ├── cryFormMap.js          # Mapeo verificado de formas alternas (10001-10326) y respaldo Pokédex
│   ├── effectEngine.js        # Motor de efectos para partidas locales Vs I.A.
│   └── gameRules.js           # Reglas auxiliares del tablero
├── cards/en/                  # 177 archivos JSON con definiciones de cartas por expansión (20.776 cartas)
├── cries/                     # 1.351 archivos de audio de gritos Pokémon (1-1025 y 10001-10326)
├── Assets/                    # Imágenes (Battlefields, Coins, Decks, emblems, Icons, Sleeves)
├── Sets/                      # Catálogo maestro Sets/en.json (177 sets) e imágenes locales (Base Set)
└── Reglas/                    # Reglamentos oficiales de Pokémon TCG en PDF/Markdown
```

---

## 🗄️ Esquema de Base de Datos (Mermaid)

La base de datos utiliza **MySQL / MariaDB** con motor **InnoDB** y codificación `utf8mb4_unicode_ci`. Cuenta con **11 tablas** definidas en [schema.sql](schema.sql):

```mermaid
erDiagram
    users {
        VARCHAR(255) id PK
        VARCHAR(255) email UK
        VARCHAR(255) name
        INT victories
        VARCHAR(50) ranked_category
        INT ranked_level
        INT consecutive_wins
        INT consecutive_losses
        INT master_ranked_wins
        VARCHAR(255) avatar
        VARCHAR(50) featured_emblem_1
        VARCHAR(50) featured_emblem_2
        VARCHAR(50) featured_emblem_3
        VARCHAR(255) title
        INT casual_played
        INT casual_won
        INT ranked_played
        INT ranked_won
        INT max_damage
        INT max_win_streak_casual
        INT max_win_streak_ranked
        INT current_win_streak_casual
        INT current_win_streak_ranked
        VARCHAR(20) role
        INT coins
        INT booster_tickets
        TINYINT(1) is_mock
        DATETIME ban_expires_at
        VARCHAR(255) ban_reason
        TEXT unlocked_cosmetics
        TINYINT(1) is_deleted
    }

    decks {
        VARCHAR(255) id PK
        VARCHAR(255) user_id FK
        VARCHAR(255) name
        JSON cards
        TINYINT(1) is_starter
        VARCHAR(255) box_image
        VARCHAR(255) coin_front
        VARCHAR(255) coin_back
        VARCHAR(255) card_back
    }

    battles {
        INT id PK
        VARCHAR(255) user_id FK
        VARCHAR(255) opponent_name
        ENUM result
        INT duration
        TINYINT(1) is_ranked
        VARCHAR(50) user_category
        INT user_level
        VARCHAR(255) opponent_id
        VARCHAR(50) opponent_category
        INT opponent_level
        VARCHAR(255) deck_name
        TINYINT(1) is_private
        TIMESTAMP created_at
    }

    user_emblems {
        VARCHAR(255) user_id PK,FK
        VARCHAR(255) emblem_id PK
        INT progress
        TIMESTAMP unlocked_at
    }

    sessions {
        VARCHAR(255) token PK
        VARCHAR(255) user_id FK
        TIMESTAMP created_at
        TIMESTAMP last_active
    }

    user_cards {
        VARCHAR(255) user_id PK,FK
        VARCHAR(100) card_id PK
        TIMESTAMP unlocked_at
        INT times_pulled
    }

    shop_transactions {
        INT id PK
        VARCHAR(255) user_id FK
        ENUM item_type
        VARCHAR(100) item_id
        INT cost
        TIMESTAMP created_at
    }

    online_queues {
        INT id PK
        VARCHAR(255) user_id UK
        VARCHAR(255) deck_id
        ENUM queue_type
        VARCHAR(50) category
        INT level
        TIMESTAMP updated_at
    }

    online_private_rooms {
        VARCHAR(50) room_id PK
        VARCHAR(255) creator_id
        VARCHAR(255) deck_id
        VARCHAR(255) password
        ENUM status
        TIMESTAMP created_at
    }

    online_matches {
        VARCHAR(255) id PK
        VARCHAR(255) p1_id
        VARCHAR(255) p2_id
        VARCHAR(255) p1_deck_id
        VARCHAR(255) p2_deck_id
        TINYINT(1) is_ranked
        TINYINT(1) is_private
        LONGTEXT game_state
        ENUM status
        VARCHAR(255) winner_id
        VARCHAR(255) reason
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    online_messages {
        INT id PK
        VARCHAR(255) match_id
        VARCHAR(255) user_id
        VARCHAR(50) msg_type
        LONGTEXT payload
        TIMESTAMP created_at
    }

    users ||--o{ decks : "posee (CASCADE)"
    users ||--o{ battles : "registra (CASCADE)"
    users ||--o{ user_emblems : "desbloquea (CASCADE)"
    users ||--o{ sessions : "mantiene (CASCADE)"
    users ||--o{ user_cards : "colecciona (CASCADE)"
    users ||--o{ shop_transactions : "compra (CASCADE)"
    users ||--o| online_queues : "espera_en"
    users ||--o{ online_private_rooms : "crea"
    users ||--o{ online_matches : "juega_como_p1_o_p2"
    online_matches ||--o{ online_messages : "emite_eventos"
```

### Resumen de Tablas
| Tabla | Propósito |
| :--- | :--- |
| `users` | Cuentas de usuarios (reales y mock), estadísticas, rango competitivo, economía, rol, ban y cosméticos desbloqueados. |
| `decks` | Mazos de 60 cartas en formato JSON, mazos iniciales y cosméticos asignados (caja, monedas, fundas). |
| `battles` | Historial persistente de partidas casuales, ranked y privadas. |
| `user_emblems` | Progreso numérico y fecha de desbloqueo de los 48 emblemas por usuario. |
| `sessions` | Tokens Bearer activos y marca `last_active` para conteo de usuarios en línea. |
| `user_cards` | Colección de cartas desbloqueadas y contador `times_pulled`. |
| `shop_transactions` | Auditoría de compras de sobres, cajas y cartas individuales. |
| `online_queues` | Cola temporal de emparejamiento Casual y Ranked para HTTP Polling. |
| `online_private_rooms` | Salas privadas en espera con soporte de contraseña. |
| `online_matches` | Estado completo serializado (`game_state`) de las partidas online activas/finalizadas. |
| `online_messages` | Cola de eventos/mensajes entregados a cada jugador en cada ciclo de polling. |

---

## 🔌 Referencia de Endpoints API REST

Todos los endpoints aceptan rutas amigables vía `.htaccess` o invocación directa mediante `api/<archivo>.php?action=...`. Los endpoints protegidos requieren la cabecera `Authorization: Bearer <token>`.

| Módulo | Método | Ruta / Acción | Acceso | Descripción |
| :--- | :---: | :--- | :---: | :--- |
| **Auth** | `POST` | `api/auth.php?action=google` | Público | Login/registro con Google Identity JWT. |
| **Auth** | `POST` | `api/auth.php?action=mock` | Público | Acceso rápido de prueba (crea cuenta `mock-*`). |
| **Auth** | `GET` | `api/auth.php?action=session` | Usuario | Valida token activo y devuelve perfil de sesión. |
| **Auth** | `GET` | `api/auth.php?action=config` | Público | Devuelve `googleClientId` configurado. |
| **Usuario** | `GET` | `api/user.php?action=profile` | Usuario | Perfil completo + mazo más usado. |
| **Usuario** | `POST` | `api/user.php?action=update_profile` | Usuario | Actualiza título, avatar y emblemas destacados. |
| **Usuario** | `POST` | `api/user.php?action=update_avatar` | Usuario | Cambia avatar validando victorias o desbloqueo manual. |
| **Usuario** | `GET` | `api/user.php?action=emblems` | Usuario | Lista de 48 emblemas con progreso del usuario. |
| **Usuario** | `GET` | `api/user.php?action=public_profile&id=` | Usuario | Perfil público y emblemas de cualquier jugador. |
| **Mazos** | `GET` | `api/decks.php` | Usuario | Lista los mazos del usuario autenticado. |
| **Mazos** | `POST` | `api/decks.php?action=save` | Usuario | Guarda/actualiza mazo validando cosméticos. |
| **Mazos** | `POST` | `api/decks/delete` | Usuario | Elimina un mazo no inicial. |
| **Tienda** | `GET` | `api/shop.php?action=collection` | Usuario | Saldo (monedas/tickets) y lista de cartas poseídas. |
| **Tienda** | `POST` | `api/shop.php?action=buy_pack` | Usuario | Compra/canjea sobre individual o caja (10 sobres). |
| **Tienda** | `POST` | `api/shop.php?action=buy_single` | Usuario | Compra directa de una carta individual. |
| **Online** | `POST` | `api/online_duel.php?action=*` | Usuario | Colas, salas privadas, polling y acciones de duelo. |
| **Ranking** | `GET` | `api/leaderboard.php` | Público* | Leaderboard Casual (`?type=ranked` para Competitivo). |
| **Historial** | `GET` | `api/history.php` | Usuario | Historial de batallas del usuario actual. |
| **Estado** | `GET` | `api/server_status.php` | Público | Jugadores activos, colas y `?action=recent`. |
| **Cosméticos**| `GET` | `api/cosmetics.php?action=*` | Público | Catálogo de `icons`, `coins`, `sleeves`, `decks`, `battlefields`. |
| **Cosméticos**| `POST` | `api/cosmetics.php?action=save_positions` | Admin | Guarda coordenadas del editor de escenarios en `positions.json`. |
| **Admin** | `GET` | `api/admin.php?action=users&q=` | Mod/Admin | Lista y filtra todos los usuarios registrados. |
| **Admin** | `POST` | `api/admin.php?action=ban` | Mod/Admin | Aplica o remueve suspensión (invalida sesiones). |
| **Admin** | `GET` | `api/admin.php?action=history&id=` | Mod/Admin | Consulta historial de combates de un usuario. |
| **Admin** | `POST` | `api/admin.php?action=economy` | Admin | Modifica saldo de PokéCoins y Tickets. |
| **Admin** | `POST` | `api/admin.php?action=role` | Admin | Cambia rol (`user`, `moderator`, `admin`). |
| **Admin** | `DELETE` | `api/admin.php?action=delete&id=` | Admin | Eliminación lógica anonimizada de cuenta. |
| **Admin** | `POST` | `api/admin.php?action=user_stats` | Admin | Edita estadísticas completas (reales y mock). |
| **Admin** | `POST` | `api/admin.php?action=user_cosmetics` | Admin | Habilita/revoca avatares, monedas, fundas y cajas (lista blanca). |
| **Admin** | `POST` | `api/admin.php?action=user_emblem` | Admin | Edita progreso/desbloqueo de un emblema. |
| **Admin** | `POST` | `api/admin.php?action=user_emblems_batch` | Admin | Habilita o bloquea todos los emblemas en 1 transacción. |
| **Admin** | `GET` | `api/admin.php?action=user_collection&id=` | Admin | Obtiene cartas poseídas del usuario y catálogo de sets. |
| **Admin** | `POST` | `api/admin.php?action=user_cards_update` | Admin | Otorga o revoca cartas individuales o expansiones completas en lote. |

---

## 💻 Instalación en Local (XAMPP / LAMP)

### Requisitos Previos
- **PHP 8.0 o superior** (con extensiones `pdo_mysql`, `json`, `mbstring` y `sockets` si se usa el daemon WebSocket).
- **MySQL 8.0+ o MariaDB 10.4+**.
- **Apache** con `mod_rewrite` habilitado.

### Pasos de Instalación

1. **Clonar el repositorio** dentro del directorio web (ej. `C:\xampp\htdocs\poketcg`):
   ```bash
   git clone <URL_DEL_REPOSITORIO> poketcg
   cd poketcg
   ```

2. **Crear la base de datos**:
   - Inicia **Apache** y **MySQL** desde XAMPP Control Panel.
   - Importa [schema.sql](schema.sql) desde **phpMyAdmin** o por consola:
     ```bash
     mysql -u root -p < schema.sql
     ```
   *(Nota: `db.php` también puede auto-inicializar las tablas si el usuario MySQL cuenta con permisos `CREATE DATABASE`.)*

3. **Crear y configurar `config.php`** a partir de la plantilla [config.example.php](config.example.php):
   ```bash
   cp config.example.php config.php
   ```
   Edita `config.php` para entorno local:
   ```php
   define('APP_ENV', 'development');
   define('ALLOW_MOCK_LOGIN', true);
   define('DB_AUTO_INIT', true);
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'pkmn_cards_db');
   define('GOOGLE_CLIENT_ID', 'TU_GOOGLE_CLIENT_ID.apps.googleusercontent.com');
   ```
   *(Nota: con `DB_AUTO_INIT = true`, `db.php` inicializa las tablas automáticamente una única vez y crea un archivo marcador en el directorio temporal para evitar ejecutar DDL en cada petición.)*

4. **Abrir la aplicación**:
   - Navega a `http://localhost/poketcg/`.
   - El **primer usuario** que inicie sesión (por Google o Mock) será promovido automáticamente a **Administrador (`admin`)**.

5. *(Opcional)* **Iniciar servidor WebSocket local**:
   ```bash
   php server.php
   ```
   *(No es necesario para jugar online: el modo HTTP Polling funciona automáticamente solo con Apache + MySQL.)*

---

## 🌐 Despliegue en Hosting Compartido (cPanel / InfinityFree / Hostinger)

El sistema está diseñado para desplegarse en hosting compartido PHP/MySQL **sin requerir Node.js, Composer ni acceso SSH**.

### Paso 1: Crear la Base de Datos en el Panel del Hosting
1. Ingresa al panel de tu hosting (cPanel, VistaPanel / InfinityFree, hPanel).
2. Crea una nueva base de datos MySQL y un usuario con **todos los privilegios** sobre esa base de datos.
3. Anota los 4 datos: `Host MySQL` (ej. `sqlXXX.tuhosting.com` o `localhost`), `Nombre de BD`, `Usuario` y `Contraseña`.
4. Abre **phpMyAdmin**, selecciona tu base de datos recién creada e **importa [schema.sql](schema.sql)**.
   > **ℹ️ Hosting Compartido:** Si tu proveedor no permite `CREATE DATABASE` en SQL, elimina las líneas 4 y 5 de `schema.sql` antes de importarlo. En PHP, `db.php` se conecta **directamente** a `DB_NAME` y con `DB_AUTO_INIT = false` (valor por defecto en `APP_ENV = 'production'`) nunca intenta crear la base de datos ni ejecutar DDL por petición.

### Paso 2: Subir los Archivos
1. Sube todo el contenido del proyecto a `htdocs/` o `public_html/` mediante FTP (FileZilla) o el Administrador de Archivos.
2. Copia `config.example.php` como `config.php` directamente en el servidor con tus credenciales de producción.
3. Verifica que `.htaccess` se haya subido correctamente en la raíz del sitio (los archivos que empiezan con punto suelen ocultarse en algunos clientes FTP).

### Paso 3: Configurar `config.php` para Producción
Edita `config.php` en el servidor (o define variables de entorno si tu hosting lo soporta):
```php
define('APP_ENV', 'production');          // Desactiva Mock Login y DB_AUTO_INIT automáticamente
define('ALLOW_MOCK_LOGIN', false);        // Oculta y bloquea (403) el acceso de prueba
define('DB_AUTO_INIT', false);            // Cero consultas DDL en tiempo de ejecución
define('SESSION_LIFETIME_DAYS', 30);      // Expiración de sesiones inactivas
define('DB_HOST', 'TU_HOST_MYSQL');
define('DB_USER', 'TU_USUARIO_MYSQL');
define('DB_PASS', 'TU_PASSWORD_SEGURO');
define('DB_NAME', 'TU_NOMBRE_BD');
define('GOOGLE_CLIENT_ID', 'TU_GOOGLE_CLIENT_ID.apps.googleusercontent.com');
```

### Paso 4: Configurar Google OAuth 2.0 (HTTPS Obligatorio)
1. Accede a [Google Cloud Console](https://console.cloud.google.com/) → **APIs y servicios** → **Credenciales**.
2. Crea o edita un **ID de cliente de OAuth 2.0 (Aplicación web)**.
3. En **Orígenes autorizados de JavaScript**, agrega tu dominio con HTTPS:
   - `https://tudominio.com`
   - `https://www.tudominio.com`
4. Copia el **Client ID** resultante en `GOOGLE_CLIENT_ID` dentro de `config.php`.

### Paso 5: Verificar `.htaccess` y Cabecera `Authorization`
En muchos hostings compartidos (FastCGI / PHP-FPM / InfinityFree), Apache elimina por defecto la cabecera `Authorization`. Este proyecto ya incluye las reglas necesarias en [.htaccess](.htaccess):
```apache
SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1
RewriteCond %{HTTP:Authorization} ^(.*)
RewriteRule .* - [e=HTTP_AUTHORIZATION:%1]
```
Si tu hosting deshabilita `mod_rewrite`, la mayoría de las peticiones del frontend apuntan directamente a `./api/<archivo>.php?action=...`, manteniendo la compatibilidad.

### Paso 6: Permisos y Verificación Final
- Asegúrate de que la carpeta `Assets/Battlefields/` tenga permisos de escritura (`755` o `775`) solo si deseas guardar cambios desde el Editor de Escenarios.
- Activa el certificado **SSL (HTTPS)** gratuito (Let's Encrypt / Cloudflare).
- Inicia sesión primero con tu cuenta real de Google para obtener automáticamente el rol **`admin`**.

---

## 🔒 Seguridad (OWASP Top 10)

### Medidas Implementadas en el Proyecto
| Categoría OWASP | Control Implementado |
| :--- | :--- |
| **A01 — Control de Acceso Roto** | Validación estricta de roles (`admin`, `moderator`, `user`) en `api/admin.php` y `api/cosmetics.php?action=save_positions`, protección jerárquica de moderación, imposibilidad de auto-eliminarse y bloqueo Apache en `.htaccess` de archivos sensibles (`config.php`, `schema.sql`, `.env`). |
| **A02 — Fallos Criptográficos** | Credenciales excluidas del repositorio mediante `.gitignore` + plantilla `config.example.php`; verificación criptográfica RS256 de tokens JWT de Google contra las claves públicas JWKS (con caché y rotación automática de `kid`) y fallback HTTPS a `tokeninfo`. |
| **A03 — Inyección (SQLi / XSS)** | 100% de consultas SQL mediante **PDO Prepared Statements** (`PDO::ATTR_EMULATE_PREPARES => false`). Sanitización en servidor (`sanitize_string`) y escape HTML en frontend (`escapeHtml`). |
| **A04 — Diseño Inseguro** | Economía de tienda con transacciones InnoDB + `SELECT ... FOR UPDATE`; precio de cartas individuales (`buy_single`) resuelto **exclusivamente en servidor** desde los JSON oficiales; validación completa de propiedad de cartas (`user_cards`), reglas de mazo (≤ 60 cartas, ≤ 4 copias salvo Energías Básicas), cosméticos y emblemas/títulos desbloqueados en `api/decks.php` y `api/user.php`. |
| **A05 — Configuración de Seguridad** | Cabeceras HTTP de seguridad (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`) en `config.php` y `.htaccess`, manteniendo compatibilidad CORS (`Access-Control-Allow-Origin: *`). Desactivación configurable del Login Mock vía `ALLOW_MOCK_LOGIN = false`. |
| **A07 — Fallos de Autenticación** | Tokens Bearer aleatorios de 192 bits (`bin2hex(random_bytes(24))`), expiración automática por inactividad (`SESSION_LIFETIME_DAYS`), revocación inmediata al banear/eliminar y recolección de basura automática (GC) de sesiones, colas, salas y mensajes expirados. |

### Recomendaciones Adicionales para Producción a Gran Escala
1. **Activar HTTPS obligatorio** (Let's Encrypt / Cloudflare) y redirección HTTP → HTTPS.
2. **Rate Limiting**: Añadir limitación de peticiones en Cloudflare o Apache (`mod_evasive` / WAF) para proteger `api/auth.php` y `api/shop.php` contra fuerza bruta.
3. **Respaldos automatizados de MySQL**: Programar backups diarios de `users`, `decks`, `user_cards`, `battles` y `user_emblems`.

---

## 🛠️ Solución de Problemas (Troubleshooting)

- **Error `401 Unauthorized` al iniciar sesión en hosting compartido**: Verifica que `.htaccess` esté activo en la raíz y que `SetEnvIf Authorization` no sea bloqueado por el servidor. Como respaldo, `api/auth.php` también soporta cabeceras `X-Authorization` y el parámetro `token`.
- **Error al conectar con MySQL en hosting compartido (`Access denied`)**: Verifica las credenciales en `config.php`, asegúrate de haber importado `schema.sql` desde phpMyAdmin y mantén `APP_ENV = 'production'` / `DB_AUTO_INIT = false`.
- **El botón de Google Sign-In no aparece**: Asegúrate de que el dominio (con protocolo exacto `http://` o `https://` y puerto) esté registrado en *Orígenes autorizados de JavaScript* en Google Cloud Console y coincida con `GOOGLE_CLIENT_ID` en `config.php`.
- **Las imágenes de avatares o cartas no cargan**: Verifica que la capitalización de carpetas (`Assets/Icons`, `Assets/Coins`, `Assets/Sleeves`, `Assets/emblems/Jugador`) se respete exactamente en servidores Linux (que son *case-sensitive*, a diferencia de Windows).
