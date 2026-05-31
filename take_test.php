<?php
require_once 'bootstrap.php';
requireAuth();

$pdo = db();
$currentUserId = currentUserId();
$testId = (int)($_GET['id'] ?? 0);

if (!$testId) {
    flash_set('error', 'Тест не найден.');
    redirect('index.php');
}

// Fetch test
$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ?");
$stmt->execute([$testId]);
$test = $stmt->fetch();

if (!$test) {
    flash_set('error', 'Тест не найден.');
    redirect('index.php');
}

// Check if already taken
$chk = $pdo->prepare("SELECT * FROM test_attempts WHERE test_id = ? AND student_id = ?");
$chk->execute([$testId, $currentUserId]);
$attempt = $chk->fetch();

if ($attempt && $attempt['status'] !== 'in_progress') {
    flash_set('error', 'Вы уже сдали этот тест. Ваша оценка: ' . $attempt['score']);
    redirect('index.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_test') {
    if (csrf_validate($_POST['csrf_token'] ?? '')) {
        $answers  = $_POST['answers']  ?? [];
        $warnings = (int) ($_POST['warnings'] ?? 0);

        // ── Серверный timeout: если попытка длится дольше duration_minutes — авто-провал
        $duration = (int) ($test['duration_minutes'] ?? 45);
        if ($attempt && $attempt['started_at']) {
            $elapsedMin = (time() - strtotime((string) $attempt['started_at'])) / 60;
            if ($elapsedMin > $duration + 1) { // +1 минута на «дребезг»
                $warnings += 99;                // гарантированно «failed»
            }
        }

        // ── Один SELECT для всех правильных опций — без N+1
        $correctMap = []; // [question_id => correct_option_id]
        $rows = db_all(
            "SELECT q.id AS qid, o.id AS oid
             FROM test_questions q
             JOIN test_options  o ON o.question_id = q.id AND o.is_correct = 1
             WHERE q.test_id = ?",
            [$testId],
        );
        foreach ($rows as $r) {
            $correctMap[(int) $r['qid']] = (int) $r['oid'];
        }

        $totalQuestions = count($correctMap);
        $score = 0;
        foreach ($correctMap as $qid => $correctOpt) {
            if (isset($answers[$qid]) && (int) $answers[$qid] === $correctOpt) {
                $score++;
            }
        }

        $finalScore = $totalQuestions > 0 ? (int) round(($score / $totalQuestions) * 100) : 0;
        $status     = $warnings >= 3 ? 'failed' : 'completed';

        if (!$attempt) {
            db_query(
                "INSERT INTO test_attempts (test_id, student_id, score, warnings_count, status, finished_at)
                 VALUES (?, ?, ?, ?, ?, NOW())",
                [$testId, $currentUserId, $finalScore, $warnings, $status],
            );
        } else {
            db_query(
                "UPDATE test_attempts SET score = ?, warnings_count = ?, status = ?, finished_at = NOW()
                 WHERE id = ?",
                [$finalScore, $warnings, $status, $attempt['id']],
            );
        }

        flash_set('success', "Тест завершён! Ваш результат: {$finalScore} баллов из 100.");
        redirect('index.php');
    }
}

// Start attempt
if (!$attempt) {
    $pdo->prepare("INSERT INTO test_attempts (test_id, student_id) VALUES (?, ?)")
        ->execute([$testId, $currentUserId]);
}

// Fetch questions and options
$qStmt = $pdo->prepare("SELECT * FROM test_questions WHERE test_id = ?");
$qStmt->execute([$testId]);
$questions = $qStmt->fetchAll();

$options = [];
if ($questions) {
    $qIds = array_column($questions, 'id');
    $inQuery = implode(',', array_fill(0, count($qIds), '?'));
    $optStmt = $pdo->prepare("SELECT * FROM test_options WHERE question_id IN ($inQuery)");
    $optStmt->execute($qIds);
    $opts = $optStmt->fetchAll();
    foreach ($opts as $o) {
        $options[$o['question_id']][] = $o;
    }
}

include 'includes/header.php';
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/tracking.js/1.1.3/tracking-min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/tracking.js/1.1.3/data/face-min.js"></script>

<style>
body {
    user-select: none; /* Prevent selection */
}
.test-container {
    max-width: 800px;
    margin: 0 auto;
    padding-bottom: 80px;
}
.question-card {
    background: white;
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 24px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    border-left: 4px solid var(--primary);
}
.option-label {
    display: block;
    padding: 12px 16px;
    border: 1px solid rgba(0,0,0,0.1);
    border-radius: 12px;
    margin-bottom: 12px;
    cursor: pointer;
    transition: all 0.2s;
}
.option-label:hover {
    background: rgba(229,9,20,0.02);
    border-color: rgba(229,9,20,0.3);
}
input[type="radio"]:checked + span {
    font-weight: 700;
    color: var(--primary);
}
.proctor-panel {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 200px;
    background: black;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    z-index: 9999;
    border: 2px solid #10b981;
}
.proctor-panel video {
    width: 100%;
    height: auto;
    display: block;
    transform: scaleX(-1); /* Mirror effect */
}
.proctor-status {
    background: rgba(0,0,0,0.8);
    color: white;
    font-size: 11px;
    padding: 6px;
    text-align: center;
}
.warning-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(239, 68, 68, 0.95);
    color: white;
    z-index: 10000;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 40px;
}
.warning-overlay h1 { font-size: 48px; margin-bottom: 20px; }
.warning-overlay p { font-size: 24px; margin-bottom: 30px; }
</style>

