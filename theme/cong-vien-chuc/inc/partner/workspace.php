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

/** Người dùng có hồ sơ cộng tác viên (lưu 10 phút để thanh danh mục tài khoản không gọi API mỗi trang). */
function cvc_pw_is_partner(): bool {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	$user = function_exists( 'cvc_current_user' ) ? (array) ( cvc_current_user() ?? array() ) : array();
	$uid  = (int) ( $user['id'] ?? 0 );
	if ( $uid <= 0 ) {
		return $memo = false;
	}
	$k = 'cvc_pw_is_' . $uid;
	$v = get_transient( $k );
	if ( false === $v ) {
		$v = function_exists( 'cvc_mt_me' ) && cvc_mt_me() ? 1 : 0;
		set_transient( $k, $v, 10 * MINUTE_IN_SECONDS );
	}
	return $memo = (bool) (int) $v;
}

function cvc_pw_url( string $tab = '' ): string {
	return cvc_account_url( 'partner' ) . ( '' !== $tab ? '#' . $tab : '' );
}

function cvc_pw_rubric(): array {
	$raw = cvc_ci_api( '/api/mentoring/rubric', array(), null, 10, 3600 );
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
	$role_lab   = $is_tk ? ( (string) ( $me['title_label'] ?? 'Thủ khoa' ) . ' · hướng dẫn ôn vòng 1' ) : ( 'Giáo viên góp ý · ' . (string) ( $me['tier_label'] ?? 'chờ duyệt hạng' ) );
	$tabs       = array(
		'viec'     => array( 'Việc được giao', 'fa-briefcase', count( $open ) ),
		'huong-dan' => array( 'Hướng dẫn chấm', 'fa-route', 0 ),
		'tieu-chi' => array( $is_tk ? 'Khung hướng dẫn' : 'Bộ tiêu chí', 'fa-list-check', 0 ),
		'viet'     => array( 'Viết nhận xét', 'fa-pen-nib', 0 ),
		'quy-tac'  => array( 'Quy tắc & riêng tư', 'fa-shield-halved', 0 ),
		'thu-nhap' => array( 'Thu nhập', 'fa-wallet', 0 ),
		'ho-so'    => array( 'Hồ sơ', 'fa-id-badge', 0 ),
	);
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
			<?php cvc_pw_render_jobs( $jobs, $rubric, $is_tk ); ?>
		</section>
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
				<?php if ( $can ) : ?><button type="button" class="pw-btn is-gold" data-pw-open="<?php echo (int) $j['id']; ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Mở phiếu chấm</button><?php endif; ?>
				<?php if ( ! empty( $j['my_review'] ) ) : ?><button type="button" class="pw-btn is-soft" data-pw-toggle="pwv-<?php echo (int) $j['id']; ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i> Xem phiếu đã gửi</button><?php endif; ?>
			</div>
			<?php if ( ! empty( $j['video_url'] ) && $open ) : ?><p class="pw-privacy"><i class="fa-solid fa-lock" aria-hidden="true"></i> Chỉ xem trên trình duyệt – không tải về, không quay màn hình, không chia sẻ lại. Video không mở được thì báo quản trị ngay để không trễ hạn.</p><?php endif; ?>

			<?php if ( $open && 'assigned' === $j['status'] && 'async' !== $j['kind'] && 'lead' === ( $j['my_role'] ?? '' ) ) : ?>
				<form class="pw-sched" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'cvc_pw_schedule' ); ?><input type="hidden" name="action" value="cvc_pw_schedule"><input type="hidden" name="id" value="<?php echo (int) $j['id']; ?>">
					<b><i class="fa-regular fa-calendar" aria-hidden="true"></i> Chốt một khung giờ người tập đề xuất</b>
					<div class="pw-slots">
						<?php foreach ( (array) $j['slots'] as $si => $s ) : $ts = strtotime( $s . ' +07:00' ); ?>
							<label><input type="radio" name="slot" value="<?php echo (int) $si; ?>"<?php checked( 0 === $si ); ?>><span><b><?php echo esc_html( wp_date( 'H:i', $ts ) ); ?></b><?php echo esc_html( array( 'CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7' )[ (int) wp_date( 'w', $ts ) ] . ' ' . wp_date( 'd/m', $ts ) ); ?></span></label>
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
	$part   = static fn ( $p ) => (int) round( (int) $p * $share / 100 );
	$max    = max( array_map( static fn ( $e ) => (int) $e['amount'], $earn ?: array( array( 'amount' => 0 ) ) ) ) ?: 1;
	?>
	<div class="pw-sec-head"><div><h2>Thu nhập</h2><p>Tính theo lượt hoàn thành trong tháng (giờ Việt Nam). Chi ngày 15 tháng sau bằng chuyển khoản; mỗi lần chi có ghi nhật ký và báo cho bạn.</p></div></div>
	<div class="pw-grid2">
		<div class="pw-card">
			<h3>6 tháng gần nhất</h3>
			<?php if ( ! $earn ) : ?><p class="pw-muted">Chưa có lượt hoàn thành.</p><?php endif; ?>
			<div class="pw-bars">
				<?php foreach ( array_reverse( $earn ) as $e ) : ?>
					<div class="pw-barrow"><span><?php echo esc_html( substr( (string) $e['month'], 5, 2 ) . '/' . substr( (string) $e['month'], 0, 4 ) ); ?></span><i><i style="width:<?php echo (int) round( 100 * (int) $e['amount'] / $max ); ?>%"></i></i><b><?php echo esc_html( cvc_pw_money( $e['amount'] ) ); ?></b><small><?php echo (int) $e['items']; ?> lượt · <?php echo ! empty( $e['paid'] ) ? 'đã chi' : 'chờ chi'; ?></small></div>
				<?php endforeach; ?>
			</div>
		</div>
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
	</div>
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
			'Vai trò'            => $is_tk ? 'Thủ khoa / điểm cao vòng 1 – hướng dẫn ôn' : 'Giáo viên góp ý giảng dạy',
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
	<div class="pw-sec-head"><div><h2>Hồ sơ cộng tác viên</h2><p>Thông tin người tập thấy là họ tên hiển thị, hạng / danh hiệu và môn. Email, minh chứng, phòng họp chỉ quản trị và người đã đặt lịch thấy.</p></div><a class="pw-btn is-gold" href="<?php echo esc_url( home_url( '/dang-ky-giao-vien-gop-y/' . ( $is_tk ? '?vai-tro=thu-khoa' : '' ) ) ); ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i> Cập nhật hồ sơ</a></div>
	<div class="pw-card">
		<dl class="pw-dl">
			<?php foreach ( $rows as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?>
		</dl>
		<?php if ( ! empty( $me['review_note'] ) ) : ?><p class="pw-note"><b>Ghi chú của quản trị:</b> <?php echo esc_html( (string) $me['review_note'] ); ?></p><?php endif; ?>
		<p class="pw-muted">Đổi hạng, môn, cấp, email Google hoặc phòng họp sẽ đưa hồ sơ về trạng thái chờ duyệt lại để đối chiếu minh chứng.</p>
	</div>
	<?php
}
