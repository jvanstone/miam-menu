<?php

namespace MiamMenu;

defined('ABSPATH') || exit;

class Register
{
    public function __construct()
    {
        add_action('init', [$this,'miam_register_cpts_menus']);
        add_action('init', [$this, 'miam_custom_taxonmoy']);
        add_action('acf/include_fields', [$this,'miam_register_ACF']);
    }


    public function miam_register_cpts_menus()
    {

        /**
    	 * Post Type: Menus.
    	 */
        $labels = [
            "name" => esc_html__("Menus", "miam-menu"),
            "singular_name" => esc_html__("Menu", "miam-menu"),
            "menu_name" => esc_html__("My Menus", "miam-menu"),
            "all_items" => esc_html__("All Menus", "miam-menu"),
            "add_new" => esc_html__("Add new", "miam-menu"),
            "add_new_item" => esc_html__("Add new Menu", "miam-menu"),
            "edit_item" => esc_html__("Edit Menu", "miam-menu"),
            "new_item" => esc_html__("New Menu", "miam-menu"),
            "view_item" => esc_html__("View Menu", "miam-menu"),
            "view_items" => esc_html__("View Menus", "miam-menu"),
            "search_items" => esc_html__("Search Menus", "miam-menu"),
            "not_found" => esc_html__("No Menus found", "miam-menu"),
            "not_found_in_trash" => esc_html__("No Menus found in trash", "miam-menu"),
            "parent" => esc_html__("Parent Menu:", "miam-menu"),
            "featured_image" => esc_html__("Featured image for this Menu", "miam-menu"),
            "set_featured_image" => esc_html__("Set featured image for this Menu", "miam-menu"),
            "remove_featured_image" => esc_html__("Remove featured image for this Menu", "miam-menu"),
            "use_featured_image" => esc_html__("Use as featured image for this Menu", "miam-menu"),
            "archives" => esc_html__("Menu archives", "miam-menu"),
            "insert_into_item" => esc_html__("Insert into Menu", "miam-menu"),
            "uploaded_to_this_item" => esc_html__("Upload to this Menu", "miam-menu"),
            "filter_items_list" => esc_html__("Filter Menus list", "miam-menu"),
            "items_list_navigation" => esc_html__("Menus list navigation", "miam-menu"),
            "items_list" => esc_html__("Menus list", "miam-menu"),
            "attributes" => esc_html__("Menus attributes", "miam-menu"),
            "name_admin_bar" => esc_html__("Menu", "miam-menu"),
            "item_published" => esc_html__("Menu published", "miam-menu"),
            "item_published_privately" => esc_html__("Menu published privately.", "miam-menu"),
            "item_reverted_to_draft" => esc_html__("Menu reverted to draft.", "miam-menu"),
            "item_scheduled" => esc_html__("Menu scheduled", "miam-menu"),
            "item_updated" => esc_html__("Menu updated.", "miam-menu"),
            "parent_item_colon" => esc_html__("Parent Menu:", "miam-menu"),
        ];

        $args = [
            "label" => esc_html__("Menus", "miam-menu"),
            "labels" => $labels,
            "description" => "",
            "public" => true,
            "publicly_queryable" => true,
            "show_ui" => true,
            "show_in_rest" => true,
            "rest_base" => "",
            "rest_controller_class" => "WP_REST_Posts_Controller",
            "rest_namespace" => "wp/v2",
            "has_archive" => true,
            "show_in_menu" => true,
            "show_in_nav_menus" => true,
            "delete_with_user" => false,
            "exclude_from_search" => false,
            "capability_type" => "post",
            "map_meta_cap" => true,
            "hierarchical" => false,
            "can_export" => false,
            "rewrite" => [ "slug" => "menus", "with_front" => true ],
            "query_var" => false,
            "menu_icon" => "dashicons-carrot",
            "supports" => [ "title", "thumbnail", "custom-fields" ],
            "taxonomies" => [ "menu_categories" ],
            "show_in_graphql" => false,
        ];

        register_post_type("menus", $args);
    }

