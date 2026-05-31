<?php
require_once 'bootstrap.php';
require_once 'includes/ai_service.php';
requireAuth();

$pdo      = db();
$userId   = currentUserId();
$assignId = (int)($_POST['assignment_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate($_POST['csrf_token'] ?? '') || !$assignId) {
    flash_set('error', 'Неверный запрос.');
    redirect('assignments.php');
}

// Check assignment exists
$a = $pdo->prepare("SELECT * FROM assignments WHERE id=? AND is_active=1");
$a->execute([$assignId]);
$assignment = $a->fetch();
if (!$assignment) {
    flash_set('error', 'Задание не найдено.');
    redirect('assignments.php');
}

// Check not already submitted
$check = $pdo->prepare("SELECT id FROM assignment_submissions WHERE assignment_id=? AND student_id=?");
$check->execute([$assignId, $userId]);
if ($check->fetch()) {
    flash_set('error', 'Вы уже сдали это задание.');
    redirect('assignments.php');
}

$comment   = trim($_POST['comment'] ?? '');
$projectId = (int)($_POST['project_id'] ?? 0) ?: null;
$filePath  = null;
$fileOrig  = null;
$status    = 'submitted';

// Check deadline
if ($assignment['deadline'] && strtotime($assignment['deadline']) < time()) {
    $status = 'late';
}

// Upload file
if (!empty($_FILES['submission_file']['name'])) {
    $uploaded = upload_file('submission_file', 'uploads/submissions');
    if ($uploaded) {
        $filePath = $uploaded['path'];
        $fileOrig = $uploaded['original'];
    }
}

if (!$filePath && !$projectId) {
    flash_set('error', 'Прикрепите файл или выберите проект.');
    redirect('assignments.php');
}

// --- PREMIUM AI CHECK ---
$aiComment = null;
if (!empty($assignment['ai_criteria'])) {
    $studentText = "Комментарий студента: " . $comment;
    if ($projectId) {
        $proj = db_first("SELECT title, description FROM projects WHERE id=?", [$projectId]);
        if ($proj) $studentText .= "\nДанные проекта: " . $proj['title'] . " - " . $proj['description'];
    }
    
    $systemPrompt = "Ты - автоматическая система проверки заданий. Учитель задал следующие критерии: " . $assignment['ai_criteria'] . ". 
    Проверь работу студента. Верни ТОЛЬКО JSON формат: {\"accepted\": true/false, \"feedback\": \"Краткий обзор и почему принято/отклонено\"}.";
    
    $aiResponseRaw = callOpenAI($studentText, $systemPrompt);
    $aiResponseRaw = str_replace(['```json', '```'], '', $aiResponseRaw);
    $aiResponse = json_decode($aiResponseRaw, true);
    
    if ($aiResponse) {
        if ($aiResponse['accepted'] === false) {
            flash_set('error', '🤖 ИИ отклонил вашу работу: ' . ($aiResponse['feedback'] ?? 'Не соответствует критериям.'));
            // Optional: delete uploaded file if rejected
            if ($filePath && file_exists($filePath)) @unlink($filePath);
            redirect('assignments.php');
        }
        $aiComment = $aiResponse['feedback'] ?? 'Работа прошла предварительную проверку ИИ.';
    }
}

$stmt = $pdo->prepare("INSERT INTO assignment_submissions (assignment_id,student_id,project_id,comment,file_path,file_original_name,status,teacher_comment)
               VALUES (?,?,?,?,?,?,?,?)");
$stmt->execute([$assignId, $userId, $projectId, $comment, $filePath, $fileOrig, $status, $aiComment]);

// Notify teacher
notify($assignment['teacher_id'], 'submission', 'Сдана работа',
    'Студент сдал работу по заданию: ' . $assignment['title'], 'teacher_reviews.php');

flash_set('success', ($status === 'late' ? '⚠️ Работа сдана (с опозданием).' : '✅ Работа успешно сдана!') . ($aiComment ? ' 🤖 ИИ: ' . $aiComment : ''));
redirect('assignments.php');
