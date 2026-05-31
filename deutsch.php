<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — Улучшенная интеграция (OkuSpace Premium)
 * ============================================================================
 */
require_once 'bootstrap.php';
requireAuth();

$userId = currentUserId();
$userName = currentUserName();
$userRole = currentUserRole();

// Получаем дополнительные данные пользователя (аватар, премиум-статус)
$userData = db_first("SELECT u.is_premium, p.avatar_path FROM users u LEFT JOIN student_profiles p ON u.id = p.user_id WHERE u.id = ?", [$userId]);
$isPremium = $userData['is_premium'] ?? false;
$userAvatar = $userData['avatar_path'] ?? '';
$isTeacher = in_array($userRole, ['teacher', 'admin']);
?>
<!DOCTYPE html>
<html lang="ru" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deutschblitz — Интерактивная платформа</title>
    
    <!-- Шрифты и Иконки -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    
    <style>
        /* 1. ПРИНУДИТЕЛЬНЫЙ СБРОС СТИЛЕЙ ПОРТАЛА OKUSPACE */
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            height: 100vh !important;
            width: 100vw !important;
            overflow: hidden !important;
            background-color: #0B0E14 !important;
        }

        /* Скрываем все элементы портала, которые могут мешать */
        header.navbar, footer, .footer, .mobile-nav, .nav-links { 
            display: none !important; 
        }

        /* Растягиваем главный контейнер OkuSpace */
        main.container {
            max-width: 100% !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
            height: 100vh !important;
            display: block !important;
        }

        /* 2. УЛУЧШЕННЫЙ ДИЗАЙН (PREMIUM LOOK) */
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #0B0E14;
        }
        ::-webkit-scrollbar-thumb {
            background: #1F2937;
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #374151;
        }

        .back-to-portal {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 100;
            background: rgba(17, 24, 39, 0.6);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #9CA3AF;
            padding: 10px 18px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4);
        }
        .back-to-portal:hover {
            background: rgba(31, 41, 55, 0.8);
            color: #FFF;
            transform: translateY(-3px);
            border-color: rgba(168, 85, 247, 0.4);
            box-shadow: 0 0 20px rgba(168, 85, 247, 0.2);
        }

        /* Глобальные утилиты для анимации */
        .page-fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.98); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
</head>
<body class="h-screen flex flex-col overflow-hidden bg-[#0B0E14] text-gray-100 page-fade-in">

    <!-- Кнопка возврата в портал -->
    <a href="index.php" class="back-to-portal">
        <i class="fa-solid fa-arrow-left"></i>
        Вернуться в портал
    </a>

    <!-- ГЛОБАЛЬНАЯ КОНФИГУРАЦИЯ ДЛЯ JS -->
    <script>
        window.API_CONFIG = {
            BASE_URL: './deutsch_course/api',
            USE_BACKEND: true,
            USER_ID: <?= $userId ?>,
            USER_NAME: "<?= addslashes($userName) ?>",
            USER_AVATAR: "<?= $userAvatar ? $userAvatar : 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&auto=format&fit=crop&q=80' ?>",
            IS_PREMIUM: <?= $isPremium ? 'true' : 'false' ?>,
            IS_TEACHER: <?= $isTeacher ? 'true' : 'false' ?>
        };

        // Исправление черного экрана: активируем Dashboard при загрузке
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof switchTab === 'function') {
                switchTab('dashboard');
                console.log('DeutschBlitz initialized with tab: dashboard');
            } else {
                console.error('switchTab function not found. Check if index.html script is loaded.');
            }
        });
    </script>

    <?php 
    // Загружаем контент из MVP
    $mvpContent = file_get_contents('deutsch_course/index.html');
    
    // Извлекаем только внутренности body
    if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $mvpContent, $matches)) {
        echo $matches[1];
    } else {
        // Fallback если регулярка не сработала
        include 'deutsch_course/index.html';
    }
    ?>

</body>
</html>
