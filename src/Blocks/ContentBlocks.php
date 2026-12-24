<?php
/**
 * Content blocks added in 3.0: Table of contents and Key takeaways.
 *
 * Both are server-rendered, need no build step and add no structured data of their own (no rich result
 * exists for them); they help readers and give search engines clear in-page anchors and a summary.
 */
namespace PublishRankSEO\Blocks;

use PublishRankSEO\Core\Branding;

defined( 'ABSPATH' ) || exit;

final class ContentBlocks {
	const TOC       = 'publishrank/toc';
	const TAKEAWAYS = 'publishrank/takeaways';
	const MARKER    = 'publishrank-toc:';
	const MAX_ITEMS = 12;

	public function register() {
		add_action( 'init', array( __CLASS__, 'register_blocks' ), 20 );
		// After do_blocks (priority 9) so headings printed by other blocks are part of the contents list.
		add_filter( 'the_content', array( __CLASS__, 'fill_toc' ), 12 );
	}

	public static function register_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		$ver = Branding::version();
		$stamp = static function ( $rel ) {
			$file = PUBLISHRANK_SEO_PATH . 'assets/' . $rel;
			return file_exists( $file ) ? (string) filemtime( $file ) : '0';
		};
		wp_register_script( 'publishrank-content-blocks', Branding::asset_url( 'js/content-blocks.js' ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-data' ), $ver . '.' . $stamp( 'js/content-blocks.js' ), true );
		wp_register_script( 'publishrank-toc-view', Branding::asset_url( 'js/toc.js' ), array(), $ver . '.' . $stamp( 'js/toc.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_register_style( 'publishrank-content-blocks', Branding::asset_url( 'css/content-blocks.css' ), array(), $ver . '.' . $stamp( 'css/content-blocks.css' ) );
		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'publishrank-content-blocks', 'publishrank', PUBLISHRANK_SEO_PATH . 'languages' );
		}
		$supports = array(
			'align'      => array( 'wide', 'full' ),
			'anchor'     => true,
			'html'       => false,
			'spacing'    => array( 'margin' => true ),
			'typography' => array( 'fontSize' => true ),
		);
		register_block_type(
			self::TOC,
			array(
				'api_version'     => 3,
				'title'           => __( 'Table of contents', 'publishrank' ),
				'category'        => 'widgets',
				'description'     => __( 'Jump links to the headings of this page. The list is built from the published headings, so it never goes out of date.', 'publishrank' ),
				'icon'            => 'list-view',
				'keywords'        => array( 'toc', 'contents', 'jump links', 'headings', 'seo' ),
				'editor_script'   => 'publishrank-content-blocks',
				'style'           => 'publishrank-content-blocks',
				'render_callback' => array( __CLASS__, 'render_toc' ),
				'supports'        => $supports,
				'attributes'      => array(
					'title'       => array( 'type' => 'string', 'default' => '' ),
					'maxLevel'    => array( 'type' => 'integer', 'default' => 3 ),
					'numbered'    => array( 'type' => 'boolean', 'default' => true ),
					'collapsible' => array( 'type' => 'boolean', 'default' => false ),
					'collapsed'   => array( 'type' => 'boolean', 'default' => false ),
					'highlight'   => array( 'type' => 'boolean', 'default' => true ),
				),
			)
		);
		register_block_type(
			self::TAKEAWAYS,
			array(
				'api_version'     => 3,
				'title'           => __( 'Key takeaways', 'publishrank' ),
				'category'        => 'widgets',
				'description'     => __( 'A short summary box for the top of an article: the main points in a few lines.', 'publishrank' ),
				'icon'            => 'yes-alt',
				'keywords'        => array( 'summary', 'tldr', 'key points', 'takeaways', 'seo' ),
				'editor_script'   => 'publishrank-content-blocks',
				'style'           => 'publishrank-content-blocks',
				'render_callback' => array( __CLASS__, 'render_takeaways' ),
				'supports'        => $supports,
				'attributes'      => array(
					'title'  => array( 'type' => 'string', 'default' => '' ),
					'items'  => array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'string' ) ),
					'marker' => array( 'type' => 'string', 'default' => 'check' ),
				),
			)
		);
		foreach ( array( self::TOC, self::TAKEAWAYS ) as $block ) {
			foreach ( array( 'glass' => __( 'Glass', 'publishrank' ), 'aurora' => __( 'Aurora', 'publishrank' ), 'plain' => __( 'Plain', 'publishrank' ) ) as $name => $label ) {
				register_block_style( $block, array( 'name' => $name, 'label' => $label ) );
			}
		}
	}

	/* ------------------------------------------------------------------ Table of contents */

	/** Validated settings shared by the block, the shortcode and the content filter. */
	private static function toc_settings( $attrs ) {
		$attrs = is_array( $attrs ) ? $attrs : array();
		return array(
			'title'       => isset( $attrs['title'] ) ? trim( wp_strip_all_tags( (string) $attrs['title'] ) ) : '',
			'maxLevel'    => isset( $attrs['maxLevel'] ) ? max( 2, min( 4, (int) $attrs['maxLevel'] ) ) : 3,
			'numbered'    => ! isset( $attrs['numbered'] ) || ! empty( $attrs['numbered'] ),
			'collapsible' => ! empty( $attrs['collapsible'] ),
			'collapsed'   => ! empty( $attrs['collapsed'] ),
			'highlight'   => ! isset( $attrs['highlight'] ) || ! empty( $attrs['highlight'] ),
		);
	}

	/**
	 * The block prints only a marker. fill_toc() replaces it once the whole page content exists, so the list
	 * matches the headings readers actually see (including headings printed by other blocks).
	 */
	public static function render_toc( $attrs ) {
		$settings = self::toc_settings( $attrs );
		$wrapper  = function_exists( 'get_block_wrapper_attributes' ) ? (string) get_block_wrapper_attributes() : '';
		$settings['wrapper'] = $wrapper;
		return '<!--' . self::MARKER . base64_encode( (string) wp_json_encode( $settings ) ) . '-->';
	}

	/**
	 * Used by the existing [publishrank_toc] shortcode (SEO\ReadingExperience) when it is given any 3.0 attribute:
	 * [publishrank_toc title="" max_level="2|3|4" numbered="1" collapsible="0" style="glass|aurora|plain"].
	 */
	public static function toc_shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'title' => '', 'max_level' => 3, 'numbered' => '1', 'collapsible' => '0', 'style' => '' ), $atts, 'publishrank_toc' );
		$on   = static function ( $v ) { return in_array( (string) $v, array( '1', 'yes', 'true' ), true ); };
		$style = sanitize_key( (string) $atts['style'] );
		$settings = self::toc_settings( array( 'title' => $atts['title'], 'maxLevel' => (int) $atts['max_level'], 'numbered' => $on( $atts['numbered'] ), 'collapsible' => $on( $atts['collapsible'] ) ) );
		$settings['wrapper'] = in_array( $style, array( 'glass', 'aurora', 'plain' ), true ) ? 'class="is-style-' . $style . '"' : '';
		return '<!--' . self::MARKER . base64_encode( (string) wp_json_encode( $settings ) ) . '-->';
	}

	/**
	 * Give every heading an id and build the nested list.
	 *
	 * @param string $html      Page content.
	 * @param int    $max_level Deepest heading level to list (2-4).
	 * @return array{0:string,1:array<int,array{level:int,id:string,text:string}>} Content with ids, and the headings.
	 */
	public static function collect_headings( $html, $max_level = 3 ) {
		$headings = array();
		$used     = array();
		// Ids already in the content are reserved first, so generated ids never collide with them.
		if ( preg_match_all( '/\sid=(["\'])([^"\']+)\1/i', $html, $ids ) ) {
			foreach ( $ids[2] as $id ) {
				$used[ $id ] = true;
			}
		}
		$html = (string) preg_replace_callback(
			'/<h([2-4])\b([^>]*)>(.*?)<\/h\1>/is',
			static function ( $m ) use ( &$headings, &$used, $max_level ) {
				$level = (int) $m[1];
				$text  = trim( html_entity_decode( wp_strip_all_tags( $m[3] ), ENT_QUOTES, 'UTF-8' ) );
				if ( $level > $max_level || '' === $text || false !== strpos( $m[2], 'publishrank-toc__' ) || false !== strpos( $m[2], 'screen-reader-text' ) ) {
					return $m[0];
				}
				if ( preg_match( '/\sid=(["\'])([^"\']+)\1/i', $m[2], $existing ) ) {
					$id = $existing[2];
					$headings[] = array( 'level' => $level, 'id' => $id, 'text' => $text );
					return $m[0];
				}
				$base = sanitize_title( $text );
				$base = '' !== $base ? substr( $base, 0, 60 ) : 'section';
				$id   = $base;
				$n    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n++;
				}
				$used[ $id ] = true;
				$headings[]  = array( 'level' => $level, 'id' => $id, 'text' => $text );
				return '<h' . $level . ' id="' . esc_attr( $id ) . '"' . $m[2] . '>' . $m[3] . '</h' . $level . '>';
			},
			$html
		);
		return array( $html, $headings );
	}

	public static function fill_toc( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, '<!--' . self::MARKER ) ) {
			return $content;
		}
		if ( ! preg_match_all( '/<!--' . preg_quote( self::MARKER, '/' ) . '([A-Za-z0-9+\/=]+)-->/', $content, $markers, PREG_SET_ORDER ) ) {
			return $content;
		}
		$deepest = 2;
		$parsed  = array();
		foreach ( $markers as $marker ) {
			$settings = json_decode( (string) base64_decode( $marker[1], true ), true );
			$wrapper  = is_array( $settings ) && isset( $settings['wrapper'] ) && is_string( $settings['wrapper'] ) ? $settings['wrapper'] : '';
			$settings = self::toc_settings( $settings );
			$settings['wrapper'] = $wrapper;
			$deepest  = max( $deepest, $settings['maxLevel'] );
			$parsed[ $marker[0] ] = $settings;
		}
		list( $content, $headings ) = self::collect_headings( $content, $deepest );
		foreach ( $parsed as $marker => $settings ) {
			$content = str_replace( $marker, self::toc_markup( $headings, $settings ), $content );
		}
		return $content;
	}

	/** @param array<int,array{level:int,id:string,text:string}> $headings */
	private static function toc_markup( array $headings, array $s ) {
		static $instance = 0;
		$headings = array_values( array_filter( $headings, static function ( $h ) use ( $s ) { return $h['level'] <= $s['maxLevel']; } ) );
		// A contents list for one heading is noise; print nothing.
		if ( count( $headings ) < 2 ) {
			return '';
		}
		wp_enqueue_style( 'publishrank-content-blocks' );
		if ( $s['highlight'] ) {
			wp_enqueue_script( 'publishrank-toc-view' );
		}
		$n     = ++$instance;
		$id    = 'publishrank-toc-title-' . $n;
		$title = '' !== $s['title'] ? $s['title'] : __( 'In this article', 'publishrank' );
		$class = 'publishrank-toc' . ( $s['numbered'] ? ' publishrank-toc--numbered' : '' ) . ( $s['highlight'] ? ' publishrank-toc--highlight' : '' );
		$extra = '';
		if ( '' !== $s['wrapper'] && preg_match( '/class="([^"]*)"/', $s['wrapper'], $cm ) ) {
			$class .= ' ' . $cm[1];
			$extra  = trim( (string) preg_replace( '/class="[^"]*"/', '', $s['wrapper'] ) );
		}
		$tag   = $s['numbered'] ? 'ol' : 'ul';
		$base  = min( array_map( static function ( $h ) { return $h['level']; }, $headings ) );
		$list  = '';
		$depth = 0;
		foreach ( $headings as $h ) {
			$level = max( 1, $h['level'] - $base + 1 );
			$level = min( $level, $depth + 1 ); // Never skip a nesting level (an h4 straight after an h2 nests once).
			if ( $level > $depth ) {
				$list .= '<' . $tag . ' class="publishrank-toc__list">';
			} else {
				$list .= '</li>' . str_repeat( '</' . $tag . '></li>', $depth - $level );
			}
			$depth = $level;
			$list .= '<li><a href="#' . esc_attr( $h['id'] ) . '">' . esc_html( $h['text'] ) . '</a>';
		}
		$list .= '</li>' . str_repeat( '</' . $tag . '></li>', max( 0, $depth - 1 ) ) . '</' . $tag . '>';
		$html  = '<nav class="' . esc_attr( $class ) . '"' . ( '' !== $extra ? ' ' . $extra : '' ) . ' aria-labelledby="' . esc_attr( $id ) . '">';
		if ( $s['collapsible'] ) {
			$html .= '<details' . ( $s['collapsed'] ? '' : ' open' ) . '><summary><span class="publishrank-toc__title" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</span><span class="publishrank-toc__chevron" aria-hidden="true"></span></summary>' . $list . '</details>';
		} else {
			$html .= '<p class="publishrank-toc__title" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</p>' . $list;
		}
		return $html . '</nav>';
	}

	/* ------------------------------------------------------------------ Key takeaways */

	public static function render_takeaways( $attrs ) {
		static $instance = 0;
		$attrs = is_array( $attrs ) ? $attrs : array();
		$items = array();
		foreach ( isset( $attrs['items'] ) && is_array( $attrs['items'] ) ? $attrs['items'] : array() as $item ) {
			$item = trim( wp_kses( (string) $item, array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'a' => array( 'href' => true, 'rel' => true, 'target' => true ) ) ) );
			if ( '' !== $item ) {
				$items[] = $item;
			}
		}
		$items = array_slice( $items, 0, self::MAX_ITEMS );
		if ( ! $items ) {
			return '';
		}
		$n      = ++$instance;
		$id     = 'publishrank-takeaways-title-' . $n;
		$title  = isset( $attrs['title'] ) ? trim( wp_strip_all_tags( (string) $attrs['title'] ) ) : '';
		$title  = '' !== $title ? $title : __( 'Key takeaways', 'publishrank' );
		$marker = isset( $attrs['marker'] ) && in_array( $attrs['marker'], array( 'check', 'dot', 'number' ), true ) ? $attrs['marker'] : 'check';
		$class  = 'publishrank-takeaways publishrank-takeaways--' . $marker;
		$wrap   = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => $class ) ) : 'class="' . esc_attr( $class ) . '"';
		$tag    = 'number' === $marker ? 'ol' : 'ul';
		$html   = '<aside ' . $wrap . ' aria-labelledby="' . esc_attr( $id ) . '"><p class="publishrank-takeaways__title" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</p><' . $tag . ' class="publishrank-takeaways__list">';
		foreach ( $items as $item ) {
			$html .= '<li>' . $item . '</li>';
		}
		return $html . '</' . $tag . '></aside>';
	}
}
