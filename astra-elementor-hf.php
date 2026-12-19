<?php
/**
 * Plugin Name:       Astra Elementor Header & Footer
 * Plugin URI:        https://github.com/ahmedmagdy/astra-elementor-hf
 * Description:       Production-ready Header & Footer builder integration for Astra Theme and Elementor.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Ahmed Magdy
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aehf
 * Domain Path:       /languages
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AEHF_VERSION', '1.0.0' );
define( 'AEHF_PLUGIN_FILE', __FILE__ );
define( 'AEHF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AEHF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once AEHF_PLUGIN_DIR . 'includes/class-cpt.php';
require_once AEHF_PLUGIN_DIR . 'includes/class-metabox.php';
require_once AEHF_PLUGIN_DIR . 'includes/class-frontend.php';
require_once AEHF_PLUGIN_DIR . 'includes/class-plugin.php';

register_activation_hook(
	__FILE__,
	static function (): void {
		( new \AEHF\CPT() )->register_post_type();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		flush_rewrite_rules();
	}
);

// Run at priority 20 so Elementor (and other plugins) have finished loading first.
add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain(
			'aehf',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages'
		);
		\AEHF\Plugin::instance()->init();
	},
	20
);