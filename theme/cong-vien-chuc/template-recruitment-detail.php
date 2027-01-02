<?php
/**
 * Chi tiết tuyển dụng v4 (18/10/2026) - thiết kế congvienchuc-chi-tiet-tuyen-dung-v4.
 *
 *  - /tuyen-dung/{slug}/          chế độ THÔNG BÁO (cvc_page=recruitment-detail)
 *  - /tuyen-dung/vi-tri/{slug}/   chế độ VỊ TRÍ (cvc_page=recruitment-position): 1 trang / 1 vị trí,
 *                                 cùng tham chiếu văn bản gốc, tệp đính kèm và chữ trích xuất của thông báo.
 *
 * CHỈ dữ liệu thật từ API (GET /api/recruitments/{slug}, /api/recruitment-positions/{slug}).
 * Điểm xác minh: chỉ điểm / mức / nhãn / cảnh báo công khai; phân rã tiêu chí chỉ ở backend quản trị
 * (GET /api/admin/recruitments/{id}/verification, `php artisan recruitment:verify --detail`).
 * Header / footer: get_header() / get_footer() (khung chung của site).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rd_mode  = 'recruitment-position' === (string) get_query_var( 'cvc_page' ) ? 'position' : 'notice';
$slug     = sanitize_text_field( (string) get_query_var( 'cvc_recruitment_slug' ) );
$pos_id   = 0;
$pos_slug = '';

if ( 'position' === $rd_mode ) {
	$pos_slug = cvc_rd_slug( (string) get_query_var( 'cvc_position_slug' ) );
	$pr       = ( new CVC_Api_Client( null, 10 ) )->get( '/api/recruitment-positions/' . rawurlencode( $pos_slug ) );
	if ( ! $pr['ok'] && 404 !== (int) ( $pr['status'] ?? 0 ) ) {
		$pr = ( new CVC_Api_Client( null, 20 ) )->get( '/api/recruitment-positions/' . rawurlencode( $pos_slug ) );
	}
	if ( ! $pr['ok'] ) {
		if ( 404 === (int) ( $pr['status'] ?? 0 ) ) {
			cvc_rd_render_state( 404, 'Không tìm thấy vị trí tuyển dụng', 'Vị trí này không còn trên hệ thống hoặc đường dẫn không đúng. Bạn có thể tìm vị trí khác theo tên, tỉnh/thành hoặc nhóm nghề.' );
		} else {
			cvc_rd_render_state( 503, 'Tạm thời chưa tải được vị trí tuyển dụng', 'Hệ thống đang bận, chưa tải được trang này. Vui lòng tải lại sau ít phút.' );
		}
		return;
	}
	$pos_id = (int) ( $pr['data']['data']['position_id'] ?? 0 );
	$slug   = cvc_rd_slug( (string) ( $pr['data']['data']['recruitment_slug'] ?? '' ) );
}

$result = ( new CVC_Recruitment_Service() )->find( $slug );
// API chậm / lỗi tạm thời (không phải 404) -> thử lại 1 lần, vẫn lỗi thì 503 (không lưu đệm) thay vì 404.
if ( ! $result['ok'] && 404 !== (int) ( $result['status'] ?? 0 ) ) {
	$result = ( new CVC_Api_Client( null, 20 ) )->get( '/api/recruitments/' . rawurlencode( $slug ) );
}
$recruitment = $result['ok'] && is_array( $result['data']['data'] ?? null ) ? $result['data']['data'] : null;

// Đường dẫn cũ (tin đã sửa tiêu đề / đường dẫn) -> 301 sang đường dẫn mới.
if ( 'notice' === $rd_mode && null === $recruitment && ! empty( $result['data']['redirect_slug'] ) && is_string( $result['data']['redirect_slug'] ) ) {
	wp_safe_redirect( cvc_recruitment_url( sanitize_title( $result['data']['redirect_slug'] ) ), 301 );
	exit;
}
if ( null === $recruitment && 404 !== (int) ( $result['status'] ?? 0 ) ) {
	cvc_rd_render_state( 503, 'Tạm thời chưa tải được tin tuyển dụng', 'Hệ thống đang bận, chưa tải được tin tuyển dụng này. Vui lòng tải lại trang sau ít phút.' );
	return;
}
if ( null === $recruitment ) {
	cvc_rd_render_state( 404, 'Không tìm thấy tin tuyển dụng', 'Tin tuyển dụng này có thể đã được gỡ hoặc đường dẫn không đúng.' );
	return;
}

$positions = array_values( array_filter( (array) ( $recruitment['positions'] ?? array() ), 'is_array' ) );
$position  = null;
if ( 'position' === $rd_mode ) {
	foreach ( $positions as $p ) {
		if ( (int) ( $p['id'] ?? 0 ) === $pos_id ) {
			$position = $p;
			break;
		}
	}
	if ( null === $position ) {
		cvc_rd_render_state( 404, 'Không tìm thấy vị trí tuyển dụng', 'Vị trí này không còn trong thông báo tuyển dụng hoặc đường dẫn không đúng.' );
		return;
	}
}

/* ------------------------------ Dữ liệu ------------------------------ */
$rid          = (int) ( $recruitment['id'] ?? 0 );
$title        = (string) ( $recruitment['title'] ?? '' );
$summary      = trim( (string) ( $recruitment['summary'] ?? '' ) );
$agency       = is_array( $recruitment['agency'] ?? null ) ? $recruitment['agency'] : array();
$agency_name  = (string) ( $agency['name'] ?? '' );
$province     = is_array( $recruitment['province'] ?? null ) ? $recruitment['province'] : array();
$admin_unit   = is_array( $recruitment['admin_unit'] ?? null ) ? $recruitment['admin_unit'] : array();
$dates        = is_array( $recruitment['dates'] ?? null ) ? $recruitment['dates'] : array();
$exams        = (array) ( $recruitment['exams'] ?? array() );
$courses      = (array) ( $recruitment['courses'] ?? array() );
$dossier      = is_array( $recruitment['dossier'] ?? null ) ? $recruitment['dossier'] : array();
$subjects     = (array) ( $dossier['exam_subjects'] ?? array() );
$legal_docs   = (array) ( $dossier['legal_documents'] ?? array() );
// 28/10/2026: chỉ giữ văn bản nền (Hiến pháp, Luật/NQ Quốc hội, Nghị định, Thông tư); bỏ quyết định cá biệt
// và văn bản nhắc tới tỉnh/thành khác (vd. QĐ giải thể trung tâm của tỉnh khác).
$rd_prov    = trim( (string) preg_replace( '/^(Tỉnh|Thành phố)\s+/u', '', (string) ( $recruitment['province']['name'] ?? '' ) ) );
$legal_docs = array_values(
	array_filter(
		$legal_docs,
		static function ( $ld ) use ( $rd_prov ): bool {
			$num   = (string) ( $ld['document_number'] ?? '' );
			$title = (string) ( $ld['title'] ?? '' );
			if ( ! preg_match( '/Hiến pháp|\/QH\d+|NĐ-CP|\/TT-|TTLT/u', $num . ' ' . $title ) ) {
				return false;
			}
			if ( preg_match( '/\b(tỉnh|thành phố)\s+(\p{Lu}[\p{L}]*(?:\s+\p{Lu}[\p{L}]*)*)/u', $title, $m ) && ( '' === $rd_prov || false === mb_stripos( $m[2], $rd_prov ) ) ) {
				return false;
			}
			return true;
		}
	)
);
$legal_docs = array_slice( $legal_docs, 0, 24 );
$is_open      = ! empty( $recruitment['is_open'] );
$status       = (string) ( $recruitment['status'] ?? '' );
$source_url   = (string) ( $recruitment['source_url'] ?? '' );
$source_info  = is_array( $recruitment['source'] ?? null ) ? $recruitment['source'] : array();
$collected    = array_key_exists( 'official', $source_info ) && false === $source_info['official'];
$attachments  = array_values( array_filter( (array) ( $recruitment['attachments'] ?? array() ), 'is_array' ) );
$total        = (int) ( $recruitment['total_positions'] ?? 0 );
$stage        = (string) ( $recruitment['stage'] ?? '' );
$stage_label  = (string) ( $recruitment['stage_label'] ?? '' );
$doc_number   = (string) ( $recruitment['doc_number'] ?? '' );
$round_docs   = (array) ( $recruitment['round_documents'] ?? array() );
$round_events = (array) ( $recruitment['events'] ?? array() );
$method_label = (string) ( $recruitment['method_summary_label'] ?? '' );
$changes      = (array) ( $recruitment['changes'] ?? array() );
$study_plan   = is_array( $recruitment['study_plan'] ?? null ) ? $recruitment['study_plan'] : array();
$evidence     = is_array( $recruitment['evidence'] ?? null ) ? $recruitment['evidence'] : array();
$legal_basis  = (array) ( $recruitment['legal_basis'] ?? array() );
$details      = is_array( $recruitment['details'] ?? null ) ? $recruitment['details'] : array();
$full_text    = is_array( $recruitment['full_text'] ?? null ) ? $recruitment['full_text'] : array();
$ft_docs      = array();
foreach ( (array) ( $full_text['documents'] ?? array() ) as $d ) {
	if ( ! empty( $d['id'] ) ) {
		$ft_docs[ (int) $d['id'] ] = (string) ( $d['text'] ?? '' );
	}
}
$ver       = is_array( $recruitment['verification'] ?? null ) ? $recruitment['verification'] : null;
$vv        = cvc_rd_verify_view( $ver );
$warnings  = array_values( array_filter( array_map( 'cvc_rd_warning_text', array_map( 'strval', (array) ( $ver['warnings'] ?? array() ) ) ) ) );
$type_lbl  = ! empty( $recruitment['recruitment_type'] ) && 'other' !== $recruitment['recruitment_type'] ? cvc_recruitment_type_label( (string) $recruitment['recruitment_type'] ) : '';
if ( ! empty( $study_plan ) ) {
	$exams = array_values( array_filter( $exams, fn ( $e ) => 0 !== strpos( (string) ( $e['code'] ?? '' ), 'RS-' ) ) );
}
// Đề cá nhân hóa theo tin (RP-) hiển thị ở khối riêng.
$personal = array_values( array_filter( (array) ( $recruitment['personal_exams'] ?? array() ), 'is_array' ) );
$exams    = array_values( array_filter( $exams, fn ( $e ) => 0 !== strpos( (string) ( $e['code'] ?? '' ), 'RP-' ) ) );
// Vòng 7: đề ôn tập chung / theo nhóm ngành (GEN-, link_type=general) hiển thị ở khối riêng có nhãn – không lẫn vào "đề luyện chung".
$is_gen   = static fn ( $e ) => 0 === strpos( (string) ( $e['code'] ?? '' ), 'GEN-' ) || 'general' === ( $e['link_type'] ?? '' );
$gen_sets = array_values( array_filter( $exams, $is_gen ) );
// 21/12/2026: kỳ thi tự luận / xét tuyển -> không mời làm đề trắc nghiệm ôn tập chung (GEN-).
$rd_essay = ! empty( $study_plan['essay'] );
if ( $rd_essay ) {
	$gen_sets = array(); // đề ôn tập chung đều là trắc nghiệm tính giờ - không khớp kỳ thi viết; khối tự luận có ghi chú riêng.
}
$exams    = array_values( array_filter( $exams, static fn ( $e ) => ! $is_gen( $e ) ) );
// 28/12/2026 (anh Nhật "Làm cả hai"): tin xét tuyển (không có vòng trắc nghiệm) -> tab "Chuẩn bị xét tuyển", không mời ôn trắc nghiệm.
$rd_sel = ! empty( $recruitment['selection_mode'] );
$in_progress = ! $is_open && in_array( $stage, array( 'examining', 'result' ), true );
if ( 0 === $total ) {
	$total = array_sum( array_map( fn ( $p ) => (int) ( $p['quantity'] ?? 0 ), $positions ) );
}
$location  = implode( ', ', array_filter( array( $admin_unit['name'] ?? null, $province['name'] ?? null ) ) );
$deadline  = (string) ( $dates['application_deadline'] ?? '' );
// 28/10/2026: tin chưa rõ hạn nộp tự hết hạn sau 25 ngày kể từ ngày thông báo (không có thì ngày đăng) - recruitment:expire.
$auto_exp_anchor = (string) ( $dates['announcement_date'] ?? '' ) ?: (string) ( $dates['published_at'] ?? '' );
$auto_exp        = '' === $deadline && '' !== $auto_exp_anchor && ( $ts_ae = strtotime( substr( $auto_exp_anchor, 0, 10 ) . ' +25 days' ) ) ? gmdate( 'Y-m-d', $ts_ae ) : '';
$days_left = '' !== $deadline ? cvc_rd_days_left( $deadline ) : null;
$dl_unver  = in_array( 'deadline_unverified', (array) ( $ver['warnings'] ?? array() ), true );
$countdown = $is_open && '' !== $deadline && null !== $days_left && $days_left >= 0 && ( $ver ? ! empty( $ver['allow_deadline_reminder'] ) : ! $collected );
$multi     = count( $positions ) > 1;
// SEO (19/10/2026): chỉ vị trí cụ thể mới có trang riêng + JobPosting; vị trí chung không phát JobPosting.
$specific  = cvc_rd_specific_positions( $positions );
$seo_multi = count( $specific ) >= 2;
$here_url  = 'position' === $rd_mode ? cvc_position_url( (string) $position['slug'] ) : cvc_recruitment_url( $slug );
$rec_url   = cvc_recruitment_url( $slug );
$has_pdf   = (bool) array_filter( $attachments, fn ( $a ) => 'pdf' === strtolower( (string) ( $a['extension'] ?? '' ) ) );
$can_cq    = $is_open || $in_progress;

// Vị trí đang xem: dòng "tiêu chuẩn riêng" của thông báo có nhắc tới vị trí.
$pos_req = array();
if ( $position ) {
	foreach ( (array) ( $details['specific_requirements'] ?? array() ) as $line ) {
		if ( cvc_rd_mentions( (string) $line, $position ) ) {
			$pos_req[] = (string) $line;
		}
	}
}
$p_name   = $position ? (string) ( $position['name'] ?? '' ) : '';
$p_method = $position ? (string) ( $position['recruitment_method_label'] ?? '' ) : '';
$p_type   = $position ? (string) ( $position['employment_type_label'] ?? '' ) : '';

