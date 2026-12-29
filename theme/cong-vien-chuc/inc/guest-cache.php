<?php
/**
 * Cache trang cho khách chưa đăng nhập ở tầng LiteSpeed (11/12/2026).
 *
 * Lý do: plugin LiteSpeed Cache đang TẮT, trước đây chỉ / và /bai-viet/ được cache (quy tắc .htaccess "CVC GUEST CACHE").
 * Mọi trang tin tuyển dụng / văn bản / bộ đề... đều chạy PHP + MySQL + gọi API Laravel mỗi lượt. Khi bot thu thập dữ liệu
 * dồn nhiều trang cùng lúc, tài khoản Hostinger chạm giới hạn 20 kết nối MySQL mới / giây -> 500 (WP) / 503 (API lỗi).
 *
 * Cách làm: với khách (không cookie đăng nhập / thông báo), GET không có query string, trang thuộc danh sách công khai dưới đây
 * -> gửi "X-LiteSpeed-Cache-Control: public,max-age=900" để LiteSpeed lưu bản HTML 15 phút. Cache tách theo cookie
 * đăng nhập nhờ "cache-vary" trong .htaccess (khối CVC GUEST CACHE). Lượt sau không chạy PHP / MySQL.
 *
 * Không cache khi: trang báo lỗi / không phải 200, template gọi nocache_headers() hoặc
 * do_action('litespeed_control_set_nocache') (hook cũ của plugin - nay được dịch sang header cho LiteSpeed).
 */

defined( 'ABSPATH' ) || exit;

const CVC_GC_TTL   = 900;
const CVC_GC_PAGES = array(
	'recruitments', 'recruitment-detail', 'recruitment-round', 'recruitment-positions', 'recruitment-position',
	'legal-documents', 'legal-document-detail', 'report-month', 'sector', 'pdf-sets', 'pdf-set-detail', 'essay-set', 'teaching', 'answer-framework', 'grade-req', 'digital', 'teaching-practice', 'essay-model', 'essay-roadmap',
	'topics', 'topic-detail', 'knowledge', 'knowledge-detail', 'documents', 'document-detail', 'document-read',
	'vtvl', 'salary', 'latest', 'hardest', 'privacy', 'terms',
);

function cvc_gc_is_guest(): bool {
	foreach ( array_keys( $_COOKIE ) as $k ) {
		if ( preg_match( '/^(cvc_auth_token|wordpress_logged_in|cvc_notice|comment_author|wp-postpass)/', (string) $k ) ) {
			return false;
		}
	}

	return ! is_user_logged_in();
}

/** Chặn cache cho request hiện tại (gọi được trước hoặc sau khi đã bật). */
function cvc_gc_block(): void {
	$GLOBALS['cvc_gc_blocked'] = true;
	if ( ! headers_sent() ) {
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
	}
}

add_action( 'litespeed_control_set_nocache', 'cvc_gc_block', 1, 0 );
add_filter(
	'nocache_headers',
	static function ( $h ) {
		cvc_gc_block();
		return $h;
	}
);
add_filter(
	'status_header',
	static function ( $header, $code ) {
		if ( 200 !== (int) $code ) {
			cvc_gc_block();
		}
		return $header;
	},
	10,
	2
);

add_action(
	'template_redirect',
	static function (): void {
		if ( ! empty( $GLOBALS['cvc_gc_blocked'] ) || headers_sent() || is_404() || is_admin() || wp_doing_ajax() ) {
			return;
		}
		if ( ! in_array( strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ), array( 'GET', 'HEAD' ), true ) || '' !== (string) ( $_SERVER['QUERY_STRING'] ?? '' ) ) {
			return;
		}
		if ( ! in_array( (string) get_query_var( 'cvc_page' ), CVC_GC_PAGES, true ) || ! cvc_gc_is_guest() ) {
			return;
		}
		foreach ( headers_list() as $h ) {
			if ( 0 === stripos( $h, 'Set-Cookie:' ) ) {
				return; // request đang đặt / xóa cookie (vd. token hết hạn) -> không lưu bản này
			}
		}
		header( 'X-LiteSpeed-Cache-Control: public,max-age=' . CVC_GC_TTL );
	},
	99
);
