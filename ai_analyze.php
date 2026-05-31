<?php
require_once 'bootstrap.php';
require_once 'includes/ai_service.php';
requireAuth();

if (!isTeacher() && !isAdmin()) {
    flash_set('error', 'Доступ запрещен.');
    redirect('index.php');
}

$pdo = db();
$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

if (!in_array($type, ['submission', 'project']) || $id === 0) {
    die("Неверные параметры.");
}

$fileContent = '';
$title = '';

if ($type === 'submission') {
    $stmt = $pdo->prepare("SELECT sub.*, a.title, a.description FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id WHERE sub.id = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    
    if (!$data) die("Запись не найдена.");
    $title = $data['title'];
    
    if (!empty($data['file_path']) && file_exists(__DIR__ . '/' . $data['file_path'])) {
        $ext = strtolower(pathinfo($data['file_path'], PATHINFO_EXTENSION));
        if (in_array($ext, ['txt', 'php', 'js', 'html', 'css', 'py', 'json', 'sql'])) {
            $fileContent = file_get_contents(__DIR__ . '/' . $data['file_path']);
        } else {
            $fileContent = "Файл бинарный (формат $ext), ИИ не может его прочитать напрямую.";
        }
    }
    
    $prompt = "Задание: {$data['description']}\n\nКомментарий студента: {$data['comment']}\n\nСодержимое файла/кода:\n$fileContent";

} else {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) die("Проект не найден.");
    $title = $data['title'];
    
    if (!empty($data['file_path']) && file_exists(__DIR__ . '/' . $data['file_path'])) {
        $ext = strtolower(pathinfo($data['file_path'], PATHINFO_EXTENSION));
        if (in_array($ext, ['txt', 'php', 'js', 'html', 'css', 'py', 'json', 'sql'])) {
            $fileContent = file_get_contents(__DIR__ . '/' . $data['file_path']);
        }
    }
    $prompt = "Проект: {$data['title']}\nОписание: {$data['description']}\n\nКод проекта:\n$fileContent";
}

// Generate report
$systemPrompt = "Ты - автоматический ИИ-Проверяющий (Антиплагиат и код-ревьюер).
Тебе дают на проверку работу студента. Оцени работу по 100 балльной шкале.
1. Проанализируй, решена ли задача.
2. Определи, сгенерирован ли этот код/текст искусственным интеллектом (укажи процент вероятности).
3. Дай краткий комментарий, что можно улучшить, и есть ли ошибки.
Формат ответа: Строго JSON без оформления: {\"score\": 85, \"is_ai\": 1, \"comment\": \"текст отзыва\"} (is_ai = 1 если ИИ > 60%, иначе 0)";

$aiJson = callOpenAI($prompt, $systemPrompt);
$aiJson = str_replace(['```json', '```'], '', $aiJson);
$result = json_decode(trim($aiJson), true);

if ($result) {
    $score = (int)($result['score'] ?? 0);
    $comment = $result['comment'] ?? '';
    $is_ai = (int)($result['is_ai'] ?? 0);
    
    $stmt = $pdo->prepare("INSERT INTO ai_analysis_results (target_type, target_id, ai_score, ai_comment, is_ai_generated) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$type, $id, $score, $comment, $is_ai]);
} else {
    $comment = "Ошибка парсинга ответа ИИ: " . htmlspecialchars($aiJson);
    $score = 0;
    $is_ai = 0;
}

include 'includes/header.php';
?>

<div class="container" style="max-width: 800px; padding: 40px 0;">
    <div class="glass-panel" style="padding: 40px; border-radius: 20px;">
        <h1 style="margin-bottom: 24px;">🤖 Отчет ИИ: <?= e($title) ?></h1>
        
        <div style="display:flex; gap: 20px; margin-bottom: 30px;">
            <div style="background: rgba(16,185,129,0.1); padding: 20px; border-radius: 16px; flex: 1; text-align: center;">
                <div style="font-size: 13px; color: var(--text-muted); text-transform: uppercase;">Оценка ИИ</div>
                <div style="font-size: 40px; font-weight: 800; color: #10b981;"><?= $score ?>/100</div>
            </div>
            
            <div style="background: <?= $is_ai ? 'rgba(239,68,68,0.1)' : 'rgba(59,130,246,0.1)' ?>; padding: 20px; border-radius: 16px; flex: 1; text-align: center;">
                <div style="font-size: 13px; color: var(--text-muted); text-transform: uppercase;">Проверка на ИИ-генерацию</div>
                <div style="font-size: 24px; font-weight: 800; color: <?= $is_ai ? '#ef4444' : '#3b82f6' ?>; margin-top: 10px;">
                    <?= $is_ai ? '⚠️ Подозрение на ИИ' : '✅ Сделано человеком' ?>
                </div>
            </div>
        </div>
        
        <div style="margin-bottom: 30px;">
            <h3 style="margin-bottom: 12px;">Подробный комментарий (ревью):</h3>
            <p style="font-size: 15px; line-height: 1.6; color: var(--text-main); background: #f9fafb; padding: 20px; border-radius: 12px; border-left: 4px solid #10b981;">
                <?= nl2br(e($comment)) ?>
            </p>
        </div>
        
        <button onclick="window.close()" class="btn btn-outline">Закрыть окно</button>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
