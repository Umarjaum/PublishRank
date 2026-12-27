<?php
/** Admin styles, media picker script, branded header and flash notices. */
namespace PublishRankSEO\Admin;

use PublishRankSEO\Core\Branding;

defined( 'ABSPATH' ) || exit;

final class AdminAssets {
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'menu_alignment_css' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'menu_alignment_css' ) );
		add_action( 'admin_bar_menu', array( $this, 'welcome_admin_bar' ), 90 );
		add_action( 'in_admin_header', array( $this, 'render_loader' ), 1 );
	}

	/**
	 * Print the slim page-progress bar at the top of every PublishRank screen.
	 *
	 * A thin brand-coloured bar under the toolbar replaces the old full-screen logo overlay: the
	 * screen is readable and usable straight away, and navigation/saving still shows progress.
	 */
	public function render_loader() {
		if ( ! Branding::is_plugin_screen() ) {
			return;
		}
		echo '<div id="publishrank-loader" class="pr-loader" role="status" aria-live="polite">';
		echo '<span class="pr-loader__bar" aria-hidden="true"></span>';
		echo '<span class="pr-loader__label screen-reader-text">' . esc_html__( 'Loading PublishRank…', 'publishrank' ) . '</span>';
		echo '</div>';
	}

	/** Add a compact, branded welcome link to the admin toolbar. */
	public function welcome_admin_bar( $wp_admin_bar ) {
		if ( ! is_admin_bar_showing() || ! \PublishRankSEO\Core\Capabilities::can( 'manage_settings' ) || ! is_object( $wp_admin_bar ) ) {
			return; }
		$wp_admin_bar->add_node(
			array(
				'id'     => 'publishrank-welcome',
				'parent' => 'top-secondary',
				'title'  => '<span class="ab-icon dashicons dashicons-chart-line"></span><span class="ab-label">' . esc_html__( 'Welcome To SEO', 'publishrank' ) . '</span>',
				'href'   => esc_url( Branding::page_url( Branding::MENU_SLUG ) ),
				'meta'   => array( 'title' => __( 'Welcome To SEO', 'publishrank' ) ),
			)
		);
	}

	/** Enqueue the small static stylesheet that keeps the top-level menu icon centered. */
	public function menu_alignment_css() {
		if ( function_exists( 'is_admin_bar_showing' ) && ! is_admin_bar_showing() && ! is_admin() ) {
			return; }
		if ( is_admin() ) {
			wp_enqueue_style( 'dashicons' );
			$menu_script = PUBLISHRANK_SEO_PATH . 'assets/js/admin-menu.js';
			wp_enqueue_script( 'publishrank-seo-menu', Branding::asset_url( 'js/admin-menu.js' ), array(), Branding::version() . '.' . ( file_exists( $menu_script ) ? (string) filemtime( $menu_script ) : '0' ), true );
		}
		wp_enqueue_style( 'publishrank-seo-menu', Branding::asset_url( 'css/admin-menu.css' ), array(), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/admin-menu.css' ) );
		// 3.0: sidebar, "More tools" and toolbar drop-down on one alignment grid.
		wp_enqueue_style( 'publishrank-nav-2027', Branding::asset_url( 'css/nav-2027.css' ), array( 'publishrank-seo-menu' ), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/nav-2027.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	public function enqueue() {
		$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$on_editor = $screen && 'post' === $screen->base && in_array( $screen->post_type, array( 'post', 'page' ), true );
		if ( ! Branding::is_plugin_screen() && ! $on_editor ) {
			return;
		}
			wp_enqueue_style( 'dashicons' );
			wp_enqueue_style( 'publishrank-fa-core', Branding::asset_url( 'vendor/fontawesome-free-7.3.1/css/fontawesome.css' ), array(), '7.3.1' );
			wp_enqueue_style( 'publishrank-fa-solid', Branding::asset_url( 'vendor/fontawesome-free-7.3.1/css/solid.css' ), array( 'publishrank-fa-core' ), '7.3.1' );
			wp_enqueue_style( 'publishrank-fa-brands', Branding::asset_url( 'vendor/fontawesome-free-7.3.1/css/brands.css' ), array( 'publishrank-fa-core' ), '7.3.1' );
			wp_enqueue_style( 'publishrank-seo-admin', Branding::asset_url( 'css/admin.css' ), array( 'dashicons', 'publishrank-fa-solid', 'publishrank-fa-brands' ), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/admin.css' ) );
			wp_enqueue_style( 'publishrank-seo-palette', Branding::asset_url( 'css/palette.css' ), array( 'publishrank-seo-admin' ), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/palette.css' ) );
			wp_enqueue_style( 'publishrank-seo-website', Branding::asset_url( 'css/website-theme.css' ), array( 'publishrank-seo-palette' ), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/website-theme.css' ) );
			// Shared design-system tokens and .pr-ds-* components for every PublishRank screen (2.26).
			wp_enqueue_style( 'publishrank-design-system', Branding::asset_url( 'css/design-system.css' ), array( 'publishrank-seo-palette' ), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/design-system.css' ) );
			wp_enqueue_style( 'publishrank-seo-loader', Branding::asset_url( 'css/loader.css' ), array(), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/loader.css' ) );
			wp_enqueue_style( 'publishrank-responsive', Branding::asset_url( 'css/responsive.css' ), array( 'publishrank-seo-website' ), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/responsive.css' ) );
			if ( Branding::is_plugin_screen() ) {
				// 3.0 "Aurora" skin: last, so it restyles every screen without touching their own stylesheets.
				wp_enqueue_style( 'publishrank-theme-2027', Branding::asset_url( 'css/theme-2027.css' ), array( 'publishrank-responsive', 'publishrank-design-system' ), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/css/theme-2027.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				wp_enqueue_script( 'publishrank-seo-loader', Branding::asset_url( 'js/loader.js' ), array(), Branding::version() . '.' . (int) @filemtime( PUBLISHRANK_SEO_PATH . 'assets/js/loader.js' ), true );
			}
			wp_enqueue_media();
		$admin_script  = PUBLISHRANK_SEO_PATH . 'assets/js/admin.js';
		$admin_version = Branding::version() . '.' . ( file_exists( $admin_script ) ? (string) filemtime( $admin_script ) : '0' );
		wp_enqueue_script( 'publishrank-seo-admin', Branding::asset_url( 'js/admin.js' ), array( 'jquery' ), $admin_version, true );
		global $post;
		$current_post_id = $post instanceof \WP_Post ? absint( $post->ID ) : ( isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_localize_script(
				'publishrank-seo-admin',
				'publishrankSeo',
				array(
					'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
					'postId'        => $current_post_id,
					'resizeNonce'   => wp_create_nonce( 'publishrank_resize_discover_image' ),
					'chooseImage'   => __( 'Choose image', 'publishrank' ),
					'useImage'      => __( 'Use this image', 'publishrank' ),
					'copied'        => __( 'Copied', 'publishrank' ),
					'copyFailed'    => __( 'Copy failed. The URL is shown beside this button; select it and copy it manually.', 'publishrank' ),
					'repeaterItem'  => __( 'New list item', 'publishrank' ),
					'removeItem'    => __( 'Remove item', 'publishrank' ),
					'confirmInsert' => __( 'Insert this approved internal link into published content?', 'publishrank' ),
					'i18n'          => array(
						'repeaterFieldLabel' => __( '%1$s, item %2$d', 'publishrank' ),
						'removeRepeaterItem' => __( 'Remove item %2$d from %1$s', 'publishrank' ),
						'addedRepeaterItem'  => __( 'Added item %2$d to %1$s.', 'publishrank' ),
						'removedRepeaterItem' => __( 'Removed item %2$d from %1$s.', 'publishrank' ),
						'maxItemsReached'    => __( 'No more than %2$d items can be added to %1$s.', 'publishrank' ),
						'imageDimensions'     => __( 'Current dimensions: %1$s × %2$s px (%3$s pixels).', 'publishrank' ),
						'discoverMeets'       => __( 'Meets Google’s image-size guidance. A 16:9 landscape ratio is recommended, not required.', 'publishrank' ),
						'discoverMeetsRatio'  => __( 'Meets Google’s image-size guidance and is close to the recommended 16:9 ratio.', 'publishrank' ),
						'discoverBelow'       => __( 'Below Google’s suggested size for large Discover images: at least 1200 px wide and more than 300,000 total pixels.', 'publishrank' ),
						'imageChosen'         => __( 'Choose an image to inspect its pixel dimensions.', 'publishrank' ),
						'imageNotLocal'       => __( 'This image is not in the WordPress Media Library. You can check its dimensions, but choose or upload it there to create a resized copy.', 'publishrank' ),
					'checkingDimensions'  => __( 'Checking image dimensions…', 'publishrank' ),
					'checkDimensionsFail' => __( 'The image dimensions could not be read. Check the URL or choose a Media Library image.', 'publishrank' ),
					'imageLoadFailed'     => __( 'The image could not be loaded to read its dimensions.', 'publishrank' ),
						'imageTooSmall'       => __( 'WordPress will not upscale this image. Choose an original large enough for the requested output; enlarging cannot restore image detail.', 'publishrank' ),
						'alreadyImageSize'    => __( 'This image is already at the requested size. Keep it selected; no resized copy is needed.', 'publishrank' ),
					'heightRequired'      => __( 'Enter a height before choosing an exact crop.', 'publishrank' ),
					'validDimensions'     => __( 'Enter a width and optional height from 1 to 6000 px.', 'publishrank' ),
					'resizeWorking'       => __( 'Creating a resized copy…', 'publishrank' ),
					'resizeFailed'        => __( 'The resized copy could not be created. Try another size or image.', 'publishrank' ),
					'resizeCreated'       => __( 'A %1$s × %2$s px copy was created and selected. The original remains unchanged.', 'publishrank' ),
					'previewAlt'          => __( 'Preview of the selected social image', 'publishrank' ),
				),
				)
			);
	}

		/** Branded page header using the PublishRank icon. */
	public static function header( $title, $subtitle = '' ) {
		$icon  = 'fa-solid fa-chart-line';
		$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$icons = array(
			'publishrank-seo-dashboard'      => 'fa-solid fa-gauge-high',
			'publishrank-onboarding'         => 'fa-solid fa-wand-magic-sparkles',
			'publishrank-seo-settings'       => 'fa-solid fa-gear',
			'publishrank-seo-diagnostics'    => 'fa-solid fa-stethoscope',
			'publishrank-seo-redirects'      => 'fa-solid fa-arrow-right-arrow-left',
			'publishrank-seo-404'            => 'fa-solid fa-triangle-exclamation',
			'publishrank-seo-robots'         => 'fa-solid fa-shield-halved',
			'publishrank-seo-sitemap-health' => 'fa-solid fa-sitemap',
			'publishrank-seo-insights'       => 'fa-solid fa-chart-simple',
			'publishrank-action-centre'      => 'fa-solid fa-list-check',
			'publishrank-analytics'          => 'fa-solid fa-chart-line',
			'publishrank-search-console'     => 'fa-solid fa-magnifying-glass',
			'publishrank-baidu'              => 'fa-solid fa-globe',
			'publishrank-google-preferred-sources' => 'fa-solid fa-star',
			'publishrank-traffic-guard'      => 'fa-solid fa-shield-halved',
			'publishrank-access-shield'      => 'fa-solid fa-shield-halved',
			'publishrank-seo-config-history' => 'fa-solid fa-clock-rotate-left',
			'publishrank-llms-txt'           => 'fa-solid fa-code',
			'publishrank-verification'       => 'fa-solid fa-circle-check',
		);
		if ( isset( $icons[ $page ] ) ) {
			$icon = $icons[ $page ];
		} elseif ( null !== AdminShell::tool( $page ) ) {
			$tool = AdminShell::tool( $page );
			$icon = 'fa-solid ' . $tool['icon'];
		}
		// The markers let AdminShell lift the header above the shared frame on framed screens.
		echo '<!--pr-header-->';
		echo '<div class="rhs-header">';
		echo '<div class="rhs-header__icon" aria-hidden="true"><i class="' . esc_attr( $icon ) . '"></i></div>';
		echo '<img class="rhs-header__logo" src="' . esc_url( Branding::logo_url() ) . '" width="40" height="40" alt="" />';
		echo '<div class="rhs-header__text"><h1 class="rhs-header__title">' . esc_html( $title ) . '</h1>';
		if ( '' !== (string) $subtitle ) {
			echo '<p class="rhs-header__sub">' . esc_html( $subtitle ) . '</p>';
		}
		echo '</div><span class="rhs-header__badge">v' . esc_html( Branding::version() ) . '</span></div><hr class="wp-header-end" />';
		do_action( 'publishrank_seo_after_admin_header', $page, $title );
		echo '<!--/pr-header-->';
		// 3.2: one "How to use this screen" hint per screen (one ? mark, one × to close it for good).
		HowTo::auto( $page );
	}

	/** Store a one-time notice for the current user. */
	public static function flash( $type, $message ) {
		set_transient(
			'publishrank_seo_flash_' . get_current_user_id(),
			array(
				'type'    => in_array( $type, array( 'error', 'warning', 'info', 'success' ), true ) ? $type : 'success',
				'message' => (string) $message,
			),
			120
		);
	}

	/** Print and clear the stored notice. */
	public static function render_flash() {
		$key   = 'publishrank_seo_flash_' . get_current_user_id();
		$flash = get_transient( $key );
		if ( ! is_array( $flash ) || empty( $flash['message'] ) ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-' . esc_attr( $flash['type'] ) . ' is-dismissible"><p>' . esc_html( $flash['message'] ) . '</p></div>';
	}

	/** Verify capability and nonce for an admin-post handler. */
		public static function guard( $action, $capability = 'publishrank_manage_settings' ) {
			if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'publishrank' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/** Flash, then return to a PublishRank page. */
	public static function done( $page, $type, $message ) {
		self::flash( $type, $message );
		wp_safe_redirect( Branding::page_url( $page ) );
		exit;
	}
}
