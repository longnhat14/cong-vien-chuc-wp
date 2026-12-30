<?php
/**
 * Authentication (Phase 10, Phần VIII) - đăng ký/đăng nhập/đăng xuất
 * qua Laravel Sanctum thật (POST /api/auth/register, /api/auth/login,
 * /api/auth/logout, GET /api/auth/me).
 *
 * Token lưu trong 1 cookie HttpOnly (JS KHÔNG đọc được - chống XSS đánh
 * cắp token), Secure khi site chạy HTTPS, SameSite=Lax. WordPress đóng
 * vai trò "confidential client" - đọc token phía server, tự đính kèm
 * header Authorization khi gọi API user-scoped, KHÔNG BAO GIỜ expose
 * token ra HTML/JS.
 *
 * Trạng thái đăng nhập LUÔN xác thực lại qua GET /api/auth/me (memoized
 * 1 lần/request) - không tin bất kỳ cookie/session nào khác ngoài chính
 * token, tránh hiển thị sai trạng thái nếu token đã bị revoke phía
 * backend.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_AUTH_COOKIE = 'cvc_auth_token';

function cvc_auth_token(): ?string {
	$token = $_COOKIE[ CVC_AUTH_COOKIE ] ?? null;

	return is_string( $token ) && '' !== $token ? $token : null;
}

function cvc_set_auth_cookie( string $token, bool $remember = true ): void {
	setcookie(
		CVC_AUTH_COOKIE,
		$token,
		array(
			// 28/10/2026: "Ghi nhớ đăng nhập" bỏ chọn -> cookie phiên (đóng trình duyệt là đăng xuất).
			'expires'  => $remember ? time() + ( 30 * DAY_IN_SECONDS ) : 0,
			'path'     => '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);
	// Cho chính request hiện tại (setcookie chỉ có hiệu lực từ request sau)
	// dùng ngay được token vừa set - cần cho luồng login -> redirect ->
	// trang tiếp theo đọc lại $_COOKIE trong CÙNG lần chuyển hướng nếu có.
	$_COOKIE[ CVC_AUTH_COOKIE ] = $token;
}

function cvc_clear_auth_cookie(): void {
	if ( function_exists( 'cvc_track_set_cookie' ) && ! empty( $_COOKIE['cvc_ta'] ) ) {
		cvc_track_set_cookie( '', time() - HOUR_IN_SECONDS ); // 28/10/2026: bỏ định danh đo hoạt động khi đăng xuất.
	}
	setcookie(
		CVC_AUTH_COOKIE,
		'',
		array(
			'expires'  => time() - HOUR_IN_SECONDS,
			'path'     => '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);
	unset( $_COOKIE[ CVC_AUTH_COOKIE ] );
}

/**
 * User hiện tại (GET /api/auth/me thật) - memoized trong request, trả
 * null nếu chưa đăng nhập HOẶC token không còn hợp lệ (backend trả 401 -
 * tự dọn cookie chết luôn để lần sau khỏi gọi API vô ích).
 *
 * @return array<string, mixed>|null
 */
function cvc_current_user(): ?array {
	static $memo = null;
	static $resolved = false;

	if ( $resolved ) {
		return $memo;
	}

	$resolved = true;
	$token    = cvc_auth_token();

	if ( null === $token ) {
		return null;
	}

	$result = ( new CVC_Api_Client() )->get( '/api/auth/me', array(), $token );

	if ( ! $result['ok'] ) {
		if ( 401 === $result['status'] ) {
			cvc_clear_auth_cookie();
		}
		return null;
	}

	$memo = $result['data']['user'] ?? $result['data'] ?? null;

	return $memo;
}

function cvc_is_logged_in(): bool {
	return null !== cvc_current_user();
}

/**
 * URL nội bộ an toàn để redirect sau login (Phần VIII "preserve intended
 * destination") - CHỈ chấp nhận path nội bộ (bắt đầu bằng '/', không
 * phải '//' - tránh protocol-relative URL trỏ ra ngoài site), tuyệt đối
 * không redirect tới URL do người dùng cung cấp tùy ý (open redirect).
 */
