<?php
/**
 * 22/12/2026: Đề thi thử tự luận - mỗi đề một trang.
 *  - /de-thi-thu-tu-luan/{slug}/ : đề + dàn ý + biểu điểm gợi ý, bối cảnh kỳ thi, đề cương của vị trí (template-essay-set.php).
 *  - /sitemap-de-thi-tu-luan.xml (gắn vào sitemap_index của Rank Math). Đề trùng >= 70% câu với đề đã đăng không vào sitemap (canonical về đề gốc).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_essay_set_url( string $slug ): string {
	return home_url( '/de-thi-thu-tu-luan/' . rawurlencode( $slug ) . '/' );
}

/** Ký hiệu toán AI viết kiểu x^2, x1 -> x², x₁ (chỉ chữ thường + 1 chữ số, tránh "B1" trình độ tiếng Anh). */
function cvc_essay_math( string $t ): string {
	$t = (string) preg_replace( array( '/\^2(?![0-9])/u', '/\^3(?![0-9])/u' ), array( '²', '³' ), $t );

	return (string) preg_replace_callback(
		'/\b([a-z])([0-9])\b/u',
		static fn ( $m ) => $m[1] . mb_substr( '₀₁₂₃₄₅₆₇₈₉', (int) $m[2], 1 ),
		$t
	);
}

function cvc_essay_pts( $v ): string {
	$v = round( (float) $v, 2 );

	return rtrim( rtrim( number_format( $v, 2, ',', '' ), '0' ), ',' ) . ' điểm';
}

add_action( 'template_redirect', 'cvc_essay_sitemap_render', 0 );
add_filter( 'rank_math/sitemap/index', 'cvc_essay_sitemap_index', 13 );

function cvc_essay_sitemap_render(): void {
	if ( 'de-thi-tu-luan' !== (string) get_query_var( 'cvc_sitemap' ) ) {
		return;
	}
	$res  = cvc_ci_api( '/api/sitemap/essay-sets', array(), null, 15, 1800 );
	$rows = ! empty( $res['ok'] ) && is_array( $res['data']['data']['sets'] ?? null ) ? $res['data']['data']['sets'] : null;
	if ( null === $rows ) {
		status_header( 503 );
		header( 'Retry-After: 600' );
		exit;
	}
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	echo "\t<url><loc>" . esc_url( home_url( '/de-thi-thu-tu-luan/' ) ) . "</loc></url>\n"; // 23/12/2026 trang danh sách
	foreach ( $rows as $r ) {
		$slug = (string) ( $r['slug'] ?? '' );
		if ( '' === $slug ) {
			continue;
		}
		echo "\t<url><loc>" . esc_url( cvc_essay_set_url( $slug ) ) . '</loc>';
		if ( ! empty( $r['lastmod'] ) && false !== strtotime( (string) $r['lastmod'] ) ) {
			echo '<lastmod>' . esc_html( gmdate( 'c', (int) strtotime( (string) $r['lastmod'] ) ) ) . '</lastmod>';
		}
		echo "</url>\n";
	}
	echo '</urlset>';
	exit;
}

function cvc_essay_sitemap_index( $xml ) {
	return (string) $xml . "\t<sitemap>\n\t\t<loc>" . esc_url( home_url( '/sitemap-de-thi-tu-luan.xml' ) ) . "</loc>\n\t</sitemap>\n";
}

/* ------------------------------------------------------------------
 * 22/12/2026: Ôn thi viết giáo viên - tình huống sư phạm + khung trả lời nghiệp vụ.
 * ------------------------------------------------------------------ */

function cvc_tc_url( string $level = '', string $topic = '' ): string {
	return home_url( '/tinh-huong-su-pham/' . ( '' !== $level ? rawurlencode( $level ) . '/' : '' ) . ( '' !== $topic ? rawurlencode( $topic ) . '/' : '' ) );
}

/** 22/12/2026: tra yêu cầu cần đạt theo môn × lớp. */
function cvc_gr_url( string $subject = '', int $grade = 0 ): string {
	return home_url( '/yeu-cau-can-dat/' . ( '' !== $subject && $grade > 0 ? rawurlencode( $subject ) . '/lop-' . $grade . '/' : '' ) );
}

