<?php
/**
 * Schema.org vocabulary used by Schema Studio.
 *
 * Data lives in assets/schema/vocabulary.json, generated from the official schema.org release file
 * (schemaorg-current-https.jsonld). It holds every non-retired class with its parents, the properties
 * that apply to the catalog types (domains, expected ranges, short descriptions), enumeration members,
 * and — separately — Google Search feature notes. Schema.org validity and Google eligibility are kept
 * apart on purpose: valid markup is not a promise of a rich result.
 *
 * @package PublishRankSEO
 */

namespace PublishRankSEO\Schema\Studio;

defined( 'ABSPATH' ) || exit;

final class Vocabulary {

	/** Schema.org data types (values, not entities). */
	const DATATYPES = array( 'Text', 'URL', 'Date', 'DateTime', 'Time', 'Number', 'Integer', 'Float', 'Boolean', 'CssSelectorType', 'XPathType', 'PronounceableText', 'DataType' );

	/** @var array|null */
	private static $data = null;
	/** @var array<string,array<int,string>> */
	private static $anc = array();

	const OVERLAY_OPTION = 'publishrank_schema_vocabulary_overlay';
	const SOURCE_URL     = 'https://schema.org/version/latest/schemaorg-current-https.jsonld';

	/** @return array{types:array,props:array,classes:array,enums:array,excluded:array,version:string} */
	public static function data() {
		if ( null === self::$data ) {
			$file       = PUBLISHRANK_SEO_PATH . 'assets/schema/vocabulary.json';
			$raw        = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
			$decoded    = $raw ? json_decode( $raw, true ) : null;
			self::$data = is_array( $decoded ) ? $decoded : array( 'types' => array(), 'props' => array(), 'classes' => array(), 'enums' => array(), 'excluded' => array(), 'version' => '' );
			// 3.2: types and properties Schema.org added after this plugin version was built (see refresh()).
			$overlay = self::overlay();
			if ( $overlay ) {
				foreach ( array( 'classes', 'props' ) as $k ) {
					foreach ( $overlay[ $k ] as $name => $def ) {
						if ( ! isset( self::$data[ $k ][ $name ] ) ) {
							self::$data[ $k ][ $name ] = $def;
						}
					}
				}
				foreach ( $overlay['enums'] as $enum => $members ) {
					self::$data['enums'][ $enum ] = array_values( array_unique( array_merge( isset( self::$data['enums'][ $enum ] ) ? self::$data['enums'][ $enum ] : array(), $members ) ) );
				}
			}
			self::$data = apply_filters( 'publishrank_schema_vocabulary', self::$data );
		}
		return self::$data;
	}

	/** Additions fetched from schema.org, or null. @return array{classes:array,props:array,enums:array,fetched:string}|null */
	public static function overlay() {
		$o = get_option( self::OVERLAY_OPTION, null );
		if ( ! is_array( $o ) || ! isset( $o['classes'], $o['props'], $o['enums'] ) || ! is_array( $o['classes'] ) || ! is_array( $o['props'] ) || ! is_array( $o['enums'] ) ) {
			return null;
		}
		return $o;
	}

