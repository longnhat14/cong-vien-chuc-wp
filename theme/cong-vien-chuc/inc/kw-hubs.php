<?php
/**
 * Từ khóa chính + liên kết nội bộ (09/12/2026, claude/ke-hoach-tu-khoa-chinh-lien-ket-noi-bo.md).
 *
 * Mỗi từ khóa chính có đúng 1 trang chính:
 *   tuyển dụng công chức -> /tuyen-dung-cong-chuc/      ôn thi / luyện thi công chức -> /on-thi-cong-chuc/
 *   tuyển dụng viên chức -> /tuyen-dung-vien-chuc/      ôn thi / luyện thi viên chức -> /on-thi-vien-chuc/
 *
 * - Bài viết: tự gắn link lần xuất hiện ĐẦU TIÊN của cụm từ khóa (tối đa 2 link/bài, bỏ qua nếu bài đã link trang đó)
 *   + hộp "Chủ đề chính" cuối bài theo loại (công chức / viên chức / ngành).
 * - Trang chủ đề: đoạn giới thiệu từ số liệu thật + câu hỏi thường gặp (căn cứ NĐ 170/2025, NĐ 259/2026).
 * - /tuyen-dung/?loai=…[&tinh=…] (đúng 1 loại/ngành) -> 301 về trang chủ đề; tổ hợp lọc khác -> noindex.
 *
 * @package CongVienChuc
 */

defined( 'ABSPATH' ) || exit;

/** Đích của từ khóa chính: url + các biến thể anchor (xen kẽ, không lặp 1 cụm khớp đúng ở mọi nơi). */
function cvc_kw_targets(): array {
	return array(
		'tuyen-cong-chuc' => array( 'url' => home_url( '/tuyen-dung-cong-chuc/' ), 'label' => 'Tuyển dụng công chức', 'anchors' => array( 'tuyển dụng công chức', 'tin tuyển dụng công chức', 'thông báo tuyển dụng công chức' ) ),
		'tuyen-vien-chuc' => array( 'url' => home_url( '/tuyen-dung-vien-chuc/' ), 'label' => 'Tuyển dụng viên chức', 'anchors' => array( 'tuyển dụng viên chức', 'tin tuyển dụng viên chức', 'thông báo tuyển dụng viên chức' ) ),
		'on-cong-chuc'    => array( 'url' => home_url( '/on-thi-cong-chuc/' ), 'label' => 'Ôn thi công chức', 'anchors' => array( 'ôn thi công chức', 'luyện thi công chức', 'đề ôn thi công chức' ) ),
		'on-vien-chuc'    => array( 'url' => home_url( '/on-thi-vien-chuc/' ), 'label' => 'Ôn thi viên chức', 'anchors' => array( 'ôn thi viên chức', 'luyện thi viên chức', 'đề ôn thi viên chức' ) ),
		'tuyen-giao-vien' => array( 'url' => home_url( '/tuyen-giao-vien/' ), 'label' => 'Tuyển dụng giáo viên', 'anchors' => array( 'tuyển dụng giáo viên' ) ),
		'tuyen-y-te'      => array( 'url' => home_url( '/tuyen-dung-y-te/' ), 'label' => 'Tuyển dụng y tế', 'anchors' => array( 'tuyển dụng ngành y tế' ) ),
		'on-giao-vien'    => array( 'url' => home_url( '/on-thi-vien-chuc-giao-vien/' ), 'label' => 'Ôn thi viên chức giáo viên', 'anchors' => array( 'ôn thi viên chức giáo viên' ) ),
		'on-y-te'         => array( 'url' => home_url( '/on-thi-vien-chuc-y-te/' ), 'label' => 'Ôn thi viên chức y tế', 'anchors' => array( 'ôn thi viên chức y tế' ) ),
		'tuyen-hop-dong'  => array( 'url' => home_url( '/tuyen-dung/hop-dong/' ), 'label' => 'Tuyển dụng hợp đồng', 'anchors' => array( 'tuyển dụng lao động hợp đồng' ) ),
		// 10/12/2026: trang luyện thi / thi thử theo loại.
		'luyen-vien-chuc' => array( 'url' => home_url( '/luyen-thi-trac-nghiem-vien-chuc/' ), 'label' => 'Luyện thi trắc nghiệm viên chức', 'anchors' => array( 'luyện thi trắc nghiệm viên chức' ) ),
		'luyen-cong-chuc' => array( 'url' => home_url( '/luyen-thi-trac-nghiem-cong-chuc/' ), 'label' => 'Luyện thi trắc nghiệm công chức', 'anchors' => array( 'luyện thi trắc nghiệm công chức' ) ),
		'thu-vien-chuc'   => array( 'url' => home_url( '/thi-thu-trac-nghiem-vien-chuc/' ), 'label' => 'Thi thử trắc nghiệm viên chức', 'anchors' => array( 'thi thử trắc nghiệm viên chức' ) ),
		'thu-cong-chuc'   => array( 'url' => home_url( '/thi-thu-trac-nghiem-cong-chuc/' ), 'label' => 'Thi thử trắc nghiệm công chức', 'anchors' => array( 'thi thử trắc nghiệm công chức' ) ),
		'tn-vien-chuc'    => array( 'url' => home_url( '/on-thi-trac-nghiem-vien-chuc/' ), 'label' => 'Ôn thi trắc nghiệm viên chức', 'anchors' => array( 'ôn thi trắc nghiệm viên chức', 'câu hỏi trắc nghiệm viên chức' ) ),
		'tuyen-hai-quan'  => array( 'url' => home_url( '/tuyen-dung-hai-quan/' ), 'label' => 'Tuyển dụng công chức Hải quan', 'anchors' => array( 'tuyển dụng công chức hải quan', 'thi công chức hải quan', 'hải quan tuyển dụng' ) ), // 10/12/2026
		'tuyen-thue'      => array( 'url' => home_url( '/tuyen-dung-thue/' ), 'label' => 'Tuyển dụng công chức Thuế', 'anchors' => array( 'tuyển dụng công chức thuế', 'thi công chức thuế' ) ),
		'tn-cong-chuc'    => array( 'url' => home_url( '/on-thi-trac-nghiem-cong-chuc/' ), 'label' => 'Ôn thi trắc nghiệm công chức', 'anchors' => array( 'ôn thi trắc nghiệm công chức', 'câu hỏi trắc nghiệm công chức' ) ),
	);
}

