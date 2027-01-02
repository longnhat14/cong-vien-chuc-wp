<?php
/**
 * Trang chi tiết tuyển dụng v4 (18/10/2026) - thiết kế congvienchuc-chi-tiet-tuyen-dung-v4.
 *
 *  - /tuyen-dung/{slug}/            trang thông báo (tổng) - template-recruitment-detail.php
 *  - /tuyen-dung/vi-tri/{slug}/     trang cơ hội của TỪNG vị trí (cùng template, chế độ vị trí) - SEO + lọc theo vị trí
 *  - /tuyen-dung/vi-tri/            danh sách cơ hội theo vị trí (template-recruitment-positions.php)
 *  - Điểm xác minh: chỉ hiện điểm / mức / nhãn từ API (phân rã tiêu chí chỉ ở backend quản trị).
 *  - AJAX công khai `cvc_rd_search`: tìm trong văn bản trích xuất của tệp gốc (API recruitments/{slug}/text-search).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_position_url( string $slug ): string {
	return home_url( '/tuyen-dung/vi-tri/' . rawurlencode( $slug ) . '/' );
}

function cvc_positions_url( int $paged = 1 ): string {
	return home_url( '/tuyen-dung/vi-tri/' . ( $paged > 1 ? 'page/' . $paged . '/' : '' ) );
}

function cvc_rd_is_page(): bool {
	return in_array( (string) get_query_var( 'cvc_page' ), array( 'recruitment-detail', 'recruitment-position', 'recruitment-positions' ), true );
}

add_action( 'wp_enqueue_scripts', 'cvc_rd_assets', 55 );

function cvc_rd_assets(): void {
	if ( ! cvc_rd_is_page() ) {
		return;
	}
	$css = get_theme_file_path( '/assets/css/recruitment-detail.css' );
	$js  = get_theme_file_path( '/assets/js/recruitment-detail.js' );
	wp_enqueue_style( 'cvc-rd', get_theme_file_uri( '/assets/css/recruitment-detail.css' ), array(), (string) filemtime( $css ) );
	wp_enqueue_script( 'cvc-rd', get_theme_file_uri( '/assets/js/recruitment-detail.js' ), array(), (string) filemtime( $js ), true );
	wp_add_inline_script( 'cvc-rd', 'window.CVC_RD=' . wp_json_encode( array( 'ajax' => admin_url( 'admin-ajax.php' ) ) ) . ';', 'before' );
}

/** Mức điểm xác minh -> lớp màu + mô tả ngắn (không phải xác suất pháp lý). */
function cvc_rd_verify_view( ?array $v ): array {
	if ( ! $v ) {
		return array( 'class' => 'is-low', 'score' => null, 'label' => 'Chưa tính điểm xác minh', 'copy' => 'Hệ thống chưa đánh giá bằng chứng của thông báo này. Hãy đối chiếu văn bản gốc trước khi nộp hồ sơ.' );
	}
	$map  = array( 'high' => 'is-high', 'good' => 'is-good', 'partial' => 'is-mid', 'low' => 'is-low', 'conflict' => 'is-conflict' );
	$copy = array(
		'high'     => 'Có nguồn chính thức, tệp gốc và trích dẫn cho các dữ kiện quan trọng; đã được người duyệt đối chiếu. Vẫn cần đọc điều kiện trong văn bản gốc.',
		'good'     => 'Phần lớn dữ kiện có nguồn và trích dẫn; một số mục còn thiếu bằng chứng hoặc chưa được người duyệt đối chiếu.',
		'partial'  => 'Mới có một phần bằng chứng. Đối chiếu kỹ hạn nộp, chỉ tiêu và điều kiện với văn bản của cơ quan tuyển dụng.',
		'low'      => 'Chưa đủ bằng chứng để dựa vào khi quyết định nộp hồ sơ — hãy liên hệ cơ quan tuyển dụng để xác nhận.',
		'conflict' => 'Các nguồn đang có dữ kiện mâu thuẫn (ngày hoặc chỉ tiêu) chưa được xử lý. Không dựa vào số liệu trên trang cho tới khi có xác nhận.',
	);

	return array( 'class' => $map[ $v['level'] ] ?? 'is-low', 'score' => (int) $v['score'], 'label' => (string) $v['label'], 'copy' => $copy[ $v['level'] ] ?? '' );
}

/**
 * Slug từ URL: chỉ a-z 0-9 '-' (không dùng sanitize_title() vì nó cắt chuỗi còn 200 ký tự -> slug vị trí dài bị 404).
 */
function cvc_rd_slug( string $raw ): string {
	return strtolower( (string) preg_replace( '/[^A-Za-z0-9\-]/', '', rawurldecode( $raw ) ) );
}

/**
 * Vị trí cụ thể (không phải vị trí chung "Các vị trí việc làm theo thông báo", "Công chức"...) - chỉ vị trí
 * cụ thể mới có JobPosting / trang riêng trên Google (19/10/2026).
 *
 * @return array<int, array>
 */
function cvc_rd_specific_positions( array $positions ): array {
	return array_values( array_filter( $positions, static fn ( $p ) => is_array( $p ) && empty( $p['is_generic'] ) && ! empty( $p['name'] ) ) );
}

/** JobPosting cho TRANG VỊ TRÍ (mỗi trang 1 việc làm - đúng khuyến nghị dữ liệu có cấu trúc). */
function cvc_rd_position_jsonld( array $rec, array $pos, string $url ): ?array {
	$agency = is_array( $rec['agency'] ?? null ) ? $rec['agency'] : null;
	if ( ! $agency || empty( $agency['name'] ) || empty( $pos['name'] ) ) {
		return null;
	}
	$dates = (array) ( $rec['dates'] ?? array() );
	$desc  = array_filter(
		array(
			'Vị trí ' . $pos['name'] . ' - ' . $agency['name'] . '.',
			! empty( $pos['quantity'] ) ? 'Chỉ tiêu: ' . (int) $pos['quantity'] . '.' : '',
			! empty( $pos['education_level'] ) ? 'Trình độ: ' . $pos['education_level'] . '.' : '',
			! empty( $pos['major_requirements'] ) ? 'Chuyên ngành: ' . $pos['major_requirements'] . '.' : '',
			! empty( $pos['job_description'] ) ? (string) $pos['job_description'] : '',
			! empty( $pos['requirements'] ) ? 'Yêu cầu: ' . $pos['requirements'] : '',
			(string) ( $rec['summary'] ?? '' ),
		)
	);
	$s = array(
		'@context'           => 'https://schema.org',
		'@type'              => 'JobPosting',
		'title'              => (string) $pos['name'],
		'description'        => implode( ' ', $desc ),
		'url'                => $url,
		'hiringOrganization' => array( '@type' => 'Organization', 'name' => (string) $agency['name'] ),
		'employmentType'     => (string) ( $pos['employment_type_schema'] ?? 'FULL_TIME' ),
	);
	if ( ! empty( $pos['quantity'] ) ) {
		$s['totalJobOpenings'] = (int) $pos['quantity'];
	}
	// datePosted là trường bắt buộc: ngày ban hành, không có thì ngày đăng trên hệ thống.
	$posted = (string) ( $dates['announcement_date'] ?? '' ) ?: (string) ( $dates['published_at'] ?? '' );
	if ( '' !== $posted ) {
		$s['datePosted'] = $posted;
	}
	if ( ! empty( $dates['application_deadline'] ) ) {
		$s['validThrough'] = (string) $dates['application_deadline'] . 'T23:59:59+07:00';
	}
	if ( ! empty( $pos['code'] ) ) {
		$s['identifier'] = array( '@type' => 'PropertyValue', 'name' => (string) $agency['name'], 'value' => (string) $pos['code'] );
	}
	$prov = (string) ( $rec['province']['name'] ?? '' );
	if ( '' !== $prov ) {
		$s['jobLocation'] = array(
			'@type'   => 'Place',
			'address' => cvc_job_postal_address( $rec ),
		);
	}

	return $s;
}

