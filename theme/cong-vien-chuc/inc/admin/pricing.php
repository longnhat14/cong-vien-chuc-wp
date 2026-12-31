<?php
/**
 * Quản trị → Thu phí → Bảng giá (27/12/2026, anh Nhật: "thêm tự sửa giá trong bảng Quản trị").
 * - Giá chung: Vé theo mốc, Vé nước rút, gói 30/90/365 ngày, thêm lượt AI chấm.
 * - Giá riêng theo tin: giá Vé, loại khỏi gói (người đang có gói giữ quyền tới hết hạn), Gói chuyên sâu / 1-1.
 * API: GET/PUT /api/admin/pricing, PUT/DELETE /api/admin/pricing/tins/{id}.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_cvc_admin_pricing', 'cvc_admin_handle_pricing' );
add_action( 'admin_post_cvc_admin_pricing_tin', 'cvc_admin_handle_pricing_tin' );
add_action( 'admin_post_cvc_admin_deep', 'cvc_admin_handle_deep' );

function cvc_admin_handle_deep(): void {
	check_admin_referer( 'cvc_admin_deep' );
	$token  = cvc_admin_require_staff();
	$back   = cvc_admin_url( 'thu-phi' ) . '#don-chuyen-sau';
	$id     = absint( $_POST['id'] ?? 0 );
	$body   = array( 'status' => sanitize_key( (string) ( $_POST['status'] ?? '' ) ), 'note' => sanitize_textarea_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ) );
	if ( isset( $_POST['mentor_id'] ) ) {
		$body['mentor_id'] = absint( $_POST['mentor_id'] );
	}
	$result = ( new CVC_Api_Client( null, 30 ) )->put( '/api/admin/pricing/deep-requests/' . $id, $body, $token );
	cvc_admin_redirect( $back, $result['ok'] ? 'success' : 'error', $result['ok'] ? (string) ( $result['data']['message'] ?? 'Đã lưu.' ) : cvc_admin_error_message( $result ) );
}

function cvc_admin_pricing_int( $v ): ?int {
	$v = preg_replace( '/[^\d]/', '', (string) $v );

	return '' === $v ? null : (int) $v;
}

function cvc_admin_handle_pricing(): void {
	check_admin_referer( 'cvc_admin_pricing' );
	$token = cvc_admin_require_staff();
	$back  = cvc_admin_url( 'thu-phi' ) . '#bang-gia';
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền đổi giá.' );
		return;
	}
	$prices = array();
	foreach ( (array) wp_unslash( $_POST['price'] ?? array() ) as $k => $v ) {
		$n = cvc_admin_pricing_int( $v );
		if ( null !== $n ) {
			$prices[ sanitize_text_field( (string) $k ) ] = $n;
		}
	}
	$result = ( new CVC_Api_Client( null, 30 ) )->put( '/api/admin/pricing', array( 'prices' => $prices ), $token );
	if ( function_exists( 'cvc_paywall_flush' ) ) {
		cvc_paywall_flush();
	}
	cvc_admin_redirect( $back, $result['ok'] ? 'success' : 'error', $result['ok'] ? (string) ( $result['data']['message'] ?? 'Đã lưu.' ) : cvc_admin_error_message( $result ) );
}

function cvc_admin_handle_pricing_tin(): void {
	check_admin_referer( 'cvc_admin_pricing_tin' );
	$token = cvc_admin_require_staff();
	$back  = cvc_admin_url( 'thu-phi' ) . '#gia-theo-tin';
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền đổi giá.' );
		return;
	}
	$rid = absint( $_POST['recruitment_id'] ?? 0 );
	if ( 0 === $rid ) {
		cvc_admin_redirect( $back, 'error', 'Nhập mã tin tuyển dụng (số).' );
		return;
	}
	$api = new CVC_Api_Client( null, 30 );
	if ( ! empty( $_POST['remove'] ) ) {
		$result = $api->delete( '/api/admin/pricing/tins/' . $rid, $token );
	} else {
		$result = $api->put(
			'/api/admin/pricing/tins/' . $rid,
			array(
				'ticket_price' => cvc_admin_pricing_int( wp_unslash( $_POST['ticket_price'] ?? '' ) ),
				'exclude_pass' => ! empty( $_POST['exclude_pass'] ),
				'deep_price'   => cvc_admin_pricing_int( wp_unslash( $_POST['deep_price'] ?? '' ) ),
				'deep11_price' => cvc_admin_pricing_int( wp_unslash( $_POST['deep11_price'] ?? '' ) ),
				'deep_open'    => ! empty( $_POST['deep_open'] ),
				'note'         => sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ),
			),
			$token
		);
	}
	if ( function_exists( 'cvc_paywall_flush' ) ) {
		cvc_paywall_flush();
	}
	cvc_admin_redirect( $back, $result['ok'] ? 'success' : 'error', $result['ok'] ? (string) ( $result['data']['message'] ?? 'Đã lưu.' ) : cvc_admin_error_message( $result ) );
}

/** Ô nhập một dòng giá riêng theo tin (sửa / thêm mới). */
function cvc_admin_pricing_tin_form( array $t, bool $can ): void {
	$v = static fn ( $n ) => null === $n || '' === $n ? '' : number_format( (int) $n, 0, ',', '.' );
	$new = empty( $t['recruitment_id'] );
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-2 sm:grid-cols-[110px_1fr_1fr_1fr] items-end p-3 border-t border-slate-200 text-xs">
		<?php wp_nonce_field( 'cvc_admin_pricing_tin' ); ?>
		<input type="hidden" name="action" value="cvc_admin_pricing_tin">
		<label>Mã tin<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1" name="recruitment_id" inputmode="numeric" value="<?php echo $new ? '' : (int) $t['recruitment_id']; ?>" <?php echo $new ? 'required' : 'readonly'; ?>></label>
		<label>Giá Vé (₫)<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 tabular-nums" name="ticket_price" inputmode="numeric" placeholder="để trống = giá chung" value="<?php echo esc_attr( $v( $t['ticket_price'] ?? null ) ); ?>"></label>
		<label>Gói chuyên sâu (₫)<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 tabular-nums" name="deep_price" inputmode="numeric" value="<?php echo esc_attr( $v( $t['deep_price'] ?? null ) ); ?>"></label>
		<label>Chuyên sâu 1-1 (₫)<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 tabular-nums" name="deep11_price" inputmode="numeric" value="<?php echo esc_attr( $v( $t['deep11_price'] ?? null ) ); ?>"></label>
		<div class="sm:col-span-4 flex flex-wrap items-center gap-x-4 gap-y-2">
			<label class="flex items-center gap-1.5 font-bold"><input type="checkbox" name="exclude_pass" value="1" class="accent-acc-2" <?php checked( ! empty( $t['exclude_pass'] ) || $new ); ?>> Gói 30/90/365 ngày không mở tin này</label>
			<label class="flex items-center gap-1.5"><input type="checkbox" name="deep_open" value="1" class="accent-acc-2" <?php checked( ! empty( $t['deep_open'] ) ); ?>> Mở bán Gói chuyên sâu (đã có chuyên gia)</label>
			<input class="flex-1 min-w-[160px] border border-slate-300 rounded-lg px-2 py-1.5" name="note" placeholder="Ghi chú" value="<?php echo esc_attr( (string) ( $t['note'] ?? '' ) ); ?>">
			<?php if ( $can ) : ?>
				<button type="submit" class="px-3 py-1.5 rounded-lg bg-acc hover:bg-acc-deep text-white font-black"><?php echo $new ? 'Thêm giá riêng' : 'Lưu'; ?></button>
				<?php if ( ! $new ) : ?><button type="submit" name="remove" value="1" class="px-3 py-1.5 rounded-lg border border-red-300 text-red-700 font-bold" onclick="return confirm('Bỏ giá riêng, tin dùng lại bảng giá chung?');">Bỏ giá riêng</button><?php endif; ?>
			<?php endif; ?>
		</div>
	</form>
	<?php
}

