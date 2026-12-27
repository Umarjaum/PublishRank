<?php
/**
 * Site Navigation SEO.
 *
 * Lets administrators mark the pages that matter most (About, Contact, Services, editorial policies,
 * locations, legal and trust pages, key landing pages) and then:
 *  - describes them on the homepage as a schema.org SiteNavigationElement list and as `significantLink`
 *    of the homepage WebPage node (only real, published, indexable pages; nothing is invented);
 *  - audits each one: indexable, expected in the XML sitemap, linked from a menu, internal links
 *    pointing to it, canonical consistency, title and description;
 *  - lists orphaned content from the content graph.
 *
 * It does not and cannot force search engines to show sitelinks. A clear hierarchy, consistent internal
 * links, breadcrumbs and descriptive titles only make relevant sitelinks more likely.
 *
 * @package PublishRankSEO
 */

namespace PublishRankSEO\SEO;

use PublishRankSEO\Meta\PostMeta;

defined( 'ABSPATH' ) || exit;

final class SiteNavigation {

	const OPTION = 'publishrank_site_navigation';

	/** Limit of important pages in releases before 3.2; kept for code that still reads it. */
	const MAX_PAGES = 12;
	/** 3.2: limits of the navigation builder. */
	const MAX_GROUPS = 6;
	const MAX_ITEMS  = 40;
	const MAX_DEPTH  = 2;

	/** @return array<string,string> role => label */
	public static function roles() {
		return array(
			'about'      => __( 'About', 'publishrank' ),
			'contact'    => __( 'Contact', 'publishrank' ),
			'services'   => __( 'Services', 'publishrank' ),
			'products'   => __( 'Products', 'publishrank' ),
			'category'   => __( 'Category hub', 'publishrank' ),
			'editorial'  => __( 'Editorial policy', 'publishrank' ),
			'authors'    => __( 'Authors / team', 'publishrank' ),
			'location'   => __( 'Business location', 'publishrank' ),
			'landing'    => __( 'Landing page', 'publishrank' ),
			'legal'      => __( 'Legal / trust', 'publishrank' ),
			'other'      => __( 'Other important page', 'publishrank' ),
		);
	}

