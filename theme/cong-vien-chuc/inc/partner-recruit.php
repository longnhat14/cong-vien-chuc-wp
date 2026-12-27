<?php
/**
 * 23/12/2026 (R1): tin tuyển cộng tác viên thường trực của Công Viên Chức – /tuyen-dung/cong-tac-vien-cong-vien-chuc/ (+ 2 trang vị trí có JobPosting).
 * Đây là tuyển cộng tác viên của doanh nghiệp, KHÔNG phải tin tuyển dụng viên chức: nằm ngoài danh sách tin, đếm tin, báo cáo tháng, email báo tin;
 * chỉ hiện bằng thẻ nổi bật (cột phải trang tuyển dụng, trang tin giáo viên, phòng tập giảng). Công tắc: Quản trị → Thu thập → Giáo viên góp ý.
 * Kế hoạch: claude/ke-hoach-tuyen-cong-tac-vien-giao-vien-thu-khoa.md.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_pr_url( string $pos = '' ): string {
	return home_url( '/tuyen-dung/cong-tac-vien-cong-vien-chuc/' . ( '' !== $pos ? $pos . '/' : '' ) );
}

function cvc_pr_enabled(): bool {
	return function_exists( 'cvc_mt_terms' ) && ! empty( cvc_mt_terms()['recruit_enabled'] );
}

/** Hai vị trí. Số tiền lấy từ cấu hình giá (cvc_mt_terms), không ghi cứng. */
function cvc_pr_positions(): array {
	return array(
		'giao-vien-gop-y'    => array(
			'title' => 'Giáo viên góp ý giảng dạy (cộng tác viên, làm từ xa)',
			'short' => 'Viên chức giáo viên mọi cấp, mọi môn: chấm video tập giảng hoặc làm hội đồng thi thử trực tuyến.',
			'role'  => 'giao_vien',
			'work'  => array(
				'Chấm video tập giảng: xem video người ôn tự quay, nhận xét theo khung 7 nhóm, ghi chú theo mốc thời gian, nêu 3 việc cần sửa (hạn 48 giờ).',
				'Gọi 1-1 (60 phút): đóng vai hội đồng, người ôn giảng thử, bạn góp ý trực tiếp qua phòng Google Meet / Zoom của bạn.',
				'Hội đồng thi thử 3 giám khảo: cùng 2 giáo viên khác chấm độc lập một buổi giảng; lệch trên 10 điểm thì trưởng ban quyết.',
			),
			'need'  => array(
				'Đang là viên chức giáo viên (mầm non, tiểu học, THCS, THPT), mọi môn.',
				'Hạng Giáo viên cốt cán: có quyết định công nhận còn hiệu lực. Hạng Đúng bộ môn: dạy đúng môn, đúng cấp người ôn chọn.',
				'Tự bảo đảm việc tham gia phù hợp quy định về viên chức và quy chế của đơn vị nơi công tác; làm ngoài giờ.',
				'Không đang ở Hội đồng tuyển dụng, ban đề, ban chấm của kỳ thi mà người ôn sắp dự.',
			),
			'proof' => 'Tên trường đang dạy, môn – cấp, link trang giới thiệu giáo viên của trường hoặc quyết định công nhận (cốt cán).',
		),
		// 27/12/2026: chuyên gia Quản lý dự án – phục vụ Gói chuyên sâu tin Ban QLDA.
		'chuyen-gia-quan-ly-du-an' => array(
			'title' => 'Chuyên gia Quản lý dự án đầu tư xây dựng – chấm bài, phỏng vấn thử cho người thi Ban QLDA (cộng tác viên, làm từ xa)',
			'short' => 'Người từ 5 năm làm ở Ban quản lý dự án, tư vấn quản lý dự án hoặc tư vấn giám sát: chấm bài viết chuyên ngành và phỏng vấn thử cho người thi viên chức Ban QLDA.',
			'role'  => 'chuyen_gia_qlda',
			'work'  => array(
				'Chấm 2 bài viết chuyên ngành của mỗi người mua Gói chuyên sâu: nhận xét theo hướng dẫn chấm, trích đúng đoạn bài, dẫn Điều luật; trả bài trong 48 giờ.',
				'1 buổi phỏng vấn thử 40 phút qua phòng Google Meet / Zoom của bạn: hỏi theo 8 tiêu chí, 2 tình huống thực tế, nhận xét 3 điểm mạnh – 3 điểm cần sửa – 1 việc làm ngay.',
				'Bản 1-1: thêm 2 buổi hướng dẫn riêng theo điểm yếu của người ôn.',
				'Có sổ tay chuyên gia, phiếu chấm điện tử và AI hỗ trợ đọc trước bài – bạn quyết định điểm và lời nhận xét.',
			),
			'need'  => array(
				'Từ 5 năm làm việc ở Ban quản lý dự án, tư vấn quản lý dự án, tư vấn giám sát hoặc thẩm định dự án đầu tư xây dựng.',
				'Nắm Luật Xây dựng, Luật Đầu tư công, Luật Đấu thầu và các nghị định hướng dẫn hiện hành.',
				'Không đang ở Hội đồng tuyển dụng, ban đề, ban chấm của kỳ thi mà người ôn sắp dự; không cam kết "đảm bảo đỗ".',
				'Nếu là viên chức / công chức: tự bảo đảm việc tham gia phù hợp quy định và quy chế của đơn vị; làm ngoài giờ.',
				'Qua bước chấm thử 2 bài mẫu và 1 buổi phỏng vấn thử với Công Viên Chức trước khi nhận đơn.',
			),
			'proof' => 'Nơi công tác hiện tại hoặc gần nhất, chức danh, số năm kinh nghiệm; chứng chỉ hành nghề hoạt động xây dựng (nếu có: lĩnh vực, hạng); link hồ sơ năng lực hoặc quyết định liên quan.',
		),
		'thu-khoa-huong-dan' => array(
			'title' => 'Thủ khoa / Điểm cao vòng 1 hướng dẫn ôn thi vòng 1 (cộng tác viên, làm từ xa)',
			'short' => 'Người đỗ hạng 1–3 theo vị trí việc làm hoặc có điểm vòng 1 cao nhất: hướng dẫn 1-1 và lên kế hoạch ôn cho người thi sau.',
			'role'  => 'thu_khoa',
			'work'  => array(
				'Buổi hướng dẫn 1-1 (60 phút) qua phòng Google Meet / Zoom: cách ôn từng phần thi vòng 1, cách làm bài, phân bổ thời gian.',
				'Gửi kế hoạch ôn cá nhân theo tuần đến ngày thi; xem Sổ câu sai, báo cáo năng lực của người ôn khi họ đồng ý chia sẻ.',
			),
			'need'  => array(
				'Thủ khoa: xếp hạng 1–3 về điểm vòng 2 trong chỉ tiêu của vị trí việc làm đã dự tuyển, theo kết quả trúng tuyển được phê duyệt (Nghị định 259/2026/NĐ-CP, Điều 12), trong 24 tháng gần nhất.',
				'Hoặc Điểm cao vòng 1: điểm vòng 1 thuộc nhóm cao nhất của vị trí, theo bảng điểm đơn vị tổ chức công bố.',
				'Không chia sẻ đề thi, tài liệu mật; không cam kết "đảm bảo đỗ".',
			),
			'proof' => 'Link thông báo kết quả trên cổng thông tin của cơ quan tuyển dụng (danh sách trúng tuyển được công khai theo Điều 19 Nghị định 259/2026/NĐ-CP) hoặc ảnh thông báo có tên, điểm, vị trí.',
		),
	);
}

