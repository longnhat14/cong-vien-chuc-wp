<?php
/**
 * Menu chính quản lý trong WordPress (28/10/2026): Giao diện → Menu → vị trí "Primary Menu".
 *
 * Quy ước khi sửa menu (không cần sửa code):
 *  - Mục cấp 1: Nhãn = tên mục; "Mô tả" = dòng chú thích nhỏ; "Lớp CSS" = icon-exams | icon-rec | icon-legal | icon-docs | icon-posts.
 *    Thêm lớp "tu-dong-tuyen-dung" để mục tự sinh menu con Tuyển dụng (tin ngoài công lập, Đăng tin theo tài khoản đơn vị)
 *    khi mục đó chưa có menu con.
 *  - Mục cấp 2: "Lớp CSS" = nhom-luyen-tap | nhom-danh-gia | nhom-hoc-them -> menu lớn 2 cột + hàng "Học thêm";
 *    "Mô tả" = dòng mô tả; "Thuộc tính tiêu đề" (title attribute) = ký hiệu 1 ký tự (✎ ◷ ▤ ...).
 *    Nhãn dạng "Tên | Nhãn nhỏ" -> hiện nhãn nhỏ (vd. "Đăng tin tuyển dụng | Miễn phí").
 *    Nhóm "nhom-doi-tuong" = hàng "Theo đối tượng" trong menu lớn (như hàng "Học thêm").
 *    Lớp "tu-dong-dang-tin": đường dẫn tự theo tài khoản (đơn vị -> màn hình đăng tin), nhãn "Miễn phí" khi chưa thu phí,
 *    ẩn khi tắt tính năng đơn vị. Lớp "an-khi-tat-ngoai-cong-lap": ẩn khi chưa bật tin ngoài công lập.
 *  - Menu con v3 (31/10/2026): thêm nhóm "nhom-theo-loai" / "nhom-theo-nganh" (cột menu lớn Tuyển dụng), "nhom-doi-tuong"
 *    thành cột thẻ; lớp "ico-<tên>" chọn icon (xem cvc_nav_icon); "dem-tin" hiện số tin đang mở theo URL;
 *    "the-noi-bat" = thẻ điểm nhấn bên phải (Nhãn "Dòng nhỏ | Chữ nút", Thuộc tính tiêu đề = dòng lớn, Mô tả = đoạn ngắn;
 *    "mau-dong" = nền đồng); "chan-trang" = liên kết ở chân menu (Mô tả = câu dẫn). Dòng lớn / mô tả nhận
 *    {tin-mo} {sap-het-han} {vi-tri} {tin-de-rieng} {de-rieng} {tai-lieu-moi} = số liệu thật (cvc_nav_stats).
 *  - Menu Tài liệu (31/10/2026): cột "nhom-tl-ky-thi" (Theo kỳ thi & đối tượng), "nhom-tl-loai" (Theo loại tài liệu);
 *    lớp "sap-co-neu-trong" = tự gắn nhãn "Sắp có" khi trang của mục chưa có nội dung.
 *  - Chưa gán menu nào cho vị trí Primary -> dùng menu mặc định trong code (cvc_main_nav_items_default).
 * Màn hình Giao diện → Menu tự hiện các ô Mô tả / Lớp CSS / Thuộc tính tiêu đề.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_NAV_GROUPS = array(
	'nhom-luyen-tap'  => 'practice',
	'nhom-danh-gia'   => 'assess',
	'nhom-doi-tuong'  => 'audience',
	'nhom-theo-loai'  => 'type',
	'nhom-theo-nganh' => 'field',
	'nhom-hoc-them'   => 'more',
	'nhom-tl-ky-thi'  => 'lib_exam',
	'nhom-tl-loai'    => 'lib_kind',
	'the-noi-bat'     => 'card',
	'chan-trang'      => 'foot',
);

/** Tách "Nhãn | Huy hiệu". @return array{0: string, 1: string} */
function cvc_nav_split_badge( string $title ): array {
	$parts = array_map( 'trim', explode( '|', html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 2 ) );

	return array( $parts[0], $parts[1] ?? '' );
}

