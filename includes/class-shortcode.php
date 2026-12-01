<?php
/**
 * `[rsa_services]` shortcode for classic themes / page builders.
 *
 * @package RSA\ServiceAddons
 */

namespace RSA\ServiceAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode wrapper around the shared renderer.
 *
 * Usage: [rsa_services heading="Latest services" count="3" show_delivery="yes"]
 */
class Shortcode {

	const TAG = 'rsa_services';

	/**
	 * Shared renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Constructor.
	 *
	 * @param Renderer $renderer Shared renderer.
	 */
	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Register the shortcode. Hooked to `init`.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( self::TAG, array( $this, 'render' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Raw attributes.
	 * @return string
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'heading'       => __( 'Our Latest Services', 'rsa-service-addons' ),
				'count'         => Services_Query::DEFAULT_LIMIT,
				'show_delivery' => 'yes',
				'class'         => '',
			),
			$atts,
			self::TAG
		);

		$classes = array_filter( array_map( 'sanitize_html_class', array_merge( array( 'rsa-services' ), explode( ' ', (string) $atts['class'] ) ) ) );

		return $this->renderer->render(
			array(
				'heading'      => $atts['heading'],
				'count'        => absint( $atts['count'] ),
				'showDelivery' => wp_validate_boolean( $atts['show_delivery'] ),
				'wrapperAttrs' => 'class="' . esc_attr( implode( ' ', $classes ) ) . '"',
			)
		);
	}
}
