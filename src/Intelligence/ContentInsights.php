<?php
/**
 * Article Intelligence 2.0 (3.1): transparent, local content analysis.
 *
 * Every finding carries the evidence it was derived from ("why"). Nothing here states a fact about the world:
 * claims are flagged for editorial verification, never judged true or false, and no text, statistic, source or
 * quotation is generated. Pure PHP (no WordPress calls) so it runs in unit tests.
 *
 * @package PublishRankSEO
 */
namespace PublishRankSEO\Intelligence;

final class ContentInsights {
	const WEAK_SECTION_WORDS = 40;
	const DUPLICATE_SIMILARITY = 0.8;

	/** Translate when WordPress is loaded; plain sprintf otherwise (unit tests). */
	private static function t( $text ) {
		return function_exists( '__' ) ? __( $text, 'publishrank' ) : $text; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- literals are passed by every caller and listed in the POT.
	}

	/**
	 * @param array $d title, content (HTML), keyphrase, related (string[]), modified (unix), now (unix).
	 * @return array{findings:array,entities:array,sections:array,stats:array,brief:array,checklist:array,latin:bool}
	 */
	public static function analyze( array $d ) {
		$title     = isset( $d['title'] ) ? trim( (string) $d['title'] ) : '';
		$html      = isset( $d['content'] ) ? (string) $d['content'] : '';
		$keyphrase = isset( $d['keyphrase'] ) ? trim( (string) $d['keyphrase'] ) : '';
		$related   = isset( $d['related'] ) && is_array( $d['related'] ) ? array_values( array_filter( array_map( 'strval', $d['related'] ) ) ) : array();
		$now       = ! empty( $d['now'] ) ? (int) $d['now'] : time();
		$modified  = ! empty( $d['modified'] ) ? (int) $d['modified'] : 0;

		$doc      = self::parse( $html );
		$plain    = Text::plain( $html );
		$latin    = Text::is_latin( $title . ' ' . $plain );
		$findings = array();
		$add      = static function ( $id, $group, $severity, $title_text, $why, $evidence = array(), $fix = '' ) use ( &$findings ) {
			$findings[] = array(
				'id'       => $id,
				'group'    => $group,
				'severity' => $severity,
				'title'    => $title_text,
				'why'      => $why,
				'evidence' => array_values( array_slice( array_map( 'strval', (array) $evidence ), 0, 6 ) ),
				'fix'      => $fix,
			);
		};

		self::check_structure( $doc, $add );
		self::check_coverage( $doc, $title, $keyphrase, $related, $add );
		self::check_repetition( $doc, $plain, $add );
		$entities = $latin ? self::entities( $doc, $title ) : array();
		if ( $latin ) {
			self::check_entities( $entities, $doc, $title, $plain, $add );
		}
		self::check_claims( $doc, $add );
		self::check_dates( $doc, $plain, $modified, $now, $add );
		self::check_intro( $doc, $title, $keyphrase, $add );
		self::check_images( $doc, $add );

		$order = array( 'high' => 0, 'medium' => 1, 'low' => 2, 'info' => 3 );
		usort(
			$findings,
			static function ( $a, $b ) use ( $order ) {
				return $order[ $a['severity'] ] - $order[ $b['severity'] ];
			}
		);
		$words = count( Text::tokens( $plain ) );
		return array(
			'findings'  => $findings,
			'entities'  => array_slice( $entities, 0, 30 ),
			'sections'  => array_map(
				static function ( $s ) {
					return array( 'level' => $s['level'], 'heading' => $s['heading'], 'words' => $s['words'] );
				},
				$doc['sections']
			),
			'stats'     => array(
				'words'      => $words,
				'paragraphs' => count( $doc['paragraphs'] ),
				'headings'   => count( $doc['sections'] ),
				'images'     => count( $doc['images'] ),
				'high'       => count( array_filter( $findings, static function ( $f ) { return 'high' === $f['severity']; } ) ),
				'medium'     => count( array_filter( $findings, static function ( $f ) { return 'medium' === $f['severity']; } ) ),
				'low'        => count( array_filter( $findings, static function ( $f ) { return 'low' === $f['severity'] || 'info' === $f['severity']; } ) ),
			),
			'brief'     => self::brief( $title, $keyphrase, $related, $doc, $entities, $plain ),
			'checklist' => self::checklist( $findings ),
			'latin'     => $latin,
		);
	}

	/* ------------------------------------------------------------------ parsing */

