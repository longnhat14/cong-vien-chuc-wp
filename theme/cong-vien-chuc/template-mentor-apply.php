<?php
/**
 * /dang-ky-giao-vien-gop-y/ – giáo viên đăng ký góp ý bài tập giảng (23/12/2026, M1).
 * Nguyên tắc: nói rõ giáo viên được gì (thu nhập mỗi lượt, làm lúc rảnh), việc cần làm, rồi mới đến biểu mẫu.
 * Chưa mở bán cho người tập → noindex.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_mt_in    = function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in();
$cvc_mt_me    = $cvc_mt_in ? cvc_mt_me() : null;
$cvc_mt_t     = cvc_mt_terms();
$cvc_mt_share = (int) ( $cvc_mt_t['teacher_share'] ?? 70 );
$cvc_mt_tiers = (array) ( $cvc_mt_t['tiers'] ?? array() );
$cvc_mt_subs  = (array) ( $cvc_mt_t['subjects'] ?? array() );
$cvc_mt_st    = array( 'pending' => 'Đang chờ quản trị kiểm minh chứng', 'active' => 'Đã duyệt – đang nhận lượt góp ý', 'paused' => 'Đang tạm dừng nhận lượt mới', 'rejected' => 'Chưa được duyệt' );
$cvc_mt_money = static function ( int $v ): string {
	return number_format( $v, 0, ',', '.' ) . ' ₫';
};

cvc_seo_set_title( 'Đăng ký giáo viên góp ý bài tập giảng – nhận thu nhập theo lượt | Công Viên Chức' );
cvc_seo_set_description( 'Giáo viên cốt cán, giáo viên đúng bộ môn: chấm video tập giảng hoặc gọi 1-1 góp ý cho người ôn thi viên chức giáo viên vòng thực hành, nhận thu nhập theo từng lượt.' );
cvc_seo_set_canonical( cvc_mt_url() );
cvc_seo_set_noindex( true );

get_header();
?>
<main id="main" class="dz-main">
<div class="dz-wrap space-y-5 mt">
	<style>
	.mt{--mt-ink:#14365a;--mt-line:#dfe5ec;--mt-mute:#5c6672;--mt-ok:#1d5c3a;--mt-gold:#c9a05a}
	.mt-hero{background:#fbfaf6;border:1px solid #e8dcc0;border-radius:18px;padding:22px 18px;display:grid;gap:10px}
	.mt-hero h1{margin:0;font:700 clamp(22px,3.2vw,30px)/1.3 "Noto Serif",Georgia,serif;color:var(--mt-ink);text-wrap:balance}
	.mt-gain{list-style:none;margin:0;padding:0;display:grid;gap:8px}
	.mt-gain li{display:grid;grid-template-columns:24px 1fr;gap:8px;line-height:1.55}
	.mt-gain li::before{content:"✓";display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:var(--mt-ok);color:#fff;font-size:12px;font-weight:800;margin-top:2px}
	.mt-gain small{display:block;color:var(--mt-mute)}
	.mt-tbl-wrap{overflow-x:auto}.mt-tbl{width:100%;border-collapse:collapse;font-size:14.5px;font-variant-numeric:tabular-nums;background:#fff}
	.mt-tbl th,.mt-tbl td{padding:8px 10px;border-bottom:1px solid var(--mt-line);text-align:left;vertical-align:top}.mt-tbl th{background:#f3f6fa;color:var(--mt-ink);font-size:13px}
	.mt-tbl td b{color:var(--mt-ok)}
	.mt-box{background:#fff;border:1px solid var(--mt-line);border-radius:14px;padding:14px 16px}
	.mt-box ol{margin:6px 0 0;padding-left:22px;list-style:decimal;line-height:1.6}
	.mt-form{display:grid;gap:12px;background:#fff;border:1px solid var(--mt-line);border-radius:16px;padding:18px}
	.mt-form label{display:grid;gap:4px;font-size:14px;color:#33404d}
	.mt-form input[type=text],.mt-form input[type=email],.mt-form input[type=url],.mt-form textarea,.mt-form select{width:100%;border:1px solid #cdd6df;border-radius:10px;padding:9px 10px;font-size:15px;background:#fff}
	.mt-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}
	.mt-chips{display:flex;flex-wrap:wrap;gap:6px}.mt-chip{display:inline-flex!important;align-items:center;gap:6px!important;border:1px solid #d8dfe7;background:#f8fafc;border-radius:999px;padding:5px 10px;font-size:13.5px!important}
	.mt-hint{font-size:13px;color:var(--mt-mute);margin:0}.mt-st{border-radius:12px;padding:10px 12px;background:#eef7f1;border:1px solid #bfe0cc}
	.mt-btn{display:inline-block;border:0;cursor:pointer;background:var(--mt-ink);color:#fff;font-weight:700;border-radius:12px;padding:11px 18px;text-decoration:none}
	.mt fieldset{border:0;padding:0;margin:0;display:grid;gap:6px}
	</style>

	<section class="mt-hero" aria-labelledby="mt-h">
		<p class="mt-hint" style="font-weight:800;letter-spacing:.08em;color:#7a5a1e">DÀNH CHO GIÁO VIÊN ĐANG DẠY</p>
		<h1 id="mt-h">Góp ý bài tập giảng cho người ôn thi viên chức giáo viên – nhận thu nhập theo từng lượt</h1>
		<p>Người ôn thi vòng thực hành giảng dạy tập giảng 30 phút trên <a href="<?php echo esc_url( function_exists( 'cvc_tp_url' ) ? cvc_tp_url() : home_url( '/phong-tap-giang/' ) ); ?>">Phòng tập giảng</a>. Họ trả phí để được một giáo viên thật xem bài và chỉ ra chỗ cần sửa.</p>
		<ul class="mt-gain">
			<li><span><b>Nhận <?php echo (int) $cvc_mt_share; ?>% giá mỗi lượt</b><small>Bảng dưới là số tiền bạn nhận mỗi lượt, trước thuế thu nhập cá nhân (nếu phải khấu trừ theo quy định).</small></span></li>
			<li><span><b>Làm lúc rảnh</b><small>Chấm video: tự chọn lượt muốn nhận, hạn <?php echo (int) ( $cvc_mt_t['review_hours'] ?? 48 ); ?> giờ. Gọi 1-1: chỉ mở những khung giờ bạn chọn.</small></span></li>
			<li><span><b>Khung nhận xét có sẵn</b><small>7 nhóm của phiếu tập giảng, ghi chú theo mốc thời gian video, 3 việc cần sửa – không phải tự soạn mẫu.</small></span></li>
			<li><span><b>Hạng cao nhận được cả lượt hạng thấp hơn</b><small>Giáo viên cốt cán nhận được lượt của mọi hạng, đúng môn của mình.</small></span></li>
		</ul>
	</section>

	<?php if ( ! empty( $cvc_mt_t['prices'] ) ) : ?>
	<section aria-labelledby="mt-price-h" class="space-y-2">
		<h2 id="mt-price-h" class="text-xl font-black">Giá mỗi lượt và phần giáo viên nhận</h2>
		<div class="mt-tbl-wrap"><table class="mt-tbl"><thead><tr><th>Hạng</th><th>Điều kiện</th><th>Chấm video</th><th>Gọi 1-1 (60 phút)</th></tr></thead><tbody>
		<?php foreach ( $cvc_mt_tiers as $k => $tier ) : ?>
			<?php $pa = (int) ( $cvc_mt_t['prices']['async'][ $k ] ?? 0 ); $pl = (int) ( $cvc_mt_t['prices']['live'][ $k ] ?? 0 ); ?>
			<tr><td><?php echo esc_html( (string) $tier['label'] ); ?></td><td><?php echo esc_html( (string) $tier['need'] ); ?></td>
				<td><?php echo esc_html( $cvc_mt_money( $pa ) ); ?><br>bạn nhận <b><?php echo esc_html( $cvc_mt_money( (int) round( $pa * $cvc_mt_share / 100 ) ) ); ?></b></td>
				<td><?php echo esc_html( $cvc_mt_money( $pl ) ); ?><br>bạn nhận <b><?php echo esc_html( $cvc_mt_money( (int) round( $pl * $cvc_mt_share / 100 ) ) ); ?></b></td></tr>
		<?php endforeach; ?>
		</tbody></table></div>
		<p class="mt-hint">Thu nhập trả hàng tháng bằng chuyển khoản. Công Viên Chức thu tiền của người tập và chịu trách nhiệm hoàn tiền khi lượt không được thực hiện.</p>
	</section>
	<?php endif; ?>

	<div class="mt-box"><b>Hai hình thức góp ý</b>
		<ol>
			<li><b>Chấm video:</b> người tập cấp quyền xem video trên Google Drive cho đúng email Google của bạn (không tải về được). Bạn xem, điền khung nhận xét trên Công Viên Chức; xong thì người tập thu hồi quyền xem.</li>
			<li><b>Gọi 1-1 (60 phút):</b> người tập đặt một khung giờ bạn mở, gặp nhau qua phòng Google Meet / Zoom cố định của bạn. Người tập giảng thử, bạn góp ý trực tiếp, sau buổi điền khung nhận xét trong 24 giờ. Không ghi hình nếu một bên không đồng ý.</li>
		</ol>
		<p class="mt-hint" style="margin-top:6px">Không chia sẻ đề thi, không nhận "chạy điểm", không liên hệ người tập ngoài nền tảng để thu tiền riêng – vi phạm sẽ bị dừng hợp tác.</p>
	</div>

	<section aria-labelledby="mt-form-h" class="space-y-3" id="dang-ky">
		<h2 id="mt-form-h" class="text-xl font-black"><?php echo $cvc_mt_me ? 'Hồ sơ giáo viên góp ý của bạn' : 'Đăng ký giáo viên góp ý'; ?></h2>
		<?php if ( $cvc_mt_me ) : ?>
			<p class="mt-st"><b><?php echo esc_html( $cvc_mt_st[ $cvc_mt_me['status'] ] ?? $cvc_mt_me['status'] ); ?></b><?php echo ! empty( $cvc_mt_me['tier_label'] ) && 'active' === $cvc_mt_me['status'] ? ' · hạng: ' . esc_html( (string) $cvc_mt_me['tier_label'] ) : ''; ?><?php echo ! empty( $cvc_mt_me['review_note'] ) && in_array( $cvc_mt_me['status'], array( 'rejected', 'paused' ), true ) ? ' · Ghi chú: ' . esc_html( (string) $cvc_mt_me['review_note'] ) : ''; ?></p>
			<p class="mt-hint">Đổi hạng, môn, cấp, email Google hoặc đường dẫn phòng họp sẽ đưa hồ sơ về trạng thái chờ duyệt lại.</p>
		<?php endif; ?>
		<?php if ( ! $cvc_mt_in ) : ?>
			<p><a class="mt-btn" href="<?php echo esc_url( cvc_login_url( cvc_mt_url() . '#dang-ky' ) ); ?>">Đăng nhập để đăng ký</a></p>
		<?php else : ?>
			<?php $me = (array) $cvc_mt_me; $sel = (array) ( $me['subjects'] ?? array() ); $lv = (array) ( $me['levels'] ?? array() ); ?>
			<form class="mt-form" data-mt-form>
				<input type="hidden" name="action" value="cvc_mt_apply">
				<input type="hidden" name="n" value="<?php echo esc_attr( wp_create_nonce( 'cvc_mt_apply' ) ); ?>">
				<div class="mt-row">
					<label for="mt-name">Họ và tên <input id="mt-name" type="text" name="full_name" required minlength="4" maxlength="150" value="<?php echo esc_attr( (string) ( $me['full_name'] ?? '' ) ); ?>"></label>
					<label for="mt-org">Trường đang dạy <input id="mt-org" type="text" name="organization" required minlength="4" maxlength="255" placeholder="VD: Trường TH Đông Ngạc, Hà Nội" value="<?php echo esc_attr( (string) ( $me['organization'] ?? '' ) ); ?>"></label>
					<label for="mt-mail">Email Google nhận quyền xem video <input id="mt-mail" type="email" name="google_email" required maxlength="190" placeholder="ten@gmail.com" value="<?php echo esc_attr( (string) ( $me['google_email'] ?? '' ) ); ?>"></label>
				</div>
				<label for="mt-tier">Hạng đăng ký
					<select id="mt-tier" name="tier_requested" required>
						<?php foreach ( $cvc_mt_tiers as $k => $tier ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( ( $me['tier_requested'] ?? 'bo_mon' ) === $k ); ?>><?php echo esc_html( $tier['label'] . ' – ' . $tier['need'] ); ?></option><?php endforeach; ?>
					</select>
				</label>
				<fieldset><legend class="mt-hint">Môn bạn đang dạy</legend>
					<div class="mt-chips"><?php foreach ( $cvc_mt_subs as $k => $l ) : ?><label class="mt-chip"><input type="checkbox" name="subjects[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $sel, true ) ); ?>> <?php echo esc_html( implode( ' / ', array_unique( array_values( (array) $l ) ) ) ); ?></label><?php endforeach; ?></div>
				</fieldset>
				<fieldset><legend class="mt-hint">Cấp đang dạy</legend>
					<div class="mt-chips"><label class="mt-chip"><input type="checkbox" name="levels[]" value="th" <?php checked( in_array( 'th', $lv, true ) ); ?>> Tiểu học</label><label class="mt-chip"><input type="checkbox" name="levels[]" value="thcs" <?php checked( in_array( 'thcs', $lv, true ) ); ?>> THCS</label></div>
				</fieldset>
				<label for="mt-ev">Minh chứng (chỉ quản trị xem) <textarea id="mt-ev" name="evidence" rows="4" required minlength="20" maxlength="3000" placeholder="VD: dạy Toán lớp 4 năm thứ 8 tại …; Quyết định công nhận giáo viên cốt cán số … ngày … của …; link trang giới thiệu giáo viên của trường."><?php echo esc_textarea( (string) ( $me['evidence'] ?? '' ) ); ?></textarea></label>
				<label for="mt-bio">Giới thiệu ngắn (người tập thấy khi chọn giáo viên) <textarea id="mt-bio" name="bio" rows="3" maxlength="2000"><?php echo esc_textarea( (string) ( $me['bio'] ?? '' ) ); ?></textarea></label>
				<fieldset><legend class="mt-hint">Hình thức nhận</legend>
					<div class="mt-chips"><label class="mt-chip"><input type="checkbox" name="accepts_async" value="1" <?php checked( null === $cvc_mt_me || ! empty( $me['accepts_async'] ) ); ?>> Chấm video</label><label class="mt-chip"><input type="checkbox" name="accepts_live" value="1" data-mt-live <?php checked( ! empty( $me['accepts_live'] ) ); ?>> Gọi 1-1</label></div>
				</fieldset>
				<label for="mt-url" data-mt-url <?php echo empty( $me['accepts_live'] ) ? 'hidden' : ''; ?>>Đường dẫn phòng họp cố định (Google Meet / Zoom) <input id="mt-url" type="url" name="meeting_url" maxlength="300" placeholder="https://meet.google.com/xxx-xxxx-xxx" value="<?php echo esc_attr( (string) ( $me['meeting_url'] ?? '' ) ); ?>"><span class="mt-hint">Chỉ người đã đặt lịch mới nhận được đường dẫn này.</span></label>
				<p><button class="mt-btn" type="submit"><?php echo $cvc_mt_me ? 'Lưu hồ sơ' : 'Gửi hồ sơ để quản trị duyệt'; ?></button></p>
				<p class="mt-hint" data-mt-msg aria-live="polite"></p>
			</form>
			<script>
			(function(){var f=document.querySelector('[data-mt-form]');if(!f)return;var m=f.querySelector('[data-mt-msg]'),b=f.querySelector('button[type=submit]'),lv=f.querySelector('[data-mt-live]'),u=f.querySelector('[data-mt-url]');
			lv.addEventListener('change',function(){u.hidden=!lv.checked;u.querySelector('input').required=lv.checked;});u.querySelector('input').required=lv.checked;
			f.addEventListener('submit',function(e){e.preventDefault();b.disabled=true;m.textContent='Đang gửi…';fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:new FormData(f),credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){m.textContent=(j&&j.data&&j.data.message)||'Chưa gửi được, thử lại sau.';}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';}).finally(function(){b.disabled=false;});});})();
			</script>
		<?php endif; ?>
	</section>
</div>
</main>
<?php
get_footer();
