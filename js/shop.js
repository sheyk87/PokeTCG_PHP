// js/shop.js
// Controlador de Tienda Pokémon, Mercado de Cartas Singulares y Simulador 3D de Apertura de Sobres (Pack Opening)

export class ShopController {
  constructor(db, appController) {
    this.db = db;
    this.appController = appController;
    this.currentEra = 'all';
    this.searchQuery = '';
    
    // Singles market state
    this.singlesSearch = '';
    this.singlesSet = 'all';
    this.singlesRarity = 'all';
    this.singlesOwned = 'unowned';
    this.singlesPage = 1;
    this.singlesPageSize = 24;

    // Pack opening simulation state
    this.currentPackOpening = null;
    this.currentCardIndex = 0;
    this.currentSetId = null;
    this.currentPackType = 'single';
  }

  init() {
    this.bindEvents();
    this.populateSinglesSetsDropdown();
  }

  bindEvents() {
    // 1. Pestañas de la Tienda (Sobres vs Singles)
    const btnTabPacks = document.getElementById('btn-shop-tab-packs');
    const btnTabSingles = document.getElementById('btn-shop-tab-singles');
    const contentPacks = document.getElementById('shop-tab-content-packs');
    const contentSingles = document.getElementById('shop-tab-content-singles');

    btnTabPacks?.addEventListener('click', () => {
      btnTabPacks.classList.add('active');
      btnTabSingles?.classList.remove('active');
      if (contentPacks) contentPacks.style.display = 'flex';
      if (contentSingles) contentSingles.style.display = 'none';
    });

    btnTabSingles?.addEventListener('click', () => {
      btnTabSingles.classList.add('active');
      btnTabPacks?.classList.remove('active');
      if (contentPacks) contentPacks.style.display = 'none';
      if (contentSingles) contentSingles.style.display = 'flex';
      this.renderSinglesMarket();
    });

    // 2. Filtros de Era para Sobres
    document.querySelectorAll('.shop-era-pill').forEach(pill => {
      pill.addEventListener('click', () => {
        document.querySelectorAll('.shop-era-pill').forEach(p => p.classList.remove('active'));
        pill.classList.add('active');
        this.currentEra = pill.getAttribute('data-era') || 'all';
        this.renderPacksCatalog();
      });
    });

    // 3. Buscador de Expansiones para Sobres
    const searchSetsInput = document.getElementById('search-shop-sets');
    searchSetsInput?.addEventListener('input', (e) => {
      this.searchQuery = e.target.value.trim().toLowerCase();
      this.renderPacksCatalog();
    });

    // 4. Filtros del Mercado de Singles
    document.getElementById('shop-singles-search')?.addEventListener('input', (e) => {
      this.singlesSearch = e.target.value.trim().toLowerCase();
      this.singlesPage = 1;
      this.renderSinglesMarket();
    });

    document.getElementById('shop-singles-set-select')?.addEventListener('change', (e) => {
      this.singlesSet = e.target.value;
      this.singlesPage = 1;
      this.renderSinglesMarket();
    });

    document.getElementById('shop-singles-rarity-select')?.addEventListener('change', (e) => {
      this.singlesRarity = e.target.value;
      this.singlesPage = 1;
      this.renderSinglesMarket();
    });

    document.getElementById('shop-singles-owned-select')?.addEventListener('change', (e) => {
      this.singlesOwned = e.target.value;
      this.singlesPage = 1;
      this.renderSinglesMarket();
    });

    // 5. Botones del Modal de Apertura de Sobres
    document.getElementById('btn-close-pack-modal')?.addEventListener('click', () => this.closePackModal());
    document.getElementById('btn-cancel-open-pack')?.addEventListener('click', () => this.closePackModal());
    document.getElementById('btn-start-open-pack')?.addEventListener('click', () => this.startCardReveal());
    document.getElementById('pack-rip-line')?.addEventListener('click', () => this.startCardReveal());
    document.getElementById('btn-next-pack-card')?.addEventListener('click', () => this.nextPackCard());
    document.getElementById('btn-reveal-all-cards')?.addEventListener('click', () => this.showPackSummary());
    document.getElementById('btn-finish-pack-opening')?.addEventListener('click', () => this.closePackModal());
    
    document.getElementById('btn-open-another-pack')?.addEventListener('click', async () => {
      const btnAnother = document.getElementById('btn-open-another-pack');
      if (btnAnother && btnAnother.disabled) return;
      if (this.currentSetId) {
        await this.buyPack(this.currentSetId, this.currentPackType);
      }
    });

    // Click en la carta animada para voltearla
    document.getElementById('pack-animated-card')?.addEventListener('click', () => {
      const cardFlipper = document.getElementById('pack-animated-card');
      if (cardFlipper && !cardFlipper.classList.contains('flipped')) {
        cardFlipper.classList.add('flipped');
        const currentCard = this.currentPackOpening?.allPulledCards?.[this.currentCardIndex];
        if (currentCard) {
          this.playCardRevealSound(currentCard);
        } else {
          this.playCardFlipSound();
        }
      }
    });
  }

