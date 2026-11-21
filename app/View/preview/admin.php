<nav class="section-links" aria-label="Nghiệp vụ quản trị">
    <a href="#users">Người dùng &amp; phân quyền</a>
    <a href="#companies">Công ty</a>
    <a href="#activity">Hoạt động tuyển dụng</a>
</nav>
<div class="preview-grid">
    <section class="panel full-row" id="users">
        <div class="panel-heading"><h2>Người dùng &amp; phân quyền</h2></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Bảng người dùng minh họa">
            <table>
                <thead><tr><th scope="col">Tài khoản</th><th scope="col">Loại tài khoản</th><th scope="col">Trạng thái</th><th scope="col">Phân quyền</th></tr></thead>
                <tbody>
                    <tr><th scope="row">Nguyễn Minh Anh</th><td>Ứng viên</td><td><span class="status status-open">Hoạt động</span></td><td><button class="button button-small button-outline" type="button" disabled>Quản lý quyền</button></td></tr>
                    <tr><th scope="row">Studio Mộc</th><td>Tài khoản công ty</td><td><span class="status status-open">Hoạt động</span></td><td><button class="button button-small button-outline" type="button" disabled>Quản lý quyền</button></td></tr>
                    <tr><th scope="row">Trần Mai Linh</th><td>Nhân sự tuyển dụng</td><td><span class="status status-open">Hoạt động</span></td><td><button class="button button-small button-outline" type="button" disabled>Quản lý quyền</button></td></tr>
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel form-panel" id="companies">
        <h2>Công ty</h2>
        <p><strong>Studio Mộc</strong><br><span class="muted">Thiết kế sản phẩm · TP. Hồ Chí Minh</span></p>
        <a class="text-link" href="<?= e(app_path('/preview/company')) ?>">Xem hồ sơ công ty <span aria-hidden="true">→</span></a>
    </section>
    <section class="panel form-panel" id="activity">
        <h2>Hoạt động tuyển dụng</h2>
        <dl class="report-list"><div><dt>Tin đang tuyển</dt><dd>1</dd></div><div><dt>Hồ sơ đã nhận</dt><dd>2</dd></div><div><dt>Lịch phỏng vấn đã lên</dt><dd>1</dd></div></dl>
    </section>
</div>
