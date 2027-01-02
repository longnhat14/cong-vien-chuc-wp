<?php
/**
 * Tủ sách kỳ thi (25/12/2026): sách ôn thi riêng của từng tin tuyển dụng.
 * - Trang tin: khối "Tủ sách kỳ thi" (tự hiện khi tin có sách đã xuất bản - không cần bật tay).
 * - Trang tài liệu: sách của Tủ sách mở bằng Vé kỳ thi của tin hoặc gói ôn thi (hộp QR tại chỗ), không bán lẻ.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Nhãn phạm vi vị trí / cấp học. */
function cvc_ts_scope_label( string $scope ): string {
	$map = array(
		'mam-non'            => 'Giáo viên mầm non',
		'tieu-hoc'           => 'Mọi vị trí tiểu học',
		'tieu-hoc-co-ban'    => 'Tiểu học (dạy các môn cơ bản)',
		'tieu-hoc-tieng-anh' => 'Tiếng Anh tiểu học',
		'thcs'               => 'Mọi vị trí THCS',
		'thcs-toan'          => 'Toán THCS',
		'thcs-ngu-van'       => 'Ngữ văn THCS',
		// 27/12/2026: phạm vi của các Tủ sách mới (Kim Liên, Thiên Lộc...).
		'vong-1'                 => 'Vòng 1 – kiến thức chung',
		'vong-2'                 => 'Vòng 2 – chuyên ngành',
		'tieu-hoc-nang-khieu'    => 'Mĩ thuật, Tin học, GDTC tiểu học',
		'thcs-tieng-anh'         => 'Tiếng Anh THCS',
		'thcs-lich-su-dia-li'    => 'Lịch sử, Địa lí THCS',
		'thcs-hoa-cong-nghe-tin' => 'Hóa, Công nghệ, Tin học THCS',
		'thcs-am-nhac-mi-thuat'  => 'Âm nhạc, Mĩ thuật THCS',
		// 28/12/2026: sổ tay thi giảng theo môn Khương Đình.
		'tieu-hoc-mt-gdtc'           => 'Mĩ thuật, GDTC tiểu học',
		'thcs-sinh-hoa'              => 'Sinh học, Hóa học THCS',
		'thcs-tin-cong-nghe-gdcd'    => 'Tin học, Công nghệ, GDCD THCS',
		'thcs-am-nhac-mi-thuat-gdtc' => 'Âm nhạc, Mĩ thuật, GDTC THCS',
		'qlda'                   => 'Quản lý dự án',
		'ptqd'                   => 'Phát triển quỹ đất',
		'khdt'                   => 'Kế hoạch – đầu tư',
		'bttdc'                  => 'Kiểm đếm, bồi thường, tái định cư',
		'dat-dai'                => 'Đất đai, địa chính',
		'ke-toan'                => 'Kế toán',
		'hanh-chinh'             => 'Hành chính – Tổng hợp',
		// 01/01/2027: Tủ sách Văn phòng đăng ký đất đai (tin #5864).
		'vpdk-dc'                => 'Địa chính, đo đạc bản đồ',
		'vpdk-luu-tru'           => 'Lưu trữ',
		'vpdk-kntc'              => 'Khiếu nại, tố cáo',
		'vpdk-cntt'              => 'Công nghệ thông tin',
	);
	return $map[ $scope ] ?? ucfirst( str_replace( '-', ' ', $scope ) );
}

/** 02/01/2027: khóa sổ tay nghề (ấn bản chung) -> phạm vi sách riêng tin tương ứng (cùng CVC_TS_KW). */
const CVC_TS_NGHE_SCOPE = array( 'v1' => 'vong-1', 'qlda' => 'qlda', 'dat-dai' => 'dat-dai', 'khdt' => 'khdt', 'dia-chinh' => 'vpdk-dc', 'ke-toan' => 'ke-toan', 'hanh-chinh' => 'hanh-chinh' );

/**
 * 02/01/2027: sổ tay ngành + cẩm nang của một vị trí thuộc nhóm tin Ban QLDA / đất đai, theo loại nghề máy chủ đã xếp (data.nghe.positions).
 * Không xếp được loại thì trả rỗng (nơi gọi dùng cách cũ theo từ khóa).
 *
 * @return array{book:?array, guide:?array}
 */
function cvc_ts_nghe_for( array $d, string $pos_name ): array {
	$out = array( 'book' => null, 'guide' => null );
	$n   = mb_strtolower( trim( $pos_name ) );
	foreach ( (array) ( $d['nghe']['positions'] ?? array() ) as $p ) {
		if ( mb_strtolower( trim( (string) ( $p['name'] ?? '' ) ) ) !== $n || empty( $p['types'] ) ) {
			continue;
		}
		$types = (array) $p['types'];
		foreach ( (array) ( $d['guides'] ?? array() ) as $g ) {
			if ( null === $out['guide'] && 'cn:' . (string) $types[0] === (string) ( $g['target'] ?? '' ) ) {
				$out['guide'] = $g;
			}
		}
		$want = array();
		foreach ( array_slice( (array) ( $p['books'] ?? array() ), 1 ) as $k ) { // [0] = v1
			$want[] = CVC_TS_NGHE_SCOPE[ (string) $k ] ?? '';
		}
		$own_alias = array( 'dat-dai' => array( 'dat-dai', 'ptqd', 'bttdc' ), 'hanh-chinh' => array( 'hanh-chinh', 'vpdk-luu-tru', 'vpdk-kntc' ) );
		foreach ( $want as $sc ) {
			foreach ( (array) ( $d['books'] ?? array() ) as $b ) {
				if ( null === $out['book'] && in_array( (string) ( $b['scope'] ?? '' ), $own_alias[ $sc ] ?? array( $sc ), true ) ) {
					$out['book'] = $b;
				}
			}
		}
		break;
	}
	return $out;
}

/** Nút cẩm nang vị trí (cạnh nút sổ tay) – mở hộp đọc thử. */
function cvc_ts_guide_btn( ?array $g ): string {
	if ( ! $g || empty( $g['slug'] ) ) {
		return '';
	}
	$url = cvc_document_url( (string) $g['slug'] );
	return ' <a class="rd-ebook is-guide" href="' . esc_url( $url ) . '" data-ebook="' . esc_url( add_query_arg( 'doc-thu', '1', $url ) ) . '" data-ebook-t="' . esc_attr( (string) $g['title'] ) . '" title="' . esc_attr( 'Đọc thử cẩm nang vị trí: ' . (string) $g['title'] ) . '" aria-label="' . esc_attr( 'Đọc thử cẩm nang của vị trí: ' . (string) $g['title'] ) . '"><i class="fa-solid fa-bookmark" aria-hidden="true"></i></a>';
}

