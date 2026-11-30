/**
 * BookPress Storefront — add-to-cart + quantity controls + badge update.
 *
 * Vanilla ES2020+, no build step.
 * Loaded from book-detail.html via:
 *   <script src="/assets/modules/BookPress/js/storefront.js" defer></script>
 *
 * DOM contract (set by book-detail.html template):
 *   #bp-cart-actions          — wrapper div with dataset:
 *       data-product-id       — product external_id / slug
 *       data-site-id          — BookPress subsite id
 *       data-rent-price       — raw integer rent price (20000)
 *       data-buy-price        — raw integer buy price
 *       data-product-name     — human-readable name
 *   [data-action="add-to-cart"][data-type="rent|buy"]  — add buttons
 *   [data-action="qty-dec"]   — decrease quantity
 *   [data-action="qty-inc"]   — increase quantity
 *   #bp-qty                   — quantity display span
 *   #bp-cart-badge            — header cart count badge (hidden when 0)
 */

(function () {
  'use strict';

  /* ── helpers ─────────────────────────────────────────────────────────── */

  /**
   * Show a toast notification at the bottom of the viewport.
   * @param {string} message
   * @param {'success'|'error'|'info'} tone
   */
  function showToast(message, tone = 'success') {
    const existing = document.getElementById('bp-toast');
    if (existing) existing.remove();

    const colours = {
      success: '#27ae60',
      error:   '#e74c3c',
      info:    '#2980b9',
    };

    const toast = document.createElement('div');
    toast.id = 'bp-toast';
    Object.assign(toast.style, {
      position:     'fixed',
      bottom:       '24px',
      left:         '50%',
      transform:    'translateX(-50%)',
      background:   colours[tone] ?? colours.info,
      color:        '#fff',
      padding:      '12px 24px',
      borderRadius: '12px',
      fontSize:     '14px',
      fontWeight:   '600',
      zIndex:       '99999',
      boxShadow:    '0 4px 20px rgba(0,0,0,0.18)',
      transition:   'opacity 0.3s ease',
      whiteSpace:   'nowrap',
      maxWidth:     'calc(100vw - 48px)',
      textAlign:    'center',
    });
    toast.textContent = message;
    document.body.appendChild(toast);

    // Auto-dismiss after 3 s
    setTimeout(() => {
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 350);
    }, 3000);
  }

  /* ── quantity state ───────────────────────────────────────────────────── */

  let qty = 1;

  function getQtyEl()   { return document.getElementById('bp-qty'); }
  function renderQty()  {
    const el = getQtyEl();
    if (el) el.textContent = String(qty);
  }

  function changeQty(delta) {
    qty = Math.max(1, Math.min(99, qty + delta));
    renderQty();
  }

  /* ── cart badge ───────────────────────────────────────────────────────── */

  function updateBadge(count) {
    const badge = document.getElementById('bp-cart-badge');
    if (!badge) return;
    if (count > 0) {
      badge.textContent = count > 99 ? '99+' : String(count);
      badge.classList.remove('hidden');
    } else {
      badge.classList.add('hidden');
    }
  }

  /* ── add-to-cart ──────────────────────────────────────────────────────── */

  /**
   * POST /bookpress/api/{siteId}/cart/items and handle the response.
   * @param {HTMLButtonElement} btn
   * @param {'rent'|'buy'} type
   */
  async function addToCart(btn, type) {
    const actions    = document.getElementById('bp-cart-actions');
    if (!actions) return;

    const productId  = actions.dataset.productId   ?? '';
    const siteId     = actions.dataset.siteId       ?? '';
    const rentPrice  = parseInt(actions.dataset.rentPrice ?? '0', 10);
    const buyPrice   = parseInt(actions.dataset.buyPrice  ?? '0', 10);
    const name       = actions.dataset.productName  ?? '';

    if (!productId || !siteId) {
      showToast('Không xác định được sản phẩm.', 'error');
      return;
    }

    const price = type === 'rent' ? rentPrice : buyPrice;

    // Loading state
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg><span>Đang xử lý…</span>';

    try {
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/cart/items`, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body:    JSON.stringify({ product_id: productId, quantity: qty, type, price, name }),
        credentials: 'include',
      });

      let json;
      try { json = await res.json(); } catch { json = {}; }

      if (!res.ok || json.success === false) {
        const msg = json.error ?? `Lỗi ${res.status}`;
        showToast(msg, 'error');
        return;
      }

      const itemCount = json.data?.item_count ?? 0;
      updateBadge(itemCount);

      const label = type === 'rent' ? 'Đã thêm vào giỏ thuê ✓' : 'Đã thêm vào giỏ mua ✓';
      showToast(label, 'success');

    } catch (err) {
      console.error('[BookPress cart]', err);
      showToast('Không kết nối được server. Vui lòng thử lại.', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = originalHtml;
    }
  }

  /* ── initialise cart badge from server on page load ─────────────────── */

  async function initBadge() {
    const actions = document.getElementById('bp-cart-actions');
    if (!actions) return;

    const siteId = actions.dataset.siteId ?? '';
    if (!siteId) return;

    try {
      const res = await fetch(
        `/bookpress/api/${encodeURIComponent(siteId)}/cart`,
        { headers: { 'Accept': 'application/json' }, credentials: 'include' },
      );
      if (!res.ok) return;
      const json = await res.json();
      const count = json.data?.item_count ?? 0;
      updateBadge(count);
    } catch {
      // non-critical — badge stays hidden
    }
  }

  /* ── event delegation ─────────────────────────────────────────────────── */

  document.addEventListener('click', function (e) {
    const target = /** @type {HTMLElement} */ (e.target);
    const btn    = target.closest('[data-action]');
    if (!btn) return;

    const action = btn.dataset.action;

    if (action === 'qty-dec') { changeQty(-1); return; }
    if (action === 'qty-inc') { changeQty(+1); return; }

    if (action === 'add-to-cart') {
      e.preventDefault();
      const type = btn.dataset.type === 'buy' ? 'buy' : 'rent';
      addToCart(/** @type {HTMLButtonElement} */ (btn), type);
    }
  });

  /* ── boot ─────────────────────────────────────────────────────────────── */

  // Initialise quantity display
  renderQty();

  // Fetch current cart count to populate badge without user interaction
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBadge);
  } else {
    initBadge();
  }
})();
