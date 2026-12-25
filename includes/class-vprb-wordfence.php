<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only look at Wordfence's "How does Wordfence get IPs?" setting.
 * Never writes to Wordfence. Every call is guarded because Wordfence internals are not a public API.
 */
class VPRB_Wordfence {

	/**
	 * Wordfence option value => label.
	 */
	public static function labels() {
		return array(
			'REMOTE_ADDR'           => __( "Use PHP's built in REMOTE_ADDR", 'visiprobe-real-visitor-ip-check' ),
			'HTTP_X_FORWARDED_FOR'  => __( 'Use the X-Forwarded-For HTTP header', 'visiprobe-real-visitor-ip-check' ),
			'HTTP_X_REAL_IP'        => __( 'Use the X-Real-IP HTTP header', 'visiprobe-real-visitor-ip-check' ),
			'HTTP_CF_CONNECTING_IP' => __( 'Use the Cloudflare "CF-Connecting-IP" HTTP header', 'visiprobe-real-visitor-ip-check' ),
		);
	}

	/**
	 * @return array{status:string,value:string}
	 *   status: not_installed | unreadable | unset | ok
	 */
	public static function read() {
		if ( ! class_exists( 'wfConfig' ) || ! method_exists( 'wfConfig', 'get' ) ) {
			return array( 'status' => 'not_installed', 'value' => '' );
		}
		try {
			$value = wfConfig::get( 'howGetIPs' );
		} catch ( \Throwable $e ) {
			return array( 'status' => 'unreadable', 'value' => '' );
		}
		if ( ! is_string( $value ) ) {
			return array( 'status' => 'unreadable', 'value' => '' );
		}
		$value = sanitize_text_field( $value );
		if ( '' === $value ) {
			return array( 'status' => 'unset', 'value' => '' );
		}
		return array( 'status' => 'ok', 'value' => $value );
	}

	/**
	 * Compare the Wordfence setting with the setting the verdict recommends.
	 *
	 * @param array  $wf       Result of read().
	 * @param string $expected Recommended Wordfence option value, or '' when none.
	 * @return array{status:string,message:string} status: match | mismatch | na
	 */
	public static function compare( array $wf, $expected ) {
		$labels = self::labels();

		if ( 'not_installed' === $wf['status'] ) {
			return array( 'status' => 'na', 'message' => __( 'Wordfence is not active on this site, so there is no setting to compare.', 'visiprobe-real-visitor-ip-check' ) );
		}
		if ( 'unreadable' === $wf['status'] ) {
			return array( 'status' => 'na', 'message' => __( "Could not read Wordfence's IP setting (a Wordfence update may have changed how it is stored). Check it under Wordfence > All Options > General Wordfence Options.", 'visiprobe-real-visitor-ip-check' ) );
		}
		if ( '' === $expected ) {
			return array( 'status' => 'na', 'message' => __( 'No setting can be recommended automatically for this result.', 'visiprobe-real-visitor-ip-check' ) );
		}
		if ( 'unset' === $wf['status'] ) {
			return array( 'status' => 'na', 'message' => __( 'Wordfence has no explicit IP setting stored (it is using its automatic default). Open Wordfence > All Options and choose the recommended value explicitly.', 'visiprobe-real-visitor-ip-check' ) );
		}

		$current_label = isset( $labels[ $wf['value'] ] ) ? $labels[ $wf['value'] ] : $wf['value'];
		if ( $wf['value'] === $expected ) {
			return array(
				'status'  => 'match',
				/* translators: %s: Wordfence option label. */
				'message' => sprintf( __( 'Wordfence is set to "%s", which matches the recommendation.', 'visiprobe-real-visitor-ip-check' ), $current_label ),
			);
		}
		return array(
			'status'  => 'mismatch',
			/* translators: 1: current Wordfence option label, 2: recommended option label. */
			'message' => sprintf( __( 'Wordfence is set to "%1$s" but the recommendation is "%2$s".', 'visiprobe-real-visitor-ip-check' ), $current_label, isset( $labels[ $expected ] ) ? $labels[ $expected ] : $expected ),
		);
	}
}
