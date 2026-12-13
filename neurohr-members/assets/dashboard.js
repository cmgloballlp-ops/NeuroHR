/* NeuroHR Members: Dashboard tabs (Latest for You) and calendar type filters. */
( function () {
	'use strict';
	document.querySelectorAll( '[data-nhd-filter]' ).forEach( function ( box ) {
		var buttons = box.querySelectorAll( '[data-nhd-show]' );
		if ( ! buttons.length ) {
			return;
		}
		var feed = box.querySelector( '[data-nhd-max]' );
		var max = feed ? parseInt( feed.getAttribute( 'data-nhd-max' ), 10 ) || 5 : 0;
		function show( kind ) {
			buttons.forEach( function ( b ) {
				var on = b.getAttribute( 'data-nhd-show' ) === kind;
				b.classList.toggle( 'is-on', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			var shown = 0;
			var last = null;
			box.querySelectorAll( '[data-type]' ).forEach( function ( el ) {
				var match = '' === kind || el.getAttribute( 'data-type' ) === kind;
				var hide = ! match || ( max && shown >= max );
				el.hidden = hide;
				el.classList.remove( 'is-last' );
				if ( ! hide ) {
					shown++;
					last = el;
				}
			} );
			if ( last ) {
				last.classList.add( 'is-last' );
			}
			// Calendar: months with nothing left are hidden.
			box.querySelectorAll( '.nhd-cal__month' ).forEach( function ( m ) {
				m.hidden = ! m.querySelector( '[data-type]:not([hidden])' );
			} );
		}
		show( '' );
		buttons.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				show( b.getAttribute( 'data-nhd-show' ) );
			} );
		} );
	} );
} )();
