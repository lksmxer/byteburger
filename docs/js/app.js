/**
 * ByteBurger – statikus weboldal logika
 * Menü renderelés (nested options) + kioszk-stílusú rendelés + localStorage kosár.
 */

const CART_KEY = 'byteburger_cart';

let cart = loadCart();

/* ---------- Kosár (localStorage) ---------- */
function loadCart() {
  try {
    const raw = localStorage.getItem(CART_KEY);
    const data = raw ? JSON.parse(raw) : [];
    return Array.isArray(data) ? data : [];
  } catch (err) {
    return [];
  }
}

function saveCart() {
  try {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
  } catch (err) {
    /* privát mód vagy telített tároló – csendben folytatjuk */
  }
}

function formatPrice(n) {
  return new Intl.NumberFormat('hu-HU').format(n) + ' Ft';
}

function findItem(id) {
  return MENU.find(function (item) { return item.id === id; });
}

function cardPriceLabel(item) {
  let min = null;
  item.options.forEach(function (o) { if (min === null || o.price < min) min = o.price; });
  return formatPrice(min) + (item.options.length > 1 ? '-tól' : '');
}

function cartCount() {
  return cart.reduce(function (sum, c) { return sum + c.qty; }, 0);
}

function cartTotal() {
  return cart.reduce(function (sum, c) { return sum + c.price * c.qty; }, 0);
}

function addToCart(cartId, name, price, qty) {
  qty = qty || 1;
  const existing = cart.find(function (c) { return c.id === cartId; });
  if (existing) {
    existing.qty += qty;
  } else {
    cart.push({ id: cartId, name: name, price: price, qty: qty });
  }
  saveCart();
  renderCart();
  renderOrderZone();
  updateBadge();
  flashCart();
}

function changeQty(cartId, delta) {
  const item = cart.find(function (c) { return c.id === cartId; });
  if (!item) return;
  item.qty += delta;
  if (item.qty <= 0) {
    cart = cart.filter(function (c) { return c.id !== cartId; });
  }
  saveCart();
  renderCart();
  renderOrderZone();
  updateBadge();
}

function removeItem(cartId) {
  cart = cart.filter(function (c) { return c.id !== cartId; });
  saveCart();
  renderCart();
  renderOrderZone();
  updateBadge();
}

function clearCart() {
  cart = [];
  saveCart();
  renderCart();
  renderOrderZone();
  updateBadge();
}

function updateBadge() {
  const el = document.getElementById('cartCount');
  if (!el) return;
  el.textContent = cartCount();
  el.classList.remove('pop');
  void el.offsetWidth;
  el.classList.add('pop');
}

function flashCart() {
  const fab = document.getElementById('cartFab');
  if (!fab) return;
  fab.classList.remove('pulse');
  void fab.offsetWidth;
  fab.classList.add('pulse');
}

/* ---------- Menü renderelése ---------- */
function renderFilters() {
  const bar = document.getElementById('filterBar');
  bar.innerHTML = '';

  const all = document.createElement('button');
  all.className = 'filter-pill active';
  all.dataset.filter = 'all';
  all.textContent = 'Összes';
  bar.appendChild(all);

  MENU_CATEGORIES.forEach(function (cat) {
    const b = document.createElement('button');
    b.className = 'filter-pill';
    b.dataset.filter = cat.id;
    b.textContent = cat.emoji + ' ' + cat.label;
    bar.appendChild(b);
  });
}

function renderMenu(filter) {
  const grid = document.getElementById('menuGrid');
  grid.innerHTML = '';

  const items = MENU.filter(function (item) {
    return filter === 'all' || item.category === filter;
  });

  if (items.length === 0) {
    grid.innerHTML = '<p class="empty-note">Nincs megjeleníthető tétel ebben a kategóriában.</p>';
    return;
  }

  items.forEach(function (item) {
    grid.appendChild(buildCard(item));
  });
}

