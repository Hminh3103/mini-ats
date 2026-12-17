-- Dữ liệu demo cho môi trường phát triển (KHÔNG dùng cho production).
-- Chạy sau database/schema.sql trên database mới:
--   mysql -u root -p mini_ats < database/seeds/demo.sql
-- Mọi tài khoản demo dùng mật khẩu: Password123
USE mini_ats;
SET NAMES utf8mb4;

SET @pw = '$2y$12$YFCDnyqoj3uNU9hbr8E9oeeDOToDVzYBtCl5gK26.llrJkuXzbEWy';

-- Quản trị viên
INSERT INTO users (email, password_hash, full_name, role) VALUES ('admin@example.com', @pw, 'Quản trị viên', 'admin');
SET @admin = LAST_INSERT_ID();

-- Công ty đã được duyệt
INSERT INTO companies (name, email, phone, address, industry, company_size, description, status, approved_by, approved_at) VALUES
  ('Công ty TNHH Phần mềm ABC', 'contact@abc-soft.example', '028 3800 0001', '123 Nguyễn Huệ, Quận 1, TP. HCM', 'Công nghệ thông tin', '100 - 200',
   'Công ty phần mềm với hơn 10 năm kinh nghiệm xây dựng giải pháp quản trị doanh nghiệp.', 'active', @admin, NOW());
SET @abc = LAST_INSERT_ID();
INSERT INTO companies (name, email, address, industry, company_size, description, status, approved_by, approved_at) VALUES
  ('Công ty CP Thương mại Bình Minh', 'hr@binhminh.example', '45 Láng Hạ, Đống Đa, Hà Nội', 'Thương mại', '50 - 100',
   'Nhà phân phối hàng tiêu dùng trên toàn quốc.', 'active', @admin, NOW());
SET @bm = LAST_INSERT_ID();
INSERT INTO companies (name, address, industry, company_size, description, status, approved_by, approved_at) VALUES
  ('Studio Sáng Tạo Eco', '12 Bạch Đằng, Hải Châu, Đà Nẵng', 'Khác', '10 - 50', 'Studio thiết kế sản phẩm số.', 'active', @admin, NOW());
SET @eco = LAST_INSERT_ID();
-- Công ty chờ duyệt: tài khoản công ty chưa đăng nhập được
INSERT INTO companies (name, industry, status) VALUES ('Công ty Truyền thông Cánh Diều', 'Khác', 'pending');
SET @pending = LAST_INSERT_ID();

INSERT INTO users (email, password_hash, full_name, role, company_id) VALUES
  ('company@abc-soft.example', @pw, 'Lê Minh Quân', 'company', @abc),
  ('hr@abc-soft.example', @pw, 'Trần Thu Hà', 'hr', @abc),
  ('company@binhminh.example', @pw, 'Phạm Bình', 'company', @bm),
  ('company@eco.example', @pw, 'Võ Eco', 'company', @eco),
  ('company@canhdieu.example', @pw, 'Đỗ Cánh Diều', 'company', @pending);
SET @hr = (SELECT id FROM users WHERE email = 'hr@abc-soft.example');
-- HR bị khóa: không đăng nhập được
INSERT INTO users (email, password_hash, full_name, role, company_id, status) VALUES
  ('locked.hr@abc-soft.example', @pw, 'HR Bị Khóa', 'hr', @abc, 'locked');

-- Ứng viên
INSERT INTO users (email, password_hash, full_name, phone, role) VALUES ('candidate@example.com', @pw, 'Nguyễn Văn An', '0901000001', 'candidate');
SET @cand = LAST_INSERT_ID();
INSERT INTO candidate_profiles (user_id, headline) VALUES (@cand, 'PHP Developer 2 năm kinh nghiệm');
INSERT INTO users (email, password_hash, full_name, role) VALUES ('candidate2@example.com', @pw, 'Trần Thị Bích', 'candidate');
INSERT INTO candidate_profiles (user_id) VALUES (LAST_INSERT_ID());

