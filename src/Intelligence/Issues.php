<?php
/**
 * SEO Issue Resolution Centre store (3.1). One row per underlying problem: the fingerprint is built from the
 * issue type and the affected URL/object, so the same problem reported by several diagnostics (or by several
 * crawls) is stored once and only its "last seen" time moves. Each row keeps its evidence and a history of
 * status changes.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Core\Database;

defined( 'ABSPATH' ) || exit;

final class Issues {
	/**
	 * Issue catalogue: label, area, default severity, explanation, recommended correction, automatic fix key.
	 *
	 * @return array<string,array{label:string,area:string,severity:string,explain:string,fix:string,auto:string}>
	 */
	public static function types() {
		$t = array(
			'http_error'            => array( __( 'Page returns an error', 'publishrank' ), 'technical', 'critical', __( 'The URL answered with a 4xx or 5xx status, so visitors and search engines cannot load it.', 'publishrank' ), __( 'Restore the page, or redirect the address to the closest relevant page.', 'publishrank' ), '' ),
			'broken_internal_link'  => array( __( 'Broken internal link', 'publishrank' ), 'technical', 'critical', __( 'A link on your own site points to an address that returns an error.', 'publishrank' ), __( 'Edit the linking page and correct or remove the link.', 'publishrank' ), '' ),
			'redirect_chain'        => array( __( 'Redirect chain', 'publishrank' ), 'technical', 'warning', __( 'The address redirects more than once before reaching a page. Every hop slows visitors and crawlers.', 'publishrank' ), __( 'Point the first redirect, and the links to it, straight at the final address.', 'publishrank' ), '' ),
			'redirect_loop'         => array( __( 'Redirect loop', 'publishrank' ), 'technical', 'critical', __( 'The redirects lead back to an address already visited, so the page can never load.', 'publishrank' ), __( 'Remove or correct one of the redirects in the loop.', 'publishrank' ), '' ),
			'redirect_rule_chain'   => array( __( 'Redirect rule points to another redirect', 'publishrank' ), 'technical', 'warning', __( 'A PublishRank redirect rule sends visitors to an address that another rule redirects again.', 'publishrank' ), __( 'Change the first rule so it targets the final address.', 'publishrank' ), 'flatten_redirect' ),
			'redirect_rule_loop'    => array( __( 'Redirect rules form a loop', 'publishrank' ), 'technical', 'critical', __( 'Two or more PublishRank redirect rules send visitors round in a circle.', 'publishrank' ), __( 'Delete or correct one of the rules.', 'publishrank' ), '' ),
			'internal_link_redirect' => array( __( 'Internal link goes through a redirect', 'publishrank' ), 'technical', 'info', __( 'A link on your site points to an address that redirects. It works, but costs a hop.', 'publishrank' ), __( 'Update the link to the final address.', 'publishrank' ), '' ),
			'canonical_mismatch'    => array( __( 'Canonical points to a different address', 'publishrank' ), 'technical', 'warning', __( 'The page tells search engines that another address is the main version. That is correct for duplicates and wrong for unique pages.', 'publishrank' ), __( 'Confirm that the canonical target is intended; if not, clear the canonical override.', 'publishrank' ), '' ),
			'canonical_broken'      => array( __( 'Canonical target is not reachable', 'publishrank' ), 'technical', 'critical', __( 'The canonical address returns an error or redirects.', 'publishrank' ), __( 'Set the canonical to a working, final address.', 'publishrank' ), '' ),
			'noindex_in_sitemap'    => array( __( 'Noindex page is listed as a published URL', 'publishrank' ), 'technical', 'warning', __( 'The page is published and discoverable but tells search engines not to index it.', 'publishrank' ), __( 'Remove the noindex if the page should be found; otherwise keep it out of sitemaps and internal navigation.', 'publishrank' ), '' ),
			'missing_title'         => array( __( 'Missing title', 'publishrank' ), 'content', 'critical', __( 'The page has no title element.', 'publishrank' ), __( 'Give the page a title.', 'publishrank' ), '' ),
			'duplicate_title'       => array( __( 'Duplicate title', 'publishrank' ), 'content', 'warning', __( 'Several pages use exactly the same title, so search results cannot tell them apart.', 'publishrank' ), __( 'Give each page its own title.', 'publishrank' ), '' ),
			'missing_description'   => array( __( 'Missing meta description', 'publishrank' ), 'content', 'info', __( 'The page has no meta description, so search engines pick their own snippet.', 'publishrank' ), __( 'Write a description, or enable automatic descriptions.', 'publishrank' ), '' ),
			'duplicate_description' => array( __( 'Duplicate meta description', 'publishrank' ), 'content', 'info', __( 'Several pages share the same meta description.', 'publishrank' ), __( 'Write a description specific to each page.', 'publishrank' ), '' ),
			'h1_missing'            => array( __( 'No H1 heading', 'publishrank' ), 'content', 'warning', __( 'The page has no main heading.', 'publishrank' ), __( 'Make sure the theme prints the title as an H1.', 'publishrank' ), '' ),
			'h1_multiple'           => array( __( 'More than one H1 heading', 'publishrank' ), 'content', 'info', __( 'The page has several main headings.', 'publishrank' ), __( 'Keep one H1 and turn the others into H2.', 'publishrank' ), '' ),
			'heading_order'         => array( __( 'Heading levels are skipped', 'publishrank' ), 'content', 'info', __( 'The heading outline jumps a level (for example H2 to H4).', 'publishrank' ), __( 'Use heading levels in order.', 'publishrank' ), '' ),
			'image_alt_missing'     => array( __( 'Images without alt text', 'publishrank' ), 'media', 'warning', __( 'Images on the page have no alt attribute or an empty one. Empty is correct only for decorative images.', 'publishrank' ), __( 'Describe each meaningful image; confirm decorative ones.', 'publishrank' ), '' ),
			'schema_invalid'        => array( __( 'Invalid structured data', 'publishrank' ), 'technical', 'warning', __( 'A JSON-LD block on the page is not valid JSON or has no @type.', 'publishrank' ), __( 'Fix or remove the block. Valid JSON-LD does not by itself guarantee a rich result.', 'publishrank' ), '' ),
			'orphan_url'            => array( __( 'Published page with no internal links to it', 'publishrank' ), 'links', 'warning', __( 'The page is published, but no crawled page links to it. Within the crawl limits this means visitors and crawlers can only find it through the sitemap.', 'publishrank' ), __( 'Link to it from a related article or a section page.', 'publishrank' ), '' ),
			'inaccessible'          => array( __( 'Page could not be checked', 'publishrank' ), 'technical', 'info', __( 'The audit could not read this address (time-out, login required or access denied). This is not confirmed to be an error for visitors.', 'publishrank' ), __( 'Open the address in a private browser window to check it.', 'publishrank' ), '' ),
			'archive_indexable'     => array( __( 'Paginated archive page is indexable', 'publishrank' ), 'technical', 'info', __( 'Page 2 and later of an archive can be indexed. That is usually fine; it becomes a problem only if these pages outrank your articles.', 'publishrank' ), __( 'No action needed unless paginated pages appear in search results instead of articles.', 'publishrank' ), '' ),
			'media_alt_missing'     => array( __( 'Media Library image without alt text', 'publishrank' ), 'media', 'warning', __( 'The image has no alt text in the Media Library, so every new use of it starts without one.', 'publishrank' ), __( 'Review the suggested alt text and approve or edit it. Existing alt text is never overwritten.', 'publishrank' ), 'suggest_alt' ),
			'media_oversized'       => array( __( 'Very large image file', 'publishrank' ), 'media', 'info', __( 'The original file is larger than 500 KB, which slows pages that use it at full size.', 'publishrank' ), __( 'Compress it in the Image Optimizer; the original is kept.', 'publishrank' ), '' ),
			'media_filename'        => array( __( 'Image file name says nothing about the image', 'publishrank' ), 'media', 'info', __( 'The file name is a camera or screenshot default (IMG_1234, DSC…). File names are a minor image-search signal.', 'publishrank' ), __( 'Use descriptive file names for future uploads. Renaming existing files is optional and must go through the Media Link Manager.', 'publishrank' ), '' ),
			'content_decay'         => array( __( 'Search performance is declining', 'publishrank' ), 'search', 'warning', __( 'Compared with the previous equivalent period the page lost clicks, impressions or position beyond your thresholds.', 'publishrank' ), __( 'Open the page in Content Decay for the affected queries and recovery steps.', 'publishrank' ), '' ),
			'query_competition'     => array( __( 'Several pages may compete for one search', 'publishrank' ), 'search', 'info', __( 'More than one page receives a meaningful share of impressions for the same query and none holds a top position.', 'publishrank' ), __( 'Review the pages. Differentiate them or link the weaker to the stronger. Overlap alone is not a reason to merge.', 'publishrank' ), '' ),
			'low_ctr_snippet'       => array( __( 'Search snippet earns few clicks', 'publishrank' ), 'search', 'warning', __( 'The page is shown often at a good position but clicked much less than pages at that position usually are.', 'publishrank' ), __( 'Open Click Rescue to review the title and description.', 'publishrank' ), '' ),
			'cluster_link_missing'  => array( __( 'Topic cluster link missing', 'publishrank' ), 'links', 'info', __( 'An article in a topic cluster does not link to its pillar page, or the pillar does not link to it.', 'publishrank' ), __( 'Add the link where it helps the reader.', 'publishrank' ), '' ),
		);
		$out = array();
		foreach ( $t as $key => $r ) {
			$out[ $key ] = array( 'label' => $r[0], 'area' => $r[1], 'severity' => $r[2], 'explain' => $r[3], 'fix' => $r[4], 'auto' => $r[5] );
		}
		return $out;
	}

	public static function ready() {
		return Database::ready( 'intel_issues' );
	}

	public static function fingerprint( $type, $url, $object_id = 0, $extra = '' ) {
		return sha1( $type . '|' . ( '' !== (string) $url ? Search::norm( $url ) : '' ) . '|' . (int) $object_id . '|' . $extra );
	}

	/**
	 * Replace the open issues of one source with a fresh set.
	 *  - a new problem is inserted;
	 *  - a known one only gets its evidence and "last seen" refreshed (ignored stays ignored);
	 *  - a resolved one that is detected again is reopened, with a history entry;
	 *  - an open one that is no longer detected is marked resolved automatically.
	 *
	 * @param string $source Source key (crawl, media, redirects, search, clusters).
	 * @param array<int,array{type:string,url?:string,object_id?:int,evidence?:array,severity?:string,confidence?:string,extra?:string}> $found
	 * @param string[]|null $scope_types Only auto-resolve these types (null = every type of the source).
	 * @param array<string,bool>|null $scope_urls Only auto-resolve issues on these normalised URLs (null = all).
	 * @return array{new:int,seen:int,reopened:int,resolved:int}
	 */
	public static function sync_source( $source, array $found, $scope_types = null, $scope_urls = null ) {
		global $wpdb;
		$stats = array( 'new' => 0, 'seen' => 0, 'reopened' => 0, 'resolved' => 0 );
		if ( ! self::ready() ) {
			return $stats;
		}
		$table = Database::table( 'intel_issues' );
		$types = self::types();
		$now   = Database::now();
		$keep  = array();
		foreach ( $found as $f ) {
			if ( empty( $f['type'] ) || ! isset( $types[ $f['type'] ] ) ) {
				continue;
			}
			$url  = isset( $f['url'] ) ? substr( esc_url_raw( (string) $f['url'] ), 0, 255 ) : '';
			$oid  = isset( $f['object_id'] ) ? (int) $f['object_id'] : 0;
			$fp   = self::fingerprint( $f['type'], $url, $oid, isset( $f['extra'] ) ? (string) $f['extra'] : '' );
			if ( isset( $keep[ $fp ] ) ) {
				continue; // the same problem reported twice in one run.
			}
			$keep[ $fp ] = true;
			$evidence    = wp_json_encode( isset( $f['evidence'] ) ? $f['evidence'] : array() );
			$row         = $wpdb->get_row( $wpdb->prepare( "SELECT id,status,history FROM {$table} WHERE fingerprint = %s", $fp ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $row ) {
				$wpdb->insert(
					$table,
					array(
						'fingerprint' => $fp,
						'source'      => sanitize_key( $source ),
						'type'        => $f['type'],
						'area'        => $types[ $f['type'] ]['area'],
						'url'         => $url,
						'object_id'   => $oid,
						'severity'    => isset( $f['severity'] ) ? $f['severity'] : $types[ $f['type'] ]['severity'],
						'confidence'  => isset( $f['confidence'] ) ? $f['confidence'] : 'confirmed',
						'evidence'    => $evidence,
						'status'      => 'open',
						'first_seen'  => $now,
						'last_seen'   => $now,
						'history'     => wp_json_encode( array( array( 't' => time(), 'u' => 0, 'a' => 'detected', 'n' => $source ) ) ),
					)
				);
				++$stats['new'];
				continue;
			}
			$update = array( 'last_seen' => $now, 'evidence' => $evidence );
			if ( 'resolved' === $row['status'] ) {
				$update['status']      = 'open';
				$update['resolved_at'] = null;
				$update['history']     = self::push_history( $row['history'], 'reopened', __( 'Detected again.', 'publishrank' ), 0 );
				++$stats['reopened'];
			} else {
				++$stats['seen'];
			}
			$wpdb->update( $table, $update, array( 'id' => (int) $row['id'] ) );
		}
		// Auto-resolve what this source no longer reports (bounded).
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$sql  = "SELECT id,fingerprint,history,url FROM {$table} WHERE source = %s AND status = 'open'";
		$args = array( sanitize_key( $source ) );
		if ( is_array( $scope_types ) && $scope_types ) {
			$sql .= ' AND type IN (' . implode( ',', array_fill( 0, count( $scope_types ), '%s' ) ) . ')';
			$args = array_merge( $args, $scope_types );
		}
		$open = $wpdb->get_results( $wpdb->prepare( $sql . ' LIMIT 5000', $args ), ARRAY_A );
		// phpcs:enable
		foreach ( (array) $open as $row ) {
			if ( isset( $keep[ $row['fingerprint'] ] ) ) {
				continue;
			}
			if ( is_array( $scope_urls ) && ! isset( $scope_urls[ Search::norm( $row['url'] ) ] ) ) {
				continue; // not looked at in this partial run.
			}
			$wpdb->update( $table, array( 'status' => 'resolved', 'resolved_at' => $now, 'history' => self::push_history( $row['history'], 'resolved', __( 'No longer detected.', 'publishrank' ), 0 ) ), array( 'id' => (int) $row['id'] ) );
			++$stats['resolved'];
		}
		return $stats;
	}

	private static function push_history( $json, $action, $note, $user ) {
		$h   = json_decode( (string) $json, true );
		$h   = is_array( $h ) ? $h : array();
		$h[] = array( 't' => time(), 'u' => (int) $user, 'a' => $action, 'n' => substr( (string) $note, 0, 200 ) );
		return wp_json_encode( array_slice( $h, -30 ) );
	}

	/** Manual review: open, resolved or ignored, with an optional note. @return true|\WP_Error */
	public static function set_status( $id, $status, $note = '' ) {
		global $wpdb;
		if ( ! in_array( $status, array( 'open', 'resolved', 'ignored' ), true ) || ! self::ready() ) {
			return new \WP_Error( 'publishrank_status', __( 'Unknown status.', 'publishrank' ), array( 'status' => 400 ) );
		}
		$table = Database::table( 'intel_issues' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT id,status,history FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $row ) {
			return new \WP_Error( 'publishrank_issue', __( 'Issue not found.', 'publishrank' ), array( 'status' => 404 ) );
		}
		$wpdb->update(
			$table,
			array(
				'status'      => $status,
				'resolved_at' => 'resolved' === $status ? Database::now() : null,
				'history'     => self::push_history( $row['history'], $status, sanitize_text_field( $note ), get_current_user_id() ),
			),
			array( 'id' => (int) $id )
		);
		return true;
	}

	public static function get( $id ) {
		global $wpdb;
		if ( ! self::ready() ) {
			return null;
		}
		$table = Database::table( 'intel_issues' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::hydrate( $row ) : null;
	}

	private static function hydrate( array $row ) {
		$types            = self::types();
		$row['evidence']  = json_decode( (string) $row['evidence'], true );
		$row['evidence']  = is_array( $row['evidence'] ) ? $row['evidence'] : array();
		$row['history']   = json_decode( (string) $row['history'], true );
		$row['history']   = is_array( $row['history'] ) ? $row['history'] : array();
		$row['meta']      = isset( $types[ $row['type'] ] ) ? $types[ $row['type'] ] : array( 'label' => $row['type'], 'area' => $row['area'], 'severity' => $row['severity'], 'explain' => '', 'fix' => '', 'auto' => '' );
		return $row;
	}

	/**
	 * @param array $f status (open|resolved|ignored|all), severity, area, type, search, paged, per_page.
	 * @return array{rows:array,total:int}
	 */
	public static function query( array $f = array() ) {
		global $wpdb;
		if ( ! self::ready() ) {
			return array( 'rows' => array(), 'total' => 0 );
		}
		$table = Database::table( 'intel_issues' );
		$where = array( '1=1' );
		$args  = array();
		$status = isset( $f['status'] ) ? $f['status'] : 'open';
		if ( in_array( $status, array( 'open', 'resolved', 'ignored' ), true ) ) {
			$where[] = 'status = %s';
			$args[]  = $status;
		}
		foreach ( array( 'severity', 'area', 'type', 'source' ) as $col ) {
			if ( ! empty( $f[ $col ] ) ) {
				$where[] = $col . ' = %s';
				$args[]  = sanitize_key( $f[ $col ] );
			}
		}
		if ( ! empty( $f['search'] ) ) {
			$where[] = 'url LIKE %s';
			$args[]  = '%' . $wpdb->esc_like( (string) $f['search'] ) . '%';
		}
		$per    = max( 1, min( 5000, isset( $f['per_page'] ) ? (int) $f['per_page'] : 25 ) );
		$offset = ( max( 1, isset( $f['paged'] ) ? (int) $f['paged'] : 1 ) - 1 ) * $per;
		$w      = implode( ' AND ', $where );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$w}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE {$w}" ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$w} ORDER BY (CASE severity WHEN 'critical' THEN 0 WHEN 'warning' THEN 1 ELSE 2 END), last_seen DESC, id DESC LIMIT %d OFFSET %d", array_merge( $args, array( $per, $offset ) ) ), ARRAY_A );
		// phpcs:enable
		return array( 'rows' => array_map( array( __CLASS__, 'hydrate' ), (array) $rows ), 'total' => $total );
	}

	/** Counts for the filter bar and the Action Centre. @return array<string,int> */
	public static function counts() {
		global $wpdb;
		$out = array( 'critical' => 0, 'warning' => 0, 'info' => 0, 'resolved' => 0, 'ignored' => 0, 'open' => 0 );
		if ( ! self::ready() ) {
			return $out;
		}
		$table = Database::table( 'intel_issues' );
		foreach ( (array) $wpdb->get_results( "SELECT status, severity, COUNT(*) AS c FROM {$table} GROUP BY status, severity", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( 'open' === $r['status'] ) {
				$out['open'] += (int) $r['c'];
				if ( isset( $out[ $r['severity'] ] ) ) {
					$out[ $r['severity'] ] += (int) $r['c'];
				}
			} elseif ( isset( $out[ $r['status'] ] ) ) {
				$out[ $r['status'] ] += (int) $r['c'];
			}
		}
		return $out;
	}

	/** Open issue counts by area. @return array<string,int> */
	public static function by_area() {
		global $wpdb;
		if ( ! self::ready() ) {
			return array();
		}
		$table = Database::table( 'intel_issues' );
		$out   = array();
		foreach ( (array) $wpdb->get_results( "SELECT area, COUNT(*) AS c FROM {$table} WHERE status = 'open' GROUP BY area", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$out[ $r['area'] ] = (int) $r['c'];
		}
		return $out;
	}

	/** Issues resolved per ISO week for the progress chart (last 8 weeks). @return array<string,int> */
	public static function resolved_by_week() {
		global $wpdb;
		$out = array();
		for ( $i = 7; $i >= 0; $i-- ) {
			$out[ gmdate( 'o-\WW', time() - $i * WEEK_IN_SECONDS ) ] = 0;
		}
		if ( ! self::ready() ) {
			return $out;
		}
		$table = Database::table( 'intel_issues' );
		$rows  = $wpdb->get_col( $wpdb->prepare( "SELECT resolved_at FROM {$table} WHERE status = 'resolved' AND resolved_at >= %s LIMIT 5000", gmdate( 'Y-m-d H:i:s', time() - 8 * WEEK_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( (array) $rows as $at ) {
			$k = gmdate( 'o-\WW', strtotime( $at . ' UTC' ) );
			if ( isset( $out[ $k ] ) ) {
				++$out[ $k ];
			}
		}
		return $out;
	}
}
