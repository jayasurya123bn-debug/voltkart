/**
 * VoltKart - Dynamic Cart Rendering, Live Quantity Update & Coupon Calculation
 */
(() => {
  const cfg = window.VOLTKART || {};
  const container = document.getElementById('cartContainer');
  if (!container) return;

  let activeCoupon = sessionStorage.getItem('vk_coupon') || '';
  const apiUrl = (p) => `${cfg.baseUrl}/${p.replace(/^\/+/, '')}`;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });

  function setBadge(n) {
    const b = document.getElementById('headerCartBadge');
    if (!b) return;
    b.textContent = String(n);
    b.hidden = Number(n) <= 0;
  }

  async function loadCart() {
    let url = 'api/cart.php?coupon=' + encodeURIComponent(activeCoupon);
    if (!cfg.isLoggedIn) {
      const items = window.vkGuestCart?.get() || [];
      const encoded = items.map((i) => `${i.product_id}:${i.quantity}`).join(',');
      url += '&items=' + encodeURIComponent(encoded);
    }

    const res = await fetch(apiUrl(url), { credentials: 'same-origin' });
    const data = await res.json();
    if (!data.ok || !data.items?.length) {
      setBadge(0);
      container.innerHTML = `
        <div class="glass-card empty-state">
          <div class="empty-icon">🛒</div>
          <h3>Your cart is empty</h3>
          <p>Explore microcontrollers, sensors, breadboards, and lab tools to build your kit.</p>
          <a href="${apiUrl('products.php')}" class="btn btn-primary">Browse Components</a>
        </div>`;
      return;
    }

    setBadge(data.cart_count);
    const t = data.totals;
    const rows = data.items.map((item) => {
      const imgSrc = /^https?:\/\//i.test(item.image) ? item.image : apiUrl(item.image);
      return `
        <div class="cart-item" data-pid="${item.product_id}">
          <a href="${apiUrl('product.php?slug=' + encodeURIComponent(item.slug))}">
            <img src="${esc(imgSrc)}" alt="${esc(item.name)}">
          </a>
          <div>
            <a href="${apiUrl('product.php?slug=' + encodeURIComponent(item.slug))}"><h3>${esc(item.name)}</h3></a>
            <small class="mono muted">${esc(item.sku)} · ${fmt(item.price)} each</small>
            <div style="display:flex;align-items:center;gap:12px;margin-top:10px;flex-wrap:wrap">
              <div class="qty-stepper" style="height:36px">
                <button type="button" data-qty-delta="-1" data-pid="${item.product_id}" data-cur="${item.quantity}" data-max="${item.stock}" style="height:36px;width:32px">−</button>
                <input type="text" value="${item.quantity}" readonly style="height:36px;width:36px">
                <button type="button" data-qty-delta="1" data-pid="${item.product_id}" data-cur="${item.quantity}" data-max="${item.stock}" style="height:36px;width:32px">+</button>
              </div>
              <button type="button" class="btn btn-danger btn-sm" data-remove="${item.product_id}">Remove</button>
            </div>
          </div>
          <div style="text-align:right">
            <strong class="mono" style="font-size:17px">${fmt(item.line_total)}</strong>
            ${item.mrp > item.price ? `<div class="price-mrp" style="font-size:12px">${fmt(item.mrp * item.quantity)}</div>` : ''}
          </div>
        </div>`;
    }).join('');

    const checkoutHref = cfg.isLoggedIn
      ? apiUrl('checkout.php' + (t.coupon_code ? '?coupon=' + encodeURIComponent(t.coupon_code) : ''))
      : apiUrl('login.php?next=' + encodeURIComponent(apiUrl('checkout.php')));

    const freeShipLeft = Math.max(0, 499 - (t.subtotal - t.discount_amount));

    container.innerHTML = `
      <div class="cart-layout">
        <div class="glass-card">${rows}</div>
        <aside class="glass-card summary-card">
          <h3 style="margin:0 0 12px;font-size:18px">Order Summary</h3>
          <div class="coupon-row">
            <input type="text" id="couponInput" class="input" placeholder="Coupon (try ECE10)" value="${esc(activeCoupon)}">
            <button type="button" id="applyCouponBtn" class="btn btn-outline-cyan btn-sm">Apply</button>
          </div>
          <div class="summary-row"><span>Subtotal</span><span class="mono">${fmt(t.subtotal)}</span></div>
          ${t.discount_amount > 0 ? `<div class="summary-row text-success"><span>Coupon (${esc(t.coupon_code)})</span><span class="mono">−${fmt(t.discount_amount)}</span></div>` : ''}
          <div class="summary-row"><span>Shipping</span><span class="mono">${t.shipping_fee === 0 ? '<span class="text-success">FREE</span>' : fmt(t.shipping_fee)}</span></div>
          <div class="summary-row"><span>GST (18%)</span><span class="mono">${fmt(t.gst_amount)}</span></div>
          <div class="summary-row total"><span>Total</span><span class="mono text-cyan">${fmt(t.total_amount)}</span></div>
          ${freeShipLeft > 0
            ? `<p class="muted" style="font-size:12px;margin:10px 0 16px">Add <strong>${fmt(freeShipLeft)}</strong> more for free campus delivery.</p>`
            : `<p class="text-success" style="font-size:12px;margin:10px 0 16px">✓ You unlocked FREE shipping!</p>`}
          <a href="${checkoutHref}" class="btn btn-primary btn-block btn-lg">
            ${cfg.isLoggedIn ? 'Proceed to Checkout' : 'Sign In to Checkout'}
          </a>
        </aside>
      </div>`;

    container.querySelector('#applyCouponBtn')?.addEventListener('click', () => {
      const code = (container.querySelector('#couponInput')?.value || '').trim().toUpperCase();
      activeCoupon = code;
      sessionStorage.setItem('vk_coupon', code);
      if (code && code !== 'ECE10') {
        window.vkToast('Try code ECE10 for 10% student discount!', 'error');
      } else if (code === 'ECE10') {
        window.vkToast('ECE10 applied — 10% off!', 'success');
      }
      loadCart();
    });

    container.querySelectorAll('[data-qty-delta]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const pid = Number(btn.dataset.pid);
        const cur = Number(btn.dataset.cur);
        const delta = Number(btn.dataset.qtyDelta);
        const max = Number(btn.dataset.max) || 50;
        const nextQty = Math.max(1, Math.min(max, cur + delta));
        if (nextQty === cur) return;

        if (!cfg.isLoggedIn) {
          const items = window.vkGuestCart.get();
          const target = items.find((i) => Number(i.product_id) === pid);
          if (target) target.quantity = nextQty;
          window.vkGuestCart.set(items);
          loadCart();
          return;
        }
        await window.vkFetch('api/cart.php', { method: 'POST', body: { action: 'update', product_id: pid, quantity: nextQty } });
        loadCart();
      });
    });

    container.querySelectorAll('[data-remove]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const pid = Number(btn.dataset.remove);
        if (!cfg.isLoggedIn) {
          window.vkGuestCart.set(window.vkGuestCart.get().filter((i) => Number(i.product_id) !== pid));
          window.vkToast('Item removed.', 'info');
          loadCart();
          return;
        }
        await window.vkFetch('api/cart.php', { method: 'POST', body: { action: 'remove', product_id: pid } });
        window.vkToast('Item removed.', 'info');
        loadCart();
      });
    });
  }

  loadCart();
})();
