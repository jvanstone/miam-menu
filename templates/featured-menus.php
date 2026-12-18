<?php

/**
 * Featured / related menus markup, shared by the [get-menus] shortcode and the block.
 *
 * @var string    $title          Section heading.
 * @var WP_Query  $query          Menus to list.
 * @var array     $fallback_image Array with 'src' and 'alt' keys, used when a menu has no thumbnail.
 */

defined('ABSPATH') || exit;
?>
<section class="section--featured-menus">
    <h2><?php echo esc_html($title); ?></h2>
    <ul class="featured-menus">
    <?php while ($query->have_posts()) :
        $query->the_post();
        $menu_id = get_the_ID();
        $text = trim(wp_strip_all_tags((string) get_post_meta($menu_id, 'menu_description', true)));
        ?>
        <li class="featured-menus__menu">
            <a class="menu_link" href="<?php the_permalink(); ?>">
                <h3><?php the_title(); ?></h3>
                <div class="menu-image">
                <?php if (has_post_thumbnail()) : ?>
                    <?php the_post_thumbnail('medium'); ?>
                <?php else : ?>
                    <img src="<?php echo esc_url($fallback_image['src']); ?>" alt="<?php echo esc_attr($fallback_image['alt']); ?>">
                <?php endif; ?>
                </div>
                <div><?php echo esc_html(wp_html_excerpt($text, 100, '')); ?><span> <?php esc_html_e('...read more', 'miam-menu'); ?></span></div>
            </a>
        </li>
    <?php endwhile; ?>
    </ul>
</section>
