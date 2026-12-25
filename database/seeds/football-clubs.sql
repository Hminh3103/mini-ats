-- Seed thêm: 12 câu lạc bộ bóng đá lớn ở châu Âu, 48 tin tuyển dụng và 12 tài khoản công ty (dữ liệu mô phỏng).
-- Chạy sau database/schema.sql, trên database đang dùng:
--   mysql -u root -p mini_ats < database/seeds/football-clubs.sql
-- Trên hosting (phpMyAdmin): chọn database rồi Import tệp này.
-- Tệp cố ý không có "USE mini_ats" vì tên database trên hosting thường khác.
-- Chạy lại nhiều lần không tạo trùng công ty hoặc tin (so theo tên công ty và tiêu đề tin).

-- Cùng collation với bảng để so sánh chuỗi trong bảng tạm không bị lỗi "Illegal mix of collations".
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

START TRANSACTION;

SET @admin = (SELECT MIN(id) FROM users WHERE role = 'admin');

-- ---------------------------------------------------------------------------
-- 1. Câu lạc bộ
-- ---------------------------------------------------------------------------
INSERT INTO companies (name, address, industry, company_size, description, status, approved_by, approved_at)
SELECT s.name, s.address, 'Khác', s.company_size,
       CONCAT(s.description, '\nDữ liệu mô phỏng phục vụ đồ án, không phải thông tin chính thức của câu lạc bộ.'),
       'active', @admin, NOW()
FROM (
    SELECT 'Real Madrid C.F.' AS name, 'Santiago Bernabéu, Madrid, Tây Ban Nha' AS address, '500+' AS company_size, 'Câu lạc bộ bóng đá thủ đô Madrid, giàu thành tích tại đấu trường châu Âu.' AS description
    UNION ALL SELECT 'FC Barcelona', 'Camp Nou, Barcelona, Tây Ban Nha', '500+', 'Câu lạc bộ xứ Catalonia nổi tiếng với lò đào tạo La Masia.'
    UNION ALL SELECT 'FC Bayern München', 'Allianz Arena, München, Đức', '500+', 'Câu lạc bộ thành công nhất nước Đức.'
    UNION ALL SELECT 'Liverpool F.C.', 'Anfield, Liverpool, Anh', '500+', 'Câu lạc bộ vùng Merseyside với truyền thống lâu đời.'
    UNION ALL SELECT 'Manchester City F.C.', 'Etihad Stadium, Manchester, Anh', '500+', 'Câu lạc bộ thành Manchester, mạnh về phân tích dữ liệu và học viện.'
    UNION ALL SELECT 'Arsenal F.C.', 'Emirates Stadium, London, Anh', '500+', 'Câu lạc bộ phía bắc London.'
    UNION ALL SELECT 'Chelsea F.C.', 'Stamford Bridge, London, Anh', '500+', 'Câu lạc bộ phía tây London.'
    UNION ALL SELECT 'Paris Saint-Germain', 'Parc des Princes, Paris, Pháp', '500+', 'Câu lạc bộ lớn của thủ đô nước Pháp.'
    UNION ALL SELECT 'Juventus F.C.', 'Allianz Stadium, Torino, Ý', '500+', 'Câu lạc bộ giàu thành tích của bóng đá Ý.'
    UNION ALL SELECT 'AC Milan', 'San Siro, Milano, Ý', '200 - 500', 'Câu lạc bộ áo sọc đỏ đen thành Milano.'
    UNION ALL SELECT 'Inter Milan', 'San Siro, Milano, Ý', '200 - 500', 'Câu lạc bộ áo sọc xanh đen thành Milano.'
    UNION ALL SELECT 'Borussia Dortmund', 'Signal Iduna Park, Dortmund, Đức', '200 - 500', 'Câu lạc bộ vùng Ruhr, nổi tiếng phát triển cầu thủ trẻ.'
) AS s
WHERE NOT EXISTS (SELECT 1 FROM companies c WHERE c.name = s.name);

-- ---------------------------------------------------------------------------
-- 2. Tin tuyển dụng: mẫu vị trí ghép với từng câu lạc bộ
-- ---------------------------------------------------------------------------
-- Lương theo VND/tháng (ví dụ 150000000 = 150 triệu); NULL = thỏa thuận.
INSERT INTO jobs (company_id, category_id, title, department, location, level, employment_type,
                  salary_min, salary_max, vacancies, status, published_at, description, requirements, benefits, deadline)
