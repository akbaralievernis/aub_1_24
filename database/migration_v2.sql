-- =================================================================
-- Миграция v2: Полный апгрейд Портала АУБ-1-24
-- =================================================================

USE student_portal;

-- 1. Обновить поля в student_profiles (добавить отсутствующие)
ALTER TABLE student_profiles
  ADD COLUMN avatar_path VARCHAR(255) NULL,
  ADD COLUMN photo_path VARCHAR(255) NULL,
  ADD COLUMN video_url VARCHAR(255) NULL,
  ADD COLUMN extra_text TEXT NULL,
  ADD COLUMN github_url VARCHAR(255) NULL,
  ADD COLUMN linkedin_url VARCHAR(255) NULL,
  ADD COLUMN telegram VARCHAR(100) NULL,
  ADD COLUMN specialty VARCHAR(255) NULL;

-- 2. Обновить роль teacher в users
ALTER TABLE users
  MODIFY COLUMN role ENUM('student','teacher','admin') NOT NULL DEFAULT 'student';

-- 3. Поле last_seen
ALTER TABLE users ADD COLUMN last_seen TIMESTAMP NULL DEFAULT NULL;

-- 4. Таблица subjects
CREATE TABLE IF NOT EXISTS subjects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  icon VARCHAR(50) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO subjects (id, name, icon) VALUES
  (1, 'Разработка игр на Javascript', '🎮'),
  (2, 'Правоведение, правовые основы профессиональной деятельности', '⚖️'),
  (3, 'Инженерная и компьютерная графика', '📐'),
  (4, 'Техническая физика', '⚛️'),
  (5, 'Производственная практика', '🛠️'),
  (6, 'Основы научных исследований', '🔬'),
  (7, 'Физическое воспитание', '⚽');

-- 5. Таблица posts
CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_post_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Таблица настроек портала
CREATE TABLE IF NOT EXISTS portal_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT NULL,
  label VARCHAR(255) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO portal_settings (setting_key, setting_value, label) VALUES
  ('bilim_arena_url', 'http://localhost/bilim-arena', 'URL Bilim Arena'),
  ('bilim_arena_enabled', '1', 'Bilim Arena включена'),
  ('startup_checker_url', 'http://startup-checker-php70.local', 'URL Startup Checker'),
  ('startup_checker_enabled', '1', 'Startup Checker включён'),
  ('teacher_invite_code', 'TEACHER2024', 'Код приглашения для учителей'),
  ('site_announcement', '', 'Объявление на главной странице');

-- 7. Таблица проектов (без FK на subjects для совместимости)
CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT NULL,
  file_path VARCHAR(500) NULL,
  file_original_name VARCHAR(255) NULL,
  file_size INT UNSIGNED NULL,
  link_url VARCHAR(500) NULL,
  tags VARCHAR(255) NULL,
  status ENUM('draft','submitted','reviewing','approved','rejected') NOT NULL DEFAULT 'submitted',
  teacher_comment TEXT NULL,
  grade VARCHAR(20) NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  submitted_at TIMESTAMP NULL,
  reviewed_at TIMESTAMP NULL,
  reviewed_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_project_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Таблица заданий
CREATE TABLE IF NOT EXISTS assignments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  file_path VARCHAR(500) NULL,
  file_original_name VARCHAR(255) NULL,
  deadline DATETIME NULL,
  max_grade INT UNSIGNED NOT NULL DEFAULT 100,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_assignment_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Таблица сдачи заданий
CREATE TABLE IF NOT EXISTS assignment_submissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  project_id INT UNSIGNED NULL,
  comment TEXT NULL,
  file_path VARCHAR(500) NULL,
  file_original_name VARCHAR(255) NULL,
  grade VARCHAR(20) NULL,
  teacher_comment TEXT NULL,
  status ENUM('submitted','graded','returned','late') NOT NULL DEFAULT 'submitted',
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  graded_at TIMESTAMP NULL,
  CONSTRAINT fk_sub_assignment FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
  CONSTRAINT fk_sub_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_student_assignment (assignment_id, student_id)
) ENGINE=InnoDB;

-- 10. Таблица уведомлений
CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type ENUM('new_assignment','grade_received','comment','announcement','submission') NOT NULL,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  link VARCHAR(500) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Таблица лайков
CREATE TABLE IF NOT EXISTS student_likes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  from_user_id INT UNSIGNED NOT NULL,
  to_user_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_like (from_user_id, to_user_id),
  CONSTRAINT fk_like_from FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_like_to FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =================================================================
-- ГОТОВО! Миграция v2 применена успешно.
-- =================================================================
