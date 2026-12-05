const CART_STORAGE_KEY = "oceanbite_cart";
let MENU_ITEMS = Array.isArray(window.OCEANBITE_MENU_ITEMS) ? window.OCEANBITE_MENU_ITEMS : [];
let cart = loadCartFromStorage();
let lastCursorPoint = null;
let cursorTrailTick = 0;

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

function initPointerTrail() {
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

function renderCheckoutSummary() {
  const summaryList = document.getElementById("checkoutSummaryList");
  const subtotalEl = document.getElementById("checkoutSubtotal");
  const grandTotalEl = document.getElementById("checkoutGrandTotal");
  const topbarCountEl = document.getElementById("checkoutTopbarCount");
  if (!summaryList) return;

  let totalCount = 0;
  let totalAmount = 0;
  let html = "";

  const validIds = Object.keys(cart).filter(id => MENU_ITEMS.some(m => m.id === id));

  if (validIds.length === 0) {
    html = `
      <div class="summary-empty-state">
        Your cart is empty. <a href="index.php#menu" class="checkout-empty-link">Browse the menu</a> to add meals!
      </div>
    `;
  } else {
    validIds.forEach(id => {
      const item = MENU_ITEMS.find(m => m.id === id);
      if (!item) return;
      const qty = cart[id];
      const subtotal = item.price * qty;
      totalCount += qty;
      totalAmount += subtotal;
      const safeId = escapeHtml(id);
      const safeName = escapeHtml(item.name);

      html += `
        <div class="summary-item-row checkout-summary-editable">
          <div class="summary-item-meta">
            <b>${safeName}</b>
            <span class="summary-item-unit">${formatPrice(item.price)} each</span>
          </div>
          <div class="summary-item-right">
            <div class="cart-item-controls">
              <button type="button" class="cart-qty-btn" data-item-id="${safeId}" data-delta="-1" aria-label="Decrease quantity">&minus;</button>
              <span class="cart-qty-num">${qty}</span>
              <button type="button" class="cart-qty-btn" data-item-id="${safeId}" data-delta="1" aria-label="Increase quantity">&plus;</button>
            </div>
            <span class="summary-item-subtotal">${formatPrice(subtotal)}</span>
          </div>
        </div>
      `;
    });
  }

  summaryList.innerHTML = html;
  if (subtotalEl) subtotalEl.textContent = formatPrice(totalAmount);
  if (grandTotalEl) grandTotalEl.textContent = formatPrice(totalAmount);
  if (topbarCountEl) topbarCountEl.textContent = `${totalCount} ${totalCount === 1 ? "item" : "items"}`;
}

function changeCartItemQty(itemId, delta) {
  if (!cart[itemId]) return;
  cart[itemId] += delta;
  if (cart[itemId] <= 0) {
    delete cart[itemId];
  }
  saveCartToStorage();
  renderCheckoutSummary();
}

function selectPayment(element) {
  document.querySelectorAll(".payment-label").forEach(l => l.classList.remove("selected"));
  element.classList.add("selected");
  const radio = element.querySelector('input[type="radio"]');
  if (radio) radio.checked = true;
}

function handlePlaceOrder(event) {
  event.preventDefault();

  const validIds = Object.keys(cart).filter(id => MENU_ITEMS.some(m => m.id === id));
  if (validIds.length === 0) {
    alert("Your cart is empty! Please choose items from the menu before placing an order.");
    window.location.href = "index.php#menu";
    return;
  }

  const studentName = document.getElementById("studentName").value.trim();
  const studentPhone = document.getElementById("studentPhone").value.trim();
  const dormBuilding = document.getElementById("dormBuilding").value;
  const roomNumber = document.getElementById("roomNumber").value.trim();
  const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
  const grandTotal = document.getElementById("checkoutGrandTotal").textContent;
  const orderNumber = "OB-" + Math.floor(100000 + Math.random() * 900000);

  document.getElementById("successOrderDetails").innerHTML = `
    <div><b>Order Number:</b> ${escapeHtml(orderNumber)}</div>
    <div><b>Customer:</b> ${escapeHtml(studentName)} (${escapeHtml(studentPhone)})</div>
    <div><b>Campus Delivery To:</b> ${escapeHtml(dormBuilding)}, Room ${escapeHtml(roomNumber)}</div>
    <div><b>Payment:</b> ${escapeHtml(paymentMethod)} (${escapeHtml(grandTotal)})</div>
    <div><b>Estimated Delivery Time:</b> 20 - 30 mins</div>
  `;

  document.getElementById("orderSuccessOverlay").classList.add("open");

  cart = {};
  saveCartToStorage();
  renderCheckoutSummary();
  document.getElementById("checkoutForm").reset();
  const firstPayment = document.querySelector(".payment-label");
  if (firstPayment) selectPayment(firstPayment);
}

function initSubmarineAnimation() {
  const deliverySubmarine = document.querySelector(".delivery-submarine");
  if (!deliverySubmarine) return;

  let submarineLapProgress = 0;
  let submarineLastFrame = null;
  let submarineBoostStartedAt = null;
  let submarineWakeTimer;
  const submarineLapDuration = 50000;

  function animateSubmarineLap(timestamp) {
    if (submarineLastFrame !== null && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      const delta = timestamp - submarineLastFrame;
      let speed = 1;
      if (submarineBoostStartedAt !== null) {
        const boostElapsed = timestamp - submarineBoostStartedAt;
        const smoothStep = value => value * value * (3 - 2 * value);
        if (boostElapsed < 1000) {
          speed = 1 + smoothStep(boostElapsed / 1000);
        } else if (boostElapsed < 2000) {
          speed = 2;
        } else if (boostElapsed < 4000) {
          speed = 2 - smoothStep((boostElapsed - 2000) / 2000);
        } else {
          submarineBoostStartedAt = null;
        }
      }
      submarineLapProgress = (submarineLapProgress + (delta * speed) / submarineLapDuration) % 1;
      deliverySubmarine.style.offsetDistance = `${submarineLapProgress * 100}%`;
    }
    submarineLastFrame = timestamp;
    window.requestAnimationFrame(animateSubmarineLap);
  }
  window.requestAnimationFrame(animateSubmarineLap);

  deliverySubmarine.addEventListener("click", () => {
    window.clearTimeout(submarineWakeTimer);
    deliverySubmarine.classList.remove("boosting");
    void deliverySubmarine.offsetWidth;
    submarineBoostStartedAt = performance.now();
    deliverySubmarine.classList.add("boosting");
    submarineWakeTimer = window.setTimeout(() => deliverySubmarine.classList.remove("boosting"), 1400);
  });
}

document.addEventListener("DOMContentLoaded", () => {
  initPointerTrail();
  initSubmarineAnimation();
  renderCheckoutSummary();
  if (window.lucide && typeof window.lucide.createIcons === "function") {
    window.lucide.createIcons();
  }

  const checkoutForm = document.getElementById("checkoutForm");
  if (checkoutForm) {
    checkoutForm.addEventListener("submit", handlePlaceOrder);
  }

  document.addEventListener("click", event => {
    const target = event.target.closest("[data-action], .cart-qty-btn");
    if (!target) return;

    if (target.matches(".cart-qty-btn")) {
      changeCartItemQty(target.dataset.itemId, Number(target.dataset.delta));
    } else if (target.dataset.action === "select-payment") {
      selectPayment(target);
    } else if (target.dataset.action === "success-close") {
      window.location.href = "index.php#menu";
    }
  });

  window.addEventListener("storage", event => {
    if (event.key === CART_STORAGE_KEY) {
      cart = loadCartFromStorage();
      renderCheckoutSummary();
    }
  });
});
