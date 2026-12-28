<?php
/**
 * Nhắc ngay trong trang (29/12/2026, anh Nhật duyệt PR 5 – kế hoạch thống kê người mua). KHÔNG gửi email (quy tắc: không email người có gói / Vé).
 * Một dải mỏng dưới đầu trang cho người đã đăng nhập, tối đa 1 lời nhắc (API GET /api/me/billing-nudge):
 *  - đơn đang chờ trả (< 24 giờ) -> mở lại mã QR; - gói sắp hết hạn (≤ 7 ngày) / đã hết hạn (≤ 14 ngày) -> gia hạn, kèm số đề đã làm thật;
 *  - đơn hết hạn chờ trả (≤ 3 ngày) -> đặt lại. Ẩn được 3 ngày (localStorage theo khóa lời nhắc). Không hiện ở trang thanh toán / quản trị.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_billing_nudge_data(): ?array {
	$token = cvc_auth_token();
	if ( ! $token ) {
		return null;
	}
	$key    = 'cvc_bn_' . md5( $token );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached['d'];
	}
	$res = ( new CVC_Api_Client( null, 4 ) )->get( '/api/me/billing-nudge', array(), $token );
	$d   = $res['ok'] && is_array( $res['data']['data'] ?? null ) ? $res['data']['data'] : null;
	set_transient( $key, array( 'd' => $d ), 3 * MINUTE_IN_SECONDS );

	return $d;
}

/** Xóa bộ nhớ đệm lời nhắc (gọi sau khi tạo đơn / thanh toán xong). */
function cvc_billing_nudge_flush(): void {
	$token = cvc_auth_token();
	if ( $token ) {
		delete_transient( 'cvc_bn_' . md5( $token ) );
	}
}

function cvc_billing_nudge_bar(): void {
	$uri = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	if ( preg_match( '#^/(thanh-toan|quan-tri|don-hang|dang-nhap|dang-ky)(/|$|\?)#', $uri ) || ! cvc_auth_token() ) {
		return;
	}
	$n = cvc_billing_nudge_data();
	if ( ! $n || empty( $n['kind'] ) ) {
		return;
	}
	$vnd  = static fn ( $x ) => number_format( (float) $x, 0, ',', '.' ) . 'đ';
	$date = static fn ( $iso, $f = 'd/m/Y' ) => $iso ? wp_date( $f, strtotime( (string) $iso ) ) : '';
	$goi  = home_url( '/goi-on-thi/' );
	$prog = static function ( $p ): string {
		if ( ! is_array( $p ) || (int) ( $p['exams'] ?? 0 ) < 1 ) {
			return '';
		}
		return ' Từ khi có gói, bạn đã nộp ' . (int) $p['exams'] . ' bài' . ( null !== ( $p['avg_pct'] ?? null ) ? ', điểm trung bình ' . (int) $p['avg_pct'] . '%' : '' ) . '.';
	};
	switch ( $n['kind'] ) {
		case 'pending':
			$icon = 'fa-qrcode';
			$text = 'Bạn còn đơn ' . $n['label'] . ' (' . $vnd( $n['total'] ) . ') chưa thanh toán. Đơn được giữ tới ' . $date( $n['hold_until'], 'H:i d/m' ) . '.';
			$cta  = array( 'Mở mã QR thanh toán', cvc_payment_url( (string) $n['code'] ) );
			break;
		case 'pass_expiring':
			$icon = 'fa-hourglass-half';
			$text = 'Gói ôn thi của bạn hết hạn ngày ' . $date( $n['expires_at'] ) . '.' . $prog( $n['progress'] ?? null ) . ' Mua tiếp được cộng dồn, không mất ngày còn lại.';
			$cta  = array( 'Gia hạn gói', $goi );
			break;
		case 'pass_expired':
			$icon = 'fa-rotate';
			$text = 'Gói ôn thi của bạn đã hết hạn ngày ' . $date( $n['expires_at'] ) . '.' . $prog( $n['progress'] ?? null );
			$cta  = array( 'Xem các gói', $goi );
			break;
		case 'order_expired':
			$icon = 'fa-receipt';
			$text = 'Đơn ' . $n['label'] . ' ngày ' . $date( $n['created_at'], 'd/m' ) . ' đã hết thời gian chờ thanh toán. Nếu bạn đã chuyển khoản, hệ thống vẫn tự ghi nhận; nếu chưa và vẫn cần, bạn có thể đặt lại.';
			$url  = $goi;
			if ( in_array( 'exam_ticket', (array) ( $n['types'] ?? array() ), true ) && ! empty( $n['recruitment_slug'] ) ) {
				$url = cvc_recruitment_url( (string) $n['recruitment_slug'] );
			} elseif ( in_array( 'document', (array) ( $n['types'] ?? array() ), true ) && ! empty( $n['document_slug'] ) ) {
				$url = cvc_document_url( (string) $n['document_slug'] );
			}
			$cta  = array( 'Đặt lại', $url );
			break;
		default:
			return;
	}
	$key = 'cvc_bn_' . preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $n['key'] );
	?>
	<div class="cvc-bn" id="cvc-bn" data-key="<?php echo esc_attr( $key ); ?>" role="status">
		<div class="cvc-bn-in">
			<i class="fa-solid <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></i>
			<p><?php echo esc_html( $text ); ?></p>
			<a class="cvc-bn-cta" href="<?php echo esc_url( $cta[1] ); ?>"><?php echo esc_html( $cta[0] ); ?></a>
			<button type="button" class="cvc-bn-x" aria-label="Ẩn lời nhắc 3 ngày"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
		</div>
	</div>
	<style>
		.cvc-bn{background:#fff7e6;border-bottom:1px solid #f1d29a;color:#3d2a06}
		.cvc-bn-in{max-width:1200px;margin:0 auto;padding:8px 16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:14px;line-height:1.45}
		.cvc-bn-in>i{color:#b45309}
		.cvc-bn-in p{margin:0;flex:1 1 260px;min-width:0}
		.cvc-bn-cta{display:inline-block;background:#123a63;color:#fff;font-weight:700;border-radius:999px;padding:5px 14px;white-space:nowrap;text-decoration:none}
		.cvc-bn-cta:hover{background:#0d2c4b}
		.cvc-bn-x{border:0;background:transparent;color:#7c5a1a;width:32px;height:32px;border-radius:8px;cursor:pointer}
		.cvc-bn-x:hover{background:#f6e3bd}
		.cvc-bn-x:focus-visible,.cvc-bn-cta:focus-visible{outline:2px solid #123a63;outline-offset:2px}
	</style>
	<script>
	(function(){var b=document.getElementById('cvc-bn');if(!b)return;var k=b.getAttribute('data-key');
	try{var t=+localStorage.getItem(k)||0;if(t&&Date.now()-t<3*864e5){b.remove();return;}}catch(e){}
	b.querySelector('.cvc-bn-x').addEventListener('click',function(){try{localStorage.setItem(k,String(Date.now()));}catch(e){}b.remove();});})();
	</script>
	<?php
}
