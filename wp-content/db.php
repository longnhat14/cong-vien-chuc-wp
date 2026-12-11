<?php
/**
 * Drop-in wp-content/db.php (Công Viên Chức, 11/12/2026).
 *
 * Hostinger giới hạn 20 kết nối MySQL MỚI mỗi giây cho cả tài khoản hosting (dùng chung WordPress, API Laravel
 * và các site khác). Khi bot thu thập dữ liệu dồn nhiều trang cùng lúc, kết nối thứ 21+ trong giây đó bị từ chối
 * -> WordPress trả "Error establishing a database connection" (HTTP 500).
 * Giới hạn tính theo từng giây nên thử lại sau 0,3-0,8 giây gần như luôn kết nối được: tối đa 3 lần (<= ~2,4 giây).
 * Hết lượt mới để WordPress xử lý như cũ (wp-content/db-error.php trả 503 + Retry-After).
 * Bản gốc trong repo theme: wp-content/db.php.
 */
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'CVC_Retry_wpdb' ) ) {
	class CVC_Retry_wpdb extends wpdb {
		public function db_connect( $allow_bail = true ) {
			for ( $try = 0; $try < 3; $try++ ) {
				if ( parent::db_connect( false ) ) {
					if ( $try > 0 ) {
						error_log( '[cvc-db] ket noi MySQL thanh cong sau ' . $try . ' lan thu lai' );
					}
					return true;
				}
				usleep( random_int( 300, 800 ) * 1000 );
			}
			$ok = parent::db_connect( $allow_bail );
			if ( ! $ok ) {
				error_log( '[cvc-db] khong ket noi duoc MySQL sau 3 lan thu lai: ' . ( $this->dbh ? mysqli_error( $this->dbh ) : mysqli_connect_error() ) );
			}
			return $ok;
		}
	}
}

$wpdb = new CVC_Retry_wpdb(
	defined( 'DB_USER' ) ? DB_USER : '',
	defined( 'DB_PASSWORD' ) ? DB_PASSWORD : '',
	defined( 'DB_NAME' ) ? DB_NAME : '',
	defined( 'DB_HOST' ) ? DB_HOST : ''
);
