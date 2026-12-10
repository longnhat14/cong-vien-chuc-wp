<?php
/**
 * Danh mục Ôn thi - exams (18/10/2026, thiết kế exam-catalog-v1). Dữ liệu thật từ /api/catalog/exams.
 * URL: /thi-trac-nghiem/ và /thi-trac-nghiem/page/{n}/ (lọc bằng tham số GET; phần hiển thị nằm ở inc/catalog.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_cat_page = max( 1, absint( get_query_var( 'cvc_paged' ) ) );
$cvc_cat_mode = (string) get_query_var( 'cvc_exam_mode' );
$cvc_cat_mode = in_array( $cvc_cat_mode, array( 'on-tap', 'thi-that' ), true ) ? $cvc_cat_mode : '';
$cvc_cat_f    = cvc_cat_filters( 'exams', $_GET ); // phpcs:ignore WordPress.Security.NonceVerification

// 28/10/2026: /thi-trac-nghiem/?che-do=on-tap|thi-that -> trang riêng /luyen-thi-trac-nghiem/, /thi-thu-trac-nghiem/ (301, giữ bộ lọc).
if ( '' === $cvc_cat_mode && '' !== (string) ( $cvc_cat_f['che-do'] ?? '' ) ) {
	wp_safe_redirect( cvc_cat_url( 'exams', $cvc_cat_f, $cvc_cat_page ), 301 );
	exit;
}

$cvc_cat_track = (string) ( $cvc_cat_f['tuyen'] ?? '' );
$cvc_track_cfg = '' !== $cvc_cat_track ? ( cvc_cat_tracks()[ $cvc_cat_track ] ?? null ) : null;
$cvc_trk_mode  = $cvc_track_cfg && function_exists( 'cvc_track_modes' ) ? ( cvc_track_modes()[ $cvc_cat_track ] ?? null ) : null;

// 10/12/2026: /on-thi-trac-nghiem-{vien,cong}-chuc/ = ôn theo câu hỏi (inc/track-pages.php). Có tham số -> noindex.
if ( $cvc_trk_mode && 'questions' === (string) get_query_var( 'cvc_exam_view' ) ) {
	$cvc_noun = $cvc_trk_mode['noun'];
	cvc_seo_set_title( 'Ôn thi trắc nghiệm ' . $cvc_noun . ' 2026: câu hỏi có đáp án, căn cứ' );
	cvc_seo_set_description( 'Ôn thi trắc nghiệm ' . $cvc_noun . ' theo từng câu hỏi theo văn bản, môn, chủ đề: có đáp án, giải thích, căn cứ Điều – khoản và câu hay sai nhất.' );
	cvc_seo_set_canonical( (string) cvc_track_questions_url( $cvc_cat_track ) );
	if ( ! empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		cvc_seo_set_noindex();
	}
	get_header();
	cvc_track_render_questions( $cvc_cat_track );
	if ( function_exists( 'cvc_side_feed' ) ) { cvc_side_feed( array( 'slot' => 'des', 'text' => 'ôn thi trắc nghiệm ' . $cvc_noun, 'blocks' => array( 'fame', 'rec', 'blog' ) ), 'band' ); }
	get_footer();
	return;
}

// 10/12/2026: /on-thi-{vien,cong}-chuc/ = trang tổng quan. Phân trang / lọc cũ -> 301 sang trang luyện thi (giữ tham số).
if ( $cvc_trk_mode && 'overview' === (string) get_query_var( 'cvc_exam_view' ) ) {
	$cvc_q = array();
	wp_parse_str( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY ), $cvc_q ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$cvc_q = array_filter( $cvc_q, static fn ( $v, $k ) => '' !== $v && ! preg_match( '/^(utm_|gclid|fbclid|_ga)/', (string) $k ), ARRAY_FILTER_USE_BOTH );
	unset( $cvc_q['tinh'], $cvc_q['tin-trang'] ); // lọc khối "đề riêng theo tin" vẫn ở trang tổng quan
	if ( $cvc_cat_page > 1 || $cvc_q ) {
		wp_safe_redirect( add_query_arg( $cvc_q, (string) cvc_cat_track_list_url( $cvc_cat_track, 'on-tap', $cvc_cat_page ) ), 301, 'Cong Vien Chuc' );
		exit;
	}
	cvc_seo_set_title( $cvc_track_cfg['title'] );
	cvc_seo_set_description( $cvc_track_cfg['desc'] );
	cvc_seo_set_canonical( cvc_cat_track_url( $cvc_cat_track ) );
	if ( ! empty( $_GET['tinh'] ) || ! empty( $_GET['tin-trang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		cvc_seo_set_noindex();
	}
	get_header();
	cvc_track_render_overview( $cvc_cat_track );
	if ( function_exists( 'cvc_side_feed' ) ) { cvc_side_feed( array( 'slot' => 'des', 'text' => 'ôn thi ' . $cvc_trk_mode['noun'], 'blocks' => array( 'fame', 'rec', 'blog' ) ), 'band' ); }
	get_footer();
	return;
}

if ( $cvc_trk_mode && isset( $cvc_trk_mode[ $cvc_cat_mode ] ) ) {
	cvc_seo_set_title( $cvc_trk_mode[ $cvc_cat_mode ]['title'] );
	cvc_seo_set_description( $cvc_trk_mode[ $cvc_cat_mode ]['desc'] );
} elseif ( $cvc_track_cfg ) {
	cvc_seo_set_title( $cvc_track_cfg['title'] );
	cvc_seo_set_description( $cvc_track_cfg['desc'] );
} elseif ( 'on-tap' === $cvc_cat_mode ) {
	cvc_seo_set_title( 'Luyện thi trắc nghiệm công chức, viên chức theo tin tuyển dụng' );
	cvc_seo_set_description( 'Luyện thi trắc nghiệm công chức, viên chức: đề riêng theo từng tin tuyển dụng đang nhận hồ sơ và vị trí dự tuyển, xem đáp án, giải thích và căn cứ pháp luật ngay sau mỗi câu.' );
} elseif ( 'thi-that' === $cvc_cat_mode ) {
	cvc_seo_set_title( 'Thi thử trắc nghiệm công chức, viên chức như thi thật' );
	cvc_seo_set_description( 'Thi thử trắc nghiệm công chức, viên chức tính giờ như phòng thi: đề riêng theo tin tuyển dụng và vị trí, chấm điểm khi nộp bài, xem giải thích và xếp hạng.' );
} else {
	cvc_seo_set_title( 'Đề thi thử trắc nghiệm công chức, viên chức miễn phí' );
	cvc_seo_set_description( 'Làm đề thi thử trắc nghiệm công chức, viên chức miễn phí: lọc theo nhóm kiến thức, thời lượng; chấm điểm ngay khi nộp, xem giải thích và căn cứ pháp lý từng câu.' );
}
cvc_seo_set_listing_pagination_state( $cvc_cat_page, $cvc_trk_mode && isset( $cvc_trk_mode[ $cvc_cat_mode ] ) ? static fn ( int $p ): string => (string) cvc_cat_track_list_url( $cvc_cat_track, $cvc_cat_mode, $p ) : ( $cvc_track_cfg ? static fn ( int $p ): string => cvc_cat_track_url( $cvc_cat_track, $p ) : ( '' !== $cvc_cat_mode ? static fn ( int $p ): string => cvc_exams_mode_url( $cvc_cat_mode, $p ) : 'cvc_exams_url' ) ) );
if ( cvc_cat_filter_count( $cvc_cat_f ) > 0 || ! empty( $_GET['tinh'] ) || ! empty( $_GET['tin-trang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	cvc_seo_set_noindex();
}

get_header();
cvc_cat_render_page( 'exams' );
if ( function_exists( 'cvc_side_feed' ) ) { cvc_side_feed( array( 'slot' => 'des', 'text' => 'thi trắc nghiệm công chức viên chức', 'blocks' => array( 'fame', 'rec', 'blog' ) ), 'band' ); } // 12/11/2026
get_footer();
