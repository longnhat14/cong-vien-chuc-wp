<?php
/**
 * 26/12/2026: sắp lại trang tin tuyển dụng cho dễ tìm phần ôn (anh Nhật duyệt cho mọi tin).
 *  - Dòng giai đoạn dưới tiêu đề + nút ôn chính theo vòng đang thi.
 *  - Menu dính đầu trang (chỉ hiện mục trang có).
 *  - Chọn vị trí một lần: gom đề, sách, phạm vi ôn của đúng vị trí vào một ô.
 *  - Giai đoạn tính từ dữ liệu thật: study_plan (vòng 1 / vòng 2), exam_format.exam_dates, details.schedule (kế hoạch trong thông báo).
 *    Không biết ngày thi thì không coi vòng nào là "đã qua".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Cấp học từ tên vị trí / mã mục: MN, TH, THCS, THPT hoặc ''. */
function cvc_rd_level_of( string $text ): string {
	$t = mb_strtolower( $text );
	if ( preg_match( '/^\s*(mn|th|thcs|thpt)(?:[.\s_-]|$)/u', $t, $m ) ) {
		return strtoupper( $m[1] );
	}
	if ( preg_match( '/mầm non|mẫu giáo|nhà trẻ/u', $t ) ) {
		return 'MN';
	}
	if ( preg_match( '/trung học cơ sở|\bthcs\b/u', $t ) ) {
		return 'THCS';
	}
	if ( preg_match( '/trung học phổ thông|\bthpt\b/u', $t ) ) {
		return 'THPT';
	}
	if ( preg_match( '/tiểu học/u', $t ) ) {
		return 'TH';
	}
	return '';
}

/** Vòng của một nhãn ngày thi ("Vòng 1", "Thi vòng 2"...). */
function cvc_rd_round_of_label( string $label ): int {
	return preg_match( '/vòng\s*(2|ii)\b/iu', $label ) ? 2 : 1;
}

/**
 * Ngày thi theo vòng: [1 => [Y-m-d...], 2 => [...]], 'src' => 'syllabus'|'plan'|''.
 * Ưu tiên ngày trong danh mục ôn tập (exam_dates); không có thì lấy mục "Lịch trình" của thông báo
 * khi dòng ghi rõ "vòng 1 / vòng 2" và ngày đủ dd/mm/yyyy.
 */
function cvc_rd_round_dates( array $plan, array $details ): array {
	$out = array( 1 => array(), 2 => array(), 'src' => '' );
	foreach ( (array) ( $plan['exam_format']['exam_dates'] ?? array() ) as $d ) {
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', (string) ( $d['date'] ?? '' ), $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			$out[ cvc_rd_round_of_label( (string) ( $d['label'] ?? '' ) ) ][] = $m[1] . '-' . $m[2] . '-' . $m[3];
			$out['src'] = 'syllabus';
		}
	}
	if ( '' !== $out['src'] ) {
		return $out;
	}
	foreach ( (array) ( $details['schedule'] ?? array() ) as $x ) {
		if ( ! is_array( $x ) ) {
			continue;
		}
		$ev   = (string) ( $x['event'] ?? '' );
		$time = (string) ( $x['time'] ?? '' );
		// Chỉ dòng chính là buổi thi ("Thi vòng 1…", "Tổ chức thi vòng 2…"), bỏ dòng chuẩn bị / lập danh sách.
		if ( ! preg_match( '/^\s*(?:tổ chức\s+)?(?:thi|kiểm tra|phỏng vấn|sát hạch)\s+vòng\s*(1|2|i|ii)\b/iu', $ev, $m ) ) {
			continue;
		}
		$round = in_array( mb_strtolower( $m[1] ), array( '2', 'ii' ), true ) ? 2 : 1;
		// "27/12/2026", "02–04/01/2027", "02, 03 và 04/01/2027".
		if ( ! preg_match_all( '/(?:(\d{1,2})\s*(?:[–\-,]|và|đến)\s*)?(\d{1,2})\/(\d{1,2})\/(\d{4})/u', $time, $mm, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $mm as $g ) {
			foreach ( array_filter( array( $g[1], $g[2] ), 'strlen' ) as $day ) {
				if ( checkdate( (int) $g[3], (int) $day, (int) $g[4] ) ) {
					$out[ $round ][] = sprintf( '%04d-%02d-%02d', (int) $g[4], (int) $g[3], (int) $day );
				}
			}
		}
		$out['src'] = $out[ $round ] ? 'plan' : $out['src'];
	}
	return $out;
}

/** "27/12/2026" hoặc "02 – 04/01/2027". */
function cvc_rd_dates_text( array $ymd ): string {
	$ymd = array_values( array_unique( $ymd ) );
	sort( $ymd );
	if ( ! $ymd ) {
		return '';
	}
	$f = static fn ( string $d ): array => array( substr( $d, 8, 2 ), substr( $d, 5, 2 ), substr( $d, 0, 4 ) ); // [d, m, Y]
	$a = $f( $ymd[0] );
	$b = $f( (string) end( $ymd ) );
	if ( $a === $b ) {
		return implode( '/', $a );
	}
	return $a[1] . $a[2] === $b[1] . $b[2] ? $a[0] . ' – ' . implode( '/', $b ) : $a[0] . '/' . $a[1] . ' – ' . implode( '/', $b );
}

/**
 * Giai đoạn ôn thi của tin.
 *
 * @param array $c plan, details, is_open, in_progress, status, deadline, has_r1 (bool), r1_essay (bool), r1_kind (string), r2_tp (bool).
 * @return array{current:string, active:bool, line:string, rounds:array<string,array>}
 */
