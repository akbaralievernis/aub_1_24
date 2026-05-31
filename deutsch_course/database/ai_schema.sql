-- ============================================================================
-- DEUTSCHBLITZ AI PIPELINE — Схема базы данных
-- Оптимизирована для хранения пословных таймкодов (Word-level timestamps)
-- ============================================================================

CREATE TABLE IF NOT EXISTS ai_generated_tracks (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    video_id        INT UNSIGNED NOT NULL COMMENT 'Связь с основной таблицей videos',
    original_file   VARCHAR(500) NOT NULL COMMENT 'Путь к исходному видео',
    audio_file      VARCHAR(500) NOT NULL COMMENT 'Путь к извлеченному аудио .mp3',
    language_code   VARCHAR(10)  DEFAULT 'de' COMMENT 'Исходный язык распознавания',
    status          ENUM('processing', 'completed', 'failed') DEFAULT 'processing',
    error_message   TEXT         DEFAULT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_video (video_id)
) ENGINE=InnoDB COMMENT='Реестр задач ИИ-пайплайна';


CREATE TABLE IF NOT EXISTS ai_word_cues (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    track_id        INT UNSIGNED NOT NULL COMMENT 'Связь с ai_generated_tracks',
    word_index      INT UNSIGNED NOT NULL COMMENT 'Порядковый номер слова в потоке',
    start_time      DECIMAL(10, 3) NOT NULL COMMENT 'Начало произношения (секунды)',
    end_time        DECIMAL(10, 3) NOT NULL COMMENT 'Конец произношения (секунды)',
    word_de         VARCHAR(100) NOT NULL COMMENT 'Распознанное слово в оригинале',
    word_ru         VARCHAR(255) NOT NULL COMMENT 'Контекстный перевод слова',
    confidence      DECIMAL(4, 3) DEFAULT 1.000 COMMENT 'Уверенность ИИ-модели (0-1)',

    FOREIGN KEY (track_id) REFERENCES ai_generated_tracks(id) ON DELETE CASCADE,
    INDEX idx_track_time (track_id, start_time)
) ENGINE=InnoDB COMMENT='Пословные таймкоды и переводы, сгенерированные ИИ';
