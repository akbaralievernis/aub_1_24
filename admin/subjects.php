<?php
declare(strict_types=1);
require_once __DIR__ . '/init.php';

$request = new Request();

// Handle actions
if ($request->isPost() && csrf_validate($request->csrf())) {
    $action = $request->string('action');

    if ($action === 'save') {
        $id   = $request->int('id');
        $name = $request->string('name');
        $desc = $request->string('description');
        $icon = $request->string('icon');
        $teacherId = $request->int('teacher_id') ?: null;

        if ($id > 0) {
            db_query('UPDATE subjects SET name=?,description=?,icon=?,teacher_id=? WHERE id=?',
                     [$name, $desc, $icon, $teacherId, $id]);
            flash_set('success', '✅ Предмет обновлён.');
        } else {
            db_query('INSERT INTO subjects (name,description,icon,teacher_id) VALUES (?,?,?,?)',
                     [$name, $desc, $icon, $teacherId]);
            flash_set('success', '✅ Предмет добавлен.');
        }
        redirect('/admin/subjects.php');
    }

    if ($action === 'delete') {
        db_query('DELETE FROM subjects WHERE id = ?', [$request->int('id')]);
        flash_set('success', 'Предмет удалён.');
        redirect('/admin/subjects.php');
    }
}

$subjects  = db_all('SELECT s.*, u.full_name AS teacher_name FROM subjects s LEFT JOIN users u ON u.id = s.teacher_id ORDER BY s.id');
$teachers  = db_all("SELECT id, full_name FROM users WHERE role IN ('teacher','admin') ORDER BY full_name");
$editId    = $request->int('edit');
$editSubj  = $editId > 0 ? db_first('SELECT * FROM subjects WHERE id = ?', [$editId]) : null;

const ADMIN_PAGE_TITLE = 'Учебные предметы';
include __DIR__ . '/header.php';
?>

<div style="display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start;">

    <!-- Subject list -->
    <div style="background:var(--surface);border-radius:20px;border:1px solid var(--border);overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:var(--surface-2);font-size:12px;font-weight:700;text-transform:uppercase;color:var(--text-muted);">
                    <th style="padding:14px 20px;text-align:left;">Предмет</th>
                    <th style="padding:14px 20px;text-align:left;">Преподаватель</th>
                    <th style="padding:14px 20px;text-align:right;">Действия</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($subjects as $s): ?>
                <tr style="border-top:1px solid var(--border);">
                    <td style="padding:14px 20px;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <span style="font-size:24px;"><?= e($s['icon'] ?? '📚') ?></span>
                            <div>
                                <div style="font-weight:700;"><?= e($s['name']) ?></div>
                                <div style="font-size:12px;color:var(--text-muted);"><?= e(mb_substr((string)($s['description'] ?? ''), 0, 60)) ?>...</div>
                            </div>
                        </div>
                    </td>
                    <td style="padding:14px 20px;font-size:13px;"><?= e((string)($s['teacher_name'] ?? '—')) ?></td>
                    <td style="padding:14px 20px;text-align:right;">
                        <div style="display:flex;gap:6px;justify-content:flex-end;">
                            <a href="?edit=<?= (int)$s['id'] ?>" class="btn btn-sm btn-ghost">✏️ Ред.</a>
                            <form method="POST" onsubmit="return confirm('Удалить предмет?');" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">🗑</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($subjects === []): ?>
                <tr><td colspan="3" style="padding:40px;text-align:center;color:var(--text-muted);">Нет предметов</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Add / Edit form -->
    <div style="background:var(--surface);border-radius:20px;padding:24px;border:1px solid var(--border);position:sticky;top:20px;">
        <h3 style="font-size:16px;font-weight:800;margin-bottom:20px;">
            <?= $editSubj ? '✏️ Редактировать' : '➕ Новый предмет' ?>
        </h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editSubj ? (int)$editSubj['id'] : 0 ?>">

            <div class="form-group">
                <label>Иконка (emoji)</label>
                <input type="text" name="icon" value="<?= e($editSubj['icon'] ?? '📚') ?>" maxlength="4">
            </div>
            <div class="form-group">
                <label>Название предмета</label>
                <input type="text" name="name" required value="<?= e($editSubj['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Описание</label>
                <textarea name="description" rows="3"><?= e($editSubj['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Преподаватель</label>
                <select name="teacher_id">
                    <option value="">— Не назначен —</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"
                            <?= ($editSubj['teacher_id'] ?? 0) == $t['id'] ? 'selected' : '' ?>>
                            <?= e($t['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex;gap:8px;">
                <button type="submit" class="btn w100">💾 Сохранить</button>
                <?php if ($editSubj): ?>
                    <a href="/admin/subjects.php" class="btn btn-ghost">Отмена</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
