<?php

namespace MiamMenu;

defined('ABSPATH') || exit;

/**
 * Single registration point for the plugin stylesheets.
 *
 * Everything (shortcode, templates, blocks, editor) uses these handles so the
 * front end and the editor always load the same compiled CSS.
 */
class Assets
{
    public const FRONTEND_HANDLE = 'miam-menu-frontend';

    public const EDITOR_HANDLE = 'miam-menu-editor';

    /** Editor script handle => build/ subfolder holding index.js and index.asset.php. */
    private const EDITOR_SCRIPTS = [
        'miam-menu-featured-menus-editor' => 'featured-menus',
        'miam-menu-details-editor'        => 'menu-details',
    ];

    public function __construct()
    {
        // Priority 10 so the handles exist before blocks register at priority 20.
        add_action('init', [$this, 'register_styles'], 10);
        add_action('init', [$this, 'register_scripts'], 10);
    }

    public function register_scripts()
    {
        foreach (self::EDITOR_SCRIPTS as $handle => $folder) {
            $asset_path = dirname(__DIR__) . '/build/' . $folder . '/index.asset.php';

            if (!is_readable($asset_path)) {
                continue;
            }

            $asset = require $asset_path;

            wp_register_script(
                $handle,
                self::url('build/' . $folder . '/index.js'),
                $asset['dependencies'],
                $asset['version'],
                true
            );
        }
    }

    public function register_styles()
    {
        wp_register_style(
            self::FRONTEND_HANDLE,
            self::url('assets/css/frontend.css'),
            [],
            self::version('assets/css/frontend.css')
        );

        wp_register_style(
            self::EDITOR_HANDLE,
            self::url('assets/css/menu-editor.css'),
            [self::FRONTEND_HANDLE],
            self::version('assets/css/menu-editor.css')
        );
    }

    public static function enqueue_frontend_style()
    {
        wp_enqueue_style(self::FRONTEND_HANDLE);
    }

    public static function enqueue_editor_style()
    {
        wp_enqueue_style(self::EDITOR_HANDLE);
    }

    private static function url($relative_path)
    {
        return plugins_url($relative_path, dirname(__DIR__) . '/miam-menu.php');
    }

    private static function version($relative_path)
    {
        $path = dirname(__DIR__) . '/' . $relative_path;
        $mtime = is_readable($path) ? filemtime($path) : false;

        return false === $mtime ? '1.0.0' : (string) $mtime;
    }
}
