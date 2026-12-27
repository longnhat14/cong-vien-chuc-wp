<?php
/**
 * Chạy bằng `wp eval-file` (nút "Chạy lệnh WordPress"). Một bài có ẢNH, lưu NHÁP để anh Nhật xem trước rồi mới đăng.
 * Nội dung: CVC_DIR = .github/run/noi-dung-kd (bai.json, bai.html, ảnh .webp). Chỗ đặt ảnh trong bài: {{IMG:n}}.
 *   CVC_MODE=xem   chỉ đọc: slug có chưa, bài tham chiếu, Rank Math, kiểm các liên kết nội bộ trả mã gì.
 *   CVC_MODE=nhap  ghi: tạo bài NHÁP (draft) + tải ảnh vào thư viện; nếu nháp do lệnh này tạo đã có thì chỉ thay nội dung,
 *                  dùng lại ảnh đã tải. Không đụng bài khác. Bài đã đăng thì dừng.
 *   CVC_MODE=dang  ghi: đăng bài nháp do lệnh này tạo (draft → publish). Chỉ chạy khi anh Nhật đồng ý đăng.
 */
$mode = (string) getenv( 'CVC_MODE' );
$dir  = rtrim( (string) getenv( 'CVC_DIR' ), '/' );
if ( ! in_array( $mode, array( 'xem', 'nhap', 'dang' ), true ) || ! is_file( "$dir/bai.json" ) || ! is_file( "$dir/bai.html" ) ) {
	WP_CLI::error( 'Thiếu tham số hoặc nội dung.' );
}
$m    = json_decode( (string) file_get_contents( "$dir/bai.json" ), true );
$html = (string) file_get_contents( "$dir/bai.html" );
if ( ! is_array( $m ) || empty( $m['slug'] ) || empty( $m['marker'] ) || false === strpos( $html, $m['marker'] ) ) {
	WP_CLI::error( 'bai.json / bai.html không hợp lệ.' );
}

global $wpdb;
$ex = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type, post_status FROM {$wpdb->posts} WHERE post_name = %s AND post_status NOT IN ('auto-draft','inherit') LIMIT 5", $m['slug'] ) );
// Nháp WordPress chưa có post_name cố định khi trùng; tìm thêm theo dấu cvc_bai_moi.
$mine = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_status, p.post_name FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'cvc_bai_moi' WHERE pm.meta_value = %s AND p.post_status NOT IN ('auto-draft','inherit','trash') LIMIT 5", $m['marker'] ) );
$ref  = get_posts( array( 'name' => (string) $m['ref_slug'], 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 2, 'suppress_filters' => true ) );
$ref  = 1 === count( $ref ) ? $ref[0] : null;

echo "== Bài: /bai-viet/{$m['slug']}/ ==\n";
echo 'Tiêu đề: ' . $m['title'] . "\n";
echo 'SEO title (' . mb_strlen( $m['seo_title'] ) . ' ký tự): ' . $m['seo_title'] . "\n";
echo 'Mô tả (' . mb_strlen( $m['seo_desc'] ) . ' ký tự): ' . $m['seo_desc'] . "\n";
echo 'Nội dung: ' . mb_strlen( wp_strip_all_tags( $html ) ) . " ký tự chữ\n";
echo 'Slug đã có: ' . ( $ex ? implode( ', ', array_map( static fn( $p ) => '#' . $p->ID . ' ' . $p->post_type . '/' . $p->post_status, $ex ) ) : 'không' ) . "\n";
echo 'Bài do lệnh này tạo: ' . ( $mine ? implode( ', ', array_map( static fn( $p ) => '#' . $p->ID . ' ' . $p->post_status, $mine ) ) : 'chưa có' ) . "\n";
if ( ! $ref ) {
	WP_CLI::error( "Không thấy đúng 1 bài tham chiếu đã đăng: {$m['ref_slug']}. Không ghi gì." );
}
$cats = wp_get_post_categories( $ref->ID );
if ( ! empty( $m['cat_slug'] ) ) { // chuyên mục riêng cho bài (nếu có), thay chuyên mục bài tham chiếu
	$t = get_category_by_slug( (string) $m['cat_slug'] );
	if ( ! $t ) {
		WP_CLI::error( "Không thấy chuyên mục {$m['cat_slug']}. Không ghi gì." );
	}
	$cats = array( (int) $t->term_id );
	echo "Chuyên mục bài: {$t->name} (#{$t->term_id})\n";
}
echo "Bài tham chiếu: #{$ref->ID}, chuyên mục " . implode( ', ', array_map( static fn( $c ) => get_cat_name( $c ) . " ($c)", $cats ) ) . ', tác giả #' . $ref->post_author . ' (' . get_the_author_meta( 'display_name', $ref->post_author ) . ")\n";