	/** @return array{intro:string[],sections:array,paragraphs:array,images:array} */
	public static function parse( $html ) {
		$html = preg_replace( '/<!--.*?-->/s', '', (string) $html );
		$html = preg_replace( '/<(script|style)\b[^>]*>.*?<\/\1>/is', '', (string) $html );
		// Classic-editor content has bare text separated by blank lines.
		if ( false === stripos( $html, '<p' ) && preg_match( '/\S/', $html ) ) {
			$html = '<p>' . preg_replace( '/\n\s*\n/', '</p><p>', trim( $html ) ) . '</p>';
		}
		$images = array();
		$in_fig = array();
		if ( preg_match_all( '/<figure\b[^>]*>(.*?)<\/figure>/is', $html, $figs ) ) {
			foreach ( $figs[1] as $fig ) {
				if ( preg_match( '/<img\b[^>]*>/i', $fig, $im ) ) {
					$caption  = preg_match( '/<figcaption\b[^>]*>(.*?)<\/figcaption>/is', $fig, $c ) ? Text::plain( $c[1] ) : '';
					$images[] = self::image( $im[0], $caption, true );
					$in_fig[ $im[0] ] = true;
				}
			}
		}
		if ( preg_match_all( '/<img\b[^>]*>/i', $html, $imgs ) ) {
			foreach ( $imgs[0] as $tag ) {
				if ( ! isset( $in_fig[ $tag ] ) ) {
					$images[] = self::image( $tag, '', false );
				}
			}
		}
		$intro      = array();
		$sections   = array();
		$paragraphs = array();
		$current    = -1;
		if ( preg_match_all( '/<(h[1-6]|p|li|blockquote)\b[^>]*>(.*?)<\/\1>/is', $html, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $block ) {
				$tag  = strtolower( $block[1] );
				$text = Text::plain( $block[2] );
				if ( 'h' === $tag[0] && isset( $tag[1] ) && (bool) preg_match( '/^\d+$/', (string) $tag[1] ) ) {
					$sections[] = array( 'level' => (int) $tag[1], 'heading' => $text, 'words' => 0, 'paragraphs' => array() );
					$current    = count( $sections ) - 1;
					continue;
				}
				if ( '' === $text ) {
					continue;
				}
				$has_link     = (bool) preg_match( '/<a\b[^>]*href=/i', $block[2] );
				$paragraphs[] = array( 'text' => $text, 'link' => $has_link, 'section' => $current, 'quote' => 'blockquote' === $tag );
				$count        = count( Text::tokens( $text ) );
				if ( $current < 0 ) {
					$intro[] = $text;
				} else {
					$sections[ $current ]['words']       += $count;
					$sections[ $current ]['paragraphs'][] = $text;
				}
			}
		}
		return array( 'intro' => $intro, 'sections' => $sections, 'paragraphs' => $paragraphs, 'images' => $images );
	}

