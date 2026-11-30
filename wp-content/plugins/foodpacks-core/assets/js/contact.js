/**
 * Contact us: the branch cards switch the Google map (same behaviour as the client's page).
 */
( function () {
	'use strict';

	var frame = document.getElementById( 'fp-branch-map' );
	var cards = document.querySelectorAll( '.fp-bmap .branch-card' );
	if ( ! frame || ! cards.length ) {
		return;
	}
	Array.prototype.forEach.call( cards, function ( card ) {
		card.addEventListener( 'click', function () {
			Array.prototype.forEach.call( cards, function ( c ) {
				c.classList.toggle( 'active', c === card );
			} );
			var place = card.getAttribute( 'data-location' );
			if ( place ) {
				frame.src = 'https://www.google.com/maps?q=' + encodeURIComponent( place ) + '&output=embed';
			}
		} );
	} );
}() );
