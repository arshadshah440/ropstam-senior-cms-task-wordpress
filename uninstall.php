<?php
/**
 * Uninstall handler.
 *
 * Content (services and their meta) is intentionally preserved: deleting a
 * plugin should not silently destroy editorial data. Remove it explicitly
 * with `wp post delete $(wp post list --post_type=rsa_service --format=ids) --force`
 * if required.
 *
 * @package RSA\ServiceAddons
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
