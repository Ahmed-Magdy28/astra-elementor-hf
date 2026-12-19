<?php
declare( strict_types=1 );

namespace AEHF;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Metabox {

	public const META_KEY      = '_aehf_template_type';
	public const OPTION_HEADER = 'aehf_active_header_id';
	public const OPTION_FOOTER = 'aehf_active_footer_id';
	private const NONCE_ACTION = 'aehf_save_template_meta';
	private const NONCE_NAME   = 'aehf_template_nonce';

	public function register_hooks(): void {
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
		add_action( 'save_post_' . CPT::POST_TYPE, [ $this, 'save_meta' ] );
		add_action( 'trashed_post', [ $this, 'handle_post_removal' ] );
		add_action( 'deleted_post', [ $this, 'handle_post_removal' ] );
		add_action( 'transition_post_status', [ $this, 'handle_status_change' ], 10, 3 );
	}

	public function add_meta_box(): void {
		add_meta_box(
			'aehf_settings_box',
			__( 'Template Settings', 'aehf' ),
			[ $this, 'render_meta_box' ],
			CPT::POST_TYPE,
			'side',
			'high'
		);
	}

	public function render_meta_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$current_type  = (string) get_post_meta( $post->ID, self::META_KEY, true );
		$active_header = (int) get_option( self::OPTION_HEADER, 0 );
		$active_footer = (int) get_option( self::OPTION_FOOTER, 0 );
		$is_active     = ( 'header' === $current_type && $active_header === $post->ID )
			|| ( 'footer' === $current_type && $active_footer === $post->ID );
		?>
		<p>
			<label for="aehf_template_type"><strong><?php esc_html_e( 'Location / Type:', 'aehf' ); ?></strong></label>
		</p>
		<select name="aehf_template_type" id="aehf_template_type" style="width: 100%;">
			<option value=""><?php esc_html_e( '— Select Type —', 'aehf' ); ?></option>
			<option value="header" <?php selected( $current_type, 'header' ); ?>><?php esc_html_e( 'Header', 'aehf' ); ?></option>
			<option value="footer" <?php selected( $current_type, 'footer' ); ?>><?php esc_html_e( 'Footer', 'aehf' ); ?></option>
		</select>
		<?php if ( $is_active && 'publish' === $post->post_status ) : ?>
			<p class="aehf-metabox-status">
				<span class="aehf-badge aehf-badge--active"><?php esc_html_e( 'Currently Active on Site', 'aehf' ); ?></span>
			</p>
		<?php endif; ?>
		<div class="aehf-metabox-help" style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #dcdcde;">
			<p style="margin: 0 0 6px;"><strong><?php esc_html_e( 'How to make this template active:', 'aehf' ); ?></strong></p>
			<ol style="margin: 0; padding-left: 18px; color: #50575e; font-size: 12px; line-height: 1.5;">
				<li><?php esc_html_e( 'Select Header or Footer above.', 'aehf' ); ?></li>
				<li><?php esc_html_e( 'Click Save Draft or Publish to save the type.', 'aehf' ); ?></li>
				<li><?php esc_html_e( 'Click Edit with Elementor, design your layout, and save.', 'aehf' ); ?></li>
				<li><?php esc_html_e( 'Publish (or Update) this template to activate it on your Astra site. Only one Header and one Footer are active at a time.', 'aehf' ); ?></li>
			</ol>
			<p class="description" style="margin-top: 8px;">
				<?php esc_html_e( 'To deactivate it, switch its status to Draft, move it to Trash, or publish another template with the same type.', 'aehf' ); ?>
			</p>
		</div>
		<?php
	}

	public function save_meta( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if (
			! isset( $_POST[ self::NONCE_NAME ] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION )
		) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['aehf_template_type'] ) ) {
			return;
		}

		$type    = sanitize_text_field( wp_unslash( $_POST['aehf_template_type'] ) );
		$allowed = [ 'header', 'footer', '' ];

		if ( ! in_array( $type, $allowed, true ) ) {
			return;
		}

		update_post_meta( $post_id, self::META_KEY, $type );
		$this->sync_active_options( $post_id, $type, get_post_status( $post_id ) );
	}

	public function handle_status_change( string $new_status, string $old_status, \WP_Post $post ): void {
		if ( CPT::POST_TYPE !== $post->post_type || $new_status === $old_status ) {
			return;
		}

		$type = (string) get_post_meta( $post->ID, self::META_KEY, true );
		$this->sync_active_options( $post->ID, $type, $new_status );
	}

	public function handle_post_removal( int $post_id ): void {
		if ( (int) get_option( self::OPTION_HEADER, 0 ) === $post_id ) {
			delete_option( self::OPTION_HEADER );
		}
		if ( (int) get_option( self::OPTION_FOOTER, 0 ) === $post_id ) {
			delete_option( self::OPTION_FOOTER );
		}
	}

	private function sync_active_options( int $post_id, string $type, string $status ): void {
		// Clear the previous option if the template type was changed from Header to Footer or vice versa.
		if ( 'header' !== $type && (int) get_option( self::OPTION_HEADER, 0 ) === $post_id ) {
			delete_option( self::OPTION_HEADER );
		}
		if ( 'footer' !== $type && (int) get_option( self::OPTION_FOOTER, 0 ) === $post_id ) {
			delete_option( self::OPTION_FOOTER );
		}

		if ( 'publish' === $status ) {
			if ( 'header' === $type ) {
				update_option( self::OPTION_HEADER, $post_id, true );
			} elseif ( 'footer' === $type ) {
				update_option( self::OPTION_FOOTER, $post_id, true );
			}
		} else {
			if ( (int) get_option( self::OPTION_HEADER, 0 ) === $post_id ) {
				delete_option( self::OPTION_HEADER );
			}
			if ( (int) get_option( self::OPTION_FOOTER, 0 ) === $post_id ) {
				delete_option( self::OPTION_FOOTER );
			}
		}
	}
}