  // Poblar dropdown de sets para el mercado de singles
  populateSinglesSetsDropdown() {
    const select = document.getElementById('shop-singles-set-select');
    if (!select || !this.db.sets) return;

    select.innerHTML = '<option value="all">Todas las Colecciones</option>';
    this.db.sets.forEach(s => {
      const opt = document.createElement('option');
      opt.value = s.id;
      opt.textContent = `${s.name} (${s.series || ''})`;
      select.appendChild(opt);
    });
  }

  // Abrir la pantalla de Tienda
  openShopScreen() {
    this.updateCoinsDisplay();
    this.renderPacksCatalog();
  }

  // Actualizar indicadores de monedas y tickets en toda la UI
  updateCoinsDisplay() {
    const coins = this.appController.userCoins || 0;
    const tickets = this.appController.userBoosterTickets || 0;
    
    const shopVal = document.getElementById('shop-user-coins-val');
    if (shopVal) shopVal.textContent = coins.toLocaleString();

    const menuVal = document.getElementById('menu-user-coins');
    if (menuVal) menuVal.textContent = coins.toLocaleString();

    const shopTicketsContainer = document.getElementById('shop-header-tickets-container');
    const shopTicketsVal = document.getElementById('shop-user-tickets-val');
    if (shopTicketsContainer && shopTicketsVal) {
      shopTicketsVal.textContent = tickets.toLocaleString();
      shopTicketsContainer.style.display = 'flex';
      if (tickets > 0) {
        shopTicketsContainer.classList.add('has-tickets');
      } else {
        shopTicketsContainer.classList.remove('has-tickets');
      }
    }

    const menuTicketsContainer = document.getElementById('menu-user-tickets-badge');
    const menuTicketsVal = document.getElementById('menu-user-tickets');
    if (menuTicketsContainer && menuTicketsVal) {
      menuTicketsVal.textContent = tickets.toLocaleString();
      menuTicketsContainer.style.display = tickets > 0 ? 'inline-flex' : 'none';
    }
  }

