<?php
/**
 * Xóa cache trang của LiteSpeed (28/12/2026).
 *
 * Plugin LiteSpeed Cache đang tắt (xem inc/guest-cache.php) nên do_action('litespeed_purge_all') khi deploy không làm gì:
 * trang chủ (cache bằng quy tắc .htaccess) trả bản cũ nhiều ngày sau deploy (VD trial.js cũ -> làm thử chưa vuốt được).
 * Cách xóa: LiteSpeed xóa cache khi một phản hồi PHP có header "X-LiteSpeed-Purge: *". Máy chủ (deploy / lệnh cache-xoa)
 * gọi cvc_cache_purge_url() rồi tự mở đường dẫn đó; đường dẫn có mã HMAC theo giờ (wp_salt) nên người ngoài không gọi được.
 */

defined( 'ABSPATH' ) || exit;

function cvc_cache_purge_token( int $offset = 0 ): string {
	return substr( hash_hmac( 'sha256', 'cvc-purge|' . gmdate( 'YmdH', time() - $offset * 3600 ), wp_salt( 'auth' ) ), 0, 32 );
}

function cvc_cache_purge_url(): string {
	return add_query_arg( 'cvc_purge', cvc_cache_purge_token(), home_url( '/' ) );
}

add_action(
	'init',
	static function (): void {
		if ( ! isset( $_GET['cvc_purge'] ) ) {
			return;
		}
		$t = (string) wp_unslash( $_GET['cvc_purge'] );
		if ( ! hash_equals( cvc_cache_purge_token(), $t ) && ! hash_equals( cvc_cache_purge_token( 1 ), $t ) ) {
			return; // mã sai: trang bình thường (không báo gì)
		}
		nocache_headers();
		header( 'X-LiteSpeed-Purge: *' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo 'purged';
		exit;
	},
	0
);
