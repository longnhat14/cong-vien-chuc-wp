<?php
/**
 * Chạy bằng `wp eval-file` trong thư mục WordPress (nút "Chạy lệnh WordPress").
 * Bài MỚI theo câu hỏi Facebook (19/12/2026). Anh Nhật duyệt nội dung trước khi chạy lệnh ghi.
 *   CVC_MODE=xem   chỉ đọc: kiểm slug mới chưa có, xem bài tham chiếu (chuyên mục, tác giả, meta Rank Math).
 *   CVC_MODE=dang  ghi: tạo ĐÚNG 1 post mới (CVC_KEY), lấy chuyên mục + tác giả của bài tham chiếu.
 *   CVC_MODE=sua   ghi: chỉ thay NỘI DUNG của 1 bài đang HẸN GIỜ (future) do lệnh này tạo (meta cvc_bai_moi khớp).
 *                  Không đụng bài đã đăng hay bài khác.
 *                  JSON có hen_gio_gmt (Y-m-d H:i:s, UTC) thì tạo bài HẸN GIỜ (future) thay vì đăng ngay.
 *                  Không sửa bài nào đang có. Slug đã tồn tại (mọi trạng thái) thì dừng, không ghi gì.
 */
$mode = (string) getenv( 'CVC_MODE' );
$key  = (string) getenv( 'CVC_KEY' );
$dir  = rtrim( (string) getenv( 'CVC_DIR' ), '/' );
if ( ! in_array( $mode, array( 'xem', 'dang', 'sua' ), true ) || ! is_dir( $dir ) ) {
	WP_CLI::error( 'Thiếu tham số.' );
}

function cvc_bm_meta( string $dir, string $k ): array {
	$m = json_decode( (string) file_get_contents( "$dir/$k.json" ), true );
	if ( ! is_array( $m ) || empty( $m['slug'] ) || ! is_file( "$dir/$k.html" ) ) {
		WP_CLI::error( "Thiếu nội dung bài $k." );
	}
	$m['html'] = (string) file_get_contents( "$dir/$k.html" );
	return $m;
}
function cvc_bm_find( string $slug ): array {
	// Đọc thẳng bảng posts: WP_Query ẩn bài hẹn giờ (future) khi chạy WP-CLI không có người dùng,
	// nên get_posts() không thấy bài đã hẹn giờ và có thể tạo bài trùng.
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type, post_status, post_date FROM {$wpdb->posts} WHERE post_name = %s AND post_status NOT IN ('auto-draft','inherit') LIMIT 5", $slug ) );
}
function cvc_bm_ref( string $slug ) {
	$r = get_posts( array( 'name' => $slug, 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 2, 'suppress_filters' => true ) );
	return 1 === count( $r ) ? $r[0] : null;
}

$keys = 'xem' === $mode ? array_map( static fn( $f ) => basename( $f, '.json' ), glob( "$dir/*.json" ) ) : array( $key );
sort( $keys );

