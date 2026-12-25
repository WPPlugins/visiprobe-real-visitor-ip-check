<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small IPv4/IPv6 CIDR helper.
 */
class VPRB_CIDR {

	/**
	 * Convert IPv4-mapped IPv6 (::ffff:1.2.3.4) to plain IPv4 and validate.
	 *
	 * @param string $ip Raw IP.
	 * @return string Normalised IP, or empty string when invalid.
	 */
	public static function normalise( $ip ) {
		$ip = trim( (string) $ip );
		if ( '' === $ip || false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}
		if ( 0 === stripos( $ip, '::ffff:' ) ) {
			$v4 = substr( $ip, 7 );
			if ( false !== filter_var( $v4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
				return $v4;
			}
		}
		return $ip;
	}

	/**
	 * Are two valid IPs the same address, however they are written?
	 */
	public static function same( $a, $b ) {
		$a = self::normalise( $a );
		$b = self::normalise( $b );
		return '' !== $a && '' !== $b && inet_pton( $a ) === inet_pton( $b );
	}

	/**
	 * Is $ip inside $cidr?
	 */
	public static function match( $ip, $cidr ) {
		if ( false === strpos( $cidr, '/' ) ) {
			return false;
		}
		list( $subnet, $bits ) = explode( '/', $cidr, 2 );
		if ( false === filter_var( $ip, FILTER_VALIDATE_IP ) || false === filter_var( $subnet, FILTER_VALIDATE_IP ) ) {
			return false;
		}
		$ip_bin     = inet_pton( $ip );
		$subnet_bin = inet_pton( $subnet );
		if ( false === $ip_bin || false === $subnet_bin || strlen( $ip_bin ) !== strlen( $subnet_bin ) ) {
			return false;
		}
		$bits = (int) $bits;
		if ( $bits < 0 || $bits > strlen( $ip_bin ) * 8 ) {
			return false;
		}
		$bytes = intdiv( $bits, 8 );
		$rem   = $bits % 8;
		if ( $bytes > 0 && substr( $ip_bin, 0, $bytes ) !== substr( $subnet_bin, 0, $bytes ) ) {
			return false;
		}
		if ( 0 === $rem ) {
			return true;
		}
		$mask = ( 0xFF << ( 8 - $rem ) ) & 0xFF;
		return ( ord( $ip_bin[ $bytes ] ) & $mask ) === ( ord( $subnet_bin[ $bytes ] ) & $mask );
	}

	/**
	 * Is $ip inside any of the ranges?
	 */
	public static function in_ranges( $ip, array $ranges ) {
		$ip = self::normalise( $ip );
		if ( '' === $ip ) {
			return false;
		}
		foreach ( $ranges as $cidr ) {
			if ( self::match( $ip, $cidr ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Is the IP private or reserved (not a public internet address)?
	 */
	public static function is_private_or_reserved( $ip ) {
		$ip = self::normalise( $ip );
		if ( '' === $ip ) {
			return false;
		}
		return false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}
}
