<?php
/**
 * Collectors that feed the Issue Resolution Centre from existing PublishRank data (3.1): redirect rules,
 * the Media Library, Search Console data and topic clusters. Each collector is bounded and idempotent.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Redirect\RedirectStore;

defined( 'ABSPATH' ) || exit;

final class Diagnostics {
	/** Run every collector. @return array<string,array> stats per source. */
	public static function run_all() {
		return array(
			'redirects' => Issues::sync_source( 'redirects', self::redirect_rules( RedirectStore::all() ) ),
			'media'     => Issues::sync_source( 'media', self::media() ),
			'search'    => Issues::sync_source( 'search', self::search() ),
			'clusters'  => Issues::sync_source( 'clusters', self::clusters() ),
		);
	}

	/**
	 * Chains and loops among literal redirect rules (regex rules are skipped: their targets depend on the request).
	 * Pure: takes the rules, returns issues.
	 *
	 * @param array<int,array<string,mixed>> $rules
	 */
	public static function redirect_rules( array $rules ) {
		$map = array();
		foreach ( $rules as $r ) {
			if ( ! empty( $r['regex'] ) || ( isset( $r['enabled'] ) && ! $r['enabled'] ) || empty( $r['source'] ) || ! isset( $r['target'] ) ) {
				continue;
			}
			$map[ self::path( $r['source'] ) ] = array( 'target' => (string) $r['target'], 'id' => isset( $r['id'] ) ? $r['id'] : 0, 'source' => (string) $r['source'] );
		}
		$issues = array();
		foreach ( $map as $src => $rule ) {
			$seen  = array( $src => true );
			$chain = array( $rule['source'] );
			$cur   = self::path( $rule['target'] );
			$loop  = false;
			$hops  = 0;
			while ( isset( $map[ $cur ] ) && $hops < 10 ) {
				$chain[] = $map[ $cur ]['source'];
				++$hops;
				if ( isset( $seen[ $cur ] ) ) {
					$loop = true;
					break;
				}
				$seen[ $cur ] = true;
				$cur          = self::path( $map[ $cur ]['target'] );
			}
			if ( $loop ) {
				$issues[] = array( 'type' => 'redirect_rule_loop', 'url' => home_url( $rule['source'] ), 'object_id' => (int) $rule['id'], 'evidence' => array( 'chain' => $chain ) );
			} elseif ( $hops >= 1 ) {
				$final    = $cur;
				$issues[] = array( 'type' => 'redirect_rule_chain', 'url' => home_url( $rule['source'] ), 'object_id' => (int) $rule['id'], 'evidence' => array( 'chain' => $chain, 'final' => $final, 'hops' => $hops + 1 ) );
			}
		}
		return $issues;
	}

	private static function path( $value ) {
		$p    = wp_parse_url( (string) $value );
		$home = wp_parse_url( home_url() );
		if ( ! empty( $p['host'] ) && ! empty( $home['host'] ) && strtolower( $p['host'] ) !== strtolower( $home['host'] ) ) {
			return (string) $value; // external target: never a rule source.
		}
		return '/' . trim( isset( $p['path'] ) ? $p['path'] : (string) $value, '/' );
	}

	/** Media Library images: missing alt text, very large originals, camera-default file names (bounded). */
	public static function media( $limit = 400 ) {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => $limit,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$issues = array();
		foreach ( $ids as $id ) {
			$url  = (string) wp_get_attachment_url( $id );
			$file = basename( (string) get_attached_file( $id ) );
			$alt  = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			if ( '' === $alt ) {
				$issues[] = array( 'type' => 'media_alt_missing', 'url' => $url, 'object_id' => $id, 'evidence' => array( 'file' => $file, 'suggestion' => self::alt_suggestion( $id ), 'used_in' => (int) wp_get_post_parent_id( $id ) ) );
			}
			$meta = wp_get_attachment_metadata( $id );
			$size = is_array( $meta ) && ! empty( $meta['filesize'] ) ? (int) $meta['filesize'] : 0;
			if ( $size > 500 * KB_IN_BYTES ) {
				$issues[] = array( 'type' => 'media_oversized', 'url' => $url, 'object_id' => $id, 'evidence' => array( 'file' => $file, 'size' => size_format( $size ), 'dimensions' => isset( $meta['width'], $meta['height'] ) ? $meta['width'] . '×' . $meta['height'] : '' ) );
			}
			if ( preg_match( '/^(img|dsc|dscn|pxl|image|photo|screenshot|screen shot|whatsapp image|untitled|download|unnamed)[\s_\-]*[\d\s_\-().]*\.[a-z0-9]+$/i', $file ) || preg_match( '/^[\d_\-]+\.[a-z0-9]+$/i', $file ) ) {
				$issues[] = array( 'type' => 'media_filename', 'url' => $url, 'object_id' => $id, 'confidence' => 'inferred', 'evidence' => array( 'file' => $file ) );
			}
		}
		return $issues;
	}

	/**
	 * An alt-text suggestion taken only from text an editor already wrote for the image: its caption, then its
	 * title when that is not a file name. Empty when neither exists — nothing is invented.
	 */
	public static function alt_suggestion( $attachment_id ) {
		$caption = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $attachment_id ) ) );
		if ( '' !== $caption ) {
			return Text::cut( $caption, 125 );
		}
		$title = trim( (string) get_the_title( $attachment_id ) );
		$file  = pathinfo( (string) get_attached_file( $attachment_id ), PATHINFO_FILENAME );
		if ( '' !== $title && Text::lower( $title ) !== Text::lower( $file ) && ! preg_match( '/^(img|dsc|pxl|image|screenshot)[\s_\-]*\d+/i', $title ) && count( Text::tokens( $title ) ) >= 2 ) {
			return Text::cut( $title, 125 );
		}
		return '';
	}

	/** Approve a suggested alt text for an image that has none. Existing alt text is never overwritten. */
	public static function approve_alt( $attachment_id, $alt ) {
		if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
			return new \WP_Error( 'publishrank_forbidden', __( 'You do not have permission to edit this image.', 'publishrank' ), array( 'status' => 403 ) );
		}
		if ( '' !== trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) ) {
			return new \WP_Error( 'publishrank_alt_exists', __( 'This image already has alt text. It was not changed.', 'publishrank' ), array( 'status' => 409 ) );
		}
		$alt = trim( sanitize_text_field( (string) $alt ) );
		if ( '' === $alt ) {
			return new \WP_Error( 'publishrank_alt_empty', __( 'Enter the alt text to save.', 'publishrank' ), array( 'status' => 400 ) );
		}
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( $alt ) );
		Store::audit( 'alt_approve', 'attachment ' . (int) $attachment_id );
		return true;
	}

	/** Search-derived issues: decaying pages, competing pages and under-clicked snippets. */
	public static function search() {
		$issues = array();
		foreach ( array_slice( Search::decay_report(), 0, 100 ) as $d ) {
			$issues[] = array( 'type' => 'content_decay', 'url' => $d['page'], 'object_id' => (int) url_to_postid( $d['page'] ), 'evidence' => array( 'change' => $d['verdict']['change'], 'signals' => $d['verdict']['signals'], 'reasons' => $d['verdict']['reasons'] ) );
		}
		$pair = Search::pair();
		if ( $pair['cur'] ) {
			foreach ( QueryIntel::cannibalisation( Search::qp_rows( $pair['cur'], 5000 ), home_url( '/' ) ) as $c ) {
				if ( 'review' !== $c['verdict'] ) {
					continue;
				}
				$issues[] = array( 'type' => 'query_competition', 'url' => $c['pages'][0]['page'], 'extra' => $c['query'], 'confidence' => 'inferred', 'evidence' => array( 'query' => $c['query'], 'reason' => $c['reason'], 'pages' => wp_list_pluck( $c['pages'], 'page' ) ) );
				if ( count( $issues ) > 250 ) {
					break;
				}
			}
		}
		foreach ( Snippets::candidates( 50 ) as $s ) {
			$issues[] = array( 'type' => 'low_ctr_snippet', 'url' => $s['page'], 'object_id' => $s['post_id'], 'evidence' => array( 'impressions' => $s['impressions'], 'clicks' => $s['clicks'], 'position' => round( $s['position'], 1 ), 'ctr' => round( $s['ctr'] * 100, 2 ) . '%' ) );
		}
		return $issues;
	}

	/** Missing pillar links inside saved clusters. */
	public static function clusters() {
		$issues = array();
		foreach ( Clusters::all() as $c ) {
			$a = Clusters::analyse( $c );
			foreach ( $a['missing'] as $m ) {
				$issues[] = array( 'type' => 'cluster_link_missing', 'url' => (string) get_permalink( $m['from'] ), 'object_id' => (int) $m['from'], 'extra' => $c['id'] . ':' . $m['to'], 'confidence' => 'inferred', 'evidence' => array( 'cluster' => $c['name'], 'link_to' => (string) get_permalink( $m['to'] ), 'target_title' => get_the_title( $m['to'] ) ) );
			}
		}
		return $issues;
	}

	/**
	 * Automatic fix for a redirect rule that points at another rule: retarget it to the final address.
	 * The previous target is returned so the action can be undone.
	 *
	 * @return array{old:string,new:string}|\WP_Error
	 */
	public static function flatten_redirect( array $issue ) {
		if ( ! \PublishRankSEO\Core\Capabilities::can( 'manage_redirects' ) ) {
			return new \WP_Error( 'publishrank_forbidden', __( 'You do not have permission to change redirects.', 'publishrank' ), array( 'status' => 403 ) );
		}
		$id   = (int) $issue['object_id'];
		$repo = '\\PublishRankSEO\\Redirect\\RedirectRepository';
		if ( ! $id || ! class_exists( $repo ) || ! RedirectStore::v2() ) {
			return new \WP_Error( 'publishrank_fix_unavailable', __( 'This redirect cannot be changed automatically here. Edit the rule on the Redirects screen.', 'publishrank' ), array( 'status' => 409 ) );
		}
		$row = call_user_func( array( $repo, 'get' ), $id );
		if ( ! $row ) {
			return new \WP_Error( 'publishrank_fix_unavailable', __( 'The redirect rule no longer exists.', 'publishrank' ), array( 'status' => 404 ) );
		}
		$old = (string) $row['target'];
		// Re-saving runs the redirect engine's own chain flattening and records one history batch, so the
		// change can be rolled back from Redirects → History like any other redirect edit.
		call_user_func( array( $repo, 'begin_batch' ), 'Issue Centre: point redirect at its final address' );
		$res = call_user_func( array( $repo, 'save' ), $row, $id, true );
		call_user_func( array( $repo, 'end_batch' ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$after = call_user_func( array( $repo, 'get' ), $id );
		$final = $after ? (string) $after['target'] : $old;
		if ( $final === $old ) {
			return new \WP_Error( 'publishrank_fix_noop', __( 'The rule already points at its final address.', 'publishrank' ), array( 'status' => 409 ) );
		}
		Store::audit( 'redirect_flatten', 'rule ' . $id . ' ' . $old . ' → ' . $final );
		return array( 'old' => $old, 'new' => $final );
	}
}
