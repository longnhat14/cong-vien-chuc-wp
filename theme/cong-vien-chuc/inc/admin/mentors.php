<?php
/**
 * Quản trị → Thu thập → Giáo viên góp ý (23/12/2026, M1): công tắc A (chấm video) / B (gọi 1-1), bảng giá, tỷ lệ chia,
 * duyệt hồ sơ giáo viên + hạng. API: GET /api/admin/mentors, POST /api/admin/mentors/{id}/review, PUT /api/admin/mentoring/config.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_amt_url( string $status = 'pending' ): string {
	$args = array( 'xem' => 'giao-vien-gop-y' );
	if ( 'pending' !== $status ) {
		$args['tt'] = $status;
	}
	return cvc_admin_url( 'thu-thap', null, $args );
}

function cvc_admin_render_mentors(): void {
	$status = sanitize_key( (string) ( $_GET['tt'] ?? 'pending' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$status = in_array( $status, array( 'pending', 'active', 'paused', 'rejected' ), true ) ? $status : 'pending';
	$res    = cvc_admin_api_get( '/api/admin/mentors', array( 'status' => $status ) );
	$data   = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$counts = (array) ( $data['counts'] ?? array() );
	$cfg    = (array) ( $data['config'] ?? array() );
	$tiers  = (array) ( $data['tiers'] ?? array() );
	$labels = array( 'pending' => 'Chờ duyệt', 'active' => 'Đang nhận lượt', 'paused' => 'Tạm dừng', 'rejected' => 'Từ chối' );
	$inp    = cvc_admin_input_class();
	?>
	<header>
		<h1 class="text-2xl font-black text-ink">Giáo viên góp ý bài tập giảng</h1>
		<p class="text-sm text-ink-muted">A = người tập gửi video để giáo viên chấm; B = gọi 1-1 qua Meet/Zoom. Người tập trả theo lượt. Nút chỉ hiện cho người tập khi: công tắc bật + cổng thanh toán đã cấu hình + có giáo viên đang nhận lượt đúng hạng, đúng môn-cấp. Nhân viên đăng nhập luôn xem trước được. Trang đăng ký cho giáo viên: <a class="underline" href="<?php echo esc_url( cvc_mt_url() ); ?>" target="_blank" rel="noopener">/dang-ky-giao-vien-gop-y/</a>. Kế hoạch: claude/ke-hoach-giao-vien-gop-y-tap-giang.md.</p>
	</header>
	<?php cvc_ingestion_tabs( 'giao-vien-gop-y' ); ?>
	<?php if ( ! $res['ok'] ) : ?>
		<div class="dz-card text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></div>
		<?php return; ?>
	<?php endif; ?>

	<?php if ( empty( $data['payment_ready'] ) ) : ?>
		<div class="dz-card text-sm bg-amber-50">Cổng thanh toán (SePay / VNPay) <b>chưa cấu hình</b> – bật công tắc cũng chưa hiện nút cho người tập.</div>
	<?php endif; ?>

	<?php if ( cvc_admin_can( 'settings.update' ) ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dz-card space-y-3 text-sm">
		<?php wp_nonce_field( 'cvc_admin_mtcfg' ); ?><input type="hidden" name="action" value="cvc_admin_mtcfg">
		<b class="text-base">Công tắc và giá</b>
		<div class="flex flex-wrap gap-4">
			<label class="flex items-center gap-2"><input type="checkbox" name="async_enabled" value="1" <?php checked( ! empty( $cfg['async_enabled'] ) ); ?>> Bật A – chấm video</label>
			<label class="flex items-center gap-2"><input type="checkbox" name="live_enabled" value="1" <?php checked( ! empty( $cfg['live_enabled'] ) ); ?>> Bật B – gọi 1-1</label>
			<label class="flex items-center gap-2"><input type="checkbox" name="panel_enabled" value="1" <?php checked( ! empty( $cfg['panel_enabled'] ) ); ?>> Bật B3 – hội đồng 3 giám khảo (giá = B × 3)</label>
			<label class="flex items-center gap-2"><input type="checkbox" name="coach_enabled" value="1" <?php checked( ! empty( $cfg['coach_enabled'] ) ); ?>> Bật C – thủ khoa hướng dẫn ôn vòng 1</label>
		</div>
		<label class="flex items-center gap-2 bg-amber-50 rounded-lg p-2"><input type="checkbox" name="recruit_enabled" value="1" <?php checked( ! empty( $cfg['recruit_enabled'] ) ); ?>> <span><b>Hiện tin tuyển cộng tác viên</b> (<a class="underline" href="<?php echo esc_url( function_exists( 'cvc_pr_url' ) ? cvc_pr_url() : home_url( '/tuyen-dung/cong-tac-vien-cong-vien-chuc/' ) ); ?>" target="_blank" rel="noopener">/tuyen-dung/cong-tac-vien-cong-vien-chuc/</a>) – thẻ nổi bật ở trang tuyển dụng, tin giáo viên, phòng tập giảng; bật/tắt tự báo Google<?php echo ! empty( $cfg['recruit_since'] ) ? ' · đăng từ ' . esc_html( (string) $cfg['recruit_since'] ) : ''; ?>.</span></label>
		<div class="overflow-x-auto"><table class="text-sm"><thead><tr><th class="text-left pr-3">Hạng</th><th class="text-left pr-3">A – chấm video (₫)</th><th class="text-left">B – gọi 1-1 (₫)</th></tr></thead><tbody>
		<?php foreach ( $tiers as $k => $l ) : ?>
			<tr><td class="pr-3 py-1"><?php echo esc_html( (string) $l ); ?></td>
				<td class="pr-3"><input type="number" min="10000" max="5000000" step="1000" name="prices[async][<?php echo esc_attr( $k ); ?>]" value="<?php echo (int) ( $cfg['prices']['async'][ $k ] ?? 0 ); ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:150px"></td>
				<td><input type="number" min="10000" max="5000000" step="1000" name="prices[live][<?php echo esc_attr( $k ); ?>]" value="<?php echo (int) ( $cfg['prices']['live'][ $k ] ?? 0 ); ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:150px"></td></tr>
		<?php endforeach; ?>
		</tbody></table></div>
		<div class="flex flex-wrap gap-4">
			<label>Giá C – buổi với thủ khoa (₫) <input type="number" min="10000" max="5000000" step="1000" name="coach_price" value="<?php echo (int) ( $cfg['prices']['coach']['thu_khoa'] ?? 299000 ); ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:130px"></label>
			<label>Giáo viên nhận (%) <input type="number" min="0" max="100" name="teacher_share" value="<?php echo (int) ( $cfg['teacher_share'] ?? 70 ); ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:90px"></label>
			<label>Hạn chấm video (giờ) <input type="number" min="12" max="168" name="review_hours" value="<?php echo (int) ( $cfg['review_hours'] ?? 48 ); ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:90px"></label>
			<label>Huỷ gọi 1-1 được hoàn tiền nếu trước (giờ) <input type="number" min="1" max="72" name="cancel_hours" value="<?php echo (int) ( $cfg['cancel_hours'] ?? 12 ); ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:90px"></label>
		</div>
		<p class="text-ink-muted">Giá ghi vào đơn lúc mua – đổi giá không ảnh hưởng đơn đã mua. Mỗi lần lưu có ghi nhật ký.</p>
		<button class="px-3 py-1.5 rounded-xl font-bold bg-acc text-white">Lưu cấu hình</button>
	</form>
	<?php endif; ?>

	<nav class="flex flex-wrap gap-2 text-sm">
		<?php foreach ( $labels as $k => $l ) : ?>
			<a href="<?php echo esc_url( cvc_amt_url( $k ) ); ?>" class="px-3 py-1.5 rounded-xl font-bold border <?php echo $k === $status ? 'bg-acc-soft text-acc border-acc-line' : 'bg-white text-ink-2 border-slate-300'; ?>"><?php echo esc_html( $l . ' (' . (int) ( $counts[ $k ] ?? 0 ) . ')' ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php if ( empty( $data['items'] ) ) : ?>
		<div class="dz-card text-sm text-ink-muted">Không có hồ sơ nào trong mục này.</div>
	<?php endif; ?>
	<?php foreach ( (array) ( $data['items'] ?? array() ) as $m ) : ?>
		<article class="dz-card space-y-2 text-sm">
			<div class="flex flex-wrap justify-between gap-2"><b class="text-base"><?php echo esc_html( (string) $m['full_name'] ); ?></b><span class="text-ink-muted">Gửi <?php echo esc_html( (string) $m['created'] ); ?> · tài khoản <?php echo esc_html( (string) $m['account_name'] . ' <' . (string) $m['account_email'] . '>' ); ?></span></div>
			<?php $is_tk = 'thu_khoa' === ( $m['role'] ?? 'giao_vien' ); $ach = (array) ( $m['achievement'] ?? array() ); ?>
			<p><b class="px-2 py-0.5 rounded-full text-xs <?php echo $is_tk ? 'bg-amber-100 text-amber-900' : 'bg-sky-100 text-sky-900'; ?>"><?php echo $is_tk ? 'Thủ khoa / điểm cao vòng 1' : 'Giáo viên'; ?></b> <?php echo esc_html( (string) $m['organization'] ); ?><?php echo ! empty( $m['google_email'] ) ? ' · Email Google: ' . esc_html( (string) $m['google_email'] ) : ''; ?></p>
			<?php if ( $is_tk ) : ?>
				<p class="bg-amber-50 rounded-lg p-2"><b><?php echo esc_html( (string) ( $m['title_label'] ?? '' ) ); ?></b> · <?php echo esc_html( (string) ( $ach['exam'] ?? '' ) . ' (' . (string) ( $ach['year'] ?? '' ) . ')' ); ?> · vị trí <?php echo esc_html( (string) ( $ach['position'] ?? '' ) ); ?><?php echo isset( $ach['rank'] ) ? ' · hạng ' . (int) $ach['rank'] : ''; ?><?php echo isset( $ach['score'] ) ? ' · ' . esc_html( (string) $ach['score'] ) . ' điểm' : ''; ?><?php echo isset( $ach['candidates'] ) ? ' · ' . (int) $ach['candidates'] . ' người dự thi' : ''; ?><?php echo isset( $ach['quota'] ) ? ' · chỉ tiêu ' . (int) $ach['quota'] : ''; ?><?php if ( ! empty( $ach['proof_url'] ) ) : ?> · <a class="underline" href="<?php echo esc_url( (string) $ach['proof_url'] ); ?>" target="_blank" rel="noopener nofollow">mở minh chứng ↗</a><?php endif; ?><br>Phần thi hướng dẫn: <?php echo esc_html( implode( ', ', (array) ( $ach['v1_parts'] ?? array() ) ) ); ?> · Phòng: <?php echo esc_html( (string) $m['meeting_url'] ); ?></p>
			<?php else : ?>
			<p>Đăng ký hạng: <b><?php echo esc_html( (string) ( $tiers[ $m['tier_requested'] ] ?? $m['tier_requested'] ) ); ?></b><?php echo ! empty( $m['tier_label'] ) ? ' · đã duyệt: <b>' . esc_html( (string) $m['tier_label'] ) . '</b>' : ''; ?> · Môn: <?php echo esc_html( implode( ', ', (array) $m['subject_labels'] ) ); ?> · Cấp: <?php echo esc_html( implode( ', ', array_map( static fn ( $l ) => 'th' === $l ? 'Tiểu học' : 'THCS', (array) $m['levels'] ) ) ); ?></p>
			<p>Nhận: <?php echo esc_html( implode( ', ', array_filter( array( ! empty( $m['accepts_async'] ) ? 'chấm video' : '', ! empty( $m['accepts_live'] ) ? 'gọi 1-1' : '' ) ) ) ); ?><?php if ( ! empty( $m['meeting_url'] ) ) : ?> · Phòng: <a class="underline" href="<?php echo esc_url( (string) $m['meeting_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) $m['meeting_url'] ); ?></a><?php endif; ?><?php echo null !== $m['rating'] ? ' · ' . esc_html( (string) $m['rating'] ) . '★ (' . (int) $m['rating_count'] . ' lượt)' : ''; ?></p>
			<?php endif; ?>
			<p class="text-ink-muted">Cam kết liêm chính: <?php echo ! empty( $m['committed_at'] ) ? 'đã tick đủ 5 mục' : 'chưa có'; ?> · Thỏa thuận: <?php echo ! empty( $m['agreement_signed_at'] ) ? 'đã ký (bản ' . esc_html( (string) $m['agreement_version'] ) . ')' : '<b>chưa ký</b>'; ?></p>
			<?php if ( ! empty( $m['bio'] ) ) : ?><p class="text-ink-2">Giới thiệu: <?php echo esc_html( (string) $m['bio'] ); ?></p><?php endif; ?>
			<p class="bg-amber-50 rounded-lg p-2">Minh chứng: <?php echo esc_html( (string) $m['evidence'] ); ?></p>
			<?php if ( ! empty( $m['review_note'] ) ) : ?><p class="text-ink-muted">Ghi chú: <?php echo esc_html( (string) $m['review_note'] ); ?></p><?php endif; ?>
			<?php if ( cvc_admin_can( 'recruitment.publish' ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex flex-wrap gap-2 items-center">
					<?php wp_nonce_field( 'cvc_admin_mt' ); ?><input type="hidden" name="action" value="cvc_admin_mt"><input type="hidden" name="id" value="<?php echo (int) $m['id']; ?>"><input type="hidden" name="tt" value="<?php echo esc_attr( $status ); ?>">
					<?php if ( in_array( $status, array( 'pending', 'rejected' ), true ) && empty( $m['agreement_signed_at'] ) ) : ?>
						<label class="flex items-center gap-1"><input type="checkbox" name="agreement_signed" value="1"> Đã ký thỏa thuận</label>
					<?php endif; ?>
					<?php if ( in_array( $status, array( 'pending', 'rejected' ), true ) && ! $is_tk ) : ?>
						<select name="tier" class="<?php echo esc_attr( $inp ); ?>" style="max-width:220px" aria-label="Hạng được duyệt">
							<?php foreach ( $tiers as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m['tier_requested'] === $k ); ?>><?php echo esc_html( (string) $l ); ?></option><?php endforeach; ?>
						</select>
					<?php endif; ?>
					<input type="text" name="note" placeholder="Ghi chú (gửi cho giáo viên)" class="<?php echo esc_attr( $inp ); ?>" style="max-width:360px">
					<?php if ( in_array( $status, array( 'pending', 'rejected' ), true ) ) : ?><button name="decision" value="approve" class="px-3 py-1.5 rounded-xl font-bold bg-emerald-600 text-white"><?php echo $is_tk ? 'Duyệt & kích hoạt' : 'Duyệt với hạng đã chọn'; ?></button><?php endif; ?>
					<?php if ( 'active' === $status ) : ?><button name="decision" value="pause" class="px-3 py-1.5 rounded-xl font-bold border border-amber-400 text-amber-800">Tạm dừng</button><?php endif; ?>
					<?php if ( 'paused' === $status ) : ?><button name="decision" value="resume" class="px-3 py-1.5 rounded-xl font-bold bg-emerald-600 text-white">Mở lại</button><?php endif; ?>
					<?php if ( 'rejected' !== $status ) : ?><button name="decision" value="reject" class="px-3 py-1.5 rounded-xl font-bold border border-red-300 text-red-700">Từ chối</button><?php endif; ?>
				</form>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
	<?php
	cvc_admin_render_mentor_bookings(); // 24/12/2026 M2
	cvc_admin_render_mentor_payouts(); // 24/12/2026 M5
}

/** 24/12/2026 (M2): lượt đặt dịch vụ chuyên gia đã thanh toán + xếp lại khi thiếu người. */
function cvc_admin_render_mentor_bookings(): void {
	if ( ! cvc_admin_can( 'order.view' ) ) {
		return;
	}
	$res  = cvc_admin_api_get( '/api/admin/mentor-bookings' );
	$rows = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	?>
	<section class="dz-card space-y-3" id="luot-chuyen-gia">
		<h2 class="text-base font-black text-ink">Lượt dịch vụ chuyên gia đã thanh toán (<?php echo count( $rows ); ?>)</h2>
		<?php if ( ! $rows ) : ?><p class="text-sm text-ink-2">Chưa có lượt nào.</p><?php endif; ?>
		<?php foreach ( $rows as $b ) : ?>
			<article class="border border-slate-200 rounded-xl p-3 text-sm space-y-1">
				<p><b>#<?php echo (int) $b['id']; ?> <?php echo esc_html( (string) $b['title'] ); ?></b> · <?php echo esc_html( number_format( (int) $b['price'], 0, ',', '.' ) ); ?> ₫ · <span class="font-bold"><?php echo esc_html( (string) $b['status_label'] ); ?></span></p>
				<p class="text-ink-2">Người đặt: <?php echo esc_html( (string) $b['account_email'] ); ?> · trả lúc <?php echo esc_html( (string) $b['paid_at'] ); ?> · cộng tác viên: <?php echo esc_html( implode( ', ', array_map( static fn ( $m ) => $m['name'] . ( 'lead' === $m['role'] ? ' (chính)' : '' ) . ( $m['done'] ? ' ✓' : '' ), (array) ( $b['mentors'] ?? array() ) ) ) ?: '— chưa xếp' ); ?> · thù lao <?php echo esc_html( number_format( (int) $b['payout_total'], 0, ',', '.' ) ); ?> ₫</p>
				<p class="text-ink-2"><?php echo ! empty( $b['scheduled_at'] ) ? 'Lịch: ' . esc_html( (string) $b['scheduled_at'] ) . ' · ' : ''; ?>Yêu cầu: <?php echo esc_html( wp_trim_words( (string) $b['note'], 30 ) ); ?></p>
				<?php if ( 'cancelled' === $b['status'] ) : ?>
					<p class="text-ink-2">Đã hủy <?php echo esc_html( (string) $b['cancelled_at'] ); ?> · hoàn <?php echo esc_html( number_format( (int) $b['refund_amount'], 0, ',', '.' ) ); ?> ₫<?php echo ! empty( $b['admin_note'] ) ? ' · ' . esc_html( (string) $b['admin_note'] ) : ''; ?></p>
				<?php elseif ( 'done' !== $b['status'] ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex flex-wrap items-center gap-2 pt-1">
						<?php wp_nonce_field( 'cvc_admin_mb_act' ); ?><input type="hidden" name="action" value="cvc_admin_mb_act"><input type="hidden" name="id" value="<?php echo (int) $b['id']; ?>">
						<input type="text" name="note" placeholder="Ghi chú (gửi người đặt)" class="border border-slate-300 rounded-lg px-2 py-1" style="max-width:240px">
						<button name="op" value="reassign" class="px-3 py-1.5 rounded-xl font-bold bg-emerald-600 text-white"><?php echo 'paid' === $b['status'] ? 'Xếp người' : 'Giao lại'; ?></button>
						<?php if ( 'async' !== $b['kind'] && in_array( $b['status'], array( 'assigned', 'scheduled' ), true ) ) : ?>
							<input type="datetime-local" name="at" class="border border-slate-300 rounded-lg px-2 py-1" aria-label="Giờ mới"><button name="op" value="reschedule" class="px-3 py-1.5 rounded-xl font-bold border border-slate-400">Đổi giờ</button>
						<?php endif; ?>
						<input type="number" name="refund_amount" min="0" max="<?php echo (int) $b['price']; ?>" value="<?php echo (int) $b['price']; ?>" class="border border-slate-300 rounded-lg px-2 py-1" style="width:120px" aria-label="Số tiền hoàn (₫)">
						<button name="op" value="cancel" class="px-3 py-1.5 rounded-xl font-bold border border-red-300 text-red-700" onclick="return confirm('Hủy lượt #<?php echo (int) $b['id']; ?> và ghi số tiền hoàn? Bạn tự chuyển khoản hoàn cho khách.')">Hủy &amp; ghi hoàn tiền</button>
					</form>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</section>
	<?php
}

foreach ( array( 'admin_post_cvc_admin_mb_act', 'admin_post_nopriv_cvc_admin_mb_act' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_admin_mb_act' );
		$token = cvc_admin_require_staff();
		$back  = cvc_amt_url() . '#luot-chuyen-gia';
		$p     = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$body  = array_filter(
			array(
				'op'            => sanitize_key( (string) ( $p['op'] ?? '' ) ),
				'note'          => sanitize_text_field( (string) ( $p['note'] ?? '' ) ),
				'at'            => str_replace( 'T', ' ', sanitize_text_field( (string) ( $p['at'] ?? '' ) ) ),
				'refund_amount' => 'cancel' === ( $p['op'] ?? '' ) ? absint( $p['refund_amount'] ?? 0 ) : null,
			),
			static fn ( $v ) => null !== $v && '' !== $v
		);
		$res = ( new CVC_Api_Client( null, 20 ) )->post( '/api/admin/mentor-bookings/' . absint( $p['id'] ?? 0 ) . '/action', $body, $token );
		$res['ok'] ? cvc_admin_redirect( $back, 'success', (string) ( $res['data']['message'] ?? 'Đã xử lý.' ) ) : cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $res ) );
	} );
}

