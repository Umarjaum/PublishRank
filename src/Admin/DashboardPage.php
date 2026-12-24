<?php
/**
 * PublishRank administrator dashboard.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Admin;

defined( 'ABSPATH' ) || exit;

use PublishRankSEO\Compatibility\ConflictDetector;
use PublishRankSEO\Core\Branding;
use PublishRankSEO\Core\OutputRegistry;
use PublishRankSEO\Sitemap\SitemapUrls;
use PublishRankSEO\Redirect\RedirectStore;

final class DashboardPage {
	/** @var OutputRegistry */
	private $registry;

	public function __construct( OutputRegistry $registry ) {
		$this->registry = $registry;
	}

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 9 );
		add_action( 'admin_menu', array( $this, 'organize_submenu' ), 100 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_dashboard_css' ), 1100 );
		// Keep every registered destination in WordPress's submenu registry. The
		// dashboard cards link directly to these pages and WordPress uses that
		// registry when authorizing admin.php?page=... requests.
	}

	/**
	 * Legacy compatibility shim. Older releases removed valid submenu pages,
	 * which caused the generic WordPress "not allowed" screen for administrators.
	 */
	public function shorten_submenu() {
		return;
	}

	/**
	 * Dashboard-only layout layer (compact feature/tool cards, balanced stat row,
	 * stacked health table on phones). Loads after every shared stylesheet.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_dashboard_css( $hook ) {
		if ( 'toplevel_page_' . Branding::MENU_SLUG !== $hook ) {
			return;
		}
		$deps = array();
		foreach ( array( 'publishrank-responsive', 'publishrank-modules', 'publishrank-shell', 'publishrank-seo-website', 'publishrank-design-system' ) as $handle ) {
			if ( wp_style_is( $handle, 'registered' ) || wp_style_is( $handle, 'enqueued' ) ) {
				$deps[] = $handle;
			}
		}
		$file = PUBLISHRANK_SEO_PATH . 'assets/css/dashboard.css';
		wp_enqueue_style( 'publishrank-dashboard', Branding::asset_url( 'css/dashboard.css' ), $deps, Branding::version() . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' ) );
	}

	/** Top-level menu with the PublishRank icon, plus the Dashboard entry. */
	public function menu() {
		add_menu_page(
			__( 'PublishRank', 'publishrank' ),
			__( 'PublishRank', 'publishrank' ),
			'publishrank_view_reports',
			Branding::MENU_SLUG,
			array( $this, 'render' ),
			Branding::logo_url(),
			58
		);
		add_submenu_page( Branding::MENU_SLUG, __( 'Dashboard', 'publishrank' ), __( 'Dashboard', 'publishrank' ), 'publishrank_view_reports', Branding::MENU_SLUG, array( $this, 'render' ) );
	}

	/**
	 * Order the existing screens into task-based groups and add deep links to
	 * useful sections of the existing Settings screen. No page callbacks,
	 * capabilities, or top-level menus are duplicated here.
	 */
	public function organize_submenu() {
		global $submenu;

		$parent = Branding::MENU_SLUG;
		if ( empty( $submenu[ $parent ] ) || ! is_array( $submenu[ $parent ] ) ) {
			return;
		}

		$registered = array();
		foreach ( $submenu[ $parent ] as $item ) {
			if ( ! is_array( $item ) || count( $item ) < 3 ) {
				continue;
			}
			$slug = (string) $item[2];
			if ( ! isset( $registered[ $slug ] ) ) {
				$registered[ $slug ] = $item;
			}
		}

		$groups = array(
			array(
				'label' => '',
				// Visible sidebar order follows the working day: overview, what to do, write, measure, then configure and help.
				'items' => array( Branding::MENU_SLUG, 'publishrank-action-centre', 'uj-newsroom', 'publishrank-analytics', 'publishrank-modules', 'publishrank', 'publishrank-onboarding', 'publishrank-documentation' ),
			),
			array(
				'label' => __( 'Content & publishing', 'publishrank' ),
				'items' => array( 'publishrank-seo-score', 'publishrank-author-expertise', 'publishrank-publisher-toolkit', 'publishrank-image-optimizer', 'publishrank-seo-internal-links', 'publishrank-link-intelligence', 'publishrank-local-seo' ),
			),
			array(
				'label' => __( 'Newsroom', 'publishrank' ),
				'items' => array( 'uj-newsroom', 'uj-newsroom-board', 'uj-newsroom-calendar', 'uj-newsroom-activity', 'uj-newsroom-notifications', 'uj-newsroom-settings', 'uj-newsroom-roles' ),
			),
			array(
				'label' => __( 'Search & discovery', 'publishrank' ),
				'items' => array( 'publishrank-search-console', 'publishrank-sitemap-health', 'publishrank-indexnow', 'publishrank-baidu', 'publishrank-google-preferred-sources', 'publishrank-verification', 'publishrank-schema', 'publishrank-breadcrumbs', 'publishrank-site-navigation', 'publishrank-feeds', 'publishrank-mastodon', 'publishrank-seo-robots', 'publishrank-crawl-optimization', 'publishrank-llms-txt' ),
			),
			array(
				'label' => __( 'Measure & maintain', 'publishrank' ),
				'items' => array( 'publishrank-insights', 'publishrank-seo-redirects', 'publishrank-seo-404', 'publishrank-traffic-guard', 'publishrank-seo-config-history', 'publishrank-seo-diagnostics' ),
			),
			array(
				'label' => __( 'Settings & support', 'publishrank' ),
				'items' => array(
					'publishrank',
					array( __( 'Titles & Meta', 'publishrank' ), 'publishrank_view_reports', 'admin.php?page=publishrank#pr-settings-titles', __( 'PublishRank Title Settings', 'publishrank' ) ),
					array( __( 'Import / Export', 'publishrank' ), 'publishrank_view_reports', 'admin.php?page=publishrank#pr-settings-portability', __( 'PublishRank Settings Portability', 'publishrank' ) ),
					'publishrank-documentation',
				),
			),
		);

		$essential = apply_filters( 'publishrank_seo_sidebar_essential_pages', array( Branding::MENU_SLUG, 'publishrank-action-centre', 'publishrank-modules', 'publishrank-onboarding', 'publishrank-analytics', 'uj-newsroom', 'publishrank', 'publishrank-documentation' ) );
		$ordered   = array();
		foreach ( $groups as $group ) {
			$items = array();
			foreach ( $group['items'] as $entry ) {
				if ( is_array( $entry ) ) {
					$items[] = $entry;
					continue;
				}
				if ( isset( $registered[ $entry ] ) ) {
					$items[] = $registered[ $entry ];
					unset( $registered[ $entry ] );
				}
			}
			if ( empty( $items ) ) {
				continue;
			}
			// Keep the sidebar short: only essential destinations stay visible. Every other registered
			// screen remains registered (so direct links and dashboard cards authorize correctly) and is
			// reached from the Dashboard tool cards.
			foreach ( $items as $item ) {
				if ( ! in_array( (string) $item[2], $essential, true ) ) {
					$item[4] = trim( ( isset( $item[4] ) ? $item[4] . ' ' : '' ) . 'pr-submenu-hidden' );
				}
				$ordered[] = $item;
			}
		}

		// Screens outside the task groups (and screens added by extensions) sit in one "More tools"
		// group that starts folded, so the sidebar stays short. admin-menu.js opens it on demand and
		// keeps it open while one of its screens is the current one.
		if ( ! empty( $registered ) ) {
			$first = true;
			foreach ( $registered as $item ) {
				$item[4] = trim( ( isset( $item[4] ) ? $item[4] . ' ' : '' ) . 'pr-submenu-more' );
				if ( $first ) {
					$item[0]  = '<span class="pr-submenu-group" aria-hidden="true">' . esc_html__( 'More tools', 'publishrank' ) . '</span><span class="pr-submenu-item-label">' . $item[0] . '</span>';
					$item[4] .= ' pr-submenu-group-start';
					$first    = false;
				}
				$ordered[] = $item;
			}
		}

		// Keep every registered destination in WordPress's submenu registry.
		// Dashboard cards and toolbar links use direct admin.php?page=... URLs;
		// removing those entries makes WordPress reject the request with its
		// generic "Sorry, you are not allowed to access this page" screen,
		// including for administrators who have the required capability.
		$submenu[ $parent ] = $ordered;
	}

	public function render() {
		if ( ! \PublishRankSEO\Core\Capabilities::can( 'view_reports' ) ) {
			return;
		}
		$checks = $this->checks();
		$passed = count(
			array_filter(
				$checks,
				static function ( $check ) {
					return 'PASS' === $check['status'];
				}
			)
		);
		$total  = count( $checks );
		$score  = $total ? (int) round( ( $passed / $total ) * 100 ) : 0;
		$blockers = count(
			array_filter(
				$checks,
				static function ( $check ) {
					return 'search_visibility' === $check['id'] && 'WARNING' === $check['status'];
				}
			)
		);
		$recommendations = max( 0, $total - $passed - $blockers );
		$blocker_summary = sprintf( _n( '%d blocking issue', '%d blocking issues', $blockers, 'publishrank' ), $blockers );
		$recommendation_summary = sprintf( _n( '%d recommendation', '%d recommendations', $recommendations, 'publishrank' ), $recommendations );
		// 404 Monitor v2 moved its log into \PublishRankSEO\Monitor\NotFoundStore; the old
		// NotFoundPage::entries() call was removed in 2.23.0 and crashed this screen.
		$nf_summary = class_exists( '\PublishRankSEO\Monitor\NotFoundStore' ) ? \PublishRankSEO\Monitor\NotFoundStore::summary( 30 ) : array( 'hits' => 0 );
		$hits       = (int) ( isset( $nf_summary['hits'] ) ? $nf_summary['hits'] : 0 );
		$counts       = wp_count_posts( 'post' );
		$published    = $counts && isset( $counts->publish ) ? (int) $counts->publish : 0;
			$indexnow = get_option( 'publishrank_indexnow_enabled', false ) ? __( 'On', 'publishrank' ) : __( 'Off', 'publishrank' );
			$urls     = array( SitemapUrls::index_url() => __( 'Sitemap index', 'publishrank' ) );
		if ( get_option( 'publishrank_seo_news_enabled', true ) ) {
				$urls[ SitemapUrls::shard_url( 'news', 1 ) ] = __( 'Google News sitemap', 'publishrank' );
		}

				echo '<div class="wrap">';
				AdminAssets::header( __( 'PublishRank', 'publishrank' ), __( 'Advanced Sitemap & SEO Plugin — built for news sites.', 'publishrank' ) );
				AdminAssets::render_flash();
		?>
					<section class="pr-hero" aria-labelledby="rhs-welcome-title">
						<div class="pr-hero__copy">
							<p class="pr-hero__eyebrow"><?php esc_html_e( 'Publisher-first SEO workspace', 'publishrank' ); ?></p>
							<h2 id="rhs-welcome-title"><?php esc_html_e( 'Every Story.', 'publishrank' ); ?> <span><?php esc_html_e( 'A Stronger Publishing Workflow.', 'publishrank' ); ?></span></h2>
							<p class="pr-hero__lead"><?php esc_html_e( 'PublishRank is a powerful WordPress SEO plugin built for news publishers, online newspapers and bloggers — to help your stories be found, understood and read by more people.', 'publishrank' ); ?></p>
							<div class="pr-hero__actions">
								<a class="pr-btn pr-btn--primary" href="<?php echo esc_url( Branding::page_url( 'publishrank-onboarding' ) ); ?>"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i><span><strong><?php esc_html_e( 'Setup Wizard', 'publishrank' ); ?></strong><small><?php esc_html_e( 'Free & Open Source', 'publishrank' ); ?></small></span></a>
								<a class="pr-btn pr-btn--ghost" href="#pr-dashboard-workspace-title"><i class="fa-solid fa-book-open" aria-hidden="true"></i><span><strong><?php esc_html_e( 'Explore Features', 'publishrank' ); ?></strong></span></a>
								<a class="pr-btn pr-btn--ghost" href="<?php echo esc_url( Branding::website_url() ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-globe" aria-hidden="true"></i><span><strong><?php esc_html_e( 'Official Website', 'publishrank' ); ?></strong></span></a>
							</div>
							<ul class="pr-hero__chips">
								<li><i class="fa-solid fa-circle-check" aria-hidden="true"></i><?php esc_html_e( 'News SEO', 'publishrank' ); ?></li>
								<li><i class="fa-solid fa-circle-check" aria-hidden="true"></i><?php esc_html_e( 'Structured Data', 'publishrank' ); ?></li>
								<li><i class="fa-solid fa-circle-check" aria-hidden="true"></i><?php esc_html_e( 'Advanced SEO Tools', 'publishrank' ); ?></li>
							</ul>
						</div>
						<div class="pr-hero__visual" aria-hidden="true">
							<div class="pr-mock">
								<div class="pr-mock__dots"><i></i><i></i><i></i></div>
								<div class="pr-mock__body">
									<div class="pr-mock__side"><i></i><i></i><i></i><i></i><i></i></div>
									<div class="pr-mock__main">
										<strong><?php esc_html_e( 'PublishRank Dashboard', 'publishrank' ); ?></strong>
										<div class="pr-mock__row">
											<div class="pr-mock__ring" style="--pr-score:<?php echo (int) $score; ?>"><span><?php echo esc_html( (string) $score ); ?><small>/100</small></span></div>
											<ul>
												<?php foreach ( array_slice( $checks, 0, 5 ) as $mock_check ) : ?>
													<li class="<?php echo 'PASS' === $mock_check['status'] ? 'is-pass' : 'is-warn'; ?>"><?php echo esc_html( $mock_check['label'] ); ?></li>
												<?php endforeach; ?>
											</ul>
										</div>
										<?php $pr_trend = self::publishing_trend( 14 ); ?>
										<svg class="pr-mock__chart" viewBox="0 0 300 80" preserveAspectRatio="none" focusable="false"><polyline points="<?php echo esc_attr( $pr_trend['points'] ); ?>" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" /></svg>
										<small class="pr-mock__caption"><?php /* translators: %d: number of articles. */ echo esc_html( sprintf( _n( '%d article published in the last 14 days', '%d articles published in the last 14 days', $pr_trend['total'], 'publishrank' ), $pr_trend['total'] ) ); ?></small>
									</div>
								</div>
							</div>
							<span class="pr-hero__badge"><i class="fa-solid fa-feather-pointed" aria-hidden="true"></i><?php esc_html_e( 'Built for Publishers', 'publishrank' ); ?></span>
						</div>
					</section>
					<ul class="pr-strip">
						<li><i class="fa-solid fa-chart-column" aria-hidden="true"></i><?php esc_html_e( 'Built-in SEO Tools', 'publishrank' ); ?></li>
						<li><i class="fa-solid fa-newspaper" aria-hidden="true"></i><?php esc_html_e( 'News Sitemap & Article SEO', 'publishrank' ); ?></li>
						<li><i class="fa-solid fa-share-nodes" aria-hidden="true"></i><?php esc_html_e( 'Structured Data & Schema', 'publishrank' ); ?></li>
						<li><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><?php esc_html_e( 'Discover Best Practices', 'publishrank' ); ?></li>
						<li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><?php esc_html_e( 'Lightweight & Fast', 'publishrank' ); ?></li>
						<li><i class="fa-solid fa-puzzle-piece" aria-hidden="true"></i><?php esc_html_e( 'Seamless WordPress Integration', 'publishrank' ); ?></li>
					</ul>
					<?php \PublishRankSEO\News\WhatsNew::dashboard_card(); ?>
					<?php ModulesPage::render_dashboard_section(); ?>
					<section class="pr-workflow" aria-labelledby="pr-workflow-title">
						<p class="pr-workflow__kicker"><?php esc_html_e( 'A practical workflow', 'publishrank' ); ?></p>
						<h2 id="pr-workflow-title"><?php esc_html_e( 'From publication setup to a healthier archive', 'publishrank' ); ?></h2>
						<p class="pr-workflow__lead"><?php esc_html_e( 'Put the essentials in a repeatable order: define your publication, review each story before it goes live, then maintain the technical paths readers and search engines rely on.', 'publishrank' ); ?></p>
						<div class="pr-workflow__grid">
							<article class="pr-step"><span class="pr-step__no">01</span><i class="fa-solid fa-newspaper" aria-hidden="true"></i><h3><?php esc_html_e( 'Set your publication foundation', 'publishrank' ); ?></h3><p><?php esc_html_e( 'Confirm the publication identity, author details, defaults and sitemap coverage before assigning SEO output to one plugin.', 'publishrank' ); ?></p><a href="<?php echo esc_url( Branding::page_url( 'publishrank-onboarding' ) ); ?>"><?php esc_html_e( 'Open the Setup Wizard', 'publishrank' ); ?> <span aria-hidden="true">→</span></a></article>
							<article class="pr-step"><span class="pr-step__no">02</span><i class="fa-solid fa-pen-nib" aria-hidden="true"></i><h3><?php esc_html_e( 'Review stories with context', 'publishrank' ); ?></h3><p><?php esc_html_e( 'Check the headline, summary, byline, dates, images, internal links and article schema against the story readers will see.', 'publishrank' ); ?></p><a href="<?php echo esc_url( Branding::page_url( 'publishrank-seo-score' ) ); ?>"><?php esc_html_e( 'Explore publishing features', 'publishrank' ); ?> <span aria-hidden="true">→</span></a></article>
							<article class="pr-step"><span class="pr-step__no">03</span><i class="fa-solid fa-gear" aria-hidden="true"></i><h3><?php esc_html_e( 'Maintain discovery over time', 'publishrank' ); ?></h3><p><?php esc_html_e( 'Watch sitemaps, redirects, broken URLs and diagnostics so the archive stays healthy as your site grows.', 'publishrank' ); ?></p><a href="<?php echo esc_url( Branding::page_url( 'publishrank-seo-diagnostics' ) ); ?>"><?php esc_html_e( 'Run diagnostics', 'publishrank' ); ?> <span aria-hidden="true">→</span></a></article>
						</div>
					</section>
				<section class="pr-workflow pr-dash-metrics" aria-labelledby="pr-dash-metrics-title">
					<p class="pr-workflow__kicker"><?php esc_html_e( 'At a glance', 'publishrank' ); ?></p>
					<h2 id="pr-dash-metrics-title"><?php esc_html_e( 'Your site today', 'publishrank' ); ?></h2>
					<p class="pr-workflow__lead"><?php esc_html_e( 'Checks, coverage and the addresses search engines use to find your stories.', 'publishrank' ); ?></p>
				<div class="rhs-grid pr-dash-stats">
			<div class="rhs-card rhs-score rhs-score--<?php echo esc_attr( $score >= 90 ? 'good' : ( $score >= 70 ? 'ok' : 'bad' ) ); ?>" style="--rhs-score:<?php echo (int) $score; ?>">
				<p class="rhs-label"><?php esc_html_e( 'Configuration checklist', 'publishrank' ); ?></p>
				<div class="pr-ring" style="--pr-score:<?php echo (int) $score; ?>"><span class="pr-ring__num"><?php echo esc_html( (string) $score ); ?><small>%</small></span></div>
				<h2><?php esc_html_e( 'Site checks', 'publishrank' ); ?></h2>
				<p><?php echo esc_html( sprintf( /* translators: 1: passing checks, 2: total checks, 3: blocking issues, 4: recommendations. */ __( '%1$d of %2$d checks pass; %3$s and %4$s. Every check is weighted equally; this is not a search-ranking score.', 'publishrank' ), $passed, $total, $blocker_summary, $recommendation_summary ) ); ?></p>
			</div>
			<div class="rhs-card">
				<p class="rhs-label"><?php esc_html_e( 'Published articles', 'publishrank' ); ?></p>
				<p class="rhs-stat"><?php echo esc_html( number_format_i18n( $published ) ); ?></p>
				<p><?php echo esc_html( sprintf( /* translators: %d: freshness window in hours. */ __( 'News sitemap window: %d hours', 'publishrank' ), (int) get_option( 'publishrank_seo_news_window', 48 ) ) ); ?></p>
			</div>
			<div class="rhs-card">
				<p class="rhs-label"><?php esc_html_e( 'Broken URLs (404)', 'publishrank' ); ?></p>
				<p class="rhs-stat"><?php echo esc_html( number_format_i18n( (int) ( isset( $nf_summary['paths'] ) ? $nf_summary['paths'] : 0 ) ) ); ?> <small><?php echo esc_html( sprintf( /* translators: %s: hit count. */ __( '%s hits', 'publishrank' ), number_format_i18n( $hits ) ) ); ?></small></p>
				<p><a href="<?php echo esc_url( Branding::page_url( NotFoundPage::SLUG ) ); ?>"><?php esc_html_e( 'Review and redirect', 'publishrank' ); ?></a></p>
			</div>
			<div class="rhs-card">
				<p class="rhs-label"><?php esc_html_e( 'Redirect rules', 'publishrank' ); ?></p>
				<p class="rhs-stat"><?php echo esc_html( number_format_i18n( count( RedirectStore::all() ) ) ); ?></p>
				<p><?php echo esc_html( sprintf( /* translators: %s: On or Off. */ __( 'IndexNow: %s', 'publishrank' ), $indexnow ) ); ?></p>
			</div>
		</div>
		<div class="rhs-grid pr-dash-pair">
			<div class="rhs-card pr-dash-sitemaps">
				<h2><?php esc_html_e( 'Sitemap URLs', 'publishrank' ); ?></h2>
				<?php foreach ( $urls as $url => $label ) : ?>
					<div class="rhs-url-row">
						<span><strong><?php echo esc_html( $label ); ?></strong><br /><code><?php echo esc_html( $url ); ?></code></span>
						<span><a class="button button-small" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open', 'publishrank' ); ?></a> <button type="button" class="button button-small rhs-copy" data-copy="<?php echo esc_attr( $url ); ?>"><?php esc_html_e( 'Copy', 'publishrank' ); ?></button></span>
					</div>
				<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Submit these in Google Search Console and Bing Webmaster Tools.', 'publishrank' ); ?></p>
				</div>
			<section class="rhs-card pr-dashboard-config-summary" aria-labelledby="pr-dashboard-config-summary-title">
				<h2 id="pr-dashboard-config-summary-title"><?php esc_html_e( 'Current configuration', 'publishrank' ); ?></h2>
				<div class="pr-dashboard-config-summary__grid">
					<div><span class="rhs-label"><?php esc_html_e( 'Publication', 'publishrank' ); ?></span><strong><?php echo esc_html( \PublishRankSEO\Core\PublicationProfile::publication_name() ?: __( 'Not configured', 'publishrank' ) ); ?></strong><p><?php echo esc_html( \PublishRankSEO\Core\PublicationProfile::publication_description() ?: __( 'No publisher description configured.', 'publishrank' ) ); ?></p></div>
					<div><span class="rhs-label"><?php esc_html_e( 'Homepage SEO title', 'publishrank' ); ?></span><strong><?php echo esc_html( OnboardingPage::homepage_title_preview() ); ?></strong><p><?php echo esc_html( sprintf( /* translators: %s: title separator. */ __( 'Separator: %s', 'publishrank' ), (string) get_option( 'publishrank_seo_title_separator', '|' ) ) ); ?></p></div>
				</div>
				<p><a class="button button-secondary" href="<?php echo esc_url( Branding::page_url( OnboardingPage::SLUG ) . '&edit=1&step=2' ); ?>"><?php esc_html_e( 'Review setup', 'publishrank' ); ?></a> <a class="button button-secondary" href="<?php echo esc_url( Branding::page_url( 'publishrank' ) . '#pr-settings-titles' ); ?>"><?php esc_html_e( 'Edit Titles & Meta', 'publishrank' ); ?></a></p>
			</section>
			</div>
				</section>
				<section class="pr-dashboard-workspace" aria-labelledby="pr-dashboard-workspace-title">
					<div class="pr-dashboard-workspace__heading"><div><p class="pr-dashboard-kicker"><?php esc_html_e( 'Publisher workspace', 'publishrank' ); ?></p><h2 id="pr-dashboard-workspace-title"><?php esc_html_e( 'Tools Showcase', 'publishrank' ); ?></h2><p><?php esc_html_e( 'Explore PublishRank tools from one dashboard. Search by name or description instead of opening a long submenu.', 'publishrank' ); ?></p></div></div>
					<div class="pr-tools-toolbar" role="search" aria-label="<?php esc_attr_e( 'Filter PublishRank tools', 'publishrank' ); ?>">
						<label class="screen-reader-text" for="pr-tools-search"><?php esc_html_e( 'Search tools', 'publishrank' ); ?></label>
						<span class="pr-modules-search pr-tools-search"><button type="button" class="pr-modules-search__btn" aria-label="<?php esc_attr_e( 'Search tools', 'publishrank' ); ?>"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button><input id="pr-tools-search" type="search" class="regular-text" placeholder="<?php esc_attr_e( 'Search tools…', 'publishrank' ); ?>" autocomplete="off" /><button type="button" class="pr-modules-search__clear" aria-label="<?php esc_attr_e( 'Clear search', 'publishrank' ); ?>" hidden><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></span>
						<label class="screen-reader-text" for="pr-tools-category"><?php esc_html_e( 'Filter by category', 'publishrank' ); ?></label>
						<select id="pr-tools-category"><option value="all"><?php esc_html_e( 'All categories', 'publishrank' ); ?></option><option value="discovery"><?php esc_html_e( 'Search & discovery', 'publishrank' ); ?></option><option value="publishing"><?php esc_html_e( 'Content & publishing', 'publishrank' ); ?></option><option value="operations"><?php esc_html_e( 'Measure & maintain', 'publishrank' ); ?></option><option value="setup"><?php esc_html_e( 'Settings & help', 'publishrank' ); ?></option></select>
						<button type="button" class="button" id="pr-tools-clear"><?php esc_html_e( 'Clear', 'publishrank' ); ?></button><span id="pr-tools-count" class="description" role="status" aria-live="polite" data-count-singular="<?php echo esc_attr__( 'Showing %1$d of %2$d tool', 'publishrank' ); ?>" data-count-plural="<?php echo esc_attr__( 'Showing %1$d of %2$d tools', 'publishrank' ); ?>"></span>
					</div>
					<p id="pr-tools-empty" class="pr-tools-empty" hidden><?php esc_html_e( 'No tools match those filters. Try a different search or clear the filters.', 'publishrank' ); ?></p>
						<?php
						$tool_groups = array(
							'discovery' => array(
								'title'       => __( 'Search & discovery', 'publishrank' ),
								'description' => __( 'Manage how search engines find, understand, and verify your publication.', 'publishrank' ),
								'cards'       => array(
									array( 'slug' => 'publishrank-schema', 'icon' => 'fa-diagram-project', 'tone' => 'sage', 'kicker' => __( 'Structured data', 'publishrank' ), 'title' => __( 'Schema studio', 'publishrank' ), 'description' => __( 'Configure publisher, article, and media structured data for your site.', 'publishrank' ), 'button' => __( 'Manage schema', 'publishrank' ) ),
									array( 'slug' => 'publishrank-sitemap-health', 'icon' => 'fa-sitemap', 'tone' => 'brass', 'kicker' => __( 'Technical SEO', 'publishrank' ), 'title' => __( 'Sitemap health', 'publishrank' ), 'description' => __( 'Check sitemap endpoints, article eligibility, and generation status.', 'publishrank' ), 'button' => __( 'Review sitemaps', 'publishrank' ) ),
									array( 'slug' => 'publishrank-indexnow', 'icon' => 'fa-bolt', 'tone' => 'sage', 'kicker' => __( 'Fast discovery', 'publishrank' ), 'title' => __( 'IndexNow', 'publishrank' ), 'description' => __( 'Configure supported search-engine notifications when content changes.', 'publishrank' ), 'button' => __( 'Configure IndexNow', 'publishrank' ) ),
									array( 'slug' => 'publishrank-search-console', 'icon' => 'fa-magnifying-glass-chart', 'tone' => 'plum', 'kicker' => __( 'Search visibility', 'publishrank' ), 'title' => __( 'Search Console', 'publishrank' ), 'description' => __( 'Review connected property status and available search performance data.', 'publishrank' ), 'button' => __( 'Open Search Console', 'publishrank' ) ),
									array( 'slug' => 'publishrank-baidu', 'icon' => 'fa-earth-asia', 'tone' => 'ink', 'kicker' => __( 'Search engines', 'publishrank' ), 'title' => __( 'Search engines', 'publishrank' ), 'description' => __( 'Review additional search-engine submission and discovery options.', 'publishrank' ), 'button' => __( 'View search engines', 'publishrank' ) ),
									array( 'slug' => 'publishrank-google-preferred-sources', 'icon' => 'fa-star', 'tone' => 'sage', 'kicker' => __( 'New · Google Search', 'publishrank' ), 'title' => __( 'Google Preferred Sources', 'publishrank' ), 'description' => __( 'Generate your Preferred Sources link and the code for Google’s “Add to preferred sources” button.', 'publishrank' ), 'button' => __( 'Open Preferred Sources', 'publishrank' ) ),
									array( 'slug' => 'publishrank-seo-robots', 'icon' => 'fa-robot', 'tone' => 'ink', 'kicker' => __( 'Crawler access', 'publishrank' ), 'title' => __( 'Robots.txt', 'publishrank' ), 'description' => __( 'Review crawl directives and the sitemap reference exposed to crawlers.', 'publishrank' ), 'button' => __( 'Review robots rules', 'publishrank' ) ),
									array( 'slug' => 'publishrank-crawl-optimization', 'icon' => 'fa-filter', 'tone' => 'brass', 'kicker' => __( 'Crawl hygiene', 'publishrank' ), 'title' => __( 'Crawl optimization', 'publishrank' ), 'description' => __( 'Manage optional discovery-link, feed, search, and URL cleanup controls.', 'publishrank' ), 'button' => __( 'Review crawl controls', 'publishrank' ) ),
									array( 'slug' => 'publishrank-breadcrumbs', 'icon' => 'fa-chevron-right', 'tone' => 'brass', 'kicker' => __( 'Navigation trail', 'publishrank' ), 'title' => __( 'Breadcrumbs', 'publishrank' ), 'description' => __( 'Set where the visible trail prints, its separator and the frontend override, control BreadcrumbList structured data, and run a site check that shows why a trail is or is not visible.', 'publishrank' ), 'button' => __( 'Configure breadcrumbs', 'publishrank' ) ),
									array( 'slug' => 'publishrank-verification', 'icon' => 'fa-circle-check', 'tone' => 'sage', 'kicker' => __( 'Site ownership', 'publishrank' ), 'title' => __( 'Site verification', 'publishrank' ), 'description' => __( 'Manage verification codes used to confirm ownership with supported services.', 'publishrank' ), 'button' => __( 'Manage verification', 'publishrank' ) ),
									array( 'slug' => 'publishrank-llms-txt', 'icon' => 'fa-robot', 'tone' => 'plum', 'kicker' => __( 'AI discovery', 'publishrank' ), 'title' => __( 'AI & llms.txt', 'publishrank' ), 'description' => __( 'Review the optional llms.txt file and AI-crawler guidance for your site.', 'publishrank' ), 'button' => __( 'Review AI guidance', 'publishrank' ) ),
											array( 'url' => Branding::page_url( 'publishrank-llms-txt' ) . '#pr-schema-aggregator', 'icon' => 'fa-database', 'tone' => 'sage', 'kicker' => __( 'AI schema feed', 'publishrank' ), 'title' => __( 'Schema Aggregator', 'publishrank' ), 'description' => __( 'Publish and verify a complete JSON-LD content feed for AI crawlers, llms.txt, and robots.txt discovery.', 'publishrank' ), 'button' => __( 'Manage schema feed', 'publishrank' ) ),
								),
							),
							'publishing' => array(
								'title'       => __( 'Content & publishing', 'publishrank' ),
								'description' => __( 'Improve content signals and support everyday publishing workflows.', 'publishrank' ),
								'cards'       => array(
									array( 'slug' => 'publishrank-seo-score', 'icon' => 'fa-chart-simple', 'tone' => 'plum', 'kicker' => __( 'Editorial quality', 'publishrank' ), 'title' => __( 'SEO score', 'publishrank' ), 'description' => __( 'Review practical content and technical checks across the site.', 'publishrank' ), 'button' => __( 'Open SEO score', 'publishrank' ) ),
									array( 'url' => admin_url( 'edit.php?post_type=post' ), 'icon' => 'fa-pen-to-square', 'tone' => 'plum', 'kicker' => __( 'Post editor', 'publishrank' ), 'title' => __( 'SEO Overrides', 'publishrank' ), 'description' => __( 'Open a post and use PublishRank SEO Overrides to manage its search, social, and indexing fields.', 'publishrank' ), 'button' => __( 'Open Posts', 'publishrank' ), 'capability' => 'edit_posts' ),
									array( 'url' => admin_url( 'edit.php?post_type=post' ), 'icon' => 'fa-images', 'tone' => 'sage', 'kicker' => __( 'Image workflow', 'publishrank' ), 'title' => __( 'Google Discover image', 'publishrank' ), 'description' => __( 'Open a post’s SEO Overrides to inspect image dimensions and create a resized copy without replacing the original.', 'publishrank' ), 'button' => __( 'Open image controls', 'publishrank' ), 'capability' => 'edit_posts' ),
									array( 'slug' => 'publishrank-author-expertise', 'icon' => 'fa-user-pen', 'tone' => 'sage', 'kicker' => __( 'Trust signals', 'publishrank' ), 'title' => __( 'Author expertise', 'publishrank' ), 'description' => __( 'Manage author credentials and publication expertise information.', 'publishrank' ), 'button' => __( 'Manage author profiles', 'publishrank' ) ),
									array( 'slug' => 'publishrank-local-seo', 'icon' => 'fa-location-dot', 'tone' => 'brass', 'kicker' => __( 'Local visibility', 'publishrank' ), 'title' => __( 'Local SEO', 'publishrank' ), 'description' => __( 'Configure local business identity and location-oriented search signals.', 'publishrank' ), 'button' => __( 'Manage local SEO', 'publishrank' ) ),
									array( 'slug' => 'publishrank-image-optimizer', 'icon' => 'fa-images', 'tone' => 'sage', 'kicker' => __( 'Media workflow', 'publishrank' ), 'title' => __( 'Image optimizer', 'publishrank' ), 'description' => __( 'Review media optimization tools and image delivery settings.', 'publishrank' ), 'button' => __( 'Open image tools', 'publishrank' ), 'capability' => 'upload_files' ),
									array( 'slug' => 'publishrank-publisher-toolkit', 'icon' => 'fa-toolbox', 'tone' => 'ink', 'kicker' => __( 'Publisher tools', 'publishrank' ), 'title' => __( 'Publisher toolkit', 'publishrank' ), 'description' => __( 'Access focused utilities for newsroom publishing and site maintenance.', 'publishrank' ), 'button' => __( 'Open toolkit', 'publishrank' ) ),
									array( 'slug' => 'uj-newsroom', 'icon' => 'fa-newspaper', 'tone' => 'plum', 'kicker' => __( 'Editorial workflow', 'publishrank' ), 'title' => __( 'Newsroom', 'publishrank' ), 'description' => __( 'Open the existing newsroom workspace for assignments, planning, calendar, activity, and notifications.', 'publishrank' ), 'button' => __( 'Open Newsroom', 'publishrank' ), 'capability' => 'uj_newsroom_access' ),
									array( 'slug' => 'uj-newsroom-board', 'icon' => 'fa-table-columns', 'tone' => 'plum', 'kicker' => __( 'Newsroom', 'publishrank' ), 'title' => __( 'Planning board', 'publishrank' ), 'description' => __( 'Plan and move stories across the editorial board.', 'publishrank' ), 'button' => __( 'Open board', 'publishrank' ) ),
									array( 'slug' => 'uj-newsroom-calendar', 'icon' => 'fa-calendar-days', 'tone' => 'plum', 'kicker' => __( 'Newsroom', 'publishrank' ), 'title' => __( 'Newsroom calendar', 'publishrank' ), 'description' => __( 'See scheduled and planned stories by date.', 'publishrank' ), 'button' => __( 'Open calendar', 'publishrank' ) ),
									array( 'slug' => 'uj-newsroom-activity', 'icon' => 'fa-clock-rotate-left', 'tone' => 'plum', 'kicker' => __( 'Newsroom', 'publishrank' ), 'title' => __( 'Newsroom activity', 'publishrank' ), 'description' => __( 'Review the editorial activity history.', 'publishrank' ), 'button' => __( 'View activity', 'publishrank' ) ),
									array( 'slug' => 'uj-newsroom-notifications', 'icon' => 'fa-bell', 'tone' => 'plum', 'kicker' => __( 'Newsroom', 'publishrank' ), 'title' => __( 'Notifications', 'publishrank' ), 'description' => __( 'Check your newsroom notifications.', 'publishrank' ), 'button' => __( 'Open notifications', 'publishrank' ) ),
									array( 'slug' => 'uj-newsroom-settings', 'icon' => 'fa-sliders', 'tone' => 'plum', 'kicker' => __( 'Newsroom', 'publishrank' ), 'title' => __( 'Newsroom configuration', 'publishrank' ), 'description' => __( 'Configure newsroom workflow settings.', 'publishrank' ), 'button' => __( 'Configure newsroom', 'publishrank' ) ),
									array( 'slug' => 'uj-newsroom-roles', 'icon' => 'fa-user-shield', 'tone' => 'plum', 'kicker' => __( 'Newsroom', 'publishrank' ), 'title' => __( 'Newsroom roles', 'publishrank' ), 'description' => __( 'Manage newsroom roles and access.', 'publishrank' ), 'button' => __( 'Manage roles', 'publishrank' ) ),
									array( 'slug' => 'publishrank-seo-internal-links', 'icon' => 'fa-link', 'tone' => 'plum', 'kicker' => __( 'Content connections', 'publishrank' ), 'title' => __( 'Content Graph', 'publishrank' ), 'description' => __( 'Find orphaned stories and approve relevant internal-link opportunities.', 'publishrank' ), 'button' => __( 'Open Content Graph', 'publishrank' ) ),
									array( 'slug' => 'publishrank-link-intelligence', 'icon' => 'fa-diagram-project', 'tone' => 'brass', 'kicker' => __( 'Link strategy', 'publishrank' ), 'title' => __( 'Link Health Audit', 'publishrank' ), 'description' => __( 'Find broken URLs, redirecting links and redirect chains across your site.', 'publishrank' ), 'button' => __( 'Open Link Health Audit', 'publishrank' ) ),
								),
							),
							'operations' => array(
								'title'       => __( 'Measure & maintain', 'publishrank' ),
								'description' => __( 'Monitor performance, resolve broken links, and review site safeguards.', 'publishrank' ),
								'cards'       => array(
									array( 'slug' => 'publishrank-analytics', 'icon' => 'fa-chart-line', 'tone' => 'sage', 'kicker' => __( 'Performance', 'publishrank' ), 'title' => __( 'Publisher analytics', 'publishrank' ), 'description' => __( 'Review local publishing trends and connected search performance.', 'publishrank' ), 'button' => __( 'View analytics', 'publishrank' ) ),
									array( 'slug' => 'publishrank-action-centre', 'icon' => 'fa-list-check', 'tone' => 'sage', 'new' => true, 'kicker' => __( 'What to do next', 'publishrank' ), 'title' => __( 'Action Centre', 'publishrank' ), 'description' => __( 'A prioritised list of what needs attention, with the evidence and the workflow that fixes it.', 'publishrank' ), 'button' => __( 'Open Action Centre', 'publishrank' ) ),
									array( 'slug' => 'publishrank-insights', 'icon' => 'fa-lightbulb', 'tone' => 'brass', 'kicker' => __( 'Content insights', 'publishrank' ), 'title' => __( 'Insights', 'publishrank' ), 'description' => __( 'Explore editorial and site-level signals that can guide next steps.', 'publishrank' ), 'button' => __( 'View insights', 'publishrank' ) ),
									array( 'slug' => 'publishrank-seo-redirects', 'icon' => 'fa-arrow-right-arrow-left', 'tone' => 'ink', 'kicker' => __( 'Link maintenance', 'publishrank' ), 'title' => __( 'Redirects', 'publishrank' ), 'description' => __( 'Create and review permanent or temporary redirects for changed URLs.', 'publishrank' ), 'button' => __( 'Manage redirects', 'publishrank' ) ),
									array( 'slug' => 'publishrank-seo-404', 'icon' => 'fa-triangle-exclamation', 'tone' => 'rose', 'kicker' => __( 'Broken links', 'publishrank' ), 'title' => __( '404 monitor', 'publishrank' ), 'description' => __( 'Review not-found requests and decide which URLs need redirects.', 'publishrank' ), 'button' => __( 'Review 404s', 'publishrank' ) ),
									array( 'slug' => 'publishrank-traffic-guard', 'icon' => 'fa-shield-halved', 'tone' => 'rose', 'kicker' => __( 'Access policy', 'publishrank' ), 'title' => __( 'Traffic Guard', 'publishrank' ), 'description' => __( 'Review optional IP, proxy, and country-based access rules.', 'publishrank' ), 'button' => __( 'Configure Traffic Guard', 'publishrank' ) ),
									array( 'slug' => 'publishrank-access-shield', 'icon' => 'fa-key', 'tone' => 'ink', 'kicker' => __( 'Login & access', 'publishrank' ), 'title' => __( 'Access Shield', 'publishrank' ), 'description' => __( 'Private login address, lockouts, two-factor sign-in and hardening.', 'publishrank' ), 'button' => __( 'Review login settings', 'publishrank' ) ),
									array( 'slug' => 'publishrank-seo-config-history', 'icon' => 'fa-clock-rotate-left', 'tone' => 'ink', 'kicker' => __( 'Change control', 'publishrank' ), 'title' => __( 'Configuration history', 'publishrank' ), 'description' => __( 'Review recorded SEO configuration changes and prior values.', 'publishrank' ), 'button' => __( 'View configuration history', 'publishrank' ) ),
									array( 'slug' => 'publishrank-seo-diagnostics', 'icon' => 'fa-stethoscope', 'tone' => 'brass', 'kicker' => __( 'Troubleshooting', 'publishrank' ), 'title' => __( 'Diagnostics', 'publishrank' ), 'description' => __( 'Check plugin health, compatibility notices, and technical configuration.', 'publishrank' ), 'button' => __( 'Run diagnostics', 'publishrank' ) ),
								),
							),
							'setup' => array(
								'title'       => __( 'Settings & help', 'publishrank' ),
								'description' => __( 'Set up the plugin, adjust global defaults, or find guidance.', 'publishrank' ),
								'cards'       => array(
									array( 'slug' => 'publishrank-onboarding', 'icon' => 'fa-wand-magic-sparkles', 'tone' => 'plum', 'kicker' => __( 'Guided setup', 'publishrank' ), 'title' => __( 'Setup wizard', 'publishrank' ), 'description' => __( 'Review the core site identity and SEO settings in a guided sequence.', 'publishrank' ), 'button' => __( 'Review setup', 'publishrank' ) ),
									array( 'slug' => 'publishrank', 'icon' => 'fa-sliders', 'tone' => 'ink', 'kicker' => __( 'Global defaults', 'publishrank' ), 'title' => __( 'Settings', 'publishrank' ), 'description' => __( 'Manage site-wide SEO defaults, integrations, and plugin preferences.', 'publishrank' ), 'button' => __( 'Open settings', 'publishrank' ) ),
									array( 'url' => Branding::page_url( 'publishrank' ) . '#pr-settings-titles', 'icon' => 'fa-heading', 'tone' => 'plum', 'kicker' => __( 'Search appearance', 'publishrank' ), 'title' => __( 'Titles & Meta', 'publishrank' ), 'description' => __( 'Change the shared title separator and edit global title templates without rerunning setup.', 'publishrank' ), 'button' => __( 'Edit title settings', 'publishrank' ) ),
									array( 'url' => Branding::page_url( 'publishrank' ) . '#pr-settings-portability', 'icon' => 'fa-file-import', 'tone' => 'sage', 'kicker' => __( 'Configuration', 'publishrank' ), 'title' => __( 'Import / Export', 'publishrank' ), 'description' => __( 'Back up or restore PublishRank settings from the existing portability controls.', 'publishrank' ), 'button' => __( 'Open portability tools', 'publishrank' ) ),
									array( 'slug' => 'publishrank-documentation', 'icon' => 'fa-book-open', 'tone' => 'sage', 'kicker' => __( 'Guidance', 'publishrank' ), 'title' => __( 'Documentation & help', 'publishrank' ), 'description' => __( 'Find explanations of PublishRank features and their recommended use.', 'publishrank' ), 'button' => __( 'Browse help', 'publishrank' ) ),
								),
							),
						);
						foreach ( $tool_groups as $group_id => $group ) :
							$heading_id = 'pr-dashboard-tools-' . sanitize_html_class( $group_id );
							?>
							<section class="pr-tool-group" data-tool-category="<?php echo esc_attr( $group_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
								<div class="pr-tool-group__heading"><h3 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $group['title'] ); ?></h3><p><?php echo esc_html( $group['description'] ); ?></p></div>
								<div class="pr-dashboard-actions">
									<?php foreach ( $group['cards'] as $card ) : ?>
										<?php if ( isset( $card['capability'] ) && ! current_user_can( $card['capability'] ) ) { continue; } ?>
										<article class="pr-action-card pr-action-card--<?php echo esc_attr( $card['tone'] ); ?>" data-tool-search="<?php echo esc_attr( strtolower( wp_strip_all_tags( $card['kicker'] . ' ' . $card['title'] . ' ' . $card['description'] ) ) ); ?>">
											<div class="pr-action-card__icon" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( $card['icon'] ); ?>"></i></div>
											<p class="pr-action-card__kicker"><?php echo esc_html( $card['kicker'] ); ?></p>
							<?php if ( ! empty( $card['new'] ) ) : ?><span class="pr-action-card__new"><?php esc_html_e( 'New', 'publishrank' ); ?></span><?php endif; ?>
											<h4><?php echo esc_html( $card['title'] ); ?></h4>
											<p class="pr-action-card__description" title="<?php echo esc_attr( $card['description'] ); ?>"><?php echo esc_html( $card['description'] ); ?></p>
											<a class="button button-secondary pr-action-card__button" href="<?php echo esc_url( isset( $card['url'] ) ? $card['url'] : Branding::page_url( $card['slug'] ) ); ?>"><?php echo esc_html( $card['button'] ); ?><span class="fa-solid fa-arrow-right" aria-hidden="true"></span></a>
										</article>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endforeach; ?>
						</section>

			<?php do_action( 'publishrank_seo_dashboard_actions' ); ?>
