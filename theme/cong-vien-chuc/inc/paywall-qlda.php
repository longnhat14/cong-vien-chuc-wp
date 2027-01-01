<?php
/**
 * Trang /goi-on-thi/ (31/12/2026, anh Nhật): khối "Gói ôn thi Ban QLDA" + hàm dùng chung cho nội dung gói và giảm giá hẹn giờ.
 * Dữ liệu: GET /api/packages/catalog (nội dung gói sửa trong Quản trị → Thu phí, tin Ban QLDA có giá riêng, giá sau giảm).
 * Gọi từ inc/paywall-page.php. CSS: assets/css/goi-on-thi.css (lớp .qd-*, .pk-*).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Chữ nội dung gói: thoát HTML, **đậm**, {ai} / {days}. */
function cvc_pkg_fmt( string $s, array $vars = array() ): string {
	$s = esc_html( $s );
	foreach ( $vars as $k => $v ) {
		$s = str_replace( '{' . $k . '}', esc_html( (string) $v ), $s );
	}

	return (string) preg_replace( '/\*\*(.+?)\*\*/u', '<b>$1</b>', $s );
}

/** Nội dung 1 gói từ catalog (null nếu API lỗi – nơi gọi dùng chữ cũ). */
function cvc_pkg( array $cat, string $key ): ?array {
	$c = $cat['contents'][ $key ] ?? null;

	return is_array( $c ) ? $c : null;
}

/** Dòng ưu đãi đang chạy: nhãn, mức giảm, giờ kết thúc thật (không đồng hồ giả). */
function cvc_pkg_promo_chip( ?array $p, string $cls = '' ): string {
	if ( ! $p || empty( $p['amount'] ) ) {
		return '';
	}
	$off  = 'percent' === ( $p['kind'] ?? '' ) ? '−' . (int) $p['value'] . '%' : '−' . number_format( (int) $p['amount'], 0, ',', '.' ) . ' ₫';
	$till = ! empty( $p['ends_at_vn'] ) ? ' · đến ' . (string) $p['ends_at_vn'] : '';
	$left = '';
	if ( ! empty( $p['ends_at'] ) ) {
		$sec = strtotime( (string) $p['ends_at'] ) - time();
		if ( $sec > 0 && $sec <= 3 * DAY_IN_SECONDS ) {
			$left = $sec < DAY_IN_SECONDS ? ' · còn ' . max( 1, (int) ceil( $sec / HOUR_IN_SECONDS ) ) . ' giờ' : ' · còn ' . (int) ceil( $sec / DAY_IN_SECONDS ) . ' ngày';
		}
	}

	return '<p class="pk-promo' . ( '' !== $cls ? ' ' . esc_attr( $cls ) : '' ) . '"><i class="fa-solid fa-bolt" aria-hidden="true"></i><span><b>' . esc_html( (string) $p['label'] ) . ' ' . esc_html( $off ) . '</b>' . esc_html( $till . $left ) . '</span></p>';
}

/**
 * 31/12/2026 (anh Nhật, TB 187/TB-VPĐK: "tự động tạo gói ôn giống ban quản lý đầu tư"): mỗi nhóm tin có giá riêng một khối
 * (Ban QLDA, Văn phòng đăng ký đất đai, khác – API catalog 'groups'). API cũ không có 'groups' -> chỉ khối Ban QLDA như trước.
 */
function cvc_paywall_price_groups( array $c ): void {
	$cat    = (array) ( $c['cat'] ?? array() );
	$groups = isset( $cat['groups'] ) ? (array) $cat['groups'] : array( array( 'key' => 'qlda' ) + (array) ( $cat['qlda'] ?? array() ) );
	foreach ( $groups as $g ) {
		if ( is_array( $g ) ) {
			cvc_paywall_qlda_section( $c, $g );
		}
	}
}

/** Nhóm (catalog 'groups') chứa tin $rid, null nếu không có. */
function cvc_pkg_group_of( array $cat, int $rid ): ?array {
	foreach ( (array) ( $cat['groups'] ?? array() ) as $g ) {
		foreach ( (array) ( $g['tins'] ?? array() ) as $t ) {
			if ( (int) ( $t['recruitment_id'] ?? 0 ) === $rid ) {
				return (array) $g;
			}
		}
	}

	return null;
}

