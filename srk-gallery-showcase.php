<?php
/**
 * Plugin Name: SRK Gallery Showcase
 * Description: Custom gallery post type with category filters, responsive column controls, hover overlay, and category-based lightbox slider.
 * Version: 1.0.1
 * Author: Sumon Rahman Kabbo
 * Author URI: https://sumonrahmankabbo.com/
 * Text Domain: srk-gallery-showcase
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class SRK_Gallery_Showcase {

    public function __construct() {
        add_action( 'init', [ $this, 'register_post_type_and_taxonomy' ] );
        add_action( 'add_meta_boxes', [ $this, 'add_meta_boxes' ] );
        add_action( 'save_post_srk_gallery', [ $this, 'save_meta_boxes' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_front_assets' ] );
        add_shortcode( 'srk_gallery_showcase', [ $this, 'render_gallery_shortcode' ] );
    }

    public function register_post_type_and_taxonomy() {
        register_post_type(
            'srk_gallery',
            [
                'labels' => [
                    'name'               => __( 'Gallery', 'srk-gallery-showcase' ),
                    'singular_name'      => __( 'Gallery Item', 'srk-gallery-showcase' ),
                    'menu_name'          => __( 'Gallery', 'srk-gallery-showcase' ),
                    'add_new'            => __( 'Add New', 'srk-gallery-showcase' ),
                    'add_new_item'       => __( 'Add New Gallery Item', 'srk-gallery-showcase' ),
                    'edit_item'          => __( 'Edit Gallery Item', 'srk-gallery-showcase' ),
                    'new_item'           => __( 'New Gallery Item', 'srk-gallery-showcase' ),
                    'view_item'          => __( 'View Gallery Item', 'srk-gallery-showcase' ),
                    'search_items'       => __( 'Search Gallery Items', 'srk-gallery-showcase' ),
                    'not_found'          => __( 'No gallery items found.', 'srk-gallery-showcase' ),
                    'not_found_in_trash' => __( 'No gallery items found in Trash.', 'srk-gallery-showcase' ),
                ],
                'public'             => true,
                'show_ui'            => true,
                'show_in_menu'       => true,
                'show_in_rest'       => true,
                'menu_icon'          => 'dashicons-format-gallery',
                'supports'           => [ 'title', 'thumbnail', 'editor' ],
                'has_archive'        => false,
                'rewrite'            => [ 'slug' => 'gallery' ],
                'publicly_queryable' => true,
            ]
        );

        register_taxonomy(
            'srk_gallery_category',
            [ 'srk_gallery' ],
            [
                'labels' => [
                    'name'              => __( 'Gallery Categories', 'srk-gallery-showcase' ),
                    'singular_name'     => __( 'Gallery Category', 'srk-gallery-showcase' ),
                    'search_items'      => __( 'Search Categories', 'srk-gallery-showcase' ),
                    'all_items'         => __( 'All Categories', 'srk-gallery-showcase' ),
                    'parent_item'       => __( 'Parent Category', 'srk-gallery-showcase' ),
                    'parent_item_colon' => __( 'Parent Category:', 'srk-gallery-showcase' ),
                    'edit_item'         => __( 'Edit Category', 'srk-gallery-showcase' ),
                    'update_item'       => __( 'Update Category', 'srk-gallery-showcase' ),
                    'add_new_item'      => __( 'Add New Category', 'srk-gallery-showcase' ),
                    'new_item_name'     => __( 'New Category Name', 'srk-gallery-showcase' ),
                    'menu_name'         => __( 'Categories', 'srk-gallery-showcase' ),
                ],
                'public'            => true,
                'hierarchical'      => true,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'rewrite'           => [ 'slug' => 'gallery-category' ],
            ]
        );
    }

    public function add_meta_boxes() {
        add_meta_box(
            'srk_gallery_item_settings',
            __( 'Gallery Settings', 'srk-gallery-showcase' ),
            [ $this, 'render_meta_box' ],
            'srk_gallery',
            'normal',
            'default'
        );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'srk_gallery_settings_nonce', 'srk_gallery_settings_nonce_field' );
        $subtitle = get_post_meta( $post->ID, '_srk_gallery_subtitle', true );
        ?>
        <p>
            <label for="srk_gallery_subtitle"><strong><?php esc_html_e( 'Subtitle', 'srk-gallery-showcase' ); ?></strong></label>
        </p>
        <input type="text" id="srk_gallery_subtitle" name="srk_gallery_subtitle" value="<?php echo esc_attr( $subtitle ); ?>" style="width:100%;max-width:560px;" />
        <p style="margin-top:8px;color:#666;">
            <?php esc_html_e( 'Optional small text for future design use.', 'srk-gallery-showcase' ); ?>
        </p>
        <?php
    }

    public function save_meta_boxes( $post_id ) {
        if ( ! isset( $_POST['srk_gallery_settings_nonce_field'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['srk_gallery_settings_nonce_field'] ) ), 'srk_gallery_settings_nonce' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        if ( isset( $_POST['srk_gallery_subtitle'] ) ) {
            update_post_meta(
                $post_id,
                '_srk_gallery_subtitle',
                sanitize_text_field( wp_unslash( $_POST['srk_gallery_subtitle'] ) )
            );
        }
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
            return;
        }

        $screen = get_current_screen();
        if ( ! $screen || 'srk_gallery' !== $screen->post_type ) {
            return;
        }
    }

    public function enqueue_front_assets() {
        $css_file = plugin_dir_path( __FILE__ ) . 'assets/css/gallery.css';
        $js_file  = plugin_dir_path( __FILE__ ) . 'assets/js/gallery.js';

        $css_ver = file_exists( $css_file ) ? filemtime( $css_file ) : time();
        $js_ver  = file_exists( $js_file ) ? filemtime( $js_file ) : time();

        wp_enqueue_style(
            'srk-gallery-showcase',
            plugin_dir_url( __FILE__ ) . 'assets/css/gallery.css',
            [],
            $css_ver
        );

        wp_enqueue_script(
            'srk-gallery-showcase',
            plugin_dir_url( __FILE__ ) . 'assets/js/gallery.js',
            [],
            $js_ver,
            true
        );
    }

    public function render_gallery_shortcode( $atts ) {
        static $instance = 0;
        $instance++;

        $atts = shortcode_atts(
            [
                'posts_per_page'   => -1,
                'category'         => '',
                'columns_mobile'   => 2,
                'columns_tablet'   => 2,
                'columns_laptop'   => 3,
                'columns_desktop'  => 4,
                'gap'              => 14,
                'show_filter'      => 'yes',
                'order'            => 'DESC',
                'orderby'          => 'date',
            ],
            $atts,
            'srk_gallery_showcase'
        );

        $columns_mobile  = max( 1, min( 6, absint( $atts['columns_mobile'] ) ) );
        $columns_tablet  = max( 1, min( 6, absint( $atts['columns_tablet'] ) ) );
        $columns_laptop  = max( 1, min( 8, absint( $atts['columns_laptop'] ) ) );
        $columns_desktop = max( 1, min( 8, absint( $atts['columns_desktop'] ) ) );
        $gap             = max( 0, absint( $atts['gap'] ) );
        $show_filter     = ( 'no' !== strtolower( (string) $atts['show_filter'] ) );
        $order           = ( 'ASC' === strtoupper( (string) $atts['order'] ) ) ? 'ASC' : 'DESC';
        $allowed_orderby = [ 'date', 'title', 'menu_order', 'rand', 'ID' ];
        $orderby         = in_array( $atts['orderby'], $allowed_orderby, true ) ? $atts['orderby'] : 'date';

        $selected_categories = [];
        if ( ! empty( $atts['category'] ) ) {
            $selected_categories = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', (string) $atts['category'] ) ) ) );
        }

        $tax_query = [];
        if ( ! empty( $selected_categories ) ) {
            $tax_query[] = [
                'taxonomy' => 'srk_gallery_category',
                'field'    => 'slug',
                'terms'    => $selected_categories,
            ];
        }

        $query_args = [
            'post_type'      => 'srk_gallery',
            'post_status'    => 'publish',
            'posts_per_page' => intval( $atts['posts_per_page'] ),
            'orderby'        => $orderby,
            'order'          => $order,
        ];

        if ( ! empty( $tax_query ) ) {
            $query_args['tax_query'] = $tax_query;
        }

        $gallery_query = new WP_Query( $query_args );

        $term_args = [
            'taxonomy'   => 'srk_gallery_category',
            'hide_empty' => true,
        ];

        if ( ! empty( $selected_categories ) ) {
            $term_args['slug'] = $selected_categories;
        }

        $terms = get_terms( $term_args );

        $wrapper_id = 'srk-gallery-' . $instance;

        ob_start();
        ?>
        <div
            id="<?php echo esc_attr( $wrapper_id ); ?>"
            class="srk-gallery-wrap"
            style="--srk-gap: <?php echo esc_attr( $gap ); ?>px; --srk-col-mobile: <?php echo esc_attr( $columns_mobile ); ?>; --srk-col-tablet: <?php echo esc_attr( $columns_tablet ); ?>; --srk-col-laptop: <?php echo esc_attr( $columns_laptop ); ?>; --srk-col-desktop: <?php echo esc_attr( $columns_desktop ); ?>;"
        >
            <?php if ( $show_filter && ! empty( $terms ) && ! is_wp_error( $terms ) ) : ?>
                <div class="srk-gallery-filters" role="tablist" aria-label="Gallery Categories">
                    <button class="srk-filter-btn active" type="button" data-filter="all"><?php esc_html_e( 'SHOW ALL', 'srk-gallery-showcase' ); ?></button>
                    <?php foreach ( $terms as $term ) : ?>
                        <button class="srk-filter-btn" type="button" data-filter="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( strtoupper( $term->name ) ); ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="srk-gallery-grid">
                <?php if ( $gallery_query->have_posts() ) : ?>
                    <?php while ( $gallery_query->have_posts() ) : $gallery_query->the_post(); ?>
                        <?php
                        $post_id      = get_the_ID();
                        $image_large  = get_the_post_thumbnail_url( $post_id, 'large' );
                        $image_full   = get_the_post_thumbnail_url( $post_id, 'full' );
                        $subtitle     = get_post_meta( $post_id, '_srk_gallery_subtitle', true );
                        $item_terms   = get_the_terms( $post_id, 'srk_gallery_category' );
                        $term_slugs   = [];

                        if ( empty( $image_large ) ) {
                            continue;
                        }

                        if ( ! empty( $item_terms ) && ! is_wp_error( $item_terms ) ) {
                            foreach ( $item_terms as $item_term ) {
                                $term_slugs[] = $item_term->slug;
                            }
                        }
                        ?>
                        <article
                            class="srk-gallery-item"
                            data-cats="<?php echo esc_attr( implode( ' ', $term_slugs ) ); ?>"
                            data-image="<?php echo esc_url( $image_full ? $image_full : $image_large ); ?>"
                            data-title="<?php echo esc_attr( get_the_title() ); ?>"
                            data-subtitle="<?php echo esc_attr( $subtitle ); ?>"
                        >
                            <div class="srk-gallery-thumb">
                                <img src="<?php echo esc_url( $image_large ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" />
                            </div>

                            <div class="srk-gallery-overlay" aria-hidden="true">
                                <div class="srk-overlay-box">
                                    <span class="srk-overlay-icon">+</span>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                    <?php wp_reset_postdata(); ?>
                <?php else : ?>
                    <p class="srk-gallery-empty"><?php esc_html_e( 'No gallery items found.', 'srk-gallery-showcase' ); ?></p>
                <?php endif; ?>
            </div>

            <div class="srk-lightbox" aria-hidden="true">
                <div class="srk-lightbox-backdrop"></div>
                <button class="srk-lightbox-close" type="button" aria-label="<?php esc_attr_e( 'Close', 'srk-gallery-showcase' ); ?>">×</button>
                <button class="srk-lightbox-prev" type="button" aria-label="<?php esc_attr_e( 'Previous', 'srk-gallery-showcase' ); ?>">←</button>
                <div class="srk-lightbox-inner">
                    <img class="srk-lightbox-image" src="" alt="" />
                </div>
                <button class="srk-lightbox-next" type="button" aria-label="<?php esc_attr_e( 'Next', 'srk-gallery-showcase' ); ?>">→</button>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }
}

new SRK_Gallery_Showcase();
