-- ============================================================================
-- DEUTSCHBLITZ — Интеграция в OkuSpace (Схема БД)
-- ============================================================================
-- Этот файл содержит таблицы, которые нужно добавить в базу данных OkuSpace
-- (if0_41812976_student_portal)
-- ============================================================================

-- 1. ВИДЕОУРОКИ
CREATE TABLE IF NOT EXISTS db_videos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug            VARCHAR(100) NOT NULL UNIQUE,
    title_de        VARCHAR(255) NOT NULL,
    title_ru        VARCHAR(255) NOT NULL,
    description_ru  TEXT         DEFAULT NULL,
    video_url       VARCHAR(500) NOT NULL,
    thumbnail_url   VARCHAR(500) DEFAULT NULL,
    duration_sec    INT UNSIGNED DEFAULT 0,
    difficulty      ENUM('A1','A2','B1','B2','C1','C2') DEFAULT 'A1',
    category        VARCHAR(100) DEFAULT NULL,
    word_count      INT UNSIGNED DEFAULT 0,
    view_count      INT UNSIGNED DEFAULT 0,
    is_published    TINYINT(1)   DEFAULT 1,
    sort_order      INT          DEFAULT 0,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. ДОРОЖКИ СУБТИТРОВ
CREATE TABLE IF NOT EXISTS db_subtitle_tracks (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    video_id        INT UNSIGNED NOT NULL,
    language        VARCHAR(5)   NOT NULL,
    label           VARCHAR(50)  NOT NULL,
    vtt_file_path   VARCHAR(500) NOT NULL,
    is_primary      TINYINT(1)   DEFAULT 0,
    cues_parsed     TINYINT(1)   DEFAULT 0,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (video_id) REFERENCES db_videos(id) ON DELETE CASCADE,
    UNIQUE KEY uq_video_lang (video_id, language)
) ENGINE=InnoDB;

-- 3. РЕПЛИКИ (CUES)
CREATE TABLE IF NOT EXISTS db_subtitle_cues (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    track_id        INT UNSIGNED NOT NULL,
    cue_index       INT UNSIGNED NOT NULL,
    start_time      DECIMAL(10,3) NOT NULL,
    end_time        DECIMAL(10,3) NOT NULL,
    text_content    TEXT         NOT NULL,
    text_clean      TEXT         NOT NULL,
    FOREIGN KEY (track_id) REFERENCES db_subtitle_tracks(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. ГЛОБАЛЬНЫЙ СЛОВАРЬ
CREATE TABLE IF NOT EXISTS db_dictionary_words (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    word_lower      VARCHAR(100) NOT NULL UNIQUE,
    word_original   VARCHAR(100) NOT NULL,
    translation     VARCHAR(500) NOT NULL,
    part_of_speech  VARCHAR(100) DEFAULT NULL,
    example_de      TEXT         DEFAULT NULL,
    example_ru      TEXT         DEFAULT NULL,
    phonetic        VARCHAR(200) DEFAULT NULL,
    difficulty      ENUM('A1','A2','B1','B2','C1','C2') DEFAULT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. ЛИЧНЫЙ СЛОВАРЬ (Связано с таблицей 'users' портала)
CREATE TABLE IF NOT EXISTS db_user_saved_words (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL, -- Тип INT соответствует таблице users в OkuSpace
    word_id         INT UNSIGNED DEFAULT NULL,
    word_text       VARCHAR(100) NOT NULL,
    translation     VARCHAR(500) NOT NULL,
    part_of_speech  VARCHAR(100) DEFAULT NULL,
    source_video_id INT UNSIGNED DEFAULT NULL,
    mastery_level   TINYINT UNSIGNED DEFAULT 0,
    times_reviewed  INT UNSIGNED DEFAULT 0,
    last_reviewed   TIMESTAMP    DEFAULT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    -- FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, -- Можно включить, если таблица users гарантированно есть
    FOREIGN KEY (word_id) REFERENCES db_dictionary_words(id) ON DELETE SET NULL,
    FOREIGN KEY (source_video_id) REFERENCES db_videos(id) ON DELETE SET NULL,
    UNIQUE KEY uq_user_word (user_id, word_text)
) ENGINE=InnoDB;

-- 6. ПРОГРЕСС
CREATE TABLE IF NOT EXISTS db_user_progress (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    video_id        INT UNSIGNED NOT NULL,
    watched_seconds INT UNSIGNED DEFAULT 0,
    is_completed    TINYINT(1)   DEFAULT 0,
    words_clicked   INT UNSIGNED DEFAULT 0,
    words_saved     INT UNSIGNED DEFAULT 0,
    last_watched_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (video_id) REFERENCES db_videos(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_video (user_id, video_id)
) ENGINE=InnoDB;
