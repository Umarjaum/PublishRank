<?php
/**
 * Smart Coach (3.2): turns PublishRank's article analysis into plain advice.
 *
 * It runs entirely on this site. Nothing is sent to an AI service or any other server, so it works
 * without an account or a key and never shares unpublished text. The coach adds four things on top of
 * the existing score:
 *
 *  1. Search intent: what a person who types the focus keyphrase most likely wants, what such pages
 *     normally contain, and whether this article already has it.
 *  2. Headline check: length, shape and word balance of the headline with specific tips.
 *  3. Next steps: the open checks of the analysis, most important first, each with why it matters and how to do it.
 *  4. Topics and questions: what the text is mostly about and questions readers typically ask.
 *
 * @package PublishRankSEO
 */

namespace PublishRankSEO\SEO;

use PublishRankSEO\Core\Branding;

defined( 'ABSPATH' ) || exit;

final class SmartCoach {

	const ROUTE = '/coach';

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( $this, 'box' ), 5, 2 );
			add_action( 'admin_enqueue_scripts', array( $this, 'assets' ), 30 );
		}
	}

	public static function enabled() {
		return ArticleIntelligence::enabled() && (bool) apply_filters( 'publishrank_smart_coach_enabled', (bool) get_option( 'publishrank_smart_coach_enabled', 1 ) );
	}

	public function routes() {
		register_rest_route(
			'publishrank/v1',
			self::ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest' ),
				'permission_callback' => static function ( \WP_REST_Request $r ) {
					$id = absint( $r->get_param( 'post_id' ) );
					return $id ? current_user_can( 'edit_post', $id ) : current_user_can( 'edit_posts' );
				},
			)
		);
	}

	public function rest( \WP_REST_Request $r ) {
		$id   = absint( $r->get_param( 'post_id' ) );
		$post = $id ? get_post( $id ) : null;
		$d    = $post instanceof \WP_Post ? ArticleIntelligence::data_from_post( $post ) : ArticleIntelligence::blank_data();
		$cut  = static function ( $v, $n ) {
			$v = sanitize_text_field( (string) $v );
			return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $n ) : substr( $v, 0, $n );
		};
		// Unsaved text from the editor wins over what is stored, so advice follows what is on screen.
		foreach ( array( 'title' => 300, 'seo_title' => 255, 'description' => 320, 'keyphrase' => 100 ) as $key => $max ) {
			if ( null !== $r->get_param( $key ) && '' !== trim( (string) $r->get_param( $key ) ) ) {
				$d[ $key ] = $cut( $r->get_param( $key ), $max );
			}
		}
		if ( null !== $r->get_param( 'content' ) ) {
			$d['content'] = substr( wp_kses_post( (string) $r->get_param( 'content' ) ), 0, 400000 );
		}
		return self::plan( $d );
	}

	/* ------------------------------------------------------------------ Plan */

	/**
	 * @param array $d Article data in the shape of ArticleIntelligence::blank_data().
	 * @return array
	 */
	public static function plan( array $d ) {
		$d      = array_merge( ArticleIntelligence::blank_data(), $d );
		$report = ArticleIntelligence::analyze( $d, true );
		$lang   = isset( $report['stats']['language'] ) ? (string) $report['stats']['language'] : 'en';
		$kp     = trim( (string) $d['keyphrase'] );
		$title  = trim( (string) $d['title'] );
		$html   = (string) $d['content'];
		$intent = self::intent( '' !== $kp ? $kp : $title, $html, '' !== $kp, $lang );
		return array(
			'score'     => (int) $report['score'],
			'rating'    => (string) $report['rating'],
			'note'      => isset( $report['score_note'] ) ? (string) $report['score_note'] : '',
			'language'  => $lang,
			'keyphrase' => $kp,
			'intent'    => $intent,
			'headline'  => self::headline( $title, $kp, $lang ),
			'actions'   => self::actions( $report ),
			'topics'    => self::topics( $title . ' ' . $html, $kp ),
			'questions' => self::questions( $kp, $intent['type'], $html, $lang ),
			'private'   => __( 'Worked out on your own site. Your text is not sent anywhere.', 'publishrank' ),
		);
	}

	/* ------------------------------------------------------------------ Intent */

	/** @return array{type:string,label:string,confidence:string,wants:string,items:array<int,array{text:string,done:bool}>,basis:string} */
	public static function intent( $phrase, $html, $from_keyphrase = true, $lang = 'en' ) {
		$p    = ' ' . self::lower( $phrase ) . ' ';
		$type = 'informational';
		$hit  = '';
		$rules = array(
			'local'         => array( ' near me', ' nearby', ' open now', ' opening hours', ' directions to', ' in my area', ' closest ' ),
			'howto'         => array( ' how to ', ' how do ', ' how can ', ' tutorial', ' step by step', ' steps to ', ' ways to ', ' guide to ', ' diy ', ' instructions' ),
			'comparison'    => array( ' best ', ' top ', ' vs ', ' vs. ', ' versus ', ' review', ' comparison', ' compare ', ' alternative', ' cheapest ' ),
			'transactional' => array( ' buy ', ' price', ' pricing', ' cost ', ' cheap ', ' deal', ' discount', ' coupon', ' order ', ' for sale', ' book ', ' hire ', ' download', ' subscribe', ' quote ', ' rent ' ),
			'navigational'  => array( ' login', ' log in', ' sign in', ' official site', ' website', ' contact ', ' customer service', ' phone number', ' address ' ),
			'news'          => array( ' breaking', ' latest ', ' today', ' live ', ' update', ' announces', ' announced', ' results', ' election', ' wins ', ' dies ', ' passes ', ' vote' ),
			'informational' => array( ' what is ', ' what are ', ' why ', ' who is ', ' when ', ' where ', ' meaning', ' definition', ' explained', ' examples', ' history of ', ' causes of ', ' symptoms' ),
		);
		foreach ( $rules as $t => $cues ) {
			foreach ( $cues as $cue ) {
				if ( false !== strpos( $p, $cue ) ) {
					$type = $t;
					$hit  = trim( $cue );
					break 2;
				}
			}
		}
		$labels = array(
			'informational' => array( __( 'Wants to understand something', 'publishrank' ), __( 'The searcher is looking for an explanation. A clear answer in the first lines, then detail under descriptive subheadings, serves them best.', 'publishrank' ) ),
			'howto'         => array( __( 'Wants to do something step by step', 'publishrank' ), __( 'The searcher wants instructions they can follow. Numbered steps, what they need before starting and a picture of the result help most.', 'publishrank' ) ),
			'comparison'    => array( __( 'Is comparing options before deciding', 'publishrank' ), __( 'The searcher has not decided yet. They want options side by side, honest strengths and weaknesses, and a clear recommendation.', 'publishrank' ) ),
			'transactional' => array( __( 'Is ready to buy, book or sign up', 'publishrank' ), __( 'The searcher wants to act. Show the price, what is included and one obvious next step near the top.', 'publishrank' ) ),
			'navigational'  => array( __( 'Is looking for a specific site or page', 'publishrank' ), __( 'The searcher already knows where they want to go. Make the name and the way to get in touch unmistakable.', 'publishrank' ) ),
			'local'         => array( __( 'Is looking for something nearby', 'publishrank' ), __( 'The searcher wants a place they can visit or call. Address, opening hours and phone number matter more than long text.', 'publishrank' ) ),
			'news'          => array( __( 'Wants the latest on a current event', 'publishrank' ), __( 'The searcher wants what happened, when and what it means, straight away, from a source they can trust.', 'publishrank' ) ),
		);
		$has   = static function ( $re ) use ( $html ) {
			return (bool) preg_match( $re, $html );
		};
		$text  = wp_strip_all_tags( $html );
		$first = function_exists( 'mb_substr' ) ? mb_substr( trim( $text ), 0, 300 ) : substr( trim( $text ), 0, 300 );
		$words = self::key_words( $phrase );
		$early = false;
		foreach ( $words as $w ) {
			if ( false !== strpos( self::lower( $first ), $w ) ) {
				$early = true;
				break;
			}
		}
		$sub   = preg_match_all( '#<h[2-4]\b#i', $html );
		$items = array();
		switch ( $type ) {
			case 'howto':
				$items[] = array( 'text' => __( 'Numbered steps the reader can follow in order', 'publishrank' ), 'done' => $has( '#<ol\b#i' ) || $has( '/\bstep\s*\d/i' ) );
				$items[] = array( 'text' => __( 'A short list of what is needed before starting (tools, materials, time)', 'publishrank' ), 'done' => $has( '/\b(you will need|you\'ll need|what you need|tools|materials|ingredients|requirements|before you start)\b/i' ) );
				$items[] = array( 'text' => __( 'At least one image or video that shows a step or the result', 'publishrank' ), 'done' => $has( '#<(img|video|figure|iframe)\b#i' ) );
				break;
			case 'comparison':
				$items[] = array( 'text' => __( 'A table that puts the options side by side', 'publishrank' ), 'done' => $has( '#<table\b#i' ) );
				$items[] = array( 'text' => __( 'Strengths and weaknesses of each option', 'publishrank' ), 'done' => $has( '/\b(pros|cons|advantages|disadvantages|strengths|weaknesses|drawbacks|downsides)\b/i' ) );
				$items[] = array( 'text' => __( 'A clear recommendation: which option suits whom', 'publishrank' ), 'done' => $has( '/\b(we recommend|our pick|best for|verdict|bottom line|winner|our choice)\b/i' ) );
				$items[] = array( 'text' => __( 'A subheading for each option', 'publishrank' ), 'done' => $sub >= 3 );
				break;
			case 'transactional':
				$items[] = array( 'text' => __( 'The price, or how the price is worked out', 'publishrank' ), 'done' => $has( '/(?:[$€£¥₹₨]|\b(?:usd|eur|gbp|pkr|inr|aed|sar)\b)\s?\d|\d\s?(?:[$€£¥₹₨]|\b(?:usd|eur|gbp|pkr|inr|aed|sar)\b)|\b(price|pricing|per month|per year|free)\b/i' ) );
				$items[] = array( 'text' => __( 'One obvious next step: a button or link to buy, book or get in touch', 'publishrank' ), 'done' => $has( '/<a\b[^>]*>[^<]*(buy|order|book|get started|sign up|subscribe|contact|add to cart|get a quote|download|try)[^<]*<\/a>|wp-block-button/i' ) );
				$items[] = array( 'text' => __( 'What is included, delivery or returns, so nothing is left unanswered', 'publishrank' ), 'done' => $has( '/\b(includes|included|delivery|shipping|returns|refund|guarantee|warranty)\b/i' ) );
				break;
			case 'local':
				$items[] = array( 'text' => __( 'The full address', 'publishrank' ), 'done' => $has( '/\b(street|st\.|road|rd\.|avenue|ave\.|lane|suite|floor|plaza|block)\b/i' ) );
				$items[] = array( 'text' => __( 'A phone number people can tap', 'publishrank' ), 'done' => $has( '/href=["\']tel:|\+?\d[\d\s().-]{8,}\d/' ) );
				$items[] = array( 'text' => __( 'Opening hours', 'publishrank' ), 'done' => $has( '/\b(opening hours|open (daily|from)|monday|mon[-–]|closed on|\d{1,2}\s?(am|pm))\b/i' ) );
				$items[] = array( 'text' => __( 'A map or a link to directions', 'publishrank' ), 'done' => $has( '/maps\.google|google\.com\/maps|goo\.gl\/maps|openstreetmap|maps\.apple/i' ) );
				break;
			case 'navigational':
				$items[] = array( 'text' => __( 'The name people search for, in the first lines', 'publishrank' ), 'done' => $early );
				$items[] = array( 'text' => __( 'A direct link, phone number or email for the thing they are looking for', 'publishrank' ), 'done' => $has( '/href=["\'](tel:|mailto:)|<a\b/i' ) );
				break;
			case 'news':
				$items[] = array( 'text' => __( 'What happened, where and when, in the first two sentences', 'publishrank' ), 'done' => $early );
				$items[] = array( 'text' => __( 'A named source or a direct quote', 'publishrank' ), 'done' => $has( '#<blockquote\b#i' ) || $has( '/[“"][^”"]{20,}[”"]|\b(said|told|according to|stated|announced)\b/i' ) );
				$items[] = array( 'text' => __( 'A link to the document, data or earlier report the story rests on', 'publishrank' ), 'done' => $has( '#<a\b[^>]+href=["\']https?://#i' ) );
				break;
			default:
				$items[] = array( 'text' => __( 'A direct answer in the first two or three sentences', 'publishrank' ), 'done' => $early );
				$items[] = array( 'text' => __( 'Subheadings that split the explanation into parts', 'publishrank' ), 'done' => $sub >= 2 );
				$items[] = array( 'text' => __( 'An example, a list or an image that makes it concrete', 'publishrank' ), 'done' => $has( '#<(ul|ol|img|figure|table)\b#i' ) || $has( '/\b(for example|for instance|such as)\b/i' ) );
		}
		if ( '' === trim( (string) $phrase ) ) {
			$basis = __( 'Add a focus keyphrase or a headline to get advice on what searchers expect.', 'publishrank' );
		} elseif ( '' !== $hit ) {
			/* translators: 1: the word that gave the intent away, 2: "focus keyphrase" or "headline" */
			$basis = sprintf( __( 'Based on “%1$s” in your %2$s.', 'publishrank' ), $hit, $from_keyphrase ? __( 'focus keyphrase', 'publishrank' ) : __( 'headline', 'publishrank' ) );
		} else {
			$basis = 0 === strpos( $lang, 'en' )
				? __( 'No word in the phrase points to buying, comparing or a how-to, so an explanation is the most likely need.', 'publishrank' )
				: __( 'Intent words are recognised in English. For other languages the advice for explanations is shown.', 'publishrank' );
		}
		return array(
			'type'       => $type,
			'label'      => $labels[ $type ][0],
			'wants'      => $labels[ $type ][1],
			'confidence' => '' !== $hit ? 'high' : 'low',
			'items'      => '' === trim( (string) $phrase ) ? array() : $items,
			'basis'      => $basis,
		);
	}

	/* ------------------------------------------------------------------ Headline */

	/** @return array{score:int,chars:int,words:int,type:string,type_label:string,balance:array,tips:array<int,string>,good:array<int,string>,english:bool} */
	public static function headline( $title, $keyphrase = '', $lang = 'en' ) {
		$title = trim( wp_strip_all_tags( (string) $title ) );
		$chars = function_exists( 'mb_strlen' ) ? mb_strlen( $title ) : strlen( $title );
		$toks  = ArticleIntelligence::tokens( $title );
		$words = count( $toks );
		$tips  = array();
		$good  = array();
		$score = 0;
		if ( '' === $title ) {
			return array( 'score' => 0, 'chars' => 0, 'words' => 0, 'type' => '', 'type_label' => '', 'balance' => array(), 'tips' => array( __( 'Write a headline first.', 'publishrank' ) ), 'good' => array(), 'english' => true );
		}
		// Length: about 40 to 60 characters fits a search result without being cut.
		if ( $chars >= 40 && $chars <= 60 ) {
			$score += 25;
			/* translators: %d: characters */
			$good[] = sprintf( __( 'Length is right for search results (%d characters).', 'publishrank' ), $chars );
		} elseif ( $chars >= 30 && $chars <= 70 ) {
			$score += 17;
			/* translators: %d: characters */
			$tips[] = $chars < 40 ? sprintf( __( 'A little short (%d characters). There is room for one more specific detail, such as a number, a place or the result.', 'publishrank' ), $chars ) : sprintf( __( 'A little long (%d characters). Search results cut off at about 60, so move the important words to the front.', 'publishrank' ), $chars );
		} else {
			$score += 6;
			/* translators: %d: characters */
			$tips[] = $chars < 30 ? sprintf( __( 'Too short to say what the article offers (%d characters). Aim for 40 to 60.', 'publishrank' ), $chars ) : sprintf( __( 'Too long (%d characters): the end will not be visible in search results. Aim for 40 to 60.', 'publishrank' ), $chars );
		}
		if ( $words >= 6 && $words <= 12 ) {
			$score += 15;
		} elseif ( $words >= 4 && $words <= 15 ) {
			$score += 9;
		} else {
			$score += 3;
		}
		// Shape.
		$lower = self::lower( $title );
		$type  = 'statement';
		if ( preg_match( '/^\s*\d+\b/', $title ) ) {
			$type = 'list';
		} elseif ( preg_match( '/^(how to|how do|how can)\b/i', $title ) ) {
			$type = 'howto';
		} elseif ( preg_match( '/\?\s*$/', $title ) || preg_match( '/^(what|why|who|when|where|which|is|are|can|does|do|should|will)\b/i', $title ) ) {
			$type = 'question';
		}
		$type_labels = array( 'list' => __( 'List headline', 'publishrank' ), 'howto' => __( 'How-to headline', 'publishrank' ), 'question' => __( 'Question headline', 'publishrank' ), 'statement' => __( 'Statement headline', 'publishrank' ) );
		$score      += 'statement' === $type ? 6 : 10;
		// Keyphrase position.
		$kp = self::lower( trim( (string) $keyphrase ) );
		if ( '' !== $kp ) {
			$pos = strpos( $lower, $kp );
			if ( false !== $pos && $pos <= max( 0, (int) ( strlen( $lower ) / 2 ) - (int) ( strlen( $kp ) / 2 ) ) ) {
				$score += 15;
				$good[] = __( 'The focus keyphrase is in the first half of the headline.', 'publishrank' );
			} elseif ( false !== $pos ) {
				$score += 9;
				$tips[] = __( 'The focus keyphrase comes late. Move it nearer the start so it survives when the headline is cut off.', 'publishrank' );
			} else {
				$all = true;
				foreach ( self::key_words( $kp ) as $w ) {
					if ( false === strpos( $lower, $w ) ) {
						$all = false;
					}
				}
				if ( $all ) {
					$score += 10;
				} else {
					$tips[] = __( 'The focus keyphrase is not in the headline. Readers and search engines look for it there first.', 'publishrank' );
				}
			}
		} else {
			$score += 8;
		}
		// Word balance (English word lists).
		$english = 0 === strpos( (string) $lang, 'en' ) && ! preg_match( '/[^\x00-\x{024F}]/u', $title );
		$balance = array();
		if ( $english && $words > 0 ) {
			$sets  = self::word_sets();
			$count = array( 'common' => 0, 'uncommon' => 0, 'emotional' => 0, 'power' => 0 );
			$found = array( 'emotional' => array(), 'power' => array() );
			foreach ( $toks as $t ) {
				$t = self::lower( $t );
				if ( isset( $sets['power'][ $t ] ) ) {
					++$count['power'];
					$found['power'][] = $t;
				} elseif ( isset( $sets['emotional'][ $t ] ) ) {
					++$count['emotional'];
					$found['emotional'][] = $t;
				} elseif ( isset( $sets['common'][ $t ] ) ) {
					++$count['common'];
				} else {
					++$count['uncommon'];
				}
			}
			foreach ( $count as $k => $n ) {
				$balance[ $k ] = (int) round( 100 * $n / $words );
			}
			$balance['power_words']     = array_values( array_unique( $found['power'] ) );
			$balance['emotional_words'] = array_values( array_unique( $found['emotional'] ) );
			$pts = 0;
			$pts += $balance['common'] >= 15 && $balance['common'] <= 40 ? 10 : 5;
			$pts += $balance['uncommon'] >= 30 ? 10 : 5;
			$pts += ( $count['emotional'] + $count['power'] ) >= 1 ? 15 : 0;
			$score += $pts;
			if ( 0 === $count['emotional'] + $count['power'] ) {
				$tips[] = __( 'The headline is purely factual. One word that carries weight for the reader (for example “free”, “proven”, “warning”, “first”, “record”) can lift clicks, as long as the article delivers it.', 'publishrank' );
			} elseif ( $count['power'] + $count['emotional'] >= 4 ) {
				$tips[] = __( 'Several strong words in one headline can read as clickbait. Keep the one that is truest to the article.', 'publishrank' );
			} else {
				/* translators: %s: words */
				$good[] = sprintf( __( 'Has a word that draws attention: %s.', 'publishrank' ), implode( ', ', array_merge( $balance['power_words'], $balance['emotional_words'] ) ) );
			}
			if ( $balance['common'] > 50 ) {
				$tips[] = __( 'More than half the words are filler such as “the”, “of” or “to”. Swap some for specific words: names, numbers, places.', 'publishrank' );
			}
		} else {
			$score += 22; // Not judged: neutral points so non-English headlines are not marked down.
		}
		if ( 'statement' === $type && $words >= 4 && ! preg_match( '/\d/', $title ) && $english ) {
			$tips[] = __( 'If the article has a figure, a count or a date, put it in the headline: specifics are read as proof.', 'publishrank' );
		}
		if ( preg_match( '/!{2,}|\?{2,}/', $title ) || ( $english && $title === strtoupper( $title ) && $words > 2 ) ) {
			$score -= 10;
			$tips[] = __( 'All capitals or repeated punctuation look like spam in search results. Use normal capitalisation.', 'publishrank' );
		}
		return array(
			'score'      => max( 0, min( 100, $score ) ),
			'chars'      => $chars,
			'words'      => $words,
			'type'       => $type,
			'type_label' => $type_labels[ $type ],
			'balance'    => $balance,
			'tips'       => array_slice( $tips, 0, 4 ),
			'good'       => array_slice( $good, 0, 3 ),
			'english'    => $english,
		);
	}

	/** @return array{common:array<string,bool>,emotional:array<string,bool>,power:array<string,bool>} */
	private static function word_sets() {
		static $sets = null;
		if ( null === $sets ) {
			$mk   = static function ( $s ) {
				return array_fill_keys( explode( ' ', $s ), true );
			};
			$sets = array(
				'common'    => $mk( 'a about after all also an and any are as at be been but by can could did do does for from had has have he her his how i if in into is it its just like more most my new no not now of on one only or other our out over she so some than that the their them then there these they this to up us was we were what when which who why will with would you your' ),
				'emotional' => $mk( 'amazing angry awful beautiful best brave brilliant brutal calm crisis danger dangerous deadly delight desperate devastating dream epic fail failure fear fearless fierce fight frightening fun furious glory grief happy hate heartbreaking hero hope horror hurt incredible joy killer love lucky magic miracle mistake nightmare outrage pain panic perfect powerful pride proud rage rare relief risk sad scandal scary shame shock shocking simple stunning surprise surprising terrible thrilling tragic triumph trouble truth ugly unbelievable urgent victory warning wonderful worst worry' ),
				'power'     => $mk( 'absolute absolutely announcing banned bargain breaking certified cheap complete confirmed definitive easy effortless essential exclusive expert exposed fast first free guaranteed hidden huge instant instantly latest limited massive new now official only proven quick quickly record revealed safe save secret secrets simple surefire tested ultimate unlimited verified' ),
			);
		}
		return $sets;
	}

	/* ------------------------------------------------------------------ Next steps */

	/** @return array<int,array{id:string,group:string,title:string,why:string,how:array<int,string>,impact:string,impact_label:string}> */
	public static function actions( array $report ) {
		$rank  = array( 'high' => 3, 'medium' => 2, 'low' => 1 );
		$open  = array();
		foreach ( isset( $report['checks'] ) && is_array( $report['checks'] ) ? $report['checks'] : array() as $c ) {
			if ( ! is_array( $c ) || ! isset( $c['status'] ) || ! in_array( $c['status'], array( 'bad', 'ok' ), true ) ) {
				continue;
			}
			$sev = isset( $c['severity'], $rank[ $c['severity'] ] ) ? $c['severity'] : ( 'bad' === $c['status'] ? 'medium' : 'low' );
			$open[] = array( 'c' => $c, 'sev' => $sev, 'order' => $rank[ $sev ] * 100 + (int) ( isset( $c['weight'] ) ? $c['weight'] : 0 ) * 10 + ( 'bad' === $c['status'] ? 5 : 0 ) );
		}
		usort( $open, static function ( $a, $b ) { return $b['order'] <=> $a['order']; } );
		$labels = array( 'high' => __( 'Do this first', 'publishrank' ), 'medium' => __( 'Worth doing', 'publishrank' ), 'low' => __( 'Nice to have', 'publishrank' ) );
		$out    = array();
		foreach ( array_slice( $open, 0, 6 ) as $row ) {
			$c     = $row['c'];
			$group = isset( $c['group'] ) ? (string) $c['group'] : '';
			$out[] = array(
				'id'           => isset( $c['id'] ) ? (string) $c['id'] : '',
				'group'        => $group,
				'title'        => isset( $c['message'] ) ? wp_strip_all_tags( (string) $c['message'] ) : '',
				'why'          => isset( $c['why'] ) && '' !== (string) $c['why'] ? wp_strip_all_tags( (string) $c['why'] ) : self::why_group( $group ),
				'how'          => self::how( isset( $c['id'] ) ? (string) $c['id'] : '', $group ),
				'impact'       => $row['sev'],
				'impact_label' => $labels[ $row['sev'] ],
			);
		}
		return $out;
	}

	private static function why_group( $group ) {
		$map = array(
			'keyphrase'   => __( 'Search engines match the words people type with the words on your page.', 'publishrank' ),
			'headline'    => __( 'The headline is the first and often the only thing a searcher reads.', 'publishrank' ),
			'snippet'     => __( 'The title and description are your advert in the search results.', 'publishrank' ),
			'structure'   => __( 'Clear structure lets readers scan and lets search engines pick out answers.', 'publishrank' ),
			'readability' => __( 'Text that is easy to read keeps people on the page.', 'publishrank' ),
			'media'       => __( 'Images make the page more useful and can bring visitors from image search.', 'publishrank' ),
			'news'        => __( 'News surfaces rely on clear dates, authorship and sourcing.', 'publishrank' ),
			'site'        => __( 'Pages that are linked from other pages are found and trusted more easily.', 'publishrank' ),
		);
		return isset( $map[ $group ] ) ? $map[ $group ] : __( 'It makes the article clearer for readers and for search engines.', 'publishrank' );
	}

	/** Plain steps for a check. @return array<int,string> */
	private static function how( $id, $group ) {
		$by_id = array(
			'content_length'      => array( __( 'Add what a reader would ask next: background, a figure, a quote or what happens now.', 'publishrank' ), __( 'Aim for at least 300 words for a short piece; depth matters more than length.', 'publishrank' ) ),
			'featured_image'      => array( __( 'Open “Featured image” in the editor sidebar and choose an image at least 1200 pixels wide.', 'publishrank' ), __( 'Give the image a short description (alt text) that says what it shows.', 'publishrank' ) ),
			'keyphrase_missing'   => array( __( 'Type the words you want this article to be found for into “Focus keyword”.', 'publishrank' ), __( 'Two to four words work best, for example “council budget vote”.', 'publishrank' ) ),
			'description_length'  => array( __( 'Write one or two sentences (70 to 160 characters) that say what the reader gets.', 'publishrank' ), __( 'Use the Fix button to start from a suggestion taken from your text, then edit it.', 'publishrank' ) ),
			'inbound_links'       => array( __( 'Open two or three related articles and link to this one from a relevant sentence.', 'publishrank' ), __( 'Use the Fix button to see which articles are a good match.', 'publishrank' ) ),
			'internal_links'      => array( __( 'Link a phrase in this article to another article on your site that explains it further.', 'publishrank' ) ),
			'external_links'      => array( __( 'Link to the source of a fact or figure, such as the report, the study or the official page.', 'publishrank' ) ),
			'subheadings'         => array( __( 'Split the text every three or four paragraphs with a subheading that says what the next part covers.', 'publishrank' ) ),
			'image_alt'           => array( __( 'Click each image and fill in “Alternative text” with a short description of what it shows.', 'publishrank' ) ),
			'keyphrase_title'     => array( __( 'Rewrite the headline or the SEO title so it contains the focus keyword, near the start if it reads naturally.', 'publishrank' ) ),
			'keyphrase_intro'     => array( __( 'Mention the focus keyword in the first paragraph, in a sentence that says what the article is about.', 'publishrank' ) ),
			'keyphrase_slug'      => array( __( 'Edit the address (permalink) of the article so it contains the main words of the focus keyword.', 'publishrank' ), __( 'If the article is already published, PublishRank redirects the old address for you.', 'publishrank' ) ),
			'keyphrase_density'   => array( __( 'Use the focus keyword, or a close variation, a few more times where it fits. Never force it.', 'publishrank' ) ),
			'sentence_length'     => array( __( 'Find the longest sentences and split each into two.', 'publishrank' ) ),
			'paragraph_length'    => array( __( 'Break long paragraphs after two to four sentences.', 'publishrank' ) ),
		);
		if ( isset( $by_id[ $id ] ) ) {
			return $by_id[ $id ];
		}
		foreach ( $by_id as $key => $steps ) {
			if ( '' !== $id && ( 0 === strpos( $id, $key ) || false !== strpos( $id, $key ) ) ) {
				return $steps;
			}
		}
		$by_group = array(
			'keyphrase'   => array( __( 'Use the focus keyword where it is missing, in words that read naturally.', 'publishrank' ) ),
			'headline'    => array( __( 'Rewrite the headline following the tips under “Headline check”.', 'publishrank' ) ),
			'snippet'     => array( __( 'Open “Search appearance” in the PublishRank box and adjust the SEO title or description until the preview looks right.', 'publishrank' ) ),
			'structure'   => array( __( 'Add subheadings, short paragraphs and a list where you enumerate things.', 'publishrank' ) ),
			'readability' => array( __( 'Shorten long sentences and replace jargon with everyday words.', 'publishrank' ) ),
			'media'       => array( __( 'Add a relevant image and describe it in its alternative text.', 'publishrank' ) ),
			'news'        => array( __( 'Check the byline, the dateline and the sources in the “Article and author details” section.', 'publishrank' ) ),
			'site'        => array( __( 'Link this article and related articles to each other.', 'publishrank' ) ),
		);
		return isset( $by_group[ $group ] ) ? $by_group[ $group ] : array( __( 'Open the full report for the details of this check.', 'publishrank' ) );
	}

	/* ------------------------------------------------------------------ Topics & questions */

	/** @return array{terms:array<int,array{word:string,count:int}>,phrases:array<int,array{word:string,count:int}>,missing:array<int,string>} */
	public static function topics( $html, $keyphrase = '' ) {
		$text  = self::lower( html_entity_decode( wp_strip_all_tags( (string) preg_replace( '#<(script|style)\b.*?</\1>#is', ' ', (string) $html ) ), ENT_QUOTES, 'UTF-8' ) );
		$toks  = ArticleIntelligence::tokens( $text );
		$stop  = self::stop();
		$terms = array();
		$pairs = array();
		$prev  = '';
		foreach ( $toks as $t ) {
			$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $t ) : strlen( $t );
			$keep = $len >= 4 && ! isset( $stop[ $t ] ) && ! is_numeric( $t );
			if ( $keep ) {
				$terms[ $t ] = isset( $terms[ $t ] ) ? $terms[ $t ] + 1 : 1;
				if ( '' !== $prev ) {
					$p           = $prev . ' ' . $t;
					$pairs[ $p ] = isset( $pairs[ $p ] ) ? $pairs[ $p ] + 1 : 1;
				}
			}
			$prev = $keep ? $t : '';
		}
		arsort( $terms );
		arsort( $pairs );
		$fmt = static function ( $list, $min, $max ) {
			$out = array();
			foreach ( $list as $w => $n ) {
				if ( $n < $min || count( $out ) >= $max ) {
					break;
				}
				$out[] = array( 'word' => (string) $w, 'count' => (int) $n );
			}
			return $out;
		};
		$missing = array();
		foreach ( self::key_words( $keyphrase ) as $w ) {
			if ( ! isset( $terms[ $w ] ) && false === strpos( $text, $w ) ) {
				$missing[] = $w;
			}
		}
		return array( 'terms' => $fmt( $terms, 2, 8 ), 'phrases' => $fmt( $pairs, 2, 5 ), 'missing' => $missing );
	}

	/** @return array<int,array{q:string,answered:bool}> */
	public static function questions( $keyphrase, $intent, $html, $lang = 'en' ) {
		$kp = trim( (string) $keyphrase );
		if ( '' === $kp || 0 !== strpos( (string) $lang, 'en' ) || preg_match( '/^(how|what|why|who|when|where|which|is|are|can|does|do|should)\b/i', $kp ) ) {
			return array();
		}
		$kp = preg_replace( '/^(best|top|cheap|buy)\s+/i', '', $kp );
		$by = array(
			'howto'         => array( 'How long does %s take?', 'What do you need for %s?', 'What are common mistakes with %s?' ),
			'comparison'    => array( 'Which %s is best for beginners?', 'How much does %s cost?', 'What should you look for in %s?' ),
			'transactional' => array( 'How much does %s cost?', 'Is %s worth it?', 'Where can you get %s?' ),
			'local'         => array( 'What are the opening hours for %s?', 'How do you get to %s?', 'Do you need to book %s?' ),
			'news'          => array( 'What happened with %s?', 'Why does %s matter?', 'What happens next with %s?' ),
			'navigational'  => array( 'How do you contact %s?', 'Where is %s?' ),
			'informational' => array( 'What is %s?', 'How does %s work?', 'Why is %s important?', 'What are examples of %s?' ),
		);
		$heads = '';
		if ( preg_match_all( '#<h[2-6]\b[^>]*>(.*?)</h[2-6]>#is', (string) $html, $m ) ) {
			$heads = self::lower( wp_strip_all_tags( implode( ' | ', $m[1] ) ) );
		}
		$out = array();
		foreach ( isset( $by[ $intent ] ) ? $by[ $intent ] : $by['informational'] as $tpl ) {
			$q     = sprintf( $tpl, $kp );
			$first = self::lower( strtok( $tpl, ' ' ) . ' ' . strtok( ' ' ) );
			$out[] = array( 'q' => $q, 'answered' => '' !== $heads && false !== strpos( $heads, trim( $first ) ) );
		}
		return $out;
	}

	/* ------------------------------------------------------------------ Helpers */

	private static function lower( $s ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $s, 'UTF-8' ) : strtolower( (string) $s );
	}

	/** Meaningful words of a phrase. @return array<int,string> */
	private static function key_words( $phrase ) {
		$stop = self::stop();
		$out  = array();
		foreach ( ArticleIntelligence::tokens( self::lower( $phrase ) ) as $t ) {
			$len = function_exists( 'mb_strlen' ) ? mb_strlen( $t ) : strlen( $t );
			if ( $len >= 3 && ! isset( $stop[ $t ] ) ) {
				$out[] = $t;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/** @return array<string,bool> */
	private static function stop() {
		static $set = null;
		if ( null === $set ) {
			$set = array_fill_keys( explode( ' ', 'about above after again against also although always among another around because been before being below between both cannot could does doing down during each either else even ever every from further have having here hers herself himself however into itself just less many might more most much must myself near never next none once only other others ought ours ourselves over own same shall should since some such than that their theirs them themselves then there these they this those though through thus together under until upon very were what when where whether which while whom whose will with within without would your yours yourself yourselves said says say will also like well make made many much year years time first last one two three new the and for are but not you all any can had her was our out day get has him his how man now old see way who boy did its let put too use best top how what why who when with from that this have' ), true );
		}
		return $set;
	}

	/* ------------------------------------------------------------------ Editor box */

	public function box( $post_type, $post = null ) {
		if ( ! self::enabled() || ! in_array( (string) $post_type, ArticleIntelligence::supported_post_types(), true ) ) {
			return;
		}
		add_meta_box( 'publishrank-smart-coach', __( 'PublishRank Smart Coach', 'publishrank' ), array( $this, 'render' ), $post_type, 'normal', 'high' );
	}

	public function render( $post ) {
		echo '<div class="pr-coach" id="pr-coach" data-post="' . (int) $post->ID . '">';
		\PublishRankSEO\Admin\HowTo::render(
			'smart-coach',
			__( 'How to use the Smart Coach', 'publishrank' ),
			array(
				__( 'Write your headline and text as usual. The coach refreshes a moment after you stop typing.', 'publishrank' ),
				__( 'Read “What searchers want” first: it tells you what kind of page people expect for your focus keyword.', 'publishrank' ),
				__( 'Work through “Next steps” from the top. Each one says why it matters and how to do it.', 'publishrank' ),
				__( 'Advice is a guide, not a rule. If a tip would make the article worse for readers, leave it.', 'publishrank' ),
			)
		);
		echo '<div class="pr-coach__body" id="pr-coach-body" aria-live="polite"><p class="pr-coach__loading">' . esc_html__( 'Reading your article…', 'publishrank' ) . '</p></div>';
		echo '<noscript><p>' . esc_html__( 'The Smart Coach needs JavaScript.', 'publishrank' ) . '</p></noscript></div>';
	}

	public function assets( $hook ) {
		if ( ( 'post.php' !== $hook && 'post-new.php' !== $hook ) || ! self::enabled() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( (string) $screen->post_type, ArticleIntelligence::supported_post_types(), true ) ) {
			return;
		}
		$css = PUBLISHRANK_SEO_PATH . 'assets/css/smart-coach.css';
		$js  = PUBLISHRANK_SEO_PATH . 'assets/js/smart-coach.js';
		wp_enqueue_style( 'publishrank-smart-coach', Branding::asset_url( 'css/smart-coach.css' ), array(), Branding::version() . '.' . (int) @filemtime( $css ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		wp_enqueue_script( 'publishrank-smart-coach', Branding::asset_url( 'js/smart-coach.js' ), array(), Branding::version() . '.' . (int) @filemtime( $js ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		wp_localize_script(
			'publishrank-smart-coach',
			'publishrankCoach',
			array(
				'root'  => esc_url_raw( rest_url( 'publishrank/v1' . self::ROUTE ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array(
					'intent'      => __( 'What searchers want', 'publishrank' ),
					'expected'    => __( 'Pages that answer this well usually have:', 'publishrank' ),
					'has'         => __( 'in your article', 'publishrank' ),
					'missing'     => __( 'not found yet', 'publishrank' ),
					'headline'    => __( 'Headline check', 'publishrank' ),
					'chars'       => __( 'characters', 'publishrank' ),
					'words'       => __( 'words', 'publishrank' ),
					'balance'     => __( 'Word balance', 'publishrank' ),
					'common'      => __( 'Everyday words', 'publishrank' ),
					'uncommon'    => __( 'Specific words', 'publishrank' ),
					'emotional'   => __( 'Feeling words', 'publishrank' ),
					'power'       => __( 'Attention words', 'publishrank' ),
					'balanceNote' => __( 'Word balance is worked out for English headlines.', 'publishrank' ),
					'next'        => __( 'Next steps', 'publishrank' ),
					'allDone'     => __( 'Nothing left to fix in the analysis. Read the article once more as a reader would, then publish.', 'publishrank' ),
					'why'         => __( 'Why it matters', 'publishrank' ),
					'how'         => __( 'How to do it', 'publishrank' ),
					'topics'      => __( 'What your text is about', 'publishrank' ),
					'topicsHelp'  => __( 'The words and word pairs you use most. If your subject is not among them, the article may be drifting.', 'publishrank' ),
					'topicsNone'  => __( 'Not enough text yet to tell.', 'publishrank' ),
					'missingKp'   => __( 'Words from your focus keyword that do not appear in the text:', 'publishrank' ),
					'questions'   => __( 'Questions readers often ask', 'publishrank' ),
					'questHelp'   => __( 'Answer the ones that fit under their own subheading, or add them to an FAQ block.', 'publishrank' ),
					'answered'    => __( 'covered by a subheading', 'publishrank' ),
					'open'        => __( 'not covered yet', 'publishrank' ),
					'error'       => __( 'The coach could not read the article just now. It will try again when you next type.', 'publishrank' ),
					'score'       => __( 'Headline score', 'publishrank' ),
					'good'        => __( 'Working well', 'publishrank' ),
					'tips'        => __( 'To improve', 'publishrank' ),
				),
			)
		);
	}
}
