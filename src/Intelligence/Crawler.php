<?php
/**
 * Site Audit crawler (3.1): a safe, bounded, first-party crawler.
 *
 * Safety rules, enforced in code:
 *  - only http(s) URLs on the site's own host are ever requested (links to other hosts are recorded, not fetched);
 *  - every request goes through wp_safe_remote_get(), which refuses private and internal network addresses;
 *  - redirects are followed manually, one validated hop at a time, at most 5 hops;
 *  - hard limits on URLs per run, link depth, response size (512 KB) and time per request (8 s);
 *  - no cookies or credentials are sent, so the audit sees what an anonymous visitor sees and cannot read
 *    protected content; exclusion rules are honoured before a URL is queued;
 *  - work is done in small batches under a lock, so two runs can never overlap.
 *
 * Results separate what was observed (confirmed), what is a recommendation (inferred) and what could not be read
 * (inaccessible).
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Core\Database;

defined( 'ABSPATH' ) || exit;

final class Crawler {
	const RUNS     = 'publishrank_intel_crawl_runs';
	const TICK     = 'publishrank_intel_crawl_tick';
	const SCHEDULE = 'publishrank_intel_crawl_scheduled';
	const MAX_HOPS = 5;
	const BATCH    = 6;

	public function register() {
		add_action( self::TICK, array( __CLASS__, 'tick' ) );
		add_action( self::SCHEDULE, array( __CLASS__, 'scheduled' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_schedule' ) );
		add_filter(
			'cron_schedules',
			static function ( $s ) {
				if ( ! isset( $s['monthly'] ) ) {
					$s['monthly'] = array( 'interval' => 30 * DAY_IN_SECONDS, 'display' => __( 'Once a month', 'publishrank' ) );
				}
				return $s;
			}
		);
	}

	/** Keep exactly one recurring event that matches the saved schedule. */
	public static function maybe_schedule() {
		$want = (string) Store::setting( 'crawl_schedule' );
		$next = wp_next_scheduled( self::SCHEDULE );
		$have = $next ? (string) wp_get_schedule( self::SCHEDULE ) : 'off';
		if ( $want === $have ) {
			return;
		}
		wp_clear_scheduled_hook( self::SCHEDULE );
		if ( 'off' !== $want ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, $want, self::SCHEDULE );
		}
	}

	public static function scheduled() {
		if ( ! self::active() ) {
			self::start( 'incremental' );
		}
	}

	public static function ready() {
		return Database::ready( 'intel_crawl' );
	}

	/** @return array<int,array> run summaries, newest first (last 12). */
	public static function runs() {
		$r = get_option( self::RUNS, array() );
		return is_array( $r ) ? $r : array();
	}

	/** The run in progress, or null. */
	public static function active() {
		foreach ( self::runs() as $run ) {
			if ( 'running' === $run['state'] ) {
				return $run;
			}
		}
		return null;
	}

	public static function latest_finished() {
		foreach ( self::runs() as $run ) {
			if ( 'done' === $run['state'] ) {
				return $run;
			}
		}
		return null;
	}

	private static function save_run( array $run ) {
		$runs  = self::runs();
		$found = false;
		foreach ( $runs as $i => $r ) {
			if ( (int) $r['id'] === (int) $run['id'] ) {
				$runs[ $i ] = $run;
				$found      = true;
			}
		}
		if ( ! $found ) {
			array_unshift( $runs, $run );
		}
		$drop = array_slice( $runs, 12 );
		update_option( self::RUNS, array_slice( $runs, 0, 12 ), false );
		if ( $drop && self::ready() ) {
			global $wpdb;
			$table = Database::table( 'intel_crawl' );
			foreach ( $drop as $old ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE run_id = %d", (int) $old['id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}
	}

	/**
	 * Start a run. "full" seeds the homepage and the published URLs WordPress knows; "incremental" seeds only
	 * URLs that had a problem in the last run and content modified since it started.
	 *
	 * @return array|\WP_Error the run.
	 */
	public static function start( $mode = 'full' ) {
		if ( ! self::ready() ) {
			return new \WP_Error( 'publishrank_intel_table', __( 'The site audit table is missing. Deactivate and reactivate PublishRank to create it.', 'publishrank' ) );
		}
		if ( self::active() ) {
			return new \WP_Error( 'publishrank_crawl_running', __( 'A site audit is already running.', 'publishrank' ) );
		}
		$last = self::latest_finished();
		$mode = 'incremental' === $mode && $last ? 'incremental' : 'full';
		$runs = self::runs();
		$run  = array(
			'id'        => $runs ? max( wp_list_pluck( $runs, 'id' ) ) + 1 : 1,
			'state'     => 'running',
			'mode'      => $mode,
			'started'   => time(),
			'finished'  => 0,
			'max_urls'  => (int) Store::setting( 'crawl_max_urls' ),
			// A re-check only looks at its seed addresses; it does not follow links again.
			'max_depth' => 'incremental' === $mode ? 0 : (int) Store::setting( 'crawl_max_depth' ),
			'user'      => get_current_user_id(),
			'summary'   => array(),
		);
		$seeds = array();
		if ( 'incremental' === $mode ) {
			global $wpdb;
			$table = Database::table( 'intel_crawl' );
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT url FROM {$table} WHERE run_id = %d AND state = 'done' AND (status = 0 OR status >= 300) LIMIT 500", (int) $last['id'] ) ) as $u ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$seeds[ $u ] = 'previous';
			}
			foreach ( self::known_urls( $run['max_urls'], (int) $last['started'] ) as $u ) {
				$seeds[ $u ] = 'sitemap';
			}
			$seeds[ home_url( '/' ) ] = 'seed';
		} else {
			$seeds[ home_url( '/' ) ] = 'seed';
			foreach ( self::known_urls( $run['max_urls'] ) as $u ) {
				if ( ! isset( $seeds[ $u ] ) ) {
					$seeds[ $u ] = 'sitemap';
				}
			}
		}
		$n = 0;
		foreach ( $seeds as $url => $from ) {
			if ( $n >= $run['max_urls'] ) {
				break;
			}
			if ( self::enqueue( $run['id'], $url, 'seed' === $from ? 0 : 1, $from ) ) {
				++$n;
			}
		}
		self::save_run( $run );
		Store::audit( 'crawl_start', $mode . ' run ' . $run['id'] );
		if ( ! wp_next_scheduled( self::TICK ) ) {
			wp_schedule_single_event( time() + 5, self::TICK );
		}
		return $run;
	}

	/** Published, public URLs WordPress knows about (bounded). Used as seeds and for orphan detection. */
	public static function known_urls( $limit, $modified_after = 0 ) {
		$args = array(
			'post_type'              => array_values( get_post_types( array( 'public' => true, 'exclude_from_search' => false ), 'names' ) ),
			'post_status'            => 'publish',
			'posts_per_page'         => max( 1, min( 2000, (int) $limit ) ),
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'has_password'           => false,
		);
		unset( $args['post_type'][ array_search( 'attachment', $args['post_type'], true ) ] );
		if ( $modified_after ) {
			$args['date_query'] = array( array( 'column' => 'post_modified_gmt', 'after' => gmdate( 'Y-m-d H:i:s', $modified_after ) ) );
		}
		$out = array();
		foreach ( get_posts( $args ) as $id ) {
			$link = get_permalink( $id );
			if ( $link ) {
				$out[] = $link;
			}
		}
		return $out;
	}

	/** Whether a URL may be requested: http(s), same host as the site, not excluded, not a file download. */
	public static function allowed( $url ) {
		$p    = wp_parse_url( (string) $url );
		$home = wp_parse_url( home_url() );
		if ( empty( $p['scheme'] ) || ! in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true ) || empty( $p['host'] ) || empty( $home['host'] ) ) {
			return false;
		}
		if ( strtolower( $p['host'] ) !== strtolower( $home['host'] ) ) {
			return false;
		}
		if ( ( isset( $p['port'] ) ? (int) $p['port'] : 0 ) !== ( isset( $home['port'] ) ? (int) $home['port'] : 0 ) ) {
			return false;
		}
		if ( isset( $p['user'] ) || isset( $p['pass'] ) ) {
			return false;
		}
		$path = isset( $p['path'] ) ? $p['path'] : '/';
		if ( preg_match( '/\.(jpe?g|png|gif|webp|avif|svg|ico|pdf|zip|gz|mp[34]|mov|avi|css|js|json|xml|rss|woff2?|ttf|eot|docx?|xlsx?|pptx?)$/i', $path ) ) {
			return false;
		}
		$full = $path . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
		foreach ( preg_split( '/[\r\n]+/', (string) Store::setting( 'crawl_exclude' ) ) as $rule ) {
			$rule = trim( $rule );
			if ( '' !== $rule && false !== strpos( $full, $rule ) ) {
				return false;
			}
		}
		return true;
	}

	/** Strip the fragment and tracking parameters so one page is one URL. */
	public static function clean_url( $url ) {
		$url = (string) preg_replace( '/#.*$/', '', trim( (string) $url ) );
		$url = remove_query_arg( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid' ), $url );
		return substr( esc_url_raw( $url ), 0, 255 );
	}

	private static function enqueue( $run_id, $url, $depth, $found_on ) {
		global $wpdb;
		$url = self::clean_url( $url );
		if ( '' === $url || ! self::allowed( $url ) ) {
			return false;
		}
		$table = Database::table( 'intel_crawl' );
		$hash  = md5( Search::norm( $url ) );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE run_id = %d AND url_hash = %s", $run_id, $hash ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			return false;
		}
		return (bool) $wpdb->insert( $table, array( 'run_id' => (int) $run_id, 'url' => $url, 'url_hash' => $hash, 'depth' => (int) $depth, 'state' => 'queued', 'found_on' => substr( (string) $found_on, 0, 255 ) ) );
	}

	/** @return array{queued:int,done:int,total:int} */
	public static function progress( $run_id ) {
		global $wpdb;
		$out = array( 'queued' => 0, 'done' => 0, 'total' => 0 );
		if ( ! self::ready() ) {
			return $out;
		}
		$table = Database::table( 'intel_crawl' );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT state, COUNT(*) AS c FROM {$table} WHERE run_id = %d GROUP BY state", $run_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$out[ 'queued' === $r['state'] ? 'queued' : 'done' ] += (int) $r['c'];
			$out['total'] += (int) $r['c'];
		}
		return $out;
	}

	/** Cron tick: process one batch, then reschedule itself while the run is active. */
	public static function tick() {
		$run = self::active();
		if ( ! $run ) {
			return;
		}
		self::step();
		if ( self::active() && ! wp_next_scheduled( self::TICK ) ) {
			wp_schedule_single_event( time() + 30, self::TICK );
		}
	}

	/**
	 * Process one batch of queued URLs.
	 *
	 * @return array{queued:int,done:int,total:int,finished:bool}|\WP_Error
	 */
	public static function step( $batch = self::BATCH ) {
		$run = self::active();
		if ( ! $run ) {
			return new \WP_Error( 'publishrank_crawl_idle', __( 'No site audit is running.', 'publishrank' ) );
		}
		return Store::locked(
			'crawl',
			120,
			static function () use ( $run, $batch ) {
				global $wpdb;
				$table = Database::table( 'intel_crawl' );
				$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE run_id = %d AND state = 'queued' ORDER BY id ASC LIMIT %d", (int) $run['id'], max( 1, min( 25, (int) $batch ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				foreach ( (array) $rows as $row ) {
					$result = self::inspect( $row['url'] );
					$wpdb->update( $table, array( 'state' => 'done', 'status' => (int) $result['status'], 'data' => wp_json_encode( $result ), 'checked_at' => Database::now() ), array( 'id' => (int) $row['id'] ) );
					if ( 200 === (int) $result['status'] && (int) $row['depth'] < (int) $run['max_depth'] ) {
						$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE run_id = %d", (int) $run['id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						foreach ( $result['links'] as $link ) {
							if ( $total >= (int) $run['max_urls'] ) {
								break;
							}
							if ( self::enqueue( (int) $run['id'], $link, (int) $row['depth'] + 1, $row['url'] ) ) {
								++$total;
							}
						}
					}
				}
				$progress             = self::progress( (int) $run['id'] );
				$progress['finished'] = 0 === $progress['queued'];
				if ( $progress['finished'] ) {
					self::finish( $run );
				}
				return $progress;
			}
		);
	}

	/** Stop the active run without analysing it. */
	public static function cancel() {
		$run = self::active();
		if ( ! $run ) {
			return false;
		}
		$run['state']    = 'cancelled';
		$run['finished'] = time();
		self::save_run( $run );
		wp_clear_scheduled_hook( self::TICK );
		return true;
	}

	/**
	 * Request one URL, following redirects by hand, and read the SEO signals of the final HTML.
	 *
	 * @return array status, final, chain[], loop, error, plus title/description/canonical/robots/h1/links… for HTML.
	 */
	public static function inspect( $url ) {
		$out   = array( 'status' => 0, 'final' => $url, 'chain' => array(), 'loop' => false, 'error' => '', 'external_redirect' => '', 'links' => array(), 'link_count' => 0 );
		$seen  = array( Search::norm( $url ) => true );
		$cur   = $url;
		$res   = null;
		for ( $hop = 0; $hop <= self::MAX_HOPS; $hop++ ) {
			if ( ! self::allowed( $cur ) ) {
				$out['external_redirect'] = $cur; // leaves the site (or hits an excluded path): recorded, never requested.
				$out['status']            = $hop ? 200 : 0;
				$out['error']             = $hop ? '' : 'not_allowed';
				$res                      = null;
				break;
			}
			$res = wp_safe_remote_get(
				$cur,
				array(
					'timeout'             => 8,
					'redirection'         => 0,
					'limit_response_size' => 512 * KB_IN_BYTES,
					'user-agent'          => 'PublishRank-SiteAudit/' . PUBLISHRANK_SEO_VERSION . ' (+' . home_url( '/' ) . ')',
					'headers'             => array( 'Accept' => 'text/html,application/xhtml+xml' ),
					'cookies'             => array(),
					'reject_unsafe_urls'  => true,
				)
			);
			if ( is_wp_error( $res ) ) {
				$out['error'] = substr( $res->get_error_message(), 0, 160 );
				$res          = null;
				break;
			}
			$code          = (int) wp_remote_retrieve_response_code( $res );
			$out['status'] = $code;
			if ( $code >= 300 && $code < 400 ) {
				$loc = (string) wp_remote_retrieve_header( $res, 'location' );
				if ( '' === $loc ) {
					break;
				}
				$next           = self::absolute( $loc, $cur );
				$out['chain'][] = array( 'from' => $cur, 'to' => $next, 'status' => $code );
				if ( isset( $seen[ Search::norm( $next ) ] ) ) {
					$out['loop'] = true;
					break;
				}
				$seen[ Search::norm( $next ) ] = true;
				$cur                           = $next;
				$out['final']                  = $next;
				continue;
			}
			break;
		}
		if ( count( $out['chain'] ) > self::MAX_HOPS ) {
			$out['loop'] = true;
		}
		if ( ! $res || 200 !== (int) $out['status'] ) {
			return $out;
		}
		$type = (string) wp_remote_retrieve_header( $res, 'content-type' );
		if ( '' !== $type && false === stripos( $type, 'html' ) ) {
			$out['non_html'] = true;
			return $out;
		}
		return array_merge( $out, self::parse( (string) wp_remote_retrieve_body( $res ), $out['final'], (string) wp_remote_retrieve_header( $res, 'x-robots-tag' ) ) );
	}

	/** Resolve a possibly relative URL against a base. */
	public static function absolute( $href, $base ) {
		$href = trim( (string) $href );
		if ( '' === $href ) {
			return '';
		}
		if ( preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $href ) ) {
			return $href;
		}
		$b = wp_parse_url( $base );
		if ( empty( $b['host'] ) ) {
			return $href;
		}
		$root = ( isset( $b['scheme'] ) ? $b['scheme'] : 'https' ) . '://' . $b['host'] . ( isset( $b['port'] ) ? ':' . $b['port'] : '' );
		if ( 0 === strpos( $href, '//' ) ) {
			return ( isset( $b['scheme'] ) ? $b['scheme'] : 'https' ) . ':' . $href;
		}
		if ( '/' === $href[0] ) {
			return $root . $href;
		}
		if ( '?' === $href[0] ) {
			return $root . ( isset( $b['path'] ) ? $b['path'] : '/' ) . $href;
		}
		$dir = isset( $b['path'] ) ? preg_replace( '#/[^/]*$#', '/', $b['path'] ) : '/';
		return $root . $dir . $href;
	}

	/** Read the SEO signals of an HTML document. Pure string work: no requests. */
	public static function parse( $html, $url, $x_robots = '' ) {
		$head = preg_match( '/<head\b[^>]*>(.*?)<\/head>/is', $html, $m ) ? $m[1] : $html;
		$attr = static function ( $tag, $name ) {
			return preg_match( '/\b' . $name . '\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $tag, $m ) ? html_entity_decode( trim( isset( $m[4] ) && '' !== $m[4] ? $m[4] : ( isset( $m[3] ) && '' !== $m[3] ? $m[3] : $m[2] ) ), ENT_QUOTES, 'UTF-8' ) : '';
		};
		$title = preg_match( '/<title\b[^>]*>(.*?)<\/title>/is', $head, $m ) ? Text::plain( $m[1] ) : '';
		$desc  = '';
		$robots = '';
		$og_image = '';
		if ( preg_match_all( '/<meta\b[^>]*>/i', $head, $metas ) ) {
			foreach ( $metas[0] as $tag ) {
				$name = strtolower( $attr( $tag, 'name' ) );
				$prop = strtolower( $attr( $tag, 'property' ) );
				if ( 'description' === $name && '' === $desc ) {
					$desc = trim( $attr( $tag, 'content' ) );
				} elseif ( in_array( $name, array( 'robots', 'googlebot' ), true ) ) {
					$robots .= ' ' . strtolower( $attr( $tag, 'content' ) );
				} elseif ( 'og:image' === $prop && '' === $og_image ) {
					$og_image = $attr( $tag, 'content' );
				}
			}
		}
		$robots    = trim( $robots . ' ' . strtolower( (string) $x_robots ) );
		$canonical = '';
		$next      = false;
		if ( preg_match_all( '/<link\b[^>]*>/i', $head, $links ) ) {
			foreach ( $links[0] as $tag ) {
				$rel = strtolower( $attr( $tag, 'rel' ) );
				if ( 'canonical' === $rel && '' === $canonical ) {
					$canonical = self::absolute( $attr( $tag, 'href' ), $url );
				} elseif ( 'prev' === $rel || 'next' === $rel ) {
					$next = true;
				}
			}
		}
		$body   = preg_replace( '/<(script|style|noscript|template)\b[^>]*>.*?<\/\1>/is', ' ', (string) preg_replace( '/<head\b[^>]*>.*?<\/head>/is', '', $html ) );
		$levels = array();
		$h1     = 0;
		if ( preg_match_all( '/<h([1-6])\b[^>]*>/i', (string) $body, $hs ) ) {
			foreach ( $hs[1] as $l ) {
				$levels[] = (int) $l;
				$h1      += 1 === (int) $l ? 1 : 0;
			}
		}
		$skip = false;
		for ( $i = 1, $c = count( $levels ); $i < $c; $i++ ) {
			if ( $levels[ $i ] > $levels[ $i - 1 ] + 1 ) {
				$skip = true;
			}
		}
		$img_total = 0;
		$img_noalt = array();
		if ( preg_match_all( '/<img\b[^>]*>/i', (string) $body, $imgs ) ) {
			foreach ( $imgs[0] as $tag ) {
				++$img_total;
				if ( ! preg_match( '/\balt\s*=\s*("[^"]*\S[^"]*"|\'[^\']*\S[^\']*\'|[^\s>"\']+)/i', $tag ) && ! preg_match( '/\brole\s*=\s*["\']?presentation/i', $tag ) ) {
					$img_noalt[] = basename( (string) preg_replace( '/[?#].*$/', '', $attr( $tag, 'src' ) ) );
				}
			}
		}
		$schema_bad = array();
		$schema_n   = 0;
		if ( preg_match_all( '/<script\b[^>]*type\s*=\s*["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $ld ) ) {
			foreach ( $ld[1] as $json ) {
				++$schema_n;
				$data = json_decode( trim( $json ), true );
				if ( null === $data ) {
					$schema_bad[] = __( 'Block is not valid JSON.', 'publishrank' );
				} elseif ( is_array( $data ) && ! isset( $data['@type'] ) && ! isset( $data['@graph'] ) && ! isset( $data[0] ) ) {
					$schema_bad[] = __( 'Block has no @type or @graph.', 'publishrank' );
				}
			}
		}
		$out_links = array();
		$count     = 0;
		if ( preg_match_all( '/<a\b[^>]*>/i', (string) $body, $as ) ) {
			foreach ( $as[0] as $tag ) {
				$href = $attr( $tag, 'href' );
				if ( '' === $href || '#' === $href[0] || preg_match( '/^(mailto|tel|javascript|data|sms):/i', $href ) ) {
					continue;
				}
				$abs = self::clean_url( self::absolute( $href, $url ) );
				if ( '' !== $abs && self::allowed( $abs ) ) {
					++$count;
					$out_links[ Search::norm( $abs ) ] = $abs;
				}
			}
		}
		return array(
			'title'       => Text::cut( $title, 300 ),
			'description' => Text::cut( $desc, 400 ),
			'robots'      => $robots,
			'noindex'     => false !== strpos( $robots, 'noindex' ) || false !== strpos( $robots, 'none' ),
			'canonical'   => $canonical,
			'h1'          => $h1,
			'heading_skip' => $skip,
			'images'      => $img_total,
			'images_noalt' => array_slice( array_values( array_unique( $img_noalt ) ), 0, 10 ),
			'schema'      => $schema_n,
			'schema_bad'  => $schema_bad,
			'og_image'    => $og_image,
			'paginated'   => $next || (bool) preg_match( '#/page/\d+/?$|[?&]paged=\d+#', $url ),
			'links'       => array_slice( array_values( $out_links ), 0, 300 ),
			'link_count'  => $count,
		);
	}

	/** Analyse a completed run: derive issues, store the summary and send the issues to the Issue Centre. */
	private static function finish( array $run ) {
		global $wpdb;
		$table = Database::table( 'intel_crawl' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT url,url_hash,depth,status,found_on,data FROM {$table} WHERE run_id = %d LIMIT 5000", (int) $run['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$issues  = self::derive( (array) $rows, 'incremental' !== $run['mode'] );
		$summary = array( 'urls' => count( (array) $rows ), 'ok' => 0, 'redirects' => 0, 'errors' => 0, 'inaccessible' => 0, 'issues' => count( $issues ), 'by_type' => array() );
		foreach ( (array) $rows as $r ) {
			$s = (int) $r['status'];
			if ( 200 === $s ) {
				++$summary['ok'];
			} elseif ( $s >= 400 && ! in_array( $s, array( 401, 403, 429 ), true ) && $s < 500 ) {
				++$summary['errors'];
			} elseif ( $s >= 300 && $s < 400 ) {
				++$summary['redirects'];
			} else {
				++$summary['inaccessible'];
			}
		}
		foreach ( $issues as $i ) {
			$summary['by_type'][ $i['type'] ] = ( isset( $summary['by_type'][ $i['type'] ] ) ? $summary['by_type'][ $i['type'] ] : 0 ) + 1;
		}
		$run['state']    = 'done';
		$run['finished'] = time();
		$run['summary']  = $summary;
		self::save_run( $run );
		// A re-check only saw part of the site: it resolves issues on the addresses it looked at and leaves the rest.
		$scope = null;
		if ( 'incremental' === $run['mode'] ) {
			$scope = array();
			foreach ( (array) $rows as $r ) {
				$scope[ Search::norm( $r['url'] ) ] = true;
			}
		}
		$stats = Issues::sync_source( 'crawl', $issues, null, $scope );
		$run['summary']['sync'] = $stats;
		self::save_run( $run );
		wp_clear_scheduled_hook( self::TICK );
	}

	/**
	 * Turn crawl rows into issues. Pure (apart from translations): unit-testable with fixture rows.
	 *
	 * @param array<int,array{url:string,url_hash:string,status:int|string,found_on:string,data:string|array}> $rows
	 * @param bool $full False for a partial re-check: link-based findings (pages nothing links to) need the whole site.
	 * @return array<int,array>
	 */
	public static function derive( array $rows, $full = true ) {
		$issues = array();
		$by     = array();
		$titles = array();
		$descs  = array();
		$linked = array();
		foreach ( $rows as $i => $r ) {
			$d                 = is_array( $r['data'] ) ? $r['data'] : json_decode( (string) $r['data'], true );
			$rows[ $i ]['data'] = is_array( $d ) ? $d : array();
			$by[ $r['url_hash'] ] = $i;
		}
		foreach ( $rows as $r ) {
			foreach ( isset( $r['data']['links'] ) ? (array) $r['data']['links'] : array() as $l ) {
				$h = md5( Search::norm( $l ) );
				if ( $h !== $r['url_hash'] ) {
					$linked[ $h ][] = $r['url'];
				}
			}
		}
		foreach ( $rows as $r ) {
			$d   = $r['data'];
			$s   = (int) $r['status'];
			$url = $r['url'];
			$src = isset( $linked[ $r['url_hash'] ] ) ? array_slice( array_values( array_unique( $linked[ $r['url_hash'] ] ) ), 0, 5 ) : array();
			if ( ! empty( $d['loop'] ) ) {
				$issues[] = array( 'type' => 'redirect_loop', 'url' => $url, 'evidence' => array( 'chain' => $d['chain'] ) );
				continue;
			}
			if ( 0 === $s || in_array( $s, array( 401, 403, 429 ), true ) || $s >= 500 ) {
				$issues[] = array( 'type' => 'inaccessible', 'url' => $url, 'confidence' => 'inaccessible', 'evidence' => array( 'status' => $s, 'error' => isset( $d['error'] ) ? $d['error'] : '', 'linked_from' => $src ) );
				continue;
			}
			if ( $s >= 400 ) {
				$issues[] = array( 'type' => 'http_error', 'url' => $url, 'evidence' => array( 'status' => $s, 'linked_from' => $src ) );
				foreach ( $src as $from ) {
					$issues[] = array( 'type' => 'broken_internal_link', 'url' => $from, 'extra' => Search::norm( $url ), 'evidence' => array( 'link' => $url, 'status' => $s ) );
				}
				continue;
			}
			$hops = isset( $d['chain'] ) ? count( $d['chain'] ) : 0;
			if ( $hops >= 2 ) {
				$issues[] = array( 'type' => 'redirect_chain', 'url' => $url, 'evidence' => array( 'hops' => $hops, 'chain' => $d['chain'], 'final' => $d['final'] ) );
			}
			if ( $hops >= 1 && $src ) {
				$issues[] = array( 'type' => 'internal_link_redirect', 'url' => $url, 'confidence' => 'inferred', 'evidence' => array( 'final' => $d['final'], 'linked_from' => $src ) );
			}
			if ( 200 !== $s || $hops >= 1 || ! empty( $d['non_html'] ) || ! isset( $d['title'] ) ) {
				continue;
			}
			$noindex = ! empty( $d['noindex'] );
			if ( '' !== $d['canonical'] && Search::norm( $d['canonical'] ) !== Search::norm( $url ) ) {
				$ch = md5( Search::norm( $d['canonical'] ) );
				if ( isset( $by[ $ch ] ) && 200 !== (int) $rows[ $by[ $ch ] ]['status'] ) {
					$issues[] = array( 'type' => 'canonical_broken', 'url' => $url, 'evidence' => array( 'canonical' => $d['canonical'], 'status' => (int) $rows[ $by[ $ch ] ]['status'] ) );
				} else {
					$issues[] = array( 'type' => 'canonical_mismatch', 'url' => $url, 'confidence' => 'inferred', 'evidence' => array( 'canonical' => $d['canonical'] ) );
				}
			}
			if ( $noindex && 'sitemap' === $r['found_on'] ) {
				$issues[] = array( 'type' => 'noindex_in_sitemap', 'url' => $url, 'evidence' => array( 'robots' => $d['robots'] ) );
			}
			if ( ! empty( $d['paginated'] ) && ! $noindex ) {
				$issues[] = array( 'type' => 'archive_indexable', 'url' => $url, 'confidence' => 'inferred', 'evidence' => array( 'robots' => '' !== $d['robots'] ? $d['robots'] : 'index (default)' ) );
			}
			if ( $noindex ) {
				continue; // content checks do not matter for pages kept out of search.
			}
			if ( '' === $d['title'] ) {
				$issues[] = array( 'type' => 'missing_title', 'url' => $url, 'evidence' => array() );
			} elseif ( empty( $d['paginated'] ) ) {
				$titles[ Text::lower( $d['title'] ) ][] = $url;
			}
			if ( '' === $d['description'] ) {
				$issues[] = array( 'type' => 'missing_description', 'url' => $url, 'confidence' => 'inferred', 'evidence' => array() );
			} elseif ( empty( $d['paginated'] ) ) {
				$descs[ Text::lower( $d['description'] ) ][] = $url;
			}
			if ( 0 === (int) $d['h1'] ) {
				$issues[] = array( 'type' => 'h1_missing', 'url' => $url, 'evidence' => array() );
			} elseif ( (int) $d['h1'] > 1 ) {
				$issues[] = array( 'type' => 'h1_multiple', 'url' => $url, 'confidence' => 'inferred', 'evidence' => array( 'count' => (int) $d['h1'] ) );
			}
			if ( ! empty( $d['heading_skip'] ) ) {
				$issues[] = array( 'type' => 'heading_order', 'url' => $url, 'confidence' => 'inferred', 'evidence' => array() );
			}
			if ( ! empty( $d['images_noalt'] ) ) {
				$issues[] = array( 'type' => 'image_alt_missing', 'url' => $url, 'evidence' => array( 'images' => $d['images_noalt'], 'of' => (int) $d['images'] ) );
			}
			if ( ! empty( $d['schema_bad'] ) ) {
				$issues[] = array( 'type' => 'schema_invalid', 'url' => $url, 'evidence' => array( 'problems' => $d['schema_bad'] ) );
			}
			if ( $full && 'sitemap' === $r['found_on'] && ! $src ) {
				$issues[] = array( 'type' => 'orphan_url', 'url' => $url, 'confidence' => 'inferred', 'evidence' => array( 'note' => __( 'No crawled page links here. Pages beyond the crawl limits were not checked.', 'publishrank' ) ) );
			}
		}
		foreach ( array( 'duplicate_title' => $titles, 'duplicate_description' => $descs ) as $type => $groups ) {
			foreach ( $groups as $text => $urls ) {
				$urls = array_values( array_unique( $urls ) );
				if ( count( $urls ) < 2 ) {
					continue;
				}
				foreach ( $urls as $u ) {
					$issues[] = array( 'type' => $type, 'url' => $u, 'confidence' => 'inferred', 'evidence' => array( 'text' => Text::cut( $text, 140 ), 'shared_with' => array_slice( array_values( array_diff( $urls, array( $u ) ) ), 0, 5 ) ) );
				}
			}
		}
		return $issues;
	}

	/** Rows of a run for the results table and the CSV export. */
	public static function rows( $run_id, $paged = 1, $per = 50, $filter = '' ) {
		global $wpdb;
		if ( ! self::ready() ) {
			return array( 'rows' => array(), 'total' => 0 );
		}
		$table = Database::table( 'intel_crawl' );
		$cond  = 'errors' === $filter ? ' AND (status = 0 OR status >= 400)' : ( 'redirects' === $filter ? ' AND status >= 300 AND status < 400' : ( 'ok' === $filter ? ' AND status = 200' : '' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE run_id = %d{$cond}", $run_id ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT url,depth,state,status,found_on,data,checked_at FROM {$table} WHERE run_id = %d{$cond} ORDER BY id ASC LIMIT %d OFFSET %d", $run_id, max( 1, min( 5000, (int) $per ) ), ( max( 1, (int) $paged ) - 1 ) * $per ), ARRAY_A );
		// phpcs:enable
		foreach ( (array) $rows as $i => $r ) {
			$d                  = json_decode( (string) $r['data'], true );
			$rows[ $i ]['data'] = is_array( $d ) ? $d : array();
		}
		return array( 'rows' => (array) $rows, 'total' => $total );
	}
}
