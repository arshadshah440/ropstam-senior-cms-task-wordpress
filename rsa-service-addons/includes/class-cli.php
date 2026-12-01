<?php
/**
 * WP-CLI helpers for reviewers: `wp rsa-services seed`.
 *
 * @package RSA\ServiceAddons
 */

namespace RSA\ServiceAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Manage demo services.
 */
class CLI {

	/**
	 * Create sample services with prices and delivery times.
	 *
	 * ## OPTIONS
	 *
	 * [--count=<count>]
	 * : How many services to create (max 10).
	 * ---
	 * default: 5
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp rsa-services seed --count=5
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 * @return void
	 */
	public function seed( $args, $assoc_args ) {
		$samples = self::samples();
		$count   = min( count( $samples ), max( 1, absint( \WP_CLI\Utils\get_flag_value( $assoc_args, 'count', 5 ) ) ) );

		foreach ( array_slice( $samples, 0, $count ) as $sample ) {
			$id = self::create( $sample );
			if ( is_wp_error( $id ) ) {
				\WP_CLI::warning( $id->get_error_message() );
				continue;
			}
			\WP_CLI::log( sprintf( 'Created service #%d: %s', $id, $sample['title'] ) );
		}

		\WP_CLI::success( 'Done.' );
	}

	/**
	 * Insert one sample service.
	 *
	 * @param array $sample Sample data.
	 * @return int|\WP_Error
	 */
	public static function create( array $sample ) {
		return wp_insert_post(
			array(
				'post_type'    => Post_Type::SLUG,
				'post_status'  => 'publish',
				'post_title'   => $sample['title'],
				'post_excerpt' => $sample['excerpt'],
				'post_content' => $sample['excerpt'],
				'meta_input'   => array(
					Post_Type::META_BASE_PRICE    => $sample['price'],
					Post_Type::META_DELIVERY_DAYS => $sample['days'],
				),
			),
			true
		);
	}

	/**
	 * Demo dataset.
	 *
	 * @return array
	 */
	public static function samples() {
		return array(
			array(
				'title'   => 'Website Speed Optimization',
				'excerpt' => 'Core Web Vitals audit, caching, image optimisation and render-blocking cleanup.',
				'price'   => 249,
				'days'    => 5,
			),
			array(
				'title'   => 'Custom WordPress Block Development',
				'excerpt' => 'Bespoke Gutenberg blocks built to your design system, fully editable.',
				'price'   => 399,
				'days'    => 7,
			),
			array(
				'title'   => 'Shopify Theme Customisation',
				'excerpt' => 'Online Store 2.0 sections and app-free features tailored to your store.',
				'price'   => 349,
				'days'    => 6,
			),
			array(
				'title'   => 'WooCommerce Store Setup',
				'excerpt' => 'Products, payments, shipping and tax configured and tested end to end.',
				'price'   => 599,
				'days'    => 10,
			),
			array(
				'title'   => 'Security Hardening',
				'excerpt' => 'Malware scan, plugin audit, least-privilege roles and backup strategy.',
				'price'   => 199,
				'days'    => 3,
			),
		);
	}
}

\WP_CLI::add_command( 'rsa-services', __NAMESPACE__ . '\\CLI' );
