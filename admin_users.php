<?php
// Legacy redirect: вся админ-функциональность переехала в /admin/
header('Location: /admin/users.php', true, 301);
exit;