/** Sách của tin (API, có quyền đọc theo người đang xem). Khách: lưu đệm 10 phút. */
function cvc_ts_books( int $rid ): array {
	static $memo = array(); // 29/12/2026: dùng ở khối Tủ sách, cột phải và nút sách từng vị trí – gọi API 1 lần / trang.
	if ( $rid <= 0 ) {
		return array();
	}
	if ( isset( $memo[ $rid ] ) ) {
		return $memo[ $rid ];
	}
	$token = cvc_auth_token();
	$key   = 'cvc_ts_books_' . $rid;
	if ( null === $token ) {
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}
	}
	$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/documents/recruitment/' . $rid, array(), $token );
	$out = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	if ( null === $token && $res['ok'] ) {
		set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
	}
	// 02/01/2027: "Cẩm nang vị trí" (target = mã vị trí) chỉ hiện trong khối "Sách cho vị trí của bạn" – tách khỏi danh sách sách chung của tin.
	$all = (array) ( $out['books'] ?? array() );
	// 02/01/2027 (nhóm tin Ban QLDA / đất đai): sách theo nghề dùng chung (nghe) – sổ tay mang phạm vi tương ứng của sách riêng tin để nút sách chọn được;
	// cẩm nang (nghe = cn:<loại vị trí>) là cẩm nang vị trí, gắn theo loại nghề của từng vị trí (data.nghe.positions).
	foreach ( $all as &$b ) {
		$ng = is_array( $b ) ? (string) ( $b['nghe'] ?? '' ) : '';
		if ( '' === $ng ) {
			continue;
		}
		$b['edition'] = 'chung';
		if ( 0 === strpos( $ng, 'cn:' ) ) {
			$b['target'] = $ng;
		} else {
			$b['scope'] = CVC_TS_NGHE_SCOPE[ $ng ] ?? (string) ( $b['scope'] ?? '' );
		}
	}
	unset( $b );
	$out['guides'] = array_values( array_filter( $all, static fn ( $b ) => is_array( $b ) && '' !== (string) ( $b['target'] ?? '' ) ) );
	$out['books']  = array_values( array_filter( $all, static fn ( $b ) => is_array( $b ) && '' === (string) ( $b['target'] ?? '' ) ) );
	return $memo[ $rid ] = $out;
}

