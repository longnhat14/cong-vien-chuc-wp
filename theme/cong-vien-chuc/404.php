<?php
/**
 * Trang 404 (27/12/2026). Trước đây WordPress rơi về index.php (trang chủ) nhưng không nạp CSS trang chủ -> trang vỡ giao diện
 * (gặp khi mở bản xem trước bài nháp mà chưa đăng nhập quản trị: ?p=ID&preview=true).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
cvc_seo_set_title( 'Không tìm thấy trang' );
cvc_seo_set_noindex();
$cvc_nf_preview = isset( $_GET['preview'] ) || isset( $_GET['cvc_xem'] ); // phpcs:ignore WordPress.Security.NonceVerification
get_header();
?>
<style>
.nf{background:#f6f5f1;font-family:"Times New Roman",Tinos,Times,serif;color:#1d2733}
.nf-wrap{max-width:760px;margin:0 auto;padding:40px 16px 64px}
.nf-card{background:#fff;border:1px solid #dfe4e8;border-radius:18px;padding:30px 28px;box-shadow:0 10px 30px #0a1d330d;text-align:center}
.nf-code{display:inline-block;font:800 13px/1 system-ui,sans-serif;letter-spacing:.18em;color:#8a6a1f;background:#fbf3e2;border-radius:999px;padding:6px 12px}
.nf h1{margin:14px 0 8px;color:#0a1d33;font-size:30px;line-height:1.25}
.nf p{font-size:17px;line-height:1.6;color:#3a4553;margin:0 0 10px}
.nf-note{margin:14px 0 6px;padding:12px 14px;border-radius:12px;background:#eef3f8;color:#17334f;font-size:15.5px;text-align:left}
.nf-search{display:flex;gap:8px;margin:18px auto 6px;max-width:520px}
.nf-search input{flex:1;min-width:0;padding:11px 14px;border:1px solid #cfd6df;border-radius:10px;font-size:16px}
.nf-search button{padding:11px 18px;border:0;border-radius:10px;background:#17334f;color:#fff;font-weight:700;font-size:15px;cursor:pointer}
.nf-links{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-top:18px}
.nf-links a{display:block;padding:12px;border:1px solid #e3e8ee;border-radius:12px;color:#17334f;font-weight:700;text-decoration:none;font-size:15.5px}
.nf-links a:hover{border-color:#c9a052}
</style>
<main class="nf" id="main">
	<div class="nf-wrap">
		<div class="nf-card">
			<span class="nf-code">LỖI 404</span>
			<h1>Không tìm thấy trang bạn cần</h1>
			<p>Đường dẫn có thể đã đổi, bị gõ sai, hoặc nội dung đã được gỡ.</p>
			<?php if ( $cvc_nf_preview ) : ?>
				<p class="nf-note"><b>Đây là đường dẫn xem trước bài nháp.</b> Bài nháp chỉ xem được khi đã đăng nhập trang quản trị WordPress trên cùng trình duyệt, hoặc mở bằng đường dẫn xem trước có mã (còn hạn 3 ngày). <a href="<?php echo esc_url( wp_login_url( home_url( add_query_arg( null, null ) ) ) ); ?>">Đăng nhập quản trị để xem →</a></p>
			<?php endif; ?>
			<form class="nf-search" action="<?php echo esc_url( cvc_search_url() ); ?>" method="get" role="search">
				<input type="search" name="q" placeholder="Tìm tin tuyển dụng, đề thi, văn bản…" aria-label="Tìm kiếm">
				<button type="submit">Tìm</button>
			</form>
			<nav class="nf-links" aria-label="Đi tới">
				<a href="<?php echo esc_url( cvc_recruitments_url() ); ?>">Tin tuyển dụng</a>
				<a href="<?php echo esc_url( cvc_exams_url() ); ?>">Đề thi thử</a>
				<a href="<?php echo esc_url( cvc_documents_url() ); ?>">Tài liệu ôn thi</a>
				<a href="<?php echo esc_url( home_url( '/bai-viet/' ) ); ?>">Bài viết</a>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Trang chủ</a>
			</nav>
		</div>
	</div>
</main>
<?php
get_footer();
