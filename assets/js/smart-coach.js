/* PublishRank Smart Coach (3.2): plain advice under the editor. Works in the classic and the block editor. */
( function () {
	'use strict';
	var cfg = window.publishrankCoach;
	var box = document.getElementById( 'pr-coach-body' );
	var root = document.getElementById( 'pr-coach' );
	if ( ! cfg || ! box || ! root ) { return; }
	var t = cfg.i18n, timer = null, last = '', busy = false, again = false;

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } );
	}
	function blockEditor() {
		try {
			var sel = window.wp && wp.data && wp.data.select && wp.data.select( 'core/editor' );
			return sel && typeof sel.getEditedPostAttribute === 'function' && sel.getCurrentPostId && sel.getCurrentPostId() ? sel : null;
		} catch ( e ) { return null; }
	}
	function field( name ) {
		var el = document.querySelector( '[name="' + name + '"]' );
		return el ? String( el.value || '' ) : null;
	}
	function read() {
		var sel = blockEditor(), out = { post_id: parseInt( root.getAttribute( 'data-post' ), 10 ) || 0 };
		if ( sel ) {
			out.title = sel.getEditedPostAttribute( 'title' ) || '';
			out.content = sel.getEditedPostAttribute( 'content' ) || '';
			var meta = sel.getEditedPostAttribute( 'meta' ) || {};
			if ( meta._publishrank_seo_focus_keyword ) { out.keyphrase = meta._publishrank_seo_focus_keyword; }
			if ( meta._publishrank_seo_title ) { out.seo_title = meta._publishrank_seo_title; }
			if ( meta._publishrank_seo_description ) { out.description = meta._publishrank_seo_description; }
		} else {
			var title = document.getElementById( 'title' );
			out.title = title ? title.value : '';
			var ed = window.tinymce && window.tinymce.get && window.tinymce.get( 'content' );
			var ta = document.getElementById( 'content' );
			out.content = ed && ! ed.isHidden() ? ed.getContent() : ( ta ? ta.value : '' );
		}
		[ [ 'keyphrase', '_publishrank_seo_focus_keyword' ], [ 'seo_title', '_publishrank_seo_title' ], [ 'description', '_publishrank_seo_description' ] ].forEach( function ( pair ) {
			var v = field( pair[ 1 ] );
			if ( v !== null && v !== '' ) { out[ pair[ 0 ] ] = v; }
		} );
		return out;
	}

	function meter( value ) {
		var tone = value >= 70 ? 'good' : ( value >= 45 ? 'ok' : 'low' );
		return '<span class="pr-coach__meter pr-coach__meter--' + tone + '" role="img" aria-label="' + esc( t.score ) + ': ' + value + '/100"><span style="width:' + Math.max( 4, Math.min( 100, value ) ) + '%"></span></span>';
	}
	function bar( label, pct ) {
		return '<div class="pr-coach__bar"><span class="pr-coach__bar-label">' + esc( label ) + '</span><span class="pr-coach__bar-track"><span style="width:' + Math.min( 100, pct ) + '%"></span></span><span class="pr-coach__bar-num">' + pct + '%</span></div>';
	}
	function list( items, cls ) {
		if ( ! items || ! items.length ) { return ''; }
		return '<ul class="pr-coach__list ' + ( cls || '' ) + '">' + items.map( function ( i ) { return '<li>' + esc( i ) + '</li>'; } ).join( '' ) + '</ul>';
	}

	function draw( d ) {
		var h = '';
		// 1. Intent.
		var it = d.intent || {};
		h += '<section class="pr-coach__card pr-coach__card--intent"><h3>' + esc( t.intent ) + '</h3>';
		h += '<p class="pr-coach__lead"><span class="pr-coach__pill pr-coach__pill--' + esc( it.type ) + '">' + esc( it.label ) + '</span></p>';
		h += '<p>' + esc( it.wants ) + '</p>';
		if ( it.items && it.items.length ) {
			h += '<p class="pr-coach__sub">' + esc( t.expected ) + '</p><ul class="pr-coach__checks">';
			it.items.forEach( function ( i ) {
				h += '<li class="' + ( i.done ? 'is-done' : 'is-open' ) + '"><span class="pr-coach__mark" aria-hidden="true">' + ( i.done ? '✓' : '○' ) + '</span><span>' + esc( i.text ) + ' <em>(' + esc( i.done ? t.has : t.missing ) + ')</em></span></li>';
			} );
			h += '</ul>';
		}
		h += '<p class="pr-coach__basis">' + esc( it.basis ) + '</p></section>';

		// 2. Headline.
		var hd = d.headline || {};
		h += '<section class="pr-coach__card pr-coach__card--headline"><h3>' + esc( t.headline ) + '</h3>';
		h += '<div class="pr-coach__score"><strong>' + ( hd.score || 0 ) + '</strong><span>/100</span>' + meter( hd.score || 0 ) + '</div>';
		h += '<p class="pr-coach__facts">' + ( hd.type_label ? esc( hd.type_label ) + ' · ' : '' ) + ( hd.chars || 0 ) + ' ' + esc( t.chars ) + ' · ' + ( hd.words || 0 ) + ' ' + esc( t.words ) + '</p>';
		if ( hd.balance && typeof hd.balance.common === 'number' ) {
			h += '<p class="pr-coach__sub">' + esc( t.balance ) + '</p>' + bar( t.common, hd.balance.common ) + bar( t.uncommon, hd.balance.uncommon ) + bar( t.emotional, hd.balance.emotional ) + bar( t.power, hd.balance.power );
		} else if ( hd.chars ) {
			h += '<p class="pr-coach__basis">' + esc( t.balanceNote ) + '</p>';
		}
		if ( hd.good && hd.good.length ) { h += '<p class="pr-coach__sub">' + esc( t.good ) + '</p>' + list( hd.good, 'pr-coach__list--good' ); }
		if ( hd.tips && hd.tips.length ) { h += '<p class="pr-coach__sub">' + esc( t.tips ) + '</p>' + list( hd.tips, 'pr-coach__list--tips' ); }
		h += '</section>';

		// 3. Next steps.
		h += '<section class="pr-coach__card pr-coach__card--wide"><h3>' + esc( t.next ) + '</h3>';
		if ( d.actions && d.actions.length ) {
			h += '<ol class="pr-coach__steps">';
			d.actions.forEach( function ( a, n ) {
				h += '<li><details' + ( n === 0 ? ' open' : '' ) + '><summary><span class="pr-coach__impact pr-coach__impact--' + esc( a.impact ) + '">' + esc( a.impact_label ) + '</span><span class="pr-coach__step-title">' + esc( a.title ) + '</span></summary>';
				h += '<div class="pr-coach__step-body"><p><strong>' + esc( t.why ) + ':</strong> ' + esc( a.why ) + '</p><p><strong>' + esc( t.how ) + ':</strong></p>' + list( a.how ) + '</div></details></li>';
			} );
			h += '</ol>';
		} else {
			h += '<p class="pr-coach__done">' + esc( t.allDone ) + '</p>';
		}
		if ( d.note ) { h += '<p class="pr-coach__basis">' + esc( d.note ) + '</p>'; }
		h += '</section>';

		// 4. Topics.
		var tp = d.topics || {};
		h += '<section class="pr-coach__card"><h3>' + esc( t.topics ) + '</h3><p class="pr-coach__basis">' + esc( t.topicsHelp ) + '</p>';
		var chips = ( tp.phrases || [] ).concat( tp.terms || [] );
		if ( chips.length ) {
			h += '<p class="pr-coach__chips">' + chips.map( function ( c ) { return '<span class="pr-coach__chip">' + esc( c.word ) + ' <b>' + c.count + '</b></span>'; } ).join( '' ) + '</p>';
		} else {
			h += '<p>' + esc( t.topicsNone ) + '</p>';
		}
		if ( tp.missing && tp.missing.length ) {
			h += '<p class="pr-coach__warn">' + esc( t.missingKp ) + ' <strong>' + esc( tp.missing.join( ', ' ) ) + '</strong></p>';
		}
		h += '</section>';

		// 5. Questions.
		if ( d.questions && d.questions.length ) {
			h += '<section class="pr-coach__card"><h3>' + esc( t.questions ) + '</h3><p class="pr-coach__basis">' + esc( t.questHelp ) + '</p><ul class="pr-coach__checks">';
			d.questions.forEach( function ( q ) {
				h += '<li class="' + ( q.answered ? 'is-done' : 'is-open' ) + '"><span class="pr-coach__mark" aria-hidden="true">' + ( q.answered ? '✓' : '○' ) + '</span><span>' + esc( q.q ) + ' <em>(' + esc( q.answered ? t.answered : t.open ) + ')</em></span></li>';
			} );
			h += '</ul></section>';
		}
		h += '<p class="pr-coach__private">' + esc( d[ 'private' ] ) + '</p>';
		// Keep opened steps open across refreshes.
		var open = {};
		box.querySelectorAll( '.pr-coach__steps details' ).forEach( function ( el, n ) { open[ n ] = el.open; } );
		var had = box.querySelector( '.pr-coach__steps' );
		box.innerHTML = h;
		if ( had ) { box.querySelectorAll( '.pr-coach__steps details' ).forEach( function ( el, n ) { if ( n in open ) { el.open = open[ n ]; } } ); }
		root.setAttribute( 'data-ready', '1' );
	}

	function run() {
		var data = read(), key = JSON.stringify( data );
		if ( key === last ) { return; }
		if ( busy ) { again = true; return; }
		busy = true; last = key;
		fetch( cfg.root, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce }, body: key } )
			.then( function ( r ) { if ( ! r.ok ) { throw new Error( 'http ' + r.status ); } return r.json(); } )
			.then( draw )
			.catch( function () {
				last = '';
				if ( ! box.querySelector( '.pr-coach__card' ) ) { box.innerHTML = '<p class="pr-coach__warn">' + esc( t.error ) + '</p>'; }
			} )
			.then( function () { busy = false; if ( again ) { again = false; schedule(); } } );
	}
	function schedule() { clearTimeout( timer ); timer = setTimeout( run, 900 ); }

	document.addEventListener( 'input', schedule, true );
	document.addEventListener( 'change', schedule, true );
	// The block editor's store changes many times a second; only restart the wait when the article itself changed,
	// otherwise the coach would never get a quiet moment to refresh.
	if ( window.wp && wp.data && wp.data.subscribe ) {
		var seen = '';
		wp.data.subscribe( function () {
			var sel = blockEditor();
			if ( ! sel ) { return; }
			var meta = sel.getEditedPostAttribute( 'meta' ) || {};
			var now = ( sel.getEditedPostAttribute( 'title' ) || '' ) + '\u0001' + ( sel.getEditedPostAttribute( 'content' ) || '' ).length + '\u0001' + ( meta._publishrank_seo_focus_keyword || '' );
			if ( now !== seen ) { seen = now; schedule(); }
		} );
	}
	var tries = 0, hook = setInterval( function () {
		var ed = window.tinymce && window.tinymce.get && window.tinymce.get( 'content' );
		if ( ed ) { ed.on( 'keyup change input undo redo SetContent', schedule ); clearInterval( hook ); schedule(); }
		if ( ++tries > 40 ) { clearInterval( hook ); }
	}, 500 );
	setTimeout( run, 600 );
}() );
