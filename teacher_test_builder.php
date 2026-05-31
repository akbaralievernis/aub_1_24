<?php
require_once 'bootstrap.php';
require_once 'includes/ai_service.php';
requireAuth();

if (!isTeacher() && !isAdmin()) {
    flash_set('error', 'Доступ запрещен.');
    redirect('index.php');
}

$pdo = db();
$currentUserId = currentUserId();

// Fetch subjects
$stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE teacher_id = ? OR teacher_id IS NULL");
$stmt->execute([$currentUserId]);
$subjects = $stmt->fetchAll();

$ai_draft = null;
$subjectId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        
        // 1. GENERATE AI DRAFT
        if ($_POST['action'] === 'generate') {
            $topic = trim($_POST['topic'] ?? '');
            $subjectId = (int)($_POST['subject_id'] ?? 0);
            $qCount = (int)($_POST['q_count'] ?? 5);
            
            if ($topic === '' || $subjectId === 0) {
                flash_set('error', 'Выберите предмет и укажите тему.');
            } else {
                $systemPrompt = "Ты - генератор тестов. Верни только валидный JSON и ничего больше (без маркдауна и обрамлений ```json). 
                Формат: {\"title\": \"Название\", \"questions\": [{\"text\": \"Вопрос\", \"options\": [{\"text\": \"Ответ 1\", \"is_correct\": true}, {\"text\": \"Ответ 2\", \"is_correct\": false}]}]}. 
                Сгенерируй $qCount вопросов по теме: $topic. Обязательно один правильный ответ на вопрос.";
                
                $aiResponse = callOpenAI("Сгенерируй тест по теме: $topic", $systemPrompt);
                $aiResponse = str_replace(['```json', '```'], '', $aiResponse);
                $aiResponse = trim($aiResponse);
                
                $testData = json_decode($aiResponse, true);
                if (!$testData || !isset($testData['questions'])) {
                    flash_set('error', 'Ошибка генерации теста ИИ. Попробуйте еще раз.');
                } else {
                    $ai_draft = $testData;
                }
            }
        }

        // 2. SAVE FINAL TEST (FROM MANUAL OR AI REVIEW)
        if ($_POST['action'] === 'save_test') {
            $title = trim($_POST['title'] ?? '');
            $subjectId = (int)($_POST['subject_id'] ?? 0);
            $questions = $_POST['questions'] ?? []; // Array of questions and options
            $duration = (int)($_POST['duration'] ?? 45);
            $is_proctored = isset($_POST['is_proctored']) ? 1 : 0;

            if ($title === '' || empty($questions)) {
                flash_set('error', 'Заполните название и добавьте вопросы.');
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("INSERT INTO tests (subject_id, teacher_id, title, description, duration_minutes, is_proctored) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$subjectId, $currentUserId, $title, "Создан преподавателем", $duration, $is_proctored]);
                    $testId = $pdo->lastInsertId();

                    foreach ($questions as $q) {
                        $qStmt = $pdo->prepare("INSERT INTO test_questions (test_id, question_text) VALUES (?, ?)");
                        $qStmt->execute([$testId, $q['text']]);
                        $qId = $pdo->lastInsertId();

                        foreach ($q['options'] as $opt) {
                            $isCorrect = (isset($q['correct']) && $q['correct'] == $opt['index']) ? 1 : 0;
                            $optStmt = $pdo->prepare("INSERT INTO test_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                            $optStmt->execute([$qId, $opt['text'], $isCorrect]);
                        }
                    }

                    $pdo->commit();
                    flash_set('success', 'Тест успешно создан и опубликован!');
                    redirect('teacher_test_builder.php');
                } catch (\Throwable $e) {
                    $pdo->rollBack();
                    flash_set('error', 'Ошибка сохранения: ' . $e->getMessage());
                }
            }
        }
    }
}

// Fetch existing tests
$testsStmt = $pdo->prepare("SELECT t.*, s.name as subject_name FROM tests t JOIN subjects s ON t.subject_id = s.id WHERE t.teacher_id = ? ORDER BY t.created_at DESC");
$testsStmt->execute([$currentUserId]);
$tests = $testsStmt->fetchAll();

include 'includes/header.php';
$ok = flash_get('success');
$err = flash_get('error');
?>

