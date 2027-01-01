<?php
/**
 * Quản trị → Thu phí → Chương trình giảm giá + Nội dung gói (31/12/2026, anh Nhật: giảm giá theo % hoặc số tiền,
 * hẹn giờ áp dụng / hết hạn, nội dung các gói thay đổi được).
 * API: GET /api/admin/packages, PUT|DELETE /api/admin/packages/{key}, POST /api/admin/promotions, PUT|DELETE /api/admin/promotions/{id}.
 * Giá giảm áp cho đơn tạo trong khung giờ (máy chủ tính, kể cả lúc tạo đơn); đơn đã tạo giữ số tiền cũ.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_cvc_admin_promo', 'cvc_admin_handle_promo' );
add_action( 'admin_post_cvc_admin_pkg', 'cvc_admin_handle_pkg' );
add_action( 'admin_post_cvc_admin_sectors', 'cvc_admin_handle_sectors' );
add_action( 'admin_post_cvc_admin_pkg_offers', 'cvc_admin_handle_pkg_offers' );
add_action( 'admin_post_cvc_admin_tin_offer', 'cvc_admin_handle_tin_offer' );

/** 01/01/2027: khối "Gói ôn thi kỳ này" trên trang tin – bật/tắt, chỗ hiện, theo ngành, từng tin, người đang ôn, câu chào. */
function cvc_admin_handle_tin_offer(): void {
	check_admin_referer( 'cvc_admin_tin_offer' );
	$token = cvc_admin_require_staff();
	$back  = cvc_admin_url( 'thu-phi' ) . '#khoi-trang-tin';
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền sửa mục này.' );
		return;
	}
	$places = array();
	foreach ( array( 'hero', 'tab', 'sticky' ) as $p ) {
		$places[ $p ] = ! empty( $_POST['places'][ $p ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}
	$tag = array();
	foreach ( (array) wp_unslash( $_POST['taglines'] ?? array() ) as $k => $v ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$tag[ sanitize_key( (string) $k ) ] = mb_substr( sanitize_text_field( (string) $v ), 0, 160 );
	}
	$rids = array_values( array_filter( array_map( 'absint', preg_split( '/[^0-9]+/', (string) wp_unslash( $_POST['rids_off'] ?? '' ) ) ?: array() ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$body = array(
		'enabled'      => ! empty( $_POST['enabled'] ),
		'places'       => $places,
		'sectors_off'  => array_values( array_map( 'sanitize_key', (array) wp_unslash( $_POST['sectors_off'] ?? array() ) ) ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		'rids_off'     => array_slice( $rids, 0, 500 ),
		'learners'     => ! empty( $_POST['learners'] ),
		'learners_min' => max( 1, min( 500, absint( $_POST['learners_min'] ?? 10 ) ) ),
		'waitlist'     => ! empty( $_POST['waitlist'] ),
		'taglines'     => $tag,
	);
	$result = ( new CVC_Api_Client( null, 30 ) )->put( '/api/admin/tin-offer', $body, $token );
	if ( function_exists( 'cvc_paywall_flush' ) ) {
		cvc_paywall_flush();
	}
	cvc_admin_redirect( $back, $result['ok'] ? 'success' : 'error', $result['ok'] ? (string) ( $result['data']['message'] ?? 'Đã lưu.' ) : cvc_admin_error_message( $result ) );
}

/** Mục quản trị: cấu hình + bảng xem → bấm → tạo đơn → trả (30 ngày). */
function cvc_admin_render_tin_offer( bool $can ): void {
	$r  = cvc_admin_api_get( '/api/admin/tin-offer' );
	$sr = cvc_admin_api_get( '/api/admin/package-sectors' );
	$c  = $r['ok'] ? (array) ( $r['data']['data']['config'] ?? array() ) : array();
	$f  = $r['ok'] ? (array) ( $r['data']['data']['funnel'] ?? array() ) : array();
	$ss = $sr['ok'] ? (array) ( $sr['data']['data']['sectors'] ?? array() ) : array();
	$pl = array( 'hero' => 'Đầu trang', 'tab' => 'Đầu tab Ôn thi', 'sticky' => 'Thanh dính trên điện thoại' );
	$pct = static fn ( $a, $b ) => $b > 0 ? round( 100 * $a / $b, 1 ) . '%' : '–';
	?>
	<div class="border border-slate-300 rounded-xl bg-white" id="khoi-trang-tin">
		<div class="p-3">
			<h3 class="font-black text-ink">Khối "Gói ôn thi kỳ này" trên trang tin</h3>
			<p class="text-xs text-ink-muted">Tự hiện ở mọi tin có đề ôn (đề riêng, đề bám danh mục, thi thử 2 phần, đề viết, sách), mọi ngành; giá và ngành lấy cùng nguồn trang Gói ôn thi. Tin chưa có đề: ô "Báo tôi khi có đề" (chuông khi đề lên, không gửi email). Đơn mua từ khối ghi nguồn tin_hero / tin_tab / tin_sticky.</p>
		</div>
		<?php if ( ! $r['ok'] ) : ?>
			<p class="px-3 pb-3 text-sm text-red-700">Chưa tải được: <?php echo esc_html( cvc_admin_error_message( $r ) ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="p-3 grid gap-3 text-xs">
				<?php wp_nonce_field( 'cvc_admin_tin_offer' ); ?>
				<input type="hidden" name="action" value="cvc_admin_tin_offer">
				<div class="flex flex-wrap gap-4">
					<label class="flex items-center gap-1.5 font-bold"><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $c['enabled'] ) ); ?>> Bật khối trên trang tin</label>
					<?php foreach ( $pl as $k => $lb ) : ?><label class="flex items-center gap-1.5"><input type="checkbox" name="places[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $c['places'][ $k ] ) ); ?>> <?php echo esc_html( $lb ); ?></label><?php endforeach; ?>
					<label class="flex items-center gap-1.5"><input type="checkbox" name="waitlist" value="1" <?php checked( ! empty( $c['waitlist'] ) ); ?>> Ô "Báo tôi khi có đề"</label>
				</div>
				<div class="flex flex-wrap gap-4 items-end">
					<label class="flex items-center gap-1.5"><input type="checkbox" name="learners" value="1" <?php checked( ! empty( $c['learners'] ) ); ?>> Hiện "N người đang ôn kỳ này"</label>
					<label class="font-bold">khi từ (người, 30 ngày)<input type="number" min="1" max="500" class="w-24 border border-slate-300 rounded px-2 py-1 ml-1 text-sm" name="learners_min" value="<?php echo (int) ( $c['learners_min'] ?? 10 ); ?>"></label>
				</div>
				<fieldset class="border border-slate-300 rounded-lg p-2 grid gap-2">
					<legend class="px-1 font-black text-sm">Theo ngành</legend>
					<?php foreach ( $ss as $s ) : $k = (string) ( $s['key'] ?? '' ); ?>
						<div class="grid sm:grid-cols-4 gap-2 items-center">
							<label class="flex items-center gap-1.5 font-bold"><input type="checkbox" name="sectors_off[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) ( $c['sectors_off'] ?? array() ), true ) ); ?>> Tắt ở ngành <?php echo esc_html( (string) ( $s['name'] ?? $k ) ); ?></label>
							<input class="sm:col-span-3 w-full border border-slate-300 rounded px-2 py-1 text-sm" name="taglines[<?php echo esc_attr( $k ); ?>]" maxlength="160" placeholder="Câu chào dưới tiêu đề khối (để trống: không có)" value="<?php echo esc_attr( (string) ( $c['taglines'][ $k ] ?? '' ) ); ?>">
						</div>
					<?php endforeach; ?>
				</fieldset>
				<label class="font-bold">Tắt ở từng tin (mã tin, cách nhau bằng dấu phẩy)<input class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="rids_off" value="<?php echo esc_attr( implode( ', ', array_map( 'intval', (array) ( $c['rids_off'] ?? array() ) ) ) ); ?>"></label>
				<?php if ( $can ) : ?><div><button type="submit" class="px-3 py-1.5 rounded-lg bg-acc hover:bg-acc-deep text-white font-black text-sm">Lưu khối trang tin</button></div><?php endif; ?>
			</form>
			<?php foreach ( array( 'places' => 'Theo chỗ hiện', 'sectors' => 'Theo ngành' ) as $fk => $fl ) : ?>
				<div class="px-3 pb-3 overflow-x-auto">
					<p class="font-bold text-xs mb-1"><?php echo esc_html( $fl . ' · ' . (int) ( $f['days'] ?? 30 ) . ' ngày' ); ?></p>
					<table class="w-full text-xs">
						<thead><tr class="text-left bg-slate-50"><th class="p-2"></th><th class="p-2">Xem khối</th><th class="p-2">Bấm</th><th class="p-2">Tạo đơn</th><th class="p-2">Đã trả</th><th class="p-2">Doanh thu</th><th class="p-2">Xem → trả</th></tr></thead>
						<tbody>
						<?php foreach ( (array) ( $f[ $fk ] ?? array() ) as $x ) : ?>
							<tr class="border-t border-slate-200"><td class="p-2 font-bold"><?php echo esc_html( (string) $x['label'] ); ?></td><td class="p-2"><?php echo (int) $x['views']; ?></td><td class="p-2"><?php echo (int) $x['clicks']; ?></td><td class="p-2"><?php echo (int) $x['orders']; ?></td><td class="p-2"><?php echo (int) $x['paid']; ?></td><td class="p-2"><?php echo esc_html( number_format( (float) $x['revenue'], 0, ',', '.' ) ); ?> ₫</td><td class="p-2"><?php echo esc_html( $pct( (int) $x['paid'], (int) $x['views'] ) ); ?></td></tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
	<?php
}

/** 01/01/2027: mua nhóm (% giảm/người, số người) + combo Vé + sách (% giảm sách). */
function cvc_admin_handle_pkg_offers(): void {
	check_admin_referer( 'cvc_admin_pkg_offers' );
	$token = cvc_admin_require_staff();
	$back  = cvc_admin_url( 'thu-phi' ) . '#mua-nhom';
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền sửa mục này.' );
		return;
	}
	$body = array();
	foreach ( array( 'group_pct', 'group_min', 'group_max', 'combo_pct' ) as $k ) {
		$body[ $k ] = absint( $_POST[ $k ] ?? 0 );
	}
	$result = ( new CVC_Api_Client( null, 30 ) )->put( '/api/admin/package-offers', $body, $token );
	if ( function_exists( 'cvc_paywall_flush' ) ) {
		cvc_paywall_flush();
	}
	cvc_admin_redirect( $back, $result['ok'] ? 'success' : 'error', $result['ok'] ? (string) ( $result['data']['message'] ?? 'Đã lưu.' ) : cvc_admin_error_message( $result ) );
}

/** 01/01/2027: Ngành gói ôn (phương án C) – tên, mô tả, màu, biểu tượng, từ khóa nhận tin, thứ tự, ẩn; thêm / xóa ngành tự thêm. */
function cvc_admin_handle_sectors(): void {
	check_admin_referer( 'cvc_admin_sectors' );
	$token = cvc_admin_require_staff();
	$back  = cvc_admin_url( 'thu-phi' ) . '#nganh-goi';
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền sửa ngành gói ôn.' );
		return;
	}
	$rows = array();
	foreach ( (array) wp_unslash( $_POST['s'] ?? array() ) as $k => $v ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$k = sanitize_key( (string) $k );
		if ( 'new' === $k ) {
			$k = sanitize_key( (string) ( $v['key'] ?? '' ) );
			if ( '' === $k ) {
				continue;
			}
		}
		$v          = (array) $v;
		$rows[ $k ] = array(
			'name'     => sanitize_text_field( (string) ( $v['name'] ?? '' ) ),
			'title'    => sanitize_text_field( (string) ( $v['title'] ?? '' ) ),
			'tagline'  => sanitize_text_field( (string) ( $v['tagline'] ?? '' ) ),
			'icon'     => sanitize_key( (string) ( $v['icon'] ?? '' ) ),
			'color'    => sanitize_hex_color( (string) ( $v['color'] ?? '' ) ) ?? '',
			'keywords' => sanitize_textarea_field( (string) ( $v['keywords'] ?? '' ) ),
			'order'    => absint( $v['order'] ?? 0 ) ?: null,
			'hidden'   => ! empty( $v['hidden'] ),
			'delete'   => ! empty( $v['delete'] ),
		);
	}
	$result = ( new CVC_Api_Client( null, 30 ) )->put( '/api/admin/package-sectors', array( 'sectors' => $rows ), $token );
	if ( function_exists( 'cvc_paywall_flush' ) ) {
		cvc_paywall_flush();
	}
	cvc_admin_redirect( $back, $result['ok'] ? 'success' : 'error', $result['ok'] ? (string) ( $result['data']['message'] ?? 'Đã lưu.' ) : cvc_admin_error_message( $result ) );
}

/** Ngành gói ôn + danh sách đăng ký chờ Gói chuyên sâu. */
function cvc_admin_render_sectors(): void {
	$res = cvc_admin_api_get( '/api/admin/package-sectors' );
	$can = cvc_admin_can( 'settings.update' );
	?>
	<div class="border border-slate-300 rounded-xl bg-white" id="nganh-goi">
		<div class="p-3">
			<h3 class="font-black text-ink">Ngành gói ôn (trang /goi-on-thi/{ngành}/)</h3>
			<p class="text-xs text-ink-muted">Mỗi tin tự vào một ngành theo tên tin + cơ quan: Ban QLDA → Đất đai → Giáo viên → ngành tự thêm → Gói chung. Từ khóa cách nhau bằng dấu phẩy, không phân biệt hoa thường, khớp nguyên cụm. Ban QLDA và Đất đai nối với nhóm tin có giá riêng (Vé riêng, không nằm trong gói 30/90/365). Ngành tự thêm dùng gói 30/90/365 như Gói chung. Màu dạng #rrggbb, biểu tượng là tên Font Awesome (VD fa-user-nurse). Kiểm cách xếp: lệnh chỉ đọc <code>nganh-goi-xem</code>.</p>
		</div>
		<?php if ( ! $res['ok'] ) : ?>
			<p class="px-3 pb-3 text-sm text-red-700">Chưa tải được: <?php echo esc_html( cvc_admin_error_message( $res ) ); ?></p>
		<?php else : $list = (array) ( $res['data']['data']['sectors'] ?? array() ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="p-3 grid gap-3 text-xs">
				<?php wp_nonce_field( 'cvc_admin_sectors' ); ?>
				<input type="hidden" name="action" value="cvc_admin_sectors">
				<?php foreach ( array_merge( $list, array( array( 'key' => 'new', 'name' => '', 'title' => '', 'tagline' => '', 'icon' => 'fa-briefcase', 'color' => '#334155', 'keywords' => array(), 'order' => 80, 'hidden' => false, 'builtin' => false, 'open_count' => 0 ) ) ) as $s ) : $k = (string) $s['key']; $n = 'new' === $k; ?>
					<fieldset class="border border-slate-300 rounded-lg p-2 grid gap-2 sm:grid-cols-4">
						<legend class="px-1 font-black text-sm"><?php echo $n ? '+ Thêm ngành mới' : esc_html( (string) $s['name'] . ' (' . $k . ') · ' . (int) ( $s['open_count'] ?? 0 ) . ' tin đang mở' ); ?></legend>
						<?php if ( $n ) : ?><label class="font-bold">Mã ngành (chữ thường, gạch nối)<input class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="s[new][key]" pattern="[a-z][a-z0-9-]{1,30}" placeholder="y-te"></label><?php endif; ?>
						<label class="font-bold">Tên ngắn<input class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="s[<?php echo esc_attr( $k ); ?>][name]" maxlength="40" value="<?php echo esc_attr( (string) $s['name'] ); ?>"></label>
						<label class="font-bold sm:col-span-2">Tên đầy đủ<input class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="s[<?php echo esc_attr( $k ); ?>][title]" maxlength="120" value="<?php echo esc_attr( (string) $s['title'] ); ?>"></label>
						<label class="font-bold sm:col-span-4">Mô tả dưới tiêu đề<input class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="s[<?php echo esc_attr( $k ); ?>][tagline]" maxlength="300" value="<?php echo esc_attr( (string) $s['tagline'] ); ?>"></label>
						<?php if ( 'chung' !== $k ) : ?><label class="font-bold sm:col-span-4">Từ khóa nhận tin<input class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="s[<?php echo esc_attr( $k ); ?>][keywords]" value="<?php echo esc_attr( implode( ', ', (array) $s['keywords'] ) ); ?>"></label><?php endif; ?>
						<label class="font-bold">Màu<input type="color" class="w-full h-8 border border-slate-300 rounded mt-1" name="s[<?php echo esc_attr( $k ); ?>][color]" value="<?php echo esc_attr( (string) $s['color'] ); ?>"></label>
						<label class="font-bold">Biểu tượng<input class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="s[<?php echo esc_attr( $k ); ?>][icon]" value="<?php echo esc_attr( (string) $s['icon'] ); ?>"></label>
						<label class="font-bold">Thứ tự (1–99)<input type="number" min="1" max="99" class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="s[<?php echo esc_attr( $k ); ?>][order]" value="<?php echo (int) ( $s['order'] ?? 50 ); ?>"></label>
						<div class="flex flex-col gap-1 justify-end">
							<?php if ( 'chung' !== $k && ! $n ) : ?><label class="flex items-center gap-1.5 font-bold"><input type="checkbox" name="s[<?php echo esc_attr( $k ); ?>][hidden]" value="1" <?php checked( ! empty( $s['hidden'] ) ); ?>> Ẩn ngành</label><?php endif; ?>
							<?php if ( empty( $s['builtin'] ) && ! $n ) : ?><label class="flex items-center gap-1.5 font-bold text-red-700"><input type="checkbox" name="s[<?php echo esc_attr( $k ); ?>][delete]" value="1"> Xóa ngành</label><?php endif; ?>
							<?php if ( ! $n ) : ?><a class="text-acc underline" href="<?php echo esc_url( home_url( '/goi-on-thi/' . $k . '/' ) ); ?>" target="_blank" rel="noopener">Xem trang</a><?php endif; ?>
						</div>
					</fieldset>
				<?php endforeach; ?>
				<?php if ( $can ) : ?><div><button type="submit" class="px-3 py-1.5 rounded-lg bg-acc hover:bg-acc-deep text-white font-black text-sm">Lưu ngành gói ôn</button></div><?php endif; ?>
			</form>
		<?php endif; ?>
	</div>
	<?php $of = $res['ok'] ? (array) ( $res['data']['data']['offers'] ?? array() ) : array(); ?>
	<?php if ( $of ) : ?>
	<div class="border border-slate-300 rounded-xl bg-white" id="mua-nhom">
		<div class="p-3">
			<h3 class="font-black text-ink">Mua nhóm và combo Vé + sách</h3>
			<p class="text-xs text-ink-muted">Mua nhóm: một người trả cho cả nhóm (cùng một gói 30/90/365 hoặc cùng một Vé), mỗi chỗ giảm theo %, không cộng dồn với giảm giá hẹn giờ; thanh toán xong sinh mã từng chỗ, bạn trong nhóm nhập mã ở /goi-on-thi/. Để 0% là tắt. Combo: mua Vé cùng đơn với sách của chính tin đó thì sách giảm theo % (không cộng dồn với "trọn bộ" / "người có gói", lấy mức cao hơn).</p>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="p-3 grid gap-2 sm:grid-cols-5 text-xs items-end">
			<?php wp_nonce_field( 'cvc_admin_pkg_offers' ); ?>
			<input type="hidden" name="action" value="cvc_admin_pkg_offers">
			<label class="font-bold">Giảm mua nhóm (%/người)<input type="number" min="0" max="50" class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="group_pct" value="<?php echo (int) ( $of['group_pct'] ?? 15 ); ?>"></label>
			<label class="font-bold">Nhóm từ (người)<input type="number" min="2" max="10" class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="group_min" value="<?php echo (int) ( $of['group_min'] ?? 2 ); ?>"></label>
			<label class="font-bold">Tối đa (người)<input type="number" min="2" max="30" class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="group_max" value="<?php echo (int) ( $of['group_max'] ?? 10 ); ?>"></label>
			<label class="font-bold">Combo: sách giảm (%)<input type="number" min="0" max="90" class="w-full border border-slate-300 rounded px-2 py-1 mt-1 text-sm" name="combo_pct" value="<?php echo (int) ( $of['combo_pct'] ?? 20 ); ?>"></label>
			<?php if ( $can ) : ?><div><button type="submit" class="px-3 py-1.5 rounded-lg bg-acc hover:bg-acc-deep text-white font-black text-sm">Lưu</button></div><?php endif; ?>
		</form>
	</div>
	<?php endif; ?>
	<?php cvc_admin_render_tin_offer( $can ); ?>
	<?php $wl = cvc_admin_api_get( '/api/admin/package-waitlist' ); $rows = $wl['ok'] ? (array) ( $wl['data']['data'] ?? array() ) : array(); ?>
	<div class="border border-slate-300 rounded-xl bg-white" id="dang-ky-cho">
		<div class="p-3">
			<h3 class="font-black text-ink">Đăng ký chờ Gói chuyên sâu (<?php echo count( $rows ); ?>)</h3>
			<p class="text-xs text-ink-muted">Người học ghi danh chờ khi kỳ thi chưa có chuyên gia (chưa thu tiền). Khi mở bán (bật "mở" ở Giá riêng theo tin), hệ thống tự báo những người này (chuông + email).</p>
		</div>
		<?php if ( $rows ) : ?>
			<div class="overflow-x-auto"><table class="w-full text-xs">
				<thead><tr class="text-left bg-slate-50"><th class="p-2">Ngày</th><th class="p-2">Người</th><th class="p-2">Tin</th><th class="p-2">Gói</th></tr></thead>
				<tbody>
				<?php foreach ( $rows as $w ) : ?>
					<tr class="border-t border-slate-200"><td class="p-2"><?php echo esc_html( substr( (string) $w['created_at'], 0, 16 ) ); ?></td><td class="p-2"><?php echo esc_html( (string) $w['name'] . ' · ' . (string) $w['email'] ); ?></td><td class="p-2">#<?php echo (int) $w['recruitment_id']; ?> <?php echo esc_html( (string) $w['title'] ); ?></td><td class="p-2"><?php echo esc_html( (string) $w['kind_label'] ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		<?php else : ?>
			<p class="px-3 pb-3 text-xs text-ink-muted"><?php echo $wl['ok'] ? 'Chưa có ai đăng ký chờ.' : esc_html( 'Chưa tải được: ' . cvc_admin_error_message( $wl ) ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

function cvc_admin_handle_promo(): void {
	check_admin_referer( 'cvc_admin_promo' );
	$token = cvc_admin_require_staff();
	$back  = cvc_admin_url( 'thu-phi' ) . '#giam-gia';
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền đổi giá.' );
		return;
	}
	$id  = absint( $_POST['id'] ?? 0 );
	$api = new CVC_Api_Client( null, 30 );
	if ( $id && ! empty( $_POST['remove'] ) ) {
		$result = $api->delete( '/api/admin/promotions/' . $id, $token );
	} else {
		$kind  = 'amount' === ( $_POST['kind'] ?? '' ) ? 'amount' : 'percent';
		$value = preg_replace( '/[^\d]/', '', (string) wp_unslash( $_POST['value'] ?? '' ) );
		$body  = array(
			'name'      => sanitize_text_field( wp_unslash( (string) ( $_POST['name'] ?? '' ) ) ),
			'label'     => sanitize_text_field( wp_unslash( (string) ( $_POST['label'] ?? '' ) ) ),
			'kind'      => $kind,
			'value'     => '' === $value ? 0 : (int) $value,
			'targets'   => array_values( array_map( 'sanitize_key', (array) wp_unslash( $_POST['targets'] ?? array() ) ) ),
			'starts_at' => sanitize_text_field( wp_unslash( (string) ( $_POST['starts_at'] ?? '' ) ) ),
			'ends_at'   => sanitize_text_field( wp_unslash( (string) ( $_POST['ends_at'] ?? '' ) ) ),
			'active'    => ! empty( $_POST['active'] ),
			'note'      => sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ),
		);
		$result = $id ? $api->put( '/api/admin/promotions/' . $id, $body, $token ) : $api->post( '/api/admin/promotions', $body, $token );
	}
	if ( function_exists( 'cvc_paywall_flush' ) ) {
		cvc_paywall_flush();
	}
	cvc_admin_redirect( $back, $result['ok'] ? 'success' : 'error', $result['ok'] ? (string) ( $result['data']['message'] ?? 'Đã lưu.' ) : cvc_admin_error_message( $result ) );
}

function cvc_admin_handle_pkg(): void {
	check_admin_referer( 'cvc_admin_pkg' );
	$token = cvc_admin_require_staff();
	$key   = sanitize_key( (string) ( $_POST['key'] ?? '' ) );
	$back  = cvc_admin_url( 'thu-phi' ) . '#noi-dung-goi';
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền sửa nội dung gói.' );
		return;
	}
	$api = new CVC_Api_Client( null, 30 );
	if ( ! empty( $_POST['reset'] ) ) {
		$result = $api->delete( '/api/admin/packages/' . $key, $token );
	} else {
		$txt    = static fn ( string $k ) => sanitize_text_field( wp_unslash( (string) ( $_POST[ $k ] ?? '' ) ) );
		$result = $api->put(
			'/api/admin/packages/' . $key,
			array(
				'title'       => $txt( 'title' ),
				'tag'         => $txt( 'tag' ),
				'badge'       => $txt( 'badge' ),
				'description' => $txt( 'description' ),
				'features'    => sanitize_textarea_field( wp_unslash( (string) ( $_POST['features'] ?? '' ) ) ),
				'cta'         => $txt( 'cta' ),
				'note'        => sanitize_textarea_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ),
				'hidden'      => ! empty( $_POST['hidden'] ),
			),
			$token
		);
	}
	if ( function_exists( 'cvc_paywall_flush' ) ) {
		cvc_paywall_flush();
	}
	cvc_admin_redirect( $back . '-' . $key, $result['ok'] ? 'success' : 'error', $result['ok'] ? (string) ( $result['data']['message'] ?? 'Đã lưu.' ) : cvc_admin_error_message( $result ) );
}

/** Một biểu mẫu chương trình giảm giá (sửa / tạo mới). */
function cvc_admin_promo_form( array $p, array $products, bool $can ): void {
	$new  = empty( $p['id'] );
	$tg   = (array) ( $p['targets'] ?? array() );
	$kind = (string) ( $p['kind'] ?? 'percent' );
	$in   = 'w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 text-sm';
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-3 p-3 text-xs">
		<?php wp_nonce_field( 'cvc_admin_promo' ); ?>
		<input type="hidden" name="action" value="cvc_admin_promo">
		<?php if ( ! $new ) : ?><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><?php endif; ?>
		<div class="grid gap-2 sm:grid-cols-2">
			<label class="font-bold">Tên chương trình (quản trị)<input class="<?php echo esc_attr( $in ); ?>" name="name" maxlength="120" required placeholder="VD: Ưu đãi Tết 2027" value="<?php echo esc_attr( (string) ( $p['name'] ?? '' ) ); ?>"></label>
			<label class="font-bold">Nhãn hiện cho học viên<input class="<?php echo esc_attr( $in ); ?>" name="label" maxlength="60" placeholder="để trống = dùng tên chương trình" value="<?php echo esc_attr( (string) ( $p['label'] ?? '' ) ); ?>"></label>
		</div>
		<div class="grid gap-2 grid-cols-2 sm:grid-cols-4">
			<label class="font-bold">Kiểu giảm
				<select class="<?php echo esc_attr( $in ); ?>" name="kind">
					<option value="percent" <?php selected( $kind, 'percent' ); ?>>Theo % giá gói</option>
					<option value="amount" <?php selected( $kind, 'amount' ); ?>>Theo số tiền (₫)</option>
				</select>
			</label>
			<label class="font-bold">Mức giảm<input class="<?php echo esc_attr( $in ); ?> tabular-nums" name="value" inputmode="numeric" required placeholder="20 (%) hoặc 50.000 (₫)" value="<?php echo isset( $p['value'] ) ? esc_attr( 'amount' === $kind ? number_format( (int) $p['value'], 0, ',', '.' ) : (string) (int) $p['value'] ) : ''; ?>"></label>
			<label class="font-bold">Bắt đầu (giờ VN)<input type="datetime-local" class="<?php echo esc_attr( $in ); ?>" name="starts_at" value="<?php echo esc_attr( (string) ( $p['starts_at'] ?? '' ) ); ?>"></label>
			<label class="font-bold">Kết thúc (giờ VN)<input type="datetime-local" class="<?php echo esc_attr( $in ); ?>" name="ends_at" value="<?php echo esc_attr( (string) ( $p['ends_at'] ?? '' ) ); ?>"></label>
		</div>
		<fieldset>
			<legend class="font-bold mb-1">Áp cho gói</legend>
			<div class="flex flex-wrap gap-x-4 gap-y-1.5">
				<?php foreach ( $products as $pr ) : ?>
					<label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="targets[]" value="<?php echo esc_attr( (string) $pr['key'] ); ?>" class="accent-acc-2" <?php checked( in_array( $pr['key'], $tg, true ) ); ?>> <?php echo esc_html( (string) $pr['label'] ); ?></label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<div class="flex flex-wrap items-center gap-x-4 gap-y-2">
			<label class="flex items-center gap-1.5 font-bold text-sm"><input type="checkbox" name="active" value="1" class="accent-acc-2" <?php checked( ! empty( $p['active'] ) ); ?>> Bật (chạy trong khung giờ đã đặt)</label>
			<input class="flex-1 min-w-[180px] border border-slate-300 rounded-lg px-2 py-1.5" name="note" maxlength="300" placeholder="Ghi chú nội bộ" value="<?php echo esc_attr( (string) ( $p['note'] ?? '' ) ); ?>">
			<?php if ( $can ) : ?>
				<button type="submit" class="px-3 py-1.5 rounded-lg bg-acc hover:bg-acc-deep text-white font-black text-sm"><?php echo $new ? 'Tạo chương trình' : 'Lưu'; ?></button>
				<?php if ( ! $new ) : ?><button type="submit" name="remove" value="1" class="px-3 py-1.5 rounded-lg border border-red-300 text-red-700 font-bold text-sm" onclick="return confirm('Xóa chương trình này? Đơn đã tạo giữ số tiền cũ.');">Xóa</button><?php endif; ?>
			<?php endif; ?>
		</div>
	</form>
	<?php
}

function cvc_admin_render_packages(): void {
	$res = cvc_admin_api_get( '/api/admin/packages' );
	if ( ! $res['ok'] ) {
		echo '<p class="text-sm text-red-700">Chưa tải được chương trình giảm giá / nội dung gói: ' . esc_html( cvc_admin_error_message( $res ) ) . '</p>';
		return;
	}
	$d        = (array) ( $res['data']['data'] ?? array() );
	$can      = cvc_admin_can( 'settings.update' );
	$products = (array) ( $d['products'] ?? array() );
	$labels   = array_column( $products, 'label', 'key' );
	$st       = array(
		'running'   => array( 'Đang áp dụng', 'bg-emerald-100 text-emerald-800 border-emerald-300' ),
		'scheduled' => array( 'Chờ tới giờ bắt đầu', 'bg-amber-50 text-amber-800 border-amber-300' ),
		'ended'     => array( 'Đã hết hạn', 'bg-slate-100 text-slate-600 border-slate-300' ),
		'off'       => array( 'Đang tắt', 'bg-slate-100 text-slate-600 border-slate-300' ),
	);
	$vn = static function ( $s ): string {
		$d = $s ? DateTime::createFromFormat( 'Y-m-d\\TH:i', (string) $s ) : false;

		return $d ? $d->format( 'H:i d/m/Y' ) : '';
	};
	?>
	<?php cvc_admin_render_sectors(); // 01/01/2027 ?>
	<div class="border border-slate-300 rounded-xl bg-white" id="giam-gia">
		<div class="p-3">
			<h3 class="font-black text-ink">Chương trình giảm giá</h3>
			<p class="text-xs text-ink-muted">Giảm theo % (1–90) hoặc số tiền cho các gói đã chọn, tự bắt đầu và tự kết thúc theo giờ Việt Nam (để trống = không giới hạn phía đó). Nhiều chương trình cùng áp một gói thì lấy mức giảm lớn nhất. Không cộng dồn với "Vé thứ 2 giảm 30%": người mua được mức lợi hơn. Giá sau giảm không dưới <?php echo esc_html( number_format( (int) ( $d['min_price'] ?? 10000 ), 0, ',', '.' ) ); ?> ₫. Trang Gói ôn thi hiện giá gạch, mức giảm và giờ kết thúc thật; đơn đã tạo giữ số tiền cũ. Gói chuyên sâu giảm giá thì thù lao chuyên gia tính trên số tiền thực thu (công thức hiện có).</p>
			<p class="text-xs text-ink-muted mt-1">Giờ máy chủ (VN) lúc tải trang: <?php echo esc_html( str_replace( 'T', ' ', (string) ( $d['now_vn'] ?? '' ) ) ); ?></p>
		</div>
		<?php foreach ( (array) ( $d['promotions'] ?? array() ) as $p ) : $s = $st[ $p['status'] ] ?? $st['off']; ?>
			<details class="border-t border-slate-300" <?php echo 'running' === $p['status'] || 'scheduled' === $p['status'] ? 'open' : ''; ?>>
				<summary class="px-3 py-2 cursor-pointer text-sm flex flex-wrap items-center gap-2">
					<b>#<?php echo (int) $p['id']; ?> <?php echo esc_html( (string) $p['name'] ); ?></b>
					<span class="px-2 py-0.5 rounded-full border text-[11px] font-bold <?php echo esc_attr( $s[1] ); ?>"><?php echo esc_html( $s[0] ); ?></span>
					<span class="text-ink-2">−<?php echo esc_html( 'percent' === $p['kind'] ? (int) $p['value'] . '%' : number_format( (int) $p['value'], 0, ',', '.' ) . ' ₫' ); ?></span>
					<span class="text-xs text-ink-muted"><?php echo esc_html( ( $p['starts_at'] ? 'từ ' . $vn( $p['starts_at'] ) : 'từ khi bật' ) . ' · ' . ( $p['ends_at'] ? 'đến ' . $vn( $p['ends_at'] ) : 'không hẹn ngày hết' ) . ' · ' . implode( ', ', array_map( static fn ( $k ) => $labels[ $k ] ?? $k, (array) $p['targets'] ) ) ); ?></span>
				</summary>
				<?php cvc_admin_promo_form( (array) $p, $products, $can ); ?>
			</details>
		<?php endforeach; ?>
		<?php if ( $can ) : ?>
			<details class="border-t-2 border-slate-300" <?php echo empty( $d['promotions'] ) ? 'open' : ''; ?>>
				<summary class="px-3 py-2 cursor-pointer text-sm font-bold">+ Tạo chương trình giảm giá mới</summary>
				<?php cvc_admin_promo_form( array( 'active' => false ), $products, true ); ?>
			</details>
		<?php endif; ?>
	</div>

	<div class="border border-slate-300 rounded-xl bg-white" id="noi-dung-goi">
		<div class="p-3">
			<h3 class="font-black text-ink">Nội dung gói trên trang Gói ôn thi</h3>
			<p class="text-xs text-ink-muted">Sửa chữ hiển thị của từng gói: tên, nhãn nhỏ, dải nổi bật, mô tả, quyền lợi (mỗi dòng một ý), chữ trên nút, ghi chú nhỏ. Viết <code>**chữ**</code> để in đậm; <code>{ai}</code> = số lượt AI chấm kèm gói, <code>{days}</code> = số ngày. Chỉ đổi phần hiển thị, không đổi quyền lợi thật của gói và tên dòng đơn hàng: khi đổi quyền lợi thật cần sửa cả cách tính trên máy chủ và Điều khoản. Ẩn gói = không hiện trên trang (vẫn mua được ở chỗ khác, VD Vé trên trang tin).</p>
		</div>
		<?php foreach ( $products as $pr ) : $c = (array) $pr['content']; $k = (string) $pr['key']; ?>
			<details class="border-t border-slate-300" id="noi-dung-goi-<?php echo esc_attr( $k ); ?>">
				<summary class="px-3 py-2 cursor-pointer text-sm"><b><?php echo esc_html( (string) $pr['label'] ); ?></b> <small class="text-ink-muted"><?php echo esc_html( ( ! empty( $c['custom'] ) ? 'đã sửa' : 'mặc định' ) . ( ! empty( $c['hidden'] ) ? ' · đang ẩn' : '' ) ); ?></small></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-2 sm:grid-cols-2 p-3 text-xs">
					<?php wp_nonce_field( 'cvc_admin_pkg' ); ?>
					<input type="hidden" name="action" value="cvc_admin_pkg"><input type="hidden" name="key" value="<?php echo esc_attr( $k ); ?>">
					<label class="font-bold">Tên gói<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 text-sm" name="title" maxlength="120" value="<?php echo esc_attr( (string) $c['title'] ); ?>"></label>
					<label class="font-bold">Nhãn nhỏ phía trên<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 text-sm" name="tag" maxlength="80" value="<?php echo esc_attr( (string) $c['tag'] ); ?>"></label>
					<label class="font-bold">Dải nổi bật (để trống = không có)<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 text-sm" name="badge" maxlength="60" value="<?php echo esc_attr( (string) $c['badge'] ); ?>"></label>
					<label class="font-bold">Chữ trên nút<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 text-sm" name="cta" maxlength="60" value="<?php echo esc_attr( (string) $c['cta'] ); ?>"></label>
					<label class="font-bold sm:col-span-2">Mô tả ngắn<input class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 text-sm" name="description" maxlength="400" value="<?php echo esc_attr( (string) $c['description'] ); ?>"></label>
					<label class="font-bold">Quyền lợi (mỗi dòng một ý, tối đa 8)<textarea class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 text-sm" name="features" rows="5"><?php echo esc_textarea( implode( "\n", (array) $c['features'] ) ); ?></textarea></label>
					<label class="font-bold">Ghi chú nhỏ dưới gói<textarea class="w-full border border-slate-300 rounded-lg px-2 py-1.5 mt-1 text-sm" name="note" rows="5" maxlength="500"><?php echo esc_textarea( (string) $c['note'] ); ?></textarea></label>
					<div class="sm:col-span-2 flex flex-wrap items-center gap-3">
						<label class="flex items-center gap-1.5 font-bold text-sm"><input type="checkbox" name="hidden" value="1" class="accent-acc-2" <?php checked( ! empty( $c['hidden'] ) ); ?>> Ẩn gói này trên trang Gói ôn thi</label>
						<?php if ( $can ) : ?>
							<button type="submit" class="px-3 py-1.5 rounded-lg bg-acc hover:bg-acc-deep text-white font-black text-sm">Lưu nội dung</button>
							<?php if ( ! empty( $c['custom'] ) ) : ?><button type="submit" name="reset" value="1" class="px-3 py-1.5 rounded-lg border border-slate-300 font-bold text-sm" onclick="return confirm('Trả gói này về nội dung mặc định?');">Về mặc định</button><?php endif; ?>
							<a class="text-acc underline" href="<?php echo esc_url( home_url( 'qlda' === substr( $k, 0, 4 ) ? '/goi-on-thi/ban-qlda/' : '/goi-on-thi/chung/#goi' ) ); ?>" target="_blank" rel="noopener">Xem trên trang</a>
						<?php endif; ?>
					</div>
				</form>
			</details>
		<?php endforeach; ?>
	</div>
	<?php
}
