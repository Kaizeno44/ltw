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

  // 4.3 Nút tăng / giảm số lượng (- / +) bằng DOM + Tự động cập nhật giá giỏ hàng bằng Fetch API
  const syncCartQuantity = async (input) => {
    const form = input.closest('.js-cart-qty-form');
    if (!form) return;

    const cartKey = form.dataset.cartKey || '';
    const min = parseInt(input.min || '1', 10);
    const max = parseInt(input.max || '999', 10);
    let qty = parseInt(input.value || '1', 10);
    if (isNaN(qty) || qty < min) qty = min;
    if (qty > max) qty = max;
    input.value = qty;

    const fd = new FormData();
    fd.append('action', 'cart_update');
    fd.append('cart_key', cartKey);
    fd.append('quantity', String(qty));

    try {
      const res = await fetch('api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (!data.ok) return;

      input.value = data.qty;
      const row = form.closest('tr');
      const lineCell = row ? row.querySelector('.js-line-total') : null;
      if (lineCell) lineCell.textContent = data.line_text;

      const subEl = document.getElementById('cart-subtotal');
      const shipEl = document.getElementById('cart-shipping');
      const totalEl = document.getElementById('cart-final-total');
      const bankEl = document.getElementById('bank-preview-total');
      const badgeEl = document.getElementById('header-cart-count');

      if (subEl) subEl.textContent = data.subtotal_text;
      if (shipEl) shipEl.textContent = data.shipping_text;
      if (totalEl) totalEl.textContent = data.final_total_text;
      if (bankEl) bankEl.textContent = data.final_total_text;
      if (badgeEl && typeof data.cart_count !== 'undefined') {
        badgeEl.textContent = data.cart_count;
      }
    } catch (err) {
      console.error('Cart update error:', err);
    }
  };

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

    syncCartQuantity(input);
  });

  document.addEventListener('change', (e) => {
    const input = e.target.closest('.js-cart-qty-input');
    if (input) {
      syncCartQuantity(input);
    }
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

  // =========================================================================
  // 5. TUẦN 5 - THÊM GIỎ HÀNG BẰNG FETCH API + TOAST THÔNG BÁO (KHÔNG RELOAD)
  // =========================================================================
  const showToast = (message) => {
    let toast = document.getElementById('app-toast-notify');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'app-toast-notify';
      toast.className = 'toast-notify';
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.remove('show'), 2800);
  };

  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('.js-ajax-cart-form');
    if (!form) return;
    e.preventDefault();

    const fd = new FormData(form);
    fd.set('action', 'cart_add');

    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    try {
      const res = await fetch('api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        const badge = document.getElementById('header-cart-count');
        if (badge) badge.textContent = data.cart_count;
        showToast('🛒 ' + data.message);
      } else {
        showToast(data.message || 'Không thể thêm vào giỏ hàng.');
      }
    } catch (err) {
      showToast('Lỗi kết nối máy chủ.');
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });

  // =========================================================================
  // 6. HERO BANNER SLIDER CHẠY TỰ ĐỘNG TRANG CHỦ
  // =========================================================================
  const heroSlider = document.getElementById('hero-slider');
  if (heroSlider) {
    const slides = heroSlider.querySelectorAll('.hero-slide');
    const dots = heroSlider.querySelectorAll('.slider-dot');
    const prevBtn = heroSlider.querySelector('.slider-prev');
    const nextBtn = heroSlider.querySelector('.slider-next');
    let current = 0;
    let autoTimer = null;

    const showSlide = (idx) => {
      current = (idx + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle('active', i === current));
      dots.forEach((d, i) => d.classList.toggle('active', i === current));
    };

    const startAuto = () => {
      stopAuto();
      autoTimer = setInterval(() => showSlide(current + 1), 4500);
    };

    const stopAuto = () => {
      if (autoTimer) clearInterval(autoTimer);
    };

    if (prevBtn) prevBtn.addEventListener('click', () => { showSlide(current - 1); startAuto(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { showSlide(current + 1); startAuto(); });
    dots.forEach((dot, i) => dot.addEventListener('click', () => { showSlide(i); startAuto(); }));

    heroSlider.addEventListener('mouseenter', stopAuto);
    heroSlider.addEventListener('mouseleave', startAuto);

    startAuto();
  }

  // =========================================================================
  // 8. CHATBOT AI TƯ VẤN CẦU LÔNG (RAG MINI: MYSQL + GEMINI API)
  // =========================================================================
  const aiToggle = document.getElementById('ai-chat-toggle');
  const aiPanel = document.getElementById('ai-chat-panel');
  const aiClose = document.getElementById('ai-chat-close');
  const aiClear = document.getElementById('ai-chat-clear');
  const aiMessages = document.getElementById('ai-chat-messages');
  const aiForm = document.getElementById('ai-chat-form');
  const aiInput = document.getElementById('ai-chat-input');
  const aiSend = document.getElementById('ai-chat-send');
  const aiBadge = document.getElementById('ai-chat-model-badge');
  const aiPrompts = document.getElementById('ai-chat-prompts');

  if (aiToggle && aiPanel && aiMessages && aiForm && aiInput) {
    const STORAGE_KEY = 'scl_ai_chat_state_v1';
    const welcomeHtml = aiMessages.innerHTML;
    const chatHistory = [];
    let savedMessages = [];
    let lastModelUsed = '';

    const formatAiText = (raw) => {
      return escapeHtml(raw)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.+?)\*/g, '<em>$1</em>')
        .replace(/\n/g, '<br>');
    };

    const saveChatState = () => {
      try {
        sessionStorage.setItem(
          STORAGE_KEY,
          JSON.stringify({
            messages: savedMessages.slice(-30),
            model_used: lastModelUsed,
            open: aiPanel.classList.contains('open'),
          })
        );
      } catch (e) {}
    };

    const appendMessage = (role, htmlContent, products = [], persist = true, rawText = '') => {
      const wrap = document.createElement('div');
      wrap.className = `ai-msg ${role === 'user' ? 'ai-msg-user' : 'ai-msg-bot'}`;
      wrap.innerHTML = htmlContent;

      if (role === 'bot' && Array.isArray(products) && products.length > 0) {
        const list = document.createElement('div');
        list.className = 'ai-product-list';
        list.innerHTML = products
          .map(
            (p) => `
              <a class="ai-product-card" href="${escapeHtml(p.url)}">
                <img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.name)}" loading="lazy">
                <div class="ai-product-meta">
                  <div class="ai-product-title">${escapeHtml(p.name)}</div>
                  <div class="ai-product-price">${escapeHtml(p.price_text)}</div>
                </div>
                <i class="ri-arrow-right-s-line"></i>
              </a>
            `
          )
          .join('');
        wrap.appendChild(list);
      }

      aiMessages.appendChild(wrap);
      aiMessages.scrollTop = aiMessages.scrollHeight;

      if (persist) {
        savedMessages.push({ role, text: rawText, products });
        saveChatState();
      }
      return wrap;
    };

    const setPanelOpen = (open) => {
      aiPanel.classList.toggle('open', open);
      aiPanel.setAttribute('aria-hidden', open ? 'false' : 'true');
      saveChatState();
      if (open) {
        aiMessages.scrollTop = aiMessages.scrollHeight;
        setTimeout(() => aiInput.focus(), 120);
      }
    };

    // Khôi phục lịch sử chat khi chuyển trang
    try {
      const rawState = sessionStorage.getItem(STORAGE_KEY);
      if (rawState) {
        const parsed = JSON.parse(rawState);
        if (Array.isArray(parsed.messages)) {
          savedMessages = parsed.messages;
          savedMessages.forEach((m) => {
            const html = m.role === 'user' ? escapeHtml(m.text || '') : formatAiText(m.text || '');
            appendMessage(m.role, html, m.products || [], false);
            chatHistory.push({ role: m.role === 'user' ? 'user' : 'model', text: m.text || '' });
          });
        }
        if (parsed.model_used && aiBadge) {
          lastModelUsed = parsed.model_used;
          aiBadge.textContent = `RAG MySQL · ${lastModelUsed}`;
        }
        if (parsed.open) {
          aiPanel.classList.add('open');
          aiPanel.setAttribute('aria-hidden', 'false');
          aiMessages.scrollTop = aiMessages.scrollHeight;
        }
      }
    } catch (e) {}

    aiToggle.addEventListener('click', () => setPanelOpen(!aiPanel.classList.contains('open')));
    if (aiClose) aiClose.addEventListener('click', () => setPanelOpen(false));
    if (aiClear) {
      aiClear.addEventListener('click', () => {
        savedMessages = [];
        chatHistory.length = 0;
        lastModelUsed = '';
        aiMessages.innerHTML = welcomeHtml;
        if (aiBadge) aiBadge.textContent = 'RAG MySQL · Gemini Pro';
        try {
          sessionStorage.removeItem(STORAGE_KEY);
        } catch (e) {}
      });
    }

    const sendQuestion = async (text) => {
      const question = text.trim();
      if (!question) return;

      appendMessage('user', escapeHtml(question), [], true, question);
      aiInput.value = '';
      aiInput.disabled = true;
      if (aiSend) aiSend.disabled = true;

      const typingEl = appendMessage('bot', '<span class="ai-typing">Đang tra cứu kho hàng &amp; phân tích tư vấn...</span>', [], false);

      try {
        const res = await fetch('api.php?action=ai_chat', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message: question, history: chatHistory }),
        });
        const data = await res.json();
        typingEl.remove();

        if (data.ok) {
          const replyText = data.reply || '';
          chatHistory.push({ role: 'user', text: question });
          chatHistory.push({ role: 'model', text: replyText });
          if (aiBadge && data.model_used) {
            lastModelUsed = data.model_used;
            aiBadge.textContent = `RAG MySQL · ${lastModelUsed}`;
          }
          appendMessage('bot', formatAiText(replyText), data.products || [], true, replyText);
        } else {
          appendMessage('bot', escapeHtml(data.reply || 'Không thể xử lý câu hỏi lúc này.'), [], false);
        }
      } catch (err) {
        typingEl.remove();
        appendMessage('bot', 'Lỗi kết nối máy chủ. Bạn vui lòng thử lại sau giây lát!', [], false);
      } finally {
        aiInput.disabled = false;
        if (aiSend) aiSend.disabled = false;
        aiInput.focus();
      }
    };

    aiForm.addEventListener('submit', (e) => {
      e.preventDefault();
      sendQuestion(aiInput.value);
    });

    if (aiPrompts) {
      aiPrompts.addEventListener('click', (e) => {
        const chip = e.target.closest('.ai-prompt-chip');
        if (!chip) return;
        sendQuestion(chip.dataset.prompt || chip.textContent || '');
      });
    }
  }
});
