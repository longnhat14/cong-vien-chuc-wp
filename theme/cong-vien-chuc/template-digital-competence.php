<?php
/**
 * /nang-luc-so/ (22/12/2026, PR5 ôn thi viết Vòng 2): tích hợp năng lực số vào kế hoạch bài dạy.
 * Nguồn: TT 02/2025/TT-BGDĐT (khung năng lực số người học), CV 3456/BGDĐT-GDPT (mức theo khối lớp, yêu cầu với KHBD).
 * Ví dụ theo môn × cấp do CVC biên soạn (AI + kiểm tra độc lập) - ghi rõ trên trang, không trình bày như văn bản của Bộ.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$raw = cvc_ci_api( '/api/digital-competence', array(), null, 15, 1800 );
$d   = ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
$doc = static fn ( string $k ): array => (array) ( $d['docs'][ $k ] ?? array() );
$dl  = static function ( string $k, string $text ) use ( $doc ): string {
	$x = $doc( $k );
	return ! empty( $x['slug'] ) ? '<a href="' . esc_url( cvc_legal_document_url( (string) $x['slug'] ) ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
};

$title = 'Tích hợp năng lực số vào kế hoạch bài dạy – CV 3456 và Thông tư 02/2025';
cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( 'Mức năng lực số theo từng khối lớp (CV 3456/BGDĐT-GDPT), 6 miền và 24 năng lực thành phần (TT 02/2025), cách viết phần tích hợp năng lực số trong kế hoạch bài dạy, lỗi hay gặp và ví dụ theo từng môn – ôn thi viết giáo viên.', 160 ) );
cvc_seo_set_canonical( cvc_nls_url() );
cvc_seo_add_breadcrumb_jsonld( array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Năng lực số', 'url' => cvc_nls_url() ) ) );

$cards = (array) ( $d['cards'] ?? array() );
usort( $cards, static fn ( $a, $b ) => strcmp( (string) $a['level'], (string) $b['level'] ) ?: strcmp( (string) $a['label'], (string) $b['label'] ) );
$by    = array();
foreach ( (array) ( $d['components'] ?? array() ) as $code => $name ) {
	$by[ (int) $code ][ (string) $code ] = (string) $name;
}

get_header();
cvc_tc_styles();
?>
<style>
.nls-band{width:100%;border-collapse:collapse;font-size:15px}
.nls-band th,.nls-band td{padding:9px 10px;border-bottom:1px solid #e3e8ef;text-align:left;vertical-align:top}
.nls-band th{background:#f3f6fa;color:#0f2a4a;font-size:13px;letter-spacing:.03em}
.nls-band td:first-child{font-weight:700;white-space:nowrap}
.nls-lv{display:inline-block;padding:2px 8px;border-radius:999px;background:#e8eef6;color:#14365a;font:600 12px Arial,sans-serif;font-variant-numeric:tabular-nums}
.nls-dom{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
.nls-dom section{padding:12px 14px;border:1px solid #e3e8ef;border-radius:12px;background:#fff}
.nls-dom h3{margin:0 0 6px;font-size:15px;color:#0f2a4a}
.nls-dom ul{margin:0;padding-left:0;list-style:none;font-size:14px;line-height:1.5}
.nls-dom li{display:flex;gap:8px;margin:3px 0}
.nls-dom code{flex:none;font:600 12px/1.6 ui-monospace,Consolas,monospace;color:#7a5a1e}
.nls-steps{counter-reset:s;list-style:none;padding:0;margin:0;display:grid;gap:10px}
.nls-steps li{counter-increment:s;padding:10px 12px 10px 44px;position:relative;border-radius:10px;background:#f7f9fc}
.nls-steps li::before{content:counter(s);position:absolute;left:12px;top:10px;width:22px;height:22px;border-radius:50%;background:#14365a;color:#fff;font:700 13px/22px Arial,sans-serif;text-align:center}
.nls-err{display:grid;gap:10px}
.nls-err div{padding:10px 14px;border-left:4px solid #b44a3a;background:#fbf2f0;border-radius:0 10px 10px 0;font-size:15px;line-height:1.55}
.nls-err b{display:block;color:#7c2a1e}
.nls-err small{color:#5a6577}
.nls-filter{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 12px;font-weight:600;color:#0f2a4a}
.nls-filter select{max-width:100%;padding:8px 10px;border:1px solid #c9d3e0;border-radius:10px;font:15px Arial,sans-serif;background:#fff}
.nls-filter select:focus-visible,.nls-card button:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
.nls-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px}
.nls-card{padding:14px;border:1px solid #e3e8ef;border-radius:12px;background:#fff;display:flex;flex-direction:column;gap:8px;font-size:14.5px;line-height:1.55}
.nls-card header{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.nls-card header strong{font-size:15px;color:#0f2a4a;margin-right:auto}
.nls-card .q{padding:8px 10px;background:#f7f9fc;border-radius:8px;font-size:14px}
.nls-card .q small{display:block;color:#5a6577;font-size:12px;letter-spacing:.03em;text-transform:uppercase}
.nls-card .cp{display:flex;flex-wrap:wrap;gap:5px}
.nls-card .cp span{padding:2px 8px;border-radius:6px;background:#fbf7ee;color:#6b4e17;font-size:12.5px}
.nls-card .pl{padding:8px 10px;border:1px dashed #9fb2c8;border-radius:8px}
.nls-card .pl button{margin-top:6px;padding:5px 10px;border-radius:8px;border:1px solid #14365a;background:#fff;color:#14365a;font:600 12.5px Arial,sans-serif;cursor:pointer}
.nls-card .rv{font-size:13px;color:#5a6577}
.nls-card .rv summary{cursor:pointer;color:#7a5a1e}
.nls-note{font-size:14px;color:#5a6577}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Năng lực số' ) ) ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · KẾ HOẠCH BÀI DẠY</p>
			<h1>Tích hợp năng lực số vào kế hoạch bài dạy</h1>
			<p>Công văn 3456/BGDĐT-GDPT yêu cầu kế hoạch bài dạy "nêu rõ nội dung, hoạt động dạy học cụ thể nhằm phát triển năng lực số trong từng hoạt động/nội dung dạy học", triển khai đại trà từ năm học 2025–2026. Trang này gom đủ thứ bạn cần để viết phần đó đúng mức lớp, đúng mã năng lực.</p>
		</header>

		<?php if ( ! $d ) : ?>
			<section class="pds-box"><p>Chưa tải được dữ liệu. Vui lòng thử lại sau ít phút.</p></section>
		<?php else : ?>

		<section class="pds-box" id="muc-theo-lop">
			<h2>Mức năng lực số theo khối lớp</h2>
			<p class="es-muted">Theo Phụ lục 1 <?php echo $dl( 'guide', 'Công văn 3456/BGDĐT-GDPT' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>. Khi ghi mức trong kế hoạch bài dạy, chọn đúng dải của lớp mình dạy.</p>
			<div class="tc-table-wrap"><table class="nls-band">
				<thead><tr><th>Lớp</th><th>Mức thành thạo</th><th>Bậc</th><th>Độ phức tạp nhiệm vụ</th><th>Mức tự chủ</th></tr></thead>
				<tbody><?php foreach ( (array) $d['bands'] as $b ) : ?>
					<tr><td><?php echo esc_html( implode( ', ', array_map( 'intval', (array) $b['grades'] ) ) ); ?></td><td><?php echo esc_html( (string) $b['name'] ); ?></td><td><span class="nls-lv"><?php echo esc_html( (string) $b['levels'] ); ?></span></td><td><?php echo esc_html( (string) $b['task'] ); ?></td><td><?php echo esc_html( (string) $b['autonomy'] ); ?></td></tr>
				<?php endforeach; ?></tbody>
			</table></div>
		</section>

		<section class="pds-box" id="khung">
			<h2>6 miền, 24 năng lực thành phần</h2>
			<p class="es-muted">Theo Khung năng lực số cho người học, <?php echo $dl( 'learner', 'Thông tư 02/2025/TT-BGDĐT' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>. Ghi mã (VD 1.1) cạnh hoạt động để người chấm thấy ngay bạn đang phát triển năng lực nào.</p>
			<div class="nls-dom"><?php foreach ( (array) $d['domains'] as $n => $name ) : ?>
				<section><h3><?php echo esc_html( (int) $n . '. ' . (string) $name ); ?></h3><ul>
					<?php foreach ( (array) ( $by[ (int) $n ] ?? array() ) as $code => $cname ) : ?><li><code><?php echo esc_html( $code ); ?></code><span><?php echo esc_html( $cname ); ?></span></li><?php endforeach; ?>
				</ul></section>
			<?php endforeach; ?></div>
		</section>

		<div class="tc-cols">
			<section class="pds-box" id="cach-viet">
				<h2>Viết phần tích hợp năng lực số: 4 bước</h2>
				<ol class="nls-steps">
					<li><b>Chọn "địa chỉ" tích hợp.</b> Tìm hoạt động hoặc nội dung trong bài có cơ hội thật sự cho học sinh dùng công nghệ số – tích hợp nội môn hoặc liên môn (CV 3456, mục 2.2). Không cần hoạt động nào cũng có.</li>
					<li><b>Gắn mã năng lực và mức của lớp.</b> Chọn 1–2 năng lực thành phần trong khung trên, ghi mức theo bảng khối lớp (VD lớp 4 → Cơ bản 2, L4–L5).</li>
					<li><b>Mô tả việc học sinh làm.</b> Học sinh làm gì, với công cụ gì, tạo ra sản phẩm gì – đúng yêu cầu "nêu rõ nội dung, hoạt động dạy học cụ thể" (CV 3456, mục II.1.2.b).</li>
					<li><b>Soát quá tải và an toàn.</b> Phần tích hợp không lấn yêu cầu cần đạt của môn, phù hợp tâm lý lứa tuổi và khả năng tiếp cận công nghệ của học sinh (CV 3456); lưu ý dữ liệu cá nhân, thời gian dùng thiết bị (miền 4 – An toàn).</li>
				</ol>
			</section>
			<section class="pds-box" id="loi-hay-gap">
				<h2>Lỗi hay gặp khi viết</h2>
				<div class="nls-err">
					<div><b>Ghi chung chung "phát triển năng lực số cho học sinh".</b> Không chỉ ra hoạt động, công cụ, sản phẩm. <small>Trái yêu cầu nêu rõ hoạt động cụ thể – CV 3456, mục II.1.2.b.</small></div>
					<div><b>Chọn mức vượt lớp.</b> VD lớp 2 mà đòi học sinh tự chủ hoàn toàn, tự tìm kiếm trên mạng. <small>Lớp 1–3 là Cơ bản 1, "với sự hướng dẫn" – CV 3456, Phụ lục 1.</small></div>
					<div><b>Biến tiết học thành tiết Tin học.</b> Dành phần lớn thời gian cho thao tác phần mềm, yêu cầu cần đạt của môn bị lép vế. <small>CV 3456: tích hợp không gây quá tải; môn Tin học giữ vai trò chủ đạo về năng lực số.</small></div>
					<div><b>Bỏ qua an toàn số.</b> Cho học sinh nhỏ dùng tài khoản cá nhân, đăng ảnh có mặt học sinh lên mạng. <small>Năng lực 4.2 Bảo vệ dữ liệu cá nhân và quyền riêng tư – TT 02/2025.</small></div>
					<div><b>Nhầm khung của học sinh với khung của giáo viên.</b> Ghi "năng lực 6.3 Sư phạm AI" cho hoạt động của học sinh. <small>Mã trong kế hoạch bài dạy lấy theo khung người học TT 02/2025; TT 18/2026 là khung của giáo viên.</small></div>
					<div><b>Ghi mã năng lực không khớp hoạt động.</b> VD ghi 3.4 Lập trình cho hoạt động xem video. <small>Mã phải phản ánh đúng việc học sinh làm – đối chiếu khung TT 02/2025.</small></div>
				</div>
			</section>
		</div>

		<section class="pds-box" id="vi-du">
			<h2>Ví dụ tích hợp theo môn</h2>
			<?php if ( $cards ) : ?>
				<p class="nls-note">Ví dụ do Công Viên Chức biên soạn bằng AI, bám nguyên văn yêu cầu cần đạt của chương trình và được một mô hình khác kiểm tra độc lập; không phải hướng dẫn của Bộ GDĐT. Hãy điều chỉnh theo điều kiện lớp bạn.</p>
				<p class="nls-filter"><label for="nls-sel">Chọn môn</label> <select id="nls-sel" data-nls-sel><option value="">Tất cả môn (<?php echo (int) array_sum( array_map( static fn ( $c ) => count( (array) $c['cards'] ), $cards ) ); ?> ví dụ)</option><?php foreach ( array( 'th' => 'Tiểu học', 'thcs' => 'THCS' ) as $lv => $lvn ) : ?><optgroup label="<?php echo esc_attr( $lvn ); ?>"><?php foreach ( $cards as $c ) : if ( $c['level'] !== $lv ) { continue; } ?><option value="<?php echo esc_attr( $c['subject'] . '-' . $c['level'] ); ?>"><?php echo esc_html( (string) $c['label'] . ' (' . count( (array) $c['cards'] ) . ')' ); ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></p>
				<div class="nls-cards"><?php foreach ( $cards as $c ) : foreach ( (array) $c['cards'] as $k ) : ?>
					<article class="nls-card" data-nls-g="<?php echo esc_attr( $c['subject'] . '-' . $c['level'] ); ?>">
						<header><strong><?php echo esc_html( (string) $c['label'] . ' lớp ' . (int) $k['grade'] ); ?></strong><span class="nls-lv"><?php echo esc_html( (string) $k['band'] . ' · ' . (string) $k['level'] ); ?></span></header>
						<div class="q"><small>Yêu cầu cần đạt (nguyên văn chương trình)</small><?php echo esc_html( (string) $k['yccd'] ); ?></div>
						<div><b><?php echo esc_html( (string) $k['activity'] ); ?>:</b> <?php echo esc_html( (string) $k['task'] ); ?></div>
						<div class="cp"><?php foreach ( (array) $k['components'] as $cp ) : ?><span><?php echo esc_html( (string) $cp['code'] . ' ' . (string) $cp['name'] ); ?></span><?php endforeach; ?></div>
						<div class="pl"><b>Ghi vào kế hoạch bài dạy:</b> <span data-nls-line><?php echo esc_html( (string) $k['plan_line'] ); ?></span><br><button type="button" data-nls-copy>Sao chép câu này</button></div>
						<?php if ( '' !== (string) $k['safety'] ) : ?><div><b>An toàn, lứa tuổi:</b> <?php echo esc_html( (string) $k['safety'] ); ?></div><?php endif; ?>
						<?php if ( ! empty( $k['review'] ) ) : ?><details class="rv"><summary>Góp ý của người kiểm tra</summary><ul><?php foreach ( (array) $k['review'] as $rv ) : ?><li><?php echo esc_html( (string) $rv ); ?></li><?php endforeach; ?></ul></details><?php endif; ?>
					</article>
				<?php endforeach; endforeach; ?></div>
				<p class="nls-note">Môn Tin học không có ví dụ ở đây vì là môn giữ vai trò chủ đạo về năng lực số (CV 3456).</p>
			<?php else : ?>
				<p class="es-muted">Ví dụ theo môn đang được biên soạn.</p>
			<?php endif; ?>
		</section>

		<?php $tch = (array) ( $d['teacher'] ?? array() ); if ( ! empty( $tch['domains'] ) ) : $tby = array(); foreach ( (array) $tch['components'] as $code => $name ) { $tby[ (int) $code ][ (string) $code ] = (string) $name; } ?>
		<section class="pds-box" id="giao-vien">
			<h2>Năng lực số của chính giáo viên – Thông tư 18/2026</h2>
			<p><?php echo $dl( 'teacher', 'Thông tư 18/2026/TT-BGDĐT' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> ban hành Khung năng lực số đối với giáo viên, cán bộ quản lý cơ sở giáo dục mầm non, phổ thông và giáo dục thường xuyên, có hiệu lực từ 12/5/2026 (Điều 4). Khung là cơ sở để giáo viên tự đánh giá và xác định nhu cầu bồi dưỡng (Điều 2). Cấu trúc: 6 miền năng lực, 20 năng lực thành phần, mỗi miền mô tả theo 3 cấp độ.</p>
			<p class="es-muted">Phân biệt khi viết bài: khung TT 02/2025 ở trên là năng lực số của <b>học sinh</b> – cái bạn phát triển cho học sinh trong kế hoạch bài dạy; khung TT 18/2026 là năng lực số của <b>giáo viên</b> – cái bạn cần có để dạy.</p>
			<div class="nls-dom"><?php foreach ( (array) $tch['domains'] as $n => $name ) : ?>
				<section><h3><?php echo esc_html( 'Miền ' . (int) $n . '. ' . (string) $name ); ?></h3><ul>
					<?php foreach ( (array) ( $tby[ (int) $n ] ?? array() ) as $code => $cname ) : ?><li><code><?php echo esc_html( $code ); ?></code><span><?php echo esc_html( $cname ); ?></span></li><?php endforeach; ?>
				</ul></section>
			<?php endforeach; ?></div>
			<h3>3 cấp độ</h3>
			<ul><?php foreach ( (array) $tch['levels'] as $lv => $def ) : ?><li><b><?php echo esc_html( (string) $lv ); ?>:</b> <?php echo esc_html( (string) $def ); ?></li><?php endforeach; ?></ul>
			<p class="es-muted">Phụ lục của Thông tư có bảng mô tả chi tiết riêng cho giáo viên mầm non, giáo viên phổ thông và giáo dục thường xuyên, và cán bộ quản lý (khung cán bộ quản lý có năng lực thành phần riêng) – xem trong toàn văn.</p>
		</section>
		<?php endif; ?>

		<div class="tc-cols">
			<section class="pds-box">
				<h2>Luyện ngay</h2>
				<ul>
					<li><a href="<?php echo esc_url( cvc_lp_url() ); ?>">Xưởng kế hoạch bài dạy</a> – soạn theo khung CV 2345 / CV 5512 có ô tích hợp năng lực số, nhận nhận xét theo tiêu chí.</li>
					<li><a href="<?php echo esc_url( cvc_tc_url( 'tieu-hoc', 'nang-luc-so-ai' ) ); ?>">Tình huống sư phạm: năng lực số, AI và an toàn số (Tiểu học)</a></li>
					<li><a href="<?php echo esc_url( cvc_tc_url( 'thcs', 'nang-luc-so-ai' ) ); ?>">Tình huống sư phạm: năng lực số, AI và an toàn số (THCS)</a></li>
					<li><a href="<?php echo esc_url( cvc_gr_url() ); ?>">Yêu cầu cần đạt theo môn và lớp</a></li>
				</ul>
			</section>
			<section class="pds-box gr-src">
				<h2>Văn bản gốc</h2>
				<ul>
					<li><?php echo $dl( 'guide', 'Công văn 3456/BGDĐT-GDPT' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> – hướng dẫn tích hợp năng lực số trong dạy học.</li>
					<li><?php echo $dl( 'learner', 'Thông tư 02/2025/TT-BGDĐT' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> – Khung năng lực số cho người học.</li>
					<?php if ( $doc( 'teacher' ) ) : ?><li><?php echo $dl( 'teacher', 'Thông tư 18/2026/TT-BGDĐT' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> – năng lực số của nhà giáo.</li><?php endif; ?>
				</ul>
			</section>
		</div>
		<?php endif; ?>
	</div>
</main>
<script>
(function(){
	var sel=document.querySelector('[data-nls-sel]'),cs=document.querySelectorAll('[data-nls-g]');
	if(sel){sel.addEventListener('change',function(){var f=sel.value;cs.forEach(function(c){c.hidden=f!==''&&c.getAttribute('data-nls-g')!==f;});});}
	document.querySelectorAll('[data-nls-copy]').forEach(function(btn){btn.addEventListener('click',function(){var t=btn.parentNode.querySelector('[data-nls-line]').textContent;if(navigator.clipboard){navigator.clipboard.writeText(t).then(function(){btn.textContent='Đã sao chép';});}});});
})();
</script>
<?php
get_footer();