<!-- Pre-test Setup Overlay -->
<div id="setupOverlay" style="position:fixed; inset:0; background:white; z-index:10000; display:flex; flex-direction:column; align-items:center; justify-content:center;">
    <div style="max-width: 600px; text-align: center; padding: 40px;">
        <h1 style="font-size: 32px; margin-bottom: 20px;">🔒 Прокторинг: Подготовка к тесту</h1>
        <p style="font-size: 18px; color: var(--text-muted); margin-bottom: 30px;">
            Внимание! Этот тест проходит под контролем системы прокторинга.
            <ul style="text-align: left; margin-bottom: 30px; font-size: 16px; color: var(--text-main); line-height: 1.6;">
                <li>Вам потребуется веб-камера (разрешите доступ в браузере).</li>
                <li>Тест откроется на весь экран.</li>
                <li><b>ЗАПРЕЩЕНО</b> переключаться на другие вкладки или сворачивать браузер.</li>
                <li>После 3-х нарушений тест будет завершен <b>автоматически с нулевой оценкой</b>.</li>
            </ul>
        </p>
        <button id="startTestBtn" class="btn" style="font-size: 20px; padding: 16px 40px;">Разрешить камеру и начать тест</button>
    </div>
</div>

<div class="test-container" style="display:none;" id="mainContent">
    <div class="section-header">
        <h1 class="page-title"><?= e($test['title']) ?></h1>
        <div style="font-size: 14px; color: var(--text-muted);">
            ⏱️ <span id="timeLeft">--:--</span> | Предупреждений: <span id="warnCount">0</span>/3
        </div>
    </div>

    <form method="POST" id="testForm" oncopy="return false" oncut="return false" onpaste="return false">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="submit_test">
        <input type="hidden" name="warnings" id="warningsInput" value="0">
        
        <?php foreach ($questions as $index => $q): ?>
            <div class="question-card">
                <h3 style="margin-bottom: 20px; font-size: 18px; line-height: 1.5;">
                    <?= ($index + 1) ?>. <?= e($q['question_text']) ?>
                </h3>
                
                <?php if (isset($options[$q['id']])): ?>
                    <?php foreach ($options[$q['id']] as $opt): ?>
                        <label class="option-label">
                            <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $opt['id'] ?>" required style="margin-right: 10px;">
                            <span><?= e($opt['option_text']) ?></span>
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <div style="text-align: center; margin-top: 40px;">
            <button type="submit" class="btn" style="padding: 16px 60px; font-size: 18px;">Завершить тест</button>
        </div>
    </form>
</div>

<!-- Proctor Video Panel -->
<div class="proctor-panel" id="proctorPanel" style="display:none;">
    <div class="proctor-status" id="proctorStatus">🔴 Запись прокторинга</div>
    <video id="webcam" autoplay playsinline muted></video>
</div>

<!-- Warning Overlay -->
<div id="warningOverlay" class="warning-overlay">
    <div>
        <h1>⚠️ Нарушение правил!</h1>
        <p id="warningText">Вы переключились на другую вкладку или свернули браузер.</p>
        <p style="font-size: 18px;">У вас осталось предупреждений: <span id="warnLeft"></span> из 3</p>
        <button id="resumeBtn" class="btn btn-outline" style="background:white; color:#ef4444; border:none; margin-top:20px;">Я понял, вернуться к тесту</button>
    </div>
</div>

