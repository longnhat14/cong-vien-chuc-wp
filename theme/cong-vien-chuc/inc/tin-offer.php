<?php
/**
 * Khối "Gói ôn thi kỳ này" trên trang tin tuyển dụng (01/01/2027, anh Nhật duyệt phương án A + 8 ý tưởng).
 * - Mọi tin có đề ôn (đề riêng, đề bám danh mục, thi thử 2 phần, đề viết, sách) – mọi ngành, tin mới tự có.
 * - Giá / ngành lấy từ API GET /api/recruitments/{id}/study-offer (cùng nguồn trang Gói ôn thi) -> không thể hiện nhầm ngành.
 * - Chỗ hiện: đầu tab Ôn thi (đầy đủ), dòng giá ở đầu trang, thanh dính trên điện thoại (ẩn 3 ngày khi bấm ×).
 * - Bấm mua: hộp mã QR ngay trên trang (quick-pay), nguồn đơn tin_hero / tin_tab / tin_sticky.
 * - Tin chưa có đề: ô "Báo tôi khi có đề". Bật/tắt, chỗ hiện: Quản trị → Thu phí → Khối gói trên trang tin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_TIN_SOURCES = array( 'tin_hero', 'tin_tab', 'tin_sticky' );

/** Nguồn đơn hợp lệ (tính năng thu phí hoặc chỗ bấm của khối gói trên trang tin). */
function cvc_order_source_ok( string $s ): bool {
	return ( defined( 'CVC_PAYWALL_FEATURES' ) && in_array( $s, CVC_PAYWALL_FEATURES, true ) ) || in_array( $s, CVC_TIN_SOURCES, true );
}

