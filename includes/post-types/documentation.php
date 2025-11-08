<?php
/**
 * Documentation Custom Post Type
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Zeths_WP_Help_Documentation {

    /**
     * Single instance
     */
    private static $instance = null;

    /**
     * Get single instance
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
    }

    /**
     * Register the documentation post type
     */
    public function register_post_type() {
        // Get custom menu name from settings, default to "Help and guides"
        $menu_name = get_option( 'zeths_wp_help_menu_name', __( 'Help and guides', 'zeths-wp-help' ) );

        $labels = array(
            'name'                  => $menu_name,
            'singular_name'         => __( 'Documentation', 'zeths-wp-help' ),
            'menu_name'             => $menu_name,
            'name_admin_bar'        => __( 'Documentation', 'zeths-wp-help' ),
            'add_new'               => __( 'Add New', 'zeths-wp-help' ),
            'add_new_item'          => __( 'Add New Documentation', 'zeths-wp-help' ),
            'new_item'              => __( 'New Documentation', 'zeths-wp-help' ),
            'edit_item'             => __( 'Edit Documentation', 'zeths-wp-help' ),
            'view_item'             => __( 'View Documentation', 'zeths-wp-help' ),
            'all_items'             => __( 'All Documentation', 'zeths-wp-help' ),
            'search_items'          => __( 'Search Documentation', 'zeths-wp-help' ),
            'parent_item_colon'     => __( 'Parent Documentation:', 'zeths-wp-help' ),
            'not_found'             => __( 'No documentation found.', 'zeths-wp-help' ),
            'not_found_in_trash'    => __( 'No documentation found in Trash.', 'zeths-wp-help' ),
        );

        $args = array(
            'labels'                => $labels,
            'description'           => __( 'Documentation and help pages', 'zeths-wp-help' ),
            'public'                => true,
            'publicly_queryable'    => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_icon'             => 'dashicons-book-alt',
            'menu_position'         => 25,
            'query_var'             => true,
            'rewrite'               => array( 'slug' => 'help' ),
            'capability_type'       => 'page',
            'has_archive'           => true,
            'hierarchical'          => true,
            'supports'              => array( 'title', 'editor', 'page-attributes', 'revisions', 'thumbnail' ),
            'show_in_rest'          => true,
        );

        register_post_type( 'documentation', $args );
    }
}