function cvc_rd_phase( array $c ): array {
	$plan  = (array) ( $c['plan'] ?? array() );
	$today = wp_date( 'Y-m-d' );
	$dates = cvc_rd_round_dates( $plan, (array) ( $c['details'] ?? array() ) );
	$r2    = array_values( array_filter( (array) ( $plan['round_2'] ?? array() ), 'is_array' ) );
	$info  = (array) ( $plan['round_2_info'] ?? array() );
	$prac  = is_array( $info['practice'] ?? null ) ? $info['practice'] : array();
	$is_tg = ! empty( $prac ) || 'thuc_hanh' === ( $info['kind'] ?? '' );

	$rounds = array();
	if ( ! empty( $c['has_r1'] ) ) {
		$essay = ! empty( $c['r1_essay'] );
		$kind  = (string) ( $c['r1_kind'] ?? '' );
		// Chỉ có đề ôn tập chung (chưa có danh mục, chưa có đề riêng; VD tin hợp đồng): không gọi là "vòng 1".
		$gen_only     = ! empty( $c['r1_gen_only'] ) && ! $essay && empty( $r2 ) && empty( $c['r2_tp'] );
		$rounds['r1'] = array(
			'key'    => 'r1',
			'anchor' => 'on-vong-1',
			'label'  => $essay ? 'Ôn thi viết' : ( $gen_only ? 'Ôn tập' : 'Ôn vòng 1' ),
			'name'   => $essay ? ( '' !== $kind ? $kind : 'thi viết tự luận' ) : ( $gen_only ? 'đề ôn tập' : 'vòng 1' . ( empty( $r2 ) && empty( $c['r2_tp'] ) ? '' : ' (trắc nghiệm)' ) ),
			'dates'  => $dates[1],
		);
	}
	if ( $r2 || ! empty( $c['r2_tp'] ) ) {
		$rounds['r2'] = array(
			'key'    => 'r2',
			'anchor' => 'on-vong-2',
			'label'  => 'Ôn vòng 2',
			'name'   => 'vòng 2 ' . ( $is_tg || ( ! $r2 && ! empty( $c['r2_tp'] ) ) ? 'thi giảng' : 'nghiệp vụ chuyên ngành' ),
			'dates'  => $dates[2],
			'held'   => ! empty( $prac['held'] ),
		);
	}
	foreach ( $rounds as $k => $r ) {
		$d                        = $r['dates'];
		$rounds[ $k ]['past']     = ! empty( $r['held'] ) || ( $d && max( $d ) < $today );
		$rounds[ $k ]['upcoming'] = $d && max( $d ) >= $today;
		$rounds[ $k ]['when']     = cvc_rd_dates_text( $d );
	}

	// Vòng đang ôn: vòng 2 khi đã có tài liệu vòng 2 và vòng 1 không còn ở phía trước; ngược lại vòng 1.
	$current = '';
	// Chỉ có Phòng tập giảng (chưa có danh mục vòng 2) thì vòng 2 chỉ lên trước khi vòng 1 đã thi.
	$r1_gone = ! isset( $rounds['r1'] ) || ! empty( $rounds['r1']['past'] );
	if ( isset( $rounds['r2'] ) && empty( $rounds['r2']['past'] ) && ( $r1_gone || ( $r2 && empty( $rounds['r1']['upcoming'] ) ) ) ) {
		$current = 'r2';
	} elseif ( isset( $rounds['r1'] ) && empty( $rounds['r1']['past'] ) ) {
		$current = 'r1';
	} elseif ( isset( $rounds['r2'] ) && empty( $rounds['r2']['past'] ) ) {
		$current = 'r2';
	}

	// Còn liên quan tới người đã nộp hồ sơ: có vòng chưa qua và (biết ngày thi sắp tới, hoặc tin chưa quá cũ).
	$deadline = (string) ( $c['deadline'] ?? '' );
	$recent   = ! empty( $c['is_open'] ) || ! empty( $c['in_progress'] ) || ( '' !== $deadline && strtotime( $deadline ) >= strtotime( $today . ' -150 days' ) );
	$upcoming = (bool) array_filter( $rounds, static fn ( $r ) => ! empty( $r['upcoming'] ) );
	$active   = '' !== $current && ( $upcoming || $recent );

	$line = '';
	if ( $active && ! empty( $c['is_open'] ) && ! $upcoming ) {
		$line = ''; // tin đang nhận hồ sơ, chưa biết ngày thi: nhãn "Đang nhận hồ sơ" đã đủ
	} elseif ( $active ) {
		$cur  = $rounds[ $current ];
		if ( ! empty( $cur['upcoming'] ) ) {
			$line = 'Sắp thi ' . $cur['name'] . ' · ' . $cur['when'];
		} elseif ( 'r2' === $current && isset( $rounds['r1'] ) && empty( $rounds['r1']['past'] ) ) {
			$line = 'Đã có tài liệu ôn ' . $cur['name'];
		} else {
			$line = ( 'r2' === $current ? 'Đang ở ' : 'Đang ôn ' ) . $cur['name'];
		}
		foreach ( $rounds as $k => $r ) {
			if ( $k === $current ) {
				continue;
			}
			if ( ! empty( $r['past'] ) ) {
				$line .= ' · ' . ucfirst( $r['name'] ) . ' đã thi' . ( '' !== $r['when'] ? ' ' . $r['when'] : '' );
			} elseif ( ! empty( $r['upcoming'] ) ) {
				$line .= ' · ' . ucfirst( $r['name'] ) . ': ' . $r['when'];
			} elseif ( 'r1' === $k ) {
				$line .= ' · Vẫn ôn ' . $r['name'] . ' ở dưới';
			}
		}
		if ( 'plan' === $dates['src'] && ( $dates[1] || $dates[2] ) ) {
			$line .= ' (ngày theo kế hoạch trong thông báo)';
		}
	} elseif ( $rounds && array_filter( $rounds, static fn ( $r ) => ! empty( $r['past'] ) ) && ! array_filter( $rounds, static fn ( $r ) => empty( $r['past'] ) ) ) {
		$line = 'Các vòng thi đã diễn ra · tài liệu ôn được giữ lại để tham khảo';
	}

	return array(
		'current' => $current,
		'active'  => $active,
		'line'    => $line,
		'rounds'  => $rounds,
		'dates'   => $dates,
	);
}

