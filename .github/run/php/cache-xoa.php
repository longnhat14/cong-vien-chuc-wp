<?php
// 28/12/2026: xóa bộ nhớ đệm LiteSpeed (sau deploy trang chủ vẫn trả bản cũ - x-litespeed-cache: hit với trial.js cũ).
// Không ghi dữ liệu bài viết; chỉ yêu cầu LiteSpeed xóa cache toàn trang.
echo 'LiteSpeed Cache: ' . ( defined( 'LSCWP_V' ) ? LSCWP_V : 'không thấy plugin' ) . "\n";
if ( class_exists( 'WP_CLI' ) ) {
	$r = WP_CLI::runcommand( 'litespeed-purge all', array( 'return' => 'all', 'exit_error' => false ) );
	echo 'wp litespeed-purge all: mã ' . $r->return_code . ' · ' . trim( $r->stdout . ' ' . $r->stderr ) . "\n";
}
do_action( 'litespeed_purge_url', home_url( '/' ) );
do_action( 'litespeed_purge_all' );
echo "Đã gửi lệnh xóa cache.\n";
