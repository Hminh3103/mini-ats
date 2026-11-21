<nav class="section-links" aria-label="Nghiệp vụ nhân sự tuyển dụng">
    <a href="<?= e(app_path('/jobs')) ?>">Quản lý tin</a>
    <a href="#manage-job">Chỉnh sửa tin</a>
    <a href="#review">Xét duyệt hồ sơ</a>
    <a href="#interviews">Lịch phỏng vấn</a>
    <a href="#reports">Báo cáo</a>
    <a href="#hr-notifications">Thông báo</a>
</nav>
<div class="preview-grid">
    <section class="panel form-panel full-row" id="manage-job">
        <h2>Chỉnh sửa tin tuyển dụng</h2>
        <details class="preview-entry">
            <summary><strong>Thiết kế giao diện</strong> <span class="status status-open">Đang tuyển</span></summary>
            <div class="job-form preview-form">
                <div><label for="edit-job-title">Tên vị trí</label><input id="edit-job-title" value="Thiết kế giao diện"></div>
                <div><label for="edit-job-location">Địa điểm</label><input id="edit-job-location" value="TP. Hồ Chí Minh"></div>
                <div><label for="edit-job-salary">Mức lương</label><input id="edit-job-salary" value="18–24 triệu đồng/tháng"></div>
                <div><label for="edit-job-deadline">Hạn ứng tuyển</label><input type="date" id="edit-job-deadline" value="2026-11-30"></div>
                <div class="full-row"><label for="edit-job-description">Mô tả công việc và yêu cầu</label><textarea id="edit-job-description" rows="3">Thiết kế giao diện web và ứng dụng. Có kinh nghiệm với Figma và hệ thống thiết kế.</textarea></div>
                <div class="actions full-row"><button class="button" type="button" disabled>Lưu thay đổi</button><button class="button button-outline" type="button" disabled>Đóng tin</button><button class="button button-outline" type="button" disabled>Xóa tin</button></div>
            </div>
        </details>
    </section>
    <section class="panel full-row" id="review">
        <div class="panel-heading"><div><h2>Xét duyệt hồ sơ</h2><p>Vị trí Thiết kế giao diện</p></div></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Bảng hồ sơ minh họa">
            <table>
                <thead><tr><th scope="col">Ứng viên</th><th scope="col">CV đã nộp</th><th scope="col">Trạng thái</th></tr></thead>
                <tbody>
                    <tr><th scope="row">Nguyễn Minh Anh</th><td>CV thiết kế sản phẩm.pdf</td><td><span class="status status-open">Mời phỏng vấn</span></td></tr>
                    <tr><th scope="row">Lê Hoàng Nam</th><td>CV thiết kế giao diện.pdf</td><td><span class="status status-draft">Chờ xét duyệt</span></td></tr>
                </tbody>
            </table>
        </div>
        <div class="panel-body application-demo">
            <div><label for="review-status">Trạng thái mới của Nguyễn Minh Anh</label><select id="review-status"><option>Mời phỏng vấn</option><option>Chờ xét duyệt</option><option>Đang xem xét</option><option>Đạt</option><option>Không đạt</option></select></div>
            <button class="button" type="button" disabled>Cập nhật hồ sơ</button>
        </div>
    </section>
    <section class="panel form-panel" id="interviews">
        <h2>Lịch phỏng vấn</h2>
        <p class="muted">Nguyễn Minh Anh · Thiết kế giao diện</p>
        <div class="job-form preview-form">
            <div><label for="interview-time">Thời gian</label><input type="datetime-local" id="interview-time" value="2026-11-25T09:00"></div>
            <div><label for="interview-type">Hình thức</label><select id="interview-type"><option>Trực tuyến</option><option>Trực tiếp</option></select></div>
            <div class="full-row"><label for="interview-place">Địa điểm hoặc đường dẫn</label><input type="text" id="interview-place" placeholder="Nhập địa điểm hoặc đường dẫn cuộc họp"></div>
            <div class="full-row"><label for="interview-note">Ghi chú</label><textarea id="interview-note" rows="3" placeholder="Chuẩn bị portfolio"></textarea></div>
            <div class="actions full-row"><button class="button" type="button" disabled>Lưu lịch</button><button class="button button-outline" type="button" disabled>Hủy lịch</button></div>
        </div>
    </section>
    <div class="preview-stack">
        <section class="panel form-panel" id="reports">
            <h2>Thống kê ứng tuyển</h2>
            <dl class="report-list"><div><dt>Thiết kế giao diện</dt><dd>2 hồ sơ</dd></div><div><dt>Chuyên viên thiết kế sản phẩm</dt><dd>0 hồ sơ</dd></div></dl>
        </section>
        <section class="panel form-panel" id="hr-notifications">
            <h2>Thông báo</h2>
            <p><strong>Có hồ sơ ứng tuyển mới</strong><br><span class="muted">Lê Hoàng Nam đã ứng tuyển vị trí Thiết kế giao diện.</span></p>
            <a class="text-link" href="#review">Xem hồ sơ <span aria-hidden="true">→</span></a>
        </section>
    </div>
</div>
