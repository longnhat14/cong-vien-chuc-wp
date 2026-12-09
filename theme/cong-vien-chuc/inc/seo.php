<?php
/**
 * SEO helpers dùng chung cho các trang domain tự render qua template_include.
 * Các trang này không dùng WP Page/Post nên không có sẵn document title /
 * meta description mặc định - template phải tự khai báo trước khi gọi
 * get_header().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$GLOBALS['cvc_seo'] = array(
	'title'       => null,
	'description' => null,
	'canonical'   => null,
	'noindex'     => false,
	'prev_url'    => null,
	'next_url'    => null,
	'og'          => array(),
	'json_ld'     => array(),
);

function cvc_seo_set_title( string $title ): void {
	$GLOBALS['cvc_seo']['title'] = $title;
}

function cvc_seo_set_description( ?string $description ): void {
	$GLOBALS['cvc_seo']['description'] = $description ? cvc_seo_trim( $description ) : null;
}

function cvc_seo_set_canonical( string $url ): void {
	$GLOBALS['cvc_seo']['canonical'] = $url;
}

function cvc_seo_set_noindex( bool $noindex = true ): void {
	$GLOBALS['cvc_seo']['noindex'] = $noindex;
}

function cvc_seo_set_pagination_links( ?string $prev_url, ?string $next_url ): void {
	$GLOBALS['cvc_seo']['prev_url'] = $prev_url;
	$GLOBALS['cvc_seo']['next_url'] = $next_url;
}

/**
 * Override Open Graph riêng cho trang hiện tại. Không truyền key nào thì
 * dùng fallback từ title/description/canonical đã set (xem
 * cvc_seo_output_meta()) - phần lớn trang domain không cần gọi hàm này,
 * chỉ trang cần og:type khác 'website' hoặc og:image mới cần.
 *
 * @param array{title?: string, description?: string, url?: string, type?: string, image?: string} $og
 */
function cvc_seo_set_og( array $og ): void {
	$GLOBALS['cvc_seo']['og'] = array_merge( $GLOBALS['cvc_seo']['og'], $og );
}

/**
 * Thêm 1 khối JSON-LD vào trang hiện tại (có thể gọi nhiều lần - mỗi lần
 * xuất ra 1 <script> riêng). Không có cơ chế de-dup theo thiết kế - caller
 * tự đảm bảo không gọi trùng cùng 1 schema (xem cvc_seo_add_breadcrumb_jsonld
 * và cvc_build_recruitment_job_posting_jsonld() làm ví dụ, mỗi cái chỉ nên
 * được gọi đúng 1 lần cho 1 lần render trang).
 *
 * @param array<string, mixed> $schema
 */
function cvc_seo_add_json_ld( array $schema ): void {
	$GLOBALS['cvc_seo']['json_ld'][] = $schema;
}

/**
 * Chuẩn hóa SEO cho trang listing CHỈ có phân trang, không có filter/search
 * (Knowledge/Exam/Course/Legal Document/Topic) - trang 1 indexable +
 * canonical, trang >1 noindex để tránh hàng nghìn URL phân trang bị index
 * trùng lặp nội dung khi dữ liệu tăng (Phase 4A, Phần 12).
 *
 * Recruitment KHÔNG dùng hàm này - đã có logic riêng ở
 * template-recruitments.php vì còn phải xét thêm filter/search
 * (Phase 3.5), không chỉ mỗi số trang.
 *
 * @param callable(int): string $url_builder Nhận số trang, trả URL trang đó.
 */
function cvc_seo_set_listing_pagination_state( int $current_page, callable $url_builder ): void {
	if ( $current_page > 1 ) {
		cvc_seo_set_noindex();
		return;
	}

	cvc_seo_set_canonical( $url_builder( 1 ) );
}

/**
 * Rút gọn text thuần (không HTML) cho meta description, không bịa nội dung -
 * chỉ cắt bớt dữ liệu thật lấy từ API.
 */
function cvc_seo_trim( string $text, int $length = 160 ): string {
	$text = wp_strip_all_tags( $text );
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );

	if ( '' === $text ) {
		return '';
	}

	// 09/12/2026: trước đây khi mb_strlen <= $length vẫn rơi xuống nhánh strlen (đếm byte) -> mô tả tiếng Việt bị cắt ở ~110 ký tự.
	if ( function_exists( 'mb_strlen' ) ) {
		return mb_strlen( $text ) > $length ? rtrim( mb_substr( $text, 0, $length ) ) . '…' : $text;
	}

	if ( strlen( $text ) > $length ) {
		return rtrim( substr( $text, 0, $length ) ) . '…';
	}

	return $text;
}

add_filter( 'pre_get_document_title', 'cvc_seo_filter_title' );

/*
 * Rank Math (16/10/2026): plugin in thẻ <title>, description, canonical
 * riêng và ghi đè giá trị theme đã đặt (trang chủ hiện "congvienchuc.com -").
 * Trang nào đã gọi cvc_seo_set_*() thì dùng giá trị của theme.
 */
