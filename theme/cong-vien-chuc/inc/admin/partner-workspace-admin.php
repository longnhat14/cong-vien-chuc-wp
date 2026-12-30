<?php
/**
 * Quản trị → Giáo viên góp ý → tab "Bàn làm việc" (30/12/2026): người đang điền hồ sơ, người mới đăng ký chưa điền,
 * kết quả chấm thử, quản lý bài mẫu chấm thử (kèm phiếu chuẩn), nút "Xem như" mở Bàn làm việc của từng người (chỉ đọc).
 * API: GET /api/admin/partners/pipeline, GET/POST /api/admin/partner-samples, PUT /api/admin/partner-samples/{id}.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_APW_ROLES = array(
	'giao_vien'       => 'Giáo viên',
	'thu_khoa'        => 'Thủ khoa / điểm cao',
	'chuyen_gia_qlda' => 'Chuyên gia Quản lý dự án',
);

function cvc_apw_view_as_url( int $user_id ): string {
	return home_url( '/ban-lam-viec/?xem=' . $user_id );
}

/** @return array{pipe: array, samples: array} */
function cvc_apw_data(): array {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$p = cvc_admin_api_get( '/api/admin/partners/pipeline' );
	$s = cvc_admin_api_get( '/api/admin/partner-samples' );
	$cache = array(
		'pipe'    => ! empty( $p['ok'] ) ? (array) ( $p['data']['data'] ?? array() ) : array(),
		'samples' => ! empty( $s['ok'] ) ? (array) ( $s['data']['data'] ?? array() ) : array(),
		'error'   => empty( $p['ok'] ) ? cvc_admin_error_message( $p ) : '',
	);
	return $cache;
}

/** Dòng nhỏ trong thẻ hồ sơ: kết quả chấm thử + nút xem Bàn làm việc. */
function cvc_apw_person_line( array $m ): void {
	$uid = (int) ( $m['user_id'] ?? 0 );
	if ( ! $uid ) {
		return;
	}
	$d      = cvc_apw_data();
	$trials = (array) ( $d['pipe']['trials'][ $uid ] ?? $d['pipe']['trials'][ (string) $uid ] ?? array() );
	?>
	<p class="flex flex-wrap gap-2 items-center text-xs">
		<a class="px-2 py-1 rounded-lg border border-slate-300 font-bold" href="<?php echo esc_url( cvc_apw_view_as_url( $uid ) ); ?>" target="_blank" rel="noopener"><i class="fa-solid fa-eye" aria-hidden="true"></i> Xem Bàn làm việc của người này</a>
		<?php if ( $trials ) : ?>
			<?php foreach ( $trials as $t ) : ?>
				<span class="px-2 py-1 rounded-lg bg-sky-50 text-sky-900">Chấm thử “<?php echo esc_html( (string) $t['title'] ); ?>”: <?php echo null !== $t['total'] ? esc_html( (string) $t['total'] ) . '/100' : 'đã nộp'; ?><?php echo null !== $t['deviation'] ? ' · lệch phiếu chuẩn ' . esc_html( (string) $t['deviation'] ) . ' điểm' : ''; ?></span>
			<?php endforeach; ?>
		<?php else : ?>
			<span class="text-ink-muted">Chưa chấm thử bài mẫu nào.</span>
		<?php endif; ?>
	</p>
	<?php
}

