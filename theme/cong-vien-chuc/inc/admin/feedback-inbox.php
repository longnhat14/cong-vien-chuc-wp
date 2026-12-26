<?php
/**
 * Quản trị → Hộp góp ý (26/12/2026): một hộp chung cho báo sai câu / đề, góp ý trang, câu hỏi nhanh sau lượt làm,
 * bổ sung thông tin tin tuyển dụng, báo sai thông tin tin; tab riêng cho lỗi kỹ thuật (JS, 500, bấm nhiều lần).
 * Trạng thái: mới / đã sửa / bỏ qua. "Đã sửa" báo lại người gửi (chuông thông báo) và có thể tặng ngày gói tháng.
 * API: GET /api/admin/feedback, POST /api/admin/feedback/{id}/status, GET /api/admin/feedback/{id}/files/{n}.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_fbi_url( array $args = array() ): string {
	return cvc_admin_url( 'gop-y', null, array_filter( $args, static fn ( $v ) => '' !== (string) $v && null !== $v ) );
}

/** Số mục mới (huy hiệu menu), lưu đệm 2 phút. */
function cvc_fbi_badge(): array {
	$key = 'cvc_fbi_badge';
	$v   = get_transient( $key );
	if ( ! is_array( $v ) ) {
		$res = cvc_admin_api_get( '/api/admin/feedback/summary' );
		$v   = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
		set_transient( $key, $v, 2 * MINUTE_IN_SECONDS );
	}

	return array( 'user' => (int) ( $v['user'] ?? 0 ), 'tech' => (int) ( $v['tech'] ?? 0 ) );
}

