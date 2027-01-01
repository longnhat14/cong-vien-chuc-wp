<?php
/**
 * Thu phí theo tính năng - phía người dùng (03/11/2026).
 * - /goi-on-thi/?nguon={feature}&tpl={mẫu đề}&back={url}: trang mở khóa chung (gói bộ đề theo tin + gói tháng),
 *   dùng cho mọi hộp "Mở khóa" (học bộ đề PDF, ôn thêm Sổ câu sai, AI Coach...). Không đặt nonce trong trang có cache.
 * - Bật/tắt từng tính năng: Quản trị → Cấu hình → Thu phí (inc/admin/paywall.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_PAYWALL_FEATURES = array( 'exam_practice', 'book_read', 'pdf_learn', 'pdf_download', 'exam_review', 'ai_coach', 'bank_practice', 'essay_grading', 'essay_exam', 'exam_syllabus' );

/** 01/01/2027: mã tin của đề gắn một tin (RP-, RS-, RPX- = Phần II / thi thử 2 phần); 0 = đề không thuộc tin nào. */
function cvc_exam_rid( string $code ): int {
	return preg_match( '/^(?:RP|RS|RPX)-(\d+)-/i', $code, $m ) ? (int) $m[1] : 0;
}

function cvc_paywall_url( string $feature, string $back = '', int $tpl = 0, int $rid = 0, string $vt = '' ): string {
	return add_query_arg(
		array_filter(
			array(
				'nguon' => $feature,
				'tpl'   => $tpl ?: null,
				'rid'   => $rid ?: null,
				'vt'    => '' !== $vt ? $vt : null, // 24/12/2026: mã vị trí (Vé kỳ thi)
				'back'  => '' !== $back ? rawurlencode( $back ) : null,
			)
		),
		home_url( '/goi-on-thi/' ) // 01/01/2027: trang này tự chuyển sang /goi-on-thi/{ngành}/ của tin
	);
}

/** Xóa cache API công khai (trang bộ đề...) sau khi đổi cấu hình thu phí. */
function cvc_paywall_flush(): void {
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cvc\\_ci\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cvc\\_ci\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	do_action( 'litespeed_purge_all' );
}