add_filter(
	'rank_math/frontend/title',
	static function ( $title ) {
		if ( empty( $GLOBALS['cvc_seo']['title'] ) ) {
			return $title;
		}
		// Trang chủ: tiêu đề đã có tên thương hiệu, không nối thêm tên site.
		return ( function_exists( 'cvc_is_home17' ) && cvc_is_home17() ) ? $GLOBALS['cvc_seo']['title'] : cvc_seo_filter_title( (string) $title );
	}
);
add_filter(
	'rank_math/frontend/description',
	static function ( $desc ) {
		return ! empty( $GLOBALS['cvc_seo']['description'] ) ? cvc_seo_trim( (string) $GLOBALS['cvc_seo']['description'] ) : $desc;
	}
);
add_filter(
	'rank_math/frontend/canonical',
	static function ( $url ) {
		return ! empty( $GLOBALS['cvc_seo']['canonical'] ) ? $GLOBALS['cvc_seo']['canonical'] : $url;
	}
);

// 18/10/2026: trang đã gọi cvc_seo_set_noindex() -> Rank Math cũng in noindex (trước đây in kèm "index, follow").
add_filter(
	'rank_math/frontend/robots',
	static function ( $robots ) {
		if ( empty( $GLOBALS['cvc_seo']['noindex'] ) || ! is_array( $robots ) ) {
			return $robots;
		}
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';

		return $robots;
	}
);

/*
 * 01/11/2026: hậu tố tiêu đề = thương hiệu "Công Viên Chức" (trước là tên site "Công chức - Viên chức",
 * làm tiêu đề dài và lặp từ khóa); tiêu đề đã có thương hiệu thì không nối thêm.
 */
const CVC_SEO_BRAND = 'Công Viên Chức';

function cvc_seo_filter_title( string $title ): string {
	if ( ! empty( $GLOBALS['cvc_seo']['title'] ) ) {
		$t = (string) $GLOBALS['cvc_seo']['title'];
		// 09/12/2026: tiêu đề tin đã dài (từ khóa + chỉ tiêu) -> bỏ hậu tố thương hiệu để Google không cắt phần từ khóa.
		if ( ! empty( $GLOBALS['cvc_seo']['no_brand'] ) ) {
			return $t;
		}

		return false !== mb_stripos( $t, CVC_SEO_BRAND ) ? $t : $t . ' | ' . CVC_SEO_BRAND;
	}

	return $title;
}

/**
 * URL hiện tại không kèm query string - canonical mặc định cho trang theme chưa tự đặt.
 */
function cvc_seo_current_url(): string {
	$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	return home_url( '' === $path ? '/' : $path );
}

/*
 * 01/11/2026 (SEO): trang theme tự quản SEO (đã gọi cvc_seo_set_title) -> gỡ phần đầu trang của Rank Math
 * (canonical + og:url về trang chủ, description trùng, robots, schema Person/CollectionPage sai loại).
 * Giữ thẻ <title> (Rank Math in qua rank_math/head) và mã xác minh webmaster.
 */
add_action( 'wp_head', 'cvc_seo_take_over_head', 0 );

function cvc_seo_take_over_head(): void {
	// Trang 404 (WP hoặc template tự đặt mã 404): không index, không canonical về trang chủ.
	if ( is_404() || 404 === http_response_code() ) {
		cvc_seo_set_noindex();
		$GLOBALS['cvc_seo']['canonical'] = null;
		$GLOBALS['cvc_seo']['og']['url'] = null;
		if ( empty( $GLOBALS['cvc_seo']['title'] ) ) {
			cvc_seo_set_title( 'Không tìm thấy trang' );
		}
	}
	if ( empty( $GLOBALS['cvc_seo']['title'] ) || empty( $GLOBALS['wp_filter']['rank_math/head'] ) ) {
		return;
	}
	$keep = array( '_wp_render_title_tag', 'webmaster_tools_authentication' );
	foreach ( $GLOBALS['wp_filter']['rank_math/head']->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $cb ) {
			$fn   = $cb['function'];
			$name = is_string( $fn ) ? $fn : ( is_array( $fn ) && is_string( $fn[1] ?? null ) ? $fn[1] : '' );
			if ( ! in_array( $name, $keep, true ) ) {
				remove_action( 'rank_math/head', $fn, $priority );
			}
		}
	}
}

add_action( 'wp_head', 'cvc_seo_output_meta', 1 );

