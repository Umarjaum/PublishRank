<?php
/**
 * 3.1 intelligence tables and small shared storage helpers.
 *
 * Tables are created by Core\Database::install() (database version 9) through dbDelta(), which only adds what
 * is missing: upgrading never alters or removes existing PublishRank data, and downgrading simply leaves the
 * four new tables unused. Every reader checks Database::ready() and fails open when a table is absent.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Core\Database;

defined( 'ABSPATH' ) || exit;

final class Store {
	const SETTINGS = 'publishrank_intel_settings';

	/** @return string[] table keys owned by this module. */
	public static function keys() {
		return array( 'intel_gsc', 'intel_issues', 'intel_revisions', 'intel_crawl' );
	}

	/** @return string[] CREATE TABLE statements for dbDelta(). */
	public static function sql( $charset ) {
		$gsc   = Database::table( 'intel_gsc' );
		$iss   = Database::table( 'intel_issues' );
		$rev   = Database::table( 'intel_revisions' );
		$crawl = Database::table( 'intel_crawl' );
		return array(
			"CREATE TABLE $gsc (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			period_end date NOT NULL,
			days smallint(5) unsigned NOT NULL DEFAULT 28,
			stype varchar(12) NOT NULL DEFAULT 'web',
			kind varchar(8) NOT NULL DEFAULT 'qp',
			query varchar(191) NOT NULL DEFAULT '',
			page varchar(255) NOT NULL DEFAULT '',
			page_hash char(32) NOT NULL DEFAULT '',
			intent varchar(14) NOT NULL DEFAULT '',
			branded tinyint(1) unsigned NOT NULL DEFAULT 0,
			clicks int(10) unsigned NOT NULL DEFAULT 0,
			impressions int(10) unsigned NOT NULL DEFAULT 0,
			position float NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY period (period_end,days,stype,kind),
			KEY page_hash (page_hash,period_end),
			KEY query (query)
		) $charset;",
			"CREATE TABLE $iss (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			fingerprint char(40) NOT NULL,
			source varchar(20) NOT NULL DEFAULT '',
			type varchar(40) NOT NULL DEFAULT '',
			area varchar(12) NOT NULL DEFAULT 'technical',
			url varchar(255) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			severity varchar(8) NOT NULL DEFAULT 'warning',
			confidence varchar(12) NOT NULL DEFAULT 'confirmed',
			evidence longtext NULL,
			status varchar(10) NOT NULL DEFAULT 'open',
			first_seen datetime NOT NULL,
			last_seen datetime NOT NULL,
			resolved_at datetime NULL DEFAULT NULL,
			history longtext NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY fingerprint (fingerprint),
			KEY status (status,severity),
			KEY source (source,status),
			KEY object_id (object_id)
		) $charset;",
			"CREATE TABLE $rev (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			field varchar(40) NOT NULL DEFAULT '',
			old_value text NULL,
			new_value text NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			source varchar(20) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			baseline text NULL,
			rolled_back tinyint(1) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY post_id (post_id,created_at),
			KEY created_at (created_at)
		) $charset;",
			"CREATE TABLE $crawl (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			run_id int(10) unsigned NOT NULL DEFAULT 0,
			url varchar(255) NOT NULL DEFAULT '',
			url_hash char(32) NOT NULL DEFAULT '',
			depth tinyint(3) unsigned NOT NULL DEFAULT 0,
			state varchar(8) NOT NULL DEFAULT 'queued',
			status smallint(5) unsigned NOT NULL DEFAULT 0,
			found_on varchar(255) NOT NULL DEFAULT '',
			data longtext NULL,
			checked_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY run_url (run_id,url_hash),
			KEY run_state (run_id,state,id)
		) $charset;",
		);
	}

	/** @return array<string,mixed> */
	public static function defaults() {
		return array(
			'brand_terms'        => '',
			'gsc_days'           => 28,
			'gsc_row_limit'      => 5000,
			'decay_min_impr'     => 200,
			'decay_drop_pct'     => 25,
			'decay_position'     => 2,
			'decay_stale_months' => 18,
			'crawl_max_urls'     => 200,
			'crawl_max_depth'    => 3,
			'crawl_exclude'      => "/wp-admin/\n/wp-json/\n/feed/\n?replytocom=\n/cart/\n/checkout/\n/my-account/",
			'crawl_schedule'     => 'off',
		);
	}

	/** @return array<string,mixed> */
	public static function settings() {
		$saved = get_option( self::SETTINGS, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	public static function setting( $key ) {
		$all = self::settings();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/** Sanitise and save the settings form. */
	public static function save_settings( array $in ) {
		$d   = self::defaults();
		$int = static function ( $key, $min, $max ) use ( $in, $d ) {
			return isset( $in[ $key ] ) ? max( $min, min( $max, (int) $in[ $key ] ) ) : $d[ $key ];
		};
		$lines = static function ( $value, $max ) {
			$out = array();
			foreach ( preg_split( '/[\r\n]+/', (string) $value ) as $line ) {
				$line = trim( sanitize_text_field( $line ) );
				if ( '' !== $line ) {
					$out[] = substr( $line, 0, 120 );
				}
			}
			return implode( "\n", array_slice( array_unique( $out ), 0, $max ) );
		};
		$out = array(
			'brand_terms'        => isset( $in['brand_terms'] ) ? $lines( str_replace( ',', "\n", (string) $in['brand_terms'] ), 20 ) : '',
			'gsc_days'           => in_array( (int) ( isset( $in['gsc_days'] ) ? $in['gsc_days'] : 28 ), array( 7, 28, 90 ), true ) ? (int) $in['gsc_days'] : 28,
			'gsc_row_limit'      => $int( 'gsc_row_limit', 500, 25000 ),
			'decay_min_impr'     => $int( 'decay_min_impr', 20, 100000 ),
			'decay_drop_pct'     => $int( 'decay_drop_pct', 5, 90 ),
			'decay_position'     => $int( 'decay_position', 1, 20 ),
			'decay_stale_months' => $int( 'decay_stale_months', 3, 120 ),
			'crawl_max_urls'     => $int( 'crawl_max_urls', 10, 2000 ),
			'crawl_max_depth'    => $int( 'crawl_max_depth', 0, 6 ),
			'crawl_exclude'      => isset( $in['crawl_exclude'] ) ? $lines( $in['crawl_exclude'], 50 ) : $d['crawl_exclude'],
			'crawl_schedule'     => isset( $in['crawl_schedule'] ) && in_array( $in['crawl_schedule'], array( 'off', 'weekly', 'monthly' ), true ) ? $in['crawl_schedule'] : 'off',
		);
		update_option( self::SETTINGS, $out, false );
		return $out;
	}

	/** Words that mark a query as branded: saved brand terms plus the site name and host label. */
	public static function brand_terms() {
		$terms = preg_split( '/[\r\n]+/', (string) self::setting( 'brand_terms' ) );
		$terms[] = (string) get_bloginfo( 'name' );
		$host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host    = preg_replace( '/^www\./', '', $host );
		$terms[] = (string) preg_replace( '/\.[a-z.]+$/', '', $host );
		$terms[] = $host;
		$out = array();
		foreach ( $terms as $t ) {
			$t = trim( Text::lower( $t ) );
			if ( Text::len( $t ) >= 3 ) {
				$out[] = $t;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/** Run $fn under a transient lock so overlapping cron/manual runs cannot double-process. */
	public static function locked( $name, $ttl, $fn ) {
		$key = 'publishrank_intel_lock_' . $name;
		if ( get_transient( $key ) ) {
			return new \WP_Error( 'publishrank_locked', __( 'This task is already running. Try again in a minute.', 'publishrank' ) );
		}
		set_transient( $key, time(), $ttl );
		try {
			$result = call_user_func( $fn );
		} catch ( \Exception $e ) {
			delete_transient( $key );
			return new \WP_Error( 'publishrank_task_failed', $e->getMessage() );
		}
		delete_transient( $key );
		return $result;
	}

	/** Append to the capped audit trail of sensitive intelligence changes. */
	public static function audit( $event, $detail ) {
		$log   = get_option( 'publishrank_intel_audit', array() );
		$log   = is_array( $log ) ? $log : array();
		$log[] = array( 't' => time(), 'u' => get_current_user_id(), 'e' => sanitize_key( $event ), 'd' => substr( sanitize_text_field( (string) $detail ), 0, 200 ) );
		update_option( 'publishrank_intel_audit', array_slice( $log, -200 ), false );
	}
}
