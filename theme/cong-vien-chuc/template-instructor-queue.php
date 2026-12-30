<?php
/**
 * /chuyen-gia/xac-minh/ – Hàng câu cần xác minh cho chuyên gia đã duyệt (14/12/2026, PR5).
 * Mỗi câu: ghi đáp án + căn cứ (số văn bản + Điều). Có hiệu lực ngay; quản trị sửa / gỡ được.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'litespeed_control_set_nocache', 'cvc: hàng xác minh chuyên gia' );
$cvc_iq_in  = function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in();
$cvc_iq_me  = $cvc_iq_in ? cvc_ins_me() : null;
$cvc_iq_ok  = $cvc_iq_me && 'approved' === ( $cvc_iq_me['status'] ?? '' );

cvc_seo_set_title( 'Câu cần xác minh – chuyên gia | Công Viên Chức' );
cvc_seo_set_noindex();

get_header();
cvc_honor_css();
?>
<main id="main" class="dz-main">
<div class="dz-wrap space-y-5">
	<style>
	.iq-q{background:#fff;border:1px solid #e3e8ee;border-radius:14px;padding:14px;display:grid;gap:8px}
	.iq-q form{display:grid;gap:8px}.iq-q label{display:grid;gap:3px;font-size:13.5px;color:#33404d}
	.iq-q input[type=text],.iq-q textarea{width:100%;border:1px solid #cdd6df;border-radius:10px;padding:8px 10px;font-size:15px}
	.iq-meta{font-size:13px;color:#5c6672;margin:0}.iq-done{color:#1d5c3a;font-weight:700}
	</style>
	<header class="space-y-2">
		<p class="cvc-honor-kicker">Chuyên gia xác minh</p>
		<h1 class="text-2xl font-black">Câu thí sinh nhớ lại cần xác minh</h1>
		<p class="iq-meta">Ghi đáp án đúng và căn cứ có số văn bản + Điều, chỉ dùng văn bản còn hiệu lực. Câu bạn xác minh hiện nhãn “Đáp án đã xác minh – bởi <?php echo esc_html( (string) ( $cvc_iq_me['full_name'] ?? 'bạn' ) ); ?>” trên trang tin tuyển dụng và được ghi sổ đóng góp.</p>
	</header>
	<?php if ( ! $cvc_iq_in ) : ?>
		<p><a class="cvc-honor-btn" href="<?php echo esc_url( cvc_login_url( cvc_ins_url( 'queue' ) ) ); ?>">Đăng nhập</a></p>
	<?php elseif ( ! $cvc_iq_ok ) : ?>
		<div class="dz-panel"><p>Trang này dành cho chuyên gia đã được duyệt. <a class="text-acc font-bold" href="<?php echo esc_url( cvc_ins_url() ); ?>">Đăng ký chuyên gia →</a></p></div>
	<?php else : ?>
		<?php cvc_iq_render( (array) $cvc_iq_me ); // 30/12/2026 dùng chung với Bàn làm việc ?>
	<?php endif; ?>
</div>
</main>
<?php
get_footer();