// 26/12/2026: giai đoạn ôn thi (vòng đang thi), menu dính, chọn vị trí một lần - inc/recruitment-nav.php.
$rd_has_official = $study_plan && function_exists( 'cvc_rd_render_official_syllabus' ) && ( ! empty( $study_plan['round_1']['documents'] ) || ! empty( $study_plan['language'] ) || ! empty( $study_plan['essay'] ) );
$rd_tp           = function_exists( 'cvc_tp_preset_for_recruitment' ) ? cvc_tp_preset_for_recruitment( $rid ) : null;
$rd_phase        = array( 'current' => '', 'active' => false, 'line' => '', 'rounds' => array() );
$rd_pick         = array();
if ( function_exists( 'cvc_rd_phase' ) ) {
	$rd_phase = cvc_rd_phase(
		array(
			'plan'        => $study_plan,
			'details'     => $details,
			'is_open'     => $is_open,
			'in_progress' => $in_progress,
			'deadline'    => $deadline,
			'has_r1'      => $rd_has_official || $personal || $gen_sets || 'building' === ( $recruitment['personal_exams_state'] ?? '' ),
			'r1_essay'    => $rd_essay,
			'r1_gen_only' => ! $rd_has_official && ! $personal && 'building' !== ( $recruitment['personal_exams_state'] ?? '' ),
			'r1_kind'     => (string) ( $study_plan['exam_format']['kind_label'] ?? '' ),
			'r2_tp'       => (bool) $rd_tp,
		)
	);
	$rd_tsd  = function_exists( 'cvc_ts_books' ) ? cvc_ts_books( $rid ) : array();
	$rd_pick = cvc_rd_pos_options( $study_plan, (array) ( $rd_tsd['books'] ?? array() ), $rd_phase['rounds'], $rd_phase['current'], (array) ( $rd_tsd['guides'] ?? array() ) ); // 02/01/2027: + cẩm nang vị trí
	// 26/12/2026: ngày thi từng vòng (danh mục hoặc Lịch trình) cho các khối ôn bên dưới hiện đúng ngày, không ghi "chưa có lịch".
	$GLOBALS['cvc_rd_dates'] = (array) ( $rd_phase['dates'] ?? array() );
}
$rd_exam_stage = ! $is_open && ! empty( $rd_phase['active'] ); // hết hạn nộp hồ sơ nhưng kỳ thi còn đang diễn ra

/* ------------------------------ SEO ------------------------------ */
$short_title      = wp_trim_words( $title, 9 );
$rd_seo           = is_array( $recruitment['seo'] ?? null ) ? $recruitment['seo'] : array();
$rd_official      = trim( (string) ( $recruitment['official_title'] ?? '' ) );
$rd_hub           = function_exists( 'cvc_rd_hub' ) ? cvc_rd_hub( $recruitment ) : null;
$breadcrumb_items = array(
	array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
	array( 'label' => 'Tuyển dụng', 'url' => cvc_recruitments_url() ),
);
if ( 'position' === $rd_mode ) {
	if ( $rd_hub ) { // 09/12/2026: "Tuyển dụng" -> trang chủ đề đúng loại (tuyển dụng công chức / viên chức)
		$breadcrumb_items[1] = array( 'label' => $rd_hub['type_label'], 'url' => $rd_hub['type_url'] );
	}
	$breadcrumb_items[] = array( 'label' => 'Theo vị trí', 'url' => cvc_positions_url() );
	$breadcrumb_items[] = array( 'label' => wp_trim_words( $p_name, 10 ) );

	$seo_title = 'Tuyển dụng ' . $p_name . ( '' !== $agency_name ? ' – ' . $agency_name : '' );
	$seo_desc  = implode(
		' ',
		array_filter(
			array(
				( '' !== $agency_name ? $agency_name : 'Cơ quan' ) . ' tuyển ' . ( ! empty( $position['quantity'] ) ? (int) $position['quantity'] . ' chỉ tiêu ' : '' ) . 'vị trí ' . $p_name . ( '' !== $location ? ' tại ' . $location : '' ) . '.',
				! empty( $position['education_level'] ) ? 'Trình độ: ' . cvc_rd_clip( (string) $position['education_level'], 60 ) . '.' : '',
				'' !== $deadline ? 'Hạn nộp hồ sơ ' . cvc_format_date_vn( $deadline ) . '.' : '',
				'' !== $doc_number ? 'Theo thông báo số ' . $doc_number . '.' : '',
			)
		)
	);
	cvc_seo_set_title( $seo_title );
	cvc_seo_set_description( cvc_seo_trim( $seo_desc, 160 ) );
	// Thông báo chỉ có 1 vị trí cụ thể / vị trí chung: trang vị trí trùng nội dung -> canonical về trang thông báo.
	$pos_own = $seo_multi && empty( $position['is_generic'] );
	cvc_seo_set_canonical( $pos_own ? $here_url : $rec_url );
	if ( $pos_own && $is_open ) { // 19/12/2026: tin hết hạn không gắn JobPosting (yêu cầu của Google cho việc làm đã hết hạn).
		$jp = cvc_rd_position_jsonld( $recruitment, $position, $here_url );
		if ( null !== $jp ) {
			cvc_seo_add_json_ld( $jp );
		}
	}
} else {
	// 09/12/2026 (SEO tiêu đề): breadcrumb qua trang "Tuyển {loại} {tỉnh}"; <title> + mô tả do API dựng (từ khóa chính ở đầu).
	if ( $rd_hub ) {
		array_pop( $breadcrumb_items );
		$breadcrumb_items[] = array( 'label' => $rd_hub['type_label'], 'url' => $rd_hub['type_url'] );
		if ( null !== $rd_hub['geo_url'] ) {
			$breadcrumb_items[] = array( 'label' => mb_strtoupper( mb_substr( $rd_hub['anchor'], 0, 1 ) ) . mb_substr( $rd_hub['anchor'], 1 ), 'url' => $rd_hub['geo_url'] );
		}
	}
	$breadcrumb_items[] = array( 'label' => $title );
	$rd_tag = ! empty( $rd_seo['title'] ) ? (string) $rd_seo['title'] : $title;
	cvc_seo_set_title( $rd_tag );
	if ( mb_strlen( $rd_tag ) > 52 ) {
		$GLOBALS['cvc_seo']['no_brand'] = true;
	}
	if ( ! empty( $rd_seo['description'] ) ) {
		$seo_desc = (string) $rd_seo['description'];
	} else {
		$seo_desc = wp_trim_words( '' !== $summary ? $summary : $title, 24, '…' );
		if ( '' !== $stage_label && 'accepting' !== $stage ) {
			$seo_desc = $stage_label . ' - ' . $seo_desc;
		}
		if ( $multi ) {
			$seo_desc .= ' ' . count( $positions ) . ' vị trí, ' . $total . ' chỉ tiêu.';
		}
	}
	cvc_seo_set_description( $seo_desc );
	cvc_seo_set_canonical( $rec_url );
	if ( $seo_multi ) {
		// Nhiều vị trí: mỗi vị trí là 1 JobPosting ở trang riêng; trang thông báo khai báo danh sách.
		$list = array();
		foreach ( $specific as $i => $p ) {
			if ( ! empty( $p['slug'] ) ) {
				$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => cvc_position_url( (string) $p['slug'] ), 'name' => (string) ( $p['name'] ?? '' ) );
			}
		}
		if ( $list ) {
			cvc_seo_add_json_ld( array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Vị trí tuyển dụng: ' . $title, 'numberOfItems' => count( $list ), 'itemListElement' => $list ) );
		}
	} elseif ( 1 === count( $specific ) && $is_open ) { // 19/12/2026: tin hết hạn không gắn JobPosting.
		// 1 vị trí cụ thể: JobPosting ở trang thông báo, tên việc = tên vị trí (Google: title là tên việc làm).
		$job_posting = cvc_rd_position_jsonld( $recruitment, $specific[0], $rec_url );
		if ( null !== $job_posting ) {
			cvc_seo_add_json_ld( $job_posting );
		}
	}
	// Chỉ có vị trí chung (chưa tách): không phát JobPosting gộp nhiều việc - recruitment:split-positions tách sau.
}
cvc_seo_set_og( array( 'type' => 'website' ) );
cvc_seo_add_breadcrumb_jsonld( $breadcrumb_items );

$money = static fn ( $v ): string => number_format( (float) $v, 0, ',', '.' ) . 'đ';
$fmt_n = static fn ( int $n ): string => number_format( $n, 0, ',', '.' );
$cq_btn = static function ( string $label, string $class ) use ( $rid, $here_url ): string {
	return function_exists( 'cvc_cq_go_button' ) ? cvc_cq_go_button( 'recruitment', $rid, $label, $class, $here_url ) : '';
};

// Trạng thái nhận hồ sơ.
if ( $is_open && '' === $deadline ) {
	// 18/10/2026: tin chưa có hạn nộp trong dữ liệu trích xuất -> không ghi "Đang nhận hồ sơ".
	$st_label = 'Chưa rõ hạn nộp';
	$st_class = 'is-mid';
} elseif ( $is_open ) {
	$st_label = 'Đang nhận hồ sơ' . ( null !== $days_left && $days_left <= 7 && ! $dl_unver ? ( 0 === $days_left ? ' · hạn cuối hôm nay' : ' · còn ' . $days_left . ' ngày' ) : '' );
	$st_class = null !== $days_left && $days_left <= 7 ? 'is-warn' : 'is-ok';
} elseif ( $in_progress ) {
	$st_label = '' !== $stage_label ? $stage_label : 'Đang tổ chức tuyển dụng';
	$st_class = 'is-mid';
} elseif ( $rd_exam_stage ) {
	$st_label = 'Hết hạn nộp hồ sơ · đang thi tuyển';
	$st_class = 'is-mid';
} else {
	$st_label = 'Đã hết hạn nhận hồ sơ';
	$st_class = 'is-off';
}

