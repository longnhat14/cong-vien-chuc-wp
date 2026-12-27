<?php
/**
 * Form action handlers cho dashboard /tai-khoan/ (Phase 10) - tất cả theo
 * Post/Redirect/Get qua admin-post.php, giống pattern login/register/logout
 * ở inc/auth.php: nonce riêng từng action, KHÔNG BAO GIỜ tự chế ownership -
 * chỉ forward id + payload, để chính Laravel 403/422 khi sai (Phần XV -
 * "backend luôn là authority", không lặp lại business rule ở WP).
 *
 * Mọi handler bắt đầu bằng cvc_require_login_or_die() - hành động dashboard
 * không có nhánh "khách" (khác login/register/logout ở auth.php vốn có
 * nopriv vì chính là hành động ĐĂNG NHẬP).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trả về token hiện tại hoặc chặn luôn (dùng ở đầu mỗi handler dashboard -
 * KHÔNG có phiên bản nopriv cho các action này, nên về lý thuyết WP sẽ tự
 * trả "-1"/403 nếu gọi khi chưa đăng nhập WP; nhưng auth ở đây là của
 * LARAVEL - token cookie hết hạn vẫn có thể gọi được URL nếu ai đó biết -
 * nên vẫn phải tự kiểm tra token thật, không dựa vào is_user_logged_in()
 * của WordPress).
 */
function cvc_require_token_or_die(): string {
	$token = cvc_auth_token();

	if ( null === $token || ! cvc_is_logged_in() ) {
		wp_safe_redirect( cvc_login_url() );
		exit;
	}

	return $token;
}

/*
 * ============================================================
 * GOALS
 * ============================================================
 */

/*
 * admin_post_{action} CHỈ fire cho WP user đã đăng nhập; admin_post_nopriv_
 * {action} mới fire cho khách. User thật của platform KHÔNG BAO GIỜ đăng
 * nhập WordPress core (auth hoàn toàn qua Laravel, xem inc/auth.php) - với
 * WP, họ luôn là "khách". Thiếu nhánh nopriv nghĩa là handler không bao giờ
 * chạy được cho user thật (chỉ wp_die('', 400) rỗng) - PHẢI đăng ký cả 2 ở
 * MỌI action trong file này, giống pattern đã dùng đúng ở inc/auth.php.
 */
add_action( 'admin_post_nopriv_cvc_goal_save', 'cvc_handle_goal_save' );
add_action( 'admin_post_cvc_goal_save', 'cvc_handle_goal_save' );

