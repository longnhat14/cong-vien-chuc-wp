<?php
/**
 * /phong-tap-giang/ (22/12/2026): Phòng tập giảng – thi thực hành giảng dạy vòng 2 tuyển giáo viên.
 * Trang nội dung (lập chỉ mục) + công cụ chạy hoàn toàn trên trình duyệt (assets/js/teaching-practice.js).
 * Mọi căn cứ đã đối chiếu thư viện: NĐ 93/2026 Đ6, Đ7; NĐ 259/2026 Đ12, Đ18 k6; TT 24/2026/TT-BNV Đ19; TT 30/2026; CV 2345; CV 5512 PL IV; CV 3456.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$d    = cvc_tp_data();
$docs = (array) ( $d['docs'] ?? array() );
$ky   = sanitize_title( (string) ( $_GET['ky'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
$dl   = static function ( string $k, string $text, string $anchor = '' ) use ( $docs ): string {
	$x = $docs[ $k ] ?? null;
	return ! empty( $x['slug'] ) ? '<a href="' . esc_url( cvc_legal_document_url( (string) $x['slug'] ) . $anchor ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
};

$title = 'Phòng tập giảng 30 phút – luyện thi thực hành giảng dạy vòng 2 giáo viên';
cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( 'Tập thi thực hành giảng dạy vòng 2 tuyển viên chức giáo viên: bốc thăm nội dung đúng lớp, phiếu chuẩn bị 15 phút, đồng hồ giảng theo từng hoạt động (CV 2345, CV 5512), thẻ học sinh giả định, phiếu tự chấm 100 điểm, quay video xem lại. Miễn phí.', 160 ) );
cvc_seo_set_canonical( cvc_tp_url() );
if ( '' !== $ky ) {
	cvc_seo_set_noindex(); // bản có kỳ thi cài sẵn là trang công cụ
}
$crumbs = array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Ôn thi viết giáo viên', 'url' => cvc_tc_url() ), array( 'label' => 'Phòng tập giảng' ) );
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $c ) => $c + array( 'url' => cvc_tp_url() ), $crumbs ) );

get_header();
cvc_tc_styles();
?>
<style>
.tp,.tp-stage{--tp-ink:#0f2a4a;--tp-navy:#14365a;--tp-gold:#c9a05a;--tp-mute:#55657a;--tp-line:#dde4ec;--tp-ok:#2f7d5b;--tp-warn:#b7791f;--tp-bad:#a33a2c}
.tp-app{border:1px solid var(--tp-line);border-radius:16px;background:#fff;padding:18px;box-shadow:0 6px 18px rgba(15,42,74,.06)}
.tp-app h2{margin:0 0 6px;color:var(--tp-ink)}
.tp-step{font:700 12px Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#7a5a1e;margin:0 0 4px}
.tp-row{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.tp-f{display:grid;gap:4px;font-size:14px;color:#33404d;min-width:0}
.tp-f>span{font-weight:600}
.tp-in,.tp-ta,.tp-sel{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #cfd9e3;border-radius:10px;font:16px/1.5 Georgia,serif;background:#fff}
.tp-ta{min-height:64px;resize:vertical}
.tp-in:disabled,.tp-ta:disabled{background:#f3f5f8;color:#55657a}
.tp-in:focus,.tp-ta:focus,.tp-sel:focus{outline:2px solid var(--tp-gold);border-color:var(--tp-gold)}
.tp-btn{display:inline-flex;align-items:center;gap:6px;padding:11px 18px;border-radius:10px;border:1px solid var(--tp-navy);background:var(--tp-navy);color:#fff;font:700 15px Arial,sans-serif;cursor:pointer;text-decoration:none}
.tp-btn.is-ghost{background:#fff;color:var(--tp-navy)}
.tp-btn.is-gold{background:var(--tp-gold);border-color:var(--tp-gold);color:#1d1606}
.tp-btn:disabled{opacity:.5;cursor:not-allowed}
.tp-btn:focus-visible,.tp-chip:focus-visible{outline:2px solid var(--tp-gold);outline-offset:2px}
.tp-chips{display:flex;flex-wrap:wrap;gap:6px}
.tp-chip{padding:6px 12px;border-radius:999px;border:1px solid #c9d3e0;background:#fff;color:var(--tp-navy);font:600 14px Arial,sans-serif;cursor:pointer}
.tp-chip[aria-pressed="true"]{background:var(--tp-navy);border-color:var(--tp-navy);color:#fff}
.tp-note{font-size:14px;color:var(--tp-mute);line-height:1.55}
.tp-facts{margin:8px 0;padding:10px 12px;border-left:4px solid var(--tp-gold);background:#fbf7ee;border-radius:0 10px 10px 0;font-size:14.5px;line-height:1.55}
.tp-facts small{color:var(--tp-mute)}
.tp-draw{padding:14px;border:1px dashed var(--tp-gold);border-radius:12px;background:#fffdf7}
.tp-draw h3{margin:2px 0 8px;font-size:19px;color:var(--tp-ink)}
.tp-req{display:grid;gap:6px;margin:8px 0;max-height:320px;overflow:auto}
.tp-req label{display:flex;gap:8px;align-items:flex-start;font-size:15px;line-height:1.5}
.tp-req input{margin-top:4px;width:18px;height:18px;flex:none}
.tp-bar{position:sticky;top:calc(env(safe-area-inset-top,0px) + 8px);z-index:5;display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px 14px;margin:-4px 0 12px;border-radius:12px;background:var(--tp-navy);color:#fff;font:700 15px Arial,sans-serif;font-variant-numeric:tabular-nums}
.tp-bar.is-warn{background:var(--tp-warn)}.tp-bar.is-bad{background:var(--tp-bad)}
.tp-act{border:1px solid var(--tp-line);border-radius:12px;padding:12px;margin:10px 0;display:grid;gap:8px}
.tp-act h4{margin:0;color:var(--tp-ink);font-size:16px}
.tp-frame{font-size:14px;color:#3d4b5c;background:#f7f9fc;border-radius:8px;padding:8px 10px;line-height:1.55}
.tp-frame i{color:#9aa6b4;font-style:normal}
.tp-stage{position:fixed;inset:0;z-index:2147483000;background:var(--tp-navy);color:#fff;display:flex;flex-direction:column;padding:calc(env(safe-area-inset-top,0px) + 16px) 18px calc(env(safe-area-inset-bottom,0px) + 16px);box-sizing:border-box;transition:background .4s}
.tp-stage.is-warn{background:#8a5a12}.tp-stage.is-bad{background:#7a2a20}
.tp-stage[hidden]{display:none}
.tp-s-top{display:flex;justify-content:space-between;gap:10px;font:600 16px Arial,sans-serif;opacity:.9;font-variant-numeric:tabular-nums}
.tp-s-phase{margin:14px 0 0;font:700 clamp(22px,6vw,44px)/1.2 Arial,sans-serif;text-wrap:balance}
.tp-s-time{font:800 clamp(64px,24vw,200px)/1 Arial,sans-serif;font-variant-numeric:tabular-nums;margin:6px 0}
.tp-s-hint{font:clamp(16px,4.2vw,26px)/1.45 Georgia,serif;opacity:.95;max-width:60ch}
.tp-s-steps{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}.tp-s-steps span{padding:4px 10px;border-radius:999px;background:rgba(255,255,255,.14);font:600 14px Arial,sans-serif}
.tp-s-acts{margin-top:auto;display:flex;gap:10px;flex-wrap:wrap}
.tp-s-next{flex:1 1 220px;min-height:72px;border-radius:16px;border:0;background:#fff;color:var(--tp-navy);font:800 22px Arial,sans-serif;cursor:pointer}
.tp-s-end{min-height:72px;padding:0 18px;border-radius:16px;border:2px solid rgba(255,255,255,.5);background:transparent;color:#fff;font:700 16px Arial,sans-serif;cursor:pointer}
.tp-cam{position:absolute;right:14px;top:calc(env(safe-area-inset-top,0px) + 56px);width:min(28vw,180px);border-radius:12px;transform:scaleX(-1);background:#000;border:2px solid rgba(255,255,255,.4)}
.tp-rec{display:inline-flex;align-items:center;gap:6px}.tp-rec::before{content:"";width:10px;height:10px;border-radius:50%;background:#ff5a4a}
.tp-card{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:min(92vw,520px);background:#fff;color:var(--tp-ink);border-radius:18px;padding:20px;box-shadow:0 20px 60px rgba(0,0,0,.4)}
.tp-card b{display:block;font:800 13px Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#a33a2c}
.tp-card p{font:20px/1.45 Georgia,serif;margin:8px 0 10px;color:#0f2a4a}
.tp-card small{display:block;color:var(--tp-mute);font-size:14px;line-height:1.5;margin-bottom:12px}
.tp-live{margin-top:10px;font:14px/1.45 Arial,sans-serif;opacity:.75;max-width:60ch;min-height:1.45em;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.tp-ai{margin-top:18px;border:1px solid var(--tp-line);border-radius:14px;padding:14px}
.tp-ai h3{margin-top:0}
.tp-ai-ph{display:grid;gap:4px;margin:10px 0}.tp-ai-ph span{font:700 14px Arial,sans-serif;color:var(--tp-ink)}
.tp-ai-res{display:grid;gap:10px;margin-top:12px}
.tp-ai-g{border-top:1px solid var(--tp-line);padding-top:10px}
.tp-ai-g h4{margin:0 0 4px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:16px;color:var(--tp-ink)}
.tp-lv{font:700 12.5px Arial,sans-serif;padding:3px 10px;border-radius:999px;white-space:nowrap}
.tp-lv-tot{background:#e3f1e9;color:#1f5e42}.tp-lv-dat{background:#e8eef7;color:#14365a}.tp-lv-can_sua{background:#fbe7e3;color:#8a2a1c}.tp-lv-chua_ro{background:#f0f0f0;color:#555}
.tp-q{margin:4px 0 0;padding-left:10px;border-left:3px solid #c9a05a;color:#3d4b5c;font-style:italic;font-size:14.5px}
.tp-say{display:grid;gap:4px;padding:10px;border-radius:10px;background:#f7f9fc;font-size:14.5px;line-height:1.5}
.tp-say s{color:#8a2a1c}.tp-say b{color:#1f5e42;font-weight:600}
.tp-prog{height:8px;border-radius:999px;background:var(--tp-line);overflow:hidden;margin:6px 0}.tp-prog i{display:block;height:100%;width:0;background:var(--tp-ok);transition:width .3s}
.tp-vids{margin-top:14px}.tp-vids li{margin:6px 0}
.tp-score{display:grid;gap:12px}
.tp-grp{border:1px solid var(--tp-line);border-radius:12px;padding:12px}
.tp-grp h4{margin:0 0 6px;display:flex;justify-content:space-between;gap:8px;color:var(--tp-ink);font-size:16px}
.tp-grp label{display:flex;gap:8px;align-items:flex-start;font-size:15px;line-height:1.5;margin:4px 0}
.tp-grp input{margin-top:4px;width:18px;height:18px;flex:none}
.tp-auto{font-size:14px;color:#1f5e42;background:#e7f3ec;border-radius:8px;padding:6px 10px;margin:4px 0}
.tp-big{font:800 56px/1 Arial,sans-serif;color:var(--tp-ink);font-variant-numeric:tabular-nums}
.tp-tbl{width:100%;border-collapse:collapse;font-size:14.5px;font-variant-numeric:tabular-nums}
.tp-tbl th,.tp-tbl td{padding:7px 8px;border-bottom:1px solid var(--tp-line);text-align:left}
.tp-tbl th{background:#f3f6fa;font-size:13px;color:var(--tp-ink)}
.tp-dev-ok{color:var(--tp-ok);font-weight:700}.tp-dev-bad{color:var(--tp-bad);font-weight:700}
.tp-fix{padding:12px 14px;border-radius:12px;background:#fdf3e1;border:1px solid #edd5a3;font-size:15px;line-height:1.55}
.tp-video video{width:100%;max-height:60vh;border-radius:12px;background:#000}
.tp-marks{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}
.tp-hist{font-size:14px;color:#3d4b5c}
.tp-sec h2{margin-top:0}
.tp-sec ul,.tp-app ul{list-style:disc;padding-left:22px}.tp-sec ol{list-style:decimal;padding-left:22px}.tp-sec li,.tp-app li{margin:4px 0}
.tp-cel{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:18px;background:rgba(15,42,74,.96);overflow:hidden}
.tp-cel-in{position:relative;width:min(94vw,540px);background:#fff;color:#0f2a4a;border-radius:20px;padding:24px 22px;box-shadow:0 24px 70px rgba(0,0,0,.45);text-align:left}
.tp-cel-in h2{margin:2px 0 8px;font-size:26px;color:#0f2a4a}
.tp-cel-in p{font-size:16px;line-height:1.55;color:#24364a}
.tp-conf{position:absolute;inset:-40px 0 auto 0;height:0;pointer-events:none}
.tp-conf i{position:absolute;top:0;width:9px;height:14px;border-radius:2px;opacity:0;animation:tpConf 2.6s ease-out forwards}
.tp-conf i:nth-child(3n){background:#c9a05a}.tp-conf i:nth-child(3n+1){background:#2f7d5b}.tp-conf i:nth-child(3n+2){background:#14365a}
.tp-conf i:nth-child(1){left:6%;animation-delay:.05s}.tp-conf i:nth-child(2){left:12%;animation-delay:.3s}.tp-conf i:nth-child(3){left:18%;animation-delay:.12s}.tp-conf i:nth-child(4){left:24%;animation-delay:.45s}.tp-conf i:nth-child(5){left:30%;animation-delay:.2s}.tp-conf i:nth-child(6){left:36%;animation-delay:.6s}.tp-conf i:nth-child(7){left:42%;animation-delay:.08s}.tp-conf i:nth-child(8){left:48%;animation-delay:.38s}.tp-conf i:nth-child(9){left:54%;animation-delay:.16s}.tp-conf i:nth-child(10){left:60%;animation-delay:.52s}.tp-conf i:nth-child(11){left:66%;animation-delay:.25s}.tp-conf i:nth-child(12){left:72%;animation-delay:.42s}.tp-conf i:nth-child(13){left:78%;animation-delay:.1s}.tp-conf i:nth-child(14){left:84%;animation-delay:.34s}.tp-conf i:nth-child(15){left:90%;animation-delay:.22s}.tp-conf i:nth-child(16){left:95%;animation-delay:.5s}.tp-conf i:nth-child(17){left:3%;animation-delay:.4s}.tp-conf i:nth-child(18){left:51%;animation-delay:.02s}
@keyframes tpConf{0%{opacity:1;transform:translateY(0) rotate(0)}100%{opacity:0;transform:translateY(320px) rotate(540deg)}}
@media (prefers-reduced-motion:reduce){.tp-stage{transition:none}.tp-conf{display:none}}
</style>
<main id="main" class="pds tc tp">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">THI TUYỂN GIÁO VIÊN · VÒNG 2 THỰC HÀNH GIẢNG DẠY</p>
			<h1>Phòng tập giảng 30 phút</h1>
			<p>Tập đúng như thi thật: bốc thăm nội dung của lớp mình, 15 phút điền phiếu chuẩn bị, 30 phút giảng theo đồng hồ từng hoạt động, rồi tự chấm theo phiếu 100 điểm và biết ngay mình mất điểm ở đâu. Miễn phí, không cần đăng nhập, mọi thứ lưu trên máy bạn. Muốn AI nhận xét lời giảng và gợi ý câu nên nói lại, chỉ cần đăng nhập.</p>
		</header>

		<section class="tp-app" id="phong-tap" data-tp-app aria-live="polite">
			<noscript><p>Phòng tập cần bật JavaScript.</p></noscript>
			<p class="tp-note">Đang tải phòng tập…</p>
		</section>
		<script>window.CVC_TP=<?php echo wp_json_encode( array( 'data' => $d, 'ky' => $ky, 'vt' => absint( $_GET['vt'] ?? 0 ), 'de' => sanitize_title( (string) ( $_GET['de'] ?? '' ) ), 'li' => function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in(), 'esu' => function_exists( 'cvc_essay_set_url' ) ? cvc_essay_set_url( '__DE__' ) : '', 'eg' => cvc_eg_url(), 'ajax' => admin_url( 'admin-ajax.php' ), 'lp' => cvc_lp_url(), 'tc' => cvc_tc_url(), 'gr' => cvc_gr_url(), 'nonce' => wp_create_nonce( 'cvc_tp_review' ), 'gcid' => (string) cvc_google_client_id() ) ); ?>;</script>

		<div class="tc-cols">
			<section class="pds-box tp-sec">
				<h2>Thi thực hành giảng dạy là gì</h2>
				<p>Vòng 2 thi tuyển nhà giáo đánh giá năng lực qua thực hành sư phạm; người đứng đầu cơ quan có thẩm quyền tuyển dụng chọn một trong ba hình thức: vấn đáp, thực hành giảng dạy hoặc thi viết (<?php echo $dl( 'nd93', 'Nghị định 93/2026/NĐ-CP', '#dieu-7' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>, Điều 7). Thời gian, cách chọn bài và việc có học sinh thật hay không do thông báo của từng Hội đồng quy định.</p>
				<ul>
					<li>Trúng tuyển khi điểm vòng 2 đạt từ 50 điểm trở lên, xét theo điểm từ cao xuống trong chỉ tiêu (<?php echo $dl( 'nd259', 'Nghị định 259/2026/NĐ-CP', '#dieu-12' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>, Điều 12).</li>
					<li>Đã giảng dạy phù hợp vị trí tuyển từ đủ 36 tháng, có đóng bảo hiểm xã hội bắt buộc: được cộng 5 điểm vào kết quả vòng 2 (<?php echo $dl( 'nd93', 'Nghị định 93/2026/NĐ-CP', '#dieu-6' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>, Điều 6).</li>
					<li>Không phúc khảo kết quả bài thi thực hành, vấn đáp (<?php echo $dl( 'nd259', 'Nghị định 259/2026/NĐ-CP', '#dieu-18' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>, Điều 18 khoản 6) – nên tập kỹ trước khi vào phòng thi.</li>
					<li>Giám khảo chấm thực hành chênh nhau trên 10 điểm thì báo cáo Trưởng ban xem xét, quyết định (<?php echo $dl( 'tt24', 'Thông tư 24/2026/TT-BNV', '#dieu-19' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>, Điều 19).</li>
				</ul>
			</section>
			<section class="pds-box tp-sec">
				<h2>Khung bài dạy theo cấp</h2>
				<p><b>Tiểu học</b> – <?php echo $dl( 'cv2345', 'Công văn 2345/BGDĐT-GDTH' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>: yêu cầu cần đạt, đồ dùng dạy học, các hoạt động dạy học chủ yếu (Mở đầu; Hình thành kiến thức mới; Luyện tập, thực hành; Vận dụng, trải nghiệm).</p>
				<p><b>THCS</b> – <?php echo $dl( 'cv5512', 'Công văn 5512/BGDĐT-GDTrH' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>, Phụ lục IV: 4 hoạt động (Mở đầu; Hình thành kiến thức mới; Luyện tập; Vận dụng), mỗi hoạt động có mục tiêu, nội dung, sản phẩm, tổ chức thực hiện; tổ chức thực hiện gồm giao nhiệm vụ, thực hiện nhiệm vụ, báo cáo – thảo luận, kết luận – nhận định.</p>
				<p class="tp-note">Chuẩn để đánh giá giáo viên: <?php echo $dl( 'tt30', 'Thông tư 30/2026/TT-BGDĐT' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> quy định chuẩn nghề nghiệp giáo viên cơ sở giáo dục phổ thông.</p>
			</section>
		</div>

		<section class="pds-box tp-sec" id="loi-mat-diem">
			<h2>Lỗi hay mất điểm khi giảng</h2>
			<ol>
				<li><b>Không nêu yêu cầu cần đạt của bài,</b> hoặc nêu chung chung. Khung kế hoạch bài dạy của cả hai cấp đều bắt đầu từ yêu cầu cần đạt / mục tiêu (CV 2345; CV 5512 Phụ lục IV).</li>
				<li><b>Hoạt động không có sản phẩm của học sinh.</b> Mỗi hoạt động phải có sản phẩm cụ thể (CV 5512 Phụ lục IV, mục c).</li>
				<li><b>Giao nhiệm vụ xong rồi tự giảng luôn,</b> bỏ qua báo cáo – thảo luận và kết luận – nhận định (CV 5512 Phụ lục IV, mục d).</li>
				<li><b>Thiếu hoạt động hoặc dồn hết giờ vào một hoạt động,</b> phần vận dụng bị cắt. Dùng đồng hồ chia giờ để tập.</li>
				<li><b>Sai kiến thức chuyên môn</b> – thuộc tiêu chuẩn năng lực chuyên môn, nghiệp vụ trong chuẩn nghề nghiệp (TT 30/2026, Điều 12).</li>
				<li><b>Tích hợp năng lực số quá mức lớp</b> hoặc lấn át bài (CV 3456: không gây quá tải, phù hợp lứa tuổi; xem <a href="<?php echo esc_url( cvc_nls_url( 'muc-theo-lop' ) ); ?>">mức theo khối lớp</a>).</li>
				<li><b>Lúng túng khi học sinh trả lời sai hay không tham gia</b> – tập bằng thẻ "học sinh giả định" trong phòng tập.</li>
			</ol>
		</section>

		<section class="pds-box tp-sec">
			<h2>Ôn thêm cho vòng 2</h2>
			<ul>
				<li><a href="<?php echo esc_url( cvc_lp_url() ); ?>">Xưởng kế hoạch bài dạy</a> – soạn đủ khung, nhận xét theo tiêu chí.</li>
				<li><a href="<?php echo esc_url( cvc_gr_url() ); ?>">Yêu cầu cần đạt theo môn và lớp</a> và <a href="<?php echo esc_url( cvc_recall_url() ); ?>">thẻ ôn nhớ lại</a>.</li>
				<li><a href="<?php echo esc_url( cvc_tc_url() ); ?>">Tình huống sư phạm</a> theo cấp học.</li>
				<li><a href="<?php echo esc_url( cvc_nls_url() ); ?>">Tích hợp năng lực số</a> đúng mức lớp.</li>
			</ul>
			<p class="tp-note">Phiếu tự chấm trong phòng tập do Công Viên Chức đề xuất để tự luyện, không phải phiếu chấm của Hội đồng tuyển dụng.</p>
		</section>
		<?php echo function_exists( 'cvc_pr_card' ) ? cvc_pr_card() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- 23/12/2026 R1 ?>
	</div>
</main>
<?php
get_footer();
