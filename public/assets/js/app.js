// Lưu/bỏ lưu tin: gửi form bằng fetch để không tải lại trang; lỗi mạng thì gửi form như bình thường.
document.querySelectorAll('.js-save-form').forEach(function (form) {
  var button = form.querySelector('button[aria-pressed]');
  var actionInput = form.querySelector('input[name="action"]');
  if (!button || !actionInput || !window.fetch) return;

  function render(saved) {
    button.setAttribute('aria-pressed', String(saved));
    button.setAttribute('aria-label', saved ? button.dataset.labelUnsave : button.dataset.labelSave);
    actionInput.value = saved ? 'unsave' : 'save';
    var path = button.querySelector('path');
    if (path) path.closest('svg').setAttribute('fill', saved ? 'currentColor' : 'none');
    var text = button.querySelector('[data-save-text]');
    if (text) text.textContent = saved ? 'Đã lưu' : 'Lưu tin';
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (button.disabled) return;
    button.disabled = true;
    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    }).then(function (response) {
      return response.json().then(function (data) { return { ok: response.ok, data: data }; });
    }).then(function (result) {
      if (result.ok) {
        render(result.data.saved);
      } else if (result.data && result.data.login) {
        window.location.href = result.data.login;
      } else {
        window.alert((result.data && result.data.message) || 'Không thể lưu tin, vui lòng thử lại.');
      }
    }).catch(function () {
      form.submit();
    }).finally(function () {
      button.disabled = false;
    });
  });
});

// Chặn bấm gửi hai lần (vd: nút "Gửi hồ sơ ứng tuyển").
document.querySelectorAll('[data-submit-once]').forEach(function (button) {
  if (!button.form) return;
  button.form.addEventListener('submit', function () {
    window.setTimeout(function () { button.disabled = true; }, 0);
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

// Đóng Flash Message: bấm nút X hoặc tự ẩn sau 2 giây.
(function () {
  var FLASH_AUTO_HIDE_MS = 2000;
  var FLASH_FADE_MS = 300;

  function removeFlash(flash) {
    if (!flash || flash.dataset.flashClosing) return;
    flash.dataset.flashClosing = '1';
    flash.style.transition = 'opacity ' + FLASH_FADE_MS + 'ms ease';
    flash.style.opacity = '0';
    setTimeout(function () {
      var container = flash.closest('[data-flash-container]');
      flash.remove();
      // Bỏ luôn khung bao ngoài khi hết thông báo để không để lại khoảng trống phía trên trang.
      if (container && !container.querySelector('[data-flash]')) container.remove();
    }, FLASH_FADE_MS);
  }

  document.querySelectorAll('[data-flash]').forEach(function (flash) {
    var button = flash.querySelector('[data-dismiss]');
    if (button) button.addEventListener('click', function () { removeFlash(flash); });
    setTimeout(function () { removeFlash(flash); }, FLASH_AUTO_HIDE_MS);
  });
})();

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

// Mở sẵn hộp thoại có lỗi validate sau khi server trả về (vd: sửa CV chưa hợp lệ).
document.querySelectorAll('dialog[data-open-on-load]').forEach(function (dialog) {
  if (typeof dialog.showModal === 'function') dialog.showModal();
});

// Hiển thị tên tệp đã chọn trong ô tải CV / logo; báo sớm nếu tệp vượt dung lượng (server vẫn kiểm tra lại).
document.querySelectorAll('[data-file-input]').forEach(function (input) {
  var target = document.getElementById(input.dataset.fileInput);
  if (!target) return;
  input.addEventListener('change', function () {
    var file = input.files.length ? input.files[0] : null;
    var max = parseInt(input.dataset.maxBytes || '0', 10);
    if (file && max && file.size > max) {
      input.setCustomValidity('Tệp vượt quá dung lượng cho phép (' + Math.round(max / 1048576) + ' MB).');
      input.reportValidity();
    } else {
      input.setCustomValidity('');
    }
    target.textContent = file ? file.name : target.dataset.empty;
  });
});

// Xem trước ảnh logo vừa chọn trước khi lưu (chỉ hiển thị phía trình duyệt, server vẫn kiểm tra nội dung tệp).
document.querySelectorAll('[data-image-preview]').forEach(function (input) {
  var preview = document.getElementById(input.dataset.imagePreview);
  if (!preview || !window.URL) return;
  var fallback = document.getElementById('logo-initial');
  var original = preview.getAttribute('src');
  var wasHidden = preview.hidden;
  input.addEventListener('change', function () {
    var file = input.files.length ? input.files[0] : null;
    if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
    if (file && /^image\/(png|jpeg|webp)$/.test(file.type)) {
      preview.dataset.objectUrl = URL.createObjectURL(file);
      preview.src = preview.dataset.objectUrl;
      preview.hidden = false;
      if (fallback) fallback.hidden = true;
    } else {
      delete preview.dataset.objectUrl;
      preview.src = original || '';
      preview.hidden = wasHidden;
      if (fallback) fallback.hidden = !wasHidden;
    }
  });
});
