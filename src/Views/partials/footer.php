<footer class="footer-main">
  <div class="footer-content">
    <div class="footer-col">
      <div class="footer-title">THÔNG TIN CHUNG</div>
      <div class="footer-highlight">Shop Cầu Lông Sports</div>
      <div class="footer-mission">
        "Shop Cầu Lông cam kết mang đến những sản phẩm, dịch vụ chất lượng tốt nhất phục vụ cho người chơi thể thao để
        nâng cao sức khỏe của chính mình."
      </div>
      <div class="footer-vision">
        <span class="footer-highlight">Tầm nhìn:</span> "Trở thành nhà phân phối và sản xuất thể thao lớn nhất Việt Nam"
      </div>
    </div>

    <div class="footer-col">
      <div class="footer-title">THÔNG TIN LIÊN HỆ</div>
      <ul class="footer-list">
        <li>
          <i class="ri-phone-line"></i>
          <span><strong>Hotline:</strong> <span class="hotline">0925 931 331 | 0925 931 332</span></span>
        </li>
        <li>
          <i class="ri-mail-line"></i>
          <span><strong>Email:</strong> <span class="email">info@shopcaulong.vn</span></span>
        </li>
      </ul>

    </div>

    <div class="footer-col">
      <div class="footer-title">CHÍNH SÁCH</div>
      <ul class="footer-list">
        <li><i class="ri-truck-line"></i> Thông tin về vận chuyển và giao nhận</li>
        <li><i class="ri-exchange-dollar-line"></i> Chính sách đổi trả, hoàn tiền</li>
        <li><i class="ri-shield-check-line"></i> Chính sách bảo hành</li>
        <li><i class="ri-error-warning-line"></i> Chính sách xử lý khiếu nại</li>
        <li><i class="ri-truck-fill"></i> Chính sách vận chuyển</li>
        <li><i class="ri-file-list-2-line"></i> Điều khoản sử dụng</li>
        <li><i class="ri-lock-2-line"></i> Chính Sách Bảo Mật Thông Tin</li>
        <li><i class="ri-hand-coin-line"></i> Chính sách nhượng quyền</li>
      </ul>
    </div>

    <div class="footer-col">
      <div class="footer-title">HƯỚNG DẪN</div>
      <ul class="footer-list">
        <li><i class="ri-bank-card-line"></i> Danh sách số tài khoản chính thức của các shop trong hệ thống Shop Cầu
          Lông Sports</li>
        <li><i class="ri-question-answer-line"></i> Hướng dẫn cách chọn vợt cầu lông cho người mới chơi</li>
        <li><i class="ri-money-dollar-circle-line"></i> Hướng dẫn thanh toán</li>
        <li><i class="ri-shield-check-line"></i> <a href="kiem-tra-bao-hanh.php">Kiểm tra bảo hành</a></li>
        <li><i class="ri-file-search-line"></i> <a href="tra-cuu-don-hang.php">Kiểm tra đơn hàng</a></li>
        <li><i class="ri-shopping-bag-3-line"></i> Hướng dẫn mua hàng</li>
      </ul>
    </div>
  </div>

  <div class="footer-bottom">
    Cửa hàng Cầu Lông Sports &nbsp;|&nbsp; Địa chỉ: 02 Võ Oanh, Phường 25, Quận Bình Thạnh, TP.HCM &nbsp;|&nbsp; Email:
    info@shopcaulong.vn<br>
    <span class="footer-cert">
      <img src="assets/images/logo-da-thong-bao-bo-cong-thuong.webp" alt="Đã thông báo Bộ Công Thương">
    </span>
  </div>
</footer>
<!-- Chatbot AI Tư vấn cầu lông (RAG Mini: MySQL + Gemini API) -->
<button type="button" id="ai-chat-toggle" class="ai-chat-toggle" aria-label="Mở trợ lý AI tư vấn cầu lông" title="Tư vấn chọn vợt & giày AI">
  <i class="ri-sparkling-2-fill"></i>
  <span>Tư vấn AI</span>
</button>

<aside id="ai-chat-panel" class="ai-chat-panel" aria-hidden="true">
  <div class="ai-chat-header">
    <div>
      <strong>Trợ lý AI Shop Cầu Lông</strong>
      <small id="ai-chat-model-badge">RAG MySQL · Gemini Pro</small>
    </div>
    <div style="display: flex; align-items: center; gap: 6px;">
      <button type="button" id="ai-chat-clear" class="ai-chat-close" aria-label="Xóa lịch sử chat" title="Xóa lịch sử trò chuyện">
        <i class="ri-delete-bin-line" style="font-size: 15px;"></i>
      </button>
      <button type="button" id="ai-chat-close" class="ai-chat-close" aria-label="Đóng khung chat">
        <i class="ri-close-line"></i>
      </button>
    </div>
  </div>

  <div id="ai-chat-messages" class="ai-chat-messages">
    <div class="ai-msg ai-msg-bot">
      Xin chào! Mình là chuyên gia tư vấn của <strong>Shop Cầu Lông</strong>. Bạn cần tìm vợt (3U/4U/5U), giày cầu lông hay mức căng cước theo ngân sách nào?
    </div>
  </div>

  <div class="ai-chat-prompts" id="ai-chat-prompts">
    <button type="button" class="ai-prompt-chip" data-prompt="Mình mới chơi, tay hơi yếu, ngân sách dưới 1.5 triệu nên mua vợt nào?">Vợt người mới &lt; 1.5tr</button>
    <button type="button" class="ai-prompt-chip" data-prompt="Chân bè nên chọn giày cầu lông Mizuno nào dưới 3 triệu?">Giày Mizuno chân bè</button>
    <button type="button" class="ai-prompt-chip" data-prompt="Tư vấn vợt Yonex thiên công đánh đôi tầm 3 đến 5 triệu">Vợt Yonex thiên công</button>
  </div>

  <form id="ai-chat-form" class="ai-chat-form" autocomplete="off">
    <input type="text" id="ai-chat-input" class="ai-chat-input" placeholder="Hỏi về vợt, giày, size, ngân sách..." required>
    <button type="submit" id="ai-chat-send" class="ai-chat-send" aria-label="Gửi câu hỏi">
      <i class="ri-send-plane-2-fill"></i>
    </button>
  </form>
</aside>

<button type="button" id="back-to-top" class="back-to-top" aria-label="Lên đầu trang" title="Lên đầu trang">
  <i class="ri-arrow-up-line"></i>
</button>
<script src="assets/js/main.js"></script>
</body>

</html>