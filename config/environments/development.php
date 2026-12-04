<?php

use Roots\WPConfig\Config;
use function Env\env;

Config::define('SAVEQUERIES', true);
Config::define('WP_DEBUG', true);
$debug_log = env('WP_DEBUG_LOG') ?? true;
if ($debug_log === true) {
    $debug_log = dirname(__DIR__, 2) . '/storage/logs/wordpress.log';
}
Config::define('WP_DEBUG_LOG', $debug_log);
Config::define('WP_DISABLE_FATAL_ERROR_HANDLER', true);
Config::define('SCRIPT_DEBUG', true);
Config::define('DISALLOW_INDEXING', true);
Config::define('DISALLOW_FILE_MODS', false);

/* Local Docker/WSL: allow WordPress to write directly */
Config::define('FS_METHOD', 'direct');
Config::define('FS_CHMOD_DIR', 02775);
Config::define('FS_CHMOD_FILE', 0664);
