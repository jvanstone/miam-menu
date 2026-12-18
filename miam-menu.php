<?php

/**
 * Plugin Name: MiamMenu
 * Description: MiamMenu – Simple Food Menu
 * Version:     1.0.0
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/vendor/autoload.php';

require __DIR__ . '/src/menu-block.php';

add_action('plugins_loaded', function () {
    new \MiamMenu\Assets();
    new \MiamMenu\Menus();
    new \MiamMenu\Register();
    new \MiamMenu\Migration();
    new \MiamMenu\Templates();
});
