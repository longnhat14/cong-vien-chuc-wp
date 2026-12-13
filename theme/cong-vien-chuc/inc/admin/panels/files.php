<?php
/**
 * Panel: Tệp của tin (13/12/2026) — danh mục tệp hiện trên trang tin (văn bản thông báo / tài liệu ôn tập / tệp bổ sung),
 * tải tệp: "Chỉ đăng vào danh mục tệp" hoặc "Đăng và phân tích" (đọc chữ ảnh/PDF scan → AI trích trường → chọn trường áp dụng).
 *
 * @var array $args
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$item = (array) ( $args['item'] ?? array() );
$id   = (int) ( $item['id'] ?? 0 );
$res  = cvc_admin_api_get( '/api/admin/recruitments/' . $id . '/files' );
$d    = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
$can  = cvc_admin_can( 'recruitment.update' );
$grp  = (array) ( $d['groups'] ?? array( 'notice' => 'Văn bản thông báo', 'syllabus' => 'Tài liệu ôn tập (danh mục)', 'extra' => 'Tệp bổ sung' ) );
$jst  = array(
	'ocr'       => array( 'Đang đọc chữ', 'bg-amber-50 text-amber-800 border-amber-200' ),
	'analyzing' => array( 'Đang phân tích', 'bg-amber-50 text-amber-800 border-amber-200' ),
	'review'    => array( 'Chờ chọn trường áp dụng', 'bg-sky-50 text-sky-800 border-sky-200' ),
	'applied'   => array( 'Đã áp dụng', 'bg-emerald-50 text-emerald-800 border-emerald-200' ),
	'failed'    => array( 'Lỗi', 'bg-red-50 text-red-800 border-red-200' ),
	'cancelled' => array( 'Đã bỏ', 'bg-slate-100 text-slate-600 border-slate-300' ),
);
$hidden = static function ( string $op ) use ( $id ): void {
	wp_nonce_field( 'cvc_admin_rec_files' );
	echo '<input type="hidden" name="action" value="cvc_admin_rec_files"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
};
$fmt = static function ( $v ): string {
	if ( null === $v || '' === $v ) {
		return '—';
	}
	$v = is_scalar( $v ) ? (string) $v : wp_json_encode( $v );
	return mb_strlen( $v ) > 180 ? mb_substr( wp_strip_all_tags( $v ), 0, 180 ) . '…' : wp_strip_all_tags( $v );
};
?>
<section class="dz-card space-y-4" id="tep-cua-tin" aria-labelledby="cvc-files-h">
	<div>
		<h2 id="cvc-files-h" class="text-base font-black text-ink">Tệp của tin (danh mục tệp trên trang tin)</h2>
		<p class="text-xs text-ink-muted">Mọi tệp hiện ở mục "Kho tài liệu của thông báo" trên trang tin, chia nhóm: văn bản thông báo · tài liệu ôn tập · tệp bổ sung. Tin đăng bằng ảnh (chưa trích được chữ): tải ảnh / PDF lên và chọn "Đăng và phân tích" – hệ thống đọc chữ rồi đề xuất hạn nộp, chỉ tiêu, vị trí… để anh chọn trường áp dụng. Không xóa tệp gốc; ẩn tệp thì trang tin không hiện.</p>
	</div>
	<?php if ( ! $res['ok'] ) : ?>
		<p class="text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></p>
	<?php else : ?>
		<?php $fails = (array) ( $d['failed_sources'] ?? array() ); ?>
		<?php if ( $fails ) : ?>
			<div class="p-3 rounded-xl border border-amber-200 bg-amber-50 text-xs text-amber-900 space-y-1">
				<p class="font-bold">Có <?php echo count( $fails ); ?> tệp / ảnh của trang nguồn không tải tự động được (máy chủ nguồn chặn hoặc lỗi). Mở link, lưu tệp về máy rồi tải lên bên dưới với "Đăng và phân tích".</p>
				<ul class="list-disc pl-5">
					<?php foreach ( $fails as $fs ) : ?><li><a href="<?php echo esc_url( (string) ( $fs['url'] ?? '' ) ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( mb_strimwidth( (string) ( $fs['url'] ?? '' ), 0, 110, '…' ) ); ?></a> · <?php echo esc_html( (string) ( $fs['error'] ?? '' ) ); ?></li><?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<?php if ( $can ) : ?>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50">
				<?php $hidden( 'upload' ); ?>
				<label class="text-xs font-bold text-ink" for="cvc-files-in">Tệp (PDF, Word, Excel, ảnh JPG/PNG/WEBP/HEIC, ZIP/RAR – tối đa 10 tệp, mỗi tệp ≤ 25MB)</label>
				<input id="cvc-files-in" type="file" name="files[]" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp,.heic,.heif,.zip,.rar" class="text-sm">
				<fieldset class="flex flex-wrap gap-4 text-sm">
					<legend class="text-xs font-bold text-ink mb-1">Cách xử lý</legend>
					<label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="store" checked> Chỉ đăng vào danh mục tệp (không trích xuất)</label>
					<label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="analyze"> Đăng và phân tích (đọc chữ + đề xuất cập nhật tin)</label>
				</fieldset>
				<label class="text-xs font-bold text-ink" for="cvc-files-grp">Nhóm trong danh mục tệp</label>
				<select id="cvc-files-grp" name="group" class="border border-slate-300 rounded-lg p-2 text-sm max-w-xs">
					<?php foreach ( array( 'extra', 'notice', 'syllabus' ) as $g ) : ?><option value="<?php echo esc_attr( $g ); ?>"><?php echo esc_html( (string) ( $grp[ $g ] ?? $g ) ); ?></option><?php endforeach; ?>
				</select>
				<div><button type="submit" class="px-4 py-2 bg-acc hover:bg-acc-deep text-white font-black text-sm rounded-xl">Tải lên</button></div>
			</form>
		<?php endif; ?>

		<?php if ( array_filter( (array) ( $d['jobs'] ?? array() ), static fn ( $x ) => in_array( (string) ( $x['status'] ?? '' ), array( 'ocr', 'analyzing' ), true ) ) ) : ?>
			<p class="text-xs font-bold text-amber-800" role="status">Đang đọc chữ / phân tích tệp (thường 1–5 phút). Trang tự tải lại sau 20 giây để hiện kết quả.</p>
			<script>setTimeout(function(){ if (!document.querySelector('#tep-cua-tin input:focus, #tep-cua-tin select:focus')) { location.hash = 'tep-cua-tin'; location.reload(); } }, 20000);</script>
		<?php endif; ?>
		<?php foreach ( (array) ( $d['jobs'] ?? array() ) as $j ) : ?>
			<?php
			$b = $jst[ (string) ( $j['status'] ?? '' ) ] ?? array( (string) ( $j['status'] ?? '' ), 'bg-slate-100 text-slate-700 border-slate-300' );
			$p = (array) ( $j['proposal'] ?? array() );
			$f = (array) ( $p['fields'] ?? array() );
			$po = (array) ( $p['positions'] ?? array() );
			?>
			<div class="p-3 rounded-xl border border-slate-200 space-y-2">
				<div class="flex flex-wrap items-center gap-2 text-sm">
					<b>Phân tích tệp #<?php echo (int) $j['id']; ?></b>
					<span class="text-[11px] font-bold px-2 py-0.5 rounded-full border <?php echo esc_attr( $b[1] ); ?>"><?php echo esc_html( $b[0] ); ?></span>
					<span class="text-xs text-ink-muted"><?php echo esc_html( count( (array) ( $j['attachment_ids'] ?? array() ) ) . ' tệp · ' . ( ! empty( $j['created_at'] ) ? wp_date( 'd/m/Y H:i', strtotime( (string) $j['created_at'] ) ) : '' ) . ( ! empty( $j['progress']['message'] ) ? ' · ' . $j['progress']['message'] : '' ) ); ?></span>
				</div>
				<?php if ( ! empty( $j['error'] ) && 'review' !== ( $j['status'] ?? '' ) ) : ?><p class="text-xs text-red-700"><?php echo esc_html( (string) $j['error'] ); ?></p><?php endif; ?>
				<?php if ( 'review' === ( $j['status'] ?? '' ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="space-y-2">
						<?php $hidden( 'apply' ); ?><input type="hidden" name="job" value="<?php echo (int) $j['id']; ?>">
						<?php if ( ! $f && empty( $po['ok'] ) ) : ?>
							<p class="text-xs text-ink-muted">AI không tìm thấy thông tin khác với tin hiện tại.</p>
						<?php endif; ?>
						<?php if ( $f ) : ?>
							<div class="overflow-x-auto"><table class="w-full text-xs border border-slate-200">
								<thead class="bg-slate-50"><tr><th class="p-2 text-left">Áp dụng</th><th class="p-2 text-left">Trường</th><th class="p-2 text-left">Hiện tại</th><th class="p-2 text-left">Từ tệp</th></tr></thead>
								<tbody>
								<?php foreach ( $f as $k => $row ) : ?>
									<tr class="border-t border-slate-200 align-top">
										<td class="p-2"><input type="checkbox" name="fields[]" value="<?php echo esc_attr( (string) $k ); ?>" aria-label="<?php echo esc_attr( 'Áp dụng ' . (string) ( $row['label'] ?? $k ) ); ?>"></td>
										<td class="p-2 font-bold"><?php echo esc_html( (string) ( $row['label'] ?? $k ) ); ?></td>
										<td class="p-2 text-ink-muted"><?php echo esc_html( $fmt( $row['old'] ?? null ) ); ?></td>
										<td class="p-2"><?php echo esc_html( $fmt( $row['new'] ?? null ) ); ?></td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table></div>
						<?php endif; ?>
						<?php if ( ! empty( $po['ok'] ) && ! empty( $po['list'] ) ) : ?>
							<?php $chk = (array) ( $po['check'] ?? array() ); ?>
							<details class="text-xs">
								<summary class="cursor-pointer font-bold">Vị trí đọc được: <?php echo count( (array) $po['list'] ); ?> vị trí (hiện có <?php echo (int) ( $po['current'] ?? 0 ); ?>)<?php echo ! empty( $chk['ok'] ) ? ' · tổng chỉ tiêu khớp' : ( ! empty( $chk['reason'] ) ? ' · ⚠ ' . esc_html( (string) $chk['reason'] ) : '' ); ?></summary>
								<ul class="mt-2 list-disc pl-5">
									<?php foreach ( array_slice( (array) $po['list'], 0, 60 ) as $ps ) : ?>
										<li><?php echo esc_html( trim( (string) ( $ps['name'] ?? '' ) . ( ! empty( $ps['units'] ) ? ' (' . count( (array) $ps['units'] ) . ' đơn vị)' : '' ) ) ); ?>: <?php echo (int) ( $ps['quota'] ?? 0 ) ?: 'chưa rõ'; ?></li>
									<?php endforeach; ?>
								</ul>
							</details>
							<label class="inline-flex items-center gap-2 text-xs"><input type="checkbox" name="positions" value="1"<?php echo empty( $chk['ok'] ) ? '' : ''; ?>> Thay danh sách vị trí bằng danh sách trên (vị trí cũ chuyển lưu trữ)</label>
						<?php endif; ?>
						<div class="flex flex-wrap gap-2">
							<?php if ( $f || ! empty( $po['ok'] ) ) : ?><button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-700 text-white">Áp dụng trường đã chọn</button><?php endif; ?>
						</div>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php $hidden( 'cancel' ); ?><input type="hidden" name="job" value="<?php echo (int) $j['id']; ?>"><button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 border border-slate-300">Bỏ kết quả</button></form>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<?php $files = (array) ( $d['files'] ?? array() ); ?>
		<?php if ( ! $files ) : ?>
			<p class="text-sm text-ink-muted">Tin chưa có tệp nào.</p>
		<?php else : ?>
			<div class="overflow-x-auto">
				<table class="w-full text-xs border border-slate-200">
					<thead class="bg-slate-50"><tr><th class="p-2 text-left">Tệp</th><th class="p-2 text-left">Tên hiển thị / nhóm / thứ tự / ẩn</th></tr></thead>
					<tbody>
					<?php foreach ( $files as $fl ) : ?>
						<tr class="border-t border-slate-200 align-top<?php echo ! empty( $fl['hidden'] ) ? ' opacity-60' : ''; ?>">
							<td class="p-2">
								<a href="<?php echo esc_url( add_query_arg( 'inline', 1, (string) ( $fl['download_url'] ?? '' ) ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) ( $fl['title'] ?? $fl['filename'] ?? '' ) ); ?></a>
								<div class="text-ink-muted"><?php echo esc_html( strtoupper( (string) ( $fl['extension'] ?? '' ) ) . ' · ' . ( ! empty( $fl['size'] ) ? size_format( (int) $fl['size'] ) : '' ) . ' · ' . ( (int) ( $fl['text_length'] ?? 0 ) >= 50 ? 'có chữ (' . number_format_i18n( (int) $fl['text_length'] ) . ' ký tự)' : 'chưa có chữ' ) . ' · ' . (string) ( $fl['group_label'] ?? '' ) . ( ! empty( $fl['hidden'] ) ? ' · ĐANG ẨN' : '' ) ); ?></div>
							</td>
							<td class="p-2">
								<?php if ( $can ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex flex-wrap items-center gap-2">
										<?php $hidden( 'display' ); ?><input type="hidden" name="aid" value="<?php echo (int) $fl['id']; ?>">
										<input type="text" name="display_title" value="<?php echo esc_attr( (string) ( $fl['display_title'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( (string) ( $fl['original_title'] ?? '' ) ); ?>" class="border border-slate-300 rounded-lg px-2 py-1 w-64" aria-label="Tên hiển thị">
										<select name="display_group" class="border border-slate-300 rounded-lg px-2 py-1" aria-label="Nhóm">
											<option value="">Tự động (<?php echo esc_html( (string) ( $fl['group_label'] ?? '' ) ); ?>)</option>
											<?php foreach ( $grp as $g => $gl ) : ?><option value="<?php echo esc_attr( (string) $g ); ?>"<?php selected( (string) ( $fl['display_group'] ?? '' ), (string) $g ); ?>><?php echo esc_html( (string) $gl ); ?></option><?php endforeach; ?>
										</select>
										<input type="number" min="0" max="9999" name="display_order" value="<?php echo esc_attr( (string) ( $fl['display_order'] ?? '' ) ); ?>" class="border border-slate-300 rounded-lg px-2 py-1 w-20" aria-label="Thứ tự">
										<label class="inline-flex items-center gap-1"><input type="checkbox" name="hidden" value="1"<?php checked( ! empty( $fl['hidden'] ) ); ?>> Ẩn</label>
										<button type="submit" class="px-3 py-1 rounded-lg font-bold bg-slate-800 text-white">Lưu</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</section>
