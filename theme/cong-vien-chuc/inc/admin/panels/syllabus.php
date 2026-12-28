<?php
/**
 * Panel: Tài liệu ôn tập (đợt 2) của tin (11/12/2026) — tải ảnh / PDF / Word hoặc dán chữ, duyệt bản người dùng gửi,
 * xem danh mục đã trích, độ khớp đề dự đoán, dựng lại đề; kho tiếng Anh A2.
 *
 * @var array $args
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$item = (array) ( $args['item'] ?? array() );
$id   = (int) ( $item['id'] ?? 0 );
$res  = cvc_admin_api_get( '/api/admin/recruitments/' . $id . '/syllabi' );
$d    = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
$can  = cvc_admin_can( 'recruitment.publish' );
$st   = array(
	'ocr'        => array( 'Đang đọc chữ', 'bg-amber-50 text-amber-800 border-amber-200' ),
	'pending'    => array( 'Chờ trích danh mục', 'bg-amber-50 text-amber-800 border-amber-200' ),
	'extracting' => array( 'Đang trích', 'bg-amber-50 text-amber-800 border-amber-200' ),
	'extracted'  => array( 'Đã trích', 'bg-emerald-50 text-emerald-800 border-emerald-200' ),
	'review'     => array( 'Người dùng gửi – chờ duyệt', 'bg-sky-50 text-sky-800 border-sky-200' ),
	'failed'     => array( 'Lỗi / từ chối', 'bg-red-50 text-red-800 border-red-200' ),
);
$form = static function ( string $op, int $sid, string $label, string $cls, string $extra = '' ) use ( $id ): void {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline-flex items-center gap-2">
		<?php wp_nonce_field( 'cvc_admin_rec_syllabus' ); ?>
		<input type="hidden" name="action" value="cvc_admin_rec_syllabus"><input type="hidden" name="op" value="<?php echo esc_attr( $op ); ?>">
		<input type="hidden" name="id" value="<?php echo (int) $id; ?>"><input type="hidden" name="sid" value="<?php echo (int) $sid; ?>">
		<?php echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
};
?>
<section class="dz-card space-y-4" id="tai-lieu-on-tap" aria-labelledby="cvc-syl-h">
	<div>
		<h2 id="cvc-syl-h" class="text-base font-black text-ink">Tài liệu ôn tập (đợt 2) của tin này</h2>
		<p class="text-xs text-ink-muted">Nội dung ôn thi thường ra sau thông báo vài tuần. Tải ảnh chụp / PDF scan / Word hoặc dán chữ → hệ thống đọc chữ, trích danh mục văn bản, ngoại ngữ, cấu trúc đề → sinh câu cho văn bản còn thiếu → dựng đề bám sát danh mục (RS-) → khi ≥ 90% văn bản Phần I có từ 8 câu và đủ 3 đề, tự thay đề dự đoán (RP-) và bộ PDF cũ (URL cũ chuyển 301 sang đề mới). Không có link cổng chính thức → hiện nhãn "Nguồn sưu tầm".</p>
	</div>

	<?php if ( ! $res['ok'] ) : ?>
		<p class="text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></p>
	<?php else : ?>
		<?php $aw = (array) ( $d['ai_window'] ?? array() ); // 28/12/2026: việc AI nặng chạy giờ thấp điểm DeepSeek ?>
		<?php if ( ! empty( $aw['enabled'] ) ) : ?>
			<div class="flex flex-wrap items-center gap-2 p-3 rounded-xl border border-amber-200 bg-amber-50 text-xs text-amber-900">
				<span>
					<?php if ( ! empty( $aw['run_now_until'] ) ) : ?>
						<b>Đang chạy luôn</b> việc AI của tin này tới <?php echo esc_html( (string) $aw['run_now_until'] ); ?> (giờ Việt Nam).
					<?php elseif ( ! empty( $aw['off_peak_now'] ) ) : ?>
						Đang giờ thấp điểm DeepSeek – việc AI của tin (danh mục, câu hỏi, sách, đề) đang chạy, giá rẻ 50%.
					<?php else : ?>
						Giờ cao điểm DeepSeek – việc AI nặng của tin chờ giờ thấp điểm (<b><?php echo esc_html( (string) ( $aw['next_off_peak_vn'] ?? '' ) ); ?></b>, giờ Việt Nam) để rẻ 50%.
					<?php endif; ?>
				</span>
				<?php if ( $can && empty( $aw['run_now_until'] ) ) { $form( 'ai_now', 0, 'Chạy luôn (24 giờ)', 'bg-white border border-amber-300 text-amber-900 hover:bg-amber-100' ); } ?>
			</div>
		<?php endif; ?>
		<?php if ( $can ) : ?>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50">
				<?php wp_nonce_field( 'cvc_admin_rec_syllabus' ); ?>
				<input type="hidden" name="action" value="cvc_admin_rec_syllabus"><input type="hidden" name="op" value="upload"><input type="hidden" name="id" value="<?php echo (int) $id; ?>">
				<label class="text-xs font-bold text-ink" for="cvc-syl-files">Tệp (ảnh JPG/PNG/HEIC, PDF, DOCX – tối đa 12 tệp, mỗi tệp ≤ 25MB; theo đúng thứ tự trang)</label>
				<input id="cvc-syl-files" type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.heic,.heif,.pdf,.docx" class="text-sm">
				<label class="text-xs font-bold text-ink" for="cvc-syl-text">Hoặc dán nội dung (danh mục + đoạn hình thức thi trong thông báo)</label>
				<textarea id="cvc-syl-text" name="text" rows="4" class="w-full border border-slate-300 rounded-lg p-2 text-sm" placeholder="Phụ lục I ... 1. Nghị quyết số 71-NQ/TW ..."></textarea>
				<label class="text-xs font-bold text-ink" for="cvc-syl-url">Link văn bản trên cổng chính thức (bỏ trống = Nguồn sưu tầm)</label>
				<input id="cvc-syl-url" type="url" name="source_url" class="w-full border border-slate-300 rounded-lg p-2 text-sm" placeholder="https://...gov.vn/...">
				<div><button type="submit" class="px-4 py-2 bg-acc hover:bg-acc-deep text-white font-black text-sm rounded-xl">Tải lên & xử lý</button></div>
			</form>
		<?php endif; ?>

		<?php foreach ( (array) ( $d['items'] ?? array() ) as $s ) : ?>
			<?php $b = $st[ (string) ( $s['status'] ?? '' ) ] ?? array( (string) ( $s['status'] ?? '' ), 'bg-slate-100 text-slate-700 border-slate-300' ); ?>
			<div class="p-3 rounded-xl border border-slate-200 space-y-2">
				<div class="flex flex-wrap items-center gap-2 text-sm">
					<b>#<?php echo (int) $s['id']; ?></b>
					<span class="text-[11px] font-bold px-2 py-0.5 rounded-full border <?php echo esc_attr( $b[1] ); ?>"><?php echo esc_html( $b[0] ); ?></span>
					<span class="text-xs text-ink-muted"><?php echo esc_html( array( 'admin' => 'Quản trị tải', 'community' => 'Người dùng gửi', 'crawl' => 'Thu thập tự động' )[ $s['origin'] ?? '' ] ?? (string) ( $s['origin'] ?? '' ) ); ?><?php echo ! empty( $s['curated'] ) ? ' · Nguồn sưu tầm' : ''; ?> · <?php echo esc_html( ! empty( $s['created_at'] ) ? wp_date( 'd/m/Y H:i', strtotime( (string) $s['created_at'] ) ) : '' ); ?></span>
					<?php if ( ! empty( $s['source_url'] ) ) : ?><a class="text-xs" href="<?php echo esc_url( (string) $s['source_url'] ); ?>" target="_blank" rel="noopener">nguồn ↗</a><?php endif; ?>
				</div>
				<?php if ( ! empty( $s['submitted_by'] ) ) : ?><p class="text-xs">Người gửi: <?php echo esc_html( (string) $s['submitted_by']['name'] . ' (' . (string) $s['submitted_by']['email'] . ')' ); ?><?php echo ! empty( $s['review_note'] ) ? esc_html( ' · Ghi chú: ' . $s['review_note'] ) : ''; ?></p><?php endif; ?>
				<p class="text-xs text-ink-muted"><?php echo esc_html( count( (array) ( $s['files'] ?? array() ) ) . ' tệp' . ( ! empty( $s['has_text'] ) ? ' + chữ dán' : '' ) . ': ' . implode( ', ', array_map( static fn ( $f ) => (string) $f['name'] . ' (' . (int) $f['chars'] . ' ký tự)', (array) ( $s['files'] ?? array() ) ) ) ); ?></p>
				<?php if ( ! empty( $s['error'] ) ) : ?><p class="text-xs text-red-700"><?php echo esc_html( (string) $s['error'] ); ?></p><?php endif; ?>
				<?php if ( 'review' === ( $s['status'] ?? '' ) && $can ) : ?>
					<div class="flex flex-wrap gap-2">
						<?php $form( 'approve', (int) $s['id'], 'Duyệt & xử lý', 'bg-emerald-700 text-white' ); ?>
						<?php $form( 'reject', (int) $s['id'], 'Từ chối', 'bg-red-50 text-red-800 border border-red-200', '<input type="text" name="note" placeholder="Lý do (không bắt buộc)" class="border border-slate-300 rounded-lg px-2 py-1 text-xs">' ); ?>
					</div>
				<?php endif; ?>
				<?php if ( 'extracted' === ( $s['status'] ?? '' ) ) : ?>
					<?php $m = (array) ( $s['match'] ?? array() ); $fmt = (array) ( $s['exam_format'] ?? array() ); ?>
					<p class="text-xs">
						<?php echo esc_html( 'Văn bản: ' . (int) ( $s['stats']['documents'] ?? 0 ) . ' · mục: ' . (int) ( $s['stats']['items'] ?? 0 ) ); ?>
						<?php if ( isset( $m['match_pct'] ) ) : ?> · <b>Đề dự đoán khớp <?php echo (int) $m['match_pct']; ?>%</b><?php endif; ?>
						<?php if ( ! empty( $m['built_at'] ) ) : ?> · dựng đề lúc <?php echo esc_html( wp_date( 'd/m H:i', strtotime( (string) $m['built_at'] ) ) ); ?><?php endif; ?>
						<?php if ( ! empty( $s['language'] ) ) : ?> · Ngoại ngữ: <?php echo esc_html( wp_trim_words( (string) ( $s['language']['name'] ?? '' ) . ' ' . (string) ( $s['language']['level'] ?? '' ), 12 ) ); ?><?php endif; ?>
						<?php if ( ! empty( $fmt['parts'] ) ) : ?> · Cấu trúc: <?php echo esc_html( implode( '; ', array_map( static fn ( $p ) => (string) ( $p['name'] ?? '' ) . ' ' . (int) ( $p['questions'] ?? 0 ) . '/' . (int) ( $p['minutes'] ?? 0 ) . '\'', (array) $fmt['parts'] ) ) ); ?><?php endif; ?>
					</p>
					<details class="text-xs"><summary class="cursor-pointer font-bold">Danh mục đã trích</summary>
						<?php foreach ( (array) ( $s['sections'] ?? array() ) as $sec ) : ?>
							<p class="mt-2 font-bold"><?php echo esc_html( 'Vòng ' . (int) $sec['round'] . ' · ' . (string) $sec['title'] ); ?></p>
							<ol class="list-decimal pl-5"><?php foreach ( (array) $sec['items'] as $it ) : ?><li><?php echo esc_html( (string) $it['text'] ); ?><?php echo 0 === (int) $it['docs'] ? ' <b class="text-red-700">(chưa nhận ra văn bản)</b>' : ''; ?><?php echo ! empty( $it['excluded'] ) ? esc_html( ' – không ôn Điều ' . implode( ', ', (array) $it['excluded'] ) ) : ''; ?></li><?php endforeach; ?></ol>
						<?php endforeach; ?>
					</details>
					<?php if ( $can ) : ?><?php $form( 'flow', (int) $s['id'], 'Dựng lại đề ngay', 'bg-white border border-slate-300 text-ink' ); ?><?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<?php $rp = (array) ( $d['replacement'] ?? array() ); $gate = (array) ( $rp['gate'] ?? array() ); ?>
		<?php if ( $rp ) : ?>
			<div class="p-3 rounded-xl border <?php echo ! empty( $rp['replaced'] ) ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-50'; ?> space-y-1 text-xs">
				<p class="font-bold text-ink">Thay đề dự đoán bằng đề bám sát danh mục:
					<?php if ( ! empty( $rp['replaced'] ) ) : ?>
						<span class="text-emerald-800">đã thay<?php echo ! empty( $rp['replaced_at'] ) ? esc_html( ' lúc ' . wp_date( 'd/m H:i', strtotime( (string) $rp['replaced_at'] ) ) ) : ''; ?></span>
					<?php elseif ( ! empty( $rp['held'] ) ) : ?>
						<span class="text-amber-800">đã hoàn tác – chỉ thay lại khi bấm "Thay ngay"</span>
					<?php elseif ( ! empty( $gate['ok'] ) ) : ?>
						<span class="text-sky-800">đạt điều kiện – sẽ tự thay ở lượt chạy kế tiếp (≤ 30 phút)</span>
					<?php else : ?>
						<span class="text-amber-800">chưa đạt điều kiện</span>
					<?php endif; ?>
				</p>
				<?php if ( $gate ) : ?><p><?php echo esc_html( 'Văn bản Phần I có từ ' . (int) ( $gate['min_questions'] ?? 8 ) . ' câu: ' . (int) ( $gate['docs_ready'] ?? 0 ) . '/' . (int) ( $gate['docs_total'] ?? 0 ) . ' · đề Phần I: ' . (int) ( $gate['exams'] ?? 0 ) . '/3' . ( ! empty( $gate['reasons'] ) ? ' · ' . implode( '; ', (array) $gate['reasons'] ) : '' ) ); ?></p><?php endif; ?>
				<?php if ( ! empty( $rp['targets'] ) ) : ?><p><?php echo esc_html( 'Đề chính: ' . implode( ', ', (array) $rp['targets'] ) ); ?></p><?php endif; ?>
				<?php if ( ! empty( $rp['pairs'] ) ) : ?><p class="text-ink-muted"><?php echo esc_html( implode( ' · ', array_map( static fn ( $x ) => (string) $x['old'] . ' → ' . (string) $x['new'], (array) $rp['pairs'] ) ) ); ?></p><?php endif; ?>
				<?php if ( $can ) : ?>
					<div class="flex flex-wrap gap-2 pt-1">
						<?php if ( ! empty( $rp['replaced'] ) ) : ?>
							<?php $form( 'revert', 0, 'Hoàn tác thay thế (hiện lại đề dự đoán)', 'bg-white border border-red-200 text-red-800' ); ?>
						<?php elseif ( ! empty( $rp['targets'] ) ) : ?>
							<?php $form( 'replace', 0, 'Thay ngay', 'bg-emerald-700 text-white' ); ?>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $d['exams'] ) ) : ?>
			<p class="text-xs text-ink-muted">Đề gắn tin: <?php echo esc_html( implode( ' · ', array_map( static fn ( $e ) => (string) $e['code'] . ' (' . (int) $e['total_questions'] . ')', (array) $d['exams'] ) ) ); ?></p>
		<?php endif; ?>
		<?php $lb = (array) ( $d['language_bank'] ?? array() ); ?>
		<?php if ( ! empty( $lb['counts'] ) ) : ?>
			<p class="text-xs text-ink-muted">Kho tiếng Anh A2 (mục tiêu <?php echo (int) ( $lb['target'] ?? 60 ); ?> câu/chủ đề, tự sinh 2 lô/30 phút): <?php echo esc_html( implode( ' · ', array_map( static fn ( $k, $v ) => $k . ' ' . $v, array_keys( (array) $lb['counts'] ), (array) $lb['counts'] ) ) ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</section>
