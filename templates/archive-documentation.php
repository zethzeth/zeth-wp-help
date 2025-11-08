<?php
/**
 * Archive Documentation Template
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>

<div class="zeths-wp-help-archive-wrap" style="max-width: 1010px; margin: 40px auto; padding: 0 20px;">

    <header class="page-header" style="margin-bottom: 40px;">
        <h1 class="page-title" style="margin: 0;">
            <?php echo esc_html( get_option( 'zeths_wp_help_menu_name', __( 'Help and guides', 'zeths-wp-help' ) ) ); ?>
        </h1>
        <p style="color: #666; margin-top: 10px;">
            <?php esc_html_e( 'Browse our documentation and guides to get help.', 'zeths-wp-help' ); ?>
        </p>
    </header>

    <?php
    if ( have_posts() ) :

        // Get all posts with permission filtering already applied
        $all_posts = array();
        while ( have_posts() ) :
            the_post();
            $all_posts[] = get_post();
        endwhile;

        // Organize into parent/child structure
        $parent_docs = array();
        $child_docs = array();

        foreach ( $all_posts as $doc ) {
            if ( $doc->post_parent == 0 ) {
                $parent_docs[] = $doc;
            } else {
                if ( ! isset( $child_docs[ $doc->post_parent ] ) ) {
                    $child_docs[ $doc->post_parent ] = array();
                }
                $child_docs[ $doc->post_parent ][] = $doc;
            }
        }

        // Display parent documents with their children
        if ( ! empty( $parent_docs ) ) :
            ?>
            <div class="zeths-wp-help-archive-grid">
                <?php foreach ( $parent_docs as $parent ) : ?>
                    <div class="zeths-wp-help-doc-card" style="border: 1px solid #ddd; border-radius: 4px; padding: 30px; margin-bottom: 30px; background: #fff;">

                        <?php if ( has_post_thumbnail( $parent->ID ) ) : ?>
                            <div class="doc-thumbnail" style="margin-bottom: 20px;">
                                <a href="<?php echo esc_url( get_permalink( $parent->ID ) ); ?>">
                                    <?php echo get_the_post_thumbnail( $parent->ID, 'medium' ); ?>
                                </a>
                            </div>
                        <?php endif; ?>

                        <h2 style="margin-top: 0;">
                            <a href="<?php echo esc_url( get_permalink( $parent->ID ) ); ?>" style="text-decoration: none; color: #0073aa;">
                                <?php echo esc_html( $parent->post_title ); ?>
                            </a>
                        </h2>

                        <?php if ( has_excerpt( $parent->ID ) ) : ?>
                            <div class="doc-excerpt" style="color: #666; margin-bottom: 20px;">
                                <?php echo wp_kses_post( get_the_excerpt( $parent->ID ) ); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Child pages -->
                        <?php if ( isset( $child_docs[ $parent->ID ] ) && ! empty( $child_docs[ $parent->ID ] ) ) : ?>
                            <div class="doc-children" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                                <h3 style="font-size: 14px; text-transform: uppercase; color: #666; margin-bottom: 10px;">
                                    <?php esc_html_e( 'Topics:', 'zeths-wp-help' ); ?>
                                </h3>
                                <ul style="list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px;">
                                    <?php foreach ( $child_docs[ $parent->ID ] as $child ) : ?>
                                        <li>
                                            <a href="<?php echo esc_url( get_permalink( $child->ID ) ); ?>" style="text-decoration: none; color: #333;">
                                                &rarr; <?php echo esc_html( $child->post_title ); ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <div style="margin-top: 20px;">
                            <a href="<?php echo esc_url( get_permalink( $parent->ID ) ); ?>" class="zeths-wp-help-button" style="display: inline-block; padding: 10px 20px; background: #0073aa; color: #fff; text-decoration: none; border-radius: 4px;">
                                <?php esc_html_e( 'Read More', 'zeths-wp-help' ); ?>
                            </a>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
            <?php
        endif;

    else :
        ?>
        <div class="zeths-wp-help-no-docs" style="padding: 40px; text-align: center; background: #f5f5f5; border-radius: 4px;">
            <p style="font-size: 18px; color: #666;">
                <?php esc_html_e( 'No documentation available at this time.', 'zeths-wp-help' ); ?>
            </p>
        </div>
        <?php
    endif;
    ?>

</div>

<style>
.zeths-wp-help-button:hover {
    background: #005a87 !important;
}

@media (max-width: 600px) {
    .doc-children ul {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php
get_footer();