function cvc_admin_render_pricing(): void {
	$res = cvc_admin_api_get( '/api/admin/pricing' );
	if ( ! $res['ok'] ) {
		echo '<p class="text-sm text-red-700">Chưa tải được bảng giá: ' . esc_html( cvc_admin_error_message( $res ) ) . '</p>';
		return;
	}
	$d   = (array) ( $res['data']['data'] ?? array() );
	$can = cvc_admin_can( 'settings.update' );
	$fmt = static fn ( $n ) => number_format( (int) $n, 0, ',', '.' );
	?>
	<section class="space-y-3" id="bang-gia">
		<div><h2 class="text-lg font-black text-ink">Bảng giá</h2><p class="text-xs text-ink-muted">Giá áp cho đơn tạo sau khi lưu; đơn đã tạo giữ số tiền cũ. Mọi lần đổi giá được ghi nhật ký. Nhớ cập nhật Điều khoản nếu đổi cách tính (không chỉ đổi số).</p></div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="border border-slate-300 rounded-xl bg-white">
			<?php wp_nonce_field( 'cvc_admin_pricing' ); ?>
			<input type="hidden" name="action" value="cvc_admin_pricing">
			<div class="grid sm:grid-cols-2 gap-x-4">
				<?php foreach ( (array) ( $d['prices'] ?? array() ) as $p ) : ?>
					<label class="flex items-center justify-between gap-3 p-3 border-t border-slate-200 text-sm">
						<span><?php echo esc_html( (string) $p['label'] ); ?><?php if ( empty( $p['custom'] ) ) : ?> <small class="text-ink-muted">(mặc định)</small><?php endif; ?></span>
						<span class="flex items-center gap-1"><input class="w-32 text-right border border-slate-300 rounded-lg px-2 py-1.5 tabular-nums" name="price[<?php echo esc_attr( (string) $p['key'] ); ?>]" inputmode="numeric" value="<?php echo esc_attr( $fmt( $p['value'] ) ); ?>" <?php disabled( ! $can ); ?>> ₫</span>
					</label>
				<?php endforeach; ?>
			</div>
			<?php if ( $can ) : ?><div class="p-3 border-t border-slate-200 text-right"><button type="submit" class="px-4 py-2 rounded-xl bg-acc hover:bg-acc-deep text-white font-black text-sm">Lưu bảng giá chung</button></div><?php endif; ?>
		</form>

		<div class="border border-slate-300 rounded-xl bg-white" id="gia-theo-tin">
			<div class="p-3"><h3 class="font-black text-ink">Giá riêng theo tin</h3><p class="text-xs text-ink-muted">Tin có giá Vé riêng dùng giá này thay cho bảng mốc chung. Đánh dấu "Gói không mở tin này" thì người mua gói 30/90/365 ngày phải mua Vé của tin; người đang có gói lúc bật vẫn giữ quyền tới hết hạn gói. Gói chuyên sâu chỉ hiện nút mua khi đã mở bán (đã có chuyên gia thật); chưa mở thì hiện "Sắp mở".</p></div>
			<?php foreach ( (array) ( $d['tins'] ?? array() ) as $t ) : ?>
				<div class="border-t border-slate-300">
					<p class="px-3 pt-3 text-sm font-bold"><a class="text-acc" href="<?php echo esc_url( home_url( '/tuyen-dung/' . (string) $t['slug'] . '/' ) ); ?>" target="_blank" rel="noopener">#<?php echo (int) $t['recruitment_id']; ?> <?php echo esc_html( (string) $t['title'] ); ?></a> <small class="text-ink-muted font-normal"><?php echo esc_html( (string) $t['status'] . ( ! empty( $t['exclude_pass'] ) ? ' · ' . (int) $t['grandfather'] . ' người có gói từ trước giữ quyền' : '' ) ); ?></small></p>
					<?php cvc_admin_pricing_tin_form( (array) $t, $can ); ?>
				</div>
			<?php endforeach; ?>
			<?php if ( $can ) : ?>
				<div class="border-t-2 border-slate-300"><p class="px-3 pt-3 text-sm font-bold">Thêm giá riêng cho tin khác</p><?php cvc_admin_pricing_tin_form( array(), true ); ?></div>
			<?php endif; ?>
		</div>
		<?php if ( function_exists( 'cvc_admin_render_packages' ) ) { cvc_admin_render_packages(); } // 31/12/2026 giảm giá hẹn giờ + nội dung gói ?>
		<?php cvc_admin_render_deep_requests(); ?>
	</section>
	<?php
}