	/** One clean navigation item. */
	public static function clean_item( $row ) {
		$row   = is_array( $row ) ? $row : array();
		$type  = isset( $row['type'] ) && 'custom' === $row['type'] ? 'custom' : 'page';
		$role  = isset( $row['role'] ) ? sanitize_key( $row['role'] ) : 'other';
		$label = isset( $row['label'] ) ? trim( sanitize_text_field( (string) $row['label'] ) ) : '';
		return array(
			'type'  => $type,
			'id'    => 'page' === $type && isset( $row['id'] ) ? absint( $row['id'] ) : 0,
			'url'   => 'custom' === $type && isset( $row['url'] ) ? self::clean_url( $row['url'] ) : '',
			'label' => function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 120 ) : substr( $label, 0, 120 ),
			'role'  => isset( self::roles()[ $role ] ) ? $role : 'other',
			'depth' => isset( $row['depth'] ) ? max( 0, min( self::MAX_DEPTH, (int) $row['depth'] ) ) : 0,
		);
	}

	/** A full http(s) address, or a path on this site that starts with "/". Anything else is ''. */
	public static function clean_url( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		if ( '/' === $raw[0] && ( ! isset( $raw[1] ) || '/' !== $raw[1] ) ) {
			$raw = home_url( $raw );
		}
		if ( ! preg_match( '#^https?://[^\s/?\#]+\.?[^\s]*$#i', $raw ) ) {
			return '';
		}
		$host = (string) wp_parse_url( $raw, PHP_URL_HOST );
		if ( '' === $host || ! preg_match( '/^(localhost|[a-z0-9\x{00a1}-\x{ffff}]([a-z0-9\x{00a1}-\x{ffff}\-]*[a-z0-9\x{00a1}-\x{ffff}])?(\.[a-z0-9\x{00a1}-\x{ffff}\-]+)*|\d{1,3}(\.\d{1,3}){3})$/iu', $host ) ) {
			return '';
		}
		return (string) esc_url_raw( $raw, array( 'http', 'https' ) );
	}

	/** Compare two addresses the way a visitor would: host case, "www." and a closing slash do not matter. */
	public static function url_key( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return strtolower( untrailingslashit( (string) $url ) );
		}
		$host = preg_replace( '/^www\./', '', strtolower( $parts['host'] ) );
		$path = isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '';
		return $host . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) . $path . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
	}

	/**
	 * Saved settings. "pages" is the flat list releases before 3.2 used; it is still returned so older
	 * callers keep working. "groups" is the 3.2 navigation builder.
	 *
	 * @return array{pages:array,schema:int,breadcrumbs:int,groups:array}
	 */
	public static function settings() {
		$saved  = get_option( self::OPTION, array() );
		$saved  = is_array( $saved ) ? $saved : array();
		$groups = array();
		if ( isset( $saved['groups'] ) && is_array( $saved['groups'] ) ) {
			foreach ( $saved['groups'] as $g ) {
				$clean = self::clean_group( $g );
				if ( $clean ) {
					$groups[] = $clean;
				}
			}
		} elseif ( ! empty( $saved['pages'] ) && is_array( $saved['pages'] ) ) {
			// Settings saved by 2.21 - 3.1: one list of pages. Shown as the first group with the same schema name.
			$items = array();
			foreach ( $saved['pages'] as $row ) {
				$item = self::clean_item( array( 'type' => 'page', 'id' => $row['id'] ?? 0, 'role' => $row['role'] ?? 'other' ) );
				if ( $item['id'] ) {
					$items[] = $item;
				}
			}
			$groups[] = array( 'id' => 'main', 'name' => __( 'Site navigation', 'publishrank' ), 'source' => 'custom', 'menu' => 0, 'items' => $items );
		}
		$groups = array_slice( $groups, 0, self::MAX_GROUPS );
		$pages  = array();
		$seen   = array();
		foreach ( $groups as $g ) {
			foreach ( $g['items'] as $item ) {
				if ( 'page' === $item['type'] && $item['id'] && ! isset( $seen[ $item['id'] ] ) ) {
					$seen[ $item['id'] ] = true;
					$pages[]             = array( 'id' => $item['id'], 'role' => $item['role'] );
				}
			}
		}
		return array(
			'pages'       => $pages,
			'schema'      => isset( $saved['schema'] ) ? (int) (bool) $saved['schema'] : 1,
			'breadcrumbs' => isset( $saved['breadcrumbs'] ) ? (int) (bool) $saved['breadcrumbs'] : 0,
			'groups'      => $groups,
		);
	}

	/** @return array|null */
	public static function clean_group( $g ) {
		if ( ! is_array( $g ) ) {
			return null;
		}
		$id    = isset( $g['id'] ) ? sanitize_key( $g['id'] ) : '';
		$name  = isset( $g['name'] ) ? trim( sanitize_text_field( (string) $g['name'] ) ) : '';
		$items = array();
		foreach ( isset( $g['items'] ) && is_array( $g['items'] ) ? $g['items'] : array() as $row ) {
			$item = self::clean_item( $row );
			if ( ( 'page' === $item['type'] && $item['id'] ) || ( 'custom' === $item['type'] && '' !== $item['url'] ) ) {
				$items[] = $item;
			}
		}
		$items = array_slice( $items, 0, self::MAX_ITEMS );
		// An item can only sit one level below the item before it.
		$prev = -1;
		foreach ( $items as $i => $item ) {
			$items[ $i ]['depth'] = min( $item['depth'], $prev + 1 );
			$prev                 = $items[ $i ]['depth'];
		}
		return array(
			'id'     => '' !== $id ? $id : 'main',
			'name'   => '' !== $name ? ( function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 80 ) : substr( $name, 0, 80 ) ) : __( 'Site navigation', 'publishrank' ),
			'source' => isset( $g['source'] ) && 'menu' === $g['source'] ? 'menu' : 'custom',
			'menu'   => isset( $g['menu'] ) ? absint( $g['menu'] ) : 0,
			'items'  => $items,
		);
	}

	public function register() {
		add_filter( 'publishrank_schema_graph', array( $this, 'graph' ), 30 );
		add_filter( 'publishrank_breadcrumb_items', array( $this, 'breadcrumb_labels' ), 20 );
	}

	/**
	 * Resolve a group into what visitors and search engines see.
	 *
	 * Each row: name, url, depth, role, post (WP_Post|null), live (bool), reason (why it is left out),
	 * custom_label (bool: the name was typed by the user rather than taken from the page title).
	 *
	 * @return array<int,array>
	 */
	public static function resolve_group( array $group ) {
		$rows = array();
		if ( 'menu' === $group['source'] ) {
			$items = $group['menu'] ? wp_get_nav_menu_items( $group['menu'] ) : array();
			$depth = array();
			foreach ( is_array( $items ) ? $items : array() as $item ) {
				$parent              = (int) $item->menu_item_parent;
				$d                   = $parent && isset( $depth[ $parent ] ) ? min( self::MAX_DEPTH, $depth[ $parent ] + 1 ) : 0;
				$depth[ $item->ID ]  = $d;
				$post                = 'post_type' === $item->type ? get_post( (int) $item->object_id ) : null;
				$name                = trim( wp_strip_all_tags( (string) $item->title ) );
				$url                 = (string) $item->url;
				$row                 = array( 'name' => $name, 'url' => $url, 'depth' => $d, 'role' => 'other', 'post' => $post instanceof \WP_Post ? $post : null, 'live' => true, 'reason' => '', 'custom_label' => $post instanceof \WP_Post && $name !== trim( wp_strip_all_tags( get_the_title( $post ) ) ) );
				if ( '' === $name || ! preg_match( '#^https?://#i', $url ) ) {
					$row['live']   = false;
					$row['reason'] = __( 'This menu item has no name or no full address.', 'publishrank' );
				} elseif ( $row['post'] ) {
					$row['reason'] = self::post_block_reason( $row['post'] );
					$row['live']   = '' === $row['reason'];
				}
				$rows[] = $row;
			}
			return array_slice( $rows, 0, self::MAX_ITEMS );
		}
		foreach ( $group['items'] as $item ) {
			if ( 'page' === $item['type'] ) {
				$post = get_post( $item['id'] );
				if ( ! $post instanceof \WP_Post ) {
					continue;
				}
				$reason = self::post_block_reason( $post );
				$rows[] = array(
					'name'         => '' !== $item['label'] ? $item['label'] : trim( wp_strip_all_tags( get_the_title( $post ) ) ),
					'url'          => (string) get_permalink( $post ),
					'depth'        => $item['depth'],
					'role'         => $item['role'],
					'post'         => $post,
					'live'         => '' === $reason,
					'reason'       => $reason,
					'custom_label' => '' !== $item['label'],
				);
			} else {
				$rows[] = array(
					'name'         => $item['label'],
					'url'          => $item['url'],
					'depth'        => $item['depth'],
					'role'         => 'other',
					'post'         => null,
					'live'         => '' !== $item['label'] && '' !== $item['url'],
					'reason'       => '' === $item['label'] ? __( 'A custom link needs a name.', 'publishrank' ) : '',
					'custom_label' => true,
				);
			}
		}
		return $rows;
	}

	/** Why a page is left out of the homepage schema ('' = it is included). */
	public static function post_block_reason( \WP_Post $post ) {
		if ( 'publish' !== $post->post_status ) {
			return __( 'Not published yet.', 'publishrank' );
		}
		if ( '' !== $post->post_password ) {
			return __( 'Password protected.', 'publishrank' );
		}
		if ( ! is_post_type_viewable( $post->post_type ) ) {
			return __( 'This content type has no public page.', 'publishrank' );
		}
		if ( ! self::indexable( $post->ID ) ) {
			return __( 'Set to noindex.', 'publishrank' );
		}
		return '';
	}

	/** Published, public, indexable important pages in their saved order. @return array<int,array{post:\WP_Post,role:string,name:string}> */
	public static function live_pages() {
		$out  = array();
		$seen = array();
		foreach ( self::settings()['groups'] as $group ) {
			foreach ( self::resolve_group( $group ) as $row ) {
				if ( $row['live'] && $row['post'] && ! isset( $seen[ $row['post']->ID ] ) ) {
					$seen[ $row['post']->ID ] = true;
					$out[]                    = array( 'post' => $row['post'], 'role' => $row['role'], 'name' => $row['name'] );
				}
			}
		}
		return $out;
	}

	public static function indexable( $post_id ) {
		$robots = strtolower( (string) get_post_meta( $post_id, PostMeta::ROBOTS, true ) );
		return false === strpos( $robots, 'noindex' );
	}

	/**
	 * Problems in a list of clean items: an address used twice, a custom link without a name.
	 *
	 * @param array<int,array> $items Clean items (see clean_item()).
	 * @return array<int,string> index => message
	 */
	public static function item_problems( array $items ) {
		$out  = array();
		$seen = array();
		foreach ( $items as $i => $item ) {
			if ( 'custom' === $item['type'] && '' === $item['url'] ) {
				$out[ $i ] = __( 'This is not a valid address. Use a full address such as https://example.com/page or a path such as /contact.', 'publishrank' );
				continue;
			}
			if ( 'custom' === $item['type'] && '' === $item['label'] ) {
				$out[ $i ] = __( 'Give this custom link a name.', 'publishrank' );
				continue;
			}
			if ( 'page' === $item['type'] && ! get_post( $item['id'] ) ) {
				$out[ $i ] = __( 'This page no longer exists.', 'publishrank' );
				continue;
			}
			$key = self::url_key( 'page' === $item['type'] ? (string) get_permalink( $item['id'] ) : $item['url'] );
			if ( isset( $seen[ $key ] ) ) {
				$out[ $i ] = __( 'This address is already in this navigation group.', 'publishrank' );
				continue;
			}
			$seen[ $key ] = true;
		}
		return $out;
	}

	/**
	 * JSON-LD nodes for the homepage, one ItemList per group. Children are nested with hasPart.
	 *
	 * @return array{nodes:array<int,array>,urls:array<int,string>}
	 */
	public static function schema_nodes() {
		$home  = home_url( '/' );
		$nodes = array();
		$urls  = array();
		foreach ( self::settings()['groups'] as $gi => $group ) {
			$rows = array_values( array_filter( self::resolve_group( $group ), static function ( $r ) { return $r['live']; } ) );
			if ( ! $rows ) {
				continue;
			}
			foreach ( $rows as $row ) {
				if ( $row['post'] ) {
					$urls[] = $row['url'];
				}
			}
			$tree = self::tree( $rows );
			$nodes[] = array(
				'@type'           => 'ItemList',
				'@id'             => $home . '#site-navigation' . ( 0 === $gi || 'main' === $group['id'] ? '' : '-' . $group['id'] ),
				'name'            => $group['name'],
				'numberOfItems'   => count( $tree ),
				'itemListElement' => $tree,
			);
		}
		return array( 'nodes' => $nodes, 'urls' => array_values( array_unique( $urls ) ) );
	}

	/** Turn rows with a depth into nested SiteNavigationElement entities. */
	private static function tree( array $rows ) {
		$tree  = array();
		$stack = array(); // depth => reference to the element at that depth.
		foreach ( $rows as $row ) {
			$el = array( '@type' => 'SiteNavigationElement', 'name' => $row['name'], 'url' => $row['url'] );
			$d  = $row['depth'];
			while ( $d > 0 && ! isset( $stack[ $d - 1 ] ) ) {
				--$d; // The parent is not shown (for example noindex): move the item up.
			}
			foreach ( array_keys( $stack ) as $k ) {
				if ( $k >= $d ) {
					unset( $stack[ $k ] );
				}
			}
			if ( 0 === $d ) {
				$el           = array( '@type' => 'SiteNavigationElement', 'position' => count( $tree ) + 1, 'name' => $row['name'], 'url' => $row['url'] );
				$tree[]       = $el;
				$stack[0]     = &$tree[ count( $tree ) - 1 ];
			} else {
				$parent = &$stack[ $d - 1 ];
				if ( ! isset( $parent['hasPart'] ) ) {
					$parent['hasPart'] = array();
				}
				$parent['hasPart'][] = $el;
				$stack[ $d ]         = &$parent['hasPart'][ count( $parent['hasPart'] ) - 1 ];
				unset( $parent );
			}
		}
		unset( $stack );
		return $tree;
	}

	/** Add the navigation lists to the homepage graph. */
	public function graph( $graph ) {
		if ( ! is_array( $graph ) || ! \PublishRankSEO\Meta\MetaGenerator::is_homepage() || is_paged() ) {
			return $graph;
		}
		$s = self::settings();
		if ( ! $s['schema'] ) {
			return $graph;
		}
		$built = self::schema_nodes();
		if ( ! $built['nodes'] ) {
			return $graph;
		}
		$nodes = isset( $graph['@graph'] ) && is_array( $graph['@graph'] ) ? $graph['@graph'] : ( array_values( $graph ) === $graph ? $graph : null );
		if ( null === $nodes ) {
			return $graph;
		}
		if ( $built['urls'] ) {
			foreach ( $nodes as &$node ) {
				if ( is_array( $node ) && isset( $node['@type'] ) && in_array( 'WebPage', (array) $node['@type'], true ) && ! isset( $node['significantLink'] ) ) {
					$node['significantLink'] = $built['urls'];
					break;
				}
			}
			unset( $node );
		}
		foreach ( $built['nodes'] as $list ) {
			$nodes[] = $list;
		}
		if ( isset( $graph['@graph'] ) ) {
			$graph['@graph'] = $nodes;
			return $graph;
		}
		return $nodes;
	}

	/** address key => navigation name, for every item whose name was typed by the user. @return array<string,string> */
	public static function custom_labels() {
		$out = array();
		foreach ( self::settings()['groups'] as $group ) {
			foreach ( self::resolve_group( $group ) as $row ) {
				if ( $row['custom_label'] && '' !== $row['name'] ) {
					$key = self::url_key( $row['url'] );
					if ( ! isset( $out[ $key ] ) ) {
						$out[ $key ] = $row['name'];
					}
				}
			}
		}
		return $out;
	}

	/** Optional: breadcrumbs (visible trail and BreadcrumbList) use the navigation names. */
	public function breadcrumb_labels( $items ) {
		if ( ! is_array( $items ) || ! $items || ! self::settings()['breadcrumbs'] ) {
			return $items;
		}
		$labels = self::custom_labels();
		if ( ! $labels ) {
			return $items;
		}
		foreach ( $items as $i => $item ) {
			if ( is_array( $item ) && ! empty( $item['url'] ) ) {
				$key = self::url_key( $item['url'] );
				if ( isset( $labels[ $key ] ) ) {
					$items[ $i ]['name'] = $labels[ $key ];
				}
			}
		}
		return $items;
	}

	/** Pages whose slug or title suggests an important role. @return array<int,array{id:int,role:string,title:string}> */
	public static function suggestions() {
		$patterns = array(
			'about'     => '/^(about|about-us|who-we-are|our-story|company)$/',
			'contact'   => '/^(contact|contact-us|get-in-touch)$/',
			'services'  => '/^(services|our-services|what-we-do)$/',
			'products'  => '/^(products|shop|store)$/',
			'editorial' => '/(editorial|ethics|corrections|fact-check|standards)/',
			'authors'   => '/^(team|our-team|authors|staff|people)$/',
			'legal'     => '/(privacy|terms|cookie|disclaimer|imprint|legal)/',
			'location'  => '/(location|locations|find-us|visit)/',
		);
		$taken = wp_list_pluck( self::settings()['pages'], 'id' );
		$out   = array();
		foreach ( get_pages( array( 'post_status' => 'publish', 'number' => 300 ) ) as $page ) {
			if ( in_array( (int) $page->ID, $taken, true ) ) {
				continue;
			}
			foreach ( $patterns as $role => $re ) {
				if ( preg_match( $re, (string) $page->post_name ) ) {
					$out[] = array( 'id' => (int) $page->ID, 'role' => $role, 'title' => get_the_title( $page ) );
					break;
				}
			}
		}
		return $out;
	}

	/** Page IDs that appear in any navigation menu. @return array<int,true> */
	public static function menu_targets() {
		$out = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
				if ( isset( $item->object_id ) && 'post_type' === $item->type ) {
					$out[ (int) $item->object_id ] = true;
				}
			}
		}
		return $out;
	}

	/**
	 * Audit one page. Each check: id, ok (bool|null for unknown), label, detail.
	 *
	 * @return array<int,array{id:string,ok:?bool,label:string,detail:string}>
	 */
	public static function audit( \WP_Post $post, array $menus ) {
		$checks    = array();
		$permalink = (string) get_permalink( $post );
		$checks[]  = array( 'id' => 'published', 'ok' => 'publish' === $post->post_status && '' === $post->post_password, 'label' => __( 'Published and public', 'publishrank' ), 'detail' => '' );
		$checks[]  = array( 'id' => 'indexable', 'ok' => self::indexable( $post->ID ), 'label' => __( 'Indexable (no noindex)', 'publishrank' ), 'detail' => '' );
		$types     = array_map( 'trim', explode( ',', (string) get_option( 'publishrank_sitemap_post_types', 'post' ) ) );
		$in_map    = self::indexable( $post->ID ) && ( 'page' === $post->post_type || in_array( $post->post_type, $types, true ) );
		$checks[]  = array( 'id' => 'sitemap', 'ok' => $in_map, 'label' => __( 'Expected in the XML sitemap', 'publishrank' ), 'detail' => '' );
		$checks[]  = array( 'id' => 'menu', 'ok' => isset( $menus[ (int) $post->ID ] ), 'label' => __( 'Linked from a navigation menu', 'publishrank' ), 'detail' => '' );
		$inbound   = null;
		if ( class_exists( '\\PublishRankSEO\\InternalLinks\\Store' ) ) {
			$node = \PublishRankSEO\InternalLinks\Store::node_for_object( $post->ID );
			if ( $node ) {
				$inbound = (int) ( is_object( $node ) ? $node->inbound_count : ( $node['inbound_count'] ?? 0 ) );
			}
		}
		$checks[] = array(
			'id'     => 'inbound',
			'ok'     => null === $inbound ? null : $inbound > 0,
			'label'  => __( 'Internal links point to it', 'publishrank' ),
			/* translators: %d: number of internal links. */
			'detail' => null === $inbound ? __( 'Not scanned yet: run the Content Graph scan.', 'publishrank' ) : sprintf( _n( '%d internal link', '%d internal links', $inbound, 'publishrank' ), $inbound ),
		);
		$canonical = (string) PostMeta::get( $post->ID, PostMeta::CANONICAL, '' );
		$checks[]  = array( 'id' => 'canonical', 'ok' => '' === $canonical || untrailingslashit( $canonical ) === untrailingslashit( $permalink ), 'label' => __( 'Canonical points to itself', 'publishrank' ), 'detail' => '' === $canonical ? '' : $canonical );
		$desc      = (string) PostMeta::get( $post->ID, PostMeta::DESCRIPTION, '' );
		$checks[]  = array( 'id' => 'description', 'ok' => '' !== trim( $desc ) || '' !== trim( (string) $post->post_excerpt ), 'label' => __( 'Has a written meta description or excerpt', 'publishrank' ), 'detail' => '' );
		return $checks;
	}
}
