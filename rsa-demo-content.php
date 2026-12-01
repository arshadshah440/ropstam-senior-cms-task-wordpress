<?php
/**
 * Plugin Name:       Service Add-ons Calculator: Demo Content
 * Description:       Demo-only helper. On activation it creates sample services and a "Services Demo" page (set as the homepage) so reviewers see the block and shortcode immediately. Safe to run more than once. Not part of the deliverable plugin.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Requires Plugins:  rsa-service-addons
 * Author:            Arshad Shah
 * License:           GPL-2.0-or-later
 * Text Domain:       rsa-demo-content
 *
 * @package RSA\ServiceAddons\Demo
 */

defined( 'ABSPATH' ) || exit;

register_activation_hook( __FILE__, 'rsa_demo_content_seed' );

/**
 * Create demo services and the demo page. Idempotent: existing items are
 * matched by slug and left alone.
 *
 * @return void
 */
function rsa_demo_content_seed() {
	$post_type = 'rsa_service';

	$services = array(
		array( 'security-hardening', 'Security Hardening', 'Malware scan, plugin audit, least-privilege roles and a tested backup strategy.', 199, 3 ),
		array( 'woocommerce-store-setup', 'WooCommerce Store Setup', 'Products, payments, shipping and tax configured and tested end to end.', 599, 10 ),
		array( 'shopify-theme-customisation', 'Shopify Theme Customisation', 'Online Store 2.0 sections and app-free features tailored to your store.', 349, 6 ),
		array( 'custom-wordpress-block-development', 'Custom WordPress Block Development', 'Bespoke Gutenberg blocks built to your design system, fully editable.', 399, 7 ),
		array( 'website-speed-optimization', 'Website Speed Optimization', 'Core Web Vitals audit, caching, image optimisation and render-blocking cleanup.', 249, 5 ),
	);

	// Oldest first, so the list order is predictable: each service gets a
	// later "last modified" time than the one before it.
	$base_time = time() - HOUR_IN_SECONDS * 24;

	foreach ( array_reverse( $services ) as $index => $service ) {
		list( $slug, $title, $excerpt, $price, $days ) = $service;

		if ( get_page_by_path( $slug, OBJECT, $post_type ) ) {
			continue;
		}

		$date = gmdate( 'Y-m-d H:i:s', $base_time + $index * HOUR_IN_SECONDS );

		wp_insert_post(
			array(
				'post_type'         => $post_type,
				'post_status'       => 'publish',
				'post_name'         => $slug,
				'post_title'        => $title,
				'post_excerpt'      => $excerpt,
				'post_content'      => '<!-- wp:paragraph --><p>' . esc_html( $excerpt ) . '</p><!-- /wp:paragraph -->',
				'post_date_gmt'     => $date,
				'post_modified_gmt' => $date,
				'meta_input'        => array(
					'base_price'         => $price,
					'delivery_time_days' => $days,
				),
			)
		);
	}

	$page = get_page_by_path( 'services-demo' );
	if ( ! $page ) {
		$intro = 'Ropstam Solutions, Senior CMS Developer task. The block below lists the 3 most recently updated services. Toggle add-ons to see the estimated price and delivery time update live. Edit any service in wp-admin and it moves to the front of the list.';

		$content  = '<!-- wp:paragraph --><p>' . esc_html( $intro ) . '</p><!-- /wp:paragraph -->' . "\n\n";
		$content .= '<!-- wp:rsa/services-calculator {"align":"wide"} /-->' . "\n\n";
		$content .= '<!-- wp:heading --><h2 class="wp-block-heading">Same component via shortcode</h2><!-- /wp:heading -->' . "\n\n";
		$content .= '<!-- wp:shortcode -->[rsa_services heading="" count="3" align="wide"]<!-- /wp:shortcode -->' . "\n\n";
		$content .= '<!-- wp:paragraph --><p>Source code: <a href="https://github.com/arshadshah440/ropstam-senior-cms-task-wordpress">github.com/arshadshah440/ropstam-senior-cms-task-wordpress</a></p><!-- /wp:paragraph -->';

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => 'services-demo',
				'post_title'   => 'Services Demo',
				'post_content' => $content,
			)
		);
	} else {
		$page_id = $page->ID;
	}

	if ( $page_id && ! is_wp_error( $page_id ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $page_id );
	}

	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}

	// Do not flush here: during activation the Services CPT may not be
	// registered in this request. Marking the rules stale makes the main
	// plugin rebuild them on the next request, after `init`.
	delete_option( 'rsa_sa_rewrite_version' );
}