/** 24/12/2026 (M5): đối soát chi trả thù lao cộng tác viên theo tháng + xuất CSV. */
function cvc_admin_render_mentor_payouts(): void {
	if ( ! cvc_admin_can( 'order.view' ) ) {
		return;
	}
	$month = preg_match( '/^\d{4}-\d{2}$/', (string) ( $_GET['thang'] ?? '' ) ) ? (string) $_GET['thang'] : wp_date( 'Y-m', strtotime( 'first day of last month' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$res   = cvc_admin_api_get( '/api/admin/mentor-payouts', array( 'month' => $month ) );
	$d     = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$rows  = (array) ( $d['rows'] ?? array() );
	$m     = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' );
	$tmin  = (int) ( $d['tax_min'] ?? 5000000 );
	$tflag = array_filter( $rows, static fn ( $r ) => ! empty( $r['tax_flag'] ) );
	?>
	<section class="dz-card space-y-3" id="chi-tra">
		<div class="flex flex-wrap items-end justify-between gap-2">
			<div><h2 class="text-base font-black text-ink">Chi trả thù lao cộng tác viên – tháng <?php echo esc_html( $month ); ?></h2><p class="text-xs text-ink-muted">Tính theo lượt hoàn thành trong tháng (giờ Việt Nam). Chi ngày 15 tháng sau; bấm "Đã chi" sau khi chuyển khoản để ghi nhật ký và báo cộng tác viên.</p></div>
			<form method="get" class="flex items-center gap-2 text-sm"><input type="hidden" name="xem" value="giao-vien-gop-y"><input type="month" name="thang" value="<?php echo esc_attr( $month ); ?>" class="border border-slate-300 rounded-lg px-2 py-1"><button class="px-3 py-1 rounded-lg border border-slate-300">Xem</button>
				<?php if ( $rows ) : ?><a class="px-3 py-1 rounded-lg bg-acc text-white font-bold" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cvc_admin_mb_csv&thang=' . $month ), 'cvc_admin_mb_csv' ) ); ?>">Tải CSV</a><?php endif; ?>
			</form>
		</div>
		<?php if ( ! $res['ok'] ) : ?><p class="text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></p><?php endif; ?>
		<?php if ( $tflag ) : ?><p class="text-sm rounded-lg border border-red-300 bg-red-50 text-red-800 p-2"><b>Cảnh báo thuế:</b> <?php echo count( $tflag ); ?> cộng tác viên có thù lao tháng từ <?php echo esc_html( $m( $tmin ) ); ?> ₫ trở lên. Chi một lần từ mức này phải khấu trừ 10% thuế TNCN, trừ khi người nhận nộp bản cam kết thu nhập chưa đến mức chịu thuế (Nghị định 253/2026/NĐ-CP – kế toán xác nhận). Không chia nhỏ khoản chi để né ngưỡng.</p><?php endif; ?>
		<?php if ( $res['ok'] && ! $rows ) : ?><p class="text-sm text-ink-2">Không có lượt hoàn thành trong tháng này.</p><?php endif; ?>
		<?php if ( $rows ) : ?>
			<table class="w-full text-sm tabular-nums"><thead class="text-xs text-ink-muted"><tr><th class="text-left p-2">Cộng tác viên</th><th class="p-2 text-right">Lượt</th><th class="p-2 text-right">Thù lao</th><th class="p-2">Trạng thái</th></tr></thead><tbody>
			<?php foreach ( $rows as $r ) : ?>
				<tr class="border-t border-slate-200"><td class="p-2"><?php echo esc_html( (string) $r['name'] ); ?><small class="block text-ink-muted"><?php echo esc_html( (string) $r['email'] . ' · ' . ( 'thu_khoa' === $r['role'] ? 'thủ khoa' : 'giáo viên' ) ); ?></small></td><td class="p-2 text-right"><?php echo (int) $r['items']; ?></td><td class="p-2 text-right font-bold<?php echo empty( $r['tax_flag'] ) ? '' : ' text-red-700'; ?>"><?php echo esc_html( $m( $r['amount'] ) ); ?> ₫<?php if ( ! empty( $r['tax_flag'] ) ) : ?><small class="block font-bold text-red-700">≥ <?php echo esc_html( $m( $tmin ) ); ?> ₫: trừ 10% hoặc có cam kết</small><?php endif; ?></td>
					<td class="p-2"><?php if ( $r['paid'] ) : ?>Đã chi <?php echo esc_html( (string) $r['paid_at'] ); ?><?php echo $r['changed'] ? ' <b class="text-red-700">(số đã đổi: đã chi ' . esc_html( $m( $r['paid_amount'] ) ) . ' ₫)</b>' : ''; ?><?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex gap-2"><?php wp_nonce_field( 'cvc_admin_mb_paid' ); ?><input type="hidden" name="action" value="cvc_admin_mb_paid"><input type="hidden" name="mentor_id" value="<?php echo (int) $r['mentor_id']; ?>"><input type="hidden" name="thang" value="<?php echo esc_attr( $month ); ?>"><input type="text" name="note" placeholder="Mã giao dịch / ghi chú" class="border border-slate-300 rounded-lg px-2 py-1" style="max-width:180px"><button class="px-3 py-1 rounded-lg bg-emerald-600 text-white font-bold" onclick="return confirm('<?php echo esc_attr( empty( $r['tax_flag'] ) ? 'Xác nhận đã chuyển ' . $m( $r['amount'] ) . ' ₫?' : 'Khoản ' . $m( $r['amount'] ) . ' ₫ từ ngưỡng khấu trừ thuế. Đã trừ 10% thuế TNCN hoặc đã có bản cam kết của người nhận? Ghi rõ vào ô ghi chú.' ); ?>')">Đã chi</button></form>
					<?php endif; ?></td></tr>
			<?php endforeach; ?>
			<tr class="border-t-2 border-slate-300 font-bold"><td class="p-2">Tổng</td><td></td><td class="p-2 text-right"><?php echo esc_html( $m( $d['total'] ?? 0 ) ); ?> ₫</td><td></td></tr>
			</tbody></table>
		<?php endif; ?>
	</section>
	<?php
}

foreach ( array( 'admin_post_cvc_admin_mb_paid', 'admin_post_nopriv_cvc_admin_mb_paid' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_admin_mb_paid' );
		$token = cvc_admin_require_staff();
		$month = preg_replace( '/[^0-9-]/', '', (string) ( $_POST['thang'] ?? '' ) );
		$back  = add_query_arg( 'thang', $month, cvc_amt_url() ) . '#chi-tra';
		$res   = ( new CVC_Api_Client( null, 20 ) )->post( '/api/admin/mentor-payouts/mark', array( 'mentor_id' => absint( $_POST['mentor_id'] ?? 0 ), 'month' => $month, 'note' => sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ) ), $token );
		$res['ok'] ? cvc_admin_redirect( $back, 'success', 'Đã ghi nhận chi thù lao.' ) : cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $res ) );
	} );
}