/* ------------------------------------------------------------------
 * AJAX: tìm trong văn bản trích xuất (công khai, chỉ đọc)
 * ------------------------------------------------------------------ */
add_action( 'wp_ajax_cvc_rd_search', 'cvc_rd_ajax_search' );
add_action( 'wp_ajax_nopriv_cvc_rd_search', 'cvc_rd_ajax_search' );

function cvc_rd_ajax_search(): void {
	$slug = sanitize_title( wp_unslash( $_GET['slug'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$q    = mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ), 0, 80 ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $slug || mb_strlen( $q ) < 2 ) {
		wp_send_json_error( array( 'message' => 'Nhập ít nhất 2 ký tự.' ), 400 );
	}
	$res = ( new CVC_Api_Client( null, 15 ) )->get( '/api/recruitments/' . rawurlencode( $slug ) . '/text-search', array( 'q' => $q ) );
	if ( ! $res['ok'] ) {
		wp_send_json_error( array( 'message' => 'Không tìm được lúc này, vui lòng thử lại.' ), (int) ( $res['status'] ?? 500 ) ?: 500 );
	}
	$d = (array) ( $res['data']['data'] ?? array() );
	ob_start();
	if ( 0 === (int) ( $d['sources'] ?? 0 ) ) {
		echo '<p class="rd-note">Văn bản của thông báo này chưa có nội dung trích xuất để tìm (tệp là bản chụp). Hãy mở tệp gốc để đọc.</p>';
	} elseif ( empty( $d['hits'] ) ) {
		echo '<p class="rd-note">Không thấy “' . esc_html( $q ) . '” trong ' . (int) $d['sources'] . ' nguồn văn bản đã trích xuất.</p>';
	} else {
		echo '<p class="rd-result">Tìm thấy <b>' . (int) $d['count'] . '</b> kết quả cho “' . esc_html( $q ) . '”' . ( (int) $d['count'] > count( $d['hits'] ) ? ' — hiện ' . count( $d['hits'] ) . ' đoạn đầu' : '' ) . '.</p><ol class="rd-hits">';
		foreach ( (array) $d['hits'] as $h ) {
			$dl = ! empty( $h['download_url'] ) ? (string) $h['download_url'] . ( 'pdf' === ( $h['extension'] ?? '' ) ? '?inline=1' : '' ) : '';
			echo '<li><p>' . esc_html( (string) $h['before'] ) . '<mark>' . esc_html( (string) $h['match'] ) . '</mark>' . esc_html( (string) $h['after'] ) . '</p><small>Nguồn: '
				. ( '' !== $dl ? '<a href="' . esc_url( $dl ) . '" target="_blank" rel="noopener nofollow">' . esc_html( (string) $h['source'] ) . ' ↗</a>' : esc_html( (string) $h['source'] ) ) . '</small></li>';
		}
		echo '</ol><p class="rd-note">Văn bản trích xuất tự động từ tệp gốc, có thể sai chính tả hoặc mất định dạng bảng — đối chiếu tệp gốc khi dùng.</p>';
	}
	wp_send_json_success( array( 'html' => (string) ob_get_clean() ) );
}

/* ------------------------------------------------------------------
 * Hàm dựng dùng chung cho template chi tiết / vị trí / danh sách vị trí
 * ------------------------------------------------------------------ */

/** Trang trạng thái lỗi (404 / 503) giữ header/footer chung của site. */
function cvc_rd_render_state( int $status, string $title, string $message ): void {
	status_header( $status );
	if ( 503 === $status ) {
		header( 'Retry-After: 60' );
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'cvc: API tạm thời lỗi' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}
	cvc_seo_set_noindex();
	cvc_seo_set_title( $title );
	get_header();
	?>
	<main id="main" class="rd">
		<div class="rd-wrap rd-state">
			<p class="rd-eyebrow"><?php echo 503 === $status ? 'Tạm thời gián đoạn' : 'Không tìm thấy'; ?></p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $message ); ?></p>
			<p class="rd-actions">
				<?php if ( 503 === $status ) : ?><a class="rd-btn is-primary" href="<?php echo esc_url( (string) home_url( add_query_arg( array() ) ) ); ?>">Tải lại trang</a><?php endif; ?>
				<a class="rd-btn" href="<?php echo esc_url( cvc_positions_url() ); ?>">Tìm theo vị trí</a>
				<a class="rd-btn" href="<?php echo esc_url( cvc_recruitments_url() ); ?>">Tất cả tin tuyển dụng</a>
			</p>
		</div>
	</main>
	<?php
	get_footer();
}

/** Dòng văn bản có nhắc tới vị trí (theo tên, hoặc mã vị trí dạng VT01). */
function cvc_rd_mentions( string $line, array $pos ): bool {
	$hay  = mb_strtolower( preg_replace( '/\s+/u', ' ', $line ) ?? '', 'UTF-8' );
	$name = mb_strtolower( trim( (string) ( $pos['name'] ?? '' ) ), 'UTF-8' );
	if ( mb_strlen( $name ) >= 6 && false !== mb_strpos( $hay, $name ) ) {
		return true;
	}
	$code = trim( (string) ( $pos['code'] ?? '' ) );

	return mb_strlen( $code ) >= 3 && 1 === preg_match( '/(?<![\p{L}\d])' . preg_quote( mb_strtolower( $code, 'UTF-8' ), '/' ) . '(?![\p{L}\d])/u', $hay );
}

/** Số ngày còn lại tới hết hạn (giờ Việt Nam); null nếu không có ngày. */
function cvc_rd_days_left( string $date ): ?int {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return null;
	}
	$tz    = new DateTimeZone( 'Asia/Ho_Chi_Minh' );
	$today = new DateTimeImmutable( 'today', $tz );
	$end   = new DateTimeImmutable( $date, $tz );

	return (int) $today->diff( $end )->format( '%r%a' );
}

/** Cảnh báo công khai của điểm xác minh -> câu cho người đọc. */
function cvc_rd_warning_text( string $key ): string {
	$map = array(
		'missing_deadline'    => 'Chưa xác định được hạn nộp hồ sơ từ văn bản.',
		'deadline_unverified' => 'Hạn nộp chưa có trích dẫn từ văn bản gốc — đối chiếu trước khi nộp.',
		'secondary_source'    => 'Tin lấy từ nguồn thứ cấp, chưa thấy trên cổng thông tin của cơ quan.',
		'no_original_file'    => 'Chưa lưu được tệp văn bản gốc kèm thông báo.',
		'stale_check'         => 'Nguồn chưa được kiểm tra lại gần đây.',
	);

	return $map[ $key ] ?? '';
}

