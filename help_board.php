<?php
require_once 'bootstrap.php';
requireAuth();

$pdo = db();
$currentUserId = currentUserId();

// Handle form submission for a new help request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_request') {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = trim($_POST['price'] ?? 'Договорная');
        
        if ($title === '' || $description === '') {
            flash_set('error', 'Заголовок и описание обязательны.');
            redirect('help_board.php');
        }

        $filePath = null;
        if (!empty($_FILES['attachment']['name'])) {
            $up = upload_file('attachment', 'uploads/help');
            if ($up) {
                $filePath = $up['path'];
            } else {
                flash_set('error', 'Файл не загружен (неподдерживаемое расширение или превышен размер).');
                redirect('help_board.php');
            }
        }

        $stmt = $pdo->prepare("INSERT INTO help_requests (user_id, title, description, price, file_path) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$currentUserId, $title, $description, $price, $filePath]);

        flash_set('success', 'Запрос о помощи успешно создан!');
        redirect('help_board.php');
    }
}

// Handle form submission for a response
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_response') {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        $requestId = (int)($_POST['request_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        
        if ($message === '') {
            flash_set('error', 'Сообщение не может быть пустым.');
            redirect('help_board.php?id=' . $requestId);
        }

        $filePath = null;
        if (!empty($_FILES['attachment']['name'])) {
            $up = upload_file('attachment', 'uploads/help');
            if ($up) {
                $filePath = $up['path'];
            } else {
                flash_set('error', 'Файл не загружен (неподдерживаемое расширение или превышен размер).');
                redirect('help_board.php?id=' . $requestId);
            }
        }

        $stmt = $pdo->prepare("INSERT INTO help_responses (request_id, user_id, message, file_path) VALUES (?, ?, ?, ?)");
        $stmt->execute([$requestId, $currentUserId, $message, $filePath]);
        
        flash_set('success', 'Ваш отклик отправлен!');
        redirect('help_board.php?id=' . $requestId);
    }
}

// Fetch requests
$viewId = (int)($_GET['id'] ?? 0);

if ($viewId > 0) {
    $stmt = $pdo->prepare("SELECT r.*, u.full_name, u.email FROM help_requests r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
    $stmt->execute([$viewId]);
    $request = $stmt->fetch();
    
    if (!$request) {
        flash_set('error', 'Запрос не найден.');
        redirect('help_board.php');
    }
    
    $respStmt = $pdo->prepare("SELECT r.*, u.full_name FROM help_responses r JOIN users u ON r.user_id = u.id WHERE r.request_id = ? ORDER BY r.created_at ASC");
    $respStmt->execute([$viewId]);
    $responses = $respStmt->fetchAll();
} else {
    $stmt = $pdo->query("SELECT r.*, u.full_name FROM help_requests r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");
    $requests = $stmt->fetchAll();
}

include 'includes/header.php';
?>

<style>
.help-container {
    max-width: 900px;
    margin: 0 auto;
}
.help-card {
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(229,9,20,0.1);
    border-radius: 16px;
    padding: 24px;
    margin-bottom: 20px;
    transition: all 0.3s ease;
}
.help-card:hover {
    box-shadow: 0 10px 30px rgba(229,9,20,0.08);
    transform: translateY(-2px);
}
.help-title {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--text-main);
}
.help-meta {
    font-size: 13px;
    color: var(--text-muted);
    margin-bottom: 16px;
    display: flex;
    gap: 16px;
}
.price-badge {
    background: #10b981;
    color: white;
    padding: 4px 10px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 13px;
}
.help-form {
    background: white;
    padding: 24px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    margin-bottom: 32px;
}
.response-card {
    background: #f9fafb;
    border-left: 4px solid var(--primary);
    padding: 16px;
    border-radius: 0 8px 8px 0;
    margin-bottom: 16px;
}
</style>