	private static function image( $tag, $caption, $figure ) {
		$attr = static function ( $name ) use ( $tag ) {
			return preg_match( '/\b' . $name . '\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $tag, $m ) ? html_entity_decode( isset( $m[3] ) && '' !== $m[3] ? $m[3] : $m[2], ENT_QUOTES, 'UTF-8' ) : null;
		};
		$src = (string) $attr( 'src' );
		return array(
			'src'     => $src,
			'file'    => basename( (string) preg_replace( '/[?#].*$/', '', $src ) ),
			'alt'     => $attr( 'alt' ),
			'caption' => $caption,
			'figure'  => $figure,
		);
	}

	/* ------------------------------------------------------------------ checks */

	private static function check_structure( array $doc, $add ) {
		$sections = $doc['sections'];
		if ( ! $sections ) {
			$words = 0;
			foreach ( $doc['paragraphs'] as $p ) {
				$words += count( Text::tokens( $p['text'] ) );
			}
			if ( $words >= 300 ) {
				$add( 'no_headings', 'coverage', 'medium', self::t( 'No subheadings in a long article' ), sprintf( self::t( 'The article has %d words and no H2/H3 headings, so readers and search engines get no outline of what it covers.' ), $words ), array(), self::t( 'Break the text into sections with descriptive H2 headings.' ) );
			}
			return;
		}
		$h1 = array();
		$prev = 0;
		$skips = array();
		foreach ( $sections as $s ) {
			if ( 1 === $s['level'] ) {
				$h1[] = $s['heading'];
			}
			if ( $prev && $s['level'] > $prev + 1 ) {
				$skips[] = sprintf( 'H%d → H%d: “%s”', $prev, $s['level'], Text::cut( $s['heading'], 60 ) );
			}
			$prev = $s['level'];
		}
		if ( $h1 ) {
			$add( 'h1_in_content', 'coverage', 'medium', self::t( 'H1 heading inside the article body' ), self::t( 'Themes print the post title as the page’s H1. An extra H1 in the body gives the page two main headings.' ), $h1, self::t( 'Change it to an H2.' ) );
		}
		if ( $skips ) {
			$add( 'heading_skip', 'coverage', 'low', self::t( 'Heading levels are skipped' ), self::t( 'A heading jumps more than one level down, which breaks the outline used by screen readers and by search engines to understand sub-topics.' ), $skips, self::t( 'Use the next level down (H2 → H3 → H4) without skipping.' ) );
		}
		$vague = array();
		$weak  = array();
		$empty = array();
		$unanswered = array();
		$generic = array_fill_keys( array( 'overview', 'more', 'introduction', 'intro', 'conclusion', 'details', 'background', 'other', 'others', 'misc', 'miscellaneous', 'summary', 'final thoughts', 'read more', 'more information', 'more info', 'information', 'general', 'notes', 'part 1', 'part 2', 'section', 'heading', 'untitled', 'things to know', 'etc', 'update', 'updates' ), true );
		foreach ( $sections as $s ) {
			$h   = $s['heading'];
			$key = trim( Text::lower( preg_replace( '/[^\p{L}\p{N}\s]/u', '', $h ) ) );
			if ( '' === $key ) {
				continue;
			}
			if ( isset( $generic[ $key ] ) ) {
				$vague[] = '“' . $h . '”';
			}
			if ( 0 === $s['words'] ) {
				$empty[] = '“' . Text::cut( $h, 70 ) . '”';
			} elseif ( $s['words'] < self::WEAK_SECTION_WORDS && $s['level'] <= 3 ) {
				$weak[] = sprintf( self::t( '“%1$s” — %2$d words' ), Text::cut( $h, 60 ), $s['words'] );
			}
			if ( preg_match( '/[?؟]\s*$/u', $h ) && $s['words'] > 0 && $s['words'] < 25 ) {
				$unanswered[] = sprintf( self::t( '“%1$s” is followed by only %2$d words' ), Text::cut( $h, 60 ), $s['words'] );
			}
		}
		if ( $vague ) {
			$add( 'vague_headings', 'quality', 'medium', self::t( 'Vague headings' ), self::t( 'These headings would fit any article: they do not tell the reader, or a search engine, what the section is about.' ), $vague, self::t( 'Name the subject of the section in the heading.' ) );
		}
		if ( $empty ) {
			$add( 'empty_sections', 'coverage', 'high', self::t( 'Headings with no text under them' ), self::t( 'A heading is immediately followed by another heading or by the end of the article.' ), $empty, self::t( 'Write the section or remove the heading.' ) );
		}
		if ( $weak ) {
			$add( 'weak_sections', 'coverage', 'medium', self::t( 'Thin sections' ), sprintf( self::t( 'These sections have fewer than %d words, which is rarely enough to cover what the heading promises.' ), self::WEAK_SECTION_WORDS ), $weak, self::t( 'Expand the section, or merge it into a neighbouring one.' ) );
		}
		if ( $unanswered ) {
			$add( 'unanswered_questions', 'coverage', 'medium', self::t( 'Question headings with a very short answer' ), self::t( 'A heading asks a question but the text below it is too short to answer it properly.' ), $unanswered, self::t( 'Answer the question directly in the first sentence, then add the supporting detail.' ) );
		}
	}

	private static function check_coverage( array $doc, $title, $keyphrase, array $related, $add ) {
		$body = array();
		foreach ( $doc['paragraphs'] as $p ) {
			$body = array_merge( $body, Text::content_stems( $p['text'] ) );
		}
		$heads = array();
		foreach ( $doc['sections'] as $s ) {
			$heads = array_merge( $heads, Text::content_stems( $s['heading'] ) );
		}
		$body_set = array_fill_keys( $body, true );
		$all_set  = $body_set + array_fill_keys( $heads, true );
		$missing  = array();
		foreach ( $related as $term ) {
			$stems = Text::content_stems( $term );
			if ( ! $stems ) {
				continue;
			}
			$hit = 0;
			foreach ( $stems as $s ) {
				if ( isset( $all_set[ $s ] ) ) {
					++$hit;
				}
			}
			if ( $hit < count( $stems ) ) {
				$missing[] = $term;
			}
		}
		if ( $missing ) {
			$add( 'related_terms_uncovered', 'coverage', 'medium', self::t( 'Planned sub-topics that the article does not cover' ), self::t( 'These secondary or related keyphrases are saved for this article but their words do not all appear in the text or the headings.' ), $missing, self::t( 'Add a section for each one, or remove the term if it is no longer part of the plan.' ) );
		}
		$title_gaps = array();
		$stop = Text::stopwords();
		foreach ( array_unique( Text::tokens( $title ) ) as $word ) {
			$s = Text::stem( $word );
			if ( ! isset( $stop[ $word ] ) && ! isset( $body_set[ $s ] ) && strlen( $s ) > 3 && ! preg_match( '/^\d+$/', (string) $s ) ) {
				$title_gaps[] = $word; // shown as written in the headline; matched by word stem.
			}
		}
		if ( $title_gaps && count( $body ) >= 40 ) {
			$add( 'title_terms_missing', 'entities', 'medium', self::t( 'Words in the title that never appear in the text' ), self::t( 'The headline promises these subjects, but the body text does not use the words (compared by word stem).' ), $title_gaps, self::t( 'Cover them in the text or adjust the headline so it matches the article.' ) );
		}
		if ( '' !== $keyphrase && $doc['sections'] ) {
			$kp   = array_unique( Text::content_stems( $keyphrase ) );
			$head = array_fill_keys( $heads, true );
			$in   = 0;
			foreach ( $kp as $s ) {
				if ( isset( $head[ $s ] ) ) {
					++$in;
				}
			}
			if ( $kp && 0 === $in ) {
				$add( 'keyphrase_no_heading', 'coverage', 'low', self::t( 'No heading mentions the focus keyphrase' ), sprintf( self::t( 'None of the %1$d headings contains a word from “%2$s”.' ), count( $doc['sections'] ), $keyphrase ), array(), self::t( 'Use the subject naturally in at least one subheading.' ) );
			}
		}
		// Sections that share no vocabulary with the headline, the keyphrase or the rest of the article.
		$topic = array_fill_keys( array_merge( Text::content_stems( $title ), Text::content_stems( $keyphrase ) ), true );
		$freq  = array_count_values( $body );
		arsort( $freq );
		$top = array_fill_keys( array_slice( array_keys( $freq ), 0, 12 ), true );
		$off = array();
		foreach ( $doc['sections'] as $s ) {
			if ( $s['words'] < 60 || count( $doc['sections'] ) < 3 ) {
				continue;
			}
			$stems = array_unique( Text::content_stems( implode( ' ', $s['paragraphs'] ) . ' ' . $s['heading'] ) );
			$hits  = 0;
			foreach ( $stems as $st ) {
				if ( isset( $topic[ $st ] ) || isset( $top[ $st ] ) ) {
					++$hits;
				}
			}
			if ( 0 === $hits ) {
				$off[] = '“' . Text::cut( $s['heading'], 70 ) . '”';
			}
		}
		if ( $off ) {
			$add( 'off_topic_sections', 'coverage', 'low', self::t( 'Sections that may not belong in this article' ), self::t( 'These sections share no key words with the headline, the focus keyphrase or the most used words of the article. This is an inference from vocabulary only — review before changing anything.' ), $off, self::t( 'Check whether the section serves this article, or belongs in its own piece.' ) );
		}
	}

	private static function check_repetition( array $doc, $plain, $add ) {
		$sets = array();
		foreach ( $doc['paragraphs'] as $i => $p ) {
			$tokens = Text::tokens( $p['text'] );
			if ( count( $tokens ) >= 12 ) {
				$sets[ $i ] = $tokens;
			}
		}
		$dupes = array();
		$keys  = array_keys( $sets );
		$n     = min( count( $keys ), 120 ); // bounded: at most 7,140 comparisons.
		for ( $a = 0; $a < $n; $a++ ) {
			for ( $b = $a + 1; $b < $n; $b++ ) {
				$sim = Text::jaccard( $sets[ $keys[ $a ] ], $sets[ $keys[ $b ] ] );
				if ( $sim >= self::DUPLICATE_SIMILARITY ) {
					$dupes[] = sprintf( self::t( 'Paragraphs %1$d and %2$d are %3$d%% alike: “%4$s”' ), $keys[ $a ] + 1, $keys[ $b ] + 1, (int) round( $sim * 100 ), Text::cut( $doc['paragraphs'][ $keys[ $b ] ]['text'], 80 ) );
				}
			}
		}
		if ( $dupes ) {
			$add( 'repeated_paragraphs', 'quality', 'high', self::t( 'Repeated paragraphs' ), self::t( 'Two paragraphs use almost the same words (word-set similarity of 80% or more).' ), $dupes, self::t( 'Keep the stronger version and delete or rewrite the other.' ) );
		}
		$sentences = array();
		foreach ( Text::sentences( $plain ) as $s ) {
			if ( count( Text::tokens( $s ) ) >= 6 ) {
				$k               = implode( ' ', Text::tokens( $s ) );
				$sentences[ $k ] = isset( $sentences[ $k ] ) ? array( $sentences[ $k ][0] + 1, $s ) : array( 1, $s );
			}
		}
		$rep = array();
		foreach ( $sentences as $row ) {
			if ( $row[0] > 1 && ! $dupes ) {
				$rep[] = sprintf( self::t( '%1$d× “%2$s”' ), $row[0], Text::cut( $row[1], 90 ) );
			}
		}
		if ( $rep ) {
			$add( 'repeated_sentences', 'quality', 'medium', self::t( 'Sentences used more than once' ), self::t( 'The same sentence appears word for word in more than one place.' ), $rep, self::t( 'Say it once.' ) );
		}
		$stems = Text::content_stems( $plain );
		$total = count( $stems );
		if ( $total >= 150 ) {
			$over = array();
			foreach ( array_count_values( $stems ) as $stem => $count ) {
				if ( $count >= 8 && $count / $total > 0.045 ) {
					$over[] = sprintf( self::t( '“%1$s” — %2$d times (%3$s%% of the content words)' ), $stem, $count, number_format( $count / $total * 100, 1 ) );
				}
			}
			if ( $over ) {
				$add( 'word_overuse', 'quality', 'low', self::t( 'A word is repeated very often' ), self::t( 'One word makes up more than 4.5% of the content words. Heavy repetition reads as padding and can look like keyword stuffing.' ), $over, self::t( 'Use pronouns, synonyms or restructure sentences.' ) );
			}
		}
	}

	/** @return array<int,array{name:string,count:int,type:string,in_title:bool,in_headings:bool}> */
	public static function entities( array $doc, $title ) {
		$found   = array();
		$starts  = array();
		$collect = static function ( $text, $where ) use ( &$found, &$starts ) {
			foreach ( Text::sentences( $text ) as $sentence ) {
				if ( ! preg_match_all( '/(?<![\p{L}\p{N}])(?:[\p{Lu}][\p{L}\p{N}\'’\-]*)(?:\s+(?:of|the|de|van|al|bin|for|and)\s+(?=[\p{Lu}])|\s+(?=[\p{Lu}]))?(?:[\p{Lu}][\p{L}\p{N}\'’\-]*(?:\s+(?=[\p{Lu}]))?)*/u', $sentence, $m, PREG_OFFSET_CAPTURE ) ) {
					continue;
				}
				foreach ( $m[0] as $hit ) {
					$name = trim( $hit[0] );
					$name = preg_replace( '/[\'’]s$/u', '', $name );
					$name = preg_replace( '/^(The|A|An|In|On|At|But|And|For|As)\s+/u', '', $name );
					if ( preg_match( '/^(Mon|Tues|Wednes|Thurs|Fri|Satur|Sun)day$|^(January|February|March|April|May|June|July|August|September|October|November|December)$/', $name ) ) {
						continue;
					}
					if ( Text::len( $name ) < 2 ) {
						continue;
					}
					$single = false === strpos( $name, ' ' );
					$stop   = Text::stopwords();
					if ( $single && isset( $stop[ Text::lower( $name ) ] ) ) {
						continue;
					}
					if ( $single && 0 === $hit[1] && ! preg_match( '/^[\p{Lu}\p{N}]{2,}$/u', $name ) ) {
						$starts[ $name ] = isset( $starts[ $name ] ) ? $starts[ $name ] + 1 : 1; // sentence-initial: only counted if it also appears mid-sentence.
						continue;
					}
					if ( ! isset( $found[ $name ] ) ) {
						$found[ $name ] = array( 'count' => 0, 'title' => false, 'headings' => false, 'body' => false );
					}
					++$found[ $name ]['count'];
					$found[ $name ][ $where ] = true;
				}
			}
		};
		$collect( $title, 'title' );
		foreach ( $doc['sections'] as $s ) {
			$collect( $s['heading'], 'headings' );
		}
		foreach ( $doc['paragraphs'] as $p ) {
			$collect( $p['text'], 'body' );
		}
		foreach ( $starts as $name => $count ) {
			if ( isset( $found[ $name ] ) ) {
				$found[ $name ]['count'] += $count;
				$found[ $name ]['body']   = true;
			}
		}
		$title_words = preg_split( '/\s+/u', trim( (string) $title ) );
		$capitalised = 0;
		foreach ( (array) $title_words as $w ) {
			if ( preg_match( '/^[\p{Lu}]/u', (string) $w ) ) {
				++$capitalised;
			}
		}
		$title_case = $title_words && $capitalised / count( $title_words ) > 0.6;
		// In the title every word may be capitalised (Title Case): only keep title-only names seen elsewhere.
		$out = array();
		foreach ( $found as $name => $row ) {
			if ( $title_case && $row['title'] && ! $row['body'] && ! $row['headings'] && ! preg_match( '/^[\p{Lu}\p{N}]{2,}$/u', $name ) ) {
				continue;
			}
			$out[] = array(
				'name'        => $name,
				'count'       => $row['count'],
				'type'        => preg_match( '/^[\p{Lu}\p{N}]{2,8}$/u', $name ) ? 'acronym' : ( false !== strpos( $name, ' ' ) ? 'name' : 'term' ),
				'in_title'    => $row['title'],
				'in_headings' => $row['headings'],
				'in_body'     => $row['body'],
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['count'] - $a['count'];
			}
		);
		return $out;
	}

	private static function check_entities( array $entities, array $doc, $title, $plain, $add ) {
		if ( ! $entities ) {
			return;
		}
		$known   = array_fill_keys( explode( ' ', 'US USA UK UN EU AI CEO TV PM FAQ SEO GDP NATO FBI CIA NASA WHO HIV DNA ID IT OK PDF URL API GPS ATM VIP DIY UAE BBC CNN FIFA IMF ICC UAE COVID ISO' ), true );
		$unexp   = array();
		$variant = array();
		$names   = array();
		foreach ( $entities as $e ) {
			$names[] = $e['name'];
			if ( 'acronym' === $e['type'] && ! isset( $known[ $e['name'] ] ) && ! preg_match( '/^\d+$/', (string) $e['name'] ) ) {
				$q = preg_quote( $e['name'], '/' );
				if ( ! preg_match( '/\(\s*' . $q . '\s*\)|' . $q . '\s*\([^)]{6,}\)|' . $q . '\s*[,—–-]\s*(the|a|an)\s/u', $plain ) ) {
					$unexp[] = $e['name'];
				}
			}
		}
		if ( $unexp ) {
			$add( 'acronym_unexplained', 'entities', 'low', self::t( 'Abbreviations that are never spelled out' ), self::t( 'These abbreviations are used but the text never gives the full name next to them, e.g. “Full Name (ABC)”. Readers arriving from search may not know them.' ), $unexp, self::t( 'Spell out the full name the first time it appears.' ) );
		}
		$n = min( count( $names ), 40 );
		for ( $a = 0; $a < $n; $a++ ) {
			for ( $b = $a + 1; $b < $n; $b++ ) {
				$x = $names[ $a ];
				$y = $names[ $b ];
				// Compare the last two words, so “Chief Minister Maryam Nawaz” and “Mariam Nawaz” are still matched.
				$xt = explode( ' ', $x );
				$yt = explode( ' ', $y );
				if ( count( $xt ) >= 2 && count( $yt ) >= 2 ) {
					$x = implode( ' ', array_slice( $xt, -2 ) );
					$y = implode( ' ', array_slice( $yt, -2 ) );
					if ( $x === $y ) {
						continue;
					}
				}
				if ( Text::lower( $x ) === Text::lower( $y ) && $x !== $y ) {
					$variant[] = sprintf( self::t( '“%1$s” and “%2$s” (different capitalisation)' ), $x, $y );
					continue;
				}
				if ( Text::len( $x ) < 6 || Text::len( $y ) < 6 || abs( Text::len( $x ) - Text::len( $y ) ) > 2 ) {
					continue;
				}
				// A longer name that simply contains the shorter one ("Maryam Nawaz" / "Nawaz") is normal usage.
				if ( false !== stripos( $x, $y ) || false !== stripos( $y, $x ) ) {
					continue;
				}
				$dist = Text::distance( $x, $y );
				if ( $dist > 0 && $dist <= 2 && count( explode( ' ', $x ) ) === count( explode( ' ', $y ) ) ) {
					$variant[] = sprintf( self::t( '“%1$s” and “%2$s” (differ by %3$d characters)' ), $x, $y, $dist );
				}
			}
		}
		if ( $variant ) {
			$add( 'name_variants', 'entities', 'high', self::t( 'A name may be written in two different ways' ), self::t( 'Two capitalised names in the article are almost identical. This is often a typo in a person, place or organisation name — but they may be two different names, so check before changing.' ), $variant, self::t( 'Check the correct spelling against your source and use it everywhere.' ) );
		}
		$title_only = array();
		$primary    = null;
		foreach ( $entities as $e ) {
			if ( $e['in_title'] && empty( $e['in_body'] ) ) {
				$title_only[] = $e['name'];
			}
			if ( null === $primary && ! empty( $e['in_body'] ) && $e['count'] >= 3 ) {
				$primary = $e;
			}
		}
		if ( $title_only ) {
			$add( 'title_entity_missing', 'entities', 'medium', self::t( 'Names in the headline that the text never mentions' ), self::t( 'The headline names these people, places or organisations, but the same name does not appear in the article body.' ), $title_only, self::t( 'Mention them in the text, or correct the headline.' ) );
		}
		if ( $primary && ! $primary['in_title'] && false === stripos( $title, $primary['name'] ) && $primary['count'] >= 5 ) {
			$add( 'primary_entity_not_in_title', 'entities', 'info', self::t( 'The most mentioned name is not in the headline' ), sprintf( self::t( '“%1$s” is mentioned %2$d times in the text but is not in the headline.' ), $primary['name'], $primary['count'] ), array(), self::t( 'If the article is about them, consider naming them in the headline.' ) );
		}
	}

	private static function check_claims( array $doc, $add ) {
		$vague_src  = '/\b(studies (show|suggest|have shown)|research (shows|suggests|has shown)|experts (say|believe|agree|warn)|according to (experts|sources|reports|studies|research)|scientists (say|believe)|sources (say|said)|reports (say|suggest|indicate)|statistics show|it is (widely |well )?(known|believed|accepted)|many (people )?(believe|say|think)|some (people )?say|critics say|analysts say|observers say|it has been (reported|claimed))\b/i';
		$absolute   = '/\b((the )?(best|worst|largest|biggest|smallest|fastest|first|only|most [a-z]+|least [a-z]+)( [a-z]+){0,3} (ever|in history|in the world|of all time)|never before|unprecedented|100% (safe|effective|guaranteed)|guaranteed to|proven to|always works|no (other|one) [a-z]+ (has|can))\b/i';
		$figure     = '/(\d[\d,.]*\s?(%|percent|per cent|million|billion|crore|lakh|thousand)\b|[$£€₹]\s?\d[\d,.]*|Rs\.?\s?\d[\d,.]*)/iu';
		$attributed = '/\b(said|says|told|according to|reported|announced|stated|confirmed|estimates?|data (from|by)|figures (from|by)|survey by|published (by|in)|per the)\b/i';
		$vague = array();
		$abs   = array();
		$nums  = array();
		foreach ( $doc['paragraphs'] as $p ) {
			foreach ( Text::sentences( $p['text'] ) as $s ) {
				if ( preg_match( $vague_src, $s, $m ) ) {
					$vague[] = sprintf( self::t( '“%1$s” — phrase: “%2$s”' ), Text::cut( $s, 110 ), $m[0] );
				} elseif ( preg_match( $absolute, $s, $m ) && ! $p['quote'] ) {
					$abs[] = sprintf( self::t( '“%1$s” — phrase: “%2$s”' ), Text::cut( $s, 110 ), $m[0] );
				} elseif ( preg_match( $figure, $s, $m ) && ! $p['link'] && ! preg_match( $attributed, $s ) ) {
					$nums[] = sprintf( self::t( '“%1$s” — figure: “%2$s”' ), Text::cut( $s, 110 ), trim( $m[0] ) );
				}
			}
		}
		if ( $vague ) {
			$add( 'unnamed_sources', 'quality', 'high', self::t( 'Statements attributed to unnamed sources' ), self::t( 'The sentence relies on an unnamed authority (“studies show”, “experts say”). PublishRank cannot check whether the statement is true: it needs editorial verification and a named source.' ), $vague, self::t( 'Name the study, person or organisation and link to it — or remove the statement.' ) );
		}
		if ( $abs ) {
			$add( 'absolute_claims', 'quality', 'medium', self::t( 'Absolute claims to verify' ), self::t( 'Superlatives and absolutes (“worst ever”, “never before”, “guaranteed”) are factual claims that are easy to get wrong. Flagged for editorial verification only.' ), $abs, self::t( 'Confirm against a source and attribute it, or soften the wording.' ) );
		}
		if ( $nums ) {
			$add( 'unattributed_figures', 'quality', 'medium', self::t( 'Figures with no source in the sentence' ), self::t( 'The sentence contains a number, percentage or amount but no attribution word (“said”, “according to”, “reported”…) and the paragraph has no link.' ), $nums, self::t( 'Say where the figure comes from and link to it.' ) );
		}
	}

	private static function check_dates( array $doc, $plain, $modified, $now, $add ) {
		$this_year = (int) gmdate( 'Y', $now );
		$old       = array();
		if ( preg_match_all( '/\b(?:as of|since|in|by|during|until|from)\s+((?:19|20)\d{2})\b/i', $plain, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[1] as $hit ) {
				$year = (int) $hit[0];
				if ( $year <= $this_year - 2 && $year >= 1990 && preg_match( '/\b(currently|latest|newest|now|today|at present|up to date|recent(ly)?|this year|so far|as of)\b/i', substr( $plain, max( 0, $hit[1] - 120 ), 240 ) ) ) {
					$old[] = '… ' . Text::cut( trim( substr( $plain, max( 0, $hit[1] - 60 ), 130 ) ), 120 ) . ' …';
				}
			}
		}
		if ( $old ) {
			$add( 'outdated_year_reference', 'quality', 'medium', self::t( 'Old years described as current' ), sprintf( self::t( 'A year at least two years before %d appears next to words such as “currently”, “latest” or “as of”.' ), $this_year ), array_unique( $old ), self::t( 'Check whether the information is still correct and update the year or the wording.' ) );
		}
		if ( $modified && $now - $modified > 365 * 86400 ) {
			$rel = array();
			foreach ( $doc['paragraphs'] as $p ) {
				if ( preg_match( '/\b(this (year|month|week)|last (year|month|week)|next (year|month|week)|recently|currently|at the moment|right now|yesterday|tomorrow|upcoming|soon)\b/i', $p['text'], $mm ) ) {
					$rel[] = sprintf( self::t( '“%1$s” in: %2$s' ), $mm[0], Text::cut( $p['text'], 90 ) );
				}
			}
			if ( $rel ) {
				$add( 'relative_dates_stale', 'quality', 'medium', self::t( 'Relative dates in an article not updated for over a year' ), sprintf( self::t( 'The article was last modified %d months ago but still says things like “this year” or “recently”, which now point to the wrong time.' ), (int) floor( ( $now - $modified ) / ( 30 * 86400 ) ) ), $rel, self::t( 'Replace relative dates with the actual date, or review and update the article.' ) );
			}
		}
	}

	private static function check_intro( array $doc, $title, $keyphrase, $add ) {
		$first = $doc['paragraphs'] ? $doc['paragraphs'][0]['text'] : '';
		if ( '' === $first ) {
			return;
		}
		$words    = count( Text::tokens( $first ) );
		$problems = array();
		if ( $words < 15 ) {
			$problems[] = sprintf( self::t( 'It has %d words: too short to say what the article is about.' ), $words );
		} elseif ( $words > 80 ) {
			$problems[] = sprintf( self::t( 'It has %d words: readers on phones see a wall of text before the first break.' ), $words );
		}
		if ( preg_match( '/^(in this (article|post|blog|guide)|welcome to|today we( will|\'ll| are)|this (article|post|blog) (will|is)|have you ever|are you looking)/i', $first, $m ) ) {
			$problems[] = sprintf( self::t( 'It opens with filler (“%s”) instead of the news or the answer.' ), $m[0] );
		}
		$topic = array_unique( array_merge( Text::content_stems( $keyphrase ), '' === $keyphrase ? Text::content_stems( $title ) : array() ) );
		if ( $topic ) {
			$intro = array_fill_keys( Text::content_stems( $first ), true );
			$hit   = 0;
			foreach ( $topic as $s ) {
				if ( isset( $intro[ $s ] ) ) {
					++$hit;
				}
			}
			if ( $hit / count( $topic ) < ( '' !== $keyphrase ? 0.5 : 0.25 ) ) {
				$problems[] = '' !== $keyphrase ? sprintf( self::t( 'It does not introduce the focus keyphrase “%s”.' ), $keyphrase ) : self::t( 'It shares almost no words with the headline, so it does not confirm what the headline promised.' );
			}
		}
		if ( $doc['sections'] && ! $doc['intro'] ) {
			$problems[] = self::t( 'The article starts with a heading: there is no introduction before it.' );
		}
		if ( $problems ) {
			$add( 'intro_quality', 'quality', count( $problems ) > 1 ? 'medium' : 'low', self::t( 'The opening paragraph can be stronger' ), self::t( 'The first paragraph is what search snippets, social cards and impatient readers see first.' ), $problems, self::t( 'Lead with the most important fact in 20–60 words, using the main subject by name.' ) );
		}
	}

	private static function check_images( array $doc, $add ) {
		$no_alt  = array();
		$bad_alt = array();
		$no_cap  = array();
		foreach ( $doc['images'] as $i => $img ) {
			$label = '' !== $img['file'] ? $img['file'] : sprintf( self::t( 'image %d' ), $i + 1 );
			$alt   = null === $img['alt'] ? null : trim( $img['alt'] );
			if ( null === $alt || '' === $alt ) {
				$no_alt[] = $label;
			} else {
				$alt_l = Text::lower( $alt );
				$stem  = Text::lower( preg_replace( '/\.[a-z0-9]+$/i', '', $img['file'] ) );
				if ( preg_match( '/^(image|photo|picture|img|screenshot|untitled|graphic|banner)\s*\d*$/i', $alt ) || preg_match( '/\.(jpe?g|png|gif|webp|avif)$/i', $alt ) || ( '' !== $stem && str_replace( array( '-', '_' ), ' ', $stem ) === str_replace( array( '-', '_' ), ' ', $alt_l ) ) ) {
					$bad_alt[] = sprintf( self::t( '%1$s — alt text “%2$s” is a file name or a placeholder' ), $label, Text::cut( $alt, 50 ) );
				} elseif ( count( Text::tokens( $alt ) ) < 3 ) {
					$bad_alt[] = sprintf( self::t( '%1$s — alt text “%2$s” is too short to describe the image' ), $label, $alt );
				} elseif ( Text::len( $alt ) > 150 ) {
					$bad_alt[] = sprintf( self::t( '%1$s — alt text is %2$d characters; screen readers read all of it' ), $label, Text::len( $alt ) );
				}
			}
			if ( '' === $img['caption'] ) {
				$no_cap[] = $label;
			} elseif ( null !== $alt && Text::lower( $img['caption'] ) === Text::lower( $alt ) ) {
				$bad_alt[] = sprintf( self::t( '%s — the caption and the alt text are identical, so screen-reader users hear it twice' ), $label );
			}
		}
		if ( $no_alt ) {
			$add( 'image_alt_missing', 'media', 'high', self::t( 'Images without alt text' ), self::t( 'Alt text is what screen readers announce and what image search indexes. If an image is purely decorative, an empty alt is correct — that is an editorial decision.' ), $no_alt, self::t( 'Describe what the image shows in one sentence, or confirm it is decorative.' ) );
		}
		if ( $bad_alt ) {
			$add( 'image_alt_weak', 'media', 'medium', self::t( 'Alt text that does not describe the image' ), self::t( 'The alt text exists but does not help a reader who cannot see the image.' ), $bad_alt, self::t( 'Describe the content of the image, not the file.' ) );
		}
		if ( $no_cap && count( $doc['images'] ) > 0 ) {
			$add( 'image_caption_missing', 'media', 'info', self::t( 'Images without a caption' ), self::t( 'News images normally carry a caption and a credit. Captions are among the most-read text on a page.' ), $no_cap, self::t( 'Add a caption that says who or what is shown, where and when, plus the credit.' ) );
		}
	}

	/* ------------------------------------------------------------------ planning */

	/** A structured brief built only from what is already in the draft. Angle prompts are questions, not facts. */
	private static function brief( $title, $keyphrase, array $related, array $doc, array $entities, $plain ) {
		$stems = Text::content_stems( $plain );
		$freq  = array_count_values( $stems );
		arsort( $freq );
		$topic    = '' !== $keyphrase ? $keyphrase : implode( ' ', array_slice( array_keys( $freq ), 0, 3 ) );
		$names    = array();
		foreach ( array_slice( $entities, 0, 8 ) as $e ) {
			$names[] = $e['name'];
		}
		$existing = array();
		foreach ( $doc['sections'] as $s ) {
			$existing[] = Text::lower( $s['heading'] );
		}
		$has = static function ( $pattern ) use ( $existing ) {
			foreach ( $existing as $h ) {
				if ( preg_match( $pattern, $h ) ) {
					return true;
				}
			}
			return false;
		};
		$headings = array();
		foreach ( $related as $term ) {
			if ( ! $has( '/' . preg_quote( Text::lower( $term ), '/' ) . '/u' ) ) {
				$headings[] = array( 'heading' => ucfirst( $term ), 'why' => self::t( 'Saved as a secondary or related keyphrase, but no heading covers it.' ) );
			}
		}
		$quotes = preg_match_all( '/[“"][^”"]{20,}[”"]/u', $plain );
		$dates  = preg_match_all( '/\b(\d{1,2}\s+(January|February|March|April|May|June|July|August|September|October|November|December)|(January|February|March|April|May|June|July|August|September|October|November|December)\s+\d{1,2}|(Mon|Tues|Wednes|Thurs|Fri|Satur|Sun)day)\b/i', $plain );
		$nums   = preg_match_all( '/\d[\d,.]*\s?(%|percent|million|billion|crore|lakh)/i', $plain );
		if ( $dates >= 3 && ! $has( '/timeline|chronolog|how it (happened|unfolded)/' ) ) {
			$headings[] = array( 'heading' => self::t( 'Timeline' ), 'why' => sprintf( self::t( 'The text mentions %d dates or days; a timeline section makes the order of events easy to scan.' ), $dates ) );
		}
		if ( $nums >= 3 && ! $has( '/numbers|figures|data|statistics/' ) ) {
			$headings[] = array( 'heading' => self::t( 'Key figures' ), 'why' => sprintf( self::t( 'The text contains %d figures spread across paragraphs; grouping them helps readers and featured snippets.' ), $nums ) );
		}
		if ( $quotes >= 2 && ! $has( '/reaction|response|said|statement/' ) ) {
			$headings[] = array( 'heading' => self::t( 'Reactions' ), 'why' => sprintf( self::t( 'The text contains %d quotations; a reactions section keeps them together.' ), $quotes ) );
		}
		if ( count( $doc['sections'] ) >= 2 && ! $has( '/next|ahead|outlook|what now|expect/' ) ) {
			$headings[] = array( 'heading' => self::t( 'What happens next' ), 'why' => self::t( 'No section looks ahead. Readers who finish an article usually want to know what follows.' ) );
		}
		if ( count( $names ) >= 2 && count( $doc['sections'] ) >= 2 && ! $has( '/background|context|who is|what is|explained/' ) ) {
			$headings[] = array( 'heading' => self::t( 'Background' ), 'why' => self::t( 'Several people or organisations are named but no section gives context for readers new to the story.' ) );
		}
		return array(
			'working_title' => $title,
			'topic'         => $topic,
			'entities'      => $names,
			'outline'       => array_map(
				static function ( $s ) {
					return array( 'level' => $s['level'], 'heading' => $s['heading'], 'words' => $s['words'] );
				},
				$doc['sections']
			),
			'questions'     => '' === trim( $topic ) ? array() : array(
				sprintf( self::t( 'What exactly happened / what is “%s”?' ), $topic ),
				self::t( 'Who is involved, and what is each one’s role?' ),
				self::t( 'When and where did it happen?' ),
				self::t( 'Why does it matter to your readers?' ),
				self::t( 'What is the source for each figure and statement?' ),
				self::t( 'What happens next?' ),
			),
			'headings'      => array_slice( $headings, 0, 8 ),
		);
	}

	/** Editorial checklist: one actionable line per finding, plus fixed pre-publication items. */
	private static function checklist( array $findings ) {
		$items = array();
		foreach ( $findings as $f ) {
			if ( 'info' === $f['severity'] ) {
				continue;
			}
			$items[] = array( 'id' => $f['id'], 'text' => $f['title'] . ( '' !== $f['fix'] ? ' — ' . $f['fix'] : '' ), 'from' => 'analysis' );
		}
		foreach ( array(
			'names'   => self::t( 'Spelling of every name, title and place checked against the source' ),
			'figures' => self::t( 'Every figure and quotation checked against the source' ),
			'links'   => self::t( 'All links open the intended page' ),
			'images'  => self::t( 'Image rights, captions and credits confirmed' ),
			'legal'   => self::t( 'Legally sensitive statements reviewed' ),
		) as $id => $text ) {
			$items[] = array( 'id' => 'manual_' . $id, 'text' => $text, 'from' => 'standard' );
		}
		return $items;
	}
}
