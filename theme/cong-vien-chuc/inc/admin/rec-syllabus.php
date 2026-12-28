<?php
/**
 * Xu ly form panel "Tai lieu on tap (dot 2)" cua tin (11/12/2026).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_cvc_admin_rec_syllabus', 'cvc_admin_handle_rec_syllabus' );
add_action( 'admin_post_nopriv_cvc_admin_rec_syllabus', 'cvc_admin_handle_rec_syllabus' );

function cvc_admin_handle_rec_syllabus(): void {
	check_admin_referer( 'cvc_admin_rec_syllabus' );
	$token = cvc_admin_require_staff();
	$id    = absint( $_POST['id'] ?? 0 );
	$sid   = absint( $_POST['sid'] ?? 0 );
	$op    = sanitize_key( (string) ( $_POST['op'] ?? '' ) );
	$back  = cvc_admin_url( 'recruitments', $id ) . '#tai-lieu-on-tap';
	$api   = new CVC_Api_Client( null, 170 );
	$msg   = static fn ( array $r, string $ok ) => $r['ok'] ? (string) ( $r['data']['message'] ?? $ok ) : (string) ( $r['data']['message'] ?? cvc_admin_error_message( $r ) );

	if ( 'upload' === $op ) {
		$files = array();
		$raw   = $_FILES['files'] ?? array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( (array) ( $raw['name'] ?? array() ) as $i => $name ) {
			$tmp = (string) ( $raw['tmp_name'][ $i ] ?? '' );
			if ( '' !== $tmp && is_uploaded_file( $tmp ) && 0 === (int) ( $raw['error'][ $i ] ?? 1 ) ) {
				$files[ 'files[' . count( $files ) . ']' ] = array( $tmp, sanitize_file_name( (string) $name ), 'application/octet-stream' );
			}
		}
		$fields = array_filter(
			array(
				'text'       => trim( (string) wp_unslash( $_POST['text'] ?? '' ) ),
				'source_url' => esc_url_raw( wp_unslash( (string) ( $_POST['source_url'] ?? '' ) ) ),
			)
		);
		$r = $api->post_multipart( '/api/admin/recruitments/' . $id . '/syllabi', $fields, $files, $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $msg( $r, 'Đã nhận tài liệu.' ) );
		return;
	}
	if ( in_array( $op, array( 'approve', 'reject' ), true ) ) {
		$r = $api->post( '/api/admin/syllabi/' . $sid . '/review', array( 'action' => $op, 'note' => sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ) ), $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $msg( $r, 'Đã cập nhật.' ) );
		return;
	}
	if ( 'ai_now' === $op ) { // 28/12/2026: việc AI nặng của tin chạy ngay 24 giờ (kể cả giờ cao điểm DeepSeek)
		$r = $api->post( '/api/admin/recruitments/' . $id . '/ai-now', array(), $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $msg( $r, 'Đã cho chạy ngay.' ) );
		return;
	}
	if ( 'flow' === $op ) {
		$r = $api->post( '/api/admin/syllabi/' . $sid . '/flow', array(), $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $msg( $r, 'Đã chạy.' ) );
		return;
	}
	if ( in_array( $op, array( 'replace', 'revert' ), true ) ) {
		$r = $api->post( '/api/admin/recruitments/' . $id . '/exam-replacement', array( 'action' => $op ), $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $msg( $r, 'Đã cập nhật.' ) );
		return;
	}
	cvc_admin_redirect( $back, 'error', 'Thao tác không hợp lệ.' );
}