add_action(
	'template_redirect',
	static function (): void {
		$path = untrailingslashit( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore
		// 01/01/2027 (phương án C): /goi-on-thi/ = cửa chọn ngành, /goi-on-thi/{ngành}/ = trang gói của ngành.
		if ( ! preg_match( '#^/goi-on-thi(?:/([a-z][a-z0-9-]{1,30}))?$#', $path, $pm ) ) {
			return;
		}
		$sector = isset( $pm[1] ) ? (string) $pm[1] : '';
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'cvc: gói ôn thi theo người dùng' );
		status_header( 200 );
		global $wp_query;
		$wp_query->is_404 = false;
		// phpcs:disable WordPress.Security.NonceVerification
		$feature = sanitize_key( wp_unslash( (string) ( $_GET['nguon'] ?? '' ) ) );
		$feature = in_array( $feature, CVC_PAYWALL_FEATURES, true ) ? $feature : 'exam_practice';
		$tpl     = absint( $_GET['tpl'] ?? 0 );
		$rid     = absint( $_GET['rid'] ?? 0 );
		$vt      = preg_replace( '/[^A-Za-z0-9._-]/', '', substr( (string) wp_unslash( $_GET['vt'] ?? '' ), 0, 40 ) );
		$back    = wp_validate_redirect( esc_url_raw( rawurldecode( wp_unslash( (string) ( $_GET['back'] ?? '' ) ) ) ), home_url( '/' ) );
		// phpcs:enable
		$token = cvc_auth_token();
		$res   = ( new CVC_Api_Client( null, 10 ) )->get( '/api/paywall/offer', array_filter( array( 'feature' => $feature, 'tpl' => $tpl ?: null, 'rid' => $rid ?: null ) ), $token );
		$o     = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
		$self  = cvc_paywall_url( $feature, $back, $tpl, $rid, $vt );
		// 24/12/2026: Vé kỳ thi của tin / vị trí + các gói N ngày (giá đã trừ tiền Vé nếu nâng cấp) + lượt AI chấm còn lại.
		$api   = new CVC_Api_Client( null, 10 );
		$tkr   = $rid ? $api->get( '/api/exam-tickets/offer', array_filter( array( 'recruitment_id' => $rid, 'target_code' => '' !== $vt ? $vt : null ) ), $token ) : array( 'ok' => false );
		$tkt   = ! empty( $tkr['ok'] ) ? (array) ( $tkr['data']['data'] ?? array() ) : array();
		$plr   = $api->get( '/api/exam-tickets/plans', array(), $token );
		$pl    = ! empty( $plr['ok'] ) ? (array) ( $plr['data']['data'] ?? array() ) : array();
		$ai_bal = isset( $pl['ai_balance'] ) ? (int) $pl['ai_balance'] : null;
		// 31/12/2026: nội dung gói (sửa trong Quản trị) + gói Ban QLDA + giá sau giảm. 01/01/2027: + ngành, ngành của tin (?rid=).
		$catr  = $api->get( '/api/packages/catalog', array_filter( array( 'rid' => $rid ?: null ) ), $token );
		$cat   = ! empty( $catr['ok'] ) ? (array) ( $catr['data']['data'] ?? array() ) : array();
		$secs  = cvc_pkg_sectors( $cat );
		$has_q = $rid || isset( $_GET['nguon'] ) || isset( $_GET['tpl'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $sector && $has_q ) {
			// Link từ nút khóa / trang tin: sang trang ngành của tin. Không có tin -> Gói chung (gói 30/90/365 mở tính năng chung).
			// 01/01/2027: KHÔNG dùng ngành xem gần nhất (cookie) – người vừa xem trang Giáo viên bấm khóa ở đề Đất đai bị đưa nhầm sang Giáo viên.
			$to = (string) ( $cat['sector'] ?? '' );
			if ( '' === $to || ! isset( $secs[ $to ] ) ) {
				$to = 'chung';
			}
			$qs = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_QUERY ); // phpcs:ignore
			wp_safe_redirect( cvc_pkg_sector_url( $to ) . ( '' !== $qs ? '?' . $qs : '' ), 302 );
			exit;
		}
		if ( '' !== $sector && ! isset( $secs[ $sector ] ) ) {
			wp_safe_redirect( home_url( '/goi-on-thi/' ), 302 );
			exit;
		}
		if ( '' !== $sector ) {
			// 01/01/2027: link đăng nhập / quay lại của trang ngành trỏ về chính trang ngành (trước trỏ về cửa chung -> không có tin thì rơi vào Gói chung).
			$self = str_replace( home_url( '/goi-on-thi/' ), cvc_pkg_sector_url( $sector ), $self );
		}
		if ( '' !== $sector && ! headers_sent() ) {
			setcookie( CVC_PKG_SECTOR_COOKIE, $sector, array( 'expires' => time() + 90 * DAY_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		}
		$money = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' ) . ' ₫';
		$pack  = is_array( $o['pack'] ?? null ) ? $o['pack'] : null;
		$days  = (int) ( $o['pass_days'] ?? 30 );
		if ( '' !== $sector ) {
			$sn = (string) ( $secs[ $sector ]['name'] ?? '' );
			cvc_seo_set_title( 'chung' === $sector ? 'Gói ôn thi công chức, viên chức – Công Viên Chức' : 'Gói ôn thi ' . $sn . ' – Công Viên Chức' );
			cvc_seo_set_description( (string) ( $secs[ $sector ]['tagline'] ?? '' ) );
			cvc_seo_set_canonical( cvc_pkg_sector_url( $sector ) );
			cvc_seo_set_noindex( $has_q ); // trang ngành sạch (không tham số) được lập chỉ mục
		} else {
			cvc_seo_set_title( 'Gói ôn thi theo ngành – Công Viên Chức' );
			cvc_seo_set_noindex();
		}
		// 24/12/2026: giao diện mới (inc/paywall-page.php + assets/css/goi-on-thi.css), giữ header/footer site.
		wp_enqueue_style( 'cvc-px-font', 'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@500;600;700;800;900&display=swap', array(), null ); // 26/12/2026: bảng giá
		wp_enqueue_style( 'cvc-goi', get_template_directory_uri() . '/assets/css/goi-on-thi.css', array(), (string) filemtime( get_template_directory() . '/assets/css/goi-on-thi.css' ) );
		get_header();
		if ( '' === $sector ) {
			cvc_paywall_hub( array( 'cat' => $cat, 'money' => $money, 'pl' => $pl, 'token' => $token ) );
			get_footer();
			exit;
		}
		cvc_paywall_page(
			array(
				'sector'   => $sector,
				'feature'  => $feature,
				'explicit' => isset( $_GET['nguon'] ), // phpcs:ignore WordPress.Security.NonceVerification
				'back'     => $back,
				'has_back' => ! empty( $_GET['back'] ), // phpcs:ignore WordPress.Security.NonceVerification
				'token'    => $token,
				'self'     => $self,
				'res_ok'   => (bool) $res['ok'],
				'o'        => $o,
				'tk'       => is_array( $tkt['ticket'] ?? null ) ? $tkt['ticket'] : null,
				'pl'       => $pl,
				'pack'     => $pack,
				'money'    => $money,
				'cat'      => $cat,
				'rid'      => $rid,
			)
		);
		get_footer();
		exit;
	},
	1
);

function cvc_paywall_buy_form( string $type, int $id, string $feature, string $back, ?string $token, string $self, string $label, bool $primary ): void {
	if ( null === $token ) {
		echo '<a class="pw-btn' . ( $primary ? ' is-primary' : '' ) . '" rel="nofollow" href="' . esc_url( cvc_login_url( $self ) ) . '">Đăng nhập để mua</a>';
		return;
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cvc_exam_buy' ); ?>
		<input type="hidden" name="action" value="cvc_exam_buy">
		<input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
		<input type="hidden" name="source" value="<?php echo esc_attr( $feature ); ?>">
		<input type="hidden" name="back" value="<?php echo esc_attr( $back ); ?>">
		<button type="submit" class="pw-btn<?php echo $primary ? ' is-primary' : ''; ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}
