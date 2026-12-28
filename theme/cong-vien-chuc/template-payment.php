<?php
/**
 * CÔNG VIÊN CHỨC — THANH TOÁN CHUYỂN KHOẢN VIETQR (SePay, 20/10/2026)
 * URL: /thanh-toan/{mã đơn}/
 * Quét mã QR bằng app ngân hàng → SePay báo biến động số dư → hệ thống tự mở khóa → trang tự chuyển về.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

cvc_require_login();
nocache_headers();
do_action( 'litespeed_control_set_nocache', 'cvc: trang thanh toán theo người dùng' );
cvc_seo_set_noindex();
cvc_seo_set_title( 'Thanh toán chuyển khoản' );

$code  = strtoupper( preg_replace( '/[^0-9A-Za-z]/', '', (string) get_query_var( 'cvc_order_code' ) ) );
$token = cvc_auth_token();
if ( function_exists( 'cvc_billing_nudge_flush' ) ) {
	cvc_billing_nudge_flush(); // 29/12/2026 lời nhắc đơn chưa trả cập nhật ngay
}
$res   = ( new CVC_Api_Client( null, 10 ) )->get( '/api/orders/' . rawurlencode( $code ), array(), $token );
$order = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
$tr    = is_array( $order['transfer'] ?? null ) ? $order['transfer'] : array();
$paid  = 'paid' === ( $order['status'] ?? '' );
$back  = function_exists( 'cvc_pe_buy_back_url' ) ? cvc_pe_buy_back_url() : '';
$done  = '' !== $back ? $back : cvc_order_result_url( 'success', $code );
$money = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' ) . ' ₫';

get_header();
?>
<main id="main" class="dz-main">
<div class="dz-wrap space-y-5" style="max-width:980px">
	<?php cvc_render_notice(); ?>

	<?php if ( ! $res['ok'] ) : ?>
		<div class="dz-panel text-center space-y-3">
			<h1 class="text-xl font-black text-ink">Không tìm thấy đơn hàng</h1>
			<p class="text-sm text-ink-2"><?php echo esc_html( 404 === (int) $res['status'] ? 'Đơn hàng không tồn tại hoặc không thuộc tài khoản của bạn.' : cvc_api_error_message( $res ) ); ?></p>
			<a class="inline-block px-5 py-2.5 bg-acc text-white font-black text-sm rounded-xl" href="<?php echo esc_url( home_url( '/' ) ); ?>">Về trang chủ</a>
		</div>
	<?php elseif ( $paid && function_exists( 'cvc_purchase_success' ) ) : ?>
		<?php cvc_purchase_success( $order, $back ); // 24/12/2026: trang thành công đầy đủ thay vì chuyển sang trang tài liệu ?>
	<?php else : ?>
		<header class="dz-pagehead">
			<p class="dz-kicker">Đơn hàng <?php echo esc_html( $code ); ?></p>
			<h1>Thanh toán chuyển khoản</h1>
			<p>Quét mã QR bằng ứng dụng ngân hàng hoặc ví (VietQR). Hệ thống tự mở khóa ngay khi nhận được tiền — không cần gửi ảnh chụp.</p>
			<span class="dz-rule" aria-hidden="true"></span>
		</header>

		<section class="cvp-status <?php echo $paid ? 'is-paid' : ''; ?>" data-cvp-status aria-live="polite">
			<?php if ( $paid ) : ?>
				<b>✓ Đã thanh toán thành công</b><span>Nội dung đã được mở khóa. <a href="<?php echo esc_url( $done ); ?>">Tiếp tục →</a></span>
			<?php elseif ( 'expired' === ( $order['status'] ?? '' ) ) : // 24/12/2026: đơn chờ quá 24 giờ ?>
				<b>Đơn đã hết hạn sau 24 giờ</b><span>Nếu bạn đã chuyển khoản đúng nội dung, hệ thống vẫn tự mở khóa khi tiền về. Nếu chưa, hãy <a href="<?php echo esc_url( home_url( '/goi-on-thi/' ) ); ?>">chọn lại gói</a> để nhận mã QR mới.</span>
			<?php elseif ( 'pending' !== ( $order['status'] ?? '' ) ) : ?>
				<b>Đơn hàng không còn chờ thanh toán</b><span>Trạng thái: <?php echo esc_html( (string) ( $order['status'] ?? '' ) ); ?></span>
			<?php else : ?>
				<i class="cvp-spin" aria-hidden="true"></i><b data-cvp-title>Đang chờ bạn chuyển khoản…</b>
				<span class="cvp-sub" data-cvp-sub>Vui lòng chuyển khoản trong 5 phút. Trang tự cập nhật, thường 5–30 giây sau khi chuyển.</span>
			<?php endif; ?>
		</section>

		<?php if ( ! $paid && 'pending' === ( $order['status'] ?? '' ) ) : ?>
			<?php if ( $tr ) : ?>
				<div class="cvp-cdbox"><small>Thời gian còn lại để chuyển khoản</small><span class="cvp-cd" data-cvp-cd role="timer" aria-label="Thời gian còn lại để chuyển khoản">05:00</span></div>
				<div class="cvp-grid">
					<section class="dz-card cvp-qr">
						<div class="cvp-qrbox">
						<img src="<?php echo esc_url( (string) $tr['qr_url'] ); ?>" alt="Mã VietQR chuyển <?php echo esc_attr( $money( $tr['amount'] ) ); ?> tới <?php echo esc_attr( (string) $tr['bank'] ); ?>" width="300" height="300" loading="eager">
						<div class="cvp-late" data-cvp-late hidden><p>Đã quá 5 phút</p><button type="button" data-cvp-more>Hiện lại mã QR (thêm 5 phút)</button></div>
						</div>
						<p>Mở app ngân hàng → <b>Quét QR</b>. Số tiền và nội dung đã điền sẵn.</p>
						<?php
						// 26/12/2026: lưu ảnh QR (điện thoại: bảng chia sẻ -> Lưu hình ảnh) + chép cả khối thông tin để dán vào app ngân hàng.
						$cvp_all = implode( "\n", array_filter( array( 'Ngân hàng: ' . (string) $tr['bank'], '' !== (string) $tr['account_number'] ? 'Số tài khoản: ' . (string) $tr['account_number'] : '', '' !== (string) $tr['account_name'] ? 'Chủ tài khoản: ' . (string) $tr['account_name'] : '', 'Số tiền: ' . (int) $tr['amount'], 'Nội dung: ' . (string) $tr['content'] ) ) );
						?>
						<div class="cvp-tools">
							<button type="button" class="cvp-tool" data-cvp-save data-src="<?php echo esc_url( add_query_arg( array( 'action' => 'cvc_qr_img', 'code' => $code, 'nonce' => wp_create_nonce( 'cvc_qr_img' ) ), admin_url( 'admin-ajax.php' ) ) ); ?>" data-name="<?php echo esc_attr( 'QR-thanh-toan-' . $code . '.png' ); ?>" data-raw="<?php echo esc_url( (string) $tr['qr_url'] ); ?>">Lưu ảnh QR</button>
							<button type="button" class="cvp-tool" data-cvp-copyall="<?php echo esc_attr( $cvp_all ); ?>">Sao chép thông tin chuyển khoản</button>
						</div>
						<p class="cvp-mhint">Đang dùng điện thoại? Lưu ảnh QR → mở app ngân hàng → Quét QR → chọn ảnh vừa lưu từ thư viện.</p>
					</section>
					<section class="dz-card cvp-info">
						<h2>Hoặc chuyển khoản thủ công</h2>
						<dl>
							<?php
							$rows = array(
								array( 'Ngân hàng', (string) $tr['bank'], false ),
								array( 'Số tài khoản', (string) $tr['account_number'], true ),
								array( 'Chủ tài khoản', (string) $tr['account_name'], false ),
								array( 'Số tiền', $money( $tr['amount'] ), (string) (int) $tr['amount'] ),
								array( 'Nội dung', (string) $tr['content'], true ),
							);
							foreach ( $rows as $r ) :
								if ( '' === $r[1] ) {
									continue;
								}
								$copy = true === $r[2] ? $r[1] : ( is_string( $r[2] ) ? $r[2] : '' );
								?>
								<div class="<?php echo 'Nội dung' === $r[0] ? 'is-key' : ''; ?>">
									<dt><?php echo esc_html( $r[0] ); ?></dt>
									<dd><span><?php echo esc_html( $r[1] ); ?></span><?php if ( '' !== $copy ) : ?><button type="button" data-cvp-copy="<?php echo esc_attr( $copy ); ?>">Sao chép</button><?php endif; ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
						<p class="cvp-warn">Ghi <b>đúng nội dung <?php echo esc_html( (string) $tr['content'] ); ?></b> và <b>đúng số tiền</b> để hệ thống tự nhận. Chuyển thiếu sẽ chưa mở khóa — chuyển bổ sung phần còn lại với cùng nội dung.</p>
						<?php if ( ! empty( $order['received'] ) && (int) $order['received'] < (int) $tr['amount'] ) : ?>
							<p class="cvp-warn">Đã nhận <?php echo esc_html( $money( $order['received'] ) ); ?> — còn thiếu <?php echo esc_html( $money( (int) $tr['amount'] - (int) $order['received'] ) ); ?>.</p>
						<?php endif; ?>
					</section>
				</div>
			<?php else : ?>
				<div class="dz-panel"><p class="text-sm text-ink-2">Chuyển khoản VietQR đang tạm ngưng.</p></div>
			<?php endif; ?>

			<section class="dz-card cvp-order">
				<h2>Đơn hàng</h2>
				<ul>
					<?php foreach ( (array) ( $order['items'] ?? array() ) as $it ) : ?>
						<li><span><?php echo esc_html( (string) $it['title'] ); ?></span><b><?php echo esc_html( $money( $it['price'] ) ); ?></b></li>
					<?php endforeach; ?>
					<li class="is-total"><span>Tổng cộng</span><b><?php echo esc_html( $money( $order['total_amount'] ?? 0 ) ); ?></b></li>
				</ul>
				<?php if ( ! empty( $order['vnpay_available'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cvc_order_vnpay' ); ?>
						<input type="hidden" name="action" value="cvc_order_vnpay">
						<input type="hidden" name="code" value="<?php echo esc_attr( $code ); ?>">
						<button type="submit" class="cvp-alt">Thanh toán bằng thẻ / VNPay thay thế</button>
					</form>
				<?php endif; ?>
				<p class="cvp-note">Gặp sự cố? Giữ lại biên lai chuyển khoản và liên hệ hỗ trợ kèm mã đơn <b><?php echo esc_html( $code ); ?></b>.</p>
			</section>
		<?php endif; ?>
	<?php endif; ?>
</div>
</main>

<style>
.cvp-status{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px;padding:14px 18px;border-radius:14px;border:1px solid #f0d9a6;background:#fff8e8;color:#5c4210}
.cvp-status b{font-size:16px}.cvp-status span{font-size:14px}
.cvp-status.is-paid{border-color:#bfe5d9;background:#ecf8f4;color:#0e645d}
.cvp-status a{font-weight:bold;text-decoration:underline}
.cvp-cdbox{display:flex;flex-direction:column;align-items:flex-start;gap:8px}
.cvp-cdbox small{font-size:14px;font-weight:bold;letter-spacing:.14em;text-transform:uppercase;color:#8a6a2c}
.cvp-cd{display:block;font:800 clamp(56px,11vw,115px)/.92 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-variant-numeric:tabular-nums;letter-spacing:-.02em;padding:10px 20px 12px;border-radius:18px;
	background:linear-gradient(150deg,#0b2238,#17364d);color:#f3dea0;box-shadow:0 18px 40px #0b223840,inset 0 0 0 2px #c99c4366;text-shadow:0 4px 0 #0006}
.cvp-cd.is-low{color:#ffb4a8;background:linear-gradient(150deg,#5a1212,#8a1f1f);animation:cvpBlink 1s steps(2) infinite}
@keyframes cvpBlink{50%{opacity:.75}}
.cvp-cd.is-over{font-size:clamp(24px,4vw,36px);padding:10px 18px;color:#e6edf2;background:#5d6870;animation:none}
@media (max-width:640px){.cvp-cd{font-size:11vw;padding:8px 14px 10px;border-radius:14px}}
@media (prefers-reduced-motion:reduce){.cvp-cd.is-low{animation:none}}
.cvp-sub{flex-basis:100%}
.cvp-qrbox{position:relative;max-width:300px;margin:0 auto}
.cvp-qrbox.is-late img{filter:blur(6px);opacity:.35}
.cvp-late{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;text-align:center}
.cvp-late[hidden]{display:none}
.cvp-late p{margin:0;font-weight:900;font-size:15px;color:#5c4210}
.cvp-late button{font-weight:800;font-size:14px;padding:9px 14px;border-radius:10px;border:0;background:#0e645d;color:#fff;cursor:pointer}
.cvp-late button:focus-visible{outline:2px solid #0e645d;outline-offset:2px}
.cvp-spin{width:16px;height:16px;border-radius:50%;border:2px solid currentColor;border-right-color:transparent;animation:cvpspin .9s linear infinite}
@keyframes cvpspin{to{transform:rotate(360deg)}}
@media (prefers-reduced-motion:reduce){.cvp-spin{animation:none}}
.cvp-grid{display:grid;grid-template-columns:minmax(0,340px) minmax(0,1fr);gap:16px}
.cvp-qr{text-align:center}.cvp-qr img{width:100%;max-width:300px;height:auto;margin:0 auto;background:#fff;border-radius:10px}
.cvp-qr p{font-size:14px;margin:10px 0 6px}.cvp-dl{font-size:13px;font-weight:bold;color:var(--acc,#0e645d)}
.cvp-tools{display:grid;gap:8px;margin-top:10px}.cvp-tool{width:100%;min-height:44px;padding:9px 14px;border-radius:999px;border:1px solid #cfd8dd;background:#f6f8f9;font:inherit;font-size:15px;font-weight:bold;color:#2c3e4a;cursor:pointer}.cvp-tool:hover{background:#eef3f5}
.cvp-mhint{display:none;font-size:13px!important;color:#5a6c79}@media (max-width:760px),(pointer:coarse){.cvp-mhint{display:block}}
.cvp-info h2,.cvp-order h2{font-size:16px;font-weight:900;margin:0 0 10px}
.cvp-info dl{display:grid;gap:0}.cvp-info dl>div{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid #e3e7e9}
.cvp-info dt{color:#5d6870;font-size:14px;flex-shrink:0}.cvp-info dd{display:flex;align-items:center;gap:8px;font-weight:bold;text-align:right;word-break:break-all;margin:0}
.cvp-info .is-key dd span{font-size:18px;letter-spacing:.5px;color:#a3360f}
.cvp-info button{font-size:12px;font-weight:bold;padding:4px 9px;border-radius:8px;border:1px solid #cfd6da;background:#fff;cursor:pointer;white-space:nowrap}
.cvp-info button:focus-visible,.cvp-alt:focus-visible{outline:2px solid #0e645d;outline-offset:2px}
.cvp-warn{margin:12px 0 0;font-size:13px;padding:9px 11px;border-radius:9px;background:#fff4ef;color:#7a2d0c}
.cvp-order ul{list-style:none;margin:0;padding:0}.cvp-order li{display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-bottom:1px dashed #e3e7e9;font-size:14px}
.cvp-order li b{white-space:nowrap}.cvp-order li.is-total{border-bottom:0;font-size:16px}.cvp-alt{margin-top:12px;font-size:13px;font-weight:bold;padding:8px 12px;border-radius:10px;border:1px solid #cfd6da;background:#fff;cursor:pointer}
.cvp-note{font-size:12px;color:#5d6870;margin-top:10px}
@media (max-width:760px){.cvp-grid{grid-template-columns:1fr}}
</style>
<?php if ( $res['ok'] && ! $paid && 'pending' === ( $order['status'] ?? '' ) ) : ?>
<script>
(function () {
	'use strict';
	var url = <?php echo wp_json_encode( add_query_arg( array( 'action' => 'cvc_order_status', 'code' => $code, 'nonce' => wp_create_nonce( 'cvc_order_status' ) ), admin_url( 'admin-ajax.php' ) ) ); ?>;
	var LIMIT = 5 * 60 * 1000, deadline = Date.now() + LIMIT;
	var cd = document.querySelector('[data-cvp-cd]'), late = document.querySelector('[data-cvp-late]'), qrbox = document.querySelector('.cvp-qrbox');
	var box = document.querySelector('[data-cvp-status]');
	var started = Date.now(), timer;
	<?php echo function_exists( 'cvc_qr_tools_js' ) ? cvc_qr_tools_js() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	(function () { var sv = document.querySelector('[data-cvp-save]'); if (sv) { window.cvcQrTools.load(sv.getAttribute('data-src'), sv.getAttribute('data-name'), sv.getAttribute('data-raw')); sv.addEventListener('click', function () { window.cvcQrTools.save(sv); }); }
		var ca = document.querySelector('[data-cvp-copyall]'); if (ca) { ca.addEventListener('click', function () { window.cvcQrTools.copy(ca.getAttribute('data-cvp-copyall'), ca, 'Đã chép – dán vào app ngân hàng'); }); } })();
	document.querySelectorAll('[data-cvp-copy]').forEach(function (b) {
		b.addEventListener('click', function () {
			var v = b.getAttribute('data-cvp-copy');
			var ok = function () { var t = b.textContent; b.textContent = 'Đã chép'; setTimeout(function () { b.textContent = t; }, 1500); };
			if (navigator.clipboard) { navigator.clipboard.writeText(v).then(ok, function () {}); } else { var i = document.createElement('input'); i.value = v; document.body.appendChild(i); i.select(); try { document.execCommand('copy'); ok(); } catch (e) {} i.remove(); }
		});
	});
	// 24/12/2026: đếm ngược 5 phút. Hết giờ chỉ che mã QR (bấm để hiện lại); đơn vẫn chờ và trang vẫn kiểm tra,
	// để người đã chuyển khoản muộn vẫn được tự mở khóa.
	function fmt(ms) { var s = Math.max(0, Math.ceil(ms / 1000)); return ('0' + Math.floor(s / 60)).slice(-2) + ':' + ('0' + (s % 60)).slice(-2); }
	var SUB0 = 'Vui lòng chuyển khoản trong 5 phút. Trang tự cập nhật, thường 5–30 giây sau khi chuyển.';
	function clock() {
		if (!cd) { return; }
		var left = deadline - Date.now(), sub = box.querySelector('[data-cvp-sub]');
		if (left > 0) {
			cd.textContent = fmt(left);
			cd.className = 'cvp-cd' + (left <= 60000 ? ' is-low' : '');
			if (late && !late.hidden) { late.hidden = true; if (qrbox) { qrbox.classList.remove('is-late'); } if (sub) { sub.textContent = SUB0; } }
		} else if (cd.className.indexOf('is-over') < 0) {
			cd.textContent = 'Hết giờ';
			cd.className = 'cvp-cd is-over';
			if (sub) { sub.textContent = 'Đã chuyển khoản rồi? Cứ để trang mở – tiền về là tự mở khóa. Chưa chuyển thì bấm "Hiện lại mã QR".'; }
			if (late) { late.hidden = false; }
			if (qrbox) { qrbox.classList.add('is-late'); }
		}
	}
	var more = document.querySelector('[data-cvp-more]');
	if (more) { more.addEventListener('click', function () { deadline = Date.now() + LIMIT; clock(); }); }
	clock();
	var clockTimer = setInterval(clock, 1000);
	function paid() {
		clearInterval(clockTimer);
		box.className = 'cvp-status is-paid';
		box.innerHTML = '<b>✓ Đã nhận tiền – đang mở trang xác nhận…</b>';
		document.querySelectorAll('.cvp-grid,.cvp-order').forEach(function (el) { el.hidden = true; });
		setTimeout(function () { location.replace(location.pathname); }, 1200);
	}
	function tick() {
		fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (res) {
			if (res && res.success && res.data) {
				if (res.data.status === 'paid') { paid(); return; }
				var sub = box.querySelector('[data-cvp-sub]');
				if (sub && res.data.received > 0 && res.data.received < res.data.total) {
					sub.textContent = 'Đã nhận ' + res.data.received.toLocaleString('vi-VN') + ' ₫ / ' + res.data.total.toLocaleString('vi-VN') + ' ₫ — chuyển bổ sung phần còn thiếu với cùng nội dung.';
				}
			}
			schedule();
		}).catch(schedule);
	}
	function schedule() {
		var age = Date.now() - started;
		timer = setTimeout(tick, age < 15 * 60 * 1000 ? 4000 : 15000);
	}
	document.addEventListener('visibilitychange', function () { if (!document.hidden) { clearTimeout(timer); tick(); } });
	schedule();
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
