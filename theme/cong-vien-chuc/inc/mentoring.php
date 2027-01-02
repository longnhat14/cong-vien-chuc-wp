<?php
/**
 * 23/12/2026 (M1): giáo viên góp ý bài tập giảng – A: chấm video, B: gọi 1-1 (người tập trả theo lượt).
 * Trang /dang-ky-giao-vien-gop-y/ (noindex khi chưa mở bán), quản trị ở Thu thập → Giáo viên góp ý.
 * Công tắc mentoring.async_enabled / mentoring.live_enabled (mặc định tắt). API: /api/mentoring/*, /api/me/mentor, /api/mentors/apply.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_mt_url(): string {
	return home_url( '/dang-ky-giao-vien-gop-y/' );
}

/** Điều khoản công khai (giá, tỷ lệ chia, hạng, môn) – cache 10 phút. */
function cvc_mt_terms(): array {
	$raw = cvc_ci_api( '/api/mentoring/terms', array(), null, 10, 600 );
	return ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
}

function cvc_mt_me(): ?array {
	$token = function_exists( 'cvc_auth_token' ) && cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( null === $token ) {
		return null;
	}
	$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/me/mentor', array(), $token );
	return ! empty( $res['ok'] ) && is_array( $res['data']['data'] ?? null ) ? $res['data']['data'] : null;
}

add_action( 'wp_ajax_cvc_mt_apply', 'cvc_mt_apply' );
add_action( 'wp_ajax_nopriv_cvc_mt_apply', 'cvc_mt_apply' ); // đăng nhập của site là token riêng, không phải tài khoản WP
function cvc_mt_apply(): void {
	nocache_headers();
	if ( ! check_ajax_referer( 'cvc_mt_apply', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn – tải lại trang rồi gửi lại.' ) );
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ) );
	}
	$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$live = ! empty( $p['accepts_live'] );
	$cmt  = array_values( array_filter( array_map( 'absint', (array) ( $p['commit'] ?? array() ) ) ) );
	if ( 'chuyen_gia_qlda' === ( $p['role'] ?? '' ) ) { // 27/12/2026: chuyên gia Quản lý dự án
		$body = array_filter(
			array(
				'role'         => 'chuyen_gia_qlda',
				'full_name'    => sanitize_text_field( (string) ( $p['full_name'] ?? '' ) ),
				'organization' => sanitize_text_field( (string) ( $p['organization'] ?? '' ) ),
				'google_email' => sanitize_email( (string) ( $p['google_email'] ?? '' ) ),
				'years'        => absint( $p['years'] ?? 0 ),
				'field'        => sanitize_key( (string) ( $p['field'] ?? '' ) ),
				'cert'         => sanitize_text_field( (string) ( $p['cert'] ?? '' ) ),
				'services'     => array_map( 'sanitize_key', (array) ( $p['services'] ?? array() ) ),
				'regions'      => sanitize_text_field( (string) ( $p['regions'] ?? '' ) ),
				'proof_url'    => esc_url_raw( (string) ( $p['proof_url'] ?? '' ) ),
				'evidence'     => sanitize_textarea_field( (string) ( $p['evidence'] ?? '' ) ),
				'bio'          => sanitize_textarea_field( (string) ( $p['bio'] ?? '' ) ),
				'meeting_url'  => esc_url_raw( (string) ( $p['meeting_url'] ?? '' ) ),
				'commit'       => $cmt,
			),
			static fn ( $v ) => null !== $v && '' !== $v && array() !== $v
		);
		$res = ( new CVC_Api_Client( null, 15 ) )->post( '/api/mentors/apply', $body, $token );
		empty( $res['ok'] ) ? wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ) ) : wp_send_json_success( array( 'message' => (string) ( $res['data']['message'] ?? 'Đã gửi hồ sơ.' ), 'me' => $res['data']['data'] ?? null ) );
	}
	if ( 'thu_khoa' === ( $p['role'] ?? '' ) ) { // 23/12/2026 R2: thủ khoa / điểm cao vòng 1
		$num  = static fn ( $k ) => isset( $p[ $k ] ) && '' !== $p[ $k ] ? $p[ $k ] + 0 : null;
		$body = array_filter(
			array(
				'role'          => 'thu_khoa',
				'full_name'     => sanitize_text_field( (string) ( $p['full_name'] ?? '' ) ),
				'google_email'  => sanitize_email( (string) ( $p['google_email'] ?? '' ) ),
				'title_kind'    => sanitize_key( (string) ( $p['title_kind'] ?? '' ) ),
				'exam_name'     => sanitize_text_field( (string) ( $p['exam_name'] ?? '' ) ),
				'exam_year'     => absint( $p['exam_year'] ?? 0 ),
				'position_name' => sanitize_text_field( (string) ( $p['position_name'] ?? '' ) ),
				'rank'          => $num( 'rank' ),
				'score'         => $num( 'score' ),
				'candidates'    => $num( 'candidates' ),
				'quota'         => $num( 'quota' ),
				'proof_url'     => esc_url_raw( (string) ( $p['proof_url'] ?? '' ) ),
				'v1_parts'      => array_map( 'sanitize_key', (array) ( $p['v1_parts'] ?? array() ) ),
				'evidence'      => sanitize_textarea_field( (string) ( $p['evidence'] ?? '' ) ),
				'bio'           => sanitize_textarea_field( (string) ( $p['bio'] ?? '' ) ),
				'meeting_url'   => esc_url_raw( (string) ( $p['meeting_url'] ?? '' ) ),
				'commit'        => $cmt,
			),
			static fn ( $v ) => null !== $v && '' !== $v
		);
		$res = ( new CVC_Api_Client( null, 15 ) )->post( '/api/mentors/apply', $body, $token );
		empty( $res['ok'] ) ? wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ) ) : wp_send_json_success( array( 'message' => (string) ( $res['data']['message'] ?? 'Đã gửi hồ sơ.' ), 'me' => $res['data']['data'] ?? null ) );
	}
	$body = array(
		'full_name'      => sanitize_text_field( (string) ( $p['full_name'] ?? '' ) ),
		'organization'   => sanitize_text_field( (string) ( $p['organization'] ?? '' ) ),
		'google_email'   => sanitize_email( (string) ( $p['google_email'] ?? '' ) ),
		'major'          => sanitize_text_field( (string) ( $p['major'] ?? '' ) ), // 02/01/2027 chuyên ngành đào tạo
		'tier_requested' => sanitize_key( (string) ( $p['tier_requested'] ?? '' ) ),
		'subjects'       => array_map( 'sanitize_title', (array) ( $p['subjects'] ?? array() ) ),
		'levels'         => array_map( 'sanitize_key', (array) ( $p['levels'] ?? array() ) ),
		'evidence'       => sanitize_textarea_field( (string) ( $p['evidence'] ?? '' ) ),
		'bio'            => sanitize_textarea_field( (string) ( $p['bio'] ?? '' ) ),
		'accepts_async'  => ! empty( $p['accepts_async'] ),
		'accepts_live'   => $live,
		'meeting_url'    => $live ? esc_url_raw( (string) ( $p['meeting_url'] ?? '' ) ) : null,
		'commit'         => $cmt,
	);
	$res = ( new CVC_Api_Client( null, 15 ) )->post( '/api/mentors/apply', $body, $token );
	if ( empty( $res['ok'] ) ) {
		wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ) );
	}
	wp_send_json_success( array( 'message' => (string) ( $res['data']['message'] ?? 'Đã gửi hồ sơ.' ), 'me' => $res['data']['data'] ?? null ) );
}
