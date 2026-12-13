/**
 * SHOP CẦU LÔNG - JAVASCRIPT CHÍNH (Chương 3: DOM & Fetch API / AJAX)
 * 1. Live Search gợi ý tìm kiếm trực tiếp có debounce
 * 2. Chuyển tab danh mục trang chủ không cần tải lại trang
 * 3. Hủy đơn hàng trực tiếp bằng Fetch API không reload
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
});
