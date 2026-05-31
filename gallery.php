<?php
require_once 'bootstrap.php';

$pdo = db();
$uploadDir = 'uploads/gallery/';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

// ── Upload handler ──────────────────────────────────────────────────────────
$uploadError = '';
$uploadSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_photo') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $uploadError = 'Ошибка безопасности.';
    } elseif (!isLoggedIn()) {
        $uploadError = 'Войдите в систему для загрузки.';
    } else {
        $files = $_FILES['photos'] ?? null;
        $title = trim($_POST['title'] ?? '');
        $category = $_POST['category'] ?? 'events';
        $subject = trim($_POST['subject'] ?? '');
        $takenDate = $_POST['taken_date'] ?? null;

        $allowedCats = ['events', 'excursions', 'practice', 'students', 'other'];
        if (!in_array($category, $allowedCats)) $category = 'events';
        if (empty($title)) $title = 'Фото ' . date('d.m.Y');
        if (empty($takenDate)) $takenDate = date('Y-m-d');

        if ($files && is_array($files['name']) && !empty($files['name'][0])) {
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($files['name'] as $key => $val) {
                if ($files['error'][$key] !== UPLOAD_ERR_OK) {
                    $errorCount++;
                    continue;
                }

                $mime = mime_content_type($files['tmp_name'][$key]);
                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

                if (!in_array($mime, $allowedMimes)) {
                    $errorCount++;
                    continue;
                }
                if ($files['size'][$key] > 10 * 1024 * 1024) { // Увеличил до 10MB для удобства
                    $errorCount++;
                    continue;
                }

                $ext = $extMap[$mime];
                $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
                $path = $uploadDir . $fileName;

                if (move_uploaded_file($files['tmp_name'][$key], $path)) {
                    $stmt = $pdo->prepare("INSERT INTO gallery_photos (user_id, title, category, subject, file_path, taken_date) VALUES (?,?,?,?,?,?)");
                    $stmt->execute([currentUserId(), $title, $category, $subject ?: null, $path, $takenDate]);
                    $successCount++;
                } else {
                    $errorCount++;
                }
            }
            
            if ($successCount > 0) $uploadSuccess = "Успешно загружено фото: $successCount.";
            if ($errorCount > 0) $uploadError = "Не удалось загрузить файлов: $errorCount. Проверьте формат и размер.";
        } else {
            $uploadError = 'Выберите файлы для загрузки.';
        }
    }
}

// ── Delete handler ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_photo') {
    if (csrf_validate($_POST['csrf_token'] ?? '') && isLoggedIn()) {
        $pid = (int)($_POST['photo_id'] ?? 0);
        $row = $pdo->prepare("SELECT * FROM gallery_photos WHERE id = ?");
        $row->execute([$pid]);
        $photo = $row->fetch();
        if ($photo && ($photo['user_id'] == currentUserId() || isAdmin())) {
            @unlink($photo['file_path']);
            $pdo->prepare("DELETE FROM gallery_photos WHERE id = ?")->execute([$pid]);
        }
    }
    header('Location: gallery.php');
    exit;
}

// ── Load filters ────────────────────────────────────────────────────────────
$filterCat  = $_GET['cat'] ?? 'all';
$filterYear = $_GET['year'] ?? '';
$filterSubj = $_GET['subj'] ?? '';

$allowedCatsMap = [
    'events'     => '🎉 Мероприятия',
    'excursions' => '🏔 Экскурсии',
    'practice'   => '💻 Практика',
    'students'   => '👥 Студенты',
    'other'      => '📷 Разное',
];

// Build query
$where = ['1=1'];
$params = [];
if ($filterCat !== 'all' && isset($allowedCatsMap[$filterCat])) {
    $where[] = 'category = ?';
    $params[] = $filterCat;
}
if ($filterYear !== '') {
    $where[] = 'YEAR(taken_date) = ?';
    $params[] = (int)$filterYear;
}
if ($filterSubj !== '') {
    $where[] = 'subject = ?';
    $params[] = $filterSubj;
}

