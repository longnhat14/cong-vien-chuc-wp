<?php
/**
 * /yeu-cau-can-dat/ và /yeu-cau-can-dat/{mon}/lop-{n}/ (22/12/2026, PR1 ôn thi viết Vòng 2).
 * Tra nguyên văn "yêu cầu cần đạt" theo môn × lớp từ Chương trình GDPT 2018 (API /api/grade-requirements).
 * Trang theo lớp mặc định noindex (nội dung trùng trang văn bản) - bật bằng setting backend curriculum.index_grades.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$subj  = sanitize_title( (string) get_query_var( 'cvc_gr_subject' ) );
$grade = (int) get_query_var( 'cvc_gr_grade' );
$view  = '' !== $subj && $grade > 0 ? 'grade' : 'hub';
$path  = 'grade' === $view ? '/api/grade-requirements/' . $subj . '/' . $grade : '/api/grade-requirements';
$raw   = cvc_ci_api( $path, array(), null, 15, 1800 );
$d     = ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();

if ( ! $d ) {
	status_header( 404 );
	cvc_seo_set_title( 'Không tìm thấy trang' );
	cvc_seo_set_noindex();
	get_header();
	echo '<main id="main" class="pds"><div class="pds-wrap"><section class="pds-box"><h1>Chưa có yêu cầu cần đạt cho môn/lớp này</h1><p><a href="' . esc_url( cvc_gr_url() ) . '">Xem danh sách môn và lớp</a></p></section></div></main>';
	get_footer();
	return;
}

$crumbs = array(
	array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
	array( 'label' => 'Yêu cầu cần đạt', 'url' => cvc_gr_url() ),
);
if ( 'hub' === $view ) {
	$title = 'Yêu cầu cần đạt theo môn và lớp – Chương trình GDPT 2018';
	$desc  = 'Tra nguyên văn yêu cầu cần đạt từng môn, từng lớp (lớp 1–9) trong Chương trình giáo dục phổ thông 2018 – ôn phần chuyên môn và viết mục tiêu kế hoạch bài dạy khi thi viết tuyển viên chức giáo viên.';
	array_pop( $crumbs );
	$crumbs[] = array( 'label' => 'Yêu cầu cần đạt' );
	$canon    = cvc_gr_url();
} else {
	$label = (string) $d['label'];
	$title = 'Yêu cầu cần đạt môn ' . $label . ' lớp ' . $grade . ' – Chương trình GDPT 2018';
	$desc  = 'Nguyên văn nội dung và yêu cầu cần đạt môn ' . $label . ' lớp ' . $grade . ' theo Chương trình giáo dục phổ thông 2018' . ( ! empty( $d['amended_by'] ) ? ' (đã cập nhật sửa đổi)' : '' ) . ', kèm cách dùng khi viết mục tiêu kế hoạch bài dạy và ôn thi viết giáo viên.';
	$crumbs[] = array( 'label' => $label . ' lớp ' . $grade );
	$canon    = cvc_gr_url( $subj, $grade );
	if ( empty( $d['index'] ) ) {
		cvc_seo_set_noindex();
	}
}

cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( $desc, 160 ) );
cvc_seo_set_canonical( $canon );
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $c ) => $c + array( 'url' => $canon ), $crumbs ) );

/** Hiện đoạn trích theo dòng: "- ..." thành gạch đầu dòng, dòng viết hoa thành tiêu đề, nối dòng bị ngắt giữa câu. */
$render = static function ( string $text ): string {
	$text  = str_replace( array( "\r\n", "\r" ), "\n", $text );
	// Bảng "Nội dung | Yêu cầu cần đạt" bị dàn phẳng: tách gạch đầu dòng nằm giữa dòng ("... địa lí. - Sử dụng được ...").
	$text  = (string) preg_replace( '/([.;:!?)])[ \t]+-[ \t]+/u', "$1\n- ", $text );
	// ... và gạch đầu dòng ngay sau tên nội dung ("... môn Lịch sử và Địa lí - Kể được ..."): chỉ tách khi sau gạch là động từ yêu cầu cần đạt,
	// để không cắt tên riêng có gạch nối (Văn Miếu - Quốc Tử Giám, Thăng Long - Hà Nội).
	$text  = (string) preg_replace( '/[ \t]+-[ \t]+(?=(?:Kể|Nêu|Xác định|Mô tả|Trình bày|Sử dụng|Thể hiện|Đề xuất|Nhận biết|Nhận xét|Giải thích|Phân tích|So sánh|Vẽ|Đọc|Viết|Thực hiện|Biết|Hiểu|Vận dụng|Lập|Sưu tầm|Quan sát|Đánh giá|Tìm|Bày tỏ|Chia sẻ|Tham gia|Làm|Hát|Nghe|Tính|Giải|Bước đầu|Có|Rèn|Tôn trọng|Yêu|Quý|Chăm|Tự|Hợp tác|Phê phán|Đồng tình|Ủng hộ|Nghiêm|Nhắc|Lựa chọn|Thiết kế|Tạo|Chơi|Tập|Kiểm tra|Đặt|Chỉ ra|Liệt kê|Phát hiện|Diễn tả|Gọi tên|Ước lượng|Thu thập|Phân loại|Sắp xếp)\b)/u', "\n- ", $text );
	$text  = (string) preg_replace( '/^\s*Nội dung\s+Yêu cầu cần đạt\s*$/mu', '', $text );
	$lines = preg_split( '/\n/u', $text ) ?: array();
	$blocks = array();
	foreach ( $lines as $ln ) {
		$ln = trim( $ln );
		if ( '' === $ln ) {
			continue;
		}
		$is_head = mb_strlen( $ln ) < 120 && mb_strtoupper( $ln ) === $ln && preg_match( '/\p{Lu}{3}/u', $ln );
		$is_item = (bool) preg_match( '/^[-–•+]\s*/u', $ln );
		$last    = count( $blocks ) - 1;
		if ( ! $is_head && ! $is_item && $last >= 0 && 'h' !== $blocks[ $last ][0] && ! preg_match( '/[.:;!?]$/u', $blocks[ $last ][1] ) ) {
			$blocks[ $last ][1] .= ' ' . $ln;
			continue;
		}
		$blocks[] = array( $is_head ? 'h' : ( $is_item ? 'li' : 'p' ), $is_item ? (string) preg_replace( '/^[-–•+]\s*/u', '', $ln ) : $ln );
	}
	$html = '';
	$open = false;
	foreach ( $blocks as $b ) {
		if ( 'li' === $b[0] && ! $open ) {
			$html .= '<ul>';
			$open  = true;
		} elseif ( 'li' !== $b[0] && $open ) {
			$html .= '</ul>';
			$open  = false;
		}
		$html .= 'h' === $b[0] ? '<h3>' . esc_html( $b[1] ) . '</h3>' : ( 'li' === $b[0] ? '<li>' . esc_html( $b[1] ) . '</li>' : '<p>' . esc_html( $b[1] ) . '</p>' );
	}

	return $html . ( $open ? '</ul>' : '' );
};