function buildCard(item) {
  const card = document.createElement('article');
  card.className = 'card menu-card';

  const imgWrap = document.createElement('div');
  imgWrap.className = 'item-image';
  const emoji = document.createElement('span');
  emoji.className = 'item-emoji';
  emoji.textContent = item.emoji;
  const img = document.createElement('img');
  img.src = item.image;
  img.alt = item.name;
  img.loading = 'lazy';
  img.onerror = function () { img.style.display = 'none'; };
  imgWrap.appendChild(emoji);
  imgWrap.appendChild(img);

  const body = document.createElement('div');
  body.className = 'item-body';

  const titleRow = document.createElement('div');
  titleRow.className = 'item-title-row';
  const name = document.createElement('h3');
  name.className = 'item-name';
  name.textContent = item.name;
  const price = document.createElement('span');
  price.className = 'item-price';
  price.textContent = cardPriceLabel(item);
  titleRow.appendChild(name);
  titleRow.appendChild(price);

  const desc = document.createElement('p');
  desc.className = 'item-desc';
  desc.textContent = item.description;

  body.appendChild(titleRow);
  body.appendChild(desc);

  if (item.badge) {
    const badge = document.createElement('span');
    badge.className = 'badge-gold';
    badge.textContent = item.badge;
    body.appendChild(badge);
  }

  const cta = document.createElement('button');
  cta.type = 'button';
  cta.className = 'btn btn-primary item-cta';
  cta.textContent = 'Kosárba';
  cta.dataset.id = item.id;
  body.appendChild(cta);

  card.appendChild(imgWrap);
  card.appendChild(body);
  return card;
}

/* ---------- Kioszk modál (termékválasztás) ---------- */
let kioskState = { item: null, optionIndex: 0, qty: 1 };

function openKiosk(item) {
  kioskState.item = item;
  kioskState.optionIndex = 0;
  kioskState.qty = 1;
  renderKiosk();
  document.getElementById('kioskOverlay').classList.add('open');
}

function closeKiosk() {
  document.getElementById('kioskOverlay').classList.remove('open');
  kioskState.item = null;
}

function renderKiosk() {
  const item = kioskState.item;
  if (!item) return;
  const opt = item.options[kioskState.optionIndex];
  const multi = item.options.length > 1;
  const price = opt.price * kioskState.qty;

  const sizeHtml = item.options.map(function (o, i) {
    return '<button type="button" class="kiosk-size-pill' + (i === kioskState.optionIndex ? ' active' : '') + '" data-option="' + i + '">' +
      '<span class="ks-name">' + escapeHtml(o.name) + '</span>' +
      '<span class="ks-price">' + formatPrice(o.price) + '</span>' +
      '</button>';
  }).join('');

  const content = document.getElementById('kioskContent');
  content.innerHTML =
    '<button class="kiosk-close" id="kioskClose" aria-label="Bezárás">×</button>' +
    '<div class="kiosk-media">' +
      '<span class="kiosk-emoji">' + item.emoji + '</span>' +
      '<img src="' + item.image + '" alt="' + escapeHtml(item.name) + '" onerror="this.style.display=\'none\'">' +
    '</div>' +
    '<div class="kiosk-head">' +
      '<h3>' + escapeHtml(item.name) + '</h3>' +
      '<p>' + escapeHtml(item.description) + '</p>' +
    '</div>' +
    (multi ? '<div class="kiosk-section"><span class="kiosk-label">Méret választása</span><div class="kiosk-size-options">' + sizeHtml + '</div></div>' : '') +
    '<div class="kiosk-section"><span class="kiosk-label">Mennyiség</span>' +
      '<div class="kiosk-stepper">' +
        '<button type="button" class="kiosk-step" data-step="-1">−</button>' +
        '<span class="kiosk-qty">' + kioskState.qty + '</span>' +
        '<button type="button" class="kiosk-step" data-step="1">+</button>' +
      '</div>' +
    '</div>' +
    '<div class="kiosk-footer">' +
      '<div class="kiosk-price">' + formatPrice(price) + '</div>' +
      '<button type="button" class="btn btn-primary kiosk-add" id="kioskAdd">Hozzáadás a kosárhoz (' + formatPrice(price) + ')</button>' +
    '</div>';
}

