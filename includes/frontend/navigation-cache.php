<?php
/**
 * Navigation Cache Helper
 *
 * Handles caching of documentation navigation structure
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Zeths_WP_Help_Navigation_Cache {

    /**
     * Single instance
     */
    private static $instance = null;

    /**
     * Cache option name
     */
    const CACHE_KEY = 'zeths_wp_help_nav_cache';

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
        add_action( 'save_post_documentation', array( $this, 'regenerate_cache' ), 10, 3 );
        add_action( 'delete_post', array( $this, 'clear_cache_on_delete' ) );
    }

    /**
     * Get cached navigation structure
     *
     * @return array|false Cached navigation data or false if not cached
     */
    public function get_cached_navigation() {
        return get_option( self::CACHE_KEY, false );
    }

    /**
     * Generate navigation structure
     *
     * @return array Navigation structure with parent and child documents
     */
    public function generate_navigation() {
        $permissions = Zeths_WP_Help_Permissions::instance();

        $all_docs = get_posts( array(
            'post_type' => 'documentation',
            'posts_per_page' => -1,
            'orderby' => 'menu_order title',
            'order' => 'ASC',
            'post_status' => 'publish',
        ) );

        // Filter by permissions
        $accessible_docs = array();
        foreach ( $all_docs as $doc ) {
            if ( $permissions->can_view_documentation( $doc->ID ) ) {
                $accessible_docs[] = $doc;
            }
        }

        // Organize into parent/child structure
        $parent_docs = array();
        $child_docs = array();

        foreach ( $accessible_docs as $doc ) {
            if ( $doc->post_parent == 0 ) {
                $parent_docs[] = array(
                    'ID' => $doc->ID,
                    'post_title' => $doc->post_title,
                    'permalink' => get_permalink( $doc->ID ),
                );
            } else {
                if ( ! isset( $child_docs[ $doc->post_parent ] ) ) {
                    $child_docs[ $doc->post_parent ] = array();
                }
                $child_docs[ $doc->post_parent ][] = array(
                    'ID' => $doc->ID,
                    'post_title' => $doc->post_title,
                    'permalink' => get_permalink( $doc->ID ),
                    'post_parent' => $doc->post_parent,
                );
            }
        }

        return array(
            'parent_docs' => $parent_docs,
            'child_docs' => $child_docs,
        );
    }

    /**
     * Save navigation structure to cache
     *
     * @param array $navigation Navigation structure
     * @return bool Whether the cache was saved successfully
     */
    public function save_cache( $navigation ) {
        return update_option( self::CACHE_KEY, $navigation, false );
    }

    /**
     * Clear navigation cache
     *
     * @return bool Whether the cache was cleared successfully
     */
    public function clear_cache() {
        return delete_option( self::CACHE_KEY );
    }

    /**
     * Regenerate cache when documentation is saved
     *
     * @param int $post_id Post ID
     * @param WP_Post $post Post object
     * @param bool $update Whether this is an update
     */
    public function regenerate_cache( $post_id, $post, $update ) {
        // Skip autosaves and revisions
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( wp_is_post_revision( $post_id ) ) {
            return;
        }

        // Regenerate navigation cache
        $navigation = $this->generate_navigation();
        $this->save_cache( $navigation );
    }

    /**
     * Clear cache when a documentation post is deleted
     *
     * @param int $post_id Post ID
     */
    public function clear_cache_on_delete( $post_id ) {
        if ( get_post_type( $post_id ) === 'documentation' ) {
            $this->clear_cache();
        }
    }

    /**
     * Get navigation (from cache or generate if not cached)
     *
     * @return array Navigation structure
     */
    public function get_navigation() {
        $cached = $this->get_cached_navigation();

        if ( $cached !== false ) {
            return $cached;
        }

        // Generate and cache
        $navigation = $this->generate_navigation();
        $this->save_cache( $navigation );

        return $navigation;
    }
}
