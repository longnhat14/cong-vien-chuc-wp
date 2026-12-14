<?php
/**
 * Quản trị → Thu thập → Chuyên gia (14/12/2026, PR5): duyệt hồ sơ giáo viên / chuyên gia đăng ký công khai.
 * Duyệt → huy hiệu "Chuyên gia đã xác minh", được xác minh đáp án câu tái dựng tại /chuyen-gia/xac-minh/.
 * API: GET /api/admin/instructors, POST /api/admin/instructors/{id}/review.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_ains_url( string $status = 'pending' ): string {
	$args = array( 'xem' => 'chuyen-gia' );
	if ( 'pending' !== $status ) {
		$args['tt'] = $status;
	}

	return cvc_admin_url( 'thu-thap', null, $args );
}

function cvc_admin_render_instructors(): void {
	$status = sanitize_key( (string) ( $_GET['tt'] ?? 'pending' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$status = in_array( $status, array( 'pending', 'approved', 'rejected' ), true ) ? $status : 'pending';
	$res    = cvc_admin_api_get( '/api/admin/instructors', array( 'status' => $status ) );
	$data   = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$counts = (array) ( $data['counts'] ?? array() );
	$labels = array( 'pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối' );
	$inp    = cvc_admin_input_class();
	?>
	<header>
		<h1 class="text-2xl font-black text-ink">Chuyên gia xác minh</h1>
		<p class="text-sm text-ink-muted">Giáo viên / người có chuyên môn đăng ký tại /dang-ky-chuyen-gia/. Duyệt → huy hiệu "Chuyên gia đã xác minh" trên bảng tôn vinh và quyền xác minh đáp án câu thí sinh nhớ lại (bắt buộc ghi căn cứ Điều). Câu đã xác minh vẫn sửa / gỡ được ở tab Kinh nghiệm kỳ thi.</p>
	</header>
	<?php cvc_ingestion_tabs( 'chuyen-gia' ); ?>
	<?php if ( ! $res['ok'] ) : ?>
		<div class="dz-card text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></div>
		<?php return; ?>
	<?php endif; ?>
	<nav class="flex flex-wrap gap-2 text-sm">
		<?php foreach ( $labels as $k => $l ) : ?>
			<a href="<?php echo esc_url( cvc_ains_url( $k ) ); ?>" class="px-3 py-1.5 rounded-xl font-bold border <?php echo $k === $status ? 'bg-acc-soft text-acc border-acc-line' : 'bg-white text-ink-2 border-slate-300'; ?>"><?php echo esc_html( $l . ' (' . (int) ( $counts[ $k ] ?? 0 ) . ')' ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php if ( empty( $data['items'] ) ) : ?>
		<div class="dz-card text-sm text-ink-muted">Không có hồ sơ nào trong mục này.</div>
	<?php endif; ?>
	<?php foreach ( (array) ( $data['items'] ?? array() ) as $p ) : ?>
		<article class="dz-card space-y-2 text-sm">
			<div class="flex flex-wrap justify-between gap-2"><b class="text-base"><?php echo esc_html( (string) $p['full_name'] ); ?></b><span class="text-ink-muted">Gửi <?php echo esc_html( (string) $p['created'] ); ?> · tài khoản <?php echo esc_html( (string) $p['account_name'] . ' <' . (string) $p['email'] . '>' ); ?></span></div>
			<p><?php echo esc_html( trim( (string) ( $p['title'] ?? '' ) . ' · ' . (string) ( $p['organization'] ?? '' ), ' ·' ) ); ?><?php echo null !== $p['years'] ? ' · ' . (int) $p['years'] . ' năm kinh nghiệm' : ''; ?></p>
			<p>Lĩnh vực: <?php echo esc_html( implode( ', ', (array) $p['fields'] ) ); ?> · Hiển thị công khai: <?php echo ! empty( $p['is_public'] ) ? 'có' : 'không'; ?><?php echo ! empty( $p['phone'] ) ? ' · ĐT: ' . esc_html( (string) $p['phone'] ) : ''; ?> · Đã xác minh <?php echo (int) $p['verified']; ?> câu</p>
			<?php if ( ! empty( $p['bio'] ) ) : ?><p class="text-ink-2">Giới thiệu: <?php echo esc_html( (string) $p['bio'] ); ?></p><?php endif; ?>
			<p class="bg-amber-50 rounded-lg p-2">Minh chứng: <?php echo esc_html( (string) $p['evidence'] ); ?></p>
			<?php if ( ! empty( $p['review_note'] ) ) : ?><p class="text-ink-muted">Ghi chú duyệt: <?php echo esc_html( (string) $p['review_note'] ); ?></p><?php endif; ?>
			<?php if ( cvc_admin_can( 'recruitment.publish' ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex flex-wrap gap-2 items-center">
					<?php wp_nonce_field( 'cvc_admin_ins' ); ?><input type="hidden" name="action" value="cvc_admin_ins"><input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>"><input type="hidden" name="tt" value="<?php echo esc_attr( $status ); ?>">
					<input type="text" name="note" placeholder="Ghi chú (gửi cho người đăng ký khi từ chối)" class="<?php echo esc_attr( $inp ); ?>" style="max-width:420px">
					<?php if ( 'approved' !== $status ) : ?><button name="decision" value="approve" class="px-3 py-1.5 rounded-xl font-bold bg-emerald-600 text-white">Duyệt chuyên gia</button><?php endif; ?>
					<?php if ( 'rejected' !== $status ) : ?><button name="decision" value="reject" class="px-3 py-1.5 rounded-xl font-bold border border-red-300 text-red-700"><?php echo 'approved' === $status ? 'Thu hồi' : 'Từ chối'; ?></button><?php endif; ?>
				</form>
			<?php endif; ?>
		</article>
	<?php endforeach; ?>
	<?php
}

add_action( 'admin_post_cvc_admin_ins', 'cvc_admin_handle_ins' );
add_action( 'admin_post_nopriv_cvc_admin_ins', 'cvc_admin_handle_ins' );

function cvc_admin_handle_ins(): void {
	check_admin_referer( 'cvc_admin_ins' );
	$token = cvc_admin_require_staff();
	$back  = cvc_ains_url( sanitize_key( (string) ( $_POST['tt'] ?? 'pending' ) ) );
	if ( ! cvc_admin_can( 'recruitment.publish' ) ) {
		cvc_admin_redirect( $back, 'error', 'Bạn không có quyền duyệt.' );
		return;
	}
	$result = ( new CVC_Api_Client( null, 30 ) )->post(
		'/api/admin/instructors/' . absint( $_POST['id'] ?? 0 ) . '/review',
		array( 'decision' => sanitize_key( (string) ( $_POST['decision'] ?? '' ) ), 'note' => sanitize_text_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ) ),
		$token
	);
	if ( ! $result['ok'] ) {
		cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $result ) );
		return;
	}
	foreach ( array( '/api/honor', '/api/instructors' ) as $p ) {
		delete_transient( 'cvc_sf_' . md5( $p . wp_json_encode( array() ) ) );
	}
	cvc_admin_redirect( $back, 'success', (string) ( $result['data']['message'] ?? 'Đã xử lý.' ) );
}
