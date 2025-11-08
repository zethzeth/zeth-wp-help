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
                $message .= '<p><a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Please log in to continue.', 'zeths-wp-help' ) . '</a></p>';
            }

            $message .= '</div>';

            return $message;
        }

        return $content;
    }
}
