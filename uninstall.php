<?php
defined('WP_UNINSTALL_PLUGIN') or exit;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

if (!class_exists(\Cdek\Uninstaller::class)) {
    return;
}

\Cdek\Uninstaller::new()();
