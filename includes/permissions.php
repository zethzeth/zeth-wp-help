<?php
/**
 * Permissions and Visibility Logic
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Zeths_WP_Help_Permissions {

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
        add_action( 'pre_get_posts', array( $this, 'filter_documentation_query' ) );
        add_filter( 'the_content', array( $this, 'filter_single_content' ) );
    }

    /**
     * Check if current user can view a documentation post
     *
     * @param int $post_id Post ID
     * @return bool
     */
    public function can_view_documentation( $post_id ) {
        // Get visibility mode
        $visibility_mode = get_post_meta( $post_id, '_doc_visibility_mode', true );

        // Default to 'all' if not set
        if ( empty( $visibility_mode ) ) {
            $visibility_mode = 'all';
        }

        // Everyone can view
        if ( $visibility_mode === 'all' ) {
            return true;
        }

        // Must be logged in for all other modes
        if ( ! is_user_logged_in() ) {
            return false;
        }

        $current_user = wp_get_current_user();

        // All logged-in users can view
        if ( $visibility_mode === 'logged_in' ) {
            return true;
        }

        // Check specific roles
        if ( $visibility_mode === 'roles' ) {
            $allowed_roles = get_post_meta( $post_id, '_doc_allowed_roles', true );
            if ( ! is_array( $allowed_roles ) ) {
                $allowed_roles = array();
            }

            // Check if user has any of the allowed roles
            foreach ( $allowed_roles as $role ) {
                if ( in_array( $role, $current_user->roles ) ) {
                    return true;
                }
            }

            return false;
        }

        // Check specific users
        if ( $visibility_mode === 'specific_users' ) {
            $allowed_users = get_post_meta( $post_id, '_doc_allowed_users', true );
            if ( ! is_array( $allowed_users ) ) {
                $allowed_users = array();
            }

            return in_array( $current_user->ID, $allowed_users );
        }

        return false;
    }

    /**
     * Filter documentation queries to only show accessible posts
     */
    public function filter_documentation_query( $query ) {
        // Only filter documentation post type queries on the frontend
        if ( is_admin() || ! $query->is_main_query() ) {
            return;
        }

        if ( ! is_post_type_archive( 'documentation' ) && ! is_singular( 'documentation' ) ) {
            return;
        }

        // Don't filter if user can edit posts (admins)
        if ( current_user_can( 'edit_posts' ) ) {
            return;
        }

        // Add a custom flag to identify filtered queries
        $query->set( 'zeths_wp_help_filtered', true );

        // We'll handle the filtering in parse_query hook
        add_filter( 'posts_where', array( $this, 'filter_posts_where' ), 10, 2 );
    }

    /**
     * Filter posts WHERE clause to only include accessible posts
     */
    public function filter_posts_where( $where, $query ) {
        global $wpdb;

        // Only filter our flagged queries
        if ( ! $query->get( 'zeths_wp_help_filtered' ) ) {
            return $where;
        }

        // Remove the filter to prevent infinite loops
        remove_filter( 'posts_where', array( $this, 'filter_posts_where' ), 10 );

        // Get all documentation posts
        $all_docs = get_posts( array(
            'post_type' => 'documentation',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'post_status' => 'publish',
        ) );

        $accessible_ids = array();

        foreach ( $all_docs as $doc_id ) {
            if ( $this->can_view_documentation( $doc_id ) ) {
                $accessible_ids[] = $doc_id;
            }
        }

        // If no accessible posts, return impossible condition
        if ( empty( $accessible_ids ) ) {
            $where .= " AND 1=0";
        } else {
            $ids_string = implode( ',', array_map( 'intval', $accessible_ids ) );
            $where .= " AND {$wpdb->posts}.ID IN ($ids_string)";
        }

        return $where;
    }

    /**
     * Filter single post content to show access denied message if needed
     */
    public function filter_single_content( $content ) {
        if ( ! is_singular( 'documentation' ) ) {
            return $content;
        }

        // Admins can always view
        if ( current_user_can( 'edit_posts' ) ) {
            return $content;
        }

        $post_id = get_the_ID();

        if ( ! $this->can_view_documentation( $post_id ) ) {
            $message = '<div class="zeths-wp-help-access-denied" style="padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; color: #721c24;">';
            $message .= '<h3>' . esc_html__( 'Access Denied', 'zeths-wp-help' ) . '</h3>';
            $message .= '<p>' . esc_html__( 'You do not have permission to view this documentation.', 'zeths-wp-help' ) . '</p>';

            if ( ! is_user_logged_in() ) {
                $message .= $this->get_login_prompt();
            }

            $message .= '</div>';

            return $message;
        }

        return $content;
    }

    /**
     * Get the login prompt based on settings
     *
     * @return string HTML for login prompt
     */
    private function get_login_prompt() {
        $login_warning = get_option( 'zeths_wp_help_login_warning', 'link' );

        switch ( $login_warning ) {
            case 'form':
                return $this->get_wordpress_login_form();

            case 'swingshoes':
                return $this->get_swingshoes_login_form();

            case 'link':
            default:
                return '<p><a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Please log in to continue.', 'zeths-wp-help' ) . '</a></p>';
        }
    }

    /**
     * Get WordPress login form
     *
     * @return string HTML for WordPress login form
     */
    private function get_wordpress_login_form() {
        $args = array(
            'echo' => false,
            'redirect' => get_permalink(),
            'form_id' => 'zeths-wp-help-login-form',
            'label_username' => __( 'Username or Email Address', 'zeths-wp-help' ),
            'label_password' => __( 'Password', 'zeths-wp-help' ),
            'label_remember' => __( 'Remember Me', 'zeths-wp-help' ),
            'label_log_in' => __( 'Log In', 'zeths-wp-help' ),
            'remember' => true,
        );

        $form = wp_login_form( $args );

        return '<div class="zeths-wp-help-login-form-wrapper" style="margin-top: 20px; padding: 20px; background: #fff; border: 1px solid #ddd; border-radius: 4px;">' . $form . '</div>';
    }

    /**
     * Get SwingShoes custom login form
     *
     * @return string HTML for SwingShoes login form
     */
    private function get_swingshoes_login_form() {
        // Check if the SwingShoes email login class exists
        if ( ! class_exists( 'Swingshoes_Email_Login_Link' ) ) {
            // Fallback to standard login link if SwingShoes plugin is not available
            return '<p><a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Please log in to continue.', 'zeths-wp-help' ) . '</a></p>';
        }

        ob_start();
        ?>
        <div class="swingshoes-email-login-embedded" style="margin-top: 20px; padding: 20px; background: #fff; border: 1px solid #ddd; border-radius: 4px;">
            <div class="zeths-email-login-wrapper">
                <h4 style="margin-top: 0;"><?php _e( 'Login', 'zeths-wp-help' ); ?></h4>

                <form id="zeths-email-login-form" class="zeths-email-login-form" method="post">
                    <p class="email-login-description" style="margin-bottom: 15px; color: #666; font-size: 0.95em;">
                        <?php _e( 'Enter your email address and we\'ll send you a login link.', 'zeths-wp-help' ); ?>
                    </p>

                    <p style="margin-bottom: 15px;">
                        <label for="zeths_email_login_email" style="display: block; margin-bottom: 5px; font-weight: 500;">
                            <?php _e( 'Email Address', 'zeths-wp-help' ); ?>&nbsp;<span class="required" style="color: #d63638;">*</span>
                        </label>
                        <input type="email"
                               class="zeths-email-input"
                               name="email"
                               id="zeths_email_login_email"
                               value=""
                               style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;"
                               autocomplete="email"
                               required>
                    </p>

                    <p style="margin-bottom: 15px;">
                        <button type="submit"
                                class="zeths-email-login-submit"
                                name="email_login_submit"
                                value="Send login link"
                                style="background: var(--theme-button-background-initial-color, #9F8250); color: var(--theme-button-text-initial-color, #fff); border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500;">
                            <?php _e( 'Send login link', 'zeths-wp-help' ); ?>
                        </button>
                    </p>

                    <div class="zeths-email-login-message" style="display: none; margin-top: 15px; padding: 15px; border-radius: 4px;"></div>
                </form>

                <p class="email-login-alternative" style="margin-top: 20px; color: #666; font-size: 0.9em;">
                    <a href="#" class="zeths-show-password-login" style="color: inherit; text-decoration: underline;">
                        <?php _e( 'Prefer to login using password?', 'zeths-wp-help' ); ?>
                    </a>
                </p>
            </div>

            <div class="zeths-password-login-wrapper" style="display: none;">
                <h4 style="margin-top: 0;"><?php _e( 'Login with Password', 'zeths-wp-help' ); ?></h4>
                <?php
                $args = array(
                    'echo' => true,
                    'redirect' => get_permalink(),
                    'form_id' => 'zeths-password-login-form',
                    'label_username' => __( 'Username or Email Address', 'zeths-wp-help' ),
                    'label_password' => __( 'Password', 'zeths-wp-help' ),
                    'label_remember' => __( 'Remember Me', 'zeths-wp-help' ),
                    'label_log_in' => __( 'Log In', 'zeths-wp-help' ),
                    'remember' => true,
                );
                wp_login_form( $args );
                ?>
                <p style="margin-top: 20px; color: #666; font-size: 0.9em;">
                    <a href="#" class="zeths-show-email-login" style="color: inherit; text-decoration: underline;">
                        <?php _e( 'Back to email login', 'zeths-wp-help' ); ?>
                    </a>
                </p>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Toggle between email and password login
            $('.zeths-show-password-login').on('click', function(e) {
                e.preventDefault();
                $('.zeths-email-login-wrapper').hide();
                $('.zeths-password-login-wrapper').show();
            });

            $('.zeths-show-email-login').on('click', function(e) {
                e.preventDefault();
                $('.zeths-password-login-wrapper').hide();
                $('.zeths-email-login-wrapper').show();
            });

            // Handle email login form submission
            $('#zeths-email-login-form').on('submit', function(e) {
                e.preventDefault();

                var $form = $(this);
                var $button = $form.find('.zeths-email-login-submit');
                var $message = $form.find('.zeths-email-login-message');
                var email = $form.find('input[name="email"]').val();

                // Disable button and show loading state
                $button.prop('disabled', true).text('<?php esc_js( _e( 'Sending...', 'zeths-wp-help' ) ); ?>');
                $message.hide();

                // Submit via AJAX
                $.ajax({
                    url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
                    type: 'POST',
                    data: {
                        action: 'send_email_login_link',
                        email: email,
                        redirect_to: '<?php echo esc_url( get_permalink() ); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $message.removeClass('error').addClass('success')
                                   .css({
                                       'background-color': '#d4edda',
                                       'border': '1px solid #c3e6cb',
                                       'color': '#155724'
                                   })
                                   .html(response.data.message)
                                   .fadeIn();
                            $form.find('input[name="email"]').val('');
                        } else {
                            $message.removeClass('success').addClass('error')
                                   .css({
                                       'background-color': '#f8d7da',
                                       'border': '1px solid #f5c6cb',
                                       'color': '#721c24'
                                   })
                                   .html(response.data.message || '<?php esc_js( _e( 'An error occurred. Please try again.', 'zeths-wp-help' ) ); ?>')
                                   .fadeIn();
                        }
                    },
                    error: function() {
                        $message.removeClass('success').addClass('error')
                               .css({
                                   'background-color': '#f8d7da',
                                   'border': '1px solid #f5c6cb',
                                   'color': '#721c24'
                               })
                               .html('<?php esc_js( _e( 'An error occurred. Please try again.', 'zeths-wp-help' ) ); ?>')
                               .fadeIn();
                    },
                    complete: function() {
                        $button.prop('disabled', false).text('<?php esc_js( _e( 'Send login link', 'zeths-wp-help' ) ); ?>');
                    }
                });
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
}