<script>
let warnings = 0;
const MAX_WARNINGS = 3;
let isTestActive = false;

const startBtn = document.getElementById('startTestBtn');
const setupOverlay = document.getElementById('setupOverlay');
const mainContent = document.getElementById('mainContent');
const proctorPanel = document.getElementById('proctorPanel');
const webcam = document.getElementById('webcam');
const testForm = document.getElementById('testForm');
const warningsInput = document.getElementById('warningsInput');
const warnCountDisplay = document.getElementById('warnCount');
const timeLeftDisplay = document.getElementById('timeLeft');

let durationMinutes = <?= (int)$test['duration_minutes'] ?>;
let endTime = new Date().getTime() + (durationMinutes * 60 * 1000);

function updateTimer() {
    if (!isTestActive) return;
    let now = new Date().getTime();
    let diff = endTime - now;

    if (diff <= 0) {
        alert("Время вышло! Тест будет автоматически отправлен.");
        testForm.submit();
        return;
    }

    let minutes = Math.floor(diff / (1000 * 60));
    let seconds = Math.floor((diff % (1000 * 60)) / 1000);
    timeLeftDisplay.innerText = `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
}

setInterval(updateTimer, 1000);

let faceLostTimer = null;
let isFaceDetected = true;

// Start Test Logic
startBtn.addEventListener('click', async () => {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
        webcam.srcObject = stream;
        
        // Enter fullscreen
        if (document.documentElement.requestFullscreen) {
            document.documentElement.requestFullscreen();
        }
        
        setupOverlay.style.display = 'none';
        mainContent.style.display = 'block';
        proctorPanel.style.display = 'block';
        isTestActive = true;

        // Initialize Face Tracking
        initFaceTracking();
    } catch (err) {
        alert("ОШИБКА: Доступ к камере обязателен для сдачи теста! Убедитесь, что вы разрешили доступ к камере в браузере.");
        console.error(err);
    }
});

function initFaceTracking() {
    const tracker = new tracking.ObjectTracker('face');
    tracker.setInitialScale(4);
    tracker.setStepSize(2);
    tracker.setEdgesDensity(0.1);

    tracking.track('#webcam', tracker);

    tracker.on('track', function(event) {
        if (event.data.length === 0) {
            // No face detected
            if (isFaceDetected) {
                isFaceDetected = false;
                startFaceLostTimer();
            }
        } else {
            // Face detected
            isFaceDetected = true;
            clearFaceLostTimer();
            proctorStatus.innerText = "🟢 Лицо обнаружено";
            proctorStatus.style.background = "rgba(16, 185, 129, 0.8)";
        }
    });
}

function startFaceLostTimer() {
    proctorStatus.innerText = "🟡 Внимание: Лицо не видно!";
    proctorStatus.style.background = "rgba(245, 158, 11, 0.8)";
    
    if (!faceLostTimer) {
        faceLostTimer = setTimeout(() => {
            if (!isFaceDetected) {
                handleViolation("Вы отвернулись от камеры или покинули рабочее место!");
            }
            faceLostTimer = null;
        }, 3000); // 3 seconds grace period
    }
}

function clearFaceLostTimer() {
    if (faceLostTimer) {
        clearTimeout(faceLostTimer);
        faceLostTimer = null;
    }
}

// Proctoring Logic: Visibility Change
document.addEventListener('visibilitychange', () => {
    if (isTestActive && document.visibilityState === 'hidden') {
        handleViolation();
    }
});

// Fullscreen Exit detection
document.addEventListener('fullscreenchange', () => {
    if (isTestActive && !document.fullscreenElement) {
        handleViolation("Вы вышли из полноэкранного режима!");
    }
});

function handleViolation(msg = "Вы переключились на другую вкладку!") {
    warnings++;
    warningsInput.value = warnings;
    warnCountDisplay.innerText = warnings;
    
    if (warnings >= MAX_WARNINGS) {
        alert("Вы превысили лимит предупреждений (3). Тест будет автоматически завершен!");
        testForm.submit(); // Force submit
    } else {
        document.getElementById('warningText').innerText = msg;
        document.getElementById('warnLeft').innerText = MAX_WARNINGS - warnings;
        document.getElementById('warningOverlay').style.display = 'flex';
    }
}

document.getElementById('resumeBtn').addEventListener('click', () => {
    document.getElementById('warningOverlay').style.display = 'none';
    if (document.documentElement.requestFullscreen) {
        document.documentElement.requestFullscreen();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
