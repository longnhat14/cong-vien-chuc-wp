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
function cvc_rd_pos_options( array $plan, array $books, array $rounds, string $current ): array {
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
		$out = array();
		foreach ( array_merge( $exact, $level ) as $b ) {
			$out[] = array( 'url' => cvc_document_url( (string) $b['slug'] ), 'text' => (string) ( $b['title'] ?? '' ), 'meta' => ! empty( $b['owned'] ) ? 'Đọc trọn' : 'Đọc thử miễn phí' );
		}
		return array_slice( $out, 0, 4 );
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
					$r2l[] = $link( cvc_essay_set_url( (string) $x['slug'] ), 'Đề luyện thi giảng ' . (int) $x['variant'], 'có hướng dẫn, biểu điểm' );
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
			$bk = $books_for( $lv, $title );
			if ( $bk ) {
				$g['books'] = array( 'head' => 'Sách của Tủ sách kỳ thi', 'links' => $bk );
			}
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
			if ( empty( $es['slug'] ) || (int) ( $es['variant'] ?? 1 ) > 3 ) {
				continue;
			}
			$tc = (string) ( $es['target_code'] ?? $es['slug'] );
			$lv = strtoupper( (string) ( $es['level'] ?? '' ) );
			$lv = isset( $label_lv[ $lv ] ) ? $lv : cvc_rd_level_of( (string) ( $es['target_title'] ?? '' ) );
			if ( ! isset( $seen[ $tc ] ) ) {
				$name        = str_starts_with( (string) ( $es['target_title'] ?? '' ), 'Dạy các môn' ) ? 'Các môn văn hóa (cơ bản)' : (string) preg_replace( '/^Môn\s+/u', '', (string) ( $es['target_title'] ?? '' ) );
				$seen[ $tc ] = count( $opts );
				$bk          = $books_for( $lv, $name );
				$opts[]      = array(
					'key'    => 'es-' . sanitize_title( $tc ),
					'label'  => trim( ( '' !== $lv ? $label_lv[ $lv ] . ' · ' : '' ) . $name ),
					'lv'     => $lv,
					'r2'     => '',
					'groups' => array_filter( array( 'r1' => array( 'head' => 'Đề thi thử tự luận', 'links' => array() ), 'books' => $bk ? array( 'head' => 'Sách của Tủ sách kỳ thi', 'links' => $bk ) : null ) ),
					'docs'   => array( 'r1' => cvc_rd_doc_links( (array) ( $plan['documents'] ?? array() ) ) ),
				);
			}
			$opts[ $seen[ $tc ] ]['groups']['r1']['links'][] = $link( cvc_essay_set_url( (string) $es['slug'] ), 'Đề số ' . (int) ( $es['variant'] ?? 1 ), 'đề + dàn ý + biểu điểm' );
		}
		foreach ( $opts as &$o ) {
			usort( $o['groups']['r1']['links'], static fn ( $a, $b ) => strcmp( $a['text'], $b['text'] ) );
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
			$bk = $books_for( $lv, (string) ( $p['title'] ?? '' ) );
			if ( $bk ) {
				$g['books'] = array( 'head' => 'Sách của Tủ sách kỳ thi', 'links' => $bk );
			}
			$opts[] = array( 'key' => 'r1-' . sanitize_title( (string) ( $p['key'] ?? $p['title'] ?? '' ) ), 'label' => $clean( (string) ( $p['title'] ?? '' ) ), 'lv' => $lv, 'r2' => '', 'groups' => $g, 'docs' => array( 'r1' => $r1_docs_for( '' !== $lv ? $lv : 'X' ) ) );
		}
	}
	// Thứ tự trong ô: vòng đang ôn trước.
	foreach ( $opts as &$o ) {
		$order       = 'r1' === $current ? array( 'r1', 'r2', 'books' ) : array( 'r2', 'r1', 'books' );
		$o['groups'] = array_replace( array_intersect_key( array_flip( $order ), $o['groups'] ), $o['groups'] );
	}
	unset( $o );
	return count( $opts ) >= 2 ? $opts : array();
}

