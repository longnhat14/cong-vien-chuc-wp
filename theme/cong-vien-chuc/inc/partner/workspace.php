<?php
/**
 * 26/12/2026 – Không gian cộng tác viên (/tai-khoan/cong-tac-vien/): trang làm việc của giáo viên góp ý và thủ khoa hướng dẫn.
 *  - Tổng quan: trạng thái hồ sơ, việc cần làm, hạn gần nhất, hoàn thành tháng, thu nhập, sao.
 *  - Việc được giao + PHIẾU CHẤM có cấu trúc (7 nhóm tiêu chí của Phòng tập giảng / kế hoạch ôn vòng 1 cho thủ khoa).
 *  - Hướng dẫn chấm từng bước (A chấm video, B gọi 1-1, B3 hội đồng, C thủ khoa), bộ tiêu chí, cách viết nhận xét,
 *    quy tắc & riêng tư, thu nhập, hồ sơ.
 * API: GET /api/me/mentor, /api/me/mentor-jobs, /api/me/mentor-earnings, /api/mentoring/rubric, /api/mentoring/terms;
 *      POST /api/me/mentor-jobs/{id}/done (review), /schedule.
 * Căn cứ dẫn trong hướng dẫn = đúng những căn cứ đã đối chiếu thư viện ở /phong-tap-giang/ (cvc_tp_data()['docs']).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/guide.php';
require_once __DIR__ . '/apply-form.php'; // 30/12/2026 biểu mẫu hồ sơ dùng chung
require_once __DIR__ . '/shell.php'; // 30/12/2026 Bàn làm việc /ban-lam-viec/
require_once __DIR__ . '/frame.php'; // 30/12/2026 Khung chấm một màn hình

/**
 * 30/12/2026 (anh Nhật: đăng ký "giáo viên" xong vào chỉ thấy tổng quan của người dùng thường).
 * Vai trò hợp tác của tài khoản, lấy từ GET /api/auth/me (khóa partner):
 *  - mentor: hồ sơ giáo viên góp ý / thủ khoa / chuyên gia QLDA (mọi trạng thái) -> Không gian cộng tác viên;
 *  - instructor: hồ sơ chuyên gia xác minh đáp án;
 *  - intent: vai trò người dùng chọn ở /dang-ky/ khi CHƯA nộp hồ sơ (giao_vien | thu_khoa | chuyen_gia_qlda | chuyen_gia).
 */
function cvc_partner_info( ?array $user = null ): array {
	if ( null === $user ) {
		$user = function_exists( 'cvc_current_user' ) ? (array) ( cvc_current_user() ?? array() ) : array();
	}
	$p = is_array( $user['partner'] ?? null ) ? (array) $user['partner'] : array();
	return array(
		'intent'     => sanitize_key( (string) ( $p['intent'] ?? '' ) ),
		'mentor'     => is_array( $p['mentor'] ?? null ) ? (array) $p['mentor'] : null,
		'instructor' => is_array( $p['instructor'] ?? null ) ? (array) $p['instructor'] : null,
	);
}

function cvc_partner_role_label( string $role ): string {
	$l = array(
		'giao_vien'       => 'Giáo viên góp ý giảng dạy',
		'thu_khoa'        => 'Thủ khoa hướng dẫn ôn thi',
		'chuyen_gia_qlda' => 'Chuyên gia Quản lý dự án',
		'chuyen_gia'      => 'Chuyên gia xác minh đáp án',
	);
	return $l[ $role ] ?? 'Cộng tác viên';
}

/** Đường dẫn biểu mẫu hồ sơ của vai trò (tương đối). */
function cvc_partner_form_path( string $role ): string {
	$p = array(
		'giao_vien'       => '/ban-lam-viec/ho-so-dang-ky/?vai-tro=giao-vien', // 30/12/2026: hồ sơ 4 bước trong Bàn làm việc
		'thu_khoa'        => '/ban-lam-viec/ho-so-dang-ky/?vai-tro=thu-khoa',
		'chuyen_gia_qlda' => '/ban-lam-viec/ho-so-dang-ky/?vai-tro=chuyen-gia-qlda',
		'chuyen_gia'      => '/dang-ky-chuyen-gia/#dang-ky',
	);
	return $p[ $role ] ?? '';
}

/** Trang làm việc chính của người hợp tác (URL đầy đủ, '' nếu tài khoản không có vai trò hợp tác). */
function cvc_partner_home( array $p ): string {
	if ( $p['mentor'] || $p['instructor'] ) { // 30/12/2026: mọi vai trò hợp tác vào Bàn làm việc riêng
		return home_url( '/ban-lam-viec/' );
	}
	if ( '' !== $p['intent'] && '' !== cvc_partner_form_path( $p['intent'] ) ) {
		return 'chuyen_gia' === $p['intent'] ? home_url( cvc_partner_form_path( $p['intent'] ) ) : home_url( '/ban-lam-viec/' );
	}
	return '';
}

/**
 * Sau đăng nhập: trang đích mặc định (tài khoản / trang chủ) -> trang làm việc của người hợp tác.
 * Trang cụ thể khác (đang làm đề, đang đọc tin…) giữ nguyên.
 */
function cvc_partner_login_target( string $redirect, ?array $user ): string {
	$path = (string) wp_parse_url( $redirect, PHP_URL_PATH );
	$path = '/' . trim( $path, '/' ) . '/';
	if ( ! in_array( $path, array( '//', '/tai-khoan/', '/tai-khoan/tong-quan/', '/dang-nhap/' ), true ) || ! is_array( $user ) ) {
		return $redirect;
	}
	$home = cvc_partner_home( cvc_partner_info( $user ) );
	return '' !== $home ? $home : $redirect;
}

/** Thẻ đầu trang Tổng quan tài khoản cho người hợp tác: vai trò, trạng thái hồ sơ, nút vào trang làm việc. */
function cvc_partner_overview_card(): void {
	$p = cvc_partner_info();
	$rows = array();
	$st_mt  = array( 'pending' => 'hồ sơ đang chờ duyệt', 'active' => 'đang nhận lượt', 'paused' => 'tạm dừng nhận lượt', 'rejected' => 'hồ sơ chưa được duyệt' );
	$st_ins = array( 'pending' => 'hồ sơ đang chờ duyệt', 'approved' => 'đã duyệt', 'rejected' => 'hồ sơ chưa được duyệt' );
	if ( $p['mentor'] ) {
		$r      = (string) ( $p['mentor']['role'] ?? 'giao_vien' );
		$rows[] = array( cvc_partner_role_label( $r ), $st_mt[ $p['mentor']['status'] ?? '' ] ?? (string) ( $p['mentor']['status'] ?? '' ), cvc_account_url( 'partner' ), 'Vào Không gian cộng tác viên' );
	} elseif ( '' !== $p['intent'] && 'chuyen_gia' !== $p['intent'] ) {
		$rows[] = array( cvc_partner_role_label( $p['intent'] ), 'chưa gửi hồ sơ – còn 1 bước', home_url( cvc_partner_form_path( $p['intent'] ) ), 'Điền hồ sơ ngay' );
	}
	if ( $p['instructor'] ) {
		$ok     = 'approved' === ( $p['instructor']['status'] ?? '' );
		$rows[] = array( cvc_partner_role_label( 'chuyen_gia' ), $st_ins[ $p['instructor']['status'] ?? '' ] ?? (string) ( $p['instructor']['status'] ?? '' ), $ok ? home_url( '/chuyen-gia/xac-minh/' ) : home_url( '/hop-tac-cung-cong-vien-chuc/' ), $ok ? 'Vào trang xác minh đáp án' : 'Xem hồ sơ' );
	} elseif ( 'chuyen_gia' === $p['intent'] ) {
		$rows[] = array( cvc_partner_role_label( 'chuyen_gia' ), 'chưa gửi hồ sơ – còn 1 bước', home_url( cvc_partner_form_path( 'chuyen_gia' ) ), 'Điền hồ sơ ngay' );
	}
	if ( ! $rows ) {
		return;
	}
	?>
	<section class="ad-partner" aria-label="Vai trò hợp tác của bạn" style="display:grid;gap:10px;margin:0 0 16px;padding:14px 16px;border-radius:16px;background:#fbf6ea;border:1px solid #e6d3a3">
		<p style="margin:0;font-weight:800;letter-spacing:.06em;font-size:12px;color:#7a5a1e"><i class="fa-solid fa-feather-pointed" aria-hidden="true"></i> HỢP TÁC CÙNG CÔNG VIÊN CHỨC</p>
		<?php foreach ( $rows as $r ) : ?>
			<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between">
				<span><b><?php echo esc_html( $r[0] ); ?></b> · <?php echo esc_html( $r[1] ); ?></span>
				<a href="<?php echo esc_url( $r[2] ); ?>" style="display:inline-flex;padding:9px 16px;border-radius:10px;background:#b8862b;color:#fff;font-weight:800;text-decoration:none"><?php echo esc_html( $r[3] ); ?> →</a>
			</div>
		<?php endforeach; ?>
	</section>
	<?php
}

/** Người dùng có hồ sơ cộng tác viên (giáo viên góp ý / thủ khoa / chuyên gia QLDA) hoặc đã chọn vai trò đó khi đăng ký. */
function cvc_pw_is_partner(): bool {
	$p = cvc_partner_info();
	return null !== $p['mentor'] || in_array( $p['intent'], array( 'giao_vien', 'thu_khoa', 'chuyen_gia_qlda' ), true );
}

function cvc_pw_url( string $tab = '' ): string {
	$map = array( 'viec' => 'viec', 'lich' => 'lich', 'huong-dan' => 'so-tay', 'tieu-chi' => 'so-tay', 'viet' => 'so-tay', 'quy-tac' => 'so-tay', 'thu-nhap' => 'thu-nhap', 'ho-so' => 'ho-so' ); // 30/12/2026 Bàn làm việc
	return function_exists( 'cvc_ws_url' ) ? cvc_ws_url( $map[ $tab ] ?? '' ) : cvc_account_url( 'partner' );
}

function cvc_pw_rubric(): array {
	$raw = cvc_ci_api( '/api/mentoring/rubric', array( 'v' => 2 ), null, 10, 3600 ); // v=2 (30/12/2026): có gợi ý từng ý + câu nhận xét
	return ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
}

/** "H:i d/m/Y" (giờ VN, từ API) -> timestamp. */
function cvc_pw_ts( ?string $vn ): int {
	if ( ! $vn ) {
		return 0;
	}
	$d = DateTime::createFromFormat( 'H:i d/m/Y', $vn, new DateTimeZone( 'Asia/Ho_Chi_Minh' ) );
	return $d ? $d->getTimestamp() : 0;
}

function cvc_pw_money( $n ): string {
	return number_format( (float) $n, 0, ',', '.' ) . ' ₫';
}

function cvc_pw_num( $n ): string {
	$s = number_format( (float) $n, 1, ',', '' );
	return str_ends_with( $s, ',0' ) ? substr( $s, 0, -2 ) : $s;
}

/** Việc còn phải làm của chính mình (chưa gửi phiếu, lượt còn mở). */
function cvc_pw_is_open( array $j ): bool {
	return 'assigned' === ( $j['my_status'] ?? '' ) && in_array( (string) ( $j['status'] ?? '' ), array( 'assigned', 'scheduled' ), true );
}

