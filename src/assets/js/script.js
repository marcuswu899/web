const DEFAULT_MEAL_IMAGE = "assets/images/meals/1.jpg";
let MENU_ITEMS = Array.isArray(window.OCEANBITE_MENU_ITEMS) ? window.OCEANBITE_MENU_ITEMS : [];

function escapeHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function formatPrice(price) {
  return `NT$${Number(price).toLocaleString("zh-TW")}`;
}

function refreshIcons() {
  if (window.lucide && typeof window.lucide.createIcons === "function") {
    window.lucide.createIcons();
  }
}

async function loadMenuItemsFallback() {
  if (MENU_ITEMS.length > 0) return;
  try {
    const res = await fetch("api/meals.php", { headers: { Accept: "application/json" } });
    if (!res.ok) return;
    const payload = await res.json();
    if (Array.isArray(payload.meals)) {
      MENU_ITEMS = payload.meals;
      renderMenu();
      updateCartUI();
      initSlotMachine();
    }
  } catch (_) {
    // Storefront renders existing server-provided state if fallback fetch fails
  }
}

const CART_STORAGE_KEY = "oceanbite_cart";

function loadCartFromStorage() {
  try {
    const raw = window.localStorage.getItem(CART_STORAGE_KEY);
    if (!raw) return {};
    const parsed = JSON.parse(raw);
    if (!parsed || typeof parsed !== "object" || Array.isArray(parsed)) return {};
    const sanitized = {};
    Object.entries(parsed).forEach(([id, qty]) => {
      const n = Math.floor(Number(qty));
      if (id && Number.isFinite(n) && n > 0) {
        sanitized[id] = n;
      }
    });
    return sanitized;
  } catch (_) {
    return {};
  }
}

function saveCartToStorage() {
  try {
    window.localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
  } catch (_) {
    // Ignore storage quota errors in restricted browsing modes
  }
}

// State Variables
let currentCategory = "all";
let currentPage = 1;
const ITEMS_PER_PAGE = 6;
let cart = loadCartFromStorage(); // { itemId: quantity }
let activeModalItem = null;
let activeModalQty = 1;
let slotSpinning = false;
let slotCategory = "all";
let lastSlotWinner = null;
let slotSpinFallbackTimer = null;
let lastCursorPoint = null;
let cursorTrailTick = 0;

// DOM Elements
const foodGrid = document.getElementById("foodGrid");
const pagination = document.getElementById("pagination");
const filterBtns = document.querySelectorAll(".filter-btn");
const sidebar = document.getElementById("mySidebar");
const overlay = document.getElementById("myOverlay");
const cartDrawer = document.getElementById("cartDrawer");
const cartDrawerOverlay = document.getElementById("cartDrawerOverlay");
const cartCountBadge = document.getElementById("cartCountBadge");
const cartBtnTotal = document.getElementById("cartBtnTotal");
const floatingCartBtn = document.getElementById("floatingCartBtn");
const cartToast = document.getElementById("cartToast");
const cartToastItem = document.getElementById("cartToastItem");
let cartToastTimer;
let filterTransitionTimer;

// Initialize Page
document.addEventListener("DOMContentLoaded", () => {
  initHeroObserver();
  initDepthGauge();
  initVolleyballCursor();
  initCrabSpawning();
  initCrabSpeechTypewriter();
  initTopSellingAnimations();
  syncMusicToggle();
  renderMenu();
  updateCartUI();
  initSlotMachine();
  refreshIcons();
  loadMenuItemsFallback();
});

function initCrabSpeechTypewriter() {
  const originalCrab = document.querySelector(".home-crab-original");
  const textEl = originalCrab?.querySelector(".crab-speech-text");
  if (!textEl) return;

  const lines = [
    { text: "Look! It's my friend, Squid!", holdMs: 1800 },
    { text: "He's best-selling!", holdMs: 2800 }
  ];
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    textEl.textContent = lines.map(line => line.text).join(" ");
    return;
  }

  let lineIndex = 0;
  let charIndex = 0;
  const typeNext = () => {
    const currentLine = lines[lineIndex];
    if (charIndex <= currentLine.text.length) {
      textEl.textContent = currentLine.text.slice(0, charIndex);
      charIndex++;
      window.setTimeout(typeNext, charIndex <= currentLine.text.length ? 55 : currentLine.holdMs);
      return;
    }

    charIndex = 0;
    lineIndex = (lineIndex + 1) % lines.length;
    textEl.textContent = "";
    window.setTimeout(typeNext, 350);
  };

  typeNext();
}

