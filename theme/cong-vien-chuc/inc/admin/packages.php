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
							<a class="text-acc underline" href="<?php echo esc_url( home_url( 'qlda' === substr( $k, 0, 4 ) ? '/goi-on-thi/#ban-qlda' : '/goi-on-thi/#goi' ) ); ?>" target="_blank" rel="noopener">Xem trên trang</a>
						<?php endif; ?>
					</div>
				</form>
			</details>
		<?php endforeach; ?>
	</div>
	<?php
}
