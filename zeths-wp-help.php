<?php
/**
 * Plugin Name: Zeths WP Help
 * Plugin URI: https://github.com/yourusername/zeths-wp-help
 * Description: A flexible documentation and help system for WordPress with advanced visibility controls.
 * Version: 1.0.0
 * Author: Zeth Odderskov
 * Author URI: https://your-website.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: zeths-wp-help
 * Domain Path: /languages
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'ZETHS_WP_HELP_VERSION', '1.0.0' );
define( 'ZETHS_WP_HELP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ZETHS_WP_HELP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ZETHS_WP_HELP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class
 */
class Zeths_WP_Help {

    /**
     * Single instance of the class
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
        $this->init_hooks();
        $this->includes();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
    }

    /**
     * Include required files
     */
    private function includes() {
        // Post Types
        require_once ZETHS_WP_HELP_PLUGIN_DIR . 'includes/post-types/documentation.php';

        // Admin
        require_once ZETHS_WP_HELP_PLUGIN_DIR . 'includes/admin/meta-boxes.php';
        require_once ZETHS_WP_HELP_PLUGIN_DIR . 'includes/admin/settings.php';
        require_once ZETHS_WP_HELP_PLUGIN_DIR . 'includes/admin/assets.php';

        // Frontend
        require_once ZETHS_WP_HELP_PLUGIN_DIR . 'includes/frontend/template-loader.php';
        require_once ZETHS_WP_HELP_PLUGIN_DIR . 'includes/frontend/assets.php';
        require_once ZETHS_WP_HELP_PLUGIN_DIR . 'includes/frontend/navigation-cache.php';

        // Core functionality
        require_once ZETHS_WP_HELP_PLUGIN_DIR . 'includes/permissions.php';

        // Initialize
        Zeths_WP_Help_Documentation::instance();
        Zeths_WP_Help_Meta_Boxes::instance();
        Zeths_WP_Help_Settings::instance();
        Zeths_WP_Help_Admin_Assets::instance();
        Zeths_WP_Help_Template_Loader::instance();
        Zeths_WP_Help_Frontend_Assets::instance();
        Zeths_WP_Help_Navigation_Cache::instance();
        Zeths_WP_Help_Permissions::instance();
    }

    /**
     * Load plugin textdomain
     */
    public function load_textdomain() {
        load_plugin_textdomain( 'zeths-wp-help', false, dirname( ZETHS_WP_HELP_PLUGIN_BASENAME ) . '/languages' );
    }
}

// Initialize the plugin
function zeths_wp_help() {
    return Zeths_WP_Help::instance();
}

// Start the plugin
zeths_wp_help();