function cvc_seo_output_meta(): void {
	$seo = $GLOBALS['cvc_seo'];

	if ( ! empty( $seo['description'] ) ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $seo['description'] ) );
	}

	// 01/11/2026: trang theme chưa đặt canonical -> URL hiện tại (không query); trang noindex thì không cần.
	if ( empty( $seo['canonical'] ) && empty( $seo['noindex'] ) && ! empty( $seo['title'] ) ) {
		$seo['canonical'] = cvc_seo_current_url();
	}

	if ( ! empty( $seo['canonical'] ) ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $seo['canonical'] ) );
	}

	if ( ! empty( $seo['prev_url'] ) ) {
		printf( '<link rel="prev" href="%s">' . "\n", esc_url( $seo['prev_url'] ) );
	}

	if ( ! empty( $seo['next_url'] ) ) {
		printf( '<link rel="next" href="%s">' . "\n", esc_url( $seo['next_url'] ) );
	}

	if ( ! empty( $seo['noindex'] ) ) {
		echo '<meta name="robots" content="noindex, follow">' . "\n";
	} elseif ( ! empty( $seo['title'] ) ) {
		// Thay robots của Rank Math (đã gỡ ở cvc_seo_take_over_head): cho phép ảnh lớn / đoạn trích đầy đủ.
		echo '<meta name="robots" content="index, follow, max-snippet:-1, max-video-preview:-1, max-image-preview:large">' . "\n";
	}

	/*
	 * Open Graph - fallback về title/description/canonical đã set cho
	 * trang, không cần domain nào gọi lại các field trùng lặp. Áp dụng
	 * cho MỌI trang domain hiện có (không riêng Recruitment) vì đều đi
	 * qua cùng cvc_seo_set_title()/cvc_seo_set_description() - đúng tinh
	 * thần "tái sử dụng mechanism hiện tại", không phá OG domain nào vì
	 * trước đó chưa domain nào có OG.
	 */
	$og_title       = $seo['og']['title'] ?? $seo['title'];
	$og_description = $seo['og']['description'] ?? $seo['description'];
	$og_url         = $seo['og']['url'] ?? $seo['canonical'];
	$og_type        = $seo['og']['type'] ?? 'website';
	// Ảnh chia sẻ mặc định: thẻ logo Công Viên Chức 1200x630 (khi trang không có ảnh riêng).
	$og_default     = empty( $seo['og']['image'] ) && function_exists( 'cvc_brand_url' );
	$og_image       = $seo['og']['image'] ?? ( $og_default ? cvc_brand_url( 'og-default.png' ) : null );

	if ( ! empty( $og_title ) ) {
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $og_title ) );
	}

	if ( ! empty( $og_description ) ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $og_description ) );
	}

	if ( ! empty( $og_url ) ) {
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $og_url ) );
	}

	printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $og_type ) );

	if ( ! empty( $og_image ) ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $og_image ) );
		if ( $og_default ) {
			echo '<meta property="og:image:width" content="1200">' . "\n" . '<meta property="og:image:height" content="630">' . "\n";
		}
	}

	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( CVC_SEO_BRAND ) );
	echo '<meta property="og:locale" content="vi_VN">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

	/*
	 * JSON-LD - mỗi phần tử là 1 schema độc lập, xuất thành 1 <script>
	 * riêng. wp_json_encode() escape đúng UTF-8/tiếng Việt; tự thay thế
	 * "</script" phòng trường hợp dữ liệu người dùng (title/summary...)
	 * chứa chuỗi này, tránh phá vỡ trang.
	 */
	foreach ( $seo['json_ld'] as $schema ) {
		if ( empty( $schema ) ) {
			continue;
		}

		$json = wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		if ( false === $json ) {
			continue;
		}

		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			str_replace( '</script', '<\/script', $json )
		);
	}
}

/**
 * Tổ chức xuất bản (dùng cho trang chủ và làm publisher/author của tài liệu). Không bịa sameAs:
 * chỉ thêm khi có trang mạng xã hội chính thức.
 *
 * @return array<string, mixed>
 */
function cvc_seo_organization(): array {
	return array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#organization' ),
		'name'  => CVC_SEO_BRAND,
		'url'   => home_url( '/' ),
		'logo'  => array(
			'@type'  => 'ImageObject',
			'url'    => function_exists( 'cvc_brand_url' ) ? cvc_brand_url( 'icon-512.png' ) : '',
			'width'  => 512,
			'height' => 512,
		),
	);
}

/*
 * 01/11/2026: trang chủ - WebSite (hộp tìm kiếm /tim-kiem/?q=) + Organization, thay schema Rank Math đã gỡ.
 * Chạy trước cvc_seo_output_meta (ưu tiên 1).
 */
add_action(
	'wp_head',
	static function () {
		if ( ! function_exists( 'cvc_is_home17' ) || ! cvc_is_home17() || empty( $GLOBALS['cvc_seo']['title'] ) ) {
			return;
		}
		cvc_seo_add_json_ld(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => array(
					cvc_seo_organization(),
					array(
						'@type'           => 'WebSite',
						'@id'             => home_url( '/#website' ),
						'name'            => CVC_SEO_BRAND,
						'url'             => home_url( '/' ),
						'inLanguage'      => 'vi',
						'publisher'       => array( '@id' => home_url( '/#organization' ) ),
						'potentialAction' => array(
							'@type'       => 'SearchAction',
							'target'      => home_url( '/tim-kiem/' ) . '?q={search_term_string}',
							'query-input' => 'required name=search_term_string',
						),
					),
				),
			)
		);
	},
	0
);
