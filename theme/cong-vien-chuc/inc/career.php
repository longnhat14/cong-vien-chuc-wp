<?php
/**
 * Career Intelligence (18/10/2026) - trang /tuyen-dung/ + khối "liên quan" ở trang tin / trang đề.
 *
 * Laravel là nguồn dữ liệu duy nhất (api/career/*, api/me/career*). Theme chỉ:
 *  - gọi API (kèm token nếu đã đăng nhập) và render HTML bằng các hàm cvc_ci_render_* bên dưới;
 *  - AJAX `cvc_ci_view` trả lại đúng HTML đó khi người dùng lọc / chuyển tab / phân trang (1 nguồn markup);
 *  - AJAX `cvc_ci_act` (nonce + đăng nhập) cho thao tác ghi: mục tiêu, lưu, nhắc hạn, tùy chọn, lộ trình, bài luyện.
 * Không có dữ liệu mẫu: thiếu dữ liệu -> trạng thái rỗng / lỗi rõ ràng.
 *
 * @package CongVienChuc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Hằng số hiển thị (khớp App\Services\Career\JobFamily)
 * ------------------------------------------------------------------ */
function cvc_ci_families(): array {
	return array(
		'admin'       => 'Hành chính – văn phòng',
		'education'   => 'Giáo dục – đào tạo',
		'health'      => 'Y tế',
		'agri_forest' => 'Nông nghiệp – tài nguyên – môi trường',
		'finance'     => 'Tài chính – kế toán – thuế',
		'justice'     => 'Tư pháp – pháp chế',
		'culture'     => 'Văn hóa – thể thao – du lịch',
		'it'          => 'Công nghệ thông tin',
		'science'     => 'Khoa học – kỹ thuật',
		'other'       => 'Lĩnh vực khác',
	);
}

/**
 * Trang tin tuyển dụng theo loại (28/10/2026): /tuyen-dung/{key}/ = danh sách lọc sẵn + tiêu đề / mô tả riêng (SEO).
 */
function cvc_rec_presets(): array {
	// 28/10/2026 (v2): mỗi loại là 1 trang chủ đề riêng với URL ngắn (path), số liệu thật từ api/career/hub (api),
	// đề riêng theo tin (rp -> api/catalog/recruitment-exams) và trang ôn thi tương ứng (track -> cvc_cat_tracks).
	// 03/11/2026: từ khóa chính "Tuyển dụng công chức" / "Tuyển dụng viên chức" -> URL /tuyen-dung-cong-chuc/, /tuyen-dung-vien-chuc/
	// (URL cũ trong 'legacy' chuyển 301); 'geo' = có trang theo tỉnh /{path}/{tinh}/. Năm trong tiêu đề tự đổi theo năm hiện tại.
	$y = cvc_rec_year();
	return array(
		'cong-chuc' => array( 'path' => 'tuyen-dung-cong-chuc', 'legacy' => array( 'tuyen-cong-chuc' ), 'geo' => true, 'label' => 'Tin tuyển dụng công chức', 'chip' => 'Công chức', 'noun' => 'công chức', 'filter' => array( 'loai' => 'civil' ), 'api' => array( 'kind' => 'civil' ), 'rp' => array( 'type' => 'civil_servant' ), 'track' => 'cong-chuc', 'h1' => 'Tuyển dụng công chức', 'title' => 'Tuyển dụng công chức ' . $y . ': thông báo thi tuyển còn hạn', 'desc' => 'Thông báo tuyển dụng công chức còn hạn nộp hồ sơ từ nguồn chính thức các bộ, ngành, tỉnh, thành; kèm đề trắc nghiệm, văn bản cần ôn và hạn nộp.', 'lead' => 'Thông báo thi tuyển, xét tuyển công chức tại các bộ, ngành, tỉnh, thành phố còn hạn nộp hồ sơ, lấy từ nguồn chính thức. Mỗi tin kèm hạn nộp, đề trắc nghiệm để ôn và văn bản cần nắm.' ),
		'vien-chuc' => array( 'path' => 'tuyen-dung-vien-chuc', 'legacy' => array( 'tuyen-vien-chuc' ), 'geo' => true, 'label' => 'Tin tuyển dụng viên chức', 'chip' => 'Viên chức', 'noun' => 'viên chức', 'filter' => array( 'loai' => 'public' ), 'api' => array( 'kind' => 'public' ), 'rp' => array( 'type' => 'public_employee' ), 'track' => 'vien-chuc', 'h1' => 'Tuyển dụng viên chức', 'title' => 'Tuyển dụng viên chức ' . $y . ': giáo viên, y tế, sự nghiệp công lập', 'desc' => 'Thông báo tuyển dụng viên chức còn hạn: giáo viên, bác sĩ, điều dưỡng, đơn vị sự nghiệp công lập; kèm đề trắc nghiệm riêng theo tin và văn bản cần ôn.', 'lead' => 'Thông báo tuyển dụng viên chức tại trường học, bệnh viện và đơn vị sự nghiệp công lập còn hạn nộp hồ sơ, lấy từ nguồn chính thức. Mỗi tin kèm hạn nộp, đề trắc nghiệm để ôn và văn bản cần nắm.' ),
		'hop-dong'  => array( 'path' => 'tuyen-dung/hop-dong', 'label' => 'Tin tuyển hợp đồng lao động', 'chip' => 'Hợp đồng lao động', 'noun' => 'hợp đồng lao động', 'filter' => array( 'loai' => 'contract' ), 'api' => array( 'kind' => 'contract' ), 'rp' => array( 'type' => 'contract' ), 'track' => '', 'h1' => 'Tuyển dụng hợp đồng lao động', 'title' => 'Tuyển dụng hợp đồng lao động, nhân viên hợp đồng ' . $y, 'desc' => 'Thông báo tuyển lao động hợp đồng tại cơ quan hành chính, đơn vị sự nghiệp công lập còn hạn nộp hồ sơ, cập nhật từ nguồn chính thức.', 'lead' => 'Thông báo tuyển lao động hợp đồng tại cơ quan hành chính và đơn vị sự nghiệp công lập còn hạn nộp hồ sơ, lấy từ nguồn chính thức.' ),
		// 03/11/2026 (5 loại): công an, quân đội - chế độ tuyển dụng riêng (công nhân công an, quân nhân chuyên nghiệp, công nhân và viên chức quốc phòng).
		'cong-an-quan-doi' => array( 'path' => 'tuyen-dung-cong-an-quan-doi', 'label' => 'Tin tuyển dụng công an, quân đội', 'chip' => 'Công an, quân đội', 'noun' => 'công an, quân đội', 'filter' => array( 'loai' => 'armed' ), 'api' => array( 'kind' => 'armed' ), 'rp' => array( 'type' => 'armed_forces' ), 'track' => '', 'h1' => 'Tuyển dụng công an, quân đội', 'title' => 'Tuyển dụng công an, quân đội ' . $y . ': công nhân công an, quân nhân chuyên nghiệp, hợp đồng', 'desc' => 'Thông báo tuyển dụng của công an, quân đội, biên phòng còn hạn: công nhân công an, quân nhân chuyên nghiệp, công nhân và viên chức quốc phòng, lao động hợp đồng; cập nhật từ nguồn chính thức.', 'lead' => 'Thông báo tuyển dụng của công an, quân đội và bộ đội biên phòng còn hạn nộp hồ sơ, lấy từ nguồn chính thức. Đây là chế độ tuyển dụng riêng, không phải thi tuyển công chức, viên chức.' ),
		'giao-vien' => array( 'path' => 'tuyen-giao-vien', 'geo' => true, 'label' => 'Tin tuyển giáo viên', 'chip' => 'Giáo viên', 'noun' => 'giáo viên', 'filter' => array( 'nhom' => 'education' ), 'api' => array( 'job_family' => 'education' ), 'rp' => array( 'family' => 'education' ), 'track' => 'giao-vien', 'h1' => 'Tuyển dụng giáo viên', 'title' => 'Tuyển dụng giáo viên ' . $y . ': mầm non, tiểu học, THCS, THPT', 'desc' => 'Thông báo tuyển dụng giáo viên mầm non, tiểu học, THCS, THPT, giảng viên còn hạn; kèm đề trắc nghiệm theo vị trí và văn bản ngành giáo dục cần ôn.', 'lead' => 'Thông báo tuyển dụng giáo viên mầm non, tiểu học, THCS, THPT và giảng viên còn hạn nộp hồ sơ, lấy từ nguồn chính thức. Mỗi tin kèm hạn nộp, đề trắc nghiệm theo cấp học và văn bản ngành giáo dục.' ),
		'y-te'      => array( 'path' => 'tuyen-dung-y-te', 'geo' => true, 'label' => 'Tin tuyển ngành y tế', 'chip' => 'Y tế', 'noun' => 'ngành y tế', 'filter' => array( 'nhom' => 'health' ), 'api' => array( 'job_family' => 'health' ), 'rp' => array( 'family' => 'health' ), 'track' => 'y-te', 'h1' => 'Tuyển dụng ngành y tế', 'title' => 'Tuyển dụng ngành y tế ' . $y . ': bác sĩ, điều dưỡng, hộ sinh, dược', 'desc' => 'Thông báo tuyển dụng bác sĩ, điều dưỡng, hộ sinh, kỹ thuật y, dược tại bệnh viện, trung tâm y tế công lập còn hạn; kèm đề ôn theo luật ngành y.', 'lead' => 'Thông báo tuyển dụng bác sĩ, điều dưỡng, hộ sinh, kỹ thuật y, dược tại bệnh viện và trung tâm y tế công lập còn hạn nộp hồ sơ, lấy từ nguồn chính thức.' ),
	);
}

/** Năm hiển thị trong tiêu đề trang tuyển dụng (03/11/2026): năm hiện tại theo giờ Việt Nam - URL không chứa năm. */
function cvc_rec_year(): int {
	return (int) wp_date( 'Y' );
}

/* ------------------------------------------------------------------
 * Trang tuyển dụng công chức / viên chức theo tỉnh (03/11/2026): /tuyen-dung-cong-chuc/{tinh}/
 * Dữ liệu: api/career/geo?kind= (đủ 34 tỉnh, số tin còn hạn + số tin 12 tháng). Nội dung dựng từ mẫu + số liệu thật (0 token AI).
 * Index khi có tin còn hạn hoặc >= 3 tin trong 12 tháng; còn lại noindex,follow và không đưa vào sitemap.
 * ------------------------------------------------------------------ */
function cvc_rec_geo_min_recent(): int {
	return 3;
}

/** Slug ngắn của tỉnh trong URL: "thanh-pho-ho-chi-minh" -> "ho-chi-minh", "tinh-lang-son" -> "lang-son". */
function cvc_rec_geo_short( string $slug ): string {
	return (string) preg_replace( '/^(tinh|thanh-pho)-/', '', $slug );
}

/** Tên ngắn trong tiêu đề: "Tỉnh Lạng Sơn" -> "Lạng Sơn", "Thành phố Hồ Chí Minh" -> "TP. Hồ Chí Minh". */
function cvc_rec_geo_label( string $name ): string {
	$name = trim( $name );
	if ( 0 === mb_stripos( $name, 'Thành phố ', 0, 'UTF-8' ) ) {
		return 'TP. ' . mb_substr( $name, 10, null, 'UTF-8' );
	}
	return 0 === mb_stripos( $name, 'Tỉnh ', 0, 'UTF-8' ) ? mb_substr( $name, 5, null, 'UTF-8' ) : $name;
}

/** Danh sách 34 tỉnh của 1 loại preset, khóa = slug ngắn. */
function cvc_rec_geo_provinces( string $preset_key ): array {
	$pr = cvc_rec_presets()[ $preset_key ] ?? null;
	// 19/12/2026: trang ngành theo tỉnh (giáo viên, y tế) dùng job_family thay cho kind.
	$geo_q = ! empty( $pr['api']['kind'] ) ? array( 'kind' => $pr['api']['kind'] ) : ( ! empty( $pr['api']['job_family'] ) ? array( 'job_family' => $pr['api']['job_family'] ) : array() );
	if ( ! $pr || empty( $pr['geo'] ) || ! $geo_q ) {
		return array();
	}
	static $memo = array();
	if ( isset( $memo[ $preset_key ] ) ) {
		return $memo[ $preset_key ];
	}
	$res  = cvc_ci_api( '/api/career/geo', $geo_q, null, 10, 900 );
	$fam  = isset( $geo_q['job_family'] );
	$rows = $res['ok'] ? (array) ( $res['data']['data']['provinces'] ?? array() ) : array();
	$out  = array();
	foreach ( $rows as $r ) {
		if ( ! is_array( $r ) || empty( $r['slug'] ) ) {
			continue;
		}
		$short         = cvc_rec_geo_short( (string) $r['slug'] );
		$r['short']    = $short;
		$r['label']    = cvc_rec_geo_label( (string) $r['name'] );
		// 03/11/2026: index khi có tin còn hạn, hoặc >= 3 tin / 12 tháng, hoặc có hồ sơ cơ quan đủ (nội dung riêng của tỉnh).
		$r['indexable'] = (int) ( $r['open_count'] ?? 0 ) > 0 || (int) ( $r['recent_count'] ?? 0 ) >= cvc_rec_geo_min_recent() || ! empty( $r['profile_ok'] );
		if ( $fam ) {
			// Trang ngành theo tỉnh chỉ index khi đang có tin còn hạn VÀ >= 6 tin của ngành trong 12 tháng (tránh trang mỏng).
			$r['indexable'] = (int) ( $r['open_count'] ?? 0 ) > 0 && (int) ( $r['recent_count'] ?? 0 ) >= 6;
		}
		$out[ $short ] = $r;
	}
	uasort( $out, static fn ( $a, $b ) => strcmp( remove_accents( $a['label'] ), remove_accents( $b['label'] ) ) );
	return $memo[ $preset_key ] = $out;
}

function cvc_rec_geo_by_id( string $preset_key, int $id ): ?array {
	foreach ( cvc_rec_geo_provinces( $preset_key ) as $g ) {
		if ( (int) $g['id'] === $id ) {
			return $g;
		}
	}
	return null;
}

function cvc_rec_geo_url( string $preset_key, string $short, int $page = 1, array $args = array() ): string {
	$p = cvc_rec_presets()[ $preset_key ] ?? null;
	if ( ! $p || empty( $p['geo'] ) ) {
		return cvc_rec_preset_url( $preset_key, $page, $args );
	}
	$url  = home_url( '/' . $p['path'] . '/' . $short . '/' . ( $page > 1 ? 'page/' . $page . '/' : '' ) );
	$args = array_filter( $args, static fn ( $v ) => null !== $v && '' !== $v && 0 !== $v );

	return $args ? add_query_arg( $args, $url ) : $url;
}