get_header();
?>
<main id="main" class="rd<?php echo 'position' === $rd_mode ? ' is-position' : ''; ?>" data-rd-slug="<?php echo esc_attr( $slug ); ?>" data-rd-id="<?php echo (int) $rid; ?>">
<?php cvc_render_track_marker( 'recruitment_viewed', 'recruitment', $rid ); ?>
<div class="rd-wrap">

	<?php cvc_render_breadcrumbs( $breadcrumb_items ); ?>

	<!-- ============ HERO ============ -->
	<header class="rd-hero">
		<div class="rd-hero-main">
			<p class="rd-hero-eyebrow"><span class="rd-dot <?php echo esc_attr( $st_class ); ?>" aria-hidden="true"></span>
				<?php
				if ( 'position' === $rd_mode ) {
					echo esc_html( 'Cơ hội tuyển dụng' . ( ! empty( $position['code'] ) ? ' · Vị trí ' . $position['code'] : '' ) . ( '' !== $p_type ? ' · ' . $p_type : '' ) );
				} else {
					echo esc_html( 'Thông báo tuyển dụng' . ( '' !== $type_lbl ? ' · ' . $type_lbl : '' ) . ( $multi ? ' · ' . count( $positions ) . ' vị trí' : '' ) );
				}
				?>
			</p>
			<h1><?php echo esc_html( 'position' === $rd_mode ? 'Tuyển dụng ' . $p_name : $title ); ?></h1>
			<?php if ( function_exists( 'cvc_rd_render_stageline' ) ) { cvc_rd_render_stageline( $rd_phase, (bool) $rd_pick, $rd_sel ); } ?>
			<p class="rd-hero-org">
				<span class="rd-hero-orgicon" aria-hidden="true">▥</span>
				<span><?php echo esc_html( '' !== $agency_name ? $agency_name : 'Cơ quan tuyển dụng' ); ?><?php echo '' !== $location ? ' · ' . esc_html( $location ) : ''; ?></span>
			</p>
			<?php if ( 'position' === $rd_mode ) : ?>
				<p class="rd-hero-parent">Thuộc thông báo: <a href="<?php echo esc_url( $rec_url ); ?>"><?php echo esc_html( $title ); ?></a></p>
			<?php else : ?>
				<?php if ( '' !== $rd_official && mb_strtolower( $rd_official ) !== mb_strtolower( $title ) ) : ?>
					<p class="rd-hero-parent">Văn bản gốc: <?php echo esc_html( ( '' !== $doc_number && false === mb_stripos( $rd_official, $doc_number ) ? $doc_number . ' - ' : '' ) . $rd_official ); ?></p>
				<?php endif; ?>
				<?php if ( $rd_hub ) : ?>
					<?php $rd_study = function_exists( 'cvc_kw_pair_for_type' ) ? ( cvc_kw_pair_for_type( (string) ( $recruitment['recruitment_type'] ?? '' ) )[1] ?? '' ) : ''; ?>
					<p class="rd-hero-parent">Xem tất cả tin <a href="<?php echo esc_url( $rd_hub['geo_url'] ?? $rd_hub['type_url'] ); ?>" data-cvc-go="rd-hub"><?php echo esc_html( $rd_hub['anchor'] ); ?></a> đang mở<?php if ( '' !== $rd_study ) : ?> · <a href="<?php echo esc_url( cvc_kw_targets()[ $rd_study ]['url'] ); ?>" data-cvc-go="rd-study"><?php echo esc_html( cvc_kw_anchor( $rd_study, (string) $rid ) ); ?></a><?php endif; ?></p>
				<?php endif; ?>
			<?php endif; ?>
			<p class="rd-chips">
				<span class="rd-chip <?php echo esc_attr( $st_class ); ?>"><?php echo esc_html( $st_label ); ?></span>
				<?php if ( $collected ) : ?>
					<span class="rd-chip is-warn">Nguồn sưu tầm · cần xác nhận với cơ quan</span>
				<?php endif; ?>
				<?php
				// 26/12/2026 (Claude, P3): gộp các nhãn nguồn thành 1 chip, bấm tới phần xác minh.
				$rd_src_bits = array_filter( array( ! $collected && ! empty( $source_info['official'] ) ? '✓ Nguồn chính thức' : '', $has_pdf ? 'có PDF gốc' : '', '' !== $doc_number ? 'Số ' . $doc_number : '' ) );
				if ( $rd_src_bits ) :
					?>
					<a class="rd-chip is-src" href="#xac-minh"><?php echo esc_html( implode( ' · ', $rd_src_bits ) ); ?></a>
				<?php endif; ?>
				<span class="rd-chip is-views" data-rd-views hidden>◉ <b></b> người đã xem</span>
			</p>
		</div>
		<div class="rd-hero-side">
			<?php if ( $can_cq ) : ?>
				<?php
				// 14/12/2026 (anh Nhật chốt): gộp "Chinh phục" + "Chọn lịch thi" thành 1 việc - chọn lịch thi tạo luôn kế hoạch ôn.
				$rd_goal = ( cvc_is_logged_in() && function_exists( 'cvc_xp_me' ) ) ? ( cvc_xp_me()['goals'][ $rid ] ?? null ) : null;
				if ( $rd_goal && function_exists( 'cvc_conquest_url' ) ) :
					?>
					<a class="rd-btn is-gold is-lg" href="<?php echo esc_url( cvc_conquest_url( (int) $rd_goal['goal_id'] ) ); ?>">◎ Mở kế hoạch ôn của bạn</a>
				<?php elseif ( $rd_sel ) : ?>
					<a class="rd-btn is-gold is-lg" href="#on-thi" data-cvc-go="rd-hero-sel">Chuẩn bị hồ sơ và phỏng vấn</a>
				<?php else : ?>
					<?php // 26/12/2026 (Claude, P2): dòng giai đoạn đã có nút vàng "Ôn vòng …" -> nút này thành nút phụ, tránh 2 nút vàng. ?>
					<a class="rd-btn <?php echo ! empty( $rd_phase['active'] ) && '' !== (string) ( $rd_phase['line'] ?? '' ) ? 'is-white' : 'is-gold'; ?> is-lg" href="#loi-hen" data-cvc-go="rd-hero-plan">＋ <?php echo ! empty( $rd_phase['active'] ) ? 'Lập kế hoạch ôn theo ngày thi' : 'Chọn lịch thi &amp; lập kế hoạch ôn'; ?></a>
				<?php endif; ?>
			<?php endif; ?>
			<?php
			// 01/01/2027: dòng giá Vé kỳ thi của tin ở đầu trang (bấm -> khối Gói ôn thi kỳ này).
			if ( function_exists( 'cvc_tin_offer_hero' ) && empty( $rd_sel ) ) {
				cvc_tin_offer_hero( (int) $rid );
			}
			// 19/12/2026: lối vào nhanh đề kiến thức chung (đo: có xem nhưng gần như không ai làm vì khối đề nằm cuối trang).
			$rd_ktc = array_values( array_filter( $gen_sets, static fn ( $e ) => (bool) preg_match( '/^GEN-KT(?:C|CC|VC)-\d+$/', (string) ( $e['code'] ?? '' ) ) && 'reference' !== ( $e['link_type'] ?? '' ) ) );
			if ( false && $rd_ktc ) : // 26/12/2026: đề ôn tập chung gom vào một thẻ trong tab Ôn thi
				?>
				<a class="rd-btn is-white is-lg" href="#de-on-tap-chung" data-cvc-go="rd-hero-ktc">✎ <?php echo (int) count( $rd_ktc ); ?> đề kiến thức chung · miễn phí</a>
			<?php endif; ?>
			<?php if ( '' !== $source_url ) : ?>
				<a class="rd-btn is-white is-lg" href="<?php echo esc_url( $source_url ); ?>" target="_blank" rel="noopener nofollow">↗ Đọc thông báo gốc</a>
			<?php elseif ( $attachments ) : ?>
				<a class="rd-btn is-white is-lg" href="#tai-lieu">▤ Xem văn bản gốc</a>
			<?php endif; ?>
			<?php if ( cvc_is_logged_in() && $rid > 0 ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'cvc_bookmark_add' ); ?>
					<input type="hidden" name="action" value="cvc_bookmark_add"><input type="hidden" name="type" value="recruitment">
					<input type="hidden" name="id" value="<?php echo (int) $rid; ?>"><input type="hidden" name="redirect_to" value="<?php echo esc_attr( $here_url ); ?>">
					<button type="submit" class="rd-btn is-ghost" title="Email nhắc khi còn 3 ngày hết hạn nộp hồ sơ; thông báo khi hội đồng có văn bản mới">☆ Lưu tin · nhắc hạn nộp hồ sơ</button>
				</form>
			<?php endif; ?>
			<?php if ( ! $rd_exam_stage ) : ?>
			<p class="rd-hero-note"><?php echo $rd_exam_stage ? 'Đã nộp hồ sơ? Ôn tiếp theo vòng đang thi ở ngay bên dưới.' : ( $can_cq ? 'Miễn phí: lộ trình ôn theo văn bản của kỳ thi, đề gắn với tin này, tiến độ sẵn sàng và báo ngay khi hội đồng có thông báo mới.' : 'Đợt tuyển dụng đã kết thúc — trang được giữ lại để tham khảo.' ); ?></p>
			<?php endif; ?>
		</div>
		<div class="rd-metrics">
			<div class="rd-metric">
				<span>Chỉ tiêu<?php echo 'position' === $rd_mode ? ' vị trí' : ''; ?></span>
				<?php if ( 'position' === $rd_mode ) : ?>
					<b><?php echo ! empty( $position['quantity'] ) ? esc_html( $fmt_n( (int) $position['quantity'] ) ) : '—'; ?></b>
					<small><?php echo $multi ? esc_html( 'Cả thông báo: ' . $fmt_n( $total ) . ' chỉ tiêu' ) : 'Theo thông báo gốc'; ?></small>
				<?php else : ?>
					<b><?php echo $total > 0 ? esc_html( $fmt_n( $total ) ) : '—'; ?></b>
					<small><?php echo esc_html( count( $positions ) > 0 ? count( $positions ) . ' vị trí tuyển dụng' : 'Xem thông báo gốc' ); ?></small>
				<?php endif; ?>
			</div>
			<div class="rd-metric">
				<span>Hạn nhận hồ sơ</span>
				<b><?php echo esc_html( '' !== $deadline ? cvc_format_date_vn( $deadline ) : 'Chưa rõ hạn nộp' ); ?></b>
				<small>
					<?php
					if ( '' === $deadline ) {
						echo '' !== $auto_exp && $is_open ? esc_html( 'Xem hạn trong văn bản gốc · tin tự ẩn sau ' . cvc_format_date_vn( $auto_exp ) ) : 'Cần đối chiếu văn bản gốc';
					} elseif ( $dl_unver ) {
						echo 'Chưa có trích dẫn — đối chiếu bản gốc';
					} elseif ( $is_open && null !== $days_left ) {
						echo esc_html( 0 === $days_left ? 'Hết hạn cuối ngày hôm nay' : 'Còn ' . $days_left . ' ngày' );
					} else {
						echo 'Đã hết hạn';
					}
					?>
				</small>
			</div>
			<div class="rd-metric">
				<span>Hình thức</span>
				<b><?php echo esc_html( '' !== $p_method ? $p_method : ( '' !== $method_label ? $method_label : 'Theo thông báo' ) ); ?></b>
				<small><?php echo esc_html( '' !== $p_type ? $p_type : ( '' !== $type_lbl ? $type_lbl : 'Kiểm tra thông báo gốc' ) ); ?></small>
			</div>
			<a class="rd-metric is-link" href="#xac-minh">
				<span>Điểm xác minh</span>
				<b><?php echo null !== $vv['score'] ? (int) $vv['score'] . '<i>/100</i>' : '—'; ?></b>
				<small><?php echo esc_html( $vv['label'] ); ?></small>
			</a>
		</div>
	</header>

	<?php if ( $in_progress ) : ?>
		<div class="rd-banner is-mid">
			<b><?php echo esc_html( 'result' === $stage ? 'Đợt tuyển dụng đã có kết quả.' : 'Đã hết hạn nhận phiếu đăng ký — đợt tuyển dụng đang được tổ chức.' ); ?></b>
			<span>Theo dõi danh sách, triệu tập, tài liệu ôn tập, lịch thi và kết quả ở mục <a href="#van-ban-dot">Văn bản của đợt tuyển</a>.</span>
		</div>
	<?php elseif ( $rd_exam_stage ) : ?>
		<p class="rd-prev-nothd">Chưa nộp hồ sơ? <a href="<?php echo esc_url( add_query_arg( 'con-han', 1, cvc_positions_url() ) ); ?>">Xem vị trí đang nhận hồ sơ →</a></p>
	<?php elseif ( ! $is_open ) : ?>
		<div class="rd-banner is-off">
			<b><?php echo 'expired' === $status ? 'Đợt tuyển dụng này đã hết hạn.' : 'Đã quá hạn nộp hồ sơ của đợt tuyển dụng này.'; ?></b>
			<span>Trang được giữ lại để tham khảo. <a href="<?php echo esc_url( add_query_arg( 'con-han', 1, cvc_positions_url() ) ); ?>">Xem các vị trí đang nhận hồ sơ →</a></span>
		</div>
	<?php endif; ?>

	<?php
	// 26/12/2026: menu dính + cắt khối cột chính để xếp theo vòng đang thi (xem cuối cột).
	$rd_blk = array();
	$rd_cut = static function ( string $k ) use ( &$rd_blk ): void {
		$rd_blk[ $k ] = (string) ob_get_clean();
		ob_start();
	};
	ob_start();
	?>
	<div class="rd-layout">
	<div class="rd-col">
	<?php $rd_cut( 'pre' ); ?>

	<?php
	/* ============ CƠ HỘI ĐANG XEM (chế độ vị trí) ============ */
	if ( $position ) :
		$units = (array) ( $position['units'] ?? array() );
		?>
		<section class="rd-current" id="vi-tri-nay" aria-labelledby="rd-cur-h">
			<div class="rd-current-head">
				<div>
					<p class="rd-eyebrow is-light">Cơ hội đang xem<?php echo ! empty( $position['code'] ) ? ' · ' . esc_html( (string) $position['code'] ) : ''; ?></p>
					<h2 id="rd-cur-h"><?php echo esc_html( $p_name ); ?></h2>
					<p><?php echo esc_html( $agency_name . ( '' !== $location ? ' · ' . $location : '' ) ); ?></p>
				</div>
				<span class="rd-pill <?php echo esc_attr( $st_class ); ?>"><?php echo esc_html( $is_open ? ( '' === $deadline ? 'Chưa rõ hạn nộp' : 'Đang nhận hồ sơ' ) : ( $in_progress ? 'Đang tổ chức' : 'Đã hết hạn' ) ); ?></span>
			</div>
			<div class="rd-current-body">
				<dl class="rd-facts is-3">
					<div><dt>Chức danh / vị trí</dt><dd><?php echo esc_html( $p_name ); ?></dd></div>
					<div><dt>Chỉ tiêu tuyển</dt><dd><?php echo ! empty( $position['quantity'] ) ? esc_html( $fmt_n( (int) $position['quantity'] ) ) : 'Theo thông báo gốc'; ?></dd></div>
					<div><dt>Hạn nộp hồ sơ</dt><dd><?php echo esc_html( '' !== $deadline ? cvc_format_date_vn( $deadline ) : 'Chưa rõ hạn nộp' ); ?></dd></div>
					<div class="is-wide"><dt>Trình độ</dt><dd><?php echo esc_html( ! empty( $position['education_level'] ) ? (string) $position['education_level'] : 'Theo thông báo gốc' ); ?></dd></div>
					<div class="is-wide"><dt>Ngành, chuyên ngành</dt><dd><?php echo esc_html( ! empty( $position['major_requirements'] ) ? (string) $position['major_requirements'] : 'Theo thông báo gốc' ); ?></dd></div>
					<?php if ( '' !== $p_type || '' !== $p_method ) : ?>
						<div><dt>Loại · phương thức</dt><dd><?php echo esc_html( implode( ' · ', array_filter( array( $p_type, $p_method ) ) ) ); ?></dd></div>
					<?php endif; ?>
					<?php if ( ! empty( $position['level'] ) ) : ?>
						<div><dt>Cấp / nhóm</dt><dd><?php echo esc_html( (string) $position['level'] ); ?></dd></div>
					<?php endif; ?>
					<?php if ( ! empty( $position['experience_requirements'] ) ) : ?>
						<div class="is-wide"><dt>Kinh nghiệm</dt><dd><?php echo esc_html( (string) $position['experience_requirements'] ); ?></dd></div>
					<?php endif; ?>
				</dl>

				<?php if ( ! empty( $position['job_description'] ) || ! empty( $position['requirements'] ) || $pos_req ) : ?>
					<div class="rd-block">
						<h3>Yêu cầu riêng của vị trí <small>(trích từ thông báo)</small></h3>
						<?php if ( ! empty( $position['job_description'] ) ) : ?><p><b>Mô tả công việc:</b> <?php echo esc_html( (string) $position['job_description'] ); ?></p><?php endif; ?>
						<?php if ( ! empty( $position['requirements'] ) ) : ?><p><b>Yêu cầu:</b> <?php echo esc_html( (string) $position['requirements'] ); ?></p><?php endif; ?>
						<?php if ( $pos_req ) : ?>
							<ul class="rd-list"><?php foreach ( $pos_req as $line ) : ?><li><?php echo cvc_notice_text( $line ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?></ul>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $position['exam_subjects'] ) ) : ?>
					<div class="rd-block">
						<h3>Môn thi</h3>
						<p class="rd-tags">
							<?php foreach ( (array) $position['exam_subjects'] as $s ) : ?>
								<span class="rd-tag"><?php echo esc_html( (string) ( $s['name'] ?? '' ) . ( ! empty( $s['is_required'] ) ? ' (bắt buộc)' : '' ) ); ?></span>
							<?php endforeach; ?>
						</p>
					</div>
				<?php endif; ?>

				<?php if ( $units ) : ?>
					<div class="rd-block">
						<h3>Cơ quan, đơn vị và chỉ tiêu</h3>
						<ul class="rd-units">
							<?php foreach ( $units as $u ) : ?>
								<li><span><?php echo esc_html( (string) ( $u['agency_name'] ?? '' ) ); ?><?php echo ! empty( $u['note'] ) ? ' <em>(' . esc_html( (string) $u['note'] ) . ')</em>' : ''; ?></span><b><?php echo (int) ( $u['quota'] ?? 0 ); ?></b></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<div class="rd-current-foot">
					<p><b>Văn bản dùng chung với cả thông báo</b><span>Điều kiện chung, hồ sơ, lịch trình và <?php echo count( $attachments ) > 0 ? esc_html( count( $attachments ) . ' tệp đính kèm' ) : 'nguồn gốc'; ?> bên dưới áp dụng cho mọi vị trí của thông báo.</span></p>
					<?php if ( $multi ) : ?>
						<a class="rd-btn" href="<?php echo esc_url( $rec_url ); ?>">Xem cả thông báo (<?php echo count( $positions ); ?> vị trí) ↗</a>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php $rd_cut( 'cur' ); ?>
	<?php
	/* ============ MỘT THÔNG BÁO — NHIỀU CƠ HỘI ============ */
	if ( $multi ) :
		$cards = $positions;
		if ( $position ) {
			$cards = array_values( array_filter( $positions, fn ( $p ) => (int) ( $p['id'] ?? 0 ) !== $pos_id ) );
		}
		$shown = array_slice( $cards, 0, 6 );
		?>
		<section class="rd-card" id="co-hoi" aria-labelledby="rd-op-h">
			<div class="rd-card-head">
				<h2 id="rd-op-h"><span class="rd-ico" aria-hidden="true">⌘</span><?php echo $position ? 'Các vị trí khác trong cùng thông báo' : esc_html( 'Một thông báo — ' . count( $positions ) . ' cơ hội tuyển dụng' ); ?></h2>
				<span class="rd-badge"><?php echo esc_html( $fmt_n( $total ) ); ?> chỉ tiêu</span>
			</div>
			<?php if ( ! $position ) : ?>
				<div class="rd-op-intro">
					<span class="rd-ico is-soft" aria-hidden="true">↗</span>
					<p><b>Mỗi vị trí có trang riêng</b>Xem điều kiện, chỉ tiêu và lưu mục tiêu ôn thi theo đúng vị trí bạn dự tuyển. Tất cả cùng tham chiếu văn bản gốc và tệp đính kèm của thông báo này.</p>
				</div>
			<?php endif; ?>
			<div class="rd-op-grid">
				<?php foreach ( $shown as $p ) : ?>
					<?php
					$grp = cvc_rd_pos_group( $p );
					$sub = implode( ' · ', array_filter( array( ! empty( $p['education_level'] ) ? cvc_rd_clip( (string) $p['education_level'], 70 ) : '', ! empty( $p['major_requirements'] ) ? cvc_rd_clip( (string) $p['major_requirements'], 90 ) : '' ) ) );
					?>
					<article class="rd-op">
						<p class="rd-tags">
							<?php if ( ! empty( $p['code'] ) ) : ?><span class="rd-tag is-code"><?php echo esc_html( (string) $p['code'] ); ?></span><?php endif; ?>
							<?php if ( '' !== $grp ) : ?><span class="rd-tag"><?php echo esc_html( cvc_rd_clip( $grp, 40 ) ); ?></span><?php endif; ?>
							<?php if ( ! empty( $p['recruitment_method_label'] ) ) : ?><span class="rd-tag"><?php echo esc_html( (string) $p['recruitment_method_label'] ); ?></span><?php endif; ?>
						</p>
						<?php
						// 02/01/2027: nút sổ tay ở thẻ vị trí; nhóm tin Ban QLDA / đất đai: theo loại nghề của vị trí + nút cẩm nang vị trí.
						$rd_ng    = function_exists( 'cvc_ts_nghe_for' ) && $rid > 0 ? cvc_ts_nghe_for( cvc_ts_books( $rid ), (string) ( $p['name'] ?? '' ) ) : array( 'book' => null, 'guide' => null );
						$rd_op_bk = $rd_ng['book'] ?? ( function_exists( 'cvc_ts_book_for' ) && $rid > 0 ? cvc_ts_book_for( (array) ( cvc_ts_books( $rid )['books'] ?? array() ), (string) ( $p['name'] ?? '' ) . ' ' . $grp, '', 2 ) : null );
						?>
						<h3><a href="<?php echo esc_url( cvc_position_url( (string) ( $p['slug'] ?? '' ) ) ); ?>"><?php echo esc_html( (string) ( $p['name'] ?? '' ) ); ?></a><?php echo $rd_op_bk ? cvc_ts_book_btn( $rd_op_bk ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo ! empty( $rd_ng['guide'] ) ? cvc_ts_guide_btn( $rd_ng['guide'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></h3>
						<p class="rd-op-sub"><?php echo esc_html( '' !== $sub ? $sub : 'Điều kiện theo thông báo gốc.' ); ?></p>
						<p class="rd-tags">
							<span class="rd-tag is-soft">Chỉ tiêu: <?php echo ! empty( $p['quantity'] ) ? (int) $p['quantity'] : 'xem bản gốc'; ?></span>
							<?php if ( ! empty( $p['units'] ) && count( (array) $p['units'] ) > 1 ) : ?><span class="rd-tag is-soft"><?php echo count( (array) $p['units'] ); ?> cơ quan</span><?php endif; ?>
						</p>
						<a class="rd-btn is-block" href="<?php echo esc_url( cvc_position_url( (string) ( $p['slug'] ?? '' ) ) ); ?>">Xem trang vị trí ↗</a>
					</article>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $cards ) > count( $shown ) ) : ?>
				<p class="rd-card-more"><a href="#vi-tri">Xem đủ <?php echo count( $positions ); ?> vị trí trong bảng chỉ tiêu ↓</a></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php $rd_cut( 'opp' ); ?>
	<!-- ============ ĐIỂM XÁC MINH (công khai: điểm, mức, nhãn) ============ -->
	<section class="rd-card" id="xac-minh" aria-labelledby="rd-ver-h">
		<div class="rd-card-head">
			<h2 id="rd-ver-h"><span class="rd-ico is-gold" aria-hidden="true">✓</span>Điểm xác minh thông báo</h2>
			<span class="rd-badge is-gold">Minh bạch nguồn dữ liệu</span>
		</div>
		<div class="rd-ver <?php echo esc_attr( $vv['class'] ); ?>">
			<div class="rd-ring" style="--p:<?php echo (int) ( $vv['score'] ?? 0 ); ?>" role="img" aria-label="<?php echo esc_attr( null !== $vv['score'] ? 'Điểm xác minh ' . $vv['score'] . ' trên 100' : 'Chưa có điểm xác minh' ); ?>">
				<div><b><?php echo null !== $vv['score'] ? (int) $vv['score'] : '—'; ?><i>/100</i></b><small>Điểm xác minh</small></div>
			</div>
			<div class="rd-ver-body">
				<h3><?php echo esc_html( $vv['label'] ); ?>
					<?php
					$lvl_txt = array( 'is-high' => 'Mức cao', 'is-good' => 'Mức khá', 'is-mid' => 'Một phần', 'is-low' => 'Mức thấp', 'is-conflict' => 'Có mâu thuẫn' );
					?>
					<span class="rd-pill <?php echo esc_attr( $vv['class'] ); ?>">● <?php echo esc_html( $lvl_txt[ $vv['class'] ] ?? '' ); ?></span>
				</h3>
				<p><?php echo esc_html( $vv['copy'] ); ?></p>
				<?php if ( $ver ) : ?>
					<p class="rd-tags">
						<span class="rd-tag<?php echo ! empty( $ver['official_source'] ) ? ' is-ok' : ''; ?>">Nguồn chính thức: <?php echo ! empty( $ver['official_source'] ) ? 'có' : 'chưa có'; ?></span>
						<span class="rd-tag<?php echo ! empty( $ver['original_file'] ) ? ' is-ok' : ''; ?>">Văn bản gốc: <?php echo ! empty( $ver['original_file'] ) ? 'đã lưu' : 'chưa lưu'; ?></span>
						<span class="rd-tag<?php echo 3 === (int) ( $ver['key_dates_verified'] ?? 0 ) ? ' is-ok' : ''; ?>">Mốc ngày có trích dẫn: <?php echo (int) ( $ver['key_dates_verified'] ?? 0 ); ?>/3</span>
						<span class="rd-tag<?php echo ! empty( $ver['human_reviewed'] ) ? ' is-ok' : ''; ?>">Kiểm duyệt: <?php echo ! empty( $ver['human_reviewed'] ) ? 'đã đối chiếu' : 'chưa có người duyệt'; ?></span>
						<?php if ( ! empty( $ver['last_checked_at'] ) ) : ?>
							<span class="rd-tag">Kiểm tra nguồn: <?php echo esc_html( wp_date( 'd/m/Y', strtotime( (string) $ver['last_checked_at'] ) ) ); ?></span>
						<?php endif; ?>
					</p>
				<?php endif; ?>
				<?php if ( $warnings ) : ?>
					<ul class="rd-warn"><?php foreach ( $warnings as $w ) : ?><li><?php echo esc_html( $w ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
			</div>
		</div>
		<p class="rd-card-foot">Điểm phản ánh mức độ đầy đủ và truy vết được của bằng chứng (nguồn, tệp gốc, trích dẫn ngày tháng, kiểm duyệt), không phải xác nhận pháp lý. Ngày không có trong văn bản được ghi “chưa rõ”, không suy đoán. Hệ thống tính lại hằng ngày.</p>
	</section>

	<?php $rd_cut( 'verify' ); ?>
	<!-- ============ TỔNG QUAN ============ -->
	<section class="rd-card" id="tong-quan" aria-labelledby="rd-ov-h">
		<div class="rd-card-head">
			<h2 id="rd-ov-h"><span class="rd-ico" aria-hidden="true">▥</span>Tổng quan thông báo</h2>
			<button type="button" class="rd-btn is-sm" data-rd-share data-url="<?php echo esc_url( $here_url ); ?>" data-title="<?php echo esc_attr( 'position' === $rd_mode ? 'Tuyển dụng ' . $p_name : $title ); ?>">Chia sẻ ↗</button>
		</div>
		<dl class="rd-facts is-grid">
			<?php if ( 'position' === $rd_mode ) : ?>
				<div class="is-full"><dt>Thông báo</dt><dd><a href="<?php echo esc_url( $rec_url ); ?>"><?php echo esc_html( $title ); ?></a></dd></div>
			<?php endif; ?>
			<div><dt>Cơ quan tuyển dụng</dt><dd><?php echo esc_html( '' !== $agency_name ? $agency_name : 'Chưa rõ' ); ?></dd></div>
			<div><dt>Địa điểm</dt><dd><?php echo esc_html( '' !== $location ? $location : 'Theo thông báo gốc' ); ?></dd></div>
			<div><dt>Ngày ban hành</dt><dd><?php echo esc_html( ! empty( $details['issued_date'] ) ? (string) $details['issued_date'] : ( ! empty( $dates['announcement_date'] ) ? cvc_format_date_vn( (string) $dates['announcement_date'] ) : 'Chưa có dữ liệu' ) ); ?></dd></div>
			<div><dt>Số hiệu văn bản</dt><dd><?php echo esc_html( '' !== $doc_number ? $doc_number : 'Chưa có dữ liệu' ); ?></dd></div>
			<div><dt>Loại tuyển dụng</dt><dd><?php echo esc_html( '' !== $type_lbl ? $type_lbl : 'Theo điều kiện tuyển dụng' ); ?></dd></div>
			<div><dt>Vị trí · chỉ tiêu</dt><dd><?php echo esc_html( count( $positions ) . ' vị trí · ' . ( $total > 0 ? $fmt_n( $total ) . ' chỉ tiêu' : 'chỉ tiêu theo bản gốc' ) ); ?></dd></div>
			<?php foreach ( array( 'application_start_date' => 'Bắt đầu nhận hồ sơ', 'application_deadline' => 'Hạn nhận hồ sơ' ) as $k => $lbl ) : ?>
				<div>
					<dt><?php echo esc_html( $lbl ); ?></dt>
					<dd><?php echo esc_html( ! empty( $dates[ $k ] ) ? cvc_format_date_vn( (string) $dates[ $k ] ) : ( 'application_deadline' === $k ? 'Chưa rõ hạn nộp' : 'Chưa rõ — xem bản gốc' ) ); ?></dd>
					<?php $ev = $evidence[ $k ] ?? null; ?>
					<?php if ( is_array( $ev ) && ! empty( $ev['snippet'] ) ) : ?>
						<details class="rd-cite"><summary>✓ Trích dẫn văn bản</summary><p>“<?php echo esc_html( (string) $ev['snippet'] ); ?>”<small><?php echo esc_html( 'Nguồn: ' . (string) ( $ev['source'] ?? '' ) . ( ! empty( $ev['note'] ) ? ' — ' . $ev['note'] : '' ) ); ?></small></p></details>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<div><dt>Hình thức</dt><dd><?php echo esc_html( '' !== $method_label ? $method_label : 'Theo thông báo gốc' ); ?></dd></div>
		</dl>

		<div class="rd-card-body" id="noi-dung">
			<?php cvc_render_recruitment_employer_block( $recruitment ); // Cổng đơn vị (21/10/2026): nhãn đơn vị + văn bản cập nhật đợt. ?>
			<?php if ( '' !== $summary ) : ?>
				<div class="rd-prose"><?php echo cvc_notice_text( $summary ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>

			<?php if ( $changes ) : ?>
				<div class="rd-changes" id="thay-doi">
					<h3>Đã điều chỉnh so với thông báo ban đầu</h3>
					<ul>
						<?php foreach ( $changes as $ch ) : ?>
							<?php
							$fmtv = static fn ( $v ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? cvc_format_date_vn( (string) $v ) : (string) $v;
							?>
							<li><b><?php echo esc_html( (string) ( $ch['field_label'] ?? '' ) ); ?>:</b>
								<?php if ( null !== ( $ch['old_value'] ?? null ) && '' !== (string) $ch['old_value'] ) : ?><s><?php echo esc_html( $fmtv( $ch['old_value'] ) ); ?></s> →<?php endif; ?>
								<b class="is-new"><?php echo esc_html( $fmtv( $ch['new_value'] ?? '' ) ); ?></b>
								<?php if ( ! empty( $ch['source_doc_number'] ) ) : ?><small>(theo văn bản số <?php echo esc_html( (string) $ch['source_doc_number'] ); ?>)</small><?php elseif ( ! empty( $ch['note'] ) && 0 === strpos( (string) $ch['note'], 'Đơn vị đính chính' ) ) : ?><small>(<?php echo esc_html( (string) $ch['note'] ); ?><?php echo ! empty( $ch['created_at'] ) ? ', ' . esc_html( wp_date( 'd/m/Y', strtotime( (string) $ch['created_at'] ) ) ) : ''; ?>)</small><?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="rd-callout">
				<span aria-hidden="true">ⓘ</span>
				<p>
					<?php if ( $collected ) : ?>
						<b>Thông tin sưu tầm, chưa có văn bản trên cổng thông tin chính thức.</b> Nguồn: <?php echo esc_html( (string) ( $source_info['label'] ?? 'Nguồn sưu tầm' ) ); ?>. Liên hệ trực tiếp đơn vị tuyển dụng để xác nhận trước khi nộp hồ sơ.
					<?php else : ?>
						<b>Đọc bản gốc trước khi quyết định.</b> Nội dung trên trang được trích từ văn bản của cơ quan tuyển dụng; khi có khác biệt, căn cứ theo văn bản gốc<?php echo '' !== $source_url ? ' tại <a href="' . esc_url( $source_url ) . '" target="_blank" rel="noopener nofollow">' . esc_html( (string) ( $source_info['name'] ?? ( wp_parse_url( $source_url, PHP_URL_HOST ) ?: 'trang gốc' ) ) ) . '</a>' : ''; ?>.
					<?php endif; ?>
				</p>
			</div>
		</div>
	</section>

	<?php $rd_cut( 'overview' ); ?>
	<!-- ============ VỊ TRÍ VÀ CHỈ TIÊU ============ -->
	<section class="rd-card" id="vi-tri" aria-labelledby="rd-pos-h">
		<div class="rd-card-head">
			<h2 id="rd-pos-h"><span class="rd-ico" aria-hidden="true">☷</span>Vị trí và chỉ tiêu tuyển dụng</h2>
			<span class="rd-badge"><?php echo count( $positions ); ?> vị trí</span>
		</div>
		<?php if ( ! $positions ) : ?>
			<p class="rd-card-body rd-muted">Chưa có danh sách vị trí chi tiết cho đợt này — xem thông báo gốc.</p>
		<?php else : ?>
			<?php
			$groups = array_values( array_unique( array_filter( array_map( 'cvc_rd_pos_group', $positions ) ) ) );
			?>
			<div class="rd-card-body">
				<p class="rd-muted">Tra cứu nhanh các vị trí; bấm “Chi tiết” để mở trang riêng của từng vị trí. Đối chiếu mã vị trí và điều kiện trong thông báo gốc.</p>
				<?php if ( count( $positions ) > 4 ) : ?>
					<div class="rd-tools">
						<label class="rd-search"><span aria-hidden="true">⌕</span><input type="search" id="rd-pos-q" placeholder="Tìm tên vị trí, mã vị trí, chuyên ngành…" aria-label="Tìm vị trí trong thông báo"></label>
						<?php if ( count( $groups ) > 1 ) : ?>
							<select id="rd-pos-g" aria-label="Lọc theo nhóm">
								<option value="">Tất cả nhóm</option>
								<?php foreach ( $groups as $g ) : ?><option value="<?php echo esc_attr( $g ); ?>"><?php echo esc_html( cvc_rd_clip( $g, 50 ) ); ?></option><?php endforeach; ?>
							</select>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<div class="rd-table-wrap">
					<table class="rd-table" id="rd-pos-table">
						<thead><tr><th>Vị trí / mã</th><th>Nhóm</th><th class="is-num">Chỉ tiêu</th><th>Trình độ, chuyên ngành</th><th><span class="screen-reader-text">Thao tác</span></th></tr></thead>
						<tbody>
							<?php
							// 26/12/2026 (Claude, P3): nhóm vị trí theo cấp học (MN → TH → THCS → THPT → khác) khi tin có từ 2 cấp; giữ thứ tự gốc trong nhóm.
							$rd_lv_name = array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'THCS', 'THPT' => 'THPT', '' => 'Vị trí khác' );
							$rd_pos_lv  = array();
							foreach ( $positions as $pi => $p ) {
								$rd_pos_lv[ $pi ] = function_exists( 'cvc_rd_level_of' ) ? cvc_rd_level_of( (string) ( $p['name'] ?? '' ) ) : '';
							}
							$rd_lv_used = array_unique( array_values( $rd_pos_lv ) );
							$rd_lv_grp  = count( $rd_lv_used ) > 1;
							$rd_pos_ord = array_keys( $positions );
							if ( $rd_lv_grp ) {
								$rank = array_flip( array_keys( $rd_lv_name ) );
								usort( $rd_pos_ord, static fn ( $a, $b ) => ( ( $rank[ $rd_pos_lv[ $a ] ] ?? 9 ) <=> ( $rank[ $rd_pos_lv[ $b ] ] ?? 9 ) ) ?: ( $a <=> $b ) );
							}
							$rd_lv_last = null;
							?>
							<?php foreach ( $rd_pos_ord as $pi ) : $p = $positions[ $pi ]; ?>
								<?php
								if ( $rd_lv_grp && $rd_pos_lv[ $pi ] !== $rd_lv_last ) {
									$rd_lv_last = $rd_pos_lv[ $pi ];
									$rd_lv_rows = array_filter( $rd_pos_lv, static fn ( $l ) => $l === $rd_lv_last );
									$rd_lv_q    = array_sum( array_map( static fn ( $k ) => (int) ( $positions[ $k ]['quantity'] ?? 0 ), array_keys( $rd_lv_rows ) ) );
									echo '<tr class="rd-pos-lv"><th colspan="5">' . esc_html( $rd_lv_name[ $rd_lv_last ] ?? 'Vị trí khác' ) . ' <small>· ' . count( $rd_lv_rows ) . ' vị trí' . ( $rd_lv_q ? ' · ' . $rd_lv_q . ' chỉ tiêu' : '' ) . '</small></th></tr>';
								}
								$grp   = cvc_rd_pos_group( $p );
								$cond  = implode( ' · ', array_filter( array( ! empty( $p['education_level'] ) ? cvc_rd_clip( (string) $p['education_level'], 60 ) : '', ! empty( $p['major_requirements'] ) ? cvc_rd_clip( (string) $p['major_requirements'], 110 ) : '' ) ) );
								$is_me = $position && (int) ( $p['id'] ?? 0 ) === $pos_id;
								$hay   = mb_strtolower( implode( ' ', array( $p['name'] ?? '', $p['code'] ?? '', $p['major_requirements'] ?? '', $p['education_level'] ?? '' ) ), 'UTF-8' );
								?>
								<tr<?php echo $is_me ? ' class="is-cur"' : ''; ?> data-q="<?php echo esc_attr( $hay ); ?>" data-g="<?php echo esc_attr( $grp ); ?>">
									<td data-l="Vị trí"><b><?php echo esc_html( (string) ( $p['name'] ?? '' ) ); ?></b><?php echo ! empty( $p['code'] ) ? '<small>Mã: ' . esc_html( (string) $p['code'] ) . '</small>' : ''; ?><?php echo ! empty( $p['is_sensitive'] ) ? '<small class="is-red">Cơ mật, trọng yếu</small>' : ''; ?></td>
									<td data-l="Nhóm"><?php echo esc_html( '' !== $grp ? cvc_rd_clip( $grp, 40 ) : '—' ); ?></td>
									<td data-l="Chỉ tiêu" class="is-num"><?php echo ! empty( $p['quantity'] ) ? (int) $p['quantity'] : '—'; ?></td>
									<td data-l="Điều kiện"><?php echo '' !== $cond ? esc_html( $cond ) : '<span class="rd-tag is-gold">Xem bản gốc</span>'; ?></td>
									<td class="is-act">
										<?php if ( $is_me ) : ?>
											<span class="rd-tag is-ok">Đang xem</span>
										<?php elseif ( ! empty( $p['slug'] ) ) : ?>
											<a class="rd-btn is-sm" href="<?php echo esc_url( cvc_position_url( (string) $p['slug'] ) ); ?>">Chi tiết</a>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="rd-empty" id="rd-pos-empty" hidden>Không có vị trí khớp từ khóa.</p>
				<p class="rd-muted rd-small">ⓘ Tổng: <?php echo esc_html( $fmt_n( $total ) ); ?> chỉ tiêu. Số liệu theo biểu chỉ tiêu / văn bản của cơ quan tuyển dụng.</p>
			</div>
		<?php endif; ?>
	</section>

	<?php $rd_cut( 'positions' ); ?>
	<?php
	// 11/12/2026: danh mục ôn tập chính thức (đợt 2) đứng trước đề dự đoán. ($rd_has_official tính ở phần dữ liệu.)
	if ( $rd_has_official && ! empty( $study_plan['essay'] ) && function_exists( 'cvc_rd_render_essay_syllabus' ) ) {
		cvc_rd_render_essay_syllabus( $study_plan, $recruitment );
		$subjects = array();
	} elseif ( $rd_has_official ) {
		cvc_rd_render_official_syllabus( $study_plan, $recruitment );
		// 11/12/2026: đã có danh mục chính thức -> bỏ phần "Môn thi" gom theo môn của ngân hàng câu hỏi (tên môn chung,
		// lẫn văn bản của đề dự đoán) để không mâu thuẫn với danh mục của Hội đồng.
		$subjects = array();
	}
	// 28/10/2026: đề riêng của tin đặt ngay sau bảng vị trí (trước kho tài liệu, hồ sơ ôn thi).
	if ( $personal ) {
		cvc_rd_render_personal_exams( $personal, is_array( $position ) ? (string) ( $position['name'] ?? '' ) : '', mb_strtolower( $type_lbl ), (array) ( $recruitment['personal_exams_pricing'] ?? array() ), (int) ( $recruitment['id'] ?? 0 ), $rd_has_official ? (array) ( $study_plan['match'] ?? array( 'pct' => null ) ) : array(), array_values( array_map( static fn ( $x ) => (string) preg_replace( '/^Miễn phần thi ngoại ngữ[^:]*:\s*/u', '', (string) $x ), array_filter( (array) ( $recruitment['details']['specific_requirements'] ?? array() ), static fn ( $x ) => 0 === mb_stripos( (string) $x, 'Miễn phần thi ngoại ngữ' ) ) ) ) );
		// 02/11/2026: khách làm thử 5 câu đề riêng của tin, không cần đăng nhập.
		if ( function_exists( 'cvc_trial_widget' ) ) {
			cvc_trial_widget( array( 'source' => 'recruitment', 'ref' => (string) ( $recruitment['slug'] ?? '' ), 'recruitment_id' => (int) ( $recruitment['id'] ?? 0 ), 'province_id' => (int) ( $province['id'] ?? 0 ), 'geo_kind' => 'civil_servant' === ( $recruitment['recruitment_type'] ?? '' ) ? 'civil' : 'public', 'title' => 'Làm thử 5 câu đề riêng của tin này', 'continue' => (string) cvc_recruitment_url( (string) ( $recruitment['slug'] ?? '' ) ) . '#de-rieng' ) );
		}
	} elseif ( 'building' === ( $recruitment['personal_exams_state'] ?? '' ) ) {
		?>
		<section class="rd-card rd-pe-building" id="de-rieng" aria-labelledby="rd-pe-h">
			<div class="rd-card-head"><h2 id="rd-pe-h"><span class="rd-ico" aria-hidden="true">✎</span>Đề thi trắc nghiệm dành riêng cho tin này</h2></div>
			<div class="rd-card-body">
				<p class="rd-pe-wait"><span class="rd-pe-spin" aria-hidden="true"></span><b>Đang tạo đề riêng cho tin này</b> – thường xong trong 30 phút. Đề được biên soạn theo căn cứ của thông báo và từng nhóm vị trí; tải lại trang sau ít phút để luyện.</p>
				<?php if ( $exams ) : ?><p class="rd-muted rd-small">Trong lúc chờ, bạn có thể luyện <a href="#ho-so-on-thi">đề luyện chung</a> (chưa riêng cho tin này).</p><?php endif; ?>
			</div>
		</section>
		<?php
	}
	?>

	<?php
	// 27/12/2026 (anh Nhật: mọi tin có trắc nghiệm có khối "Ôn phủ toàn bộ luật vòng 1" như tin Mỹ Đức): tin chưa có
	// đề theo tin (RP) hoặc nhóm RP chưa có bộ phủ -> khối cấp tin. Bỏ qua: kỳ thi viết / xét tuyển, tin đã có bộ phủ theo danh mục.
	$rd_law    = (array) ( $recruitment['law_coverage'] ?? array() );
	$rd_pe_cov = (bool) array_filter( $personal, static function ( $g ) {
		$c = (array) ( $g['coverage'] ?? $g['round2']['coverage'] ?? array() );
		return ! empty( $c['sector']['exams'] ) || ! empty( $c['common']['exams'] );
	} );
	if ( $rd_law && ! $rd_pe_cov && ! $rd_essay && empty( $study_plan['coverage_sets'] ) && function_exists( 'cvc_rd_render_law_coverage' ) ) {
		cvc_rd_render_law_coverage( $rd_law );
	}
	?>

	<?php
	$rd_cut( 'r1' );
	// 25/12/2026: Tủ sách kỳ thi – tự hiện khi tin có sách đã xuất bản.
	if ( function_exists( 'cvc_ts_render_block' ) ) {
		cvc_ts_render_block( $rid, $here_url );
	}
	$rd_cut( 'books' );
	// Vòng 7: đề ôn tập do Công Viên Chức biên soạn (kiến thức chung / nhóm ngành).
	if ( $gen_sets && function_exists( 'cvc_rd_render_general_sets' ) ) {
		cvc_rd_render_general_sets( $gen_sets, (bool) $rd_has_official, 'expired' === $status );
	}
	$rd_cut( 'r1b' );
	// 22/12/2026: kỳ thi có vòng 2 thực hành giảng dạy đã cài sẵn trong Phòng tập giảng. ($rd_tp tính ở phần dữ liệu.)
	if ( $rd_tp ) :
		?>
		<section class="rd-card" id="tap-giang" style="border-top:4px solid #c9a05a">
			<h2>Vòng 2 thực hành giảng dạy – tập trước ở Phòng tập giảng</h2>
			<ul>
				<?php foreach ( (array) ( $rd_tp['facts'] ?? array() ) as $f ) : ?><li><?php echo esc_html( (string) $f['text'] ); ?> <small>(<?php echo esc_html( (string) $f['source'] ); ?>)</small></li><?php endforeach; ?>
			</ul>
			<?php if ( ! empty( $rd_tp['unknown'] ) ) : ?><p class="rd-small rd-muted"><?php echo esc_html( (string) $rd_tp['unknown'] ); ?></p><?php endif; ?>
			<?php if ( 'sets' === ( $rd_tp['mode'] ?? '' ) ) : // 26/12/2026: bốc 01 đề 3 câu của vị trí (VD Khương Đình), giờ thi theo cấp học. ?>
			<p>Chọn vị trí, bốc 1 đề luyện của vị trí, <?php echo (int) $rd_tp['prep']; ?> phút chuẩn bị không mở tài liệu, rồi trình bày liền cả 3 câu theo đồng hồ từng phần trong đúng thời gian của cấp học, tự chấm và quay video để xem lại. Miễn phí, không cần đăng nhập.</p>
			<p><a class="rd-btn is-gold" href="<?php echo esc_url( cvc_tp_url( (string) $rd_tp['key'] ) ); ?>">Vào phòng tập giảng – chọn vị trí và bốc đề</a></p>
			<?php else : ?>
			<p>Bốc thăm nội dung đúng lớp, <?php echo (int) $rd_tp['prep']; ?> phút điền phiếu chuẩn bị, <?php echo (int) $rd_tp['teach']; ?> phút giảng theo đồng hồ từng hoạt động, tự chấm theo phiếu 100 điểm. Miễn phí, không cần đăng nhập.</p>
			<p><a class="rd-btn is-gold" href="<?php echo esc_url( cvc_tp_url( (string) $rd_tp['key'] ) ); ?>">Vào phòng tập giảng – thi thử trọn <?php echo (int) $rd_tp['prep'] + (int) $rd_tp['teach']; ?> phút</a></p>
			<?php endif; ?>
		</section>
		<?php
	endif;
	$rd_cut( 'r2tp' );
	// 14/12/2026: kinh nghiệm kỳ thi do thí sinh chia sẻ + thẻ tôn vinh người đóng góp.
	if ( function_exists( 'cvc_rd_render_experiences' ) ) {
		cvc_rd_render_experiences( $recruitment );
	}
	$rd_cut( 'xp' ); // 26/12/2026 (Claude): kinh nghiệm kỳ thi tách riêng – trước ngày thi thu gọn ở chân trang
	// 11/12/2026: người dùng gửi tài liệu ôn tập (quản trị duyệt).
	if ( function_exists( 'cvc_rd_render_syllabus_submit' ) ) {
		cvc_rd_render_syllabus_submit( $recruitment, $rd_has_official );
	}
	?>

	<?php
	// 10/12/2026: nhận email khi có tin tuyển dụng mới cùng tỉnh, cùng loại (đăng ký kép qua email; tài khoản đã xác minh bật ngay).
	if ( function_exists( 'cvc_geo_alert_form' ) && ! empty( $province['id'] ) ) {
		$rd_ga_kind = 'civil_servant' === ( $recruitment['recruitment_type'] ?? '' ) ? 'civil' : 'public';
		cvc_geo_alert_form( array( 'province_id' => (int) $province['id'], 'kind' => $rd_ga_kind, 'source' => 'tin-tuyen-dung', 'title' => 'Nhận email khi ' . ( '' !== $rd_prov ? $rd_prov : 'tỉnh này' ) . ' có tin tuyển dụng ' . ( 'civil' === $rd_ga_kind ? 'công chức' : 'viên chức' ) . ' mới' ) );
	}
	?>

	<?php $rd_cut( 'community' ); ?>
	<!-- ============ KHO TÀI LIỆU ============ -->
	<section class="rd-card" id="tai-lieu" aria-labelledby="rd-doc-h">
		<span id="van-ban-goc" class="rd-anchor" aria-hidden="true"></span>
		<div class="rd-card-head">
			<h2 id="rd-doc-h"><span class="rd-ico" aria-hidden="true">▤</span>Kho tài liệu của thông báo</h2>
			<span class="rd-badge"><?php echo count( $attachments ); ?> tệp</span>
		</div>
		<?php if ( ! $attachments ) : ?>
			<div class="rd-card-body">
				<div class="rd-callout is-plain">
					<span aria-hidden="true">ⓘ</span>
					<p>
						<?php if ( '' !== $source_url ) : ?>
							Thông báo được đăng trực tiếp trên trang của cơ quan, không kèm tệp. Đọc bản gốc tại <a href="<?php echo esc_url( $source_url ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( (string) ( $source_info['name'] ?? ( wp_parse_url( $source_url, PHP_URL_HOST ) ?: 'trang gốc' ) ) ); ?></a> hoặc phần <a href="#toan-van">Toàn văn</a> bên dưới.
						<?php else : ?>
							Chưa lưu được tệp văn bản gốc của thông báo này. Vui lòng liên hệ cơ quan tuyển dụng để nhận văn bản chính thức.
						<?php endif; ?>
					</p>
				</div>
			</div>
		<?php else : ?>
			<div class="rd-card-body">
				<p class="rd-muted">Chọn tệp ở danh mục để xem trước. Tệp PDF hiển thị nguyên bản đã lưu từ cổng thông tin của cơ quan (giữ nguyên dấu, chữ ký, bảng biểu). Văn bản có giá trị pháp lý là bản do cơ quan ban hành.</p>
				<div class="rd-files">
					<div class="rd-filelist" role="tablist" aria-label="Danh mục tệp">
						<p class="rd-filelist-h"><b>Danh mục tệp</b><span><?php echo count( $attachments ); ?> tệp</span></p>
						<?php $rd_fg_prev = ''; $rd_fg_multi = count( array_unique( array_map( fn ( $x ) => (string) ( $x['group'] ?? 'notice' ), $attachments ) ) ) > 1; ?>
						<?php foreach ( $attachments as $i => $a ) : ?>
							<?php
							// 13/12/2026: nhóm tệp (văn bản thông báo / tài liệu ôn tập / tệp bổ sung) – chỉ hiện tiêu đề nhóm khi có từ 2 nhóm.
							$rd_fg = (string) ( $a['group'] ?? 'notice' );
							if ( $rd_fg_multi && $rd_fg !== $rd_fg_prev ) {
								echo '<p class="rd-filegroup">' . esc_html( (string) ( $a['group_label'] ?? '' ) ) . '</p>';
								$rd_fg_prev = $rd_fg;
							}
							$ex    = cvc_rd_ext( (string) ( $a['extension'] ?? '' ) );
							$is_im = in_array( strtolower( (string) ( $a['extension'] ?? '' ) ), array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ), true );
							$has_t = ( isset( $ft_docs[ (int) ( $a['id'] ?? 0 ) ] ) && '' !== trim( $ft_docs[ (int) $a['id'] ] ) ) || ! empty( $a['has_text'] );
							$meta  = array_filter( array( $ex['label'], ! empty( $a['size'] ) ? size_format( (int) $a['size'] ) : '', ! empty( $a['downloaded_at'] ) ? 'lưu ' . wp_date( 'd/m/Y', strtotime( (string) $a['downloaded_at'] ) ) : '' ) );
							?>
							<button type="button" class="rd-file<?php echo 0 === $i ? ' is-cur' : ''; ?>" role="tab" id="rd-ftab-<?php echo (int) $i; ?>" aria-controls="rd-prev-<?php echo (int) $i; ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" data-rd-file="<?php echo (int) $i; ?>">
								<span class="rd-ext <?php echo esc_attr( $ex['class'] ); ?>"><?php echo esc_html( $ex['label'] ); ?></span>
								<span class="rd-file-t">
									<b><?php echo esc_html( sprintf( '%02d', $i + 1 ) . ' · ' . (string) ( $a['title'] ?? '' ?: ( $a['filename'] ?? 'Tệp đính kèm' ) ) ); ?></b>
									<small><?php echo esc_html( implode( ' · ', $meta ) ); ?></small>
									<em class="<?php echo $has_t ? 'is-ok' : ''; ?>"><?php echo $has_t ? 'Có chữ trích xuất' : ( $is_im ? 'Ảnh – xem trên trang' : ( 'pdf' === strtolower( (string) ( $a['extension'] ?? '' ) ) ? 'Bản chụp / chưa trích chữ' : 'Tải về để xem' ) ); ?></em>
								</span>
							</button>
						<?php endforeach; ?>
					</div>
					<div class="rd-previews">
						<?php foreach ( $attachments as $i => $a ) : ?>
							<?php
							$ext    = strtolower( (string) ( $a['extension'] ?? '' ) );
							$dl     = (string) ( $a['download_url'] ?? '' );
							$inline = 'pdf' === $ext && '' !== $dl ? add_query_arg( 'inline', 1, $dl ) : '';
							$img    = in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ), true ) && '' !== $dl ? add_query_arg( 'inline', 1, $dl ) : '';
							$text   = $ft_docs[ (int) ( $a['id'] ?? 0 ) ] ?? '';
							$name   = (string) ( $a['title'] ?? '' ?: ( $a['filename'] ?? 'Tệp đính kèm' ) );
							?>
							<div class="rd-prev" id="rd-prev-<?php echo (int) $i; ?>" role="tabpanel" aria-labelledby="rd-ftab-<?php echo (int) $i; ?>"<?php echo 0 === $i ? '' : ' hidden'; ?>>
								<div class="rd-prev-head">
									<div><b><?php echo esc_html( $name ); ?></b><small><?php echo esc_html( strtoupper( $ext ) . ( ! empty( $a['filename'] ) ? ' · ' . $a['filename'] : '' ) ); ?></small></div>
									<p>
										<?php if ( '' !== $inline ) : ?><a class="rd-btn is-gold is-sm" href="<?php echo esc_url( $inline ); ?>" target="_blank" rel="noopener nofollow">Mở bản gốc</a><?php endif; ?>
										<?php if ( '' !== $img ) : ?><a class="rd-btn is-gold is-sm" href="<?php echo esc_url( $img ); ?>" target="_blank" rel="noopener nofollow">Mở ảnh gốc</a><?php endif; ?>
										<?php if ( '' !== $dl ) : ?><a class="rd-btn is-white is-sm" href="<?php echo esc_url( $dl ); ?>" rel="nofollow">Tải tệp</a><?php endif; ?>
										<?php if ( ! empty( $a['original_url'] ) ) : ?><a class="rd-btn is-ghost is-sm" href="<?php echo esc_url( (string) $a['original_url'] ); ?>" target="_blank" rel="noopener nofollow">Link gốc ↗</a><?php endif; ?>
									</p>
								</div>
								<div class="rd-prev-body">
									<?php if ( '' !== $inline ) : ?>
										<iframe class="rd-pdf" title="<?php echo esc_attr( 'Xem trước: ' . $name ); ?>" <?php echo 0 === $i ? 'src="' . esc_url( $inline ) . '" loading="lazy"' : 'data-src="' . esc_url( $inline ) . '"'; ?>></iframe>
										<p class="rd-prev-note">Trình xem không hiển thị? <a href="<?php echo esc_url( $inline ); ?>" target="_blank" rel="noopener nofollow">Mở PDF trong thẻ mới</a>.</p>
									<?php elseif ( '' !== $img ) : ?>
										<a class="rd-imgwrap" href="<?php echo esc_url( $img ); ?>" target="_blank" rel="noopener nofollow"><img class="rd-img" src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $name ); ?>" loading="lazy" decoding="async"></a>
										<p class="rd-prev-note">Ảnh văn bản lưu từ nguồn – bấm vào ảnh để xem cỡ lớn<?php echo '' !== trim( $text ) ? ', chữ trích xuất ở mục <a href="#toan-van">Nội dung văn bản</a>' : ''; ?>.</p>
									<?php elseif ( '' !== trim( $text ) ) : ?>
										<div class="rd-paper"><?php echo cvc_notice_text( mb_strlen( $text ) > 2400 ? rtrim( mb_substr( $text, 0, 2400 ) ) . '…' : $text ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
										<p class="rd-prev-note">Chữ trích xuất tự động từ tệp <?php echo esc_html( strtoupper( $ext ) ); ?>, có thể mất định dạng bảng — tải tệp để xem bản đầy đủ<?php echo mb_strlen( $text ) > 2400 ? ', hoặc đọc toàn văn ở mục <a href="#toan-van">Nội dung văn bản</a>' : ''; ?>.</p>
									<?php else : ?>
										<div class="rd-prev-empty"><span class="rd-ext <?php echo esc_attr( cvc_rd_ext( $ext )['class'] ); ?>"><?php echo esc_html( strtoupper( $ext ) ); ?></span><p>Định dạng này chưa xem trước được trên trang. Tải tệp để mở bằng Word / Excel.</p></div>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</section>

	<!-- ============ NỘI DUNG VĂN BẢN (tóm tắt / chi tiết / toàn văn / tìm) ============ -->
	<?php
	$ft_html  = (string) ( $full_text['html'] ?? '' );
	$has_det  = (bool) array_filter( $details, fn ( $v, $k ) => 'issued_date' !== $k && ! empty( $v ), ARRAY_FILTER_USE_BOTH );
	$has_full = '' !== $ft_html || ! empty( $ft_docs );
	$gc       = (array) ( $details['general_conditions'] ?? array() );
	$rounds   = array_filter( array_map( fn ( $r ) => (string) ( $r['name'] ?? '' ), (array) ( $details['selection_rounds'] ?? array() ) ) );
	$first_pdf = '';
	foreach ( $attachments as $a ) {
		if ( 'pdf' === strtolower( (string) ( $a['extension'] ?? '' ) ) && ! empty( $a['download_url'] ) ) {
			$first_pdf = add_query_arg( 'inline', 1, (string) $a['download_url'] );
			break;
		}
	}
	$ev_dl = is_array( $evidence['application_deadline'] ?? null ) ? $evidence['application_deadline'] : null;
	?>
	<section class="rd-card" id="noi-dung-van-ban" aria-labelledby="rd-txt-h">
		<div class="rd-card-head">
			<h2 id="rd-txt-h"><span class="rd-ico is-gold" aria-hidden="true">⌕</span>Nội dung văn bản</h2>
			<span class="rd-badge is-gold"><?php echo ! empty( $ver['human_reviewed'] ) ? 'Trích xuất · đã kiểm duyệt' : 'Trích xuất tự động · chưa kiểm duyệt'; ?></span>
		</div>
		<div class="rd-card-body">
			<p class="rd-muted">Đọc nhanh và tìm trong nội dung thông báo. Mỗi đoạn tìm thấy có đường dẫn về đúng tệp gốc để bạn kiểm tra lại.</p>
			<div class="rd-tabs" role="tablist" aria-label="Nội dung văn bản">
				<button type="button" role="tab" class="is-cur" aria-selected="true" aria-controls="tom-tat" id="rd-t-1" data-rd-tab="tom-tat">Tóm tắt văn bản</button>
				<?php if ( $has_det ) : ?><button type="button" role="tab" aria-selected="false" aria-controls="chi-tiet" id="rd-t-2" data-rd-tab="chi-tiet">Nội dung chi tiết</button><?php endif; ?>
				<?php if ( $has_full ) : ?><button type="button" role="tab" aria-selected="false" aria-controls="toan-van" id="rd-t-3" data-rd-tab="toan-van">Toàn văn</button><?php endif; ?>
				<button type="button" role="tab" aria-selected="false" aria-controls="tim-van-ban" id="rd-t-4" data-rd-tab="tim-van-ban">Tìm trong văn bản</button>
			</div>

			<div class="rd-tabpanel" id="tom-tat" role="tabpanel" aria-labelledby="rd-t-1">
				<div class="rd-sumgrid">
					<div><span>Cơ quan tuyển dụng</span><b><?php echo esc_html( '' !== $agency_name ? $agency_name : 'Chưa xác định từ nguồn' ); ?></b></div>
					<div><span>Vị trí và chỉ tiêu</span><b><?php echo esc_html( count( $positions ) . ' vị trí · ' . ( $total > 0 ? $fmt_n( $total ) . ' chỉ tiêu' : 'xem phụ lục' ) ); ?></b></div>
					<div class="is-wide"><span>Điều kiện dự tuyển</span><b><?php echo esc_html( $gc ? cvc_rd_clip( (string) $gc[0], 260 ) : 'Đọc điều kiện chung và điều kiện từng vị trí trong văn bản gốc.' ); ?></b><?php echo count( $gc ) > 1 ? '<small>+ ' . ( count( $gc ) - 1 ) . ' điều kiện khác ở tab Nội dung chi tiết</small>' : ''; ?></div>
					<div><span>Hồ sơ và nơi nộp</span><b><?php echo esc_html( ! empty( $details['application_place'] ) ? cvc_rd_clip( (string) $details['application_place'], 200 ) : ( ! empty( $details['documents_required'] ) ? count( (array) $details['documents_required'] ) . ' loại giấy tờ — xem chi tiết' : 'Chưa trích xuất — xem văn bản gốc' ) ); ?></b></div>
					<div><span>Hình thức tuyển dụng</span><b><?php echo esc_html( $rounds ? implode( ' → ', $rounds ) : ( '' !== $method_label ? $method_label : 'Đối chiếu thông báo gốc' ) ); ?></b></div>
					<div class="is-wide"><span>Nguồn kiểm chứng</span>
						<b><?php echo esc_html( $ev_dl ? 'Hạn nộp trích từ ' . (string) ( $ev_dl['source'] ?? 'văn bản' ) : ( $attachments ? count( $attachments ) . ' tệp đính kèm đã lưu' : ( '' !== $source_url ? 'Trang tin của cơ quan' : 'Chưa có nguồn gốc' ) ) ); ?></b>
						<?php if ( '' !== $first_pdf ) : ?><a class="rd-btn is-sm" href="<?php echo esc_url( $first_pdf ); ?>" target="_blank" rel="noopener nofollow">Đối chiếu PDF gốc ↗</a><?php elseif ( '' !== $source_url ) : ?><a class="rd-btn is-sm" href="<?php echo esc_url( $source_url ); ?>" target="_blank" rel="noopener nofollow">Mở trang gốc ↗</a><?php endif; ?>
					</div>
				</div>
			</div>

			<?php if ( $has_det ) : ?>
				<div class="rd-tabpanel rd-details" id="chi-tiet" role="tabpanel" aria-labelledby="rd-t-2" hidden>
					<?php
					$lists = array( 'general_conditions' => 'Điều kiện chung', 'specific_requirements' => 'Tiêu chuẩn, điều kiện riêng', 'disqualified' => 'Không được đăng ký dự tuyển' );
					foreach ( $lists as $k => $lbl ) :
						if ( empty( $details[ $k ] ) ) {
							continue;
						}
						?>
						<div class="rd-block"><h3><?php echo esc_html( $lbl ); ?></h3><ul class="rd-list">
							<?php foreach ( (array) $details[ $k ] as $line ) : ?>
								<li<?php echo 'specific_requirements' === $k && $position && cvc_rd_mentions( (string) $line, $position ) ? ' class="is-mark"' : ''; ?>><?php echo cvc_notice_text( (string) $line ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
							<?php endforeach; ?>
						</ul></div>
					<?php endforeach; ?>
					<?php if ( ! empty( $details['selection_rounds'] ) ) : ?>
						<div class="rd-block"><h3>Hình thức, nội dung tuyển dụng</h3>
							<ol class="rd-rounds">
								<?php foreach ( (array) $details['selection_rounds'] as $r ) : ?>
									<li><b><?php echo esc_html( (string) ( $r['name'] ?? '' ) ); ?></b>
										<?php foreach ( array( 'format' => 'Hình thức', 'content' => 'Nội dung', 'duration' => 'Thời gian', 'scoring' => 'Thang điểm / điều kiện đạt' ) as $f => $lbl ) : ?>
											<?php if ( ! empty( $r[ $f ] ) ) : ?><p><span><?php echo esc_html( $lbl ); ?>:</span> <?php echo cvc_notice_text( (string) $r[ $f ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
										<?php endforeach; ?>
									</li>
								<?php endforeach; ?>
							</ol>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $details['documents_required'] ) ) : ?>
						<div class="rd-block"><h3>Hồ sơ dự tuyển</h3><ol class="rd-list is-num">
							<?php foreach ( (array) $details['documents_required'] as $line ) : ?><li><?php echo cvc_notice_text( (string) $line ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?>
						</ol></div>
					<?php endif; ?>
					<?php foreach ( array( 'application_place' => 'Nơi, cách nộp hồ sơ', 'application_fee' => 'Lệ phí', 'priority' => 'Đối tượng, điểm ưu tiên' ) as $k => $lbl ) : ?>
						<?php if ( ! empty( $details[ $k ] ) && is_string( $details[ $k ] ) ) : ?>
							<div class="rd-block"><h3><?php echo esc_html( $lbl ); ?></h3><p><?php echo cvc_notice_text( (string) $details[ $k ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p></div>
						<?php endif; ?>
					<?php endforeach; ?>
					<?php if ( ! empty( $details['schedule'] ) ) : ?>
						<div class="rd-block"><h3>Lịch trình</h3><ol class="rd-steps-line">
							<?php foreach ( (array) $details['schedule'] as $x ) : ?>
								<li><?php echo ! empty( $x['time'] ) ? '<b>' . esc_html( (string) $x['time'] ) . '</b>' : ''; ?><span><?php echo cvc_notice_text( (string) ( $x['event'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></li>
							<?php endforeach; ?>
						</ol></div>
					<?php endif; ?>
					<?php if ( ! empty( $details['notes'] ) ) : ?>
						<div class="rd-block"><h3>Lưu ý</h3><ul class="rd-list"><?php foreach ( (array) $details['notes'] as $line ) : ?><li><?php echo cvc_notice_text( (string) $line ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?></ul></div>
					<?php endif; ?>
					<p class="rd-muted rd-small">Chép lại theo từng mục từ thông báo của cơ quan tuyển dụng. Khi có khác biệt, căn cứ theo văn bản gốc.</p>
				</div>
			<?php endif; ?>

			<?php if ( $has_full ) : ?>
				<div class="rd-tabpanel" id="toan-van" role="tabpanel" aria-labelledby="rd-t-3" hidden>
					<p class="rd-muted rd-small">Đăng lại nguyên văn từ <?php echo '' !== $source_url ? '<a href="' . esc_url( $source_url ) . '" target="_blank" rel="noopener nofollow">' . esc_html( (string) ( $source_info['name'] ?? ( wp_parse_url( $source_url, PHP_URL_HOST ) ?: 'trang gốc' ) ) ) . '</a>' : 'trang của cơ quan'; ?>. Văn bản có giá trị pháp lý là bản do cơ quan tuyển dụng ban hành.</p>
					<?php if ( '' !== $ft_html ) : ?>
						<div class="rd-prose rd-fulltext"><?php echo cvc_notice_kses( $ft_html ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<?php endif; ?>
					<?php foreach ( (array) ( $full_text['documents'] ?? array() ) as $i => $d ) : ?>
						<details class="rd-doctext"<?php echo '' === $ft_html && 0 === $i ? ' open' : ''; ?>>
							<summary><span class="rd-ext is-doc">Tệp</span><?php echo esc_html( (string) ( $d['name'] ?? 'Công văn' ) ); ?> <small>(chữ trích từ tệp)</small></summary>
							<div class="rd-paper is-scroll"><?php echo cvc_notice_text( (string) ( $d['text'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="rd-tabpanel" id="tim-van-ban" role="tabpanel" aria-labelledby="rd-t-4" hidden>
				<form class="rd-findform" data-rd-find>
					<label class="rd-search"><span aria-hidden="true">⌕</span><input type="search" id="rd-find-q" name="q" minlength="2" maxlength="80" required placeholder="Ví dụ: hồ sơ, chứng chỉ, ngoại ngữ, lệ phí…" aria-label="Từ khóa tìm trong văn bản"></label>
					<button type="submit" class="rd-btn is-primary">Tìm</button>
				</form>
				<div class="rd-findres" id="rd-find-res" aria-live="polite"><p class="rd-muted rd-small">Tìm trong chữ trích xuất của trang thông báo và các tệp đính kèm (không gồm bản chụp chưa có chữ).</p></div>
			</div>
		</div>
	</section>

	<?php $rd_cut( 'docs' ); ?>
	<?php
	/* ============ VĂN BẢN CỦA ĐỢT, CĂN CỨ PHÁP LÝ ============ */
	if ( $round_events ) {
		echo '<div class="rd-legacy">';
		cvc_render_round_timeline( $round_events, $legal_basis );
		echo '</div>';
	} elseif ( $round_docs ) {
		?>
		<section class="rd-card" id="van-ban-dot" aria-labelledby="rd-rd-h">
			<div class="rd-card-head"><h2 id="rd-rd-h"><span class="rd-ico" aria-hidden="true">▤</span>Văn bản của đợt tuyển</h2><span class="rd-badge"><?php echo count( $round_docs ); ?> văn bản</span></div>
			<div class="rd-card-body">
				<ol class="rd-timeline">
					<?php foreach ( $round_docs as $rdoc ) : ?>
						<li>
							<p class="rd-tl-meta"><b><?php echo esc_html( (string) ( $rdoc['role_label'] ?? '' ) ); ?></b><?php echo ! empty( $rdoc['doc_number'] ) ? ' · ' . esc_html( (string) $rdoc['doc_number'] ) : ''; ?><?php echo ! empty( $rdoc['issued_date'] ) ? ' · ' . esc_html( cvc_format_date_vn( (string) $rdoc['issued_date'] ) ) : ''; ?></p>
							<p class="rd-tl-title"><?php echo esc_html( (string) ( $rdoc['title'] ?? '' ) ); ?></p>
							<p class="rd-tags">
								<?php foreach ( (array) ( $rdoc['files'] ?? array() ) as $f ) : ?>
									<a class="rd-tag is-link" href="<?php echo esc_url( (string) ( $f['download_url'] ?? '#' ) ); ?>" rel="nofollow">⤓ <?php echo esc_html( wp_trim_words( (string) ( $f['filename'] ?? $f['title'] ?? 'Tệp' ), 8 ) ); ?> <small><?php echo esc_html( strtoupper( (string) ( $f['extension'] ?? '' ) ) ); ?></small></a>
								<?php endforeach; ?>
								<?php if ( ! empty( $rdoc['source_url'] ) ) : ?><a class="rd-tag is-link" href="<?php echo esc_url( (string) $rdoc['source_url'] ); ?>" target="_blank" rel="noopener nofollow">Trang gốc ↗</a><?php endif; ?>
							</p>
						</li>
					<?php endforeach; ?>
				</ol>
				<div class="rd-legacy"><?php cvc_render_recruitment_legal_basis( $legal_basis ); ?></div>
			</div>
		</section>
		<?php
	} elseif ( $legal_basis ) {
		echo '<div class="rd-legacy">';
		cvc_render_recruitment_legal_basis( $legal_basis );
		echo '</div>';
	}

	$rd_cut( 'timeline' );
	// 24/12/2026: chỉ ôn phần chênh lệch (người đã đăng nhập) + gợi ý Vé thêm / nâng cấp.
	if ( $study_plan && function_exists( 'cvc_study_diff_box' ) ) {
		cvc_study_diff_box( $rid );
	}
	$rd_cut( 'diff' );
	// 11/12/2026: Vòng 1 đã nằm ở khối "Danh mục ôn tập chính thức"; khối cũ chỉ còn cho Vòng 2 theo vị trí.
	if ( $study_plan && ( ! $rd_has_official || ! empty( $study_plan['round_2'] ) ) ) {
		echo '<div class="rd-legacy">';
		cvc_render_recruitment_study_plan( $rd_has_official ? array_merge( $study_plan, array( 'round_1' => array() ) ) : $study_plan );
		echo '</div>';
	}

	?>

	<?php $rd_cut( 'studyplan' ); ?>
	<?php if ( $exams || $subjects || $legal_docs ) : ?>
		<!-- ============ HỒ SƠ ÔN THI ============ -->
		<section class="rd-card" id="ho-so-on-thi" aria-labelledby="rd-hs-h">
			<div class="rd-card-head"><h2 id="rd-hs-h"><span class="rd-ico" aria-hidden="true">▣</span>Hồ sơ ôn thi cho đợt tuyển dụng này</h2></div>
			<div class="rd-card-body">
				<p class="rd-muted">Tổng hợp từ đề thi, môn thi, chủ đề và văn bản đang gắn với đợt tuyển dụng trong hệ thống.</p>
				<?php if ( $exams ) : ?>
					<div class="rd-block"><h3><?php echo $personal ? 'Đề luyện chung (tham khảo thêm)' : 'Đề luyện chung – chưa riêng cho tin này'; ?></h3>
						<div class="rd-linkgrid">
							<?php foreach ( array_values( $exams ) as $ei => $exam ) : ?>
								<?php echo cvc_rd_exam_tile( cvc_exam_url( (string) ( $exam['slug'] ?? '' ) ), (string) ( $exam['title'] ?? '' ), implode( ' · ', array_filter( array( ! empty( $exam['total_questions'] ) ? (int) $exam['total_questions'] . ' câu' : null, ! empty( $exam['duration_minutes'] ) ? (int) $exam['duration_minutes'] . ' phút' : null, ! empty( $exam['exam_stage'] ) ? cvc_exam_stage_label( (string) $exam['exam_stage'] ) : null ) ) ), $ei ); // phpcs:ignore WordPress.Security.EscapeOutput -- 27/12/2026: ô đề chung ?>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
				<?php foreach ( $subjects as $subject ) : ?>
					<details class="rd-doctext">
						<summary>Môn thi: <?php echo esc_html( (string) ( $subject['name'] ?? '' ) ); ?> <small>(<?php echo (int) ( $subject['topics_count'] ?? count( $subject['topics'] ?? array() ) ); ?> chủ đề)</small></summary>
						<div class="rd-subject">
							<?php if ( ! empty( $subject['topics'] ) ) : ?>
								<p class="rd-tags"><?php foreach ( $subject['topics'] as $topic ) : ?><a class="rd-tag is-link" href="<?php echo esc_url( cvc_topic_url( (string) ( $topic['slug'] ?? '' ) ) ); ?>"><?php echo esc_html( (string) ( $topic['name'] ?? '' ) ); ?></a><?php endforeach; ?></p>
							<?php endif; ?>
							<?php if ( ! empty( $subject['knowledge_items'] ) ) : ?>
								<h4>Kiến thức trọng tâm</h4>
								<ul class="rd-list"><?php foreach ( array_slice( $subject['knowledge_items'], 0, 8 ) as $ki ) : ?><li><a href="<?php echo esc_url( cvc_knowledge_item_url( (string) ( $ki['slug'] ?? '' ) ) ); ?>"><?php echo esc_html( (string) ( $ki['title'] ?? '' ) ); ?></a></li><?php endforeach; ?></ul>
							<?php endif; ?>
							<?php if ( ! empty( $subject['sample_questions'] ) ) : ?>
								<h4>Câu hỏi minh họa <small>(đáp án có khi bạn làm đề)</small></h4>
								<?php foreach ( $subject['sample_questions'] as $sq ) : ?>
									<div class="rd-q"><p><?php echo esc_html( (string) ( $sq['question_text'] ?? '' ) ); ?></p>
										<ul><?php foreach ( array_values( (array) ( $sq['options'] ?? array() ) ) as $oi => $opt ) : ?><li><?php echo esc_html( chr( 65 + $oi ) . '. ' . ( $opt['option_text'] ?? '' ) ); ?></li><?php endforeach; ?></ul>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
							<?php if ( ! empty( $subject['documents'] ) ) : ?>
								<h4>Tài liệu ôn thi</h4>
								<p class="rd-tags"><?php foreach ( $subject['documents'] as $doc ) : ?><a class="rd-tag is-link" href="<?php echo esc_url( cvc_document_url( (string) ( $doc['slug'] ?? '' ) ) ); ?>"><?php echo esc_html( (string) ( $doc['title'] ?? '' ) ); ?> <b><?php echo ! empty( $doc['is_free'] ) ? 'MIỄN PHÍ' : esc_html( $money( $doc['effective_price'] ?? 0 ) ); ?></b></a><?php endforeach; ?></p>
							<?php endif; ?>
						</div>
					</details>
				<?php endforeach; ?>
				<?php if ( $legal_docs ) : ?>
					<div class="rd-block"><h3>Văn bản pháp luật liên quan</h3>
						<p class="rd-tags"><?php foreach ( $legal_docs as $ld ) : ?><a class="rd-tag is-link" href="<?php echo esc_url( cvc_legal_document_url( (string) ( $ld['slug'] ?? '' ) ) ); ?>"><?php echo esc_html( trim( ( $ld['document_number'] ?? '' ) . ' ' . ( $ld['title'] ?? '' ) ) ); ?></a><?php endforeach; ?></p>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php $rd_cut( 'hoso' ); // 26/12/2026 (Claude): "Hồ sơ ôn thi" – tin có hub đã có ở tab Ôn thi -> bỏ; tin cũ đặt cuối tab Ôn thi ?>
	<?php if ( function_exists( 'cvc_ci_render_detail_block' ) ) { cvc_ci_render_detail_block( $rid ); } ?>
	<?php $rd_cut( 'ci' ); // "Hồ sơ chinh phục: đề thi & văn bản" – cùng quy tắc với hoso ?>
	<?php
	// 19/12/2026: tin còn hạn khác cùng tỉnh - liên kết thường trực (khối "gần bạn" tải bằng JS nên Google không thấy).
	if ( function_exists( 'cvc_rec_open_siblings' ) ) {
		cvc_rec_open_siblings( (int) $rid, (int) ( $province['id'] ?? 0 ), (string) ( $province['name'] ?? '' ) );
	}
	// 12/11/2026: bài hướng dẫn liên quan (cùng tỉnh / ngành / loại) - liên kết nội bộ tới blog.
	if ( function_exists( 'cvc_render_blog_related' ) ) {
		cvc_render_blog_related( implode( ' ', array_filter( array( (string) ( $recruitment['title'] ?? '' ), (string) ( $recruitment['agency']['name'] ?? '' ), (string) ( $recruitment['province']['name'] ?? '' ), (string) ( $type_lbl ?? '' ), implode( ' ', array_slice( array_map( static fn ( $p ) => (string) ( $p['name'] ?? '' ), (array) ( $recruitment['positions'] ?? array() ) ), 0, 5 ) ) ) ) ), 'Bài hướng dẫn liên quan', 3, 'rd-card' );
	}
	?>
	<?php $rd_cut( 'more' ); // tin khác cùng tỉnh + bài hướng dẫn -> chân trang "Khám phá thêm" ?>
	<?php if ( ! $rd_sel && function_exists( 'cvc_render_leaderboard_mini' ) && $rid ) { cvc_render_leaderboard_mini( array( 'dot' => (int) $rid ), 'Bảng xếp hạng ôn thi đợt này', 'rd-card cvc-lb-rd' ); } // Bảng xếp hạng (21/10/2026) ?>

	<?php $rd_cut( 'lb' ); // bảng xếp hạng ôn thi -> cuối tab Ôn thi ?>
	<div class="rd-legacy"><?php cvc_render_candidate_kit( $recruitment ); ?></div>
	<?php $rd_cut( 'kit' ); // Chuẩn bị hồ sơ dự tuyển -> tab Tổng quan khi còn hạn nộp, sau đó thu gọn ở chân trang ?>

	<?php
	// 01/11/2026: tài liệu được đọc nhiều khớp kỳ tuyển (công chức / viên chức, ngành, tỉnh).
	$rd_pop = cvc_doc_popular( 'recruitment', array( 'slug' => (string) ( $recruitment['slug'] ?? '' ) ), 6 );
	if ( $rd_pop['items'] ) :
		?>
		<section class="rd-card" id="tai-lieu-on" aria-labelledby="rd-pop-h">
			<div class="rd-card-head"><h2 id="rd-pop-h"><span class="rd-ico" aria-hidden="true">▤</span>Tài liệu ôn cho kỳ tuyển này</h2><a class="rd-link" style="font-size:14px;font-weight:bold;color:var(--t-ink);text-decoration:underline;text-underline-offset:3px;white-space:nowrap" href="<?php echo esc_url( cvc_documents_url() ); ?>">Kho tài liệu →</a></div>
			<div class="rd-card-body">
				<p class="rd-muted" style="margin:0 0 10px">Ưu tiên tài liệu đúng loại kỳ thi, nhóm ngành và được thí sinh đọc nhiều.</p>
				<?php cvc_doc_popular_row( $rd_pop['items'], array( 'place' => 'tin-tuyen-dung' ) ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php $rd_cut( 'popdocs' ); // tài liệu đọc nhiều khớp kỳ tuyển -> tab Tài liệu và sách ?>
	<?php if ( ! $study_plan && ! $rd_sel ) : // 26/12/2026: tin đã có lộ trình ôn / tab Ôn thi thì bỏ 3 bước chung chung; 28/12: tin xét tuyển có tab riêng ?>
	<!-- ============ BẮT ĐẦU CHUẨN BỊ ============ -->
	<section class="rd-card" id="chuan-bi" aria-labelledby="rd-prep-h">
		<div class="rd-card-head"><h2 id="rd-prep-h"><span class="rd-ico" aria-hidden="true">▣</span>Bắt đầu chuẩn bị kỳ thi</h2></div>
		<div class="rd-card-body">
			<ol class="rd-steps">
				<li><b>Đối chiếu điều kiện dự tuyển</b><span>Đọc <a href="#tai-lieu">văn bản gốc</a> và xác nhận văn bằng, tiêu chuẩn, hồ sơ cùng thời hạn<?php echo $position ? ' của vị trí ' . esc_html( $p_name ) : ''; ?>.</span></li>
				<li><b>Gom tài liệu theo vị trí</b><span>Chọn tài liệu phù hợp với vị trí và nội dung thi <?php echo $study_plan ? 'theo <a href="#lo-trinh-on">lộ trình ôn của đợt</a>' : 'trong <a href="' . esc_url( cvc_documents_url() ) . '">kho tài liệu ôn thi</a>'; ?>.</span></li>
				<li><b>Luyện đề và theo dõi điểm yếu</b><span>Làm <a href="<?php echo esc_url( cvc_exams_url() ); ?>">đề thi thử</a>, xem phân tích kết quả và điều chỉnh kế hoạch ôn tập.</span></li>
			</ol>
			<?php if ( $can_cq ) : ?>
				<?php echo $cq_btn( '＋ Lưu vào Hồ sơ chinh phục kỳ thi', 'rd-btn is-primary is-lg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php else : ?>
				<a class="rd-btn is-primary is-lg" href="<?php echo esc_url( add_query_arg( 'con-han', 1, cvc_positions_url() ) ); ?>">Tìm vị trí đang nhận hồ sơ →</a>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php
	$rd_cut( 'rest' );
	ob_end_clean();
	// 26/12/2026: một bố cục cho mọi tin (4 tab). Khối nào tin không có dữ liệu thì không in.
	$rd_hub = $rd_has_official && ! $rd_essay ? cvc_rd_hub_build( $study_plan ) : array();
	if ( $positions && function_exists( 'cvc_render_eligibility_widget' ) ) {
		ob_start();
		echo '<div class="rd-legacy rd-elig-in">';
		cvc_render_eligibility_widget( $slug );
		echo '</div>';
		$rd_blk['elig'] = (string) ob_get_clean();
	}
	cvc_rd_print_tabs(
		$rd_blk,
		array(
			'hub'          => $rd_hub,
			'phase'        => $rd_phase,
			'rid'          => (int) $rid,
			'slug'         => (string) $slug,
			'personal'     => $personal,
			'gen_sets'     => $gen_sets,
			'has_official' => (bool) $rd_has_official,
			'status'       => $status,
			'schedule'     => (array) ( $details['schedule'] ?? array() ),
			'pdf_html'     => $rd_hub ? cvc_rd_hub_pdf_html( $study_plan, (int) $rid ) : '',
			'pick'         => $rd_pick,
			'plan'         => (array) $study_plan,
			'type'         => (string) ( $recruitment['recruitment_type'] ?? '' ),
			'is_open'      => (bool) $is_open,
			'title'        => $title,
			'agency'       => $agency_name,
			'r2_tp'        => (bool) $rd_tp,
			'days_left'    => $days_left,
			'deadline'     => $deadline,
			'source_url'   => $source_url,
			'selection'    => $rd_sel,
			'sel_rounds'   => (array) ( $details['selection_rounds'] ?? array() ),
			'sel_docs'     => (array) ( $details['documents_required'] ?? array() ),
			'pos_names'    => array_slice( array_map( static fn ( $p ) => (string) ( $p['name'] ?? '' ), (array) $positions ), 0, 60 ),
		)
	);
	?>
	</div><!-- /.rd-col -->

	<!-- ============ CỘT PHẢI ============ -->
	<aside class="rd-side" aria-label="Thông tin nhanh">
		<?php if ( function_exists( 'cvc_pr_card' ) && preg_match( '/giáo dục|giáo viên|trường|mầm non|tiểu học|THCS|THPT/ui', (string) $title ) ) { echo cvc_pr_card(); } // phpcs:ignore WordPress.Security.EscapeOutput -- 23/12/2026 R1 ?>
		<div class="rd-scard is-gold rd-m-hide"><?php // 26/12/2026 (Claude): rd-m-hide = ẩn trên điện thoại (đã có ở thanh đáy / tab Tổng quan) ?>
			<h2><span class="rd-ico is-gold" aria-hidden="true">◷</span>Thời hạn quan trọng</h2>
			<?php if ( $countdown ) : ?>
				<p class="rd-dl"><?php echo esc_html( cvc_format_date_vn( $deadline ) ); ?></p>
				<p class="rd-muted rd-small">Hạn cuối nhận hồ sơ (hết ngày, giờ Việt Nam).</p>
				<div class="rd-count" data-rd-deadline="<?php echo esc_attr( $deadline . 'T23:59:59+07:00' ); ?>">
					<div><b data-u="d"><?php echo (int) $days_left; ?></b><span>Ngày</span></div>
					<div><b data-u="h">—</b><span>Giờ</span></div>
					<div><b data-u="m">—</b><span>Phút</span></div>
				</div>
			<?php elseif ( $is_open ) : ?>
				<p class="rd-dl"><?php echo esc_html( '' !== $deadline ? cvc_format_date_vn( $deadline ) : 'Chưa rõ hạn nộp' ); ?></p>
				<p class="rd-muted rd-small"><?php echo '' !== $deadline ? 'Không hiển thị đếm ngược khi hạn nộp chưa có trích dẫn từ nguồn chính thức. Đối chiếu văn bản gốc.' : 'Thông báo chưa nêu rõ hoặc hệ thống chưa trích được hạn nộp. Đọc văn bản gốc hoặc liên hệ cơ quan tuyển dụng.'; ?></p>
			<?php else : ?>
				<p class="rd-dl is-off"><?php echo '' !== $deadline ? esc_html( cvc_format_date_vn( $deadline ) ) : 'Đã kết thúc'; ?></p>
				<p class="rd-muted rd-small"><?php echo $in_progress ? esc_html( $st_label ) . '.' : 'Đã hết hạn nhận hồ sơ.'; ?></p>
			<?php endif; ?>
			<?php if ( $is_open && $rid > 0 ) : ?>
				<a class="rd-btn is-block" href="#lien-quan">◷ Nhắc hạn · lưu cơ hội</a>
			<?php endif; ?>
		</div>

		<div class="rd-scard rd-m-hide">
			<h2><span class="rd-ico is-gold" aria-hidden="true">✓</span>Điểm xác minh</h2>
			<p class="rd-vmini <?php echo esc_attr( $vv['class'] ); ?>"><b><?php echo esc_html( $vv['label'] ); ?></b></p>
			<div class="rd-bar <?php echo esc_attr( $vv['class'] ); ?>"><span style="width:<?php echo (int) ( $vv['score'] ?? 0 ); ?>%"></span></div>
			<p class="rd-small"><b><?php echo null !== $vv['score'] ? (int) $vv['score'] . '/100' : '—'; ?></b> · Điểm bằng chứng</p>
			<a class="rd-btn is-block" href="#xac-minh">Xem tiêu chí xác minh ↓</a>
		</div>

		<div class="rd-scard rd-m-hide" id="gan-ban" data-rd-near>
			<h2><span class="rd-ico" aria-hidden="true">⌖</span>Tuyển dụng gần bạn</h2>
			<div class="rd-near-body" aria-live="polite"><p class="rd-small rd-muted">Đang tìm tin đang nhận hồ sơ gần bạn…</p></div>
		</div>

		<?php if ( '' !== $agency_name ) : ?>
			<div class="rd-scard rd-m-hide">
				<h2><span class="rd-ico" aria-hidden="true">▥</span>Đơn vị tuyển dụng</h2>
				<p class="rd-agency"><?php echo esc_html( $agency_name ); ?></p>
				<?php if ( '' !== $location ) : ?><p class="rd-small rd-muted"><?php echo esc_html( $location ); ?></p><?php endif; ?>
				<?php foreach ( array( 'address' => 'Địa chỉ', 'phone' => 'Điện thoại', 'email' => 'Email' ) as $f => $lbl ) : ?>
					<?php if ( ! empty( $agency[ $f ] ) ) : ?><p class="rd-small"><span class="rd-muted"><?php echo esc_html( $lbl ); ?>:</span> <?php echo esc_html( (string) $agency[ $f ] ); ?></p><?php endif; ?>
				<?php endforeach; ?>
				<?php if ( ! empty( $agency['website'] ) ) : ?><a class="rd-btn is-block" href="<?php echo esc_url( (string) $agency['website'] ); ?>" target="_blank" rel="noopener nofollow">Website cơ quan ↗</a><?php endif; ?>
			</div>
		<?php endif; ?>

		<nav class="rd-scard rd-m-hide" aria-label="Trên trang này">
			<h2><span class="rd-ico" aria-hidden="true">▣</span>Liên quan đến ôn thi</h2>
			<a class="rd-navitem" href="#tai-lieu"><span aria-hidden="true">▤</span><b>Tài liệu cần đọc<small>Thông báo và <?php echo count( $attachments ); ?> tệp đính kèm</small></b></a>
			<a class="rd-navitem" href="#vi-tri"><span aria-hidden="true">☷</span><b>Danh sách vị trí<small><?php echo esc_html( count( $positions ) . ' vị trí · lọc theo mã, chuyên ngành' ); ?></small></b></a>
			<?php if ( ! $personal && 'building' === ( $recruitment['personal_exams_state'] ?? '' ) ) : ?><a class="rd-navitem" href="#de-rieng"><span aria-hidden="true">✎</span><b>Đề trắc nghiệm riêng cho tin<small>Đang tạo – thường xong trong 30 phút</small></b></a><?php endif; ?>
			<?php if ( $personal ) : ?><a class="rd-navitem" href="#de-rieng"><span aria-hidden="true">✎</span><b>Đề trắc nghiệm riêng cho tin<small><?php echo esc_html( array_sum( array_map( fn ( $g ) => count( (array) ( $g['exams'] ?? array() ) ), $personal ) ) . ' đề mô phỏng vòng 1' ); ?></small></b></a><?php endif; ?>
			<?php if ( $study_plan ) : ?><a class="rd-navitem" href="<?php echo ! empty( $rd_has_official ) ? '#danh-muc-on-tap' : '#lo-trinh-on'; ?>"><span aria-hidden="true">◎</span><b>Lộ trình ôn của đợt<small>Theo danh mục tài liệu của Hội đồng</small></b></a><?php endif; ?>
			<?php if ( preg_match( '/giáo dục|giáo viên|trường|đào tạo|mầm non|tiểu học|THCS|THPT/ui', $title ) ) : ?><a class="rd-navitem" href="<?php echo esc_url( cvc_vtvl_url() ); ?>"><span aria-hidden="true">☰</span><b>Vị trí việc làm viên chức<small>NĐ 232/2026 và thông tư ngành giáo dục</small></b></a><?php endif; ?>
			<a class="rd-navitem" href="#chuan-bi"><span aria-hidden="true">✓</span><b>Lộ trình chuẩn bị<small>Ba bước trước khi luyện đề</small></b></a>
			<?php if ( ! empty( $province['slug'] ) ) : ?>
				<a class="rd-navitem" href="<?php echo esc_url( add_query_arg( array( 'tinh' => $province['slug'], 'con-han' => 1 ), cvc_positions_url() ) ); ?>"><span aria-hidden="true">⌖</span><b>Vị trí khác tại <?php echo esc_html( (string) ( $province['name'] ?? '' ) ); ?><small>Đang nhận hồ sơ</small></b></a>
			<?php endif; ?>
		</nav>

		<?php // 26/12/2026 (Claude, P2): "Bạn hợp vị trí nào?" chuyển vào tab Tổng quan cạnh bảng vị trí ($rd_blk['elig']). ?>

		<?php if ( $courses ) : ?>
			<div class="rd-scard">
				<h2><span class="rd-ico" aria-hidden="true">▣</span>Khóa ôn thi cho đợt này</h2>
				<?php foreach ( $courses as $course ) : ?>
					<?php
					$price = (float) ( $course['price'] ?? 0 );
					$sale  = isset( $course['sale_price'] ) && null !== $course['sale_price'] ? (float) $course['sale_price'] : null;
					?>
					<a class="rd-navitem" href="<?php echo esc_url( cvc_course_url( (string) ( $course['slug'] ?? '' ) ) ); ?>"><span aria-hidden="true">▶</span><b><?php echo esc_html( (string) ( $course['title'] ?? '' ) ); ?>
						<small><?php echo $price <= 0 ? 'Miễn phí' : ( null !== $sale && $sale < $price ? '<s>' . esc_html( $money( $price ) ) . '</s> ' . esc_html( $money( $sale ) ) : esc_html( $money( $price ) ) ); ?></small></b></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php // 01/11/2026: sách nổi bật cho tin này (claude/ke-hoach-sach-cam-nang-noi-bat.md). ?>
		<?php if ( function_exists( 'cvc_book_side' ) ) { cvc_book_side( cvc_book_side_items( 'recruitment', array( 'slug' => (string) ( $recruitment['slug'] ?? '' ) ) ), 'Sách ôn thi nổi bật', 'h2', array( 'static' => true, 'ts' => $rid > 0 && function_exists( 'cvc_ts_books' ) ? cvc_ts_books( $rid ) : array() ) ); } // 29/12/2026: gộp Tủ sách kỳ thi của tin vào đầu thẻ ?>
		<div class="rd-scard rd-m-hide">
			<h2><span class="rd-ico is-gold" aria-hidden="true">ⓘ</span>Gợi ý nhanh</h2>
			<p class="rd-small rd-muted">Đừng chỉ dựa vào bản tóm tắt. Hãy kiểm tra điều kiện, thời hạn và phụ lục trong văn bản gốc trước khi chuẩn bị hồ sơ; khi có điều chỉnh, cơ quan sẽ ban hành văn bản mới.</p>
		</div>
		<?php cvc_render_recruitment_report_form( $recruitment ); // Báo sai thông tin (21/10/2026). ?>
	</aside>
	</div><!-- /.rd-layout -->

</div>
</main>
<?php
// 25/12/2026: bấm "Mua gói để tải" ở hộp tải đề PDF -> mở hộp QR tại chỗ (trước đây chỉ báo lỗi). Chỉ dựng cho người đã đăng nhập.
if ( $rid > 0 && function_exists( 'cvc_qp_render' ) && cvc_is_logged_in() ) {
	cvc_qp_render(
		array(
			'rid'     => $rid,
			'feature' => 'pdf_download',
			'back'    => $here_url,
			'title'   => 'Mua gói để tải đề PDF',
			'sub'     => 'Chọn một gói, quét mã QR – tiền về là tải đề được ngay, kèm làm bài trực tuyến.',
		)
	);
}
get_footer();
