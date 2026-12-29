<?php
namespace PublishRankSEO\MediaLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Local-first image delivery and metadata helpers.
 *
 * This module never rewrites or replaces Media Library files automatically.
 */
final class ImageOptimization {
	public function register() {
		add_filter( 'wp_content_img_tag', array( $this, 'delivery_attributes' ), 20, 3 );
	}

	public function delivery_attributes( $html, $context, $attachment_id ) {
		unset( $context, $attachment_id );
		if ( ! get_option( 'publishrank_image_optimizer_enabled', true ) ) {
			return $html;
		}
		if ( get_option( 'publishrank_image_lazy_loading', true ) && false === strpos( (string) $html, ' loading=' ) ) {
			$html = str_replace( '<img ', '<img loading="lazy" ', (string) $html );
		}
		if ( get_option( 'publishrank_image_async_decoding', true ) && false === strpos( (string) $html, ' decoding=' ) ) {
			$html = str_replace( '<img ', '<img decoding="async" ', (string) $html );
		}
		return $html;
	}

	public static function suggested_alt( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$title = trim( (string) get_the_title( $attachment_id ) );
		$file = get_attached_file( $attachment_id );
		$filename = $file ? pathinfo( $file, PATHINFO_FILENAME ) : '';
		$candidate = $title;
		$generic_title = preg_match( '/^(?:img|dsc|dscf|scan|screenshot)[-_ ]?\d{2,}/i', $candidate );
		if ( '' === $candidate || $generic_title ) {
			$candidate = str_replace( array( '-', '_' ), ' ', $filename );
			$candidate = preg_replace( '/\b(?:img|dsc|dscf|scan)\b[\s_-]*\d*\b/i', '', $candidate );
		}
		$candidate = preg_replace( '/\s+/', ' ', (string) $candidate );
		$candidate = trim( sanitize_text_field( $candidate ) );
		if ( in_array( strtolower( $candidate ), array( '', 'image', 'photo', 'screenshot' ), true ) ) {
			return '';
		}
		return ucfirst( substr( $candidate, 0, 160 ) );
	}

	public static function audit( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$file = get_attached_file( $attachment_id );
		$size = $file && is_readable( $file ) ? (int) filesize( $file ) : 0;
		$meta = wp_get_attachment_metadata( $attachment_id );
		$width = is_array( $meta ) && ! empty( $meta['width'] ) ? (int) $meta['width'] : 0;
		$height = is_array( $meta ) && ! empty( $meta['height'] ) ? (int) $meta['height'] : 0;
		$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
		$max_width = (int) get_option( 'publishrank_image_max_width', 2000 );
		$issues = array();
		if ( '' === $alt ) {
			$issues[] = 'missing_alt';
		}
		if ( $size > 350000 ) {
			$issues[] = 'oversized';
		}
		if ( $width > $max_width ) {
			$issues[] = 'oversized_dimensions';
		}
		$extension = $file ? strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) : '';
		if ( '' !== $extension && ! in_array( $extension, array( 'webp', 'avif' ), true ) ) {
			$issues[] = 'format';
		}
		$score = 100 - ( count( $issues ) * 18 );
		return array(
			'size' => $size,
			'width' => $width,
			'height' => $height,
			'extension' => $extension,
			'alt' => $alt,
			'suggestion' => self::suggested_alt( $attachment_id ),
			'issues' => $issues,
			'score' => max( 0, $score ),
		);
	}
}
