-- ============================================================================
-- DEUTSCHBLITZ — Полная схема базы данных MySQL
-- Версия: 1.0 (MVP)
-- Совместимость: MySQL 8.0+ / MariaDB 10.5+
-- ============================================================================
-- 
-- АРХИТЕКТУРА:
--   users ─┐
--          ├── user_saved_words (личный словарь)
--          └── user_progress (прогресс по видео)
--
--   videos ─┬── subtitle_tracks (файлы субтитров DE/RU)
--           │     └── subtitle_cues (разобранные реплики)
--           └── video_tags (теги/категории)
--
--   dictionary_words (глобальный словарь с переводами)
--
-- ============================================================================

-- Создание базы данных
CREATE DATABASE IF NOT EXISTS deutschblitz
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE deutschblitz;


-- ============================================================================
-- ТАБЛИЦА 1: ПОЛЬЗОВАТЕЛИ
-- ============================================================================
CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    email           VARCHAR(255) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL COMMENT 'Хэш через password_hash(PASSWORD_BCRYPT)',
    display_name    VARCHAR(100) DEFAULT NULL,
    avatar_url      VARCHAR(500) DEFAULT NULL,
    current_level   ENUM('A1','A2','B1','B2','C1','C2') DEFAULT 'A1',
    xp_total        INT UNSIGNED DEFAULT 0 COMMENT 'Накопленные очки опыта',
    streak_days     INT UNSIGNED DEFAULT 0 COMMENT 'Текущий стрик (дней подряд)',
    streak_last_date DATE        DEFAULT NULL COMMENT 'Дата последнего входа для стрика',
    ui_language     ENUM('ru','de','en') DEFAULT 'ru',
    is_pro          TINYINT(1)   DEFAULT 0,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_email (email),
    INDEX idx_level (current_level)
) ENGINE=InnoDB COMMENT='Таблица зарегистрированных пользователей';


-- ============================================================================
-- ТАБЛИЦА 2: ВИДЕОУРОКИ
-- ============================================================================
-- Каждая запись — это один видеоурок с метаданными.
-- Само видео хранится на диске (или CDN), здесь только путь.
-- ============================================================================
CREATE TABLE IF NOT EXISTS videos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug            VARCHAR(100) NOT NULL UNIQUE COMMENT 'URL-дружественный идентификатор, напр. morning-cafe-talk',
    title_de        VARCHAR(255) NOT NULL COMMENT 'Название на немецком',
    title_ru        VARCHAR(255) NOT NULL COMMENT 'Название на русском',
    description_ru  TEXT         DEFAULT NULL COMMENT 'Описание видео на русском',
    video_url       VARCHAR(500) NOT NULL COMMENT 'Относительный или абсолютный путь к .mp4',
    thumbnail_url   VARCHAR(500) DEFAULT NULL COMMENT 'Путь к обложке (poster)',
    duration_sec    INT UNSIGNED DEFAULT 0 COMMENT 'Длительность в секундах',
    difficulty      ENUM('A1','A2','B1','B2','C1','C2') DEFAULT 'A1',
    category        VARCHAR(100) DEFAULT NULL COMMENT 'Категория: Кафе, Работа, Путешествие и т.д.',
    word_count      INT UNSIGNED DEFAULT 0 COMMENT 'Количество уникальных слов в субтитрах',
    view_count      INT UNSIGNED DEFAULT 0 COMMENT 'Счетчик просмотров',
    is_published    TINYINT(1)   DEFAULT 1,
    sort_order      INT          DEFAULT 0 COMMENT 'Порядок сортировки в каталоге',
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_difficulty (difficulty),
    INDEX idx_published (is_published, sort_order),
    INDEX idx_slug (slug)
) ENGINE=InnoDB COMMENT='Каталог видеоуроков';


-- ============================================================================
-- ТАБЛИЦА 3: ДОРОЖКИ СУБТИТРОВ (Subtitle Tracks)
-- ============================================================================
-- Одно видео может иметь несколько дорожек субтитров (DE, RU, EN).
-- Каждая дорожка ссылается на .vtt файл на диске.
-- ============================================================================
CREATE TABLE IF NOT EXISTS subtitle_tracks (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    video_id        INT UNSIGNED NOT NULL,
    language        VARCHAR(5)   NOT NULL COMMENT 'Код языка: de, ru, en',
    label           VARCHAR(50)  NOT NULL COMMENT 'Отображаемое название: Deutsch, Русский',
    vtt_file_path   VARCHAR(500) NOT NULL COMMENT 'Путь к .vtt файлу на сервере (напр. /subtitles/1_de.vtt)',
    is_primary      TINYINT(1)   DEFAULT 0 COMMENT 'Является ли основной дорожкой для интерактивного разбора',
    cues_parsed     TINYINT(1)   DEFAULT 0 COMMENT 'Были ли реплики разобраны и записаны в subtitle_cues',
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    UNIQUE KEY uq_video_lang (video_id, language),
    INDEX idx_video (video_id)
) ENGINE=InnoDB COMMENT='Файлы субтитров, привязанные к видеоурокам';


