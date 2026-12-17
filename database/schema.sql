-- Mini ATS: schema đầy đủ trong một file (MySQL 8.0.16+ / MariaDB 10.4+)
--
-- Tạo database mini_ats với 12 bảng và dữ liệu lĩnh vực mẫu. Chạy trên database mới
-- (các lệnh CREATE TABLE sẽ báo lỗi nếu bảng đã tồn tại).
-- Mô tả chi tiết: docs/database-design.md
CREATE DATABASE IF NOT EXISTS mini_ats CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mini_ats;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- 1. Công ty và tài khoản
-- ---------------------------------------------------------------------------
CREATE TABLE companies (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(150) NOT NULL,
    email        VARCHAR(190) NULL,
    phone        VARCHAR(30)  NULL,
    website      VARCHAR(255) NULL,
    address      VARCHAR(255) NULL,
    industry     VARCHAR(100) NULL,
    company_size VARCHAR(50)  NULL,
    description  TEXT NULL,
    logo_path    VARCHAR(255) NULL,
    status       ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending',
    approved_by  INT UNSIGNED NULL,
    approved_at  DATETIME NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_companies_status (status),
    KEY idx_companies_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email            VARCHAR(190) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    full_name        VARCHAR(150) NOT NULL,
    phone            VARCHAR(30)  NULL,
    role             ENUM('admin', 'company', 'hr', 'candidate') NOT NULL,
    company_id       INT UNSIGNED NULL,
    status           ENUM('active', 'locked') NOT NULL DEFAULT 'active',
    last_login_at    DATETIME NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- Chỉ có giá trị với tài khoản công ty -> UNIQUE bảo đảm mỗi công ty có đúng một tài khoản công ty.
    owner_company_id INT UNSIGNED AS (CASE WHEN role = 'company' THEN company_id END) STORED,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_owner_company (owner_company_id),
    KEY idx_users_company_role (company_id, role),
    CONSTRAINT fk_users_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE RESTRICT,
    -- Tài khoản công ty và HR bắt buộc thuộc một công ty; Admin và ứng viên thì không.
    CONSTRAINT chk_users_company_link CHECK (
        (role IN ('company', 'hr') AND company_id IS NOT NULL)
        OR (role IN ('admin', 'candidate') AND company_id IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- companies <-> users tham chiếu vòng nên khóa ngoại này thêm sau khi có bảng users.
ALTER TABLE companies
    ADD CONSTRAINT fk_companies_approved_by FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE SET NULL;

-- Hồ sơ chuyên biệt của ứng viên (1-1 với users.role = 'candidate').
-- Các bảng của ứng viên tham chiếu tới đây để bảo đảm người đó là ứng viên.
CREATE TABLE candidate_profiles (
    user_id       INT UNSIGNED PRIMARY KEY,
    headline      VARCHAR(150) NULL,
    date_of_birth DATE NULL,
    gender        ENUM('male', 'female', 'other') NULL,
    address       VARCHAR(255) NULL,
    summary       TEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_candidate_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_reset_tokens (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,          -- SHA-256 (hex) của token; không lưu token gốc
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_password_reset_token (token_hash),
    KEY idx_password_reset_user (user_id),
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. Tin tuyển dụng
-- ---------------------------------------------------------------------------
CREATE TABLE job_categories (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    slug       VARCHAR(120) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_job_categories_name (name),
    UNIQUE KEY uq_job_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO job_categories (name, slug) VALUES
    ('Công nghệ thông tin', 'cong-nghe-thong-tin'),
    ('Kinh doanh / Bán hàng', 'kinh-doanh-ban-hang'),
    ('Marketing', 'marketing'),
    ('Kế toán / Tài chính', 'ke-toan-tai-chinh'),
    ('Nhân sự / Hành chính', 'nhan-su-hanh-chinh'),
    ('Thiết kế', 'thiet-ke'),
    ('Chăm sóc khách hàng', 'cham-soc-khach-hang'),
    ('Khác', 'khac');

CREATE TABLE jobs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id      INT UNSIGNED NOT NULL,
    category_id     INT UNSIGNED NULL,
    created_by      INT UNSIGNED NULL,
    title           VARCHAR(150) NOT NULL,
    department      VARCHAR(100) NULL,
    location        VARCHAR(100) NULL,
    level           ENUM('intern', 'fresher', 'junior', 'middle', 'senior', 'lead', 'manager') NULL,
    employment_type ENUM('full_time', 'part_time', 'internship', 'contract', 'freelance') NOT NULL DEFAULT 'full_time',
    salary_min      INT UNSIGNED NULL,     -- VND/tháng; cả hai NULL = thỏa thuận
    salary_max      INT UNSIGNED NULL,
    vacancies       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    status          ENUM('draft', 'open', 'closed') NOT NULL DEFAULT 'draft',
    published_at    DATETIME NULL,
    view_count      INT UNSIGNED NOT NULL DEFAULT 0,
    description     TEXT NULL,
    requirements    TEXT NULL,
    benefits        TEXT NULL,
    deadline        DATE NULL,             -- "Hết hạn" = deadline < CURDATE(), không lưu thành trạng thái
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_jobs_status_deadline (status, deadline),
    KEY idx_jobs_company_status (company_id, status),
    KEY idx_jobs_category (category_id),
    KEY idx_jobs_location (location),
    CONSTRAINT fk_jobs_company    FOREIGN KEY (company_id)  REFERENCES companies (id)      ON DELETE RESTRICT,
    CONSTRAINT fk_jobs_category   FOREIGN KEY (category_id) REFERENCES job_categories (id) ON DELETE SET NULL,
    CONSTRAINT fk_jobs_created_by FOREIGN KEY (created_by)  REFERENCES users (id)          ON DELETE SET NULL,
    CONSTRAINT chk_jobs_salary    CHECK (salary_min IS NULL OR salary_max IS NULL OR salary_min <= salary_max),
    CONSTRAINT chk_jobs_vacancies CHECK (vacancies >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE favorite_jobs (
    candidate_id INT UNSIGNED NOT NULL,
    job_id       INT UNSIGNED NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (candidate_id, job_id),
    KEY idx_favorite_jobs_job (job_id),
    CONSTRAINT fk_favorite_jobs_candidate FOREIGN KEY (candidate_id) REFERENCES candidate_profiles (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_favorite_jobs_job       FOREIGN KEY (job_id)       REFERENCES jobs (id)                    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. CV và ứng tuyển
-- ---------------------------------------------------------------------------
CREATE TABLE cvs (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    candidate_id  INT UNSIGNED NOT NULL,
    title         VARCHAR(150) NOT NULL,
    file_path     VARCHAR(255) NOT NULL,   -- đường dẫn tương đối trong storage/uploads/
    original_name VARCHAR(255) NOT NULL,
    mime_type     VARCHAR(100) NOT NULL,
    file_size     INT UNSIGNED NOT NULL,   -- byte
    is_default    TINYINT(1) NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- Mỗi ứng viên có tối đa một CV mặc định.
    default_owner_id INT UNSIGNED AS (CASE WHEN is_default = 1 THEN candidate_id END) STORED,
    UNIQUE KEY uq_cvs_file_path (file_path),
    UNIQUE KEY uq_cvs_default_owner (default_owner_id),
    KEY idx_cvs_candidate (candidate_id),
    CONSTRAINT fk_cvs_candidate FOREIGN KEY (candidate_id) REFERENCES candidate_profiles (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE applications (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id            INT UNSIGNED NOT NULL,
    candidate_id      INT UNSIGNED NOT NULL,
    cv_id             INT UNSIGNED NULL,       -- CV đã chọn; NULL nếu ứng viên xóa CV đó sau này
    cv_file_path      VARCHAR(255) NOT NULL,   -- bản sao tệp CV tại thời điểm nộp
    cv_original_name  VARCHAR(255) NOT NULL,
    cover_letter      TEXT NULL,
    status            ENUM('pending', 'reviewing', 'interview', 'passed', 'rejected', 'withdrawn') NOT NULL DEFAULT 'pending',
    status_changed_at DATETIME NULL,
    withdrawn_at      DATETIME NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_applications_job_candidate (job_id, candidate_id),
    KEY idx_applications_candidate (candidate_id, created_at),
    KEY idx_applications_job_status (job_id, status),
    CONSTRAINT fk_applications_job       FOREIGN KEY (job_id)       REFERENCES jobs (id)                    ON DELETE RESTRICT,
    CONSTRAINT fk_applications_candidate FOREIGN KEY (candidate_id) REFERENCES candidate_profiles (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_applications_cv        FOREIGN KEY (cv_id)        REFERENCES cvs (id)                     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_status_histories (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    from_status    ENUM('pending', 'reviewing', 'interview', 'passed', 'rejected', 'withdrawn') NULL,
    to_status      ENUM('pending', 'reviewing', 'interview', 'passed', 'rejected', 'withdrawn') NOT NULL,
    changed_by     INT UNSIGNED NULL,
    note           VARCHAR(500) NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_status_histories_application (application_id, created_at),
    CONSTRAINT fk_status_histories_application FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
    CONSTRAINT fk_status_histories_changed_by  FOREIGN KEY (changed_by)     REFERENCES users (id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE interviews (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id   INT UNSIGNED NOT NULL,
    round_no         TINYINT UNSIGNED NOT NULL DEFAULT 1,
    scheduled_at     DATETIME NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    mode             ENUM('onsite', 'online', 'phone') NOT NULL DEFAULT 'onsite',
    location         VARCHAR(255) NULL,     -- địa chỉ hoặc đường dẫn họp trực tuyến
    note             TEXT NULL,
    status           ENUM('scheduled', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled',
    result           ENUM('pending', 'passed', 'failed') NOT NULL DEFAULT 'pending',
    feedback         TEXT NULL,
    created_by       INT UNSIGNED NULL,
    cancelled_at     DATETIME NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_interviews_application (application_id, round_no),
    KEY idx_interviews_scheduled (scheduled_at),
    CONSTRAINT fk_interviews_application FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
    CONSTRAINT fk_interviews_created_by  FOREIGN KEY (created_by)     REFERENCES users (id)        ON DELETE SET NULL,
    CONSTRAINT chk_interviews_round      CHECK (round_no >= 1),
    CONSTRAINT chk_interviews_duration   CHECK (duration_minutes BETWEEN 5 AND 600)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. Thông báo
-- ---------------------------------------------------------------------------
CREATE TABLE notifications (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    type       VARCHAR(50) NOT NULL,     -- vd: application_submitted, application_status_changed, interview_scheduled
    title      VARCHAR(150) NOT NULL,
    message    VARCHAR(500) NOT NULL,
    link       VARCHAR(255) NULL,        -- đường dẫn nội bộ, vd: /applications/12
    read_at    DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notifications_user_read (user_id, read_at, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