/** Tỉnh đang xem (query var cvc_rec_tinh) của trang theo tỉnh, null nếu không phải trang tỉnh. */
function cvc_rec_geo_current(): ?array {
	$short = (string) get_query_var( 'cvc_rec_tinh' );
	$key   = (string) get_query_var( 'cvc_rec_preset' );
	if ( '' === $short || '' === $key ) {
		return null;
	}
	return cvc_rec_geo_provinces( $key )[ $short ] ?? null;
}

/**
 * Đoạn giới thiệu trang tỉnh dựng từ số liệu thật (không gọi AI). Câu mở đầu luân phiên theo id tỉnh để các trang không trùng khuôn.
 */
function cvc_rec_geo_lead( array $preset, array $g, int $open, int $positions ): string {
	$y     = cvc_rec_year();
	$noun  = (string) $preset['noun'];
	$label = (string) $g['label'];
	$recent = (int) ( $g['recent_count'] ?? 0 );
	$v     = (int) $g['id'] % 3;
	if ( $open > 0 ) {
		$open_txt = array(
			sprintf( 'Hiện có %d thông báo tuyển dụng %s tại %s còn hạn nộp hồ sơ', $open, $noun, $label ),
			sprintf( '%s đang có %d đợt tuyển dụng %s còn nhận hồ sơ', $label, $open, $noun ),
			sprintf( 'Năm %d, %s đang có %d thông báo tuyển dụng %s chưa hết hạn nộp', $y, $label, $open, $noun ),
		)[ $v ];
		$open_txt .= $positions > 0 ? sprintf( ', với %d vị trí việc làm', $positions ) : '';
		if ( ! empty( $g['next_deadline'] ) ) {
			$open_txt .= sprintf( '; hạn nộp gần nhất là ngày %s', wp_date( 'd/m/Y', strtotime( (string) $g['next_deadline'] ) ) );
		}
		$open_txt .= '.';
	} else {
		$open_txt = array(
			sprintf( 'Hiện chưa có thông báo tuyển dụng %s nào tại %s còn hạn nộp hồ sơ.', $noun, $label ),
			sprintf( '%s chưa có đợt tuyển dụng %s nào đang nhận hồ sơ.', $label, $noun ),
			sprintf( 'Tại thời điểm này, chưa có thông báo tuyển dụng %s tại %s còn hạn.', $noun, $label ),
		)[ $v ];
		$open_txt .= ' Trang tự cập nhật ngay khi cơ quan tuyển dụng đăng thông báo mới; trong lúc chờ, bạn có thể ôn thi trước hoặc xem tin ở các tỉnh, thành khác.';
	}
	$hist = $recent > 0 ? sprintf( ' Trong 12 tháng qua, Công Viên Chức đã ghi nhận %d thông báo tuyển dụng %s tại %s.', $recent, $noun, $label ) : '';
	$src  = array(
		' Mọi tin lấy từ cổng thông tin chính thức của cơ quan tuyển dụng, kèm hạn nộp, chỉ tiêu, đề trắc nghiệm để ôn và văn bản cần nắm.',
		' Danh sách tổng hợp từ nguồn chính thức (sở, ngành, UBND, đơn vị tuyển dụng); mỗi tin có hạn nộp, chỉ tiêu và đề ôn thi theo tin.',
		' Mỗi tin ghi rõ nguồn đăng chính thức, hạn nộp, chỉ tiêu, kèm đề trắc nghiệm và văn bản pháp luật cần ôn.',
	)[ $v ];

	return $open_txt . $hist . $src;
}

/* ------------------------------------------------------------------
 * Hồ sơ cơ quan theo tỉnh (03/11/2026) - api/career/province-profile (nguồn chính thức đã xác minh, không AI, không dữ liệu mẫu).
 * Công chức: sở, ngành cấp tỉnh + UBND cấp xã + khối Đảng, Mặt trận. Viên chức: sở quản lý + đơn vị sự nghiệp theo nhóm.
 * ------------------------------------------------------------------ */
function cvc_rec_geo_profile( string $preset_key, int $province_id ): array {
	$kind = (string) ( cvc_rec_presets()[ $preset_key ]['api']['kind'] ?? '' );
	if ( ! in_array( $kind, array( 'civil', 'public' ), true ) ) {
		return array();
	}
	$res = cvc_ci_api( '/api/career/province-profile', array( 'province_id' => $province_id, 'kind' => $kind ), null, 10, 3600 );
	return $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
}

/** Tên cơ quan ngắn gọn trong trang tỉnh: bỏ đuôi tên tỉnh ("Sở Tài chính tỉnh Lạng Sơn" -> "Sở Tài chính"). */
function cvc_rec_geo_short_org( string $name, string $province_name ): string {
	if ( ! preg_match( '/^Sở\s/u', $name ) ) {
		return $name; // Chỉ rút gọn tên sở; UBND, cổng thông tin, đơn vị giữ nguyên tên đầy đủ.
	}
	$short = cvc_rec_geo_label( $province_name );
	$plain = preg_replace( '/^(Tỉnh|Thành phố)\s+/u', '', $province_name );
	$out   = preg_replace( '/\s*(,\s*)?(tỉnh|thành phố|TP\.?)\s*' . preg_quote( (string) $plain, '/' ) . '\s*$/iu', '', $name );
	$out   = preg_replace( '/\s*,\s*(' . preg_quote( (string) $plain, '/' ) . '|' . preg_quote( $short, '/' ) . '|TP\.? ?HCM|TPHCM)\s*$/iu', '', (string) $out );
	return '' !== trim( (string) $out ) ? trim( (string) $out ) : $name;
}

function cvc_rec_geo_org_link( array $o, string $province_name ): string {
	$name = esc_html( cvc_rec_geo_short_org( (string) ( $o['name'] ?? '' ), $province_name ) );
	$url  = (string) ( $o['url'] ?? '' );
	$tag  = ! empty( $o['hiring'] ) ? ' <span class="rh-org-tag">đã có tin</span>' : '';
	if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
		return $name . $tag;
	}
	return '<a href="' . esc_url( $url ) . '" rel="nofollow noopener" target="_blank">' . $name . '</a>' . $tag;
}

/** Danh sách cơ quan, hiện tối đa $max mục, phần còn lại trong <details>. */
function cvc_rec_geo_org_list( array $list, string $province_name, int $max = 12 ): string {
	if ( ! $list ) {
		return '';
	}
	$li = static fn ( $o ) => '<li>' . cvc_rec_geo_org_link( (array) $o, $province_name ) . '</li>';
	$h  = '<ul class="rh-orgs">' . implode( '', array_map( $li, array_slice( $list, 0, $max ) ) ) . '</ul>';
	if ( count( $list ) > $max ) {
		$h .= '<details class="rh-orgs-more"><summary>Xem thêm ' . ( count( $list ) - $max ) . ' đơn vị</summary><ul class="rh-orgs">' . implode( '', array_map( $li, array_slice( $list, $max ) ) ) . '</ul></details>';
	}
	return $h;
}

/** Câu hỏi thường gặp của trang tỉnh - chỉ trả lời bằng dữ liệu có thật. */
function cvc_rec_geo_faq( array $preset, array $g, array $pf, int $open ): array {
	$noun  = (string) $preset['noun'];
	$label = (string) $g['label'];
	$y     = cvc_rec_year();
	$depts = (array) ( $pf['departments'] ?? array() );
	$snv   = null;
	foreach ( $depts as $d ) {
		if ( 'snv' === ( $d['code'] ?? '' ) ) {
			$snv = $d;
		}
	}
	$portal = (array) ( $pf['portal'] ?? array() );
	$faq    = array();
	$faq[]  = array(
		'q' => sprintf( '%s có đang tuyển dụng %s không?', $label, $noun ),
		'a' => $open > 0
			? sprintf( 'Có. Hiện có %d thông báo tuyển dụng %s tại %s còn hạn nộp hồ sơ%s. Danh sách ở đầu trang được cập nhật liên tục.', $open, $noun, $label, ! empty( $g['next_deadline'] ) ? ', hạn gần nhất ngày ' . wp_date( 'd/m/Y', strtotime( (string) $g['next_deadline'] ) ) : '' )
			: sprintf( 'Hiện chưa có thông báo tuyển dụng %s tại %s còn hạn nộp. Khi cơ quan tuyển dụng đăng thông báo mới, tin sẽ tự hiện ở đầu trang này.', $noun, $label ),
	);
	$where = array();
	if ( $snv ) {
		$where[] = cvc_rec_geo_short_org( (string) $snv['name'], (string) $g['name'] ) . ( ! empty( $snv['url'] ) ? ' (' . preg_replace( '#^https?://#', '', rtrim( (string) $snv['url'], '/' ) ) . ')' : '' );
	}
	if ( $portal ) {
		$where[] = 'cổng thông tin điện tử ' . $label . ( ! empty( $portal['url'] ) ? ' (' . preg_replace( '#^https?://#', '', rtrim( (string) $portal['url'], '/' ) ) . ')' : '' );
	}
	if ( $where ) {
		$faq[] = array(
			'q' => sprintf( 'Thông báo tuyển dụng %s %s được đăng ở đâu?', $noun, $label ),
			'a' => sprintf( 'Thông báo chính thức được đăng trên trang của cơ quan, đơn vị tuyển dụng, trong đó có %s. Công Viên Chức tổng hợp các thông báo này, ghi rõ nguồn và hạn nộp của từng tin.', implode( ' và ', $where ) ),
		);
	}
	$au = (array) ( $pf['admin_units'] ?? array() );
	$nx = (int) ( $au['commune'] ?? 0 ) + (int) ( $au['ward'] ?? 0 ) + (int) ( $au['special_zone'] ?? 0 );
	if ( $nx > 0 ) {
		$parts = array_filter( array( (int) $au['commune'] ? (int) $au['commune'] . ' xã' : '', (int) $au['ward'] ? (int) $au['ward'] . ' phường' : '', (int) $au['special_zone'] ? (int) $au['special_zone'] . ' đặc khu' : '' ) );
		$faq[] = array(
			'q' => sprintf( '%s có bao nhiêu xã, phường?', $label ),
			'a' => sprintf( 'Theo danh mục đơn vị hành chính hiện hành, %s có %d đơn vị hành chính cấp xã gồm %s.%s', $label, $nx, implode( ', ', $parts ), 'civil' === ( $pf['kind'] ?? '' ) ? ' Mỗi xã, phường, đặc khu đều có cơ quan sử dụng công chức.' : '' ),
		);
	}
	$faq[] = array(
		'q' => sprintf( 'Ôn thi %s %s năm %d thế nào?', $noun, $label, $y ),
		'a' => 'civil' === ( $pf['kind'] ?? '' )
			? 'Bạn có thể luyện đề trắc nghiệm kiến thức chung và văn bản pháp luật về cán bộ, công chức trên Công Viên Chức; với từng thông báo có đề riêng, trang tin ghi rõ môn thi và tài liệu cần ôn.'
			: 'Ôn theo ngành của vị trí dự tuyển (giáo dục, y tế, văn hóa...) và văn bản pháp luật về viên chức; với từng thông báo có đề riêng, trang tin ghi rõ môn thi và tài liệu cần ôn.',
	);
	return $faq;
}

