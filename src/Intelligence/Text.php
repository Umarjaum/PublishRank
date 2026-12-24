<?php
/**
 * Pure text helpers shared by the 3.1 intelligence modules. No WordPress calls: unit-testable on plain PHP 7.4+.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

final class Text {
	public static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $text, 'UTF-8' ) : strtolower( (string) $text );
	}

	public static function len( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $text, 'UTF-8' ) : strlen( (string) $text );
	}

	public static function cut( $text, $length ) {
		$text = (string) $text;
		if ( self::len( $text ) <= $length ) {
			return $text;
		}
		return rtrim( function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $length - 1, 'UTF-8' ) : substr( $text, 0, $length - 1 ) ) . '…';
	}

	/** Strip tags and collapse whitespace without WordPress. */
	public static function plain( $html ) {
		$text = preg_replace( '/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', (string) $html );
		$text = preg_replace( '/<[^>]+>/', ' ', (string) $text );
		$text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/** @return string[] lower-cased word tokens (letters and digits, any script). */
	public static function tokens( $text ) {
		if ( ! preg_match_all( '/[\p{L}\p{N}]+(?:[\'’\-][\p{L}\p{N}]+)*/u', self::lower( $text ), $m ) ) {
			return array();
		}
		return $m[0];
	}

	/** Very light English stemmer: good enough to match singular/plural and verb endings. */
	public static function stem( $word ) {
		$w = (string) $word;
		if ( strlen( $w ) < 4 || preg_match( '/[^a-z]/', $w ) ) {
			return $w;
		}
		foreach ( array( 'ization' => 'ize', 'ational' => 'ate', 'iveness' => 'ive', 'fulness' => 'ful', 'ments' => 'ment', 'ingly' => '', 'edly' => '', 'ies' => 'y', 'sses' => 'ss', 'ing' => '', 'ed' => '', 'es' => '', 's' => '' ) as $suffix => $to ) {
			$l = strlen( $suffix );
			if ( strlen( $w ) - $l >= 3 && substr( $w, -$l ) === $suffix ) {
				if ( 's' === $suffix && 's' === substr( $w, -2, 1 ) ) {
					continue;
				}
				if ( 'es' === $suffix && ! preg_match( '/(s|x|z|ch|sh)es$/', $w ) ) {
					continue; // "prices" → "price" (handled by the plain "s" rule), "boxes" → "box".
				}
				return substr( $w, 0, -$l ) . $to;
			}
		}
		return $w;
	}

	/** @return array<string,bool> */
	public static function stopwords() {
		static $set = null;
		if ( null === $set ) {
			$set = array_fill_keys( explode( ' ', 'a an and are as at be been but by can could did do does for from had has have he her his how i if in into is it its may more most not of on or our she so than that the their them then there these they this to was we were what when where which who why will with would you your about after all also am any because before being between both each few further here just new now only other out over own same some such too under up very via per vs one two three said says say get got make made' ), true );
		}
		return $set;
	}

	/** @return string[] stems of the content words (stop words removed). */
	public static function content_stems( $text ) {
		$stop = self::stopwords();
		$out  = array();
		foreach ( self::tokens( $text ) as $t ) {
			if ( isset( $stop[ $t ] ) || ( self::len( $t ) < 3 && ! preg_match( '/^\d+$/', (string) $t ) ) ) {
				continue;
			}
			$out[] = self::stem( $t );
		}
		return $out;
	}

	/** Jaccard similarity of two token lists (0..1). */
	public static function jaccard( array $a, array $b ) {
		$a = array_unique( $a );
		$b = array_unique( $b );
		if ( ! $a || ! $b ) {
			return 0.0;
		}
		$inter = count( array_intersect( $a, $b ) );
		$union = count( $a ) + count( $b ) - $inter;
		return $union ? (float) ( $inter / $union ) : 0.0;
	}

	/** @return string[] */
	public static function sentences( $text ) {
		$parts = preg_split( '/(?<=[.!?؟۔])\s+(?=[\p{Lu}\p{Lo}\p{N}"“‘\'(])/u', trim( (string) $text ) );
		$out   = array();
		foreach ( (array) $parts as $p ) {
			$p = trim( (string) $p );
			if ( '' !== $p ) {
				$out[] = $p;
			}
		}
		return $out;
	}

	/** True when most letters are Latin (capitalisation-based heuristics only make sense then). */
	public static function is_latin( $text ) {
		$letters = preg_match_all( '/\p{L}/u', (string) $text );
		if ( ! $letters ) {
			return true;
		}
		return preg_match_all( '/\p{Latin}/u', (string) $text ) / $letters >= 0.7;
	}

	/** Levenshtein that is safe for multibyte names (falls back to byte distance). */
	public static function distance( $a, $b ) {
		$a = self::lower( $a );
		$b = self::lower( $b );
		if ( strlen( $a ) > 250 || strlen( $b ) > 250 ) {
			return 999;
		}
		return levenshtein( $a, $b );
	}
}