/**
 * Nội dung gói (viết cho Ban QLDA) cho nhóm khác: đổi tên nhóm; nhóm chưa có đề viết vòng 2 thì bỏ dòng quyền lợi nói về vòng 2
 * (không hứa điều trang chưa có).
 */
function cvc_pkg_adapt( ?array $pc, ?array $g ): ?array {
	if ( ! $pc || ! $g || 'qlda' === (string) ( $g['key'] ?? 'qlda' ) ) {
		return $pc;
	}
	$short = (string) ( $g['short'] ?? 'Ban QLDA' );
	foreach ( $pc as $pk => $pv ) {
		$pc[ $pk ] = is_string( $pv ) ? str_replace( 'Ban QLDA', $short, $pv ) : ( is_array( $pv ) ? array_map( static fn ( $x ) => is_string( $x ) ? str_replace( 'Ban QLDA', $short, $x ) : $x, $pv ) : $pv );
	}
	if ( array_key_exists( 'round2', $g ) && empty( $g['round2'] ) && is_array( $pc['features'] ?? null ) ) {
		$pc['features'] = array_values( array_filter( $pc['features'], static fn ( $f ) => ! preg_match( '/vòng\s*2/iu', (string) $f ) ) );
	}

	return $pc;
}

/** Nhóm tin có giá riêng cho đường dẫn nhanh ở đầu trang: [[anchor, short, icon, số tin]]. */
function cvc_paywall_price_group_links( array $cat ): array {
	$groups = isset( $cat['groups'] ) ? (array) $cat['groups'] : array( array( 'key' => 'qlda' ) + (array) ( $cat['qlda'] ?? array() ) );
	$out    = array();
	foreach ( $groups as $g ) {
		$n = count( (array) ( $g['tins'] ?? array() ) );
		if ( $n > 0 ) {
			$out[] = array( (string) ( $g['anchor'] ?? 'ban-qlda' ), (string) ( $g['short'] ?? 'Ban QLDA' ), (string) ( $g['icon'] ?? 'fa-helmet-safety' ), $n );
		}
	}

	return $out;
}

/**
 * Khối gói của một nhóm tin có giá riêng (mặc định Ban QLDA). $c: ngữ cảnh trang (cat, token, feature, back, self, money, rid).
 * $q: nhóm (key, anchor, short, name, icon, tins, deep_open, others).
 */
