<?php
require __DIR__ . '/bootstrap.php';
requireAuth();

$pdo = db();
$userId = (int) currentUserId();

$action = $_GET['action'] ?? 'list';
$postId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['_csrf'] ?? '')) {
        flash_set('error', 'CSRF ошибка.');
        redirect('my_posts.php');
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? ''));
    $isPublished = isset($_POST['is_published']) ? 1 : 0;

    if ($title === '' || $content === '') {
        flash_set('error', 'Заголовок и текст обязательны.');
        redirect('my_posts.php?action=' . $action . ($postId ? '&id=' . $postId : ''));
    }

    if ($action === 'create') {
        $stmt = $pdo->prepare('INSERT INTO posts (user_id, title, content, is_published) VALUES (:uid, :t, :c, :p)');
        $stmt->execute(['uid' => $userId, 't' => $title, 'c' => $content, 'p' => $isPublished]);
        flash_set('ok', 'Запись создана.');
    } elseif ($action === 'edit' && $postId > 0) {
        $stmt = $pdo->prepare('UPDATE posts SET title = :t, content = :c, is_published = :p WHERE id = :id AND user_id = :uid');
        $stmt->execute(['t' => $title, 'c' => $content, 'p' => $isPublished, 'id' => $postId, 'uid' => $userId]);
        flash_set('ok', 'Запись обновлена.');
    } elseif ($action === 'delete' && $postId > 0) {
        $stmt = $pdo->prepare('DELETE FROM posts WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $postId, 'uid' => $userId]);
        flash_set('ok', 'Запись удалена.');
        redirect('my_posts.php');
    }

    redirect('my_posts.php');
}

$ok = flash_get('ok');
$err = flash_get('error');

?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Мои записи</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="card">
    <div class="topline">
      <h2>Мои записи</h2>
      <div class="nav">
        <a class="btn ghost" href="dashboard.php">Мой кабинет</a>
        <a class="btn ghost" href="student.php?id=<?= $userId ?>">Мой профиль (публичный)</a>
      </div>
    </div>

    <?php if ($ok !== ''): ?><div class="msg ok"><?= e($ok) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="msg error"><?= e($err) ?></div><?php endif; ?>

    <?php if ($action === 'create' || $action === 'edit'): ?>
        <?php
        $post = ['title' => '', 'content' => '', 'is_published' => 1];
        if ($action === 'edit' && $postId > 0) {
            $stmt = $pdo->prepare('SELECT * FROM posts WHERE id = :id AND user_id = :uid LIMIT 1');
            $stmt->execute(['id' => $postId, 'uid' => $userId]);
            $post = $stmt->fetch() ?: $post;
            if (!$post['id']) redirect('my_posts.php');
        }
        ?>
        <h3 style="margin-top:20px;"><?= $action === 'create' ? 'Создать запись' : 'Редактировать запись' ?></h3>
        <form method="post" action="my_posts.php?action=<?= $action ?><?= $postId ? '&id=' . $postId : '' ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            
            <label>Заголовок</label>
            <input type="text" name="title" value="<?= e($post['title']) ?>" required>
            
            <label>Содержание (поддерживается базовое форматирование)</label>
            <textarea name="content" rows="10" required><?= e($post['content']) ?></textarea>
            <div class="muted" style="font-size:0.9em; margin-bottom:10px;">Можно использовать HTML-теги для оформления.</div>
            
            <label class="check">
                <input type="checkbox" name="is_published" <?= $post['is_published'] ? 'checked' : '' ?>>
                <span>Опубликовать (будет видно в профиле)</span>
            </label>
            
            <div style="margin-top:20px;" class="nav">
                <button type="submit" class="btn">Сохранить</button>
                <a href="my_posts.php" class="btn ghost">Отмена</a>
            </div>
        </form>

    <?php else: ?>
        <div style="margin:20px 0;">
            <a href="my_posts.php?action=create" class="btn">Добавить новую запись</a>
        </div>

        <?php
        $stmt = $pdo->prepare('SELECT * FROM posts WHERE user_id = :uid ORDER BY created_at DESC');
        $stmt->execute(['uid' => $userId]);
        $posts = $stmt->fetchAll();
        ?>

        <?php if ($posts): ?>
            <div style="display:flex; flex-direction:column; gap:15px;">
                <?php foreach ($posts as $p): ?>
                    <div class="panel" style="margin:0;">
                        <div class="topline">
                            <h3 style="margin:0;"><?= e($p['title']) ?></h3>
                            <div class="nav">
                                <span class="muted" style="align-self:center; font-size:0.9em; margin-right:10px;">
                                    <?= $p['is_published'] ? '<span style="color:#22c55e;">Опубликовано</span>' : '<span style="color:#ef4444;">Скрыто</span>' ?>
                                </span>
                                <a href="my_posts.php?action=edit&id=<?= (int)$p['id'] ?>" class="btn ghost" style="padding:5px 10px; font-size:0.9em;">Изменить</a>
                                
                                <form method="post" action="my_posts.php?action=delete&id=<?= (int)$p['id'] ?>" style="display:inline;" onsubmit="return confirm('Удалить эту запись безвозвратно?');">
                                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                    <button type="submit" class="btn danger" style="padding:5px 10px; font-size:0.9em;">Удалить</button>
                                </form>
                            </div>
                        </div>
                        <div class="muted" style="font-size:0.85em; margin-top:5px; margin-bottom:10px;"><?= e($p['created_at']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="muted">У вас пока нет записей. Создайте первую!</div>
        <?php endif; ?>

    <?php endif; ?>

  </div>
</div>
</body>
</html>