/** Dữ liệu khối (1 lần gọi API / trang). */
function cvc_tin_offer_data( int $rid ): ?array {
	static $memo = array();
	if ( $rid <= 0 ) {
		return null;
	}
	if ( array_key_exists( $rid, $memo ) ) {
		return $memo[ $rid ];
	}
	$vt  = preg_replace( '/[^A-Za-z0-9._-]/', '', substr( (string) wp_unslash( $_GET['vt'] ?? '' ), 0, 40 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/recruitments/' . $rid . '/study-offer', array_filter( array( 'vt' => '' !== $vt ? $vt : null ) ), cvc_auth_token() );
	$d   = ! empty( $res['ok'] ) && is_array( $res['data']['data'] ?? null ) ? (array) $res['data']['data'] : null;

	return $memo[ $rid ] = $d;
}

function cvc_to_money( $n ): string {
	return number_format( (float) $n, 0, ',', '.' ) . ' ₫';
}

/** URL trang tin hiện tại (không tham số lạ) + neo khối. */
function cvc_to_self( string $anchor = 'goi-ky-nay' ): string {
	$u = remove_query_arg( array( 'ma-nhom', 'cvc_notice' ), home_url( add_query_arg( array() ) ) );

	return strtok( $u, '#' ) . ( '' !== $anchor ? '#' . $anchor : '' );
}

/** Còn mua được Vé ở tin này không (có Vé, chưa mua, kỳ thi chưa qua). */
function cvc_to_buyable( array $d ): bool {
	$t = (array) ( $d['ticket'] ?? array() );
	$v = (array) ( $d['viewer'] ?? array() );

	return ! empty( $t['ticket_id'] ) && empty( $t['ended'] ) && empty( $t['owned'] ) && empty( $v['owned'] );
}

/** Dòng giá gọn ở đầu trang (thẻ hero). */
function cvc_tin_offer_hero( int $rid ): void {
	$d = cvc_tin_offer_data( $rid );
	if ( ! $d || ! empty( $d['off'] ) || empty( $d['has_tests'] ) || empty( $d['places']['hero'] ) ) {
		return;
	}
	$v = (array) ( $d['viewer'] ?? array() );
	if ( ! empty( $v['owned'] ) ) {
		echo '<a class="rd-btn is-white is-lg to-hero" href="#goi-ky-nay" data-to-click="hero"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Bạn đã có ' . esc_html( 'ticket' === ( $v['by'] ?? '' ) ? 'Vé kỳ thi này' : 'gói ôn thi' ) . '</a>';
		return;
	}
	$t = (array) ( $d['ticket'] ?? array() );
	if ( cvc_to_buyable( $d ) ) {
		$label = 'Vé kỳ thi này · ' . cvc_to_money( $t['price'] ?? 0 );
	} elseif ( ! empty( $d['needs_position'] ) ) {
		$label = 'Vé kỳ thi theo vị trí của bạn';
	} else {
		return;
	}
	echo '<a class="rd-btn is-gold is-lg to-hero" href="#goi-ky-nay" data-to-click="hero"><i class="fa-solid fa-ticket" aria-hidden="true"></i> ' . esc_html( $label ) . '</a>';
}

/**
 * Khối đầy đủ ở đầu tab Ôn thi.
 *
 * @param array $c ngữ cảnh trang tin (personal: nhóm đề riêng, để chọn vị trí / sách).
 */
function cvc_tin_offer_block( int $rid, array $c = array() ): void {
	$d = cvc_tin_offer_data( $rid );
	if ( ! $d || ! empty( $d['off'] ) || empty( $d['places']['tab'] ) ) {
		return;
	}
	$sec   = (array) ( $d['sector'] ?? array() );
	$col   = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) ( $sec['color'] ?? '' ) ) ? (string) $sec['color'] : '#1e3a8a';
	$token = cvc_auth_token();
	$self  = cvc_to_self();
	$unit  = (string) ( $d['unit'] ?? '' );

	if ( empty( $d['has_tests'] ) ) {
		$w = $d['waitlist'] ?? null;
		if ( ! is_array( $w ) || empty( $d['is_open'] ) ) {
			return;
		}
		?>
		<section class="rd-card to-box is-wait" id="goi-ky-nay" style="--sec:<?php echo esc_attr( $col ); ?>" aria-labelledby="to-h">
			<p class="to-tag"><i class="fa-solid fa-bell" aria-hidden="true"></i> Đề ôn của kỳ thi này</p>
			<h3 id="to-h">Chưa có đề riêng cho kỳ thi <?php echo esc_html( $unit ); ?></h3>
			<p class="to-muted">Công Viên Chức dựng đề theo thông báo và danh mục ôn tập của từng kỳ. Bấm để được báo ngay khi đề của kỳ này lên trang.<?php echo (int) ( $w['count'] ?? 0 ) >= 3 ? esc_html( ' ' . (int) $w['count'] . ' người đang chờ.' ) : ''; ?></p>
			<?php if ( ! empty( $w['joined'] ) ) : ?>
				<p class="to-ok"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Bạn đã đăng ký. Có đề là chuông thông báo báo bạn.</p>
			<?php elseif ( ! $token ) : ?>
				<a class="to-btn" rel="nofollow" href="<?php echo esc_url( cvc_login_url( $self ) ); ?>">Đăng nhập để được báo khi có đề</a>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'cvc_to_notify' ); ?>
					<input type="hidden" name="action" value="cvc_to_notify">
					<input type="hidden" name="rid" value="<?php echo (int) $rid; ?>">
					<input type="hidden" name="back" value="<?php echo esc_attr( $self ); ?>">
					<button type="submit" class="to-btn"><i class="fa-solid fa-bell" aria-hidden="true"></i> Báo tôi khi có đề</button>
				</form>
			<?php endif; ?>
			<p class="to-muted to-small">Miễn phí. Trong lúc chờ, bạn ôn được đề kiến thức chung ở bên dưới.</p>
		</section>
		<?php
		return;
	}

	$n  = (array) ( $d['counts'] ?? array() );
	$t  = (array) ( $d['ticket'] ?? array() );
	$v  = is_array( $d['viewer'] ?? null ) ? (array) $d['viewer'] : array();
	$ps = (array) ( $d['positions'] ?? array() );
	// 02/01/2027: nhóm tin Ban QLDA / đất đai – sách theo nghề dùng chung (sổ tay + cẩm nang) nằm trong Vé của tin.
	$to_tsd = function_exists( 'cvc_ts_books' ) ? cvc_ts_books( $rid ) : array();
	$to_ng  = count( array_filter( array_merge( (array) ( $to_tsd['books'] ?? array() ), (array) ( $to_tsd['guides'] ?? array() ) ), static fn ( $b ) => 'chung' === ( $b['edition'] ?? '' ) ) );
	$items = array_filter(
		array(
			(int) ( $n['rp'] ?? 0 ) > 0 ? array( 'fa-pen-to-square', (int) $n['rp'] . ' đề vòng 1 riêng theo tin' ) : null,
			(int) ( $n['rs'] ?? 0 ) > 0 ? array( 'fa-list-check', (int) $n['rs'] . ' đề Phần I bám danh mục ôn tập' ) : null,
			(int) ( $n['full'] ?? 0 ) > 0 ? array( 'fa-stopwatch', (int) $n['full'] . ' đề thi thử 2 phần như thi thật' ) : null,
			(int) ( $n['part2'] ?? 0 ) > 0 ? array( 'fa-language', (int) $n['part2'] . ' đề Phần II ngoại ngữ' ) : null,
			(int) ( $n['v2'] ?? 0 ) > 0 ? array( 'fa-list-ol', (int) $n['v2'] . ' đề trắc nghiệm vòng 2' ) : null,
			(int) ( $n['essay'] ?? 0 ) > 0 ? array( 'fa-file-pen', (int) $n['essay'] . ' đề viết vòng 2' ) : null,
			(int) ( $n['books'] ?? 0 ) > 0 ? array( 'fa-book', (int) $n['books'] . ' sách viết riêng cho kỳ thi' ) : null,
			$to_ng ? array( 'fa-bookmark', 'Sổ tay ngành + cẩm nang của vị trí bạn thi (' . $to_ng . ' cuốn ấn bản chung 2027)' ) : null, // 02/01/2027: anh Nhật "gộp Vé và sổ tay"
			! empty( $t['ai_credits'] ) ? array( 'fa-robot', (int) $t['ai_credits'] . ' lượt AI chấm bài viết' ) : null,
		)
	);
	$days = isset( $t['days_left'] ) && null !== $t['days_left'] ? array( (int) $t['days_left'], 'tới ngày thi' ) : ( isset( $d['deadline_days'] ) && null !== $d['deadline_days'] ? array( (int) $d['deadline_days'], 'tới hạn nộp hồ sơ' ) : null );
	$tag  = '' !== (string) ( $sec['tagline'] ?? '' ) ? (string) $sec['tagline'] : '';
	$more = function_exists( 'cvc_pkg_sector_url' ) ? cvc_pkg_sector_url( (string) ( $sec['key'] ?? 'chung' ), array( 'rid' => $rid ) ) . '#goi' : home_url( '/goi-on-thi/' );
	?>
	<section class="rd-card to-box" id="goi-ky-nay" style="--sec:<?php echo esc_attr( $col ); ?>" aria-labelledby="to-h" data-to-view="tab" data-rid="<?php echo (int) $rid; ?>">
		<div class="to-head">
			<p class="to-tag"><i class="fa-solid <?php echo esc_attr( (string) ( $sec['icon'] ?? '' ) ?: 'fa-layer-group' ); ?>" aria-hidden="true"></i> Gói ôn thi kỳ này<?php echo '' !== (string) ( $sec['name'] ?? '' ) ? ' · ' . esc_html( (string) $sec['name'] ) : ''; ?></p>
			<div class="to-chips">
				<?php if ( $days ) : ?><span class="to-chip"><i class="fa-regular fa-clock" aria-hidden="true"></i> Còn <?php echo (int) $days[0]; ?> ngày <?php echo esc_html( $days[1] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $d['learners_30d'] ) ) : ?><span class="to-chip"><i class="fa-solid fa-users" aria-hidden="true"></i> <?php echo (int) $d['learners_30d']; ?> người đang ôn kỳ này</span><?php endif; ?>
			</div>
		</div>
		<h3 id="to-h">Ôn đúng kỳ thi <?php echo esc_html( $unit ); ?></h3>
		<?php if ( '' !== $tag ) : ?><p class="to-muted"><?php echo esc_html( $tag ); ?></p><?php endif; ?>
		<ul class="to-items">
			<?php foreach ( $items as $it ) : ?><li><i class="fa-solid <?php echo esc_attr( $it[0] ); ?>" aria-hidden="true"></i> <?php echo esc_html( $it[1] ); ?></li><?php endforeach; ?>
		</ul>

		<?php if ( ! empty( $v['owned'] ) ) : // Sau khi mua: "Lộ trình của bạn". ?>
			<div class="to-own">
				<p class="to-ok"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Bạn đã có <?php echo esc_html( 'ticket' === ( $v['by'] ?? '' ) ? 'Vé kỳ thi này' : 'gói ôn thi' ); ?><?php echo ! empty( $v['until'] ) ? esc_html( ' đến ' . wp_date( 'd/m/Y', strtotime( (string) $v['until'] ) ) ) : ''; ?>.</p>
				<?php $tot = max( 1, (int) ( $v['total'] ?? 0 ) ); $pct = min( 100, (int) round( 100 * (int) ( $v['done'] ?? 0 ) / $tot ) ); ?>
				<p class="to-prog-l">Lộ trình của bạn: đã làm <b><?php echo (int) ( $v['done'] ?? 0 ); ?>/<?php echo (int) ( $v['total'] ?? 0 ); ?></b> đề của kỳ này</p>
				<span class="to-prog" aria-hidden="true"><i style="width:<?php echo (int) $pct; ?>%"></i></span>
				<?php if ( ! empty( $v['next'] ) && function_exists( 'cvc_exam_url' ) ) : ?>
					<a class="to-btn" href="<?php echo esc_url( cvc_exam_url( (string) $v['next']['slug'] ) ); ?>"><i class="fa-solid fa-play" aria-hidden="true"></i> Làm đề tiếp theo</a>
					<p class="to-muted to-small"><?php echo esc_html( (string) $v['next']['title'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<?php if ( ! empty( $v['pending'] ) && function_exists( 'cvc_payment_url' ) ) : ?>
				<p class="to-note"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i> Đơn Vé <?php echo esc_html( cvc_to_money( $v['pending']['amount'] ?? 0 ) ); ?> của bạn đang chờ chuyển khoản. <a href="<?php echo esc_url( cvc_payment_url( (string) $v['pending']['code'] ) ); ?>">Mở lại mã QR</a></p>
			<?php endif; ?>
			<?php if ( ! empty( $v['trial'] ) ) : ?>
				<p class="to-trial"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Lần làm thử gần nhất bạn đúng <b><?php echo (int) $v['trial']['correct']; ?>/<?php echo (int) $v['trial']['answered']; ?></b> câu · còn <b><?php echo (int) ( $v['left'] ?? 0 ); ?></b> đề của kỳ này chờ bạn.</p>
			<?php endif; ?>

			<?php if ( ! empty( $d['needs_position'] ) && $ps ) : // Vé bán theo vị trí (tin có đề viết từng vị trí). ?>
				<div class="to-pos">
					<p class="to-pos-l">Bạn thi vị trí nào? Chọn để xem Vé đúng vị trí</p>
					<div class="to-pos-list">
						<?php foreach ( array_slice( $ps, 0, 12 ) as $p ) : ?>
							<a class="to-pos-a" rel="nofollow" href="<?php echo esc_url( add_query_arg( 'vt', (string) $p['code'], strtok( cvc_to_self( '' ), '#' ) ) . '#goi-ky-nay' ); ?>"><?php echo esc_html( (string) $p['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				</div>
			<?php elseif ( cvc_to_buyable( $d ) ) : ?>
				<?php cvc_tin_offer_position_picker( $rid, $c, $d ); ?>
				<div class="to-buy">
					<div class="to-price">
						<small><?php echo esc_html( ! empty( $t['target_code'] ) ? 'Vé kỳ thi – vị trí bạn chọn' : 'Vé kỳ thi này' ); ?><?php echo 'custom' !== ( $t['tier'] ?? '' ) && '' !== (string) ( $t['tier_label'] ?? '' ) ? ' · ' . esc_html( (string) $t['tier_label'] ) : ''; ?></small>
						<b><?php echo esc_html( cvc_to_money( $t['price'] ?? 0 ) ); ?></b>
						<?php if ( (int) ( $t['discount'] ?? 0 ) > 0 ) : ?><small class="to-save">Đã giảm <?php echo esc_html( cvc_to_money( $t['discount'] ) ); ?><?php echo 'second' === ( $t['discount_kind'] ?? '' ) ? ' (Vé thứ 2)' : ''; ?></small><?php endif; ?>
						<small>Mở mọi đề và sách của kỳ này, dùng đến hết ngày thi</small>
					</div>
					<?php if ( $token && ! empty( $d['payment_ready'] ) ) : ?>
						<button type="button" class="to-btn is-main" data-qp-open data-qp-src="tin_tab" data-to-click="tab"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Mua Vé kỳ thi này</button>
					<?php else : ?>
						<a class="to-btn is-main" rel="nofollow" href="<?php echo esc_url( cvc_login_url( $self ) ); ?>" data-to-click="tab"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Đăng nhập để mua Vé</a>
					<?php endif; ?>
				</div>
				<p class="to-muted to-small">Chưa mua vẫn làm thử được phần đầu mỗi đề, có chấm điểm và đáp án.
					<?php if ( ! empty( $d['pass_excluded'] ) ) : ?>Gói 30 / 90 / 365 ngày không áp dụng cho kỳ thi này.<?php elseif ( ! empty( $d['pass'] ) ) : ?>Thi nhiều kỳ? <?php echo esc_html( (string) $d['pass']['label'] . ' ' . cvc_to_money( $d['pass']['price'] ) ); ?> mở mọi tin thường.<?php endif; ?>
				</p>
				<?php if ( is_array( $t['deep'] ?? null ) && ! empty( $t['deep']['price'] ) ) : ?>
					<p class="to-muted to-small"><i class="fa-solid fa-user-tie" aria-hidden="true"></i> Cần chuyên gia trong nghề chấm bài, phỏng vấn thử? Gói chuyên sâu <?php echo esc_html( cvc_to_money( $t['deep']['final'] ?? $t['deep']['price'] ) ); ?><?php echo empty( $t['deep']['open'] ) ? ' (đăng ký chờ, chưa thu tiền)' : ''; ?> · <a href="<?php echo esc_url( $more ); ?>">xem chi tiết</a></p>
				<?php endif; ?>
				<?php
				$cc = array( 'cat' => $d, 'token' => $token, 'self' => $self, 'feature' => 'tin_tab' );
				if ( function_exists( 'cvc_pkg_group_form' ) ) {
					echo '<div class="to-extra">';
					cvc_pkg_group_form( 'ticket', (int) $t['ticket_id'], (int) ( $t['base'] ?? 0 ), $cc, true, true );
					echo '<p class="to-share"><button type="button" data-to-share="' . esc_attr( strtok( $self, '#' ) ) . '"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i> Rủ bạn cùng phòng thi</button> <span class="to-muted to-small">gửi trang này, mua chung từ 2 người mỗi người giảm ' . (int) ( $d['group']['pct'] ?? 0 ) . '%</span></p>';
					echo '</div>';
				}
				if ( ! empty( $d['books'] ) && function_exists( 'cvc_pkg_combo_box' ) ) {
					echo '<details class="to-combo"><summary><i class="fa-solid fa-book" aria-hidden="true"></i> Mua Vé kèm sách của vị trí · sách giảm ' . (int) ( $d['combo_pct'] ?? 0 ) . '%</summary>';
					cvc_pkg_combo_box( $t, $cc );
					echo '</details>';
				}
				?>
			<?php endif; ?>
		<?php endif; ?>
		<p class="to-foot"><a href="<?php echo esc_url( $more ); ?>" data-to-click="tab">Xem mọi lựa chọn của gói <?php echo esc_html( (string) ( $sec['name'] ?? '' ) ); ?> →</a></p>
	</section>
	<?php
	cvc_tin_offer_assets( $rid, $d );
}

/**
 * Ô "Bạn thi vị trí nào?" cho tin nhiều nhóm vị trí (không bán Vé theo vị trí): hiện số đề của nhóm và chọn sẵn sách của nhóm trong combo.
 */
function cvc_tin_offer_position_picker( int $rid, array $c, array $d ): void {
	$groups = array_values( array_filter( (array) ( $c['personal'] ?? array() ), static fn ( $g ) => is_array( $g ) && '' !== (string) ( $g['label'] ?? '' ) ) );
	if ( count( $groups ) < 2 ) {
		return;
	}
	$books = function_exists( 'cvc_ts_books' ) ? (array) ( cvc_ts_books( $rid )['books'] ?? array() ) : array();
	?>
	<div class="to-pos" data-to-pick>
		<label class="to-pos-l" for="to-pos-s">Bạn thi vị trí nào?</label>
		<select id="to-pos-s">
			<option value="">Chọn nhóm vị trí của bạn</option>
			<?php foreach ( $groups as $g ) : ?>
				<?php
				$hay = (string) $g['label'] . ' ' . implode( ' ', (array) ( $g['positions'] ?? array() ) );
				$bk  = ( $books && function_exists( 'cvc_ts_book_for' ) ) ? ( cvc_ts_book_for( $books, $hay, '', 2 ) ?? null ) : null;
				?>
				<option value="<?php echo esc_attr( (string) ( $bk['id'] ?? '' ) ); ?>" data-n="<?php echo (int) count( (array) ( $g['exams'] ?? array() ) ); ?>" data-book="<?php echo esc_attr( (string) ( $bk['title'] ?? '' ) ); ?>"><?php echo esc_html( (string) $g['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="to-muted to-small" data-to-pick-out hidden></p>
	</div>
	<?php
}

/** Thanh dính trên điện thoại (sau khi cuộn qua đầu trang) – in ở chân trang. */
function cvc_tin_offer_sticky( int $rid ): void {
	$d = cvc_tin_offer_data( $rid );
	if ( ! $d || ! empty( $d['off'] ) || empty( $d['has_tests'] ) || empty( $d['places']['sticky'] ) || ! cvc_to_buyable( $d ) ) {
		return;
	}
	$t     = (array) $d['ticket'];
	$token = cvc_auth_token();
	?>
	<div class="to-sticky" data-to-sticky hidden>
		<span class="to-sticky-t"><b><?php echo esc_html( cvc_to_money( $t['price'] ?? 0 ) ); ?></b><small>Vé kỳ thi này · đủ đề và sách</small></span>
		<?php if ( $token && ! empty( $d['payment_ready'] ) ) : ?>
			<button type="button" class="to-btn is-main" data-qp-open data-qp-src="tin_sticky" data-to-click="sticky">Mua Vé</button>
		<?php else : ?>
			<a class="to-btn is-main" rel="nofollow" href="<?php echo esc_url( cvc_login_url( cvc_to_self() ) ); ?>" data-to-click="sticky">Đăng nhập để mua</a>
		<?php endif; ?>
		<button type="button" class="to-sticky-x" data-to-sticky-x aria-label="Ẩn thanh này">×</button>
	</div>
	<?php
}

/** Hộp QR (đăng nhập), CSS, JS đếm xem / bấm – in 1 lần. */
function cvc_tin_offer_assets( int $rid, array $d ): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$vt   = (string) ( $d['vt'] ?? '' );
	if ( cvc_auth_token() && cvc_to_buyable( $d ) && function_exists( 'cvc_qp_render' ) ) {
		add_action(
			'wp_footer',
			static function () use ( $rid, $vt, $d ): void {
				cvc_qp_render(
					array(
						'rid'     => $rid,
						'vt'      => $vt,
						'feature' => 'tin_tab',
						'back'    => cvc_to_self(),
						'kick'    => 'Gói ôn thi kỳ này',
						'title'   => 'Ôn đúng kỳ thi ' . (string) ( $d['unit'] ?? '' ),
						'sub'     => 'Chọn gói → quét QR là mở khóa ngay khi tiền về.',
					)
				);
			},
			5
		);
	}
	add_action( 'wp_footer', static fn () => cvc_tin_offer_sticky( $rid ), 6 );
	$ajax = admin_url( 'admin-ajax.php' );
	?>
	<style>
	.to-box{--sec:#1e3a8a;border:2px solid var(--sec);border-radius:18px;padding:18px 20px;margin:0 0 18px;background:linear-gradient(160deg,color-mix(in srgb,var(--sec) 7%,#fff),#fff 60%)}
	.to-box h3{margin:4px 0 6px;font-size:clamp(18px,2.4vw,22px);line-height:1.3}
	.to-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px}
	.to-tag{margin:0;font-size:12.5px;font-weight:bold;letter-spacing:.06em;text-transform:uppercase;color:var(--sec)}
	.to-chips{display:flex;flex-wrap:wrap;gap:6px}
	.to-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:99px;font-size:13px;font-weight:bold;background:#fff;border:1px solid color-mix(in srgb,var(--sec) 35%,#fff);color:#243746}
	.to-items{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:6px 14px;margin:8px 0 14px;padding:0;list-style:none;font-size:14.5px}
	.to-items i{width:18px;color:var(--sec)}
	.to-buy{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid #e2e8ec}
	.to-price{display:grid;gap:1px}.to-price b{font-size:26px;line-height:1.2;color:#0b2238}.to-price small{font-size:13px;color:#5a6c79}.to-price .to-save{color:#0e645d;font-weight:bold}
	.to-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:46px;padding:10px 18px;border-radius:12px;border:0;font:inherit;font-weight:bold;font-size:15.5px;text-decoration:none;cursor:pointer;color:#fff;background:var(--sec)}
	.to-btn.is-main{background:#d7192d}.to-btn:hover{filter:brightness(1.06)}
	.to-muted{color:#5a6c79}.to-small{font-size:13.5px;margin:8px 0 0}
	.to-ok{margin:6px 0;font-weight:bold;color:#0e645d}.to-note,.to-trial{margin:0 0 10px;padding:9px 12px;border-radius:10px;font-size:14px;background:#fff7e6;color:#6b4a0a}.to-trial{background:#eef6ff;color:#173f6b}
	.to-prog-l{margin:6px 0 4px;font-size:14.5px}.to-prog{display:block;height:8px;border-radius:99px;background:#e6ecef;overflow:hidden;margin-bottom:10px}.to-prog i{display:block;height:100%;background:var(--sec)}
	.to-pos{margin:0 0 12px}.to-pos-l{display:block;margin:0 0 6px;font-weight:bold;font-size:14.5px}.to-pos select{width:100%;max-width:460px;min-height:42px;padding:6px 10px;border-radius:10px;border:1px solid #cfd8dd;font:inherit}
	.to-pos-list{display:flex;flex-wrap:wrap;gap:6px}.to-pos-a{padding:7px 12px;border-radius:99px;border:1.5px solid var(--sec);color:var(--sec);font-weight:bold;font-size:14px;text-decoration:none}
	.to-extra{margin-top:10px}.to-share{margin:8px 0 0}.to-share button{padding:6px 12px;border-radius:99px;border:1px solid #cfd8dd;background:#fff;font:inherit;font-size:14px;font-weight:bold;cursor:pointer}
	.to-combo{margin-top:10px}.to-combo summary{cursor:pointer;font-weight:bold;font-size:14.5px;color:#243746}
	.to-foot{margin:12px 0 0;font-size:14px}.to-foot a{color:#126f68;font-weight:bold}
	.to-hero{margin-top:8px}
	.to-box{--n1:#0b2238;--n2:#2c3e4a;--mut:#5a6c79;--g:#c99c43;--line:#e2e8ec;--bg:#f5f8f9}
	.to-box .gs-grp{margin-top:12px;border:1px dashed #cdd8e0;border-radius:14px;background:#f7fafc;text-align:left}
	.to-box .gs-grp>summary{cursor:pointer;list-style:none;padding:10px 14px;font-weight:bold;font-size:14.5px;color:var(--n1)}
	.to-box .gs-grp>summary::-webkit-details-marker{display:none}
	.to-box .gs-grp>summary i{color:var(--g)}
	.to-box .gs-grp[open]>summary{border-bottom:1px dashed #cdd8e0}
	.to-box .gs-grp form,.to-box .gs-grp>p,.to-box .gs-grp>a{margin:12px 14px!important}
	.to-box .gs-grp-f{display:grid;gap:10px}
	.to-box .gs-grp-s{display:flex;align-items:center;justify-content:space-between;gap:10px;font-weight:bold;font-size:14px;color:var(--n2)}
	.to-box .gs-grp-s select{font:inherit;padding:8px 10px;border-radius:10px;border:1px solid #cdd8e0;background:#fff}
	.to-box .gs-grp-me{display:flex;gap:8px;align-items:center;font-size:14px;color:var(--n2)}
	.to-box .gs-grp-p{font-size:20px;font-weight:800;color:var(--n1)}
	.to-box .gs-grp-p small{display:block;font-size:13px;font-weight:normal;color:var(--mut)}
	.to-box .gs-grp-n{font-size:12.5px;color:var(--mut);line-height:1.5}
	.to-box .gs-grp.is-compact>summary{font-size:13.5px}
	.to-box .gs-combo{margin-top:16px;padding:20px;border-radius:18px;background:#fff;border:1px solid var(--line);border-left:4px solid var(--g);display:grid;gap:12px}
	.to-box .gs-combo h3{font-size:19px;color:var(--n1);margin:4px 0!important}
	.to-box .gs-combo-h p{color:var(--mut);font-size:14.5px}
	.to-box .gs-combo-l{list-style:none;margin:0;padding:0;display:grid;gap:8px}
	.to-box .gs-combo-l li{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;padding:10px 12px;border-radius:12px;background:var(--bg);font-size:14px}
	.to-box .gs-combo-l label{display:flex;gap:8px;align-items:flex-start;cursor:pointer}
	.to-box .gs-combo-l li>span:last-child{white-space:nowrap}
	.to-box .gs-combo-l s{color:var(--mut);font-size:12.5px}
	.to-box .gs-combo-t{font-weight:bold;color:var(--n1)}
	.to-box .gs-combo-t small{font-weight:normal;color:var(--mut)}
	.to-box .gs-combo form{display:grid;gap:10px}
	.to-box .pw-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:9px 16px;border-radius:12px;border:1px solid #dbe4ea;font:inherit;font-weight:bold;font-size:15px;text-decoration:none;cursor:pointer;color:var(--n1);background:#eef3f6}
	.to-box .pw-btn.is-primary{color:#fff;border-color:#d7192d;background:#d7192d}
	.to-box .gs-combo .gp-tag{margin:0;font-size:12px;font-weight:bold;color:#9a7428;text-transform:uppercase;letter-spacing:.06em}
	.to-sticky{position:fixed;left:8px;right:8px;bottom:8px;z-index:9990;display:flex;align-items:center;gap:10px;padding:8px 8px 8px 14px;border-radius:16px;background:#0b2238;color:#fff;box-shadow:0 10px 30px #0006}
	.to-sticky[hidden]{display:none}.to-sticky-t{display:grid;flex:1;min-width:0}.to-sticky-t b{font-size:18px}.to-sticky-t small{font-size:12px;color:#c9d6df;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
	.to-sticky .to-btn{min-height:42px;padding:8px 14px}.to-sticky-x{width:34px;height:34px;border-radius:50%;border:0;background:#ffffff22;color:#fff;font-size:20px;cursor:pointer}
	@media (min-width:900px){.to-sticky{display:none!important}}
	</style>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var A = <?php echo wp_json_encode( $ajax ); ?>, R = <?php echo (int) $rid; ?>, seen = {};
		function ev(place, e) { try { var f = new FormData(); f.append('action', 'cvc_to_event'); f.append('rid', R); f.append('place', place); f.append('event', e); navigator.sendBeacon(A, f); } catch (x) {} }
		document.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('[data-to-click]'); if (a) { ev(a.getAttribute('data-to-click'), 'click'); }
			var s = e.target.closest && e.target.closest('[data-to-share]');
			if (s) { var u = s.getAttribute('data-to-share'); if (navigator.share) { navigator.share({ title: document.title, url: u }).catch(function () {}); } else if (navigator.clipboard) { navigator.clipboard.writeText(u); s.textContent = 'Đã chép link trang, gửi cho bạn nhé'; } }
		});
		var box = document.querySelector('[data-to-view]'), hero = document.querySelector('.to-hero');
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) { es.forEach(function (x) { if (x.isIntersecting) { var p = x.target.getAttribute('data-to-view') || 'hero'; if (!seen[p]) { seen[p] = 1; ev(p, 'view'); } } }); }, { threshold: 0.4 });
			if (box) { io.observe(box); } if (hero) { hero.setAttribute('data-to-view', 'hero'); io.observe(hero); }
		}
		var pick = document.querySelector('[data-to-pick] select');
		if (pick) { pick.addEventListener('change', function () {
			var o = pick.options[pick.selectedIndex], out = document.querySelector('[data-to-pick-out]'), id = o.value;
			if (!o.getAttribute('data-n')) { out.hidden = true; return; }
			out.hidden = false; out.textContent = 'Nhóm này có ' + o.getAttribute('data-n') + ' đề vòng 1 riêng' + (o.getAttribute('data-book') ? ' và sách: ' + o.getAttribute('data-book') : '') + '. Vé kỳ thi mở tất cả.';
			var f = document.querySelector('.to-combo form[data-combo]');
			if (f && id) { f.querySelectorAll('input[name="books[]"]').forEach(function (c) { c.checked = c.value === id; }); f.dispatchEvent(new Event('change')); var dt = f.closest('details'); if (dt) { dt.open = true; } }
		}); }
		var st = document.querySelector('[data-to-sticky]'), KEY = 'cvc_to_x_' + R;
		var hidden = false; try { hidden = +localStorage.getItem(KEY) > Date.now(); } catch (x) {}
		if (st && !hidden && window.matchMedia('(max-width: 899px)').matches) {
			var shown = false, top = document.querySelector('.rd-hero') || document.body;
			window.addEventListener('scroll', function () {
				var past = top.getBoundingClientRect().bottom < 0, inBox = box && box.getBoundingClientRect().top < innerHeight && box.getBoundingClientRect().bottom > 0;
				st.hidden = !past || inBox; if (past && !inBox && !shown) { shown = true; ev('sticky', 'view'); }
			}, { passive: true });
			st.querySelector('[data-to-sticky-x]').addEventListener('click', function () { st.hidden = true; st.remove(); try { localStorage.setItem(KEY, Date.now() + 3 * 864e5); } catch (x) {} });
		}
	});
	</script>
	<?php
}

/* AJAX đếm xem / bấm (sendBeacon, không chặn trang). */
add_action( 'wp_ajax_cvc_to_event', 'cvc_to_ajax_event' );
add_action( 'wp_ajax_nopriv_cvc_to_event', 'cvc_to_ajax_event' );
function cvc_to_ajax_event(): void {
	$rid   = absint( $_POST['rid'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- chỉ đếm
	$place = sanitize_key( (string) ( $_POST['place'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$event = sanitize_key( (string) ( $_POST['event'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $rid > 0 && in_array( $place, array( 'hero', 'tab', 'sticky' ), true ) && in_array( $event, array( 'view', 'click' ), true ) ) {
		( new CVC_Api_Client( null, 3 ) )->post( '/api/tin-offer/event', array( 'recruitment_id' => $rid, 'place' => $place, 'event' => $event ) );
	}
	wp_send_json_success();
}

/* "Báo tôi khi có đề". */
add_action( 'admin_post_cvc_to_notify', 'cvc_to_notify_post' );
add_action( 'admin_post_nopriv_cvc_to_notify', 'cvc_to_notify_post' );
function cvc_to_notify_post(): void {
	$back = wp_validate_redirect( esc_url_raw( wp_unslash( (string) ( $_POST['back'] ?? '' ) ) ), home_url( '/' ) );
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cvc_to_notify' ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Phiên làm việc đã hết hạn, bạn bấm lại nhé.', null );
	}
	$token = cvc_auth_token();
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$res = ( new CVC_Api_Client( null, 8 ) )->post( '/api/me/tin-offer/notify', array( 'recruitment_id' => absint( $_POST['rid'] ?? 0 ) ), $token );
	if ( empty( $res['ok'] ) ) {
		cvc_redirect_with_notice( $back, 'error', function_exists( 'cvc_api_error_message' ) ? cvc_api_error_message( $res ) : 'Chưa ghi nhận được, bạn thử lại sau.', null );
	}
	cvc_redirect_with_notice( $back, 'success', 'Đã ghi nhận. Có đề ôn của kỳ này là chúng tôi báo bạn ngay.', null );
}
