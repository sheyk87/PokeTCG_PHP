// js/cryManager.js
// Motor de reproducción de gritos (Cries) de Pokémon basado en Web Audio API.
// Soporta Ogg Vorbis y MP3 internos sin conflictos con X-Content-Type-Options: nosniff,
// caché LRU en memoria, control de volumen, anti-solapamiento y formas alternas (10001-10326).

import { FORM_CRY_MAP, MISSING_DEX_FALLBACK } from './cryFormMap.js';

const MAX_CACHE_ENTRIES = 40;
const BASE_CRY_PATH = './cries/';

export class CryManager {
  constructor() {
    this.audioCtx = null;
    this.bufferCache = new Map(); // cryId (number) -> AudioBuffer (LRU order)
    this.pendingLoads = new Map(); // cryId -> Promise<AudioBuffer|null>
    this.failedIds = new Set();
    this.activeSources = new Set();
    this.lastPlayedByChannel = new Map(); // channel -> timestamp
    this.lastCardByChannel = new Map(); // channel -> { id, ts }
    this.previewTimers = [];
  }

  getAudioContext() {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return null;
    if (!this.audioCtx) {
      this.audioCtx = new AudioCtx();
    }
    if (this.audioCtx.state === 'suspended') {
      this.audioCtx.resume().catch(() => {});
    }
    return this.audioCtx;
  }

  getVolume() {
    const vol = window.appSettings?.getCryVolume?.();
    if (typeof vol === 'number' && Number.isFinite(vol)) {
      return Math.max(0, Math.min(1, vol));
    }
    return 0.6;
  }

