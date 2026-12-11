<?php
/**
 * Quản trị → Thu thập → ?xem=mon-thi (11/12/2026): duyệt phân loại môn thi theo văn bản.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_cvc_admin_subject_cls', 'cvc_admin_handle_subject_cls' );
add_action( 'admin_post_nopriv_cvc_admin_subject_cls', 'cvc_admin_handle_subject_cls' );

function cvc_admin_render_subject_classify(): void {
	$st   = sanitize_key( (string) ( $_GET['tt'] ?? 'pending' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$res  = cvc_admin_api_get( '/api/admin/subject-classifications', array( 'status' => $st ) );
	$d    = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$can  = cvc_admin_can( 'recruitment.publish' );
	$subs = (array) ( $d['subjects'] ?? array() );
	$base = cvc_syl_url( 'mon-thi' );
	$tabs = array( 'pending' => 'Chờ duyệt (AI < 0,9)', 'applied' => 'Đã tự áp dụng', 'manual' => 'Đã sửa tay', 'kept' => 'Giữ nguyên', 'all' => 'Tất cả' );
	$cnt  = (array) ( $d['counts'] ?? array() );
	?>
	<section class="dz-card space-y-3">
		<h2 class="text-base font-black text-ink">Phân loại môn thi theo văn bản</h2>
		<p class="text-xs text-ink-muted">Mỗi văn bản có một môn "nhà"; mọi câu hỏi của văn bản đi theo. Quy tắc + cơ quan ban hành + AI (tin cậy ≥ 0,9) tự áp dụng; dưới 0,9 chờ duyệt ở đây. Văn bản đã sửa tay không bị máy đổi lại.</p>
		<p class="flex flex-wrap gap-2 text-sm">
			<?php foreach ( $tabs as $k => $lbl ) : ?>
				<a class="px-3 py-1 rounded-lg border <?php echo $k === $st ? 'border-acc bg-acc-soft font-bold text-acc' : 'border-slate-300'; ?>" href="<?php echo esc_url( add_query_arg( 'tt', $k, $base ) ); ?>"><?php echo esc_html( $lbl . ( isset( $cnt[ $k ] ) ? ' (' . (int) $cnt[ $k ] . ')' : '' ) ); ?></a>
			<?php endforeach; ?>
		</p>
		<?php if ( ! $res['ok'] ) : ?>
			<p class="text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></p>
		<?php else : ?>
			<div class="ui-scroll"><table class="ui-tbl text-sm"><thead><tr><th>Văn bản</th><th>Môn hiện tại</th><th>Đề xuất</th><th class="n">Câu</th><th></th></tr></thead><tbody>
				<?php foreach ( (array) ( $d['items'] ?? array() ) as $r ) : ?>
					<tr>
						<td><b><?php echo esc_html( (string) $r['document_number'] ); ?></b><br><small><?php echo esc_html( wp_trim_words( (string) $r['title'], 18 ) ); ?></small></td>
						<td><?php echo esc_html( (string) ( $r['current'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) $r['subject_code'] . ' · ' . $r['layer'] . ' ' . number_format( (float) $r['confidence'], 2 ) ); ?><br><small><?php echo esc_html( (string) $r['reason'] ); ?></small></td>
						<td class="n"><?php echo (int) $r['question_count']; ?></td>
						<td>
							<?php if ( $can ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex gap-1">
									<?php wp_nonce_field( 'cvc_admin_subject_cls' ); ?>
									<input type="hidden" name="action" value="cvc_admin_subject_cls"><input type="hidden" name="op" value="set"><input type="hidden" name="doc" value="<?php echo (int) $r['legal_document_id']; ?>">
									<select name="code" class="border border-slate-300 rounded px-1 py-0.5 text-xs">
										<?php foreach ( $subs as $s ) : ?><option value="<?php echo esc_attr( (string) $s['code'] ); ?>"<?php selected( (string) $s['code'], (string) $r['subject_code'] ); ?>><?php echo esc_html( (string) $s['code'] . ' – ' . (string) $s['name'] ); ?></option><?php endforeach; ?>
									</select>
									<button class="px-2 py-0.5 rounded bg-acc text-white text-xs font-bold" type="submit">Lưu</button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody></table></div>
			<?php if ( $can && ! empty( $d['batches'] ) ) : ?>
				<p class="text-xs text-ink-muted">Hoàn tác lô tự áp dụng:
					<?php foreach ( (array) $d['batches'] as $b ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline">
							<?php wp_nonce_field( 'cvc_admin_subject_cls' ); ?>
							<input type="hidden" name="action" value="cvc_admin_subject_cls"><input type="hidden" name="op" value="undo"><input type="hidden" name="batch" value="<?php echo esc_attr( (string) $b['batch'] ); ?>">
							<button class="underline" type="submit" onclick="return confirm('Hoàn tác lô <?php echo esc_js( (string) $b['batch'] ); ?>?')"><?php echo esc_html( (string) $b['batch'] . ' (' . (int) $b['n'] . ')' ); ?></button>
						</form>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>
		<?php endif; ?>
	</section>
	<?php
}

function cvc_admin_handle_subject_cls(): void {
	check_admin_referer( 'cvc_admin_subject_cls' );
	$token = cvc_admin_require_staff();
	$back  = wp_get_referer() ?: cvc_syl_url( 'mon-thi' );
	$api   = new CVC_Api_Client( null, 120 );
	$op    = sanitize_key( (string) ( $_POST['op'] ?? '' ) );
	if ( 'set' === $op ) {
		$r = $api->post( '/api/admin/subject-classifications/' . absint( $_POST['doc'] ?? 0 ), array( 'code' => sanitize_text_field( wp_unslash( (string) ( $_POST['code'] ?? '' ) ) ) ), $token );
	} elseif ( 'undo' === $op ) {
		$r = $api->post( '/api/admin/subject-classifications/undo', array( 'batch' => sanitize_text_field( wp_unslash( (string) ( $_POST['batch'] ?? '' ) ) ) ), $token );
	} else {
		cvc_admin_redirect( $back, 'error', 'Thao tác không hợp lệ.' );
		return;
	}
	cvc_admin_redirect( $back, $r['ok'] ? 'success' : 'error', (string) ( $r['data']['message'] ?? ( $r['ok'] ? 'Đã lưu.' : cvc_admin_error_message( $r ) ) ) );
}