if ( 'xem' === $mode ) {
	echo 'Múi giờ site: ' . wp_timezone_string() . ' · permalink: ' . get_option( 'permalink_structure' ) . "\n";
	echo 'DISABLE_WP_CRON: ' . ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'bật (cần cron hệ thống)' : 'tắt (WP-Cron chạy theo lượt truy cập)' ) . "\n";
	$late = get_posts( array( 'post_status' => 'future', 'post_type' => 'any', 'numberposts' => 50, 'suppress_filters' => true ) );
	$late = array_filter( $late, static fn( $p ) => strtotime( $p->post_date_gmt . ' UTC' ) < time() - 900 );
	echo 'Bài hẹn giờ đã quá giờ mà chưa đăng (lỡ lịch): ' . count( $late ) . "\n";
}
foreach ( $keys as $k ) {
	$m   = cvc_bm_meta( $dir, $k );
	$ex  = cvc_bm_find( $m['slug'] );
	$ref = cvc_bm_ref( (string) $m['ref_slug'] );
	echo "== Bài $k: /bai-viet/{$m['slug']}/ ==\n";
	echo 'Tiêu đề: ' . $m['title'] . "\n";
	echo 'Nội dung: ' . mb_strlen( wp_strip_all_tags( $m['html'] ) ) . " ký tự chữ\n";
	echo 'Slug đã có trong WordPress: ' . ( $ex ? count( $ex ) . ' (' . implode( ', ', array_map( static fn( $p ) => '#' . $p->ID . ' ' . $p->post_type . '/' . $p->post_status . ( 'future' === $p->post_status ? ' đăng lúc ' . $p->post_date : '' ), $ex ) ) . ')' : 'không' ) . "\n";
	if ( ! $ref ) {
		WP_CLI::error( "Không thấy đúng 1 bài tham chiếu đã đăng: {$m['ref_slug']}. Không ghi gì." );
	}
	$cats = wp_get_post_categories( $ref->ID );
	echo "Bài tham chiếu {$m['ref_slug']}: #{$ref->ID}, chuyên mục " . implode( ', ', array_map( static fn( $c ) => get_cat_name( $c ) . " ($c)", $cats ) ) . ', tác giả #' . $ref->post_author . "\n";
	echo '  rank_math_title: ' . ( get_post_meta( $ref->ID, 'rank_math_title', true ) ?: '(trống)' ) . "\n";

	$hg = (string) ( $m['hen_gio_gmt'] ?? '' );
	if ( '' !== $hg ) {
		echo 'Hẹn giờ đăng: ' . $hg . ' UTC = ' . get_date_from_gmt( $hg, 'Y-m-d H:i' ) . ' giờ site (' . wp_timezone_string() . ")\n";
	}
	if ( 'xem' === $mode ) {
		continue;
	}
	if ( 'sua' === $mode ) {
		if ( 1 !== count( $ex ) || 'future' !== $ex[0]->post_status || get_post_meta( (int) $ex[0]->ID, 'cvc_bai_moi', true ) !== $m['marker'] ) {
			WP_CLI::error( 'Chỉ sửa được đúng 1 bài HẸN GIỜ do lệnh này tạo. Không ghi gì.' );
		}
		$sid = (int) $ex[0]->ID;
		$r   = wp_update_post( wp_slash( array( 'ID' => $sid, 'post_content' => $m['html'] ) ), true );
		if ( is_wp_error( $r ) ) {
			WP_CLI::error( 'Không sửa được: ' . $r->get_error_message() );
		}
		clean_post_cache( $sid );
		$p = get_post( $sid );
		if ( 'future' !== $p->post_status || wp_strip_all_tags( $p->post_content ) !== wp_strip_all_tags( $m['html'] ) ) {
			WP_CLI::error( "Bài #$sid sau khi sửa không như mong đợi: " . $p->post_status );
		}
		echo "ĐÃ SỬA NỘI DUNG bài hẹn giờ #$sid (vẫn future, đăng lúc {$p->post_date} giờ site)\n";
		continue;
	}
	if ( $ex ) {
		WP_CLI::error( 'Slug đã tồn tại. Không tạo bài trùng, không ghi gì.' );
	}
	$future = '' !== $hg;
	if ( $future && strtotime( $hg . ' UTC' ) < time() + 600 ) {
		WP_CLI::error( "Giờ hẹn $hg UTC đã qua hoặc quá gần. Không ghi gì." );
	}
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'     => 'post',
				'post_status'   => $future ? 'future' : 'publish',
				'post_date'     => $future ? get_date_from_gmt( $hg ) : '',
				'post_date_gmt' => $future ? $hg : '',
				'post_title'    => $m['title'],
				'post_name'     => $m['slug'],
				'post_content'  => $m['html'],
				'post_excerpt'  => $m['seo_desc'],
				'post_author'   => (int) $ref->post_author,
				'post_category' => $cats,
				'comment_status' => $ref->comment_status,
				'ping_status'   => 'closed',
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( 'Không tạo được bài: ' . $id->get_error_message() );
	}
	update_post_meta( $id, 'rank_math_description', $m['seo_desc'] );
	update_post_meta( $id, 'rank_math_focus_keyword', $m['focus_kw'] );
	update_post_meta( $id, 'cvc_bai_moi', $m['marker'] );
	clean_post_cache( $id );
	$p = get_post( $id );
	if ( ! $p || ( $future ? 'future' : 'publish' ) !== $p->post_status || $p->post_name !== $m['slug'] || ( $future && $p->post_date_gmt !== $hg ) ) {
		WP_CLI::error( "Bài #$id tạo ra nhưng trạng thái/slug không như mong đợi: " . ( $p ? $p->post_status . ' ' . $p->post_name : 'không đọc lại được' ) );
	}
	if ( $future ) {
		$next = wp_next_scheduled( 'publish_future_post', array( $id ) );
		echo "ĐÃ HẸN GIỜ bài #$id: trạng thái future, đăng lúc " . get_date_from_gmt( $p->post_date_gmt, 'd/m/Y H:i' ) . ' giờ site (' . $p->post_date_gmt . " UTC)\n";
		echo 'Lịch WP-Cron publish_future_post: ' . ( $next ? gmdate( 'Y-m-d H:i', $next ) . ' UTC' : 'KHÔNG THẤY' ) . "\n";
		echo 'Đường dẫn sau khi đăng: ' . home_url( user_trailingslashit( str_replace( '%postname%', $m['slug'], (string) get_option( 'permalink_structure' ) ) ) ) . "\n";
		echo "Hủy hẹn (nếu cần): đưa post #$id vào thùng rác trong wp-admin.\n";
		continue;
	}
	do_action( 'litespeed_purge_post', $id );
	do_action( 'litespeed_purge_url', get_permalink( $id ) );
	echo "ĐÃ ĐĂNG bài #$id: " . get_permalink( $id ) . "\n";
	echo 'Nội dung lưu: ' . mb_strlen( wp_strip_all_tags( $p->post_content ) ) . " ký tự chữ\n";
	echo "Gỡ bài (nếu cần): đưa post #$id vào thùng rác trong wp-admin.\n";
}
