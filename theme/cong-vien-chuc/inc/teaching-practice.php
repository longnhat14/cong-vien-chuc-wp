<?php
/**
 * Phòng tập giảng 30 phút (22/12/2026) – thi thực hành giảng dạy vòng 2 (NĐ 93/2026 Điều 7).
 * Trang /phong-tap-giang/ (template-teaching-practice.php) + JS assets/js/teaching-practice.js.
 * Tập + tự chấm không cần đăng nhập; tiến độ lưu trên máy; sự kiện ẩn danh để đo.
 * AI nhận xét lời giảng (tuỳ chọn, cần đăng nhập): ajax cvc_tp_review → /api/teaching-practice/review.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_tp_url( string $preset = '' ): string {
	return '' !== $preset ? add_query_arg( 'ky', rawurlencode( $preset ), home_url( '/phong-tap-giang/' ) ) : home_url( '/phong-tap-giang/' );
}

/** Dữ liệu chung (kỳ thi cài sẵn, môn/lớp, khung hoạt động, văn bản) – cache 10 phút. */
function cvc_tp_data(): array {
	$raw = cvc_ci_api( '/api/teaching-practice', array(), null, 15, 600 );
	return ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
}

/** Kỳ thi cài sẵn gắn với 1 tin tuyển dụng (để hiện khối trên trang tin). */
function cvc_tp_preset_for_recruitment( int $rid ): ?array {
	if ( $rid <= 0 ) {
		return null;
	}
	foreach ( (array) ( cvc_tp_data()['presets'] ?? array() ) as $p ) {
		if ( (int) ( $p['recruitment_id'] ?? 0 ) === $rid && empty( $p['held'] ) ) { // 23/12/2026: kỳ đã thi không mời "thi thử" trên trang tin
			return (array) $p;
		}
	}
	return null;
}

add_action( 'wp_enqueue_scripts', 'cvc_tp_assets', 56 );
function cvc_tp_assets(): void {
	if ( 'teaching-practice' !== (string) get_query_var( 'cvc_page' ) ) {
		return;
	}
	$js = get_theme_file_path( '/assets/js/teaching-practice.js' );
	wp_enqueue_script( 'cvc-tp', get_theme_file_uri( '/assets/js/teaching-practice.js' ), array(), (string) @filemtime( $js ), true );
}

