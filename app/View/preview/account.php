<nav class="section-links" aria-label="Nghiệp vụ tài khoản">
    <a href="#sign-in">Đăng nhập</a>
    <a href="#sign-up">Đăng ký</a>
    <a href="#reset">Khôi phục mật khẩu</a>
    <a href="#security">Bảo mật</a>
</nav>
<div class="preview-grid">
    <section class="panel form-panel" id="sign-in">
        <h2>Đăng nhập</h2>
        <fieldset class="job-form preview-form" disabled>
            <div class="full-row"><label for="signin-email">Email</label><input type="email" id="signin-email" placeholder="name@example.com"></div>
            <div class="full-row"><label for="signin-password">Mật khẩu</label><input type="password" id="signin-password"></div>
            <div class="full-row"><button class="button" type="button">Đăng nhập</button></div>
        </fieldset>
        <p><a class="text-link" href="#reset">Quên mật khẩu?</a></p>
    </section>
    <section class="panel form-panel" id="sign-up">
        <h2>Đăng ký</h2>
        <fieldset class="job-form preview-form" disabled>
            <div class="full-row"><label for="signup-role">Loại tài khoản</label><select id="signup-role"><option>Ứng viên</option><option>Tài khoản công ty</option></select></div>
            <div class="full-row"><label for="signup-name">Họ tên hoặc tên công ty</label><input id="signup-name"></div>
            <div><label for="signup-email">Email</label><input type="email" id="signup-email"></div>
            <div><label for="signup-password">Mật khẩu</label><input type="password" id="signup-password"></div>
            <div class="full-row"><button class="button" type="button">Tạo tài khoản</button></div>
        </fieldset>
    </section>
    <section class="panel form-panel" id="reset">
        <h2>Khôi phục mật khẩu</h2>
        <fieldset class="job-form preview-form" disabled>
            <div class="full-row"><label for="reset-email">Email đã đăng ký</label><input type="email" id="reset-email"></div>
            <div class="full-row"><button class="button" type="button">Gửi liên kết đặt lại</button></div>
        </fieldset>
        <details class="preview-entry">
            <summary>Đặt lại mật khẩu từ liên kết</summary>
            <fieldset class="job-form preview-form" disabled>
                <div class="full-row"><label for="reset-password">Mật khẩu mới</label><input type="password" id="reset-password"></div>
                <div class="full-row"><button class="button" type="button">Đặt lại mật khẩu</button></div>
            </fieldset>
        </details>
    </section>
    <section class="panel form-panel" id="security">
        <h2>Đổi mật khẩu</h2>
        <fieldset class="job-form preview-form" disabled>
            <div class="full-row"><label for="current-password">Mật khẩu hiện tại</label><input type="password" id="current-password"></div>
            <div class="full-row"><label for="new-password">Mật khẩu mới</label><input type="password" id="new-password"></div>
            <div class="actions full-row"><button class="button" type="button">Lưu mật khẩu</button><button class="button button-outline" type="button">Đăng xuất</button></div>
        </fieldset>
    </section>
</div>
