<?php

namespace MiamMenu;

defined('ABSPATH') || exit;

class Templates
{
    private string $block_template_error = '';

    private array $registered_block_templates = [];

    public function __construct()
    {
        add_filter('template_include', [$this, 'template_include'], 99);
        add_filter('pre_get_block_templates', [$this, 'prefer_plugin_template'], 99, 3);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('enqueue_block_assets', [$this, 'enqueue_editor_assets']);
        add_action('init', [$this, 'register_site_editor_template'], 20);
        add_action('admin_notices', [$this, 'show_block_template_error']);
    }

    public function prefer_plugin_template($templates, $query, $template_type)
    {
        if (
            'wp_template' !== $template_type
            || !is_singular(['menus', 'menu'])
            || empty($query['slug__in'])
        ) {
            return $templates;
        }

        $post_type = $this->get_queried_post_type();

        if (!in_array($post_type, ['menus', 'menu'], true)) {
            return $templates;
        }

        $template_slug = 'menus' === $post_type ? 'single-menus' : 'single-menu';

        if (!in_array($template_slug, $query['slug__in'], true)) {
            return $templates;
        }

        $plugin_template = $this->registered_block_templates[$template_slug] ?? null;

        if (!$plugin_template) {
            return $templates;
        }

        return [$plugin_template];
    }

    public function template_include($template)
    {
        if (!is_singular(['menus', 'menu'])) {
            return $template;
        }

        if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- This read-only preview is restricted to administrators.
            $preview_template = isset($_GET['miam-menu-template']) && is_string($_GET['miam-menu-template'])
                ? sanitize_key(wp_unslash($_GET['miam-menu-template']))
                : '';
            // phpcs:enable WordPress.Security.NonceVerification.Recommended

            if ('php' === $preview_template && current_user_can('manage_options')) {
                $plugin_template = dirname(__DIR__) . '/templates/single-menu.php';

                nocache_headers();

                return is_readable($plugin_template) ? $plugin_template : $template;
            }

            return $template;
        }

        $post_type = $this->get_queried_post_type();
        $theme_template = 'menus' === $post_type
            ? locate_template('single-menus.php', false, false)
            : '';

        if ($theme_template) {
            return $theme_template;
        }

        $plugin_template = dirname(__DIR__) . '/templates/single-menu.php';

        return is_readable($plugin_template) ? $plugin_template : $template;
    }

    private function get_queried_post_type()
    {
        $queried_object = get_queried_object();

        return $queried_object instanceof \WP_Post ? $queried_object->post_type : '';
    }

    public function enqueue_assets()
    {
        if (!is_singular(['menus', 'menu'])) {
            return;
        }

        $this->enqueue_menu_styles();
    }

    public function enqueue_editor_assets()
    {
        if (!is_admin()) {
            return;
        }

        $screen = get_current_screen();

        if (!$screen || 'site-editor' !== $screen->id) {
            return;
        }

        $this->enqueue_menu_styles();
    }

    private function enqueue_menu_styles()
    {
        wp_enqueue_style(
            'miam-menu-single',
            plugins_url('assets/css/menu.css', dirname(__DIR__) . '/miam-menu.php'),
            [],
            '1.0.0'
        );
    }

    public function register_site_editor_template()
    {
        if (!function_exists('register_block_type')) {
            return;
        }

        $menu_item_block = register_block_type(
            'miam-menu/menu-item',
            [
                'api_version'     => 3,
                'title'           => __('Menu item', 'miam-menu'),
                'category'        => 'widgets',
                'supports'        => [
                    'html'      => false,
                    'reusable'  => false,
                ],
                'render_callback' => static function ($attributes, $content) {
                    return '<div ' . get_block_wrapper_attributes(['class' => 'menu-item']) . '>' . wp_kses_post((string) $content) . '</div>';
                },
            ]
        );

        if (!$menu_item_block) {
            $this->block_template_error = __('The MiamMenu item block could not be registered.', 'miam-menu');
            return;
        }

        $block_type = register_block_type(
            'miam-menu/menu-details',
            [
                'api_version'     => 3,
                'title'           => __('Menu details', 'miam-menu'),
                'category'        => 'widgets',
                'supports'        => [
                    'inserter' => false,
                    'html'     => false,
                ],
                'render_callback' => static function () {
                    return MenuDetails::render(get_the_ID());
                },
            ]
        );

        if (!$block_type) {
            $this->block_template_error = __('The MiamMenu details block could not be registered.', 'miam-menu');
            return;
        }

        if (!function_exists('wp_is_block_theme') || !wp_is_block_theme()) {
            return;
        }

        if (!function_exists('register_block_template')) {
            $this->block_template_error = __('The MiamMenu block template requires WordPress 6.7 or newer.', 'miam-menu');
            return;
        }

        $template_path = dirname(__DIR__) . '/templates/single-menu.html';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a trusted, bundled template file.
        $content = is_readable($template_path) ? file_get_contents($template_path) : false;

        if (false === $content) {
            $this->block_template_error = __('The MiamMenu block template file could not be read.', 'miam-menu');
            return;
        }

        foreach (['menus' => 'single-menus', 'menu' => 'single-menu'] as $post_type => $template_slug) {
            $registered = register_block_template(
                'miam-menu//' . $template_slug,
                [
                    'title'       => __('MiamMenu Single Menu', 'miam-menu'),
                    'description' => __('The default single-menu layout using this theme’s header and footer.', 'miam-menu'),
                    'post_types'  => [$post_type],
                    'content'     => $content,
                    'plugin'      => 'miam-menu',
                ]
            );

            if (is_wp_error($registered)) {
                $this->block_template_error = $registered->get_error_message();
                return;
            }

            $this->registered_block_templates[$template_slug] = $registered;
        }
    }

    public function show_block_template_error()
    {
        if ('' === $this->block_template_error || !current_user_can('manage_options')) {
            return;
        }

        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html($this->block_template_error)
        );
    }
}
