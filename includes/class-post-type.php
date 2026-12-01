<?php
/**
 * "Services" custom post type and its meta fields.
 *
 * @package RSA\ServiceAddons
 */

namespace RSA\ServiceAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the CPT, its typed meta fields and the editing UI for them.
 */
class Post_Type {

	/** Post type key (prefixed to avoid collisions; max 20 chars). */
	const SLUG = 'rsa_service';

	/** Meta key: base price in the store currency (float, 2dp). */
	const META_BASE_PRICE = 'base_price';

	/** Meta key: delivery time in whole days (int). */
	const META_DELIVERY_DAYS = 'delivery_time_days';

	/**
	 * Option storing the plugin version our rewrite rules were last built for.
	 * Deleting it forces a one-time rebuild on the next request.
	 */
	const REWRITE_OPTION = 'rsa_sa_rewrite_version';

	/** Nonce action / field name for the meta box. */
	const NONCE_ACTION = 'rsa_sa_save_service_meta';
	const NONCE_FIELD  = '_rsa_sa_nonce';

	/**
	 * Register the post type and meta. Hooked to `init`.
	 *
	 * @return void
	 */
	public function register() {
		register_post_type(
			self::SLUG,
			array(
				'labels'          => $this->labels(),
				'public'          => true,
				'has_archive'     => true,
				'show_in_rest'    => true,
				'menu_icon'       => 'dashicons-hammer',
				'menu_position'   => 20,
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
				'rewrite'         => array(
					'slug'       => 'services',
					'with_front' => false,
				),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);

		$auth = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};

		register_post_meta(
			self::SLUG,
			self::META_BASE_PRICE,
			array(
				'type'              => 'number',
				'description'       => __( 'Base price of the service.', 'rsa-service-addons' ),
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => array( __CLASS__, 'sanitize_price' ),
				'auth_callback'     => $auth,
			)
		);

		register_post_meta(
			self::SLUG,
			self::META_DELIVERY_DAYS,
			array(
				'type'              => 'integer',
				'description'       => __( 'Estimated delivery time in days.', 'rsa-service-addons' ),
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => $auth,
			)
		);

		// Hide our keys from the generic "Custom Fields" box so they can only
		// be edited through the typed meta box below (or REST).
		add_filter( 'is_protected_meta', array( $this, 'protect_meta' ), 10, 2 );
	}

	/**
	 * Rebuild rewrite rules once when they were built for another version.
	 * Hooked to `init` at a late priority, after the CPT is registered.
	 *
	 * Activation-time flushing alone is fragile: hosting panels, WP-CLI and
	 * Git deployments can activate or update the plugin in a request where
	 * the CPT is not registered (or never run the activation hook at all),
	 * which leaves /services/ URLs returning 404. Checking a stored version
	 * costs one autoloaded option read and makes the rules self-healing.
	 *
	 * @return void
	 */
	public function maybe_flush_rewrite_rules() {
		if ( RSA_SA_VERSION === get_option( self::REWRITE_OPTION ) ) {
			return;
		}

		flush_rewrite_rules( false ); // Soft flush: no .htaccess write needed.
		update_option( self::REWRITE_OPTION, RSA_SA_VERSION, true );
	}

	/**
	 * Mark our meta keys as protected.
	 *
	 * @param bool   $is_protected Whether the key is protected.
	 * @param string $meta_key     Meta key.
	 * @return bool
	 */
	public function protect_meta( $is_protected, $meta_key ) {
		if ( in_array( $meta_key, array( self::META_BASE_PRICE, self::META_DELIVERY_DAYS ), true ) ) {
			return true;
		}
		return $is_protected;
	}

	/**
	 * Sanitize a price: non-negative float rounded to 2 decimals.
	 *
	 * @param mixed $value Raw value.
	 * @return float
	 */
	public static function sanitize_price( $value ) {
		$value = is_numeric( $value ) ? (float) $value : 0.0;
		return round( max( 0, $value ), 2 );
	}

	/**
	 * Add the "Service details" meta box. Hooked to `add_meta_boxes_{post_type}`.
	 *
	 * @return void
	 */
	public function add_meta_box() {
		add_meta_box(
			'rsa-sa-service-details',
			__( 'Service details', 'rsa-service-addons' ),
			array( $this, 'render_meta_box' ),
			self::SLUG,
			'side',
			'high'
		);
	}

