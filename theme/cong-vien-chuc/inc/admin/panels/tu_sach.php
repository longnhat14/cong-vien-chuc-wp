<?php
/**
 * Panel: Tủ sách kỳ thi của tin (25/12/2026) — công tắc, sách sẽ dựng theo đề cương, bản biên soạn, sách đã đăng.
 *
 * @var array $args
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$item  = (array) ( $args['item'] ?? array() );
$id    = (int) ( $item['id'] ?? 0 );
$res   = cvc_admin_api_get( '/api/admin/recruitments/' . $id . '/tu-sach' );
$d     = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
$edit  = cvc_admin_can( 'recruitment.update' );
$mode  = (string) ( $d['mode'] ?? 'inherit' );
$eff   = (array) ( $d['effective'] ?? array() );
$label = array( 'outline_review' => 'Chờ duyệt dàn ý', 'writing' => 'Đang viết', 'verifying' => 'Đang kiểm chứng', 'review' => 'Chờ duyệt', 'rendered' => 'Đã dựng PDF', 'published' => 'Đã đăng', 'failed' => 'Lỗi / đã thay' );
?>
<section class="dz-card space-y-4" id="tu-sach-kt" aria-labelledby="cvc-ts-h">
	<div class="flex flex-wrap items-start justify-between gap-3">
		<div>
			<h2 id="cvc-ts-h" class="text-base font-black text-ink">Tủ sách kỳ thi của tin</h2>
			<p class="text-xs text-ink-muted">Sổ tay ôn thi riêng theo đề cương của tin. Tự viết, tự đăng khi mọi phần qua kiểm chứng (còn phần bị cảnh báo thì chờ duyệt ở Tài liệu AI); sách tự hiện trên trang tin, đọc trọn bằng Vé của tin hoặc gói.</p>
		</div>
		<span class="text-[11px] font-bold px-2 py-0.5 rounded-full border <?php echo ! empty( $eff['build'] ) ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-300'; ?>"><?php echo esc_html( ( ! empty( $eff['build'] ) ? 'Sẽ dựng' : 'Chưa dựng' ) . ' · ' . (string) ( $eff['reason'] ?? '' ) ); ?></span>
	</div>
	<?php if ( ! $res['ok'] ) : ?>
		<p class="text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="flex flex-wrap items-center gap-3">
			<?php wp_nonce_field( 'cvc_admin_tu_sach' ); ?>
			<input type="hidden" name="action" value="cvc_admin_tu_sach">
			<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
			<fieldset class="flex flex-wrap gap-2 text-sm" <?php disabled( ! $edit ); ?>>
				<legend class="sr-only">Công tắc Tủ sách kỳ thi</legend>
				<?php foreach ( array( 'inherit' => 'Theo nhu cầu', 'on' => 'Bật', 'off' => 'Tắt' ) as $k => $lbl ) : ?>
					<label class="flex items-center gap-2 px-3 py-1.5 rounded-xl border <?php echo $k === $mode ? 'border-acc bg-acc-soft font-bold text-acc' : 'border-slate-300 bg-white text-ink'; ?>">
						<input type="radio" name="mode" value="<?php echo esc_attr( $k ); ?>" class="accent-acc-2" <?php checked( $k, $mode ); ?>> <?php echo esc_html( $lbl ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<?php if ( $edit ) : ?>
				<button type="submit" class="px-4 py-2 bg-acc hover:bg-acc-deep text-white font-black text-sm rounded-xl">Lưu</button>
				<button type="submit" name="build_now" value="1" class="px-4 py-2 bg-white border border-slate-300 text-ink font-bold text-sm rounded-xl" onclick="return confirm('Bật và dựng ngay các cuốn còn thiếu? Mỗi cuốn khoảng 15–25 nghìn ₫, trong trần ngày của xưởng.')">Bật &amp; dựng ngay</button>
			<?php endif; ?>
		</form>
		<?php if ( ! empty( $d['facts'] ) ) : ?><p class="text-xs text-ink-2"><b>Cấu trúc đề người viết phải theo:</b> <?php echo esc_html( (string) $d['facts'] ); ?></p><?php endif; ?>
		<?php if ( ! empty( $d['plan'] ) ) : ?>
			<div>
				<h3 class="text-sm font-black text-ink mb-1">Sách sẽ có theo đề cương (<?php echo (int) count( $d['plan'] ); ?> cuốn)</h3>
				<ul class="text-sm space-y-1">
					<?php foreach ( (array) $d['plan'] as $p ) : ?>
						<li><?php echo ! empty( $p['exists'] ) ? '✓' : '○'; ?> <?php echo esc_html( (string) $p['title'] ); ?> <span class="text-ink-muted">· <?php echo (int) $p['sections']; ?> phần · <?php echo esc_html( function_exists( 'cvc_ts_scope_label' ) ? cvc_ts_scope_label( (string) $p['scope'] ) : (string) $p['scope'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<?php if ( ! empty( $d['generations'] ) ) : ?>
			<div>
				<h3 class="text-sm font-black text-ink mb-1">Bản biên soạn</h3>
				<ul class="text-sm space-y-1">
					<?php foreach ( (array) $d['generations'] as $g ) : ?>
						<li><a class="font-bold text-acc" href="<?php echo esc_url( cvc_admin_url( 'tai-lieu-ai', (int) $g['id'] ) ); ?>">#<?php echo (int) $g['id']; ?></a> <?php echo esc_html( (string) $g['title'] ); ?> <span class="text-ink-muted">· <?php echo esc_html( $label[ $g['status'] ] ?? (string) $g['status'] ); ?> · <?php echo esc_html( number_format_i18n( (int) $g['cost_vnd'] ) ); ?> ₫</span><?php echo ! empty( $g['error'] ) ? ' <small class="text-amber-700">' . esc_html( mb_substr( (string) $g['error'], 0, 140 ) ) . '</small>' : ''; ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<?php if ( ! empty( $d['documents'] ) ) : ?>
			<p class="text-sm"><b>Đã đăng trên trang tin:</b> <?php echo (int) count( array_filter( (array) $d['documents'], static fn ( $x ) => 'published' === ( $x['status'] ?? '' ) ) ); ?> cuốn.</p>
		<?php endif; ?>
	<?php endif; ?>
</section>