-- ============================================================================
-- ТАБЛИЦА 4: РАЗОБРАННЫЕ РЕПЛИКИ СУБТИТРОВ (Subtitle Cues)
-- ============================================================================
-- Сюда PHP-парсер записывает разобранные строки из .vtt файлов.
-- Именно эти данные отправляются как JSON на фронтенд.
-- ============================================================================
CREATE TABLE IF NOT EXISTS subtitle_cues (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    track_id        INT UNSIGNED NOT NULL COMMENT 'FK на subtitle_tracks',
    cue_index       INT UNSIGNED NOT NULL COMMENT 'Порядковый номер реплики (0, 1, 2...)',
    start_time      DECIMAL(10,3) NOT NULL COMMENT 'Время начала в секундах (напр. 2.500)',
    end_time        DECIMAL(10,3) NOT NULL COMMENT 'Время окончания в секундах (напр. 6.000)',
    text_content    TEXT         NOT NULL COMMENT 'Оригинальный текст реплики (с тегами VTT, если есть)',
    text_clean      TEXT         NOT NULL COMMENT 'Очищенный текст (без HTML/VTT тегов)',

    FOREIGN KEY (track_id) REFERENCES subtitle_tracks(id) ON DELETE CASCADE,
    INDEX idx_track_time (track_id, start_time, end_time),
    INDEX idx_track_order (track_id, cue_index)
) ENGINE=InnoDB COMMENT='Разобранные реплики из VTT-файлов субтитров';


-- ============================================================================
-- ТАБЛИЦА 5: ГЛОБАЛЬНЫЙ СЛОВАРЬ (Немецко-русский)
-- ============================================================================
-- Общий словарь платформы. Используется для мгновенного перевода
-- при клике на слово в субтитрах.
-- ============================================================================
CREATE TABLE IF NOT EXISTS dictionary_words (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    word_lower      VARCHAR(100) NOT NULL UNIQUE COMMENT 'Немецкое слово в нижнем регистре (ключ поиска)',
    word_original   VARCHAR(100) NOT NULL COMMENT 'Оригинальное написание (с заглавной, если существительное)',
    translation     VARCHAR(500) NOT NULL COMMENT 'Перевод на русский',
    part_of_speech  VARCHAR(100) DEFAULT NULL COMMENT 'Часть речи: Существительное (der/die/das), Глагол, Прилагательное...',
    example_de      TEXT         DEFAULT NULL COMMENT 'Пример использования на немецком',
    example_ru      TEXT         DEFAULT NULL COMMENT 'Перевод примера на русский',
    phonetic        VARCHAR(200) DEFAULT NULL COMMENT 'Фонетическая транскрипция IPA',
    difficulty      ENUM('A1','A2','B1','B2','C1','C2') DEFAULT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_word (word_lower),
    FULLTEXT INDEX ft_word (word_lower, translation)
) ENGINE=InnoDB COMMENT='Глобальный немецко-русский словарь платформы';


-- ============================================================================
-- ТАБЛИЦА 6: ЛИЧНЫЙ СЛОВАРЬ ПОЛЬЗОВАТЕЛЯ (Сохранённые слова)
-- ============================================================================
CREATE TABLE IF NOT EXISTS user_saved_words (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    word_id         INT UNSIGNED DEFAULT NULL COMMENT 'FK на dictionary_words (если слово есть в глобальном словаре)',
    word_text       VARCHAR(100) NOT NULL COMMENT 'Текст немецкого слова (дублирование для быстрого доступа)',
    translation     VARCHAR(500) NOT NULL COMMENT 'Перевод, сохранённый пользователем',
    part_of_speech  VARCHAR(100) DEFAULT NULL,
    source_video_id INT UNSIGNED DEFAULT NULL COMMENT 'Из какого видео было сохранено',
    mastery_level   TINYINT UNSIGNED DEFAULT 0 COMMENT 'Уровень усвоения 0-5 (для тренажёра)',
    times_reviewed  INT UNSIGNED DEFAULT 0 COMMENT 'Сколько раз слово повторялось в Quiz',
    last_reviewed   TIMESTAMP    DEFAULT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)         REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (word_id)         REFERENCES dictionary_words(id) ON DELETE SET NULL,
    FOREIGN KEY (source_video_id) REFERENCES videos(id) ON DELETE SET NULL,
    UNIQUE KEY uq_user_word (user_id, word_text),
    INDEX idx_user (user_id),
    INDEX idx_mastery (user_id, mastery_level)
) ENGINE=InnoDB COMMENT='Персональный словарь каждого пользователя';


