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
$cvc_iq_res = $cvc_iq_ok ? ( new CVC_Api_Client( null, 15 ) )->get( '/api/instructors/queue', array(), cvc_auth_token() ) : array();
$cvc_iq     = ! empty( $cvc_iq_res['ok'] ) ? (array) ( $cvc_iq_res['data']['data'] ?? array() ) : array();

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
	<?php elseif ( ! $cvc_iq ) : ?>
		<div class="dz-panel"><p>Hiện chưa có câu nào cần xác minh. Khi thí sinh gửi chia sẻ và được duyệt, câu mới sẽ xuất hiện ở đây – bạn sẽ thấy ngay khi mở trang. Đã xác minh: <b><?php echo (int) $cvc_iq_me['verified']; ?></b> câu.</p></div>
	<?php else : ?>
		<p class="iq-meta">Đã xác minh: <b><?php echo (int) $cvc_iq_me['verified']; ?></b> câu · còn <?php echo count( $cvc_iq ); ?> câu trong hàng.</p>
		<?php $cvc_iq_n = wp_create_nonce( 'cvc_ins_verify' ); ?>
		<?php foreach ( $cvc_iq as $q ) : ?>
			<article class="iq-q">
				<p class="iq-meta"><?php if ( ! empty( $q['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_recruitment_url( (string) $q['slug'] ) . '#kinh-nghiem-thi' ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) $q['exam'] ); ?></a><?php else : ?><?php echo esc_html( (string) $q['exam'] ); ?><?php endif; ?> · <?php echo esc_html( (string) $q['round'] ); ?><?php echo ! empty( $q['topics'] ) ? ' · chủ đề: ' . esc_html( implode( '; ', array_slice( (array) $q['topics'], 0, 4 ) ) ) : ''; ?></p>
				<p><span class="cvc-xp-lbl">Tái dựng từ trí nhớ</span> <?php echo esc_html( (string) $q['text'] ); ?></p>
				<?php if ( '' !== (string) $q['answer'] ) : ?><p class="iq-meta">Thí sinh nhớ đáp án: <b><?php echo esc_html( (string) $q['answer'] ); ?></b><?php echo ! empty( $q['confidence'] ) ? ' (' . esc_html( (string) $q['confidence'] ) . ')' : ''; ?></p><?php endif; ?>
				<form data-iq-form>
					<input type="hidden" name="action" value="cvc_ins_verify"><input type="hidden" name="n" value="<?php echo esc_attr( $cvc_iq_n ); ?>">
					<input type="hidden" name="experience_id" value="<?php echo (int) $q['experience_id']; ?>"><input type="hidden" name="index" value="<?php echo (int) $q['index']; ?>"><input type="hidden" name="tin" value="<?php echo (int) ( $q['recruitment_id'] ?? 0 ); ?>">
					<label>Đáp án đúng <input type="text" name="answer" required maxlength="500" value="<?php echo esc_attr( (string) $q['answer'] ); ?>"></label>
					<label>Căn cứ (số văn bản + Điều) <input type="text" name="basis" required maxlength="300" placeholder="VD: Khoản 2 Điều 25 Luật Viên chức 2010 (sửa đổi 2019)"></label>
					<label>Ghi chú cho người ôn (không bắt buộc) <textarea name="note" rows="2" maxlength="500"></textarea></label>
					<p><button class="cvc-honor-btn" type="submit" style="border:0;cursor:pointer;padding:9px 16px">Xác minh &amp; ghi tên tôi</button> <span class="iq-meta" data-iq-msg aria-live="polite"></span></p>
				</form>
			</article>
		<?php endforeach; ?>
		<script>
		document.addEventListener('submit',function(e){var f=e.target.closest('[data-iq-form]');if(!f)return;e.preventDefault();var m=f.querySelector('[data-iq-msg]'),b=f.querySelector('button');b.disabled=true;m.textContent='Đang lưu...';
		fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:new FormData(f),credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){if(j&&j.success){f.outerHTML='<p class="iq-done">✓ '+((j.data&&j.data.message)||'Đã xác minh.').replace(/</g,'&lt;')+'</p>';}else{m.textContent=(j&&j.data&&j.data.message)||'Chưa lưu được.';b.disabled=false;}}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';b.disabled=false;});});
		</script>
	<?php endif; ?>
</div>
</main>
<?php
get_footer();
