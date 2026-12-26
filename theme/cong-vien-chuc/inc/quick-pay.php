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
	if ( ! in_array( $type, array( 'exam_pass', 'exam_ticket', 'exam_template' ), true ) || ( 'exam_pass' !== $type && 0 === $id ) ) {
		wp_send_json_error( array( 'message' => 'Gói không hợp lệ.' ), 422 );
	}
	$source = sanitize_key( (string) ( $_POST['source'] ?? '' ) );
	$source = defined( 'CVC_PAYWALL_FEATURES' ) && in_array( $source, CVC_PAYWALL_FEATURES, true ) ? $source : 'exam_practice';
	$back   = wp_validate_redirect( esc_url_raw( wp_unslash( (string) ( $_POST['back'] ?? '' ) ) ), '' );
	$res    = ( new CVC_Order_Service() )->create( array( array( 'type' => $type, 'id' => $id ) ), $token, $source );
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
	if ( $rid > 0 ) {
		$tr = $api->get( '/api/exam-tickets/offer', array_filter( array( 'recruitment_id' => $rid, 'target_code' => '' !== $vt ? $vt : null ) ), $token );
		$t  = $tr['ok'] ? ( $tr['data']['data']['ticket'] ?? null ) : null;
		$tk = ( is_array( $t ) && empty( $t['ended'] ) && empty( $t['owned'] ) && empty( $t['has_pass'] ) ) ? $t : null;
	}
	$money = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' ) . ' ₫';
	$more  = function_exists( 'cvc_paywall_url' ) ? cvc_paywall_url( $feature, $back, 0, $rid, $vt ) : home_url( '/goi-on-thi/' );
	$opts  = array();
	if ( $tk ) {
		$opts[] = array( 'exam_ticket', (int) $tk['ticket_id'], 'Vé kỳ thi này', (int) $tk['price'], (string) $tk['title'] . ' · dùng đến hết ngày thi · ' . (int) $tk['ai_credits'] . ' lượt AI chấm', 'fa-ticket', true );
	}
	foreach ( (array) ( $pl['plans'] ?? array() ) as $p ) {
		$opts[] = array( 'exam_pass', (int) $p['days'], (string) $p['label'], (int) $p['total'], 'Mở mọi tin tuyển dụng · ' . (int) $p['ai_credits'] . ' lượt AI chấm' . ( (int) $p['credit'] > 0 ? ' · đã trừ ' . $money( $p['credit'] ) . ' tiền Vé' : '' ), 90 === (int) $p['days'] ? 'fa-crown' : 'fa-calendar-check', ! $tk && 90 === (int) $p['days'] );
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
	?>
	<div class="qp" id="cvc-qp" hidden role="dialog" aria-modal="true" aria-labelledby="qp-h">
		<div class="qp-dim" data-qp-close></div>
		<div class="qp-box">
			<button type="button" class="qp-x" data-qp-close aria-label="Đóng">×</button>
			<section class="qp-step" data-qp-step="pick">
				<p class="qp-kick"><i class="fa-solid fa-lock-open" aria-hidden="true"></i> Mở khóa để làm tiếp</p>
				<h2 id="qp-h"><?php echo esc_html( (string) ( $a['title'] ?? 'Bạn đã làm xong phần làm thử' ) ); ?></h2>
				<p class="qp-sub"><?php echo esc_html( (string) ( $a['sub'] ?? 'Chọn một gói, quét mã QR là làm tiếp ngay – các câu đã làm được giữ nguyên.' ) ); ?></p>
				<div class="qp-opts">
					<?php foreach ( $opts as $o ) : ?>
						<button type="button" class="qp-opt<?php echo $o[6] ? ' is-best' : ''; ?>" data-qp-buy="<?php echo esc_attr( $o[0] ); ?>" data-qp-id="<?php echo (int) $o[1]; ?>">
							<span class="qp-oico" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( $o[5] ); ?>"></i></span>
							<span class="qp-ot"><b><?php echo esc_html( $o[2] ); ?></b><small><?php echo esc_html( $o[4] ); ?></small></span>
							<span class="qp-op"><?php echo esc_html( $money( $o[3] ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="qp-err" data-qp-err hidden></p>
				<p class="qp-foot"><a href="<?php echo esc_url( $more ); ?>" data-qp-skip>So sánh đầy đủ các gói</a> · Thanh toán VietQR, mở khóa tự động khi tiền về</p>
				<p class="qp-foot"><a href="<?php echo esc_url( $back ); ?>">Để sau – quay lại trang đề</a> · <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Về trang chủ</a></p>
			</section>
			<section class="qp-step" data-qp-step="pay" hidden>
				<p class="qp-kick"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Quét mã để thanh toán</p>
				<div class="qp-cdbox"><small>Thời gian còn lại</small><span class="qp-cd" data-qp-cd>05:00</span></div>
				<div class="qp-pay">
					<div class="qp-qrwrap"><img alt="Mã VietQR thanh toán" data-qp-qr width="260" height="260"><div class="qp-late" data-qp-late hidden><b>Đã quá 5 phút</b><button type="button" data-qp-more>Hiện lại mã QR</button></div></div>
					<?php // 26/12/2026: đang làm bài trên điện thoại thì không quét được mã trên chính màn hình đó - lưu ảnh rồi quét từ thư viện, hoặc chép thông tin. ?>
					<div class="qp-tools">
						<button type="button" class="qp-tool" data-qp-save><i class="fa-solid fa-download" aria-hidden="true"></i> Lưu ảnh QR</button>
						<button type="button" class="qp-tool" data-qp-copyall><i class="fa-regular fa-copy" aria-hidden="true"></i> Sao chép thông tin chuyển khoản</button>
						<p class="qp-mhint">Đang dùng điện thoại? Bấm <b>Lưu ảnh QR</b> → mở app ngân hàng → <b>Quét QR</b> → chọn ảnh vừa lưu (biểu tượng ảnh/thư viện). Số tiền và nội dung tự điền.</p>
					</div>
					<div class="qp-info">
						<dl>
							<div><dt>Ngân hàng</dt><dd data-qp-bank></dd></div>
							<div data-qp-accrow><dt>Số tài khoản</dt><dd><span data-qp-acc></span> <button type="button" data-qp-cp="acc">Sao chép</button></dd></div>
							<div data-qp-namerow><dt>Chủ tài khoản</dt><dd data-qp-name></dd></div>
							<div><dt>Số tiền</dt><dd><span data-qp-amount></span> <button type="button" data-qp-cp="amount">Sao chép</button></dd></div>
							<div class="is-key"><dt>Nội dung</dt><dd><span data-qp-content></span> <button type="button" data-qp-cp="content">Sao chép</button></dd></div>
						</dl>
						<p class="qp-wait"><i class="qp-spin" aria-hidden="true"></i> <span data-qp-msg>Đang chờ bạn chuyển khoản… trang tự cập nhật.</span></p>
						<p class="qp-foot"><a href="#" data-qp-page target="_blank" rel="noopener">Mở trang thanh toán đầy đủ</a> · <a href="#" data-qp-back>Chọn gói khác</a></p>
					</div>
				</div>
			</section>
			<section class="qp-step qp-done" data-qp-step="done" hidden>
				<span class="qp-ok" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
				<h2>Đã mở khóa!</h2>
				<p class="qp-sub">Đang đưa bạn về đề để làm tiếp…</p>
			</section>
		</div>
	</div>
	<style>
	.qp{position:fixed;inset:0;z-index:100000;display:grid;place-items:center;padding:16px}
	.qp[hidden]{display:none}
	.qp-dim{position:absolute;inset:0;background:#071526b3;backdrop-filter:blur(3px)}
	.qp-box{position:relative;width:min(720px,100%);max-height:calc(100vh - 32px);overflow:auto;padding:26px;border-radius:22px;background:#fff;color:#0b2238;box-shadow:0 30px 80px #0008;border-top:3px solid #c99c43}
	.qp-x{position:absolute;right:12px;top:10px;width:36px;height:36px;border-radius:50%;border:0;background:#f1f4f6;font-size:22px;line-height:1;cursor:pointer;color:#344}
	.qp-kick{margin:0;font-size:12.5px;font-weight:bold;letter-spacing:.14em;text-transform:uppercase;color:#9a7428}
	.qp h2{margin:6px 0 4px;font-size:clamp(22px,3vw,28px);font-weight:normal;color:#0b2238}
	.qp-sub{margin:0 0 16px;color:#5a6c79;font-size:15px}
	.qp-opts{display:grid;gap:10px}
	.qp-opt{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px;align-items:center;width:100%;padding:14px 16px;border-radius:16px;border:1.5px solid #dfe6ea;background:#fff;text-align:left;font:inherit;color:inherit;cursor:pointer;transition:transform .2s,border-color .2s,box-shadow .2s}
	.qp-opt:hover,.qp-opt:focus-visible{transform:translateY(-2px);border-color:#c99c43;box-shadow:0 10px 22px #0b22381a;outline:0}
	.qp-opt.is-best{border-color:#c99c43;background:linear-gradient(150deg,#fffaf0,#fff)}
	.qp-oico{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;font-size:18px;color:#e7c879;background:linear-gradient(145deg,#24506d,#0b2238)}
	.qp-opt.is-best .qp-oico{color:#2b1d05;background:linear-gradient(140deg,#f3dea0,#c99c43)}
	.qp-ot{display:grid;gap:2px;min-width:0}.qp-ot b{font-size:17px}.qp-ot small{font-size:13px;color:#5a6c79}
	.qp-op{font-size:20px;white-space:nowrap;color:#0b2238}
	.qp-opt[aria-busy="true"]{opacity:.6;pointer-events:none}
	.qp-err{margin:12px 0 0;padding:10px 12px;border-radius:10px;background:#fff4e8;color:#8a4b00;font-size:14px}
	.qp-foot{margin:14px 0 0;font-size:13.5px;color:#5a6c79}.qp-foot a{color:#126f68;text-decoration:underline}
	.qp-pay{display:grid;grid-template-columns:260px minmax(0,1fr);gap:20px;align-items:start;margin-top:12px}
	.qp-qrwrap{position:relative}.qp-qrwrap img{width:100%;height:auto;border-radius:14px;border:1px solid #e3e7e9;background:#fff}
	.qp-qrwrap.is-late img{filter:blur(6px);opacity:.35}
	.qp-tools{display:grid;gap:8px;margin-top:10px}
	.qp-tool{width:100%;min-height:44px;padding:9px 14px;border-radius:999px;border:1px solid #cfd8dd;background:#f6f8f9;font:inherit;font-size:15px;font-weight:bold;color:#2c3e4a;cursor:pointer}
	.qp-tool:hover{background:#eef3f5}
	.qp-mhint{display:none;margin:2px 0 0;font-size:13px;line-height:1.45;color:#5a6c79}
	@media (max-width:760px),(pointer:coarse){.qp-mhint{display:block}}
	.qp-info dl>div[hidden]{display:none}
	.qp-late{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px}
	.qp-late[hidden]{display:none}
	.qp-late button{border:0;border-radius:10px;padding:9px 14px;font:inherit;font-weight:bold;background:#0e645d;color:#fff;cursor:pointer}
	.qp-cdbox{display:flex;flex-direction:column;align-items:flex-start;gap:6px;margin:12px 0 4px}
	.qp-cdbox small{font-size:12px;font-weight:bold;letter-spacing:.12em;text-transform:uppercase;color:#8a6a2c}
	.qp-cd{font:800 clamp(40px,9vw,75px)/.92 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-variant-numeric:tabular-nums;letter-spacing:-.02em;padding:8px 16px 10px;border-radius:14px;background:linear-gradient(150deg,#0b2238,#17364d);color:#f3dea0;box-shadow:0 10px 24px #0b223840}
	.qp-cd.is-low{color:#ffb4a8;background:linear-gradient(150deg,#5a1212,#8a1f1f)}
	.qp-cd.is-over{font-size:22px;background:#5d6870;color:#fff}
	.qp-info dl{margin:0;display:grid}.qp-info dl>div{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #eef1f3;font-size:14.5px}
	.qp-info dt{color:#5a6c79}.qp-info dd{margin:0;font-weight:bold;text-align:right}
	.qp-info .is-key dd span{font-size:18px;color:#a3360f;letter-spacing:.5px}
	.qp-info dd button{margin-left:6px;font-size:12px;padding:3px 8px;border-radius:8px;border:1px solid #cfd6da;background:#fff;cursor:pointer}
	.qp-wait{display:flex;align-items:center;gap:8px;margin:12px 0 0;font-size:14px;color:#5c4210}
	.qp-spin{width:14px;height:14px;border-radius:50%;border:2px solid currentColor;border-right-color:transparent;animation:qpspin .9s linear infinite}
	@keyframes qpspin{to{transform:rotate(360deg)}}
	.qp-done{text-align:center;padding:20px 0}
	.qp-ok{display:inline-grid;place-items:center;width:64px;height:64px;border-radius:50%;background:#0e645d;color:#fff;font-size:28px}
	@media (max-width:640px){.qp-box{padding:20px 16px}.qp-pay{grid-template-columns:1fr}.qp-qrwrap{max-width:260px;margin:0 auto}.qp-cd{font-size:10vw}}
	@media (prefers-reduced-motion:reduce){.qp *{transition:none!important;animation:none!important}}
	</style>
	<script>
	(function () {
		'use strict';
		var C = <?php echo wp_json_encode( $cfg ); ?>;
		var box = document.getElementById('cvc-qp'); if (!box) { return; }
		var $ = function (s) { return box.querySelector(s); };
		var step = function (n) { box.querySelectorAll('[data-qp-step]').forEach(function (el) { el.hidden = el.getAttribute('data-qp-step') !== n; }); };
		var poll, tick, deadline, opened = false, busy = false, LIMIT = 300000;
		function open() { if (!opened) { <?php echo cvc_pw_beacon_js( $feature, 'qp_open' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> } box.hidden = false; opened = true; document.documentElement.style.overflow = 'hidden'; var b = $('.qp-opt'); if (b) { b.focus(); } }
		function close() { box.hidden = true; document.documentElement.style.overflow = ''; }
		box.querySelectorAll('[data-qp-close]').forEach(function (el) { el.addEventListener('click', close); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) { close(); } });
		document.addEventListener('click', function (e) { var a = e.target.closest && e.target.closest('[data-qp-open]'); if (a) { e.preventDefault(); open(); } });
		function fmt(ms) { var s = Math.max(0, Math.ceil(ms / 1000)); return ('0' + Math.floor(s / 60)).slice(-2) + ':' + ('0' + (s % 60)).slice(-2); }
		function clock() {
			var cd = $('[data-qp-cd]'), left = deadline - Date.now(), late = $('[data-qp-late]'), w = $('.qp-qrwrap');
			if (left > 0) { cd.textContent = fmt(left); cd.className = 'qp-cd' + (left <= 60000 ? ' is-low' : ''); late.hidden = true; w.classList.remove('is-late'); }
			else { cd.textContent = 'Hết giờ'; cd.className = 'qp-cd is-over'; late.hidden = false; w.classList.add('is-late'); $('[data-qp-msg]').textContent = 'Đã chuyển khoản rồi? Cứ để trang mở – tiền về là tự mở khóa.'; }
		}
		$('[data-qp-more]').addEventListener('click', function () { deadline = Date.now() + LIMIT; clock(); });
		$('[data-qp-back]').addEventListener('click', function (e) { e.preventDefault(); clearInterval(tick); clearTimeout(poll); step('pick'); });
		<?php echo function_exists( 'cvc_qr_tools_js' ) ? cvc_qr_tools_js() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		var Q = window.cvcQrTools, cur = {};
		box.querySelectorAll('[data-qp-cp]').forEach(function (b) { b.addEventListener('click', function () { var k = b.getAttribute('data-qp-cp'); var v = k === 'amount' ? String(cur.amount || '') : String(cur[k] || ''); if (v) { Q.copy(v, b); } }); });
		$('[data-qp-copyall]').addEventListener('click', function () { var t = ['Ngân hàng: ' + (cur.bank || '')]; if (cur.acc) { t.push('Số tài khoản: ' + cur.acc); } if (cur.name) { t.push('Chủ tài khoản: ' + cur.name); } t.push('Số tiền: ' + String(cur.amount || ''), 'Nội dung: ' + (cur.content || '')); Q.copy(t.join('\n'), this, 'Đã chép – dán vào app ngân hàng'); });
		$('[data-qp-save]').addEventListener('click', function () { Q.save(this); });
		function paid() { clearInterval(tick); step('done'); setTimeout(function () { location.href = C.back || location.href; }, 1500); }
		function watch(url) {
			fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (res) {
				if (res && res.success && res.data && res.data.status === 'paid') { paid(); return; }
				if (res && res.success && res.data && res.data.received > 0 && res.data.received < res.data.total) { $('[data-qp-msg]').textContent = 'Đã nhận ' + res.data.received.toLocaleString('vi-VN') + ' ₫ – chuyển bổ sung phần còn thiếu với cùng nội dung.'; }
				poll = setTimeout(function () { watch(url); }, 4000);
			}).catch(function () { poll = setTimeout(function () { watch(url); }, 6000); });
		}
		box.querySelectorAll('[data-qp-buy]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (busy) { return; } busy = true; btn.setAttribute('aria-busy', 'true'); var err = $('[data-qp-err]'); err.hidden = true;
				var fd = new FormData(); fd.append('action', 'cvc_qp_order'); fd.append('nonce', C.nonce); fd.append('type', btn.getAttribute('data-qp-buy')); fd.append('id', btn.getAttribute('data-qp-id')); fd.append('source', C.feature); fd.append('back', C.back);
				fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (res) {
					busy = false; btn.removeAttribute('aria-busy');
					if (!res || !res.success) { err.textContent = (res && res.data && res.data.message) || 'Không tạo được đơn, vui lòng thử lại.'; err.hidden = false; return; }
					var d = res.data; if (d.redirect) { location.href = d.redirect; return; }
					$('[data-qp-qr]').src = d.qr; $('[data-qp-amount]').textContent = d.amount.toLocaleString('vi-VN') + ' ₫'; $('[data-qp-content]').textContent = d.content;
					cur = { bank: d.bank, acc: d.account, name: d.name, amount: d.amount, content: d.content };
					$('[data-qp-bank]').textContent = d.bank; $('[data-qp-acc]').textContent = d.account || ''; $('[data-qp-name]').textContent = d.name || '';
					$('[data-qp-accrow]').hidden = !d.account; $('[data-qp-namerow]').hidden = !d.name; $('[data-qp-page]').href = d.page;
					Q.load(C.ajax + '?action=cvc_qr_img&code=' + encodeURIComponent(d.code) + '&nonce=' + C.qrnonce, 'QR-thanh-toan-' + d.code + '.png', d.qr);
					step('pay'); deadline = Date.now() + LIMIT; clock(); clearInterval(tick); tick = setInterval(clock, 1000); clearTimeout(poll); watch(d.status);
				}).catch(function () { busy = false; btn.removeAttribute('aria-busy'); err.textContent = 'Mất kết nối, vui lòng thử lại.'; err.hidden = false; });
			});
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