/** Mục menu chính từ menu WordPress gán vào vị trí "primary"; null nếu chưa gán. */
function cvc_nav_from_wp_menu(): ?array {
	$locations = get_nav_menu_locations();
	$menu_id   = (int) ( $locations['primary'] ?? 0 );
	if ( $menu_id <= 0 ) {
		return null;
	}
	$items = wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) );
	if ( ! is_array( $items ) || ! $items ) {
		return null;
	}
	$has_courses = function_exists( 'cvc_has_sellable_courses' ) && cvc_has_sellable_courses();
	$courses_url = function_exists( 'cvc_courses_url' ) ? untrailingslashit( cvc_courses_url() ) : '';
	$top         = array();
	$children    = array();
	foreach ( $items as $it ) {
		$classes          = array_filter( (array) $it->classes );
		list( $label, $b ) = cvc_nav_split_badge( (string) $it->title );
		$row              = array(
			'label'   => $label,
			'url'     => (string) $it->url,
			'desc'    => trim( html_entity_decode( wp_strip_all_tags( (string) $it->description ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ),
			'badge'   => $b,
			'classes' => $classes,
			'target'  => (string) $it->target,
		);
		if ( 0 === (int) $it->menu_item_parent ) {
			$key = 'link';
			foreach ( $classes as $c ) {
				if ( 0 === strpos( $c, 'icon-' ) ) {
					$key = substr( $c, 5 );
				}
			}
			$top[ (int) $it->ID ] = $row + array( 'key' => $key, 'hint' => $row['desc'], 'children' => array() );
		} else {
			$group = '';
			foreach ( $classes as $c ) {
				if ( isset( CVC_NAV_GROUPS[ $c ] ) ) {
					$group = CVC_NAV_GROUPS[ $c ];
				}
			}
			if ( '' === $row['badge'] && '' !== $courses_url && untrailingslashit( $row['url'] ) === $courses_url && ! $has_courses ) {
				$row['badge'] = 'Sắp mở';
			}
			if ( in_array( 'tu-dong-dang-tin', $classes, true ) || in_array( 'an-khi-tat-ngoai-cong-lap', $classes, true ) ) {
				$set = function_exists( 'cvc_employer_public_settings' ) ? cvc_employer_public_settings() : array();
				if ( in_array( 'an-khi-tat-ngoai-cong-lap', $classes, true ) && empty( $set['private_enabled'] ) ) {
					continue;
				}
				if ( in_array( 'tu-dong-dang-tin', $classes, true ) ) {
					if ( isset( $set['enabled'] ) && empty( $set['enabled'] ) ) {
						continue;
					}
					$emp        = ( function_exists( 'cvc_employer_of_current_user' ) && function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in() ) ? cvc_employer_of_current_user() : null;
					$row['url'] = $emp ? home_url( '/don-vi/dang-tin/' ) : home_url( '/don-vi-tuyen-dung/' );
					if ( in_array( 'the-noi-bat', $classes, true ) ) {
						// Thẻ nổi bật: phần sau "|" là chữ trên nút, giữ nguyên.
						$row['badge'] = '' !== $row['badge'] ? $row['badge'] : 'Đăng tin ngay';
					} elseif ( ! empty( $set['paid'] ) ) {
						$row['badge'] = '';
					} elseif ( '' === $row['badge'] ) {
						$row['badge'] = 'Miễn phí';
					}
				}
			}
			$icon = '';
			foreach ( $classes as $c ) {
				if ( 0 === strpos( $c, 'ico-' ) ) {
					$icon = substr( $c, 4 );
				}
			}
			// 31/10/2026: lớp "sap-co-neu-trong" - mục chưa có nội dung (đếm theo URL) tự gắn nhãn "Sắp có".
			if ( in_array( 'sap-co-neu-trong', $classes, true ) && '' === $row['badge'] && function_exists( 'cvc_nav_count_for' ) && 0 === cvc_nav_count_for( $row['url'] ) ) {
				$row['badge'] = 'Sắp có';
			}
			// 01/11/2026: nhãn "Mới" đỏ. Lớp moi-den-YYYYMMDD = mới đến hết ngày đó; moi-tin / moi-de / moi-van-ban / moi-tai-lieu = mới khi có số liệu thật.
			$is_new    = false;
			$new_title = '';
			$stats_now = cvc_nav_stats();
			$auto      = array(
				'moi-tin'      => array( 'tin-hom-nay', '%d tin mới đăng hôm nay' ),
				'moi-de'       => array( 'de-moi', '%d đề mới trong 7 ngày qua' ),
				'moi-van-ban'  => array( 'van-ban-moi', '%d văn bản mới ban hành hoặc mới bổ sung' ),
				'moi-tai-lieu' => array( 'tai-lieu-moi', '%d tài liệu mới trong 7 ngày qua' ),
			);
			foreach ( $classes as $c ) {
				if ( preg_match( '/^moi-den-(\d{4})(\d{2})(\d{2})$/', $c, $m ) && current_time( 'Y-m-d' ) <= $m[1] . '-' . $m[2] . '-' . $m[3] ) {
					$is_new = true;
				} elseif ( isset( $auto[ $c ] ) && (int) ( $stats_now[ $auto[ $c ][0] ] ?? 0 ) > 0 ) {
					$is_new    = true;
					$new_title = sprintf( $auto[ $c ][1], (int) $stats_now[ $auto[ $c ][0] ] );
				}
			}
			// 04/11/2026: nhãn số liệu theo lớp dem-* (Giao diện → Menu) - xem cvc_nav_count_badge().
			$dot = false;
			if ( '' === $row['badge'] && ( $cb = cvc_nav_count_badge( $classes, (string) $row['url'] ) ) ) {
				$row['badge'] = $cb['text'];
				$row['tip']   = $cb['tip'];
				// Có nội dung mới: giữ nhãn số + chấm đỏ (chú thích khi rê chuột).
				$dot = $is_new;
			}
			if ( $is_new && '' === $row['badge'] ) {
				$row['badge'] = 'Mới';
			}
			$children[ (int) $it->menu_item_parent ][] = $row + array(
				'group'   => $group,
				'sym'     => trim( (string) $it->attr_title ),
				'icon'    => $icon,
				'count'   => in_array( 'dem-tin', $classes, true ),
				'variant' => in_array( 'mau-dong', $classes, true ) ? 'bronze' : '',
				'new'     => $is_new && 'Mới' === $row['badge'],
				'new_tip' => $new_title,
				'dot'     => $dot,
				'tip'     => (string) ( $row['tip'] ?? '' ),
			);
		}
	}
	$out = array();
	foreach ( $top as $id => $nav ) {
		$nav['children'] = $children[ $id ] ?? array();
		if ( ! $nav['children'] && in_array( 'tu-dong-tuyen-dung', $nav['classes'], true ) && function_exists( 'cvc_rec_nav_item' ) ) {
			$nav['children'] = (array) ( cvc_rec_nav_item()['children'] ?? array() );
		}
		// Menu lớn 2 cột chỉ khi mọi mục con đều có nhóm.
		if ( $nav['children'] && array_filter( $nav['children'], static fn ( $k ) => '' === ( $k['group'] ?? '' ) ) ) {
			foreach ( $nav['children'] as &$k ) {
				unset( $k['group'] );
			}
			unset( $k );
		}
		$out[] = $nav;
	}

	return $out;
}

/** Hiện sẵn các ô Mô tả, Lớp CSS, Thuộc tính tiêu đề ở Giao diện → Menu. */
add_filter(
	'hidden_columns',
	static function ( $hidden, $screen ) {
		if ( is_object( $screen ) && 'nav-menus' === $screen->id ) {
			return array_values( array_diff( (array) $hidden, array( 'description', 'css-classes', 'title-attribute' ) ) );
		}
		return $hidden;
	},
	10,
	2
);

/** Gợi ý quy ước ngay trên màn hình Menu. */
add_action(
	'admin_notices',
	static function () {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $s || 'nav-menus' !== $s->id ) {
			return;
		}
		echo '<div class="notice notice-info"><p><b>Menu chính Công Viên Chức</b> (vị trí "Primary Menu"). '
			. 'Mục cấp 1: <i>Mô tả</i> = dòng chú thích; <i>Lớp CSS</i> = <code>icon-exams</code> / <code>icon-rec</code> / <code>icon-legal</code> / <code>icon-docs</code> / <code>icon-posts</code>; '
			. 'thêm <code>tu-dong-tuyen-dung</code> để tự sinh menu con Tuyển dụng. '
			. 'Mục cấp 2: <i>Lớp CSS</i> = <code>nhom-luyen-tap</code> / <code>nhom-danh-gia</code> (2 cột menu lớn), <code>nhom-doi-tuong</code> (hàng "Theo đối tượng"), <code>nhom-hoc-them</code> (hàng "Học thêm"); <i>Thuộc tính tiêu đề</i> = ký hiệu (✎ ◷ ▤); '
			. '<code>tu-dong-dang-tin</code> = nút Đăng tin tự theo tài khoản; <code>an-khi-tat-ngoai-cong-lap</code> = ẩn khi chưa bật tin ngoài công lập; '
			. 'nhãn dạng <code>Tên | Nhãn nhỏ</code> để hiện huy hiệu. Bỏ gán vị trí Primary → web dùng menu mặc định.</p>'
			. '<p><b>Menu con v3:</b> <code>nhom-theo-loai</code> / <code>nhom-theo-nganh</code> = 2 cột menu Tuyển dụng; <code>ico-&lt;tên&gt;</code> = icon '
			. '(luyen-thi, thi-thu, ngan-hang, da-luu, pdf, xep-hang, tien-do, cong-chuc, vien-chuc, giao-vien, y-te, hop-dong, tat-ca, tim-vi-tri, ngoai-cong-lap, loa, sao, chu-de, van-ban, tai-lieu); '
			. '<code>dem-tin</code> = hiện số tin đang mở; <code>moi-den-20261231</code> = nhãn Mới đỏ đến hết ngày đó, <code>moi-tin</code> / <code>moi-de</code> / <code>moi-van-ban</code> / <code>moi-tai-lieu</code> = nhãn Mới tự bật khi có tin / đề / văn bản / tài liệu mới; <code>the-noi-bat</code> = thẻ điểm nhấn (Nhãn <code>Dòng nhỏ | Chữ nút</code>, Thuộc tính tiêu đề = dòng lớn, Mô tả = đoạn ngắn, thêm <code>mau-dong</code> = nền đồng); '
			. '<code>chan-trang</code> = liên kết ở chân menu (Mô tả = câu dẫn). Mã số liệu dùng được trong dòng lớn / mô tả: <code>{tin-mo}</code> <code>{sap-het-han}</code> <code>{vi-tri}</code> <code>{tin-de-rieng}</code> <code>{de-rieng}</code>.</p></div>';
	}
);

