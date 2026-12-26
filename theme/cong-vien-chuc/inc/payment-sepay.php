<?php
/**
 * Thanh toán chuyển khoản VietQR qua SePay (20/10/2026).
 * - Mọi luồng mua (tài liệu, khóa học, combo, đề cá nhân hóa) gọi cvc_order_pay_url(): VNPay -> URL cổng,
 *   SePay -> trang /thanh-toan/{mã đơn}/ có mã QR; trang tự hỏi trạng thái và tự chuyển về khi đã mở khóa.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'CVC_PE_BACK_COOKIE' ) ) {
	define( 'CVC_PE_BACK_COOKIE', 'cvc_buy_back' );
}

function cvc_payment_url( string $code ): string {
	return home_url( '/thanh-toan/' . rawurlencode( $code ) . '/' );
}

/** Ghi nhớ trang để quay lại sau khi thanh toán (chỉ URL nội bộ). */
function cvc_remember_buy_back( string $back ): void {
	$back = (string) wp_validate_redirect( $back, '' );
	if ( '' !== $back ) {
		setcookie( CVC_PE_BACK_COOKIE, $back, array( 'expires' => time() + 7200, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
}

/**
 * URL tiếp theo sau khi tạo đơn: cổng VNPay hoặc trang QR SePay. Rỗng nếu API không trả gì dùng được.
 */
function cvc_order_pay_url( array $result, string $back = '' ): string {
	$data = (array) ( $result['data']['data'] ?? array() );
	if ( '' !== $back ) {
		cvc_remember_buy_back( $back );
	}
	if ( ! empty( $data['payment_url'] ) ) {
		return (string) $data['payment_url'];
	}
	if ( ! empty( $data['order_code'] ) && 'sepay' === ( $data['method'] ?? '' ) ) {
		return cvc_payment_url( (string) $data['order_code'] );
	}

	return '';
}

/*
 * 26/12/2026: ảnh QR của đơn qua chính congvienchuc.com (ảnh gốc ở vietqr.app không cho tải bằng script) -> nút "Lưu ảnh QR":
 * điện thoại mở bảng chia sẻ (Lưu hình ảnh vào thư viện), máy tính tải file PNG. Chỉ chủ đơn (token) lấy được.
 */
add_action( 'wp_ajax_cvc_qr_img', 'cvc_ajax_qr_img' );
add_action( 'wp_ajax_nopriv_cvc_qr_img', 'cvc_ajax_qr_img' ); // đăng nhập của site là token API, không phải tài khoản WP -> phải có nopriv (token vẫn được kiểm tra bên dưới).

function cvc_ajax_qr_img(): void {
	// Không cần nonce: chỉ trả ảnh QR đơn của chính người đang đăng nhập (token), không thay đổi gì.
	$token = cvc_auth_token();
	$code  = strtoupper( preg_replace( '/[^0-9A-Za-z]/', '', (string) ( $_GET['code'] ?? '' ) ) );
	if ( null === $token || '' === $code ) {
		status_header( 401 );
		exit;
	}
	// Ảnh lấy qua backend (backend tải được vietqr.app) - không phụ thuộc kết nối ra ngoài của WordPress.
	$r   = wp_remote_get( rtrim( (string) cvc_api_base_url(), '/' ) . '/api/orders/' . rawurlencode( $code ) . '/qr.png', array( 'timeout' => 15, 'headers' => array( 'Accept' => 'image/png', 'Authorization' => 'Bearer ' . $token ) ) );
	$png = is_wp_error( $r ) ? '' : (string) wp_remote_retrieve_body( $r );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) || "\x89PNG" !== substr( $png, 0, 4 ) ) {
		status_header( is_wp_error( $r ) ? 502 : max( 400, (int) wp_remote_retrieve_response_code( $r ) ) );
		exit;
	}
	nocache_headers();
	header( 'Content-Type: image/png' );
	header( 'Content-Disposition: attachment; filename="QR-thanh-toan-' . $code . '.png"' );
	header( 'Content-Length: ' . strlen( $png ) );
	echo $png; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}

/* JS dùng chung: lưu ảnh QR (tải trước khi mở để bảng chia sẻ trên iPhone không bị chặn) + sao chép. */
function cvc_qr_tools_js(): string {
	return 'window.cvcQrTools=window.cvcQrTools||{blob:null,name:"",load:function(u,n,raw){var t=this;t.blob=null;t.name=n;t.url=u;t.raw=raw||"";fetch(u,{credentials:"same-origin"}).then(function(r){if(!r.ok)throw 0;return r.blob();}).then(function(b){if(t.url===u)t.blob=b;}).catch(function(){});},'
		. 'save:function(btn){var t=this,b=t.blob,ok=function(x){btn.textContent=x;setTimeout(function(){btn.textContent="Lưu ảnh QR";},2200);};'
		. 'if(!b){if(t.url&&!t.retry){t.retry=1;btn.textContent="Đang chuẩn bị ảnh…";fetch(t.url,{credentials:"same-origin"}).then(function(r){if(!r.ok)throw 0;return r.blob();}).then(function(x){t.blob=x;btn.textContent="Bấm lần nữa để lưu";}).catch(function(){btn.textContent="Lưu ảnh QR";if(t.raw){window.open(t.raw,"_blank");}});return;}if(t.raw){window.open(t.raw,"_blank");ok("Nhấn giữ ảnh → Lưu ảnh");}return;}'
		. 'var mob=/iPhone|iPad|iPod/i.test(navigator.userAgent)||(/Macintosh/.test(navigator.userAgent)&&navigator.maxTouchPoints>1),f=null;try{f=new File([b],t.name,{type:"image/png"});}catch(e){}'
		. 'if(mob&&f&&navigator.canShare&&navigator.canShare({files:[f]})){navigator.share({files:[f],title:"Mã QR thanh toán"}).then(function(){ok("Đã lưu / chia sẻ");}).catch(function(){});return;}'
		. 'var u=URL.createObjectURL(b),a=document.createElement("a");a.href=u;a.download=t.name;document.body.appendChild(a);a.click();a.remove();setTimeout(function(){URL.revokeObjectURL(u);},5000);ok(/Android/i.test(navigator.userAgent)?"Đã lưu – xem trong Thư viện ảnh / Tải xuống":"Đã tải ảnh");},'
		. 'copy:function(v,btn,done){var ok=function(){var o=btn.textContent;btn.textContent=done||"Đã chép";setTimeout(function(){btn.textContent=o;},1600);};'
		. 'if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(v).then(ok,function(){});return;}var i=document.createElement("textarea");i.value=v;i.setAttribute("readonly","");i.style.position="fixed";i.style.opacity="0";document.body.appendChild(i);i.select();try{document.execCommand("copy");ok();}catch(e){}i.remove();}};';
}

/* AJAX: trạng thái đơn (trang QR hỏi mỗi vài giây). */
add_action( 'wp_ajax_cvc_order_status', 'cvc_ajax_order_status' );
add_action( 'wp_ajax_nopriv_cvc_order_status', 'cvc_ajax_order_status' );

function cvc_ajax_order_status(): void {
	check_ajax_referer( 'cvc_order_status', 'nonce' );
	nocache_headers();
	$token = cvc_auth_token();
	$code  = strtoupper( preg_replace( '/[^0-9A-Za-z]/', '', (string) ( $_GET['code'] ?? '' ) ) );
	if ( null === $token || '' === $code ) {
		wp_send_json_error( array( 'message' => 'Phiên đăng nhập đã hết hạn.' ), 401 );
	}
	$res = ( new CVC_Api_Client( null, 8 ) )->get( '/api/orders/' . rawurlencode( $code ), array(), $token );
	if ( ! $res['ok'] ) {
		wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ), (int) ( $res['status'] ?: 500 ) );
	}
	$d = (array) ( $res['data']['data'] ?? array() );
	wp_send_json_success( array( 'status' => (string) ( $d['status'] ?? '' ), 'received' => (int) ( $d['received'] ?? 0 ), 'total' => (int) ( $d['total_amount'] ?? 0 ) ) );
}

/* Đổi sang VNPay từ trang QR. */
add_action( 'admin_post_cvc_order_vnpay', 'cvc_handle_order_vnpay' );
add_action( 'admin_post_nopriv_cvc_order_vnpay', 'cvc_handle_order_vnpay' );

function cvc_handle_order_vnpay(): void {
	check_admin_referer( 'cvc_order_vnpay' );
	$token = cvc_require_token_or_die();
	$code  = strtoupper( preg_replace( '/[^0-9A-Za-z]/', '', (string) ( $_POST['code'] ?? '' ) ) );
	$res   = ( new CVC_Api_Client( null, 15 ) )->post( '/api/orders/' . rawurlencode( $code ) . '/vnpay', array(), $token );
	$url   = (string) ( $res['data']['data']['payment_url'] ?? '' );
	if ( ! $res['ok'] || '' === $url ) {
		cvc_redirect_with_notice( cvc_payment_url( $code ), 'error', $res['ok'] ? 'Không khởi tạo được VNPay.' : cvc_api_error_message( $res ), null );
		return;
	}
	// phpcs:ignore WordPress.Security.SafeRedirect -- cổng VNPay (domain ngoài).
	wp_redirect( $url );
	exit;
}