/** 27/12/2026: đơn Gói chuyên sâu cần phục vụ (liên hệ trong 3 ngày làm việc). */
function cvc_admin_render_deep_requests(): void {
	if ( ! cvc_admin_can( 'order.view' ) ) {
		return;
	}
	$res  = cvc_admin_api_get( '/api/admin/pricing/deep-requests' );
	$rows = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$exps = $res['ok'] ? (array) ( $res['data']['experts'] ?? array() ) : array();
	$st   = array( 'new' => 'Mới – cần liên hệ', 'contacted' => 'Đã liên hệ', 'scheduled' => 'Đã xếp chuyên gia / lịch', 'done' => 'Đã phục vụ xong', 'refunded' => 'Đã hoàn chênh lệch' );
	?>
	<div class="border border-slate-300 rounded-xl bg-white" id="don-chuyen-sau">
		<div class="p-3"><h3 class="font-black text-ink">Đơn Gói chuyên sâu</h3><p class="text-xs text-ink-muted">Đã cam kết với người mua: liên hệ qua email trong 3 ngày làm việc để xếp chuyên gia và lịch; không bố trí được trước ngày thi thì hoàn phần chênh lệch so với giá Vé.</p></div>
		<?php if ( ! $rows ) : ?>
			<p class="px-3 pb-3 text-sm text-ink-muted"><?php echo $res['ok'] ? 'Chưa có đơn.' : esc_html( cvc_admin_error_message( $res ) ); ?></p>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : $r = (array) $r; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-2 sm:grid-cols-[1fr_200px] p-3 border-t border-slate-200 text-sm <?php echo 'new' === $r['status'] ? 'bg-amber-50' : ''; ?>">
				<?php wp_nonce_field( 'cvc_admin_deep' ); ?>
				<input type="hidden" name="action" value="cvc_admin_deep"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
				<div>
					<p class="font-bold">#<?php echo (int) $r['id']; ?> · <?php echo esc_html( 'deep11' === $r['kind'] ? 'Chuyên sâu 1-1' : 'Gói chuyên sâu' ); ?> · <?php echo esc_html( number_format( (int) $r['price'], 0, ',', '.' ) ); ?> ₫ · <?php echo esc_html( wp_date( 'd/m/Y H:i', strtotime( (string) $r['created_at'] . ' UTC' ) ) ); ?></p>
					<p class="text-xs"><?php echo esc_html( (string) $r['user_name'] . ' – ' . (string) $r['user_email'] ); ?> · tin #<?php echo (int) $r['recruitment_id']; ?> <?php echo esc_html( (string) $r['tin'] ); ?> · đơn hàng #<?php echo (int) $r['order_id']; ?></p>
					<textarea name="note" rows="2" class="mt-1 w-full border border-slate-300 rounded-lg px-2 py-1 text-xs" placeholder="Ghi chú: chuyên gia, lịch, đã gửi email…"><?php echo esc_textarea( (string) ( $r['note'] ?? '' ) ); ?></textarea>
				</div>
				<div class="flex flex-col gap-2">
					<select name="mentor_id" class="border border-slate-300 rounded-lg px-2 py-1.5 text-sm" title="Chuyên gia phụ trách"><option value="0">– Chưa giao chuyên gia –</option><?php foreach ( $exps as $x ) : ?><option value="<?php echo (int) $x['id']; ?>" <?php selected( (int) ( $r['mentor_id'] ?? 0 ), (int) $x['id'] ); ?>><?php echo esc_html( (string) $x['name'] . ( isset( $x['open'] ) ? ' · đang làm ' . (int) $x['open'] . ( null !== ( $x['max_open'] ?? null ) ? '/' . (int) $x['max_open'] : '' ) . ' đơn · mở ' . (int) ( $x['hours'] ?? 0 ) . ' giờ/tuần' : '' ) ); ?></option><?php endforeach; ?></select>
					<?php if ( ! $exps ) : ?><span class="text-[11px] text-amber-800">Chưa có chuyên gia nào được duyệt.</span><?php endif; ?>
					<span class="text-[11px] text-ink-muted">Phần việc: <?php echo (int) ( $r['slots_done'] ?? 0 ) . '/' . (int) ( $r['slots_total'] ?? 0 ); ?> xong<?php echo ! empty( $r['slots_waiting'] ) ? ' · ' . (int) $r['slots_waiting'] . ' bài chờ chấm' : ''; ?></span>
					<select name="status" class="border border-slate-300 rounded-lg px-2 py-1.5 text-sm"><?php foreach ( $st as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $r['status'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
					<button type="submit" class="px-3 py-1.5 rounded-lg bg-acc hover:bg-acc-deep text-white font-black text-sm">Lưu trạng thái</button>
				</div>
			</form>
		<?php endforeach; ?>
	</div>
	<?php
}
