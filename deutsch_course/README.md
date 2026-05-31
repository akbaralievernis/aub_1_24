# 🚀 Deutschblitz — Руководство по установке и настройке

## Структура проекта

```
deutschblitz/
├── index.html                    # Фронтенд (главная страница + видеоплеер)
├── admin/
│   └── index.html                # Админ-панель (загрузка видео, VTT)
├── api/
│   ├── config.php                # Подключение к БД + CORS + хелперы
│   ├── VttParser.php             # Парсер WebVTT → JSON + сохранение в MySQL
│   ├── subtitles.php             # GET-эндпоинт: получение субтитров для видео
│   ├── dictionary.php            # GET/POST/DELETE: словарь + личный словарь
│   ├── upload-vtt.php            # POST: загрузка и парсинг VTT-файлов
│   └── upload-video.php          # POST: загрузка видеофайлов на сервер
├── database/
│   └── schema.sql                # Полная SQL-схема + начальные данные (seed)
├── subtitles/                    # Папка для .vtt файлов (создаётся автоматически)
│   ├── morning-cafe-talk_de.vtt  # Пример DE субтитров
│   └── morning-cafe-talk_ru.vtt  # Пример RU субтитров
├── videos/                       # Папка для видеофайлов (создаётся автоматически)
├── thumbnails/                   # Папка для обложек (создаётся автоматически)
├── .htaccess                     # Настройки Apache (MIME-типы, CORS, лимиты)
└── README.md                     # Этот файл
```

---

## 📋 Шаг 1: Установка серверного окружения

### Вариант A: XAMPP (Windows/Linux/Mac) — рекомендуется для разработки

1. Скачайте XAMPP: https://www.apachefriends.org/
2. Установите и запустите Apache + MySQL
3. Скопируйте весь проект в `C:\xampp\htdocs\deutschblitz\`
4. Откройте: `http://localhost/deutschblitz/`

### Вариант B: MAMP (Mac)

1. Скачайте MAMP: https://www.mamp.info/
2. Установите Document Root в папку проекта
3. Запустите серверы

### Вариант C: OpenServer (Windows)

1. Скачайте: https://ospanel.io/
2. Добавьте домен с корнем в папку проекта
3. Запустите

---

## 🗄️ Шаг 2: Создание базы данных

### Через phpMyAdmin:

1. Откройте `http://localhost/phpmyadmin/`
2. Перейдите на вкладку **SQL**
3. Скопируйте **всё** содержимое файла `database/schema.sql`
4. Нажмите **OK** / **Go**

Это создаст:
- Базу данных `deutschblitz`
- 8 таблиц (users, videos, subtitle_tracks, subtitle_cues, dictionary_words, user_saved_words, user_progress, video_tags)
- Начальные данные (тестовое видео, словарь из 29 слов)

### Через командную строку:

```bash
# Linux/Mac
mysql -u root -p < database/schema.sql

# Windows (в папке mysql/bin XAMPP)
mysql.exe -u root -p < ..\..\htdocs\deutschblitz\database\schema.sql
```

---

## ⚙️ Шаг 3: Настройка подключения к БД

Откройте `api/config.php` и измените константы:

```php
define('DB_HOST', 'localhost');      // Хост MySQL
define('DB_PORT', '3306');           // Порт MySQL
define('DB_NAME', 'deutschblitz');   // Имя базы
define('DB_USER', 'root');           // Пользователь MySQL
define('DB_PASS', '');               // Пароль MySQL (по умолчанию пустой в XAMPP)
```

> ⚠️ **В продакшене** вынесите эти значения в `.env` файл или переменные окружения!

---

## 🎬 Шаг 4: Как добавить своё видео

### Способ 1: Через админ-панель (рекомендуется)

1. Откройте `http://localhost/deutschblitz/admin/`
2. Перейдите на вкладку **"Загрузить видео"**
3. Заполните:
   - Название на немецком и русском
   - Уровень сложности (A1–C2)
   - Перетащите видеофайл (MP4, до 200 MB)
   - Добавьте обложку (опционально)
4. Нажмите **"Загрузить видеоурок"**
5. После успешной загрузки перейдите на вкладку **"Загрузить субтитры"**
6. Выберите загруженное видео, язык (Deutsch / Русский)
7. Перетащите VTT-файл субтитров
8. Нажмите **"Загрузить и разобрать субтитры"**

### Способ 2: Вручную (через файловую систему)

1. Положите видеофайл в папку `videos/`:
   ```
   videos/my-video.mp4
   ```

2. Положите VTT-файлы в папку `subtitles/`:
   ```
   subtitles/my-video_de.vtt   # Немецкие субтитры
   subtitles/my-video_ru.vtt   # Русские субтитры
   ```

3. Добавьте запись в БД через phpMyAdmin:
   ```sql
   INSERT INTO videos (slug, title_de, title_ru, description_ru, video_url, difficulty)
   VALUES ('my-video', 'Mein Video', 'Моё видео', 'Описание', '/videos/my-video.mp4', 'B1');
   ```
   Запомните `id` нового видео (например, `4`).

4. Добавьте дорожки субтитров:
   ```sql
   INSERT INTO subtitle_tracks (video_id, language, label, vtt_file_path, is_primary)
   VALUES (4, 'de', 'Deutsch', '/subtitles/my-video_de.vtt', 1);
   
   INSERT INTO subtitle_tracks (video_id, language, label, vtt_file_path, is_primary)
   VALUES (4, 'ru', 'Русский', '/subtitles/my-video_ru.vtt', 0);
   ```

