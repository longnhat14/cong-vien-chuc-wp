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
add_action( 'wp_ajax_nopriv_cvc_eg_status', 'cvc_eg_status' ); // đăng nhập của site là token riêng, không phải tài khoản WP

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

/* ---------- PR3 (22/12/2026): phòng thi viết trọn đề ---------- */

function cvc_ee_url( string $set_slug = '', int $exam_id = 0 ): string {
	return $exam_id > 0 ? home_url( '/phong-thi-viet/bai/' . $exam_id . '/' ) : home_url( '/phong-thi-viet/' . rawurlencode( $set_slug ) . '/' );
}

/** Đáp án gửi từ form: answers[{id câu}] => văn bản. */
function cvc_ee_answers_from_post(): array {
	$out = array();
	foreach ( (array) ( $_POST['answers'] ?? array() ) as $k => $v ) { // phpcs:ignore WordPress.Security
		$out[ (string) absint( $k ) ] = (string) wp_unslash( $v );
	}

	return $out;
}

add_action( 'admin_post_cvc_ee_start', 'cvc_ee_start' );
add_action( 'admin_post_nopriv_cvc_ee_start', 'cvc_ee_start' );

function cvc_ee_start(): void {
	$slug = sanitize_title( wp_unslash( (string) ( $_POST['de'] ?? '' ) ) );
	$back = cvc_ee_url( $slug );
	if ( ! check_admin_referer( 'cvc_ee_start', 'cvc_ee_nonce' ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.', null );
		return;
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$res = ( new CVC_Api_Client( null, 15 ) )->post( '/api/essay-exams', array( 'essay_set_id' => absint( $_POST['set_id'] ?? 0 ) ), $token );
	cvc_verify_redirect_if_required( $res, $back );
	$id = (int) ( $res['data']['data']['id'] ?? 0 );
	if ( empty( $res['ok'] ) || $id <= 0 ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $res ), null );
		return;
	}
	wp_safe_redirect( cvc_ee_url( '', $id ) );
	exit;
}

add_action( 'admin_post_cvc_ee_submit', 'cvc_ee_submit' );
add_action( 'admin_post_nopriv_cvc_ee_submit', 'cvc_ee_submit' ); // đăng nhập của site là token riêng, không phải tài khoản WP

function cvc_ee_submit(): void {
	$id   = absint( $_POST['exam_id'] ?? 0 );
	$back = cvc_ee_url( '', $id );
	if ( ! check_admin_referer( 'cvc_ee_submit_' . $id, 'cvc_ee_nonce' ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Phiên làm việc đã hết hạn – bài đã được lưu nháp, hãy tải lại trang và nộp lại.', null );
		return;
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$res = ( new CVC_Api_Client( null, 25 ) )->post( '/api/essay-exams/' . $id . '/submit', array( 'answers' => cvc_ee_answers_from_post() ), $token );
	if ( empty( $res['ok'] ) && 409 !== (int) ( $res['status'] ?? 0 ) ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $res ), null );
		return;
	}
	wp_safe_redirect( $back );
	exit;
}

add_action( 'wp_ajax_cvc_ee_save', 'cvc_ee_save' );
add_action( 'wp_ajax_nopriv_cvc_ee_save', 'cvc_ee_save' ); // đăng nhập của site là token riêng, không phải tài khoản WP