/** Được gửi phiếu ngay bây giờ? (A: khi đang giao; B/B3/C: sau giờ buổi đã chốt). */
function cvc_pw_can_review( array $j ): bool {
	if ( ! cvc_pw_is_open( $j ) ) {
		return false;
	}
	if ( 'async' === $j['kind'] ) {
		return 'assigned' === $j['status'];
	}
	return 'scheduled' === $j['status'] && cvc_pw_ts( $j['scheduled_at'] ?? null ) <= time();
}

add_action( 'wp_enqueue_scripts', 'cvc_pw_assets', 60 );
function cvc_pw_assets(): void {
	$sec = sanitize_key( (string) ( get_query_var( 'cvc_account_section' ) ?: ( $_GET['section'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'tai-lieu-da-mua' === $sec || 'my-documents' === $sec ) { // người đặt xem phiếu nhận xét
		$p = get_theme_file_path( '/assets/css/partner-workspace.css' );
		wp_enqueue_style( 'cvc-pw', get_theme_file_uri( '/assets/css/partner-workspace.css' ), array(), (string) @filemtime( $p ) );
		return;
	}
	if ( 'cong-tac-vien' !== $sec ) {
		return;
	}
	foreach ( array( 'css' => 'partner-workspace.css', 'js' => 'partner-workspace.js' ) as $t => $f ) {
		$p = get_theme_file_path( "/assets/$t/$f" );
		if ( 'css' === $t ) {
			wp_enqueue_style( 'cvc-pw', get_theme_file_uri( "/assets/$t/$f" ), array(), (string) @filemtime( $p ) );
		} else {
			wp_enqueue_script( 'cvc-pw', get_theme_file_uri( "/assets/$t/$f" ), array(), (string) @filemtime( $p ), true );
		}
	}
}

/* ------------------------------------------------------------------ gửi phiếu / chốt lịch */
foreach ( array( 'admin_post_cvc_pw_review', 'admin_post_nopriv_cvc_pw_review' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_pw_review' );
		$token = cvc_auth_token();
		$id    = absint( $_POST['id'] ?? 0 );
		$back  = cvc_pw_url( 'viec' );
		$raw   = json_decode( wp_unslash( (string) ( $_POST['review_json'] ?? '' ) ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- API kiểm tra và cắt độ dài từng trường
		if ( ! is_array( $raw ) || empty( $_POST['confirm'] ) ) {
			cvc_redirect_with_notice( $back, 'error', 'Phiếu chưa đủ – kiểm tra lại và tick xác nhận trước khi gửi.', null );
		}
		$clean = static function ( $v ) use ( &$clean ) {
			return is_array( $v ) ? array_map( $clean, $v ) : ( is_numeric( $v ) && ! is_string( $v ) ? $v : sanitize_textarea_field( (string) $v ) );
		};
		$res = $token ? ( new CVC_Api_Client( null, 20 ) )->post( '/api/me/mentor-jobs/' . $id . '/done', array( 'review' => $clean( $raw ) ), $token ) : array( 'ok' => false );
		cvc_redirect_with_notice( $back, $res['ok'] ? 'success' : 'error', $res['ok'] ? 'Đã gửi phiếu nhận xét lượt #' . $id . '. Người tập đã được báo qua email.' : cvc_api_error_message( $res ), null );
	} );
}

foreach ( array( 'admin_post_cvc_pw_schedule', 'admin_post_nopriv_cvc_pw_schedule' ) as $cvc_hook ) {
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_pw_schedule' );
		$token = cvc_auth_token();
		$id    = absint( $_POST['id'] ?? 0 );
		$res   = $token ? ( new CVC_Api_Client( null, 15 ) )->post( '/api/me/mentor-jobs/' . $id . '/schedule', array( 'slot' => absint( $_POST['slot'] ?? 0 ) ), $token ) : array( 'ok' => false );
		cvc_redirect_with_notice( cvc_pw_url( 'viec' ), $res['ok'] ? 'success' : 'error', $res['ok'] ? 'Đã chốt lịch và báo người đặt.' : cvc_api_error_message( $res ), null );
	} );
}

/* ------------------------------------------------------------------ 30/12/2026: khung giờ trống + tài khoản nhận thù lao (kế hoạch 22/12) */
foreach ( array( 'admin_post_cvc_pw_slots', 'admin_post_nopriv_cvc_pw_slots' ) as $cvc_hook ) {
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_pw_slots' );
		$token = cvc_auth_token();
		$slots = array_values( array_filter( array_map( static fn ( $v ) => preg_match( '/^[1-7]-\d{2}:\d{2}$/', (string) $v ) ? (string) $v : '', (array) ( $_POST['slots'] ?? array() ) ) ) ); // phpcs:ignore
		$body  = array( 'slots' => $slots );
		if ( isset( $_POST['deep_max_open'] ) ) { // phpcs:ignore -- chuyên gia QLDA: 0 = không giới hạn
			$body['deep_max_open'] = min( 10, absint( $_POST['deep_max_open'] ) ); // phpcs:ignore
		}
		$res   = $token ? ( new CVC_Api_Client( null, 15 ) )->put( '/api/me/mentor/availability', $body, $token ) : array( 'ok' => false );
		cvc_redirect_with_notice( cvc_pw_url( 'lich' ), $res['ok'] ? 'success' : 'error', $res['ok'] ? ( $slots ? 'Đã lưu ' . count( $slots ) . ' khung giờ trống mỗi tuần.' : 'Đã xóa hết khung giờ trống.' ) : cvc_api_error_message( $res ), null );
	} );
}
foreach ( array( 'admin_post_cvc_pw_payout', 'admin_post_nopriv_cvc_pw_payout' ) as $cvc_hook ) {
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_pw_payout' );
		$token = cvc_auth_token();
		$body  = array(
			'bank'    => mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['bank'] ?? '' ) ) ), 0, 120 ),
			'account' => preg_replace( '/\D+/', '', (string) ( $_POST['account'] ?? '' ) ),
			'holder'  => mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['holder'] ?? '' ) ) ), 0, 120 ),
			'branch'  => mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['branch'] ?? '' ) ) ), 0, 120 ),
		);
		$res = $token ? ( new CVC_Api_Client( null, 15 ) )->put( '/api/me/mentor/payout', $body, $token ) : array( 'ok' => false );
		cvc_redirect_with_notice( cvc_pw_url( 'thu-nhap' ), $res['ok'] ? 'success' : 'error', $res['ok'] ? 'Đã lưu tài khoản nhận thù lao.' : cvc_api_error_message( $res ), null );
	} );
}

/* ------------------------------------------------------------------ 26/12/2026: cách hiện đơn vị công tác + cam kết xung đột lợi ích */
foreach ( array( 'admin_post_cvc_pw_public', 'admin_post_nopriv_cvc_pw_public' ) as $cvc_hook ) {
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_pw_public' );
		$token = cvc_auth_token();
		$vis   = sanitize_key( (string) ( $_POST['org_visibility'] ?? 'general' ) );
		$body  = array(
			'org_visibility' => in_array( $vis, array( 'full', 'general', 'hidden' ), true ) ? $vis : 'general',
			'org_public'     => mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['org_public'] ?? '' ) ) ), 0, 150 ),
			'coi'            => ! empty( $_POST['coi'] ),
		);
		$res = $token ? ( new CVC_Api_Client( null, 15 ) )->put( '/api/me/mentor/public-profile', $body, $token ) : array( 'ok' => false );
		cvc_redirect_with_notice( cvc_pw_url( 'ho-so' ), $res['ok'] ? 'success' : 'error', $res['ok'] ? 'Đã lưu cách hiển thị hồ sơ.' : cvc_api_error_message( $res ), null );
	} );
}

/* ------------------------------------------------------------------ hiển thị phiếu đã gửi (dùng cho cộng tác viên + người đặt + quản trị) */
function cvc_pw_review_html( array $r, array $rubric = array(), string $who = '' ): string {
	$lv   = array( 'good' => 'Tốt', 'ok' => 'Đạt', 'fix' => 'Cần sửa' );
	$grp  = array();
	foreach ( (array) ( $rubric['groups'] ?? array() ) as $g ) {
		$grp[ $g['k'] ] = $g;
	}
	$h = '<div class="pwr">';
	if ( '' !== $who ) {
		$h .= '<p class="pwr-who">' . esc_html( $who ) . '</p>';
	}
	if ( 'coach' === ( $r['type'] ?? '' ) ) {
		$h .= '<div class="pwr-blk"><b>Tình trạng hiện tại</b><p>' . nl2br( esc_html( (string) $r['current'] ) ) . '</p></div>';
		$h .= '<div class="pwr-blk"><b>Phần còn yếu</b><p class="pwr-tags">' . implode( '', array_map( static fn ( $w ) => '<span>' . esc_html( (string) $w ) . '</span>', (array) $r['weak'] ) ) . '</p></div>';
		$h .= '<div class="pwr-blk"><b>Kế hoạch ôn đề xuất</b><p>' . nl2br( esc_html( (string) $r['plan'] ) ) . '</p></div>';
	} else {
		$tot = (float) ( $r['total'] ?? 0 );
		$h  .= '<div class="pwr-score"><span class="pwr-ring" style="--p:' . (int) round( $tot ) . '"><b>' . esc_html( cvc_pw_num( $tot ) ) . '</b><small>/100</small></span><span><b>Điểm tham khảo</b><small>Điểm luyện tập của Công Viên Chức theo 7 nhóm tiêu chí – không phải điểm Hội đồng.</small></span></div>';
		$h  .= '<div class="pwr-blk"><b>Điểm mạnh nên giữ</b><p>' . nl2br( esc_html( (string) $r['strengths'] ) ) . '</p></div>';
	}
	$h .= '<div class="pwr-blk pwr-fix"><b>' . ( 'coach' === ( $r['type'] ?? '' ) ? '3 việc làm ngay' : '3 việc cần sửa nhất' ) . '</b><ol>' . implode( '', array_map( static fn ( $f ) => '<li>' . esc_html( (string) $f ) . '</li>', (array) $r['fixes'] ) ) . '</ol></div>';
	if ( 'coach' !== ( $r['type'] ?? '' ) ) {
		$h .= '<div class="pwr-groups">';
		foreach ( (array) ( $r['groups'] ?? array() ) as $k => $x ) {
			$max = (int) ( $grp[ $k ]['max'] ?? 0 );
			$h  .= '<div class="pwr-g is-' . esc_attr( (string) $x['level'] ) . '"><div class="pwr-gh"><span>' . esc_html( (string) ( $grp[ $k ]['name'] ?? $k ) ) . '</span><em>' . esc_html( cvc_pw_num( $x['score'] ) . ( $max ? '/' . $max : '' ) ) . ' · ' . esc_html( $lv[ $x['level'] ] ?? '' ) . '</em></div>'
				. ( $max ? '<i class="pwr-bar"><i style="width:' . (int) round( 100 * (float) $x['score'] / $max ) . '%"></i></i>' : '' )
				. ( '' !== (string) $x['note'] ? '<p>' . esc_html( (string) $x['note'] ) . '</p>' : '' ) . '</div>';
		}
		$h .= '</div>';
		if ( ! empty( $r['marks'] ) ) {
			$h .= '<div class="pwr-blk"><b>Ghi chú theo mốc thời gian video</b><ul class="pwr-marks">' . implode( '', array_map( static fn ( $m ) => '<li><time>' . esc_html( (string) $m['t'] ) . '</time><span>' . esc_html( (string) $m['note'] ) . '</span></li>', (array) $r['marks'] ) ) . '</ul></div>';
		}
		foreach ( array( 'redo' => 'Câu nên nói lại', 'lead_note' => 'Kết luận của trưởng ban' ) as $key => $t ) {
			if ( '' !== (string) ( $r[ $key ] ?? '' ) ) {
				$h .= '<div class="pwr-blk"><b>' . esc_html( $t ) . '</b><p>' . nl2br( esc_html( (string) $r[ $key ] ) ) . '</p></div>';
			}
		}
	} else {
		foreach ( array( 'tips' => 'Kinh nghiệm làm bài', 'resources' => 'Tài liệu, đề nên dùng' ) as $key => $t ) {
			if ( '' !== (string) ( $r[ $key ] ?? '' ) ) {
				$h .= '<div class="pwr-blk"><b>' . esc_html( $t ) . '</b><p>' . nl2br( esc_html( (string) $r[ $key ] ) ) . '</p></div>';
			}
		}
	}
	return $h . '</div>';
}

