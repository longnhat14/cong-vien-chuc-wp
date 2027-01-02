<?php
/**
 * Trang /goi-on-thi/ bản cao cấp (24/12/2026): hero + bảng giá + Vé kỳ thi + lượt AI + quyền lợi + so sánh + hỏi đáp.
 * Giữ header/footer và tông navy – vàng của site. Dữ liệu thật từ /api/paywall/offer, /api/exam-tickets/offer|plans.
 * Gọi từ inc/paywall.php (template_redirect). CSS: assets/css/goi-on-thi.css.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @param array $c Ngữ cảnh: feature, explicit, back, has_back, token, self, res_ok, o, tk, pl, pack, money.
 */
function cvc_paywall_page( array $c ): void {
	$o       = (array) $c['o'];
	$pl      = (array) $c['pl'];
	$tk      = $c['tk'];
	$pack    = $c['pack'];
	$money   = $c['money'];
	$feature = (string) $c['feature'];
	$back    = (string) $c['back'];
	$token   = $c['token'];
	$self    = (string) $c['self'];
	$cat     = (array) ( $c['cat'] ?? array() ); // 31/12/2026: nội dung gói + giảm giá + Ban QLDA (/api/packages/catalog)
	$grp_c   = array( 'cat' => $cat, 'token' => $token, 'self' => $self, 'feature' => $feature ); // 01/01/2027: mua nhóm, combo Vé + sách
	// 01/01/2027 (phương án C): trang của một ngành – chỉ gói của ngành đó.
	$secs    = function_exists( 'cvc_pkg_sectors' ) ? cvc_pkg_sectors( $cat ) : array();
	$sec     = (string) ( $c['sector'] ?? 'chung' );
	$sinfo   = $secs[ $sec ] ?? array( 'key' => $sec, 'name' => 'Gói chung', 'title' => '', 'tagline' => '', 'icon' => 'fa-building-columns', 'color' => '#1e3a8a', 'group' => null, 'open_count' => 0, 'sample_tins' => array() );
	$sgroup  = (string) ( $sinfo['group'] ?? '' ); // ngành có nhóm tin giá riêng (Ban QLDA, Đất đai)
	$sgdata  = null;
	foreach ( (array) ( $cat['groups'] ?? array() ) as $g ) {
		if ( is_array( $g ) && '' !== $sgroup && $sgroup === (string) ( $g['key'] ?? '' ) ) {
			$sgdata = $g;
		}
	}
	$learn   = (int) ( $cat['learners_30d'] ?? 0 );
	$stats   = function_exists( 'cvc_site_stats' ) ? cvc_site_stats() : array();
	$sl      = static fn ( $n ) => function_exists( 'cvc_stat_label' ) ? cvc_stat_label( (int) $n ) : number_format( (int) $n, 0, ',', '.' );
	$feat    = (array) ( $pl['features'] ?? array() );
	$ai_bal  = isset( $pl['ai_balance'] ) ? (int) $pl['ai_balance'] : null;
	$can_buy = $c['res_ok'] && ! ( ! empty( $o['unlocked'] ) && empty( $o['payment_ready'] ) );
	// Gói 30/90/365: hiện ở ngành thường; ở ngành giá riêng chỉ khi đang xem một tin cùng ngành dùng bảng giá chung.
	// 02/01/2027 (anh Nhật): gói 30/90/365 chỉ mở tin viên chức giáo viên -> chỉ trang Giáo viên bán gói; Gói chung chỉ bán khi người dùng
	// bấm khóa một tính năng chung (không gắn tin, ?nguon=) – gói vẫn mở tính năng chung, có dòng ghi rõ không mở tin ngành khác.
	$plans_chung = 'chung' === $sec && ! $tk && ! empty( $c['explicit'] );
	$show_plans  = 'giao-vien' === $sec || ( $tk && empty( $tk['pass_excluded'] ) ) || $plans_chung;
	$show_stage  = $show_plans || $tk;
	$khac_g      = null; // nhóm "Kỳ thi có gói riêng" (tin ngành khác, mỗi tin một Vé) – hiện ở Gói chung
	foreach ( (array) ( $cat['groups'] ?? array() ) as $g ) {
		if ( is_array( $g ) && 'khac' === (string) ( $g['key'] ?? '' ) ) {
			$khac_g = $g;
		}
	}
	$anchor_buy = $show_stage ? 'goi' : (string) ( $sgdata['anchor'] ?? ( 'chung' === $sec && $khac_g ? ( $khac_g['anchor'] ?? 'goi' ) : 'goi' ) );
	$plans   = (array) ( $pl['plans'] ?? array() );
	if ( ! $plans ) { // API gói lỗi -> vẫn bán gói 30 ngày theo giá cũ
		$pp    = (int) ( $o['prices']['pass'] ?? 0 );
		$plans = $pp > 0 ? array( array( 'days' => 30, 'label' => 'Gói 30 ngày', 'price' => $pp, 'credit' => 0, 'total' => $pp, 'ai_credits' => 30 ) ) : array();
	}
	$base30 = 0;
	foreach ( $plans as $p ) {
		if ( 30 === (int) $p['days'] ) {
			$base30 = (int) ( $p['list_price'] ?? $p['price'] ); // giá chuẩn (trước giảm giá hẹn giờ)
		}
	}
	$tiers   = (array) ( $pl['ticket_tiers'] ?? array() );
	$t_ai    = (int) ( $pl['ticket_ai'] ?? 30 );
	$t_disc  = (int) ( $pl['second_discount'] ?? 30 );
	$t_min   = $tiers ? min( array_map( static fn ( $t ) => (int) $t['price'], $tiers ) ) : 0;
	$meta    = array(
		30  => array( 'Linh hoạt', 'Ôn tập trung cho giai đoạn nước rút trước kỳ thi.' ),
		90  => array( 'Cân bằng & hiệu quả', 'Đủ thời gian xây nền, luyện đề và củng cố kiến thức.' ),
		365 => array( 'Dài hạn', 'Chủ động cho nhiều kỳ thi, nhiều tỉnh trong cả năm.' ),
	);
	// Ô "miễn phí" trong bảng so sánh: theo cấu hình thu phí đang áp dụng.
	$free = static function ( string $k ) use ( $feat ): string {
		$f = (array) ( $feat[ $k ] ?? array() );
		if ( ! $f ) {
			return '—';
		}
		if ( empty( $f['active'] ) ) {
			return '<span class="gp-yes" aria-label="Có">✓</span><small>đang mở miễn phí</small>';
		}

		return null !== ( $f['free'] ?? null ) ? esc_html( (int) $f['free'] . ' ' . (string) $f['unit'] ) : '—';
	};
	$grade_free = (int) ( $feat['essay_grading']['free'] ?? 2 );
	$yes        = '<span class="gp-yes" aria-label="Có">✓</span>';
	?>
	<main id="main" class="gp gs-sec-<?php echo esc_attr( $sec ); ?>" style="<?php echo esc_attr( function_exists( 'cvc_pkg_sector_style' ) ? cvc_pkg_sector_style( $sinfo ) : '' ); ?>">
	<?php if ( function_exists( 'cvc_paywall_sector_bar' ) ) { cvc_paywall_sector_bar( $secs, $sec ); } ?>
	<section class="gp-hero">
		<div class="gp-wrap gp-hero-grid">
			<div>
				<?php if ( ! empty( $c['explicit'] ) && ! empty( $o['label'] ) ) : ?>
					<p class="gp-context"><i class="fa-solid fa-lock-open" aria-hidden="true"></i> Bạn đang mở khóa: <b><?php echo esc_html( (string) $o['label'] ); ?></b></p>
				<?php endif; ?>
				<p class="gp-eyebrow gs-eyebrow"><i class="fa-solid <?php echo esc_attr( (string) $sinfo['icon'] ); ?>" aria-hidden="true"></i> Gói ôn thi <?php echo esc_html( (string) $sinfo['name'] ); ?></p>
				<?php if ( 'chung' === $sec ) : ?>
				<h1>Gói ôn thi<br><em>công chức, viên chức</em><br>các ngành khác.</h1>
				<?php else : ?>
				<h1>Gói ôn thi<br><em><?php echo esc_html( (string) $sinfo['name'] ); ?></em><br>đúng đề kỳ thi của bạn.</h1>
				<?php endif; ?>
				<?php if ( '' !== trim( (string) $sinfo['tagline'] ) ) : ?><p class="gs-tagline"><?php echo esc_html( (string) $sinfo['tagline'] ); ?></p><?php endif; ?>
				<p class="gp-lead">Một tài khoản, cả hệ sinh thái ôn thi: luyện đề theo đúng tin tuyển dụng, đề bám sát danh mục ôn tập, phòng thi viết có AI chấm, tải PDF có đáp án — để mỗi giờ ôn đều đúng trọng tâm.</p>
				<div class="gp-hero-act">
					<a class="gp-btn is-gold" href="#<?php echo esc_attr( $anchor_buy ); ?>"><?php echo esc_html( 'chung' === $sec && ! $show_plans ? 'Xem Vé các kỳ thi' : 'Xem gói ' . (string) $sinfo['name'] ); ?> <i class="fa-solid fa-arrow-down" aria-hidden="true"></i></a>
					<a class="gp-btn is-line" href="#lo-trinh">Lộ trình ôn</a>
				</div>
				<?php foreach ( array() as $ql ) : // 01/01/2027: thay bằng thanh chọn ngành ?>
					<a class="gp-qlink" href="#<?php echo esc_attr( $ql[0] ); ?>"><i class="fa-solid <?php echo esc_attr( $ql[2] ); ?>" aria-hidden="true"></i> Thi <?php echo esc_html( $ql[1] ); ?>? <b>Xem gói riêng cho <?php echo (int) $ql[3]; ?> kỳ thi</b> <i class="fa-solid fa-arrow-down" aria-hidden="true"></i></a>
				<?php endforeach; ?>
				<ul class="gp-trust">
					<li>Học thử miễn phí trước khi mua</li>
					<li>Mở quyền ngay khi tiền về</li>
					<li>Chuyển khoản VietQR, không cần gửi ảnh</li>
				</ul>
			</div>
			<aside class="gp-panel" aria-label="Kho ôn thi">
				<div class="gp-panel-h"><span>Kho ôn thi đang mở</span><span class="gp-live"><i aria-hidden="true"></i> Cập nhật hằng ngày</span></div>
				<?php if ( (int) ( $sinfo['open_count'] ?? 0 ) > 0 || $learn >= 10 ) : ?>
					<p class="gs-panel-sec"><?php if ( (int) ( $sinfo['open_count'] ?? 0 ) > 0 ) : ?><b><?php echo (int) $sinfo['open_count']; ?></b> tin <?php echo esc_html( 'chung' === $sec ? 'các ngành khác' : (string) $sinfo['name'] ); ?> đang nhận hồ sơ<?php endif; ?><?php if ( $learn >= 10 ) : ?><br><b><?php echo (int) $learn; ?></b> người đã làm đề của kỳ thi này trong 30 ngày<?php endif; ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $stats['questions'] ) ) : ?>
					<div class="gp-panel-num"><?php echo esc_html( $sl( $stats['questions'] ) ); ?></div>
					<div class="gp-panel-sub">câu hỏi trắc nghiệm có đáp án, giải thích và căn cứ điều khoản</div>
				<?php endif; ?>
				<div class="gp-mini">
					<?php if ( ! empty( $stats['knowledge'] ) ) : ?><div><b><?php echo esc_html( $sl( $stats['knowledge'] ) ); ?></b><small>bài kiến thức trọng tâm</small></div><?php endif; ?>
					<?php if ( ! empty( $stats['exams'] ) ) : ?><div><b><?php echo esc_html( $sl( $stats['exams'] ) ); ?></b><small>đề thi thử &amp; luyện tập</small></div><?php endif; ?>
					<?php if ( ! empty( $stats['open_recruit'] ) ) : ?><div><b><?php echo esc_html( $sl( $stats['open_recruit'] ) ); ?></b><small>tin tuyển dụng đang mở</small></div><?php endif; ?>
					<div><b>AI chấm</b><small>bài tự luận theo hướng dẫn chấm</small></div>
				</div>
				<?php if ( null !== $ai_bal || ! empty( $o['pass_expires_at'] ) ) : ?>
					<div class="gp-panel-me">
						<i class="fa-solid fa-user-check" aria-hidden="true"></i>
						<span><?php echo ! empty( $o['pass_expires_at'] ) ? esc_html( 'Gói của bạn còn hạn đến ' . wp_date( 'd/m/Y', strtotime( (string) $o['pass_expires_at'] ) ) . ' · ' ) : ''; ?>Bạn đang có <b><?php echo (int) $ai_bal; ?></b> lượt AI chấm</span>
					</div>
				<?php endif; ?>
			</aside>
		</div>
	</section>

	<?php
	/*
	 * 26/12/2026: bảng giá "sân khấu" theo mẫu anh Nhật duyệt (nền xanh đêm, 3 thẻ xanh dương / vàng-đỏ / tím, số tiền lớn).
	 * Trung thực về giá: KHÔNG giá gạch bịa, KHÔNG đồng hồ khuyến mãi giả. Gạch ngang duy nhất = tổng tiền nếu mua lẻ từng
	 * gói 30 ngày cho cùng thời hạn (ghi rõ phép tính ngay dưới), "Tiết kiệm" = hiệu số thật. Dữ liệu từ /api/exam-tickets/plans.
	 */
	$px_meta = array(
		30  => array( 'is-blue', 'fa-rocket', 'Linh hoạt' ),
		90  => array( 'is-gold', 'fa-crown', 'Đề xuất' ),
		365 => array( 'is-violet', 'fa-gem', 'Dài hạn' ),
	);
	$px_buy  = $c['res_ok'] && $can_buy;
	?>
	<?php if ( $show_stage ) : ?>
	<section class="gp-sec gp-pricing px" id="goi">
		<div class="px-stage">
			<span class="px-glow is-a" aria-hidden="true"></span><span class="px-glow is-b" aria-hidden="true"></span>
			<div class="gp-wrap">
			<?php cvc_render_notice(); ?>
			<header class="px-head">
				<p class="px-kick"><i class="fa-solid <?php echo esc_attr( (string) $sinfo['icon'] ); ?>" aria-hidden="true"></i> Gói ôn thi <?php echo esc_html( (string) $sinfo['name'] ); ?></p>
				<?php if ( $show_plans ) : ?>
				<h2><?php echo 'giao-vien' === $sec ? 'Gói Giáo viên' : 'Chọn gói ôn thi'; ?> – <em>càng dài càng rẻ</em>, luyện đề theo đúng kỳ thi của bạn</h2>
				<?php else : ?>
				<h2>Vé của kỳ thi bạn đang xem</h2>
				<?php endif; ?>
				<?php if ( $show_plans ) : ?>
				<ul class="px-points">
					<li><i class="fa-solid fa-check" aria-hidden="true"></i> Mở mọi tin viên chức giáo viên</li>
					<li><i class="fa-solid fa-check" aria-hidden="true"></i> AI chấm bài tự luận</li>
					<li><i class="fa-solid fa-check" aria-hidden="true"></i> Mở quyền ngay khi tiền về</li>
				</ul>
				<?php endif; ?>
			</header>

			<?php if ( ! $c['res_ok'] ) : ?>
				<p class="gp-alert is-warn"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Không tải được thông tin gói, vui lòng thử lại sau ít phút.</p>
			<?php elseif ( ! $can_buy ) : ?>
				<div class="gp-alert is-ok">
					<b><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo esc_html( empty( $o['active'] ) ? 'Tính năng này đang miễn phí' : 'Bạn đã mở khóa tính năng này' ); ?></b>
					<?php if ( ! empty( $o['pass_expires_at'] ) ) : ?><span>Gói còn hạn đến <?php echo esc_html( wp_date( 'd/m/Y', strtotime( (string) $o['pass_expires_at'] ) ) ); ?>.</span><?php endif; ?>
					<a class="gp-btn is-navy" href="<?php echo esc_url( $back ); ?>">Quay lại học tiếp</a>
				</div>
			<?php else : ?>
				<?php if ( ! empty( $o['unlocked'] ) && ! empty( $c['explicit'] ) ) : ?>
					<p class="gp-alert is-ok"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo esc_html( empty( $o['active'] ) ? 'Tính năng bạn vừa mở hiện đang miễn phí.' : 'Bạn đã mở khóa tính năng này.' ); ?> Bạn vẫn có thể mua thêm gói, Vé kỳ thi hoặc lượt AI chấm bên dưới.</p>
				<?php endif; ?>

				<?php if ( $tk && empty( $tk['ended'] ) && empty( $tk['owned'] ) && empty( $tk['has_pass'] ) ) : $tkc = cvc_pkg( $cat, ! empty( $tk['pass_excluded'] ) ? 'qlda_ticket' : 'ticket' ); if ( ! empty( $tk['pass_excluded'] ) && function_exists( 'cvc_pkg_adapt' ) ) { $tkc = cvc_pkg_adapt( $tkc, cvc_pkg_group_of( $cat, (int) ( $tk['recruitment_id'] ?? 0 ) ) ); } ?>
					<article class="gp-ticket">
						<div class="gp-ticket-main">
							<p class="gp-tag"><i class="fa-solid fa-ticket" aria-hidden="true"></i> <?php echo esc_html( $tkc && '' !== (string) $tkc['tag'] ? (string) $tkc['tag'] : 'Chỉ cho kỳ thi của bạn' ); ?></p>
							<h3><?php echo esc_html( $tkc ? (string) $tkc['title'] : 'Vé kỳ thi' ); ?></h3>
							<p class="gp-ticket-t"><?php echo esc_html( (string) $tk['title'] ); ?></p>
							<ul class="gp-feat">
								<?php if ( $tkc && $tkc['features'] ) : ?>
									<?php foreach ( (array) $tkc['features'] as $f ) : ?><li><?php echo cvc_pkg_fmt( (string) $f, array( 'ai' => (int) $tk['ai_credits'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?>
								<?php else : ?>
								<li>Đề trắc nghiệm riêng + đề bám sát danh mục ôn tập của tin này</li>
								<li>Phòng thi viết: đủ đề số 1–10 của vị trí, AI chấm từng câu</li>
								<li><?php echo (int) $tk['ai_credits']; ?> lượt AI chấm bài lẻ + tải PDF đề và hướng dẫn chấm</li>
								<?php endif; ?>
							</ul>
							<p class="gp-steps"><?php foreach ( (array) $tk['tiers'] as $t ) : ?><span class="<?php echo $t['key'] === $tk['tier'] ? 'is-cur' : ''; ?>"><?php echo esc_html( $money( $t['price'] ) . ' · ' . $t['label'] ); ?></span><?php endforeach; ?></p>
						</div>
						<div class="gp-ticket-buy">
							<div class="gp-price"><?php if ( (int) $tk['discount'] > 0 ) : ?><s><?php echo esc_html( $money( $tk['base'] ) ); ?></s><?php endif; ?><strong><?php echo esc_html( $money( $tk['price'] ) ); ?></strong></div>
							<p class="gp-period">dùng đến hết ngày thi</p>
							<?php if ( 'promo' === ( $tk['discount_kind'] ?? '' ) ) : ?><?php echo cvc_pkg_promo_chip( (array) $tk['promo'], 'is-light' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php elseif ( (int) $tk['discount'] > 0 ) : ?><p class="gp-save">Vé thứ 2 – giảm <?php echo (int) $t_disc; ?>%</p><?php endif; ?>
							<p class="gp-period"><?php echo ! empty( $tk['exam_date'] ) ? esc_html( 'Ngày thi ' . wp_date( 'd/m/Y', strtotime( (string) $tk['exam_date'] ) ) . ( null !== $tk['days_left'] ? ' · còn ' . (int) $tk['days_left'] . ' ngày' : '' ) ) : 'Chưa có lịch thi chính thức: Vé dùng 180 ngày.'; ?></p>
							<?php cvc_paywall_buy_form( 'exam_ticket', (int) $tk['ticket_id'], $feature, $back, $token, $self, ( $tkc && '' !== (string) $tkc['cta'] ? (string) $tkc['cta'] : 'Mua Vé' ) . ' ' . $money( $tk['price'] ), true ); ?>
							<?php if ( function_exists( 'cvc_pkg_group_form' ) ) { cvc_pkg_group_form( 'ticket', (int) $tk['ticket_id'], (int) $tk['base'], $grp_c, true, true ); } // 01/01/2027: mua nhóm ?>
						</div>
					</article>
					<?php if ( function_exists( 'cvc_pkg_combo_box' ) ) { cvc_pkg_combo_box( $tk, $grp_c ); } // 01/01/2027: combo Vé + sách ?>
				<?php elseif ( $tk && ! empty( $tk['owned'] ) ) : ?>
					<p class="gp-alert is-ok"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Bạn đã có Vé kỳ thi này. Muốn ôn thêm tin khác: mua Vé thứ 2 (giảm <?php echo (int) $t_disc; ?>%) hoặc nâng cấp gói bên dưới – được trừ tiền Vé đã mua.</p>
					<?php if ( function_exists( 'cvc_pkg_group_form' ) && empty( $tk['ended'] ) ) { cvc_pkg_group_form( 'ticket', (int) $tk['ticket_id'], (int) $tk['base'], $grp_c, false ); } // mua chỗ cho bạn cùng thi ?>
				<?php endif; ?>

				<?php if ( $plans_chung ) : ?>
					<p class="gp-alert is-warn"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> <span>Gói 30 / 90 / 365 ngày mở tính năng chung và <b>các tin viên chức giáo viên</b>. Kỳ thi ngành khác mở bằng Vé riêng của kỳ thi đó.</span></p>
				<?php endif; ?>
				<?php if ( $tk && ! empty( $tk['pass_excluded'] ) && $show_plans ) : // 27/12/2026: tin có giá riêng (01/01/2027: trang ngành giá riêng không hiện gói 30/90/365 nên không cần dòng này) ?>
					<p class="gp-alert is-warn"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> <span>Tin này có giá riêng: các gói 30 / 90 / 365 ngày bên dưới <b>không mở</b> đề và tài liệu của tin này – cần Vé kỳ thi của tin.</span></p>
				<?php endif; ?>
				<?php if ( $tk && is_array( $tk['deep'] ?? null ) && ( (int) ( $tk['deep']['price'] ?? 0 ) > 0 || (int) ( $tk['deep']['price_11'] ?? 0 ) > 0 ) ) : $dp = (array) $tk['deep']; ?>
					<article class="gp-ticket">
						<div class="gp-ticket-main">
							<p class="gp-tag"><i class="fa-solid fa-user-tie" aria-hidden="true"></i> <?php echo empty( $dp['open'] ) ? 'Đang tuyển chuyên gia · đăng ký chờ, chưa thu tiền' : 'Nhận đăng ký – xếp chuyên gia sau khi thanh toán'; ?></p>
							<h3>Gói chuyên sâu</h3>
							<ul class="gp-feat">
								<li>Toàn bộ quyền lợi Vé kỳ thi của tin này + 30 lượt AI chấm thêm</li>
								<li>2 bài viết chuyên ngành do chuyên gia thật chấm, góp ý từng ý</li>
								<li>1 buổi phỏng vấn thử với chuyên gia</li>
								<?php if ( (int) ( $dp['price_11'] ?? 0 ) > 0 ) : ?><li>Bản 1-1: thêm 2 buổi hướng dẫn riêng với chuyên gia</li><?php endif; ?>
							</ul>
						</div>
						<div class="gp-ticket-buy">
							<?php foreach ( array( array( 'deep_pack', 'price', 'Gói chuyên sâu' ), array( 'deep_pack_11', 'price_11', 'Chuyên sâu 1-1' ) ) as $dk ) : ?>
								<?php if ( (int) ( $dp[ $dk[1] ] ?? 0 ) <= 0 ) { continue; } ?>
								<?php $fin = (int) ( $dp[ 'price' === $dk[1] ? 'final' : 'final_11' ] ?? $dp[ $dk[1] ] ); $dpr = $dp[ 'price' === $dk[1] ? 'promo' : 'promo_11' ] ?? null; ?>
								<div class="gp-price"><?php if ( $fin < (int) $dp[ $dk[1] ] ) : ?><s><?php echo esc_html( $money( $dp[ $dk[1] ] ) ); ?></s><?php endif; ?><strong><?php echo esc_html( $money( $fin ) ); ?></strong></div><p class="gp-period"><?php echo esc_html( $dk[2] ); ?></p>
								<?php echo cvc_pkg_promo_chip( is_array( $dpr ) ? $dpr : null, 'is-light' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php if ( ! empty( $dp['open'] ) ) : ?>
									<?php cvc_paywall_buy_form( $dk[0], (int) $tk['recruitment_id'], $feature, $back, $token, $self, 'Đăng ký ' . $dk[2] . ' ' . $money( $fin ), 'deep_pack' === $dk[0] ); ?>
								<?php elseif ( function_exists( 'cvc_pkg_waitlist_form' ) ) : // 01/01/2027: chưa có chuyên gia -> Đăng ký chờ (anh Nhật) ?>
									<?php cvc_pkg_waitlist_form( (int) $tk['recruitment_id'], 'price' === $dk[1] ? 'deep' : 'deep11', array( 'token' => $token, 'self' => $self, 'cat' => $cat ), 'deep_pack' === $dk[0] ); ?>
								<?php endif; ?>
							<?php endforeach; ?>
							<p class="gp-period"><?php echo empty( $dp['open'] ) ? 'Đăng ký chờ miễn phí, chưa thu tiền. Khi có chuyên gia thật đã xác minh, Công Viên Chức báo bạn qua thông báo và email để đăng ký.' : 'Sau khi thanh toán: mở ngay Vé của tin + 30 lượt AI chấm; Công Viên Chức liên hệ qua email trong 3 ngày làm việc để xếp chuyên gia và lịch. Không bố trí được chuyên gia trước ngày thi: hoàn phần chênh lệch so với giá Vé.'; ?></p>
						</div>
					</article>
				<?php endif; ?>

				<?php if ( $show_plans ) : ?>
				<div class="px-cards">
					<?php foreach ( $plans as $p ) : ?>
						<?php
						$d      = (int) $p['days'];
						$pcn    = cvc_pkg( $cat, 'pass_' . $d ); // 31/12/2026: nội dung sửa trong Quản trị
						if ( $pcn && ! empty( $pcn['hidden'] ) ) {
							continue;
						}
						$promo  = is_array( $p['promo'] ?? null ) ? $p['promo'] : null;
						$listp  = (int) ( $p['list_price'] ?? $p['price'] );
						$best   = 90 === $d;
						$total  = (int) $p['total'];
						$credit = (int) $p['credit'];
						$months = max( 1, (int) round( $d / 30 ) );
						$equiv  = ( $base30 > 0 && $d > 30 ) ? $base30 * $months : 0; // mua lẻ $months gói 30 ngày (gói năm = 12 gói)
						$saved  = $equiv > (int) $p['price'] ? $equiv - (int) $p['price'] : 0;
						$save   = $equiv > 0 ? (int) round( $saved * 100 / $equiv ) : 0;
						$m      = $meta[ $d ] ?? array( '', '' );
						$x      = $px_meta[ $d ] ?? array( 'is-blue', 'fa-star', '' );
						$parts  = explode( '.', number_format( $total, 0, ',', '.' ), 2 );
						?>
						<article class="px-card <?php echo esc_attr( $x[0] ); ?><?php echo $best ? ' is-best' : ''; ?>">
							<?php $rib = $pcn ? (string) $pcn['badge'] : ( $best ? 'Đề xuất · Cân bằng nhất' : '' ); ?>
							<?php if ( '' !== trim( $rib ) ) : ?><p class="px-ribbon"><i class="fa-solid fa-crown" aria-hidden="true"></i> <?php echo esc_html( $rib ); ?></p><?php endif; ?>
							<p class="px-tag"><i class="fa-solid <?php echo esc_attr( $x[1] ); ?>" aria-hidden="true"></i> <?php echo esc_html( $pcn ? (string) $pcn['tag'] : ( $best ? $m[0] : $x[2] ) ); ?></p>
							<?php $ptitle = $pcn ? (string) $pcn['title'] : (string) $p['label']; if ( 'giao-vien' === $sec ) { $ptitle = (string) preg_replace( '/^Gói\s+/u', 'Gói Giáo viên ', $ptitle ); } // anh Nhật 01/01/2027: "chỉ đổi tên gói chung" ?>
							<h3><?php echo esc_html( $ptitle ); ?></h3>
							<p class="px-desc"><?php echo $pcn ? cvc_pkg_fmt( (string) $pcn['description'], array( 'ai' => (int) $p['ai_credits'], 'days' => $d ) ) : esc_html( $m[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							<div class="px-was">
								<?php if ( $saved > 0 && ! $credit ) : ?><span class="px-seal"><small>Tiết kiệm</small><b><?php echo esc_html( number_format( $saved, 0, ',', '.' ) ); ?> ₫</b></span><?php endif; ?>
								<?php if ( $credit > 0 ) : ?>
									<s><?php echo esc_html( $money( $p['price'] ) ); ?></s><span class="px-off">− <?php echo esc_html( $money( $credit ) ); ?> tiền Vé</span>
								<?php elseif ( $promo ) : ?>
									<s><?php echo esc_html( $money( $listp ) ); ?></s><span class="px-off"><i class="fa-solid fa-bolt" aria-hidden="true"></i> −<?php echo (int) ( $promo['percent'] ?? 0 ); ?>%</span>
								<?php elseif ( $save > 0 ) : ?>
									<s><?php echo esc_html( $money( $equiv ) ); ?></s><span class="px-off"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> <?php echo (int) $save; ?>%</span>
								<?php else : ?>
									<span class="px-std">Giá chuẩn · không ràng buộc</span>
								<?php endif; ?>
							</div>
							<p class="px-price"><span class="px-num"><?php echo esc_html( $parts[0] ); ?><?php if ( isset( $parts[1] ) ) : ?><span class="px-dec">.<?php echo esc_html( $parts[1] ); ?></span><?php endif; ?></span><span class="px-cur">₫</span></p>
							<p class="px-day">Hiệu lực <?php echo (int) $d; ?> ngày <i aria-hidden="true">|</i> chỉ ~<?php echo esc_html( number_format( (int) round( $total / max( 1, $d ) ), 0, ',', '.' ) ); ?> ₫/ngày</p>
							<?php if ( $promo ) : ?>
								<?php echo cvc_pkg_promo_chip( $promo, 'is-card' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php endif; ?>
							<?php if ( $credit > 0 ) : ?>
								<p class="px-chip"><i class="fa-solid fa-ticket" aria-hidden="true"></i> Đã trừ <?php echo esc_html( $money( $credit ) ); ?> tiền Vé kỳ thi đã mua</p>
							<?php elseif ( $save > 0 ) : ?>
								<p class="px-chip"><i class="fa-solid fa-piggy-bank" aria-hidden="true"></i> Rẻ hơn ~<?php echo (int) $save; ?>% so với mua lẻ <?php echo (int) $months; ?> gói 30 ngày</p>
							<?php else : ?>
								<p class="px-chip is-plain"><i class="fa-solid fa-bolt" aria-hidden="true"></i> Hợp giai đoạn nước rút</p>
							<?php endif; ?>
							<ul class="px-feat">
								<?php if ( $pcn && $pcn['features'] ) : ?>
									<?php foreach ( (array) $pcn['features'] as $f ) : ?><li><?php echo cvc_pkg_fmt( (string) $f, array( 'ai' => (int) $p['ai_credits'], 'days' => $d ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?>
								<?php else : ?>
								<li>Mở <b>mọi</b> tin tuyển dụng: đề riêng, đề bám danh mục, phòng thi viết</li>
								<li><b><?php echo (int) $p['ai_credits']; ?> lượt</b> AI chấm bài + tải PDF có đáp án</li>
								<li>Ôn thêm Sổ câu sai, AI Coach tới 40 câu/ngày</li>
								<li>Dùng trên 2 thiết bị của bạn</li>
								<?php endif; ?>
							</ul>
							<div class="px-cta"><?php cvc_paywall_buy_form( 'exam_pass', $d, $feature, $back, $token, $self, $pcn && '' !== trim( (string) $pcn['cta'] ) ? (string) $pcn['cta'] : ( $best ? 'Chọn gói quý ngay' : 'Chọn ' . mb_strtolower( (string) $p['label'] ) ), $best ); ?></div>
							<?php if ( function_exists( 'cvc_pkg_group_form' ) ) { cvc_pkg_group_form( 'pass', $d, $listp, $grp_c, true, true ); } // 01/01/2027: mua nhóm từ 2 người ?>
							<?php if ( $pcn && '' !== trim( (string) $pcn['note'] ) ) : ?><p class="px-small"><?php echo cvc_pkg_fmt( (string) $pcn['note'], array( 'ai' => (int) $p['ai_credits'], 'days' => $d ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
				<?php endif; // $show_plans ?>
			<?php endif; ?>

			<ul class="px-trust">
				<?php if ( $show_plans ) : ?><li><i class="fa-solid fa-briefcase" aria-hidden="true"></i><span>Mở mọi tin<br>thường</span></li><?php endif; ?>
				<li><i class="fa-solid fa-microchip" aria-hidden="true"></i><span>AI chấm bài<br>tự luận</span></li>
				<li><i class="fa-solid fa-chart-column" aria-hidden="true"></i><span>Theo dõi tiến độ<br>&amp; Sổ câu sai</span></li>
				<li><i class="fa-solid fa-laptop" aria-hidden="true"></i><span>Dùng trên<br>2 thiết bị</span></li>
				<li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>VietQR · tự mở<br>khóa khi tiền về</span></li>
			</ul>
			<?php if ( $px_buy && $base30 > 0 && $show_plans ) : ?>
				<p class="px-note">Giá gạch ngang = tổng tiền nếu mua lẻ liên tiếp các gói 30 ngày (<?php echo esc_html( $money( $base30 ) ); ?>/gói): 3 gói cho gói quý, 12 gói cho gói năm – không phải giá niêm yết cũ.</p>
			<?php endif; ?>
			</div>
		</div>

		<?php if ( $px_buy ) : ?>
			<div class="gp-wrap px-after">
				<?php if ( $pack ) : ?>
					<article class="gp-band is-light">
						<span class="gp-band-ico" aria-hidden="true"><i class="fa-solid fa-layer-group"></i></span>
						<div class="gp-band-t">
							<h3>Chỉ cần bộ đề của tin này?</h3>
							<p><?php echo esc_html( (string) $pack['title'] ); ?> · <?php echo (int) $pack['exams']; ?> đề × <?php echo (int) $pack['questions']; ?> câu, có đáp án, giải thích, căn cứ. Dùng mãi; tin khác dùng cùng bộ đề tự mở.</p>
						</div>
						<div class="gp-band-p"><?php echo esc_html( $money( $o['prices']['pack'] ?? 0 ) ); ?><small>dùng mãi</small></div>
						<?php cvc_paywall_buy_form( 'exam_template', (int) $pack['template_id'], $feature, $back, $token, $self, 'Mua bộ đề', false ); ?>
					</article>
				<?php endif; ?>

				<p class="gp-micro">Vẫn học miễn phí được: Ôn nhanh 10 câu, Bài ôn hôm nay, đề 1 của mỗi bộ đề PDF, email báo tin tuyển dụng theo tỉnh.</p>

				<?php $tpc = cvc_pkg( $cat, 'ai_topup' ); ?>
				<?php if ( ! empty( $pl['topup'] ) && ! ( $tpc && ! empty( $tpc['hidden'] ) ) ) : $tu = (array) $pl['topup']; $tuv = array( 'days' => (int) $tu['days'], 'ai' => (int) $tu['size'] ); ?>
					<article class="gp-band">
						<span class="gp-band-ico is-gold" aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
						<div class="gp-band-t">
							<h3><?php echo esc_html( $tpc ? (string) $tpc['title'] : 'Cần thêm lượt AI chấm bài?' ); ?></h3>
							<p><?php echo $tpc ? cvc_pkg_fmt( (string) $tpc['description'], $tuv ) : esc_html( 'Mua bổ sung khi cần, không phải nâng gói. Chấm theo hướng dẫn chấm: điểm từng tiêu chí, ý còn thiếu, gợi ý viết lại. Dùng trong ' . (int) $tu['days'] . ' ngày.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							<?php echo cvc_pkg_promo_chip( is_array( $tu['promo'] ?? null ) ? $tu['promo'] : null, 'is-light' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
						<div class="gp-band-p"><?php if ( (int) ( $tu['list_price'] ?? $tu['price'] ) > (int) $tu['price'] ) : ?><s><?php echo esc_html( $money( $tu['list_price'] ) ); ?></s><?php endif; ?><?php echo esc_html( $money( $tu['price'] ) ); ?><small>/ <?php echo (int) $tu['size']; ?> lượt</small></div>
						<?php cvc_paywall_buy_form( 'ai_credits', (int) $tu['size'], $feature, $back, $token, $self, $tpc && '' !== trim( (string) $tpc['cta'] ) ? (string) $tpc['cta'] : 'Mua lượt AI', true ); ?>
					</article>
				<?php endif; ?>

				<?php $vtc = cvc_pkg( $cat, 'ticket' ); ?>
				<?php if ( ! $tk && $tiers && $show_plans && ! ( $vtc && ! empty( $vtc['hidden'] ) ) ) : ?>
					<article class="gp-vticket">
						<div>
							<p class="gp-kicker">Chỉ thi một kỳ?</p>
							<h3><?php echo esc_html( ( $vtc ? (string) $vtc['title'] : 'Vé kỳ thi' ) . ' — từ ' . $money( $t_min ) ); ?></h3>
							<p><?php echo $vtc ? cvc_pkg_fmt( (string) $vtc['description'], array( 'ai' => $t_ai ) ) : esc_html( 'Mở đúng một vị trí của một tin tuyển dụng: đề riêng, đề bám danh mục, phòng thi viết đề số 1–10 và ' . $t_ai . ' lượt AI chấm, dùng đến hết ngày thi.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Vé mua theo từng vị trí: mở phòng thi viết của vị trí bạn thi, bấm “Xem gói ôn thi” để thấy giá Vé của kỳ đó.</p>
							<?php echo cvc_pkg_promo_chip( is_array( $cat['ticket_promo'] ?? null ) ? $cat['ticket_promo'] : null, 'is-light' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<p class="gp-steps"><?php foreach ( $tiers as $t ) : ?><span><?php echo esc_html( $money( $t['price'] ) . ' · ' . $t['label'] ); ?></span><?php endforeach; ?></p>
							<p class="gp-vnote">Vé thứ 2 giảm <?php echo (int) $t_disc; ?>% · Nâng cấp lên gói được trừ tiền Vé đã mua.</p>
						</div>
						<div class="gp-vticket-act">
							<a class="gp-btn is-navy" href="<?php echo esc_url( home_url( '/de-thi-thu-tu-luan/' ) ); ?>"><i class="fa-solid fa-pen-nib" aria-hidden="true"></i> Chọn vị trí trong phòng thi viết</a>
							<a class="gp-btn is-soft" href="<?php echo esc_url( cvc_recruitments_url() ); ?>"><i class="fa-solid fa-briefcase" aria-hidden="true"></i> Tìm tin tuyển dụng</a>
						</div>
					</article>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php endif; // $show_stage ?>

	<?php if ( $sgdata ) { cvc_paywall_qlda_section( $c + array( 'cat' => $cat, 'sector_info' => $sinfo ), $sgdata ); } // 01/01/2027: chỉ nhóm giá riêng của ngành này ?>
	<?php
	// 01/01/2027 (anh Nhật "Thêm và sửa", tin #5871 Quan trắc MT&TN Đồng Tháp): tin có giá riêng nhưng không thuộc ngành nào có gói riêng
	// (nhóm 'khac' – "Kỳ thi có gói riêng") hiện ở trang Gói chung, để người vào thẳng /goi-on-thi/chung/ vẫn thấy Vé của tin.
	if ( ! $sgdata && 'chung' === $sec ) {
		?>
		<div class="gp-wrap" style="margin-top:18px"><p class="gp-alert is-warn"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> <span>Gói 30 / 90 / 365 ngày chỉ dành cho tin viên chức giáo viên (<a href="<?php echo esc_url( cvc_pkg_sector_url( 'giao-vien' ) ); ?>">Gói Giáo viên</a>). Mỗi kỳ thi ngành khác có Vé riêng, mở trọn đề và tài liệu của kỳ thi đến hết ngày thi.</span></p></div>
		<?php
		foreach ( (array) ( $cat['groups'] ?? array() ) as $g ) {
			if ( is_array( $g ) && 'khac' === (string) ( $g['key'] ?? '' ) ) {
				// Tên nhóm "kỳ thi có gói riêng" ghép vào chữ viết cho Ban QLDA ("Các kỳ thi {nhóm}…") thành "kỳ thi kỳ thi" -> bỏ chữ lặp.
				ob_start();
				cvc_paywall_qlda_section( $c + array( 'cat' => $cat, 'sector_info' => $sinfo ), $g );
				echo preg_replace( '/(kỳ thi)\s+kỳ thi/iu', '$1', (string) ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML đã thoát trong hàm
			}
		}
	}
	?>
	<?php
	if ( function_exists( 'cvc_paywall_roadmap' ) ) {
		cvc_paywall_roadmap( $sec, $c, $sinfo );
	}
	if ( function_exists( 'cvc_paywall_freetry' ) ) {
		cvc_paywall_freetry( $sec, $sinfo, $c );
	}
	?>

	<section class="gp-sec gp-benefits" id="quyen-loi">
		<div class="gp-wrap">
			<header class="gp-head">
				<p class="gp-kicker">Giá trị bạn nhận được</p>
				<h2>Không chỉ là một bộ đề.<br>Là người đồng hành ôn thi.</h2>
				<p>Công cụ thiết thực để học có định hướng và tự đánh giá mức độ sẵn sàng.</p>
			</header>
			<div class="gp-bgrid">
				<div class="gp-benefit"><span class="gp-bico" aria-hidden="true"><i class="fa-solid fa-book-bookmark"></i></span><h3>Kho câu hỏi có căn cứ</h3><p><?php echo ! empty( $stats['questions'] ) ? esc_html( $sl( $stats['questions'] ) . ' câu' ) : 'Hàng chục nghìn câu'; ?> có đáp án, giải thích và trích điều khoản văn bản.</p></div>
				<div class="gp-benefit"><span class="gp-bico" aria-hidden="true"><i class="fa-solid fa-bullseye"></i></span><h3>Đề theo đúng tin tuyển dụng</h3><p>Đề riêng và đề bám sát danh mục ôn tập chính thức của từng kỳ thi.</p></div>
				<div class="gp-benefit"><span class="gp-bico" aria-hidden="true"><i class="fa-solid fa-feather-pointed"></i></span><h3>Phòng thi viết + AI chấm</h3><p>Làm đề tự luận như thi thật, nhận điểm từng tiêu chí và gợi ý viết lại.</p></div>
				<div class="gp-benefit"><span class="gp-bico" aria-hidden="true"><i class="fa-solid fa-chart-line"></i></span><h3>Biết mình yếu ở đâu</h3><p>Sổ câu sai, chủ đề cần củng cố và “Chỉ ôn phần chênh lệch” giữa các tin.</p></div>
			</div>
		</div>
	</section>

	<?php
	if ( function_exists( 'cvc_mb_services_section' ) ) { // 24/12/2026 M2: chuyên gia đồng hành; 01/01/2027: giáo viên đủ dịch vụ, Gói chung chỉ thủ khoa
		if ( 'giao-vien' === $sec ) {
			cvc_mb_services_section();
		} elseif ( '' === $sgroup ) {
			cvc_mb_services_section( array( 'coach' ) );
		}
	}
	?>

	<?php if ( $show_plans && '' === $sgroup ) : ?>
	<section class="gp-sec" id="so-sanh">
		<div class="gp-wrap">
			<header class="gp-head">
				<p class="gp-kicker">So sánh quyền lợi</p>
				<h2>Chọn đúng gói cho kế hoạch của bạn</h2>
				<p>Cột “Miễn phí” hiển thị theo cấu hình đang áp dụng trên hệ thống.</p>
			</header>
			<div class="gp-table-wrap">
				<table class="gp-table">
					<thead><tr><th scope="col">Quyền lợi</th><th scope="col">Miễn phí</th><th scope="col">Vé kỳ thi</th><th scope="col">30 ngày</th><th scope="col" class="is-best">90 ngày</th><th scope="col">365 ngày</th></tr></thead>
					<tbody>
						<tr><th scope="row">Ôn nhanh 10 câu, Bài ôn hôm nay, đề 1 mỗi bộ đề PDF</th><td><?php echo $yes; ?></td><td><?php echo $yes; ?></td><td><?php echo $yes; ?></td><td class="is-best"><?php echo $yes; ?></td><td><?php echo $yes; ?></td></tr>
						<tr><th scope="row">Đề trắc nghiệm riêng theo tin</th><td><?php echo $free( 'exam_practice' ); ?></td><td>Tin của Vé</td><td>Mọi tin giáo viên</td><td class="is-best">Mọi tin giáo viên</td><td>Mọi tin giáo viên</td></tr>
						<tr><th scope="row">Đề bám sát danh mục ôn tập</th><td><?php echo $free( 'exam_syllabus' ); ?></td><td>Tin của Vé</td><td>Mọi tin giáo viên</td><td class="is-best">Mọi tin giáo viên</td><td>Mọi tin giáo viên</td></tr>
						<?php if ( ! empty( $feat['free_quota']['active'] ) ) : // 27/12/2026 ?>
							<tr><th scope="row">Làm thử đề có phí (tính chung mọi đề)</th><td><?php echo esc_html( (int) ( $feat['free_quota']['free'] ?? 30 ) . ' câu/ngày' ); ?></td><td>Đủ đề ở tin của Vé</td><td>Không giới hạn</td><td class="is-best">Không giới hạn</td><td>Không giới hạn</td></tr>
						<?php endif; ?>
						<?php if ( ! empty( $feat['exam_general']['active'] ) ) : ?>
							<tr><th scope="row">Bộ đề phủ chung toàn quốc</th><td><?php echo esc_html( (int) ( $feat['exam_general']['free'] ?? 2 ) . ' đề đầu mỗi bộ' ); ?></td><td>Bộ của tin</td><td>Mọi bộ</td><td class="is-best">Mọi bộ</td><td>Mọi bộ</td></tr>
						<?php endif; ?>
						<?php if ( ! empty( $feat['exam_doc']['active'] ) ) : ?>
							<tr><th scope="row">Đề luyện theo văn bản</th><td><?php echo $free( 'exam_doc' ); ?></td><td>—</td><td><?php echo $yes; ?></td><td class="is-best"><?php echo $yes; ?></td><td><?php echo $yes; ?></td></tr>
						<?php endif; ?>
						<tr><th scope="row">Phòng thi viết (đề tự luận số 1–10)</th><td><?php echo $free( 'essay_exam' ); ?></td><td>Vị trí của Vé</td><td>Mọi vị trí</td><td class="is-best">Mọi vị trí</td><td>Mọi vị trí</td></tr>
						<tr><th scope="row">AI chấm bài viết</th><td><?php echo esc_html( $grade_free . ' bài/ngày' ); ?></td><td>+<?php echo (int) $t_ai; ?> lượt</td><?php foreach ( array( 30, 90, 365 ) as $dd ) : $pa = 0; foreach ( $plans as $p ) { if ( (int) $p['days'] === $dd ) { $pa = (int) $p['ai_credits']; } } ?><td class="<?php echo 90 === $dd ? 'is-best' : ''; ?>"><?php echo $pa ? '+' . (int) $pa . ' lượt' : '—'; ?></td><?php endforeach; ?></tr>
						<tr><th scope="row">Sách ôn thi (Tủ sách) – bán riêng</th><td>Đọc thử phần đầu</td><td>Giảm 20%</td><td>Giảm 20%</td><td class="is-best">Giảm 20%</td><td>Giảm 20%</td></tr>
						<tr><th scope="row">Tải PDF đề có đáp án</th><td><?php echo $free( 'pdf_download' ); ?></td><td>Đề của Vé</td><td><?php echo $yes; ?></td><td class="is-best"><?php echo $yes; ?></td><td><?php echo $yes; ?></td></tr>
						<tr><th scope="row">Ôn thêm từ Sổ câu sai</th><td><?php echo $free( 'exam_review' ); ?></td><td>—</td><td><?php echo $yes; ?></td><td class="is-best"><?php echo $yes; ?></td><td><?php echo $yes; ?></td></tr>
						<tr><th scope="row">AI Coach hỏi đáp có căn cứ</th><td><?php echo $free( 'ai_coach' ); ?></td><td>—</td><td>40 câu/ngày</td><td class="is-best">40 câu/ngày</td><td>40 câu/ngày</td></tr>
						<tr><th scope="row">Thời hạn</th><td>Không giới hạn</td><td>Đến hết ngày thi</td><td>30 ngày</td><td class="is-best">90 ngày</td><td>365 ngày</td></tr>
						<tr><th scope="row">Thiết bị dùng cùng lúc</th><td>1</td><td>2</td><td>2</td><td class="is-best">2</td><td>2</td></tr>
					</tbody>
				</table>
			</div>
		</div>
	</section>
	<?php endif; ?>
	<section class="gp-sec gp-cta-sec">
		<div class="gp-wrap">
			<div class="gp-cta">
				<div>
					<h2>Sẵn sàng cho kỳ thi tiếp theo?</h2>
					<p>Bắt đầu bằng một kế hoạch ôn tập rõ ràng và thời hạn phù hợp với bạn.</p>
				</div>
				<a class="gp-btn is-gold" href="#<?php echo esc_attr( $anchor_buy ); ?>">Chọn gói <?php echo esc_html( (string) $sinfo['name'] ); ?> <i class="fa-solid fa-arrow-up" aria-hidden="true"></i></a>
			</div>
		</div>
	</section>

	<section class="gp-sec" id="hoi-dap">
		<div class="gp-wrap">
			<header class="gp-head">
				<p class="gp-kicker">Giải đáp</p>
				<h2>Câu hỏi thường gặp</h2>
			</header>
			<div class="gp-faq">
				<?php foreach ( function_exists( 'cvc_paywall_sector_faq' ) ? cvc_paywall_sector_faq( $sec, $sinfo ) : array() as $fq ) : ?>
					<details><summary><?php echo esc_html( wp_strip_all_tags( $fq[0] ) ); ?></summary><p><?php echo wp_kses( $fq[1], array( 'a' => array( 'href' => array() ) ) ); ?></p></details>
				<?php endforeach; ?>
				<details open><summary>Tôi có thể học thử trước khi mua không?</summary><p>Có. Ôn nhanh 10 câu, Bài ôn hôm nay, đề 1 của mỗi bộ đề PDF và email báo tin tuyển dụng luôn miễn phí.<?php if ( ! empty( $feat['free_quota']['active'] ) ) : ?> Các đề có phí cho làm thử <?php echo (int) ( $feat['free_quota']['free'] ?? 30 ); ?> câu mỗi ngày, tính chung mọi đề.<?php endif; ?> Cột “Miễn phí” trong bảng so sánh cho biết phần đang mở cho mọi người.</p></details>
				<details><summary>Vé kỳ thi khác gói ôn thi thế nào?</summary><p>Vé kỳ thi mở đúng một vị trí của một tin tuyển dụng, dùng đến hết ngày thi; giá cố định, 7 ngày cuối trước ngày thi còn rẻ hơn (Vé nước rút). Gói 30/90/365 ngày mở mọi tin thường trong thời hạn (trừ kỳ thi có gói riêng như Ban QLDA, Đất đai và các tin ghi “Vé kỳ thi này” trên trang tin), hợp với người thi nhiều kỳ, nhiều tỉnh.</p></details>
				<?php $gcf = (array) ( $cat['group'] ?? array() ); if ( (int) ( $gcf['pct'] ?? 0 ) > 0 ) : // 01/01/2027 ?>
					<details><summary>Mua cho nhóm bạn cùng ôn thế nào?</summary><p>Bấm "Mua cho nhóm" dưới gói hoặc Vé, chọn số người (từ <?php echo (int) ( $gcf['min'] ?? 2 ); ?> người): mỗi người giảm <?php echo (int) $gcf['pct']; ?>%, không cộng thêm với giảm giá hẹn giờ (lấy mức lợi hơn). Một người chuyển khoản cho cả nhóm; thanh toán xong mỗi chỗ có một mã (xem ở Tài khoản → Tài liệu đã mua), bạn nhận mã nhập ở ô "Có mã nhóm?" trên trang Gói ôn thi. Mỗi mã dùng 1 lần.</p></details>
				<?php endif; ?>
				<?php if ( (int) ( $cat['combo_pct'] ?? 0 ) > 0 ) : ?>
					<details><summary>Mua Vé kèm sách có được giảm không?</summary><p>Có. Mua Vé của một kỳ thi cùng lúc với sách viết riêng cho chính kỳ thi đó thì sách giảm <?php echo (int) $cat['combo_pct']; ?>%. Chọn sách ở khối "Combo Vé + sách" ngay dưới Vé.</p></details>
				<?php endif; ?>
				<details><summary>Đã mua Vé, sau đó muốn nâng cấp lên gói thì sao?</summary><p>Giá gói được trừ tiền Vé đã mua: trừ 100% nếu nâng cấp trong 14 ngày kể từ ngày mua Vé, sau đó trừ 50%. Số tiền được trừ hiện ngay trên thẻ gói khi bạn đăng nhập.</p></details>
				<details><summary>Thanh toán thế nào, bao lâu thì dùng được?</summary><p>Quét mã VietQR bằng app ngân hàng (số tiền và nội dung đã điền sẵn), hoặc VNPay khi cổng này đang mở. Hệ thống tự mở quyền khi tiền về, thường sau vài chục giây; không cần gửi ảnh chụp.</p></details>
				<details><summary>Lượt AI chấm bài được tính ra sao?</summary><p>Mỗi ngày bạn có <?php echo (int) $grade_free; ?> bài chấm miễn phí; từ bài tiếp theo, mỗi bài trừ 1 lượt. Lượt kèm gói hết hạn cùng gói, lượt mua thêm dùng trong 365 ngày; lượt sắp hết hạn được dùng trước.</p></details>
				<details><summary>Một tài khoản dùng trên mấy thiết bị?</summary><p>Tài khoản trả phí dùng cùng lúc trên 2 thiết bị (tài khoản miễn phí: 1). Đăng nhập thêm thiết bị mới thì thiết bị dùng lâu nhất bị đăng xuất. Xem và đăng xuất từ xa trong Tài khoản → Bảo mật &amp; thiết bị. Gói dành cho một người dùng.</p></details>
				<details><summary>Chuyển khoản thiếu hoặc ghi sai nội dung?</summary><p>Chuyển thiếu: chuyển bổ sung phần còn lại với cùng nội dung, hệ thống tự cộng dồn. Ghi sai hoặc thiếu nội dung: liên hệ <a href="mailto:info@congvienchuc.com">info@congvienchuc.com</a> kèm mã đơn và biên lai để được khớp thủ công.</p></details>
			</div>
			<?php if ( ! empty( $c['has_back'] ) ) : ?>
				<p class="gp-backrow"><a class="gp-back" href="<?php echo esc_url( $back ); ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại trang đang học</a></p>
			<?php endif; ?>
		</div>
	</section>

	</main>
	<?php
	// 26/12/2026: người đã đăng nhập bấm "Chọn gói…" -> hộp QR ngay trên trang (inc/quick-pay.php), không chuyển trang.
	if ( $token && $c['res_ok'] && $can_buy && function_exists( 'cvc_qp_render' ) ) {
		cvc_qp_render( array( 'rid' => 0, 'feature' => $feature, 'back' => $back, 'auto' => '', 'title' => 'Chọn gói ôn thi' ) );
	}
	?>
	<?php if ( ! empty( $c['explicit'] ) && function_exists( 'cvc_pw_beacon_js' ) ) : // chỉ đếm khi đến từ một tính năng bị khóa ?><script><?php echo cvc_pw_beacon_js( $feature, 'page_view' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></script><?php endif; ?>
	<?php
}
