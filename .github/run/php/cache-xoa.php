<?php
// 28/12/2026: xóa cache LiteSpeed. Plugin LiteSpeed Cache đang tắt -> dùng đường dẫn có mã của theme (inc/cache-purge.php):
// phản hồi PHP gửi "X-LiteSpeed-Purge: *". Không in mã / đường dẫn ra log (log Actions công khai).
if ( ! function_exists( 'cvc_cache_purge_url' ) ) {
	echo "Theme chưa có cvc_cache_purge_url (chưa deploy inc/cache-purge.php).\n";
	exit( 1 );
}
$r = wp_remote_get( cvc_cache_purge_url(), array( 'timeout' => 20, 'sslverify' => false ) );
if ( is_wp_error( $r ) ) {
	echo 'Lỗi gọi: ' . $r->get_error_message() . "\n";
	exit( 1 );
}
echo 'Mã HTTP ' . wp_remote_retrieve_response_code( $r ) . ' · phản hồi: ' . substr( trim( wp_remote_retrieve_body( $r ) ), 0, 20 ) . "\n";
