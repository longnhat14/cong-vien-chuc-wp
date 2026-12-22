<?php
/**
 * /lo-trinh-on-thi-viet/ (22/12/2026, PR6 ôn thi viết Vòng 2): lộ trình 21 ngày nối các công cụ ôn thi viết giáo viên.
 * Trang tĩnh, không dùng AI. Đánh dấu "đã làm" lưu trên trình duyệt người xem (localStorage).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title = 'Lộ trình 21 ngày ôn thi viết giáo viên (Vòng 2)';
cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( 'Kế hoạch ôn thi viết tuyển viên chức giáo viên trong 21 ngày: nắm yêu cầu cần đạt, khung trả lời nghiệp vụ, tình huống sư phạm, kế hoạch bài dạy có tích hợp năng lực số, viết bài nhận chấm và thi thử trọn đề có tính giờ.', 160 ) );
cvc_seo_set_canonical( cvc_roadmap_url() );
$crumbs = array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Ôn thi viết giáo viên', 'url' => cvc_tc_url() ), array( 'label' => 'Lộ trình 21 ngày' ) );
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $c ) => $c + array( 'url' => cvc_roadmap_url() ), $crumbs ) );

// Liên kết theo cấp: [mặc định tiểu học, data-mn, data-thcs].
$lv = static fn ( string $topic = '' ): array => array( cvc_tc_url( 'tieu-hoc', $topic ), cvc_tc_url( 'mam-non', $topic ), cvc_tc_url( 'thcs', $topic ) );
$a  = static function ( $href, string $text ): string {
	if ( is_array( $href ) ) {
		return '<a href="' . esc_url( $href[0] ) . '" data-lv-th="' . esc_url( $href[0] ) . '" data-lv-mn="' . esc_url( $href[1] ) . '" data-lv-thcs="' . esc_url( $href[2] ) . '">' . esc_html( $text ) . '</a>';
	}
	return '<a href="' . esc_url( $href ) . '">' . esc_html( $text ) . '</a>';
};

$weeks = array(
	array(
		'name' => 'Tuần 1 – Nắm khung, nắm căn cứ',
		'goal' => 'Biết đề hỏi gì, mỗi phần bao nhiêu điểm, và có sẵn "bộ khung" để trả lời.',
		'days' => array(
			array( '1', 'Xem cấu trúc đề của cấp mình: số phần, điểm, thời gian. Mở một đề thi thử, chỉ đọc đề, chưa viết.', $a( $lv(), 'Đề thi thử theo cấp học' ) ),
			array( '2–3', 'Đọc yêu cầu cần đạt môn và lớp mình dạy; chép 5–7 yêu cầu tiêu biểu vào sổ để dùng khi viết mục tiêu bài dạy.', $a( cvc_gr_url(), 'Yêu cầu cần đạt theo môn và lớp' ), 'Tiểu học, THCS' ),
			array( '4', 'Học khung trả lời các câu nghiệp vụ hay gặp (đánh giá học sinh, kế hoạch bài dạy, nhiệm vụ giáo viên).', $a( $lv(), 'Khung trả lời nghiệp vụ' ) ),
			array( '5', 'Nắm mức năng lực số theo khối lớp và 24 năng lực thành phần; đọc 3 ví dụ cùng môn.', $a( cvc_nls_url(), 'Tích hợp năng lực số' ), 'Tiểu học, THCS' ),
			array( '6', 'Đọc 3 bài mẫu có chú giải: so bài tốt với bài yếu, ghi lại vì sao bài yếu mất điểm.', $a( cvc_em_url(), 'Bài mẫu có chú giải' ) ),
			array( '7', 'Viết câu đầu tiên (một câu chuyên môn) đúng số phút gợi ý, gửi chấm, đọc kỹ từng tiêu chí.', $a( $lv(), 'Chọn câu trong đề thi thử để viết' ) ),
		),
	),
	array(
		'name' => 'Tuần 2 – Luyện từng dạng câu',
		'goal' => 'Mỗi dạng câu viết ít nhất 2 lần, lần sau sửa theo nhận xét lần trước.',
		'days' => array(
			array( '8–9', 'Soạn trọn một kế hoạch bài dạy theo khung CV 2345 (tiểu học) hoặc CV 5512 (THCS), có ô tích hợp năng lực số; gửi nhận xét.', $a( cvc_lp_url(), 'Xưởng kế hoạch bài dạy' ), 'Tiểu học, THCS' ),
			array( '10–11', 'Mỗi ngày 2 chủ đề tình huống sư phạm: tự viết trước theo cách trả lời gợi ý trên trang, rồi mới mở bài tham khảo.', $a( $lv(), 'Tình huống sư phạm theo cấp' ) ),
			array( '12', 'Viết lại câu ngày 7 theo phần "Sửa" của kết quả chấm; so điểm hai lần.', $a( cvc_eg_url(), 'Bài đã nộp chấm' ) ),
			array( '13', 'Viết một câu nghiệp vụ, gửi chấm. Kiểm tra lại số hiệu văn bản đã nêu.', $a( $lv(), 'Đề thi thử theo cấp học' ) ),
			array( '14', 'Ôn tập: lập "sổ lỗi" từ các lần chấm – tiêu chí nào hay bị thiếu, căn cứ nào hay nhầm.', '' ),
		),
	),
	array(
		'name' => 'Tuần 3 – Thi thử trọn đề',
		'goal' => 'Quen áp lực thời gian, không bỏ dở câu nào.',
		'days' => array(
			array( '15', 'Vào phòng thi viết: làm trọn đề, đúng giờ, không mở tài liệu. Chia thời gian theo bảng phân bổ.', $a( $lv(), 'Chọn đề rồi bấm "Vào phòng thi"' ) ),
			array( '16', 'Chữa bài: xem điểm từng câu, viết lại câu thấp điểm nhất.', '' ),
			array( '17', 'Luyện tốc độ: viết một câu trong đúng số phút gợi ý, dừng khi hết giờ.', '' ),
			array( '18', 'Thi thử lần 2 với đề khác.', $a( $lv(), 'Đề thi thử theo cấp học' ) ),
			array( '19', 'So kết quả hai lần thi thử; ôn lại các tiêu chí còn thiếu.', '' ),
			array( '20', 'Ôn nhẹ: số hiệu văn bản hay nhầm, dàn ý các dạng câu, mức năng lực số theo lớp.', $a( cvc_nls_url( 'muc-theo-lop' ), 'Bảng mức theo khối lớp' ) ),
			array( '21', 'Nghỉ ngơi, chuẩn bị giấy tờ, xem lại địa điểm và giờ thi trong thông báo của Hội đồng tuyển dụng.', '' ),
		),
	),
);

get_header();
cvc_tc_styles();
?>
<style>
.rm-lv{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0 0 4px;font-weight:600;color:#0f2a4a}
.rm-lv button{padding:6px 12px;border-radius:999px;border:1px solid #c9d3e0;background:#fff;color:#14365a;font:600 14px Arial,sans-serif;cursor:pointer}
.rm-lv button[aria-pressed="true"]{background:#14365a;border-color:#14365a;color:#fff}
.rm-lv button:focus-visible,.rm-day input:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
.rm-week h2{margin-bottom:2px}
.rm-goal{margin:0 0 12px;color:#55657a}
.rm-days{list-style:none;margin:0;padding:0;display:grid;gap:8px}
.rm-day{display:grid;grid-template-columns:auto 64px minmax(0,1fr);gap:10px;align-items:start;padding:10px 12px;border:1px solid #e3e8ef;border-radius:10px;background:#fff}
.rm-day input{width:18px;height:18px;margin-top:3px}
.rm-n{font:700 13px/1.6 Arial,sans-serif;color:#7a5a1e;font-variant-numeric:tabular-nums;white-space:nowrap}
.rm-t{font-size:15px;line-height:1.55}
.rm-t a{font-weight:600;color:#14365a;text-decoration:underline;text-underline-offset:2px}
.rm-only{display:inline-block;margin-left:6px;padding:0 7px;border-radius:6px;background:#f3f6fa;color:#55657a;font-size:12px}
.rm-day.is-done{background:#f4faf6;border-color:#cfe6d8}
.rm-day.is-done .rm-t{color:#55657a}
.rm-prog{font-size:14px;color:#3d4b5c;font-variant-numeric:tabular-nums}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · VÒNG 2</p>
			<h1>Lộ trình 21 ngày ôn thi viết</h1>
			<p>Mỗi ngày một việc cụ thể, mỗi việc dẫn tới đúng công cụ. Tuần 1 nắm khung, tuần 2 luyện từng dạng câu, tuần 3 thi thử trọn đề có tính giờ.</p>
		</header>

		<section class="pds-box">
			<div class="rm-lv" role="group" aria-label="Cấp học dự thi">Cấp dự thi: <button type="button" data-lv="mn" aria-pressed="false">Mầm non</button><button type="button" data-lv="th" aria-pressed="true">Tiểu học</button><button type="button" data-lv="thcs" aria-pressed="false">THCS</button></div>
			<p class="es-muted">Liên kết trong lộ trình đổi theo cấp bạn chọn. Giáo viên mầm non: các ngày có nhãn "Tiểu học, THCS" thay bằng ôn Chương trình giáo dục mầm non và tình huống mầm non.</p>
			<p class="rm-prog" role="status"><span data-rm-done>0</span>/21 ngày đã làm (lưu trên trình duyệt này)</p>
		</section>

		<?php foreach ( $weeks as $w ) : ?>
			<section class="pds-box rm-week">
				<h2><?php echo esc_html( $w['name'] ); ?></h2>
				<p class="rm-goal"><?php echo esc_html( $w['goal'] ); ?></p>
				<ol class="rm-days">
					<?php foreach ( $w['days'] as $day ) : $id = 'rm-' . sanitize_title( $day[0] ); ?>
						<li class="rm-day" data-rm="<?php echo esc_attr( $day[0] ); ?>">
							<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" aria-label="<?php echo esc_attr( 'Đã làm ngày ' . $day[0] ); ?>">
							<label class="rm-n" for="<?php echo esc_attr( $id ); ?>">Ngày <?php echo esc_html( $day[0] ); ?></label>
							<div class="rm-t"><?php echo esc_html( $day[1] ); ?><?php if ( '' !== $day[2] ) : ?> → <?php echo $day[2]; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?><?php if ( ! empty( $day[3] ) ) : ?><span class="rm-only"><?php echo esc_html( $day[3] ); ?></span><?php endif; ?></div>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endforeach; ?>

		<section class="pds-box">
			<h2>Mỗi ngày nên làm thế nào</h2>
			<ul>
				<li>Viết tay hoặc gõ trong đúng số phút gợi ý cạnh mỗi câu – thi thật không có thời gian chỉnh sửa nhiều.</li>
				<li>Luôn lập dàn ý trước khi viết: bài mất điểm nhiều nhất thường do thiếu ý ở cuối, không phải do viết dở.</li>
				<li>Chỉ nêu số hiệu văn bản khi chắc chắn đúng; nếu không nhớ chính xác, nêu tên văn bản và nội dung quy định.</li>
				<li>Sau mỗi lần chấm, đọc mục "Sửa" của tiêu chí thấp nhất và viết lại đúng đoạn đó.</li>
			</ul>
		</section>
	</div>
</main>
<script>
(function(){
	var KEY='cvc_roadmap_v1',st={lv:'th',done:{}};
	try{var x=JSON.parse(localStorage.getItem(KEY)||'{}');if(x&&typeof x==='object'){st.lv=x.lv||'th';st.done=x.done||{};}}catch(e){}
	function save(){try{localStorage.setItem(KEY,JSON.stringify(st));}catch(e){}}
	function lv(v){st.lv=v;document.querySelectorAll('[data-lv]').forEach(function(b){b.setAttribute('aria-pressed',b.getAttribute('data-lv')===v?'true':'false');});
		document.querySelectorAll('[data-lv-th]').forEach(function(a){a.href=a.getAttribute('data-lv-'+v)||a.getAttribute('data-lv-th');});}
	function count(){var n=0;document.querySelectorAll('[data-rm]').forEach(function(li){var k=li.getAttribute('data-rm');if(st.done[k]){var p=k.split('–');n+=p.length>1?(+p[1]-+p[0]+1):1;}});var el=document.querySelector('[data-rm-done]');if(el)el.textContent=n;}
	document.querySelectorAll('[data-lv]').forEach(function(b){b.addEventListener('click',function(){lv(b.getAttribute('data-lv'));save();});});
	document.querySelectorAll('[data-rm]').forEach(function(li){var k=li.getAttribute('data-rm'),cb=li.querySelector('input');cb.checked=!!st.done[k];li.classList.toggle('is-done',cb.checked);
		cb.addEventListener('change',function(){if(cb.checked){st.done[k]=1;}else{delete st.done[k];}li.classList.toggle('is-done',cb.checked);count();save();});});
	lv(st.lv);count();
})();
</script>
<?php
get_footer();