foreach ( array( 'admin_post_cvc_admin_mb_csv', 'admin_post_nopriv_cvc_admin_mb_csv' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_admin_mb_csv' );
		cvc_admin_require_staff();
		$month = preg_replace( '/[^0-9-]/', '', (string) ( $_GET['thang'] ?? '' ) );
		$res   = cvc_admin_api_get( '/api/admin/mentor-payouts', array( 'month' => $month ) );
		$rows  = $res['ok'] ? (array) ( $res['data']['data']['rows'] ?? array() ) : array();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="thu-lao-cong-tac-vien-' . $month . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'Tháng', 'Mã CTV', 'Họ tên', 'Email', 'Vai trò', 'Số lượt', 'Thù lao (VND)', 'Đã chi', 'Ngày chi', 'Ghi chú', 'Cảnh báo thuế' ) );
		foreach ( $rows as $r ) {
			fputcsv( $out, array( $month, $r['mentor_id'], $r['name'], $r['email'], 'thu_khoa' === $r['role'] ? 'Thủ khoa' : 'Giáo viên', $r['items'], $r['amount'], $r['paid'] ? 'Có' : 'Chưa', (string) $r['paid_at'], (string) $r['note'], empty( $r['tax_flag'] ) ? '' : 'Từ ngưỡng khấu trừ 10% TNCN' ) );
		}
		fclose( $out );
		exit;
	} );
}