/* ---------- Kosár fiók ---------- */
function renderCart() {
  const itemsEl = document.getElementById('cartItems');
  itemsEl.innerHTML = '';

  if (cart.length === 0) {
    itemsEl.innerHTML = '<p class="empty-note">A kosarad még üres.</p>';
  }

  cart.forEach(function (c) {
    const row = document.createElement('div');
    row.className = 'cart-row';

    const info = document.createElement('div');
    info.className = 'cr-info';
    const name = document.createElement('div');
    name.className = 'cr-name';
    name.textContent = c.name;
    const price = document.createElement('div');
    price.className = 'cr-price';
    price.textContent = formatPrice(c.price * c.qty);
    info.appendChild(name);
    info.appendChild(price);

    const qty = document.createElement('div');
    qty.className = 'qty-control';
    const minus = document.createElement('button');
    minus.className = 'qty-btn';
    minus.textContent = '−';
    minus.dataset.id = c.id;
    minus.dataset.delta = '-1';
    const val = document.createElement('span');
    val.className = 'qty-value';
    val.textContent = c.qty;
    const plus = document.createElement('button');
    plus.className = 'qty-btn';
    plus.textContent = '+';
    plus.dataset.id = c.id;
    plus.dataset.delta = '1';
    qty.appendChild(minus);
    qty.appendChild(val);
    qty.appendChild(plus);

    const remove = document.createElement('button');
    remove.className = 'cart-remove';
    remove.textContent = '🗑';
    remove.dataset.id = c.id;
    remove.title = 'Eltávolítás';

    row.appendChild(info);
    row.appendChild(qty);
    row.appendChild(remove);
    itemsEl.appendChild(row);
  });

  const totalEl = document.getElementById('cartTotal');
  if (totalEl) totalEl.textContent = formatPrice(cartTotal());
}

function renderOrderZone() {
  const list = document.getElementById('orderList');
  const total = document.getElementById('orderTotal');
  if (!list) return;

  list.innerHTML = '';
  if (cart.length === 0) {
    list.innerHTML = '<p class="empty-note">Még nincs tétel a kosárban. Válassz a menüből!</p>';
    total.textContent = formatPrice(0);
    return;
  }

  cart.forEach(function (c) {
    const line = document.createElement('div');
    line.className = 'order-line';
    const name = document.createElement('span');
    name.className = 'ol-name';
    name.textContent = c.name;
    const qty = document.createElement('span');
    qty.className = 'ol-qty';
    qty.textContent = c.qty + ' db';
    const price = document.createElement('span');
    price.className = 'ol-price';
    price.textContent = formatPrice(c.price * c.qty);
    line.appendChild(name);
    line.appendChild(qty);
    line.appendChild(price);
    list.appendChild(line);
  });

  total.textContent = formatPrice(cartTotal());
}

/* ---------- Kosár fiók nyitás/zárás ---------- */
function openCart() {
  document.getElementById('cartOverlay').classList.add('open');
  document.getElementById('cartDrawer').classList.add('open');
}
function closeCart() {
  document.getElementById('cartOverlay').classList.remove('open');
  document.getElementById('cartDrawer').classList.remove('open');
}

/* ---------- Modál / rendelés ---------- */
function openModal(html) {
  document.getElementById('modalContent').innerHTML = html;
  document.getElementById('modalOverlay').classList.add('open');
}
function closeModal() {
  document.getElementById('modalOverlay').classList.remove('open');
}

function renderOrderSummary() {
  const lines = cart.map(function (c) {
    return '<div class="m-line"><span>' + escapeHtml(c.name) + ' × ' + c.qty +
      '</span><span>' + formatPrice(c.price * c.qty) + '</span></div>';
  }).join('');
  return '<h3>Rendelés összegzése</h3>' +
    '<div>' + lines + '</div>' +
    '<div class="m-total"><span>Végösszeg</span><span>' + formatPrice(cartTotal()) + '</span></div>' +
    '<div class="modal-actions">' +
    '<button class="btn btn-ghost" id="cancelOrder">Mégse</button>' +
    '<button class="btn btn-primary" id="confirmOrder">Rendelés megerősítése</button>' +
    '</div>';
}

