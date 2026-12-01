/**
 * Service add-on calculator (front end).
 *
 * Progressive enhancement: the server already renders the base price as the
 * estimated total, so the component is meaningful without JavaScript. This
 * script only recalculates when an add-on switch changes.
 *
 * - One delegated `change` listener per card (no per-input listeners).
 * - Money is handled in integer cents to avoid floating point drift.
 * - Only two text nodes are written per update (total + ETA).
 *
 * @package RSA\ServiceAddons
 */
( function ( wp ) {
	'use strict';

	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/** @type {Map<string, Intl.NumberFormat>} */
	var formatters = new Map();

	/**
	 * Get a cached currency formatter for a locale/currency pair.
	 *
	 * @param {string} locale   BCP 47 locale.
	 * @param {string} currency ISO 4217 code.
	 * @return {Intl.NumberFormat} Formatter.
	 */
	function getFormatter( locale, currency ) {
		var key = locale + '|' + currency;
		if ( ! formatters.has( key ) ) {
			var formatter;
			try {
				formatter = new Intl.NumberFormat( locale, { style: 'currency', currency: currency } );
			} catch ( e ) {
				// Unknown locale tag: fall back to the browser default.
				formatter = new Intl.NumberFormat( undefined, { style: 'currency', currency: currency } );
			}
			formatters.set( key, formatter );
		}
		return formatters.get( key );
	}

	/**
	 * Parse an integer data attribute safely.
	 *
	 * @param {string|undefined} value Raw value.
	 * @return {number} Integer (0 when invalid).
	 */
	function toInt( value ) {
		var n = parseInt( value, 10 );
		return Number.isFinite( n ) ? n : 0;
	}

	/**
	 * Recalculate one card from its checked add-ons.
	 *
	 * @param {HTMLElement}       card      Card element with data-rsa-calculator.
	 * @param {Intl.NumberFormat} formatter Currency formatter.
	 */
	function updateCard( card, formatter ) {
		var baseCents = toInt( card.dataset.baseCents );
		var addonCents = 0;
		var days = toInt( card.dataset.baseDays );
		var checked = card.querySelectorAll( 'input[data-cents]:checked' );

		for ( var i = 0; i < checked.length; i++ ) {
			addonCents += toInt( checked[ i ].dataset.cents );
			days += toInt( checked[ i ].dataset.days );
		}

		var totalEl = card.querySelector( '[data-rsa-total]' );
		if ( totalEl ) {
			totalEl.textContent = formatter.format( ( baseCents + addonCents ) / 100 );
			pulse( totalEl );
		}

		var breakdownEl = card.querySelector( '[data-rsa-breakdown]' );
		if ( breakdownEl ) {
			breakdownEl.textContent = checked.length
				? sprintf(
					/* translators: 1: base price, 2: add-ons total, 3: number of add-ons. */
					_n( '%1$s base + %2$s for %3$d add-on', '%1$s base + %2$s for %3$d add-ons', checked.length, 'rsa-service-addons' ),
					formatter.format( baseCents / 100 ),
					formatter.format( addonCents / 100 ),
					checked.length
				)
				: __( 'Base price, no add-ons selected', 'rsa-service-addons' );
		}

		var daysEl = card.querySelector( '[data-rsa-days]' );
		if ( daysEl ) {
			// Never promise less than one day, whatever add-ons are combined.
			days = Math.max( 1, days );
			daysEl.textContent = sprintf(
				/* translators: %d: number of days. */
				_n( 'Delivered in %d day', 'Delivered in %d days', days, 'rsa-service-addons' ),
				days
			);
		}
	}

	/**
	 * Briefly highlight an element whose value just changed (CSS animation).
	 *
	 * @param {HTMLElement} el Element.
	 */
	function pulse( el ) {
		if ( reduceMotion ) {
			return;
		}
		el.classList.remove( 'is-updated' );
		// Force a reflow so the animation restarts on rapid toggles.
		void el.offsetWidth;
		el.classList.add( 'is-updated' );
	}

	/**
	 * Initialise every calculator inside one rendered block/shortcode.
	 *
	 * @param {HTMLElement} root Element with data-rsa-services.
	 */
	function initRoot( root ) {
		if ( root.dataset.rsaReady ) {
			return; // Idempotent: safe if the script is evaluated twice.
		}
		root.dataset.rsaReady = '1';

		var formatter = getFormatter( root.dataset.locale || document.documentElement.lang || 'en-US', root.dataset.currency || 'USD' );
		var cards = root.querySelectorAll( '[data-rsa-calculator]' );

		cards.forEach( function ( card ) {
			card.addEventListener( 'change', function ( event ) {
				if ( event.target instanceof HTMLInputElement && event.target.dataset.cents !== undefined ) {
					updateCard( card, formatter );
				}
			} );

			// Browsers restore checkbox state on back/forward navigation;
			// sync the total with whatever is checked on load.
			if ( card.querySelector( 'input[data-cents]:checked' ) ) {
				updateCard( card, formatter );
			}
		} );
	}

	function init() {
		document.querySelectorAll( '[data-rsa-services]' ).forEach( initRoot );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )( window.wp );