function cvc_safe_redirect_target( ?string $raw ): string {
	if ( empty( $raw ) ) {
		return home_url( '/tai-khoan/' );
	}

	if ( ! str_starts_with( $raw, '/' ) || str_starts_with( $raw, '//' ) ) {
		return home_url( '/tai-khoan/' );
	}

	return home_url( $raw );
}

/**
 * Nhãn lỗi tiếng Việt tự nhiên theo status code (Phần XXI) - KHÔNG hiện
 * raw exception/message kỹ thuật từ backend cho user, trừ lỗi 422 (message
 * validation của Laravel vốn đã viết cho người dùng cuối, tiếng Việt).
 */
function cvc_api_error_message( array $result ): string {
	switch ( $result['status'] ) {
		case 401:
			return 'Email hoặc mật khẩu không đúng, hoặc phiên đăng nhập đã hết hạn.';
		case 403:
			return 'Bạn không có quyền thực hiện thao tác này.';
		case 404:
			return 'Không tìm thấy nội dung yêu cầu.';
		case 422:
			return cvc_extract_validation_message( $result );
		case 429:
			// 22/12/2026: 429 còn dùng cho giới hạn lượt/ngày (phòng thi viết, chấm bài) — giữ thông báo tiếng Việt của backend.
			$m = (string) ( $result['data']['message'] ?? '' );
			if ( '' !== $m && ! preg_match( '/too many|attempts/i', $m ) && preg_match( '/[à-ỹÀ-Ỹđ]/u', $m ) ) {
				return $m;
			}
			return 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít phút.';
		case 402:
			// 27/12/2026: khóa thu phí / hết hạn mức làm thử hôm nay — giữ thông báo tiếng Việt của backend.
			$m = (string) ( $result['data']['message'] ?? '' );
			return '' !== $m ? $m : 'Nội dung này cần Vé kỳ thi hoặc gói ôn thi.';
		case 0:
			return 'Không thể kết nối tới máy chủ, vui lòng thử lại sau.';
		default:
			return 'Đã có lỗi xảy ra, vui lòng thử lại sau.';
	}
}

function cvc_extract_validation_message( array $result ): string {
	$data = $result['data'] ?? null;

	if ( is_array( $data ) && ! empty( $data['errors'] ) && is_array( $data['errors'] ) ) {
		foreach ( $data['errors'] as $messages ) {
			if ( is_array( $messages ) && ! empty( $messages[0] ) ) {
				return (string) $messages[0];
			}
		}
	}

	if ( is_array( $data ) && ! empty( $data['message'] ) ) {
		return (string) $data['message'];
	}

	return 'Dữ liệu chưa hợp lệ, vui lòng kiểm tra lại.';
}

/*
 * ============================================================
 * FORM HANDLERS - admin-post.php, có nonce, hoạt động cho cả user đã
 * đăng nhập WP lẫn khách (nopriv) vì đây là auth CỦA LARAVEL, không phải
 * WP user.
 * ============================================================
 */

add_action( 'admin_post_nopriv_cvc_login', 'cvc_handle_login' );
add_action( 'admin_post_cvc_login', 'cvc_handle_login' );

