<?php
/**
 * 24/12/2026: "Tờ đề" đề thi thử tự luận trình bày như đề thật (A4, Times New Roman, đầu đề 2 cột, Câu I: (50,0 điểm),
 * 1. (25,0 điểm), ngữ liệu trong khung, HẾT, Ghi chú) + tờ "Hướng dẫn chấm – biểu điểm".
 * Đầu đề ghi CÔNG VIÊN CHỨC – ĐỀ THI THỬ, KHÔNG dùng tên cơ quan / "ĐỀ CHÍNH THỨC" (tránh bị hiểu là đề thật bị lộ / đề giả).
 * Kế hoạch: project doc claude/ke-hoach-to-de-giong-de-that.md.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Điểm kiểu đề thật: 25 -> "25,0"; 12.5 -> "12,5"; 0.25 -> "0,25". */
function cvc_paper_pts( $v ): string {
	$v = round( (float) $v, 2 );
	$s = number_format( $v, 2, ',', '' );
	$s = rtrim( $s, '0' );

	return str_ends_with( $s, ',' ) ? $s . '0' : $s;
}

/** Cấp học hiển thị trên đầu đề. */
function cvc_paper_level( string $level ): string {
	return array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'Trung học cơ sở', 'THPT' => 'Trung học phổ thông' )[ $level ] ?? $level;
}

/** Đoạn văn nhiều dòng -> HTML đã escape (giữ xuống dòng). */
function cvc_paper_text( string $t ): string {
	return nl2br( esc_html( function_exists( 'cvc_essay_math' ) ? cvc_essay_math( $t ) : $t ) );
}

/**
 * HTML tờ đề. $d = dữ liệu /api/essay-sets/{slug}; $kind = 'de' (đề) | 'hdc' (hướng dẫn chấm).
 * $questions (tuỳ chọn): bộ câu riêng của một lượt thi (phòng thi xoay Phần III) – mảng [part, part_name, label, points, question, stem?, material?, material_source?].
 */