/** Bảng thu nhập theo vị trí: [nhãn, giá, phần cộng tác viên nhận]. */
function cvc_pr_income( string $pos ): array {
	$t     = function_exists( 'cvc_mt_terms' ) ? cvc_mt_terms() : array();
	$p     = (array) ( $t['prices'] ?? array() );
	$share = (int) ( $t['teacher_share'] ?? 70 );
	$size  = max( 1, (int) ( $t['panel_size'] ?? 3 ) );
	$tiers = array( 'cot_can' => 'Cốt cán', 'bo_mon' => 'Đúng bộ môn', 'bat_ky' => 'Giáo viên' );
	$rows  = array();
	if ( 'chuyen-gia-quan-ly-du-an' === $pos ) {
		$e = (array) ( $t['expert'] ?? array() );
		if ( ! empty( $e['service'] ) ) {
			$rows[] = array( 'Gói chuyên sâu: chấm 2 bài viết + 1 buổi phỏng vấn thử (phần dịch vụ của gói)', (int) $e['service'], (int) $e['pay_deep'] );
		}
		if ( ! empty( $e['extra11'] ) ) {
			$rows[] = array( 'Bản 1-1: thêm 2 buổi hướng dẫn riêng', (int) $e['extra11'], (int) $e['pay_extra11'] );
		}
		return $rows;
	}
	if ( 'thu-khoa-huong-dan' === $pos ) {
		$v      = (int) ( $p['coach']['thu_khoa'] ?? 299000 );
		$rows[] = array( 'Buổi hướng dẫn 60 phút + kế hoạch ôn', $v, (int) round( $v * $share / 100 ) );
		return $rows;
	}
	foreach ( $tiers as $k => $l ) {
		$a      = (int) ( $p['async'][ $k ] ?? 0 );
		$b      = (int) ( $p['live'][ $k ] ?? 0 );
		$c      = (int) ( $p['panel'][ $k ] ?? $b * $size );
		$rows[] = array( 'Chấm video – ' . $l, $a, (int) round( $a * $share / 100 ) );
		$rows[] = array( 'Gọi 1-1 – ' . $l, $b, (int) round( $b * $share / 100 ) );
		$rows[] = array( 'Hội đồng 3 giám khảo – ' . $l . ' (mỗi giám khảo)', $c, (int) round( $c * $share / 100 / $size ) );
	}
	return $rows;
}

