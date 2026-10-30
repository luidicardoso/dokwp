<?php
define('DB_NAME', getenv('DB_NAME'));
define('DB_USER', getenv('DB_USER'));
define('DB_PASSWORD', getenv('DB_PASSWORD'));
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');

// Prefixo das tabelas: variável WP_TABLE_PREFIX > detectado no banco (reavaliado a cada 60s) > wp_
$table_prefix = getenv('WP_TABLE_PREFIX');
if (!$table_prefix) {
    $prefix_file = '/var/www/html/.table_prefix';
    if (is_readable($prefix_file) && (time() - filemtime($prefix_file)) < 60) {
        $table_prefix = trim((string) file_get_contents($prefix_file));
    }
    if (!$table_prefix) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $db = @new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
        if (!$db->connect_errno) {
            $found = [];
            $res = $db->query("SHOW TABLES LIKE '%\\_usermeta'");
            while ($res && ($row = $res->fetch_row())) {
                $p = substr($row[0], 0, -strlen('usermeta'));
                if (preg_match('/^[A-Za-z0-9_]+$/', $p)) {
                    $found[] = $p;
                }
            }
            $db->close();
            if ($found) {
                $others = array_values(array_diff($found, ['wp_']));
                $table_prefix = $others[0] ?? $found[0];
                @file_put_contents($prefix_file, $table_prefix);
            }
        }
        if (!$table_prefix && is_readable($prefix_file)) {
            $table_prefix = trim((string) file_get_contents($prefix_file));
        }
        if (!$table_prefix) {
            $table_prefix = 'wp_';
        }
    }
}

// Chaves de segurança derivadas de uma semente
$seed = getenv('WP_SALT_SEED') ?: getenv('DB_PASSWORD');
foreach (['AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY',
          'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'] as $k) {
    define($k, hash('sha512', $seed . $k));
}

// Atrás do proxy (Traefik/Cloudflare): reconhecer HTTPS
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

// Redis Object Cache
define('WP_REDIS_HOST', getenv('WP_REDIS_HOST') ?: 'redis');

define('WP_CACHE', true);
define('FS_METHOD', 'direct');
define('WP_DEBUG', filter_var(getenv('WP_DEBUG'), FILTER_VALIDATE_BOOLEAN));
define('WP_DEBUG_DISPLAY', filter_var(getenv('WP_DEBUG'), FILTER_VALIDATE_BOOLEAN));

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/html/');
}
require_once ABSPATH . 'wp-settings.php';