function initCrabSpawning() {
  const home = document.getElementById("home");
  const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const startCrabLifetime = crab => {
    window.setTimeout(() => {
      crab.disabled = true;
      if (prefersReducedMotion.matches) {
        crab.remove();
        return;
      }
      crab.classList.add("is-disappearing");
      window.setTimeout(() => crab.remove(), 420);
    }, 5000);
  };

  home.addEventListener("click", event => {
    const crab = event.target.closest(".home-crab");
    if (!crab) return;

    const newCrab = document.createElement("button");
    newCrab.type = "button";
    newCrab.className = "home-crab";
    newCrab.setAttribute("aria-label", "Create another crab");
    const crabBody = document.createElement("img");
    crabBody.className = "crab-body";
    crabBody.src = "assets/images/decoration/crab.png";
    crabBody.alt = "";
    newCrab.appendChild(crabBody);
    newCrab.style.left = `${crab.offsetLeft}px`;
    if (!prefersReducedMotion.matches) {
      const maxJumpHeight = Math.max(0, home.clientHeight - crab.offsetHeight - 48);
      newCrab.style.setProperty("--crab-jump-offset", `-${Math.random() * maxJumpHeight}px`);
      newCrab.classList.add("is-spawning");
      newCrab.addEventListener("animationend", event => {
        if (event.animationName !== "crab-jump") return;
        newCrab.classList.remove("is-spawning");
        startCrabLifetime(newCrab);
      }, { once: true });
    }
    home.appendChild(newCrab);
    if (prefersReducedMotion.matches) startCrabLifetime(newCrab);
  });
}

