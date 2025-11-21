<?php
/**
 * Settings Page
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Zeths_WP_Help_Settings {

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
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Add settings page as submenu
     */
    public function add_settings_page() {
        add_submenu_page(
            'edit.php?post_type=documentation',
            __( 'Settings', 'zeths-wp-help' ),
            __( 'Settings', 'zeths-wp-help' ),
            'manage_options',
            'zeths-wp-help-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting( 'zeths_wp_help_settings', 'zeths_wp_help_menu_name', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => __( 'Help and guides', 'zeths-wp-help' ),
        ) );

        register_setting( 'zeths_wp_help_settings', 'zeths_wp_help_login_warning', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'link',
        ) );

        add_settings_section(
            'zeths_wp_help_general',
            __( 'General Settings', 'zeths-wp-help' ),
            array( $this, 'render_general_section' ),
            'zeths-wp-help-settings'
        );

        add_settings_field(
            'zeths_wp_help_menu_name',
            __( 'Menu Name', 'zeths-wp-help' ),
            array( $this, 'render_menu_name_field' ),
            'zeths-wp-help-settings',
            'zeths_wp_help_general'
        );

        add_settings_field(
            'zeths_wp_help_login_warning',
            __( 'Log in warning:', 'zeths-wp-help' ),
            array( $this, 'render_login_warning_field' ),
            'zeths-wp-help-settings',
            'zeths_wp_help_general'
        );
    }

    /**
     * Render general section description
     */
    public function render_general_section() {
        echo '<p>' . esc_html__( 'Customize how the documentation system appears in your WordPress admin.', 'zeths-wp-help' ) . '</p>';
    }

    /**
     * Render menu name field
     */
    public function render_menu_name_field() {
        $value = get_option( 'zeths_wp_help_menu_name', __( 'Help and guides', 'zeths-wp-help' ) );
        ?>
        <input type="text"
               name="zeths_wp_help_menu_name"
               id="zeths_wp_help_menu_name"
               value="<?php echo esc_attr( $value ); ?>"
               class="regular-text" />
        <p class="description">
            <?php esc_html_e( 'This name will appear in the WordPress admin menu. Default: "Help and guides"', 'zeths-wp-help' ); ?>
            <br>
            <strong><?php esc_html_e( 'Note: You may need to refresh the page after saving to see the menu name change.', 'zeths-wp-help' ); ?></strong>
        </p>
        <?php
    }

    /**
     * Render login warning field
     */
    public function render_login_warning_field() {
        $value = get_option( 'zeths_wp_help_login_warning', 'link' );
        ?>
        <select name="zeths_wp_help_login_warning" id="zeths_wp_help_login_warning">
            <option value="link" <?php selected( $value, 'link' ); ?>>
                <?php esc_html_e( 'Link to login page', 'zeths-wp-help' ); ?>
            </option>
            <option value="form" <?php selected( $value, 'form' ); ?>>
                <?php esc_html_e( 'Show login form', 'zeths-wp-help' ); ?>
            </option>
            <option value="swingshoes" <?php selected( $value, 'swingshoes' ); ?>>
                <?php esc_html_e( 'Custom SwingShoes Option', 'zeths-wp-help' ); ?>
            </option>
        </select>
        <p class="description">
            <?php esc_html_e( 'Choose how to display the login prompt when users without permission try to view documentation.', 'zeths-wp-help' ); ?>
        </p>
        <?php
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        // Check user capabilities
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Show settings saved message
        if ( isset( $_GET['settings-updated'] ) ) {
            add_settings_error(
                'zeths_wp_help_messages',
                'zeths_wp_help_message',
                __( 'Settings saved successfully.', 'zeths-wp-help' ),
                'updated'
            );
        }

        settings_errors( 'zeths_wp_help_messages' );
        ?>
        <div class="wrap zeths-wp-help-settings-wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields( 'zeths_wp_help_settings' );
                do_settings_sections( 'zeths-wp-help-settings' );
                submit_button( __( 'Save Settings', 'zeths-wp-help' ) );
                ?>
            </form>
        </div>
        <?php
    }
}
