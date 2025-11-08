<?php
/**
 * Meta Boxes for Visibility Control
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Zeths_WP_Help_Meta_Boxes {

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
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_documentation', array( $this, 'save_meta_boxes' ), 10, 2 );
    }

    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'zeths_wp_help_visibility',
            __( 'Visibility Settings', 'zeths-wp-help' ),
            array( $this, 'render_visibility_meta_box' ),
            'documentation',
            'side',
            'high'
        );
    }

    /**
     * Render visibility meta box
     */
    public function render_visibility_meta_box( $post ) {
        wp_nonce_field( 'zeths_wp_help_visibility_nonce', 'zeths_wp_help_visibility_nonce' );

        $visibility_mode = get_post_meta( $post->ID, '_doc_visibility_mode', true );
        if ( empty( $visibility_mode ) ) {
            $visibility_mode = 'all';
        }

        $allowed_roles = get_post_meta( $post->ID, '_doc_allowed_roles', true );
        if ( ! is_array( $allowed_roles ) ) {
            $allowed_roles = array();
        }

        $allowed_users = get_post_meta( $post->ID, '_doc_allowed_users', true );
        if ( ! is_array( $allowed_users ) ) {
            $allowed_users = array();
        }

        ?>
        <div class="zeths-wp-help-visibility-controls">
            <p>
                <strong><?php esc_html_e( 'Who can view this documentation?', 'zeths-wp-help' ); ?></strong>
            </p>

            <p>
                <label>
                    <input type="radio"
                           name="doc_visibility_mode"
                           value="all"
                           <?php checked( $visibility_mode, 'all' ); ?> />
                    <?php esc_html_e( 'Everyone (including guests)', 'zeths-wp-help' ); ?>
                </label>
            </p>

            <p>
                <label>
                    <input type="radio"
                           name="doc_visibility_mode"
                           value="logged_in"
                           <?php checked( $visibility_mode, 'logged_in' ); ?> />
                    <?php esc_html_e( 'All logged-in users', 'zeths-wp-help' ); ?>
                </label>
            </p>

            <p>
                <label>
                    <input type="radio"
                           name="doc_visibility_mode"
                           value="roles"
                           <?php checked( $visibility_mode, 'roles' ); ?> />
                    <?php esc_html_e( 'Specific user roles', 'zeths-wp-help' ); ?>
                </label>
            </p>

            <div class="zeths-wp-help-roles-container" style="margin-left: 24px; <?php echo $visibility_mode !== 'roles' ? 'display:none;' : ''; ?>">
                <?php
                $roles = wp_roles()->get_names();
                foreach ( $roles as $role_key => $role_name ) {
                    ?>
                    <p>
                        <label>
                            <input type="checkbox"
                                   name="doc_allowed_roles[]"
                                   value="<?php echo esc_attr( $role_key ); ?>"
                                   <?php checked( in_array( $role_key, $allowed_roles ) ); ?> />
                            <?php echo esc_html( $role_name ); ?>
                        </label>
                    </p>
                    <?php
                }
                ?>
            </div>

            <p>
                <label>
                    <input type="radio"
                           name="doc_visibility_mode"
                           value="specific_users"
                           <?php checked( $visibility_mode, 'specific_users' ); ?> />
                    <?php esc_html_e( 'Specific users', 'zeths-wp-help' ); ?>
                </label>
            </p>

            <div class="zeths-wp-help-users-container" style="margin-left: 24px; <?php echo $visibility_mode !== 'specific_users' ? 'display:none;' : ''; ?>">
                <p>
                    <label for="doc_allowed_users_select">
                        <?php esc_html_e( 'Select users:', 'zeths-wp-help' ); ?>
                    </label>
                </p>
                <select name="doc_allowed_users[]"
                        id="doc_allowed_users_select"
                        multiple
                        style="width: 100%; height: 150px;">
                    <?php
                    $users = get_users( array( 'orderby' => 'display_name' ) );
                    foreach ( $users as $user ) {
                        ?>
                        <option value="<?php echo esc_attr( $user->ID ); ?>"
                                <?php selected( in_array( $user->ID, $allowed_users ) ); ?>>
                            <?php echo esc_html( $user->display_name . ' (' . $user->user_email . ')' ); ?>
                        </option>
                        <?php
                    }
                    ?>
                </select>
                <p class="description">
                    <?php esc_html_e( 'Hold Ctrl (Cmd on Mac) to select multiple users.', 'zeths-wp-help' ); ?>
                </p>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('input[name="doc_visibility_mode"]').on('change', function() {
                var mode = $(this).val();

                $('.zeths-wp-help-roles-container').hide();
                $('.zeths-wp-help-users-container').hide();

                if (mode === 'roles') {
                    $('.zeths-wp-help-roles-container').show();
                } else if (mode === 'specific_users') {
                    $('.zeths-wp-help-users-container').show();
                }
            });
        });
        </script>
        <?php
    }

    /**
     * Save meta boxes
     */
    public function save_meta_boxes( $post_id, $post ) {
        // Check nonce
        if ( ! isset( $_POST['zeths_wp_help_visibility_nonce'] ) ||
             ! wp_verify_nonce( $_POST['zeths_wp_help_visibility_nonce'], 'zeths_wp_help_visibility_nonce' ) ) {
            return;
        }

        // Check autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Save visibility mode
        if ( isset( $_POST['doc_visibility_mode'] ) ) {
            $visibility_mode = sanitize_text_field( $_POST['doc_visibility_mode'] );
            update_post_meta( $post_id, '_doc_visibility_mode', $visibility_mode );
        }

        // Save allowed roles
        if ( isset( $_POST['doc_allowed_roles'] ) && is_array( $_POST['doc_allowed_roles'] ) ) {
            $allowed_roles = array_map( 'sanitize_text_field', $_POST['doc_allowed_roles'] );
            update_post_meta( $post_id, '_doc_allowed_roles', $allowed_roles );
        } else {
            update_post_meta( $post_id, '_doc_allowed_roles', array() );
        }

        // Save allowed users
        if ( isset( $_POST['doc_allowed_users'] ) && is_array( $_POST['doc_allowed_users'] ) ) {
            $allowed_users = array_map( 'intval', $_POST['doc_allowed_users'] );
            update_post_meta( $post_id, '_doc_allowed_users', $allowed_users );
        } else {
            update_post_meta( $post_id, '_doc_allowed_users', array() );
        }
    }
}