/** 22/12/2026: thẻ ôn nhớ lại yêu cầu cần đạt. */
function cvc_recall_url( string $subject = '', int $grade = 0 ): string {
	return home_url( '/the-on-yeu-cau-can-dat/' . ( '' !== $subject && $grade > 0 ? rawurlencode( $subject ) . '/lop-' . $grade . '/' : '' ) );
}

/** 22/12/2026 (PR5): trang tích hợp năng lực số. */
function cvc_nls_url( string $anchor = '' ): string {
	return home_url( '/nang-luc-so/' ) . ( '' !== $anchor ? '#' . $anchor : '' );
}

function cvc_fw_url( string $slug ): string {
	return home_url( '/khung-tra-loi-nghiep-vu/' . rawurlencode( $slug ) . '/' );
}

/** Liên kết tới Điều trong trang văn bản (neo #dieu-{n}). */
function cvc_tc_article_link( array $b ): string {
	$label = trim( (string) ( $b['doc_number'] ?? '' ) . ( preg_match( '/^\d+$/', (string) ( $b['article'] ?? '' ) ) ? ', Điều ' . $b['article'] : '' ) );
	if ( empty( $b['doc_slug'] ) ) {
		return esc_html( $label );
	}
	$anchor = preg_match( '/^\d+$/', (string) ( $b['article'] ?? '' ) ) ? '#dieu-' . sanitize_title( (string) $b['article'] ) : '';

	return '<a href="' . esc_url( cvc_legal_document_url( (string) $b['doc_slug'] ) . $anchor ) . '">' . esc_html( $label ) . '</a>';
}

/** Ôn nhanh 5 câu trắc nghiệm của 1 văn bản (dùng bộ chấm mini quiz sẵn có). */
function cvc_tc_quiz( int $doc_id, string $label ): void {
	if ( $doc_id <= 0 || ! function_exists( 'cvc_kt_quiz_assets' ) ) {
		return;
	}
	cvc_kt_quiz_assets();
	?>
	<section class="pds-box tc-quiz" aria-labelledby="tc-quiz-h">
		<h2 id="tc-quiz-h">Ôn nhanh 5 câu: <?php echo esc_html( $label ); ?></h2>
		<p class="es-muted">Câu trắc nghiệm ngắn để nhớ chắc căn cứ trước khi viết bài. Chấm ngay từng câu.</p>
		<div class="dz-quiz" data-cvc-mini-quiz data-ki="" data-ld="<?php echo (int) $doc_id; ?>">
			<div class="dz-quiz-top"><strong data-quiz-progress>Đang tải câu hỏi…</strong><span class="dz-muted" data-quiz-score></span></div>
			<div data-quiz-body class="dz-quiz-body" aria-live="polite"><noscript><p>Cần bật JavaScript để làm thử.</p></noscript></div>
			<div class="dz-quiz-actions">
				<button type="button" data-quiz-next class="hidden pds-btn">Câu tiếp theo →</button>
				<button type="button" data-quiz-reload class="hidden pds-btn">Làm bộ khác</button>
			</div>
			<div data-quiz-after hidden></div>
		</div>
	</section>
	<?php
}

