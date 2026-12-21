// js/app.js

import { CardDatabase } from './database.js';
import { Encyclopedia } from './encyclopedia.js';
import { DeckBuilder } from './deckbuilder.js';
import { Duel } from './duel.js';
import { BattlefieldEditor } from './battlefieldEditor.js';
import { OnlineDuel } from './onlineDuel.js';
import { ShopController } from './shop.js';
import { CryManager } from './cryManager.js';

// Define custom alert/confirm modals globally
window.customAlert = function(title, message) {
  return new Promise((resolve) => {
    const modal = document.getElementById('modal-alert');
    const titleEl = document.getElementById('alert-title');
    const msgEl = document.getElementById('alert-message');
    const okBtn = document.getElementById('btn-alert-ok');
    const closeBtn = modal?.querySelector('.modal-close-btn');

    if (!modal || !titleEl || !msgEl || !okBtn) {
      alert(message);
      resolve();
      return;
    }

    titleEl.textContent = title;
    msgEl.textContent = message;

    const cleanup = () => {
      modal.classList.remove('active');
      okBtn.removeEventListener('click', onOk);
      closeBtn?.removeEventListener('click', onOk);
      modal.removeEventListener('click', onOverlayClick);
    };

    const onOk = () => {
      cleanup();
      resolve();
    };

    const onOverlayClick = (e) => {
      if (e.target === modal) {
        onOk();
      }
    };

    okBtn.addEventListener('click', onOk);
    closeBtn?.addEventListener('click', onOk);
    modal.addEventListener('click', onOverlayClick);

    modal.classList.add('active');
  });
};

window.customConfirm = function(title, message) {
  return new Promise((resolve) => {
    const modal = document.getElementById('modal-confirm');
    const titleEl = document.getElementById('confirm-title');
    const msgEl = document.getElementById('confirm-message');
    const okBtn = document.getElementById('btn-confirm-ok');
    const cancelBtn = document.getElementById('btn-confirm-cancel');

    if (!modal || !titleEl || !msgEl || !okBtn || !cancelBtn) {
      const res = confirm(message);
      resolve(res);
      return;
    }

    titleEl.textContent = title;
    msgEl.textContent = message;

    const cleanup = () => {
      modal.classList.remove('active');
      okBtn.removeEventListener('click', onOk);
      cancelBtn.removeEventListener('click', onCancel);
    };

    const onOk = () => {
      cleanup();
      resolve(true);
    };

    const onCancel = () => {
      cleanup();
      resolve(false);
    };

    okBtn.addEventListener('click', onOk);
    cancelBtn.addEventListener('click', onCancel);

    modal.classList.add('active');
  });
};

class SettingsManager {
  constructor(appController) {
    this.app = appController;
    this.settings = {
      rarity: {
        encyclopedia: true,
        deckbuilder: true,
        combat: true,
        shop: true
      },
      cries: {
        volume: 0.6,
        combat: true,
        combatEntry: true,
        combatAttack: true,
        combatRetreat: true,
        combatKO: true,
        encyclopedia: true,
        deckbuilder: true,
        deckbuilderInspect: true,
        deckbuilderAdd: true,
        shop: true,
        shopPack: true,
        shopSingle: true
      },
      battleAnimations: true,
      boardTheme: 'modern'
    };
    this.selectedPreviewRarity = 'rarity-holo';
    this.selectedCryPreview = { id: 25, fallbackId: 25, ko: false, label: 'Pikachu (#25)' };
    this.toastTimeout = null;
    this.loadSettings();
  }

  loadSettings() {
    try {
      const savedStr = localStorage.getItem('pkmn_player_settings');
      if (savedStr) {
        const parsed = JSON.parse(savedStr);
        if (parsed && typeof parsed === 'object') {
          if (parsed.rarity && typeof parsed.rarity === 'object') {
            this.settings.rarity.encyclopedia = parsed.rarity.encyclopedia !== false;
            this.settings.rarity.deckbuilder = parsed.rarity.deckbuilder !== false;
            this.settings.rarity.combat = parsed.rarity.combat !== false;
            this.settings.rarity.shop = parsed.rarity.shop !== false;
          }
          if (parsed.cries && typeof parsed.cries === 'object') {
            const c = parsed.cries;
            if (typeof c.volume === 'number' && Number.isFinite(c.volume)) {
              this.settings.cries.volume = Math.max(0, Math.min(1, c.volume));
            }
            this.settings.cries.combat = c.combat !== false;
            this.settings.cries.combatEntry = c.combatEntry !== false;
            this.settings.cries.combatAttack = c.combatAttack !== false;
            this.settings.cries.combatRetreat = c.combatRetreat !== false;
            this.settings.cries.combatKO = c.combatKO !== false;
            this.settings.cries.encyclopedia = c.encyclopedia !== false;
            this.settings.cries.deckbuilder = c.deckbuilder !== false;
            this.settings.cries.deckbuilderInspect = c.deckbuilderInspect !== false;
            this.settings.cries.deckbuilderAdd = c.deckbuilderAdd !== false;
            this.settings.cries.shop = c.shop !== false;
            this.settings.cries.shopPack = c.shopPack !== false;
            this.settings.cries.shopSingle = c.shopSingle !== false;
          }
          if (typeof parsed.battleAnimations === 'boolean') {
            this.settings.battleAnimations = parsed.battleAnimations;
          }
          if (typeof parsed.boardTheme === 'string' && ['modern', 'trainer', 'classic'].includes(parsed.boardTheme)) {
            this.settings.boardTheme = parsed.boardTheme;
          }
        }
      } else {
        // Fallback checks from existing standalone keys if present
        const savedAnims = localStorage.getItem('pkmn_tcg_battle_anims');
        if (savedAnims !== null) {
          this.settings.battleAnimations = savedAnims !== 'false';
        }
        const savedTheme = localStorage.getItem('pkmn_tcg_board_theme');
        if (savedTheme && ['modern', 'trainer', 'classic'].includes(savedTheme)) {
          this.settings.boardTheme = savedTheme;
        }
      }
    } catch (e) {
      console.warn('[SettingsManager] Error reading settings from localStorage:', e);
    }
    this.applySettings(false);
  }

  saveSettings() {
    try {
      localStorage.setItem('pkmn_player_settings', JSON.stringify(this.settings));
      localStorage.setItem('pkmn_tcg_battle_anims', this.settings.battleAnimations);
      localStorage.setItem('pkmn_tcg_board_theme', this.settings.boardTheme);
    } catch (e) {
      console.warn('[SettingsManager] Error saving settings to localStorage:', e);
    }
  }

  isRarityEnabled(context) {
    if (!context) return true;
    if (context === 'encyclopedia') return !!this.settings.rarity.encyclopedia;
    if (context === 'deckbuilder') return !!this.settings.rarity.deckbuilder;
    if (context === 'combat') return !!this.settings.rarity.combat;
    if (context === 'shop') return !!this.settings.rarity.shop;
    return true;
  }

  getCryVolume() {
    return typeof this.settings.cries?.volume === 'number' ? this.settings.cries.volume : 0.6;
  }

  isCryEnabled(triggerKey) {
    const c = this.settings.cries;
    if (!c || this.getCryVolume() <= 0) return false;
    switch (triggerKey) {
      case 'combat': return !!c.combat;
      case 'combatEntry': return !!c.combat && !!c.combatEntry;
      case 'combatAttack': return !!c.combat && !!c.combatAttack;
      case 'combatRetreat': return !!c.combat && !!c.combatRetreat;
      case 'combatKO': return !!c.combat && !!c.combatKO;
      case 'encyclopedia': return !!c.encyclopedia;
      case 'deckbuilder': return !!c.deckbuilder;
      case 'deckbuilderInspect': return !!c.deckbuilder && !!c.deckbuilderInspect;
      case 'deckbuilderAdd': return !!c.deckbuilder && !!c.deckbuilderAdd;
      case 'shop': return !!c.shop;
      case 'shopPack': return !!c.shop && !!c.shopPack;
      case 'shopSingle': return !!c.shop && !!c.shopSingle;
      default: return true;
    }
  }

  setCriesPreset(preset) {
    const enable = (preset === 'all');
    const c = this.settings.cries;
    c.combat = enable;
    c.combatEntry = enable;
    c.combatAttack = enable;
    c.combatRetreat = enable;
    c.combatKO = enable;
    c.encyclopedia = enable;
    c.deckbuilder = enable;
    c.deckbuilderInspect = enable;
    c.deckbuilderAdd = enable;
    c.shop = enable;
    c.shopPack = enable;
    c.shopSingle = enable;
    if (enable && c.volume <= 0) {
      c.volume = 0.6;
    }
    this.syncModalInputs();
    this.applySettings(true);
  }

  applySettings(notify = true) {
    const r = this.settings.rarity;
    document.body.classList.toggle('foil-disabled-encyclopedia', !r.encyclopedia);
    document.body.classList.toggle('foil-disabled-deckbuilder', !r.deckbuilder);
    document.body.classList.toggle('foil-disabled-combat', !r.combat);
    document.body.classList.toggle('foil-disabled-shop', !r.shop);
    document.body.classList.toggle('foil-disabled-all', !r.encyclopedia && !r.deckbuilder && !r.combat && !r.shop);

    // Sync Duel instance
    if (this.app?.duel) {
      this.app.duel.battleAnimationsEnabled = this.settings.battleAnimations;
      if (this.app.duel.boardTheme !== this.settings.boardTheme) {
        this.app.duel.setBoardTheme(this.settings.boardTheme);
      }
    }

    this.updatePreviewCard();
    this.updateCryPreviewUI();
    this.saveSettings();

    if (notify) {
      const toast = document.getElementById('settings-save-toast');
      if (toast) {
        toast.style.opacity = '1';
        clearTimeout(this.toastTimeout);
        this.toastTimeout = setTimeout(() => {
          toast.style.opacity = '0';
        }, 2200);
      }
    }
  }

  setRarityPreset(preset) {
    const enable = (preset === 'all');
    this.settings.rarity.encyclopedia = enable;
    this.settings.rarity.deckbuilder = enable;
    this.settings.rarity.combat = enable;
    this.settings.rarity.shop = enable;
    this.syncModalInputs();
    this.applySettings(true);
  }

  syncModalInputs() {
    const chkEnc = document.getElementById('toggle-rarity-encyclopedia');
    const chkDeck = document.getElementById('toggle-rarity-deckbuilder');
    const chkCombat = document.getElementById('toggle-rarity-combat');
    const chkShop = document.getElementById('toggle-rarity-shop');
    const chkAnims = document.getElementById('toggle-settings-battle-anims');
    const selTheme = document.getElementById('select-settings-board-theme');
    const btnAll = document.getElementById('btn-preset-rarity-all');
    const btnNone = document.getElementById('btn-preset-rarity-none');

    if (chkEnc) chkEnc.checked = !!this.settings.rarity.encyclopedia;
    if (chkDeck) chkDeck.checked = !!this.settings.rarity.deckbuilder;
    if (chkCombat) chkCombat.checked = !!this.settings.rarity.combat;
    if (chkShop) chkShop.checked = !!this.settings.rarity.shop;
    if (chkAnims) chkAnims.checked = !!this.settings.battleAnimations;
    if (selTheme) selTheme.value = this.settings.boardTheme || 'modern';

    const allOn = this.settings.rarity.encyclopedia && this.settings.rarity.deckbuilder && this.settings.rarity.combat && this.settings.rarity.shop;
    const allOff = !this.settings.rarity.encyclopedia && !this.settings.rarity.deckbuilder && !this.settings.rarity.combat && !this.settings.rarity.shop;

    if (btnAll) btnAll.classList.toggle('active', allOn);
    if (btnNone) btnNone.classList.toggle('active', allOff);

    // Sync Cries controls
    const c = this.settings.cries;
    const setChk = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.checked = !!val;
    };
    setChk('toggle-cry-combat', c.combat);
    setChk('toggle-cry-combat-entry', c.combatEntry);
    setChk('toggle-cry-combat-attack', c.combatAttack);
    setChk('toggle-cry-combat-retreat', c.combatRetreat);
    setChk('toggle-cry-combat-ko', c.combatKO);
    setChk('toggle-cry-encyclopedia', c.encyclopedia);
    setChk('toggle-cry-deckbuilder', c.deckbuilder);
    setChk('toggle-cry-deckbuilder-inspect', c.deckbuilderInspect);
    setChk('toggle-cry-deckbuilder-add', c.deckbuilderAdd);
    setChk('toggle-cry-shop', c.shop);
    setChk('toggle-cry-shop-pack', c.shopPack);
    setChk('toggle-cry-shop-single', c.shopSingle);

    document.getElementById('cry-combat-subtoggles')?.classList.toggle('is-disabled', !c.combat);
    document.getElementById('cry-deckbuilder-subtoggles')?.classList.toggle('is-disabled', !c.deckbuilder);
    document.getElementById('cry-shop-subtoggles')?.classList.toggle('is-disabled', !c.shop);

    const volPct = Math.round(this.getCryVolume() * 100);
    const volRange = document.getElementById('range-cry-volume');
    const volVal = document.getElementById('val-cry-volume');
    if (volRange) volRange.value = String(volPct);
    if (volVal) volVal.textContent = `${volPct}%`;

    const criesAllOn = c.combat && c.combatEntry && c.combatAttack && c.combatRetreat && c.combatKO &&
      c.encyclopedia && c.deckbuilder && c.deckbuilderInspect && c.deckbuilderAdd &&
      c.shop && c.shopPack && c.shopSingle && volPct > 0;
    const criesAnyOn = volPct > 0 && (
      (c.combat && (c.combatEntry || c.combatAttack || c.combatRetreat || c.combatKO)) ||
      c.encyclopedia ||
      (c.deckbuilder && (c.deckbuilderInspect || c.deckbuilderAdd)) ||
      (c.shop && (c.shopPack || c.shopSingle))
    );

    document.getElementById('btn-preset-cries-all')?.classList.toggle('active', criesAllOn);
    document.getElementById('btn-preset-cries-none')?.classList.toggle('active', !criesAnyOn);

