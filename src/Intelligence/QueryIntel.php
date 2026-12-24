<?php
/**
 * Search Query Intelligence (3.1): pure classification and comparison logic for Search Console rows.
 * No WordPress calls and no network: everything is derived from rows Google returned. Nothing is estimated
 * or invented; a metric that Google did not return is shown as absent.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

final class QueryIntel {
	/** Rough organic CTR by position, used only to rank opportunities against each other (not shown as a forecast). */
	private static $curve = array( 1 => 0.28, 2 => 0.15, 3 => 0.10, 4 => 0.07, 5 => 0.05, 6 => 0.04, 7 => 0.03, 8 => 0.025, 9 => 0.02, 10 => 0.018 );

	public static function expected_ctr( $position ) {
		$p = (int) round( max( 1, (float) $position ) );
		return isset( self::$curve[ $p ] ) ? self::$curve[ $p ] : ( $p <= 20 ? 0.008 : 0.002 );
	}

	/** @return string informational|navigational|transactional|commercial|local|news */
	public static function intent( $query, array $brand_terms = array() ) {
		$q = ' ' . Text::lower( $query ) . ' ';
		if ( preg_match( '/\b(near me|nearby|open now|closest|directions to|opening hours)\b/u', $q ) ) {
			return 'local';
		}
		if ( preg_match( '/\b(buy|price|prices|pricing|order|coupon|discount|deal|deals|cheap|for sale|purchase|shop|subscribe|subscription|download|booking|book online|rates?)\b/u', $q ) ) {
			return 'transactional';
		}
		if ( preg_match( '/\b(best|top \d+|top|review|reviews|vs|versus|compare|comparison|alternative|alternatives|worth it|pros and cons)\b/u', $q ) ) {
			return 'commercial';
		}
		if ( preg_match( '/\b(today|latest|live|breaking|news|update|updates|score|scores|result|results|yesterday|tonight|this week|headlines)\b/u', $q ) ) {
			return 'news';
		}
		if ( preg_match( '/\b(login|log in|sign in|signin|website|official site|homepage|contact|app|e-?paper|facebook|twitter|youtube|instagram)\b/u', $q ) || self::is_branded( $query, $brand_terms ) ) {
			return 'navigational';
		}
		return 'informational';
	}

	public static function is_branded( $query, array $brand_terms ) {
		$q       = Text::lower( $query );
		$compact = preg_replace( '/[^\p{L}\p{N}]/u', '', $q );
		foreach ( $brand_terms as $term ) {
			$term = Text::lower( $term );
			if ( '' === $term ) {
				continue;
			}
			if ( false !== strpos( $q, $term ) || false !== strpos( (string) $compact, (string) preg_replace( '/[^\p{L}\p{N}]/u', '', $term ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Group queries by shared vocabulary (stems). Bounded: only the first $limit queries are clustered.
	 *
	 * @param array<int,array{query:string,impressions:int}> $rows Sorted by impressions, highest first.
	 * @return array<string,string> query => cluster label (the highest-impression query of its group).
	 */
	public static function clusters( array $rows, $limit = 400 ) {
		$rows   = array_slice( array_values( $rows ), 0, $limit );
		$stems  = array();
		$parent = array();
		foreach ( $rows as $i => $r ) {
			$stems[ $i ]  = array_values( array_unique( Text::content_stems( $r['query'] ) ) );
			$parent[ $i ] = $i;
		}
		$find = static function ( $x ) use ( &$parent ) {
			while ( $parent[ $x ] !== $x ) {
				$parent[ $x ] = $parent[ $parent[ $x ] ];
				$x            = $parent[ $x ];
			}
			return $x;
		};
		// Inverted index keeps this near-linear instead of comparing every pair.
		$index = array();
		foreach ( $stems as $i => $list ) {
			foreach ( $list as $s ) {
				$index[ $s ][] = $i;
			}
		}
		foreach ( $index as $members ) {
			$c = count( $members );
			if ( $c < 2 || $c > 60 ) {
				continue; // a stem shared by very many queries is too generic to define a topic.
			}
			for ( $a = 0; $a < $c; $a++ ) {
				for ( $b = $a + 1; $b < $c; $b++ ) {
					if ( Text::jaccard( $stems[ $members[ $a ] ], $stems[ $members[ $b ] ] ) >= 0.5 ) {
						$ra = $find( $members[ $a ] );
						$rb = $find( $members[ $b ] );
						if ( $ra !== $rb ) {
							$parent[ max( $ra, $rb ) ] = min( $ra, $rb ); // lowest index = highest impressions = label.
						}
					}
				}
			}
		}
		$out = array();
		foreach ( $rows as $i => $r ) {
			$out[ $r['query'] ] = $rows[ $find( $i ) ]['query'];
		}
		return $out;
	}

	/** Percentage change, or null when the earlier value is zero (no meaningful percentage exists). */
	public static function change( $now, $then ) {
		if ( ! $then ) {
			return null;
		}
		return round( ( $now - $then ) / $then * 100, 1 );
	}

	/**
	 * One recommended action for a query row. Returns the opportunity type, a priority number used only for
	 * sorting, and the reason in words.
	 *
	 * @param array $row  query, clicks, impressions, position, pages (int), prev_impressions|null, prev_clicks|null, prev_position|null.
	 * @return array{type:string,priority:float,action:string,why:string}
	 */
	public static function opportunity( array $row ) {
		$impr  = (int) $row['impressions'];
		$click = (int) $row['clicks'];
		$pos   = (float) $row['position'];
		$ctr   = $impr ? $click / $impr : 0.0;
		$prev  = isset( $row['prev_impressions'] ) ? (int) $row['prev_impressions'] : null;
		$t     = static function ( $s ) {
			return function_exists( '__' ) ? __( $s, 'publishrank' ) : $s; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		};
		if ( $impr < 30 ) {
			return array( 'type' => 'low_data', 'priority' => 0.0, 'action' => $t( 'No action: too few impressions to judge.' ), 'why' => sprintf( $t( '%d impressions in the period is below the 30 needed for a reliable reading.' ), $impr ) );
		}
		$exp = self::expected_ctr( $pos );
		if ( 0 === $click && $impr >= 100 && $pos <= 15 ) {
			return array( 'type' => 'zero_click', 'priority' => $impr * $exp, 'action' => $t( 'Rewrite the title and description to match what this search is asking.' ), 'why' => sprintf( $t( 'Shown %1$d times at average position %2$s without a single click.' ), $impr, number_format( $pos, 1 ) ) );
		}
		if ( $pos <= 5 && $ctr < $exp * 0.5 && $impr >= 100 ) {
			return array( 'type' => 'low_ctr', 'priority' => $impr * ( $exp - $ctr ), 'action' => $t( 'Open Click Rescue for the ranking page: the snippet under-performs for its position.' ), 'why' => sprintf( $t( 'CTR is %1$s%% at position %2$s; pages at this position usually get clearly more.' ), number_format( $ctr * 100, 1 ), number_format( $pos, 1 ) ) );
		}
		if ( null !== $prev && $prev >= 50 && $impr < $prev * 0.6 ) {
			return array( 'type' => 'declining', 'priority' => ( $prev - $impr ) * $exp, 'action' => $t( 'Check the ranking page in Content Decay and refresh it if it is out of date.' ), 'why' => sprintf( $t( 'Impressions fell from %1$d to %2$d against the previous period.' ), $prev, $impr ) );
		}
		if ( $pos > 3 && $pos <= 15 && $impr >= 50 ) {
			return array( 'type' => 'striking', 'priority' => $impr * ( self::expected_ctr( 3 ) - $ctr ), 'action' => $t( 'Strengthen the ranking page for this query: cover it in a heading and add internal links to the page.' ), 'why' => sprintf( $t( 'Average position %s: close enough to the top results that a better page can move up.' ), number_format( $pos, 1 ) ) );
		}
		if ( null !== $prev && $impr >= 100 && ( 0 === $prev || $impr > $prev * 1.5 ) ) {
			return array( 'type' => 'rising', 'priority' => ( $impr - (int) $prev ) * $exp, 'action' => $t( 'Demand is growing: make sure a current, complete article answers this query.' ), 'why' => 0 === $prev ? sprintf( $t( 'New in this period with %d impressions.' ), $impr ) : sprintf( $t( 'Impressions rose from %1$d to %2$d.' ), $prev, $impr ) );
		}
		return array( 'type' => 'steady', 'priority' => 0.0, 'action' => $t( 'No action needed.' ), 'why' => $t( 'Performance is in the normal range for its position and is not changing sharply.' ) );
	}

	/**
	 * Find queries for which several pages are shown, and say whether that looks like competition.
	 * Overlap alone is never a reason to merge: the verdict is "legitimate" or "review", with the evidence.
	 *
	 * @param array<int,array{query:string,page:string,clicks:int,impressions:int,position:float,branded?:int,intent?:string}> $rows
	 * @param string $home Home URL (to recognise the homepage).
	 * @return array<int,array{query:string,verdict:string,reason:string,pages:array,impressions:int}>
	 */
	public static function cannibalisation( array $rows, $home = '' ) {
		$by = array();
		foreach ( $rows as $r ) {
			$by[ $r['query'] ][] = $r;
		}
		$t   = static function ( $s ) {
			return function_exists( '__' ) ? __( $s, 'publishrank' ) : $s; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		};
		$out = array();
		foreach ( $by as $query => $pages ) {
			if ( count( $pages ) < 2 ) {
				continue;
			}
			$total = 0;
			foreach ( $pages as $p ) {
				$total += (int) $p['impressions'];
			}
			if ( $total < 50 ) {
				continue;
			}
			// Only pages with a meaningful share count: a page shown a handful of times is noise.
			$real = array();
			foreach ( $pages as $p ) {
				if ( (int) $p['impressions'] >= max( 10, $total * 0.15 ) ) {
					$real[] = $p;
				}
			}
			if ( count( $real ) < 2 ) {
				continue;
			}
			usort(
				$real,
				static function ( $a, $b ) {
					return (int) $b['impressions'] - (int) $a['impressions'];
				}
			);
			$clicks = 0;
			$top    = $real[0];
			foreach ( $real as $p ) {
				$clicks += (int) $p['clicks'];
				if ( (int) $p['clicks'] > (int) $top['clicks'] ) {
					$top = $p;
				}
			}
			$home_n   = rtrim( (string) $home, '/' );
			$has_home = false;
			$archive  = false;
			foreach ( $real as $p ) {
				$u = rtrim( (string) $p['page'], '/' );
				if ( '' !== $home_n && $u === $home_n ) {
					$has_home = true;
				}
				if ( preg_match( '#/(category|tag|topic|author|section)/#', (string) $p['page'] ) ) {
					$archive = true;
				}
			}
			$verdict = 'review';
			if ( ! empty( $real[0]['branded'] ) || ( isset( $real[0]['intent'] ) && 'navigational' === $real[0]['intent'] ) ) {
				$verdict = 'legitimate';
				$reason  = $t( 'Branded or navigational search: Google normally shows several pages of the same site (sitelinks).' );
			} elseif ( $has_home || $archive ) {
				$verdict = 'legitimate';
				$reason  = $t( 'One of the pages is the homepage or an archive listing; showing it next to an article is normal.' );
			} elseif ( $clicks > 0 && (int) $top['clicks'] / $clicks >= 0.8 && (float) $top['position'] <= 3.5 ) {
				$verdict = 'legitimate';
				$reason  = sprintf( $t( 'One page clearly wins: it takes %d%% of the clicks at a top-3 position. The other page is extra visibility.' ), (int) round( (int) $top['clicks'] / $clicks * 100 ) );
			} else {
				$reason = sprintf( $t( '%1$d pages split the impressions and none holds a top-3 position (best average position %2$s). They may be competing for the same search.' ), count( $real ), number_format( min( array_map( static function ( $p ) { return (float) $p['position']; }, $real ) ), 1 ) );
			}
			$out[] = array( 'query' => (string) $query, 'verdict' => $verdict, 'reason' => $reason, 'pages' => array_slice( $real, 0, 5 ), 'impressions' => $total );
		}
		usort(
			$out,
			static function ( $a, $b ) {
				if ( $a['verdict'] !== $b['verdict'] ) {
					return 'review' === $a['verdict'] ? -1 : 1;
				}
				return $b['impressions'] - $a['impressions'];
			}
		);
		return $out;
	}

	/** True when none of the query's content words occur in the page vocabulary (title + body stems). */
	public static function unexpected( $query, array $page_stems ) {
		$stems = array_unique( Text::content_stems( $query ) );
		if ( ! $stems ) {
			return false;
		}
		$set = array_fill_keys( $page_stems, true );
		foreach ( $stems as $s ) {
			if ( isset( $set[ $s ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Content decay verdict for one page across equivalent periods (oldest first).
	 *
	 * @param array<int,array{clicks:int,impressions:int,position:float,queries?:int}> $periods At least two.
	 * @param array $th decay_min_impr, decay_drop_pct, decay_position.
	 * @return array{decaying:bool,signals:array,reasons:array,actions:array,change:array}|null null = not enough data.
	 */
	public static function decay( array $periods, array $th ) {
		$n = count( $periods );
		if ( $n < 2 ) {
			return null;
		}
		$cur  = $periods[ $n - 1 ];
		$prev = $periods[ $n - 2 ];
		$min  = isset( $th['decay_min_impr'] ) ? (int) $th['decay_min_impr'] : 200;
		$drop = isset( $th['decay_drop_pct'] ) ? (int) $th['decay_drop_pct'] : 25;
		$posd = isset( $th['decay_position'] ) ? (float) $th['decay_position'] : 2.0;
		// Small datasets fluctuate by chance: require volume in the earlier period before judging.
		if ( (int) $prev['impressions'] < $min ) {
			return null;
		}
		$t = static function ( $s ) {
			return function_exists( '__' ) ? __( $s, 'publishrank' ) : $s; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		};
		$change = array(
			'clicks'      => self::change( (int) $cur['clicks'], (int) $prev['clicks'] ),
			'impressions' => self::change( (int) $cur['impressions'], (int) $prev['impressions'] ),
			'position'    => round( (float) $cur['position'] - (float) $prev['position'], 1 ),
			'ctr'         => self::change( $cur['impressions'] ? $cur['clicks'] / $cur['impressions'] : 0, $prev['impressions'] ? $prev['clicks'] / $prev['impressions'] : 0 ),
			'queries'     => isset( $cur['queries'], $prev['queries'] ) ? self::change( (int) $cur['queries'], (int) $prev['queries'] ) : null,
		);
		$signals = array();
		$reasons = array();
		$actions = array();
		if ( null !== $change['clicks'] && $change['clicks'] <= -$drop && (int) $prev['clicks'] >= 10 ) {
			$signals[] = 'clicks';
		}
		if ( null !== $change['impressions'] && $change['impressions'] <= -$drop ) {
			$signals[] = 'impressions';
		}
		if ( $change['position'] >= $posd ) {
			$signals[] = 'position';
		}
		if ( null !== $change['ctr'] && $change['ctr'] <= -$drop && (int) $prev['clicks'] >= 10 && ! in_array( 'position', $signals, true ) ) {
			$signals[] = 'ctr';
		}
		if ( null !== $change['queries'] && $change['queries'] <= -$drop && (int) $prev['queries'] >= 5 ) {
			$signals[] = 'queries';
		}
		$sustained = false;
		if ( $n >= 3 ) {
			$sustained = true;
			for ( $i = 1; $i < $n; $i++ ) {
				if ( (int) $periods[ $i ]['impressions'] >= (int) $periods[ $i - 1 ]['impressions'] ) {
					$sustained = false;
				}
			}
			if ( $sustained ) {
				$signals[] = 'sustained';
			}
		}
		if ( in_array( 'position', $signals, true ) ) {
			$reasons[] = sprintf( $t( 'Average position slipped by %s places, so other pages now rank above it.' ), number_format( $change['position'], 1 ) );
			$actions[] = $t( 'Compare the article with what now ranks above it and add what is missing; refresh facts and dates.' );
		}
		if ( in_array( 'impressions', $signals, true ) && ! in_array( 'position', $signals, true ) ) {
			$reasons[] = $t( 'Impressions fell while position held: fewer people may be searching for this (seasonal or fading interest), or the page lost queries.' );
			$actions[] = $t( 'Check the queries the page lost before rewriting anything; a seasonal topic needs no fix.' );
		}
		if ( in_array( 'ctr', $signals, true ) ) {
			$reasons[] = $t( 'The page is shown as often as before but clicked less: the snippet lost appeal or the results page changed.' );
			$actions[] = $t( 'Open Click Rescue to review the title and description.' );
		}
		if ( in_array( 'queries', $signals, true ) ) {
			$reasons[] = $t( 'The page is shown for fewer different searches than before.' );
			$actions[] = $t( 'Restore coverage of the sub-topics behind the lost queries.' );
		}
		if ( $sustained ) {
			$reasons[] = sprintf( $t( 'Impressions fell in each of the last %d periods, not just once.' ), $n - 1 );
		}
		$decaying = (bool) array_diff( $signals, array( 'sustained' ) );
		return array( 'decaying' => $decaying, 'signals' => $signals, 'reasons' => $reasons, 'actions' => array_values( array_unique( $actions ) ), 'change' => $change );
	}
}
