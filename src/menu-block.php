<?php

defined('ABSPATH') || exit;

add_filter('register_post_type_args', function ($args, $post_type) {
    if ('menus' === $post_type) {
        $args['show_in_rest'] = true;
    }
    return $args;
}, 10, 2);

add_action('init', function () {
    // "custom-fields" est requis pour enregistrer les meta via l'API REST.
    add_post_type_support('menus', array( 'editor', 'custom-fields', 'revisions' ));

    $keys = array( 'menu_description', 'price_options', 'price', 'quote_for', 'minimum_order', 'comes_with_bread', 'salad_options', 'featured_item' );
    foreach ($keys as $key) {
        register_post_meta('menus', $key, array(
            'type'          => 'string',
            'single'        => true,
            'show_in_rest'  => true,
            'revisions_enabled' => true,
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ));
    }

    $type = get_post_type_object('menus');
    if ($type) {
        $type->template = array(
            array( 'core/heading', array( 'level' => 2, 'placeholder' => 'Menu section' ) ),
            array( 'miam-menu/menu-item', array() ),
        );
    }
}, 20);

add_action('enqueue_block_editor_assets', function () {
    $screen = get_current_screen();
    if (! $screen || 'menus' !== $screen->post_type) {
        return;
    }

    $root  = dirname(__DIR__);
    $asset = require $root . '/build/menu-options/index.asset.php';

    wp_enqueue_style(
        'miam-menu-editor',
        plugins_url('assets/css/menu-editor.css', $root . '/miam-menu.php'),
        [],
        '1.0.0'
    );

    wp_enqueue_script(
        'miam-menu-options',
        plugins_url('build/menu-options/index.js', $root . '/miam-menu.php'),
        $asset['dependencies'],
        $asset['version'],
        true
    );
});
