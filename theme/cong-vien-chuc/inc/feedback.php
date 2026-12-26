<?php
/**
 * Góp ý & báo lỗi (26/12/2026) - mọi báo cáo về Hộp góp ý chung (Quản trị → Hộp góp ý).
 *  - assets/js/cvc-feedback.js: nút "Góp ý" nổi, hộp Báo sai câu / đề ([data-fb-open]), câu hỏi nhanh sau lượt làm,
 *    tự ghi lỗi JavaScript và bấm nhiều lần. Nạp cuối trang (defer), CSS do JS chèn khi cần -> không chặn hiển thị.
 *  - AJAX cvc_fb_submit / cvc_fb_errors -> POST /api/feedback, /api/feedback/errors (Laravel kiểm tra, giới hạn theo IP thật).
 *  - Lỗi PHP nghiêm trọng của WordPress -> /api/feedback/errors (server_error, gom theo tệp + dòng).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Lý do (đồng bộ App\Models\FeedbackItem::REASONS - đặt sẵn ở đây để không gọi API mỗi trang). */
function cvc_fb_reasons(): array {
	return array(
		'question' => array(
			'wrong_answer' => 'Đáp án sai',
			'outdated'     => 'Văn bản hết hiệu lực',
			'ambiguous'    => 'Câu khó hiểu / nhiều đáp án đúng',
			'typo'         => 'Lỗi chính tả',
			'other'        => 'Lý do khác',
		),
		'exam'     => array(
			'wrong_answer' => 'Có câu sai đáp án',
			'outdated'     => 'Có câu dùng văn bản hết hiệu lực',
			'structure'    => 'Sai số câu / thời gian / cấu trúc',
			'duplicate'    => 'Câu trùng lặp',
			'off_syllabus' => 'Không đúng danh mục / vị trí',
			'other'        => 'Lý do khác',
		),
		'page'     => array(
			'bug'     => 'Lỗi, bấm không được',
			'content' => 'Thông tin sai',
			'slow'    => 'Chậm, khó dùng trên điện thoại',
			'idea'    => 'Góp ý, đề xuất',
			'other'   => 'Khác',
		),
		'ux'       => array(
			'none'      => 'Không, mọi thứ ổn',
			'hard_find' => 'Khó tìm nút',
			'slow'      => 'Chậm',
			'mobile'    => 'Khó dùng trên điện thoại',
			'bug'       => 'Gặp lỗi',
			'other'     => 'Khác',
		),
	);
}

add_action( 'wp_enqueue_scripts', 'cvc_fb_assets', 30 );