  // Renderizar catálogo de sobres filtrable por Era
  renderPacksCatalog() {
    const container = document.getElementById('shop-packs-grid');
    if (!container || !this.db.sets) return;

    const filteredSets = this.db.sets.filter(s => {
      // Filtro por búsqueda
      if (this.searchQuery) {
        const nameMatch = (s.name || '').toLowerCase().includes(this.searchQuery);
        const seriesMatch = (s.series || '').toLowerCase().includes(this.searchQuery);
        const idMatch = (s.id || '').toLowerCase().includes(this.searchQuery);
        if (!nameMatch && !seriesMatch && !idMatch) return false;
      }

      // Filtro por Era
      if (this.currentEra === 'all') return true;
      
      const series = (s.series || '').toLowerCase();
      const id = (s.id || '').toLowerCase();

      if (this.currentEra === 'me') return series.includes('mega evolution') || id.startsWith('me');
      if (this.currentEra === 'sv') return series.includes('scarlet') || series.includes('violet') || id.startsWith('sv');
      if (this.currentEra === 'swsh') return series.includes('sword') || series.includes('shield') || id.startsWith('swsh') || id.startsWith('cel');
      if (this.currentEra === 'sm') return series.includes('sun') || series.includes('moon') || id.startsWith('sm');
      if (this.currentEra === 'xy') return series.includes('xy') || series.includes('black') || series.includes('white') || id.startsWith('xy') || id.startsWith('bw');
      if (this.currentEra === 'dp') return series.includes('diamond') || series.includes('pearl') || series.includes('platinum') || series.includes('heartgold') || series.includes('ex') || id.startsWith('dp') || id.startsWith('hgss') || id.startsWith('ex');
      if (this.currentEra === 'base') return series.includes('base') || series.includes('gym') || series.includes('neo') || series.includes('e-card') || id.startsWith('base') || id.startsWith('gym') || id.startsWith('neo');

      return true;
    });

    if (filteredSets.length === 0) {
      container.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: var(--color-text-muted);">
          <div style="font-size: 2.5rem; margin-bottom: 10px;">📦</div>
          <h3>No se encontraron colecciones</h3>
          <p>Prueba con otros términos de búsqueda o selecciona otra categoría.</p>
        </div>
      `;
      return;
    }

    const tickets = this.appController.userBoosterTickets || 0;
    const userCol = this.appController.userCollection || new Set();

    container.innerHTML = filteredSets.map(set => {
      const logoUrl = set.images?.logo || 'Assets/Logos/pokemon_tcg_logo.png';
      const seriesName = set.series || 'Pokémon TCG';
      const totalCards = set.total || set.printedTotal || 100;

      // Calcular progreso de colección para este set
      let ownedCount = 0;
      const prefix1 = set.id + '-';
      const prefix2 = set.id + '_';
      userCol.forEach(cId => {
        if (cId.startsWith(prefix1) || cId.startsWith(prefix2)) {
          ownedCount++;
        }
      });
      const percent = totalCards > 0 ? Math.min(100, Math.round((ownedCount / totalCards) * 100)) : 0;
      const isCompleted = totalCards > 0 && (ownedCount >= totalCards || percent >= 100);

      let actionsHtml = '';
      if (isCompleted) {
        actionsHtml = `
          <div class="pack-completed-container">
            <div class="pack-completed-badge">
              <span>🏆 ¡Colección Completada (100%)!</span>
            </div>
            <p class="pack-completed-msg">Has obtenido todas las cartas de esta expansión.</p>
          </div>
        `;
      } else {
        const ticketRedeemHtml = tickets > 0 ? `
          <button class="btn-redeem-ticket-pack" data-set-id="${set.id}" title="Canjea 1 Ticket para abrir este sobre completamente gratis">
            <span>🎟️ ¡Abrir Gratis (1 🎟️)!</span>
          </button>
        ` : '';

        actionsHtml = `
          ${ticketRedeemHtml}
          <div style="display: flex; gap: 8px; width: 100%;">
            <button class="btn-buy-pack-single" data-set-id="${set.id}" data-type="single">
              <span>Sobre (1x)</span>
              <span class="btn-pack-price-tag">🪙 100</span>
            </button>
            <button class="btn-buy-pack-box" data-set-id="${set.id}" data-type="box">
              <span>Caja (10x)</span>
              <span class="btn-pack-price-tag">🪙 900</span>
            </button>
          </div>
        `;
      }

      return `
        <div class="pack-card-item ${isCompleted ? 'is-completed' : ''}" data-set-id="${set.id}">
          <div class="pack-card-header">
            <span class="pack-series-badge">${this.escapeHtml(seriesName)}</span>
            <span class="pack-total-cards">${totalCards} Cartas</span>
          </div>
          <div class="pack-card-visual">
            <img src="${this.escapeHtml(logoUrl)}" alt="${this.escapeHtml(set.name)}" loading="lazy" onerror="this.onerror=null; this.src='Assets/Logos/pokemon_tcg_logo.png';">
          </div>
          <div class="pack-card-info">
            <h3 title="${this.escapeHtml(set.name)}">${this.escapeHtml(set.name)}</h3>
            <p>10 cartas por sobre • 1 Rara garantizada</p>
            <div class="pack-collection-progress">
              <div class="pack-progress-bar-bg">
                <div class="pack-progress-bar-fill" style="width: ${percent}%;"></div>
              </div>
              <span class="pack-progress-text">Colección: <strong>${ownedCount}/${totalCards}</strong> (${percent}%)</span>
            </div>
          </div>
          <div class="pack-card-actions" style="flex-direction: column; gap: 6px;">
            ${actionsHtml}
          </div>
        </div>
      `;
    }).join('');

    // Eventos de canje con tickets
    container.querySelectorAll('.btn-redeem-ticket-pack').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        e.stopPropagation();
        const setId = btn.getAttribute('data-set-id');
        await this.buyPack(setId, 'single', 'ticket');
      });
    });

    // Eventos de compra de sobres con monedas
    container.querySelectorAll('.btn-buy-pack-single, .btn-buy-pack-box').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        e.stopPropagation();
        const setId = btn.getAttribute('data-set-id');
        const packType = btn.getAttribute('data-type');
        await this.buyPack(setId, packType, 'coins');
      });
    });
  }

  // Realizar la compra o canje de un sobre en el servidor
  async buyPack(setId, packType = 'single', paymentType = 'coins') {
    // Validar en frontend si el set ya está completado
    const setObj = this.db.sets?.find(s => s.id === setId);
    const totalCards = setObj?.total || setObj?.printedTotal || 0;
    let ownedCount = 0;
    const prefix1 = setId + '-';
    const prefix2 = setId + '_';
    const userCol = this.appController.userCollection || new Set();
    userCol.forEach(cId => {
      if (cId.startsWith(prefix1) || cId.startsWith(prefix2)) {
        ownedCount++;
      }
    });

    if (totalCards > 0 && (ownedCount >= totalCards || Math.round((ownedCount / totalCards) * 100) >= 100)) {
      await window.customAlert(
        'Colección Completada',
        `¡Ya has completado al 100% la colección "${setObj?.name || setId}" (${ownedCount}/${totalCards} cartas)!\n\nNo es necesario ni posible seguir comprando sobres de este set.`
      );
      return;
    }

    const cost = packType === 'box' ? 900 : 100;
    const currentCoins = this.appController.userCoins || 0;
    const currentTickets = this.appController.userBoosterTickets || 0;

    if (paymentType === 'ticket') {
      if (currentTickets < 1) {
        await window.customAlert('Sin Tickets', 'No tienes Tickets de Sobre Gratis disponibles.\n\n¡Gana más tickets subiendo de nivel y categoría en partidas Ranked!');
        return;
      }
    } else {
      if (currentCoins < cost) {
        await window.customAlert(
          'Saldo Insuficiente',
          `No tienes suficientes PokeCoins. Tienes ${currentCoins.toLocaleString()} 🪙 y necesitas ${cost.toLocaleString()} 🪙.\n\n¡Gana más monedas combatiendo en partidas Online Casual o Ranked!`
        );
        return;
      }
    }

    const token = localStorage.getItem('pkmn_session_token');
    if (!token) {
      await window.customAlert('Acceso Requerido', 'Debes iniciar sesión para abrir sobres.');
      return;
    }

    try {
      const overlay = document.getElementById('loading-overlay');
      if (overlay) {
        overlay.classList.add('active');
        const p = overlay.querySelector('p');
        if (p) p.textContent = 'Abriendo sobre y barajando cartas...';
      }

      const res = await fetch('./api/shop/buy-pack', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify({ setId, packType, paymentType })
      });

      if (overlay) overlay.classList.remove('active');

      const data = await res.json();
      if (!res.ok || !data.success) {
        await window.customAlert('Error en la Operación', data.error || 'No se pudo procesar la apertura del sobre.');
        return;
      }

      // Actualizar saldo de monedas, tickets y colección local
      this.appController.userCoins = data.coins;
      this.appController.userBoosterTickets = data.boosterTickets;
      this.updateCoinsDisplay();
      this.renderPacksCatalog();

      if (data.allPulledCards && Array.isArray(data.allPulledCards)) {
        data.allPulledCards.forEach(c => {
          this.appController.userCollection.add(c.id);
        });
      }

      // Iniciar experiencia visual de apertura
      this.currentSetId = setId;
      this.currentPackType = packType;
      this.startPackOpeningSimulation(data);

    } catch (err) {
      const overlay = document.getElementById('loading-overlay');
      if (overlay) overlay.classList.remove('active');
      console.error(err);
      await window.customAlert('Error de Red', 'Ocurrió un problema de conexión al abrir el sobre.');
    }
  }

  // Iniciar simulación de apertura interactiva
  startPackOpeningSimulation(data) {
    this.currentPackOpening = data;
    this.currentCardIndex = 0;

    const setObj = this.db.sets.find(s => s.id === data.setId) || { name: data.setId, series: 'Pokémon TCG' };
    const logoUrl = setObj.images?.logo || 'Assets/Logos/pokemon_tcg_logo.png';

    // Configurar presentación del sobre
    document.getElementById('pack-set-name-title').textContent = setObj.name;
    document.getElementById('pack-set-meta-subtitle').textContent = data.packType === 'box' 
      ? `Caja Especial de 10 Sobres (${data.allPulledCards.length} Cartas)` 
      : 'Sobre de 10 Cartas Coleccionables';
    
    document.getElementById('pack-set-logo-img').src = logoUrl;
    document.getElementById('pack-series-label').textContent = (setObj.series || 'TCG').toUpperCase();

    // Resetear botón de abrir otro sobre
    const btnAnother = document.getElementById('btn-open-another-pack');
    if (btnAnother) {
      btnAnother.disabled = false;
      btnAnother.classList.remove('completed-btn');
      btnAnother.style.opacity = '1';
      btnAnother.style.cursor = 'pointer';
      btnAnother.innerHTML = data.packType === 'box' ? '📦 Abrir Otra Caja (900 🪙)' : '📦 Abrir Otro Sobre (100 🪙)';
    }

    // Mostrar modal en Stage 1
    this.setPackStage('wrapper');
    const modal = document.getElementById('modal-pack-opening');
    if (modal) {
      modal.classList.add('active');
      modal.style.display = 'flex';
    }

    this.playPackAppearSound();
  }

  // Cambiar entre etapas del modal de apertura
  setPackStage(stage) {
    const stageWrapper = document.getElementById('pack-stage-wrapper');
    const stageReveal = document.getElementById('pack-stage-reveal');
    const stageSummary = document.getElementById('pack-stage-summary');

    if (stageWrapper) stageWrapper.style.display = stage === 'wrapper' ? 'flex' : 'none';
    if (stageReveal) stageReveal.style.display = stage === 'reveal' ? 'flex' : 'none';
    if (stageSummary) stageSummary.style.display = stage === 'summary' ? 'flex' : 'none';
  }

  // Pasar a la etapa de revelación de cartas
  startCardReveal() {
    this.setPackStage('reveal');
    this.currentCardIndex = 0;
    this.renderCurrentPackCard();
    this.playRipSound();
  }

  // Renderizar la carta actual del carrusel de revelación
  renderCurrentPackCard() {
    if (!this.currentPackOpening || !this.currentPackOpening.allPulledCards) return;
    const cards = this.currentPackOpening.allPulledCards;

    if (this.currentCardIndex >= cards.length) {
      this.showPackSummary();
      return;
    }

    const card = cards[this.currentCardIndex];
    document.getElementById('pack-reveal-current-num').textContent = this.currentCardIndex + 1;
    document.getElementById('pack-reveal-total-num').textContent = cards.length;

    // Resetear flip
    const cardFlipper = document.getElementById('pack-animated-card');
    if (cardFlipper) cardFlipper.classList.remove('flipped');

    // Inyectar HTML de la carta frontal
    const frontSlot = document.getElementById('pack-current-card-front');
    if (frontSlot) {
      const context = 'shop';
      frontSlot.innerHTML = this.db.getCardImgHtml(card, 'pack-reveal-card-img', context);
      if (card.isNew) {
        frontSlot.innerHTML += '<div class="card-new-badge">¡NUEVA!</div>';
      } else {
        const refVal = card.refundCoins !== undefined ? card.refundCoins : 1;
        frontSlot.innerHTML += `<div class="card-duplicate-badge">🔁 Repetida (+${refVal} 🪙)</div>`;
      }
    }

    // Badge de rareza
    const rarityBadge = document.getElementById('pack-card-rarity-badge');
    if (rarityBadge) {
      rarityBadge.textContent = card.rarity || 'Común';
      rarityBadge.style.borderColor = this.getRarityColor(card.rarity);
      rarityBadge.style.color = this.getRarityColor(card.rarity);
    }

    // Auto-volteo suave tras 250ms
    setTimeout(() => {
      if (cardFlipper && !cardFlipper.classList.contains('flipped')) {
        cardFlipper.classList.add('flipped');
        this.playCardRevealSound(card);
      }
    }, 250);
  }

  // Avanzar a la siguiente carta
  nextPackCard() {
    this.currentCardIndex++;
    this.renderCurrentPackCard();
  }

  // Mostrar pantalla de resumen con todas las cartas conseguidas
  showPackSummary() {
    this.setPackStage('summary');
    if (!this.currentPackOpening) return;

    const cards = this.currentPackOpening.allPulledCards || [];
    const container = document.getElementById('pack-summary-grid');
    const newCount = this.currentPackOpening.newCardsCount || 0;
    const totalRefund = this.currentPackOpening.totalRefundCoins || 0;

    // Verificar si la colección está completada
    const setId = this.currentSetId;
    const setObj = this.db.sets?.find(s => s.id === setId);
    const totalCards = setObj?.total || setObj?.printedTotal || 0;
    let ownedCount = 0;
    const prefix1 = setId + '-';
    const prefix2 = setId + '_';
    const userCol = this.appController.userCollection || new Set();
    userCol.forEach(cId => {
      if (cId.startsWith(prefix1) || cId.startsWith(prefix2)) {
        ownedCount++;
      }
    });

    const isCompleted = this.currentPackOpening.isSetCompleted || (totalCards > 0 && ownedCount >= totalCards);

    let summarySubtitle = `${cards.length} Cartas obtenidas • ${newCount} nuevas`;
    if (totalRefund > 0) {
      summarySubtitle += ` • ${cards.length - newCount} repetidas (Recicladas por +${totalRefund} 🪙)`;
    }
    if (isCompleted) {
      summarySubtitle += ` • 🏆 ¡COLECCIÓN 100% COMPLETADA!`;
    }
    document.getElementById('pack-summary-stats-text').textContent = summarySubtitle;

    const btnAnother = document.getElementById('btn-open-another-pack');
    if (btnAnother) {
      if (isCompleted) {
        btnAnother.disabled = true;
        btnAnother.innerHTML = '🏆 ¡Colección Completada al 100%! 🏆';
        btnAnother.classList.add('completed-btn');
        btnAnother.style.opacity = '0.7';
        btnAnother.style.cursor = 'not-allowed';
      } else {
        btnAnother.disabled = false;
        btnAnother.innerHTML = this.currentPackType === 'box' ? '📦 Abrir Otra Caja (900 🪙)' : '📦 Abrir Otro Sobre (100 🪙)';
        btnAnother.classList.remove('completed-btn');
        btnAnother.style.opacity = '1';
        btnAnother.style.cursor = 'pointer';
      }
    }

    if (container) {
      container.innerHTML = cards.map(c => {
        const imgSrc = this.db.getCardImage(c);
        const rarityClass = this.db.getRarityEffectClass(c, 'shop');
        const foilHtml = rarityClass ? `<div class="card-foil-overlay ${rarityClass}"></div>` : '';
        const badgeHtml = c.isNew 
          ? '<div class="card-new-badge">¡NUEVA!</div>' 
          : `<div class="card-duplicate-badge">+${c.refundCoins !== undefined ? c.refundCoins : 1} 🪙</div>`;

        return `
          <div class="pack-summary-card-tile" title="${this.escapeHtml(c.name)} (${c.rarity || 'Common'})${c.isNew ? ' - ¡Nueva!' : ' - Repetida (+ ' + (c.refundCoins !== undefined ? c.refundCoins : 1) + ' 🪙)'}">
            <div style="position: relative; width: 100%;">
              <img src="${imgSrc}" alt="${this.escapeHtml(c.name)}" loading="lazy" onerror="this.onerror=null; this.src='${c.images?.small || ''}';">
              ${foilHtml}
              ${badgeHtml}
            </div>
          </div>
        `;
      }).join('');
    }

    this.playFanfareSound();
  }

  // Cerrar el modal de apertura
  closePackModal() {
    const modal = document.getElementById('modal-pack-opening');
    if (modal) {
      modal.classList.remove('active');
      modal.style.display = 'none';
    }
    this.currentPackOpening = null;
    this.renderPacksCatalog();
  }

  // Renderizar el mercado de cartas singulares
  async renderSinglesMarket() {
    const container = document.getElementById('shop-singles-grid');
    if (!container) return;

    container.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: var(--color-text-muted);">Cargando cartas del mercado...</div>';

    let pool = [];
    if (this.singlesSet !== 'all') {
      pool = await this.db.loadSetCards(this.singlesSet);
    } else {
      pool = this.db.getAllLoadedCards();
      if (pool.length === 0) {
        pool = await this.db.loadSetCards('base1');
      }
    }

    // Filtrado
    const userOwned = this.appController.userCollection || new Set();

    let filtered = pool.filter(c => {
      if (this.singlesSearch) {
        const nameMatch = (c.name || '').toLowerCase().includes(this.singlesSearch);
        if (!nameMatch) return false;
      }

      if (this.singlesRarity !== 'all') {
        if (this.getCardRarityTier(c.rarity) !== this.singlesRarity) return false;
      }

      const isOwned = userOwned.has(c.id);
      if (this.singlesOwned === 'unowned' && isOwned) return false;
      if (this.singlesOwned === 'owned' && !isOwned) return false;

      return true;
    });

    if (filtered.length === 0) {
      container.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: var(--color-text-muted);">
          <div style="font-size: 2.5rem; margin-bottom: 10px;">🃏</div>
          <h3>No se encontraron cartas en el mercado</h3>
          <p>Prueba ajustando los filtros de colección, rareza o búsqueda.</p>
        </div>
      `;
      return;
    }

    // Paginación
    const totalPages = Math.ceil(filtered.length / this.singlesPageSize);
    if (this.singlesPage > totalPages) this.singlesPage = 1;
    const startIdx = (this.singlesPage - 1) * this.singlesPageSize;
    const pageCards = filtered.slice(startIdx, startIdx + this.singlesPageSize);

    container.innerHTML = pageCards.map(c => {
      const isOwned = userOwned.has(c.id);
      const price = this.getCardPrice(c.rarity);
      const imgSrc = this.db.getCardImage(c);
      const rarityClass = this.db.getRarityEffectClass(c, 'shop');
      const foilHtml = rarityClass ? `<div class="card-foil-overlay ${rarityClass}"></div>` : '';

      return `
        <div class="shop-single-card-tile" data-card-id="${c.id}">
          <div class="card-image-wrap">
            <img src="${imgSrc}" alt="${this.escapeHtml(c.name)}" loading="lazy" onerror="this.onerror=null; this.src='${c.images?.small || ''}';">
            ${foilHtml}
            ${isOwned ? '<span class="single-card-owned-badge">✓ En Colección</span>' : ''}
          </div>
          <div style="text-align: center; width: 100%;">
            <div style="font-weight: 700; font-size: 0.85rem; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${this.escapeHtml(c.name)}</div>
            <div style="font-size: 0.75rem; color: var(--color-text-muted);">${this.escapeHtml(c.rarity || 'Common')}</div>
          </div>
          ${isOwned 
            ? '<button class="btn-buy-single-card owned" disabled>Desbloqueada</button>'
            : `<button class="btn-buy-single-card btn-action-buy-single" data-card-id="${c.id}" data-set-id="${c.setId || 'base1'}" data-rarity="${c.rarity || 'Common'}" data-price="${price}">
                <span>Comprar</span> <span>🪙 ${price}</span>
               </button>`
          }
        </div>
      `;
    }).join('');

    // Eventos de compra directa
    container.querySelectorAll('.btn-action-buy-single').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        e.stopPropagation();
        const cardId = btn.getAttribute('data-card-id');
        const setId = btn.getAttribute('data-set-id');
        const rarity = btn.getAttribute('data-rarity');
        const price = parseInt(btn.getAttribute('data-price') || '25');
        await this.buySingleCard(cardId, setId, rarity, price);
      });
    });

    // Paginación
    this.renderSinglesPagination(totalPages);
  }

  renderSinglesPagination(totalPages) {
    const pagContainer = document.getElementById('shop-singles-pagination');
    if (!pagContainer) return;

    if (totalPages <= 1) {
      pagContainer.innerHTML = '';
      return;
    }

    pagContainer.innerHTML = `
      <div style="display: flex; gap: 8px; justify-content: center; align-items: center; margin-top: 15px;">
        <button class="menu-btn secondary compact" id="btn-singles-prev-page" ${this.singlesPage === 1 ? 'disabled' : ''}>◀ Anterior</button>
        <span style="font-size: 0.85rem; color: var(--color-text-muted);">Página ${this.singlesPage} de ${totalPages}</span>
        <button class="menu-btn secondary compact" id="btn-singles-next-page" ${this.singlesPage === totalPages ? 'disabled' : ''}>Siguiente ▶</button>
      </div>
    `;

    document.getElementById('btn-singles-prev-page')?.addEventListener('click', () => {
      if (this.singlesPage > 1) {
        this.singlesPage--;
        this.renderSinglesMarket();
      }
    });

    document.getElementById('btn-singles-next-page')?.addEventListener('click', () => {
      if (this.singlesPage < totalPages) {
        this.singlesPage++;
        this.renderSinglesMarket();
      }
    });
  }

  // Comprar una carta individual
  async buySingleCard(cardId, setId, rarity, price) {
    const currentCoins = this.appController.userCoins || 0;
    if (currentCoins < price) {
      await window.customAlert(
        'Saldo Insuficiente',
        `No tienes suficientes PokeCoins. Tienes ${currentCoins.toLocaleString()} 🪙 y necesitas ${price.toLocaleString()} 🪙.`
      );
      return;
    }

    const token = localStorage.getItem('pkmn_session_token');
    if (!token) {
      await window.customAlert('Acceso Requerido', 'Debes iniciar sesión para comprar cartas.');
      return;
    }

    const confirmed = await window.customConfirm(
      'Confirmar Compra',
      `¿Deseas desbloquear la carta ${cardId} por ${price} 🪙 PokeCoins?`
    );
    if (!confirmed) return;

    try {
      const res = await fetch('./api/shop/buy-single', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify({ cardId, setId, rarity })
      });

      const data = await res.json();
      if (!res.ok || !data.success) {
        await window.customAlert('Error en la Compra', data.error || 'No se pudo adquirir la carta.');
        return;
      }

      // Actualizar estado local
      this.appController.userCoins = data.coins;
      this.appController.userCollection.add(cardId);
      this.updateCoinsDisplay();

      // Reproducir grito del Pokémon comprado si está activado en Configuración
      const purchasedCard = this.db.getCardById(cardId);
      if (purchasedCard && purchasedCard.supertype === 'Pokémon' && window.cryManager) {
        window.cryManager.playForCard(purchasedCard, 'shopSingle');
      }

      // Refrescar mercado y vistas activas
      this.renderSinglesMarket();
      if (window.deckBuilder && typeof window.deckBuilder.renderCatalogGrid === 'function') {
        window.deckBuilder.renderCatalogGrid();
      }
      if (window.encyclopedia && typeof window.encyclopedia.renderCardsGrid === 'function') {
        window.encyclopedia.renderCardsGrid();
      }

      await window.customAlert('¡Carta Desbloqueada!', `Has adquirido ${cardId} exitosamente. ¡Ya puedes usarla en todos tus mazos!`);

    } catch (err) {
      console.error(err);
      await window.customAlert('Error de Red', 'Error al procesar la compra de la carta.');
    }
  }

  // Clasificación canónica de rareza sincronizada con api/shop.php
  getCardRarityTier(rarity) {
    const r = (rarity || '').toLowerCase().trim();
    if (
      r.includes('secret') || r.includes('hyper') || r.includes('special illustration') ||
      r.includes('illustration rare') || r.includes('crown') || r.includes('gold') ||
      r.includes('futuristic') || r.includes('black white') || r.includes('mega_attack')
    ) return 'secret';
    if (
      r.includes('ultra') || r.includes('double') || r.includes('ace spec') ||
      r.includes('radiant') || r.includes('promo')
    ) return 'ultra';
    if (
      r.includes('holo') || r.includes('prism') || r.includes('shiny') ||
      r.includes('pikachu') || r.includes('amazing') || r.includes('legend') ||
      r.includes('prime') || r.includes('break') || r.includes('classic collection')
    ) return 'holo';
    if (r.includes('rare')) return 'rare';
    if (r.includes('uncommon')) return 'uncommon';
    return 'common';
  }

  // Precios según rareza
  getCardPrice(rarity) {
    const prices = { secret: 1800, ultra: 900, holo: 450, rare: 200, uncommon: 75, common: 25 };
    return prices[this.getCardRarityTier(rarity)] || 25;
  }

  getRarityColor(rarity) {
    const colors = { secret: '#ffd700', ultra: '#ff3b30', holo: '#00c7ff', rare: '#af52de', uncommon: '#34c759', common: '#8e8e93' };
    return colors[this.getCardRarityTier(rarity)] || '#8e8e93';
  }

  // Efectos de sonido sintéticos/web audio para una experiencia emocionante
  playPackAppearSound() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(220, ctx.currentTime);
      osc.frequency.exponentialRampToValueAtTime(440, ctx.currentTime + 0.3);
      gain.gain.setValueAtTime(0.1, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.3);
    } catch (e) {}
  }

  playRipSound() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'triangle';
      osc.frequency.setValueAtTime(520, ctx.currentTime);
      osc.frequency.exponentialRampToValueAtTime(120, ctx.currentTime + 0.25);
      gain.gain.setValueAtTime(0.15, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.25);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.25);
    } catch (e) {}
  }

  playCardFlipSound() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(300, ctx.currentTime);
      osc.frequency.exponentialRampToValueAtTime(600, ctx.currentTime + 0.12);
      gain.gain.setValueAtTime(0.12, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.12);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.12);
    } catch (e) {}
  }

  playCardRevealSound(card) {
    const tier = this.getCardRarityTier(card.rarity);
    if (tier === 'secret' || tier === 'ultra' || tier === 'holo') {
      this.playFanfareSound();
    } else {
      this.playCardFlipSound();
    }

    // En apertura de sobres, reproducir el grito solo en Pokémon nuevos o de rareza Rara o superior
    if (card && card.supertype === 'Pokémon' && window.cryManager) {
      const isRareOrHigher = tier === 'rare' || tier === 'holo' || tier === 'ultra' || tier === 'secret';
      if (card.isNew || isRareOrHigher) {
        window.cryManager.playForCard(card, 'shopPack', { interrupt: false });
      }
    }
  }

  playFanfareSound() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const notes = [523.25, 659.25, 783.99, 1046.50]; // C5, E5, G5, C6
      notes.forEach((freq, i) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(freq, ctx.currentTime + (i * 0.08));
        gain.gain.setValueAtTime(0.15, ctx.currentTime + (i * 0.08));
        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + (i * 0.08) + 0.35);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(ctx.currentTime + (i * 0.08));
        osc.stop(ctx.currentTime + (i * 0.08) + 0.35);
      });
    } catch (e) {}
  }

  escapeHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }
}
