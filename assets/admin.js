( function () {
	'use strict';

	var cfg = window.p65wAdmin || {};

	function val( form, name ) {
		var el = form.querySelector( '[name="w[' + name + ']"]:checked' ) || form.querySelector( 'select[name="w[' + name + ']"]' );
		return el ? el.value : '';
	}

	// "kind=consumer", "form!=exact,hazard=repro|both_two": every rule must hold.
	function holds( form, rules ) {
		return rules.split( ',' ).every( function ( rule ) {
			var not = rule.indexOf( '!=' ) > -1;
			var parts = rule.split( not ? '!=' : '=' );
			var match = parts[ 1 ].split( '|' ).indexOf( val( form, parts[ 0 ] ) ) > -1;
			return not ? ! match : match;
		} );
	}

	function marks( root ) {
		root.querySelectorAll( '.p65w-opt' ).forEach( function ( opt ) {
			var input = opt.querySelector( 'input' );
			opt.classList.toggle( 'on', !! ( input && input.checked ) );
		} );
	}

	function refresh( form ) {
		form.querySelectorAll( '[data-show]' ).forEach( function ( el ) {
			el.hidden = ! holds( form, el.getAttribute( 'data-show' ) );
		} );
		var legacy = form.querySelector( '[name="w[form]"][value="legacy"]' );
		if ( legacy && legacy.checked && legacy.closest( '[data-show]' ).hidden ) {
			form.querySelector( '[name="w[form]"][value="full"]' ).checked = true;
			return refresh( form );
		}
		var two = 'both_two' === val( form, 'hazard' );
		form.querySelectorAll( '[data-label-two]' ).forEach( function ( label ) {
			label.textContent = label.getAttribute( two ? 'data-label-two' : 'data-label-one' );
		} );
		marks( form );
	}

	function post( action, data ) {
		data.append( 'action', action );
		data.append( 'nonce', cfg.nonce );
		return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: data } ).then( function ( r ) {
			return r.json();
		} );
	}

	function editor( form ) {
		var timer = null;
		var seq = 0;
		var error = form.querySelector( '.p65w-error' );
		var save = form.querySelector( '.p65w-save' );

		function preview() {
			var mine = ++seq;
			post( 'p65w_preview', new FormData( form ) ).then( function ( res ) {
				if ( mine !== seq || ! res || ! res.success ) {
					return;
				}
				form.querySelector( '.p65w-stagebody' ).innerHTML = res.data.stage;
				form.querySelector( '.p65w-src' ).textContent = res.data.source;
				form.querySelector( '.p65w-wallbody' ).innerHTML = res.data.wall;
				form.querySelector( '.p65w-count' ).textContent = res.data.count;
				error.hidden = ! res.data.error;
				error.textContent = res.data.error;
			} ).catch( function () {} );
		}

		function changed() {
			refresh( form );
			clearTimeout( timer );
			timer = setTimeout( preview, 250 );
		}

		form.addEventListener( 'input', changed );
		form.addEventListener( 'change', changed );
		form.addEventListener( 'submit', function () {
			save.disabled = true;
		} );

		// Product search and tokens.
		var search = form.querySelector( '.p65w-search' );
		var list = form.querySelector( '.p65w-results' );
		var tokens = form.querySelector( '.p65w-tokens' );
		var stimer = null;
		if ( search ) {
			search.addEventListener( 'input', function ( e ) {
				e.stopPropagation();
				clearTimeout( stimer );
				stimer = setTimeout( function () {
					var q = search.value.trim();
					if ( q.length < 2 ) {
						list.hidden = true;
						return;
					}
					var data = new FormData();
					data.append( 'q', q );
					post( 'p65w_search', data ).then( function ( res ) {
						list.innerHTML = '';
						var have = Array.prototype.map.call( tokens.querySelectorAll( 'input' ), function ( i ) {
							return i.value;
						} );
						( res && res.success ? res.data : [] ).forEach( function ( p ) {
							if ( have.indexOf( String( p.id ) ) > -1 ) {
								return;
							}
							var li = document.createElement( 'li' );
							var b = document.createElement( 'button' );
							b.type = 'button';
							b.textContent = p.name;
							b.addEventListener( 'click', function () {
								tokens.insertAdjacentHTML( 'beforeend', p.token );
								li.remove();
								search.value = '';
								list.hidden = true;
								search.focus();
								changed();
							} );
							li.appendChild( b );
							list.appendChild( li );
						} );
						list.hidden = ! list.children.length;
					} );
				}, 250 );
			} );
			search.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key ) {
					e.preventDefault();
					var first = list.querySelector( 'button' );
					if ( first ) {
						first.click();
					}
				}
			} );
		}
		form.addEventListener( 'click', function ( e ) {
			var x = e.target.closest( '.p65w-x' );
			if ( x ) {
				x.closest( '.p65w-token' ).remove();
				search.focus();
				changed();
			}
		} );

		refresh( form );
		if ( error.textContent === '' ) {
			preview();
		}
	}

	function display( form ) {
		function refreshDisplay() {
			marks( form );
			var mode = form.querySelector( '[name="display"]:checked' );
			form.querySelectorAll( '.p65w-demo' ).forEach( function ( d ) {
				d.hidden = !! mode && d.getAttribute( 'data-display' ) !== mode.value;
			} );
			var style = form.querySelector( '[name="style"]:checked' );
			var size = form.querySelector( '[name="size"]:checked' );
			form.querySelectorAll( '.p65w-demo .p65w' ).forEach( function ( panel ) {
				panel.className = panel.className.replace( /\bp65w--[\w-]+/g, '' ).trim();
				if ( style ) {
					panel.classList.add( 'p65w--' + style.value );
				}
				if ( size ) {
					panel.classList.add( 'p65w--' + size.value );
				}
			} );
			var buy = form.querySelector( '.p65w-buy' );
			var pos = form.querySelector( '[name="position"]:checked' );
			if ( buy && pos ) {
				var parent = buy.parentNode;
				if ( 'below' === pos.value ) {
					parent.insertBefore( buy, parent.firstChild );
				} else {
					parent.appendChild( buy );
				}
			}
			document.dispatchEvent( new CustomEvent( 'p65w:display', { detail: form } ) );
		}
		form.addEventListener( 'change', refreshDisplay );
		refreshDisplay();
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var ed = document.getElementById( 'p65w-editor' );
		if ( ed ) {
			editor( ed );
		}
		var dp = document.getElementById( 'p65w-display' );
		if ( dp ) {
			display( dp );
		}
	} );
}() );
