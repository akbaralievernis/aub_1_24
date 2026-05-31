<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$request = new Request();

// Load current schedule from portal_settings
$scheduleJson = get_setting('group_schedule', '');
$schedule = $scheduleJson !== '' ? (json_decode($scheduleJson, true) ?: []) : [
    'Понедельник' => [],
    'Вторник'     => [],
    'Среда'       => [],
    'Четверг'     => [],
    'Пятница'     => [],
    'Суббота'     => [],
];

if ($request->isPost() && csrf_validate($request->csrf())) {
    $days    = $_POST['days']    ?? [];
    $times   = $_POST['times']   ?? [];
    $lessons = $_POST['lessons'] ?? [];
    $rooms   = $_POST['rooms']   ?? [];

    $newSchedule = [];
    foreach ($days as $idx => $day) {
        $day = trim((string) $day);
        if ($day === '') continue;
        $newSchedule[$day][] = [
            (string) ($times[$idx]   ?? ''),
            (string) ($lessons[$idx] ?? ''),
            (string) ($rooms[$idx]   ?? ''),
        ];
    }

    db_query(
        'INSERT INTO portal_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        ['group_schedule', json_encode($newSchedule, JSON_UNESCAPED_UNICODE)]
    );

    flash_set('success', '✅ Расписание сохранено!');
    redirect('/admin/schedule.php');
}

const ADMIN_PAGE_TITLE = 'Расписание занятий';
include __DIR__ . '/header.php';

$dayNames = ['Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'];
$colors   = ['rgba(229,9,20,0.06)', 'rgba(59,130,246,0.06)', 'rgba(16,185,129,0.06)',
             'rgba(245,158,11,0.06)', 'rgba(139,92,246,0.06)', 'rgba(236,72,153,0.06)'];
?>

<p class="text-muted" style="margin-bottom:24px;">Добавьте или измените пары для каждого дня недели.</p>

<form method="POST" id="schedForm">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(400px,1fr));gap:20px;margin-bottom:24px;">
        <?php foreach ($dayNames as $di => $day):
            $dayLessons = $schedule[$day] ?? [];
        ?>
        <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
                <h3 style="font-size:15px;font-weight:800;"><?= $day ?></h3>
                <button type="button" class="btn btn-sm btn-ghost"
                        onclick="addLesson('<?= $day ?>')">+ Добавить пару</button>
            </div>
            <div id="day-<?= $di ?>" style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($dayLessons as $li => $lesson): ?>
                <div class="lesson-row" style="display:grid;grid-template-columns:100px 1fr 70px 24px;gap:8px;align-items:center;">
                    <input type="text" name="times[]" value="<?= e($lesson[0] ?? '') ?>"
                           placeholder="08:00–09:30" style="font-size:12px;padding:8px;">
                    <input type="text" name="lessons[]" value="<?= e($lesson[1] ?? '') ?>"
                           placeholder="Предмет" style="font-size:12px;padding:8px;">
                    <input type="hidden" name="days[]" value="<?= e($day) ?>">
                    <input type="text" name="rooms[]" value="<?= e($lesson[2] ?? '') ?>"
                           placeholder="Каб." style="font-size:12px;padding:8px;">
                    <button type="button" onclick="this.closest('.lesson-row').remove()"
                            style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:18px;">✕</button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div style="display:flex;justify-content:flex-end;">
        <button type="submit" class="btn" style="padding:14px 32px;">💾 Сохранить расписание</button>
    </div>
</form>

<script>
const dayIndexMap = <?= json_encode(array_flip($dayNames)) ?>;

function addLesson(day) {
    const idx = dayIndexMap[day];
    const container = document.getElementById('day-' + idx);
    const row = document.createElement('div');
    row.className = 'lesson-row';
    row.style.cssText = 'display:grid;grid-template-columns:100px 1fr 70px 24px;gap:8px;align-items:center;';
    row.innerHTML = `
        <input type="text" name="times[]" placeholder="08:00–09:30" style="font-size:12px;padding:8px;">
        <input type="text" name="lessons[]" placeholder="Предмет" style="font-size:12px;padding:8px;">
        <input type="hidden" name="days[]" value="${day}">
        <input type="text" name="rooms[]" placeholder="Каб." style="font-size:12px;padding:8px;">
        <button type="button" onclick="this.closest('.lesson-row').remove()"
                style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:18px;">✕</button>
    `;
    container.appendChild(row);
}
</script>

<?php include __DIR__ . '/footer.php'; ?>