$photos = $pdo->prepare("SELECT g.*, u.full_name FROM gallery_photos g LEFT JOIN users u ON u.id = g.user_id WHERE " . implode(' AND ', $where) . " ORDER BY taken_date DESC, created_at DESC");
$photos->execute($params);
$photos = $photos->fetchAll();

// Get all years & subjects for filters
$years    = $pdo->query("SELECT DISTINCT YEAR(taken_date) AS y FROM gallery_photos WHERE taken_date IS NOT NULL ORDER BY y DESC")->fetchAll(PDO::FETCH_COLUMN);
$subjects = $pdo->query("SELECT DISTINCT subject FROM gallery_photos WHERE subject IS NOT NULL AND subject != '' ORDER BY subject")->fetchAll(PDO::FETCH_COLUMN);
$totalPhotos = $pdo->query("SELECT COUNT(*) FROM gallery_photos")->fetchColumn();

const PAGE_TITLE = 'Галерея';
include 'includes/header.php';
?>
<style>
/* ── Hero ── */
.gallery-hero {
    background: linear-gradient(135deg, #0b1020 0%, #1a0540 60%, #0b1020 100%);
    border-radius: 28px;
    padding: 56px 48px;
    margin-bottom: 40px;
    color: white;
    position: relative;
    overflow: hidden;
}
.gallery-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 15% 50%, rgba(229,9,20,0.25), transparent 45%),
                radial-gradient(circle at 85% 30%, rgba(139,92,246,0.2), transparent 45%);
    pointer-events: none;
}
.gallery-hero-content { position: relative; z-index: 1; }
.gallery-hero h1 {
    font-size: 48px;
    font-weight: 900;
    margin-bottom: 12px;
    background: linear-gradient(135deg, #fff, #ffb3bb);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    line-height: 1.1;
}
.gallery-hero p { color: rgba(255,255,255,0.7); font-size: 18px; max-width: 600px; }
.gallery-stats {
    display: flex;
    gap: 32px;
    margin-top: 28px;
    flex-wrap: wrap;
}
.gallery-stat-n { font-size: 28px; font-weight: 900; color: white; }
.gallery-stat-l { font-size: 12px; color: rgba(255,255,255,0.6); font-weight: 600; text-transform: uppercase; }

/* ── Filter bar ── */
.filter-bar {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 32px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 16px 20px;
}
.filter-group { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
.filter-label { font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-right: 4px; }
.filter-btn {
    background: var(--surface-2);
    border: 1px solid var(--border);
    padding: 8px 16px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.2s;
    color: var(--text);
    font-family: inherit;
    text-decoration: none;
    white-space: nowrap;
    display: inline-block;
}
.filter-btn:hover { border-color: var(--primary); color: var(--primary); transform: translateY(-1px); }
.filter-btn.active { background: var(--primary); color: white; border-color: var(--primary); box-shadow: 0 4px 12px rgba(229,9,20,0.3); }
.filter-divider { width: 1px; height: 32px; background: var(--border); }

/* ── Upload section ── */
.upload-panel {
    background: var(--surface);
    border: 2px dashed var(--border);
    border-radius: 24px;
    padding: 32px;
    margin-bottom: 32px;
    transition: border-color 0.2s;
}
.upload-panel:hover { border-color: var(--primary); }
.upload-panel h3 { font-size: 18px; font-weight: 800; margin-bottom: 20px; }
.upload-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 16px;
}
@media (max-width: 768px) { .upload-form-grid { grid-template-columns: 1fr; } }
.upload-form-grid input,
.upload-form-grid select {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid var(--border);
    border-radius: 12px;
    font-size: 14px;
    background: var(--surface-2);
    color: var(--text);
    font-family: inherit;
}
.upload-drop-area {
    grid-column: 1 / -1;
    border: 2px dashed var(--border);
    border-radius: 16px;
    padding: 32px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 180px;
}
.upload-drop-area:hover { border-color: var(--primary); background: var(--primary-light); }
.upload-drop-area input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; z-index: 5; }
.upload-drop-icon { font-size: 40px; margin-bottom: 8px; transition: 0.3s; }
.upload-drop-text { color: var(--text-muted); font-size: 14px; }