/** Khối hồ sơ cơ quan + lịch sử + hỏi đáp + nhận thông báo của trang tỉnh. */
function cvc_rec_geo_render_profile( string $preset_key, array $preset, array $g, array $pf, int $open, bool $logged_in ): void {
	if ( ! $pf ) {
		return;
	}
	$kind  = (string) ( $pf['kind'] ?? '' );
	$label = (string) $g['label'];
	$pname = (string) $g['name'];
	$noun  = (string) $preset['noun'];
	$depts = (array) ( $pf['departments'] ?? array() );
	$grp   = (array) ( $pf['groups'] ?? array() );
	$au    = (array) ( $pf['admin_units'] ?? array() );
	$hist  = (array) ( $pf['history'] ?? array() );
	$is_city = 0 === mb_stripos( $pname, 'Thành phố', 0, 'UTF-8' );
	$v     = (int) $g['id'] % 3;
	?>
	<section class="rh-prof" id="co-quan" aria-labelledby="rh-prof-h">
		<div class="rh-sec-head"><h2 id="rh-prof-h"><?php echo esc_html( ( 'civil' === $kind ? 'Cơ quan tuyển dụng công chức tại ' : 'Đơn vị tuyển dụng viên chức tại ' ) . $label ); ?></h2><?php if ( ! empty( $pf['updated_at'] ) ) : ?><span>Cập nhật <?php echo esc_html( wp_date( 'd/m/Y', strtotime( (string) $pf['updated_at'] ) ) ); ?></span><?php endif; ?></div>
		<?php if ( 'civil' === $kind ) : ?>
			<?php
			$nx = (int) ( $au['commune'] ?? 0 ) + (int) ( $au['ward'] ?? 0 ) + (int) ( $au['special_zone'] ?? 0 );
			$parts = array_filter( array( (int) ( $au['commune'] ?? 0 ) ? (int) $au['commune'] . ' xã' : '', (int) ( $au['ward'] ?? 0 ) ? (int) $au['ward'] . ' phường' : '', (int) ( $au['special_zone'] ?? 0 ) ? (int) $au['special_zone'] . ' đặc khu' : '' ) );
			$intro = array(
				'Công chức tại %1$s làm việc trong cơ quan của Đảng, Mặt trận Tổ quốc, các sở, ngành thuộc UBND %2$s và chính quyền cấp xã.',
				'Ở %1$s, công chức được tuyển vào các sở, ngành thuộc UBND %2$s, cơ quan Đảng, Mặt trận Tổ quốc và UBND cấp xã.',
				'Nơi làm việc của công chức %1$s gồm các sở, ngành cấp tỉnh, cơ quan Đảng, Mặt trận Tổ quốc và chính quyền xã, phường.',
			)[ $v ];
			?>
			<p class="rh-prof-lead"><?php echo esc_html( sprintf( $intro, $label, $is_city ? 'thành phố' : 'tỉnh' ) . ( $nx ? sprintf( ' %s hiện có %d đơn vị hành chính cấp xã (%s).', $label, $nx, implode( ', ', $parts ) ) : '' ) ); ?></p>
			<div class="rh-prof-grid">
				<?php if ( $depts || ! empty( $pf['portal'] ) ) : ?>
					<div class="rh-prof-col"><h3>Sở, ngành cấp <?php echo $is_city ? 'thành phố' : 'tỉnh'; ?></h3><?php echo cvc_rec_geo_org_list( array_merge( ! empty( $pf['portal'] ) ? array( array( 'name' => 'Cổng thông tin điện tử ' . $label, 'url' => $pf['portal']['url'] ?? '' ) ) : array(), $depts, (array) ( $grp['state'] ?? array() ) ), $pname, 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $grp['commune'] ) || ! empty( $grp['party'] ) ) : ?>
					<div class="rh-prof-col">
						<?php if ( ! empty( $grp['party'] ) ) : ?><h3>Khối Đảng, Mặt trận, đoàn thể</h3><?php echo cvc_rec_geo_org_list( (array) $grp['party'], $pname, 8 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?>
						<?php if ( ! empty( $grp['commune'] ) ) : ?><h3>Chính quyền cấp xã</h3><?php echo cvc_rec_geo_org_list( (array) $grp['commune'], $pname, 10 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<?php
			$mgr   = array_values( array_filter( $depts, static fn ( $d ) => in_array( $d['code'] ?? '', array( 'sgddt', 'syt', 'svhttdl', 'snv' ), true ) ) );
			$cnt   = array( 'education' => count( (array) ( $grp['education'] ?? array() ) ), 'health' => count( (array) ( $grp['health'] ?? array() ) ), 'culture' => count( (array) ( $grp['culture'] ?? array() ) ) );
			$intro = array(
				'Viên chức tại %1$s làm việc trong các đơn vị sự nghiệp công lập: trường học, bệnh viện, trung tâm y tế, đơn vị văn hóa, thể thao và các trung tâm dịch vụ công.',
				'Ở %1$s, viên chức được tuyển vào trường học, cơ sở y tế, đơn vị văn hóa, thể thao và các đơn vị sự nghiệp công lập khác thuộc sở, ngành và chính quyền cấp xã.',
				'Đơn vị tuyển viên chức tại %1$s gồm trường học các cấp, bệnh viện, trung tâm y tế, bảo tàng, thư viện, nhà hát và các trung tâm sự nghiệp công lập.',
			)[ $v ];
			$known = array_filter( array( $cnt['education'] ? $cnt['education'] . ' đơn vị giáo dục' : '', $cnt['health'] ? $cnt['health'] . ' đơn vị y tế' : '', $cnt['culture'] ? $cnt['culture'] . ' đơn vị văn hóa, thể thao' : '' ) );
			?>
			<p class="rh-prof-lead"><?php echo esc_html( sprintf( $intro, $label ) . ( $known ? ' Công Viên Chức đang theo dõi thông báo tuyển dụng của ' . implode( ', ', $known ) . ' tại ' . $label . ' (danh sách dưới đây).' : '' ) ); ?></p>
			<?php if ( $mgr ) : ?><h3>Cơ quan quản lý</h3><?php echo cvc_rec_geo_org_list( $mgr, $pname, 6 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?>
			<div class="rh-prof-grid">
				<?php foreach ( array( 'education' => 'Giáo dục – đào tạo', 'health' => 'Y tế', 'culture' => 'Văn hóa – thể thao – du lịch', 'other' => 'Đơn vị sự nghiệp khác' ) as $gk => $gl ) : ?>
					<?php if ( ! empty( $grp[ $gk ] ) ) : ?><div class="rh-prof-col"><h3><?php echo esc_html( $gl ); ?> <small><?php echo count( (array) $grp[ $gk ] ); ?></small></h3><?php echo cvc_rec_geo_org_list( (array) $grp[ $gk ], $pname, 10 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<p class="rh-prof-note">Chỉ liệt kê cơ quan, đơn vị có trang thông tin chính thức đã được Công Viên Chức xác minh hoặc đã có thông báo tuyển dụng; danh sách được bổ sung dần. Nhãn “đã có tin” là đơn vị từng đăng thông báo tuyển dụng <?php echo esc_html( $noun ); ?> được ghi nhận.</p>
	</section>

	<?php
	$months = array_map( 'intval', (array) ( $hist['months'] ?? array() ) );
	$closed = (array) ( $hist['recent_closed'] ?? array() );
	if ( (int) ( $hist['total_24m'] ?? 0 ) >= 5 || $closed ) :
		arsort( $months );
		$top = array_slice( array_keys( array_filter( $months ) ), 0, 3, true );
		?>
		<section class="rh-hist" aria-labelledby="rh-hist-h">
			<div class="rh-sec-head"><h2 id="rh-hist-h"><?php echo esc_html( 'Tuyển dụng ' . $noun . ' ' . $label . ' những đợt gần đây' ); ?></h2></div>
			<?php if ( (int) ( $hist['total_24m'] ?? 0 ) >= 5 && $top ) : ?>
				<p><?php echo esc_html( sprintf( 'Trong 24 tháng qua có %d thông báo được ghi nhận; nhiều nhất vào %s.', (int) $hist['total_24m'], implode( ', ', array_map( static fn ( $m ) => 'tháng ' . (int) $m, $top ) ) ) ); ?></p>
			<?php endif; ?>
			<?php if ( $closed ) : ?>
				<ul class="rh-orgs">
					<?php foreach ( $closed as $c ) : ?><li><a href="<?php echo esc_url( cvc_recruitment_url( (string) $c['slug'] ) ); ?>"><?php echo esc_html( (string) $c['title'] ); ?></a><?php echo ! empty( $c['deadline'] ) ? ' <small>· hết hạn ' . esc_html( wp_date( 'd/m/Y', strtotime( (string) $c['deadline'] ) ) ) . '</small>' : ''; ?></li><?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<section class="rh-notify" aria-labelledby="rh-notify-h">
		<h2 id="rh-notify-h"><?php echo esc_html( 'Nhận thông báo khi ' . $label . ' có tin tuyển dụng ' . $noun ); ?></h2>
		<?php if ( $logged_in ) : ?>
			<form id="ci-goal-form" class="rh-notify-form">
				<input type="hidden" name="employment_type" value="<?php echo esc_attr( $kind ); ?>">
				<input type="hidden" name="province_id" value="<?php echo (int) $g['id']; ?>">
				<label class="ec-sr" for="ci-goal-family">Nhóm vị trí</label>
				<select id="ci-goal-family" name="job_family" class="ci-field"><option value="">Mọi nhóm vị trí</option><?php foreach ( cvc_ci_families() as $fk => $fl ) : ?><option value="<?php echo esc_attr( $fk ); ?>"><?php echo esc_html( $fl ); ?></option><?php endforeach; ?></select>
				<button type="submit" class="ci-btn is-primary">Đặt mục tiêu &amp; nhận thông báo</button>
			</form>
			<p class="ci-small">Lưu mục tiêu dự tuyển: <?php echo esc_html( $noun . ' · ' . $label ); ?>. Hệ thống báo cho bạn khi có tin mới khớp mục tiêu.</p>
		<?php else : ?>
			<p>Đặt mục tiêu dự tuyển <?php echo esc_html( $noun . ' tại ' . $label ); ?> để được báo khi có thông báo mới, kèm đề ôn thi phù hợp.</p>
			<a class="ci-btn is-primary" href="<?php echo esc_url( cvc_ci_login_url() ); ?>" rel="nofollow">Đăng nhập để nhận thông báo</a>
		<?php endif; ?>
	</section>

	<?php
	$faq = cvc_rec_geo_faq( $preset, $g, $pf, $open );
	if ( $faq ) :
		?>
		<section class="rh-faq" aria-labelledby="rh-faq-h">
			<div class="rh-sec-head"><h2 id="rh-faq-h">Câu hỏi thường gặp</h2></div>
			<?php foreach ( $faq as $qa ) : ?><details><summary><?php echo esc_html( $qa['q'] ); ?></summary><p><?php echo esc_html( $qa['a'] ); ?></p></details><?php endforeach; ?>
			<?php // 19/12/2026: bỏ FAQPage JSON-LD (câu hỏi mẫu lặp trên ~136 trang tỉnh). ?>
		</section>
		<?php
	endif;
}

/** Giao diện trang tỉnh v2 (03/11/2026): ?giao-dien=moi|cu để xem trước / quay lại; tùy chọn cvc_rec_geo_v2 = 1 bật cho mọi người. */
function cvc_rec_geo_v2_active(): bool {
	$q = isset( $_GET['giao-dien'] ) ? sanitize_key( wp_unslash( $_GET['giao-dien'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'cu' === $q ) {
		return false;
	}
	return 'moi' === $q || '1' === (string) get_option( 'cvc_rec_geo_v2', '0' );
}

/** Đăng ký nhận email tin tuyển dụng theo tỉnh (03/11/2026) -> Laravel api/career/geo-alerts (gửi email xác nhận). */
add_action( 'wp_ajax_cvc_geo_alert', 'cvc_geo_alert_ajax' );
add_action( 'wp_ajax_nopriv_cvc_geo_alert', 'cvc_geo_alert_ajax' );
function cvc_geo_alert_ajax(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- form công khai (trang có thể được cache), chống bot bằng bẫy + giới hạn ở backend.
	$email = sanitize_email( wp_unslash( (string) ( $_POST['email'] ?? '' ) ) );
	$kind  = sanitize_key( wp_unslash( (string) ( $_POST['kind'] ?? '' ) ) );
	$prov  = absint( $_POST['province_id'] ?? 0 );
	$trap  = (string) wp_unslash( $_POST['website'] ?? '' );
	// phpcs:enable
	if ( '' !== $trap ) {
		wp_send_json( array( 'success' => true, 'data' => array( 'message' => 'Đã ghi nhận.' ) ) );
	}
	if ( ! is_email( $email ) || ! $prov || ! in_array( $kind, array( 'civil', 'public' ), true ) ) {
		wp_send_json( array( 'success' => false, 'data' => array( 'message' => 'Vui lòng nhập email hợp lệ.' ) ) );
	}
	$src = sanitize_key( wp_unslash( (string) ( $_POST['source'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$src = in_array( $src, array( 'trang-tinh', 'tin-tuyen-dung', 'lam-thu' ), true ) ? $src : 'trang-tinh';
	// 10/12/2026: gửi kèm token đăng nhập -> email tài khoản đã xác minh được bật ngay, không cần email xác nhận.
	$res = ( new CVC_Api_Client( null, 20 ) )->post( '/api/career/geo-alerts', array( 'email' => $email, 'province_id' => $prov, 'kind' => $kind, 'source' => $src ), function_exists( 'cvc_auth_token' ) ? ( cvc_auth_token() ?: null ) : null );
	$msg = (string) ( $res['data']['message'] ?? '' );
	if ( 429 === (int) ( $res['status'] ?? 0 ) ) {
		$msg = 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít phút.';
	} elseif ( '' === $msg || ( ! $res['ok'] && 422 !== (int) ( $res['status'] ?? 0 ) ) ) {
		$msg = $res['ok'] ? 'Đã ghi nhận.' : 'Hệ thống đang bận, vui lòng thử lại sau.';
	}
	wp_send_json( array( 'success' => ! empty( $res['ok'] ), 'data' => array( 'message' => $msg ) ) );
}

/**
 * Ô "Nhận email tin tuyển dụng theo tỉnh" dùng lại ở trang chi tiết tin và màn kết thúc làm thử (10/12/2026).
 * $o: province_id (0 = để người dùng chọn), kind civil|public, source tin-tuyen-dung|lam-thu, title, lead, collapsed (bool).
 */
function cvc_geo_alert_form( array $o ): void {
	static $n = 0;
	++$n;
	$prov  = (int) ( $o['province_id'] ?? 0 );
	$kind  = in_array( $o['kind'] ?? '', array( 'civil', 'public' ), true ) ? (string) $o['kind'] : 'public';
	$list  = cvc_rec_geo_provinces( 'civil' === $kind ? 'cong-chuc' : 'vien-chuc' );
	$me    = function_exists( 'cvc_current_user' ) ? cvc_current_user() : null;
	$email = is_array( $me ) ? (string) ( $me['email'] ?? '' ) : '';
	$id    = 'cvc-ga-' . $n;
	$title = (string) ( $o['title'] ?? 'Nhận email khi có tin tuyển dụng mới' );
	$lead  = (string) ( $o['lead'] ?? 'Chỉ gửi khi có thông báo mới, kèm hạn nộp và nguồn chính thức. Hủy bất cứ lúc nào.' );
	if ( ! $list ) {
		return;
	}
	?>
	<<?php echo ! empty( $o['collapsed'] ) ? 'details' : 'section'; ?> class="cvc-ga<?php echo ! empty( $o['collapsed'] ) ? ' is-collapsed' : ''; ?>" aria-label="<?php echo esc_attr( $title ); ?>">
		<?php if ( ! empty( $o['collapsed'] ) ) : ?><summary><?php echo esc_html( $title ); ?></summary><?php else : ?><p class="cvc-ga-h"><?php echo esc_html( $title ); ?></p><?php endif; ?>
		<p class="cvc-ga-lead"><?php echo esc_html( $lead ); ?></p>
		<form class="cvc-ga-form" data-source="<?php echo esc_attr( (string) ( $o['source'] ?? 'trang-tinh' ) ); ?>" novalidate>
			<div class="cvc-ga-row">
				<label class="cvc-ga-sr" for="<?php echo esc_attr( $id ); ?>-p">Tỉnh, thành phố</label>
				<select id="<?php echo esc_attr( $id ); ?>-p" name="province_id" required>
					<?php if ( ! $prov ) : ?><option value="">Chọn tỉnh, thành phố</option><?php endif; ?>
					<?php foreach ( $list as $g ) : ?><option value="<?php echo (int) $g['id']; ?>"<?php selected( $prov, (int) $g['id'] ); ?>><?php echo esc_html( (string) $g['label'] ); ?></option><?php endforeach; ?>
				</select>
				<label class="cvc-ga-sr" for="<?php echo esc_attr( $id ); ?>-k">Loại tin</label>
				<select id="<?php echo esc_attr( $id ); ?>-k" name="kind">
					<option value="public"<?php selected( $kind, 'public' ); ?>>Viên chức</option>
					<option value="civil"<?php selected( $kind, 'civil' ); ?>>Công chức</option>
				</select>
			</div>
			<div class="cvc-ga-row">
				<label class="cvc-ga-sr" for="<?php echo esc_attr( $id ); ?>-e">Email nhận thông báo</label>
				<input id="<?php echo esc_attr( $id ); ?>-e" type="email" name="email" required maxlength="190" autocomplete="email" placeholder="Email của bạn" value="<?php echo esc_attr( $email ); ?>">
				<input type="text" name="website" tabindex="-1" autocomplete="off" class="cvc-ga-hp" aria-hidden="true">
				<button type="submit">Nhận tin</button>
			</div>
			<p class="cvc-ga-msg" role="status" aria-live="polite"></p>
		</form>
	</<?php echo ! empty( $o['collapsed'] ) ? 'details' : 'section'; ?>>
	<?php
	if ( 1 === $n ) :
		?>
		<style>
		.cvc-ga{margin:16px 0;padding:14px 16px;border:1px solid #d9e2ec;border-radius:12px;background:#f7fafc}
		.cvc-ga-h,.cvc-ga summary{margin:0 0 4px;font-weight:bold;color:#123a63;font-size:16px}.cvc-ga summary{cursor:pointer;margin:0}
		.cvc-ga.is-collapsed{background:#fff}.cvc-ga.is-collapsed[open] summary{margin-bottom:6px}
		.cvc-ga-lead{margin:0 0 10px;color:#4a5a6b;font-size:14px}
		.cvc-ga-row{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px}
		.cvc-ga select,.cvc-ga input[type=email]{flex:1 1 160px;min-width:0;border:1px solid #c9d3de;border-radius:8px;padding:9px 10px;font-size:15px;background:#fff;color:#14263b}
		.cvc-ga button{flex:none;border:0;border-radius:8px;padding:9px 16px;background:#123a63;color:#fff;font-weight:bold;font-size:15px;cursor:pointer}
		.cvc-ga button[disabled]{opacity:.6}
		.cvc-ga-hp,.cvc-ga-sr{position:absolute!important;left:-9999px!important;width:1px;height:1px;overflow:hidden}
		.cvc-ga-msg{margin:0;font-size:14px;color:#4a5a6b}.cvc-ga-msg.is-ok{color:#176c2b}.cvc-ga-msg.is-err{color:#c4232f}
		</style>
		<script>
		(function () {
			document.addEventListener('submit', function (ev) {
				var f = ev.target;
				if (!f.classList || !f.classList.contains('cvc-ga-form')) { return; }
				ev.preventDefault();
				var msg = f.querySelector('.cvc-ga-msg'), em = f.email.value.trim();
				if (!f.province_id.value) { msg.textContent = 'Vui lòng chọn tỉnh, thành phố.'; msg.className = 'cvc-ga-msg is-err'; return; }
				if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) { msg.textContent = 'Vui lòng nhập email hợp lệ.'; msg.className = 'cvc-ga-msg is-err'; return; }
				var btn = f.querySelector('button'); btn.disabled = true; msg.textContent = 'Đang gửi...'; msg.className = 'cvc-ga-msg';
				var fd = new FormData(); fd.append('action', 'cvc_geo_alert'); fd.append('email', em); fd.append('website', f.website.value);
				fd.append('province_id', f.province_id.value); fd.append('kind', f.kind.value); fd.append('source', f.getAttribute('data-source') || '');
				fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (r) { btn.disabled = false; msg.textContent = (r && r.data && r.data.message) || 'Có lỗi, vui lòng thử lại.'; msg.className = 'cvc-ga-msg ' + (r && r.success ? 'is-ok' : 'is-err'); })
					.catch(function () { btn.disabled = false; msg.textContent = 'Lỗi kết nối, vui lòng thử lại.'; msg.className = 'cvc-ga-msg is-err'; });
			});
		})();
		</script>
		<?php
	endif;
}

/** Khối liên kết đủ 34 tỉnh/thành của 1 loại (dùng ở trang loại và trang tỉnh). */
function cvc_rec_geo_render_links( string $preset_key, string $current_short = '' ): void {
	$pr   = cvc_rec_presets()[ $preset_key ] ?? null;
	$list = cvc_rec_geo_provinces( $preset_key );
	if ( ! $pr || ! $list ) {
		return;
	}
	?>
	<section class="rh-geo" aria-labelledby="rh-geo-h-<?php echo esc_attr( $preset_key ); ?>">
		<div class="rh-sec-head"><h2 id="rh-geo-h-<?php echo esc_attr( $preset_key ); ?>"><?php echo esc_html( $pr['h1'] . ' theo tỉnh, thành phố' ); ?></h2><span>34 tỉnh, thành · số tin còn hạn<?php if ( '' !== $current_short && isset( $list[ $current_short ] ) && function_exists( 'cvc_rec_all_url' ) ) : ?> · <a href="<?php echo esc_url( cvc_rec_all_url( (int) $list[ $current_short ]['id'] ) ); ?>"><?php echo esc_html( 'Mọi tin tuyển dụng ' . cvc_rec_all_label( (string) $list[ $current_short ]['name'] ) ); ?></a><?php endif; ?></span></div>
		<ul class="rh-geo-list">
			<?php foreach ( $list as $g ) : ?>
				<?php $cur = $g['short'] === $current_short; ?>
				<li class="<?php echo (int) $g['open_count'] > 0 ? 'has-open' : ''; ?>"><a href="<?php echo esc_url( cvc_rec_geo_url( $preset_key, $g['short'] ) ); ?>"<?php echo $cur ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $g['label'] ); ?></a><?php if ( (int) $g['open_count'] > 0 ) : ?> <small><?php echo (int) $g['open_count']; ?></small><?php endif; ?></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/** URL trang chủ đề tuyển dụng theo loại (28/10/2026: URL ngắn /tuyen-vien-chuc/...; URL cũ /tuyen-dung/{key}/ chuyển 301). */
/**
 * 09/12/2026 (SEO tiêu đề tin): trang chủ đề "Tuyển {loại} {tỉnh}" mà 1 tin tuyển dụng thuộc về - giữ từ khóa chính
 * (vd "tuyển viên chức Hà Nội") cho trang tỉnh, tin chỉ dẫn về bằng breadcrumb + link có đúng cụm từ khóa.
 *
 * @return array{type_label: string, type_url: string, geo_url: ?string, anchor: string}|null
 */
function cvc_rd_hub( array $rec ): ?array {
	$key = array(
		'public_employee' => 'vien-chuc',
		'civil_servant'   => 'cong-chuc',
		'contract'        => 'hop-dong',
		'armed_forces'    => 'cong-an-quan-doi',
	)[ (string) ( $rec['recruitment_type'] ?? '' ) ] ?? null;
	$pr  = $key ? ( cvc_rec_presets()[ $key ] ?? null ) : null;
	if ( ! $pr ) {
		return null;
	}
	$prov = trim( (string) preg_replace( '/^(Tỉnh|Thành phố)\s+/u', '', (string) ( $rec['province']['name'] ?? '' ) ) );
	$prov = 'Hồ Chí Minh' === $prov ? 'TPHCM' : $prov;
	$geo  = null;
	if ( ! empty( $pr['geo'] ) && ! empty( $rec['province']['id'] ) ) {
		$g = cvc_rec_geo_by_id( $key, (int) $rec['province']['id'] );
		if ( $g && ! empty( $g['indexable'] ) ) {
			$geo = cvc_rec_geo_url( $key, (string) $g['short'] );
		}
	}

	return array(
		'type_label' => (string) $pr['h1'],
		'type_url'   => cvc_rec_preset_url( $key ),
		'geo_url'    => $geo,
		'anchor'     => trim( 'tuyển ' . $pr['noun'] . ( null !== $geo && '' !== $prov ? ' ' . $prov : '' ) ),
	);
}

function cvc_rec_preset_url( string $key, int $page = 1, array $args = array() ): string {
	$p = cvc_rec_presets()[ $key ] ?? null;
	if ( ! $p ) {
		return cvc_ci_url();
	}
	$url  = home_url( '/' . $p['path'] . '/' . ( $page > 1 ? 'page/' . $page . '/' : '' ) );
	$args = array_filter( $args, static fn ( $v ) => null !== $v && '' !== $v && 0 !== $v );

	return $args ? add_query_arg( $args, $url ) : $url;
}

function cvc_ci_kinds(): array {
	return array(
		'civil'    => 'Tuyển dụng công chức',
		'public'   => 'Tuyển dụng viên chức',
		'contract' => 'Hợp đồng lao động',
		'armed'    => 'Công an, quân đội',
		'other'    => 'Doanh nghiệp / khác',
	);
}

function cvc_ci_statuses(): array {
	// 11/12/2026: mặc định "Tất cả" - tin đang nhận hồ sơ xếp trước, tin đã hết hạn vẫn hiện (ghi rõ hết hạn) để tìm được.
	return array(
		'all'          => 'Tất cả (đang nhận hồ sơ trước, gồm tin đã hết hạn)',
		'open'         => 'Chỉ tin đang nhận hồ sơ',
		'closing_soon' => 'Sắp hết hạn (≤ 7 ngày)',
		'examining'    => 'Đang tổ chức thi / có kết quả',
	);
}

/**
 * 10/12/2026: trang "mọi tin tuyển dụng theo tỉnh" URL sạch /tuyen-dung/{tinh}/ (thay /tuyen-dung/?tinh=ID - 301).
 * 34 tỉnh, thành sau sắp xếp 2025: slug ngắn => mã tỉnh trong CSDL.
 */
function cvc_rec_all_provinces(): array {
	return array( 'ha-noi' => 2, 'cao-bang' => 3, 'tuyen-quang' => 4, 'dien-bien' => 5, 'lai-chau' => 6, 'son-la' => 7, 'lao-cai' => 8, 'thai-nguyen' => 9, 'lang-son' => 10, 'quang-ninh' => 11, 'bac-ninh' => 12, 'phu-tho' => 13, 'hai-phong' => 14, 'hung-yen' => 15, 'ninh-binh' => 16, 'thanh-hoa' => 17, 'nghe-an' => 18, 'ha-tinh' => 19, 'quang-tri' => 20, 'hue' => 21, 'da-nang' => 22, 'quang-ngai' => 23, 'gia-lai' => 24, 'khanh-hoa' => 25, 'dak-lak' => 26, 'lam-dong' => 27, 'dong-nai' => 28, 'ho-chi-minh' => 29, 'tay-ninh' => 30, 'dong-thap' => 31, 'vinh-long' => 32, 'an-giang' => 33, 'can-tho' => 34, 'ca-mau' => 35 );
}

function cvc_rec_all_short( int $province_id ): string {
	$s = array_search( $province_id, cvc_rec_all_provinces(), true );

	return false === $s ? '' : (string) $s;
}

function cvc_rec_all_url( int $province_id, int $page = 1 ): string {
	$s = cvc_rec_all_short( $province_id );
	if ( '' === $s ) {
		return cvc_ci_url( array( 'tinh' => $province_id ), $page );
	}

	return home_url( '/tuyen-dung/' . $s . '/' . ( $page > 1 ? 'page/' . $page . '/' : '' ) );
}

/** Tên tỉnh dùng trong tiêu đề: bỏ "Tỉnh/Thành phố"; Hồ Chí Minh -> TPHCM. */
function cvc_rec_all_label( string $name ): string {
	$n = trim( (string) preg_replace( '/^(Tỉnh|Thành phố)\s+/u', '', $name ) );

	return 'Hồ Chí Minh' === $n ? 'TPHCM' : $n;
}

function cvc_ci_url( array $args = array(), int $page = 1 ): string {
	// 10/12/2026: chỉ lọc tỉnh -> URL sạch /tuyen-dung/{tinh}/.
	$only = array_filter( $args, static fn ( $v ) => null !== $v && '' !== $v && array() !== $v );
	if ( array( 'tinh' ) === array_keys( $only ) && function_exists( 'cvc_rec_all_short' ) && '' !== cvc_rec_all_short( (int) $only['tinh'] ) ) {
		return cvc_rec_all_url( (int) $only['tinh'], $page );
	}
	$base = $page > 1 ? home_url( '/tuyen-dung/page/' . $page . '/' ) : home_url( '/tuyen-dung/' );
	$args = array_filter( $args, static fn ( $v ) => null !== $v && '' !== $v && array() !== $v );

	return empty( $args ) ? $base : add_query_arg( array_map( static fn ( $v ) => is_array( $v ) ? implode( ',', $v ) : $v, $args ), $base );
}

/**
 * Đọc bộ lọc từ URL (giữ tương thích ?tinh= ?loai= ?phuong-thuc= cũ).
 *
 * @return array<string, mixed>
 */
function cvc_ci_filters_from_request( array $src ): array {
	$kinds_legacy = array( 'civil_servant' => 'civil', 'public_employee' => 'public', 'contract_admin' => 'contract', 'contract_public_unit' => 'contract', 'armed_forces' => 'armed' );
	$kind_raw     = isset( $src['loai'] ) ? (string) wp_unslash( $src['loai'] ) : '';
	$kinds        = array();
	foreach ( array_filter( array_map( 'sanitize_key', explode( ',', $kind_raw ) ) ) as $k ) {
		$k = $kinds_legacy[ $k ] ?? $k;
		if ( isset( cvc_ci_kinds()[ $k ] ) ) {
			$kinds[ $k ] = $k;
		}
	}
	$family = isset( $src['nhom'] ) ? sanitize_key( wp_unslash( $src['nhom'] ) ) : '';
	$status = isset( $src['trang-thai'] ) ? sanitize_key( wp_unslash( $src['trang-thai'] ) ) : '';
	$sort   = isset( $src['sap-xep'] ) ? sanitize_key( wp_unslash( $src['sap-xep'] ) ) : '';
	$method = isset( $src['phuong-thuc'] ) ? sanitize_key( wp_unslash( $src['phuong-thuc'] ) ) : '';
	$tab    = isset( $src['tab'] ) ? sanitize_key( wp_unslash( $src['tab'] ) ) : '';

	return array(
		'q'           => isset( $src['q'] ) ? mb_substr( trim( sanitize_text_field( wp_unslash( (string) $src['q'] ) ) ), 0, 100 ) : '',
		'nhom'        => isset( cvc_ci_families()[ $family ] ) ? $family : '',
		'tinh'        => isset( $src['tinh'] ) ? absint( $src['tinh'] ) : 0,
		'loai'        => array_values( $kinds ),
		'trang-thai'  => isset( cvc_ci_statuses()[ $status ] ) && 'all' !== $status ? $status : '',
		'sap-xep'     => in_array( $sort, array( 'relevant', 'deadline', 'newest' ), true ) ? $sort : '',
		'luu'         => ! empty( $src['luu'] ) ? 1 : 0,
		'phuong-thuc' => function_exists( 'cvc_recruitment_method_options' ) && isset( cvc_recruitment_method_options()[ $method ] ) ? $method : '',
		'tab'         => in_array( $tab, array( 'jobs', 'exams', 'resources', 'path', 'matching' ), true ) ? $tab : 'jobs',
		'de-nhom'     => isset( $src['de-nhom'] ) ? sanitize_key( wp_unslash( $src['de-nhom'] ) ) : '',
		'loai-de'     => isset( $src['loai-de'] ) && in_array( $src['loai-de'], array( 'practice', 'mock', 'official' ), true ) ? (string) $src['loai-de'] : '',
		'de-sap-xep'  => isset( $src['de-sap-xep'] ) && in_array( $src['de-sap-xep'], array( 'relevance', 'title', 'duration', 'newest' ), true ) ? (string) $src['de-sap-xep'] : '',
		'da-lam'      => isset( $src['da-lam'] ) && in_array( $src['da-lam'], array( 'done', 'not_done' ), true ) ? (string) $src['da-lam'] : '',
		'tin'         => isset( $src['tin'] ) ? absint( $src['tin'] ) : 0,
		// Cổng đơn vị (21/10/2026): tin đơn vị ngoài công lập ở mục riêng.
		'khu-vuc'     => isset( $src['khu-vuc'] ) && 'ngoai-cong-lap' === sanitize_key( wp_unslash( $src['khu-vuc'] ) ) ? 'ngoai-cong-lap' : '',
	);
}

/** Tham số URL (để giữ khi phân trang) từ bộ lọc. */
function cvc_ci_url_args( array $f ): array {
	return array(
		'q'           => $f['q'],
		'nhom'        => $f['nhom'],
		'tinh'        => $f['tinh'] ?: null,
		'loai'        => $f['loai'],
		'trang-thai'  => $f['trang-thai'],
		'sap-xep'     => $f['sap-xep'],
		'luu'         => $f['luu'] ?: null,
		'phuong-thuc' => $f['phuong-thuc'],
		'khu-vuc'     => $f['khu-vuc'] ?? '',
	);
}

/* ------------------------------------------------------------------
 * Gọi API
 * ------------------------------------------------------------------ */
function cvc_ci_api( string $path, array $query = array(), ?string $token = null, int $timeout = 12, int $cache = 0 ): array {
	$key = '';
	if ( null === $token && $cache > 0 ) {
		$key    = 'cvc_ci_' . md5( $path . '|' . wp_json_encode( $query ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}
	$res = ( new CVC_Api_Client( null, $timeout ) )->get( $path, $query, $token );
	if ( ! $res['ok'] && ! in_array( (int) ( $res['status'] ?? 0 ), array( 401, 402, 403, 404, 422 ), true ) ) {
		$res = ( new CVC_Api_Client( null, $timeout + 10 ) )->get( $path, $query, $token );
	}
	if ( '' !== $key && $res['ok'] ) {
		set_transient( $key, $res, $cache );
	}

	return $res;
}

function cvc_ci_jobs_query( array $f, int $page ): array {
	return array_filter(
		array(
			'q'           => $f['q'],
			'job_family'  => $f['nhom'],
			'province_id' => $f['tinh'] ?: null,
			'kind'        => $f['loai'] ?: null,
			'status'      => $f['trang-thai'] ?: 'all',
			'sort'        => $f['sap-xep'] ?: 'newest',
			'saved'       => $f['luu'] ? 1 : null,
			'method'      => $f['phuong-thuc'],
			'sector'      => 'ngoai-cong-lap' === ( $f['khu-vuc'] ?? '' ) ? 'private' : null,
			'page'        => $page,
			'per_page'    => 10,
		),
		static fn ( $v ) => null !== $v && '' !== $v
	);
}

function cvc_ci_exams_query( array $f, int $page ): array {
	return array_filter(
		array(
			'q'              => $f['q'],
			'job_family'     => $f['de-nhom'] ?: $f['nhom'],
			'exam_type'      => $f['loai-de'],
			'sort'           => $f['de-sap-xep'] ?: 'relevance',
			'done'           => $f['da-lam'],
			'recruitment_id' => $f['tin'] ?: null,
			'page'           => $page,
			'per_page'       => 10,
		),
		static fn ( $v ) => null !== $v && '' !== $v
	);
}

function cvc_ci_resources_query( array $f, int $page ): array {
	return array_filter(
		array(
			'q'              => $f['q'],
			'job_family'     => $f['nhom'],
			'recruitment_id' => $f['tin'] ?: null,
			'page'           => $page,
			'per_page'       => 10,
		),
		static fn ( $v ) => null !== $v && '' !== $v
	);
}

/* ------------------------------------------------------------------
 * Render helpers
 * ------------------------------------------------------------------ */
function cvc_ci_date( ?string $iso ): string {
	if ( empty( $iso ) ) {
		return '';
	}
	$ts = strtotime( $iso );

	return $ts ? wp_date( 'd/m/Y', $ts, new DateTimeZone( 'Asia/Ho_Chi_Minh' ) ) : '';
}

function cvc_ci_status_pill( array $st ): string {
	$cls = array(
		'open'         => '',
		'closing_soon' => ' is-gold',
		'no_deadline'  => ' is-gray',
		'examining'    => ' is-blue',
		'result'       => ' is-blue',
		'closed'       => ' is-gray',
	)[ (string) ( $st['key'] ?? '' ) ] ?? ' is-gray';

	return '<span class="ci-pill' . esc_attr( $cls ) . '">' . esc_html( (string) ( $st['label'] ?? '' ) ) . '</span>';
}

function cvc_ci_tier_pill( string $tier, string $label = '' ): string {
	$map = array(
		'official'  => array( '', 'Chính thức' ),
		'curated'   => array( ' is-blue', 'Đã biên tập' ),
		'personal'  => array( ' is-blue', 'Riêng cho tin' ),
		'suggested' => array( ' is-gold', 'Tham khảo' ),
	);
	$m   = $map[ $tier ] ?? array( ' is-gray', 'Liên quan' );

	return '<span class="ci-pill' . esc_attr( $m[0] ) . '" title="' . esc_attr( $label ) . '">' . esc_html( $m[1] ) . '</span>';
}

function cvc_ci_login_url(): string {
	return cvc_login_url( home_url( add_query_arg( null, null ) ) );
}

/** 1 thẻ tin tuyển dụng (danh sách). */
function cvc_ci_render_job_card( array $r, bool $logged_in, bool $hub = false ): void {
	$st    = (array) ( $r['status'] ?? array() );
	$exams = (array) ( $r['exams'] ?? array() );
	$meta  = array_filter(
		array(
			! empty( $r['agency']['name'] ) ? (string) $r['agency']['name'] : null,
			! empty( $r['province']['name'] ) ? 'Địa phương: ' . $r['province']['name'] : null,
			! empty( $r['total_positions'] ) ? 'Chỉ tiêu: ' . number_format_i18n( (int) $r['total_positions'] ) : null,
			! empty( $r['doc_number'] ) ? 'Số ' . $r['doc_number'] : null,
		)
	);
	?>
	<article class="ci-job" data-id="<?php echo (int) $r['id']; ?>">
		<div class="ci-job-top">
			<div class="ci-job-logo" aria-hidden="true">⌂</div>
			<div class="ci-job-main">
				<h3 class="ci-job-title"><?php if ( ! empty( $r['pinned'] ) ) : ?><span class="ci-pill is-blue" title="Tin được đơn vị ghim"><i class="fa-solid fa-thumbtack" aria-hidden="true"></i> Ghim</span> <?php endif; ?><a href="<?php echo esc_url( cvc_recruitment_url( (string) $r['slug'] ) ); ?>"><?php echo esc_html( (string) $r['title'] ); ?></a></h3>
				<?php if ( ! empty( $r['employer'] ) ) : ?><div class="ci-meta"><span class="cvc-emp-chip"><?php echo cvc_logo_html( isset( $r['employer']['logo'] ) ? (string) $r['employer']['logo'] : null, (string) ( $r['employer']['name'] ?? '' ), 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo esc_html( (string) $r['employer']['label'] ); ?></span></div><?php endif; ?>
				<div class="ci-meta"><?php foreach ( $meta as $m ) : ?><span><?php echo esc_html( $m ); ?></span><?php endforeach; ?></div>
			</div>
			<?php echo cvc_ci_status_pill( $st ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<div class="ci-tags">
			<?php if ( ! empty( $r['type_label'] ) ) : ?><span class="ci-pill is-blue"><?php echo esc_html( (string) $r['type_label'] ); ?></span><?php endif; ?>
			<?php if ( ! empty( $r['job_family_label'] ) ) : ?><span class="ci-pill is-blue"><?php echo esc_html( (string) $r['job_family_label'] ); ?></span><?php endif; ?>
			<span class="ci-pill <?php echo ! empty( $st['source_official'] ) ? '' : 'is-gray'; ?>"><?php echo ! empty( $st['source_official'] ) ? 'Nguồn chính thức' : 'Tin sưu tầm'; ?></span>
			<?php foreach ( (array) ( $r['goal_reasons'] ?? array() ) as $gr ) : ?><span class="ci-pill is-gold">✓ <?php echo esc_html( (string) $gr ); ?></span><?php endforeach; ?>
		</div>
		<?php if ( ! empty( $r['summary'] ) ) : ?><p class="ci-job-body"><?php echo esc_html( wp_trim_words( (string) $r['summary'], 40 ) ); ?></p><?php endif; ?>
		<div class="ci-job-foot">
			<span class="ci-deadline<?php echo empty( $st['deadline'] ) ? ' is-unknown' : ''; ?>">◷ <?php
			$posted = ! empty( $r['published_at'] ) ? cvc_ci_date( (string) $r['published_at'] ) : '';
			if ( '' !== $posted ) {
				echo '<span class="ci-posted">Đăng ' . esc_html( $posted ) . '</span> · ';
			}
			echo ! empty( $st['deadline'] ) ? 'Hạn nộp ' . esc_html( cvc_ci_date( (string) $st['deadline'] ) ) . ( ! empty( $st['deadline_verified'] ) ? '' : ' · cần đối chiếu' ) : 'Chưa công bố hạn nộp';
			?></span>
			<div class="ci-actions">
				<?php if ( $hub ) : // Trang chủ đề tuyển dụng (28/10/2026): không có khung ghép nối, mở thẳng trang tin. ?>
					<a class="ci-btn" href="<?php echo esc_url( cvc_recruitment_url( (string) $r['slug'] ) ); ?>">Xem chi tiết, đề &amp; tài liệu →</a>
				<?php else : ?>
					<button type="button" class="ci-btn" data-ci="related" data-id="<?php echo (int) $r['id']; ?>">Xem đề &amp; tài liệu ↗</button>
				<?php endif; ?>
				<?php if ( $logged_in ) : ?>
					<button type="button" class="ci-btn<?php echo ! empty( $r['saved'] ) ? ' is-teal' : ''; ?>" data-ci="save" data-type="recruitment" data-id="<?php echo (int) $r['id']; ?>" aria-pressed="<?php echo ! empty( $r['saved'] ) ? 'true' : 'false'; ?>"><?php echo ! empty( $r['saved'] ) ? '♥ Đã lưu · sẽ nhắc' : '♡ Lưu · nhắc hạn nộp'; ?></button>
					<?php if ( ! empty( $st['is_open'] ) && ! empty( $st['deadline_verified'] ) ) : ?>
						<button type="button" class="ci-btn<?php echo ! empty( $r['reminder'] ) ? ' is-teal' : ''; ?>" data-ci="reminder" data-id="<?php echo (int) $r['id']; ?>" aria-pressed="<?php echo ! empty( $r['reminder'] ) ? 'true' : 'false'; ?>"><?php echo ! empty( $r['reminder'] ) ? '◷ Đang nhắc hạn' : '◷ Nhắc hạn'; ?></button>
					<?php endif; ?>
				<?php else : ?>
					<a class="ci-btn" href="<?php echo esc_url( cvc_ci_login_url() ); ?>" rel="nofollow">♡ Đăng nhập để lưu</a>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( ! empty( $exams ) ) : ?>
			<div class="ci-linked">
				<?php $has_rp = (bool) array_filter( $exams, static fn( $e ) => 'personal' === ( $e['tier'] ?? '' ) ); ?>
				<?php $has_syl = (bool) array_filter( $exams, static fn( $e ) => 'syllabus' === ( $e['tier'] ?? '' ) ); ?>
				<b><?php echo $has_syl ? 'ĐỀ BÁM SÁT DANH MỤC ÔN TẬP' : ( $has_rp ? 'ĐỀ THI RIÊNG CHO TIN NÀY' : 'ĐỀ LUYỆN CHUNG' ); ?><?php if ( ! $has_rp && ! $has_syl ) : ?> <small>· chưa riêng cho tin này</small><?php endif; ?></b>
				<?php foreach ( $exams as $e ) : ?>
					<div class="ci-linked-row">
						<a href="<?php echo esc_url( cvc_exam_url( (string) $e['slug'] ) ); ?>"><?php echo esc_html( (string) $e['title'] ); ?></a>
						<span><?php echo cvc_ci_tier_pill( (string) $e['tier'], (string) ( $e['tier_label'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( trim( ( $e['total_questions'] ? $e['total_questions'] . ' câu' : '' ) . ( $e['duration_minutes'] ? ' · ' . $e['duration_minutes'] . ' phút' : '' ), ' ·' ) ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</article>
	<?php
}

/** Phân trang dạng link (SEO) - JS chặn và tải bằng AJAX. */
function cvc_ci_render_pager( array $pg, string $view, callable $url ): void {
	$cur  = (int) ( $pg['page'] ?? 1 );
	$last = (int) ( $pg['last_page'] ?? 1 );
	if ( $last <= 1 ) {
		return;
	}
	?>
	<nav class="ci-pager" aria-label="Phân trang">
		<?php if ( $cur > 1 ) : ?><a class="ci-btn" href="<?php echo esc_url( $url( $cur - 1 ) ); ?>" data-ci-page="<?php echo $cur - 1; ?>" data-view="<?php echo esc_attr( $view ); ?>">← Trước</a><?php endif; ?>
		<span>Trang <?php echo (int) $cur; ?> / <?php echo (int) $last; ?></span>
		<?php if ( $cur < $last ) : ?><a class="ci-btn" href="<?php echo esc_url( $url( $cur + 1 ) ); ?>" data-ci-page="<?php echo $cur + 1; ?>" data-view="<?php echo esc_attr( $view ); ?>">Sau →</a><?php endif; ?>
	</nav>
	<?php
}

function cvc_ci_render_jobs( array $res, array $f, bool $logged_in ): void {
	if ( ! $res['ok'] ) {
		if ( 401 === (int) ( $res['status'] ?? 0 ) ) {
			echo '<div class="ci-empty"><b>Đăng nhập để xem tin đã lưu</b><a class="ci-btn is-primary" href="' . esc_url( cvc_ci_login_url() ) . '" rel="nofollow">Đăng nhập</a></div>';
			return;
		}
		echo '<div class="ci-empty is-error"><b>Không tải được danh sách tin tuyển dụng</b>Hệ thống đang bận — vui lòng thử lại sau ít phút. <button type="button" class="ci-btn" data-ci="retry" data-view="jobs">Thử lại</button></div>';
		return;
	}
	$d     = (array) ( $res['data']['data'] ?? array() );
	$items = (array) ( $d['items'] ?? array() );
	$pg    = (array) ( $d['pagination'] ?? array() );
	echo '<div class="ci-results-meta" data-total="' . (int) ( $pg['total'] ?? 0 ) . '">' . esc_html( number_format_i18n( (int) ( $pg['total'] ?? 0 ) ) ) . ' tin' . ( '' !== $f['q'] ? ' khớp “' . esc_html( $f['q'] ) . '”' : '' ) . '</div>';
	if ( empty( $items ) ) {
		echo '<div class="ci-empty"><b>Chưa có cơ hội phù hợp bộ lọc</b>Thử bỏ bớt điều kiện lọc hoặc chọn “Tất cả (gồm đã hết hạn)”. <button type="button" class="ci-btn" data-ci="reset">↺ Xóa bộ lọc</button></div>';
		return;
	}
	echo '<div class="ci-job-list">';
	foreach ( array_values( $items ) as $ci_i => $r ) {
		cvc_ci_render_job_card( (array) $r, $logged_in );
		if ( 2 === $ci_i && function_exists( 'cvc_pr_card' ) ) {
			echo cvc_pr_card( 'inline' ); // phpcs:ignore WordPress.Security.EscapeOutput -- 23/12/2026 R1: điện thoại thấy thẻ sau tin thứ 3
		}
	}
	echo '</div>';
	cvc_ci_render_pager( $pg, 'jobs', static fn ( int $p ) => cvc_ci_url( cvc_ci_url_args( $f ), $p ) );
}

function cvc_ci_render_exam_card( array $e, int $no, bool $logged_in ): void {
	$att = $e['attempt'] ?? null;
	?>
	<article class="ci-exam" data-id="<?php echo (int) $e['id']; ?>">
		<div class="ci-exam-num"><?php echo esc_html( str_pad( (string) $no, 2, '0', STR_PAD_LEFT ) ); ?></div>
		<div class="ci-exam-main">
			<h4 class="ci-exam-title"><a href="<?php echo esc_url( cvc_exam_url( (string) $e['slug'] ) ); ?>"><?php echo esc_html( (string) $e['title'] ); ?></a></h4>
			<div class="ci-tags">
				<span class="ci-pill"><?php echo esc_html( (string) ( $e['type_label'] ?? 'Đề thi' ) ); ?></span>
				<?php if ( ! empty( $e['job_family_label'] ) ) : ?><span class="ci-pill is-blue"><?php echo esc_html( (string) $e['job_family_label'] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $e['tier'] ) ) : ?><?php echo cvc_ci_tier_pill( (string) $e['tier'], (string) ( $e['tier_label'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?>
				<?php if ( ! empty( $e['stage'] ) ) : ?><span class="ci-pill is-gray"><?php echo esc_html( (string) $e['stage'] ); ?></span><?php endif; ?>
			</div>
			<div class="ci-meta">
				<?php if ( ! empty( $e['code'] ) ) : ?><span>Mã: <?php echo esc_html( (string) $e['code'] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $e['total_questions'] ) ) : ?><span><?php echo (int) $e['total_questions']; ?> câu</span><?php endif; ?>
				<?php if ( ! empty( $e['duration_minutes'] ) ) : ?><span><?php echo (int) $e['duration_minutes']; ?> phút</span><?php endif; ?>
				<?php if ( is_array( $att ) ) : ?><span>Đã làm <?php echo (int) $att['attempts']; ?> lần · tốt nhất <?php echo null !== $att['best'] ? (int) $att['best'] . '%' : '--'; ?></span><?php endif; ?>
				<?php if ( ! empty( $e['related_open_recruitments'] ) ) : ?><span><?php echo (int) $e['related_open_recruitments']; ?> tin đang mở cùng nhóm</span><?php endif; ?>
			</div>
			<?php if ( ! empty( $e['reasons'] ) ) : ?><p class="ci-exam-desc">Vì sao đề xuất: <?php echo esc_html( implode( ' · ', (array) $e['reasons'] ) ); ?></p><?php endif; ?>
		</div>
		<div class="ci-exam-actions">
			<a class="ci-btn is-primary" href="<?php echo esc_url( cvc_exam_url( (string) $e['slug'] ) ); ?>"><?php echo $logged_in ? 'Làm bài' : 'Xem đề'; ?></a>
			<?php if ( $logged_in ) : ?>
				<button type="button" class="ci-btn<?php echo ! empty( $e['saved'] ) ? ' is-teal' : ''; ?>" data-ci="save" data-type="exam" data-id="<?php echo (int) $e['id']; ?>" aria-pressed="<?php echo ! empty( $e['saved'] ) ? 'true' : 'false'; ?>"><?php echo ! empty( $e['saved'] ) ? '♥ Đã lưu' : '♡ Lưu đề'; ?></button>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

function cvc_ci_render_exams( array $res, array $f, bool $logged_in ): void {
	if ( ! $res['ok'] ) {
		echo 401 === (int) ( $res['status'] ?? 0 )
			? '<div class="ci-empty"><b>Đăng nhập để lọc đề đã làm</b><a class="ci-btn is-primary" href="' . esc_url( cvc_ci_login_url() ) . '" rel="nofollow">Đăng nhập</a></div>'
			: '<div class="ci-empty is-error"><b>Không tải được danh sách đề thi</b><button type="button" class="ci-btn" data-ci="retry" data-view="exams">Thử lại</button></div>';
		return;
	}
	$d     = (array) ( $res['data']['data'] ?? array() );
	$items = (array) ( $d['items'] ?? array() );
	$pg    = (array) ( $d['pagination'] ?? array() );
	$for   = $d['for_recruitment'] ?? null;
	if ( is_array( $for ) ) {
		echo '<div class="ci-for">Đề được ghép nối với tin: <b>' . esc_html( (string) $for['title'] ) . '</b> <button type="button" class="ci-link" data-ci="clear-job">× Bỏ chọn tin</button></div>';
	}
	echo '<div class="ci-results-meta">' . esc_html( number_format_i18n( (int) ( $pg['total'] ?? count( $items ) ) ) ) . ' đề</div>';
	if ( empty( $items ) ) {
		echo '<div class="ci-empty"><b>Chưa có đề phù hợp</b>Thử chọn nhóm vị trí khác hoặc bỏ từ khóa.</div>';
		return;
	}
	echo '<div class="ci-exam-list">';
	$start = ( (int) ( $pg['page'] ?? 1 ) - 1 ) * (int) ( $pg['per_page'] ?? 10 );
	foreach ( $items as $i => $e ) {
		cvc_ci_render_exam_card( (array) $e, $start + $i + 1, $logged_in );
	}
	echo '</div>';
	cvc_ci_render_pager( $pg, 'exams', static fn ( int $p ) => add_query_arg( 'tab', 'exams', cvc_ci_url( cvc_ci_url_args( $f ), $p ) ) );
}

function cvc_ci_render_resource( array $d ): void {
	$effect_cls = array(
		'in_force' => '',
		'expired'  => ' is-red',
		'replaced' => ' is-red',
	)[ (string) ( $d['effect'] ?? '' ) ] ?? ' is-gray';
	?>
	<article class="ci-res">
		<div class="ci-res-icon" aria-hidden="true">§</div>
		<div class="ci-res-main">
			<a class="ci-res-title" href="<?php echo esc_url( home_url( (string) $d['url'] ) ); ?>"><?php echo esc_html( (string) $d['title'] ); ?></a>
			<small><?php echo esc_html( implode( ' · ', array_filter( array( (string) ( $d['kind_label'] ?? '' ), ! empty( $d['number'] ) ? 'Số hiệu ' . $d['number'] : null, ! empty( $d['issued_date'] ) ? 'Ban hành ' . cvc_ci_date( (string) $d['issued_date'] ) : null, ! empty( $d['effective_date'] ) ? 'Hiệu lực ' . cvc_ci_date( (string) $d['effective_date'] ) : null ) ) ) ); ?></small>
			<?php if ( ! empty( $d['reasons'] ) ) : ?><p>Vì sao đề xuất: <?php echo esc_html( implode( ' · ', (array) $d['reasons'] ) ); ?></p><?php endif; ?>
			<?php if ( ! empty( $d['practice_exam']['slug'] ) ) : ?><p><a class="ci-link" href="<?php echo esc_url( cvc_exam_url( (string) $d['practice_exam']['slug'] ) ); ?>">Luyện tập theo văn bản này (<?php echo (int) $d['practice_exam']['total_questions']; ?> câu) →</a></p><?php endif; ?>
		</div>
		<div class="ci-res-pills">
			<?php if ( ! empty( $d['tier'] ) ) : ?><?php echo cvc_ci_tier_pill( (string) $d['tier'], (string) ( $d['tier_label'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php endif; ?>
			<span class="ci-pill<?php echo esc_attr( $effect_cls ); ?>"><?php echo esc_html( (string) ( $d['effect_label'] ?? '' ) ); ?></span>
		</div>
	</article>
	<?php
}

function cvc_ci_render_resources( array $res, array $f ): void {
	if ( ! $res['ok'] ) {
		echo '<div class="ci-empty is-error"><b>Không tải được văn bản / tài liệu</b><button type="button" class="ci-btn" data-ci="retry" data-view="resources">Thử lại</button></div>';
		return;
	}
	$d     = (array) ( $res['data']['data'] ?? array() );
	$items = (array) ( $d['items'] ?? array() );
	$pg    = (array) ( $d['pagination'] ?? array() );
	$for   = $d['for_recruitment'] ?? null;
	if ( is_array( $for ) ) {
		echo '<div class="ci-for">Văn bản liên quan tin: <b>' . esc_html( (string) $for['title'] ) . '</b> <button type="button" class="ci-link" data-ci="clear-job">× Bỏ chọn tin</button></div>';
	}
	echo '<div class="ci-results-meta">' . esc_html( number_format_i18n( (int) ( $pg['total'] ?? count( $items ) ) ) ) . ' văn bản</div>';
	if ( empty( $items ) ) {
		echo '<div class="ci-empty"><b>Chưa có văn bản phù hợp</b>Thử bỏ từ khóa hoặc chọn nhóm vị trí khác.</div>';
		return;
	}
	echo '<div class="ci-res-list">';
	foreach ( $items as $d1 ) {
		cvc_ci_render_resource( (array) $d1 );
	}
	echo '</div>';
	cvc_ci_render_pager( $pg, 'resources', static fn ( int $p ) => add_query_arg( 'tab', 'resources', cvc_ci_url( cvc_ci_url_args( $f ), $p ) ) );
}

/** Khối "Đề thi & tài liệu liên quan" của 1 tin - dùng trên trang /tuyen-dung/ (chọn tin) và trang chi tiết tin. */
function cvc_ci_render_related( array $res, bool $logged_in, bool $compact = false ): void {
	if ( ! $res['ok'] ) {
		echo '<div class="ci-empty is-error"><b>Không tải được đề thi và tài liệu liên quan</b>Vui lòng thử lại sau.</div>';
		return;
	}
	$d     = (array) ( $res['data']['data'] ?? array() );
	$rec   = (array) ( $d['recruitment'] ?? array() );
	$exams = (array) ( $d['exams'] ?? array() );
	$docs  = (array) ( $d['resources'] ?? array() );
	$tiers = array();
	foreach ( array_merge( $exams, $docs ) as $x ) {
		$tiers[ (string) ( $x['tier'] ?? '' ) ] = true;
	}
	?>
	<div class="ci-related" data-id="<?php echo (int) ( $rec['id'] ?? 0 ); ?>">
		<?php if ( ! $compact ) : ?>
			<div class="ci-for">Đang xem cơ hội: <b><a href="<?php echo esc_url( cvc_recruitment_url( (string) ( $rec['slug'] ?? '' ) ) ); ?>"><?php echo esc_html( (string) ( $rec['title'] ?? '' ) ); ?></a></b> <?php echo cvc_ci_status_pill( (array) ( $rec['status'] ?? array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php endif; ?>
		<div class="ci-legend">
			<span><?php echo cvc_ci_tier_pill( 'official' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> có căn cứ trong văn bản chính thức (danh mục ôn tập của Hội đồng, văn bản thông báo trích dẫn)</span>
			<span><?php echo cvc_ci_tier_pill( 'curated' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> quản trị viên đã gắn</span>
			<span><?php echo cvc_ci_tier_pill( 'suggested' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> gợi ý theo nhóm vị trí — chưa xác nhận là nội dung thi chính thức</span>
		</div>
		<?php $ci_essay = ! empty( $d['essay'] ); // 25/12/2026: kỳ thi viết / vấn đáp / thực hành - API không gợi ý đề trắc nghiệm. ?>
		<h4 class="ci-subh">Đề thi liên quan<?php echo $ci_essay && empty( $exams ) ? '' : ' (' . count( $exams ) . ')'; ?></h4>
		<?php if ( empty( $exams ) && $ci_essay ) : ?>
			<div class="ci-empty">Kỳ này không thi trắc nghiệm nên không gợi ý đề trắc nghiệm. Đề thi thử tự luận có dàn ý, biểu điểm nằm ở mục ôn tập của tin<?php echo $compact ? ' (phía trên)' : ''; ?>.</div>
		<?php elseif ( empty( $exams ) ) : ?>
			<div class="ci-empty">Chưa có đề phù hợp cho cơ hội này.</div>
		<?php else : ?>
			<div class="ci-exam-list">
				<?php foreach ( $exams as $i => $e ) : ?><?php cvc_ci_render_exam_card( (array) $e, $i + 1, $logged_in ); ?><?php endforeach; ?>
			</div>
		<?php endif; ?>
		<h4 class="ci-subh">Văn bản cần học (<?php echo count( $docs ); ?>)</h4>
		<?php if ( empty( $docs ) ) : ?>
			<div class="ci-empty">Chưa có văn bản gắn với cơ hội này.</div>
		<?php else : ?>
			<div class="ci-res-list"><?php foreach ( $docs as $doc ) : ?><?php cvc_ci_render_resource( (array) $doc ); ?><?php endforeach; ?></div>
		<?php endif; ?>
		<?php if ( empty( $tiers['official'] ) ) : ?>
			<p class="ci-note">Chưa thu thập được danh mục tài liệu ôn tập / môn thi chính thức của đợt này. Các đề và văn bản trên là <b>tham khảo theo nhóm vị trí</b> — hãy đối chiếu thông báo gốc của cơ quan tuyển dụng.</p>
		<?php endif; ?>
	</div>
	<?php
}

/** Cột phải: tổng quan cá nhân. */
function cvc_ci_render_personal( ?array $me, bool $logged_in ): void {
	if ( ! $logged_in ) {
		?>
		<section class="ci-panel" id="ci-personal">
			<div class="ci-panel-head"><h2>Tổng quan cá nhân</h2></div>
			<div class="ci-panel-body">
				<p class="ci-small">Đăng nhập để lưu cơ hội, đặt mục tiêu dự tuyển, nhận nhắc hạn nộp hồ sơ và tạo lộ trình ôn tập theo kết quả làm bài của bạn.</p>
				<a class="ci-btn is-primary ci-wide" href="<?php echo esc_url( cvc_ci_login_url() ); ?>" rel="nofollow">Đăng nhập</a>
				<a class="ci-btn ci-wide" style="margin-top:6px" href="<?php echo esc_url( cvc_register_url() ); ?>" rel="nofollow">Tạo tài khoản miễn phí</a>
			</div>
		</section>
		<?php
		return;
	}
	if ( null === $me ) {
		echo '<section class="ci-panel" id="ci-personal"><div class="ci-panel-head"><h2>Tổng quan cá nhân</h2></div><div class="ci-panel-body"><div class="ci-empty is-error">Chưa tải được dữ liệu cá nhân. <button type="button" class="ci-btn" data-ci="retry" data-view="personal">Thử lại</button></div></div></section>';
		return;
	}
	$saved  = (array) ( $me['saved_recruitments'] ?? array() );
	$sexams = (array) ( $me['saved_exams'] ?? array() );
	$weak   = (array) ( $me['weak_topics'] ?? array() );
	$up     = (array) ( $me['upcoming_deadlines'] ?? array() );
	$path   = $me['path'] ?? null;
	$open   = count( array_filter( $saved, static fn ( $r ) => ! empty( $r['status']['is_open'] ) ) );
	?>
	<section class="ci-panel" id="ci-personal">
		<div class="ci-panel-head"><h2>Tổng quan cá nhân</h2><?php if ( ! empty( $me['new_matches'] ) ) : ?><a class="ci-pill is-gold" href="<?php echo esc_url( cvc_account_url( 'recruitment-matches' ) ); ?>"><?php echo (int) $me['new_matches']; ?> tin mới khớp mục tiêu</a><?php endif; ?></div>
		<div class="ci-panel-body">
			<div class="ci-progress"><div class="ci-progress-label"><span>Cơ hội đã lưu</span><b><?php echo count( $saved ); ?><?php echo $open !== count( $saved ) ? ' (' . (int) $open . ' còn hạn)' : ''; ?></b></div></div>
			<div class="ci-progress"><div class="ci-progress-label"><span>Đề thi đã lưu</span><b><?php echo count( $sexams ); ?></b></div></div>
			<div class="ci-progress"><div class="ci-progress-label"><span>Chủ đề cần củng cố</span><b><?php echo count( $weak ); ?></b></div></div>
			<?php if ( is_array( $path ) ) : ?>
				<div class="ci-progress"><div class="ci-progress-label"><span>Lộ trình đang thực hiện</span><b><?php echo (int) $path['progress_percent']; ?>%</b></div><div class="ci-bar"><span style="width:<?php echo (int) $path['progress_percent']; ?>%"></span></div></div>
			<?php endif; ?>
			<?php if ( ! empty( $up ) ) : ?>
				<div class="ci-mini-list">
					<b>Hạn nộp sắp tới</b>
					<?php foreach ( array_slice( $up, 0, 4 ) as $r ) : ?>
						<a href="<?php echo esc_url( cvc_recruitment_url( (string) $r['slug'] ) ); ?>"><span><?php echo esc_html( wp_trim_words( (string) $r['title'], 12 ) ); ?></span><em><?php echo esc_html( cvc_ci_date( (string) $r['status']['deadline'] ) ); ?><?php echo ! empty( $r['reminder'] ) ? ' · ◷' : ''; ?></em></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $weak ) ) : ?>
				<div class="ci-mini-list">
					<b>Chủ đề yếu (tỷ lệ đúng)</b>
					<?php foreach ( array_slice( $weak, 0, 3 ) as $w ) : ?>
						<?php $href = ! empty( $w['slug'] ) ? cvc_topic_url( (string) $w['slug'] ) : ''; ?>
						<a href="<?php echo esc_url( $href ?: '#ci-tab-path' ); ?>"><span><?php echo esc_html( wp_trim_words( (string) $w['name'], 12 ) ); ?></span><em><?php echo (int) $w['accuracy']; ?>%</em></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="ci-insight"><b>Gợi ý tiếp theo</b><p><?php echo esc_html( (string) ( $me['next_action'] ?? '' ) ); ?></p></div>
		</div>
	</section>
	<?php
}

/** Panel mục tiêu dự tuyển (trong bộ lọc nâng cao). */
function cvc_ci_render_goal_form( ?array $me, bool $logged_in, array $provinces ): void {
	$g = is_array( $me['goal'] ?? null ) ? $me['goal'] : array();
	?>
	<section class="ci-panel">
		<div class="ci-panel-head"><h2>Mục tiêu dự tuyển</h2><?php echo ! empty( $g ) ? '<span class="ci-pill">Đã lưu</span>' : '<span class="ci-pill is-gray">Chưa đặt</span>'; ?></div>
		<div class="ci-panel-body">
			<?php if ( ! $logged_in ) : ?>
				<p class="ci-small">Đặt mục tiêu (nhóm vị trí, địa phương) để hệ thống ưu tiên tin, đề và tài liệu phù hợp, và báo khi có tin mới khớp mục tiêu.</p>
				<a class="ci-btn is-primary ci-wide" href="<?php echo esc_url( cvc_ci_login_url() ); ?>" rel="nofollow">Đăng nhập để đặt mục tiêu</a>
			<?php else : ?>
				<form id="ci-goal-form" class="ci-goal">
					<label class="ci-label" for="ci-goal-family">Tôi đang hướng tới</label>
					<select id="ci-goal-family" name="job_family" class="ci-field">
						<option value="">Chưa chọn nhóm vị trí</option>
						<?php foreach ( cvc_ci_families() as $k => $lbl ) : ?><option value="<?php echo esc_attr( $k ); ?>"<?php selected( (string) ( $g['job_family'] ?? '' ), $k ); ?>><?php echo esc_html( $lbl ); ?></option><?php endforeach; ?>
					</select>
					<label class="ci-label" for="ci-goal-type">Loại tuyển dụng</label>
					<select id="ci-goal-type" name="employment_type" class="ci-field">
						<option value="">Chưa chọn</option>
						<?php foreach ( array( 'civil' => 'Công chức', 'public' => 'Viên chức', 'contract' => 'Hợp đồng lao động', 'armed' => 'Công an, quân đội', 'other' => 'Doanh nghiệp / khác' ) as $k => $lbl ) : ?><option value="<?php echo esc_attr( $k ); ?>"<?php selected( (string) ( $g['employment_type'] ?? '' ), $k ); ?>><?php echo esc_html( $lbl ); ?></option><?php endforeach; ?>
					</select>
					<label class="ci-label" for="ci-goal-province">Địa phương</label>
					<select id="ci-goal-province" name="province_id" class="ci-field">
						<option value="">Mọi địa phương</option>
						<?php foreach ( $provinces as $p ) : ?><option value="<?php echo (int) $p['id']; ?>"<?php selected( (int) ( $g['province_id'] ?? 0 ), (int) $p['id'] ); ?>><?php echo esc_html( (string) $p['name'] ); ?></option><?php endforeach; ?>
					</select>
					<label class="ci-label" for="ci-goal-date">Ngày dự kiến thi (nếu biết)</label>
					<input id="ci-goal-date" name="target_date" type="date" class="ci-field" value="<?php echo esc_attr( (string) ( $g['target_date'] ?? '' ) ); ?>" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
					<?php if ( ! empty( $g['recruitment'] ) ) : ?><p class="ci-small">Tin mục tiêu: <a href="<?php echo esc_url( cvc_recruitment_url( (string) $g['recruitment']['slug'] ) ); ?>"><?php echo esc_html( (string) $g['recruitment']['title'] ); ?></a> <button type="button" class="ci-link" data-ci="goal-clear-rec">× bỏ</button></p><input type="hidden" name="recruitment_id" value="<?php echo (int) $g['recruitment']['id']; ?>"><?php endif; ?>
					<button type="submit" class="ci-btn is-teal ci-wide" style="margin-top:10px">Lưu mục tiêu</button>
				</form>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/** Tab "Lộ trình cá nhân". */
function cvc_ci_render_path( ?array $me, bool $logged_in ): void {
	$labels = array( 'topic' => 'Ôn chủ đề', 'practice' => 'Bài luyện', 'legal_document' => 'Văn bản', 'exam' => 'Đề thi', 'task' => 'Nhiệm vụ', 'knowledge_item' => 'Kiến thức' );
	if ( ! $logged_in ) {
		echo '<div class="ci-empty"><b>Lộ trình cá nhân cần đăng nhập</b>Hệ thống dựng lộ trình từ mục tiêu, tin đã lưu và kết quả các lần làm bài của chính bạn. <a class="ci-btn is-primary" href="' . esc_url( cvc_ci_login_url() ) . '" rel="nofollow">Đăng nhập</a></div>';
		return;
	}
	if ( null === $me ) {
		echo '<div class="ci-empty is-error"><b>Chưa tải được lộ trình</b><button type="button" class="ci-btn" data-ci="retry" data-view="path">Thử lại</button></div>';
		return;
	}
	$path  = $me['path'] ?? null;
	$avail = (array) ( $me['practice_available'] ?? array() );
	?>
	<div class="ci-path">
		<div class="ci-path-head">
			<div>
				<b><?php echo is_array( $path ) ? esc_html( (string) $path['title'] ) : 'Chưa có lộ trình'; ?></b>
				<small><?php echo is_array( $path ) ? esc_html( 'Từ ' . cvc_ci_date( (string) $path['start_date'] ) . ' đến ' . cvc_ci_date( (string) $path['target_date'] ) . ' · hoàn thành ' . (int) $path['progress_percent'] . '%' ) : 'Lộ trình được dựng từ mục tiêu, tin đã lưu, chủ đề yếu và câu sai lặp lại.'; ?></small>
			</div>
			<button type="button" class="ci-btn is-primary" data-ci="path-generate"><?php echo is_array( $path ) ? '↻ Tạo lại theo dữ liệu mới' : '✦ Tạo lộ trình của tôi'; ?></button>
		</div>
		<?php if ( is_array( $path ) ) : ?>
			<div class="ci-bar is-big"><span style="width:<?php echo (int) $path['progress_percent']; ?>%"></span></div>
			<ol class="ci-steps">
				<?php foreach ( (array) $path['items'] as $it ) : ?>
					<?php
					$done = 'completed' === $it['status'];
					$link = (array) ( $it['link'] ?? array() );
					$href = '';
					if ( 'exam' === ( $link['kind'] ?? '' ) ) {
						$href = cvc_exam_url( (string) $link['slug'] );
					} elseif ( 'legal_document' === ( $link['kind'] ?? '' ) ) {
						$href = cvc_legal_document_url( (string) $link['slug'] );
					} elseif ( 'topic' === ( $link['kind'] ?? '' ) ) {
						$href = cvc_topic_url( (string) $link['slug'] );
					} elseif ( 'recruitment' === ( $link['kind'] ?? '' ) ) {
						$href = cvc_recruitment_url( (string) $link['slug'] );
					}
					$overdue = ! $done && ! empty( $it['due_date'] ) && strtotime( (string) $it['due_date'] . ' 23:59:59' ) < time();
					?>
					<li class="ci-step<?php echo $done ? ' is-done' : ''; ?><?php echo 'skipped' === $it['status'] ? ' is-skip' : ''; ?>">
						<label class="ci-step-check"><input type="checkbox" data-ci="item" data-id="<?php echo (int) $it['id']; ?>"<?php checked( $done ); ?> aria-label="Đánh dấu hoàn thành"></label>
						<div class="ci-step-main">
							<div class="ci-tags"><span class="ci-pill is-blue">Ưu tiên <?php echo (int) $it['priority']; ?></span><span class="ci-pill is-gray"><?php echo esc_html( $labels[ (string) $it['type'] ] ?? 'Bước học' ); ?></span><?php if ( ! empty( $it['due_date'] ) ) : ?><span class="ci-pill<?php echo $overdue ? ' is-red' : ' is-gold'; ?>">Hạn gợi ý <?php echo esc_html( cvc_ci_date( (string) $it['due_date'] ) ); ?></span><?php endif; ?></div>
							<b><?php echo '' !== $href ? '<a href="' . esc_url( $href ) . '">' . esc_html( (string) $it['title'] ) . '</a>' : esc_html( (string) $it['title'] ); ?></b>
							<?php if ( ! empty( $it['reason'] ) ) : ?><small>Vì sao: <?php echo esc_html( (string) $it['reason'] ); ?></small><?php endif; ?>
						</div>
						<?php if ( 'practice' === $it['type'] && ! $done ) : ?>
							<button type="button" class="ci-btn is-primary" data-ci="practice" data-kind="<?php echo esc_attr( (string) ( $link['practice_kind'] ?? '' ) ); ?>">Làm bài</button>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
		<div class="ci-practice-row">
			<b>Đề luyện thích ứng từ lịch sử làm bài</b>
			<div class="ci-actions">
				<?php foreach ( array( 'wrong' => 'Ôn câu từng sai', 'weak' => 'Củng cố chủ đề yếu', 'recheck' => 'Kiểm tra lại' ) as $k => $lbl ) : ?>
					<?php $n = (int) ( $avail[ $k ] ?? 0 ); ?>
					<button type="button" class="ci-btn" data-ci="practice" data-kind="<?php echo esc_attr( $k ); ?>"<?php disabled( $n < 5 ); ?> title="<?php echo esc_attr( $n < 5 ? 'Chưa đủ dữ liệu làm bài' : $n . ' câu' ); ?>"><?php echo esc_html( $lbl ); ?> (<?php echo (int) $n; ?>)</button>
				<?php endforeach; ?>
			</div>
			<p class="ci-note">Câu hỏi lấy từ ngân hàng đã duyệt, chấm điểm như đề thường và lưu vào lịch sử thi; tiến độ lộ trình tự cập nhật khi bạn làm xong đề/bài luyện trong lộ trình.</p>
		</div>
	</div>
	<?php
}

/** Panel nhắc việc (tùy chọn thông báo). */
function cvc_ci_render_reminders( ?array $me, bool $logged_in ): void {
	$p = (array) ( $me['preferences'] ?? array() );
	?>
	<section class="ci-panel" id="ci-reminders">
		<div class="ci-panel-head"><h2>Nhắc việc &amp; hạn nộp</h2></div>
		<div class="ci-panel-body">
			<?php if ( ! $logged_in ) : ?>
				<p class="ci-small">Bật “Nhắc hạn” trên từng tin để được nhắc trước 7, 3 và 1 ngày. Chỉ nhắc với tin có hạn nộp từ nguồn chính thức.</p>
			<?php else : ?>
				<form id="ci-prefs" class="ci-checks">
					<label class="ci-check"><input type="checkbox" name="exam_reminders"<?php checked( ! empty( $p['exam_reminders'] ) ); ?>> Nhắc hạn nộp hồ sơ (tin đã bật nhắc)</label>
					<label class="ci-check"><input type="checkbox" name="learning_reminders"<?php checked( ! empty( $p['learning_reminders'] ) ); ?>> Nhắc bước ôn tập đến hạn</label>
					<label class="ci-check"><input type="checkbox" name="recruitment_alerts"<?php checked( ! empty( $p['recruitment_alerts'] ) ); ?>> Báo tin mới khớp mục tiêu</label>
					<label class="ci-label" for="ci-pref-channel" style="margin-top:6px">Kênh nhận</label>
					<select id="ci-pref-channel" name="channel" class="ci-field"><option value="email"<?php selected( (string) ( $p['channel'] ?? 'email' ), 'email' ); ?>>Thông báo trong tài khoản + email</option><option value="in_app"<?php selected( (string) ( $p['channel'] ?? '' ), 'in_app' ); ?>>Chỉ trong tài khoản</option></select>
				</form>
				<p class="ci-note">Nhắc hạn chỉ áp dụng cho tin có hạn nộp lấy từ nguồn chính thức; hạn thay đổi thì mốc nhắc tự cập nhật. Không gửi trùng.</p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/** Trang đề thi (khách): "Cơ hội tuyển dụng có liên quan". */
function cvc_ci_render_exam_jobs( int $exam_id ): void {
	$res = cvc_ci_api( '/api/career/exams/' . $exam_id . '/recruitments', array(), cvc_auth_token(), 8, 600 );
	if ( ! $res['ok'] ) {
		return;
	}
	$items = (array) ( $res['data']['data']['items'] ?? array() );
	?>
	<div class="ci ci-inline">
		<section class="ci-panel">
			<div class="ci-panel-head"><h2>Cơ hội tuyển dụng có liên quan</h2><a class="ci-link" href="<?php echo esc_url( cvc_ci_url() ); ?>">Tất cả tin →</a></div>
			<div class="ci-panel-body">
				<?php if ( empty( $items ) ) : ?>
					<p class="ci-small">Chưa có tin đang mở cùng nhóm vị trí với đề này.</p>
				<?php else : ?>
					<div class="ci-mini-list">
						<?php foreach ( $items as $r ) : ?>
							<a href="<?php echo esc_url( cvc_recruitment_url( (string) $r['slug'] ) ); ?>"><span><?php echo esc_html( wp_trim_words( (string) $r['title'], 16 ) ); ?><br><small><?php echo esc_html( implode( ' · ', array_filter( array( $r['province']['name'] ?? null, ! empty( $r['status']['deadline'] ) ? 'hạn ' . cvc_ci_date( (string) $r['status']['deadline'] ) : null ) ) ) ); ?></small></span><em><?php echo cvc_ci_tier_pill( (string) $r['tier'], (string) ( $r['tier_label'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></em></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<p class="ci-note"><?php echo esc_html( (string) ( $res['data']['data']['note'] ?? '' ) ); ?></p>
			</div>
		</section>
	</div>
	<?php
}

/* ------------------------------------------------------------------
 * Tài nguyên
 * ------------------------------------------------------------------ */
add_action( 'wp_enqueue_scripts', 'cvc_ci_assets', 60 );

function cvc_ci_assets(): void {
	$page = (string) get_query_var( 'cvc_page' );
	if ( ! in_array( $page, array( 'recruitments', 'recruitment-detail', 'recruitment-position', 'exam-detail' ), true ) ) {
		return;
	}
	wp_enqueue_style( 'cvc-career', get_theme_file_uri( '/assets/css/career.css' ), array(), (string) filemtime( get_theme_file_path( '/assets/css/career.css' ) ) );
	if ( 'recruitments' === $page && '' !== (string) get_query_var( 'cvc_rec_preset' ) ) {
		wp_enqueue_style( 'cvc-rec-hub', get_theme_file_uri( '/assets/css/rec-hub.css' ), array( 'cvc-career' ), (string) filemtime( get_theme_file_path( '/assets/css/rec-hub.css' ) ) );
		if ( '' !== (string) get_query_var( 'cvc_rec_tinh' ) && cvc_rec_geo_v2_active() ) { // 03/11/2026: trang tỉnh v2
			wp_enqueue_style( 'cvc-rec-geo', get_theme_file_uri( '/assets/css/rec-geo.css' ), array( 'cvc-rec-hub' ), (string) filemtime( get_theme_file_path( '/assets/css/rec-geo.css' ) ) );
		}
	}
	if ( 'exam-detail' === $page ) {
		return;
	}
	wp_enqueue_script( 'cvc-career', get_theme_file_uri( '/assets/js/career.js' ), array(), (string) filemtime( get_theme_file_path( '/assets/js/career.js' ) ), true );
	wp_add_inline_script(
		'cvc-career',
		'window.CVC_CI=' . wp_json_encode(
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'cvc_ci' ),
				'loggedIn' => null !== cvc_auth_token(),
				'login'    => cvc_login_url( home_url( '/tuyen-dung/' ) ),
				'base'     => home_url( '/tuyen-dung/' ),
			)
		) . ';',
		'before'
	);
}

/* ------------------------------------------------------------------
 * AJAX: đọc (render HTML) - công khai
 * ------------------------------------------------------------------ */
add_action( 'wp_ajax_cvc_ci_view', 'cvc_ci_ajax_view' );
add_action( 'wp_ajax_nopriv_cvc_ci_view', 'cvc_ci_ajax_view' );

function cvc_ci_ajax_view(): void {
	$view      = sanitize_key( wp_unslash( $_REQUEST['view'] ?? '' ) );
	$f         = cvc_ci_filters_from_request( $_REQUEST );
	$page      = max( 1, min( 200, absint( $_REQUEST['page'] ?? 1 ) ) );
	$token     = cvc_auth_token();
	$logged_in = null !== $token;
	ob_start();
	$meta = array();
	switch ( $view ) {
		case 'jobs':
			$res = cvc_ci_api( '/api/career/recruitments', cvc_ci_jobs_query( $f, $page ), $token, 15, 120 );
			cvc_ci_render_jobs( $res, $f, $logged_in );
			$meta['url'] = cvc_ci_url( cvc_ci_url_args( $f ), $page );
			break;
		case 'exams':
			$res = cvc_ci_api( '/api/career/exams', cvc_ci_exams_query( $f, $page ), $token, 15, 120 );
			cvc_ci_render_exams( $res, $f, $logged_in );
			break;
		case 'resources':
			$res = cvc_ci_api( '/api/career/resources', cvc_ci_resources_query( $f, $page ), $token, 15, 300 );
			cvc_ci_render_resources( $res, $f );
			break;
		case 'related':
			$id  = absint( $_REQUEST['id'] ?? 0 );
			$res = cvc_ci_api( '/api/career/recruitments/' . $id . '/related', array(), $token, 15, 300 );
			cvc_ci_render_related( $res, $logged_in );
			break;
		case 'path':
		case 'personal':
		case 'reminders':
			$me = null;
			if ( $logged_in ) {
				$r  = cvc_ci_api( '/api/me/career', array(), $token, 15 );
				$me = $r['ok'] ? (array) ( $r['data']['data'] ?? array() ) : null;
			}
			if ( 'path' === $view ) {
				cvc_ci_render_path( $me, $logged_in );
			} elseif ( 'personal' === $view ) {
				cvc_ci_render_personal( $me, $logged_in );
			} else {
				cvc_ci_render_reminders( $me, $logged_in );
			}
			break;
		default:
			ob_end_clean();
			wp_send_json_error( array( 'message' => 'Không hợp lệ.' ), 400 );
	}
	$html = (string) ob_get_clean();
	nocache_headers();
	wp_send_json_success( array( 'html' => $html ) + $meta );
}

/* ------------------------------------------------------------------
 * AJAX: ghi - cần đăng nhập + nonce
 * ------------------------------------------------------------------ */
add_action( 'wp_ajax_cvc_ci_act', 'cvc_ci_ajax_act' );
add_action( 'wp_ajax_nopriv_cvc_ci_act', 'cvc_ci_ajax_act' );

function cvc_ci_ajax_act(): void {
	check_ajax_referer( 'cvc_ci', 'nonce' );
	$token = cvc_auth_token();
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để thực hiện thao tác này.', 'login' => true ), 401 );
	}
	$act    = sanitize_key( wp_unslash( $_POST['act'] ?? '' ) );
	$client = new CVC_Api_Client( null, 30 );
	$b      = static fn ( string $k ) => isset( $_POST[ $k ] ) && in_array( (string) $_POST[ $k ], array( '1', 'true', 'on' ), true );
	switch ( $act ) {
		case 'goal':
			// Chi gui truong co trong form (trang tin chi gui recruitment_id -> giu nguyen cac truong khac).
			$body = array();
			foreach ( array( 'job_family', 'employment_type' ) as $k ) {
				if ( isset( $_POST[ $k ] ) ) {
					$body[ $k ] = sanitize_key( wp_unslash( $_POST[ $k ] ) ) ?: null;
				}
			}
			foreach ( array( 'province_id', 'recruitment_id' ) as $k ) {
				if ( isset( $_POST[ $k ] ) ) {
					$body[ $k ] = absint( $_POST[ $k ] ) ?: null;
				}
			}
			if ( isset( $_POST['target_date'] ) ) {
				$body['target_date'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_POST['target_date'] ) ? (string) $_POST['target_date'] : null;
			}
			$res  = $client->put( '/api/me/career/goal', $body, $token );
			break;
		case 'save':
			$res = $client->post(
				'/api/me/career/save',
				array(
					'type'  => 'exam' === ( $_POST['type'] ?? '' ) ? 'exam' : 'recruitment',
					'id'    => absint( $_POST['id'] ?? 0 ),
					'saved' => $b( 'saved' ),
				),
				$token
			);
			break;
		case 'reminder':
			$res = $client->post( '/api/me/career/reminders', array( 'recruitment_id' => absint( $_POST['id'] ?? 0 ), 'enabled' => $b( 'enabled' ) ), $token );
			break;
		case 'prefs':
			$channel = sanitize_key( wp_unslash( $_POST['channel'] ?? 'email' ) );
			$res     = $client->put(
				'/api/me/career/preferences',
				array(
					'exam_reminders'     => $b( 'exam_reminders' ),
					'learning_reminders' => $b( 'learning_reminders' ),
					'recruitment_alerts' => $b( 'recruitment_alerts' ),
					'channel'            => in_array( $channel, array( 'email', 'in_app' ), true ) ? $channel : 'email',
				),
				$token
			);
			break;
		case 'path':
			$res = $client->post( '/api/me/career/path', array(), $token );
			break;
		case 'item':
			$status = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );
			$res    = $client->post( '/api/me/career/path/items/' . absint( $_POST['id'] ?? 0 ), array( 'status' => in_array( $status, array( 'pending', 'in_progress', 'completed', 'skipped' ), true ) ? $status : 'pending' ), $token );
			break;
		case 'practice':
			$res = $client->post( '/api/me/career/practice', array( 'kind' => sanitize_key( wp_unslash( $_POST['kind'] ?? '' ) ) ), $token );
			cvc_verify_ajax_fail_if_required( $res );
			$id  = (int) ( $res['data']['data']['id'] ?? 0 );
			if ( $res['ok'] && $id > 0 ) {
				wp_send_json_success( array( 'url' => cvc_exam_attempt_url( $id ) ) );
			}
			break;
		default:
			wp_send_json_error( array( 'message' => 'Thao tác không hợp lệ.' ), 400 );
	}
	if ( ! $res['ok'] ) {
		$msg = (string) ( $res['data']['message'] ?? '' );
		wp_send_json_error( array( 'message' => '' !== $msg && 422 === (int) $res['status'] ? $msg : cvc_api_error_message( $res ) ), (int) ( $res['status'] ?? 0 ) ?: 500 );
	}
	wp_send_json_success( array( 'message' => (string) ( $res['data']['message'] ?? 'Đã lưu.' ), 'data' => $res['data']['data'] ?? null ) );
}

/** Trang chi tiết tin: "Hồ sơ chinh phục" - lưu / nhắc hạn / đặt mục tiêu + đề & văn bản theo mức xác nhận. */
function cvc_ci_render_detail_block( int $recruitment_id ): void {
	if ( $recruitment_id <= 0 ) {
		return;
	}
	$token     = cvc_auth_token();
	$logged_in = null !== $token;
	$res       = cvc_ci_api( '/api/career/recruitments/' . $recruitment_id . '/related', array(), $token, 12, 600 );
	if ( ! $res['ok'] ) {
		return;
	}
	$rec = (array) ( $res['data']['data']['recruitment'] ?? array() );
	$st  = (array) ( $rec['status'] ?? array() );
	?>
	<section id="lien-quan" class="ci ci-inline">
		<div class="ci-panel">
			<div class="ci-panel-head"><h2>Hồ sơ chinh phục: đề thi &amp; văn bản liên quan</h2><?php echo cvc_ci_status_pill( $st ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="ci-panel-body">
				<div class="ci-actions" style="margin-bottom:12px">
					<?php if ( $logged_in ) : ?>
						<button type="button" class="ci-btn<?php echo ! empty( $rec['saved'] ) ? ' is-teal' : ''; ?>" data-ci="save" data-type="recruitment" data-id="<?php echo (int) $recruitment_id; ?>" aria-pressed="<?php echo ! empty( $rec['saved'] ) ? 'true' : 'false'; ?>"><?php echo ! empty( $rec['saved'] ) ? '♥ Đã lưu · sẽ nhắc' : '♡ Lưu · nhắc hạn nộp'; ?></button>
						<?php if ( ! empty( $st['is_open'] ) && ! empty( $st['deadline_verified'] ) ) : ?>
							<button type="button" class="ci-btn<?php echo ! empty( $rec['reminder'] ) ? ' is-teal' : ''; ?>" data-ci="reminder" data-id="<?php echo (int) $recruitment_id; ?>" aria-pressed="<?php echo ! empty( $rec['reminder'] ) ? 'true' : 'false'; ?>"><?php echo ! empty( $rec['reminder'] ) ? '◷ Đang nhắc hạn' : '◷ Nhắc hạn nộp hồ sơ'; ?></button>
						<?php endif; ?>
						<?php echo cvc_cq_go_button( 'recruitment', (int) $recruitment_id, '◎ Chinh phục kỳ thi này', 'ci-btn is-primary', home_url( add_query_arg( null, null ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php else : ?>
						<a class="ci-btn is-primary" href="<?php echo esc_url( cvc_ci_login_url() ); ?>" rel="nofollow">Đăng nhập để chinh phục kỳ thi này</a>
					<?php endif; ?>
					<a class="ci-btn" href="<?php echo esc_url( cvc_ci_url( array( 'nhom' => (string) ( $rec['job_family'] ?? '' ) ) ) ); ?>">Tin cùng nhóm vị trí →</a>
				</div>
				<?php cvc_ci_render_related( $res, $logged_in, true ); ?>
			</div>
		</div>
		<div class="ci-toast" id="ci-toast" role="status" aria-live="polite"></div>
	</section>
	<?php
}

/** Ghi nhận đáp án / lựa chọn bấm trong email (11/12/2026) -> Laravel POST /api/email-action (mã ký số). */
add_action( 'wp_ajax_cvc_email_act', 'cvc_email_act_ajax' );
add_action( 'wp_ajax_nopriv_cvc_email_act', 'cvc_email_act_ajax' );
function cvc_email_act_ajax(): void {
	$t = preg_replace( '/[^A-Za-z0-9_.-]/', '', (string) wp_unslash( $_POST['t'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$r = '' !== $t ? ( new CVC_Api_Client( null, 10 ) )->post( '/api/email-action', array( 't' => $t ) ) : array( 'ok' => false );
	wp_send_json( array( 'success' => ! empty( $r['ok'] ) ) );
}