	/**
	 * Download the current Schema.org release and keep what is new compared with the bundled vocabulary.
	 * Only names and structure are stored (class parents, property domains/ranges, a one-sentence
	 * description, enumeration members). Runs only when an administrator asks for it.
	 *
	 * @return array{classes:int,props:int,enums:int,fetched:string}|\WP_Error
	 */
	public static function refresh() {
		$res = wp_remote_get( self::SOURCE_URL, array( 'timeout' => 30, 'limit_response_size' => 6 * MB_IN_BYTES ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			/* translators: %d: HTTP status code */
			return new \WP_Error( 'publishrank_vocab_http', sprintf( __( 'schema.org answered with status %d. Try again later.', 'publishrank' ), (int) wp_remote_retrieve_response_code( $res ) ) );
		}
		$doc = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $doc ) || empty( $doc['@graph'] ) || ! is_array( $doc['@graph'] ) ) {
			return new \WP_Error( 'publishrank_vocab_format', __( 'The file from schema.org could not be read.', 'publishrank' ) );
		}
		$built = self::parse_release( $doc['@graph'] );
		if ( count( $built['classes'] ) < 500 || count( $built['props'] ) < 1000 ) {
			return new \WP_Error( 'publishrank_vocab_short', __( 'The file from schema.org looks incomplete, so nothing was changed.', 'publishrank' ) );
		}
		// Compare with the bundled file only (not with an earlier overlay).
		delete_option( self::OVERLAY_OPTION );
		self::$data = null;
		self::$anc  = array();
		$base       = self::data();
		$overlay    = array( 'classes' => array(), 'props' => array(), 'enums' => array(), 'fetched' => gmdate( 'Y-m-d' ) );
		foreach ( $built['classes'] as $name => $parents ) {
			if ( ! isset( $base['classes'][ $name ] ) ) {
				$overlay['classes'][ $name ] = $parents;
			}
		}
		foreach ( $built['props'] as $name => $def ) {
			if ( ! isset( $base['props'][ $name ] ) ) {
				$overlay['props'][ $name ] = $def;
			}
		}
		foreach ( $built['enums'] as $enum => $members ) {
			$new = array_values( array_diff( $members, isset( $base['enums'][ $enum ] ) ? $base['enums'][ $enum ] : array() ) );
			if ( $new ) {
				$overlay['enums'][ $enum ] = $new;
			}
		}
		update_option( self::OVERLAY_OPTION, $overlay, false );
		self::$data = null;
		self::$anc  = array();
		return array( 'classes' => count( $overlay['classes'] ), 'props' => count( $overlay['props'] ), 'enums' => count( $overlay['enums'] ), 'fetched' => $overlay['fetched'] );
	}

	/**
	 * Read a schemaorg-current-https.jsonld @graph.
	 *
	 * @param array<int,mixed> $graph
	 * @return array{classes:array<string,array<int,string>>,props:array<string,array>,enums:array<string,array<int,string>>}
	 */
	public static function parse_release( array $graph ) {
		$short = static function ( $id ) {
			$id = is_array( $id ) && isset( $id['@id'] ) ? $id['@id'] : $id;
			$id = is_string( $id ) ? $id : '';
			return 0 === strpos( $id, 'schema:' ) ? substr( $id, 7 ) : ( 0 === strpos( $id, 'https://schema.org/' ) ? substr( $id, 19 ) : '' );
		};
		$list = static function ( $v ) use ( $short ) {
			if ( null === $v ) {
				return array();
			}
			$v   = isset( $v['@id'] ) || ! is_array( $v ) ? array( $v ) : $v;
			$out = array();
			foreach ( $v as $x ) {
				$n = $short( $x );
				if ( '' !== $n && preg_match( '/^[A-Za-z][A-Za-z0-9]{0,80}$/', $n ) ) {
					$out[] = $n;
				}
			}
			return $out;
		};
		$classes = array();
		$props   = array();
		$others  = array();
		foreach ( $graph as $node ) {
			if ( ! is_array( $node ) || empty( $node['@id'] ) || isset( $node['schema:supersededBy'] ) ) {
				continue;
			}
			$name  = $short( $node['@id'] );
			$types = isset( $node['@type'] ) ? (array) $node['@type'] : array();
			if ( '' === $name || ! preg_match( '/^[A-Za-z][A-Za-z0-9]{0,80}$/', $name ) ) {
				continue;
			}
			if ( in_array( 'rdfs:Class', $types, true ) ) {
				$classes[ $name ] = $list( isset( $node['rdfs:subClassOf'] ) ? $node['rdfs:subClassOf'] : null );
			} elseif ( in_array( 'rdf:Property', $types, true ) ) {
				$c = isset( $node['rdfs:comment'] ) ? $node['rdfs:comment'] : '';
				$c = is_array( $c ) ? (string) ( isset( $c['@value'] ) ? $c['@value'] : '' ) : (string) $c;
				$c = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( str_replace( '\\n', ' ', $c ) ) ) );
				if ( preg_match( '/^(.{20,220}?[.!?])(\s|$)/u', $c, $m ) ) {
					$c = $m[1];
				}
				$def = array( 'd' => $list( isset( $node['schema:domainIncludes'] ) ? $node['schema:domainIncludes'] : null ), 'r' => $list( isset( $node['schema:rangeIncludes'] ) ? $node['schema:rangeIncludes'] : null ), 'c' => function_exists( 'mb_substr' ) ? mb_substr( $c, 0, 240 ) : substr( $c, 0, 240 ) );
				$part = isset( $node['schema:isPartOf']['@id'] ) ? (string) $node['schema:isPartOf']['@id'] : '';
				if ( false !== strpos( $part, 'pending.schema.org' ) ) {
					$def['pending'] = 1;
				}
				$props[ $name ] = $def;
			} else {
				foreach ( $types as $t ) {
					$tn = $short( $t );
					if ( '' !== $tn ) {
						$others[ $tn ][] = $name;
					}
				}
			}
		}
		$enums = array();
		foreach ( $others as $type => $members ) {
			if ( isset( $classes[ $type ] ) ) {
				$enums[ $type ] = array_values( array_unique( $members ) );
			}
		}
		return array( 'classes' => $classes, 'props' => $props, 'enums' => $enums );
	}

	/** Catalog types offered in the editor. @return array<string,array> */
	public static function catalog() {
		return self::data()['types'];
	}

	/** Whether $type is a schema.org class (any class, not only catalog types). */
	public static function exists( $type ) {
		return is_string( $type ) && isset( self::data()['classes'][ $type ] );
	}

	public static function in_catalog( $type ) {
		return is_string( $type ) && isset( self::data()['types'][ $type ] );
	}

	public static function is_datatype( $type ) {
		return in_array( $type, self::DATATYPES, true );
	}

	/** All superclasses, nearest first. @return array<int,string> */
	public static function ancestors( $type ) {
		$type = (string) $type;
		if ( isset( self::$anc[ $type ] ) ) {
			return self::$anc[ $type ];
		}
		$classes = self::data()['classes'];
		$out     = array();
		$queue   = isset( $classes[ $type ] ) ? (array) $classes[ $type ] : array();
		while ( $queue ) {
			$parent = array_shift( $queue );
			if ( in_array( $parent, $out, true ) ) {
				continue;
			}
			$out[] = $parent;
			if ( isset( $classes[ $parent ] ) ) {
				$queue = array_merge( $queue, (array) $classes[ $parent ] );
			}
		}
		self::$anc[ $type ] = $out;
		return $out;
	}

	/** $type equals $parent or inherits from it. */
	public static function is_a( $type, $parent ) {
		return (string) $type === (string) $parent || in_array( (string) $parent, self::ancestors( $type ), true );
	}

	/** Any of several (multi-typed) types is_a $parent. */
	public static function any_is_a( $types, $parent ) {
		foreach ( (array) $types as $t ) {
			if ( self::is_a( $t, $parent ) ) {
				return true;
			}
		}
		return false;
	}

	/** @return array{d:array,r:array,c:string,pending?:int}|null */
	public static function property( $name ) {
		$props = self::data()['props'];
		return isset( $props[ $name ] ) ? $props[ $name ] : null;
	}

	/** Whether a property is defined for at least one of the given types (directly or by inheritance). */
	public static function applies( $name, $types ) {
		$prop = self::property( $name );
		if ( ! $prop ) {
			return false;
		}
		foreach ( (array) $types as $t ) {
			$chain = array_merge( array( (string) $t ), self::ancestors( $t ) );
			if ( array_intersect( $chain, $prop['d'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Properties for a type, grouped by the class that declares them (nearest first).
	 *
	 * @return array<string,array<string,array>> declaring class => property => definition
	 */
	public static function properties_for( $type ) {
		$chain  = array_merge( array( (string) $type ), self::ancestors( $type ) );
		$groups = array_fill_keys( $chain, array() );
		foreach ( self::data()['props'] as $name => $prop ) {
			foreach ( $chain as $class ) {
				if ( in_array( $class, $prop['d'], true ) ) {
					$groups[ $class ][ $name ] = $prop;
					break;
				}
			}
		}
		foreach ( $groups as $class => $list ) {
			if ( ! $list ) {
				unset( $groups[ $class ] );
			} else {
				ksort( $groups[ $class ] );
				$groups[ $class ] = $groups[ $class ];
			}
		}
		return $groups;
	}

	/** Members of an enumeration (e.g. ItemAvailability => InStock, OutOfStock ...). @return array<int,string> */
	public static function enum_members( $enum ) {
		$enums = self::data()['enums'];
		$out   = isset( $enums[ $enum ] ) ? $enums[ $enum ] : array();
		// Members of sub-enumerations count too (e.g. MedicalSpecialty under Specialty).
		foreach ( $enums as $name => $members ) {
			if ( $name !== $enum && self::is_a( $name, $enum ) ) {
				$out = array_merge( $out, $members );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/** Whether a class is an enumeration. */
	public static function is_enum( $type ) {
		return self::is_a( $type, 'Enumeration' );
	}

	/**
	 * Google Search feature notes for a type: its own entry, otherwise the nearest ancestor's.
	 *
	 * @return array|null
	 */
	public static function google( $type ) {
		$types = self::catalog();
		foreach ( array_merge( array( (string) $type ), self::ancestors( $type ) ) as $t ) {
			if ( isset( $types[ $t ]['google'] ) ) {
				return $types[ $t ]['google'] + array( 'via' => $t );
			}
		}
		return null;
	}

	/** Note for names that are often requested but are not schema.org types. */
	public static function excluded_note( $type ) {
		$ex = self::data()['excluded'];
		return isset( $ex[ $type ] ) ? $ex[ $type ] : '';
	}

	/** Property that replaces a superseded one, or ''. */
	public static function superseded_by( $name ) {
		$s = isset( self::data()['superseded'] ) ? self::data()['superseded'] : array();
		return isset( $s[ $name ] ) ? implode( ', ', (array) $s[ $name ] ) : '';
	}

	public static function version() {
		return (string) self::data()['version'];
	}
}
