<?php
/**
 * /dang-ky-chuyen-gia/ – Giáo viên, chuyên gia đăng ký xác minh đáp án cho cộng đồng (14/12/2026, PR5).
 * Nguyên tắc: lợi ích người đăng ký trước (huy hiệu, hồ sơ, tên cạnh đáp án, ghi sổ đóng góp), rồi mới đến việc cần làm.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_in_in   = function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in();
$cvc_in_me   = $cvc_in_in ? cvc_ins_me() : null;
$cvc_in_list = cvc_xp_api( '/api/instructors', array(), 10 * MINUTE_IN_SECONDS );
$cvc_in_fams = array(
	'education'   => 'Giáo dục – đào tạo',
	'health'      => 'Y tế',
	'admin'       => 'Hành chính – văn phòng',
	'justice'     => 'Tư pháp – pháp chế',
	'finance'     => 'Tài chính – kế toán – thuế',
	'agri_forest' => 'Nông nghiệp – tài nguyên – môi trường',
	'culture'     => 'Văn hóa – thể thao – du lịch',
	'it'          => 'Công nghệ thông tin',
);
$cvc_in_sel = (array) ( $cvc_in_me['fields_raw'] ?? array() );
$cvc_in_oth = implode( ', ', array_diff( $cvc_in_sel, array_keys( $cvc_in_fams ) ) );
$cvc_in_st  = array( 'pending' => 'Đang chờ duyệt', 'approved' => 'Đã duyệt – bạn là chuyên gia xác minh', 'rejected' => 'Chưa được duyệt' );

cvc_seo_set_title( 'Đăng ký chuyên gia xác minh – giáo viên đồng hành cùng thí sinh | Công Viên Chức' );
cvc_seo_set_description( 'Giáo viên, người có chuyên môn pháp luật – nghiệp vụ: đăng ký xác minh đáp án các câu thí sinh nhớ lại sau kỳ thi công chức, viên chức. Có hồ sơ chuyên gia và huy hiệu trên bảng tôn vinh.' );
cvc_seo_set_canonical( home_url( '/dang-ky-chuyen-gia/' ) );

get_header();
cvc_honor_css();
?>
<main id="main" class="dz-main">
<div class="dz-wrap space-y-5">
	<style>
	.in-hero{background:var(--hn-paper,#fffdf6);border:1px solid var(--hn-line,#e6d3a3);border-radius:18px;padding:22px 18px;display:grid;gap:10px}
	.in-hero h1{margin:0;font:700 clamp(22px,3.2vw,30px)/1.3 "Noto Serif","Times New Roman",Georgia,serif;color:var(--hn-ink,#2b2115);text-wrap:balance}
	.in-gain{list-style:none;margin:0;padding:0;display:grid;gap:8px}
	.in-gain li{display:grid;grid-template-columns:24px 1fr;gap:8px;line-height:1.55}
	.in-gain li::before{content:"✓";display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:#1d5c3a;color:#fff;font-size:12px;font-weight:800;margin-top:2px}
	.in-gain small{display:block;color:#6b5a3a}
	.in-steps{background:#fff;border:1px solid #e3e8ee;border-radius:14px;padding:12px 16px}
	.in-steps ol{margin:6px 0 0;padding-left:22px;list-style:decimal;line-height:1.6}
	.in-form{display:grid;gap:12px;background:#fff;border:1px solid #e3e8ee;border-radius:16px;padding:18px}
	.in-form label{display:grid;gap:4px;font-size:14px;color:#33404d}
	.in-form input[type=text],.in-form input[type=number],.in-form input[type=tel],.in-form textarea{width:100%;border:1px solid #cdd6df;border-radius:10px;padding:9px 10px;font-size:15px}
	.in-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}
	.in-chips{display:flex;flex-wrap:wrap;gap:6px}.in-chip{display:inline-flex!important;align-items:center;gap:6px!important;border:1px solid #d8c89c;background:#fffaf0;border-radius:999px;padding:5px 10px;font-size:13.5px!important}
	.in-hint{font-size:13px;color:#5c6672;margin:0}.in-st{border-radius:12px;padding:10px 12px;background:#eef7f1;border:1px solid #bfe0cc}
	.in-list{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px}
	.in-list li{background:#fff;border:1px solid #e3e8ee;border-radius:12px;padding:10px 12px}.in-list small{display:block;color:#5c6672}
	</style>

	<section class="in-hero" aria-labelledby="in-h">
		<?php echo cvc_honor_crest( 56 ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG tĩnh. ?>
		<p class="cvc-honor-kicker">Giáo viên · Chuyên gia pháp luật – nghiệp vụ</p>
		<h1 id="in-h">Trở thành chuyên gia xác minh của Công Viên Chức</h1>
		<p>Thí sinh ghi lại câu hỏi nhớ được sau mỗi kỳ thi công chức, viên chức. Bạn giúp đối chiếu đáp án với văn bản pháp luật – để hàng trăm người thi sau ôn đúng.</p>
		<ul class="in-gain">
			<li><span><b>Hồ sơ chuyên gia công khai và huy hiệu “Chuyên gia đã xác minh”</b><small>Hiện trên bảng tôn vinh những người đã đóng góp cho Công Viên Chức và cộng đồng.</small></span></li>
			<li><span><b>Tên bạn cạnh mỗi đáp án bạn xác minh</b><small>“Đáp án đã xác minh – bởi …” trên trang tin tuyển dụng, kèm căn cứ bạn ghi.</small></span></li>
			<li><span><b>Thấy được tác động thật</b><small>Số thí sinh đã xem / ôn kỳ thi có câu bạn xác minh.</small></span></li>
			<li><span><b>Mọi đóng góp được ghi sổ</b><small>Khi Công Viên Chức mở sản phẩm trả phí, chuyên gia đã đóng góp được ưu tiên mời hợp tác sản phẩm chia lợi nhuận (dự kiến).</small></span></li>
		</ul>
	</section>

	<div class="in-steps"><b>Chuyên gia làm gì?</b>
		<ol>
			<li>Mở hàng “Câu cần xác minh” – các câu thí sinh nhớ lại sau kỳ thi, đã được quản trị đăng.</li>
			<li>Ghi đáp án đúng và căn cứ: số văn bản + Điều (VD: Điều 25 Luật Viên chức 2010, sửa đổi 2019). Chỉ dùng văn bản còn hiệu lực.</li>
			<li>Không giới hạn số câu, làm lúc nào tiện. Quản trị có thể sửa / gỡ khi phát hiện sai.</li>
		</ol>
	</div>

	<section aria-labelledby="in-form-h" class="space-y-3" id="dang-ky">
		<p style="margin:0;font-size:13.5px;color:#5c6672">Một tài khoản dùng cho mọi vai trò. <a href="<?php echo esc_url( home_url( '/hop-tac-cung-cong-vien-chuc/' ) ); ?>" style="font-weight:700">Xem cả 3 cách hợp tác ›</a></p>
		<h2 id="in-form-h" class="text-xl font-black"><?php echo $cvc_in_me ? 'Hồ sơ chuyên gia của bạn' : 'Đăng ký chuyên gia'; ?></h2>
		<?php if ( $cvc_in_me ) : ?>
			<p class="in-st"><b><?php echo esc_html( $cvc_in_st[ $cvc_in_me['status'] ] ?? $cvc_in_me['status'] ); ?></b><?php echo 'approved' === $cvc_in_me['status'] ? ' · đã xác minh ' . (int) $cvc_in_me['verified'] . ' câu · <a href="' . esc_url( cvc_ins_url( 'queue' ) ) . '"><b>Mở hàng câu cần xác minh →</b></a>' : ''; ?><?php echo 'rejected' === $cvc_in_me['status'] && ! empty( $cvc_in_me['review_note'] ) ? ' · Lý do: ' . esc_html( (string) $cvc_in_me['review_note'] ) . ' – bổ sung rồi gửi lại.' : ''; ?></p>
		<?php endif; ?>
		<?php if ( ! $cvc_in_in ) : ?>
			<p><a class="cvc-honor-btn" href="<?php echo esc_url( cvc_register_url( cvc_ins_url() . '#dang-ky' ) ); ?>">Tạo tài khoản và đăng ký chuyên gia</a></p>
			<p class="in-hint">Đã có tài khoản? <a href="<?php echo esc_url( cvc_login_url( cvc_ins_url() . '#dang-ky' ) ); ?>"><b>Đăng nhập</b></a> – xong bạn quay lại đúng form này.</p>
		<?php else : ?>
			<form class="in-form" data-in-form>
				<input type="hidden" name="action" value="cvc_ins_apply">
				<input type="hidden" name="n" value="<?php echo esc_attr( wp_create_nonce( 'cvc_ins_apply' ) ); ?>">
				<div class="in-row">
					<label>Họ và tên <input type="text" name="full_name" required minlength="4" maxlength="150" value="<?php echo esc_attr( (string) ( $cvc_in_me['full_name'] ?? '' ) ); ?>"></label>
					<label>Chức danh / học vị <input type="text" name="title" maxlength="150" placeholder="VD: Giáo viên THPT, Thạc sĩ Luật" value="<?php echo esc_attr( (string) ( $cvc_in_me['title'] ?? '' ) ); ?>"></label>
					<label>Nơi công tác <input type="text" name="organization" required minlength="4" maxlength="255" value="<?php echo esc_attr( (string) ( $cvc_in_me['organization'] ?? '' ) ); ?>"></label>
					<label>Số năm kinh nghiệm <input type="number" name="years" min="0" max="60" value="<?php echo esc_attr( null !== ( $cvc_in_me['years'] ?? null ) ? (string) $cvc_in_me['years'] : '' ); ?>"></label>
				</div>
				<fieldset style="border:0;padding:0;margin:0;display:grid;gap:6px"><legend class="in-hint">Lĩnh vực bạn xác minh được</legend>
					<div class="in-chips"><?php foreach ( $cvc_in_fams as $k => $l ) : ?><label class="in-chip"><input type="checkbox" name="fields[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $cvc_in_sel, true ) ); ?>> <?php echo esc_html( $l ); ?></label><?php endforeach; ?></div>
					<label>Lĩnh vực khác (cách nhau dấu phẩy) <input type="text" name="fields_other" maxlength="200" placeholder="VD: Luật Viên chức, Luật Giáo dục" value="<?php echo esc_attr( $cvc_in_oth ); ?>"></label>
				</fieldset>
				<label>Giới thiệu ngắn (hiện trên hồ sơ) <textarea name="bio" rows="3" maxlength="2000"><?php echo esc_textarea( (string) ( $cvc_in_me['bio'] ?? '' ) ); ?></textarea></label>
				<label>Minh chứng chuyên môn (chỉ quản trị xem) <textarea name="evidence" rows="3" required minlength="10" maxlength="2000" placeholder="VD: dạy GDCD 12 năm tại trường …; link trang giới thiệu giáo viên của trường; chứng chỉ…"><?php echo esc_textarea( (string) ( $cvc_in_me['evidence'] ?? '' ) ); ?></textarea></label>
				<div class="in-row">
					<label>Số điện thoại (không bắt buộc, chỉ quản trị xem) <input type="tel" name="phone" maxlength="30" value="<?php echo esc_attr( (string) ( $cvc_in_me['phone'] ?? '' ) ); ?>"></label>
				</div>
				<label class="in-chip" style="justify-self:start"><input type="checkbox" name="is_public" value="1" <?php checked( null === $cvc_in_me || ! empty( $cvc_in_me['is_public'] ) ); ?>> Hiện hồ sơ chuyên gia công khai trên bảng tôn vinh</label>
				<p><button class="cvc-honor-btn" type="submit" style="border:0;cursor:pointer"><?php echo $cvc_in_me ? 'Lưu hồ sơ chuyên gia' : 'Gửi đăng ký & nhận huy hiệu khi được duyệt'; ?></button></p>
				<p class="in-hint" data-in-msg aria-live="polite"></p>
			</form>
			<script>
			(function(){var f=document.querySelector('[data-in-form]');if(!f)return;var m=f.querySelector('[data-in-msg]'),b=f.querySelector('button[type=submit]');
			f.addEventListener('submit',function(e){e.preventDefault();b.disabled=true;m.textContent='Đang gửi...';fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:new FormData(f),credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){m.textContent=(j&&j.data&&j.data.message)||'Chưa gửi được, thử lại sau.';}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';}).finally(function(){b.disabled=false;});});})();
			</script>
		<?php endif; ?>
	</section>

	<?php if ( $cvc_in_list ) : ?>
	<section aria-labelledby="in-list-h" class="space-y-3">
		<h2 id="in-list-h" class="text-xl font-black">Chuyên gia đã tham gia</h2>
		<ul class="in-list">
			<?php foreach ( $cvc_in_list as $x ) : ?>
				<li><b><a href="<?php echo esc_url( cvc_contributor_url( (int) $x['user_id'] ) ); ?>"><?php echo esc_html( (string) $x['full_name'] ); ?></a></b> <span class="cvc-honor-pio">Chuyên gia</span>
					<small><?php echo esc_html( trim( (string) ( $x['title'] ?? '' ) . ' · ' . (string) ( $x['organization'] ?? '' ), ' ·' ) ); ?></small>
					<small><?php echo esc_html( implode( ', ', (array) $x['fields'] ) ); ?><?php echo (int) $x['verified'] > 0 ? ' · đã xác minh ' . (int) $x['verified'] . ' câu' : ''; ?></small></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php endif; ?>
	<?php echo cvc_honor_card( 'md', 'instructor' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
</main>
<?php
get_footer();
