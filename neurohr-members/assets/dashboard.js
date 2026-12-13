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
			// "See All …" of the chosen tab only (none on All).
			box.querySelectorAll( '[data-nhd-for]' ).forEach( function ( l ) {
				l.hidden = l.getAttribute( 'data-nhd-for' ) !== kind;
			} );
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

/* Calendar [nhm_hr_dates]: month ‹ › and Today, type filter, a day narrows the list under it. */
( function () {
	'use strict';
	document.querySelectorAll( '[data-nhd-cal]' ).forEach( function ( cal ) {
		var months = Array.prototype.slice.call( cal.querySelectorAll( '.nhd-cal__month' ) );
		if ( ! months.length ) {
			return;
		}
		var title = cal.querySelector( '[data-nhd-title]' );
		var prev = cal.querySelector( '[data-nhd-prev]' );
		var next = cal.querySelector( '[data-nhd-next]' );
		var cur = 0;
		var type = '';

		function pickDay( month, day ) {
			month.querySelectorAll( '.nhd-cal__day.is-picked' ).forEach( function ( d ) {
				d.classList.remove( 'is-picked' );
				d.setAttribute( 'aria-pressed', 'false' );
			} );
			var head = month.querySelector( '[data-nhd-listtitle]' );
			var all = month.querySelector( '[data-nhd-all]' );
			var shown = 0;
			month.querySelectorAll( '.nhd-cal__list .nhd-date' ).forEach( function ( row ) {
				var okType = '' === type || row.getAttribute( 'data-type' ) === type;
				var okDay = ! day || ( ' ' + row.getAttribute( 'data-days' ) + ' ' ).indexOf( ' ' + day + ' ' ) >= 0;
				row.hidden = ! ( okType && okDay );
				if ( ! row.hidden ) {
					shown++;
				}
			} );
			var none = month.querySelector( '[data-nhd-none]' );
			if ( none ) {
				none.hidden = shown > 0;
			}
			if ( day ) {
				var btn = month.querySelector( '[data-day="' + day + '"]' );
				if ( btn ) {
					btn.classList.add( 'is-picked' );
					btn.setAttribute( 'aria-pressed', 'true' );
					head.textContent = btn.getAttribute( 'aria-label' ).split( ',' )[ 0 ];
				}
			} else {
				head.textContent = head.getAttribute( 'data-month-text' );
			}
			all.hidden = ! day;
		}

		function show( i ) {
			cur = Math.max( 0, Math.min( months.length - 1, i ) );
			months.forEach( function ( m, k ) {
				m.hidden = k !== cur;
			} );
			title.textContent = months[ cur ].getAttribute( 'data-title' );
			prev.disabled = 0 === cur;
			next.disabled = months.length - 1 === cur;
			pickDay( months[ cur ], '' );
		}

		function filter( t ) {
			type = t;
			cal.querySelectorAll( '[data-nhd-type]' ).forEach( function ( b ) {
				var on = b.getAttribute( 'data-nhd-type' ) === t;
				b.classList.toggle( 'is-on', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			cal.querySelectorAll( '.nhd-cal__ev' ).forEach( function ( ev ) {
				ev.hidden = '' !== t && ev.getAttribute( 'data-type' ) !== t;
			} );
			var picked = months[ cur ].querySelector( '.nhd-cal__day.is-picked' );
			pickDay( months[ cur ], picked ? picked.getAttribute( 'data-day' ) : '' );
		}

		prev.addEventListener( 'click', function () { show( cur - 1 ); } );
		next.addEventListener( 'click', function () { show( cur + 1 ); } );
		cal.querySelector( '[data-nhd-today]' ).addEventListener( 'click', function () { show( 0 ); } );
		cal.addEventListener( 'click', function ( e ) {
			var t = e.target.closest( '[data-nhd-type]' );
			if ( t ) {
				filter( t.getAttribute( 'data-nhd-type' ) );
				return;
			}
			var d = e.target.closest( '[data-day]' );
			if ( d ) {
				var month = d.closest( '.nhd-cal__month' );
				pickDay( month, d.classList.contains( 'is-picked' ) ? '' : d.getAttribute( 'data-day' ) );
				var list = month.querySelector( '.nhd-cal__list' );
				if ( window.matchMedia( '(max-width: 768px)' ).matches && list ) {
					list.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
				}
				return;
			}
			if ( e.target.closest( '[data-nhd-all]' ) ) {
				pickDay( e.target.closest( '.nhd-cal__month' ), '' );
			}
		} );
		show( 0 );
	} );
} )();
