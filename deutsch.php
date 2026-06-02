<?php
declare(strict_types=1);

/**
 * DeutschBlitz — самодостаточная страница курса немецкого языка.
 * Использует стандартный header/footer портала, локальный JSON с уроками,
 * прогресс хранится в localStorage (без БД-нагрузки).
 */

require_once 'bootstrap.php';
requireAuth();

$userId   = currentUserId();
$userName = currentUserName();

// Загружаем уроки из JSON (без БД — мгновенно)
$dataFile = __DIR__ . '/assets/data/deutsch_videos.json';
$videoData = is_file($dataFile)
    ? (json_decode((string) file_get_contents($dataFile), true) ?: ['phrases' => [], 'dictionary' => []])
    : ['phrases' => [], 'dictionary' => []];

$phrases    = $videoData['phrases'] ?? [];
$dictionary = $videoData['dictionary'] ?? [];

// Уникальные уровни и темы — для фильтров
$levels = array_values(array_unique(array_filter(array_map(fn($p) => $p['level'] ?? null, $phrases))));
sort($levels);
$topics = array_values(array_unique(array_filter(array_map(fn($p) => $p['topic'] ?? null, $phrases))));
sort($topics);

const PAGE_TITLE = 'DeutschBlitz — Курс немецкого';
const PAGE_DESC  = 'Учите немецкий язык с реальными фразами из фильмов: видео, транскрипция, перевод, прогресс.';
include 'includes/header.php';
?>

<!-- ─── Hero ────────────────────────────────────────────────────────── -->
<section class="dh-hero">
    <div class="dh-hero-bg" aria-hidden="true"></div>
    <div class="dh-hero-content">
        <span class="badge badge-error">🇩🇪 DeutschBlitz</span>
        <h1 class="dh-hero-title">
            Lerne Deutsch.<br>
            <span class="dh-hero-gradient">С видео из фильмов.</span>
        </h1>
        <p class="dh-hero-subtitle">
            Привет, <b><?= e($userName) ?></b>! Учи язык через реальные фразы носителей.
            Слушай, повторяй, отмечай выученное. Все уроки доступны офлайн после первого просмотра.
        </p>

        <div class="dh-hero-actions">
            <button class="btn btn-lg" id="randomLessonBtn">
                <i class="fi fi-rr-shuffle"></i> Случайный урок
            </button>
            <a href="#lessons" class="btn btn-lg btn-secondary">
                <i class="fi fi-rr-arrow-down"></i> К урокам
            </a>
        </div>

        <!-- Live-прогресс пользователя -->
        <div class="dh-progress-bar" id="dhProgressWrap" hidden>
            <div class="dh-progress-label">
                <span>Ваш прогресс</span>
                <span id="dhProgressText">0 / <?= count($phrases) ?></span>
            </div>
            <div class="dh-progress-track">
                <div class="dh-progress-fill" id="dhProgressFill"></div>
            </div>
        </div>
    </div>
</section>

<!-- ─── Stats ──────────────────────────────────────────────────────── -->
<section class="dh-stats">
    <div class="dh-stat">
        <div class="dh-stat-num"><?= count($phrases) ?></div>
        <div class="dh-stat-label">фраз</div>
    </div>
    <div class="dh-stat">
        <div class="dh-stat-num"><?= count($levels) ?></div>
        <div class="dh-stat-label">уровней</div>
    </div>
    <div class="dh-stat">
        <div class="dh-stat-num"><?= count($topics) ?></div>
        <div class="dh-stat-label">тем</div>
    </div>
    <div class="dh-stat">
        <div class="dh-stat-num"><?= count($dictionary) ?></div>
        <div class="dh-stat-label">слов в словаре</div>
    </div>
</section>

<!-- ─── Filters ─────────────────────────────────────────────────────── -->
<section class="dh-filters" id="lessons">
    <div class="dh-filters-row">
        <div class="search-input-wrap" style="flex:1; min-width:260px;">
            <i class="fi fi-rr-search"></i>
            <input type="search" id="dhSearch" class="search-input" placeholder="Найти фразу или перевод…" autocomplete="off">
        </div>

        <div class="dh-chip-group" role="tablist" aria-label="Уровень">
            <button class="dh-chip active" data-level="all" role="tab" aria-selected="true">Все</button>
            <?php foreach ($levels as $lv): ?>
                <button class="dh-chip" data-level="<?= e($lv) ?>" role="tab" aria-selected="false"><?= e($lv) ?></button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="dh-topic-row">
        <button class="dh-tag active" data-topic="all">Все темы</button>
        <?php foreach ($topics as $tp): ?>
            <button class="dh-tag" data-topic="<?= e($tp) ?>"><?= e($tp) ?></button>
        <?php endforeach; ?>
        <button class="dh-tag dh-tag-favs" data-topic="__fav">★ Избранное</button>
    </div>
</section>