function cvc_paywall_qlda_section( array $c, ?array $q = null ): void {
	$cat  = (array) ( $c['cat'] ?? array() );
	$q    = $q ?? ( array( 'key' => 'qlda' ) + (array) ( $cat['qlda'] ?? array() ) );
	$tins = (array) ( $q['tins'] ?? array() );
	if ( ! $tins ) {
		return;
	}
	$gk     = (string) ( $q['key'] ?? 'qlda' );
	$short  = (string) ( $q['short'] ?? 'Ban QLDA' );
	$gname  = (string) ( $q['name'] ?? 'Ban Quản lý dự án đầu tư xây dựng' );
	$anchor = (string) ( $q['anchor'] ?? 'ban-qlda' );
	$icon   = (string) ( $q['icon'] ?? 'fa-helmet-safety' );
	$sfx    = 'qlda' === $gk ? '' : '-' . sanitize_key( $gk );
	$money = $c['money'];
	$rid   = (int) ( $c['rid'] ?? 0 );
	$tiers = array();
	foreach ( array( 'ticket' => 'qlda_ticket', 'deep' => 'qlda_deep', 'deep11' => 'qlda_deep11' ) as $t => $key ) {
		$pc = cvc_pkg_adapt( cvc_pkg( $cat, $key ), $q ); // nội dung gói viết cho Ban QLDA -> đổi tên nhóm, bỏ dòng vòng 2 khi nhóm chưa có
		if ( $pc && empty( $pc['hidden'] ) ) {
			$tiers[ $t ] = $pc;
		}
	}
	if ( ! $tiers ) {
		return;
	}
	$deep_open = ! empty( $q['deep_open'] );
	// Giá từng tin cho mỗi mức: [giá đang bán, giá gốc, khuyến mãi].
	$offer = static function ( array $tin, string $t ): ?array {
		if ( 'ticket' === $t ) {
			$tk = (array) ( $tin['ticket'] ?? array() );

			return $tk ? array( (int) $tk['price'], (int) $tk['base'], 'promo' === ( $tk['discount_kind'] ?? '' ) ? (array) $tk['promo'] : null, (int) $tk['discount'] ) : null;
		}
		$dp = (array) ( $tin['deep'] ?? array() );
		$k  = 'deep' === $t ? array( 'final', 'price', 'promo' ) : array( 'final_11', 'price_11', 'promo_11' );

		return ! empty( $dp[ $k[1] ] ) ? array( (int) $dp[ $k[0] ], (int) $dp[ $k[1] ], is_array( $dp[ $k[2] ] ?? null ) ? $dp[ $k[2] ] : null, (int) $dp[ $k[1] ] - (int) $dp[ $k[0] ] ) : null;
	};
	$sum = array();
	foreach ( array_keys( $tiers ) as $t ) {
		$rows = array_values( array_filter( array_map( static fn ( $tin ) => $offer( $tin, $t ), $tins ) ) );
		if ( ! $rows ) {
			unset( $tiers[ $t ] );
			continue;
		}
		usort( $rows, static fn ( $a, $b ) => $a[0] <=> $b[0] );
		$sum[ $t ] = array( 'min' => $rows[0], 'same' => count( array_unique( array_column( $rows, 0 ) ) ) === 1 );
	}
	$ai   = (int) ( $tins[0]['ticket']['ai_credits'] ?? 30 );
	$meta = array(
		'ticket' => array( 'is-ticket', 'fa-ticket', 'Mua Vé' ),
		'deep'   => array( 'is-deep', 'fa-user-tie', 'Đăng ký' ),
		'deep11' => array( 'is-deep11', 'fa-handshake', 'Đăng ký' ),
	);
	$best = '';
	foreach ( $tiers as $t => $pc ) {
		if ( '' === $best && '' !== trim( (string) $pc['badge'] ) && ( 'ticket' === $t || $deep_open ) ) { // gói chưa mở bán không được tô
			$best = $t;
		}
	}
	// Phép tính thật theo giá gốc thấp nhất: phần chuyên gia = Gói chuyên sâu − Vé; 1-1 thêm bao nhiêu.
	$l_ticket = isset( $sum['ticket'] ) ? $sum['ticket']['min'][1] : 0;
	$l_deep   = isset( $sum['deep'] ) ? $sum['deep']['min'][1] : 0;
	$l_deep11 = isset( $sum['deep11'] ) ? $sum['deep11']['min'][1] : 0;
	$fmt      = static fn ( $n ) => number_format( (int) $n, 0, ',', '.' );
	if ( $rid ) { // tin đang xem lên đầu
		usort( $tins, static fn ( $a, $b ) => ( (int) $b['recruitment_id'] === $rid ) <=> ( (int) $a['recruitment_id'] === $rid ) );
	}
	$dmy = static fn ( $d ) => $d ? wp_date( 'd/m/Y', strtotime( (string) $d . ' 12:00:00' ) ) : '';
	?>
	<section class="qd" id="<?php echo esc_attr( $anchor ); ?>" aria-labelledby="qd-h<?php echo esc_attr( $sfx ); ?>">
		<div class="qd-bg" aria-hidden="true"><span></span><span></span></div>
		<div class="gp-wrap">
			<header class="qd-head">
				<p class="qd-kick"><i class="fa-solid <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></i> Kỳ thi <?php echo esc_html( $gname ); ?></p>
				<h2 id="qd-h<?php echo esc_attr( $sfx ); ?>">Gói ôn thi <em><?php echo esc_html( $short ); ?></em> – đúng đề ngành<?php echo $deep_open ? ', có chuyên gia đi cùng' : ', giá theo từng kỳ thi'; ?></h2>
				<p class="qd-lead">Các kỳ thi <?php echo esc_html( $short ); ?> bên dưới có bộ đề và tài liệu chuyên ngành riêng, nên tính giá riêng và <b>không nằm trong gói 30 / 90 / 365 ngày</b>. Chọn mức gói, rồi chọn kỳ thi của bạn.</p>
				<ol class="qd-steps">
					<li><b>1</b><span>Chọn mức gói</span></li>
					<li><b>2</b><span>Chọn kỳ thi</span></li>
					<li><b>3</b><span>Quét VietQR – mở ngay</span></li>
				</ol>
			</header>

			<div class="qd-tiers" role="list">
				<?php foreach ( $tiers as $t => $pc ) : $m = $meta[ $t ]; $mn = $sum[ $t ]['min']; ?>
					<article class="qd-card <?php echo esc_attr( $m[0] ); ?><?php echo $best === $t ? ' is-best' : ''; ?>" role="listitem" data-qd-card="<?php echo esc_attr( $t ); ?>">
						<?php if ( '' !== trim( (string) $pc['badge'] ) ) : ?><p class="qd-ribbon"><i class="fa-solid fa-star" aria-hidden="true"></i> <?php echo esc_html( (string) $pc['badge'] ); ?></p><?php endif; ?>
						<p class="qd-tag"><i class="fa-solid <?php echo esc_attr( $m[1] ); ?>" aria-hidden="true"></i> <?php echo esc_html( (string) $pc['tag'] ); ?></p>
						<h3><?php echo esc_html( (string) $pc['title'] ); ?></h3>
						<?php if ( '' !== trim( (string) $pc['description'] ) ) : ?><p class="qd-desc"><?php echo cvc_pkg_fmt( (string) $pc['description'], array( 'ai' => $ai ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
						<div class="qd-price">
							<?php if ( empty( $sum[ $t ]['same'] ) ) : ?><small>từ</small><?php endif; ?>
							<?php if ( $mn[0] < $mn[1] ) : ?><s><?php echo esc_html( $fmt( $mn[1] ) ); ?> ₫</s><?php endif; ?>
							<strong><?php echo esc_html( $fmt( $mn[0] ) ); ?></strong><span>₫</span>
						</div>
						<?php echo cvc_pkg_promo_chip( $mn[2] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php if ( 'deep' === $t && $l_deep > $l_ticket && $l_ticket > 0 ) : ?>
							<p class="qd-math"><i class="fa-solid fa-equals" aria-hidden="true"></i> Vé <?php echo esc_html( $fmt( $l_ticket ) ); ?> ₫ + phần chuyên gia <?php echo esc_html( $fmt( $l_deep - $l_ticket ) ); ?> ₫</p>
						<?php elseif ( 'deep11' === $t && $l_deep11 > $l_deep && $l_deep > 0 ) : ?>
							<p class="qd-math"><i class="fa-solid fa-plus" aria-hidden="true"></i> <?php echo esc_html( $fmt( $l_deep11 - $l_deep ) ); ?> ₫ so với Gói chuyên sâu</p>
						<?php elseif ( 'ticket' === $t ) : ?>
							<p class="qd-math"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Một lần mua, dùng đến hết ngày thi</p>
						<?php endif; ?>
						<ul class="qd-feat">
							<?php foreach ( (array) $pc['features'] as $f ) : ?><li><?php echo cvc_pkg_fmt( (string) $f, array( 'ai' => $ai ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?>
						</ul>
						<?php if ( 'ticket' !== $t && ! $deep_open ) : // 01/01/2027 (anh Nhật): "Sắp mở" -> "Đăng ký chờ" (không thu tiền) ?>
							<p class="qd-soon"><i class="fa-regular fa-bell" aria-hidden="true"></i> Đang tuyển chuyên gia · đăng ký chờ, chưa thu tiền</p>
							<a class="qd-cta is-wait" href="#qd-tin<?php echo esc_attr( $sfx ); ?>" data-qd-pick="<?php echo esc_attr( $t ); ?>">Đăng ký chờ <span>· chọn kỳ thi</span></a>
						<?php else : ?>
							<a class="qd-cta" href="#qd-tin<?php echo esc_attr( $sfx ); ?>" data-qd-pick="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( '' !== trim( (string) $pc['cta'] ) ? (string) $pc['cta'] : $m[2] ); ?> <span>· chọn kỳ thi</span></a>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="qd-tins" id="qd-tin<?php echo esc_attr( $sfx ); ?>" data-qd-pick-cur="<?php echo esc_attr( $best ); ?>">
				<div class="qd-tins-h">
					<h3>Chọn kỳ thi <?php echo esc_html( $short ); ?> của bạn</h3>
					<p><?php echo esc_html( count( $tins ) . ' kỳ thi đang bán · giá đúng theo từng tin' ); ?></p>
				</div>
				<?php foreach ( $tins as $tin ) : ?>
					<?php
					$tk   = (array) ( $tin['ticket'] ?? array() );
					$cur  = $rid && (int) $tin['recruitment_id'] === $rid;
					$bits = array_filter(
						array(
							(string) ( $tin['province'] ?? '' ),
							! empty( $tin['deadline'] ) ? 'Hạn nộp ' . $dmy( $tin['deadline'] ) : '',
							! empty( $tk['exam_date'] ) ? 'Thi ' . $dmy( $tk['exam_date'] ) . ( null !== ( $tk['days_left'] ?? null ) ? ' · còn ' . (int) $tk['days_left'] . ' ngày' : '' ) : 'Chưa có lịch thi chính thức',
						)
					);
					?>
					<article class="qd-tin<?php echo $cur ? ' is-cur' : ''; ?>">
						<div class="qd-tin-i">
							<span class="qd-pin" aria-hidden="true"><i class="fa-solid fa-building-columns"></i></span>
							<div>
								<?php if ( $cur ) : ?><p class="qd-here">Kỳ thi bạn đang xem</p><?php endif; ?>
								<h4><a href="<?php echo esc_url( home_url( '/tuyen-dung/' . (string) $tin['slug'] . '/' ) ); ?>"><?php echo esc_html( (string) $tin['unit'] ); ?></a></h4>
								<p class="qd-meta"><?php echo esc_html( implode( ' · ', $bits ) ); ?></p>
							</div>
						</div>
						<div class="qd-opts">
							<?php foreach ( $tiers as $t => $pc ) : ?>
								<?php
								$o = $offer( $tin, $t );
								if ( null === $o && ! ( 'ticket' === $t && ! empty( $tin['positions'] ) ) ) {
									continue;
								}
								?>
								<div class="qd-opt" data-qd-opt="<?php echo esc_attr( $t ); ?>">
									<span class="qd-opt-l"><?php echo esc_html( (string) $pc['title'] ); ?></span>
									<?php if ( $o ) : ?>
										<span class="qd-opt-p"><?php if ( $o[3] > 0 ) : ?><s><?php echo esc_html( $money( $o[1] ) ); ?></s><?php endif; ?><b><?php echo esc_html( $money( $o[0] ) ); ?></b></span>
									<?php endif; ?>
									<?php if ( 'ticket' === $t ) : ?>
										<?php if ( ! empty( $tk['owned'] ) ) : ?>
											<span class="qd-own"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Bạn đã có Vé</span>
										<?php elseif ( $tk ) : ?>
											<?php cvc_paywall_buy_form( 'exam_ticket', (int) $tk['ticket_id'], (string) $c['feature'], (string) $c['back'], $c['token'], (string) $c['self'], '' !== trim( (string) $pc['cta'] ) ? (string) $pc['cta'] : 'Mua Vé', $best === $t ); ?>
										<?php else : // tin bán Vé theo vị trí ?>
											<span class="qd-pos"><?php foreach ( (array) $tin['positions'] as $ps ) : ?><a href="<?php echo esc_url( add_query_arg( array( 'nguon' => 'essay_exam', 'rid' => (int) $tin['recruitment_id'], 'vt' => (string) $ps['code'] ), home_url( '/goi-on-thi/' ) ) . '#goi' ); ?>"><?php echo esc_html( (string) $ps['label'] ); ?></a><?php endforeach; ?></span>
										<?php endif; ?>
									<?php elseif ( ! empty( $tin['deep']['open'] ) ) : ?>
										<?php cvc_paywall_buy_form( 'deep' === $t ? 'deep_pack' : 'deep_pack_11', (int) $tin['recruitment_id'], (string) $c['feature'], (string) $c['back'], $c['token'], (string) $c['self'], '' !== trim( (string) $pc['cta'] ) ? (string) $pc['cta'] : 'Đăng ký', $best === $t ); ?>
									<?php elseif ( function_exists( 'cvc_pkg_waitlist_form' ) ) : ?>
										<?php cvc_pkg_waitlist_form( (int) $tin['recruitment_id'], $t, $c, false ); ?>
									<?php else : ?>
										<span class="qd-own is-soon">Sắp mở</span>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
						<?php if ( $tk && ! empty( $tk['ticket_id'] ) && function_exists( 'cvc_pkg_group_form' ) ) : // 01/01/2027: mua nhóm Vé của tin ?>
							<?php cvc_pkg_group_form( 'ticket', (int) $tk['ticket_id'], (int) ( $tk['base'] ?? 0 ), $c, empty( $tk['owned'] ), true ); ?>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>

			<?php $others = (array) ( $q['others'] ?? array() ); $osec = (string) ( $q['sector'] ?? '' ); // 01/01/2027: mọi nhóm, tin cùng ngành dùng bảng giá chung ?>
			<?php if ( $others ) : ?>
				<div class="qd-others">
					<p><b>Thi <?php echo esc_html( $short ); ?> ở nơi khác?</b> Các tin dưới đây dùng bảng giá chung: mở bằng Vé kỳ thi thường hoặc gói 30 / 90 / 365 ngày. Bấm tên tin để xem giá của tin đó.</p>
					<ul>
						<?php foreach ( $others as $ot ) : ?>
							<li><a href="<?php echo esc_url( '' !== $osec && function_exists( 'cvc_pkg_sector_url' ) ? cvc_pkg_sector_url( $osec, array( 'rid' => (int) $ot['recruitment_id'] ) ) . '#goi' : home_url( '/tuyen-dung/' . (string) $ot['slug'] . '/' ) ); ?>"><?php echo esc_html( trim( (string) preg_replace( '/^(Tuyển dụng|Thông báo tuyển dụng)\s+(viên chức\s+)?/iu', '', (string) $ot['title'] ) ) ); ?></a><?php if ( ! empty( $ot['deadline'] ) ) : ?><small> · hạn <?php echo esc_html( $dmy( $ot['deadline'] ) ); ?></small><?php endif; ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php
			$notes = array();
			foreach ( ( 'qlda' === $gk || $deep_open ) ? $tiers : array() as $pc ) { // ghi chú nói về xếp chuyên gia: nhóm chưa mở gói chuyên gia thì không in
				if ( '' !== trim( (string) $pc['note'] ) && ! in_array( trim( (string) $pc['note'] ), $notes, true ) ) {
					$notes[] = trim( (string) $pc['note'] );
				}
			}
			?>
			<?php foreach ( $notes as $n ) : ?><p class="qd-note"><?php echo cvc_pkg_fmt( $n, array( 'ai' => $ai ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endforeach; ?>
		</div>
		<script>
		(function () {
			var sec = document.getElementById(<?php echo wp_json_encode( $anchor ); ?>); var box = document.getElementById(<?php echo wp_json_encode( 'qd-tin' . $sfx ); ?>); if (!sec || !box) { return; }
			function pick(t) {
				box.setAttribute('data-qd-pick-cur', t);
				sec.querySelectorAll('[data-qd-card]').forEach(function (c) { c.classList.toggle('is-on', c.getAttribute('data-qd-card') === t); });
			}
			sec.querySelectorAll('[data-qd-pick]').forEach(function (a) {
				a.addEventListener('click', function (e) {
					e.preventDefault(); pick(a.getAttribute('data-qd-pick'));
					box.scrollIntoView({ behavior: 'smooth', block: 'start' });
				});
			});
		})();
		</script>
	</section>
	<?php
}