function cvc_apw_render(): void {
	$d       = cvc_apw_data();
	$pipe    = $d['pipe'];
	$samples = $d['samples'];
	$rubric  = function_exists( 'cvc_pw_rubric' ) ? cvc_pw_rubric() : array();
	$inp     = cvc_admin_input_class();
	$scount  = (array) ( $pipe['samples'] ?? array() );
	if ( '' !== $d['error'] ) {
		echo '<div class="dz-card text-sm text-red-700">' . esc_html( $d['error'] ) . '</div>';
		return;
	}
	?>
	<p class="amx-hint">Bàn làm việc riêng của cộng tác viên ở <a class="underline" href="<?php echo esc_url( home_url( '/ban-lam-viec/' ) ); ?>" target="_blank" rel="noopener">/ban-lam-viec/</a>. Bấm “Xem” để mở đúng màn hình của người đó (chỉ xem, không gửi được gì; mỗi lần mở có ghi nhật ký). Người điền hồ sơ dở quá 24 giờ nhận 1 email nhắc.</p>

	<div class="dz-card text-sm space-y-2">
		<b class="text-base">Đang điền hồ sơ (<?php echo count( (array) ( $pipe['drafts'] ?? array() ) ); ?>)</b>
		<?php if ( empty( $pipe['drafts'] ) ) : ?>
			<p class="text-ink-muted">Chưa có ai điền dở.</p>
		<?php else : ?>
			<div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr class="text-left"><th class="pr-3">Người</th><th class="pr-3">Vai trò</th><th class="pr-3">Đang ở bước</th><th class="pr-3">Sửa lần cuối</th><th class="pr-3">Đã nhắc</th><th></th></tr></thead><tbody>
			<?php foreach ( (array) $pipe['drafts'] as $r ) : ?>
				<tr class="border-t border-slate-200"><td class="pr-3 py-1"><b><?php echo esc_html( (string) $r['name'] ); ?></b><br><span class="text-ink-muted"><?php echo esc_html( (string) $r['email'] ); ?></span></td>
					<td class="pr-3"><?php echo esc_html( CVC_APW_ROLES[ (string) $r['role'] ] ?? (string) $r['role'] ); ?></td>
					<td class="pr-3"><?php echo (int) $r['step']; ?>/4</td>
					<td class="pr-3"><?php echo esc_html( (string) $r['updated_at'] ); ?></td>
					<td class="pr-3"><?php echo esc_html( (string) ( $r['reminded_at'] ?? '' ) ?: '—' ); ?></td>
					<td><a class="underline" href="<?php echo esc_url( cvc_apw_view_as_url( (int) $r['user_id'] ) ); ?>" target="_blank" rel="noopener">Xem</a></td></tr>
			<?php endforeach; ?>
			</tbody></table></div>
		<?php endif; ?>
	</div>

	<div class="dz-card text-sm space-y-2">
		<b class="text-base">Đã tạo tài khoản cộng tác viên, chưa điền hồ sơ (<?php echo count( (array) ( $pipe['intents'] ?? array() ) ); ?>)</b>
		<?php if ( empty( $pipe['intents'] ) ) : ?>
			<p class="text-ink-muted">Không có ai.</p>
		<?php else : ?>
			<ul class="space-y-1">
			<?php foreach ( (array) $pipe['intents'] as $r ) : ?>
				<li><b><?php echo esc_html( (string) $r['name'] ); ?></b> · <?php echo esc_html( (string) $r['email'] ); ?> · <?php echo esc_html( CVC_APW_ROLES[ (string) $r['role'] ] ?? '' ); ?> · tạo <?php echo esc_html( (string) $r['created_at'] ); ?> · <a class="underline" href="<?php echo esc_url( cvc_apw_view_as_url( (int) $r['user_id'] ) ); ?>" target="_blank" rel="noopener">Xem</a></li>
			<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<div class="dz-card text-sm space-y-3">
		<b class="text-base">Bài mẫu chấm thử</b>
		<p class="text-ink-muted">Người mới đăng ký chấm thử bài mẫu trong “Phòng chờ” trước khi được duyệt (không trả công). Sau khi họ nộp, Bàn làm việc mới hiện phiếu chuẩn để họ tự so. Đang bật: giáo viên <?php echo (int) ( $scount['giao_vien'] ?? 0 ); ?> · thủ khoa <?php echo (int) ( $scount['thu_khoa'] ?? 0 ); ?> · chuyên gia <?php echo (int) ( $scount['chuyen_gia_qlda'] ?? 0 ); ?>. Video bài mẫu cần sự đồng ý của người trong video.</p>
		<?php foreach ( $samples as $s ) : ?>
			<details class="border border-slate-200 rounded-xl p-2">
				<summary class="cursor-pointer"><b><?php echo esc_html( (string) $s['title'] ); ?></b> · <?php echo esc_html( CVC_APW_ROLES[ (string) $s['role'] ] ?? '' ); ?> · <?php echo ! empty( $s['active'] ) ? 'đang bật' : 'đang tắt'; ?> · <?php echo empty( $s['reference'] ) ? '<span class="text-red-700">chưa có phiếu chuẩn</span>' : 'có phiếu chuẩn'; ?> · <?php echo (int) $s['attempts']; ?> lượt nộp</summary>
				<?php cvc_apw_sample_form( $s, $rubric, $inp ); ?>
			</details>
		<?php endforeach; ?>
		<details class="border border-dashed border-slate-300 rounded-xl p-2" <?php echo $samples ? '' : 'open'; ?>>
			<summary class="cursor-pointer font-bold">+ Thêm bài mẫu</summary>
			<?php cvc_apw_sample_form( array(), $rubric, $inp ); ?>
		</details>
	</div>
	<?php
}

