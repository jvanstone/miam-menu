<?php

/**
 * Plugin Name: MiamMenu
 * Description: MiamMenu – Simple Food Menu
 * Version:     1.0.0
 */

defined('ABSPATH') || exit;

// Standalone install (cloned/zipped) ships its own vendor/. When installed via
// Composer into a site, the root project's autoloader already covers MiamMenu\.
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require __DIR__ . '/src/menu-block.php';

add_action('plugins_loaded', function () {
    new \MiamMenu\Assets();
    new \MiamMenu\Menus();
    new \MiamMenu\Register();
    new \MiamMenu\Migration();
    new \MiamMenu\Templates();
});
