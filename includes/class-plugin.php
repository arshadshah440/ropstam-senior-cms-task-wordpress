<?php
/**
 * Plugin bootstrap: wires every component to its WordPress hook.
 *
 * @package RSA\ServiceAddons
 */

namespace RSA\ServiceAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class (singleton so hooks are attached exactly once).
 */
final class Plugin {

	/**
	 * Shared instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get (and lazily create) the shared instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->register_hooks();
		}
		return self::$instance;
	}

	/**
	 * Attach components to hooks. Each component owns its own callbacks so
	 * this method stays a readable map of "what runs when".
	 *
	 * @return void
	 */
	private function register_hooks() {
		$post_type = new Post_Type();
		$assets    = new Assets();
		$renderer  = new Renderer( new Services_Query() );

		// Data model.
		add_action( 'init', array( $post_type, 'register' ) );
		add_action( 'init', array( $post_type, 'maybe_flush_rewrite_rules' ), 99 );
		add_action( 'add_meta_boxes_' . Post_Type::SLUG, array( $post_type, 'add_meta_box' ) );
		add_action( 'save_post_' . Post_Type::SLUG, array( $post_type, 'save_meta_box' ), 10, 2 );
		add_filter( 'manage_' . Post_Type::SLUG . '_posts_columns', array( $post_type, 'admin_columns' ) );
		add_action( 'manage_' . Post_Type::SLUG . '_posts_custom_column', array( $post_type, 'render_admin_column' ), 10, 2 );

		// Assets are only *registered* globally; they are enqueued on demand
		// when the block or shortcode actually renders.
		add_action( 'init', array( $assets, 'register' ), 5 );

		// Presentation layer.
		add_action( 'init', array( new Block( $renderer ), 'register' ) );
		add_action( 'init', array( new Shortcode( $renderer ), 'register' ) );
	}

	/**
	 * Activation: mark the rewrite rules as stale. They are rebuilt on the
	 * next normal request, once the CPT is registered on `init` (see
	 * Post_Type::maybe_flush_rewrite_rules()), instead of here, where other
	 * code may not have registered its rules yet.
	 *
	 * @return void
	 */
	public static function activate() {
		delete_option( Post_Type::REWRITE_OPTION );
	}

	/**
	 * Deactivation: remove our rewrite rules.
	 *
	 * @return void
	 */
	public static function deactivate() {
		unregister_post_type( Post_Type::SLUG );
		flush_rewrite_rules();
		delete_option( Post_Type::REWRITE_OPTION );
	}
}