/** Nhãn định dạng tệp. */
function cvc_rd_ext( string $ext ): array {
	$ext = strtolower( $ext );
	$cls = in_array( $ext, array( 'pdf' ), true ) ? 'is-pdf' : ( in_array( $ext, array( 'doc', 'docx', 'odt', 'rtf' ), true ) ? 'is-doc' : ( in_array( $ext, array( 'xls', 'xlsx', 'ods', 'csv' ), true ) ? 'is-xls' : ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp', 'gif', 'heic' ), true ) ? 'is-img' : 'is-other' ) ) );

	return array( 'label' => '' !== $ext ? strtoupper( $ext ) : 'TỆP', 'class' => $cls );
}

/** Nhóm hiển thị của 1 vị trí: cấp (biểu chỉ tiêu) hoặc loại tuyển dụng. */
function cvc_rd_pos_group( array $p ): string {
	$lv = trim( (string) ( $p['level'] ?? '' ) );

	return '' !== $lv ? $lv : trim( (string) ( $p['employment_type_label'] ?? '' ) );
}

/** Rút gọn chữ theo ký tự (không cắt giữa từ). */
function cvc_rd_clip( string $text, int $len ): string {
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) ?? '' );
	if ( mb_strlen( $text ) <= $len ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $len );
	$sp  = mb_strrpos( $cut, ' ' );

	return rtrim( false !== $sp && $sp > $len * 0.6 ? mb_substr( $cut, 0, $sp ) : $cut, ' ,.;:' ) . '…';
}

/* ------------------------------------------------------------------
 * 18/10/2026: số người đã xem + tin tuyển dụng gần bạn (theo IP / tỉnh tự chọn).
 * Trang được lưu đệm (LiteSpeed) nên phần này nạp bằng AJAX công khai `cvc_rd_ctx`.
 * WordPress gửi kèm IP thật của người xem cho API (X-CVC-Client-IP); API không lưu IP.
 * ------------------------------------------------------------------ */
add_action( 'wp_ajax_cvc_rd_ctx', 'cvc_rd_ajax_ctx' );
add_action( 'wp_ajax_nopriv_cvc_rd_ctx', 'cvc_rd_ajax_ctx' );

function cvc_rd_ajax_ctx(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$id   = absint( $_POST['id'] ?? 0 );
	$vid  = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) wp_unslash( $_POST['vid'] ?? '' ) );
	$tinh = sanitize_title( wp_unslash( (string) ( $_POST['tinh'] ?? '' ) ) );
	$view = ! empty( $_POST['view'] );
	// phpcs:enable
	nocache_headers();
	$out = array( 'viewers' => null, 'near_html' => '' );
	$api = new CVC_Api_Client( null, 8 );
	if ( $id > 0 && $view ) {
		// 11/12/2026: kèm token đăng nhập -> API ghi "tin đã xem" của tài khoản (email nhắc tin quan tâm sắp hết hạn).
		$r = $api->post( '/api/recruitments/' . $id . '/view', array_filter( array( 'vid' => strlen( $vid ) >= 8 ? substr( $vid, 0, 64 ) : null ) ), function_exists( 'cvc_auth_token' ) ? ( cvc_auth_token() ?: null ) : null );
		if ( $r['ok'] ) {
			$out['viewers'] = (int) ( $r['data']['data']['viewers'] ?? 0 );
		}
	}
	$n = $api->get( '/api/recruitments/nearby', array_filter( array( 'province' => $tinh, 'exclude' => $id ?: null, 'limit' => 5 ) ) );
	if ( $n['ok'] ) {
		$out['near_html'] = cvc_rd_near_html( (array) ( $n['data']['data'] ?? array() ), $id > 0 );
	}
	wp_send_json_success( $out );
}