	/**
	 * Meta box markup.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		$price = get_post_meta( $post->ID, self::META_BASE_PRICE, true );
		$days  = get_post_meta( $post->ID, self::META_DELIVERY_DAYS, true );

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		?>
		<p>
			<label for="rsa-sa-base-price"><strong><?php esc_html_e( 'Base price', 'rsa-service-addons' ); ?></strong></label><br />
			<input type="number" id="rsa-sa-base-price" name="<?php echo esc_attr( self::META_BASE_PRICE ); ?>"
				value="<?php echo esc_attr( $price ); ?>" min="0" step="0.01" class="widefat" inputmode="decimal" />
		</p>
		<p>
			<label for="rsa-sa-delivery-days"><strong><?php esc_html_e( 'Delivery time (days)', 'rsa-service-addons' ); ?></strong></label><br />
			<input type="number" id="rsa-sa-delivery-days" name="<?php echo esc_attr( self::META_DELIVERY_DAYS ); ?>"
				value="<?php echo esc_attr( $days ); ?>" min="0" step="1" class="widefat" inputmode="numeric" />
		</p>
		<?php
	}

	/**
	 * Persist meta box values. Hooked to `save_post_{post_type}`.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save_meta_box( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return; // Not our form (REST, quick edit, programmatic insert...).
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) || self::SLUG !== $post->post_type ) {
			return;
		}

		if ( isset( $_POST[ self::META_BASE_PRICE ] ) ) {
			$price = self::sanitize_price( sanitize_text_field( wp_unslash( $_POST[ self::META_BASE_PRICE ] ) ) );
			update_post_meta( $post_id, self::META_BASE_PRICE, $price );
		}

		if ( isset( $_POST[ self::META_DELIVERY_DAYS ] ) ) {
			update_post_meta( $post_id, self::META_DELIVERY_DAYS, absint( wp_unslash( $_POST[ self::META_DELIVERY_DAYS ] ) ) );
		}
	}

	/**
	 * Add price/delivery columns to the admin list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function admin_columns( $columns ) {
		$date = isset( $columns['date'] ) ? $columns['date'] : null;
		unset( $columns['date'] );

		$columns['rsa_base_price']    = __( 'Base price', 'rsa-service-addons' );
		$columns['rsa_delivery_days'] = __( 'Delivery', 'rsa-service-addons' );

		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * Render custom admin column values.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function render_admin_column( $column, $post_id ) {
		if ( 'rsa_base_price' === $column ) {
			echo esc_html( Renderer::format_price( (float) get_post_meta( $post_id, self::META_BASE_PRICE, true ) ) );
		} elseif ( 'rsa_delivery_days' === $column ) {
			$days = absint( get_post_meta( $post_id, self::META_DELIVERY_DAYS, true ) );
			/* translators: %d: number of days. */
			echo esc_html( $days ? sprintf( _n( '%d day', '%d days', $days, 'rsa-service-addons' ), $days ) : '-' );
		}
	}

	/**
	 * CPT labels.
	 *
	 * @return array
	 */
	private function labels() {
		return array(
			'name'               => _x( 'Services', 'post type general name', 'rsa-service-addons' ),
			'singular_name'      => _x( 'Service', 'post type singular name', 'rsa-service-addons' ),
			'menu_name'          => _x( 'Services', 'admin menu', 'rsa-service-addons' ),
			'add_new_item'       => __( 'Add New Service', 'rsa-service-addons' ),
			'edit_item'          => __( 'Edit Service', 'rsa-service-addons' ),
			'new_item'           => __( 'New Service', 'rsa-service-addons' ),
			'view_item'          => __( 'View Service', 'rsa-service-addons' ),
			'all_items'          => __( 'All Services', 'rsa-service-addons' ),
			'search_items'       => __( 'Search Services', 'rsa-service-addons' ),
			'not_found'          => __( 'No services found.', 'rsa-service-addons' ),
			'not_found_in_trash' => __( 'No services found in Trash.', 'rsa-service-addons' ),
		);
	}
}