SELECT c.id, cat.id, r.title, r.department, p.location, r.level, r.employment_type,
       p.salary_min, p.salary_max, p.vacancies, 'open', NOW() - INTERVAL p.age_days DAY,
       CONCAT(r.description, '\nTin mô phỏng phục vụ đồ án, không phải tin tuyển dụng chính thức của câu lạc bộ.'),
       r.requirements, r.benefits, CURDATE() + INTERVAL p.open_days DAY
FROM (
    SELECT 'head_coach' AS role, 'Huấn luyện viên trưởng' AS title, 'Ban huấn luyện' AS department, 'khac' AS category, 'manager' AS level, 'contract' AS employment_type,
           'Xây dựng triết lý thi đấu và giáo án cho đội một.\nQuyết định đội hình, chiến thuật và quản lý ban huấn luyện.' AS description,
           'Có bằng UEFA Pro.\nTối thiểu 5 năm dẫn dắt đội bóng chuyên nghiệp.' AS requirements,
           'Thưởng theo danh hiệu.\nNhà ở và xe đưa đón.' AS benefits
    UNION ALL SELECT 'assistant_coach', 'Trợ lý huấn luyện viên (Assistant Coach)', 'Ban huấn luyện', 'khac', 'senior', 'contract',
           'Hỗ trợ huấn luyện viên trưởng lên giáo án và điều hành buổi tập.', 'Có bằng UEFA A trở lên.\nGiao tiếp tiếng Anh tốt.', 'Thưởng theo thành tích đội một.'
    UNION ALL SELECT 'gk_coach', 'Huấn luyện viên thủ môn', 'Ban huấn luyện', 'khac', 'senior', 'contract',
           'Phụ trách chương trình tập luyện riêng cho thủ môn.', 'Có chứng chỉ UEFA Goalkeeper A.\nTừng làm việc với đội chuyên nghiệp.', 'Bảo hiểm cao cấp.'
    UNION ALL SELECT 'academy_coach', 'Huấn luyện viên đội trẻ (Academy Coach)', 'Học viện', 'khac', 'middle', 'full_time',
           'Huấn luyện các lứa U15 - U19 theo định hướng của câu lạc bộ.', 'Có bằng UEFA B.\nYêu thích đào tạo trẻ.', 'Được tài trợ học nâng cao bằng cấp.'
    UNION ALL SELECT 'fitness_coach', 'Huấn luyện viên thể lực (Fitness Coach)', 'Khoa học thể thao', 'khac', 'senior', 'contract',
           'Thiết kế chương trình thể lực và theo dõi tải tập của cầu thủ.', 'Tốt nghiệp ngành khoa học thể thao.\n3 năm kinh nghiệm bóng đá chuyên nghiệp.', 'Trang thiết bị hiện đại.'
    UNION ALL SELECT 'physio', 'Bác sĩ vật lý trị liệu (Physiotherapist)', 'Y tế', 'khac', 'middle', 'full_time',
           'Điều trị chấn thương và xây dựng lộ trình phục hồi.', 'Có chứng chỉ hành nghề vật lý trị liệu.\nSẵn sàng đi cùng đội khi thi đấu xa.', 'Đào tạo chuyên sâu y học thể thao.'
    UNION ALL SELECT 'nutritionist', 'Chuyên gia dinh dưỡng thể thao', 'Y tế', 'khac', 'middle', 'full_time',
           'Lên thực đơn theo lịch tập và thi đấu.', 'Tốt nghiệp ngành dinh dưỡng.\nƯu tiên có kinh nghiệm thể thao đỉnh cao.', 'Ăn trưa tại trung tâm huấn luyện.'
    UNION ALL SELECT 'scout', 'Tuyển trạch viên (Scout)', 'Bộ phận Tuyển trạch', 'khac', 'senior', 'contract',
           'Theo dõi, đánh giá cầu thủ và lập báo cáo chuyển nhượng.', 'Hiểu sâu về chiến thuật.\nSẵn sàng đi công tác thường xuyên.', 'Chi trả toàn bộ công tác phí.'
    UNION ALL SELECT 'analyst', 'Chuyên viên phân tích hiệu suất (Performance Analyst)', 'Bộ phận Phân tích', 'khac', 'middle', 'full_time',
           'Phân tích video và số liệu trận đấu cho ban huấn luyện.', 'Thành thạo công cụ phân tích video.\nKỹ năng trình bày rõ ràng.', 'Vé xem các trận sân nhà.'
    UNION ALL SELECT 'data_engineer', 'Kỹ sư dữ liệu bóng đá (Data Engineer)', 'Phòng Công nghệ', 'cong-nghe-thong-tin', 'senior', 'full_time',
           'Xây dựng kho dữ liệu trận đấu và công cụ báo cáo.', 'Thành thạo SQL và Python.\nCó kinh nghiệm xử lý dữ liệu lớn.', 'Làm việc hybrid.'
    UNION ALL SELECT 'web_dev', 'Lập trình viên Web (PHP)', 'Phòng Công nghệ', 'cong-nghe-thong-tin', 'junior', 'full_time',
           'Phát triển website, hệ thống bán vé và thành viên.', 'Nắm vững PHP, MySQL, HTML.\nBiết sử dụng Git.', 'Được mentor hướng dẫn.\nGiảm giá áo đấu.'
    UNION ALL SELECT 'marketing', 'Chuyên viên Marketing kỹ thuật số', 'Phòng Marketing', 'marketing', 'middle', 'full_time',
           'Triển khai chiến dịch mạng xã hội và nội dung cho người hâm mộ.', '2 năm kinh nghiệm digital marketing.\nTiếng Anh lưu loát.', 'Thưởng theo chiến dịch.'
    UNION ALL SELECT 'commercial', 'Quản lý kinh doanh tài trợ', 'Phòng Thương mại', 'kinh-doanh-ban-hang', 'manager', 'full_time',
           'Tìm kiếm và chăm sóc nhà tài trợ, đối tác thương mại.', '5 năm kinh nghiệm kinh doanh.\nKỹ năng đàm phán tốt.', 'Hoa hồng theo hợp đồng.'
    UNION ALL SELECT 'designer', 'Thiết kế đồ họa (Graphic Designer)', 'Phòng Truyền thông', 'thiet-ke', 'junior', 'full_time',
           'Thiết kế ấn phẩm ngày thi đấu và nội dung mạng xã hội.', 'Thành thạo Photoshop, Illustrator.\nCó portfolio.', 'Môi trường sáng tạo.'
    UNION ALL SELECT 'fan_service', 'Nhân viên chăm sóc người hâm mộ', 'Dịch vụ hội viên', 'cham-soc-khach-hang', 'fresher', 'part_time',
           'Hỗ trợ hội viên về vé, thẻ thành viên và đơn hàng.', 'Giao tiếp tốt.\nLàm được ca cuối tuần.', 'Ca làm linh hoạt.'
    UNION ALL SELECT 'finance', 'Chuyên viên tài chính chuyển nhượng', 'Phòng Tài chính', 'ke-toan-tai-chinh', 'senior', 'full_time',
           'Theo dõi ngân sách chuyển nhượng, quỹ lương và luật công bằng tài chính.', '3 năm kinh nghiệm tài chính.\nHiểu biết về quy định của UEFA là lợi thế.', 'Thưởng cuối mùa giải.'
) AS r
JOIN (
    SELECT 'Real Madrid C.F.' AS club, 'head_coach' AS role, 'Santiago Bernabéu' AS location, 800000000 AS salary_min, 1200000000 AS salary_max, 1 AS vacancies, 1 AS age_days, 30 AS open_days
    UNION ALL SELECT 'Real Madrid C.F.', 'scout', 'Santiago Bernabéu', 80000000, 120000000, 3, 2, 45
    UNION ALL SELECT 'Real Madrid C.F.', 'physio', 'Santiago Bernabéu', 70000000, 100000000, 2, 3, 25
    UNION ALL SELECT 'Real Madrid C.F.', 'marketing', 'Santiago Bernabéu', 45000000, 65000000, 2, 4, 40
    UNION ALL SELECT 'FC Barcelona', 'academy_coach', 'Camp Nou', 50000000, 80000000, 4, 1, 35
    UNION ALL SELECT 'FC Barcelona', 'analyst', 'Camp Nou', 60000000, 90000000, 2, 5, 30
    UNION ALL SELECT 'FC Barcelona', 'nutritionist', 'Camp Nou', 55000000, 75000000, 1, 6, 20
    UNION ALL SELECT 'FC Barcelona', 'finance', 'Camp Nou', NULL, NULL, 1, 7, 28
    UNION ALL SELECT 'FC Bayern München', 'assistant_coach', 'Allianz Arena', 200000000, 350000000, 2, 2, 30
    UNION ALL SELECT 'FC Bayern München', 'data_engineer', 'Allianz Arena', 120000000, 170000000, 1, 3, 40
    UNION ALL SELECT 'FC Bayern München', 'fitness_coach', 'Allianz Arena', 100000000, 150000000, 2, 8, 22
    UNION ALL SELECT 'FC Bayern München', 'commercial', 'Allianz Arena', 130000000, 180000000, 1, 9, 33
    UNION ALL SELECT 'Liverpool F.C.', 'gk_coach', 'Anfield', 150000000, 220000000, 1, 1, 26
    UNION ALL SELECT 'Liverpool F.C.', 'data_engineer', 'Anfield', 110000000, 160000000, 2, 4, 30
    UNION ALL SELECT 'Liverpool F.C.', 'scout', 'Anfield', 75000000, 110000000, 2, 10, 35
    UNION ALL SELECT 'Liverpool F.C.', 'fan_service', 'Anfield', 20000000, 30000000, 6, 11, 18
    UNION ALL SELECT 'Manchester City F.C.', 'analyst', 'Etihad Stadium', 70000000, 100000000, 3, 2, 30
    UNION ALL SELECT 'Manchester City F.C.', 'web_dev', 'Etihad Stadium', 50000000, 70000000, 2, 3, 45
    UNION ALL SELECT 'Manchester City F.C.', 'academy_coach', 'Etihad Stadium', 55000000, 85000000, 3, 6, 25
    UNION ALL SELECT 'Manchester City F.C.', 'designer', 'Etihad Stadium', 40000000, 55000000, 1, 12, 20
    UNION ALL SELECT 'Arsenal F.C.', 'assistant_coach', 'Emirates Stadium', 180000000, 300000000, 1, 5, 30
    UNION ALL SELECT 'Arsenal F.C.', 'physio', 'Emirates Stadium', 75000000, 105000000, 2, 7, 28
    UNION ALL SELECT 'Arsenal F.C.', 'web_dev', 'Emirates Stadium', 45000000, 65000000, 2, 8, 32
    UNION ALL SELECT 'Arsenal F.C.', 'marketing', 'Emirates Stadium', 50000000, 70000000, 1, 13, 24
    UNION ALL SELECT 'Chelsea F.C.', 'head_coach', 'Stamford Bridge', 600000000, 900000000, 1, 2, 21
    UNION ALL SELECT 'Chelsea F.C.', 'scout', 'Stamford Bridge', 80000000, 115000000, 4, 4, 30
    UNION ALL SELECT 'Chelsea F.C.', 'finance', 'Stamford Bridge', 90000000, 130000000, 1, 9, 35
    UNION ALL SELECT 'Chelsea F.C.', 'fitness_coach', 'Stamford Bridge', 95000000, 140000000, 2, 14, 27
    UNION ALL SELECT 'Paris Saint-Germain', 'commercial', 'Parc des Princes', 140000000, 200000000, 1, 3, 40
    UNION ALL SELECT 'Paris Saint-Germain', 'designer', 'Parc des Princes', 40000000, 60000000, 2, 5, 30
    UNION ALL SELECT 'Paris Saint-Germain', 'nutritionist', 'Parc des Princes', 60000000, 85000000, 1, 10, 25
    UNION ALL SELECT 'Paris Saint-Germain', 'fan_service', 'Parc des Princes', 18000000, 28000000, 5, 15, 20
    UNION ALL SELECT 'Juventus F.C.', 'gk_coach', 'Allianz Stadium', 120000000, 180000000, 1, 6, 30
    UNION ALL SELECT 'Juventus F.C.', 'analyst', 'Allianz Stadium', 55000000, 80000000, 2, 7, 34
    UNION ALL SELECT 'Juventus F.C.', 'physio', 'Allianz Stadium', 65000000, 90000000, 2, 11, 22
    UNION ALL SELECT 'Juventus F.C.', 'marketing', 'Allianz Stadium', 40000000, 55000000, 2, 16, 26
    UNION ALL SELECT 'AC Milan', 'fitness_coach', 'San Siro', 85000000, 120000000, 1, 4, 30
    UNION ALL SELECT 'AC Milan', 'academy_coach', 'San Siro', 40000000, 65000000, 3, 8, 38
    UNION ALL SELECT 'AC Milan', 'web_dev', 'San Siro', 35000000, 50000000, 1, 12, 24
    UNION ALL SELECT 'AC Milan', 'designer', 'San Siro', NULL, NULL, 1, 17, 19
    UNION ALL SELECT 'Inter Milan', 'assistant_coach', 'San Siro', 160000000, 250000000, 1, 5, 29
    UNION ALL SELECT 'Inter Milan', 'scout', 'San Siro', 65000000, 95000000, 2, 9, 31
    UNION ALL SELECT 'Inter Milan', 'data_engineer', 'San Siro', 90000000, 130000000, 1, 13, 37
    UNION ALL SELECT 'Inter Milan', 'commercial', 'San Siro', 100000000, 150000000, 1, 18, 23
    UNION ALL SELECT 'Borussia Dortmund', 'academy_coach', 'Signal Iduna Park', 45000000, 70000000, 3, 1, 30
    UNION ALL SELECT 'Borussia Dortmund', 'analyst', 'Signal Iduna Park', 55000000, 80000000, 1, 6, 27
    UNION ALL SELECT 'Borussia Dortmund', 'nutritionist', 'Signal Iduna Park', 50000000, 70000000, 1, 14, 21
    UNION ALL SELECT 'Borussia Dortmund', 'fan_service', 'Signal Iduna Park', 18000000, 25000000, 4, 19, 17
) AS p ON p.role = r.role
JOIN (SELECT name, MIN(id) AS id FROM companies GROUP BY name) AS c ON c.name = p.club
LEFT JOIN job_categories cat ON cat.slug = r.category
WHERE NOT EXISTS (SELECT 1 FROM jobs j WHERE j.company_id = c.id AND j.title = r.title);

