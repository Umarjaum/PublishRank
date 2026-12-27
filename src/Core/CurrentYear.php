<?php
/**
 * Automatic current-year values (3.2).
 *
 * One place decides what "this year" is (the site's time zone) and where it may be written:
 *
 *  - year variables: %current_year% in notices, %%currentyear%% in title and description templates,
 *    [publishrank_year] and [publishrank_copyright] in pages, widgets and footers;
 *  - copyright lines typed with a fixed year ("© 2024 Example News") are shown with the current year, and
 *    a range keeps its first year ("© 2019–2024" becomes "© 2019–2027"). The stored setting is not rewritten.
 *
 * What it never touches: an article's publication date, its modified date, its copyrightYear (the year
 * the article was published) or any year inside article text.
 *
 * @package PublishRankSEO
 */

namespace PublishRankSEO\Core;

defined( 'ABSPATH' ) || exit;

final class CurrentYear {

	const OPTION = 'publishrank_auto_year';

	public function register() {
		add_shortcode( 'publishrank_year', array( __CLASS__, 'year_shortcode' ) );
		add_shortcode( 'publishrank_copyright', array( __CLASS__, 'copyright_shortcode' ) );
		// Text widgets and block-theme template parts do not run shortcodes inside plain paragraphs by default.
		add_filter( 'widget_text', array( __CLASS__, 'in_text' ), 9 );
		add_filter( 'render_block', array( __CLASS__, 'in_block' ), 9, 2 );
	}

	/** Four-digit current year in the site's time zone. */
	public static function year() {
		$y = function_exists( 'wp_date' ) ? wp_date( 'Y' ) : gmdate( 'Y' );
		/** Filter: the year PublishRank treats as the current year (for tests). */
		return (string) apply_filters( 'publishrank_current_year', (string) $y );
	}

	/** Whether typed copyright years are kept current. Year variables always work. */
	public static function enabled() {
		return (bool) apply_filters( 'publishrank_auto_year', (bool) get_option( self::OPTION, 1 ) );
	}

	/**
	 * Fill in year variables.
	 *
	 * @param string $text           Text with variables.
	 * @param string $published_year Year the article was published, for %publish_year%; '' outside articles.
	 */
	public static function tokens( $text, $published_year = '' ) {
		$text = (string) $text;
		if ( '' === $text || ( false === strpos( $text, '%' ) && false === strpos( $text, '{{' ) && false === strpos( $text, '[' ) ) ) {
			return $text;
		}
		$now  = self::year();
		$then = '' !== (string) $published_year ? (string) $published_year : $now;
		return str_replace(
			array( '%%currentyear%%', '%%current_year%%', '%%year%%', '%current_year%', '%currentyear%', '{{current_year}}', '{{year}}', '[year]', '[current_year]', '%%publish_year%%', '%publish_year%' ),
			array( $now, $now, $now, $now, $now, $now, $now, $now, $now, $then, $then ),
			$text
		);
	}

	/**
	 * Show a copyright line with the current year when it was typed with an older one.
	 *
	 * Only a year (or year range) that directly follows a copyright mark is changed, so "Founded in 1998"
	 * or a year inside a name stays as it is. A year in the future is left alone.
	 */
	public static function refresh_copyright( $text ) {
		$text = (string) $text;
		if ( '' === $text || ! self::enabled() || ! preg_match( '/\d{4}/', $text ) ) {
			return $text;
		}
		$now = (int) self::year();
		return (string) preg_replace_callback(
			'/((?:©|&copy;|&#169;|\(c\)|copyright)\s*(?:©|&copy;|&#169;|\(c\))?\s*)((?:19|20)\d{2})(\s*(?:-|–|—|&ndash;|&mdash;|to)\s*)?((?:19|20)\d{2})?/iu',
			static function ( $m ) use ( $now ) {
				$first = (int) $m[2];
				$sep   = isset( $m[3] ) ? $m[3] : '';
				$last  = isset( $m[4] ) && '' !== $m[4] ? (int) $m[4] : 0;
				if ( $last ) {
					return $m[1] . $m[2] . $sep . ( $last < $now ? $now : $last );
				}
				// "© 2024 – Example" has a dash but no second year: keep the dash as typed.
				return $m[1] . ( $first < $now ? $now : $first ) . $sep;
			},
			$text
		);
	}

	/** Variables first, then typed years. */
	public static function notice( $text, $published_year = '' ) {
		return self::refresh_copyright( self::tokens( $text, $published_year ) );
	}

	/** [publishrank_year] prints the current year. [publishrank_year from="2019"] prints "2019–2027". */
	public static function year_shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'from' => '' ), is_array( $atts ) ? $atts : array(), 'publishrank_year' );
		$now  = self::year();
		$from = preg_match( '/^(19|20)\d{2}$/', (string) $atts['from'] ) ? (string) $atts['from'] : '';
		return esc_html( '' !== $from && (int) $from < (int) $now ? $from . '–' . $now : $now );
	}

	/** [publishrank_copyright] prints "© 2027 Site name". Attributes: from="2019", holder="Name", text="All rights reserved." */
	public static function copyright_shortcode( $atts = array() ) {
		$atts   = shortcode_atts( array( 'from' => '', 'holder' => '', 'text' => '' ), is_array( $atts ) ? $atts : array(), 'publishrank_copyright' );
		$holder = '' !== trim( (string) $atts['holder'] ) ? (string) $atts['holder'] : (string) get_option( 'publishrank_identity_copyright_holder', '' );
		if ( '' === trim( $holder ) ) {
			$holder = (string) get_option( 'publishrank_seo_publisher_name', '' );
		}
		if ( '' === trim( $holder ) ) {
			$holder = (string) get_bloginfo( 'name' );
		}
		$line = '© ' . self::year_shortcode( array( 'from' => $atts['from'] ) ) . ' ' . esc_html( wp_strip_all_tags( $holder ) );
		if ( '' !== trim( (string) $atts['text'] ) ) {
			$line .= '. ' . esc_html( wp_strip_all_tags( (string) $atts['text'] ) );
		}
		return '<span class="publishrank-copyright">' . $line . '</span>';
	}

	/** Run the two year shortcodes where WordPress would print them as plain text. */
	public static function in_text( $text ) {
		if ( ! is_string( $text ) || false === strpos( $text, '[publishrank_' ) ) {
			return $text;
		}
		return (string) preg_replace_callback(
			'/\[(publishrank_year|publishrank_copyright)(\s[^\]]*)?\]/',
			static function ( $m ) {
				$atts = isset( $m[2] ) ? shortcode_parse_atts( trim( html_entity_decode( $m[2], ENT_QUOTES ) ) ) : array();
				$atts = is_array( $atts ) ? $atts : array();
				return 'publishrank_year' === $m[1] ? self::year_shortcode( $atts ) : self::copyright_shortcode( $atts );
			},
			$text
		);
	}

	public static function in_block( $html, $block = array() ) {
		$name = is_array( $block ) && isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( ! in_array( $name, array( 'core/paragraph', 'core/heading', 'core/list-item', 'core/site-tagline' ), true ) ) {
			return $html;
		}
		return self::in_text( $html );
	}
}