    this.updatePreviewCard();
    this.updateCryPreviewUI();
  }

  updateCryPreviewUI() {
    const badge = document.getElementById('preview-cry-status-badge');
    if (!badge) return;
    const c = this.settings.cries;
    const volPct = Math.round(this.getCryVolume() * 100);
    const anyCryActive = volPct > 0 && (
      (c.combat && (c.combatEntry || c.combatAttack || c.combatRetreat || c.combatKO)) ||
      c.encyclopedia ||
      (c.deckbuilder && (c.deckbuilderInspect || c.deckbuilderAdd)) ||
      (c.shop && (c.shopPack || c.shopSingle))
    );

    if (anyCryActive) {
      badge.className = 'preview-badge active';
      badge.textContent = `🔊 Gritos Activos (${volPct}%)`;
    } else {
      badge.className = 'preview-badge inactive';
      badge.textContent = '🔇 Gritos Silenciados';
    }
  }

  triggerCryPreview(previewCfg) {
    if (!previewCfg || !window.cryManager) return;
    const sampleCard = document.getElementById('settings-cry-preview-card');
    const caption = document.getElementById('settings-cry-preview-caption');
    const vol = this.getCryVolume();
    const effectiveVol = vol > 0 ? vol : 0.6;

    if (caption) {
      caption.textContent = `Reproduciendo: ${previewCfg.label}${vol <= 0 ? ' (volumen en 0%, prueba al 60%)' : ''}`;
    }

    if (sampleCard) {
      sampleCard.classList.remove('cry-playing');
      void sampleCard.offsetWidth;
      sampleCard.classList.add('cry-playing');
      setTimeout(() => sampleCard.classList.remove('cry-playing'), 500);
    }

    window.cryManager.playById(previewCfg.id, {
      ko: !!previewCfg.ko,
      fallbackId: previewCfg.fallbackId || null,
      channel: 'preview',
      interrupt: true,
      volumeOverride: effectiveVol
    });
  }

  updatePreviewCard() {
    const previewCard = document.getElementById('settings-preview-card');
    const previewFoil = document.getElementById('settings-preview-foil');
    const badge = document.getElementById('preview-foil-status-badge');
    const cardContainer = document.getElementById('settings-preview-card-container');

    const anyRarityActive = this.settings.rarity.encyclopedia || this.settings.rarity.deckbuilder || this.settings.rarity.combat || this.settings.rarity.shop;

    if (previewCard && previewFoil) {
      previewCard.className = `settings-sample-card ${anyRarityActive ? this.selectedPreviewRarity : ''}`;
      previewFoil.className = `card-foil-overlay ${anyRarityActive ? this.selectedPreviewRarity : ''}`;
      previewFoil.style.display = anyRarityActive ? 'block' : 'none';
    }

    if (badge) {
      if (anyRarityActive) {
        badge.className = 'preview-badge active';
        badge.textContent = '✨ Efecto Activo';
      } else {
        badge.className = 'preview-badge inactive';
        badge.textContent = '🚫 Efectos Desactivados';
      }
    }

    // Bind 3D tilt to preview card once
    if (cardContainer && !cardContainer.dataset.tiltBound) {
      cardContainer.dataset.tiltBound = 'true';
      cardContainer.addEventListener('mousemove', (e) => {
        const rect = cardContainer.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        const rotateX = ((y - centerY) / centerY) * -15;
        const rotateY = ((x - centerX) / centerX) * 15;
        if (previewCard) {
          previewCard.style.transform = `perspective(800px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.04, 1.04, 1.04)`;
        }
      });
      cardContainer.addEventListener('mouseleave', () => {
        if (previewCard) {
          previewCard.style.transform = 'perspective(800px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
        }
      });
    }
  }

  initModalEvents() {
    document.getElementById('btn-show-settings-modal')?.addEventListener('click', () => {
      this.syncModalInputs();
      document.getElementById('modal-settings')?.classList.add('active');
    });

    document.getElementById('btn-close-settings')?.addEventListener('click', () => {
      document.getElementById('modal-settings')?.classList.remove('active');
    });

    // Preset buttons
    document.getElementById('btn-preset-rarity-all')?.addEventListener('click', () => {
      this.setRarityPreset('all');
    });

    document.getElementById('btn-preset-rarity-none')?.addEventListener('click', () => {
      this.setRarityPreset('none');
    });

    // Individual switches
    document.getElementById('toggle-rarity-encyclopedia')?.addEventListener('change', (e) => {
      this.settings.rarity.encyclopedia = e.target.checked;
      this.syncModalInputs();
      this.applySettings(true);
    });

    document.getElementById('toggle-rarity-deckbuilder')?.addEventListener('change', (e) => {
      this.settings.rarity.deckbuilder = e.target.checked;
      this.syncModalInputs();
      this.applySettings(true);
    });

    document.getElementById('toggle-rarity-combat')?.addEventListener('change', (e) => {
      this.settings.rarity.combat = e.target.checked;
      this.syncModalInputs();
      this.applySettings(true);
    });

    document.getElementById('toggle-rarity-shop')?.addEventListener('change', (e) => {
      this.settings.rarity.shop = e.target.checked;
      this.syncModalInputs();
      this.applySettings(true);
    });

    // Additional options
    document.getElementById('toggle-settings-battle-anims')?.addEventListener('change', (e) => {
      this.settings.battleAnimations = e.target.checked;
      this.applySettings(true);
    });

    document.getElementById('select-settings-board-theme')?.addEventListener('change', (e) => {
      this.settings.boardTheme = e.target.value;
      this.applySettings(true);
    });

    // Rarity pills for sample card
    document.querySelectorAll('.settings-rarity-pills .rarity-pill').forEach(pill => {
      pill.addEventListener('click', () => {
        document.querySelectorAll('.settings-rarity-pills .rarity-pill').forEach(p => p.classList.remove('active'));
        pill.classList.add('active');
        this.selectedPreviewRarity = pill.getAttribute('data-rarity') || 'rarity-holo';
        const img = pill.getAttribute('data-img');
        const fallback = pill.getAttribute('data-fallback');
        const previewImg = document.getElementById('settings-preview-img');
        if (previewImg && img) {
          previewImg.src = img;
          previewImg.onerror = () => {
            if (fallback) previewImg.src = fallback;
          };
        }
        this.updatePreviewCard();
      });
    });

    // Cries Presets
    document.getElementById('btn-preset-cries-all')?.addEventListener('click', () => {
      this.setCriesPreset('all');
    });

    document.getElementById('btn-preset-cries-none')?.addEventListener('click', () => {
      this.setCriesPreset('none');
    });

    // Cries Volume Slider
    const volRange = document.getElementById('range-cry-volume');
    volRange?.addEventListener('input', (e) => {
      const pct = Math.max(0, Math.min(100, parseInt(e.target.value, 10) || 0));
      this.settings.cries.volume = pct / 100;
      const volVal = document.getElementById('val-cry-volume');
      if (volVal) volVal.textContent = `${pct}%`;
      this.syncModalInputs();
      this.applySettings(true);
    });

    // Cries Granular Toggles
    const cryToggleMap = [
      ['toggle-cry-combat', 'combat'],
      ['toggle-cry-combat-entry', 'combatEntry'],
      ['toggle-cry-combat-attack', 'combatAttack'],
      ['toggle-cry-combat-retreat', 'combatRetreat'],
      ['toggle-cry-combat-ko', 'combatKO'],
      ['toggle-cry-encyclopedia', 'encyclopedia'],
      ['toggle-cry-deckbuilder', 'deckbuilder'],
      ['toggle-cry-deckbuilder-inspect', 'deckbuilderInspect'],
      ['toggle-cry-deckbuilder-add', 'deckbuilderAdd'],
      ['toggle-cry-shop', 'shop'],
      ['toggle-cry-shop-pack', 'shopPack'],
      ['toggle-cry-shop-single', 'shopSingle']
    ];
    cryToggleMap.forEach(([elId, prop]) => {
      document.getElementById(elId)?.addEventListener('change', (e) => {
        this.settings.cries[prop] = e.target.checked;
        this.syncModalInputs();
        this.applySettings(true);
      });
    });

    // Cries Preview Pills
    document.querySelectorAll('.settings-cry-pills .cry-pill').forEach(pill => {
      pill.addEventListener('click', () => {
        document.querySelectorAll('.settings-cry-pills .cry-pill').forEach(p => p.classList.remove('active'));
        pill.classList.add('active');

        const cryId = parseInt(pill.getAttribute('data-cry-id') || '25', 10);
        const fallbackId = parseInt(pill.getAttribute('data-cry-fallback') || String(cryId), 10);
        const ko = pill.getAttribute('data-cry-ko') === 'true';
        const label = pill.getAttribute('data-cry-label') || `Pokémon #${cryId}`;
        this.selectedCryPreview = { id: cryId, fallbackId, ko, label };

        const img = pill.getAttribute('data-img');
        const fallbackImg = pill.getAttribute('data-fallback');
        const previewImg = document.getElementById('settings-cry-preview-img');
        if (previewImg && img) {
          previewImg.src = img;
          previewImg.onerror = () => {
            if (fallbackImg) previewImg.src = fallbackImg;
          };
        }

        this.triggerCryPreview(this.selectedCryPreview);
      });
    });

    // Click on preview card replays currently selected cry
    document.getElementById('settings-cry-preview-card')?.addEventListener('click', () => {
      this.triggerCryPreview(this.selectedCryPreview);
    });
  }
}

class AppController {
  constructor() {
    window.appController = this;
    this.cryManager = new CryManager();
    window.cryManager = this.cryManager;
    this.settingsManager = new SettingsManager(this);
    window.appSettings = this.settingsManager;
    this.db = new CardDatabase();
    this.encyclopedia = null;
    this.deckBuilder = null;
    this.duel = null;
    this.onlineDuel = null;
    this.battlefieldEditor = null;
    this.shop = null;
    this.userCoins = 500;
    this.userBoosterTickets = 0;
    this.userCollection = new Set();
    this.currentUser = null;
    this.currentLeaderboardTab = 'general';
    this.currentTop3Tab = 'normal';
    this.currentDuelsTab = 'normal';
    this.currentHistoryTab = 'normal';
    
    // Screens DOM map
    this.screens = {
      login: document.getElementById('screen-login'),
      menu: document.getElementById('screen-menu'),
      shop: document.getElementById('screen-shop'),
      encyclopedia: document.getElementById('screen-encyclopedia'),
      deckbuilder: document.getElementById('screen-deckbuilder'),
      decksList: document.getElementById('screen-decks-list'),
      duel: document.getElementById('screen-duel'),
      battlefields: document.getElementById('screen-battlefields'),
      queue: document.getElementById('screen-queue'),
      queueRanked: document.getElementById('screen-queue-ranked'),
      leaderboard: document.getElementById('screen-leaderboard'),
      history: document.getElementById('screen-history'),
      privateWaiting: document.getElementById('screen-private-waiting'),
      moderation: document.getElementById('screen-moderation')
    };
  }

  async start() {
    this.setupFetchInterceptor();
    console.log('[AppController] Starting application...');
    // 1. Initialize DB
    console.log('[AppController] Step 1: Initializing DB...');
    const dbSuccess = await this.db.init();
    if (!dbSuccess) {
      console.error('[AppController] DB initialization failed!');
      await window.customAlert('Error', 'Error cargando la base de datos de cartas. Asegúrate de ejecutar el servidor local y recargar la página.');
      return;
    }
    console.log('[AppController] DB initialized successfully.');

    // 2. Initialize modules
    console.log('[AppController] Step 2: Initializing modules...');
    this.encyclopedia = new Encyclopedia(this.db);
    this.deckBuilder = new DeckBuilder(this.db);
    this.duel = new Duel(this.db, this.deckBuilder);
    this.onlineDuel = new OnlineDuel(this.db, this.deckBuilder, this);
    this.battlefieldEditor = new BattlefieldEditor(this.db);
    this.shop = new ShopController(this.db, this);
    window.shopController = this.shop;

    console.log('[AppController] Calling init on modules...');
    this.encyclopedia.init();
    this.deckBuilder.init();
    this.duel.init();
    this.onlineDuel.init();
    this.battlefieldEditor.init();
    this.shop.init();

    // Bind setup callbacks for game exits
    this.duel.onGameExit = () => {
      const chatPanel = document.getElementById('online-chat-panel');
      if (chatPanel) chatPanel.style.display = 'none';
      this.navigateTo('menu');
    };
    this.onlineDuel.onGameExit = () => {
      const chatPanel = document.getElementById('online-chat-panel');
      if (chatPanel) chatPanel.style.display = 'none';
      this.updateDashboard();
      this.navigateTo('menu');

      // Check for pending ranked promotions or reward unlocks in localStorage
      const pendingPromoStr = localStorage.getItem('pkmn_pending_promotion');
      if (pendingPromoStr) {
        try {
          const { title, img, message } = JSON.parse(pendingPromoStr);
          this.showAnnouncementModal(title, img, message);
          localStorage.removeItem('pkmn_pending_promotion');
          this.onlineDuel.pendingPromotion = null;
          return;
        } catch (e) {
          console.error(e);
        }
      }

      const pendingDemotionStr = localStorage.getItem('pkmn_pending_demotion');
      if (pendingDemotionStr) {
        try {
          const { title, img, message } = JSON.parse(pendingDemotionStr);
          this.showAnnouncementModal(title, img, message);
          localStorage.removeItem('pkmn_pending_demotion');
          this.onlineDuel.pendingDemotion = null;
          return;
        } catch (e) {
          console.error(e);
        }
      }

      const pendingUnlocksStr = localStorage.getItem('pkmn_pending_unlocks');
      if (pendingUnlocksStr) {
        try {
          const { title, img, message } = JSON.parse(pendingUnlocksStr);
          this.showAnnouncementModal(title, img, message);
          localStorage.removeItem('pkmn_pending_unlocks');
          this.onlineDuel.pendingUnlocks = null;
          return;
        } catch (e) {
          console.error(e);
        }
      }

      // Memory fallbacks
      if (this.onlineDuel.pendingPromotion) {
        const { title, img, message } = this.onlineDuel.pendingPromotion;
        this.showAnnouncementModal(title, img, message);
        this.onlineDuel.pendingPromotion = null;
      } else if (this.onlineDuel.pendingDemotion) {
        const { title, img, message } = this.onlineDuel.pendingDemotion;
        this.showAnnouncementModal(title, img, message);
        this.onlineDuel.pendingDemotion = null;
      } else if (this.onlineDuel.pendingUnlocks) {
        const { title, img, message } = this.onlineDuel.pendingUnlocks;
        this.showAnnouncementModal(title, img, message);
        this.onlineDuel.pendingUnlocks = null;
      }
    };
    this.duel.onGameStart = () => this.navigateTo('duel');
    this.onlineDuel.onGameStart = () => this.navigateTo('duel');
    console.log('[AppController] Modules initialized successfully.');

    // 3. Bind navigation events
    console.log('[AppController] Step 3: Binding navigation events...');
    this.bindNavigation();
    this.bindProfileEvents();
    this.settingsManager.initModalEvents();

    // 4. Setup Auth Forms
    console.log('[AppController] Step 4: Setting up Auth Forms...');
    this.setupMockLogin();
    await this.initGoogleAuth();

    // 5. Check active session
    console.log('[AppController] Step 5: Checking active session...');
    await this.checkSession();

    // 5b. Start dashboard update polling
    this.dashboardInterval = setInterval(() => {
      this.updateDashboard();
    }, 15000);

    // 6. Hide loading overlay
    console.log('[AppController] Step 6: Hiding loading overlay...');
    const loader = document.getElementById('loading-overlay');
    if (loader) {
      loader.classList.remove('active');
      setTimeout(() => loader.remove(), 500); // Clean up DOM
    }
    console.log('[AppController] Application started successfully.');
  }

  navigateTo(screenId) {
    // Deactivate all screens
    Object.values(this.screens).forEach(screen => {
      if (screen) screen.classList.remove('active');
    });

    // Activate target screen
    const targetScreen = this.screens[screenId];
    if (targetScreen) {
      targetScreen.classList.add('active');
    }

    // Handle screen specific transitions/re-renders
    if (screenId === 'encyclopedia') {
      this.encyclopedia.onShow();
    } else if (screenId === 'deckbuilder') {
      this.deckBuilder.onShow();
    } else if (screenId === 'decksList') {
      this.deckBuilder.renderDecksList();
    } else if (screenId === 'battlefields') {
      this.battlefieldEditor.onShow();
    } else if (screenId === 'menu') {
      this.updateDashboard();
    }
  }

  populateDeckSelect(selectElementId) {
    const select = document.getElementById(selectElementId);
    if (!select) return;
    select.innerHTML = '';
    const saved = this.deckBuilder.savedDecks;
    for (const id in saved) {
      const deck = saved[id];
      const opt = document.createElement('option');
      opt.value = deck.id;
      opt.textContent = deck.name;
      select.appendChild(opt);
    }
  }

