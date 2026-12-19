<?php
/**
 * Chạy bằng `wp eval-file` trong thư mục WordPress (nút "Chạy lệnh WordPress").
 * Bài MỚI theo câu hỏi Facebook (19/12/2026). Anh Nhật duyệt nội dung trước khi chạy lệnh ghi.
 *   CVC_MODE=xem   chỉ đọc: kiểm slug mới chưa có, xem bài tham chiếu (chuyên mục, tác giả, meta Rank Math).
 *   CVC_MODE=dang  ghi: tạo ĐÚNG 1 post mới (CVC_KEY), lấy chuyên mục + tác giả của bài tham chiếu.
 *                  Không sửa bài nào đang có. Slug đã tồn tại (mọi trạng thái) thì dừng, không ghi gì.
 */
$mode = (string) getenv( 'CVC_MODE' );
$key  = (string) getenv( 'CVC_KEY' );
$dir  = rtrim( (string) getenv( 'CVC_DIR' ), '/' );
if ( ! in_array( $mode, array( 'xem', 'dang' ), true ) || ! is_dir( $dir ) ) {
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
	return get_posts( array( 'name' => $slug, 'post_type' => 'any', 'post_status' => 'any', 'numberposts' => 5, 'suppress_filters' => true ) );
}
function cvc_bm_ref( string $slug ) {
	$r = get_posts( array( 'name' => $slug, 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 2, 'suppress_filters' => true ) );
	return 1 === count( $r ) ? $r[0] : null;
}

$keys = 'xem' === $mode ? array_map( static fn( $f ) => basename( $f, '.json' ), glob( "$dir/*.json" ) ) : array( $key );
sort( $keys );

foreach ( $keys as $k ) {
	$m   = cvc_bm_meta( $dir, $k );
	$ex  = cvc_bm_find( $m['slug'] );
	$ref = cvc_bm_ref( (string) $m['ref_slug'] );
	echo "== Bài $k: /bai-viet/{$m['slug']}/ ==\n";
	echo 'Tiêu đề: ' . $m['title'] . "\n";
	echo 'Nội dung: ' . mb_strlen( wp_strip_all_tags( $m['html'] ) ) . " ký tự chữ\n";
	echo 'Slug đã có trong WordPress: ' . ( $ex ? count( $ex ) . ' (' . implode( ', ', array_map( static fn( $p ) => '#' . $p->ID . ' ' . $p->post_type . '/' . $p->post_status, $ex ) ) . ')' : 'không' ) . "\n";
	if ( ! $ref ) {
		WP_CLI::error( "Không thấy đúng 1 bài tham chiếu đã đăng: {$m['ref_slug']}. Không ghi gì." );
	}
	$cats = wp_get_post_categories( $ref->ID );
	echo "Bài tham chiếu {$m['ref_slug']}: #{$ref->ID}, chuyên mục " . implode( ', ', array_map( static fn( $c ) => get_cat_name( $c ) . " ($c)", $cats ) ) . ', tác giả #' . $ref->post_author . "\n";
	echo '  rank_math_title: ' . ( get_post_meta( $ref->ID, 'rank_math_title', true ) ?: '(trống)' ) . "\n";

	if ( 'xem' === $mode ) {
		continue;
	}
	if ( $ex ) {
		WP_CLI::error( 'Slug đã tồn tại. Không tạo bài trùng, không ghi gì.' );
	}
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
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
	if ( ! $p || 'publish' !== $p->post_status || $p->post_name !== $m['slug'] ) {
		WP_CLI::error( "Bài #$id tạo ra nhưng trạng thái/slug không như mong đợi: " . ( $p ? $p->post_status . ' ' . $p->post_name : 'không đọc lại được' ) );
	}
	do_action( 'litespeed_purge_post', $id );
	do_action( 'litespeed_purge_url', get_permalink( $id ) );
	echo "ĐÃ ĐĂNG bài #$id: " . get_permalink( $id ) . "\n";
	echo 'Nội dung lưu: ' . mb_strlen( wp_strip_all_tags( $p->post_content ) ) . " ký tự chữ\n";
	echo "Gỡ bài (nếu cần): đưa post #$id vào thùng rác trong wp-admin.\n";
}
