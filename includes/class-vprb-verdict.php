<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Works out what the current request tells us about the proxy set-up.
 *
 * States:
 *  A direct connection, no proxy headers.
 *  B proxy headers present and REMOTE_ADDR is already the real visitor IP (host restores the IP).
 *  C REMOTE_ADDR is a Cloudflare edge IP: the real IP is only in headers (real misconfiguration if the setting is REMOTE_ADDR).
 *  D inconclusive (private/odd REMOTE_ADDR, or another proxy in the chain).
 */
class VPRB_Verdict {

	/**
	 * @param array $headers Result of VPRB_Headers::collect().
	 * @return array
	 */
	public static function evaluate( array $headers ) {
		$remote = VPRB_CIDR::normalise( isset( $headers['REMOTE_ADDR'] ) ? $headers['REMOTE_ADDR'] : '' );
		$cf_ip  = VPRB_Headers::first_ip( isset( $headers['HTTP_CF_CONNECTING_IP'] ) ? $headers['HTTP_CF_CONNECTING_IP'] : '' );

		$proxy_keys    = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_TRUE_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_FORWARDED', 'HTTP_CF_RAY' );
		$proxy_present = false;
		foreach ( $proxy_keys as $key ) {
			if ( ! empty( $headers[ $key ] ) ) {
				$proxy_present = true;
				break;
			}
		}
		$cloudflare_seen = ! empty( $headers['HTTP_CF_RAY'] ) || '' !== $cf_ip;
		$remote_is_cf    = '' !== $remote && VPRB_CIDR::in_ranges( $remote, VPRB_Ranges::cloudflare() );
		$remote_private  = '' !== $remote && VPRB_CIDR::is_private_or_reserved( $remote );

		$result = array(
			'state'           => 'D',
			'expected'        => '',
			'title'           => '',
			'summary'         => '',
			'origin_note'     => false,
			'cloudflare_seen' => $cloudflare_seen,
			'remote'          => $remote,
			'remote_is_cf'    => $remote_is_cf,
		);

		if ( '' === $remote ) {
			$result['title']   = __( 'Inconclusive: REMOTE_ADDR is missing or not a valid IP', 'visiprobe-real-visitor-ip-check' );
			$result['summary'] = __( 'PHP did not give this request a usable REMOTE_ADDR, so nothing can be recommended. Ask your host how the real visitor IP is passed to PHP.', 'visiprobe-real-visitor-ip-check' );
			return $result;
		}

		if ( $remote_is_cf ) {
			$result['state']       = 'C';
			$result['expected']    = 'HTTP_CF_CONNECTING_IP';
			$result['origin_note'] = true;
			$result['title']       = __( 'Real misconfiguration risk: REMOTE_ADDR is a Cloudflare IP', 'visiprobe-real-visitor-ip-check' );
			$result['summary']     = __( 'PHP sees Cloudflare, not your visitor, so every visitor would look like the same few Cloudflare addresses. Set "How does Wordfence get IPs" to the Cloudflare CF-Connecting-IP header, or ask your host to restore the real visitor IP at server level. Warnings about this setting are NOT false alarms on this site.', 'visiprobe-real-visitor-ip-check' );
			return $result;
		}

		/**
		 * Ranges of non-Cloudflare proxies that sit in front of PHP (none by default).
		 *
		 * @param string[] $ranges CIDR strings.
		 */
		$custom = (array) apply_filters( 'vprb_custom_proxy_ranges', array() );

		if ( VPRB_CIDR::in_ranges( $remote, $custom ) ) {
			$result['state']       = 'C';
			$result['origin_note'] = true;
			$result['title']       = __( 'Real misconfiguration risk: REMOTE_ADDR is one of your proxy addresses', 'visiprobe-real-visitor-ip-check' );
			$result['summary']     = __( 'PHP sees your CDN or proxy, not your visitor. Ask your provider which header carries the visitor IP and select it in your security plugin, or ask your host to restore the real visitor IP at server level.', 'visiprobe-real-visitor-ip-check' );
			return $result;
		}

		if ( ! $proxy_present ) {
			$result['state']    = 'A';
			$result['expected'] = 'REMOTE_ADDR';
			$result['title']    = __( 'Direct connection: no proxy or CDN headers seen', 'visiprobe-real-visitor-ip-check' );
			$result['summary']  = __( 'This request reached PHP without any proxy headers, so REMOTE_ADDR is the visitor IP. Keep "Use PHP\'s built in REMOTE_ADDR". If you expect to be behind a CDN, this request may have bypassed it (for example a direct-to-origin or cached-bypass request).', 'visiprobe-real-visitor-ip-check' );
			return $result;
		}

		if ( $remote_private ) {
			$result['title']   = __( 'Inconclusive: REMOTE_ADDR is a private or reserved address', 'visiprobe-real-visitor-ip-check' );
			$result['summary'] = __( 'A load balancer or reverse proxy of your own sits in front of PHP and REMOTE_ADDR is that internal address. The right setting depends on which proxy headers your infrastructure sets and trusts. Ask your host which header carries the visitor IP.', 'visiprobe-real-visitor-ip-check' );
			return $result;
		}

		if ( '' !== $cf_ip && ! VPRB_CIDR::same( $cf_ip, $remote ) ) {
			$result['title']   = __( 'Inconclusive: REMOTE_ADDR is public but differs from CF-Connecting-IP', 'visiprobe-real-visitor-ip-check' );
			$result['summary'] = __( 'REMOTE_ADDR is not in the bundled Cloudflare ranges, yet it differs from CF-Connecting-IP. That usually means another proxy or a newer Cloudflare range sits between Cloudflare and PHP. Check the bundled ranges date below and ask your host how the visitor IP is restored.', 'visiprobe-real-visitor-ip-check' );
			return $result;
		}

		// Without CF-Connecting-IP, every client IP header present must agree with REMOTE_ADDR.
		if ( '' === $cf_ip && ! self::headers_confirm( $headers, $remote ) ) {
			$result['title']   = __( 'Inconclusive: proxy headers do not confirm that REMOTE_ADDR is the visitor IP', 'visiprobe-real-visitor-ip-check' );
			$result['summary'] = __( 'Proxy headers are present, but they do not all match REMOTE_ADDR. PHP may be seeing a CDN or proxy address. Compare REMOTE_ADDR with your own public IP, then ask your host which header carries the visitor IP.', 'visiprobe-real-visitor-ip-check' );
			return $result;
		}

		$result['state']       = 'B';
		$result['expected']    = 'REMOTE_ADDR';
		$result['origin_note'] = true;
		$result['title']       = __( 'Looks fine: proxy headers present and REMOTE_ADDR is already the real visitor IP', 'visiprobe-real-visitor-ip-check' );
		$result['summary']     = __( 'Your host appears to restore the real visitor IP before PHP runs. Keeping "Use PHP\'s built in REMOTE_ADDR" is the safer choice, because a request sent straight to your origin can fake a header but not REMOTE_ADDR. A security-plugin notice recommending a header instead is likely a false positive here, provided your origin only accepts traffic from your CDN.', 'visiprobe-real-visitor-ip-check' );
		return $result;
	}

	/**
	 * True when at least one client IP header is usable and none contradicts REMOTE_ADDR.
	 */
	private static function headers_confirm( array $headers, $remote ) {
		$found = false;
		foreach ( array( 'HTTP_TRUE_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_FORWARDED' ) as $key ) {
			$ip = VPRB_Headers::first_ip( isset( $headers[ $key ] ) ? $headers[ $key ] : '' );
			if ( '' === $ip ) {
				continue;
			}
			if ( ! VPRB_CIDR::same( $ip, $remote ) ) {
				return false;
			}
			$found = true;
		}
		return $found;
	}
}
