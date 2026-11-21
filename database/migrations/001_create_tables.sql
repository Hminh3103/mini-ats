-- Mini ATS: schema khởi tạo (MySQL 8+ / MariaDB 10.4+)
CREATE DATABASE IF NOT EXISTS mini_ats CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mini_ats;

CREATE TABLE IF NOT EXISTS jobs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    department  VARCHAR(100) NULL,
    location    VARCHAR(100) NULL,
    status      ENUM('draft', 'open', 'closed') NOT NULL DEFAULT 'draft',
    description TEXT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS candidates (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(150) NOT NULL,
    email       VARCHAR(190) NOT NULL UNIQUE,
    phone       VARCHAR(30) NULL,
    resume_path VARCHAR(255) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS applications (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id       INT UNSIGNED NOT NULL,
    candidate_id INT UNSIGNED NOT NULL,
    stage        ENUM('applied', 'screening', 'interview', 'offer', 'hired', 'rejected') NOT NULL DEFAULT 'applied',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_job_candidate (job_id, candidate_id),
    CONSTRAINT fk_app_job       FOREIGN KEY (job_id)       REFERENCES jobs (id)       ON DELETE CASCADE,
    CONSTRAINT fk_app_candidate FOREIGN KEY (candidate_id) REFERENCES candidates (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