-- Tin tuyển dụng (category_id theo thứ tự trong schema.sql: 1 CNTT, 2 Kinh doanh, 3 Marketing, 4 Kế toán, 5 Nhân sự, 6 Thiết kế, 7 CSKH, 8 Khác)
INSERT INTO jobs (company_id, category_id, created_by, title, department, location, level, employment_type, salary_min, salary_max, vacancies, status, published_at, description, requirements, benefits, deadline) VALUES
  (@abc, 1, @hr, 'Lập trình viên PHP (Laravel)', 'Phòng Kỹ thuật', 'TP. Hồ Chí Minh', 'junior', 'full_time', 15000000, 25000000, 2, 'open', NOW() - INTERVAL 1 DAY,
   'Phát triển và bảo trì các module backend cho hệ thống quản lý bán hàng.\nThiết kế API RESTful, tối ưu truy vấn MySQL.\nPhối hợp với team Frontend và QA để bàn giao tính năng đúng hạn.',
   'Tối thiểu 1 năm kinh nghiệm PHP, ưu tiên Laravel.\nNắm vững OOP, MVC, Git; có kiến thức về bảo mật web cơ bản.\nTiếng Anh đọc hiểu tài liệu kỹ thuật.',
   'Lương tháng 13, thưởng dự án; review lương 2 lần/năm.\nBảo hiểm đầy đủ, khám sức khỏe định kỳ.\nLàm việc hybrid 2 ngày/tuần.', CURDATE() + INTERVAL 30 DAY),
  (@abc, 1, @hr, 'Backend Developer (Node.js)', 'Phòng Kỹ thuật', 'TP. Hồ Chí Minh', 'middle', 'full_time', 20000000, 30000000, 1, 'open', NOW() - INTERVAL 2 DAY,
   'Xây dựng dịch vụ thanh toán.\nViết unit test và tài liệu API.', 'Ít nhất 2 năm Node.js.\nHiểu biết về hệ thống phân tán.', 'Thưởng hiệu suất theo quý.', CURDATE() + INTERVAL 20 DAY),
  (@abc, 1, @hr, 'Thực tập sinh PHP', 'Phòng Kỹ thuật', 'TP. Hồ Chí Minh', 'intern', 'internship', 3000000, 5000000, 3, 'open', NOW() - INTERVAL 3 DAY,
   'Hỗ trợ phát triển tính năng nhỏ dưới sự hướng dẫn của mentor.', 'Sinh viên năm 3-4 ngành CNTT.', 'Hỗ trợ ký thực tập, cơ hội lên chính thức.', NULL),
  (@abc, 6, @hr, 'Thiết kế UI/UX', 'Phòng Sản phẩm', 'Hà Nội', 'senior', 'full_time', 18000000, 30000000, 1, 'open', NOW() - INTERVAL 4 DAY,
   'Thiết kế giao diện web và mobile.', 'Thành thạo Figma.', 'Môi trường sáng tạo.', CURDATE() + INTERVAL 15 DAY),
  (@abc, 1, @hr, 'Tester / QA Engineer', 'Phòng Kỹ thuật', 'Đà Nẵng', 'fresher', 'full_time', 9000000, 13000000, 2, 'open', NOW() - INTERVAL 5 DAY,
   'Viết test case, kiểm thử chức năng.', 'Tư duy logic tốt.', 'Đào tạo bài bản.', CURDATE() + INTERVAL 25 DAY),
  (@bm, 2, NULL, 'Nhân viên Kinh doanh B2B', 'Phòng Kinh doanh', 'Hà Nội', 'junior', 'full_time', 10000000, 18000000, 5, 'open', NOW() - INTERVAL 1 DAY,
   'Tìm kiếm và chăm sóc khách hàng doanh nghiệp.', 'Kỹ năng giao tiếp tốt.', 'Hoa hồng hấp dẫn.', CURDATE() + INTERVAL 40 DAY),
  (@bm, 4, NULL, 'Kế toán tổng hợp', 'Phòng Tài chính', 'Hà Nội', 'middle', 'full_time', NULL, NULL, 1, 'open', NOW() - INTERVAL 6 DAY,
   'Hạch toán, lập báo cáo tài chính.', 'Có chứng chỉ kế toán trưởng là lợi thế.', 'Thưởng Tết.', CURDATE() + INTERVAL 10 DAY),
  (@bm, 7, NULL, 'Nhân viên Chăm sóc khách hàng', 'Phòng CSKH', 'Cần Thơ', 'fresher', 'part_time', 6000000, 9000000, 4, 'open', NOW() - INTERVAL 7 DAY,
   'Tư vấn qua điện thoại và chat.', 'Giọng nói rõ ràng.', 'Ca linh hoạt.', CURDATE() + INTERVAL 12 DAY),
  (@bm, 3, NULL, 'Chuyên viên Marketing Online', 'Phòng Marketing', 'TP. Hồ Chí Minh', 'junior', 'full_time', 12000000, 20000000, 1, 'open', NOW() - INTERVAL 8 DAY,
   'Lên kế hoạch quảng cáo đa kênh.', 'Có kinh nghiệm Facebook/Google Ads.', 'Ngân sách đào tạo.', CURDATE() + INTERVAL 18 DAY),
  (@bm, 5, NULL, 'Chuyên viên Tuyển dụng', 'Phòng Nhân sự', 'Hà Nội', 'middle', 'full_time', 13000000, 17000000, 1, 'open', NOW() - INTERVAL 9 DAY,
   'Tuyển dụng nhân sự khối kinh doanh.', '2 năm kinh nghiệm tuyển dụng.', 'Môi trường năng động.', CURDATE() + INTERVAL 22 DAY),
  (@eco, 6, NULL, 'Graphic Designer', 'Studio', 'Đà Nẵng', 'junior', 'freelance', 8000000, 15000000, 2, 'open', NOW() - INTERVAL 10 DAY,
   'Thiết kế ấn phẩm truyền thông.', 'Portfolio tốt.', 'Làm việc từ xa.', CURDATE() + INTERVAL 35 DAY),
  (@eco, 1, NULL, 'Fullstack PHP/Vue', 'Studio', 'Đà Nẵng', 'senior', 'contract', 25000000, 35000000, 1, 'open', NOW() - INTERVAL 11 DAY,
   'Phát triển sản phẩm SaaS.', 'PHP và Vue.js thành thạo.', 'Hợp đồng 12 tháng.', CURDATE() + INTERVAL 28 DAY),
  (@eco, 8, NULL, 'Trợ lý dự án', 'Studio', 'Đà Nẵng', 'fresher', 'full_time', 8000000, 10000000, 1, 'open', NOW() - INTERVAL 12 DAY,
   'Hỗ trợ quản lý tiến độ dự án.', 'Cẩn thận, chủ động.', 'Đồng nghiệp thân thiện.', CURDATE() + INTERVAL 14 DAY),
  -- Các tin KHÔNG được hiển thị cho ứng viên:
  (@abc, 1, @hr, 'DevOps Engineer (đã đóng)', 'Phòng Kỹ thuật', 'TP. Hồ Chí Minh', 'senior', 'full_time', 30000000, 45000000, 1, 'closed', NOW() - INTERVAL 30 DAY,
   'Vận hành hạ tầng.', 'Kinh nghiệm Kubernetes.', 'Lương cạnh tranh.', CURDATE() + INTERVAL 5 DAY),
  (@abc, 1, @hr, 'Data Analyst (hết hạn)', 'Phòng Dữ liệu', 'Hà Nội', 'junior', 'full_time', 14000000, 20000000, 1, 'open', NOW() - INTERVAL 40 DAY,
   'Phân tích dữ liệu kinh doanh.', 'SQL tốt.', 'Thưởng dự án.', CURDATE() - INTERVAL 1 DAY),
  (@abc, 1, @hr, 'Mobile Developer (bản nháp)', 'Phòng Kỹ thuật', 'TP. Hồ Chí Minh', 'middle', 'full_time', 20000000, 28000000, 1, 'draft', NULL,
   'Phát triển ứng dụng Flutter.', 'Kinh nghiệm Flutter.', 'Thiết bị làm việc.', CURDATE() + INTERVAL 30 DAY),
  (@pending, 3, NULL, 'Content Writer (công ty chờ duyệt)', 'Marketing', 'Hà Nội', 'junior', 'full_time', 9000000, 12000000, 1, 'open', NOW(),
   'Viết nội dung.', 'Viết tốt.', 'Linh hoạt.', CURDATE() + INTERVAL 30 DAY);