/** Văn bản có toàn văn trên site -> [ {u, t} ] cho "Hôm nay ôn gì". */
function cvc_rd_doc_links( array $docs ): array {
	$out  = array();
	$seen = array();
	foreach ( $docs as $d ) {
		if ( ! is_array( $d ) || empty( $d['slug'] ) || ! empty( $d['expired'] ) || ! function_exists( 'cvc_legal_document_url' ) ) {
			continue;
		}
		$u = cvc_legal_document_url( (string) $d['slug'] );
		if ( isset( $seen[ $u ] ) ) {
			continue;
		}
		$seen[ $u ] = true;
		$num        = trim( (string) ( $d['number'] ?? '' ) );
		$title      = trim( (string) ( $d['title'] ?? '' ) );
		$out[]      = array( 'u' => $u, 't' => '' !== $num && false === mb_strpos( $title, $num ) ? $num . ' – ' . mb_strimwidth( $title, 0, 90, '…' ) : mb_strimwidth( $title, 0, 110, '…' ) );
	}
	return array_slice( $out, 0, 60 );
}

/**
 * Lựa chọn vị trí cho ô "Ôn theo vị trí của bạn" + nội dung gom theo vị trí.
 * Nguồn vị trí: vòng 2 (chi tiết nhất) > đề tự luận theo vị trí > tài liệu bổ sung vòng 1 theo cấp học.
 *
 * @return array<int, array{key:string,label:string,lv:string,r2:string,groups:array<string,array>}>
 */
