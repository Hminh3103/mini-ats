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

// Menu tài khoản: mở/đóng bằng click, đóng khi bấm ra ngoài hoặc nhấn Esc.
document.querySelectorAll('[data-menu]').forEach(function (menu) {
  var button = menu.querySelector('[data-menu-button]');
  var panel = menu.querySelector('[data-menu-panel]');
  if (!button || !panel) return;

  function setOpen(open) {
    panel.hidden = !open;
    button.setAttribute('aria-expanded', String(open));
    if (open) {
      var first = panel.querySelector('[role="menuitem"]');
      if (first) first.focus();
    }
  }

  button.addEventListener('click', function () { setOpen(panel.hidden); });
  document.addEventListener('click', function (event) {
    if (!menu.contains(event.target)) setOpen(false);
  });
  menu.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !panel.hidden) {
      setOpen(false);
      button.focus();
    }
  });
});

// Thanh bên trang quản lý trên màn hình nhỏ.
(function () {
  var sidebar = document.querySelector('[data-sidebar]');
  var backdrop = document.querySelector('[data-sidebar-backdrop]');
  var openButton = document.querySelector('[data-sidebar-open]');
  if (!sidebar || !openButton) return;

  function setOpen(open) {
    sidebar.classList.toggle('hidden', !open);
    sidebar.classList.toggle('flex', open);
    if (backdrop) backdrop.hidden = !open;
    openButton.setAttribute('aria-expanded', String(open));
  }

  openButton.addEventListener('click', function () { setOpen(true); });
  document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
    el.addEventListener('click', function () { setOpen(false); });
  });
  if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });
})();

// Đóng Flash Message.
document.querySelectorAll('[data-dismiss]').forEach(function (button) {
  button.addEventListener('click', function () {
    var flash = button.closest('[data-flash]');
    if (flash) flash.remove();
  });
});

// Hộp thoại xác nhận dùng thẻ <dialog>.
document.querySelectorAll('[data-dialog-open]').forEach(function (button) {
  button.addEventListener('click', function () {
    var dialog = document.getElementById(button.dataset.dialogOpen);
    if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
  });
});
document.querySelectorAll('[data-dialog-close]').forEach(function (button) {
  button.addEventListener('click', function () {
    var dialog = button.closest('dialog');
    if (dialog) dialog.close();
  });
});

// Hiển thị tên tệp đã chọn trong ô tải CV / logo.
document.querySelectorAll('[data-file-input]').forEach(function (input) {
  var target = document.getElementById(input.dataset.fileInput);
  if (!target) return;
  input.addEventListener('change', function () {
    target.textContent = input.files.length ? input.files[0].name : target.dataset.empty;
  });
});
