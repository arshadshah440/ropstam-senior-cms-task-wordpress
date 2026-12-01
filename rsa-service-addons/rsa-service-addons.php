<?php
/**
 * Plugin Name:       Service Add-ons Calculator
 * Description:       Registers a "Services" post type and a dynamic block / shortcode that lists the three most recently updated services with a live add-on price calculator.
 * Version:           1.1.2
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Arshad Shah
 * Author URI:        https://arshadwebstudio.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rsa-service-addons
 *
 * @package RSA\ServiceAddons
 */

defined( 'ABSPATH' ) || exit;

define( 'RSA_SA_VERSION', '1.1.2' );
define( 'RSA_SA_FILE', __FILE__ );
define( 'RSA_SA_DIR', plugin_dir_path( __FILE__ ) );
define( 'RSA_SA_URL', plugin_dir_url( __FILE__ ) );

require_once RSA_SA_DIR . 'includes/class-post-type.php';
require_once RSA_SA_DIR . 'includes/class-services-query.php';
require_once RSA_SA_DIR . 'includes/class-renderer.php';
require_once RSA_SA_DIR . 'includes/class-assets.php';
require_once RSA_SA_DIR . 'includes/class-block.php';
require_once RSA_SA_DIR . 'includes/class-shortcode.php';
require_once RSA_SA_DIR . 'includes/class-plugin.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once RSA_SA_DIR . 'includes/class-cli.php';
}

register_activation_hook( __FILE__, array( 'RSA\\ServiceAddons\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'RSA\\ServiceAddons\\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'RSA\\ServiceAddons\\Plugin', 'instance' ) );
