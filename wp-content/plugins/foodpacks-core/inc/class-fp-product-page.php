<?php
/**
 * Single product page: structure that differs from stock Woodmart (back link, SKU + stock badge, tabs, headings).
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Single product page tweaks.
 */
class FP_Product_Page {

	/**
	 * Hook everything.
	 */
	public static function init() {
		// Back link sits above the gallery / columns.
		add_action( 'woocommerce_before_single_product_summary', array( __CLASS__, 'back_link' ), 5 );

		// Custom unified product header replaces default title, price, excerpt and separate SKU row.
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_product_header' ), 4 );

		// Product data tabs render full-width below the gallery & summary row (woocommerce_after_single_product_summary @ 10).

		add_filter( 'woodmart_option', array( __CLASS__, 'gallery_option' ), 10, 2 );
		add_filter( 'woodmart_option', array( __CLASS__, 'tabs_option' ), 10, 2 );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'tabs' ), 100 );
		add_filter( 'woocommerce_attribute', array( __CLASS__, 'spec_chips' ), 20, 3 );
		add_filter( 'woocommerce_attribute_label', array( __CLASS__, 'clean_attribute_label' ), 10, 2 );
		add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
		add_filter( 'woocommerce_product_related_products_heading', array( __CLASS__, 'related_heading' ) );
		add_filter( 'gettext', array( __CLASS__, 'upsell_heading' ), 10, 3 );
		add_filter( 'woocommerce_get_availability_text', '__return_empty_string', 20 );
		add_filter( 'woocommerce_variable_price_html', array( __CLASS__, 'variable_price_html' ), 20, 2 );
		add_action( 'wp_head', array( __CLASS__, 'critical_product_styles' ), 99999 );
	}

	/**
	 * Guaranteed layout rules for desktop single product page to ensure strict 3-row layout:
	 * Row 1: Variations side-by-side (100% width)
	 * Row 2: Left: [ ] I need to print my logo | Right: [ 🛒 Cart Value: Rs ... ]
	 * Row 3: Left: Quantity [ - 1 + ] | Right: [ 🛒 Add to Cart ]
	 */
	public static function critical_product_styles() {
		if ( ! is_product() ) {
			return;
		}
		?>
		<style id="fp-critical-layout-fix">
		/* Header: Title and Price row - allow title wrapping without cutoff */
		body.single-product .fp-header-top,
		.single-product .fp-header-top {
			margin-bottom: 20px !important;
			width: 100% !important;
		}
		body.single-product .fp-header-row--main,
		.single-product .fp-header-row--main {
			display: flex !important;
			flex-direction: row !important;
			align-items: flex-start !important;
			justify-content: space-between !important;
			gap: 16px !important;
			width: 100% !important;
			margin-bottom: 8px !important;
		}
		body.single-product .fp-product-title,
		body.single-product .summary .product_title,
		.single-product .fp-product-title,
		.single-product .summary .product_title {
			font-family: var(--fp-serif, "Playfair Display", Georgia, serif) !important;
			font-size: 32px !important;
			font-weight: 600 !important;
			line-height: 1.25 !important;
			color: #2b1d16 !important;
			margin: 0 !important;
			letter-spacing: -0.01em !important;
			white-space: normal !important;
			word-wrap: break-word !important;
			overflow-wrap: break-word !important;
			flex: 1 1 auto !important;
			min-width: 0 !important;
			max-width: calc(100% - 150px) !important;
		}
		body.single-product .fp-header-price,
		.single-product .fp-header-price {
			display: inline-flex !important;
			align-items: baseline !important;
			gap: 8px !important;
			white-space: nowrap !important;
			flex: 0 0 auto !important;
			margin-left: auto !important;
			padding-top: 4px !important;
		}
		body.single-product .fp-header-price .fp-price-val,
		body.single-product .fp-header-price .amount,
		body.single-product .fp-header-price bdi {
			font-family: var(--fp-font, "Roboto", sans-serif) !important;
			font-size: 28px !important;
			font-weight: 700 !important;
			color: #438e27 !important;
		}
		body.single-product .fp-header-price .fp-unit-label {
			font-size: 13px !important;
			font-weight: 500 !important;
			color: #786b64 !important;
		}

		body.single-product .product-tabs-inner,
		.single-product .product-tabs-inner {
			max-width: 1222px !important;
			width: 100% !important;
			margin: 0 auto !important;
			padding: 0 15px 36px !important;
			box-sizing: border-box !important;
		}
		body.single-product .related-and-upsells,
		.single-product .related-and-upsells {
			max-width: 1222px !important;
			width: 100% !important;
			margin: 0 auto !important;
			padding: 36px 15px 40px !important;
			box-sizing: border-box !important;
		}
		body.single-product .woocommerce-tabs,
		.single-product .woocommerce-tabs {
			display: block !important;
			width: 100% !important;
			margin-top: 28px !important;
			padding-top: 0 !important;
			border: none !important;
			clear: both !important;
		}
		body.single-product .woocommerce-tabs .tabs-layout-tabs,
		.single-product .woocommerce-tabs .tabs-layout-tabs {
			border: none !important;
		}
		body.single-product .woocommerce-tabs .wd-nav-tabs-wrapper,
		.single-product .woocommerce-tabs .wd-nav-tabs-wrapper {
			text-align: left !important;
			margin-bottom: 0 !important;
		}
		body.single-product .woocommerce-tabs .wd-accordion-title,
		.single-product .woocommerce-tabs .wd-accordion-title {
			display: none !important;
		}
		body.single-product .woocommerce-tabs .wd-nav-tabs[class*="wd-style-"] .nav-link-text:after,
		.single-product .woocommerce-tabs .wd-nav-tabs[class*="wd-style-"] .nav-link-text:after {
			display: none !important;
		}
		body.single-product .woocommerce-tabs ul.tabs,
		.single-product .woocommerce-tabs ul.tabs {
			display: flex !important;
			flex-direction: row !important;
			align-items: center !important;
			justify-content: flex-start !important;
			gap: 32px !important;
			border-bottom: 2px solid #eae3d8 !important;
			padding: 0 0 4px !important;
			margin: 0 0 20px !important;
			list-style: none !important;
			background: transparent !important;
		}
		body.single-product .woocommerce-tabs ul.tabs li,
		.single-product .woocommerce-tabs ul.tabs li {
			display: inline-flex !important;
			align-items: center !important;
			background: transparent !important;
			border: none !important;
			padding: 0 0 8px !important;
			margin: 0 !important;
			position: relative !important;
		}
		body.single-product .woocommerce-tabs ul.tabs li.active::after,
		.single-product .woocommerce-tabs ul.tabs li.active::after {
			content: '' !important;
			display: block !important;
			position: absolute !important;
			bottom: -6px !important;
			left: 0 !important;
			right: 0 !important;
			height: 3px !important;
			background: var(--fp-green, #438e27) !important;
			border-radius: 2px !important;
		}
		body.single-product .woocommerce-tabs ul.tabs li a,
		.single-product .woocommerce-tabs ul.tabs li a {
			display: inline-flex !important;
			align-items: center !important;
			gap: 8px !important;
			font-size: 15px !important;
			font-weight: 600 !important;
			color: #6d5e56 !important;
			text-decoration: none !important;
		}
		body.single-product .woocommerce-tabs ul.tabs li.active a,
		.single-product .woocommerce-tabs ul.tabs li.active a {
			color: #2b1d16 !important;
		}
		body.single-product .woocommerce-tabs ul.tabs li a .fp-tab-icon,
		.single-product .woocommerce-tabs ul.tabs li a .fp-tab-icon {
			color: #6d5e56 !important;
		}
		body.single-product .woocommerce-tabs ul.tabs li.active a .fp-tab-icon,
		.single-product .woocommerce-tabs ul.tabs li.active a .fp-tab-icon {
			color: var(--fp-green, #438e27) !important;
		}
		body.single-product .woocommerce-Tabs-panel,
		.single-product .woocommerce-Tabs-panel {
			color: #55443d !important;
			font-size: 14px !important;
			line-height: 1.6 !important;
			padding: 0 !important;
		}
		body.single-product .woocommerce-tabs .shop_attributes {
			border: none !important;
			width: 100% !important;
			max-width: 100% !important;
			margin: 0 !important;
		}
		body.single-product .woocommerce-tabs .shop_attributes tr {
			border-bottom: 1px dashed #e6ddd0 !important;
		}
		body.single-product .woocommerce-tabs .shop_attributes tr:last-child {
			border-bottom: none !important;
		}
		body.single-product .woocommerce-tabs .shop_attributes th {
			color: #55443d !important;
			font-weight: 600 !important;
			padding: 12px 24px 12px 0 !important;
			width: 190px !important;
			text-align: left !important;
			vertical-align: middle !important;
		}
		body.single-product .woocommerce-tabs .shop_attributes td {
			padding: 12px 0 !important;
			text-align: left !important;
			vertical-align: middle !important;
		}
		body.single-product .fp-spec-chips {
			display: flex !important;
			flex-wrap: wrap !important;
			gap: 8px !important;
			align-items: center !important;
			justify-content: flex-start !important;
		}
		body.single-product .fp-spec-chip {
			display: inline-flex !important;
			align-items: center !important;
			padding: 4px 12px !important;
			border-radius: 16px !important;
			background: #f5f1ea !important;
			border: 1px solid #e6ddd0 !important;
			font-size: 13px !important;
			font-weight: 500 !important;
			color: #2b1d16 !important;
			line-height: 1.35 !important;
		}

		/* Strict vertical column for form.cart so rows never leak into each other */
		body.single-product .summary form.cart,
		body.single-product .summary form.variations_form,
		body.single-product form.cart,
		body.single-product form.variations_form,
		.single-product form.cart,
		.single-product form.variations_form {
			display: flex !important;
			flex-direction: column !important;
			flex-wrap: nowrap !important;
			align-items: stretch !important;
			width: 100% !important;
			max-width: 100% !important;
			clear: both !important;
			float: none !important;
			gap: 0 !important;
			margin: 16px 0 !important;
			padding: 0 !important;
			background: transparent !important;
			border: none !important;
			box-shadow: none !important;
		}
		.single-product form.cart::before,
		.single-product form.cart::after,
		.single-product form.variations_form::before,
		.single-product form.variations_form::after {
			display: none !important;
			content: none !important;
		}

		/* ROW 1: Variations Table takes 100% full width */
		body.single-product table.variations,
		.single-product table.variations,
		.single-product form.cart table.variations,
		.single-product form.variations_form table.variations {
			display: block !important;
			width: 100% !important;
			max-width: 100% !important;
			min-width: 100% !important;
			flex: 0 0 100% !important;
			clear: both !important;
			float: none !important;
			margin: 0 0 18px 0 !important;
			padding: 0 !important;
			background: transparent !important;
			border: none !important;
			box-shadow: none !important;
		}
		body.single-product table.variations tbody,
		.single-product table.variations tbody {
			display: flex !important;
			flex-direction: row !important;
			flex-wrap: nowrap !important;
			align-items: center !important;
			gap: 28px !important;
			width: 100% !important;
			border: none !important;
			padding: 0 !important;
			margin: 0 !important;
			background: transparent !important;
		}
		body.single-product table.variations tbody link,
		.single-product table.variations tbody link {
			display: none !important;
		}
		body.single-product table.variations tr,
		.single-product table.variations tr {
			display: inline-flex !important;
			flex-direction: row !important;
			align-items: center !important;
			gap: 12px !important;
			margin: 0 !important;
			padding: 0 !important;
			border: none !important;
			background: transparent !important;
			width: auto !important;
			flex: 0 0 auto !important;
		}
		body.single-product table.variations th,
		body.single-product table.variations td,
		body.single-product table.variations .cell,
		.single-product table.variations th,
		.single-product table.variations td,
		.single-product table.variations .cell {
			display: inline-flex !important;
			align-items: center !important;
			padding: 0 !important;
			margin: 0 !important;
			border: none !important;
			background: transparent !important;
			width: auto !important;
			min-width: unset !important;
			flex: 0 0 auto !important;
		}
		body.single-product table.variations label,
		.single-product table.variations label {
			font-size: 13px !important;
			font-weight: 600 !important;
			color: #2b1d16 !important;
			white-space: nowrap !important;
			margin: 0 !important;
			padding: 0 !important;
		}
		body.single-product table.variations select,
		.single-product table.variations select {
			width: auto !important;
			min-width: 160px !important;
			max-width: 220px !important;
			height: 38px !important;
			padding: 6px 36px 6px 16px !important;
			border: 1px solid #e2dbd0 !important;
			border-radius: 20px !important;
			background-color: #ffffff !important;
			font-size: 13px !important;
			font-weight: 500 !important;
			color: #2b1d16 !important;
			box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03) !important;
			cursor: pointer !important;
			background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6' fill='none'%3E%3Cpath d='M1 1L5 5L9 1' stroke='%23332119' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important;
			background-repeat: no-repeat !important;
			background-position: right 14px center !important;
			background-size: 10px 6px !important;
			appearance: none !important;
			-webkit-appearance: none !important;
		}
		.single-product .wd-reset-var,
		.single-product .reset_variations,
		.single-product .reset_variations_alert {
			display: none !important;
		}
		.single-product form.variations_form label::after,
		.single-product table.variations label::after,
		.single-product .fp-action-bar label::after,
		.single-product .fp-print__toggle::after,
		.single-product label.fp-print__toggle::after,
		.single-product .fp-print__toggle span::after {
			content: "" !important;
			display: none !important;
		}
		.single-product .woocommerce-variation.single_variation,
		.single-product .single_variation_wrap .woocommerce-variation,
		.single-product .single_variation .woocommerce-variation-price {
			display: none !important;
		}

		/* ROW 2: Action Bar takes 100% full width */
		/* Left: [ ] I need to print my logo | Right: [ 🛒 Cart Value: Rs 38.00 ] */
		body.single-product .fp-action-bar,
		.single-product .fp-action-bar,
		.fp-action-bar {
			display: flex !important;
			flex-direction: row !important;
			flex-wrap: nowrap !important;
			align-items: center !important;
			justify-content: space-between !important;
			width: 100% !important;
			max-width: 100% !important;
			min-width: 100% !important;
			flex: 0 0 100% !important;
			clear: both !important;
			float: none !important;
			margin: 16px 0 20px 0 !important;
			padding: 0 !important;
			box-sizing: border-box !important;
		}
		body.single-product .fp-action-bar__left,
		.single-product .fp-action-bar__left,
		.fp-action-bar__left {
			display: inline-flex !important;
			align-items: center !important;
			flex: 0 0 auto !important;
			margin: 0 !important;
		}
		body.single-product .fp-action-bar__right,
		.single-product .fp-action-bar__right,
		.fp-action-bar__right {
			display: inline-flex !important;
			align-items: center !important;
			flex: 0 0 auto !important;
			margin: 0 0 0 auto !important;
		}
		body.single-product .fp-print__toggle,
		.single-product .fp-print__toggle {
			display: inline-flex !important;
			align-items: center !important;
			gap: 10px !important;
			margin: 0 !important;
			font-size: 14px !important;
			font-weight: 500 !important;
			color: #2b1d16 !important;
			cursor: pointer !important;
			user-select: none !important;
		}
		body.single-product .fp-print__check,
		.single-product .fp-print__check {
			width: 18px !important;
			height: 18px !important;
			border: 1.5px solid #c2b7ab !important;
			border-radius: 4px !important;
			accent-color: var(--fp-lime, #599b24) !important;
			cursor: pointer !important;
			margin: 0 !important;
		}
		body.single-product .fp-cart-value-pill,
		.single-product .fp-cart-value-pill {
			display: inline-flex !important;
			align-items: center !important;
			gap: 8px !important;
			padding: 7px 18px !important;
			background: #f2efe9 !important;
			border: 1px solid #e7e0d5 !important;
			border-radius: 20px !important;
			font-size: 14px !important;
			font-weight: 500 !important;
			color: #2b1d16 !important;
			box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03) !important;
			white-space: nowrap !important;
		}
		body.single-product .fp-cart-val-info,
		.single-product .fp-cart-val-info {
			display: inline-flex !important;
			align-items: center !important;
			gap: 6px !important;
		}

		/* ROW 3: Single Variation Wrap takes 100% full width */
		/* Left: Quantity [ - 1 + ] | Right: [ 🛒 Add to Cart ] */
		body.single-product .single_variation_wrap,
		.single-product .single_variation_wrap {
			display: block !important;
			width: 100% !important;
			max-width: 100% !important;
			min-width: 100% !important;
			flex: 0 0 100% !important;
			clear: both !important;
			float: none !important;
			margin: 0 0 24px 0 !important;
			padding: 0 !important;
		}
		body.single-product .woocommerce-variation-add-to-cart,
		body.single-product .variations_button,
		.single-product .woocommerce-variation-add-to-cart,
		.single-product .variations_button,
		.single-product form.cart:not(.variations_form) {
			display: flex !important;
			flex-direction: row !important;
			flex-wrap: nowrap !important;
			align-items: center !important;
			gap: 16px !important;
			width: 100% !important;
			max-width: 100% !important;
			margin: 0 !important;
			padding: 0 !important;
		}
		body.single-product .woocommerce-variation-add-to-cart > *,
		body.single-product .variations_button > *,
		.single-product .woocommerce-variation-add-to-cart > *,
		.single-product .variations_button > * {
			flex: 0 0 auto !important;
			width: auto !important;
		}
		body.single-product .fp-qty-label,
		.single-product .fp-qty-label {
			display: inline-block !important;
			font-size: 14px !important;
			font-weight: 600 !important;
			color: #2b1d16 !important;
			margin-right: -4px !important;
			flex: 0 0 auto !important;
		}
		body.single-product .quantity,
		.single-product .quantity {
			display: inline-flex !important;
			align-items: center !important;
			background: #ffffff !important;
			border: 1px solid #ded5c7 !important;
			border-radius: 25px !important;
			padding: 2px 4px !important;
			box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03) !important;
			margin: 0 !important;
			flex: 0 0 auto !important;
		}
		body.single-product .quantity input.qty,
		.single-product .quantity input.qty {
			width: 48px !important;
			height: 38px !important;
			border: none !important;
			background: transparent !important;
			font-size: 15px !important;
			font-weight: 600 !important;
			color: #2b1d16 !important;
			text-align: center !important;
			padding: 0 !important;
		}
		body.single-product .quantity .minus,
		body.single-product .quantity .plus,
		.single-product .quantity .minus,
		.single-product .quantity .plus {
			width: 32px !important;
			height: 38px !important;
			background: transparent !important;
			border: none !important;
			font-size: 18px !important;
			font-weight: 500 !important;
			color: #4a3b33 !important;
			cursor: pointer !important;
			display: inline-flex !important;
			align-items: center !important;
			justify-content: center !important;
			transition: color 0.15s ease !important;
		}
		body.single-product .quantity .minus:hover,
		body.single-product .quantity .plus:hover,
		.single-product .quantity .minus:hover,
		.single-product .quantity .plus:hover {
			color: var(--fp-green, #438e27) !important;
		}
		body.single-product .single_add_to_cart_button,
		.single-product .single_add_to_cart_button {
			flex: 0 0 auto !important;
			width: auto !important;
			min-width: 240px !important;
			max-width: 340px !important;
			height: 48px !important;
			border-radius: 25px !important;
			background: linear-gradient(180deg, #64a929 0%, #4e8f1c 100%) !important;
			border: 1px solid #488718 !important;
			color: #ffffff !important;
			font-size: 15px !important;
			font-weight: 600 !important;
			letter-spacing: 0.01em !important;
			text-transform: none !important;
			display: inline-flex !important;
			align-items: center !important;
			justify-content: center !important;
			gap: 10px !important;
			box-shadow: 0 3px 8px rgba(78, 143, 28, 0.28) !important;
			transition: all 0.2s ease !important;
			margin: 0 0 0 8px !important;
		}
		body.single-product .single_add_to_cart_button:hover,
		.single-product .single_add_to_cart_button:hover {
			background: linear-gradient(180deg, #599824 0%, #437d16 100%) !important;
			box-shadow: 0 4px 12px rgba(78, 143, 28, 0.38) !important;
			transform: translateY(-1px);
		}
		body.single-product .single_add_to_cart_button:not(.loading)::after,
		.single-product .single_add_to_cart_button:not(.loading)::after {
			display: none !important;
			opacity: 0 !important;
		}
		body.single-product .single_add_to_cart_button.loading,
		.single-product .single_add_to_cart_button.loading {
			color: transparent !important;
		}
		body.single-product .single_add_to_cart_button.loading::after,
		.single-product .single_add_to_cart_button.loading::after {
			display: inline-block !important;
			opacity: 1 !important;
			border-left-color: #ffffff !important;
		}

		/* Desktop above-the-fold fit (solid header + entire product gallery & purchase CTA visible without scrolling) */
		@media (min-width: 1025px) {
			body.single-product .main-page-wrapper {
				padding-top: 0 !important;
			}
			body.single-product .wd-content-layout,
			body.single-product .main-page-wrapper > .container {
				padding-top: 26px !important;
			}
			body.single-product .product-image-summary-wrap {
				padding: 2px 0 20px !important;
			}
			body.single-product .fp-back-link {
				margin: 0 0 8px !important;
			}
			body.single-product .product-image-summary-inner {
				grid-template-columns: clamp(300px, calc(100vh - 285px), 420px) minmax(0, 1fr) !important;
				gap: 36px !important;
			}
			body.single-product .product-image-summary-inner > .product-images {
				max-width: clamp(300px, calc(100vh - 285px), 420px) !important;
			}
			body.single-product .woocommerce-product-gallery__image img {
				aspect-ratio: 1 / 1;
				max-height: clamp(300px, calc(100vh - 285px), 420px);
				object-fit: cover;
			}
			body.single-product .wd-gallery-thumb {
				max-width: 300px !important;
				margin-top: 8px !important;
			}
			body.single-product .wd-gallery-thumb .wd-carousel-item img {
				max-height: 70px !important;
				object-fit: cover !important;
			}
			body.single-product .fp-header-top,
			.single-product .fp-header-top {
				margin-bottom: 10px !important;
			}
			body.single-product .fp-header-row--main,
			.single-product .fp-header-row--main {
				margin-bottom: 4px !important;
			}
			body.single-product .fp-product-title,
			body.single-product .summary .product_title,
			.single-product .fp-product-title,
			.single-product .summary .product_title {
				font-size: 26px !important;
				line-height: 1.2 !important;
			}
			body.single-product .fp-header-price {
				padding-top: 2px !important;
			}
			body.single-product .fp-header-price .fp-price-val,
			body.single-product .fp-header-price .amount,
			body.single-product .fp-header-price bdi {
				font-size: 24px !important;
			}
			body.single-product .fp-volume {
				margin: 0 0 10px !important;
			}
			body.single-product .fp-volume__title {
				margin: 0 0 6px !important;
				font-size: 14px !important;
			}
			body.single-product .fp-tier {
				padding: 6px 20px !important;
			}
			body.single-product .summary form.cart,
			body.single-product .summary form.variations_form,
			body.single-product form.cart,
			body.single-product form.variations_form {
				margin: 8px 0 0 !important;
			}
			body.single-product table.variations,
			.single-product table.variations {
				margin: 0 0 10px 0 !important;
			}
			body.single-product table.variations select,
			.single-product table.variations select {
				height: 36px !important;
			}
			body.single-product .fp-action-bar,
			.single-product .fp-action-bar {
				margin: 8px 0 10px 0 !important;
			}
			body.single-product .single_variation_wrap,
			.single-product .single_variation_wrap {
				margin: 0 0 10px 0 !important;
			}
			body.single-product .quantity input.qty,
			body.single-product .quantity .minus,
			body.single-product .quantity .plus {
				height: 36px !important;
			}
			body.single-product .single_add_to_cart_button,
			.single-product .single_add_to_cart_button {
				height: 44px !important;
			}
			body.single-product .product-tabs-wrapper,
			.single-product .product-tabs-wrapper {
				background: transparent !important;
				border-top: none !important;
				padding: 0 !important;
				margin: 0 !important;
				width: 100% !important;
			}
			body.single-product .product-tabs-inner,
			.single-product .product-tabs-inner {
				max-width: 1222px !important;
				width: 100% !important;
				margin: 0 auto !important;
				padding: 0 15px 36px !important;
				box-sizing: border-box !important;
			}
			body.single-product .woocommerce-tabs,
			.single-product .woocommerce-tabs {
				margin-top: 8px !important;
			}
		}

		/* Mobile breakpoint overrides */
		@media (max-width: 768px) {
			body.single-product .fp-header-row--main,
			.single-product .fp-header-row--main {
				display: flex !important;
				flex-direction: column !important;
				align-items: flex-start !important;
				justify-content: flex-start !important;
				gap: 6px !important;
				width: 100% !important;
				margin-bottom: 8px !important;
			}
			body.single-product .fp-product-title,
			body.single-product .summary .product_title,
			.single-product .fp-product-title,
			.single-product .summary .product_title {
				font-size: 24px !important;
				line-height: 1.25 !important;
				word-break: normal !important;
				overflow-wrap: break-word !important;
				word-wrap: break-word !important;
				white-space: normal !important;
				width: 100% !important;
				max-width: 100% !important;
				margin: 0 !important;
			}
			body.single-product .fp-header-price,
			.single-product .fp-header-price {
				display: inline-flex !important;
				flex-direction: row !important;
				align-items: baseline !important;
				gap: 8px !important;
				margin: 0 !important;
				padding: 0 !important;
				width: auto !important;
			}
			body.single-product .fp-header-price .fp-price-val,
			body.single-product .fp-header-price .amount,
			body.single-product .fp-header-price bdi {
				font-size: 24px !important;
				font-weight: 700 !important;
				color: #438e27 !important;
				line-height: 1.2 !important;
			}
			body.single-product .fp-header-price .fp-unit-label {
				font-size: 13px !important;
				color: #786b64 !important;
				font-weight: 500 !important;
				line-height: 1.2 !important;
			}
			body.single-product table.variations,
			.single-product table.variations {
				width: 100% !important;
				max-width: 100% !important;
				margin: 0 0 16px 0 !important;
			}
			body.single-product table.variations tbody,
			.single-product table.variations tbody {
				display: flex !important;
				flex-direction: column !important;
				align-items: stretch !important;
				gap: 12px !important;
				width: 100% !important;
			}
			body.single-product table.variations tr,
			.single-product table.variations tr {
				display: flex !important;
				flex-direction: row !important;
				align-items: center !important;
				justify-content: space-between !important;
				gap: 12px !important;
				width: 100% !important;
				max-width: 100% !important;
				min-width: 100% !important;
				flex: 0 0 auto !important;
				margin: 0 !important;
				padding: 0 !important;
			}
			body.single-product table.variations th.label,
			body.single-product table.variations td.label,
			.single-product table.variations th.label,
			.single-product table.variations td.label {
				padding: 0 !important;
				width: 110px !important;
				min-width: 110px !important;
				flex: 0 0 110px !important;
				text-align: left !important;
			}
			body.single-product table.variations th.label label,
			body.single-product table.variations td.label label,
			.single-product table.variations th.label label,
			.single-product table.variations td.label label {
				font-size: 13px !important;
				font-weight: 600 !important;
				color: #2b1d16 !important;
				white-space: nowrap !important;
				margin: 0 !important;
			}
			body.single-product table.variations td.value,
			.single-product table.variations td.value {
				padding: 0 !important;
				flex: 1 1 auto !important;
				min-width: 0 !important;
				width: auto !important;
			}
			body.single-product table.variations select,
			.single-product table.variations select {
				width: 100% !important;
				max-width: 100% !important;
				min-width: 0 !important;
				height: 40px !important;
				padding: 4px 28px 4px 14px !important;
				font-size: 13px !important;
				font-weight: 500 !important;
				border-radius: 20px !important;
				border: 1px solid #ded5c7 !important;
				background: #ffffff !important;
				text-overflow: ellipsis !important;
				white-space: nowrap !important;
				color: #2b1d16 !important;
			}
			body.single-product .fp-action-bar,
			.single-product .fp-action-bar {
				display: block !important;
				width: 100% !important;
				margin: 12px 0 10px 0 !important;
			}
			body.single-product .fp-action-bar__left,
			.single-product .fp-action-bar__left {
				display: block !important;
				width: 100% !important;
			}
			body.single-product .fp-action-bar__right,
			.single-product .fp-action-bar__right {
				display: none !important;
			}
			body.single-product .fp-mobile-qty-row,
			.single-product .fp-mobile-qty-row {
				display: flex !important;
				flex-direction: column !important;
				align-items: flex-start !important;
				gap: 12px !important;
				width: 100% !important;
				margin: 10px 0 16px 0 !important;
			}
			body.single-product .fp-qty-group,
			.single-product .fp-qty-group {
				display: inline-flex !important;
				align-items: center !important;
				gap: 14px !important;
				width: auto !important;
				justify-content: flex-start !important;
			}
			body.single-product .fp-qty-label,
			.single-product .fp-qty-label {
				font-size: 14px !important;
				font-weight: 600 !important;
				color: #2b1d16 !important;
				margin: 0 !important;
			}
			body.single-product .quantity,
			.single-product .quantity {
				display: inline-flex !important;
				align-items: center !important;
				margin: 0 !important;
			}
			body.single-product .fp-mobile-qty-row .fp-cart-value-pill,
			.single-product .fp-mobile-qty-row .fp-cart-value-pill {
				display: inline-flex !important;
				align-items: center !important;
				gap: 8px !important;
				padding: 7px 18px !important;
				border-radius: 20px !important;
				background: #f2efe9 !important;
				border: 1px solid #e7e0d5 !important;
				align-self: flex-start !important;
				width: auto !important;
			}
			body.single-product .fp-cart-val-info,
			.single-product .fp-cart-val-info {
				display: inline-flex !important;
				flex-direction: row !important;
				align-items: center !important;
				gap: 6px !important;
				line-height: 1.2 !important;
			}
			body.single-product .fp-cart-val-label,
			.single-product .fp-cart-val-label {
				font-size: 13px !important;
				font-weight: 500 !important;
				color: #55443d !important;
				line-height: 1.2 !important;
			}
			body.single-product .fp-cart-val-amount,
			body.single-product .fp-cart-val-amount .amount,
			body.single-product .fp-cart-val-amount bdi,
			.single-product .fp-cart-val-amount,
			.single-product .fp-cart-val-amount .amount,
			.single-product .fp-cart-val-amount bdi {
				font-size: 14px !important;
				font-weight: 700 !important;
				color: #2b1d16 !important;
				line-height: 1.2 !important;
			}
			body.single-product .woocommerce-variation-add-to-cart,
			body.single-product .variations_button,
			.single-product .woocommerce-variation-add-to-cart,
			.single-product .variations_button {
				display: flex !important;
				flex-direction: column !important;
				align-items: stretch !important;
				gap: 0 !important;
				width: 100% !important;
			}
			body.single-product .single_add_to_cart_button,
			.single-product .single_add_to_cart_button {
				width: 100% !important;
				max-width: 100% !important;
				height: 48px !important;
				min-height: 48px !important;
				max-height: 48px !important;
				flex: none !important;
				margin: 0 !important;
			}
			body.single-product .product-image-summary-wrap,
			.single-product .product-image-summary-wrap {
				padding-bottom: 16px !important;
			}
			body.single-product .product-tabs-inner,
			.single-product .product-tabs-inner {
				padding: 0 20px 32px !important;
			}
			body.single-product .related-and-upsells,
			.single-product .related-and-upsells {
				padding: 28px 20px 32px !important;
			}
			body.single-product .woocommerce-tabs,
			.single-product .woocommerce-tabs {
				margin-top: 8px !important;
				width: 100% !important;
			}
			body.single-product .woocommerce-tabs .shop_attributes th {
				width: 120px !important;
				padding: 10px 12px 10px 0 !important;
			}
			body.single-product .woocommerce-tabs .wd-nav-tabs-wrapper,
			.single-product .woocommerce-tabs .wd-nav-tabs-wrapper {
				display: block !important;
				text-align: left !important;
				margin-bottom: 0 !important;
				width: 100% !important;
				max-width: 100% !important;
			}
			body.single-product .woocommerce-tabs ul.tabs,
			.single-product .woocommerce-tabs ul.tabs {
				display: flex !important;
				flex-direction: row !important;
				flex-wrap: nowrap !important;
				align-items: center !important;
				justify-content: flex-start !important;
				gap: 16px !important;
				border-bottom: 2px solid #eae3d8 !important;
				padding: 0 !important;
				margin: 0 0 16px !important;
				list-style: none !important;
				background: transparent !important;
				width: 100% !important;
				max-width: 100% !important;
				overflow-x: auto !important;
				overflow-y: hidden !important;
				-webkit-overflow-scrolling: touch !important;
				scrollbar-width: none !important;
			}
			body.single-product .woocommerce-tabs ul.tabs::-webkit-scrollbar,
			.single-product .woocommerce-tabs ul.tabs::-webkit-scrollbar {
				display: none !important;
			}
			body.single-product .woocommerce-tabs ul.tabs li,
			.single-product .woocommerce-tabs ul.tabs li {
				display: inline-flex !important;
				align-items: center !important;
				padding: 0 0 10px !important;
				margin: 0 !important;
				position: relative !important;
				width: auto !important;
				flex: 0 0 auto !important;
				white-space: nowrap !important;
			}
			body.single-product .woocommerce-tabs ul.tabs li a,
			.single-product .woocommerce-tabs ul.tabs li a {
				display: inline-flex !important;
				align-items: center !important;
				gap: 6px !important;
				font-size: 12px !important;
				font-weight: 600 !important;
				line-height: 1.3 !important;
				letter-spacing: 0.02em !important;
				color: #6d5e56 !important;
				white-space: nowrap !important;
				padding: 0 !important;
			}
			body.single-product .woocommerce-tabs ul.tabs li.active a,
			.single-product .woocommerce-tabs ul.tabs li.active a {
				color: #2b1d16 !important;
			}
			body.single-product .woocommerce-tabs ul.tabs li a .fp-tab-icon,
			.single-product .woocommerce-tabs ul.tabs li a .fp-tab-icon {
				width: 15px !important;
				height: 15px !important;
				color: #6d5e56 !important;
			}
			body.single-product .woocommerce-tabs ul.tabs li.active a .fp-tab-icon,
			.single-product .woocommerce-tabs ul.tabs li.active a .fp-tab-icon {
				color: var(--fp-green, #438e27) !important;
			}
			body.single-product .woocommerce-tabs ul.tabs li.active::after,
			.single-product .woocommerce-tabs ul.tabs li.active::after {
				content: '' !important;
				display: block !important;
				position: absolute !important;
				bottom: 0 !important;
				left: 0 !important;
				right: 0 !important;
				height: 3px !important;
				background: var(--fp-green, #438e27) !important;
				border-radius: 2px !important;
			}
			body.single-product .woocommerce-tabs .wd-accordion-title,
			.single-product .woocommerce-tabs .wd-accordion-title,
			body.single-product .woocommerce-tabs .wd-accordion-item > .wd-accordion-title,
			.single-product .woocommerce-tabs .wd-accordion-item > .wd-accordion-title,
			body.single-product .woocommerce-tabs .wd-accordion-opener,
			.single-product .woocommerce-tabs .wd-accordion-opener {
				display: none !important;
				height: 0 !important;
				visibility: hidden !important;
			}
			body.single-product .woocommerce-tabs .wd-accordion-item,
			.single-product .woocommerce-tabs .wd-accordion-item {
				border: none !important;
				margin: 0 !important;
				padding: 0 !important;
			}
		}
		</style>
		<?php
	}

	/**
	 * Force horizontal tabs layout for Woodmart and ensure description / specifications tabs are enabled.
	 *
	 * @param mixed  $value Option value.
	 * @param string $slug  Option slug.
	 * @return mixed
	 */
	public static function tabs_option( $value, $slug ) {
		if ( 'product_tabs_layout' === $slug ) {
			return 'tabs';
		}
		if ( 'product_tabs_location' === $slug ) {
			return 'standard';
		}
		if ( 'enable_description_tab' === $slug || 'enable_additional_info_tab' === $slug ) {
			return '1';
		}
		return $value;
	}

	/**
	 * Product gallery: thumbnails in a row under the main image.
	 */
	public static function gallery_option( $value, $slug ) {
		return 'thums_position' === $slug ? 'bottom' : $value;
	}

	/**
	 * Unified header:
	 * Line 1: Title (left) & Price (Unit Price) (right)
	 * Line 2: SKU: 308-1 | 70gsm (left) & In Stock pill (right)
	 */
	public static function render_product_header() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$in_stock = $product->is_in_stock();
		$sku      = $product->get_sku();
		$short    = trim( wp_strip_all_tags( $product->get_short_description() ) );
		?>
		<div class="fp-header-top">
			<div class="fp-header-row fp-header-row--main">
				<h1 class="product_title entry-title fp-product-title"><?php echo esc_html( $product->get_name() ); ?></h1>
				<div class="fp-header-price">
					<span class="fp-price-val" data-fp-header-price><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
					<span class="fp-unit-label"><?php esc_html_e( '(Unit Price)', 'foodpacks-core' ); ?></span>
				</div>
			</div>
			<div class="fp-header-row fp-header-row--meta">
				<div class="fp-meta-tags">
					<?php if ( $sku ) : ?>
						<span class="fp-sku">SKU: <?php echo esc_html( $sku ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $short ) ) : ?>
						<?php if ( $sku ) : ?>
							<span class="fp-meta-sep">|</span>
						<?php endif; ?>
						<span class="fp-short-desc"><?php echo esc_html( $short ); ?></span>
					<?php endif; ?>
				</div>
				<div class="fp-stock-badge <?php echo $in_stock ? 'fp-stock-badge--in' : 'fp-stock-badge--out'; ?>">
					<span class="fp-stock-dot">●</span>
					<span class="fp-stock-text"><?php echo $in_stock ? esc_html__( 'In Stock', 'foodpacks-core' ) : esc_html__( 'Out of Stock', 'foodpacks-core' ); ?></span>
					<span class="fp-stock-arrow" aria-hidden="true">
						<svg width="8" height="5" viewBox="0 0 8 5" fill="none"><path d="M1 1L4 4L7 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * "< Back to Custom Packaging" (top-level category of the product).
	 */
	public static function back_link() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return;
		}
		$term = $terms[0];
		while ( $term->parent ) {
			$parent = get_term( $term->parent, 'product_cat' );
			if ( ! $parent || is_wp_error( $parent ) ) {
				break;
			}
			$term = $parent;
		}
		printf(
			'<a class="fp-back-link" href="%1$s"><span class="fp-back-link__arrow" aria-hidden="true"></span>%2$s</a>',
			esc_url( get_term_link( $term ) ),
			esc_html( sprintf( /* translators: %s: category name */ __( 'Back to %s', 'foodpacks-core' ), $term->name ) )
		);
	}

	/**
	 * "SKU : 308  [IN STOCK]" row under the title.
	 */
	public static function sku_row() {
		global $product;
		if ( ! $product ) {
			return;
		}
		echo '<div class="fp-sku-row">';
		if ( $product->get_sku() ) {
			echo '<span class="fp-sku">SKU : ' . esc_html( $product->get_sku() ) . '</span>';
		}
		if ( $product->is_in_stock() ) {
			echo '<span class="fp-stock-badge fp-stock-badge--in">' . esc_html__( 'In stock', 'foodpacks-core' ) . '</span>';
		} else {
			echo '<span class="fp-stock-badge fp-stock-badge--out">' . esc_html__( 'Out of stock', 'foodpacks-core' ) . '</span>';
		}
		echo '</div>';
	}

	/**
	 * Tabs shown under "Add to cart": Specifications & Product Description.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array
	 */
	public static function tabs( $tabs ) {
		global $product;
		if ( ! $product ) {
			global $post;
			if ( $post ) {
				$product = wc_get_product( $post->ID );
			}
		}

		// Clean up tabs not in the design (Woodmart's shipping / additional tabs, reviews if any).
		unset( $tabs['reviews'], $tabs['woodmart_additional_tab'], $tabs['woodmart_shipping_tab'] );

		// Ensure Specifications tab exists if product has attributes, dimensions, or weight
		if ( ! isset( $tabs['additional_information'] ) && $product && ( $product->has_attributes() || $product->has_dimensions() || $product->has_weight() ) ) {
			$tabs['additional_information'] = array(
				'title'    => '',
				'priority' => 10,
				'callback' => 'woocommerce_product_additional_information_tab',
			);
		}

		// Ensure Description tab exists if product has content
		if ( ! isset( $tabs['description'] ) && $product && ( ! empty( $product->get_description() ) || ! empty( $product->get_short_description() ) ) ) {
			$tabs['description'] = array(
				'title'    => '',
				'priority' => 20,
				'callback' => 'woocommerce_product_description_tab',
			);
		}

		// Rename WooCommerce "additional_information" to "Specifications" with layer icon.
		if ( isset( $tabs['additional_information'] ) ) {
			$tabs['additional_information']['title']    = '<svg class="fp-tab-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="m12 2 10 5-10 5L2 7l10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg> <span>' . __( 'Specifications', 'foodpacks-core' ) . '</span>';
			$tabs['additional_information']['priority'] = 10;
			$tabs['additional_information']['wd_show']  = 'yes';
		}

		// Rename WooCommerce "description" to "Product Description" with doc icon.
		if ( isset( $tabs['description'] ) ) {
			$tabs['description']['title']    = '<svg class="fp-tab-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg> <span>' . __( 'Product Description', 'foodpacks-core' ) . '</span>';
			$tabs['description']['priority'] = 20;
			$tabs['description']['wd_show']  = 'yes';
		}

		// Inject custom tab sections (managed from Customizer / settings if text is set).
		foreach ( self::custom_tabs() as $key => $tab ) {
			if ( ! empty( get_option( 'fp_tab_' . $key ) ) ) {
				$tabs[ $key ] = array(
					'title'    => $tab['title'],
					'priority' => $tab['priority'],
					'callback' => array( __CLASS__, 'tab_text' ),
				);
			}
		}

		// Sort tabs by priority so Specifications (10) appears before Product Description (20)
		uasort(
			$tabs,
			function ( $a, $b ) {
				$p1 = isset( $a['priority'] ) ? (int) $a['priority'] : 10;
				$p2 = isset( $b['priority'] ) ? (int) $b['priority'] : 10;
				return $p1 - $p2;
			}
		);

		return $tabs;
	}

	/**
	 * Attributes in "Specifications" render as pill chips.
	 *
	 * @param string $text      Formatted attribute text.
	 * @param array  $attribute Attribute structure.
	 * @param array  $values    Values.
	 * @return string
	 */
	public static function spec_chips( $text, $attribute, $values ) {
		if ( empty( $values ) ) {
			return $text;
		}
		$chips = array_map(
			static function ( $v ) {
				return '<span class="fp-spec-chip">' . esc_html( trim( wp_strip_all_tags( $v ) ) ) . '</span>';
			},
			$values
		);
		return '<div class="fp-spec-chips">' . implode( '', $chips ) . '</div>';
	}

	/**
	 * Optional custom tabs configured in WP admin.
	 *
	 * @return array
	 */
	public static function custom_tabs() {
		return array(
			'fp_faq'      => array(
				'title'    => __( 'Frequently Asked Questions', 'foodpacks-core' ),
				'priority' => 25,
			),
			'fp_delivery' => array(
				'title'    => __( 'Delivery & Returns', 'foodpacks-core' ),
				'priority' => 30,
			),
			'fp_terms'    => array(
				'title'    => __( 'Terms & Conditions', 'foodpacks-core' ),
				'priority' => 40,
			),
		);
	}

	/**
	 * Accordion sections whose text the shop edits (WooCommerce > Product page texts).
	 *
	 * @return array<string,array{title:string,priority:int}>
	 */
	public static function text_tabs() {
		return self::custom_tabs();
	}

	/**
	 * FAQ / Delivery / Terms content.
	 *
	 * @param string $key Tab key.
	 */
	public static function tab_text( $key ) {
		echo wp_kses_post( wpautop( (string) get_option( 'fp_tab_' . $key, '' ) ) );
	}

	/**
	 * "1 other product in the same category:".
	 *
	 * @return string
	 */
	public static function related_heading() {
		global $product;
		$count = $product ? count( wc_get_related_products( $product->get_id(), 12 ) ) : 0;
		if ( 1 === $count ) {
			return __( '1 other product in the same category:', 'foodpacks-core' );
		}
		/* translators: %d: number of products */
		return sprintf( __( '%d other products in the same category:', 'foodpacks-core' ), $count );
	}

	/**
	 * Woodmart hard-codes the up-sell heading with the WooCommerce text domain.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public static function upsell_heading( $translation, $text, $domain ) {
		if ( 'woocommerce' === $domain && 'You may also like&hellip;' === $text ) {
			return __( 'Customers who bought this product also bought:', 'foodpacks-core' );
		}
		return $translation;
	}

	/**
	 * Show the starting price only ("Rs 33.00") instead of a range, as in the design.
	 *
	 * @param string              $price   Price HTML.
	 * @param WC_Product_Variable $product Product.
	 * @return string
	 */
	public static function variable_price_html( $price, $product ) {
		$min = $product->get_variation_price( 'min', true );
		return wc_price( $min );
	}

	/**
	 * Clean attribute label: change plural "Paper Bag Sizes" to singular "Paper Bag Size" as designed.
	 *
	 * @param string $label Label.
	 * @param string $name  Attribute name.
	 * @return string
	 */
	public static function clean_attribute_label( $label, $name ) {
		if ( strcasecmp( $label, 'Paper Bag Sizes' ) === 0 ) {
			return __( 'Paper Bag Size', 'foodpacks-core' );
		}
		return $label;
	}
}
