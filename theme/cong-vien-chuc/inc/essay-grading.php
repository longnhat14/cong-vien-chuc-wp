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

/** 22/12/2026 (PR6): bài mẫu có chú giải, lộ trình ôn thi viết. */
function cvc_em_url( int $question = 0 ): string {
	return home_url( '/bai-mau-cham/' . ( $question > 0 ? $question . '/' : '' ) );
}

function cvc_roadmap_url(): string {
	return home_url( '/lo-trinh-on-thi-viet/' );
}

/** Id các câu đã có bài mẫu có chú giải (cache 30 phút). */
function cvc_em_ids(): array {
	$raw = cvc_ci_api( '/api/essay-model-answers', array(), null, 10, 1800 );
	return ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? array_map( 'intval', array_column( (array) $raw['data']['data'], 'id' ) ) : array();
}

/**
 * 22/12/2026 (PR6): phân bổ thời gian theo điểm từng phần.
 * Đọc đề + dàn ý ~8% (5–15 phút), soát bài ~7% (5–15 phút), phần còn lại chia theo tỉ lệ điểm. Trả về các mốc đồng hồ.
 */
function cvc_essay_time_plan( int $minutes, array $parts ): array {
	$minutes = $minutes > 0 ? $minutes : 180;
	$tot     = array_sum( array_map( static fn ( $p ) => (float) ( $p['points'] ?? 0 ), $parts ) );
	if ( $tot <= 0 ) {
		return array();
	}
	$read  = max( 5, min( 15, (int) round( $minutes * 0.08 ) ) );
	$check = max( 5, min( 15, (int) round( $minutes * 0.07 ) ) );
	$work  = $minutes - $read - $check;
	$rows  = array( array( 'label' => 'Đọc kỹ cả đề, gạch chân từ khoá, lập dàn ý nhanh cho mọi câu', 'min' => $read ) );
	$used  = 0;
	$n     = count( $parts );
	foreach ( array_values( $parts ) as $i => $p ) {
		$m      = $i === $n - 1 ? $work - $used : (int) round( $work * (float) $p['points'] / $tot );
		$used  += $m;
		$rows[] = array( 'label' => 'Phần ' . ( $p['part'] ?? ( $i + 1 ) ) . ( ! empty( $p['name'] ) ? ': ' . $p['name'] : '' ) . ' (' . cvc_essay_pts( $p['points'] ) . ')', 'min' => $m );
	}
	$rows[] = array( 'label' => 'Soát lỗi, bổ sung căn cứ văn bản còn thiếu', 'min' => $check );
	$at     = 0;
	foreach ( $rows as &$r ) {
		$at     += $r['min'];
		$r['at'] = $at;
	}
	unset( $r );
	return $rows;
}