// Bài để bốc thăm (proxy có cache) và sự kiện ẩn danh. Đăng ký cả nopriv: phòng tập không cần đăng nhập.
add_action( 'wp_ajax_cvc_tp_material', 'cvc_tp_material' );
add_action( 'wp_ajax_nopriv_cvc_tp_material', 'cvc_tp_material' );
function cvc_tp_material(): void {
	$subj  = sanitize_title( wp_unslash( (string) ( $_GET['mon'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$grade = absint( $_GET['lop'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $subj || $grade < 1 || $grade > 12 ) {
		wp_send_json_error( array( 'message' => 'Chọn môn và lớp.' ) );
	}
	$raw = cvc_ci_api( '/api/teaching-practice/material/' . $subj . '/' . $grade, array(), null, 15, 1800 );
	! empty( $raw['ok'] ) ? wp_send_json_success( (array) ( $raw['data']['data'] ?? array() ) ) : wp_send_json_error( array( 'message' => 'Chưa tải được bài cho môn, lớp này.' ) );
}

// 23/12/2026 (B3): câu luyện phần kiến thức chuyên môn + tình huống sư phạm của 1 vị trí thi giảng.
add_action( 'wp_ajax_cvc_tp_position', 'cvc_tp_position' );
add_action( 'wp_ajax_nopriv_cvc_tp_position', 'cvc_tp_position' );
function cvc_tp_position(): void {
	$vt = absint( $_GET['vt'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $vt < 1 ) {
		wp_send_json_error( array( 'message' => 'Chọn vị trí.' ) );
	}
	$raw = cvc_ci_api( '/api/teaching-practice/position/' . $vt, array(), null, 15, 1800 );
	! empty( $raw['ok'] ) ? wp_send_json_success( (array) ( $raw['data']['data'] ?? array() ) ) : wp_send_json_error( array( 'message' => 'Chưa tải được câu luyện.' ) );
}

// 23/12/2026 (VIỆC 3): câu chuyên môn + tình huống theo đúng bài đã bốc (khoá bài mục lục SGK); thiếu thì kho đề viết cùng cấp / môn.
add_action( 'wp_ajax_cvc_tp_lesson', 'cvc_tp_lesson' );
add_action( 'wp_ajax_nopriv_cvc_tp_lesson', 'cvc_tp_lesson' );
function cvc_tp_lesson(): void {
	$key   = preg_replace( '/[^0-9-]/', '', wp_unslash( (string) ( $_GET['bai'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$grade = absint( $_GET['lop'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
	$subj  = sanitize_title( wp_unslash( (string) ( $_GET['mon'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! preg_match( '/^\d{1,8}(-\d{1,4}){1,2}$/', (string) $key ) ) {
		$key = '';
	}
	if ( '' === $key && ( $grade < 1 || '' === $subj ) ) {
		wp_send_json_error( array( 'message' => 'Chưa có bài.' ) );
	}
	$raw = cvc_ci_api( '/api/teaching-practice/lesson', array_filter( array( 'key' => $key, 'grade' => $grade ?: null, 'subject' => $subj ) ), null, 15, 600 );
	! empty( $raw['ok'] ) ? wp_send_json_success( (array) ( $raw['data']['data'] ?? array() ) ) : wp_send_json_error( array( 'message' => 'Chưa tải được câu luyện.' ) );
}

// 26/12/2026 (Khương Đình): kỳ thi giảng bốc 01 đề của vị trí – lấy đề luyện (3 câu) để bốc thăm. Người đăng nhập gửi token:
// đề số 4+ chỉ hiện đề bài khi có Vé đúng vị trí / gói (giữ nguyên quy tắc của trang đề). Không trả dàn ý, biểu điểm.
add_action( 'wp_ajax_cvc_tp_set', 'cvc_tp_set' );
add_action( 'wp_ajax_nopriv_cvc_tp_set', 'cvc_tp_set' );
function cvc_tp_set(): void {
	$slug = sanitize_title( wp_unslash( (string) ( $_GET['de'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $slug ) {
		wp_send_json_error( array( 'message' => 'Chưa có đề.' ) );
	}
	$tok = function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in() && function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( $tok ) {
		nocache_headers();
	}
	$raw = cvc_ci_api( '/api/essay-sets/' . $slug, array(), $tok, 15, $tok ? 0 : 600 );
	$d   = ! empty( $raw['ok'] ) ? (array) ( $raw['data']['data'] ?? array() ) : array();
	if ( empty( $d['slug'] ) ) {
		wp_send_json_error( array( 'message' => 'Chưa tải được đề.' ) );
	}
	$parts = array();
	foreach ( (array) ( $d['parts'] ?? array() ) as $pt ) {
		$qs = array();
		foreach ( (array) ( $pt['questions'] ?? array() ) as $q ) {
			$qs[] = array(
				'id'       => (int) ( $q['id'] ?? 0 ),
				'label'    => (string) ( $q['label'] ?? '' ),
				'points'   => (float) ( $q['points'] ?? 0 ),
				'stem'     => (string) ( $q['stem'] ?? '' ),
				'question' => (string) ( $q['question'] ?? '' ),
				'material' => (string) ( $q['material'] ?? '' ),
				'source'   => (string) ( $q['material_source'] ?? '' ),
			);
		}
		$parts[] = array( 'name' => (string) ( $pt['name'] ?? '' ), 'points' => (float) ( $pt['points'] ?? 0 ), 'questions' => $qs );
	}
	wp_send_json_success(
		array(
			'slug'    => (string) $d['slug'],
			'variant' => (int) ( $d['variant'] ?? 0 ),
			'public'  => ! empty( $d['public'] ),
			'content' => ! empty( $d['access']['content'] ),
			'title'   => (string) ( $d['position_label'] ?? '' ),
			'parts'   => $parts,
		)
	);
}

add_action( 'wp_ajax_cvc_tp_event', 'cvc_tp_event' );
add_action( 'wp_ajax_nopriv_cvc_tp_event', 'cvc_tp_event' );
function cvc_tp_event(): void {
	$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
	$body = array_filter(
		array(
			'anon'    => preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $p['anon'] ?? '' ) ) ),
			'event'   => sanitize_key( (string) ( $p['event'] ?? '' ) ),
			'preset'  => sanitize_title( (string) ( $p['preset'] ?? '' ) ),
			'subject' => sanitize_title( (string) ( $p['subject'] ?? '' ) ),
			'grade'   => isset( $p['grade'] ) && '' !== $p['grade'] ? absint( $p['grade'] ) : null,
			'value'   => isset( $p['value'] ) && '' !== $p['value'] ? (int) $p['value'] : null,
		),
		static fn ( $v ) => null !== $v && '' !== $v
	);
	( new CVC_Api_Client( null, 5 ) )->post( '/api/teaching-practice/event', $body );
	wp_send_json_success();
}

// 22/12/2026: AI nhận xét lượt tập giảng (cần đăng nhập – token riêng của site, nên đăng ký cả nopriv).
add_action( 'wp_ajax_cvc_tp_review', 'cvc_tp_review' );
add_action( 'wp_ajax_nopriv_cvc_tp_review', 'cvc_tp_review' );
function cvc_tp_review(): void {
	nocache_headers();
	if ( ! check_ajax_referer( 'cvc_tp_review', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn – hãy tải lại trang rồi gửi lại (lời giảng bạn đã sửa sẽ mất, nên hãy sao chép trước).' ) );
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_send_json_error( array( 'code' => 'login', 'message' => 'Đăng nhập (miễn phí) để nhờ AI nhận xét bài giảng.', 'login' => cvc_login_url( cvc_tp_url() ) ) );
	}
	$in = json_decode( (string) wp_unslash( $_POST['payload'] ?? '' ), true );
	if ( ! is_array( $in ) ) {
		wp_send_json_error( array( 'message' => 'Dữ liệu gửi lên chưa đúng.' ) );
	}
	$s      = static fn ( $v, int $max ) => mb_substr( sanitize_textarea_field( (string) $v ), 0, $max );
	$phases = array();
	foreach ( array_slice( (array) ( $in['phases'] ?? array() ), 0, 8 ) as $p ) {
		$phases[] = array(
			'name'       => $s( $p['name'] ?? '', 120 ),
			'plan_sec'   => absint( $p['plan_sec'] ?? 0 ),
			'actual_sec' => absint( $p['actual_sec'] ?? 0 ),
			'text'       => $s( $p['text'] ?? '', 8000 ),
		);
	}
	$body = array(
		'subject'   => sanitize_title( (string) ( $in['subject'] ?? '' ) ),
		'grade'     => absint( $in['grade'] ?? 0 ),
		'age'       => $s( $in['age'] ?? '', 60 ), // 26/12/2026: mầm non (VD mẫu giáo 3–4 tuổi)
		'title'     => $s( $in['title'] ?? '', 160 ),
		'teach_min' => absint( $in['teach_min'] ?? 30 ),
		'yccd'      => array_map( static fn ( $y ) => $s( $y, 600 ), array_slice( (array) ( $in['yccd'] ?? array() ), 0, 3 ) ),
		'plan'      => $s( $in['plan'] ?? '', 4000 ),
		'phases'    => $phases,
		'cards'     => array_map( static fn ( $c ) => $s( $c, 200 ), array_slice( (array) ( $in['cards'] ?? array() ), 0, 3 ) ),
		'source'    => 'speech' === ( $in['source'] ?? '' ) ? 'speech' : 'typed',
	);
	$res = ( new CVC_Api_Client( null, 170 ) )->post( '/api/teaching-practice/review', $body, $token );
	if ( empty( $res['ok'] ) ) {
		wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ) );
	}
	wp_send_json_success( (array) ( $res['data']['data'] ?? array() ) );
}

// 22/12/2026: "Video tập giảng của tôi" – video nằm trong Google Drive của người ôn (trình duyệt tải thẳng lên Drive, scope drive.file);
// site chỉ ghi mã file + đường dẫn. Xoá ở đây không xoá file trên Drive.
add_action( 'wp_ajax_cvc_tp_videos', 'cvc_tp_videos' );
add_action( 'wp_ajax_nopriv_cvc_tp_videos', 'cvc_tp_videos' );
function cvc_tp_videos(): void {
	nocache_headers();
	if ( ! check_ajax_referer( 'cvc_tp_review', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn – hãy tải lại trang.' ) );
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_send_json_error( array( 'code' => 'login', 'message' => 'Đăng nhập để lưu danh sách video tập giảng.', 'login' => cvc_login_url( cvc_tp_url() ) ) );
	}
	$op  = sanitize_key( (string) ( $_POST['op'] ?? 'list' ) );
	$api = new CVC_Api_Client( null, 15 );
	if ( 'save' === $op ) {
		$in    = json_decode( (string) wp_unslash( $_POST['payload'] ?? '' ), true );
		$in    = is_array( $in ) ? $in : array();
		$marks = array();
		foreach ( array_slice( (array) ( $in['marks'] ?? array() ), 0, 40 ) as $m ) {
			$marks[] = array( 't' => (float) ( $m['t'] ?? 0 ), 'label' => mb_substr( sanitize_text_field( (string) ( $m['label'] ?? '' ) ), 0, 200 ) );
		}
		$res = $api->post(
			'/api/teaching-practice/videos',
			array(
				'drive_file_id' => preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $in['drive_file_id'] ?? '' ) ),
				'web_link'      => esc_url_raw( (string) ( $in['web_link'] ?? '' ) ),
				'title'         => mb_substr( sanitize_text_field( (string) ( $in['title'] ?? '' ) ), 0, 160 ),
				'subject'       => sanitize_title( (string) ( $in['subject'] ?? '' ) ),
				'grade'         => absint( $in['grade'] ?? 0 ) ?: null,
				'size_bytes'    => absint( $in['size_bytes'] ?? 0 ),
				'duration_sec'  => absint( $in['duration_sec'] ?? 0 ),
				'marks'         => $marks,
			),
			$token
		);
	} elseif ( 'del' === $op ) {
		$res = $api->delete( '/api/teaching-practice/videos/' . absint( $_POST['id'] ?? 0 ), $token );
	} else {
		$res = $api->get( '/api/teaching-practice/videos', array(), $token );
	}
	empty( $res['ok'] ) ? wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ) ) : wp_send_json_success( $res['data']['data'] ?? array() );
}
