<?php
/**
 * Template Loader
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Zeths_WP_Help_Template_Loader {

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
        add_filter( 'template_include', array( $this, 'template_loader' ) );
    }

    /**
     * Load custom templates for documentation post type
     */
    public function template_loader( $template ) {
        if ( is_singular( 'documentation' ) ) {
            $custom_template = $this->get_template_path( 'single-documentation.php' );
            if ( $custom_template ) {
                return $custom_template;
            }
        }

        if ( is_post_type_archive( 'documentation' ) ) {
            $custom_template = $this->get_template_path( 'archive-documentation.php' );
            if ( $custom_template ) {
                return $custom_template;
            }
        }

        return $template;
    }

    /**
     * Get template path
     *
     * Checks theme first, then plugin
     */
    private function get_template_path( $template_name ) {
        // Check theme
        $theme_template = locate_template( array(
            'zeths-wp-help/' . $template_name,
            $template_name,
        ) );

        if ( $theme_template ) {
            return $theme_template;
        }

        // Check plugin
        $plugin_template = ZETHS_WP_HELP_PLUGIN_DIR . 'templates/' . $template_name;
        if ( file_exists( $plugin_template ) ) {
            return $plugin_template;
        }

        return false;
    }

    /**
     * Get template part (helper function for templates)
     *
     * @param string $slug Template slug
     * @param string $name Template name
     */
    public static function get_template_part( $slug, $name = '' ) {
        $template = '';

        // Look in theme
        if ( $name ) {
            $template = locate_template( array(
                "zeths-wp-help/{$slug}-{$name}.php",
                "{$slug}-{$name}.php",
            ) );
        }

        if ( ! $template ) {
            $template = locate_template( array(
                "zeths-wp-help/{$slug}.php",
                "{$slug}.php",
            ) );
        }

        // Look in plugin
        if ( ! $template ) {
            if ( $name && file_exists( ZETHS_WP_HELP_PLUGIN_DIR . "templates/{$slug}-{$name}.php" ) ) {
                $template = ZETHS_WP_HELP_PLUGIN_DIR . "templates/{$slug}-{$name}.php";
            } elseif ( file_exists( ZETHS_WP_HELP_PLUGIN_DIR . "templates/{$slug}.php" ) ) {
                $template = ZETHS_WP_HELP_PLUGIN_DIR . "templates/{$slug}.php";
            }
        }

        if ( $template ) {
            load_template( $template, false );
        }
    }
}
