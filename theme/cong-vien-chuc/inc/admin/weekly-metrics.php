<?php
/**
 * Chỉ số tuần - /quan-tri/thu-thap/?xem=chi-so-tuan (19/12/2026 - PR F).
 * Mỗi tuần 1 dòng, để chấm các thay đổi: tìm kiếm (A), làm thử 10 câu (B), tin còn hạn được index (D), blog theo mùa (E).
 * Dữ liệu: GET /api/admin/weekly-metrics (Laravel App\Services\Metrics\WeeklyMetrics).
 *
 * @package CongVienChuc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_admin_render_weekly_metrics(): void {
	$res   = cvc_admin_api_get( '/api/admin/weekly-metrics' );
	$d     = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$weeks = (array) ( $d['weeks'] ?? array() );
	$notes = (array) ( $d['notes'] ?? array() );
	$num   = static fn ( $n ) => null === $n ? '—' : number_format_i18n( (int) $n );
	$pct   = static fn ( $a, $b ) => (int) $b > 0 ? number_format_i18n( (int) $a * 100 / (int) $b, 1 ) . '%' : '—';
	$wk    = static fn ( array $w ) => wp_date( 'd/m', strtotime( (string) $w['week'] ) ) . '–' . wp_date( 'd/m', strtotime( (string) $w['week_end'] ) ) . ( ! empty( $w['current'] ) ? ' (đang chạy)' : '' );
	$th    = 'px-2 py-1 text-right text-xs font-bold text-ink-muted whitespace-nowrap';
	$td    = 'px-2 py-1 text-right tabular-nums whitespace-nowrap';
	?>
	<header class="space-y-1">
		<h1 class="text-2xl font-black text-ink">Chỉ số tuần</h1>
		<p class="text-sm text-ink-muted max-w-3xl">Mỗi tuần (thứ Hai – Chủ nhật) một dòng. Dùng để chấm các thay đổi đã chạy: tìm kiếm trên site, làm thử 10 câu trước khi đăng nhập, tin còn hạn được Google lập chỉ mục, blog theo mùa thi.</p>
	</header>
	<?php cvc_ingestion_tabs( 'chi-so-tuan' ); ?>
	<?php if ( ! $res['ok'] ) : ?>
		<div class="dz-card text-sm text-red-700"><?php echo esc_html( cvc_admin_error_message( $res ) ); ?></div>
		<?php return; ?>
	<?php endif; ?>

	<section class="dz-card overflow-x-auto">
		<h2 class="font-black text-ink mb-2">Khách và người dùng</h2>
		<table class="text-sm"><thead><tr><th class="px-2 py-1 text-left text-xs font-bold text-ink-muted">Tuần</th><th class="<?php echo esc_attr( $th ); ?>">Bấm từ Google</th><th class="<?php echo esc_attr( $th ); ?>">Hiển thị Google</th><th class="<?php echo esc_attr( $th ); ?>">CTR</th><th class="<?php echo esc_attr( $th ); ?>">Đăng ký mới</th><th class="<?php echo esc_attr( $th ); ?>">Xem /dang-nhap/</th><th class="<?php echo esc_attr( $th ); ?>">Lượt làm đề</th><th class="<?php echo esc_attr( $th ); ?>">Đã nộp</th><th class="<?php echo esc_attr( $th ); ?>">Đề kiến thức chung</th></tr></thead><tbody>
		<?php foreach ( $weeks as $w ) : $g = (array) ( $w['google'] ?? array() ); ?>
			<tr class="border-t border-slate-100">
				<td class="px-2 py-1 whitespace-nowrap"><?php echo esc_html( $wk( $w ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $g ? $num( $g['clicks'] ) . ( (int) $g['days'] < 7 ? ' (' . (int) $g['days'] . ' ngày)' : '' ) : '—' ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $g ? $num( $g['impressions'] ) : '—' ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $g ? $pct( $g['clicks'], $g['impressions'] ) : '—' ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $w['signups'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $w['login_views'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $w['attempts'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $w['attempts_done'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $w['attempts_gen'] ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table>
		<p class="text-xs text-ink-muted mt-2"><?php echo esc_html( (string) ( $notes['google'] ?? '' ) ); ?></p>
	</section>

	<section class="dz-card overflow-x-auto">
		<h2 class="font-black text-ink mb-2">Làm thử trên trang đề (khách chưa đăng nhập)</h2>
		<table class="text-sm"><thead><tr><th class="px-2 py-1 text-left text-xs font-bold text-ink-muted">Tuần</th><th class="<?php echo esc_attr( $th ); ?>">Phiên</th><th class="<?php echo esc_attr( $th ); ?>">Trả lời ≥ 1 câu</th><th class="<?php echo esc_attr( $th ); ?>">Làm hết</th><th class="<?php echo esc_attr( $th ); ?>">Đăng nhập sau đó</th><th class="<?php echo esc_attr( $th ); ?>">Tỷ lệ phiên → đăng nhập</th><th class="<?php echo esc_attr( $th ); ?>">Tài khoản mới</th><th class="<?php echo esc_attr( $th ); ?>">Chuyển vào bài</th><th class="<?php echo esc_attr( $th ); ?>">Số câu</th></tr></thead><tbody>
		<?php foreach ( $weeks as $w ) : $t = (array) ( $w['trial'] ?? array() ); if ( ! $t ) { continue; } ?>
			<tr class="border-t border-slate-100">
				<td class="px-2 py-1 whitespace-nowrap"><?php echo esc_html( $wk( $w ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $t['sessions'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $t['started'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $t['finished'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $t['converted'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?> font-bold"><?php echo esc_html( $pct( $t['converted'], $t['sessions'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $t['new_accounts'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $num( $t['carried'] ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( (int) $t['size'] > 0 ? (string) (int) $t['size'] : '5' ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table>
		<p class="text-xs text-ink-muted mt-2"><?php echo esc_html( (string) ( $notes['trial'] ?? '' ) ); ?></p>
	</section>

	<section class="dz-card overflow-x-auto">
		<h2 class="font-black text-ink mb-2">Tìm kiếm, lập chỉ mục, blog</h2>
		<table class="text-sm"><thead><tr><th class="px-2 py-1 text-left text-xs font-bold text-ink-muted">Tuần</th><th class="<?php echo esc_attr( $th ); ?>">Lượt tìm</th><th class="<?php echo esc_attr( $th ); ?>">0 kết quả</th><th class="<?php echo esc_attr( $th ); ?>">Tin còn hạn đã index</th><th class="<?php echo esc_attr( $th ); ?>">Tin còn hạn có hiển thị</th><th class="<?php echo esc_attr( $th ); ?>">Blog theo mùa (bài · bấm 28 ngày)</th><th class="<?php echo esc_attr( $th ); ?>">Bài 2027</th><th class="<?php echo esc_attr( $th ); ?>">Blog thường (bấm TB / bài)</th></tr></thead><tbody>
		<?php foreach ( $weeks as $w ) : $s = (array) ( $w['search'] ?? array() ); $o = (array) ( $w['open_index'] ?? array() ); $b = (array) ( $w['blog'] ?? array() ); ?>
			<tr class="border-t border-slate-100">
				<td class="px-2 py-1 whitespace-nowrap"><?php echo esc_html( $wk( $w ) ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $s ? $num( $s['searches'] ) : '—' ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $s ? $pct( $s['zero'], $s['searches'] ) : '—' ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $o ? $num( $o['indexed'] ) . '/' . $num( $o['checked'] ) . ' (' . $pct( $o['indexed'], $o['checked'] ) . ')' : '—' ); ?></td>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $o ? $num( $o['with_impr'] ) . '/' . $num( $o['total'] ) : '—' ); ?></td>
				<?php foreach ( array( 'season', 'y2027' ) as $k ) : $x = $b[ $k ] ?? null; ?>
					<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $x ? $num( $x['posts'] ) . ' · ' . $num( $x['clicks'] ) : '—' ); ?></td>
				<?php endforeach; ?>
				<?php $x = $b['other'] ?? null; ?>
				<td class="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $x ? $num( $x['clicks'] ) . ' (' . ( (int) $x['posts'] > 0 ? number_format_i18n( (int) $x['clicks'] / (int) $x['posts'], 1 ) : '—' ) . ')' : '—' ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table>
		<ul class="text-xs text-ink-muted mt-2 space-y-1">
			<?php foreach ( array( 'search', 'open_index', 'blog' ) as $k ) : if ( empty( $notes[ $k ] ) ) { continue; } ?><li><?php echo esc_html( (string) $notes[ $k ] ); ?></li><?php endforeach; ?>
		</ul>
	</section>
	<?php
}
