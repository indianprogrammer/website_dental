<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_strict_mode' => true,
]);

define('BASE_PATH', dirname(__DIR__));
define('DATA_PATH', BASE_PATH . '/data');
define('UPLOAD_PATH', BASE_PATH . '/public/uploads');

$config = require BASE_PATH . '/src/config.php';

require BASE_PATH . '/src/helpers.php';
require BASE_PATH . '/src/Database.php';
require BASE_PATH . '/src/Router.php';
require BASE_PATH . '/src/Csrf.php';
require BASE_PATH . '/src/Auth.php';
require BASE_PATH . '/src/View.php';
require BASE_PATH . '/src/Cache.php';
require BASE_PATH . '/src/Seo.php';

Database::init($config['db_path']);
Cache::init(BASE_PATH . '/data/cache');

return $config;
