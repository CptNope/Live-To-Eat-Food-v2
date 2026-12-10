/* Live to Eat Food on the front end: video play, filters, Roulette and the VIP flyer field. Plain JS, no dependencies. */
( function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	function $$( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }

	// Tina's video: a still until pressed, then the best copy's own player in place (the server picks it).
	// TikTok's player says when it's ready; if it doesn't (TikTok busy, blocked on the network, or the
	// video gone), switch to another copy when there is one, or offer the video on TikTok and a retry.
	var hosts = /^https:\/\/www\.(youtube-nocookie\.com|instagram\.com|facebook\.com|tiktok\.com)\//;
	// Wires one paused player and returns its play function (null when it can't play here).
	function player( box ) {
		var btn = box.querySelector( '.tt-play' ), src = box.getAttribute( 'data-embed' );
		if ( ! btn || ! src || ! hosts.test( src ) ) return null;
		var alt = box.getAttribute( 'data-alt' ) || '', url = box.getAttribute( 'data-url' ) || '', label = box.getAttribute( 'data-label' ) || 'TikTok';
		function frame( s ) {
			var f = document.createElement( 'iframe' );
			f.src = s;
			f.title = box.getAttribute( 'data-title' ) || 'Tina’s video';
			f.allow = 'autoplay; fullscreen; encrypted-media; picture-in-picture';
			f.setAttribute( 'allowfullscreen', '' );
			f.className = 'tt-frame';
			box.innerHTML = '';
			box.appendChild( f );
			if ( /^https:\/\/www\.tiktok\.com\//.test( s ) ) watch( f );
			return f;
		}
		function failed() {
			if ( alt && hosts.test( alt ) ) { var a = alt; alt = ''; frame( a ); return; }
			var panel = document.createElement( 'div' );
			panel.className = 'tt-fail';
			panel.setAttribute( 'role', 'status' );
			panel.innerHTML = '<p><b>' + label + ' didn’t load the video here.</b> It happens when ' + label + ' is busy or blocked on your network.</p>';
			if ( url ) {
				var go = document.createElement( 'a' );
				go.className = 'ltef-btn ltef-btn--sm'; go.href = url; go.target = '_blank'; go.rel = 'noopener';
				go.textContent = 'Watch it on ' + label;
				panel.appendChild( go );
			}
			var again = document.createElement( 'button' );
			again.type = 'button'; again.className = 'tt-again'; again.textContent = 'Try again';
			again.addEventListener( 'click', function () { frame( src ).focus(); } );
			panel.appendChild( again );
			box.appendChild( panel );
		}
		function watch( f ) {
			var done = false;
			var timer = setTimeout( function () { if ( ! done ) { done = true; window.removeEventListener( 'message', hear ); failed(); } }, 9000 );
			function hear( e ) {
				if ( e.origin !== 'https://www.tiktok.com' || e.source !== f.contentWindow ) return;
				var d = e.data;
				if ( typeof d === 'string' ) { try { d = JSON.parse( d ); } catch ( x ) { return; } }
				if ( ! d || ! d[ 'x-tiktok-player' ] ) return;
				if ( d.type === 'onPlayerReady' || ( d.type === 'onStateChange' && d.value === 1 ) ) {
					done = true; clearTimeout( timer ); window.removeEventListener( 'message', hear );
				} else if ( d.type === 'onPlayerError' && d.value && [ 1001, 2001, 3001 ].indexOf( Number( d.value.errorCode ) ) > -1 ) {
					done = true; clearTimeout( timer ); window.removeEventListener( 'message', hear ); failed();
				}
			}
			window.addEventListener( 'message', hear );
		}
		function play() { frame( src ).focus(); }
		btn.addEventListener( 'click', play );
		return play;
	}
	$$( '.tt' ).forEach( player );

	// A card's photo plays Tina's video right in the card: the card grows to the video's shape while it plays,
	// and its ✕ (or starting another card) puts the photo back, which stops the video.
	var playing = null;
	function stopCard( card ) {
		var v = card.querySelector( '.ltef-card__vid' );
		if ( v ) v.remove();
		card.classList.remove( 'is-playing' );
		if ( playing === card ) playing = null;
	}
	$$( '.ltef-card__play' ).forEach( function ( b ) {
		var card = b.closest( '.ltef-card' ), tpl = card && card.querySelector( 'template.ltef-card__video' );
		var tt = tpl && tpl.content.querySelector( '.tt' );
		if ( ! tt ) return;
		b.hidden = false;
		b.addEventListener( 'click', function () {
			if ( playing && playing !== card ) stopCard( playing );
			var wrap = document.createElement( 'div' ), x = document.createElement( 'button' );
			wrap.className = 'ltef-card__vid';
			x.type = 'button'; x.className = 'ltef-card__stop';
			x.setAttribute( 'aria-label', 'Close the video' );
			x.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6.5 6.5l11 11M17.5 6.5l-11 11" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"/></svg>';
			x.addEventListener( 'click', function () { stopCard( card ); b.focus(); } );
			var box = tt.cloneNode( true );
			wrap.appendChild( box );
			wrap.appendChild( x );
			card.insertBefore( wrap, card.firstChild );
			card.classList.add( 'is-playing' );
			playing = card;
			var go = player( box );
			if ( go ) go();
		} );
	} );

	// Chip groups that filter a list by data attributes (Woo-pons, jobs).
	function chipFilter( chipAttr, itemSel, itemAttr, countEl, word ) {
		var chips = $$( '[' + chipAttr + ']' );
		if ( ! chips.length ) return;
		chips.forEach( function ( c ) {
			c.addEventListener( 'click', function () {
				var v = c.getAttribute( chipAttr ), n = 0;
				chips.forEach( function ( x ) { x.setAttribute( 'aria-pressed', x === c ? 'true' : 'false' ); } );
				$$( itemSel ).forEach( function ( it ) {
					var show = v === 'all' || ( ' ' + it.getAttribute( itemAttr ) + ' ' ).indexOf( ' ' + v + ' ' ) > -1;
					it.hidden = ! show; if ( show ) n++;
				} );
				var ce = document.querySelector( countEl );
				if ( ce ) ce.textContent = n + ' ' + word + ( n === 1 ? '' : 's' );
			} );
		} );
	}
	chipFilter( 'data-deal-filter', '.ltef-woopons .ltef-coupon', 'data-tags', '[data-deal-count]', 'deal' );
	chipFilter( 'data-job-filter', '.job-row', 'data-job', '[data-job-count]', 'job' );

	// Explore: search what Tina ordered, cravings, neighborhoods, only her places.
	var ex = document.querySelector( '[data-explore-form]' );
	if ( ex ) {
		var q = ex.querySelector( '[data-explore-q]' ), cr = ex.querySelector( '[data-explore-craving]' ), ar = ex.querySelector( '[data-explore-area]' ), kd = ex.querySelector( '[data-explore-kind]' ), tb = ex.querySelector( '[data-explore-tina]' );
		var rows = $$( '.place-row' ), list = rows.length ? rows[0].parentNode : null, base = rows.filter( function ( r ) { return ! r.hasAttribute( 'data-beyond' ); } ).length, feed = document.querySelector( '.ltef-explore .ltef-slot--feed' );
		var countEl = document.querySelector( '[data-explore-count]' ), empty = document.querySelector( '[data-explore-empty]' );
		var PAGE = 24, limit = PAGE, more = document.querySelector( '[data-explore-more]' );
		var apply = function ( keep ) {
			// Same clean-up as the server's search text: no accents, apostrophes or hashtags; every word must match.
			var t = ( q.value || '' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase().replace( /[\u2018\u2019\u02BC'#]/g, '' ).replace( /[^a-z0-9$&]+/g, ' ' ).trim(), words = t ? t.split( ' ' ) : [], k = kd ? kd.value : '', c = cr.value, a = ar.value, only = tb.getAttribute( 'aria-pressed' ) === 'true', matched = [];
			if ( ! keep ) limit = PAGE;
			rows.forEach( function ( r ) {
				var name = ' ' + r.getAttribute( 'data-name' );
				var ok = ( ! r.hasAttribute( 'data-beyond' ) || words.length ) &&
					words.every( function ( w ) { return name.indexOf( ' ' + w ) > -1; } ) &&
					( ! k || r.getAttribute( 'data-kind' ) === k ) &&
					( ! c || ( ' ' + r.getAttribute( 'data-cravings' ) + ' ' ).indexOf( ' ' + c + ' ' ) > -1 ) &&
					( ! a || ( ' ' + r.getAttribute( 'data-area' ) + ' ' ).indexOf( ' ' + a + ' ' ) > -1 ) &&
					( ! only || r.getAttribute( 'data-tina' ) === '1' );
				if ( ok ) matched.push( r );
			} );
			// A search lists places whose name matches first, then the rest in their usual order.
			if ( words.length ) {
				var rank = function ( r ) { var n = ' ' + ( r.getAttribute( 'data-title' ) || '' ) + ' '; return n.indexOf( ' ' + t + ' ' ) > -1 ? 0 : ( words.every( function ( w ) { return n.indexOf( ' ' + w ) > -1; } ) ? 1 : 2 ); };
				matched = matched.map( function ( r, i ) { return [ rank( r ), i, r ]; } ).sort( function ( x, y ) { return x[0] - y[0] || x[1] - y[1]; } ).map( function ( x ) { return x[2]; } );
			}
			if ( list ) ( words.length ? matched : rows ).forEach( function ( r ) { list.appendChild( r ); } );
			var shown = matched.slice( 0, limit );
			rows.forEach( function ( r ) { r.hidden = shown.indexOf( r ) < 0; } );
			if ( feed ) { feed.hidden = shown.length < 4; if ( shown[ 3 ] ) shown[ 3 ].after( feed ); }
			if ( countEl ) countEl.textContent = ! t && ! k && ! c && ! a && ! only ? base + ' places' : matched.length + ' ' + ( 1 === matched.length ? 'place matches' : 'places match' );
			if ( more ) {
				var left = matched.length - shown.length;
				more.hidden = left <= 0;
				more.textContent = 'Show ' + Math.min( PAGE, left ) + ' more (' + left + ' left)';
			}
			if ( empty ) empty.hidden = matched.length !== 0;
			return shown;
		};
		if ( more ) {
			more.addEventListener( 'click', function () {
				var before = limit;
				limit += PAGE;
				var shown = apply( true ), first = shown[ before ];
				if ( first ) { var link = first.querySelector( 'a' ); if ( link ) link.focus(); }
			} );
		}
		apply();
		var timer;
		q.addEventListener( 'input', function () { clearTimeout( timer ); timer = setTimeout( function () { apply(); }, 150 ); } );
		[ cr, ar, kd ].forEach( function ( el ) { if ( el ) el.addEventListener( 'change', function () { apply(); } ); } );
		tb.addEventListener( 'click', function () { tb.setAttribute( 'aria-pressed', tb.getAttribute( 'aria-pressed' ) === 'true' ? 'false' : 'true' ); apply(); } );
		ex.addEventListener( 'submit', function ( e ) { e.preventDefault(); } );
	}

	// Run a Woo-pon: the flyer upload shows, and is required, only for a VIP Woo-pon.
	$$( 'form.ltef-form' ).forEach( function ( form ) {
		var tier = form.querySelector( 'select[name="tier"]' ), box = form.querySelector( '[data-vip-only]' );
		if ( ! tier || ! box ) return;
		var file = box.querySelector( 'input[type="file"]' );
		var sync = function () { var vip = tier.value === 'vip'; box.hidden = ! vip; file.required = vip; if ( ! vip ) file.value = ''; };
		tier.addEventListener( 'change', sync ); sync();
	} );

	// Explore: each verdict section shows its first eight places, with a button for the rest.
	$$( '[data-verdict-group]' ).forEach( function ( g ) {
		var cards = $$( '.cards > *', g );
		if ( cards.length <= 8 ) return;
		cards.slice( 8 ).forEach( function ( c ) { c.hidden = true; } );
		var name = ( g.querySelector( '.verdict-group__t' ) || {} ).textContent || 'places';
		var more = document.createElement( 'p' );
		more.className = 'verdict-group__more';
		more.innerHTML = '<button type="button" class="ltef-btn ltef-btn--alt" aria-expanded="false"></button>';
		var b = more.firstChild;
		b.textContent = 'Show all ' + cards.length + ' ' + name;
		b.addEventListener( 'click', function () {
			cards.slice( 8 ).forEach( function ( c ) { c.hidden = false; } );
			b.setAttribute( 'aria-expanded', 'true' );
			more.remove();
			var next = cards[8] && cards[8].querySelector( 'a' ); if ( next ) next.focus();
		} );
		g.appendChild( more );
	} );

	// Restaurant Roulette.
	var R = document.querySelector( '[data-roulette]' );
	if ( R ) {
		var data = [];
		try { data = JSON.parse( R.querySelector( '[data-roulette-places]' ).textContent ); } catch ( e ) {}
		var st = { where: 'tina', mood: '', with: '', town: '', food: '', turn: 0, pick: null, spinning: false };
		var wheel = R.querySelector( '[data-wheel]' ), btn = R.querySelector( '[data-spin]' ), label = R.querySelector( '[data-spin-label]' );
		var states = {}; $$( '[data-state]', R ).forEach( function ( s ) { states[ s.getAttribute( 'data-state' ) ] = s; } );
		var show = function ( name ) { Object.keys( states ).forEach( function ( k ) { states[ k ].hidden = k !== name; } ); };
		var pool = function () {
			return data.filter( function ( p ) {
				var where = st.where === 'all' || ( st.where === 'tina' ? p.tina : p.verdict === st.where );
				return where && ( ! st.town || p.town === st.town ) && ( ! st.food || ( p.food || [] ).indexOf( st.food ) > -1 ) && ( ! st.mood || p.cravings.indexOf( st.mood ) > -1 ) && ( ! st.with || p.with.indexOf( st.with ) > -1 );
			} );
		};
		var fill = function ( f, v ) { $$( '[data-f="' + f + '"]', R ).forEach( function ( el ) { el.textContent = v || ''; } ); };
		[ 'where', 'mood', 'with' ].forEach( function ( key ) {
			$$( '[data-' + key + ']', R ).forEach( function ( b ) {
				b.addEventListener( 'click', function () {
					if ( st.spinning ) return;
					st[ key ] = b.getAttribute( 'data-' + key );
					$$( '[data-' + key + ']', R ).forEach( function ( x ) { x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' ); } );
					if ( states.nomatch && ! states.nomatch.hidden ) show( '' );
				} );
			} );
		} );
		var foodSel = R.querySelector( '[data-roul-food]' );
		if ( foodSel ) foodSel.addEventListener( 'change', function () {
			st.food = foodSel.value;
			if ( states.nomatch && ! states.nomatch.hidden ) show( '' );
		} );
		var townSel = R.querySelector( '[data-roul-town]' );
		if ( townSel ) townSel.addEventListener( 'change', function () {
			st.town = townSel.value;
			if ( states.nomatch && ! states.nomatch.hidden ) show( '' );
		} );
		btn.addEventListener( 'click', function () {
			if ( st.spinning ) return;
			var cur = pool();
			if ( ! cur.length ) { show( 'nomatch' ); return; }
			var i = Math.floor( Math.random() * cur.length );
			if ( cur.length > 1 && st.pick && cur[ i ].id === st.pick.id ) i = ( i + 1 ) % cur.length;
			st.turn += 1440 + Math.floor( Math.random() * 360 );
			wheel.style.transform = 'rotate(' + st.turn + 'deg)';
			st.spinning = true; btn.setAttribute( 'aria-disabled', 'true' ); label.textContent = 'Spinning…';
			fill( 'count', String( cur.length ) ); show( 'spinning' );
			setTimeout( function () {
				var p = cur[ i ]; st.pick = p; st.spinning = false;
				btn.removeAttribute( 'aria-disabled' ); label.textContent = 'Spin again';
				[ 'name', 'meta', 'month', 'quote', 'dish' ].forEach( function ( k ) { fill( k, p[ k ] ); } );
				$$( '[data-if="tina"]', R ).forEach( function ( el ) { el.hidden = ! p.tina; } );
				$$( '.ordered', R ).forEach( function ( el ) { el.style.display = p.dish ? '' : 'none'; } ); // no "What Tina ordered" without a dish (.ordered is display: flex, so hidden alone won't do)
				$$( '[data-if="notyet"]', R ).forEach( function ( el ) { el.hidden = !! p.tina; } );
				[ 'favorite', 'dont-miss' ].forEach( function ( v ) { $$( '[data-if="' + v + '"]', R ).forEach( function ( el ) { el.hidden = p.verdict !== v; } ); } );
				$$( '[data-f="bg"]', R ).forEach( function ( el ) { el.style.background = p.bg; } );
				$$( '[data-f="img"]', R ).forEach( function ( el ) { el.src = p.img; } );
				$$( '[data-f="href"]', R ).forEach( function ( el ) { el.href = p.href; } );
				$$( '[data-f="maps"]', R ).forEach( function ( el ) { el.href = p.maps; el.setAttribute( 'aria-label', 'Get directions to ' + p.name + ' (opens maps)' ); } );
				$$( '[data-f="video"]', R ).forEach( function ( el ) { if ( p.url ) el.href = p.url; el.setAttribute( 'aria-label', 'Watch Tina’s video at ' + p.name + ' (opens a new tab)' ); } );
				// Her video right on the card: the thumbnail as a paused still, playing in place. A new spin replaces it, which stops it.
				var slot = R.querySelector( '[data-roul-vid]' ), card = states.pick;
				var playable = p.tina && p.embed && hosts.test( p.embed );
				slot.innerHTML = '';
				slot.hidden = ! playable;
				card.classList.toggle( 'has-vid', !! playable );
				$$( '[data-f="video"]', R ).forEach( function ( el ) { el.hidden = ! p.tina || !! playable; } );
				if ( playable ) {
					var box = document.createElement( 'div' ), esc = function ( t ) { var d = document.createElement( 'span' ); d.textContent = t; return d.innerHTML; };
					box.className = 'tt tt--sm' + ( p.thumb ? ' tt--cover' : '' );
					box.style.background = p.bg;
					box.setAttribute( 'data-embed', p.embed );
					box.setAttribute( 'data-alt', p.alt || '' );
					box.setAttribute( 'data-url', p.url || '' );
					box.setAttribute( 'data-label', p.vlabel || 'TikTok' );
					box.setAttribute( 'data-title', 'Tina’s video at ' + p.name );
					box.innerHTML = ( p.thumb ? '<img class="tt-cover" src="' + esc( p.thumb ) + '" alt="" width="540" height="960" decoding="async">' : '<span class="tt-plate" aria-hidden="true"></span><img src="' + esc( p.img ) + '" alt="" width="148" height="148">' )
						+ '<a class="tt-out" href="' + esc( p.url || '#' ) + '" target="_blank" rel="noopener">' + esc( p.vlabel ) + '<span class="vh"> (opens ' + esc( p.vlabel ) + ')</span></a>'
						+ '<button class="tt-play" type="button" aria-label="' + esc( 'Play Tina’s video at ' + p.name ) + '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5.5v13l11-6.5z" fill="currentColor"/></svg></button>';
					slot.appendChild( box );
					player( box );
				}
				show( 'pick' );
				var h = R.querySelector( '[data-f="name"]' ); if ( h ) h.focus( { preventScroll: false } );
			}, reduce ? 0 : 3200 );
		} );
	}

	/* Daily deals: one day at a time. The day chips become tabs; the page opens on today (or the day in the link). */
	var todayNum = String( new Date().getDay() );
	var todayCol = document.querySelector( '[data-ltef-days] .day-col[data-day="' + todayNum + '"]' );
	if ( todayCol ) todayCol.classList.add( 'is-today' );
	var dayGrid = document.querySelector( '[data-ltef-days]' );
	var dayNav  = document.querySelector( '[data-ltef-daytabs]' );
	if ( dayGrid && dayNav ) {
		var dayTabs = Array.prototype.slice.call( dayNav.querySelectorAll( 'a[data-day-tab]' ) );
		var dayCols = Array.prototype.slice.call( dayGrid.querySelectorAll( '.day-col' ) );
		dayNav.setAttribute( 'role', 'tablist' );
		dayNav.setAttribute( 'aria-label', 'Day of the week' );
		dayGrid.classList.add( 'is-one-day' );
		dayTabs.forEach( function ( t ) {
			var key = t.getAttribute( 'data-day-tab' );
			t.setAttribute( 'role', 'tab' );
			t.setAttribute( 'aria-controls', key );
			if ( t.getAttribute( 'data-day' ) === todayNum ) {
				t.classList.add( 'is-today' );
				t.insertAdjacentHTML( 'beforeend', '<span class="vh"> (today)</span>' );
			}
		} );
		dayCols.forEach( function ( c ) {
			c.setAttribute( 'role', 'tabpanel' );
			c.setAttribute( 'aria-labelledby', 'tab-' + c.id );
		} );
		var pickDay = function ( key, focus ) {
			dayTabs.forEach( function ( t ) {
				var on = t.getAttribute( 'data-day-tab' ) === key;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.setAttribute( 'tabindex', on ? '0' : '-1' );
				if ( on && focus ) t.focus();
				if ( on && t.scrollIntoView && dayNav.scrollWidth > dayNav.clientWidth ) t.scrollIntoView( { block: 'nearest', inline: 'center' } );
			} );
			dayCols.forEach( function ( c ) { c.hidden = c.id !== key; } );
		};
		var keys  = dayTabs.map( function ( t ) { return t.getAttribute( 'data-day-tab' ); } );
		var start = location.hash.slice( 1 );
		var todayTab = dayTabs.filter( function ( t ) { return t.getAttribute( 'data-day' ) === todayNum; } )[0];
		pickDay( keys.indexOf( start ) > -1 ? start : ( todayTab ? todayTab.getAttribute( 'data-day-tab' ) : keys[0] ), false );
		window.addEventListener( 'hashchange', function () {
			var k = location.hash.slice( 1 );
			if ( keys.indexOf( k ) > -1 ) pickDay( k, false );
		} );
		dayTabs.forEach( function ( t, i ) {
			t.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				pickDay( keys[ i ], false );
				if ( history.replaceState ) history.replaceState( null, '', '#' + keys[ i ] );
			} );
			t.addEventListener( 'keydown', function ( e ) {
				var to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: keys.length - 1 }[ e.key ];
				if ( undefined === to ) return;
				e.preventDefault();
				to = ( to + keys.length ) % keys.length;
				pickDay( keys[ to ], true );
				if ( history.replaceState ) history.replaceState( null, '', '#' + keys[ to ] );
			} );
		} );
	}

	/* Events: a List / Calendar switch, and the calendar a month at a time. #calendar in the link opens on it. */
	var evBox = document.querySelector( '[data-ltef-events]' );
	var evCal = evBox && evBox.querySelector( '[data-ltef-cal]' );
	if ( evBox && evCal ) {
		var evSwitch = evBox.querySelector( '.ev-switch' );
		var evList   = evBox.querySelector( '.ev-listview' );
		var evBtns   = Array.prototype.slice.call( evSwitch.querySelectorAll( '[data-ev-view]' ) );
		var calMonths = Array.prototype.slice.call( evCal.querySelectorAll( '.cal-month' ) );
		var calTitle  = evCal.querySelector( '.cal-title' );
		var calSteps  = Array.prototype.slice.call( evCal.querySelectorAll( '[data-cal-step]' ) );
		var calAt = 0;
		var pad2 = function ( n ) { return ( n < 10 ? '0' : '' ) + n; };
		var now = new Date();
		var isoToday = now.getFullYear() + '-' + pad2( now.getMonth() + 1 ) + '-' + pad2( now.getDate() );
		Array.prototype.forEach.call( evCal.querySelectorAll( '[data-date]' ), function ( el ) {
			var d = el.getAttribute( 'data-date' );
			if ( d === isoToday ) {
				el.classList.add( 'is-today' );
				var n = el.querySelector( '.cal-num, .cal-agenda__d' );
				if ( n ) n.insertAdjacentHTML( 'beforeend', '<span class="cal-today"> Today</span>' );
			} else if ( d < isoToday ) {
				el.classList.add( 'is-past' );
			}
		} );
		var showMonth = function ( i ) {
			calAt = Math.max( 0, Math.min( calMonths.length - 1, i ) );
			calMonths.forEach( function ( m, j ) { m.hidden = j !== calAt; } );
			calTitle.textContent = calMonths[ calAt ].getAttribute( 'data-label' );
			calSteps[0].disabled = 0 === calAt;
			calSteps[1].disabled = calMonths.length - 1 === calAt;
		};
		var setView = function ( v ) {
			var cal = 'calendar' === v;
			evCal.hidden  = ! cal;
			evList.hidden = cal;
			evBtns.forEach( function ( b ) { b.setAttribute( 'aria-pressed', b.getAttribute( 'data-ev-view' ) === v ? 'true' : 'false' ); } );
		};
		calSteps.forEach( function ( b ) {
			b.addEventListener( 'click', function () { showMonth( calAt + parseInt( b.getAttribute( 'data-cal-step' ), 10 ) ); } );
		} );
		evBtns.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var v = b.getAttribute( 'data-ev-view' );
				setView( v );
				if ( history.replaceState ) history.replaceState( null, '', 'calendar' === v ? '#calendar' : location.pathname + location.search );
			} );
		} );
		window.addEventListener( 'hashchange', function () { if ( '#calendar' === location.hash ) setView( 'calendar' ); } );
		evSwitch.hidden = false;
		showMonth( 0 );
		setView( '#calendar' === location.hash ? 'calendar' : 'list' );
	}

	/* Header menus: one open at a time; close on Escape or a click outside. */
	var menus = Array.prototype.slice.call( document.querySelectorAll( 'details[data-ltef-menu]' ) );
	menus.forEach( function ( d ) {
		d.addEventListener( 'toggle', function () {
			if ( d.open ) menus.forEach( function ( o ) { if ( o !== d ) o.open = false; } );
		} );
	} );
	document.addEventListener( 'click', function ( e ) {
		menus.forEach( function ( d ) { if ( d.open && ! d.contains( e.target ) ) d.open = false; } );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) return;
		menus.forEach( function ( d ) { if ( d.open ) { d.open = false; d.querySelector( 'summary' ).focus(); } } );
	} );

	/* Follow Tina: close on Escape or a tap outside; jump to the signup form when this page has one. */
	var fab = document.querySelector( '[data-follow-fab]' );
	if ( fab ) {
		document.addEventListener( 'click', function ( e ) { if ( fab.open && ! fab.contains( e.target ) ) fab.open = false; } );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && fab.open ) { fab.open = false; fab.querySelector( 'summary' ).focus(); }
		} );
		var su = fab.querySelector( '[data-follow-signup]' );
		var form = document.getElementById( 'crumbs-signup' );
		if ( su && form ) {
			su.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				fab.open = false;
				form.scrollIntoView( { behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'center' } );
				var email = form.querySelector( 'input[type="email"]' );
				if ( email ) setTimeout( function () { email.focus( { preventScroll: true } ); }, 400 );
			} );
		}
	}
	// Hours on a place page: pick out today and say whether it's open now, in Worcester time. Done here
	// because the page is cached; without script the table still shows every day.
	$$( '.hours' ).forEach( function ( box ) {
		var parts, now, day, mins;
		try {
			parts = {};
			new Intl.DateTimeFormat( 'en-US', { timeZone: 'America/New_York', weekday: 'short', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' } )
				.formatToParts( new Date() ).forEach( function ( p ) { parts[ p.type ] = p.value; } );
			day = [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ].indexOf( parts.weekday );
			mins = ( parseInt( parts.hour, 10 ) % 24 ) * 60 + parseInt( parts.minute, 10 );
		} catch ( e ) { return; }
		if ( day < 0 ) return;
		var rowFor = function ( d ) {
			return [].filter.call( box.querySelectorAll( 'tr[data-days]' ), function ( tr ) { return tr.getAttribute( 'data-days' ).split( ',' ).indexOf( String( d ) ) > -1; } )[ 0 ];
		};
		var today = rowFor( day );
		if ( ! today ) return;
		today.classList.add( 'is-today' );
		var label = function ( m ) {
			m = m % 1440;
			if ( 0 === m ) return 'midnight';
			if ( 720 === m ) return 'noon';
			var h = Math.floor( m / 60 ), mm = m % 60;
			return ( h % 12 || 12 ) + ( mm ? ':' + ( mm < 10 ? '0' : '' ) + mm : '' ) + ( h >= 12 ? 'pm' : 'am' );
		};
		var span = function ( tr ) {
			if ( ! tr || ! tr.hasAttribute( 'data-open' ) ) return null;
			var o = +tr.getAttribute( 'data-open' ), c = +tr.getAttribute( 'data-close' );
			return [ o, c <= o ? c + 1440 : c ];
		};
		var t = span( today ), y = span( rowFor( ( day + 6 ) % 7 ) ), msg = '';
		if ( y && y[1] > 1440 && mins < y[1] - 1440 ) msg = 'Open now, until ' + label( y[1] ); // Still open from last night.
		else if ( t && mins >= t[0] && mins < t[1] ) msg = 'Open now, until ' + label( t[1] );
		else if ( t && mins < t[0] ) msg = 'Closed now, opens at ' + label( t[0] );
		else if ( t || today.hasAttribute( 'data-closed' ) ) msg = 'Closed now';
		var out = box.querySelector( '.hours__now' );
		if ( msg && out ) {
			out.textContent = msg;
			out.className = 'hours__now ' + ( 0 === msg.indexOf( 'Open' ) ? 'is-open' : 'is-closed' );
			out.hidden = false;
		}
	} );
	// A paid ad with several approved lines shows one at random on each visit (the page is cached, so the
	// browser picks; without script the first line stays).
	$$( '[data-ltef-lines]' ).forEach( function ( el ) {
		try {
			var lines = JSON.parse( el.getAttribute( 'data-ltef-lines' ) );
			if ( lines && lines.length > 1 ) el.textContent = lines[ Math.floor( Math.random() * lines.length ) ];
		} catch ( e ) {}
	} );
} )();
