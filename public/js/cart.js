(function () {
  const STORAGE_KEY = 'sp_cart';
  const selectedIds = new Set();
  let selectionInitialized = false;

  function load() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      const items = raw ? JSON.parse(raw) : [];
      return Array.isArray(items) ? items : [];
    } catch (error) {
      return [];
    }
  }

  function save(items) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
  }

  function formatRupiah(value) {
    return 'Rp ' + (Number(value) || 0).toLocaleString('id-ID');
  }

  function escapeHtml(value) {
    return String(value || '').replace(/[&<>"']/g, function (character) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      }[character];
    });
  }

  function getQuantity(item) {
    const quantity = parseInt(item.qty, 10);
    return quantity > 0 ? quantity : 1;
  }

  function getPrintCost(item) {
    const quantity = getQuantity(item);
    const printCost = Number(item.printCost);
    if (printCost > 0) return printCost;

    const total = Number(item.total) || 0;
    const deliveryCost = Number(item.deliveryCost) || 0;
    return Math.max(0, total - deliveryCost);
  }

  function getDeliveryCost(item) {
    return Number(item.deliveryCost) || 0;
  }

  function getSelectedTotals(items) {
    const groups = new Map();
    items.forEach(function (item) {
      const partnerId = item.orderData?.partner_id || item.id;
      const group = groups.get(partnerId) || { subtotal: 0, delivery: 0 };
      group.subtotal += getPrintCost(item);
      if (group.delivery === 0 && getDeliveryCost(item) > 0) {
        group.delivery = getDeliveryCost(item);
      }
      groups.set(partnerId, group);
    });

    return Array.from(groups.values()).reduce(function (totals, group) {
      totals.subtotal += group.subtotal;
      totals.delivery += group.delivery;
      totals.total += group.subtotal + group.delivery;
      return totals;
    }, { subtotal: 0, delivery: 0, total: 0 });
  }

  function syncSelection() {
    const existingIds = new Set(load().map(function (item) { return item.id; }));
    selectedIds.forEach(function (id) {
      if (!existingIds.has(id)) selectedIds.delete(id);
    });
  }

  function getSelectedItems() {
    syncSelection();
    return load().filter(function (item) { return selectedIds.has(item.id); });
  }

  function updateBadge() {
    const items = load();
    const quantity = items.reduce(function (sum, item) {
      return sum + getQuantity(item);
    }, 0);

    document.querySelectorAll('[data-cart-count]').forEach(function (element) {
      element.textContent = quantity;
      element.style.display = quantity > 0 ? 'inline-flex' : 'none';
    });
  }

  function render() {
    const container = document.getElementById('cartItems');
    const empty = document.getElementById('cartEmpty');
    const footer = document.getElementById('cartFooter');
    const totalElement = document.getElementById('cartTotal');
    const selectionToolbar = document.getElementById('cartSelectionToolbar');
    const selectedCount = document.getElementById('cartSelectedCount');
    const selectAll = document.getElementById('cartSelectAll');
    if (!container) return;

    const items = load();
    syncSelection();
    if (!selectionInitialized && items.length > 0) {
      items.forEach(function (item) { selectedIds.add(item.id); });
      selectionInitialized = true;
    }
    if (items.length === 0) {
      container.innerHTML = '';
      if (empty) empty.style.display = 'block';
      if (footer) footer.style.display = 'none';
      if (selectionToolbar) selectionToolbar.style.display = 'none';
      updateBadge();
      return;
    }

    if (empty) empty.style.display = 'none';
    if (footer) footer.style.display = 'block';
    if (selectionToolbar) selectionToolbar.style.display = 'flex';

    const selectedItems = getSelectedItems();
    const totals = getSelectedTotals(selectedItems);
    if (totalElement) totalElement.textContent = formatRupiah(totals.total);
    if (selectedCount) selectedCount.textContent = selectedItems.length + ' pesanan dipilih';
    if (selectAll) {
      selectAll.checked = selectedItems.length === items.length;
      selectAll.indeterminate = selectedItems.length > 0 && selectedItems.length < items.length;
    }

    container.innerHTML = items.slice().reverse().map(function (item) {
      const quantity = getQuantity(item);
      const selected = selectedIds.has(item.id);
      return '<div class="cart-item ' + (selected ? 'cart-item-selected' : '') + '">' +
        '<div class="cart-item-top">' +
          '<div class="cart-item-top-main">' +
            '<label class="cart-item-select">' +
              '<input type="checkbox" data-cart-select-id="' + escapeHtml(item.id) + '" ' + (selected ? 'checked' : '') + ' aria-label="Pilih pesanan">' +
            '</label>' +
            '<div>' +
              '<p class="cart-item-title">' + escapeHtml(item.layanan || 'Pesanan') + '</p>' +
              '<p class="cart-item-meta"><i class="bi bi-shop me-1"></i>' + escapeHtml(item.mitra || '-') + '</p>' +
            '</div>' +
          '</div>' +
          '<button type="button" class="cart-item-remove" data-remove-cart-id="' + escapeHtml(item.id) + '" aria-label="Hapus item"><i class="bi bi-trash"></i></button>' +
        '</div>' +
        '<p class="cart-item-detail">' + escapeHtml(item.detail || '-').replace(/\n/g, '<br>') + '</p>' +
        (item.pengambilan ? '<p class="cart-item-meta"><i class="bi bi-truck me-1"></i>' + escapeHtml(item.pengambilan) + '</p>' : '') +
        '<div class="cart-item-bottom">' +
          (item.orderData?.service_code === 'perlengkapan-lainnya'
            ? '<span class="cart-item-qty">' + escapeHtml(item.qtyLabel || (quantity + ' item')) + '</span>'
            : '<div class="cart-item-quantity" aria-label="Jumlah produk">' +
                '<button type="button" data-cart-qty-action="decrease" data-cart-id="' + escapeHtml(item.id) + '" aria-label="Kurangi jumlah">&minus;</button>' +
                '<span>' + quantity + '</span>' +
                '<button type="button" data-cart-qty-action="increase" data-cart-id="' + escapeHtml(item.id) + '" aria-label="Tambah jumlah">+</button>' +
              '</div>') +
          '<span class="cart-item-price">' + formatRupiah(getPrintCost(item)) + '</span>' +
        '</div>' +
      '</div>';
    }).join('');

    container.querySelectorAll('[data-remove-cart-id]').forEach(function (button) {
      button.addEventListener('click', function () {
        const id = this.getAttribute('data-remove-cart-id');
        save(load().filter(function (item) { return item.id !== id; }));
        render();
      });
    });

    container.querySelectorAll('[data-cart-select-id]').forEach(function (checkbox) {
      checkbox.addEventListener('change', function () {
        const id = this.getAttribute('data-cart-select-id');
        if (this.checked) selectedIds.add(id);
        else selectedIds.delete(id);
        render();
      });
    });

    const selectAllElement = document.getElementById('cartSelectAll');
    if (selectAllElement) {
      selectAllElement.onclick = function () {
        if (this.checked) {
          load().forEach(function (item) { selectedIds.add(item.id); });
        } else {
          selectedIds.clear();
        }
        render();
      };
    }

    container.querySelectorAll('[data-cart-qty-action]').forEach(function (button) {
      button.addEventListener('click', function () {
        const id = this.getAttribute('data-cart-id');
        const action = this.getAttribute('data-cart-qty-action');
        const items = load();
        const item = items.find(function (entry) { return entry.id === id; });
        if (!item) return;

        if (!item.orderData || !item.orderData.specification || item.orderData.service_code === 'perlengkapan-lainnya') return;

        const oldQuantity = getQuantity(item);
        const printCost = getPrintCost(item);
        const unitPrintCost = printCost / oldQuantity;
        const quantity = action === 'increase'
          ? oldQuantity + 1
          : Math.max(1, oldQuantity - 1);

        item.qty = quantity;
        item.orderData.specification.quantity = quantity;
        item.qtyLabel = quantity + (item.orderData.service_code === 'print' ? ' salinan' : ' pcs');
        item.printCost = Math.round(unitPrintCost * quantity);
        item.total = item.printCost + getDeliveryCost(item);
        save(items);
        render();
      });
    });

    updateBadge();
  }

  function add(item) {
    const items = load();
    const quantity = parseInt(item.qty, 10) > 0 ? parseInt(item.qty, 10) : 1;
    const printCost = Number(item.printCost) || (Number(item.total) || 0) - (Number(item.deliveryCost) || 0);
    const deliveryCost = Number(item.deliveryCost) || 0;
    const entry = Object.assign({
      id: 'cart_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8),
      qty: quantity,
      printCost: printCost,
      deliveryCost: deliveryCost,
      catatan: item.catatan || ''
    }, item || {});

    entry.qty = quantity;
    entry.printCost = printCost;
    entry.deliveryCost = deliveryCost;
    entry.total = printCost + deliveryCost;
    entry.qtyLabel = item.qtyLabel || (quantity + ' item');
    items.push(entry);
    selectedIds.add(entry.id);
    save(items);
    render();
    window.dispatchEvent(new CustomEvent('spcart:changed', {
      detail: { items: load(), count: items.length }
    }));
    return entry;
  }

  function clear() {
    save([]);
    selectedIds.clear();
    selectionInitialized = false;
    render();
  }

  function open() {
    const element = document.getElementById('cartOffcanvas');
    if (!element || !window.bootstrap) return;
    bootstrap.Offcanvas.getOrCreateInstance(element).show();
    render();
  }

  function renderCheckoutItems() {
    const container = document.getElementById('checkoutItems');
    if (!container) return;

    const selectedItems = getSelectedItems();
    container.innerHTML = selectedItems.map(function (item) {
      const shop = item.mitra || '-';
      const product = item.layanan || 'Pesanan';
      const quantity = getQuantity(item);
      return '<div class="checkout-item">' +
        '<div>' +
          '<strong>' + escapeHtml(product) + '</strong>' +
          '<span><i class="bi bi-shop me-1"></i>' + escapeHtml(shop) + '</span><br>' +
          '<span>Jumlah: ' + escapeHtml(item.qtyLabel || (quantity + ' produk')) + '</span><br>' +
          '<span>' + escapeHtml(item.detail || '-').replace(/\n/g, '<br>') + '</span>' +
        '</div>' +
        '<span class="checkout-item-price">' + formatRupiah(getPrintCost(item)) + '</span>' +
      '</div>';
    }).join('');

    const totalsElement = document.getElementById('checkoutTotals');
    const totals = getSelectedTotals(selectedItems);
    if (totalsElement) {
      totalsElement.innerHTML =
        '<div><span>Subtotal pesanan</span><strong>' + formatRupiah(totals.subtotal) + '</strong></div>' +
        '<div><span>Ongkos kirim</span><strong>' + formatRupiah(totals.delivery) + '</strong></div>' +
        '<div class="checkout-grand-total"><span>Total</span><strong>' + formatRupiah(totals.total) + '</strong></div>';
    }
  }

  function openCheckout() {
    const items = getSelectedItems();
    if (items.length === 0) {
      alert('Pilih minimal satu pesanan untuk melanjutkan.');
      return;
    }

    const offcanvasElement = document.getElementById('cartOffcanvas');
    const nameInput = document.getElementById('checkoutCustomerName');
    const addressInput = document.getElementById('checkoutCustomerAddress');
    const noteInput = document.getElementById('checkoutNote');
    const feedback = document.getElementById('cartCheckoutFeedback');
    if (nameInput) nameInput.value = offcanvasElement?.dataset.customerName || '';
    if (addressInput) addressInput.value = offcanvasElement?.dataset.customerAddress || '';
    if (noteInput) noteInput.value = items.find(function (item) { return item.catatan; })?.catatan || '';
    if (feedback) {
      feedback.style.display = 'none';
      feedback.textContent = '';
    }

    renderCheckoutItems();

    const modalElement = document.getElementById('cartCheckoutModal');
    const showCheckoutModal = function () {
      if (modalElement && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
      }
    };
    const offcanvasInstance = offcanvasElement && window.bootstrap
      ? bootstrap.Offcanvas.getInstance(offcanvasElement)
      : null;

    if (offcanvasInstance && offcanvasElement.classList.contains('show')) {
      offcanvasElement.addEventListener('hidden.bs.offcanvas', showCheckoutModal, { once: true });
      offcanvasInstance.hide();
    } else {
      showCheckoutModal();
    }
  }

  async function submitOrderRequest() {
    const name = document.getElementById('checkoutCustomerName');
    const address = document.getElementById('checkoutCustomerAddress');
    const note = document.getElementById('checkoutNote');
    const submitButton = document.getElementById('cartCheckoutSubmit');
    const feedback = document.getElementById('cartCheckoutFeedback');
    const cartElement = document.getElementById('cartOffcanvas');
    const selected = getSelectedItems();

    if (selected.length === 0) {
      if (feedback) {
        feedback.textContent = 'Pilih setidaknya satu pesanan di keranjang.';
        feedback.style.display = 'block';
      }
      return;
    }

    if (!name || !name.value.trim()) {
      name?.focus();
      if (feedback) {
        feedback.textContent = 'Nama pelanggan wajib diisi.';
        feedback.style.display = 'block';
      }
      return;
    }
    if (!address || !address.value.trim()) {
      address?.focus();
      if (feedback) {
        feedback.textContent = 'Alamat pelanggan wajib diisi.';
        feedback.style.display = 'block';
      }
      return;
    }

    const invalidItem = selected.find(function (item) {
      return !item.orderData || !item.orderData.partner_id || !item.orderData.service_code;
    });
    if (invalidItem) {
      if (feedback) {
        feedback.textContent = 'Ada pesanan lama yang belum memiliki detail yang diperlukan. Hapus pesanan tersebut lalu masukkan kembali ke keranjang.';
        feedback.style.display = 'block';
      }
      return;
    }

    const payload = {
      customer_name: name.value.trim(),
      customer_address: address.value.trim(),
      additional_note: note ? note.value.trim() : '',
      items: selected.map(function (item) {
        if (!item.orderData) {
          return item.orderData;
        }
        return {
          ...item.orderData,
          distance_km: item.orderData.pickup === 'antar' ? item.orderData.distance_km : null
        };
      })
    };

    if (submitButton) {
      submitButton.disabled = true;
      submitButton.textContent = 'Mengirim Pengajuan...';
    }
    if (feedback) {
      feedback.style.display = 'none';
      feedback.textContent = '';
    }

    try {
      const response = await fetch(cartElement?.dataset.orderSubmitUrl || '', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': cartElement?.dataset.csrfToken || ''
        },
        body: JSON.stringify(payload)
      });
      const result = await response.json();

      if (!response.ok) {
        const messages = result.errors
          ? Object.values(result.errors).flat()
          : [result.message || 'Pengajuan pesanan gagal. Silakan coba kembali.'];
        throw new Error(messages.join(' '));
      }

      const submittedIds = new Set(selected.map(function (item) { return item.id; }));
      save(load().filter(function (item) { return !submittedIds.has(item.id); }));
      submittedIds.forEach(function (id) { selectedIds.delete(id); });
      render();

      const modalElement = document.getElementById('cartCheckoutModal');
      if (modalElement && window.bootstrap) {
        bootstrap.Modal.getInstance(modalElement)?.hide();
      }
      alert('Pengajuan terkirim ke mitra. Anda dapat melihat statusnya di Riwayat Pesanan.');
    } catch (error) {
      if (feedback) {
        feedback.textContent = error.message || 'Pengajuan pesanan gagal. Silakan coba kembali.';
        feedback.style.display = 'block';
      }
    } finally {
      if (submitButton) {
        submitButton.disabled = false;
        submitButton.textContent = 'Ajukan Pesanan';
      }
    }
  }

  window.SPCart = { add, load, clear, open, render };

  document.addEventListener('DOMContentLoaded', function () {
    updateBadge();
    render();
    window.addEventListener('storage', function (event) {
      if (event.key === STORAGE_KEY) render();
    });

    const clearButton = document.getElementById('cartClearBtn');
    if (clearButton) {
      clearButton.addEventListener('click', function () {
        if (confirm('Kosongkan semua item di keranjang?')) clear();
      });
    }

    const cartButton = document.getElementById('cartBtn');
    if (cartButton) {
      cartButton.addEventListener('click', function (event) {
        event.preventDefault();
        open();
      });
    }

    const orderButton = document.getElementById('cartOrderBtn');
    if (orderButton) orderButton.addEventListener('click', openCheckout);

    const submitButton = document.getElementById('cartCheckoutSubmit');
    if (submitButton) submitButton.addEventListener('click', submitOrderRequest);
  });
})();