/* Preview Container */
#image-preview-container { 
    display: none; 
    margin-bottom: 12px; 
    position: relative; 
    z-index: 10; 
    display: flex; 
    flex-wrap: wrap; 
    gap: 8px; 
    justify-content: center;
}
.preview-thumb { 
    width: 80px; 
    height: 80px; 
    object-fit: cover; 
    border-radius: 10px; 
    border: 2px solid var(--primary); 
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}

/* ── Gallery grid ── */
.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 60px;
}
.gallery-item {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    aspect-ratio: 4/3;
    background: var(--surface-2);
    cursor: pointer;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border);
    transition: all 0.4s;
}
.gallery-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.8s cubic-bezier(0.2, 0, 0.2, 1);
}
.gallery-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, transparent 60%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 20px;
    opacity: 0;
    transition: all 0.4s;
}
.gallery-item:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); }
.gallery-item:hover img { transform: scale(1.12); }
.gallery-item:hover .gallery-overlay { opacity: 1; }
.gallery-item-title { color: white; font-weight: 800; font-size: 15px; transform: translateY(10px); transition: transform 0.3s; }
.gallery-item-meta { color: rgba(255,255,255,0.7); font-size: 12px; margin-top: 4px; transform: translateY(10px); transition: transform 0.3s 0.05s; }
.gallery-item:hover .gallery-item-title,
.gallery-item:hover .gallery-item-meta { transform: translateY(0); }
.gallery-cat-badge {
    position: absolute;
    top: 14px;
    left: 14px;
    background: var(--primary);
    color: white;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
}
.gallery-delete-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0,0,0,0.6);
    color: white;
    border: none;
    border-radius: 50%;
    width: 32px;
    height: 32px;
    cursor: pointer;
    font-size: 14px;
    display: none;
    align-items: center;
    justify-content: center;
    transition: background 0.2s;
}
.gallery-item:hover .gallery-delete-btn { display: flex; }
.gallery-delete-btn:hover { background: var(--primary); }

/* ── Date group header ── */
.date-group-label {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: 8px;
    margin-bottom: -4px;
}
.date-group-label span {
    font-size: 14px;
    font-weight: 800;
    color: var(--text-muted);
    white-space: nowrap;
}
.date-group-line { flex: 1; height: 1px; background: var(--border); }

/* ── Lightbox ── */
#lightbox {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.92);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    flex-direction: column;
}
#lightbox.open { display: flex; }
#lightbox img { max-width: 90vw; max-height: 80vh; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.5); }
#lightbox-caption { color: white; margin-top: 16px; font-size: 16px; font-weight: 600; text-align: center; }
#lightbox-close {
    position: fixed;
    top: 24px;
    right: 24px;
    background: rgba(255,255,255,0.15);
    border: none;
    color: white;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s;
}
#lightbox-close:hover { background: var(--primary); }
</style>

<!-- Lightbox -->
<div id="lightbox">
    <button id="lightbox-close" onclick="closeLightbox()">✕</button>
    <img id="lightbox-img" src="" alt="">
    <div id="lightbox-caption"></div>
</div>

<!-- Hero -->
<div class="gallery-hero">
    <div class="gallery-hero-content">
        <div style="font-size:13px;color:rgba(255,255,255,0.6);font-weight:600;margin-bottom:8px;letter-spacing:1px;">МФТИТ ОШГУ · ИСТОРИЯ ГРУППЫ</div>
        <h1>Галерея АУБ-1-24</h1>
        <p>Наши лучшие моменты: мероприятия, экскурсии, практика и студенческая жизнь.</p>
        <div class="gallery-stats">
            <div>
                <div class="gallery-stat-n"><?= $totalPhotos ?></div>
                <div class="gallery-stat-l">Всего фото</div>
            </div>
            <div>
                <div class="gallery-stat-n"><?= count($subjects) ?></div>
                <div class="gallery-stat-l">Предметов</div>
            </div>
            <div>
                <div class="gallery-stat-n"><?= count($years) ?></div>
                <div class="gallery-stat-l">Лет истории</div>
            </div>
        </div>
    </div>
