<?php
/**
 * /tuyen-dung/cong-tac-vien-cong-vien-chuc/[{vị trí}/] – tin tuyển cộng tác viên thường trực của Công Viên Chức (23/12/2026, R1).
 * Trang vị trí có JobPosting (hiringOrganization = Công Viên Chức, làm từ xa) khi công tắc bật; tắt → noindex, không JobPosting.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_pr_pos  = sanitize_key( (string) get_query_var( 'cvc_pr_pos' ) );
$cvc_pr_all  = cvc_pr_positions();
$cvc_pr_on   = cvc_pr_enabled();
$cvc_pr_one  = $cvc_pr_all[ str_replace( '_', '-', $cvc_pr_pos ) ] ?? null;
$cvc_pr_key  = $cvc_pr_one ? str_replace( '_', '-', $cvc_pr_pos ) : '';
$cvc_pr_t    = cvc_mt_terms();
$cvc_pr_here = cvc_pr_url( $cvc_pr_key );

if ( '' !== $cvc_pr_pos && ! $cvc_pr_one ) {
	wp_safe_redirect( cvc_pr_url(), 301 );
	exit;
}

cvc_seo_set_title( ( $cvc_pr_one ? $cvc_pr_one['title'] : 'Công Viên Chức tuyển cộng tác viên: giáo viên góp ý giảng dạy, thủ khoa hướng dẫn ôn thi' ) . ' | Công Viên Chức' );
cvc_seo_set_description( $cvc_pr_one ? $cvc_pr_one['short'] : 'Cộng tác viên làm từ xa, tự chọn giờ: viên chức giáo viên chấm video tập giảng, làm hội đồng thi thử; thủ khoa hướng dẫn ôn thi vòng 1. Thu nhập theo từng lượt.' );
cvc_seo_set_canonical( $cvc_pr_here );
if ( ! $cvc_pr_on ) {
	cvc_seo_set_noindex( true );
}
if ( $cvc_pr_one && ( $cvc_pr_jp = cvc_pr_jsonld( $cvc_pr_key ) ) ) {
	cvc_seo_add_json_ld( $cvc_pr_jp );
}
$crumbs = array(
	array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
	array( 'label' => 'Tuyển dụng', 'url' => home_url( '/tuyen-dung/' ) ),
	array( 'label' => 'Cộng tác viên Công Viên Chức', 'url' => cvc_pr_url() ),
);
if ( $cvc_pr_one ) {
	$crumbs[] = array( 'label' => $cvc_pr_one['title'], 'url' => $cvc_pr_here );
}
cvc_seo_add_breadcrumb_jsonld( $crumbs );
$crumbs[ array_key_last( $crumbs ) ]['url'] = '';

get_header();
?>
<main id="main" class="dz-main pr">
<div class="dz-wrap space-y-5">
	<style>
	.pr{--pr-ink:#14365a;--pr-line:#dfe5ec;--pr-mute:#5c6672;--pr-ok:#1d5c3a}
	.pr-hero{background:#fbfaf6;border:1px solid #e8dcc0;border-radius:18px;padding:22px 18px;display:grid;gap:10px}
	.pr-hero h1{margin:0;font:700 clamp(22px,3.2vw,30px)/1.3 "Noto Serif",Georgia,serif;color:var(--pr-ink);text-wrap:balance}
	.pr-k{margin:0;font:800 12px/1.3 Arial,sans-serif;letter-spacing:.08em;color:#7a5a1e}
	.pr-note{font-size:13.5px;color:var(--pr-mute);margin:0}
	.pr-box{background:#fff;border:1px solid var(--pr-line);border-radius:14px;padding:14px 16px}
	.pr-box h2{margin:0 0 6px;font-size:18px;color:var(--pr-ink)}
	.pr-box ul{margin:0;padding-left:20px;list-style:disc;line-height:1.6}.pr-box li{margin:3px 0}
	.pr-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px}
	.pr-pos{background:#fff;border:1px solid var(--pr-line);border-radius:14px;padding:16px;display:grid;gap:8px}
	.pr-pos h2{margin:0;font-size:18px;color:var(--pr-ink)}
	.pr-tbl-wrap{overflow-x:auto}.pr-tbl{width:100%;border-collapse:collapse;font-size:14.5px;font-variant-numeric:tabular-nums}
	.pr-tbl th,.pr-tbl td{padding:7px 10px;border-bottom:1px solid var(--pr-line);text-align:left}.pr-tbl th{background:#f3f6fa;font-size:13px;color:var(--pr-ink)}.pr-tbl td b{color:var(--pr-ok)}
	.pr-btn{display:inline-block;background:var(--pr-ink);color:#fff;font-weight:700;border-radius:12px;padding:11px 18px;text-decoration:none}
	.pr-off{border-radius:12px;padding:12px 14px;background:#f1f5f9;border:1px solid #cbd5e1}
	</style>
	<?php cvc_render_breadcrumbs( $crumbs ); ?>

	<section class="pr-hero">
		<p class="pr-k">CÔNG VIÊN CHỨC TUYỂN CỘNG TÁC VIÊN · LÀM TỪ XA</p>
		<h1><?php echo esc_html( $cvc_pr_one ? $cvc_pr_one['title'] : 'Giáo viên góp ý giảng dạy và thủ khoa hướng dẫn ôn thi' ); ?></h1>
		<p><?php echo esc_html( $cvc_pr_one ? $cvc_pr_one['short'] : 'Công Viên Chức cần viên chức giáo viên mọi cấp, mọi môn để góp ý bài tập giảng cho người ôn thi vòng 2, và thủ khoa đã đỗ để hướng dẫn người ôn vòng 1. Nhận thu nhập theo từng lượt, tự chọn thời gian.' ); ?></p>
		<p class="pr-note">Đây là tin tuyển cộng tác viên của Công Viên Chức, không phải tin tuyển dụng viên chức của cơ quan nhà nước.</p>
	</section>

	<?php if ( ! $cvc_pr_on ) : ?>
		<p class="pr-off">Công Viên Chức tạm thời chưa mở nhận cộng tác viên. Bạn vẫn có thể gửi hồ sơ trước tại <a href="<?php echo esc_url( function_exists( 'cvc_mt_url' ) ? cvc_mt_url() : home_url( '/dang-ky-giao-vien-gop-y/' ) ); ?>">trang đăng ký</a>.</p>
	<?php endif; ?>

	<?php if ( ! $cvc_pr_one ) : ?>
		<div class="pr-grid">
			<?php foreach ( $cvc_pr_all as $k => $p ) : ?>
				<?php $inc = cvc_pr_income( $k ); $max = max( array_map( static fn ( $r ) => (int) $r[2], $inc ) ); ?>
				<article class="pr-pos">
					<h2><a href="<?php echo esc_url( cvc_pr_url( $k ) ); ?>"><?php echo esc_html( $p['title'] ); ?></a></h2>
					<p><?php echo esc_html( $p['short'] ); ?></p>
					<p><b>Nhận đến <?php echo esc_html( cvc_pr_money( $max ) ); ?> mỗi lượt</b> · làm từ xa · tự chọn giờ</p>
					<p><a class="pr-btn" href="<?php echo esc_url( cvc_pr_url( $k ) ); ?>">Xem chi tiết và đăng ký</a></p>
				</article>
			<?php endforeach; ?>
		</div>
		<div class="pr-box"><h2>Quy trình</h2><ul>
			<li>Đăng ký hồ sơ, tick cam kết liêm chính và đồng ý thỏa thuận hợp tác.</li>
			<li>Công Viên Chức đối chiếu minh chứng với nguồn chính thức, duyệt hạng (thường trong 3 ngày làm việc).</li>
			<li>Nhận lượt phù hợp môn, cấp, hạng; làm trên nền tảng; thù lao đối soát ngày 05 và chuyển khoản trước ngày 15 hằng tháng.</li>
		</ul></div>
	<?php else : ?>
		<div class="pr-box"><h2>Thu nhập mỗi lượt (bạn nhận <?php echo (int) ( $cvc_pr_t['teacher_share'] ?? 70 ); ?>% giá, trước thuế thu nhập cá nhân)</h2>
			<div class="pr-tbl-wrap"><table class="pr-tbl"><thead><tr><th>Lượt</th><th>Giá người ôn trả</th><th>Bạn nhận</th></tr></thead><tbody>
				<?php foreach ( cvc_pr_income( $cvc_pr_key ) as $r ) : ?>
					<tr><td><?php echo esc_html( $r[0] ); ?></td><td><?php echo esc_html( cvc_pr_money( (int) $r[1] ) ); ?></td><td><b><?php echo esc_html( cvc_pr_money( (int) $r[2] ) ); ?></b></td></tr>
				<?php endforeach; ?>
			</tbody></table></div>
		</div>
		<div class="pr-box"><h2>Công việc</h2><ul><?php foreach ( $cvc_pr_one['work'] as $w ) : ?><li><?php echo esc_html( $w ); ?></li><?php endforeach; ?></ul></div>
		<div class="pr-box"><h2>Yêu cầu</h2><ul><?php foreach ( $cvc_pr_one['need'] as $w ) : ?><li><?php echo esc_html( $w ); ?></li><?php endforeach; ?></ul></div>
		<div class="pr-box"><h2>Minh chứng cần có</h2><p style="margin:0"><?php echo esc_html( $cvc_pr_one['proof'] ); ?></p></div>
		<p><a class="pr-btn" href="<?php echo esc_url( add_query_arg( 'vai-tro', array( 'giao_vien' => 'giao-vien', 'thu_khoa' => 'thu-khoa', 'chuyen_gia_qlda' => 'chuyen-gia-qlda' )[ $cvc_pr_one['role'] ] ?? 'giao-vien', function_exists( 'cvc_mt_url' ) ? cvc_mt_url() : home_url( '/dang-ky-giao-vien-gop-y/' ) ) . '#dang-ky' ); ?>">Đăng ký làm cộng tác viên</a></p>
		<p class="pr-note">Vị trí khác: <?php foreach ( $cvc_pr_all as $k => $p ) { if ( $k !== $cvc_pr_key ) { echo '<a href="' . esc_url( cvc_pr_url( $k ) ) . '">' . esc_html( $p['title'] ) . '</a>'; } } ?></p>
	<?php endif; ?>
</div>
</main>
<?php
get_footer();
