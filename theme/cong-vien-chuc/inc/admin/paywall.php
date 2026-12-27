<?php
/**
 * Quản trị → Cấu hình → Thu phí (03/11/2026): 1 bảng bật/tắt thu phí cho từng tính năng,
 * mức miễn phí, thống kê 30 ngày (lượt chạm khóa, đơn & doanh thu theo tính năng) và nhật ký thay đổi.
 * API: GET/PUT /api/admin/paywall.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_cvc_admin_paywall', 'cvc_admin_handle_paywall' );
add_action( 'admin_post_nopriv_cvc_admin_paywall', 'cvc_admin_handle_paywall' );

function cvc_admin_handle_paywall(): void {
	check_admin_referer( 'cvc_admin_paywall' );
	$token = cvc_admin_require_staff();
	$back  = cvc_admin_url( 'thu-phi' );
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền đổi cấu hình thu phí.' );
		return;
	}
	$on    = array_map( 'sanitize_key', (array) wp_unslash( $_POST['on'] ?? array() ) );
	$test  = array_map( 'sanitize_key', (array) wp_unslash( $_POST['test'] ?? array() ) );
	$free  = (array) wp_unslash( $_POST['free'] ?? array() );
	$keys  = array_map( 'sanitize_key', (array) wp_unslash( $_POST['keys'] ?? array() ) );
	$body  = array();
	foreach ( $keys as $k ) {
		$row = array( 'mode' => in_array( $k, $on, true ) ? ( in_array( $k, $test, true ) ? 'force' : '1' ) : '0' );
		if ( isset( $free[ $k ] ) && '' !== $free[ $k ] ) {
			$row['free'] = absint( $free[ $k ] );
		}
		$body[ $k ] = $row;
	}
	$result = ( new CVC_Api_Client( null, 30 ) )->put( '/api/admin/paywall', array( 'features' => $body ), $token );
	if ( ! $result['ok'] ) {
		cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $result ) );
		return;
	}
	if ( function_exists( 'cvc_paywall_flush' ) ) {
		cvc_paywall_flush();
	}
	cvc_admin_redirect( $back, 'success', (string) ( $result['data']['message'] ?? 'Đã lưu.' ) );
}

function cvc_admin_render_paywall(): void {
	$res   = cvc_admin_api_get( '/api/admin/paywall' );
	$d     = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$can   = cvc_admin_can( 'settings.update' );
	$money = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' ) . ' ₫';
	$ready = ! empty( $d['payment_ready'] );
	$plans = array( 'pack' => 'Bộ đề theo tin', 'pass' => 'Gói ' . (int) ( $d['pass_days'] ?? 30 ) . ' ngày' );
	?>
	<header>
		<h1 class="text-2xl font-black text-ink">Thu phí theo tính năng</h1>
		<p class="text-sm text-ink-muted">Đánh dấu ô <b>Thu phí</b> để bắt đầu khóa tính năng đó (vẫn cho dùng thử phần miễn phí). Người đã mua giữ quyền đến hết hạn, tài khoản quản trị luôn được mở.</p>
	</header>
	<?php if ( ! $res['ok'] ) : ?>
		<p class="text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></p>
		<?php return; ?>
	<?php endif; ?>

	<div class="rounded-xl border p-3 text-sm <?php echo $ready ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900'; ?>">
		<?php if ( $ready ) : ?>
			<i class="fa-solid fa-circle-check" aria-hidden="true"></i> Cổng thanh toán đã sẵn sàng: tính năng được đánh dấu Thu phí sẽ khóa ngay sau khi lưu.
		<?php else : ?>
			<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Chưa cấu hình cổng thanh toán (SePay / VNPay) nên <b>chưa khóa tính năng nào</b>, kể cả khi đã đánh dấu Thu phí (để người dùng không bị khóa mà không có cách mua). Cấu hình tại <a class="font-bold underline" href="<?php echo esc_url( cvc_admin_url( 'thanh-toan' ) ); ?>">Thanh toán</a>; muốn thử giao diện khóa trước thì đánh dấu thêm ô <b>Kiểm thử</b>.
		<?php endif; ?>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="border border-slate-300 rounded-xl bg-white overflow-x-auto">
		<?php wp_nonce_field( 'cvc_admin_paywall' ); ?>
		<input type="hidden" name="action" value="cvc_admin_paywall">
		<table class="w-full text-sm min-w-[760px]">
			<thead class="bg-slate-50 text-left text-xs text-ink-muted">
				<tr><th class="p-3">Tính năng</th><th class="p-3 w-32">Thu phí</th><th class="p-3 w-44">Phần miễn phí</th><th class="p-3 w-36">Mở khóa bằng</th><th class="p-3 w-40">30 ngày qua</th></tr>
			</thead>
			<tbody>
			<?php foreach ( (array) ( $d['features'] ?? array() ) as $f ) : ?>
				<?php
				$k    = (string) $f['key'];
				$mode = (string) ( $f['mode'] ?? '0' );
				$st   = ! empty( $f['active'] ) ? array( 'force' === $mode ? 'Đang khóa (kiểm thử)' : 'Đang thu phí', 'text-emerald-800' ) : ( '0' === $mode ? array( 'Miễn phí', 'text-ink-muted' ) : array( 'Chờ cổng thanh toán', 'text-amber-800' ) );
				?>
				<tr class="border-t border-slate-200 align-top">
					<td class="p-3">
						<input type="hidden" name="keys[]" value="<?php echo esc_attr( $k ); ?>">
						<p class="font-bold text-ink"><?php echo esc_html( (string) $f['label'] ); ?></p>
						<p class="text-xs text-ink-muted"><?php echo esc_html( (string) $f['desc'] ); ?></p>
						<p class="text-xs font-bold <?php echo esc_attr( $st[1] ); ?>"><?php echo esc_html( $st[0] ); ?></p>
					</td>
					<td class="p-3">
						<label class="flex items-center gap-2 font-bold whitespace-nowrap"><input type="checkbox" name="on[]" value="<?php echo esc_attr( $k ); ?>" class="accent-acc-2 w-4 h-4" <?php checked( '0' !== $mode ); ?> <?php disabled( ! $can ); ?>> Thu phí</label>
						<label class="flex items-center gap-2 text-xs text-ink-muted mt-1 whitespace-nowrap"><input type="checkbox" name="test[]" value="<?php echo esc_attr( $k ); ?>" class="accent-acc-2" <?php checked( 'force' === $mode ); ?> <?php disabled( ! $can ); ?>> Kiểm thử</label>
					</td>
					<td class="p-3">
						<?php if ( is_array( $f['free'] ?? null ) ) : ?>
							<label class="flex items-center gap-2 text-xs"><input type="number" name="free[<?php echo esc_attr( $k ); ?>]" min="<?php echo (int) $f['free']['min']; ?>" max="<?php echo (int) $f['free']['max']; ?>" value="<?php echo (int) $f['free']['value']; ?>" class="w-16 px-2 py-1 rounded-lg border border-slate-300" <?php disabled( ! $can ); ?>> <?php echo esc_html( (string) $f['free']['unit'] ); ?></label>
						<?php else : ?>
							<span class="text-xs text-ink-muted">Xem trước miễn phí</span>
						<?php endif; ?>
					</td>
					<td class="p-3 text-xs text-ink-2"><?php echo esc_html( implode( ' / ', array_map( static fn ( $u ) => $plans[ $u ] ?? $u, (array) $f['unlock'] ) ) ); ?></td>
					<td class="p-3 text-xs text-ink-2 tabular-nums">
						<?php echo esc_html( number_format( (int) $f['hits30'], 0, ',', '.' ) . ' lượt chạm khóa' ); ?><?php if ( (int) $f['guest_hits30'] > 0 ) : ?><span class="text-ink-muted"><?php echo esc_html( ' (' . (int) $f['guest_hits30'] . ' khách)' ); ?></span><?php endif; ?><br>
						<?php echo esc_html( (int) $f['orders30'] . ' đơn · ' . $money( $f['revenue30'] ) ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<div class="flex flex-wrap items-center justify-between gap-3 p-3 border-t border-slate-200">
			<p class="text-xs text-ink-muted"><?php echo esc_html( 'Giá: bộ đề theo tin ' . $money( $d['prices']['pack'] ?? 0 ) . ' · gói ' . (int) ( $d['pass_days'] ?? 30 ) . ' ngày ' . $money( $d['prices']['pass'] ?? 0 ) . ' (đổi giá ở trang tin → Đề cá nhân hóa). Luôn miễn phí: ' . implode( ', ', (array) ( $d['always_free'] ?? array() ) ) . '.' ); ?></p>
			<?php if ( $can ) : ?><button type="submit" class="px-4 py-2 rounded-xl bg-acc hover:bg-acc-deep text-white font-black text-sm">Lưu cấu hình thu phí</button><?php endif; ?>
		</div>
	</form>

	<section class="grid sm:grid-cols-3 gap-3">
		<div class="border border-slate-300 rounded-xl p-3 bg-white"><p class="text-xs text-ink-muted">Gói tháng đang còn hạn</p><p class="text-xl font-black text-ink tabular-nums"><?php echo (int) ( $d['active_passes'] ?? 0 ); ?></p></div>
		<div class="border border-slate-300 rounded-xl p-3 bg-white"><p class="text-xs text-ink-muted">Đơn khác / chưa rõ nguồn (30 ngày)</p><p class="text-xl font-black text-ink tabular-nums"><?php echo esc_html( (int) ( $d['other_orders30']['orders'] ?? 0 ) . ' · ' . $money( $d['other_orders30']['revenue'] ?? 0 ) ); ?></p></div>
		<div class="border border-slate-300 rounded-xl p-3 bg-white"><p class="text-xs text-ink-muted">Đơn hàng</p><p class="text-sm font-bold"><a class="text-acc" href="<?php echo esc_url( cvc_admin_url( 'orders' ) ); ?>">Xem tất cả đơn →</a></p></div>
	</section>

	<?php if ( function_exists( 'cvc_admin_render_pricing' ) ) { cvc_admin_render_pricing(); } // 27/12/2026 Bảng giá ?>

	<?php cvc_admin_render_paywall_funnel(); // 24/12/2026 ?>

	<?php if ( ! empty( $d['audit'] ) ) : ?>
		<details class="border border-slate-300 rounded-xl p-3 bg-white text-sm">
			<summary class="font-bold cursor-pointer">Nhật ký thay đổi</summary>
			<ul class="mt-2 space-y-1 text-xs text-ink-2">
				<?php foreach ( (array) $d['audit'] as $a ) : ?>
					<li><b><?php echo esc_html( wp_date( 'd/m/Y H:i', strtotime( (string) ( $a['at'] ?? '' ) ) ) . ' · ' . (string) ( $a['user'] ?? ( '#' . ( $a['user_id'] ?? '?' ) ) ) ); ?>:</b> <?php echo esc_html( implode( '; ', (array) ( $a['changes'] ?? array() ) ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</details>
	<?php endif; ?>
	<?php
}

/**
 * 24/12/2026: phễu thu phí – theo tính năng (chạm khóa → mở trang gói → mở QR → tạo đơn → đã trả) và theo ngày
 * (kèm người dùng mới, người đăng nhập, lượt làm bài để thấy tác động phụ khi bật thu phí).
 */
