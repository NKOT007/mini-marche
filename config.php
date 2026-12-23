<?php
// Sur l'hébergeur ou en local : créer config.local.php (jamais envoyé sur GitHub)
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
defined('DB_DRIVER') || define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql');
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_NAME') || define('DB_NAME', 'mini_marche');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');
// Mot de passe de l'administration. Vide = administration désactivée.
defined('ADMIN_PASS') || define('ADMIN_PASS', getenv('ADMIN_PASS') ?: '');