if ( 'xem' === $mode ) {
	echo '  rank_math_title bài tham chiếu: ' . ( get_post_meta( $ref->ID, 'rank_math_title', true ) ?: '(trống)' ) . "\n";
	$opt = (array) get_option( 'rank-math-options-titles', array() );
	echo 'Rank Math: ' . ( defined( 'RANK_MATH_VERSION' ) ? RANK_MATH_VERSION : 'không bật' ) . ' · schema mặc định bài viết: ' . ( $opt['pt_post_default_rich_snippet'] ?? '-' ) . ' / ' . ( $opt['pt_post_default_article_type'] ?? '-' ) . "\n";
	echo 'WebP được phép tải lên: ' . ( in_array( 'image/webp', get_allowed_mime_types(), true ) ? 'có' : 'KHÔNG' ) . ' · trình xử lý ảnh hỗ trợ webp: ' . ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ? 'có' : 'không' ) . "\n";
	echo "Chuyên mục (top 25 theo số bài):\n";
	foreach ( get_categories( array( 'hide_empty' => false, 'orderby' => 'count', 'order' => 'DESC', 'number' => 25 ) ) as $c ) {
		echo "  #{$c->term_id} {$c->slug} · {$c->name} · {$c->count} bài\n";
	}
	echo "Liên kết nội bộ:\n";
	foreach ( (array) ( $m['links'] ?? array() ) as $path ) {
		$r = wp_remote_get( home_url( $path ), array( 'timeout' => 20, 'redirection' => 0, 'sslverify' => false, 'limit_response_size' => 200000 ) );
		$code = is_wp_error( $r ) ? 'lỗi ' . $r->get_error_message() : wp_remote_retrieve_response_code( $r );
		$t    = is_wp_error( $r ) ? '' : ( preg_match( '#<title>(.*?)</title>#s', (string) wp_remote_retrieve_body( $r ), $mm ) ? html_entity_decode( trim( $mm[1] ) ) : '' );
		$loc  = is_wp_error( $r ) ? '' : (string) wp_remote_retrieve_header( $r, 'location' );
		echo "  $code $path" . ( $loc ? " → $loc" : '' ) . ( $t ? " · $t" : '' ) . "\n";
	}
	foreach ( (array) $m['images'] as $im ) {
		echo '  Ảnh ' . $im['n'] . ': ' . $im['file'] . ' · ' . ( is_file( "$dir/{$im['file']}" ) ? size_format( filesize( "$dir/{$im['file']}" ) ) : 'THIẾU FILE' ) . ' · ' . ( false !== strpos( $html, '{{IMG:' . $im['n'] . '}}' ) ? 'có chỗ đặt' : 'KHÔNG có chỗ đặt' ) . "\n";
	}
	return;
}

if ( count( $mine ) > 1 ) {
	WP_CLI::error( 'Có hơn 1 bài mang dấu này. Không ghi gì.' );
}
$pid = $mine ? (int) $mine[0]->ID : 0;

if ( 'dang' === $mode ) {
	if ( ! $pid || 'draft' !== $mine[0]->post_status ) {
		WP_CLI::error( 'Chỉ đăng được đúng 1 bài NHÁP do lệnh này tạo. Không ghi gì.' );
	}
	foreach ( $ex as $p ) {
		if ( (int) $p->ID !== $pid ) {
			WP_CLI::error( "Slug đã có ở bài khác #{$p->ID}. Không ghi gì." );
		}
	}
	wp_update_post( array( 'ID' => $pid, 'post_name' => $m['slug'], 'post_date' => current_time( 'mysql' ), 'post_date_gmt' => current_time( 'mysql', true ) ) );
	wp_publish_post( $pid );
	clean_post_cache( $pid );
	$p = get_post( $pid );
	if ( 'publish' !== $p->post_status || $p->post_name !== $m['slug'] ) {
		WP_CLI::error( "Bài #$pid sau khi đăng không như mong đợi: {$p->post_status} {$p->post_name}" );
	}
	do_action( 'litespeed_purge_post', $pid );
	do_action( 'litespeed_purge_url', get_permalink( $pid ) );
	echo "ĐÃ ĐĂNG bài #$pid: " . get_permalink( $pid ) . "\n";
	echo "Gỡ bài (nếu cần): đưa post #$pid vào thùng rác trong wp-admin.\n";
	return;
}