function initVolleyballCursor() {
  if (!window.matchMedia("(hover: hover) and (pointer: fine)").matches || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  document.addEventListener("pointermove", event => {
    const x = event.clientX;
    const y = event.clientY;
    if (lastCursorPoint) {
      const dx = x - lastCursorPoint.x;
      const dy = y - lastCursorPoint.y;
      const distance = Math.hypot(dx, dy);
      if (distance > 5 && cursorTrailTick++ % 2 === 0) {
        const arc = Math.min(18, distance * 0.16);
        const particle = document.createElement("span");
        particle.className = "volleyball-trail-particle";
        particle.style.left = `${x - dx * 0.32}px`;
        particle.style.top = `${y - dy * 0.32 - arc}px`;
        particle.style.setProperty("--trail-size", `${Math.max(6, Math.min(13, distance * 0.2))}px`);
        document.body.appendChild(particle);
        particle.addEventListener("animationend", () => particle.remove(), { once: true });
      }
    }
    lastCursorPoint = { x, y };
  }, { passive: true });
}

document.addEventListener("click", event => {
  const target = event.target.closest("[data-action], .food-card, .quick-add-btn, .page-btn, .cart-qty-btn");
  if (!target) return;

  if (target.matches(".quick-add-btn")) {
    event.stopPropagation();
    quickAddToCart(target.dataset.itemId);
  } else if (target.matches(".food-card")) {
    openDetailModal(target.dataset.itemId);
  } else if (target.matches(".page-btn")) {
    const action = target.dataset.action;
    if (action === "page-previous") changePage(-1);
    else if (action === "page-next") changePage(1);
    else goToPage(Number(target.dataset.page));
  } else if (target.matches(".cart-qty-btn")) {
    changeCartItemQty(target.dataset.itemId, Number(target.dataset.delta));
  } else {
    switch (target.dataset.action) {
      case "menu-open": w3_open(); break;
      case "menu-close": w3_close(); break;
      case "top-selling-nav":
        event.preventDefault();
        w3_close();
        document.querySelector(".top-selling-section")?.scrollIntoView({
          behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? "instant" : "smooth",
          block: "center"
        });
        break;
      case "modal-overlay": closeModalOnOverlay(event); break;
      case "modal-close": closeDetailModal(); break;
      case "modal-qty": adjustModalQty(Number(target.dataset.delta)); break;
      case "modal-add": addCurrentModalToCart(); break;
      case "cart-toggle": toggleCartDrawer(); break;
      case "cart-checkout": proceedToCheckoutFromCart(); break;
      case "slot-nav":
        event.preventDefault();
        w3_close();
        document.getElementById("slotMachine")?.scrollIntoView({
          behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? "instant" : "smooth",
          block: "start"
        });
        break;
      case "slot-scope": setSlotCategory(target.dataset.slotCategory || "all"); break;
      case "slot-spin": spinSlotMachine(); break;
      case "slot-undo": undoLastSlotWin(); break;
      case "music-toggle": toggleBackgroundMusic(); break;
    }
  }
});

window.addEventListener("storage", event => {
  if (event.key === CART_STORAGE_KEY) {
    cart = loadCartFromStorage();
    updateCartUI();
  }
});

function initTopSellingAnimations() {
  const section = document.querySelector(".top-selling-section");
  const bars = Array.from(document.querySelectorAll(".top-selling-track span[data-target]"));
  if (!section || !bars.length) return;
  const pendingAnimations = new Map();

  const animateBar = (bar, index) => {
    const target = Number(bar.dataset.target);
    const track = bar.closest(".top-selling-track");
    const delay = index * 130;
    const duration = 1400;

    const pending = {};
    pendingAnimations.set(bar, pending);
    pending.timer = window.setTimeout(() => {
      const startedAt = performance.now();
      const step = now => {
        if (pendingAnimations.get(bar) !== pending) return;
        const progress = Math.min(1, (now - startedAt) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        const value = target * eased;
        bar.style.width = `${value}%`;
        bar.textContent = `${Math.round(value)}%`;
        track.setAttribute("aria-valuenow", String(Math.round(value)));
        if (progress < 1) pending.frame = window.requestAnimationFrame(step);
        else {
          bar.style.width = `${target}%`;
          bar.textContent = `${target}%`;
          track.setAttribute("aria-valuenow", String(target));
          pendingAnimations.delete(bar);
        }
      };
      pending.frame = window.requestAnimationFrame(step);
    }, delay);
  };

  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
          bars.forEach(bar => {
            const target = Number(bar.dataset.target);
            bar.style.width = `${target}%`;
            bar.textContent = `${target}%`;
            bar.closest(".top-selling-track").setAttribute("aria-valuenow", String(target));
          });
        } else {
          bars.forEach(animateBar);
        }
        return;
      }

      bars.forEach(bar => {
        const pending = pendingAnimations.get(bar);
        if (pending) {
          window.clearTimeout(pending.timer);
          if (pending.frame) window.cancelAnimationFrame(pending.frame);
          pendingAnimations.delete(bar);
        }
        bar.style.width = "0%";
        bar.textContent = "0%";
        bar.closest(".top-selling-track").setAttribute("aria-valuenow", "0");
      });
    });
  }, { threshold: 0.2 });
  observer.observe(section);
}

function syncMusicToggle() {
  const audio = document.getElementById("backgroundMusic");
  if (!audio) return;
  const muted = audio.muted;
  const iconWrap = document.getElementById("musicToggleIconWrap");
  if (iconWrap) {
    iconWrap.innerHTML = `<i data-lucide="${muted ? "volume-x" : "volume-2"}"></i>`;
  }
  const label = document.getElementById("musicToggleLabel");
  if (label) label.textContent = muted ? "UNMUTE MUSIC" : "MUTE MUSIC";
  refreshIcons();
}

function toggleBackgroundMusic() {
  const audio = document.getElementById("backgroundMusic");
  if (!audio) return;
  audio.muted = !audio.muted;
  if (!audio.muted) audio.play().catch(() => { });
  syncMusicToggle();
}

function getSlotPool() {
  if (slotCategory === "all") return MENU_ITEMS;
  return MENU_ITEMS.filter(item => item.category === slotCategory);
}