function cvc_handle_login(): void {
	check_admin_referer( 'cvc_login' );

	$email    = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$password = (string) ( $_POST['password'] ?? '' );
	$cvc_rt   = isset( $_POST['redirect_to'] ) && '' !== $_POST['redirect_to'] ? wp_unslash( $_POST['redirect_to'] ) : ( cvc_intent_get() ?: null ); // 25/12/2026: việc đang dở
	$redirect = cvc_safe_redirect_target( $cvc_rt );

	if ( '' === $email || '' === $password ) {
		cvc_redirect_with_notice( cvc_login_url(), 'error', 'Vui lòng nhập đầy đủ email và mật khẩu.', $redirect );
		return;
	}

	$result = ( new CVC_Api_Client() )->post(
		'/api/auth/login',
		array(
			'email'    => $email,
			'password' => $password,
		)
	);

	if ( ! $result['ok'] ) {
		cvc_redirect_with_notice( cvc_login_url(), 'error', cvc_api_error_message( $result ), $redirect );
		return;
	}

	$token = $result['data']['token'] ?? null;

	if ( empty( $token ) ) {
		cvc_redirect_with_notice( cvc_login_url(), 'error', 'Đăng nhập thất bại, vui lòng thử lại.', $redirect );
		return;
	}

	cvc_set_auth_cookie( (string) $token, ! empty( $_POST['remember'] ) );
	if ( empty( $_POST['redirect_to'] ) && ! empty( $result['data']['user']['employer'] ) ) {
		$redirect = home_url( '/don-vi/' );
	} elseif ( function_exists( 'cvc_partner_login_target' ) ) { // 30/12/2026: giáo viên / cộng tác viên / chuyên gia -> trang làm việc của mình
		$redirect = cvc_partner_login_target( $redirect, is_array( $result['data']['user'] ?? null ) ? $result['data']['user'] : null );
	}
	cvc_intent_forget(); // đã quay lại đúng việc đang dở
	wp_safe_redirect( $redirect );
	exit;
}

/**
 * 30/12/2026 (anh Nhật): màn hình đăng ký có thêm 3 lựa chọn hợp tác chuyên môn.
 * Tài khoản tạo ra vẫn là tài khoản thường (account_type=learner ở backend) – vai trò chỉ quyết định trang hồ sơ
 * người dùng được đưa tới ngay sau khi đăng ký; quản trị kiểm minh chứng rồi mới kích hoạt (luồng duyệt có sẵn).
 * slug = giá trị ?loai= trên /dang-ky/.
 */
function cvc_register_roles(): array {
	return array(
		'giao_vien'     => array(
			'slug'  => 'giao-vien',
			'label' => 'Giáo viên',
			'desc'  => 'Góp ý tập giảng, chấm video, gọi 1-1 – nhận thu nhập theo từng lượt.',
			'icon'  => 'book',
			'path'  => '/ban-lam-viec/ho-so-dang-ky/?vai-tro=giao-vien', // 30/12/2026 hồ sơ 4 bước trong Bàn làm việc
			'next'  => 'hồ sơ giáo viên góp ý giảng dạy',
		),
		'cong_tac_vien' => array(
			'slug'  => 'cong-tac-vien',
			'label' => 'Cộng tác viên',
			'desc'  => 'Thủ khoa, điểm cao vòng 1, chuyên gia nghiệp vụ: hướng dẫn ôn, chấm bài, phỏng vấn thử.',
			'icon'  => 'people',
			'path'  => '/ban-lam-viec/ho-so-dang-ky/?vai-tro=thu-khoa',
			'next'  => 'hồ sơ cộng tác viên (chọn đúng vai trò của bạn trong hồ sơ)',
		),
		'chuyen_gia'    => array(
			'slug'  => 'chuyen-gia',
			'label' => 'Chuyên gia',
			'desc'  => 'Xác minh đáp án theo văn bản pháp luật, nhận huy hiệu chuyên gia.',
			'icon'  => 'shield',
			'path'  => '/dang-ky-chuyen-gia/#dang-ky',
			'next'  => 'hồ sơ chuyên gia xác minh đáp án',
		),
	);
}

add_action( 'admin_post_nopriv_cvc_register', 'cvc_handle_register' );
add_action( 'admin_post_cvc_register', 'cvc_handle_register' );