    public function miam_custom_taxonmoy()
    {

        /**
    	 * Taxonomy: Menu Categories.
    	 */

        $labels = [
            "name" => esc_html__("Menu Categories", "miam-menu"),
            "singular_name" => esc_html__("Menu Category", "miam-menu"),
            "menu_name" => esc_html__("Menu Categories", "miam-menu"),
            "all_items" => esc_html__("All Menu Categories", "miam-menu"),
            "edit_item" => esc_html__("Edit Menu Category", "miam-menu"),
            "view_item" => esc_html__("View Menu Category", "miam-menu"),
            "update_item" => esc_html__("Update Menu Category name", "miam-menu"),
            "add_new_item" => esc_html__("Add new Menu Category", "miam-menu"),
            "new_item_name" => esc_html__("New Menu Category name", "miam-menu"),
            "parent_item" => esc_html__("Parent Menu Category", "miam-menu"),
            "parent_item_colon" => esc_html__("Parent Menu Category:", "miam-menu"),
            "search_items" => esc_html__("Search Menu Categories", "miam-menu"),
            "popular_items" => esc_html__("Popular Menu Categories", "miam-menu"),
            "separate_items_with_commas" => esc_html__("Separate Menu Categories with commas", "miam-menu"),
            "add_or_remove_items" => esc_html__("Add or remove Menu Categories", "miam-menu"),
            "choose_from_most_used" => esc_html__("Choose from the most used Menu Categories", "miam-menu"),
            "not_found" => esc_html__("No Menu Categories found", "miam-menu"),
            "no_terms" => esc_html__("No Menu Categories", "miam-menu"),
            "items_list_navigation" => esc_html__("Menu Categories list navigation", "miam-menu"),
            "items_list" => esc_html__("Menu Categories list", "miam-menu"),
            "back_to_items" => esc_html__("Back to Menu Categories", "miam-menu"),
            "name_field_description" => esc_html__("The name is how it appears on your site.", "miam-menu"),
            "parent_field_description" => esc_html__("Assign a parent term to create a hierarchy. The term Jazz, for example, would be the parent of Bebop and Big Band.", "miam-menu"),
            "slug_field_description" => esc_html__("The slug is the URL-friendly version of the name. It is usually all lowercase and contains only letters, numbers, and hyphens.", "miam-menu"),
            "desc_field_description" => esc_html__("The description is not prominent by default; however, some themes may show it.", "miam-menu"),
        ];


        $args = [
            "label" => esc_html__("Menu Categories", "miam-menu"),
            "labels" => $labels,
            "public" => true,
            "publicly_queryable" => true,
            "hierarchical" => true,
            "show_ui" => true,
            "show_in_menu" => true,
            "show_in_nav_menus" => true,
            "query_var" => true,
            "rewrite" => [ 'slug' => 'menu_categories', 'with_front' => true,  'hierarchical' => true, ],
            "show_admin_column" => true,
            "show_in_rest" => true,
            "show_tagcloud" => false,
            "rest_base" => "menu_categories",
            "rest_controller_class" => "WP_REST_Terms_Controller",
            "rest_namespace" => "wp/v2",
            "show_in_quick_edit" => true,
            "sort" => false,
            "show_in_graphql" => false,
        ];
        register_taxonomy("menu_categories", [ "menus" ], $args);

    }


