<?php
require_once 'bootstrap.php';
requireTeacher();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_validate($_POST['csrf_token'] ?? '')) {
    $pdo = db();
    $teacherId = currentUserId();
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title && $content) {
        $stmt = $pdo->prepare("INSERT INTO shared_materials (teacher_id, title, content) VALUES (?, ?, ?)");
        $stmt->execute([$teacherId, $title, $content]);
        
        flash_set('success', 'Материал успешно разослан студентам! 🚀');
    } else {
        flash_set('error', 'Заполните все поля.');
    }
}

redirect('teacher_dashboard.php');