  bindNavigation() {
    // General back to menu buttons
    document.querySelectorAll('.btn-back-menu').forEach(btn => {
      btn.addEventListener('click', () => {
        if (this.currentUser) {
          this.navigateTo('menu');
        } else {
          this.navigateTo('login');
        }
      });
    });

    // Menu transitions
    document.getElementById('btn-goto-shop')?.addEventListener('click', () => {
      if (!this.currentUser) {
        this.navigateTo('login');
      } else {
        this.navigateTo('shop');
        this.shop?.openShopScreen();
      }
    });
    document.getElementById('btn-goto-deckbuilder')?.addEventListener('click', () => this.navigateTo('decksList'));
    document.getElementById('btn-back-decks-list')?.addEventListener('click', () => this.navigateTo('decksList'));
    document.getElementById('btn-goto-encyclopedia')?.addEventListener('click', () => {
      if (!this.currentUser) {
        this.navigateTo('login');
      } else {
        this.navigateTo('encyclopedia');
      }
    });
    document.getElementById('btn-goto-battlefields')?.addEventListener('click', () => this.navigateTo('battlefields'));
    document.getElementById('btn-goto-moderation')?.addEventListener('click', () => {
      this.showModerationScreen();
    });

    // Duel Vs I.A. flow
    document.getElementById('btn-play-ia')?.addEventListener('click', () => {
      // Customize deck selector modal for AI game
      document.getElementById('modal-deck-selector-title').textContent = 'Elige tu Mazo de Duelo (Vs I.A.)';
      document.getElementById('modal-deck-selector-desc').textContent = 'Selecciona un mazo para ti y otro para el oponente de Inteligencia Artificial Gary.';
      document.getElementById('opponent-deck-select-container').style.display = 'block';

      // Re-bind duel confirmation button to I.A. mode
      const startBtn = document.getElementById('btn-start-duel-match');
      const newStartBtn = startBtn.cloneNode(true);
      startBtn.parentNode.replaceChild(newStartBtn, startBtn);

      newStartBtn.addEventListener('click', () => {
        this.duel.startMatchFlow();
      });

      this.duel.openDeckSelector();
    });

    // Duel Online flow
    document.getElementById('btn-play-online')?.addEventListener('click', () => {
      // Customize deck selector modal for Online match
      document.getElementById('modal-deck-selector-title').textContent = 'Elige tu Mazo para la Arena Online';
      document.getElementById('modal-deck-selector-desc').textContent = 'Selecciona cuál de tus mazos usarás para entrar en la cola de emparejamiento online.';
      document.getElementById('opponent-deck-select-container').style.display = 'none';

      // Re-bind confirmation button to Online mode
      const startBtn = document.getElementById('btn-start-duel-match');
      const newStartBtn = startBtn.cloneNode(true);
      startBtn.parentNode.replaceChild(newStartBtn, startBtn);

      newStartBtn.addEventListener('click', () => {
        this.onlineDuel.startMatchFlow();
      });

      this.onlineDuel.openDeckSelector();
    });

    // Duel Ranked flow
    document.getElementById('btn-play-ranked')?.addEventListener('click', () => {
      document.getElementById('modal-deck-selector-title').textContent = 'Elige tu Mazo para el Competitivo Ranked';
      document.getElementById('modal-deck-selector-desc').textContent = 'Selecciona cuál de tus mazos usarás para entrar en la cola de emparejamiento competitivo.';
      document.getElementById('opponent-deck-select-container').style.display = 'none';

      const startBtn = document.getElementById('btn-start-duel-match');
      const newStartBtn = startBtn.cloneNode(true);
      startBtn.parentNode.replaceChild(newStartBtn, startBtn);

      newStartBtn.addEventListener('click', () => {
        this.onlineDuel.startRankedMatchFlow();
      });

      this.onlineDuel.openDeckSelector();
    });

    // Cancel Ranked Queue
    document.getElementById('btn-cancel-queue-ranked')?.addEventListener('click', () => {
      this.onlineDuel.leaveRankedQueue();
    });

    // Public login buttons to browse without login
    document.getElementById('btn-login-leaderboard')?.addEventListener('click', () => this.showLeaderboard());

    // Menu options for Leaderboard and History
    document.getElementById('btn-goto-leaderboard')?.addEventListener('click', () => {
      // Reset to general leaderboard on fresh menu click
      this.currentLeaderboardTab = 'general';
      const tabGen = document.getElementById('btn-leaderboard-tab-general');
      const tabRanked = document.getElementById('btn-leaderboard-tab-ranked');
      const rankedHeader = document.getElementById('ranked-leaderboard-header');
      const tableTitle = document.getElementById('leaderboard-table-title');
      
      if (tabGen) tabGen.classList.add('active');
      if (tabRanked) tabRanked.classList.remove('active');
      if (rankedHeader) rankedHeader.style.display = 'none';
      if (tableTitle) tableTitle.textContent = 'Top 250 General';
      
      this.showLeaderboard();
    });
    document.getElementById('btn-goto-history')?.addEventListener('click', () => {
      this.currentHistoryTab = 'normal';
      const tabNorm = document.getElementById('btn-history-tab-normal');
      const tabRanked = document.getElementById('btn-history-tab-ranked');
      if (tabNorm) tabNorm.classList.add('active');
      if (tabRanked) tabRanked.classList.remove('active');
      
      const searchInput = document.getElementById('input-history-search');
      if (searchInput) searchInput.value = '';
      const clearBtn = document.getElementById('btn-clear-history-search');
      if (clearBtn) clearBtn.style.display = 'none';

      this.showHistory();
    });

    // History search listeners
    const searchInput = document.getElementById('input-history-search');
    searchInput?.addEventListener('input', () => {
      this.renderHistory();
    });

    const clearSearchBtn = document.getElementById('btn-clear-history-search');
    clearSearchBtn?.addEventListener('click', () => {
      if (searchInput) {
        searchInput.value = '';
        this.renderHistory();
      }
    });

    // Dashboard Top 3 mini-tabs
    document.querySelectorAll('#top3-tabs .mini-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        document.querySelectorAll('#top3-tabs .mini-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        this.currentTop3Tab = tab.getAttribute('data-tab');
        this.updateDashboardTop3();
      });
    });

    // Dashboard Recent Duels mini-tabs
    document.querySelectorAll('#duels-tabs .mini-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        document.querySelectorAll('#duels-tabs .mini-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        this.currentDuelsTab = tab.getAttribute('data-tab');
        this.updateDashboardRecentDuels();
      });
    });

    // History tabs
    document.getElementById('btn-history-tab-normal')?.addEventListener('click', () => {
      document.getElementById('btn-history-tab-normal').classList.add('active');
      document.getElementById('btn-history-tab-ranked').classList.remove('active');
      this.currentHistoryTab = 'normal';
      this.showHistory();
    });

    document.getElementById('btn-history-tab-ranked')?.addEventListener('click', () => {
      document.getElementById('btn-history-tab-normal').classList.remove('active');
      document.getElementById('btn-history-tab-ranked').classList.add('active');
      this.currentHistoryTab = 'ranked';
      this.showHistory();
    });

    // Leaderboard Tabs conmuter
    document.getElementById('btn-leaderboard-tab-general')?.addEventListener('click', () => {
      document.getElementById('btn-leaderboard-tab-general').classList.add('active');
      document.getElementById('btn-leaderboard-tab-ranked').classList.remove('active');
      document.getElementById('ranked-leaderboard-header').style.display = 'none';
      document.getElementById('leaderboard-table-title').textContent = 'Top 250 General';
      this.currentLeaderboardTab = 'general';
      this.showLeaderboard();
    });

    document.getElementById('btn-leaderboard-tab-ranked')?.addEventListener('click', () => {
      document.getElementById('btn-leaderboard-tab-general').classList.remove('active');
      document.getElementById('btn-leaderboard-tab-ranked').classList.add('active');
      document.getElementById('ranked-leaderboard-header').style.display = 'flex';
      document.getElementById('leaderboard-table-title').textContent = 'Liga Competitiva';
      this.currentLeaderboardTab = 'ranked';
      this.showLeaderboard();
    });

    // Ranked filters events
    document.getElementById('select-ranked-filter-category')?.addEventListener('change', () => {
      // Sincronizar clases activas en las tarjetas superiores
      const category = document.getElementById('select-ranked-filter-category').value;
      document.querySelectorAll('.ranked-category-card').forEach(card => {
        if (card.getAttribute('data-category') === category) {
          card.classList.add('active');
        } else {
          card.classList.remove('active');
        }
      });
      this.showLeaderboard();
    });
    document.getElementById('select-ranked-filter-level')?.addEventListener('change', () => this.showLeaderboard());
    
    document.getElementById('btn-clear-ranked-filters')?.addEventListener('click', () => {
      const selectCat = document.getElementById('select-ranked-filter-category');
      const selectLvl = document.getElementById('select-ranked-filter-level');
      if (selectCat) selectCat.value = 'all';
      if (selectLvl) selectLvl.value = 'all';
      document.querySelectorAll('.ranked-category-card').forEach(c => c.classList.remove('active'));
      this.showLeaderboard();
    });

    document.querySelectorAll('.ranked-category-card').forEach(card => {
      card.addEventListener('click', () => {
        const category = card.getAttribute('data-category');
        const selectCat = document.getElementById('select-ranked-filter-category');
        if (selectCat) selectCat.value = category;
        
        document.querySelectorAll('.ranked-category-card').forEach(c => c.classList.remove('active'));
        card.classList.add('active');
        
        this.showLeaderboard();
      });
    });

    // Logout
    document.getElementById('btn-logout')?.addEventListener('click', () => this.logout());

    // Close private modals
    document.querySelectorAll('#modal-create-private .modal-close-btn, #modal-join-private .modal-close-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.target.closest('.modal-overlay').classList.remove('active');
      });
    });

    // Create Private Room modal trigger
    document.getElementById('btn-create-private')?.addEventListener('click', () => {
      this.populateDeckSelect('create-private-deck-select');
      document.getElementById('create-private-password-input').value = '';
      document.getElementById('modal-create-private').classList.add('active');
    });

    // Create Private Room submit trigger
    document.getElementById('btn-submit-create-private')?.addEventListener('click', () => {
      const deckId = document.getElementById('create-private-deck-select').value;
      const password = document.getElementById('create-private-password-input').value.trim();
      document.getElementById('modal-create-private').classList.remove('active');
      this.onlineDuel.createPrivateRoom(deckId, password);
    });

    // Join Private Room modal trigger
    document.getElementById('btn-join-private')?.addEventListener('click', () => {
      this.populateDeckSelect('join-private-deck-select');
      document.getElementById('join-private-room-id-input').value = '';
      document.getElementById('join-private-password-input').value = '';
      document.getElementById('modal-join-private').classList.add('active');
    });

    // Join Private Room submit trigger
    document.getElementById('btn-submit-join-private')?.addEventListener('click', () => {
      const roomId = document.getElementById('join-private-room-id-input').value.trim();
      const password = document.getElementById('join-private-password-input').value.trim();
      const deckId = document.getElementById('join-private-deck-select').value;

      if (!roomId) {
        window.customAlert('Datos incompletos', 'Por favor ingresa el ID de la sala privada.');
        return;
      }

      document.getElementById('modal-join-private').classList.remove('active');
      this.onlineDuel.joinPrivateRoom(roomId, password, deckId);
    });

    // Cancel Private Room Waiting
    document.getElementById('btn-cancel-private-waiting')?.addEventListener('click', () => {
      this.onlineDuel.cancelPrivateRoom();
    });

    document.getElementById('btn-change-avatar')?.addEventListener('click', () => {
      this.avatarSelectorSource = 'menu';
      this.openAvatarSelector();
    });

    // Help and rules modal events
    document.getElementById('btn-show-help-modal')?.addEventListener('click', () => {
      document.querySelectorAll('#modal-help-guide .help-tab-btn').forEach(b => {
        if (b.getAttribute('data-tab') === 'online') b.classList.add('active');
        else b.classList.remove('active');
      });
      document.querySelectorAll('#modal-help-guide .help-tab-panel').forEach(p => {
        if (p.id === 'help-panel-online') p.style.display = 'block';
        else p.style.display = 'none';
      });
      document.getElementById('modal-help-guide').classList.add('active');
    });

    document.querySelectorAll('#modal-help-guide .help-tab-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('#modal-help-guide .help-tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('#modal-help-guide .help-tab-panel').forEach(p => p.style.display = 'none');
        
        btn.classList.add('active');
        const tab = btn.getAttribute('data-tab');
        const targetPanel = document.getElementById(`help-panel-${tab}`);
        if (targetPanel) targetPanel.style.display = 'block';
      });
    });

    // Announcement Close
    document.getElementById('btn-close-announcement')?.addEventListener('click', () => {
      document.getElementById('modal-announcement').classList.remove('active');
    });

    // Close all modal overlays on close button click
    document.querySelectorAll('.modal-overlay .modal-close-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.target.closest('.modal-overlay').classList.remove('active');
      });
    });
  }

  // Session verification on load
  async checkSession() {
    const token = localStorage.getItem('pkmn_session_token');
    if (!token) {
      this.navigateTo('login');
      return;
    }

    try {
      const res = await fetch('./api/auth.php?action=session', {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (res.ok) {
        const data = await res.json();
        this.currentUser = data.user;
        window.CURRENT_USER_ID = this.currentUser.id;
        this.onLoginSuccess();
      } else {
        localStorage.removeItem('pkmn_session_token');
        this.navigateTo('login');
      }
    } catch (err) {
      console.error('Session check failed, redirecting to login.', err);
      this.navigateTo('login');
    }
  }

  // Google OAuth Client Setup
  async initGoogleAuth() {
    try {
      const res = await fetch('./api/auth.php?action=config');
      const data = await res.json();
      const clientId = data.googleClientId;

      // Ocultar formulario Mock si el servidor deshabilitó el acceso rápido en producción
      const mockLoginForm = document.querySelector('.mock-login-form');
      if (mockLoginForm) {
        mockLoginForm.style.display = data.allowMockLogin === false ? 'none' : '';
      }

      if (!clientId || clientId === 'YOUR_GOOGLE_CLIENT_ID_PLACEHOLDER') {
        console.warn('Google Credentials not configured yet in .env file.');
      }

      window.handleCredentialResponse = async (response) => {
        try {
          const authRes = await fetch('./api/auth.php?action=google', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ credential: response.credential })
          });
          if (authRes.ok) {
            const authData = await authRes.json();
            localStorage.setItem('pkmn_session_token', authData.token);
            this.currentUser = authData.user;
            window.CURRENT_USER_ID = this.currentUser.id;
            this.onLoginSuccess();
          } else {
            await window.customAlert('Acceso Google', 'Autenticación con Google rechazada.');
          }
        } catch (err) {
          console.error(err);
          await window.customAlert('Error de Red', 'Error de red al conectar con Google.');
        }
      };

      if (window.google) {
        window.google.accounts.id.initialize({
          client_id: clientId || 'YOUR_GOOGLE_CLIENT_ID_PLACEHOLDER',
          callback: window.handleCredentialResponse
        });
        window.google.accounts.id.renderButton(
          document.getElementById('google-signin-btn'),
          { theme: 'outline', size: 'large', width: 280 }
        );
      }
    } catch (err) {
      console.error('Failed to configure Google Auth Widget:', err);
    }
  }

  // Quick Mock Login
  setupMockLogin() {
    const btn = document.getElementById('btn-mock-login');
    const input = document.getElementById('mock-username');

    btn?.addEventListener('click', async () => {
      const name = input.value.trim();
      if (!name) {
        await window.customAlert('Acceso Rápido', 'Por favor ingresa un nombre para tu entrenador de prueba.');
        return;
      }

      try {
        const res = await fetch('./api/auth.php?action=mock', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ name })
        });
        if (res.ok) {
          const data = await res.json();
          localStorage.setItem('pkmn_session_token', data.token);
          this.currentUser = data.user;
          window.CURRENT_USER_ID = this.currentUser.id;
          this.onLoginSuccess();
          input.value = '';
        } else {
          await window.customAlert('Acceso Rápido', 'Error en inicio de sesión rápido.');
        }
      } catch (err) {
        console.error(err);
        await window.customAlert('Error de Red', 'Error conectando con el servidor de prueba.');
      }
    });
  }

  async onLoginSuccess() {
    // Show profile in menu
    const profileWidget = document.getElementById('menu-user-profile');
    const usernameEl = document.getElementById('menu-username');
    const userVictoriesEl = document.getElementById('menu-user-victories');
    const menuAvatar = document.getElementById('menu-user-avatar');

    if (profileWidget && usernameEl && userVictoriesEl && this.currentUser) {
      usernameEl.textContent = this.currentUser.name;
      userVictoriesEl.textContent = this.currentUser.normal_victories;
      if (menuAvatar && this.currentUser.avatar) {
        menuAvatar.src = 'Assets/' + this.currentUser.avatar;
      }
      profileWidget.style.display = 'block';
    }

    // Cargar colección de cartas, PokeCoins y Booster Tickets del usuario
    try {
      const token = localStorage.getItem('pkmn_session_token');
      if (token) {
        const colRes = await fetch('./api/shop/collection', {
          headers: { 'Authorization': `Bearer ${token}` }
        });
        if (colRes.ok) {
          const colData = await colRes.json();
          this.userCoins = colData.coins !== undefined ? colData.coins : (this.currentUser.coins || 500);
          this.userBoosterTickets = colData.boosterTickets !== undefined ? colData.boosterTickets : (this.currentUser.booster_tickets || 0);
          this.userCollection = new Set(colData.unlockedCardIds || []);
        } else {
          this.userCoins = this.currentUser.coins || 500;
          this.userBoosterTickets = this.currentUser.booster_tickets || 0;
        }
      }
    } catch (err) {
      console.warn('Could not fetch user collection:', err);
      this.userCoins = this.currentUser?.coins || 500;
      this.userBoosterTickets = this.currentUser?.booster_tickets || 0;
    }

    this.shop?.updateCoinsDisplay();

    // Show admin section if moderator/admin
    const adminSection = document.getElementById('menu-admin-section');
    if (adminSection) {
      if (this.currentUser && (this.currentUser.role === 'admin' || this.currentUser.role === 'moderator')) {
        adminSection.style.display = 'block';
      } else {
        adminSection.style.display = 'none';
      }
    }

    // Refresh decks in builder
    this.deckBuilder.loadSavedDecks();

    this.updateRankedProfileUI();
    this.updateDashboard();
    this.navigateTo('menu');
  }

  async openAvatarSelector() {
    try {
      const token = localStorage.getItem('pkmn_session_token');
      const res = await fetch('./api/cosmetics.php?action=icons', {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) throw new Error('Failed to fetch profile icons');
      const icons = await res.json();
      
      const grid = document.getElementById('avatar-grid');
      if (!grid) return;
      grid.innerHTML = '';

      // Ordenar determinísticamente con el default (pikachu-.webp) al principio
      const defaultAvatar = 'pikachu-.webp';
      const sortedIcons = icons.filter(x => x !== defaultAvatar).sort();
      sortedIcons.unshift(defaultAvatar);

      const normalVictories = this.currentUser ? (this.currentUser.normal_victories || 0) : 0;
      
      sortedIcons.forEach((iconName, index) => {
        const option = document.createElement('div');
        option.className = 'avatar-option';
        option.style.cursor = 'pointer';
        option.style.padding = '5px';
        option.style.borderRadius = '8px';
        option.style.border = '2px solid transparent';
        option.style.display = 'flex';
        option.style.alignItems = 'center';
        option.style.justifyContent = 'center';
        option.style.background = 'rgba(255,255,255,0.05)';
        option.style.transition = 'all 0.2s';

        let unlockedList = [];
        if (this.currentUser && this.currentUser.unlocked_cosmetics) {
          try {
            const parsed = typeof this.currentUser.unlocked_cosmetics === 'string' 
              ? JSON.parse(this.currentUser.unlocked_cosmetics) 
              : this.currentUser.unlocked_cosmetics;
            unlockedList = parsed.avatars || parsed || [];
          } catch (e) {}
        }
        const isLocked = index > 0 && normalVictories < index * 3 && !unlockedList.includes('Icons/' + iconName);
        
        if (isLocked) {
          option.classList.add('locked');
          option.title = `Bloqueado (Requiere ${index * 3} victorias en Online Normal. Tienes ${normalVictories})`;
        } else if (this.currentUser && this.currentUser.avatar === 'Icons/' + iconName) {
          option.style.borderColor = 'var(--color-primary)';
          option.style.background = 'rgba(59, 76, 202, 0.2)';
        }
        
        option.innerHTML = `<img src="Assets/Icons/${iconName}" style="width: 75px; height: 75px; object-fit: contain;">`;
        
        option.addEventListener('click', async () => {
          if (isLocked) {
            window.customAlert('Avatar Bloqueado', `Este avatar requiere ${index * 3} victorias en Online Normal (tienes ${normalVictories}).`);
            return;
          }
          
          if (this.avatarSelectorSource === 'profile') {
            this.tempSelectedAvatar = 'Icons/' + iconName;
            const profileAvatarImg = document.getElementById('profile-large-avatar');
            if (profileAvatarImg) profileAvatarImg.src = 'Assets/Icons/' + iconName;
            document.getElementById('modal-avatar-selector').classList.remove('active');
            return;
          }
          
          try {
            const updateRes = await fetch('./api/user.php?action=update_avatar', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`
              },
              body: JSON.stringify({ avatar: 'Icons/' + iconName })
            });
            if (updateRes.ok) {
              const result = await updateRes.json();
              this.currentUser.avatar = result.avatar;
              
              const menuAvatar = document.getElementById('menu-user-avatar');
              if (menuAvatar) menuAvatar.src = 'Assets/' + result.avatar;
              
              document.getElementById('modal-avatar-selector').classList.remove('active');
            } else {
              window.customAlert('Error', 'No se pudo actualizar el avatar.');
            }
          } catch (err) {
            console.error(err);
            window.customAlert('Error', 'Error al conectar con el servidor.');
          }
        });
        
        grid.appendChild(option);
      });
      
      document.getElementById('modal-avatar-selector').classList.add('active');
    } catch (err) {
      console.error(err);
      window.customAlert('Error', 'No se pudieron cargar los avatares.');
    }
  }

  async updateUserRankIcon() {
    if (!this.currentUser) return;
    try {
      const token = localStorage.getItem('pkmn_session_token');
      const headers = {};
      if (token) headers['Authorization'] = `Bearer ${token}`;

      const res = await fetch('./api/leaderboard.php', { headers });
      if (res.ok) {
        const data = await res.json();
        if (data.personal) {
          const pos = data.personal.position;
          let rankIcon = '⭐';
          if (pos === 1) rankIcon = '👑';
          else if (pos === 2) rankIcon = '💎';
          else if (pos === 3) rankIcon = '🥇';
          else if (pos === 4) rankIcon = '🥈';
          else if (pos === 5) rankIcon = '🥉';
          else if (pos >= 6 && pos <= 250) rankIcon = '🏆';
          else rankIcon = '⭐';

          const menuRankIconEl = document.getElementById('menu-user-rank-icon');
          if (menuRankIconEl) {
            menuRankIconEl.textContent = rankIcon;
            menuRankIconEl.title = `Puesto #${pos} en la clasificación general`;
          }
        }
      }
    } catch (err) {
      console.warn('Failed to update user rank icon:', err);
    }
  }

  async updateRankedProfileUI() {
    if (!this.currentUser) return;
    try {
      const token = localStorage.getItem('pkmn_session_token');
      const res = await fetch('./api/leaderboard.php?type=stats', {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (res.ok) {
        const stats = await res.json();
        this.currentUser = stats;

        // Update victories count under avatar dynamically
        const userVictoriesEl = document.getElementById('menu-user-victories');
        if (userVictoriesEl) {
          userVictoriesEl.textContent = stats.normal_victories;
        }

        const kpiTitle = document.getElementById('menu-ranked-title');
        const kpiStreak = document.getElementById('menu-ranked-streak');
        const kpiProgress = document.getElementById('menu-ranked-progress');
        const kpiTrophy = document.getElementById('menu-ranked-trophy');

        if (kpiTitle && kpiStreak && kpiProgress && kpiTrophy) {
          const category = stats.ranked_category || 'Principiante';
          const level = stats.ranked_level === 0 || category === 'Maestro' ? '' : ` ${stats.ranked_level}`;
          kpiTitle.textContent = `${category}${level}`;

          const TROPHY_IMAGES = {
            'Principiante': 'Assets/Trofeos/1-Principiante-1-3.png',
            'Great': 'Assets/Trofeos/2-Great-1-4.png',
            'Experto': 'Assets/Trofeos/3-Experto-1-5.png',
            'Veterano': 'Assets/Trofeos/4-Veterano-1-5.png',
            'Ultra': 'Assets/Trofeos/5-Ultra-1-5.png',
            'Maestro': 'Assets/Trofeos/6-Maestro.png'
          };
          kpiTrophy.src = TROPHY_IMAGES[category] || 'Assets/Trofeos/1-Principiante-1-3.png';

          const RANK_LIMITS = { 'Principiante': 3, 'Great': 4, 'Experto': 5, 'Veterano': 5, 'Ultra': 5, 'Maestro': 0 };
          const limit = RANK_LIMITS[category] || 0;
          if (category === 'Maestro') {
            kpiStreak.textContent = `V: ${stats.master_ranked_wins || 0}`;
            kpiProgress.style.width = '100%';
          } else {
            const wins = stats.consecutive_wins || 0;
            kpiStreak.textContent = `Racha: ${wins}/${limit}`;
            const pct = (wins / limit) * 100;
            kpiProgress.style.width = `${pct}%`;
          }
        }
      }
    } catch (err) {
      console.warn('Failed to update ranked profile UI:', err);
    }
  }

  bindProfileEvents() {
    document.getElementById('btn-edit-profile')?.addEventListener('click', () => {
      this.showDetailedProfileModal();
    });

    document.getElementById('btn-close-detailed-profile')?.addEventListener('click', () => {
      this.hideEmblemGlobalTooltip();
      document.getElementById('modal-detailed-profile').classList.remove('active');
    });

    document.getElementById('btn-close-emblem-picker')?.addEventListener('click', () => {
      document.getElementById('modal-emblem-picker').classList.remove('active');
    });

    document.getElementById('profile-avatar-edit-btn')?.addEventListener('click', () => {
      this.openAvatarSelectorForProfile();
    });

    document.getElementById('btn-save-profile-settings')?.addEventListener('click', () => {
      this.saveProfileChanges();
    });

    document.querySelectorAll('.featured-emblem-slot').forEach(slot => {
      slot.addEventListener('click', (e) => {
        const targetSlot = e.currentTarget.getAttribute('data-slot');
        this.openEmblemPickerForSlot(parseInt(targetSlot));
      });
    });

    document.querySelectorAll('.filter-tab').forEach(tab => {
      tab.addEventListener('click', (e) => {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        e.currentTarget.classList.add('active');
        const filterValue = e.currentTarget.getAttribute('data-filter');
        this.filterEmblemsGallery(filterValue);
      });
    });

    document.getElementById('btn-unequip-emblem')?.addEventListener('click', () => {
      if (this.currentActiveSlotForPicker !== undefined) {
        this.unequipFeaturedSlot(this.currentActiveSlotForPicker);
        document.getElementById('modal-emblem-picker').classList.remove('active');
      }
    });
  }

  openAvatarSelectorForProfile() {
    this.avatarSelectorSource = 'profile';
    this.openAvatarSelector();
  }

  async showDetailedProfileModal() {
    if (!this.currentUser) return;
    
    try {
      const token = localStorage.getItem('pkmn_session_token');
      
      // 1. Obtener la información del perfil del servidor
      const resProfile = await fetch('./api/user.php?action=profile', {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!resProfile.ok) throw new Error('No se pudo obtener el perfil de usuario');
      const profile = await resProfile.json();
      
      // Actualizar el estado actual con los datos frescos
      this.currentUser = profile;

      // 2. Obtener la lista de emblemas
      const resEmblems = await fetch('./api/user.php?action=emblems', {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!resEmblems.ok) throw new Error('No se pudieron obtener los emblemas del usuario');
      const emblems = await resEmblems.json();
      this.currentEmblemsList = emblems;

      // 3. Inicializar los valores en el DOM del modal
      document.getElementById('profile-large-avatar').src = 'Assets/' + (profile.avatar || 'Icons/pikachu-.webp');
      this.tempSelectedAvatar = profile.avatar || 'Icons/pikachu-.webp';
      
      document.getElementById('profile-username-tag').textContent = `${profile.name} #${profile.id.substring(0, 4).toUpperCase()}`;
      
      // Inicializar el selector de títulos en base a los emblemas desbloqueados
      const titleSelect = document.getElementById('profile-title-select');
      titleSelect.innerHTML = '<option value="Novato">Novato</option>';
      
      const unlockedTitles = emblems.filter(e => e.unlocked_at !== null).map(e => e.emblem_id);
      unlockedTitles.forEach(title => {
        const opt = document.createElement('option');
        opt.value = title;
        opt.textContent = title;
        titleSelect.appendChild(opt);
      });
      
      // Si el título seleccionado ya no es válido, por defecto es Novato
      titleSelect.value = profile.title && (profile.title === 'Novato' || unlockedTitles.includes(profile.title)) ? profile.title : 'Novato';

      // 4. Inicializar slots de emblemas destacados
      this.tempFeaturedEmblems = [
        profile.featured_emblem_1,
        profile.featured_emblem_2,
        profile.featured_emblem_3
      ];
      this.updateFeaturedEmblemsSlotsUI();

      // 5. Poblar las estadísticas
      document.getElementById('profile-stat-casual-played').textContent = profile.casual_played || 0;
      document.getElementById('profile-stat-casual-won').textContent = profile.casual_won || 0;
      
      const casualWR = profile.casual_played > 0 ? ((profile.casual_won / profile.casual_played) * 100).toFixed(1) : '0.0';
      document.getElementById('profile-stat-casual-wr').textContent = `${casualWR}% WR`;

      document.getElementById('profile-stat-ranked-played').textContent = profile.ranked_played || 0;
      document.getElementById('profile-stat-ranked-won').textContent = profile.ranked_won || 0;
      
      const rankedWR = profile.ranked_played > 0 ? ((profile.ranked_won / profile.ranked_played) * 100).toFixed(1) : '0.0';
      document.getElementById('profile-stat-ranked-wr').textContent = `${rankedWR}% WR`;

      document.getElementById('profile-stat-max-damage').textContent = profile.max_damage || 0;
      
      const maxStreak = Math.max(profile.max_win_streak_casual || 0, profile.max_win_streak_ranked || 0);
      document.getElementById('profile-stat-max-streak').textContent = maxStreak;

      document.getElementById('profile-stat-fav-deck').textContent = profile.most_used_deck || 'Ninguno';

      // 6. Poblar y filtrar la galería de emblemas
      const unlockedCount = emblems.filter(e => e.unlocked_at !== null).length;
      document.getElementById('unlocked-emblems-counter').textContent = unlockedCount;
      
      // Guardar filtro activo
      const activeFilterBtn = document.querySelector('.filter-tab.active');
      const activeFilter = activeFilterBtn ? activeFilterBtn.getAttribute('data-filter') : 'all';
      this.filterEmblemsGallery(activeFilter);

      // Mostrar el modal
      document.getElementById('modal-detailed-profile').classList.add('active');
    } catch (err) {
      console.error(err);
      window.customAlert('Error', 'No se pudo abrir el perfil: ' + err.message);
    }
  }

  updateFeaturedEmblemsSlotsUI() {
    for (let i = 1; i <= 3; i++) {
      const slotEl = document.querySelector(`.featured-emblem-slot[data-slot="${i}"]`);
      const plusIcon = slotEl.querySelector('.slot-empty-icon');
      const imgEl = slotEl.querySelector('.slot-emblem-img');
      const emblemId = this.tempFeaturedEmblems[i - 1];

      if (emblemId) {
        // Encontrar la configuración del emblema para obtener el archivo de imagen
        const dbEmblems = this.currentEmblemsList || [];
        const emblemObj = dbEmblems.find(e => e.emblem_id === emblemId);
        if (emblemObj && emblemObj.image_file) {
          imgEl.src = `Assets/emblems/Jugador/${emblemObj.image_file}`;
          imgEl.style.display = 'block';
          plusIcon.style.display = 'none';
          slotEl.classList.add('equipped');
          slotEl.title = `Destacado: ${emblemId}. Clic para cambiar.`;
        } else {
          imgEl.style.display = 'none';
          plusIcon.style.display = 'block';
          slotEl.classList.remove('equipped');
          slotEl.title = 'Clic para destacar emblema';
        }
      } else {
        imgEl.style.display = 'none';
        plusIcon.style.display = 'block';
        slotEl.classList.remove('equipped');
        slotEl.title = 'Clic para destacar emblema';
      }
    }
  }

  openEmblemPickerForSlot(slotNum) {
    this.currentActiveSlotForPicker = slotNum;
    const pickerGrid = document.getElementById('picker-emblems-grid');
    if (!pickerGrid) return;
    
    pickerGrid.innerHTML = '';
    
    // Obtener los emblemas que el usuario ya haya desbloqueado
    const unlockedEmblems = (this.currentEmblemsList || []).filter(e => e.unlocked_at !== null);

    if (unlockedEmblems.length === 0) {
      pickerGrid.innerHTML = '<div style="grid-column: 1 / span 5; text-align: center; color: var(--color-text-muted); padding: 15px; font-size: 0.85rem;">No has desbloqueado ningún emblema aún. ¡Sigue jugando para conseguirlos!</div>';
    } else {
      unlockedEmblems.forEach(emblem => {
        const card = document.createElement('div');
        card.className = 'picker-emblem-card';
        card.title = `${emblem.emblem_id}: ${emblem.description}`;
        card.innerHTML = `<img src="Assets/emblems/Jugador/${emblem.image_file}" alt="${emblem.emblem_id}">`;
        card.addEventListener('click', () => {
          this.equipEmblemToSlot(emblem.emblem_id, slotNum);
          document.getElementById('modal-emblem-picker').classList.remove('active');
        });
        pickerGrid.appendChild(card);
      });
    }

    // Mostrar el modal picker
    document.getElementById('modal-emblem-picker').classList.add('active');
  }

  equipEmblemToSlot(emblemId, slotNum) {
    // Evitar que el mismo emblema sea equipado en múltiples ranuras
    const index = this.tempFeaturedEmblems.indexOf(emblemId);
    if (index !== -1) {
      // Si ya estaba en otro slot, lo removemos de allí
      this.tempFeaturedEmblems[index] = null;
    }

    this.tempFeaturedEmblems[slotNum - 1] = emblemId;
    this.updateFeaturedEmblemsSlotsUI();
  }

  unequipFeaturedSlot(slotNum) {
    this.tempFeaturedEmblems[slotNum - 1] = null;
    this.updateFeaturedEmblemsSlotsUI();
  }

  filterEmblemsGallery(filter) {
    const grid = document.getElementById('profile-emblems-grid');
    if (!grid) return;
    grid.innerHTML = '';

    const emblems = this.currentEmblemsList || [];

    // Mapear los emblemas en un formato con la bandera de desbloqueo, ordenados (obtenidos primero)
    const processedEmblems = emblems.map(e => ({
      ...e,
      isUnlocked: e.unlocked_at !== null
    }));

    // Ordenar: Obtenidos primero (true antes que false)
    processedEmblems.sort((a, b) => {
      if (a.isUnlocked && !b.isUnlocked) return -1;
      if (!a.isUnlocked && b.isUnlocked) return 1;
      return a.emblem_id.localeCompare(b.emblem_id);
    });

    // Filtrar según la categoría seleccionada
    const filtered = processedEmblems.filter(e => {
      if (filter === 'all') return true;
      if (filter === 'unlocked') return e.isUnlocked;
      return e.category === filter;
    });

    if (filtered.length === 0) {
      grid.innerHTML = '<div style="grid-column: 1 / span 5; text-align: center; color: var(--color-text-muted); padding: 30px; font-size: 0.9rem;">Ningún emblema coincide con el filtro seleccionado.</div>';
      return;
    }

    filtered.forEach(emblem => {
      const item = document.createElement('div');
      item.className = `emblem-card-item ${emblem.isUnlocked ? 'unlocked' : 'locked'}`;
      item.innerHTML = `<img class="emblem-card-img" src="Assets/emblems/Jugador/${emblem.image_file}" alt="${emblem.emblem_id}">`;

      item.addEventListener('mouseenter', () => {
        this.showEmblemGlobalTooltip(item, emblem);
      });
      item.addEventListener('mouseleave', () => {
        this.hideEmblemGlobalTooltip();
      });

      grid.appendChild(item);
    });
  }

  showEmblemGlobalTooltip(item, emblem) {
    const tooltip = document.getElementById('emblem-global-tooltip');
    if (!tooltip) return;

    const statusText = emblem.isUnlocked ? 'LOGRADO' : 'BLOQUEADO';
    const statusClass = emblem.isUnlocked ? 'unlocked' : 'locked';
    const pct = Math.min(100, Math.floor((emblem.progress / emblem.target_value) * 100));

    tooltip.innerHTML = `
      <div class="emblem-tooltip-title">
        <span>${emblem.emblem_id}</span>
        <span class="emblem-tooltip-status ${statusClass}">${statusText}</span>
      </div>
      <div class="emblem-tooltip-desc">${emblem.description}</div>
      <div class="emblem-tooltip-progress-container">
        <div class="emblem-tooltip-progress-bar" style="width: ${pct}%;"></div>
      </div>
      <div class="emblem-tooltip-progress-text">Progreso: ${emblem.progress} / ${emblem.target_value}</div>
    `;

    tooltip.style.display = 'block';

    const rect = item.getBoundingClientRect();
    const container = document.querySelector('.profile-modal-container');
    if (!container) return;
    const containerRect = container.getBoundingClientRect();

    const left = rect.left - containerRect.left + (rect.width / 2);
    const top = rect.top - containerRect.top;

    const tooltipWidth = 215;
    const modalWidth = containerRect.width;
    let leftOffset = left;
    if (left - (tooltipWidth / 2) < 15) {
      leftOffset = (tooltipWidth / 2) + 15;
    } else if (left + (tooltipWidth / 2) > modalWidth - 15) {
      leftOffset = modalWidth - (tooltipWidth / 2) - 15;
    }

    tooltip.style.left = `${leftOffset}px`;

    // Si está muy arriba (primera o segunda fila), posicionar tooltip por debajo
    if (top < 140) {
      tooltip.style.top = `${rect.bottom - containerRect.top + 8}px`;
      tooltip.style.transform = 'translateX(-50%) translateY(0)';
    } else {
      tooltip.style.top = `${top - 8}px`;
      tooltip.style.transform = 'translateX(-50%) translateY(-100%)';
    }
  }

  hideEmblemGlobalTooltip() {
    const tooltip = document.getElementById('emblem-global-tooltip');
    if (tooltip) {
      tooltip.style.display = 'none';
    }
  }

  async saveProfileChanges() {
    const titleSelect = document.getElementById('profile-title-select');
    const selectedTitle = titleSelect ? titleSelect.value : 'Novato';

    const requestBody = {
      avatar: this.tempSelectedAvatar,
      title: selectedTitle,
      featured_emblem_1: this.tempFeaturedEmblems[0] || null,
      featured_emblem_2: this.tempFeaturedEmblems[1] || null,
      featured_emblem_3: this.tempFeaturedEmblems[2] || null
    };

    try {
      const token = localStorage.getItem('pkmn_session_token');
      const res = await fetch('./api/user.php?action=update_profile', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify(requestBody)
      });

      if (res.ok) {
        // Actualizar datos locales
        this.currentUser.avatar = requestBody.avatar;
        this.currentUser.title = requestBody.title;
        this.currentUser.featured_emblem_1 = requestBody.featured_emblem_1;
        this.currentUser.featured_emblem_2 = requestBody.featured_emblem_2;
        this.currentUser.featured_emblem_3 = requestBody.featured_emblem_3;

        // Actualizar UI del menú lateral
        const menuAvatar = document.getElementById('menu-user-avatar');
        if (menuAvatar) menuAvatar.src = 'Assets/' + requestBody.avatar;

        // Cerrar el modal
        document.getElementById('modal-detailed-profile').classList.remove('active');
        
        await window.customAlert('Éxito', '¡Tu perfil ha sido actualizado correctamente!');
      } else {
        const errorData = await res.json();
        window.customAlert('Error', 'No se pudo guardar la configuración: ' + (errorData.error || 'error desconocido'));
      }
    } catch (err) {
      console.error(err);
      window.customAlert('Error', 'Error de red al guardar el perfil: ' + err.message);
    }
  }

  async updateDashboard() {
    await this.updateDashboardStatus();
    await this.updateDashboardTop3();
    await this.updateDashboardRecentDuels();
    this.updateRankedProfileUI();
    this.updateUserRankIcon();

    // Actualizar PokéCoins tras partidas o recompensas
    try {
      const token = localStorage.getItem('pkmn_session_token');
      if (token) {
        const colRes = await fetch('./api/shop/collection', {
          headers: { 'Authorization': `Bearer ${token}` }
        });
        if (colRes.ok) {
          const colData = await colRes.json();
          this.userCoins = colData.coins !== undefined ? colData.coins : this.userCoins;
          this.userBoosterTickets = colData.boosterTickets !== undefined ? colData.boosterTickets : this.userBoosterTickets;
          if (colData.unlockedCardIds) {
            this.userCollection = new Set(colData.unlockedCardIds);
          }
          this.shop?.updateCoinsDisplay();
        }
      }
    } catch (e) {
      // Ignore background fetch error
    }

    // Check for any pending promotions or unlocks saved in localStorage
    const pendingPromoStr = localStorage.getItem('pkmn_pending_promotion');
    if (pendingPromoStr) {
      try {
        const { title, img, message } = JSON.parse(pendingPromoStr);
        this.showAnnouncementModal(title, img, message);
        localStorage.removeItem('pkmn_pending_promotion');
        if (this.onlineDuel) this.onlineDuel.pendingPromotion = null;
      } catch (e) {
        console.error(e);
      }
    } else {
      const pendingDemotionStr = localStorage.getItem('pkmn_pending_demotion');
      if (pendingDemotionStr) {
        try {
          const { title, img, message } = JSON.parse(pendingDemotionStr);
          this.showAnnouncementModal(title, img, message);
          localStorage.removeItem('pkmn_pending_demotion');
          if (this.onlineDuel) this.onlineDuel.pendingDemotion = null;
        } catch (e) {
          console.error(e);
        }
      } else {
        const pendingUnlocksStr = localStorage.getItem('pkmn_pending_unlocks');
        if (pendingUnlocksStr) {
          try {
            const { title, img, message } = JSON.parse(pendingUnlocksStr);
            this.showAnnouncementModal(title, img, message);
            localStorage.removeItem('pkmn_pending_unlocks');
            if (this.onlineDuel) this.onlineDuel.pendingUnlocks = null;
          } catch (e) {
            console.error(e);
          }
        }
      }
    }
  }

  async updateDashboardStatus() {
    try {
      const resStatus = await fetch('./api/server_status.php?action=status');
      if (resStatus.ok) {
        const dataStatus = await resStatus.json();
        const playersEl = document.getElementById('news-stat-players');
        const queueNormalEl = document.getElementById('news-stat-queue-normal');
        const queueRankedEl = document.getElementById('news-stat-queue-ranked');
        
        if (playersEl) playersEl.textContent = dataStatus.onlinePlayers;
        if (queueNormalEl) queueNormalEl.textContent = dataStatus.inQueue;
        if (queueRankedEl) queueRankedEl.textContent = dataStatus.inRankedQueue;
        
        const queueCountEl = document.getElementById('queue-online-count');
        if (queueCountEl) queueCountEl.textContent = dataStatus.inQueue;

        const queueRankedCountEl = document.getElementById('queue-ranked-online-count');
        if (queueRankedCountEl) queueRankedCountEl.textContent = dataStatus.inRankedQueue;
      }
    } catch (err) {
      console.warn('Failed to update dashboard status:', err);
    }
  }

  async updateDashboardTop3() {
    try {
      const top3ListEl = document.getElementById('news-top3-list');
      if (!top3ListEl) return;

      top3ListEl.innerHTML = '<div class="news-loading">Cargando...</div>';

      if (this.currentTop3Tab === 'ranked') {
        const res = await fetch('./api/ranked/leaderboard?category=all&level=all');
        if (res.ok) {
          const data = await res.json();
          top3ListEl.innerHTML = '';
          const top3 = data.leaderboard.slice(0, 3);
          if (top3.length === 0) {
            top3ListEl.innerHTML = '<div class="news-loading">No hay datos aún</div>';
          } else {
            const TROPHY_IMAGES = {
              'Principiante': 'Assets/Trofeos/1-Principiante-1-3.png',
              'Great': 'Assets/Trofeos/2-Great-1-4.png',
              'Experto': 'Assets/Trofeos/3-Experto-1-5.png',
              'Veterano': 'Assets/Trofeos/4-Veterano-1-5.png',
              'Ultra': 'Assets/Trofeos/5-Ultra-1-5.png',
              'Maestro': 'Assets/Trofeos/6-Maestro.png'
            };
            top3.forEach((player, idx) => {
              const div = document.createElement('div');
              div.className = `news-item top-${idx + 1}`;
              
              const trophyImg = TROPHY_IMAGES[player.ranked_category] || TROPHY_IMAGES['Principiante'];
              const badgeHtml = `<img class="ranked-trophy-cell-img" src="${trophyImg}" alt="Rango" style="width: 20px; height: 20px; margin-right: 4px; vertical-align: middle;">`;
              
              const lvlText = player.ranked_category === 'Maestro' ? '' : ` ${player.ranked_level}`;
              const valText = player.ranked_category === 'Maestro' 
                ? `V: ${player.master_ranked_wins}` 
                : `${player.ranked_category}${lvlText}`;

              div.innerHTML = `
                <span><strong>#${idx + 1}</strong> ${player.name}</span>
                <span class="news-item-win" style="display: flex; align-items: center; color: #ffcb05; font-weight: bold;">${badgeHtml} ${valText}</span>
              `;
              top3ListEl.appendChild(div);
            });
          }
        }
      } else {
        const res = await fetch('./api/leaderboard.php');
        if (res.ok) {
          const data = await res.json();
          top3ListEl.innerHTML = '';
          const top3 = data.leaderboard.slice(0, 3);
          if (top3.length === 0) {
            top3ListEl.innerHTML = '<div class="news-loading">No hay datos aún</div>';
          } else {
            top3.forEach((player, idx) => {
              const div = document.createElement('div');
              div.className = `news-item top-${idx + 1}`;
              let rankIcon = '';
              if (idx === 0) rankIcon = '👑 ';
              else if (idx === 1) rankIcon = '💎 ';
              else if (idx === 2) rankIcon = '🥇 ';
              
              div.innerHTML = `
                <span><strong>${rankIcon}#${idx + 1}</strong> ${player.name}</span>
                <span class="news-item-win">${player.victories} victorias</span>
              `;
              top3ListEl.appendChild(div);
            });
          }
        }
      }
    } catch (err) {
      console.warn('Failed to update Top 3 dashboard:', err);
    }
  }

  async updateDashboardRecentDuels() {
    try {
      const duelsListEl = document.getElementById('news-duels-list');
      if (!duelsListEl) return;

      duelsListEl.innerHTML = '<div class="news-loading">Cargando...</div>';

      const resRecent = await fetch(`./api/server_status.php?action=recent&type=${this.currentDuelsTab}`);
      if (resRecent.ok) {
        const dataRecent = await resRecent.json();
        duelsListEl.innerHTML = '';
        if (dataRecent.length === 0) {
          duelsListEl.innerHTML = '<div class="news-loading">No hay combates recientes</div>';
        } else {
          dataRecent.forEach(battle => {
            const div = document.createElement('div');
            div.className = 'news-item';
            
            let p1Subtext = '';
            let p2Subtext = '';
            if (battle.is_ranked) {
              const cat1 = battle.winner_category || 'Principiante';
              const lvl1 = battle.winner_level || 1;
              const cat2 = battle.loser_category || 'Principiante';
              const lvl2 = battle.loser_level || 1;

              const p1Lvl = cat1 === 'Maestro' ? '' : ` ${lvl1}`;
              const p2Lvl = cat2 === 'Maestro' ? '' : ` ${lvl2}`;
              p1Subtext = `<div style="font-size:0.7rem; color:var(--color-text-muted); margin-top:2px;">${cat1}${p1Lvl}</div>`;
              p2Subtext = `<div style="font-size:0.7rem; color:var(--color-text-muted); margin-top:2px;">${cat2}${p2Lvl}</div>`;
            }
            
            div.innerHTML = `
              <div style="text-align:left; flex: 1;">
                <span class="news-item-vs"><strong class="winner-highlight">${battle.winner_name}</strong> vs ${battle.loser_name}</span>
                <div style="display: flex; gap: 15px;">
                  ${p1Subtext}
                  ${p2Subtext}
                </div>
              </div>
            `;
            duelsListEl.appendChild(div);
          });
        }
      }
    } catch (err) {
      console.warn('Failed to update recent duels dashboard:', err);
    }
  }

  async logout() {
    localStorage.removeItem('pkmn_session_token');
    this.currentUser = null;
    window.CURRENT_USER_ID = null;

    const profileWidget = document.getElementById('menu-user-profile');
    if (profileWidget) profileWidget.style.display = 'none';

    this.navigateTo('login');
  }

  // Load and render Leaderboard Top 250
  async showLeaderboard() {
    try {
      const token = localStorage.getItem('pkmn_session_token');
      const headers = {};
      if (token) headers['Authorization'] = `Bearer ${token}`;

      const tbody = document.getElementById('leaderboard-tbody');
      tbody.innerHTML = '';

      const trophyImgEl = document.getElementById('leaderboard-user-avatar-trophy');
      const emojiEl = document.getElementById('leaderboard-user-avatar-emoji');
      const rankedDetailsEl = document.getElementById('leaderboard-user-ranked-details');
      const categoryEl = document.getElementById('leaderboard-user-category');
      const levelEl = document.getElementById('leaderboard-user-level');
      const victoriesLabelEl = document.getElementById('leaderboard-user-victories-label');
      
      const TROPHY_IMAGES = {
        'Principiante': 'Assets/Trofeos/1-Principiante-1-3.png',
        'Great': 'Assets/Trofeos/2-Great-1-4.png',
        'Experto': 'Assets/Trofeos/3-Experto-1-5.png',
        'Veterano': 'Assets/Trofeos/4-Veterano-1-5.png',
        'Ultra': 'Assets/Trofeos/5-Ultra-1-5.png',
        'Maestro': 'Assets/Trofeos/6-Maestro.png'
      };

      if (this.currentLeaderboardTab === 'ranked') {
        const catFilter = document.getElementById('select-ranked-filter-category').value || 'all';
        const lvlFilter = document.getElementById('select-ranked-filter-level').value || 'all';
        
        const res = await fetch(`./api/leaderboard.php?type=ranked&category=${catFilter}&level=${lvlFilter}`, { headers });
        if (!res.ok) throw new Error('Failed to fetch ranked leaderboard');
        
        const data = await res.json();
        const { leaderboard, summary, personal } = data;

        // 1. Update upper category count badges
        if (summary) {
          document.getElementById('count-cat-principiante').textContent = summary['Principiante'] || 0;
          document.getElementById('count-cat-great').textContent = summary['Great'] || 0;
          document.getElementById('count-cat-experto').textContent = summary['Experto'] || 0;
          document.getElementById('count-cat-veterano').textContent = summary['Veterano'] || 0;
          document.getElementById('count-cat-ultra').textContent = summary['Ultra'] || 0;
          document.getElementById('count-cat-maestro').textContent = summary['Maestro'] || 0;
        }

        // 2. Update metric header label
        document.getElementById('leaderboard-th-metric').textContent = 'Rendimiento';

        // 3. Update sidebar stats
        if (emojiEl) emojiEl.style.display = 'none';
        if (trophyImgEl) trophyImgEl.style.display = 'block';
        if (rankedDetailsEl) rankedDetailsEl.style.display = 'block';
        if (victoriesLabelEl) victoriesLabelEl.textContent = 'Victorias Ranked';

        const rankPosEl = document.getElementById('leaderboard-user-pos');
        const rankVicEl = document.getElementById('leaderboard-user-victories');
        const rankNameEl = document.getElementById('leaderboard-user-name');
        const rankEmailEl = document.getElementById('leaderboard-user-email');

        if (this.currentUser) {
          rankNameEl.textContent = this.currentUser.name;
          rankEmailEl.textContent = this.currentUser.email;
          if (personal) {
            rankPosEl.textContent = personal.position > 0 ? `#${personal.position}` : '#--';
            rankVicEl.textContent = personal.victories;
            if (categoryEl) categoryEl.textContent = personal.ranked_category;
            if (levelEl) levelEl.textContent = personal.ranked_category === 'Maestro' ? '' : `Nivel ${personal.ranked_level}`;
            if (trophyImgEl) trophyImgEl.src = TROPHY_IMAGES[personal.ranked_category] || TROPHY_IMAGES['Principiante'];
          }
        } else {
          rankNameEl.textContent = 'Invitado';
          rankEmailEl.textContent = 'Inicia sesión para ver tu rango';
          rankPosEl.textContent = '#--';
          rankVicEl.textContent = '0';
          if (categoryEl) categoryEl.textContent = 'Principiante';
          if (levelEl) levelEl.textContent = 'Nivel 1';
          if (trophyImgEl) trophyImgEl.src = TROPHY_IMAGES['Principiante'];
        }

        // 4. Render items
        if (leaderboard.length === 0) {
          const row = document.createElement('tr');
          row.innerHTML = `<td colspan="3" style="text-align: center; color: var(--color-text-muted); padding: 30px;">Ningún entrenador en este rango actualmente.</td>`;
          tbody.appendChild(row);
        } else {
          leaderboard.forEach((player, index) => {
            const row = document.createElement('tr');
            const trophyImg = TROPHY_IMAGES[player.ranked_category] || TROPHY_IMAGES['Principiante'];
            
            const badgeHtml = `<div style="display:flex; align-items:center; gap:8px;"><img class="ranked-trophy-cell-img" src="${trophyImg}" alt="Rango"> <span>#${index + 1}</span></div>`;
            
            const lvlText = player.ranked_category === 'Maestro' ? '' : ` - Nivel ${player.ranked_level}`;
            const coachHtml = `
              <strong>${player.name}</strong>
              <div style="font-size: 0.8rem; color: var(--color-text-muted); margin-top: 4px;">
                ${player.ranked_category}${lvlText} | Partidas Ranked: ${player.total_games || 0}
              </div>
            `;

            let performanceText = '';
            if (player.ranked_category === 'Maestro') {
              performanceText = `V: ${player.master_ranked_wins || 0}`;
            } else {
              const RANK_LIMITS = { 'Principiante': 3, 'Great': 4, 'Experto': 5, 'Veterano': 5, 'Ultra': 5 };
              const limit = RANK_LIMITS[player.ranked_category] || 3;
              performanceText = `Racha: ${player.consecutive_wins || 0}/${limit}`;
            }

            row.innerHTML = `
              <td style="padding: 15px; font-weight: 700;">${badgeHtml}</td>
              <td style="padding: 15px;">${coachHtml}</td>
              <td style="padding: 15px; text-align: right; font-weight: 700; color: #ffcb05;">${performanceText}</td>
            `;
            tbody.appendChild(row);
          });
        }
      } else {
        // General leaderboard path
        const res = await fetch('./api/leaderboard.php', { headers });
        if (!res.ok) throw new Error('Failed to fetch leaderboard list');

        const data = await res.json();
        const { leaderboard, personal } = data;

        // Reset metric header label
        document.getElementById('leaderboard-th-metric').textContent = 'Victorias';

        // Update sidebar stats
        if (emojiEl) emojiEl.style.display = 'block';
        if (trophyImgEl) trophyImgEl.style.display = 'none';
        if (rankedDetailsEl) rankedDetailsEl.style.display = 'none';
        if (victoriesLabelEl) victoriesLabelEl.textContent = 'Victorias';

        const rankPosEl = document.getElementById('leaderboard-user-pos');
        const rankVicEl = document.getElementById('leaderboard-user-victories');
        const rankNameEl = document.getElementById('leaderboard-user-name');
        const rankEmailEl = document.getElementById('leaderboard-user-email');

        if (this.currentUser) {
          rankNameEl.textContent = this.currentUser.name;
          rankEmailEl.textContent = this.currentUser.email;
          if (personal) {
            rankPosEl.textContent = personal.position > 0 ? `#${personal.position}` : '#--';
            rankVicEl.textContent = personal.victories;
            
            // Update leaderboard left sidebar emoji based on position
            let rankIcon = '⭐';
            const pos = personal.position;
            if (pos === 1) rankIcon = '👑';
            else if (pos === 2) rankIcon = '💎';
            else if (pos === 3) rankIcon = '🥇';
            else if (pos === 4) rankIcon = '🥈';
            else if (pos === 5) rankIcon = '🥉';
            else if (pos >= 6 && pos <= 250) rankIcon = '🏆';
            else rankIcon = '⭐';
            if (emojiEl) emojiEl.textContent = rankIcon;
          }
        } else {
          rankNameEl.textContent = 'Invitado';
          rankEmailEl.textContent = 'Inicia sesión para ver tu rango';
          rankPosEl.textContent = '#--';
          rankVicEl.textContent = '0';
        }

        if (leaderboard.length === 0) {
          const row = document.createElement('tr');
          row.innerHTML = `<td colspan="3" style="text-align: center; color: var(--color-text-muted); padding: 30px;">Ningún entrenador ha conseguido victorias aún.</td>`;
          tbody.appendChild(row);
        } else {
          leaderboard.forEach((player, index) => {
            const pos = index + 1;
            const row = document.createElement('tr');

            let rowClass = '';
            let badgeHtml = `${pos}`;

            if (pos === 1) {
              rowClass = 'rank-row-1';
              badgeHtml = `<span class="rank-badge platinum">👑 Platino</span>`;
            } else if (pos === 2) {
              rowClass = 'rank-row-2';
              badgeHtml = `<span class="rank-badge diamond">💎 Diamante</span>`;
            } else if (pos === 3) {
              rowClass = 'rank-row-3';
              badgeHtml = `<span class="rank-badge gold">🥇 Oro</span>`;
            } else if (pos === 4) {
              rowClass = 'rank-row-4';
              badgeHtml = `<span class="rank-badge silver">🥈 Plata</span>`;
            } else if (pos === 5) {
              rowClass = 'rank-row-5';
              badgeHtml = `<span class="rank-badge bronze">🥉 Bronce</span>`;
            } else if (pos >= 6 && pos <= 10) {
              rowClass = 'rank-row-challenger';
            }

            if (rowClass) row.className = rowClass;

            row.innerHTML = `
              <td style="padding: 15px; font-weight: 700;">${badgeHtml}</td>
              <td style="padding: 15px;">
                <strong>${player.name}</strong>
                <div style="font-size: 0.8rem; color: var(--color-text-muted); margin-top: 4px;">Partidas Normales: ${player.total_games || 0}</div>
              </td>
              <td style="padding: 15px; text-align: right; font-weight: 700; color: var(--color-primary);">${player.victories}</td>
            `;
            tbody.appendChild(row);
          });
        }
      }

      this.navigateTo('leaderboard');
    } catch (err) {
      console.error(err);
      await window.customAlert('Error de Conexión', 'Error de conexión al cargar la tabla de clasificación.');
    }
  }

  // Load and render private battle history
  async showHistory() {
    try {
      const token = localStorage.getItem('pkmn_session_token');
      if (!token) {
        await window.customAlert('Historial', 'Debes iniciar sesión para consultar tu historial.');
        return;
      }

      const res = await fetch('./api/history.php', {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) throw new Error('Failed to load private battles history');

      this.loadedHistory = await res.json();
      this.renderHistory();

      this.navigateTo('history');
    } catch (err) {
      console.error(err);
      await window.customAlert('Error de Conexión', 'Error de conexión al recuperar el historial.');
    }
  }

  renderHistory() {
    const history = this.loadedHistory || [];
    const tbody = document.getElementById('history-tbody');
    const emptyMsg = document.getElementById('history-empty-message');
    const searchInput = document.getElementById('input-history-search');
    const clearBtn = document.getElementById('btn-clear-history-search');

    if (tbody) tbody.innerHTML = '';

    const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';

    if (clearBtn) {
      clearBtn.style.display = searchTerm ? 'block' : 'none';
    }

    // 1. Filtrar por pestaña (normal vs ranked)
    let filtered = history.filter(battle => {
      const isRanked = !!battle.is_ranked;
      return this.currentHistoryTab === 'ranked' ? isRanked : !isRanked;
    });

    // 2. Filtrar por búsqueda si hay término
    if (searchTerm) {
      filtered = filtered.filter(battle => {
        // Rival
        const opponentMatch = battle.opponent_name.toLowerCase().includes(searchTerm);
        
        // Resultado ("won"/"lost" y traducido "ganado"/"perdido")
        const outcomeText = battle.result === 'won' ? 'ganado' : 'perdido';
        const outcomeMatch = outcomeText.includes(searchTerm) || battle.result.toLowerCase().includes(searchTerm);

        // Fecha formateada en es-ES
        const date = new Date(battle.created_at).toLocaleDateString('es-ES', {
          year: 'numeric', month: 'short', day: 'numeric',
          hour: '2-digit', minute: '2-digit'
        }).toLowerCase();
        const dateMatch = date.includes(searchTerm);

        return opponentMatch || outcomeMatch || dateMatch;
      });
    }

    if (!tbody) return;

    if (filtered.length === 0) {
      emptyMsg.style.display = 'block';
      if (searchTerm) {
        emptyMsg.textContent = 'No se encontraron combates que coincidan con la búsqueda.';
      } else {
        emptyMsg.textContent = this.currentHistoryTab === 'ranked'
          ? 'No has disputado ninguna batalla ranked todavía.'
          : 'No has disputado ninguna batalla online normal todavía.';
      }
    } else {
      emptyMsg.style.display = 'none';
      filtered.forEach(battle => {
        const row = document.createElement('tr');
        const outcomeClass = battle.result === 'won' ? 'won' : 'lost';
        const outcomeText = battle.result === 'won' ? 'Ganado' : 'Perdido';

        const mins = Math.floor(battle.duration / 60);
        const secs = battle.duration % 60;
        const durationText = `${mins}:${secs.toString().padStart(2, '0')} min`;

        const date = new Date(battle.created_at).toLocaleDateString('es-ES', {
          year: 'numeric', month: 'short', day: 'numeric',
          hour: '2-digit', minute: '2-digit'
        });

        let opponentDetailsHtml = '';
        if (battle.opponent_id) {
          opponentDetailsHtml = `<strong class="opponent-profile-link" style="color: var(--color-primary); cursor: pointer; text-decoration: underline;" data-opponent-id="${battle.opponent_id}">${battle.opponent_name}</strong>`;
        } else {
          opponentDetailsHtml = `<strong>${battle.opponent_name}</strong>`;
        }
        if (battle.is_ranked) {
          const oppCat = battle.opponent_category || 'Principiante';
          const oppLvl = battle.opponent_level || 1;
          const oppLvlText = oppCat === 'Maestro' ? '' : ` (Nivel ${oppLvl})`;
          opponentDetailsHtml += `<div style="font-size:0.75rem; color:var(--color-text-muted); margin-top:2px;">${oppCat}${oppLvlText}</div>`;
        }

        row.innerHTML = `
          <td style="padding: 15px;">${opponentDetailsHtml}</td>
          <td style="padding: 15px;"><span class="history-outcome ${outcomeClass}">${outcomeText}</span></td>
          <td style="padding: 15px;">${durationText}</td>
          <td style="padding: 15px; text-align: right; color: var(--color-text-muted);">${date}</td>
        `;
        tbody.appendChild(row);
      });

      tbody.querySelectorAll('.opponent-profile-link').forEach(link => {
        link.addEventListener('click', (e) => {
          const oppId = e.currentTarget.getAttribute('data-opponent-id');
          this.showPublicProfile(oppId);
        });
      });
    }
  }

  setupFetchInterceptor() {
    const originalFetch = window.fetch;
    window.fetch = async (resource, init = {}) => {
      const token = localStorage.getItem('pkmn_session_token');
      const urlStr = typeof resource === 'string' ? resource : (resource?.url || '');

      if (token && urlStr.includes('api/')) {
        init = init || {};
        if (!init.headers) {
          init.headers = {};
        }

        if (init.headers instanceof Headers) {
          if (!init.headers.has('Authorization')) init.headers.set('Authorization', `Bearer ${token}`);
          if (!init.headers.has('X-Authorization')) init.headers.set('X-Authorization', `Bearer ${token}`);
        } else if (Array.isArray(init.headers)) {
          init.headers.push(['Authorization', `Bearer ${token}`]);
          init.headers.push(['X-Authorization', `Bearer ${token}`]);
        } else {
          if (!init.headers['Authorization']) init.headers['Authorization'] = `Bearer ${token}`;
          if (!init.headers['X-Authorization']) init.headers['X-Authorization'] = `Bearer ${token}`;
        }
      }

      const response = await originalFetch(resource, init);
      if (response.status === 403) {
        const clone = response.clone();
        try {
          const body = await clone.json();
          if (body && body.error === 'Banned') {
            this.showBanBlocker(body.reason, body.expires_at);
          }
        } catch (e) {}
      }
      return response;
    };
  }

  showBanBlocker(reason, expiresAt) {
    localStorage.removeItem('pkmn_session_token');
    document.getElementById('ban-blocker-screen')?.remove();

    const formattedDate = expiresAt 
      ? new Date(expiresAt).toLocaleString('es-ES', { dateStyle: 'long', timeStyle: 'short' }) 
      : 'Permanente';

    const blocker = document.createElement('div');
    blocker.id = 'ban-blocker-screen';
    blocker.className = 'ban-blocker-overlay';
    blocker.innerHTML = `
      <div class="ban-blocker-card">
        <h2 class="ban-blocker-title">🚫 Cuenta Suspendida</h2>
        <p style="font-size: 1rem; margin-bottom: 20px; color: #fff;">Tu cuenta ha sido suspendida de PokeTCG Duel Arena por violar las normas del sistema.</p>
        <div style="background: rgba(0,0,0,0.4); border: 1.5px solid #ff453a; border-radius: 8px; padding: 15px; text-align: left; margin-bottom: 20px;">
          <div style="margin-bottom: 8px; font-size:0.9rem;"><strong>Expiración:</strong> <span style="color: #ff9f0a; font-weight: bold;">${formattedDate}</span></div>
          <div style="font-size:0.9rem;"><strong>Motivo:</strong> <span style="color: #ff453a; font-weight: bold;">${reason || 'Sin motivo especificado.'}</span></div>
        </div>
        <p style="font-size: 0.8rem; color: var(--color-text-muted);">Si consideras que esto es un error, por favor ponte en contacto con un administrador.</p>
      </div>
    `;
    document.body.appendChild(blocker);
  }

  showModerationScreen() {
    this.navigateTo('moderation');
    
    // Bind search input
    const searchInput = document.getElementById('input-mod-search');
    if (searchInput) {
      // Remover listeners anteriores reemplazando el nodo
      const newSearch = searchInput.cloneNode(true);
      searchInput.parentNode.replaceChild(newSearch, searchInput);
      
      newSearch.value = '';
      newSearch.addEventListener('input', () => {
        this.loadModerationUsers(newSearch.value);
      });
    }

    // Limpiar panel de detalles
    document.getElementById('mod-user-control-details').style.display = 'none';
    document.getElementById('mod-empty-state').style.display = 'flex';

    this.loadModerationUsers('');
  }

  async loadModerationUsers(query = '') {
    const listContainer = document.getElementById('mod-users-list');
    if (!listContainer) return;
    listContainer.innerHTML = '<div style="text-align:center; color:var(--color-text-muted); padding:20px;">Cargando usuarios...</div>';

    try {
      const token = localStorage.getItem('pkmn_session_token');
      const res = await fetch(`./api/admin.php?action=users&q=${encodeURIComponent(query)}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) throw new Error('Failed to load users');
      const users = await res.json();

      listContainer.innerHTML = '';
      if (users.length === 0) {
        listContainer.innerHTML = '<div style="text-align:center; color:var(--color-text-muted); padding:20px;">No se encontraron usuarios.</div>';
        return;
      }

      users.forEach(user => {
        const item = document.createElement('div');
        item.className = 'mod-user-item';
        
        let badgesHtml = '';
        if (user.is_deleted) {
          badgesHtml += '<span class="mod-badge deleted">Eliminado</span> ';
        } else {
          if (user.role === 'admin') badgesHtml += '<span class="mod-badge admin">Admin</span> ';
          else if (user.role === 'moderator') badgesHtml += '<span class="mod-badge moderator">Mod</span> ';
          else badgesHtml += '<span class="mod-badge user">User</span> ';

          if (user.is_mock) badgesHtml += '<span class="mod-badge mock">Mock</span> ';
          
          if (user.ban_expires_at) {
            const expires = new Date(user.ban_expires_at);
            if (expires > new Date()) {
              badgesHtml += '<span class="mod-badge banned">Banned</span>';
            }
          }
        }

        const coinsVal = Number(user.coins !== undefined ? user.coins : 500).toLocaleString();
        const ticketsVal = Number(user.booster_tickets !== undefined ? user.booster_tickets : 0).toLocaleString();

        item.innerHTML = `
          <div>
            <strong style="color:#fff; font-size:0.9rem;">${this.escapeHtml(user.name)}</strong>
            <div style="font-size:0.75rem; color:var(--color-text-muted); margin-top:2px;">${this.escapeHtml(user.email || user.id)}</div>
            <div style="font-size:0.75rem; margin-top:3px; display:flex; gap:8px;">
              <span style="color:#ffcb05; font-weight:700;">🪙 ${coinsVal}</span>
              <span style="color:#ff2d55; font-weight:700;">🎟️ ${ticketsVal}</span>
            </div>
          </div>
          <div style="display:flex; flex-direction:column; align-items:flex-end; gap:4px;">
            ${badgesHtml}
          </div>
        `;

        item.addEventListener('click', () => {
          document.querySelectorAll('.mod-user-item').forEach(i => i.classList.remove('active'));
          item.classList.add('active');
          this.selectModerationUser(user);
        });

        listContainer.appendChild(item);
      });
    } catch (e) {
      console.error(e);
      listContainer.innerHTML = '<div style="text-align:center; color:#ff453a; padding:20px;">Error al cargar la lista.</div>';
    }
  }

  escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  async selectModerationUser(user) {
    this.selectedModUser = user;

    // Mostrar panel y ocultar empty state
    document.getElementById('mod-empty-state').style.display = 'none';
    document.getElementById('mod-user-control-details').style.display = 'flex';

    // Rellenar información de cabecera
    document.getElementById('mod-detail-username').textContent = user.name;
    document.getElementById('mod-detail-user-id').textContent = `ID: ${user.id}`;

    // Badges
    const badgeContainer = document.getElementById('mod-user-badges');
    badgeContainer.innerHTML = '';
    
    if (user.is_deleted) {
      badgeContainer.innerHTML += '<span class="mod-badge deleted">Eliminado</span>';
    } else {
      if (user.role === 'admin') badgeContainer.innerHTML += '<span class="mod-badge admin">Admin</span>';
      else if (user.role === 'moderator') badgeContainer.innerHTML += '<span class="mod-badge moderator">Mod</span>';
      else badgeContainer.innerHTML += '<span class="mod-badge user">User</span>';

      if (user.is_mock) badgeContainer.innerHTML += '<span class="mod-badge mock">Mock</span>';
      if (user.ban_expires_at && new Date(user.ban_expires_at) > new Date()) {
        badgeContainer.innerHTML += '<span class="mod-badge banned">Banned</span>';
      }
    }

    // Configurar pestañas: Consola de Edición disponible para cualquier usuario (real o mock) si quien modera es Admin
    const isAdmin = this.currentUser && this.currentUser.role === 'admin';
    const tabEditorBtn = document.getElementById('btn-tab-mock-editor');
    if (isAdmin && !user.is_deleted) {
      tabEditorBtn.style.display = 'block';
    } else {
      tabEditorBtn.style.display = 'none';
    }

    // Vincular click de tabs
    document.querySelectorAll('.mod-tab-btn').forEach(btn => {
      // Re-bind click
      const newBtn = btn.cloneNode(true);
      btn.parentNode.replaceChild(newBtn, btn);

      newBtn.addEventListener('click', (e) => {
        const targetTab = e.currentTarget.getAttribute('data-tab');
        document.querySelectorAll('.mod-tab-btn').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.mod-tab-pane').forEach(p => p.style.display = 'none');
        
        newBtn.classList.add('active');
        const content = document.getElementById(`mod-tab-content-${targetTab}`);
        if (content) {
          content.style.display = 'flex';
          content.classList.add('active');
          if (targetTab === 'history-inspect') {
            this.loadUserHistoryForModerator(user.id);
          }
        }
      });
    });

    // Activar pestaña de Moderación por defecto
    const firstTab = document.querySelector('.mod-tab-btn[data-tab="moderation"]');
    if (firstTab) firstTab.click();

    // Rellenar Pestaña Moderación
    this.updateModerationTabInfo(user);

    // Si es Admin y la cuenta no está eliminada, precargar la Consola de Edición (reales y mock)
    if (isAdmin && !user.is_deleted) {
      this.loadMockEditorTabInfo(user);
    }
  }

  updateModerationTabInfo(user) {
    const infoContainer = document.getElementById('mod-ban-status-info');
    if (!infoContainer) return;

    if (user.is_deleted) {
      infoContainer.innerHTML = '<span style="color:#95a5a6; font-weight:bold;">CUENTA ELIMINADA</span>';
      document.getElementById('btn-apply-ban').disabled = true;
      document.getElementById('btn-delete-user-mod').disabled = true;
      return;
    }

    document.getElementById('btn-apply-ban').disabled = false;
    document.getElementById('btn-delete-user-mod').disabled = false;

    let isCurrentlyBanned = false;
    if (user.ban_expires_at) {
      const expires = new Date(user.ban_expires_at);
      if (expires > new Date()) {
        isCurrentlyBanned = true;
        const formattedDate = expires.toLocaleString();
        infoContainer.innerHTML = `
          <div style="color:#ff453a; font-weight:bold; margin-bottom: 5px;">SUSPENDIDO (BAN ACTIVO)</div>
          <div><strong>Expiración:</strong> ${this.escapeHtml(formattedDate)}</div>
          <div style="margin-top:4px;"><strong>Motivo:</strong> ${this.escapeHtml(user.ban_reason || 'Sin motivo especificado.')}</div>
        `;
      }
    }

    if (!isCurrentlyBanned) {
      infoContainer.innerHTML = '<span style="color:#2ecc71; font-weight:bold;">ACTIVO / SIN RESTRICCIONES</span>';
    }

    // Configurar listener para Aplicar Ban
    const banBtn = document.getElementById('btn-apply-ban');
    const newBanBtn = banBtn.cloneNode(true);
    banBtn.parentNode.replaceChild(newBanBtn, banBtn);

    newBanBtn.addEventListener('click', async () => {
      const duration = parseInt(document.getElementById('select-ban-duration').value);
      const reason = document.getElementById('input-ban-reason').value;

      try {
        const token = localStorage.getItem('pkmn_session_token');
        const res = await fetch('./api/admin.php?action=ban', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
          },
          body: JSON.stringify({ userId: user.id, durationHours: duration, reason })
        });
        if (res.ok) {
          await window.customAlert('Moderación', 'Estado de suspensión actualizado con éxito.');
          // Recargar lista y seleccionar de nuevo
          await this.loadModerationUsers(document.getElementById('input-mod-search')?.value || '');
          // Obtener datos frescos del usuario
          const uDb = await fetch(`./api/user.php?action=public_profile&id=${user.id}`, { headers: { 'Authorization': `Bearer ${token}` } }).then(r => r.json());
          if (uDb && uDb.profile) {
            this.selectModerationUser(uDb.profile);
          }
        } else {
          const err = await res.json();
          window.customAlert('Error', err.error || 'No se pudo aplicar el baneo.');
        }
      } catch (err) {
        console.error(err);
        window.customAlert('Error', 'Error de red al aplicar la suspensión.');
      }
    });

    // Configurar Gestión de Economía (Solo Admin)
    const inputCoins = document.getElementById('input-mod-user-coins');
    const inputTickets = document.getElementById('input-mod-user-tickets');
    const updateEconomyBtn = document.getElementById('btn-update-user-economy');
    const quickCoinsBtn = document.getElementById('btn-quick-add-coins-1000');
    const quickTicketsBtn = document.getElementById('btn-quick-add-tickets-5');
    const economyPanel = document.getElementById('mod-economy-management-panel');

    if (inputCoins && inputTickets && updateEconomyBtn) {
      inputCoins.value = user.coins !== undefined ? user.coins : 500;
      inputTickets.value = user.booster_tickets !== undefined ? user.booster_tickets : 0;

      if (this.currentUser && this.currentUser.role === 'admin') {
        inputCoins.disabled = false;
        inputTickets.disabled = false;
        updateEconomyBtn.disabled = false;
        if (economyPanel) economyPanel.style.opacity = 1;

        // Botón Guardar Monedas y Tickets
        const newUpdateEconomyBtn = updateEconomyBtn.cloneNode(true);
        updateEconomyBtn.parentNode.replaceChild(newUpdateEconomyBtn, updateEconomyBtn);

        newUpdateEconomyBtn.addEventListener('click', async () => {
          const newCoins = parseInt(inputCoins.value) || 0;
          const newTickets = parseInt(inputTickets.value) || 0;

          try {
            const token = localStorage.getItem('pkmn_session_token');
            const res = await fetch('./api/admin.php?action=economy', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`
              },
              body: JSON.stringify({ userId: user.id, coins: newCoins, boosterTickets: newTickets })
            });

            if (res.ok) {
              await window.customAlert('Administración', `Saldo actualizado para ${user.name}: ${newCoins.toLocaleString()} 🪙 monedas y ${newTickets} 🎟️ tickets.`);
              user.coins = newCoins;
              user.booster_tickets = newTickets;
              
              // Si el admin editó su propia cuenta, actualizar estado local y UI de la tienda
              if (this.currentUser && this.currentUser.id === user.id) {
                this.userCoins = newCoins;
                this.userBoosterTickets = newTickets;
                if (this.shopController) {
                  this.shopController.updateCoinsDisplay();
                }
              }

              // Recargar lista de moderación
              await this.loadModerationUsers(document.getElementById('input-mod-search')?.value || '');
            } else {
              const err = await res.json();
              window.customAlert('Error', err.error || 'No se pudo actualizar el saldo.');
            }
          } catch (err) {
            console.error(err);
            window.customAlert('Error', 'Error de red al actualizar saldo.');
          }
        });

        // Botones de incremento rápido (+1000 monedas / +5 tickets)
        if (quickCoinsBtn) {
          const newQuickCoins = quickCoinsBtn.cloneNode(true);
          quickCoinsBtn.parentNode.replaceChild(newQuickCoins, quickCoinsBtn);
          newQuickCoins.addEventListener('click', () => {
            inputCoins.value = (parseInt(inputCoins.value) || 0) + 1000;
            inputCoins.style.borderColor = '#ffcb05';
          });
        }

        if (quickTicketsBtn) {
          const newQuickTickets = quickTicketsBtn.cloneNode(true);
          quickTicketsBtn.parentNode.replaceChild(newQuickTickets, quickTicketsBtn);
          newQuickTickets.addEventListener('click', () => {
            inputTickets.value = (parseInt(inputTickets.value) || 0) + 5;
            inputTickets.style.borderColor = '#ff2d55';
          });
        }
      } else {
        inputCoins.disabled = true;
        inputTickets.disabled = true;
        updateEconomyBtn.disabled = true;
        if (economyPanel) economyPanel.style.opacity = 0.5;
        updateEconomyBtn.title = 'Requiere privilegios de Administrador.';
      }
    }

    // Configurar Zona de Peligro: Delete
    const delBtn = document.getElementById('btn-delete-user-mod');
    const newDelBtn = delBtn.cloneNode(true);
    delBtn.parentNode.replaceChild(newDelBtn, delBtn);

    // Solo admin puede borrar
    if (this.currentUser && this.currentUser.role !== 'admin') {
      newDelBtn.disabled = true;
      newDelBtn.style.opacity = 0.5;
      newDelBtn.title = 'Requiere privilegios de Administrador.';
    } else {
      newDelBtn.disabled = false;
      newDelBtn.style.opacity = 1;
      newDelBtn.addEventListener('click', async () => {
        const confirm = window.confirm(`¿Estás completamente seguro de que deseas eliminar la cuenta de: ${user.name}?\nEsta acción es destructiva y limpiará sus mazos e historial.`);
        if (!confirm) return;

        try {
          const token = localStorage.getItem('pkmn_session_token');
          const res = await fetch(`./api/admin.php?action=delete&id=${user.id}`, {
            method: 'DELETE',
            headers: { 'Authorization': `Bearer ${token}` }
          });
          if (res.ok) {
            await window.customAlert('Administración', 'Usuario eliminado lógicamente con éxito.');
            this.showModerationScreen();
          } else {
            const err = await res.json();
            window.customAlert('Error', err.error || 'No se pudo eliminar al usuario.');
          }
        } catch (err) {
          console.error(err);
          window.customAlert('Error', 'Error de red al intentar eliminar la cuenta.');
        }
      });
    }

    // Configurar control de Rol de Usuario (Solo Admin)
    const selectRole = document.getElementById('select-user-role');
    const updateRoleBtn = document.getElementById('btn-update-role');
    const rolePanel = document.getElementById('mod-role-management-panel');

    if (selectRole && updateRoleBtn) {
      selectRole.value = user.role || 'user';

      if (this.currentUser && this.currentUser.role === 'admin') {
        selectRole.disabled = false;
        updateRoleBtn.disabled = false;
        if (rolePanel) rolePanel.style.opacity = 1;

        const newUpdateRoleBtn = updateRoleBtn.cloneNode(true);
        updateRoleBtn.parentNode.replaceChild(newUpdateRoleBtn, updateRoleBtn);

        newUpdateRoleBtn.addEventListener('click', async () => {
          const selectedRole = selectRole.value;
          try {
            const token = localStorage.getItem('pkmn_session_token');
            const res = await fetch('./api/admin.php?action=role', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`
              },
              body: JSON.stringify({ userId: user.id, role: selectedRole })
            });

            if (res.ok) {
              await window.customAlert('Administración', `Rol de usuario actualizado a "${selectedRole}".`);
              // Recargar lista y seleccionar de nuevo
              await this.loadModerationUsers(document.getElementById('input-mod-search')?.value || '');
              const uDb = await fetch(`./api/user.php?action=public_profile&id=${user.id}`, { headers: { 'Authorization': `Bearer ${token}` } }).then(r => r.json());
              if (uDb && uDb.profile) {
                this.selectModerationUser(uDb.profile);
              }
            } else {
              const err = await res.json();
              window.customAlert('Error', err.error || 'No se pudo actualizar el rol.');
            }
          } catch (err) {
            console.error(err);
            window.customAlert('Error', 'Error de red al actualizar el rol.');
          }
        });
      } else {
        selectRole.disabled = true;
        updateRoleBtn.disabled = true;
        if (rolePanel) rolePanel.style.opacity = 0.5;
        updateRoleBtn.title = 'Requiere privilegios de Administrador.';
      }
    }
  }

  async loadMockEditorTabInfo(user) {
    try {
      const token = localStorage.getItem('pkmn_session_token');
      const res = await fetch(`./api/user.php?action=public_profile&id=${encodeURIComponent(user.id)}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) throw new Error('Failed to load user editor details');
      const { profile, emblems } = await res.json();

      // 1. Estadísticas
      document.getElementById('mock-edit-name').value = profile.name || '';
      document.getElementById('mock-edit-victories').value = profile.victories || 0;
      document.getElementById('mock-edit-coins').value = profile.coins !== undefined ? profile.coins : 500;
      document.getElementById('mock-edit-tickets').value = profile.booster_tickets !== undefined ? profile.booster_tickets : 0;
      document.getElementById('mock-edit-casual-played').value = profile.casual_played || 0;
      document.getElementById('mock-edit-casual-won').value = profile.casual_won || 0;
      document.getElementById('mock-edit-ranked-played').value = profile.ranked_played || 0;
      document.getElementById('mock-edit-ranked-won').value = profile.ranked_won || 0;
      document.getElementById('mock-edit-ranked-category').value = profile.ranked_category || 'Principiante';
      document.getElementById('mock-edit-ranked-level').value = profile.ranked_level || 1;
      document.getElementById('mock-edit-consecutive-wins').value = profile.consecutive_wins || 0;
      document.getElementById('mock-edit-consecutive-losses').value = profile.consecutive_losses || 0;
      document.getElementById('mock-edit-max-damage').value = profile.max_damage || 0;
      document.getElementById('mock-edit-master-ranked-wins').value = profile.master_ranked_wins || 0;

      // Configurar guardado de estadísticas
      const saveStatsBtn = document.getElementById('btn-save-mock-stats');
      const newSaveStatsBtn = saveStatsBtn.cloneNode(true);
      saveStatsBtn.parentNode.replaceChild(newSaveStatsBtn, saveStatsBtn);

      newSaveStatsBtn.addEventListener('click', async () => {
        const statsData = {
          name: document.getElementById('mock-edit-name').value.trim(),
          victories: Math.max(0, parseInt(document.getElementById('mock-edit-victories').value, 10) || 0),
          coins: Math.max(0, parseInt(document.getElementById('mock-edit-coins').value, 10) || 0),
          booster_tickets: Math.max(0, parseInt(document.getElementById('mock-edit-tickets').value, 10) || 0),
          casual_played: Math.max(0, parseInt(document.getElementById('mock-edit-casual-played').value, 10) || 0),
          casual_won: Math.max(0, parseInt(document.getElementById('mock-edit-casual-won').value, 10) || 0),
          ranked_played: Math.max(0, parseInt(document.getElementById('mock-edit-ranked-played').value, 10) || 0),
          ranked_won: Math.max(0, parseInt(document.getElementById('mock-edit-ranked-won').value, 10) || 0),
          ranked_category: document.getElementById('mock-edit-ranked-category').value,
          ranked_level: Math.max(1, parseInt(document.getElementById('mock-edit-ranked-level').value, 10) || 1),
          consecutive_wins: Math.max(0, parseInt(document.getElementById('mock-edit-consecutive-wins').value, 10) || 0),
          consecutive_losses: Math.max(0, parseInt(document.getElementById('mock-edit-consecutive-losses').value, 10) || 0),
          max_damage: Math.max(0, parseInt(document.getElementById('mock-edit-max-damage').value, 10) || 0),
          master_ranked_wins: Math.max(0, parseInt(document.getElementById('mock-edit-master-ranked-wins').value, 10) || 0)
        };

        if (!statsData.name) {
          window.customAlert('Error', 'El nombre en pantalla no puede estar vacío.');
          return;
        }

        try {
          newSaveStatsBtn.disabled = true;
          const sRes = await fetch('./api/admin.php?action=user_stats', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${token}`
            },
            body: JSON.stringify({ userId: user.id, statsData })
          });
          if (sRes.ok) {
            const payload = await sRes.json();
            const updatedUser = payload.user || statsData;
            user.name = updatedUser.name;
            user.coins = statsData.coins;
            user.booster_tickets = statsData.booster_tickets;

            // Sincronizar cabecera y panel de economía de la pestaña Moderación
            const detailNameEl = document.getElementById('mod-detail-username');
            if (detailNameEl) detailNameEl.textContent = user.name;
            const modCoinsInput = document.getElementById('input-mod-user-coins');
            const modTicketsInput = document.getElementById('input-mod-user-tickets');
            if (modCoinsInput) modCoinsInput.value = statsData.coins;
            if (modTicketsInput) modTicketsInput.value = statsData.booster_tickets;

            // Si el admin editó su propia cuenta, reflejar cambios en la sesión local
            if (this.currentUser && this.currentUser.id === user.id) {
              this.currentUser.name = user.name;
              this.userCoins = statsData.coins;
              this.userBoosterTickets = statsData.booster_tickets;
              const menuNameEl = document.getElementById('menu-user-name');
              if (menuNameEl) menuNameEl.textContent = user.name;
              if (this.shopController) {
                this.shopController.updateCoinsDisplay();
              }
            }

            await window.customAlert('Editor de Usuario', 'Estadísticas actualizadas con éxito.');
            this.loadModerationUsers(document.getElementById('input-mod-search')?.value || '');
          } else {
            const err = await sRes.json();
            window.customAlert('Error', err.error || 'Fallo al guardar estadísticas.');
          }
        } catch (e) {
          console.error(e);
          window.customAlert('Error', 'Error de red al guardar estadísticas.');
        } finally {
          newSaveStatsBtn.disabled = false;
        }
      });

      // 2. Cosméticos Ampliados (Avatares, Monedas, Fundas y Cajas de Mazo)
      const [iconsRes, coinsRes, sleevesRes, decksRes] = await Promise.all([
        fetch('./api/cosmetics.php?action=icons', { headers: { 'Authorization': `Bearer ${token}` } }),
        fetch('./api/cosmetics.php?action=coins', { headers: { 'Authorization': `Bearer ${token}` } }),
        fetch('./api/cosmetics.php?action=sleeves', { headers: { 'Authorization': `Bearer ${token}` } }),
        fetch('./api/cosmetics.php?action=decks', { headers: { 'Authorization': `Bearer ${token}` } })
      ]);
      const cosmeticsCatalog = {
        Icons: (await iconsRes.json()).sort(),
        Coins: (await coinsRes.json()).sort(),
        Sleeves: (await sleevesRes.json()).sort(),
        Decks: (await decksRes.json()).sort()
      };

      const selectedCosmetics = new Set();
      if (profile.unlocked_cosmetics) {
        try {
          const parsed = typeof profile.unlocked_cosmetics === 'string'
            ? JSON.parse(profile.unlocked_cosmetics)
            : profile.unlocked_cosmetics;
          const flat = Array.isArray(parsed)
            ? parsed
            : Object.values(parsed || {}).flat();
          flat.forEach(item => { if (typeof item === 'string') selectedCosmetics.add(item); });
        } catch (e) {}
      }

      const checkGrid = document.getElementById('mock-cosmetics-checkboxes-grid');
      let activeCosmCategory = 'Icons';

      const renderCosmeticsCategory = (cat) => {
        activeCosmCategory = cat;
        checkGrid.innerHTML = '';
        const items = cosmeticsCatalog[cat] || [];
        if (items.length === 0) {
          checkGrid.innerHTML = '<div style="grid-column:1/-1; text-align:center; color:var(--color-text-muted); font-size:0.75rem; padding:12px;">Sin elementos disponibles.</div>';
          return;
        }
        items.forEach(file => {
          const assetPath = `${cat}/${file}`;
          const checked = selectedCosmetics.has(assetPath) ? 'checked' : '';
          const safePath = this.escapeHtml(assetPath);
          const safeLabel = this.escapeHtml(file.replace(/\.[^.]+$/, '').replace(/-/g, ' '));
          const wrapper = document.createElement('label');
          wrapper.style.display = 'flex';
          wrapper.style.alignItems = 'center';
          wrapper.style.gap = '6px';
          wrapper.style.color = '#fff';
          wrapper.style.fontSize = '0.72rem';
          wrapper.style.cursor = 'pointer';
          wrapper.innerHTML = `
            <input type="checkbox" class="cosmetic-chk" value="${safePath}" ${checked}>
            <img src="Assets/${safePath}" style="width:26px; height:26px; object-fit:contain; flex-shrink:0;">
            <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${safeLabel}</span>
          `;
          wrapper.querySelector('input').addEventListener('change', (ev) => {
            if (ev.target.checked) selectedCosmetics.add(assetPath);
            else selectedCosmetics.delete(assetPath);
          });
          checkGrid.appendChild(wrapper);
        });
      };

      // Vincular sub-pestañas de cosméticos
      const subtabsContainer = document.getElementById('admin-cosmetics-subtabs');
      if (subtabsContainer) {
        const subBtns = Array.from(subtabsContainer.querySelectorAll('.admin-cosm-subtab'));
        subBtns.forEach(b => {
          const cloned = b.cloneNode(true);
          b.parentNode.replaceChild(cloned, b);
        });
        const freshSubBtns = Array.from(subtabsContainer.querySelectorAll('.admin-cosm-subtab'));
        const updateSubtabStyles = (activeCat) => {
          freshSubBtns.forEach(btn => {
            const isAct = btn.getAttribute('data-cat') === activeCat;
            btn.classList.toggle('active', isAct);
            btn.style.borderColor = isAct ? 'var(--color-primary)' : 'var(--color-border)';
            btn.style.background = isAct ? 'rgba(255,203,5,0.15)' : 'rgba(255,255,255,0.04)';
            btn.style.color = isAct ? '#fff' : 'var(--color-text-muted)';
          });
        };
        freshSubBtns.forEach(btn => {
          btn.addEventListener('click', () => {
            const cat = btn.getAttribute('data-cat');
            updateSubtabStyles(cat);
            renderCosmeticsCategory(cat);
          });
        });
        updateSubtabStyles('Icons');
      }
      renderCosmeticsCategory('Icons');

      // Botones rápidos marcar / limpiar categoría actual
      const selectCatBtn = document.getElementById('btn-admin-cosmetics-select-cat');
      if (selectCatBtn) {
        const newSelCat = selectCatBtn.cloneNode(true);
        selectCatBtn.parentNode.replaceChild(newSelCat, selectCatBtn);
        newSelCat.addEventListener('click', () => {
          (cosmeticsCatalog[activeCosmCategory] || []).forEach(f => selectedCosmetics.add(`${activeCosmCategory}/${f}`));
          renderCosmeticsCategory(activeCosmCategory);
        });
      }
      const clearCatBtn = document.getElementById('btn-admin-cosmetics-clear-cat');
      if (clearCatBtn) {
        const newClrCat = clearCatBtn.cloneNode(true);
        clearCatBtn.parentNode.replaceChild(newClrCat, clearCatBtn);
        newClrCat.addEventListener('click', () => {
          (cosmeticsCatalog[activeCosmCategory] || []).forEach(f => selectedCosmetics.delete(`${activeCosmCategory}/${f}`));
          renderCosmeticsCategory(activeCosmCategory);
        });
      }

      // Configurar guardado de cosméticos (todos los seleccionados de las 4 categorías)
      const saveCosmBtn = document.getElementById('btn-save-mock-cosmetics');
      const newSaveCosmBtn = saveCosmBtn.cloneNode(true);
      saveCosmBtn.parentNode.replaceChild(newSaveCosmBtn, saveCosmBtn);

      newSaveCosmBtn.addEventListener('click', async () => {
        const list = Array.from(selectedCosmetics);

        try {
          newSaveCosmBtn.disabled = true;
          const cRes = await fetch('./api/admin.php?action=user_cosmetics', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${token}`
            },
            body: JSON.stringify({ userId: user.id, cosmetics: list })
          });
          if (cRes.ok) {
            const cData = await cRes.json();
            await window.customAlert('Editor de Usuario', 'Cosméticos del perfil actualizados.');
            if (this.currentUser && this.currentUser.id === user.id) {
              this.currentUser.unlocked_cosmetics = cData.cosmetics || list;
              if (cData.avatar) {
                this.currentUser.avatar = cData.avatar;
                const menuAvatar = document.getElementById('menu-user-avatar');
                if (menuAvatar) menuAvatar.src = `Assets/${cData.avatar}`;
              }
            }
          } else {
            const err = await cRes.json();
            window.customAlert('Error', err.error || 'Fallo al guardar cosméticos.');
          }
        } catch (e) {
          console.error(e);
          window.customAlert('Error', 'Error de red al guardar cosméticos.');
        } finally {
          newSaveCosmBtn.disabled = false;
        }
      });

      // 3. Emblemas
      const emblemListContainer = document.getElementById('mock-emblems-editor-list');
      emblemListContainer.innerHTML = '';

      emblems.forEach(emblem => {
        const card = document.createElement('div');
        card.style.display = 'flex';
        card.style.alignItems = 'center';
        card.style.justifyContent = 'space-between';
        card.style.background = 'rgba(255,255,255,0.01)';
        card.style.border = '1px solid rgba(255,255,255,0.03)';
        card.style.padding = '8px';
        card.style.borderRadius = '6px';
        card.style.gap = '15px';

        const isUnl = emblem.unlocked_at !== null;
        const safeEmblemId = this.escapeHtml(emblem.emblem_id);
        const safeDesc = this.escapeHtml(emblem.description);
        const safeImg = this.escapeHtml(emblem.image_file);
        
        card.innerHTML = `
          <div style="display:flex; align-items:center; gap:8px; flex:1; min-width:0;">
            <img src="Assets/emblems/Jugador/${safeImg}" style="width:24px; height:24px; object-fit:contain; ${isUnl ? '' : 'filter:grayscale(1); opacity:0.5;'}">
            <div style="min-width:0; flex:1;">
              <div style="font-size:0.75rem; font-weight:bold; color:#fff; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${safeEmblemId}</div>
              <div style="font-size:0.6rem; color:var(--color-text-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${safeDesc}</div>
            </div>
          </div>
          <div style="display:flex; align-items:center; gap:10px;">
            <div style="display:flex; align-items:center; gap:4px;">
              <span style="font-size:0.65rem; color:var(--color-text-muted);">Prog:</span>
              <input type="number" min="0" class="emblem-prog-val" value="${Number(emblem.progress) || 0}" data-emblem="${safeEmblemId}" data-target="${Number(emblem.target_value) || 0}" style="width:50px; padding:4px; font-size:0.7rem; background:rgba(0,0,0,0.4); border:1px solid var(--color-border); border-radius:4px; color:#fff; text-align:center;">
              <span style="font-size:0.65rem; color:var(--color-text-muted);">/ ${Number(emblem.target_value) || 0}</span>
            </div>
            <label style="display:flex; align-items:center; gap:3px; cursor:pointer; font-size:0.65rem; color:#fff;">
              <input type="checkbox" class="emblem-unlocked-chk" data-emblem="${safeEmblemId}" ${isUnl ? 'checked' : ''}> Habilitar
            </label>
            <button class="btn-save-single-emblem" data-emblem="${safeEmblemId}" style="padding:4px 8px; font-size:0.65rem; background:var(--color-primary); color:#000; font-weight:bold; border:none; border-radius:4px; cursor:pointer;">Guardar</button>
          </div>
        `;

        // Guardar emblema individual
        card.querySelector('.btn-save-single-emblem').addEventListener('click', async (e) => {
          const btn = e.currentTarget;
          const embId = btn.getAttribute('data-emblem');
          const progInput = card.querySelector('.emblem-prog-val');
          const unlChk = card.querySelector('.emblem-unlocked-chk');

          const progressVal = Math.max(0, parseInt(progInput.value, 10) || 0);
          const isUnlockedVal = unlChk.checked ? 1 : 0;

          try {
            btn.disabled = true;
            const eRes = await fetch('./api/admin.php?action=user_emblem', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`
              },
              body: JSON.stringify({ userId: user.id, emblemId: embId, progress: progressVal, isUnlocked: isUnlockedVal })
            });
            if (eRes.ok) {
              await window.customAlert('Editor de Usuario', `Emblema "${embId}" actualizado.`);
              this.loadMockEditorTabInfo(user);
            } else {
              const err = await eRes.json();
              window.customAlert('Error', err.error || 'No se pudo actualizar el emblema.');
            }
          } catch (err) {
            console.error(err);
            window.customAlert('Error', 'Error de red al actualizar el emblema.');
          } finally {
            btn.disabled = false;
          }
        });

        emblemListContainer.appendChild(card);
      });

      // Configurar botones masivos "Habilitar Todos" y "Bloquear Todos" en una sola petición batch
      const unlockAllBtn = document.getElementById('btn-mock-unlock-all-emblems');
      const newUnlockAll = unlockAllBtn.cloneNode(true);
      unlockAllBtn.parentNode.replaceChild(newUnlockAll, unlockAllBtn);

      const lockAllBtn = document.getElementById('btn-mock-lock-all-emblems');
      const newLockAll = lockAllBtn.cloneNode(true);
      lockAllBtn.parentNode.replaceChild(newLockAll, lockAllBtn);

      const runBatchEmblems = async (mode, confirmText, successText) => {
        if (!window.confirm(confirmText)) return;
        try {
          newUnlockAll.disabled = true;
          newLockAll.disabled = true;
          const bRes = await fetch('./api/admin.php?action=user_emblems_batch', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
            body: JSON.stringify({ userId: user.id, mode })
          });
          if (bRes.ok) {
            await window.customAlert('Editor de Usuario', successText);
            this.loadMockEditorTabInfo(user);
          } else {
            const err = await bRes.json();
            window.customAlert('Error', err.error || 'No se pudieron actualizar los emblemas.');
          }
        } catch (e) {
          console.error(e);
          window.customAlert('Error', 'Error de red al actualizar los emblemas.');
        } finally {
          newUnlockAll.disabled = false;
          newLockAll.disabled = false;
        }
      };

      newUnlockAll.addEventListener('click', () => {
        runBatchEmblems(
          'unlock_all',
          `¿Habilitar los ${emblems.length} emblemas como logrados al 100% de manera masiva?`,
          'Todos los emblemas se han desbloqueado con éxito.'
        );
      });

      newLockAll.addEventListener('click', () => {
        runBatchEmblems(
          'lock_all',
          `¿Restablecer los ${emblems.length} emblemas a 0 progreso y estado bloqueado de manera masiva?`,
          'Todos los emblemas se han bloqueado con éxito.'
        );
      });

      // 4. Editor de Colección de Cartas (user_cards)
      this.loadAdminCardsEditor(user);

    } catch (e) {
      console.error(e);
    }
  }

  async loadAdminCardsEditor(user) {
    const setSelect = document.getElementById('admin-cards-set-select');
    const searchInput = document.getElementById('admin-cards-search');
    const listContainer = document.getElementById('admin-cards-editor-list');
    const counterEl = document.getElementById('admin-cards-set-counter');
    const unlockSetBtn = document.getElementById('btn-admin-unlock-set');
    const lockSetBtn = document.getElementById('btn-admin-lock-set');
    if (!setSelect || !listContainer) return;

    const token = localStorage.getItem('pkmn_session_token');
    if (!this._adminSetCardsCache) this._adminSetCardsCache = {};

    listContainer.innerHTML = '<div style="text-align:center; color:var(--color-text-muted); font-size:0.78rem; padding:14px;">Cargando colección...</div>';

    try {
      const colRes = await fetch(`./api/admin.php?action=user_collection&id=${encodeURIComponent(user.id)}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!colRes.ok) throw new Error('Failed to load user collection');
      const { unlockedCardIds, sets } = await colRes.json();
      const ownedSet = new Set(unlockedCardIds || []);

      // Clonar controles para limpiar listeners previos
      const freshSelect = setSelect.cloneNode(false);
      setSelect.parentNode.replaceChild(freshSelect, setSelect);
      const freshSearch = searchInput.cloneNode(true);
      freshSearch.value = '';
      searchInput.parentNode.replaceChild(freshSearch, searchInput);
      const freshUnlockSet = unlockSetBtn.cloneNode(true);
      unlockSetBtn.parentNode.replaceChild(freshUnlockSet, unlockSetBtn);
      const freshLockSet = lockSetBtn.cloneNode(true);
      lockSetBtn.parentNode.replaceChild(freshLockSet, lockSetBtn);

      sets.forEach(s => {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = `${s.name} (${s.id})`;
        freshSelect.appendChild(opt);
      });

      let currentSetCards = [];

      const syncSelfCollection = () => {
        if (this.currentUser && this.currentUser.id === user.id) {
          this.userCollection = new Set(ownedSet);
        }
      };

      const renderCardsList = () => {
        const q = freshSearch.value.trim().toLowerCase();
        const filtered = q
          ? currentSetCards.filter(c => (c.name || '').toLowerCase().includes(q) || (c.id || '').toLowerCase().includes(q))
          : currentSetCards;

        const ownedInSet = currentSetCards.reduce((acc, c) => acc + (ownedSet.has(c.id) ? 1 : 0), 0);
        if (counterEl) {
          counterEl.textContent = `(${ownedInSet}/${currentSetCards.length} en set · ${ownedSet.size} total)`;
        }

        listContainer.innerHTML = '';
        if (filtered.length === 0) {
          listContainer.innerHTML = '<div style="text-align:center; color:var(--color-text-muted); font-size:0.75rem; padding:12px;">No se encontraron cartas con ese filtro.</div>';
          return;
        }

        filtered.forEach(card => {
          const isOwned = ownedSet.has(card.id);
          const row = document.createElement('div');
          row.style.display = 'flex';
          row.style.alignItems = 'center';
          row.style.justifyContent = 'space-between';
          row.style.padding = '6px 8px';
          row.style.background = isOwned ? 'rgba(46,204,113,0.08)' : 'rgba(255,255,255,0.02)';
          row.style.border = `1px solid ${isOwned ? 'rgba(46,204,113,0.3)' : 'rgba(255,255,255,0.05)'}`;
          row.style.borderRadius = '6px';
          row.style.gap = '10px';

          const safeName = this.escapeHtml(card.name || card.id);
          const safeId = this.escapeHtml(card.id);
          const safeRarity = this.escapeHtml(card.rarity || 'Common');

          row.innerHTML = `
            <div style="min-width:0; flex:1;">
              <div style="font-size:0.76rem; font-weight:700; color:#fff; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${safeName}</div>
              <div style="font-size:0.64rem; color:var(--color-text-muted);">${safeId} · ${safeRarity}</div>
            </div>
            <label style="display:flex; align-items:center; gap:5px; cursor:pointer; font-size:0.7rem; color:${isOwned ? '#2ecc71' : 'var(--color-text-muted)'}; font-weight:700;">
              <input type="checkbox" ${isOwned ? 'checked' : ''}> ${isOwned ? 'Poseída' : 'Bloqueada'}
            </label>
          `;

          const chk = row.querySelector('input');
          chk.addEventListener('change', async () => {
            const wantUnlocked = chk.checked;
            chk.disabled = true;
            try {
              const uRes = await fetch('./api/admin.php?action=user_cards_update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
                body: JSON.stringify({
                  userId: user.id,
                  mode: 'toggle',
                  setId: freshSelect.value,
                  cardId: card.id,
                  unlocked: wantUnlocked
                })
              });
              if (uRes.ok) {
                if (wantUnlocked) ownedSet.add(card.id);
                else ownedSet.delete(card.id);
                syncSelfCollection();
                renderCardsList();
              } else {
                const err = await uRes.json();
                chk.checked = !wantUnlocked;
                window.customAlert('Error', err.error || 'No se pudo actualizar la carta.');
              }
            } catch (err) {
              console.error(err);
              chk.checked = !wantUnlocked;
              window.customAlert('Error', 'Error de red al actualizar la carta.');
            } finally {
              chk.disabled = false;
            }
          });

          listContainer.appendChild(row);
        });
      };

      const loadSelectedSet = async (setId) => {
        if (!setId) return;
        listContainer.innerHTML = '<div style="text-align:center; color:var(--color-text-muted); font-size:0.78rem; padding:14px;">Cargando cartas del set...</div>';
        try {
          if (!this._adminSetCardsCache[setId]) {
            const sRes = await fetch(`./cards/en/${encodeURIComponent(setId)}.json`);
            if (!sRes.ok) throw new Error('Set file not found');
            this._adminSetCardsCache[setId] = await sRes.json();
          }
          currentSetCards = this._adminSetCardsCache[setId] || [];
          renderCardsList();
        } catch (err) {
          console.error(err);
          listContainer.innerHTML = '<div style="text-align:center; color:#ff453a; font-size:0.78rem; padding:14px;">Error al cargar el set seleccionado.</div>';
        }
      };

      freshSelect.addEventListener('change', () => loadSelectedSet(freshSelect.value));
      freshSearch.addEventListener('input', () => renderCardsList());

      const runSetBatch = async (mode, confirmMsg, okMsg) => {
        const sid = freshSelect.value;
        if (!sid) return;
        if (!window.confirm(confirmMsg)) return;
        try {
          freshUnlockSet.disabled = true;
          freshLockSet.disabled = true;
          const bRes = await fetch('./api/admin.php?action=user_cards_update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
            body: JSON.stringify({ userId: user.id, mode, setId: sid })
          });
          if (bRes.ok) {
            const bData = await bRes.json();
            ownedSet.clear();
            (bData.unlockedCardIds || []).forEach(cid => ownedSet.add(cid));
            syncSelfCollection();
            renderCardsList();
            await window.customAlert('Colección de Cartas', okMsg);
          } else {
            const err = await bRes.json();
            window.customAlert('Error', err.error || 'No se pudo actualizar el set.');
          }
        } catch (err) {
          console.error(err);
          window.customAlert('Error', 'Error de red al actualizar el set.');
        } finally {
          freshUnlockSet.disabled = false;
          freshLockSet.disabled = false;
        }
      };

      freshUnlockSet.addEventListener('click', () => {
        const sid = freshSelect.value;
        runSetBatch('unlock_set', `¿Desbloquear todas las cartas del set "${sid}" para ${user.name}?`, `Set "${sid}" desbloqueado por completo.`);
      });
      freshLockSet.addEventListener('click', () => {
        const sid = freshSelect.value;
        runSetBatch('lock_set', `¿Revocar todas las cartas del set "${sid}" de la colección de ${user.name}?`, `Cartas del set "${sid}" revocadas.`);
      });

      // Seleccionar base1 por defecto si existe, o el primer set
      const defaultSet = sets.find(s => s.id === 'base1') ? 'base1' : (sets[0]?.id || '');
      if (defaultSet) {
        freshSelect.value = defaultSet;
        await loadSelectedSet(defaultSet);
      }
    } catch (e) {
      console.error(e);
      listContainer.innerHTML = '<div style="text-align:center; color:#ff453a; font-size:0.78rem; padding:14px;">Error al cargar la colección del usuario.</div>';
    }
  }

  async loadUserHistoryForModerator(userId) {
    const tbody = document.getElementById('mod-user-history-tbody');
    const emptyMsg = document.getElementById('mod-user-history-empty');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:15px; color:var(--color-text-muted);">Cargando combates...</td></tr>';
    if (emptyMsg) emptyMsg.style.display = 'none';

    try {
      const token = localStorage.getItem('pkmn_session_token');
      const res = await fetch(`./api/admin.php?action=history&id=${userId}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) throw new Error('Failed to load user history');
      const history = await res.json();

      tbody.innerHTML = '';
      if (history.length === 0) {
        if (emptyMsg) emptyMsg.style.display = 'block';
        return;
      }

      history.forEach(battle => {
        const row = document.createElement('tr');
        row.style.borderBottom = '1px solid rgba(255,255,255,0.05)';
        
        const outcomeClass = battle.result === 'won' ? 'won' : 'lost';
        const outcomeText = battle.result === 'won' ? 'GANADO' : 'PERDIDO';
        const battleType = battle.is_ranked ? '🏆 Ranked' : '⚔️ Casual';
        
        const date = new Date(battle.created_at).toLocaleString('es-ES', {
          dateStyle: 'short',
          timeStyle: 'short'
        });

        row.innerHTML = `
          <td style="padding: 10px; color:#fff;"><strong>${battle.opponent_name}</strong></td>
          <td style="padding: 10px; color:var(--color-text-muted);">${battleType}</td>
          <td style="padding: 10px;"><span class="history-outcome ${outcomeClass}" style="font-size:0.7rem; padding:2px 6px; border-radius:4px;">${outcomeText}</span></td>
          <td style="padding: 10px; text-align: right; color: var(--color-text-muted);">${date}</td>
        `;
        tbody.appendChild(row);
      });
    } catch (e) {
      console.error(e);
      tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:15px; color:#ff453a;">Error al cargar el historial.</td></tr>';
    }
  }

  async showPublicProfile(opponentId) {
    if (!opponentId) return;
    try {
      const token = localStorage.getItem('pkmn_session_token');
      const res = await fetch(`./api/user.php?action=public_profile&id=${opponentId}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) throw new Error('Failed to fetch public profile');
      const { profile, emblems } = await res.json();

      document.getElementById('profile-large-avatar').src = 'Assets/' + (profile.avatar || 'Icons/pikachu-.webp');
      document.getElementById('profile-username-tag').textContent = profile.name;
      
      const titleSelect = document.getElementById('profile-title-select');
      if (titleSelect) {
        titleSelect.innerHTML = `<option value="${profile.title}">${profile.title}</option>`;
        titleSelect.disabled = true;
      }

      const editOverlay = document.querySelector('.avatar-edit-overlay-large');
      if (editOverlay) editOverlay.style.display = 'none';
      
      const saveBtn = document.getElementById('btn-save-profile-settings');
      if (saveBtn) saveBtn.style.display = 'none';

      document.querySelectorAll('.featured-emblem-slot').forEach(slot => {
        slot.style.pointerEvents = 'none';
      });

      const slots = document.querySelectorAll('.featured-emblem-slot');
      const featured = [profile.featured_emblem_1, profile.featured_emblem_2, profile.featured_emblem_3];
      slots.forEach((slot, idx) => {
        const emblemId = featured[idx];
        const img = slot.querySelector('.slot-emblem-img');
        const emptyIcon = slot.querySelector('.slot-empty-icon');
        if (emblemId) {
          const emblemObj = emblems.find(e => e.emblem_id === emblemId);
          if (emblemObj && emblemObj.image_file) {
            img.src = `Assets/emblems/Jugador/${emblemObj.image_file}`;
            img.style.display = 'block';
            emptyIcon.style.display = 'none';
            slot.classList.add('equipped');
          } else {
            img.style.display = 'none';
            emptyIcon.style.display = 'block';
            slot.classList.remove('equipped');
          }
        } else {
          img.style.display = 'none';
          emptyIcon.style.display = 'block';
          slot.classList.remove('equipped');
        }
      });

      document.getElementById('profile-stat-casual-played').textContent = profile.casual_played || 0;
      const casualWR = profile.casual_played ? Math.round((profile.casual_won / profile.casual_played) * 100) : 0;
      document.getElementById('profile-stat-casual-wr').innerHTML = `${casualWR}% WR<br><span style="font-size:0.65rem;color:var(--color-text-muted);">VICTORIAS: ${profile.casual_won || 0}</span>`;
      
      document.getElementById('profile-stat-ranked-played').textContent = profile.ranked_played || 0;
      const rankedWR = profile.ranked_played ? Math.round((profile.ranked_won / profile.ranked_played) * 100) : 0;
      document.getElementById('profile-stat-ranked-wr').innerHTML = `${rankedWR}% WR<br><span style="font-size:0.65rem;color:var(--color-text-muted);">VICTORIAS: ${profile.ranked_won || 0}</span>`;
      
      document.getElementById('profile-stat-max-damage').textContent = profile.max_damage || 0;
      
      const maxStreak = Math.max(profile.max_win_streak_casual || 0, profile.max_win_streak_ranked || 0);
      document.getElementById('profile-stat-max-streak').textContent = maxStreak;

      this.currentEmblemsList = emblems;
      this.filterEmblemsGallery('all');

      const closeBtn = document.getElementById('btn-close-detailed-profile');
      const originalCloseCallback = closeBtn.onclick;
      closeBtn.onclick = () => {
        if (editOverlay) editOverlay.style.display = 'flex';
        if (titleSelect) titleSelect.disabled = false;
        if (saveBtn) saveBtn.style.display = 'block';
        document.querySelectorAll('.featured-emblem-slot').forEach(slot => {
          slot.style.pointerEvents = 'auto';
        });
        
        closeBtn.onclick = originalCloseCallback;
        document.getElementById('modal-detailed-profile').classList.remove('active');
        this.hideEmblemGlobalTooltip();
      };

      document.getElementById('modal-detailed-profile').classList.add('active');
    } catch (e) {
      console.error(e);
      window.customAlert('Error', 'No se pudo cargar el perfil del jugador.');
    }
  }

  showAnnouncementModal(title, imgSrc, message) {
    const modal = document.getElementById('modal-announcement');
    const titleEl = document.getElementById('announcement-title');
    const imgEl = document.getElementById('announcement-img');
    const msgEl = document.getElementById('announcement-message');

    if (modal && titleEl && imgEl && msgEl) {
      titleEl.textContent = title;
      imgEl.src = imgSrc;
      msgEl.innerHTML = message;
      modal.classList.add('active');
    }
  }
}

// Auto-boot on load
console.log('[AppController] app.js script loaded.');
if (document.readyState === 'loading') {
  console.log('[AppController] Document is loading, adding DOMContentLoaded listener...');
  window.addEventListener('DOMContentLoaded', () => {
    console.log('[AppController] DOMContentLoaded event fired.');
    const app = new AppController();
    app.start();
  });
} else {
  console.log('[AppController] Document is already interactive/complete, running app immediately...');
  const app = new AppController();
  app.start();
}
