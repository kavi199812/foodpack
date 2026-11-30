/* global fpProduct, jQuery */
/**
 * Product page: volume discount cards, logo upload + colour confirmation, live price.
 * The price maths mirrors FP_Pricing (PHP); the cart recalculates on the server, so this is display only.
 */
( function ( $ ) {
	'use strict';

	if ( typeof fpProduct === 'undefined' ) {
		return;
	}

	var cfg = fpProduct.config;
	var t = fpProduct.i18n;
	var $form = $( 'form.cart' ).first();
	var $summary = $form.closest( '.summary, .entry-summary' );
	if ( ! $summary.length ) {
		$summary = $form.parent();
	}
	var $volume = $summary.find( '[data-fp-volume]' );
	// The logo checkbox, upload panel and hidden fields sit in different spots of the form.
	var $print = $form;
	var $live = $form.find( '[data-fp-live]' );
	var $qty = $form.find( 'input.qty' );

	var stock = fpProduct.stock;
	var $alert = $form.find( '[data-fp-stock-alert]' );

	// Woodmart's sticky add-to-cart bar (shown once the real button has scrolled out of view).
	var $stickyBtn = $( '.wd-sticky-btn .wd-sticky-add-to-cart' );
	var $stickyPrice = $( '.wd-sticky-btn .wd-sticky-btn-cart > .price' );
	var stickyPriceHtml = $stickyPrice.html();

	var state = {
		max: cfg.variable ? null : stock.maxQty, // Units in stock for the chosen variation (null = not limited).
		base: cfg.variable ? null : cfg.minBase, // Tier-1 unit price of the chosen variation.
		upload: null, // Server response of the last logo upload.
		confirmed: 0 // Confirmed number of colours (0 = none).
	};

	/* ---------- helpers ---------- */

	// Same as PHP round( x, 2 ): pre-round to 15 significant digits to avoid binary float artefacts.
	function round2( x ) {
		return Math.round( parseFloat( ( x * 100 ).toPrecision( 15 ) ) ) / 100;
	}

	function money( n ) {
		var m = fpProduct.money;
		var parts = n.toFixed( m.decimals ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, m.thousand );
		return m.symbol + ' ' + parts.join( m.decimal );
	}

	function quantity() {
		var $input = $form.find( 'input.qty' );
		var q = parseInt( $input.val(), 10 );
		return ! isNaN( q ) && q >= 0 ? q : 0;
	}

	function tierPct( qty ) {
		var pct = 0;
		$.each( cfg.tiers, function ( i, tier ) {
			if ( qty >= tier.min ) {
				pct = tier.pct;
			}
		} );
		return pct;
	}

	function unitR( base, qty ) {
		return round2( base * ( 1 - tierPct( qty ) / 100 ) );
	}

	function printPerUnit( colors, qty ) {
		var mult = cfg.twoSided ? cfg.mult : 1;
		var q = qty > 0 ? qty : 1;
		return ( cfg.S * colors ) / q + colors * cfg.I * mult;
	}

	function printing() {
		return cfg.printable && $print.find( '[data-fp-print-check]' ).is( ':checked' );
	}

	/* ---------- rendering ---------- */

	// Unit price for the current selection (null until a variation is chosen).
	function unitPrice() {
		if ( state.base === null ) {
			return null;
		}
		var qty = quantity();
		var effQty = qty > 0 ? qty : 1;
		var colors = printing() ? state.confirmed : 0;
		return round2( unitR( state.base, effQty ) + ( colors ? printPerUnit( colors, effQty ) : 0 ) );
	}

	// Can the real Add to cart go ahead right now (variation chosen, logo confirmed if requested)?
	function readyToBuy() {
		return state.base !== null && ! ( printing() && ! ( state.upload && state.confirmed ) );
	}

	function renderSticky() {
		if ( ! $stickyBtn.length ) {
			return;
		}
		var unit = unitPrice();
		if ( unit === null ) {
			$stickyBtn.text( t.selectOptionsBtn );
			$stickyPrice.html( stickyPriceHtml );
			return;
		}
		$stickyBtn.text( readyToBuy() ? t.addToCart : t.addLogo );
		$stickyPrice.text( money( unit ) );
	}


	function renderCartValue() {
		var $cartVal = $( '[data-fp-cart-val-amount]' );
		if ( ! $cartVal.length ) {
			return;
		}
		var qty = quantity();
		if ( qty <= 0 ) {
			$cartVal.html( money( 0 ) );
			return;
		}
		var base = state.base !== null ? state.base : cfg.minBase;
		var r = unitR( base, qty );
		var colors = printing() ? state.confirmed : 0;
		var unit = round2( r + ( colors ? printPerUnit( colors, qty ) : 0 ) );
		var total = round2( unit * qty );
		$cartVal.html( money( total ) );
	}

	function renderHeaderPrice() {
		var $headerPrice = $( '[data-fp-header-price]' );
		if ( ! $headerPrice.length ) {
			return;
		}
		var ref = state.base !== null ? state.base : cfg.minBase;
		$headerPrice.html( money( ref ) );
	}

	function renderCards() {
		if ( ! $volume.length ) {
			return;
		}
		var ref = state.base !== null ? state.base : cfg.minBase;
		var qty = quantity();
		var active = 0;
		$volume.find( '.fp-tier' ).each( function () {
			var min = parseInt( this.getAttribute( 'data-min' ), 10 );
			var pct = parseFloat( this.getAttribute( 'data-pct' ) );
			var unit = round2( ref * ( 1 - pct / 100 ) );
			$( this ).find( '[data-fp-unit]' ).text( money( unit ) );
			if ( qty >= min && min > active ) {
				active = min;
			}
		} );
		$volume.find( '.fp-tier' ).each( function () {
			$( this ).toggleClass( 'is-active', parseInt( this.getAttribute( 'data-min' ), 10 ) === active );
		} );
	}

	function renderLive() {
		if ( ! $live.length ) {
			return;
		}
		if ( state.base === null ) {
			$live.html( '<p class="fp-live__note">' + t.selectOptions + '</p>' );
			return;
		}
		var qty = quantity();
		var effQty = qty > 0 ? qty : 1;
		var r = unitR( state.base, effQty );
		var colors = printing() ? state.confirmed : 0;
		var unit = unitPrice();
		var html = '';
		if ( colors ) {
			html += '<p class="fp-live__note">Includes logo printing in ' + colors + ' colour' + ( colors === 1 ? '' : 's' ) +
				': ' + money( round2( unit - r ) ) + ' per item.</p>';
		} else if ( printing() ) {
			html += '<p class="fp-live__note">' + t.confirmFirst + '</p>';
		}
		$live.html( html );
	}

	function render() {
		renderHeaderPrice();
		renderCards();
		renderCartValue();
		renderLive();
		renderSticky();
		if ( ! $alert.prop( 'hidden' ) ) {
			checkStock();
		}
	}

	/* ---------- volume cards ---------- */

	$volume.on( 'click', '.fp-tier', function () {
		var min = parseInt( this.getAttribute( 'data-min' ), 10 );
		if ( min > 0 ) {
			$form.find( 'input.qty' ).val( min ).trigger( 'input' ).trigger( 'change' );
		}
	} );

	/* ---------- variation + quantity ---------- */

	$form.on( 'found_variation', function ( e, variation ) {
		state.base = parseFloat( variation.display_price );
		state.max = typeof variation.fp_max_qty === 'number' ? variation.fp_max_qty : null;
		render();
	} );
	$form.on( 'reset_data hide_variation', function () {
		state.base = null;
		state.max = null;
		render();
	} );
	$form.on( 'input change', 'input.qty', render );

	// Reset quantity to 0 when successfully added to cart.
	$( document.body ).on( 'added_to_cart', function () {
		$form.find( 'input.qty' ).val( 0 ).trigger( 'input' ).trigger( 'change' );
	} );

	/* ---------- logo printing ---------- */

	var $check = $print.find( '[data-fp-print-check]' );
	var $panel = $print.find( '[data-fp-print-panel]' );
	var $file = $print.find( '[data-fp-file]' );
	var $preview = $print.find( '[data-fp-preview]' );
	var $status = $print.find( '[data-fp-status]' );
	var $result = $print.find( '[data-fp-result]' );

	function syncFields() {
		var on = printing() && state.upload && state.confirmed;
		$print.find( '[data-fp-field="print"]' ).val( printing() ? '1' : '0' );
		$print.find( '[data-fp-field="token"]' ).val( on ? state.upload.token : '' );
		$print.find( '[data-fp-field="colors"]' ).val( on ? state.confirmed : '' );
	}

	function setStatus( msg, isError ) {
		$status.text( msg || '' ).toggleClass( 'is-error', !! isError );
	}

	function swatches( hex ) {
		if ( ! hex || ! hex.length ) {
			return '';
		}
		var items = $.map( hex, function ( h ) {
			return '<div class="fp-color-item" title="' + h.toUpperCase() + '">' +
				'<span class="fp-color-swatch" style="background-color:' + h + '"></span>' +
				'<span class="fp-color-code">' + h.toUpperCase() + '</span>' +
			'</div>';
		} ).join( '' );

		return '<div class="fp-detected-colors">' +
			'<div class="fp-detected-colors__title">Detected colours:</div>' +
			'<div class="fp-detected-colors__list">' + items + '</div>' +
		'</div>';
	}

	function plural( n ) {
		return n + ' colour' + ( n === 1 ? '' : 's' );
	}

	function showResult( res ) {
		var max = res.max;
		var html;
		$result.prop( 'hidden', false );
		if ( res.confidence === 'high' ) {
			if ( res.process ) {
				html = '<p class="fp-print__summary">Your logo has more than ' + max + ' colours or gradients, so it is printed with the <strong>' + res.count + '-colour full-colour process (CMYK)</strong></p>';
			} else {
				html = '<p class="fp-print__summary">We detected <strong>' + plural( res.count ) + '</strong> in your logo</p>';
			}
			if ( res.hex && res.hex.length ) {
				html += swatches( res.hex );
			}
			html += '<button type="button" class="fp-btn fp-btn--confirm" data-fp-confirm="' + res.count + '">Confirm ' + plural( res.count ) + '</button>';
		} else {
			var preset = Math.min( max, Math.max( 1, res.count ) );
			var options = '';
			for ( var n = 1; n <= max; n++ ) {
				options += '<option value="' + n + '"' + ( n === preset ? ' selected' : '' ) + '>' + n + '</option>';
			}
			html = '<p>We could not find any colours in this image (is it empty or fully transparent?). ' +
				'Please tell us how many colours your logo has; our team will check it before printing.</p>' +
				'<div class="fp-manual"><label>Number of colours <select data-fp-manual>' + options + '</select></label>' +
				'<button type="button" class="fp-btn" data-fp-confirm="manual">Confirm</button></div>';
		}
		$result.html( html );
	}

	function showConfirmed() {
		var colorDetails = ( state.upload && state.upload.hex ) ? swatches( state.upload.hex ) : '';
		$result.html( '<p class="fp-print__ok">✓ ' + state.confirmed + ' colour' + ( state.confirmed === 1 ? '' : 's' ) +
			' confirmed <button type="button" class="fp-link" data-fp-change>Change logo</button></p>' + colorDetails );
	}

	function resetUpload() {
		state.upload = null;
		state.confirmed = 0;
		$result.prop( 'hidden', true ).empty();
		$preview.prop( 'hidden', true ).empty();
		$file.val( '' );
		setStatus( '' );
		syncFields();
		render();
	}

	// The red cross on the thumbnail takes the logo away again (back to choosing a file).
	$preview.on( 'click', '[data-fp-remove]', resetUpload );

	$check.on( 'change', function () {
		$panel.prop( 'hidden', ! this.checked );
		syncFields();
		render();
	} );

	$file.on( 'change', function () {
		var file = this.files && this.files[ 0 ];
		if ( ! file ) {
			return;
		}
		state.upload = null;
		state.confirmed = 0;
		$result.prop( 'hidden', true ).empty();
		syncFields();
		render();

		if ( ! /\.(png|jpe?g|gif|webp|svg)$/i.test( file.name ) ) {
			setStatus( t.badType, true );
			return;
		}
		if ( file.size > fpProduct.maxBytes ) {
			setStatus( t.tooBig, true );
			return;
		}

		var removeIcon = '<svg width="10" height="10" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M2 2l8 8M10 2l-8 8"/></svg>';
		$preview.prop( 'hidden', false ).html(
			'<div class="fp-preview-thumb">' +
				'<img alt="" src="' + URL.createObjectURL( file ) + '">' +
				'<button type="button" class="fp-preview-remove" data-fp-remove aria-label="' + t.removeLogo + '" title="' + t.removeLogo + '">' + removeIcon + '</button>' +
			'</div>'
		);
		setStatus( t.analysing );

		var body = new FormData();
		body.append( 'logo', file );
		fetch( fpProduct.rest, {
			method: 'POST',
			body: body,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': fpProduct.nonce }
		} )
			.then( function ( r ) {
				return r.json().then( function ( j ) {
					return { ok: r.ok, json: j };
				} );
			} )
			.then( function ( r ) {
				if ( ! r.ok ) {
					$preview.prop( 'hidden', true ).empty();
					setStatus( ( r.json && r.json.message ) || t.failed, true );
					return;
				}
				setStatus( '' );
				state.upload = r.json;
				showResult( r.json );
			} )
			.catch( function () {
				setStatus( t.failed, true );
			} );
	} );

	$result.on( 'click', '[data-fp-confirm]', function () {
		var v = this.getAttribute( 'data-fp-confirm' );
		state.confirmed = v === 'manual' ? parseInt( $result.find( '[data-fp-manual]' ).val(), 10 ) : parseInt( v, 10 );
		showConfirmed();
		syncFields();
		render();
	} );

	$result.on( 'click', '[data-fp-change]', function () {
		resetUpload();
		$file.trigger( 'click' );
	} );

	/* ---------- stock: red notice + WhatsApp enquiry when more is asked than we have ---------- */

	var WA_ICON = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.4 15.1L2 22l5.05-1.6A9.9 9.9 0 1 0 12.04 2zm0 1.8a8.1 8.1 0 1 1-4.2 15l-.3-.18-3 .95.97-2.92-.2-.3A8.1 8.1 0 0 1 12.04 3.8zm-3 4.1c-.2 0-.5.07-.75.35s-1 1-1 2.4 1.03 2.8 1.17 3c.15.2 2 3.2 4.9 4.35 2.4.95 2.9.76 3.4.7.55-.05 1.75-.7 2-1.4.25-.7.25-1.3.17-1.4-.07-.13-.27-.2-.57-.35s-1.75-.87-2.02-.97-.47-.15-.67.15-.77.97-.95 1.17-.35.22-.65.07a6.6 6.6 0 0 1-1.95-1.2 7.3 7.3 0 0 1-1.35-1.68c-.15-.3 0-.47.13-.6l.45-.52c.15-.17.2-.3.3-.5s.05-.37-.02-.52-.67-1.65-.92-2.25c-.24-.58-.5-.5-.67-.5h-.57z"/></svg>';

	function whatsappUrl( qty ) {
		var picked = $form.find( '.variations select option:selected' ).map( function () {
			return this.value ? $.trim( $( this ).text() ) : null;
		} ).get();
		var name = stock.name + ( picked.length ? ' (' + picked.join( ', ' ) + ')' : '' );
		var text = 'Hello, I would like to enquire about ' + name + '. Quantity needed: ' + qty + '.';
		return 'https://wa.me/' + stock.number + '?text=' + encodeURIComponent( text );
	}

	// Shows the notice when the requested quantity exceeds stock; returns true if it did.
	function checkStock() {
		var qty = quantity();
		if ( state.max === null || qty <= state.max ) {
			$alert.prop( 'hidden', true ).empty();
			return false;
		}
		var msg = state.max > 0 ? t.onlyHave.replace( '%d', state.max ) : t.noneLeft;
		$alert.html( '<p class="fp-stock-alert__msg" role="alert"></p>' +
			'<a class="fp-whatsapp" target="_blank" rel="noopener">' + WA_ICON + '<span>' + t.askWhatsapp + '</span></a>' );
		$alert.find( '.fp-stock-alert__msg' ).text( msg );
		$alert.find( '.fp-whatsapp' ).attr( 'href', whatsappUrl( qty ) );
		$alert.prop( 'hidden', false );
		return true;
	}

	// Red notice under the button when the customer ticked "print my logo" but has not confirmed the colours yet.
	function showPrintAlert() {
		var msg = ( state.upload && ! state.confirmed ) ?
			t.needConfirm :
			t.needLogo;
		$alert.html( '<p class="fp-stock-alert__msg" role="alert"></p>' ).prop( 'hidden', false );
		$alert.find( '.fp-stock-alert__msg' ).text( msg );
		$panel.addClass( 'is-attention' );
		setTimeout( function () {
			$panel.removeClass( 'is-attention' );
		}, 2500 );
	}

	$form.on( 'click', '.single_add_to_cart_button', function ( e ) {
		if ( quantity() <= 0 ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			$form.find( 'input.qty' ).focus();
		}
	} );

	// Block add-to-cart (and Woodmart's AJAX handler) until the logo is confirmed and stock allows it.
	$form.on( 'submit', function ( e ) {
		if ( quantity() <= 0 ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			$form.find( 'input.qty' ).focus();
			return;
		}
		if ( checkStock() ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			reveal();
			return;
		}
		if ( printing() && ! ( state.upload && state.confirmed ) ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			showPrintAlert();
			reveal();
		}
	} );

	// Sticky bar: with everything chosen it adds to the cart itself; otherwise Woodmart scrolls back to the options.
	document.addEventListener(
		'click',
		function ( e ) {
			if ( ! e.target.closest || ! e.target.closest( '.wd-sticky-add-to-cart' ) || ! readyToBuy() ) {
				return;
			}
			e.preventDefault();
			e.stopImmediatePropagation();
			$form.find( '.single_add_to_cart_button' ).first().trigger( 'click' );
		},
		true
	);

	// A message that appears next to the real button must be seen even when the click came from the sticky bar.
	function reveal() {
		var el = $alert.prop( 'hidden' ) ? $panel[ 0 ] : $alert[ 0 ];
		if ( ! el ) {
			return;
		}
		var r = el.getBoundingClientRect();
		if ( r.top < 80 || r.bottom > window.innerHeight - 90 ) {
			el.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		}
	}

	// Responsive layout: on mobile (<=768px), align Quantity on left and Cart Value on right
	function updateMobileProductLayout() {
		var isMobile = window.innerWidth <= 768;
		var $cartPill = $( '.fp-cart-value-pill' );
		var $actionBarRight = $( '.fp-action-bar__right' );
		var $btnWrap = $( '.woocommerce-variation-add-to-cart, .variations_button, form.cart:not(.variations_form)' ).first();

		if ( isMobile ) {
			if ( ! $( '.fp-mobile-qty-row' ).length && $btnWrap.length && $cartPill.length ) {
				var $row = $( '<div class="fp-mobile-qty-row"></div>' );
				var $qtyGroup = $( '<div class="fp-qty-group"></div>' );
				var $qtyLabel = $( '.fp-qty-label' );
				var $qty = $( '.quantity' );
				$qtyGroup.append( $qtyLabel, $qty );
				$row.append( $qtyGroup, $cartPill );
				$btnWrap.prepend( $row );
			}
		} else {
			if ( $( '.fp-mobile-qty-row' ).length ) {
				var $qtyLabel = $( '.fp-qty-label' );
				var $qty = $( '.quantity' );
				var $row = $( '.fp-mobile-qty-row' );
				$btnWrap.prepend( $qtyLabel, $qty );
				$actionBarRight.append( $cartPill );
				$row.remove();
			}
		}
	}

	$( window ).on( 'resize orientationchange', updateMobileProductLayout );
	$form.on( 'show_variation hide_variation', updateMobileProductLayout );
	$( updateMobileProductLayout );

	// Universal tab switcher for both mobile and desktop
	$( document ).on( 'click', '.woocommerce-tabs ul.tabs li a', function ( e ) {
		e.preventDefault();
		var $link = $( this );
		var targetId = $link.attr( 'href' );
		var $tabs = $link.closest( '.woocommerce-tabs' );
		$tabs.find( 'ul.tabs li' ).removeClass( 'active' );
		$link.closest( 'li' ).addClass( 'active' );
		$tabs.find( '.woocommerce-Tabs-panel' ).hide().removeClass( 'wd-active active' );
		$( targetId ).show().addClass( 'wd-active active' );
	} );

	render();
}( jQuery ) );