<h2><?php esc_html_e( 'Technical health', 'publishrank' ); ?></h2>
<?php $attention = $total - $passed; ?>
<p class="pr-health-summary"><?php echo esc_html( $attention ? sprintf( /* translators: %d: number of checks that need review. */ _n( '%d check needs review. Blocking issues and recommendations are labelled separately; use an action link to review each one.', '%d checks need review. Blocking issues and recommendations are labelled separately; use an action link to review each one.', $attention, 'publishrank' ), $attention ) : __( 'All technical checks are passing. Review this page again after major site or plugin changes.', 'publishrank' ) ); ?></p>
<div class="rhs-table-wrap pr-health-table-wrap pr-dash-health" role="region" aria-label="<?php esc_attr_e( 'Technical health checks', 'publishrank' ); ?>" tabindex="0"><table class="widefat striped">
<thead><tr><th><?php esc_html_e( 'Area', 'publishrank' ); ?></th><th><?php esc_html_e( 'Status', 'publishrank' ); ?></th><th><?php esc_html_e( 'Details', 'publishrank' ); ?></th><th><?php esc_html_e( 'Next step', 'publishrank' ); ?></th></tr></thead>
<tbody>
<?php foreach ( $checks as $check ) : ?>
<tr><td data-label="<?php esc_attr_e( 'Area', 'publishrank' ); ?>"><strong><?php echo esc_html( $check['label'] ); ?></strong><?php if ( 'PASS' !== $check['status'] ) : ?><br /><span class="pr-check-priority pr-check-priority--<?php echo esc_attr( $check['id'] ); ?>"><?php if ( 'search_visibility' === $check['id'] ) : esc_html_e( 'Blocking issue', 'publishrank' ); elseif ( 'seo_plugin_conflicts' === $check['id'] ) : esc_html_e( 'Potential conflict', 'publishrank' ); else : esc_html_e( 'Recommendation', 'publishrank' ); endif; ?></span><?php endif; ?></td><td data-label="<?php esc_attr_e( 'Status', 'publishrank' ); ?>"><span class="rhs-pill rhs-pill--<?php echo esc_attr( strtolower( $check['status'] ) ); ?>"><?php echo esc_html( $check['status'] ); ?></span></td><td data-label="<?php esc_attr_e( 'Details', 'publishrank' ); ?>"><?php echo esc_html( $check['message'] ); ?></td><td data-label="<?php esc_attr_e( 'Next step', 'publishrank' ); ?>"><?php $action = $this->remediation( $check ); if ( $action ) : ?><a class="button button-small" href="<?php echo esc_url( $action['url'] ); ?>"><?php echo esc_html( $action['label'] ); ?></a><?php if ( ! empty( $action['hint'] ) ) : ?><p class="description"><?php echo esc_html( $action['hint'] ); ?></p><?php endif; ?><?php else : ?><span class="pr-no-action">&mdash;</span><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody>
</table></div>
		</div>
		<?php
	}

	/** Return a safe, direct next step for dashboard findings. */
	private function remediation( $check ) {
		if ( 'PASS' === $check['status'] ) {
			return null;
		}
		$actions = array(
			'seo_plugin_conflicts' => array( 'url' => Branding::page_url( 'publishrank-seo-diagnostics' ), 'label' => __( 'Review diagnostics', 'publishrank' ) ),
			'search_visibility' => array( 'url' => admin_url( 'options-reading.php' ), 'label' => __( 'Reading settings', 'publishrank' ) ),
			'pretty_permalinks' => array( 'url' => admin_url( 'options-permalink.php' ), 'label' => __( 'Permalink settings', 'publishrank' ) ),
			'https' => array( 'url' => admin_url( 'options-general.php' ), 'label' => __( 'Review site URLs', 'publishrank' ), 'hint' => __( 'Enable HTTPS with your hosting provider first, then confirm both WordPress URLs use HTTPS.', 'publishrank' ) ),
			'news_sitemap' => array( 'url' => Branding::page_url( 'publishrank' ) . '#pr-settings-news', 'label' => __( 'Review News sitemap settings', 'publishrank' ) ),
			'structured_data' => array( 'url' => Branding::page_url( 'publishrank-schema' ), 'label' => __( 'Review schema settings', 'publishrank' ) ),
			'publisher_logo' => array( 'url' => add_query_arg( array( 'edit' => 1, 'step' => 3 ), Branding::page_url( 'publishrank-onboarding' ) ), 'label' => __( 'Review publisher logo', 'publishrank' ) ),
			'default_social_image' => array( 'url' => add_query_arg( array( 'edit' => 1, 'step' => 4 ), Branding::page_url( 'publishrank-onboarding' ) ), 'label' => __( 'Review social sharing settings', 'publishrank' ) ),
			'robots_txt' => array( 'url' => Branding::page_url( 'publishrank-seo-robots' ), 'label' => __( 'Review robots settings', 'publishrank' ) ),
		);
		return isset( $actions[ $check['id'] ] ) ? $actions[ $check['id'] ] : null;
	}
	private function checks() {
		$checks    = array();
		$conflicts = ( new ConflictDetector() )->diagnostics();
		$checks[]  = array(
			'label'   => __( 'SEO plugin conflicts', 'publishrank' ),
			'id'      => 'seo_plugin_conflicts',
			'status'  => strtoupper( $conflicts['status'] ),
			'message' => $conflicts['message'],
		);

		$public   = '0' !== (string) get_option( 'blog_public', '1' );
		$checks[] = array(
			'label'   => __( 'Search engine visibility', 'publishrank' ),
			'id'      => 'search_visibility',
			'status'  => $public ? 'PASS' : 'WARNING',
			'message' => $public ? __( 'Search engines are allowed to index this site.', 'publishrank' ) : __( 'WordPress is set to discourage search engines. Change this under Settings → Reading.', 'publishrank' ),
		);

		$pretty   = '' !== (string) get_option( 'permalink_structure', '' );
		$checks[] = array(
			'label'   => __( 'Pretty permalinks', 'publishrank' ),
			'id'      => 'pretty_permalinks',
			'status'  => $pretty ? 'PASS' : 'WARNING',
			'message' => $pretty ? __( 'Sitemap and key-file URLs can be served.', 'publishrank' ) : __( 'Switch from Plain permalinks so sitemap URLs work.', 'publishrank' ),
		);

		$https    = 0 === strpos( (string) home_url(), 'https://' );
		$checks[] = array(
			'label'   => __( 'HTTPS', 'publishrank' ),
			'id'      => 'https',
			'status'  => $https ? 'PASS' : 'WARNING',
			'message' => $https ? __( 'The site URL uses HTTPS.', 'publishrank' ) : __( 'Serve the site over HTTPS; Google News and Discover favour secure sites.', 'publishrank' ),
		);

			$news     = (bool) get_option( 'publishrank_seo_news_enabled', true );
			$checks[] = array(
				'label'   => __( 'News sitemap', 'publishrank' ),
				'id'      => 'news_sitemap',
				'status'  => $news ? 'PASS' : 'WARNING',
				'message' => $news ? __( 'The Google News sitemap is enabled.', 'publishrank' ) : __( 'Enable the News sitemap in settings.', 'publishrank' ),
			);

			$schema_enabled = \PublishRankSEO\Core\OutputSettings::schema();
			$page_type      = sanitize_text_field( (string) get_option( 'publishrank_schema_default_page_type', 'WebPage' ) );
			/* translators: %s: schema page type. */
			$schema_message = $schema_enabled ? sprintf( __( 'Organization, WebSite, WebPage (%s), breadcrumbs and eligible article/media entities are enabled.', 'publishrank' ), ! empty( $page_type ) ? $page_type : 'WebPage' ) : __( 'Enable the structured-data graph so pages and eligible articles receive JSON-LD.', 'publishrank' );
			$checks[]       = array(
				'label'   => __( 'Structured data coverage', 'publishrank' ),
				'id'      => 'structured_data',
				'status'  => $schema_enabled ? 'PASS' : 'WARNING',
				'message' => $schema_message,
			);

			$logo     = (string) get_option( 'publishrank_seo_publisher_logo', '' ) || get_theme_mod( 'custom_logo' ) || ( function_exists( 'get_site_icon_url' ) && get_site_icon_url( 512 ) );
			$checks[] = array(
				'label'   => __( 'Publisher logo', 'publishrank' ),
				'id'      => 'publisher_logo',
				'status'  => $logo ? 'PASS' : 'WARNING',
				'message' => $logo ? __( 'A publisher logo is available for NewsArticle schema.', 'publishrank' ) : __( 'Add a publisher logo in settings.', 'publishrank' ),
			);

			$social   = '' !== (string) get_option( 'publishrank_seo_default_social_image', '' );
			$checks[] = array(
				'label'   => __( 'Default social image', 'publishrank' ),
				'id'      => 'default_social_image',
				'status'  => $social ? 'PASS' : 'WARNING',
				'message' => $social ? __( 'Articles without a featured image still get a share image.', 'publishrank' ) : __( 'Set a fallback share image in settings.', 'publishrank' ),
			);

			$physical = file_exists( ABSPATH . 'robots.txt' );
			$checks[] = array(
				'label'   => __( 'Robots.txt', 'publishrank' ),
				'id'      => 'robots_txt',
				'status'  => $physical ? 'WARNING' : 'PASS',
				'message' => $physical ? __( 'A physical robots.txt overrides the virtual one PublishRank manages.', 'publishrank' ) : __( 'PublishRank can manage the virtual robots.txt.', 'publishrank' ),
			);

			return $checks;
	}

	/**
	 * Real publishing activity for the dashboard sparkline: published posts per day (site timezone).
	 *
	 * @return array{points:string,total:int,days:int[]}
	 */
	public static function publishing_trend( $days = 14 ) {
		$cached = get_transient( 'publishrank_dash_trend_' . (int) $days );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$counts = array();
		$tz     = wp_timezone();
		$today  = new \DateTimeImmutable( 'today', $tz );
		$ids    = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'date_query'     => array( array( 'after' => $today->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d 00:00:00' ), 'inclusive' => true ) ),
				'fields'         => 'ids',
				'posts_per_page' => 2000,
				'no_found_rows'  => true,
			)
		);
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$counts[ $today->modify( '-' . $i . ' days' )->format( 'Y-m-d' ) ] = 0;
		}
		foreach ( $ids as $id ) {
			$d = get_post_time( 'Y-m-d', false, $id );
			if ( isset( $counts[ $d ] ) ) {
				++$counts[ $d ];
			}
		}
		$max    = max( 1, max( $counts ) );
		$points = array();
		$i      = 0;
		foreach ( $counts as $n ) {
			$points[] = round( 300 * $i / max( 1, $days - 1 ) ) . ',' . round( 74 - 64 * $n / $max );
			++$i;
		}
		$out = array( 'points' => implode( ' ', $points ), 'total' => array_sum( $counts ), 'days' => array_values( $counts ) );
		set_transient( 'publishrank_dash_trend_' . (int) $days, $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}
}
