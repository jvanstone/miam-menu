<?php

namespace MiamMenu;

defined('ABSPATH') || exit;

class Migration
{
    private const PAGE = 'miam-menu-migration';

    private const POST_IDS = [
        9557, 9560, 9975, 10432, 9954, 9955, 10438, 10434, 10437, 10435,
        10436, 11204, 10579, 11349, 9897, 11478, 10855, 11367, 10854, 10446,
        10675, 10412, 11022, 10577, 10237, 10238, 10239, 10240, 10241, 10581,
        10576, 10578, 10440, 10580, 9888, 11224, 9956, 10227, 10228, 10229,
        11290, 11410, 9977, 10425, 9899, 10551, 10439, 10552, 9976, 9903,
        10430, 10448, 10447, 10553, 10547, 9957, 10445,
    ];

    public function __construct()
    {
        add_action('admin_menu', [$this, 'register_page']);
        add_action('admin_post_miam_menu_migrate', [$this, 'handle_submission']);
    }

    public function register_page()
    {
        add_options_page(
            __('MiamMenu Migration', 'miam-menu'),
            __('MiamMenu Migration', 'miam-menu'),
            'manage_options',
            self::PAGE,
            [$this, 'render_page']
        );
    }

    public function render_page()
    {
        $report_key = $this->report_key();
        $report = get_transient($report_key);

        if (is_array($report)) {
            delete_transient($report_key);
        } else {
            $report = [];
        }

        $post_ids = isset($report['post_ids']) && is_string($report['post_ids'])
            ? $report['post_ids']
            : implode("\n", self::POST_IDS);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('MiamMenu Migration', 'miam-menu'); ?></h1>
            <p><?php esc_html_e('Convert legacy menu HTML into accessible section headings, repeatable Menu Item blocks, descriptions, and price paragraphs. Existing editor content is left untouched, and the original ACF fields are retained.', 'miam-menu'); ?></p>

            <?php if (!empty($report['results']) && is_array($report['results'])) : ?>
                <h2><?php esc_html_e('Migration report', 'miam-menu'); ?></h2>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Post ID', 'miam-menu'); ?></th>
                            <th><?php esc_html_e('Result', 'miam-menu'); ?></th>
                            <th><?php esc_html_e('Details', 'miam-menu'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['results'] as $result) : ?>
                            <tr>
                                <td><?php echo esc_html((string) $result['id']); ?></td>
                                <td><?php echo esc_html($result['status']); ?></td>
                                <td><?php echo esc_html($result['message']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="miam_menu_migrate">
                <?php wp_nonce_field('miam_menu_migration', 'miam_menu_migration_nonce'); ?>
                <p>
                    <label for="miam-menu-post-ids"><strong><?php esc_html_e('Post IDs', 'miam-menu'); ?></strong></label>
                </p>
                <textarea id="miam-menu-post-ids" name="post_ids" rows="12" class="large-text code"><?php echo esc_textarea($post_ids); ?></textarea>
                <p class="description"><?php esc_html_e('Enter IDs separated by commas, spaces, or new lines. The list is prefilled with the posts supplied for this migration.', 'miam-menu'); ?></p>
                <p>
                    <button class="button" type="submit" name="mode" value="preview"><?php esc_html_e('Preview', 'miam-menu'); ?></button>
                    <button class="button button-primary" type="submit" name="mode" value="migrate"><?php esc_html_e('Migrate eligible posts', 'miam-menu'); ?></button>
                </p>
            </form>
        </div>
        <?php
    }

    public function handle_submission()
    {
        check_admin_referer('miam_menu_migration', 'miam_menu_migration_nonce');

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to run this migration.', 'miam-menu'));
        }

        $raw_ids = isset($_POST['post_ids']) && is_string($_POST['post_ids'])
            ? sanitize_textarea_field(wp_unslash($_POST['post_ids']))
            : '';
        $mode = isset($_POST['mode']) && is_string($_POST['mode'])
            ? sanitize_key(wp_unslash($_POST['mode']))
            : '';

        if (!in_array($mode, ['preview', 'migrate'], true)) {
            wp_die(esc_html__('Invalid migration action.', 'miam-menu'));
        }

        $tokens = preg_split('/[\s,]+/', trim($raw_ids), -1, PREG_SPLIT_NO_EMPTY);
        $ids = [];
        $results = [];

        foreach ($tokens ?: [] as $token) {
            if (!ctype_digit($token) || 0 === absint($token)) {
                $results[] = [
                    'id'      => $token,
                    'status'  => __('Invalid ID', 'miam-menu'),
                    'message' => __('This value is not a valid post ID and was ignored.', 'miam-menu'),
                ];
                continue;
            }

            $ids[] = absint($token);
        }

        foreach (array_unique($ids) as $post_id) {
            $results[] = $this->process_post($post_id, 'migrate' === $mode);
        }

        if (empty($ids) && empty($results)) {
            $results[] = [
                'id'      => '',
                'status'  => __('No IDs supplied', 'miam-menu'),
                'message' => __('Enter at least one post ID.', 'miam-menu'),
            ];
        }

        set_transient(
            $this->report_key(),
            [
                'post_ids' => $raw_ids,
                'results'  => $results,
            ],
            5 * MINUTE_IN_SECONDS
        );

        wp_safe_redirect(admin_url('options-general.php?page=' . self::PAGE));
        exit;
    }

