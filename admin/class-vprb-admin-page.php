<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VPRB_Admin_Page {

	const SLUG = 'vprb-diagnostics';

	private static $hook = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'network_admin_menu', array( __CLASS__, 'register_network_menu' ) );
		add_action( 'admin_post_vprb_save_settings', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Capability needed to change the settings. Settings are stored network-wide
	 * (site options), so on multisite only network admins may change them.
	 */
	public static function settings_cap() {
		return is_multisite() ? 'manage_network_options' : 'manage_options';
	}

	/**
	 * Default settings. IPs are masked in the copied report by default because the report is
	 * meant to be pasted into public support forums.
	 */
	public static function defaults() {
		return array( 'mask_report' => 1 );
	}

	public static function get_settings() {
		$defaults = self::defaults();
		$saved    = get_site_option( 'vprb_settings', null );
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		return array(
			'mask_report' => array_key_exists( 'mask_report', $saved ) ? ( ! empty( $saved['mask_report'] ) ? 1 : 0 ) : $defaults['mask_report'],
		);
	}

	/**
	 * URL of this plugin's page (diagnostics or settings tab), for the current admin context.
	 *
	 * @param string $tab diagnostics|settings.
	 */
	public static function page_url( $tab = 'diagnostics' ) {
		$base = is_network_admin() ? network_admin_url( 'settings.php' ) : admin_url( 'tools.php' );
		$args = array( 'page' => self::SLUG );
		if ( 'settings' === $tab ) {
			$args['tab'] = 'settings';
		}
		return add_query_arg( $args, $base );
	}

	/**
	 * Current tab, allow-listed.
	 */
	public static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'diagnostics'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return in_array( $tab, array( 'diagnostics', 'settings' ), true ) ? $tab : 'diagnostics';
	}

	public static function register_menu() {
		self::$hook = (string) add_management_page(
			__( 'Visiprobe', 'visiprobe-real-visitor-ip-check' ),
			__( 'Visiprobe', 'visiprobe-real-visitor-ip-check' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
		if ( '' !== self::$hook ) {
			add_action( 'load-' . self::$hook, array( __CLASS__, 'add_help' ) );
		}
	}

	public static function register_network_menu() {
		self::$hook = (string) add_submenu_page(
			'settings.php',
			__( 'Visiprobe', 'visiprobe-real-visitor-ip-check' ),
			__( 'Visiprobe', 'visiprobe-real-visitor-ip-check' ),
			'manage_network_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
		if ( '' !== self::$hook ) {
			add_action( 'load-' . self::$hook, array( __CLASS__, 'add_help' ) );
		}
	}

	/**
	 * Contextual "Help" tabs on the plugin page.
	 */
	public static function add_help() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$verdicts  = '<p>' . esc_html__( 'The coloured badge summarises what this request tells us about your proxy or CDN set-up:', 'visiprobe-real-visitor-ip-check' ) . '</p><ul>';
		$verdicts .= '<li><strong>A</strong> &mdash; ' . esc_html__( 'Direct connection. No proxy headers were seen and REMOTE_ADDR is the visitor IP.', 'visiprobe-real-visitor-ip-check' ) . '</li>';
		$verdicts .= '<li><strong>B</strong> &mdash; ' . esc_html__( 'Proxy headers are present and REMOTE_ADDR is already the real visitor IP (your host restores it). A security-plugin warning asking for a header instead is likely a false alarm.', 'visiprobe-real-visitor-ip-check' ) . '</li>';
		$verdicts .= '<li><strong>C</strong> &mdash; ' . esc_html__( 'REMOTE_ADDR is a Cloudflare (or custom proxy) address, so PHP does not see your visitors. This is a real problem to fix.', 'visiprobe-real-visitor-ip-check' ) . '</li>';
		$verdicts .= '<li><strong>D</strong> &mdash; ' . esc_html__( 'Inconclusive. The headers do not confirm REMOTE_ADDR, another proxy sits in the chain, or REMOTE_ADDR is a private address; ask your host which header carries the visitor IP.', 'visiprobe-real-visitor-ip-check' ) . '</li>';
		$verdicts .= '</ul>';

		$screen->add_help_tab(
			array(
				'id'      => 'vprb-verdicts',
				'title'   => __( 'Reading the verdict', 'visiprobe-real-visitor-ip-check' ),
				'content' => $verdicts,
			)
		);

		$settings = '<p>' . esc_html__( 'The report on the Diagnostics tab is meant for support forums. By default the last two parts of every IP address are hidden in it. Turn this off in Settings if a support person needs the full addresses.', 'visiprobe-real-visitor-ip-check' ) . '</p>'
			. '<p>' . esc_html__( 'This plugin only reads what the server and Wordfence report. It never changes Wordfence and makes no outside requests.', 'visiprobe-real-visitor-ip-check' ) . '</p>';

		$screen->add_help_tab(
			array(
				'id'      => 'vprb-settings-help',
				'title'   => __( 'Settings and privacy', 'visiprobe-real-visitor-ip-check' ),
				'content' => $settings,
			)
		);
	}

	public static function enqueue( $hook_suffix ) {
		if ( '' === self::$hook || $hook_suffix !== self::$hook ) {
			return;
		}
		wp_enqueue_style( 'vprb-admin', VPRB_URL . 'assets/admin.css', array(), VPRB_VERSION );
		wp_enqueue_script( 'vprb-admin', VPRB_URL . 'assets/admin.js', array(), VPRB_VERSION, true );
		wp_localize_script(
			'vprb-admin',
			'vprbL10n',
			array(
				'copied' => __( 'Copied!', 'visiprobe-real-visitor-ip-check' ),
				'failed' => __( 'Copy failed. Select the text and copy it manually.', 'visiprobe-real-visitor-ip-check' ),
			)
		);
	}

	public static function handle_save() {
		if ( ! current_user_can( self::settings_cap() ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'visiprobe-real-visitor-ip-check' ), 403 );
		}
		check_admin_referer( 'vprb_save_settings', 'vprb_nonce' );

		if ( isset( $_POST['vprb_reset'] ) ) {
			delete_site_option( 'vprb_settings' );
			$flag = 'reset';
		} else {
			update_site_option( 'vprb_settings', array( 'mask_report' => isset( $_POST['mask_report'] ) ? 1 : 0 ) );
			$flag = '1';
		}

		$back = wp_get_referer();
		if ( ! $back ) {
			$back = admin_url( 'tools.php?page=' . self::SLUG . '&tab=settings' );
		}
		wp_safe_redirect( add_query_arg( 'vprb_saved', $flag, remove_query_arg( 'vprb_saved', $back ) ) );
		exit;
	}

	public static function render() {
		$cap = is_network_admin() ? 'manage_network_options' : 'manage_options';
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'visiprobe-real-visitor-ip-check' ), 403 );
		}

		$tab      = self::current_tab();
		$settings = self::get_settings();
		$headers  = VPRB_Headers::collect();
		$verdict  = VPRB_Verdict::evaluate( $headers );
		$wf       = VPRB_Wordfence::read();
		$compare  = VPRB_Wordfence::compare( $wf, $verdict['expected'] );
		$labels   = VPRB_Wordfence::labels();
		$report   = VPRB_Report::build( $headers, $verdict, $compare, (bool) $settings['mask_report'] );
		$can_save = current_user_can( self::settings_cap() );
		$has_wf   = 'not_installed' !== $wf['status'];
		$saved    = isset( $_GET['vprb_saved'] ) ? sanitize_key( wp_unslash( $_GET['vprb_saved'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		include VPRB_DIR . 'admin/views/diagnostics.php';
	}
}