5. Запустите парсинг VTT → БД:
   ```
   POST /api/upload-vtt.php
   Body: mode=reparse_all
   ```
   Или перепарсите одну дорожку:
   ```
   POST /api/upload-vtt.php
   Body: mode=reparse&track_id=7
   ```

### Способ 3: Внешний URL видео

Если видео уже размещено на другом сервере (CDN, S3):

1. В админ-панели оставьте поле загрузки файла пустым
2. Укажите внешний URL в поле "Или укажите внешний URL видео"
3. Пример: `https://cdn.example.com/videos/lesson-1.mp4`

---

## 📝 Формат VTT-файла

```vtt
WEBVTT
Kind: captions
Language: de

1
00:00:02.500 --> 00:00:06.000
Hallo, wie geht es dir?

2
00:00:06.500 --> 00:00:10.500
Guten Morgen! Einen Kaffee, bitte.
```

**Правила:**
- Начинается с `WEBVTT` (обязательно!)
- Таймкод: `HH:MM:SS.mmm --> HH:MM:SS.mmm`
- Реплики разделены пустой строкой
- Поддерживаются HTML-теги: `<b>`, `<i>`, `<u>` (автоматически очищаются)
- Номер реплики опционален

---

## 🔌 Подключение фронтенда к бэкенду

В `index.html` найдите объект `API_CONFIG` и измените:

```javascript
const API_CONFIG = {
    USE_BACKEND: true,      // ← было false, стало true
    BASE_URL: '/api',
    ENDPOINTS: { ... },
    USER_ID: 1,             // ID текущего пользователя
};
```

После этого:
- Субтитры загружаются через `GET /api/subtitles.php?video_id=1`
- Перевод слов — через `GET /api/dictionary.php?word=hallo`
- Сохранение слов — через `POST /api/dictionary.php`

---

## 🧪 Тестирование API

### Получить субтитры видео:
```
GET http://localhost/deutschblitz/api/subtitles.php?video_id=1
```

### Найти перевод слова:
```
GET http://localhost/deutschblitz/api/dictionary.php?word=hallo
```

### Пакетный перевод нескольких слов:
```
GET http://localhost/deutschblitz/api/dictionary.php?action=translate_batch&words=hallo,wie,geht,es,dir
```

### Сохранить слово в личный словарь:
```
POST http://localhost/deutschblitz/api/dictionary.php
Body (JSON):
{
    "user_id": 1,
    "word": "begeistert",
    "translation": "в восторге",
    "pos": "Прилагательное"
}
```

### Получить личный словарь:
```
GET http://localhost/deutschblitz/api/dictionary.php?action=user_words&user_id=1
```

---

## ⚠️ Увеличение лимитов PHP

Для загрузки больших видео (до 200 MB) измените `php.ini`:

```ini
upload_max_filesize = 200M
post_max_size = 210M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

В XAMPP: `C:\xampp\php\php.ini`
После изменений **перезапустите Apache**.

---

## 🔧 Определение длительности видео (FFmpeg)

Для автоматического определения длительности загруженных видеофайлов рекомендуется установить FFmpeg:

**Windows:**
```
winget install Gyan.FFmpeg
```

**Linux (Ubuntu):**
```
sudo apt install ffmpeg
```

**Mac:**
```
brew install ffmpeg
```

Если FFmpeg не установлен — укажите длительность вручную в поле формы.

---

## 🌐 Добавление в фронтенд (интеграция с каталогом)

В `index.html` на дашборде кнопки «Смотреть» вызывают `openVideoPlayer('sintel')`.

Для интеграции с реальным видео из БД измените вызов на:

```javascript
// По ID видео из таблицы videos
openVideoPlayer(1);  // video_id=1

// Или через API с динамическим slug
openVideoPlayer('morning-cafe-talk');
```

Функция `openVideoPlayer()` автоматически:
1. Делает запрос `GET /api/subtitles.php?video_id=X`
2. Загружает субтитры из БД (или парсит VTT если ещё не разобраны)
3. Заменяет `videoSubtitlesDB` данными с сервера
4. Обновляет название видео и длительность

---

## 📊 API Reference

| Эндпоинт | Метод | Описание |
|---|---|---|
| `/api/subtitles.php?video_id=1` | GET | Получить субтитры видео (автоматически парсит VTT при первом запросе) |
| `/api/dictionary.php?word=hallo` | GET | Найти перевод одного слова |
| `/api/dictionary.php?action=translate_batch&words=...` | GET | Пакетный перевод (до 100 слов) |
| `/api/dictionary.php?action=user_words&user_id=1` | GET | Личный словарь пользователя |
| `/api/dictionary.php` | POST | Сохранить слово в личный словарь |
| `/api/dictionary.php` | DELETE | Удалить слово из личного словаря |
| `/api/upload-video.php` | POST | Загрузить видеофайл + обложку |
| `/api/upload-vtt.php` | POST | Загрузить VTT-файл и распарсить |

---

## ✅ Чек-лист проверки

- [ ] База данных `deutschblitz` создана и таблицы существуют
- [ ] `api/config.php` настроен (логин/пароль MySQL)
- [ ] `index.html` — открывается, работает с заглушками
- [ ] `admin/index.html` — открывается, форма загрузки доступна
- [ ] `GET /api/subtitles.php?video_id=1` — возвращает JSON
- [ ] `GET /api/dictionary.php?word=hallo` — возвращает перевод
- [ ] VTT-файлы лежат в папке `subtitles/`
- [ ] Файл `.htaccess` размещён в корне проекта
- [ ] `API_CONFIG.USE_BACKEND = true` (когда готовы к интеграции)
