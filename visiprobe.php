<?php
/**
 * Plugin Name:       Visiprobe – Real Visitor IP Check
 * Description:       Shows what REMOTE_ADDR and every proxy/CDN header say, works out which "how to get IPs" setting is right, and tells you whether a security-plugin IP warning is real or a false alarm.
 * Version:           1.2.2
 * Author:            Fahad Mahmood
 * Author URI:        https://profiles.wordpress.org/fahadmahmood/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Text Domain:       visiprobe-real-visitor-ip-check
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VPRB_VERSION', '1.2.2' );
define( 'VPRB_FILE', __FILE__ );
define( 'VPRB_DIR', plugin_dir_path( __FILE__ ) );
define( 'VPRB_URL', plugin_dir_url( __FILE__ ) );

require_once VPRB_DIR . 'includes/class-vprb-cidr.php';
require_once VPRB_DIR . 'includes/class-vprb-ranges.php';
require_once VPRB_DIR . 'includes/class-vprb-headers.php';
require_once VPRB_DIR . 'includes/class-vprb-wordfence.php';
require_once VPRB_DIR . 'includes/class-vprb-verdict.php';
require_once VPRB_DIR . 'includes/class-vprb-report.php';
require_once VPRB_DIR . 'admin/class-vprb-admin-page.php';

/**
 * Boot the plugin. The pro/ folder is optional: the free plugin runs without it.
 */
function vprb_boot() {
	if ( is_admin() ) {
		VPRB_Admin_Page::init();
	}

	$pro_loader = VPRB_DIR . 'pro/pro-loader.php';
	if ( file_exists( $pro_loader ) ) {
		require_once $pro_loader;
	}
}
add_action( 'plugins_loaded', 'vprb_boot' );

/**
 * Settings link on the Plugins screen.
 */
function vprb_action_links( $links ) {
	$diagnose = '<a href="' . esc_url( VPRB_Admin_Page::page_url( 'diagnostics' ) ) . '">' . esc_html__( 'Diagnose', 'visiprobe-real-visitor-ip-check' ) . '</a>';
	$settings = '<a href="' . esc_url( VPRB_Admin_Page::page_url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'visiprobe-real-visitor-ip-check' ) . '</a>';
	array_unshift( $links, $settings );
	array_unshift( $links, $diagnose );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'vprb_action_links' );
add_filter( 'network_admin_plugin_action_links_' . plugin_basename( __FILE__ ), 'vprb_action_links' );
