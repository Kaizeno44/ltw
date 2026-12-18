/**
 * SHOP CẦU LÔNG - JAVASCRIPT CHÍNH
 * - Tuần 4 (Chương 3.1 - 3.4): Cú pháp JS cơ bản & Thao tác DOM
 *   (Mobile menu, nút cuộn lên đầu trang, tăng/giảm số lượng -/+, kiểm tra Form đặt hàng)
 * - Tuần 5 (Chương 3.5): AJAX / Fetch API
 *   (Live Search gợi ý tìm kiếm, chuyển tab trang chủ không reload, hủy đơn & báo chuyển khoản MoMo)
 */
document.addEventListener('DOMContentLoaded', () => {
  const escapeHtml = (str) =>
    String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');

  const debounce = (fn, delay = 220) => {
    let timer;
    return (...args) => {
      clearTimeout(timer);
      timer = setTimeout(() => fn(...args), delay);
    };
  };

  // =========================================================================
  // 1. LIVE SEARCH GỢI Ý TÌM KIẾM TRỰC TIẾP (Fetch API)
  // =========================================================================
  const searchInput = document.getElementById('main-search-input');
  const suggestionsBox = document.getElementById('search-suggestions');

  if (searchInput && suggestionsBox) {
    const fetchSuggestions = debounce(async (query) => {
      if (!query) {
        suggestionsBox.innerHTML = '';
        suggestionsBox.classList.remove('show');
        return;
      }

      try {
        const res = await fetch(`api.php?action=suggestions&q=${encodeURIComponent(query)}`);
        const data = await res.json();

        if (!data.ok || !data.items.length) {
          suggestionsBox.innerHTML =
            '<div class="suggestion-empty">Không tìm thấy sản phẩm phù hợp</div>';
          suggestionsBox.classList.add('show');
          return;
        }

        suggestionsBox.innerHTML = data.items
          .map(
            (item) => `
              <a class="suggestion-item" href="chi-tiet-san-pham.php?id=${item.id}">
                <img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}" loading="lazy">
                <div class="suggestion-info">
                  <div class="suggestion-name">${escapeHtml(item.name)}</div>
                  <div class="suggestion-price">${escapeHtml(item.price_text)}</div>
                </div>
              </a>
            `
          )
          .join('');
        suggestionsBox.classList.add('show');
      } catch (err) {
        console.error('Live search error:', err);
      }
    }, 220);

    searchInput.addEventListener('input', () => {
      fetchSuggestions(searchInput.value.trim());
    });

    searchInput.addEventListener('focus', () => {
      if (suggestionsBox.innerHTML.trim() !== '') {
        suggestionsBox.classList.add('show');
      }
    });

    document.addEventListener('click', (e) => {
      if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
        suggestionsBox.classList.remove('show');
      }
    });
  }

  // =========================================================================
  // 2. CHUYỂN TAB DANH MỤC TRANG CHỦ KHÔNG TẢI LẠI TRANG (Fetch API)
  // =========================================================================
  const tabLinks = document.querySelectorAll('.js-home-tab');
  const homeGrid = document.getElementById('home-product-grid');
  const viewAllBtn = document.getElementById('home-view-all-btn');

  if (tabLinks.length && homeGrid) {
    tabLinks.forEach((tab) => {
      tab.addEventListener('click', async (e) => {
        e.preventDefault();
        const category = tab.dataset.category || '';

        tabLinks.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');

        homeGrid.style.opacity = '0.45';
        try {
          const res = await fetch(`api.php?action=products&category=${encodeURIComponent(category)}`);
          const data = await res.json();

          if (!data.ok || !data.items.length) {
            homeGrid.innerHTML =
              '<div class="card-box" style="grid-column:1/-1;text-align:center;color:var(--text-muted);">Chưa có sản phẩm trong danh mục này.</div>';
          } else {
            homeGrid.innerHTML = data.items
              .map(
                (p) => `
                  <article class="product-card">
                    <a href="chi-tiet-san-pham.php?id=${p.id}">
                      <div class="product-thumb">
                        <img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.name)}" loading="lazy">
                      </div>
                      <h3 class="product-name">${escapeHtml(p.name)}</h3>
                      <div class="product-price">${escapeHtml(p.price_text)}</div>
                    </a>
                  </article>
                `
              )
              .join('');
          }

          if (viewAllBtn) {
            viewAllBtn.href = category
              ? `san-pham.php?category=${encodeURIComponent(category)}`
              : 'san-pham.php';
          }
        } catch (err) {
          console.error('Tab filter error:', err);
        } finally {
          homeGrid.style.opacity = '1';
        }
      });
    });
  }

  // =========================================================================
  // 3. HỦY ĐƠN HÀNG BẰNG FETCH API KHÔNG TẢI LẠI TRANG
  // =========================================================================
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.js-cancel-order');
    if (!btn) return;

    const orderId = btn.dataset.orderId;
    if (!confirm(`Bạn có chắc muốn hủy đơn hàng #${orderId}?`)) return;

    btn.disabled = true;
    const formData = new FormData();
    formData.append('action', 'cancel_order');
    formData.append('order_id', orderId);

    try {
      const res = await fetch('api.php', { method: 'POST', body: formData });
      const data = await res.json();
      if (data.ok) {
        const card = btn.closest('.js-order-row');
        if (card) {
          const statusEl = card.querySelector('.js-order-status');
          const payEl = card.querySelector('.js-payment-status');
          if (statusEl) statusEl.textContent = data.new_status;
          if (payEl) payEl.textContent = data.new_payment_status;
        }
        btn.remove();
        alert(data.message);
      } else {
        alert(data.message || 'Không thể hủy đơn hàng.');
        btn.disabled = false;
      }
    } catch (err) {
      alert('Lỗi kết nối máy chủ khi hủy đơn.');
      btn.disabled = false;
    }
  });

  // =========================================================================
  // 4. TUẦN 4 - THAO TÁC DOM CƠ BẢN
  // =========================================================================

  // 4.1 Bật/tắt menu Mobile (Responsive Tuần 3 + DOM Tuần 4)
  const mobileBtn = document.getElementById('mobile-menu-toggle');
  const siteHeader = document.getElementById('site-header');
  if (mobileBtn && siteHeader) {
    mobileBtn.addEventListener('click', () => {
      const isOpen = siteHeader.classList.toggle('menu-open');
      mobileBtn.innerHTML = isOpen
        ? '<i class="ri-close-line"></i>'
        : '<i class="ri-menu-line"></i>';
    });
  }

  // 4.2 Nút cuộn lên đầu trang (DOM + Scroll Event)
  const backToTopBtn = document.getElementById('back-to-top');
  if (backToTopBtn) {
    window.addEventListener('scroll', () => {
      backToTopBtn.classList.toggle('show', window.scrollY > 280);
    });
    backToTopBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // 4.3 Nút tăng / giảm số lượng (- / +) bằng DOM
  document.addEventListener('click', (e) => {
    const minus = e.target.closest('.js-qty-minus');
    const plus = e.target.closest('.js-qty-plus');
    if (!minus && !plus) return;

    const wrap = (minus || plus).closest('.qty-control');
    const input = wrap ? wrap.querySelector('input[type="number"]') : null;
    if (!input) return;

    const min = parseInt(input.min || '1', 10);
    const max = parseInt(input.max || '999', 10);
    let val = parseInt(input.value || '1', 10);

    if (minus) val = Math.max(min, val - 1);
    if (plus) val = Math.min(max, val + 1);
    input.value = val;
  });

  // 4.4 Kiểm tra Form đặt hàng phía client bằng JavaScript DOM
  const checkoutForm = document.getElementById('checkout-form');
  if (checkoutForm) {
    const showFieldError = (input, msg) => {
      input.classList.add('is-invalid');
      let err = input.parentElement.querySelector('.field-error');
      if (!err) {
        err = document.createElement('span');
        err.className = 'field-error';
        input.parentElement.appendChild(err);
      }
      err.textContent = msg;
    };

    const clearFieldError = (input) => {
      input.classList.remove('is-invalid');
      const err = input.parentElement.querySelector('.field-error');
      if (err) err.remove();
    };

    checkoutForm.addEventListener('submit', (e) => {
      let valid = true;
      const nameInput = checkoutForm.querySelector('input[name="full_name"]');
      const phoneInput = checkoutForm.querySelector('input[name="phone"]');
      const emailInput = checkoutForm.querySelector('input[name="email"]');
      const addrInput = checkoutForm.querySelector('input[name="address"]');

      [nameInput, phoneInput, emailInput, addrInput].forEach((el) => el && clearFieldError(el));

      if (nameInput && nameInput.value.trim().length < 2) {
        showFieldError(nameInput, 'Vui lòng nhập họ tên hợp lệ (ít nhất 2 ký tự).');
        valid = false;
      }
      if (phoneInput && !/^(0|\+84)(3|5|7|8|9)[0-9]{8}$/.test(phoneInput.value.replace(/\s+/g, ''))) {
        showFieldError(phoneInput, 'Số điện thoại Việt Nam phải gồm 10 số (VD: 0912345678).');
        valid = false;
      }
      if (emailInput && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim())) {
        showFieldError(emailInput, 'Địa chỉ email không đúng định dạng.');
        valid = false;
      }
      if (addrInput && addrInput.value.trim().length < 5) {
        showFieldError(addrInput, 'Vui lòng nhập địa chỉ giao hàng cụ thể hơn.');
        valid = false;
      }

      if (!valid) {
        e.preventDefault();
      }
    });
  }

  // 4.5 Nút "Tôi đã chuyển khoản MoMo" (Fetch API + cập nhật DOM tức thì)
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.js-confirm-momo');
    if (!btn) return;

    const orderId = btn.dataset.orderId;
    btn.disabled = true;
    btn.textContent = 'Đang gửi xác nhận...';

    const fd = new FormData();
    fd.append('action', 'confirm_momo');
    fd.append('order_id', orderId);

    try {
      const res = await fetch('api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        btn.style.background = '#16a34a';
        btn.innerHTML = '<i class="ri-checkbox-circle-line"></i> Đã báo chuyển khoản (Chờ shop đối soát)';
        const statusNote = document.getElementById('momo-confirm-note');
        if (statusNote) {
          statusNote.style.color = '#166534';
          statusNote.style.fontWeight = '600';
          statusNote.textContent = data.message;
        }
      } else {
        alert(data.message || 'Không thể gửi xác nhận.');
        btn.disabled = false;
        btn.textContent = 'Tôi đã chuyển khoản MoMo';
      }
    } catch (err) {
      alert('Lỗi kết nối máy chủ.');
      btn.disabled = false;
      btn.textContent = 'Tôi đã chuyển khoản MoMo';
    }
  });
});