function cvc_handle_register(): void {
	check_admin_referer( 'cvc_register' );

	$name                  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email                 = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$password              = (string) ( $_POST['password'] ?? '' );
	$password_confirmation = (string) ( $_POST['password_confirmation'] ?? '' );
	$type                  = 'employer' === ( $_POST['account_type'] ?? '' ) ? 'employer' : 'learner';
	$roles                 = cvc_register_roles(); // 30/12/2026: giáo viên / cộng tác viên / chuyên gia = tài khoản thường + đưa tới trang hồ sơ.
	$role                  = sanitize_key( (string) ( $_POST['account_type'] ?? '' ) );
	$role                  = isset( $roles[ $role ] ) ? $role : '';
	$agree                 = ! empty( $_POST['agree_terms'] );

	$body = array(
		'name'                  => $name,
		'email'                 => $email,
		'password'              => $password,
		'password_confirmation' => $password_confirmation,
		'account_type'          => $type,
		'terms'                 => $agree ? '1' : '0',
	);
	$old  = array( 'name' => $name, 'email' => $email, 'account_type' => '' !== $role ? $role : $type, 'agree_terms' => $agree );
	// 25/12/2026: trang cần quay lại sau khi đăng ký (ô ẩn, hoặc cookie việc đang dở).
	$intent = cvc_intent_clean( isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : '' );
	if ( '' === $intent ) {
		$intent = cvc_intent_get();
	}
	if ( '' !== $role ) {
		$intent = cvc_intent_clean( $roles[ $role ]['path'] ); // vai trò người dùng vừa chọn thắng trang đang dở
	}
	$reg_back = static function () use ( $type, $intent, $role, $roles ): string {
		if ( '' !== $role ) {
			return add_query_arg( 'loai', $roles[ $role ]['slug'], cvc_register_url() );
		}
		$u = cvc_register_url( '' !== $intent ? $intent : null );
		return 'employer' === $type ? add_query_arg( 'loai', 'don-vi', $u ) : $u;
	};

	// 28/10/2026: bắt buộc đồng ý Chính sách bảo mật + Điều khoản sử dụng.
	if ( ! $agree ) {
		cvc_flash_old_input( $old );
		cvc_redirect_with_notice( $reg_back(), 'error', 'Vui lòng đồng ý với Chính sách bảo mật và Điều khoản sử dụng để đăng ký.', null );
		return;
	}

	if ( 'employer' === $type ) {
		$raw = isset( $_POST['employer'] ) && is_array( $_POST['employer'] ) ? wp_unslash( $_POST['employer'] ) : array();
		$emp = array();
		foreach ( array( 'name', 'sector', 'province_id', 'phone', 'website', 'address', 'tax_code' ) as $k ) {
			$v = sanitize_text_field( (string) ( $raw[ $k ] ?? '' ) );
			if ( '' !== $v ) {
				$emp[ $k ] = 'province_id' === $k ? (int) $v : ( 'website' === $k ? esc_url_raw( $v ) : $v );
			}
		}
		$emp['sector']    = ( $emp['sector'] ?? '' ) === 'private' ? 'private' : 'public';
		$body['employer'] = $emp;
		$old['employer']  = $emp;
	}

	if ( function_exists( 'cvc_track_signup_fields' ) ) {
		$body += cvc_track_signup_fields(); // 28/10/2026: nguồn đến lần đầu.
	}
	if ( '' !== $role ) { // 30/12/2026: lưu vai trò đã chọn (users.signup_intent) để lần đăng nhập sau vẫn đưa về đúng trang hồ sơ
		$body['signup_intent'] = $roles[ $role ]['path'];
	}
	$result = ( new CVC_Api_Client() )->post( '/api/auth/register', $body );

	if ( ! $result['ok'] ) {
		cvc_flash_old_input( $old );
		cvc_redirect_with_notice( $reg_back(), 'error', cvc_api_error_message( $result ), null );
		return;
	}

	$token = $result['data']['token'] ?? null;

	if ( empty( $token ) ) {
		// Backend đăng ký thành công nhưng không cấp token luôn (thiết kế
		// khác) - đưa người dùng sang trang đăng nhập thay vì coi là lỗi.
		cvc_redirect_with_notice( cvc_login_url(), 'success', 'Đăng ký thành công, vui lòng đăng nhập.', '' !== $intent ? $intent : null );
		return;
	}

	cvc_set_auth_cookie( (string) $token );

	if ( 'employer' === $type ) {
		delete_transient( 'cvc_employer_public_settings' );
		$sent = (string) ( $result['data']['verify_code_sent_to'] ?? '' );
		$msg  = '' !== $sent
			? 'Đã tạo tài khoản đơn vị. Mã xác minh 6 số vừa gửi tới ' . $sent . ' — nhập mã bên dưới để xác minh đơn vị ngay.'
			: 'Đã tạo tài khoản đơn vị. Bước cuối: xác minh đơn vị bằng email công vụ hoặc giấy giới thiệu có dấu.';
		cvc_redirect_with_notice( home_url( '/don-vi/xac-minh/' ), 'success', $msg, null );
		return;
	}

	if ( '' !== $role ) {
		cvc_intent_forget();
		cvc_redirect_with_notice( home_url( $intent ), 'success', 'Đã tạo tài khoản. Bước tiếp theo: điền ' . $roles[ $role ]['next'] . ' (khoảng 3 phút). Công Viên Chức kiểm minh chứng rồi mới kích hoạt vai trò – trong lúc chờ, bạn vẫn dùng tài khoản này để ôn thi như mọi thí sinh.', null );
		return;
	}
	if ( '' !== $intent ) {
		cvc_intent_forget();
		cvc_redirect_with_notice( home_url( $intent ), 'success', 'Đã tạo tài khoản. Bạn tiếp tục ngay tại đây – không cần làm lại từ đầu.', null );
		return;
	}
	wp_safe_redirect( home_url( '/tai-khoan/' ) );
	exit;
}