function cvc_ee_save(): void {
	nocache_headers();
	$id = absint( $_POST['exam_id'] ?? 0 );
	if ( ! check_ajax_referer( 'cvc_ee_save_' . $id, 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn – bản nháp vẫn lưu trên máy.' ), 403 );
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_send_json_error( array( 'message' => 'Đã đăng xuất – bản nháp vẫn lưu trên máy.' ), 401 );
	}
	$res = ( new CVC_Api_Client( null, 10 ) )->put( '/api/essay-exams/' . $id . '/answers', array( 'answers' => cvc_ee_answers_from_post() ), $token );
	if ( empty( $res['ok'] ) ) {
		wp_send_json_error( array( 'message' => 'Chưa lưu lên máy chủ – bản nháp vẫn lưu trên máy.' ), 502 );
	}
	wp_send_json_success( array( 'saved_at' => current_time( 'H:i' ) ) );
}

add_action( 'wp_ajax_cvc_ee_status', 'cvc_ee_status' );
add_action( 'wp_ajax_nopriv_cvc_ee_status', 'cvc_ee_status' ); // đăng nhập của site là token riêng, không phải tài khoản WP

function cvc_ee_status(): void {
	nocache_headers();
	$id    = absint( $_GET['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token || $id < 1 ) {
		wp_send_json_error( array(), 401 );
	}
	$res = ( new CVC_Api_Client( null, 25 ) )->get( '/api/essay-exams/' . $id, array(), $token );
	wp_send_json_success( array( 'status' => (string) ( $res['data']['data']['status'] ?? 'unknown' ) ) );
}

/* ---------- PR4 (22/12/2026): xưởng kế hoạch bài dạy ---------- */

function cvc_lp_url( string $subject = '', int $grade = 0, int $id = 0 ): string {
	if ( $id > 0 ) {
		return home_url( '/xuong-ke-hoach-bai-day/' . $id . '/' );
	}

	return add_query_arg( array_filter( array( 'mon' => $subject ?: null, 'lop' => $grade ?: null ) ), home_url( '/xuong-ke-hoach-bai-day/' ) );
}

add_action( 'admin_post_cvc_lp_submit', 'cvc_lp_submit' );
add_action( 'admin_post_nopriv_cvc_lp_submit', 'cvc_lp_submit' ); // đăng nhập của site là token riêng, không phải tài khoản WP

function cvc_lp_submit(): void {
	$subject = sanitize_title( wp_unslash( (string) ( $_POST['mon'] ?? '' ) ) );
	$grade   = absint( $_POST['lop'] ?? 0 );
	$back    = cvc_lp_url( $subject, $grade );
	if ( ! check_admin_referer( 'cvc_lp_submit', 'cvc_lp_nonce' ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Phiên làm việc đã hết hạn – bản nháp vẫn lưu trên máy, hãy tải lại trang và gửi lại.', null );
		return;
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$sections = array();
	foreach ( (array) ( $_POST['sec'] ?? array() ) as $k => $v ) { // phpcs:ignore WordPress.Security
		$sections[ sanitize_key( (string) $k ) ] = (string) wp_unslash( $v );
	}
	$reqs = array_values( array_map( static fn ( $x ) => (string) wp_unslash( $x ), (array) ( $_POST['req'] ?? array() ) ) ); // phpcs:ignore WordPress.Security
	$res  = ( new CVC_Api_Client( null, 20 ) )->post(
		'/api/lesson-plans',
		array( 'subject' => $subject, 'grade' => $grade, 'title' => (string) wp_unslash( $_POST['title'] ?? '' ), 'requirements' => $reqs, 'sections' => $sections ), // phpcs:ignore WordPress.Security
		$token
	);
	cvc_verify_redirect_if_required( $res, $back );
	$id = (int) ( $res['data']['data']['id'] ?? 0 );
	if ( empty( $res['ok'] ) || $id <= 0 ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $res ), null );
		return;
	}
	wp_safe_redirect( cvc_lp_url( '', 0, $id ) );
	exit;
}

add_action( 'wp_ajax_cvc_lp_status', 'cvc_lp_status' );
add_action( 'wp_ajax_nopriv_cvc_lp_status', 'cvc_lp_status' ); // đăng nhập của site là token riêng, không phải tài khoản WP

function cvc_lp_status(): void {
	nocache_headers();
	$id    = absint( $_GET['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token || $id < 1 ) {
		wp_send_json_error( array(), 401 );
	}
	$res = ( new CVC_Api_Client( null, 25 ) )->get( '/api/lesson-plans/' . $id, array(), $token );
	wp_send_json_success( array( 'status' => (string) ( $res['data']['data']['status'] ?? 'unknown' ) ) );
}
