<?php
/**
 * Thanh toán nhanh tại chỗ (24/12/2026): hết phần làm thử -> hộp chọn Vé / gói -> hiện ngay mã QR + đồng hồ 5 phút,
 * không rời trang. Tiền về (SePay) -> mở khóa -> chuyển về trang đề để làm đủ đề (câu đã làm thử được giữ).
 * Dùng: cvc_qp_render( array( 'rid' => ..., 'feature' => ..., 'back' => ..., 'auto' => 'load'|'answered'|'' ) ).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_ajax_cvc_qp_order', 'cvc_qp_ajax_order' );
add_action( 'wp_ajax_nopriv_cvc_qp_order', 'cvc_qp_ajax_order' ); // đăng nhập site là token riêng (cookie), không phải tài khoản WP

/* 24/12/2026: đếm sự kiện phễu thu phí (mở trang Gói ôn thi, mở hộp QR) – gửi bằng sendBeacon, không chặn trang. */
add_action( 'wp_ajax_cvc_pw_event', 'cvc_pw_ajax_event' );
add_action( 'wp_ajax_nopriv_cvc_pw_event', 'cvc_pw_ajax_event' );
function cvc_pw_ajax_event(): void {
	$feature = sanitize_key( (string) ( $_POST['feature'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- chỉ đếm, không đổi dữ liệu người dùng
	$event   = sanitize_key( (string) ( $_POST['event'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $event, array( 'page_view', 'qp_open' ), true ) && '' !== $feature ) {
		( new CVC_Api_Client( null, 4 ) )->post( '/api/paywall/event', array( 'feature' => $feature, 'event' => $event ) );
	}
	wp_send_json_success();
}

/** Mã JS gửi 1 sự kiện phễu. */
function cvc_pw_beacon_js( string $feature, string $event ): string {
	return 'try{var f=new FormData();f.append("action","cvc_pw_event");f.append("feature",' . wp_json_encode( $feature ) . ');f.append("event",' . wp_json_encode( $event ) . ');navigator.sendBeacon(' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',f);}catch(e){}';
}

/** AJAX: tạo đơn rồi trả thông tin chuyển khoản (hoặc link VNPay). */
function cvc_qp_ajax_order(): void {
	check_ajax_referer( 'cvc_qp', 'nonce' );
	nocache_headers();
	$token = cvc_auth_token();
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.' ), 401 );
	}
	$type = sanitize_key( (string) ( $_POST['type'] ?? '' ) );
	$id   = absint( $_POST['id'] ?? 0 );
	// 26/12/2026: sách bán riêng - type document, id = "12" hoặc trọn bộ "12,13" (backend tính giảm giá).
	$doc_ids = 'document' === $type ? array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) wp_unslash( $_POST['id'] ?? '' ) ) ) ) ) ), 0, 6 ) : array();
	if ( 'document' === $type ? ! $doc_ids : ( ! in_array( $type, array( 'exam_pass', 'exam_ticket', 'exam_template' ), true ) || ( 'exam_pass' !== $type && 0 === $id ) ) ) {
		wp_send_json_error( array( 'message' => 'Gói không hợp lệ.' ), 422 );
	}
	$source = sanitize_key( (string) ( $_POST['source'] ?? '' ) );
	$source = function_exists( 'cvc_order_source_ok' ) ? ( cvc_order_source_ok( $source ) ? $source : 'exam_practice' ) : ( defined( 'CVC_PAYWALL_FEATURES' ) && in_array( $source, CVC_PAYWALL_FEATURES, true ) ? $source : 'exam_practice' );
	$back   = wp_validate_redirect( esc_url_raw( wp_unslash( (string) ( $_POST['back'] ?? '' ) ) ), '' );
	$items  = $doc_ids ? array_map( static fn ( $d ) => array( 'type' => 'document', 'id' => $d ), $doc_ids ) : array( array( 'type' => $type, 'id' => $id ) );
	$res    = ( new CVC_Order_Service() )->create( $items, $token, $source );
	if ( ! $res['ok'] ) {
		wp_send_json_error( array( 'message' => ! empty( $res['error'] ) ? (string) $res['error'] : cvc_api_error_message( $res ) ), 422 );
	}
	$d = (array) ( $res['data']['data'] ?? array() );
	if ( '' !== $back ) {
		cvc_remember_buy_back( $back );
	}
	if ( ! empty( $d['payment_url'] ) ) { // chỉ có VNPay
		wp_send_json_success( array( 'redirect' => (string) $d['payment_url'] ) );
	}
	$code = (string) ( $d['order_code'] ?? '' );
	$o    = ( new CVC_Api_Client( null, 10 ) )->get( '/api/orders/' . rawurlencode( $code ), array(), $token );
	$od   = $o['ok'] ? (array) ( $o['data']['data'] ?? array() ) : array();
	$tr   = (array) ( $od['transfer'] ?? array() );
	if ( '' === $code || ! $tr ) {
		wp_send_json_success( array( 'redirect' => '' !== $code ? cvc_payment_url( $code ) : home_url( '/goi-on-thi/' ) ) );
	}
	wp_send_json_success(
		array(
			'code'    => $code,
			'qr'      => (string) ( $tr['qr_url'] ?? '' ),
			'amount'  => (int) ( $tr['amount'] ?? 0 ),
			'content' => (string) ( $tr['content'] ?? '' ),
			'bank'    => (string) ( $tr['bank'] ?? '' ),
			'account' => (string) ( $tr['account_number'] ?? '' ),
			'name'    => (string) ( $tr['account_name'] ?? '' ),
			'page'    => cvc_payment_url( $code ),
			'status'  => add_query_arg( array( 'action' => 'cvc_order_status', 'code' => $code, 'nonce' => wp_create_nonce( 'cvc_order_status' ) ), admin_url( 'admin-ajax.php' ) ),
		)
	);
}