-- ============================================================================
-- ТАБЛИЦА 7: ПРОГРЕСС ПОЛЬЗОВАТЕЛЯ ПО ВИДЕО
-- ============================================================================
CREATE TABLE IF NOT EXISTS user_progress (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    video_id        INT UNSIGNED NOT NULL,
    watched_seconds INT UNSIGNED DEFAULT 0 COMMENT 'Сколько секунд просмотрено',
    is_completed    TINYINT(1)   DEFAULT 0,
    words_clicked   INT UNSIGNED DEFAULT 0 COMMENT 'Сколько слов кликнул пользователь в этом видео',
    words_saved     INT UNSIGNED DEFAULT 0 COMMENT 'Сколько слов сохранил в словарь',
    last_watched_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)  REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_video (user_id, video_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB COMMENT='Прогресс пользователя по каждому видеоуроку';


-- ============================================================================
-- ТАБЛИЦА 8: ТЕГИ ВИДЕО (Для фильтрации)
-- ============================================================================
CREATE TABLE IF NOT EXISTS video_tags (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    video_id        INT UNSIGNED NOT NULL,
    tag_name        VARCHAR(50)  NOT NULL COMMENT 'Тег: Кафе, Ресторан, Работа, Путешествия...',

    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    INDEX idx_video (video_id),
    INDEX idx_tag (tag_name)
) ENGINE=InnoDB COMMENT='Теги для категоризации видеоуроков';


-- ============================================================================
-- ВСТАВКА НАЧАЛЬНЫХ ДАННЫХ (SEED DATA)
-- ============================================================================

-- Тестовый пользователь
INSERT INTO users (username, email, password_hash, display_name, current_level, xp_total, streak_days, is_pro) VALUES
('alexander', 'alex@example.com', '$2y$10$dummyhashfordevpurposesonly1234567890abcdefghij', 'Александр В.', 'B1', 1420, 5, 1);

-- Видеоуроки
INSERT INTO videos (slug, title_de, title_ru, description_ru, video_url, thumbnail_url, duration_sec, difficulty, category, word_count, sort_order) VALUES
('morning-cafe-talk', 'Morgengespraech im Cafe', 'Утренний разговор в кафе', 
 'Базовый диалог, приветствие, заказ кофе и обсуждение планов на день.', 
 '/videos/morning-cafe-talk.mp4', '/thumbnails/morning-cafe-talk.jpg', 
 25, 'B1', 'Кафе', 18, 1),

('restaurant-order', 'Essen bestellen im Restaurant', 'Заказ еды в традиционном ресторане',
 'Изучаем вежливые формы заказа, вопросы официанту и чаевые.',
 '/videos/restaurant-order.mp4', '/thumbnails/restaurant-order.jpg',
 225, 'A2', 'Ресторан', 24, 2),

('berlin-interview', 'Vorstellungsgespraech in Berlin', 'Собеседование в IT-компанию Берлина',
 'Профессиональная лексика, рассказ о своих навыках и ответы на сложные вопросы.',
 '/videos/berlin-interview.mp4', '/thumbnails/berlin-interview.jpg',
 310, 'B2', 'Работа', 32, 3);

-- Дорожки субтитров для первого видео
INSERT INTO subtitle_tracks (video_id, language, label, vtt_file_path, is_primary) VALUES
(1, 'de', 'Deutsch',  '/subtitles/morning-cafe-talk_de.vtt', 1),
(1, 'ru', 'Русский',  '/subtitles/morning-cafe-talk_ru.vtt', 0);

-- Глобальный словарь (начальные слова)
INSERT INTO dictionary_words (word_lower, word_original, translation, part_of_speech, example_de, example_ru, phonetic, difficulty) VALUES
('hallo',       'Hallo',       'Привет',                        'Междометие',                  'Hallo, wie geht es dir?',                      'Привет, как дела?',                     '[haˈloː]',       'A1'),
('wie',         'wie',         'как',                           'Наречие / Вопросительное слово','Wie heißt du?',                                 'Как тебя зовут?',                       '[viː]',          'A1'),
('geht',        'geht',        'идёт / поживает',               'Глагол (gehen)',               'Es geht mir gut.',                              'У меня всё хорошо.',                    '[ɡeːt]',         'A1'),
('es',          'es',          'оно / это',                     'Местоимение',                  'Es ist kalt heute.',                            'Сегодня холодно.',                      '[ɛs]',           'A1'),
('dir',         'dir',         'тебе',                          'Местоимение (Dativ)',           'Ich helfe dir.',                                'Я тебе помогу.',                        '[diːɐ̯]',        'A1'),
('willkommen',  'Willkommen',  'Добро пожаловать',              'Прилагательное / Приветствие', 'Willkommen in Berlin!',                         'Добро пожаловать в Берлин!',            '[vɪlˈkɔmən]',   'A1'),
('bei',         'bei',         'у / при / в',                   'Предлог (с Dativ)',            'Er arbeitet bei Siemens.',                      'Он работает в Siemens.',                '[baɪ̯]',         'A1'),
('guten',       'guten',       'добрый / хороший',              'Прилагательное',               'Guten Morgen!',                                 'Доброе утро!',                          '[ˈɡuːtən]',      'A1'),
('morgen',      'Morgen',      'утро / завтра',                 'Существительное (der) / Наречие','Morgen früh.',                                'Завтра утром.',                         '[ˈmɔʁɡən]',      'A1'),
('einen',       'einen',       'один / какой-то',               'Артикль (Akkusativ)',          'Ich habe einen Hund.',                          'У меня есть собака.',                   '[ˈaɪ̯nən]',      'A1'),
('kaffee',      'Kaffee',      'кофе',                          'Существительное (der)',        'Ich trinke Kaffee schwarz.',                    'Я пью чёрный кофе.',                    '[ˈkafeː]',       'A1'),
('bitte',       'bitte',       'пожалуйста',                    'Частица / Междометие',         'Einen Kaffee, bitte.',                          'Один кофе, пожалуйста.',                '[ˈbɪtə]',        'A1'),
('gerne',       'gerne',       'с удовольствием, охотно',       'Наречие',                      'Sehr gerne!',                                   'С большим удовольствием!',              '[ˈɡɛʁnə]',       'A1'),
('mit',         'mit',         'с / вместе с',                  'Предлог (с Dativ)',            'Kaffee mit Milch.',                             'Кофе с молоком.',                       '[mɪt]',          'A1'),
('milch',       'Milch',       'молоко',                        'Существительное (die)',        'Heiße Milch.',                                  'Горячее молоко.',                       '[mɪlç]',         'A1'),
('und',         'und',         'и',                             'Союз',                         'Du und ich.',                                   'Ты и я.',                               '[ʊnt]',          'A1'),
('zucker',      'Zucker',      'сахар',                         'Существительное (der)',        'Ohne Zucker, bitte.',                           'Без сахара, пожалуйста.',               '[ˈtsʊkɐ]',       'A1'),
('ich',         'ich',         'я',                             'Местоимение',                  'Ich lerne Deutsch.',                            'Я учу немецкий.',                       '[ɪç]',           'A1'),
('bin',         'bin',         'есть (форма sein для ich)',      'Глагол (sein)',                'Ich bin bereit.',                               'Я готов.',                              '[bɪn]',          'A1'),
('absolut',     'absolut',     'абсолютно, совершенно',         'Наречие',                      'Das ist absolut richtig.',                      'Это абсолютно правильно.',              '[apzoˈluːt]',    'A2'),
('begeistert',  'begeistert',  'в восторге, воодушевлённый',    'Прилагательное / Причастие',   'Ich bin absolut begeistert von diesem Film!',   'Я в полном восторге от этого фильма!',  '[bəˈɡaɪ̯stɐt]', 'B1'),
('von',         'von',         'от / о / из',                   'Предлог',                      'Das Buch von Anna.',                            'Книга Анны.',                           '[fɔn]',          'A1'),
('diesem',      'diesem',      'этом / этому',                  'Указательное местоимение',     'In diesem Moment.',                             'В этот момент.',                        '[ˈdiːzəm]',      'A2'),
('film',        'Film',        'фильм',                         'Существительное (der)',        'Der Film ist spannend.',                        'Фильм захватывающий.',                  '[fɪlm]',         'A1'),
('macht',       'macht',       'делает',                        'Глагол (machen)',              'Das macht Spaß!',                               'Это весело!',                           '[maxt]',          'A1'),
('sprache',     'Sprache',     'язык / речь',                   'Существительное (die)',        'Die deutsche Sprache ist interessant.',          'Немецкий язык интересный.',             '[ˈʃpʁaːxə]',    'A2'),
('lernen',      'lernen',      'учить / изучать',               'Глагол',                       'Ich will Deutsch lernen.',                      'Я хочу учить немецкий.',                '[ˈlɛʁnən]',      'A1'),
('fantastisch', 'fantastisch', 'фантастически / потрясающе',    'Прилагательное / Наречие',     'Das Wetter ist fantastisch!',                   'Погода потрясающая!',                   '[fanˈtastɪʃ]',   'A2'),
('zurück',      'zurück',      'назад / обратно',               'Наречие',                      'Komm bald zurück!',                             'Возвращайся скорее!',                   '[tsuˈʁʏk]',      'A2');
