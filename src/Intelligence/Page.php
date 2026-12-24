<?php
/**
 * PublishRank Action Centre (3.1): one screen that hosts the intelligence workflows as tabs — the prioritised
 * action queue, Query Intelligence, Click Rescue, Content Decay, Topic Clusters, Site Audit and the Issue
 * Resolution Centre. One menu entry; every card and row leads to a working workflow.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Admin\Suite;
use PublishRankSEO\Core\Branding;
use PublishRankSEO\Core\Capabilities;

defined( 'ABSPATH' ) || exit;

final class Page {
	const SLUG = 'publishrank-action-centre';

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 11 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		foreach ( array( 'sync', 'checks', 'issue', 'fix', 'apply', 'rollback', 'cluster', 'cluster_delete', 'crawl', 'settings', 'alt', 'export' ) as $action ) {
			add_action( 'admin_post_publishrank_intel_' . $action, array( $this, 'handle_' . $action ) );
		}
	}

	public function menu() {
		add_submenu_page( Branding::MENU_SLUG, __( 'PublishRank Action Centre', 'publishrank' ), esc_html__( 'Action Centre', 'publishrank' ) . ' <span class="pr-menu-new">' . esc_html__( 'New', 'publishrank' ) . '</span>', Capabilities::cap( 'view_reports' ), self::SLUG, array( $this, 'page' ) );
	}

	public function enqueue() {
		if ( self::SLUG !== Suite::current_page() ) {
			return;
		}
		Suite::enqueue();
		$css = PUBLISHRANK_SEO_PATH . 'assets/css/intelligence.css';
		$js  = PUBLISHRANK_SEO_PATH . 'assets/js/intelligence.js';
		wp_enqueue_style( 'publishrank-intelligence', Branding::asset_url( 'css/intelligence.css' ), array( 'publishrank-suite' ), Branding::version() . '.' . ( file_exists( $css ) ? (string) filemtime( $css ) : '0' ) );
		wp_enqueue_script( 'publishrank-intelligence', Branding::asset_url( 'js/intelligence.js' ), array(), Branding::version() . '.' . ( file_exists( $js ) ? (string) filemtime( $js ) : '0' ), true );
		wp_localize_script(
			'publishrank-intelligence',
			'PRIntel',
			array(
				'root'  => esc_url_raw( rest_url( 'publishrank/v1/intel/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array(
					'confirm'  => __( 'Are you sure?', 'publishrank' ),
					'crawling' => __( 'Checked %1$d of %2$d addresses…', 'publishrank' ),
					'done'     => __( 'Audit finished. Loading results…', 'publishrank' ),
					'failed'   => __( 'The audit step failed. It will continue in the background; reload to see progress.', 'publishrank' ),
					'noMatch'  => __( 'Nothing matches your search.', 'publishrank' ),
				),
			)
		);
	}

	/** @return array<string,string> tab => label */
	public static function tabs() {
		return array(
			'actions'  => __( 'Action queue', 'publishrank' ),
			'queries'  => __( 'Query Intelligence', 'publishrank' ),
			'rescue'   => __( 'Click Rescue', 'publishrank' ),
			'decay'    => __( 'Content Decay', 'publishrank' ),
			'clusters' => __( 'Topic Clusters', 'publishrank' ),
			'audit'    => __( 'Site Audit', 'publishrank' ),
			'issues'   => __( 'Issues', 'publishrank' ),
			'settings' => __( 'Settings', 'publishrank' ),
		);
	}

	public static function url( $tab = 'actions', array $args = array() ) {
		return Suite::url( self::SLUG, array_merge( array( 'tab' => $tab ), $args ) );
	}

	public static function arg( $key, $default = '' ) {
		return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters.
	}

	public function page() {
		Capabilities::require_cap( 'view_reports' );
		$tabs = self::tabs();
		$tab  = sanitize_key( self::arg( 'tab', 'actions' ) );
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'actions';
		Suite::open( __( 'Action Centre', 'publishrank' ), __( 'What needs attention, the evidence for it, and the workflow that fixes it.', 'publishrank' ) );
		echo '<nav class="pri-tabs" aria-label="' . esc_attr__( 'Action Centre sections', 'publishrank' ) . '">';
		$counts = Issues::counts();
		foreach ( $tabs as $key => $label ) {
			$badge = 'issues' === $key && $counts['open'] ? ' <span class="prx-count">' . (int) $counts['open'] . '</span>' : '';
			echo '<a class="pri-tab' . ( $key === $tab ? ' is-current' : '' ) . '" href="' . esc_url( self::url( $key ) ) . '"' . ( $key === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . $badge . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge is an integer.
		}
		echo '</nav><div class="prx-stack pri-body">';
		call_user_func( array( Views::class, $tab ) );
		echo '</div>';
		Suite::close();
	}

	/* ------------------------------------------------------------------ handlers */

	private static function back( $tab, $type, $message, array $args = array() ) {
		Suite::done( self::SLUG, $type, $message, array_merge( array( 'tab' => $tab ), $args ) );
	}

	private static function post( $key, $default = '' ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- every handler calls Suite::guard() first.
	}

	public function handle_sync() {
		Suite::guard( 'publishrank_intel_sync', 'manage_indexing' );
		$r = Search::sync();
		if ( is_wp_error( $r ) ) {
			self::back( 'queries', 'error', $r->get_error_message() );
		}
		Diagnostics::run_all();
		/* translators: %d: number of rows */
		self::back( 'queries', 'success', sprintf( __( 'Search Console data updated: %d rows stored.', 'publishrank' ), (int) $r['rows'] ) );
	}

	public function handle_checks() {
		Suite::guard( 'publishrank_intel_checks', 'bulk_edit' );
		$stats = Diagnostics::run_all();
		$new   = 0;
		$fixed = 0;
		foreach ( $stats as $s ) {
			$new   += $s['new'] + $s['reopened'];
			$fixed += $s['resolved'];
		}
		/* translators: 1: new issues, 2: resolved issues */
		self::back( 'actions', 'success', sprintf( __( 'Checks finished: %1$d new issues, %2$d no longer detected.', 'publishrank' ), $new, $fixed ) );
	}

	public function handle_issue() {
		Suite::guard( 'publishrank_intel_issue', 'bulk_edit' );
		$ids    = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array( absint( self::post( 'id' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$status = sanitize_key( self::post( 'status' ) );
		$done   = 0;
		foreach ( array_slice( array_filter( $ids ), 0, 200 ) as $id ) {
			if ( true === Issues::set_status( $id, $status, self::post( 'note' ) ) ) {
				++$done;
			}
		}
		$back = sanitize_key( self::post( 'back', 'issues' ) );
		if ( ! $done ) {
			self::back( $back, 'error', __( 'Nothing was changed. Select at least one issue.', 'publishrank' ) );
		}
		$undo = 1 === count( $ids ) && 'open' !== $status ? ' ' . __( 'You can reopen it from the Resolved or Ignored filter.', 'publishrank' ) : '';
		/* translators: %d: number of issues */
		self::back( $back, 'success', sprintf( _n( '%d issue updated.', '%d issues updated.', $done, 'publishrank' ), $done ) . $undo );
	}

	public function handle_fix() {
		Suite::guard( 'publishrank_intel_fix', 'bulk_edit' );
		$issue = Issues::get( absint( self::post( 'id' ) ) );
		if ( ! $issue || 'flatten_redirect' !== $issue['meta']['auto'] ) {
			self::back( 'issues', 'error', __( 'No automatic fix is available for this issue.', 'publishrank' ) );
		}
		$r = Diagnostics::flatten_redirect( $issue );
		if ( is_wp_error( $r ) ) {
			self::back( 'issues', 'error', $r->get_error_message() );
		}
		Issues::set_status( (int) $issue['id'], 'resolved', sprintf( 'Automatic fix: %s → %s', $r['old'], $r['new'] ) );
		/* translators: 1: old target, 2: new target */
		self::back( 'issues', 'success', sprintf( __( 'Redirect now points straight to %2$s (was %1$s). Undo it from Redirects → History.', 'publishrank' ), $r['old'], $r['new'] ) );
	}

	public function handle_alt() {
		Suite::guard( 'publishrank_intel_alt', 'bulk_edit' );
		$issue = Issues::get( absint( self::post( 'id' ) ) );
		if ( ! $issue || 'media_alt_missing' !== $issue['type'] ) {
			self::back( 'issues', 'error', __( 'Issue not found.', 'publishrank' ) );
		}
		$r = Diagnostics::approve_alt( (int) $issue['object_id'], self::post( 'alt' ) );
		if ( is_wp_error( $r ) ) {
			self::back( 'issues', 'error', $r->get_error_message(), array( 'area' => 'media' ) );
		}
		Issues::set_status( (int) $issue['id'], 'resolved', 'Alt text approved.' );
		self::back( 'issues', 'success', __( 'Alt text saved to the Media Library.', 'publishrank' ), array( 'area' => 'media' ) );
	}

	public function handle_apply() {
		$post_id = absint( self::post( 'post_id' ) );
		check_admin_referer( 'publishrank_intel_apply' );
		$r = Snippets::apply( $post_id, sanitize_key( self::post( 'field' ) ), isset( $_POST['value'] ) ? wp_unslash( $_POST['value'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised in Snippets::apply().
		if ( is_wp_error( $r ) ) {
			self::back( 'rescue', 'error', $r->get_error_message(), array( 'post' => $post_id ) );
		}
		self::back( 'rescue', 'success', __( 'Change applied. The previous value is saved in the history below and can be restored.', 'publishrank' ), array( 'post' => $post_id ) );
	}

	public function handle_rollback() {
		check_admin_referer( 'publishrank_intel_rollback' );
		$post_id = absint( self::post( 'post_id' ) );
		$r       = Snippets::rollback( absint( self::post( 'id' ) ), '1' === self::post( 'force' ) );
		if ( is_wp_error( $r ) ) {
			self::back( 'rescue', 'error', $r->get_error_message(), array( 'post' => $post_id ) );
		}
		self::back( 'rescue', 'success', __( 'The previous value was restored.', 'publishrank' ), array( 'post' => $post_id ) );
	}

	public function handle_cluster() {
		Suite::guard( 'publishrank_intel_cluster', 'bulk_edit' );
		$posts = isset( $_POST['posts'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['posts'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$r     = Clusters::save( sanitize_key( self::post( 'id' ) ), self::post( 'name' ), $posts, absint( self::post( 'pillar' ) ) );
		if ( is_wp_error( $r ) ) {
			self::back( 'clusters', 'error', $r->get_error_message() );
		}
		Issues::sync_source( 'clusters', Diagnostics::clusters() );
		self::back( 'clusters', 'success', __( 'Cluster saved.', 'publishrank' ), array( 'cluster' => $r['id'] ) );
	}

	public function handle_cluster_delete() {
		Suite::guard( 'publishrank_intel_cluster_delete', 'bulk_edit' );
		Clusters::delete( sanitize_key( self::post( 'id' ) ) );
		Issues::sync_source( 'clusters', Diagnostics::clusters() );
		self::back( 'clusters', 'success', __( 'Cluster deleted. The articles themselves were not changed.', 'publishrank' ) );
	}

	public function handle_crawl() {
		Suite::guard( 'publishrank_intel_crawl', 'bulk_edit' );
		$do = sanitize_key( self::post( 'do', 'full' ) );
		if ( 'cancel' === $do ) {
			Crawler::cancel();
			self::back( 'audit', 'success', __( 'The site audit was stopped.', 'publishrank' ) );
		}
		$r = Crawler::start( 'incremental' === $do ? 'incremental' : 'full' );
		if ( is_wp_error( $r ) ) {
			self::back( 'audit', 'error', $r->get_error_message() );
		}
		self::back( 'audit', 'success', __( 'Site audit started. Keep this page open to watch the progress, or come back later: it continues in the background.', 'publishrank' ) );
	}

	public function handle_settings() {
		Suite::guard( 'publishrank_intel_settings', 'manage_settings' );
		$in = isset( $_POST['intel'] ) && is_array( $_POST['intel'] ) ? wp_unslash( $_POST['intel'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised in Store::save_settings().
		Store::save_settings( $in );
		Store::audit( 'settings', 'intelligence settings saved' );
		self::back( 'settings', 'success', __( 'Settings saved.', 'publishrank' ) );
	}

	/** CSV exports. Values are neutralised against spreadsheet formula injection by Suite::csv(). */
	public function handle_export() {
		Suite::guard( 'publishrank_intel_export', 'view_reports' );
		$what = sanitize_key( self::post( 'what' ) );
		if ( 'queries' === $what ) {
			$pair = Search::pair( self::post( 'cur' ), self::post( 'prev' ) );
			$data = Search::queries( array( 'period' => $pair['cur'], 'prev' => $pair['prev'], 'search' => self::post( 'q' ), 'page' => self::post( 'url' ), 'intent' => sanitize_key( self::post( 'intent' ) ), 'branded' => self::post( 'branded' ), 'zero_click' => '1' === self::post( 'zero' ), 'per_page' => 5000 ) );
			$rows = array();
			foreach ( $data['rows'] as $r ) {
				$rows[] = array( $r['query'], $r['pages'], $r['page'], $r['clicks'], $r['impressions'], $r['impressions'] ? round( $r['clicks'] / $r['impressions'] * 100, 2 ) : 0, round( $r['position'], 1 ), $r['intent'], $r['branded'] ? 'branded' : 'non-branded', null === $r['prev_impressions'] ? '' : $r['prev_impressions'], null === $r['prev_clicks'] ? '' : $r['prev_clicks'], $r['opportunity']['type'], $r['opportunity']['action'] );
			}
			Suite::csv( 'publishrank-queries-' . gmdate( 'Y-m-d' ) . '.csv', array( 'Query', 'Pages', 'Top page', 'Clicks', 'Impressions', 'CTR %', 'Position', 'Intent', 'Brand', 'Previous impressions', 'Previous clicks', 'Opportunity', 'Recommended action' ), $rows );
		}
		if ( 'issues' === $what ) {
			$data = Issues::query( array( 'status' => sanitize_key( self::post( 'status', 'open' ) ), 'severity' => self::post( 'severity' ), 'area' => self::post( 'area' ), 'per_page' => 5000 ) );
			$rows = array();
			foreach ( $data['rows'] as $r ) {
				$rows[] = array( $r['meta']['label'], $r['url'], $r['severity'], $r['confidence'], $r['status'], wp_json_encode( $r['evidence'] ), $r['meta']['fix'], $r['first_seen'], $r['last_seen'] );
			}
			Suite::csv( 'publishrank-issues-' . gmdate( 'Y-m-d' ) . '.csv', array( 'Issue', 'URL', 'Severity', 'Confidence', 'Status', 'Evidence', 'Recommended correction', 'First seen (UTC)', 'Last seen (UTC)' ), $rows );
		}
		if ( 'audit' === $what ) {
			$data = Crawler::rows( absint( self::post( 'run' ) ), 1, 5000 );
			$rows = array();
			foreach ( $data['rows'] as $r ) {
				$d      = $r['data'];
				$rows[] = array( $r['url'], $r['status'], $r['depth'], $r['found_on'], isset( $d['final'] ) ? $d['final'] : '', isset( $d['chain'] ) ? count( $d['chain'] ) : 0, isset( $d['title'] ) ? $d['title'] : '', isset( $d['description'] ) ? $d['description'] : '', isset( $d['canonical'] ) ? $d['canonical'] : '', isset( $d['robots'] ) ? $d['robots'] : '', isset( $d['h1'] ) ? $d['h1'] : '', isset( $d['images_noalt'] ) ? count( $d['images_noalt'] ) : '', isset( $d['error'] ) ? $d['error'] : '' );
			}
			Suite::csv( 'publishrank-site-audit-' . gmdate( 'Y-m-d' ) . '.csv', array( 'URL', 'Status', 'Depth', 'Found on', 'Final URL', 'Redirect hops', 'Title', 'Description', 'Canonical', 'Robots', 'H1 count', 'Images without alt', 'Error' ), $rows );
		}
		wp_die( esc_html__( 'Unknown export.', 'publishrank' ), '', array( 'response' => 400 ) );
	}
}
