<?php

namespace MiamMenu;

defined('ABSPATH') || exit;

class MenuContent
{
    private const ALLOWED_TAGS = [
        'br'      => [],
        'em'      => [],
        'strong'  => [],
        'h1'      => ['id' => true, 'class' => true],
        'h2'      => ['id' => true],
        'h3'      => ['id' => true, 'class' => true],
        'h4'      => [],
        'p'       => ['class' => true],
        'span'    => ['class' => true],
        'a'       => ['class' => true, 'href' => true],
        'ul'      => ['class' => true],
        'li'      => ['class' => true],
        'hr'      => [],
        'div'     => ['class' => true],
        'img'     => ['class' => true, 'src' => true, 'alt' => true, 'srcset' => true],
        'article' => ['class' => true],
    ];

    public static function allowed_tags()
    {
        return self::ALLOWED_TAGS;
    }

    public static function sanitize($html)
    {
        return wp_kses((string) $html, self::allowed_tags());
    }

    /** Sanitized HTML of the legacy ACF `menu` field, or '' when empty. */
    public static function legacy_html($post_id)
    {
        return self::sanitize((string) get_post_meta($post_id, 'menu', true));
    }

    public static function to_blocks($html)
    {
        if (!class_exists(\DOMDocument::class) || !function_exists('serialize_block')) {
            return new \WP_Error(
                'miam_menu_html_parser_unavailable',
                __('The server is missing the HTML tools needed to convert legacy menus.', 'miam-menu')
            );
        }

        $html = self::sanitize($html);

        if ('' === trim($html)) {
            return '';
        }

        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous_errors = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="miam-menu-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous_errors);

        if (!$loaded) {
            return new \WP_Error(
                'miam_menu_html_parse_failed',
                __('The legacy menu HTML could not be parsed.', 'miam-menu')
            );
        }

        $root = $document->getElementsByTagName('div')->item(0);

        if (!$root) {
            return new \WP_Error(
                'miam_menu_html_root_missing',
                __('The legacy menu HTML could not be read.', 'miam-menu')
            );
        }

        $blocks = [];
        $menu_item_blocks = null;

        foreach ($root->childNodes as $node) {
            if ($node instanceof \DOMText && '' === trim($node->textContent)) {
                continue;
            }

            $tag = strtolower($node->nodeName);
            $inner_html = self::inner_html($document, $node);

            if ('h1' === $tag || 'h2' === $tag) {
                self::flush_menu_item($blocks, $menu_item_blocks);
                $blocks[] = self::heading_block(2, $node, $inner_html);
                continue;
            }

            if ('h3' === $tag) {
                self::flush_menu_item($blocks, $menu_item_blocks);
                $menu_item_blocks = [self::heading_block(3, $node, $inner_html)];
                continue;
            }

            if ('h4' === $tag) {
                $price_block = self::paragraph_block($inner_html, 'menu-item__price');
                if (null === $menu_item_blocks) {
                    $blocks[] = $price_block;
                } else {
                    $menu_item_blocks[] = $price_block;
                }
                continue;
            }

            if ('p' === $tag) {
                $text = trim($node->textContent);
                $is_section_note = preg_match('/^all\b/i', $text) && false !== stripos($text, 'minimum order');

                if ($is_section_note) {
                    self::flush_menu_item($blocks, $menu_item_blocks);
                    $blocks[] = self::paragraph_block($inner_html, 'menu-section__note');
                    continue;
                }

                $paragraph = self::paragraph_block(
                    $inner_html,
                    null === $menu_item_blocks ? '' : 'menu-item__description'
                );
                if (null === $menu_item_blocks) {
                    $blocks[] = $paragraph;
                } else {
                    $menu_item_blocks[] = $paragraph;
                }
                continue;
            }

            $html_block = self::html_block($document->saveHTML($node));
            if (null === $menu_item_blocks) {
                $blocks[] = $html_block;
            } else {
                $menu_item_blocks[] = $html_block;
            }
        }

        self::flush_menu_item($blocks, $menu_item_blocks);

        return implode('', array_map('\serialize_block', $blocks));
    }

    private static function inner_html($document, $node)
    {
        $html = '';

        foreach ($node->childNodes as $child) {
            $html .= $document->saveHTML($child);
        }

        return $html;
    }

    private static function heading_block($level, $node, $inner_html)
    {
        $tag = 'h' . $level;
        $attributes = ['level' => $level];
        $id_attribute = '';
        $class_attribute = 'wp-block-heading';

        if ($node instanceof \DOMElement) {
            $anchor = $node->getAttribute('id');
            $class_name = trim($node->getAttribute('class'));
            $class_names = array_filter(
                explode(' ', $class_name),
                static fn ($class) => '' !== $class && 'wp-block-heading' !== $class
            );
            $class_name = implode(' ', $class_names);

            if ('' !== $anchor) {
                $attributes['anchor'] = sanitize_title($anchor);
                $id_attribute = ' id="' . esc_attr($attributes['anchor']) . '"';
            }

            if ('' !== $class_name) {
                $attributes['className'] = $class_name;
                $class_attribute .= ' ' . $class_name;
            }
        }

        $html = '<' . $tag . ' class="' . esc_attr($class_attribute) . '"' . $id_attribute . '>' . $inner_html . '</' . $tag . '>';

        return self::block('core/heading', $attributes, $html);
    }

    private static function paragraph_block($inner_html, $class_name)
    {
        $attributes = [];
        $class_attribute = 'wp-block-paragraph';

        if ('' !== $class_name) {
            $attributes['className'] = $class_name;
            $class_attribute .= ' ' . $class_name;
        }

        $html = '<p class="' . esc_attr($class_attribute) . '">' . $inner_html . '</p>';

        return self::block('core/paragraph', $attributes, $html);
    }

    private static function html_block($html)
    {
        $html = (string) $html;

        return self::block('core/html', [], $html);
    }

    private static function block($name, $attributes, $html)
    {
        return [
            'blockName'    => $name,
            'attrs'        => $attributes,
            'innerBlocks'  => [],
            'innerHTML'    => $html,
            'innerContent' => [$html],
        ];
    }

    private static function flush_menu_item(&$blocks, &$menu_item_blocks)
    {
        if (null === $menu_item_blocks) {
            return;
        }

        $blocks[] = [
            'blockName'    => 'miam-menu/menu-item',
            'attrs'        => [],
            'innerBlocks'  => $menu_item_blocks,
            'innerHTML'    => '',
            'innerContent' => array_fill(0, count($menu_item_blocks), null),
        ];

        $menu_item_blocks = null;
    }
}