function buildSlotCardMarkup(item) {
  const safeName = escapeHtml(item.name);
  const safeImage = escapeHtml(item.image || DEFAULT_MEAL_IMAGE);
  const safeCat = escapeHtml(item.categoryLabel || "Menu");
  return `
    <div class="slot-card" data-slot-item-id="${escapeHtml(item.id)}">
      <img class="slot-card-img" src="${safeImage}" alt="${safeName}" loading="lazy" decoding="async">
      <div class="slot-card-body">
        <h4 class="slot-card-name">${safeName}</h4>
        <div class="slot-card-meta">
          <span class="slot-card-price">${formatPrice(item.price)}</span>
          <span class="slot-card-cat">${safeCat}</span>
        </div>
      </div>
    </div>
  `;
}

function renderSlotIdleReel() {
  const track = document.getElementById("slotTrack");
  const viewport = document.getElementById("slotViewport");
  const spinBtn = document.getElementById("slotSpinBtn");
  if (!track || !viewport) return;

  const pool = getSlotPool();
  if (!pool.length) {
    track.innerHTML = `<div class="summary-empty-state" style="width:100%;color:#bfeff8;">No meals available in this category.</div>`;
    track.style.transition = "none";
    track.style.transform = "translate3d(0, 0, 0)";
    if (spinBtn) spinBtn.disabled = true;
    return;
  }

  if (spinBtn) spinBtn.disabled = false;
  const previewItems = [];
  while (previewItems.length < Math.max(12, pool.length)) {
    previewItems.push(...pool);
  }
  track.innerHTML = previewItems.slice(0, 18).map(buildSlotCardMarkup).join("");
  track.style.transition = "none";

  const firstCard = track.children[0];
  if (firstCard) {
    const gap = parseFloat(getComputedStyle(track).gap) || 14;
    const step = firstCard.offsetWidth + gap;
    const centerIdx = 2;
    const initialX = -(centerIdx * step + firstCard.offsetWidth / 2 - viewport.clientWidth / 2);
    track.style.transform = `translate3d(${initialX}px, 0, 0)`;
  }
}

function initSlotMachine() {
  renderSlotIdleReel();
}

function setSlotCategory(category) {
  if (slotSpinning) return;
  slotCategory = category;
  document.querySelectorAll(".slot-scope-btn").forEach(btn => {
    btn.classList.toggle("active", btn.dataset.slotCategory === category);
  });
  renderSlotIdleReel();
}

function spinSlotMachine() {
  if (slotSpinning) return;
  const pool = getSlotPool();
  const track = document.getElementById("slotTrack");
  const viewport = document.getElementById("slotViewport");
  const spinBtn = document.getElementById("slotSpinBtn");
  const resultBanner = document.getElementById("slotResultBanner");
  if (!pool.length || !track || !viewport) return;

  slotSpinning = true;
  lastSlotWinner = null;
  if (spinBtn) spinBtn.disabled = true;
  if (resultBanner) {
    resultBanner.innerHTML = `<p class="slot-result-idle"><i data-lucide="loader-2" class="icon-spin" aria-hidden="true"></i> Diving into the menu...</p>`;
    refreshIcons();
  }

  const TARGET_INDEX = 44;
  const TOTAL_CARDS = 58;
  const winner = pool[Math.floor(Math.random() * pool.length)];

  const reel = [];
  for (let i = 0; i < TOTAL_CARDS; i++) {
    if (i === TARGET_INDEX) {
      reel.push(winner);
    } else {
      reel.push(pool[Math.floor(Math.random() * pool.length)]);
    }
  }

  track.innerHTML = reel.map(buildSlotCardMarkup).join("");
  track.style.transition = "none";
  track.style.transform = "translate3d(0, 0, 0)";
  void track.offsetWidth;

  const firstCard = track.children[0];
  const cardWidth = firstCard ? firstCard.offsetWidth : 180;
  const gap = parseFloat(getComputedStyle(track).gap) || 14;
  const step = cardWidth + gap;
  const targetTranslateX = -(TARGET_INDEX * step + cardWidth / 2 - viewport.clientWidth / 2);
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  let finished = false;
  const finishSpin = () => {
    if (finished) return;
    finished = true;
    window.clearTimeout(slotSpinFallbackTimer);

    const winnerCard = track.children[TARGET_INDEX];
    if (winnerCard) winnerCard.classList.add("is-winner");

    lastSlotWinner = winner;
    addToCart(winner.id, 1);

    if (resultBanner) {
      const safeName = escapeHtml(winner.name);
      const safeImage = escapeHtml(winner.image || DEFAULT_MEAL_IMAGE);
      resultBanner.innerHTML = `
        <div class="slot-result-win">
          <div class="slot-result-win-info">
            <img class="slot-result-thumb" src="${safeImage}" alt="${safeName}">
            <div>
              <div class="slot-result-heading">${safeName} (${formatPrice(winner.price)})</div>
              <div class="slot-result-sub">Automatically added to your cart!</div>
            </div>
          </div>
          <div class="slot-result-actions">
            <button type="button" class="slot-action-btn slot-action-cart" data-action="cart-toggle">
              <i data-lucide="shopping-cart" aria-hidden="true"></i> View Cart
            </button>
            <button type="button" class="slot-action-btn slot-action-undo" data-action="slot-undo">
              <i data-lucide="undo-2" aria-hidden="true"></i> Remove
            </button>
          </div>
        </div>
      `;
      refreshIcons();
    }

    slotSpinning = false;
    if (spinBtn) spinBtn.disabled = false;
  };

  if (reducedMotion) {
    track.style.transform = `translate3d(${targetTranslateX}px, 0, 0)`;
    finishSpin();
    return;
  }

  track.style.transition = "transform 4.1s cubic-bezier(0.08, 0.84, 0.14, 1)";
  track.style.transform = `translate3d(${targetTranslateX}px, 0, 0)`;
  track.addEventListener("transitionend", finishSpin, { once: true });
  slotSpinFallbackTimer = window.setTimeout(finishSpin, 4400);
}

