<?php
/**
 * 30/12/2026 – Bàn làm việc của cộng tác viên (/ban-lam-viec/…): khu riêng, khung trang riêng, khác hẳn tài khoản học viên.
 * Kế hoạch "Kế hoạch trang làm việc riêng cho giáo viên, chuyên gia, thủ khoa" – anh Nhật chọn giai đoạn 1 + 2.
 *  - Trang: hom-nay (mặc định), viec, cham/{id}, cham-thu[/{id}], lich, so-tay, thu-nhap, ho-so, ho-so-dang-ky, xac-minh.
 *  - Ai đã chọn vai trò khi đăng ký luôn vào khu này (kể cả khi hồ sơ còn dở); chế độ học viên mở bằng nút chuyển.
 *  - Quản trị: /ban-lam-viec/?xem={user_id} = xem như cộng tác viên, chỉ đọc (API ghi audit, chỉ GET).
 * API: GET/PUT /api/me/partner/draft, GET/PUT /api/me/partner/samples[/{id}], PUT /api/me/mentor-jobs/{id}/draft, POST /api/me/partner/ai-draft.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_WS_MODE_COOKIE = 'cvc_mode';

function cvc_ws_url( string $view = '', array $args = array() ): string {
	$url = home_url( '/ban-lam-viec/' . ( '' !== $view ? trim( $view, '/' ) . '/' : '' ) );
	if ( ! empty( $GLOBALS['cvc_view_as'] ) ) {
		$args['xem'] = (int) $GLOBALS['cvc_view_as'];
	}
	return $args ? add_query_arg( $args, $url ) : $url;
}

/** Người dùng đang chọn chế độ học viên (bấm "Chế độ học viên" trong Bàn làm việc). */
function cvc_ws_learner_mode(): bool {
	return 'hoc-vien' === ( $_COOKIE[ CVC_WS_MODE_COOKIE ] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

function cvc_ws_set_mode( string $mode ): void {
	$v = 'hoc-vien' === $mode ? 'hoc-vien' : '';
	setcookie( CVC_WS_MODE_COOKIE, $v, array( 'expires' => '' === $v ? time() - 3600 : time() + 30 * DAY_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	$_COOKIE[ CVC_WS_MODE_COOKIE ] = $v;
}

/**
 * Ngữ cảnh 1 lần cho mỗi trang: vai trò, hồ sơ, bản dở, chế độ xem như.
 *
 * @return array{view_as:int, me:?array, ins:?array, draft:?array, role:string, intent:string, is_tk:bool, is_ex:bool, is_gv:bool, has_mentor_role:bool, name:string}
 */
function cvc_ws_ctx(): array {
	static $ctx = null;
	if ( null !== $ctx ) {
		return $ctx;
	}
	$view_as = 0;
	if ( isset( $_GET['xem'] ) && function_exists( 'cvc_user_is_admin' ) && cvc_user_is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification
		$view_as                  = absint( $_GET['xem'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$GLOBALS['cvc_view_as']   = $view_as;
	}
	$token = cvc_auth_token();
	$api   = new CVC_Api_Client( null, 10 );
	$me    = null;
	if ( $token ) {
		$r  = $api->get( '/api/me/mentor', array(), $token );
		$me = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? $r['data']['data'] : null;
	}
	$ins = null;
	if ( $token ) {
		$r   = $api->get( '/api/me/instructor', array(), $token );
		$ins = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? $r['data']['data'] : null;
	}
	$draft = null;
	if ( $token && ! $me ) {
		$r     = $api->get( '/api/me/partner/draft', array(), $token );
		$draft = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? $r['data']['data'] : null;
	}
	$intent = $view_as ? '' : cvc_partner_info()['intent'];
	$hint   = sanitize_key( (string) ( $_GET['vai-tro'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$hint   = array( 'giao-vien' => 'giao_vien', 'thu-khoa' => 'thu_khoa', 'chuyen-gia-qlda' => 'chuyen_gia_qlda' )[ $hint ] ?? '';
	$role   = (string) ( $me['role'] ?? ( $draft['role'] ?? '' ) );
	if ( '' === $role ) {
		$role = '' !== $hint ? $hint : ( in_array( $intent, array( 'giao_vien', 'thu_khoa', 'chuyen_gia_qlda' ), true ) ? $intent : '' );
	}
	$name = (string) ( $me['full_name'] ?? '' );
	if ( '' === $name ) {
		$name = (string) ( $ins['full_name'] ?? ( $view_as ? '' : ( cvc_current_user()['name'] ?? '' ) ) );
	}
	$ctx = array(
		'view_as'         => $view_as,
		'me'              => $me,
		'ins'             => $ins,
		'draft'           => $draft,
		'role'            => $role,
		'intent'          => $intent,
		'is_tk'           => 'thu_khoa' === $role,
		'is_ex'           => 'chuyen_gia_qlda' === $role,
		'is_gv'           => 'giao_vien' === $role,
		'has_mentor_role' => '' !== $role,
		'name'            => $name,
	);
	return $ctx;
}

/** Danh mục trái theo vai trò. */
function cvc_ws_nav( array $c ): array {
	$n  = array( 'hom-nay' => array( 'Hôm nay', 'fa-sun' ) );
	$me = $c['me'];
	if ( $me ) {
		$n['viec'] = array( $c['is_ex'] ? 'Đơn được giao' : 'Việc được giao', 'fa-briefcase' );
	}
	if ( $c['has_mentor_role'] ) {
		$n['cham-thu'] = array( 'Chấm thử bài mẫu', 'fa-flask' );
	}
	if ( $me ) { // 31/12/2026: chuyên gia QLDA cũng mở giờ (phỏng vấn thử / 1-1 của Gói chuyên sâu) + giới hạn đơn cùng lúc
		$n['lich'] = array( 'Giờ trống', 'fa-calendar-days' );
	}
	if ( $c['ins'] && 'approved' === ( $c['ins']['status'] ?? '' ) ) {
		$n['xac-minh'] = array( 'Xác minh đáp án', 'fa-scale-balanced' );
	}
	if ( $c['has_mentor_role'] ) {
		$n['so-tay'] = array( $c['is_ex'] ? 'Sổ tay chuyên gia' : 'Sổ tay chấm', 'fa-book-open' );
	}
	if ( $me ) {
		$n['thu-nhap'] = array( 'Thu nhập', 'fa-wallet' );
		$n['ho-so']    = array( 'Hồ sơ', 'fa-id-badge' );
	} elseif ( $c['has_mentor_role'] ) {
		$n['ho-so-dang-ky'] = array( 'Hồ sơ đăng ký', 'fa-id-badge' );
	}
	return $n;
}

/* ------------------------------------------------------------------ chuyển hướng & chế độ */

/** /tai-khoan/cong-tac-vien/ cũ và trang Tổng quan của người hợp tác -> Bàn làm việc (trừ khi đang ở chế độ học viên). */
function cvc_ws_account_gate( string $section ): void {
	if ( isset( $_GET['che-do'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		cvc_ws_set_mode( 'hoc-vien' === sanitize_key( (string) $_GET['che-do'] ) ? 'hoc-vien' : '' ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	if ( 'partner' === $section ) {
		wp_safe_redirect( cvc_ws_url() );
		exit;
	}
	if ( 'overview' === $section && ! cvc_ws_learner_mode() && '' !== cvc_partner_home( cvc_partner_info() ) ) {
		wp_safe_redirect( cvc_ws_url() );
		exit;
	}
}

/* ------------------------------------------------------------------ AJAX: lưu dở, chấm thử, AI nháp */

foreach ( array( 'wp_ajax_cvc_ws', 'wp_ajax_nopriv_cvc_ws' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, 'cvc_ws_ajax' );
}
function cvc_ws_ajax(): void {
	nocache_headers();
	if ( ! check_ajax_referer( 'cvc_ws', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn – tải lại trang.' ), 403 );
	}
	$token = cvc_auth_token();
	if ( ! $token ) {
		wp_send_json_error( array( 'message' => 'Bạn cần đăng nhập lại.' ), 401 );
	}
	$op   = sanitize_key( (string) ( $_POST['op'] ?? '' ) );
	$id   = absint( $_POST['id'] ?? 0 );
	$raw  = json_decode( wp_unslash( (string) ( $_POST['review'] ?? '{}' ) ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- API kiểm tra từng trường
	$raw  = is_array( $raw ) ? $raw : array();
	$api  = new CVC_Api_Client( null, 'ai' === $op ? 95 : 15 );
	$res  = array( 'ok' => false );
	$clean = static function ( $v ) use ( &$clean ) {
		return is_array( $v ) ? array_map( $clean, $v ) : ( is_numeric( $v ) && ! is_string( $v ) ? $v : sanitize_textarea_field( (string) $v ) );
	};
	switch ( $op ) {
		case 'job_draft':
			$res = $api->put( '/api/me/mentor-jobs/' . $id . '/draft', array( 'review' => $clean( $raw ) ), $token );
			break;
		case 'trial_draft':
		case 'trial_submit':
			$res = $api->put( '/api/me/partner/samples/' . $id, array( 'review' => $clean( $raw ), 'submit' => 'trial_submit' === $op ), $token );
			break;
		case 'ai':
			$ctx = 'sample' === sanitize_key( (string) ( $_POST['ctx'] ?? '' ) ) ? array( 'sample_id' => $id ) : array( 'booking_id' => $id );
			$res = $api->post( '/api/me/partner/ai-draft', $ctx + array( 'review' => $clean( $raw ) ), $token );
			break;
		case 'wizard':
			$data = json_decode( wp_unslash( (string) ( $_POST['data'] ?? '{}' ) ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$res  = $api->put( '/api/me/partner/draft', array( 'role' => sanitize_key( (string) ( $_POST['role'] ?? '' ) ), 'step' => absint( $_POST['step'] ?? 1 ), 'data' => is_array( $data ) ? $clean( $data ) : array() ), $token );
			break;
	}
	if ( empty( $res['ok'] ) ) {
		wp_send_json_error( array( 'message' => function_exists( 'cvc_api_error_message' ) ? cvc_api_error_message( $res ) : 'Chưa lưu được, thử lại.' ), 422 );
	}
	wp_send_json_success( array( 'message' => (string) ( $res['data']['message'] ?? '' ), 'data' => $res['data']['data'] ?? null ) );
}

/* ------------------------------------------------------------------ khung trang */

function cvc_ws_render(): void {
	$c    = cvc_ws_ctx();
	$view = sanitize_key( (string) get_query_var( 'cvc_ws_view' ) ) ?: 'hom-nay';
	$id   = absint( get_query_var( 'cvc_ws_id' ) );
	$nav  = cvc_ws_nav( $c );
	$known = array( 'hom-nay', 'viec', 'cham', 'cham-thu', 'lich', 'so-tay', 'thu-nhap', 'ho-so', 'ho-so-dang-ky', 'xac-minh' );
	if ( ! in_array( $view, $known, true ) ) {
		$view = 'hom-nay';
	}
	$tone = $c['is_ex'] ? 'ex' : ( $c['is_tk'] ? 'tk' : ( $c['ins'] && ! $c['has_mentor_role'] ? 'ins' : 'gv' ) );
	$role_lab = $c['has_mentor_role'] ? cvc_partner_role_label( $c['role'] ) : ( $c['ins'] ? cvc_partner_role_label( 'chuyen_gia' ) : 'Cộng tác viên' );
	$active = 'cham' === $view ? 'viec' : $view;
	?>
	<div class="ws" data-ws data-tone="<?php echo esc_attr( $tone ); ?>"<?php echo $c['view_as'] ? ' data-ws-viewas' : ''; ?>>
		<header class="ws-top">
			<a class="ws-brand" href="<?php echo esc_url( cvc_ws_url() ); ?>"><span class="ws-logo" aria-hidden="true">CVC</span><span><b>Bàn làm việc</b><small>Công Viên Chức</small></span></a>
			<span class="ws-role"><i class="fa-solid fa-feather-pointed" aria-hidden="true"></i><?php echo esc_html( $role_lab ); ?></span>
			<span class="ws-top-sp"></span>
			<?php if ( ! $c['view_as'] ) : ?>
				<a class="ws-switch" href="<?php echo esc_url( add_query_arg( 'che-do', 'hoc-vien', cvc_account_url() ) ); ?>" title="Mở phần học viên: ôn thi, đề đã làm, gói đã mua"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i><span>Chế độ học viên</span></a>
				<span class="ws-me"><?php $cvc_u = (array) ( cvc_current_user() ?? array() ); echo function_exists( 'cvc_avatar_html' ) ? cvc_avatar_html( (string) ( $cvc_u['name'] ?? $c['name'] ), isset( $cvc_u['avatar'] ) ? (string) $cvc_u['avatar'] : null, 30 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $c['name'] ); ?></span></span>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ws-out"><?php wp_nonce_field( 'cvc_logout' ); ?><input type="hidden" name="action" value="cvc_logout"><button type="submit" title="Đăng xuất"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span class="sr-only">Đăng xuất</span></button></form>
			<?php endif; ?>
		</header>
		<?php if ( $c['view_as'] ) : ?>
			<p class="ws-viewas"><i class="fa-solid fa-eye" aria-hidden="true"></i> Bạn đang xem Bàn làm việc của tài khoản #<?php echo (int) $c['view_as']; ?><?php echo '' !== $c['name'] ? ' (' . esc_html( $c['name'] ) . ')' : ''; ?> ở chế độ chỉ đọc. Mọi nút gửi đều bị khóa; lần mở này đã ghi nhật ký. <a href="<?php echo esc_url( function_exists( 'cvc_amt_url' ) ? cvc_amt_url( 'active' ) : home_url( '/quan-tri/' ) ); ?>">Về trang quản trị</a></p>
		<?php endif; ?>
		<div class="ws-body">
			<nav class="ws-nav" aria-label="Bàn làm việc">
				<?php foreach ( $nav as $k => $it ) : ?>
					<a href="<?php echo esc_url( cvc_ws_url( 'hom-nay' === $k ? '' : $k ) ); ?>"<?php echo $k === $active ? ' aria-current="page"' : ''; ?>><i class="fa-solid <?php echo esc_attr( $it[1] ); ?>" aria-hidden="true"></i><span><?php echo esc_html( $it[0] ); ?></span></a>
				<?php endforeach; ?>
			</nav>
			<main id="main" class="ws-main">
				<?php if ( function_exists( 'cvc_render_notice' ) ) { cvc_render_notice(); } ?>
				<?php
				if ( ! $c['me'] && ! $c['ins'] && ! $c['has_mentor_role'] ) {
					cvc_ws_view_none( $c );
				} else {
					switch ( $view ) {
						case 'viec':
							cvc_ws_view_jobs( $c );
							break;
						case 'cham':
							cvc_ws_frame_job( $c, $id );
							break;
						case 'cham-thu':
							$id ? cvc_ws_frame_sample( $c, $id ) : cvc_ws_view_trials( $c );
							break;
						case 'lich':
							$c['me'] ? cvc_ws_wrap( static fn () => cvc_pw_render_slots( $c['me'] ) ) : cvc_ws_view_today( $c );
							break;
						case 'so-tay':
							cvc_ws_view_handbook( $c );
							break;
						case 'thu-nhap':
							cvc_ws_view_income( $c );
							break;
						case 'ho-so':
							$c['me'] ? cvc_ws_wrap( static fn () => cvc_pw_render_profile( $c['me'] ) ) : cvc_ws_view_wizard( $c );
							break;
						case 'ho-so-dang-ky':
							cvc_ws_view_wizard( $c );
							break;
						case 'xac-minh':
							cvc_ws_view_verify( $c );
							break;
						default:
							cvc_ws_view_today( $c );
					}
				}
				?>
			</main>
		</div>
	</div>
	<script>window.CVC_WS=<?php echo wp_json_encode( array( 'ajax' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'cvc_ws' ), 'view_as' => (int) $c['view_as'], 'urls' => array( 'viec' => cvc_ws_url( 'viec' ), 'lich' => cvc_ws_url( 'lich' ), 'so-tay' => cvc_ws_url( 'so-tay' ), 'thu-nhap' => cvc_ws_url( 'thu-nhap' ), 'ho-so' => cvc_ws_url( 'ho-so' ), 'home' => cvc_ws_url() ) ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?>;</script>
	<?php
}

/** Bọc nội dung dùng lại của Không gian cộng tác viên (lớp .pw để giữ kiểu). */
function cvc_ws_wrap( callable $fn ): void {
	echo '<div class="pw" data-pw>';
	$fn();
	echo '</div>';
}

function cvc_ws_head( string $title, string $sub = '', string $action = '' ): void {
	?>
	<div class="ws-head"><div><h1><?php echo esc_html( $title ); ?></h1><?php echo '' !== $sub ? '<p>' . esc_html( $sub ) . '</p>' : ''; ?></div><?php echo $action; // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape khi tạo ?></div>
	<?php
}

/* ------------------------------------------------------------------ dữ liệu việc */

function cvc_ws_jobs(): array {
	static $jobs = null;
	if ( null === $jobs ) {
		$r    = ( new CVC_Api_Client( null, 10 ) )->get( '/api/me/mentor-jobs', array(), cvc_auth_token() );
		$jobs = ! empty( $r['ok'] ) ? (array) ( $r['data']['data'] ?? array() ) : array();
	}
	return $jobs;
}

function cvc_ws_samples(): array {
	static $s = null;
	if ( null === $s ) {
		$r = ( new CVC_Api_Client( null, 10 ) )->get( '/api/me/partner/samples', array(), cvc_auth_token() );
		$s = ! empty( $r['ok'] ) ? (array) ( $r['data']['data']['samples'] ?? array() ) : array();
	}
	return $s;
}

/** Hạn của 1 việc (timestamp) – chấm video: hạn gửi phiếu; buổi: giờ hẹn. */
function cvc_ws_due( array $j ): int {
	return 'async' === ( $j['kind'] ?? '' ) ? cvc_pw_ts( $j['due_at'] ?? null ) : cvc_pw_ts( $j['scheduled_at'] ?? null );
}

/* ------------------------------------------------------------------ Hôm nay */

function cvc_ws_view_today( array $c ): void {
	$me    = $c['me'];
	$first = '' !== $c['name'] ? preg_replace( '/^.*\s/u', '', trim( $c['name'] ) ) : '';
	$hello = $c['is_tk'] || $c['is_ex'] ? 'Chào ' . $first : 'Chào thầy/cô ' . $first;
	$wd = array( 'Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy' );
	cvc_ws_head( trim( $hello ), $wd[ (int) wp_date( 'w' ) ] . ', ' . wp_date( 'd/m/Y' ) );

	// 1) Chưa gửi hồ sơ (chỉ mới chọn vai trò / đang điền dở).
	if ( ! $me && $c['has_mentor_role'] ) {
		$d    = $c['draft'];
		$step = $d ? (int) $d['step'] : 0;
		$samples = cvc_ws_samples();
		$tried   = count( array_filter( $samples, static fn ( $s ) => 'done' === ( $s['attempt']['status'] ?? '' ) ) );
		?>
		<section class="ws-next">
			<p class="ws-eyebrow">Việc tiếp theo</p>
			<h2><?php echo $step ? 'Điền tiếp hồ sơ – bạn đang ở bước ' . (int) $step . '/4' : 'Điền hồ sơ ' . esc_html( mb_strtolower( cvc_partner_role_label( $c['role'] ) ) ); ?></h2>
			<p>Khoảng 5 phút, lưu từng bước. Bỏ dở thì lần sau mở lại đúng chỗ, không phải điền lại.</p>
			<a class="ws-btn is-main" href="<?php echo esc_url( cvc_ws_url( 'ho-so-dang-ky' ) ); ?>"><?php echo $step ? 'Điền tiếp' : 'Bắt đầu'; ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
		</section>
		<?php
		cvc_ws_checklist(
			array(
				array( 'Điền hồ sơ và minh chứng', false, cvc_ws_url( 'ho-so-dang-ky' ), $step ? 'đang ở bước ' . $step . '/4' : '' ),
				array( 'Chấm thử bài mẫu', $samples && $tried >= count( $samples ), cvc_ws_url( 'cham-thu' ), $samples ? $tried . '/' . count( $samples ) . ' bài' : 'chưa có bài mẫu cho vai trò này' ),
				array( 'Quản trị đối chiếu minh chứng và duyệt', false, '', '' ),
				array( 'Ký thỏa thuận hợp tác', false, '', '' ),
			)
		);
		return;
	}

	// 2) Chuyên gia xác minh (không có hồ sơ cộng tác viên).
	if ( ! $me && $c['ins'] ) {
		$ok = 'approved' === ( $c['ins']['status'] ?? '' );
		?>
		<section class="ws-next">
			<p class="ws-eyebrow">Việc tiếp theo</p>
			<h2><?php echo $ok ? 'Xác minh các câu thí sinh nhớ lại' : 'Hồ sơ chuyên gia đang chờ duyệt'; ?></h2>
			<p><?php echo $ok ? 'Mỗi câu cần đáp án đúng và căn cứ có số văn bản + Điều. Đã xác minh: ' . (int) ( $c['ins']['verified'] ?? 0 ) . ' câu.' : 'Công Viên Chức đối chiếu minh chứng và báo bạn qua thông báo trong tài khoản.'; ?></p>
			<?php if ( $ok ) : ?><a class="ws-btn is-main" href="<?php echo esc_url( cvc_ws_url( 'xac-minh' ) ); ?>">Mở hàng câu cần xác minh <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a><?php else : ?><a class="ws-btn" href="<?php echo esc_url( home_url( '/dang-ky-chuyen-gia/' ) ); ?>">Xem hồ sơ đã gửi</a><?php endif; ?>
		</section>
		<?php
		return;
	}

	// 3) Có hồ sơ cộng tác viên.
	$st   = (string) ( $me['status'] ?? 'pending' );
	$jobs = $c['is_ex'] ? array() : cvc_ws_jobs();
	$open = array_values( array_filter( $jobs, 'cvc_pw_is_open' ) );
	usort( $open, static fn ( $a, $b ) => ( cvc_ws_due( $a ) ?: PHP_INT_MAX ) <=> ( cvc_ws_due( $b ) ?: PHP_INT_MAX ) );
	$ready = array_values( array_filter( $open, 'cvc_pw_can_review' ) );
	$next  = $ready[0] ?? ( $open[0] ?? null );
	$kind  = array( 'async' => 'Chấm video tập giảng', 'live' => 'Gọi 1-1 góp ý', 'panel' => 'Hội đồng 3 giám khảo', 'coach' => 'Buổi hướng dẫn ôn vòng 1' );

	if ( 'pending' === $st || 'rejected' === $st ) {
		$samples = cvc_ws_samples();
		$tried   = count( array_filter( $samples, static fn ( $s ) => 'done' === ( $s['attempt']['status'] ?? '' ) ) );
		?>
		<section class="ws-next is-wait">
			<p class="ws-eyebrow"><?php echo 'rejected' === $st ? 'Hồ sơ cần bổ sung' : 'Phòng chờ duyệt'; ?></p>
			<h2><?php echo 'rejected' === $st ? 'Hồ sơ chưa được duyệt – xem ghi chú và gửi lại' : 'Hồ sơ đã gửi. Trong lúc chờ, hãy chấm thử bài mẫu'; ?></h2>
			<?php if ( ! empty( $me['review_note'] ) ) : ?><p><b>Ghi chú của quản trị:</b> <?php echo esc_html( (string) $me['review_note'] ); ?></p><?php endif; ?>
			<p>Bài chấm thử giúp Công Viên Chức thấy cách bạn nhận xét, và giúp bạn quen Khung chấm trước khi có lượt thật.</p>
			<a class="ws-btn is-main" href="<?php echo esc_url( 'rejected' === $st ? cvc_ws_url( 'ho-so' ) : cvc_ws_url( 'cham-thu' ) ); ?>"><?php echo 'rejected' === $st ? 'Xem hồ sơ' : 'Chấm thử bài mẫu'; ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
		</section>
		<?php
		cvc_ws_checklist(
			array(
				array( 'Gửi hồ sơ và minh chứng', true, cvc_ws_url( 'ho-so' ), (string) ( $me['created'] ?? '' ) ),
				array( 'Chấm thử bài mẫu', $samples && $tried >= count( $samples ), cvc_ws_url( 'cham-thu' ), $samples ? $tried . '/' . count( $samples ) . ' bài' : 'Công Viên Chức đang chuẩn bị bài mẫu' ),
				array( 'Ký thỏa thuận hợp tác', ! empty( $me['agreement_signed_at'] ), '', ! empty( $me['agreement_signed_at'] ) ? 'bản ' . (string) $me['agreement_version'] : 'Công Viên Chức gửi sau khi đối chiếu minh chứng' ),
				array( $c['is_gv'] ? 'Khai email Google để xem video' : 'Khai đường dẫn phòng họp', $c['is_gv'] ? '' !== (string) ( $me['google_email'] ?? '' ) : '' !== (string) ( $me['meeting_url'] ?? '' ), cvc_ws_url( 'ho-so' ), '' ),
				array( 'Khai tài khoản nhận thù lao', ! empty( $me['payout'] ), cvc_ws_url( 'thu-nhap' ), '' ),
			)
		);
		return;
	}

	// Đang nhận việc / tạm dừng.
	if ( 'paused' === $st ) {
		?>
		<p class="ws-alert"><i class="fa-solid fa-circle-pause" aria-hidden="true"></i> Tài khoản đang tạm dừng nhận lượt mới.<?php echo ! empty( $me['review_note'] ) ? ' ' . esc_html( (string) $me['review_note'] ) : ''; ?> Lượt đang làm dở vẫn hoàn thành bình thường.</p>
		<?php
	}
	if ( $c['is_ex'] ) {
		?>
		<section class="ws-next">
			<p class="ws-eyebrow">Việc tiếp theo</p>
			<h2>Xem đơn Gói chuyên sâu được giao</h2>
			<p>Liên hệ người mua trong 3 ngày làm việc để chốt lịch phỏng vấn thử; bài viết trả trong 48 giờ. Mỗi phiếu có AI dựng nháp từ ghi chú của bạn.<?php echo null !== ( $me['deep_open'] ?? null ) ? ' Đang làm ' . (int) $me['deep_open'] . ( null !== ( $me['deep_max_open'] ?? null ) ? '/' . (int) $me['deep_max_open'] . ' đơn (giới hạn bạn đặt).' : ' đơn.' ) : ''; ?></p>
			<a class="ws-btn is-main" href="<?php echo esc_url( cvc_ws_url( 'viec' ) ); ?>">Mở đơn được giao <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
			<?php if ( empty( $me['availability'] ) ) : ?><a class="ws-btn" href="<?php echo esc_url( cvc_ws_url( 'lich' ) ); ?>">Mở giờ trống</a><?php endif; ?>
		</section>
		<?php
	} elseif ( $next ) {
		$due = cvc_ws_due( $next );
		$can = cvc_pw_can_review( $next );
		?>
		<section class="ws-next">
			<p class="ws-eyebrow">Việc tiếp theo</p>
			<h2><?php echo esc_html( ( $kind[ $next['kind'] ] ?? 'Lượt' ) . ' · ' . (string) $next['booker'] ); ?></h2>
			<p class="ws-next-meta"><span>#<?php echo (int) $next['id']; ?></span><?php if ( $due ) : ?><span data-ws-cd="<?php echo (int) $due; ?>"><?php echo esc_html( ( 'async' === $next['kind'] ? 'Hạn gửi phiếu ' : 'Buổi lúc ' ) . wp_date( 'H:i d/m', $due ) ); ?></span><?php endif; ?><span>Thù lao <?php echo esc_html( cvc_pw_money( $next['payout'] ?? 0 ) ); ?></span></p>
			<?php if ( '' !== trim( (string) ( $next['note'] ?? '' ) ) ) : ?><p><b>Người tập nhờ:</b> <?php echo esc_html( (string) $next['note'] ); ?></p><?php endif; ?>
			<?php if ( $can ) : ?>
				<a class="ws-btn is-main" href="<?php echo esc_url( cvc_ws_url( 'cham/' . (int) $next['id'] ) ); ?>"><?php echo ! empty( $next['my_draft'] ) ? 'Chấm tiếp phiếu đang dở' : 'Mở Khung chấm'; ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
			<?php elseif ( 'assigned' === ( $next['status'] ?? '' ) && 'async' !== $next['kind'] ) : ?>
				<a class="ws-btn is-main" href="<?php echo esc_url( cvc_ws_url( 'viec' ) ); ?>">Chốt lịch với người tập <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
			<?php else : ?>
				<?php if ( ! empty( $next['meeting_url'] ) ) : ?><a class="ws-btn is-main" href="<?php echo esc_url( (string) $next['meeting_url'] ); ?>" target="_blank" rel="noopener">Vào phòng họp</a><?php endif; ?>
				<a class="ws-btn" href="<?php echo esc_url( cvc_ws_url( 'cham/' . (int) $next['id'] ) ); ?>">Xem trước Khung chấm</a>
			<?php endif; ?>
		</section>
		<?php
	} else {
		$samples = cvc_ws_samples();
		$left    = array_values( array_filter( $samples, static fn ( $s ) => 'done' !== ( $s['attempt']['status'] ?? '' ) ) );
		?>
		<section class="ws-next is-calm">
			<p class="ws-eyebrow">Hôm nay chưa có lượt mới</p>
			<h2><?php echo $left ? 'Luyện tay với một bài mẫu trong lúc chờ' : 'Bạn đã xong mọi việc'; ?></h2>
			<p>Hệ thống giao lượt cho người phù hợp hạng, môn và đang ít việc nhất; bạn nhận email ngay khi có lượt mới.<?php echo empty( $me['availability'] ) && ! $c['is_ex'] ? ' Mở thêm giờ trống để người tập đặt gọi 1-1 được ngay.' : ''; ?></p>
			<?php if ( $left ) : ?><a class="ws-btn is-main" href="<?php echo esc_url( cvc_ws_url( 'cham-thu/' . (int) $left[0]['id'] ) ); ?>">Chấm thử “<?php echo esc_html( (string) $left[0]['title'] ); ?>”</a><?php endif; ?>
			<?php if ( empty( $me['availability'] ) && ! $c['is_ex'] ) : ?><a class="ws-btn" href="<?php echo esc_url( cvc_ws_url( 'lich' ) ); ?>">Mở giờ trống</a><?php endif; ?>
		</section>
		<?php
	}

	// Hàng việc.
	if ( count( $open ) > 1 ) {
		echo '<section class="ws-sec"><h3>Hàng việc (' . count( $open ) . ')</h3><ul class="ws-queue">';
		foreach ( $open as $j ) {
			$due = cvc_ws_due( $j );
			echo '<li><a href="' . esc_url( cvc_ws_url( cvc_pw_can_review( $j ) ? 'cham/' . (int) $j['id'] : 'viec' ) ) . '"><b>' . esc_html( ( $kind[ $j['kind'] ] ?? 'Lượt' ) . ' · ' . (string) $j['booker'] ) . '</b>'
				. ( $due ? '<span data-ws-cd="' . (int) $due . '">' . esc_html( wp_date( 'H:i d/m', $due ) ) . '</span>' : '' ) . '<em>' . esc_html( ! empty( $j['my_draft'] ) ? 'đang chấm dở' : (string) ( $j['status_label'] ?? '' ) ) . '</em></a></li>';
		}
		echo '</ul></section>';
	}

	// Chỉ số + việc cài đặt còn thiếu.
	$month = wp_date( 'Y-m' );
	$done  = count( array_filter( $jobs, static fn ( $j ) => 'done' === ( $j['my_status'] ?? '' ) && wp_date( 'Y-m', cvc_pw_ts( $j['my_done_at'] ?? null ) ) === $month ) );
	?>
	<section class="ws-kpis">
		<div><b><?php echo count( $open ); ?></b><small>Việc cần làm</small></div>
		<div><b><?php echo (int) $done; ?></b><small>Xong tháng <?php echo esc_html( wp_date( 'm/Y' ) ); ?></small></div>
		<div><b><?php echo null !== ( $me['rating'] ?? null ) ? esc_html( cvc_pw_num( $me['rating'] ) ) . '<em>/5</em>' : '—'; ?></b><small><?php echo (int) ( $me['rating_count'] ?? 0 ) ? (int) $me['rating_count'] . ' lượt chấm sao' . ( (int) $me['rating_count'] >= 5 && (float) $me['rating'] < 3.8 ? ' · gần ngưỡng tự tạm dừng 3,5' : '' ) : 'Chưa có lượt chấm sao'; ?></small></div>
	</section>
	<?php
	$todo = array_filter(
		array(
			array( 'Ký thỏa thuận hợp tác', ! empty( $me['agreement_signed_at'] ), '', 'Công Viên Chức gửi bản thỏa thuận để bạn ký' ),
			$c['is_gv'] ? array( 'Khai email Google để xem video', '' !== (string) ( $me['google_email'] ?? '' ), cvc_ws_url( 'ho-so' ), '' ) : null,
			array( 'Mở giờ trống trong tuần', ! empty( $me['availability'] ), cvc_ws_url( 'lich' ), $c['is_ex'] ? 'người mua thấy để chốt lịch phỏng vấn thử' : ( $c['is_tk'] ? 'người ôn đặt buổi hướng dẫn đúng giờ bạn mở' : '' ) ),
			array( 'Khai tài khoản nhận thù lao', ! empty( $me['payout'] ), cvc_ws_url( 'thu-nhap' ), 'chi ngày 15 hằng tháng' ),
		)
	);
	$todo = array_values( array_filter( $todo, static fn ( $t ) => ! $t[1] ) );
	if ( $todo ) {
		echo '<section class="ws-sec"><h3>Còn thiếu để nhận đủ lượt</h3>';
		cvc_ws_checklist( $todo );
		echo '</section>';
	}
}

/** @param array<int, array{0:string,1:bool,2:string,3:string}> $items */
function cvc_ws_checklist( array $items ): void {
	echo '<ol class="ws-check">';
	foreach ( $items as $it ) {
		$label = esc_html( $it[0] ) . ( '' !== $it[3] ? '<small>' . esc_html( $it[3] ) . '</small>' : '' );
		echo '<li class="' . ( $it[1] ? 'is-done' : '' ) . '"><i class="fa-solid ' . ( $it[1] ? 'fa-circle-check' : 'fa-circle' ) . '" aria-hidden="true"></i>'
			. ( '' !== $it[2] && ! $it[1] ? '<a href="' . esc_url( $it[2] ) . '">' . $label . '</a>' : '<span>' . $label . '</span>' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape
	}
	echo '</ol>';
}

function cvc_ws_view_none( array $c ): void {
	cvc_ws_head( 'Bạn chưa có vai trò hợp tác', 'Bàn làm việc dành cho giáo viên góp ý, thủ khoa hướng dẫn ôn thi và chuyên gia của Công Viên Chức.' );
	?>
	<section class="ws-roles">
		<a href="<?php echo esc_url( cvc_ws_url( 'ho-so-dang-ky', array( 'vai-tro' => 'giao-vien' ) ) ); ?>"><b>Giáo viên góp ý</b><span>Chấm video tập giảng, gọi 1-1, hội đồng thi thử.</span></a>
		<a href="<?php echo esc_url( cvc_ws_url( 'ho-so-dang-ky', array( 'vai-tro' => 'thu-khoa' ) ) ); ?>"><b>Thủ khoa hướng dẫn ôn</b><span>Hướng dẫn người ôn vòng 1 theo kinh nghiệm thật.</span></a>
		<a href="<?php echo esc_url( cvc_ws_url( 'ho-so-dang-ky', array( 'vai-tro' => 'chuyen-gia-qlda' ) ) ); ?>"><b>Chuyên gia Quản lý dự án</b><span>Chấm bài viết, phỏng vấn thử cho Gói chuyên sâu.</span></a>
		<a href="<?php echo esc_url( home_url( '/dang-ky-chuyen-gia/' ) ); ?>"><b>Chuyên gia xác minh đáp án</b><span>Xác minh câu thí sinh nhớ lại theo văn bản pháp luật.</span></a>
	</section>
	<?php
}

/* ------------------------------------------------------------------ Việc được giao */

function cvc_ws_view_jobs( array $c ): void {
	if ( ! $c['me'] ) {
		cvc_ws_view_today( $c );
		return;
	}
	cvc_ws_wrap(
		static function () use ( $c ) {
			if ( $c['is_ex'] && function_exists( 'cvc_pw_render_deep_jobs' ) ) {
				cvc_pw_render_deep_jobs();
				return;
			}
			cvc_pw_render_jobs( cvc_ws_jobs(), cvc_pw_rubric(), $c['is_tk'] );
		}
	);
}

/* ------------------------------------------------------------------ Chấm thử */

function cvc_ws_view_trials( array $c ): void {
	$samples = cvc_ws_samples();
	cvc_ws_head( 'Chấm thử bài mẫu', 'Chấm trên đúng Khung chấm thật. Gửi xong bạn thấy phiếu chuẩn để so và biết mình lệch ở đâu.' );
	if ( ! $samples ) {
		echo '<div class="ws-empty"><i class="fa-solid fa-flask" aria-hidden="true"></i><b>Chưa có bài mẫu cho vai trò ' . esc_html( mb_strtolower( cvc_partner_role_label( $c['role'] ) ) ) . '</b><p>Công Viên Chức đang chuẩn bị bài mẫu có phiếu chuẩn. Khi có, bài hiện ở đây và trên trang Hôm nay.</p></div>';
		return;
	}
	echo '<ul class="ws-cards">';
	foreach ( $samples as $s ) {
		$a    = (array) ( $s['attempt'] ?? array() );
		$done = 'done' === ( $a['status'] ?? '' );
		echo '<li><a href="' . esc_url( cvc_ws_url( 'cham-thu/' . (int) $s['id'] ) ) . '"><b>' . esc_html( (string) $s['title'] ) . '</b><span>' . esc_html( wp_trim_words( (string) $s['brief'], 28 ) ) . '</span><em class="' . ( $done ? 'is-ok' : '' ) . '">'
			. esc_html( $done ? 'Đã chấm' . ( null !== ( $a['deviation'] ?? null ) ? ' · lệch ' . cvc_pw_num( $a['deviation'] ) . ' điểm so với phiếu chuẩn' : '' ) : ( $a ? 'Đang chấm dở' : 'Chưa chấm' ) ) . '</em></a></li>';
	}
	echo '</ul>';
}

/* ------------------------------------------------------------------ Sổ tay */

function cvc_ws_view_handbook( array $c ): void {
	$me    = $c['me'] ?? array( 'role' => $c['role'] );
	$terms = function_exists( 'cvc_mt_terms' ) ? cvc_mt_terms() : array();
	cvc_ws_head( $c['is_ex'] ? 'Sổ tay chuyên gia' : 'Sổ tay chấm', 'Bản đầy đủ. Trong Khung chấm, từng ý đã có sẵn dòng hướng dẫn ngay cạnh nút chấm.', '<label class="ws-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" placeholder="Tìm trong sổ tay" data-ws-find></label>' );
	cvc_ws_wrap(
		static function () use ( $c, $me, $terms ) {
			echo '<div data-ws-book>';
			if ( $c['is_ex'] && function_exists( 'cvc_pw_guide_expert' ) ) {
				cvc_pw_guide_expert( $terms );
			} else {
				cvc_pw_guide_steps( (array) $me, $terms );
				$c['is_tk'] ? cvc_pw_guide_coach_frame() : cvc_pw_guide_rubric( cvc_pw_rubric() );
				cvc_pw_guide_writing( $c['is_tk'] );
			}
			cvc_pw_guide_rules();
			echo '</div>';
		}
	);
}

/* ------------------------------------------------------------------ Thu nhập */

function cvc_ws_view_income( array $c ): void {
	if ( ! $c['me'] ) {
		cvc_ws_view_today( $c );
		return;
	}
	$r    = ( new CVC_Api_Client( null, 10 ) )->get( '/api/me/mentor-earnings', array(), cvc_auth_token() );
	$earn = ! empty( $r['ok'] ) ? (array) ( $r['data']['data'] ?? array() ) : array();
	cvc_ws_wrap( static fn () => cvc_pw_render_income( $earn, function_exists( 'cvc_mt_terms' ) ? cvc_mt_terms() : array(), $c['me'] ) );
}

/* ------------------------------------------------------------------ Xác minh đáp án */

function cvc_ws_view_verify( array $c ): void {
	if ( ! $c['ins'] || 'approved' !== ( $c['ins']['status'] ?? '' ) ) {
		cvc_ws_view_today( $c );
		return;
	}
	cvc_ws_head( 'Xác minh đáp án', 'Ghi đáp án đúng và căn cứ có số văn bản + Điều; chỉ dùng văn bản còn hiệu lực. Bấm tên tin để xem bối cảnh kỳ thi.' );
	if ( function_exists( 'cvc_iq_render' ) ) {
		cvc_iq_render( (array) $c['ins'] );
	}
}

/* ------------------------------------------------------------------ Hồ sơ đăng ký (4 bước) */

function cvc_ws_view_wizard( array $c ): void {
	if ( $c['me'] ) { // đã gửi hồ sơ: chuyển hướng ở template (trước khi in trang); dự phòng hiện hồ sơ
		cvc_ws_wrap( static fn () => cvc_pw_render_profile( $c['me'] ) );
		return;
	}
	$terms = function_exists( 'cvc_mt_terms' ) ? cvc_mt_terms() : array();
	cvc_ws_head( 'Hồ sơ ' . ( $c['has_mentor_role'] ? mb_strtolower( cvc_partner_role_label( $c['role'] ) ) : 'cộng tác viên' ), 'Lưu tự động sau mỗi bước. Bỏ dở thì lần sau mở lại đúng chỗ đang làm.' );
	$steps = array( 'Vai trò và thông tin', 'Minh chứng và giới thiệu', 'Cam kết liêm chính', 'Xem lại và gửi' );
	?>
	<ol class="ws-steps" data-ws-steps><?php foreach ( $steps as $i => $s ) : ?><li data-ws-stepnav="<?php echo (int) $i + 1; ?>"><span><?php echo (int) $i + 1; ?></span><?php echo esc_html( $s ); ?></li><?php endforeach; ?></ol>
	<div class="mt ws-wizard" data-ws-wizard data-role="<?php echo esc_attr( $c['role'] ); ?>" data-draft="<?php echo esc_attr( wp_json_encode( $c['draft'] ?? null ) ); ?>">
		<?php
		if ( function_exists( 'cvc_mt_apply_form' ) ) {
			if ( '' !== $c['role'] && empty( $_GET['vai-tro'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$_GET['vai-tro'] = array( 'giao_vien' => 'giao-vien', 'thu_khoa' => 'thu-khoa', 'chuyen_gia_qlda' => 'chuyen-gia-qlda' )[ $c['role'] ] ?? '';
			}
			cvc_mt_apply_form( null, $terms, cvc_ws_url( '', array( 'gui' => 1 ) ) );
		}
		?>
		<div class="ws-wiz-foot"><button type="button" class="ws-btn" data-ws-prev><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Bước trước</button><span data-ws-saved aria-live="polite"></span><button type="button" class="ws-btn is-main" data-ws-next>Lưu và sang bước sau <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button></div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ tài nguyên */

function cvc_ws_is_page(): bool {
	return 'workspace' === get_query_var( 'cvc_page' );
}

add_action( 'wp_enqueue_scripts', 'cvc_ws_assets', 120 );
function cvc_ws_assets(): void {
	if ( ! cvc_ws_is_page() ) {
		return;
	}
	foreach ( array( 'cvc-style', 'cvc-study' ) as $h ) { // khung riêng: không dùng giao diện trang học viên
		wp_dequeue_style( $h );
	}
	foreach ( array( 'cvc-nav', 'cvc-study' ) as $h ) {
		wp_dequeue_script( $h );
	}
	$v = static fn ( string $f ): string => (string) @filemtime( get_theme_file_path( $f ) );
	wp_enqueue_style( 'cvc-pw', get_theme_file_uri( '/assets/css/partner-workspace.css' ), array(), $v( '/assets/css/partner-workspace.css' ) );
	wp_enqueue_style( 'cvc-ws', get_theme_file_uri( '/assets/css/workspace.css' ), array( 'cvc-pw' ), $v( '/assets/css/workspace.css' ) );
	wp_enqueue_script( 'cvc-pw', get_theme_file_uri( '/assets/js/partner-workspace.js' ), array(), $v( '/assets/js/partner-workspace.js' ), true );
	wp_enqueue_script( 'cvc-ws', get_theme_file_uri( '/assets/js/workspace.js' ), array(), $v( '/assets/js/workspace.js' ), true );
}