function cvc_rd_near_html( array $d, bool $detail ): string {
	$prov  = is_array( $d['province'] ?? null ) ? $d['province'] : null;
	$items = (array) ( $d['items'] ?? array() );
	$opts  = '<option value="">— Chọn tỉnh / thành —</option>';
	foreach ( (array) ( $d['provinces'] ?? array() ) as $p ) {
		$opts .= '<option value="' . esc_attr( (string) $p['slug'] ) . '"' . selected( $prov['slug'] ?? '', (string) $p['slug'], false ) . '>' . esc_html( (string) $p['name'] ) . '</option>';
	}
	$select = '<label class="rd-near-pick"><span>' . ( $prov ? 'Không đúng nơi bạn ở?' : 'Chọn nơi bạn muốn làm việc:' ) . '</span><select data-rd-tinh aria-label="Chọn tỉnh / thành">' . $opts . '</select></label>';
	ob_start();
	if ( ! $prov ) {
		echo '<p class="rd-small rd-muted">Chưa xác định được tỉnh/thành của bạn từ kết nối mạng.</p>' . $select; // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		$src = 'chosen' === ( $d['source'] ?? '' ) ? 'bạn đã chọn' : 'ước tính theo kết nối mạng';
		echo '<p class="rd-near-where"><b>' . esc_html( (string) $prov['name'] ) . '</b><small>' . esc_html( $src ) . '</small></p>';
		if ( ! $items ) {
			echo '<p class="rd-small rd-muted">Chưa có tin ' . ( $detail ? 'khác ' : '' ) . 'đang nhận hồ sơ tại ' . esc_html( (string) $prov['name'] ) . '.</p>';
		} else {
			echo '<ul class="rd-near-list">';
			foreach ( $items as $it ) {
				$st   = (array) ( $it['status'] ?? array() );
				$meta = array_filter( array( (string) ( $it['agency'] ?? '' ), (string) ( $st['label'] ?? '' ), ! empty( $it['viewers'] ) ? (int) $it['viewers'] . ' người đã xem' : '' ) );
				echo '<li><a href="' . esc_url( cvc_recruitment_url( (string) $it['slug'] ) ) . '">' . esc_html( cvc_rd_clip( (string) $it['title'], 95 ) ) . '</a><small>' . esc_html( implode( ' · ', $meta ) ) . '</small></li>';
			}
			echo '</ul>';
			echo '<p class="rd-near-more"><a href="' . esc_url( add_query_arg( array( 'tinh' => $prov['slug'], 'con-han' => 1 ), cvc_positions_url() ) ) . '">Xem vị trí đang tuyển tại ' . esc_html( (string) $prov['name'] ) . ' (' . (int) ( $d['total'] ?? 0 ) . ' thông báo) →</a></p>';
		}
		echo $select; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '<p class="rd-near-note">Vị trí ước tính từ IP bằng dữ liệu <a href="https://db-ip.com" target="_blank" rel="noopener nofollow">DB-IP</a>; hệ thống không lưu địa chỉ IP của bạn.</p>';

	return (string) ob_get_clean();
}

/**
 * Thẻ đề lớn (tên đề + số câu/phút). Từ 29/12/2026 danh sách bộ đề trên trang tin KHÔNG dùng thẻ này nữa mà dùng ô số
 * cvc_rd_exam_tiles()/cvc_rd_exam_chips(); thẻ chỉ còn ở ô chọn vị trí kiểu cũ (rd-pick2, lẫn sách/neo) và "Đề luyện chung"
 * (các đề khác tên nhau, không phải một bộ đánh số).
 */
function cvc_rd_exam_tile( string $url, string $title, string $meta = '', int $i = 0, string $kind = 'exam', bool $fit = false ): string {
	return '<a class="rd-etile is-' . esc_attr( $kind ) . ( $fit ? ' is-fit' : '' ) . '" href="' . esc_url( $url ) . '" style="--i:' . (int) $i . '">'
		. ( $fit ? '<em class="rd-pick2-fit">Đúng vị trí</em>' : '' )
		. '<b>' . esc_html( $title ) . '</b>' . ( '' !== $meta ? '<small>' . ( 'room' === $kind ? '🔒 ' : '' ) . esc_html( $meta ) . '</small>' : '' ) . '</a>';
}

/**
 * Số đề hiện trên ô: "Đề 3", "(Đề 3)", "Đề số 3", "Đề viết số 3", "Đề phủ 3/11" -> 3; không có thì 0.
 */
function cvc_rd_exam_no( string $title ): int {
	return preg_match( '/Đề(?:\s+(?:phủ|số|viết số|luyện thi giảng))?\s*(\d+)\b/u', $title, $m ) ? (int) $m[1] : 0;
}

/**
 * Danh sách đề của API (slug, title, total_questions, duration_minutes) -> ô số đề.
 * 29/12/2026 (anh Nhật: "các đề tiếng Anh cũng hiện các biểu tượng số đề ... phải đồng nhất", áp mọi tin cũ và sau này):
 * MỌI danh sách đề trên trang tin (Phần I, thi thử 2 phần, Phần II ngoại ngữ, đề theo danh mục, đề vòng 2…) in bằng
 * ô số cvc_rd_exam_chips() như "Ôn phủ toàn bộ luật vòng 1"; tên đầy đủ + số câu/phút nằm ở title/aria-label của ô.
 * Hàm giữ tên cũ để mọi nơi đang gọi tự đổi theo. $label: tên hiển thị khác tên đề (dùng cho title của ô).
 */
function cvc_rd_exam_tiles( array $exams, string $extra_class = '', ?callable $label = null, string $meta_suffix = '' ): string {
	$items = array();
	foreach ( array_values( $exams ) as $e ) {
		if ( ! is_array( $e ) || empty( $e['slug'] ) ) {
			continue;
		}
		$t       = $label ? (string) $label( $e ) : (string) ( $e['title'] ?? '' );
		$t       = '' !== $t ? $t : (string) ( $e['title'] ?? '' );
		$meta    = implode( ' · ', array_filter( array( ! empty( $e['total_questions'] ) ? (int) $e['total_questions'] . ' câu' : '', ! empty( $e['duration_minutes'] ) ? (int) $e['duration_minutes'] . ' phút' : '', $meta_suffix ) ) );
		$items[] = array(
			'u' => cvc_exam_url( (string) $e['slug'] ),
			't' => $t . ( '' !== $meta ? ' · ' . $meta : '' ),
			'n' => cvc_rd_exam_no( (string) ( $e['title'] ?? '' ) ) ?: cvc_rd_exam_no( $t ),
		);
	}
	return cvc_rd_exam_chips( $items, $extra_class );
}

/**
 * Ô số đề: $items = [ ['u' => url, 't' => tên đầy đủ (title + aria-label), 'n' => số, 'attr' => thuộc tính thêm] ].
 * Số thiếu (0) hoặc trùng trong cùng hàng -> đánh lại 1, 2, 3… theo thứ tự; đủ số thì xếp tăng dần theo số đề.
 */
function cvc_rd_exam_chips( array $items, string $extra_class = '' ): string {
	$items = array_values( $items );
	$nums  = array_map( static fn ( $it ) => (int) ( $it['n'] ?? 0 ), $items );
	$renum = in_array( 0, $nums, true ) || count( array_unique( $nums ) ) !== count( $nums );
	if ( ! $renum ) { // API có thể trả 1, 10, 2, 3… (xếp theo chữ) -> xếp lại theo số đề.
		array_multisort( $nums, SORT_NUMERIC, $items );
	}
	$out   = '';
	foreach ( $items as $i => $it ) {
		$n    = $renum ? $i + 1 : $nums[ $i ];
		$t    = (string) ( $it['t'] ?? '' );
		$out .= '<a href="' . esc_url( (string) $it['u'] ) . '"' . ( '' !== $t ? ' title="' . esc_attr( $t ) . '" aria-label="' . esc_attr( $t ) . '"' : '' ) . ( ! empty( $it['attr'] ) ? ' ' . $it['attr'] : '' ) . '>' . (int) $n . '</a>';
	}
	return '' === $out ? '' : '<div class="rd-pe-chips' . ( '' !== $extra_class ? ' ' . esc_attr( $extra_class ) : '' ) . '">' . $out . '</div>';
}

/** Dòng đầu hàng ô số: "N đề · 60 câu · 60 phút" (số câu/phút lấy từ đề đầu). */
function cvc_rd_exam_count_line( array $exams, string $tail = '' ): string {
	$exams = array_values( array_filter( $exams, static fn ( $e ) => is_array( $e ) && ! empty( $e['slug'] ) ) );
	if ( ! $exams ) {
		return '';
	}
	$e = $exams[0];
	return implode( ' · ', array_filter( array( count( $exams ) . ' đề', ! empty( $e['total_questions'] ) ? (int) $e['total_questions'] . ' câu' : '', ! empty( $e['duration_minutes'] ) ? (int) $e['duration_minutes'] . ' phút' : '', $tail ) ) );
}

/**
 * 27/12/2026: các hàng "Ôn phủ toàn bộ luật vòng 1" (ô số đề) – dùng chung cho nhóm đề theo tin (RP) và khối cấp tin.
 * Giáo viên (bộ ngành GD): nhãn "Pháp luật ngành giáo dục" / "Pháp luật viên chức" + dòng nhắc NĐ 93/2026 Điều 7
 * (anh Nhật chọn "Sửa nhãn phần thi tin giáo viên": không gọi bộ pháp luật viên chức là "Kiến thức chung" để khỏi hiểu nhầm).
 *
 * @param array<int, array<string, mixed>> $sectors bộ ngành (scope, name, articles, exams)
 * @param array<string, mixed>             $common  bộ chung (có thể rỗng)
 */
function cvc_rd_cover_rows( array $sectors, array $common, array $books = array() ): void {
	// 02/01/2027 (anh Nhật, tin Sầm Sơn #5873 "không có biểu tượng sách ở gần các câu hỏi trắc nghiệm"): nút sách ở mỗi hàng –
	// phần ngành = sổ tay ngành khớp tên bộ (VD "Đầu tư xây dựng – Quản lý dự án" -> sổ tay QLDA), phần chung = sổ tay vòng 1.
	$books = $books ? $books : (array) ( $GLOBALS['cvc_rd_ts_books'] ?? array() );
	$sectors = array_values( array_filter( $sectors, static fn ( $x ) => is_array( $x ) && ! empty( $x['exams'] ) ) );
	$gd      = (bool) array_filter( $sectors, static fn ( $x ) => 'GD' === (string) ( $x['scope'] ?? '' ) );
	$rows    = array();
	foreach ( $sectors as $x ) {
		$rows[] = 'GD' === (string) ( $x['scope'] ?? '' )
			? array( 'Pháp luật ngành giáo dục', 'phần lớn câu của Phần I – Kiến thức chung', $x )
			: array( 'Phần ngành · ' . (string) ( $x['name'] ?? '' ), '', $x );
	}
	if ( ! empty( $common['exams'] ) ) {
		$rows[] = $gd
			? array( 'Pháp luật viên chức', 'Luật Viên chức, tuyển dụng… – đối chiếu danh mục ôn tập chính thức của kỳ thi', $common )
			: array( 'Phần chung · Kiến thức chung', '', $common );
	}
	if ( ! $rows ) {
		return;
	}
	?>
	<div class="rd-pe-cover">
		<?php foreach ( $rows as $row ) : ?>
			<?php list( $lbl, $sub, $cs ) = $row; ?>
			<div class="rd-pe-cover-row">
				<?php
				$cv_bk = null;
				if ( $books && function_exists( 'cvc_ts_book_for' ) ) {
					$cv_bk = $cs === $common ? cvc_ts_book_for( $books, '', '', 1 ) : ( cvc_ts_book_for( $books, (string) ( $cs['name'] ?? '' ) . ' ' . (string) ( $cs['scope'] ?? '' ), '', 2 ) ?? cvc_ts_book_for( $books, '', '', 1 ) );
				}
				?>
				<p><b><?php echo esc_html( $lbl ); ?></b><?php echo $cv_bk ? cvc_ts_book_btn( $cv_bk ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?> <small><?php echo esc_html( count( (array) $cs['exams'] ) . ' đề · ' . number_format( (int) ( $cs['articles'] ?? 0 ), 0, ',', '.' ) . ' Điều' . ( '' !== $sub ? ' · ' . $sub : '' ) ); ?></small></p>
				<?php echo cvc_rd_exam_chips( array_map( static fn ( $e, $ei ) => array( 'u' => cvc_exam_url( (string) ( $e['slug'] ?? '' ) ), 't' => (string) ( $e['title'] ?? '' ), 'n' => $ei + 1 ), array_values( (array) $cs['exams'] ), array_keys( array_values( (array) $cs['exams'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		<?php endforeach; ?>
		<?php if ( $gd ) : ?>
			<p class="rd-pe-cover-note">Nếu kỳ này là <b>thi tuyển</b>: Vòng 1 trắc nghiệm trên máy gồm Phần I – Kiến thức chung (60 câu, 60 phút) và Phần II – Ngoại ngữ (30 câu, 30 phút, nếu vị trí yêu cầu). Phải đúng <b>từ 50% số câu ở từng phần</b> mới được thi vòng 2 – không ôn bỏ phần nào. Căn cứ: <a href="<?php echo esc_url( cvc_legal_document_url( 'nghi-dinh-so-932026nd-cp-ngay-3132026-cua-chinh-phu' ) ); ?>">Nghị định 93/2026/NĐ-CP, Điều 7</a>.</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * 27/12/2026 (anh Nhật: "tất cả các tin tuyển dụng nếu có trắc nghiệm tạo giống thế này" – tin Mỹ Đức):
 * khối "Ôn phủ toàn bộ luật vòng 1" cấp tin, cho tin chưa có đề theo tin (RP) hoặc nhóm RP chưa có bộ phủ.
 * Dữ liệu: law_coverage của API (bộ chung + bộ ngành tin đã gắn; tự gắn hằng giờ bằng exams:general-link-new).
 *
 * @param array<string, mixed> $cov
 */
function cvc_rd_render_law_coverage( array $cov ): void {
	$sectors = array_values( array_filter( (array) ( $cov['sectors'] ?? array() ), 'is_array' ) );
	$common  = (array) ( $cov['common'] ?? array() );
	if ( ! $sectors && empty( $common['exams'] ) ) {
		return;
	}
	$n = array_sum( array_map( static fn ( $x ) => count( (array) ( $x['exams'] ?? array() ) ), $sectors ) ) + count( (array) ( $common['exams'] ?? array() ) );
	?>
	<section class="rd-card" id="on-phu-luat" aria-labelledby="rd-cover-h">
		<div class="rd-card-head"><h2 id="rd-cover-h"><span class="rd-ico" aria-hidden="true">✎</span>Ôn phủ toàn bộ luật vòng 1</h2></div>
		<div class="rd-card-body">
			<p class="rd-kindline"><span class="rd-kind is-ref">Tham khảo – do Công Viên Chức biên soạn</span> Bộ đề dùng chung theo nhóm ngành của tin; không phải đề của Hội đồng tuyển dụng.</p>
			<div class="rd-block rd-pe-group">
				<p class="rd-pe-sub is-cover"><b><?php echo (int) $n; ?> đề</b> <small>làm hết các đề dưới đây là đã gặp mọi Điều có câu hỏi ít nhất một lần; không câu nào lặp lại trong bộ</small></p>
				<?php cvc_rd_cover_rows( $sectors, $common ); ?>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Đề trắc nghiệm cá nhân hóa theo tin (20/10/2026): nhóm vị trí → đề RP + văn bản dùng để dựng đề.
 * Trang vị trí: đưa nhóm chứa vị trí đang xem lên đầu.
 *
 * @param array<int, array<string, mixed>> $groups
 */
function cvc_rd_render_personal_exams( array $groups, string $focus_position = '', string $track_label = '', array $pricing = array(), int $recruitment_id = 0, array $predicted = array(), array $lang_exempt = array() ): void {
	if ( empty( $groups ) ) {
		return;
	}
	// Tên vị trí trong API bị cắt ~120 ký tự -> so khớp theo 100 ký tự đầu.
	$head = mb_substr( trim( $focus_position ), 0, 100 );
	$has  = static function ( array $g ) use ( $head ): bool {
		if ( '' === $head ) {
			return false;
		}
		foreach ( (array) ( $g['positions'] ?? array() ) as $p ) {
			if ( 0 === strpos( (string) $p, $head ) ) {
				return true;
			}
		}
		return false;
	};
	if ( '' !== $head ) {
		usort( $groups, static fn ( $a, $b ) => ( $has( $a ) ? 0 : 1 ) <=> ( $has( $b ) ? 0 : 1 ) );
	}
	$total = array_sum( array_map( static fn ( $g ) => count( (array) ( $g['exams'] ?? array() ) ), $groups ) );
	$set_slugs = function_exists( 'cvc_pdf_set_slugs_for_recruitment' ) ? cvc_pdf_set_slugs_for_recruitment( $recruitment_id ) : array();
	// 29/12/2026: nút sách đọc thử cạnh tên nhóm vị trí (mọi tin có Tủ sách).
	$pe_books = function_exists( 'cvc_ts_books' ) && $recruitment_id > 0 ? (array) ( cvc_ts_books( $recruitment_id )['books'] ?? array() ) : array();
	if ( $pe_books && function_exists( 'cvc_ts_preview_dialog' ) ) {
		add_action( 'wp_footer', 'cvc_ts_preview_dialog', 4 );
	}
	?>
	<section class="rd-card" id="de-rieng" aria-labelledby="rd-pe-h">
		<div class="rd-card-head"><h2 id="rd-pe-h"><span class="rd-ico" aria-hidden="true">✎</span>Đề tham khảo theo tin tuyển dụng</h2></div>
		<div class="rd-card-body">
			<p class="rd-kindline"><span class="rd-kind is-ref">Tham khảo – chưa phải danh mục ôn tập chính thức</span> Công Viên Chức biên soạn theo thông tin tuyển dụng; không phải đề của Hội đồng tuyển dụng.</p>
			<?php if ( $predicted ) : ?>
				<p class="rd-callout is-plain"><span aria-hidden="true">ⓘ</span><span>Các đề này được dựng từ căn cứ của thông báo, trước khi Hội đồng công bố danh mục ôn tập<?php echo isset( $predicted['pct'] ) && null !== $predicted['pct'] ? esc_html( ' (khớp ' . (int) $predicted['pct'] . '% danh mục)' ) : ''; ?>. Nên ưu tiên <a href="#danh-muc-on-tap">đề bám sát danh mục chính thức</a> ở trên.</span></p>
			<?php endif; ?>
			<?php
			// 01/01/2027: tin có khối "Gói ôn thi kỳ này" -> dòng giá trỏ về khối (cùng giá, cùng ngành), không ghi lại bảng giá riêng.
			$pe_to = function_exists( 'cvc_tin_offer_data' ) && $recruitment_id > 0 ? cvc_tin_offer_data( $recruitment_id ) : null;
			$pe_tk = is_array( $pe_to ) && empty( $pe_to['off'] ) && ! empty( $pe_to['places']['tab'] ) ? (array) ( $pe_to['ticket'] ?? array() ) : array();
			?>
			<?php if ( $pe_to && empty( $pe_to['off'] ) && ! empty( $pe_to['places']['tab'] ) && ( ! empty( $pe_to['viewer']['owned'] ) || ! empty( $pe_tk['owned'] ) ) ) : ?>
				<p class="rd-pe-price"><b>Bạn đã mở đủ đề của kỳ này.</b></p>
			<?php elseif ( $pe_tk && ! empty( $pe_tk['ticket_id'] ) && empty( $pe_tk['ended'] ) ) : ?>
				<p class="rd-pe-price"><b>Làm thử <?php echo (int) ( $pricing['preview'] ?? 10 ); ?> câu đầu mỗi đề miễn phí</b> · Mở đủ mọi đề bằng <a href="#goi-ky-nay" data-to-click="tab">Vé kỳ thi này <?php echo esc_html( number_format( (float) ( $pe_tk['price'] ?? 0 ), 0, ',', '.' ) ); ?> ₫</a></p>
			<?php elseif ( ! empty( $pricing['active'] ) && ! empty( $pricing['tin']['exclude_pass'] ) && ! empty( $pricing['tin']['ticket_price'] ) ) : // 31/12/2026: tin có giá riêng – gói 30/90/365 ngày không mở ?>
				<p class="rd-pe-price"><b>Làm thử <?php echo (int) ( $pricing['preview'] ?? 10 ); ?> câu đầu mỗi đề miễn phí</b> · <a href="<?php echo esc_url( ( is_array( $pricing['sector'] ?? null ) && function_exists( 'cvc_pkg_sector_url' ) ? cvc_pkg_sector_url( (string) $pricing['sector']['key'], array( 'rid' => $recruitment_id ) ) : add_query_arg( 'rid', $recruitment_id, home_url( '/goi-on-thi/' ) ) ) . '#goi' ); ?>">Vé kỳ thi này <?php echo esc_html( number_format( (float) $pricing['tin']['ticket_price'], 0, ',', '.' ) ); ?> ₫</a> mở mọi đề và sách của tin đến hết ngày thi (gói 30 / 90 / 365 ngày không áp dụng cho tin này)</p>
			<?php elseif ( ! empty( $pricing['active'] ) ) : ?>
				<p class="rd-pe-price"><b>Làm thử <?php echo (int) ( $pricing['preview'] ?? 10 ); ?> câu đầu mỗi đề miễn phí</b> · Bộ đề của nhóm vị trí <?php echo esc_html( number_format( (float) ( $pricing['prices']['pack'] ?? 0 ), 0, ',', '.' ) ); ?> ₫ · Gói <?php echo (int) ( $pricing['pass_days'] ?? 30 ); ?> ngày <?php echo esc_html( number_format( (float) ( $pricing['prices']['pass'] ?? 0 ), 0, ',', '.' ) ); ?> ₫ mở mọi đề cá nhân hóa</p>
			<?php endif; ?>
			<?php
			$rd_sec = is_array( $pricing['sector'] ?? null ) ? $pricing['sector'] : null; // 01/01/2027: chip ngành gói ôn (màu ngành) -> /goi-on-thi/{ngành}/?rid=
			if ( $rd_sec && ! empty( $rd_sec['key'] ) && function_exists( 'cvc_pkg_sector_url' ) ) :
				$rd_col = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) ( $rd_sec['color'] ?? '' ) ) ? (string) $rd_sec['color'] : '#1e3a8a';
				?>
				<p class="rd-pe-sector" style="margin:6px 0 10px"><a href="<?php echo esc_url( cvc_pkg_sector_url( (string) $rd_sec['key'], array( 'rid' => $recruitment_id ) ) ); ?>" style="display:inline-flex;align-items:center;gap:7px;padding:6px 12px;border-radius:99px;border:1.5px solid <?php echo esc_attr( $rd_col ); ?>;color:<?php echo esc_attr( $rd_col ); ?>;font-weight:bold;text-decoration:none"><i class="fa-solid <?php echo esc_attr( sanitize_html_class( (string) ( $rd_sec['icon'] ?? 'fa-box-open' ) ) ); ?>" aria-hidden="true"></i> <?php echo esc_html( 'chung' === $rd_sec['key'] ? 'Gói ôn thi cho kỳ thi này' : 'Gói ôn thi ' . (string) $rd_sec['name'] ); ?> →</a></p>
			<?php endif; ?>
			<p class="rd-muted"><?php echo esc_html( $total . ' đề luyện tập mô phỏng vòng 1' . ( '' !== $track_label ? ' thi tuyển ' . $track_label : '' ) . ', Công Viên Chức biên soạn từ căn cứ của thông báo và yêu cầu vị trí. Mỗi câu dẫn chiếu Điều cụ thể; đây không phải đề thi chính thức của Hội đồng tuyển dụng.' ); ?></p>
			<?php foreach ( $groups as $gi => $g ) : ?>
				<?php
				$exams     = (array) ( $g['exams'] ?? array() );
				$label     = (string) ( $g['label'] ?? '' );
				$is_focus  = $has( $g );
				$sections  = (array) ( $g['sections'] ?? array() );
				$positions = (array) ( $g['positions'] ?? array() );
				?>
				<div class="rd-block rd-pe-group">
					<?php if ( '' !== $label || count( $groups ) > 1 ) : ?>
						<h3><?php echo esc_html( '' !== $label ? $label : 'Đề chung của tin' ); ?><?php
						if ( $pe_books && function_exists( 'cvc_ts_book_for' ) ) {
							$pe_hay = $label . ' ' . implode( ' ', $positions );
							echo cvc_ts_book_btn( cvc_ts_book_for( $pe_books, $pe_hay, '', 2 ) ?? cvc_ts_book_for( $pe_books, $pe_hay, '', 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput
						}
						?><?php if ( $is_focus ) : ?> <span class="rd-tag is-ok">Phù hợp vị trí đang xem</span><?php endif; ?></h3>
						<?php if ( $positions ) : ?>
							<p class="rd-muted rd-pe-pos"><?php echo esc_html( 'Áp dụng cho: ' . implode( '; ', array_slice( $positions, 0, 4 ) ) . ( count( $positions ) > 4 ? ' và ' . ( count( $positions ) - 4 ) . ' vị trí khác' : '' ) ); ?></p>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( $recruitment_id > 0 && $exams && function_exists( 'cvc_pdf_button' ) ) : ?>
						<p class="rd-pe-pdf"><?php echo cvc_pdf_button( 'recruitment', $recruitment_id, array( 'group' => (string) ( $g['group'] ?? '' ), 'label' => 'Tải trọn bộ ' . count( $exams ) . ' đề PDF (có đáp án)', 'variant' => 'dap-an' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <small class="rd-muted">Xem trước miễn phí · logo Công Viên Chức · mã QR làm bài online</small><?php if ( ! empty( $set_slugs[ (string) ( $g['group'] ?? '' ) ] ) ) : ?> <a class="rd-pe-set" href="<?php echo esc_url( cvc_pdf_set_url( $set_slugs[ (string) ( $g['group'] ?? '' ) ] ) ); ?>">Trang bộ đề &amp; ảnh chia sẻ ›</a><?php endif; ?></p>
					<?php endif; ?>
					<?php $full = (array) ( $g['full_exams'] ?? array() ); ?>
					<?php if ( $exams ) : // 29/12/2026: mỗi hàng ô số có dòng đầu "N đề · câu · phút" như hàng "Pháp luật ngành giáo dục" ?>
						<?php
						// 02/01/2027: nút sách ở hàng đề luyện – cả khi tin chỉ có 1 nhóm đề (không có tiêu đề nhóm để gắn nút).
						$pe_sub_bk = null;
						if ( $pe_books && function_exists( 'cvc_ts_book_for' ) ) {
							$pe_sub_hay = $label . ' ' . implode( ' ', $positions );
							// Nhóm chung mọi vị trí (không tên nhóm) -> sổ tay vòng 1; nhóm theo ngành -> sổ tay ngành của nhóm.
							$pe_sub_bk  = ( '' !== trim( $label ) ? cvc_ts_book_for( $pe_books, $pe_sub_hay, '', 2 ) : null ) ?? cvc_ts_book_for( $pe_books, $pe_sub_hay, '', 1 );
						}
						?>
						<p class="rd-pe-sub"><b><?php echo $full ? 'Phần I – Kiến thức chung' : 'Đề luyện vòng 1'; ?></b><?php echo $pe_sub_bk ? cvc_ts_book_btn( $pe_sub_bk ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?> <small><?php echo esc_html( cvc_rd_exam_count_line( $exams, $full ? 'gồm pháp luật viên chức và pháp luật ngành của vị trí' : '' ) ); ?></small></p>
					<?php endif; ?>
					<?php echo cvc_rd_exam_tiles( $exams ); // phpcs:ignore WordPress.Security.EscapeOutput -- ô số đề ?>
					<?php if ( $full ) : // 26/12/2026: đề 2 phần liền nhau (Phần I + Phần II ngoại ngữ) – như cấu trúc vòng 1 trong thông báo ?>
						<?php $pe_lang_lbl = (string) ( $groups[0]['language']['label'] ?? '' ); // 30/12/2026 (anh Nhật duyệt phương án 1): sách tiếng Anh đúng bậc ở hàng 2 phần ?>
						<p class="rd-pe-sub is-full"><b>Thi thử vòng 1 như thi thật – 2 phần liền nhau</b> <small><?php echo esc_html( cvc_rd_exam_count_line( $full, 'Phần I + Phần II ' . ( '' !== $pe_lang_lbl ? $pe_lang_lbl : 'tiếng Anh' ) . ' trong một lượt, chấm riêng từng phần, mỗi phần cần đúng từ 50%' ) ); ?></small><?php echo function_exists( 'cvc_lang_book_btns' ) ? cvc_lang_book_btns( $pe_lang_lbl ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php echo cvc_rd_exam_tiles( $full, 'rd-pe-full' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php endif; ?>
					<?php $cov = (array) ( $g['coverage'] ?? $g['round2']['coverage'] ?? array() ); ?>
					<?php if ( ! empty( $cov['sector']['exams'] ) || ! empty( $cov['common']['exams'] ) ) : // 27/12/2026: bộ đề phủ – phần ngành + phần chung dùng chung toàn quốc ?>
						<p class="rd-pe-sub is-cover"><b>Ôn phủ toàn bộ luật vòng 1</b> <small>làm hết các đề dưới đây là đã gặp mọi Điều có câu hỏi ít nhất một lần; không câu nào lặp lại trong bộ</small></p>
						<?php cvc_rd_cover_rows( array_filter( array( (array) ( $cov['sector'] ?? array() ) ) ), (array) ( $cov['common'] ?? array() ), $pe_books ); ?>
					<?php endif; ?>
					<?php if ( $sections ) : ?>
						<details class="rd-doctext rd-pe-docs">
							<summary>Văn bản dùng để dựng đề <small>(tỷ trọng câu hỏi)</small></summary>
							<?php foreach ( $sections as $s ) : ?>
								<h4><?php echo esc_html( (string) ( $s['label'] ?? '' ) . ( ! empty( $s['weight'] ) ? ' · ~' . (int) $s['weight'] . '%' : '' ) ); ?></h4>
								<p class="rd-tags">
									<?php foreach ( (array) ( $s['documents'] ?? array() ) as $d ) : ?>
										<?php $dl = trim( (string) ( $d['number'] ?? '' ) ); ?>
										<?php if ( ! empty( $d['slug'] ) ) : ?>
											<a class="rd-tag is-link" href="<?php echo esc_url( cvc_legal_document_url( (string) $d['slug'] ) ); ?>" title="<?php echo esc_attr( (string) ( $d['title'] ?? '' ) ); ?>"><?php echo esc_html( $dl ); ?></a>
										<?php else : ?>
											<span class="rd-tag" title="<?php echo esc_attr( (string) ( $d['title'] ?? '' ) ); ?>"><?php echo esc_html( $dl ); ?></span>
										<?php endif; ?>
									<?php endforeach; ?>
								</p>
							<?php endforeach; ?>
						</details>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<?php
			// 26/12/2026: Phần II ngoại ngữ dùng chung cho mọi vị trí của tin + tự kiểm tra được miễn.
			$lang = (array) ( $groups[0]['language'] ?? array() );
			if ( ! empty( $lang['exams'] ) ) :
				?>
				<div class="rd-block rd-pe-group rd-pe-lang" id="phan-ii-ngoai-ngu">
					<h3>Phần II – <?php echo esc_html( (string) ( $lang['label'] ?? 'Ngoại ngữ' ) ); ?> <small class="rd-muted"><?php echo esc_html( count( array_filter( (array) $lang['exams'], static fn ( $e ) => is_array( $e ) && ! empty( $e['slug'] ) ) ) . ' đề · ' ); ?><?php echo (int) ( $lang['count'] ?? 30 ); ?> câu · <?php echo (int) ( $lang['minutes'] ?? 30 ); ?> phút · dùng chung mọi vị trí</small><?php echo function_exists( 'cvc_lang_book_btns' ) ? cvc_lang_book_btns( (string) ( $lang['label'] ?? '' ) . ' | ' . implode( ' | ', array_map( static fn ( $e ) => (string) ( $e['title'] ?? '' ), array_filter( (array) $lang['exams'], 'is_array' ) ) ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- 30/12/2026: sách tiếng Anh đúng bậc ?></h3>
					<?php if ( $lang_exempt ) : ?>
						<div class="rd-pe-exempt" data-rd-exempt>
							<p><b>Bạn có được miễn Phần II không?</b> Tick nếu bạn có một trong các văn bằng, chứng chỉ sau (theo thông báo):</p>
							<?php foreach ( $lang_exempt as $i => $x ) : ?>
								<label><input type="checkbox" data-rd-ex="<?php echo (int) $i; ?>"> <span><?php echo esc_html( (string) $x ); ?></span></label>
							<?php endforeach; ?>
							<p class="rd-pe-exempt-out" data-rd-exempt-out>Chưa tick mục nào: bạn cần thi Phần II – luyện các đề dưới đây và đề 2 phần liền nhau ở trên.</p>
						</div>
						<script>(function(){var b=document.querySelector('[data-rd-exempt]');if(!b){return;}var o=b.querySelector('[data-rd-exempt-out]');b.addEventListener('change',function(){var on=b.querySelectorAll('input:checked').length>0;o.textContent=on?'Bạn thuộc diện được miễn Phần II: tập trung ôn Phần I. Nhớ ghi rõ lý do miễn vào mục VI.2 của Phiếu đăng ký dự tuyển và mang văn bằng, chứng chỉ khi hoàn thiện hồ sơ.':'Chưa tick mục nào: bạn cần thi Phần II – luyện các đề dưới đây và đề 2 phần liền nhau ở trên.';o.classList.toggle('is-ok',on);});})();</script>
					<?php endif; ?>
					<?php echo cvc_rd_exam_tiles( (array) $lang['exams'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- 29/12/2026: ô số đề như khối luật ?>
				</div>
			<?php endif; ?>
			<?php
			// 26/12/2026 (P3): vòng 2 thi viết + phỏng vấn – đề viết mẫu theo nhóm ngành (kho dùng chung), phòng luyện phỏng vấn, máy tính điểm theo thông báo.
			$r2g   = array_values( array_filter( $groups, static fn ( $g ) => ! empty( $g['round2']['code'] ) ) );
			$rules = $r2g ? (array) ( $r2g[0]['round2']['rules'] ?? array() ) : array();
			if ( $r2g && function_exists( 'cvc_ir_url' ) ) :
				$wm  = (int) ( $rules['written_minutes'] ?? 0 );
				$im  = (int) ( $rules['interview_minutes'] ?? 0 );
				$seen = array();
				?>
				<div class="rd-block rd-pe-group rd-pe-r2" id="vong-2">
					<h3>Vòng 2 – Thi viết<?php echo $wm ? ' ' . (int) $wm . ' phút' : ''; ?><?php echo ! empty( $rules['interview'] ) ? ' và phỏng vấn' . ( $im ? ' tối đa ' . (int) $im . ' phút' : '' ) : ''; ?> <small class="rd-muted">ôn song song ngay từ bây giờ</small></h3>
					<p class="rd-muted">Đề viết mẫu do Công Viên Chức biên soạn theo yêu cầu của vị trí việc làm, có dàn ý và biểu điểm gợi ý; cấu trúc 3 phần (kiến thức chuyên môn – nghiệp vụ – tình huống) là tham khảo vì thông báo không quy định.</p>
					<?php foreach ( $r2g as $g ) : ?>
						<?php
						$r2 = (array) $g['round2'];
						if ( isset( $seen[ $r2['code'] ] ) ) {
							continue;
						}
						$seen[ $r2['code'] ] = true;
						?>
						<p class="rd-pe-sub"><b><?php echo esc_html( (string) ( $g['label'] ?? $r2['label'] ) ); ?></b><?php echo ! empty( $r2['essays'] ) ? ' <small>' . esc_html( count( (array) $r2['essays'] ) . ' đề viết' . ( $wm ? ' · ' . $wm . ' phút' : '' ) . ' · dàn ý, biểu điểm' ) . '</small>' : ''; ?></p>
						<?php if ( ! empty( $r2['essays'] ) && function_exists( 'cvc_essay_set_url' ) ) : ?>
							<?php echo cvc_rd_exam_chips( array_map( static fn ( $e ) => array( 'u' => cvc_essay_set_url( (string) $e['slug'] ), 't' => 'Đề viết số ' . (int) $e['variant'] . ' · tự luận' . ( $wm ? ' ' . (int) $wm . ' phút' : '' ) . ' · dàn ý, biểu điểm · AI chấm bài', 'n' => (int) $e['variant'] ), array_values( (array) $r2['essays'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- 29/12/2026: ô số đề ?>
						<?php else : ?>
							<p class="rd-muted">Đề viết mẫu của vị trí này đang được biên soạn. Trong lúc chờ, bạn luyện phỏng vấn ngay bên dưới.</p>
						<?php endif; ?>
						<?php if ( ! empty( $rules['interview'] ) ) : ?>
							<p><a class="rd-btn is-ghost" href="<?php echo esc_url( add_query_arg( 'pv', $im ?: 30, cvc_ir_url( (string) $r2['code'], $recruitment_id ) ) ); ?>">Luyện phỏng vấn vị trí này (bốc thăm 3 câu, AI nhận xét)</a></p>
						<?php endif; ?>
					<?php endforeach; ?>
					<?php $calc = function_exists( 'cvc_r2_calc_html' ) ? cvc_r2_calc_html( $rules, 'r2c-' . $recruitment_id ) : ''; ?>
					<?php if ( '' !== $calc ) : ?>
						<p class="rd-pe-sub"><b>Tính điểm vòng 2</b></p>
						<?php echo $calc; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php cvc_r2_calc_assets(); ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
