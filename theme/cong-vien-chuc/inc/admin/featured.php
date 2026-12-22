<?php
/**
 * Quản trị → Thu thập → Tiêu biểu tháng (23/12/2026, V1): xem top 10 tháng đã kết thúc + tín hiệu cần kiểm, chọn ≤ 3 người để trao
 * (30 ngày gói ôn + lời mời cộng tác viên), thu hồi khi phát hiện gian lận. API: /api/admin/featured*.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_afm_url( string $m = '' ): string {
	$args = array( 'xem' => 'tieu-bieu' );
	if ( '' !== $m ) {
		$args['thang'] = $m;
	}
	return cvc_admin_url( 'thu-thap', null, $args );
}

function cvc_admin_render_featured(): void {
	$m    = preg_match( '/^\d{4}-\d{2}$/', (string) ( $_GET['thang'] ?? '' ) ) ? (string) $_GET['thang'] : gmdate( 'Y-m', strtotime( wp_date( 'Y-m' ) . '-15 -1 month' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$res  = cvc_admin_api_get( '/api/admin/featured', array( 'thang' => $m ) );
	$d    = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$aw   = (array) ( $d['awards'] ?? array() );
	$inp  = cvc_admin_input_class();
	?>
	<header>
		<h1 class="text-2xl font-black text-ink">Ứng viên tiêu biểu tháng</h1>
		<p class="text-sm text-ink-muted">Điểm tổng hợp = 50% chuyên cần (quy về 100) + 50% thi trắc nghiệm; cần đủ số ngày học (setting <code>featured.min_days</code>, mặc định 5) và 3 đề thi thử. Hết tháng: kiểm tra tay top 3 (tài khoản mới tạo, chưa xác minh email, số lượt thi bất thường) rồi trao → cộng 30 ngày gói ôn + thông báo mời làm cộng tác viên (90 ngày). Trang công khai: <a class="underline" href="<?php echo esc_url( cvc_fm_url() ); ?>" target="_blank" rel="noopener">/ung-vien-tieu-bieu/</a>.</p>
	</header>
	<?php cvc_ingestion_tabs( 'tieu-bieu' ); ?>
	<form method="get" action="<?php echo esc_url( cvc_admin_url( 'thu-thap' ) ); ?>" class="flex gap-2 items-center text-sm"><input type="hidden" name="xem" value="tieu-bieu"><label>Tháng <input type="month" name="thang" value="<?php echo esc_attr( $m ); ?>" class="<?php echo esc_attr( $inp ); ?>"></label><button class="px-3 py-1.5 rounded-xl font-bold border border-slate-300">Xem</button></form>
	<?php if ( ! $res['ok'] ) : ?>
		<div class="dz-card text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></div>
		<?php return; ?>
	<?php endif; ?>
	<?php if ( $aw ) : ?>
		<div class="dz-card text-sm space-y-2"><b>Đã trao tháng <?php echo esc_html( $m ); ?></b>
			<?php foreach ( $aw as $a ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex flex-wrap gap-2 items-center">
					<?php wp_nonce_field( 'cvc_admin_fm' ); ?><input type="hidden" name="action" value="cvc_admin_fm"><input type="hidden" name="op" value="revoke"><input type="hidden" name="thang" value="<?php echo esc_attr( $m ); ?>"><input type="hidden" name="user_id" value="<?php echo (int) $a['user_id']; ?>">
					<span>Hạng <?php echo (int) $a['rank']; ?> · #<?php echo (int) $a['user_id']; ?> · <?php echo esc_html( (string) $a['composite'] ); ?> điểm · <?php echo esc_html( 'approved' === $a['status'] ? 'hiệu lực' : 'đã thu hồi' ); ?></span>
					<?php if ( 'approved' === $a['status'] && cvc_admin_can( 'recruitment.publish' ) ) : ?><input type="text" name="note" placeholder="Lý do thu hồi" class="<?php echo esc_attr( $inp ); ?>" style="max-width:260px"><button class="px-3 py-1 rounded-xl font-bold border border-red-300 text-red-700">Thu hồi</button><?php endif; ?>
				</form>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if ( empty( $d['items'] ) ) : ?>
		<div class="dz-card text-sm text-ink-muted">Tháng này chưa có ai đủ điều kiện.</div>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dz-card text-sm space-y-2">
			<?php wp_nonce_field( 'cvc_admin_fm' ); ?><input type="hidden" name="action" value="cvc_admin_fm"><input type="hidden" name="op" value="award"><input type="hidden" name="thang" value="<?php echo esc_attr( $m ); ?>">
			<div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr class="text-left"><th>Chọn</th><th>Hạng</th><th>Người dùng</th><th>Tổng</th><th>Chuyên cần</th><th>Thi</th><th>Ngày</th><th>Đề</th><th>Lượt thi tháng</th><th>Tham gia</th><th>Email</th></tr></thead><tbody>
			<?php foreach ( (array) $d['items'] as $it ) : ?>
				<tr class="border-t"><td><input type="checkbox" name="user_ids[]" value="<?php echo (int) $it['user_id']; ?>" <?php checked( (int) $it['rank'] <= 3 && ! $aw ); ?> <?php disabled( (bool) $aw || empty( $d['final'] ) ); ?>></td><td><?php echo (int) $it['rank']; ?></td><td><a class="underline" href="<?php echo esc_url( cvc_admin_url( 'users', (int) $it['user_id'] ) ); ?>"><?php echo esc_html( (string) $it['name'] ); ?></a><br><small><?php echo esc_html( (string) $it['email'] ); ?></small></td><td><b><?php echo esc_html( (string) $it['score'] ); ?></b></td><td><?php echo esc_html( (string) $it['effort_norm'] ); ?></td><td><?php echo esc_html( (string) $it['exam_score'] ); ?></td><td><?php echo (int) $it['days']; ?></td><td><?php echo (int) $it['exams']; ?></td><td><?php echo (int) $it['attempts_month']; ?></td><td><?php echo esc_html( substr( (string) $it['joined'], 0, 10 ) ); ?></td><td><?php echo ! empty( $it['verified'] ) ? 'đã xác minh' : '<b class="text-red-700">chưa</b>'; ?></td></tr>
			<?php endforeach; ?>
			</tbody></table></div>
			<?php if ( empty( $d['final'] ) ) : ?><p class="text-ink-muted">Tháng chưa kết thúc – chỉ xem, chưa trao được.</p><?php elseif ( ! $aw && cvc_admin_can( 'recruitment.publish' ) ) : ?><p><button class="px-3 py-1.5 rounded-xl font-bold bg-emerald-600 text-white" data-cvc-confirm="Trao Ứng viên tiêu biểu tháng cho người đã chọn? Họ được cộng 30 ngày gói ôn và nhận lời mời cộng tác viên.">Trao cho người đã chọn (tối đa 3, theo thứ tự hạng)</button></p><?php endif; ?>
		</form>
	<?php endif; ?>
	<?php
}

add_action( 'admin_post_cvc_admin_fm', 'cvc_admin_handle_fm' );
add_action( 'admin_post_nopriv_cvc_admin_fm', 'cvc_admin_handle_fm' );
function cvc_admin_handle_fm(): void {
	check_admin_referer( 'cvc_admin_fm' );
	$token = cvc_admin_require_staff();
	$m     = preg_match( '/^\d{4}-\d{2}$/', (string) ( $_POST['thang'] ?? '' ) ) ? (string) $_POST['thang'] : '';
	$back  = cvc_afm_url( $m );
	if ( ! cvc_admin_can( 'recruitment.publish' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền.' );
		return;
	}
	$api = new CVC_Api_Client( null, 30 );
	if ( 'revoke' === ( $_POST['op'] ?? '' ) ) {
		$res = $api->post( '/api/admin/featured/revoke', array( 'thang' => $m, 'user_id' => absint( $_POST['user_id'] ?? 0 ), 'note' => sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ) ), $token );
	} else {
		$ids = array_slice( array_map( 'absint', (array) ( $_POST['user_ids'] ?? array() ) ), 0, 3 );
		$res = $api->post( '/api/admin/featured/award', array( 'thang' => $m, 'user_ids' => $ids ), $token );
	}
	delete_transient( 'cvc_ci_' . md5( '/api/leaderboard/featured|' . wp_json_encode( array() ) ) );
	$res['ok'] ? cvc_admin_redirect( $back, 'success', (string) ( $res['data']['message'] ?? 'Đã xử lý.' ) ) : cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $res ) );
}
