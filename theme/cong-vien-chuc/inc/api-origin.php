<?php
/**
 * Gọi API Laravel thẳng vào máy chủ gốc, không vòng qua CDN Hostinger (11/12/2026).
 *
 * WordPress và api.congvienchuc.com chạy trên CÙNG máy chủ, nhưng tên miền api trỏ về CDN (hcdn). Mỗi lượt xem trang
 * gọi API vài lần, tất cả đi ra từ 1 IP máy chủ -> khi bot dồn trang, CDN trả 429 cho chính máy chủ của mình
 * (đo 11/12: 34 lần 429 "hcdn" trong 1 đợt 30 trang) -> trang tin / vị trí hiện "Tạm thời chưa tải được" (503).
 *
 * Cách làm: cURL phân giải api.congvienchuc.com:443 về CVC_API_ORIGIN_IP (mặc định 127.0.0.1). Vẫn HTTPS đúng tên miền
 * (SNI + chứng chỉ hợp lệ), chỉ bỏ chặng CDN. Nếu sau này API chuyển sang máy chủ khác: đặt
 * define( 'CVC_API_ORIGIN_IP', '' ) trong wp-config.php để tắt, hoặc đặt IP máy chủ mới.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'http_api_curl',
	static function ( $handle, $args, $url ): void {
		$ip = defined( 'CVC_API_ORIGIN_IP' ) ? (string) CVC_API_ORIGIN_IP : '127.0.0.1';
		if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return;
		}
		$api  = wp_parse_url( cvc_api_base_url() );
		$host = strtolower( (string) ( $api['host'] ?? '' ) );
		$p    = wp_parse_url( (string) $url );
		if ( '' === $host || strtolower( (string) ( $p['host'] ?? '' ) ) !== $host || 'https' !== ( $p['scheme'] ?? '' ) ) {
			return;
		}
		$port = (int) ( $p['port'] ?? 443 );
		curl_setopt( $handle, CURLOPT_RESOLVE, array( $host . ':' . $port . ':' . $ip ) );
	},
	10,
	3
);
