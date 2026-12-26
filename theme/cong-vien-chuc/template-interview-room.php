<?php
/**
 * /phong-phong-van/ (26/12/2026, P3): Phòng luyện phỏng vấn vòng 2 tuyển viên chức.
 * Trang nội dung (lập chỉ mục) + công cụ chạy trên trình duyệt (assets/js/interview-room.js).
 * Ngân hàng câu, 8 năng lực: /api/interview-room (Công Viên Chức biên soạn, không phải câu hỏi của Hội đồng).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$d   = cvc_ir_data();
$vt  = preg_replace( '/[^A-Z]/', '', strtoupper( (string) ( $_GET['vt'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
$rid = absint( $_GET['tin'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
$pv  = max( 5, min( 60, absint( $_GET['pv'] ?? 30 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification

$title = 'Phòng luyện phỏng vấn vòng 2 viên chức – bốc thăm câu hỏi, AI nhận xét';
cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( 'Luyện phỏng vấn vòng 2 tuyển viên chức: bốc thăm 3 câu theo vị trí (quản lý dự án, phát triển quỹ đất, kế hoạch đầu tư…), 15 phút chuẩn bị, trả lời theo đồng hồ, ghi giọng nói thành chữ, tự chấm theo 8 năng lực và nhờ AI nhận xét. Miễn phí.', 160 ) );
cvc_seo_set_canonical( cvc_ir_url() );
if ( '' !== $vt || $rid ) {
	cvc_seo_set_noindex();
}
$crumbs = array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Phòng luyện phỏng vấn' ) );
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $c ) => $c + array( 'url' => cvc_ir_url() ), $crumbs ) );

get_header();
cvc_tc_styles();
?>
<style>
.ir{--ir-ink:#0f2a4a;--ir-navy:#14365a;--ir-gold:#c9a05a;--ir-mute:#55657a;--ir-line:#dde4ec;--ir-ok:#2f7d5b;--ir-warn:#b7791f;--ir-bad:#a33a2c}
.ir-app{border:1px solid var(--ir-line);border-radius:16px;background:#fff;padding:18px;box-shadow:0 6px 18px rgba(15,42,74,.06)}
.ir-app h2{margin:0 0 6px;color:var(--ir-ink)}
.ir-step{font:700 12px Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#7a5a1e;margin:0 0 4px}
.ir-note{font-size:14px;color:var(--ir-mute);line-height:1.55}
.ir-chips{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 12px}
.ir-chip{padding:8px 14px;border-radius:999px;border:1px solid #c9d3e0;background:#fff;color:var(--ir-navy);font:600 14.5px Arial,sans-serif;cursor:pointer}
.ir-chip[aria-pressed="true"]{background:var(--ir-navy);border-color:var(--ir-navy);color:#fff}
.ir-row{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin:6px 0 12px}
.ir-f{display:grid;gap:4px;font:600 14px Arial,sans-serif;color:#33404d}
.ir-f select,.ir-ta{padding:10px 12px;border:1px solid #cfd9e3;border-radius:10px;font:16px/1.5 Georgia,serif;background:#fff;box-sizing:border-box}
.ir-ta{width:100%;min-height:120px;resize:vertical}
.ir-ta:focus,.ir-f select:focus{outline:2px solid var(--ir-gold);border-color:var(--ir-gold)}
.ir-btn{display:inline-flex;align-items:center;gap:6px;padding:11px 18px;border-radius:10px;border:1px solid var(--ir-navy);background:var(--ir-navy);color:#fff;font:700 15px Arial,sans-serif;cursor:pointer;text-decoration:none}
.ir-btn.is-ghost{background:#fff;color:var(--ir-navy)}.ir-btn.is-gold{background:var(--ir-gold);border-color:var(--ir-gold);color:#1d1606}
.ir-btn:disabled{opacity:.5;cursor:not-allowed}
.ir-btn:focus-visible,.ir-chip:focus-visible{outline:2px solid var(--ir-gold);outline-offset:2px}
.ir-acts{display:flex;flex-wrap:wrap;gap:10px;margin-top:12px}
.ir-bar{position:sticky;top:calc(env(safe-area-inset-top,0px) + 8px);z-index:5;display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px 14px;margin:0 0 12px;border-radius:12px;background:var(--ir-navy);color:#fff;font:700 15px Arial,sans-serif;font-variant-numeric:tabular-nums}
.ir-bar.is-warn{background:var(--ir-warn)}.ir-bar.is-bad{background:var(--ir-bad)}
.ir-bar b{font-size:22px}
.ir-card{border:1px dashed var(--ir-gold);border-radius:14px;background:#fffdf7;padding:14px 16px;margin:10px 0}
.ir-card h3{margin:0 0 8px;font-size:18px;color:var(--ir-ink)}
.ir-q{border:1px solid var(--ir-line);border-radius:12px;padding:12px 14px;margin:10px 0;background:#fff}
.ir-q h4{margin:0 0 6px;font-size:13px;letter-spacing:.06em;text-transform:uppercase;color:#7a5a1e}
.ir-q p.q{margin:0 0 8px;font:18px/1.5 Georgia,serif;color:var(--ir-ink)}
.ir-tags{display:flex;flex-wrap:wrap;gap:4px;margin:4px 0 8px}.ir-tags span{padding:2px 8px;border-radius:999px;background:#eef2f7;color:#33404d;font:600 12px Arial,sans-serif}
.ir-live{font:14px/1.45 Arial,sans-serif;color:var(--ir-mute);min-height:1.45em}
.ir-mic{display:inline-flex;align-items:center;gap:6px;font:700 13px Arial,sans-serif;color:var(--ir-bad)}.ir-mic::before{content:"";width:10px;height:10px;border-radius:50%;background:#ff5a4a;animation:irP 1.2s infinite}
@keyframes irP{50%{opacity:.3}}
.ir-hints{margin:8px 0 0;padding:0;list-style:none;display:grid;gap:4px}
.ir-hints label{display:flex;gap:8px;align-items:flex-start;font-size:15px;line-height:1.5}
.ir-hints input{margin-top:4px;width:18px;height:18px;flex:none}
.ir-self{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px;margin:10px 0}
.ir-self div{border:1px solid var(--ir-line);border-radius:10px;padding:8px 10px}
.ir-self b{display:block;font:700 14px Arial,sans-serif;color:var(--ir-ink)}.ir-self small{display:block;color:var(--ir-mute);font-size:13px;line-height:1.4;margin:2px 0 6px}
.ir-big{font:800 44px/1 Arial,sans-serif;color:var(--ir-ink);font-variant-numeric:tabular-nums}
.ir-ai{margin-top:16px;border:1px solid var(--ir-line);border-radius:14px;padding:14px}
.ir-ai h3{margin-top:0}
.ir-g{border-top:1px solid var(--ir-line);padding-top:10px;margin-top:10px}
.ir-g h4{margin:0 0 4px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:16px;color:var(--ir-ink)}
.ir-lv{font:700 12.5px Arial,sans-serif;padding:3px 10px;border-radius:999px;white-space:nowrap}
.ir-lv-tot{background:#e3f1e9;color:#1f5e42}.ir-lv-dat{background:#e8eef7;color:#14365a}.ir-lv-can_sua{background:#fbe7e3;color:#8a2a1c}.ir-lv-chua_ro{background:#f0f0f0;color:#555}
.ir-qt{margin:4px 0 0;padding-left:10px;border-left:3px solid var(--ir-gold);color:#3d4b5c;font-style:italic;font-size:14.5px}
.ir-say{display:grid;gap:4px;padding:10px;border-radius:10px;background:#f7f9fc;font-size:14.5px;line-height:1.5;margin:6px 0}
.ir-say s{color:#8a2a1c}.ir-say b{color:#1f5e42;font-weight:600}
.ir-hist li{margin:6px 0;font-size:14.5px}
.ir-sec h2{margin-top:0}.ir-sec ul,.ir-app ul{list-style:disc;padding-left:22px}.ir-sec li,.ir-app li{margin:4px 0}
.ir-crit{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;margin:10px 0}
.ir-crit div{border:1px solid var(--ir-line);border-radius:10px;padding:10px 12px;background:#fff}
.ir-crit b{color:var(--ir-ink)}.ir-crit p{margin:4px 0 0;font-size:14px;line-height:1.5;color:#33404d}
@media (prefers-reduced-motion:reduce){.ir-mic::before{animation:none}}
</style>
<main id="main" class="pds tc ir">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">TUYỂN VIÊN CHỨC · VÒNG 2 PHỎNG VẤN</p>
			<h1>Phòng luyện phỏng vấn</h1>
			<p>Luyện như vào phòng thi thật: bốc thăm 3 câu theo vị trí bạn dự tuyển, có thời gian chuẩn bị, trả lời theo đồng hồ. Máy ghi lời bạn nói thành chữ để bạn đọc lại, tự chấm theo gợi ý và biết mình thiếu ý nào. Đăng nhập để AI nhận xét theo 8 năng lực và gợi ý câu nên nói lại.</p>
		</header>

		<section class="ir-app" id="phong-van" data-ir-app aria-live="polite">
			<p class="ir-note">Đang tải phòng luyện…</p>
		</section>
		<script>window.CVC_IR=<?php echo wp_json_encode( array( 'data' => $d, 'vt' => $vt, 'tin' => $rid, 'pv' => $pv, 'li' => function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in(), 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'cvc_ir_review' ), 'login' => cvc_login_url( cvc_ir_url( $vt, $rid ) ) ) ); ?>;</script>

		<section class="ir-sec" style="margin-top:22px">
			<h2>Hội đồng thường đánh giá gì khi phỏng vấn?</h2>
			<p>Nhiều thông báo tuyển viên chức ghi phỏng vấn tập trung đánh giá năng lực <b>tư duy, giao tiếp, phán đoán tình huống, học hỏi – phát triển, diễn đạt, thái độ, tính cách</b> và năng lực khác theo yêu cầu vị trí việc làm. Phòng luyện dùng đúng các năng lực đó làm khung tự chấm (khung do Công Viên Chức đề xuất, không phải phiếu chấm của Hội đồng):</p>
			<div class="ir-crit">
				<?php foreach ( (array) ( $d['criteria'] ?? array() ) as $c ) : ?>
					<div><b><?php echo esc_html( (string) $c['name'] ); ?></b><p><?php echo esc_html( (string) $c['desc'] ); ?></p></div>
				<?php endforeach; ?>
			</div>
			<h2>Mẹo trả lời trong 30 phút</h2>
			<ul>
				<li>Dùng thời gian chuẩn bị để ghi <b>3–4 ý chính</b> cho mỗi câu, không viết thành bài.</li>
				<li>Mỗi câu nên có: <b>trả lời thẳng câu hỏi → căn cứ (quy định, nhiệm vụ của vị trí) → ví dụ cụ thể → kết luận</b>.</li>
				<li>Với tình huống: nêu vấn đề cốt lõi, các bước xử lý theo thẩm quyền của viên chức (xác minh, báo cáo, phối hợp, lập biên bản…), và cách phòng ngừa.</li>
				<li>Chia đều thời gian: câu mở đầu ngắn (2–3 phút), dành nhiều thời gian hơn cho câu nghiệp vụ và tình huống.</li>
				<li>Nói chậm, rõ, lễ phép; chưa chắc quy định thì nói khái quát, đừng đoán số liệu.</li>
			</ul>
			<p class="ir-note">Câu hỏi trong phòng luyện do Công Viên Chức biên soạn để tập, không phải đề của Hội đồng. Lời trả lời của bạn không được lưu; khi nhờ AI nhận xét, hệ thống chỉ lưu câu hỏi và kết quả nhận xét để bạn xem lại.</p>
		</section>
	</div>
</main>
<?php
get_footer();