function cvc_admin_render_feedback_inbox(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$status = sanitize_key( (string) ( $_GET['tt'] ?? 'new' ) );
	$status = in_array( $status, array( 'new', 'fixed', 'ignored' ), true ) ? $status : 'new';
	$group  = 'tech' === ( $_GET['nhom'] ?? '' ) ? 'tech' : 'user';
	$kind   = sanitize_key( (string) ( $_GET['loai'] ?? '' ) );
	$page   = max( 1, absint( $_GET['trang'] ?? 1 ) );
	// phpcs:enable
	$res    = cvc_admin_api_get( '/api/admin/feedback', array_filter( array( 'status' => $status, 'group' => $group, 'kind' => $kind, 'page' => $page, 'per_page' => 20 ) ) );
	$data   = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$items  = (array) ( $data['items'] ?? array() );
	$counts = (array) ( $data['counts'] ?? array() );
	$bykind = (array) ( $data['by_kind'] ?? array() );
	$kinds  = (array) ( $data['kinds'] ?? array() );
	$reward = (array) ( $data['reward'] ?? array() );
	$pg     = (array) ( $data['pagination'] ?? array() );
	$can    = cvc_admin_can( 'question.update' );
	$st_lbl = array( 'new' => 'Mới', 'fixed' => 'Đã sửa', 'ignored' => 'Bỏ qua' );
	$tz     = wp_timezone();
	$when   = static function ( $iso ) use ( $tz ): string {
		if ( empty( $iso ) ) {
			return '';
		}
		try {
			return ( new DateTimeImmutable( (string) $iso ) )->setTimezone( $tz )->format( 'd/m H:i' );
		} catch ( Exception $e ) {
			return '';
		}
	};
	?>
	<header class="space-y-1">
		<h1 class="text-2xl font-black text-ink">Hộp góp ý</h1>
		<p class="text-sm text-ink-muted">Mọi báo cáo của người dùng về một chỗ: báo sai câu, đề, thông tin tin; góp ý trang; câu hỏi nhanh sau lượt làm; bổ sung thông tin tin tuyển dụng. Bấm <b>Đã sửa</b> thì người gửi (đã đăng nhập) nhận thông báo trên chuông<?php echo (int) ( $reward['days'] ?? 0 ) > 0 ? '; tích <b>Tặng thưởng</b> để cộng ' . (int) $reward['days'] . ' ngày gói tháng (tối đa ' . (int) ( $reward['monthly_cap'] ?? 0 ) . ' lần / người / 30 ngày)' : ''; ?>.</p>
	</header>
	<nav class="flex flex-wrap gap-2 text-sm" aria-label="Nhóm">
		<?php foreach ( array( 'user' => 'Người dùng gửi', 'tech' => 'Lỗi kỹ thuật tự ghi' ) as $g => $l ) : ?>
			<?php $n = (int) ( $counts[ $g ]['new'] ?? 0 ); ?>
			<a href="<?php echo esc_url( cvc_fbi_url( array( 'nhom' => 'tech' === $g ? 'tech' : '' ) ) ); ?>" class="px-3 py-1.5 rounded-xl font-bold border <?php echo $g === $group ? 'bg-acc text-white border-acc' : 'bg-white text-ink-2 border-slate-300'; ?>"><?php echo esc_html( $l . ( $n ? ' (' . $n . ' mới)' : '' ) ); ?></a>
		<?php endforeach; ?>
	</nav>
	<nav class="flex flex-wrap gap-2 text-sm" aria-label="Trạng thái">
		<?php foreach ( $st_lbl as $k => $l ) : ?>
			<a href="<?php echo esc_url( cvc_fbi_url( array( 'nhom' => 'tech' === $group ? 'tech' : '', 'tt' => 'new' === $k ? '' : $k ) ) ); ?>" class="px-3 py-1 rounded-xl border <?php echo $k === $status ? 'bg-acc-soft text-acc border-acc-line font-bold' : 'bg-white text-ink-2 border-slate-300'; ?>"><?php echo esc_html( $l . ' (' . (int) ( $counts[ $group ][ $k ] ?? 0 ) . ')' ); ?></a>
		<?php endforeach; ?>
		<?php if ( $bykind ) : ?>
			<span class="text-ink-muted px-1">·</span>
			<a href="<?php echo esc_url( cvc_fbi_url( array( 'nhom' => 'tech' === $group ? 'tech' : '', 'tt' => 'new' === $status ? '' : $status ) ) ); ?>" class="px-2 py-1 <?php echo '' === $kind ? 'font-bold text-acc' : 'text-ink-2'; ?>">Tất cả loại</a>
			<?php foreach ( $bykind as $k => $n ) : ?>
				<a href="<?php echo esc_url( cvc_fbi_url( array( 'nhom' => 'tech' === $group ? 'tech' : '', 'tt' => 'new' === $status ? '' : $status, 'loai' => $k ) ) ); ?>" class="px-2 py-1 <?php echo $k === $kind ? 'font-bold text-acc' : 'text-ink-2'; ?>"><?php echo esc_html( (string) ( $kinds[ $k ] ?? $k ) . ' (' . (int) $n . ')' ); ?></a>
			<?php endforeach; ?>
		<?php endif; ?>
	</nav>
	<?php if ( ! $res['ok'] ) : ?>
		<div class="dz-card text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></div>
		<?php return; ?>
	<?php endif; ?>
	<?php if ( empty( $items ) ) : ?>
		<div class="dz-card text-sm text-ink-muted">Không có mục nào ở đây.</div>
	<?php endif; ?>
	<?php foreach ( $items as $it ) : ?>
		<?php
		$ctx  = (array) ( $it['context'] ?? array() );
		$user = (array) ( $it['user'] ?? array() );
		$tech = 'tech' === $group;
		$links = array();
		if ( ! empty( $ctx['question_id'] ) ) {
			$links[] = array( 'Câu #' . (int) $ctx['question_id'], cvc_admin_url( 'questions', (int) $ctx['question_id'] ) );
		}
		if ( ! empty( $ctx['exam_id'] ) ) {
			$links[] = array( 'Đề #' . (int) $ctx['exam_id'], cvc_admin_url( 'exams', (int) $ctx['exam_id'] ) );
		}
		if ( ! empty( $ctx['recruitment_id'] ) ) {
			$links[] = array( 'Tin #' . (int) $ctx['recruitment_id'] . ( ! empty( $ctx['recruitment_title'] ) ? ' – ' . mb_substr( (string) $ctx['recruitment_title'], 0, 60 ) : '' ), cvc_admin_url( 'recruitments', (int) $ctx['recruitment_id'] ) );
		}
		if ( 'question_report' === ( $it['source_type'] ?? '' ) ) {
			$links[] = array( 'Trang Báo câu sai (ẩn / sửa câu)', cvc_admin_url( 'thu-thap', null, array( 'xem' => 'bao-cau-sai' ) ) );
		} elseif ( 'exam_syllabus' === ( $it['source_type'] ?? '' ) && ! empty( $ctx['recruitment_id'] ) ) {
			$links[] = array( 'Duyệt tài liệu ôn tập ở trang tin (đọc chữ, trích danh mục)', cvc_admin_url( 'recruitments', (int) $ctx['recruitment_id'] ) . '#tai-lieu-on-tap' );
		} elseif ( 'recruitment_report' === ( $it['source_type'] ?? '' ) ) {
			$links[] = array( 'Trang Báo sai thông tin tin', cvc_admin_url( 'don-vi', null, array( 'xem' => 'hang-cho' ) ) );
		}
		?>
		<article class="dz-card space-y-2" id="gy-<?php echo (int) $it['id']; ?>">
			<div class="flex flex-wrap items-center justify-between gap-2 text-xs">
				<span class="font-bold text-ink">#<?php echo (int) $it['id']; ?> · <?php echo esc_html( (string) $it['kind_label'] ); ?><?php echo ! empty( $it['reason_label'] ) ? ' · <span class="dz-tag is-warn">' . esc_html( (string) $it['reason_label'] ) . '</span>' : ''; ?><?php echo $tech && (int) $it['occurrences'] > 1 ? ' · <b>' . (int) $it['occurrences'] . ' lần</b>' : ''; ?></span>
				<span class="text-ink-muted"><?php echo esc_html( $tech ? 'Gần nhất ' . $when( $it['last_seen_at'] ?? '' ) . ' · lần đầu ' . $when( $it['created_at'] ?? '' ) : $when( $it['created_at'] ?? '' ) ); ?></span>
			</div>
			<?php if ( ! empty( $it['message'] ) ) : ?>
				<p class="text-sm text-ink whitespace-pre-line <?php echo $tech ? 'font-mono text-xs' : ''; ?>"><?php echo esc_html( (string) $it['message'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $ctx['question_text'] ) ) : ?>
				<p class="text-xs text-ink-muted"><b>Câu:</b> <?php echo esc_html( (string) $ctx['question_text'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $ctx['exam_title'] ) ) : ?>
				<p class="text-xs text-ink-muted"><b>Đề:</b> <?php echo esc_html( (string) $ctx['exam_title'] ); ?></p>
			<?php endif; ?>
			<p class="text-xs text-ink-muted">
				<?php if ( ! empty( $it['page_url'] ) ) : ?><a class="text-acc break-all" href="<?php echo esc_url( (string) $it['page_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( mb_substr( (string) $it['page_url'], 0, 120 ) ); ?></a><br><?php endif; ?>
				<?php
				$env = array_filter( array( $ctx['device'] ?? '', $ctx['browser'] ?? '', ! empty( $ctx['viewport'] ) ? 'màn ' . $ctx['viewport'] : '', ! empty( $ctx['where'] ) ? 'ở ' . $ctx['where'] : '' ) );
				echo esc_html( implode( ' · ', $env ) );
				if ( ! $tech ) {
					echo ' · ' . ( $user ? esc_html( (string) ( $user['name'] ?? '' ) ) . ' (' . esc_html( (string) ( $user['email'] ?? '' ) ) . ')' : 'khách (chưa đăng nhập)' );
				}
				?>
			</p>
			<?php if ( $tech && ( ! empty( $ctx['file'] ) || ! empty( $ctx['selector'] ) || ! empty( $ctx['route'] ) ) ) : ?>
				<p class="text-xs font-mono text-ink-2 break-all"><?php echo esc_html( trim( ( $ctx['method'] ?? '' ) . ' ' . ( $ctx['route'] ?? '' ) . ' ' . ( $ctx['file'] ?? '' ) . ( ! empty( $ctx['line'] ) ? ':' . $ctx['line'] : '' ) . ' ' . ( $ctx['selector'] ?? '' ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( $tech && ! empty( $ctx['stack'] ) ) : ?>
				<details class="text-xs"><summary class="cursor-pointer text-acc">Chi tiết (stack)</summary><pre class="whitespace-pre-wrap break-all text-[11px] mt-1"><?php echo esc_html( (string) $ctx['stack'] ); ?></pre></details>
			<?php endif; ?>
			<?php if ( ! empty( $it['files'] ) ) : ?>
				<div class="flex flex-wrap gap-3 text-xs">
					<?php foreach ( (array) $it['files'] as $f ) : ?>
						<?php $furl = wp_nonce_url( add_query_arg( array( 'action' => 'cvc_admin_fb_file', 'id' => (int) $it['id'], 'n' => (int) $f['n'] ), admin_url( 'admin-post.php' ) ), 'cvc_admin_fb_file' ); ?>
						<a class="text-acc font-bold" href="<?php echo esc_url( $furl ); ?>" target="_blank" rel="noopener">
							<?php if ( in_array( (string) ( $f['mime'] ?? '' ), array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) : ?>
								<img src="<?php echo esc_url( $furl ); ?>" alt="<?php echo esc_attr( (string) $f['name'] ); ?>" loading="lazy" class="max-h-40 border border-slate-300">
							<?php else : ?>
								⤓ <?php echo esc_html( (string) $f['name'] . ' (' . size_format( (int) $f['size'] ) . ')' ); ?>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $links ) : ?>
				<p class="text-xs flex flex-wrap gap-3">
					<?php foreach ( $links as $l ) : ?>
						<a class="text-acc font-bold" href="<?php echo esc_url( $l[1] ); ?>"><?php echo esc_html( $l[0] ); ?> →</a>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>
			<?php if ( ! empty( $it['admin_note'] ) || ! empty( $it['reward_days'] ) || ! empty( $it['notified'] ) ) : ?>
				<p class="text-xs text-acc"><?php echo esc_html( trim( ( ! empty( $it['admin_note'] ) ? 'Ghi chú: ' . $it['admin_note'] . ' ' : '' ) . ( ! empty( $it['reward_days'] ) ? '· Đã tặng ' . (int) $it['reward_days'] . ' ngày gói tháng ' : '' ) . ( ! empty( $it['notified'] ) ? '· Đã báo người gửi' : '' ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( $can ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex flex-wrap items-end gap-2 text-sm border-t border-slate-200 pt-2">
					<?php wp_nonce_field( 'cvc_admin_fb' ); ?>
					<input type="hidden" name="action" value="cvc_admin_fb">
					<input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
					<input type="hidden" name="back" value="<?php echo esc_attr( cvc_fbi_url( array( 'nhom' => $tech ? 'tech' : '', 'tt' => 'new' === $status ? '' : $status, 'loai' => $kind, 'trang' => $page > 1 ? $page : '' ) ) ); ?>">
					<?php if ( 'new' === $status ) : ?>
						<label class="flex-1 min-w-[200px]"><span class="block text-xs text-ink-muted">Ghi chú (gửi kèm thông báo cho người báo)</span><input type="text" name="admin_note" maxlength="2000" class="<?php echo esc_attr( cvc_admin_input_class() ); ?>"></label>
						<?php if ( ! $tech && ! empty( $user ) && 'ux' !== $it['kind'] && (int) ( $reward['days'] ?? 0 ) > 0 ) : ?>
							<label class="flex items-center gap-1 text-xs py-2"><input type="checkbox" name="reward" value="1" checked> Tặng thưởng <?php echo (int) $reward['days']; ?> ngày</label>
						<?php endif; ?>
						<button type="submit" name="status" value="fixed" class="px-3 py-2 rounded-xl bg-acc text-white font-bold">Đã sửa</button>
						<button type="submit" name="status" value="ignored" class="px-3 py-2 rounded-xl border border-slate-300 bg-white font-bold">Bỏ qua</button>
					<?php else : ?>
						<span class="text-xs text-ink-muted py-2"><?php echo esc_html( $st_lbl[ $status ] . ' lúc ' . $when( $it['resolved_at'] ?? '' ) ); ?></span>
						<button type="submit" name="status" value="new" class="px-3 py-2 rounded-xl border border-slate-300 bg-white font-bold">Mở lại</button>
					<?php endif; ?>
				</form>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
	<?php if ( (int) ( $pg['last_page'] ?? 1 ) > 1 ) : ?>
		<?php $base = array( 'nhom' => 'tech' === $group ? 'tech' : '', 'tt' => 'new' === $status ? '' : $status, 'loai' => $kind ); ?>
		<nav class="flex justify-between text-sm">
			<?php echo $page > 1 ? '<a class="text-acc font-bold" href="' . esc_url( cvc_fbi_url( $base + array( 'trang' => $page - 1 ) ) ) . '">← Trang trước</a>' : '<span></span>'; ?>
			<span class="text-ink-muted">Trang <?php echo (int) $page; ?> / <?php echo (int) $pg['last_page']; ?> (<?php echo (int) ( $pg['total'] ?? 0 ); ?> mục)</span>
			<?php echo $page < (int) $pg['last_page'] ? '<a class="text-acc font-bold" href="' . esc_url( cvc_fbi_url( $base + array( 'trang' => $page + 1 ) ) ) . '">Trang sau →</a>' : '<span></span>'; ?>
		</nav>
	<?php endif; ?>
	<?php
}

add_action( 'admin_post_cvc_admin_fb', 'cvc_admin_handle_fb' );
add_action( 'admin_post_nopriv_cvc_admin_fb', 'cvc_admin_handle_fb' );

function cvc_admin_handle_fb(): void {
	check_admin_referer( 'cvc_admin_fb' );
	$token = cvc_admin_require_staff();
	$back  = esc_url_raw( wp_unslash( (string) ( $_POST['back'] ?? '' ) ) );
	$back  = '' !== $back && str_starts_with( $back, home_url( '/quan-tri/gop-y/' ) ) ? $back : cvc_fbi_url();
	if ( ! cvc_admin_can( 'question.update' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền xử lý góp ý.' );
		return;
	}
	$id     = absint( $_POST['id'] ?? 0 );
	$status = sanitize_key( (string) ( $_POST['status'] ?? '' ) );
	if ( ! $id || ! in_array( $status, array( 'new', 'fixed', 'ignored' ), true ) ) {
		cvc_admin_redirect( $back, 'error', 'Thao tác không hợp lệ.' );
		return;
	}
	$res = ( new CVC_Api_Client( null, 30 ) )->post(
		'/api/admin/feedback/' . $id . '/status',
		array(
			'status'     => $status,
			'admin_note' => sanitize_text_field( wp_unslash( (string) ( $_POST['admin_note'] ?? '' ) ) ),
			'reward'     => ! empty( $_POST['reward'] ),
		),
		$token
	);
	delete_transient( 'cvc_fbi_badge' );
	cvc_admin_redirect( $back, $res['ok'] ? 'success' : 'error', $res['ok'] ? (string) ( $res['data']['message'] ?? 'Đã cập nhật.' ) : cvc_admin_error_message( $res ) );
}

/** Xem / tải tệp đính kèm - proxy kèm token của nhân viên (tệp không bao giờ phục vụ công khai). */
add_action( 'admin_post_cvc_admin_fb_file', 'cvc_admin_handle_fb_file' );
add_action( 'admin_post_nopriv_cvc_admin_fb_file', 'cvc_admin_handle_fb_file' );

function cvc_admin_handle_fb_file(): void {
	check_admin_referer( 'cvc_admin_fb_file' );
	$token = cvc_admin_require_staff();
	if ( ! cvc_admin_can( 'question.view' ) ) {
		wp_die( 'Bạn không có quyền.', 403 );
	}
	$r = wp_remote_get(
		rtrim( (string) cvc_api_base_url(), '/' ) . '/api/admin/feedback/' . absint( $_GET['id'] ?? 0 ) . '/files/' . absint( $_GET['n'] ?? 0 ),
		array( 'timeout' => 60, 'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Accept' => '*/*' ) )
	);
	if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
		wp_die( 'Không tải được tệp.', 404 );
	}
	$type = (string) wp_remote_retrieve_header( $r, 'content-type' );
	$img  = (bool) preg_match( '#^image/(jpeg|png|webp)$#', $type );
	$disp = (string) wp_remote_retrieve_header( $r, 'content-disposition' );
	nocache_headers();
	header( 'Content-Type: ' . ( $img ? $type : 'application/octet-stream' ) );
	header( 'X-Content-Type-Options: nosniff' );
	header( "Content-Security-Policy: default-src 'none'; img-src 'self'; sandbox" );
	header( 'Content-Disposition: ' . ( '' !== $disp ? ( $img ? preg_replace( '/^attachment/i', 'inline', $disp ) : preg_replace( '/^inline/i', 'attachment', $disp ) ) : ( $img ? 'inline' : 'attachment' ) ) );
	echo wp_remote_retrieve_body( $r ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