function undoLastSlotWin() {
  if (!lastSlotWinner) return;
  const removedName = lastSlotWinner.name;
  changeCartItemQty(lastSlotWinner.id, -1);
  lastSlotWinner = null;

  const resultBanner = document.getElementById("slotResultBanner");
  if (resultBanner) {
    resultBanner.innerHTML = `<p class="slot-result-idle">Removed <strong>${escapeHtml(removedName)}</strong> from your cart. Ready to spin again!</p>`;
  }
}

// Ocean Depth Gauge Sidebar (0m Surface -> 1200m Seafloor)
function initDepthGauge() {
  const sidebarEl = document.getElementById("mySidebar");
  const metersEl = document.getElementById("depthMetersValue");
  const zoneEl = document.getElementById("depthZoneLabel");
  if (!sidebarEl || !metersEl || !zoneEl) return;

  const navLinks = Array.from(sidebarEl.querySelectorAll(".nav-link[data-depth-section]"));
  const sections = [
    { key: "home", el: document.getElementById("home") },
    { key: "menu", el: document.getElementById("menu") },
    { key: "topSelling", el: document.querySelector(".top-selling-section") },
    { key: "slotMachine", el: document.getElementById("slotMachine") },
    { key: "contact", el: document.getElementById("contact") }
  ].filter(item => item.el);

  let rafPending = false;

  const updateGauge = () => {
    rafPending = false;
    const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    const progress = Math.max(0, Math.min(1, window.scrollY / maxScroll));
    const depthMeters = Math.round(progress * 1200);

    sidebarEl.style.setProperty("--depth-progress", progress.toFixed(4));
    metersEl.textContent = depthMeters.toLocaleString("en-US");

    let zone = "surface";
    let zoneName = "Surface Shore";
    if (depthMeters >= 700) {
      zone = "abyss";
      zoneName = "Deep Sea Abyss";
    } else if (depthMeters >= 200) {
      zone = "twilight";
      zoneName = "Twilight Zone";
    } else if (depthMeters >= 50) {
      zone = "reef";
      zoneName = "Coral Reef";
    }

    if (sidebarEl.dataset.depthZone !== zone) {
      sidebarEl.dataset.depthZone = zone;
      zoneEl.textContent = zoneName;
    }

    const probeY = window.scrollY + window.innerHeight * 0.35;
    let activeKey = sections[0]?.key || "home";
    for (const section of sections) {
      const top = section.el.getBoundingClientRect().top + window.scrollY;
      if (probeY >= top) {
        activeKey = section.key;
      }
    }
    if (progress > 0.97) {
      activeKey = "contact";
    }

    navLinks.forEach(link => {
      link.classList.toggle("is-active-depth", link.dataset.depthSection === activeKey);
    });
  };

  const scheduleUpdate = () => {
    if (rafPending) return;
    rafPending = true;
    window.requestAnimationFrame(updateGauge);
  };

  window.addEventListener("scroll", scheduleUpdate, { passive: true });
  window.addEventListener("resize", scheduleUpdate, { passive: true });
  updateGauge();
}