/* ------------------------------------------------------------------
 * Số liệu sống cho menu (31/10/2026): số tin đang mở theo trang, đề riêng theo tin.
 * Đọc từ transient (20 phút); hết hạn thì dùng bản cũ (option) và làm mới sau khi trả trang (shutdown).
 * ------------------------------------------------------------------ */
function cvc_nav_stats(): array {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	$fresh = get_transient( 'cvc_nav_stats_v2' );
	if ( is_array( $fresh ) ) {
		return $memo = $fresh;
	}
	$memo = (array) get_option( 'cvc_nav_stats_last', array() );
	if ( ! get_transient( 'cvc_nav_stats_lock' ) ) {
		set_transient( 'cvc_nav_stats_lock', 1, 120 );
		add_action( 'shutdown', 'cvc_nav_stats_refresh', 99 );
	}

	return $memo;
}

function cvc_nav_stats_refresh(): void {
	if ( function_exists( 'litespeed_finish_request' ) ) {
		litespeed_finish_request();
	} elseif ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}
	if ( ! class_exists( 'CVC_Api_Client' ) ) {
		delete_transient( 'cvc_nav_stats_lock' );
		return;
	}
	$get = static function ( string $path, array $q = array() ): ?array {
		$r = ( new CVC_Api_Client( null, 8 ) )->get( $path, $q, null );
		return ! empty( $r['ok'] ) ? (array) ( $r['data']['data'] ?? array() ) : null;
	};
	$ok = true;
	$s  = array( 'by_path' => array() );
	$ov = $get( '/api/career/overview' );
	if ( $ov ) {
		$s['tin-mo']      = (int) ( $ov['counts']['open_recruitments'] ?? 0 );
		$s['sap-het-han'] = (int) ( $ov['counts']['closing_soon'] ?? 0 );
		$s['vi-tri']      = (int) ( $ov['counts']['open_positions'] ?? 0 );
		$s['by_path']['/tuyen-dung/'] = $s['tin-mo'];
		// 01/11/2026: số liệu cho nhãn "Mới" (lớp moi-tin / moi-de / moi-van-ban).
		$s['tin-hom-nay'] = (int) ( $ov['counts']['new_today'] ?? 0 );
		$s['de-moi']      = (int) ( $ov['counts']['new_exams_7d'] ?? 0 );
		$s['van-ban-moi'] = (int) ( $ov['counts']['new_legal_30d'] ?? 0 );
	} else {
		$ok = false;
	}
	foreach ( function_exists( 'cvc_rec_presets' ) ? cvc_rec_presets() : array() as $p ) {
		$h = $get( '/api/career/hub', (array) $p['api'] + array( 'limit' => 1 ) );
		if ( $h ) {
			$s['by_path'][ '/' . $p['path'] . '/' ] = (int) ( $h['counts']['open_recruitments'] ?? 0 );
		} else {
			$ok = false;
		}
	}
	// Thư viện tài liệu (31/10/2026): số mục của từng trang + tài liệu mới 7 ngày.
	$lib = $get( '/api/library/overview' );
	if ( $lib ) {
		foreach ( (array) ( $lib['counts'] ?? array() ) as $lk => $lc ) {
			$lp = 'van-ban-phap-luat' === $lk ? '/van-ban-phap-luat/' : ( 'tai-lieu' === $lk ? null : '/tai-lieu/' . $lk . '/' );
			if ( $lp ) {
				$s['by_path'][ $lp ] = (int) $lc;
			}
		}
		$s['tai-lieu-moi'] = (int) ( $lib['counts']['moi'] ?? 0 );
	} else {
		$ok = false;
	}
	// Đề riêng: chỉ tính tin đang nhận hồ sơ (cộng exams_count từng tin).
	$tin  = 0;
	$de   = 0;
	$page = 1;
	$last = 1;
	do {
		$r = $get( '/api/catalog/recruitment-exams', array( 'page' => $page, 'per_page' => 12 ) );
		if ( ! $r ) {
			$ok = false;
			break;
		}
		$tin  = (int) ( $r['pagination']['total'] ?? 0 );
		$last = (int) ( $r['pagination']['last_page'] ?? 1 );
		foreach ( (array) ( $r['items'] ?? array() ) as $it ) {
			$de += (int) ( $it['exams_count'] ?? 0 );
		}
		++$page;
	} while ( $page <= min( $last, 15 ) );
	if ( $ok ) {
		$s['tin-de-rieng'] = $tin;
		$s['de-rieng']     = $de;
	}
	$s['at'] = time();
	if ( $ok ) {
		set_transient( 'cvc_nav_stats_v2', $s, 20 * MINUTE_IN_SECONDS );
		update_option( 'cvc_nav_stats_last', $s, false );
	} else {
		// Lỗi API: giữ bản cũ thêm 5 phút rồi thử lại.
		set_transient( 'cvc_nav_stats_v2', (array) get_option( 'cvc_nav_stats_last', array() ), 5 * MINUTE_IN_SECONDS );
	}
	delete_transient( 'cvc_nav_stats_lock' );
}

/**
 * 04/11/2026: nhãn số cho mục menu con theo lớp CSS:
 *  dem-de / dem-thi-thu / dem-cau / dem-bai / dem-pdf / dem-xep-hang / dem-chu-de / dem-cong-chuc / dem-vien-chuc /
 *  dem-giao-duc / dem-y-te / dem-vi-tri / dem-don-vi / dem-van-ban / dem-da-luu (người đăng nhập) / dem-tien-do (người đăng nhập).
 * Mục Ngân hàng câu hỏi / Kiến thức không có lớp vẫn nhận số theo URL. Số 0 -> không hiện.
 *
 * @param array<int, string> $classes
 * @return array{text: string, tip: string}|null
 */
