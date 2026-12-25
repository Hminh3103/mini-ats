-- Gắn logo cho các câu lạc bộ. Chạy sau football-clubs.sql.
-- Chép các tệp ảnh vào storage/uploads/logos/ TRƯỚC khi chạy, nếu không trang sẽ hiện ảnh hỏng.
-- (storage/uploads không đưa lên Git nên trên hosting phải tải ảnh lên riêng.)
-- Chỉ gắn khi công ty chưa có logo, để không ghi đè logo đã tải lên qua trang hồ sơ công ty.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE companies SET logo_path = 'logos/club-real-madrid.webp' WHERE name = 'Real Madrid C.F.' AND logo_path IS NULL;
UPDATE companies SET logo_path = 'logos/club-barcelona.webp' WHERE name = 'FC Barcelona' AND logo_path IS NULL;
UPDATE companies SET logo_path = 'logos/club-bayern.webp' WHERE name = 'FC Bayern München' AND logo_path IS NULL;
UPDATE companies SET logo_path = 'logos/club-liverpool.webp' WHERE name = 'Liverpool F.C.' AND logo_path IS NULL;
UPDATE companies SET logo_path = 'logos/club-man-city.webp' WHERE name = 'Manchester City F.C.' AND logo_path IS NULL;
UPDATE companies SET logo_path = 'logos/club-man-utd.webp' WHERE name = 'Manchester United F.C.' AND logo_path IS NULL;
