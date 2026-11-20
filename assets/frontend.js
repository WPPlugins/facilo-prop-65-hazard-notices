/* Prop 65 Warnings: opens the WARNING link in a dialog. Without this file, the link still reaches the warning. */
( function () {
	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target : e.target.parentElement;
		var open = t && t.closest( '[data-p65w-open]' );
		if ( open ) {
			var d = document.getElementById( open.getAttribute( 'data-p65w-open' ) );
			if ( d && d.showModal && ! d.open ) {
				e.preventDefault();
				d.showModal();
				var c = d.querySelector( '[data-p65w-close]' );
				if ( c ) {
					c.focus();
				}
			}
			return;
		}
		var close = t && t.closest( '[data-p65w-close]' );
		var dlg = close ? close.closest( 'dialog' ) : null;
		if ( dlg && dlg.open ) {
			e.preventDefault();
			dlg.close();
			return;
		}
		if ( t && t.matches && t.matches( 'dialog.p65w-dialog[open]' ) ) {
			var r = t.getBoundingClientRect();
			if ( e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom ) {
				t.close();
			}
		}
	} );
} )();