</div>

<?php if ($uploadSuccess): ?>
    <div class="msg ok" style="margin-bottom:20px;"><?= e($uploadSuccess) ?></div>
<?php endif; ?>
<?php if ($uploadError): ?>
    <div class="msg err" style="margin-bottom:20px;"><?= e($uploadError) ?></div>
<?php endif; ?>

<!-- Upload Panel (students & teachers only) -->
<?php if (isLoggedIn() && !isAdmin()): ?>
<details class="upload-panel" <?= $uploadError ? 'open' : '' ?>>
    <summary style="cursor:pointer;font-size:18px;font-weight:800;list-style:none;display:flex;align-items:center;gap:10px;">
        <i class="fi fi-rr-add-image"></i> 📸 Добавить фото в галерею
        <span style="margin-left:auto;font-size:13px;color:var(--text-muted);font-weight:600;">нажмите чтобы открыть</span>
    </summary>
    <div style="margin-top:20px;">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="upload_photo">
            <div class="upload-form-grid">
                <input type="text" name="title" placeholder="Название фото *" required maxlength="255">
                <select name="category">
                    <?php foreach ($allowedCatsMap as $val => $label): ?>
                        <option value="<?= $val ?>"><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="subject" placeholder="Предмет (опционально)" maxlength="100">
                <input type="date" name="taken_date" value="<?= date('Y-m-d') ?>" title="Дата события">
                <div></div>
                <div></div>
                <div class="upload-drop-area" id="drop-area">
                    <input type="file" name="photos[]" id="photo-input" accept="image/*" multiple required>
                    <div id="image-preview-container"></div>
                    <div class="upload-drop-icon" id="upload-icon">🖼️</div>
                    <div id="upload-instruction">
                        <div style="font-weight:700;font-size:15px;margin-bottom:4px;">Выберите фото (можно несколько)</div>
                        <div class="upload-drop-text">JPG, PNG, WEBP, GIF — до 10 МБ каждое</div>
                    </div>
                </div>
            </div>
            <div style="margin-top:16px;">
                <button type="submit" class="btn">📤 Загрузить фото</button>
            </div>
        </form>
    </div>
</details>
<?php endif; ?>

<!-- Filter Bar -->
<div class="filter-bar">
    <div class="filter-group">
        <span class="filter-label">Категория:</span>
        <a href="gallery.php?year=<?= urlencode($filterYear) ?>&subj=<?= urlencode($filterSubj) ?>" class="filter-btn <?= $filterCat === 'all' ? 'active' : '' ?>">Все</a>
        <?php foreach ($allowedCatsMap as $val => $label): ?>
            <a href="gallery.php?cat=<?= $val ?>&year=<?= urlencode($filterYear) ?>&subj=<?= urlencode($filterSubj) ?>" class="filter-btn <?= $filterCat === $val ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (!empty($years)): ?>
    <div class="filter-divider"></div>
    <div class="filter-group">
        <span class="filter-label">Год:</span>
        <a href="gallery.php?cat=<?= urlencode($filterCat) ?>&subj=<?= urlencode($filterSubj) ?>" class="filter-btn <?= $filterYear === '' ? 'active' : '' ?>">Все</a>
        <?php foreach ($years as $yr): ?>
            <a href="gallery.php?cat=<?= urlencode($filterCat) ?>&year=<?= $yr ?>&subj=<?= urlencode($filterSubj) ?>" class="filter-btn <?= $filterYear == $yr ? 'active' : '' ?>"><?= $yr ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($subjects)): ?>
    <div class="filter-divider"></div>
    <div class="filter-group">
        <span class="filter-label">Предмет:</span>
        <a href="gallery.php?cat=<?= urlencode($filterCat) ?>&year=<?= urlencode($filterYear) ?>" class="filter-btn <?= $filterSubj === '' ? 'active' : '' ?>">Все</a>
        <?php foreach ($subjects as $subj): ?>
            <a href="gallery.php?cat=<?= urlencode($filterCat) ?>&year=<?= urlencode($filterYear) ?>&subj=<?= urlencode($subj) ?>" class="filter-btn <?= $filterSubj === $subj ? 'active' : '' ?>"><?= e($subj) ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Gallery Grid -->
