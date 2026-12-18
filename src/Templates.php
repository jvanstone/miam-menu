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
        add_filter('render_block_core/post-content', [$this, 'legacy_content_fallback'], 10, 3);
    }

    /**
     * Block templates render `core/post-content`, which is empty for menus that
     * have not been migrated. Mirror single-menu.php by falling back to the
     * legacy ACF `menu` field.
     */
    public function legacy_content_fallback($block_content, $parsed_block, $block)
    {
        if ('' !== trim((string) $block_content)) {
            return $block_content;
        }

        $post_id = isset($block->context['postId']) ? absint($block->context['postId']) : 0;
        $post = $post_id ? get_post($post_id) : null;

        if (
            !$post
            || !in_array($post->post_type, ['menus', 'menu'], true)
            || '' !== trim($post->post_content)
            || post_password_required($post)
        ) {
            return $block_content;
        }

        $legacy_html = MenuContent::legacy_html($post_id);

        if ('' === trim($legacy_html)) {
            return $block_content;
        }

        return '<div class="entry-content wp-block-post-content">' . $legacy_html . '</div>';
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

        Assets::enqueue_frontend_style();
    }

    public function enqueue_editor_assets()
    {
        // enqueue_block_assets also fires on the front end, which enqueue_assets() handles.
        if (!is_admin()) {
            return;
        }

        Assets::enqueue_frontend_style();
    }

    public function register_site_editor_template()
    {
        if (!function_exists('register_block_type')) {
            return;
        }

        $menu_item_block = register_block_type(
            __DIR__ . '/blocks/menu-item',
            [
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
            __DIR__ . '/blocks/menu-details',
            [
                'render_callback' => static function ($attributes, $content, $block) {
                    $post_id = isset($block->context['postId']) ? absint($block->context['postId']) : get_the_ID();

                    return '<div ' . get_block_wrapper_attributes() . '>' . MenuDetails::render($post_id) . '</div>';
                },
            ]
        );

        if (!$block_type) {
            $this->block_template_error = __('The MiamMenu details block could not be registered.', 'miam-menu');
            return;
        }

        $featured_block = register_block_type(
            __DIR__ . '/blocks/featured-menus',
            [
                'render_callback' => static function ($attributes) {
                    $html = Menus::render([
                        'featured' => !empty($attributes['featured']),
                        'count'    => $attributes['count'] ?? 3,
                        'title'    => $attributes['title'] ?? '',
                    ]);

                    if ('' === $html) {
                        return '';
                    }

                    return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
                },
            ]
        );

        if (!$featured_block) {
            $this->block_template_error = __('The MiamMenu featured menus block could not be registered.', 'miam-menu');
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

        // Same strings as templates/single-menu.php, so one translation covers both.
        $content = strtr($content, [
            '{{disclaimer_prices_change}}' => esc_html__('*all prices are subject to change without notice', 'miam-menu'),
            '{{disclaimer_taxes}}'         => esc_html__('**all prices subject to taxes', 'miam-menu'),
        ]);

        foreach (['menus' => 'single-menus', 'menu' => 'single-menu'] as $post_type => $template_slug) {
            // 'menu' is a legacy post type some sites use; skip it when it isn't registered.
            if (!post_type_exists($post_type)) {
                continue;
            }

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