<div class="help-container">
    <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h1 class="page-title">🤝 Биржа взаимопомощи</h1>
        <?php if ($viewId > 0): ?>
            <a href="help_board.php" class="btn btn-outline">← Назад к списку</a>
        <?php else: ?>
            <button class="btn" onclick="document.getElementById('newRequestForm').style.display='block'">+ Попросить помощь</button>
        <?php endif; ?>
    </div>

    <?php if ($viewId == 0): ?>
        <div id="newRequestForm" class="help-form" style="display:none;">
            <h3>Создать новый запрос</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="create_request">
                <div class="form-group">
                    <label>Что нужно сделать? (Коротко)</label>
                    <input type="text" name="title" class="form-control" required placeholder="Например: Помогите исправить ошибку в JS">
                </div>
                <div class="form-group">
                    <label>Подробное описание</label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Опишите задачу подробнее..."></textarea>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Вознаграждение (если есть)</label>
                        <input type="text" name="price" class="form-control" value="Договорная">
                    </div>
                    <div class="form-group">
                        <label>Прикрепить файл (опционально)</label>
                        <input type="file" name="attachment" class="form-control">
                    </div>
                </div>
                <div style="margin-top: 16px;">
                    <button type="submit" class="btn">Опубликовать</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('newRequestForm').style.display='none'">Отмена</button>
                </div>
            </form>
        </div>

        <?php if (empty($requests)): ?>
            <div class="glass-panel" style="text-align:center;padding:40px;">
                <h2>Пока нет запросов на помощь</h2>
                <p>Будьте первым, кто попросит помощи или предложит свои услуги!</p>
            </div>
        <?php else: ?>
            <?php foreach ($requests as $req): ?>
                <div class="help-card">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <h2 class="help-title"><a href="help_board.php?id=<?= $req['id'] ?>" style="color:inherit;text-decoration:none;"><?= e($req['title']) ?></a></h2>
                        <span class="price-badge"><?= e($req['price']) ?></span>
                    </div>
                    <div class="help-meta">
                        <span>👤 <?= e($req['full_name']) ?></span>
                        <span>🕒 <?= time_ago($req['created_at']) ?></span>
                        <span>Статус: <?= $req['status'] === 'open' ? 'Открыт' : 'Закрыт' ?></span>
                    </div>
                    <p style="color:var(--text-muted); font-size:14px; margin-bottom:16px;">
                        <?= nl2br(e(mb_substr($req['description'], 0, 150))) ?><?= mb_strlen($req['description']) > 150 ? '...' : '' ?>
                    </p>
                    <a href="help_board.php?id=<?= $req['id'] ?>" class="btn btn-small">Подробнее / Откликнуться</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    <?php else: ?>
        <!-- View Single Request -->
        <div class="help-card" style="padding:32px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <h2 style="font-size:24px; margin-bottom:12px;"><?= e($request['title']) ?></h2>
                <span class="price-badge" style="font-size:16px; padding:6px 12px;"><?= e($request['price']) ?></span>
            </div>
            
            <div class="help-meta" style="font-size:14px; border-bottom:1px solid #eee; padding-bottom:16px; margin-bottom:24px;">
                <span><strong>Автор:</strong> <?= e($request['full_name']) ?></span>
                <span><strong>Дата:</strong> <?= date('d.m.Y H:i', strtotime($request['created_at'])) ?></span>
                <span><strong>Статус:</strong> <?= $request['status'] ?></span>
            </div>

            <div style="font-size:16px; line-height:1.6; margin-bottom:24px;">
                <?= nl2br(e($request['description'])) ?>
            </div>

            <?php if ($request['file_path']): ?>
                <div style="margin-bottom:24px;">
                    <strong>📎 Прикрепленный файл:</strong> 
                    <a href="<?= e($request['file_path']) ?>" target="_blank" class="btn btn-small btn-outline">Скачать</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Responses Section -->
        <h3 style="margin-bottom:16px;">Отклики (<?= count($responses) ?>)</h3>
        
        <?php foreach ($responses as $resp): ?>
            <div class="response-card">
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                    <strong><?= e($resp['full_name']) ?></strong>
                    <span style="font-size:12px; color:var(--text-muted);"><?= time_ago($resp['created_at']) ?></span>
                </div>
                <p style="margin:0; font-size:14px; line-height:1.5;"><?= nl2br(e($resp['message'])) ?></p>
                <?php if ($resp['file_path']): ?>
                    <div style="margin-top:8px;">
                        <a href="<?= e($resp['file_path']) ?>" target="_blank" style="font-size:13px; color:var(--primary);">📎 Прикрепленный файл</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($request['status'] === 'open'): ?>
            <div class="help-form" style="margin-top:32px;">
                <h4>Оставить отклик</h4>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="create_response">
                    <input type="hidden" name="request_id" value="<?= $viewId ?>">
                    <div class="form-group">
                        <textarea name="message" class="form-control" rows="3" required placeholder="Ваше предложение или решение..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Прикрепить файл (например, готовый код)</label>
                        <input type="file" name="attachment" class="form-control">
                    </div>
                    <button type="submit" class="btn">Отправить отклик</button>
                </form>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
