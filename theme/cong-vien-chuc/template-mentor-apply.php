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
			<?php cvc_mt_apply_form( $cvc_mt_me, $cvc_mt_t ); // 30/12/2026: tách sang inc/partner/apply-form.php (dùng chung với Bàn làm việc) ?>
		<?php endif; ?>
	</section>
</div>
</main>
<?php
get_footer();