function cvc_fb_assets(): void {
	if ( is_admin() ) {
		return;
	}
	$js = get_theme_file_path( '/assets/js/cvc-feedback.js' );
	if ( ! file_exists( $js ) ) {
		return;
	}
	$page  = (string) get_query_var( 'cvc_page' );
	$float = ! in_array( $page, array( 'admin', 'admin-ai-settings', 'exam-attempt' ), true );
	wp_enqueue_script( 'cvc-feedback', get_theme_file_uri( '/assets/js/cvc-feedback.js' ), array(), (string) filemtime( $js ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script(
		'cvc-feedback',
		'window.CVC_FB=' . wp_json_encode(
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'float'   => (bool) apply_filters( 'cvc_fb_float', $float ),
				'h2c'     => get_theme_file_uri( '/assets/vendor/html2canvas-1.4.1.min.js' ),
				'reasons' => cvc_fb_reasons(),
			),
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		) . ';',
		'before'
	);
}

/** Yêu cầu đến từ chính site (chống trang khác gửi thay người dùng). */
function cvc_fb_same_origin(): bool {
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	foreach ( array( 'HTTP_ORIGIN', 'HTTP_REFERER' ) as $h ) {
		$v = isset( $_SERVER[ $h ] ) ? (string) wp_unslash( $_SERVER[ $h ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' !== $v && 'null' !== $v ) {
			return wp_parse_url( $v, PHP_URL_HOST ) === $home;
		}
	}

	return false;
}

/** Nút "Báo sai" dùng chung. $kind = question|exam. */
function cvc_fb_button( string $kind, int $id, array $args = array() ): string {
	$label = (string) ( $args['text'] ?? ( 'exam' === $kind ? '⚐ Báo sai đề' : '⚐ Báo sai' ) );
	$attrs = array(
		'type'         => 'button',
		'class'        => (string) ( $args['class'] ?? 'cvc-fb-btn' ),
		'data-fb-open' => $kind,
		'data-fb-id'   => (string) $id,
		'data-fb-done' => '✓ Đã báo',
	);
	if ( ! empty( $args['attempt'] ) ) {
		$attrs['data-fb-attempt'] = (string) (int) $args['attempt'];
	}
	if ( ! empty( $args['label'] ) ) {
		$attrs['data-fb-label'] = mb_substr( wp_strip_all_tags( (string) $args['label'] ), 0, 200 );
	}
	$html = '<button';
	foreach ( $attrs as $k => $v ) {
		$html .= ' ' . $k . '="' . esc_attr( $v ) . '"';
	}

	return $html . '>' . esc_html( $label ) . '</button>';
}

add_action( 'wp_ajax_cvc_fb_submit', 'cvc_fb_ajax_submit' );
add_action( 'wp_ajax_nopriv_cvc_fb_submit', 'cvc_fb_ajax_submit' );

function cvc_fb_ajax_submit(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- trang khách được lưu đệm nên không dùng nonce; kiểm tra cùng nguồn + bẫy + giới hạn ở API.
	if ( ! cvc_fb_same_origin() ) {
		wp_send_json_error( array( 'message' => 'Yêu cầu không hợp lệ.' ), 403 );
	}
	$kind = sanitize_key( (string) ( $_POST['kind'] ?? '' ) );
	if ( ! in_array( $kind, array( 'question', 'exam', 'page', 'ux', 'recruitment_info' ), true ) ) {
		wp_send_json_error( array( 'message' => 'Loại góp ý không hợp lệ.' ), 422 );
	}
	// Bẫy chống máy gửi: ô ẩn có chữ, hoặc gửi quá nhanh sau khi mở hộp.
	if ( '' !== trim( (string) ( $_POST['website'] ?? '' ) ) || ( 'ux' !== $kind && absint( $_POST['t'] ?? 0 ) < 1500 ) ) {
		wp_send_json_success( array( 'message' => 'Cảm ơn bạn!' ) );
	}
	$ctx = array();
	foreach ( (array) wp_unslash( $_POST['ctx'] ?? array() ) as $k => $v ) {
		$k = sanitize_key( (string) $k );
		if ( '' !== $k && is_scalar( $v ) && count( $ctx ) < 20 ) {
			$ctx[ $k ] = mb_substr( sanitize_text_field( (string) $v ), 0, 300 );
		}
	}
	$fields = array(
		'kind'     => $kind,
		'reason'   => sanitize_key( (string) ( $_POST['reason'] ?? '' ) ),
		'message'  => mb_substr( sanitize_textarea_field( wp_unslash( (string) ( $_POST['message'] ?? '' ) ) ), 0, 3000 ),
		'page_url' => esc_url_raw( wp_unslash( (string) ( $_POST['page_url'] ?? '' ) ) ),
	);
	$shot = (string) ( $_POST['screenshot'] ?? '' );
	if ( '' !== $shot && preg_match( '#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$#', $shot ) && strlen( $shot ) < 11000000 ) {
		$fields['screenshot'] = $shot;
	}
	// Tệp: 'file' (1 ảnh, hộp Góp ý) hoặc 'files[]' (tối đa 5, mục Bổ sung thông tin tin). API kiểm tra loại + dung lượng.
	$files = array();
	foreach ( array( 'file', 'files' ) as $fk ) {
		$raw = $_FILES[ $fk ] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! is_array( $raw ) || empty( $raw['tmp_name'] ) ) {
			continue;
		}
		$tmps  = (array) $raw['tmp_name'];
		$names = (array) ( $raw['name'] ?? array() );
		$errs  = (array) ( $raw['error'] ?? array() );
		foreach ( $tmps as $i => $tmp ) {
			if ( count( $files ) >= 5 || ! is_string( $tmp ) || '' === $tmp || ! is_uploaded_file( $tmp ) || 0 !== (int) ( $errs[ $i ] ?? 1 ) ) {
				continue;
			}
			$files[ 'files[' . count( $files ) . ']' ] = array( $tmp, sanitize_file_name( (string) ( $names[ $i ] ?? 'tep' ) ), 'application/octet-stream' );
		}
	}
	// phpcs:enable
	$token  = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	$client = new CVC_Api_Client( null, $files ? 60 : 25 );
	if ( $files ) {
		foreach ( $ctx as $k => $v ) {
			$fields[ 'context[' . $k . ']' ] = $v;
		}
		$res = $client->post_multipart( '/api/feedback', $fields, $files, $token );
	} else {
		$fields['context'] = $ctx;
		$res               = $client->post( '/api/feedback', $fields, $token );
	}
	if ( $res['ok'] ) {
		wp_send_json_success( array( 'message' => (string) ( $res['data']['message'] ?? 'Cảm ơn bạn!' ) ) );
	}
	$status = (int) ( $res['status'] ?? 0 );
	$msg    = (string) ( $res['data']['message'] ?? '' );
	if ( 401 === $status ) {
		$back = esc_url_raw( wp_unslash( (string) ( $_POST['page_url'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		wp_send_json_error( array( 'message' => '' !== $msg ? $msg : 'Vui lòng đăng nhập.', 'login' => function_exists( 'cvc_login_url' ) ? cvc_login_url( $back ?: null ) : home_url( '/dang-nhap/' ) ), 401 );
	}
	if ( 429 === $status ) {
		$msg = 'Bạn gửi hơi nhanh, đợi một phút rồi thử lại nhé.';
	}
	wp_send_json_error( array( 'message' => '' !== $msg ? $msg : 'Chưa gửi được, bạn thử lại sau.' ), $status ?: 500 );
}

add_action( 'wp_ajax_cvc_fb_errors', 'cvc_fb_ajax_errors' );
add_action( 'wp_ajax_nopriv_cvc_fb_errors', 'cvc_fb_ajax_errors' );

function cvc_fb_ajax_errors(): void {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! cvc_fb_same_origin() || '' === $ua || preg_match( '/bot|crawl|spider|headless|lighthouse|pingdom/i', $ua ) ) {
		wp_send_json_success();
	}
	$items = json_decode( (string) wp_unslash( $_POST['items'] ?? '' ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput
	$out   = array();
	foreach ( is_array( $items ) ? array_slice( $items, 0, 5 ) : array() as $it ) {
		if ( ! is_array( $it ) || ! in_array( $it['kind'] ?? '', array( 'js_error', 'rage_click' ), true ) || empty( $it['message'] ) ) {
			continue;
		}
		$ctx = array();
		foreach ( (array) ( $it['context'] ?? array() ) as $k => $v ) {
			if ( is_scalar( $v ) && count( $ctx ) < 15 ) {
				$ctx[ sanitize_key( (string) $k ) ] = mb_substr( sanitize_textarea_field( (string) $v ), 0, 'stack' === $k ? 1500 : 300 );
			}
		}
		$out[] = array(
			'kind'      => (string) $it['kind'],
			'message'   => mb_substr( sanitize_text_field( (string) $it['message'] ), 0, 500 ),
			'signature' => mb_substr( sanitize_text_field( (string) ( $it['signature'] ?? '' ) ), 0, 500 ),
			'page_url'  => esc_url_raw( (string) ( $it['page_url'] ?? '' ) ),
			'context'   => $ctx,
		);
	}
	if ( $out ) {
		( new CVC_Api_Client( null, 5 ) )->post( '/api/feedback/errors', array( 'items' => $out ) );
	}
	wp_send_json_success();
}

/* Lỗi PHP nghiêm trọng của WordPress (trang trắng / lỗi 500) -> Hộp góp ý. Gom theo tệp + dòng ở API, tối đa 1 lần / phút / lỗi ở đây. */
register_shutdown_function( 'cvc_fb_shutdown' );

function cvc_fb_shutdown(): void {
	$e = error_get_last();
	if ( ! is_array( $e ) || ! in_array( (int) $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ), true ) ) {
		return;
	}
	if ( ! class_exists( 'CVC_Api_Client' ) || ! function_exists( 'get_transient' ) ) {
		return;
	}
	$file = str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( (string) $e['file'] ) );
	$sig  = 'wp|' . $file . '|' . (int) $e['line'];
	$key  = 'cvc_fb_fatal_' . md5( $sig );
	try {
		if ( get_transient( $key ) ) {
			return;
		}
		set_transient( $key, 1, MINUTE_IN_SECONDS );
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		( new CVC_Api_Client( null, 3 ) )->post(
			'/api/feedback/errors',
			array(
				'items' => array(
					array(
						'kind'      => 'server_error',
						'message'   => mb_substr( 'WordPress: ' . strtok( (string) $e['message'], "\n" ), 0, 450 ),
						'signature' => $sig,
						'page_url'  => home_url( strtok( $uri, '?' ) ?: '/' ),
						'context'   => array( 'where' => 'wordpress', 'file' => $file, 'line' => (int) $e['line'] ),
					),
				),
			)
		);
	} catch ( \Throwable $t ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		// không làm gì thêm
	}
}
