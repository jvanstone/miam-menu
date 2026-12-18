<?php

namespace MiamMenu;

defined('ABSPATH') || exit;

class Menus
{
    public function __construct()
    {
        add_shortcode('get-menus', [$this, 'create_feature_menu']);
    }

    /** [get-menus] ou [get-menus featured="yes"] */
    public function create_feature_menu($atts)
    {
        $atts = shortcode_atts(['featured' => 'no'], $atts, 'get-menus');

        return self::render(['featured' => 'yes' === $atts['featured']]);
    }

    /**
     * Render the featured / related menus section.
     *
     * Shared by the shortcode and the block so both output the same markup.
     *
     * @param array $args {
     *     @type bool   $featured Only menus flagged as featured. Default false.
     *     @type int    $count    Number of menus to list. Default 3.
     *     @type string $title    Heading override. Empty uses the automatic heading.
     * }
     */
    public static function render(array $args = [])
    {
        $args = wp_parse_args($args, [
            'featured' => false,
            'count'    => 3,
            'title'    => '',
        ]);

        $title = __('Menus', 'miam-menu');

        $query_args = [
            'post_type'      => 'menus',
            'post_status'    => 'publish',
            'posts_per_page' => max(1, absint($args['count'])),
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];

        if ($args['featured']) {
            $query_args['meta_query'] = [['key' => 'featured_item', 'value' => '1']]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            $title = __('Featured Menus', 'miam-menu');
        }

        if (is_singular('menus')) {
            $query_args['post__not_in'] = [get_queried_object_id()];
            $terms = get_the_terms(get_queried_object_id(), 'menu_categories');

            if ($terms && !is_wp_error($terms)) {
                $slug = 'specials' === $terms[0]->slug ? 'main-menu' : $terms[0]->slug;
                $query_args['tax_query'] = [['taxonomy' => 'menu_categories', 'field' => 'slug', 'terms' => $slug]]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                $title = __('Related Menus', 'miam-menu');
            }
        }

        if ('' !== trim((string) $args['title'])) {
            $title = (string) $args['title'];
        }

        $query = new \WP_Query($query_args);
        if (!$query->have_posts()) {
            return '';
        }

        /**
         * Image shown for menus without a featured image.
         *
         * @param array $image Array with 'src' and 'alt' keys.
         */
        $fallback_image = apply_filters('miam_menu_fallback_image', [
            'src' => 'https://lisaskitchen.com/wp-content/uploads/2017/10/logo-ORIGINAL-copied-x1-jpg.jpg',
            'alt' => 'Lisa Shamai Cuisinière Logo',
        ]);

        Assets::enqueue_frontend_style();

        ob_start();
        include dirname(__DIR__) . '/templates/featured-menus.php';
        wp_reset_postdata();

        return (string) ob_get_clean();
    }
}