/** Anchor xen kẽ, cố định theo $seed (mỗi trang luôn cùng 1 biến thể). */
function cvc_kw_anchor( string $key, string $seed ): string {
	$a = (array) ( cvc_kw_targets()[ $key ]['anchors'] ?? array( '' ) );

	return (string) $a[ crc32( $key . '|' . $seed ) % count( $a ) ];
}

/** Loại tuyển dụng -> cặp trang (tuyển dụng, ôn thi). */
function cvc_kw_pair_for_type( string $type ): array {
	return array(
		'civil_servant'   => array( 'tuyen-cong-chuc', 'on-cong-chuc' ),
		'public_employee' => array( 'tuyen-vien-chuc', 'on-vien-chuc' ),
		'contract'        => array( 'tuyen-hop-dong', 'on-vien-chuc' ),
	)[ $type ] ?? array();
}

/* ------------------------------ Bài viết: tự gắn link từ khóa ------------------------------ */

/**
 * Gắn link lần xuất hiện đầu tiên của cụm từ khóa trong thân bài (bỏ qua tiêu đề, link sẵn có, mã, khối no-autolink).
 */
function cvc_kw_autolink( string $html, int $max = 2 ): string {
	if ( '' === $html || $max <= 0 ) {
		return $html;
	}
	$pats = array(
		'on-vien-chuc'    => '(?:ôn|luyện)\s+thi\s+viên\s+chức',
		'on-cong-chuc'    => '(?:ôn|luyện)\s+thi\s+công\s+chức',
		'tuyen-vien-chuc' => 'tuyển\s+dụng\s+viên\s+chức',
		'tuyen-cong-chuc' => 'tuyển\s+dụng\s+công\s+chức',
	);
	$targets = cvc_kw_targets();
	// Bài đã có link tới trang chính -> không gắn thêm.
	foreach ( array_keys( $pats ) as $k ) {
		$path = (string) wp_parse_url( $targets[ $k ]['url'], PHP_URL_PATH );
		if ( false !== stripos( $html, 'href="' . $targets[ $k ]['url'] ) || preg_match( '#href="' . preg_quote( $path, '#' ) . '["?]#', $html ) ) {
			unset( $pats[ $k ] );
		}
	}
	if ( ! $pats ) {
		return $html;
	}
	$parts = preg_split( '/(<!--.*?-->|<[^>]+>)/us', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $html;
	}
	$skip  = array( 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'script', 'style', 'code', 'pre', 'button', 'textarea', 'select', 'option', 'nav', 'figcaption', 'noscript', 'svg', 'summary', 'label', 'table' );
	$depth = array_fill_keys( $skip, 0 );
	$no    = 0;
	$stack = array();
	$done  = 0;
	foreach ( $parts as $i => $part ) {
		if ( 1 === $i % 2 ) {
			if ( preg_match( '#^<(/?)([a-z0-9]+)([^>]*)>$#i', $part, $t ) ) {
				$close = '/' === $t[1];
				$name  = strtolower( $t[2] );
				$self  = '/' === substr( rtrim( $part, '> ' ), -1 ) || in_array( $name, array( 'br', 'img', 'hr', 'input', 'meta', 'link' ), true );
				if ( isset( $depth[ $name ] ) && ! $self ) {
					$depth[ $name ] += $close ? ( $depth[ $name ] > 0 ? -1 : 0 ) : 1;
				}
				if ( ! $close && ! $self && false !== stripos( $t[3], 'no-autolink' ) ) {
					$stack[] = $name;
					++$no;
				} elseif ( $close && $no && $stack && end( $stack ) === $name ) {
					array_pop( $stack );
					--$no;
				}
			}
			continue;
		}
		if ( $done >= $max || $no > 0 || array_sum( $depth ) > 0 || '' === trim( $part ) ) {
			continue;
		}
		// Gắn lần lượt cụm xuất hiện sớm nhất; phần sau link vừa chèn mới được xét tiếp (không lồng link).
		$offset = 0;
		while ( $done < $max && $pats ) {
			$best = null;
			foreach ( $pats as $k => $re ) {
				if ( preg_match( '/(?<![\p{L}\p{N}])' . $re . '(?![\p{L}\p{N}])/iu', $part, $m, PREG_OFFSET_CAPTURE, $offset ) && ( null === $best || $m[0][1] < $best[1] ) ) {
					$best = array( $k, $m[0][1], $m[0][0] );
				}
			}
			if ( null === $best ) {
				break;
			}
			$a      = '<a href="' . esc_url( $targets[ $best[0] ]['url'] ) . '" class="cvc-kw" data-cvc-go="kw-auto">' . $best[2] . '</a>';
			$part   = substr( $part, 0, $best[1] ) . $a . substr( $part, $best[1] + strlen( $best[2] ) );
			$offset = $best[1] + strlen( $a );
			unset( $pats[ $best[0] ] );
			++$done;
		}
		$parts[ $i ] = $part;
	}

	return implode( '', $parts );
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( is_admin() || is_feed() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		return cvc_kw_autolink( (string) $content, 2 );
	},
	25 // trước autolink văn bản pháp luật (30) và khối cuối bài (30)
);