<style>
    .tab-btn { padding: 12px 24px; cursor: pointer; border-bottom: 2px solid transparent; font-weight: 600; color: var(--text-muted); }
    .tab-btn.active { border-color: var(--primary); color: var(--primary); }
    .test-question-box { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 1px solid var(--border); }
    .option-row { display: flex; gap: 10px; align-items: center; margin-bottom: 10px; }
</style>

<div class="container" style="max-width: 900px; padding: 40px 20px;">
    <?php if ($ok): ?><div class="msg ok" style="margin-bottom:20px;"><?= e($ok) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="msg error" style="margin-bottom:20px;"><?= e($err) ?></div><?php endif; ?>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px;">
        <h1 style="margin:0; font-size: 28px;">📝 Конструктор тестов</h1>
        <a href="teacher_dashboard.php" class="btn btn-outline">← В кабинет</a>
    </div>

    <!-- Mode Selector -->
    <div style="display: flex; gap: 20px; margin-bottom: 30px; border-bottom: 1px solid var(--border);">
        <div class="tab-btn <?= !$ai_draft ? 'active' : '' ?>" onclick="switchMode('manual')">✋ Вручную</div>
        <div class="tab-btn <?= $ai_draft ? 'active' : '' ?>" onclick="switchMode('ai')">🤖 ИИ Генератор</div>
    </div>

    <!-- AI Generator Form -->
    <div id="aiMode" class="glass-panel" style="padding: 30px; border-radius: 20px; margin-bottom: 40px; display: <?= $ai_draft ? 'block' : 'none' ?>;">
        <?php if (!$ai_draft): ?>
            <h3 style="margin-bottom: 20px;">Генерация через ИИ</h3>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="generate">
                
                <div class="form-group">
                    <label>Предмет</label>
                    <select name="subject_id" class="form-control" required>
                        <option value="">-- Выберите предмет --</option>
                        <?php foreach ($subjects as $sub): ?>
                            <option value="<?= $sub['id'] ?>"><?= e($sub['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Тема теста</label>
                    <input type="text" name="topic" class="form-control" required placeholder="Напр: Законы термодинамики">
                </div>

                <div class="form-group">
                    <label>Количество вопросов</label>
                    <input type="number" name="q_count" class="form-control" value="5" min="1" max="20">
                </div>
                
                <button type="submit" class="btn" style="width: 100%;" onclick="this.innerHTML = '⏳ Генерируем...';">
                    ✨ Сгенерировать черновик
                </button>
            </form>
        <?php else: ?>
            <h3 style="margin-bottom: 20px;">Проверка ИИ черновика</h3>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_test">
                <input type="hidden" name="subject_id" value="<?= $subjectId ?>">

                <div class="form-group">
                    <label>Название теста</label>
                    <input type="text" name="title" class="form-control" value="<?= e($ai_draft['title']) ?>" required>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Длительность (мин)</label>
                        <input type="number" name="duration" class="form-control" value="45">
                    </div>
                    <div class="form-group">
                        <label>Прокторинг</label>
                        <div style="margin-top:10px;">
                            <input type="checkbox" name="is_proctored" checked> Включить защиту
                        </div>
                    </div>
                </div>

                <div id="aiQuestions">
                    <?php foreach ($ai_draft['questions'] as $qIndex => $q): ?>
                        <div class="test-question-box">
                            <input type="text" name="questions[<?= $qIndex ?>][text]" class="form-control" value="<?= e($q['text']) ?>" style="font-weight:700; margin-bottom:15px;">
                            <?php foreach ($q['options'] as $oIndex => $opt): ?>
                                <div class="option-row">
                                    <input type="radio" name="questions[<?= $qIndex ?>][correct]" value="<?= $oIndex ?>" <?= $opt['is_correct'] ? 'checked' : '' ?>>
                                    <input type="text" name="questions[<?= $qIndex ?>][options][<?= $oIndex ?>][text]" class="form-control" value="<?= e($opt['text']) ?>">
                                    <input type="hidden" name="questions[<?= $qIndex ?>][options][<?= $oIndex ?>][index]" value="<?= $oIndex ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex; gap:10px;">
                    <a href="teacher_test_builder.php" class="btn btn-outline" style="flex:1;">Отмена</a>
                    <button type="submit" class="btn" style="flex:2;">✅ Опубликовать тест</button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <!-- Manual Mode Form -->
    <div id="manualMode" class="glass-panel" style="padding: 30px; border-radius: 20px; margin-bottom: 40px; display: <?= $ai_draft ? 'none' : 'block' ?>;">
        <h3 style="margin-bottom: 20px;">Создать тест вручную</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_test">
            
            <div class="form-group">
                <label>Предмет</label>
                <select name="subject_id" class="form-control" required>
                    <option value="">-- Выберите предмет --</option>
                    <?php foreach ($subjects as $sub): ?>
                        <option value="<?= $sub['id'] ?>"><?= e($sub['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Название теста</label>
                <input type="text" name="title" class="form-control" required placeholder="Напр: Итоговый тест по PHP">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Длительность (мин)</label>
                    <input type="number" name="duration" class="form-control" value="45">
                </div>
                <div class="form-group">
                    <label>Прокторинг</label>
                    <div style="margin-top:10px;">
                        <input type="checkbox" name="is_proctored" checked> Включить защиту
                    </div>
                </div>
            </div>

            <div id="manualQuestions">
                <!-- Questions will be added here via JS -->
            </div>

            <button type="button" class="btn btn-outline" style="width: 100%; margin-bottom: 20px;" onclick="addManualQuestion()">
                ➕ Добавить вопрос
            </button>

            <button type="submit" class="btn" style="width: 100%;">
                💾 Сохранить и опубликовать
            </button>
        </form>
    </div>

    <h2 style="margin-bottom: 20px;">Ваши опубликованные тесты</h2>
    
    <?php if (empty($tests)): ?>
        <p style="color:var(--text-muted);">Вы еще не создавали тестов.</p>
    <?php else: ?>
        <div class="cards-grid" style="grid-template-columns: 1fr;">
            <?php foreach ($tests as $t): ?>
                <div class="glass-panel" style="padding: 20px; border-radius: 16px; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h4 style="margin: 0 0 8px; font-size: 18px;"><?= e($t['title']) ?></h4>
                        <div style="font-size: 13px; color: var(--text-muted);">
                            📚 <?= e($t['subject_name']) ?> | ⏱️ <?= $t['duration_minutes'] ?> мин | 
                            <?= $t['is_proctored'] ? '🔒 Прокторинг' : '🔓 Без защиты' ?>
                        </div>
                    </div>
                    <div>
                        <a href="take_test.php?id=<?= $t['id'] ?>" target="_blank" class="btn btn-outline btn-small">👁 Предпросмотр</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
let questionCounter = 0;

function switchMode(mode) {
    document.getElementById('manualMode').style.display = (mode === 'manual') ? 'block' : 'none';
    document.getElementById('aiMode').style.display = (mode === 'ai') ? 'block' : 'none';
    
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
}

function addManualQuestion() {
    const container = document.getElementById('manualQuestions');
    const qDiv = document.createElement('div');
    qDiv.className = 'test-question-box';
    qDiv.innerHTML = `
        <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
            <label>Вопрос #${questionCounter + 1}</label>
            <button type="button" style="color:var(--primary); background:none; border:none; cursor:pointer;" onclick="this.parentElement.parentElement.remove()">Удалить</button>
        </div>
        <input type="text" name="questions[${questionCounter}][text]" class="form-control" required placeholder="Введите вопрос...">
        <div style="margin-top:10px;">
            <div class="option-row">
                <input type="radio" name="questions[${questionCounter}][correct]" value="0" checked>
                <input type="text" name="questions[${questionCounter}][options][0][text]" class="form-control" required placeholder="Вариант 1 (правильный)">
                <input type="hidden" name="questions[${questionCounter}][options][0][index]" value="0">
            </div>
            <div class="option-row">
                <input type="radio" name="questions[${questionCounter}][correct]" value="1">
                <input type="text" name="questions[${questionCounter}][options][1][text]" class="form-control" required placeholder="Вариант 2">
                <input type="hidden" name="questions[${questionCounter}][options][1][index]" value="1">
            </div>
            <div class="option-row">
                <input type="radio" name="questions[${questionCounter}][correct]" value="2">
                <input type="text" name="questions[${questionCounter}][options][2][text]" class="form-control" placeholder="Вариант 3">
                <input type="hidden" name="questions[${questionCounter}][options][2][index]" value="2">
            </div>
        </div>
    `;
    container.appendChild(qDiv);
    questionCounter++;
}

// Initial question for manual mode
if (document.getElementById('manualQuestions').children.length === 0) {
    addManualQuestion();
}
</script>

<?php include 'includes/footer.php'; ?>
