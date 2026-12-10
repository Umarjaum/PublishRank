<?php
/**
 * Minor edit (2.28.0): fix a typo in a published article without presenting it as freshly updated.
 *
 * WordPress moves the "last modified" date on every save, so correcting one letter makes the article's
 * schema dateModified, sitemap <lastmod>, og:updated_time and "Updated" label all claim a new update.
 * With "Minor edit" ticked for one save, PublishRank keeps the date of the last real update.
 *
 * - One save only: the tick is never stored as a setting and clears itself after the save.
 * - Published content only; the publication date is never touched.
 * - Never applies when the save changes the headline, the publication date or the status.
 * - Every use is recorded on the post (who and when) so editors can audit it.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Newsroom;

use PublishRankSEO\Core\Branding;
use PublishRankSEO\Meta\PostMeta;

defined( 'ABSPATH' ) || exit;

final class MinorEdit {
	const FIELD     = 'publishrank_minor_edit';
	const NONCE     = 'publishrank_minor_edit_nonce';
	const LOG_META  = '_publishrank_minor_edits';
	const LOG_MAX   = 20;
	const CARRY_TTL = 60;

	/** @var array<int,bool> Post IDs whose current REST save asked for a minor edit. */
	private static $requested = array();

	public function register() {
		add_filter( 'wp_insert_post_data', array( $this, 'keep_modified' ), 99, 2 );
		add_action( 'init', array( $this, 'rest_hooks' ), 99 );
		add_action( 'rest_api_init', array( $this, 'rest_field' ) );
		if ( is_admin() ) {
			add_action( 'post_submitbox_misc_actions', array( $this, 'classic_checkbox' ) );
			add_action( 'enqueue_block_editor_assets', array( $this, 'block_assets' ) );
		}
	}

	/** Whether the feature is available (filterable so a site can switch it off). */
	public static function enabled() {
		return (bool) apply_filters( 'publishrank_minor_edit_enabled', true );
	}

	public function rest_hooks() {
		foreach ( PostMeta::post_types() as $type ) {
			add_filter( 'rest_pre_insert_' . $type, array( $this, 'capture_rest' ), 10, 2 );
			add_action( 'rest_after_insert_' . $type, array( $this, 'forget_rest' ), 99 );
		}
	}

	/** The block editor sends the tick as a top-level field; it always reads back false (one save only). */
	public function rest_field() {
		register_rest_field(
			PostMeta::post_types(),
			self::FIELD,
			array(
				'get_callback'    => '__return_false',
				'update_callback' => '__return_true',
				'schema'          => array(
					'description' => __( 'Keep the last modified date for this save (minor edit).', 'publishrank' ),
					'type'        => 'boolean',
					'context'     => array( 'edit' ),
				),
			)
		);
	}

	/**
	 * Remember that this REST save asked for a minor edit.
	 *
	 * @param \stdClass        $prepared Prepared post.
	 * @param \WP_REST_Request $request  Request.
	 * @return \stdClass
	 */
	public function capture_rest( $prepared, $request ) {
		$id = isset( $prepared->ID ) ? (int) $prepared->ID : 0;
		if ( $id && self::enabled() && rest_sanitize_boolean( $request->get_param( self::FIELD ) ) ) {
			self::$requested[ $id ] = true;
			// The block editor saves other plugins' meta boxes in a second request right after this one.
			set_transient( self::carry_key( $id ), 1, self::CARRY_TTL );
		}
		return $prepared;
	}

	/** The tick belongs to one save: forget it once the REST save is complete. */
	public function forget_rest( $post ) {
		if ( $post instanceof \WP_Post ) {
			unset( self::$requested[ (int) $post->ID ] );
		}
	}

	private static function carry_key( $post_id ) {
		return 'pr_minor_' . (int) $post_id . '_' . (int) get_current_user_id();
	}

	/** Whether the save in progress asked for a minor edit. */
	private static function asked( $post_id ) {
		if ( ! empty( self::$requested[ $post_id ] ) ) {
			return true;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- the nonce is verified below; meta-box-loader is a core flag.
		if ( isset( $_POST[ self::FIELD ], $_POST[ self::NONCE ] ) && '1' === (string) wp_unslash( $_POST[ self::FIELD ] ) ) {
			return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::FIELD . '_' . $post_id );
		}
		if ( isset( $_REQUEST['meta-box-loader'] ) && get_transient( self::carry_key( $post_id ) ) ) {
			return true;
		}
		// phpcs:enable
		return false;
	}

	/**
	 * Keep post_modified for a minor edit.
	 *
	 * @param array $data    Slashed post data about to be written.
	 * @param array $postarr Raw post array.
	 * @return array
	 */
	public function keep_modified( $data, $postarr ) {
		$id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		if ( ! $id || ! self::enabled() || ! is_array( $data ) || empty( $data['post_type'] ) || 'revision' === $data['post_type'] ) {
			return $data;
		}
		if ( ! in_array( (string) $data['post_type'], PostMeta::post_types(), true ) || ! self::asked( $id ) ) {
			return $data;
		}
		$before = get_post( $id );
		if ( ! $before instanceof \WP_Post || 'publish' !== $before->post_status || ! isset( $data['post_status'] ) || 'publish' !== $data['post_status'] ) {
			return $data;
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return $data;
		}
		// A new headline or a new publication date is not a minor edit.
		if ( isset( $data['post_title'] ) && wp_unslash( $data['post_title'] ) !== $before->post_title ) {
			return $data;
		}
		if ( isset( $data['post_date_gmt'] ) && '0000-00-00 00:00:00' !== $data['post_date_gmt'] && $data['post_date_gmt'] !== $before->post_date_gmt ) {
			return $data;
		}
		$data['post_modified']     = $before->post_modified;
		$data['post_modified_gmt'] = $before->post_modified_gmt;
		self::log( $id );
		return $data;
	}

	/** Record who used the option and when (newest first, bounded). */
	private static function log( $post_id ) {
		$log = get_post_meta( $post_id, self::LOG_META, true );
		$log = is_array( $log ) ? $log : array();
		$now = time();
		if ( isset( $log[0]['time'], $log[0]['user'] ) && (int) $log[0]['user'] === get_current_user_id() && $now - (int) $log[0]['time'] < self::CARRY_TTL ) {
			return; // The follow-up meta box request of the same save.
		}
		array_unshift( $log, array( 'time' => $now, 'user' => get_current_user_id() ) );
		update_post_meta( $post_id, self::LOG_META, array_slice( $log, 0, self::LOG_MAX ) );
	}

	/** Audit trail for a post. @return array<int,array{time:int,user:int}> */
	public static function history( $post_id ) {
		$log = get_post_meta( (int) $post_id, self::LOG_META, true );
		return is_array( $log ) ? $log : array();
	}

	/** Classic Editor: a tick in the Publish box of published content. */
	public function classic_checkbox( $post ) {
		if ( ! $post instanceof \WP_Post || ! self::enabled() || 'publish' !== $post->post_status || ! in_array( $post->post_type, PostMeta::post_types(), true ) ) {
			return;
		}
		wp_nonce_field( self::FIELD . '_' . $post->ID, self::NONCE, false );
		echo '<div class="misc-pub-section pr-minor-edit"><label><input type="checkbox" name="' . esc_attr( self::FIELD ) . '" value="1"> ' . esc_html__( 'Minor edit: keep the “Last updated” date', 'publishrank' ) . '</label>';
		echo '<p class="description" style="margin:4px 0 0">' . esc_html__( 'For typo fixes. Applies to this save only.', 'publishrank' ) . '</p></div>';
	}

	public function block_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! self::enabled() || ! $screen || ! in_array( (string) $screen->post_type, PostMeta::post_types(), true ) ) {
			return;
		}
		$file = PUBLISHRANK_SEO_PATH . 'assets/js/minor-edit.js';
		wp_enqueue_script( 'publishrank-minor-edit', Branding::asset_url( 'js/minor-edit.js' ), array( 'wp-plugins', 'wp-element', 'wp-data', 'wp-components', 'wp-i18n', 'wp-editor' ), Branding::version() . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' ), true );
		wp_set_script_translations( 'publishrank-minor-edit', 'publishrank' );
	}
}