function cvc_essay_paper( array $d, string $kind = 'de', ?array $questions = null ): string {
	$bp      = (array) ( $d['blueprint'] ?? array() );
	$minutes = (int) ( $bp['minutes'] ?? 180 );
	$year    = (int) ( $d['year'] ?? 0 );
	$no      = (int) ( $d['variant'] ?? 1 );
	$syl     = (array) ( $d['syllabus'] ?? array() );
	$num     = trim( (string) preg_replace( '/^số\s+/iu', '', (string) ( $syl['notice_number'] ?? '' ) ) );
	$prov    = trim( (string) preg_replace( '/^(Tỉnh|Thành phố)\s+/u', '', (string) ( $d['recruitment']['province'] ?? '' ) ) );
	$subject = trim( (string) ( $d['subject'] ?? '' ) );
	$level   = cvc_paper_level( (string) ( $d['level'] ?? '' ) );
	$mon     = '' !== $subject ? $subject : ( 'MN' === ( $d['level'] ?? '' ) ? 'Chuyên môn nghiệp vụ' : 'Chuyên môn' );
	// 25/12/2026: kỳ thi giảng (thực hành giảng dạy) – phiếu đề "Câu 1/2/3", ghi thời gian chuẩn bị + thời gian thi theo cấp.
	$pr      = is_array( $syl['practice'] ?? null ) ? (array) $syl['practice'] : array();
	$is_pr   = 'thuc_hanh' === ( $syl['kind'] ?? '' ) && $pr;
	// 26/12/2026 (P3): đề viết ngành (Ban QLDA, phát triển quỹ đất…) – tiêu đề kỳ tuyển viên chức, môn nghiệp vụ chuyên ngành theo vị trí.
	$is_sec  = ! empty( $syl['sector'] );
	if ( $is_sec ) {
		$mon = 'Nghiệp vụ chuyên ngành – vị trí ' . trim( (string) preg_replace( '/^viên chức\s+/u', '', (string) ( $d['position_label'] ?? '' ) ) );
	}

	// Gom câu theo phần.
	$parts = array();
	if ( null !== $questions ) {
		foreach ( $questions as $q ) {
			$k = (string) ( $q['part'] ?? '' );
			if ( ! isset( $parts[ $k ] ) ) {
				$parts[ $k ] = array( 'part' => $k, 'name' => (string) ( $q['part_name'] ?? '' ), 'points' => 0.0, 'questions' => array() );
			}
			$parts[ $k ]['points']     += (float) ( $q['points'] ?? 0 );
			$parts[ $k ]['questions'][] = $q;
		}
		$parts = array_values( $parts );
	} else {
		$parts = array_values( array_filter( (array) ( $d['parts'] ?? array() ), 'is_array' ) );
	}
	$n_q = array_sum( array_map( static fn ( $p ) => count( (array) ( $p['questions'] ?? array() ) ), $parts ) );

	ob_start();
	?>
	<article class="cvp-paper<?php echo 'hdc' === $kind ? ' is-hdc' : ''; ?>" lang="vi">
		<div class="cvp-wm" aria-hidden="true"><span>congvienchuc.com · Đề luyện tập</span></div>
		<table class="cvp-head" role="presentation">
			<tr>
				<td class="cvp-hl">
					<div class="cvp-org">CÔNG VIÊN CHỨC</div>
					<div class="cvp-org2">congvienchuc.com</div>
					<div class="cvp-box"><?php echo 'hdc' === $kind ? 'HƯỚNG DẪN CHẤM' : ( $is_pr ? 'ĐỀ THI GIẢNG SỐ ' : 'ĐỀ THI THỬ SỐ ' ) . (int) $no; ?></div>
					<div class="cvp-pages"><?php echo 'hdc' === $kind ? '(' . ( $is_pr ? 'Đề thi giảng số ' : 'Đề thi thử số ' ) . (int) $no . ')' : '(Đề thi gồm có ' . (int) $n_q . ' câu)'; ?></div>
				</td>
				<td class="cvp-hr">
					<div class="cvp-exam">KỲ TUYỂN DỤNG <?php echo $is_sec ? 'VIÊN CHỨC' : 'GIÁO VIÊN'; ?><?php echo $year ? ' NĂM ' . (int) $year : ''; ?></div>
					<div class="cvp-exam2"><?php echo esc_html( 'ĐỀ LUYỆN TẬP' . ( '' !== $prov ? ' – ' . mb_strtoupper( $prov ) : '' ) ); ?></div>
					<div class="cvp-meta">Môn thi: <?php echo esc_html( $mon ); ?><?php echo $is_sec ? '' : esc_html( ', cấp: ' . $level ); ?></div>
					<?php if ( $is_pr ) : ?>
					<div class="cvp-meta">Hình thức: thực hành giảng dạy<?php echo ! empty( $pr['grade_label'] ) ? esc_html( ' (' . $pr['grade_label'] . ')' ) : ''; ?></div>
					<div class="cvp-meta">Chuẩn bị: <?php echo (int) ( $pr['prep_minutes'] ?? 15 ); ?> phút · Thi: không quá <?php echo (int) ( $pr['teach_minutes'] ?? 45 ); ?> phút</div>
					<?php else : ?>
					<div class="cvp-meta">Thời gian làm bài: <?php echo (int) $minutes; ?> phút</div>
					<?php endif; ?>
				</td>
			</tr>
		</table>

		<?php if ( 'hdc' === $kind ) : ?>
			<p class="cvp-hdc-note"><i>Hướng dẫn chấm gợi ý do Công Viên Chức biên soạn để tự chấm; giám khảo thật chấm theo hướng dẫn chấm của Hội đồng. Điểm lẻ đến 0,25.</i></p>
		<?php endif; ?>

		<?php foreach ( $parts as $p ) : ?>
			<?php
			$qs     = array_values( (array) ( $p['questions'] ?? array() ) );
			$single = 1 === count( $qs );
			?>
			<section class="cvp-cau">
				<p class="cvp-cau-h"><b>Câu <?php echo esc_html( $is_pr ? (string) ( array_search( (string) ( $p['part'] ?? '' ), array( 'I', 'II', 'III' ), true ) + 1 ) : (string) ( $p['part'] ?? '' ) ); ?>: (<?php echo esc_html( cvc_paper_pts( $p['points'] ?? 0 ) ); ?> điểm)</b></p>
				<?php foreach ( $qs as $i => $q ) : ?>
					<?php
					$stem = (string) ( $q['stem'] ?? $q['question'] ?? '' );
					$mat  = (string) ( $q['material'] ?? '' );
					$src  = (string) ( $q['material_source'] ?? '' );
					if ( '' !== $src && str_ends_with( rtrim( $mat ), rtrim( $src ) ) ) {
						$src = ''; // nguồn đã nằm cuối ngữ liệu – không in lần hai
					}
					?>
					<div class="cvp-y">
						<?php if ( 'hdc' === $kind ) : ?>
							<p class="cvp-y-h"><b><?php echo $single ? '' : esc_html( ( $i + 1 ) . '. ' ); ?></b><i>(<?php echo esc_html( cvc_paper_pts( $q['points'] ?? 0 ) ); ?> điểm)</i> <?php echo esc_html( wp_trim_words( $stem, 30, '…' ) ); ?></p>
							<table class="cvp-hdc">
								<thead><tr><th>Nội dung cần đạt</th><th class="cvp-hdc-pt">Điểm</th></tr></thead>
								<tbody>
									<?php foreach ( (array) ( $q['rubric'] ?? array() ) as $r ) : ?>
										<tr><td><?php echo function_exists( 'cvc_essay_emph' ) ? cvc_essay_emph( (string) $r['criterion'], false ) : esc_html( (string) $r['criterion'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td><td class="cvp-hdc-pt"><?php echo esc_html( cvc_paper_pts( $r['points'] ?? 0 ) ); ?></td></tr>
									<?php endforeach; ?>
								</tbody>
							</table>
							<?php if ( ! empty( $q['outline'] ) ) : ?>
								<p class="cvp-hdc-sub"><b>Dàn ý gợi ý:</b></p>
								<ol class="cvp-ol es-emph"><?php foreach ( (array) $q['outline'] as $o ) : ?><li><?php echo function_exists( 'cvc_essay_emph' ) ? cvc_essay_emph( (string) $o ) : esc_html( (string) $o ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?></ol>
							<?php endif; ?>
						<?php else : ?>
							<p class="cvp-y-h"><?php if ( ! $single ) : ?><b><?php echo (int) ( $i + 1 ); ?>.</b> <i>(<?php echo esc_html( cvc_paper_pts( $q['points'] ?? 0 ) ); ?> điểm)</i> <?php endif; ?><?php echo cvc_paper_text( $stem ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							<?php if ( '' !== $mat ) : ?>
								<div class="cvp-mat"><?php echo cvc_paper_text( $mat ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
								<?php if ( '' !== $src ) : ?><p class="cvp-src"><i><?php echo esc_html( $src ); ?></i></p><?php endif; ?>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>

		<p class="cvp-end">————— HẾT —————</p>
		<?php if ( 'de' === $kind ) : ?><p class="cvp-gc"><b>Ghi chú:</b> <i><?php echo $is_pr ? 'Thí sinh không được sử dụng sách giáo khoa hoặc bất kỳ tài liệu nào khác trong thời gian chuẩn bị và khi thi.' : 'Giám thị không giải thích gì thêm.'; ?></i></p><?php endif; ?>
		<p class="cvp-foot">Đề luyện tập do Công Viên Chức biên soạn<?php echo '' !== $num ? esc_html( ' theo ' . $num ) : ''; ?> – không phải đề của Hội đồng tuyển dụng · congvienchuc.com</p>
	</article>
	<?php
	return (string) ob_get_clean();
}

/** CSS tờ đề (in một lần). */
function cvc_essay_paper_css(): string {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;

	return '<style>
.cvp-paper{position:relative;box-sizing:border-box;width:210mm;max-width:100%;margin:0 auto;padding:18mm 18mm 16mm 22mm;background:#fff;color:#000;font:14pt/1.45 "Times New Roman",Tinos,"Liberation Serif",Times,serif;box-shadow:0 2px 14px rgba(15,42,74,.18);text-align:justify;overflow:hidden}
.cvp-paper p{margin:0 0 6pt}
.cvp-wm{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;z-index:0;background:url("data:image/svg+xml,%3Csvg%20xmlns=%27http://www.w3.org/2000/svg%27%20width=%27300%27%20height=%27190%27%3E%3Cg%20transform=%27rotate(-28%20150%2095)%27%20font-family=%27Arial,sans-serif%27%20font-weight=%27700%27%20fill=%27%2314365a%27%20fill-opacity=%270.15%27%20text-anchor=%27middle%27%3E%3Ctext%20x=%27150%27%20y=%2788%27%20font-size=%2719%27%3Econgvienchuc.com%3C/text%3E%3Ctext%20x=%27150%27%20y=%27112%27%20font-size=%2712%27%3E%C2%A9%20C%C3%B4ng%20Vi%C3%AAn%20Ch%E1%BB%A9c%20%E2%80%93%20%C4%91%E1%BB%81%20luy%E1%BB%87n%20t%E1%BA%ADp%3C/text%3E%3C/g%3E%3C/svg%3E") repeat;background-size:300px 190px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.cvp-wm span{transform:rotate(-30deg);font:700 40pt/1 Arial,sans-serif;color:rgba(20,54,90,.11);white-space:nowrap}
.cvp-paper>:not(.cvp-wm){position:relative;z-index:1}
.cvp-head{width:100%;border-collapse:collapse;margin:0 0 12pt;text-align:center}
.cvp-head td{vertical-align:top;padding:0 4pt;font-size:13pt;line-height:1.35}
.cvp-hl{width:42%}
.cvp-org{font-weight:700;text-decoration:underline;text-underline-offset:3px}
.cvp-org2{font-size:12pt;margin:0 0 6pt}
.cvp-box{display:inline-block;border:1px solid #000;padding:3pt 10pt;font-weight:700;margin:2pt 0 3pt}
.cvp-pages{font-style:italic;font-size:12pt}
.cvp-exam{font-weight:700}
.cvp-exam2{font-weight:700;font-size:12.5pt;margin:0 0 6pt}
.cvp-meta{font-size:13pt}
.cvp-cau{margin:0 0 8pt}
.cvp-cau-h{margin:6pt 0 4pt!important}
.cvp-y{margin:0 0 6pt;text-indent:0}
.cvp-y-h{text-indent:1.0cm}
.cvp-mat{border:1px solid #000;padding:6pt 9pt;margin:4pt 0 3pt;text-align:left}
.cvp-src{text-align:center;font-size:12.5pt}
.cvp-end{text-align:center;margin:12pt 0 4pt!important;font-weight:700}
.cvp-gc{text-align:center}
.cvp-foot{margin-top:14pt!important;padding-top:6pt;border-top:1px solid #999;font:italic 10.5pt/1.4 "Times New Roman",Times,serif;color:#333;text-align:center}
.cvp-hdc{width:100%;border-collapse:collapse;margin:4pt 0 6pt;font-size:12.5pt}
.cvp-hdc th,.cvp-hdc td{border:1px solid #000;padding:4pt 6pt;vertical-align:top;text-align:left}
.cvp-hdc th{background:#f2f2f2}
.cvp-hdc-pt{width:16%;text-align:center!important;white-space:nowrap}
.cvp-hdc-note{text-align:center}
.cvp-hdc-sub{margin:4pt 0 2pt!important}
.cvp-ol{margin:0 0 6pt;padding-left:22pt}
.cvp-ol li{margin:2pt 0}
@media (max-width:820px){.cvp-paper{padding:7% 6%;font-size:12pt}.cvp-head td{font-size:11pt}.cvp-wm span{font-size:26pt}.cvp-wm{background-size:240px 152px}}
@media (max-width:480px){.cvp-head,.cvp-head tbody,.cvp-head tr,.cvp-head td{display:block;width:100%}.cvp-hl{margin-bottom:8pt}}
/* Lớp phủ xem trước */
.cvp-ov{position:fixed;inset:0;z-index:9999;background:#5b6573;display:flex;flex-direction:column}
.cvp-ov[hidden]{display:none}
.cvp-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;padding:calc(8px + env(safe-area-inset-top,0px)) 12px 8px;background:#0f2a4a;color:#fff}
.cvp-bar b{font:700 15px Arial,sans-serif}
.cvp-acts{display:flex;flex-wrap:wrap;gap:6px}
.cvp-msg{flex-basis:100%;font:13px Arial,sans-serif;color:#f3d9a4}.cvp-msg:empty{display:none}
.cvp-btn{font-family:Arial,sans-serif!important;line-height:1.2!important}
.cvp-btn{display:inline-flex;align-items:center;gap:4px;padding:8px 12px;border-radius:8px;border:1px solid #c9a05a;background:#c9a05a;color:#0f2a4a;font:700 14px Arial,sans-serif;text-decoration:none;cursor:pointer}
.cvp-btn.is-ghost{background:transparent;color:#fff;border-color:#ffffff66}
.cvp-btn[aria-pressed="true"]{background:#fff;color:#0f2a4a;border-color:#fff}
.cvp-btn:focus-visible{outline:2px solid #fff;outline-offset:2px}
.cvp-scroll{flex:1;overflow:auto;padding:18px 10px calc(28px + env(safe-area-inset-bottom,0px))}
.cvp-zoom{transform-origin:top center;transition:transform .15s}
.cvp-sheet+.cvp-sheet{margin-top:18px}
.cvp-sep{display:flex;align-items:center;gap:12px;max-width:210mm;margin:22px auto 14px;color:#fff;font:700 14px Arial,sans-serif;letter-spacing:.04em;text-transform:uppercase}.cvp-sep::before,.cvp-sep::after{content:"";flex:1;height:1px;background:#ffffff66}
.cvp-bar b small{font-weight:400;opacity:.85}
.cvp-thumb{display:block;width:100%;max-width:300px;height:220px;overflow:hidden;border:1px solid #d8dfe8;border-radius:10px;background:#5b6573;cursor:zoom-in;position:relative;padding:0}
.cvp-thumb .cvp-paper{transform:scale(.36);transform-origin:top left;width:210mm!important;max-width:none!important;padding:18mm 18mm 16mm 22mm!important;font-size:14pt!important;position:absolute;left:8px;top:8px;box-shadow:none;pointer-events:none}.cvp-thumb .cvp-head,.cvp-thumb .cvp-head tbody,.cvp-thumb .cvp-head tr{display:table!important;width:100%!important}.cvp-thumb .cvp-head tbody{display:table-row-group!important}.cvp-thumb .cvp-head tr{display:table-row!important}.cvp-thumb .cvp-head td{display:table-cell!important;font-size:13pt!important}.cvp-thumb .cvp-hl{width:42%!important}
.cvp-thumb::after{content:"Xem như đề thật";position:absolute;left:8px;bottom:8px;padding:4px 8px;border-radius:6px;background:#0f2a4a;color:#fff;font:700 12.5px Arial,sans-serif}
@media print{.cvp-sep{display:none}.cvp-sep+.cvp-sheet{break-before:page}body>*:not(.cvp-ov){display:none!important}.cvp-ov{position:static;background:#fff}.cvp-bar{display:none}.cvp-scroll{overflow:visible;padding:0}.cvp-zoom{transform:none!important}.cvp-paper{box-shadow:none;width:auto;padding:0}.cvp-sheet+.cvp-sheet{break-before:page}@page{size:A4;margin:18mm 18mm 16mm 22mm}}
</style>';
}

/**
 * Nút "Xem như đề thật" + lớp phủ xem trước (đề / hướng dẫn chấm), nút Làm đề này.
 * $exam_url: link phòng thi ('' = không hiện nút); $hdc: có tờ hướng dẫn chấm không;
 * $questions: bộ câu riêng của lượt thi (phòng thi); $thumb: có ảnh thu nhỏ không (false = trang tự đặt nút [data-cvp-open]).
 */
function cvc_essay_paper_viewer( array $d, string $exam_url, bool $hdc = true, ?array $questions = null, bool $thumb = true ): string {
	$de   = cvc_essay_paper( $d, 'de', $questions );
	$html = cvc_essay_paper_css();
	if ( $thumb ) {
		$html .= '<button type="button" class="cvp-thumb" data-cvp-open aria-label="Xem đề như đề thật (trang A4)">' . $de . '</button>';
	}
	// 24/12/2026: một cuộn liền (anh Nhật): tờ đề rồi tờ hướng dẫn chấm, không chia tab. PDF tải cả hai (variant dap-an).
	$pdf = null === $questions && ! empty( $d['id'] ) && function_exists( 'cvc_pdf_ajax_link' );
	$cfg = '';
	if ( $pdf ) {
		$here = home_url( add_query_arg( array() ) );
		$cfg  = ' data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'cvc_pdf' ) ) . '" data-id="' . (int) $d['id'] . '" data-variant="' . ( $hdc ? 'dap-an' : 'de' ) . '" data-login="' . esc_url( cvc_login_url( strtok( $here, '#' ) . '#xem-de' ) ) . '"';
	}
	$html .= '<div class="cvp-ov" id="cvp-ov" hidden role="dialog" aria-modal="true" aria-label="Xem trước đề thi"' . $cfg . '>';
	$html .= '<div class="cvp-bar"><b>Đề thi thử số ' . (int) ( $d['variant'] ?? 1 ) . ( $hdc ? ' <small>· kèm hướng dẫn chấm</small>' : '' ) . '</b><div class="cvp-acts">';
	$html .= '<button type="button" class="cvp-btn is-ghost" data-cvp-z="-1" aria-label="Thu nhỏ">−</button><button type="button" class="cvp-btn is-ghost" data-cvp-z="1" aria-label="Phóng to">+</button>';
	$html .= '<button type="button" class="cvp-btn is-ghost" data-cvp-print>In</button>';
	if ( $pdf ) {
		$html .= '<button type="button" class="cvp-btn is-ghost" data-cvp-pdf title="File PDF đề' . ( $hdc ? ' kèm hướng dẫn chấm' : '' ) . ', có logo, mã QR làm bài trực tuyến">⬇ Tải PDF</button>';
	}
	if ( '' !== $exam_url ) {
		$html .= '<a class="cvp-btn" href="' . esc_url( $exam_url ) . '">⏱ Làm đề này</a>';
	}
	$html .= '<button type="button" class="cvp-btn is-ghost" data-cvp-close aria-label="Đóng">✕</button></div><span class="cvp-msg" data-cvp-msg role="status" aria-live="polite"></span></div>';
	$html .= '<div class="cvp-scroll"><div class="cvp-zoom"><div class="cvp-sheet">' . $de . '</div>';
	if ( $hdc ) {
		$html .= '<div class="cvp-sep" id="cvp-hdc"><span>Hướng dẫn chấm – biểu điểm</span></div><div class="cvp-sheet">' . cvc_essay_paper( $d, 'hdc' ) . '</div>';
	}
	$html .= '</div></div></div>';
	$html .= '<script>(function(){var ov=document.getElementById("cvp-ov");if(!ov)return;document.body.appendChild(ov);var z=1,zoom=ov.querySelector(".cvp-zoom"),sc=ov.querySelector(".cvp-scroll"),last=null;'
		. 'function open(){last=document.activeElement;ov.hidden=false;document.documentElement.style.overflow="hidden";if(sc)sc.scrollTop=0;var c=ov.querySelector("[data-cvp-close]");if(c)c.focus();}'
		. 'function close(){ov.hidden=true;document.documentElement.style.overflow="";if(last)last.focus();if(location.hash==="#xem-de")history.replaceState(null,"",location.pathname+location.search);}'
		. 'document.querySelectorAll("[data-cvp-open]").forEach(function(b){b.addEventListener("click",open);});'
		. 'ov.addEventListener("click",function(e){var t=e.target.closest("button");if(!t)return;if(t.hasAttribute("data-cvp-close"))close();else if(t.hasAttribute("data-cvp-z")){z=Math.max(.5,Math.min(1.6,z+0.15*(+t.getAttribute("data-cvp-z"))));zoom.style.transform="scale("+z+")";}else if(t.hasAttribute("data-cvp-print"))window.print();});'
		. 'document.addEventListener("keydown",function(e){if(!ov.hidden&&e.key==="Escape")close();});'
		. 'var pb=ov.querySelector("[data-cvp-pdf]"),msg=ov.querySelector("[data-cvp-msg]");if(pb)pb.addEventListener("click",function(){var v=ov.dataset.variant||"de",fd=new FormData();'
		. 'fd.append("action","cvc_pdf_link");fd.append("nonce",ov.dataset.nonce);fd.append("kind","essay");fd.append("id",ov.dataset.id);fd.append("variant",v);pb.disabled=true;msg.textContent="Đang tạo file PDF…";'
		. 'fetch(ov.dataset.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json();}).then(function(j){pb.disabled=false;if(j&&j.success&&j.data&&j.data.url){msg.textContent="Đang tải về…";location.href=j.data.url;return;}var d=(j&&j.data)||{};'
		. 'if(d.login){location.href=ov.dataset.login;return;}if(d.verify){location.href=d.verify;return;}if(d.paywall){location.href=d.paywall;return;}msg.textContent=d.message||"Không tạo được file, vui lòng thử lại sau.";}).catch(function(){pb.disabled=false;msg.textContent="Lỗi mạng, vui lòng thử lại.";});});'
		. 'if(location.hash==="#xem-de")open();})();</script>';

	return $html;
}
