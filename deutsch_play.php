<?php
declare(strict_types=1);

require_once 'bootstrap.php';
requireAuth();

$userId   = currentUserId();
$userName = currentUserName();
$lessonId = $_GET['id'] ?? '';

// Загружаем видеоданные из JSON
$dataFile = __DIR__ . '/assets/data/deutsch_videos.json';
$videoData = is_file($dataFile)
    ? (json_decode((string) file_get_contents($dataFile), true) ?: ['phrases' => []])
    : ['phrases' => []];

$phrases = $videoData['phrases'] ?? [];

// Находим текущий урок
$lesson = null;
$currentIndex = -1;
foreach ($phrases as $index => $p) {
    if ($p['id'] === $lessonId) {
        $lesson = $p;
        $currentIndex = $index;
        break;
    }
}

// Если урок не найден — возвращаем к списку
if (!$lesson) {
    flash_set('error', 'Урок не найден');
    redirect('deutsch.php');
}

// Находим следующий урок для непрерывного обучения
$nextLessonId = '';
if ($currentIndex !== -1 && count($phrases) > 0) {
    $nextLesson = $phrases[($currentIndex + 1) % count($phrases)];
    $nextLessonId = $nextLesson['id'];
}

$pageTitle = ($lesson['de'] ?? 'Урок') . ' — Изучение немецкого';
include 'includes/header.php';
?>

