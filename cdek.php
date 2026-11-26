<?php
/**
 * Plugin Name: CDEKDelivery
 * Plugin URI: https://www.cdek.ru/ru/integration/modules/33
 * Description: CDEK delivery integration for WooCommerce
 * Version: dev
 * Requires at least: 6.6
 * Text Domain: cdekdelivery
 * Domain Path: /lang
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: CDEKIT
 * Author URI: https://cdek.ru
 * WC requires at least: 6.9
 * WC tested up to: 11.3
 * License: GPLv3
 */

defined('ABSPATH') or exit;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

if (!class_exists(\Cdek\Loader::class)) {
    add_action(
        'admin_notices',
        static function () {
            if (!current_user_can('activate_plugins')) {
                return;
            }

            echo '<div class="notice notice-error"><p>' .
                 esc_html__(
                     'CDEKDelivery not fully installed! Please install with Composer or download full release archive.',
                     'cdekdelivery',
                 ) .
                 '</p></div>';
        },
    );

    return;
}

\Cdek\Loader::new()(__FILE__);