function cvc_handle_goal_save(): void {
	check_admin_referer( 'cvc_goal_save' );
	$token = cvc_require_token_or_die();

	$goalId = isset( $_POST['goal_id'] ) ? absint( $_POST['goal_id'] ) : 0;

	$payload = array();
	foreach ( array( 'title', 'notes' ) as $field ) {
		if ( isset( $_POST[ $field ] ) ) {
			$payload[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
		}
	}
	foreach ( array( 'province_id', 'agency_id', 'position_id', 'exam_id', 'recruitment_id' ) as $field ) {
		if ( isset( $_POST[ $field ] ) && '' !== $_POST[ $field ] ) {
			$payload[ $field ] = absint( $_POST[ $field ] );
		}
	}

	$service = new CVC_Goal_Service();
	$result  = $goalId > 0 ? $service->update( $goalId, $payload, $token ) : $service->create( $payload, $token );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( cvc_account_url( 'goals' ), 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice( cvc_account_url( 'goals' ), 'success', $goalId > 0 ? 'Đã cập nhật mục tiêu.' : 'Đã tạo mục tiêu mới.', null );
}

add_action( 'admin_post_nopriv_cvc_goal_transition', 'cvc_handle_goal_transition' );
add_action( 'admin_post_cvc_goal_transition', 'cvc_handle_goal_transition' );

function cvc_handle_goal_transition(): void {
	check_admin_referer( 'cvc_goal_transition' );
	$token = cvc_require_token_or_die();

	$goalId     = absint( $_POST['goal_id'] ?? 0 );
	$transition = sanitize_key( wp_unslash( $_POST['transition'] ?? '' ) );
	$allowed    = array( 'activate', 'pause', 'resume', 'complete', 'archive' );

	if ( 0 === $goalId || ! in_array( $transition, $allowed, true ) ) {
		cvc_redirect_with_notice( cvc_account_url( 'goals' ), 'error', 'Thao tác không hợp lệ.', null );
		return;
	}

	$service = new CVC_Goal_Service();
	$result  = $service->$transition( $goalId, $token );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( cvc_account_url( 'goals' ), 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice( cvc_account_url( 'goals' ), 'success', 'Đã cập nhật trạng thái mục tiêu.', null );
}

/*
 * ============================================================
 * LEARNING PATH
 * ============================================================
 */

add_action( 'admin_post_nopriv_cvc_learning_path_generate', 'cvc_handle_learning_path_generate' );
add_action( 'admin_post_cvc_learning_path_generate', 'cvc_handle_learning_path_generate' );

function cvc_handle_learning_path_generate(): void {
	check_admin_referer( 'cvc_learning_path_generate' );
	$token = cvc_require_token_or_die();

	$goalId = absint( $_POST['exam_goal_id'] ?? 0 );

	if ( 0 === $goalId ) {
		cvc_redirect_with_notice( cvc_account_url( 'learning-path' ), 'error', 'Vui lòng chọn mục tiêu.', null );
		return;
	}

	$result = ( new CVC_Learning_Path_Service() )->generate( $goalId, $token );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( cvc_account_url( 'learning-path' ), 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice( cvc_account_url( 'learning-path' ), 'success', $result['data']['message'] ?? 'Đã sinh lộ trình học tập.', null );
}

/*
 * ============================================================
 * BOOKMARKS
 * ============================================================
 */

add_action( 'admin_post_nopriv_cvc_learning_path_item_status', 'cvc_handle_learning_path_item_status' );
add_action( 'admin_post_cvc_learning_path_item_status', 'cvc_handle_learning_path_item_status' );

/**
 * Cập nhật tiến độ 1 bước lộ trình - Post/Redirect/Get, quay lại đúng
 * lộ trình đang xem (?path_id=).
 */
function cvc_handle_learning_path_item_status(): void {
	check_admin_referer( 'cvc_learning_path_item_status' );
	$token = cvc_require_token_or_die();

	$pathId  = absint( $_POST['path_id'] ?? 0 );
	$itemId  = absint( $_POST['item_id'] ?? 0 );
	$status  = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );
	$back    = add_query_arg( 'path_id', $pathId, cvc_account_url( 'learning-path' ) );
	$allowed = array( 'pending', 'in_progress', 'completed', 'skipped' );

	if ( 0 === $pathId || 0 === $itemId || ! in_array( $status, $allowed, true ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Thao tác không hợp lệ.', null );
		return;
	}

	$result = ( new CVC_Learning_Path_Service() )->updateItemStatus( $pathId, $itemId, $status, $token );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice( $back, 'success', 'Đã cập nhật tiến độ.', null );
}

add_action( 'admin_post_nopriv_cvc_bookmark_add', 'cvc_handle_bookmark_add' );
add_action( 'admin_post_cvc_bookmark_add', 'cvc_handle_bookmark_add' );

function cvc_handle_bookmark_add(): void {
	check_admin_referer( 'cvc_bookmark_add' );
	$token = cvc_require_token_or_die();

	$type = sanitize_key( wp_unslash( $_POST['type'] ?? '' ) );
	$id   = absint( $_POST['id'] ?? 0 );
	$back = cvc_safe_redirect_target( isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : null );

	if ( ! in_array( $type, CVC_Bookmark_Service::VALID_TYPES, true ) || 0 === $id ) {
		cvc_redirect_with_notice( $back, 'error', 'Không thể lưu mục này.', null );
		return;
	}

	$result = ( new CVC_Bookmark_Service() )->store( $type, $id, $token );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice( $back, 'success', 'Đã lưu vào danh sách đánh dấu.', null );
}

add_action( 'admin_post_nopriv_cvc_bookmark_remove', 'cvc_handle_bookmark_remove' );
add_action( 'admin_post_cvc_bookmark_remove', 'cvc_handle_bookmark_remove' );

function cvc_handle_bookmark_remove(): void {
	check_admin_referer( 'cvc_bookmark_remove' );
	$token = cvc_require_token_or_die();

	$bookmarkId = absint( $_POST['bookmark_id'] ?? 0 );
	$back       = cvc_safe_redirect_target( isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : null );

	if ( 0 === $bookmarkId ) {
		cvc_redirect_with_notice( $back, 'error', 'Không tìm thấy mục đánh dấu.', null );
		return;
	}

	$result = ( new CVC_Bookmark_Service() )->destroy( $bookmarkId, $token );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice( $back, 'success', 'Đã bỏ đánh dấu.', null );
}

/*
 * ============================================================
 * RECRUITMENT MATCH
 * ============================================================
 */

add_action( 'admin_post_nopriv_cvc_match_transition', 'cvc_handle_match_transition' );
add_action( 'admin_post_cvc_match_transition', 'cvc_handle_match_transition' );

function cvc_handle_match_transition(): void {
	check_admin_referer( 'cvc_match_transition' );
	$token = cvc_require_token_or_die();

	$matchId    = absint( $_POST['match_id'] ?? 0 );
	$transition = sanitize_key( wp_unslash( $_POST['transition'] ?? '' ) );
	$allowed    = array(
		'seen'       => 'markSeen',
		'dismiss'    => 'dismiss',
		'interested' => 'interested',
	);

	if ( 0 === $matchId || ! isset( $allowed[ $transition ] ) ) {
		cvc_redirect_with_notice( cvc_account_url( 'recruitment-matches' ), 'error', 'Thao tác không hợp lệ.', null );
		return;
	}

	$method = $allowed[ $transition ];
	$result = ( new CVC_Recruitment_Match_Service() )->$method( $matchId, $token );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( cvc_account_url( 'recruitment-matches' ), 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice( cvc_account_url( 'recruitment-matches' ), 'success', 'Đã cập nhật.', null );
}

/*
 * ============================================================
 * NOTIFICATIONS
 * ============================================================
 */

add_action( 'admin_post_nopriv_cvc_notification_read', 'cvc_handle_notification_read' );
add_action( 'admin_post_cvc_notification_read', 'cvc_handle_notification_read' );

function cvc_handle_notification_read(): void {
	check_admin_referer( 'cvc_notification_read' );
	$token = cvc_require_token_or_die();

	$id = sanitize_text_field( wp_unslash( $_POST['notification_id'] ?? '' ) );

	if ( '' !== $id ) {
		( new CVC_Notification_Service() )->markRead( $id, $token );
	}

	wp_safe_redirect( cvc_account_url( 'notifications' ) );
	exit;
}

add_action( 'admin_post_nopriv_cvc_notification_read_all', 'cvc_handle_notification_read_all' );
add_action( 'admin_post_cvc_notification_read_all', 'cvc_handle_notification_read_all' );

function cvc_handle_notification_read_all(): void {
	check_admin_referer( 'cvc_notification_read_all' );
	$token = cvc_require_token_or_die();

	( new CVC_Notification_Service() )->markAllRead( $token );

	cvc_redirect_with_notice( cvc_account_url( 'notifications' ), 'success', 'Đã đánh dấu tất cả đã đọc.', null );
}

add_action( 'admin_post_nopriv_cvc_email_prefs', 'cvc_handle_email_prefs' );
add_action( 'admin_post_cvc_email_prefs', 'cvc_handle_email_prefs' );

/** Email muốn nhận (27/10/2026). */
function cvc_handle_email_prefs(): void {
	check_admin_referer( 'cvc_email_prefs' );
	$token  = cvc_require_token_or_die();
	$back   = cvc_account_url( 'notifications' ) . '#email';
	$result = ( new CVC_Api_Client( null, 10 ) )->put(
		'/api/me/email-preferences',
		array(
			'digest'       => ! empty( $_POST['digest'] ),
			'reminder'     => ! empty( $_POST['reminder'] ),
			'unsubscribed' => ! empty( $_POST['unsubscribed'] ),
			// 11/12/2026: nhịp, ngày nhận bản tin, tạm dừng
			'cadence'       => in_array( (string) ( $_POST['cadence'] ?? '' ), array( 'normal', 'twice', 'important' ), true ) ? (string) $_POST['cadence'] : 'normal', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			'preferred_dow' => min( 7, absint( $_POST['preferred_dow'] ?? 0 ) ),
			'pause_days'    => ! empty( $_POST['pause30'] ) ? 30 : 0,
		),
		$token
	);
	if ( empty( $result['ok'] ) ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $result ), null );
	}
	cvc_redirect_with_notice( $back, 'success', 'Đã lưu lựa chọn email.', null );
}

/*
 * ============================================================
 * PROFILE
 * ============================================================
 */

add_action( 'admin_post_nopriv_cvc_profile_update', 'cvc_handle_profile_update' );
add_action( 'admin_post_cvc_profile_update', 'cvc_handle_profile_update' );

function cvc_handle_profile_update(): void {
	check_admin_referer( 'cvc_profile_update' );
	$token = cvc_require_token_or_die();

	$payload = array();
	foreach ( array( 'name', 'display_name', 'avatar_url', 'phone', 'bio' ) as $field ) {
		if ( isset( $_POST[ $field ] ) ) {
			$payload[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
		}
	}
	if ( isset( $_POST['province_id'] ) && '' !== $_POST['province_id'] ) {
		$payload['province_id'] = absint( $_POST['province_id'] );
	}
	if ( isset( $_POST['leaderboard_visibility'] ) ) {
		$vis                               = sanitize_key( wp_unslash( $_POST['leaderboard_visibility'] ) );
		$payload['leaderboard_visibility'] = in_array( $vis, array( 'full', 'initials', 'hidden' ), true ) ? $vis : 'full';
	}
	// 11/11/2026: đồng ý hiện ảnh + tên trên trang Vinh danh (form "Bảng xếp hạng & vinh danh").
	if ( isset( $_POST['fame_form'] ) ) {
		$payload['fame_consent'] = ! empty( $_POST['fame_consent'] );
	}
	$back = cvc_account_url( 'profile' ) . ( isset( $_POST['fame_form'] ) ? '#hien-thi' : '' );

	$result = ( new CVC_Profile_Service() )->update( $payload, $token );
	if ( function_exists( 'cvc_auth_refresh_user_cache' ) ) {
		cvc_auth_refresh_user_cache();
	}

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice( $back, 'success', 'Đã cập nhật hồ sơ.', null );
}

add_action( 'admin_post_nopriv_cvc_profile_change_password', 'cvc_handle_profile_change_password' );
add_action( 'admin_post_cvc_profile_change_password', 'cvc_handle_profile_change_password' );

function cvc_handle_profile_change_password(): void {
	check_admin_referer( 'cvc_profile_change_password' );
	$token = cvc_require_token_or_die();

	$current      = (string) ( $_POST['current_password'] ?? '' );
	$new          = (string) ( $_POST['new_password'] ?? '' );
	$confirmation = (string) ( $_POST['new_password_confirmation'] ?? '' );

	$result = ( new CVC_Profile_Service() )->changePassword( $current, $new, $confirmation, $token );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( cvc_account_url( 'security' ), 'error', cvc_api_error_message( $result ), null );
		return;
	}

	// Backend thu hồi toàn bộ token sau đổi mật khẩu (Phần V ProfileController)
	// - cookie hiện tại đã chết, phải xóa để không kẹt trạng thái tưởng còn
	// đăng nhập, buộc đăng nhập lại bằng mật khẩu mới.
	cvc_clear_auth_cookie();
	cvc_redirect_with_notice( cvc_login_url(), 'success', 'Đã đổi mật khẩu, vui lòng đăng nhập lại.', null );
}

/*
 * ============================================================
 * EXAM ATTEMPT - start (answer/submit là AJAX, xem inc/exam.php)
 * ============================================================
 */

add_action( 'admin_post_nopriv_cvc_exam_start', 'cvc_handle_exam_start' );
add_action( 'admin_post_cvc_exam_start', 'cvc_handle_exam_start' );

function cvc_handle_exam_start(): void {
	check_admin_referer( 'cvc_exam_start' );
	$token = cvc_require_token_or_die();

	$examId = absint( $_POST['exam_id'] ?? 0 );
	// Chế độ (19/10/2026): practice = Ôn tập (xem đáp án sau từng câu), còn lại = Thi thật (tính giờ, ẩn đáp án).
	$mode   = 'practice' === sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) ) ? 'practice' : 'exam';

	if ( 0 === $examId ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	$result = ( new CVC_Exam_Attempt_Service() )->start( $examId, $mode, $token );
	cvc_verify_redirect_if_required( $result, cvc_exam_url_from_id( $examId ) );

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( cvc_exam_url_from_id( $examId ), 'error', cvc_api_error_message( $result ), null );
		return;
	}

	$attemptId = $result['data']['data']['id'] ?? null;

	if ( null === $attemptId ) {
		cvc_redirect_with_notice( home_url( '/' ), 'error', 'Không thể bắt đầu làm bài, vui lòng thử lại.', null );
		return;
	}

	// Đang có lượt làm dở ở chế độ khác: mở lại lượt đó kèm thông báo.
	$message = (string) ( $result['data']['message'] ?? '' );
	if ( false !== mb_strpos( $message, 'làm dở' ) ) {
		cvc_redirect_with_notice( cvc_exam_attempt_url( (int) $attemptId ), 'info', $message, null );
		return;
	}

	wp_safe_redirect( cvc_exam_attempt_url( (int) $attemptId ) );
	exit;
}

/**
 * exam_id thô không đủ để build URL đẹp (cần slug) - lỗi start() hiếm khi
 * xảy ra (chỉ khi đề chưa publish/chưa có câu hỏi), nên fallback về trang
 * chủ kèm thông báo là đủ, không cần tra cứu thêm slug chỉ để redirect lỗi.
 */
function cvc_exam_url_from_id( int $examId ): string {
	// 27/12/2026: lỗi bắt đầu làm bài (VD hết hạn mức làm thử hôm nay) -> quay lại đúng trang đề đang xem.
	$ref = wp_get_referer();

	return $ref ? wp_validate_redirect( $ref, home_url( '/' ) ) : home_url( '/' );
}

/*
 * ============================================================
 * NEWSLETTER (footer.php - hiện trên MỌI trang)
 * ============================================================
 */

/*
 * Khác Goals/Bookmarks/... (luôn cần đăng nhập), form newsletter ở footer
 * hiện cho CẢ khách lẫn user đã đăng nhập, và endpoint Laravel
 * /api/newsletter/subscribe là public - KHÔNG cần token. Vẫn đăng ký đủ
 * 2 nhánh nopriv/priv như mọi action khác trong file này (Phần XV).
 * Redirect về đúng trang đã submit (wp_get_referer()) vì form xuất hiện
 * ở mọi URL, không có 1 trang "trang chủ của tính năng" cố định.
 */
add_action( 'admin_post_nopriv_cvc_newsletter_subscribe', 'cvc_handle_newsletter_subscribe' );
add_action( 'admin_post_cvc_newsletter_subscribe', 'cvc_handle_newsletter_subscribe' );

function cvc_handle_newsletter_subscribe(): void {
	check_admin_referer( 'cvc_newsletter_subscribe' );

	$redirect_to = wp_get_referer() ?: home_url( '/' );
	$email       = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

	if ( '' === $email || ! is_email( $email ) ) {
		cvc_redirect_with_notice( $redirect_to, 'error', 'Vui lòng nhập một địa chỉ email hợp lệ.', null );
		return;
	}

	$result = ( new CVC_Newsletter_Service() )->subscribe(
		array(
			'email'  => $email,
			'source' => in_array( sanitize_key( wp_unslash( $_POST['source'] ?? '' ) ), array( 'courses_coming_soon' ), true ) ? 'courses_coming_soon' : 'homepage_footer',
		)
	);

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( $redirect_to, 'error', cvc_api_error_message( $result ), null );
		return;
	}

	cvc_redirect_with_notice(
		$redirect_to,
		'success',
		$result['data']['message'] ?? 'Đăng ký nhận bản tin thành công.',
		null
	);
}