// Auto-hide sidebar on Hero, show & fix on Menu/Slot
function initHeroObserver() {
  const heroSection = document.getElementById("home");
  if (!heroSection) return;
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        document.body.classList.add("on-hero");
        if (window.innerWidth <= 992) {
          w3_close();
        }
      } else {
        document.body.classList.remove("on-hero");
      }
    });
  }, { threshold: 0.25 });
  observer.observe(heroSection);
}

// Sidebar functions (reference example.html)
function w3_open() {
  sidebar.classList.add("open");
  overlay.style.display = "block";
}

function w3_close() {
  sidebar.classList.remove("open");
  overlay.style.display = "none";
}

// 2. Menu Filtering & Pagination
filterBtns.forEach(btn => {
  btn.addEventListener("click", () => {
    filterBtns.forEach(b => b.classList.remove("active"));
    btn.classList.add("active");
    currentCategory = btn.dataset.category;
    currentPage = 1;
    window.clearTimeout(filterTransitionTimer);
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      renderMenu();
      return;
    }
    foodGrid.querySelectorAll(".food-card").forEach(card => {
      card.classList.remove("filter-fade-in", "filter-fade-out");
      void card.offsetWidth;
      card.classList.add("filter-fade-out");
    });
    filterTransitionTimer = window.setTimeout(() => renderMenu(true), 180);
  });
});

function getFilteredItems() {
  if (currentCategory === "all") return MENU_ITEMS;
  return MENU_ITEMS.filter(item => item.category === currentCategory);
}

function renderMenu(animateIn = false) {
  const items = getFilteredItems();
  const totalPages = Math.ceil(items.length / ITEMS_PER_PAGE) || 1;
  if (currentPage > totalPages) currentPage = totalPages;

  const startIndex = (currentPage - 1) * ITEMS_PER_PAGE;
  const displayItems = items.slice(startIndex, startIndex + ITEMS_PER_PAGE);

  // Render Cards
  if (displayItems.length === 0) {
    foodGrid.innerHTML = `<div class="summary-empty-state" style="grid-column: 1 / -1;">No dishes available in this category yet.</div>`;
  } else {
    foodGrid.innerHTML = displayItems.map(item => {
      const safeId = escapeHtml(item.id);
      const safeName = escapeHtml(item.name);
      const safeImage = escapeHtml(item.image || DEFAULT_MEAL_IMAGE);
      return `
        <article class="food-card${animateIn ? " filter-fade-in" : ""}" data-item-id="${safeId}">
          <div class="food-img-container">
            <img class="food-image" src="${safeImage}" alt="${safeName}" loading="lazy" decoding="async">
          </div>
          <div class="food-card-body">
            <div class="food-header">
              <h3 class="food-title">${safeName}</h3>
              <span class="food-price">${formatPrice(item.price)}</span>
            </div>
            <div class="food-action">
              <span class="view-detail-hint"><i data-lucide="info" aria-hidden="true"></i> Click for more detail</span>
              <button type="button" class="quick-add-btn" data-item-id="${safeId}" title="Quick Add">
                <i data-lucide="plus" aria-hidden="true"></i>
              </button>
            </div>
          </div>
        </article>
      `;
    }).join("");
  }

  refreshIcons();

  // Render Pagination Buttons
  renderPagination(totalPages);
}

