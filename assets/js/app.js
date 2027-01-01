/**
 * VoltKart - Global App JavaScript (ES6+, Vanilla JS, zero build step)
 * Handles live AJAX search, toast alerts, user menu, Add-to-Cart, and guest cart sync.
 */
(() => {
  const cfg = window.VOLTKART || { baseUrl: '', csrfToken: '', isLoggedIn: false };

  const apiUrl = (path) => `${cfg.baseUrl}/${path.replace(/^\/+/, '')}`;

  // --------------------------------------------------------------------------
  // Toast Notifications
  // --------------------------------------------------------------------------
  window.vkToast = function vkToast(message, type = 'info') {
    const stack = document.getElementById('toastStack');
    if (!stack) return;
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = message;
    stack.appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(8px)';
      el.style.transition = 'all 0.2s ease';
      setTimeout(() => el.remove(), 220);
    }, 3200);
  };

  // Helper for JSON fetch with CSRF header
  window.vkFetch = async function vkFetch(path, options = {}) {
    const headers = Object.assign(
      { 'X-CSRF-Token': cfg.csrfToken },
      options.body && typeof options.body === 'object' && !(options.body instanceof FormData)
        ? { 'Content-Type': 'application/json' }
        : {},
      options.headers || {}
    );
    const body = options.body && typeof options.body === 'object' && !(options.body instanceof FormData)
      ? JSON.stringify(options.body)
      : options.body;

    const res = await fetch(apiUrl(path), { ...options, headers, body, credentials: 'same-origin' });
    const data = await res.json().catch(() => ({ ok: false, error: 'Unexpected server response.' }));
    if (!res.ok && data.ok !== false) {
      data.ok = false;
    }
    return data;
  };

  // Guest localStorage cart helpers
  const GUEST_KEY = 'voltkart_guest_cart';
  window.vkGuestCart = {
    get() {
      try {
        const raw = localStorage.getItem(GUEST_KEY);
        return raw ? JSON.parse(raw) : [];
      } catch {
        return [];
      }
    },
    set(items) {
      localStorage.setItem(GUEST_KEY, JSON.stringify(items));
    },
    add(productId, qty = 1) {
      const items = this.get();
      const idx = items.findIndex((i) => Number(i.product_id) === Number(productId));
      if (idx >= 0) {
        items[idx].quantity = Math.min(50, Number(items[idx].quantity) + Number(qty));
      } else {
        items.push({ product_id: Number(productId), quantity: Number(qty) });
      }
      this.set(items);
      return items.reduce((sum, i) => sum + Number(i.quantity), 0);
    },
    clear() {
      localStorage.removeItem(GUEST_KEY);
    },
  };

  function updateBadge(count) {
    const badge = document.getElementById('headerCartBadge');
    if (!badge) return;
    const n = Number(count) || 0;
    badge.textContent = String(n);
    badge.hidden = n <= 0;
  }

  // Sync badge for guests on load
  if (!cfg.isLoggedIn) {
    const guestCount = window.vkGuestCart.get().reduce((s, i) => s + Number(i.quantity || 0), 0);
    if (guestCount > 0) updateBadge(guestCount);
  }

  // --------------------------------------------------------------------------
  // Global Add to Cart Button Handler
  // --------------------------------------------------------------------------
  window.vkAddToCart = async function vkAddToCart(productId, qty = 1, buyNow = false) {
    if (!cfg.isLoggedIn) {
      const total = window.vkGuestCart.add(productId, qty);
      updateBadge(total);
      window.vkToast('Added to cart!', 'success');
      if (buyNow) {
        window.location.href = apiUrl('login.php?next=' + encodeURIComponent(apiUrl('checkout.php')));
      }
      return;
    }

    const res = await window.vkFetch('api/cart.php', {
      method: 'POST',
      body: { action: 'add', product_id: Number(productId), quantity: Number(qty) },
    });

    if (res.ok) {
      updateBadge(res.cart_count);
      window.vkToast(res.message || 'Added to cart!', 'success');
      if (buyNow) {
        window.location.href = apiUrl('checkout.php');
      }
    } else {
      window.vkToast(res.error || 'Could not add item.', 'error');
    }
  };

  document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('[data-add-cart]');
    if (addBtn) {
      e.preventDefault();
      const pid = Number(addBtn.dataset.addCart);
      const qtyInput = document.getElementById(addBtn.dataset.qtyTarget || '');
      const qty = qtyInput ? Math.max(1, Number(qtyInput.value) || 1) : 1;
      const buyNow = addBtn.dataset.buyNow === '1';
      window.vkAddToCart(pid, qty, buyNow);
    }

    const copyBtn = e.target.closest('[data-copy]');
    if (copyBtn) {
      const val = copyBtn.dataset.copy;
      navigator.clipboard?.writeText(val).then(() => {
        window.vkToast(`Copied: ${val}`, 'success');
      }).catch(() => {
        window.vkToast(val, 'info');
      });
    }
  });

  // --------------------------------------------------------------------------
  // User Dropdown Menu
  // --------------------------------------------------------------------------
  const userBtn = document.getElementById('userMenuBtn');
  const userDD = document.getElementById('userDropdown');
  if (userBtn && userDD) {
    userBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = userDD.hidden;
      userDD.hidden = !open;
      userBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', (e) => {
      if (!userDD.hidden && !e.target.closest('.user-menu')) {
        userDD.hidden = true;
        userBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // --------------------------------------------------------------------------
  // Smart Live AJAX Search
  // --------------------------------------------------------------------------
  const searchInput = document.getElementById('liveSearchInput');
  const searchDrop = document.getElementById('liveSearchResults');
  if (searchInput && searchDrop) {
    let timer = null;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const runSearch = async (query) => {
      const q = query.trim();
      if (q.length < 2) {
        searchDrop.hidden = true;
        searchDrop.innerHTML = '';
        return;
      }
      try {
        const res = await fetch(apiUrl(`api/search.php?q=${encodeURIComponent(q)}&limit=6`));
        const data = await res.json();
        if (!data.ok || !data.products?.length) {
          searchDrop.innerHTML = `<div class="search-empty">No components matched "<strong>${esc(q)}</strong>"</div>`;
          searchDrop.hidden = false;
          return;
        }
        searchDrop.innerHTML = data.products.map((p) => {
          const imgSrc = /^https?:\/\//i.test(p.image) ? p.image : apiUrl(p.image);
          const stockText = p.stock > 0 ? (p.stock <= 10 ? `${p.stock} left` : 'In Stock') : 'Out of Stock';
          return `
            <a class="search-item" href="${apiUrl('product.php?slug=' + encodeURIComponent(p.slug))}">
              <img src="${esc(imgSrc)}" alt="${esc(p.name)}" loading="lazy">
              <div class="search-item-meta">
                <strong>${esc(p.name)}</strong>
                <small>${esc(p.category_name)} · ${esc(stockText)}</small>
              </div>
              <span class="search-item-price">₹${Number(p.price).toLocaleString('en-IN')}</span>
            </a>`;
        }).join('');
        searchDrop.hidden = false;
      } catch {
        searchDrop.hidden = true;
      }
    };

    searchInput.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => runSearch(searchInput.value), 190);
    });

    searchInput.addEventListener('focus', () => {
      if (searchInput.value.trim().length >= 2 && searchDrop.innerHTML) {
        searchDrop.hidden = false;
      }
    });

    document.addEventListener('click', (e) => {
      if (!e.target.closest('.header-search')) {
        searchDrop.hidden = true;
      }
    });
  }

  // --------------------------------------------------------------------------
  // Glassic Scroll-Reveal, Sticky Header State & Smooth Back-to-Top
  // --------------------------------------------------------------------------
  const header = document.querySelector('.site-header');
  const topBtn = document.createElement('button');
  topBtn.type = 'button';
  topBtn.className = 'vk-scroll-top';
  topBtn.setAttribute('aria-label', 'Back to top');
  topBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>';
  document.body.appendChild(topBtn);

  topBtn.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  const onScroll = () => {
    const y = window.scrollY || window.pageYOffset;
    if (header) header.classList.toggle('scrolled', y > 24);
    topBtn.classList.toggle('show', y > 360);
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  const revealTargets = document.querySelectorAll(
    '.trust-item, .cat-card, .product-card, .kpi-card, .order-card, .section-head, .glass-card:not(.hero-frame)'
  );
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const io = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('vk-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

    revealTargets.forEach((el, idx) => {
      el.classList.add('vk-reveal');
      el.style.setProperty('--vk-delay', `${(idx % 4) * 55}ms`);
      io.observe(el);
    });
  }
})();
