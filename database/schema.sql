-- KALCER.EXE comic site schema (MySQL / MariaDB)
CREATE DATABASE IF NOT EXISTS komik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE komik;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS chapter_pages;
DROP TABLE IF EXISTS chapters;
DROP TABLE IF EXISTS comic_features;
DROP TABLE IF EXISTS comics;

CREATE TABLE comics (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug          VARCHAR(120) NOT NULL UNIQUE,
  title         VARCHAR(150) NOT NULL,
  tagline       VARCHAR(150) NULL,
  synopsis      TEXT NULL,
  hero_quote    VARCHAR(120) NULL,
  kana_accent   VARCHAR(20)  NULL,
  cover_image   VARCHAR(255) NULL,
  mascot_image  VARCHAR(255) NULL,
  status        ENUM('ongoing','completed','hiatus') NOT NULL DEFAULT 'ongoing',
  is_featured   TINYINT(1) NOT NULL DEFAULT 0,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comic_features (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  comic_id  INT UNSIGNED NOT NULL,
  position  TINYINT UNSIGNED NOT NULL,
  title     VARCHAR(80) NOT NULL,
  body      VARCHAR(255) NOT NULL,
  CONSTRAINT fk_features_comic FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
  UNIQUE KEY uq_feature_pos (comic_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chapters (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  comic_id      INT UNSIGNED NOT NULL,
  number        SMALLINT UNSIGNED NOT NULL,
  title         VARCHAR(150) NOT NULL,
  summary       VARCHAR(255) NULL,
  is_published  TINYINT(1) NOT NULL DEFAULT 1,
  published_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_chapters_comic FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
  UNIQUE KEY uq_chapter_number (comic_id, number),
  KEY idx_chapter_published (comic_id, is_published, number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chapter_pages (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chapter_id   INT UNSIGNED NOT NULL,
  page_number  SMALLINT UNSIGNED NOT NULL,
  image_path   VARCHAR(255) NOT NULL,
  CONSTRAINT fk_pages_chapter FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE CASCADE,
  UNIQUE KEY uq_page_number (chapter_id, page_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin panel ------------------------------------------------------------
CREATE TABLE admins (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username       VARCHAR(50) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  last_login_at  DATETIME NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed logins, used for throttling brute force attempts
CREATE TABLE login_attempts (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip_address    VARCHAR(45) NOT NULL,
  username      VARCHAR(50) NOT NULL,
  attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempts_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
