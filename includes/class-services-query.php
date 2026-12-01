<?php
/**
 * Data access for services. All reads go through WP_Query (no raw SQL).
 *
 * @package RSA\ServiceAddons
 */

namespace RSA\ServiceAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Fetches services and maps them to plain view-model arrays so templates
 * never touch WP_Post internals or unsanitized meta.
 */
class Services_Query {

	/** Default number of services to show. */
	const DEFAULT_LIMIT = 3;

	/**
	 * Get the most recently *updated* services.
	 *
	 * @param int $limit Number of services (1-12).
	 * @return array<int, array{id:int,title:string,excerpt:string,url:string,price:float,days:int,thumbnail_id:int,modified:int}>
	 */
	public function get_recently_updated( $limit = self::DEFAULT_LIMIT ) {
		$limit = min( 12, max( 1, absint( $limit ) ) );

		$query = new \WP_Query(
			/**
			 * Filter the WP_Query args used by the services block/shortcode.
			 *
			 * @param array $args  Query args.
			 * @param int   $limit Requested limit.
			 */
			apply_filters(
				'rsa_sa_services_query_args',
				array(
					'post_type'              => Post_Type::SLUG,
					'post_status'            => 'publish',
					'posts_per_page'         => $limit,
					'orderby'                => array(
						'modified' => 'DESC',
						'ID'       => 'DESC', // Deterministic tie-break.
					),
					'ignore_sticky_posts'    => true,
					'no_found_rows'          => true,  // No pagination needed: skip SQL_CALC_FOUND_ROWS.
					'update_post_term_cache' => false, // Terms are never rendered.
				),
				$limit
			)
		);

		$services = array();
		foreach ( $query->posts as $post ) {
			$services[] = array(
				'id'           => (int) $post->ID,
				'title'        => get_the_title( $post ),
				'excerpt'      => wp_strip_all_tags( has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( strip_shortcodes( $post->post_content ), 20 ) ),
				'url'          => get_permalink( $post ),
				'price'        => Post_Type::sanitize_price( get_post_meta( $post->ID, Post_Type::META_BASE_PRICE, true ) ),
				'days'         => absint( get_post_meta( $post->ID, Post_Type::META_DELIVERY_DAYS, true ) ),
				'thumbnail_id' => (int) get_post_thumbnail_id( $post ),
				'modified'     => (int) get_post_modified_time( 'U', true, $post ),
			);
		}

		return $services;
	}
}