/**
 * Giữ lại dữ liệu form đăng ký (không gồm mật khẩu) qua 1 lần chuyển trang khi lỗi.
 * Lưu transient theo khóa ngẫu nhiên trong cookie ngắn hạn - không đặt dữ liệu cá nhân vào cookie.
 */
function cvc_flash_old_input( array $data ): void {
	$key = wp_generate_password( 20, false );
	set_transient( 'cvc_old_' . $key, $data, 5 * MINUTE_IN_SECONDS );
	setcookie( 'cvc_old', $key, array( 'expires' => time() + 5 * MINUTE_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
}

/** Đọc (1 lần) dữ liệu form đã lưu bởi cvc_flash_old_input(). */
function cvc_consume_old_input(): array {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$cache = array();
	$key   = isset( $_COOKIE['cvc_old'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) $_COOKIE['cvc_old'] ) : '';
	if ( '' !== $key ) {
		$val   = get_transient( 'cvc_old_' . $key );
		$cache = is_array( $val ) ? $val : array();
		delete_transient( 'cvc_old_' . $key );
		setcookie( 'cvc_old', '', array( 'expires' => time() - HOUR_IN_SECONDS, 'path' => '/' ) );
	}

	return $cache;
}

/*
 * Quên / đặt lại mật khẩu (Phase 12) - backend gửi email chứa link về
 * /dat-lai-mat-khau/?token=...&email=... Nếu backend báo chưa cấu hình mail
 * (503) thì hiện đúng thông báo đó, không giả vờ "đã gửi".
 */
add_action( 'admin_post_nopriv_cvc_forgot_password', 'cvc_handle_forgot_password' );
add_action( 'admin_post_cvc_forgot_password', 'cvc_handle_forgot_password' );

function cvc_handle_forgot_password(): void {
	check_admin_referer( 'cvc_forgot_password' );

	$email  = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$result = ( new CVC_Api_Client() )->post( '/api/auth/forgot-password', array( 'email' => $email ) );

	if ( ! $result['ok'] ) {
		$message = 503 === (int) $result['status'] && ! empty( $result['data']['message'] )
			? (string) $result['data']['message']
			: cvc_api_error_message( $result );
		cvc_redirect_with_notice( cvc_forgot_password_url(), 'error', $message, null );
		return;
	}

	cvc_redirect_with_notice(
		cvc_forgot_password_url(),
		'success',
		(string) ( $result['data']['message'] ?? 'Nếu email này đã đăng ký, bạn sẽ nhận được thư hướng dẫn đặt lại mật khẩu.' ),
		null
	);
}

add_action( 'admin_post_nopriv_cvc_reset_password', 'cvc_handle_reset_password' );
add_action( 'admin_post_cvc_reset_password', 'cvc_handle_reset_password' );

function cvc_handle_reset_password(): void {
	check_admin_referer( 'cvc_reset_password' );

	$token = sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );

	$result = ( new CVC_Api_Client() )->post(
		'/api/auth/reset-password',
		array(
			'token'                 => $token,
			'email'                 => $email,
			'password'              => (string) ( $_POST['password'] ?? '' ),
			'password_confirmation' => (string) ( $_POST['password_confirmation'] ?? '' ),
		)
	);

	if ( ! $result['ok'] ) {
		$back = add_query_arg(
			array(
				'token' => rawurlencode( $token ),
				'email' => rawurlencode( $email ),
			),
			cvc_reset_password_url()
		);
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $result ), null );
		return;
	}

	// Backend đã thu hồi mọi phiên cũ - xóa luôn cookie phía WordPress.
	cvc_clear_auth_cookie();
	cvc_redirect_with_notice( cvc_login_url(), 'success', (string) ( $result['data']['message'] ?? 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập.' ), null );
}

add_action( 'admin_post_nopriv_cvc_logout', 'cvc_handle_logout' );
add_action( 'admin_post_cvc_logout', 'cvc_handle_logout' );

function cvc_handle_logout(): void {
	check_admin_referer( 'cvc_logout' );

	$token = cvc_auth_token();

	if ( null !== $token ) {
		// Best-effort - kể cả khi API logout lỗi (token đã hết hạn từ
		// trước chẳng hạn), vẫn phải xóa cookie phía WordPress để không
		// kẹt trạng thái "tưởng đã đăng nhập".
		( new CVC_Api_Client() )->post( '/api/auth/logout', array(), $token );
	}

	cvc_clear_auth_cookie();
	wp_safe_redirect( home_url( '/' ) );
	exit;
}

/**
 * Lưu tạm thông báo (lỗi/thành công) qua 1 cookie ngắn hạn (session-style,
 * KHÔNG dùng PHP native session - WordPress không bật session mặc định và
 * bật thêm dễ xung đột plugin cache) để hiện lại sau redirect (Post/Redirect/
 * Get - tránh resubmit form khi refresh). Xóa ngay sau khi đọc 1 lần.
 */
function cvc_redirect_with_notice( string $base_url, string $type, string $message, ?string $redirect_to ): void {
	setcookie(
		'cvc_notice',
		wp_json_encode( array( 'type' => $type, 'message' => $message ) ),
		array(
			'expires'  => time() + MINUTE_IN_SECONDS,
			'path'     => '/',
			'secure'   => is_ssl(),
			'httponly' => false, // Chỉ đọc lại bằng PHP ngay request sau, nhưng không chứa gì nhạy cảm (chỉ message hiển thị).
			'samesite' => 'Lax',
		)
	);

	$url = $base_url;
	if ( $redirect_to ) {
		$url = add_query_arg( 'redirect_to', rawurlencode( wp_make_link_relative( $redirect_to ) ), $url );
	}

	wp_safe_redirect( $url );
	exit;
}

/**
 * @return array{type: string, message: string}|null
 */
function cvc_consume_notice(): ?array {
	if ( empty( $_COOKIE['cvc_notice'] ) ) {
		return null;
	}

	$decoded = json_decode( wp_unslash( $_COOKIE['cvc_notice'] ), true );
	setcookie( 'cvc_notice', '', array( 'expires' => time() - HOUR_IN_SECONDS, 'path' => '/' ) );
	unset( $_COOKIE['cvc_notice'] );

	if ( ! is_array( $decoded ) || empty( $decoded['message'] ) ) {
		return null;
	}

	return array(
		'type'    => (string) ( $decoded['type'] ?? 'error' ),
		'message' => (string) $decoded['message'],
	);
}

function cvc_login_url( ?string $redirect_to = null ): string {
	$url = home_url( '/dang-nhap/' );

	if ( $redirect_to ) {
		$url = add_query_arg( 'redirect_to', rawurlencode( wp_make_link_relative( $redirect_to ) ), $url );
	}

	return $url;
}

function cvc_register_url( ?string $redirect_to = null ): string {
	$url = home_url( '/dang-ky/' );
	if ( $redirect_to ) {
		$url = add_query_arg( 'redirect_to', rawurlencode( wp_make_link_relative( $redirect_to ) ), $url );
	}
	return $url;
}

/**
 * 25/12/2026 – Giữ "việc đang làm dở" qua đăng nhập / đăng ký (lỗi: người mới bấm "Đăng nhập để đăng ký cộng tác viên / mua Vé",
 * sang Đăng ký thì mất trang cần quay lại, đăng ký xong bị đưa về /tai-khoan/). Lưu đường dẫn nội bộ vào cookie 2 giờ.
 */
function cvc_intent_clean( ?string $raw ): string {
	$raw = trim( (string) $raw );
	if ( '' === $raw || ! str_starts_with( $raw, '/' ) || str_starts_with( $raw, '//' ) || preg_match( '#^/(dang-nhap|dang-ky|dang-xuat|quen-mat-khau)(/|\?|$)#', $raw ) ) {
		return '';
	}
	return substr( $raw, 0, 300 );
}

function cvc_intent_remember( ?string $raw ): void {
	$path = cvc_intent_clean( $raw );
	if ( '' === $path || headers_sent() ) {
		return;
	}
	setcookie( 'cvc_intent', $path, array( 'expires' => time() + 2 * HOUR_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	$_COOKIE['cvc_intent'] = $path;
}

function cvc_intent_get(): string {
	return cvc_intent_clean( isset( $_COOKIE['cvc_intent'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['cvc_intent'] ) ) : '' );
}

function cvc_intent_forget(): void {
	if ( isset( $_COOKIE['cvc_intent'] ) && ! headers_sent() ) {
		setcookie( 'cvc_intent', '', array( 'expires' => time() - 3600, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
	unset( $_COOKIE['cvc_intent'] );
}

/** Nhãn việc đang dở theo đường dẫn (hiện ở trang tài khoản). */
function cvc_intent_label( string $path ): string {
	$map = array(
		'#^/dang-ky-giao-vien-gop-y#'          => 'hồ sơ cộng tác viên (giáo viên góp ý / thủ khoa hướng dẫn)',
		'#^/ban-lam-viec/ho-so-dang-ky#'      => 'hồ sơ cộng tác viên (giáo viên góp ý / thủ khoa / chuyên gia)', // 30/12/2026
		'#^/tuyen-dung/cong-tac-vien#'         => 'đăng ký cộng tác viên Công Viên Chức',
		'#^/dang-ky-chuyen-gia#'               => 'hồ sơ chuyên gia xác minh đáp án',
		'#^/goi-on-thi#'                       => 'chọn gói ôn thi',
		'#^/tuyen-dung/#'                      => 'tin tuyển dụng bạn đang xem (Vé kỳ thi, Tủ sách, đề luyện)',
		'#^/tai-lieu/#'                        => 'tài liệu bạn đang đọc',
		'#^/(thi-trac-nghiem|de-thi-thu-tu-luan)/#' => 'đề thi bạn đang làm',
	);
	foreach ( $map as $re => $label ) {
		if ( preg_match( $re, $path ) ) {
			return $label;
		}
	}
	return 'trang bạn đang xem trước khi đăng nhập';
}

function cvc_forgot_password_url(): string {
	return home_url( '/quen-mat-khau/' );
}

function cvc_reset_password_url(): string {
	return home_url( '/dat-lai-mat-khau/' );
}

function cvc_logout_url(): string {
	return wp_nonce_url( admin_url( 'admin-post.php?action=cvc_logout' ), 'cvc_logout' );
}

/**
 * Bắt buộc đăng nhập cho 1 trang - gọi ở đầu template trước get_header().
 * Redirect kèm intended destination (URL hiện tại) để quay lại đúng chỗ
 * sau khi login thành công (Phần VIII).
 */
function cvc_require_login(): void {
	if ( cvc_is_logged_in() ) {
		return;
	}

	$current = ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '/' );
	wp_safe_redirect( cvc_login_url( $current ) );
	exit;
}