/* ------------------------------------------------------------------ trang */
function cvc_pw_render(): void {
	$token  = cvc_auth_token();
	$me     = function_exists( 'cvc_mt_me' ) ? cvc_mt_me() : null;
	$pi     = cvc_partner_info();
	if ( ! $me && '' !== $pi['intent'] && 'chuyen_gia' !== $pi['intent'] ) { // 30/12/2026: đã chọn vai trò khi đăng ký nhưng chưa nộp hồ sơ
		?>
		<section class="pw-empty-hero">
			<h2>Còn 1 bước: điền hồ sơ <?php echo esc_html( mb_strtolower( cvc_partner_role_label( $pi['intent'] ) ) ); ?></h2>
			<p>Bạn đã chọn vai trò <b><?php echo esc_html( cvc_partner_role_label( $pi['intent'] ) ); ?></b> khi đăng ký nhưng chưa gửi hồ sơ. Điền hồ sơ (khoảng 3 phút) – Công Viên Chức kiểm minh chứng rồi kích hoạt; từ lúc gửi, trang này hiện trạng thái hồ sơ, việc được giao, hướng dẫn chấm và thu nhập của bạn.</p>
			<a class="pw-btn is-gold" href="<?php echo esc_url( home_url( cvc_partner_form_path( $pi['intent'] ) ) ); ?>">Điền hồ sơ ngay</a>
		</section>
		<?php
		return;
	}
	if ( ! $me ) {
		?>
		<section class="pw-empty-hero">
			<h2>Bạn chưa có hồ sơ cộng tác viên</h2>
			<p>Giáo viên đang dạy và thủ khoa / điểm cao vòng 1 có thể đăng ký góp ý bài giảng, hướng dẫn ôn thi và nhận thù lao theo lượt.</p>
			<a class="pw-btn is-gold" href="<?php echo esc_url( home_url( '/hop-tac-cung-cong-vien-chuc/' ) ); ?>">Xem các vai trò hợp tác</a>
		</section>
		<?php
		return;
	}
	$api    = new CVC_Api_Client( null, 10 );
	$jr     = $api->get( '/api/me/mentor-jobs', array(), $token );
	$jobs   = $jr['ok'] ? (array) ( $jr['data']['data'] ?? array() ) : array();
	$er     = $api->get( '/api/me/mentor-earnings', array(), $token );
	$earn   = $er['ok'] ? (array) ( $er['data']['data'] ?? array() ) : array();
	$rubric = cvc_pw_rubric();
	$terms  = function_exists( 'cvc_mt_terms' ) ? cvc_mt_terms() : array();
	$is_tk  = 'thu_khoa' === ( $me['role'] ?? '' );
	$is_ex  = 'chuyen_gia_qlda' === ( $me['role'] ?? '' ); // 27/12/2026: chuyên gia QLDA – việc là đơn Gói chuyên sâu
	$name   = (string) ( $me['full_name'] ?? '' );
	$month  = wp_date( 'Y-m' );

	$open     = array_values( array_filter( $jobs, 'cvc_pw_is_open' ) );
	$done_m   = array_filter( $jobs, static fn ( $j ) => 'done' === ( $j['my_status'] ?? '' ) && wp_date( 'Y-m', cvc_pw_ts( $j['my_done_at'] ?? $j['done_at'] ?? null ) ) === $month );
	$next_ts  = 0;
	$next_lab = '';
	foreach ( $open as $j ) {
		$t = 'async' === $j['kind'] ? cvc_pw_ts( $j['due_at'] ?? null ) : cvc_pw_ts( $j['scheduled_at'] ?? null );
		if ( $t > time() && ( 0 === $next_ts || $t < $next_ts ) ) { // chỉ mốc sắp tới; buổi đã diễn ra nằm ở "Việc cần làm" (gửi phiếu)
			$next_ts  = $t;
			$next_lab = 'async' === $j['kind'] ? 'Hạn gửi phiếu #' . (int) $j['id'] : 'Buổi #' . (int) $j['id'];
		}
	}
	$earn_m  = 0;
	$pending = 0;
	foreach ( $earn as $e ) {
		if ( (string) $e['month'] === $month ) {
			$earn_m = (int) $e['amount'];
		}
		if ( empty( $e['paid'] ) ) {
			$pending += (int) $e['amount'];
		}
	}
	$status_lab = array( 'pending' => 'Hồ sơ đang chờ duyệt', 'active' => 'Đang nhận lượt', 'paused' => 'Tạm dừng nhận lượt', 'rejected' => 'Hồ sơ chưa được duyệt' );
	$st         = (string) ( $me['status'] ?? 'pending' );
	$role_lab   = $is_ex ? 'Chuyên gia Quản lý dự án · Gói chuyên sâu' : ( $is_tk ? ( (string) ( $me['title_label'] ?? 'Thủ khoa' ) . ' · hướng dẫn ôn vòng 1' ) : ( 'Giáo viên góp ý · ' . (string) ( $me['tier_label'] ?? 'chờ duyệt hạng' ) ) );
	$tabs       = array(
		'viec'     => array( 'Việc được giao', 'fa-briefcase', count( $open ) ),
		'lich'     => array( 'Giờ trống', 'fa-calendar-days', 0 ), // 30/12/2026
		'huong-dan' => array( 'Hướng dẫn chấm', 'fa-route', 0 ),
		'tieu-chi' => array( $is_tk ? 'Khung hướng dẫn' : 'Bộ tiêu chí', 'fa-list-check', 0 ),
		'viet'     => array( 'Viết nhận xét', 'fa-pen-nib', 0 ),
		'quy-tac'  => array( 'Quy tắc & riêng tư', 'fa-shield-halved', 0 ),
		'thu-nhap' => array( 'Thu nhập', 'fa-wallet', 0 ),
		'ho-so'    => array( 'Hồ sơ', 'fa-id-badge', 0 ),
	);
	if ( $is_ex ) { // chuyên gia: không dùng bộ tiêu chí / mẫu nhận xét tập giảng của giáo viên
		unset( $tabs['tieu-chi'], $tabs['viet'] ); // 31/12/2026: giữ tab Giờ trống (phỏng vấn thử / 1-1 + giới hạn đơn)
		$tabs['huong-dan'][0] = 'Sổ tay chuyên gia';
	}
	?>
	<div class="pw" data-pw>
		<section class="pw-hero" aria-labelledby="pw-h">
			<div class="pw-hero-glow" aria-hidden="true"></div>
			<div class="pw-hero-top">
				<div>
					<p class="pw-eyebrow"><i class="fa-solid fa-feather-pointed" aria-hidden="true"></i> Không gian cộng tác viên · Công Viên Chức</p>
					<h1 id="pw-h">Chào <?php echo esc_html( $is_tk ? '' : 'thầy/cô ' ); ?><?php echo esc_html( $name ); ?></h1>
					<p class="pw-chips">
						<span class="pw-chip is-gold"><i class="fa-solid <?php echo $is_tk ? 'fa-trophy' : 'fa-chalkboard-user'; ?>" aria-hidden="true"></i><?php echo esc_html( $role_lab ); ?></span>
						<span class="pw-chip is-<?php echo esc_attr( $st ); ?>"><i class="fa-solid fa-circle" aria-hidden="true"></i><?php echo esc_html( $status_lab[ $st ] ?? $st ); ?></span>
						<?php if ( ! empty( $me['agreement_signed_at'] ) ) : ?><span class="pw-chip"><i class="fa-solid fa-file-signature" aria-hidden="true"></i>Đã ký thỏa thuận bản <?php echo esc_html( (string) $me['agreement_version'] ); ?></span><?php else : ?><span class="pw-chip is-warn"><i class="fa-solid fa-file-signature" aria-hidden="true"></i>Chưa ký thỏa thuận</span><?php endif; ?>
					</p>
				</div>
				<?php if ( 'paused' === $st && ! empty( $me['review_note'] ) ) : ?><p class="pw-chips" style="max-width:640px;line-height:1.55"><span class="pw-chip is-warn" style="white-space:normal"><i class="fa-solid fa-circle-pause" aria-hidden="true"></i><?php echo esc_html( (string) $me['review_note'] ); ?></span></p><?php endif; // 30/12/2026 ?>
				<a class="pw-btn is-ghost" href="#huong-dan" data-pw-go="huong-dan"><i class="fa-solid fa-book-open" aria-hidden="true"></i> Đọc hướng dẫn chấm</a>
			</div>
			<div class="pw-kpis">
				<div class="pw-kpi"><i class="fa-solid fa-list-check" aria-hidden="true"></i><span><b data-pw-count="<?php echo count( $open ); ?>"><?php echo count( $open ); ?></b><small>Việc cần làm</small></span></div>
				<div class="pw-kpi is-time"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i><span><b<?php echo $next_ts ? ' data-pw-cd="' . (int) $next_ts . '"' : ''; ?>><?php echo $next_ts ? esc_html( wp_date( 'H:i d/m', $next_ts ) ) : '—'; ?></b><small><?php echo esc_html( $next_lab ?: 'Không có hạn sắp tới' ); ?></small></span></div>
				<div class="pw-kpi"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span><b data-pw-count="<?php echo count( $done_m ); ?>"><?php echo count( $done_m ); ?></b><small>Hoàn thành tháng <?php echo esc_html( wp_date( 'm/Y' ) ); ?></small></span></div>
				<div class="pw-kpi"><i class="fa-solid fa-wallet" aria-hidden="true"></i><span><b><?php echo esc_html( cvc_pw_money( $earn_m ) ); ?></b><small>Thu nhập tháng này<?php echo $pending ? ' · chờ chi ' . esc_html( cvc_pw_money( $pending ) ) : ''; ?></small></span></div>
				<div class="pw-kpi"><i class="fa-solid fa-star" aria-hidden="true"></i><span><b><?php echo null !== ( $me['rating'] ?? null ) ? esc_html( cvc_pw_num( $me['rating'] ) ) . '<em>/5</em>' : '—'; ?></b><small><?php echo (int) ( $me['rating_count'] ?? 0 ) ? (int) $me['rating_count'] . ' lượt chấm sao' : 'Chưa có lượt chấm sao'; ?></small></span></div>
			</div>
		</section>

		<nav class="pw-tabs" role="tablist" aria-label="Các mục của không gian cộng tác viên">
			<?php foreach ( $tabs as $k => $t ) : ?>
				<a role="tab" href="#<?php echo esc_attr( $k ); ?>" data-pw-tab="<?php echo esc_attr( $k ); ?>" aria-controls="pw-<?php echo esc_attr( $k ); ?>"><i class="fa-solid <?php echo esc_attr( $t[1] ); ?>" aria-hidden="true"></i><span><?php echo esc_html( $t[0] ); ?></span><?php echo $t[2] ? '<em>' . (int) $t[2] . '</em>' : ''; ?></a>
			<?php endforeach; ?>
			<i class="pw-tabs-ink" aria-hidden="true"></i>
		</nav>

		<section class="pw-pane" id="pw-viec" role="tabpanel" data-pw-pane="viec">
			<?php $is_ex && function_exists( 'cvc_pw_render_deep_jobs' ) ? cvc_pw_render_deep_jobs() : cvc_pw_render_jobs( $jobs, $rubric, $is_tk ); ?>
		</section>
		<?php if ( isset( $tabs['lich'] ) ) : ?>
		<section class="pw-pane" id="pw-lich" role="tabpanel" data-pw-pane="lich" hidden>
			<?php cvc_pw_render_slots( $me ); ?>
		</section>
		<?php endif; ?>
		<section class="pw-pane" id="pw-huong-dan" role="tabpanel" data-pw-pane="huong-dan" hidden>
			<?php cvc_pw_guide_steps( $me, $terms ); ?>
		</section>
		<section class="pw-pane" id="pw-tieu-chi" role="tabpanel" data-pw-pane="tieu-chi" hidden>
			<?php $is_tk ? cvc_pw_guide_coach_frame() : cvc_pw_guide_rubric( $rubric ); ?>
		</section>
		<section class="pw-pane" id="pw-viet" role="tabpanel" data-pw-pane="viet" hidden>
			<?php cvc_pw_guide_writing( $is_tk ); ?>
		</section>
		<section class="pw-pane" id="pw-quy-tac" role="tabpanel" data-pw-pane="quy-tac" hidden>
			<?php cvc_pw_guide_rules(); ?>
		</section>
		<section class="pw-pane" id="pw-thu-nhap" role="tabpanel" data-pw-pane="thu-nhap" hidden>
			<?php cvc_pw_render_income( $earn, $terms, $me ); ?>
		</section>
		<section class="pw-pane" id="pw-ho-so" role="tabpanel" data-pw-pane="ho-so" hidden>
			<?php cvc_pw_render_profile( $me ); ?>
		</section>
	</div>
	<script type="application/json" id="pw-rubric"><?php echo wp_json_encode( $rubric, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?></script>
	<?php
}

/* ------------------------------------------------------------------ việc được giao + phiếu chấm */
function cvc_pw_render_jobs( array $jobs, array $rubric, bool $is_tk ): void {
	$kind_ico = array( 'async' => 'fa-video', 'live' => 'fa-headset', 'panel' => 'fa-people-group', 'coach' => 'fa-trophy' );
	$filters  = array( 'open' => 'Cần làm', 'wait' => 'Chờ đến giờ', 'done' => 'Đã gửi phiếu', 'all' => 'Tất cả' );
	?>
	<div class="pw-sec-head">
		<div><h2>Việc được giao</h2><p>Hệ thống giao lượt cho người phù hợp hạng, môn và đang ít việc nhất; bạn nhận email mỗi khi có lượt mới.</p></div>
		<div class="pw-filter" role="group" aria-label="Lọc việc">
			<?php foreach ( $filters as $k => $l ) : ?><button type="button" data-pw-filter="<?php echo esc_attr( $k ); ?>"<?php echo 'open' === $k ? ' aria-pressed="true"' : ' aria-pressed="false"'; ?>><?php echo esc_html( $l ); ?></button><?php endforeach; ?>
		</div>
	</div>
	<?php if ( ! $jobs ) : ?>
		<div class="pw-empty"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i><b>Chưa có lượt nào</b><p>Trong lúc chờ, hãy đọc <a href="#huong-dan" data-pw-go="huong-dan">hướng dẫn chấm</a> và <a href="#<?php echo $is_tk ? 'tieu-chi' : 'tieu-chi'; ?>" data-pw-go="tieu-chi"><?php echo $is_tk ? 'khung hướng dẫn ôn vòng 1' : 'bộ tiêu chí 7 nhóm'; ?></a> – lượt đầu tiên sẽ nhanh và chuẩn hơn.</p></div>
	<?php endif; ?>
	<div class="pw-jobs">
	<?php
	foreach ( $jobs as $i => $j ) :
		$open  = cvc_pw_is_open( $j );
		$can   = cvc_pw_can_review( $j );
		$state = ! $open ? 'done' : ( $can || ( 'assigned' === $j['status'] && 'async' !== $j['kind'] ) ? 'open' : 'wait' );
		$due   = 'async' === $j['kind'] ? cvc_pw_ts( $j['due_at'] ?? null ) : cvc_pw_ts( $j['scheduled_at'] ?? null );
		$role  = 'lead' === ( $j['my_role'] ?? '' ) ? ( 'panel' === $j['kind'] ? 'Trưởng ban' : 'Người nhận chính' ) : 'Giám khảo';
		?>
		<article class="pw-job is-<?php echo esc_attr( $state ); ?>" data-pw-job="<?php echo esc_attr( $state ); ?>" style="--i:<?php echo (int) $i; ?>">
			<header class="pw-job-h">
				<span class="pw-job-ico k-<?php echo esc_attr( (string) $j['kind'] ); ?>" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( $kind_ico[ $j['kind'] ] ?? 'fa-circle' ); ?>"></i></span>
				<div class="pw-job-t">
					<small>#<?php echo (int) $j['id']; ?> · <?php echo esc_html( (string) $j['kind_label'] ); ?> · <?php echo esc_html( $role ); ?></small>
					<b><?php echo esc_html( (string) $j['title'] ); ?></b>
				</div>
				<span class="pw-pill is-<?php echo esc_attr( (string) $j['status'] ); ?>"><?php echo esc_html( 'done' === ( $j['my_status'] ?? '' ) && 'done' !== $j['status'] ? 'Bạn đã gửi phiếu' : (string) $j['status_label'] ); ?></span>
			</header>
			<div class="pw-job-meta">
				<span><i class="fa-regular fa-user" aria-hidden="true"></i><?php echo esc_html( (string) $j['booker'] ); ?></span>
				<span><i class="fa-solid fa-coins" aria-hidden="true"></i>Thù lao <b><?php echo esc_html( cvc_pw_money( $j['payout'] ) ); ?></b></span>
				<?php if ( $open && $due ) : ?><span class="pw-cd"<?php echo ' data-pw-cd="' . (int) $due . '"'; ?>><i class="fa-regular fa-clock" aria-hidden="true"></i><?php echo esc_html( ( 'async' === $j['kind'] ? 'Hạn ' : 'Buổi lúc ' ) . wp_date( 'H:i d/m/Y', $due ) ); ?></span><?php endif; ?>
				<?php if ( ! $open && ! empty( $j['my_done_at'] ) ) : ?><span><i class="fa-solid fa-paper-plane" aria-hidden="true"></i>Gửi lúc <?php echo esc_html( (string) $j['my_done_at'] ); ?></span><?php endif; ?>
				<?php if ( null !== ( $j['rating'] ?? null ) ) : ?><span class="pw-stars" aria-label="<?php echo (int) $j['rating']; ?> sao"><?php echo str_repeat( '★', (int) $j['rating'] ) . '<i>' . str_repeat( '★', 5 - (int) $j['rating'] ) . '</i>'; // phpcs:ignore ?></span><?php endif; ?>
			</div>
			<?php if ( '' !== trim( (string) $j['note'] ) ) : ?><p class="pw-job-note"><b>Người tập nhờ:</b> <?php echo esc_html( (string) $j['note'] ); ?></p><?php endif; ?>
			<div class="pw-job-act">
				<?php if ( ! empty( $j['video_url'] ) && $open ) : ?><a class="pw-btn is-soft" href="<?php echo esc_url( (string) $j['video_url'] ); ?>" target="_blank" rel="noopener nofollow"><i class="fa-solid fa-play" aria-hidden="true"></i> Mở video tập giảng</a><?php endif; ?>
				<?php if ( ! empty( $j['meeting_url'] ) && $open ) : ?><a class="pw-btn is-soft" href="<?php echo esc_url( (string) $j['meeting_url'] ); ?>" target="_blank" rel="noopener"><i class="fa-solid fa-video" aria-hidden="true"></i> Vào phòng họp</a><?php endif; ?>
				<?php if ( $can ) : ?><a class="pw-btn is-gold" href="<?php echo esc_url( cvc_ws_url( 'cham/' . (int) $j['id'] ) ); ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> <?php echo ! empty( $j['my_draft'] ) ? 'Chấm tiếp phiếu đang dở' : 'Mở Khung chấm'; ?></a><?php endif; // 30/12/2026: Khung chấm một màn hình ?>
				<?php if ( ! empty( $j['my_review'] ) ) : ?><button type="button" class="pw-btn is-soft" data-pw-toggle="pwv-<?php echo (int) $j['id']; ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i> Xem phiếu đã gửi</button><?php endif; ?>
			</div>
			<?php if ( ! empty( $j['video_url'] ) && $open ) : ?><p class="pw-privacy"><i class="fa-solid fa-lock" aria-hidden="true"></i> Chỉ xem trên trình duyệt – không tải về, không quay màn hình, không chia sẻ lại. Video không mở được thì báo quản trị ngay để không trễ hạn.</p><?php endif; ?>

			<?php if ( $open && 'assigned' === $j['status'] && 'async' !== $j['kind'] && 'lead' === ( $j['my_role'] ?? '' ) ) : ?>
				<form class="pw-sched" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'cvc_pw_schedule' ); ?><input type="hidden" name="action" value="cvc_pw_schedule"><input type="hidden" name="id" value="<?php echo (int) $j['id']; ?>">
					<b><i class="fa-regular fa-calendar" aria-hidden="true"></i> Chốt một khung giờ người tập đề xuất</b>
					<div class="pw-slots">
						<?php foreach ( (array) $j['slots'] as $si => $s ) : $ts = strtotime( $s . ' +07:00' ); ?>
							<label><input type="radio" name="slot" value="<?php echo (int) $si; ?>"<?php checked( 0 === $si ); ?>><span><b><?php echo esc_html( wp_date( 'H:i', $ts ) ); ?></b><?php echo esc_html( array( 'CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7' )[ (int) wp_date( 'w', $ts ) ] . ' ' . wp_date( 'd/m', $ts ) ); ?><?php if ( ! empty( $j['slots_open'][ $si ] ) ) : ?><small style="display:block;color:#1d5c3a;font-weight:700">giờ bạn mở</small><?php endif; ?></span></label>
						<?php endforeach; ?>
					</div>
					<button class="pw-btn is-gold" type="submit">Chốt lịch và báo người đặt</button>
				</form>
			<?php elseif ( $open && ! $can && 'scheduled' === $j['status'] ) : ?>
				<p class="pw-wait"><i class="fa-regular fa-bell" aria-hidden="true"></i> Phiếu mở sau giờ buổi. Hệ thống nhắc bạn và người tập 24 giờ và 1 giờ trước buổi.</p>
			<?php endif; ?>

			<?php if ( ! empty( $j['panel'] ) ) : ?>
				<div class="pw-panel" data-pw-panel='<?php echo esc_attr( wp_json_encode( array_map( static fn ( $p ) => $p['total'], (array) $j['panel'] ) ) ); ?>'>
					<b>Điểm của các giám khảo</b>
					<?php foreach ( (array) $j['panel'] as $p ) : ?><span class="<?php echo $p['done'] ? 'is-done' : ''; ?>"><?php echo esc_html( (string) $p['name'] ); ?>: <b><?php echo null !== $p['total'] ? esc_html( cvc_pw_num( $p['total'] ) ) : 'chưa gửi'; ?></b></span><?php endforeach; ?>
					<small>Trưởng ban gửi phiếu sau cùng. Nếu điểm cao nhất và thấp nhất chênh trên <?php echo (int) ( $rubric['panel_spread'] ?? 10 ); ?> điểm, trưởng ban ghi kết luận cho người tập.</small>
				</div>
			<?php endif; ?>

			<?php if ( $can ) : ?>
				<div class="pw-form-host" id="pwf-<?php echo (int) $j['id']; ?>" hidden data-kind="<?php echo esc_attr( 'coach' === $j['kind'] ? 'coach' : 'lesson' ); ?>" data-video="<?php echo 'async' === $j['kind'] ? '1' : '0'; ?>" data-lead="<?php echo 'panel' === $j['kind'] && 'lead' === ( $j['my_role'] ?? '' ) ? '1' : '0'; ?>">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pw-form" data-pw-form="<?php echo (int) $j['id']; ?>">
						<?php wp_nonce_field( 'cvc_pw_review' ); ?><input type="hidden" name="action" value="cvc_pw_review"><input type="hidden" name="id" value="<?php echo (int) $j['id']; ?>"><input type="hidden" name="review_json" value="">
						<div class="pw-form-body" data-pw-body></div>
						<label class="pw-confirm"><input type="checkbox" name="confirm" value="1" data-confirm> Tôi xác nhận phiếu dựa trên bài giảng / buổi trao đổi thực tế; không hứa hẹn kết quả thi; không tiết lộ đề, đáp án, hướng dẫn chấm chưa công bố.</label>
						<div class="pw-form-foot"><span class="pw-save" data-pw-save aria-live="polite"></span><button type="button" class="pw-btn is-soft" data-pw-preview><i class="fa-regular fa-eye" aria-hidden="true"></i> Xem trước bản người tập nhận</button><button type="submit" class="pw-btn is-gold"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Gửi phiếu</button></div>
						<div class="pw-preview" data-pw-prev hidden></div>
					</form>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $j['my_review'] ) ) : ?>
				<div class="pw-sent" id="pwv-<?php echo (int) $j['id']; ?>" hidden><?php echo cvc_pw_review_html( (array) $j['my_review'], $rubric ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape ?></div>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
	</div>
	<?php
}

