<?php
// settings.php placeholder
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
include 'includes/header.php';
?>
<section class="page-section">
    <h2>Настройки профиля</h2>
    <p>Здесь будут настройки безопасности и уведомлений.</p>
</section>
<?php include 'includes/footer.php'; ?>