/** Hộp "Chủ đề chính" cuối bài: cặp tuyển dụng + ôn thi đúng loại bài nhắc tới, thêm ngành nếu rõ. */
function cvc_kw_post_box( int $post_id ): string {
	$text = mb_strtolower( get_the_title( $post_id ) . ' ' . wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );
	$cc   = substr_count( $text, 'công chức' );
	$vc   = substr_count( $text, 'viên chức' );
	$keys = array();
	if ( $cc > 0 ) {
		array_push( $keys, 'tuyen-cong-chuc', 'on-cong-chuc' );
	}
	if ( $vc > 0 ) {
		array_push( $keys, 'tuyen-vien-chuc', 'on-vien-chuc' );
	}
	if ( ! $keys ) {
		$keys = array( 'tuyen-cong-chuc', 'tuyen-vien-chuc', 'on-cong-chuc', 'on-vien-chuc' );
	}
	if ( $vc >= $cc && $vc > 0 ) { // viên chức nhiều hơn -> đưa lên trước
		$keys = array_values( array_unique( array_merge( array( 'tuyen-vien-chuc', 'on-vien-chuc' ), $keys ) ) );
	}
	if ( preg_match( '/giáo viên|nhà giáo|mầm non|tiểu học|thcs|thpt/u', $text ) ) {
		array_push( $keys, 'tuyen-giao-vien', 'on-giao-vien' );
	}
	if ( substr_count( $text, 'hải quan' ) >= 2 ) { // 10/12/2026: bài nói về ngành (nhắc ≥ 2 lần)
		array_unshift( $keys, 'tuyen-hai-quan' );
	}
	if ( preg_match_all( '/công chức thuế|cục thuế|chi cục thuế|cơ quan thuế/u', $text ) >= 2 ) {
		array_unshift( $keys, 'tuyen-thue' );
	}
	if ( preg_match( '/bác sĩ|điều dưỡng|hộ sinh|y tế|bệnh viện/u', $text ) ) {
		array_push( $keys, 'tuyen-y-te', 'on-y-te' );
	}
	$keys = array_slice( array_values( array_unique( $keys ) ), 0, 6 );
	$t    = cvc_kw_targets();
	$h    = '<nav class="cvc-kwbox no-autolink" aria-label="Chủ đề chính"><p class="cvc-kwbox-h">Chủ đề chính</p><ul>';
	foreach ( $keys as $k ) {
		$h .= '<li><a href="' . esc_url( $t[ $k ]['url'] ) . '" data-cvc-go="kw-box">' . esc_html( $t[ $k ]['label'] ) . '</a></li>';
	}

	return $h . '</ul></nav>';
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( is_admin() || is_feed() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		static $css = false;
		$style = '';
		if ( ! $css ) {
			$css   = true;
			$style = '<style id="cvc-kw-css">.cvc-kwbox{margin:28px 0 8px;padding:14px 16px;border:1px solid #dbe4ed;border-radius:12px;background:#f7fafc}.cvc-kwbox-h{margin:0 0 8px!important;font-weight:700;color:#0a1d33}.cvc-kwbox ul{display:flex;flex-wrap:wrap;gap:8px;margin:0!important;padding:0!important;list-style:none}.cvc-kwbox li{margin:0!important;padding:0!important}.cvc-kwbox li:before{display:none!important}.cvc-kwbox a{display:inline-block;padding:6px 12px;border-radius:999px;background:#fff;border:1px solid #c9d6e3;color:#204f7c;text-decoration:none;font-size:15px}.cvc-kwbox a:hover{border-color:#c9a052;color:#0a1d33}a.cvc-kw{text-decoration:underline;text-underline-offset:3px}</style>';
		}

		return $content . $style . cvc_kw_post_box( (int) get_the_ID() );
	},
	29 // trước khối "cuối bài" (30) để hộp chủ đề nằm ngay sau nội dung
);

