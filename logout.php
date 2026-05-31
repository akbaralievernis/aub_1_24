<?php
declare(strict_types=1);

require_once 'bootstrap.php';

auth_logout();

flash_set('success', 'Вы успешно вышли из аккаунта.');
redirect('login.php');