function getVisiblePageTokens(current, total, isCompact) {
  if (isCompact) {
    if (total <= 3) {
      return Array.from({ length: total }, (_, idx) => idx + 1);
    }
    const start = Math.max(1, Math.min(current - 1, total - 2));
    const end = Math.min(total, start + 2);
    const tokens = [];
    if (start > 1) tokens.push("...");
    for (let p = start; p <= end; p++) tokens.push(p);
    if (end < total) tokens.push("...");
    return tokens;
  }

  if (total <= 7) {
    return Array.from({ length: total }, (_, idx) => idx + 1);
  }

  const tokens = [1];
  const start = Math.max(2, current - 1);
  const end = Math.min(total - 1, current + 1);
  if (start > 2) tokens.push("...");
  for (let p = start; p <= end; p++) tokens.push(p);
  if (end < total - 1) tokens.push("...");
  tokens.push(total);
  return tokens;
}

function renderPagination(totalPages) {
  if (!pagination) return;
  if (totalPages <= 1) {
    pagination.innerHTML = "";
    return;
  }

  const availableWidth = pagination.clientWidth || window.innerWidth;
  const estimatedFullWidth = (totalPages + 2) * 58;
  const isCompact = window.innerWidth <= 520 || availableWidth < estimatedFullWidth;
  const tokens = getVisiblePageTokens(currentPage, totalPages, isCompact);

  let pagHtml = `<button type="button" class="page-btn" data-action="page-previous" aria-label="Previous page" ${currentPage === 1 ? "disabled" : ""}>&laquo;</button>`;
  tokens.forEach(token => {
    if (token === "...") {
      pagHtml += `<span class="page-ellipsis" aria-hidden="true">&hellip;</span>`;
    } else {
      pagHtml += `<button type="button" class="page-btn ${token === currentPage ? "active" : ""}" data-page="${token}">${token}</button>`;
    }
  });
  pagHtml += `<button type="button" class="page-btn" data-action="page-next" aria-label="Next page" ${currentPage === totalPages ? "disabled" : ""}>&raquo;</button>`;
  pagination.innerHTML = pagHtml;
}

window.addEventListener("resize", () => {
  const totalPages = Math.ceil(getFilteredItems().length / ITEMS_PER_PAGE) || 1;
  renderPagination(totalPages);
}, { passive: true });

function changePage(direction) {
  currentPage += direction;
  renderMenu();
  document.getElementById("menu").scrollIntoView({ behavior: 'smooth' });
}

function goToPage(page) {
  currentPage = page;
  renderMenu();
  document.getElementById("menu").scrollIntoView({ behavior: 'smooth' });
}

// 3. Detail Lightbox Modal
function openDetailModal(itemId) {
  const item = MENU_ITEMS.find(m => m.id === itemId);
  if (!item) return;

  activeModalItem = item;
  activeModalQty = 1;

  document.getElementById("modalTitle").textContent = item.name;
  document.getElementById("modalPrice").textContent = formatPrice(item.price);
  document.getElementById("modalCategory").textContent = item.categoryLabel;
  document.getElementById("modalDesc").textContent = item.desc;
  const modalImage = document.getElementById("modalImage");
  modalImage.src = item.image || DEFAULT_MEAL_IMAGE;
  modalImage.alt = item.name;
  document.getElementById("modalQtyDisplay").textContent = activeModalQty;

  document.getElementById("detailModalOverlay").classList.add("open");
}

let detailModalBackdropDown = false;
document.getElementById("detailModalOverlay")?.addEventListener("pointerdown", event => {
  detailModalBackdropDown = event.target.id === "detailModalOverlay";
});

function closeDetailModal() {
  document.getElementById("detailModalOverlay").classList.remove("open");
  activeModalItem = null;
  detailModalBackdropDown = false;
}

function closeModalOnOverlay(e) {
  const shouldClose = detailModalBackdropDown && e.target.id === "detailModalOverlay";
  detailModalBackdropDown = false;
  if (shouldClose) {
    closeDetailModal();
  }
}

function adjustModalQty(delta) {
  activeModalQty = Math.max(1, activeModalQty + delta);
  document.getElementById("modalQtyDisplay").textContent = activeModalQty;
}

function addCurrentModalToCart() {
  if (!activeModalItem) return;
  addToCart(activeModalItem.id, activeModalQty);
  closeDetailModal();
}

function quickAddToCart(itemId) {
  addToCart(itemId, 1);
}

