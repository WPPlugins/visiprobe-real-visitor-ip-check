<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collects the IP-related server values of the current request.
 */
class VPRB_Headers {

	/**
	 * $_SERVER key => label shown to the user.
	 */
	public static function keys() {
		return array(
			'REMOTE_ADDR'           => 'REMOTE_ADDR',
			'HTTP_CF_CONNECTING_IP' => 'CF-Connecting-IP',
			'HTTP_TRUE_CLIENT_IP'   => 'True-Client-IP',
			'HTTP_X_FORWARDED_FOR'  => 'X-Forwarded-For',
			'HTTP_X_REAL_IP'        => 'X-Real-IP',
			'HTTP_FORWARDED'        => 'Forwarded',
			'HTTP_CF_RAY'           => 'CF-Ray',
		);
	}

	/**
	 * Read and sanitise the values. Missing values are returned as empty strings.
	 *
	 * @return array key => sanitised string.
	 */
	public static function collect() {
		$out = array();
		foreach ( array_keys( self::keys() ) as $key ) {
			$value = '';
			if ( isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) ) {
				$value = substr( sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ), 0, 500 );
			}
			$out[ $key ] = $value;
		}
		return $out;
	}

	/**
	 * First valid IP found inside a header value (handles lists, for="..." and ports).
	 *
	 * @return string IP or empty string.
	 */
	public static function first_ip( $value ) {
		$value = (string) $value;
		if ( '' === $value ) {
			return '';
		}
		$tokens = preg_split( '/[,;\s]+/', $value );
		foreach ( (array) $tokens as $token ) {
			$token = trim( $token );
			$token = preg_replace( '/^for=/i', '', $token );
			$token = trim( $token, "\"'" );
			if ( preg_match( '/^\[([^\]]+)\](?::\d+)?$/', $token, $m ) ) {
				$token = $m[1];
			} elseif ( preg_match( '/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $token, $m ) ) {
				$token = $m[1];
			}
			$ip = VPRB_CIDR::normalise( $token );
			if ( '' !== $ip ) {
				return $ip;
			}
		}
		return '';
	}
}
