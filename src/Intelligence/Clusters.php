<?php
/**
 * Content Topic Cluster Manager (3.1). Clusters are editorial groupings saved by the user; PublishRank only
 * suggests them and reports on their internal links. It never merges, rewrites or links articles by itself.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Meta\PostMeta;

defined( 'ABSPATH' ) || exit;

final class Clusters {
	const OPTION    = 'publishrank_intel_clusters';
	const MAX       = 100;
	const MAX_POSTS = 60;
	const SCAN      = 300;

	/** @return array<int,array{id:string,name:string,pillar:int,posts:int[]}> */
	public static function all() {
		$c = get_option( self::OPTION, array() );
		return is_array( $c ) ? array_values( $c ) : array();
	}

	public static function get( $id ) {
		foreach ( self::all() as $c ) {
			if ( $c['id'] === $id ) {
				return $c;
			}
		}
		return null;
	}

	/** Create or update. Posts must be published and of a supported type. @return array|\WP_Error */
	public static function save( $id, $name, array $posts, $pillar = 0 ) {
		$name = trim( sanitize_text_field( (string) $name ) );
		if ( '' === $name ) {
			return new \WP_Error( 'publishrank_cluster_name', __( 'Give the cluster a name.', 'publishrank' ) );
		}
		$clean = array();
		foreach ( array_unique( array_map( 'absint', $posts ) ) as $pid ) {
			if ( $pid && 'publish' === get_post_status( $pid ) && in_array( get_post_type( $pid ), PostMeta::post_types(), true ) ) {
				$clean[] = $pid;
			}
		}
		$clean  = array_slice( $clean, 0, self::MAX_POSTS );
		$pillar = in_array( (int) $pillar, $clean, true ) ? (int) $pillar : 0;
		$all    = self::all();
		$row    = array( 'id' => '' !== (string) $id ? sanitize_key( $id ) : substr( md5( uniqid( 'c', true ) ), 0, 10 ), 'name' => substr( $name, 0, 80 ), 'pillar' => $pillar, 'posts' => $clean );
		$done   = false;
		foreach ( $all as $i => $c ) {
			if ( $c['id'] === $row['id'] ) {
				$all[ $i ] = $row;
				$done      = true;
			}
		}
		if ( ! $done ) {
			if ( count( $all ) >= self::MAX ) {
				return new \WP_Error( 'publishrank_cluster_limit', __( 'The maximum number of clusters is reached.', 'publishrank' ) );
			}
			$all[] = $row;
		}
		update_option( self::OPTION, $all, false );
		Store::audit( $done ? 'cluster_update' : 'cluster_create', $row['name'] );
		return $row;
	}

	public static function delete( $id ) {
		$all  = self::all();
		$keep = array();
		foreach ( $all as $c ) {
			if ( $c['id'] !== $id ) {
				$keep[] = $c;
			}
		}
		if ( count( $keep ) === count( $all ) ) {
			return false;
		}
		update_option( self::OPTION, $keep, false );
		Store::audit( 'cluster_delete', (string) $id );
		return true;
	}

	/** Latest published posts with the vocabulary used for grouping (bounded). */
	private static function corpus() {
		$ids = get_posts(
			array(
				'post_type'      => PostMeta::post_types(),
				'post_status'    => 'publish',
				'posts_per_page' => self::SCAN,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$tags = wp_get_post_terms( $id, 'post_tag', array( 'fields' => 'names' ) );
			$out[ $id ] = array(
				'title' => get_the_title( $id ),
				'tags'  => is_wp_error( $tags ) ? array() : array_map( array( Text::class, 'lower' ), $tags ),
				'stems' => array_values( array_unique( array_merge( Text::content_stems( get_the_title( $id ) ), Text::content_stems( is_wp_error( $tags ) ? '' : implode( ' ', $tags ) ), Text::content_stems( (string) PostMeta::get( $id, PostMeta::FOCUS_KEYWORD, '' ) ) ) ) ),
			);
		}
		return $out;
	}

	/**
	 * Suggested clusters: published articles that share vocabulary in title, tags and focus keyphrase and are
	 * not yet in a saved cluster. Suggestions are never saved automatically.
	 *
	 * @return array<int,array{name:string,posts:int[],shared:string[]}>
	 */
	public static function suggestions() {
		$corpus = self::corpus();
		$taken  = array();
		foreach ( self::all() as $c ) {
			foreach ( $c['posts'] as $p ) {
				$taken[ $p ] = true;
			}
		}
		$ids    = array_values( array_diff( array_keys( $corpus ), array_keys( $taken ) ) );
		$parent = array_combine( $ids, $ids );
		$find   = static function ( $x ) use ( &$parent ) {
			while ( $parent[ $x ] !== $x ) {
				$parent[ $x ] = $parent[ $parent[ $x ] ];
				$x            = $parent[ $x ];
			}
			return $x;
		};
		$index = array();
		foreach ( $ids as $id ) {
			foreach ( $corpus[ $id ]['stems'] as $s ) {
				$index[ $s ][] = $id;
			}
		}
		// A shared tag is a deliberate editorial grouping: it joins articles on its own (very common tags are skipped).
		$by_tag = array();
		foreach ( $ids as $id ) {
			foreach ( $corpus[ $id ]['tags'] as $tag ) {
				$by_tag[ $tag ][] = $id;
			}
		}
		foreach ( $by_tag as $members ) {
			$c = count( $members );
			if ( $c < 2 || $c > 40 ) {
				continue;
			}
			for ( $a = 1; $a < $c; $a++ ) {
				$ra = $find( $members[0] );
				$rb = $find( $members[ $a ] );
				if ( $ra !== $rb ) {
					$parent[ $rb ] = $ra;
				}
			}
		}
		foreach ( $index as $members ) {
			$c = count( $members );
			if ( $c < 2 || $c > 40 ) {
				continue;
			}
			for ( $a = 0; $a < $c; $a++ ) {
				for ( $b = $a + 1; $b < $c; $b++ ) {
					if ( count( array_intersect( $corpus[ $members[ $a ] ]['stems'], $corpus[ $members[ $b ] ]['stems'] ) ) >= 2 && Text::jaccard( $corpus[ $members[ $a ] ]['stems'], $corpus[ $members[ $b ] ]['stems'] ) >= 0.25 ) {
						$ra = $find( $members[ $a ] );
						$rb = $find( $members[ $b ] );
						if ( $ra !== $rb ) {
							$parent[ $rb ] = $ra;
						}
					}
				}
			}
		}
		$groups = array();
		foreach ( $ids as $id ) {
			$groups[ $find( $id ) ][] = $id;
		}
		$out = array();
		foreach ( $groups as $members ) {
			if ( count( $members ) < 3 ) {
				continue;
			}
			$freq = array();
			foreach ( $members as $m ) {
				foreach ( $corpus[ $m ]['stems'] as $s ) {
					$freq[ $s ] = ( isset( $freq[ $s ] ) ? $freq[ $s ] : 0 ) + 1;
				}
			}
			arsort( $freq );
			$shared = array_slice( array_keys( array_filter( $freq, static function ( $n ) { return $n >= 2; } ) ), 0, 3 );
			$out[]  = array( 'name' => ucwords( implode( ' ', $shared ) ), 'posts' => array_slice( $members, 0, self::MAX_POSTS ), 'shared' => $shared );
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return count( $b['posts'] ) - count( $a['posts'] );
			}
		);
		return array_slice( $out, 0, 12 );
	}

	/** Internal links found in a post's content, as target post IDs. */
	public static function links_from( $post_id, array $url_map ) {
		$post = get_post( $post_id );
		$out  = array();
		if ( $post && preg_match_all( '/<a\b[^>]*href\s*=\s*["\']([^"\']+)["\']/i', (string) $post->post_content, $m ) ) {
			foreach ( $m[1] as $href ) {
				$n = Search::norm( Crawler::absolute( $href, home_url( '/' ) ) );
				if ( isset( $url_map[ $n ] ) && $url_map[ $n ] !== (int) $post_id ) {
					$out[ $url_map[ $n ] ] = true;
				}
			}
		}
		return array_keys( $out );
	}

	/**
	 * Link analysis of one cluster.
	 *
	 * @return array{pillar:int,pillar_reason:string,nodes:array,edges:array,missing:array,overlaps:array,isolated:int[]}
	 */
	public static function analyse( array $cluster ) {
		$posts = array_values( array_filter( $cluster['posts'], static function ( $p ) { return 'publish' === get_post_status( $p ); } ) );
		$map   = array();
		foreach ( $posts as $p ) {
			$map[ Search::norm( (string) get_permalink( $p ) ) ] = (int) $p;
		}
		$out_links = array();
		$inbound   = array_fill_keys( $posts, 0 );
		$edges     = array();
		foreach ( $posts as $p ) {
			$out_links[ $p ] = self::links_from( $p, $map );
			foreach ( $out_links[ $p ] as $to ) {
				++$inbound[ $to ];
				$edges[] = array( $p, $to );
			}
		}
		$pillar = (int) $cluster['pillar'];
		$reason = __( 'Chosen by you.', 'publishrank' );
		if ( ! $pillar || ! in_array( $pillar, $posts, true ) ) {
			$pillar = 0;
			foreach ( $posts as $p ) {
				if ( '1' === (string) PostMeta::get( $p, PostMeta::CORNERSTONE, '0' ) ) {
					$pillar = $p;
					$reason = __( 'Marked as cornerstone content.', 'publishrank' );
					break;
				}
			}
			if ( ! $pillar && $posts ) {
				arsort( $inbound );
				$best = (int) key( $inbound );
				if ( $inbound[ $best ] > 0 ) {
					$pillar = $best;
					$reason = sprintf( /* translators: %d: number of links */ __( 'Receives the most links from the other articles in the cluster (%d).', 'publishrank' ), $inbound[ $best ] );
				} else {
					$longest = 0;
					foreach ( $posts as $p ) {
						$len = strlen( (string) get_post_field( 'post_content', $p ) );
						if ( $len > $longest ) {
							$longest = $len;
							$pillar  = $p;
						}
					}
					$reason = __( 'The longest article; no article in the cluster links to another yet.', 'publishrank' );
				}
			}
		}
		$missing  = array();
		$isolated = array();
		foreach ( $posts as $p ) {
			if ( $p === $pillar ) {
				continue;
			}
			if ( ! in_array( $pillar, $out_links[ $p ], true ) ) {
				$missing[] = array( 'from' => $p, 'to' => $pillar, 'kind' => 'to_pillar' );
			}
			if ( $pillar && ! in_array( $p, $out_links[ $pillar ], true ) ) {
				$missing[] = array( 'from' => $pillar, 'to' => $p, 'kind' => 'from_pillar' );
			}
			if ( 0 === $inbound[ $p ] && ! $out_links[ $p ] ) {
				$isolated[] = $p;
			}
		}
		$overlaps = array();
		$stems    = array();
		foreach ( $posts as $p ) {
			$stems[ $p ] = array_unique( Text::content_stems( get_the_title( $p ) ) );
		}
		for ( $a = 0, $n = count( $posts ); $a < $n; $a++ ) {
			for ( $b = $a + 1; $b < $n; $b++ ) {
				$sim = Text::jaccard( $stems[ $posts[ $a ] ], $stems[ $posts[ $b ] ] );
				if ( $sim >= 0.6 ) {
					$overlaps[] = array( 'a' => $posts[ $a ], 'b' => $posts[ $b ], 'similarity' => (int) round( $sim * 100 ) );
				}
			}
		}
		$nodes = array();
		foreach ( $posts as $p ) {
			$nodes[] = array( 'id' => $p, 'title' => get_the_title( $p ), 'in' => $inbound[ $p ], 'out' => count( $out_links[ $p ] ), 'pillar' => $p === $pillar );
		}
		return array( 'pillar' => $pillar, 'pillar_reason' => $reason, 'nodes' => $nodes, 'edges' => $edges, 'missing' => $missing, 'overlaps' => $overlaps, 'isolated' => $isolated );
	}

	/** Search queries the cluster's pages are shown for whose words appear in none of the cluster's titles. */
	public static function gaps( array $cluster, $limit = 8 ) {
		$pair = Search::pair();
		if ( ! $pair['cur'] ) {
			return null; // no Search Console data: gaps cannot be measured, and none are guessed.
		}
		$titles = array();
		foreach ( $cluster['posts'] as $p ) {
			$titles = array_merge( $titles, Text::content_stems( get_the_title( $p ) ) );
		}
		$gaps = array();
		foreach ( $cluster['posts'] as $p ) {
			foreach ( Search::qp_rows( $pair['cur'], 60, Search::hash( (string) get_permalink( $p ) ) ) as $r ) {
				if ( $r['impressions'] >= 30 && ! $r['branded'] && QueryIntel::unexpected( $r['query'], $titles ) ) {
					$gaps[ $r['query'] ] = array( 'query' => $r['query'], 'impressions' => $r['impressions'] + ( isset( $gaps[ $r['query'] ] ) ? $gaps[ $r['query'] ]['impressions'] : 0 ), 'page' => $r['page'] );
				}
			}
		}
		usort(
			$gaps,
			static function ( $a, $b ) {
				return $b['impressions'] - $a['impressions'];
			}
		);
		return array_slice( $gaps, 0, $limit );
	}

	/** Inline SVG of the cluster: pillar in the centre, existing links solid, missing pillar links dashed. */
	public static function svg( array $analysis ) {
		$nodes = $analysis['nodes'];
		$n     = count( $nodes );
		if ( ! $n ) {
			return '';
		}
		$w   = 640;
		$h   = 360;
		$pos = array();
		$i   = 0;
		$others = max( 1, $n - ( $analysis['pillar'] ? 1 : 0 ) );
		foreach ( $nodes as $node ) {
			if ( $node['pillar'] ) {
				$pos[ $node['id'] ] = array( $w / 2, $h / 2 );
				continue;
			}
			$angle              = 2 * M_PI * $i / $others - M_PI / 2;
			$pos[ $node['id'] ] = array( $w / 2 + 250 * cos( $angle ), $h / 2 + 135 * sin( $angle ) );
			++$i;
		}
		$svg = '<svg class="pri-graph" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr__( 'Cluster link map: solid lines are existing links, dashed lines are missing links to or from the pillar page.', 'publishrank' ) . '"><defs><marker id="pri-arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto"><path d="M0 0L10 5L0 10z" fill="#5B3DF5"/></marker></defs>';
		foreach ( $analysis['missing'] as $m ) {
			if ( isset( $pos[ $m['from'] ], $pos[ $m['to'] ] ) && 'to_pillar' === $m['kind'] ) {
				$svg .= sprintf( '<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="#C2410C" stroke-width="1.5" stroke-dasharray="5 5"/>', $pos[ $m['from'] ][0], $pos[ $m['from'] ][1], $pos[ $m['to'] ][0], $pos[ $m['to'] ][1] );
			}
		}
		foreach ( $analysis['edges'] as $e ) {
			if ( isset( $pos[ $e[0] ], $pos[ $e[1] ] ) ) {
				$dx  = $pos[ $e[1] ][0] - $pos[ $e[0] ][0];
				$dy  = $pos[ $e[1] ][1] - $pos[ $e[0] ][1];
				$len = max( 1, sqrt( $dx * $dx + $dy * $dy ) );
				$svg .= sprintf( '<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="#5B3DF5" stroke-width="1.6" marker-end="url(#pri-arrow)"/>', $pos[ $e[0] ][0], $pos[ $e[0] ][1], $pos[ $e[1] ][0] - $dx / $len * 14, $pos[ $e[1] ][1] - $dy / $len * 14 );
			}
		}
		foreach ( $nodes as $k => $node ) {
			list( $x, $y ) = $pos[ $node['id'] ];
			$svg .= sprintf( '<g><title>%s</title><circle cx="%.1f" cy="%.1f" r="%d" fill="%s" stroke="#fff" stroke-width="2"/><text x="%.1f" y="%.1f" text-anchor="middle" font-size="11" font-weight="700" fill="#fff">%s</text></g>', esc_html( $node['title'] ), $x, $y, $node['pillar'] ? 16 : 11, $node['pillar'] ? '#D6336C' : ( 0 === $node['in'] + $node['out'] ? '#8A8FA3' : '#3A22C4' ), $x, $y + 4, $node['pillar'] ? '★' : (string) ( $k + 1 ) );
		}
		return $svg . '</svg>';
	}

	/** Published articles that belong to no saved cluster (bounded to the scanned set). */
	public static function unclustered( $limit = 50 ) {
		$taken = array();
		foreach ( self::all() as $c ) {
			foreach ( $c['posts'] as $p ) {
				$taken[ $p ] = true;
			}
		}
		$out = array();
		foreach ( array_keys( self::corpus() ) as $id ) {
			if ( ! isset( $taken[ $id ] ) ) {
				$out[] = $id;
			}
		}
		return array_slice( $out, 0, $limit );
	}
}
