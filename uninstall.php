<?php
/**
 * Fired when the plugin is uninstalled.
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'aehf_active_header_id' );
delete_option( 'aehf_active_footer_id' );
