<?php
/**
 * Phòng tập giảng 30 phút (22/12/2026) – thi thực hành giảng dạy vòng 2 (NĐ 93/2026 Điều 7).
 * Trang /phong-tap-giang/ (template-teaching-practice.php) + JS assets/js/teaching-practice.js.
 * Không dùng AI, không bắt đăng nhập; tiến độ lưu trên máy; sự kiện ẩn danh để đo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_tp_url( string $preset = '' ): string {
	return '' !== $preset ? add_query_arg( 'ky', rawurlencode( $preset ), home_url( '/phong-tap-giang/' ) ) : home_url( '/phong-tap-giang/' );
}

/** Dữ liệu chung (kỳ thi cài sẵn, môn/lớp, khung hoạt động, văn bản) – cache 10 phút. */
function cvc_tp_data(): array {
	$raw = cvc_ci_api( '/api/teaching-practice', array(), null, 15, 600 );
	return ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
}

/** Kỳ thi cài sẵn gắn với 1 tin tuyển dụng (để hiện khối trên trang tin). */
function cvc_tp_preset_for_recruitment( int $rid ): ?array {
	if ( $rid <= 0 ) {
		return null;
	}
	foreach ( (array) ( cvc_tp_data()['presets'] ?? array() ) as $p ) {
		if ( (int) ( $p['recruitment_id'] ?? 0 ) === $rid ) {
			return (array) $p;
		}
	}
	return null;
}

add_action( 'wp_enqueue_scripts', 'cvc_tp_assets', 56 );
function cvc_tp_assets(): void {
	if ( 'teaching-practice' !== (string) get_query_var( 'cvc_page' ) ) {
		return;
	}
	$js = get_theme_file_path( '/assets/js/teaching-practice.js' );
	wp_enqueue_script( 'cvc-tp', get_theme_file_uri( '/assets/js/teaching-practice.js' ), array(), (string) @filemtime( $js ), true );
}

// Bài để bốc thăm (proxy có cache) và sự kiện ẩn danh. Đăng ký cả nopriv: phòng tập không cần đăng nhập.
add_action( 'wp_ajax_cvc_tp_material', 'cvc_tp_material' );
add_action( 'wp_ajax_nopriv_cvc_tp_material', 'cvc_tp_material' );
function cvc_tp_material(): void {
	$subj  = sanitize_title( wp_unslash( (string) ( $_GET['mon'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$grade = absint( $_GET['lop'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $subj || $grade < 1 || $grade > 12 ) {
		wp_send_json_error( array( 'message' => 'Chọn môn và lớp.' ) );
	}
	$raw = cvc_ci_api( '/api/teaching-practice/material/' . $subj . '/' . $grade, array(), null, 15, 1800 );
	! empty( $raw['ok'] ) ? wp_send_json_success( (array) ( $raw['data']['data'] ?? array() ) ) : wp_send_json_error( array( 'message' => 'Chưa tải được bài cho môn, lớp này.' ) );
}

add_action( 'wp_ajax_cvc_tp_event', 'cvc_tp_event' );
add_action( 'wp_ajax_nopriv_cvc_tp_event', 'cvc_tp_event' );
function cvc_tp_event(): void {
	$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
	$body = array_filter(
		array(
			'anon'    => preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $p['anon'] ?? '' ) ) ),
			'event'   => sanitize_key( (string) ( $p['event'] ?? '' ) ),
			'preset'  => sanitize_title( (string) ( $p['preset'] ?? '' ) ),
			'subject' => sanitize_title( (string) ( $p['subject'] ?? '' ) ),
			'grade'   => isset( $p['grade'] ) && '' !== $p['grade'] ? absint( $p['grade'] ) : null,
			'value'   => isset( $p['value'] ) && '' !== $p['value'] ? (int) $p['value'] : null,
		),
		static fn ( $v ) => null !== $v && '' !== $v
	);
	( new CVC_Api_Client( null, 5 ) )->post( '/api/teaching-practice/event', $body );
	wp_send_json_success();
}
