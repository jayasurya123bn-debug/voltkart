/**
 * VoltKart - Admin Dashboard Interactive Tabs, Modals & AJAX Actions
 */
(() => {
  // Tabs
  const tabBtns = document.querySelectorAll('.tab-btn');
  const tabPanels = document.querySelectorAll('.tab-panel');
  tabBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.tab;
      tabBtns.forEach((b) => b.classList.toggle('active', b === btn));
      tabPanels.forEach((p) => p.classList.toggle('active', p.id === `tab-${target}`));
    });
  });

  // Update Order Status / Partner / Auto OTP
  document.querySelectorAll('[data-save-order]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const orderId = Number(btn.dataset.saveOrder);
      const row = document.querySelector(`[data-order-row="${orderId}"]`);
      const status = row.querySelector('[data-order-status]').value;
      const partnerId = row.querySelector('[data-order-partner]').value;
      btn.disabled = true;
      const res = await window.vkFetch('api/admin_actions.php', {
        method: 'POST',
        body: { action: 'update_order', order_id: orderId, status, delivery_partner_id: partnerId ? Number(partnerId) : null },
      });
      btn.disabled = false;
      if (res.ok) {
        window.vkToast(res.message, 'success');
        if (res.otp) {
          const cell = row.querySelector('[data-otp-cell]');
          if (cell) {
            cell.className = 'badge badge-cyan mono';
            cell.textContent = res.otp;
          }
        }
      } else {
        window.vkToast(res.error || 'Update failed.', 'error');
      }
    });
  });

  // Regenerate OTP
  document.querySelectorAll('[data-regen-otp]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const orderId = Number(btn.dataset.regenOtp);
      const res = await window.vkFetch('api/admin_actions.php', {
        method: 'POST',
        body: { action: 'regen_otp', order_id: orderId },
      });
      if (res.ok) {
        const row = document.querySelector(`[data-order-row="${orderId}"]`);
        const cell = row?.querySelector('[data-otp-cell]');
        if (cell) cell.textContent = res.otp;
        window.vkToast(res.message, 'success');
      } else {
        window.vkToast(res.error || 'Could not regenerate OTP.', 'error');
      }
    });
  });

  // Return Moderation
  document.querySelectorAll('[data-save-return]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const returnId = Number(btn.dataset.saveReturn);
      const row = document.querySelector(`[data-return-row="${returnId}"]`);
      const status = row.querySelector('[data-return-status]').value;
      const adminNote = row.querySelector('[data-return-note]').value;
      const res = await window.vkFetch('api/admin_actions.php', {
        method: 'POST',
        body: { action: 'update_return', return_id: returnId, status, admin_note: adminNote },
      });
      window.vkToast(res.ok ? res.message : (res.error || 'Failed'), res.ok ? 'success' : 'error');
    });
  });

  // User Role Change
  document.querySelectorAll('[data-save-role]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const userId = Number(btn.dataset.saveRole);
      const row = document.querySelector(`[data-user-row="${userId}"]`);
      const role = row.querySelector('[data-user-role]').value;
      const res = await window.vkFetch('api/admin_actions.php', {
        method: 'POST',
        body: { action: 'update_role', user_id: userId, role },
      });
      window.vkToast(res.ok ? res.message : (res.error || 'Failed'), res.ok ? 'success' : 'error');
    });
  });

  // Product Add/Edit Modal
  const modal = document.getElementById('productModal');
  const form = document.getElementById('productForm');
  const openModal = (title) => {
    document.getElementById('productModalTitle').textContent = title;
    modal.hidden = false;
  };
  const closeModal = () => { modal.hidden = true; };

  document.getElementById('addProductBtn')?.addEventListener('click', () => {
    form.reset();
    document.getElementById('prodId').value = '0';
    document.getElementById('prodSpecs').value = JSON.stringify({ 'Operating Voltage': '5V DC', 'Interface': 'UART / I2C / SPI', 'Compatibility': 'Arduino IDE, ESP32' }, null, 2);
    openModal('Add New Product');
  });

  document.querySelectorAll('[data-edit-product]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const p = JSON.parse(btn.dataset.editProduct);
      document.getElementById('prodId').value = p.id;
      document.getElementById('prodName').value = p.name || '';
      document.getElementById('prodSku').value = p.sku || '';
      document.getElementById('prodCat').value = p.category_id;
      document.getElementById('prodBrand').value = p.brand || '';
      document.getElementById('prodBadge').value = p.badge || '';
      document.getElementById('prodPrice').value = p.price;
      document.getElementById('prodMrp').value = p.mrp;
      document.getElementById('prodStock').value = p.stock;
      document.getElementById('prodShort').value = p.short_desc || '';
      document.getElementById('prodDesc').value = p.description || '';
      document.getElementById('prodDims').value = p.dimensions_mm || '';
      document.getElementById('prodFeatured').checked = Number(p.is_featured) === 1;
      document.getElementById('prodSpecs').value = p.specs_json || '{}';
      document.getElementById('imgTop').value = p.angles?.top || '';
      document.getElementById('imgBottom').value = p.angles?.bottom || '';
      document.getElementById('imgSide').value = p.angles?.side || '';
      document.getElementById('imgPinout').value = p.angles?.pinout || '';
      document.getElementById('imgContext').value = p.angles?.context || '';
      openModal(`Edit Product · ${p.sku}`);
    });
  });

  document.getElementById('closeProductModal')?.addEventListener('click', closeModal);
  document.getElementById('cancelProductBtn')?.addEventListener('click', closeModal);
  modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

  form?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(form);
    const body = { action: 'save_product' };
    fd.forEach((v, k) => { body[k] = v; });
    body.is_featured = document.getElementById('prodFeatured').checked ? 1 : 0;

    const res = await window.vkFetch('api/admin_actions.php', { method: 'POST', body });
    if (res.ok) {
      window.vkToast(res.message, 'success');
      closeModal();
      setTimeout(() => location.reload(), 650);
    } else {
      window.vkToast(res.error || 'Could not save product.', 'error');
    }
  });

  // Delete Product
  document.querySelectorAll('[data-delete-product]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm(`Remove "${btn.dataset.name}" from the storefront?`)) return;
      const res = await window.vkFetch('api/admin_actions.php', {
        method: 'POST',
        body: { action: 'delete_product', id: Number(btn.dataset.deleteProduct) },
      });
      if (res.ok) {
        window.vkToast(res.message, 'success');
        setTimeout(() => location.reload(), 500);
      } else {
        window.vkToast(res.error || 'Could not delete product.', 'error');
      }
    });
  });
})();
