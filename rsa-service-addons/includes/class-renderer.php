<?php
/**
 * Shared renderer used by both the block and the shortcode.
 *
 * @package RSA\ServiceAddons
 */

namespace RSA\ServiceAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Normalises display options, fetches data and renders the template.
 */
class Renderer {

	/**
	 * Data source.
	 *
	 * @var Services_Query
	 */
	private $query;

	/**
	 * Constructor.
	 *
	 * @param Services_Query $query Data source.
	 */
	public function __construct( Services_Query $query ) {
		$this->query = $query;
	}

	/**
	 * Default add-ons offered on every service card.
	 *
	 * `days` is a delivery-time modifier (negative = faster). Prices are in
	 * major currency units; they are converted to integer cents before they
	 * reach JavaScript so the calculator never does float arithmetic.
	 *
	 * @return array<int, array{id:string,label:string,price:float,days:int}>
	 */
	public static function default_addons() {
		/**
		 * Filter the default add-ons.
		 *
		 * @param array $addons List of add-ons.
		 */
		return apply_filters(
			'rsa_sa_default_addons',
			array(
				array(
					'id'    => 'priority',
					'label' => __( 'Priority Turnaround', 'rsa-service-addons' ),
					'price' => 50,
					'days'  => -2,
				),
				array(
					'id'    => 'source-files',
					'label' => __( 'Source Files', 'rsa-service-addons' ),
					'price' => 30,
					'days'  => 0,
				),
				array(
					'id'    => 'extra-revision',
					'label' => __( 'Extra Revision Round', 'rsa-service-addons' ),
					'price' => 25,
					'days'  => 1,
				),
			)
		);
	}

	/**
	 * Sanitize a list of add-ons coming from block attributes / filters.
	 *
	 * @param mixed $addons Raw add-ons.
	 * @return array<int, array{id:string,label:string,price:float,cents:int,days:int}>
	 */
	public static function sanitize_addons( $addons ) {
		if ( ! is_array( $addons ) ) {
			return array();
		}

		$clean = array();
		$seen  = array();

		foreach ( $addons as $index => $addon ) {
			if ( ! is_array( $addon ) || empty( $addon['label'] ) ) {
				continue;
			}

			$label = sanitize_text_field( $addon['label'] );
			$id    = sanitize_key( ! empty( $addon['id'] ) ? $addon['id'] : $label );
			$id    = '' !== $id ? $id : 'addon-' . $index;

			if ( isset( $seen[ $id ] ) ) {
				$id .= '-' . $index; // Guarantee unique input IDs.
			}
			$seen[ $id ] = true;

			$price = Post_Type::sanitize_price( isset( $addon['price'] ) ? $addon['price'] : 0 );

			$clean[] = array(
				'id'    => $id,
				'label' => $label,
				'price' => $price,
				'cents' => (int) round( $price * 100 ),
				'days'  => isset( $addon['days'] ) ? (int) $addon['days'] : 0,
			);
		}

		return $clean;
	}

	/**
	 * Render the services list.
	 *
	 * @param array $options {
	 *     Display options (already-trusted types are not assumed).
	 *
	 *     @type string $heading      Section heading.
	 *     @type int    $count        Number of services.
	 *     @type bool   $showDelivery Show the delivery estimate.
	 *     @type array  $addons       Add-ons (falls back to defaults).
	 *     @type string $wrapperAttrs Pre-escaped wrapper attributes (block supports).
	 * }
	 * @return string
	 */
	public function render( array $options ) {
		$addons = array_key_exists( 'addons', $options ) && is_array( $options['addons'] )
			? self::sanitize_addons( $options['addons'] )
			: self::sanitize_addons( self::default_addons() );

		$args = array(
			'heading'       => isset( $options['heading'] ) ? sanitize_text_field( $options['heading'] ) : '',
			'show_delivery' => ! isset( $options['showDelivery'] ) || (bool) $options['showDelivery'],
			'addons'        => $addons,
			'services'      => $this->query->get_recently_updated( isset( $options['count'] ) ? $options['count'] : Services_Query::DEFAULT_LIMIT ),
			'uid'           => wp_unique_id( 'rsa-services-' ),
			'currency'      => self::currency(),
			'locale'        => str_replace( '_', '-', determine_locale() ),
			'wrapper_attrs' => isset( $options['wrapperAttrs'] ) ? $options['wrapperAttrs'] : 'class="rsa-services"',
		);

		// Only ship JS/CSS to pages that actually render the component.
		Assets::enqueue_frontend();

		ob_start();
		$this->load_template( $args );
		return (string) ob_get_clean();
	}

	/**
	 * Include the template, allowing a theme override at
	 * `{theme}/rsa-service-addons/services-calculator.php`.
	 *
	 * @param array $args Template variables (read inside the template as $args).
	 * @return void
	 */
	private function load_template( array $args ) {
		$template = locate_template( 'rsa-service-addons/services-calculator.php' );
		if ( ! $template ) {
			$template = RSA_SA_DIR . 'templates/services-calculator.php';
		}

		/**
		 * Filter the resolved template path.
		 *
		 * @param string $template Absolute path.
		 * @param array  $args     Template variables.
		 */
		$template = apply_filters( 'rsa_sa_template', $template, $args );

		include $template;
	}

	/**
	 * ISO 4217 currency code used for display.
	 *
	 * @return string
	 */
	public static function currency() {
		$code = strtoupper( (string) apply_filters( 'rsa_sa_currency', 'USD' ) );
		return preg_match( '/^[A-Z]{3}$/', $code ) ? $code : 'USD';
	}

	/**
	 * Locale-aware currency formatting (mirrors Intl.NumberFormat in JS).
	 *
	 * @param float $amount Amount in major units.
	 * @return string Plain text; escape on output.
	 */
	public static function format_price( $amount ) {
		$amount = (float) $amount;

		if ( class_exists( '\NumberFormatter' ) ) {
			$formatter = new \NumberFormatter( determine_locale(), \NumberFormatter::CURRENCY );
			$formatted = $formatter->formatCurrency( $amount, self::currency() );
			if ( false !== $formatted ) {
				return $formatted;
			}
		}

		$symbol = apply_filters( 'rsa_sa_currency_symbol', 'USD' === self::currency() ? '$' : self::currency() . ' ' );
		return $symbol . number_format_i18n( $amount, 2 );
	}
}
