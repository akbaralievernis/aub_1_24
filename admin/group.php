<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$request = new Request();

// Group info fields stored in portal_settings
$groupFields = [
    'group_name'         => 'Название группы',
    'group_curator'      => 'Куратор',
    'group_head'         => 'Староста',
    'group_faculty'      => 'Факультет',
    'group_specialty'    => 'Специальность',
    'group_year'         => 'Год поступления',
    'group_study_form'   => 'Форма обучения',
    'group_course'       => 'Курс',
    'group_years_range'  => 'Период (напр. 2024–2028)',
    'group_description'  => 'Описание группы',
    'group_goal_tech'    => 'Цель: Технологии',
    'group_goal_project' => 'Цель: Проекты',
    'group_goal_career'  => 'Цель: Карьера',
];

if ($request->isPost() && csrf_validate($request->csrf())) {
    $stmt = db()->prepare(
        'INSERT INTO portal_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    foreach (array_keys($groupFields) as $key) {
        $stmt->execute([$key, $request->string($key)]);
    }
    flash_set('success', '✅ Информация о группе обновлена!');
    redirect('/admin/group.php');
}

// Load current values
$allSettings = db_all('SELECT setting_key, setting_value FROM portal_settings');
$cfg = array_column($allSettings, 'setting_value', 'setting_key');

const ADMIN_PAGE_TITLE = 'Информация о группе';
include __DIR__ . '/header.php';
?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">

        <!-- Basic info -->
        <div style="background:var(--surface);border-radius:20px;padding:28px;border:1px solid var(--border);">
            <h3 style="font-size:16px;font-weight:800;margin-bottom:20px;">🏫 Основные данные</h3>
            <?php foreach (['group_name','group_curator','group_head','group_faculty','group_specialty','group_year','group_years_range','group_course','group_study_form'] as $key):
                $label = $groupFields[$key];
            ?>
            <div class="form-group">
                <label><?= e($label) ?></label>
                <input type="text" name="<?= $key ?>" value="<?= e($cfg[$key] ?? '') ?>"
                       placeholder="<?= e($label) ?>...">
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Description + Goals -->
        <div style="display:flex;flex-direction:column;gap:20px;">
            <div style="background:var(--surface);border-radius:20px;padding:28px;border:1px solid var(--border);">
                <h3 style="font-size:16px;font-weight:800;margin-bottom:20px;">📝 Описание</h3>
                <div class="form-group">
                    <label>Описание группы</label>
                    <textarea name="group_description" rows="5"><?= e($cfg['group_description'] ?? '') ?></textarea>
                </div>
            </div>

            <div style="background:var(--surface);border-radius:20px;padding:28px;border:1px solid var(--border);">
                <h3 style="font-size:16px;font-weight:800;margin-bottom:20px;">🎯 Цели группы</h3>
                <?php foreach (['group_goal_tech','group_goal_project','group_goal_career'] as $key):
                    $label = $groupFields[$key];
                ?>
                <div class="form-group">
                    <label><?= e($label) ?></label>
                    <input type="text" name="<?= $key ?>" value="<?= e($cfg[$key] ?? '') ?>"
                           placeholder="<?= e($label) ?>...">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;">
        <button type="submit" class="btn" style="padding:14px 32px;">💾 Сохранить изменения</button>
    </div>
</form>

<?php include __DIR__ . '/footer.php'; ?>