<?php if (empty($photos)): ?>
    <div class="glass-panel" style="text-align:center;padding:60px 40px;margin-bottom:40px;">
        <div style="font-size:64px;margin-bottom:16px;">📷</div>
        <h3 style="font-weight:700;margin-bottom:8px;">Фото пока нет</h3>
        <p style="color:var(--text-muted);">
            <?= isLoggedIn() ? 'Станьте первым! Добавьте фото в галерею.' : 'Войдите, чтобы добавить первое фото.' ?>
        </p>
    </div>
<?php else: ?>
    <div class="gallery-grid">
        <?php
        $lastDate = null;
        foreach ($photos as $photo):
            $photoDate = $photo['taken_date'] ? date('d F Y', strtotime($photo['taken_date'])) : null;
            if ($photoDate && $photoDate !== $lastDate):
                $lastDate = $photoDate;
        ?>
        <div class="date-group-label">
            <div class="date-group-line"></div>
            <span>📅 <?= $photoDate ?></span>
            <div class="date-group-line"></div>
        </div>
        <?php endif; ?>
        <div class="gallery-item" onclick="openLightbox('<?= e($photo['file_path']) ?>', '<?= e(addslashes($photo['title'])) ?>')">
            <img src="<?= e($photo['file_path']) ?>" alt="<?= e($photo['title']) ?>" loading="lazy">
            <div class="gallery-cat-badge"><?= e($allowedCatsMap[$photo['category']] ?? $photo['category']) ?></div>
            <div class="gallery-overlay">
                <div class="gallery-item-title"><?= e($photo['title']) ?></div>
                <div class="gallery-item-meta">
                    <?php if (!empty($photo['subject'])): ?> 📚 <?= e($photo['subject']) ?> · <?php endif; ?>
                    👤 <?= e($photo['full_name'] ?? 'Аноним') ?>
                </div>
            </div>
            <?php if (isLoggedIn() && ($photo['user_id'] == currentUserId() || isAdmin())): ?>
            <form method="POST" style="display:contents;" onsubmit="return confirm('Удалить это фото?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_photo">
                <input type="hidden" name="photo_id" value="<?= $photo['id'] ?>">
                <button class="gallery-delete-btn" type="submit" onclick="event.stopPropagation()">🗑</button>
            </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
function openLightbox(src, caption) {
    document.getElementById('lightbox-img').src = src;
    document.getElementById('lightbox-caption').textContent = caption;
    document.getElementById('lightbox').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeLightbox() {
    document.getElementById('lightbox').classList.remove('open');
    document.getElementById('lightbox-img').src = '';
    document.body.style.overflow = '';
}
document.getElementById('lightbox').addEventListener('click', function(e) {
    if (e.target === this) closeLightbox();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeLightbox();
});

// Image Preview Logic
const photoInput = document.getElementById('photo-input');
const previewContainer = document.getElementById('image-preview-container');
const uploadIcon = document.getElementById('upload-icon');
const uploadInstruction = document.getElementById('upload-instruction');

if (photoInput) {
    photoInput.addEventListener('change', function() {
        previewContainer.innerHTML = '';
        if (this.files && this.files.length > 0) {
            Array.from(this.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'preview-thumb';
                    previewContainer.appendChild(img);
                }
                reader.readAsDataURL(file);
            });
            previewContainer.style.display = 'flex';
            uploadIcon.style.display = 'none';
            uploadInstruction.querySelector('div').innerText = `Выбрано файлов: ${this.files.length}`;
        } else {
            previewContainer.style.display = 'none';
            uploadIcon.style.display = 'block';
            uploadInstruction.querySelector('div').innerText = 'Выберите фото (можно несколько)';
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