/* ------------------------------ /tuyen-dung/?loai=… -> trang chủ đề ------------------------------ */

/**
 * /tuyen-dung/ có đúng 1 bộ lọc loại (?loai=civil|public|contract|armed) hoặc ngành (?nhom=education|health),
 * có thể kèm ?tinh= -> 301 về trang chủ đề / trang tỉnh tương ứng (gộp tín hiệu, hết tự tranh từ khóa).
 * Tham số theo dõi (utm_*, gclid, fbclid) bỏ qua.
 */
add_action( 'template_redirect', 'cvc_kw_filter_redirect', 2 );
function cvc_kw_filter_redirect(): void {
	if ( 'recruitments' !== get_query_var( 'cvc_page' ) || '' !== (string) get_query_var( 'cvc_rec_preset' ) || is_admin() ) {
		return;
	}
	$q = array();
	wp_parse_str( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY ), $q ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( array_keys( $q ) as $k ) {
		if ( preg_match( '/^(utm_|gclid|fbclid|_ga)/', (string) $k ) || '' === (string) $q[ $k ] ) {
			unset( $q[ $k ] );
		}
	}
	// 10/12/2026: chỉ lọc tỉnh -> trang sạch /tuyen-dung/{tinh}/ (mọi loại tin của tỉnh).
	if ( array( 'tinh' ) === array_keys( $q ) && '' === (string) get_query_var( 'cvc_rec_all_tinh' ) && function_exists( 'cvc_rec_all_short' ) && '' !== cvc_rec_all_short( absint( $q['tinh'] ) ) ) {
		wp_safe_redirect( cvc_rec_all_url( absint( $q['tinh'] ), max( 1, absint( get_query_var( 'cvc_paged' ) ) ) ), 301, 'Cong Vien Chuc' );
		exit;
	}
	$extra = array_diff( array_keys( $q ), array( 'loai', 'nhom', 'tinh' ) );
	if ( $extra || ( isset( $q['loai'] ) && isset( $q['nhom'] ) ) ) {
		return;
	}
	$map = array(
		'loai' => array( 'civil' => 'cong-chuc', 'civil_servant' => 'cong-chuc', 'public' => 'vien-chuc', 'public_employee' => 'vien-chuc', 'contract' => 'hop-dong', 'armed' => 'cong-an-quan-doi', 'armed_forces' => 'cong-an-quan-doi' ),
		'nhom' => array( 'education' => 'giao-vien', 'health' => 'y-te' ),
	);
	$key = null;
	foreach ( array( 'loai', 'nhom' ) as $p ) {
		if ( isset( $q[ $p ] ) ) {
			$v   = sanitize_key( (string) $q[ $p ] );
			$key = $map[ $p ][ $v ] ?? null;
			if ( null === $key ) {
				return; // nhiều loại (civil,public) hoặc giá trị lạ -> giữ nguyên, noindex ở template
			}
		}
	}
	if ( null === $key || ! isset( cvc_rec_presets()[ $key ] ) ) {
		return;
	}
	$paged = max( 1, absint( get_query_var( 'cvc_paged' ) ) );
	$tinh  = absint( $q['tinh'] ?? 0 );
	$to    = cvc_rec_preset_url( $key, $paged );
	if ( $tinh ) {
		$pr = cvc_rec_presets()[ $key ];
		$g  = ! empty( $pr['geo'] ) ? cvc_rec_geo_by_id( $key, $tinh ) : null;
		$to = $g ? cvc_rec_geo_url( $key, (string) $g['short'], $paged ) : cvc_rec_preset_url( $key, $paged, array( 'tinh' => $tinh ) );
	}
	wp_safe_redirect( $to, 301, 'Cong Vien Chuc' );
	exit;
}