/**
 * Hộp thanh toán nhanh.
 *
 * @param array $a rid (tin), vt (mã vị trí), feature, back (về đâu sau khi trả), auto, title, sub.
 */
function cvc_qp_render( array $a ): void {
	$token = cvc_auth_token();
	if ( null === $token ) {
		return;
	}
	$rid     = (int) ( $a['rid'] ?? 0 );
	$vt      = (string) ( $a['vt'] ?? '' );
	$feature = (string) ( $a['feature'] ?? 'exam_practice' );
	$back    = (string) ( $a['back'] ?? home_url( '/' ) );
	$api     = new CVC_Api_Client( null, 8 );
	$plr     = $api->get( '/api/exam-tickets/plans', array(), $token );
	$pl      = $plr['ok'] ? (array) ( $plr['data']['data'] ?? array() ) : array();
	if ( empty( $pl['payment_ready'] ) ) {
		return;
	}
	$tk = null;
	$excluded = false; // 01/01/2027: tin có giá riêng (Ban QLDA, Đất đai…) – gói 30/90/365 không mở tin này, chỉ chào Vé của tin
	$books = (array) ( $a['books'] ?? array() ); // 26/12/2026: hộp mua sách – chỉ các lựa chọn sách, không kèm gói / Vé
	if ( $rid > 0 && ! $books ) {
		$tr = $api->get( '/api/exam-tickets/offer', array_filter( array( 'recruitment_id' => $rid, 'target_code' => '' !== $vt ? $vt : null ) ), $token );
		$t  = $tr['ok'] ? ( $tr['data']['data']['ticket'] ?? null ) : null;
		$tk = ( is_array( $t ) && empty( $t['ended'] ) && empty( $t['owned'] ) && empty( $t['has_pass'] ) ) ? $t : null;
		$excluded = is_array( $t ) && ! empty( $t['pass_excluded'] );
	}
	$money = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' ) . ' ₫';
	$more  = function_exists( 'cvc_paywall_url' ) ? cvc_paywall_url( $feature, $back, 0, $rid, $vt ) : home_url( '/goi-on-thi/' );
	$opts  = array();
	if ( $tk ) {
		$opts[] = array( 'exam_ticket', (int) $tk['ticket_id'], 'Vé kỳ thi này', (int) $tk['price'], (string) $tk['title'] . ' · dùng đến hết ngày thi · ' . (int) $tk['ai_credits'] . ' lượt AI chấm', 'fa-ticket', true, 'Vé kỳ thi', 'Riêng kỳ thi này · ' . (int) $tk['ai_credits'] . ' lượt AI · đến ngày thi' );
	}
	foreach ( $books as $b ) {
		$opts[] = array( 'document', (string) $b['id'], (string) $b['label'], (int) $b['price'], (string) $b['sub'], (string) ( $b['icon'] ?? 'fa-book' ), ! empty( $b['best'] ), (string) $b['short'], (string) $b['sub'] );
	}
	foreach ( ( $books || $excluded ) ? array() : (array) ( $pl['plans'] ?? array() ) as $p ) {
		$opts[] = array( 'exam_pass', (int) $p['days'], (string) $p['label'], (int) $p['total'], 'Mở mọi tin tuyển dụng · ' . (int) $p['ai_credits'] . ' lượt AI chấm' . ( (int) $p['credit'] > 0 ? ' · đã trừ ' . $money( $p['credit'] ) . ' tiền Vé' : '' ), 90 === (int) $p['days'] ? 'fa-crown' : 'fa-calendar-check', ! $tk && 90 === (int) $p['days'], ( array( 30 => '30 ngày', 90 => 'Gói quý', 365 => 'Gói năm' )[ (int) $p['days'] ] ?? (string) $p['label'] ), 'Mọi tin tuyển dụng · ' . (int) $p['ai_credits'] . ' lượt AI' . ( (int) $p['credit'] > 0 ? ' · đã trừ tiền Vé' : '' ) );
	}
	if ( ! $opts ) {
		return;
	}
	$cfg = array(
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'cvc_qp' ),
		'qrnonce' => wp_create_nonce( 'cvc_qr_img' ),
		'feature' => $feature,
		'back'    => $back,
		'auto'    => (string) ( $a['auto'] ?? '' ),
	);
	/*
	 * 26/12/2026 (v2, ưu tiên điện thoại): bấm một gói là hiện QR ngay; trên bước QR có hàng chip đổi gói (đơn đã tạo
	 * được giữ lại, đổi qua lại không tạo đơn mới); nội dung rút gọn; điện thoại là ngăn kéo từ dưới lên; chuyển khoản
	 * thủ công gói trong mục thu gọn. Mọi đơn đã tạo đều được theo dõi – trả đơn nào cũng tự mở khóa.
	 */
	?>
	<div class="qp" id="cvc-qp" hidden role="dialog" aria-modal="true" aria-labelledby="qp-h">
		<div class="qp-dim" data-qp-close></div>
		<div class="qp-box">
			<span class="qp-grip" aria-hidden="true"></span>
			<button type="button" class="qp-x" data-qp-close aria-label="Đóng">×</button>
			<section class="qp-step" data-qp-step="pick">
				<p class="qp-kick"><i class="fa-solid fa-lock-open" aria-hidden="true"></i> <?php echo esc_html( (string) ( $a['kick'] ?? 'Mở khóa để làm tiếp' ) ); ?></p>
				<h2 id="qp-h"><?php echo esc_html( (string) ( $a['title'] ?? 'Bạn đã làm xong phần làm thử' ) ); ?></h2>
				<p class="qp-sub"><?php echo esc_html( (string) ( $a['sub'] ?? 'Chọn gói → quét QR là học tiếp ngay. Câu đã làm được giữ nguyên.' ) ); ?></p>
				<div class="qp-opts">
					<?php foreach ( $opts as $k => $o ) : ?>
						<button type="button" class="qp-opt<?php echo $o[6] ? ' is-best' : ''; ?>" data-qp-buy="<?php echo esc_attr( $o[0] ); ?>" data-qp-id="<?php echo esc_attr( (string) $o[1] ); ?>" data-qp-k="<?php echo (int) $k; ?>">
							<span class="qp-oico" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( $o[5] ); ?>"></i></span>
							<span class="qp-ot"><b><?php echo esc_html( $o[2] ); ?><?php if ( $o[6] ) : ?> <em>Đề xuất</em><?php endif; ?></b><small><?php echo esc_html( $o[8] ); ?></small></span>
							<span class="qp-op"><?php echo esc_html( $money( $o[3] ) ); ?><i class="fa-solid fa-qrcode" aria-hidden="true"></i></span>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="qp-err" data-qp-err hidden></p>
				<p class="qp-foot"><a href="<?php echo esc_url( $back ); ?>" data-qp-close-link>Để sau</a><?php if ( ! $books ) : ?> · <a href="<?php echo esc_url( $more ); ?>" data-qp-skip>So sánh các gói</a><?php endif; ?> · <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Trang chủ</a></p>
			</section>
			<section class="qp-step" data-qp-step="pay" hidden>
				<div class="qp-payhead">
					<p class="qp-kick"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Quét mã để mở khóa</p>
					<span class="qp-cd" data-qp-cd title="Thời gian giữ mã QR">05:00</span>
				</div>
				<div class="qp-tabs" role="tablist" aria-label="Đổi gói">
					<?php foreach ( $opts as $k => $o ) : ?>
						<button type="button" class="qp-tab<?php echo $o[6] ? ' is-best' : ''; ?>" role="tab" aria-selected="false" data-qp-tab="<?php echo (int) $k; ?>" data-qp-buy-t="<?php echo esc_attr( $o[0] ); ?>" data-qp-id-t="<?php echo esc_attr( (string) $o[1] ); ?>"><b><?php echo esc_html( $o[7] ); ?></b><small><?php echo esc_html( $money( $o[3] ) ); ?></small></button>
					<?php endforeach; ?>
				</div>
				<div class="qp-pay">
					<div class="qp-qrcol">
						<div class="qp-qrwrap"><img alt="Mã VietQR thanh toán" data-qp-qr width="240" height="240"><span class="qp-qrload" data-qp-qrload hidden><i class="qp-spin" aria-hidden="true"></i></span><div class="qp-late" data-qp-late hidden><b>Đã quá 5 phút</b><button type="button" data-qp-more>Hiện lại mã QR</button></div></div>
						<div class="qp-tools">
							<button type="button" class="qp-tool is-main" data-qp-save><i class="fa-solid fa-download" aria-hidden="true"></i> Lưu ảnh QR</button>
							<button type="button" class="qp-tool" data-qp-copyall><i class="fa-regular fa-copy" aria-hidden="true"></i> Sao chép</button>
						</div>
						<p class="qp-mhint">Lưu ảnh → mở app ngân hàng → <b>Quét QR</b> → chọn ảnh. Số tiền, nội dung tự điền.</p>
					</div>
					<div class="qp-info">
						<p class="qp-amt"><small>Số tiền</small><b data-qp-amount></b><button type="button" data-qp-cp="amount">Chép</button></p>
						<p class="qp-amt is-key"><small>Nội dung CK</small><b data-qp-content></b><button type="button" data-qp-cp="content">Chép</button></p>
						<p class="qp-wait"><i class="qp-spin" aria-hidden="true"></i> <span data-qp-msg>Đang chờ chuyển khoản… tự mở khóa khi tiền về.</span></p>
						<details class="qp-manual">
							<summary>Chuyển khoản thủ công</summary>
							<dl>
								<div><dt>Ngân hàng</dt><dd data-qp-bank></dd></div>
								<div data-qp-accrow><dt>Số tài khoản</dt><dd><span data-qp-acc></span> <button type="button" data-qp-cp="acc">Chép</button></dd></div>
								<div data-qp-namerow><dt>Chủ tài khoản</dt><dd data-qp-name></dd></div>
							</dl>
							<p class="qp-warn">Ghi đúng nội dung và số tiền để hệ thống tự nhận.</p>
						</details>
						<p class="qp-err" data-qp-err2 hidden></p>
						<p class="qp-foot"><a href="<?php echo esc_url( $back ); ?>" data-qp-close-link>Để sau</a> · <a href="#" data-qp-page target="_blank" rel="noopener">Trang thanh toán đầy đủ</a></p>
					</div>
				</div>
			</section>
			<section class="qp-step qp-done" data-qp-step="done" hidden>
				<span class="qp-ok" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
				<h2>Đã mở khóa!</h2>
				<p class="qp-sub">Đang đưa bạn về để học tiếp…</p>
			</section>
		</div>
	</div>
	<style>
	.qp{position:fixed;inset:0;z-index:100000;display:grid;place-items:center;padding:16px;font-family:inherit}
	.qp[hidden]{display:none}
	.qp,.qp *,.qp *:before,.qp *:after{box-sizing:border-box}
	.qp-dim{position:absolute;inset:0;background:#071526b3;backdrop-filter:blur(3px)}
	.qp-box{position:relative;width:min(760px,100%);max-height:calc(100vh - 32px);overflow:auto;overscroll-behavior:contain;padding:24px 26px;border-radius:22px;background:#fff;color:#0b2238;box-shadow:0 30px 80px #0008;border-top:3px solid #c99c43}
	.qp-grip{display:none}
	.qp-x{position:absolute;right:12px;top:10px;z-index:2;width:36px;height:36px;border-radius:50%;border:0;background:#f1f4f6;font-size:22px;line-height:1;cursor:pointer;color:#344}
	.qp-kick{margin:0;font-size:12.5px;font-weight:bold;letter-spacing:.12em;text-transform:uppercase;color:#9a7428}
	.qp h2{margin:6px 40px 4px 0;font-size:clamp(20px,3vw,26px);line-height:1.25;font-weight:bold;color:#0b2238}
	.qp-sub{margin:0 0 14px;color:#5a6c79;font-size:14.5px}
	.qp-opts{display:grid;gap:9px}
	.qp-opt{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:12px;align-items:center;width:100%;min-height:64px;padding:11px 14px;border-radius:16px;border:1.5px solid #dfe6ea;background:#fff;text-align:left;font:inherit;color:inherit;cursor:pointer;transition:transform .15s,border-color .15s,box-shadow .15s}
	.qp-opt:hover,.qp-opt:focus-visible{transform:translateY(-1px);border-color:#c99c43;box-shadow:0 8px 20px #0b22381a;outline:0}
	.qp-opt:active{transform:scale(.985)}
	.qp-opt.is-best{border:2px solid #c99c43;background:linear-gradient(150deg,#fff8e6,#fff)}
	.qp-oico{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;font-size:17px;color:#e7c879;background:linear-gradient(145deg,#24506d,#0b2238)}
	.qp-opt.is-best .qp-oico{color:#2b1d05;background:linear-gradient(140deg,#f3dea0,#c99c43)}
	.qp-ot{display:grid;gap:1px;min-width:0}.qp-ot b{font-size:16.5px}.qp-ot small{font-size:13px;color:#5a6c79;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
	.qp-ot em{display:inline-block;margin-left:4px;padding:1px 7px;border-radius:99px;font-size:11px;font-style:normal;font-weight:bold;vertical-align:2px;color:#fff;background:#d7192d}
	.qp-op{display:flex;align-items:center;gap:8px;font-size:18px;font-weight:bold;white-space:nowrap;color:#0b2238}
	.qp-op i{display:grid;place-items:center;width:30px;height:30px;border-radius:9px;font-size:14px;color:#fff;background:#0e645d}
	.qp-opt.is-best .qp-op i{background:#d7192d}
	.qp-opt[aria-busy="true"]{opacity:.6;pointer-events:none}
	.qp-err{margin:10px 0 0;padding:9px 12px;border-radius:10px;background:#fff4e8;color:#8a4b00;font-size:14px}
	.qp-foot{margin:12px 0 0;font-size:13.5px;color:#5a6c79}.qp-foot a{color:#126f68;text-decoration:underline}
	.qp-payhead{display:flex;align-items:center;gap:10px;margin-right:44px}
	.qp-cd{margin-left:auto;padding:4px 10px;border-radius:99px;font:bold 14px/1.3 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-variant-numeric:tabular-nums;color:#f3dea0;background:#0b2238}
	.qp-cd.is-low{color:#fff;background:#b42318}.qp-cd.is-over{color:#fff;background:#5d6870}
	.qp-tabs{display:flex;gap:8px;margin:12px 0 14px;overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch;padding-bottom:2px}
	.qp-tabs::-webkit-scrollbar{display:none}
	.qp-tab{flex:1 0 auto;min-width:88px;display:grid;gap:1px;justify-items:center;padding:8px 12px;border-radius:13px;border:1.5px solid #dfe6ea;background:#f7f9fa;font:inherit;color:#2c3e4a;cursor:pointer;line-height:1.2}
	.qp-tab b{font-size:14px}.qp-tab small{font-size:12.5px;color:#5a6c79}
	.qp-tab.is-best:not([aria-selected="true"]){border-color:#e7c879}
	.qp-tab[aria-selected="true"]{border-color:#0b2238;background:#0b2238;color:#fff;box-shadow:0 6px 14px #0b223833}
	.qp-tab[aria-selected="true"] small{color:#f3dea0}
	.qp-tab[aria-busy="true"]{opacity:.6}
	.qp-pay{display:grid;grid-template-columns:250px minmax(0,1fr);gap:22px;align-items:start}
	.qp-qrwrap{position:relative;aspect-ratio:1;max-width:250px}.qp-qrwrap img{display:block;width:100%;height:100%;object-fit:contain;border-radius:14px;border:1px solid #e3e7e9;background:#fff}
	.qp-qrwrap.is-late img{filter:blur(6px);opacity:.35}
	.qp-qrload{position:absolute;inset:0;display:grid;place-items:center;border-radius:14px;background:#ffffffcc;color:#0b2238}.qp-qrload[hidden]{display:none}
	.qp-tools{display:grid;grid-template-columns:1.2fr 1fr;gap:8px;margin-top:10px}
	.qp-tool{min-height:46px;padding:8px 10px;border-radius:12px;border:1px solid #cfd8dd;background:#f6f8f9;font:inherit;font-size:15px;font-weight:bold;color:#2c3e4a;cursor:pointer;white-space:nowrap}
	.qp-tool.is-main{color:#fff;border-color:#0e645d;background:#0e645d}
	.qp-mhint{display:none;margin:8px 0 0;font-size:12.5px;line-height:1.4;color:#5a6c79;text-align:center}
	@media (max-width:760px),(pointer:coarse){.qp-mhint{display:block}}
	.qp-amt{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;column-gap:10px;margin:0 0 8px;padding:10px 12px;border-radius:12px;background:#f5f8f9;border:1px solid #e6ecef}
	.qp-amt small{grid-column:1/-1;font-size:12px;color:#5a6c79}
	.qp-amt b{font-size:22px;letter-spacing:.2px;overflow-wrap:anywhere}
	.qp-amt.is-key b{font-size:19px;color:#a3360f}
	.qp-amt button,.qp-manual dd button{padding:6px 12px;border-radius:9px;border:1px solid #cfd6da;background:#fff;font:inherit;font-size:13px;font-weight:bold;cursor:pointer}
	.qp-wait{display:flex;align-items:center;gap:8px;margin:4px 0 10px;font-size:13.5px;color:#5c4210}
	.qp-spin{display:inline-block;width:14px;height:14px;flex:none;border-radius:50%;border:2px solid currentColor;border-right-color:transparent;animation:qpspin .9s linear infinite}
	.qp-qrload .qp-spin{width:26px;height:26px;border-width:3px}
	@keyframes qpspin{to{transform:rotate(360deg)}}
	.qp-manual{border:1px solid #e6ecef;border-radius:12px;padding:0 12px}
	.qp-manual summary{cursor:pointer;padding:10px 0;font-size:14px;font-weight:bold;color:#24506d}
	.qp-manual dl{margin:0 0 6px;display:grid}.qp-manual dl>div{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:7px 0;border-top:1px solid #eef1f3;font-size:14px}
	.qp-manual dl>div[hidden]{display:none}
	.qp-manual dt{color:#5a6c79}.qp-manual dd{margin:0;font-weight:bold;text-align:right}
	.qp-warn{margin:0 0 10px;font-size:12.5px;color:#8a4b00}
	.qp-late{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px}
	.qp-late[hidden]{display:none}
	.qp-late button{border:0;border-radius:10px;padding:9px 14px;font:inherit;font-weight:bold;background:#0e645d;color:#fff;cursor:pointer}
	.qp-done{text-align:center;padding:20px 0}
	.qp-ok{display:inline-grid;place-items:center;width:64px;height:64px;border-radius:50%;background:#0e645d;color:#fff;font-size:28px}
	@media (max-width:640px){
		.qp{place-items:end center;padding:0}
		.qp-box{width:100%;max-height:94vh;max-height:94dvh;padding:14px 14px calc(14px + env(safe-area-inset-bottom,0px));border-radius:20px 20px 0 0;border-top-width:0;animation:qpup .22s ease-out}
		.qp-grip{display:block;width:42px;height:5px;margin:0 auto 10px;border-radius:5px;background:#d3d9de}
		.qp-x{top:12px;right:10px;width:34px;height:34px}
		.qp h2{font-size:19px}
		.qp-sub{font-size:13.5px;margin-bottom:12px}
		.qp-pay{grid-template-columns:1fr;gap:12px}
		.qp-qrcol{display:grid;justify-items:center}
		.qp-qrwrap{width:min(230px,62vw)}
		.qp-tools{width:100%}
		.qp-amt{padding:8px 12px}.qp-amt b{font-size:20px}.qp-amt.is-key b{font-size:17px}
		.qp-tabs{margin:10px -14px 12px;padding:0 14px 2px}
		.qp-tab{min-width:84px;padding:7px 10px}
	}
	@keyframes qpup{from{transform:translateY(40px);opacity:.6}to{transform:none;opacity:1}}
	@media (prefers-reduced-motion:reduce){.qp *{transition:none!important;animation:none!important}}
	</style>
	<script>
	(function () {
		'use strict';
		var C = <?php echo wp_json_encode( $cfg ); ?>;
		var box = document.getElementById('cvc-qp'); if (!box) { return; }
		var $ = function (s) { return box.querySelector(s); };
		var step = function (n) { box.querySelectorAll('[data-qp-step]').forEach(function (el) { el.hidden = el.getAttribute('data-qp-step') !== n; }); box.querySelector('.qp-box').scrollTop = 0; };
		var tick, deadline, opened = false, busy = false, LIMIT = 300000, orders = {}, curKey = null, pollT = null;
		function open() { if (!opened) { <?php echo cvc_pw_beacon_js( $feature, 'qp_open' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> } box.hidden = false; opened = true; document.documentElement.style.overflow = 'hidden'; var b = $('.qp-opt.is-best') || $('.qp-opt'); if (b) { b.focus({ preventScroll: true }); } }
		function close() { box.hidden = true; document.documentElement.style.overflow = ''; }
		box.querySelectorAll('[data-qp-close]').forEach(function (el) { el.addEventListener('click', close); });
		box.querySelectorAll('[data-qp-close-link]').forEach(function (a) { a.addEventListener('click', function (e) { if (a.href.split('#')[0] === location.href.split('#')[0]) { e.preventDefault(); close(); } }); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) { close(); } });
		document.addEventListener('click', function (e) { var a = e.target.closest && e.target.closest('[data-qp-open]'); if (a) { e.preventDefault(); if (a.getAttribute('data-qp-src')) { C.feature = a.getAttribute('data-qp-src'); } open(); } });
		function fmt(ms) { var s = Math.max(0, Math.ceil(ms / 1000)); return ('0' + Math.floor(s / 60)).slice(-2) + ':' + ('0' + (s % 60)).slice(-2); }
		function clock() {
			var cd = $('[data-qp-cd]'), left = deadline - Date.now(), late = $('[data-qp-late]'), w = $('.qp-qrwrap');
			if (left > 0) { cd.textContent = fmt(left); cd.className = 'qp-cd' + (left <= 60000 ? ' is-low' : ''); late.hidden = true; w.classList.remove('is-late'); }
			else { cd.textContent = 'Hết giờ'; cd.className = 'qp-cd is-over'; late.hidden = false; w.classList.add('is-late'); $('[data-qp-msg]').textContent = 'Đã chuyển khoản? Cứ để trang mở – tiền về là tự mở khóa.'; }
		}
		$('[data-qp-more]').addEventListener('click', function () { deadline = Date.now() + LIMIT; clock(); });
		<?php echo function_exists( 'cvc_qr_tools_js' ) ? cvc_qr_tools_js() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		var Q = window.cvcQrTools, cur = {};
		box.querySelectorAll('[data-qp-cp]').forEach(function (b) { b.addEventListener('click', function () { var k = b.getAttribute('data-qp-cp'); var v = String(cur[k] || ''); if (v) { Q.copy(v, b, 'Đã chép'); } }); });
		$('[data-qp-copyall]').addEventListener('click', function () { var t = ['Ngân hàng: ' + (cur.bank || '')]; if (cur.acc) { t.push('Số tài khoản: ' + cur.acc); } if (cur.name) { t.push('Chủ tài khoản: ' + cur.name); } t.push('Số tiền: ' + String(cur.amount || ''), 'Nội dung: ' + (cur.content || '')); Q.copy(t.join('\n'), this, 'Đã chép'); });
		$('[data-qp-save]').addEventListener('click', function () { Q.save(this); });
		function paid() { clearInterval(tick); clearTimeout(pollT); step('done'); setTimeout(function () { location.href = C.back || location.href; }, 1500); }
		// Theo dõi MỌI đơn đã tạo trong hộp (khách có thể quét mã gói trước rồi mới đổi gói).
		function poll() {
			var keys = Object.keys(orders); if (!keys.length || box.hidden && !opened) { return; }
			Promise.all(keys.map(function (k) { return fetch(orders[k].status, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (res) { return { k: k, d: res && res.success ? res.data : null }; }).catch(function () { return { k: k, d: null }; }); })).then(function (list) {
				for (var i = 0; i < list.length; i++) { if (list[i].d && list[i].d.status === 'paid') { paid(); return; } }
				var me = list.filter(function (x) { return x.k === curKey && x.d; })[0];
				if (me && me.d.received > 0 && me.d.received < me.d.total) { $('[data-qp-msg]').textContent = 'Đã nhận ' + me.d.received.toLocaleString('vi-VN') + ' ₫ – chuyển thêm phần còn thiếu, cùng nội dung.'; }
				pollT = setTimeout(poll, 4000);
			});
		}
		function show(k) {
			var d = orders[k]; curKey = k; cur = { bank: d.bank, acc: d.account, name: d.name, amount: d.amount, content: d.content };
			var img = $('[data-qp-qr]'), ld = $('[data-qp-qrload]'); ld.hidden = false; img.onload = function () { ld.hidden = true; }; img.onerror = function () { ld.hidden = true; }; img.src = d.qr;
			$('[data-qp-amount]').textContent = d.amount.toLocaleString('vi-VN') + ' ₫'; $('[data-qp-content]').textContent = d.content;
			$('[data-qp-bank]').textContent = d.bank; $('[data-qp-acc]').textContent = d.account || ''; $('[data-qp-name]').textContent = d.name || '';
			$('[data-qp-accrow]').hidden = !d.account; $('[data-qp-namerow]').hidden = !d.name; $('[data-qp-page]').href = d.page;
			$('[data-qp-msg]').textContent = 'Đang chờ chuyển khoản… tự mở khóa khi tiền về.';
			box.querySelectorAll('[data-qp-tab]').forEach(function (t) { var on = t.getAttribute('data-qp-tab') === String(k); t.setAttribute('aria-selected', on ? 'true' : 'false'); if (on && t.scrollIntoView) { t.scrollIntoView({ block: 'nearest', inline: 'center' }); } });
			Q.load(C.ajax + '?action=cvc_qr_img&code=' + encodeURIComponent(d.code), 'QR-thanh-toan-' + d.code + '.png', d.qr);
			deadline = Date.now() + LIMIT; clock(); clearInterval(tick); tick = setInterval(clock, 1000);
			if (!pollT) { pollT = setTimeout(poll, 3000); }
		}
		function buy(k, type, id, btn, errEl) {
			if (orders[k]) { step('pay'); show(k); return; }
			if (busy) { return; } busy = true; if (btn) { btn.setAttribute('aria-busy', 'true'); } errEl.hidden = true;
			var fd = new FormData(); fd.append('action', 'cvc_qp_order'); fd.append('nonce', C.nonce); fd.append('type', type); fd.append('id', id); fd.append('source', C.feature); fd.append('back', C.back);
			fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (res) {
				busy = false; if (btn) { btn.removeAttribute('aria-busy'); }
				if (!res || !res.success) { errEl.textContent = (res && res.data && res.data.message) || 'Chưa tạo được đơn, vui lòng thử lại.'; errEl.hidden = false; return; }
				var d = res.data; if (d.redirect) { location.href = d.redirect; return; }
				orders[k] = d; step('pay'); show(k);
			}).catch(function () { busy = false; if (btn) { btn.removeAttribute('aria-busy'); } errEl.textContent = 'Mất kết nối, vui lòng thử lại.'; errEl.hidden = false; });
		}
		box.querySelectorAll('[data-qp-buy]').forEach(function (b) { b.addEventListener('click', function () { buy(b.getAttribute('data-qp-k'), b.getAttribute('data-qp-buy'), b.getAttribute('data-qp-id'), b, $('[data-qp-err]')); }); });
		box.querySelectorAll('[data-qp-tab]').forEach(function (t) { t.addEventListener('click', function () { var k = t.getAttribute('data-qp-tab'); if (k === String(curKey)) { return; } buy(k, t.getAttribute('data-qp-buy-t'), t.getAttribute('data-qp-id-t'), t, $('[data-qp-err2]')); }); });
		// Trang /goi-on-thi/: bấm "Chọn gói…" là mở thẳng bước QR của gói đó (không qua trang thanh toán), vẫn đổi gói được.
		document.addEventListener('submit', function (e) {
			var f = e.target; if (!f || !f.querySelector) { return; }
			var act = f.querySelector('input[name="action"]'), ty = f.querySelector('input[name="type"]'), idf = f.querySelector('input[name="id"]');
			if (!act || act.value !== 'cvc_exam_buy' || !ty || !idf) { return; }
			var tab = box.querySelector('[data-qp-buy-t="' + ty.value + '"][data-qp-id-t="' + idf.value + '"]'); if (!tab) { return; }
			e.preventDefault(); open(); step('pay'); $('[data-qp-qrload]').hidden = false; $('[data-qp-amount]').textContent = '…'; $('[data-qp-content]').textContent = '…';
			box.querySelectorAll('[data-qp-tab]').forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
			buy(tab.getAttribute('data-qp-tab'), ty.value, idf.value, tab, $('[data-qp-err2]'));
		});
		if (C.auto === 'load') { open(); }
		if (C.auto === 'answered') {
			var el = document.getElementById('sx-sideAnswered'), total = <?php echo (int) ( $a['total'] ?? 0 ); ?>;
			if (el && total > 0) { var chk = function () { if (!opened && parseInt(el.textContent, 10) >= total) { setTimeout(open, 900); } }; new MutationObserver(chk).observe(el, { childList: true, characterData: true, subtree: true }); chk(); }
		}
	})();
	</script>
	<?php
}
