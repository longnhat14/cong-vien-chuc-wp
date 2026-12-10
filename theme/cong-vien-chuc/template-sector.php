<?php
/** Trang ngành Hải quan / Thuế (10/12/2026) - inc/sector-pages.php. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_sk  = (string) get_query_var( 'cvc_sector' );
$cvc_scf = cvc_sector_pages()[ $cvc_sk ] ?? null;
if ( ! $cvc_scf ) {
	wp_safe_redirect( home_url( '/tuyen-dung/' ), 302 );
	exit;
}
wp_enqueue_style( 'cvc-catalog', get_theme_file_uri( '/assets/css/catalog.css' ), array(), (string) filemtime( get_theme_file_path( '/assets/css/catalog.css' ) ) );
cvc_seo_set_title( $cvc_scf['title'] );
cvc_seo_set_description( $cvc_scf['desc'] );
cvc_seo_set_canonical( cvc_sector_url( $cvc_sk ) );
if ( ! empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	cvc_seo_set_noindex();
}
get_header();
cvc_sector_render( $cvc_sk );
if ( function_exists( 'cvc_side_feed' ) ) {
	cvc_side_feed( array( 'slot' => 'des', 'text' => 'công chức ' . mb_strtolower( $cvc_scf['name'] ), 'blocks' => array( 'fame', 'rec', 'blog' ) ), 'band' );
}
get_footer();