function cvc_apw_sample_form( array $s, array $rubric, string $inp ): void {
	$ref  = (array) ( $s['reference'] ?? array() );
	$role = (string) ( $s['role'] ?? 'giao_vien' );
	$fx   = array_values( (array) ( $ref['fixes'] ?? array() ) );
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-2 mt-2" data-apw>
		<?php wp_nonce_field( 'cvc_admin_psample' ); ?><input type="hidden" name="action" value="cvc_admin_psample"><input type="hidden" name="id" value="<?php echo (int) ( $s['id'] ?? 0 ); ?>">
		<div class="flex flex-wrap gap-2">
			<label>Dành cho <select name="role" class="<?php echo esc_attr( $inp ); ?>" data-apw-role><?php foreach ( CVC_APW_ROLES as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $role, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
			<label class="flex-1" style="min-width:260px">Tên bài mẫu <input type="text" name="title" required minlength="6" maxlength="255" value="<?php echo esc_attr( (string) ( $s['title'] ?? '' ) ); ?>" class="<?php echo esc_attr( $inp ); ?>"></label>
			<label>Thứ tự <input type="number" name="sort" value="<?php echo (int) ( $s['sort'] ?? 0 ); ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:80px"></label>
			<label class="flex items-center gap-1"><input type="checkbox" name="active" value="1" <?php checked( ! empty( $s['active'] ) || empty( $s ) ); ?>> Bật</label>
		</div>
		<label class="block">Đề bài / bối cảnh cho người chấm <textarea name="brief" rows="2" maxlength="3000" class="<?php echo esc_attr( $inp ); ?>"><?php echo esc_textarea( (string) ( $s['brief'] ?? '' ) ); ?></textarea></label>
		<label class="block" data-apw-show="giao_vien">Video tiết dạy (Google Drive hoặc YouTube, https://) <input type="url" name="video_url" value="<?php echo esc_attr( (string) ( $s['video_url'] ?? '' ) ); ?>" class="<?php echo esc_attr( $inp ); ?>"></label>
		<label class="block" data-apw-show="thu_khoa chuyen_gia_qlda">Nội dung (hồ sơ học viên cho thủ khoa / bài viết cho chuyên gia, từ 100 ký tự) <textarea name="content" rows="6" maxlength="60000" class="<?php echo esc_attr( $inp ); ?>"><?php echo esc_textarea( (string) ( $s['content'] ?? '' ) ); ?></textarea></label>

		<fieldset class="bg-slate-50 rounded-xl p-2 space-y-2"><legend class="font-bold">Phiếu chuẩn (để trống nếu chưa có – người chấm thử sẽ không có gì để so)</legend>
			<div data-apw-show="giao_vien" class="grid gap-1">
				<?php foreach ( (array) ( $rubric['groups'] ?? array() ) as $g ) : $gk = (string) $g['k']; $gv = $ref['groups'][ $gk ] ?? array(); ?>
					<div class="flex flex-wrap gap-2 items-center"><span style="min-width:280px"><?php echo esc_html( (string) $g['name'] ); ?></span>
						<input type="number" step="0.5" min="0" max="<?php echo (int) $g['max']; ?>" name="ref[groups][<?php echo esc_attr( $gk ); ?>][score]" value="<?php echo isset( $gv['score'] ) ? esc_attr( (string) $gv['score'] ) : ''; ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:90px" aria-label="Điểm"> /<?php echo (int) $g['max']; ?>
						<input type="text" name="ref[groups][<?php echo esc_attr( $gk ); ?>][note]" value="<?php echo esc_attr( (string) ( $gv['note'] ?? '' ) ); ?>" placeholder="Nhận xét nhóm (bắt buộc khi dưới 50%)" class="<?php echo esc_attr( $inp ); ?> flex-1" style="min-width:220px"></div>
				<?php endforeach; ?>
			</div>
			<div data-apw-show="thu_khoa" class="grid gap-1">
				<label>Tình trạng hiện tại <textarea name="ref[current]" rows="2" class="<?php echo esc_attr( $inp ); ?>"><?php echo esc_textarea( (string) ( $ref['current'] ?? '' ) ); ?></textarea></label>
				<label>Phần còn yếu (mỗi dòng một phần) <textarea name="ref[weak]" rows="2" class="<?php echo esc_attr( $inp ); ?>"><?php echo esc_textarea( implode( "\n", (array) ( $ref['weak'] ?? array() ) ) ); ?></textarea></label>
				<label>Kế hoạch ôn <textarea name="ref[plan]" rows="3" class="<?php echo esc_attr( $inp ); ?>"><?php echo esc_textarea( (string) ( $ref['plan'] ?? '' ) ); ?></textarea></label>
			</div>
			<label data-apw-show="chuyen_gia_qlda">Điểm tham khảo /100 <input type="number" min="0" max="100" name="ref[total]" value="<?php echo isset( $ref['total'] ) && 'essay' === ( $ref['type'] ?? '' ) ? esc_attr( (string) $ref['total'] ) : ''; ?>" class="<?php echo esc_attr( $inp ); ?>" style="max-width:100px"></label>
			<label class="block" data-apw-show="giao_vien chuyen_gia_qlda">Điểm mạnh (từ 30 ký tự) <textarea name="ref[strengths]" rows="2" class="<?php echo esc_attr( $inp ); ?>"><?php echo esc_textarea( (string) ( $ref['strengths'] ?? '' ) ); ?></textarea></label>
			<?php for ( $i = 0; $i < 3; $i++ ) : ?>
				<input type="text" name="ref[fixes][]" value="<?php echo esc_attr( (string) ( $fx[ $i ] ?? '' ) ); ?>" placeholder="Việc cần sửa <?php echo $i + 1; ?>" class="<?php echo esc_attr( $inp ); ?>">
			<?php endfor; ?>
		</fieldset>
		<button class="px-3 py-1.5 rounded-xl font-bold bg-acc text-white"><?php echo empty( $s ) ? 'Thêm bài mẫu' : 'Lưu bài mẫu'; ?></button>
	</form>
	<?php
}

function cvc_apw_script(): void {
	?>
	<script>
	document.querySelectorAll('[data-apw]').forEach(function (f) {
		var sel = f.querySelector('[data-apw-role]');
		function sync() { f.querySelectorAll('[data-apw-show]').forEach(function (el) { el.hidden = el.getAttribute('data-apw-show').split(' ').indexOf(sel.value) < 0; }); }
		sel.addEventListener('change', sync); sync();
	});
	</script>
	<?php
}

foreach ( array( 'admin_post_cvc_admin_psample', 'admin_post_nopriv_cvc_admin_psample' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_admin_psample' );
		$token = cvc_admin_require_staff();
		$back  = cvc_amt_url( 'pending' ) . '#ban-lam-viec';
		if ( ! cvc_admin_can( 'recruitment.publish' ) ) {
			cvc_admin_redirect( $back, 'error', 'Bạn không có quyền sửa bài mẫu.' );
			return;
		}
		$role = sanitize_key( (string) ( $_POST['role'] ?? '' ) );
		$in   = (array) wp_unslash( $_POST['ref'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$txt  = static fn ( $v ) => sanitize_textarea_field( (string) $v );
		$ref  = array( 'fixes' => array_values( array_filter( array_map( $txt, (array) ( $in['fixes'] ?? array() ) ) ) ) );
		if ( 'giao_vien' === $role ) {
			$g = array();
			foreach ( (array) ( $in['groups'] ?? array() ) as $k => $row ) {
				if ( '' !== trim( (string) ( $row['score'] ?? '' ) ) ) {
					$g[ sanitize_key( (string) $k ) ] = array( 'score' => (float) $row['score'], 'note' => $txt( $row['note'] ?? '' ) );
				}
			}
			$ref += array( 'groups' => $g, 'strengths' => $txt( $in['strengths'] ?? '' ) );
			$has = (bool) $g;
		} elseif ( 'thu_khoa' === $role ) {
			$ref += array( 'current' => $txt( $in['current'] ?? '' ), 'plan' => $txt( $in['plan'] ?? '' ), 'weak' => array_values( array_filter( array_map( 'trim', explode( "\n", $txt( $in['weak'] ?? '' ) ) ) ) ) );
			$has = '' !== $ref['current'] || '' !== $ref['plan'];
		} else {
			$ref += array( 'strengths' => $txt( $in['strengths'] ?? '' ) );
			if ( '' !== trim( (string) ( $in['total'] ?? '' ) ) ) {
				$ref['total'] = (float) $in['total'];
			}
			$has = isset( $ref['total'] );
		}
		$body = array(
			'role'      => $role,
			'title'     => sanitize_text_field( wp_unslash( (string) ( $_POST['title'] ?? '' ) ) ),
			'brief'     => sanitize_textarea_field( wp_unslash( (string) ( $_POST['brief'] ?? '' ) ) ),
			'video_url' => esc_url_raw( wp_unslash( (string) ( $_POST['video_url'] ?? '' ) ), array( 'https' ) ),
			'content'   => sanitize_textarea_field( wp_unslash( (string) ( $_POST['content'] ?? '' ) ) ),
			'active'    => ! empty( $_POST['active'] ),
			'sort'      => (int) ( $_POST['sort'] ?? 0 ),
		);
		if ( $has || $ref['fixes'] ) {
			$body['reference'] = $ref;
		}
		$id  = absint( $_POST['id'] ?? 0 );
		$api = new CVC_Api_Client( null, 20 );
		$res = $id ? $api->put( '/api/admin/partner-samples/' . $id, $body, $token ) : $api->post( '/api/admin/partner-samples', $body, $token );
		$res['ok'] ? cvc_admin_redirect( $back, 'success', 'Đã lưu bài mẫu.' ) : cvc_admin_redirect( $back, 'error', cvc_admin_error_message( $res ) );
	} );
}
