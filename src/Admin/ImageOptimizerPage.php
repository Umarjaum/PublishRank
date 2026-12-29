<?php
namespace PublishRankSEO\Admin;

use PublishRankSEO\Core\Branding;

defined( 'ABSPATH' ) || exit;

final class ImageOptimizerPage {
	const SLUG = 'publishrank-image-optimizer';
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 14 );
		add_action( 'admin_post_publishrank_optimize_image', array( $this, 'optimize' ) );
		add_action( 'admin_post_publishrank_apply_image_alt', array( $this, 'apply_alt' ) );
		add_action( 'admin_post_publishrank_save_image_metadata', array( $this, 'save_metadata' ) );
	}
	public function menu() {
		add_submenu_page( Branding::MENU_SLUG, __( 'Image Optimizer', 'publishrank' ), __( 'Image Optimizer', 'publishrank' ), 'upload_files', self::SLUG, array( $this, 'page' ) ); }
	public function page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return; }
		$items = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		echo '<div class="wrap">';
		AdminAssets::header( __( 'Image Optimizer', 'publishrank' ), __( 'Prepare image assets for Google Discover, Google News, Core Web Vitals and social previews.', 'publishrank' ) );
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Thanks for choosing PublishRank.', 'publishrank' ) . '</strong> ' . esc_html__( 'Use this tool to review oversized images before they reach your newsroom templates. Originals are retained when an optimized derivative is created.', 'publishrank' ) . '</p></div>';
		$audits = array();
		foreach ( $items as $attachment ) {
			$audits[ $attachment->ID ] = \PublishRankSEO\MediaLinks\ImageOptimization::audit( $attachment->ID );
		}
		$total_score = count( $audits ) ? (int) round( array_sum( array_column( $audits, 'score' ) ) / count( $audits ) ) : 100;
		$missing_alt = count( array_filter( $audits, static function ( $audit ) { return in_array( 'missing_alt', $audit['issues'], true ); } ) );
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Image SEO 2.0 audit', 'publishrank' ) . '</strong> · ' . esc_html( sprintf( __( 'Average score: %d/100 · %d images need alt text.', 'publishrank' ), $total_score, $missing_alt ) ) . '</p></div>';
		/* translators: %1$d: number of px; %2$d: numeric count or measurement described by the message; %3$s: preferred image format. */
		echo '<p>' . esc_html( sprintf( __( 'Current policy: maximum width %1$d px, quality %2$d, preferred format %3$s.', 'publishrank' ), (int) get_option( 'publishrank_image_max_width', 2000 ), (int) get_option( 'publishrank_image_quality', 82 ), strtoupper( (string) get_option( 'publishrank_image_format', 'webp' ) ) ) ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Image', 'publishrank' ) . '</th><th>' . esc_html__( 'File', 'publishrank' ) . '</th><th>' . esc_html__( 'SEO health', 'publishrank' ) . '</th><th>' . esc_html__( 'Alt text', 'publishrank' ) . '</th><th>' . esc_html__( 'Recommendation', 'publishrank' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $items as $attachment ) {
			$info = $this->info( $attachment->ID );
			$audit = $audits[ $attachment->ID ];
			$rights = \PublishRankSEO\MediaLinks\ImageRights::stored( $attachment->ID );
			$alt_action = '';
			if ( '' === $audit['alt'] && '' !== $audit['suggestion'] ) {
				$alt_action = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="publishrank_apply_image_alt" /><input type="hidden" name="attachment_id" value="' . esc_attr( $attachment->ID ) . '" />' . wp_nonce_field( 'publishrank_apply_image_alt_' . $attachment->ID, '_wpnonce', true, false ) . '<button class="button" type="submit">' . esc_html__( 'Apply suggestion', 'publishrank' ) . '</button></form>';
			}
			$thumbnail = (string) wp_get_attachment_image_url( $attachment->ID, 'thumbnail', true );
			echo '<tr><td>' . ( $thumbnail ? '<img src="' . esc_url( $thumbnail ) . '" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:4px" /><br>' : '' ) . '<strong>' . esc_html( get_the_title( $attachment ) ) . '</strong></td><td>' . esc_html( $info['size'] ) . ' KB · ' . esc_html( $info['format'] ) . '<br>' . esc_html( $info['dimensions'] ) . '</td><td><strong>' . esc_html( (string) $audit['score'] ) . '/100</strong></td><td>' . ( '' !== $audit['alt'] ? esc_html( $audit['alt'] ) : '<em>' . esc_html__( 'Missing', 'publishrank' ) . '</em><br><code>' . esc_html( $audit['suggestion'] ) . '</code>' . $alt_action ) . '</td><td>' . esc_html( $info['recommendation'] ) . '</td><td>' . ( $info['needs'] ? '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="publishrank_optimize_image" /><input type="hidden" name="attachment_id" value="' . esc_attr( $attachment->ID ) . '" />' . wp_kses(
				wp_nonce_field( 'publishrank_optimize_image_' . $attachment->ID, '_wpnonce', true, false ),
				array(
					'input' => array(
						'type'  => true,
						'name'  => true,
						'value' => true,
					),
				)
			) . '<label>' . esc_html__( 'Width', 'publishrank' ) . ' <input name="max_width" type="number" min="320" max="4000" value="' . esc_attr( (string) get_option( 'publishrank_image_max_width', 2000 ) ) . '" style="width:72px"></label><br><label>' . esc_html__( 'Quality', 'publishrank' ) . ' <input name="quality" type="number" min="50" max="95" value="' . esc_attr( (string) get_option( 'publishrank_image_quality', 82 ) ) . '" style="width:62px"></label><br><select name="format"><option value="webp">WebP</option><option value="jpeg">JPEG</option><option value="preserve">' . esc_html__( 'Preserve', 'publishrank' ) . '</option></select><br><select name="rotate"><option value="0">' . esc_html__( 'No rotation', 'publishrank' ) . '</option><option value="90">90°</option><option value="180">180°</option><option value="270">270°</option></select> <select name="flip"><option value="">' . esc_html__( 'No flip', 'publishrank' ) . '</option><option value="horizontal">' . esc_html__( 'Flip horizontal', 'publishrank' ) . '</option><option value="vertical">' . esc_html__( 'Flip vertical', 'publishrank' ) . '</option></select><br><button class="button button-primary" type="submit">' . esc_html__( 'Create edited copy', 'publishrank' ) . '</button></form>' : '<span class="dashicons dashicons-yes-alt" aria-label="' . esc_attr__( 'Optimized', 'publishrank' ) . '"></span>' ) . '<details style="margin-top:8px"><summary>' . esc_html__( 'Edit image SEO metadata', 'publishrank' ) . '</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="publishrank_save_image_metadata"><input type="hidden" name="attachment_id" value="' . esc_attr( $attachment->ID ) . '">' . wp_nonce_field( 'publishrank_save_image_metadata_' . $attachment->ID, '_wpnonce', true, false ) . '<p><label>' . esc_html__( 'Alt text', 'publishrank' ) . '<textarea name="alt" rows="2" style="width:100%">' . esc_textarea( $audit['alt'] ) . '</textarea></label></p><p><label>' . esc_html__( 'Title', 'publishrank' ) . '<input name="title" type="text" value="' . esc_attr( get_the_title( $attachment ) ) . '" style="width:100%"></label></p><p><label>' . esc_html__( 'Caption', 'publishrank' ) . '<textarea name="caption" rows="2" style="width:100%">' . esc_textarea( $attachment->post_excerpt ) . '</textarea></label></p><p><label>' . esc_html__( 'Description', 'publishrank' ) . '<textarea name="description" rows="3" style="width:100%">' . esc_textarea( $attachment->post_content ) . '</textarea></label></p><p><label>' . esc_html__( 'Creator', 'publishrank' ) . '<input name="creator" type="text" value="' . esc_attr( $rights['creator'] ) . '" style="width:100%"></label></p><p><label>' . esc_html__( 'Credit', 'publishrank' ) . '<input name="credit" type="text" value="' . esc_attr( $rights['credit'] ) . '" style="width:100%"></label></p><p><label>' . esc_html__( 'Copyright', 'publishrank' ) . '<input name="copyright" type="text" value="' . esc_attr( $rights['copyright'] ) . '" style="width:100%"></label></p><p><label>' . esc_html__( 'License URL', 'publishrank' ) . '<input name="license" type="url" value="' . esc_attr( $rights['license'] ) . '" style="width:100%"></label></p><p><label>' . esc_html__( 'License page', 'publishrank' ) . '<input name="license_page" type="url" value="' . esc_attr( $rights['license_page'] ) . '" style="width:100%"></label></p><button class="button" type="submit">' . esc_html__( 'Save metadata', 'publishrank' ) . '</button></form></details></td></tr>'; }
		echo '</tbody></table></div>';
	}
	private function info( $id ) {
		$file  = get_attached_file( $id );
		$size  = $file && is_readable( $file ) ? filesize( $file ) : 0;
		$meta  = wp_get_attachment_metadata( $id );
		$w     = (int) ( $meta['width'] ?? 0 );
		$h     = (int) ( $meta['height'] ?? 0 );
		$ext   = $file ? strtoupper( pathinfo( $file, PATHINFO_EXTENSION ) ) : '';
		$needs = ( $size > 350000 || $w > (int) get_option( 'publishrank_image_max_width', 2000 ) || ( 'WEBP' !== $ext && 'AVIF' !== $ext ) );
		return array(
			'size'           => (string) round( $size / 1024 ),
			'dimensions'     => $w . ' × ' . $h,
			'format'         => ! empty( $ext ) ? $ext : '—',
			'needs'          => $needs,
			'recommendation' => $needs ? __( 'Resize, compress, or convert before publishing.', 'publishrank' ) : __( 'Within the configured policy.', 'publishrank' ),
		);
	}
	public function apply_alt() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The attachment ID selects the action nonce, which is verified below.
		$id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
		AdminAssets::guard( 'publishrank_apply_image_alt_' . $id, 'upload_files' );
		check_admin_referer( 'publishrank_apply_image_alt_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You cannot update this image.', 'publishrank' ) );
		}
		if ( '' !== trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) {
			AdminAssets::done( self::SLUG, 'error', __( 'This image already has alt text. Existing alt text was not overwritten.', 'publishrank' ) );
		}
		$suggestion = \PublishRankSEO\MediaLinks\ImageOptimization::suggested_alt( $id );
		if ( '' === $suggestion ) {
			AdminAssets::done( self::SLUG, 'error', __( 'A safe local alt-text suggestion could not be generated.', 'publishrank' ) );
		}
		update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $suggestion ) );
		AdminAssets::done( self::SLUG, 'success', __( 'Image alt text applied. The existing value was empty and remains available for editor review.', 'publishrank' ) );
	}
	public function save_metadata() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The attachment ID selects the action nonce, which is verified below.
		$id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
		AdminAssets::guard( 'publishrank_save_image_metadata_' . $id, 'upload_files' );
		check_admin_referer( 'publishrank_save_image_metadata_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You cannot edit this image.', 'publishrank' ) );
		}
		$fields = array(
			'alt'         => isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : '',
			'title'       => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'caption'     => isset( $_POST['caption'] ) ? wp_kses_post( wp_unslash( $_POST['caption'] ) ) : '',
			'description' => isset( $_POST['description'] ) ? wp_kses_post( wp_unslash( $_POST['description'] ) ) : '',
			'credit'      => isset( $_POST['credit'] ) ? sanitize_text_field( wp_unslash( $_POST['credit'] ) ) : '',
			'creator'     => isset( $_POST['creator'] ) ? sanitize_text_field( wp_unslash( $_POST['creator'] ) ) : '',
			'copyright'   => isset( $_POST['copyright'] ) ? sanitize_text_field( wp_unslash( $_POST['copyright'] ) ) : '',
			'license'     => isset( $_POST['license'] ) ? esc_url_raw( wp_unslash( $_POST['license'] ) ) : '',
			'license_page'=> isset( $_POST['license_page'] ) ? esc_url_raw( wp_unslash( $_POST['license_page'] ) ) : '',
		);
		$result = \PublishRankSEO\MediaLinks\PostImages::update_metadata( $id, $fields );
		if ( is_wp_error( $result ) ) {
			AdminAssets::done( self::SLUG, 'error', $result->get_error_message() );
		}
		AdminAssets::done( self::SLUG, 'success', __( 'Image title, alt text, caption, description and rights metadata saved.', 'publishrank' ) );
	}
	public function optimize() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The sanitized attachment ID selects the action nonce, which AdminAssets::guard validates before any change.
		$id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
		AdminAssets::guard( 'publishrank_optimize_image_' . $id, 'publishrank_bulk_edit' );
		check_admin_referer( 'publishrank_optimize_image_' . $id ); // Explicit nonce verification for the request data read below.
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You cannot optimize this image.', 'publishrank' ) ); }
		$file   = get_attached_file( $id );
		$editor = $file ? wp_get_image_editor( $file ) : new \WP_Error( 'missing_file' );
		if ( is_wp_error( $editor ) ) {
			AdminAssets::done( self::SLUG, 'error', __( 'The image editor could not open this file.', 'publishrank' ) ); }
		$size = $editor->get_size();
		$max  = isset( $_POST['max_width'] ) ? absint( wp_unslash( $_POST['max_width'] ) ) : (int) get_option( 'publishrank_image_max_width', 2000 );
		$max  = min( 4000, max( 320, $max ) );
		if ( ! empty( $size['width'] ) && $size['width'] > $max ) {
			$editor->resize( $max, null, false );
		}
		$quality = isset( $_POST['quality'] ) ? absint( wp_unslash( $_POST['quality'] ) ) : (int) get_option( 'publishrank_image_quality', 82 );
		$quality = min( 95, max( 50, $quality ) );
		$editor->set_quality( $quality );
		$rotate = isset( $_POST['rotate'] ) ? absint( wp_unslash( $_POST['rotate'] ) ) : 0;
		if ( in_array( $rotate, array( 90, 180, 270 ), true ) ) {
			$rotated = $editor->rotate( $rotate );
			if ( is_wp_error( $rotated ) ) {
				AdminAssets::done( self::SLUG, 'error', __( 'The image rotation could not be applied.', 'publishrank' ) );
			}
		}
		$flip = isset( $_POST['flip'] ) ? sanitize_key( wp_unslash( $_POST['flip'] ) ) : '';
		if ( in_array( $flip, array( 'horizontal', 'vertical' ), true ) ) {
			$flipped = $editor->flip( 'horizontal' === $flip, 'vertical' === $flip );
			if ( is_wp_error( $flipped ) ) {
				AdminAssets::done( self::SLUG, 'error', __( 'The image flip could not be applied.', 'publishrank' ) );
			}
		}
		$format = isset( $_POST['format'] ) ? sanitize_key( wp_unslash( $_POST['format'] ) ) : (string) get_option( 'publishrank_image_format', 'webp' );
		if ( ! in_array( $format, array( 'webp', 'jpeg', 'preserve' ), true ) ) {
			$format = 'preserve';
		}
		$mime   = 'preserve' === $format ? get_post_mime_type( $id ) : ( 'jpeg' === $format ? 'image/jpeg' : 'image/webp' );
		$dir    = pathinfo( $file, PATHINFO_DIRNAME );
		$base   = pathinfo( $file, PATHINFO_FILENAME ) . '-publishrank';
		$ext    = 'image/webp' === $mime ? 'webp' : ( 'image/jpeg' === $mime ? 'jpg' : strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) );
		$target = wp_unique_filename( $dir, $base . '.' . $ext );
		$saved  = $editor->save( trailingslashit( $dir ) . $target, $mime );
		if ( is_wp_error( $saved ) ) {
			AdminAssets::done( self::SLUG, 'error', __( 'The optimized derivative could not be created.', 'publishrank' ) ); }
		$target_path = trailingslashit( $dir ) . $target;
		update_attached_file( $id, $target_path );
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $target_path ) );
		AdminAssets::done( self::SLUG, 'success', __( 'Optimized image copy created and attached. The original file remains on disk.', 'publishrank' ) );
	}
}