// 4. Cart Operations & Slide-in Drawer
function addToCart(itemId, quantity = 1) {
  cart[itemId] = (cart[itemId] || 0) + quantity;
  saveCartToStorage();
  updateCartUI();
  bumpCartBtn();
  showCartToast(itemId, quantity);
}

function showCartToast(itemId, quantity) {
  const item = MENU_ITEMS.find(menuItem => menuItem.id === itemId);
  if (!item || !cartToast || !cartToastItem) return;

  cartToastItem.textContent = `${item.name} × ${quantity}`;
  cartToast.classList.remove("show");
  void cartToast.offsetWidth;
  cartToast.classList.add("show");
  window.clearTimeout(cartToastTimer);
  cartToastTimer = window.setTimeout(() => cartToast.classList.remove("show"), 1500);
}

function changeCartItemQty(itemId, delta) {
  if (!cart[itemId]) return;
  cart[itemId] += delta;
  if (cart[itemId] <= 0) {
    delete cart[itemId];
  }
  saveCartToStorage();
  updateCartUI();
}

function bumpCartBtn() {
  floatingCartBtn.classList.remove("bump");
  void floatingCartBtn.offsetWidth; // trigger reflow
  floatingCartBtn.classList.add("bump");
}

function toggleCartDrawer() {
  const isOpen = cartDrawer.classList.contains("open");
  cartDrawer.classList.toggle("open", !isOpen);
  cartDrawerOverlay.classList.toggle("open", !isOpen);
}

function updateCartUI() {
  let totalCount = 0;
  let totalAmount = 0;
  const cartItemsList = document.getElementById("cartItemsList");
  const cartDrawerSubtotal = document.getElementById("cartDrawerSubtotal");

  let itemsHtml = "";
  const itemIds = Object.keys(cart).filter(id => MENU_ITEMS.some(m => m.id === id));

  if (itemIds.length === 0) {
    itemsHtml = `
          <div class="cart-empty-message">
            <i data-lucide="shopping-basket" class="cart-empty-icon" aria-hidden="true"></i>
            <p>Your cart is empty.</p>
            <span class="w3-small">Add delicious dorm meals to begin!</span>
          </div>
        `;
  } else {
    itemIds.forEach(id => {
      const item = MENU_ITEMS.find(m => m.id === id);
      if (!item) return;

      const qty = cart[id];
      const subtotal = item.price * qty;
      totalCount += qty;
      totalAmount += subtotal;

      const safeId = escapeHtml(id);
      const safeName = escapeHtml(item.name);

      itemsHtml += `
            <div class="cart-item">
              <div class="cart-item-info">
                <h4 class="cart-item-title">${safeName}</h4>
                <span class="cart-item-price">${formatPrice(item.price)} &times; ${qty} = ${formatPrice(subtotal)}</span>
              </div>
              <div class="cart-item-controls">
                <button type="button" class="cart-qty-btn" data-item-id="${safeId}" data-delta="-1">&minus;</button>
                <span class="cart-qty-num">${qty}</span>
                <button type="button" class="cart-qty-btn" data-item-id="${safeId}" data-delta="1">&plus;</button>
              </div>
            </div>
          `;
    });
  }

  if (cartItemsList) {
    cartItemsList.innerHTML = itemsHtml;
    refreshIcons();
  }
  if (cartCountBadge) cartCountBadge.textContent = totalCount;
  if (cartBtnTotal) cartBtnTotal.textContent = formatPrice(totalAmount);
  if (cartDrawerSubtotal) cartDrawerSubtotal.textContent = formatPrice(totalAmount);

  const checkoutBtn = document.querySelector(".checkout-btn");
  if (checkoutBtn) {
    const isEmpty = totalCount === 0;
    checkoutBtn.disabled = isEmpty;
    checkoutBtn.setAttribute("aria-disabled", String(isEmpty));
    checkoutBtn.title = isEmpty ? "Add at least one meal before checking out" : "";
  }
}

function proceedToCheckoutFromCart() {
  const hasItems = Object.keys(cart).some(id => cart[id] > 0 && MENU_ITEMS.some(m => m.id === id));
  if (!hasItems) return;
  window.location.href = "checkout.php";
}