-- ---------------------------------------------------------------------------
-- 3. Tài khoản đăng nhập của câu lạc bộ (vai trò 'company')
-- ---------------------------------------------------------------------------
-- Mật khẩu mặc định: Password123 (giống demo.sql). Trên trang công khai, ai đọc được mã nguồn cũng đăng nhập được,
-- nên hãy thay chuỗi hash dưới đây trước khi import. Tạo hash mới:
--   php -r "echo password_hash('mat-khau-moi', PASSWORD_DEFAULT);"
SET @club_pw = '$2y$12$YFCDnyqoj3uNU9hbr8E9oeeDOToDVzYBtCl5gK26.llrJkuXzbEWy';

-- Mỗi công ty chỉ có một tài khoản công ty, nên bỏ qua câu lạc bộ đã có tài khoản.
INSERT INTO users (email, password_hash, full_name, role, company_id)
SELECT a.email, @club_pw, a.club, 'company', c.id
FROM (
    SELECT 'Real Madrid C.F.' AS club, 'company@realmadrid.example' AS email
    UNION ALL SELECT 'FC Barcelona', 'company@barcelona.example'
    UNION ALL SELECT 'FC Bayern München', 'company@bayern.example'
    UNION ALL SELECT 'Liverpool F.C.', 'company@liverpool.example'
    UNION ALL SELECT 'Manchester City F.C.', 'company@mancity.example'
    UNION ALL SELECT 'Arsenal F.C.', 'company@arsenal.example'
    UNION ALL SELECT 'Chelsea F.C.', 'company@chelsea.example'
    UNION ALL SELECT 'Paris Saint-Germain', 'company@psg.example'
    UNION ALL SELECT 'Juventus F.C.', 'company@juventus.example'
    UNION ALL SELECT 'AC Milan', 'company@acmilan.example'
    UNION ALL SELECT 'Inter Milan', 'company@inter.example'
    UNION ALL SELECT 'Borussia Dortmund', 'company@dortmund.example'
) AS a
JOIN (SELECT name, MIN(id) AS id FROM companies GROUP BY name) AS c ON c.name = a.club
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.email = a.email OR (u.role = 'company' AND u.company_id = c.id));

COMMIT;

-- ---------------------------------------------------------------------------
-- 4. Logo (tùy chọn)
-- ---------------------------------------------------------------------------
-- Seed không kèm ảnh nên trang hiển thị chữ cái đầu của câu lạc bộ. Muốn có logo: đăng nhập tài khoản
-- câu lạc bộ rồi tải ảnh lên ở trang hồ sơ công ty, hoặc xem database/seeds/football-logos.sql.
