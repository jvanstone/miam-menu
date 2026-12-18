<?php

defined('ABSPATH') || exit;

$is_block_theme = function_exists('wp_is_block_theme') && wp_is_block_theme();

if ($is_block_theme) :
    ?>
    <!doctype html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <?php wp_head(); ?>
    </head>
    <body <?php body_class(); ?>>
    <?php wp_body_open(); ?>
    <a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e('Skip to content', 'miam-menu'); ?></a>
    <div class="wp-site-blocks">
        <?php block_template_part('header'); ?>
<?php else : ?>
    <?php get_header(); ?>
<?php endif; ?>

<main id="primary" class="site-main miam-menu-main">
    <?php while (have_posts()) : ?>
        <?php
        the_post();

        $menu_id = get_the_ID();
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class('single-menu'); ?>>
            <header class="single-menu__header">
                <div class="details">
                    <h1><?php the_title(); ?></h1>
                    <?php echo wp_kses_post(\MiamMenu\MenuDetails::render($menu_id)); ?>
                </div>

                <div class="details__image">
                    <?php if (has_post_thumbnail()) : ?>
                        <?php the_post_thumbnail('large', ['class' => 'alignleft']); ?>
                    <?php endif; ?>
                </div>
            </header>

            <div class="single-menu__menu">
                <?php if ('' !== trim(get_the_content())) : ?>
                    <?php the_content(); ?>
                <?php else : ?>
                    <?php echo \MiamMenu\MenuContent::legacy_html($menu_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses in MenuContent::sanitize().?>
                <?php endif; ?>

                <div class="single-menu__disclaimer">
                    <p><?php esc_html_e('*all prices are subject to change without notice', 'miam-menu'); ?></p>
                    <p><?php esc_html_e('**all prices subject to taxes', 'miam-menu'); ?></p>
                </div>
            </div>
        </article>
    <?php endwhile; ?>

    <?php echo do_shortcode('[get-menus]'); ?>
</main>

<?php if ($is_block_theme) : ?>
        <?php block_template_part('footer'); ?>
    </div>
    <?php wp_footer(); ?>
    </body>
    </html>
<?php else : ?>
    <?php get_footer(); ?>
<?php endif; ?>
