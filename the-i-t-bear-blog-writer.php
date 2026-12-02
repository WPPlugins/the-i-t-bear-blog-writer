<?php
/**
 * Plugin Name: The I.T. Bear Blog Writer
 * Plugin URI: https://www.theitbear.nz/plugins-and-software/bear-blog-writer/
 * Description: Front-end write desk at /write-blog. Pick a template, write, and publish without using wp-admin.
 * Version: 1.0.14
 * Author: The I.T. Bear
 * Author URI: https://www.theitbear.nz/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: the-i-t-bear-blog-writer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/dual-load-boot.php';

/**
 * Cave wins. Soft-boot this WordPress.org copy if Cave (or any TIBBW) is already running.
 */
$tibbw_self = plugin_basename( __FILE__ );
$tibbw_block = defined( 'TIBBW_VERSION' )
	|| class_exists( 'TIBBW_Plugin', false )
	|| tibbw_dual_cave_is_active();

if ( $tibbw_block ) {
	tibbw_dual_deactivate( $tibbw_self );
	tibbw_dual_flag_notice( 'org_yielded_to_cave' );
	add_action( 'admin_notices', 'tibbw_dual_render_notice' );
	add_action(
		'admin_init',
		static function () use ( $tibbw_self ): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			tibbw_dual_deactivate( $tibbw_self );
		}
	);
	return;
}

define( 'TIBBW_VERSION', '1.0.14' );
define( 'TIBBW_PLUGIN_FILE', __FILE__ );
define( 'TIBBW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TIBBW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once TIBBW_PLUGIN_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'TIBBW_Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'TIBBW_Plugin', 'init' ) );
add_action( 'admin_notices', 'tibbw_dual_render_notice' );