/** CSS dùng chung cho trang tình huống / khung trả lời (bổ sung cho pdf-sets.css). */
function cvc_tc_styles(): void {
	?>
	<style>
	.tc-head{padding:22px 24px;border-radius:18px;background:linear-gradient(110deg,#0f2a4a,#173c66 65%,#1d4a78);color:#fff;margin-bottom:16px}
	.tc-head h1{margin:0 0 8px;font-size:28px;line-height:1.25;text-wrap:balance;color:#fff}
	.tc-head .pds-eyebrow{color:#e5c58b}
	.tc-head p{margin:0;color:#dbe4ef;font-size:16.5px;line-height:1.55;max-width:72ch}
	.tc-cols{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start}
	.tc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
	.tc-card{display:flex;flex-direction:column;gap:6px;padding:14px 16px;border:1px solid #e3d6b8;border-radius:14px;background:#fff;text-decoration:none;color:#1d2733;min-width:0}
	.tc-card:hover{border-color:#c9a05a}
	.tc-card b{color:#0f2a4a;font-size:16.5px}
	.tc-card small{color:#55657a;font-size:14px;line-height:1.45}
	.tc-case{font-size:16.5px;line-height:1.65}
	.tc-case h2{font-size:21px;margin:0 0 8px;color:#0f2a4a}
	.tc-sit{margin:0 0 8px;padding:12px 14px;border-left:4px solid #c9a05a;background:#fbf7ee;border-radius:0 10px 10px 0}
	.tc-task{margin:0 0 10px;font-weight:700}
	.tc-ans{border:1px solid #e3d6b8;border-radius:10px;padding:6px 12px;background:#fff}
	.tc-ans>summary{cursor:pointer;color:#14365a;font-weight:700;font-family:Arial,sans-serif;font-size:14.5px;padding:4px 0}
	.tc-ans h3{margin:12px 0 4px;font-size:16px;color:#0f2a4a}
	.tc-ans ul,.tc-ans ol{margin:0;padding-left:22px}
	.tc-ans li{margin:4px 0}
	.tc-basis li{list-style:none;margin-left:-22px;padding:6px 0;border-top:1px dashed #e3d6b8}
	.tc-basis small{display:block;color:#55657a}
	.tc-steps{display:grid;gap:4px;margin:8px 0 0;padding:0;list-style:none;counter-reset:s}
	.tc-steps li{counter-increment:s;padding:6px 0 6px 34px;position:relative}
	.tc-steps li:before{content:counter(s);position:absolute;left:0;top:6px;width:24px;height:24px;border-radius:50%;background:#14365a;color:#fff;font:700 13px/24px Arial,sans-serif;text-align:center}
	.tc-table-wrap{overflow-x:auto}
	.tc-table{border-collapse:collapse;width:100%;font-size:15px}
	.tc-table th,.tc-table td{border:1px solid #e3d6b8;padding:7px 8px;vertical-align:top;text-align:left}
	.tc-table th{background:#f8f2e4;color:#0f2a4a}
	.tc-side ul{margin:0;padding-left:18px}.tc-side li{margin:6px 0;line-height:1.45}.tc-side a{color:#14365a}
	.tc-quiz .hidden{display:none!important}
	.tc-quiz .dz-quiz-q{font-weight:700;margin:6px 0 10px}
	.tc-quiz .dz-quiz-opts{display:grid;gap:8px}
	.tc-quiz .dz-quiz-opt{display:block;width:100%;text-align:left;padding:10px 12px;border:1px solid #cfd9e3;border-radius:10px;background:#fff;font:inherit;cursor:pointer}
	.tc-quiz .dz-quiz-opt strong{margin-right:6px}
	.tc-quiz .dz-quiz-top{display:flex;justify-content:space-between;gap:10px;border-bottom:1px solid #efe6d2;padding-bottom:6px;margin-bottom:8px}
	.tc-quiz .dz-quiz-actions{display:flex;gap:8px;margin-top:10px}
	.tc-ans>summary:focus-visible,.tc-card:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
	@media (max-width:900px){.tc-cols{grid-template-columns:1fr}}
	@media (max-width:600px){.tc-head{padding:16px}.tc-head h1{font-size:22px}.tc-case{font-size:16px}}
	</style>
	<?php
}

add_action( 'template_redirect', 'cvc_tc_sitemap_render', 0 );
add_filter( 'rank_math/sitemap/index', 'cvc_tc_sitemap_index', 14 );

function cvc_tc_sitemap_render(): void {
	if ( 'on-thi-viet' !== (string) get_query_var( 'cvc_sitemap' ) ) {
		return;
	}
	$res  = cvc_ci_api( '/api/sitemap/teaching', array(), null, 15, 1800 );
	$rows = ! empty( $res['ok'] ) && is_array( $res['data']['data']['urls'] ?? null ) ? $res['data']['data']['urls'] : null;
	if ( null === $rows ) {
		status_header( 503 );
		header( 'Retry-After: 600' );
		exit;
	}
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	foreach ( $rows as $r ) {
		$path = (string) ( $r['path'] ?? '' );
		if ( ! preg_match( '#^/[a-z0-9/-]+/$#', $path ) ) {
			continue;
		}
		echo "\t<url><loc>" . esc_url( home_url( $path ) ) . '</loc>';
		if ( ! empty( $r['lastmod'] ) && false !== strtotime( (string) $r['lastmod'] ) ) {
			echo '<lastmod>' . esc_html( gmdate( 'c', (int) strtotime( (string) $r['lastmod'] ) ) ) . '</lastmod>';
		}
		echo "</url>\n";
	}
	echo '</urlset>';
	exit;
}

function cvc_tc_sitemap_index( $xml ) {
	return (string) $xml . "\t<sitemap>\n\t\t<loc>" . esc_url( home_url( '/sitemap-on-thi-viet.xml' ) ) . "</loc>\n\t</sitemap>\n";
}

/* ------------------------------------------------------------------
 * 24/12/2026: làm nổi bật dàn ý / biểu điểm / bài mẫu (anh Nhật): đánh số ý, đậm phần mở đầu ý,
 * nền vàng = căn cứ văn bản (số hiệu, Điều), đậm = điểm số / mốc (lớp, Mức, bước, %),
 * gạch chân = thuật ngữ cốt lõi, nghiêng = cụm trong ngoặc kép. Tự động bằng quy tắc, không gọi AI.
 * ------------------------------------------------------------------ */

const CVC_EMPH_TERMS = array(
	'yêu cầu cần đạt', 'phẩm chất, năng lực', 'năng lực đặc thù', 'đánh giá thường xuyên', 'đánh giá định kỳ', 'đánh giá định kì', 'kế hoạch bài dạy',
	'mục đích yêu cầu', 'khởi động', 'hoạt động mở đầu', 'hình thành kiến thức', 'tiến trình',
	'lấy trẻ làm trung tâm', 'lấy học sinh làm trung tâm', 'tôn trọng', 'không xúc phạm', 'không phê bình', 'phối hợp với gia đình',
	'phối hợp với phụ huynh', 'xác định vấn đề', 'thu thập thông tin', 'lựa chọn giải pháp', 'đề xuất giải pháp', 'thực hiện giải pháp',
	'đánh giá kết quả', 'rút kinh nghiệm', 'động viên', 'khen ngợi', 'an toàn',
);

/** Văn bản thường → HTML đã escape, có thẻ nhấn mạnh. $lead: đậm phần trước dấu ":" / " – " ở đầu ý. */
function cvc_essay_emph( string $t, bool $lead = true ): string {
	$t = cvc_essay_math( $t );
	$o = array( 'b' => "\u{E000}", '/b' => "\u{E001}", 'mark' => "\u{E002}", '/mark' => "\u{E003}", 'u' => "\u{E004}", '/u' => "\u{E005}", 'em' => "\u{E006}", '/em' => "\u{E007}" );
	$wrap = static fn ( string $tag ) => static fn ( $m ) => $o[ $tag ] . $m[0] . $o[ '/' . $tag ];
	// Cụm cốt lõi do người soạn đánh dấu **…** (PROMPT_V ≥ 5): đậm + gạch chân.
	$t = (string) preg_replace_callback( '/\*\*([^*\n]{2,160})\*\*/u', static fn ( $m ) => $o['b'] . $o['u'] . $m[1] . $o['/u'] . $o['/b'], $t );
	if ( $lead ) {
		$t = (string) preg_replace_callback( '/^\s*[^:\n]{3,90}?(?=:\s|(?<=\p{L})\s[–-]\s)/u', $wrap( 'b' ), $t, 1 );
	}
	// Căn cứ văn bản: "Thông tư số 27/2020/TT-BGDĐT", "Luật số 73/2025/QH15", "VBHN 01/VBHN-BGDĐT", "Điều 37", "khoản 2 Điều 5".
	$t = (string) preg_replace_callback(
		'/(?:(?:Thông tư|Nghị định|Luật|Quyết định|Công văn|Văn bản hợp nhất|VBHN|Thông báo)(?:\s+số)?\s+)?\d{1,4}\/(?:\d{4}\/)?[A-ZĐ][\p{L}\d]*(?:-[\p{L}\d]+)*|(?:khoản\s+\d+\s+)?Điều\s+\d+[a-zđ]?/u',
		$wrap( 'mark' ),
		$t
	);
	// Cụm trong ngoặc kép.
	$t = (string) preg_replace_callback( '/“[^”\n]{2,120}”|"[^"\n]{2,120}"/u', $wrap( 'em' ), $t );
	// Điểm số, mốc.
	$t = (string) preg_replace_callback(
		'/(?<![\p{L}\d])\d+(?:[,.]\d+)?(?:\s*[–-]\s*\d+(?:[,.]\d+)?)?\s*(?:điểm|%|phút|tiết|tháng tuổi|tuổi)(?![\p{L}])|(?<![\p{L}])(?:[Ll]ớp|[Mm]ức|[Bb]ước)\s+\d+(?:\s*[–-]\s*\d+)?(?![\p{L}\d])/u',
		$wrap( 'b' ),
		$t
	);
	// Thuật ngữ cốt lõi (dài trước ngắn để không cắt cụm).
	static $rx = null;
	if ( null === $rx ) {
		$terms = CVC_EMPH_TERMS;
		usort( $terms, static fn ( $a, $b ) => mb_strlen( $b ) <=> mb_strlen( $a ) );
		$rx = '/(?<![\p{L}])(?:' . implode( '|', array_map( static fn ( $x ) => preg_quote( $x, '/' ), $terms ) ) . ')(?![\p{L}])/iu';
	}
	// Mỗi thuật ngữ chỉ gạch chân lần đầu trong một ý / đoạn (tránh rối mắt).
	$seen = array();
	$t    = (string) preg_replace_callback(
		$rx,
		static function ( $m ) use ( &$seen, $o ) {
			$k = mb_strtolower( $m[0] );
			if ( isset( $seen[ $k ] ) ) {
				return $m[0];
			}
			$seen[ $k ] = true;

			return $o['u'] . $m[0] . $o['/u'];
		},
		$t
	);
	$h = esc_html( $t );
	$tags = array();
	foreach ( $o as $k => $c ) {
		$tags[ $c ] = '<' . ( 'mark' === trim( $k, '/' ) ? ( '/' === $k[0] ? '/mark' : 'mark class="es-k"' ) : $k ) . '>';
	}

	return strtr( $h, $tags );
}

/** Bài viết nhiều đoạn (bài mẫu): mỗi đoạn nhấn mạnh, đánh dấu đậm "1." / "a)" / "-" đầu dòng; trả HTML đoạn văn. */
function cvc_essay_emph_block( string $text ): string {
	$out = array();
	foreach ( preg_split( '/\n\s*\n/u', trim( $text ) ) ?: array() as $para ) {
		$lines = array();
		foreach ( preg_split( '/\n/u', $para ) ?: array() as $ln ) {
			$m = array();
			if ( preg_match( '/^\s*((?:\d+|[a-zđ]|[IVX]+)[\.\)]|[-–•+])\s+(.*)$/u', $ln, $m ) ) {
				$lines[] = '<b>' . esc_html( $m[1] ) . '</b> ' . cvc_essay_emph( $m[2] );
			} else {
				$lines[] = cvc_essay_emph( $ln );
			}
		}
		$out[] = '<p>' . implode( '<br>', $lines ) . '</p>';
	}

	return implode( "\n", $out );
}

/** CSS + chú thích dùng chung (in một lần mỗi trang). */
function cvc_essay_emph_legend(): string {
	static $done = false;
	$css = $done ? '' : '<style>.es-k{background:#fff0b3;color:inherit;padding:0 2px;border-radius:3px}.es-emph u{text-decoration-color:#c9a05a;text-decoration-thickness:2px;text-underline-offset:3px}.es-emph b{color:#0f2a4a}.es-ol{margin:0;padding-left:26px;list-style:decimal outside}.es-ol>li{list-style:decimal outside}.es-ol>li{margin:6px 0;line-height:1.55}.es-ol>li::marker{font-weight:700;color:#14365a}.es-legend{margin:6px 0 10px;font-size:13.5px;color:#55657a}.es-legend mark{background:#fff0b3;padding:0 3px;border-radius:3px}.es-legend u{text-decoration-color:#c9a05a;text-decoration-thickness:2px}</style>';
	$done = true;

	return $css . '<p class="es-legend">Chú thích: <mark>nền vàng</mark> = căn cứ văn bản · <b>chữ đậm</b> = ý chính, điểm số, mốc (lớp, mức, bước) · <u>gạch chân</u> = thuật ngữ cần nắm · <i>nghiêng</i> = cụm cần nhớ nguyên văn.</p>';
}