get_header();
cvc_tc_styles();
?>
<style>
.gr-chips{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0 0}
.gr-chip{display:inline-block;min-width:44px;text-align:center;padding:6px 10px;border:1px solid #e3d6b8;border-radius:999px;background:#fff;color:#14365a;text-decoration:none;font:600 14px/1.2 Arial,sans-serif}
.gr-chip:hover,.gr-chip:focus-visible{border-color:#c9a05a;outline:none}
.gr-chip.is-on{background:#14365a;color:#fff;border-color:#14365a}
.gr-subj{display:flex;flex-direction:column;gap:4px;padding:14px 16px;border:1px solid #e3d6b8;border-radius:14px;background:#fff;min-width:0}
.gr-subj b{color:#0f2a4a;font-size:16.5px}
.gr-subj small{color:#55657a}
.gr-text{font-size:16.5px;line-height:1.65}
.gr-text h3{margin:16px 0 6px;font-size:16px;color:#0f2a4a;letter-spacing:.02em}
.gr-text ul{margin:0 0 8px;padding-left:22px;list-style:disc}
.gr-text li{margin:4px 0}
.gr-text p{margin:6px 0}
.gr-src{font-size:15px;line-height:1.55}
.gr-warn{padding:10px 14px;border-left:4px solid #c9a05a;background:#fbf7ee;border-radius:0 10px 10px 0;margin:0 0 12px;font-size:15px}
.gr-copy{margin-top:10px}
.gr-copy button{padding:9px 14px;border-radius:10px;border:1px solid #14365a;background:#14365a;color:#fff;font:600 14px Arial,sans-serif;cursor:pointer}
.gr-copy button:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · PHẦN CHUYÊN MÔN VÀ KẾ HOẠCH BÀI DẠY</p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $desc ); ?></p>
		</header>

		<?php if ( 'hub' === $view ) : ?>
			<section class="pds-box">
				<h2>Vì sao cần tra đúng yêu cầu cần đạt của lớp?</h2>
				<ul>
					<li><b>Phần chuyên môn:</b> đề cương thường nêu nội dung theo lớp (VD Toán 7, Khoa học tự nhiên 8). Đọc đúng yêu cầu cần đạt của lớp đó để biết mức độ đề có thể hỏi.</li>
					<li><b>Phần nghiệp vụ (kế hoạch bài dạy):</b> mục tiêu bài dạy phải bám yêu cầu cần đạt của đúng lớp. Lấy nhầm yêu cầu của lớp khác là lỗi hay mất điểm.</li>
					<li><b>Nguyên văn chương trình:</b> trang chỉ trích nguyên văn, ghi rõ nguồn và các sửa đổi đã cập nhật.</li>
				</ul>
			</section>
			<section class="pds-box">
				<h2>Chọn môn và lớp</h2>
				<div class="tc-grid">
					<?php foreach ( (array) $d['subjects'] as $s ) : ?>
						<?php if ( empty( $s['grades'] ) ) { continue; } ?>
						<div class="gr-subj">
							<b><?php echo esc_html( implode( ' / ', array_unique( array_values( (array) $s['labels'] ) ) ) ); ?></b>
							<small>Lớp có dữ liệu:</small>
							<div class="gr-chips"><?php foreach ( (array) $s['grades'] as $g ) : ?><a class="gr-chip" href="<?php echo esc_url( cvc_gr_url( (string) $s['slug'], (int) $g['grade'] ) ); ?>" aria-label="<?php echo esc_attr( (string) $g['label'] . ' lớp ' . (int) $g['grade'] ); ?>"><?php echo (int) $g['grade']; ?></a><?php endforeach; ?></div>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
			<?php if ( ! empty( $d['programs'] ) ) : ?>
				<section class="pds-box" id="chuong-trinh">
					<h2>Toàn văn 17 văn bản Chương trình GDPT 2018</h2>
					<p class="es-muted">Mỗi văn bản có toàn văn, bài học kiến thức tóm tắt và câu hỏi ôn tập (ôn nhanh 5 câu ngay trên trang văn bản).</p>
					<div class="tc-table-wrap"><table class="tc-table">
						<tr><th>Văn bản</th><th>Bài học</th><th>Câu hỏi</th></tr>
						<?php foreach ( (array) $d['programs'] as $pg ) : ?>
							<tr><td><a href="<?php echo esc_url( cvc_legal_document_url( (string) $pg['slug'] ) ); ?>"><?php echo esc_html( (string) $pg['title'] ); ?></a></td><td><?php echo (int) $pg['lessons']; ?></td><td><?php echo (int) $pg['questions']; ?></td></tr>
						<?php endforeach; ?>
					</table></div>
				</section>
			<?php endif; ?>
			<?php if ( ! empty( $d['other'] ) ) : ?>
				<section class="pds-box">
					<h2>Xem toàn văn</h2>
					<p class="es-muted">Chương trình Tiếng Anh tổ chức theo chủ điểm và năng lực nên chưa tách theo từng lớp – xem toàn văn:</p>
					<ul><?php foreach ( (array) $d['other'] as $o ) : ?><li><a href="<?php echo esc_url( cvc_legal_document_url( (string) $o['slug'] ) ); ?>"><?php echo esc_html( (string) $o['title'] ); ?></a></li><?php endforeach; ?></ul>
				</section>
			<?php endif; ?>
			<section class="pds-box"><h2>Ôn tiếp cho kỳ thi viết</h2><ul>
				<li><a href="<?php echo esc_url( cvc_tc_url() ); ?>">Tình huống sư phạm có gợi ý xử lý</a></li>
				<li><a href="<?php echo esc_url( cvc_tc_url() . '#khung' ); ?>">Khung trả lời phần kiến thức nghiệp vụ</a></li>
			</ul></section>

		<?php else : ?>
			<?php $doc = (array) $d['document']; $lvl = 'th' === ( $d['level'] ?? '' ) ? 'tieu-hoc' : 'thcs'; ?>
			<div class="tc-cols">
				<div>
					<nav class="pds-box" aria-label="Chọn lớp">
						<b>Môn <?php echo esc_html( (string) $d['label'] ); ?> – chọn lớp:</b>
						<div class="gr-chips"><?php foreach ( (array) $d['grades'] as $g ) : ?><a class="gr-chip<?php echo (int) $g['grade'] === $grade ? ' is-on' : ''; ?>" href="<?php echo esc_url( cvc_gr_url( $subj, (int) $g['grade'] ) ); ?>"<?php echo (int) $g['grade'] === $grade ? ' aria-current="page"' : ''; ?>><?php echo esc_html( 'Lớp ' . (int) $g['grade'] ); ?></a><?php endforeach; ?></div>
					</nav>
					<section class="pds-box">
						<h2>Nội dung và yêu cầu cần đạt – lớp <?php echo (int) $grade; ?></h2>
						<?php foreach ( (array) $d['segments'] as $seg ) : ?>
							<?php if ( ! empty( $seg['merged_until'] ) ) : ?>
								<p class="gr-warn">Bản văn bản đang dùng bị mất tiêu đề các lớp tiếp theo, nên đoạn dưới đây có thể gồm cả nội dung đến lớp <?php echo (int) $seg['merged_until']; ?>. Hãy đối chiếu với <a href="<?php echo esc_url( cvc_legal_document_url( (string) $doc['slug'] ) ); ?>">toàn văn</a>.</p>
							<?php elseif ( ! empty( $seg['split_from'] ) ) : ?>
								<p class="gr-warn">Bản văn bản đang dùng bị mất tiêu đề "LỚP <?php echo (int) $grade; ?>". Đoạn dưới đây được tách ra từ phần sau tiêu đề lớp <?php echo (int) $seg['split_from']; ?>, theo chỗ các mạch hoạt động bắt đầu lặp lại (giữ nguyên chữ, chỉ cắt đoạn). Hãy đối chiếu với <a href="<?php echo esc_url( cvc_legal_document_url( (string) $doc['slug'] ) ); ?>">toàn văn</a>.</p>
							<?php endif; ?>
							<div class="gr-text" data-gr-text><?php echo $render( (string) $seg['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
							<?php if ( '' !== (string) ( $seg['article'] ?? '' ) ) : ?><p class="es-muted">Vị trí trong văn bản: <a href="<?php echo esc_url( cvc_legal_document_url( (string) $doc['slug'] ) . '#dieu-' . sanitize_title( (string) $seg['article'] ) ); ?>">xem đoạn này trong toàn văn</a></p><?php endif; ?>
						<?php endforeach; ?>
						<?php if ( function_exists( 'cvc_lp_url' ) ) : ?><p><a class="pds-link" href="<?php echo esc_url( cvc_lp_url( $subj, $grade ) ); ?>">✎ Soạn kế hoạch bài dạy với các yêu cầu này và nhận nhận xét ›</a></p><?php endif; ?>
						<?php if ( function_exists( 'cvc_recall_url' ) ) : ?><p><a class="pds-link" href="<?php echo esc_url( cvc_recall_url( $subj, $grade ) ); ?>">🃏 Ôn bằng thẻ: nhìn tên nội dung, tự nhớ lại yêu cầu cần đạt ›</a></p><?php endif; ?>
						<p class="es-muted">Lớp <?php echo (int) $grade; ?> tích hợp năng lực số ở mức <a href="<?php echo esc_url( cvc_nls_url( 'muc-theo-lop' ) ); ?>"><?php echo esc_html( $grade <= 3 ? 'Cơ bản 1 (L1–L3)' : ( $grade <= 5 ? 'Cơ bản 2 (L4–L5)' : ( $grade <= 7 ? 'Trung cấp 1 (L6–L7)' : 'Trung cấp 2 (L8–L9)' ) ) ); ?></a> theo CV 3456.</p>
						<div class="gr-copy"><button type="button" data-gr-copy>Sao chép yêu cầu cần đạt để soạn mục tiêu bài dạy</button> <span class="es-muted" data-gr-copied role="status"></span></div>
					</section>
					<section class="pds-box">
						<h2>Dùng khi thi viết thế nào?</h2>
						<ul>
							<li><b>Mục tiêu kế hoạch bài dạy:</b> chọn đúng các yêu cầu cần đạt của bài trong danh sách trên, giữ động từ đo được (nêu được, nhận biết được, thực hiện được…). Không lấy yêu cầu của lớp khác.</li>
							<li><b>Phần chuyên môn:</b> đối chiếu nội dung đề cương (VD "<?php echo esc_html( (string) $d['label'] ); ?> <?php echo (int) $grade; ?>") với các mạch nội dung ở trên để biết phạm vi kiến thức.</li>
							<li><b>Đánh giá:</b> câu hỏi, bài tập kiểm tra cần đo đúng mức yêu cầu cần đạt, không vượt chương trình.</li>
						</ul>
					</section>
					<?php if ( (int) ( $d['questions'] ?? 0 ) > 0 ) { cvc_tc_quiz( (int) $doc['id'], 'Chương trình môn ' . (string) $d['label'] ); } ?>
				</div>
				<aside class="tc-side">
					<section class="pds-box gr-src">
						<h2>Nguồn</h2>
						<p><a href="<?php echo esc_url( cvc_legal_document_url( (string) $doc['slug'] ) ); ?>"><?php echo esc_html( (string) $doc['title'] ); ?></a></p>
						<?php if ( empty( $doc['verified'] ) && ! empty( $doc['trusted_note'] ) ) : ?><p class="es-muted">Bản sao tham khảo: <?php echo esc_html( (string) $doc['trusted_note'] ); ?></p><?php endif; ?>
						<?php if ( ! empty( $d['amended_by'] ) ) : ?>
							<p><b>Đã cập nhật theo:</b></p>
							<ul><?php foreach ( (array) $d['amended_by'] as $a ) : ?><li><a href="<?php echo esc_url( cvc_legal_document_url( (string) $a['slug'] ) ); ?>"><?php echo esc_html( (string) $a['document_number'] ); ?></a></li><?php endforeach; ?></ul>
						<?php endif; ?>
					</section>
					<section class="pds-box"><h2>Ôn tiếp</h2><ul>
						<li><a href="<?php echo esc_url( cvc_tc_url( $lvl ) ); ?>">Tình huống sư phạm <?php echo 'tieu-hoc' === $lvl ? 'tiểu học' : 'THCS'; ?></a></li>
						<li><a href="<?php echo esc_url( cvc_tc_url() . '#khung' ); ?>">Khung trả lời phần nghiệp vụ</a></li>
						<li><a href="<?php echo esc_url( cvc_gr_url() ); ?>">Yêu cầu cần đạt các môn khác</a></li>
					</ul></section>
				</aside>
			</div>
			<script>
			(function(){var b=document.querySelector('[data-gr-copy]');if(!b)return;b.addEventListener('click',function(){var t=Array.prototype.map.call(document.querySelectorAll('[data-gr-text]'),function(e){return e.innerText;}).join('\n\n');var s=document.querySelector('[data-gr-copied]');var done=function(){s.textContent='Đã sao chép.';};if(navigator.clipboard){navigator.clipboard.writeText(t).then(done,function(){s.textContent='Trình duyệt chặn sao chép – hãy bôi đen và sao chép thủ công.';});}});})();
			</script>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
