=== Fair COD – Cash on Delivery Fees and Rules for WooCommerce ===
Contributors: northlitstudios
Tags: cash on delivery, cod, cod fee, payment rules, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a cash on delivery fee and control exactly when cash on delivery is offered. Works with the classic and block checkout.

== Description ==

Cash on delivery is popular, but it costs you money: couriers charge to collect cash, and some orders are refused at the door. Fair COD lets you charge a fair fee for it and only offer it where it makes sense.

**Fee**

* Fixed fee or a percentage of the order (items + shipping)
* Minimum and maximum fee, for percentage fees
* No fee above an order amount you choose
* Your own label, e.g. "COD handling"
* Optional tax on the fee, with a tax class

**When cash on delivery is shown**

* Minimum and maximum order total
* Only some countries, or all except some
* Only some postcodes, or all except some, with wildcards (R3T*) and ranges (10000...19999)
* Only with chosen shipping methods (e.g. not with local pickup or a courier that won't collect cash)
* Hide it when the cart has products from chosen categories or shipping classes
* Hide it for virtual-only carts
* Allow or block guests, and limit to customer roles

**Built for today's WooCommerce**

* Works with the block checkout and the classic checkout
* The fee updates live when the customer switches payment method
* Compatible with High-Performance Order Storage (HPOS)
* Decision log: see why cash on delivery was shown or hidden for any customer (WooCommerce > Status > Logs)
* Works on the "pay for order" page too

**Moving from another COD plugin?**

If your old cash on delivery plugin was closed or stopped getting updates, install Fair COD, copy your fee and rules into WooCommerce > Settings > Fair COD, then deactivate the old plugin.

**For developers**

* `faircod_decision` filter: add your own rules. Receives `array( 'allowed' => bool, 'reason' => string )` and the checkout context.
* `faircod_fee_amount` filter: change the fee.

== Installation ==

1. Install and activate the plugin.
2. Make sure Cash on delivery is turned on in WooCommerce > Settings > Payments.
3. Go to WooCommerce > Settings > Fair COD and set your fee and rules.

== Frequently Asked Questions ==

= Does it work with the block checkout? =

Yes. The fee is added and removed live as the customer switches payment method, on both the block and classic checkout.

= Which amount is used for minimum and maximum order? =

Items plus shipping, including tax, after coupons, before the COD fee itself.

= Why is cash on delivery not showing? =

Turn on the Decision log in Fair COD settings, try the checkout, and look in WooCommerce > Status > Logs for the source "fair-cod". Each line says which rule hid it.

= Does it add its own payment method? =

No. It works with WooCommerce's built-in Cash on delivery method, so your existing orders and emails stay the same.

== Changelog ==

= 0.1.1 =
* Fix: with the block checkout (Store API), the fee now follows the payment method actually used to place the order. Before, an order paid by another method could keep the cash on delivery fee, and a cash on delivery order placed without a prior payment-method update had no fee.
* Tested with WordPress 7.2 and WooCommerce 11.4.

= 0.1.0 =
* First release.
