<?php
/**
 * Renderers for the Action Centre tabs. All output is escaped here.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

use PublishRankSEO\Admin\Suite;
use PublishRankSEO\Core\Capabilities;
use PublishRankSEO\Google\SearchConsoleClient;
use PublishRankSEO\Meta\PostMeta;

defined( 'ABSPATH' ) || exit;

final class Views {
	/* ------------------------------------------------------------------ helpers */

	/** A one-button admin-post form. $button is trusted, pre-escaped markup. */
	private static function form( $action, array $hidden, $button, $class = '', $confirm = '' ) {
		$out = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="pri-inline ' . esc_attr( $class ) . '"' . ( '' !== $confirm ? ' data-pri-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '><input type="hidden" name="action" value="publishrank_intel_' . esc_attr( $action ) . '" />' . wp_nonce_field( 'publishrank_intel_' . $action, '_wpnonce', true, false );
		foreach ( $hidden as $k => $v ) {
			$out .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '" />';
		}
		return $out . $button . '</form>';
	}

	private static function btn( $label, $primary = false, $small = true ) {
		return '<button type="submit" class="prx-btn' . ( $primary ? ' prx-btn--primary' : '' ) . ( $small ? ' prx-btn--sm' : '' ) . '">' . esc_html( $label ) . '</button>';
	}

	private static function delta( $value, $invert = false, $suffix = '%' ) {
		if ( null === $value ) {
			return '<span class="pri-delta is-flat">' . esc_html__( 'new', 'publishrank' ) . '</span>';
		}
		$good = $invert ? $value < 0 : $value > 0;
		$cls  = abs( $value ) < 0.05 ? 'is-flat' : ( $good ? 'is-up' : 'is-down' );
		return '<span class="pri-delta ' . $cls . '">' . esc_html( ( $value > 0 ? '+' : '' ) . number_format_i18n( $value, 1 ) . $suffix ) . '</span>';
	}

	private static function empty_state( $icon, $title, $text, $action = '' ) {
		echo '<div class="prx-empty"><span class="fa-solid ' . esc_attr( $icon ) . '" aria-hidden="true"></span><strong>' . esc_html( $title ) . '</strong><p>' . esc_html( $text ) . '</p>' . $action . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $action is built from escaped parts.
	}

	private static function short_url( $url ) {
		$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
		return '' !== $path && '/' !== $path ? Text::cut( $path, 70 ) : (string) $url;
	}

	private static function page_link( $url ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" title="' . esc_attr( $url ) . '">' . esc_html( self::short_url( $url ) ) . '</a>';
	}

	private static function period_label( $p ) {
		if ( ! $p ) {
			return '—';
		}
		$start = gmdate( 'Y-m-d', strtotime( $p['period_end'] ) - ( $p['days'] - 1 ) * DAY_IN_SECONDS );
		return date_i18n( 'j M', strtotime( $start ) ) . ' – ' . date_i18n( 'j M Y', strtotime( $p['period_end'] ) );
	}

	private static function gsc_notice() {
		$status    = Search::status();
		$connected = SearchConsoleClient::connected() && '' !== SearchConsoleClient::property();
		if ( ! $connected ) {
			self::empty_state( 'fa-plug', __( 'Search Console is not connected', 'publishrank' ), __( 'This screen uses the searches Google reports for your own property. Connect Search Console, then press “Update search data”. Nothing here is estimated: without a connection there is nothing to show.', 'publishrank' ), '<a class="prx-btn prx-btn--primary" href="' . esc_url( Suite::url( 'publishrank-search-console' ) ) . '">' . esc_html__( 'Connect Search Console', 'publishrank' ) . '</a>' );
			return false;
		}
		echo '<div class="prx-toolbar"><span>';
		if ( $status['at'] ) {
			echo $status['ok'] ? esc_html( sprintf( /* translators: 1: time ago, 2: rows */ __( 'Search data updated %1$s (%2$s rows).', 'publishrank' ), Suite::ago( $status['at'] ), number_format_i18n( $status['rows'] ) ) ) : '<span class="pri-bad">' . esc_html( sprintf( /* translators: 1: time ago, 2: error */ __( 'Last update failed %1$s: %2$s Earlier data is still shown.', 'publishrank' ), Suite::ago( $status['at'] ), $status['message'] ) ) . '</span>';
		} else {
			esc_html_e( 'Search data has not been fetched yet.', 'publishrank' );
		}
		echo '</span>';
		if ( Capabilities::can( 'manage_indexing' ) ) {
			echo self::form( 'sync', array(), self::btn( __( 'Update search data', 'publishrank' ), true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
		return true;
	}

	/* ------------------------------------------------------------------ action queue */

	public static function actions() {
		$counts = Issues::counts();
		$areas  = Issues::by_area();
		$runs   = Crawler::runs();
		$fresh  = ! $runs && ! Search::status()['at'] && 0 === $counts['open'] + $counts['resolved'] + $counts['ignored'];
		if ( $fresh ) {
			echo '<section class="prx-card pri-start"><div class="prx-card__head"><div><h2 class="prx-card__title">' . esc_html__( 'Start here', 'publishrank' ) . '</h2><p class="prx-card__sub">' . esc_html__( 'The Action Centre fills up from three sources. Run them once; after that they refresh on their own.', 'publishrank' ) . '</p></div></div><ol class="pri-steps">';
			echo '<li><strong>' . esc_html__( 'Check your site', 'publishrank' ) . '</strong><span>' . esc_html__( 'A bounded audit of your own pages: broken links, redirect chains, missing titles, duplicate descriptions, pages nothing links to.', 'publishrank' ) . '</span><a class="prx-btn prx-btn--primary prx-btn--sm" href="' . esc_url( Page::url( 'audit' ) ) . '">' . esc_html__( 'Open Site Audit', 'publishrank' ) . '</a></li>';
			echo '<li><strong>' . esc_html__( 'Run the quick checks', 'publishrank' ) . '</strong><span>' . esc_html__( 'Redirect rules, Media Library images and topic clusters are checked from your database in a few seconds.', 'publishrank' ) . '</span>' . ( Capabilities::can( 'bulk_edit' ) ? self::form( 'checks', array(), self::btn( __( 'Run checks now', 'publishrank' ), true ) ) : '' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<li><strong>' . esc_html__( 'Add your search data', 'publishrank' ) . '</strong><span>' . esc_html__( 'With Search Console connected you also get search opportunities, weak snippets and declining articles.', 'publishrank' ) . '</span><a class="prx-btn prx-btn--sm" href="' . esc_url( Page::url( 'queries' ) ) . '">' . esc_html__( 'Open Query Intelligence', 'publishrank' ) . '</a></li>';
			echo '</ol></section>';
		}
		echo '<div class="prx-grid prx-grid--4">';
		Suite::kpi( __( 'Needs attention now', 'publishrank' ), number_format_i18n( $counts['critical'] ), __( 'Confirmed errors', 'publishrank' ), $counts['critical'] > 0 );
		Suite::kpi( __( 'Should be reviewed', 'publishrank' ), number_format_i18n( $counts['warning'] ), __( 'Warnings', 'publishrank' ) );
		Suite::kpi( __( 'Resolved', 'publishrank' ), number_format_i18n( $counts['resolved'] ), __( 'Fixed or no longer detected', 'publishrank' ) );
		Suite::kpi( __( 'Unresolved', 'publishrank' ), number_format_i18n( $counts['open'] ), sprintf( /* translators: %d: ignored issues */ __( '%d ignored', 'publishrank' ), $counts['ignored'] ) );
		echo '</div>';

		$queue = Issues::query( array( 'status' => 'open', 'per_page' => 12 ) );
		Suite::card_open( __( 'Do these first', 'publishrank' ), 'fa-list-check', __( 'Open issues, most serious first. Each one shows what was found and where to fix it.', 'publishrank' ) );
		if ( Capabilities::can( 'bulk_edit' ) ) {
			// Printed here, not through card_open(): its actions slot is filtered with wp_kses_post(), which removes forms.
			echo '<div class="pri-card-actions">' . self::form( 'checks', array(), self::btn( __( 'Run checks now', 'publishrank' ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( ! $queue['rows'] ) {
			self::empty_state( 'fa-circle-check', $fresh ? __( 'Nothing checked yet', 'publishrank' ) : __( 'Nothing is waiting for you', 'publishrank' ), $fresh ? __( 'Run the steps above to fill this list.', 'publishrank' ) : __( 'Every detected issue is resolved or ignored. New ones appear here after the next audit or data update.', 'publishrank' ) );
		} else {
			echo '<ul class="pri-queue">';
			foreach ( $queue['rows'] as $issue ) {
				echo '<li class="pri-queue__item is-' . esc_attr( $issue['severity'] ) . '"><div class="pri-queue__main"><span class="pri-sev is-' . esc_attr( $issue['severity'] ) . '">' . esc_html( self::severity_label( $issue['severity'] ) ) . '</span> <strong>' . esc_html( $issue['meta']['label'] ) . '</strong><div class="pri-queue__url">' . ( '' !== $issue['url'] ? self::page_link( $issue['url'] ) : '' ) . '</div><p>' . esc_html( self::evidence_line( $issue ) ) . '</p></div><div class="pri-queue__actions">' . self::workflow_link( $issue ) . '</div></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helpers escape.
			}
			echo '</ul>';
			if ( $queue['total'] > count( $queue['rows'] ) ) {
				echo '<p><a class="prx-btn prx-btn--sm" href="' . esc_url( Page::url( 'issues' ) ) . '">' . esc_html( sprintf( /* translators: %d: number of issues */ __( 'See all %d open issues', 'publishrank' ), $queue['total'] ) ) . '</a></p>';
			}
		}
		Suite::card_close();

		$cards = array(
			array( 'search', 'fa-magnifying-glass-chart', __( 'Search opportunities', 'publishrank' ), __( 'Weak snippets, competing pages and declining articles, from your Search Console data.', 'publishrank' ), Page::url( 'queries' ), __( 'Open Query Intelligence', 'publishrank' ) ),
			array( 'content', 'fa-file-lines', __( 'Content health', 'publishrank' ), __( 'Missing or duplicate titles and descriptions, heading problems.', 'publishrank' ), Page::url( 'issues', array( 'area' => 'content' ) ), __( 'Review content issues', 'publishrank' ) ),
			array( 'technical', 'fa-screwdriver-wrench', __( 'Technical issues', 'publishrank' ), __( 'Errors, redirect chains and loops, canonical and indexing conflicts, invalid structured data.', 'publishrank' ), Page::url( 'issues', array( 'area' => 'technical' ) ), __( 'Review technical issues', 'publishrank' ) ),
			array( 'media', 'fa-image', __( 'Media issues', 'publishrank' ), __( 'Images without alt text, very large files, camera-default file names.', 'publishrank' ), Page::url( 'issues', array( 'area' => 'media' ) ), __( 'Review media issues', 'publishrank' ) ),
			array( 'links', 'fa-diagram-project', __( 'Publishing and links', 'publishrank' ), __( 'Pages nothing links to and missing links inside topic clusters.', 'publishrank' ), Page::url( 'clusters' ), __( 'Open Topic Clusters', 'publishrank' ) ),
		);
		echo '<div class="prx-grid prx-grid--3">';
		foreach ( $cards as $c ) {
			$n = isset( $areas[ $c[0] ] ) ? $areas[ $c[0] ] : 0;
			echo '<section class="prx-card pri-area"><h3><span class="fa-solid ' . esc_attr( $c[1] ) . '" aria-hidden="true"></span> ' . esc_html( $c[2] ) . '</h3><p class="pri-area__n">' . esc_html( number_format_i18n( $n ) ) . ' <span>' . esc_html( _n( 'open issue', 'open issues', $n, 'publishrank' ) ) . '</span></p><p>' . esc_html( $c[3] ) . '</p><a class="prx-btn prx-btn--sm" href="' . esc_url( $c[4] ) . '">' . esc_html( $c[5] ) . '</a></section>';
		}
		echo '<section class="prx-card pri-area"><h3><span class="fa-solid fa-circle-check" aria-hidden="true"></span> ' . esc_html__( 'Completed and progress', 'publishrank' ) . '</h3>';
		$weeks = Issues::resolved_by_week();
		$max   = max( 1, max( $weeks ) );
		echo '<div class="pri-bars" role="img" aria-label="' . esc_attr( sprintf( /* translators: %d: issues */ __( 'Issues resolved per week for the last 8 weeks, %d in total.', 'publishrank' ), array_sum( $weeks ) ) ) . '">';
		foreach ( $weeks as $week => $n ) {
			echo '<span title="' . esc_attr( $week . ': ' . $n ) . '" style="height:' . esc_attr( (string) max( 4, (int) round( $n / $max * 100 ) ) ) . '%"' . ( $n ? '' : ' class="is-zero"' ) . '></span>';
		}
		echo '</div><p>' . esc_html( sprintf( /* translators: %d: issues */ __( '%d issues resolved in the last 8 weeks.', 'publishrank' ), array_sum( $weeks ) ) ) . '</p><a class="prx-btn prx-btn--sm" href="' . esc_url( Page::url( 'issues', array( 'status' => 'resolved' ) ) ) . '">' . esc_html__( 'See what was fixed', 'publishrank' ) . '</a></section></div>';
	}

	private static function severity_label( $severity ) {
		$map = array( 'critical' => __( 'Critical', 'publishrank' ), 'warning' => __( 'Warning', 'publishrank' ), 'info' => __( 'Info', 'publishrank' ) );
		return isset( $map[ $severity ] ) ? $map[ $severity ] : $severity;
	}

	/** One plain sentence of evidence for an issue row. */
	private static function evidence_line( array $issue ) {
		$e = $issue['evidence'];
		switch ( $issue['type'] ) {
			case 'http_error':
				return sprintf( /* translators: 1: status, 2: number of pages */ __( 'Answered with status %1$d; linked from %2$d crawled pages.', 'publishrank' ), isset( $e['status'] ) ? (int) $e['status'] : 0, isset( $e['linked_from'] ) ? count( $e['linked_from'] ) : 0 );
			case 'broken_internal_link':
				return sprintf( /* translators: 1: url, 2: status */ __( 'Links to %1$s, which answers with status %2$d.', 'publishrank' ), isset( $e['link'] ) ? $e['link'] : '', isset( $e['status'] ) ? (int) $e['status'] : 0 );
			case 'redirect_chain':
			case 'redirect_rule_chain':
				return sprintf( /* translators: 1: hops, 2: final url */ __( '%1$d redirects before reaching %2$s.', 'publishrank' ), isset( $e['hops'] ) ? (int) $e['hops'] : 0, isset( $e['final'] ) ? $e['final'] : '' );
			case 'redirect_loop':
			case 'redirect_rule_loop':
				return __( 'The redirects return to an address already visited.', 'publishrank' );
			case 'canonical_mismatch':
			case 'canonical_broken':
				return sprintf( /* translators: %s: url */ __( 'Canonical: %s', 'publishrank' ), isset( $e['canonical'] ) ? $e['canonical'] : '' );
			case 'duplicate_title':
			case 'duplicate_description':
				return sprintf( /* translators: 1: text, 2: number of pages */ __( '“%1$s” is also used on %2$d other pages.', 'publishrank' ), isset( $e['text'] ) ? $e['text'] : '', isset( $e['shared_with'] ) ? count( $e['shared_with'] ) : 0 );
			case 'image_alt_missing':
				return sprintf( /* translators: 1: number, 2: file names */ __( '%1$d images without alt text: %2$s', 'publishrank' ), isset( $e['images'] ) ? count( $e['images'] ) : 0, isset( $e['images'] ) ? implode( ', ', array_slice( $e['images'], 0, 4 ) ) : '' );
			case 'media_alt_missing':
			case 'media_filename':
				return sprintf( /* translators: %s: file name */ __( 'File: %s', 'publishrank' ), isset( $e['file'] ) ? $e['file'] : '' );
			case 'media_oversized':
				return sprintf( /* translators: 1: file, 2: size, 3: dimensions */ __( '%1$s is %2$s (%3$s).', 'publishrank' ), isset( $e['file'] ) ? $e['file'] : '', isset( $e['size'] ) ? $e['size'] : '', isset( $e['dimensions'] ) ? $e['dimensions'] : '' );
			case 'content_decay':
				return isset( $e['reasons'][0] ) ? $e['reasons'][0] : __( 'Search performance fell against the previous period.', 'publishrank' );
			case 'query_competition':
				return sprintf( /* translators: 1: query, 2: number of pages */ __( 'Search “%1$s” shows %2$d of your pages.', 'publishrank' ), isset( $e['query'] ) ? $e['query'] : '', isset( $e['pages'] ) ? count( $e['pages'] ) : 0 );
			case 'low_ctr_snippet':
				return sprintf( /* translators: 1: impressions, 2: position, 3: ctr */ __( '%1$s impressions at position %2$s, CTR %3$s.', 'publishrank' ), isset( $e['impressions'] ) ? number_format_i18n( $e['impressions'] ) : '', isset( $e['position'] ) ? $e['position'] : '', isset( $e['ctr'] ) ? $e['ctr'] : '' );
			case 'cluster_link_missing':
				return sprintf( /* translators: 1: cluster, 2: title */ __( 'In cluster “%1$s”: no link to “%2$s”.', 'publishrank' ), isset( $e['cluster'] ) ? $e['cluster'] : '', isset( $e['target_title'] ) ? $e['target_title'] : '' );
			case 'inaccessible':
				return ! empty( $e['error'] ) ? $e['error'] : sprintf( /* translators: %d: status */ __( 'Status %d.', 'publishrank' ), isset( $e['status'] ) ? (int) $e['status'] : 0 );
			case 'schema_invalid':
				return isset( $e['problems'] ) ? implode( ' ', $e['problems'] ) : '';
		}
		return $issue['meta']['explain'];
	}

	/** The button that opens the workflow which fixes an issue. */
	private static function workflow_link( array $issue ) {
		$post_id = (int) $issue['object_id'];
		if ( ! $post_id && '' !== $issue['url'] && ! in_array( $issue['area'], array( 'media' ), true ) ) {
			$post_id = (int) url_to_postid( $issue['url'] );
		}
		$link = static function ( $url, $label ) {
			return '<a class="prx-btn prx-btn--sm prx-btn--primary" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		};
		switch ( $issue['type'] ) {
			case 'low_ctr_snippet':
				return $post_id ? $link( Page::url( 'rescue', array( 'post' => $post_id ) ), __( 'Open Click Rescue', 'publishrank' ) ) : $link( Page::url( 'rescue' ), __( 'Open Click Rescue', 'publishrank' ) );
			case 'content_decay':
				return $link( Page::url( 'decay', array( 'hash' => Search::hash( $issue['url'] ) ) ), __( 'See the decline', 'publishrank' ) );
			case 'query_competition':
				return $link( Page::url( 'queries', array( 'q' => isset( $issue['evidence']['query'] ) ? $issue['evidence']['query'] : '' ) ), __( 'Compare the pages', 'publishrank' ) );
			case 'cluster_link_missing':
				return $link( Page::url( 'clusters' ), __( 'Open the cluster', 'publishrank' ) );
			case 'redirect_rule_chain':
			case 'redirect_rule_loop':
			case 'redirect_chain':
			case 'redirect_loop':
				return $link( Suite::url( 'publishrank-seo-redirects' ), __( 'Open Redirects', 'publishrank' ) );
			case 'media_alt_missing':
			case 'media_oversized':
			case 'media_filename':
				return $link( Page::url( 'issues', array( 'area' => 'media', 'open' => (int) $issue['id'] ) ), __( 'Review image', 'publishrank' ) );
		}
		if ( $post_id && current_user_can( 'edit_post', $post_id ) ) {
			return $link( (string) get_edit_post_link( $post_id, 'raw' ), __( 'Edit the page', 'publishrank' ) );
		}
		return $link( Page::url( 'issues', array( 'open' => (int) $issue['id'], 'type' => $issue['type'] ) ), __( 'See details', 'publishrank' ) );
	}

	/* ------------------------------------------------------------------ query intelligence */

	public static function queries() {
		if ( ! self::gsc_notice() ) {
			return;
		}
		$pair = Search::pair( Page::arg( 'cur' ), Page::arg( 'prev' ) );
		if ( ! $pair['cur'] ) {
			self::empty_state( 'fa-database', __( 'No search data stored yet', 'publishrank' ), __( 'Press “Update search data” above. The first update fetches the current period and the two periods before it, so comparisons work straight away.', 'publishrank' ) );
			return;
		}
		$f = array(
			'q'       => Page::arg( 'q' ),
			'url'     => Page::arg( 'url' ),
			'intent'  => sanitize_key( Page::arg( 'intent' ) ),
			'branded' => Page::arg( 'branded' ),
			'zero'    => Page::arg( 'zero' ),
			'orderby' => sanitize_key( Page::arg( 'orderby', 'impressions' ) ),
		);
		$paged = max( 1, (int) Page::arg( 'paged', 1 ) );
		$data  = Search::queries( array( 'period' => $pair['cur'], 'prev' => $pair['prev'], 'search' => $f['q'], 'page' => $f['url'], 'intent' => $f['intent'], 'branded' => $f['branded'], 'zero_click' => '1' === $f['zero'], 'orderby' => $f['orderby'], 'paged' => $paged, 'per_page' => 25 ) );

		// Visibility by search type, country and device.
		$types = Search::type_totals( $pair['cur'] );
		$prevt = $pair['prev'] ? Search::type_totals( $pair['prev'] ) : array();
		echo '<div class="prx-grid prx-grid--3">';
		foreach ( array( 'web' => __( 'Google Search (web)', 'publishrank' ), 'discover' => __( 'Google Discover', 'publishrank' ), 'googleNews' => __( 'Google News', 'publishrank' ) ) as $key => $label ) {
			if ( isset( $types[ $key ] ) ) {
				$chg = isset( $prevt[ $key ] ) ? QueryIntel::change( $types[ $key ]['clicks'], $prevt[ $key ]['clicks'] ) : null;
				echo '<div class="prx-kpi"><span class="prx-kpi__label">' . esc_html( $label ) . '</span><span class="prx-kpi__value">' . esc_html( number_format_i18n( $types[ $key ]['clicks'] ) ) . '</span><span class="prx-kpi__meta">' . esc_html( sprintf( /* translators: %s: impressions */ __( 'clicks · %s impressions', 'publishrank' ), number_format_i18n( $types[ $key ]['impressions'] ) ) ) . ' ' . ( $pair['prev'] ? self::delta( $chg ) : '' ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				echo '<div class="prx-kpi"><span class="prx-kpi__label">' . esc_html( $label ) . '</span><span class="prx-kpi__value">—</span><span class="prx-kpi__meta">' . esc_html__( 'Google returned no data for this property.', 'publishrank' ) . '</span></div>';
			}
		}
		echo '</div>';

		Suite::card_open( __( 'Search queries', 'publishrank' ), 'fa-magnifying-glass', sprintf( /* translators: 1: period, 2: comparison period */ __( '%1$s compared with %2$s. Clicks, impressions and position are exactly what Google reported.', 'publishrank' ), self::period_label( $pair['cur'] ), $pair['prev'] ? self::period_label( $pair['prev'] ) : __( 'no earlier period', 'publishrank' ) ) );
		echo '<form method="get" class="pri-filters"><input type="hidden" name="page" value="' . esc_attr( Page::SLUG ) . '" /><input type="hidden" name="tab" value="queries" />';
		echo '<label><span>' . esc_html__( 'Query contains', 'publishrank' ) . '</span><input type="search" name="q" value="' . esc_attr( $f['q'] ) . '" /></label>';
		echo '<label><span>' . esc_html__( 'Page address contains', 'publishrank' ) . '</span><input type="search" name="url" value="' . esc_attr( $f['url'] ) . '" /></label>';
		echo '<label><span>' . esc_html__( 'Intent', 'publishrank' ) . '</span><select name="intent"><option value="">' . esc_html__( 'Any', 'publishrank' ) . '</option>';
		foreach ( self::intents() as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['intent'], $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select></label><label><span>' . esc_html__( 'Brand', 'publishrank' ) . '</span><select name="branded"><option value="">' . esc_html__( 'All', 'publishrank' ) . '</option><option value="1"' . selected( $f['branded'], '1', false ) . '>' . esc_html__( 'Branded', 'publishrank' ) . '</option><option value="0"' . selected( $f['branded'], '0', false ) . '>' . esc_html__( 'Non-branded', 'publishrank' ) . '</option></select></label>';
		$periods = Search::periods( 'web', 'qp' );
		echo '<label><span>' . esc_html__( 'Period', 'publishrank' ) . '</span><select name="cur">';
		foreach ( $periods as $p ) {
			echo '<option value="' . esc_attr( $p['period_end'] ) . '"' . selected( $pair['cur']['period_end'], $p['period_end'], false ) . '>' . esc_html( self::period_label( $p ) ) . '</option>';
		}
		echo '</select></label><label><span>' . esc_html__( 'Compare with', 'publishrank' ) . '</span><select name="prev"><option value="">' . esc_html__( 'Previous equivalent period', 'publishrank' ) . '</option>';
		foreach ( $periods as $p ) {
			if ( $p['period_end'] < $pair['cur']['period_end'] && $p['days'] === $pair['cur']['days'] ) {
				echo '<option value="' . esc_attr( $p['period_end'] ) . '"' . selected( Page::arg( 'prev' ), $p['period_end'], false ) . '>' . esc_html( self::period_label( $p ) ) . '</option>';
			}
		}
		echo '</select></label><label class="pri-check"><input type="checkbox" name="zero" value="1"' . checked( $f['zero'], '1', false ) . ' /> ' . esc_html__( 'Impressions but no clicks', 'publishrank' ) . '</label>';
		echo '<button type="submit" class="prx-btn prx-btn--primary prx-btn--sm">' . esc_html__( 'Filter', 'publishrank' ) . '</button> <a class="prx-btn prx-btn--sm" href="' . esc_url( Page::url( 'queries' ) ) . '">' . esc_html__( 'Reset', 'publishrank' ) . '</a></form>';

		if ( ! $data['rows'] ) {
			self::empty_state( 'fa-filter', __( 'No queries match', 'publishrank' ), __( 'Change or reset the filters.', 'publishrank' ) );
		} else {
			$clusters = QueryIntel::clusters( $data['rows'] );
			echo '<div class="prx-table-wrap"><table class="prx-table pri-table"><thead><tr><th>' . esc_html__( 'Search query', 'publishrank' ) . '</th><th>' . esc_html__( 'Pages', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Clicks', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Impressions', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'CTR', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Position', 'publishrank' ) . '</th><th>' . esc_html__( 'Intent', 'publishrank' ) . '</th><th>' . esc_html__( 'Change', 'publishrank' ) . '</th><th>' . esc_html__( 'Recommended action', 'publishrank' ) . '</th></tr></thead><tbody>';
			$intents = self::intents();
			foreach ( $data['rows'] as $r ) {
				$ctr   = $r['impressions'] ? $r['clicks'] / $r['impressions'] * 100 : 0;
				$topic = isset( $clusters[ $r['query'] ] ) && $clusters[ $r['query'] ] !== $r['query'] ? $clusters[ $r['query'] ] : '';
				echo '<tr><td><strong>' . esc_html( $r['query'] ) . '</strong>' . ( $r['branded'] ? ' ' . Suite::badge( __( 'Branded', 'publishrank' ), 'brand' ) : '' ) . ( '' !== $topic ? '<div class="pri-sub">' . esc_html( sprintf( /* translators: %s: topic */ __( 'Topic: %s', 'publishrank' ), $topic ) ) . '</div>' : '' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<td>' . ( $r['pages'] > 1 ? '<a href="' . esc_url( Page::url( 'queries', array( 'q' => $r['query'], 'detail' => 1 ) ) ) . '">' . esc_html( sprintf( /* translators: %d: pages */ _n( '%d page', '%d pages', $r['pages'], 'publishrank' ), $r['pages'] ) ) . '</a>' : self::page_link( $r['page'] ) ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<td class="prx-num">' . esc_html( number_format_i18n( $r['clicks'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $r['impressions'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $ctr, 1 ) ) . '%</td><td class="prx-num">' . esc_html( number_format_i18n( $r['position'], 1 ) ) . '</td>';
				echo '<td>' . esc_html( isset( $intents[ $r['intent'] ] ) ? $intents[ $r['intent'] ] : $r['intent'] ) . '</td>';
				echo '<td>' . ( null === $r['prev_impressions'] ? '—' : self::delta( QueryIntel::change( $r['impressions'], $r['prev_impressions'] ) ) . '<div class="pri-sub">' . esc_html__( 'impressions', 'publishrank' ) . '</div>' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<td><span class="pri-op is-' . esc_attr( $r['opportunity']['type'] ) . '">' . esc_html( $r['opportunity']['action'] ) . '</span><div class="pri-sub">' . esc_html( $r['opportunity']['why'] ) . '</div></td></tr>';
			}
			echo '</tbody></table></div>';
			Suite::pagination( $data['total'], 25, $paged );
			echo self::form( 'export', array( 'what' => 'queries', 'cur' => $pair['cur']['period_end'], 'prev' => $pair['prev'] ? $pair['prev']['period_end'] : '', 'q' => $f['q'], 'url' => $f['url'], 'intent' => $f['intent'], 'branded' => $f['branded'], 'zero' => $f['zero'] ), self::btn( __( 'Export these queries as CSV', 'publishrank' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		Suite::card_close();

		// Query → page mapping for one query.
		if ( '' !== $f['q'] && Page::arg( 'detail' ) ) {
			Suite::card_open( sprintf( /* translators: %s: query */ __( 'Pages shown for “%s”', 'publishrank' ), $f['q'] ), 'fa-sitemap' );
			echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Page', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Clicks', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Impressions', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Position', 'publishrank' ) . '</th></tr></thead><tbody>';
			foreach ( Search::qp_rows( $pair['cur'], 5000 ) as $r ) {
				if ( $r['query'] === $f['q'] ) {
					echo '<tr><td>' . self::page_link( $r['page'] ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $r['clicks'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $r['impressions'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $r['position'], 1 ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
			echo '</tbody></table></div>';
			Suite::card_close();
		}

		// Cannibalisation.
		$can = QueryIntel::cannibalisation( Search::qp_rows( $pair['cur'], 5000 ), home_url( '/' ) );
		Suite::card_open( __( 'Several pages for the same search', 'publishrank' ), 'fa-code-compare', __( 'Appearing with two pages is often good. “Review” means no page holds a top position and the impressions are split. PublishRank never recommends merging pages because of overlap alone.', 'publishrank' ) );
		if ( ! $can ) {
			self::empty_state( 'fa-circle-check', __( 'No overlapping pages found', 'publishrank' ), __( 'No query with enough impressions shows two of your pages with a meaningful share each.', 'publishrank' ) );
		} else {
			echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Search query', 'publishrank' ) . '</th><th>' . esc_html__( 'Verdict', 'publishrank' ) . '</th><th>' . esc_html__( 'Pages (impressions · position)', 'publishrank' ) . '</th><th>' . esc_html__( 'Why', 'publishrank' ) . '</th></tr></thead><tbody>';
			foreach ( array_slice( $can, 0, 25 ) as $c ) {
				echo '<tr><td><strong>' . esc_html( $c['query'] ) . '</strong></td><td>' . ( 'review' === $c['verdict'] ? Suite::badge( __( 'Review', 'publishrank' ), 'warn' ) : Suite::badge( __( 'Normal', 'publishrank' ), 'ok' ) ) . '</td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				foreach ( $c['pages'] as $p ) {
					echo '<div>' . self::page_link( $p['page'] ) . ' <span class="pri-sub">' . esc_html( number_format_i18n( $p['impressions'] ) . ' · ' . number_format_i18n( $p['position'], 1 ) ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</td><td>' . esc_html( $c['reason'] ) . '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
		Suite::card_close();

		echo '<div class="prx-grid prx-grid--2">';
		foreach ( array( 'country' => __( 'Visibility by country', 'publishrank' ), 'device' => __( 'Visibility by device', 'publishrank' ) ) as $kind => $label ) {
			$now  = Search::dimension( $pair['cur'], $kind );
			$then = $pair['prev'] ? Search::dimension( $pair['prev'], $kind ) : array();
			Suite::card_open( $label, 'country' === $kind ? 'fa-earth-americas' : 'fa-mobile-screen' );
			if ( ! $now ) {
				echo '<p class="description">' . esc_html__( 'No data for this period.', 'publishrank' ) . '</p>';
			} else {
				echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html( 'country' === $kind ? __( 'Country', 'publishrank' ) : __( 'Device', 'publishrank' ) ) . '</th><th class="prx-num">' . esc_html__( 'Clicks', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Impressions', 'publishrank' ) . '</th><th>' . esc_html__( 'Impressions change', 'publishrank' ) . '</th></tr></thead><tbody>';
				foreach ( array_slice( $now, 0, 10, true ) as $val => $row ) {
					echo '<tr><td>' . esc_html( strtoupper( (string) $val ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $row['clicks'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $row['impressions'] ) ) . '</td><td>' . ( $pair['prev'] ? self::delta( QueryIntel::change( $row['impressions'], isset( $then[ $val ] ) ? $then[ $val ]['impressions'] : 0 ) ) : '—' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</tbody></table></div>';
			}
			Suite::card_close();
		}
		echo '</div>';
	}

	private static function intents() {
		return array(
			'informational' => __( 'Informational', 'publishrank' ),
			'news'          => __( 'News / current', 'publishrank' ),
			'navigational'  => __( 'Navigational', 'publishrank' ),
			'commercial'    => __( 'Comparison', 'publishrank' ),
			'transactional' => __( 'Transactional', 'publishrank' ),
			'local'         => __( 'Local', 'publishrank' ),
		);
	}

	/* ------------------------------------------------------------------ click rescue */

	public static function rescue() {
		$post_id = absint( Page::arg( 'post' ) );
		if ( $post_id ) {
			self::rescue_studio( $post_id );
			return;
		}
		if ( ! self::gsc_notice() ) {
			return;
		}
		$rows = Snippets::candidates( 50 );
		Suite::card_open( __( 'Snippets that earn fewer clicks than their position suggests', 'publishrank' ), 'fa-life-ring', __( 'Pages with at least 100 impressions, an average position of 15 or better and a click rate well under what pages at that position usually get.', 'publishrank' ) );
		if ( ! $rows ) {
			self::empty_state( 'fa-circle-check', __( 'No weak snippets found', 'publishrank' ), __( 'Either every page performs normally for its position, or there is not enough search data yet.', 'publishrank' ) );
		} else {
			echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Page', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Impressions', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Clicks', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'CTR', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Position', 'publishrank' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				echo '<tr><td>' . ( $r['post_id'] ? '<strong>' . esc_html( get_the_title( $r['post_id'] ) ) . '</strong><br />' : '' ) . self::page_link( $r['page'] ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $r['impressions'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $r['clicks'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $r['ctr'] * 100, 1 ) ) . '%</td><td class="prx-num">' . esc_html( number_format_i18n( $r['position'], 1 ) ) . '</td><td>' . ( $r['post_id'] ? '<a class="prx-btn prx-btn--sm prx-btn--primary" href="' . esc_url( Page::url( 'rescue', array( 'post' => $r['post_id'] ) ) ) . '">' . esc_html__( 'Rescue this snippet', 'publishrank' ) . '</a>' : '<span class="pri-sub">' . esc_html__( 'Not a post or page', 'publishrank' ) . '</span>' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</tbody></table></div>';
		}
		Suite::card_close();
		self::rescue_history( 0 );
	}

	private static function rescue_studio( $post_id ) {
		$s = Snippets::studio( $post_id );
		echo '<p><a href="' . esc_url( Page::url( 'rescue' ) ) . '">← ' . esc_html__( 'All weak snippets', 'publishrank' ) . '</a></p>';
		if ( ! $s ) {
			self::empty_state( 'fa-circle-question', __( 'Page not found', 'publishrank' ), __( 'This post no longer exists.', 'publishrank' ) );
			return;
		}
		$can = Capabilities::can_edit_seo( $post_id );
		Suite::card_open( get_the_title( $post_id ), 'fa-life-ring', $s['current']['url'] );
		echo '<h3>' . esc_html__( 'How it appears now', 'publishrank' ) . '</h3>';
		self::serp( $s['current']['title'], $s['current']['description'], $s['current']['url'] );
		echo '<h3>' . esc_html__( 'What we found', 'publishrank' ) . '</h3>';
		if ( ! $s['has_data'] ) {
			echo '<div class="prx-callout prx-callout--info"><span class="fa-solid fa-circle-info" aria-hidden="true"></span><p>' . esc_html__( 'No Search Console queries are stored for this page, so the snippet is checked for length only and alternatives are based on the article itself.', 'publishrank' ) . '</p></div>';
		}
		if ( $s['findings'] ) {
			echo '<ul class="prx-list">';
			foreach ( $s['findings'] as $f ) {
				echo '<li>' . esc_html( $f['text'] ) . '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'Title and description fit the visible length and contain the words of the top searches. A low click rate may then come from the results page itself (ads, answer boxes, stronger competitors).', 'publishrank' ) . '</p>';
		}
		if ( $s['queries'] ) {
			echo '<details class="pri-details"><summary>' . esc_html( sprintf( /* translators: %d: queries */ __( 'The %d searches this page is shown for', 'publishrank' ), count( $s['queries'] ) ) ) . '</summary><div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Search query', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Impressions', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Clicks', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Position', 'publishrank' ) . '</th><th>' . esc_html__( 'Words in title', 'publishrank' ) . '</th><th>' . esc_html__( 'In article', 'publishrank' ) . '</th></tr></thead><tbody>';
			foreach ( $s['queries'] as $q ) {
				echo '<tr><td>' . esc_html( $q['query'] ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $q['impressions'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $q['clicks'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $q['position'], 1 ) ) . '</td><td>' . ( $q['in_title'] ? esc_html__( 'Yes', 'publishrank' ) : esc_html__( 'No', 'publishrank' ) ) . '</td><td>' . ( $q['unexpected'] ? esc_html__( 'No — unexpected query', 'publishrank' ) : esc_html__( 'Yes', 'publishrank' ) ) . '</td></tr>';
			}
			echo '</tbody></table></div></details>';
		}
		Suite::card_close();

		foreach ( array( 'title' => array( __( 'Alternative titles', 'publishrank' ), $s['alternatives']['titles'] ), 'description' => array( __( 'Alternative descriptions', 'publishrank' ), $s['alternatives']['descriptions'] ) ) as $field => $set ) {
			Suite::card_open( $set[0], 'title' === $field ? 'fa-heading' : 'fa-align-left', __( 'Built by the local suggestion engine from your own headline and text. Review each one: only apply what is accurate. No ranking or click improvement is guaranteed.', 'publishrank' ) );
			if ( ! $set[1] ) {
				echo '<p class="description">' . esc_html__( 'The local engine could not derive a different, reliable alternative from this article. Write your own below.', 'publishrank' ) . '</p>';
			}
			foreach ( $set[1] as $alt ) {
				echo '<div class="pri-alt"><div class="pri-alt__previews">';
				self::serp( 'title' === $field ? $alt['value'] : $s['current']['title'], 'description' === $field ? $alt['value'] : $s['current']['description'], $s['current']['url'] );
				echo '</div><p class="pri-alt__why"><strong>' . esc_html__( 'Why:', 'publishrank' ) . '</strong> ' . esc_html( $alt['why'] ) . ' <span class="pri-sub">' . esc_html( 'title' === $field ? sprintf( /* translators: %d: pixels */ __( 'About %d px wide (Google cuts near 600 px).', 'publishrank' ), $alt['px'] ) : sprintf( /* translators: %d: characters */ __( '%d characters.', 'publishrank' ), $alt['chars'] ) ) . '</span></p>';
				if ( $can ) {
					echo self::form( 'apply', array( 'post_id' => $post_id, 'field' => $field, 'value' => $alt['value'] ), self::btn( 'title' === $field ? __( 'Use this title', 'publishrank' ) : __( 'Use this description', 'publishrank' ), true ), '', __( 'Apply this change? The current value is saved and can be restored from the history.', 'publishrank' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</div>';
			}
			if ( $can ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="pri-own" data-pri-confirm="' . esc_attr__( 'Apply this change? The current value is saved and can be restored from the history.', 'publishrank' ) . '"><input type="hidden" name="action" value="publishrank_intel_apply" />' . wp_nonce_field( 'publishrank_intel_apply', '_wpnonce', true, false ) . '<input type="hidden" name="post_id" value="' . (int) $post_id . '" /><input type="hidden" name="field" value="' . esc_attr( $field ) . '" /><label for="pri-own-' . esc_attr( $field ) . '">' . esc_html( 'title' === $field ? __( 'Or write your own title', 'publishrank' ) : __( 'Or write your own description', 'publishrank' ) ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo 'title' === $field ? '<input type="text" class="prx-input" id="pri-own-title" name="value" maxlength="255" value="' . esc_attr( $s['current']['title_override'] ) . '" />' : '<textarea id="pri-own-description" name="value" rows="3" maxlength="500">' . esc_textarea( $s['current']['description_override'] ) . '</textarea>';
				echo '<p class="description">' . esc_html__( 'Leave empty and apply to go back to the automatic value.', 'publishrank' ) . '</p>' . self::btn( __( 'Apply my version', 'publishrank' ) ) . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				echo '<div class="prx-callout prx-callout--warn"><span class="fa-solid fa-lock" aria-hidden="true"></span><p>' . esc_html__( 'You can view suggestions, but your role may not change the SEO fields of this post. Ask an administrator for the “Edit SEO fields on posts” permission.', 'publishrank' ) . '</p></div>';
			}
			Suite::card_close();
		}
		self::rescue_history( $post_id );
	}

	/** Desktop and mobile search result simulation. */
	private static function serp( $title, $description, $url ) {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		$crumb = $host . ( '' !== $path ? ' › ' . str_replace( '/', ' › ', $path ) : '' );
		echo '<div class="pri-serps">';
		foreach ( array( 'desktop' => array( __( 'Desktop', 'publishrank' ), 600, 158 ), 'mobile' => array( __( 'Mobile', 'publishrank' ), 540, 120 ) ) as $key => $cfg ) {
			$t = (string) $title;
			while ( \PublishRankSEO\SEO\ArticleIntelligence::pixel_width( $t ) > $cfg[1] && Text::len( $t ) > 10 ) {
				$t = Text::cut( $t, Text::len( $t ) - 2 );
			}
			echo '<div class="pri-serp pri-serp--' . esc_attr( $key ) . '"><span class="pri-serp__label">' . esc_html( $cfg[0] ) . '</span><span class="pri-serp__url">' . esc_html( Text::cut( $crumb, 'mobile' === $key ? 42 : 70 ) ) . '</span><span class="pri-serp__title">' . esc_html( $t ) . '</span><span class="pri-serp__desc">' . esc_html( Text::cut( (string) $description, $cfg[2] ) ) . '</span></div>';
		}
		echo '</div><p class="pri-sub">' . esc_html__( 'Simulation. Search engines choose the final title and snippet and may rewrite or cut them differently.', 'publishrank' ) . '</p>';
	}

	private static function rescue_history( $post_id ) {
		$rows = Snippets::history( $post_id, 30 );
		Suite::card_open( $post_id ? __( 'Change history for this page', 'publishrank' ) : __( 'Recent snippet changes', 'publishrank' ), 'fa-clock-rotate-left', __( 'Every applied change with the value it replaced. “After” appears once a full comparison period has passed since the change.', 'publishrank' ) );
		if ( ! $rows ) {
			echo '<p class="description">' . esc_html__( 'No changes applied yet.', 'publishrank' ) . '</p>';
			Suite::card_close();
			return;
		}
		echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'When', 'publishrank' ) . '</th>' . ( $post_id ? '' : '<th>' . esc_html__( 'Page', 'publishrank' ) . '</th>' ) . '<th>' . esc_html__( 'Field', 'publishrank' ) . '</th><th>' . esc_html__( 'Before → after', 'publishrank' ) . '</th><th>' . esc_html__( 'Performance', 'publishrank' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$user = get_userdata( (int) $r['user_id'] );
			echo '<tr><td>' . esc_html( Suite::ago( $r['created_at'] ) ) . '<div class="pri-sub">' . esc_html( $user ? $user->display_name : '' ) . '</div></td>';
			if ( ! $post_id ) {
				echo '<td><a href="' . esc_url( Page::url( 'rescue', array( 'post' => (int) $r['post_id'] ) ) ) . '">' . esc_html( get_the_title( (int) $r['post_id'] ) ) . '</a></td>';
			}
			echo '<td>' . esc_html( 'title' === $r['field'] ? __( 'Title', 'publishrank' ) : __( 'Description', 'publishrank' ) ) . '</td><td><del>' . esc_html( '' !== (string) $r['old_value'] ? $r['old_value'] : __( '(automatic)', 'publishrank' ) ) . '</del><br /><ins>' . esc_html( '' !== (string) $r['new_value'] ? $r['new_value'] : __( '(automatic)', 'publishrank' ) ) . '</ins></td><td>';
			$b = $r['baseline'];
			if ( is_array( $b ) && isset( $b['impressions'] ) ) {
				$bctr = $b['impressions'] ? $b['clicks'] / $b['impressions'] * 100 : 0;
				echo esc_html( sprintf( /* translators: 1: ctr, 2: position */ __( 'Before: CTR %1$s%%, position %2$s', 'publishrank' ), number_format_i18n( $bctr, 1 ), number_format_i18n( $b['position'], 1 ) ) ) . '<br />';
				if ( is_array( $r['after'] ) && $r['after']['impressions'] ) {
					$actr = $r['after']['clicks'] / $r['after']['impressions'] * 100;
					echo esc_html( sprintf( /* translators: 1: ctr, 2: position */ __( 'After: CTR %1$s%%, position %2$s', 'publishrank' ), number_format_i18n( $actr, 1 ), number_format_i18n( $r['after']['position'], 1 ) ) ) . ' ' . self::delta( round( $actr - $bctr, 1 ), false, ' pt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				} else {
					echo '<span class="pri-sub">' . esc_html__( 'After: waiting for a full period of data.', 'publishrank' ) . '</span>';
				}
			} else {
				echo '<span class="pri-sub">' . esc_html__( 'No search data was stored when this was applied.', 'publishrank' ) . '</span>';
			}
			echo '</td><td>';
			if ( (int) $r['rolled_back'] ) {
				echo Suite::badge( __( 'Rolled back', 'publishrank' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} elseif ( Capabilities::can_edit_seo( (int) $r['post_id'] ) ) {
				$changed = (string) get_post_meta( (int) $r['post_id'], 'title' === $r['field'] ? PostMeta::TITLE : PostMeta::DESCRIPTION, true ) !== (string) $r['new_value'];
				echo self::form( 'rollback', array( 'id' => (int) $r['id'], 'post_id' => $post_id ? $post_id : (int) $r['post_id'], 'force' => $changed ? '1' : '0' ), self::btn( __( 'Restore previous', 'publishrank' ) ), '', $changed ? __( 'This field was edited again after this change. Restoring will overwrite the newer value. Continue?', 'publishrank' ) : __( 'Restore the previous value?', 'publishrank' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
		Suite::card_close();
	}

	/* ------------------------------------------------------------------ content decay */

	public static function decay() {
		if ( ! self::gsc_notice() ) {
			return;
		}
		$report = Search::decay_report();
		$th     = Store::settings();
		$hash   = sanitize_key( Page::arg( 'hash' ) );
		if ( '' !== $hash ) {
			echo '<p><a href="' . esc_url( Page::url( 'decay' ) ) . '">← ' . esc_html__( 'All declining pages', 'publishrank' ) . '</a></p>';
			foreach ( $report as $d ) {
				if ( $d['hash'] === $hash ) {
					self::decay_detail( $d );
					return;
				}
			}
			self::empty_state( 'fa-circle-check', __( 'This page is not declining', 'publishrank' ), __( 'With the latest data it no longer crosses your thresholds.', 'publishrank' ) );
			return;
		}
		Suite::card_open( __( 'Pages losing search performance', 'publishrank' ), 'fa-arrow-trend-down', sprintf( /* translators: 1: days, 2: impressions, 3: percent, 4: positions */ __( 'Equal %1$d-day periods are compared. A page is listed only if it had at least %2$d impressions before and lost %3$d%% or more of its clicks or impressions, or %4$d or more positions. Smaller changes are treated as normal fluctuation.', 'publishrank' ), (int) $th['gsc_days'], (int) $th['decay_min_impr'], (int) $th['decay_drop_pct'], (int) $th['decay_position'] ), '<a class="prx-btn prx-btn--sm" href="' . esc_url( Page::url( 'settings' ) ) . '">' . esc_html__( 'Change thresholds', 'publishrank' ) . '</a>' );
		if ( count( Search::periods( 'web', 'page' ) ) < 2 ) {
			self::empty_state( 'fa-hourglass-half', __( 'Not enough history yet', 'publishrank' ), __( 'Decline needs two equal periods of data. Press “Update search data” to fetch them.', 'publishrank' ) );
		} elseif ( ! $report ) {
			self::empty_state( 'fa-circle-check', __( 'No page is declining beyond your thresholds', 'publishrank' ), __( 'Checked every page that had enough impressions in the earlier period.', 'publishrank' ) );
		} else {
			echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Page', 'publishrank' ) . '</th><th>' . esc_html__( 'Clicks', 'publishrank' ) . '</th><th>' . esc_html__( 'Impressions', 'publishrank' ) . '</th><th>' . esc_html__( 'Position', 'publishrank' ) . '</th><th>' . esc_html__( 'Signals', 'publishrank' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( array_slice( $report, 0, 50 ) as $d ) {
				$n   = count( $d['series'] );
				$cur = $d['series'][ $n - 1 ];
				$pre = $d['series'][ $n - 2 ];
				$pid = (int) url_to_postid( $d['page'] );
				echo '<tr><td>' . ( $pid ? '<strong>' . esc_html( get_the_title( $pid ) ) . '</strong><br />' : '' ) . self::page_link( $d['page'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<td>' . esc_html( number_format_i18n( $pre['clicks'] ) . ' → ' . number_format_i18n( $cur['clicks'] ) ) . ' ' . self::delta( $d['verdict']['change']['clicks'] ) . '</td><td>' . esc_html( number_format_i18n( $pre['impressions'] ) . ' → ' . number_format_i18n( $cur['impressions'] ) ) . ' ' . self::delta( $d['verdict']['change']['impressions'] ) . '</td><td>' . esc_html( number_format_i18n( $pre['position'], 1 ) . ' → ' . number_format_i18n( $cur['position'], 1 ) ) . '</td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				foreach ( $d['verdict']['signals'] as $sig ) {
					echo Suite::badge( self::signal_label( $sig ), 'sustained' === $sig ? 'bad' : 'warn' ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</td><td><a class="prx-btn prx-btn--sm prx-btn--primary" href="' . esc_url( Page::url( 'decay', array( 'hash' => $d['hash'] ) ) ) . '">' . esc_html__( 'History and recovery', 'publishrank' ) . '</a></td></tr>';
			}
			echo '</tbody></table></div>';
		}
		Suite::card_close();
		self::stale_articles( (int) $th['decay_stale_months'] );
	}

	private static function signal_label( $sig ) {
		$map = array( 'clicks' => __( 'Clicks down', 'publishrank' ), 'impressions' => __( 'Impressions down', 'publishrank' ), 'position' => __( 'Position worse', 'publishrank' ), 'ctr' => __( 'CTR down', 'publishrank' ), 'queries' => __( 'Fewer queries', 'publishrank' ), 'sustained' => __( 'Several periods in a row', 'publishrank' ) );
		return isset( $map[ $sig ] ) ? $map[ $sig ] : $sig;
	}

	private static function decay_detail( array $d ) {
		$pid = (int) url_to_postid( $d['page'] );
		Suite::card_open( $pid ? get_the_title( $pid ) : self::short_url( $d['page'] ), 'fa-arrow-trend-down', $d['page'], $pid && current_user_can( 'edit_post', $pid ) ? '<a class="prx-btn prx-btn--sm prx-btn--primary" href="' . esc_url( (string) get_edit_post_link( $pid, 'raw' ) ) . '">' . esc_html__( 'Edit the article', 'publishrank' ) . '</a>' : '' );
		echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Period ending', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Clicks', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Impressions', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'CTR', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Position', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Queries', 'publishrank' ) . '</th></tr></thead><tbody>';
		foreach ( $d['series'] as $s ) {
			echo '<tr><td>' . esc_html( date_i18n( 'j M Y', strtotime( $s['period_end'] ) ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $s['clicks'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $s['impressions'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $s['impressions'] ? $s['clicks'] / $s['impressions'] * 100 : 0, 1 ) ) . '%</td><td class="prx-num">' . esc_html( number_format_i18n( $s['position'], 1 ) ) . '</td><td class="prx-num">' . esc_html( isset( $s['queries'] ) ? number_format_i18n( $s['queries'] ) : '—' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		$c = $d['verdict']['change'];
		echo '<p>' . esc_html__( 'Change against the previous period:', 'publishrank' ) . ' ' . esc_html__( 'clicks', 'publishrank' ) . ' ' . self::delta( $c['clicks'] ) . ' · ' . esc_html__( 'impressions', 'publishrank' ) . ' ' . self::delta( $c['impressions'] ) . ' · ' . esc_html__( 'CTR', 'publishrank' ) . ' ' . self::delta( $c['ctr'] ) . ' · ' . esc_html__( 'position', 'publishrank' ) . ' ' . self::delta( $c['position'], true, '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="prx-grid prx-grid--2"><div><h3>' . esc_html__( 'Possible reasons', 'publishrank' ) . '</h3><ul class="prx-list">';
		foreach ( $d['verdict']['reasons'] as $r ) {
			echo '<li>' . esc_html( $r ) . '</li>';
		}
		if ( $pid ) {
			$months = (int) floor( ( time() - (int) get_post_modified_time( 'U', true, $pid ) ) / ( 30 * DAY_IN_SECONDS ) );
			if ( $months >= 6 ) {
				echo '<li>' . esc_html( sprintf( /* translators: %d: months */ __( 'The article was last updated %d months ago; newer coverage may now be preferred.', 'publishrank' ), $months ) ) . '</li>';
			}
		}
		echo '</ul><p class="pri-sub">' . esc_html__( 'These are possible explanations drawn from the numbers, not confirmed causes.', 'publishrank' ) . '</p></div><div><h3>' . esc_html__( 'Recovery steps', 'publishrank' ) . '</h3><ul class="prx-list">';
		foreach ( $d['verdict']['actions'] as $a ) {
			echo '<li>' . esc_html( $a ) . '</li>';
		}
		if ( $pid ) {
			echo '<li><a href="' . esc_url( Page::url( 'rescue', array( 'post' => $pid ) ) ) . '">' . esc_html__( 'Review its snippet in Click Rescue', 'publishrank' ) . '</a></li>';
		}
		echo '</ul></div></div>';
		$periods = Search::periods( 'web', 'qp' );
		if ( count( $periods ) >= 2 ) {
			$lost = Search::lost_queries( $d['hash'], $periods[0], $periods[1] );
			echo '<h3>' . esc_html__( 'Queries affected', 'publishrank' ) . '</h3>';
			if ( ! $lost ) {
				echo '<p class="description">' . esc_html__( 'No single query lost more than half of its impressions; the decline is spread across queries.', 'publishrank' ) . '</p>';
			} else {
				echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Search query', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Impressions before', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Impressions now', 'publishrank' ) . '</th></tr></thead><tbody>';
				foreach ( $lost as $l ) {
					echo '<tr><td>' . esc_html( $l['query'] ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $l['then'] ) ) . '</td><td class="prx-num">' . esc_html( number_format_i18n( $l['now'] ) ) . '</td></tr>';
				}
				echo '</tbody></table></div>';
			}
		}
		Suite::card_close();
	}

	/** Articles not updated for a long time whose text refers to old years: review candidates, independent of search data. */
	private static function stale_articles( $months ) {
		$ids = get_posts(
			array(
				'post_type'      => PostMeta::post_types(),
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'modified',
				'order'          => 'ASC',
				'date_query'     => array( array( 'column' => 'post_modified_gmt', 'before' => gmdate( 'Y-m-d H:i:s', time() - $months * 30 * DAY_IN_SECONDS ) ) ),
			)
		);
		Suite::card_open( __( 'Articles due for a review', 'publishrank' ), 'fa-calendar-xmark', sprintf( /* translators: %d: months */ __( 'Published articles not updated for %d months or more (oldest first). The date-related findings come from the article text.', 'publishrank' ), $months ) );
		if ( ! $ids ) {
			echo '<p class="description">' . esc_html__( 'No article is older than your review threshold.', 'publishrank' ) . '</p>';
		} else {
			echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Article', 'publishrank' ) . '</th><th>' . esc_html__( 'Last updated', 'publishrank' ) . '</th><th>' . esc_html__( 'Date findings', 'publishrank' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $ids as $id ) {
				$post = get_post( $id );
				$r    = ContentInsights::analyze( array( 'title' => $post->post_title, 'content' => $post->post_content, 'modified' => (int) get_post_modified_time( 'U', true, $post ) ) );
				$date = array();
				foreach ( $r['findings'] as $f ) {
					if ( in_array( $f['id'], array( 'outdated_year_reference', 'relative_dates_stale' ), true ) ) {
						$date[] = $f['title'] . ( isset( $f['evidence'][0] ) ? ': ' . Text::cut( $f['evidence'][0], 90 ) : '' );
					}
				}
				echo '<tr><td><strong>' . esc_html( get_the_title( $id ) ) . '</strong></td><td>' . esc_html( Suite::ago( (int) get_post_modified_time( 'U', true, $post ) ) ) . '</td><td>' . ( $date ? esc_html( implode( ' · ', $date ) ) : '<span class="pri-sub">' . esc_html__( 'None found in the text', 'publishrank' ) . '</span>' ) . '</td><td>' . ( current_user_can( 'edit_post', $id ) ? '<a class="prx-btn prx-btn--sm" href="' . esc_url( (string) get_edit_post_link( $id, 'raw' ) ) . '">' . esc_html__( 'Review', 'publishrank' ) . '</a>' : '' ) . '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
		Suite::card_close();
	}

	/* ------------------------------------------------------------------ topic clusters */

	public static function clusters() {
		$can = Capabilities::can( 'bulk_edit' );
		$id  = sanitize_key( Page::arg( 'cluster' ) );
		if ( '' !== $id ) {
			$cluster = Clusters::get( $id );
			echo '<p><a href="' . esc_url( Page::url( 'clusters' ) ) . '">← ' . esc_html__( 'All clusters', 'publishrank' ) . '</a></p>';
			if ( ! $cluster ) {
				self::empty_state( 'fa-circle-question', __( 'Cluster not found', 'publishrank' ), __( 'It may have been deleted.', 'publishrank' ) );
				return;
			}
			self::cluster_detail( $cluster, $can );
			return;
		}
		$all = Clusters::all();
		Suite::card_open( __( 'Your topic clusters', 'publishrank' ), 'fa-diagram-project', __( 'A cluster is a pillar page plus the articles that support it. PublishRank reports on how they link to each other; it never merges, rewrites or links articles by itself.', 'publishrank' ) );
		if ( ! $all ) {
			self::empty_state( 'fa-diagram-project', __( 'No clusters yet', 'publishrank' ), __( 'Create one below, or save one of the suggested groups.', 'publishrank' ) );
		} else {
			echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Cluster', 'publishrank' ) . '</th><th>' . esc_html__( 'Pillar page', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Articles', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Missing pillar links', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Overlapping subjects', 'publishrank' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $all as $c ) {
				$a = Clusters::analyse( $c );
				echo '<tr><td><strong>' . esc_html( $c['name'] ) . '</strong>' . ( count( $c['posts'] ) < 2 ? '<div class="pri-sub">' . esc_html__( 'No supporting content yet', 'publishrank' ) . '</div>' : '' ) . '</td><td>' . ( $a['pillar'] ? esc_html( get_the_title( $a['pillar'] ) ) : '—' ) . '</td><td class="prx-num">' . count( $c['posts'] ) . '</td><td class="prx-num">' . count( $a['missing'] ) . '</td><td class="prx-num">' . count( $a['overlaps'] ) . '</td><td><a class="prx-btn prx-btn--sm prx-btn--primary" href="' . esc_url( Page::url( 'clusters', array( 'cluster' => $c['id'] ) ) ) . '">' . esc_html__( 'Open', 'publishrank' ) . '</a></td></tr>';
			}
			echo '</tbody></table></div>';
		}
		Suite::card_close();
		if ( $can ) {
			Suite::card_open( __( 'Create a cluster', 'publishrank' ), 'fa-plus' );
			self::cluster_form( array( 'id' => '', 'name' => '', 'pillar' => 0, 'posts' => array() ) );
			Suite::card_close();
			$sug = Clusters::suggestions();
			Suite::card_open( __( 'Suggested groups', 'publishrank' ), 'fa-wand-magic-sparkles', __( 'Published articles that share words in their titles, tags and focus keyphrases and are not in a cluster yet. A suggestion does nothing until you save it.', 'publishrank' ) );
			if ( ! $sug ) {
				echo '<p class="description">' . esc_html__( 'No group of three or more related, unclustered articles was found among the latest 300 published articles.', 'publishrank' ) . '</p>';
			}
			foreach ( $sug as $s ) {
				echo '<div class="pri-suggest"><div><strong>' . esc_html( $s['name'] ) . '</strong> <span class="pri-sub">' . esc_html( sprintf( /* translators: 1: number, 2: words */ __( '%1$d articles share: %2$s', 'publishrank' ), count( $s['posts'] ), implode( ', ', $s['shared'] ) ) ) . '</span><ul>';
				foreach ( array_slice( $s['posts'], 0, 6 ) as $p ) {
					echo '<li>' . esc_html( get_the_title( $p ) ) . '</li>';
				}
				echo '</ul></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="publishrank_intel_cluster" />' . wp_nonce_field( 'publishrank_intel_cluster', '_wpnonce', true, false ) . '<input type="hidden" name="name" value="' . esc_attr( $s['name'] ) . '" />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				foreach ( $s['posts'] as $p ) {
					echo '<input type="hidden" name="posts[]" value="' . (int) $p . '" />';
				}
				echo self::btn( __( 'Save as cluster', 'publishrank' ) ) . '</form></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			Suite::card_close();
		}
	}

	private static function cluster_form( array $cluster ) {
		$ids = array_values( array_unique( array_merge( $cluster['posts'], Clusters::unclustered( 300 ) ) ) );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="pri-cluster-form"><input type="hidden" name="action" value="publishrank_intel_cluster" />' . wp_nonce_field( 'publishrank_intel_cluster', '_wpnonce', true, false ) . '<input type="hidden" name="id" value="' . esc_attr( $cluster['id'] ) . '" />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="prx-field"><label for="pri-cname">' . esc_html__( 'Cluster name', 'publishrank' ) . '</label><input class="prx-input" type="text" id="pri-cname" name="name" maxlength="80" required value="' . esc_attr( $cluster['name'] ) . '" /></div>';
		echo '<div class="prx-field"><label for="pri-cfilter">' . esc_html__( 'Articles in this cluster', 'publishrank' ) . '</label><input class="prx-input" type="search" id="pri-cfilter" placeholder="' . esc_attr__( 'Type to filter the list…', 'publishrank' ) . '" data-pri-filter="#pri-cposts" /><div class="pri-picker" id="pri-cposts">';
		foreach ( $ids as $p ) {
			echo '<label><input type="checkbox" name="posts[]" value="' . (int) $p . '"' . checked( in_array( $p, $cluster['posts'], true ), true, false ) . ' /> <span>' . esc_html( get_the_title( $p ) ) . '</span></label>';
		}
		echo '</div><p class="description">' . esc_html__( 'Lists the articles already in this cluster and the latest published articles that are in no cluster. Up to 60 per cluster.', 'publishrank' ) . '</p></div>';
		echo '<div class="prx-field"><label for="pri-cpillar">' . esc_html__( 'Pillar page', 'publishrank' ) . '</label><select id="pri-cpillar" name="pillar"><option value="0">' . esc_html__( 'Let PublishRank identify it', 'publishrank' ) . '</option>';
		foreach ( $cluster['posts'] as $p ) {
			echo '<option value="' . (int) $p . '"' . selected( (int) $cluster['pillar'], (int) $p, false ) . '>' . esc_html( get_the_title( $p ) ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'Without a choice the pillar is the cornerstone article, otherwise the one the others link to most.', 'publishrank' ) . '</p></div>';
		echo '<button type="submit" class="prx-btn prx-btn--primary">' . esc_html( '' === $cluster['id'] ? __( 'Create cluster', 'publishrank' ) : __( 'Save changes', 'publishrank' ) ) . '</button></form>';
	}

	private static function cluster_detail( array $cluster, $can ) {
		$a = Clusters::analyse( $cluster );
		Suite::card_open( $cluster['name'], 'fa-diagram-project', $a['pillar'] ? sprintf( /* translators: 1: title, 2: reason */ __( 'Pillar: %1$s — %2$s', 'publishrank' ), get_the_title( $a['pillar'] ), $a['pillar_reason'] ) : __( 'No pillar identified yet.', 'publishrank' ) );
		if ( count( $a['nodes'] ) < 2 ) {
			self::empty_state( 'fa-diagram-project', __( 'This page has no supporting content', 'publishrank' ), __( 'Add related articles to the cluster below to see how they link together.', 'publishrank' ) );
		} else {
			echo '<div class="pri-graph-wrap">' . Clusters::svg( $a ) . '<ol class="pri-legend">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG is built from numbers and escaped titles.
			foreach ( $a['nodes'] as $k => $n ) {
				echo '<li' . ( $n['pillar'] ? ' class="is-pillar"' : '' ) . '><span>' . ( $n['pillar'] ? '★' : (int) ( $k + 1 ) ) . '</span> ' . esc_html( $n['title'] ) . ' <em>' . esc_html( sprintf( /* translators: 1: inbound, 2: outbound */ __( '%1$d in · %2$d out', 'publishrank' ), $n['in'], $n['out'] ) ) . '</em></li>';
			}
			echo '</ol></div><p class="pri-sub">' . esc_html__( 'Solid arrows: links that exist inside the cluster. Dashed lines: articles that do not link to the pillar. Grey: articles with no cluster links at all.', 'publishrank' ) . '</p>';
		}
		Suite::card_close();

		echo '<div class="prx-grid prx-grid--2">';
		Suite::card_open( __( 'Missing cluster connections', 'publishrank' ), 'fa-link-slash', __( 'Suggested links. Add them only where they help the reader; nothing is inserted automatically.', 'publishrank' ) );
		if ( ! $a['missing'] ) {
			echo '<p class="description">' . esc_html__( 'Every article links to the pillar and the pillar links to every article.', 'publishrank' ) . '</p>';
		} else {
			echo '<ul class="prx-list">';
			foreach ( array_slice( $a['missing'], 0, 40 ) as $m ) {
				echo '<li>' . ( current_user_can( 'edit_post', $m['from'] ) ? '<a href="' . esc_url( (string) get_edit_post_link( $m['from'], 'raw' ) ) . '">' . esc_html( get_the_title( $m['from'] ) ) . '</a>' : esc_html( get_the_title( $m['from'] ) ) ) . ' → ' . esc_html( get_the_title( $m['to'] ) ) . ' <span class="pri-sub">' . esc_html( 'to_pillar' === $m['kind'] ? __( 'supporting article does not link to the pillar', 'publishrank' ) : __( 'pillar does not link to this article', 'publishrank' ) ) . '</span></li>';
			}
			echo '</ul>';
		}
		Suite::card_close();
		Suite::card_open( __( 'Overlapping subjects and gaps', 'publishrank' ), 'fa-code-compare' );
		if ( $a['overlaps'] ) {
			echo '<h3>' . esc_html__( 'Articles with very similar titles', 'publishrank' ) . '</h3><ul class="prx-list">';
			foreach ( $a['overlaps'] as $o ) {
				echo '<li>' . esc_html( get_the_title( $o['a'] ) ) . ' ↔ ' . esc_html( get_the_title( $o['b'] ) ) . ' <span class="pri-sub">' . esc_html( sprintf( /* translators: %d: percent */ __( '%d%% of title words shared. Review whether they cover the same ground; do not merge on title overlap alone.', 'publishrank' ), $o['similarity'] ) ) . '</span></li>';
			}
			echo '</ul>';
		} else {
			echo '<p class="description">' . esc_html__( 'No two articles in this cluster have near-identical titles.', 'publishrank' ) . '</p>';
		}
		echo '<h3>' . esc_html__( 'Potential content gaps', 'publishrank' ) . '</h3>';
		$gaps = Clusters::gaps( $cluster );
		if ( null === $gaps ) {
			echo '<p class="description">' . esc_html__( 'Gaps are measured from Search Console queries. No search data is stored yet, so none are shown.', 'publishrank' ) . '</p>';
		} elseif ( ! $gaps ) {
			echo '<p class="description">' . esc_html__( 'Every query with 30 or more impressions is reflected in an article title of this cluster.', 'publishrank' ) . '</p>';
		} else {
			echo '<ul class="prx-list">';
			foreach ( $gaps as $g ) {
				echo '<li><strong>' . esc_html( $g['query'] ) . '</strong> <span class="pri-sub">' . esc_html( sprintf( /* translators: %s: impressions */ __( '%s impressions, but no article in the cluster has these words in its title.', 'publishrank' ), number_format_i18n( $g['impressions'] ) ) ) . '</span></li>';
			}
			echo '</ul>';
		}
		Suite::card_close();
		echo '</div>';
		if ( $can ) {
			Suite::card_open( __( 'Edit cluster', 'publishrank' ), 'fa-pen' );
			self::cluster_form( $cluster );
			echo '<hr />' . self::form( 'cluster_delete', array( 'id' => $cluster['id'] ), '<button type="submit" class="prx-btn prx-btn--sm prx-btn--danger">' . esc_html__( 'Delete this cluster', 'publishrank' ) . '</button>', '', __( 'Delete this cluster? The articles are not changed.', 'publishrank' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			Suite::card_close();
		}
	}

	/* ------------------------------------------------------------------ site audit */

	public static function audit() {
		$can    = Capabilities::can( 'bulk_edit' );
		$active = Crawler::active();
		$runs   = Crawler::runs();
		$set    = Store::settings();
		Suite::card_open( __( 'Site audit', 'publishrank' ), 'fa-spider', sprintf( /* translators: 1: urls, 2: depth */ __( 'Checks up to %1$d addresses on your own site, following links up to %2$d levels from the homepage. It reads pages as an anonymous visitor, never leaves your domain and skips the excluded paths.', 'publishrank' ), (int) $set['crawl_max_urls'], (int) $set['crawl_max_depth'] ), '<a class="prx-btn prx-btn--sm" href="' . esc_url( Page::url( 'settings' ) ) . '">' . esc_html__( 'Limits and exclusions', 'publishrank' ) . '</a>' );
		if ( $active ) {
			$p = Crawler::progress( (int) $active['id'] );
			echo '<div class="pri-progress" data-pri-crawl="1" data-total="' . (int) $p['total'] . '" data-done="' . (int) $p['done'] . '"><div class="pri-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="' . (int) max( 1, $p['total'] ) . '" aria-valuenow="' . (int) $p['done'] . '" aria-label="' . esc_attr__( 'Site audit progress', 'publishrank' ) . '"><span style="width:' . esc_attr( (string) ( $p['total'] ? round( $p['done'] / $p['total'] * 100 ) : 0 ) ) . '%"></span></div><p class="pri-progress__text" role="status" aria-live="polite">' . esc_html( sprintf( /* translators: 1: done, 2: total */ __( 'Checked %1$d of %2$d addresses…', 'publishrank' ), $p['done'], $p['total'] ) ) . '</p></div>';
			if ( $can ) {
				echo self::form( 'crawl', array( 'do' => 'cancel' ), self::btn( __( 'Stop the audit', 'publishrank' ) ), '', __( 'Stop the running audit? Results so far are discarded.', 'publishrank' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		} elseif ( $can ) {
			echo '<div class="pri-row">' . self::form( 'crawl', array( 'do' => 'full' ), self::btn( __( 'Start a full audit', 'publishrank' ), true, false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( Crawler::latest_finished() ) {
				echo self::form( 'crawl', array( 'do' => 'incremental' ), self::btn( __( 'Re-check problems and changed pages only', 'publishrank' ), false, false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div>';
		} else {
			echo '<p class="description">' . esc_html__( 'Your role can view audit results but cannot start an audit.', 'publishrank' ) . '</p>';
		}
		Suite::card_close();

		$last = Crawler::latest_finished();
		if ( ! $last ) {
			if ( ! $active ) {
				self::empty_state( 'fa-spider', __( 'No audit has finished yet', 'publishrank' ), __( 'Start a full audit above. Results appear here and its issues are added to the Issues tab.', 'publishrank' ) );
			}
			return;
		}
		$s = $last['summary'];
		echo '<div class="prx-grid prx-grid--4">';
		Suite::kpi( __( 'Addresses checked', 'publishrank' ), number_format_i18n( $s['urls'] ), Suite::ago( $last['finished'] ) );
		Suite::kpi( __( 'Loaded normally', 'publishrank' ), number_format_i18n( $s['ok'] ) );
		Suite::kpi( __( 'Confirmed errors', 'publishrank' ), number_format_i18n( $s['errors'] ), __( '4xx responses', 'publishrank' ), $s['errors'] > 0 );
		Suite::kpi( __( 'Could not be checked', 'publishrank' ), number_format_i18n( $s['inaccessible'] ), __( 'Time-outs, login or server errors', 'publishrank' ) );
		echo '</div>';

		Suite::card_open( __( 'Audit history', 'publishrank' ), 'fa-clock-rotate-left', __( 'Compare runs to see whether the site is getting cleaner.', 'publishrank' ) );
		echo '<div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Finished', 'publishrank' ) . '</th><th>' . esc_html__( 'Type', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Addresses', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Errors', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Redirects', 'publishrank' ) . '</th><th class="prx-num">' . esc_html__( 'Issues found', 'publishrank' ) . '</th><th>' . esc_html__( 'Against the run before', 'publishrank' ) . '</th></tr></thead><tbody>';
		$done = array_values( array_filter( $runs, static function ( $r ) { return 'done' === $r['state']; } ) );
		foreach ( $done as $i => $r ) {
			$before = isset( $done[ $i + 1 ] ) && $done[ $i + 1 ]['mode'] === $r['mode'] ? $done[ $i + 1 ] : null;
			echo '<tr><td>' . esc_html( date_i18n( 'j M Y H:i', $r['finished'] + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) ) . '</td><td>' . esc_html( 'incremental' === $r['mode'] ? __( 'Re-check', 'publishrank' ) : __( 'Full', 'publishrank' ) ) . '</td><td class="prx-num">' . (int) $r['summary']['urls'] . '</td><td class="prx-num">' . (int) $r['summary']['errors'] . '</td><td class="prx-num">' . (int) $r['summary']['redirects'] . '</td><td class="prx-num">' . (int) $r['summary']['issues'] . '</td><td>' . ( $before ? self::delta( (float) ( $r['summary']['issues'] - $before['summary']['issues'] ), true, ' ' . __( 'issues', 'publishrank' ) ) : '—' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table></div>';
		Suite::card_close();

		$filter = sanitize_key( Page::arg( 'show' ) );
		$paged  = max( 1, (int) Page::arg( 'paged', 1 ) );
		$data   = Crawler::rows( (int) $last['id'], $paged, 50, $filter );
		Suite::card_open( __( 'Addresses in the latest audit', 'publishrank' ), 'fa-list' );
		echo '<div class="pri-card-actions">' . self::form( 'export', array( 'what' => 'audit', 'run' => (int) $last['id'] ), self::btn( __( 'Export as CSV', 'publishrank' ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p class="pri-chips">';
		foreach ( array( '' => __( 'All', 'publishrank' ), 'errors' => __( 'Errors and unreachable', 'publishrank' ), 'redirects' => __( 'Redirects', 'publishrank' ), 'ok' => __( 'Loaded normally', 'publishrank' ) ) as $k => $label ) {
			echo '<a class="pri-chip' . ( $filter === $k ? ' is-current' : '' ) . '" href="' . esc_url( Page::url( 'audit', '' !== $k ? array( 'show' => $k ) : array() ) ) . '">' . esc_html( $label ) . '</a> ';
		}
		echo '</p><div class="prx-table-wrap"><table class="prx-table"><thead><tr><th>' . esc_html__( 'Address', 'publishrank' ) . '</th><th>' . esc_html__( 'Result', 'publishrank' ) . '</th><th>' . esc_html__( 'Title', 'publishrank' ) . '</th><th>' . esc_html__( 'Indexing', 'publishrank' ) . '</th><th>' . esc_html__( 'Found through', 'publishrank' ) . '</th></tr></thead><tbody>';
		foreach ( $data['rows'] as $r ) {
			$d    = $r['data'];
			$code = (int) $r['status'];
			$hops = isset( $d['chain'] ) ? count( $d['chain'] ) : 0;
			if ( 200 === $code && ! $hops ) {
				$res = Suite::badge( '200', 'ok' );
			} elseif ( $hops ) {
				$res = Suite::badge( sprintf( /* translators: %d: hops */ _n( '%d redirect', '%d redirects', $hops, 'publishrank' ), $hops ), $hops > 1 || ! empty( $d['loop'] ) ? 'warn' : '' ) . ( ! empty( $d['loop'] ) ? ' ' . Suite::badge( __( 'Loop', 'publishrank' ), 'bad' ) : '' ) . '<div class="pri-sub">→ ' . esc_html( self::short_url( isset( $d['final'] ) ? $d['final'] : '' ) ) . '</div>';
			} elseif ( $code >= 400 && $code < 500 && ! in_array( $code, array( 401, 403, 429 ), true ) ) {
				$res = Suite::badge( (string) $code, 'bad' );
			} else {
				$res = Suite::badge( __( 'Not checked', 'publishrank' ) ) . '<div class="pri-sub">' . esc_html( ! empty( $d['error'] ) ? $d['error'] : (string) $code ) . '</div>';
			}
			echo '<tr><td>' . self::page_link( $r['url'] ) . '</td><td>' . $res . '</td><td>' . esc_html( isset( $d['title'] ) ? Text::cut( $d['title'], 60 ) : '' ) . '</td><td>' . ( isset( $d['noindex'] ) ? ( $d['noindex'] ? Suite::badge( 'noindex', 'warn' ) : esc_html__( 'Indexable', 'publishrank' ) ) : '' ) . '</td><td>' . ( 'sitemap' === $r['found_on'] ? esc_html__( 'Published content list', 'publishrank' ) : ( 'seed' === $r['found_on'] ? esc_html__( 'Start page', 'publishrank' ) : ( 'previous' === $r['found_on'] ? esc_html__( 'Problem in the last audit', 'publishrank' ) : esc_html( self::short_url( $r['found_on'] ) ) ) ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table></div>';
		Suite::pagination( $data['total'], 50, $paged );
		Suite::card_close();
	}

	/* ------------------------------------------------------------------ issues */

	public static function issues() {
		$can    = Capabilities::can( 'bulk_edit' );
		$counts = Issues::counts();
		$f      = array( 'status' => sanitize_key( Page::arg( 'status', 'open' ) ), 'severity' => sanitize_key( Page::arg( 'severity' ) ), 'area' => sanitize_key( Page::arg( 'area' ) ), 'type' => sanitize_key( Page::arg( 'type' ) ), 'search' => Page::arg( 's' ) );
		$paged  = max( 1, (int) Page::arg( 'paged', 1 ) );
		$open   = absint( Page::arg( 'open' ) );
		$data   = Issues::query( array_merge( $f, array( 'paged' => $paged, 'per_page' => 25 ) ) );
		Suite::card_open( __( 'Issue Resolution Centre', 'publishrank' ), 'fa-clipboard-check', __( 'Every problem found by the site audit, the quick checks and your search data, listed once. Open an issue for the evidence, the explanation and what to do.', 'publishrank' ) );
		echo '<div class="pri-card-actions">' . self::form( 'export', array( 'what' => 'issues', 'status' => $f['status'], 'severity' => $f['severity'], 'area' => $f['area'] ), self::btn( __( 'Export as CSV', 'publishrank' ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p class="pri-chips">';
		$chips = array(
			array( array( 'status' => 'open' ), __( 'All open', 'publishrank' ), $counts['open'], 'open' === $f['status'] && '' === $f['severity'] ),
			array( array( 'status' => 'open', 'severity' => 'critical' ), __( 'Critical', 'publishrank' ), $counts['critical'], 'critical' === $f['severity'] ),
			array( array( 'status' => 'open', 'severity' => 'warning' ), __( 'Warning', 'publishrank' ), $counts['warning'], 'warning' === $f['severity'] ),
			array( array( 'status' => 'open', 'severity' => 'info' ), __( 'Informational', 'publishrank' ), $counts['info'], 'info' === $f['severity'] ),
			array( array( 'status' => 'resolved' ), __( 'Resolved', 'publishrank' ), $counts['resolved'], 'resolved' === $f['status'] ),
			array( array( 'status' => 'ignored' ), __( 'Ignored', 'publishrank' ), $counts['ignored'], 'ignored' === $f['status'] ),
		);
		foreach ( $chips as $c ) {
			echo '<a class="pri-chip' . ( $c[3] ? ' is-current' : '' ) . '" href="' . esc_url( Page::url( 'issues', array_merge( $c[0], '' !== $f['area'] ? array( 'area' => $f['area'] ) : array() ) ) ) . '"' . ( $c[3] ? ' aria-current="true"' : '' ) . '>' . esc_html( $c[1] ) . ' <span class="prx-count">' . (int) $c[2] . '</span></a> ';
		}
		echo '</p><form method="get" class="pri-filters"><input type="hidden" name="page" value="' . esc_attr( Page::SLUG ) . '" /><input type="hidden" name="tab" value="issues" /><input type="hidden" name="status" value="' . esc_attr( $f['status'] ) . '" /><input type="hidden" name="severity" value="' . esc_attr( $f['severity'] ) . '" /><label><span>' . esc_html__( 'Area', 'publishrank' ) . '</span><select name="area"><option value="">' . esc_html__( 'All areas', 'publishrank' ) . '</option>';
		foreach ( array( 'technical' => __( 'Technical', 'publishrank' ), 'content' => __( 'Content', 'publishrank' ), 'media' => __( 'Media', 'publishrank' ), 'links' => __( 'Links', 'publishrank' ), 'search' => __( 'Search performance', 'publishrank' ) ) as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['area'], $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select></label><label><span>' . esc_html__( 'Address contains', 'publishrank' ) . '</span><input type="search" name="s" value="' . esc_attr( $f['search'] ) . '" /></label><button type="submit" class="prx-btn prx-btn--sm prx-btn--primary">' . esc_html__( 'Filter', 'publishrank' ) . '</button></form>';

		if ( ! $data['rows'] ) {
			$none = 0 === $counts['open'] + $counts['resolved'] + $counts['ignored'];
			self::empty_state( $none ? 'fa-clipboard-list' : 'fa-circle-check', $none ? __( 'No checks have run yet', 'publishrank' ) : __( 'No issues match this filter', 'publishrank' ), $none ? __( 'Run a site audit or the quick checks from the Action queue tab.', 'publishrank' ) : __( 'Choose another filter above.', 'publishrank' ), $none ? '<a class="prx-btn prx-btn--primary" href="' . esc_url( Page::url( 'actions' ) ) . '">' . esc_html__( 'Go to the Action queue', 'publishrank' ) . '</a>' : '' );
			Suite::card_close();
			return;
		}
		if ( $can ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="pri-bulk"><input type="hidden" name="action" value="publishrank_intel_issue" />' . wp_nonce_field( 'publishrank_intel_issue', '_wpnonce', true, false ) . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<ul class="pri-issues">';
		foreach ( $data['rows'] as $issue ) {
			$conf = array( 'confirmed' => __( 'Confirmed', 'publishrank' ), 'inferred' => __( 'Recommendation', 'publishrank' ), 'inaccessible' => __( 'Could not be checked', 'publishrank' ) );
			echo '<li class="pri-issue is-' . esc_attr( $issue['severity'] ) . '"><details' . ( $open === (int) $issue['id'] ? ' open' : '' ) . '><summary>';
			if ( $can ) {
				echo '<input type="checkbox" form="pri-bulk" name="ids[]" value="' . (int) $issue['id'] . '" aria-label="' . esc_attr( sprintf( /* translators: %s: issue */ __( 'Select: %s', 'publishrank' ), $issue['meta']['label'] ) ) . '" /> ';
			}
			echo '<span class="pri-sev is-' . esc_attr( $issue['severity'] ) . '">' . esc_html( self::severity_label( $issue['severity'] ) ) . '</span> <strong>' . esc_html( $issue['meta']['label'] ) . '</strong> <span class="pri-conf">' . esc_html( isset( $conf[ $issue['confidence'] ] ) ? $conf[ $issue['confidence'] ] : $issue['confidence'] ) . '</span><span class="pri-issue__url">' . esc_html( self::short_url( $issue['url'] ) ) . '</span></summary><div class="pri-issue__body">';
			echo '<dl class="prx-dl"><dt>' . esc_html__( 'Affected address', 'publishrank' ) . '</dt><dd>' . ( '' !== $issue['url'] ? '<a href="' . esc_url( $issue['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $issue['url'] ) . '</a>' : '—' ) . '</dd>';
			echo '<dt>' . esc_html__( 'Evidence', 'publishrank' ) . '</dt><dd>' . esc_html( self::evidence_line( $issue ) ) . self::evidence_extra( $issue ) . '</dd>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<dt>' . esc_html__( 'What it means', 'publishrank' ) . '</dt><dd>' . esc_html( $issue['meta']['explain'] ) . '</dd><dt>' . esc_html__( 'Recommended correction', 'publishrank' ) . '</dt><dd>' . esc_html( $issue['meta']['fix'] ) . '</dd>';
			echo '<dt>' . esc_html__( 'Automatic fix', 'publishrank' ) . '</dt><dd>';
			if ( 'open' === $issue['status'] && 'flatten_redirect' === $issue['meta']['auto'] && $can ) {
				echo self::form( 'fix', array( 'id' => (int) $issue['id'] ), self::btn( __( 'Point the rule at the final address', 'publishrank' ), true ), '', __( 'Change this redirect rule so it points straight to the final address? You can undo it from Redirects → History.', 'publishrank' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} elseif ( 'open' === $issue['status'] && 'suggest_alt' === $issue['meta']['auto'] && $can ) {
				$sug = isset( $issue['evidence']['suggestion'] ) ? (string) $issue['evidence']['suggestion'] : '';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="pri-alt-form"><input type="hidden" name="action" value="publishrank_intel_alt" />' . wp_nonce_field( 'publishrank_intel_alt', '_wpnonce', true, false ) . '<input type="hidden" name="id" value="' . (int) $issue['id'] . '" />' . wp_get_attachment_image( (int) $issue['object_id'], 'thumbnail', false, array( 'class' => 'pri-thumb', 'alt' => '' ) ) . '<label for="pri-alt-' . (int) $issue['id'] . '">' . esc_html( '' !== $sug ? __( 'Suggested from the caption or title you already wrote — edit before approving:', 'publishrank' ) : __( 'No caption or descriptive title exists to suggest from. Write the alt text:', 'publishrank' ) ) . '</label><input class="prx-input" type="text" id="pri-alt-' . (int) $issue['id'] . '" name="alt" maxlength="200" value="' . esc_attr( $sug ) . '" />' . self::btn( __( 'Approve and save', 'publishrank' ), true ) . '</form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				esc_html_e( 'None for this type of issue: it needs an editorial or technical decision.', 'publishrank' );
			}
			echo '</dd><dt>' . esc_html__( 'Review status', 'publishrank' ) . '</dt><dd>' . esc_html( ucfirst( $issue['status'] ) ) . ' · ' . esc_html( sprintf( /* translators: 1: first seen, 2: last seen */ __( 'first seen %1$s, last seen %2$s', 'publishrank' ), Suite::ago( $issue['first_seen'] ), Suite::ago( $issue['last_seen'] ) ) ) . '</dd>';
			echo '<dt>' . esc_html__( 'History', 'publishrank' ) . '</dt><dd><ul class="pri-history">';
			foreach ( array_reverse( $issue['history'] ) as $h ) {
				$u = ! empty( $h['u'] ) ? get_userdata( (int) $h['u'] ) : null;
				echo '<li>' . esc_html( date_i18n( 'j M Y H:i', (int) $h['t'] + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) ) . ' — ' . esc_html( $h['a'] ) . ( $u ? ' (' . esc_html( $u->display_name ) . ')' : '' ) . ( ! empty( $h['n'] ) ? ': ' . esc_html( $h['n'] ) : '' ) . '</li>';
			}
			echo '</ul></dd></dl><div class="pri-row">' . self::workflow_link( $issue ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( $can ) {
				foreach ( 'open' === $issue['status'] ? array( 'resolved' => __( 'Mark resolved', 'publishrank' ), 'ignored' => __( 'Ignore', 'publishrank' ) ) : array( 'open' => __( 'Reopen', 'publishrank' ) ) as $st => $label ) {
					echo self::form( 'issue', array( 'id' => (int) $issue['id'], 'status' => $st ), self::btn( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
			echo '</div></div></details></li>';
		}
		echo '</ul>';
		if ( $can ) {
			echo '<div class="pri-row pri-bulk"><label for="pri-bulk-status">' . esc_html__( 'With selected:', 'publishrank' ) . '</label> <select id="pri-bulk-status" name="status" form="pri-bulk">';
			foreach ( 'open' === $f['status'] ? array( 'resolved' => __( 'Mark resolved', 'publishrank' ), 'ignored' => __( 'Ignore', 'publishrank' ) ) : array( 'open' => __( 'Reopen', 'publishrank' ) ) as $st => $label ) {
				echo '<option value="' . esc_attr( $st ) . '">' . esc_html( $label ) . '</option>';
			}
			echo '</select> <button type="submit" form="pri-bulk" class="prx-btn prx-btn--sm">' . esc_html__( 'Apply', 'publishrank' ) . '</button></div>';
		}
		Suite::pagination( $data['total'], 25, $paged );
		Suite::card_close();
	}

	private static function evidence_extra( array $issue ) {
		$e   = $issue['evidence'];
		$out = '';
		foreach ( array( 'linked_from' => __( 'Linked from:', 'publishrank' ), 'shared_with' => __( 'Also on:', 'publishrank' ), 'pages' => __( 'Pages:', 'publishrank' ) ) as $key => $label ) {
			if ( ! empty( $e[ $key ] ) && is_array( $e[ $key ] ) ) {
				$out .= '<div class="pri-sub">' . esc_html( $label ) . ' ';
				foreach ( array_slice( $e[ $key ], 0, 5 ) as $u ) {
					$out .= self::page_link( (string) $u ) . ' ';
				}
				$out .= '</div>';
			}
		}
		if ( ! empty( $e['chain'] ) && is_array( $e['chain'] ) ) {
			$steps = array();
			foreach ( $e['chain'] as $hop ) {
				$steps[] = is_array( $hop ) ? self::short_url( $hop['from'] ) . ' → ' . self::short_url( $hop['to'] ) . ' (' . (int) $hop['status'] . ')' : (string) $hop;
			}
			$out .= '<div class="pri-sub">' . esc_html( implode( is_array( $e['chain'][0] ) ? ' ; ' : ' → ', $steps ) ) . '</div>';
		}
		return $out;
	}

	/* ------------------------------------------------------------------ settings */

	public static function settings() {
		$s = Store::settings();
		if ( ! Capabilities::can( 'manage_settings' ) ) {
			echo '<div class="prx-callout prx-callout--warn"><span class="fa-solid fa-lock" aria-hidden="true"></span><p>' . esc_html__( 'You can see these settings, but only users with the “Manage general settings” permission can change them.', 'publishrank' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="publishrank_intel_settings" />' . wp_nonce_field( 'publishrank_intel_settings', '_wpnonce', true, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label for="pri-set-search" class="screen-reader-text">' . esc_html__( 'Search settings', 'publishrank' ) . '</label><input type="search" class="prx-input" id="pri-set-search" placeholder="' . esc_attr__( 'Search these settings…', 'publishrank' ) . '" data-pri-filter=".pri-settings" data-pri-item=".prx-field" /></p><div class="pri-settings prx-stack">';
		Suite::card_open( __( 'Search data', 'publishrank' ), 'fa-magnifying-glass' );
		Suite::field( 'textarea', 'intel[brand_terms]', $s['brand_terms'], __( 'Brand names', 'publishrank' ), __( 'One per line. Searches containing one of these (or your site name) count as branded.', 'publishrank' ), array( 'rows' => 3 ) );
		Suite::field( 'select', 'intel[gsc_days]', $s['gsc_days'], __( 'Length of each comparison period', 'publishrank' ), __( 'Periods of the same length are compared with each other.', 'publishrank' ), array(), array( 7 => __( '7 days', 'publishrank' ), 28 => __( '28 days', 'publishrank' ), 90 => __( '90 days', 'publishrank' ) ) );
		Suite::field( 'number', 'intel[gsc_row_limit]', $s['gsc_row_limit'], __( 'Rows to fetch per period', 'publishrank' ), __( '500–25,000. More rows cover more long-tail queries and take longer to fetch.', 'publishrank' ), array( 'min' => 500, 'max' => 25000 ) );
		Suite::card_close();
		Suite::card_open( __( 'Content decay thresholds', 'publishrank' ), 'fa-arrow-trend-down' );
		Suite::field( 'number', 'intel[decay_min_impr]', $s['decay_min_impr'], __( 'Minimum impressions in the earlier period', 'publishrank' ), __( 'Pages below this are not judged: small numbers change by chance.', 'publishrank' ), array( 'min' => 20 ) );
		Suite::field( 'number', 'intel[decay_drop_pct]', $s['decay_drop_pct'], __( 'Decline that counts (percent)', 'publishrank' ), __( 'Loss of clicks, impressions, CTR or queries needed to list a page.', 'publishrank' ), array( 'min' => 5, 'max' => 90 ) );
		Suite::field( 'number', 'intel[decay_position]', $s['decay_position'], __( 'Positions lost that count', 'publishrank' ), '', array( 'min' => 1, 'max' => 20 ) );
		Suite::field( 'number', 'intel[decay_stale_months]', $s['decay_stale_months'], __( 'Review articles not updated for (months)', 'publishrank' ), '', array( 'min' => 3, 'max' => 120 ) );
		Suite::card_close();
		Suite::card_open( __( 'Site audit limits', 'publishrank' ), 'fa-spider' );
		Suite::field( 'number', 'intel[crawl_max_urls]', $s['crawl_max_urls'], __( 'Maximum addresses per audit', 'publishrank' ), __( '10–2,000.', 'publishrank' ), array( 'min' => 10, 'max' => 2000 ) );
		Suite::field( 'number', 'intel[crawl_max_depth]', $s['crawl_max_depth'], __( 'Link depth from the homepage', 'publishrank' ), __( '0 checks only the known published pages and the homepage.', 'publishrank' ), array( 'min' => 0, 'max' => 6 ) );
		Suite::field( 'textarea', 'intel[crawl_exclude]', $s['crawl_exclude'], __( 'Never check addresses containing', 'publishrank' ), __( 'One piece of text per line.', 'publishrank' ), array( 'rows' => 6 ) );
		Suite::field( 'select', 'intel[crawl_schedule]', $s['crawl_schedule'], __( 'Automatic re-check', 'publishrank' ), __( 'Scheduled runs re-check problem addresses and changed pages only.', 'publishrank' ), array(), array( 'off' => __( 'Off', 'publishrank' ), 'weekly' => __( 'Every week', 'publishrank' ), 'monthly' => __( 'Every month', 'publishrank' ) ) );
		Suite::card_close();
		echo '</div><p class="pri-nomatch" hidden>' . esc_html__( 'No setting matches your search.', 'publishrank' ) . '</p>';
		if ( Capabilities::can( 'manage_settings' ) ) {
			echo '<p><button type="submit" class="prx-btn prx-btn--primary">' . esc_html__( 'Save settings', 'publishrank' ) . '</button></p>';
		}
		echo '</form>';
	}
}
