<?php
/**
 * CÔNG VIÊN CHỨC — KẾT QUẢ ĐƠN HÀNG (Phase 11)
 * URL: /don-hang/ket-qua/?status=success|failed|invalid&order=CODE
 * Đích đến sau khi PaymentController::vnpayReturn() redirect về.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$status = sanitize_key( (string) ( $_GET['status'] ?? '' ) );
$order  = sanitize_text_field( (string) ( $_GET['order'] ?? '' ) );

$is_success = 'success' === $status;
// Mua đề cá nhân hóa (20/10/2026): quay lại trang đề đã mua.
$exam_back = function_exists( 'cvc_pe_buy_back_url' ) ? cvc_pe_buy_back_url() : '';

cvc_seo_set_title( $is_success ? 'Thanh toán thành công' : 'Kết quả thanh toán' );
cvc_seo_set_noindex();
nocache_headers();
do_action( 'litespeed_control_set_nocache', 'cvc: kết quả thanh toán theo người dùng' );

// 24/12/2026: đơn thành công + đã đăng nhập → hiện đúng hàng đã mua, quyền đang có và nút dùng ngay.
$full = null;
if ( $is_success && '' !== $order && function_exists( 'cvc_purchase_success' ) && cvc_auth_token() ) {
	$code = strtoupper( preg_replace( '/[^0-9A-Za-z]/', '', $order ) );
	if ( function_exists( 'cvc_billing_nudge_flush' ) ) {
		cvc_billing_nudge_flush();
	}
	$r    = ( new CVC_Api_Client( null, 10 ) )->get( '/api/orders/' . rawurlencode( $code ), array(), cvc_auth_token() );
	$full = ( $r['ok'] && 'paid' === ( $r['data']['data']['status'] ?? '' ) ) ? (array) $r['data']['data'] : null;
}

get_header();

if ( $full ) :
	?>
	<main id="main" class="dz-main"><div class="dz-wrap" style="max-width:980px"><?php cvc_purchase_success( $full, $exam_back ); ?></div></main>
	<?php
	get_footer();
	return;
endif;
?>

<main id="main" class="dz-main py-16">
	<div class="max-w-lg mx-auto px-4 sm:px-6">
		<div class="dz-panel text-center space-y-5">

			<?php if ( $is_success ) : ?>
				<div class="w-16 h-16 mx-auto rounded-full bg-acc-soft border border-acc-line text-acc flex items-center justify-center text-3xl">
					<i class="fa-solid fa-circle-check"></i>
				</div>
				<h1 class="text-xl font-black text-ink">Thanh Toán Thành Công!</h1>
				<p class="text-sm text-ink-2">Đơn hàng của bạn đã được xác nhận. Nội dung đã mua được kích hoạt ngay trong tài khoản của bạn.</p>
			<?php else : ?>
				<div class="w-16 h-16 mx-auto rounded-full bg-acc-soft border border-acc-line text-red-700 flex items-center justify-center text-3xl">
					<i class="fa-solid fa-circle-xmark"></i>
				</div>
				<h1 class="text-xl font-black text-ink">Thanh Toán Chưa Thành Công</h1>
				<p class="text-sm text-ink-2">Giao dịch đã bị huỷ hoặc gặp lỗi trong quá trình thanh toán. Bạn chưa bị trừ tiền cho đơn hàng này — vui lòng thử lại hoặc chọn phương thức khác.</p>
			<?php endif; ?>

			<?php if ( '' !== $order ) : ?>
				<p class="text-[11px] text-ink-muted">Mã đơn hàng: <strong class="text-ink-2"><?php echo esc_html( $order ); ?></strong></p>
			<?php endif; ?>

			<div class="flex flex-col sm:flex-row gap-3 pt-3">
				<?php if ( '' !== $exam_back ) : ?>
					<a href="<?php echo esc_url( $exam_back ); ?>" class="flex-1 py-3 text-white font-black text-sm rounded-xl text-center bg-acc hover:bg-acc-deep">
						<?php echo $is_success ? 'Vào Làm Đề' : 'Quay Lại Trang Đề'; ?>
					</a>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex-1 py-3 bg-white hover:bg-acc-soft text-ink font-bold text-sm rounded-xl text-center">
						Về Trang Chủ
					</a>
				<?php elseif ( $is_success ) : ?>
					<a href="<?php echo esc_url( cvc_account_url( 'my-documents' ) ); ?>" class="flex-1 py-3 text-white font-black text-sm rounded-xl text-center bg-acc hover:bg-acc-deep">
						Vào Tài Liệu Đã Mua
					</a>
					<a href="<?php echo esc_url( cvc_documents_url() ); ?>" class="flex-1 py-3 bg-white hover:bg-acc-soft text-ink font-bold text-sm rounded-xl text-center">
						Tiếp Tục Mua Sắm
					</a>
				<?php else : ?>
					<a href="<?php echo esc_url( cvc_documents_url() ); ?>" class="flex-1 py-3 text-white font-black text-sm rounded-xl text-center bg-acc hover:bg-acc-deep">
						Thử Lại
					</a>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex-1 py-3 bg-white hover:bg-acc-soft text-ink font-bold text-sm rounded-xl text-center">
						Về Trang Chủ
					</a>
				<?php endif; ?>
			</div>

		</div>
	</div>
</main>

<?php get_footer(); ?>
