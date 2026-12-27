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

cvc_seo_set_title( 'Đăng ký cộng tác viên: giáo viên góp ý giảng dạy, thủ khoa hướng dẫn ôn thi | Công Viên Chức' );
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
	.mt-role{display:grid;gap:12px;padding:12px;border:1px dashed #d8dfe7;border-radius:12px}.mt-role[hidden]{display:none}
	.mt-cmt{display:flex!important;gap:8px!important;align-items:flex-start;font-size:14px;line-height:1.5}.mt-cmt input{margin-top:3px;width:18px;height:18px;flex:none}
	[data-role-only][hidden],[data-mt-url][hidden]{display:none}
	</style>

	<section class="mt-hero" aria-labelledby="mt-h">
		<p class="mt-hint" style="font-weight:800;letter-spacing:.08em;color:#7a5a1e">DÀNH CHO GIÁO VIÊN ĐANG DẠY</p>
		<h1 id="mt-h">Góp ý bài tập giảng cho người ôn thi viên chức giáo viên – nhận thu nhập theo từng lượt</h1>
		<p>Người ôn thi vòng thực hành giảng dạy tập giảng 30 phút trên <a href="<?php echo esc_url( function_exists( 'cvc_tp_url' ) ? cvc_tp_url() : home_url( '/phong-tap-giang/' ) ); ?>">Phòng tập giảng</a>. Họ trả phí để được một giáo viên thật xem bài và chỉ ra chỗ cần sửa.</p>
		<p>Bạn là <b>thủ khoa hoặc có điểm vòng 1 cao nhất</b> ở một kỳ tuyển dụng gần đây? Đăng ký vai trò hướng dẫn ôn thi vòng 1 – <a href="<?php echo esc_url( function_exists( 'cvc_pr_url' ) ? cvc_pr_url( 'thu-khoa-huong-dan' ) : home_url( '/tuyen-dung/cong-tac-vien-cong-vien-chuc/thu-khoa-huong-dan/' ) ); ?>">xem điều kiện và thu nhập</a>.</p>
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

	<?php
	// 24/12/2026 M2: cộng tác viên đã duyệt (hoặc từng nhận lượt) thấy "Việc được giao".
	if ( $cvc_mt_me && in_array( $cvc_mt_me['status'], array( 'active', 'paused' ), true ) && function_exists( 'cvc_mb_jobs_box' ) ) {
		cvc_mb_jobs_box();
	}
	?>

	<section aria-labelledby="mt-form-h" class="space-y-3" id="dang-ky">
		<p style="margin:0;font-size:13.5px;color:#5c6672">Một tài khoản dùng cho mọi vai trò. <a href="<?php echo esc_url( home_url( '/hop-tac-cung-cong-vien-chuc/' ) ); ?>" style="font-weight:700">Xem cả 3 cách hợp tác ›</a></p>
		<h2 id="mt-form-h" class="text-xl font-black"><?php echo $cvc_mt_me ? 'Hồ sơ giáo viên góp ý của bạn' : 'Đăng ký giáo viên góp ý'; ?></h2>
		<?php if ( $cvc_mt_me ) : ?>
			<p class="mt-st"><b><?php echo esc_html( $cvc_mt_st[ $cvc_mt_me['status'] ] ?? $cvc_mt_me['status'] ); ?></b><?php echo ! empty( $cvc_mt_me['tier_label'] ) && 'active' === $cvc_mt_me['status'] ? ' · hạng: ' . esc_html( (string) $cvc_mt_me['tier_label'] ) : ''; ?><?php echo ! empty( $cvc_mt_me['review_note'] ) && in_array( $cvc_mt_me['status'], array( 'rejected', 'paused' ), true ) ? ' · Ghi chú: ' . esc_html( (string) $cvc_mt_me['review_note'] ) : ''; ?></p>
			<p class="mt-hint">Đổi hạng, môn, cấp, email Google hoặc đường dẫn phòng họp sẽ đưa hồ sơ về trạng thái chờ duyệt lại.</p>
		<?php endif; ?>
		<?php if ( ! $cvc_mt_in ) : ?>
			<?php $cvc_mt_back = add_query_arg( 'vai-tro', 'thu-khoa' === sanitize_key( (string) ( $_GET['vai-tro'] ?? '' ) ) ? 'thu-khoa' : 'giao-vien', cvc_mt_url() ) . '#dang-ky'; // phpcs:ignore WordPress.Security.NonceVerification ?>
			<p><a class="mt-btn" href="<?php echo esc_url( cvc_register_url( $cvc_mt_back ) ); ?>">Tạo tài khoản và đăng ký (1 phút)</a></p>
			<p class="mt-hint">Đã có tài khoản? <a href="<?php echo esc_url( cvc_login_url( $cvc_mt_back ) ); ?>"><b>Đăng nhập</b></a> – xong bạn quay lại đúng form này.</p>
		<?php else : ?>
			<?php $me = (array) $cvc_mt_me; $sel = (array) ( $me['subjects'] ?? array() ); $lv = (array) ( $me['levels'] ?? array() ); ?>
			<?php
			$role = 'thu_khoa' === ( $me['role'] ?? '' ) || ( null === $cvc_mt_me && 'thu-khoa' === sanitize_key( (string) ( $_GET['vai-tro'] ?? '' ) ) ) ? 'thu_khoa' : 'giao_vien'; // phpcs:ignore WordPress.Security.NonceVerification
			if ( 'chuyen_gia_qlda' === ( $me['role'] ?? '' ) || ( null === $cvc_mt_me && 'chuyen-gia-qlda' === sanitize_key( (string) ( $_GET['vai-tro'] ?? '' ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$role = 'chuyen_gia_qlda'; // 27/12/2026
			}
			$ach  = (array) ( $me['achievement'] ?? array() );
			$v1p  = (array) ( $cvc_mt_t['v1_parts'] ?? array( 'kien-thuc-chung' => 'Kiến thức chung', 'chuyen-nganh' => 'Kiến thức chuyên ngành', 'ngoai-ngu' => 'Ngoại ngữ', 'tin-hoc' => 'Tin học' ) );
			$cmts = array(
				'Thông tin và minh chứng tôi kê khai là đúng sự thật; tôi báo ngay khi có thay đổi.',
				'Tôi không tiết lộ, phỏng đoán có chủ đích đề thi, đáp án, hướng dẫn chấm chưa công bố; không cam kết “đảm bảo đỗ”.',
				'Tôi không nhận lượt của thí sinh dự kỳ tuyển dụng mà tôi đang ở Hội đồng tuyển dụng, ban đề, ban chấm hoặc ban giúp việc.',
				'Tôi không tải, lưu, chia sẻ video hoặc dữ liệu của người ôn; không thu tiền người ôn ngoài Công Viên Chức.',
				'Nếu là viên chức, tôi tự bảo đảm việc tham gia phù hợp quy định về viên chức và quy chế của đơn vị nơi công tác.',
			);
			?>
			<form class="mt-form" data-mt-form>
				<input type="hidden" name="action" value="cvc_mt_apply">
				<input type="hidden" name="n" value="<?php echo esc_attr( wp_create_nonce( 'cvc_mt_apply' ) ); ?>">
				<fieldset><legend class="mt-hint">Bạn đăng ký vai trò nào?</legend>
					<div class="mt-chips">
						<label class="mt-chip"><input type="radio" name="role" value="giao_vien" <?php checked( 'giao_vien' === $role ); ?>> Giáo viên góp ý giảng dạy</label>
						<label class="mt-chip"><input type="radio" name="role" value="thu_khoa" <?php checked( 'thu_khoa' === $role ); ?>> Thủ khoa / Điểm cao vòng 1 – hướng dẫn ôn vòng 1</label>
						<label class="mt-chip"><input type="radio" name="role" value="chuyen_gia_qlda" <?php checked( 'chuyen_gia_qlda' === $role ); ?>> Chuyên gia Quản lý dự án đầu tư xây dựng – chấm bài, phỏng vấn thử</label>
					</div>
				</fieldset>
				<div class="mt-row">
					<label for="mt-name">Họ và tên <input id="mt-name" type="text" name="full_name" required minlength="4" maxlength="150" value="<?php echo esc_attr( (string) ( $me['full_name'] ?? '' ) ); ?>"></label>
					<label for="mt-mail">Email Google <span data-role-only="giao_vien">(nhận quyền xem video)</span><span data-role-only="thu_khoa">(không bắt buộc)</span><span data-role-only="chuyen_gia_qlda">(không bắt buộc)</span> <input id="mt-mail" type="email" name="google_email" maxlength="190" placeholder="ten@gmail.com" value="<?php echo esc_attr( (string) ( $me['google_email'] ?? '' ) ); ?>" data-req-role="giao_vien"></label>
				</div>

				<div class="mt-role" data-role="giao_vien">
					<label for="mt-org">Trường đang dạy <input id="mt-org" type="text" name="organization" minlength="4" maxlength="255" placeholder="VD: Trường TH Đông Ngạc, Hà Nội" value="<?php echo esc_attr( 'thu_khoa' === $role ? '' : (string) ( $me['organization'] ?? '' ) ); ?>" data-req-role="giao_vien"></label>
					<label for="mt-tier">Hạng đăng ký
						<select id="mt-tier" name="tier_requested" data-req-role="giao_vien">
							<?php foreach ( $cvc_mt_tiers as $k => $tier ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( ( $me['tier_requested'] ?? 'bo_mon' ) === $k ); ?>><?php echo esc_html( $tier['label'] . ' – ' . $tier['need'] ); ?></option><?php endforeach; ?>
						</select>
					</label>
					<fieldset><legend class="mt-hint">Môn bạn đang dạy</legend>
						<div class="mt-chips"><?php foreach ( $cvc_mt_subs as $k => $l ) : ?><label class="mt-chip"><input type="checkbox" name="subjects[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $sel, true ) ); ?>> <?php echo esc_html( implode( ' / ', array_unique( array_values( (array) $l ) ) ) ); ?></label><?php endforeach; ?></div>
					</fieldset>
					<fieldset><legend class="mt-hint">Cấp đang dạy</legend>
						<div class="mt-chips"><label class="mt-chip"><input type="checkbox" name="levels[]" value="th" <?php checked( in_array( 'th', $lv, true ) ); ?>> Tiểu học</label><label class="mt-chip"><input type="checkbox" name="levels[]" value="thcs" <?php checked( in_array( 'thcs', $lv, true ) ); ?>> THCS</label></div>
					</fieldset>
					<fieldset><legend class="mt-hint">Hình thức nhận</legend>
						<div class="mt-chips"><label class="mt-chip"><input type="checkbox" name="accepts_async" value="1" <?php checked( null === $cvc_mt_me || ! empty( $me['accepts_async'] ) ); ?>> Chấm video</label><label class="mt-chip"><input type="checkbox" name="accepts_live" value="1" data-mt-live <?php checked( ! empty( $me['accepts_live'] ) ); ?>> Gọi 1-1 và hội đồng 3 giám khảo</label></div>
					</fieldset>
				</div>

				<div class="mt-role" data-role="thu_khoa">
					<div class="mt-row">
						<label for="mt-kind">Danh hiệu
							<select id="mt-kind" name="title_kind" data-req-role="thu_khoa">
								<option value="thu_khoa" <?php selected( 'diem_cao_v1' !== ( $ach['kind'] ?? '' ) ); ?>>Thủ khoa – hạng 1–3 điểm vòng 2 trong vị trí việc làm</option>
								<option value="diem_cao_v1" <?php selected( 'diem_cao_v1' === ( $ach['kind'] ?? '' ) ); ?>>Điểm cao vòng 1 – theo bảng điểm đơn vị công bố</option>
								<option value="tieu_bieu" <?php selected( 'tieu_bieu' === ( $ach['kind'] ?? '' ) || ( null === $cvc_mt_me && 'tieu-bieu' === sanitize_key( (string) ( $_GET['moi'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>>Ứng viên tiêu biểu tháng (top 3 đã được trao – mời thẳng)</option>
							</select>
						</label>
						<label for="mt-exam">Kỳ tuyển dụng <input id="mt-exam" type="text" name="exam_name" minlength="6" maxlength="255" placeholder="VD: Tuyển dụng viên chức giáo dục quận X năm 2026" value="<?php echo esc_attr( (string) ( $ach['exam'] ?? '' ) ); ?>" data-req-role="thu_khoa"></label>
						<label for="mt-year">Năm thi <input id="mt-year" type="number" name="exam_year" min="2020" max="2100" value="<?php echo esc_attr( (string) ( $ach['year'] ?? wp_date( 'Y' ) ) ); ?>" data-req-role="thu_khoa"></label>
						<label for="mt-pos">Vị trí việc làm đã dự tuyển <input id="mt-pos" type="text" name="position_name" minlength="3" maxlength="255" value="<?php echo esc_attr( (string) ( $ach['position'] ?? '' ) ); ?>" data-req-role="thu_khoa"></label>
						<label for="mt-rank">Thứ hạng trong vị trí <input id="mt-rank" type="number" name="rank" min="1" max="999" value="<?php echo esc_attr( (string) ( $ach['rank'] ?? '' ) ); ?>"></label>
						<label for="mt-score">Điểm (thang 100) <input id="mt-score" type="number" name="score" min="0" max="100" step="0.01" value="<?php echo esc_attr( (string) ( $ach['score'] ?? '' ) ); ?>"></label>
						<label for="mt-cand">Số người dự thi vị trí <input id="mt-cand" type="number" name="candidates" min="1" value="<?php echo esc_attr( (string) ( $ach['candidates'] ?? '' ) ); ?>"></label>
						<label for="mt-quota">Chỉ tiêu vị trí <input id="mt-quota" type="number" name="quota" min="1" value="<?php echo esc_attr( (string) ( $ach['quota'] ?? '' ) ); ?>"></label>
					</div>
					<label for="mt-proof">Link thông báo kết quả trên cổng thông tin của cơ quan tuyển dụng <input id="mt-proof" type="url" name="proof_url" maxlength="500" placeholder="https://..." value="<?php echo esc_attr( (string) ( $ach['proof_url'] ?? '' ) ); ?>"></label>
					<fieldset><legend class="mt-hint">Phần thi vòng 1 bạn hướng dẫn được</legend>
						<div class="mt-chips"><?php foreach ( $v1p as $k => $l ) : ?><label class="mt-chip"><input type="checkbox" name="v1_parts[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) ( $ach['v1_parts'] ?? array() ), true ) ); ?>> <?php echo esc_html( $l ); ?></label><?php endforeach; ?></div>
					</fieldset>
					<p class="mt-hint">Thủ khoa xác định theo điểm vòng 2 trong chỉ tiêu của vị trí việc làm (Nghị định 259/2026/NĐ-CP, Điều 12); chỉ nhận kết quả trong 24 tháng gần nhất. Danh hiệu hiển thị kèm kỳ thi, năm, vị trí và số người dự thi.</p>
				</div>

				<div class="mt-role" data-role="chuyen_gia_qlda">
					<?php $cvc_ex_f = array( 'ban_qlda' => 'Ban quản lý dự án', 'tu_van_qlda' => 'Tư vấn quản lý dự án', 'tu_van_giam_sat' => 'Tư vấn giám sát', 'tham_dinh' => 'Thẩm định dự án / dự toán', 'khac' => 'Lĩnh vực đầu tư xây dựng khác' ); ?>
					<div class="mt-row">
						<label for="mt-xorg">Nơi công tác hiện tại hoặc gần nhất <input id="mt-xorg" type="text" name="organization" minlength="4" maxlength="255" placeholder="VD: Ban QLDA đầu tư xây dựng huyện X" value="<?php echo esc_attr( 'chuyen_gia_qlda' === $role ? (string) ( $me['organization'] ?? '' ) : '' ); ?>" data-req-role="chuyen_gia_qlda"></label>
						<label for="mt-xyears">Số năm kinh nghiệm (từ 5) <input id="mt-xyears" type="number" name="years" min="5" max="50" value="<?php echo esc_attr( (string) ( $ach['years'] ?? '' ) ); ?>" data-req-role="chuyen_gia_qlda"></label>
						<label for="mt-xfield">Lĩnh vực chính
							<select id="mt-xfield" name="field" data-req-role="chuyen_gia_qlda"><?php foreach ( $cvc_ex_f as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( ( $ach['field'] ?? 'ban_qlda' ) === $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
						</label>
						<label for="mt-xcert">Chứng chỉ hành nghề (nếu có) <input id="mt-xcert" type="text" name="cert" maxlength="255" placeholder="VD: Quản lý dự án hạng II, số …" value="<?php echo esc_attr( (string) ( $ach['cert'] ?? '' ) ); ?>"></label>
					</div>
					<fieldset><legend class="mt-hint">Việc bạn nhận</legend>
						<div class="mt-chips"><?php foreach ( array( 'cham_bai' => 'Chấm bài viết chuyên ngành', 'phong_van' => 'Phỏng vấn thử', 'mot_mot' => 'Hướng dẫn 1-1' ) as $k => $l ) : ?><label class="mt-chip"><input type="checkbox" name="services[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( null === $cvc_mt_me || in_array( $k, (array) ( $ach['services'] ?? array() ), true ) ); ?>> <?php echo esc_html( $l ); ?></label><?php endforeach; ?></div>
					</fieldset>
					<label for="mt-xreg">Địa phương bạn hiểu rõ (không bắt buộc) <input id="mt-xreg" type="text" name="regions" maxlength="255" placeholder="VD: Hà Nội, Thanh Hóa" value="<?php echo esc_attr( (string) ( $ach['regions'] ?? '' ) ); ?>"></label>
					<label for="mt-xproof">Link hồ sơ năng lực / minh chứng (không bắt buộc) <input id="mt-xproof" type="url" name="proof_url" maxlength="500" placeholder="https://..." value="<?php echo esc_attr( 'chuyen_gia_qlda' === $role ? (string) ( $ach['proof_url'] ?? '' ) : '' ); ?>"></label>
					<p class="mt-hint">Sau khi đối chiếu minh chứng, Công Viên Chức mời bạn chấm thử 2 bài mẫu và 1 buổi phỏng vấn thử, rồi gửi Thỏa thuận hợp tác. Không đang ở Hội đồng tuyển dụng, ban đề, ban chấm của kỳ thi mà người ôn sắp dự.</p>
				</div>

				<label for="mt-ev">Minh chứng (chỉ quản trị xem) <textarea id="mt-ev" name="evidence" rows="4" required minlength="20" maxlength="3000" placeholder="Giáo viên: trường, môn – cấp đang dạy, link trang giới thiệu giáo viên, số quyết định công nhận cốt cán. Thủ khoa: số thông báo kết quả, nơi công bố, ảnh chụp nếu chưa có link."><?php echo esc_textarea( (string) ( $me['evidence'] ?? '' ) ); ?></textarea></label>
				<label for="mt-bio">Giới thiệu ngắn (người ôn thấy khi chọn) <textarea id="mt-bio" name="bio" rows="3" maxlength="2000"><?php echo esc_textarea( (string) ( $me['bio'] ?? '' ) ); ?></textarea></label>
				<label for="mt-url" data-mt-url>Đường dẫn phòng họp cố định (Google Meet / Zoom) <input id="mt-url" type="url" name="meeting_url" maxlength="300" placeholder="https://meet.google.com/xxx-xxxx-xxx" value="<?php echo esc_attr( (string) ( $me['meeting_url'] ?? '' ) ); ?>"><span class="mt-hint">Chỉ người đã đặt lịch mới nhận được đường dẫn này.</span></label>
				<fieldset><legend class="mt-hint">Cam kết liêm chính (bắt buộc tick đủ)</legend>
					<?php foreach ( $cmts as $i => $c ) : ?><label class="mt-cmt"><input type="checkbox" name="commit[]" value="<?php echo (int) $i + 1; ?>" required <?php checked( ! empty( $me['committed_at'] ) ); ?>> <span><?php echo esc_html( $c ); ?></span></label><?php endforeach; ?>
				</fieldset>
				<p class="mt-hint">Sau khi duyệt hồ sơ, Công Viên Chức gửi Thỏa thuận hợp tác cộng tác viên (bản <?php echo esc_html( (string) ( $cvc_mt_t['agreement_version'] ?? '' ) ); ?>) để bạn ký; hồ sơ chỉ bắt đầu nhận lượt khi đã ký.</p>
				<p><button class="mt-btn" type="submit"><?php echo $cvc_mt_me ? 'Lưu hồ sơ' : 'Gửi hồ sơ để quản trị duyệt'; ?></button></p>
				<p class="mt-hint" data-mt-msg aria-live="polite"></p>
			</form>
			<script>
			(function(){var f=document.querySelector('[data-mt-form]');if(!f)return;var m=f.querySelector('[data-mt-msg]'),b=f.querySelector('button[type=submit]'),lv=f.querySelector('[data-mt-live]'),u=f.querySelector('[data-mt-url]');
			function role(){var r=f.querySelector('input[name=role]:checked');return r?r.value:'giao_vien';}
			function sync(){var r=role();
				f.querySelectorAll('[data-role]').forEach(function(el){var on=el.getAttribute('data-role')===r;el.hidden=!on;el.querySelectorAll('input,select,textarea').forEach(function(i){i.disabled=!on;});});
				f.querySelectorAll('[data-role-only]').forEach(function(el){el.hidden=el.getAttribute('data-role-only')!==r;});
				f.querySelectorAll('[data-req-role]').forEach(function(i){i.required=i.getAttribute('data-req-role')===r;});
				var needUrl=r==='thu_khoa'||r==='chuyen_gia_qlda'||lv.checked;u.hidden=!needUrl;u.querySelector('input').required=needUrl;
				var k=f.querySelector('#mt-kind'),tb=r==='thu_khoa'&&k&&k.value==='tieu_bieu';['mt-exam','mt-year','mt-pos'].forEach(function(id){var i=f.querySelector('#'+id);if(i){i.required=r==='thu_khoa'&&!tb;i.closest('label').hidden=tb;}});f.querySelector('#mt-ev').required=!tb;}
			var kk=f.querySelector('#mt-kind');if(kk){kk.addEventListener('change',sync);}
			f.querySelectorAll('input[name=role]').forEach(function(x){x.addEventListener('change',sync);});lv.addEventListener('change',sync);sync();
			f.addEventListener('submit',function(e){e.preventDefault();b.disabled=true;m.textContent='Đang gửi…';fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:new FormData(f),credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){m.textContent=(j&&j.data&&j.data.message)||'Chưa gửi được, thử lại sau.';}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';}).finally(function(){b.disabled=false;});});})();
			</script>
		<?php endif; ?>
	</section>
</div>
</main>
<?php
get_footer();