  // Normaliza el nombre de una carta para comparar formas y buscar respaldos
  normalizeName(name) {
    return String(name || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[’']/g, "'")
      .trim();
  }

  // Determina el ID de forma alterna (10001-10326) si existe para el speciesId + nombre/subtipos
  resolveFormCryId(baseDex, cardName, subtypes = []) {
    const forms = FORM_CRY_MAP[baseDex];
    if (!forms) return null;

    const n = this.normalizeName(cardName);
    const subLower = Array.isArray(subtypes) ? subtypes.map(s => String(s).toLowerCase()) : [];

    // 1. Megaevoluciones (X, Y, Z y estándar)
    const isMega = subLower.includes('mega') || /(^|\s)(m|mega)\s/.test(n) || n.includes('-mega');
    if (isMega) {
      if (/\bx\b/.test(n) && forms['mega-x']) return forms['mega-x'];
      if (/\by\b/.test(n) && forms['mega-y']) return forms['mega-y'];
      if (/\bz\b/.test(n) && forms['mega-z']) return forms['mega-z'];
      if (forms['mega']) return forms['mega'];
      if (forms['female-mega'] && n.includes('female')) return forms['female-mega'];
    }

    // 2. Regresión Primigenia (Kyogre / Groudon)
    if (n.includes('primal') && forms['primal']) {
      return forms['primal'];
    }

    // 3. Gigantamax / VMAX / Eternamax
    const isVmax = subLower.includes('vmax') || n.includes('vmax') || n.includes('gigantamax');
    if (isVmax) {
      if (forms['eternamax']) return forms['eternamax'];
      if (n.includes('rapid strike') && forms['rapid-strike-gmax']) return forms['rapid-strike-gmax'];
      if (n.includes('single strike') && forms['single-strike-gmax']) return forms['single-strike-gmax'];
      if (n.includes('low key') && forms['low-key-gmax']) return forms['low-key-gmax'];
      if (n.includes('amped') && forms['amped-gmax']) return forms['amped-gmax'];
      if (forms['gmax']) return forms['gmax'];
    }

    // 4. Formas regionales
    if (n.includes('alolan')) {
      if (forms['alola']) return forms['alola'];
    }
    if (n.includes('galarian')) {
      if (n.includes('zen') && forms['galar-zen']) return forms['galar-zen'];
      if (forms['galar']) return forms['galar'];
      if (forms['galar-standard']) return forms['galar-standard'];
    }
    if (n.includes('hisuian')) {
      if (forms['hisui']) return forms['hisui'];
    }
    if (n.includes('paldean')) {
      if (n.includes('blaze') && forms['paldea-blaze-breed']) return forms['paldea-blaze-breed'];
      if (n.includes('aqua') && forms['paldea-aqua-breed']) return forms['paldea-aqua-breed'];
      if (forms['paldea-combat-breed']) return forms['paldea-combat-breed'];
      if (forms['paldea']) return forms['paldea'];
    }

    // 5. Formas nombradas / combate específicas
    const keywordToSuffixes = [
      ['origin forme', ['origin']],
      ['origin', ['origin']],
      ['attack forme', ['attack']],
      ['defense forme', ['defense']],
      ['speed forme', ['speed']],
      ['therian', ['therian']],
      ['sky forme', ['sky']],
      ['sky ', ['sky']],
      ['heat ', ['heat']],
      ['wash ', ['wash']],
      ['frost ', ['frost']],
      ['fan ', ['fan']],
      ['mow ', ['mow']],
      ['sunny ', ['sunny']],
      ['rainy ', ['rainy']],
      ['snowy ', ['snowy']],
      ['dusk mane', ['dusk']],
      ['dawn wings', ['dawn']],
      ['ultra necrozma', ['ultra']],
      ['black kyurem', ['black']],
      ['white kyurem', ['white']],
      ['ice rider', ['ice']],
      ['shadow rider', ['shadow']],
      ['rapid strike', ['rapid-strike']],
      ['crowned', ['crowned']],
      ['bloodmoon', ['bloodmoon']],
      ['wellspring mask', ['wellspring-mask']],
      ['hearthflame mask', ['hearthflame-mask']],
      ['cornerstone mask', ['cornerstone-mask']],
      ['stellar', ['stellar']],
      ['terastal', ['terastal']],
      ['unbound', ['unbound']],
      ['complete', ['complete']],
      ['10%', ['10', '10-power-construct']],
      ['ash-greninja', ['ash']],
      ['midnight', ['midnight']],
      ['dusk form', ['dusk']],
      ['low key', ['low-key']],
      ['noice', ['noice']],
      ['hangry', ['hangry']],
      ['zen mode', ['zen']],
      ['pirouette', ['pirouette']],
      ['resolute', ['resolute']],
      ['sandy cloak', ['sandy']],
      ['trash cloak', ['trash']],
      ['school form', ['school']],
      ['hero form', ['hero']],
      ['roaming', ['roaming']],
      ['blade', ['blade']],
      ['eternal', ['eternal']]
    ];

    for (const [kw, suffixes] of keywordToSuffixes) {
      if (n.includes(kw)) {
        for (const suf of suffixes) {
          if (forms[suf]) return forms[suf];
        }
      }
    }

    return null;
  }

  // Resuelve una carta Pokémon a uno o más pares { primaryId, fallbackId }
  resolveCardCries(card) {
    if (!card || card.supertype !== 'Pokémon') return [];

    let dexNumbers = Array.isArray(card.nationalPokedexNumbers)
      ? card.nationalPokedexNumbers.map(n => parseInt(n, 10)).filter(n => Number.isInteger(n) && n > 0 && n <= 1025)
      : [];

    // Respaldo para las ~25 cartas Pokémon sin nationalPokedexNumbers (Paradoja / Gen 9)
    if (dexNumbers.length === 0 && card.name) {
      const clean = this.normalizeName(card.name)
        .replace(/\b(ex|gx|v|vmax|vstar|lv\.x|radiant|shining)\b/g, '')
        .replace(/\s+/g, ' ')
        .trim();
      for (const [key, dex] of Object.entries(MISSING_DEX_FALLBACK)) {
        if (clean === key || clean.startsWith(key + ' ') || clean.includes(key)) {
          dexNumbers = [dex];
          break;
        }
      }
    }

    if (dexNumbers.length === 0) return [];

    // Si es TAG TEAM / LEGEND con 2 Pokémon (ej. Pikachu & Zekrom-GX), intentar mapear cada segmento del nombre
    const nameParts = String(card.name || '').split('&').map(s => s.trim());

    return dexNumbers.slice(0, 2).map((baseDex, idx) => {
      const partName = nameParts.length === dexNumbers.length ? nameParts[idx] : card.name;
      const formId = this.resolveFormCryId(baseDex, partName, card.subtypes);
      return {
        primaryId: formId || baseDex,
        fallbackId: formId ? baseDex : null
      };
    });
  }

  // Obtiene o decodifica un AudioBuffer con caché LRU y validación estricta de ID numérico
  async loadCryBuffer(cryId) {
    const numericId = parseInt(cryId, 10);
    if (!Number.isInteger(numericId) || numericId < 1 || numericId > 99999) {
      return null;
    }
    if (this.failedIds.has(numericId)) return null;

    if (this.bufferCache.has(numericId)) {
      const cached = this.bufferCache.get(numericId);
      // Refrescar orden LRU
      this.bufferCache.delete(numericId);
      this.bufferCache.set(numericId, cached);
      return cached;
    }

    if (this.pendingLoads.has(numericId)) {
      return this.pendingLoads.get(numericId);
    }

    const ctx = this.getAudioContext();
    if (!ctx) return null;

    const loadPromise = (async () => {
      try {
        const res = await fetch(`${BASE_CRY_PATH}${numericId}.ogg`, { cache: 'force-cache' });
        if (!res.ok) {
          this.failedIds.add(numericId);
          return null;
        }
        const arrayBuf = await res.arrayBuffer();
        const decoded = await ctx.decodeAudioData(arrayBuf.slice(0));

        // Mantener tamaño LRU acotado
        if (this.bufferCache.size >= MAX_CACHE_ENTRIES) {
          const oldestKey = this.bufferCache.keys().next().value;
          if (oldestKey !== undefined) this.bufferCache.delete(oldestKey);
        }
        this.bufferCache.set(numericId, decoded);
        return decoded;
      } catch (err) {
        this.failedIds.add(numericId);
        return null;
      } finally {
        this.pendingLoads.delete(numericId);
      }
    })();

    this.pendingLoads.set(numericId, loadPromise);
    return loadPromise;
  }

  stopAll(channel = null) {
    this.previewTimers.forEach(t => clearTimeout(t));
    this.previewTimers = [];

    for (const entry of Array.from(this.activeSources)) {
      if (!channel || entry.channel === channel) {
        try {
          entry.source.stop();
          entry.source.disconnect();
        } catch (e) {}
        this.activeSources.delete(entry);
      }
    }
  }

  async playBuffer(buffer, { volume = null, playbackRate = 1.0, channel = 'default', interrupt = true } = {}) {
    const ctx = this.getAudioContext();
    if (!ctx || !buffer) return false;

    const finalVol = Math.max(0, Math.min(1, volume !== null ? volume : this.getVolume()));
    if (finalVol <= 0.001) return false;

    if (interrupt) {
      this.stopAll(channel);
    }

    try {
      if (ctx.state === 'suspended') {
        await ctx.resume();
      }
      const source = ctx.createBufferSource();
      source.buffer = buffer;
      source.playbackRate.value = playbackRate;

      const gainNode = ctx.createGain();
      gainNode.gain.setValueAtTime(finalVol, ctx.currentTime);

      source.connect(gainNode);
      gainNode.connect(ctx.destination);

      const tracker = { source, channel };
      this.activeSources.add(tracker);
      source.onended = () => {
        this.activeSources.delete(tracker);
        try {
          source.disconnect();
          gainNode.disconnect();
        } catch (e) {}
      };

      source.start(0);
      return true;
    } catch (err) {
      return false;
    }
  }

  // Reproducir directamente por ID numérico (usado por previsualización en Configuración y botón 🔊)
  async playById(cryId, { ko = false, channel = 'preview', fallbackId = null, interrupt = true, volumeOverride = null } = {}) {
    let buffer = await this.loadCryBuffer(cryId);
    if (!buffer && fallbackId) {
      buffer = await this.loadCryBuffer(fallbackId);
    }
    if (!buffer) return false;

    const baseVol = volumeOverride !== null ? volumeOverride : this.getVolume();
    const effectiveVol = ko ? baseVol * 0.85 : baseVol;
    const playbackRate = ko ? 0.8 : 1.0;

    return this.playBuffer(buffer, {
      volume: effectiveVol,
      playbackRate,
      channel,
      interrupt
    });
  }

  // Punto de entrada principal para cualquier carta en el sistema
  async playForCard(card, triggerKey, options = {}) {
    if (!card || card.supertype !== 'Pokémon') return false;

    const isManual = triggerKey === 'manual' || triggerKey === 'preview';
    if (!isManual && window.appSettings && typeof window.appSettings.isCryEnabled === 'function') {
      if (!window.appSettings.isCryEnabled(triggerKey)) {
        return false;
      }
    }

    const cries = this.resolveCardCries(card);
    if (cries.length === 0) return false;

    const channel = options.channel || (triggerKey.startsWith('combat') ? 'combat' : triggerKey);
    const cooldownMs = options.cooldownMs !== undefined
      ? options.cooldownMs
      : (triggerKey === 'deckbuilderAdd' ? 350 : 120);

    const now = Date.now();
    const lastTs = this.lastPlayedByChannel.get(channel) || 0;
    if (!isManual && cooldownMs > 0 && (now - lastTs) < cooldownMs) {
      return false;
    }

    // Evitar repetir exactamente el mismo grito en ráfagas accidentales (< 450ms)
    const lastCard = this.lastCardByChannel.get(channel);
    if (!isManual && lastCard && lastCard.id === cries[0].primaryId && (now - lastCard.ts) < 450) {
      return false;
    }

    this.lastPlayedByChannel.set(channel, now);
    this.lastCardByChannel.set(channel, { id: cries[0].primaryId, ts: now });

    const isKO = !!options.ko || triggerKey === 'combatKO';
    const volumeOverride = isManual && this.getVolume() <= 0.001 ? 0.5 : null;

    // Reproducir el primero inmediatamente
    const played = await this.playById(cries[0].primaryId, {
      ko: isKO,
      channel,
      fallbackId: cries[0].fallbackId,
      interrupt: options.interrupt !== false,
      volumeOverride
    });

    // Si es carta doble (TAG TEAM / LEGEND) y no es K.O., reproducir el segundo con breve desfase
    if (played && cries.length > 1 && !isKO && options.singleOnly !== true) {
      const timer = setTimeout(() => {
        this.playById(cries[1].primaryId, {
          ko: false,
          channel,
          fallbackId: cries[1].fallbackId,
          interrupt: false,
          volumeOverride
        });
      }, 280);
      this.previewTimers.push(timer);
    }

    return played;
  }
}