<!-- ─── Lessons Grid ────────────────────────────────────────────────── -->
<section class="dh-grid" id="dhGrid">
    <?php foreach ($phrases as $i => $p): ?>
    <article class="dh-card"
             data-id="<?= e($p['id']) ?>"
             data-level="<?= e($p['level'] ?? '') ?>"
             data-topic="<?= e($p['topic'] ?? '') ?>"
             data-search="<?= e(mb_strtolower($p['de'] . ' ' . $p['ru'] . ' ' . ($p['translit'] ?? ''))) ?>">

        <div class="dh-card-thumb">
            <video preload="metadata" muted playsinline>
                <source src="/<?= ltrim(e($p['path']), '/') ?>#t=0.5" type="video/mp4">
            </video>
            <button class="dh-play-btn" aria-label="Смотреть урок">
                <i class="fi fi-sr-play"></i>
            </button>
            <span class="dh-level-badge dh-lv-<?= e(strtolower($p['level'] ?? '')) ?>"><?= e($p['level']) ?></span>
            <button class="dh-fav-toggle" data-fav="<?= e($p['id']) ?>" aria-label="В избранное" title="В избранное">
                <i class="fi fi-rr-bookmark"></i>
            </button>
        </div>

        <div class="dh-card-body">
            <div class="dh-card-topic"><?= e($p['topic'] ?? '—') ?></div>
            <h3 class="dh-card-de" lang="de"><?= e($p['de']) ?></h3>
            <p class="dh-card-ru"><?= e($p['ru']) ?></p>
            <?php if (!empty($p['translit'])): ?>
                <p class="dh-card-translit">[<?= e($p['translit']) ?>]</p>
            <?php endif; ?>

            <div class="dh-card-actions">
                <button class="btn btn-sm dh-watch-btn">
                    <i class="fi fi-rr-play"></i> Смотреть
                </button>
                <button class="btn btn-sm btn-secondary dh-speak-card" data-speak="<?= e($p['de']) ?>" aria-label="Озвучить">
                    <i class="fi fi-rr-volume"></i>
                </button>
                <button class="btn btn-sm btn-ghost dh-done-toggle" data-done="<?= e($p['id']) ?>">
                    <i class="fi fi-rr-check"></i>
                </button>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</section>

<div class="dh-empty" id="dhEmpty" hidden>
    <div class="big-icon">🔍</div>
    <h3>Ничего не найдено</h3>
    <p class="text-muted">Попробуйте изменить фильтр или поисковый запрос.</p>
</div>

<!-- ─── Dictionary ──────────────────────────────────────────────────── -->
<section class="dh-dictionary">
    <div class="section-header">
        <h2 class="section-title"><i class="fi fi-rr-book"></i> Базовый словарь</h2>
        <button class="btn btn-sm btn-ghost" id="dictToggle">
            <i class="fi fi-rr-eye"></i> Показать переводы
        </button>
    </div>

    <div class="dh-dict-grid" id="dictGrid">
        <?php foreach ($dictionary as $d): ?>
            <div class="dh-dict-item">
                <div class="dh-dict-de" lang="de"><?= e($d['de']) ?></div>
                <div class="dh-dict-ru" data-ru><?= e($d['ru']) ?></div>
                <?php if (!empty($d['translit'])): ?>
                    <div class="dh-dict-tr">[<?= e($d['translit']) ?>]</div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ─── Tips Block ──────────────────────────────────────────────────── -->
<section class="dh-tips">
    <h2 class="section-title"><i class="fi fi-rr-lightbulb-on"></i> Как заниматься</h2>
    <div class="dh-tips-grid">
        <div class="dh-tip">
            <div class="dh-tip-icon">🎧</div>
            <h4>1. Слушай 3 раза</h4>
            <p>Первый раз — без перевода. Второй — с переводом. Третий — повторяй вслух.</p>
        </div>
        <div class="dh-tip">
            <div class="dh-tip-icon">📝</div>
            <h4>2. Записывай</h4>
            <p>Записывай новые слова в тетрадь. Это укрепляет память.</p>
        </div>
        <div class="dh-tip">
            <div class="dh-tip-icon">🔁</div>
            <h4>3. Повторяй</h4>
            <p>Возвращайся к выученному через 1 день, 3 дня, 7 дней — интервальное повторение.</p>
        </div>
        <div class="dh-tip">
            <div class="dh-tip-icon">💬</div>
            <h4>4. Применяй</h4>
            <p>Используй фразы в реальных разговорах или с ИИ-партнёром в Premium.</p>
        </div>
    </div>
</section>

<!-- ─── Modal Player ────────────────────────────────────────────────── -->
<div class="dh-modal" id="dhModal" hidden>
    <div class="dh-modal-backdrop"></div>
    <div class="dh-modal-content" role="dialog" aria-modal="true" aria-labelledby="dhModalTitle">
        <button class="dh-modal-close" id="dhModalClose" aria-label="Закрыть">✕</button>

        <div class="dh-modal-video">
            <video id="dhPlayer" controls playsinline preload="metadata"></video>
        </div>

        <div class="dh-modal-info">
            <span class="dh-level-badge" id="dhModalLevel"></span>
            <span class="dh-modal-topic" id="dhModalTopic"></span>
        </div>

        <h2 class="dh-modal-de" id="dhModalTitle" lang="de"></h2>
        <p class="dh-modal-ru" id="dhModalRu"></p>
        <p class="dh-modal-tr" id="dhModalTr"></p>
        <p class="dh-modal-note" id="dhModalNote"></p>

        <div class="dh-modal-actions">
            <button class="btn" id="dhModalDone">
                <i class="fi fi-rr-check"></i> Выучил эту фразу
            </button>
            <button class="btn btn-secondary" id="dhModalRepeat">
                <i class="fi fi-rr-refresh"></i> Повторить ещё раз
            </button>
            <button class="btn btn-ghost" id="dhModalNext">
                Следующий →
            </button>
        </div>
    </div>
</div>

<!-- ─── Data + JS ──────────────────────────────────────────────────── -->
<script>
window.DH_LESSONS = <?= json_encode($phrases, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="/assets/js/deutsch.js?v=<?= e(asset_v('assets/js/deutsch.js')) ?>" defer></script>

<?php include 'includes/footer.php'; ?>
