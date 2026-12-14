<?php
/**
 * Quản trị → Thu thập → Kinh nghiệm kỳ thi (14/12/2026, PR1).
 * Duyệt phiếu thí sinh chia sẻ; sửa câu tái dựng, đánh dấu "đã xác minh" khi có căn cứ Điều luật.
 * API: GET /api/admin/exam-experiences, POST /api/admin/exam-experiences/{id}/review.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_axp_url( string $status = 'pending', int $page = 1 ): string {
	$args = array( 'xem' => 'kinh-nghiem-thi' );
	if ( 'pending' !== $status ) {
		$args['tt'] = $status;
	}
	if ( $page > 1 ) {
		$args['trang'] = $page;
	}

	return cvc_admin_url( 'thu-thap', null, $args );
}

function cvc_admin_render_exam_experiences(): void {
	$status = sanitize_key( (string) ( $_GET['tt'] ?? 'pending' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$status = in_array( $status, array( 'pending', 'approved', 'rejected' ), true ) ? $status : 'pending';
	$page   = max( 1, absint( $_GET['trang'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$res    = cvc_admin_api_get( '/api/admin/exam-experiences', array( 'status' => $status, 'page' => $page, 'per_page' => 15 ) );
	$data   = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$items  = (array) ( $data['items'] ?? array() );
	$counts = (array) ( $data['counts'] ?? array() );
	$pg     = (array) ( $data['pagination'] ?? array() );
	$can    = cvc_admin_can( 'recruitment.publish' );
	$labels = array( 'pending' => 'Chờ duyệt', 'approved' => 'Đã đăng', 'rejected' => 'Từ chối' );
	$inp    = cvc_admin_input_class();
	?>
	<header>
		<h1 class="text-2xl font-black text-ink">Kinh nghiệm kỳ thi</h1>
		<p class="text-sm text-ink-muted">Thí sinh chia sẻ chủ đề, câu nhớ lại và kinh nghiệm sau kỳ thi. Duyệt → hiện trên trang tin, tên lên bảng tôn vinh (theo cài đặt hiển thị của người gửi), ghi sổ đóng góp. Câu tái dựng chỉ đánh dấu "đã xác minh" khi ghi được căn cứ (Điều, văn bản) và đáp án.</p>
	</header>
	<?php cvc_ingestion_tabs( 'kinh-nghiem-thi' ); ?>
	<?php if ( ! $res['ok'] ) : ?>
		<div class="dz-card text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></div>
		<?php return; ?>
	<?php endif; ?>
	<nav class="flex flex-wrap gap-2 text-sm">
		<?php foreach ( $labels as $k => $l ) : ?>
			<a href="<?php echo esc_url( cvc_axp_url( $k ) ); ?>" class="px-3 py-1.5 rounded-xl font-bold border <?php echo $k === $status ? 'bg-acc-soft text-acc border-acc-line' : 'bg-white text-ink-2 border-slate-300'; ?>"><?php echo esc_html( $l . ' (' . (int) ( $counts[ $k ] ?? 0 ) . ')' ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php $plg = (array) ( $data['pledges'] ?? array() ); ?>
	<p class="text-sm text-ink-muted">Lời hẹn chia sẻ: <b><?php echo (int) ( $plg['active'] ?? 0 ); ?></b> đang hẹn (<?php echo (int) ( $plg['upcoming_14d'] ?? 0 ); ?> người thi trong 14 ngày tới) · <?php echo (int) ( $plg['fulfilled'] ?? 0 ); ?> đã gửi phiếu · <?php echo (int) ( $plg['cancelled'] ?? 0 ); ?> đã hủy · <?php echo (int) ( $plg['emails_7d'] ?? 0 ); ?> email nhắc trong 7 ngày.</p>
	<?php if ( empty( $items ) ) : ?>
		<div class="dz-card text-sm text-ink-muted">Không có phiếu nào trong mục này.</div>
	<?php endif; ?>
	<?php foreach ( $items as $it ) : ?>
		<?php $it = (array) $it; ?>
		<article class="dz-card space-y-3">
			<div class="flex flex-wrap items-center justify-between gap-2 text-xs">
				<span class="font-bold text-ink">Phiếu #<?php echo (int) $it['id']; ?> · <?php echo esc_html( (string) ( $it['user_name'] ?? '?' ) ); ?> <span class="text-ink-muted">(<?php echo esc_html( (string) ( $it['user_email'] ?? '' ) ); ?>)</span></span>
				<span class="text-ink-muted"><?php echo esc_html( wp_date( 'd/m/Y H:i', strtotime( (string) $it['created_at'] . ' UTC' ) ) ); ?><?php echo ! empty( $it['is_first'] ) ? ' · <b>Người mở đường</b>' : ''; ?></span>
			</div>
			<p class="font-bold text-ink">
				<?php if ( ! empty( $it['rec_slug'] ) ) : ?><a class="text-acc" target="_blank" rel="noopener" href="<?php echo esc_url( cvc_recruitment_url( (string) $it['rec_slug'] ) . '#kinh-nghiem-thi' ); ?>"><?php echo esc_html( (string) $it['rec_title'] ); ?></a><?php else : ?><?php echo esc_html( (string) ( $it['exam_label'] ?? '(không ghi kỳ thi)' ) ); ?><?php endif; ?>
			</p>
			<p class="text-sm text-ink-2"><?php echo esc_html( implode( ' · ', array_filter( array( (string) $it['round_label'], $it['exam_date'] ? 'ngày ' . wp_date( 'd/m/Y', strtotime( (string) $it['exam_date'] ) ) : '', 'may' === $it['exam_mode'] ? 'thi máy' : ( 'giay' === $it['exam_mode'] ? 'thi giấy' : '' ), $it['question_count'] ? (int) $it['question_count'] . ' câu' : '', $it['duration_minutes'] ? (int) $it['duration_minutes'] . ' phút' : '', $it['difficulty_label'] ? 'độ khó: ' . $it['difficulty_label'] : '', null !== $it['similarity'] ? 'giống đề ôn ~' . (int) $it['similarity'] . '%' : '', $it['result_label'] ? (string) $it['result_label'] : '' ) ) ) ); ?></p>
			<?php if ( ! empty( $it['topics'] ) ) : ?>
				<p class="text-sm"><b>Chủ đề:</b> <?php echo esc_html( implode( ' · ', array_map( static fn ( $t ) => trim( ( $t['number'] ?? '' ) . ( ! empty( $t['label'] ) ? ' ' . $t['label'] : '' ) ), (array) $it['topics'] ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $it['advice'] ) ) : ?>
				<p class="text-sm"><b>Kinh nghiệm:</b> <?php echo esc_html( (string) $it['advice'] ); ?></p>
			<?php endif; ?>
			<?php if ( $can && 'pending' === $status ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-3 text-sm">
					<?php wp_nonce_field( 'cvc_admin_xp' ); ?>
					<input type="hidden" name="action" value="cvc_admin_xp">
					<input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
					<?php foreach ( (array) $it['questions'] as $i => $q ) : ?>
						<div class="border border-slate-200 rounded-xl p-2 space-y-1">
							<label class="block"><span class="text-xs text-ink-muted">Câu <?php echo (int) $i + 1; ?> (<?php echo esc_html( (string) ( $q['confidence'] ?? '' ) ); ?>)</span><textarea name="q[<?php echo (int) $i; ?>][text]" rows="2" class="<?php echo esc_attr( $inp ); ?>"><?php echo esc_textarea( (string) $q['text'] ); ?></textarea></label>
							<div class="grid gap-2 md:grid-cols-2">
								<label class="block"><span class="text-xs text-ink-muted">Đáp án</span><input type="text" name="q[<?php echo (int) $i; ?>][answer]" value="<?php echo esc_attr( (string) ( $q['answer'] ?? '' ) ); ?>" class="<?php echo esc_attr( $inp ); ?>"></label>
								<label class="block"><span class="text-xs text-ink-muted">Căn cứ (Điều, văn bản) – bắt buộc để đánh dấu đã xác minh</span><input type="text" name="q[<?php echo (int) $i; ?>][basis]" value="<?php echo esc_attr( (string) ( $q['basis'] ?? '' ) ); ?>" placeholder="VD: khoản 2 Điều 25 Luật Viên chức 129/2025/QH15" class="<?php echo esc_attr( $inp ); ?>"></label>
							</div>
							<label class="inline-flex items-center gap-2"><input type="checkbox" name="q[<?php echo (int) $i; ?>][verified]" value="1"> Đáp án đã xác minh theo căn cứ</label>
							<label class="inline-flex items-center gap-2 ml-4"><input type="checkbox" name="q[<?php echo (int) $i; ?>][remove]" value="1"> Bỏ câu này</label>
						</div>
					<?php endforeach; ?>
					<div class="flex flex-wrap items-end gap-2">
						<label class="flex-1 min-w-[220px]"><span class="block text-xs text-ink-muted">Ghi chú (gửi cho người dùng khi từ chối)</span><input type="text" name="note" maxlength="500" class="<?php echo esc_attr( $inp ); ?>"></label>
						<button type="submit" name="decision" value="approve" class="px-3 py-2 rounded-xl bg-acc text-white font-bold">Duyệt & đăng</button>
						<button type="submit" name="decision" value="reject" class="px-3 py-2 rounded-xl border border-slate-300 bg-white font-bold">Từ chối</button>
					</div>
				</form>
			<?php elseif ( ! empty( $it['questions'] ) ) : ?>
				<ul class="text-sm list-disc pl-5"><?php foreach ( (array) $it['questions'] as $q ) : ?><li><?php echo esc_html( (string) $q['text'] ); ?><?php echo ! empty( $q['answer'] ) ? ' → ' . esc_html( (string) $q['answer'] ) : ''; ?><?php echo ! empty( $q['verified'] ) ? ' ✓ ' . esc_html( (string) ( $q['basis'] ?? '' ) ) : ''; ?></li><?php endforeach; ?></ul>
				<?php echo ! empty( $it['review_note'] ) ? '<p class="text-xs text-ink-muted">Ghi chú: ' . esc_html( (string) $it['review_note'] ) . '</p>' : ''; ?>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
	<?php if ( (int) ( $pg['last_page'] ?? 1 ) > 1 ) : ?>
		<nav class="flex justify-between text-sm">
			<?php echo $page > 1 ? '<a class="text-acc font-bold" href="' . esc_url( cvc_axp_url( $status, $page - 1 ) ) . '">← Trang trước</a>' : '<span></span>'; ?>
			<span class="text-ink-muted">Trang <?php echo (int) $page; ?> / <?php echo (int) $pg['last_page']; ?></span>
			<?php echo $page < (int) $pg['last_page'] ? '<a class="text-acc font-bold" href="' . esc_url( cvc_axp_url( $status, $page + 1 ) ) . '">Trang sau →</a>' : '<span></span>'; ?>
		</nav>
	<?php endif; ?>
	<?php
}

add_action( 'admin_post_cvc_admin_xp', 'cvc_admin_handle_xp' );
add_action( 'admin_post_nopriv_cvc_admin_xp', 'cvc_admin_handle_xp' );

function cvc_admin_handle_xp(): void {
	check_admin_referer( 'cvc_admin_xp' );
	$token = cvc_admin_require_staff();
	$back  = cvc_axp_url();
	if ( ! cvc_admin_can( 'recruitment.publish' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền duyệt.' );
		return;
	}
	$id       = absint( $_POST['id'] ?? 0 );
	$decision = sanitize_key( (string) ( $_POST['decision'] ?? '' ) );
	$qs       = array();
	foreach ( (array) wp_unslash( $_POST['q'] ?? array() ) as $i => $q ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$qs[ absint( $i ) ] = array(
			'text'     => sanitize_textarea_field( (string) ( $q['text'] ?? '' ) ),
			'answer'   => sanitize_text_field( (string) ( $q['answer'] ?? '' ) ),
			'basis'    => sanitize_text_field( (string) ( $q['basis'] ?? '' ) ),
			'verified' => ! empty( $q['verified'] ),
			'remove'   => ! empty( $q['remove'] ),
		);
	}
	$result = ( new CVC_Api_Client( null, 30 ) )->post(
		'/api/admin/exam-experiences/' . $id . '/review',
		array( 'decision' => $decision, 'note' => sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ), 'questions' => $qs ),
		$token
	);
	if ( ! $result['ok'] ) {
		cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $result ) );
		return;
	}
	$xp_rid = (int) ( $result['data']['data']['recruitment_id'] ?? 0 );
	foreach ( array_filter( array( '/api/honor', $xp_rid ? '/api/recruitments/' . $xp_rid . '/experiences' : '' ) ) as $p ) {
		delete_transient( 'cvc_sf_' . md5( $p . wp_json_encode( array() ) ) );
	}
	cvc_admin_redirect( $back, 'success', (string) ( $result['data']['message'] ?? 'Đã xử lý.' ) );
}
