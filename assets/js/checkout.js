/* Fair COD: refresh checkout totals when the payment method changes. */
( function () {
	'use strict';

	// Classic (shortcode) checkout.
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'change', 'input[name="payment_method"]', function () {
			window.jQuery( document.body ).trigger( 'update_checkout' );
		} );
	}

	// Block checkout.
	var data = window.wp && window.wp.data;
	if ( ! data || ! data.subscribe || ! data.select ) {
		return;
	}
	var sent = null;
	var busy = false;

	function current() {
		try {
			var store = data.select( 'wc/store/payment' );
			return store && store.getActivePaymentMethod ? store.getActivePaymentMethod() : null;
		} catch ( e ) {
			return null;
		}
	}

	function sync() {
		var method = current();
		var blocks = window.wc && window.wc.blocksCheckout;
		if ( busy || ! method || method === sent || ! blocks || ! blocks.extensionCartUpdate ) {
			return;
		}
		sent = method;
		busy = true;
		Promise.resolve(
			blocks.extensionCartUpdate( { namespace: 'fair-cod', data: { method: method } } )
		).catch( function () {
			// Leave it; the next real change will try again.
		} ).then( function () {
			busy = false;
			sync(); // Catch up if the customer switched again meanwhile.
		} );
	}

	data.subscribe( sync );
} )();