/* ------------------------------------------------------------------ thu nhập */
function cvc_pw_render_income( array $earn, array $terms, array $me ): void {
	$share  = (int) ( $terms['teacher_share'] ?? 70 );
	$prices = (array) ( $terms['prices'] ?? array() );
	$tiers  = (array) ( $terms['tiers'] ?? array() );
	$is_tk  = 'thu_khoa' === ( $me['role'] ?? '' );
	$is_ex  = 'chuyen_gia_qlda' === ( $me['role'] ?? '' ); // 31/12/2026: thu nhập theo đơn Gói chuyên sâu
	$ex     = (array) ( $terms['expert'] ?? array() );
	$part   = static fn ( $p ) => (int) round( (int) $p * $share / 100 );
	$max    = max( array_map( static fn ( $e ) => (int) $e['amount'], $earn ?: array( array( 'amount' => 0 ) ) ) ) ?: 1;
	?>
	<div class="pw-sec-head"><div><h2>Thu nhập</h2><p><?php echo $is_ex ? 'Tính theo đơn Gói chuyên sâu xong trong tháng (giờ Việt Nam): đơn xong khi bạn gửi đủ phiếu, thù lao chốt lúc đó.' : 'Tính theo lượt hoàn thành trong tháng (giờ Việt Nam).'; ?> Chi ngày 15 tháng sau bằng chuyển khoản; mỗi lần chi có ghi nhật ký và báo cho bạn.</p></div></div>
	<div class="pw-grid2">
		<div class="pw-card">
			<h3>6 tháng gần nhất</h3>
			<?php if ( ! $earn ) : ?><p class="pw-muted">Chưa có lượt hoàn thành.</p><?php endif; ?>
			<div class="pw-bars">
				<?php foreach ( array_reverse( $earn ) as $e ) : ?>
					<div class="pw-barrow"><span><?php echo esc_html( substr( (string) $e['month'], 5, 2 ) . '/' . substr( (string) $e['month'], 0, 4 ) ); ?></span><i><i style="width:<?php echo (int) round( 100 * (int) $e['amount'] / $max ); ?>%"></i></i><b><?php echo esc_html( cvc_pw_money( $e['amount'] ) ); ?></b><small><?php echo $is_ex ? (int) ( $e['deep_items'] ?? $e['items'] ) . ' đơn' : (int) $e['items'] . ( $is_tk ? ' buổi' : ' lượt' ); ?> · <?php echo ! empty( $e['paid'] ) ? 'đã chi' : 'chờ chi'; ?></small></div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php if ( $is_ex ) : ?>
		<div class="pw-card">
			<h3>Bạn nhận mỗi đơn (<?php echo (int) $share; ?>% phần dịch vụ)</h3>
			<table class="pw-table">
				<thead><tr><th>Gói</th><th>Bạn nhận</th></tr></thead>
				<tbody>
					<tr><td>Gói chuyên sâu: chấm 2 bài viết + 1 buổi phỏng vấn thử</td><td><?php echo esc_html( cvc_pw_money( $ex['pay_deep'] ?? 0 ) ); ?></td></tr>
					<tr><td>Bản 1-1: thêm 2 buổi hướng dẫn riêng</td><td>+ <?php echo esc_html( cvc_pw_money( $ex['pay_extra11'] ?? 0 ) ); ?></td></tr>
				</tbody>
			</table>
			<p class="pw-muted">Phần dịch vụ = giá gói người mua trả trừ giá Vé của tin. Mỗi đơn trong mục Đơn được giao ghi thù lao của đơn đó. Đơn hoàn tiền vì chưa phục vụ được thì không tính. Nếu tổng thù lao một tháng từ 5.000.000 ₫ trở lên, Công Viên Chức liên hệ bạn trước khi chi để xử lý thuế thu nhập cá nhân theo quy định. Xem <a href="<?php echo esc_url( home_url( '/dieu-khoan-su-dung/' ) ); ?>">Điều khoản, mục 8a</a>.</p>
		</div>
		<?php else : ?>
		<div class="pw-card">
			<h3>Bạn nhận mỗi lượt (<?php echo (int) $share; ?>% giá)</h3>
			<table class="pw-table">
				<thead><tr><th>Hình thức</th><?php if ( ! $is_tk ) : foreach ( $tiers as $k => $t ) : ?><th><?php echo esc_html( (string) ( $t['label'] ?? $k ) ); ?></th><?php endforeach; else : ?><th>Thủ khoa</th><?php endif; ?></tr></thead>
				<tbody>
				<?php if ( $is_tk ) : ?>
					<tr><td>C – hướng dẫn ôn vòng 1 (60 phút)</td><td><?php echo esc_html( cvc_pw_money( $part( $prices['coach']['thu_khoa'] ?? 0 ) ) ); ?></td></tr>
				<?php else : ?>
					<tr><td>A – chấm video</td><?php foreach ( $tiers as $k => $t ) : ?><td><?php echo esc_html( cvc_pw_money( $part( $prices['async'][ $k ] ?? 0 ) ) ); ?></td><?php endforeach; ?></tr>
					<tr><td>B – gọi 1-1 (60 phút)</td><?php foreach ( $tiers as $k => $t ) : ?><td><?php echo esc_html( cvc_pw_money( $part( $prices['live'][ $k ] ?? 0 ) ) ); ?></td><?php endforeach; ?></tr>
					<tr><td>B3 – mỗi giám khảo hội đồng</td><?php foreach ( $tiers as $k => $t ) : ?><td><?php echo esc_html( cvc_pw_money( $part( $prices['live'][ $k ] ?? 0 ) ) ); ?></td><?php endforeach; ?></tr>
				<?php endif; ?>
				</tbody>
			</table>
			<p class="pw-muted">Giá ghi vào đơn lúc người tập mua; đổi giá sau đó không ảnh hưởng lượt đã nhận. Nếu tổng thù lao một tháng từ 5.000.000 ₫ trở lên, Công Viên Chức liên hệ bạn trước khi chi để xử lý thuế thu nhập cá nhân theo quy định. Xem <a href="<?php echo esc_url( home_url( '/dieu-khoan-su-dung/' ) ); ?>">Điều khoản, mục 8a</a>.</p>
		</div>
		<?php endif; ?>
	</div>
	<?php cvc_pw_render_payout( $me ); ?>
	<?php
}

