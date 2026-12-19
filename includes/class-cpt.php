<?php
declare( strict_types=1 );

namespace AEHF;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CPT {

	public const POST_TYPE = 'aehf_template';

	public function register_hooks(): void {
		add_action( 'init', [ $this, 'register_post_type' ] );
		add_filter( 'elementor/cpt_support', [ $this, 'enable_elementor_support' ] );
		add_action( 'template_redirect', [ $this, 'block_frontend_direct_access' ] );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ $this, 'add_admin_columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ $this, 'render_admin_columns' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
	}

	public function register_post_type(): void {
		$labels = [
			'name'               => _x( 'Header & Footer', 'post type general name', 'aehf' ),
			'singular_name'      => _x( 'Template', 'post type singular name', 'aehf' ),
			'add_new'            => __( 'Add New Template', 'aehf' ),
			'add_new_item'       => __( 'Add New Header/Footer', 'aehf' ),
			'edit_item'          => __( 'Edit Template', 'aehf' ),
			'new_item'           => __( 'New Template', 'aehf' ),
			'all_items'          => __( 'All Templates', 'aehf' ),
			'view_item'          => __( 'View Template', 'aehf' ),
			'search_items'       => __( 'Search Templates', 'aehf' ),
			'not_found'          => __( 'No templates found.', 'aehf' ),
			'not_found_in_trash' => __( 'No templates found in Trash.', 'aehf' ),
			'menu_name'          => __( 'Header & Footer', 'aehf' ),
		];

		$args = [
			'labels'              => $labels,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => true, // Required for Elementor editor preview; protected by template_redirect below.
			'has_archive'         => false,
			'rewrite'             => false,
			'supports'            => [ 'title', 'editor', 'elementor' ],
			'menu_icon'           => 'dashicons-layout',
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
		];

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * @param array<int, string> $cpts
	 * @return array<int, string>
	 */
	public function enable_elementor_support( array $cpts ): array {
		if ( ! in_array( self::POST_TYPE, $cpts, true ) ) {
			$cpts[] = self::POST_TYPE;
		}
		return $cpts;
	}

	/**
	 * Prevent visitors and search engines from accessing template URLs directly.
	 */
	public function block_frontend_direct_access(): void {
		if ( ! is_singular( self::POST_TYPE ) ) {
			return;
		}

		if ( current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	/**
	 * @param array<string, string> $columns
	 * @return array<string, string>
	 */
	public function add_admin_columns( array $columns ): array {
		$new_columns = [];
		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;
			if ( 'title' === $key ) {
				$new_columns['aehf_type']   = __( 'Template Type', 'aehf' );
				$new_columns['aehf_status'] = __( 'Display Status', 'aehf' );
			}
		}
		return $new_columns;
	}

	public function render_admin_columns( string $column, int $post_id ): void {
		$type = (string) get_post_meta( $post_id, Metabox::META_KEY, true );

		if ( 'aehf_type' === $column ) {
			if ( 'header' === $type ) {
				echo '<span class="aehf-badge aehf-badge--header">' . esc_html__( 'Header', 'aehf' ) . '</span>';
			} elseif ( 'footer' === $type ) {
				echo '<span class="aehf-badge aehf-badge--footer">' . esc_html__( 'Footer', 'aehf' ) . '</span>';
			} else {
				echo '<span class="aehf-badge aehf-badge--unset">' . esc_html__( 'Not Set', 'aehf' ) . '</span>';
			}
			return;
		}

		if ( 'aehf_status' === $column ) {
			$active_header = (int) get_option( Metabox::OPTION_HEADER, 0 );
			$active_footer = (int) get_option( Metabox::OPTION_FOOTER, 0 );
			$is_active     = ( 'header' === $type && $active_header === $post_id ) || ( 'footer' === $type && $active_footer === $post_id );

			if ( $is_active && 'publish' === get_post_status( $post_id ) ) {
				echo '<span class="aehf-badge aehf-badge--active">' . esc_html__( 'Active on Site', 'aehf' ) . '</span>';
			} else {
				echo '<span class="aehf-muted">&mdash;</span>';
			}
		}
	}

	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, [ 'edit.php', 'post.php', 'post-new.php' ], true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style(
			'aehf-admin',
			AEHF_PLUGIN_URL . 'assets/css/admin.css',
			[],
			AEHF_VERSION
		);
	}
}