    private function process_post($post_id, $migrate)
    {
        $post = get_post($post_id);

        if (!$post) {
            return $this->result($post_id, 'Not found', __('No post exists with this ID.', 'miam-menu'));
        }

        if (!in_array($post->post_type, ['menus', 'menu'], true)) {
            return $this->result($post_id, 'Unsupported post type', __('Only menu and menus posts are included in this migration.', 'miam-menu'));
        }

        if (!current_user_can('edit_post', $post_id)) {
            return $this->result($post_id, 'No permission', __('You cannot edit this post.', 'miam-menu'));
        }

        if (has_blocks($post->post_content) || '' !== trim($post->post_content)) {
            return $this->result($post_id, 'Skipped', __('The post already has editor content; it was not changed.', 'miam-menu'));
        }

        if (!metadata_exists('post', $post_id, 'menu')) {
            return $this->result($post_id, 'No ACF menu data', __('The legacy menu field is not present.', 'miam-menu'));
        }

        $menu_html = get_post_meta($post_id, 'menu', true);

        if (!is_string($menu_html) || '' === trim($menu_html)) {
            return $this->result($post_id, 'Empty ACF menu data', __('The legacy menu field is empty.', 'miam-menu'));
        }

        $block_content = MenuContent::to_blocks($menu_html);

        if (is_wp_error($block_content)) {
            return $this->result($post_id, 'Error', $block_content->get_error_message());
        }

        if ('' === trim($block_content)) {
            return $this->result($post_id, 'No allowed HTML', __('The legacy menu field contains no supported HTML.', 'miam-menu'));
        }

        if (!$migrate) {
            return $this->result($post_id, 'Ready', __('Legacy menu data exists and no editor content will be overwritten.', 'miam-menu'));
        }

        $updated = wp_update_post(
            [
                'ID'           => $post_id,
                'post_content' => $block_content,
            ],
            true
        );

        if (is_wp_error($updated)) {
            return $this->result($post_id, 'Error', $updated->get_error_message());
        }

        if (0 === $updated) {
            return $this->result($post_id, 'Error', __('WordPress did not update the post.', 'miam-menu'));
        }

        return $this->result($post_id, 'Migrated', __('Menu content was converted to accessible Gutenberg blocks; legacy ACF values were retained.', 'miam-menu'));
    }

    private function result($post_id, $status, $message)
    {
        return [
            'id'      => $post_id,
            'status'  => $status,
            'message' => $message,
        ];
    }

    private function report_key()
    {
        return 'miam_menu_migration_report_' . get_current_user_id();
    }
}
