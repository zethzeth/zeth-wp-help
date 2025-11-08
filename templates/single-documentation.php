<?php
/**
 * Single Documentation Template
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>

<div class="zeths-wp-help-single-wrap" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
    <div class="zeths-wp-help-container" style="display: grid; grid-template-columns: 250px 1fr; gap: 40px;">

        <!-- Sidebar Navigation -->
        <aside class="zeths-wp-help-sidebar">
            <?php
            // Get all accessible documentation pages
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
                    $parent_docs[] = $doc;
                } else {
                    if ( ! isset( $child_docs[ $doc->post_parent ] ) ) {
                        $child_docs[ $doc->post_parent ] = array();
                    }
                    $child_docs[ $doc->post_parent ][] = $doc;
                }
            }

            if ( ! empty( $parent_docs ) ) {
                echo '<nav class="zeths-wp-help-nav">';
                echo '<h3 style="margin-top: 0; font-size: 16px; text-transform: uppercase; color: #666;">' . esc_html__( 'Documentation', 'zeths-wp-help' ) . '</h3>';
                echo '<ul style="list-style: none; padding: 0; margin: 0;">';

                foreach ( $parent_docs as $parent ) {
                    $is_current = ( get_the_ID() == $parent->ID );
                    $has_children = isset( $child_docs[ $parent->ID ] );

                    echo '<li style="margin-bottom: 8px;">';
                    echo '<a href="' . esc_url( get_permalink( $parent->ID ) ) . '" style="text-decoration: none; ' . ( $is_current ? 'font-weight: bold; color: #0073aa;' : 'color: #333;' ) . '">';
                    echo esc_html( $parent->post_title );
                    echo '</a>';

                    // Show children if this is current page or current page is a child
                    $show_children = $is_current || ( get_post()->post_parent == $parent->ID );

                    if ( $has_children && $show_children ) {
                        echo '<ul style="list-style: none; padding-left: 16px; margin-top: 8px;">';
                        foreach ( $child_docs[ $parent->ID ] as $child ) {
                            $is_current_child = ( get_the_ID() == $child->ID );
                            echo '<li style="margin-bottom: 4px;">';
                            echo '<a href="' . esc_url( get_permalink( $child->ID ) ) . '" style="text-decoration: none; font-size: 14px; ' . ( $is_current_child ? 'font-weight: bold; color: #0073aa;' : 'color: #666;' ) . '">';
                            echo esc_html( $child->post_title );
                            echo '</a>';
                            echo '</li>';
                        }
                        echo '</ul>';
                    }
                    echo '</li>';
                }

                echo '</ul>';
                echo '</nav>';
            }
            ?>
        </aside>

        <!-- Main Content -->
        <main class="zeths-wp-help-main">
            <?php
            while ( have_posts() ) :
                the_post();
                ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'zeths-wp-help-article' ); ?>>

                    <!-- Breadcrumbs -->
                    <?php
                    $parent_id = wp_get_post_parent_id( get_the_ID() );
                    if ( $parent_id ) {
                        echo '<div class="zeths-wp-help-breadcrumbs" style="margin-bottom: 20px; font-size: 14px; color: #666;">';
                        echo '<a href="' . esc_url( get_post_type_archive_link( 'documentation' ) ) . '">' . esc_html__( 'Documentation', 'zeths-wp-help' ) . '</a>';
                        echo ' &raquo; ';
                        echo '<a href="' . esc_url( get_permalink( $parent_id ) ) . '">' . esc_html( get_the_title( $parent_id ) ) . '</a>';
                        echo ' &raquo; ';
                        echo '<span>' . esc_html( get_the_title() ) . '</span>';
                        echo '</div>';
                    } else {
                        echo '<div class="zeths-wp-help-breadcrumbs" style="margin-bottom: 20px; font-size: 14px; color: #666;">';
                        echo '<a href="' . esc_url( get_post_type_archive_link( 'documentation' ) ) . '">' . esc_html__( 'Documentation', 'zeths-wp-help' ) . '</a>';
                        echo ' &raquo; ';
                        echo '<span>' . esc_html( get_the_title() ) . '</span>';
                        echo '</div>';
                    }
                    ?>

                    <header class="entry-header">
                        <h1 class="entry-title" style="margin-top: 0;"><?php the_title(); ?></h1>
                    </header>

                    <?php if ( has_post_thumbnail() ) : ?>
                        <div class="entry-thumbnail" style="margin: 20px 0;">
                            <?php the_post_thumbnail( 'large' ); ?>
                        </div>
                    <?php endif; ?>

                    <div class="entry-content">
                        <?php the_content(); ?>
                    </div>

                    <!-- Previous/Next Navigation -->
                    <?php
                    // Find previous and next posts in the sequence
                    $current_id = get_the_ID();

                    // Create a flat list of all accessible docs in order
                    $flat_docs = array();
                    foreach ( $parent_docs as $parent ) {
                        $flat_docs[] = $parent->ID;
                        if ( isset( $child_docs[ $parent->ID ] ) ) {
                            foreach ( $child_docs[ $parent->ID ] as $child ) {
                                $flat_docs[] = $child->ID;
                            }
                        }
                    }

                    // Find current position
                    $current_position = array_search( $current_id, $flat_docs );

                    $prev_id = null;
                    $next_id = null;

                    if ( $current_position !== false ) {
                        if ( $current_position > 0 ) {
                            $prev_id = $flat_docs[ $current_position - 1 ];
                        }
                        if ( $current_position < count( $flat_docs ) - 1 ) {
                            $next_id = $flat_docs[ $current_position + 1 ];
                        }
                    }

                    if ( $prev_id || $next_id ) {
                        echo '<div class="zeths-wp-help-navigation" style="margin-top: 40px; padding-top: 40px; border-top: 1px solid #ddd; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';

                        // Previous link
                        if ( $prev_id ) {
                            echo '<div class="nav-previous" style="text-align: left;">';
                            echo '<span style="display: block; font-size: 12px; text-transform: uppercase; color: #666; margin-bottom: 5px;">' . esc_html__( 'Previous', 'zeths-wp-help' ) . '</span>';
                            echo '<a href="' . esc_url( get_permalink( $prev_id ) ) . '" style="text-decoration: none; color: #0073aa; font-weight: 500;">';
                            echo '&larr; ' . esc_html( get_the_title( $prev_id ) );
                            echo '</a>';
                            echo '</div>';
                        } else {
                            echo '<div></div>';
                        }

                        // Next link
                        if ( $next_id ) {
                            echo '<div class="nav-next" style="text-align: right;">';
                            echo '<span style="display: block; font-size: 12px; text-transform: uppercase; color: #666; margin-bottom: 5px;">' . esc_html__( 'Next', 'zeths-wp-help' ) . '</span>';
                            echo '<a href="' . esc_url( get_permalink( $next_id ) ) . '" style="text-decoration: none; color: #0073aa; font-weight: 500;">';
                            echo esc_html( get_the_title( $next_id ) ) . ' &rarr;';
                            echo '</a>';
                            echo '</div>';
                        }

                        echo '</div>';
                    }
                    ?>

                </article>
            <?php endwhile; ?>
        </main>

    </div>
</div>

<style>
@media (max-width: 782px) {
    .zeths-wp-help-container {
        grid-template-columns: 1fr !important;
    }

    .zeths-wp-help-sidebar {
        order: 2;
        margin-top: 40px;
        padding-top: 40px;
        border-top: 1px solid #ddd;
    }
}
</style>

<?php
get_footer();
