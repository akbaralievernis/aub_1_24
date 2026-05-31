<?php
require_once 'bootstrap.php';
requireAuth();

$pdo = db();
$currentUserId = currentUserId();

// Fetch all available tests and include attempt info
$stmt = $pdo->prepare("
    SELECT t.*, s.name as subject_name, u.full_name as teacher_name, ta.score, ta.status as attempt_status, ta.warnings_count
    FROM tests t
    JOIN subjects s ON t.subject_id = s.id
    JOIN users u ON t.teacher_id = u.id
    LEFT JOIN test_attempts ta ON t.id = ta.test_id AND ta.student_id = ?
    ORDER BY t.created_at DESC
");
$stmt->execute([$currentUserId]);
$tests = $stmt->fetchAll();

const PAGE_TITLE = 'Тестирование';
include 'includes/header.php';
?>

<div class="section-header">
    <div>
        <h1 class="section-title">🔒 Система тестирования</h1>
        <p class="text-muted">Проходите тесты под контролем прокторинга</p>
    </div>
</div>

<div class="grid-2">
    <?php if (empty($tests)): ?>
        <div class="card" style="grid-column: 1/-1; text-align: center; padding: 60px;">
            <p class="text-muted">На данный момент доступных тестов нет.</p>
        </div>
    <?php else: ?>
        <?php foreach ($tests as $t): 
            $isCompleted = ($t['attempt_status'] === 'completed' || $t['attempt_status'] === 'failed');
            $isInProgress = ($t['attempt_status'] === 'in_progress');
        ?>
            <div class="card glass-panel" style="padding: 24px; border-left: 4px solid <?= $isCompleted ? 'var(--success)' : 'var(--primary)' ?>;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <div>
                        <h3 style="margin: 0 0 4px; font-size: 18px;"><?= e($t['title']) ?></h3>
                        <div style="font-size: 13px; color: var(--text-muted);">
                            📚 <?= e($t['subject_name']) ?> &middot; 👨‍🏫 <?= e($t['teacher_name']) ?>
                        </div>
                    </div>
                    <?php if ($isCompleted): ?>
                        <div style="text-align: right;">
                            <div style="font-size: 20px; font-weight: 800; color: <?= $t['attempt_status'] === 'failed' ? 'var(--error)' : 'var(--success)' ?>;">
                                <?= (int)$t['score'] ?>%
                            </div>
                            <div style="font-size: 10px; text-transform: uppercase; font-weight: 700; color: var(--text-muted);">Результат</div>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 12px; margin-bottom: 20px;">
                    <span class="badge" style="background: var(--surface-2); border: none;">⏱️ <?= (int)$t['duration_minutes'] ?> мин</span>
                    <span class="badge" style="background: var(--surface-2); border: none;">
                        <?= $t['is_proctored'] ? '🔒 Прокторинг ВКЛ' : '🔓 Без защиты' ?>
                    </span>
                </div>

                <?php if ($isCompleted): ?>
                    <div style="padding: 12px; background: rgba(0,0,0,0.03); border-radius: 8px; font-size: 13px;">
                        Статус: <b><?= $t['attempt_status'] === 'failed' ? 'Провалено (нарушение правил)' : 'Сдано' ?></b><br>
                        Предупреждений: <?= (int)$t['warnings_count'] ?>
                    </div>
                <?php else: ?>
                    <a href="take_test.php?id=<?= $t['id'] ?>" class="btn" style="width: 100%; display: flex; justify-content: center; align-items: center; gap: 8px;">
                        <?= $isInProgress ? '🔄 Продолжить тест' : '🚀 Начать тест' ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