function cvc_rd_pos_options( array $plan, array $books, array $rounds, string $current, array $guides = array() ): array {
	$label_lv = array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'THCS', 'THPT' => 'THPT' );
	$clean    = static fn ( string $s ): string => trim( (string) preg_replace( '/\s*\(mã số[^)]*\)/iu', '', $s ) );
	$link     = static fn ( string $url, string $text, string $meta = '' ): array => array( 'url' => $url, 'text' => $text, 'meta' => $meta );

	// Vòng 1 theo cấp học.
	$r1_by_lv = array();
	$r1_pos   = array_values( array_filter( (array) ( $plan['round_1']['positions'] ?? array() ), 'is_array' ) );
	foreach ( $r1_pos as $p ) {
		$lv    = cvc_rd_level_of( (string) ( $p['title'] ?? '' ) . ' ' . (string) ( $p['key'] ?? '' ) );
		$links = array();
		$bl    = array_column( array_filter( (array) ( $p['banks'] ?? array() ), 'is_array' ), 'label', 'bank' );
		foreach ( (array) ( $p['full_exams'] ?? array() ) as $e ) {
			if ( ! empty( $e['slug'] ) && function_exists( 'cvc_exam_url' ) ) {
				$bk      = count( $bl ) > 1 ? (string) ( $bl[ (string) ( $e['bank'] ?? '' ) ] ?? '' ) : '';
				$links[] = $link( cvc_exam_url( (string) $e['slug'] ), 'Thi thử 2 phần' . ( '' !== $bk ? ' · ' . $bk : '' ) . ( preg_match( '/\(Đề (\d+)\)/u', (string) ( $e['title'] ?? '' ), $m ) ? ' – Đề ' . $m[1] : '' ), (int) ( $e['total_questions'] ?? 0 ) . ' câu' );
			}
		}
		foreach ( (array) ( $p['exams'] ?? array() ) as $e ) {
			if ( ! empty( $e['slug'] ) && function_exists( 'cvc_exam_url' ) ) {
				$links[] = $link( cvc_exam_url( (string) $e['slug'] ), 'Phần I' . ( preg_match( '/\(Đề (\d+)\)/u', (string) ( $e['title'] ?? '' ), $m ) ? ' – Đề ' . $m[1] : '' ), (int) ( $e['total_questions'] ?? 0 ) . ' câu' );
			}
		}
		$r1_by_lv[ '' !== $lv ? $lv : 'X' ] = array( 'title' => $clean( (string) ( $p['title'] ?? '' ) ), 'links' => $links, 'docs' => cvc_rd_doc_links( (array) ( $p['documents'] ?? array() ) ) );
	}
	if ( ! $r1_pos ) {
		$gen = array();
		foreach ( array_merge( (array) ( $plan['full_exams'] ?? array() ), (array) ( $plan['round_1']['exams'] ?? array() ) ) as $e ) {
			if ( ! empty( $e['slug'] ) && function_exists( 'cvc_exam_url' ) && count( $gen ) < 6 ) {
				$gen[] = $link( cvc_exam_url( (string) $e['slug'] ), (string) preg_replace( '/\s·\s[^·]*$/u', '', (string) ( $e['title'] ?? '' ) ), (int) ( $e['total_questions'] ?? 0 ) . ' câu' );
			}
		}
		if ( $gen ) {
			$r1_by_lv['*'] = array( 'title' => '', 'links' => $gen );
		}
	}

	$r1_docs = cvc_rd_doc_links( (array) ( $plan['round_1']['documents'] ?? array() ) );
	$r1_docs_for = static function ( string $lv ) use ( $r1_by_lv, $r1_docs ): array {
		$own = (array) ( $r1_by_lv[ $lv ]['docs'] ?? array() );
		return $own ? array_merge( $own, $r1_docs ) : $r1_docs;
	};

	// 02/01/2027 (anh Nhật): điểm từng phần của bài thi (đề cương) – "Sách cho vị trí của bạn" ghi mỗi cuốn gánh bao nhiêu điểm.
	$pts_cm = 0;
	$pts_nv = 0;
	if ( empty( $plan['round_2_info']['parts_reference'] ) ) {
		foreach ( (array) ( $plan['round_2_info']['parts'] ?? array() ) as $pp ) {
			$pp = (array) $pp;
			if ( preg_match( '/chuyên môn/iu', (string) ( $pp['name'] ?? '' ) ) ) {
				$pts_cm += (int) ( $pp['points'] ?? 0 );
			} else {
				$pts_nv += (int) ( $pp['points'] ?? 0 );
			}
		}
	}
	// Sách theo cấp học / môn.
	$books_for = static function ( string $lv, string $name ) use ( $books ): array {
		$slug_name = sanitize_title( $name );
		$pref      = array( 'MN' => 'mam-non', 'TH' => 'tieu-hoc', 'THCS' => 'thcs', 'THPT' => 'thpt' )[ $lv ] ?? '';
		$exact     = array();
		$level     = array();
		foreach ( $books as $b ) {
			if ( empty( $b['slug'] ) ) {
				continue;
			}
			$sc = (string) ( $b['scope'] ?? '' );
			if ( '' === $sc || '' === $pref ) {
				$level[] = $b;
				continue;
			}
			if ( $sc === $pref ) {
				$level[] = $b;
			} elseif ( 0 === strpos( $sc, $pref . '-' ) ) {
				$suffix = substr( $sc, strlen( $pref ) + 1 );
				if ( '' !== $suffix && false !== strpos( $slug_name, $suffix ) ) {
					$exact[] = $b;
				}
			}
		}
		// 26/12/2026 (Claude): liệt kê ĐỦ sách của tin – sách đúng vị trí / cấp học trước (nhãn "Đúng vị trí"), rồi các cuốn còn lại; kèm bìa, giá.
		$fit  = array_merge( $exact, $level );
		$ids  = array_map( static fn ( $b ) => (string) $b['slug'], $fit );
		$rest = array_values( array_filter( $books, static fn ( $b ) => ! empty( $b['slug'] ) && ! in_array( (string) $b['slug'], $ids, true ) ) );
		$out  = array();
		foreach ( array_merge( $fit, $rest ) as $i => $b ) {
			$price = (int) ( $b['quote']['final'] ?? 0 );
			$out[] = array(
				'url'   => cvc_document_url( (string) $b['slug'] ),
				'text'  => (string) ( $b['title'] ?? '' ),
				'meta'  => ! empty( $b['owned'] ) ? 'Đã có – đọc trọn' : ( ( $price > 0 ? number_format( $price, 0, ',', '.' ) . ' ₫ · ' : '' ) . 'đọc thử miễn phí' ),
				'kind'  => 'book',
				'thumb' => (string) ( $b['thumb'] ?? '' ),
				'fit'   => $i < count( $fit ),
				'pages' => (int) ( $b['page_count'] ?? 0 ),
				'scope' => (string) ( $b['scope'] ?? '' ),
			);
		}
		return $out;
	};

	// 02/01/2027 (anh Nhật, tin Quảng Ngãi): 2 khối sách – "Sách cho vị trí của bạn" (chuyên môn của vị trí: sổ tay riêng / cẩm nang vị trí
	// + sổ tay nghiệp vụ & tình huống chung của cấp) và "Sách cùng kỳ thi này" (các cuốn còn lại). Cẩm nang nằm trong Vé vị trí, không bán riêng.
	$book_groups = static function ( array $bk, string $code, string $lv ) use ( $guides, $pts_cm, $pts_nv, $label_lv ): array {
		$mine = array();
		$more = array();
		foreach ( $bk as $b ) {
			if ( empty( $b['fit'] ) ) {
				$more[] = $b + array( 'fit' => false );
				continue;
			}
			$sc        = (string) ( $b['scope'] ?? '' );
			$b['part'] = in_array( $sc, array( 'tieu-hoc', 'thcs', 'thpt' ), true ) ? 'nv' : ( 'mam-non' === $sc ? 'all' : 'cm' ); // sổ tay cả cấp = nghiệp vụ & tình huống; mầm non = trọn 3 phần
			$mine[]    = $b;
		}
		foreach ( $guides as $gd ) {
			if ( '' !== $code && (string) ( $gd['target'] ?? '' ) === $code && ! empty( $gd['slug'] ) ) {
				array_unshift( $mine, array(
					'url'   => cvc_document_url( (string) $gd['slug'] ),
					'text'  => (string) ( $gd['title'] ?? '' ),
					'meta'  => ! empty( $gd['owned'] ) ? 'Đã có – đọc trọn' : 'Có trong Vé vị trí · đọc thử miễn phí',
					'kind'  => 'book',
					'thumb' => (string) ( $gd['thumb'] ?? '' ),
					'fit'   => true,
					'pages' => (int) ( $gd['page_count'] ?? 0 ),
					'part'  => 'cm',
				) );
			}
		}
		// Chuyên môn trước, nghiệp vụ & tình huống sau; nhãn điểm ở đầu dòng phụ.
		usort( $mine, static fn ( $a, $b ) => ( 'nv' === $a['part'] ? 1 : 0 ) <=> ( 'nv' === $b['part'] ? 1 : 0 ) );
		foreach ( $mine as &$m ) {
			$tag       = 'all' === $m['part'] ? 'Đủ các phần của bài thi' : ( 'cm' === $m['part'] ? 'Phần Chuyên môn' . ( $pts_cm ? ' ' . $pts_cm . ' điểm' : '' ) : 'Nghiệp vụ & tình huống' . ( $pts_nv ? ' ' . $pts_nv . ' điểm' : '' ) . ' · chung của cấp' );
			$m['meta'] = $tag . ' · ' . (string) $m['meta'];
		}
		unset( $m );
		$has_cm = (bool) array_filter( $mine, static fn ( $m ) => in_array( $m['part'], array( 'cm', 'all' ), true ) );
		$has_nv = (bool) array_filter( $mine, static fn ( $m ) => in_array( $m['part'], array( 'nv', 'all' ), true ) );
		$out    = array();
		if ( $mine ) {
			$full = $has_cm && $has_nv && $pts_cm && $pts_nv ? ' · đủ ' . ( $pts_cm + $pts_nv ) . ' điểm' : '';
			$out['books_mine'] = array( 'head' => 'Sách cho vị trí của bạn' . $full, 'links' => $mine );
		}
		if ( $more ) {
			$pref = array( 'MN' => 'mam-non', 'TH' => 'tieu-hoc', 'THCS' => 'thcs', 'THPT' => 'thpt' )[ $lv ] ?? '';
			usort( $more, static fn ( $a, $b ) => ( '' !== $pref && 0 === strpos( (string) ( $a['scope'] ?? '' ), $pref ) ? 0 : 1 ) <=> ( '' !== $pref && 0 === strpos( (string) ( $b['scope'] ?? '' ), $pref ) ? 0 : 1 ) ); // cùng cấp học trước
			$out['books_more'] = array( 'head' => 'Sách cùng kỳ thi này', 'links' => $more );
		}
		return $out;
	};

	$opts = array();
	$r2   = array_values( array_filter( (array) ( $plan['round_2'] ?? array() ), 'is_array' ) );
	if ( $r2 ) {
		foreach ( $r2 as $i => $sec ) {
			$id    = (string) ( $sec['id'] ?? $i );
			$title = trim( (string) ( $sec['title'] ?? '' ) );
			$lv    = cvc_rd_level_of( (string) ( $sec['code'] ?? '' ) );
			$lv    = '' !== $lv ? $lv : cvc_rd_level_of( $title );
			$g     = array();
			$r2l   = array();
			foreach ( (array) ( $sec['essay_sets'] ?? array() ) as $x ) {
				if ( ! empty( $x['slug'] ) && function_exists( 'cvc_essay_set_url' ) && (int) ( $x['variant'] ?? 0 ) <= 3 ) {
					$r2l[] = $link( cvc_essay_set_url( (string) $x['slug'] ), ( 'tu_luan' === (string) ( $plan['round_2_info']['kind'] ?? '' ) ? 'Đề luyện thi viết ' : 'Đề luyện thi giảng ' ) . (int) $x['variant'], 'có hướng dẫn, biểu điểm' );
				}
			}
			foreach ( (array) ( $sec['essay_more'] ?? array() ) as $x ) { // 26/12/2026 (Claude): đề 4+ chỉ trong phòng thi viết
				if ( ! empty( $x['slug'] ) && function_exists( 'cvc_ee_url' ) ) {
					$r2l[] = $link( cvc_ee_url( (string) $x['slug'] ), ( 'tu_luan' === (string) ( $plan['round_2_info']['kind'] ?? '' ) ? 'Đề luyện thi viết ' : 'Đề luyện thi giảng ' ) . (int) $x['variant'], 'làm trong phòng thi viết' ) + array( 'kind' => 'room', 'n' => (int) $x['variant'] );
				}
			}
			if ( ! empty( $sec['exam']['slug'] ) && function_exists( 'cvc_exam_url' ) ) {
				$r2l[] = $link( cvc_exam_url( (string) $sec['exam']['slug'] ), 'Đề thi thử vòng 2', (int) ( $sec['exam']['total_questions'] ?? 0 ) . ' câu' );
			}
			if ( ! empty( $sec['practice_key'] ) && function_exists( 'cvc_tp_url' ) ) {
				$r2l[] = $link( add_query_arg( 'vt', (int) ( $sec['id'] ?? 0 ), cvc_tp_url( (string) $sec['practice_key'] ) ), 'Bốc thăm và thi thử giảng', 'Phòng tập giảng' );
			}
			$r2l[]    = $link( '#on-vong-2', ! empty( $sec['scope_items'] ) ? 'Phạm vi ôn tập của vị trí (phụ lục)' : ( ! empty( $sec['lesson_count'] ) ? 'Danh sách ' . (int) $sec['lesson_count'] . ' bài bốc thăm' : 'Nội dung ôn vòng 2 của vị trí' ), 'mở trong trang' );
			$g['r2']  = array( 'head' => ucfirst( (string) ( $rounds['r2']['name'] ?? 'vòng 2' ) ) . ( ! empty( $rounds['r2']['when'] ) ? ' · ' . $rounds['r2']['when'] : '' ), 'links' => $r2l );
			$r1       = $r1_by_lv[ $lv ] ?? ( $r1_by_lv['*'] ?? null );
			if ( $r1 && $r1['links'] && isset( $rounds['r1'] ) ) {
				$g['r1'] = array( 'head' => ucfirst( (string) $rounds['r1']['name'] ) . ( '' !== $r1['title'] ? ' · ' . $r1['title'] : '' ) . ( ! empty( $rounds['r1']['when'] ) ? ' · ' . $rounds['r1']['when'] : '' ), 'links' => $r1['links'] );
			}
			$g = array_merge( $g, $book_groups( $books_for( $lv, $title ), (string) ( $sec['code'] ?? '' ), $lv ) );
			$opts[] = array(
				'key'    => 'r2-' . $id,
				'label'  => trim( ( '' !== $lv ? $label_lv[ $lv ] . ' · ' : '' ) . wp_trim_words( (string) preg_replace( '/^(MN|TH|THCS|THPT)\.?\d*\.?\s*/u', '', $title ), 16 ) ),
				'lv'     => $lv,
				'r2'     => $id,
				'groups' => $g,
				'docs'   => array( 'r1' => $r1_docs_for( $lv ), 'r2' => cvc_rd_doc_links( (array) ( $sec['documents'] ?? array() ) ) ),
			);
		}
	} elseif ( ! empty( $plan['essay'] ) ) {
		$seen = array();
		foreach ( (array) ( $plan['essay_sets'] ?? array() ) as $es ) {
			if ( empty( $es['slug'] ) ) { // 26/12/2026 (Claude): lấy đủ mọi đề (4+ dẫn vào phòng thi viết)
				continue;
			}
			$tc = (string) ( $es['target_code'] ?? $es['slug'] );
			$lv = strtoupper( (string) ( $es['level'] ?? '' ) );
			$lv = isset( $label_lv[ $lv ] ) ? $lv : cvc_rd_level_of( (string) ( $es['target_title'] ?? '' ) );
			if ( ! isset( $seen[ $tc ] ) ) {
				$name        = str_starts_with( (string) ( $es['target_title'] ?? '' ), 'Dạy các môn' ) ? 'Các môn văn hóa (cơ bản)' : (string) preg_replace( '/^Môn\s+/u', '', (string) ( $es['target_title'] ?? '' ) );
				$seen[ $tc ] = count( $opts );
				$opts[]      = array(
					'key'    => 'es-' . sanitize_title( $tc ),
					'label'  => trim( ( '' !== $lv ? $label_lv[ $lv ] . ' · ' : '' ) . $name ),
					'lv'     => $lv,
					'r2'     => '',
					'groups' => array_merge( array( 'r1' => array( 'head' => 'Đề thi thử tự luận', 'links' => array() ) ), $book_groups( $books_for( $lv, $name ), $tc, $lv ) ),
					'docs'   => array( 'r1' => cvc_rd_doc_links( (array) ( $plan['documents'] ?? array() ) ) ),
				);
			}
			// 26/12/2026 (Claude): đủ mọi đề của vị trí – đề 1–3 có trang công khai, đề 4+ làm trong phòng thi viết.
			$ev = (int) ( $es['variant'] ?? 1 );
			$opts[ $seen[ $tc ] ]['groups']['r1']['links'][] = $ev <= 3 || ! function_exists( 'cvc_ee_url' )
				? $link( cvc_essay_set_url( (string) $es['slug'] ), 'Đề số ' . $ev, 'đề + dàn ý + biểu điểm' ) + array( 'kind' => 'essay', 'n' => $ev )
				: $link( cvc_ee_url( (string) $es['slug'] ), 'Đề số ' . $ev, 'làm trong phòng thi viết' ) + array( 'kind' => 'room', 'n' => $ev );
		}
		foreach ( $opts as &$o ) {
			usort( $o['groups']['r1']['links'], static fn ( $a, $b ) => strnatcmp( $a['text'], $b['text'] ) ); // Đề số 2 trước Đề số 10
			$o['groups']['r1']['links'][] = $link( '#danh-muc-on-tap', 'Nội dung ôn theo đề cương / khung', 'mở trong trang' );
		}
		unset( $o );
	} elseif ( count( $r1_pos ) > 1 ) {
		foreach ( $r1_pos as $p ) {
			$lv = cvc_rd_level_of( (string) ( $p['title'] ?? '' ) . ' ' . (string) ( $p['key'] ?? '' ) );
			$r1 = $r1_by_lv[ '' !== $lv ? $lv : 'X' ] ?? null;
			$g  = array();
			if ( $r1 && $r1['links'] ) {
				$g['r1'] = array( 'head' => ucfirst( (string) ( $rounds['r1']['name'] ?? 'vòng 1' ) ) . ( ! empty( $rounds['r1']['when'] ) ? ' · ' . $rounds['r1']['when'] : '' ), 'links' => array_merge( $r1['links'], array( $link( '#danh-muc-on-tap', 'Văn bản trong danh mục của vị trí', 'mở trong trang' ) ) ) );
			}
			$g  = array_merge( $g, $book_groups( $books_for( $lv, (string) ( $p['title'] ?? '' ) ), '', $lv ) );
			$opts[] = array( 'key' => 'r1-' . sanitize_title( (string) ( $p['key'] ?? $p['title'] ?? '' ) ), 'label' => $clean( (string) ( $p['title'] ?? '' ) ), 'lv' => $lv, 'r2' => '', 'groups' => $g, 'docs' => array( 'r1' => $r1_docs_for( '' !== $lv ? $lv : 'X' ) ) );
		}
	}
	// Thứ tự trong ô: vòng đang ôn trước.
	foreach ( $opts as &$o ) {
		$order       = 'r1' === $current ? array( 'r1', 'books_mine', 'r2', 'books_more' ) : array( 'r2', 'books_mine', 'r1', 'books_more' ); // 02/01/2027: sách của vị trí ngay sau vòng đang ôn
		$o['groups'] = array_replace( array_intersect_key( array_flip( $order ), $o['groups'] ), $o['groups'] );
	}
	unset( $o );
	return count( $opts ) >= 2 ? $opts : array();
}

