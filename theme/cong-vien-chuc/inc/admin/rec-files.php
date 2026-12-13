<?php
/**
 * Xử lý form panel "Tệp của tin" (13/12/2026): tải tệp (chỉ đăng / đăng và phân tích), sửa hiển thị tệp, áp dụng / bỏ kết quả phân tích.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_cvc_admin_rec_files', 'cvc_admin_handle_rec_files' );
add_action( 'admin_post_nopriv_cvc_admin_rec_files', 'cvc_admin_handle_rec_files' );

function cvc_admin_handle_rec_files(): void {
	check_admin_referer( 'cvc_admin_rec_files' );
	$token = cvc_admin_require_staff();
	$id    = absint( $_POST['id'] ?? 0 );
	$op    = sanitize_key( (string) ( $_POST['op'] ?? '' ) );
	$back  = cvc_admin_url( 'recruitments', $id ) . '#tep-cua-tin';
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
		if ( ! $files ) {
			cvc_admin_redirect( $back, 'error', 'Chưa chọn tệp.' );
			return;
		}
		$fields = array(
			'mode'  => 'analyze' === ( $_POST['mode'] ?? '' ) ? 'analyze' : 'store',
			'group' => in_array( (string) ( $_POST['group'] ?? '' ), array( 'notice', 'syllabus', 'extra' ), true ) ? (string) $_POST['group'] : 'extra',
		);
		$r = $api->post_multipart( '/api/admin/recruitments/' . $id . '/files', $fields, $files, $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $msg( $r, 'Đã tải tệp.' ) );
		return;
	}
	if ( 'display' === $op ) {
		$aid  = absint( $_POST['aid'] ?? 0 );
		$body = array(
			'display_title' => sanitize_text_field( wp_unslash( (string) ( $_POST['display_title'] ?? '' ) ) ),
			'display_group' => in_array( (string) ( $_POST['display_group'] ?? '' ), array( 'notice', 'syllabus', 'extra' ), true ) ? (string) $_POST['display_group'] : null,
			'display_order' => '' !== (string) ( $_POST['display_order'] ?? '' ) ? absint( $_POST['display_order'] ) : null,
			'hidden'        => ! empty( $_POST['hidden'] ),
		);
		$r = $api->post( '/api/admin/recruitments/' . $id . '/files/' . $aid, $body, $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $msg( $r, 'Đã lưu.' ) );
		return;
	}
	if ( in_array( $op, array( 'apply', 'cancel' ), true ) ) {
		$job  = absint( $_POST['job'] ?? 0 );
		$body = 'apply' === $op ? array(
			'fields'    => array_values( array_map( 'sanitize_key', (array) ( $_POST['fields'] ?? array() ) ) ),
			'positions' => ! empty( $_POST['positions'] ),
		) : array();
		$r = $api->post( '/api/admin/recruitment-file-jobs/' . $job . '/' . $op, $body, $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $msg( $r, 'Xong.' ) );
		return;
	}
	cvc_admin_redirect( $back, 'error', 'Thao tác không hợp lệ.' );
}