function cvc_pr_money( int $v ): string {
	return number_format( $v, 0, ',', '.' ) . ' ₫';
}

/** JobPosting cho trang vị trí (chỉ khi công tắc bật). */
function cvc_pr_jsonld( string $pos ): ?array {
	$all = cvc_pr_positions();
	if ( ! isset( $all[ $pos ] ) || ! cvc_pr_enabled() ) {
		return null;
	}
	$p     = $all[ $pos ];
	$since = (string) ( cvc_mt_terms()['recruit_since'] ?? '' );
	$inc   = array_map( static fn ( $r ) => $r[0] . ': nhận ' . cvc_pr_money( (int) $r[2] ) . '/lượt', cvc_pr_income( $pos ) );
	$desc  = '<p>' . esc_html( $p['short'] ) . '</p><p><b>Công việc</b></p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $p['work'] ) ) . '</li></ul>'
		. '<p><b>Yêu cầu</b></p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $p['need'] ) ) . '</li></ul>'
		. '<p><b>Thu nhập theo lượt</b></p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $inc ) ) . '</li></ul>'
		. '<p>Hình thức: cộng tác viên làm từ xa, tự chọn thời gian, ký thỏa thuận hợp tác với Công Viên Chức.</p>';
	return array(
		'@context'                       => 'https://schema.org',
		'@type'                          => 'JobPosting',
		'title'                          => $p['title'],
		'description'                    => $desc,
		'url'                            => cvc_pr_url( $pos ),
		'datePosted'                     => '' !== $since ? $since : gmdate( 'Y-m-d' ),
		'validThrough'                   => wp_date( 'Y-m-d', time() + 60 * DAY_IN_SECONDS ) . 'T23:59:59+07:00',
		'employmentType'                 => array( 'PART_TIME', 'CONTRACTOR' ),
		'hiringOrganization'             => array( '@type' => 'Organization', 'name' => 'Công Viên Chức', 'sameAs' => home_url( '/' ) ),
		'jobLocationType'                => 'TELECOMMUTE',
		'applicantLocationRequirements'  => array( '@type' => 'Country', 'name' => 'Việt Nam' ),
		'directApply'                    => true,
	);
}

/** Thẻ nổi bật (cột phải / chen giữa danh sách). Rỗng khi công tắc tắt. */
function cvc_pr_card( string $ctx = 'side' ): string {
	if ( ! cvc_pr_enabled() ) {
		return '';
	}
	$t   = cvc_mt_terms();
	$top = (int) round( (int) ( $t['prices']['live']['cot_can'] ?? 299000 ) * (int) ( $t['teacher_share'] ?? 70 ) / 100 );
	return '<section class="pr-card' . ( 'inline' === $ctx ? ' is-inline' : '' ) . '" aria-label="Công Viên Chức tuyển cộng tác viên">'
		. '<p class="pr-card-k">Công Viên Chức tuyển cộng tác viên</p>'
		. '<p class="pr-card-h">Giáo viên & thủ khoa: góp ý, hướng dẫn người ôn thi – nhận đến ' . esc_html( cvc_pr_money( $top ) ) . '/buổi</p>'
		. '<ul><li><a href="' . esc_url( cvc_pr_url( 'giao-vien-gop-y' ) ) . '">Giáo viên góp ý giảng dạy ›</a></li><li><a href="' . esc_url( cvc_pr_url( 'thu-khoa-huong-dan' ) ) . '">Thủ khoa hướng dẫn ôn vòng 1 ›</a></li><li><a href="' . esc_url( cvc_pr_url( 'chuyen-gia-quan-ly-du-an' ) ) . '">Chuyên gia Quản lý dự án đầu tư xây dựng ›</a></li></ul>'
		. '<p class="pr-card-n">Làm từ xa, tự chọn giờ. Không phải tin tuyển dụng viên chức.</p></section>';
}

add_action( 'wp_head', 'cvc_pr_card_css', 30 );
function cvc_pr_card_css(): void {
	if ( ! cvc_pr_enabled() ) {
		return;
	}
	echo '<style>.pr-card{border:1px solid #e3cf9c;background:linear-gradient(180deg,#fffaf0,#fff);border-radius:14px;padding:14px 16px;display:grid;gap:6px}.pr-card-k{margin:0;font:800 11.5px/1.3 Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#7a5a1e}.pr-card-h{margin:0;font:700 15.5px/1.45 Georgia,serif;color:#14365a}.pr-card ul{margin:0;padding:0;list-style:none;display:grid;gap:4px}.pr-card a{font-weight:700;color:#14365a;text-decoration:underline;text-underline-offset:2px}.pr-card-n{margin:0;font-size:12.5px;color:#6b5a3a}.pr-card.is-inline{margin:4px 0 10px}@media(min-width:901px){.pr-card.is-inline{display:none}}</style>' . "\n";
}
