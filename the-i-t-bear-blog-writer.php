<?php
/**
 * Plugin Name: The I.T. Bear Blog Writer
 * Plugin URI: https://www.theitbear.nz/plugins-and-software/bear-blog-writer/
 * Description: Front-end write desk at /write-blog. Pick a template, write, and publish without using wp-admin.
 * Version: 1.0.11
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

define( 'TIBBW_VERSION', '1.0.11' );
define( 'TIBBW_PLUGIN_FILE', __FILE__ );
define( 'TIBBW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TIBBW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once TIBBW_PLUGIN_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'TIBBW_Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'TIBBW_Plugin', 'init' ) );