/** Dòng giai đoạn + nút ôn chính (trong hero, dưới tên cơ quan). */
function cvc_rd_render_stageline( array $phase, bool $has_picker, bool $sel = false ): void {
	if ( '' === $phase['line'] ) {
		return;
	}
	$cur  = $phase['rounds'][ $phase['current'] ] ?? null;
	$tone = $phase['active'] ? ' is-live' : ' is-past';
	echo '<div class="rd-stage' . esc_attr( $tone ) . '">';
	echo '<p class="rd-stage-line"><span class="rd-stage-dot" aria-hidden="true"></span>' . esc_html( $phase['line'] ) . '</p>';
	if ( $phase['active'] && $cur && ! $sel ) { // 28/12/2026: tin xét tuyển không có nút "Ôn vòng …"
		echo '<p class="rd-stage-acts">';
		$label = $cur['label'] . ( $has_picker ? ' theo vị trí của tôi' : '' ) . ( 'r2' === $cur['key'] && false !== mb_strpos( (string) $cur['name'], 'thi giảng' ) && ! $has_picker ? ' (thi giảng)' : '' );
		echo '<a class="rd-btn is-gold" href="#' . esc_attr( $has_picker ? 'on-theo-vi-tri' : $cur['anchor'] ) . '" data-cvc-go="rd-stage-main">' . esc_html( $label ) . ' ↓</a>';
		foreach ( $phase['rounds'] as $k => $r ) {
			if ( $k !== $phase['current'] && empty( $r['past'] ) ) {
				echo '<a class="rd-btn is-ghost" href="#' . esc_attr( $r['anchor'] ) . '" data-cvc-go="rd-stage-other">' . esc_html( $r['label'] ) . '</a>';
			}
		}
		echo '</p>';
	}
	echo '</div>';
}

