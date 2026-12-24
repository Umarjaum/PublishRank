<?php
/**
 * Boots the 3.1 intelligence modules and exposes their REST API (publishrank/v1/intel/*).
 * Every route checks a capability; post-specific routes also check that the user may edit that post.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Core\Branding;
use PublishRankSEO\Core\Capabilities;
use PublishRankSEO\Meta\PostMeta;

defined( 'ABSPATH' ) || exit;

final class Module {
	const CHECKLIST_META = '_publishrank_intel_checklist';

	public function register() {
		( new Search() )->register();
		( new Crawler() )->register();
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		if ( is_admin() ) {
			( new Page() )->register();
			add_action( 'admin_enqueue_scripts', array( $this, 'editor_assets' ), 45 );
		}
	}

	/** Permission: may edit the given post (or create posts when there is no post yet). */
	public static function can_edit( \WP_REST_Request $request ) {
		$post_id = absint( $request->get_param( 'post_id' ) );
		$ok      = $post_id ? current_user_can( 'edit_post', $post_id ) : current_user_can( 'edit_posts' );
		return $ok ? true : new \WP_Error( 'publishrank_forbidden', __( 'You do not have permission to analyse this post.', 'publishrank' ), array( 'status' => is_user_logged_in() ? 403 : 401 ) );
	}

	public function routes() {
		$ns = 'publishrank/v1';
		register_rest_route(
			$ns,
			'/intel/article',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'can_edit' ),
				'callback'            => array( __CLASS__, 'rest_article' ),
				'args'                => array(
					'post_id'   => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 ),
					'title'     => array( 'type' => 'string', 'default' => '', 'maxLength' => 500 ),
					'content'   => array( 'type' => 'string', 'default' => '', 'maxLength' => 600000 ),
					'keyphrase' => array( 'type' => 'string', 'default' => '', 'maxLength' => 200 ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/intel/checklist',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'can_edit' ),
				'callback'            => array( __CLASS__, 'rest_checklist' ),
				'args'                => array(
					'post_id' => array( 'type' => 'integer', 'required' => true, 'minimum' => 1 ),
					'done'    => array( 'type' => 'array', 'default' => array(), 'maxItems' => 80, 'items' => array( 'type' => 'string', 'maxLength' => 60 ) ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/intel/snippet',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => array( __CLASS__, 'can_edit' ),
					'callback'            => array( __CLASS__, 'rest_snippet' ),
					'args'                => array( 'post_id' => array( 'type' => 'integer', 'required' => true, 'minimum' => 1 ) ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => array( __CLASS__, 'can_edit' ),
					'callback'            => array( __CLASS__, 'rest_snippet_apply' ),
					'args'                => array(
						'post_id' => array( 'type' => 'integer', 'required' => true, 'minimum' => 1 ),
						'field'   => array( 'type' => 'string', 'required' => true, 'enum' => array( 'title', 'description' ) ),
						'value'   => array( 'type' => 'string', 'required' => true, 'maxLength' => 500 ),
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/intel/snippet/rollback',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'can_edit' ),
				'callback'            => static function ( \WP_REST_Request $r ) {
					$res = Snippets::rollback( absint( $r['id'] ), (bool) $r['force'] );
					return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'ok' => true, 'current' => Snippets::current( absint( $r['post_id'] ) ) ) );
				},
				'args'                => array(
					'post_id' => array( 'type' => 'integer', 'required' => true, 'minimum' => 1 ),
					'id'      => array( 'type' => 'integer', 'required' => true, 'minimum' => 1 ),
					'force'   => array( 'type' => 'boolean', 'default' => false ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/intel/crawl/step',
			array(
				'methods'             => 'POST',
				'permission_callback' => Capabilities::rest( 'bulk_edit' ),
				'callback'            => static function () {
					$res = Crawler::step();
					if ( is_wp_error( $res ) ) {
						$run = Crawler::active();
						// A locked step is not an error for the progress bar: report where the run stands.
						if ( $run && 'publishrank_locked' === $res->get_error_code() ) {
							return rest_ensure_response( array_merge( Crawler::progress( (int) $run['id'] ), array( 'finished' => false ) ) );
						}
						if ( ! $run ) {
							return rest_ensure_response( array( 'queued' => 0, 'done' => 0, 'total' => 0, 'finished' => true ) );
						}
						return $res;
					}
					return rest_ensure_response( $res );
				},
			)
		);
		register_rest_route(
			$ns,
			'/intel/issues',
			array(
				'methods'             => 'GET',
				'permission_callback' => Capabilities::rest( 'view_reports' ),
				'callback'            => static function ( \WP_REST_Request $r ) {
					$data = Issues::query( array( 'status' => sanitize_key( (string) $r['status'] ), 'severity' => sanitize_key( (string) $r['severity'] ), 'area' => sanitize_key( (string) $r['area'] ), 'paged' => absint( $r['page'] ), 'per_page' => absint( $r['per_page'] ) ) );
					$rows = array();
					foreach ( $data['rows'] as $i ) {
						$rows[] = array( 'id' => (int) $i['id'], 'type' => $i['type'], 'label' => $i['meta']['label'], 'url' => $i['url'], 'severity' => $i['severity'], 'confidence' => $i['confidence'], 'status' => $i['status'], 'evidence' => $i['evidence'], 'explanation' => $i['meta']['explain'], 'recommendation' => $i['meta']['fix'], 'automatic_fix' => $i['meta']['auto'], 'first_seen' => $i['first_seen'], 'last_seen' => $i['last_seen'] );
					}
					return rest_ensure_response( array( 'total' => $data['total'], 'counts' => Issues::counts(), 'issues' => $rows ) );
				},
				'args'                => array(
					'status'   => array( 'type' => 'string', 'default' => 'open', 'enum' => array( 'open', 'resolved', 'ignored', 'all' ) ),
					'severity' => array( 'type' => 'string', 'default' => '', 'enum' => array( '', 'critical', 'warning', 'info' ) ),
					'area'     => array( 'type' => 'string', 'default' => '' ),
					'page'     => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1 ),
					'per_page' => array( 'type' => 'integer', 'default' => 25, 'minimum' => 1, 'maximum' => 100 ),
				),
			)
		);
	}

	/** Deep analysis of the content currently in the editor (unsaved edits included). */
	public static function rest_article( \WP_REST_Request $r ) {
		$post_id = absint( $r['post_id'] );
		$post    = $post_id ? get_post( $post_id ) : null;
		$content = (string) $r['content'];
		$title   = (string) $r['title'];
		if ( $post && '' === $content && '' === $title ) {
			$content = (string) $post->post_content;
			$title   = (string) $post->post_title;
		}
		$keyphrase = '' !== (string) $r['keyphrase'] ? sanitize_text_field( (string) $r['keyphrase'] ) : ( $post_id ? (string) PostMeta::get( $post_id, PostMeta::FOCUS_KEYWORD, '' ) : '' );
		$related   = $post_id ? array_merge( PostMeta::get_list( $post_id, PostMeta::SECONDARY_KEYPHRASES ), PostMeta::get_list( $post_id, PostMeta::RELATED_TERMS ) ) : array();
		$report    = ContentInsights::analyze(
			array(
				'title'     => wp_strip_all_tags( $title ),
				'content'   => $content,
				'keyphrase' => $keyphrase,
				'related'   => $related,
				'modified'  => $post ? (int) get_post_modified_time( 'U', true, $post ) : 0,
			)
		);
		$report['related_articles'] = self::related_articles( $post_id, $title, $content );
		$done                       = $post_id ? get_post_meta( $post_id, self::CHECKLIST_META, true ) : array();
		$report['checklist_done']   = is_array( $done ) ? array_values( $done ) : array();
		return rest_ensure_response( $report );
	}

	/**
	 * Existing published articles on the same subject, each with whether this draft already links to it and
	 * the words it shares. Bounded: one query of at most 40 candidates.
	 */
	public static function related_articles( $post_id, $title, $content, $limit = 6 ) {
		$stems = array_count_values( Text::content_stems( wp_strip_all_tags( $title ) . ' ' . wp_strip_all_tags( $title ) . ' ' . Text::plain( $content ) ) );
		arsort( $stems );
		$top = array_slice( array_keys( $stems ), 0, 25 );
		if ( count( $top ) < 3 ) {
			return array();
		}
		$args = array(
			'post_type'      => PostMeta::post_types(),
			'post_status'    => 'publish',
			'posts_per_page' => 40,
			'post__not_in'   => $post_id ? array( $post_id ) : array(),
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$terms = $post_id ? wp_get_post_terms( $post_id, array( 'category', 'post_tag' ), array( 'fields' => 'ids' ) ) : array();
		if ( $terms && ! is_wp_error( $terms ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- bounded to 40 rows.
				'relation' => 'OR',
				array( 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $terms ),
				array( 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $terms ),
			);
		}
		$linked = array();
		if ( preg_match_all( '/<a\b[^>]*href\s*=\s*["\']([^"\']+)["\']/i', (string) $content, $m ) ) {
			foreach ( $m[1] as $href ) {
				$linked[ Search::norm( $href ) ] = true;
			}
		}
		$out = array();
		foreach ( get_posts( $args ) as $p ) {
			$shared = array_values( array_intersect( $top, array_unique( Text::content_stems( $p->post_title ) ) ) );
			if ( count( $shared ) < 2 ) {
				continue;
			}
			$url   = (string) get_permalink( $p );
			$out[] = array( 'id' => (int) $p->ID, 'title' => get_the_title( $p ), 'url' => $url, 'shared' => array_slice( $shared, 0, 5 ), 'score' => count( $shared ), 'linked' => isset( $linked[ Search::norm( $url ) ] ) );
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['score'] - $a['score'];
			}
		);
		return array_slice( $out, 0, $limit );
	}

	public static function rest_checklist( \WP_REST_Request $r ) {
		$post_id = absint( $r['post_id'] );
		$done    = array();
		foreach ( (array) $r['done'] as $id ) {
			$id = sanitize_key( (string) $id );
			if ( '' !== $id ) {
				$done[] = $id;
			}
		}
		$done = array_slice( array_values( array_unique( $done ) ), 0, 80 );
		update_post_meta( $post_id, self::CHECKLIST_META, $done );
		return rest_ensure_response( array( 'done' => $done ) );
	}

	public static function rest_snippet( \WP_REST_Request $r ) {
		$post_id = absint( $r['post_id'] );
		$studio  = Snippets::studio( $post_id );
		if ( ! $studio ) {
			return new \WP_Error( 'publishrank_post', __( 'Post not found.', 'publishrank' ), array( 'status' => 404 ) );
		}
		$studio['can_apply'] = Capabilities::can_edit_seo( $post_id );
		$studio['history']   = array();
		foreach ( Snippets::history( $post_id, 10 ) as $h ) {
			$studio['history'][] = array( 'id' => (int) $h['id'], 'field' => $h['field'], 'old' => (string) $h['old_value'], 'new' => (string) $h['new_value'], 'at' => $h['created_at'], 'rolled_back' => (bool) (int) $h['rolled_back'] );
		}
		$studio['studio_url'] = Page::url( 'rescue', array( 'post' => $post_id ) );
		return rest_ensure_response( $studio );
	}

	public static function rest_snippet_apply( \WP_REST_Request $r ) {
		$res = Snippets::apply( absint( $r['post_id'] ), (string) $r['field'], (string) $r['value'], 'editor' );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( array( 'revision' => (int) $res, 'current' => Snippets::current( absint( $r['post_id'] ) ) ) );
	}

	/** Markup for the deep-analysis panel printed inside the Article Intelligence box (both editors). */
	public static function panel() {
		return '<section class="pr-ai2" id="pr-ai2" aria-labelledby="pr-ai2-heading"><div class="pr-ai2__head"><h2 id="pr-ai2-heading">' . esc_html__( 'Deep content analysis', 'publishrank' ) . '</h2><button type="button" class="button button-small" id="pr-ai2-run">' . esc_html__( 'Analyze current text', 'publishrank' ) . '</button></div><p class="description">' . esc_html__( 'Coverage, names, claims to verify, dates, images, a brief and an editorial checklist. Runs on your server on the text now in the editor. It flags what needs checking; it never writes facts, figures, sources or quotes for you.', 'publishrank' ) . '</p><div class="pr-ai2__status" id="pr-ai2-status" role="status" aria-live="polite"></div><div class="pr-ai2__body" id="pr-ai2-body"></div></section>';
	}

	public function editor_assets( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->post_type, \PublishRankSEO\SEO\ArticleIntelligence::supported_post_types(), true ) || ! \PublishRankSEO\SEO\ArticleIntelligence::enabled() ) {
			return;
		}
		global $post;
		$css = PUBLISHRANK_SEO_PATH . 'assets/css/article-intel-2.css';
		$js  = PUBLISHRANK_SEO_PATH . 'assets/js/article-intel-2.js';
		wp_enqueue_style( 'publishrank-article-intel-2', Branding::asset_url( 'css/article-intel-2.css' ), array(), Branding::version() . '.' . ( file_exists( $css ) ? (string) filemtime( $css ) : '0' ) );
		wp_enqueue_script( 'publishrank-article-intel-2', Branding::asset_url( 'js/article-intel-2.js' ), array( 'wp-api-fetch' ), Branding::version() . '.' . ( file_exists( $js ) ? (string) filemtime( $js ) : '0' ), true );
		wp_localize_script(
			'publishrank-article-intel-2',
			'publishrankIntel2',
			array(
				'postId'  => $post instanceof \WP_Post ? (int) $post->ID : 0,
				'canSeo'  => $post instanceof \WP_Post ? Capabilities::can_edit_seo( (int) $post->ID ) : false,
				'kpField' => PostMeta::FOCUS_KEYWORD,
				'i18n'    => array(
					'running'    => __( 'Analyzing the current text…', 'publishrank' ),
					'failed'     => __( 'The analysis could not be completed. Your text was not changed. Try again; if it keeps failing, save the draft first.', 'publishrank' ),
					'forbidden'  => __( 'Your role may not analyse this post.', 'publishrank' ),
					'empty'      => __( 'Write some text first, then analyze.', 'publishrank' ),
					/* translators: 1: high, 2: medium, 3: low */
					'summary'    => __( '%1$d to fix first · %2$d to review · %3$d minor', 'publishrank' ),
					'clean'      => __( 'Nothing to flag in the current text.', 'publishrank' ),
					'groups'     => array( 'coverage' => __( 'Coverage and structure', 'publishrank' ), 'entities' => __( 'Names and consistency', 'publishrank' ), 'quality' => __( 'Claims, dates and writing', 'publishrank' ), 'media' => __( 'Images', 'publishrank' ) ),
					'severity'   => array( 'high' => __( 'Fix first', 'publishrank' ), 'medium' => __( 'Review', 'publishrank' ), 'low' => __( 'Minor', 'publishrank' ), 'info' => __( 'Note', 'publishrank' ) ),
					'why'        => __( 'Why this was flagged', 'publishrank' ),
					'found'      => __( 'Found in your text', 'publishrank' ),
					'fix'        => __( 'What to do', 'publishrank' ),
					'entities'   => __( 'Names found in the text', 'publishrank' ),
					'entNote'    => __( 'Detected from capitalisation. Check the spelling of each one against your source.', 'publishrank' ),
					'nonLatin'   => __( 'Name detection relies on capital letters, so it is switched off for this script. All other checks ran.', 'publishrank' ),
					'brief'      => __( 'Article brief', 'publishrank' ),
					'topic'      => __( 'Subject', 'publishrank' ),
					'outline'    => __( 'Current outline', 'publishrank' ),
					'noOutline'  => __( 'No subheadings yet.', 'publishrank' ),
					'questions'  => __( 'Questions the article should answer', 'publishrank' ),
					'headings'   => __( 'Suggested supporting headings', 'publishrank' ),
					'copyBrief'  => __( 'Copy brief', 'publishrank' ),
					'copied'     => __( 'Copied.', 'publishrank' ),
					'checklist'  => __( 'Editorial checklist', 'publishrank' ),
					/* translators: 1: done, 2: total */
					'progress'   => __( '%1$d of %2$d done', 'publishrank' ),
					'saveFirst'  => __( 'Save the draft once to keep the ticks.', 'publishrank' ),
					'related'    => __( 'Related articles on your site', 'publishrank' ),
					'relNone'    => __( 'No published article shares enough words with this text.', 'publishrank' ),
					'linked'     => __( 'Already linked', 'publishrank' ),
					'notLinked'  => __( 'Not linked yet', 'publishrank' ),
					'copyLink'   => __( 'Copy link', 'publishrank' ),
					'shares'     => __( 'Shares:', 'publishrank' ),
					'words'      => __( 'words', 'publishrank' ),
					'snippet'    => __( 'Search snippet', 'publishrank' ),
					'snipLoad'   => __( 'Show real searches and alternatives', 'publishrank' ),
					'snipNoData' => __( 'No Search Console queries are stored for this page yet.', 'publishrank' ),
					'snipTop'    => __( 'Top searches for this page', 'publishrank' ),
					'snipOpen'   => __( 'Open Click Rescue', 'publishrank' ),
					'impr'       => __( 'impressions', 'publishrank' ),
				),
			)
		);
	}
}