function cvc_nav_count_badge( array $classes, string $url ): ?array {
	if ( ! function_exists( 'cvc_site_stats' ) ) {
		return null;
	}
	$ss  = cvc_site_stats();
	$raw = (array) ( $ss['raw'] ?? array() );
	$g   = (array) ( $ss['groups'] ?? array() );
	$map = array(
		'dem-de'        => array( $ss['exams'], 'đề', 'đề thi đang phát hành' ),
		'dem-thi-thu'   => array( (int) ( $raw['exams_mock'] ?? 0 ), 'đề', 'đề thi thử tính giờ' ),
		'dem-cau'       => array( $ss['questions'], 'câu', 'câu hỏi có đáp án, căn cứ' ),
		'dem-bai'       => array( $ss['knowledge'], 'bài', 'bài kiến thức' ),
		'dem-pdf'       => array( (int) ( $raw['pdf_sets'] ?? 0 ), 'bộ', 'bộ đề PDF có đáp án' ),
		'dem-xep-hang'  => array( (int) ( $raw['ranking_users_7d'] ?? 0 ), 'thí sinh tuần này', 'thí sinh nộp bài trong 7 ngày' ),
		'dem-chu-de'    => array( (int) ( $raw['topics'] ?? 0 ), 'chủ đề', 'chủ đề ôn thi' ),
		'dem-cong-chuc' => array( (int) ( $raw['track_civil'] ?? 0 ), 'câu', 'câu hỏi nhóm ôn thi công chức' ),
		'dem-vien-chuc' => array( (int) ( $raw['track_public'] ?? 0 ), 'câu', 'câu hỏi nhóm ôn thi viên chức' ),
		'dem-giao-duc'  => array( (int) ( $g['education'] ?? 0 ), 'câu', 'câu hỏi ngành giáo dục' ),
		'dem-y-te'      => array( (int) ( $g['health'] ?? 0 ), 'câu', 'câu hỏi ngành y tế' ),
		'dem-vi-tri'    => array( (int) ( $raw['open_positions'] ?? 0 ), 'vị trí', 'vị trí đang tuyển' ),
		'dem-don-vi'    => array( (int) ( $raw['open_employers'] ?? 0 ), 'đơn vị', 'đơn vị đang tuyển' ),
		'dem-van-ban'   => array( (int) ( $raw['legal_public'] ?? 0 ), 'văn bản', 'văn bản đã đối chiếu nguồn' ),
		'dem-tu-luan'   => array( cvc_nav_essay_sets_total(), 'đề', 'đề thi thử tự luận có dàn ý, biểu điểm' ), // 24/12/2026
	);
	$hit = null;
	foreach ( $classes as $c ) {
		if ( isset( $map[ $c ] ) ) {
			$hit = $map[ $c ];
			break;
		}
		// Số riêng của người đã đăng nhập (đọc từ thẻ Ôn hôm nay đã lưu tạm).
		if ( ( 'dem-da-luu' === $c || 'dem-tien-do' === $c ) && function_exists( 'cvc_auth_token' ) && cvc_auth_token() && function_exists( 'cvc_study_summary' ) ) {
			$st = cvc_nav_user_stats();
			if ( 'dem-da-luu' === $c && (int) ( $st['due'] ?? 0 ) > 0 ) {
				return array( 'text' => (int) $st['due'] . ' đến hạn', 'tip' => (int) $st['due'] . ' câu sai đến hạn ôn lại' );
			}
			if ( 'dem-da-luu' === $c && (int) ( $st['learning'] ?? 0 ) > 0 ) {
				return array( 'text' => (int) $st['learning'] . ' câu', 'tip' => 'Đang ôn ' . (int) $st['learning'] . ' câu' );
			}
			if ( 'dem-tien-do' === $c && (int) ( $st['done'] ?? 0 ) > 0 && (int) ( $st['total'] ?? 0 ) > 0 ) {
				$pct = max( 1, (int) round( $st['done'] / $st['total'] * 100 ) );
				return array( 'text' => 'đã luyện ' . $pct . '%', 'tip' => number_format_i18n( (int) $st['done'] ) . ' / ' . number_format_i18n( (int) $st['total'] ) . ' câu' );
			}
			return null;
		}
	}
	if ( null === $hit ) {
		$path = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$same = static fn ( string $u ) => untrailingslashit( (string) wp_parse_url( $u, PHP_URL_PATH ) ) === $path;
		if ( function_exists( 'cvc_question_bank_url' ) && $same( cvc_question_bank_url() ) ) {
			$hit = $map['dem-cau'];
		} elseif ( function_exists( 'cvc_knowledge_url' ) && $same( cvc_knowledge_url() ) ) {
			$hit = $map['dem-bai'];
		}
	}
	if ( null === $hit || (int) $hit[0] <= 0 ) {
		return null;
	}

	return array( 'text' => cvc_stat_label( (int) $hit[0] ) . ' ' . $hit[1], 'tip' => number_format_i18n( (int) $hit[0] ) . ' ' . $hit[2] );
}

/** Số riêng người dùng cho menu, lưu tạm 2 phút theo phiên đăng nhập. @return array<string, int> */
function cvc_nav_user_stats(): array {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	$token = cvc_auth_token();
	$key   = 'cvc_navu_' . md5( (string) $token );
	$c     = get_transient( $key );
	if ( is_array( $c ) ) {
		return $memo = $c;
	}
	$s    = (array) cvc_study_summary();
	$memo = array(
		'due'      => (int) ( $s['book']['due'] ?? 0 ),
		'learning' => (int) ( $s['book']['learning'] ?? 0 ),
		'done'     => (int) ( $s['bank']['done'] ?? 0 ),
		'total'    => (int) ( $s['bank']['total'] ?? 0 ),
	);
	set_transient( $key, $memo, 2 * MINUTE_IN_SECONDS );

	return $memo;
}

/** Nhãn của 1 mục menu con: chữ (số / Mới / Sắp có) + chấm đỏ khi vừa có số vừa có nội dung mới. */
function cvc_nav_badge_html( array $k ): string {
	if ( empty( $k['badge'] ) ) {
		return '';
	}
	$tip = ! empty( $k['new_tip'] ) && empty( $k['dot'] ) ? (string) $k['new_tip'] : (string) ( $k['tip'] ?? '' );
	$h   = '<small class="ch-nav-badge' . ( ! empty( $k['new'] ) ? ' is-new' : ( ! empty( $k['tip'] ) ? ' is-count' : '' ) ) . '"' . ( '' !== $tip ? ' title="' . esc_attr( $tip ) . '"' : '' ) . '>' . esc_html( (string) $k['badge'] ) . '</small>';
	if ( ! empty( $k['dot'] ) ) {
		$h .= '<i class="ch-nav-dot" title="' . esc_attr( '' !== (string) ( $k['new_tip'] ?? '' ) ? (string) $k['new_tip'] : 'Có nội dung mới' ) . '" aria-label="Mới"></i>';
	}

	return $h;
}

