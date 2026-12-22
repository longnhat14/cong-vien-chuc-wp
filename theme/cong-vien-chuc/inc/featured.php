<?php
/**
 * 23/12/2026 (V1): Bảng Ứng viên tiêu biểu tháng – /ung-vien-tieu-bieu/ + dải quảng bá (trang chủ, tuyển dụng, vinh danh, kết quả thi).
 * Điểm tổng hợp = 50% Chuyên cần (quy về 100) + 50% Thi trắc nghiệm; top 3 tháng (quản trị duyệt) được 30 ngày gói ôn + mời thẳng làm cộng tác viên.
 * API: GET /api/leaderboard/featured?thang=YYYY-MM. Quản trị: Thu thập → Tiêu biểu tháng.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_fm_url( string $month = '' ): string {
	return '' !== $month ? add_query_arg( 'thang', $month, home_url( '/ung-vien-tieu-bieu/' ) ) : home_url( '/ung-vien-tieu-bieu/' );
}

/** Dữ liệu bảng (khách: cache 10 phút; người đăng nhập: gọi kèm token để có vị trí của mình). */
function cvc_fm_data( string $month = '', bool $personal = false ): array {
	$q     = '' !== $month ? array( 'thang' => $month ) : array();
	$token = $personal && function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( $token ) {
		$res = ( new CVC_Api_Client( null, 10 ) )->get( '/api/leaderboard/featured', $q, $token );
	} else {
		$res = cvc_ci_api( '/api/leaderboard/featured', $q, null, 10, 600 );
	}
	return ! empty( $res['ok'] ) && is_array( $res['data']['data'] ?? null ) ? (array) $res['data']['data'] : array();
}

function cvc_fm_month_label( string $m ): string {
	return preg_match( '/^(\d{4})-(\d{2})$/', $m, $x ) ? 'tháng ' . (int) $x[2] . '/' . $x[1] : $m;
}

/** Dải top 3: đã trao gần nhất, nếu chưa có thì tháng hiện tại (tạm tính, cần ≥ 3 người). */
function cvc_fm_strip( string $ctx = 'wide' ): string {
	$d = cvc_fm_data();
	if ( ! $d ) {
		return '';
	}
	$latest = (array) ( $d['latest'] ?? array() );
	$items  = ! empty( $latest['items'] ) ? array_slice( (array) $latest['items'], 0, 3 ) : ( (int) ( $d['participants'] ?? 0 ) >= 3 ? array_slice( (array) ( $d['items'] ?? array() ), 0, 3 ) : array() );
	if ( ! $items ) {
		return '';
	}
	$final = ! empty( $latest['items'] );
	$month = $final ? (string) $latest['month'] : (string) ( $d['month'] ?? '' );
	$h     = '<section class="fm-strip is-' . esc_attr( $ctx ) . '" aria-label="Ứng viên tiêu biểu">'
		. '<div class="fm-head"><p class="fm-k">★ Ứng viên tiêu biểu ' . esc_html( cvc_fm_month_label( $month ) ) . ( $final ? '' : ' · tạm tính' ) . '</p>'
		. '<p class="fm-t">Chăm ôn + thi trắc nghiệm giỏi nhất tháng: top 3 được <b>30 ngày gói ôn miễn phí</b> và <b>mời thẳng làm cộng tác viên</b> của Công Viên Chức.</p></div><ol class="fm-top">';
	foreach ( $items as $it ) {
		$av = ! empty( $it['avatar'] ) ? '<img src="' . esc_url( (string) $it['avatar'] ) . '" alt="" width="36" height="36" loading="lazy">' : '<span class="fm-av" aria-hidden="true">' . esc_html( mb_substr( (string) $it['name'], 0, 1 ) ) . '</span>';
		$h .= '<li><b class="fm-r">' . (int) $it['rank'] . '</b>' . $av . '<span><b>' . esc_html( (string) $it['name'] ) . '</b><small>' . esc_html( number_format( (float) $it['score'], 1, ',', '.' ) ) . ' điểm' . ( ! empty( $it['province'] ) ? ' · ' . esc_html( (string) $it['province'] ) : '' ) . '</small></span></li>';
	}
	$h .= '</ol><a class="fm-cta" href="' . esc_url( cvc_fm_url() ) . '">Xem bảng, cách tính và vị trí của bạn →</a></section>';
	return $h . cvc_fm_css();
}

function cvc_fm_css(): string {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;
	return '<style>.fm-strip{border:1px solid #e3cf9c;background:linear-gradient(135deg,#fffaf0,#fff 60%);border-radius:16px;padding:14px 16px;display:grid;gap:10px;margin:14px 0}.fm-k{margin:0;font:800 12px/1.3 Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#7a5a1e}.fm-t{margin:2px 0 0;font-size:14.5px;line-height:1.5;color:#24364a}.fm-top{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:8px}.fm-top li{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #eee3c8;border-radius:12px;padding:8px 10px}.fm-top img,.fm-av{width:36px;height:36px;border-radius:50%;flex:none;object-fit:cover}.fm-av{display:grid;place-items:center;background:#14365a;color:#fff;font-weight:800}.fm-r{width:22px;height:22px;border-radius:50%;display:grid;place-items:center;background:#c9a05a;color:#fff;font-size:12px;flex:none}.fm-top span{display:grid;min-width:0}.fm-top span b{font-size:14px;color:#14365a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.fm-top small{color:#6b5a3a;font-size:12.5px}.fm-cta{font-weight:700;color:#14365a;text-decoration:underline;text-underline-offset:2px;font-size:14px}.fm-strip.is-side .fm-top{grid-template-columns:1fr}</style>';
}

/** Một dòng vị trí cá nhân (trang kết quả thi): hạng tháng + khoảng cách tới top 3, hoặc còn thiếu gì để vào bảng. */
function cvc_fm_me_line(): string {
	if ( ! function_exists( 'cvc_is_logged_in' ) || ! cvc_is_logged_in() ) {
		return '';
	}
	$me = cvc_fm_data( '', true )['me'] ?? null;
	if ( ! is_array( $me ) ) {
		return '';
	}
	if ( ! empty( $me['rank'] ) ) {
		$gap = (float) ( $me['gap_top3'] ?? 0 );
		$txt = 'Bảng Ứng viên tiêu biểu tháng: bạn đang <b>hạng ' . (int) $me['rank'] . '</b>' . ( $gap > 0 ? ', còn <b>' . esc_html( number_format( $gap, 1, ',', '.' ) ) . ' điểm</b> để vào top 3 (30 ngày gói ôn miễn phí + mời làm cộng tác viên).' : ' – trong top 3!' );
	} else {
		$txt = 'Còn <b>' . (int) ( $me['need_days'] ?? 0 ) . ' ngày học</b> và <b>' . (int) ( $me['need_exams'] ?? 0 ) . ' đề thi thử</b> nữa là bạn vào Bảng Ứng viên tiêu biểu tháng.';
	}
	return '<p class="fm-me-line" style="margin:0 0 10px;padding:10px 12px;border-radius:12px;background:#fffaf0;border:1px solid #e3cf9c;font-size:14px;line-height:1.5">' . $txt . ' <a href="' . esc_url( cvc_fm_url() ) . '">Xem bảng ›</a></p>';
}