function renderConfirmation() {
  const orderNumber = 'BB-' + new Date().toISOString().slice(0, 10).replace(/-/g, '') + '-' +
    Math.floor(1000 + Math.random() * 9000);
  return '<div class="text-center">' +
    '<div class="success-icon">✔</div>' +
    '<h3>Köszönjük a rendelést!</h3>' +
    '<p class="mt-16">A rendelésedet rögzítettük. Azonosító: <strong>' + orderNumber + '</strong></p>' +
    '<p class="mt-16">Ez egy demó oldal, így valódi kiszállítás nem történik. 😊</p>' +
    '</div>' +
    '<div class="modal-actions mt-24">' +
    '<button class="btn btn-primary" id="closeConfirm">Bezárás</button>' +
    '</div>';
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

/* ---------- Események ---------- */
document.addEventListener('DOMContentLoaded', function () {
  renderFilters();
  renderMenu('all');
  renderCart();
  renderOrderZone();
  updateBadge();

  /* Kategória szűrő */
  document.getElementById('filterBar').addEventListener('click', function (e) {
    const pill = e.target.closest('.filter-pill');
    if (!pill) return;
    document.querySelectorAll('.filter-pill').forEach(function (p) { p.classList.remove('active'); });
    pill.classList.add('active');
    renderMenu(pill.dataset.filter);
  });

  /* Menü kártya: "Kosárba" → kioszk modál nyitása */
  document.getElementById('menuGrid').addEventListener('click', function (e) {
    const cta = e.target.closest('.item-cta');
    if (!cta) return;
    const item = findItem(cta.dataset.id);
    if (item) openKiosk(item);
  });

  /* Kioszk modál interakciók */
  const kioskOverlay = document.getElementById('kioskOverlay');
  kioskOverlay.addEventListener('click', function (e) {
    if (e.target.id === 'kioskClose' || e.target === kioskOverlay) {
      closeKiosk();
      return;
    }
    const sizeBtn = e.target.closest('.kiosk-size-pill');
    if (sizeBtn) {
      kioskState.optionIndex = parseInt(sizeBtn.dataset.option, 10);
      renderKiosk();
      return;
    }
    const step = e.target.closest('.kiosk-step');
    if (step) {
      kioskState.qty = Math.max(1, kioskState.qty + parseInt(step.dataset.step, 10));
      renderKiosk();
      return;
    }
    if (e.target.id === 'kioskAdd') {
      const item = kioskState.item;
      const opt = item.options[kioskState.optionIndex];
      const multi = item.options.length > 1;
      const name = multi ? item.name + ' (' + opt.name + ')' : item.name;
      addToCart(opt.id, name, opt.price, kioskState.qty);
      closeKiosk();
      return;
    }
  });

  /* Escape gomb a kioszk modálhoz */
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeKiosk();
  });

  /* Kosár fiók */
  document.getElementById('cartFab').addEventListener('click', openCart);
  document.getElementById('cartOverlay').addEventListener('click', closeCart);
  document.getElementById('cartClose').addEventListener('click', closeCart);

  document.getElementById('cartItems').addEventListener('click', function (e) {
    const qtyBtn = e.target.closest('.qty-btn');
    if (qtyBtn) {
      changeQty(qtyBtn.dataset.id, parseInt(qtyBtn.dataset.delta, 10));
      return;
    }
    const remove = e.target.closest('.cart-remove');
    if (remove) removeItem(remove.dataset.id);
  });

  /* Rendelés leadása (fiókból) */
  document.getElementById('checkoutBtn').addEventListener('click', function () {
    if (cart.length === 0) {
      openModal('<h3>A kosarad üres</h3><p class="mt-16">Válassz előbb tételeket a menüből.</p>' +
        '<div class="modal-actions mt-24"><button class="btn btn-primary" id="closeConfirm">Bezárás</button></div>');
      return;
    }
    openModal(renderOrderSummary());
  });

  /* Rendelés leadása (rendelési szekcióból) */
  const orderBtn = document.getElementById('orderSubmit');
  if (orderBtn) {
    orderBtn.addEventListener('click', function () {
      if (cart.length === 0) return;
      openModal(renderOrderSummary());
    });
  }

  /* Modál gombok */
  document.getElementById('modalOverlay').addEventListener('click', function (e) {
    if (e.target.id === 'cancelOrder') { closeModal(); return; }
    if (e.target.id === 'confirmOrder') {
      clearCart();
      openModal(renderConfirmation());
      return;
    }
    if (e.target.id === 'closeConfirm') { closeModal(); return; }
    if (e.target.id === 'modalOverlay') { closeModal(); }
  });

  /* Hamburger menü */
  const navToggle = document.getElementById('navToggle');
  const mobileMenu = document.getElementById('mobileMenu');
  navToggle.addEventListener('click', function () {
    mobileMenu.classList.toggle('open');
  });
  mobileMenu.querySelectorAll('a').forEach(function (a) {
    a.addEventListener('click', function () { mobileMenu.classList.remove('open'); });
  });
});
