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
 * Usage: [rsa_services heading="Latest services" count="3" show_delivery="yes" align="wide"]
 *
 * `align` accepts "wide" or "full" and adds the core alignwide/alignfull
 * class, so in block themes the grid can break out of the narrow content
 * column (the same option the block offers in its toolbar).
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
				'align'         => '',
			),
			$atts,
			self::TAG
		);

		$classes = array_merge( array( 'rsa-services' ), explode( ' ', (string) $atts['class'] ) );

		$align = sanitize_key( $atts['align'] );
		if ( in_array( $align, array( 'wide', 'full' ), true ) ) {
			$classes[] = 'align' . $align;
		}

		$classes = array_unique( array_filter( array_map( 'sanitize_html_class', $classes ) ) );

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
