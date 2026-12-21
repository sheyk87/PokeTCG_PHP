<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pokémon TCG Duel Arena & Encyclopedia</title>
  <!-- Google Fonts: Outfit & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="index.css?v=<?php echo time(); ?>">
  <link rel="icon" href="Assets/Icons/monster-ball-poke-ball.webp" type="image/webp">
  <!-- Google Identity Services -->
  <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>

<body>

  <!-- Loading Overlay -->
  <div id="loading-overlay" class="overlay active">
    <div class="spinner-container">
      <div class="pokeball-spinner"></div>
      <p>Cargando Base de Datos de Cartas...</p>
    </div>
  </div>

  <!-- Main Container (SPA) -->
  <main id="app-container">

    <!-- SCREEN 0: Login -->
    <section id="screen-login" class="app-screen active">
      <div class="menu-background">
        <div class="bg-gradient-circle"></div>
      </div>
      <div class="menu-content login-box">
        <div class="logo-container">
          <div class="logo-glow"></div>
          <h1 class="game-title">POKÉMON</h1>
          <span class="game-subtitle">TCG DUEL ARENA</span>
        </div>

        <div class="login-card">
          <h2>Iniciar Sesión</h2>
          <p>Identifícate para gestionar tus mazos, ver tu historial y jugar online.</p>

          <div class="auth-buttons">
            <!-- Google Sign-in button -->
            <div id="google-signin-btn-parent">
              <div id="google-signin-btn"></div>
            </div>

            <div class="mock-login-form">
              <div class="divider">
                <span>Ó</span>
              </div>
              <label for="mock-username">Acceso Rápido de Prueba</label>
              <div class="mock-input-group">
                <input type="text" id="mock-username" placeholder="Nombre de Entrenador (Ej: Ash)">
                <button id="btn-mock-login" class="menu-btn primary compact"
                  style="padding: 10px 16px;">Ingresar</button>
              </div>
            </div>
          </div>

          <div class="public-actions" style="margin-top: 20px; display: flex; gap: 10px; justify-content: center;">
            <button id="btn-login-leaderboard" class="action-btn">🏆 Leaderboard</button>
          </div>
        </div>
      </div>
    </section>

    <!-- SCREEN 1: Main Menu -->
    <section id="screen-menu" class="app-screen">
      <div class="menu-background">
        <div class="bg-gradient-circle"></div>
      </div>
      <div class="menu-content menu-dashboard-layout">

        <!-- Column 1: Profile and Stats (Left Panel) -->
        <div class="menu-left-panel">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0; margin-bottom: 12px; width: 100%;">
            <div class="menu-section-title" style="margin: 0;">Mi Perfil</div>
            <button id="btn-edit-profile" class="menu-btn secondary compact" style="font-size: 0.75rem; height: 26px; padding: 0 10px; display: flex; align-items: center; gap: 4px; border-radius: 6px; cursor: pointer; border: 1px solid rgba(255, 255, 255, 0.15); background: rgba(255, 255, 255, 0.05); color: #fff; width: auto; margin: 0;">
              <span>👤</span> Editar
            </button>
          </div>
          <!-- User Profile widget in Menu -->
          <div id="menu-user-profile" class="user-profile-widget" style="display: none; margin-bottom: 15px; display: flex; flex-direction: column; gap: 10px; width: 100%;">
            <div class="user-profile-info"
              style="display: flex; align-items: center; gap: 15px; background: rgba(255, 255, 255, 0.05); padding: 12px 20px; border-radius: 12px; border: 1px solid var(--color-border); width: 100%;">
              <div class="user-avatar-container" style="position: relative; width: 48px; height: 48px; cursor: pointer; flex-shrink: 0;" id="btn-change-avatar" title="Cambiar Foto de Perfil">
                <img id="menu-user-avatar" src="Assets/Icons/pikachu-.webp" alt="Avatar" style="width: 48px; height: 48px; border-radius: 50%; object-fit: contain; border: 2px solid var(--color-primary); background: rgba(0,0,0,0.2);">
                <div class="avatar-edit-overlay" style="position: absolute; bottom: 0; right: 0; background: var(--color-primary); border-radius: 50%; width: 16px; height: 16px; display: flex; align-items: center; justify-content: center; font-size: 0.6rem; color: #fff;">✏️</div>
              </div>
              <div style="text-align: left; flex: 1; min-width: 0;">
                <h3 style="font-family: var(--font-display); font-size: 1.05rem; margin: 0; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 6px;">
                  <span id="menu-username" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px;">Entrenador</span>
                  <span id="menu-user-rank-icon" style="font-size: 1.2rem; cursor: default; flex-shrink: 0;" title="Rango de Victorias">⭐</span>
                </h3>
                <div style="display: flex; align-items: center; gap: 8px; margin-top: 3px; flex-wrap: wrap;">
                  <p style="margin: 0; font-size: 0.8rem; color: var(--color-text-muted);"><span id="menu-user-victories">0</span> victorias</p>
                  <span class="user-coins-badge" id="menu-user-coins-badge" style="background: rgba(255, 203, 5, 0.15); border: 1px solid rgba(255, 203, 5, 0.4); color: #ffd700; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: bold; display: inline-flex; align-items: center; gap: 4px;">
                    🪙 <span id="menu-user-coins">500</span>
                  </span>
                  <span class="user-tickets-badge" id="menu-user-tickets-badge" style="background: rgba(255, 45, 85, 0.15); border: 1px solid rgba(255, 45, 85, 0.4); color: #ff375f; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: bold; display: none; align-items: center; gap: 4px;" title="Tickets de Sobre Gratis para canjear en la Tienda">
                    🎟️ <span id="menu-user-tickets">0</span> Gratis
                  </span>
                </div>
              </div>
            </div>
            
            <!-- Ranked Profile KPI Widget -->
            <div id="menu-ranked-kpi" class="ranked-kpi-widget" 
              style="display: flex; align-items: center; gap: 12px; background: linear-gradient(135deg, rgba(59, 76, 202, 0.12) 0%, rgba(20, 22, 35, 0.7) 100%); padding: 12px; border-radius: 12px; border: 1px solid rgba(59, 76, 202, 0.25); width: 100%;">
              <img id="menu-ranked-trophy" src="Assets/Trofeos/1-Principiante-1-3.png" alt="Trofeo" style="width: 42px; height: 42px; object-fit: contain;">
              <div style="text-align: left; flex: 1;">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                  <strong id="menu-ranked-title" style="font-family: var(--font-display); font-size: 0.85rem; color: #fff;">Principiante 1</strong>
                  <span id="menu-ranked-streak" style="font-size: 0.7rem; color: var(--color-primary); font-weight: bold;">Racha: 0/3</span>
                </div>
                <div class="ranked-progress-bar-container" style="background: rgba(0, 0, 0, 0.4); height: 5px; border-radius: 3px; margin-top: 5px; overflow: hidden; position: relative;">
                  <div id="menu-ranked-progress" style="background: linear-gradient(90deg, var(--color-primary) 0%, #ffcb05 100%); width: 0%; height: 100%; border-radius: 3px; transition: width 0.3s ease;"></div>
                </div>
            </div>
          </div>
        </div>

          <div class="menu-section-title">Estadísticas de la Arena</div>
          <div class="news-stats-row">
            <div class="stat-box">
              <span class="stat-num" id="news-stat-players">0</span>
              <span class="stat-label">Online</span>
            </div>
            <div class="stat-box">
              <span class="stat-num" id="news-stat-queue-normal">0</span>
              <span class="stat-label">Buscando Normal</span>
            </div>
            <div class="stat-box">
              <span class="stat-num" id="news-stat-queue-ranked">0</span>
              <span class="stat-label">Buscando Ranked</span>
            </div>
          </div>

          <div class="news-section" style="margin-top: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
              <h3 style="margin: 0;">Top 3 Entrenadores</h3>
              <div class="mini-tabs" id="top3-tabs">
                <button class="mini-tab active" data-tab="normal">Normal</button>
                <button class="mini-tab" data-tab="ranked">Ranked</button>
              </div>
            </div>
            <div id="news-top3-list" class="news-list">
              <div class="news-loading">Cargando...</div>
            </div>
          </div>

          <div class="news-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
              <h3 style="margin: 0;">Últimos Duelos</h3>
              <div class="mini-tabs" id="duels-tabs">
                <button class="mini-tab active" data-tab="normal">Normal</button>
                <button class="mini-tab" data-tab="ranked">Ranked</button>
              </div>
            </div>
            <div id="news-duels-list" class="news-list">
              <div class="news-loading">Cargando...</div>
            </div>
          </div>
        </div>

        <!-- Column 2: Game modes & Logo (Center Panel) -->
        <div class="menu-center-panel">
          <div class="logo-container">
            <div class="logo-glow"></div>
            <h1 class="game-title">POKÉMON</h1>
            <span class="game-subtitle">TCG DUEL ARENA</span>
          </div>

          <div class="menu-section-title" style="align-self: flex-start; width: 100%;">Combatir</div>
          <div class="menu-row-buttons" style="width: 100%; display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
            <button id="btn-play-ia" class="menu-btn primary" style="height: 60px; font-size: 0.95rem; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 0 8px;">
              <span class="btn-icon">🤖</span> Vs I.A.
            </button>
            <button id="btn-play-online" class="menu-btn primary"
              style="height: 60px; font-size: 0.95rem; display: flex; align-items: center; justify-content: center; gap: 6px; background: linear-gradient(135deg, var(--color-accent-green) 0%, #00b359 100%); border: 1px solid rgba(255, 255, 255, 0.1); box-shadow: 0 5px 15px rgba(0, 255, 135, 0.15); padding: 0 8px;">
              <span class="btn-icon">⚔️</span> Sala Online
            </button>
            <button id="btn-play-ranked" class="menu-btn primary"
              style="height: 60px; font-size: 0.95rem; display: flex; align-items: center; justify-content: center; gap: 6px; background: linear-gradient(135deg, #e0a96d 0%, #d4af37 100%); border: 1px solid rgba(255, 255, 255, 0.15); box-shadow: 0 5px 15px rgba(212, 175, 55, 0.25); padding: 0 8px;">
              <span class="btn-icon">🏆</span> Competitivo
            </button>
          </div>
          <div class="menu-row-buttons private-rooms-row" style="display: flex; gap: 15px; width: 100%;">
            <button id="btn-create-private" class="menu-btn" style="flex: 1; margin: 0; background: rgba(59, 76, 202, 0.15); border: 1px solid rgba(59, 76, 202, 0.3); color: #fff; box-shadow: 0 4px 15px rgba(59, 76, 202, 0.15); height: 50px; font-size: 0.95rem;">
              <span class="btn-icon">🏠</span> Crear Sala Privada
            </button>
            <button id="btn-join-private" class="menu-btn" style="flex: 1; margin: 0; background: rgba(59, 76, 202, 0.15); border: 1px solid rgba(59, 76, 202, 0.3); color: #fff; box-shadow: 0 4px 15px rgba(59, 76, 202, 0.15); height: 50px; font-size: 0.95rem;">
              <span class="btn-icon">🔑</span> Unirse a Sala Privada
            </button>
          </div>
        </div>

        <!-- Column 3: Utilities & Options (Right Panel) -->
        <div class="menu-right-panel">
          <div class="menu-section-title" style="margin-top: 0;">Tienda y Colección</div>
          <div class="menu-grid-buttons" style="display: flex; flex-direction: column; gap: 8px;">
            <button id="btn-goto-shop" class="menu-btn primary menu-btn-full-width" style="height: 52px; font-size: 0.95rem; background: linear-gradient(135deg, #ff9500 0%, #ff5e3a 100%); border: 1px solid rgba(255, 255, 255, 0.25); box-shadow: 0 4px 15px rgba(255, 149, 0, 0.3); margin: 0; width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; font-weight: bold;">
              <span class="btn-icon" style="font-size: 1.2rem;">🛒</span> Tienda Pokémon & Sobres
            </button>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; width: 100%;">
              <button id="btn-goto-deckbuilder" class="menu-btn" style="height: 46px; font-size: 0.85rem; margin: 0;">
                <span class="btn-icon">🎴</span> Mazos
              </button>
              <button id="btn-goto-encyclopedia" class="menu-btn" style="height: 46px; font-size: 0.85rem; margin: 0;">
                <span class="btn-icon">📖</span> Enciclopedia
              </button>
            </div>
          </div>

          <div class="menu-section-title">Estadísticas y Personalización</div>
          <div class="menu-grid-buttons">
            <button id="btn-goto-leaderboard" class="menu-btn" style="height: 48px; font-size: 0.9rem;">
              <span class="btn-icon">🏆</span> Leaderboard
            </button>
            <button id="btn-goto-history" class="menu-btn" style="height: 48px; font-size: 0.9rem;">
              <span class="btn-icon">📜</span> Historial
            </button>
            <button id="btn-goto-battlefields" class="menu-btn menu-btn-full-width" style="height: 48px; font-size: 0.9rem;">
              <span class="btn-icon">🖼️</span> Escenarios
            </button>
          </div>

          <div class="menu-section-title">Ayuda y Reglas</div>
          <div class="menu-grid-buttons" style="display: flex; flex-direction: column; gap: 8px;">
            <a href="Reglas/cri_rulebook_latam.pdf" target="_blank" class="menu-btn menu-btn-full-width" style="text-decoration: none; height: 48px; font-size: 0.9rem; display: flex; align-items: center; justify-content: center; gap: 8px; margin: 0; width: 100%;">
              <span class="btn-icon">📕</span> Reglamento de Juego
            </a>
            <button id="btn-show-help-modal" class="menu-btn menu-btn-full-width" style="height: 48px; font-size: 0.9rem; margin: 0; width: 100%;">
              <span class="btn-icon">❓</span> Ayuda y Guía de Arena
            </button>
            <button id="btn-show-settings-modal" class="menu-btn menu-btn-full-width" style="height: 48px; font-size: 0.9rem; margin: 0; width: 100%;">
              <span class="btn-icon">⚙️</span> Configuración
            </button>
          </div>

          <!-- Admin/Mod Moderation section (hidden by default, shown via JS if admin/moderator) -->
          <div id="menu-admin-section" style="display: none; margin-top: 15px;">
            <div class="menu-section-title" style="color: #ff453a; margin-bottom: 8px;">Panel de Moderación</div>
            <div class="menu-grid-buttons">
              <button id="btn-goto-moderation" class="menu-btn menu-btn-full-width" style="height: 48px; font-size: 0.9rem; border: 1px solid rgba(255, 59, 48, 0.3); background: rgba(255, 59, 48, 0.05); color: #ff453a; margin: 0; width: 100%;">
                <span class="btn-icon">🛡️</span> Administrar Usuarios
              </button>
            </div>
          </div>

          <button id="btn-logout" class="menu-btn"
            style="background: rgba(255, 62, 62, 0.08); border-color: rgba(255, 62, 62, 0.2); color: #ff8b8b; margin-top: auto; height: 48px; font-size: 0.9rem;">
            <span class="btn-icon">🚪</span> Cerrar Sesión
          </button>
        </div>

      </div>
    </section>

    <!-- SCREEN: Pokémon Shop & Booster Packs (Tienda Pokémon) -->
    <section id="screen-shop" class="app-screen">
      <header class="screen-header shop-header">
        <div style="display: flex; gap: 12px; align-items: center;">
          <button class="back-btn btn-back-menu">◀ Menú Principal</button>
          <div class="shop-title-wrapper">
            <h2 style="margin: 0; display: flex; align-items: center; gap: 8px;">
              <span>🛒</span> Tienda Pokémon & Sobres
            </h2>
          </div>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
          <div class="shop-header-tickets-pill" id="shop-header-tickets-container" title="Tickets de Sobre Gratis ganados en Combate">
            <span style="font-size: 1.15rem;">🎟️</span>
            <span class="shop-tickets-label">Sobres Gratis:</span>
            <strong id="shop-user-tickets-val" class="shop-tickets-val">0</strong>
          </div>
          <div class="shop-header-coins-pill">
            <span style="font-size: 1.15rem;">🪙</span>
            <span class="shop-coins-label">Tus Monedas:</span>
            <strong id="shop-user-coins-val" class="shop-coins-val">500</strong>
          </div>
        </div>
      </header>

      <div class="shop-screen-container">
        <!-- Shop Navigation Tabs -->
        <div class="shop-main-tabs">
          <button id="btn-shop-tab-packs" class="shop-tab-btn active">
            <span class="tab-icon">📦</span> Sobres y Cajas (Booster Packs)
          </button>
          <button id="btn-shop-tab-singles" class="shop-tab-btn">
            <span class="tab-icon">🃏</span> Mercado de Cartas (Singles)
          </button>
        </div>

        <!-- TAB 1: Booster Packs Catalog -->
        <div id="shop-tab-content-packs" class="shop-tab-content active">
          <!-- Era Filter Bar & Search -->
          <div class="shop-packs-filter-bar">
            <div class="shop-era-pills" id="shop-era-pills">
              <button type="button" class="shop-era-pill active" data-era="all">🌟 Todas las Colecciones</button>
              <button type="button" class="shop-era-pill" data-era="me">🧬 Mega Evolución (ME)</button>
              <button type="button" class="shop-era-pill" data-era="sv">🔴 Escarlata y Púrpura (SV)</button>
              <button type="button" class="shop-era-pill" data-era="swsh">⚔️ Espada y Escudo (SwSh)</button>
              <button type="button" class="shop-era-pill" data-era="sm">☀️ Sol y Luna (SM)</button>
              <button type="button" class="shop-era-pill" data-era="xy">💠 XY & B/W</button>
              <button type="button" class="shop-era-pill" data-era="dp">💎 Diamond & Pearl / Platinum</button>
              <button type="button" class="shop-era-pill" data-era="base">🌿 Era Clásica Wizards</button>
            </div>
            <div class="shop-search-wrapper">
              <input type="text" id="search-shop-sets" placeholder="🔍 Buscar expansión (ej: 151, Paldea, Base Set, Obsidian, Silver Tempest...)">
            </div>
          </div>

          <!-- Packs Grid -->
          <div class="shop-packs-grid" id="shop-packs-grid">
            <!-- Dynamically populated booster pack cards -->
          </div>
        </div>

        <!-- TAB 2: Singles Market -->
        <div id="shop-tab-content-singles" class="shop-tab-content" style="display: none;">
          <!-- Singles Filter Bar -->
          <div class="shop-singles-filter-bar">
            <div class="shop-singles-inputs-row">
              <div class="shop-filter-col" style="flex: 2; min-width: 220px;">
                <label>Buscar Carta:</label>
                <input type="text" id="shop-singles-search" placeholder="Nombre de Pokémon, Entrenador o Energía...">
              </div>
              <div class="shop-filter-col" style="flex: 1.5; min-width: 180px;">
                <label>Colección / Set:</label>
                <select id="shop-singles-set-select">
                  <option value="all">Todas las Colecciones</option>
                  <!-- Populated dynamically -->
                </select>
              </div>
              <div class="shop-filter-col" style="flex: 1.2; min-width: 150px;">
                <label>Rareza:</label>
                <select id="shop-singles-rarity-select">
                  <option value="all">Todas las Rarezas</option>
                  <option value="common">Comunes (25 🪙)</option>
                  <option value="uncommon">Poco Comunes (75 🪙)</option>
                  <option value="rare">Raras Regulares (200 🪙)</option>
                  <option value="holo">Raras Holo (450 🪙)</option>
                  <option value="ultra">Ultra Raras / EX (900 🪙)</option>
                  <option value="secret">Secretas / Especiales (1800 🪙)</option>
                </select>
              </div>
              <div class="shop-filter-col" style="flex: 1.2; min-width: 150px;">
                <label>Filtro de Estado:</label>
                <select id="shop-singles-owned-select">
                  <option value="unowned">🔒 Solo No Adquiridas</option>
                  <option value="owned">✓ Solo Desbloqueadas</option>
                  <option value="all">Todas las Cartas</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Singles Cards Grid -->
          <div class="shop-singles-grid" id="shop-singles-grid">
            <!-- Dynamically populated single card buy tiles -->
          </div>
          <div class="shop-singles-pagination" id="shop-singles-pagination"></div>
        </div>
      </div>
    </section>

    <!-- SCREEN 2: Encyclopedia -->
    <section id="screen-encyclopedia" class="app-screen">
      <header class="screen-header">
        <button class="back-btn btn-back-menu">◀ Volver</button>
        <h2>Enciclopedia Pokémon TCG</h2>
      </header>

      <div class="screen-layout">
        <!-- Sidebar Sets -->
        <aside class="sidebar-sets">
          <h3>Colecciones</h3>
          <div class="sets-control-panel"
            style="padding: 0 15px 10px; display: flex; flex-direction: column; gap: 8px;">
            <input type="text" id="search-sets" placeholder="Buscar colección..."
              style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(0,0,0,0.2); font-size: 0.85rem; outline: none;">
            <select id="sort-sets"
              style="width: 100%; padding: 6px 10px; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(0,0,0,0.2); font-size: 0.8rem; outline: none; cursor: pointer;">
              <option value="release-desc">Lanzamiento (Recientes primero)</option>
              <option value="release-asc">Lanzamiento (Antiguos primero)</option>
              <option value="name-asc">Nombre (A-Z)</option>
              <option value="name-desc">Nombre (Z-A)</option>
            </select>
          </div>
          <div id="sets-list-container" class="scrollable-list">
            <!-- Dynamically populated sets list -->
          </div>
        </aside>

        <!-- Main Cards Grid -->
        <div class="main-content-cards">
          <!-- Set Banner Container -->
          <div id="selected-set-banner" class="set-banner-container"
            style="display: none; align-items: center; gap: 20px; margin-bottom: 20px; padding: 15px; background: rgba(15, 17, 26, 0.4); border: 1px solid var(--color-border); border-radius: 12px; backdrop-filter: blur(10px);">
            <img id="selected-set-logo" src="" alt="Set Logo"
              style="max-height: 70px; max-width: 200px; object-fit: contain;">
            <div class="set-banner-info">
              <h3 id="selected-set-name-title"
                style="margin: 0; font-family: var(--font-display); font-size: 1.5rem; color: var(--color-primary);">
                Nombre del Set</h3>
              <p id="selected-set-meta-desc"
                style="margin: 5px 0 0; font-size: 0.9rem; color: var(--color-text-muted);">Serie • Total Cartas • Año
              </p>
            </div>
          </div>

          <!-- Filter and Search Bar -->
          <div class="filter-bar">
            <!-- Basic Filters Panel -->
            <div class="filters-basic-row" style="display: flex; flex-wrap: wrap; gap: 15px; width: 100%;">
              <div class="filter-item text-filter"
                style="flex: 1; min-width: 200px; display: flex; flex-direction: column; gap: 6px;">
                <label for="search-card"
                  style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Nombre
                  de la carta</label>
                <input type="text" id="search-card" placeholder="Ej. Pikachu, Charizard..."
                  style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 16px; font-size: 0.95rem; outline: none; transition: border-color 0.2s;">
              </div>
              <div class="filter-item text-filter"
                style="flex: 1; min-width: 200px; display: flex; flex-direction: column; gap: 6px;">
                <label for="search-card-text"
                  style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Texto
                  de la carta</label>
                <input type="text" id="search-card-text" placeholder="Ej. Robar, Daño, Moneda..."
                  style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 16px; font-size: 0.95rem; outline: none; transition: border-color 0.2s;">
              </div>
              <div class="filter-item text-filter"
                style="flex: 1; min-width: 200px; display: flex; flex-direction: column; gap: 6px;">
                <label for="search-card-evolves"
                  style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Evoluciona
                  de</label>
                <input type="text" id="search-card-evolves" placeholder="Ej. Pichu, Charmander..."
                  style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 16px; font-size: 0.95rem; outline: none; transition: border-color 0.2s;">
              </div>

              <!-- Global Search Switcher -->
              <div class="filter-item global-search-toggle"
                style="display: flex; align-items: flex-end; padding-bottom: 8px;">
                <label class="checkbox-label"
                  style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer; user-select: none; white-space: nowrap;">
                  <input type="checkbox" id="chk-global-search">
                  Buscar en todos los sets
                </label>
              </div>
            </div>

            <div class="filters-basic-row"
              style="margin-top: 15px; display: flex; align-items: center; justify-content: space-between; width: 100%; flex-wrap: wrap; gap: 15px;">
              <!-- Energy Type Grid selector (Basic Filter: Tipo de Energía) -->
              <div class="filter-item flex-grow" style="flex: 1; min-width: 280px;">
                <label
                  style="display: block; font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); margin-bottom: 6px; font-weight: 600; letter-spacing: 0.5px;">Tipo
                  de Energía</label>
                <div class="energy-selector-grid" id="filter-energy-types"
                  style="display: flex; flex-wrap: wrap; gap: 6px;">
                  <button type="button" class="energy-btn grass" data-type="Grass" title="Planta (Grass)">🌿</button>
                  <button type="button" class="energy-btn fire" data-type="Fire" title="Fuego (Fire)">🔥</button>
                  <button type="button" class="energy-btn water" data-type="Water" title="Agua (Water)">💧</button>
                  <button type="button" class="energy-btn lightning" data-type="Lightning"
                    title="Rayo (Lightning)">⚡</button>
                  <button type="button" class="energy-btn psychic" data-type="Psychic"
                    title="Psíquico (Psychic)">👁️</button>
                  <button type="button" class="energy-btn fighting" data-type="Fighting"
                    title="Lucha (Fighting)">👊</button>
                  <button type="button" class="energy-btn colorless" data-type="Colorless"
                    title="Incoloro (Colorless)">🔘</button>
                  <button type="button" class="energy-btn darkness" data-type="Darkness"
                    title="Oscuridad (Darkness)">🌙</button>
                  <button type="button" class="energy-btn metal" data-type="Metal" title="Metal (Metal)">🛡️</button>
                  <button type="button" class="energy-btn dragon" data-type="Dragon" title="Dragón (Dragon)">🐉</button>
                  <button type="button" class="energy-btn fairy" data-type="Fairy" title="Hada (Fairy)">🧚</button>
                </div>
              </div>

              <!-- Toggle Advanced Filters Button -->
              <div class="filter-item" style="display: flex; align-items: flex-end;">
                <button type="button" id="btn-toggle-advanced-filters" class="action-btn"
                  style="display: flex; align-items: center; gap: 8px;">
                  <span>Filtros Avanzados</span> <span class="arrow-indicator">▼</span>
                </button>
              </div>
            </div>

            <!-- Advanced Filters Collapsible Panel -->
            <div class="filters-advanced-panel collapsed" id="advanced-filters-panel"
              style="display: none; width: 100%; margin-top: 20px; border-top: 1px solid var(--color-border); padding-top: 20px;">
              <div class="advanced-grid"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; width: 100%;">

                <!-- Card Type (Pokemon, Entrenador/Objeto, Energia) -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Tipo
                    de Carta</label>
                  <div class="pill-selector-group" id="filter-card-supertypes"
                    style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <button type="button" class="pill-btn" data-supertype="Pokémon">Pokémon</button>
                    <button type="button" class="pill-btn" data-supertype="Trainer">Entrenador/Objeto</button>
                    <button type="button" class="pill-btn" data-supertype="Energy">Energía</button>
                  </div>
                </div>

                <!-- Subtype Selector with Search -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Subtipo
                    de Carta</label>
                  <input type="text" id="search-subtype-input" placeholder="Buscar subtipo..."
                    style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.85rem; outline: none; margin-bottom: 2px; border-color: rgba(255,255,255,0.05);">
                  <div class="custom-multiselect-container scrollable-mini" id="filter-card-subtypes"
                    style="max-height: 110px; overflow-y: auto; border: 1px solid var(--color-border); background: rgba(0,0,0,0.25); border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 6px;">
                    <!-- Subtype checkboxes populated dynamically in JS -->
                  </div>
                </div>

                <!-- Rarity Selector with Search -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Rareza</label>
                  <input type="text" id="search-rarity-input" placeholder="Buscar rareza..."
                    style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.85rem; outline: none; margin-bottom: 2px; border-color: rgba(255,255,255,0.05);">
                  <div class="custom-multiselect-container scrollable-mini" id="filter-card-rarities"
                    style="max-height: 110px; overflow-y: auto; border: 1px solid var(--color-border); background: rgba(0,0,0,0.25); border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 6px;">
                    <!-- Rarity checkboxes populated dynamically in JS -->
                  </div>
                </div>

                <!-- Expansion Selector with Search -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Expansión</label>
                  <input type="text" id="search-expansion-input" placeholder="Buscar expansión..."
                    style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.85rem; outline: none; margin-bottom: 2px; border-color: rgba(255,255,255,0.05);">
                  <div class="custom-multiselect-container scrollable-mini" id="filter-card-expansions"
                    style="max-height: 110px; overflow-y: auto; border: 1px solid var(--color-border); background: rgba(0,0,0,0.25); border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 6px;">
                    <!-- Expansions list populated dynamically in JS -->
                  </div>
                </div>

              </div>

              <div class="advanced-grid"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; width: 100%; margin-top: 20px;">
                <!-- Single Sliders for HP, Retreat Cost, Total Attack Cost -->
                <div class="advanced-col slider-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Puntos
                    de Salud (PS)</label>
                  <div class="slider-container" style="display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                      <input type="range" id="filter-ps-max" min="0" max="380" step="10" value="380"
                        style="flex: 1; accent-color: var(--color-secondary);">
                      <strong id="val-ps-max" style="font-size: 0.85rem; min-width: 90px; text-align: right;">0 a 380
                        PS</strong>
                    </div>
                  </div>
                </div>

                <div class="advanced-col slider-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Coste
                    de Retirada</label>
                  <div class="slider-container" style="display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                      <input type="range" id="filter-retreat-max" min="0" max="5" step="1" value="5"
                        style="flex: 1; accent-color: var(--color-secondary);">
                      <strong id="val-retreat-max" style="font-size: 0.85rem; min-width: 90px; text-align: right;">0 a
                        5</strong>
                    </div>
                  </div>
                </div>

                <div class="advanced-col slider-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Coste
                    Total de Ataque</label>
                  <div class="slider-container" style="display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                      <input type="range" id="filter-attack-max" min="0" max="5" step="1" value="5"
                        style="flex: 1; accent-color: var(--color-secondary);">
                      <strong id="val-attack-max" style="font-size: 0.85rem; min-width: 90px; text-align: right;">0 a
                        5</strong>
                    </div>
                  </div>
                </div>
              </div>

              <div class="advanced-grid"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; width: 100%; margin-top: 20px;">
                <!-- Weakness & Resistance Selection -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Debilidad</label>
                  <div class="energy-selector-grid" id="filter-weakness-types"
                    style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <button type="button" class="energy-btn grass" data-type="Grass" title="Planta (Grass)">🌿</button>
                    <button type="button" class="energy-btn fire" data-type="Fire" title="Fuego (Fire)">🔥</button>
                    <button type="button" class="energy-btn water" data-type="Water" title="Agua (Water)">💧</button>
                    <button type="button" class="energy-btn lightning" data-type="Lightning"
                      title="Rayo (Lightning)">⚡</button>
                    <button type="button" class="energy-btn psychic" data-type="Psychic"
                      title="Psíquico (Psychic)">👁️</button>
                    <button type="button" class="energy-btn fighting" data-type="Fighting"
                      title="Lucha (Fighting)">👊</button>
                    <button type="button" class="energy-btn colorless" data-type="Colorless"
                      title="Incoloro (Colorless)">🔘</button>
                    <button type="button" class="energy-btn darkness" data-type="Darkness"
                      title="Oscuridad (Darkness)">🌙</button>
                    <button type="button" class="energy-btn metal" data-type="Metal" title="Metal (Metal)">🛡️</button>
                    <button type="button" class="energy-btn dragon" data-type="Dragon"
                      title="Dragón (Dragon)">🐉</button>
                    <button type="button" class="energy-btn fairy" data-type="Fairy" title="Hada (Fairy)">🧚</button>
                  </div>
                </div>

                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Resistencia</label>
                  <div class="energy-selector-grid" id="filter-resistance-types"
                    style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <button type="button" class="energy-btn grass" data-type="Grass" title="Planta (Grass)">🌿</button>
                    <button type="button" class="energy-btn fire" data-type="Fire" title="Fuego (Fire)">🔥</button>
                    <button type="button" class="energy-btn water" data-type="Water" title="Agua (Water)">💧</button>
                    <button type="button" class="energy-btn lightning" data-type="Lightning"
                      title="Rayo (Lightning)">⚡</button>
                    <button type="button" class="energy-btn psychic" data-type="Psychic"
                      title="Psíquico (Psychic)">👁️</button>
                    <button type="button" class="energy-btn fighting" data-type="Fighting"
                      title="Lucha (Fighting)">👊</button>
                    <button type="button" class="energy-btn colorless" data-type="Colorless"
                      title="Incoloro (Colorless)">🔘</button>
                    <button type="button" class="energy-btn darkness" data-type="Darkness"
                      title="Oscuridad (Darkness)">🌙</button>
                    <button type="button" class="energy-btn metal" data-type="Metal" title="Metal (Metal)">🛡️</button>
                    <button type="button" class="energy-btn dragon" data-type="Dragon"
                      title="Dragón (Dragon)">🐉</button>
                    <button type="button" class="energy-btn fairy" data-type="Fairy" title="Hada (Fairy)">🧚</button>
                  </div>
                </div>

                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 8px;">
                  <label
                    style="font-size: 0.8rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Coste
                    de Energía del Ataque</label>
                  <div class="energy-selector-grid" id="filter-attack-energy-types"
                    style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <button type="button" class="energy-btn grass" data-type="Grass" title="Planta (Grass)">🌿</button>
                    <button type="button" class="energy-btn fire" data-type="Fire" title="Fuego (Fire)">🔥</button>
                    <button type="button" class="energy-btn water" data-type="Water" title="Agua (Water)">💧</button>
                    <button type="button" class="energy-btn lightning" data-type="Lightning"
                      title="Rayo (Lightning)">⚡</button>
                    <button type="button" class="energy-btn psychic" data-type="Psychic"
                      title="Psíquico (Psychic)">👁️</button>
                    <button type="button" class="energy-btn fighting" data-type="Fighting"
                      title="Lucha (Fighting)">👊</button>
                    <button type="button" class="energy-btn colorless" data-type="Colorless"
                      title="Incoloro (Colorless)">🔘</button>
                    <button type="button" class="energy-btn darkness" data-type="Darkness"
                      title="Oscuridad (Darkness)">🌙</button>
                    <button type="button" class="energy-btn metal" data-type="Metal" title="Metal (Metal)">🛡️</button>
                    <button type="button" class="energy-btn dragon" data-type="Dragon"
                      title="Dragón (Dragon)">🐉</button>
                    <button type="button" class="energy-btn fairy" data-type="Fairy" title="Hada (Fairy)">🧚</button>
                  </div>
                </div>
              </div>

              <!-- Reset button for filters -->
              <div class="advanced-actions" style="margin-top: 20px; display: flex; justify-content: flex-end;">
                <button type="button" id="btn-reset-filters" class="action-btn"
                  style="background: rgba(255, 62, 62, 0.15); border-color: rgba(255, 62, 62, 0.3); color: #ff8b8b; padding: 8px 16px; font-weight: 600; border-radius: 8px; cursor: pointer; transition: all 0.2s;">
                  Limpiar Filtros
                </button>
              </div>
            </div>
          </div>

          <div id="cards-grid-container" class="cards-grid">
            <!-- Dynamically populated cards grid -->
          </div>
        </div>
      </div>
    </section>

    <!-- SCREEN 2.5: Decks List -->
    <section id="screen-decks-list" class="app-screen">
      <header class="screen-header">
        <button class="back-btn btn-back-menu" id="btn-back-decks-to-menu">◀ Volver al Menú</button>
        <h2>Mis Mazos</h2>
      </header>

      <div class="screen-layout decks-list-layout" style="padding: 20px; display: flex; flex-direction: column; gap: 20px; width: 100%; box-sizing: border-box; overflow-y: auto;">
        <div class="decks-grid" id="decks-list-grid">
          <!-- Dynamically populated deck cards and the "Create Deck" card -->
        </div>
      </div>
    </section>

    <!-- SCREEN 3: Deck Builder -->
    <section id="screen-deckbuilder" class="app-screen">
      <header class="screen-header">
        <div style="display: flex; gap: 10px;">
          <button class="back-btn" id="btn-back-decks-list">◀ Volver a la Lista</button>
          <button class="back-btn btn-back-menu">🏠 Menú Principal</button>
        </div>
        <h2>Creador de Mazos</h2>
        <div class="deck-actions">
          <button id="btn-new-deck" class="action-btn">Nuevo Mazo</button>
          <button id="btn-import-deck" class="action-btn">Importar</button>
          <button id="btn-export-deck" class="action-btn">Exportar</button>
        </div>
      </header>

      <div class="screen-layout">
        <!-- Left panel: Card database browser -->
        <div class="deckbuilder-database">
          <div class="filter-bar"
            style="padding: 15px; background: rgba(15, 17, 26, 0.5); backdrop-filter: blur(10px); display: flex; flex-direction: column; gap: 10px; border-bottom: 1px solid var(--color-border);">
            <!-- Basic Filters Panel -->
            <div class="filters-basic-row" style="display: flex; flex-wrap: wrap; gap: 10px; width: 100%;">
              <div class="filter-item text-filter"
                style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 4px;">
                <label for="db-search-card"
                  style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Nombre</label>
                <input type="text" id="db-search-card" placeholder="Ej. Pikachu..."
                  style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 8px 12px; font-size: 0.85rem; outline: none; border-color: rgba(255,255,255,0.05);">
              </div>
              <div class="filter-item text-filter"
                style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 4px;">
                <label for="db-search-card-text"
                  style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Texto</label>
                <input type="text" id="db-search-card-text" placeholder="Ej. Robar..."
                  style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 8px 12px; font-size: 0.85rem; outline: none; border-color: rgba(255,255,255,0.05);">
              </div>
              <div class="filter-item text-filter"
                style="flex: 1; min-width: 140px; display: flex; flex-direction: column; gap: 4px;">
                <label for="db-search-card-evolves"
                  style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Evoluciona
                  de</label>
                <input type="text" id="db-search-card-evolves" placeholder="Ej. Pichu..."
                  style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 8px 12px; font-size: 0.85rem; outline: none; border-color: rgba(255,255,255,0.05);">
              </div>
            </div>

            <div class="filters-basic-row"
              style="display: flex; align-items: center; justify-content: space-between; width: 100%; flex-wrap: wrap; gap: 10px;">
              <!-- Energy Type Grid selector (Basic Filter: Tipo de Energía) -->
              <div class="filter-item flex-grow" style="flex: 1; min-width: 250px;">
                <label
                  style="display: block; font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); margin-bottom: 4px; font-weight: 600; letter-spacing: 0.5px;">Tipo
                  de Energía</label>
                <div class="energy-selector-grid" id="db-filter-energy-types"
                  style="display: flex; flex-wrap: wrap; gap: 4px;">
                  <button type="button" class="energy-btn grass" data-type="Grass" title="Planta (Grass)">🌿</button>
                  <button type="button" class="energy-btn fire" data-type="Fire" title="Fuego (Fire)">🔥</button>
                  <button type="button" class="energy-btn water" data-type="Water" title="Agua (Water)">💧</button>
                  <button type="button" class="energy-btn lightning" data-type="Lightning"
                    title="Rayo (Lightning)">⚡</button>
                  <button type="button" class="energy-btn psychic" data-type="Psychic"
                    title="Psíquico (Psychic)">👁️</button>
                  <button type="button" class="energy-btn fighting" data-type="Fighting"
                    title="Lucha (Fighting)">👊</button>
                  <button type="button" class="energy-btn colorless" data-type="Colorless"
                    title="Incoloro (Colorless)">🔘</button>
                  <button type="button" class="energy-btn darkness" data-type="Darkness"
                    title="Oscuridad (Darkness)">🌙</button>
                  <button type="button" class="energy-btn metal" data-type="Metal" title="Metal (Metal)">🛡️</button>
                  <button type="button" class="energy-btn dragon" data-type="Dragon" title="Dragón (Dragon)">🐉</button>
                  <button type="button" class="energy-btn fairy" data-type="Fairy" title="Hada (Fairy)">🧚</button>
                </div>
              </div>

              <!-- Toggle Advanced Filters Button -->
              <div class="filter-item">
                <button type="button" id="db-btn-toggle-advanced-filters" class="action-btn"
                  style="display: flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 0.8rem;">
                  <span>Avanzados</span> <span class="arrow-indicator">▼</span>
                </button>
              </div>
            </div>

            <!-- Advanced Filters Collapsible Panel -->
            <div class="filters-advanced-panel collapsed" id="db-advanced-filters-panel"
              style="display: none; width: 100%; margin-top: 10px; border-top: 1px solid var(--color-border); padding-top: 10px;">
              <div class="advanced-grid"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; width: 100%;">

                <!-- Card Type (Pokemon, Entrenador/Objeto, Energia) -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Tipo
                    de Carta</label>
                  <div class="pill-selector-group" id="db-filter-card-supertypes"
                    style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <button type="button" class="pill-btn" data-supertype="Pokémon"
                      style="padding: 4px 10px; font-size: 0.8rem;">Pokémon</button>
                    <button type="button" class="pill-btn" data-supertype="Trainer"
                      style="padding: 4px 10px; font-size: 0.8rem;">Entrenador/Objeto</button>
                    <button type="button" class="pill-btn" data-supertype="Energy"
                      style="padding: 4px 10px; font-size: 0.8rem;">Energía</button>
                  </div>
                </div>

                <!-- Subtype Selector with Search -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Subtipo
                    de Carta</label>
                  <input type="text" id="db-search-subtype-input" placeholder="Buscar subtipo..."
                    style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 4px 8px; font-size: 0.8rem; outline: none; margin-bottom: 2px; border-color: rgba(255,255,255,0.05);">
                  <div class="custom-multiselect-container scrollable-mini" id="db-filter-card-subtypes"
                    style="max-height: 90px; overflow-y: auto; border: 1px solid var(--color-border); background: rgba(0,0,0,0.25); border-radius: 6px; padding: 8px; display: flex; flex-direction: column; gap: 4px;">
                    <!-- Subtype checkboxes populated dynamically in JS -->
                  </div>
                </div>

                <!-- Rarity Selector with Search -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Rareza</label>
                  <input type="text" id="db-search-rarity-input" placeholder="Buscar rareza..."
                    style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 4px 8px; font-size: 0.8rem; outline: none; margin-bottom: 2px; border-color: rgba(255,255,255,0.05);">
                  <div class="custom-multiselect-container scrollable-mini" id="db-filter-card-rarities"
                    style="max-height: 90px; overflow-y: auto; border: 1px solid var(--color-border); background: rgba(0,0,0,0.25); border-radius: 6px; padding: 8px; display: flex; flex-direction: column; gap: 4px;">
                    <!-- Rarity checkboxes populated dynamically in JS -->
                  </div>
                </div>

                <!-- Expansion Selector with Search -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Expansión</label>
                  <input type="text" id="db-search-expansion-input" placeholder="Buscar expansión..."
                    style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--color-border); border-radius: 6px; padding: 4px 8px; font-size: 0.8rem; outline: none; margin-bottom: 2px; border-color: rgba(255,255,255,0.05);">
                  <div class="custom-multiselect-container scrollable-mini" id="db-filter-card-expansions"
                    style="max-height: 90px; overflow-y: auto; border: 1px solid var(--color-border); background: rgba(0,0,0,0.25); border-radius: 6px; padding: 8px; display: flex; flex-direction: column; gap: 4px;">
                    <!-- Expansions list populated dynamically in JS -->
                  </div>
                </div>

              </div>

              <div class="advanced-grid"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; width: 100%; margin-top: 15px;">
                <!-- Single Sliders for HP, Retreat Cost, Total Attack Cost -->
                <div class="advanced-col slider-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Puntos
                    de Salud (PS)</label>
                  <div class="slider-container" style="display: flex; flex-direction: column; gap: 4px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                      <input type="range" id="db-filter-ps-max" min="0" max="380" step="10" value="380"
                        style="flex: 1; accent-color: var(--color-secondary);">
                      <strong id="db-val-ps-max" style="font-size: 0.8rem; min-width: 80px; text-align: right;">0 a 380
                        PS</strong>
                    </div>
                  </div>
                </div>

                <div class="advanced-col slider-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Coste
                    de Retirada</label>
                  <div class="slider-container" style="display: flex; flex-direction: column; gap: 4px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                      <input type="range" id="db-filter-retreat-max" min="0" max="5" step="1" value="5"
                        style="flex: 1; accent-color: var(--color-secondary);">
                      <strong id="db-val-retreat-max" style="font-size: 0.8rem; min-width: 80px; text-align: right;">0 a
                        5</strong>
                    </div>
                  </div>
                </div>

                <div class="advanced-col slider-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Coste
                    Total de Ataque</label>
                  <div class="slider-container" style="display: flex; flex-direction: column; gap: 4px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                      <input type="range" id="db-filter-attack-max" min="0" max="5" step="1" value="5"
                        style="flex: 1; accent-color: var(--color-secondary);">
                      <strong id="db-val-attack-max" style="font-size: 0.8rem; min-width: 80px; text-align: right;">0 a
                        5</strong>
                    </div>
                  </div>
                </div>
              </div>

              <div class="advanced-grid"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; width: 100%; margin-top: 15px;">
                <!-- Weakness & Resistance Selection -->
                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Debilidad</label>
                  <div class="energy-selector-grid" id="db-filter-weakness-types"
                    style="display: flex; flex-wrap: wrap; gap: 4px;">
                    <button type="button" class="energy-btn grass" data-type="Grass" title="Planta (Grass)">🌿</button>
                    <button type="button" class="energy-btn fire" data-type="Fire" title="Fuego (Fire)">🔥</button>
                    <button type="button" class="energy-btn water" data-type="Water" title="Agua (Water)">💧</button>
                    <button type="button" class="energy-btn lightning" data-type="Lightning"
                      title="Rayo (Lightning)">⚡</button>
                    <button type="button" class="energy-btn psychic" data-type="Psychic"
                      title="Psíquico (Psychic)">👁️</button>
                    <button type="button" class="energy-btn fighting" data-type="Fighting"
                      title="Lucha (Fighting)">👊</button>
                    <button type="button" class="energy-btn colorless" data-type="Colorless"
                      title="Incoloro (Colorless)">🔘</button>
                    <button type="button" class="energy-btn darkness" data-type="Darkness"
                      title="Oscuridad (Darkness)">🌙</button>
                    <button type="button" class="energy-btn metal" data-type="Metal" title="Metal (Metal)">🛡️</button>
                    <button type="button" class="energy-btn dragon" data-type="Dragon"
                      title="Dragón (Dragon)">🐉</button>
                    <button type="button" class="energy-btn fairy" data-type="Fairy" title="Hada (Fairy)">🧚</button>
                  </div>
                </div>

                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Resistencia</label>
                  <div class="energy-selector-grid" id="db-filter-resistance-types"
                    style="display: flex; flex-wrap: wrap; gap: 4px;">
                    <button type="button" class="energy-btn grass" data-type="Grass" title="Planta (Grass)">🌿</button>
                    <button type="button" class="energy-btn fire" data-type="Fire" title="Fuego (Fire)">🔥</button>
                    <button type="button" class="energy-btn water" data-type="Water" title="Agua (Water)">💧</button>
                    <button type="button" class="energy-btn lightning" data-type="Lightning"
                      title="Rayo (Lightning)">⚡</button>
                    <button type="button" class="energy-btn psychic" data-type="Psychic"
                      title="Psíquico (Psychic)">👁️</button>
                    <button type="button" class="energy-btn fighting" data-type="Fighting"
                      title="Lucha (Fighting)">👊</button>
                    <button type="button" class="energy-btn colorless" data-type="Colorless"
                      title="Incoloro (Colorless)">🔘</button>
                    <button type="button" class="energy-btn darkness" data-type="Darkness"
                      title="Oscuridad (Darkness)">🌙</button>
                    <button type="button" class="energy-btn metal" data-type="Metal" title="Metal (Metal)">🛡️</button>
                    <button type="button" class="energy-btn dragon" data-type="Dragon"
                      title="Dragón (Dragon)">🐉</button>
                    <button type="button" class="energy-btn fairy" data-type="Fairy" title="Hada (Fairy)">🧚</button>
                  </div>
                </div>

                <div class="advanced-col" style="display: flex; flex-direction: column; gap: 6px;">
                  <label
                    style="font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted); font-weight: 600; letter-spacing: 0.5px;">Coste
                    de Energía del Ataque</label>
                  <div class="energy-selector-grid" id="db-filter-attack-energy-types"
                    style="display: flex; flex-wrap: wrap; gap: 4px;">
                    <button type="button" class="energy-btn grass" data-type="Grass" title="Planta (Grass)">🌿</button>
                    <button type="button" class="energy-btn fire" data-type="Fire" title="Fuego (Fire)">🔥</button>
                    <button type="button" class="energy-btn water" data-type="Water" title="Agua (Water)">💧</button>
                    <button type="button" class="energy-btn lightning" data-type="Lightning"
                      title="Rayo (Lightning)">⚡</button>
                    <button type="button" class="energy-btn psychic" data-type="Psychic"
                      title="Psíquico (Psychic)">👁️</button>
                    <button type="button" class="energy-btn fighting" data-type="Fighting"
                      title="Lucha (Fighting)">👊</button>
                    <button type="button" class="energy-btn colorless" data-type="Colorless"
                      title="Incoloro (Colorless)">🔘</button>
                    <button type="button" class="energy-btn darkness" data-type="Darkness"
                      title="Oscuridad (Darkness)">🌙</button>
                    <button type="button" class="energy-btn metal" data-type="Metal" title="Metal (Metal)">🛡️</button>
                    <button type="button" class="energy-btn dragon" data-type="Dragon"
                      title="Dragón (Dragon)">🐉</button>
                    <button type="button" class="energy-btn fairy" data-type="Fairy" title="Hada (Fairy)">🧚</button>
                  </div>
                </div>
              </div>

              <!-- Reset button for filters -->
              <div class="advanced-actions" style="margin-top: 15px; display: flex; justify-content: flex-end;">
                <button type="button" id="db-btn-reset-filters" class="action-btn"
                  style="background: rgba(255, 62, 62, 0.15); border-color: rgba(255, 62, 62, 0.3); color: #ff8b8b; padding: 6px 12px; font-weight: 600; border-radius: 6px; cursor: pointer; transition: all 0.2s; font-size: 0.8rem;">
                  Limpiar Filtros
                </button>
              </div>
            </div>
          </div>
          <div id="db-cards-grid" class="cards-grid small">
            <!-- Catalog cards for addition -->
          </div>
        </div>

        <!-- Right panel: Current deck details -->
        <aside class="deckbuilder-workspace">
          <div class="deck-meta-input">
            <input type="text" id="deck-name-input" placeholder="Nombre del Mazo" value="Nuevo Mazo">
            <button id="btn-save-deck" class="menu-btn primary compact">Guardar</button>
          </div>

          <div class="deck-stats-summary">
            <div class="stat-pill">Total: <span id="deck-count-total">0</span>/60</div>
            <div class="stat-pill">Pokémon: <span id="deck-count-pkmn">0</span></div>
            <div class="stat-pill">Trainer: <span id="deck-count-trainer">0</span></div>
            <div class="stat-pill">Energy: <span id="deck-count-energy">0</span></div>
          </div>

          <!-- Toggle Customización y Caja -->
          <div class="deckbuilder-customization-header" id="btn-toggle-customization" style="cursor: pointer; background: rgba(255,255,255,0.03); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 15px; display: flex; justify-content: space-between; align-items: center; margin-top: 15px; user-select: none; transition: all 0.2s;">
            <span style="font-family: var(--font-display); font-size: 0.8rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Personalización y Diseño</span>
            <span class="custom-arrow-indicator" style="font-size: 0.8rem; color: var(--color-text-muted); transition: transform 0.2s;">▼</span>
          </div>

          <div id="deck-customization-collapsible" style="display: none; flex-direction: column; gap: 15px; margin-top: 10px;">
            <div class="deck-box-selector-container" style="margin-top: 0;">
              <span class="selector-title">Diseño de Caja</span>
              <div class="deck-box-selector" id="deck-box-selector">
                <div class="box-option active" data-box="Decks/pokeball.png" title="Poké Ball">
                  <img src="Assets/Decks/pokeball.png" alt="Poké Ball">
                </div>
                <div class="box-option" data-box="Decks/superball.png" title="Super Ball">
                  <img src="Assets/Decks/superball.png" alt="Super Ball">
                </div>
                <div class="box-option" data-box="Decks/ultraball.png" title="Ultra Ball">
                  <img src="Assets/Decks/ultraball.png" alt="Ultra Ball">
                </div>
                <div class="box-option" data-box="Decks/masterball.png" title="Master Ball">
                  <img src="Assets/Decks/masterball.png" alt="Master Ball">
                </div>
                <div class="box-option" data-box="Decks/amorball.png" title="Amor Ball">
                  <img src="Assets/Decks/amorball.png" alt="Amor Ball">
                </div>
                <div class="box-option" data-box="Decks/parkball.png" title="Park Ball">
                  <img src="Assets/Decks/parkball.png" alt="Park Ball">
                </div>
              </div>
            </div>

            <!-- Customize Coin and Sleeve -->
            <div class="deck-customization-container" style="display: flex; flex-direction: column; gap: 15px; background: rgba(0,0,0,0.15); padding: 15px; border-radius: 10px; border: 1px solid var(--color-border); margin-top: 0;">
              <span class="selector-title" style="font-family: var(--font-display); font-size: 0.95rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px; display: block;">Personalización</span>
              
              <!-- Coin Customization -->
              <div style="display: flex; gap: 15px; align-items: center;">
                <!-- Coin Front Selector -->
                <div style="flex: 1; display: flex; flex-direction: column; gap: 6px; min-width: 0;">
                  <label style="font-size: 0.8rem; color: var(--color-text-muted); font-weight: 600;">Moneda Cara (Front)</label>
                  <div id="btn-select-coin-front" style="display: flex; align-items: center; gap: 10px; background: var(--color-bg-dark); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px 12px; cursor: pointer; transition: all 0.2s;" title="Elegir Moneda Cara">
                    <img id="deck-coin-front-img" src="Assets/Coins/show(62).png" alt="Coin Front" style="width: 32px; height: 32px; border-radius: 50%; object-fit: contain; flex-shrink: 0;">
                    <span id="deck-coin-front-name" style="font-size: 0.8rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">show(62)</span>
                  </div>
                </div>

                <!-- Coin Back Selector -->
                <div style="flex: 1; display: flex; flex-direction: column; gap: 6px; min-width: 0;">
                  <label style="font-size: 0.8rem; color: var(--color-text-muted); font-weight: 600;">Moneda Seca (Back)</label>
                  <div id="btn-select-coin-back" style="display: flex; align-items: center; gap: 10px; background: var(--color-bg-dark); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px 12px; cursor: pointer; transition: all 0.2s;" title="Elegir Moneda Seca">
                    <img id="deck-coin-back-img" src="Assets/Coins/coin-back.png" alt="Coin Back" style="width: 32px; height: 32px; border-radius: 50%; object-fit: contain; flex-shrink: 0;">
                    <span id="deck-coin-back-name" style="font-size: 0.8rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">coin-back</span>
                  </div>
                </div>
              </div>

              <!-- Card Back Sleeve Customization -->
              <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 0.8rem; color: var(--color-text-muted); font-weight: 600;">Reverso de Carta (Sleeve)</label>
                <div id="btn-select-card-back" style="display: flex; align-items: center; gap: 12px; background: var(--color-bg-dark); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 15px; cursor: pointer; transition: all 0.2s;" title="Elegir Reverso de Carta">
                  <img id="deck-card-back-img" src="Assets/pokemon_card_backside.png" alt="Sleeve" style="width: 32px; height: 44px; border-radius: 4px; object-fit: cover; flex-shrink: 0; background: #000;">
                  <div style="display: flex; flex-direction: column; text-align: left; min-width: 0;">
                    <span id="deck-card-back-name" style="font-size: 0.8rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Por Defecto</span>
                    <span style="font-size: 0.7rem; color: var(--color-text-muted);">Haz clic para cambiar</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div id="deck-validation-messages" class="validation-panel alert">
            <!-- Validation errors (e.g. no basic pokémon, >4 copies, not exactly 60 cards) -->
          </div>

          <!-- Decks list for loading existing saved decks -->
          <div class="saved-decks-selector">
            <label for="saved-decks-dropdown">Mazos Guardados:</label>
            <select id="saved-decks-dropdown">
              <!-- Load options dynamically -->
            </select>
          </div>

          <!-- Current Deck List -->
          <div class="deck-list-container scrollable-list">
            <table class="deck-list-table">
              <thead>
                <tr>
                  <th>Cant.</th>
                  <th>Nombre</th>
                  <th>Tipo</th>
                  <th>Colección</th>
                  <th>Acción</th>
                </tr>
              </thead>
              <tbody id="deck-list-tbody">
                <!-- Added cards show up here -->
              </tbody>
            </table>
          </div>
        </aside>
      </div>
    </section>

    <!-- SCREEN 4: Duel Arena -->
    <section id="screen-duel" class="app-screen">
      <header class="screen-header duel-header">
        <button class="back-btn" id="btn-forfeit-duel">◀ Retirarse</button>
        <div class="turn-indicator-bar" style="display: flex; flex-direction: column; align-items: center; gap: 2px;">
          <span id="game-phase-text" style="font-size: 0.85rem;">Fase de Preparación</span>
          <span id="turn-counter" style="font-size: 0.75rem; color: var(--color-text-muted);">Turno 1</span>
        </div>
        <div class="match-timers-bar" id="match-timers-container"
          style="display: flex; align-items: center; gap: 15px; background: rgba(0, 0, 0, 0.4); padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; border: 1px solid var(--color-border); font-family: monospace;">
          <div style="color: var(--color-text-muted);">TIEMPO: <span id="timer-elapsed"
              style="color: #fff; font-weight: 700;">00:00</span></div>
          <div style="width: 1px; height: 12px; background: var(--color-border);"></div>
          <div style="color: var(--color-text-muted);">TURNO: <span id="timer-turn"
              style="color: var(--color-primary); font-weight: 700;">02:00</span></div>
        </div>
        <div class="header-duel-controls" style="display: flex; align-items: center; gap: 15px;">
          <div class="theme-select-container" style="display: flex; align-items: center; gap: 6px;">
            <label for="select-board-theme"
              style="font-size: 0.75rem; color: var(--color-text-muted); text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">Tablero:</label>
            <select id="select-board-theme"
              style="background: rgba(20, 22, 35, 0.9); border: 1px solid var(--color-border); border-radius: 6px; padding: 4px 8px; color: #fff; font-size: 0.8rem; cursor: pointer; outline: none; border-color: rgba(255,255,255,0.15);">
              <option value="modern">Moderno (Neon)</option>
              <!-- Playmat options will be loaded dynamically -->
            </select>
          </div>
          <label class="toggle-switch"
            style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; user-select: none; color: var(--color-text-muted);">
            <input type="checkbox" id="chk-battle-animations" checked
              style="accent-color: var(--color-secondary); cursor: pointer;">
            <span id="label-battle-animations">Animaciones: ON</span>
          </label>
        </div>
        <div class="opponent-badge" style="display: flex; align-items: center; gap: 8px; padding: 4px 10px;">
          <span>Oponente:</span> <strong id="opponent-name">Gary (AI)</strong>
          <a href="Reglas/cri_rulebook_latam.pdf" target="_blank" class="action-btn" id="btn-rules-duel" style="text-decoration: none; padding: 3px 8px; font-size: 0.75rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; line-height: 1;">
            📖 Reglas
          </a>
        </div>
      </header>

      <!-- Ranked Opponent Info Banner -->
      <div id="ranked-match-banner" class="ranked-match-banner" style="display: none;">
        <div class="ranked-banner-content">
          <span class="ranked-banner-badge">🏆 Clasificatoria</span>
          <span id="ranked-banner-text">Vinculado con Rival: Gary, Categoría: Principiante, Nivel: 1, Racha: 0 ganadas</span>
        </div>
      </div>

      <!-- Interactive Instructions Banner -->
      <div id="duel-instructions-banner" class="instructions-banner">
        Fase de Preparación: Selecciona un Pokémon Básico de tu mano y haz clic en "Coloca Pokémon Activo" en el centro
        para iniciar.
      </div>

      <div class="duel-stadium-layout">

        <!-- COLUMNA 1: Lateral Izquierdo (Chat y Registro) -->
        <div class="duel-left-hud">
          <!-- Chat Panel (Online Sandbox Only) -->
          <div class="hud-panel chat-panel" id="online-chat-panel"
            style="display: none; flex-direction: column; flex: 1; min-height: 50%;">
            <h3>Chat con Rival</h3>
            <div id="duel-chat-messages" class="scrollable-log" style="flex: 1; min-height: 120px;">
              <!-- Chat logs will be rendered here -->
            </div>
            <div id="online-chat-input-container"
              style="display: flex; margin-top: 10px; gap: 8px; align-items: center;">
              <input type="text" id="chat-msg-input" placeholder="Mensaje para el rival..."
                style="flex: 1; background: rgba(0, 0, 0, 0.4); border: 1px solid var(--color-border); border-radius: 6px; padding: 8px 12px; color: #fff; font-size: 0.85rem; outline: none;">
              <button id="btn-send-chat" class="menu-btn primary compact"
                style="padding: 8px 16px; font-weight: 600; margin: 0; min-width: auto; height: 36px; display: flex; align-items: center; justify-content: center;">Enviar</button>
            </div>
          </div>

          <!-- Log Panel -->
          <div class="hud-panel log-panel" style="display: flex; flex-direction: column; flex: 1;">
            <h3>Registro de Combate</h3>
            <div id="duel-log" class="scrollable-log" style="flex: 1; min-height: 180px;">
              <!-- Game events show up here -->
            </div>
          </div>
        </div>

        <!-- COLUMNA 2: Centro (Tablero y Mano) -->
        <div class="duel-center-column"
          style="display: flex; flex-direction: column; flex: 1; overflow: hidden; position: relative;">

          <!-- BOARD GAME AREA -->
          <div class="duel-board" style="flex: 1;">

            <!-- OPPONENT'S ZONE (Top side) -->
            <div class="board-side opponent-side">
              <!-- Opponent Bench (5 Slots) -->
              <div class="bench-row" id="opponent-bench">
                <div class="bench-slot empty" data-index="0"></div>
                <div class="bench-slot empty" data-index="1"></div>
                <div class="bench-slot empty" data-index="2"></div>
                <div class="bench-slot empty" data-index="3"></div>
                <div class="bench-slot empty" data-index="4"></div>
              </div>

              <!-- Opponent Core Fields -->
              <div class="core-fields-row">
                <!-- Opponent Prizes (6 Cards) -->
                <div class="prize-zone" id="opponent-prizes">
                  <div class="prize-slot empty" data-index="0"></div>
                  <div class="prize-slot empty" data-index="1"></div>
                  <div class="prize-slot empty" data-index="2"></div>
                  <div class="prize-slot empty" data-index="3"></div>
                  <div class="prize-slot empty" data-index="4"></div>
                  <div class="prize-slot empty" data-index="5"></div>
                </div>

                <!-- Opponent Active Pokémon Slot -->
                <div class="active-zone" style="display: flex; align-items: center; justify-content: center; gap: 15px; position: relative;">
                  <div id="opponent-coin" class="board-coin-token" title="Lanzar Moneda Oponente">
                    <div class="board-coin-inner tails" id="opponent-coin-inner">
                      <div class="board-coin-face heads">CARA</div>
                      <div class="board-coin-face tails">CRUZ</div>
                    </div>
                  </div>
                  <div class="active-slot empty" id="opponent-active">
                    <div class="placeholder-label">Activo Oponente</div>
                  </div>
                </div>

                <!-- Opponent Deck and Discard -->
                <div class="deck-discard-zone">
                  <div class="deck-pile card-back" id="opponent-deck-pile">
                    <span class="pile-count" id="opponent-deck-count">0</span>
                  </div>
                  <div class="discard-pile empty" id="opponent-discard-pile">
                    <span class="pile-count">0</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- DIVIDER / BATTLEFIELD GRID -->
            <div class="board-divider"
              style="display: flex; align-items: center; justify-content: center; position: relative;">
              <div style="width: 100%; height: 2px; background: rgba(255, 255, 255, 0.15); box-shadow: 0 0 10px rgba(255, 255, 255, 0.05);"></div>
            </div>

            <!-- PLAYER'S ZONE (Bottom side) -->
            <div class="board-side player-side">
              <!-- Player Core Fields -->
              <div class="core-fields-row">
                <!-- Player Deck and Discard -->
                <div class="deck-discard-zone">
                  <div class="discard-pile empty" id="player-discard-pile">
                    <span class="pile-count">0</span>
                  </div>
                  <div class="deck-pile card-back" id="player-deck-pile">
                    <span class="pile-count" id="player-deck-count">0</span>
                  </div>
                </div>

                <!-- Player Active Pokémon Slot -->
                <div class="active-zone" style="display: flex; align-items: center; justify-content: center; gap: 15px; position: relative;">
                  <div id="player-coin" class="board-coin-token" title="Lanzar Moneda Jugador">
                    <div class="board-coin-inner heads" id="player-coin-inner">
                      <div class="board-coin-face heads">CARA</div>
                      <div class="board-coin-face tails">CRUZ</div>
                    </div>
                  </div>
                  <div class="active-slot empty" id="player-active">
                    <div class="placeholder-label">Coloca Pokémon Activo</div>
                  </div>
                </div>

                <!-- Player Prizes (6 Cards) -->
                <div class="prize-zone" id="player-prizes">
                  <div class="prize-slot empty" data-index="0"></div>
                  <div class="prize-slot empty" data-index="1"></div>
                  <div class="prize-slot empty" data-index="2"></div>
                  <div class="prize-slot empty" data-index="3"></div>
                  <div class="prize-slot empty" data-index="4"></div>
                  <div class="prize-slot empty" data-index="5"></div>
                </div>
              </div>

              <!-- Player Bench (5 Slots) -->
              <div class="bench-row" id="player-bench">
                <div class="bench-slot empty" data-index="0"></div>
                <div class="bench-slot empty" data-index="1"></div>
                <div class="bench-slot empty" data-index="2"></div>
                <div class="bench-slot empty" data-index="3"></div>
                <div class="bench-slot empty" data-index="4"></div>
              </div>
            </div>

            <!-- Stadium & Trainer Slots (Dynamically positioned on Playmats) -->
            <div class="stadium-slot empty" id="board-stadium-slot">
              <div class="placeholder-label">Estadio</div>
            </div>
            <div class="trainer-slot empty" id="opponent-trainer-slot">
              <div class="placeholder-label">Trainer Oponente</div>
            </div>
            <div class="trainer-slot empty" id="player-trainer-slot">
              <div class="placeholder-label">Trainer Jugador</div>
            </div>

          </div>

          <!-- PLAYER'S HAND -->
          <footer class="player-hand-container">
            <div class="hand-main-row">
              <h3>Tu Mano</h3>
              <div id="player-hand" class="hand-row">
                <!-- Interactive cards in player's hand -->
              </div>
            </div>
            <div id="duel-alert-banner" class="duel-alert-banner" style="display: none;"></div>
          </footer>

        </div>

        <!-- COLUMNA 3: Lateral Derecho (Acciones de Combate) -->
        <div class="duel-hud" style="display: flex; flex-direction: column;">
          <!-- Active Battle Info & Card interaction Panel -->
          <div class="hud-panel card-actions-panel"
            style="flex: 1; display: flex; flex-direction: column; overflow: hidden;">
            <h3>Acciones de Combate</h3>
            <div id="active-pkmn-details">
              <p class="placeholder-text">Selecciona una carta en juego para ver sus acciones disponibles.</p>
            </div>
            <div class="combat-buttons" id="combat-actions-container"
              style="flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; margin-top: 10px;">
              <!-- Dynamic buttons for attacks, abilities, retreat, play trainer, etc. -->
            </div>
          </div>

          <!-- Action buttons for pass turn -->
          <div class="hud-panel global-turn-actions" style="display: flex; gap: 10px;">
            <button id="btn-pass-turn" class="menu-btn primary" disabled style="flex: 1; margin: 0;">Finalizar
              Turno</button>
          </div>
        </div>

      </div>
    </section>

    <!-- SCREEN 5: Campos de Batalla (Playmat Editor) -->
    <section id="screen-battlefields" class="app-screen">
      <header class="screen-header">
        <button class="back-btn btn-back-menu">◀ Volver</button>
        <h2>Editor de Campos de Batalla</h2>
      </header>

      <div class="screen-layout battlefield-editor-layout">
        <!-- Sidebar: Playmats List -->
        <aside class="sidebar-battlefields">
          <h3>Seleccionar Campo</h3>
          <div id="battlefields-list-container" class="scrollable-list">
            <!-- Dynamically populated playmats list with thumbnails -->
          </div>
        </aside>

        <!-- Center Workspace: Interactive Editor Board -->
        <div class="editor-workspace-container">
          <div class="editor-board-wrapper">
            <div id="editor-board" class="editor-board">
              <!-- Overlay slots will be generated dynamically here -->
            </div>
          </div>
        </div>

        <!-- Right Control Panel: Slot settings -->
        <aside class="editor-control-panel">
          <h3>Ajustes de Zona</h3>

          <div class="control-group">
            <label for="editor-select-slot">Zona Seleccionada:</label>
            <select id="editor-select-slot">
              <option value="">-- Ninguna --</option>
              <optgroup label="Jugador Activo">
                <option value="player-active">Pokémon Activo</option>
                <option value="player-trainer">Entrenador en Juego</option>
              </optgroup>
              <optgroup label="Jugador Banca">
                <option value="player-bench-0">Banca Slot 1</option>
                <option value="player-bench-1">Banca Slot 2</option>
                <option value="player-bench-2">Banca Slot 3</option>
                <option value="player-bench-3">Banca Slot 4</option>
                <option value="player-bench-4">Banca Slot 5</option>
              </optgroup>
              <optgroup label="Jugador Premios">
                <option value="player-prize-0">Premio Slot 1</option>
                <option value="player-prize-1">Premio Slot 2</option>
                <option value="player-prize-2">Premio Slot 3</option>
                <option value="player-prize-3">Premio Slot 4</option>
                <option value="player-prize-4">Premio Slot 5</option>
                <option value="player-prize-5">Premio Slot 6</option>
              </optgroup>
              <optgroup label="Jugador Mazo y Descarte">
                <option value="player-deck">Mazo</option>
                <option value="player-discard">Pila de Descarte</option>
              </optgroup>
              <optgroup label="Oponente Activo">
                <option value="opponent-active">Oponente Activo</option>
                <option value="opponent-trainer">Oponente Entrenador</option>
              </optgroup>
              <optgroup label="Oponente Banca">
                <option value="opponent-bench-0">Oponente Banca 1</option>
                <option value="opponent-bench-1">Oponente Banca 2</option>
                <option value="opponent-bench-2">Oponente Banca 3</option>
                <option value="opponent-bench-3">Oponente Banca 4</option>
                <option value="opponent-bench-4">Oponente Banca 5</option>
              </optgroup>
              <optgroup label="Oponente Premios">
                <option value="opponent-prize-0">Oponente Premio 1</option>
                <option value="opponent-prize-1">Oponente Premio 2</option>
                <option value="opponent-prize-2">Oponente Premio 3</option>
                <option value="opponent-prize-3">Oponente Premio 4</option>
                <option value="opponent-prize-4">Oponente Premio 5</option>
                <option value="opponent-prize-5">Oponente Premio 6</option>
              </optgroup>
              <optgroup label="Oponente Mazo y Descarte">
                <option value="opponent-deck">Oponente Mazo</option>
                <option value="opponent-discard">Oponente Descarte</option>
              </optgroup>
              <optgroup label="Común / Estadio">
                <option value="stadium">Estadio</option>
              </optgroup>
            </select>
          </div>

          <div class="sliders-section disabled" id="editor-sliders-container">
            <div class="slider-group">
              <label>Posición X (Izquierda): <span id="val-slider-x">0%</span></label>
              <input type="range" id="slider-x" min="0" max="100" step="0.5" value="0">
            </div>
            <div class="slider-group">
              <label>Posición Y (Superior): <span id="val-slider-y">0%</span></label>
              <input type="range" id="slider-y" min="0" max="100" step="0.5" value="0">
            </div>
            <div class="slider-group">
              <label>Ancho (Width): <span id="val-slider-w">2</span></label>
              <input type="range" id="slider-w" min="2" max="30" step="0.5" value="0">
            </div>
            <div class="slider-group">
              <label>Alto (Height): <span id="val-slider-h">2</span></label>
              <input type="range" id="slider-h" min="2" max="30" step="0.5" value="0">
            </div>
          </div>

          <div class="editor-actions">
            <button id="btn-save-battlefield" class="menu-btn primary">Guardar Coordenadas</button>
            <button id="btn-reset-battlefield" class="menu-btn">Restablecer plantilla</button>
          </div>
        </aside>
      </div>
    </section>

    <!-- SCREEN 6: Matchmaking Queue -->
    <section id="screen-queue" class="app-screen">
      <div class="menu-background">
        <div class="bg-gradient-circle"></div>
      </div>
      <div class="menu-content matchmaking-container"
        style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; gap: 30px;">
        <div class="pokeball-search-container">
          <div class="pokeball-searching-spinner"></div>
        </div>
        <h2
          style="font-family: var(--font-display); font-size: 2.2rem; font-weight: 700; color: #fff; margin: 0; text-shadow: 0 0 15px rgba(255, 255, 255, 0.2);">
          Buscando Oponente...</h2>
        <p
          style="color: var(--color-text-muted); font-size: 1.05rem; margin: 0; text-align: center; max-width: 450px; line-height: 1.5;">
          Esperando a otros entrenadores en la cola de emparejamiento. Si no hay otros jugadores buscando partida,
          quedarás en espera hasta que otro se conecte.
        </p>
        <div class="queue-status-box"
          style="background: rgba(255, 255, 255, 0.03); border: 1px solid var(--color-border); padding: 15px 30px; border-radius: 12px; text-align: center; min-width: 280px; backdrop-filter: blur(10px);">
          <span
            style="font-size: 0.85rem; color: var(--color-text-muted); display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">Buscando
            partida actualmente:</span>
          <strong id="queue-online-count"
            style="font-size: 2rem; color: var(--color-primary); font-family: var(--font-display);">1</strong>
        </div>
        <button id="btn-cancel-queue" class="menu-btn"
          style="width: 220px; background: rgba(255,255,255,0.05);">Cancelar Búsqueda</button>
      </div>
    </section>

    <!-- SCREEN 6B: Matchmaking Queue Ranked -->
    <section id="screen-queue-ranked" class="app-screen">
      <div class="menu-background">
        <div class="bg-gradient-circle"></div>
      </div>
      <div class="menu-content matchmaking-container"
        style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; gap: 30px;">
        <div class="pokeball-search-container ranked">
          <div class="pokeball-searching-spinner ranked"></div>
        </div>
        <h2
          style="font-family: var(--font-display); font-size: 2.2rem; font-weight: 700; color: #ffcb05; margin: 0; text-shadow: 0 0 15px rgba(255, 203, 5, 0.3);">
          Buscando Duelo Clasificatorio...</h2>
        <p
          style="color: var(--color-text-muted); font-size: 1.05rem; margin: 0; text-align: center; max-width: 450px; line-height: 1.5;">
          El sistema te emparejará con un oponente de tu misma categoría competitiva. 
          Categoría: <strong id="queue-ranked-category" style="color: #fff;">Principiante</strong>.
        </p>
        <div class="queue-status-box"
          style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 203, 5, 0.25); padding: 15px 30px; border-radius: 12px; text-align: center; min-width: 280px; backdrop-filter: blur(10px);">
          <span
            style="font-size: 0.85rem; color: var(--color-text-muted); display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">Buscando en tu categoría actualmente:</span>
          <strong id="queue-ranked-online-count"
            style="font-size: 2rem; color: #ffcb05; font-family: var(--font-display);">1</strong>
        </div>
        <button id="btn-cancel-queue-ranked" class="menu-btn"
          style="width: 220px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,203,5,0.3);">Cancelar Búsqueda</button>
      </div>
    </section>

    <!-- SCREEN 9: Private Room Waiting -->
    <section id="screen-private-waiting" class="app-screen">
      <div class="menu-background">
        <div class="bg-gradient-circle"></div>
      </div>
      <div class="menu-content matchmaking-container"
        style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; gap: 30px;">
        <div class="pokeball-search-container">
          <div class="pokeball-searching-spinner"></div>
        </div>
        <h2
          style="font-family: var(--font-display); font-size: 2.2rem; font-weight: 700; color: #fff; margin: 0; text-shadow: 0 0 15px rgba(255, 255, 255, 0.2);">
          Sala Privada Creada</h2>
        <p
          style="color: var(--color-text-muted); font-size: 1.05rem; margin: 0; text-align: center; max-width: 450px; line-height: 1.5;">
          Comparte el ID y contraseña con tu rival para que pueda unirse a la batalla.
        </p>
        
        <div style="display: flex; gap: 20px; flex-wrap: wrap; justify-content: center;">
          <div class="queue-status-box"
            style="background: rgba(255, 255, 255, 0.03); border: 1px solid var(--color-border); padding: 15px 30px; border-radius: 12px; text-align: center; min-width: 180px; backdrop-filter: blur(10px);">
            <span
              style="font-size: 0.85rem; color: var(--color-text-muted); display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">ID de la Sala:</span>
            <strong id="private-waiting-room-id"
              style="font-size: 2rem; color: var(--color-primary); font-family: var(--font-display);">------</strong>
          </div>
          
          <div class="queue-status-box"
            style="background: rgba(255, 255, 255, 0.03); border: 1px solid var(--color-border); padding: 15px 30px; border-radius: 12px; text-align: center; min-width: 180px; backdrop-filter: blur(10px);">
            <span
              style="font-size: 0.85rem; color: var(--color-text-muted); display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">Contraseña:</span>
            <strong id="private-waiting-password"
              style="font-size: 2rem; color: #fff; font-family: var(--font-display);">Ninguna</strong>
          </div>
        </div>
        
        <button id="btn-cancel-private-waiting" class="menu-btn"
          style="width: 220px; background: rgba(255,255,255,0.05);">Cancelar Sala</button>
      </div>
    </section>


    <!-- SCREEN 7: Leaderboard -->
    <section id="screen-leaderboard" class="app-screen">
      <header class="screen-header">
        <button class="back-btn btn-back-menu">◀ Volver</button>
        <h2>Clasificación Global (Leaderboard)</h2>
      </header>

      <div class="screen-layout leaderboard-layout" style="padding: 30px; gap: 30px; overflow-y: auto;">
        <!-- Left sidebar with user rank widget -->
        <aside class="leaderboard-sidebar"
          style="width: 320px; display: flex; flex-direction: column; gap: 20px; flex-shrink: 0;">
          <div class="leaderboard-card user-rank-card"
            style="background: linear-gradient(135deg, rgba(59, 76, 202, 0.2) 0%, rgba(26, 28, 44, 0.75) 100%); border: 1px solid rgba(59, 76, 202, 0.3); border-radius: 16px; padding: 25px; text-align: center; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3); backdrop-filter: blur(15px);">
            <div id="leaderboard-user-avatar-container" style="font-size: 3rem; margin-bottom: 12px; height: 60px; display: flex; align-items: center; justify-content: center;">
              <span id="leaderboard-user-avatar-emoji" style="filter: drop-shadow(0 0 10px rgba(255,203,5,0.3));">🏆</span>
              <img id="leaderboard-user-avatar-trophy" src="" alt="Trofeo" style="display: none; width: 60px; height: 60px; object-fit: contain; filter: drop-shadow(0 0 10px rgba(255,203,5,0.3));">
            </div>
            <h3 id="leaderboard-user-name"
              style="font-family: var(--font-display); font-size: 1.35rem; margin: 0 0 5px; color: #fff; font-weight: 700;">
              Entrenador</h3>
            <p id="leaderboard-user-email" style="font-size: 0.8rem; color: var(--color-text-muted); margin: 0 0 10px;">
              email@correo.com</p>

            <div id="leaderboard-user-ranked-details" style="display: none; font-size: 0.95rem; font-weight: 700; color: #ffcb05; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px;">
              <span id="leaderboard-user-category">Principiante</span> <span id="leaderboard-user-level">1</span>
            </div>

            <div
              style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px; border-top: 1px solid var(--color-border); padding-top: 20px;">
              <div>
                <span
                  style="font-size: 0.75rem; color: var(--color-text-muted); display: block; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">Posición</span>
                <strong id="leaderboard-user-pos"
                  style="font-size: 1.8rem; color: var(--color-primary); font-family: var(--font-display); display: block; margin-top: 4px;">#--</strong>
              </div>
              <div>
                <span id="leaderboard-user-victories-label"
                  style="font-size: 0.75rem; color: var(--color-text-muted); display: block; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">Victorias</span>
                <strong id="leaderboard-user-victories"
                  style="font-size: 1.8rem; color: #fff; font-family: var(--font-display); display: block; margin-top: 4px;">0</strong>
              </div>
            </div>
          </div>

          <div class="leaderboard-info-box"
            style="background: rgba(26, 28, 44, 0.4); border: 1px solid var(--color-border); border-radius: 12px; padding: 20px; font-size: 0.85rem; color: var(--color-text-muted); line-height: 1.6; backdrop-filter: blur(10px);">
            <h4
              style="color: #fff; margin-bottom: 10px; font-family: var(--font-display); font-size: 0.95rem; font-weight: 600;">
              Rangos de la Arena</h4>
            <p style="margin-bottom: 12px;">Se listan los 250 mejores entrenadores de la arena con más victorias online.
            </p>
            <ul style="list-style: none; display: flex; flex-direction: column; gap: 8px;">
              <li style="display: flex; align-items: center; gap: 8px;"><span class="badge-dot platinum"></span> <strong
                  style="color: #e5e4e2;">Platino:</strong> Top 1</li>
              <li style="display: flex; align-items: center; gap: 8px;"><span class="badge-dot diamond"></span> <strong
                  style="color: #b9f2ff;">Diamante:</strong> Top 2</li>
              <li style="display: flex; align-items: center; gap: 8px;"><span class="badge-dot gold"></span> <strong
                  style="color: #ffd700;">Oro:</strong> Top 3</li>
              <li style="display: flex; align-items: center; gap: 8px;"><span class="badge-dot silver"></span> <strong
                  style="color: #c0c0c0;">Plata:</strong> Top 4</li>
              <li style="display: flex; align-items: center; gap: 8px;"><span class="badge-dot bronze"></span> <strong
                  style="color: #cd7f32;">Bronce:</strong> Top 5</li>
              <li style="display: flex; align-items: center; gap: 8px;"><span class="badge-dot challenger"></span>
                <strong style="color: #8e95a5;">Retadores:</strong> Top 6 a 10</li>
            </ul>
          </div>
        </aside>

        <!-- Main ranking table -->
        <div class="leaderboard-table-container"
          style="flex: 1; background: var(--color-bg-card); border: 1px solid var(--color-border); border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; backdrop-filter: blur(10px); box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);">
          
          <div style="padding: 15px 25px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;">
            <div class="leaderboard-tabs" style="display: flex; gap: 10px;">
              <button id="btn-leaderboard-tab-general" class="pill-btn active" style="padding: 6px 18px; font-size: 0.85rem;">Victorias Totales</button>
              <button id="btn-leaderboard-tab-ranked" class="pill-btn" style="padding: 6px 18px; font-size: 0.85rem;">Liga Competitiva (Ranked)</button>
            </div>
            <h3 id="leaderboard-table-title" style="font-family: var(--font-display); font-size: 1.15rem; color: #fff; margin: 0; font-weight: 700;">
              Top 250 General</h3>
          </div>

          <!-- Tablero de categorías y filtros para el Leaderboard Competitivo -->
          <div id="ranked-leaderboard-header" style="display: none; padding: 20px 25px 0; border-bottom: 1px solid var(--color-border); flex-direction: column; gap: 15px;">
            <!-- Contenedor de las 6 categorías superiores con conteos de jugadores -->
            <div class="ranked-categories-grid" style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; width: 100%;">
              <div class="ranked-category-card" data-category="Principiante" style="background: rgba(255,255,255,0.02); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px; text-align: center; cursor: pointer; transition: all 0.2s;">
                <img src="Assets/Trofeos/1-Principiante-1-3.png" alt="Principiante" style="width: 28px; height: 28px; object-fit: contain; margin-bottom: 4px;">
                <div style="font-size: 0.7rem; color: var(--color-text-muted); font-weight: 600;">Principiante</div>
                <strong id="count-cat-principiante" style="font-size: 0.9rem; color: #ffcb05;">0</strong>
              </div>
              <div class="ranked-category-card" data-category="Great" style="background: rgba(255,255,255,0.02); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px; text-align: center; cursor: pointer; transition: all 0.2s;">
                <img src="Assets/Trofeos/2-Great-1-4.png" alt="Great" style="width: 28px; height: 28px; object-fit: contain; margin-bottom: 4px;">
                <div style="font-size: 0.7rem; color: var(--color-text-muted); font-weight: 600;">Great</div>
                <strong id="count-cat-great" style="font-size: 0.9rem; color: #ffcb05;">0</strong>
              </div>
              <div class="ranked-category-card" data-category="Experto" style="background: rgba(255,255,255,0.02); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px; text-align: center; cursor: pointer; transition: all 0.2s;">
                <img src="Assets/Trofeos/3-Experto-1-5.png" alt="Experto" style="width: 28px; height: 28px; object-fit: contain; margin-bottom: 4px;">
                <div style="font-size: 0.7rem; color: var(--color-text-muted); font-weight: 600;">Experto</div>
                <strong id="count-cat-experto" style="font-size: 0.9rem; color: #ffcb05;">0</strong>
              </div>
              <div class="ranked-category-card" data-category="Veterano" style="background: rgba(255,255,255,0.02); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px; text-align: center; cursor: pointer; transition: all 0.2s;">
                <img src="Assets/Trofeos/4-Veterano-1-5.png" alt="Veterano" style="width: 28px; height: 28px; object-fit: contain; margin-bottom: 4px;">
                <div style="font-size: 0.7rem; color: var(--color-text-muted); font-weight: 600;">Veterano</div>
                <strong id="count-cat-veterano" style="font-size: 0.9rem; color: #ffcb05;">0</strong>
              </div>
              <div class="ranked-category-card" data-category="Ultra" style="background: rgba(255,255,255,0.02); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px; text-align: center; cursor: pointer; transition: all 0.2s;">
                <img src="Assets/Trofeos/5-Ultra-1-5.png" alt="Ultra" style="width: 28px; height: 28px; object-fit: contain; margin-bottom: 4px;">
                <div style="font-size: 0.7rem; color: var(--color-text-muted); font-weight: 600;">Ultra</div>
                <strong id="count-cat-ultra" style="font-size: 0.9rem; color: #ffcb05;">0</strong>
              </div>
              <div class="ranked-category-card" data-category="Maestro" style="background: rgba(255,255,255,0.02); border: 1px solid var(--color-border); border-radius: 8px; padding: 8px; text-align: center; cursor: pointer; transition: all 0.2s;">
                <img src="Assets/Trofeos/6-Maestro.png" alt="Maestro" style="width: 28px; height: 28px; object-fit: contain; margin-bottom: 4px;">
                <div style="font-size: 0.7rem; color: var(--color-text-muted); font-weight: 600;">Maestro</div>
                <strong id="count-cat-maestro" style="font-size: 0.9rem; color: #ffcb05;">0</strong>
              </div>
            </div>

            <!-- Filtros de categoría y nivel -->
            <div class="ranked-filters-row" style="display: flex; gap: 15px; margin-bottom: 15px; align-items: center; justify-content: flex-start;">
              <div style="display: flex; align-items: center; gap: 8px;">
                <label for="select-ranked-filter-category" style="font-size: 0.75rem; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Categoría:</label>
                <select id="select-ranked-filter-category" style="background: rgba(20,22,35,0.9); border: 1px solid var(--color-border); padding: 5px 10px; border-radius: 6px; color: #fff; font-size: 0.8rem; cursor: pointer; outline: none; border-color: rgba(255,255,255,0.15);">
                  <option value="all">Todas las Categorías</option>
                  <option value="Principiante">Principiante</option>
                  <option value="Great">Great</option>
                  <option value="Experto">Experto</option>
                  <option value="Veterano">Veterano</option>
                  <option value="Ultra">Ultra</option>
                  <option value="Maestro">Maestro</option>
                </select>
              </div>
              <div style="display: flex; align-items: center; gap: 8px;">
                <label for="select-ranked-filter-level" style="font-size: 0.75rem; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Nivel:</label>
                <select id="select-ranked-filter-level" style="background: rgba(20,22,35,0.9); border: 1px solid var(--color-border); padding: 5px 10px; border-radius: 6px; color: #fff; font-size: 0.8rem; cursor: pointer; outline: none; border-color: rgba(255,255,255,0.15);">
                  <option value="all">Todos los Niveles</option>
                  <option value="1">Nivel 1</option>
                  <option value="2">Nivel 2</option>
                  <option value="3">Nivel 3</option>
                  <option value="4">Nivel 4</option>
                  <option value="5">Nivel 5</option>
                </select>
              </div>
              <button id="btn-clear-ranked-filters" class="menu-btn secondary compact" style="margin: 0; padding: 5px 12px; font-size: 0.75rem; min-width: auto; height: auto;">Limpiar Filtros</button>
            </div>
          </div>

          <div class="scrollable-leaderboard-list" style="flex: 1; overflow-y: auto; padding: 15px;">
            <table class="leaderboard-table" style="width: 100%; border-collapse: collapse; text-align: left;">
              <thead>
                <tr id="leaderboard-thead-tr"
                  style="border-bottom: 1px solid var(--color-border); font-size: 0.8rem; color: var(--color-text-muted); text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">
                  <th style="padding: 15px; width: 100px;">Posición</th>
                  <th style="padding: 15px;">Entrenador</th>
                  <th id="leaderboard-th-metric" style="padding: 15px; width: 150px; text-align: right;">Victorias</th>
                </tr>
              </thead>
              <tbody id="leaderboard-tbody">
                <!-- Populated dynamically -->
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

    <!-- SCREEN 8: Battle History -->
    <section id="screen-history" class="app-screen">
      <header class="screen-header">
        <button class="back-btn btn-back-menu">◀ Volver</button>
        <h2>Historial de Batallas Online</h2>
      </header>

      <div class="screen-layout history-layout" style="padding: 30px; justify-content: center; overflow-y: auto;">
        <div class="history-table-container"
          style="width: 100%; max-width: 900px; background: var(--color-bg-card); border: 1px solid var(--color-border); border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; backdrop-filter: blur(10px); box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3); height: fit-content; max-height: 90%;">
          <div style="padding: 20px 25px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap;">
            <div class="history-tabs" style="display: flex; gap: 10px;">
              <button id="btn-history-tab-normal" class="pill-btn active" style="padding: 6px 18px; font-size: 0.85rem;">Combates Normales</button>
              <button id="btn-history-tab-ranked" class="pill-btn" style="padding: 6px 18px; font-size: 0.85rem;">Liga Competitiva (Ranked)</button>
            </div>
            <h3 id="history-table-title" style="font-family: var(--font-display); font-size: 1.25rem; color: #fff; margin: 0; font-weight: 700;">
              Tus Combates Recientes</h3>
          </div>
          <div class="history-filter-bar" style="padding: 15px 25px; border-bottom: 1px solid var(--color-border); display: flex; gap: 15px; align-items: center; background: rgba(0, 0, 0, 0.2);">
            <div style="position: relative; flex: 1; min-width: 200px;">
              <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--color-text-muted); font-size: 0.9rem;">🔍</span>
              <input type="text" id="input-history-search" placeholder="Buscar por rival, resultado (Ganado/Perdido) o fecha..." 
                style="width: 100%; padding: 8px 12px 8px 36px; background: rgba(255, 255, 255, 0.05); border: 1px solid var(--color-border); border-radius: 8px; color: #fff; font-size: 0.85rem; outline: none; transition: border-color 0.2s; box-sizing: border-box;" />
            </div>
            <button id="btn-clear-history-search" class="pill-btn" style="padding: 8px 15px; font-size: 0.8rem; background: rgba(255, 255, 255, 0.1); border: 1px solid var(--color-border); color: #fff; cursor: pointer; display: none;">Limpiar</button>
          </div>
          <div class="scrollable-history-list" style="overflow-y: auto; padding: 15px;">
            <table class="history-table" style="width: 100%; border-collapse: collapse; text-align: left;">
              <thead>
                <tr
                  style="border-bottom: 1px solid var(--color-border); font-size: 0.8rem; color: var(--color-text-muted); text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">
                  <th style="padding: 15px;">Rival</th>
                  <th style="padding: 15px; width: 150px;">Resultado</th>
                  <th style="padding: 15px; width: 180px;">Tiempo Jugado</th>
                  <th style="padding: 15px; width: 200px; text-align: right;">Fecha</th>
                </tr>
              </thead>
              <tbody id="history-tbody">
                <!-- Populated dynamically -->
              </tbody>
            </table>
            <div id="history-empty-message"
              style="display: none; padding: 50px 20px; text-align: center; color: var(--color-text-muted); font-size: 1rem;">
              No has disputado ninguna batalla online todavía. ¡Ve a buscar tu primer rival!
            </div>
          </div>
        </div>
      </div>
    </section>

    </section>

    <!-- SCREEN 9: Administration & Moderation Panel -->
    <section id="screen-moderation" class="app-screen">
      <header class="screen-header">
        <button class="back-btn btn-back-menu">◀ Volver</button>
        <h2>Panel de Moderación y Control</h2>
      </header>

      <div class="screen-layout moderation-layout" style="padding: 24px; display: grid; grid-template-columns: 360px 1fr; gap: 20px; height: calc(100vh - 120px); overflow: hidden; box-sizing: border-box;">
        
        <!-- Left: Users List Panel -->
        <div class="moderation-left-panel" style="background: var(--color-bg-card); border: 1px solid var(--color-border); border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; backdrop-filter: blur(10px); height: 100%;">
          <div style="padding: 16px; border-bottom: 1px solid var(--color-border); background: rgba(0, 0, 0, 0.2);">
            <div style="position: relative; width: 100%;">
              <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--color-text-muted); font-size: 0.9rem;">🔍</span>
              <input type="text" id="input-mod-search" placeholder="Buscar por nombre, ID o email..." 
                style="width: 100%; padding: 8px 12px 8px 36px; background: rgba(255, 255, 255, 0.05); border: 1px solid var(--color-border); border-radius: 8px; color: #fff; font-size: 0.85rem; outline: none; transition: border-color 0.2s; box-sizing: border-box;" />
            </div>
          </div>
          
          <div id="mod-users-list" style="overflow-y: auto; flex: 1; padding: 12px; display: flex; flex-direction: column; gap: 8px;">
            <!-- Populated dynamically: User list items -->
          </div>
        </div>

        <!-- Right: User Details & Control Console -->
        <div class="moderation-right-panel" style="background: var(--color-bg-card); border: 1px solid var(--color-border); border-radius: 16px; display: flex; flex-direction: column; overflow: hidden; backdrop-filter: blur(10px); height: 100%;">
          
          <!-- Empty State -->
          <div id="mod-empty-state" style="flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center; color: var(--color-text-muted); padding: 50px; text-align: center;">
            <span style="font-size: 3rem; margin-bottom: 15px;">🛡️</span>
            <h3>Consola de Control</h3>
            <p>Selecciona un usuario de la lista de la izquierda para comenzar a moderar, gestionar bloqueos o editar sus estadísticas, cosméticos y emblemas (Administradores).</p>
          </div>

          <!-- User Details Form (Hidden by default) -->
          <div id="mod-user-control-details" style="display: none; flex: 1; flex-direction: column; height: 100%; overflow: hidden;">
            <!-- User Info Header -->
            <div style="padding: 16px 24px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center; background: rgba(0, 0, 0, 0.15); flex-shrink: 0;">
              <div>
                <h3 id="mod-detail-username" style="margin: 0; font-family: var(--font-display); font-size: 1.2rem; color: #fff; display: flex; align-items: center; gap: 8px;">
                  Entrenador
                </h3>
                <span id="mod-detail-user-id" style="font-size: 0.75rem; color: var(--color-text-muted);">ID: mock-xxxx</span>
              </div>
              <div style="display: flex; gap: 8px;" id="mod-user-badges">
                <!-- Badges dynamically added (Mock, Banned, Admin, Mod) -->
              </div>
            </div>

            <!-- Tab Headers -->
            <div style="display: flex; background: rgba(0, 0, 0, 0.1); border-bottom: 1px solid var(--color-border); flex-shrink: 0;">
              <button class="mod-tab-btn active" data-tab="moderation" style="flex: 1; padding: 12px; background: none; border: none; border-bottom: 2px solid var(--color-primary); color: #fff; cursor: pointer; font-size: 0.85rem; font-weight: 700; outline: none;">🛡️ Acciones de Moderación</button>
              <button class="mod-tab-btn" data-tab="mock-editor" id="btn-tab-mock-editor" style="flex: 1; padding: 12px; background: none; border: none; border-bottom: 2px solid transparent; color: var(--color-text-muted); cursor: pointer; font-size: 0.85rem; font-weight: 700; outline: none; display: none;">✏️ Consola de Edición</button>
              <button class="mod-tab-btn" data-tab="history-inspect" id="btn-tab-mod-history" style="flex: 1; padding: 12px; background: none; border: none; border-bottom: 2px solid transparent; color: var(--color-text-muted); cursor: pointer; font-size: 0.85rem; font-weight: 700; outline: none;">📜 Historial de Partidas</button>
            </div>

            <!-- Tab Contents -->
            <div style="flex: 1; overflow-y: auto; padding: 24px;" class="scrollable-list">
              
              <!-- Tab 1: Moderation Controls -->
              <div id="mod-tab-content-moderation" class="mod-tab-pane active" style="display: flex; flex-direction: column; gap: 20px;">
                <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); padding: 16px; border-radius: 12px;">
                  <h4 style="margin: 0 0 10px 0; color: #fff; font-family: var(--font-display);">Estado de la Cuenta</h4>
                  <div id="mod-ban-status-info" style="font-size: 0.85rem; color: var(--color-text-muted);">
                    Cargando estado...
                  </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); padding: 20px; border-radius: 12px; display: flex; flex-direction: column; gap: 15px;">
                  <h4 style="margin: 0; color: #fff; font-family: var(--font-display);">Aplicar Suspensión (Ban)</h4>
                  
                  <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 0.75rem; color: var(--color-text-muted); text-transform: uppercase; font-weight: 700;">Duración de la Suspensión</label>
                    <select id="select-ban-duration" style="padding: 10px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 8px; color: #fff; outline: none;">
                      <option value="0">Desbanear (Remover Suspensión)</option>
                      <option value="1">1 Hora</option>
                      <option value="12">12 Horas</option>
                      <option value="24">24 Horas (1 Día)</option>
                      <option value="168">7 Días (1 Semana)</option>
                      <option value="720">30 Días (1 Mes)</option>
                      <option value="-1">Permanente</option>
                    </select>
                  </div>

                  <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 0.75rem; color: var(--color-text-muted); text-transform: uppercase; font-weight: 700;">Motivo de la Suspensión</label>
                    <input type="text" id="input-ban-reason" placeholder="Escribe el motivo del ban..." 
                      style="padding: 10px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 8px; color: #fff; outline: none; font-size: 0.85rem;" />
                  </div>

                  <button id="btn-apply-ban" class="menu-btn" style="background: #ff453a; border-color: #ff3b30; color: #fff; font-weight: 700; width: 100%; height: 40px; margin-top: 5px;">
                    Aplicar Bloqueo de Cuenta
                  </button>
                </div>

                <!-- Economy Management: PokéCoins & Booster Tickets (Only Admin) -->
                <div id="mod-economy-management-panel" style="background: rgba(255, 203, 5, 0.03); border: 1.5px solid rgba(255, 203, 5, 0.25); padding: 20px; border-radius: 12px; display: flex; flex-direction: column; gap: 14px;">
                  <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h4 style="margin: 0; color: #ffcb05; font-family: var(--font-display); display: flex; align-items: center; gap: 8px;">
                      <span>🪙</span> Saldo de Monedas y Tickets (Solo Administradores)
                    </h4>
                  </div>
                  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                      <label style="font-size: 0.75rem; color: #ffcb05; text-transform: uppercase; font-weight: 700;">🪙 PokéCoins</label>
                      <input type="number" id="input-mod-user-coins" min="0" step="50" placeholder="500"
                        style="padding: 10px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 8px; color: #ffcb05; font-weight: 800; font-size: 1rem; outline: none;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                      <label style="font-size: 0.75rem; color: #ff2d55; text-transform: uppercase; font-weight: 700;">🎟️ Tickets de Sobre</label>
                      <input type="number" id="input-mod-user-tickets" min="0" step="1" placeholder="0"
                        style="padding: 10px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 8px; color: #ff2d55; font-weight: 800; font-size: 1rem; outline: none;" />
                    </div>
                  </div>
                  <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button id="btn-update-user-economy" class="menu-btn" style="flex: 2; min-width: 180px; height: 40px; font-weight: 800; background: linear-gradient(135deg, #ff9500 0%, #ffcb05 100%); border-color: #ff9500; color: #000;">
                      💾 Guardar Monedas y Tickets
                    </button>
                    <button id="btn-quick-add-coins-1000" type="button" style="flex: 1; min-width: 90px; height: 40px; background: rgba(255,203,5,0.15); border: 1px solid rgba(255,203,5,0.4); border-radius: 8px; color: #ffcb05; font-weight: 700; font-size: 0.8rem; cursor: pointer;" title="Añadir 1,000 monedas rápidamente">+1000 🪙</button>
                    <button id="btn-quick-add-tickets-5" type="button" style="flex: 1; min-width: 90px; height: 40px; background: rgba(255,45,85,0.15); border: 1px solid rgba(255,45,85,0.4); border-radius: 8px; color: #ff2d55; font-weight: 700; font-size: 0.8rem; cursor: pointer;" title="Añadir 5 tickets rápidamente">+5 🎟️</button>
                  </div>
                </div>

                <!-- User Role Management (Only Admin) -->
                <div id="mod-role-management-panel" style="background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.05); padding: 20px; border-radius: 12px; display: flex; flex-direction: column; gap: 15px;">
                  <h4 style="margin: 0; color: #fff; font-family: var(--font-display);">Cambiar Rol de Usuario (Solo Administradores)</h4>
                  <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 0.75rem; color: var(--color-text-muted); text-transform: uppercase; font-weight: 700;">Seleccionar Rol</label>
                    <select id="select-user-role" style="padding: 10px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 8px; color: #fff; outline: none;">
                      <option value="user">Usuario Común</option>
                      <option value="moderator">Moderador</option>
                      <option value="admin">Administrador</option>
                    </select>
                  </div>
                  <button id="btn-update-role" class="menu-btn primary" style="width: 100%; height: 40px; font-weight: 700; margin-top: 5px; background: var(--color-primary); border-color: var(--color-primary); color: #000;">
                    Actualizar Rol de Usuario
                  </button>
                </div>

                <div style="background: rgba(255, 59, 48, 0.05); border: 1px solid rgba(255, 59, 48, 0.2); padding: 20px; border-radius: 12px; display: flex; flex-direction: column; gap: 10px;">
                  <h4 style="margin: 0; color: #ff453a; font-family: var(--font-display);">Zona de Peligro (Solo Administradores)</h4>
                  <p style="font-size: 0.8rem; color: var(--color-text-muted); margin: 0 0 10px 0;">La eliminación de un usuario es destructiva. Se anonimizarán sus datos de perfil (eliminación lógica) para no corromper el historial de sus oponentes, y se borrarán permanentemente sus mazos y emblemas de progreso.</p>
                  <button id="btn-delete-user-mod" class="menu-btn" style="background: rgba(255, 59, 48, 0.15); border-color: #ff3b30; color: #ff453a; font-weight: 700; width: 100%; height: 40px;">
                    Eliminar Cuenta de Usuario
                  </button>
                </div>
              </div>

              <!-- Tab 2: User Editor Panel (Admin Only - Real & Mock Users) -->
              <div id="mod-tab-content-mock-editor" class="mod-tab-pane" style="display: none; flex-direction: column; gap: 24px;">
                
                <!-- Editable Statistics Form -->
                <div>
                  <h4 style="margin: 0 0 12px 0; color: #fff; font-family: var(--font-display); border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 6px;">Estadísticas del Usuario</h4>
                  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Nombre en Pantalla</label>
                      <input type="text" id="mock-edit-name" maxlength="100" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Victorias Totales</label>
                      <input type="number" id="mock-edit-victories" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: #ffcb05;">🪙 PokéCoins</label>
                      <input type="number" id="mock-edit-coins" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,203,5,0.4); border-radius: 6px; color: #ffcb05; font-weight: 700;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: #ff2d55;">🎟️ Tickets de Sobre</label>
                      <input type="number" id="mock-edit-tickets" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,45,85,0.4); border-radius: 6px; color: #ff2d55; font-weight: 700;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Partidas Casuales Jugadas</label>
                      <input type="number" id="mock-edit-casual-played" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Partidas Casuales Ganadas</label>
                      <input type="number" id="mock-edit-casual-won" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Partidas Ranked Jugadas</label>
                      <input type="number" id="mock-edit-ranked-played" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Partidas Ranked Ganadas</label>
                      <input type="number" id="mock-edit-ranked-won" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Categoría Ranked</label>
                      <select id="mock-edit-ranked-category" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;">
                        <option value="Principiante">Principiante</option>
                        <option value="Great">Great</option>
                        <option value="Experto">Experto</option>
                        <option value="Veterano">Veterano</option>
                        <option value="Ultra">Ultra</option>
                        <option value="Maestro">Maestro</option>
                      </select>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Nivel Ranked (o Wins en Maestro)</label>
                      <input type="number" id="mock-edit-ranked-level" min="1" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Racha Consecutiva Victorias Ranked</label>
                      <input type="number" id="mock-edit-consecutive-wins" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Racha Consecutiva Derrotas Ranked</label>
                      <input type="number" id="mock-edit-consecutive-losses" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Daño Máximo un Turno</label>
                      <input type="number" id="mock-edit-max-damage" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                      <label style="font-size: 0.7rem; color: var(--color-text-muted);">Victorias en Categoría Maestro</label>
                      <input type="number" id="mock-edit-master-ranked-wins" min="0" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff;" />
                    </div>
                  </div>
                  <button id="btn-save-mock-stats" class="menu-btn" style="height: 36px; font-size: 0.85rem; font-weight: 700; width: 100%; margin-top: 12px; background: linear-gradient(135deg, var(--color-primary) 0%, #d4a900 100%); border-color: var(--color-primary); color: #000;">
                    Guardar Estadísticas
                  </button>
                </div>

                <!-- Custom Cosmetics Unlock List (Avatars, Coins, Sleeves, Deck Boxes) -->
                <div>
                  <h4 style="margin: 0 0 10px 0; color: #fff; font-family: var(--font-display); border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 6px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                    <span>Cosméticos Habilitados (Avatares, Monedas, Fundas y Cajas)</span>
                    <div style="display: flex; gap: 6px;">
                      <button type="button" id="btn-admin-cosmetics-select-cat" style="padding: 2px 8px; font-size: 0.65rem; background: rgba(46,204,113,0.15); border: 1px solid #2ecc71; color: #2ecc71; border-radius: 4px; cursor: pointer;">Marcar Categoría</button>
                      <button type="button" id="btn-admin-cosmetics-clear-cat" style="padding: 2px 8px; font-size: 0.65rem; background: rgba(231,76,60,0.15); border: 1px solid #e74c3c; color: #e74c3c; border-radius: 4px; cursor: pointer;">Limpiar Categoría</button>
                    </div>
                  </h4>
                  <p style="font-size: 0.75rem; color: var(--color-text-muted); margin: 0 0 10px 0;">Desbloquea manualmente avatares, monedas, fundas y diseños de caja para este usuario:</p>
                  <div id="admin-cosmetics-subtabs" style="display: flex; gap: 6px; margin-bottom: 10px; flex-wrap: wrap;">
                    <button type="button" class="admin-cosm-subtab active" data-cat="Icons" style="padding: 5px 10px; font-size: 0.72rem; font-weight: 700; border-radius: 6px; border: 1px solid var(--color-primary); background: rgba(255,203,5,0.15); color: #fff; cursor: pointer;">👤 Avatares</button>
                    <button type="button" class="admin-cosm-subtab" data-cat="Coins" style="padding: 5px 10px; font-size: 0.72rem; font-weight: 700; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(255,255,255,0.04); color: var(--color-text-muted); cursor: pointer;">🪙 Monedas</button>
                    <button type="button" class="admin-cosm-subtab" data-cat="Sleeves" style="padding: 5px 10px; font-size: 0.72rem; font-weight: 700; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(255,255,255,0.04); color: var(--color-text-muted); cursor: pointer;">🃏 Fundas</button>
                    <button type="button" class="admin-cosm-subtab" data-cat="Decks" style="padding: 5px 10px; font-size: 0.72rem; font-weight: 700; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(255,255,255,0.04); color: var(--color-text-muted); cursor: pointer;">📦 Cajas</button>
                  </div>
                  <div id="mock-cosmetics-checkboxes-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; max-height: 180px; overflow-y: auto; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid var(--color-border);">
                    <!-- Populated dynamically with checkboxes -->
                  </div>
                  <button id="btn-save-mock-cosmetics" class="menu-btn" style="height: 36px; font-size: 0.85rem; font-weight: 700; width: 100%; margin-top: 12px; background: rgba(255, 255, 255, 0.08); border-color: var(--color-border); color: #fff;">
                    Actualizar Cosméticos
                  </button>
                </div>

                <!-- Emblem Progress and Manual Management -->
                <div>
                  <h4 style="margin: 0 0 6px 0; color: #fff; font-family: var(--font-display); border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 6px; display: flex; justify-content: space-between; align-items: center;">
                    <span>Gestión de Emblemas</span>
                    <div style="display: flex; gap: 8px;">
                      <button id="btn-mock-unlock-all-emblems" style="padding: 2px 8px; font-size: 0.65rem; background: rgba(46,204,113,0.15); border: 1px solid #2ecc71; color: #2ecc71; border-radius: 4px; cursor: pointer;">Habilitar Todos</button>
                      <button id="btn-mock-lock-all-emblems" style="padding: 2px 8px; font-size: 0.65rem; background: rgba(231,76,60,0.15); border: 1px solid #e74c3c; color: #e74c3c; border-radius: 4px; cursor: pointer;">Bloquear Todos</button>
                    </div>
                  </h4>
                  <p style="font-size: 0.75rem; color: var(--color-text-muted); margin: 0 0 10px 0;">Establece numéricamente el progreso de cada logro del usuario para activar sus emblemas y títulos:</p>
                  
                  <div id="mock-emblems-editor-list" style="display: flex; flex-direction: column; gap: 8px; max-height: 300px; overflow-y: auto; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid var(--color-border);">
                    <!-- Dynamic list of 48 emblems with input range/number and checkbox -->
                  </div>
                </div>

                <!-- Card Collection Management (user_cards) -->
                <div>
                  <h4 style="margin: 0 0 8px 0; color: #fff; font-family: var(--font-display); border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 6px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                    <span>Colección de Cartas <small id="admin-cards-set-counter" style="font-size: 0.72rem; color: #ffcb05; font-weight: 700;"></small></span>
                    <div style="display: flex; gap: 8px;">
                      <button type="button" id="btn-admin-unlock-set" style="padding: 2px 8px; font-size: 0.65rem; background: rgba(46,204,113,0.15); border: 1px solid #2ecc71; color: #2ecc71; border-radius: 4px; cursor: pointer;">Desbloquear Set</button>
                      <button type="button" id="btn-admin-lock-set" style="padding: 2px 8px; font-size: 0.65rem; background: rgba(231,76,60,0.15); border: 1px solid #e74c3c; color: #e74c3c; border-radius: 4px; cursor: pointer;">Revocar Set</button>
                    </div>
                  </h4>
                  <p style="font-size: 0.75rem; color: var(--color-text-muted); margin: 0 0 10px 0;">Otorga o revoca cartas individuales o expansiones completas en la colección del usuario:</p>
                  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px;">
                    <select id="admin-cards-set-select" style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff; font-size: 0.8rem;">
                      <option value="">Cargando expansiones...</option>
                    </select>
                    <input type="text" id="admin-cards-search" placeholder="Filtrar carta por nombre o ID..." style="padding: 8px; background: rgba(0,0,0,0.3); border: 1px solid var(--color-border); border-radius: 6px; color: #fff; font-size: 0.8rem;" />
                  </div>
                  <div id="admin-cards-editor-list" style="display: flex; flex-direction: column; gap: 6px; max-height: 280px; overflow-y: auto; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid var(--color-border);">
                    <div style="text-align: center; color: var(--color-text-muted); font-size: 0.78rem; padding: 14px;">Selecciona una expansión para gestionar sus cartas.</div>
                  </div>
                </div>

              </div>

              <!-- Tab 3: History Inspect Panel -->
              <div id="mod-tab-content-history-inspect" class="mod-tab-pane" style="display: none; flex-direction: column; gap: 15px;">
                <h4 style="margin: 0; color: #fff; font-family: var(--font-display);">Historial de Combates de la Cuenta</h4>
                <div style="max-height: 400px; overflow-y: auto; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid var(--color-border); padding: 10px;">
                  <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
                    <thead>
                      <tr style="border-bottom: 1px solid var(--color-border); color: var(--color-text-muted);">
                        <th style="padding: 8px;">Rival</th>
                        <th style="padding: 8px;">Tipo</th>
                        <th style="padding: 8px;">Resultado</th>
                        <th style="padding: 8px; text-align: right;">Fecha</th>
                      </tr>
                    </thead>
                    <tbody id="mod-user-history-tbody">
                      <!-- Populated dynamically -->
                    </tbody>
                  </table>
                  <div id="mod-user-history-empty" style="display: none; padding: 30px; text-align: center; color: var(--color-text-muted);">
                    No hay registros de combates para este usuario.
                  </div>
                </div>
              </div>

            </div>

          </div>

        </div>

      </div>
    </section>

  </main>

  <!-- OVERLAYS & MODALS -->

  <!-- Modal 1: Card Detail View (Zoom) -->
  <div id="modal-card-detail" class="modal-overlay">
    <div class="modal-container card-zoom-container">
      <button class="modal-close-btn">&times;</button>
      <div class="card-zoom-layout">
        <div class="card-zoom-image">
          <img id="zoom-card-img" src="" alt="Card Image">
        </div>
        <div class="card-zoom-info scrollable-list">
          <div class="zoom-card-header-row">
            <h2 id="zoom-card-name">Nombre de Carta</h2>
            <button type="button" id="btn-zoom-play-cry" class="zoom-cry-btn" title="Reproducir grito del Pokémon" style="display: none;">
              <span>🔊</span> <span class="zoom-cry-btn-label">Grito</span>
            </button>
          </div>
          <div id="zoom-card-meta" class="zoom-meta-tags">
            <!-- Tags: Supertype, Subtype, Types, HP, Stage, Level -->
          </div>

          <div class="zoom-section" id="zoom-abilities-section">
            <h3>Habilidades / Pokémon Power</h3>
            <div id="zoom-card-abilities"></div>
          </div>

          <div class="zoom-section" id="zoom-attacks-section">
            <h3>Ataques</h3>
            <div id="zoom-card-attacks"></div>
          </div>

          <div class="zoom-footer-stats">
            <div><strong>Debilidad:</strong> <span id="zoom-card-weakness">-</span></div>
            <div><strong>Resistencia:</strong> <span id="zoom-card-resistance">-</span></div>
            <div><strong>Costo de Retiro:</strong> <span id="zoom-card-retreat">-</span></div>
          </div>

          <div class="zoom-section" id="zoom-flavor-section">
            <p id="zoom-card-flavor" class="flavor-text"></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal 2: Deck Selector for starting a Duel -->
  <div id="modal-deck-selector" class="modal-overlay">
    <div class="modal-container small">
      <button class="modal-close-btn">&times;</button>
      <h2 id="modal-deck-selector-title">Elige tu Mazo de Duelo</h2>
      <p id="modal-deck-selector-desc">Selecciona un mazo para ti y otro para el oponente de Inteligencia Artificial.
      </p>

      <div class="deck-selection-grid">
        <div class="selector-column">
          <h3>Mazo Jugador</h3>
          <select id="player-duel-deck-select">
            <!-- Populated dynamically with starter and saved decks -->
          </select>
        </div>
        <div class="selector-column" id="opponent-deck-select-container">
          <h3>Mazo Oponente (AI)</h3>
          <select id="opponent-duel-deck-select">
            <!-- Populated dynamically -->
          </select>
        </div>
      </div>

      <div class="modal-actions-centered">
        <button id="btn-start-duel-match" class="menu-btn primary">¡Comenzar Duelo!</button>
      </div>
    </div>
  </div>

  <!-- Modal 3: Coin Flip Overlay -->
  <div id="modal-coin-flip" class="modal-overlay">
    <div class="modal-container extra-small coin-flip-content">
      <h2>Lanzamiento de Moneda</h2>
      <div class="coin-container">
        <div class="coin" id="game-coin">
          <div class="coin-face heads">Cara</div>
          <div class="coin-face tails">Cruz</div>
        </div>
      </div>
      <p id="coin-result-text">Girando moneda...</p>
    </div>
  </div>

  <!-- Modal 4: Import / Export Deck -->
  <div id="modal-deck-io" class="modal-overlay">
    <div class="modal-container small">
      <button class="modal-close-btn">&times;</button>
      <h2 id="deck-io-title">Importar / Exportar Mazo</h2>
      <p id="deck-io-description">Pega el JSON del mazo abajo para importarlo, o copia el texto para exportarlo.</p>
      <textarea id="deck-io-textarea" placeholder="Pega el código del mazo aquí..."></textarea>
      <div class="modal-actions-centered">
        <button id="btn-deck-io-submit" class="menu-btn primary">Confirmar</button>
      </div>
    </div>
  </div>

  <!-- Modal 5: Game Over Result Screen -->
  <div id="modal-game-over" class="modal-overlay">
    <div class="modal-container small match-end-content">
      <h1 id="game-over-title">¡VICTORIA!</h1>
      <p id="game-over-reason">Has tomado todas tus cartas de Premio.</p>
      <img id="game-over-img" class="game-over-image-deco" src="" alt="Resultado del Duelo">
      <div class="modal-actions-centered">
        <button id="btn-exit-duel" class="menu-btn primary">Volver al Menú Principal</button>
      </div>
    </div>
  </div>

  <!-- Modal 6: Discard Pile Viewer -->
  <div id="modal-discard-view" class="modal-overlay">
    <div class="modal-container small">
      <button class="modal-close-btn">&times;</button>
      <h2 id="discard-view-title">Pila de Descarte</h2>
      <div id="discard-cards-grid" class="cards-grid small"
        style="max-height: 400px; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 10px; padding: 10px 0;">
        <!-- Discarded cards list -->
      </div>
    </div>
  </div>

  <!-- Modal 6B: Deck View/Search -->
  <div id="modal-deck-view" class="modal-overlay">
    <div class="modal-container small">
      <button class="modal-close-btn">&times;</button>
      <h2 id="deck-view-title">Ver Mazo</h2>
      <div id="deck-cards-grid" class="cards-grid small"
        style="max-height: 400px; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 10px; padding: 10px 0;">
        <!-- Deck cards list -->
      </div>
    </div>
  </div>

  <!-- Modal 7: Cinematic Battle Clash Overlay -->
  <div id="battle-clash-overlay" class="battle-clash-overlay" style="display: none;">
    <div class="clash-stage">
      <!-- Attacker Card -->
      <div class="clash-card-wrapper left" id="clash-attacker-wrapper">
        <div class="clash-card" id="clash-attacker-card"></div>
      </div>

      <!-- Center Stage (VS, Attack Arrow and Name) -->
      <div class="clash-center-stage">
        <svg class="attack-vector-svg" viewBox="0 0 400 100" width="400" height="100">
          <defs>
            <marker id="arrowhead" markerWidth="10" markerHeight="7" refX="8" refY="3.5" orient="auto">
              <polygon points="0 0, 10 3.5, 0 7" fill="#ffcb05" />
            </marker>
          </defs>
          <path id="attack-arrow-path" d="M 50,50 Q 200,10 350,50" fill="none" stroke="#ffcb05" stroke-width="4"
            marker-end="url(#arrowhead)" stroke-dasharray="800" stroke-dashoffset="800" />
        </svg>
        <h2 id="clash-attack-name" class="clash-attack-text">TACKLE</h2>
        <div class="clash-vs-label">VS</div>
      </div>

      <!-- Defender Card -->
      <div class="clash-card-wrapper right" id="clash-defender-wrapper">
        <div class="clash-card" id="clash-defender-card"></div>
        <div id="clash-damage-bubble" class="clash-damage-bubble">0</div>
        <div id="clash-modifier-badge" class="clash-modifier-badge">DEBILIDAD</div>
      </div>

      <!-- Particle container -->
      <div id="clash-particles-container" class="clash-particles-container"></div>
    </div>
  </div>

  <!-- Modal 8: Generic Alert Modal -->
  <div id="modal-alert" class="modal-overlay">
    <div class="modal-container extra-small text-centered">
      <button class="modal-close-btn">&times;</button>
      <h2 id="alert-title">Notificación</h2>
      <p id="alert-message"
        style="margin: 15px 0 20px; font-size: 0.95rem; color: var(--color-text-main); line-height: 1.5;"></p>
      <div class="modal-actions-centered">
        <button id="btn-alert-ok" class="menu-btn primary compact" style="margin: 0; min-width: 100px;">Aceptar</button>
      </div>
    </div>
  </div>

  <!-- Modal 9: Generic Confirm Modal -->
  <div id="modal-confirm" class="modal-overlay">
    <div class="modal-container extra-small text-centered">
      <h2 id="confirm-title">Confirmar Acción</h2>
      <p id="confirm-message"
        style="margin: 15px 0 20px; font-size: 0.95rem; color: var(--color-text-main); line-height: 1.5;"></p>
      <div class="modal-actions-centered" style="display: flex; gap: 15px; justify-content: center; margin-top: 20px;">
        <button id="btn-confirm-cancel" class="menu-btn secondary compact"
          style="margin: 0; min-width: 100px;">Cancelar</button>
        <button id="btn-confirm-ok" class="menu-btn primary compact"
          style="margin: 0; min-width: 100px;">Confirmar</button>
      </div>
    </div>
  </div>

  <!-- Modal 10: Create Private Room -->
  <div id="modal-create-private" class="modal-overlay">
    <div class="modal-container small">
      <button class="modal-close-btn">&times;</button>
      <h2>Configurar Sala Privada</h2>
      <p>Configura una sala para jugar contra un amigo. Estas partidas no cuentan para las estadísticas de victorias.</p>
      
      <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px;">
        <div style="display: flex; flex-direction: column; gap: 5px;">
          <label for="create-private-deck-select" style="font-size: 0.85rem; font-weight: 600;">Elige tu Mazo:</label>
          <select id="create-private-deck-select" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(20, 22, 35, 0.9); color: #fff; outline: none; border-color: rgba(255,255,255,0.15); cursor: pointer;">
            <!-- Populated dynamically -->
          </select>
        </div>
        
        <div style="display: flex; flex-direction: column; gap: 5px;">
          <label for="create-private-password-input" style="font-size: 0.85rem; font-weight: 600;">Contraseña de la Sala (Opcional):</label>
          <input type="text" id="create-private-password-input" placeholder="Ej: 1234 (dejar vacío si no quieres contraseña)" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(0,0,0,0.3); color: #fff; outline: none; border-color: rgba(255,255,255,0.15);">
        </div>
      </div>
      
      <div class="modal-actions-centered" style="margin-top: 20px;">
        <button id="btn-submit-create-private" class="menu-btn primary">Crear Sala</button>
      </div>
    </div>
  </div>

  <!-- Modal 11: Join Private Room -->
  <div id="modal-join-private" class="modal-overlay">
    <div class="modal-container small">
      <button class="modal-close-btn">&times;</button>
      <h2>Unirse a Sala Privada</h2>
      <p>Ingresa los datos de la sala privada a la que deseas ingresar.</p>
      
      <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px;">
        <div style="display: flex; flex-direction: column; gap: 5px;">
          <label for="join-private-room-id-input" style="font-size: 0.85rem; font-weight: 600;">ID de la Sala:</label>
          <input type="text" id="join-private-room-id-input" placeholder="Ej: 873421" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(0,0,0,0.3); color: #fff; outline: none; border-color: rgba(255,255,255,0.15);">
        </div>

        <div style="display: flex; flex-direction: column; gap: 5px;">
          <label for="join-private-password-input" style="font-size: 0.85rem; font-weight: 600;">Contraseña (si tiene):</label>
          <input type="text" id="join-private-password-input" placeholder="Contraseña de la sala" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(0,0,0,0.3); color: #fff; outline: none; border-color: rgba(255,255,255,0.15);">
        </div>

        <div style="display: flex; flex-direction: column; gap: 5px;">
          <label for="join-private-deck-select" style="font-size: 0.85rem; font-weight: 600;">Elige tu Mazo:</label>
          <select id="join-private-deck-select" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--color-border); background: rgba(20, 22, 35, 0.9); color: #fff; outline: none; border-color: rgba(255,255,255,0.15); cursor: pointer;">
            <!-- Populated dynamically -->
          </select>
        </div>
      </div>
      
      <div class="modal-actions-centered" style="margin-top: 20px;">
        <button id="btn-submit-join-private" class="menu-btn primary">Unirse y Combatir</button>
      </div>
    </div>
  </div>
  <!-- Modal 12: Profile Avatar Selector -->
  <div id="modal-avatar-selector" class="modal-overlay">
    <div class="modal-container medium">
      <button class="modal-close-btn">&times;</button>
      <h2>Elegir Foto de Perfil</h2>
      <p>Selecciona un Pokémon de la lista para usar como tu foto de perfil:</p>
      <div id="avatar-grid" class="avatar-selection-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); gap: 12px; max-height: 350px; overflow-y: auto; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid var(--color-border);">
        <!-- Populated dynamically -->
      </div>
    </div>
  </div>

  <!-- Modal 13: Coin Front Selector -->
  <div id="modal-coin-front-selector" class="modal-overlay">
    <div class="modal-container medium">
      <button class="modal-close-btn">&times;</button>
      <h2>Elegir Diseño Cara de Moneda</h2>
      <p>Selecciona una imagen de las carpetas Coins o Icons para el frente de la moneda:</p>
      <div id="coin-front-grid" class="coin-front-selection-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); gap: 12px; max-height: 350px; overflow-y: auto; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid var(--color-border);">
        <!-- Populated dynamically -->
      </div>
    </div>
  </div>

  <!-- Modal 14: Card Back / Sleeve Selector -->
  <div id="modal-card-back-selector" class="modal-overlay">
    <div class="modal-container medium">
      <button class="modal-close-btn">&times;</button>
      <h2>Elegir Reverso de Carta (Sleeve)</h2>
      <p>Selecciona un diseño para la parte trasera de las cartas de este mazo:</p>
      <div id="card-back-grid" class="card-back-selection-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 15px; max-height: 350px; overflow-y: auto; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid var(--color-border);">
        <!-- Populated dynamically -->
      </div>
    </div>
  </div>

  <!-- Modal 15: Coin Back Selector -->
  <div id="modal-coin-back-selector" class="modal-overlay">
    <div class="modal-container medium">
      <button class="modal-close-btn">&times;</button>
      <h2>Elegir Diseño Seca de Moneda (Back)</h2>
      <p>Selecciona un diseño para el reverso de la moneda:</p>
      <div id="coin-back-grid" class="coin-back-selection-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); gap: 12px; max-height: 350px; overflow-y: auto; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid var(--color-border);">
        <!-- Populated dynamically -->
      </div>
    </div>
  </div>

  <!-- Modal 16: Ayuda y Guía de Arena -->
  <div id="modal-help-guide" class="modal-overlay">
    <div class="modal-container medium" style="max-height: 85vh; width: 680px; display: flex; flex-direction: column;">
      <button class="modal-close-btn">&times;</button>
      <h2>Ayuda y Guía de Arena</h2>
      <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 5px;">Selecciona una pestaña para ver la guía sobre cada tema:</p>
      
      <!-- Tab selectors -->
      <div class="help-tabs-container" style="display: flex; gap: 8px; border-bottom: 1px solid var(--color-border); padding-bottom: 8px; flex-wrap: wrap;">
        <button class="help-tab-btn active" data-tab="online" style="background: rgba(255,255,255,0.05); border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.8rem; color: #fff; cursor: pointer; font-weight: bold; transition: all 0.2s;">Combate Online y Tops</button>
        <button class="help-tab-btn" data-tab="ranked" style="background: rgba(255,255,255,0.05); border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.8rem; color: #fff; cursor: pointer; font-weight: bold; transition: all 0.2s;">Ranked y Descenso</button>
        <button class="help-tab-btn" data-tab="shop" style="background: rgba(255,255,255,0.05); border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.8rem; color: #fff; cursor: pointer; font-weight: bold; transition: all 0.2s;">🛒 Tienda y Premios</button>
        <button class="help-tab-btn" data-tab="private" style="background: rgba(255,255,255,0.05); border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.8rem; color: #fff; cursor: pointer; font-weight: bold; transition: all 0.2s;">Salas Privadas</button>
        <button class="help-tab-btn" data-tab="rewards" style="background: rgba(255,255,255,0.05); border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.8rem; color: #fff; cursor: pointer; font-weight: bold; transition: all 0.2s;">Cosméticos</button>
      </div>

      <!-- Tab Contents -->
      <div id="help-tab-contents" class="scrollable-mini" style="flex: 1; overflow-y: auto; max-height: 420px; padding: 10px 5px; font-size: 0.85rem; line-height: 1.5; color: #e0e6ed;">
        <!-- Online Tab -->
        <div class="help-tab-panel active" id="help-panel-online" style="display: block;">
          <h3 style="color: var(--color-primary); font-family: var(--font-display); font-size: 1rem; margin-bottom: 8px;">Combate Online y Clasificaciones</h3>
          <p>El sistema multijugador te permite enfrentarte a otros entrenadores en tiempo real de forma sencilla y directa.</p>
          
          <h4 style="color: #ffcb05; margin: 10px 0 5px 0;">¿Cómo jugar y buscar partida?</h4>
          <p>Al seleccionar <strong>Jugar Normal (Casual)</strong> o <strong>Jugar Ranked (Competitivo)</strong>, el juego te pedirá elegir uno de tus mazos legales. Luego ingresarás a la <strong>Cola de Espera (Matchmaking Queue)</strong>. El sistema buscará de manera automática a otro jugador activo que esté esperando en la misma cola. Una vez emparejados, la pantalla cambiará a la Arena de Duelo y se realizará el lanzamiento de moneda inicial para ver quién empieza.</p>
          
          <h4 style="color: #ffcb05; margin: 10px 0 5px 0;">El Tablero Sandbox Manual</h4>
          <p>El combate online funciona bajo la modalidad de <strong>Sandbox Manual</strong>. Es similar a jugar con cartas físicas sobre una mesa: tienes total libertad para arrastrar tus cartas, unir energías, evolucionar y modificar contadores de daño (+10 / +50) o aplicar condiciones especiales. Los ataques se declaran por el chat de la partida y el daño se aplica manualmente usando el sistema de honor.</p>

          <h4 style="color: #ffcb05; margin: 10px 0 5px 0;">Tops de la Clasificación General</h4>
          <p>En el menú de "Clasificación", se listan los 250 mejores entrenadores de la arena con más victorias acumuladas en partidas online, representados por íconos especiales según su rango:</p>
          <ul style="margin-left: 20px; margin-top: 5px; display: flex; flex-direction: column; gap: 4px; list-style-type: none; padding-left: 0;">
            <li>👑 <strong>Platino:</strong> Top 1</li>
            <li>💎 <strong>Diamante:</strong> Top 2</li>
            <li>🥇 <strong>Oro:</strong> Top 3</li>
            <li>🥈 <strong>Plata:</strong> Top 4</li>
            <li>🥉 <strong>Bronce:</strong> Top 5</li>
            <li>🏆 <strong>Retadores:</strong> Top 6 a 10</li>
            <li>⭐ <strong>Entrenadores:</strong> Top 11 a 250</li>
          </ul>
        </div>

        <!-- Ranked Tab -->
        <div class="help-tab-panel" id="help-panel-ranked" style="display: none;">
          <h3 style="color: var(--color-primary); font-family: var(--font-display); font-size: 1rem; margin-bottom: 8px;">Sistema Ranked (Clasificatorio)</h3>
          <p>En el modo competitivo (Ranked), juegas partidas serias para subir de rango y medir tu habilidad.</p>
          
          <h4 style="color: #ffcb05; margin: 10px 0 5px 0;">¿Contra quién combates?</h4>
          <p>Para asegurar duelos justos y competitivos, el emparejamiento en Ranked es restrictivo. <strong>El sistema solo te emparejará contra entrenadores que tengan tu misma categoría o una categoría adyacente</strong>. Por ejemplo, un jugador en rango <em>Principiante</em> solo puede enfrentarse a otros de rango <em>Principiante</em> o <em>Great</em>, y tiene completamente bloqueado enfrentarse a rangos altos como <em>Experto</em>, <em>Veterano</em>, <em>Ultra</em> o <em>Maestro</em>.</p>

          <h4 style="color: #ffcb05; margin: 10px 0 5px 0;">Categorías y Trofeos</h4>
          <div class="help-ranked-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; margin-top: 8px;">
            <div style="background: rgba(255,255,255,0.03); padding: 8px; border-radius: 8px; text-align: center; border: 1px solid rgba(255,255,255,0.05);">
              <img src="Assets/Trofeos/1-Principiante-1-3.png" style="width: 32px; height: 32px; object-fit: contain; margin-bottom: 4px;">
              <div style="font-weight: bold; font-size: 0.75rem;">Principiante</div>
              <div style="font-size: 0.65rem; color: var(--color-text-muted);">Niveles 1-3<br>(3 victorias/nivel)</div>
            </div>
            <div style="background: rgba(255,255,255,0.03); padding: 8px; border-radius: 8px; text-align: center; border: 1px solid rgba(255,255,255,0.05);">
              <img src="Assets/Trofeos/2-Great-1-4.png" style="width: 32px; height: 32px; object-fit: contain; margin-bottom: 4px;">
              <div style="font-weight: bold; font-size: 0.75rem;">Great</div>
              <div style="font-size: 0.65rem; color: var(--color-text-muted);">Niveles 1-4<br>(4 victorias/nivel)</div>
            </div>
            <div style="background: rgba(255,255,255,0.03); padding: 8px; border-radius: 8px; text-align: center; border: 1px solid rgba(255,255,255,0.05);">
              <img src="Assets/Trofeos/3-Experto-1-5.png" style="width: 32px; height: 32px; object-fit: contain; margin-bottom: 4px;">
              <div style="font-weight: bold; font-size: 0.75rem;">Experto</div>
              <div style="font-size: 0.65rem; color: var(--color-text-muted);">Niveles 1-5<br>(5 victorias/nivel)</div>
            </div>
            <div style="background: rgba(255,255,255,0.03); padding: 8px; border-radius: 8px; text-align: center; border: 1px solid rgba(255,255,255,0.05);">
              <img src="Assets/Trofeos/4-Veterano-1-5.png" style="width: 32px; height: 32px; object-fit: contain; margin-bottom: 4px;">
              <div style="font-weight: bold; font-size: 0.75rem;">Veterano</div>
              <div style="font-size: 0.65rem; color: var(--color-text-muted);">Niveles 1-5<br>(5 victorias/nivel)</div>
            </div>
            <div style="background: rgba(255,255,255,0.03); padding: 8px; border-radius: 8px; text-align: center; border: 1px solid rgba(255,255,255,0.05);">
              <img src="Assets/Trofeos/5-Ultra-1-5.png" style="width: 32px; height: 32px; object-fit: contain; margin-bottom: 4px;">
              <div style="font-weight: bold; font-size: 0.75rem;">Ultra</div>
              <div style="font-size: 0.65rem; color: var(--color-text-muted);">Niveles 1-5<br>(5 victorias/nivel)</div>
            </div>
            <div style="background: rgba(255,255,255,0.03); padding: 8px; border-radius: 8px; text-align: center; border: 1px solid rgba(255,255,255,0.05);">
              <img src="Assets/Trofeos/6-Maestro.png" style="width: 32px; height: 32px; object-fit: contain; margin-bottom: 4px;">
              <div style="font-weight: bold; font-size: 0.75rem;">Maestro</div>
              <div style="font-size: 0.65rem; color: var(--color-text-muted);">División Final<br>(Mide victorias totales)</div>
            </div>
          </div>

          <h4 style="color: #ffcb05; margin: 10px 0 5px 0;">Descenso y Penalizaciones</h4>
          <p>El camino a la cima tiene riesgos. Si sufres derrotas consecutivas (conforme al límite de derrotas de tu rango), perderás progreso:</p>
          <ul style="margin-left: 20px; margin-top: 5px; display: flex; flex-direction: column; gap: 4px;">
            <li><strong>Pérdida de Nivel:</strong> Descenderás un nivel dentro de tu categoría actual (ej. de Nivel 3 a Nivel 2).</li>
            <li><strong>Pérdida de Categoría:</strong> Si pierdes en el Nivel 1 de tu categoría, descenderás al nivel máximo de la categoría anterior (ej. de Great 1 a Principiante 3). </li>
            <li><strong>Protección de Descenso:</strong> La categoría <em>Principiante</em> está totalmente protegida contra descensos de nivel y categoría. Adicionalmente, una vez alcanzado el rango de <em>Maestro</em>, no se puede descender de categoría.</li>
          </ul>
        </div>

        <!-- Shop & Economy Tab -->
        <div class="help-tab-panel" id="help-panel-shop" style="display: none;">
          <h3 style="color: var(--color-primary); font-family: var(--font-display); font-size: 1rem; margin-bottom: 8px;">🛒 Tienda Pokémon, Economía y Sistema de Premios</h3>
          <p>El sistema de colección te permite desbloquear cartas abriendo sobres físicos de más de 170 expansiones o comprando cartas individuales en el mercado con PokéCoins.</p>
          
          <h4 style="color: #ffcb05; margin: 12px 0 5px 0;">🪙 ¿Cómo ganar PokéCoins y Tickets de Sobres Gratis?</h4>
          <p>Puedes conseguir monedas y tickets de sobre compitiendo activamente en la Arena:</p>
          <ul style="margin-left: 20px; margin-top: 5px; display: flex; flex-direction: column; gap: 6px;">
            <li><strong>Saldo Inicial:</strong> Todo nuevo entrenador comienza con <strong>500 🪙 PokéCoins</strong> y los 2 mazos Starter (27 cartas únicas) completamente desbloqueados.</li>
            <li><strong>Victoria en Partida Casual (Normal):</strong> <strong>+50 🪙 PokéCoins</strong> por cada victoria.</li>
            <li><strong>Victoria en Partida Ranked (Competitivo):</strong> <strong>+100 🪙 PokéCoins</strong> (¡1 victoria en Ranked equivale al costo de 1 sobre gratis!).</li>
            <li><strong>Ascenso de Nivel en Ranked:</strong> <strong>+150 🪙 PokéCoins</strong> y <strong>🎟️ 1 Ticket de Sobre Gratis</strong>.</li>
            <li><strong>Ascenso de Categoría en Ranked:</strong> <strong>+500 🪙 PokéCoins</strong> y <strong>🎟️ 3 Tickets de Sobres Gratis</strong>.</li>
          </ul>

          <h4 style="color: #ffcb05; margin: 12px 0 5px 0;">📦 Catálogo de Sobres y Cajas (Booster Packs)</h4>
          <p>En la Tienda tienes a tu disposición <strong>más de 170 expansiones oficiales</strong> divididas por Eras (Escarlata y Púrpura, Espada y Escudo, Sol y Luna, XY, Diamond & Pearl y Clásica Wizards):</p>
          <ul style="margin-left: 20px; margin-top: 5px; display: flex; flex-direction: column; gap: 6px;">
            <li><strong>Sobre Individual (10 Cartas):</strong> Cuesta <strong>100 🪙</strong> o puedes abrirlo gratis con <strong>1 🎟️ Ticket</strong>.</li>
            <li><strong>Caja Booster Box (10 Sobres = 100 Cartas):</strong> Cuesta <strong>900 🪙</strong> (incluye 10% de descuento).</li>
            <li><strong>Progreso de Set:</strong> Cada paquete muestra en tiempo real cuántas cartas posees del total de esa expansión (ej. <em>Colección: 24/102 (24%)</em>).</li>
            <li><strong>Colección 100% Completada (🏆):</strong> Al desbloquear todas las cartas de una expansión, el set queda sellado como completado y se deshabilita la compra de nuevos sobres de esa edición.</li>
          </ul>

          <h4 style="color: #ffcb05; margin: 12px 0 5px 0;">🎲 Distribución y Probabilidades Reales de Cada Sobre</h4>
          <p>Cada sobre de 10 cartas simula la distribución física original de Pokémon TCG:</p>
          <div style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 8px; padding: 10px; margin-top: 6px;">
            <ul style="margin-left: 15px; display: flex; flex-direction: column; gap: 4px; padding-left: 0;">
              <li><strong>5 Cartas Comunes:</strong> Cartas básicas del set.</li>
              <li><strong>3 Cartas Poco Comunes (Uncommon):</strong> Entrenadores, objetos y fases 1.</li>
              <li><strong>1 Carta Reverse Foil:</strong> Acabado holográfico inverso garantizado.</li>
              <li><strong>1 Carta Rara o Superior (The Hit):</strong>
                <ul style="margin-left: 15px; margin-top: 3px; font-size: 0.8rem; color: #ffcb05;">
                  <li>70% Rara Regular</li>
                  <li>20% Rara Holo (Brillante)</li>
                  <li>7% Ultra Rara / EX / GX / V / Radiant / Ace Spec</li>
                  <li>3% Secreta / Ilustración Especial / Gold / Hyper Rare</li>
                </ul>
              </li>
            </ul>
          </div>

          <h4 style="color: #ffcb05; margin: 12px 0 5px 0;">♻️ Cartas Repetidas y Reciclaje Automático (Cashback)</h4>
          <p>¿Te tocó una carta que ya tienes en tu colección? <strong>El juego la recicla de forma automática reembolsándote PokéCoins</strong> a tu saldo en el mismo instante en que abres el sobre:</p>
          <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-top: 6px; font-size: 0.8rem;">
            <div style="background: rgba(255,255,255,0.04); padding: 6px; border-radius: 6px; text-align: center; border: 1px solid rgba(255,255,255,0.06);">Común: <strong>+1 🪙</strong></div>
            <div style="background: rgba(255,255,255,0.04); padding: 6px; border-radius: 6px; text-align: center; border: 1px solid rgba(255,255,255,0.06);">Poco Común: <strong>+3 🪙</strong></div>
            <div style="background: rgba(255,255,255,0.04); padding: 6px; border-radius: 6px; text-align: center; border: 1px solid rgba(255,255,255,0.06);">Rara Regular: <strong>+10 🪙</strong></div>
            <div style="background: rgba(255,255,255,0.04); padding: 6px; border-radius: 6px; text-align: center; border: 1px solid rgba(255,255,255,0.06);">Rara Holo: <strong>+25 🪙</strong></div>
            <div style="background: rgba(255,255,255,0.04); padding: 6px; border-radius: 6px; text-align: center; border: 1px solid rgba(255,255,255,0.06);">Ultra Rara / EX: <strong>+50 🪙</strong></div>
            <div style="background: rgba(255,255,255,0.04); padding: 6px; border-radius: 6px; text-align: center; border: 1px solid rgba(255,255,255,0.06);">Secreta / Gold: <strong>+100 🪙</strong></div>
          </div>

          <h4 style="color: #ffcb05; margin: 12px 0 5px 0;">🃏 Mercado de Cartas Singulares (Singles)</h4>
          <p>Si buscas una carta específica para completar tu mazo o finalizar una colección y no quieres depender del azar de los sobres, puedes adquirirla directamente en el Mercado de Singles:</p>
          <ul style="margin-left: 20px; margin-top: 5px; display: flex; flex-direction: column; gap: 4px;">
            <li><strong>Común:</strong> 25 🪙 | <strong>Poco Común:</strong> 75 🪙 | <strong>Rara Regular:</strong> 200 🪙</li>
            <li><strong>Rara Holo:</strong> 450 🪙 | <strong>Ultra Rara / EX:</strong> 900 🪙 | <strong>Secreta / Especial:</strong> 1800 🪙</li>
            <li><em>Nota: Solo se pueden comprar cartas que aún no tengas desbloqueadas.</em></li>
          </ul>

          <h4 style="color: #ffcb05; margin: 12px 0 5px 0;">📋 Uso de Cartas y Editor de Mazos</h4>
          <p><strong>Desbloqueo Permanente:</strong> Una vez desbloqueada una carta, es tuya para siempre. Puedes incluirla en tantos mazos como desees sin necesidad de obtener múltiples copias.<br>
          En el Editor de Mazos, las cartas bloqueadas aparecen en gris con candado 🔒; al hacer clic sobre ellas puedes desbloquearlas inmediatamente con PokéCoins.</p>
        </div>

        <!-- Private Tab -->
        <div class="help-tab-panel" id="help-panel-private" style="display: none;">
          <h3 style="color: var(--color-primary); font-family: var(--font-display); font-size: 1rem; margin-bottom: 8px;">Salas Privadas (Desafiar a un Amigo)</h3>
          <p>Si quieres jugar directamente contra un amigo sin usar la cola pública, puedes usar las Salas Privadas:</p>
          <ol style="margin-left: 20px; margin-top: 5px; display: flex; flex-direction: column; gap: 6px;">
            <li><strong>Crear Sala:</strong> Presiona "Crear Sala Privada", selecciona el mazo que deseas usar e ingresa una contraseña (opcional). Esto generará un <strong>Código de Sala (Room ID)</strong>.</li>
            <li><strong>Compartir el Código:</strong> Pásale el Room ID y la contraseña a tu amigo.</li>
            <li><strong>Unirse a la Sala:</strong> Tu amigo debe presionar "Unirse a Sala", ingresar el Room ID, la contraseña (si tiene) y seleccionar su mazo. ¡El combate iniciará automáticamente!</li>
          </ol>
        </div>

        <!-- Rewards Tab -->
        <div class="help-tab-panel" id="help-panel-rewards" style="display: none;">
          <h3 style="color: var(--color-primary); font-family: var(--font-display); font-size: 1rem; margin-bottom: 8px;">Sistema de Colección y Recompensas Cosméticas</h3>
          <p>Gana partidas online en el modo Normal (casual) para desbloquear fantásticos cosméticos y personalizar tu perfil y tus mazos:</p>
          <ul style="margin-left: 20px; margin-top: 5px; display: flex; flex-direction: column; gap: 8px;">
            <li><strong>Avatares de Perfil:</strong> Un nuevo avatar Pokémon se desbloquea por cada <strong>3 victorias</strong> en Online Normal. ¡Puedes cambiarlos desde tu perfil en el menú!</li>
            <li><strong>Diseños de Cara de Moneda (Front):</strong> Se desbloquea un nuevo diseño cada <strong>3 victorias</strong> en Online Normal. Se configuran dentro del Editor de Mazos.</li>
            <li><strong>Reversos de Carta (Sleeves):</strong> Se desbloquea un nuevo reverso cada <strong>3 victorias</strong> en Online Normal. Se aplican por mazo en el Editor de Mazos.</li>
            <li><strong>Diseños de Caja de Mazo:</strong> Se desbloquea un nuevo diseño de caja de mazo cada <strong>10 victorias</strong> en Online Normal.</li>
            <li><strong>Diseños de Seca de Moneda (Back):</strong> Se desbloquea un nuevo reverso de moneda cada <strong>10 victorias</strong> en Online Normal.</li>
          </ul>
          <p style="margin-top: 10px; background: rgba(59,76,202,0.15); border-left: 3px solid var(--color-primary); padding: 8px; border-radius: 4px; font-size: 0.8rem;"><strong>Nota:</strong> Los mazos iniciales (Starter) son fijos y de solo lectura; para personalizar la moneda y el reverso, debes crear tu propio mazo personalizado.</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal 16b: Configuración del Jugador y Efectos de Rareza -->
  <div id="modal-settings" class="modal-overlay">
    <div class="modal-container medium settings-modal-container" style="max-height: 90vh; width: 720px; display: flex; flex-direction: column;">
      <button class="modal-close-btn">&times;</button>
      
      <div class="settings-modal-header" style="border-bottom: 1px solid var(--color-border); padding-bottom: 12px; margin-bottom: 5px;">
        <div style="display: flex; align-items: center; gap: 10px;">
          <span style="font-size: 1.6rem;">⚙️</span>
          <div>
            <h2 style="margin: 0; font-size: 1.4rem; font-family: var(--font-display); color: #ffcb05; text-shadow: 0 0 10px rgba(255,203,5,0.25);">Configuración del Entrenador</h2>
            <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: var(--color-text-muted);">Personaliza los efectos visuales de rareza, animaciones y opciones de la arena.</p>
          </div>
        </div>
      </div>

      <div class="settings-modal-body scrollable-mini" style="flex: 1; overflow-y: auto; padding: 10px 5px; display: flex; flex-direction: column; gap: 20px;">
        
        <!-- Section 1: Efectos de Rareza -->
        <div class="settings-card-group">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <div>
              <h3 style="margin: 0; font-size: 1.05rem; color: #fff; display: flex; align-items: center; gap: 8px;">
                <span>✨</span> Efectos Visuales de Rareza (Holográficos / Foil)
              </h3>
              <p style="margin: 4px 0 0 0; font-size: 0.8rem; color: var(--color-text-muted);">
                Activa o desactiva las animaciones holográficas, destellos arcoíris, dorados y auras de cartas por sección.
              </p>
            </div>
          </div>

          <!-- Quick Presets Bar -->
          <div class="settings-presets-bar" style="display: flex; gap: 10px; margin-bottom: 15px;">
            <button id="btn-preset-rarity-all" class="settings-preset-btn active" type="button">
              <span>🌟</span> Activar en Todo
            </button>
            <button id="btn-preset-rarity-none" class="settings-preset-btn" type="button">
              <span>🚫</span> Desactivar Todo (Ninguno)
            </button>
          </div>

          <!-- Granular Toggles Grid -->
          <div class="settings-toggles-list" style="display: flex; flex-direction: column; gap: 10px;">
            
            <!-- Toggle 1: Enciclopedia -->
            <div class="settings-row-item">
              <div class="settings-item-info">
                <div class="settings-item-title">
                  <span class="settings-icon">📖</span> Enciclopedia de Cartas
                </div>
                <div class="settings-item-desc">Muestra cartas holográficas y brillantes en la galería de cartas, expansiones y buscador general.</div>
              </div>
              <label class="settings-switch">
                <input type="checkbox" id="toggle-rarity-encyclopedia" checked>
                <span class="settings-slider"></span>
              </label>
            </div>

            <!-- Toggle 2: Editor de Mazos -->
            <div class="settings-row-item">
              <div class="settings-item-info">
                <div class="settings-item-title">
                  <span class="settings-icon">🎴</span> Editor de Mazos (Deck Builder)
                </div>
                <div class="settings-item-desc">Muestra efectos de brillo y reflejo en el catálogo y cartas del mazo en construcción.</div>
              </div>
              <label class="settings-switch">
                <input type="checkbox" id="toggle-rarity-deckbuilder" checked>
                <span class="settings-slider"></span>
              </label>
            </div>

            <!-- Toggle 3: Combate / Duelo -->
            <div class="settings-row-item">
              <div class="settings-item-info">
                <div class="settings-item-title">
                  <span class="settings-icon">⚔️</span> Combate y Tablero de Duelo
                </div>
                <div class="settings-item-desc">Muestra efectos holográficos en la mano, Pokémon activo, banca, pila de descarte y búsqueda en partidas.</div>
              </div>
              <label class="settings-switch">
                <input type="checkbox" id="toggle-rarity-combat" checked>
                <span class="settings-slider"></span>
              </label>
            </div>

            <!-- Toggle 4: Tienda y Apertura de Sobres -->
            <div class="settings-row-item">
              <div class="settings-item-info">
                <div class="settings-item-title">
                  <span class="settings-icon">🛒</span> Tienda Pokémon y Apertura de Sobres
                </div>
                <div class="settings-item-desc">Muestra brillos holográficos y reflejos al abrir sobres y en el mercado de cartas de la tienda.</div>
              </div>
              <label class="settings-switch">
                <input type="checkbox" id="toggle-rarity-shop" checked>
                <span class="settings-slider"></span>
              </label>
            </div>

          </div>

          <!-- Interactive Live Preview Box -->
          <div class="settings-live-preview-box" style="margin-top: 15px; padding: 14px; background: rgba(0,0,0,0.25); border: 1px solid var(--color-border); border-radius: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
              <span style="font-size: 0.85rem; font-weight: 600; color: var(--color-primary);">🔍 Previsualización en Vivo del Efecto de Carta:</span>
              <span id="preview-foil-status-badge" class="preview-badge active">✨ Efecto Activo</span>
            </div>

            <div style="display: flex; gap: 16px; align-items: center;">
              <!-- Mini interactive card demo -->
              <div id="settings-preview-card-container" class="settings-preview-card-container">
                <div id="settings-preview-card" class="settings-sample-card rarity-holo">
                  <img id="settings-preview-img" src="Sets/Base/charizard-base-set-bs-4.jpg" alt="Sample Card" onerror="this.onerror=null; this.src='https://images.pokemontcg.io/base1/4.png';">
                  <div id="settings-preview-foil" class="card-foil-overlay rarity-holo"></div>
                </div>
              </div>

              <!-- Rarity family pill selectors to test different shaders -->
              <div style="flex: 1; display: flex; flex-direction: column; gap: 8px;">
                <div style="font-size: 0.75rem; color: var(--color-text-muted);">Prueba cómo se ven los distintos shaders de rareza:</div>
                <div class="settings-rarity-pills" style="display: flex; flex-wrap: wrap; gap: 6px;">
                  <button type="button" class="rarity-pill active" data-rarity="rarity-holo" data-img="Sets/Base/charizard-base-set-bs-4.jpg" data-fallback="https://images.pokemontcg.io/base1/4.png">Holo Clásico</button>
                  <button type="button" class="rarity-pill" data-rarity="rarity-rainbow" data-img="Sets/Base/mewtwo-base-set-bs-10.jpg" data-fallback="https://images.pokemontcg.io/base1/10.png">Arcoíris</button>
                  <button type="button" class="rarity-pill" data-rarity="rarity-secret" data-img="Sets/Base/pikachu-base-set-bs-58.jpg" data-fallback="https://images.pokemontcg.io/base1/58.png">Dorada Secreta</button>
                  <button type="button" class="rarity-pill" data-rarity="rarity-shiny" data-img="Sets/Base/gyarados-base-set-bs-6.jpg" data-fallback="https://images.pokemontcg.io/base1/6.png">Shiny / Radiante</button>
                  <button type="button" class="rarity-pill" data-rarity="rarity-acespec" data-img="Sets/Base/blastoise-base-set-bs-2.jpg" data-fallback="https://images.pokemontcg.io/base1/2.png">ACE SPEC</button>
                  <button type="button" class="rarity-pill" data-rarity="rarity-prism" data-img="Sets/Base/venusaur-base-set-bs-15.jpg" data-fallback="https://images.pokemontcg.io/base1/15.png">Prism Star</button>
                  <button type="button" class="rarity-pill" data-rarity="rarity-illustration" data-img="Sets/Base/zapdos-base-set-bs-16.jpg" data-fallback="https://images.pokemontcg.io/base1/16.png">Ilustración Especial</button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 2: Gritos de Pokémon (Cries) -->
        <div class="settings-card-group" style="padding-top: 15px; border-top: 1px solid var(--color-border);">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <div>
              <h3 style="margin: 0; font-size: 1.05rem; color: #fff; display: flex; align-items: center; gap: 8px;">
                <span>🔊</span> Gritos de Pokémon (Cries)
              </h3>
              <p style="margin: 4px 0 0 0; font-size: 0.8rem; color: var(--color-text-muted);">
                Reproduce los gritos oficiales de cada Pokémon (1–1025 y formas alternas Mega/Regionales) al jugar, atacar, retirarse, debilitarse o explorar cartas.
              </p>
            </div>
          </div>

          <!-- Quick Presets Bar -->
          <div class="settings-presets-bar" style="display: flex; gap: 10px; margin-bottom: 12px;">
            <button id="btn-preset-cries-all" class="settings-preset-btn active" type="button">
              <span>🔊</span> Activar en Todo
            </button>
            <button id="btn-preset-cries-none" class="settings-preset-btn" type="button">
              <span>🔇</span> Silenciar Todo (Ninguno)
            </button>
          </div>

          <!-- Volume Control Row -->
          <div class="settings-row-item" style="margin-bottom: 10px;">
            <div class="settings-item-info">
              <div class="settings-item-title">
                <span class="settings-icon">🎚️</span> Volumen de Gritos
              </div>
              <div class="settings-item-desc">Ajusta el volumen general de los gritos Pokémon en toda la aplicación.</div>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; min-width: 170px;">
              <input type="range" id="range-cry-volume" min="0" max="100" step="5" value="60" style="flex: 1; accent-color: var(--color-primary); cursor: pointer;">
              <strong id="val-cry-volume" style="font-size: 0.85rem; min-width: 38px; text-align: right; color: var(--color-primary);">60%</strong>
            </div>
          </div>

          <!-- Granular Toggles List -->
          <div class="settings-toggles-list" style="display: flex; flex-direction: column; gap: 10px;">

            <!-- Combat Group (Master + Sub-toggles) -->
            <div class="settings-group-card">
              <div class="settings-row-item">
                <div class="settings-item-info">
                  <div class="settings-item-title">
                    <span class="settings-icon">⚔️</span> Combate y Tablero de Duelo (General)
                  </div>
                  <div class="settings-item-desc">Activa o desactiva todos los gritos en combates Vs I.A. y Online, o personaliza cada evento abajo.</div>
                </div>
                <label class="settings-switch">
                  <input type="checkbox" id="toggle-cry-combat" checked>
                  <span class="settings-slider"></span>
                </label>
              </div>
              <div id="cry-combat-subtoggles" class="settings-subtoggles-group">
                <div class="settings-subrow-item">
                  <div class="settings-item-info">
                    <div class="settings-subitem-title">🟢 Entrada a Juego (Activo / Banca) y Evolución</div>
                    <div class="settings-item-desc">Suena al colocar un Pokémon en Activo o Banca y al evolucionarlo.</div>
                  </div>
                  <label class="settings-switch compact">
                    <input type="checkbox" id="toggle-cry-combat-entry" checked>
                    <span class="settings-slider"></span>
                  </label>
                </div>
                <div class="settings-subrow-item">
                  <div class="settings-item-info">
                    <div class="settings-subitem-title">💥 Al Atacar</div>
                    <div class="settings-item-desc">Suena cuando un Pokémon ejecuta un ataque en combate.</div>
                  </div>
                  <label class="settings-switch compact">
                    <input type="checkbox" id="toggle-cry-combat-attack" checked>
                    <span class="settings-slider"></span>
                  </label>
                </div>
                <div class="settings-subrow-item">
                  <div class="settings-item-info">
                    <div class="settings-subitem-title">🔄 Al Retirarse / Promover al Activo</div>
                    <div class="settings-item-desc">Suena el Pokémon que ingresa al puesto Activo en retiradas, cambios o promociones.</div>
                  </div>
                  <label class="settings-switch compact">
                    <input type="checkbox" id="toggle-cry-combat-retreat" checked>
                    <span class="settings-slider"></span>
                  </label>
                </div>
                <div class="settings-subrow-item">
                  <div class="settings-item-info">
                    <div class="settings-subitem-title">💀 Al Quedar K.O. (Debilitado)</div>
                    <div class="settings-item-desc">Reproduce el grito con tono más grave y lento cuando un Pokémon cae debilitado.</div>
                  </div>
                  <label class="settings-switch compact">
                    <input type="checkbox" id="toggle-cry-combat-ko" checked>
                    <span class="settings-slider"></span>
                  </label>
                </div>
              </div>
            </div>

            <!-- Encyclopedia Toggle -->
            <div class="settings-row-item">
              <div class="settings-item-info">
                <div class="settings-item-title">
                  <span class="settings-icon">📖</span> Enciclopedia de Cartas
                </div>
                <div class="settings-item-desc">Reproduce el grito automáticamente al abrir el detalle de una carta Pokémon en la Enciclopedia.</div>
              </div>
              <label class="settings-switch">
                <input type="checkbox" id="toggle-cry-encyclopedia" checked>
                <span class="settings-slider"></span>
              </label>
            </div>

            <!-- Deck Builder Group (Master + Sub-toggles) -->
            <div class="settings-group-card">
              <div class="settings-row-item">
                <div class="settings-item-info">
                  <div class="settings-item-title">
                    <span class="settings-icon">🎴</span> Editor de Mazos (Deck Builder)
                  </div>
                  <div class="settings-item-desc">Controla los gritos al inspeccionar cartas y al agregar Pokémon a tus mazos.</div>
                </div>
                <label class="settings-switch">
                  <input type="checkbox" id="toggle-cry-deckbuilder" checked>
                  <span class="settings-slider"></span>
                </label>
              </div>
              <div id="cry-deckbuilder-subtoggles" class="settings-subtoggles-group">
                <div class="settings-subrow-item">
                  <div class="settings-item-info">
                    <div class="settings-subitem-title">🔍 Al Abrir Detalle de Carta</div>
                    <div class="settings-item-desc">Suena al hacer clic derecho / inspeccionar un Pokémon en el editor.</div>
                  </div>
                  <label class="settings-switch compact">
                    <input type="checkbox" id="toggle-cry-deckbuilder-inspect" checked>
                    <span class="settings-slider"></span>
                  </label>
                </div>
                <div class="settings-subrow-item">
                  <div class="settings-item-info">
                    <div class="settings-subitem-title">➕ Al Agregar Pokémon al Mazo</div>
                    <div class="settings-item-desc">Suena al añadir una carta Pokémon al mazo (con protección anti-spam en clics rápidos).</div>
                  </div>
                  <label class="settings-switch compact">
                    <input type="checkbox" id="toggle-cry-deckbuilder-add" checked>
                    <span class="settings-slider"></span>
                  </label>
                </div>
              </div>
            </div>

            <!-- Shop Group (Master + Sub-toggles) -->
            <div class="settings-group-card">
              <div class="settings-row-item">
                <div class="settings-item-info">
                  <div class="settings-item-title">
                    <span class="settings-icon">🛒</span> Tienda Pokémon y Apertura de Sobres
                  </div>
                  <div class="settings-item-desc">Controla los gritos al abrir sobres (cartas nuevas o raras) y al adquirir Singles.</div>
                </div>
                <label class="settings-switch">
                  <input type="checkbox" id="toggle-cry-shop" checked>
                  <span class="settings-slider"></span>
                </label>
              </div>
              <div id="cry-shop-subtoggles" class="settings-subtoggles-group">
                <div class="settings-subrow-item">
                  <div class="settings-item-info">
                    <div class="settings-subitem-title">📦 Apertura de Sobres (Nuevas / Raras)</div>
                    <div class="settings-item-desc">Suena al voltear un Pokémon nuevo en tu colección o de rareza Rara o superior.</div>
                  </div>
                  <label class="settings-switch compact">
                    <input type="checkbox" id="toggle-cry-shop-pack" checked>
                    <span class="settings-slider"></span>
                  </label>
                </div>
                <div class="settings-subrow-item">
                  <div class="settings-item-info">
                    <div class="settings-subitem-title">🪙 Compra de Carta Individual (Single)</div>
                    <div class="settings-item-desc">Suena al comprar y desbloquear un Pokémon desde el mercado de Singles.</div>
                  </div>
                  <label class="settings-switch compact">
                    <input type="checkbox" id="toggle-cry-shop-single" checked>
                    <span class="settings-slider"></span>
                  </label>
                </div>
              </div>
            </div>

          </div>

          <!-- Interactive Live Cry Preview Box -->
          <div class="settings-live-preview-box" style="margin-top: 15px; padding: 14px; background: rgba(0,0,0,0.25); border: 1px solid var(--color-border); border-radius: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
              <span style="font-size: 0.85rem; font-weight: 600; color: var(--color-primary);">🔊 Previsualización en Vivo de Gritos:</span>
              <span id="preview-cry-status-badge" class="preview-badge active">🔊 Gritos Activos (60%)</span>
            </div>

            <div style="display: flex; gap: 16px; align-items: center;">
              <!-- Mini interactive cry demo card -->
              <div id="settings-cry-preview-card-container" class="settings-preview-card-container" title="Haz clic para volver a reproducir el grito">
                <div id="settings-cry-preview-card" class="settings-sample-card settings-cry-sample-card">
                  <img id="settings-cry-preview-img" src="Sets/Base/pikachu-base-set-bs-58.jpg" alt="Cry Sample Card" onerror="this.onerror=null; this.src='https://images.pokemontcg.io/base1/58.png';">
                  <div class="cry-preview-play-hint">🔊</div>
                </div>
              </div>

              <!-- Example Cry pills -->
              <div style="flex: 1; display: flex; flex-direction: column; gap: 8px;">
                <div id="settings-cry-preview-caption" style="font-size: 0.75rem; color: var(--color-text-muted);">Haz clic en un ejemplo para probar el grito y el volumen actual:</div>
                <div class="settings-cry-pills" style="display: flex; flex-wrap: wrap; gap: 6px;">
                  <button type="button" class="rarity-pill cry-pill active" data-cry-id="25" data-cry-fallback="25" data-cry-label="Pikachu (#25)" data-img="Sets/Base/pikachu-base-set-bs-58.jpg" data-fallback="https://images.pokemontcg.io/base1/58.png">⚡ Pikachu (#25)</button>
                  <button type="button" class="rarity-pill cry-pill" data-cry-id="6" data-cry-fallback="6" data-cry-label="Charizard (#6)" data-img="Sets/Base/charizard-base-set-bs-4.jpg" data-fallback="https://images.pokemontcg.io/base1/4.png">🔥 Charizard (#6)</button>
                  <button type="button" class="rarity-pill cry-pill" data-cry-id="10034" data-cry-fallback="6" data-cry-label="Mega Charizard X (#10034)" data-img="https://images.pokemontcg.io/me2/13.png" data-fallback="Sets/Base/charizard-base-set-bs-4.jpg">🧬 Mega Charizard X</button>
                  <button type="button" class="rarity-pill cry-pill" data-cry-id="150" data-cry-fallback="150" data-cry-label="Mewtwo (#150)" data-img="Sets/Base/mewtwo-base-set-bs-10.jpg" data-fallback="https://images.pokemontcg.io/base1/10.png">👁️ Mewtwo (#150)</button>
                  <button type="button" class="rarity-pill cry-pill" data-cry-id="384" data-cry-fallback="384" data-cry-label="Rayquaza (#384)" data-img="https://images.pokemontcg.io/swsh7/110.png" data-fallback="https://images.pokemontcg.io/base1/6.png">🐉 Rayquaza (#384)</button>
                  <button type="button" class="rarity-pill cry-pill" data-cry-id="10103" data-cry-fallback="37" data-cry-label="Alolan Vulpix (#10103)" data-img="https://images.pokemontcg.io/sm2/21.png" data-fallback="Sets/Base/vulpix-base-set-bs-68.jpg">❄️ Alolan Vulpix</button>
                  <button type="button" class="rarity-pill cry-pill" data-cry-id="6" data-cry-fallback="6" data-cry-ko="true" data-cry-label="Charizard — Efecto K.O. (Debilitado)" data-img="Sets/Base/charizard-base-set-bs-4.jpg" data-fallback="https://images.pokemontcg.io/base1/4.png">💀 Efecto K.O.</button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 3: Opciones de Tablero y Rendimiento -->
        <div class="settings-card-group" style="padding-top: 15px; border-top: 1px solid var(--color-border);">
          <h3 style="margin: 0 0 10px 0; font-size: 1.05rem; color: #fff; display: flex; align-items: center; gap: 8px;">
            <span>🎮</span> Opciones de Partida y Rendimiento
          </h3>

          <div class="settings-toggles-list" style="display: flex; flex-direction: column; gap: 10px;">
            <!-- Battle Animations -->
            <div class="settings-row-item">
              <div class="settings-item-info">
                <div class="settings-item-title">
                  <span class="settings-icon">⚡</span> Animaciones de Ataque y Choque
                </div>
                <div class="settings-item-desc">Reproduce animaciones de impacto y destellos en los ataques durante los combates.</div>
              </div>
              <label class="settings-switch">
                <input type="checkbox" id="toggle-settings-battle-anims" checked>
                <span class="settings-slider"></span>
              </label>
            </div>

            <!-- Board Theme -->
            <div class="settings-row-item">
              <div class="settings-item-info">
                <div class="settings-item-title">
                  <span class="settings-icon">🎨</span> Estilo Visual del Tablero
                </div>
                <div class="settings-item-desc">Selecciona el diseño y acabados de la superficie de duelo.</div>
              </div>
              <select id="select-settings-board-theme" class="settings-select" style="min-width: 140px;">
                <option value="modern">Moderno Neón</option>
                <option value="trainer">Trainer Arena</option>
                <option value="classic">Tapete Clásico</option>
              </select>
            </div>
          </div>
        </div>

      </div>

      <!-- Footer Actions -->
      <div class="settings-modal-footer" style="border-top: 1px solid var(--color-border); padding-top: 12px; display: flex; justify-content: space-between; align-items: center;">
        <span id="settings-save-toast" style="font-size: 0.85rem; color: #4cd964; opacity: 0; transition: opacity 0.3s; font-weight: 600;">✓ Configuración guardada</span>
        <button id="btn-close-settings" class="menu-btn primary compact" style="min-width: 130px; height: 38px; font-weight: bold;">Guardar y Cerrar</button>
      </div>

    </div>
  </div>

  <!-- Modal 16B: Interactive Booster Pack Opening Simulator -->
  <div id="modal-pack-opening" class="modal-overlay pack-opening-modal-overlay">
    <div class="pack-opening-modal-container">
      <button class="modal-close-btn" id="btn-close-pack-modal">&times;</button>
      
      <!-- Step 1: Pack Presentation & Rip Stage -->
      <div id="pack-stage-wrapper" class="pack-stage-view active">
        <div class="pack-intro-header">
          <span class="pack-badge-pill">POKÉMON TCG EXPANSION</span>
          <h2 id="pack-set-name-title" class="pack-title">Pokémon Base Set</h2>
          <p id="pack-set-meta-subtitle" class="pack-subtitle">Sobre de 10 Cartas Coleccionables</p>
        </div>

        <div class="pack-3d-visual-container">
          <div id="pack-3d-box" class="pack-3d-wrapper">
            <div class="pack-foil-art">
              <div class="pack-art-header">
                <span class="pack-art-badge">ORIGINAL TCG</span>
              </div>
              <div class="pack-logo-wrapper">
                <img id="pack-set-logo-img" src="" alt="Set Logo" class="pack-art-logo">
              </div>
              <div class="pack-art-footer">
                <span id="pack-series-label">SERIES</span>
                <span class="pack-cards-count-label">10 CARTAS</span>
              </div>
              <div class="pack-foil-shimmer"></div>
              <div class="pack-rip-line" id="pack-rip-line">
                <span>✂️ TOCA PARA ABRIR</span>
              </div>
            </div>
          </div>
        </div>

        <div class="pack-opening-actions">
          <button id="btn-start-open-pack" class="menu-btn primary glow-anim" style="padding: 14px 36px; font-size: 1.1rem; height: 50px; font-weight: bold;">
            ✨ ¡Abrir Sobre!
          </button>
          <button id="btn-cancel-open-pack" class="menu-btn secondary compact" style="margin-top: 10px; width: auto; padding: 6px 18px;">
            Volver a la Tienda
          </button>
        </div>
      </div>

      <!-- Step 2: Interactive Card-by-Card Reveal Carousel -->
      <div id="pack-stage-reveal" class="pack-stage-view" style="display: none;">
        <div class="pack-reveal-header">
          <div class="pack-reveal-counter">
            Carta <span id="pack-reveal-current-num">1</span> de <span id="pack-reveal-total-num">10</span>
          </div>
          <button id="btn-reveal-all-cards" class="menu-btn secondary compact" style="font-size: 0.8rem; padding: 4px 14px; height: 32px;">
            ⚡ Revelar Todo
          </button>
        </div>

        <div class="pack-reveal-card-stage">
          <div id="pack-reveal-card-slot" class="pack-card-slot">
            <div id="pack-animated-card" class="pack-flipper">
              <div class="pack-card-back">
                <img src="Assets/pokemon_card_backside.png" alt="Card Back" onerror="this.onerror=null; this.src='Assets/pokemon_card_backside.png';">
              </div>
              <div class="pack-card-front" id="pack-current-card-front">
                <!-- Injected card image and foil shader -->
              </div>
            </div>
          </div>
        </div>

        <div class="pack-reveal-footer">
          <div id="pack-card-rarity-badge" class="pack-rarity-badge">Común</div>
          <button id="btn-next-pack-card" class="menu-btn primary" style="min-width: 180px; height: 44px; font-size: 1rem;">
            Siguiente Carta ➔
          </button>
        </div>
      </div>

      <!-- Step 3: Pack Summary Grid -->
      <div id="pack-stage-summary" class="pack-stage-view" style="display: none;">
        <div class="pack-summary-header">
          <h2 class="pack-summary-title">🎉 ¡Cartas Obtenidas!</h2>
          <p id="pack-summary-stats-text" class="pack-summary-subtitle">10 Cartas añadidas a tu colección</p>
        </div>

        <div class="pack-summary-grid scrollable-list" id="pack-summary-grid">
          <!-- Grid with all pulled cards, with NEW badges -->
        </div>

        <div class="pack-summary-actions">
          <button id="btn-open-another-pack" class="menu-btn primary" style="min-width: 180px; height: 44px; font-size: 0.95rem;">
            📦 Abrir Otro Sobre (100 🪙)
          </button>
          <button id="btn-finish-pack-opening" class="menu-btn secondary" style="min-width: 180px; height: 44px; font-size: 0.95rem;">
            🛒 Volver a la Tienda
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal 17: Anuncios y Promociones -->
  <div id="modal-announcement" class="modal-overlay">
    <div class="modal-container small text-centered" style="align-items: center; text-align: center;">
      <button class="modal-close-btn">&times;</button>
      <h2 id="announcement-title" style="font-family: var(--font-display); font-size: 1.8rem; font-weight: 800; color: #ffcb05; text-shadow: 0 0 10px rgba(255,203,5,0.3); margin-top: 10px;">¡FELICIDADES!</h2>
      <div id="announcement-image-container" style="margin: 15px 0;">
        <img id="announcement-img" src="" alt="Icon" style="max-height: 120px; filter: drop-shadow(0 0 10px rgba(255,255,255,0.2));">
      </div>
      <p id="announcement-message" style="font-size: 1.05rem; line-height: 1.5; font-weight: 600; color: #fff; margin: 10px 0 20px 0;"></p>
      <div class="modal-actions-centered">
        <button id="btn-close-announcement" class="menu-btn primary compact" style="padding: 10px 24px; font-weight: bold; min-width: 120px; height: 38px;">Aceptar</button>
      </div>
    </div>
  </div>

  <!-- Modal 18: Detailed Profile and Emblems -->
  <div id="modal-detailed-profile" class="modal-overlay">
    <div class="modal-container large profile-modal-container">
      <button class="modal-close-btn" id="btn-close-detailed-profile">&times;</button>
      
      <!-- Profile Header Block -->
      <div class="profile-header-card">
        <div class="profile-avatar-wrapper">
          <div class="profile-avatar-container-large" id="profile-avatar-edit-btn" title="Editar Foto de Perfil">
            <img id="profile-large-avatar" src="Assets/Icons/pikachu-.webp" alt="Avatar">
            <div class="avatar-edit-overlay-large">✏️</div>
          </div>
        </div>
        <div class="profile-user-details">
          <h2 id="profile-username-tag" class="profile-display-name">Entrenador #0000</h2>
          <div class="profile-title-selector-wrapper">
            <label for="profile-title-select">Título:</label>
            <select id="profile-title-select" class="profile-title-dropdown">
              <option value="Novato">Novato</option>
            </select>
          </div>
        </div>
        
        <!-- Featured Emblems Section -->
        <div class="profile-featured-emblems-box">
          <div class="featured-emblems-title">Emblemas Destacados</div>
          <div class="featured-emblems-slots">
            <div class="featured-emblem-slot" data-slot="1" title="Clic para equipar emblema destacado">
              <div class="slot-empty-icon">+</div>
              <img class="slot-emblem-img" style="display: none;" src="" alt="Emblema Destacado 1">
            </div>
            <div class="featured-emblem-slot" data-slot="2" title="Clic para equipar emblema destacado">
              <div class="slot-empty-icon">+</div>
              <img class="slot-emblem-img" style="display: none;" src="" alt="Emblema Destacado 2">
            </div>
            <div class="featured-emblem-slot" data-slot="3" title="Clic para equipar emblema destacado">
              <div class="slot-empty-icon">+</div>
              <img class="slot-emblem-img" style="display: none;" src="" alt="Emblema Destacado 3">
            </div>
          </div>
        </div>
      </div>
      
      <!-- Profile Body Block -->
      <div class="profile-body-layout">
        <!-- Left: Quick Stats Panel -->
        <div class="profile-stats-panel">
          <h3 class="panel-section-title">Estadísticas de la Arena</h3>
          <div class="profile-stats-grid">
            <div class="profile-stat-card">
              <div class="profile-stat-icon">🎮</div>
              <div class="profile-stat-info">
                <span class="profile-stat-val" id="profile-stat-casual-played">0</span>
                <span class="profile-stat-lbl">Partidas Casuales</span>
              </div>
            </div>
            <div class="profile-stat-card">
              <div class="profile-stat-icon">🏆</div>
              <div class="profile-stat-info">
                <span class="profile-stat-val" id="profile-stat-casual-wr">0% WR</span>
                <span class="profile-stat-lbl">Victorias Casuales (<span id="profile-stat-casual-won">0</span>)</span>
              </div>
            </div>
            <div class="profile-stat-card">
              <div class="profile-stat-icon">⚔️</div>
              <div class="profile-stat-info">
                <span class="profile-stat-val" id="profile-stat-ranked-played">0</span>
                <span class="profile-stat-lbl">Partidas Ranked</span>
              </div>
            </div>
            <div class="profile-stat-card">
              <div class="profile-stat-icon">🥇</div>
              <div class="profile-stat-info">
                <span class="profile-stat-val" id="profile-stat-ranked-wr">0% WR</span>
                <span class="profile-stat-lbl">Victorias Ranked (<span id="profile-stat-ranked-won">0</span>)</span>
              </div>
            </div>
            <div class="profile-stat-card">
              <div class="profile-stat-icon">⚡</div>
              <div class="profile-stat-info">
                <span class="profile-stat-val" id="profile-stat-max-damage">0</span>
                <span class="profile-stat-lbl">Daño Máximo Un Solo Turno</span>
              </div>
            </div>
            <div class="profile-stat-card">
              <div class="profile-stat-icon">🔥</div>
              <div class="profile-stat-info">
                <span class="profile-stat-val" id="profile-stat-max-streak">0</span>
                <span class="profile-stat-lbl">Mayor Racha (Casual/Ranked)</span>
              </div>
            </div>
            <div class="profile-stat-card full-width">
              <div class="profile-stat-icon">🃏</div>
              <div class="profile-stat-info">
                <span class="profile-stat-val" id="profile-stat-fav-deck" style="font-size: 0.9rem;">Ninguno</span>
                <span class="profile-stat-lbl">Mazo Más Utilizado</span>
              </div>
            </div>
          </div>
          <div class="profile-save-wrapper" style="margin-top: 8px; width: 100%; padding-bottom: 2px;">
            <button id="btn-save-profile-settings" class="menu-btn primary" style="width: 100%; height: 38px; font-weight: bold; margin-bottom: 2px;">Guardar Configuración</button>
          </div>
        </div>
        
        <!-- Right: Emblems Gallery Panel -->
        <div class="profile-emblems-panel">
          <div class="emblems-panel-header">
            <h3 class="panel-section-title" style="margin: 0;">Galería de Emblemas (<span id="unlocked-emblems-counter">0</span>/48)</h3>
            <div class="emblems-filter-bar">
              <button class="filter-tab active" data-filter="all">Todos</button>
              <button class="filter-tab" data-filter="unlocked">Logrados</button>
              <button class="filter-tab" data-filter="combate">Combate</button>
              <button class="filter-tab" data-filter="elemental">Mazos</button>
              <button class="filter-tab" data-filter="especial">Especiales</button>
            </div>
          </div>
          <div class="emblems-scroll-grid" id="profile-emblems-grid">
            <!-- Emblems populated dynamically -->
          </div>
        </div>
      </div>
      <!-- Tooltip Global de Emblemas (No Recortable) -->
      <div id="emblem-global-tooltip" class="emblem-tooltip" style="display: none; position: absolute; pointer-events: none; z-index: 2000; transition: none;"></div>
    </div>
  </div>

  <!-- Modal 19: Emblem Picker Dialog (for equipping slots) -->
  <div id="modal-emblem-picker" class="modal-overlay" style="z-index: 1050;">
    <div class="modal-container medium emblem-picker-container">
      <button class="modal-close-btn" id="btn-close-emblem-picker">&times;</button>
      <h2>Destacar un Emblema</h2>
      <p>Selecciona uno de tus emblemas obtenidos para mostrarlo en tu perfil público:</p>
      <div id="picker-emblems-grid" class="picker-emblems-layout">
        <!-- Unlocked emblems list populated dynamically -->
      </div>
      <div class="modal-actions-centered" style="margin-top: 15px;">
        <button id="btn-unequip-emblem" class="menu-btn secondary compact">Desequipar Ranura</button>
      </div>
    </div>
  </div>

  <!-- App scripts loaded as ES Modules -->
  <script type="module" src="js/app.js?v=<?php echo time(); ?>"></script>

</body>

</html>