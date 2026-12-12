<?php

namespace MiamMenu;

defined('ABSPATH') || exit;

class MenuDetails
{
    public static function render($menu_id)
    {
        $menu_id = absint($menu_id);

        if (!$menu_id) {
            return '';
        }

        $menu_description = get_post_meta($menu_id, 'menu_description', true);
        $salad_options = (int) get_post_meta($menu_id, 'salad_options', true);
        $comes_with_bread = '1' === (string) get_post_meta($menu_id, 'comes_with_bread', true);
        $price = (string) get_post_meta($menu_id, 'price', true);
        $price_options = (string) get_post_meta($menu_id, 'price_options', true);
        $quote_for = get_post_meta($menu_id, 'quote_for', true);
        $minimum_order = get_post_meta($menu_id, 'minimum_order', true);
        $contact_url = apply_filters('miam_menu_contact_url', home_url('/contact-us/#request-form'));
        $salads_url = apply_filters('miam_menu_salads_url', home_url('/menu-items/salads/fabulous-salads/'));

        ob_start();
        ?>
        <p class="details__description"><?php echo esc_html($menu_description); ?></p>

        <?php if (1 === $salad_options || 2 === $salad_options) : ?>
            <div class="details__salad">
                <p>
                    <?php if (2 === $salad_options) : ?>
                        <?php esc_html_e('comes with your choice of any two salads from our', 'miam-menu'); ?>
                    <?php else : ?>
                        <?php esc_html_e('comes with your choice of one salad from our', 'miam-menu'); ?>
                    <?php endif; ?>
                    <a href="<?php echo esc_url($salads_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('fabulous salads menu', 'miam-menu'); ?></a>.
                </p>
            </div>
        <?php endif; ?>

        <?php if ($comes_with_bread) : ?>
            <div class="details__bread">
                <p><?php esc_html_e('served with fresh rolls, fine crispy breads and butter.', 'miam-menu'); ?></p>
            </div>
        <?php endif; ?>

        <div class="details__quote">
            <?php if ($price) : ?>
                <?php if ($quote_for) : ?>
                    <p>$<?php echo esc_html($price); ?> ~ quoted for <?php echo esc_html((string) $quote_for); ?> guests</p>
                <?php elseif ('person' === $price_options) : ?>
                    <p>$<?php echo esc_html($price); ?> per person</p>
                <?php elseif ('each' === $price_options) : ?>
                    <p>$<?php echo esc_html($price); ?> each</p>
                <?php endif; ?>
            <?php else : ?>
                <a class="wp-element-button" href="<?php echo esc_url($contact_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Contact us for a quote', 'miam-menu'); ?></a>
            <?php endif; ?>
        </div>

        <div class="details__minimum">
            <?php if ($minimum_order) : ?>
                <p>
                    <?php
                    printf(
                        /* translators: %s is the minimum order amount. */
                        esc_html__('a minimum order of %s is required', 'miam-menu'),
                        esc_html((string) $minimum_order)
                    );
                ?>
                </p>
            <?php endif; ?>
        </div>
        <?php

        return (string) ob_get_clean();
    }
}
