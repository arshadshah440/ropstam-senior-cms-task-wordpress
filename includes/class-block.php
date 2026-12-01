<?php
/**
 * Dynamic block registration (server-side rendered from block.json).
 *
 * @package RSA\ServiceAddons
 */

namespace RSA\ServiceAddons;

defined( 'ABSPATH' ) || exit;

/**
 * `rsa/services-calculator` block.
 */
class Block {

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
	 * Register the block from its metadata. Hooked to `init`.
	 *
	 * @return void
	 */
	public function register() {
		register_block_type(
			RSA_SA_DIR . 'blocks/services-calculator',
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);

		// Give the editor the PHP-side (translated) defaults so the add-on
		// list shown in the inspector matches what the front end renders.
		wp_add_inline_script(
			Assets::HANDLE_EDITOR,
			'window.rsaServiceAddons = ' . wp_json_encode(
				array(
					'defaultAddons' => Renderer::sanitize_addons( Renderer::default_addons() ),
					'postTypeUrl'   => admin_url( 'edit.php?post_type=' . Post_Type::SLUG ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Render callback.
	 *
	 * @param array $attributes Block attributes (validated against block.json).
	 * @return string
	 */
	public function render( $attributes ) {
		$attributes['wrapperAttrs'] = get_block_wrapper_attributes( array( 'class' => 'rsa-services' ) );
		return $this->renderer->render( $attributes );
	}
}
