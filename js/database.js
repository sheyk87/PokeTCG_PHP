// js/database.js

export class CardDatabase {
  constructor() {
    this.sets = [];
    this.cardsBySet = {};
  }

  // Load sets and default cards (Base Set is loaded by default)
  async init() {
    console.log('[CardDatabase] Starting init...');
    try {
      console.log('[CardDatabase] Fetching ./Sets/en.json...');
      const response = await fetch('./Sets/en.json');
      if (!response.ok) {
        throw new Error('Failed to load sets list');
      }
      this.sets = await response.json();
      console.log(`[CardDatabase] Loaded ${this.sets.length} sets. Preloading base1...`);
      
      // Preload Base Set (base1) cards as it's the core set
      await this.loadSetCards('base1');
      console.log('[CardDatabase] Base set base1 preloaded successfully.');
      
      // Load all other sets in the background for global card search
      this.preloadAllSets();

      return true;
    } catch (error) {
      console.error('Error initializing database:', error);
      return false;
    }
  }

  // Preloads all remaining sets asynchronously in batches in the background
  async preloadAllSets() {
    const setIds = this.sets.map(s => s.id).filter(id => id !== 'base1');
    const chunkSize = 5;
    for (let i = 0; i < setIds.length; i += chunkSize) {
      const chunk = setIds.slice(i, i + chunkSize);
      await Promise.all(chunk.map(id => this.loadSetCards(id)));
    }
    console.log('Background loading of all card sets completed successfully.');
  }

  // Fetch cards for a specific set and cache them
  async loadSetCards(setId) {
    if (this.cardsBySet[setId]) {
      return this.cardsBySet[setId];
    }

    try {
      const response = await fetch(`./cards/en/${setId}.json`);
      if (!response.ok) {
        throw new Error(`Failed to load cards for set ${setId}`);
      }
      const cards = await response.json();
      
      // Inject set information into each card for convenience
      cards.forEach(card => {
        card.setId = setId;
      });

      this.cardsBySet[setId] = cards;
      return cards;
    } catch (error) {
      console.error(`Error loading cards for set ${setId}:`, error);
      return [];
    }
  }

  // Get all cached cards flat list
  getAllLoadedCards() {
    let allCards = [];
    for (const setId in this.cardsBySet) {
      allCards = allCards.concat(this.cardsBySet[setId]);
    }
    return allCards;
  }

  // Get a single card by its ID from cached data
  getCardById(cardId) {
    const all = this.getAllLoadedCards();
    return all.find(c => c.id === cardId);
  }

  // Maps card to local image source or returns the internet URL
  getCardImage(card) {
    if (!card) return '';

    // Safeguard against dummy or incomplete card objects
    if (!card.id) {
      return '';
    }

    // If it belongs to Base Set, resolve to local images folder
    if (card.setId === 'base1' || card.id.startsWith('base1-')) {
      let cleanName = card.name ? card.name.toLowerCase() : '';
      cleanName = cleanName
        .normalize("NFD").replace(/[\u0300-\u036f]/g, "") // Convert é -> e, etc.
        .replace(" ♂", "-male")
        .replace(" ♀", "-female")
        .replace("'", "")
        .replace(/[^a-z0-9]/g, "-")
        .replace(/-+/g, "-")
        .trim();
      
      if (cleanName.endsWith('-')) {
        cleanName = cleanName.slice(0, -1);
      }

      return `./Sets/Base/${cleanName}-base-set-bs-${card.number || 0}.jpg`;
    }

    // Default remote image URL
    return card.images?.small || card.images?.large || '';
  }

  // Maps card rarity to semantic visual effect class
  getRarityEffectClass(card, context = null) {
    if (!card || !card.rarity) return '';

    // Check if rarity effects are disabled for this context
    if (context && window.appSettings && typeof window.appSettings.isRarityEnabled === 'function') {
      if (!window.appSettings.isRarityEnabled(context)) {
        return '';
      }
    }

    const r = card.rarity.toLowerCase().trim();

    if (r.includes('rainbow') || r.includes('hyper rare')) {
      return 'rarity-rainbow';
    }
    if (r.includes('secret') || r.includes('classic collection') || r.includes('gold') || r.includes('black white') || r.includes('futuristic')) {
      return 'rarity-secret';
    }
    if (r.includes('shiny') || r.includes('radiant') || r.includes('amazing') || r.includes('shining')) {
      return 'rarity-shiny';
    }
    if (r.includes('ace spec') || r.includes('rare ace')) {
      return 'rarity-acespec';
    }
    if (r.includes('prism') || r.includes('break') || r.includes('prime') || r.includes('legend') || r.includes('star')) {
      return 'rarity-prism';
    }
    if (r.includes('illustration')) {
      return 'rarity-illustration';
    }
    if (r.includes('holo') || r.includes('ex') || r.includes('gx') || r.includes('vmax') || r.includes('vstar') || r.includes('lv.x') || r.includes('mega_attack') || r.includes('pikachu')) {
      return 'rarity-holo';
    }
    if (r.includes('ultra') || r.includes('double rare')) {
      return 'rarity-ultra';
    }

    return '';
  }

  // Generates complete HTML img tag with fallback for error resilience and rarity foil layer
  getCardImgHtml(card, className = "card-img", context = null) {
    if (!card || !card.id) {
      return `<div class="card-back ${className}"></div>`;
    }
    const localSrc = this.getCardImage(card);
    const remoteSrc = card.images?.small || '';
    const rarityClass = this.getRarityEffectClass(card, context);
    const foilOverlay = rarityClass ? `<div class="card-foil-overlay ${rarityClass}"></div>` : '';
    
    // If it's Base Set, use local as primary and remote as backup
    if (card.setId === 'base1') {
      return `<img src="${localSrc}" alt="${card.name || 'Card'}" class="${className}" onerror="this.onerror=null; this.src='${remoteSrc}';" loading="lazy">${foilOverlay}`;
    }
    
    // Otherwise, use remote directly
    return `<img src="${remoteSrc}" alt="${card.name || 'Card'}" class="${className}" loading="lazy">${foilOverlay}`;
  }
}
