<?php
/**
 * Script/style registration. Everything is registered once on `init` and
 * only enqueued (via wp_enqueue_script / wp_enqueue_style) where it is used.
 *
 * @package RSA\ServiceAddons
 */

namespace RSA\ServiceAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Asset handles and registration.
 */
class Assets {

	const HANDLE_VIEW   = 'rsa-sa-calculator';
	const HANDLE_EDITOR = 'rsa-sa-services-editor';
	const HANDLE_STYLE  = 'rsa-sa-services';

	/**
	 * Register scripts and styles. Hooked to `init` (priority 5, before the
	 * block is registered so block.json can reference the handles).
	 *
	 * @return void
	 */
	public function register() {
		// Front-end calculator: vanilla JS. wp-i18n is required for
		// translatable/pluralised "N days" strings.
		wp_register_script(
			self::HANDLE_VIEW,
			RSA_SA_URL . 'assets/js/calculator.js',
			array( 'wp-i18n' ),
			self::version( 'assets/js/calculator.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_set_script_translations( self::HANDLE_VIEW, 'rsa-service-addons', RSA_SA_DIR . 'languages' );

		// Block editor UI: written against the global `wp` packages so no
		// build step is required; every package used is declared below.
		wp_register_script(
			self::HANDLE_EDITOR,
			RSA_SA_URL . 'assets/js/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			self::version( 'assets/js/editor.js' ),
			array( 'in_footer' => true )
		);
		wp_set_script_translations( self::HANDLE_EDITOR, 'rsa-service-addons', RSA_SA_DIR . 'languages' );

		wp_register_style(
			self::HANDLE_STYLE,
			RSA_SA_URL . 'assets/css/services.css',
			array(),
			self::version( 'assets/css/services.css' )
		);
	}

	/**
	 * Enqueue the front-end assets. Called from the renderer, so pages that
	 * do not contain the block/shortcode never load them.
	 *
	 * @return void
	 */
	public static function enqueue_frontend() {
		wp_enqueue_style( self::HANDLE_STYLE );

		if ( ! is_admin() ) {
			wp_enqueue_script( self::HANDLE_VIEW );
		}
	}

	/**
	 * Cache-busting version: file mtime in development, plugin version otherwise.
	 *
	 * @param string $relative_path Path relative to the plugin root.
	 * @return string
	 */
	private static function version( $relative_path ) {
		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			$mtime = filemtime( RSA_SA_DIR . $relative_path );
			return $mtime ? (string) $mtime : RSA_SA_VERSION;
		}
		return RSA_SA_VERSION;
	}
}
