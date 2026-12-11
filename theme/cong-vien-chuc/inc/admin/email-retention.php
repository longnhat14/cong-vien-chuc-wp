<?php
/**
 * Quản trị → Thu thập → Email (27/10/2026): email giữ chân người dùng (chào mừng, bản tin tuần, nhắc ôn).
 * Bật/tắt, giới hạn/ngày, gửi thử tới chính tài khoản quản trị, thống kê gửi + lượt quay lại từ email.
 * API: GET/PUT /api/admin/email-retention, POST /api/admin/email-retention/test.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_admin_render_email_retention(): void {
	$res  = cvc_admin_api_get( '/api/admin/email-retention' );
	$data = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$s    = (array) ( $data['settings'] ?? array() );
	$kind = (array) ( $data['kinds'] ?? array() );
	$by   = (array) ( $data['by_kind'] ?? array() );
	$aud  = (array) ( $data['audience'] ?? array() );
	$pend = (array) ( $data['pending'] ?? array() );
	$can  = cvc_admin_can( 'settings.update' );
	$fmt  = static fn ( $n ): string => number_format( (int) $n, 0, ',', '.' );
	$desc = array(
		'welcome'  => 'Từ 27/10 email chào mừng được gửi NGAY khi đăng ký, kèm mã xác minh email (luôn gửi, không phụ thuộc công tắc này). Công tắc này chỉ gửi bù cho người đăng ký 48 giờ qua chưa nhận.',
		'digest'   => 'Từ 11/12: gửi vào ngày + giờ riêng của từng người (giờ họ hay học), không dồn thứ Hai. Kết quả ôn 7 ngày, việc nên làm tiếp, tin khớp, 1 câu hỏi. Tắt = tắt cả bản tin lẫn chiến dịch.',
		'reminder' => 'Từ 11/12: phễu theo giai đoạn (mới đăng ký, chững lại, ngủ đông, chưa làm bài, đếm ngược ngày thi, cột mốc) + nhắc tin quan tâm sắp hết hạn. Tắt = tắt toàn bộ phễu.',
	);
	?>
	<header>
		<h1 class="text-2xl font-black text-ink">Email giữ chân người dùng</h1>
		<p class="text-sm text-ink-muted">Email tự động gửi từ info@congvienchuc.com. Mỗi email có liên kết hủy nhận 1 chạm; người dùng tự chọn loại email ở Tài khoản → Thông báo.</p>
	</header>
	<?php cvc_ingestion_tabs( 'email' ); ?>
	<?php if ( ! $res['ok'] ) : ?>
		<p class="text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></p>
		<?php return; ?>
	<?php endif; ?>

	<?php if ( empty( $s['enabled'] ) ) : ?>
		<p class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"><b>Đang tắt.</b> Bấm "Gửi thử" để xem từng email trong hộp thư của bạn, sau đó bật "Tự động gửi" để bắt đầu.</p>
	<?php endif; ?>

	<section class="grid grid-cols-2 sm:grid-cols-4 gap-3">
		<?php
		foreach ( array(
			array( 'Tài khoản', $aud['users'] ?? 0, (int) ( $aud['verified'] ?? 0 ) . ' đã xác minh email' ),
			array( 'Đã gửi hôm nay', $data['sent_today'] ?? 0, 'giới hạn ' . (int) ( $s['daily_cap'] ?? 200 ) . '/ngày' ),
			array( 'Hủy nhận mọi email', $aud['unsubscribed'] ?? 0, '' ),
			array( 'Tắt bản tin / nhắc ôn', ( (int) ( $aud['digest_off'] ?? 0 ) ) . ' / ' . ( (int) ( $aud['reminder_off'] ?? 0 ) ), '' ),
		) as $kpi ) :
			?>
			<div class="border border-slate-300 rounded-xl p-3 bg-white"><p class="text-xs text-ink-muted"><?php echo esc_html( $kpi[0] ); ?></p><p class="text-xl font-black text-ink tabular-nums"><?php echo esc_html( is_numeric( $kpi[1] ) ? $fmt( $kpi[1] ) : (string) $kpi[1] ); ?></p><?php if ( '' !== $kpi[2] ) : ?><p class="text-xs text-ink-muted"><?php echo esc_html( $kpi[2] ); ?></p><?php endif; ?></div>
		<?php endforeach; ?>
	</section>

	<?php cvc_admin_render_email_orchestrator( (array) ( $data['performance'] ?? array() ) ); ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="border border-slate-300 rounded-xl p-4 bg-white space-y-3">
		<?php wp_nonce_field( 'cvc_admin_email_retention' ); ?>
		<input type="hidden" name="action" value="cvc_admin_email_retention">
		<input type="hidden" name="op" value="save">
		<h2 class="font-black text-ink">Cài đặt</h2>
		<fieldset class="space-y-2 text-sm" <?php disabled( ! $can ); ?>>
			<label class="flex items-center gap-2 font-bold"><input type="checkbox" name="enabled" value="1" class="accent-acc-2" <?php checked( ! empty( $s['enabled'] ) ); ?>> Tự động gửi email</label>
			<?php foreach ( $kind as $k => $lbl ) : ?>
				<label class="flex items-start gap-2"><input type="checkbox" name="<?php echo esc_attr( $k ); ?>" value="1" class="accent-acc-2 mt-1" <?php checked( ! empty( $s[ $k ] ) ); ?>><span><b><?php echo esc_html( (string) $lbl ); ?></b> — <?php echo esc_html( $desc[ $k ] ?? '' ); ?> <span class="text-xs text-ink-muted">(đang chờ: <?php echo (int) ( $pend[ $k ] ?? 0 ); ?> người)</span></span></label>
			<?php endforeach; ?>
			<label class="flex items-center gap-2">Tối đa <input type="number" name="daily_cap" min="10" max="2000" value="<?php echo esc_attr( (string) (int) ( $s['daily_cap'] ?? 200 ) ); ?>" class="w-24 border border-slate-300 rounded px-2 py-1"> email/ngày <span class="text-xs text-ink-muted">(Hostinger giới hạn số email gửi mỗi ngày theo gói)</span></label>
		</fieldset>
		<?php if ( $can ) : ?><button type="submit" class="px-4 py-2 rounded-lg bg-acc text-white font-bold text-sm">Lưu cài đặt</button><?php endif; ?>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="border border-slate-300 rounded-xl p-4 bg-white space-y-3">
		<?php wp_nonce_field( 'cvc_admin_email_retention' ); ?>
		<input type="hidden" name="action" value="cvc_admin_email_retention">
		<input type="hidden" name="op" value="google">
		<h2 class="font-black text-ink">Đăng nhập bằng Google <span class="text-xs font-bold px-2 py-0.5 rounded-full <?php echo ! empty( $data['google_client_id'] ) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'; ?>"><?php echo ! empty( $data['google_client_id'] ) ? 'Đang bật' : 'Chưa bật'; ?></span></h2>
		<p class="text-xs text-ink-muted">Tạo <b>OAuth Client ID</b> loại "Web application" tại Google Cloud Console → APIs &amp; Services → Credentials; mục <b>Authorized JavaScript origins</b> thêm <code>https://congvienchuc.com</code>. Chỉ cần Client ID (không cần Client secret). Để trống rồi lưu = tắt nút Google.</p>
		<fieldset class="text-sm" <?php disabled( ! $can ); ?>>
			<label class="block">Client ID <input type="text" name="google_client_id" value="<?php echo esc_attr( (string) ( $data['google_client_id'] ?? '' ) ); ?>" placeholder="123456789012-xxxxxxxx.apps.googleusercontent.com" class="mt-1 w-full border border-slate-300 rounded px-2 py-1 font-mono text-xs" autocomplete="off" spellcheck="false"></label>
		</fieldset>
		<?php if ( $can ) : ?><button type="submit" class="px-4 py-2 rounded-lg bg-acc text-white font-bold text-sm">Lưu Client ID</button><?php endif; ?>
	</form>

	<?php if ( $can ) : ?>
		<section class="border border-slate-300 rounded-xl p-4 bg-white space-y-2">
			<h2 class="font-black text-ink">Gửi thử tới hộp thư của bạn</h2>
			<p class="text-xs text-ink-muted">Email thử dùng dữ liệu của chính tài khoản quản trị đang đăng nhập (<?php echo esc_html( (string) ( ( cvc_current_user() ?? array() )['email'] ?? '' ) ); ?>), không tính vào giới hạn ngày.</p>
			<div class="flex flex-wrap gap-2">
				<?php
				$cvc_step_lbl = array( 'g0-d1' => 'Mới ĐK – câu hỏi đầu tiên', 'g0-d3' => 'Mới ĐK – bạn thi kỳ nào?', 'g0-d10' => 'Mới ĐK – tính năng chưa dùng', 'g3' => 'Chững lại – câu từng sai', 'g4-1' => 'Ngủ đông 1 – tin mới', 'g4-2' => 'Ngủ đông 2 – điều gì thay đổi', 'g4-3' => 'Ngủ đông 3 – bạn còn ôn không?', 'g5-2' => 'Chưa làm bài – 10 câu', 'g2-t7' => 'Đếm ngược – còn 7 ngày', 'g2-t1' => 'Đêm trước kỳ thi', 'g2-after' => 'Sau kỳ thi', 'g1-q100' => 'Cột mốc 100 câu', 'g6' => 'Đã đỗ', 'ch7' => 'Thử thách 7 ngày (ngày 3)', 'report' => 'Hồ sơ năng lực tháng' );
				$cvc_tests    = array_merge( array( 'welcome' => 'Chào mừng', 'digest' => 'Tuần ôn thi của bạn' ), array_combine( array_map( static fn ( $x ) => 'funnel:' . $x, array_keys( $cvc_step_lbl ) ), array_values( $cvc_step_lbl ) ) );
				foreach ( $cvc_tests as $k => $lbl ) :
					?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cvc_admin_email_retention' ); ?>
						<input type="hidden" name="action" value="cvc_admin_email_retention"><input type="hidden" name="op" value="test"><input type="hidden" name="kind" value="<?php echo esc_attr( $k ); ?>">
						<button type="submit" class="px-3 py-2 rounded-lg border border-slate-300 bg-white font-bold text-sm text-ink hover:border-acc-line"><?php echo esc_html( (string) $lbl ); ?></button>
					</form>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="grid lg:grid-cols-2 gap-4">
		<div class="border border-slate-300 rounded-xl p-4 bg-white">
			<h2 class="font-black text-ink mb-2">30 ngày qua</h2>
			<table class="w-full text-sm tabular-nums">
				<tr class="text-left text-ink-muted"><th class="py-1">Loại</th><th>Đã gửi</th><th>Lỗi</th><th>Bỏ qua</th></tr>
				<?php foreach ( array_merge( $kind, array( 'test' => 'Gửi thử' ) ) as $k => $lbl ) : $row = (array) ( $by[ $k ] ?? array() ); ?>
					<tr class="border-t border-slate-200"><td class="py-1"><?php echo esc_html( (string) $lbl ); ?></td><td><b><?php echo (int) ( $row['sent'] ?? 0 ); ?></b></td><td class="<?php echo (int) ( $row['failed'] ?? 0 ) > 0 ? 'text-red-700 font-bold' : ''; ?>"><?php echo (int) ( $row['failed'] ?? 0 ); ?></td><td><?php echo (int) ( $row['skipped'] ?? 0 ); ?></td></tr>
				<?php endforeach; ?>
			</table>
			<h3 class="font-bold text-ink mt-3 mb-1 text-sm">Quay lại site từ email</h3>
			<ul class="text-sm space-y-1">
				<?php foreach ( (array) ( $data['visits'] ?? array() ) as $v ) : ?><li><?php echo esc_html( $kind[ (string) $v['m'] ] ?? (string) $v['m'] ); ?> — <b class="tabular-nums"><?php echo (int) $v['v']; ?></b> lượt vào<?php echo (int) $v['a'] > 0 ? ', ' . (int) $v['a'] . ' hỏi AI Coach' : ''; ?></li><?php endforeach; ?>
				<?php if ( empty( $data['visits'] ) ) : ?><li class="text-ink-muted">Chưa có.</li><?php endif; ?>
			</ul>
		</div>
		<div class="border border-slate-300 rounded-xl p-4 bg-white">
			<h2 class="font-black text-ink mb-2">Gửi gần đây</h2>
			<?php if ( empty( $data['recent'] ) ) : ?><p class="text-sm text-ink-muted">Chưa gửi email nào.</p><?php else : ?>
				<ul class="text-xs space-y-1">
					<?php foreach ( (array) $data['recent'] as $r ) : ?>
						<li><span class="text-ink-muted"><?php echo esc_html( wp_date( 'd/m H:i', strtotime( (string) $r['created_at'] . ' UTC' ) ) ); ?></span> · <?php echo esc_html( ( $kind[ (string) $r['kind'] ] ?? (string) $r['kind'] ) . ' → ' . preg_replace( '/^(.{2}).*(@.*)$/', '$1***$2', (string) $r['email'] ) ); ?> · <b class="<?php echo 'failed' === $r['status'] ? 'text-red-700' : ''; ?>"><?php echo esc_html( array( 'sent' => 'đã gửi', 'failed' => 'lỗi', 'skipped' => 'bỏ qua' )[ (string) $r['status'] ] ?? (string) $r['status'] ); ?></b><?php echo ! empty( $r['error'] ) ? ' — ' . esc_html( (string) $r['error'] ) : ''; ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

add_action( 'admin_post_cvc_admin_email_retention', 'cvc_admin_handle_email_retention' );
add_action( 'admin_post_nopriv_cvc_admin_email_retention', 'cvc_admin_handle_email_retention' );

function cvc_admin_handle_email_retention(): void {
	check_admin_referer( 'cvc_admin_email_retention' );
	$token = cvc_admin_require_staff();
	$back  = cvc_admin_url( 'thu-thap', null, array( 'xem' => 'email' ) );
	if ( ! cvc_admin_can( 'settings.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền đổi cấu hình.' );
		return;
	}
	$op = sanitize_key( wp_unslash( $_POST['op'] ?? 'save' ) );
	if ( 'google' === $op ) {
		$gid    = sanitize_text_field( wp_unslash( $_POST['google_client_id'] ?? '' ) );
		$result = ( new CVC_Api_Client( null, 20 ) )->put( '/api/admin/email-retention', array( 'google_client_id' => $gid ), $token );
		delete_transient( 'cvc_google_cfg' );
		if ( ! $result['ok'] ) {
			cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $result ) );
			return;
		}
		cvc_admin_redirect( $back, 'success', '' !== $gid ? 'Đã bật đăng nhập bằng Google.' : 'Đã tắt đăng nhập bằng Google.' );
		return;
	}
	if ( 'campaign' === $op || 'campaign-status' === $op || 'campaign-test' === $op ) {
		cvc_admin_handle_email_campaign( $op, $token, $back );
		return;
	}
	if ( 'test' === $op ) {
		$kind   = preg_replace( '/[^a-z0-9:-]/', '', (string) wp_unslash( $_POST['kind'] ?? '' ) );
		$result = ( new CVC_Api_Client( null, 60 ) )->post( '/api/admin/email-retention/test', array( 'kind' => $kind ), $token );
		if ( ! $result['ok'] ) {
			cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $result ) );
			return;
		}
		cvc_admin_redirect( $back, 'success', 'Đã gửi thử: ' . (string) ( $result['data']['data']['subject'] ?? '' ) . '. Kiểm tra hộp thư (và thư mục Spam/Quảng cáo).' );
		return;
	}
	$body   = array(
		'enabled'   => ! empty( $_POST['enabled'] ),
		'welcome'   => ! empty( $_POST['welcome'] ),
		'digest'    => ! empty( $_POST['digest'] ),
		'reminder'  => ! empty( $_POST['reminder'] ),
		'daily_cap' => max( 10, min( 2000, absint( $_POST['daily_cap'] ?? 200 ) ) ),
	);
	$result = ( new CVC_Api_Client( null, 30 ) )->put( '/api/admin/email-retention', $body, $token );
	if ( ! $result['ok'] ) {
		cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $result ) );
		return;
	}
	cvc_admin_redirect( $back, 'success', 'Đã lưu cài đặt email.' );
}

/** Bộ điều phối email (11/12/2026): hiệu quả theo loại, nhóm đối chứng, giai đoạn, chiến dịch phát rải. */
function cvc_admin_render_email_orchestrator( array $p ): void {
	$kl     = array( 'welcome' => 'Chào mừng', 'digest' => 'Tuần ôn thi của bạn', 'funnel' => 'Phễu đồng hành', 'urgent' => 'Tin sắp hết hạn', 'campaign' => 'Chiến dịch', 'daily' => 'Ôn hôm nay (tự bật)', 'reminder' => 'Nhắc ôn (cũ)', 'verify' => 'Xác minh' );
	$st     = array( 'g0' => 'Mới đăng ký (≤14 ngày)', 'g1' => 'Đang ôn (≤7 ngày)', 'g2' => 'Có ngày thi', 'g3' => 'Chững lại (8–14 ngày)', 'g4' => 'Ngủ đông (15–45 ngày)', 'g5' => 'Chưa làm bài', 'g6' => 'Đã đỗ', 'g9' => 'Ngủ sâu (>45 ngày)' );
	$days   = array( 1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN' );
	$h      = (array) ( $p['holdout'] ?? array() );
	$camps  = cvc_admin_api_get( '/api/admin/email-campaigns' );
	$camps  = $camps['ok'] ? (array) ( $camps['data']['data'] ?? array() ) : array();
	$can    = cvc_admin_can( 'settings.update' );
	?>
	<section class="border border-slate-300 rounded-xl p-4 bg-white space-y-3">
		<h2 class="font-black text-ink">Bộ điều phối email <span class="text-xs font-normal text-ink-muted">– 1 email không bắt buộc / người / ngày, tối đa 3 / tuần, gửi theo giờ riêng của từng người</span></h2>
		<div class="grid lg:grid-cols-3 gap-4 text-sm">
			<div>
				<h3 class="font-bold mb-1">Hiệu quả 28 ngày</h3>
				<table class="w-full tabular-nums"><tr class="text-left text-ink-muted"><th>Loại</th><th>Gửi</th><th>Click</th><th>Làm bài 48h</th></tr>
					<?php foreach ( (array) ( $p['kinds'] ?? array() ) as $r ) : ?>
						<tr class="border-t border-slate-200"><td class="py-1"><?php echo esc_html( $kl[ (string) $r['kind'] ] ?? (string) $r['kind'] ); ?></td><td><?php echo (int) $r['sent']; ?></td><td><?php echo esc_html( (string) $r['click_rate'] ); ?>%</td><td><b><?php echo esc_html( (string) $r['act48_rate'] ); ?>%</b></td></tr>
					<?php endforeach; ?>
				</table>
				<p class="text-xs text-ink-muted mt-1">Click đếm từ 11/12 (liên kết ký số, bỏ lượt quét tự động). <?php echo (int) ( $p['clicks_28d'] ?? 0 ); ?> click, <?php echo (int) ( $p['answers_28d'] ?? 0 ); ?> câu trả lời trong email.</p>
			</div>
			<div>
				<h3 class="font-bold mb-1">Nhóm đối chứng (khóa <?php echo esc_html( (string) ( $h['key'] ?? '' ) ); ?>)</h3>
				<table class="w-full tabular-nums"><tr class="text-left text-ink-muted"><th>Nhóm</th><th>Người</th><th>Học 7 ngày</th><th>Học 30 ngày</th></tr>
					<?php foreach ( array( 'treatment' => 'Nhận email', 'holdout' => 'Đối chứng 10%' ) as $gk => $gl ) : $g = (array) ( $h[ $gk ] ?? array() ); ?>
						<tr class="border-t border-slate-200"><td class="py-1"><?php echo esc_html( $gl ); ?></td><td><?php echo (int) ( $g['users'] ?? 0 ); ?></td><td><?php echo esc_html( null !== ( $g['active7_rate'] ?? null ) ? $g['active7_rate'] . '%' : '–' ); ?></td><td><?php echo esc_html( null !== ( $g['active30_rate'] ?? null ) ? $g['active30_rate'] . '%' : '–' ); ?></td></tr>
					<?php endforeach; ?>
				</table>
				<p class="text-xs text-ink-muted mt-1">Tài khoản tạo trước 30 ngày. Nhóm đối chứng chỉ nhận email bắt buộc và tin sắp hết hạn; chênh lệch hai nhóm = hiệu quả thật của email. Cần ≥ 4 tuần mới so sánh được.</p>
			</div>
			<div>
				<h3 class="font-bold mb-1">Giai đoạn</h3>
				<ul class="space-y-0.5"><?php foreach ( $st as $sk => $sl ) : ?><li><?php echo esc_html( $sl ); ?>: <b class="tabular-nums"><?php echo (int) ( ( (array) ( $p['stages'] ?? array() ) )[ $sk ] ?? 0 ); ?></b></li><?php endforeach; ?></ul>
				<p class="text-xs text-ink-muted mt-2">Ngày nhận bản tin: <?php foreach ( $days as $dk => $dl ) { echo esc_html( $dl . ' ' . (int) ( ( (array) ( $p['slots'] ?? array() ) )[ $dk ] ?? 0 ) . '  ' ); } ?></p>
				<p class="text-xs text-ink-muted">Chặn gửi: <?php echo (int) ( ( (array) ( $p['suppressed'] ?? array() ) )['bounce'] ?? 0 ); ?> bounce, <?php echo (int) ( ( (array) ( $p['suppressed'] ?? array() ) )['complaint'] ?? 0 ); ?> báo spam. <?php echo empty( $p['ses_last_event'] ) ? '<b>Chưa nhận thông báo nào từ Amazon SES</b> – cần cấu hình SNS (xem tài liệu dự án).' : esc_html( 'SES gần nhất: ' . (string) ( $p['ses_last_event']['type'] ?? '' ) . ' ' . (string) ( $p['ses_last_event']['at'] ?? '' ) ); // phpcs:ignore ?></p>
			</div>
		</div>
	</section>

	<section class="border border-slate-300 rounded-xl p-4 bg-white space-y-3">
		<h2 class="font-black text-ink">Chiến dịch phát rải <span class="text-xs font-normal text-ink-muted">– gửi trong N ngày theo giờ riêng từng người; ngày đầu 15% người nhận, tự tạm dừng khi có ≥ 2 báo spam hoặc bounce ≥ 5%</span></h2>
		<p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded p-2">Chỉ email học tập / dịch vụ. Chưa gửi thư quảng cáo [QC] cho tới khi có tên pháp nhân, địa chỉ, số điện thoại ở chân thư (Nghị định 91/2020/NĐ-CP).</p>
		<?php if ( $camps ) : ?>
			<table class="w-full text-sm tabular-nums"><tr class="text-left text-ink-muted"><th>Chiến dịch</th><th>Trạng thái</th><th>Bắt đầu</th><th>Gửi</th><th>Click</th><th></th></tr>
				<?php foreach ( $camps as $c ) : $cs = (array) ( $c['stats'] ?? array() ); ?>
					<tr class="border-t border-slate-200"><td class="py-1"><b><?php echo esc_html( (string) $c['name'] ); ?></b><br><span class="text-xs text-ink-muted"><?php echo esc_html( (string) $c['subject'] ); ?><?php echo ! empty( $c['note'] ) ? ' · ' . esc_html( (string) $c['note'] ) : ''; ?></span></td>
						<td><?php echo esc_html( array( 'draft' => 'Nháp', 'running' => 'Đang chạy', 'paused' => 'Tạm dừng', 'done' => 'Xong' )[ (string) $c['status'] ] ?? (string) $c['status'] ); ?></td>
						<td><?php echo ! empty( $c['start_at'] ) ? esc_html( wp_date( 'd/m H:i', strtotime( (string) $c['start_at'] . ' UTC' ) ) . ' · ' . (int) $c['days'] . ' ngày' ) : '–'; ?></td>
						<td><?php echo (int) ( $cs['sent'] ?? 0 ); ?></td><td><?php echo (int) ( $cs['clicked'] ?? 0 ); ?></td>
						<td class="whitespace-nowrap"><?php if ( $can ) : foreach ( array( 'campaign-test' => array( 'Gửi thử', '' ), 'campaign-status' => array( 'running' === $c['status'] ? 'Tạm dừng' : 'Chạy', 'running' === $c['status'] ? 'paused' : 'running' ) ) as $op => $btn ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline"><?php wp_nonce_field( 'cvc_admin_email_retention' ); ?><input type="hidden" name="action" value="cvc_admin_email_retention"><input type="hidden" name="op" value="<?php echo esc_attr( $op ); ?>"><input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>"><input type="hidden" name="status" value="<?php echo esc_attr( $btn[1] ); ?>"><button class="text-xs font-bold underline mr-2"><?php echo esc_html( $btn[0] ); ?></button></form>
						<?php endforeach; endif; ?></td></tr>
				<?php endforeach; ?>
			</table>
		<?php endif; ?>
		<?php if ( $can ) : ?>
			<details class="text-sm"><summary class="cursor-pointer font-bold">+ Tạo chiến dịch</summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid sm:grid-cols-2 gap-2 mt-2">
					<?php wp_nonce_field( 'cvc_admin_email_retention' ); ?><input type="hidden" name="action" value="cvc_admin_email_retention"><input type="hidden" name="op" value="campaign">
					<label>Mã (a-z, 0-9, -) <input name="key" required pattern="[a-z0-9-]+" class="w-full border border-slate-300 rounded px-2 py-1" placeholder="luat-moi-01-2027"></label>
					<label>Tên nội bộ <input name="name" required class="w-full border border-slate-300 rounded px-2 py-1"></label>
					<label class="sm:col-span-2">Tiêu đề email ({ten} = tên người nhận) <input name="subject" required maxlength="190" class="w-full border border-slate-300 rounded px-2 py-1"></label>
					<label class="sm:col-span-2">Dòng xem trước <input name="preheader" maxlength="190" class="w-full border border-slate-300 rounded px-2 py-1"></label>
					<label class="sm:col-span-2">Tiêu đề trong email <input name="title" required maxlength="190" class="w-full border border-slate-300 rounded px-2 py-1"></label>
					<label class="sm:col-span-2">Đoạn mở đầu (mỗi dòng 1 đoạn) <textarea name="intro" rows="3" class="w-full border border-slate-300 rounded px-2 py-1"></textarea></label>
					<label class="sm:col-span-2">Mục liên kết (mỗi dòng: Tiêu đề | mô tả | /duong-dan/ | Nút) <textarea name="items" rows="3" class="w-full border border-slate-300 rounded px-2 py-1" placeholder="Luật Quản lý thuế 2025 | Hiệu lực 01/7/2026 · 53 điều | /tuyen-dung-thue/ | Ôn ngay"></textarea></label>
					<label>Nút chính <input name="cta_label" class="w-full border border-slate-300 rounded px-2 py-1" placeholder="Ôn 10 câu hôm nay"></label>
					<label>Đường dẫn nút <input name="cta_path" class="w-full border border-slate-300 rounded px-2 py-1" placeholder="/on-hom-nay/"></label>
					<fieldset class="sm:col-span-2"><legend class="font-bold">Nhóm nhận (để trống = tất cả)</legend>
						<?php foreach ( $st as $sk => $sl ) : ?><label class="mr-3"><input type="checkbox" name="stages[]" value="<?php echo esc_attr( $sk ); ?>"> <?php echo esc_html( $sl ); ?></label><?php endforeach; ?>
						<br><?php foreach ( array( 'education' => 'Giáo dục', 'health' => 'Y tế', 'finance' => 'Tài chính', 'admin' => 'Hành chính' ) as $fk => $fl ) : ?><label class="mr-3"><input type="checkbox" name="families[]" value="<?php echo esc_attr( $fk ); ?>"> <?php echo esc_html( $fl ); ?></label><?php endforeach; ?>
					</fieldset>
					<label>Bắt đầu <input type="datetime-local" name="start_at" class="w-full border border-slate-300 rounded px-2 py-1"></label>
					<label>Số ngày phát rải <input type="number" name="days" min="1" max="14" value="5" class="w-full border border-slate-300 rounded px-2 py-1"></label>
					<p class="sm:col-span-2"><button class="px-4 py-2 rounded-lg bg-acc text-white font-bold">Lưu nháp</button> <span class="text-xs text-ink-muted">Lưu xong bấm "Gửi thử" để xem email, rồi "Chạy".</span></p>
				</form>
			</details>
		<?php endif; ?>
	</section>
	<?php
}

function cvc_admin_handle_email_campaign( string $op, string $token, string $back ): void {
	// phpcs:disable WordPress.Security.NonceVerification -- đã check_admin_referer ở hàm gọi.
	$api = new CVC_Api_Client( null, 60 );
	$id  = absint( $_POST['id'] ?? 0 );
	if ( 'campaign-status' === $op ) {
		$r = $api->post( '/api/admin/email-campaigns/' . $id . '/status', array( 'status' => sanitize_key( wp_unslash( $_POST['status'] ?? '' ) ) ), $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $r['ok'] ? 'Đã đổi trạng thái chiến dịch.' : cvc_admin_error_message( $r ) );
		return;
	}
	if ( 'campaign-test' === $op ) {
		$r = $api->post( '/api/admin/email-campaigns/' . $id . '/test', array(), $token );
		cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $r['ok'] ? 'Đã gửi thử chiến dịch tới hộp thư của bạn.' : cvc_admin_error_message( $r ) );
		return;
	}
	$lines = static fn ( string $f ): array => array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) wp_unslash( $_POST[ $f ] ?? '' ) ) ?: array() ) ) );
	$items = array();
	foreach ( $lines( 'items' ) as $ln ) {
		$p = array_map( 'trim', explode( '|', $ln ) );
		$items[] = array( 'title' => sanitize_text_field( $p[0] ?? '' ), 'meta' => sanitize_text_field( $p[1] ?? '' ), 'path' => '/' . ltrim( sanitize_text_field( $p[2] ?? '/' ), '/' ), 'cta' => sanitize_text_field( $p[3] ?? 'Xem' ) );
	}
	$start = sanitize_text_field( wp_unslash( $_POST['start_at'] ?? '' ) );
	$body  = array(
		'key'       => sanitize_key( wp_unslash( $_POST['key'] ?? '' ) ),
		'name'      => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
		'subject'   => sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) ),
		'preheader' => sanitize_text_field( wp_unslash( $_POST['preheader'] ?? '' ) ),
		'start_at'  => '' !== $start ? gmdate( 'Y-m-d H:i:s', (int) strtotime( $start . ' Asia/Ho_Chi_Minh' ) ) : null,
		'days'      => max( 1, min( 14, absint( $_POST['days'] ?? 5 ) ) ),
		'segment'   => array( 'stages' => array_map( 'sanitize_key', (array) wp_unslash( $_POST['stages'] ?? array() ) ), 'families' => array_map( 'sanitize_key', (array) wp_unslash( $_POST['families'] ?? array() ) ) ),
		'content'   => array( 'title' => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ), 'intro' => array_map( 'sanitize_text_field', $lines( 'intro' ) ), 'items' => $items,
			'cta' => array( 'label' => sanitize_text_field( wp_unslash( $_POST['cta_label'] ?? '' ) ), 'path' => '/' . ltrim( sanitize_text_field( wp_unslash( $_POST['cta_path'] ?? '/' ) ), '/' ) ) ),
	);
	// phpcs:enable
	$r = $api->post( '/api/admin/email-campaigns', $body, $token );
	cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', $r['ok'] ? 'Đã lưu chiến dịch (nháp).' : cvc_admin_error_message( $r ) );
}
