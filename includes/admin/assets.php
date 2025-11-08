<?php
/**
 * Admin Assets
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Zeths_WP_Help_Admin_Assets {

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
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_assets( $hook ) {
        // Only load on documentation edit pages
        $screen = get_current_screen();
        if ( ! $screen || $screen->post_type !== 'documentation' ) {
            return;
        }

        wp_enqueue_style(
            'zeths-wp-help-admin',
            ZETHS_WP_HELP_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            ZETHS_WP_HELP_VERSION
        );
    }
}
