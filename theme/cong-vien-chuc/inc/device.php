<?php
/**
 * 24/12/2026 - Thiết bị đăng nhập (kế hoạch claude/ke-hoach-goi-on-thi-va-chong-dung-chung.md).
 * - Cookie cvc_did: chuỗi ngẫu nhiên (không phải dấu vân tay trình duyệt), chỉ đặt khi đã đăng nhập hoặc đang gửi form đăng nhập/đăng ký
 *   (không đặt cookie cho khách trên trang có cache). CVC_Api_Client gửi kèm X-CVC-Device (chỉ khi có khóa proxy).
 * - Ping: tối đa 10 phút/lần khi người dùng đang dùng site -> backend cập nhật "lần dùng cuối" của thiết bị (gửi sau khi trả trang).
 * - Đăng xuất 1 thiết bị từ trang Bảo mật & đăng nhập (admin-post cvc_device_logout).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_DEVICE_COOKIE = 'cvc_did';

function cvc_device_id(): string {
	$v = isset( $_COOKIE[ CVC_DEVICE_COOKIE ] ) ? (string) $_COOKIE[ CVC_DEVICE_COOKIE ] : '';

	return preg_match( '/^[a-f0-9]{32}$/', $v ) ? $v : '';
}

add_action(
	'init',
	static function (): void {
		if ( wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$token  = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( (string) $_REQUEST['action'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$auth   = in_array( $action, array( 'cvc_login', 'cvc_google', 'cvc_register' ), true );
		if ( null === $token && ! $auth ) {
			return;
		}
		$opts = static fn ( int $ttl ): array => array( 'expires' => time() + $ttl, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' );
		if ( '' === cvc_device_id() && ! headers_sent() ) {
			$id = bin2hex( random_bytes( 16 ) );
			setcookie( CVC_DEVICE_COOKIE, $id, $opts( 400 * DAY_IN_SECONDS ) );
			$_COOKIE[ CVC_DEVICE_COOKIE ] = $id;
		}
		// Ping lần dùng cuối của thiết bị (không chặn trang): chỉ trang thường, tối đa 10 phút/lần.
		if ( null !== $token && '' !== cvc_device_id() && empty( $_COOKIE['cvc_dping'] ) && ! wp_doing_ajax() && ! $auth && ! headers_sent() ) {
			setcookie( 'cvc_dping', '1', $opts( 10 * MINUTE_IN_SECONDS ) );
			register_shutdown_function(
				static function () use ( $token ): void {
					if ( function_exists( 'litespeed_finish_request' ) ) {
						litespeed_finish_request();
					} elseif ( function_exists( 'fastcgi_finish_request' ) ) {
						fastcgi_finish_request();
					}
					( new CVC_Api_Client( null, 4 ) )->post( '/api/me/device-ping', array(), $token );
				}
			);
		}
	},
	1
);

add_action( 'admin_post_cvc_device_logout', 'cvc_handle_device_logout' );
add_action( 'admin_post_nopriv_cvc_device_logout', 'cvc_handle_device_logout' );

function cvc_handle_device_logout(): void {
	check_admin_referer( 'cvc_device_logout' );
	$back  = cvc_account_url( 'security' );
	$token = cvc_auth_token();
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$id  = absint( $_POST['device_id'] ?? 0 );
	$res = ( new CVC_Api_Client( null, 10 ) )->delete( '/api/me/devices/' . $id, $token );
	if ( ! empty( $_POST['current'] ) && ! empty( $res['ok'] ) ) {
		wp_safe_redirect( cvc_logout_url() ); // đăng xuất chính máy này
		exit;
	}
	cvc_redirect_with_notice( $back, ! empty( $res['ok'] ) ? 'success' : 'error', ! empty( $res['ok'] ) ? 'Đã đăng xuất thiết bị.' : cvc_api_error_message( $res ), null );
}
