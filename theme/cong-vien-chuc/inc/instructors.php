<?php
/**
 * PR5 (14/12/2026): /dang-ky-chuyen-gia/ (giáo viên, chuyên gia đăng ký công khai) và /chuyen-gia/xac-minh/ (chuyên gia đã duyệt
 * xác minh đáp án câu thí sinh nhớ lại, bắt buộc ghi căn cứ Điều). API: /api/instructors*, /api/me/instructor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_ins_url( string $which = 'apply' ): string {
	return home_url( 'queue' === $which ? '/chuyen-gia/xac-minh/' : '/dang-ky-chuyen-gia/' );
}

function cvc_ins_me(): ?array {
	static $me = false;
	if ( false !== $me ) {
		return $me;
	}
	$me    = null;
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null !== $token ) {
		$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/me/instructor', array(), $token );
		$me  = ! empty( $res['ok'] ) && is_array( $res['data']['data'] ?? null ) ? $res['data']['data'] : null;
	}

	return $me;
}

add_action( 'wp_ajax_cvc_ins_apply', 'cvc_ajax_ins_apply' );
add_action( 'wp_ajax_nopriv_cvc_ins_apply', 'cvc_ajax_ins_apply' );
add_action( 'wp_ajax_cvc_ins_verify', 'cvc_ajax_ins_verify' );
add_action( 'wp_ajax_nopriv_cvc_ins_verify', 'cvc_ajax_ins_verify' );

function cvc_ajax_ins_apply(): void {
	if ( ! check_ajax_referer( 'cvc_ins_apply', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ), 401 );
	}
	$p      = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$fields = array_map( 'sanitize_key', (array) ( $p['fields'] ?? array() ) );
	foreach ( preg_split( '/[,;\n]/', (string) ( $p['fields_other'] ?? '' ) ) ?: array() as $f ) {
		$f = sanitize_text_field( $f );
		if ( '' !== $f ) {
			$fields[] = mb_substr( $f, 0, 80 );
		}
	}
	$body = array(
		'full_name'    => sanitize_text_field( (string) ( $p['full_name'] ?? '' ) ),
		'title'        => sanitize_text_field( (string) ( $p['title'] ?? '' ) ),
		'organization' => sanitize_text_field( (string) ( $p['organization'] ?? '' ) ),
		'fields'       => array_slice( array_values( array_filter( $fields ) ), 0, 8 ),
		'years'        => '' !== (string) ( $p['years'] ?? '' ) ? absint( $p['years'] ) : null,
		'bio'          => sanitize_textarea_field( (string) ( $p['bio'] ?? '' ) ),
		'evidence'     => sanitize_textarea_field( (string) ( $p['evidence'] ?? '' ) ),
		'phone'        => sanitize_text_field( (string) ( $p['phone'] ?? '' ) ),
		'is_public'    => ! empty( $p['is_public'] ),
	);
	$res = ( new CVC_Api_Client( null, 20 ) )->post( '/api/instructors/apply', array_filter( $body, static fn ( $v ) => null !== $v && '' !== $v ), $token );
	cvc_xp_ajax_result( $res, 'Chưa gửi được hồ sơ, thử lại sau.' );
}

function cvc_ajax_ins_verify(): void {
	if ( ! check_ajax_referer( 'cvc_ins_verify', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ), 401 );
	}
	$res = ( new CVC_Api_Client( null, 20 ) )->post(
		'/api/instructors/verify',
		array(
			'experience_id' => absint( $_POST['experience_id'] ?? 0 ),
			'index'         => absint( $_POST['index'] ?? 0 ),
			'answer'        => sanitize_text_field( wp_unslash( (string) ( $_POST['answer'] ?? '' ) ) ),
			'basis'         => sanitize_text_field( wp_unslash( (string) ( $_POST['basis'] ?? '' ) ) ),
			'note'          => sanitize_textarea_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ),
		),
		$token
	);
	$rid = absint( $_POST['tin'] ?? 0 );
	if ( $rid ) {
		delete_transient( 'cvc_sf_' . md5( '/api/recruitments/' . $rid . '/experiences' . wp_json_encode( array() ) ) );
	}
	delete_transient( 'cvc_sf_' . md5( '/api/honor' . wp_json_encode( array() ) ) );
	cvc_xp_ajax_result( $res, 'Chưa lưu được, thử lại sau.' );
}