foreach ( array( 'admin_post_cvc_admin_mb_assign', 'admin_post_nopriv_cvc_admin_mb_assign' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_admin_mb_assign' );
		$token = cvc_admin_require_staff();
		$back  = cvc_amt_url() . '#luot-chuyen-gia';
		$res   = ( new CVC_Api_Client( null, 20 ) )->post( '/api/admin/mentor-bookings/' . absint( $_POST['id'] ?? 0 ) . '/assign', array(), $token );
		$res['ok'] ? cvc_admin_redirect( $back, 'success', (string) ( $res['data']['message'] ?? 'Đã xếp người.' ) ) : cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $res ) );
	} );
}

add_action( 'admin_post_cvc_admin_mt', 'cvc_admin_handle_mt' );
add_action( 'admin_post_nopriv_cvc_admin_mt', 'cvc_admin_handle_mt' );
function cvc_admin_handle_mt(): void {
	check_admin_referer( 'cvc_admin_mt' );
	$token = cvc_admin_require_staff();
	$back  = cvc_amt_url( sanitize_key( (string) ( $_POST['tt'] ?? 'pending' ) ) );
	if ( ! cvc_admin_can( 'recruitment.publish' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền duyệt.' );
		return;
	}
	$result = ( new CVC_Api_Client( null, 20 ) )->post(
		'/api/admin/mentors/' . absint( $_POST['id'] ?? 0 ) . '/review',
		array_filter(
			array(
				'decision' => sanitize_key( (string) ( $_POST['decision'] ?? '' ) ),
				'tier'     => sanitize_key( (string) ( $_POST['tier'] ?? '' ) ),
				'note'     => sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ),
				'agreement_signed' => ! empty( $_POST['agreement_signed'] ) ? true : '',
			),
			static fn ( $v ) => '' !== $v
		),
		$token
	);
	$result['ok'] ? cvc_admin_redirect( $back, 'success', (string) ( $result['data']['message'] ?? 'Đã xử lý.' ) ) : cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $result ) );
}