function cvc_admin_render_paywall_funnel(): void {
	if ( ! cvc_admin_can( 'order.view' ) ) {
		return;
	}
	$days = absint( $_GET['ngay'] ?? 30 ); // phpcs:ignore WordPress.Security.NonceVerification
	$days = in_array( $days, array( 7, 14, 30, 90 ), true ) ? $days : 30;
	$res  = cvc_admin_api_get( '/api/admin/paywall/funnel', array( 'days' => $days ) );
	$f    = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	if ( ! $f ) {
		echo '<p class="text-sm text-red-700">Chưa tải được phễu thu phí: ' . esc_html( cvc_admin_error_message( $res ) ) . '</p>';
		return;
	}
	$m   = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' );
	$pct = static fn ( $a, $b ) => $b > 0 ? round( $a * 100 / $b, 1 ) . '%' : '—';
	$tot = array( 'locks' => 0, 'page_views' => 0, 'qp_opens' => 0, 'orders' => 0, 'paid' => 0, 'revenue' => 0 );
	foreach ( (array) $f['features'] as $r ) {
		foreach ( $tot as $k => $v ) {
			$tot[ $k ] += (int) $r[ $k ];
		}
	}
	$daily = array_reverse( (array) $f['daily'] );
	$max   = max( 1, max( array_map( static fn ( $d ) => (int) $d['revenue'], (array) $f['daily'] ) ) );
	?>
	<section class="space-y-3" id="pheu-thu-phi">
		<div class="flex flex-wrap items-end justify-between gap-2">
			<div><h2 class="text-lg font-black text-ink">Phễu thu phí</h2><p class="text-xs text-ink-muted">Chạm khóa → mở trang Gói ôn thi → mở hộp QR → tạo đơn → đã trả. Đơn tính theo ngày tạo; doanh thu chỉ đơn đã trả.</p></div>
			<p class="text-xs"><?php foreach ( array( 7, 14, 30, 90 ) as $n ) : ?><a class="px-2 py-1 rounded-lg <?php echo $n === $days ? 'bg-acc text-white font-bold' : 'text-acc'; ?>" href="<?php echo esc_url( add_query_arg( 'ngay', $n ) . '#pheu-thu-phi' ); ?>"><?php echo (int) $n; ?> ngày</a> <?php endforeach; ?></p>
		</div>
		<div class="grid grid-cols-2 sm:grid-cols-6 gap-2">
			<?php foreach ( array( array( 'Chạm khóa', $tot['locks'], '' ), array( 'Mở trang gói', $tot['page_views'], '' ), array( 'Mở hộp QR', $tot['qp_opens'], '' ), array( 'Đơn tạo', $tot['orders'], '' ), array( 'Đơn đã trả', $tot['paid'], $pct( $tot['paid'], $tot['orders'] ) . ' đơn tạo' ), array( 'Doanh thu', $m( $tot['revenue'] ) . ' ₫', '' ) ) as $c ) : ?>
				<div class="border border-slate-300 rounded-xl p-3 bg-white"><p class="text-xs text-ink-muted"><?php echo esc_html( $c[0] ); ?></p><p class="text-lg font-black text-ink tabular-nums"><?php echo esc_html( is_int( $c[1] ) ? $m( $c[1] ) : (string) $c[1] ); ?></p><?php if ( $c[2] ) : ?><p class="text-[11px] text-ink-muted"><?php echo esc_html( $c[2] ); ?></p><?php endif; ?></div>
			<?php endforeach; ?>
		</div>
		<div class="overflow-x-auto border border-slate-300 rounded-xl bg-white">
			<table class="w-full text-sm tabular-nums">
				<thead class="bg-slate-50 text-xs text-ink-muted"><tr><th class="text-left p-2">Tính năng</th><th class="p-2">Đang thu phí</th><th class="p-2 text-right">Chạm khóa</th><th class="p-2 text-right">Mở trang gói</th><th class="p-2 text-right">Mở QR</th><th class="p-2 text-right">Đơn tạo</th><th class="p-2 text-right">Đã trả</th><th class="p-2 text-right">Trả / chạm khóa</th><th class="p-2 text-right">Doanh thu</th></tr></thead>
				<tbody>
				<?php foreach ( (array) $f['features'] as $r ) : if ( ! $r['locks'] && ! $r['orders'] && ! $r['page_views'] && empty( $r['active'] ) ) { continue; } ?>
					<tr class="border-t border-slate-200"><td class="p-2"><?php echo esc_html( (string) $r['label'] ); ?></td><td class="p-2 text-center"><?php echo ! empty( $r['active'] ) ? '✓' : ''; ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $r['locks'] ) ); ?><?php echo $r['guest_locks'] ? ' <small class="text-ink-muted">(' . esc_html( $m( $r['guest_locks'] ) ) . ' khách)</small>' : ''; ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $r['page_views'] ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $r['qp_opens'] ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $r['orders'] ) ); ?></td><td class="p-2 text-right font-bold"><?php echo esc_html( $m( $r['paid'] ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $pct( $r['paid'], $r['locks'] ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $r['revenue'] ) ); ?> ₫</td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<details class="border border-slate-300 rounded-xl bg-white" open>
			<summary class="p-3 font-bold cursor-pointer text-sm">Theo ngày (giờ Việt Nam) – kèm người dùng mới, người đăng nhập, lượt làm bài</summary>
			<div class="overflow-x-auto"><table class="w-full text-xs tabular-nums">
				<thead class="bg-slate-50 text-ink-muted"><tr><th class="text-left p-2">Ngày</th><th class="p-2 text-right">Chạm khóa</th><th class="p-2 text-right">Mở QR</th><th class="p-2 text-right">Đơn</th><th class="p-2 text-right">Đã trả</th><th class="p-2 text-left" style="min-width:160px">Doanh thu</th><th class="p-2 text-right">Người mới</th><th class="p-2 text-right">Đăng nhập</th><th class="p-2 text-right">Lượt làm bài</th></tr></thead>
				<tbody>
				<?php foreach ( $daily as $d ) : ?>
					<tr class="border-t border-slate-100"><td class="p-2"><?php echo esc_html( wp_date( 'D d/m', strtotime( $d['day'] . ' 12:00' ) ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $d['locks'] ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $d['qp_opens'] ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $d['orders'] ) ); ?></td><td class="p-2 text-right font-bold"><?php echo esc_html( $m( $d['paid'] ) ); ?></td>
						<td class="p-2"><span style="display:inline-block;height:8px;border-radius:4px;background:#c99c43;width:<?php echo (int) round( $d['revenue'] * 100 / $max ); ?>px;vertical-align:middle"></span> <?php echo esc_html( $m( $d['revenue'] ) ); ?></td>
						<td class="p-2 text-right"><?php echo esc_html( $m( $d['new_users'] ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $d['active_users'] ) ); ?></td><td class="p-2 text-right"><?php echo esc_html( $m( $d['attempts'] ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		</details>
		<p class="text-xs text-ink-muted">Trạng thái đơn: <?php echo esc_html( implode( ' · ', array_map( static fn ( $k, $v ) => $k . ' ' . $v, array_keys( (array) $f['order_status'] ), (array) $f['order_status'] ) ) ?: '—' ); ?>. Email nhắc đã gửi: <?php echo esc_html( implode( ' · ', array_map( static fn ( $k, $v ) => ( array( 'order_pending' => 'đơn chờ trả', 'pass_7d' => 'gói còn 7 ngày', 'pass_1d' => 'gói còn 1 ngày' )[ $k ] ?? $k ) . ' ' . $v, array_keys( (array) $f['reminders'] ), (array) $f['reminders'] ) ) ?: 'chưa có' ); ?>.</p>
	</section>
	<?php
}
