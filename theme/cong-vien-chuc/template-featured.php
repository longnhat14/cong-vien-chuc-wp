<?php
/**
 * /ung-vien-tieu-bieu/[?thang=YYYY-MM] – Bảng Ứng viên tiêu biểu tháng (23/12/2026, V1).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_fm_m  = preg_match( '/^\d{4}-\d{2}$/', (string) ( $_GET['thang'] ?? '' ) ) ? (string) $_GET['thang'] : ''; // phpcs:ignore WordPress.Security.NonceVerification
$cvc_fm    = cvc_fm_data( $cvc_fm_m, true );
$cvc_fm_mo = (string) ( $cvc_fm['month'] ?? wp_date( 'Y-m' ) );
$cvc_fm_r  = (array) ( $cvc_fm['rules'] ?? array() );
$cvc_fm_me = $cvc_fm['me'] ?? null;
$cvc_fm_lb = cvc_fm_month_label( $cvc_fm_mo );
$cvc_fm_pv = gmdate( 'Y-m', strtotime( $cvc_fm_mo . '-15 -1 month' ) );
$cvc_fm_nx = gmdate( 'Y-m', strtotime( $cvc_fm_mo . '-15 +1 month' ) );

cvc_seo_set_title( 'Ứng viên tiêu biểu ' . $cvc_fm_lb . ' – chăm ôn và thi trắc nghiệm giỏi nhất | Công Viên Chức' );
cvc_seo_set_description( 'Bảng xếp hạng tháng kết hợp điểm chuyên cần và điểm thi trắc nghiệm trên Công Viên Chức. Top 3 được 30 ngày gói ôn miễn phí và mời thẳng làm cộng tác viên.' );
cvc_seo_set_canonical( cvc_fm_url( $cvc_fm_m ) );
if ( '' !== $cvc_fm_m ) {
	cvc_seo_set_noindex( true );
}
$crumbs = array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Vinh danh', 'url' => home_url( '/vinh-danh/' ) ), array( 'label' => 'Ứng viên tiêu biểu', 'url' => cvc_fm_url() ) );
cvc_seo_add_breadcrumb_jsonld( $crumbs );
$crumbs[2]['url'] = '';

get_header();
echo cvc_fm_css(); // phpcs:ignore WordPress.Security.EscapeOutput
?>
<main id="main" class="dz-main fm">
<div class="dz-wrap space-y-5">
	<style>
	.fm-hero{background:#fbfaf6;border:1px solid #e8dcc0;border-radius:18px;padding:22px 18px;display:grid;gap:8px}
	.fm-hero h1{margin:0;font:700 clamp(22px,3.2vw,30px)/1.3 "Noto Serif",Georgia,serif;color:#14365a;text-wrap:balance}
	.fm-box{background:#fff;border:1px solid #dfe5ec;border-radius:14px;padding:14px 16px}
	.fm-box h2{margin:0 0 6px;font-size:18px;color:#14365a}
	.fm-box ul{margin:0;padding-left:20px;list-style:disc;line-height:1.6}
	.fm-tbl-wrap{overflow-x:auto}.fm-tbl{width:100%;border-collapse:collapse;font-size:14.5px;font-variant-numeric:tabular-nums}
	.fm-tbl th,.fm-tbl td{padding:8px 10px;border-bottom:1px solid #e6ebf1;text-align:left;white-space:nowrap}.fm-tbl th{background:#f3f6fa;font-size:13px;color:#14365a}
	.fm-tbl tr.is-top td{background:#fffaf0}.fm-tbl tr.is-me td{outline:2px solid #2f7d5b;outline-offset:-2px}
	.fm-me{border-radius:12px;padding:12px 14px;background:#eef7f1;border:1px solid #bfe0cc;font-size:15px;line-height:1.55}
	.fm-nav{display:flex;gap:10px;flex-wrap:wrap;font-weight:700}.fm-nav a{color:#14365a}
	</style>
	<?php cvc_render_breadcrumbs( $crumbs ); ?>
	<section class="fm-hero">
		<p class="fm-k">★ Bảng vinh danh tháng</p>
		<h1>Ứng viên tiêu biểu <?php echo esc_html( $cvc_fm_lb ); ?><?php echo empty( $cvc_fm['final'] ) ? ' (tạm tính)' : ''; ?></h1>
		<p>Ai ôn đều nhất và thi trắc nghiệm giỏi nhất trong tháng. <b>Top 3</b> được <b><?php echo (int) ( $cvc_fm_r['pass_days'] ?? 30 ); ?> ngày gói ôn miễn phí</b> và được <b>mời thẳng làm cộng tác viên</b> hướng dẫn người ôn sau.</p>
		<p class="fm-nav"><a href="<?php echo esc_url( cvc_fm_url( $cvc_fm_pv ) ); ?>">‹ <?php echo esc_html( cvc_fm_month_label( $cvc_fm_pv ) ); ?></a><?php if ( $cvc_fm_nx <= wp_date( 'Y-m' ) ) : ?><a href="<?php echo esc_url( cvc_fm_url( $cvc_fm_nx === wp_date( 'Y-m' ) ? '' : $cvc_fm_nx ) ); ?>"><?php echo esc_html( cvc_fm_month_label( $cvc_fm_nx ) ); ?> ›</a><?php endif; ?></p>
	</section>

	<?php if ( is_array( $cvc_fm_me ) ) : ?>
		<div class="fm-me">
		<?php if ( ! empty( $cvc_fm_me['rank'] ) ) : ?>
			Bạn đang <b>hạng <?php echo (int) $cvc_fm_me['rank']; ?></b>/<?php echo (int) $cvc_fm_me['participants']; ?> với <?php echo esc_html( number_format( (float) $cvc_fm_me['score'], 1, ',', '.' ) ); ?> điểm<?php echo (float) ( $cvc_fm_me['gap_top3'] ?? 0 ) > 0 ? ' – còn <b>' . esc_html( number_format( (float) $cvc_fm_me['gap_top3'], 1, ',', '.' ) ) . ' điểm</b> để vào top 3' : ' – bạn đang trong top 3!'; ?>.
		<?php else : ?>
			Bạn chưa vào bảng tháng này: cần thêm <b><?php echo (int) ( $cvc_fm_me['need_days'] ?? 0 ); ?> ngày</b> có học và <b><?php echo (int) ( $cvc_fm_me['need_exams'] ?? 0 ); ?> đề thi thử</b> (đang có <?php echo (int) ( $cvc_fm_me['days'] ?? 0 ); ?> ngày, <?php echo (int) ( $cvc_fm_me['exams'] ?? 0 ); ?> đề). <a href="<?php echo esc_url( home_url( '/thi-thu-trac-nghiem/' ) ); ?>">Làm đề thi thử ›</a>
		<?php endif; ?>
		</div>
	<?php elseif ( ! cvc_is_logged_in() ) : ?>
		<p class="fm-me"><a href="<?php echo esc_url( cvc_login_url( cvc_fm_url() ) ); ?>">Đăng nhập</a> để xem bạn đang hạng mấy và còn bao nhiêu điểm để vào top 3.</p>
	<?php endif; ?>

	<div class="fm-box">
		<h2><?php echo (int) ( $cvc_fm['participants'] ?? 0 ); ?> người đủ điều kiện</h2>
		<?php if ( empty( $cvc_fm['items'] ) ) : ?>
			<p>Chưa có ai đủ điều kiện trong <?php echo esc_html( $cvc_fm_lb ); ?>.</p>
		<?php else : ?>
		<div class="fm-tbl-wrap"><table class="fm-tbl"><thead><tr><th>Hạng</th><th>Thí sinh</th><th>Điểm tổng hợp</th><th>Chuyên cần (/100)</th><th>Thi trắc nghiệm (%)</th><th>Ngày học</th><th>Đề thi thử</th></tr></thead><tbody>
			<?php foreach ( (array) $cvc_fm['items'] as $it ) : ?>
				<tr class="<?php echo (int) $it['rank'] <= 3 ? 'is-top' : ''; ?><?php echo ! empty( $it['is_me'] ) ? ' is-me' : ''; ?>"><td><?php echo (int) $it['rank']; ?></td><td><?php echo esc_html( (string) $it['name'] ); ?><?php echo ! empty( $it['province'] ) ? ' <small>· ' . esc_html( (string) $it['province'] ) . '</small>' : ''; ?></td><td><b><?php echo esc_html( number_format( (float) $it['score'], 1, ',', '.' ) ); ?></b></td><td><?php echo esc_html( number_format( (float) $it['effort_norm'], 1, ',', '.' ) ); ?></td><td><?php echo esc_html( number_format( (float) $it['exam_score'], 1, ',', '.' ) ); ?></td><td><?php echo (int) $it['days']; ?></td><td><?php echo (int) $it['exams']; ?></td></tr>
			<?php endforeach; ?>
		</tbody></table></div>
		<?php endif; ?>
	</div>

	<div class="fm-box">
		<h2>Cách tính</h2>
		<ul>
			<li><b>Điểm tổng hợp = 50% Chuyên cần + 50% Thi trắc nghiệm.</b></li>
			<li>Chuyên cần: điểm Bảng chăm chỉ tháng (câu làm đúng, Bài ôn hôm nay, câu sai đã thuộc…), quy về thang 100 theo người cao nhất tháng.</li>
			<li>Thi trắc nghiệm: điểm trung bình lượt tốt nhất của từng đề thi thử trong tháng.</li>
			<li>Điều kiện: ít nhất <?php echo (int) ( $cvc_fm_r['min_days'] ?? 5 ); ?> ngày có học và <?php echo (int) ( $cvc_fm_r['min_exams'] ?? 3 ); ?> đề thi thử trong tháng. Lượt làm quá nhanh và tài khoản quản trị không được tính.</li>
			<li>Hết tháng, quản trị kiểm tra top 3 rồi mới trao; tên và ảnh hiện theo cài đặt hiển thị của từng người.</li>
		</ul>
	</div>
	<p><a href="<?php echo esc_url( home_url( '/vinh-danh/' ) ); ?>">Các bảng vinh danh khác ›</a> · <a href="<?php echo esc_url( function_exists( 'cvc_pr_url' ) ? cvc_pr_url() : home_url( '/tuyen-dung/' ) ); ?>">Công Viên Chức tuyển cộng tác viên ›</a></p>
</div>
</main>
<?php
get_footer();