/** Menu dính: [ [anchor, label], ... ] – chỉ mục có trên trang. */
function cvc_rd_render_jumpnav( array $items ): void {
	$items = array_values( array_filter( $items, static fn ( $x ) => ! empty( $x[0] ) && ! empty( $x[1] ) ) );
	if ( count( $items ) < 2 ) {
		return;
	}
	echo '<nav class="rd-jump" aria-label="Mục lục trang tin" data-rd-jump><div class="rd-jump-in">';
	foreach ( $items as $i => $x ) {
		echo '<a href="#' . esc_attr( (string) $x[0] ) . '"' . ( 0 === $i ? ' class="is-main"' : '' ) . '>' . esc_html( (string) $x[1] ) . '</a>';
	}
	echo '</div></nav>';
}

/**
 * "Hôm nay ôn gì" trong ô vị trí: đếm ngược tới ngày thi của vòng đang ôn + việc của hôm nay
 * (đề của vị trí, văn bản trong danh mục). Không có ngày thi sắp tới thì không in. JS tính ngày còn lại và chọn việc.
 */
function cvc_rd_render_today( array $o, array $phase ): void {
	$cur = (string) ( $phase['current'] ?? '' );
	$r   = (array) ( $phase['rounds'][ $cur ] ?? array() );
	if ( empty( $phase['active'] ) || empty( $r['upcoming'] ) ) {
		return;
	}
	$today = wp_date( 'Y-m-d' );
	$next  = array_values( array_filter( (array) ( $r['dates'] ?? array() ), static fn ( $d ) => $d >= $today ) );
	sort( $next );
	if ( ! $next ) {
		return;
	}
	$tests = array();
	foreach ( (array) ( $o['groups'][ $cur ]['links'] ?? array() ) as $l ) {
		$u = (string) ( $l['url'] ?? '' );
		if ( '' !== $u && '#' !== $u[0] ) {
			$tests[] = array( 'u' => $u, 't' => (string) ( $l['text'] ?? '' ) );
		}
	}
	$docs = array_values( (array) ( $o['docs'][ $cur ] ?? array() ) );
	if ( ! $tests && ! $docs ) {
		return;
	}
	$data = array(
		'date'  => $next[0],
		'last'  => (string) end( $next ),
		'round' => (string) ( $r['name'] ?? '' ),
		'plan'  => 'plan' === ( $phase['dates']['src'] ?? '' ),
		'tests' => $tests,
		'docs'  => $docs,
	);
	echo '<div class="rd-today" data-rd-today="' . esc_attr( (string) wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '" hidden></div>';
}

/** Ô "Ôn theo vị trí của bạn": chọn một lần, hiện gọn đề, sách, phạm vi của đúng vị trí. */
function cvc_rd_render_pos_picker( array $opts, array $phase ): void {
	if ( ! $opts ) {
		return;
	}
	// 26/12/2026 (Claude): khung chọn vị trí nổi bật – chip vị trí theo cấp học (select vẫn giữ cho JS của Duet + trình đọc màn hình),
	// chọn xong: thu gọn thành dải "Vị trí của bạn", bảng đề hiện ngay dạng ô số có hiệu ứng (assets/js/recruitment-detail.js cuối file).
	$lv_name = array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'THCS', 'THPT' => 'THPT', '' => 'Vị trí khác' );
	$by_lv   = array();
	foreach ( $opts as $o ) {
		$by_lv[ (string) $o['lv'] ][] = $o;
	}
	uksort( $by_lv, static fn ( $a, $b ) => array_search( $a, array_keys( $lv_name ), true ) <=> array_search( $b, array_keys( $lv_name ), true ) );
	$short = static fn ( string $label ): string => trim( (string) preg_replace( '/^(Mầm non|Tiểu học|THCS|THPT)\s*·\s*/u', '', $label ) );
	$ico   = array( 'essay' => '✍', 'room' => '🔒', 'book' => '📘', 'anchor' => '↧', 'exam' => '✎' );
	?>
	<section class="rd-card rd-pick rd-pick2" id="on-theo-vi-tri" aria-labelledby="rd-pick-h" data-rd-pick>
		<div class="rd-pick2-head">
			<span class="rd-pick2-orb" aria-hidden="true">◎</span>
			<div>
				<h2 id="rd-pick-h">Ôn theo vị trí của bạn</h2>
				<p>Chọn vị trí dự tuyển – toàn bộ đề, phạm vi ôn và sách của đúng vị trí hiện ngay bên dưới.</p>
			</div>
		</div>
		<div class="rd-card-body">
			<div class="rd-pick2-me" data-rd-pick-me hidden title="Bấm để chọn vị trí khác">
				<span class="rd-pick2-me-ico" aria-hidden="true">◎</span>
				<span class="rd-pick2-me-main"><span class="rd-pick2-me-k">Vị trí của bạn · bấm để đổi</span><b data-rd-pick-me-t></b></span>
				<button type="button" class="rd-pick2-change" data-rd-pick-change>Đổi vị trí <span aria-hidden="true">▾</span></button>
			</div>
			<div class="rd-pick2-choose" data-rd-pick-choose>
				<?php if ( count( $by_lv ) > 1 ) : ?>
					<div class="rd-pick2-lvs" role="tablist" aria-label="Cấp học">
						<?php $i = 0; foreach ( $by_lv as $lv => $list ) : ?>
							<button type="button" role="tab" class="rd-pick2-lv<?php echo 0 === $i ? ' is-on' : ''; ?>" data-rd-pick-lv="<?php echo esc_attr( '' !== $lv ? $lv : 'X' ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>"><?php echo esc_html( $lv_name[ $lv ] ?? 'Khác' ); ?> <small><?php echo (int) count( $list ); ?></small></button>
						<?php $i++; endforeach; ?>
					</div>
				<?php endif; ?>
				<?php $i = 0; foreach ( $by_lv as $lv => $list ) : ?>
					<div class="rd-pick2-chips" data-rd-pick-chips="<?php echo esc_attr( '' !== $lv ? $lv : 'X' ); ?>"<?php echo 0 === $i ? '' : ' hidden'; ?>>
						<?php foreach ( $list as $k => $o ) : ?>
							<button type="button" class="rd-pick2-chip" data-rd-pick-v="<?php echo esc_attr( $o['key'] ); ?>" style="--i:<?php echo (int) $k; ?>"><?php echo esc_html( $short( (string) $o['label'] ) ); ?></button>
						<?php endforeach; ?>
					</div>
				<?php $i++; endforeach; ?>
				<label class="rd-pick-l rd-pick2-sr" for="rd-pick-sel">Hoặc chọn trong danh sách</label>
				<select id="rd-pick-sel" class="rd-pick-sel rd-pick2-sel">
					<option value="">— Chọn vị trí —</option>
					<?php foreach ( $opts as $o ) : ?>
						<option value="<?php echo esc_attr( $o['key'] ); ?>" data-lv="<?php echo esc_attr( $o['lv'] ); ?>" data-r2="<?php echo esc_attr( $o['r2'] ); ?>"><?php echo esc_html( $o['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<p class="rd-pick-empty rd-muted rd-small" data-rd-pick-empty>Trang nhớ lựa chọn của bạn cho lần sau; các mục bên dưới cũng tự mở đúng phần của vị trí.</p>
			<?php foreach ( $opts as $o ) : ?>
				<div class="rd-pick-panel" data-rd-pick-panel="<?php echo esc_attr( $o['key'] ); ?>" hidden>
					<?php cvc_rd_render_today( $o, $phase ); ?>
					<?php foreach ( $o['groups'] as $gk => $g ) : ?>
						<?php
						if ( empty( $g['links'] ) ) {
							continue;
						}
						$is_bk  = 0 === strpos( (string) $gk, 'books' ); // books_mine | books_more (02/01/2027)
						$n_exam = count( array_filter( (array) $g['links'], static fn ( $l ) => '#' !== substr( (string) $l['url'], 0, 1 ) && ! $is_bk ) );
						?>
						<div class="rd-pick-g<?php echo $gk === $phase['current'] ? ' is-cur' : ''; ?><?php echo $is_bk ? ' is-books' : ''; ?><?php echo 'books_mine' === $gk ? ' is-mine' : ''; ?>">
							<p class="rd-pick-gh"><?php echo esc_html( (string) $g['head'] ); ?><?php echo $is_bk ? ' <span class="rd-pick2-cnt">' . (int) count( (array) $g['links'] ) . ' cuốn</span>' : ( $n_exam > 1 ? ' <span class="rd-pick2-cnt">' . (int) $n_exam . ' đề</span>' : '' ); ?><?php echo $gk === $phase['current'] && $phase['active'] ? ' <span class="rd-tag is-ok">Đang ôn</span>' : ''; ?></p>
							<div class="rd-pick-links rd-pick2-tiles">
								<?php foreach ( array_values( $g['links'] ) as $li => $l ) : ?>
									<?php
									$url  = (string) $l['url'];
									$kind = (string) ( $l['kind'] ?? ( $is_bk ? 'book' : ( '#' === substr( $url, 0, 1 ) ? 'anchor' : 'exam' ) ) );
									$num  = (int) ( $l['n'] ?? ( preg_match( '/(?:Đề(?: số| luyện thi giảng)?)\s*(\d+)\b/u', (string) $l['text'], $m ) ? $m[1] : 0 ) );
									?>
									<?php if ( in_array( $kind, array( 'exam', 'essay', 'room' ), true ) ) : // 27/12/2026: đề dùng thẻ chung như mọi danh sách đề ?>
										<?php echo cvc_rd_exam_tile( $url, (string) $l['text'], (string) $l['meta'], $li, $kind, ! empty( $l['fit'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<?php else : ?>
									<a class="rd-pick2-tile is-<?php echo esc_attr( $kind ); ?><?php echo ! empty( $l['fit'] ) ? ' is-fit' : ''; ?>" href="<?php echo esc_url( $url ); ?>" style="--i:<?php echo (int) $li; ?>">
											<?php if ( 'book' === $kind ) : ?>
												<span class="rd-pick2-cover" aria-hidden="true"><?php if ( ! empty( $l['thumb'] ) ) : ?><img src="<?php echo esc_url( (string) $l['thumb'] ); ?>" alt="" width="60" height="85" loading="lazy" decoding="async"><?php else : ?><i>SỔ TAY<br>ÔN THI</i><?php endif; ?></span>
											<?php else : ?>
											<span class="rd-pick2-num" aria-hidden="true"><?php echo $num > 0 && in_array( $kind, array( 'essay', 'room', 'exam' ), true ) ? (int) $num : esc_html( $ico[ $kind ] ?? '•' ); ?></span>
											<?php endif; ?>
											<span class="rd-pick2-tx"><?php if ( ! empty( $l['fit'] ) ) : ?><em class="rd-pick2-fit">Đúng vị trí</em><?php endif; ?><b><?php echo esc_html( (string) $l['text'] ); ?></b><?php echo '' !== (string) $l['meta'] ? '<small>' . ( 'room' === $kind ? '🔒 ' : '' ) . esc_html( ( ! empty( $l['pages'] ) ? (int) $l['pages'] . ' trang · ' : '' ) . (string) $l['meta'] ) . '</small>' : ''; ?></span>
										</a>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

