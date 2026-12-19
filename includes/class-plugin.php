<?php
declare( strict_types=1 );

namespace AEHF;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	public function init(): void {
		if ( ! $this->is_elementor_active() ) {
			add_action( 'admin_notices', [ $this, 'notice_missing_elementor' ] );
			return;
		}

		// Verify Astra theme (or an Astra child theme) after the theme is loaded.
		add_action( 'after_setup_theme', [ $this, 'check_astra_theme' ], 20 );

		( new CPT() )->register_hooks();
		( new Metabox() )->register_hooks();
		( new Frontend() )->register_hooks();
	}

	public function is_elementor_active(): bool {
		return did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' );
	}

	public function is_astra_active(): bool {
		$theme = wp_get_theme();
		if ( 'astra' === strtolower( (string) $theme->get_template() ) ) {
			return true;
		}

		return defined( 'ASTRA_THEME_VERSION' ) || function_exists( 'astra_header' );
	}

	public function check_astra_theme(): void {
		if ( ! $this->is_astra_active() ) {
			add_action( 'admin_notices', [ $this, 'notice_missing_astra' ] );
		}
	}

	public function notice_missing_elementor(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$elementor_plugin = 'elementor/elementor.php';
		$installed        = file_exists( WP_PLUGIN_DIR . '/' . $elementor_plugin );
		$action_link      = '';

		if ( $installed ) {
			$activate_url = wp_nonce_url(
				self_admin_url( 'plugins.php?action=activate&plugin=' . $elementor_plugin ),
				'activate-plugin_' . $elementor_plugin
			);
			$action_link  = sprintf(
				' <a href="%s" class="button button-primary" style="margin-left:8px;">%s</a>',
				esc_url( $activate_url ),
				esc_html__( 'Activate Elementor', 'aehf' )
			);
		} else {
			$install_url = wp_nonce_url(
				self_admin_url( 'update.php?action=install-plugin&plugin=elementor' ),
				'install-plugin_elementor'
			);
			$action_link = sprintf(
				' <a href="%s" class="button button-primary" style="margin-left:8px;">%s</a>',
				esc_url( $install_url ),
				esc_html__( 'Install Elementor', 'aehf' )
			);
		}

		printf(
			'<div class="notice notice-error"><p><strong>%s</strong> %s%s</p></div>',
			esc_html__( 'Astra Elementor Header & Footer:', 'aehf' ),
			esc_html__( 'Elementor is required and must be installed and activated for this plugin to work.', 'aehf' ),
			wp_kses_post( $action_link )
		);
	}

	public function notice_missing_astra(): void {
		if ( ! current_user_can( 'switch_themes' ) ) {
			return;
		}

		$themes_url  = self_admin_url( 'themes.php' );
		$action_link = sprintf(
			' <a href="%s" class="button button-secondary" style="margin-left:8px;">%s</a>',
			esc_url( $themes_url ),
			esc_html__( 'Manage Themes', 'aehf' )
		);

		printf(
			'<div class="notice notice-warning is-dismissible"><p><strong>%s</strong> %s%s</p></div>',
			esc_html__( 'Astra Elementor Header & Footer:', 'aehf' ),
			esc_html__( 'The Astra theme (or an Astra child theme) is not currently active. Custom headers and footers will only display when Astra is active.', 'aehf' ),
			wp_kses_post( $action_link )
		);
	}
}