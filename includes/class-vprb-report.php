<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the copy-and-paste support report.
 */
class VPRB_Report {

	public static function mask_ip( $ip ) {
		$ip = VPRB_CIDR::normalise( $ip );
		if ( '' === $ip ) {
			return '';
		}
		if ( false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$parts = explode( '.', $ip );
			return $parts[0] . '.' . $parts[1] . '.x.x';
		}
		$hex = bin2hex( inet_pton( $ip ) );
		return dechex( hexdec( substr( $hex, 0, 4 ) ) ) . ':' . dechex( hexdec( substr( $hex, 4, 4 ) ) ) . '::x';
	}

	/**
	 * Mask every IP inside a header value, including ones followed by a port.
	 */
	public static function mask_text( $text ) {
		// IPv6 (also IPv4-mapped) first, then any remaining dotted IPv4.
		$patterns = array(
			'/(?<![0-9A-Za-z])(?:[0-9a-fA-F]{0,4}:){2,7}(?:(?:\d{1,3}\.){3}\d{1,3}|[0-9a-fA-F]{0,4})/',
			'/(?<!\d)(?:\d{1,3}\.){3}\d{1,3}(?!\d)/',
		);
		return preg_replace_callback(
			$patterns,
			function ( $m ) {
				return '' !== VPRB_CIDR::normalise( $m[0] ) ? VPRB_Report::mask_ip( $m[0] ) : $m[0];
			},
			(string) $text
		);
	}

	/**
	 * @param array $headers Collected headers.
	 * @param array $verdict Verdict result.
	 * @param array $compare Wordfence comparison.
	 * @param bool  $mask    Mask IPs.
	 * @return string Plain text.
	 */
	public static function build( array $headers, array $verdict, array $compare, $mask ) {
		global $wp_version;
		$lines   = array();
		$lines[] = 'Visiprobe ' . VPRB_VERSION . ' report';
		$lines[] = 'WordPress ' . $wp_version . ' / PHP ' . PHP_VERSION . ( is_multisite() ? ' / multisite' : '' );
		$lines[] = '';
		foreach ( VPRB_Headers::keys() as $key => $label ) {
			$value = isset( $headers[ $key ] ) ? $headers[ $key ] : '';
			if ( $mask ) {
				$value = self::mask_text( $value );
			}
			$lines[] = $label . ': ' . ( '' === $value ? '(not set)' : $value );
		}
		$lines[] = '';
		$lines[] = 'Verdict: ' . $verdict['state'] . ' - ' . $verdict['title'];
		$lines[] = 'REMOTE_ADDR inside bundled Cloudflare ranges (' . VPRB_Ranges::SNAPSHOT_DATE . ' snapshot): ' . ( $verdict['remote_is_cf'] ? 'yes' : 'no' );
		$lines[] = 'Wordfence comparison: ' . $compare['status'] . ' - ' . $compare['message'];
		return implode( "\n", $lines );
	}
}
