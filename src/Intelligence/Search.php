<?php
/**
 * Search Console data for the intelligence screens (3.1): bounded sync into the intel_gsc table and the
 * read queries behind Query Intelligence, Click Rescue and Content Decay.
 *
 * Only rows returned by Google for the connected property are stored. When the API fails, the previous
 * data is left untouched and the error is reported. Equivalent periods of the same length are compared.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Core\Database;
use PublishRankSEO\Google\SearchConsoleClient;

defined( 'ABSPATH' ) || exit;

final class Search {
	const HOOK   = 'publishrank_intel_gsc_sync';
	const STATUS = 'publishrank_intel_gsc_status';
	/** Google finalises data after about three days; ending earlier would compare incomplete days. */
	const LAG_DAYS = 3;
	const KEEP_DAYS = 500;

	public function register() {
		add_action( self::HOOK, array( __CLASS__, 'cron' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_schedule' ) );
	}

	/** One weekly event, never duplicated. */
	public static function maybe_schedule() {
		$connected = SearchConsoleClient::connected() && '' !== SearchConsoleClient::property();
		$next      = wp_next_scheduled( self::HOOK );
		if ( $connected && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', self::HOOK );
		} elseif ( ! $connected && $next ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	public static function cron() {
		self::sync();
	}

	public static function ready() {
		return Database::ready( 'intel_gsc' );
	}

	/** @return array{at:int,ok:bool,message:string,rows:int} */
	public static function status() {
		$s = get_option( self::STATUS, array() );
		return array_merge( array( 'at' => 0, 'ok' => false, 'message' => '', 'rows' => 0 ), is_array( $s ) ? $s : array() );
	}

	/** The three equivalent periods ending at the lag date. @return array<int,array{start:string,end:string}> newest first. */
	public static function windows( $days, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		$end = $now - self::LAG_DAYS * DAY_IN_SECONDS;
		$out = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$e     = $end - $i * $days * DAY_IN_SECONDS;
			$out[] = array( 'start' => gmdate( 'Y-m-d', $e - ( $days - 1 ) * DAY_IN_SECONDS ), 'end' => gmdate( 'Y-m-d', $e ) );
		}
		return $out;
	}

	/**
	 * Fetch and store the current and the two preceding equivalent periods.
	 *
	 * @return array{rows:int}|\WP_Error
	 */
	public static function sync() {
		if ( ! self::ready() ) {
			return new \WP_Error( 'publishrank_intel_table', __( 'The Search Intelligence table is missing. Deactivate and reactivate PublishRank to create it.', 'publishrank' ) );
		}
		if ( ! SearchConsoleClient::connected() || '' === SearchConsoleClient::property() ) {
			return new \WP_Error( 'publishrank_gsc_not_connected', __( 'Connect Google Search Console and choose a property first.', 'publishrank' ) );
		}
		$result = Store::locked(
			'gsc',
			300,
			static function () {
				return self::do_sync();
			}
		);
		update_option(
			self::STATUS,
			array(
				'at'      => time(),
				'ok'      => ! is_wp_error( $result ),
				'message' => is_wp_error( $result ) ? $result->get_error_message() : '',
				'rows'    => is_wp_error( $result ) ? 0 : (int) $result['rows'],
			),
			false
		);
		return $result;
	}

	private static function do_sync() {
		$client   = new SearchConsoleClient();
		$property = SearchConsoleClient::property();
		$days     = (int) Store::setting( 'gsc_days' );
		$limit    = (int) Store::setting( 'gsc_row_limit' );
		$path     = '/sites/' . rawurlencode( $property ) . '/searchAnalytics/query';
		$brand    = Store::brand_terms();
		$total    = 0;
		$fetch    = static function ( array $w, array $dims, $type, $row_limit ) use ( $client, $path ) {
			return $client->request(
				'POST',
				$path,
				array(
					'startDate'  => $w['start'],
					'endDate'    => $w['end'],
					'dimensions' => $dims,
					'type'       => $type,
					'dataState'  => 'final',
					'rowLimit'   => $row_limit,
				)
			);
		};
		foreach ( self::windows( $days ) as $i => $w ) {
			// Query × page rows only for the current and previous period; page totals for all three (decay trend).
			$jobs = array( array( 'page', array( 'page' ), 'web', $limit ) );
			if ( $i < 2 ) {
				$jobs[] = array( 'qp', array( 'query', 'page' ), 'web', $limit );
				$jobs[] = array( 'country', array( 'country' ), 'web', 250 );
				$jobs[] = array( 'device', array( 'device' ), 'web', 10 );
				$jobs[] = array( 'page', array( 'page' ), 'discover', 1000 );
				$jobs[] = array( 'page', array( 'page' ), 'googleNews', 1000 );
			}
			foreach ( $jobs as $job ) {
				list( $kind, $dims, $type, $row_limit ) = $job;
				$res = $fetch( $w, $dims, $type, $row_limit );
				if ( is_wp_error( $res ) ) {
					// Discover and Google News are simply unavailable for many properties: skip, do not fail the sync.
					if ( 'web' !== $type ) {
						continue;
					}
					return $res;
				}
				$rows = array();
				foreach ( (array) ( isset( $res['rows'] ) ? $res['rows'] : array() ) as $row ) {
					if ( ! is_array( $row ) || empty( $row['keys'] ) || ! is_array( $row['keys'] ) ) {
						continue;
					}
					$query = 'qp' === $kind || 'country' === $kind || 'device' === $kind ? (string) $row['keys'][0] : '';
					$page  = 'qp' === $kind ? (string) ( isset( $row['keys'][1] ) ? $row['keys'][1] : '' ) : ( 'page' === $kind ? (string) $row['keys'][0] : '' );
					$rows[] = array(
						'query'       => function_exists( 'mb_substr' ) ? mb_substr( $query, 0, 190 ) : substr( $query, 0, 190 ),
						'page'        => substr( esc_url_raw( $page ), 0, 255 ),
						'intent'      => 'qp' === $kind ? QueryIntel::intent( $query, $brand ) : '',
						'branded'     => 'qp' === $kind && QueryIntel::is_branded( $query, $brand ) ? 1 : 0,
						'clicks'      => max( 0, (int) ( isset( $row['clicks'] ) ? $row['clicks'] : 0 ) ),
						'impressions' => max( 0, (int) ( isset( $row['impressions'] ) ? $row['impressions'] : 0 ) ),
						'position'    => max( 0, (float) ( isset( $row['position'] ) ? $row['position'] : 0 ) ),
					);
				}
				$total += self::replace( $w['end'], $days, $type, $kind, $rows );
			}
		}
		Database::purge_older_than( 'intel_gsc', 'period_end', gmdate( 'Y-m-d', time() - self::KEEP_DAYS * DAY_IN_SECONDS ) );
		return array( 'rows' => $total );
	}

	/** Replace one (period, type, kind) slice atomically enough for reporting: delete, then batched inserts. */
	public static function replace( $period_end, $days, $stype, $kind, array $rows ) {
		global $wpdb;
		$table = Database::table( 'intel_gsc' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE period_end = %s AND days = %d AND stype = %s AND kind = %s", $period_end, $days, $stype, $kind ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from Database::table().
		$count = 0;
		foreach ( array_chunk( $rows, 200 ) as $chunk ) {
			$places = array();
			$values = array();
			foreach ( $chunk as $r ) {
				$places[] = '(%s,%d,%s,%s,%s,%s,%s,%s,%d,%d,%d,%f)';
				array_push( $values, $period_end, $days, $stype, $kind, $r['query'], $r['page'], '' !== $r['page'] ? md5( self::norm( $r['page'] ) ) : '', $r['intent'], $r['branded'], $r['clicks'], $r['impressions'], $r['position'] );
			}
			$wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (period_end,days,stype,kind,query,page,page_hash,intent,branded,clicks,impressions,position) VALUES " . implode( ',', $places ), $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$count += count( $chunk );
		}
		return $count;
	}

	/** Normalise a URL for matching (no fragment, no trailing slash, lower-case host). */
	public static function norm( $url ) {
		$url = (string) preg_replace( '/#.*$/', '', (string) $url );
		$p   = wp_parse_url( $url );
		if ( empty( $p['host'] ) ) {
			return rtrim( $url, '/' );
		}
		return strtolower( $p['host'] ) . rtrim( isset( $p['path'] ) ? $p['path'] : '', '/' ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
	}

	public static function hash( $url ) {
		return md5( self::norm( $url ) );
	}

	/** Stored periods, newest first. @return array<int,array{period_end:string,days:int}> */
	public static function periods( $stype = 'web', $kind = 'page' ) {
		global $wpdb;
		if ( ! self::ready() ) {
			return array();
		}
		$table = Database::table( 'intel_gsc' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT period_end, days FROM {$table} WHERE stype = %s AND kind = %s ORDER BY period_end DESC LIMIT 60", $stype, $kind ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map(
			static function ( $r ) {
				return array( 'period_end' => (string) $r['period_end'], 'days' => (int) $r['days'] );
			},
			(array) $rows
		);
	}

	/** The newest stored period and the equivalent one before it. @return array{cur:?array,prev:?array} */
	public static function pair( $cur_end = '', $prev_end = '', $kind = 'qp' ) {
		$periods = self::periods( 'web', $kind );
		$cur     = null;
		$prev    = null;
		foreach ( $periods as $p ) {
			if ( null === $cur && ( '' === $cur_end || $p['period_end'] === $cur_end ) ) {
				$cur = $p;
				continue;
			}
			if ( null !== $cur && null === $prev && $p['days'] === $cur['days'] && ( '' === $prev_end ? $p['period_end'] <= gmdate( 'Y-m-d', strtotime( $cur['period_end'] ) - $cur['days'] * DAY_IN_SECONDS ) : $p['period_end'] === $prev_end ) ) {
				$prev = $p;
			}
		}
		return array( 'cur' => $cur, 'prev' => $prev );
	}

	/**
	 * Query rows aggregated over pages, with the previous period joined in PHP. Paged and filtered in SQL.
	 *
	 * @param array $a period (array), prev (array|null), search, page (URL filter), intent, branded ('', '1', '0'), paged, per_page, orderby.
	 * @return array{rows:array,total:int}
	 */
	public static function queries( array $a ) {
		global $wpdb;
		if ( ! self::ready() || empty( $a['period'] ) ) {
			return array( 'rows' => array(), 'total' => 0 );
		}
		$table = Database::table( 'intel_gsc' );
		$where = array( 'period_end = %s', 'days = %d', "stype = 'web'", "kind = 'qp'" );
		$args  = array( $a['period']['period_end'], $a['period']['days'] );
		if ( ! empty( $a['search'] ) ) {
			$where[] = 'query LIKE %s';
			$args[]  = '%' . $wpdb->esc_like( (string) $a['search'] ) . '%';
		}
		if ( ! empty( $a['page'] ) ) {
			$where[] = 'page LIKE %s';
			$args[]  = '%' . $wpdb->esc_like( (string) $a['page'] ) . '%';
		}
		if ( ! empty( $a['intent'] ) ) {
			$where[] = 'intent = %s';
			$args[]  = (string) $a['intent'];
		}
		if ( isset( $a['branded'] ) && '' !== $a['branded'] ) {
			$where[] = 'branded = %d';
			$args[]  = (int) $a['branded'];
		}
		$w       = implode( ' AND ', $where );
		$having  = ! empty( $a['zero_click'] ) ? 'HAVING SUM(clicks) = 0 AND SUM(impressions) >= 30' : '';
		$order   = isset( $a['orderby'] ) && in_array( $a['orderby'], array( 'clicks', 'impressions', 'position' ), true ) ? $a['orderby'] : 'impressions';
		$dir     = 'position' === $order ? 'ASC' : 'DESC';
		$per     = max( 1, min( 5000, isset( $a['per_page'] ) ? (int) $a['per_page'] : 25 ) );
		$offset  = ( max( 1, isset( $a['paged'] ) ? (int) $a['paged'] : 1 ) - 1 ) * $per;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $w/$having/$order are built from fixed fragments; values are placeholders.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM (SELECT query FROM {$table} WHERE {$w} GROUP BY query {$having}) q", $args ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT query, MAX(intent) AS intent, MAX(branded) AS branded, SUM(clicks) AS clicks, SUM(impressions) AS impressions, SUM(position*impressions)/(CASE WHEN SUM(impressions) > 0 THEN SUM(impressions) ELSE 1 END) AS position, COUNT(DISTINCT page_hash) AS pages, MAX(page) AS page FROM {$table} WHERE {$w} GROUP BY query {$having} ORDER BY {$order} {$dir}, query ASC LIMIT %d OFFSET %d", array_merge( $args, array( $per, $offset ) ) ), ARRAY_A );
		$prev  = array();
		if ( $rows && ! empty( $a['prev'] ) ) {
			$names  = wp_list_pluck( $rows, 'query' );
			$places = implode( ',', array_fill( 0, count( $names ), '%s' ) );
			$found  = $wpdb->get_results( $wpdb->prepare( "SELECT query, SUM(clicks) AS clicks, SUM(impressions) AS impressions, SUM(position*impressions)/(CASE WHEN SUM(impressions) > 0 THEN SUM(impressions) ELSE 1 END) AS position FROM {$table} WHERE period_end = %s AND days = %d AND stype = 'web' AND kind = 'qp' AND query IN ({$places}) GROUP BY query", array_merge( array( $a['prev']['period_end'], $a['prev']['days'] ), $names ) ), ARRAY_A );
			foreach ( (array) $found as $f ) {
				$prev[ $f['query'] ] = $f;
			}
		}
		// phpcs:enable
		$out = array();
		foreach ( (array) $rows as $r ) {
			$p   = isset( $prev[ $r['query'] ] ) ? $prev[ $r['query'] ] : null;
			$row = array(
				'query'            => (string) $r['query'],
				'intent'           => (string) $r['intent'],
				'branded'          => (int) $r['branded'],
				'clicks'           => (int) $r['clicks'],
				'impressions'      => (int) $r['impressions'],
				'position'         => (float) $r['position'],
				'pages'            => (int) $r['pages'],
				'page'             => (string) $r['page'],
				'prev_clicks'      => ! empty( $a['prev'] ) ? ( $p ? (int) $p['clicks'] : 0 ) : null,
				'prev_impressions' => ! empty( $a['prev'] ) ? ( $p ? (int) $p['impressions'] : 0 ) : null,
				'prev_position'    => $p ? (float) $p['position'] : null,
			);
			$row['opportunity'] = QueryIntel::opportunity( $row );
			$out[]              = $row;
		}
		return array( 'rows' => $out, 'total' => $total );
	}

	/** Raw query × page rows of a period (bounded) for cannibalisation and per-page views. */
	public static function qp_rows( array $period, $limit = 5000, $page_hash = '' ) {
		global $wpdb;
		if ( ! self::ready() ) {
			return array();
		}
		$table = Database::table( 'intel_gsc' );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( '' !== $page_hash ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT query,page,intent,branded,clicks,impressions,position FROM {$table} WHERE period_end = %s AND days = %d AND stype = 'web' AND kind = 'qp' AND page_hash = %s ORDER BY impressions DESC LIMIT %d", $period['period_end'], $period['days'], $page_hash, $limit ), ARRAY_A );
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT query,page,intent,branded,clicks,impressions,position FROM {$table} WHERE period_end = %s AND days = %d AND stype = 'web' AND kind = 'qp' ORDER BY impressions DESC LIMIT %d", $period['period_end'], $period['days'], $limit ), ARRAY_A );
		}
		// phpcs:enable
		foreach ( (array) $rows as $i => $r ) {
			$rows[ $i ]['clicks']      = (int) $r['clicks'];
			$rows[ $i ]['impressions'] = (int) $r['impressions'];
			$rows[ $i ]['position']    = (float) $r['position'];
			$rows[ $i ]['branded']     = (int) $r['branded'];
		}
		return (array) $rows;
	}

	/** Page totals for a period keyed by page hash. */
	public static function pages( array $period, $stype = 'web', $limit = 5000 ) {
		global $wpdb;
		if ( ! self::ready() ) {
			return array();
		}
		$table = Database::table( 'intel_gsc' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT page,page_hash,clicks,impressions,position FROM {$table} WHERE period_end = %s AND days = %d AND stype = %s AND kind = 'page' ORDER BY impressions DESC LIMIT %d", $period['period_end'], $period['days'], $stype, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['page_hash'] ] = array( 'page' => (string) $r['page'], 'clicks' => (int) $r['clicks'], 'impressions' => (int) $r['impressions'], 'position' => (float) $r['position'] );
		}
		return $out;
	}

	/** Number of distinct queries per page in a period. @return array<string,int> */
	public static function query_counts( array $period ) {
		global $wpdb;
		if ( ! self::ready() ) {
			return array();
		}
		$table = Database::table( 'intel_gsc' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT page_hash, COUNT(*) AS c FROM {$table} WHERE period_end = %s AND days = %d AND stype = 'web' AND kind = 'qp' GROUP BY page_hash", $period['period_end'], $period['days'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['page_hash'] ] = (int) $r['c'];
		}
		return $out;
	}

	/** Country or device totals for a period keyed by value. */
	public static function dimension( array $period, $kind ) {
		global $wpdb;
		if ( ! self::ready() || ! in_array( $kind, array( 'country', 'device' ), true ) ) {
			return array();
		}
		$table = Database::table( 'intel_gsc' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT query AS val, clicks, impressions, position FROM {$table} WHERE period_end = %s AND days = %d AND stype = 'web' AND kind = %s ORDER BY impressions DESC LIMIT 250", $period['period_end'], $period['days'], $kind ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['val'] ] = array( 'clicks' => (int) $r['clicks'], 'impressions' => (int) $r['impressions'], 'position' => (float) $r['position'] );
		}
		return $out;
	}

	/** Totals per search type for a period (web, discover, googleNews) from the page rows. */
	public static function type_totals( array $period ) {
		global $wpdb;
		if ( ! self::ready() ) {
			return array();
		}
		$table = Database::table( 'intel_gsc' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT stype, SUM(clicks) AS clicks, SUM(impressions) AS impressions, COUNT(*) AS pages FROM {$table} WHERE period_end = %s AND days = %d AND kind = 'page' GROUP BY stype", $period['period_end'], $period['days'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['stype'] ] = array( 'clicks' => (int) $r['clicks'], 'impressions' => (int) $r['impressions'], 'pages' => (int) $r['pages'] );
		}
		return $out;
	}

	/**
	 * Content decay report: every page with enough data in the earlier period, judged over up to three periods.
	 *
	 * @return array<int,array> decaying pages first, largest click loss first.
	 */
	public static function decay_report() {
		$periods = array();
		foreach ( self::periods( 'web', 'page' ) as $p ) {
			if ( ! $periods || ( $p['days'] === $periods[0]['days'] && count( $periods ) < 3 ) ) {
				$periods[] = $p;
			}
		}
		if ( count( $periods ) < 2 ) {
			return array();
		}
		$periods = array_reverse( $periods ); // oldest first.
		$data    = array();
		$counts  = array();
		foreach ( $periods as $i => $p ) {
			$data[ $i ]   = self::pages( $p );
			$counts[ $i ] = self::query_counts( $p );
		}
		$th   = Store::settings();
		$last = count( $periods ) - 1;
		$out  = array();
		foreach ( $data[ $last - 1 ] as $hash => $prev ) {
			$series = array();
			foreach ( $periods as $i => $p ) {
				$row = isset( $data[ $i ][ $hash ] ) ? $data[ $i ][ $hash ] : array( 'clicks' => 0, 'impressions' => 0, 'position' => $prev['position'] );
				if ( isset( $counts[ $i ][ $hash ] ) || isset( $counts[ $last ][ $hash ] ) ) {
					$row['queries'] = isset( $counts[ $i ][ $hash ] ) ? $counts[ $i ][ $hash ] : 0;
				}
				$row['period_end'] = $p['period_end'];
				$series[]          = $row;
			}
			// Only judge the periods in which the page existed in the data (leading empty periods are not a decline).
			while ( count( $series ) > 2 && 0 === (int) $series[0]['impressions'] ) {
				array_shift( $series );
			}
			$verdict = QueryIntel::decay( $series, $th );
			if ( null === $verdict || ! $verdict['decaying'] ) {
				continue;
			}
			$out[] = array( 'page' => $prev['page'], 'hash' => $hash, 'series' => $series, 'verdict' => $verdict, 'days' => $periods[0]['days'] );
		}
		usort(
			$out,
			static function ( $a, $b ) {
				$n  = count( $a['series'] );
				$m  = count( $b['series'] );
				$la = (int) $a['series'][ $n - 2 ]['clicks'] - (int) $a['series'][ $n - 1 ]['clicks'];
				$lb = (int) $b['series'][ $m - 2 ]['clicks'] - (int) $b['series'][ $m - 1 ]['clicks'];
				return $lb - $la;
			}
		);
		return $out;
	}

	/** Queries a page lost between two periods (in the earlier one, absent or far lower now). */
	public static function lost_queries( $page_hash, array $cur, array $prev, $limit = 10 ) {
		$now = array();
		foreach ( self::qp_rows( $cur, 500, $page_hash ) as $r ) {
			$now[ $r['query'] ] = $r;
		}
		$lost = array();
		foreach ( self::qp_rows( $prev, 500, $page_hash ) as $r ) {
			$n = isset( $now[ $r['query'] ] ) ? $now[ $r['query'] ]['impressions'] : 0;
			if ( $r['impressions'] >= 10 && $n < $r['impressions'] * 0.5 ) {
				$lost[] = array( 'query' => $r['query'], 'then' => $r['impressions'], 'now' => $n );
			}
		}
		usort(
			$lost,
			static function ( $a, $b ) {
				return ( $b['then'] - $b['now'] ) - ( $a['then'] - $a['now'] );
			}
		);
		return array_slice( $lost, 0, $limit );
	}
}
