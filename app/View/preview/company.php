<nav class="section-links" aria-label="Nghiệp vụ công ty">
    <a href="#company-profile">Thông tin công ty</a>
    <a href="#hr-accounts">Tài khoản HR</a>
    <a href="#new-hr">Thêm tài khoản HR</a>
</nav>
<div class="preview-grid">
    <section class="panel form-panel" id="company-profile">
        <h2>Thông tin công ty</h2>
        <div class="job-form preview-form">
            <div><label for="company-name">Tên công ty</label><input id="company-name" value="Studio Mộc"></div>
            <div><label for="company-industry">Lĩnh vực</label><input id="company-industry" value="Thiết kế sản phẩm"></div>
            <div class="full-row"><label for="company-address">Địa chỉ</label><input id="company-address" value="Quận 3, TP. Hồ Chí Minh"></div>
            <div class="full-row"><label for="company-logo">Logo</label><input type="file" id="company-logo" accept="image/*" disabled></div>
            <div class="full-row"><label for="company-about">Giới thiệu</label><textarea id="company-about" rows="3">Studio thiết kế sản phẩm số tại TP. Hồ Chí Minh.</textarea></div>
            <div class="full-row"><button class="button" type="button" disabled>Lưu thông tin công ty</button></div>
        </div>
    </section>
    <section class="panel form-panel" id="new-hr">
        <h2>Thêm tài khoản HR</h2>
        <div class="job-form preview-form">
            <div class="full-row"><label for="hr-name">Họ và tên</label><input id="hr-name" placeholder="Nhập tên nhân sự"></div>
            <div class="full-row"><label for="hr-email">Email công việc</label><input type="email" id="hr-email" placeholder="hr@example.com"></div>
            <div class="full-row"><button class="button" type="button" disabled>Tạo tài khoản HR</button></div>
        </div>
    </section>
    <section class="panel full-row" id="hr-accounts">
        <div class="panel-heading"><h2>Tài khoản HR</h2></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Bảng tài khoản HR minh họa">
            <table>
                <thead><tr><th scope="col">Nhân sự</th><th scope="col">Email</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
                <tbody>
                    <tr><th scope="row">Trần Mai Linh</th><td>linh@example.com</td><td><span class="status status-open">Hoạt động</span></td><td><button class="button button-small button-outline" type="button" disabled>Khóa</button></td></tr>
                    <tr><th scope="row">Vũ An Bình</th><td>binh@example.com</td><td><span class="status status-closed">Đã khóa</span></td><td><button class="button button-small button-outline" type="button" disabled>Mở khóa</button></td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