<style>
.play-layout {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 32px;
    margin-top: 16px;
    align-items: start;
}
.player-container {
    background: #000;
    border-radius: var(--r-lg);
    overflow: hidden;
    aspect-ratio: 16/9;
    box-shadow: var(--shadow-lg), 0 0 30px rgba(255, 62, 85, 0.1);
    border: 1px solid var(--border);
    position: relative;
}
.player-container video {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: contain;
}
.lesson-meta-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--r-lg);
    padding: 32px;
    box-shadow: var(--shadow-sm);
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.badge-row {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.play-de {
    font-size: clamp(24px, 4vw, 36px);
    font-weight: 800;
    line-height: 1.25;
    letter-spacing: -0.02em;
    color: var(--text);
    margin: 0;
}
.play-ru {
    font-size: clamp(16px, 2.5vw, 20px);
    font-weight: 700;
    color: var(--primary);
    margin: 0;
}
.play-translit {
    font-size: 15px;
    color: var(--text-light);
    font-style: italic;
    margin: 0;
}
.play-note {
    background: var(--primary-light);
    border-left: 4px solid var(--primary);
    padding: 16px 20px;
    border-radius: var(--r-sm);
    font-size: 14.5px;
    line-height: 1.6;
    color: var(--text);
}
.play-actions {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
    margin-top: 10px;
}
.play-actions-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
.back-btn-wrap {
    margin-bottom: 24px;
}
@media (max-width: 900px) {
    .play-layout {
        grid-template-columns: 1fr;
        gap: 24px;
    }
}
</style>

<div class="back-btn-wrap">
    <a href="deutsch.php" class="btn btn-secondary btn-sm">
        <i class="fi fi-rr-arrow-left"></i> Назад к списку уроков
    </a>
</div>

<div class="play-layout">
    <!-- Левая колонка: Плеер -->
    <div class="player-container animate-float">
        <video id="playPlayer" controls autoplay playsinline preload="metadata">
            <source src="/<?= ltrim(e($lesson['path']), '/') ?>#t=0.5" type="video/mp4">
            Ваш браузер не поддерживает видео.
        </video>
    </div>

    <!-- Правая колонка: Панель управления -->
    <div class="lesson-meta-card">
        <div class="badge-row">
            <span class="dh-level-badge dh-lv-<?= strtolower(e($lesson['level'] ?? 'a1')) ?>"><?= e($lesson['level'] ?? 'A1') ?></span>
            <span class="badge"><?= e($lesson['topic'] ?? 'Общее') ?></span>
            <button class="notif-btn" id="playFavToggle" style="margin-left: auto; width: 44px; height: 44px; border-radius: 50%;" title="В избранное">
                <i class="fi fi-rr-bookmark" id="playFavIcon" style="color: #f59e0b;"></i>
            </button>
        </div>

        <h2 class="play-de" lang="de"><?= e($lesson['de']) ?></h2>
        <p class="play-ru"><?= e($lesson['ru']) ?></p>
        <?php if (!empty($lesson['translit'])): ?>
            <p class="play-translit">[<?= e($lesson['translit']) ?>]</p>
        <?php endif; ?>

        <?php if (!empty($lesson['note'])): ?>
            <div class="play-note">
                <?= e($lesson['note']) ?>
            </div>
        <?php endif; ?>

        <div class="play-actions">
            <button class="btn btn-lg" id="playDoneBtn">
                <i class="fi fi-rr-check"></i> Выучил эту фразу
            </button>
            <div class="play-actions-row">
                <button class="btn btn-secondary" id="playRepeatBtn">
                    <i class="fi fi-rr-refresh"></i> Повторить
                </button>
                <button class="btn btn-secondary" id="playSpeakBtn">
                    <i class="fi fi-rr-volume"></i> Озвучить (TTS)
                </button>
            </div>
            <?php if ($nextLessonId): ?>
                <a href="deutsch_play.php?id=<?= e($nextLessonId) ?>" class="btn btn-ghost" style="text-align: center;">
                    Следующий урок →
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const lessonId = <?= json_encode($lessonId) ?>;
    const nextLessonId = <?= json_encode($nextLessonId) ?>;
    const lessonDe = <?= json_encode($lesson['de']) ?>;

    const STORAGE_KEY_DONE = 'dh_done_v1';
    const STORAGE_KEY_FAV  = 'dh_fav_v1';

    function loadSet(key) {
        try { return new Set(JSON.parse(localStorage.getItem(key) || '[]')); }
        catch (_) { return new Set(); }
    }
    function saveSet(key, set) {
        try { localStorage.setItem(key, JSON.stringify([...set])); }
        catch (_) {}
    }

    const done = loadSet(STORAGE_KEY_DONE);
    const fav  = loadSet(STORAGE_KEY_FAV);

    const favBtn = document.getElementById('playFavToggle');
    const favIcon = document.getElementById('playFavIcon');
    const doneBtn = document.getElementById('playDoneBtn');
    const repeatBtn = document.getElementById('playRepeatBtn');
    const speakBtn = document.getElementById('playSpeakBtn');
    const player = document.getElementById('playPlayer');

    // Настройка начального состояния кнопок
    function updateUiState() {
        if (fav.has(lessonId)) {
            favIcon.className = 'fi fi-sr-bookmark';
        } else {
            favIcon.className = 'fi fi-rr-bookmark';
        }

        if (done.has(lessonId)) {
            doneBtn.innerHTML = '<i class="fi fi-sr-check"></i> Выучено ✓';
            doneBtn.style.background = 'var(--success)';
            doneBtn.style.boxShadow = '0 4px 12px rgba(16, 185, 129, 0.2)';
        } else {
            doneBtn.innerHTML = '<i class="fi fi-rr-check"></i> Выучил эту фразу';
            doneBtn.style.background = '';
            doneBtn.style.boxShadow = '';
        }
    }
    updateUiState();

    // Обработчик избранного
    favBtn.addEventListener('click', function () {
        if (fav.has(lessonId)) {
            fav.delete(lessonId);
            window.toast && window.toast('Удалено из избранного', { type: 'info' });
        } else {
            fav.add(lessonId);
            window.toast && window.toast('Добавлено в избранное', { type: 'success' });
        }
        saveSet(STORAGE_KEY_FAV, fav);
        updateUiState();
    });

    // Обработчик отметки выученного
    doneBtn.addEventListener('click', function () {
        if (!done.has(lessonId)) {
            done.add(lessonId);
            saveSet(STORAGE_KEY_DONE, done);
            window.toast && window.toast('Отлично! Урок выучен', { type: 'success' });
        }
        updateUiState();

        // Переходим к следующему уроку
        if (nextLessonId) {
            setTimeout(() => {
                window.location.href = 'deutsch_play.php?id=' + nextLessonId;
            }, 800);
        }
    });

    // Перемотка
    repeatBtn.addEventListener('click', function () {
        if (player) {
            player.currentTime = 0;
            player.play().catch(() => {});
        }
    });

    // TTS
    speakBtn.addEventListener('click', function () {
        if (!('speechSynthesis' in window)) {
            window.toast && window.toast('Браузер не поддерживает озвучку', { type: 'error' });
            return;
        }
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(lessonDe);
        utter.lang = 'de-DE';
        utter.rate = 0.85;
        window.speechSynthesis.speak(utter);
    });

    // Авто-проигрывание при загрузке
    if (player) {
        player.play().catch(function(e) {
            console.log("Автовоспроизведение заблокировано браузером");
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