/** 30/12/2026: tài khoản nhận thù lao – lưu mã hóa ở máy chủ; trang chỉ hiện số đã che. */
function cvc_pw_render_payout( array $me ): void {
	$p = is_array( $me['payout'] ?? null ) ? $me['payout'] : null;
	?>
	<div class="pw-card" id="pw-tai-khoan" style="margin-top:16px">
		<h3><i class="fa-solid fa-building-columns" aria-hidden="true"></i> Tài khoản nhận thù lao</h3>
		<?php if ( $p ) : ?>
			<p>Đang dùng: <b><?php echo esc_html( (string) $p['bank'] ); ?></b> · số tài khoản <b><?php echo esc_html( (string) $p['account_masked'] ); ?></b> · <?php echo esc_html( (string) $p['holder'] ); ?><?php echo '' !== (string) ( $p['branch'] ?? '' ) ? ' · ' . esc_html( (string) $p['branch'] ) : ''; ?>.</p>
		<?php else : ?>
			<p class="pw-note">Bạn chưa khai tài khoản nhận thù lao. Công Viên Chức chi ngày 15 hằng tháng bằng chuyển khoản – hãy khai trước để không bị lỡ kỳ chi.</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pw-form-grid" style="display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));margin-top:10px" autocomplete="off">
			<?php wp_nonce_field( 'cvc_pw_payout' ); ?>
			<input type="hidden" name="action" value="cvc_pw_payout">
			<label style="display:grid;gap:4px">Ngân hàng <input type="text" name="bank" required maxlength="120" placeholder="VD: Vietcombank" value="<?php echo esc_attr( (string) ( $p['bank'] ?? '' ) ); ?>"></label>
			<label style="display:grid;gap:4px">Số tài khoản <input type="text" name="account" required inputmode="numeric" pattern="[0-9 ]{6,24}" maxlength="24" placeholder="<?php echo $p ? 'Nhập lại đủ số khi đổi' : 'Chỉ chữ số'; ?>"></label>
			<label style="display:grid;gap:4px">Chủ tài khoản <input type="text" name="holder" required maxlength="120" placeholder="Đúng họ tên trên hồ sơ" value="<?php echo esc_attr( (string) ( $p['holder'] ?? '' ) ); ?>"></label>
			<label style="display:grid;gap:4px">Chi nhánh (nếu có) <input type="text" name="branch" maxlength="120" value="<?php echo esc_attr( (string) ( $p['branch'] ?? '' ) ); ?>"></label>
			<p style="grid-column:1/-1;margin:0"><button type="submit" class="pw-btn is-gold is-sm"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?php echo $p ? 'Đổi tài khoản' : 'Lưu tài khoản'; ?></button></p>
		</form>
		<p class="pw-muted">Số tài khoản được mã hóa khi lưu; chỉ quản trị xem đủ để chuyển khoản, trang này chỉ hiện 4 số cuối. Chủ tài khoản nên trùng họ tên trên hồ sơ cộng tác viên – khác tên thì quản trị liên hệ trước khi chi. Mỗi lần đổi, quản trị nhận email báo.</p>
	</div>
	<?php
}

