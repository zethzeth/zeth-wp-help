<?php
/**
 * Frontend Assets
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Zeths_WP_Help_Frontend_Assets {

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
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Enqueue frontend assets
     */
    public function enqueue_assets() {
        // Only load on documentation pages
        if ( ! is_singular( 'documentation' ) && ! is_post_type_archive( 'documentation' ) ) {
            return;
        }

        wp_enqueue_style(
            'zeths-wp-help-frontend',
            ZETHS_WP_HELP_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            ZETHS_WP_HELP_VERSION
        );
    }
}
