<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$request = new Request();

if ($request->isPost() && csrf_validate($request->csrf())) {
    $settings = [
        'site_announcement'       => $request->string('site_announcement'),
        'teacher_invite_code'     => $request->string('teacher_invite_code'),
        'bilim_arena_url'         => $request->string('bilim_arena_url'),
        'bilim_arena_enabled'     => $request->bool('bilim_arena_enabled') ? '1' : '0',
        'startup_checker_url'     => $request->string('startup_checker_url'),
        'startup_checker_enabled' => $request->bool('startup_checker_enabled') ? '1' : '0',
        'semester_name'           => $request->string('semester_name'),
        'openai_api_key'          => $request->string('openai_api_key'),
    ];

    $stmt = db()->prepare(
        'INSERT INTO portal_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($settings as $key => $val) {
        $stmt->execute([$key, $val]);
    }

    flash_set('success', '✅ Настройки сохранены!');
    redirect('/admin/settings.php');
}

$allSettings = db_all('SELECT setting_key, setting_value FROM portal_settings');
$cfg = array_column($allSettings, 'setting_value', 'setting_key');

const ADMIN_PAGE_TITLE = 'Системные настройки';
include __DIR__ . '/header.php';
?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">

        <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);">
            <h3 style="font-size:16px;font-weight:800;margin-bottom:20px;">📢 Объявление</h3>
            <div class="form-group">
                <label>Текст объявления (пусто = скрыть)</label>
                <textarea name="site_announcement" rows="3"><?= e($cfg['site_announcement'] ?? '') ?></textarea>
            </div>
        </div>

        <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);">
            <h3 style="font-size:16px;font-weight:800;margin-bottom:20px;">🎓 Регистрация преподавателей</h3>
            <div class="form-group">
                <label>Код-приглашение</label>
                <div style="display:flex;gap:10px;">
                    <input type="text" id="inviteCode" name="teacher_invite_code"
                           value="<?= e($cfg['teacher_invite_code'] ?? 'TEACHER2024') ?>"
                           style="font-family:monospace;font-weight:700;font-size:18px;letter-spacing:0.1em;">
                    <button type="button" class="btn btn-sm btn-secondary"
                            onclick="document.getElementById('inviteCode').value = '<?= generate_password(8) ?>'">🔄</button>
                </div>
            </div>
        </div>

        <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);">
            <h3 style="font-size:16px;font-weight:800;margin-bottom:20px;">🗓 Учебный процесс</h3>
            <div class="form-group">
                <label>Текущий семестр</label>
                <input type="text" name="semester_name" value="<?= e($cfg['semester_name'] ?? 'Весна 2026') ?>">
            </div>
        </div>

        <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);">
            <h3 style="font-size:16px;font-weight:800;margin-bottom:8px;">🤖 ИИ Ассистент (OpenAI)</h3>
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">Ключ хранится на сервере — браузер его <strong>никогда не видит</strong>. Используется в DeutschBlitz.</p>
            <div class="form-group">
                <label>OpenAI API Key</label>
                <input type="password" name="openai_api_key" autocomplete="off"
                       value="<?= e($cfg['openai_api_key'] ?? '') ?>"
                       placeholder="sk-..." style="font-family:monospace;letter-spacing:0.05em;">
                <?php if (!empty($cfg['openai_api_key'])): ?>
                    <div style="font-size:12px;color:#10b981;margin-top:6px;">✅ Ключ установлен (<?= strlen($cfg['openai_api_key']) ?> символов)</div>
                <?php else: ?>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:6px;">Ключ не установлен — ИИ работает в демо-режиме</div>
                <?php endif; ?>
            </div>
        </div>

        <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);">
            <h3 style="font-size:16px;font-weight:800;margin-bottom:20px;">🔗 Внешние сервисы</h3>
            <div class="form-group">
                <label>🎮 Bilim Arena URL</label>
                <input type="url" name="bilim_arena_url" value="<?= e($cfg['bilim_arena_url'] ?? '') ?>" placeholder="https://...">
                <label class="check" style="margin-top:8px;">
                    <input type="checkbox" name="bilim_arena_enabled" <?= ($cfg['bilim_arena_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Включён
                </label>
            </div>
            <div class="form-group">
                <label>🔍 Startup Checker URL</label>
                <input type="url" name="startup_checker_url" value="<?= e($cfg['startup_checker_url'] ?? '') ?>" placeholder="https://...">
                <label class="check" style="margin-top:8px;">
                    <input type="checkbox" name="startup_checker_enabled" <?= ($cfg['startup_checker_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Включён
                </label>
            </div>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;">
        <button type="submit" class="btn" style="padding:14px 32px;">💾 Сохранить настройки</button>
    </div>
</form>

<?php include __DIR__ . '/footer.php'; ?>