/** Số tin đang mở của trang có URL này (chỉ trang tuyển dụng tổng / theo loại); null nếu không biết. */
function cvc_nav_count_for( string $url ): ?int {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( '' !== (string) wp_parse_url( $url, PHP_URL_QUERY ) ) {
		return null;
	}
	$map = (array) ( cvc_nav_stats()['by_path'] ?? array() );

	return isset( $map[ trailingslashit( $path ) ] ) ? (int) $map[ trailingslashit( $path ) ] : null;
}

/**
 * Thay {tin-mo} {sap-het-han} {vi-tri} {tin-de-rieng} {de-rieng} bằng số thật (bọc <b>). Trả HTML đã escape;
 * null nếu còn mã chưa có số liệu (khi đó không hiện dòng này để tránh số sai).
 */
function cvc_nav_fill( string $text ): ?string {
	$st  = cvc_nav_stats();
	// 04/11/2026: thêm mã {don-vi-tuyen} {cau-hoi} {bai-kien-thuc} {bo-pdf} từ số liệu chung.
	if ( function_exists( 'cvc_site_stats' ) ) {
		$ss  = cvc_site_stats();
		$st += array_filter( array( 'don-vi-tuyen' => (int) ( $ss['raw']['open_employers'] ?? 0 ), 'cau-hoi' => cvc_stat_floor( (int) $ss['questions'] ), 'bai-kien-thuc' => cvc_stat_floor( (int) $ss['knowledge'] ), 'bo-pdf' => (int) ( $ss['raw']['pdf_sets'] ?? 0 ) ) );
	}
	$out = esc_html( $text );
	$bad = false;
	$out = preg_replace_callback(
		'/\{([a-z-]+)\}/',
		static function ( $m ) use ( $st, &$bad ) {
			if ( ! isset( $st[ $m[1] ] ) || ! is_numeric( $st[ $m[1] ] ) ) {
				$bad = true;
				return '';
			}
			return '<b>' . esc_html( number_format_i18n( (int) $st[ $m[1] ] ) ) . '</b>';
		},
		$out
	);

	return $bad ? null : $out;
}

