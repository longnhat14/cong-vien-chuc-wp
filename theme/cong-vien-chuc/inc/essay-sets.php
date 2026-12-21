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