/** Dòng giai đoạn + nút ôn chính (trong hero, dưới tên cơ quan). */
function cvc_rd_render_stageline( array $phase, bool $has_picker ): void {
	if ( '' === $phase['line'] ) {
		return;
	}
	$cur  = $phase['rounds'][ $phase['current'] ] ?? null;
	$tone = $phase['active'] ? ' is-live' : ' is-past';
	echo '<div class="rd-stage' . esc_attr( $tone ) . '">';
	echo '<p class="rd-stage-line"><span class="rd-stage-dot" aria-hidden="true"></span>' . esc_html( $phase['line'] ) . '</p>';
	if ( $phase['active'] && $cur ) {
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
	$heads = array( 'r1' => 'Vòng 1', 'r2' => 'Vòng 2', 'books' => 'Sách' );
	?>
	<section class="rd-card rd-pick" id="on-theo-vi-tri" aria-labelledby="rd-pick-h" data-rd-pick>
		<div class="rd-card-head"><h2 id="rd-pick-h"><span class="rd-ico" aria-hidden="true">◎</span>Ôn theo vị trí của bạn</h2></div>
		<div class="rd-card-body">
			<label class="rd-pick-l" for="rd-pick-sel">Bạn dự tuyển vị trí nào? <small class="rd-muted">Chọn một lần, trang nhớ lựa chọn của bạn.</small></label>
			<select id="rd-pick-sel" class="rd-pick-sel">
				<option value="">— Chọn vị trí —</option>
				<?php foreach ( $opts as $o ) : ?>
					<option value="<?php echo esc_attr( $o['key'] ); ?>" data-lv="<?php echo esc_attr( $o['lv'] ); ?>" data-r2="<?php echo esc_attr( $o['r2'] ); ?>"><?php echo esc_html( $o['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="rd-pick-empty rd-muted rd-small" data-rd-pick-empty>Sau khi chọn, đề luyện, sách và phạm vi ôn của đúng vị trí hiện ngay tại đây; các mục bên dưới cũng tự mở đúng phần của vị trí đó.</p>
			<?php foreach ( $opts as $o ) : ?>
				<div class="rd-pick-panel" data-rd-pick-panel="<?php echo esc_attr( $o['key'] ); ?>" hidden>
					<?php cvc_rd_render_today( $o, $phase ); ?>
					<?php foreach ( $o['groups'] as $gk => $g ) : ?>
						<?php
						if ( empty( $g['links'] ) ) {
							continue;
						}
						?>
						<div class="rd-pick-g<?php echo $gk === $phase['current'] ? ' is-cur' : ''; ?>">
							<p class="rd-pick-gh"><?php echo esc_html( (string) $g['head'] ); ?><?php echo $gk === $phase['current'] && $phase['active'] ? ' <span class="rd-tag is-ok">Đang ôn</span>' : ''; ?></p>
							<div class="rd-pick-links">
								<?php foreach ( $g['links'] as $l ) : ?>
									<a href="<?php echo esc_url( (string) $l['url'] ); ?>"><b><?php echo esc_html( (string) $l['text'] ); ?></b><?php echo '' !== (string) $l['meta'] ? '<small>' . esc_html( (string) $l['meta'] ) . '</small>' : ''; ?></a>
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

/**
 * In cột chính theo giai đoạn. $b: các khối đã dựng (pre, cur, opp, verify, overview, positions, r1, books, r1b, r2tp,
 * community, docs, timeline, diff, studyplan, rest). Không bỏ khối nào (giữ nội dung cho tìm kiếm); vòng đã thi chỉ thu gọn.
 */
function cvc_rd_print_column( array $b, array $phase, array $pick, array $plan, bool $is_open ): void {
	$g        = static fn ( string $k ): string => (string) ( $b[ $k ] ?? '' );
	$has      = static fn ( string $html, string $id ): bool => false !== strpos( $html, 'id="' . $id . '"' );
	$sp_is_r2 = ! empty( $plan['round_2'] );
	$groups   = array(
		'r1' => $g( 'r1' ) . $g( 'r1b' ) . $g( 'diff' ) . ( $sp_is_r2 ? '' : $g( 'studyplan' ) ),
		'r2' => ( $sp_is_r2 ? $g( 'studyplan' ) : '' ) . $g( 'r2tp' ),
	);
	$rounds   = (array) ( $phase['rounds'] ?? array() );
	$current  = (string) ( $phase['current'] ?? '' );
	$order    = 'r2' === $current ? array( 'r2', 'r1' ) : array( 'r1', 'r2' );

	ob_start();
	foreach ( $order as $k ) {
		$html = $groups[ $k ];
		if ( '' === trim( $html ) ) {
			continue;
		}
		$r = $rounds[ $k ] ?? null;
		if ( ! $r ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- khối đã escape khi dựng
			continue;
		}
		$is_cur = $k === $current;
		$name   = ucfirst( (string) $r['name'] );
		if ( ! empty( $r['past'] ) && ! $is_cur ) {
			echo '<details class="rd-round is-past" id="' . esc_attr( $r['anchor'] ) . '"><summary class="rd-round-h"><b>' . esc_html( $r['label'] ) . '</b><span>' . esc_html( $name . ' đã thi' . ( '' !== $r['when'] ? ' ' . $r['when'] : '' ) . ' · bấm để xem lại tài liệu' ) . '</span></summary><div class="rd-round-body">' . $html . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput
			continue;
		}
		$tag = $is_cur && ! empty( $phase['active'] ) ? '<span class="rd-tag is-ok">Đang ôn</span>' : ( ! empty( $r['past'] ) ? '<span class="rd-tag is-off">Đã thi</span>' : '' );
		$sub = ( 0 === mb_stripos( $r['label'], 'Ôn ' . $r['name'] ) || 'đề ôn tập' === $r['name'] ) && '' === $r['when'] ? '' : $name . ( '' !== $r['when'] ? ' · ' . $r['when'] : '' ); // "Ôn vòng 1" không lặp "Vòng 1"
		echo '<div class="rd-round' . ( $is_cur ? ' is-cur' : '' ) . '" id="' . esc_attr( $r['anchor'] ) . '"><p class="rd-round-h"><b>' . esc_html( $r['label'] ) . '</b>' . ( '' !== $sub ? '<span>' . esc_html( $sub ) . '</span>' : '' ) . $tag . '</p>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	$study = (string) ob_get_clean();
	ob_start();
	cvc_rd_render_pos_picker( $pick, $phase );
	$picker = (string) ob_get_clean();

	$study_first = ! $is_open && ! empty( $phase['active'] );
	$parts       = $study_first
		? array( $g( 'cur' ), $picker, $study, $g( 'books' ), $g( 'timeline' ), $g( 'positions' ), $g( 'opp' ), $g( 'overview' ), $g( 'verify' ), $g( 'docs' ), $g( 'rest' ), $g( 'community' ) )
		: array( $g( 'cur' ), $g( 'opp' ), $g( 'verify' ), $g( 'overview' ), $g( 'positions' ), $picker, $study, $g( 'books' ), $g( 'docs' ), $g( 'timeline' ), $g( 'rest' ), $g( 'community' ) );

	// Menu dính: chỉ mục có trên trang.
	$nav = array();
	foreach ( $order as $k ) {
		if ( isset( $rounds[ $k ] ) && '' !== trim( $groups[ $k ] ) ) {
			$nav[] = array( $rounds[ $k ]['anchor'], $rounds[ $k ]['label'] );
		}
	}
	if ( $has( $g( 'books' ), 'tu-sach' ) ) {
		$nav[] = array( 'tu-sach', 'Tủ sách' );
	}
	$tl = $g( 'timeline' );
	if ( $has( $tl, 'van-ban-dot' ) ) {
		$nav[] = array( 'van-ban-dot', 'Lịch và thông báo' );
	}
	if ( $has( $g( 'positions' ), 'vi-tri' ) ) {
		$nav[] = array( 'vi-tri', 'Vị trí, chỉ tiêu' );
	}
	if ( $has( $g( 'docs' ), 'noi-dung-van-ban' ) ) {
		$nav[] = array( 'noi-dung-van-ban', 'Văn bản gốc' );
	} elseif ( $has( $g( 'docs' ), 'tai-lieu' ) ) {
		$nav[] = array( 'tai-lieu', 'Văn bản gốc' );
	}
	if ( ! $study_first ) {
		// Tin đang nhận hồ sơ: vị trí và văn bản gốc lên trước.
		usort( $nav, static fn ( $a, $c ) => (int) in_array( $c[0], array( 'vi-tri', 'noi-dung-van-ban', 'tai-lieu' ), true ) <=> (int) in_array( $a[0], array( 'vi-tri', 'noi-dung-van-ban', 'tai-lieu' ), true ) );
	}

	// Đóng .rd-col/.rd-layout mở trong 'pre' do template giữ nguyên; menu dính đứng trước bố cục 2 cột.
	$pre = $g( 'pre' );
	ob_start();
	cvc_rd_render_jumpnav( $nav );
	$jump = (string) ob_get_clean();
	echo $jump . $pre . implode( '', $parts ); // phpcs:ignore WordPress.Security.EscapeOutput -- các khối đã escape khi dựng
}