/** /tuyen-dung/ có bộ lọc khác ngoài tỉnh (nhiều loại, trạng thái, sắp xếp, phương thức…) -> noindex, canonical /tuyen-dung/. */
function cvc_kw_listing_index_rule( array $f, string $canonical = '' ): void {
	$q = array();
	wp_parse_str( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY ), $q ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( array_keys( $q ) as $k ) {
		if ( preg_match( '/^(utm_|gclid|fbclid|_ga)/', (string) $k ) || '' === (string) $q[ $k ] ) {
			unset( $q[ $k ] );
		}
	}
	if ( array_diff( array_keys( $q ), array( 'tinh' ) ) ) {
		cvc_seo_set_noindex();
		cvc_seo_set_canonical( '' !== $canonical ? $canonical : cvc_ci_url() );
	}
}

/* ------------------------------ Trang chủ đề: giới thiệu + câu hỏi thường gặp ------------------------------ */

/**
 * @param string $key   tuyen-cong-chuc | tuyen-vien-chuc | on-cong-chuc | on-vien-chuc
 * @param array  $facts open_recruitments, open_positions, provinces[{name,open_count,url}], rp_exams, exams
 */
function cvc_kw_hub_section( string $key, array $facts ): void {
	$civil = in_array( $key, array( 'tuyen-cong-chuc', 'on-cong-chuc' ), true );
	$noun  = $civil ? 'công chức' : 'viên chức';
	$t     = cvc_kw_targets();
	$pair  = $civil ? array( 'tuyen-cong-chuc', 'on-cong-chuc' ) : array( 'tuyen-vien-chuc', 'on-vien-chuc' );
	$other = $civil ? array( 'tuyen-vien-chuc', 'on-vien-chuc' ) : array( 'tuyen-cong-chuc', 'on-cong-chuc' );
	$nd    = $civil
		? array( 'num' => 'Nghị định 170/2025/NĐ-CP', 'slug' => '1702025nd-cp-2025', 'art' => 'Điều 9', 'xt' => 'Điều 11' )
		: array( 'num' => 'Nghị định 259/2026/NĐ-CP', 'slug' => 'nghi-dinh-so-2592026nd-cp-ngay-3062026-cua-chinh-phu', 'art' => 'Điều 11', 'xt' => 'Điều 13' );
	$nd_url = function_exists( 'cvc_legal_document_url' ) ? cvc_legal_document_url( $nd['slug'] ) : home_url( '/van-ban-phap-luat/' );
	$n      = static fn ( $v ): string => number_format_i18n( (int) $v );
	$open   = (int) ( $facts['open_recruitments'] ?? 0 );
	$pos    = (int) ( $facts['open_positions'] ?? 0 );
	$rp     = (int) ( $facts['rp_exams'] ?? 0 );
	$provs  = array_slice( array_values( array_filter( (array) ( $facts['provinces'] ?? array() ), static fn ( $p ) => is_array( $p ) && (int) ( $p['open_count'] ?? 0 ) > 0 ) ), 0, 5 );
	$is_on  = 0 === strpos( $key, 'on-' );
	$self   = $t[ $key ];
	$mate   = $t[ $is_on ? $pair[0] : $pair[1] ];

	$faq = array();
	if ( $civil ) {
		$faq[] = array( 'Thi tuyển công chức gồm mấy vòng?', 'Với vị trí ngạch chuyên viên, cán sự và tương đương: 2 vòng. Vòng 1 thi trắc nghiệm trên máy tính 60 câu trong 60 phút về năng lực chung (hệ thống chính trị, quản lý hành chính nhà nước, quyền và nghĩa vụ công chức, đạo đức công vụ, kiến thức xã hội). Trả lời đúng từ 50% số câu trở lên thì vào vòng 2 thi nghiệp vụ chuyên ngành (viết hoặc viết kết hợp phỏng vấn). Căn cứ: ' . $nd['art'] . ' ' . $nd['num'] . '.' );
		$faq[] = array( 'Xét tuyển công chức khác thi tuyển thế nào?', 'Xét tuyển chỉ áp dụng cho một số nhóm (cam kết tình nguyện làm việc từ đủ 5 năm ở vùng đặc biệt khó khăn, cử tuyển, sinh viên tốt nghiệp xuất sắc, nhà khoa học trẻ tài năng). Vòng 1 kiểm tra điều kiện trên Phiếu đăng ký; vòng 2 vấn đáp 30 phút, thang điểm 100. Căn cứ: Điều 5, ' . $nd['xt'] . ' ' . $nd['num'] . '.' );
	} else {
		$faq[] = array( 'Thi tuyển viên chức gồm mấy vòng?', '2 vòng. Vòng 1 thi trắc nghiệm trên máy tính: 60 câu trong 60 phút về pháp luật viên chức, chủ trương, đường lối của Đảng, chính sách, pháp luật về ngành, lĩnh vực tuyển dụng; ngoại ngữ (nếu thông báo yêu cầu) tối đa 60 phút. Đúng từ 50% số câu mỗi phần thì vào vòng 2 thi nghiệp vụ chuyên ngành (thực hành, hoặc viết kết hợp phỏng vấn). Căn cứ: ' . $nd['art'] . ' ' . $nd['num'] . '.' );
		$faq[] = array( 'Xét tuyển viên chức có thi trắc nghiệm không?', 'Không. Xét tuyển gồm vòng 1 kiểm tra điều kiện trên Phiếu đăng ký dự tuyển và vòng 2 vấn đáp (30 phút) hoặc thực hành, thang điểm 100; không sát hạch ngoại ngữ trừ khi đơn vị tuyển dụng quyết định. Căn cứ: ' . $nd['xt'] . ' ' . $nd['num'] . '.' );
	}
	$faq[] = array( 'Ôn thi ' . $noun . ' trên Công Viên Chức thế nào?', 'Nhiều tin tuyển dụng ' . $noun . ' đang nhận hồ sơ có đề trắc nghiệm riêng, dựng từ văn bản pháp luật mà thông báo và vị trí yêu cầu; ngoài ra có đề kiến thức chung và chuyên ngành. Bạn làm đề luyện tập (xem đáp án, giải thích và căn cứ Điều – khoản ngay sau mỗi câu) hoặc thi thử tính giờ như phòng thi. Đây là đề luyện tập mô phỏng, không phải đề thi chính thức.' );
	$faq[] = array( 'Thông báo tuyển dụng ' . $noun . ' lấy từ đâu?', 'Phần lớn từ cổng thông tin của cơ quan, đơn vị tuyển dụng (tên miền nhà nước .gov.vn, .edu.vn…) và có link về thông báo gốc; tin chưa có nguồn chính thức được gắn nhãn "Nguồn sưu tầm". Luôn đối chiếu hạn nộp, chỉ tiêu, hồ sơ với thông báo gốc trước khi nộp.' );

	$jsonld = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array() );
	foreach ( $faq as $f ) {
		$jsonld['mainEntity'][] = array( '@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f[1] ) );
	}
	?>
	<section class="cvc-kwhub" aria-labelledby="cvc-kwhub-h">
		<h2 id="cvc-kwhub-h"><?php echo esc_html( $is_on ? 'Ôn thi, luyện thi ' . $noun . ' 2026' : 'Tuyển dụng ' . $noun . ' 2026: tổng quan' ); ?></h2>
		<?php if ( $is_on ) : ?>
			<p>Ôn thi <?php echo esc_html( $noun ); ?> hiệu quả nhất là luyện đúng phạm vi đề của kỳ thi bạn sắp dự. Vòng 1 thi tuyển <?php echo esc_html( $noun ); ?> là bài trắc nghiệm trên máy tính 60 câu trong 60 phút (<a href="<?php echo esc_url( $nd_url ); ?>"><?php echo esc_html( $nd['art'] . ' ' . $nd['num'] ); ?></a>), nên luyện thi <?php echo esc_html( $noun ); ?> theo đúng cấu trúc này giúp quen tốc độ và dạng câu hỏi.</p>
			<p><?php if ( $rp > 0 ) : ?>Hiện có <b><?php echo esc_html( $n( $rp ) ); ?> tin tuyển dụng <?php echo esc_html( $noun ); ?></b> có đề luyện thi riêng, dựng theo văn bản mà từng thông báo và vị trí yêu cầu. <?php endif; ?>Xem các thông báo đang nhận hồ sơ ở mục <a href="<?php echo esc_url( $mate['url'] ); ?>" data-cvc-go="kw-hub"><?php echo esc_html( mb_strtolower( $mate['label'] ) ); ?></a>, chọn tin phù hợp rồi luyện đề của tin đó.</p>
		<?php else : ?>
			<p><?php if ( $open > 0 ) : ?>Hiện có <b><?php echo esc_html( $n( $open ) ); ?> thông báo tuyển dụng <?php echo esc_html( $noun ); ?></b> đang nhận hồ sơ<?php echo $pos > 0 ? ' với ' . esc_html( $n( $pos ) ) . ' vị trí' : ''; ?>, cập nhật từ nguồn chính thức. <?php endif; ?>Mỗi tin ghi hạn nộp, chỉ tiêu, điều kiện, hồ sơ; nhiều tin có đề trắc nghiệm riêng để <a href="<?php echo esc_url( $mate['url'] ); ?>" data-cvc-go="kw-hub"><?php echo esc_html( mb_strtolower( $mate['label'] ) ); ?></a> ngay sau khi nộp hồ sơ.</p>
			<?php if ( $provs ) : ?>
				<p>Tỉnh, thành đang có nhiều tin:
					<?php foreach ( $provs as $i => $p ) : ?><?php echo $i ? ', ' : ''; ?><?php if ( ! empty( $p['url'] ) ) : ?><a href="<?php echo esc_url( (string) $p['url'] ); ?>"><?php echo esc_html( 'tuyển dụng ' . $noun . ' ' . str_replace( 'Hồ Chí Minh', 'TPHCM', (string) preg_replace( '/^(Tỉnh|Thành phố)\s+/u', '', (string) $p['name'] ) ) ); ?></a><?php else : ?><?php echo esc_html( (string) $p['name'] ); ?><?php endif; ?> (<?php echo (int) $p['open_count']; ?>)<?php endforeach; ?>.
				</p>
			<?php endif; ?>
			<p>Quy trình tuyển dụng <?php echo esc_html( $noun ); ?> theo <a href="<?php echo esc_url( $nd_url ); ?>"><?php echo esc_html( $nd['num'] ); ?></a>: thi tuyển 2 vòng (vòng 1 trắc nghiệm 60 câu / 60 phút) hoặc xét tuyển với một số đối tượng.</p>
		<?php endif; ?>
		<p class="cvc-kwhub-also">Xem thêm: <a href="<?php echo esc_url( $t[ $other[0] ]['url'] ); ?>"><?php echo esc_html( $t[ $other[0] ]['label'] ); ?></a> · <a href="<?php echo esc_url( $t[ $other[1] ]['url'] ); ?>"><?php echo esc_html( $t[ $other[1] ]['label'] ); ?></a> · <a href="<?php echo esc_url( home_url( '/thi-thu-trac-nghiem/' ) ); ?>">Thi thử trắc nghiệm</a></p>
		<h3>Câu hỏi thường gặp</h3>
		<div class="cvc-kwhub-faq">
			<?php foreach ( $faq as $f ) : ?>
				<details><summary><?php echo esc_html( $f[0] ); ?></summary><p><?php echo esc_html( $f[1] ); ?></p></details>
			<?php endforeach; ?>
		</div>
		<script type="application/ld+json"><?php echo wp_json_encode( $jsonld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	</section>
	<style>
	.cvc-kwhub{max-width:1180px;margin:32px auto 8px;padding:22px 24px;border:1px solid #dbe4ed;border-radius:16px;background:#fff;color:#14263b;font-size:16px;line-height:1.65;box-sizing:border-box}
	.cvc-kwhub h2{font-size:22px;margin:0 0 10px;color:#0a1d33}.cvc-kwhub h3{font-size:18px;margin:18px 0 8px;color:#0a1d33}
	.cvc-kwhub p{margin:0 0 10px}.cvc-kwhub a{color:#204f7c;text-decoration:underline;text-underline-offset:3px}
	.cvc-kwhub-also{font-size:15px;color:#4a5a6b}
	.cvc-kwhub details{border-top:1px solid #e6edf3;padding:10px 0}.cvc-kwhub summary{cursor:pointer;font-weight:700;color:#0a1d33}
	.cvc-kwhub details p{margin:8px 0 0;color:#324559}
	@media (max-width:720px){.cvc-kwhub{margin:24px 16px 8px;padding:16px}}
	</style>
	<?php
}