/**
 * 30/12/2026: khung giờ trống hằng tuần – người tập đặt gọi 1-1 / hội đồng / buổi thủ khoa chọn được ngay giờ bạn mở.
 * Bản cho điện thoại (anh Nhật: lưới 7 cột bị tràn): chọn từng ngày bằng thẻ T2…CN, giờ chia 3 buổi có màu riêng
 * (sáng vàng, chiều xanh, tối tím), ô bấm lớn, chọn nhanh cả buổi, mẫu sẵn, chép giờ sang ngày khác, thanh lưu dính đáy.
 * Không có JavaScript: mọi ngày hiện xếp chồng, vẫn tích và lưu được.
 */
function cvc_pw_render_slots( array $me ): void {
	$have  = array_flip( (array) ( $me['availability'] ?? array() ) );
	$days  = array( 1 => array( 'T2', 'Thứ Hai' ), 2 => array( 'T3', 'Thứ Ba' ), 3 => array( 'T4', 'Thứ Tư' ), 4 => array( 'T5', 'Thứ Năm' ), 5 => array( 'T6', 'Thứ Sáu' ), 6 => array( 'T7', 'Thứ Bảy' ), 7 => array( 'CN', 'Chủ nhật' ) );
	$bands = array(
		'sang'  => array( 'Buổi sáng', 'fa-sun', 6, 11 ),
		'chieu' => array( 'Buổi chiều', 'fa-cloud-sun', 12, 17 ),
		'toi'   => array( 'Buổi tối', 'fa-moon', 18, 21 ),
	);
	$is_tk = 'thu_khoa' === ( $me['role'] ?? '' );
	$is_ex = 'chuyen_gia_qlda' === ( $me['role'] ?? '' ); // 31/12/2026
	$need  = $is_ex ? true : ( $is_tk ? ! empty( $me['accepts_coach'] ) : ! empty( $me['accepts_live'] ) );
	$cnt   = array();
	foreach ( array_keys( $have ) as $v ) {
		$d         = (int) substr( (string) $v, 0, 1 );
		$cnt[ $d ] = ( $cnt[ $d ] ?? 0 ) + 1;
	}
	$first = 1;
	for ( $d = 1; $d <= 7; $d++ ) {
		if ( ! empty( $cnt[ $d ] ) ) {
			$first = $d;
			break;
		}
	}
	?>
	<style>
	.gt{--gt-ink:#13283d;--gt-mute:#5c6672;--gt-ln:#dfe5ec;display:grid;gap:14px;max-width:760px}
	.gt *{box-sizing:border-box}
	.gt-intro{margin:0;color:var(--gt-mute);font-size:14.5px;line-height:1.55}
	.gt-days{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;position:sticky;top:0;z-index:3;background:#fff;padding:6px 0}
	.gt-day{position:relative;display:grid;place-items:center;gap:1px;min-height:52px;border:1.5px solid var(--gt-ln);border-radius:14px;background:#fff;font:inherit;font-weight:800;font-size:15px;color:var(--gt-ink);cursor:pointer;padding:4px 0}
	.gt-day small{font-weight:600;font-size:11px;color:var(--gt-mute)}
	.gt-day[aria-selected="true"]{border-color:#b8862b;background:#fffaf0;box-shadow:0 4px 12px #b8862b26}
	.gt-day.has small{color:#1d5c3a;font-weight:800}
	.gt-day:focus-visible,.gt-chip:focus-within,.gt-act:focus-visible{outline:3px solid #c99c4399;outline-offset:2px}
	.gt-panel{display:grid;gap:12px}
	.gt.is-js .gt-panel:not(.is-on){display:none}
	.gt-ph{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:0}
	.gt-ph h3{margin:0;font-size:17px;color:var(--gt-ink)}
	.gt-band{border-radius:16px;padding:12px;display:grid;gap:10px;border:1px solid}
	.gt-band.is-sang{background:#fff7e3;border-color:#f0d58a;--gt-on:#b8862b}
	.gt-band.is-chieu{background:#e9f4fb;border-color:#a9cfe6;--gt-on:#1f6f9e}
	.gt-band.is-toi{background:#f1ecfb;border-color:#c9bcee;--gt-on:#5b3a9c}
	.gt-bh{display:flex;align-items:center;justify-content:space-between;gap:8px}
	.gt-bh b{display:flex;align-items:center;gap:8px;font-size:15px;color:var(--gt-ink)}
	.gt-bh b i{color:var(--gt-on)}
	.gt-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
	.gt-chip{position:relative;display:block;cursor:pointer;margin:0}
	.gt-chip input{position:absolute;opacity:0;width:1px;height:1px}
	.gt-chip span{display:flex;align-items:center;justify-content:center;gap:5px;min-height:44px;border-radius:12px;background:#fff;border:1.5px solid #ffffffaa;font-weight:700;font-size:15px;color:var(--gt-ink);font-variant-numeric:tabular-nums;transition:background .15s,color .15s}
	.gt-chip input:checked+span{background:var(--gt-on);border-color:var(--gt-on);color:#fff}
	.gt-chip input:checked+span::before{content:"✓";font-size:13px}
	.gt-act{border:1px solid var(--gt-ln);background:#fff;border-radius:10px;padding:7px 11px;font:inherit;font-size:13.5px;font-weight:700;color:var(--gt-ink);cursor:pointer}
	.gt-act.is-soft{background:transparent;border-color:transparent;text-decoration:underline;padding:4px 6px}
	.gt-box{border:1px solid var(--gt-ln);border-radius:16px;padding:12px;display:grid;gap:10px;background:#fbfcfd}
	.gt-box h4{margin:0;font-size:14.5px;color:var(--gt-ink)}
	.gt-row{display:flex;flex-wrap:wrap;gap:8px}
	.gt-sum{margin:0;font-size:13.5px;color:var(--gt-mute);line-height:1.6}
	.gt-sum b{color:var(--gt-ink)}
	.gt-bar{position:sticky;bottom:12px;z-index:5;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:16px;background:#13283d;color:#fff;box-shadow:0 10px 26px #13283d40}
	.gt-bar span{font-size:14px}
	.gt-bar button{border:0;border-radius:12px;padding:11px 16px;font:inherit;font-weight:800;background:linear-gradient(135deg,#d8ad55,#b8862b);color:#fff;cursor:pointer;white-space:nowrap}
	.gt-bar.is-dirty span::after{content:" · chưa lưu";color:#f3d28c;font-weight:700}
	@media (max-width:900px){.gt-bar{bottom:76px}}
	@media (max-width:420px){.gt-grid{gap:6px}.gt-chip span{font-size:14px;min-height:42px}.gt-days{gap:4px}.gt-day{font-size:14px;border-radius:12px}}
	@media (max-width:340px){.gt-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
	</style>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="gt" data-gt>
		<?php wp_nonce_field( 'cvc_pw_slots' ); ?>
		<input type="hidden" name="action" value="cvc_pw_slots">
		<?php if ( $is_ex ) : ?>
			<p class="gt-intro">Chọn giờ bạn có thể <b>bắt đầu</b> buổi phỏng vấn thử 40 phút hoặc buổi hướng dẫn 1-1 (giờ Việt Nam). Người mua Gói chuyên sâu được giao cho bạn thấy các giờ này trong 14 ngày tới, nên chốt lịch qua email nhanh hơn. Quản trị cũng thấy số giờ bạn mở khi giao đơn.</p>
			<div class="gt-box">
				<h4><i class="fa-solid fa-layer-group" aria-hidden="true"></i> Số đơn nhận cùng lúc</h4>
				<label style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:14.5px">Tối đa
					<select name="deep_max_open" style="min-height:40px;border:1px solid #cbd5e1;border-radius:10px;padding:4px 10px;font:inherit">
						<option value="0"<?php selected( null === ( $me['deep_max_open'] ?? null ) ); ?>>Không giới hạn</option>
						<?php for ( $i = 1; $i <= 10; $i++ ) : ?><option value="<?php echo (int) $i; ?>"<?php selected( (int) ( $me['deep_max_open'] ?? 0 ), $i ); ?>><?php echo (int) $i; ?> đơn</option><?php endfor; ?>
					</select>
					đang làm cùng lúc
				</label>
				<p class="gt-sum">Mỗi đơn gồm 2 bài viết chấm trong 48 giờ và 1 buổi phỏng vấn thử (bản 1-1 thêm 2 buổi hướng dẫn). Đủ số đơn bạn đặt thì quản trị không giao thêm cho tới khi bạn gửi xong phiếu một đơn. Hiện bạn đang làm <b><?php echo (int) ( $me['deep_open'] ?? 0 ); ?></b> đơn.</p>
			</div>
		<?php else : ?>
			<p class="gt-intro">Chọn giờ bạn sẵn sàng <b>bắt đầu</b> một buổi 60 phút (giờ Việt Nam). Người tập đặt <?php echo $is_tk ? 'buổi hướng dẫn ôn vòng 1' : 'gọi 1-1 hoặc hội đồng thi thử'; ?> thấy ngay các giờ này trong 14 ngày tới, và lượt đặt đúng giờ bạn mở được ưu tiên giao cho bạn. Giờ đã có buổi chốt tự ẩn.<?php echo $is_tk ? ' Người ôn thường đặt buổi tối và cuối tuần, nhất là 2–4 tuần trước ngày thi.' : ''; ?></p>
		<?php endif; ?>
		<?php if ( ! $need ) : ?><p class="pw-note" style="margin:0"><?php echo $is_tk ? 'Hồ sơ của bạn chưa bật nhận buổi hướng dẫn 1-1.' : 'Hồ sơ của bạn chưa bật nhận gọi 1-1.'; ?> Giờ trống chỉ dùng khi bạn nhận lượt trực tuyến – cập nhật ở mục Hồ sơ.</p><?php endif; ?>

		<div class="gt-days" role="tablist" aria-label="Chọn ngày trong tuần" data-gt-days hidden>
			<?php foreach ( $days as $dk => $dl ) : ?>
				<button type="button" class="gt-day<?php echo ! empty( $cnt[ $dk ] ) ? ' has' : ''; ?>" role="tab" id="gt-tab-<?php echo (int) $dk; ?>" aria-controls="gt-p-<?php echo (int) $dk; ?>" aria-selected="<?php echo $dk === $first ? 'true' : 'false'; ?>" data-gt-day="<?php echo (int) $dk; ?>"><?php echo esc_html( $dl[0] ); ?><small data-gt-n="<?php echo (int) $dk; ?>"><?php echo ! empty( $cnt[ $dk ] ) ? (int) $cnt[ $dk ] . ' giờ' : '–'; ?></small></button>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $days as $dk => $dl ) : ?>
			<section class="gt-panel<?php echo $dk === $first ? ' is-on' : ''; ?>" id="gt-p-<?php echo (int) $dk; ?>" role="tabpanel" aria-labelledby="gt-tab-<?php echo (int) $dk; ?>" data-gt-panel="<?php echo (int) $dk; ?>">
				<div class="gt-ph"><h3><?php echo esc_html( $dl[1] ); ?></h3><button type="button" class="gt-act is-soft" data-gt-clear-day>Bỏ hết ngày này</button></div>
				<?php foreach ( $bands as $bk => $b ) : ?>
					<div class="gt-band is-<?php echo esc_attr( $bk ); ?>" data-gt-band>
						<div class="gt-bh"><b><i class="fa-solid <?php echo esc_attr( $b[1] ); ?>" aria-hidden="true"></i> <?php echo esc_html( $b[0] ); ?></b><button type="button" class="gt-act" data-gt-all>Chọn cả buổi</button></div>
						<div class="gt-grid">
							<?php for ( $h = $b[2]; $h <= $b[3]; $h++ ) : foreach ( array( '00', '30' ) as $mm ) : $hm = sprintf( '%02d:%s', $h, $mm ); $v = $dk . '-' . $hm; ?>
								<label class="gt-chip"><input type="checkbox" name="slots[]" value="<?php echo esc_attr( $v ); ?>"<?php checked( isset( $have[ $v ] ) ); ?> aria-label="<?php echo esc_attr( $dl[1] . ' ' . $hm ); ?>"><span><?php echo esc_html( $hm ); ?></span></label>
							<?php endforeach; endfor; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>

		<div class="gt-box" data-gt-tools hidden>
			<h4><i class="fa-regular fa-copy" aria-hidden="true"></i> Chép giờ của <span data-gt-cur>ngày đang xem</span> sang</h4>
			<div class="gt-row">
				<button type="button" class="gt-act" data-gt-copy="1,2,3,4,5">Các ngày thường (T2–T6)</button>
				<button type="button" class="gt-act" data-gt-copy="6,7">Cuối tuần</button>
				<button type="button" class="gt-act" data-gt-copy="1,2,3,4,5,6,7">Cả tuần</button>
			</div>
			<h4><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Chọn nhanh theo mẫu</h4>
			<div class="gt-row">
				<button type="button" class="gt-act" data-gt-preset="1,2,3,4,5|19:00,19:30,20:00">Tối ngày thường 19:00–20:00</button>
				<button type="button" class="gt-act" data-gt-preset="6,7|08:00,08:30,09:00,09:30,10:00">Sáng cuối tuần 8:00–10:00</button>
				<button type="button" class="gt-act" data-gt-preset="6,7|14:00,14:30,15:00,15:30,16:00">Chiều cuối tuần 14:00–16:00</button>
				<button type="button" class="gt-act is-soft" data-gt-clear-all>Xóa hết cả tuần</button>
			</div>
			<p class="gt-sum" data-gt-sum></p>
		</div>

		<div class="gt-bar" data-gt-bar>
			<span><b data-gt-total><?php echo count( $have ); ?></b> / 42 khung mỗi tuần</span>
			<button type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Lưu giờ trống</button>
		</div>
		<p class="pw-muted" style="margin:0!important"><?php echo $is_ex ? 'Giờ trống chỉ để người mua và quản trị thấy lúc bạn rảnh; lịch phỏng vấn thử vẫn chốt với người mua qua email rồi vào phòng họp trong hồ sơ của bạn.' : 'Hai khung cách nhau dưới 60 phút vẫn chỉ nhận 1 buổi. Giờ người tập tự đề xuất ngoài giờ bạn mở vẫn có thể được giao – ở Việc được giao, giờ nằm trong khung của bạn có nhãn "giờ bạn mở".'; ?></p>
	</form>
	<script>
	(function(){
		var f=document.querySelector('[data-gt]');if(!f){return;}
		var MAX=42,DN={1:'T2',2:'T3',3:'T4',4:'T5',5:'T6',6:'T7',7:'CN'},FULL={1:'Thứ Hai',2:'Thứ Ba',3:'Thứ Tư',4:'Thứ Năm',5:'Thứ Sáu',6:'Thứ Bảy',7:'Chủ nhật'};
		f.classList.add('is-js');f.querySelector('[data-gt-days]').hidden=false;f.querySelector('[data-gt-tools]').hidden=false;
		var $$=function(s,el){return Array.prototype.slice.call((el||f).querySelectorAll(s));};
		var bar=f.querySelector('[data-gt-bar]'),total=f.querySelector('[data-gt-total]'),sum=f.querySelector('[data-gt-sum]'),cur=f.querySelector('[data-gt-cur]');
		var day=+(f.querySelector('.gt-day[aria-selected="true"]')||{}).getAttribute('data-gt-day')||1;
		function box(d,hm){return f.querySelector('input[value="'+d+'-'+hm+'"]');}
		function checked(){return $$('input[name="slots[]"]:checked');}
		function refresh(dirty){
			var c=checked(),by={};
			c.forEach(function(i){var p=i.value.split('-');(by[p[0]]=by[p[0]]||[]).push(p[1]);});
			total.textContent=c.length;
			for(var d=1;d<=7;d++){var n=f.querySelector('[data-gt-n="'+d+'"]'),k=(by[d]||[]).length;n.textContent=k?k+' giờ':'–';n.parentNode.classList.toggle('has',k>0);}
			var parts=[];for(var e=1;e<=7;e++){if(by[e]){parts.push('<b>'+DN[e]+'</b> '+by[e].join(', '));}}
			sum.innerHTML=parts.length?'Đã chọn: '+parts.join(' · '):'Chưa chọn giờ nào.';
			if(dirty){bar.classList.add('is-dirty');}
		}
		function show(d){day=d;$$('.gt-day').forEach(function(b){b.setAttribute('aria-selected',+b.getAttribute('data-gt-day')===d?'true':'false');});$$('[data-gt-panel]').forEach(function(p){p.classList.toggle('is-on',+p.getAttribute('data-gt-panel')===d);});cur.textContent=FULL[d];}
		function setMany(list,on){var room=MAX-checked().length,skip=0;list.forEach(function(i){if(on&&!i.checked){if(room>0){i.checked=true;room--;}else{skip++;}}else if(!on){i.checked=false;}});if(skip){alert('Tối đa '+MAX+' khung mỗi tuần – bỏ bớt giờ ở ngày khác rồi chọn tiếp.');}refresh(true);}
		$$('.gt-day').forEach(function(b){b.addEventListener('click',function(){show(+b.getAttribute('data-gt-day'));});});
		f.querySelector('[data-gt-days]').addEventListener('keydown',function(e){if(e.key!=='ArrowRight'&&e.key!=='ArrowLeft'){return;}var d=day+(e.key==='ArrowRight'?1:-1);d=d<1?7:(d>7?1:d);show(d);f.querySelector('[data-gt-day="'+d+'"]').focus();});
		f.addEventListener('change',function(e){if(e.target.name==='slots[]'&&e.target.checked&&checked().length>MAX){e.target.checked=false;alert('Tối đa '+MAX+' khung mỗi tuần.');}refresh(true);});
		$$('[data-gt-all]').forEach(function(b){b.addEventListener('click',function(){var ins=$$('input',b.closest('[data-gt-band]'));setMany(ins,ins.some(function(i){return !i.checked;}));});});
		$$('[data-gt-clear-day]').forEach(function(b){b.addEventListener('click',function(){setMany($$('input',b.closest('[data-gt-panel]')),false);});});
		f.querySelector('[data-gt-clear-all]').addEventListener('click',function(){if(confirm('Xóa hết giờ trống của cả tuần?')){setMany($$('input[name="slots[]"]'),false);}});
		$$('[data-gt-copy]').forEach(function(b){b.addEventListener('click',function(){
			var src=$$('input:checked',f.querySelector('[data-gt-panel="'+day+'"]')).map(function(i){return i.value.split('-')[1];});
			b.getAttribute('data-gt-copy').split(',').map(Number).filter(function(d){return d!==day;}).forEach(function(d){setMany($$('input',f.querySelector('[data-gt-panel="'+d+'"]')),false);setMany(src.map(function(hm){return box(d,hm);}).filter(Boolean),true);});
		});});
		$$('[data-gt-preset]').forEach(function(b){b.addEventListener('click',function(){var p=b.getAttribute('data-gt-preset').split('|'),ds=p[0].split(','),hs=p[1].split(','),l=[];ds.forEach(function(d){hs.forEach(function(hm){var i=box(d,hm);if(i){l.push(i);}});});setMany(l,true);show(+ds[0]);});});
		window.addEventListener('beforeunload',function(e){if(bar.classList.contains('is-dirty')&&!f.dataset.sending){e.preventDefault();e.returnValue='';}});
		f.addEventListener('submit',function(){f.dataset.sending='1';});
		show(day);refresh(false);
	})();
	</script>
	<?php
}

/* ------------------------------------------------------------------ hồ sơ */
function cvc_pw_render_profile( array $me ): void {
	$is_tk = 'thu_khoa' === ( $me['role'] ?? '' );
	$ach   = (array) ( $me['achievement'] ?? array() );
	$rows  = array_filter(
		array(
			'Họ tên hiển thị'    => (string) ( $me['full_name'] ?? '' ),
			'Đơn vị công tác'    => (string) ( $me['organization'] ?? '' ),
			'Vai trò'            => $is_tk ? 'Thủ khoa / điểm cao vòng 1 – hướng dẫn ôn' : cvc_partner_role_label( (string) ( $me['role'] ?? 'giao_vien' ) ), // 30/12/2026: chuyên gia QLDA không còn hiện là giáo viên
			'Hạng được duyệt'    => $is_tk ? (string) ( $me['title_label'] ?? '' ) : (string) ( $me['tier_label'] ?? 'Chờ duyệt' ),
			'Danh hiệu'          => $is_tk && $ach ? trim( ( $ach['exam'] ?? '' ) . ( ! empty( $ach['year'] ) ? ' (' . $ach['year'] . ')' : '' ) . ( ! empty( $ach['position'] ) ? ' · vị trí ' . $ach['position'] : '' ) ) : '',
			'Môn'                => $is_tk ? '' : implode( ', ', (array) ( $me['subject_labels'] ?? array() ) ),
			'Cấp'                => $is_tk ? '' : implode( ', ', array_map( static fn ( $l ) => array( 'th' => 'Tiểu học', 'thcs' => 'THCS' )[ $l ] ?? $l, (array) ( $me['levels'] ?? array() ) ) ),
			'Nhận lượt'          => implode( ', ', array_filter( array( ! empty( $me['accepts_async'] ) ? 'chấm video' : '', ! empty( $me['accepts_live'] ) ? 'gọi 1-1 / hội đồng' : '', ! empty( $me['accepts_coach'] ) ? 'hướng dẫn ôn vòng 1' : '' ) ) ),
			'Email Google xem video' => (string) ( $me['google_email'] ?? '' ),
			'Phòng họp cố định'  => (string) ( $me['meeting_url'] ?? '' ),
			'Cam kết liêm chính' => ! empty( $me['committed_at'] ) ? 'Đã xác nhận đủ 5 mục' : 'Chưa xác nhận',
			'Thỏa thuận hợp tác' => ! empty( $me['agreement_signed_at'] ) ? 'Đã ký – bản ' . (string) $me['agreement_version'] : 'Chưa ký',
			'Ngày gửi hồ sơ'     => (string) ( $me['created'] ?? '' ),
		)
	);
	?>
	<div class="pw-sec-head"><div><h2>Hồ sơ cộng tác viên</h2><p>Thông tin người tập thấy là họ tên hiển thị, hạng / danh hiệu và môn. Email, minh chứng, phòng họp chỉ quản trị và người đã đặt lịch thấy.</p></div><a class="pw-btn is-gold" href="<?php echo esc_url( home_url( strtok( cvc_partner_form_path( (string) ( $me['role'] ?? 'giao_vien' ) ), '#' ) ) ); ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i> Cập nhật hồ sơ</a></div>
	<div class="pw-card">
		<dl class="pw-dl">
			<?php foreach ( $rows as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?>
		</dl>
		<?php if ( ! empty( $me['review_note'] ) ) : ?><p class="pw-note"><b>Ghi chú của quản trị:</b> <?php echo esc_html( (string) $me['review_note'] ); ?></p><?php endif; ?>
		<p class="pw-muted">Đổi hạng, môn, cấp, email Google hoặc phòng họp sẽ đưa hồ sơ về trạng thái chờ duyệt lại để đối chiếu minh chứng.</p>
	</div>
	<?php cvc_pw_render_public( $me ); ?>
	<?php
}

/**
 * 26/12/2026 (bước 1 hồ sơ công khai): ảnh đại diện (dùng chung ảnh tài khoản, chỉ ảnh thật: tải lên / Google)
 * + cách hiện đơn vị công tác + cam kết không nhận góp ý cho kỳ thi mình tham gia ra đề, chấm thi. Xem trước thẻ hồ sơ.
 */
function cvc_pw_render_public( array $me ): void {
	$token = cvc_auth_token();
	$opt   = $token ? ( new CVC_Api_Client( null, 10 ) )->get( '/api/profile/avatar/options', array(), $token ) : array( 'ok' => false );
	$av    = ! empty( $opt['ok'] ) ? (array) ( $opt['data']['data'] ?? array() ) : array();
	$img   = (string) ( $me['avatar'] ?? '' );
	$src   = (string) ( $me['avatar_source'] ?? '' );
	$real  = '' !== $img && 'preset' !== $src && 'rejected' !== ( $me['avatar_check'] ?? '' );
	$vis   = (string) ( $me['org_visibility'] ?? 'general' );
	$org   = trim( (string) ( $me['organization'] ?? '' ) );
	$sug   = (string) ( $me['org_suggest'] ?? '' );
	$is_tk = 'thu_khoa' === ( $me['role'] ?? '' );
	$fame  = ! empty( $av['fame_consent'] ) ? '1' : '';
	$check = array( 'pending' => 'Ảnh đang được kiểm duyệt tự động (vài phút).', 'rejected' => 'Ảnh trước đã bị gỡ vì chưa phù hợp – hãy chọn ảnh khác.', 'reported' => 'Ảnh đang được quản trị viên xem lại.' );
	$role  = $is_tk ? (string) ( $me['title_label'] ?? 'Thủ khoa / điểm cao vòng 1' ) : (string) ( $me['tier_label'] ?? 'Giáo viên góp ý' );
	?>
	<div class="pw-sec-head" id="cong-khai"><div><h2>Ảnh đại diện và hồ sơ công khai</h2><p>Người tập tin và chọn hồ sơ có ảnh thật, thông tin rõ ràng. Bạn quyết định đơn vị công tác hiện thế nào – có thể chỉ ghi chung, không nêu tên trường.</p></div></div>
	<div class="pw-pub">
		<div class="pw-card pw-pub-av">
			<h3>Ảnh đại diện</h3>
			<div class="pw-pub-row">
				<?php echo cvc_avatar_html( (string) ( $me['full_name'] ?? '' ), $img ?: null, 88, 'is-lg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div>
					<?php if ( isset( $check[ (string) ( $me['avatar_check'] ?? '' ) ] ) ) : ?><p class="pw-note"><?php echo esc_html( $check[ (string) $me['avatar_check'] ] ); ?></p><?php endif; ?>
					<?php if ( '' !== $img && 'preset' === $src ) : ?><p class="pw-note">Bạn đang dùng ảnh minh họa. Hồ sơ cộng tác viên cần <b>ảnh chân dung thật</b>; ảnh minh họa sẽ không hiện trên hồ sơ công khai.</p><?php endif; ?>
					<p class="pw-muted" style="margin-top:0!important">Ảnh chân dung rõ mặt, nền gọn, không đeo kính râm, không chèn chữ, logo, số điện thoại. Đây là ảnh chung của tài khoản (hiện cả ở đầu trang, bảng xếp hạng).</p>
				</div>
			</div>
			<form class="cvc-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'cvc_avatar' ); ?>
				<input type="hidden" name="action" value="cvc_avatar"><input type="hidden" name="op" value="upload"><input type="hidden" name="back" value="partner">
				<?php if ( $fame ) : ?><input type="hidden" name="fame_consent" value="1"><?php endif; ?>
				<?php cvc_render_image_picker( 'file', 'cover' ); ?>
				<button type="submit" class="pw-btn is-gold"><i class="fa-solid fa-upload" aria-hidden="true"></i> <?php echo $real ? 'Đổi ảnh' : 'Tải ảnh chân dung'; ?></button>
			</form>
			<div class="pw-pub-alt">
				<?php if ( ! empty( $av['google'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cvc_avatar' ); ?>
						<input type="hidden" name="action" value="cvc_avatar"><input type="hidden" name="op" value="google"><input type="hidden" name="back" value="partner">
						<?php if ( $fame ) : ?><input type="hidden" name="fame_consent" value="1"><?php endif; ?>
						<button type="submit" class="pw-btn is-soft"><i class="fa-brands fa-google" aria-hidden="true"></i> Dùng ảnh tài khoản Google</button>
					</form>
				<?php endif; ?>
				<?php if ( '' !== $img ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cvc_avatar' ); ?>
						<input type="hidden" name="action" value="cvc_avatar"><input type="hidden" name="op" value="remove"><input type="hidden" name="back" value="partner">
						<button type="submit" class="pw-btn is-soft">Xóa ảnh</button>
					</form>
				<?php endif; ?>
			</div>
		</div>

		<div class="pw-card pw-pub-org">
			<h3>Đơn vị công tác hiện thế nào?</h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-pw-pub>
				<?php wp_nonce_field( 'cvc_pw_public' ); ?>
				<input type="hidden" name="action" value="cvc_pw_public">
				<label class="pw-opt"><input type="radio" name="org_visibility" value="general" <?php checked( $vis, 'general' ); ?>> <span><b>Chỉ ghi chung</b> <small>khuyên dùng – không nêu tên trường, cơ quan</small></span></label>
				<div class="pw-opt-sub">
					<label for="pw-org-pub">Dòng hiển thị</label>
					<input id="pw-org-pub" type="text" name="org_public" maxlength="150" value="<?php echo esc_attr( (string) ( $me['org_public'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $sug ); ?>" data-pw-orgpub>
					<small>Để trống sẽ dùng: “<?php echo esc_html( $sug ); ?>”. Có thể thêm tỉnh, số năm kinh nghiệm (VD “Giáo viên THCS · Quảng Ngãi · 12 năm”).</small>
				</div>
				<label class="pw-opt<?php echo '' === $org ? ' is-off' : ''; ?>"><input type="radio" name="org_visibility" value="full" <?php checked( $vis, 'full' ); ?> <?php disabled( '' === $org ); ?>> <span><b>Ghi đủ tên đơn vị</b> <small><?php echo '' !== $org ? esc_html( $org ) : 'hồ sơ chưa có đơn vị công tác'; ?></small></span></label>
				<label class="pw-opt"><input type="radio" name="org_visibility" value="hidden" <?php checked( $vis, 'hidden' ); ?>> <span><b>Không hiện đơn vị</b></span></label>
				<p class="pw-muted">Hồ sơ công khai chỉ ghi đơn vị bằng chữ, không dùng logo của trường, cơ quan, và luôn kèm dòng “Ý kiến cá nhân, không đại diện đơn vị công tác”. Đơn vị đầy đủ và minh chứng vẫn chỉ quản trị xem.</p>
				<label class="pw-coi"><input type="checkbox" name="coi" value="1" <?php checked( ! empty( $me['coi_committed_at'] ) ); ?>> <span>Tôi cam kết <b>không nhận góp ý, hướng dẫn cho kỳ thi mà tôi tham gia ra đề, coi thi, chấm thi hoặc là thành viên Hội đồng tuyển dụng</b>, và báo ngay cho Công Viên Chức nếu được phân công vào các việc đó.</span></label>
				<button type="submit" class="pw-btn is-gold"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Lưu cách hiển thị</button>
			</form>
		</div>

		<div class="pw-card pw-pub-prev" aria-live="polite">
			<h3>Xem trước thẻ hồ sơ</h3>
			<div class="pw-prev">
				<?php echo cvc_avatar_html( (string) ( $me['full_name'] ?? '' ), $real ? $img : null, 64 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div>
					<b><?php echo esc_html( (string) ( $me['full_name'] ?? '' ) ); ?></b>
					<span class="pw-prev-role"><?php echo esc_html( $role ); ?></span>
					<span class="pw-prev-org" data-pw-prev-org data-full="<?php echo esc_attr( $org ); ?>" data-sug="<?php echo esc_attr( $sug ); ?>"><?php echo esc_html( (string) ( $me['org_display'] ?? '' ) ); ?></span>
					<small>Ý kiến cá nhân, không đại diện đơn vị công tác</small>
				</div>
			</div>
			<p class="pw-muted">Trang danh sách giảng viên sẽ mở khi đủ người được duyệt; hồ sơ chỉ hiện khi bạn ở trạng thái hoạt động và có ảnh thật.</p>
			<?php if ( ! empty( $me['coi_committed_at'] ) ) : ?><p class="pw-ok"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Đã cam kết không xung đột lợi ích</p><?php endif; ?>
		</div>
	</div>
	<script>(function(){var f=document.querySelector('[data-pw-pub]'),o=document.querySelector('[data-pw-prev-org]');if(!f||!o){return;}var t=f.querySelector('[data-pw-orgpub]');function u(){var v=(f.querySelector('input[name=org_visibility]:checked')||{}).value;o.textContent=v==='full'?o.dataset.full:(v==='hidden'?'':(t.value.trim()||o.dataset.sug));}f.addEventListener('change',u);t.addEventListener('input',u);})();</script>
	<?php
}