function cvc_essay_time_block( int $minutes, array $parts ): void {
	$rows = cvc_essay_time_plan( $minutes, $parts );
	if ( ! $rows ) {
		return;
	}
	?>
	<section class="pds-box eg-time" aria-labelledby="eg-time-h">
		<h2 id="eg-time-h">Phân bổ thời gian <?php echo (int) ( $minutes ?: 180 ); ?> phút</h2>
		<div class="tc-table-wrap"><table class="eg-time-t"><thead><tr><th>Việc</th><th>Phút</th><th>Xong trước phút</th></tr></thead><tbody>
		<?php foreach ( $rows as $r ) : ?><tr><td><?php echo esc_html( (string) $r['label'] ); ?></td><td><?php echo (int) $r['min']; ?></td><td><?php echo (int) $r['at']; ?></td></tr><?php endforeach; ?>
		</tbody></table></div>
		<ul class="es-muted"><li>Chia theo tỉ lệ điểm: phần nhiều điểm xứng đáng nhiều thời gian hơn.</li><li>Hết giờ của một câu mà chưa xong, viết gọn các ý còn lại bằng gạch đầu dòng rồi chuyển câu – bài được chấm theo ý trong hướng dẫn chấm.</li><li>Có thể làm câu chắc điểm trước; ghi rõ số câu trước mỗi phần bài làm.</li></ul>
		<style>.eg-time-t{width:100%;border-collapse:collapse;font-size:15px}.eg-time-t th,.eg-time-t td{padding:8px 10px;border-bottom:1px solid #e3e8ef;text-align:left}.eg-time-t th{background:#f3f6fa;font-size:13px;color:#0f2a4a}.eg-time-t td+td{font-variant-numeric:tabular-nums;white-space:nowrap}.eg-time ul{margin:10px 0 0;padding-left:20px;font-size:14px}</style>
	</section>
	<?php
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
	$res = ( new CVC_Api_Client( null, 15 ) )->post( '/api/essay-exams', array( 'essay_set_id' => absint( $_POST['set_id'] ?? 0 ), 'exact' => ! empty( $_POST['exact'] ) ), $token );
	cvc_verify_redirect_if_required( $res, $back );
	// 23/12/2026: thu phí 'essay_exam' - hết số đề miễn phí -> trang gói ôn thi.
	if ( 402 === (int) ( $res['status'] ?? 0 ) && function_exists( 'cvc_paywall_url' ) ) {
		// 24/12/2026: kèm tin + mã vị trí -> trang gói hiện đúng Vé kỳ thi của vị trí này.
		$vt = preg_replace( '/[^A-Za-z0-9._-]/', '', substr( (string) wp_unslash( $_POST['vt'] ?? '' ), 0, 40 ) );
		cvc_redirect_with_notice( cvc_paywall_url( 'essay_exam', $back, 0, absint( $_POST['rid'] ?? 0 ), $vt ), 'info', (string) ( $res['data']['message'] ?? 'Bạn đã làm hết số đề miễn phí trong phòng thi.' ), null );
		return;
	}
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

// 22/12/2026: chép bài viết tay từ ảnh (chuyển tiếp ảnh lên API, không lưu ở WordPress).
add_action( 'wp_ajax_cvc_eg_transcribe', 'cvc_eg_transcribe' );
add_action( 'wp_ajax_nopriv_cvc_eg_transcribe', 'cvc_eg_transcribe' ); // đăng nhập của site là token riêng, không phải tài khoản WP

function cvc_eg_transcribe(): void {
	nocache_headers();
	if ( ! check_ajax_referer( 'cvc_eg_ocr', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn – hãy tải lại trang (bản nháp vẫn được lưu).' ) );
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_send_json_error( array( 'message' => 'Hãy đăng nhập để dùng chức năng chép ảnh.' ) );
	}
	$files = cvc_employer_files_from_request( 'images' );
	if ( ! $files ) {
		wp_send_json_error( array( 'message' => 'Chưa nhận được ảnh. Hãy chọn lại 1–4 ảnh.' ) );
	}
	$res = ( new CVC_Api_Client( null, 170 ) )->post_multipart( '/api/essay-transcribe', array(), array_slice( $files, 0, 4, true ), $token );
	if ( empty( $res['ok'] ) ) {
		wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ) );
	}
	wp_send_json_success( (array) ( $res['data']['data'] ?? array() ) );
}

// 22/12/2026: ghi kết quả thẻ ôn yêu cầu cần đạt (người đã đăng nhập).
add_action( 'wp_ajax_cvc_recall_review', 'cvc_recall_review' );
add_action( 'wp_ajax_nopriv_cvc_recall_review', 'cvc_recall_review' ); // đăng nhập của site là token riêng, không phải tài khoản WP

function cvc_recall_review(): void {
	nocache_headers();
	if ( ! check_ajax_referer( 'cvc_recall', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn.' ) );
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_send_json_error( array( 'message' => 'Chưa đăng nhập.' ) );
	}
	$res = ( new CVC_Api_Client( null, 10 ) )->post( '/api/recall/review', array( 'topic_id' => absint( $_POST['topic_id'] ?? 0 ), 'result' => sanitize_key( wp_unslash( (string) ( $_POST['result'] ?? '' ) ) ) ), $token );
	empty( $res['ok'] ) ? wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ) ) : wp_send_json_success( (array) ( $res['data']['data'] ?? array() ) );
}

// 22/12/2026: tham gia / dừng lộ trình 21 ngày qua email.
add_action( 'admin_post_cvc_rm_join', 'cvc_rm_join' );
add_action( 'admin_post_nopriv_cvc_rm_join', 'cvc_rm_join' ); // đăng nhập của site là token riêng, không phải tài khoản WP
add_action( 'admin_post_cvc_rm_leave', 'cvc_rm_leave' );
add_action( 'admin_post_nopriv_cvc_rm_leave', 'cvc_rm_leave' );

function cvc_rm_join(): void {
	$back = cvc_roadmap_url() . '#nhan-email';
	if ( ! check_admin_referer( 'cvc_rm_join', 'cvc_rm_nonce' ) ) {
		return;
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$level = strtoupper( sanitize_key( wp_unslash( (string) ( $_POST['level'] ?? 'TH' ) ) ) );
	$res   = ( new CVC_Api_Client( null, 15 ) )->post( '/api/essay-roadmap/join', array( 'level' => in_array( $level, array( 'MN', 'TH', 'THCS' ), true ) ? $level : 'TH' ), $token );
	cvc_verify_redirect_if_required( $res, $back );
	if ( empty( $res['ok'] ) ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $res ), null );
		return;
	}
	$warn = (string) ( $res['data']['data']['warning'] ?? '' );
	cvc_redirect_with_notice( $back, '' !== $warn ? 'error' : 'success', (string) ( $res['data']['message'] ?? 'Đã tham gia lộ trình.' ), null );
}

function cvc_rm_leave(): void {
	$back = cvc_roadmap_url() . '#nhan-email';
	if ( ! check_admin_referer( 'cvc_rm_leave', 'cvc_rm_nonce' ) ) {
		return;
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( $token ) {
		( new CVC_Api_Client( null, 15 ) )->post( '/api/essay-roadmap/leave', array(), $token );
	}
	cvc_redirect_with_notice( $back, 'success', 'Đã dừng nhận email lộ trình. Trang lộ trình vẫn dùng được như bình thường.', null );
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
