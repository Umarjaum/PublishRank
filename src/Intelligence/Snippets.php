<?php
/**
 * Click Rescue Studio (3.1): find search snippets that under-perform, explain why from the real queries,
 * offer alternative titles and descriptions from the existing local suggestion engine, and apply an approved
 * change with a stored revision that can be rolled back. Later performance is compared with the stored
 * baseline; nothing is predicted and no ranking improvement is promised.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Core\Capabilities;
use PublishRankSEO\Core\Database;
use PublishRankSEO\Meta\PostMeta;
use PublishRankSEO\Meta\SeoData;
use PublishRankSEO\SEO\ArticleIntelligence;

defined( 'ABSPATH' ) || exit;

final class Snippets {
	/** Fields Click Rescue may change, and the post meta key behind each. */
	public static function fields() {
		return array(
			'title'       => PostMeta::TITLE,
			'description' => PostMeta::DESCRIPTION,
		);
	}

	/**
	 * Pages whose snippet earns clearly fewer clicks than its position suggests.
	 *
	 * @return array<int,array{page:string,hash:string,post_id:int,clicks:int,impressions:int,position:float,ctr:float,expected:float}>
	 */
	public static function candidates( $limit = 50 ) {
		$pair = Search::pair( '', '', 'page' );
		if ( ! $pair['cur'] ) {
			return array();
		}
		$out = array();
		foreach ( Search::pages( $pair['cur'] ) as $hash => $p ) {
			if ( $p['impressions'] < 100 || $p['position'] > 15 ) {
				continue; // not enough data, or the problem is ranking rather than the snippet.
			}
			$ctr = $p['clicks'] / $p['impressions'];
			$exp = QueryIntel::expected_ctr( $p['position'] );
			if ( $ctr >= $exp * 0.6 ) {
				continue;
			}
			$out[] = array_merge( $p, array( 'hash' => $hash, 'post_id' => (int) url_to_postid( $p['page'] ), 'ctr' => $ctr, 'expected' => $exp, 'gap' => $p['impressions'] * ( $exp - $ctr ) ) );
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['gap'] <=> $a['gap'];
			}
		);
		return array_slice( $out, 0, $limit );
	}

	/** Current effective title and description of a post, and whether each is a manual override. */
	public static function current( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return null;
		}
		$data  = SeoData::for_post( $post );
		$title = PostMeta::get( $post_id, PostMeta::TITLE, '' );
		$desc  = PostMeta::get( $post_id, PostMeta::DESCRIPTION, '' );
		return array(
			'title'                => isset( $data['title'] ) ? (string) $data['title'] : (string) $post->post_title,
			'description'          => isset( $data['description'] ) ? (string) $data['description'] : '',
			'title_override'       => (string) $title,
			'description_override' => (string) $desc,
			'url'                  => (string) get_permalink( $post ),
		);
	}

	/**
	 * Diagnosis and alternatives for one post, from its real queries.
	 *
	 * @return array|null
	 */
	public static function studio( $post_id ) {
		$post = get_post( $post_id );
		$cur  = self::current( $post_id );
		if ( ! $post instanceof \WP_Post || ! $cur ) {
			return null;
		}
		$pair    = Search::pair();
		$queries = $pair['cur'] ? array_slice( Search::qp_rows( $pair['cur'], 200, Search::hash( $cur['url'] ) ), 0, 25 ) : array();
		$title_s = array_fill_keys( Text::content_stems( $cur['title'] ), true );
		$desc_s  = array_fill_keys( Text::content_stems( $cur['description'] ), true );
		$body_s  = Text::content_stems( $post->post_title . ' ' . Text::plain( $post->post_content ) );
		$find    = array();
		$intents = array();
		$missing = array();
		foreach ( $queries as $i => $q ) {
			$stems = array_unique( Text::content_stems( $q['query'] ) );
			$in_t  = 0;
			$in_d  = 0;
			foreach ( $stems as $s ) {
				$in_t += isset( $title_s[ $s ] ) ? 1 : 0;
				$in_d += isset( $desc_s[ $s ] ) ? 1 : 0;
			}
			$queries[ $i ]['in_title']       = $stems && $in_t === count( $stems );
			$queries[ $i ]['in_description'] = $stems && $in_d === count( $stems );
			$queries[ $i ]['unexpected']     = QueryIntel::unexpected( $q['query'], $body_s );
			$intents[ $q['intent'] ]         = ( isset( $intents[ $q['intent'] ] ) ? $intents[ $q['intent'] ] : 0 ) + $q['impressions'];
			if ( $i < 5 && ! $queries[ $i ]['in_title'] && ! $queries[ $i ]['unexpected'] ) {
				$missing[] = $q['query'];
			}
		}
		arsort( $intents );
		$dominant = $intents ? (string) key( $intents ) : '';
		if ( $missing ) {
			$find[] = array( 'id' => 'query_not_in_title', 'text' => sprintf( /* translators: %s: list of search queries */ __( 'The title does not contain the words of these top searches: %s. Searchers scan titles for their own words.', 'publishrank' ), implode( ', ', array_map( static function ( $m ) { return '“' . $m . '”'; }, $missing ) ) ) );
		}
		$t = Text::lower( $cur['title'] );
		if ( 'news' === $dominant && ! preg_match( '/\b(20\d{2}|today|latest|live|update|new)\b/', $t ) ) {
			$find[] = array( 'id' => 'intent_news', 'text' => __( 'Most impressions come from searches that want something current (“today”, “latest”, “live”), but the title does not signal that the page is up to date. Only add such a word if the page really is current.', 'publishrank' ) );
		} elseif ( 'commercial' === $dominant && ! preg_match( '/\b(best|top|review|compared|vs|guide)\b/', $t ) ) {
			$find[] = array( 'id' => 'intent_commercial', 'text' => __( 'Most impressions come from comparison searches (“best”, “review”, “vs”), but the title does not present the page as a comparison or review.', 'publishrank' ) );
		} elseif ( 'transactional' === $dominant && ! preg_match( '/\b(price|buy|cost|rates?|download|order)\b/', $t ) ) {
			$find[] = array( 'id' => 'intent_transactional', 'text' => __( 'Most impressions come from searches about prices or buying, but the title does not mention price, cost or how to get it.', 'publishrank' ) );
		} elseif ( 'informational' === $dominant && $queries && preg_match( '/^(how|what|why|when|where|who)\b/', Text::lower( $queries[0]['query'] ) ) && false === strpos( $cur['description'], '?' ) && ! preg_match( '/^(how|what|why|when|where|who)\b/', $t ) ) {
			$find[] = array( 'id' => 'intent_question', 'text' => sprintf( /* translators: %s: search query */ __( 'The top search is a question (“%s”) but neither the title nor the description is phrased as its answer.', 'publishrank' ), $queries[0]['query'] ) );
		}
		$tw = ArticleIntelligence::pixel_width( $cur['title'] );
		if ( $tw > 600 ) {
			$find[] = array( 'id' => 'title_truncated', 'text' => sprintf( /* translators: %d: pixels */ __( 'The title is about %d px wide; Google usually cuts titles near 600 px, so its end is probably not shown.', 'publishrank' ), $tw ) );
		}
		$dl = Text::len( $cur['description'] );
		if ( $dl < 70 ) {
			$find[] = array( 'id' => 'description_short', 'text' => sprintf( /* translators: %d: characters */ __( 'The description has %d characters: too short to give a reason to click.', 'publishrank' ), $dl ) );
		} elseif ( $dl > 160 ) {
			$find[] = array( 'id' => 'description_long', 'text' => sprintf( /* translators: %d: characters */ __( 'The description has %d characters; the end is likely cut off in results.', 'publishrank' ), $dl ) );
		}
		if ( '' === $cur['description_override'] ) {
			$find[] = array( 'id' => 'description_auto', 'text' => __( 'No description is written for this page: the one shown is generated automatically from the text.', 'publishrank' ) );
		}
		$unexpected = array_values( array_filter( $queries, static function ( $q ) { return ! empty( $q['unexpected'] ) && $q['impressions'] >= 20; } ) );
		if ( $unexpected ) {
			$find[] = array( 'id' => 'unexpected_queries', 'text' => sprintf( /* translators: %s: queries */ __( 'The page is shown for searches whose words do not appear in the article at all: %s. A new snippet will not help those searchers; consider whether another page should answer them.', 'publishrank' ), implode( ', ', array_map( static function ( $q ) { return '“' . $q['query'] . '”'; }, array_slice( $unexpected, 0, 4 ) ) ) ) );
		}
		return array(
			'post_id'      => (int) $post_id,
			'current'      => $cur,
			'queries'      => $queries,
			'dominant'     => $dominant,
			'findings'     => $find,
			'alternatives' => self::alternatives( $post, $cur, $queries ),
			'has_data'     => (bool) $queries,
		);
	}

	/**
	 * Alternatives from the existing local engine (headline and description suggesters) seeded with the page's
	 * real top query. Each one says what it changes and why. Text is only ever taken from the article itself.
	 */
	private static function alternatives( \WP_Post $post, array $cur, array $queries ) {
		$top = '';
		foreach ( $queries as $q ) {
			if ( empty( $q['unexpected'] ) && empty( $q['branded'] ) ) {
				$top = $q['query'];
				break;
			}
		}
		$titles = array();
		$seen   = array( Text::lower( $cur['title'] ) => true, Text::lower( $post->post_title ) => true );
		$push   = static function ( $value, $why ) use ( &$titles, &$seen ) {
			$value = trim( (string) $value );
			$key   = Text::lower( $value );
			if ( '' === $value || isset( $seen[ $key ] ) ) {
				return;
			}
			$seen[ $key ] = true;
			$titles[]     = array( 'value' => $value, 'why' => $why, 'px' => ArticleIntelligence::pixel_width( $value ) );
		};
		$engine = ArticleIntelligence::suggest_headline( $post->post_title, $top );
		foreach ( (array) ( is_array( $engine ) ? $engine : array( $engine ) ) as $row ) {
			$value = is_array( $row ) ? ( isset( $row['value'] ) ? $row['value'] : ( isset( $row['text'] ) ? $row['text'] : reset( $row ) ) ) : $row;
			if ( is_string( $value ) ) {
				$push( $value, '' !== $top ? sprintf( /* translators: %s: query */ __( 'From the local headline engine, using the top search “%s” as the subject.', 'publishrank' ), $top ) : __( 'From the local headline engine, based on the article headline.', 'publishrank' ) );
			}
		}
		if ( '' !== $top && false === stripos( $post->post_title, $top ) ) {
			$lead = function_exists( 'mb_convert_case' ) ? mb_convert_case( $top, MB_CASE_TITLE, 'UTF-8' ) : ucwords( $top );
			$push( $lead . ': ' . $post->post_title, sprintf( /* translators: %s: query */ __( 'Puts the exact words people search (“%s”) first, where they are read first and never cut off, followed by your own headline.', 'publishrank' ), $top ) );
		}
		if ( ArticleIntelligence::pixel_width( $cur['title'] ) > 600 && $cur['title'] !== $post->post_title ) {
			$push( $post->post_title, __( 'The headline alone, without the site name, fits the visible width.', 'publishrank' ) );
		}
		$paragraphs = array();
		foreach ( ContentInsights::parse( $post->post_content )['paragraphs'] as $p ) {
			$paragraphs[] = $p['text'];
		}
		$descs = array();
		for ( $v = 0; $v < 3; $v++ ) {
			$d = ArticleIntelligence::suggest_description( $paragraphs, (string) $post->post_excerpt, $v );
			$d = is_array( $d ) ? ( isset( $d['value'] ) ? $d['value'] : (string) reset( $d ) ) : (string) $d;
			if ( '' !== $d && Text::lower( $d ) !== Text::lower( $cur['description'] ) && ! in_array( $d, wp_list_pluck( $descs, 'value' ), true ) ) {
				$descs[] = array( 'value' => $d, 'why' => 0 === $v ? __( 'Built from the opening sentences of the article by the local description engine, trimmed to fit the visible length.', 'publishrank' ) : __( 'A variant from the local description engine using different sentences of the article.', 'publishrank' ), 'chars' => Text::len( $d ) );
			}
		}
		return array( 'titles' => array_slice( $titles, 0, 4 ), 'descriptions' => $descs, 'seed_query' => $top );
	}

	/**
	 * Apply an approved value. The previous override is stored first, with the page's current metrics as baseline.
	 *
	 * @return int|\WP_Error revision id.
	 */
	public static function apply( $post_id, $field, $value, $source = 'click_rescue' ) {
		global $wpdb;
		$fields = self::fields();
		if ( ! isset( $fields[ $field ] ) ) {
			return new \WP_Error( 'publishrank_field', __( 'Unknown field.', 'publishrank' ), array( 'status' => 400 ) );
		}
		if ( ! get_post( $post_id ) || ! Capabilities::can_edit_seo( $post_id ) ) {
			return new \WP_Error( 'publishrank_forbidden', __( 'You do not have permission to change the SEO fields of this post.', 'publishrank' ), array( 'status' => 403 ) );
		}
		if ( ! Database::ready( 'intel_revisions' ) ) {
			return new \WP_Error( 'publishrank_intel_table', __( 'The revision table is missing, so the change was not applied (it could not be rolled back).', 'publishrank' ), array( 'status' => 500 ) );
		}
		$value = 'title' === $field ? PostMeta::sanitize_text( $value, 255 ) : PostMeta::sanitize_text( $value, 500 );
		$old   = (string) get_post_meta( $post_id, $fields[ $field ], true );
		if ( $old === $value ) {
			return new \WP_Error( 'publishrank_no_change', __( 'That is already the saved value.', 'publishrank' ), array( 'status' => 409 ) );
		}
		$wpdb->insert(
			Database::table( 'intel_revisions' ),
			array(
				'post_id'    => (int) $post_id,
				'field'      => $field,
				'old_value'  => $old,
				'new_value'  => $value,
				'user_id'    => get_current_user_id(),
				'source'     => sanitize_key( $source ),
				'created_at' => Database::now(),
				'baseline'   => wp_json_encode( self::metrics( $post_id ) ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);
		$id = (int) $wpdb->insert_id;
		if ( ! $id ) {
			return new \WP_Error( 'publishrank_revision', __( 'The revision could not be stored, so the change was not applied.', 'publishrank' ), array( 'status' => 500 ) );
		}
		if ( '' === $value ) {
			delete_post_meta( $post_id, $fields[ $field ] );
		} else {
			update_post_meta( $post_id, $fields[ $field ], wp_slash( $value ) );
		}
		SeoData::flush( $post_id );
		Store::audit( 'snippet_apply', $field . ' post ' . (int) $post_id );
		return $id;
	}

	/**
	 * Restore the value a revision replaced. Refuses when the field was changed again afterwards, unless forced.
	 *
	 * @return true|\WP_Error
	 */
	public static function rollback( $revision_id, $force = false ) {
		global $wpdb;
		$table = Database::table( 'intel_revisions' );
		$rev   = Database::ready( 'intel_revisions' ) ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $revision_id ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$map   = self::fields();
		if ( ! $rev || ! isset( $map[ $rev['field'] ] ) ) {
			return new \WP_Error( 'publishrank_revision', __( 'Revision not found.', 'publishrank' ), array( 'status' => 404 ) );
		}
		if ( ! Capabilities::can_edit_seo( (int) $rev['post_id'] ) ) {
			return new \WP_Error( 'publishrank_forbidden', __( 'You do not have permission to change the SEO fields of this post.', 'publishrank' ), array( 'status' => 403 ) );
		}
		if ( (int) $rev['rolled_back'] ) {
			return new \WP_Error( 'publishrank_rolled_back', __( 'This change was already rolled back.', 'publishrank' ), array( 'status' => 409 ) );
		}
		$now = (string) get_post_meta( (int) $rev['post_id'], $map[ $rev['field'] ], true );
		if ( $now !== (string) $rev['new_value'] && ! $force ) {
			return new \WP_Error( 'publishrank_conflict', __( 'The field was edited again after this change. Rolling back would overwrite the newer value; confirm to do it anyway.', 'publishrank' ), array( 'status' => 409 ) );
		}
		if ( '' === (string) $rev['old_value'] ) {
			delete_post_meta( (int) $rev['post_id'], $map[ $rev['field'] ] );
		} else {
			update_post_meta( (int) $rev['post_id'], $map[ $rev['field'] ], wp_slash( (string) $rev['old_value'] ) );
		}
		$wpdb->update( $table, array( 'rolled_back' => 1 ), array( 'id' => (int) $revision_id ), array( '%d' ), array( '%d' ) );
		SeoData::flush( (int) $rev['post_id'] );
		Store::audit( 'snippet_rollback', $rev['field'] . ' post ' . (int) $rev['post_id'] );
		return true;
	}

	/** Revisions, newest first, each with a before/after performance comparison when enough time has passed. */
	public static function history( $post_id = 0, $limit = 50 ) {
		global $wpdb;
		if ( ! Database::ready( 'intel_revisions' ) ) {
			return array();
		}
		$table = Database::table( 'intel_revisions' );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $post_id
			? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id = %d ORDER BY id DESC LIMIT %d", $post_id, $limit ), ARRAY_A )
			: $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit ), ARRAY_A );
		// phpcs:enable
		foreach ( (array) $rows as $i => $r ) {
			$rows[ $i ]['baseline'] = json_decode( (string) $r['baseline'], true );
			$rows[ $i ]['after']    = self::after( $r );
		}
		return (array) $rows;
	}

	/** Metrics of the newest stored period for the post's URL (the baseline when a change is applied). */
	public static function metrics( $post_id ) {
		$pair = Search::pair( '', '', 'page' );
		if ( ! $pair['cur'] ) {
			return null;
		}
		$pages = Search::pages( $pair['cur'] );
		$hash  = Search::hash( (string) get_permalink( $post_id ) );
		if ( ! isset( $pages[ $hash ] ) ) {
			return null;
		}
		return array_merge( $pages[ $hash ], $pair['cur'] );
	}

	/** Metrics from the first stored period that lies entirely after the change; null until one exists. */
	private static function after( array $rev ) {
		$base = json_decode( (string) $rev['baseline'], true );
		if ( ! is_array( $base ) || empty( $base['days'] ) ) {
			return null;
		}
		$applied = strtotime( (string) $rev['created_at'] . ' UTC' );
		$hash    = Search::hash( (string) get_permalink( (int) $rev['post_id'] ) );
		$chosen  = null;
		foreach ( Search::periods( 'web', 'page' ) as $p ) {
			$start = strtotime( $p['period_end'] . ' UTC' ) - ( $p['days'] - 1 ) * DAY_IN_SECONDS;
			if ( $p['days'] === (int) $base['days'] && $start >= $applied ) {
				$chosen = $p; // keep going: the list is newest first, we want the earliest full period after the change.
			}
		}
		if ( ! $chosen ) {
			return null;
		}
		$pages = Search::pages( $chosen );
		return isset( $pages[ $hash ] ) ? array_merge( $pages[ $hash ], $chosen ) : array_merge( array( 'clicks' => 0, 'impressions' => 0, 'position' => 0.0 ), $chosen );
	}
}
