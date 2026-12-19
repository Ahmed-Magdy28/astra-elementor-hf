<?php
declare( strict_types=1 );

namespace AEHF;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Frontend {

	private int $header_id = 0;
	private int $footer_id = 0;

	public function register_hooks(): void {
		add_action( 'wp', [ $this, 'setup_templates' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_styles' ] );
	}

	public function setup_templates(): void {
		// Do not replace header/footer when editing or previewing the template itself in Elementor.
		if ( is_admin() || is_singular( CPT::POST_TYPE ) ) {
			return;
		}

		if ( ! Plugin::instance()->is_astra_active() ) {
			return;
		}

		$this->header_id = absint( get_option( Metabox::OPTION_HEADER, 0 ) );
		$this->footer_id = absint( get_option( Metabox::OPTION_FOOTER, 0 ) );

		if ( $this->header_id && 'publish' === get_post_status( $this->header_id ) ) {
			remove_action( 'astra_header', 'astra_header_markup' );
			add_action( 'astra_header', [ $this, 'render_header' ] );
		}

		if ( $this->footer_id && 'publish' === get_post_status( $this->footer_id ) ) {
			remove_action( 'astra_footer', 'astra_footer_markup' );
			add_action( 'astra_footer', [ $this, 'render_footer' ] );
		}
	}

	public function enqueue_styles(): void {
		$has_header = $this->header_id && 'publish' === get_post_status( $this->header_id );
		$has_footer = $this->footer_id && 'publish' === get_post_status( $this->footer_id );

		if ( ! $has_header && ! $has_footer ) {
			return;
		}

		wp_enqueue_style(
			'aehf-frontend',
			AEHF_PLUGIN_URL . 'assets/css/frontend.css',
			[],
			AEHF_VERSION
		);

		if ( ! class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
			return;
		}

		if ( $has_header ) {
			( new \Elementor\Core\Files\CSS\Post( $this->header_id ) )->enqueue();
		}

		if ( $has_footer ) {
			( new \Elementor\Core\Files\CSS\Post( $this->footer_id ) )->enqueue();
		}
	}

	public function render_header(): void {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		echo '<header id="aehf-site-header" class="aehf-header" role="banner">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor handles frontend content escaping internally.
		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $this->header_id, true );
		echo '</header>';
	}

	public function render_footer(): void {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		echo '<footer id="aehf-site-footer" class="aehf-footer" role="contentinfo">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor handles frontend content escaping internally.
		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $this->footer_id, true );
		echo '</footer>';
	}
}