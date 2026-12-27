<?php
/**
 * "How to use this screen" hints.
 *
 * One round ? mark per screen. On the first visit the steps are open; the single × closes them for
 * good for that user (stored in user meta), and the ? mark brings them back at any time. Every user
 * decides for themselves; nothing is stored in the browser, so the choice follows the account.
 *
 * @package PublishRankSEO
 */

namespace PublishRankSEO\Admin;

use PublishRankSEO\Core\Branding;

defined( 'ABSPATH' ) || exit;

final class HowTo {

	const META   = 'publishrank_howto_closed';
	const ACTION = 'publishrank_howto';

	/** @var array<string,bool> Hints printed in this request. */
	private static $printed = array();

	public function register() {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'ajax' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ), 1000 );
	}

	public function assets() {
		$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$on_editor = $screen && 'post' === $screen->base;
		if ( ! Branding::is_plugin_screen() && ! $on_editor ) {
			return;
		}
		$css = PUBLISHRANK_SEO_PATH . 'assets/css/howto.css';
		$js  = PUBLISHRANK_SEO_PATH . 'assets/js/howto.js';
		wp_enqueue_style( 'publishrank-howto', Branding::asset_url( 'css/howto.css' ), array(), Branding::version() . '.' . (int) @filemtime( $css ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		wp_enqueue_script( 'publishrank-howto', Branding::asset_url( 'js/howto.js' ), array(), Branding::version() . '.' . (int) @filemtime( $js ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		wp_localize_script( 'publishrank-howto', 'publishrankHowTo', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'action' => self::ACTION, 'nonce' => wp_create_nonce( self::ACTION ) ) );
	}

	/** @return array<int,string> Hint ids this user closed. */
	public static function closed( $user_id = 0 ) {
		$v = get_user_meta( $user_id ? $user_id : get_current_user_id(), self::META, true );
		return is_array( $v ) ? array_values( array_filter( array_map( 'sanitize_key', $v ) ) ) : array();
	}

	public function ajax() {
		check_ajax_referer( self::ACTION, 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( null, 403 );
		}
		$id = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		if ( '' === $id ) {
			wp_send_json_error( null, 400 );
		}
		$closed = self::closed();
		if ( 'all' === $id && empty( $_POST['closed'] ) ) {
			$closed = array(); // "Show all hints again".
		} elseif ( ! empty( $_POST['closed'] ) ) {
			$closed[] = $id;
		} else {
			$closed = array_diff( $closed, array( $id ) );
		}
		update_user_meta( get_current_user_id(), self::META, array_slice( array_values( array_unique( $closed ) ), 0, 200 ) );
		wp_send_json_success( array( 'closed' => self::closed() ) );
	}

	/**
	 * Print one hint.
	 *
	 * @param string            $id    Stable id, for example the screen slug.
	 * @param string            $title Heading, for example "How to use Redirects".
	 * @param array<int,string> $steps Short steps in the order a person does them.
	 * @param string            $more  Optional documentation address.
	 */
	public static function render( $id, $title, array $steps, $more = '' ) {
		$id = sanitize_key( $id );
		if ( '' === $id || isset( self::$printed[ $id ] ) || ! $steps ) {
			return;
		}
		self::$printed[ $id ] = true;
		$closed               = in_array( $id, self::closed(), true );
		$panel                = 'pr-howto-' . $id;
		echo '<div class="pr-howto' . ( $closed ? ' is-closed' : '' ) . '" data-howto="' . esc_attr( $id ) . '" data-pr-no-help>';
		echo '<button type="button" class="pr-howto__mark" aria-expanded="' . ( $closed ? 'false' : 'true' ) . '" aria-controls="' . esc_attr( $panel ) . '"><span class="pr-howto__q" aria-hidden="true">?</span><span class="pr-howto__mark-text">' . esc_html( $title ) . '</span></button>';
		echo '<div class="pr-howto__panel" id="' . esc_attr( $panel ) . '"' . ( $closed ? ' hidden' : '' ) . '>';
		echo '<button type="button" class="pr-howto__close" aria-label="' . esc_attr__( 'Close this hint. The ? mark brings it back.', 'publishrank' ) . '" title="' . esc_attr__( 'Close this hint. The ? mark brings it back.', 'publishrank' ) . '"><span aria-hidden="true">×</span></button>';
		echo '<ol class="pr-howto__steps">';
		foreach ( $steps as $step ) {
			echo '<li>' . esc_html( $step ) . '</li>';
		}
		echo '</ol>';
		if ( '' !== $more ) {
			echo '<p class="pr-howto__more"><a href="' . esc_url( $more ) . '">' . esc_html__( 'Read the full guide', 'publishrank' ) . '</a></p>';
		}
		echo '</div></div>';
	}

	/** Print the hint that belongs to a PublishRank screen, when one is written for it. */
	public static function auto( $page ) {
		$all = self::library();
		if ( isset( $all[ $page ] ) ) {
			self::render( $page, $all[ $page ][0], $all[ $page ][1], Branding::page_url( 'publishrank-documentation' ) );
		}
	}

	/** @return array<string,array{0:string,1:array<int,string>}> screen slug => title, steps */
	public static function library() {
		return array(
			'publishrank-seo-dashboard'      => array(
				__( 'How to use the dashboard', 'publishrank' ),
				array(
					__( 'Start with the cards at the top: they show what needs attention first.', 'publishrank' ),
					__( 'Switch a feature on or off with its switch. The change is saved straight away.', 'publishrank' ),
					__( 'Open “Setup wizard” at any time to review your site details without losing what you already saved.', 'publishrank' ),
				),
			),
			'publishrank-seo-settings'       => array(
				__( 'How to use Settings', 'publishrank' ),
				array(
					__( 'Pick a section on the left. Each section covers one topic, such as titles, social sharing or sitemaps.', 'publishrank' ),
					__( 'Change what you need, then press Save at the bottom of that section.', 'publishrank' ),
					__( 'The small ? next to a setting explains it in one or two sentences.', 'publishrank' ),
				),
			),
			'publishrank-schema-studio'      => array(
				__( 'How to use Schema Studio', 'publishrank' ),
				array(
					__( 'Stay in Simple mode to answer a few plain questions; switch to Advanced to edit every property or the JSON-LD itself.', 'publishrank' ),
					__( 'Choose a ready-made template, or start from any Schema.org type.', 'publishrank' ),
					__( 'Pick one of your own pages under “Preview with” to see the real output for it.', 'publishrank' ),
					__( 'Green means valid Schema.org. The Google line tells you separately whether a rich result is possible.', 'publishrank' ),
					__( 'Switch the template on and save. Nothing changes on your site before that.', 'publishrank' ),
				),
			),
			'publishrank-access-shield'      => array(
				__( 'How to use Access Shield', 'publishrank' ),
				array(
					__( 'To hide the sign-in page, type a private address (at least 6 characters) and switch “Private login address” on.', 'publishrank' ),
					__( 'Write the new address down or bookmark it before you save. wp-login.php and wp-admin then answer “not found” to signed-out visitors.', 'publishrank' ),
					__( 'After saving you have 10 minutes to confirm the new address works; otherwise the change is undone for you.', 'publishrank' ),
					__( 'Locked out? Add define( \'PUBLISHRANK_DISABLE_ACCESS_SHIELD\', true ); to wp-config.php to sign in the normal way.', 'publishrank' ),
				),
			),
			'publishrank-seo-redirects'      => array(
				__( 'How to use Redirects', 'publishrank' ),
				array(
					__( 'Enter the old address under “From” and the new address under “To”.', 'publishrank' ),
					__( 'Keep “301 Moved permanently” unless the move is temporary.', 'publishrank' ),
					__( 'Use the tester to check where an address leads before you rely on it.', 'publishrank' ),
				),
			),
			'publishrank-seo-404'            => array(
				__( 'How to use the 404 monitor', 'publishrank' ),
				array(
					__( 'The list shows addresses visitors asked for that do not exist.', 'publishrank' ),
					__( 'Create a redirect for an address that should lead somewhere, or ignore it when it is only a bot guessing.', 'publishrank' ),
				),
			),
			'publishrank-breadcrumbs'        => array(
				__( 'How to use Breadcrumbs', 'publishrank' ),
				array(
					__( 'Choose a look and check the preview, including the phone preview.', 'publishrank' ),
					__( 'Choose where the trail appears, or place it yourself with the block or the shortcode.', 'publishrank' ),
					__( 'Save. The same trail is used for visitors and for the BreadcrumbList data.', 'publishrank' ),
				),
			),
			'publishrank-sitemap-health'     => array(
				__( 'How to use Sitemaps', 'publishrank' ),
				array(
					__( 'Open your sitemap with the link at the top to see what search engines receive.', 'publishrank' ),
					__( 'Choose which content types are included, then save.', 'publishrank' ),
					__( 'Submit the sitemap address once in Google Search Console and Bing Webmaster Tools.', 'publishrank' ),
				),
			),
			'publishrank-seo-robots'         => array(
				__( 'How to use robots.txt', 'publishrank' ),
				array(
					__( 'The preview shows the file search engines will read.', 'publishrank' ),
					__( 'Add rules only for areas you really want to keep crawlers out of; a wrong rule can hide your whole site.', 'publishrank' ),
					__( 'Use the tester to check an address against your rules before saving.', 'publishrank' ),
				),
			),
			'publishrank-local-seo'          => array(
				__( 'How to use Local SEO', 'publishrank' ),
				array(
					__( 'Enter the business name, address and phone number exactly as they appear on your Google Business Profile.', 'publishrank' ),
					__( 'Add opening hours and, if you have more than one branch, each location.', 'publishrank' ),
					__( 'Check the live preview, then save.', 'publishrank' ),
				),
			),
			'publishrank-traffic-guard'      => array(
				__( 'How to use Traffic Guard', 'publishrank' ),
				array(
					__( 'Begin in Monitor mode: it only records what would be blocked.', 'publishrank' ),
					__( 'Review the event log for a few days, then switch to Enforce.', 'publishrank' ),
					__( 'Use the rule tester before adding a rule of your own.', 'publishrank' ),
				),
			),
			'publishrank-onboarding'         => array(
				__( 'How to use the setup wizard', 'publishrank' ),
				array(
					__( 'Answer one step at a time. “Skip this step” leaves that part exactly as it is.', 'publishrank' ),
					__( 'Fields already hold your saved values. Nothing is replaced until you press “Save and continue”.', 'publishrank' ),
					__( 'You can come back to any step later from the dashboard.', 'publishrank' ),
				),
			),
			'publishrank-action-centre'      => array(
				__( 'How to use the Action Centre', 'publishrank' ),
				array(
					__( 'Work from the top: items are sorted by how much they are likely to help.', 'publishrank' ),
					__( 'Open an item to read why it matters and what to change.', 'publishrank' ),
					__( 'Mark it done or dismiss it so the list stays short.', 'publishrank' ),
				),
			),
			'publishrank-seo-internal-links' => array(
				__( 'How to use Internal Links', 'publishrank' ),
				array(
					__( 'Run the scan once so PublishRank knows how your pages link to each other.', 'publishrank' ),
					__( 'Open “Orphaned content” to find pages nothing links to.', 'publishrank' ),
					__( 'Use the suggestions inside the editor to add links while you write.', 'publishrank' ),
				),
			),
			'publishrank-llms-txt'           => array(
				__( 'How to use llms.txt', 'publishrank' ),
				array(
					__( 'Switch the file on and choose which content it lists.', 'publishrank' ),
					__( 'Open the preview to read the file exactly as an AI assistant receives it.', 'publishrank' ),
				),
			),
			'publishrank-indexnow'           => array(
				__( 'How to use IndexNow', 'publishrank' ),
				array(
					__( 'Switch IndexNow on. A key is created for you.', 'publishrank' ),
					__( 'From then on, new and updated pages are announced to Bing, Yandex and other IndexNow search engines automatically.', 'publishrank' ),
					__( 'The log shows whether each announcement was accepted.', 'publishrank' ),
				),
			),
			'publishrank-verification'       => array(
				__( 'How to verify your site', 'publishrank' ),
				array(
					__( 'In Google Search Console or Bing Webmaster Tools choose the “HTML tag” method and copy the code.', 'publishrank' ),
					__( 'Paste it here and save, then press Verify in that tool.', 'publishrank' ),
				),
			),
			'publishrank-modules'            => array(
				__( 'How to use Features', 'publishrank' ),
				array(
					__( 'Each card is one feature. Switch off what you do not use to keep the menu short.', 'publishrank' ),
					__( 'Switching a feature off keeps its settings; switch it on again and they are back.', 'publishrank' ),
				),
			),
		);
	}
}
