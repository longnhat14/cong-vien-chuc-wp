<?php
/**
 * Sao lưu bảng posts + postmeta bằng PHP ($wpdb) khi `wp db export` không dùng được trên máy chủ.
 * Ghi từng dòng JSON vào file gzip (CVC_BK), rồi đọc lại để kiểm tra số dòng khớp DB.
 * In KET_QUA=HOP_LE khi hợp lệ. Không ghi gì vào DB.
 */
global $wpdb;
$out = (string) getenv( 'CVC_BK' );
if ( '' === $out ) {
	WP_CLI::error( 'Thiếu CVC_BK.' );
}
$gz = gzopen( $out, 'wb6' );
if ( ! $gz ) {
	WP_CLI::error( 'Không mở được file sao lưu.' );
}
$want = array();
foreach ( array( $wpdb->posts => 'ID', $wpdb->postmeta => 'meta_id' ) as $t => $pk ) {
	$want[ $t ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$t`" );
	gzwrite( $gz, wp_json_encode( array( '_table' => $t, '_rows' => $want[ $t ] ) ) . "\n" );
	$last = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `$t` WHERE `$pk` > %d ORDER BY `$pk` LIMIT 2000", $last ), ARRAY_A );
		foreach ( $rows as $r ) {
			gzwrite( $gz, wp_json_encode( array( '_t' => $t ) + $r ) . "\n" );
			$last = (int) $r[ $pk ];
		}
	} while ( count( $rows ) === 2000 );
}
gzclose( $gz );
$got = array_fill_keys( array_keys( $want ), 0 );
$in  = gzopen( $out, 'rb' );
while ( ! gzeof( $in ) ) {
	$line = gzgets( $in );
	if ( false === $line || '' === trim( $line ) ) {
		continue;
	}
	$j = json_decode( $line, true );
	if ( isset( $j['_t'] ) && isset( $got[ $j['_t'] ] ) ) {
		++$got[ $j['_t'] ];
	}
}
gzclose( $in );
$ok = true;
foreach ( $want as $t => $n ) {
	echo "$t: DB $n dòng, sao lưu {$got[$t]} dòng\n";
	if ( $n < 1 || $got[ $t ] !== $n ) {
		$ok = false;
	}
}
echo 'file=' . basename( $out ) . ' · ' . size_format( filesize( $out ) ) . "\n";
echo $ok ? "KET_QUA=HOP_LE\n" : "KET_QUA=KHONG_HOP_LE\n";
