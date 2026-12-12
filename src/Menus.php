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
        $title = __('Menus', 'miam-menu');

        $args = [
            'post_type'      => 'menus',
            'post_status'    => 'publish',
            'posts_per_page' => 3,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];

        if ('yes' === $atts['featured']) {
            $args['meta_query'] = [['key' => 'featured_item', 'value' => '1']]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            $title = __('Featured Menus', 'miam-menu');
        }

        if (is_singular('menus')) {
            $args['post__not_in'] = [get_queried_object_id()];
            $terms = get_the_terms(get_queried_object_id(), 'menu_categories');

            if ($terms && !is_wp_error($terms)) {
                $slug = 'specials' === $terms[0]->slug ? 'main-menu' : $terms[0]->slug;
                $args['tax_query'] = [['taxonomy' => 'menu_categories', 'field' => 'slug', 'terms' => $slug]]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                $title = __('Related Menus', 'miam-menu');
            }
        }

        $query = new \WP_Query($args);
        if (!$query->have_posts()) {
            return '';
        }

        $this->enqueue_style();
        ob_start();
        ?>
        <section class="section--featured-menus">
            <h2><?php echo esc_html($title); ?></h2>
            <ul class="featured-menus">
            <?php while ($query->have_posts()) :
                $query->the_post();
                $id = get_the_ID();
                $text = trim(wp_strip_all_tags((string) get_post_meta($id, 'menu_description', true)));
                ?>
                <li class="featured-menus__menu">
                    <a class="menu_link" href="<?php the_permalink(); ?>">
                        <h3><?php the_title(); ?></h3>
                        <div class="menu-image">
                        <?php if (has_post_thumbnail()) : ?>
                            <?php the_post_thumbnail('medium'); ?>
                        <?php else : ?>
                            <img src="https://lisaskitchen.com/wp-content/uploads/2017/10/logo-ORIGINAL-copied-x1-jpg.jpg" alt="Lisa Shamai Cuisinière Logo">
                        <?php endif; ?>
                        </div>
                        <p><?php echo esc_html(wp_html_excerpt($text, 100, '…')); ?></p>
                        <?php foreach ($this->details($id) as $line) : ?>
                            <p class="menu-detail"><?php echo esc_html($line); ?></p>
                        <?php endforeach; ?>
                        <span class="menu-more"><?php esc_html_e('Read more', 'miam-menu'); ?></span>
                    </a>
                </li>
            <?php endwhile; ?>
            </ul>
        </section>
        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }

    private function details($id)
    {
        $get = fn ($key) => (string) get_post_meta($id, $key, true);
        $lines = [];
        $option = $get('price_options') ?: 'contact';
        $price = $get('price');

        if ('contact' === $option) {
            $lines[] = __('Contact us for pricing', 'miam-menu');
        } elseif ('' !== $price) {
            $line = '$' . $price;
            if ('person' === $option) {
                $line .= ' ' . __('per person', 'miam-menu');
            } elseif ('each' === $option) {
                $line .= ' ' . __('each', 'miam-menu');
            } elseif ($get('quote_for')) {
                $line .= ' ' . sprintf(__('serves %s guests', 'miam-menu'), $get('quote_for'));
            }
            $lines[] = $line;
        }

        if ($get('minimum_order')) {
            $lines[] = sprintf(__('Minimum order of %s is required', 'miam-menu'), $get('minimum_order'));
        }
        if ('1' === $get('comes_with_bread')) {
            $lines[] = __('Comes with bread', 'miam-menu');
        }
        if ('1' === $get('salad_options')) {
            $lines[] = __('1 salad', 'miam-menu');
        } elseif ('2' === $get('salad_options')) {
            $lines[] = __('2 salads', 'miam-menu');
        }

        return $lines;
    }

    private function enqueue_style()
    {
        wp_register_style('miam-menus', false, [], '1.0.0');
        wp_enqueue_style('miam-menus');
        wp_add_inline_style('miam-menus', ':where(.featured-menus){display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:var(--wp--style--block-gap,var(--wp--preset--spacing--40,2rem));list-style:none;padding:0}:where(.featured-menus .menu_link){display:block;text-decoration:none;color:inherit}:where(.featured-menus img){width:100%;aspect-ratio:4/3;object-fit:cover}:where(.featured-menus .menu-more){text-decoration:underline}');
    }
}
