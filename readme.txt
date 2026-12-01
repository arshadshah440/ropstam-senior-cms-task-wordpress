=== Service Add-ons Calculator ===
Contributors: arshadshah440
Tags: services, block, pricing, calculator
Requires at least: 6.3
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Services post type plus a block/shortcode showing the 3 most recently updated services with a live add-on price calculator.

== Description ==

* "Services" custom post type with typed, REST-exposed `base_price` and `delivery_time_days` meta.
* Dynamic block "Services Add-on Calculator" (server rendered, no build step).
* `[rsa_services heading="..." count="3" show_delivery="yes" align="wide"]` shortcode for classic themes and page builders.
* Vanilla JS calculator; assets load only on pages that render the component.

== Changelog ==

= 1.1.2 =
* Fix: service URLs (/services/...) could return 404 when the plugin was activated or updated by a hosting panel, WP-CLI or a Git deploy. Rewrite rules now rebuild themselves once per plugin version.

= 1.1.1 =
* Shortcode: new `align` attribute (`wide` or `full`) so the grid can use the full row like the block.

= 1.1.0 =
* Redesigned service cards: delivery badge, "Starting at" price, add-on tiles with delivery impact, estimate panel with price breakdown, and a call to action.

= 1.0.0 =
* Initial release.
