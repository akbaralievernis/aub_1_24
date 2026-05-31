# 🚀 Деплой OkuSpace на InfinityFree через GitHub Actions

Эта инструкция превращает твой репозиторий в **«запушил → сайт обновился»**. Без SSH, без ручного FileZilla, без забытых файлов.

---

## 📋 Что произойдёт

1. Ты пушишь в ветку `main` (или `master`)
2. GitHub Actions запускает workflow `.github/workflows/deploy.yml`
3. Workflow:
   - проверяет, что в коде **нет утёкших ключей**
   - подключается по FTP к InfinityFree
   - заливает **только изменённые файлы** (по хешам через `.ftp-deploy-sync-state.json`)
   - **не трогает** `uploads/`, `data/`, `config.local.php`, `.env`
4. Опционально пингует сайт и пишет статус в лог

Время одного деплоя: **30 сек – 2 мин** (зависит от количества изменений).

---

## 🔧 Один раз: настройка

### Шаг 1. Получи FTP-доступы из InfinityFree

1. Зайди в [VistaPanel](https://vistapanel.infinityfree.net/)
2. **Account info → FTP Accounts**
3. Запиши:
   - **FTP Server** — обычно `ftpupload.net`
   - **Username** — что-то вроде `if0_41812976`
   - **Password** — кнопка `Set FTP Password` если он ещё не задан

> ⚠️ FTP-пароль ≠ паролю от vistapanel. Это отдельный пароль.

### Шаг 2. Добавь секреты в GitHub

Открой репозиторий на GitHub → **Settings → Secrets and variables → Actions → New repository secret**.

Добавь **три** секрета (обязательные):

| Имя | Значение | Откуда |
|---|---|---|
| `FTP_HOST` | `ftpupload.net` | FTP Server из vistapanel |
| `FTP_USER` | `if0_41812976` | FTP Username |
| `FTP_PASS` | `••••••••` | FTP Password |

Опционально:

| Имя | Зачем |
|---|---|
| `HEALTHCHECK_URL` | URL, который workflow дёргает после деплоя для проверки (`https://okuspace.42web.io/`) |

И **один** *variable* (Settings → Variables → New):

| Имя | Значение |
|---|---|
| `SITE_URL` | `okuspace.42web.io` (без https://) — для красивого сообщения «Done» |

### Шаг 3. Включи Actions

Если репозиторий приватный — Actions включены автоматически. Если форк/импорт — `Settings → Actions → General → Allow all actions`.

### Шаг 4. Первый пуш

```bash
git add .
git commit -m "ci: добавить автодеплой на InfinityFree"
git push origin main
```

Через 10 сек открывай вкладку **Actions** на GitHub — там пойдёт прогресс. Когда увидишь зелёную галочку — заходи на сайт, всё уже залилось.

---

## ⚙️ Что попадает на сервер, а что нет

### ✅ Заливается всё, КРОМЕ:

| Исключение | Почему |
|---|---|
| `.git/` | История репо — на сервере не нужна |
| `.github/` | Workflow-файлы только для CI |
| `.vscode/`, `.idea/` | IDE-мусор |
| `*.log`, `error_log` | Логи остаются локальные |
| `node_modules/`, `tests/` | Dev-зависимости |
| `.env`, `.env.*` | Локальные секреты — НЕ должны попасть на сервер |
| **`config.local.php`** | **Главный файл с боевыми секретами — лежит ТОЛЬКО на сервере** |
| `composer.lock` | Не нужен на проде без `composer install` |
| **`uploads/**`** | **Загрузки пользователей — НЕ затираем** |
| **`data/**`** | **Флаги миграции БД — генерируются на сервере** |
| `*.md` | Документация |

### 📌 Что должно лежать на сервере **руками** (один раз)

После первого деплоя зайди по FTP (через FileZilla или vistapanel → File Manager) и создай в `htdocs/`:

#### 1. `config.local.php` — боевые секреты

```php
<?php
return [
    'db_host'        => 'sqlXXX.infinityfree.com',     // из vistapanel → MySQL
    'db_name'        => 'if0_XXXXXXXX_okuspace',
    'db_user'        => 'if0_XXXXXXXX',
    'db_pass'        => 'НОВЫЙ_ПАРОЛЬ_БД',
    'openai_api_key' => 'sk-proj-...',                 // или оставь пустым, задай через /admin/settings.php
    'debug'          => false,
];
```

> Этот файл merge'ится поверх `config.php`. Никогда не коммить его в Git.

#### 2. Папка `data/` — для флага миграции

В vistapanel создай папку `htdocs/data/` (chmod 755). Туда сама запишется `.schema_v5.flag`.

#### 3. Папка `uploads/` со всеми подпапками

```
htdocs/uploads/
  ├── .htaccess     ← блок исполнения PHP
  ├── chat/
  ├── gallery/
  ├── help/
  └── projects/
```

`.htaccess` уже лежит в репо и зальётся при первом деплое.

---

## 🔥 Подводные камни InfinityFree

| Проблема | Решение |
|---|---|
| **FTPS не работает** на бесплатном тарифе | В workflow: `protocol: ftp` (обычный) |
| **Слишком много подключений** при первом деплое | `state-name: .ftp-deploy-sync-state.json` — сохраняет состояние; со второго раза инкремент работает за секунды |
| **Файлы > 10 МБ** иногда обрезаются | Загружай большие медиа отдельно через File Manager |
| **mail() помечается как спам** | Купить домен на Freenom + настроить SPF в DNS, или подключить SMTP-релей (Mailgun/Sendinblue) |
| **Apache не подгружает .htaccess** в корне | В vistapanel → `Apache Settings` убедись, что AllowOverride = All |
| **Anti-bot iframe DDoS-protection** при первом заходе | Это нормально, поисковики разрешают |
| **PHP версия** | vistapanel → `Software → PHP Configuration` → 8.1 или выше |
| **MySQL connection refused** из workflow | Не пытайся ходить в БД из CI — InfinityFree блокирует внешние подключения к MySQL |

---

## 🔄 Откат на предыдущую версию

GitHub Actions хранит историю деплоев. Чтобы откатить:

```bash
git revert HEAD       # создаёт обратный коммит
git push origin main  # автодеплой увидит и зальёт «откат»
```

Или вручную через панель Actions: `Re-run jobs` для предыдущего успешного деплоя.

---

## 🚦 Ручной деплой (без push)

Зайди в **Actions → Deploy → Run workflow → main** — стартует тот же процесс. Удобно если хочешь перезалить файлы без изменений в коде.

---

## 🛡️ Безопасность

- ✅ FTP-пароль хранится в GitHub Secrets — **никто** (даже ты в логах) его не увидит
- ✅ Workflow `lint.yml` проверяет PR на утечку OpenAI/AWS ключей
- ✅ Файл `config.local.php` физически отсутствует в репо и в деплое
- ✅ Папка `uploads/` защищена `.htaccess` от исполнения PHP

### Если случайно закоммитил секрет

1. **Отозвать его немедленно** (OpenAI: platform.openai.com/api-keys; БД: vistapanel)
2. Удалить из Git-истории:
   ```bash
   git filter-repo --invert-paths --path config.local.php --force
   git push origin --force --all
   ```
3. Сгенерировать новые и положить в `config.local.php` на сервере

---

## 🧪 Перед первым деплоем (чек-лист)

- [ ] `.gitignore` исключает `config.local.php`, `.env`, `data/`, `uploads/*`
- [ ] В GitHub Secrets добавлены `FTP_HOST`, `FTP_USER`, `FTP_PASS`
- [ ] На сервере в `htdocs/` лежит `config.local.php` с боевыми creds
- [ ] На сервере создана папка `htdocs/data/` (chmod 755)
- [ ] На сервере создана папка `htdocs/uploads/` + подпапки (chmod 755)
- [ ] В vistapanel PHP версия ≥ 8.1
- [ ] Проверь, что сайт грузится: `https://<account>.42web.io/`

---

## 📜 Альтернативы (если что-то не работает)

### A) Через `lftp` напрямую (без сторонних actions)

Заменить шаг `FTP-Deploy` на:

```yaml
- name: Install lftp
  run: sudo apt-get install -y lftp

- name: Mirror via lftp
  env:
    HOST: ${{ secrets.FTP_HOST }}
    USER: ${{ secrets.FTP_USER }}
    PASS: ${{ secrets.FTP_PASS }}
  run: |
    lftp -c "
      set ssl:verify-certificate false;
      open -u $USER,$PASS $HOST;
      mirror -R --parallel=4 \
        --exclude-glob .git* \
        --exclude-glob uploads/ \
        --exclude-glob data/ \
        --exclude-glob config.local.php \
        ./ htdocs/
    "
```

### B) Webhook + cron на стороне сервера

Создать `htdocs/.deploy/pull.php` который выкачивает архив с GitHub — но без `git` на сервере это менее надёжно, чем FTP.

### C) Перейти на хостинг с git-deploy

Если разрастёшься — рассмотри `000webhost`, `Heliohost`, `Hostinger free tier`, `Vercel/Railway` (для других стеков). InfinityFree хорош для старта, но FTP-only.

---

## 🎉 Готово

После первого успешного деплоя ты получишь чистый цикл:

```
правка → git commit → git push → ☕ → сайт обновлён
```

Если что-то ломается — открой Actions, кликни на упавший job, в логе будет видно, что именно. Все шаги аннотированы по-русски.