/** Bộ icon nét (24×24) cho menu con; lớp CSS "ico-<tên>" trên mục menu. */
function cvc_nav_icon( string $name ): string {
	$p = array(
		'luyen-thi'      => '<path d="M9 3.5h6v3H9z"/><path d="M15 5h2a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2"/><path d="M8.8 13.6l2.2 2.2 4.3-4.6"/>',
		'tu-luan'        => '<path d="M13 3.5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6"/><path d="M8.5 9h3.5M8.5 12.5h3M8.5 16h6"/><path d="M17.6 3.6l2.8 2.8-6.1 6.1-3.3.6.6-3.3z"/>', // 24/12/2026 đề tự luận
		'thi-thu'        => '<circle cx="12" cy="13.5" r="7"/><path d="M12 10v3.6l2.6 1.6M10 2.8h4M12 2.8v3.7M18.4 6.6l1.3-1.3"/>',
		'ngan-hang'      => '<path d="M12 4l8 4-8 4-8-4z"/><path d="M4 12l8 4 8-4M4 16l8 4 8-4"/>',
		'da-luu'         => '<path d="M7 3.8h10a1 1 0 0 1 1 1v15.4l-6-4.1-6 4.1V4.8a1 1 0 0 1 1-1z"/><path d="M10 9.5h4"/>',
		'pdf'            => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M12 10.8v6.2M9.4 14.5L12 17.1l2.6-2.6"/>',
		'xep-hang'       => '<path d="M8 3.8h8V9a4 4 0 0 1-8 0z"/><path d="M8 5.8H5.2A3 3 0 0 0 8 10M16 5.8h2.8A3 3 0 0 1 16 10M12 13v3.6M8.8 20.2h6.4M10 16.6h4l.6 3.6H9.4z"/>',
		'tien-do'        => '<path d="M4 20h16M4 20V4"/><path d="M7.5 15.5l3.7-4.6 3 2.8 4.8-6.4"/><path d="M15.6 7.3H19v3.4"/>',
		'cong-chuc'      => '<path d="M3 9.3L12 4l9 5.3z"/><path d="M5.2 10.3v7.4M9.7 10.3v7.4M14.3 10.3v7.4M18.8 10.3v7.4M3 20.2h18M4 17.7h16"/>',
		'vien-chuc'      => '<rect x="4" y="5" width="16" height="15" rx="2.2"/><path d="M9.5 3v3.6M14.5 3v3.6"/><circle cx="12" cy="11.4" r="2.3"/><path d="M8 17.2c.8-1.8 2.2-2.7 4-2.7s3.2.9 4 2.7"/>',
		'giao-vien'      => '<path d="M2.5 9.4L12 5l9.5 4.4L12 13.8z"/><path d="M6.5 11.5v4.6c1.5 1.3 3.4 2 5.5 2s4-.7 5.5-2v-4.6M21.5 9.4v5"/>',
		'y-te'           => '<path d="M12 3.4l7 2.9v5.1c0 4.3-2.9 7.7-7 9.2-4.1-1.5-7-4.9-7-9.2V6.3z"/><path d="M12 8.8v6.4M8.8 12h6.4"/>',
		'hop-dong'       => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M8.5 12.5h7M8.5 17c1-.9 1.8-.9 2.5 0s1.6.9 2.6 0"/>',
		'tat-ca'         => '<rect x="4" y="4" width="6.6" height="6.6" rx="1.6"/><rect x="13.4" y="4" width="6.6" height="6.6" rx="1.6"/><rect x="4" y="13.4" width="6.6" height="6.6" rx="1.6"/><rect x="13.4" y="13.4" width="6.6" height="6.6" rx="1.6"/>',
		'tim-vi-tri'     => '<circle cx="10.8" cy="10.8" r="6.3"/><path d="M15.6 15.6l4.6 4.6"/><circle cx="10.8" cy="9.4" r="1.8"/><path d="M7.7 13.8c.7-1.2 1.8-1.8 3.1-1.8s2.4.6 3.1 1.8"/>',
		'ngoai-cong-lap' => '<path d="M5 20.2V4.8a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v15.4M15 9h3a1 1 0 0 1 1 1v10.2M3 20.2h18M8.2 7.5h1.4M11 7.5h1.4M8.2 11h1.4M11 11h1.4M8.2 14.5h1.4M11 14.5h1.4"/>',
		'loa'            => '<path d="M4 10v4a1 1 0 0 0 1 1h2.2l6.3 4V5L7.2 9H5a1 1 0 0 0-1 1z"/><path d="M17 9a4 4 0 0 1 0 6M19.3 6.6a7.4 7.4 0 0 1 0 10.8"/>',
		'sao'            => '<path d="M12 3l1.9 5.6L19.6 10l-5.7 1.6L12 17.3l-1.9-5.7L4.4 10l5.7-1.4z"/>',
		'chu-de'         => '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H10a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4z"/><path d="M20 5.5A1.5 1.5 0 0 0 18.5 4H14a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6z"/>',
		'van-ban'        => '<path d="M12 4v16M7 20h10M5 7h14M7.5 7l-3 6.2a3 3 0 0 0 6 0zM16.5 7l-3 6.2a3 3 0 0 0 6 0z"/>',
		'tai-lieu'       => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M8.5 12.5h7M8.5 16h5"/>',
		'mui-ten'        => '<path d="M5 12h14M13.5 6.5L19 12l-5.5 5.5"/>',
		'nganh'          => '<rect x="3.5" y="7.5" width="17" height="12.5" rx="2"/><path d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3.5 13h17M10.5 13v1.6h3V13"/>',
		'ban-do'         => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>',
		'so-do'          => '<circle cx="12" cy="12" r="2.6"/><circle cx="4.8" cy="6" r="1.8"/><circle cx="19.2" cy="6" r="1.8"/><circle cx="4.8" cy="18" r="1.8"/><circle cx="19.2" cy="18" r="1.8"/><path d="M6.3 7.1l3.6 3.2M17.7 7.1l-3.6 3.2M6.3 16.9l3.6-3.2M17.7 16.9l-3.6-3.2"/>',
		'sach'           => '<path d="M12 6.5C10.3 5 7.8 4.5 4 4.8v13.4c3.8-.3 6.3.2 8 1.7 1.7-1.5 4.2-2 8-1.7V4.8c-3.8-.3-6.3.2-8 1.7z"/><path d="M12 6.5v13.4"/>',
		'tap-giang'      => '<rect x="3.5" y="4" width="17" height="11" rx="1.6"/><path d="M12 15v3M8.5 20.5l3.5-2.5 3.5 2.5M7 8h6.5M7 11h4"/><path d="M16.3 9.2l1.4 1.4"/>',
		'phong-van'      => '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h9A1.5 1.5 0 0 1 16 5.5v6a1.5 1.5 0 0 1-1.5 1.5H9l-3.5 3v-3h0A1.5 1.5 0 0 1 4 11.5z"/><path d="M16 8h2.5A1.5 1.5 0 0 1 20 9.5v6a1.5 1.5 0 0 1-1.5 1.5H18v3l-3.5-3H11a1.5 1.5 0 0 1-1.5-1.5V13"/><path d="M7.5 7.5h5M7.5 10h3"/>',
		'bieu-mau'       => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M8.5 11.5h2M12.5 11.5h3M8.5 15h2M12.5 15h3"/>',
	);
	$d = $p[ $name ] ?? '<circle cx="12" cy="12" r="3.2"/>';

	return '<svg class="ch-mg-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}



/**
 * 01/11/2026: đo lượt bấm vào mục menu "Vị trí việc làm" (sự kiện GA4 vtvl_menu_click, không có dữ liệu cá nhân).
 */
add_action(
	'wp_footer',
	static function () {
		if ( is_admin() ) {
			return;
		}
		?>
<script>
document.addEventListener('click',function(e){var a=e.target&&e.target.closest?e.target.closest('.ch-nav-sub a'):null;if(!a||!a.getAttribute('href')||a.getAttribute('href').indexOf('/vi-tri-viec-lam/')<0){return;}try{if(typeof window.gtag==='function'){window.gtag('event','vtvl_menu_click',{from_path:location.pathname});}}catch(x){}});
</script>
		<?php
	},
	99
);

/** 24/12/2026: số đề thi thử tự luận xem tự do (trang /de-thi-thu-tu-luan/), lưu tạm 6 giờ. */
function cvc_nav_essay_sets_total(): int {
	$n = get_transient( 'cvc_nav_essay_total' );
	if ( false !== $n ) {
		return (int) $n;
	}
	$n = 0;
	if ( function_exists( 'cvc_ci_api' ) ) {
		$r = cvc_ci_api( '/api/essay-sets', array(), null, 8, 600 );
		$n = ! empty( $r['ok'] ) ? (int) ( $r['data']['data']['total'] ?? 0 ) : 0;
	}
	set_transient( 'cvc_nav_essay_total', $n, $n > 0 ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );

	return $n;
}

/**
 * 24/12/2026 (anh Nhật đồng ý): thêm MỘT LẦN mục "Đề thi thử tự luận" vào menu "Ôn thi" của Primary Menu,
 * ngay sau "Thi thử trắc nghiệm", cùng nhóm cột. Ghi dấu vào option cvc_nav_mig_essay_sets (id mục, menu, thời điểm)
 * -> sửa / xoá sau đó trong Giao diện → Menu, code không tự thêm lại.
 */
add_action( 'init', 'cvc_nav_add_essay_sets_once', 30 );
function cvc_nav_add_essay_sets_once(): void {
	$mig = get_option( 'cvc_nav_mig_essay_sets', false );
	// Lượt 2 (24/12/2026): đổi ký hiệu ✍ sang icon nét "ico-tu-luan" cho đồng bộ các mục khác (chỉ khi mục do lượt 1 thêm vẫn còn).
	if ( is_array( $mig ) && 'added' === ( $mig['status'] ?? '' ) && empty( $mig['v2'] ) && ! wp_doing_ajax() && ! wp_doing_cron() ) {
		$mig['v2'] = gmdate( 'c' );
		update_option( 'cvc_nav_mig_essay_sets', $mig, true );
		$iid = (int) ( $mig['item'] ?? 0 );
		if ( $iid > 0 && 'nav_menu_item' === get_post_type( $iid ) ) {
			$cls = array_filter( (array) get_post_meta( $iid, '_menu_item_classes', true ) );
			if ( ! in_array( 'ico-tu-luan', $cls, true ) ) {
				$cls[] = 'ico-tu-luan';
				update_post_meta( $iid, '_menu_item_classes', array_values( $cls ) );
			}
			if ( '✍' === get_post_field( 'post_excerpt', $iid ) ) {
				wp_update_post( array( 'ID' => $iid, 'post_excerpt' => '' ) );
			}
			error_log( '[cvc-nav] mig essay_sets v2 item ' . $iid ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
		return;
	}
	if ( false !== $mig || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	// add_option thất bại nếu đã có -> chỉ một lượt truy cập được chạy (tránh thêm trùng khi nhiều request cùng lúc).
	if ( ! add_option( 'cvc_nav_mig_essay_sets', array( 'status' => 'running', 'at' => gmdate( 'c' ) ), '', true ) ) {
		return;
	}
	$done    = static function ( array $v ): void {
		update_option( 'cvc_nav_mig_essay_sets', $v + array( 'at' => gmdate( 'c' ) ), true );
		error_log( '[cvc-nav] mig essay_sets ' . wp_json_encode( $v ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	};
	$menu_id = (int) ( get_nav_menu_locations()['primary'] ?? 0 );
	$items   = $menu_id > 0 ? wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) ) : array();
	if ( ! is_array( $items ) || ! $items ) {
		$done( array( 'status' => 'no_menu' ) );
		return;
	}
	$path = static fn ( string $u ) => untrailingslashit( (string) wp_parse_url( $u, PHP_URL_PATH ) );
	$top  = null;
	foreach ( $items as $it ) {
		if ( '/de-thi-thu-tu-luan' === $path( (string) $it->url ) ) {
			$done( array( 'status' => 'exists', 'item' => (int) $it->ID ) );
			return;
		}
		if ( 0 === (int) $it->menu_item_parent && 'Ôn thi' === trim( (string) $it->title ) ) {
			$top = $it;
		}
	}
	if ( null === $top ) {
		$done( array( 'status' => 'no_parent' ) );
		return;
	}
	// Mục đứng trước: "Thi thử trắc nghiệm" (nếu không có thì mục con cuối cùng của nhóm luyện tập).
	$prev = null;
	foreach ( $items as $it ) {
		if ( (int) $it->menu_item_parent !== (int) $top->ID ) {
			continue;
		}
		if ( '/thi-thu-trac-nghiem' === $path( (string) $it->url ) ) {
			$prev = $it;
			break;
		}
		if ( in_array( 'nhom-luyen-tap', (array) $it->classes, true ) ) {
			$prev = $it;
		}
	}
	$group   = $prev ? array_values( array_intersect( (array) $prev->classes, array_keys( CVC_NAV_GROUPS ) ) ) : array();
	$classes = implode( ' ', array_merge( $group ?: array( 'nhom-luyen-tap' ), array( 'dem-tu-luan', 'ico-tu-luan' ) ) );
	$pos     = $prev ? (int) $prev->menu_order + 1 : 0;
	if ( $pos > 0 ) {
		// Dời các mục phía sau xuống 1 bậc để mục mới đứng đúng chỗ.
		foreach ( $items as $it ) {
			if ( (int) $it->menu_order >= $pos ) {
				wp_update_post( array( 'ID' => (int) $it->ID, 'menu_order' => (int) $it->menu_order + 1 ) );
			}
		}
	}
	$id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'       => 'Đề thi thử tự luận',
			'menu-item-url'         => home_url( '/de-thi-thu-tu-luan/' ),
			'menu-item-type'        => 'custom',
			'menu-item-status'      => 'publish',
			'menu-item-parent-id'   => (int) $top->ID,
			'menu-item-position'    => $pos,
			'menu-item-classes'     => $classes,
			'menu-item-attr-title'  => '',
			'menu-item-description' => 'Đề viết có dàn ý, biểu điểm; vào phòng thi để AI chấm từng câu',
		)
	);
	$done( is_wp_error( $id ) ? array( 'status' => 'error', 'error' => $id->get_error_message() ) : array( 'status' => 'added', 'item' => (int) $id, 'menu' => $menu_id, 'after' => $prev ? (int) $prev->ID : 0, 'classes' => $classes ) );
}


/**
 * 27/12/2026 (anh Nhật: "Thêm menu Phòng tập giảng"): thêm MỘT LẦN mục "Phòng tập giảng" (/phong-tap-giang/) vào menu "Ôn thi"
 * của Primary Menu, ngay sau "Đề thi thử tự luận" (không có thì sau mục cuối nhóm luyện tập). Dấu ở option cvc_nav_mig_tap_giang
 * -> sửa / xoá sau đó trong Giao diện → Menu, code không tự thêm lại.
 */
add_action( 'init', 'cvc_nav_add_tap_giang_once', 31 );
function cvc_nav_add_tap_giang_once(): void {
	if ( false !== get_option( 'cvc_nav_mig_tap_giang', false ) || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( ! add_option( 'cvc_nav_mig_tap_giang', array( 'status' => 'running', 'at' => gmdate( 'c' ) ), '', true ) ) {
		return;
	}
	$done    = static function ( array $v ): void {
		update_option( 'cvc_nav_mig_tap_giang', $v + array( 'at' => gmdate( 'c' ) ), true );
		error_log( '[cvc-nav] mig tap_giang ' . wp_json_encode( $v ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	};
	$menu_id = (int) ( get_nav_menu_locations()['primary'] ?? 0 );
	$items   = $menu_id > 0 ? wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) ) : array();
	if ( ! is_array( $items ) || ! $items ) {
		$done( array( 'status' => 'no_menu' ) );
		return;
	}
	$path = static fn ( string $u ) => untrailingslashit( (string) wp_parse_url( $u, PHP_URL_PATH ) );
	$top  = null;
	foreach ( $items as $it ) {
		if ( '/phong-tap-giang' === $path( (string) $it->url ) ) {
			$done( array( 'status' => 'exists', 'item' => (int) $it->ID ) );
			return;
		}
		if ( 0 === (int) $it->menu_item_parent && 'Ôn thi' === trim( (string) $it->title ) ) {
			$top = $it;
		}
	}
	if ( null === $top ) {
		$done( array( 'status' => 'no_parent' ) );
		return;
	}
	$prev = null;
	foreach ( $items as $it ) {
		if ( (int) $it->menu_item_parent !== (int) $top->ID ) {
			continue;
		}
		if ( '/de-thi-thu-tu-luan' === $path( (string) $it->url ) ) {
			$prev = $it;
			break;
		}
		if ( in_array( 'nhom-luyen-tap', (array) $it->classes, true ) ) {
			$prev = $it;
		}
	}
	$group   = $prev ? array_values( array_intersect( (array) $prev->classes, array_keys( CVC_NAV_GROUPS ) ) ) : array();
	$classes = implode( ' ', array_merge( $group ?: array( 'nhom-luyen-tap' ), array( 'ico-tap-giang' ) ) );
	$pos     = $prev ? (int) $prev->menu_order + 1 : 0;
	if ( $pos > 0 ) {
		foreach ( $items as $it ) {
			if ( (int) $it->menu_order >= $pos ) {
				wp_update_post( array( 'ID' => (int) $it->ID, 'menu_order' => (int) $it->menu_order + 1 ) );
			}
		}
	}
	$id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'       => 'Phòng tập giảng',
			'menu-item-url'         => home_url( '/phong-tap-giang/' ),
			'menu-item-type'        => 'custom',
			'menu-item-status'      => 'publish',
			'menu-item-parent-id'   => (int) $top->ID,
			'menu-item-position'    => $pos,
			'menu-item-classes'     => $classes,
			'menu-item-attr-title'  => '',
			'menu-item-description' => 'Tập thi giảng vòng 2 theo đồng hồ, tự chấm, AI nhận xét',
		)
	);
	$done( is_wp_error( $id ) ? array( 'status' => 'error', 'error' => $id->get_error_message() ) : array( 'status' => 'added', 'item' => (int) $id, 'menu' => $menu_id, 'after' => $prev ? (int) $prev->ID : 0, 'classes' => $classes ) );
}


/**
 * 27/12/2026 (anh Nhật đồng ý): thêm MỘT LẦN mục "Phòng luyện phỏng vấn" (/phong-phong-van/) vào menu "Ôn thi",
 * ngay sau "Phòng tập giảng" (không có thì sau "Đề thi thử tự luận" / mục cuối nhóm luyện tập). Dấu ở option cvc_nav_mig_phong_van.
 */
add_action( 'init', 'cvc_nav_add_phong_van_once', 32 );
function cvc_nav_add_phong_van_once(): void {
	if ( false !== get_option( 'cvc_nav_mig_phong_van', false ) || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( ! add_option( 'cvc_nav_mig_phong_van', array( 'status' => 'running', 'at' => gmdate( 'c' ) ), '', true ) ) {
		return;
	}
	$done    = static function ( array $v ): void {
		update_option( 'cvc_nav_mig_phong_van', $v + array( 'at' => gmdate( 'c' ) ), true );
		error_log( '[cvc-nav] mig phong_van ' . wp_json_encode( $v ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	};
	$menu_id = (int) ( get_nav_menu_locations()['primary'] ?? 0 );
	$items   = $menu_id > 0 ? wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) ) : array();
	if ( ! is_array( $items ) || ! $items ) {
		$done( array( 'status' => 'no_menu' ) );
		return;
	}
	$path = static fn ( string $u ) => untrailingslashit( (string) wp_parse_url( $u, PHP_URL_PATH ) );
	$top  = null;
	foreach ( $items as $it ) {
		if ( '/phong-phong-van' === $path( (string) $it->url ) ) {
			$done( array( 'status' => 'exists', 'item' => (int) $it->ID ) );
			return;
		}
		if ( 0 === (int) $it->menu_item_parent && 'Ôn thi' === trim( (string) $it->title ) ) {
			$top = $it;
		}
	}
	if ( null === $top ) {
		$done( array( 'status' => 'no_parent' ) );
		return;
	}
	$prev = null;
	$alt  = null;
	foreach ( $items as $it ) {
		if ( (int) $it->menu_item_parent !== (int) $top->ID ) {
			continue;
		}
		$u = $path( (string) $it->url );
		if ( '/phong-tap-giang' === $u ) {
			$prev = $it;
			break;
		}
		if ( '/de-thi-thu-tu-luan' === $u || in_array( 'nhom-luyen-tap', (array) $it->classes, true ) ) {
			$alt = $it;
		}
	}
	$prev  ??= $alt;
	$group   = $prev ? array_values( array_intersect( (array) $prev->classes, array_keys( CVC_NAV_GROUPS ) ) ) : array();
	$classes = implode( ' ', array_merge( $group ?: array( 'nhom-luyen-tap' ), array( 'ico-phong-van' ) ) );
	$pos     = $prev ? (int) $prev->menu_order + 1 : 0;
	if ( $pos > 0 ) {
		foreach ( $items as $it ) {
			if ( (int) $it->menu_order >= $pos ) {
				wp_update_post( array( 'ID' => (int) $it->ID, 'menu_order' => (int) $it->menu_order + 1 ) );
			}
		}
	}
	$id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'       => 'Phòng luyện phỏng vấn',
			'menu-item-url'         => home_url( '/phong-phong-van/' ),
			'menu-item-type'        => 'custom',
			'menu-item-status'      => 'publish',
			'menu-item-parent-id'   => (int) $top->ID,
			'menu-item-position'    => $pos,
			'menu-item-classes'     => $classes,
			'menu-item-attr-title'  => '',
			'menu-item-description' => 'Bốc thăm câu hỏi phỏng vấn vòng 2, trả lời theo giờ, AI nhận xét',
		)
	);
	$done( is_wp_error( $id ) ? array( 'status' => 'error', 'error' => $id->get_error_message() ) : array( 'status' => 'added', 'item' => (int) $id, 'menu' => $menu_id, 'after' => $prev ? (int) $prev->ID : 0, 'classes' => $classes ) );
}