// nhap
if ( $pid && 'draft' !== $mine[0]->post_status ) {
	WP_CLI::error( "Bài #$pid đã ở trạng thái {$mine[0]->post_status}, lệnh nháp không sửa. Không ghi gì." );
}
foreach ( $ex as $p ) {
	if ( (int) $p->ID !== $pid ) {
		WP_CLI::error( "Slug đã có ở bài khác #{$p->ID}. Không tạo bài trùng, không ghi gì." );
	}
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
kses_remove_filters(); // giữ khối JSON-LD và style của hộp tóm tắt (nội dung do mình soạn, đã duyệt trong repo)

$base = array(
	'post_type'      => 'post',
	'post_status'    => 'draft',
	'post_title'     => $m['title'],
	'post_name'      => $m['slug'],
	'post_excerpt'   => $m['seo_desc'],
	'post_author'    => (int) $ref->post_author,
	'post_category'  => $cats,
	'comment_status' => $ref->comment_status,
	'ping_status'    => 'closed',
);
if ( ! $pid ) {
	$pid = wp_insert_post( wp_slash( $base + array( 'post_content' => '<!-- ' . $m['marker'] . ' -->' ) ), true );
	if ( is_wp_error( $pid ) ) {
		WP_CLI::error( 'Không tạo được bài: ' . $pid->get_error_message() );
	}
	update_post_meta( $pid, 'cvc_bai_moi', $m['marker'] );
	echo "Đã tạo nháp #$pid\n";
} else {
	echo "Nháp #$pid đã có: thay nội dung\n";
}

$imgs = (array) get_post_meta( $pid, 'cvc_bai_anh', true );
$figs = array();
foreach ( (array) $m['images'] as $im ) {
	$n   = (int) $im['n'];
	$aid = (int) ( $imgs[ $n ] ?? 0 );
	if ( ! $aid || ! get_post( $aid ) ) {
		$src = "$dir/{$im['file']}";
		if ( ! is_file( $src ) ) {
			WP_CLI::error( "Thiếu ảnh {$im['file']}." );
		}
		$tmp = wp_tempnam( $im['file'] );
		copy( $src, $tmp );
		$aid = media_handle_sideload( array( 'name' => $im['file'], 'tmp_name' => $tmp ), $pid, $im['title'] );
		if ( is_wp_error( $aid ) ) {
			@unlink( $tmp );
			WP_CLI::error( "Không tải được ảnh {$im['file']}: " . $aid->get_error_message() );
		}
		$imgs[ $n ] = (int) $aid;
		echo "Ảnh $n tải lên: #$aid " . wp_get_attachment_url( $aid ) . "\n";
	}
	update_post_meta( $aid, '_wp_attachment_image_alt', $im['alt'] );
	wp_update_post( array( 'ID' => $aid, 'post_excerpt' => $im['caption'], 'post_title' => $im['title'] ) );
	$tag = wp_get_attachment_image( $aid, 'large', false, array( 'alt' => $im['alt'], 'loading' => 'lazy', 'decoding' => 'async', 'class' => 'wp-image-' . $aid ) );
	$figs[ '{{IMG:' . $n . '}}' ] = '<figure class="wp-block-image size-large">' . $tag . '<figcaption class="wp-element-caption">' . esc_html( $im['caption'] ) . '</figcaption></figure>';
}
update_post_meta( $pid, 'cvc_bai_anh', $imgs );

$body = strtr( $html, $figs );
if ( false !== strpos( $body, '{{IMG:' ) ) {
	WP_CLI::error( 'Còn chỗ đặt ảnh chưa thay. Không lưu nội dung.' );
}
$faq = array();
foreach ( (array) ( $m['faq'] ?? array() ) as $f ) {
	$faq[] = array( '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ) );
}
if ( $faq ) {
	$body .= "\n" . '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faq ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
}
$r = wp_update_post( wp_slash( array( 'ID' => $pid, 'post_content' => $body ) + $base ), true );
if ( is_wp_error( $r ) ) {
	WP_CLI::error( 'Không lưu được nội dung: ' . $r->get_error_message() );
}
if ( ! empty( $m['featured'] ) && ! empty( $imgs[ (int) $m['featured'] ] ) ) {
	set_post_thumbnail( $pid, $imgs[ (int) $m['featured'] ] );
}
update_post_meta( $pid, 'rank_math_title', $m['seo_title'] ); // như bài tham chiếu: theme tự nối tên thương hiệu
update_post_meta( $pid, 'rank_math_description', $m['seo_desc'] );
update_post_meta( $pid, 'rank_math_focus_keyword', $m['focus_kw'] );
clean_post_cache( $pid );
$p = get_post( $pid );
if ( 'draft' !== $p->post_status || false === strpos( $p->post_content, 'application/ld+json' ) || false === strpos( $p->post_content, $m['marker'] ) ) {
	WP_CLI::error( "Bài #$pid lưu xong nhưng không như mong đợi (trạng thái {$p->post_status})." );
}
echo "ĐÃ LƯU NHÁP bài #$pid (chưa đăng, khách không xem được)\n";
echo 'Nội dung lưu: ' . mb_strlen( wp_strip_all_tags( $p->post_content ) ) . ' ký tự chữ · ' . substr_count( $p->post_content, '<figure' ) . " ảnh · ảnh đại diện #" . get_post_thumbnail_id( $pid ) . "\n";
echo 'Xem trước (cần đăng nhập quản trị): ' . home_url( "/?p=$pid&preview=true" ) . "\n";
echo 'Sửa trong wp-admin: ' . admin_url( "post.php?post=$pid&action=edit" ) . "\n";
echo 'Đường dẫn khi đăng: ' . home_url( user_trailingslashit( str_replace( '%postname%', $m['slug'], (string) get_option( 'permalink_structure' ) ) ) ) . "\n";
