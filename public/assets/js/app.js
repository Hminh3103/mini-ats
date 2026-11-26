// Bật/tắt trạng thái "Lưu tin" trên giao diện (chưa gọi server).
document.querySelectorAll('.js-save-job').forEach(function (button) {
  button.addEventListener('click', function () {
    var saved = button.getAttribute('aria-pressed') === 'true';
    button.setAttribute('aria-pressed', String(!saved));
    button.setAttribute('aria-label', saved ? 'Lưu tin tuyển dụng' : 'Bỏ lưu tin tuyển dụng');
    var path = button.querySelector('path');
    if (path) path.setAttribute('fill', saved ? 'none' : 'currentColor');
  });
});

// Nút hiện/ẩn mật khẩu, hai kiểu:
// - Nút icon (trang đăng nhập): tên giữ nguyên, trạng thái báo qua aria-pressed.
// - Nút chữ (data-show-text/data-hide-text, trang đăng ký): đổi chữ "Hiện"/"Ẩn" và tên tương ứng.
document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
  var input = document.getElementById(button.getAttribute('aria-controls'));
  if (!input) return;

  var showIcon = button.querySelector('[data-icon="show"]');
  var hideIcon = button.querySelector('[data-icon="hide"]');
  var isTextToggle = button.hasAttribute('data-show-text');
  button.hidden = false;

  function render(visible) {
    if (isTextToggle) {
      button.textContent = visible ? button.dataset.hideText : button.dataset.showText;
      button.setAttribute('aria-label', visible ? button.dataset.hideLabel : button.dataset.showLabel);
    } else {
      button.setAttribute('aria-pressed', String(visible));
      if (showIcon) showIcon.classList.toggle('hidden', visible);
      if (hideIcon) hideIcon.classList.toggle('hidden', !visible);
    }
  }

  button.addEventListener('click', function () {
    var visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    render(visible);
  });

  // Luôn ẩn lại mật khẩu trước khi gửi form để trình duyệt không lưu dạng text.
  if (input.form) {
    input.form.addEventListener('submit', function () {
      input.type = 'password';
      render(false);
    });
  }
});

// Thanh đo độ mạnh mật khẩu 4 vạch. Chỉ là gợi ý; quy tắc bắt buộc được kiểm tra ở server.
document.querySelectorAll('[data-password-strength]').forEach(function (input) {
  var meter = document.getElementById(input.dataset.passwordStrength);
  if (!meter) return;

  var bars = meter.querySelectorAll('[data-bar]');
  var label = meter.querySelector('[data-label]');
  var names = ['', 'Yếu', 'Trung bình', 'Khá', 'Mạnh'];
  meter.hidden = false;

  function score(value) {
    if (value.length === 0) return 0;
    var s = 1;
    if (value.length >= 8 && /\p{L}/u.test(value) && /\d/.test(value)) s++;
    if (/[a-z]/.test(value) && /[A-Z]/.test(value)) s++;
    if (/[^\p{L}\d]/u.test(value) || value.length >= 12) s++;
    return s;
  }

  input.addEventListener('input', function () {
    var s = score(input.value);
    bars.forEach(function (bar, i) {
      bar.classList.toggle('bg-primary', i < s);
      bar.classList.toggle('bg-hairline', i >= s);
    });
    if (label) label.textContent = s ? 'Độ mạnh: ' + names[s] : '';
  });
});