add_action( 'admin_post_cvc_admin_mtcfg', 'cvc_admin_handle_mtcfg' );
add_action( 'admin_post_nopriv_cvc_admin_mtcfg', 'cvc_admin_handle_mtcfg' );
function cvc_admin_handle_mtcfg(): void {
	check_admin_referer( 'cvc_admin_mtcfg' );
	$token = cvc_admin_require_staff();
	$back  = cvc_amt_url();
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền đổi cấu hình.' );
		return;
	}
	$p      = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$prices = array();
	foreach ( array( 'async', 'live' ) as $m ) {
		foreach ( (array) ( $p['prices'][ $m ] ?? array() ) as $t => $v ) {
			$prices[ $m ][ sanitize_key( (string) $t ) ] = absint( $v );
		}
	}
	$result = ( new CVC_Api_Client( null, 20 ) )->put(
		'/api/admin/mentoring/config',
		array(
			'async_enabled' => ! empty( $p['async_enabled'] ),
			'live_enabled'  => ! empty( $p['live_enabled'] ),
			'panel_enabled' => ! empty( $p['panel_enabled'] ),
			'coach_enabled' => ! empty( $p['coach_enabled'] ),
			'recruit_enabled' => ! empty( $p['recruit_enabled'] ),
			'coach_price'   => absint( $p['coach_price'] ?? 299000 ),
			'prices'        => $prices,
			'teacher_share' => absint( $p['teacher_share'] ?? 70 ),
			'review_hours'  => absint( $p['review_hours'] ?? 48 ),
			'cancel_hours'  => absint( $p['cancel_hours'] ?? 12 ),
		),
		$token
	);
	delete_transient( 'cvc_ci_' . md5( '/api/mentoring/terms|' . wp_json_encode( array() ) ) );
	$result['ok'] ? cvc_admin_redirect( $back, 'success', (string) ( $result['data']['message'] ?? 'Đã lưu.' ) ) : cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $result ) );
}