    public function miam_register_ACF()
    {

        if (! function_exists('acf_add_local_field_group') || ! function_exists('acf_add_local_field_group')) {
            return;
        }

        acf_add_local_field_group(array(
        'key' => 'group_62cd4b9802b7c',
        'title' => 'Menu',
        'fields' => array(
            array(
                'key' => 'field_62cd4bc9e1aad',
                'label' => 'Menu description',
                'name' => 'menu_description',
                'aria-label' => '',
                'type' => 'text',
                'instructions' => 'Description of the menu',
                'required' => 1,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'default_value' => '',
                'placeholder' => 'Description of the menu',
                'prepend' => '',
                'append' => '',
                'maxlength' => '',
            ),
            array(
                'key' => 'field_630748e83e700',
                'label' => 'Price Options',
                'name' => 'price_options',
                'aria-label' => '',
                'type' => 'select',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '33',
                    'class' => '',
                    'id' => '',
                ),
                'choices' => array(
                    'contact' => 'Contact Us Button',
                    'quoted' => 'Price Quoted',
                    'person' => 'Per Person',
                    'each' => 'Each',
                ),
                'default_value' => 'contact',
                'return_format' => 'value',
                'multiple' => 0,
                'allow_null' => 0,
                'ui' => 0,
                'ajax' => 0,
                'placeholder' => '',
                'create_options' => 0,
                'save_options' => 0,
            ),
            array(
                'key' => 'field_62cffd53f9876',
                'label' => 'Price',
                'name' => 'price',
                'aria-label' => '',
                'type' => 'number',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => array(
                    array(
                        array(
                            'field' => 'field_630748e83e700',
                            'operator' => '!=',
                            'value' => 'contact',
                        ),
                    ),
                ),
                'wrapper' => array(
                    'width' => '33',
                    'class' => '',
                    'id' => '',
                ),
                'default_value' => '',
                'min' => '',
                'max' => '',
                'placeholder' => '',
                'step' => '',
                'prepend' => '$',
                'append' => '',
            ),
            array(
                'key' => 'field_62cffd8af9877',
                'label' => 'Quote for',
                'name' => 'quote_for',
                'aria-label' => '',
                'type' => 'text',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => array(
                    array(
                        array(
                            'field' => 'field_630748e83e700',
                            'operator' => '==',
                            'value' => 'quoted',
                        ),
                    ),
                ),
                'wrapper' => array(
                    'width' => '33',
                    'class' => '',
                    'id' => '',
                ),
                'default_value' => '',
                'placeholder' => '',
                'prepend' => 'serves',
                'append' => 'guests',
                'maxlength' => '',
            ),
            array(
                'key' => 'field_63074bc65cf1c',
                'label' => 'Minimum Order',
                'name' => 'minimum_order',
                'aria-label' => '',
                'type' => 'number',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '33',
                    'class' => '',
                    'id' => '',
                ),
                'default_value' => '',
                'placeholder' => '',
                'prepend' => 'minimum order of',
                'append' => 'is required',
                'min' => '',
                'max' => '',
                'step' => '',
            ),
            array(
                'key' => 'field_630749da069dd',
                'label' => 'Comes with Bread',
                'name' => 'comes_with_bread',
                'aria-label' => '',
                'type' => 'true_false',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '33',
                    'class' => '',
                    'id' => '',
                ),
                'message' => 'Yes',
                'default_value' => 0,
                'ui' => 0,
                'ui_on_text' => '',
                'ui_off_text' => '',
            ),
            array(
                'key' => 'field_633c0d531a43d',
                'label' => 'Salad Options',
                'name' => 'salad_options',
                'aria-label' => '',
                'type' => 'select',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '33',
                    'class' => '',
                    'id' => '',
                ),
                'choices' => array(
                    0 => 'None',
                    1 => '1 salad',
                    2 => '2 salads',
                ),
                'default_value' => 0,
                'return_format' => 'value',
                'multiple' => 0,
                'allow_null' => 0,
                'ui' => 0,
                'ajax' => 0,
                'placeholder' => '',
                'create_options' => 0,
                'save_options' => 0,
            ),
            array(
                'key' => 'field_62cff8133e0d6',
                'label' => 'Menu',
                'name' => 'menu',
                'aria-label' => '',
                'type' => 'wysiwyg',
                'instructions' => '',
                'required' => 1,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'default_value' => '',
                'tabs' => 'text',
                'media_upload' => 1,
                'toolbar' => 'full',
                'delay' => 0,
            ),
            array(
                'key' => 'field_64441db8c3a11',
                'label' => 'Featured Item',
                'name' => 'featured_item',
                'aria-label' => '',
                'type' => 'true_false',
                'instructions' => '',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'message' => '',
                'default_value' => 0,
                'ui_on_text' => '',
                'ui_off_text' => '',
                'ui' => 1,
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'menus',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => array(
            0 => 'the_content',
            1 => 'excerpt',
            2 => 'format',
        ),
        'active' => true,
        'description' => '',
        'show_in_rest' => 0,
        'display_title' => '',
        'enable_acf_abilities' => true,
        'ai_description' => '',
   ));

    }
}