/**
 * 28/12/2026 (anh Nhật: "Thêm vào menu"): thêm MỘT LẦN mục cấp 1 "Gói ôn thi" (/goi-on-thi/) vào cuối Primary Menu,
 * để khách thấy bảng giá mà không phải chờ bị chặn đề. Icon lớp "icon-price", "Mô tả" = dòng gợi ý trên điện thoại.
 * Dấu ở option cvc_nav_mig_goi_on_thi -> sửa / xoá sau đó trong Giao diện → Menu, code không tự thêm lại.
 */
add_action( 'init', 'cvc_nav_add_goi_on_thi_once', 33 );
function cvc_nav_add_goi_on_thi_once(): void {
	if ( false !== get_option( 'cvc_nav_mig_goi_on_thi', false ) || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( ! add_option( 'cvc_nav_mig_goi_on_thi', array( 'status' => 'running', 'at' => gmdate( 'c' ) ), '', true ) ) {
		return;
	}
	$done    = static function ( array $v ): void {
		update_option( 'cvc_nav_mig_goi_on_thi', $v + array( 'at' => gmdate( 'c' ) ), true );
		error_log( '[cvc-nav] mig goi_on_thi ' . wp_json_encode( $v ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	};
	$menu_id = (int) ( get_nav_menu_locations()['primary'] ?? 0 );
	$items   = $menu_id > 0 ? wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) ) : array();
	if ( ! is_array( $items ) || ! $items ) {
		$done( array( 'status' => 'no_menu' ) );
		return;
	}
	$path = static fn ( string $u ) => untrailingslashit( (string) wp_parse_url( $u, PHP_URL_PATH ) );
	$max  = 0;
	foreach ( $items as $it ) {
		if ( 0 === (int) $it->menu_item_parent && '/goi-on-thi' === $path( (string) $it->url ) ) {
			$done( array( 'status' => 'exists', 'item' => (int) $it->ID ) );
			return;
		}
		$max = max( $max, (int) $it->menu_order );
	}
	$id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'       => 'Gói ôn thi',
			'menu-item-url'         => home_url( '/goi-on-thi/' ),
			'menu-item-type'        => 'custom',
			'menu-item-status'      => 'publish',
			'menu-item-parent-id'   => 0,
			'menu-item-position'    => $max + 1,
			'menu-item-classes'     => 'icon-price',
			'menu-item-attr-title'  => '',
			'menu-item-description' => 'Bảng giá và vé kỳ thi',
		)
	);
	$done( is_wp_error( $id ) ? array( 'status' => 'error', 'error' => $id->get_error_message() ) : array( 'status' => 'added', 'item' => (int) $id, 'menu' => $menu_id, 'position' => $max + 1 ) );
}
