<?php
/**
 * 22/12/2026 (PR2 ôn thi viết Vòng 2): viết bài tự luận và nhận AI chấm theo hướng dẫn chấm.
 * - /cham-bai-viet/?de={slug đề}&cau={id câu}: khung viết bài (cần đăng nhập + xác minh email).
 * - /cham-bai-viet/{id}/: kết quả chấm (chỉ chủ bài xem được), tự cập nhật khi đang chấm.
 * Trang cá nhân: noindex, không cache. Xem template-essay-grade.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_eg_url( int $id = 0, string $set_slug = '', int $question = 0 ): string {
	if ( $id > 0 ) {
		return home_url( '/cham-bai-viet/' . $id . '/' );
	}

	return add_query_arg( array_filter( array( 'de' => $set_slug ?: null, 'cau' => $question ?: null ) ), home_url( '/cham-bai-viet/' ) );
}

/** Phút gợi ý cho 1 câu theo tỷ lệ điểm trên đề 180 phút / 100 điểm (trừ 10 phút đọc đề, soát bài). */
function cvc_eg_minutes( float $points ): int {
	return max( 10, (int) round( $points * 1.7 ) );
}

add_action( 'admin_post_cvc_eg_submit', 'cvc_eg_submit' );
add_action( 'admin_post_nopriv_cvc_eg_submit', 'cvc_eg_submit' );

function cvc_eg_submit(): void {
	$slug = sanitize_title( wp_unslash( (string) ( $_POST['de'] ?? '' ) ) );
	$qid  = absint( $_POST['cau'] ?? 0 );
	$back = cvc_eg_url( 0, $slug, $qid );
	if ( ! check_admin_referer( 'cvc_eg_submit', 'cvc_eg_nonce' ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Phiên làm việc đã hết hạn, vui lòng gửi lại.', null );
		return;
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$answer = trim( (string) wp_unslash( $_POST['answer'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$set_id = absint( $_POST['set_id'] ?? 0 );
	$res    = ( new CVC_Api_Client( null, 20 ) )->post( '/api/essay-submissions', array_filter( array( 'question_id' => $qid, 'essay_set_id' => $set_id ?: null, 'answer' => $answer ) ), $token );
	cvc_verify_redirect_if_required( $res, $back );
	$status = (int) ( $res['status'] ?? 0 );
	if ( 401 === $status ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	if ( 402 === $status && function_exists( 'cvc_paywall_url' ) ) {
		cvc_redirect_with_notice( cvc_paywall_url( 'essay_grading', $back ), 'info', (string) ( $res['data']['message'] ?? 'Hôm nay bạn đã dùng hết lượt chấm miễn phí.' ), null );
		return;
	}
	$id = (int) ( $res['data']['data']['id'] ?? 0 );
	if ( empty( $res['ok'] ) || $id <= 0 ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $res ), null );
		return;
	}
	wp_safe_redirect( cvc_eg_url( $id ) );
	exit;
}

add_action( 'wp_ajax_cvc_eg_status', 'cvc_eg_status' );

function cvc_eg_status(): void {
	nocache_headers();
	$id    = absint( $_GET['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token || $id < 1 ) {
		wp_send_json_error( array( 'message' => 'Đăng nhập để xem kết quả.' ), 401 );
	}
	$res = ( new CVC_Api_Client( null, 25 ) )->get( '/api/essay-submissions/' . $id, array(), $token );
	wp_send_json_success( array( 'status' => (string) ( $res['data']['data']['status'] ?? 'unknown' ) ) );
}