/** Khối "Tủ sách kỳ thi" trên trang tin. */
function cvc_ts_render_block( int $rid, string $back = '' ): void {
	$d      = cvc_ts_books( $rid );
	$books  = (array) ( $d['books'] ?? array() );
	$guides = array_values( array_filter( (array) ( $d['guides'] ?? array() ), static fn ( $g ) => 'chung' === ( $g['edition'] ?? '' ) ) ); // 02/01/2027: cẩm nang theo loại vị trí (nhóm Ban QLDA / đất đai)
	if ( ! $books ) {
		return;
	}
	$owned_any = (bool) array_filter( $books, static fn ( $b ) => ! empty( $b['owned'] ) );
	$paywall   = ! empty( $d['paywall'] );
	$sale      = ! empty( $d['paid_mode'] ); // 26/12/2026: sách bán riêng
	?>
	<section class="rd-card ts-shelf" id="tu-sach" aria-labelledby="rd-ts-h">
		<div class="rd-card-head"><h2 id="rd-ts-h"><span class="rd-ico" aria-hidden="true">▥</span>Tủ sách kỳ thi của tin này <small class="rd-muted">· <?php echo (int) count( $books ); ?> cuốn</small></h2></div>
		<div class="rd-card-body">
			<p class="rd-muted ts-lead">Sổ tay ôn thi viết riêng cho kỳ tuyển này, theo đúng đề cương và từng cấp học, môn dạy.<?php echo $paywall ? ( $owned_any ? ' Bạn đã có quyền đọc trọn và tải PDF có tên bạn.' : ' Đọc thử miễn phí phần đầu; đọc trọn và tải PDF kèm <b>Vé kỳ thi</b> của tin hoặc <b>gói ôn thi</b>.' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<div class="ts-grid">
				<?php foreach ( $books as $b ) : ?>
					<a class="ts-book" href="<?php echo esc_url( cvc_document_url( (string) $b['slug'] ) ); ?>" data-cvc-go="rd-ts-book">
						<?php if ( ! empty( $b['thumb'] ) ) : ?><img src="<?php echo esc_url( (string) $b['thumb'] ); ?>" alt="" loading="lazy" width="120" height="170"><?php else : ?><span class="ts-cover" aria-hidden="true">SỔ TAY<br>ÔN THI</span><?php endif; ?>
						<span class="ts-body">
							<span class="ts-scope"><?php echo esc_html( cvc_ts_scope_label( (string) ( $b['scope'] ?? '' ) ) ); ?></span>
							<b class="ts-title"><?php echo esc_html( (string) $b['title'] ); ?></b>
							<span class="ts-meta"><?php echo (int) ( $b['page_count'] ?? 0 ); ?> trang · <?php echo ! empty( $b['owned'] ) ? 'Đã có – đọc trọn' : ( $sale && ! empty( $b['quote']['final'] ) ? '<b class="ts-price">' . esc_html( number_format( (int) $b['quote']['final'], 0, ',', '.' ) ) . ' ₫</b> · đọc thử miễn phí' : 'Đọc thử miễn phí' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
			<?php if ( $guides ) : ?>
				<h3 class="ts-gh">Cẩm nang theo vị trí <small class="rd-muted">· có trong Vé của tin, đọc thử miễn phí</small></h3>
				<ul class="ts-glist">
					<?php foreach ( $guides as $g ) : ?>
						<li><a href="<?php echo esc_url( cvc_document_url( (string) $g['slug'] ) ); ?>" data-cvc-go="rd-ts-guide"><?php echo esc_html( (string) preg_replace( '/^Cẩm nang vị trí\s*/u', '', (string) $g['title'] ) ); ?></a> <small class="rd-muted"><?php echo ! empty( $g['owned'] ) ? 'Đã có – đọc trọn' : (int) ( $g['page_count'] ?? 0 ) . ' trang'; ?></small></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $sale ) : ?>
				<p class="ts-cta"><small class="rd-muted">Sách bán riêng, mua một lần đọc mãi. Mua từ 2 cuốn của kỳ thi này giảm <?php echo (int) ( $d['bundle_pct'] ?? 30 ); ?>%; người có gói ôn thi hoặc Vé kỳ thi giảm 20%. Bấm vào một cuốn để đọc thử và mua.</small></p>
			<?php elseif ( $paywall && ! $owned_any ) : ?>
				<p class="ts-cta">
					<?php if ( cvc_is_logged_in() ) : ?>
						<button type="button" class="rd-btn is-gold" data-qp-open data-cvc-go="rd-ts-buy">Mua Vé kỳ thi – đọc trọn tủ sách</button>
					<?php else : ?>
						<a class="rd-btn is-gold" href="<?php echo esc_url( cvc_login_url( ( '' !== $back ? $back : home_url( '/' ) ) . '#tu-sach' ) ); ?>">Đăng nhập để mua Vé kỳ thi</a>
					<?php endif; ?>
					<small class="rd-muted">Vé kỳ thi của tin gồm cả đề riêng, đề bám danh mục, phòng thi viết và Tủ sách.</small>
				</p>
			<?php endif; ?>
		</div>
		<style>
		.ts-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:12px;margin-top:10px}
		.ts-book{display:grid;grid-template-columns:76px minmax(0,1fr);gap:12px;align-items:center;padding:10px;border:1px solid var(--line,#e3e7e9);border-radius:12px;background:#fff;color:inherit;text-decoration:none;transition:box-shadow .15s,transform .15s}
		.ts-book:hover{box-shadow:0 8px 22px #0a1d3314;transform:translateY(-1px)}
		.ts-book img,.ts-cover{width:76px;height:108px;border-radius:6px;object-fit:cover;box-shadow:0 4px 12px #0a1d3326}
		.ts-cover{display:flex;align-items:center;justify-content:center;text-align:center;background:#0b2238;color:#e2c27c;font:800 11px/1.3 "Times New Roman",serif}
		.ts-body{display:flex;flex-direction:column;gap:3px;min-width:0}
		.ts-scope{font-size:12px;font-weight:700;color:#8a6a1f;text-transform:uppercase;letter-spacing:.03em}
		.ts-title{font-size:15.5px;line-height:1.35;color:#0b2238}
		.ts-meta{font-size:13px;color:#55657a}
		.ts-price{color:#b3261e}
		.ts-cta{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:12px}
		.ts-gh{font-size:16px;margin:16px 0 6px;color:#0b2238}
		.ts-glist{margin:0;padding-left:18px;display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:4px 18px}
		.ts-glist a{color:#0b2238;font-weight:600}
		</style>
	</section>
	<?php
}

/**
 * 29/12/2026 (anh Nhật: "mỗi vị trí ... cuối tiêu đề có thêm biểu tượng sách ebook, click vào là hiện luôn phần đọc trước của sách tương ứng"):
 * chọn sổ tay hợp nhất cho một hàng vị trí. Thứ tự: sách môn / ngành khớp từ khóa trong tên vị trí (cùng cấp học) > sách chung cấp học > sách chung của vòng.
 * $lv: MN | TH | THCS | THPT | '' ; $round: 1 | 2.
 */
const CVC_TS_KW = array(
	'tieu-hoc-co-ban'            => array( 'tiếng việt', 'cơ bản' ),
	'tieu-hoc-tieng-anh'         => array( 'tiếng anh' ),
	'tieu-hoc-mt-gdtc'           => array( 'mĩ thuật', 'mỹ thuật', 'thể chất' ),
	'tieu-hoc-nang-khieu'        => array( 'mĩ thuật', 'mỹ thuật', 'tin học', 'thể chất' ),
	'thcs-toan'                  => array( 'toán' ),
	'thcs-ngu-van'               => array( 'ngữ văn' ),
	'thcs-tieng-anh'             => array( 'tiếng anh' ),
	'thcs-lich-su-dia-li'        => array( 'lịch sử', 'địa lí', 'địa lý' ),
	'thcs-sinh-hoa'              => array( 'sinh học', 'hóa học', 'hoá học', 'khoa học tự nhiên' ),
	'thcs-tin-cong-nghe-gdcd'    => array( 'tin học', 'công nghệ', 'công dân' ),
	'thcs-hoa-cong-nghe-tin'     => array( 'hóa học', 'hoá học', 'công nghệ', 'tin học' ),
	'thcs-am-nhac-mi-thuat'      => array( 'âm nhạc', 'mĩ thuật', 'mỹ thuật' ),
	'thcs-am-nhac-mi-thuat-gdtc' => array( 'âm nhạc', 'mĩ thuật', 'mỹ thuật', 'thể chất' ),
	'qlda'                       => array( 'quản lý dự án', 'dự án', 'dịch vụ công ích', 'thẩm kế', 'thẩm định', 'giám sát', 'kỹ thuật', 'xây dựng' ),
	'ptqd'                       => array( 'quỹ đất' ),
	'khdt'                       => array( 'kế hoạch', 'đầu tư' ),
	'bttdc'                      => array( 'bồi thường', 'tái định cư', 'kiểm đếm', 'giải phóng mặt bằng' ),
	'dat-dai'                    => array( 'đất đai', 'địa chính', 'bồi thường', 'quỹ đất', 'giải phóng mặt bằng', 'tái định cư' ), // 02/01/2027: + GPMB (Sầm Sơn #5873)
	'ke-toan'                    => array( 'kế toán', 'thủ quỹ' ),
	'hanh-chinh'                 => array( 'hành chính', 'tổng hợp', 'văn thư' ),
	'vpdk-dc'                    => array( 'địa chính', 'đo đạc', 'bản đồ', 'đăng ký đất đai' ),
	'vpdk-luu-tru'               => array( 'lưu trữ' ),
	'vpdk-kntc'                  => array( 'khiếu nại', 'tố cáo', 'tiếp công dân' ),
	'vpdk-cntt'                  => array( 'công nghệ thông tin', 'chuyển đổi số' ),
);

function cvc_ts_book_for( array $books, string $label, string $lv, int $round ): ?array {
	if ( ! $books ) {
		return null;
	}
	$lvs   = array( 'MN' => 'mam-non', 'TH' => 'tieu-hoc', 'THCS' => 'thcs', 'THPT' => 'thpt' );
	$hay   = ' ' . mb_strtolower( $label ) . ' ';
	if ( '' === $lv ) { // không biết cấp học: đoán từ tên vị trí / nhóm
		$lv = preg_match( '/mầm non|mẫu giáo|nhà trẻ/u', $hay ) ? 'MN' : ( preg_match( '/trung học cơ sở|thcs/u', $hay ) ? 'THCS' : ( preg_match( '/tiểu học/u', $hay ) ? 'TH' : ( preg_match( '/trung học phổ thông|thpt/u', $hay ) ? 'THPT' : '' ) ) );
	}
	$lslug = $lvs[ $lv ] ?? '';
	$by    = array();
	foreach ( $books as $b ) {
		$by[ (string) ( $b['scope'] ?? '' ) ] = $b;
	}
	if ( 1 === $round ) {
		return $by['vong-1'] ?? null;
	}
	$best = null;
	$bl   = 0;
	foreach ( $by as $scope => $b ) {
		if ( in_array( $scope, array( 'vong-1', 'vong-2', 'mam-non', 'tieu-hoc', 'thcs', 'thpt' ), true ) ) {
			continue;
		}
		// Sách theo cấp học (tieu-hoc-*, thcs-*) chỉ cho vị trí cùng cấp.
		if ( preg_match( '/^(mam-non|tieu-hoc|thcs|thpt)-/', (string) $scope, $m ) && $m[1] !== $lslug ) {
			continue;
		}
		foreach ( CVC_TS_KW[ $scope ] ?? cvc_ts_label_kw( (string) $scope ) as $kw ) {
			if ( false !== mb_strpos( $hay, $kw ) && mb_strlen( $kw ) > $bl ) {
				$best = $b;
				$bl   = mb_strlen( $kw );
			}
		}
	}
	if ( $best ) {
		return $best;
	}
	if ( '' !== $lslug && isset( $by[ $lslug ] ) ) {
		return $by[ $lslug ];
	}
	return $by['vong-2'] ?? null;
}

/** Phạm vi mới chưa có trong CVC_TS_KW: lấy từ khóa từ nhãn phạm vi (vd "Âm nhạc, Mĩ thuật THCS" -> âm nhạc, mĩ thuật). */
function cvc_ts_label_kw( string $scope ): array {
	$l = mb_strtolower( cvc_ts_scope_label( $scope ) );
	$l = (string) preg_replace( '/\b(thcs|thpt|tiểu học|mầm non|giáo viên|mọi vị trí|vòng \d)\b/u', ' ', $l );
	$out = array();
	foreach ( preg_split( '/\s*(?:,|;|\/| và |–|-)\s*/u', $l ) as $w ) {
		$w = trim( $w );
		if ( mb_strlen( $w ) >= 4 ) {
			$out[] = $w;
		}
	}
	return $out;
}

/** Nút sách nhỏ cuối tiêu đề hàng vị trí – mở hộp đọc thử (cvc_ts_preview_dialog). */
function cvc_ts_book_btn( ?array $b ): string {
	if ( ! $b || empty( $b['slug'] ) ) {
		return '';
	}
	$url = cvc_document_url( (string) $b['slug'] );
	return ' <a class="rd-ebook" href="' . esc_url( $url ) . '" data-ebook="' . esc_url( add_query_arg( 'doc-thu', '1', $url ) ) . '" data-ebook-t="' . esc_attr( (string) $b['title'] ) . '" title="' . esc_attr( 'Đọc thử sổ tay: ' . (string) $b['title'] ) . '" aria-label="' . esc_attr( 'Đọc thử sổ tay của vị trí: ' . (string) $b['title'] ) . '"><i class="fa-solid fa-book-open" aria-hidden="true"></i></a>';
}

/**
 * 30/12/2026 (anh Nhật: "biểu tượng sách gắn vào vị trí cần thiết"): sách trắc nghiệm tiếng Anh dùng chung mọi tin
 * (không thuộc tin nào) – biểu tượng ở hàng / tiêu đề Phần II ngoại ngữ đúng bậc và thẻ bên trang đề tiếng Anh.
 */
const CVC_LANG_BOOKS = array(
	'A2' => array( 'slug' => '800-cau-hoi-trac-nghiem-tieng-anh-vien-chuc-a2-nam-2027-kem-dap-an', 'title' => '800+ câu hỏi trắc nghiệm tiếng Anh viên chức A2 năm 2027 kèm đáp án', 'level' => 'A2' ),
	'B1' => array( 'slug' => '600-cau-hoi-trac-nghiem-tieng-anh-vien-chuc-b1-nam-2027-kem-dap-an', 'title' => '600+ câu hỏi trắc nghiệm tiếng Anh viên chức B1 năm 2027 kèm đáp án', 'level' => 'B1' ),
);

/** Sách tiếng Anh hợp với nhãn ngoại ngữ ("Tiếng Anh Bậc 2 (A2)", "… hoặc Tiếng Trung Bậc 3"…): xét từng vế, chỉ vế tiếng Anh. */
function cvc_lang_books_for( string $hay ): array {
	$out = array();
	$en  = false; // vế không ghi ngôn ngữ ("Tiếng Anh A2, B1") theo ngôn ngữ của vế trước
	foreach ( preg_split( '/\s+hoặc\s+|[,;|]|\s+\/\s+/u', mb_strtolower( $hay ) ) as $seg ) {
		if ( preg_match( '/ti[eế]ng anh|english/u', $seg ) ) { // cả slug đề không dấu (tieng anh bac 2 a2)
			$en = true;
		} elseif ( preg_match( '/ti[eế]ng (trung|ph[aá]p|nga|nh[aậ]t|h[aà]n|[dđ][uứ]c)|chinese|french/u', $seg ) ) {
			$en = false;
		}
		if ( ! $en ) {
			continue;
		}
		if ( preg_match( '/\ba2\b|b[aậ]c\s*2\b/u', $seg ) ) {
			$out['A2'] = CVC_LANG_BOOKS['A2'];
		}
		if ( preg_match( '/\bb1\b|b[aậ]c\s*3\b/u', $seg ) ) {
			$out['B1'] = CVC_LANG_BOOKS['B1'];
		}
	}
	return array_values( $out );
}

/** Nhãn một nhóm đề (tiêu đề + tên từng đề + slug không dấu) để xét bậc tiếng Anh. */
function cvc_lang_group_hay( array $g ): string {
	$parts = array( (string) ( $g['h'] ?? '' ) );
	foreach ( (array) ( $g['items'] ?? array() ) as $it ) {
		if ( is_array( $it ) ) {
			$parts[] = (string) ( $it['t'] ?? '' );
			$parts[] = str_replace( '-', ' ', (string) ( $it['k'] ?? '' ) );
		}
	}
	return implode( ' | ', $parts );
}

/** Biểu tượng sách (mở hộp đọc thử) cho mỗi sách tiếng Anh hợp nhãn; tự gắn hộp đọc thử vào chân trang. */
function cvc_lang_book_btns( string $hay ): string {
	$html = '';
	foreach ( cvc_lang_books_for( $hay ) as $b ) {
		$url   = cvc_document_url( (string) $b['slug'] );
		$html .= ' <a class="rd-ebook is-lang" href="' . esc_url( $url ) . '" data-ebook="' . esc_url( add_query_arg( 'doc-thu', '1', $url ) ) . '" data-ebook-t="' . esc_attr( (string) $b['title'] ) . '" title="' . esc_attr( 'Đọc thử sách: ' . (string) $b['title'] ) . '" aria-label="' . esc_attr( 'Đọc thử sách trắc nghiệm tiếng Anh ' . (string) $b['level'] ) . '"><i class="fa-solid fa-book-open" aria-hidden="true"></i></a>';
	}
	if ( '' !== $html ) {
		add_action( 'wp_footer', 'cvc_ts_preview_dialog', 4 );
	}
	return $html;
}

/** Thẻ cột bên trang đề tiếng Anh: sách trắc nghiệm đúng bậc (đọc thử + mở trang sách). */
function cvc_lang_book_card( string $hay ): void {
	$books = cvc_lang_books_for( $hay );
	if ( ! $books ) {
		return;
	}
	add_action( 'wp_footer', 'cvc_ts_preview_dialog', 4 );
	echo '<div class="dz-card xd-lbook"><h3 class="dz-sideh2">Sách ôn phần tiếng Anh</h3>';
	foreach ( $books as $b ) {
		$url = cvc_document_url( (string) $b['slug'] );
		echo '<p class="xd-lbook-t"><a href="' . esc_url( $url ) . '">' . esc_html( (string) $b['title'] ) . '</a></p>';
		echo '<p class="xd-lbook-a"><a class="rd-ebook is-lang" href="' . esc_url( $url ) . '" data-ebook="' . esc_url( add_query_arg( 'doc-thu', '1', $url ) ) . '" data-ebook-t="' . esc_attr( (string) $b['title'] ) . '" aria-label="' . esc_attr( 'Đọc thử sách ' . (string) $b['level'] ) . '"><i class="fa-solid fa-book-open" aria-hidden="true"></i></a> <a href="' . esc_url( $url ) . '">Đọc thử, xem mục lục →</a></p>';
	}
	echo '<style>.xd-lbook-t{margin:6px 0 4px;font-weight:700;line-height:1.35}.xd-lbook-a{display:flex;align-items:center;gap:8px;margin:0 0 6px;font-size:14px}.xd-lbook-a .rd-ebook{margin-left:0}</style></div>';
}

/** Hộp đọc thử (1 lần / trang): iframe trang sách ở chế độ nhúng ?doc-thu=1. */
function cvc_ts_preview_dialog(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<dialog class="rd-ebook-dlg" id="rdEbookDlg" aria-labelledby="rdEbookT">
		<div class="rd-ebook-head"><b id="rdEbookT">Đọc thử sổ tay</b><a class="rd-ebook-open" href="#" target="_top">Mở trang sách ↗</a><button type="button" class="rd-ebook-x" aria-label="Đóng">×</button></div>
		<iframe title="Đọc thử sổ tay" src="about:blank"></iframe>
	</dialog>
	<style>
	.rd-ebook{display:inline-grid;place-items:center;flex:none;width:26px;height:26px;margin-left:6px;border-radius:7px;border:1px solid #e2c27c;background:#fff7e6;color:#8a5a12;vertical-align:middle;text-decoration:none;font-size:12.5px;line-height:1}
	/* 29/12/2026 (anh Nhật): biểu tượng sách nằm ngay sau tên vị trí, không bị đẩy ra cuối hàng; nút Tập giảng vẫn ở bên phải. */
	.rd-r2all .rd-r2all-h{justify-content:flex-start;flex-wrap:wrap}
	.rd-r2all .rd-r2all-h .rd-ebook{margin-left:0}
	.rd-ebook.is-guide{border-color:#9fc5b8;background:#eef7f3;color:#1f6b52} /* 02/01/2027: cẩm nang vị trí */
	.rd-r2all .rd-r2all-h .rd-r2all-tp{margin-left:auto}
	.rd-eset-t{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
	.rd-eset-t .rd-ebook{margin-left:0}
	.rd-ebook:hover{background:#f6e3bd}
	.rd-ebook:focus-visible{outline:2px solid #123a63;outline-offset:2px}
	.rd-ebook-dlg{width:min(980px,96vw);height:min(92vh,1100px);max-height:92vh;padding:0;border:0;border-radius:14px;overflow:hidden;box-shadow:0 24px 70px rgba(8,25,44,.35)}
	.rd-ebook-dlg[open]{display:flex;flex-direction:column}
	.rd-ebook-dlg::backdrop{background:rgba(8,20,36,.55)}
	.rd-ebook-head{display:flex;align-items:center;gap:10px;padding:10px 14px;background:#0b2238;color:#fff}
	.rd-ebook-head b{flex:1;min-width:0;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
	.rd-ebook-open{color:#f2c46f;font-weight:700;white-space:nowrap;text-decoration:none}
	.rd-ebook-x{width:34px;height:34px;border:1px solid #ffffff40;border-radius:50%;background:#ffffff14;color:#fff;font-size:20px;cursor:pointer;flex:none}
	.rd-ebook-dlg iframe{flex:1;width:100%;border:0;background:#f4f1ea}
	@media(max-width:600px){.rd-ebook-dlg{width:100vw;height:100dvh;max-width:100vw;max-height:100dvh;border-radius:0}.rd-ebook-open{display:none}}
	</style>
	<script>
	(function(){var d=document.getElementById('rdEbookDlg');if(!d||!d.showModal)return;var f=d.querySelector('iframe'),t=document.getElementById('rdEbookT'),o=d.querySelector('.rd-ebook-open'),last=null;
	document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a.rd-ebook[data-ebook]');if(!a||e.ctrlKey||e.metaKey||e.shiftKey)return;e.preventDefault();last=a;t.textContent=a.getAttribute('data-ebook-t')||'Đọc thử sổ tay';o.href=a.href;f.src=a.getAttribute('data-ebook');d.showModal();});
	function close(){d.close();}d.querySelector('.rd-ebook-x').addEventListener('click',close);d.addEventListener('click',function(e){if(e.target===d)close();});
	d.addEventListener('close',function(){f.src='about:blank';if(last)last.focus();});})();
	</script>
	<?php
}

/**
 * Trang tài liệu: hộp mua cho sách Tủ sách kỳ thi (thay nút mua lẻ). Trả true nếu đã in (template bỏ hộp mua mặc định).
 */
function cvc_ts_doc_buybox( array $doc, bool $logged_in ): bool {
	if ( ! empty( $doc['sale'] ) ) { // 26/12/2026: sách bán riêng (mọi sách trả phí, không kèm gói / Vé)
		return cvc_book_buybox( $doc, $logged_in );
	}
	$ts = (array) ( $doc['ts'] ?? array() );
	if ( ! $ts || ! empty( $doc['can_download'] ) ) {
		return false;
	}
	$rid = (int) ( $ts['recruitment_id'] ?? 0 );
	?>
	<div class="ts-buy">
		<p class="text-sm text-ink-2"><b>Sách thuộc Tủ sách kỳ thi</b> (<?php echo esc_html( cvc_ts_scope_label( (string) ( $ts['scope'] ?? '' ) ) ); ?>). Đọc trọn và tải PDF có tên bạn kèm <b>Vé kỳ thi</b> của tin hoặc <b>gói ôn thi</b> – không bán lẻ từng cuốn.</p>
		<?php if ( $logged_in ) : ?>
			<button type="button" data-qp-open class="inline-flex items-center gap-2 px-6 py-3 text-white font-black text-sm rounded-xl bg-acc hover:bg-acc-deep mt-2"><i class="fa-solid fa-lock-open"></i> Mua Vé kỳ thi – đọc trọn</button>
		<?php else : ?>
			<a href="<?php echo esc_url( cvc_login_url( cvc_document_url( (string) ( $doc['slug'] ?? '' ) ) ) ); ?>" class="inline-flex items-center gap-2 px-6 py-3 text-white font-black text-sm rounded-xl bg-acc hover:bg-acc-deep mt-2"><i class="fa-solid fa-right-to-bracket"></i> Đăng nhập để mua Vé kỳ thi</a>
		<?php endif; ?>
		<?php if ( ! empty( $doc['recruitment']['slug'] ) ) : ?>
			<a class="text-sm font-bold text-acc ml-3" href="<?php echo esc_url( cvc_recruitment_url( (string) $doc['recruitment']['slug'] ) . '#tu-sach' ); ?>">Xem cả tủ sách của tin →</a>
		<?php endif; ?>
	</div>
	<?php
	if ( $logged_in && $rid > 0 && function_exists( 'cvc_qp_render' ) ) {
		add_action(
			'wp_footer',
			static function () use ( $rid, $doc ): void {
				cvc_qp_render(
					array(
						'rid'     => $rid,
						'feature' => 'book_read',
						'back'    => cvc_document_url( (string) ( $doc['slug'] ?? '' ) ),
						'title'   => 'Đọc trọn Tủ sách kỳ thi',
						'sub'     => 'Chọn Vé kỳ thi của tin hoặc gói ôn thi, quét mã QR – tiền về là đọc trọn và tải PDF ngay.',
					)
				);
			},
			4
		);
	}
	return true;
}

/**
 * 25/12/2026 – Phần đi kèm mỗi cuốn Tủ sách (tính lúc xem, theo tin): tóm tắt kỳ thi, lịch ôn theo tuần (in được),
 * điểm yếu của riêng người đọc. Người chưa mua thấy tóm tắt + tuần đầu của lịch ôn.
 */
function cvc_ts_companion( string $slug ): array {
	$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/documents/' . rawurlencode( $slug ) . '/companion', array(), cvc_auth_token() );
	return $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
}

function cvc_ts_companion_render( array $doc, bool $logged_in ): void {
	if ( empty( $doc['ts'] ) || empty( $doc['slug'] ) ) {
		return;
	}
	$c = cvc_ts_companion( (string) $doc['slug'] );
	if ( ! $c ) {
		return;
	}
	$sum   = (array) ( $c['summary'] ?? array() );
	$plan  = (array) ( $c['plan'] ?? array() );
	$weak  = (array) ( $c['weak'] ?? array() );
	$owned = ! empty( $doc['ts']['owned'] );
	$read_url = static fn ( string $anchor ): string => '#' . $anchor;
	?>
	<section class="dz-panel ts-kem" id="ts-kem" aria-label="Đi kèm sách: tóm tắt kỳ thi, lịch ôn, điểm yếu">
		<div class="ts-kem-grid">
			<div class="ts-kem-box" id="ts-tomtat">
				<h2 class="ts-kem-h">Tóm tắt kỳ thi</h2>
				<?php if ( ! empty( $sum['slug'] ) ) : ?><p class="ts-kem-sub"><a href="<?php echo esc_url( cvc_recruitment_url( (string) $sum['slug'] ) ); ?>"><?php echo esc_html( (string) ( $sum['title'] ?? '' ) ); ?></a></p><?php endif; ?>
				<dl class="ts-kem-dl">
					<?php foreach ( (array) ( $sum['rows'] ?? array() ) as $row ) : ?>
						<dt><?php echo esc_html( (string) $row['k'] ); ?></dt><dd><?php echo esc_html( (string) $row['v'] ); ?></dd>
					<?php endforeach; ?>
				</dl>
				<p class="ts-kem-note">Lấy từ thông báo và đề cương của tin, tự cập nhật khi có lịch thi mới.</p>
			</div>

			<div class="ts-kem-box" id="ts-yeu">
				<h2 class="ts-kem-h">Điểm yếu của bạn</h2>
				<?php if ( ! empty( $weak['login'] ) ) : ?>
					<p>Đăng nhập để xem chủ đề và điều luật bạn hay sai, tính từ chính các bài thi thử của bạn.</p>
					<a class="ts-kem-btn" href="<?php echo esc_url( cvc_login_url( cvc_document_url( (string) $doc['slug'] ) . '#ts-yeu' ) ); ?>">Đăng nhập</a>
				<?php elseif ( empty( $weak['enough'] ) ) : ?>
					<p>Bạn mới làm <?php echo (int) ( $weak['answered'] ?? 0 ); ?> câu trắc nghiệm – cần ít nhất 10 câu để thấy điểm yếu. Làm một đề thi thử, phần này tự cập nhật.</p>
				<?php else : ?>
					<p class="ts-kem-sub">Từ <?php echo (int) $weak['answered']; ?> câu bạn đã làm<?php echo 'tin' === ( $weak['scope'] ?? '' ) ? ' ở các đề của tin này' : ' trong 4 tháng gần đây'; ?> · đúng <?php echo (int) $weak['acc']; ?>%</p>
					<?php if ( ! empty( $weak['topics'] ) ) : ?>
						<ul class="ts-kem-bars">
							<?php foreach ( (array) $weak['topics'] as $t ) : $acc = max( 0, min( 100, (int) $t['acc'] ) ); ?>
								<li>
									<span class="ts-kem-bar-l"><?php if ( ! empty( $t['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_topic_url( (string) $t['slug'] ) ); ?>"><?php echo esc_html( (string) $t['name'] ); ?></a><?php else : ?><?php echo esc_html( (string) $t['name'] ); ?><?php endif; ?></span>
									<span class="ts-kem-bar" aria-hidden="true"><i class="<?php echo $acc < 60 ? 'is-low' : ( $acc < 80 ? 'is-mid' : 'is-ok' ); ?>" style="width:<?php echo (int) $acc; ?>%"></i></span>
									<b><?php echo (int) $acc; ?>%</b><small><?php echo (int) $t['n']; ?> câu</small>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if ( ! empty( $weak['articles'] ) ) : ?>
						<p class="ts-kem-sub"><b>Điều luật bạn hay sai</b></p>
						<ul class="ts-kem-arts">
							<?php foreach ( (array) $weak['articles'] as $a ) : ?>
								<li><a href="<?php echo esc_url( home_url( (string) $a['url'] ) ); ?>"><?php echo esc_html( (string) $a['label'] ); ?></a> <span><?php echo esc_html( (string) $a['title'] ); ?></span> <small>sai <?php echo (int) $a['misses']; ?> lần</small></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="ts-kem-box ts-plan" id="ts-plan">
			<div class="ts-plan-head">
				<h2 class="ts-kem-h">Lịch ôn <?php echo (int) ( $plan['weeks_total'] ?? 0 ); ?> tuần<?php echo ! empty( $plan['exam_date'] ) ? ' tới ngày thi ' . esc_html( (string) $plan['exam_date'] ) : ''; ?></h2>
				<?php if ( $owned ) : ?><button type="button" class="ts-kem-btn" data-ts-print>In lịch ôn</button><?php endif; ?>
			</div>
			<p class="ts-kem-sub"><?php echo esc_html( (string) ( $doc['title'] ?? '' ) ); ?><?php echo ! empty( $plan['sample'] ) ? ' · Chưa có ngày thi: đây là lịch mẫu 6 tuần, tự chia lại khi tin công bố lịch thi.' : ''; ?></p>
			<ol class="ts-weeks">
				<?php foreach ( (array) ( $plan['weeks'] ?? array() ) as $w ) : ?>
					<li class="ts-week">
						<div class="ts-week-h"><b>Tuần <?php echo (int) $w['n']; ?></b> <span><?php echo esc_html( (string) $w['from'] . ' – ' . (string) $w['to'] ); ?></span></div>
						<p class="ts-week-f"><?php echo esc_html( (string) $w['focus'] ); ?></p>
						<?php if ( ! empty( $w['read'] ) ) : ?>
							<ul>
								<?php foreach ( (array) $w['read'] as $ch ) : ?>
									<li><span class="ts-box" aria-hidden="true"></span> Đọc: <a href="<?php echo esc_url( $read_url( (string) $ch['anchor'] ) ); ?>"><?php echo (int) $ch['idx']; ?>. <?php echo esc_html( (string) $ch['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<?php if ( ! empty( $w['practice'] ) ) : ?>
							<ul>
								<?php foreach ( (array) $w['practice'] as $p ) : $purl = 'essay' === ( $p['type'] ?? '' ) ? cvc_essay_set_url( (string) $p['slug'] ) : cvc_exam_url( (string) $p['slug'] ); ?>
									<li><span class="ts-box" aria-hidden="true"></span> Luyện: <a href="<?php echo esc_url( $purl ); ?>"><?php echo esc_html( (string) $p['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( ! empty( $plan['locked'] ) ) : ?>
				<div class="ts-plan-lock">
					<p><b>Xem trọn lịch <?php echo (int) ( $plan['weeks_total'] ?? 0 ); ?> tuần và in ra giấy</b> <?php echo function_exists( 'cvc_book_on_sale' ) && cvc_book_on_sale( $doc ) ? 'khi mua sách này.' : 'kèm Vé kỳ thi của tin hoặc gói ôn thi.'; ?></p>
					<?php if ( $logged_in ) : ?><button type="button" class="ts-kem-btn is-gold" data-qp-open><?php echo function_exists( 'cvc_book_on_sale' ) && cvc_book_on_sale( $doc ) ? 'Mua sách' : 'Mua Vé kỳ thi'; ?></button><?php else : ?><a class="ts-kem-btn is-gold" href="<?php echo esc_url( cvc_login_url( cvc_document_url( (string) $doc['slug'] ) . '#ts-plan' ) ); ?>"><?php echo function_exists( 'cvc_book_on_sale' ) && cvc_book_on_sale( $doc ) ? 'Đăng nhập để mua sách' : 'Đăng nhập để mua Vé'; ?></a><?php endif; ?>
				</div>
			<?php endif; ?>
			<p class="ts-kem-note ts-print-only">congvienchuc.com · In ngày <?php echo esc_html( wp_date( 'd/m/Y' ) ); ?> · Đánh dấu ô vuông khi xong từng việc.</p>
		</div>
		<style>
		.ts-kem{display:flex;flex-direction:column;gap:14px}
		.ts-kem-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:14px}
		.ts-kem-box{border:1px solid var(--line,#e3e7e9);border-radius:12px;padding:14px 16px;background:#fff}
		.ts-kem-h{font-weight:800;font-size:17px;line-height:1.3;color:#0b2238;margin:0 0 6px}
		.ts-kem-sub{font-size:13.5px;color:#55657a;margin:0 0 8px}
		.ts-kem-sub a{color:#0b5c8a;font-weight:700}
		.ts-kem-dl{display:grid;grid-template-columns:minmax(110px,max-content) 1fr;gap:6px 12px;margin:0;font-size:14px}
		.ts-kem-dl dt{color:#55657a}.ts-kem-dl dd{margin:0;color:#0b2238;font-weight:600}
		.ts-kem-note{font-size:12.5px;color:#7a8796;margin:8px 0 0}
		.ts-kem-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:10px;border:1px solid #0b5c8a;color:#0b5c8a;background:#fff;font-weight:800;font-size:13.5px;cursor:pointer;text-decoration:none}
		.ts-kem-btn.is-gold{background:#b8862b;border-color:#b8862b;color:#fff}
		.ts-kem-btn:focus-visible{outline:2px solid #0b5c8a;outline-offset:2px}
		.ts-kem-bars{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:7px}
		.ts-kem-bars li{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(60px,1fr) 42px 52px;gap:8px;align-items:center;font-size:13.5px}
		.ts-kem-bar-l{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
		.ts-kem-bar{height:8px;border-radius:99px;background:#eef1f4;overflow:hidden}.ts-kem-bar i{display:block;height:100%}
		.ts-kem-bar .is-low{background:#c2410c}.ts-kem-bar .is-mid{background:#b8862b}.ts-kem-bar .is-ok{background:#15803d}
		.ts-kem-bars small,.ts-kem-arts small{color:#7a8796}
		.ts-kem-arts{margin:0;padding-left:18px;font-size:13.5px;display:flex;flex-direction:column;gap:4px}.ts-kem-arts span{color:#55657a}
		.ts-plan-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px}
		.ts-weeks{list-style:none;margin:6px 0 0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr));gap:10px}
		.ts-week{border:1px solid #e8ecef;border-radius:10px;padding:10px 12px;break-inside:avoid}
		.ts-week-h{display:flex;justify-content:space-between;font-size:14px;color:#0b2238}.ts-week-h span{color:#7a8796;font-variant-numeric:tabular-nums}
		.ts-week-f{font-size:13px;color:#8a6a1f;font-weight:700;margin:3px 0 6px}
		.ts-week ul{list-style:none;margin:0 0 4px;padding:0;font-size:13.5px;display:flex;flex-direction:column;gap:4px}
		.ts-week a{color:#0b2238}
		.ts-box{display:inline-block;width:11px;height:11px;border:1.5px solid #9aa6b2;border-radius:2px;vertical-align:-1px;margin-right:2px}
		.ts-plan-lock{margin-top:10px;padding:12px;border-radius:10px;background:#fbf6ea;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
		.ts-plan-lock p{margin:0;font-size:14px}
		.ts-print-only{display:none}
		.ts-kem-box p{font-size:14px;line-height:1.55}
		@media (max-width:520px){.ts-kem-dl{grid-template-columns:1fr;gap:2px}.ts-kem-dl dd{margin-bottom:6px}.ts-kem-bars li{grid-template-columns:minmax(0,1fr) 60px 40px}.ts-kem-bars small{display:none}}
		@media print{
			body.ts-printing *{visibility:hidden}
			body.ts-printing #ts-plan,body.ts-printing #ts-plan *{visibility:visible}
			body.ts-printing #ts-plan{position:absolute;left:0;top:0;width:100%;border:0;padding:0}
			body.ts-printing [data-ts-print]{display:none}
			body.ts-printing .ts-print-only{display:block}
			body.ts-printing .ts-weeks{grid-template-columns:1fr 1fr}
			body.ts-printing .ts-week a{text-decoration:none}
		}
		</style>
		<script>
		(function () {
			var b = document.querySelector('[data-ts-print]');
			if (!b) { return; }
			b.addEventListener('click', function () {
				document.body.classList.add('ts-printing');
				window.print();
				setTimeout(function () { document.body.classList.remove('ts-printing'); }, 500);
			});
		})();
		</script>
	</section>
	<?php
}


/** 26/12/2026 – Sách bán riêng: đang bật bán sách và tài liệu này trả phí. */
function cvc_book_on_sale( array $doc ): bool {
	return ! empty( $doc['sale'] ) && empty( $doc['is_free'] );
}

/** Giá người đang xem phải trả (đã giảm cho người có gói / Vé nếu có). */
function cvc_book_final_price( array $doc ): int {
	$q = (array) ( $doc['sale']['quote'] ?? array() );
	return (int) ( $q['final'] ?? ( $doc['effective_price'] ?? 0 ) );
}

/**
 * Hộp mua sách: giá, đọc thử, nút "Mua sách" -> hộp QR tại chỗ (cuốn này / trọn bộ vị trí −30%). Trả true nếu đã in.
 */
function cvc_book_buybox( array $doc, bool $logged_in ): bool {
	if ( ! cvc_book_on_sale( $doc ) || ! empty( $doc['can_download'] ) ) {
		return false;
	}
	$sale    = (array) $doc['sale'];
	$q       = (array) ( $sale['quote'] ?? array() );
	$base    = (int) ( $q['base'] ?? 0 );
	$final   = (int) ( $q['final'] ?? $base );
	$bundles = (array) ( $sale['bundles'] ?? array() );
	$money   = static fn ( $n ) => number_format( (int) $n, 0, ',', '.' ) . ' ₫';
	$slug    = (string) ( $doc['slug'] ?? '' );
	$pages   = (int) ( $doc['book']['pages'] ?? ( $doc['page_count'] ?? 0 ) );
	?>
	<div class="bs-buy">
		<p class="bs-price"><b><?php echo esc_html( $money( $final ) ); ?></b><?php if ( $final < $base ) : ?> <s><?php echo esc_html( $money( $base ) ); ?></s> <span class="bs-off"><?php echo esc_html( (string) ( $q['reason'] ?? '' ) ); ?></span><?php endif; ?></p>
		<p class="bs-note">Mua một lần, đọc trọn trên web và tải PDF có tên bạn. Đọc thử phần đầu miễn phí ngay bên dưới.<?php if ( empty( $sale['holder'] ) && ! empty( $sale['holder_pct'] ) ) : ?> Người có gói ôn thi hoặc Vé kỳ thi được giảm <?php echo (int) $sale['holder_pct']; ?>%.<?php endif; ?></p>
		<?php if ( $logged_in ) : ?>
			<button type="button" data-qp-open class="bs-btn"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Mua sách – <?php echo esc_html( $money( $final ) ); ?></button>
		<?php else : ?>
			<a href="<?php echo esc_url( cvc_login_url( cvc_document_url( $slug ) ) ); ?>" class="bs-btn"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Đăng nhập để mua – <?php echo esc_html( $money( $final ) ); ?></a>
		<?php endif; ?>
		<?php foreach ( $bundles as $bd ) : ?>
			<p class="bs-bundle"><i class="fa-solid fa-layer-group" aria-hidden="true"></i> <b><?php echo esc_html( (string) $bd['label'] ); ?></b> (<?php echo (int) count( (array) $bd['ids'] ); ?> cuốn): <?php echo esc_html( $money( $bd['final'] ) ); ?> – tiết kiệm <?php echo esc_html( $money( $bd['saved'] ) ); ?> so với mua lẻ.</p>
		<?php endforeach; ?>
		<?php if ( ! empty( $doc['recruitment']['slug'] ) && ! empty( $doc['ts'] ) ) : ?>
			<a class="bs-link" href="<?php echo esc_url( cvc_recruitment_url( (string) $doc['recruitment']['slug'] ) . '#tu-sach' ); ?>">Xem các sách khác của kỳ thi này →</a>
		<?php endif; ?>
	</div>
	<style>
	.bs-buy{display:grid;gap:8px;max-width:560px}
	.bs-price{margin:0;font-size:15px;color:#5a6c79}.bs-price b{font-size:28px;color:#b3261e;letter-spacing:-.01em}.bs-price s{color:#8a96a3}
	.bs-off{display:inline-block;padding:2px 8px;border-radius:8px;background:#fdecea;color:#b3261e;font-size:12.5px;font-weight:bold}
	.bs-note{margin:0;font-size:14px;color:#3d4f5f}
	.bs-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:48px;padding:11px 22px;border:0;border-radius:12px;background:linear-gradient(100deg,#d7192d,#f04a1f);color:#fff!important;font:inherit;font-weight:bold;font-size:16px;text-decoration:none!important;cursor:pointer;box-shadow:0 8px 18px #d7192d40;justify-self:start}
	.bs-bundle{margin:0;padding:9px 12px;border-radius:10px;background:#fff8e6;border:1px solid #f0d58e;font-size:14px;color:#4a3a17}
	.bs-link{font-size:14px;font-weight:bold;color:#126f68}
	@media (max-width:560px){.bs-btn{justify-self:stretch}}
	</style>
	<?php
	if ( $logged_in && function_exists( 'cvc_qp_render' ) ) {
		$books = array(
			array( 'id' => (string) (int) $doc['id'], 'label' => 'Cuốn này', 'short' => 'Cuốn này', 'price' => $final, 'sub' => ( $pages ? $pages . ' trang · ' : '' ) . 'đọc trọn + tải PDF', 'icon' => 'fa-book', 'best' => ! $bundles ),
		);
		foreach ( $bundles as $i => $bd ) {
			$books[] = array( 'id' => implode( ',', array_map( 'intval', (array) $bd['ids'] ) ), 'label' => (string) $bd['label'], 'short' => 'Trọn bộ' . ( count( $bundles ) > 1 ? ' ' . ( $i + 1 ) : '' ),
				'price' => (int) $bd['final'], 'sub' => count( (array) $bd['ids'] ) . ' cuốn · tiết kiệm ' . $money( $bd['saved'] ), 'icon' => 'fa-layer-group', 'best' => 0 === $i );
		}
		add_action(
			'wp_footer',
			static function () use ( $books, $slug ): void {
				cvc_qp_render(
					array(
						'books'   => $books,
						'feature' => 'book_read',
						'back'    => cvc_document_url( $slug ),
						'kick'    => 'Mua sách',
						'title'   => 'Mua sách để đọc trọn',
						'sub'     => 'Chọn cuốn lẻ hoặc trọn bộ → quét QR, tiền về là đọc trọn và tải PDF ngay.',
					)
				);
			},
			4
		);
	}
	return true;
}
