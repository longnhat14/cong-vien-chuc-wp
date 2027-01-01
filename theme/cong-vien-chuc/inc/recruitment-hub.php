<?php
/**
 * 26/12/2026 – bố cục trang tin tuyển dụng cho MỌI tin (anh Nhật duyệt "áp mọi tin", kể cả tin mới sau này):
 * 4 tab trên cùng một địa chỉ (Tổng quan · Ôn thi · Tài liệu và sách · Thông báo gốc), mỗi thông tin, mỗi đề chỉ một lần,
 * chấm số đề cho vòng / vị trí / nhóm đề. Mọi nội dung vẫn nằm trong HTML (tab chỉ ẩn bằng JS).
 *
 * Số đề: chỉ đề đang công khai mà API trả về cho tin; mỗi đề tính một lần (theo slug). Đề ôn tập chung toàn site (GEN)
 * có thẻ và số riêng, không cộng vào số của vòng. Số lấy từ đúng danh sách đang in ra.
 *
 * @package cong-vien-chuc
 */

defined( 'ABSPATH' ) || exit;

/** Thẻ đề ôn tập chung: một thẻ, số đề, đường tới trang ôn thi chung (không liệt kê từng đề trên trang tin). */
function cvc_rd_gen_card( array $gen, string $type, bool $has_official ): string {
	$gen = array_values( array_filter( $gen, static fn ( $e ) => is_array( $e ) && ! empty( $e['slug'] ) ) );
	if ( ! $gen ) {
		return '';
	}
	$hub  = home_url( 'civil_servant' === $type ? '/on-thi-cong-chuc/' : '/on-thi-vien-chuc/' );
	$line = $has_official ? 'Để ôn rộng thêm sau khi làm đề bám sát danh mục ở trên. Không tính vào số đề của kỳ thi này.' : 'Hội đồng chưa công bố danh mục tài liệu ôn tập; khi có, trang thêm đề riêng theo danh mục. Không phải đề của Hội đồng.';
	return '<section class="rd-card rd-gencard" id="de-on-tap-chung" aria-labelledby="rd-gencard-h"><div class="rd-card-body"><p class="rd-gencard-h" id="rd-gencard-h"><span class="rd-ico" aria-hidden="true">✎</span>Đề ôn tập chung do Công Viên Chức biên soạn ' . cvc_rd_cnt( count( $gen ) ) . '</p><p class="rd-small rd-muted">' . esc_html( $line ) . '</p><p><a class="rd-btn is-ghost" href="' . esc_url( $hub ) . '" data-cvc-go="rd-gencard">Xem tất cả đề ôn tập chung →</a></p></div></section>';
}

/**
 * 26/12/2026 (anh Nhật duyệt "có đổi"): tiêu đề các phần theo từ khoá người ta tìm, dựng từ dữ liệu của chính tin.
 * Không tách trang; chỉ đặt tiêu đề H2/H3 và địa chỉ neo cố định cho từng tab, từng vòng.
 * Thể thức vòng 2 lấy từ dữ liệu (thi giảng / phỏng vấn / thực hành / thi viết); không có dữ liệu thì chỉ ghi "vòng 2".
 *
 * @return array{subj:string,r1:string,r1_id:string,r2:string,r2_id:string}
 */
function cvc_rd_kw( array $c ): array {
	$title = trim( (string) ( $c['title'] ?? '' ) );
	$subj  = (string) preg_replace( '/^\s*tuyển\s+dụng\s+/iu', '', $title, 1, $cut );
	$subj  = trim( (string) preg_replace( '/[\s,–-]*(?:năm\s*)?(?:19|20)\d{2}\s*$/u', '', $subj ) );
	if ( ! $cut || '' === $subj ) {
		$type = (string) ( $c['type'] ?? '' );
		$who  = 'civil_servant' === $type ? 'công chức' : ( preg_match( '/hợp đồng/iu', $title ) ? 'lao động hợp đồng' : 'viên chức' );
		$subj = trim( $who . ' ' . (string) ( $c['agency'] ?? '' ) );
	}
	$subj = '' !== $subj ? mb_strtolower( mb_substr( $subj, 0, 1 ) ) . mb_substr( $subj, 1 ) : $subj;

	$plan   = (array) ( $c['plan'] ?? array() );
	$phase  = (array) ( $c['phase'] ?? array() );
	$rounds = (array) ( $phase['rounds'] ?? array() );
	$hub    = (array) ( $c['hub'] ?? array() );
	$has_r2 = isset( $rounds['r2'] );

	// Vòng 1 / bài thi chính.
	$kind1 = (string) ( $plan['exam_format']['kind'] ?? '' );
	$label = (string) ( $plan['exam_format']['kind_label'] ?? '' );
	$mcq   = 'trac_nghiem' === $kind1;
	if ( ! $mcq && '' === $kind1 && $hub ) {
		$mcq = (bool) array_filter( (array) ( $hub['format'] ?? array() ), static fn ( $p ) => ! empty( $p['questions'] ) );
	}
	$r1 = '';
	$r1_id = '';
	if ( isset( $rounds['r1'] ) ) {
		if ( $mcq ) {
			$r1    = 'Đề ôn thi trắc nghiệm' . ( $has_r2 ? ' vòng 1' : '' ) . ' ' . $subj;
			$r1_id = 'on-trac-nghiem';
		} elseif ( in_array( $kind1, array( 'tu_luan', 'van_dap', 'thuc_hanh' ), true ) && '' !== $label ) {
			$r1    = 'Đề ôn ' . $label . ( $has_r2 ? ' vòng 1' : '' ) . ' ' . $subj;
			$r1_id = array( 'tu_luan' => 'on-thi-viet', 'van_dap' => 'on-van-dap', 'thuc_hanh' => 'on-thuc-hanh' )[ $kind1 ];
		} elseif ( $has_r2 ) {
			$r1 = 'Đề ôn thi vòng 1 ' . $subj;
		}
	}

	// Vòng 2: chỉ ghi thể thức khi dữ liệu nói rõ.
	$r2    = '';
	$r2_id = '';
	if ( $has_r2 ) {
		$info  = (array) ( $plan['round_2_info'] ?? array() );
		$kind2 = (string) ( $info['kind'] ?? '' );
		$word  = '';
		// Thi giảng: có kế hoạch tập giảng, hoặc vị trí vòng 2 gắn Phòng tập giảng, hoặc tin chỉ có Phòng tập giảng.
		$tp_sec = (bool) array_filter( (array) ( $plan['round_2'] ?? array() ), static fn ( $x ) => is_array( $x ) && ! empty( $x['practice_key'] ) );
		if ( ! empty( $info['practice'] ) || $tp_sec || ( empty( $plan['round_2'] ) && ! empty( $c['r2_tp'] ) ) ) {
			$word  = 'thi giảng';
			$r2_id = 'on-thi-giang';
		} elseif ( isset( array( 'tu_luan' => 1, 'van_dap' => 1, 'thuc_hanh' => 1 )[ $kind2 ] ) ) {
			$word  = array( 'tu_luan' => 'thi viết', 'van_dap' => 'phỏng vấn', 'thuc_hanh' => 'thực hành' )[ $kind2 ];
			$r2_id = array( 'tu_luan' => 'on-thi-viet-vong-2', 'van_dap' => 'on-phong-van', 'thuc_hanh' => 'on-thuc-hanh-vong-2' )[ $kind2 ];
		}
		$r2 = 'Ôn ' . ( '' !== $word ? $word : 'thi' ) . ' vòng 2 ' . $subj;
	}
	if ( $r1_id === $r2_id ) {
		$r2_id = '';
	}
	return array( 'subj' => $subj, 'r1' => $r1, 'r1_id' => $r1_id, 'r2' => $r2, 'r2_id' => $r2_id );
}

/** Tiêu đề từ khoá của một vòng (H3, kèm neo theo thể thức). */
function cvc_rd_kw_round( array $kw, string $rk ): string {
	$t  = (string) ( $kw[ $rk ] ?? '' );
	$id = (string) ( $kw[ $rk . '_id' ] ?? '' );
	return '' === $t ? '' : '<h3 class="rd-kw-h"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>' . esc_html( $t ) . '</h3>';
}

/** Khối ôn cũ theo vòng (tin chưa có cấu trúc đủ cho ô "Ôn thi theo vị trí": tin thi viết, tin chưa có danh mục). */
function cvc_rd_legacy_study( array $b, array $phase, array $plan, array $kw = array() ): string {
	$g        = static fn ( string $k ): string => (string) ( $b[ $k ] ?? '' );
	$sp_is_r2 = ! empty( $plan['round_2'] );
	$groups   = array(
		'r1' => $g( 'r1' ) . ( $sp_is_r2 ? '' : $g( 'studyplan' ) ),
		'r2' => ( $sp_is_r2 ? $g( 'studyplan' ) : '' ) . $g( 'r2tp' ),
	);
	$rounds   = (array) ( $phase['rounds'] ?? array() );
	$current  = (string) ( $phase['current'] ?? '' );
	$out      = '';
	foreach ( 'r2' === $current ? array( 'r2', 'r1' ) : array( 'r1', 'r2' ) as $k ) {
		$html = $groups[ $k ];
		if ( '' === trim( $html ) ) {
			continue;
		}
		$r = $rounds[ $k ] ?? null;
		if ( ! $r ) {
			$out .= $html;
			continue;
		}
		$name = ucfirst( (string) $r['name'] );
		if ( ! empty( $r['past'] ) && $k !== $current ) {
			$out .= '<details class="rd-round is-past" id="' . esc_attr( $r['anchor'] ) . '"><summary class="rd-round-h"><b>' . esc_html( $r['label'] ) . '</b><span>' . esc_html( $name . ' đã thi' . ( '' !== $r['when'] ? ' ' . $r['when'] : '' ) . ' · bấm để xem lại tài liệu' ) . '</span></summary><div class="rd-round-body">' . cvc_rd_kw_round( $kw, $k ) . $html . '</div></details>';
			continue;
		}
		$out .= '<div class="rd-round' . ( $k === $current ? ' is-cur' : '' ) . '" id="' . esc_attr( $r['anchor'] ) . '"><p class="rd-round-h"><b>' . esc_html( $r['label'] ) . '</b>' . ( '' !== $r['when'] ? '<span>' . esc_html( $name . ' · ' . $r['when'] ) . '</span>' : '' ) . '</p>' . cvc_rd_kw_round( $kw, $k ) . $html . '</div>';
	}
	return $out;
}

/** Một đề -> {u, t, m, k} (k = khóa đếm). */
function cvc_rd_hub_item( string $url, string $text, string $meta, string $key ): array {
	return array( 'u' => $url, 't' => $text, 'm' => $meta, 'k' => $key );
}

/** Kỳ của Phòng tập giảng ở chế độ bốc đề 3 câu (mode=sets, VD Khương Đình): mới liệt kê ô số đề tập giảng. */
function cvc_rd_tp_sets_mode( string $key ): bool {
	if ( '' === $key || ! function_exists( 'cvc_tp_data' ) ) {
		return false;
	}
	foreach ( (array) ( cvc_tp_data()['presets'] ?? array() ) as $p ) {
		if ( is_array( $p ) && (string) ( $p['key'] ?? '' ) === $key ) {
			return 'sets' === (string) ( $p['mode'] ?? '' );
		}
	}
	return false;
}

/** Số đề khác nhau trong các nhóm. */
function cvc_rd_hub_count( array ...$lists ): int {
	$seen = array();
	foreach ( $lists as $list ) {
		foreach ( $list as $it ) {
			$seen[ (string) ( $it['k'] ?? $it['u'] ?? '' ) ] = true;
		}
	}
	unset( $seen[''] );
	return count( $seen );
}

/**
 * Dữ liệu ô "Ôn thi" theo vị trí. Rỗng khi tin chưa có cấu trúc đủ (khi đó tab Ôn thi dùng các khối cũ).
 *
 * @return array{levels:array,shared:array,shared_docs:array,r2:array,opts:array,totals:array,format:array,source:string}|array{}
 */
function cvc_rd_hub_build( array $plan ): array {
	if ( ! function_exists( 'cvc_exam_url' ) ) {
		return array();
	}
	$r1     = (array) ( $plan['round_1'] ?? array() );
	$pos1   = array_values( array_filter( (array) ( $r1['positions'] ?? array() ), 'is_array' ) );
	$secs   = array_values( array_filter( (array) ( $plan['round_2'] ?? array() ), 'is_array' ) );
	if ( ! $pos1 && ! $secs ) {
		return array();
	}
	$lv_name = array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'THCS', 'THPT' => 'THPT' );
	$de_no   = static fn ( string $t ): string => preg_match( '/\(Đề (\d+)\)/u', $t, $m ) ? $m[1] : '';
	$q       = static fn ( array $e ): string => trim( ( ! empty( $e['total_questions'] ) ? (int) $e['total_questions'] . ' câu' : '' ) . ( ! empty( $e['duration_minutes'] ) ? ' · ' . (int) $e['duration_minutes'] . ' phút' : '' ) );
	$ex      = static function ( array $e, string $text ) use ( $q ): ?array {
		return empty( $e['slug'] ) ? null : cvc_rd_hub_item( cvc_exam_url( (string) $e['slug'] ), $text, $q( $e ), 'e:' . $e['slug'] );
	};

	// Dùng chung mọi vị trí: Phần I phần chung.
	$shared = array();
	foreach ( (array) ( $r1['exams'] ?? array() ) as $e ) {
		$n = $de_no( (string) ( $e['title'] ?? '' ) );
		if ( $it = $ex( (array) $e, 'Phần I – phần chung' . ( '' !== $n ? ' · Đề ' . $n : '' ) ) ) {
			$shared[] = $it;
		}
	}
	$shared_docs = function_exists( 'cvc_rd_doc_links' ) ? cvc_rd_doc_links( (array) ( $r1['documents'] ?? array() ) ) : array();

	// Phần II theo kho ngoại ngữ.
	$lang  = is_array( $plan['language'] ?? null ) ? $plan['language'] : array();
	$banks = array();
	foreach ( (array) ( $lang['banks'] ?? array() ) as $bk ) {
		if ( ! is_array( $bk ) || empty( $bk['bank'] ) ) {
			continue;
		}
		$items = array();
		foreach ( (array) ( $bk['exams'] ?? array() ) as $e ) {
			$n = $de_no( (string) ( $e['title'] ?? '' ) );
			if ( $it = $ex( (array) $e, (string) ( $bk['label'] ?? 'Ngoại ngữ' ) . ( '' !== $n ? ' · Đề ' . $n : '' ) ) ) {
				$items[] = $it;
			}
		}
		$banks[ (string) $bk['bank'] ] = array( 'label' => (string) ( $bk['label'] ?? '' ), 'items' => $items );
	}
	$lang_single = array();
	if ( ! $banks ) {
		foreach ( (array) ( $lang['exams'] ?? array() ) as $e ) {
			$n = $de_no( (string) ( $e['title'] ?? '' ) );
			if ( $it = $ex( (array) $e, 'Phần II – ' . (string) ( $lang['name'] ?? 'Ngoại ngữ' ) . ( '' !== $n ? ' · Đề ' . $n : '' ) ) ) {
				$lang_single[] = $it;
			}
		}
	}

	// Đề phủ kiến thức theo cấp học.
	$cov = array();
	foreach ( (array) ( $plan['coverage_sets'] ?? array() ) as $set ) {
		if ( ! is_array( $set ) ) {
			continue;
		}
		$lv    = cvc_rd_level_of( (string) ( $set['title'] ?? '' ) . ' ' . (string) ( $set['prefix'] ?? '' ) );
		$list  = array_values( (array) ( $set['exams'] ?? array() ) );
		$items = array();
		foreach ( $list as $i => $e ) {
			if ( $it = $ex( (array) $e, 'Đề phủ ' . ( $i + 1 ) . '/' . count( $list ) ) ) {
				$items[] = $it;
			}
		}
		$cov[ '' !== $lv ? $lv : '*' ] = array_merge( $cov[ '' !== $lv ? $lv : '*' ] ?? array(), $items );
	}

	// Theo cấp học (vòng 1 giống nhau trong một cấp học -> in một lần cho cả cấp).
	$levels = array();
	foreach ( $pos1 as $p ) {
		$lv     = cvc_rd_level_of( (string) ( $p['title'] ?? '' ) . ' ' . (string) ( $p['key'] ?? '' ) );
		$lv     = '' !== $lv ? $lv : 'X';
		$bl     = array_column( array_filter( (array) ( $p['banks'] ?? array() ), 'is_array' ), 'label', 'bank' );
		$full   = array();
		foreach ( (array) ( $p['full_exams'] ?? array() ) as $e ) {
			$n  = $de_no( (string) ( $e['title'] ?? '' ) );
			$bk = count( $bl ) > 1 ? (string) ( $bl[ (string) ( $e['bank'] ?? '' ) ] ?? '' ) : '';
			if ( $it = $ex( (array) $e, 'Đề ' . $n . ( '' !== $bk ? ' · ' . $bk : '' ) ) ) {
				$full[] = $it;
			}
		}
		$p1 = array();
		foreach ( (array) ( $p['exams'] ?? array() ) as $e ) {
			$n = $de_no( (string) ( $e['title'] ?? '' ) );
			if ( $it = $ex( (array) $e, 'Phần I cấp học · Đề ' . $n ) ) {
				$p1[] = $it;
			}
		}
		$p2 = array();
		foreach ( array_keys( $bl ) as $code ) {
			$p2 = array_merge( $p2, (array) ( $banks[ $code ]['items'] ?? array() ) );
		}
		$groups = array_filter(
			array(
				'full' => array( 'h' => 'Đề thi thử 2 phần, như thi thật', 'items' => $full ),
				'p1'   => array( 'h' => 'Phần I – tài liệu của cấp học', 'items' => $p1 ),
				'p2'   => array( 'h' => 'Phần II – ngoại ngữ' . ( $bl ? ' (' . implode( ' hoặc ', $bl ) . ')' : '' ), 'items' => $p2 ),
				'phu'  => array( 'h' => 'Đề phủ kiến thức', 'items' => (array) ( $cov[ $lv ] ?? array() ) ),
			),
			static fn ( $g ) => ! empty( $g['items'] )
		);
		$levels[ $lv ] = array(
			'name'   => $lv_name[ $lv ] ?? trim( (string) preg_replace( '/\s*\(mã số[^)]*\)/iu', '', (string) ( $p['title'] ?? '' ) ) ),
			'title'  => trim( (string) preg_replace( '/\s*\(mã số[^)]*\)/iu', '', (string) ( $p['title'] ?? '' ) ) ),
			'groups' => $groups,
			'docs'   => function_exists( 'cvc_rd_doc_links' ) ? cvc_rd_doc_links( (array) ( $p['documents'] ?? array() ) ) : array(),
			'banks'  => array_values( $bl ),
		);
	}
	$shared_all = array_merge( $shared, $lang_single, (array) ( $cov['*'] ?? array() ) );
	// 28/12/2026 (anh Nhật, Tùng Thiện): tin vòng 1 CHUNG mọi vị trí (không có vị trí vòng 1) – đề thi thử 2 phần và Phần II ngoại ngữ
	// trước đây chỉ in theo cấp học nên mất khỏi tab Ôn thi khi tin có khối vòng 2. Nay in thành các hàng của phần chung.
	$shared_groups = array();
	if ( ! $pos1 ) {
		$full_c = array();
		foreach ( (array) ( $plan['full_exams'] ?? array() ) as $e ) {
			$n = $de_no( (string) ( $e['title'] ?? '' ) );
			if ( $it = $ex( (array) $e, 'Thi thử 2 phần' . ( '' !== $n ? ' · Đề ' . $n : '' ) ) ) {
				$full_c[] = $it;
			}
		}
		$p2_c = $lang_single;
		foreach ( $banks as $bk ) {
			$p2_c = array_merge( $p2_c, (array) $bk['items'] );
		}
		$bl_c          = array_values( array_filter( array_column( $banks, 'label' ) ) );
		$shared_groups = array_filter(
			array(
				'full' => array( 'h' => 'Đề thi thử 2 phần, như thi thật', 'items' => $full_c ),
				'p1'   => array( 'h' => 'Phần I – phần chung', 'items' => $shared ),
				'p2'   => array( 'h' => 'Phần II – ngoại ngữ' . ( $bl_c ? ' (' . implode( ' hoặc ', $bl_c ) . ')' : '' ), 'items' => $p2_c ),
				'phu'  => array( 'h' => 'Đề phủ kiến thức', 'items' => (array) ( $cov['*'] ?? array() ) ),
			),
			static fn ( $g ) => ! empty( $g['items'] )
		);
		$shared_all    = array_merge( $full_c, $shared, $p2_c, (array) ( $cov['*'] ?? array() ) );
	}

	// Vòng 2 theo vị trí.
	$r2 = array();
	foreach ( $secs as $i => $sec ) {
		$id    = (string) ( $sec['id'] ?? $i );
		$title = trim( (string) ( $sec['title'] ?? '' ) );
		$lv    = cvc_rd_level_of( (string) ( $sec['code'] ?? '' ) );
		$lv    = '' !== $lv ? $lv : cvc_rd_level_of( $title );
		// Đề 1–3 có trang công khai; đề 4+ (essay_more) chỉ trong phòng thi, không lập chỉ mục – vẫn tính và liệt kê.
		$sets  = array_values( array_filter( array_merge( (array) ( $sec['essay_sets'] ?? array() ), array_map( static fn ( $x ) => is_array( $x ) ? $x + array( 'more' => true ) : $x, (array) ( $sec['essay_more'] ?? array() ) ) ), static fn ( $x ) => is_array( $x ) && ! empty( $x['slug'] ) ) );
		usort( $sets, static fn ( $a, $b ) => (int) ( $a['variant'] ?? 0 ) <=> (int) ( $b['variant'] ?? 0 ) );
		$items = array();
		if ( function_exists( 'cvc_essay_set_url' ) ) {
			foreach ( $sets as $x ) {
				$items[] = cvc_rd_hub_item( cvc_essay_set_url( (string) $x['slug'] ), 'Đề ' . (int) ( $x['variant'] ?? 1 ), empty( $x['more'] ) ? 'hướng dẫn, biểu điểm' : 'trong phòng thi', 's:' . $x['slug'] );
			}
		}
		$tp_url = ! empty( $sec['practice_key'] ) && function_exists( 'cvc_tp_url' ) ? add_query_arg( 'vt', (int) ( $sec['id'] ?? 0 ), cvc_tp_url( (string) $sec['practice_key'] ) ) : '';
		$exam = array();
		// 28/12/2026: vòng 2 trắc nghiệm có N đề mỗi vị trí ($sec['exams']); tin cũ chỉ có 1 đề ($sec['exam']).
		$v2ex = array_values( array_filter( (array) ( $sec['exams'] ?? array() ), static fn ( $e ) => is_array( $e ) && ! empty( $e['slug'] ) ) );
		if ( ! $v2ex && ! empty( $sec['exam']['slug'] ) ) {
			$v2ex = array( (array) $sec['exam'] );
		}
		foreach ( $v2ex as $vi => $e ) {
			$exam[] = cvc_rd_hub_item( cvc_exam_url( (string) $e['slug'] ), count( $v2ex ) > 1 ? 'Đề ' . ( $vi + 1 ) : 'Đề thi thử vòng 2', $q( $e ), 'e:' . $e['slug'] );
		}
		$r2[ $id ] = array(
			'title'   => $title,
			'lv'      => $lv,
			'groups'  => array_filter(
				array(
					'tg' => array( 'h' => 'tu_luan' === (string) ( $plan['round_2_info']['kind'] ?? '' ) ? 'Đề luyện thi viết' : 'Đề luyện thi giảng', 'items' => $items ),
					'ex' => array( 'h' => 'Đề thi thử vòng 2', 'items' => $exam ),
				),
				static fn ( $g ) => ! empty( $g['items'] )
			),
			'tp'      => $tp_url,
			'sets'    => $sets,
			'ex_items' => $exam,
			'tp_sets' => '' !== $tp_url && cvc_rd_tp_sets_mode( (string) $sec['practice_key'] ) ? $sets : array(),
			'scope'   => array_values( array_filter( (array) ( $sec['scope_items'] ?? array() ), 'is_array' ) ),
			'docs'    => function_exists( 'cvc_rd_doc_links' ) ? cvc_rd_doc_links( (array) ( $sec['documents'] ?? array() ) ) : array(),
			'sec'     => $sec,
		);
	}

	// Danh sách chọn vị trí (chip): vòng 2 chi tiết nhất; không có thì theo cấp học vòng 1.
	$opts = array();
	if ( $r2 ) {
		foreach ( $r2 as $id => $x ) {
			$lv     = '' !== $x['lv'] ? $x['lv'] : 'X';
			$opts[] = array(
				'key'   => 'r2-' . $id,
				'label' => trim( (string) preg_replace( '/^(?:Giáo viên\s+)?(?:mầm non|tiểu học|THCS|trung học cơ sở)\s*[:·–-]?\s*/iu', '', (string) preg_replace( '/^(MN|TH|THCS|THPT)\.?[\dIVX.]*\s*/u', '', $x['title'] ) ) ) ?: $x['title'],
				'lv'    => $lv,
				'r2'    => (string) $id,
			);
			$r2[ $id ]['label'] = $opts[ count( $opts ) - 1 ]['label'];
		}
	} else {
		foreach ( $levels as $lv => $l ) {
			$opts[] = array( 'key' => 'lv-' . strtolower( $lv ), 'label' => $l['title'], 'lv' => $lv, 'r2' => '' );
		}
	}

	// Đếm.
	$all_r1 = array( $shared_all );
	foreach ( $levels as $l ) {
		foreach ( $l['groups'] as $g ) {
			$all_r1[] = $g['items'];
		}
	}
	$all_r2 = array();
	foreach ( $r2 as $x ) {
		foreach ( $x['groups'] as $g ) {
			$all_r2[] = $g['items'];
		}
	}
	foreach ( $opts as &$o ) {
		$lists = array( $shared_all );
		foreach ( (array) ( $levels[ $o['lv'] ]['groups'] ?? array() ) as $g ) {
			$lists[] = $g['items'];
		}
		$o['v1'] = $levels || $shared_all ? cvc_rd_hub_count( ...$lists ) : null;
		$r2l     = array();
		foreach ( (array) ( $r2[ $o['r2'] ]['groups'] ?? array() ) as $g ) {
			$r2l[] = $g['items'];
		}
		$o['v2'] = $r2 ? cvc_rd_hub_count( ...( $r2l ?: array( array() ) ) ) : null;
	}
	unset( $o );

	$fmt   = (array) ( $plan['exam_format'] ?? array() );
	$syl   = (array) ( $plan['syllabus'] ?? array() );
	$num   = trim( (string) preg_replace( '/^số\s+/iu', '', (string) ( $syl['notice_number'] ?? '' ) ) );
	$src   = '' !== $num ? 'Theo danh mục số ' . $num . ( ! empty( $syl['issued_date'] ) ? ' ngày ' . wp_date( 'd/m/Y', strtotime( (string) $syl['issued_date'] ) ) : '' ) : '';
	return array(
		'levels'      => $levels,
		'shared'      => $shared_all,
		'shared_groups' => $shared_groups,
		'shared_docs' => $shared_docs,
		'r2'          => $r2,
		'opts'        => $opts,
		'totals'      => array(
			'r1' => $pos1 || $shared_all ? cvc_rd_hub_count( ...$all_r1 ) : null,
			'r2' => $r2 ? cvc_rd_hub_count( ...( $all_r2 ?: array( array() ) ) ) : null,
		),
		'format'      => array_values( array_filter( (array) ( $fmt['parts'] ?? array() ), 'is_array' ) ),
		'pass'        => (string) ( $fmt['pass_rule'] ?? '' ),
		'exempt'      => array_values( array_filter( (array) ( $fmt['exemptions'] ?? array() ), 'is_string' ) ),
		'topics'      => array_values( array_filter( (array) ( $lang['topics'] ?? array() ), 'is_string' ) ),
		'source'      => $src,
		'info'        => (array) ( $plan['round_2_info'] ?? array() ),
	);
}

/** Chấm số đề. $tone: cur | off. */
function cvc_rd_cnt( ?int $n, string $tone = 'off', string $prefix = '' ): string {
	if ( null === $n ) {
		return '';
	}
	$cls = 'rd-cnt' . ( 0 === $n ? ' is-zero' : ( 'cur' === $tone ? ' is-cur' : '' ) );
	$tip = 0 === $n ? 'Chưa có đề công khai – sắp có' : 'Số đề đang công khai';
	return '<span class="' . esc_attr( $cls ) . '" title="' . esc_attr( $tip ) . '" aria-label="' . esc_attr( ( '' !== $prefix ? $prefix . ' ' : '' ) . ( 0 === $n ? 'sắp có đề' : $n . ' đề' ) ) . '">' . ( '' !== $prefix ? '<i>' . esc_html( $prefix ) . '</i>' : '' ) . ( 0 === $n ? 'sắp có' : (int) $n ) . '</span>';
}

/** Một nhóm đề. */
function cvc_rd_hub_group( array $g, string $tone, string $extra_class = '' ): void {
	// 29/12/2026 (anh Nhật: "phải đồng nhất", mọi tin): mọi nhóm đề in ô số chung cvc_rd_exam_chips() như "Ôn phủ toàn bộ luật vòng 1";
	// tên đề + số câu/phút ở title của ô. Đề trong phòng thi viết (cần Vé) -> ô viền vàng is-lock.
	$items = array_values( (array) $g['items'] );
	// 30/12/2026 (anh Nhật): hàng Phần II tiếng Anh -> biểu tượng sách trắc nghiệm tiếng Anh đúng bậc (A2 / B1).
	$lbk = preg_match( '/^(Phần II|Đề thi thử 2 phần)/u', (string) $g['h'] ) && function_exists( 'cvc_lang_book_btns' ) ? cvc_lang_book_btns( cvc_lang_group_hay( $g ) ) : '';
	echo '<div class="rd-hg' . esc_attr( '' !== $extra_class ? ' ' . $extra_class : '' ) . '"><p class="rd-hg-h">' . esc_html( (string) $g['h'] ) . ' ' . cvc_rd_cnt( count( $items ), $tone ) . $lbk . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo cvc_rd_exam_chips( // phpcs:ignore WordPress.Security.EscapeOutput
		array_map(
			static fn ( $it ) => array(
				'u'    => (string) $it['u'],
				't'    => (string) $it['t'] . ( '' !== (string) $it['m'] ? ' · ' . (string) $it['m'] : '' ),
				'n'    => cvc_rd_exam_no( (string) $it['t'] ),
				'attr' => false !== strpos( (string) $it['u'], '/phong-thi-viet/' ) ? 'class="is-lock"' : '',
			),
			$items
		)
	);
	echo '</div>';
}

/**
 * 28/12/2026 (anh Nhật: "Vào vòng 2 thấy luôn các vị trí và các đề thi, tránh vào sâu mới làm được"):
 * tab Vòng 2 in sẵn mọi vị trí có đề luyện, nhóm theo cấp học; mỗi vị trí một hàng ô số đề (ô số chung cvc_rd_exam_chips(),
 * mở trang đề) và nút 🎤 vào Phòng tập giảng của vị trí. Không cần chọn vị trí trước. Bấm tên vị trí = chọn vị trí đó (JS).
 */
function cvc_rd_r2_overview( array $r2, array $lv_name, bool $cur ): void {
	if ( ! function_exists( 'cvc_essay_set_url' ) ) {
		return;
	}
	$by = array();
	foreach ( $r2 as $id => $x ) {
		if ( empty( $x['sets'] ) && empty( $x['ex_items'] ) ) {
			continue;
		}
		$by[ '' !== (string) $x['lv'] ? (string) $x['lv'] : 'X' ][ $id ] = $x;
	}
	if ( count( $r2 ) < 2 || ! $by ) {
		return;
	}
	$n_pos  = array_sum( array_map( 'count', $by ) );
	$n_sets = 0;
	$any_tp = false;
	$any_lk = false;
	foreach ( $by as $list ) {
		foreach ( $list as $x ) {
			$n_sets += count( (array) $x['sets'] ) + count( (array) ( $x['ex_items'] ?? array() ) );
			$any_tp  = $any_tp || '' !== (string) $x['tp'];
			$any_lk  = $any_lk || (bool) array_filter( (array) $x['sets'], static fn ( $e ) => ! empty( $e['more'] ) );
		}
	}
	$hint = $n_pos . ' vị trí · bấm số để mở đề (có hướng dẫn, biểu điểm)' . ( $any_tp ? ', 🎤 để tập giảng có bấm giờ' : '' ) . '.' . ( $any_lk ? ' Ô viền vàng là đề luyện thêm, mở khi có Vé.' : '' );
	$any_es = (bool) array_filter( $r2, static fn ( $x ) => ! empty( $x['sets'] ) );
	if ( ! $any_es ) {
		$hint = $n_pos . ' vị trí · bấm số để làm đề thi thử vòng 2 (trắc nghiệm trên máy tính, như thi thật).';
	}
	echo '<div class="rd-hg rd-r2all" data-rd-r2all><p class="rd-hg-h">Đề vòng 2 của tất cả vị trí ' . cvc_rd_cnt( $n_sets, $cur ? 'cur' : 'off' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<p class="rd-small rd-muted">' . esc_html( $hint ) . '</p>';
	foreach ( $by as $lv => $list ) {
		echo '<p class="rd-r2all-lv">' . esc_html( (string) ( $lv_name[ $lv ] ?? $lv ) ) . ' <small>' . count( $list ) . ' vị trí</small></p>';
		foreach ( $list as $id => $x ) {
			$chips = array();
			foreach ( (array) $x['sets'] as $e ) {
				$n       = (int) ( $e['variant'] ?? 0 );
				$more    = ! empty( $e['more'] );
				$chips[] = array(
					'u'    => cvc_essay_set_url( (string) $e['slug'] ),
					't'    => 'Đề ' . $n . ( $more ? ' – đề luyện thêm, mở khi có Vé' : ' – có hướng dẫn, biểu điểm' ),
					'n'    => $n,
					'attr' => $more ? 'class="is-lock"' : '',
				);
			}
			// 28/12/2026: vòng 2 trắc nghiệm trên máy tính – ô số đề trắc nghiệm của vị trí (khi vị trí không có đề viết / thi giảng).
			if ( ! $chips ) {
				foreach ( array_values( (array) ( $x['ex_items'] ?? array() ) ) as $ei => $it ) {
					$chips[] = array( 'u' => (string) $it['u'], 't' => 'Đề thi thử vòng 2 số ' . ( $ei + 1 ) . ( '' !== (string) ( $it['m'] ?? '' ) ? ' · ' . (string) $it['m'] : '' ), 'n' => $ei + 1, 'attr' => '' );
				}
			}
			$label = (string) ( $x['label'] ?? $x['title'] );
			$label = mb_strtoupper( mb_substr( $label, 0, 1 ) ) . mb_substr( $label, 1 );
			echo '<div class="rd-r2all-row"><p class="rd-r2all-h"><button type="button" class="rd-r2all-go" data-rd-go="r2-' . esc_attr( (string) $id ) . '" title="Xem phạm vi, văn bản của vị trí này">' . esc_html( $label ) . '</button>';
			// 29/12/2026: biểu tượng sách cuối tiêu đề -> hộp đọc thử sổ tay hợp vị trí.
			if ( function_exists( 'cvc_ts_book_for' ) ) {
				echo cvc_ts_book_btn( cvc_ts_book_for( (array) ( $GLOBALS['cvc_rd_ts_books'] ?? array() ), $label . ' ' . (string) ( $x['title'] ?? '' ), (string) $lv, 2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			if ( '' !== (string) $x['tp'] ) {
				echo ' <a class="rd-r2all-tp" href="' . esc_url( (string) $x['tp'] ) . '" title="Tập giảng có bấm giờ ở Phòng tập giảng"><span aria-hidden="true">🎤</span> Tập giảng</a>';
			}
			echo '</p>' . cvc_rd_exam_chips( $chips ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	echo '</div>';
}

/**
 * 28/12/2026 (anh Nhật: "đề vòng 1 sao không hiện luôn tất cả các vị trí và tất cả các đề giống vòng 2?"):
 * tab Vòng 1 in sẵn mọi cấp học / vị trí, mỗi loại đề (thi thử 2 phần, Phần I, Phần II ngoại ngữ, đề phủ) một hàng ô số đề
 * (ô số chung cvc_rd_exam_chips(), giống "Đề vòng 2 của tất cả vị trí"); cuối là hàng đề dùng chung. Không cần chọn vị trí trước.
 * Chỉ in khi tin có từ 2 cấp học / nhóm vị trí vòng 1 trở lên (1 nhóm thì khối theo vị trí bên trên đã hiện đủ).
 */
function cvc_rd_r1_overview( array $h, array $lv_name, bool $cur ): void {
	$levels = array_filter( (array) ( $h['levels'] ?? array() ), static fn ( $l ) => ! empty( $l['groups'] ) );
	if ( count( $levels ) < 2 ) {
		return;
	}
	$chips = static function ( array $items ): array {
		$out = array();
		foreach ( array_values( $items ) as $i => $it ) {
			$t     = (string) ( $it['t'] ?? '' );
			$out[] = array(
				'u' => (string) ( $it['u'] ?? '' ),
				't' => $t . ( '' !== (string) ( $it['m'] ?? '' ) ? ' · ' . (string) $it['m'] : '' ),
				'n' => preg_match( '/Đề(?: phủ)?\s*(\d+)/u', $t, $m ) ? (int) $m[1] : $i + 1,
			);
		}
		return $out;
	};
	// Đếm đề khác nhau (đề Phần II ngoại ngữ dùng chung cho nhiều vị trí chỉ tính 1 lần) – khớp số trên nút "Vòng 1".
	$urls = array();
	foreach ( $levels as $l ) {
		foreach ( $l['groups'] as $g ) {
			foreach ( (array) $g['items'] as $it ) {
				$urls[ (string) ( $it['u'] ?? '' ) ] = true;
			}
		}
	}
	foreach ( (array) ( $h['shared'] ?? array() ) as $it ) {
		$urls[ (string) ( $it['u'] ?? '' ) ] = true;
	}
	$n = count( $urls );
	echo '<div class="rd-hg rd-r2all rd-r1all" data-rd-r1all><p class="rd-hg-h">Đề vòng 1 của tất cả vị trí ' . cvc_rd_cnt( $n, $cur ? 'cur' : 'off' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<p class="rd-small rd-muted">' . esc_html( count( $levels ) . ' nhóm vị trí · bấm số để mở đề. Mỗi hàng là một loại đề: thi thử 2 phần như thi thật, Phần I theo tài liệu của vị trí, Phần II ngoại ngữ, đề phủ toàn bộ kiến thức.' ) . '</p>';
	foreach ( $levels as $lv => $l ) {
		$name  = (string) ( $lv_name[ $lv ] ?? ( $l['name'] ?? $lv ) );
		$title = (string) ( $l['title'] ?? '' );
		echo '<p class="rd-r2all-lv">' . esc_html( $name ) . ( '' !== $title && mb_strtolower( $title ) !== mb_strtolower( $name ) ? ' <small>' . esc_html( $title ) . '</small>' : '' ) . ( function_exists( 'cvc_ts_book_for' ) ? cvc_ts_book_btn( cvc_ts_book_for( (array) ( $GLOBALS['cvc_rd_ts_books'] ?? array() ), $name, (string) $lv, 1 ) ) : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $l['groups'] as $g ) {
			$c = $chips( (array) $g['items'] );
			if ( ! $c ) {
				continue;
			}
			$lbk = preg_match( '/^(Phần II|Đề thi thử 2 phần)/u', (string) $g['h'] ) && function_exists( 'cvc_lang_book_btns' ) ? cvc_lang_book_btns( cvc_lang_group_hay( $g ) ) : ''; // 30/12/2026: sách tiếng Anh đúng bậc
			echo '<div class="rd-r2all-row"><p class="rd-r2all-h"><span class="rd-r1all-t">' . esc_html( (string) $g['h'] ) . ' <small>' . count( $c ) . ' đề</small></span>' . $lbk . '</p>' . cvc_rd_exam_chips( $c ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	$shared = $chips( (array) ( $h['shared'] ?? array() ) );
	if ( $shared ) {
		echo '<p class="rd-r2all-lv">Dùng chung cho mọi vị trí <small>' . count( $shared ) . ' đề</small></p>';
		echo '<div class="rd-r2all-row">' . cvc_rd_exam_chips( $shared ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div>';
}

/** Danh sách văn bản gọn (thu gọn sẵn). */
function cvc_rd_hub_docs( string $head, array $docs, bool $open = false ): void {
	if ( ! $docs ) {
		return;
	}
	echo '<details class="rd-hdocs"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html( $head ) . ' <span class="rd-cnt">' . count( $docs ) . '</span></summary><ol>';
	foreach ( $docs as $d ) {
		echo '<li><a href="' . esc_url( (string) $d['u'] ) . '">' . esc_html( (string) $d['t'] ) . '</a></li>';
	}
	echo '</ol></details>';
}

/**
 * Tab "Ôn thi": chọn vị trí (chip có chấm số đề V1/V2) -> Hôm nay ôn gì -> vòng đang thi -> vòng sau.
 * Mọi vòng, cấp học, vị trí đều in đủ trong HTML (không gắn hidden phía máy chủ); JS ẩn phần không chọn.
 */
function cvc_rd_render_hub( array $h, array $phase, int $rid, array $kw = array() ): void {
	// 29/12/2026: sổ tay của tin cho nút sách ở từng hàng vị trí (+ hộp đọc thử).
	$GLOBALS['cvc_rd_ts_books'] = function_exists( 'cvc_ts_books' ) ? (array) ( cvc_ts_books( $rid )['books'] ?? array() ) : array();
	if ( $GLOBALS['cvc_rd_ts_books'] && function_exists( 'cvc_ts_preview_dialog' ) ) {
		add_action( 'wp_footer', 'cvc_ts_preview_dialog', 4 );
	}
	$cur    = (string) ( $phase['current'] ?? 'r1' );
	$cur    = '' !== $cur ? $cur : 'r1';
	$rounds = (array) ( $phase['rounds'] ?? array() );
	$has_r1 = null !== $h['totals']['r1'];
	$has_r2 = null !== $h['totals']['r2'];
	if ( ! $has_r2 && 'r2' === $cur ) {
		$cur = 'r1';
	}
	$lv_name = array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'THCS', 'THPT' => 'THPT', 'X' => 'Vị trí khác' );
	?>
	<section class="rd-card rd-hub rd-hub2 rd-pick2" id="on-theo-vi-tri" aria-labelledby="rd-hub-h" data-rd-hub data-cur="<?php echo esc_attr( $cur ); ?>">
		<?php // 26/12/2026 (Claude): giao diện đồng bộ khung "Ôn theo vị trí" mới (.rd-pick2): đầu khung nổi bật, dải "Vị trí của bạn", đề dạng ô số có hiệu ứng. ?>
		<div class="rd-pick2-head">
			<span class="rd-pick2-orb" aria-hidden="true">◎</span>
			<div>
				<h2 id="rd-hub-h">Ôn thi theo vị trí</h2>
				<p>Chọn vị trí dự tuyển – toàn bộ đề, văn bản và việc hôm nay của đúng vị trí hiện ngay bên dưới.</p>
			</div>
		</div>
		<div class="rd-card-body">
			<div class="rd-rsw" role="tablist" aria-label="Chọn vòng thi">
				<?php foreach ( array( 'r1', 'r2' ) as $rk ) : ?>
					<?php
					if ( ( 'r1' === $rk && ! $has_r1 ) || ( 'r2' === $rk && ! $has_r2 ) ) {
						continue;
					}
					$r    = (array) ( $rounds[ $rk ] ?? array() );
					$name = 'r1' === $rk ? 'Vòng 1' : 'Vòng 2';
					$sub  = trim( ( ! empty( $r['past'] ) ? 'đã thi ' : '' ) . (string) ( $r['when'] ?? '' ) );
					?>
					<button type="button" role="tab" class="rd-rsw-b<?php echo $rk === $cur ? ' is-on' : ''; ?>" aria-selected="<?php echo $rk === $cur ? 'true' : 'false'; ?>" data-rd-round="<?php echo esc_attr( $rk ); ?>">
						<span class="rd-rsw-n"><?php echo esc_html( $name ); ?> <?php echo cvc_rd_cnt( $h['totals'][ $rk ], $rk === $cur ? 'cur' : 'off' ); // phpcs:ignore ?></span>
						<?php if ( '' !== $sub ) : ?><small><?php echo esc_html( $sub ); ?></small><?php endif; ?>
					</button>
				<?php endforeach; ?>
			</div>
			<?php
			$next = array();
			foreach ( $rounds as $rk => $r ) {
				foreach ( (array) ( $r['dates'] ?? array() ) as $d ) {
					if ( empty( $r['past'] ) ) {
						$next[ $rk ][] = $d;
					}
				}
			}
			?>
			<p class="rd-hub-count" data-rd-countdown="<?php echo esc_attr( isset( $next[ $cur ] ) ? (string) min( $next[ $cur ] ) : '' ); ?>" data-rd-countdown-last="<?php echo esc_attr( isset( $next[ $cur ] ) ? (string) max( $next[ $cur ] ) : '' ); ?>" data-name="<?php echo esc_attr( (string) ( $rounds[ $cur ]['name'] ?? '' ) ); ?>" hidden></p>

			<?php if ( count( $h['opts'] ) > 1 ) : ?>
				<div class="rd-pick2-me" data-rd-hub-me hidden title="Bấm để chọn vị trí khác">
					<span class="rd-pick2-me-ico" aria-hidden="true">◎</span>
					<span class="rd-pick2-me-main"><span class="rd-pick2-me-k">Vị trí của bạn · bấm để đổi</span><b data-rd-hub-me-t></b></span>
					<button type="button" class="rd-pick2-change" data-rd-hub-change>Đổi vị trí <span aria-hidden="true">▾</span></button>
				</div>
				<p class="rd-pick-l" id="rd-hub-pl">Bạn dự tuyển vị trí nào? <small class="rd-muted">Chọn một lần, trang nhớ lựa chọn. Số trong chấm là số đề đang công khai của vòng 1 (V1) và vòng 2 (V2).</small></p>
				<div class="rd-chips" role="listbox" aria-labelledby="rd-hub-pl">
					<?php
					$by_lv = array();
					foreach ( $h['opts'] as $o ) {
						$by_lv[ $o['lv'] ][] = $o;
					}
					?>
					<?php foreach ( $by_lv as $lv => $list ) : ?>
						<details class="rd-chips-g" data-rd-chips-g<?php echo count( $by_lv ) > 1 ? '' : ' open'; ?>>
							<summary class="rd-chips-h"><?php echo esc_html( $lv_name[ $lv ] ?? $lv ); ?> <small><?php echo count( $list ); ?> vị trí</small><span class="rd-chips-sel" data-rd-chips-sel></span></summary>
							<div class="rd-chips-row">
								<?php foreach ( $list as $o ) : ?>
									<button type="button" role="option" aria-selected="false" class="rd-chip" data-rd-chip="<?php echo esc_attr( $o['key'] ); ?>" data-lv="<?php echo esc_attr( $o['lv'] ); ?>" data-r2="<?php echo esc_attr( $o['r2'] ); ?>">
										<span class="rd-chip-t"><?php echo esc_html( $o['label'] ); ?></span>
										<?php echo cvc_rd_cnt( $o['v1'], 'r1' === $cur ? 'cur' : 'off', 'V1' ) . cvc_rd_cnt( $o['v2'], 'r2' === $cur ? 'cur' : 'off', 'V2' ); // phpcs:ignore ?>
									</button>
								<?php endforeach; ?>
							</div>
						</details>
					<?php endforeach; ?>
				</div>
				<p class="rd-muted rd-small" data-rd-hub-empty>Chọn vị trí để xem đề, văn bản và việc của hôm nay cho đúng vị trí đó.</p>
			<?php endif; ?>

			<?php
			// Hôm nay ôn gì: một khối cho mỗi vị trí (đề của vòng đang thi + văn bản).
			if ( function_exists( 'cvc_rd_render_today' ) ) {
				foreach ( $h['opts'] as $o ) {
					$tests = array();
					$docs  = array();
					if ( 'r1' === $cur ) {
						foreach ( (array) ( $h['levels'][ $o['lv'] ]['groups'] ?? array() ) as $g ) {
							$tests = array_merge( $tests, $g['items'] );
						}
						$tests = array_merge( $tests, $h['shared'] );
						$docs  = array_merge( (array) ( $h['levels'][ $o['lv'] ]['docs'] ?? array() ), $h['shared_docs'] );
					} else {
						foreach ( (array) ( $h['r2'][ $o['r2'] ]['groups'] ?? array() ) as $g ) {
							$tests = array_merge( $tests, $g['items'] );
						}
						$docs = (array) ( $h['r2'][ $o['r2'] ]['docs'] ?? array() );
					}
					$links = array_map( static fn ( $it ) => array( 'url' => $it['u'], 'text' => $it['t'] ), $tests );
					echo '<div class="rd-hub-today" data-rd-hub-today="' . esc_attr( $o['key'] ) . '" hidden>';
					cvc_rd_render_today( array( 'groups' => array( $cur => array( 'links' => $links ) ), 'docs' => array( $cur => $docs ) ), $phase );
					echo '</div>';
				}
			}
			?>

			<?php if ( $has_r1 ) : ?>
				<div class="rd-rpanel" id="on-vong-1" data-rd-rpanel="r1">
					<?php echo cvc_rd_kw_round( $kw, 'r1' ); // phpcs:ignore ?>
					<?php if ( $h['format'] || '' !== $h['source'] ) : ?>
						<p class="rd-hub-fmt">
							<?php
							$bits = array();
							foreach ( $h['format'] as $i => $p ) {
								$bits[] = ( count( $h['format'] ) > 1 ? 'Phần ' . ( $i + 1 ) . ' ' : '' ) . (string) ( $p['name'] ?? '' ) . ( ! empty( $p['questions'] ) ? ' ' . (int) $p['questions'] . ' câu' : '' ) . ( ! empty( $p['minutes'] ) ? ' / ' . (int) $p['minutes'] . ' phút' : '' );
							}
							echo esc_html( implode( ' · ', array_filter( array( implode( '; ', $bits ), $h['source'] ) ) ) );
							?>
						</p>
					<?php endif; ?>
					<?php if ( '' !== $h['pass'] ) : ?><p class="rd-muted rd-small">Điểm đạt: <?php echo esc_html( $h['pass'] ); ?></p><?php endif; ?>
					<?php foreach ( $h['levels'] as $lv => $l ) : ?>
						<div class="rd-hlv" data-rd-lv="<?php echo esc_attr( $lv ); ?>">
							<p class="rd-hlv-h"><?php echo esc_html( $l['title'] ); ?><?php echo function_exists( 'cvc_ts_book_for' ) ? cvc_ts_book_btn( cvc_ts_book_for( (array) ( $GLOBALS['cvc_rd_ts_books'] ?? array() ), (string) $l['title'], (string) $lv, 1 ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							<?php foreach ( $l['groups'] as $g ) { cvc_rd_hub_group( $g, 'r1' === $cur ? 'cur' : 'off' ); } ?>
							<?php cvc_rd_hub_docs( 'Văn bản Phần I của cấp học', $l['docs'] ); ?>
						</div>
					<?php endforeach; ?>
					<?php if ( $h['shared'] || $h['shared_docs'] ) : ?>
						<div class="rd-hshared">
							<?php if ( ! $h['levels'] && function_exists( 'cvc_ts_book_for' ) && ( $rd_b1 = cvc_ts_book_for( (array) ( $GLOBALS['cvc_rd_ts_books'] ?? array() ), '', '', 1 ) ) ) : // 29/12/2026: tin vòng 1 chung mọi vị trí ?>
								<p class="rd-hlv-h">Mọi vị trí<?php echo cvc_ts_book_btn( $rd_b1 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							<?php endif; ?>
							<?php if ( ! empty( $h['shared_groups'] ) ) { foreach ( $h['shared_groups'] as $g ) { cvc_rd_hub_group( $g, 'r1' === $cur ? 'cur' : 'off', 'is-shared' ); } } elseif ( $h['shared'] ) { cvc_rd_hub_group( array( 'h' => count( $h['levels'] ) > 1 ? 'Dùng chung cho mọi vị trí' : 'Đề phần chung', 'items' => $h['shared'] ), 'r1' === $cur ? 'cur' : 'off', 'is-shared' ); } ?>
							<?php cvc_rd_hub_docs( 'Văn bản Phần I dùng chung cho mọi vị trí', $h['shared_docs'] ); ?>
						</div>
					<?php endif; ?>
					<?php cvc_rd_r1_overview( $h, $lv_name, 'r1' === $cur ); ?>
					<?php if ( $h['topics'] ) : ?>
						<details class="rd-hdocs"><summary>Chủ đề Phần II ngoại ngữ theo danh mục</summary><p class="rd-tags"><?php foreach ( $h['topics'] as $t ) : ?><span class="rd-tag"><?php echo esc_html( function_exists( 'cvc_syl_topic_short' ) ? cvc_syl_topic_short( $t ) : $t ); ?></span><?php endforeach; ?></p></details>
					<?php endif; ?>
					<?php if ( $h['exempt'] ) : ?>
						<details class="rd-hdocs rd-syl-exempt" data-syl-exempt>
							<summary>Mình có được miễn phần ngoại ngữ không?</summary>
							<?php foreach ( $h['exempt'] as $x ) : ?><label class="rd-check"><input type="checkbox" value="1"> <span><?php echo esc_html( $x ); ?></span></label><?php endforeach; ?>
							<p class="rd-syl-exempt-out" aria-live="polite">Chưa thuộc trường hợp miễn: bạn cần đạt từ 50% số câu ở Phần II.</p>
						</details>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $has_r2 ) : ?>
				<div class="rd-rpanel" id="on-vong-2" data-rd-rpanel="r2">
					<?php echo cvc_rd_kw_round( $kw, 'r2' ); // phpcs:ignore ?>
					<?php if ( ! empty( $h['info']['framework'] ) ) : // 28/12/2026: khung Công Viên Chức biên soạn khi Hội đồng chưa công bố nội dung vòng 2. ?>
						<p class="rd-fw-note rd-small"><b>Khung tham khảo do Công Viên Chức biên soạn.</b> <?php echo esc_html( (string) ( $h['info']['framework_note'] ?? 'Hội đồng chưa ban hành nội dung vòng 2; đề dưới đây để ôn sớm, không phải đề của Hội đồng.' ) ); ?></p>
					<?php endif; ?>
					<?php
					// 28/12/2026 (Xuân Lập #5373): vòng 2 thi viết + phỏng vấn – hình thức theo thông báo + nút luyện phỏng vấn theo nhóm vị trí.
					$wr = (array) ( $h['info']['written'] ?? array() );
					$iv = (array) ( $h['info']['interview'] ?? array() );
					?>
					<?php if ( $wr || $iv ) : ?>
						<div class="rd-hg rd-r2fmt">
							<p class="rd-hg-h">Hình thức vòng 2 (theo thông báo)</p>
							<ul class="rd-list">
								<?php if ( $wr ) : ?><li><b>Bài thi viết</b><?php echo esc_html( implode( ', ', array_filter( array( ! empty( $wr['minutes'] ) ? ' ' . (int) $wr['minutes'] . ' phút' : '', ! empty( $wr['points'] ) && empty( $wr['note'] ) ? (int) $wr['points'] . ' điểm' : '' ) ) ) ); ?><?php echo ! empty( $wr['note'] ) ? ' – ' . esc_html( (string) $wr['note'] ) : ' – đề luyện viết của từng vị trí ở bảng dưới.'; ?></li><?php endif; ?>
								<?php if ( $iv ) : ?><li><b>Phỏng vấn</b><?php echo ! empty( $iv['minutes'] ) ? ' tối đa ' . (int) $iv['minutes'] . ' phút' : ''; ?><?php echo ! empty( $iv['points'] ) ? ', ' . (int) $iv['points'] . ' điểm' : ''; ?><?php echo ! empty( $iv['note'] ) ? ' – ' . esc_html( (string) $iv['note'] ) : ''; ?></li><?php endif; ?>
							</ul>
							<?php if ( $iv && function_exists( 'cvc_ir_url' ) ) : ?>
								<p class="rd-small rd-muted">Luyện phỏng vấn có AI góp ý: bốc thăm câu hỏi, trả lời trong thời gian quy định.</p>
								<p class="rd-btns">
									<?php foreach ( (array) ( $iv['rooms'] ?? array( array( 'label' => 'Mọi vị trí', 'sector' => 'CHUNG' ) ) ) as $room ) : ?>
										<a class="rd-btn is-ghost" href="<?php echo esc_url( cvc_ir_url( (string) ( $room['sector'] ?? 'CHUNG' ), $rid ) ); ?>" data-cvc-go="rd-r2-ir">🎙 <?php echo esc_html( (string) ( $room['label'] ?? 'Luyện phỏng vấn' ) ); ?></a>
									<?php endforeach; ?>
								</p>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php if ( function_exists( 'cvc_render_round2_practice_plan' ) && ( ! empty( $h['info']['requirements'] ) || ! empty( $h['info']['study_plan'] ) ) ) : ?>
						<details class="rd-hdocs"><summary><?php echo empty( $h['info']['framework'] ) ? 'Cấu trúc bài thi, yêu cầu của Hội đồng và kế hoạch ôn vòng 2' : 'Cấu trúc bài thi tham khảo (Công Viên Chức biên soạn) và kế hoạch ôn vòng 2'; ?></summary><?php cvc_render_round2_practice_plan( $h['info'] ); ?></details>
					<?php endif; ?>
					<?php foreach ( $h['r2'] as $id => $x ) : ?>
						<div class="rd-hpos" data-rd-pos="<?php echo esc_attr( (string) $id ); ?>">
							<p class="rd-hlv-h"><?php echo esc_html( $x['title'] ); ?><?php echo function_exists( 'cvc_ts_book_for' ) ? cvc_ts_book_btn( cvc_ts_book_for( (array) ( $GLOBALS['cvc_rd_ts_books'] ?? array() ), (string) ( $x['label'] ?? '' ) . ' ' . (string) $x['title'], (string) ( $x['lv'] ?? '' ), 2 ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							<?php foreach ( $x['groups'] as $g ) { cvc_rd_hub_group( $g, 'r2' === $cur ? 'cur' : 'off' ); } ?>
							<?php if ( ! $x['groups'] ) : ?><p class="rd-muted rd-small">Đề luyện vòng 2 của vị trí này <?php echo cvc_rd_cnt( 0 ); // phpcs:ignore ?></p><?php endif; ?>
							<?php if ( '' !== $x['tp'] ) : ?>
								<?php
								// 28/12/2026 (anh Nhật): khối Phòng tập giảng liệt kê từng đề bằng ô số chung cvc_rd_exam_chips(), bấm là vào phòng tập với đúng đề đó.
								// Đề 4+ (đề luyện thêm) chỉ mở đề bài khi có Vé; chưa có Vé thì phòng tập báo và bốc trong đề công khai.
								$tp_chips = array();
								foreach ( (array) $x['tp_sets'] as $ts ) {
									$n          = (int) ( $ts['variant'] ?? 0 );
									$more       = ! empty( $ts['more'] );
									$tp_chips[] = array(
										'u'    => add_query_arg( 'de', (string) $ts['slug'], $x['tp'] ),
										't'    => 'Tập giảng đề ' . $n . ' có bấm giờ' . ( $more ? ' (đề luyện thêm, cần Vé ôn thi giảng)' : '' ),
										'n'    => $n,
										'attr' => $more ? 'class="is-lock"' : '',
									);
								}
								?>
								<?php if ( $tp_chips ) : ?>
									<div class="rd-hg rd-tp-sets">
										<p class="rd-hg-h"><span class="rd-tp-ic" aria-hidden="true">🎤</span> Tập giảng từng đề ở Phòng tập giảng <?php echo cvc_rd_cnt( count( $tp_chips ), 'r2' === $cur ? 'cur' : 'off' ); // phpcs:ignore ?></p>
										<?php echo cvc_rd_exam_chips( $tp_chips ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										<p class="rd-small rd-muted">Bấm số đề để vào phòng tập với đúng đề đó: chuẩn bị, giảng theo đồng hồ từng câu rồi tự chấm. Ô viền vàng là đề luyện thêm, mở khi có Vé ôn thi giảng.</p>
										<p><a class="rd-btn is-ghost" href="<?php echo esc_url( $x['tp'] ); ?>">Bốc thăm ngẫu nhiên và thi thử giảng</a></p>
									</div>
								<?php else : ?>
									<p><a class="rd-btn is-ghost" href="<?php echo esc_url( $x['tp'] ); ?>">Bốc thăm và thi thử giảng ở Phòng tập giảng</a></p>
								<?php endif; ?>
							<?php endif; ?>
							<?php if ( $x['scope'] ) : ?>
								<details class="rd-hdocs"><summary>Phạm vi ôn tập của vị trí (phụ lục, chép nguyên văn) <span class="rd-cnt"><?php echo count( $x['scope'] ); ?></span></summary><ul class="rd-vb">
									<?php foreach ( $x['scope'] as $it ) : ?><li><?php echo function_exists( 'cvc_syl_fmt' ) ? cvc_syl_fmt( (string) ( $it['text'] ?? '' ) ) : esc_html( (string) ( $it['text'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?>
								</ul></details>
							<?php elseif ( ! empty( $x['sec']['books'] ) || ! empty( $x['sec']['topics'] ) ) : ?>
								<details class="rd-hdocs"><summary>Danh sách bài bốc thăm</summary><?php if ( function_exists( 'cvc_render_round2_lessons' ) ) { cvc_render_round2_lessons( $x['sec'], $h['info'] ); } ?></details>
							<?php endif; ?>
							<?php cvc_rd_hub_docs( 'Văn bản ôn vòng 2 của vị trí', $x['docs'] ); ?>
						</div>
					<?php endforeach; ?>
					<?php cvc_rd_r2_overview( $h['r2'], $lv_name, 'r2' === $cur ); ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * In 4 tab. $b: các khối cũ đã dựng; $c: ngữ cảnh (hub, phase, personal, gen_sets, has_official, status, rid, schedule, pdf_html, title, agency, r2_tp).
 */
function cvc_rd_print_tabs( array $b, array $c ): void {
	$g     = static fn ( string $k ): string => (string) ( $b[ $k ] ?? '' );
	$hub   = (array) ( $c['hub'] ?? array() );
	$phase = (array) ( $c['phase'] ?? array() );
	$rid   = (int) ( $c['rid'] ?? 0 );

	echo $g( 'pre' ); // phpcs:ignore WordPress.Security.EscapeOutput

	$kw   = cvc_rd_kw( $c );
	$subj = $kw['subj'];
	// Nhãn nút tab ngắn; tiêu đề H2 của từng tab theo từ khoá. Neo cố định để chia sẻ (#on-thi, #thong-tin-tuyen-dung, #tai-lieu-on-thi, #thong-bao-goc).
	$tabs = array(
		'on-thi'    => array( 'Ôn thi', 'on-thi', 'Ôn thi ' . $subj ),
		'tong-quan' => array( 'Tổng quan', 'thong-tin-tuyen-dung', 'Thông tin tuyển dụng ' . $subj ),
		'tai-lieu'  => array( 'Tài liệu và sách', 'tai-lieu-on-thi', 'Tài liệu ôn thi ' . $subj ),
		'thong-bao' => array( 'Thông báo gốc', 'thong-bao-goc', 'Thông báo tuyển dụng ' . $subj . ' (văn bản gốc)' ),
	);
	// 28/12/2026: tin xét tuyển -> tab đầu là "Chuẩn bị xét tuyển" (giữ neo #on-thi cho các liên kết cũ).
	$sel = ! empty( $c['selection'] );
	if ( $sel ) {
		$tabs['on-thi']   = array( 'Chuẩn bị xét tuyển', 'on-thi', 'Chuẩn bị xét tuyển ' . $subj );
		$tabs['tai-lieu'] = array( 'Tài liệu tham khảo', 'tai-lieu-on-thi', 'Tài liệu tham khảo ' . $subj );
	}
	$tl_ref = $hub && ! empty( $c['personal'] ) && function_exists( 'cvc_rd_render_personal_exams' );
	$tl_tab = '' !== trim( $g( 'books' ) ) || '' !== trim( (string) ( $c['pdf_html'] ?? '' ) ) || $tl_ref;
	if ( ! $tl_tab ) {
		unset( $tabs['tai-lieu'] );
	}
	// 27/12/2026 (anh Nhật): mọi tin mở tab "Ôn thi" khi vào trang (trước đây tin đang nhận hồ sơ mở "Tổng quan" trước).
	$first = 'on-thi';
	echo '<nav class="rd-tabs" role="tablist" aria-label="Các phần của trang tin" data-rd-tabs data-first="' . esc_attr( $first ) . '"><div class="rd-tabs-in" style="--rd-tn:' . (int) count( $tabs ) . '">';
	// 27/12/2026 (anh Nhật: tab phải nổi bật): mỗi tab là một ô lớn có biểu tượng + dòng mô tả ngắn (điều có thật trong tab);
	// điện thoại: 4 ô đều nhau trên một hàng, nhãn ngắn, không phải cuộn ngang.
	$n_books = function_exists( 'cvc_ts_books' ) ? count( (array) ( cvc_ts_books( $rid )['books'] ?? array() ) ) : 0;
	$tab_ui  = array(
		'on-thi'    => array( 'fa-solid fa-pen-to-square', 'Ôn thi', $hub ? 'Đề luyện, lộ trình theo vị trí' : 'Đề luyện và lộ trình ôn' ),
		'tong-quan' => array( 'fa-solid fa-circle-info', 'Tổng quan', 'Vị trí, hạn nộp, điều kiện' ),
		'tai-lieu'  => array( 'fa-solid fa-book', 'Tài liệu', $n_books > 0 ? $n_books . ' cuốn sách viết riêng' : 'Sách, tài liệu ôn tập' ),
		'thong-bao' => array( 'fa-regular fa-file-lines', 'Thông báo', 'Văn bản, tệp PDF gốc' ),
	);
	if ( $sel ) {
		$tab_ui['on-thi']   = array( 'fa-solid fa-clipboard-check', 'Xét tuyển', 'Hồ sơ, phỏng vấn, giảng thử' );
		$tab_ui['tai-lieu'] = array( 'fa-solid fa-book', 'Tài liệu', 'Sách kiến thức chung, chỉ tham khảo' );
	}
	foreach ( $tabs as $k => $t ) {
		$u = $tab_ui[ $k ] ?? array( 'fa-regular fa-circle', $t[0], '' );
		echo '<a role="tab" href="#' . esc_attr( $t[1] ) . '" data-rd-tab="' . esc_attr( $k ) . '" data-rd-anchor="' . esc_attr( $t[1] ) . '"' . ( $k === $first ? ' class="is-on" aria-selected="true"' : ' aria-selected="false"' ) . '>'
			. '<span class="rd-tab-ic" aria-hidden="true"><i class="' . esc_attr( $u[0] ) . '"></i></span>'
			. '<span class="rd-tab-tx"><b class="rd-tab-l"><span class="rd-tab-long">' . esc_html( $t[0] ) . '</span><span class="rd-tab-short" aria-hidden="true">' . esc_html( $u[1] ) . '</span></b>'
			. ( '' !== $u[2] ? '<small class="rd-tab-s">' . esc_html( $u[2] ) . '</small>' : '' ) . '</span></a>';
	}
	echo '</div></nav>';
	// 27/12/2026: dải sách & tài liệu dưới hàng tab (chỉ hiện ở tab Ôn thi / Tổng quan – JS ẩn ở tab khác).
	if ( ! $sel && function_exists( 'cvc_rd_shelf' ) ) {
		cvc_rd_shelf( $c + array( 'has_docs_tab' => isset( $tabs['tai-lieu'] ) ) );
	}
	$open = static function ( string $k ) use ( $tabs ): void {
		echo '<div class="rd-pane" id="' . esc_attr( $tabs[ $k ][1] ) . '" role="tabpanel" data-rd-pane="' . esc_attr( $k ) . '"><h2 class="rd-pane-h">' . esc_html( $tabs[ $k ][2] ) . '</h2>';
	};

	// ÔN THI.
	$open( 'on-thi' );
	if ( $sel ) {
		cvc_rd_render_selection( $c, $b );
		// Đề / lộ trình trắc nghiệm, đề luyện chung: thu gọn, ghi rõ chỉ để tham khảo. Không có bảng xếp hạng.
		$ref = cvc_rd_legacy_study( array( 'r2tp' => '' ) + $b, $phase, (array) ( $c['plan'] ?? array() ), $kw )
			. cvc_rd_gen_card( (array) ( $c['gen_sets'] ?? array() ), (string) ( $c['type'] ?? '' ), false ) . $g( 'hoso' ) . $g( 'ci' );
		if ( '' !== trim( $ref ) ) {
			echo '<details class="rd-card rd-fold"><summary>Đề trắc nghiệm kiến thức chung <small>chỉ để tham khảo, kỳ xét tuyển này không thi trắc nghiệm</small></summary>' . $ref . '</details>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( ! $tl_tab ) {
			echo '<span id="tai-lieu-on-thi" aria-hidden="true"></span>' . $g( 'popdocs' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	} else {
	// 01/01/2027 (anh Nhật, phương án A): khối "Gói ôn thi kỳ này" đầu tab Ôn thi – mọi tin có đề, mọi ngành.
	if ( function_exists( 'cvc_tin_offer_block' ) ) {
		cvc_tin_offer_block( $rid, $c );
	}
	if ( $hub ) {
		// 27/12/2026 (Claude): khối danh mục cũ (#danh-muc-on-tap) không in khi có hub, nhưng email danh mục, menu và trang bộ đề PDF vẫn trỏ tới neo này -> đặt neo ngay trên hub.
		echo '<span id="danh-muc-on-tap" class="rd-anchor" aria-hidden="true"></span>';
		cvc_rd_render_hub( $hub, $phase, $rid, $kw );
	} else {
		if ( function_exists( 'cvc_rd_render_pos_picker' ) ) {
			cvc_rd_render_pos_picker( (array) ( $c['pick'] ?? array() ), $phase );
		}
		echo cvc_rd_legacy_study( $b, $phase, (array) ( $c['plan'] ?? array() ), $kw ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	$gen    = (array) ( $c['gen_sets'] ?? array() );
	$is_ref = (bool) array_filter( $gen, static fn ( $e ) => 'reference' === ( $e['link_type'] ?? '' ) );
	if ( $is_ref ) {
		echo $g( 'r1b' ); // phpcs:ignore WordPress.Security.EscapeOutput -- tin hợp đồng: khối "Kiến thức nên ôn" riêng
	} else {
		echo cvc_rd_gen_card( $gen, (string) ( $c['type'] ?? '' ), ! empty( $c['has_official'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo $g( 'diff' ); // phpcs:ignore WordPress.Security.EscapeOutput
	// 26/12/2026 (Claude): "Hồ sơ ôn thi" + "Hồ sơ chinh phục" trùng nội dung hub -> chỉ in cho tin chưa có hub; bảng xếp hạng cuối tab.
	if ( ! $hub && '' !== trim( $g( 'hoso' ) . $g( 'ci' ) ) ) {
		echo '<details class="rd-card rd-fold"><summary>Đề luyện chung &amp; văn bản tham khảo thêm <small>ngoài nội dung ôn chính ở trên</small></summary>' . $g( 'hoso' ) . $g( 'ci' ) . '</details>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( ! $tl_tab ) {
		echo '<span id="tai-lieu-on-thi" aria-hidden="true"></span>' . $g( 'popdocs' ); // phpcs:ignore WordPress.Security.EscapeOutput -- neo cũ của tab Tài liệu vẫn tới đây
	}
	echo $g( 'lb' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';
	} // ! $sel

	// TỔNG QUAN.
	$open( 'tong-quan' );
	$rounds = (array) ( $phase['rounds'] ?? array() );
	$sched  = array_values( array_filter( (array) ( $c['schedule'] ?? array() ), 'is_array' ) );
	// 26/12/2026 (Claude, P2): "Bản đồ kỳ thi" một hàng ngang thay danh sách mốc dài; danh sách đầy đủ thu gọn bên trong.
	cvc_rd_render_exammap( $c, $phase, $sched );
	echo '<div class="rd-ov-lean">' . $g( 'overview' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo $g( 'cur' ) . $g( 'positions' ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( '' !== trim( $g( 'opp' ) ) ) {
		echo '<details class="rd-card rd-fold"><summary>Trang riêng của từng vị trí</summary>' . $g( 'opp' ) . '</details>'; // phpcs:ignore
	}
	if ( '' !== trim( $g( 'verify' ) ) ) {
		echo '<details class="rd-card rd-fold"><summary>Điểm xác minh thông báo</summary>' . $g( 'verify' ) . '</details>'; // phpcs:ignore
	}
	echo $g( 'elig' ); // phpcs:ignore WordPress.Security.EscapeOutput -- 26/12/2026 (Claude, P2): "Bạn hợp vị trí nào?" cạnh bảng vị trí (trước ở cột phải)
	// 26/12/2026 (Claude): còn hạn nộp -> "Chuẩn bị hồ sơ dự tuyển" (điểm ưu tiên, phiếu đăng ký, Mẫu 01) ngay trong Tổng quan.
	if ( ! empty( $c['is_open'] ) ) {
		echo $g( 'kit' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div>';

	// TÀI LIỆU VÀ SÁCH (26/12/2026, Claude P2: tab chỉ in khi có sách / bộ đề PDF / đề tham khảo; còn lại gộp vào cuối tab Ôn thi).
	if ( $tl_tab ) {
		$open( 'tai-lieu' );
		if ( $sel ) {
			echo '<p class="rd-small rd-muted">Sách và tài liệu kiến thức chung dưới đây chỉ để tham khảo: kỳ xét tuyển này chấm hồ sơ và phần kiểm tra, phỏng vấn của Hội đồng, không thi trắc nghiệm.</p>';
		}
		echo $g( 'books' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo (string) ( $c['pdf_html'] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo $g( 'popdocs' ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $tl_ref ) {
			$pn = array_sum( array_map( static fn ( $x ) => count( (array) ( $x['exams'] ?? array() ) ), (array) $c['personal'] ) );
			echo '<details class="rd-card rd-fold"><summary>Đề tham khảo dựng trước khi có danh mục ' . cvc_rd_cnt( $pn ) . ' <small>đã có đề bám sát danh mục ở tab Ôn thi</small></summary>'; // phpcs:ignore
			cvc_rd_render_personal_exams( (array) $c['personal'], '', '', array(), $rid, array() );
			echo '</details>';
		}
		echo '</div>';
	}

	// THÔNG BÁO GỐC.
	$open( 'thong-bao' );
	echo $g( 'docs' ) . $g( 'timeline' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';

	// Chân trang gọn (26/12/2026, Claude – claude/ke-hoach-sap-xep-trang-tin-tuyen-dung.md mục E):
	// kinh nghiệm kỳ thi mở rộng khi đã có vòng thi xong, trước đó thu gọn; gửi tài liệu + email; hồ sơ (khi hết hạn) thu gọn; khám phá thêm.
	$past = (bool) array_filter( (array) ( $phase['rounds'] ?? array() ), static fn ( $r ) => ! empty( $r['past'] ) );
	echo '<div class="rd-foot">';
	if ( '' !== trim( $g( 'xp' ) ) ) {
		echo $past ? $g( 'xp' ) : '<details class="rd-card rd-fold"><summary>Kinh nghiệm thi &amp; tôn vinh người đóng góp <small>thí sinh chia sẻ sau ngày thi</small></summary>' . $g( 'xp' ) . '</details>'; // phpcs:ignore
	}
	echo $g( 'community' ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( empty( $c['is_open'] ) && '' !== trim( $g( 'kit' ) ) ) {
		echo '<details class="rd-card rd-fold"><summary>Chuẩn bị hồ sơ dự tuyển <small>điểm ưu tiên, phiếu đăng ký</small></summary>' . $g( 'kit' ) . '</details>'; // phpcs:ignore
	}
	if ( '' !== trim( $g( 'more' ) ) ) {
		echo '<div class="rd-more">' . $g( 'more' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo $g( 'rest' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	cvc_rd_render_mbar( $c, $phase );
}

/**
 * 26/12/2026 (Claude) – Thanh hành động dính đáy trên điện thoại: còn hạn -> "Còn N ngày nộp hồ sơ · Hồ sơ & điều kiện";
 * đang ôn -> "Thi vòng X dd/mm · Ôn ngay"; không có gì cần làm -> không in. Nút mở đúng tab qua neo (JS tab sẵn có).
 */
function cvc_rd_render_mbar( array $c, array $phase ): void {
	$days = $c['days_left'] ?? null;
	$cur  = (string) ( $phase['current'] ?? '' );
	$r    = (array) ( $phase['rounds'][ $cur ] ?? array() );
	if ( ! empty( $c['is_open'] ) && null !== $days && $days >= 0 ) {
		$txt = 0 === (int) $days ? 'Hạn nộp hồ sơ: hôm nay' : 'Còn <b>' . (int) $days . ' ngày</b> nộp hồ sơ';
		$btn = array( '#chuan-bi-ho-so', 'Hồ sơ & điều kiện' );
	} elseif ( ! empty( $c['selection'] ) ) {
		return; // 28/12/2026: tin xét tuyển hết hạn nộp – không có "Ôn vòng … ngay"
	} elseif ( ! empty( $phase['active'] ) && $r ) {
		$txt = esc_html( ucfirst( (string) ( $r['name'] ?? 'vòng thi' ) ) ) . ( ! empty( $r['when'] ) ? ' · <b>' . esc_html( (string) $r['when'] ) . '</b>' : '' );
		$btn = array( '#' . (string) ( $r['anchor'] ?? 'on-thi' ), (string) ( $r['label'] ?? 'Ôn thi' ) . ' ngay' );
	} else {
		return;
	}
	echo '<div class="rd-mbar" role="region" aria-label="Việc cần làm"><span class="rd-mbar-t">' . $txt . '</span><a class="rd-mbar-b" href="' . esc_attr( $btn[0] ) . '" data-cvc-go="rd-mbar">' . esc_html( $btn[1] ) . ' →</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/** Nút tải bộ đề PDF bám sát danh mục (một chỗ, ở tab Tài liệu). */
function cvc_rd_hub_pdf_html( array $plan, int $rid ): string {
	if ( ! function_exists( 'cvc_pdf_set_slugs_for_recruitment' ) || ! function_exists( 'cvc_pdf_button' ) ) {
		return '';
	}
	$sets = array_filter( cvc_pdf_set_slugs_for_recruitment( $rid ), static fn ( $k ) => 0 === strpos( (string) $k, 'danh-muc' ), ARRAY_FILTER_USE_KEY );
	if ( ! $sets ) {
		return '';
	}
	$rows = array();
	foreach ( (array) ( $plan['round_1']['positions'] ?? array() ) as $pos ) {
		$gk = 'danh-muc-' . strtolower( (string) ( $pos['key'] ?? '' ) );
		if ( ! empty( $sets[ $gk ] ) ) {
			$rows[] = '<p class="rd-pe-pdf"><b class="rd-syl-pdf-t">' . esc_html( trim( (string) preg_replace( '/\s*\(mã số[^)]*\)/iu', '', (string) ( $pos['title'] ?? '' ) ) ) ) . '</b> ' . cvc_pdf_button( 'recruitment', $rid, array( 'group' => $gk, 'label' => 'Tải trọn bộ đề PDF (có đáp án)', 'variant' => 'dap-an' ) ) . '</p>';
		}
	}
	if ( ! $rows && ! empty( $sets['danh-muc'] ) ) {
		$rows[] = '<p class="rd-pe-pdf">' . cvc_pdf_button( 'recruitment', $rid, array( 'group' => 'danh-muc', 'label' => 'Tải trọn bộ đề PDF (có đáp án)', 'variant' => 'dap-an' ) ) . '</p>';
	}
	if ( ! $rows ) {
		return '';
	}
	return '<section class="rd-card" id="bo-de-pdf" aria-labelledby="rd-pdf-h"><div class="rd-card-head"><h2 id="rd-pdf-h"><span class="rd-ico" aria-hidden="true">⤓</span>Bộ đề PDF bám sát danh mục</h2></div><div class="rd-card-body">' . implode( '', $rows ) . '<p class="rd-small rd-muted">Mỗi bộ gồm đề 2 phần của cấp học; phiếu tô và đáp án tách theo phần.</p></div></section>';
}


/**
 * 26/12/2026 (Claude, P2) – "Bản đồ kỳ thi": Nộp hồ sơ → các vòng (cấu trúc đề, điều kiện đỗ) → Kết quả, tô mốc hiện tại,
 * kèm "điểm cần chú ý" (luật đỗ, trường hợp miễn); lịch đủ theo thông báo thu gọn bên dưới. Dữ liệu: phase.rounds,
 * plan.exam_format (parts / pass_rule / exemptions), schedule, deadline. Không có vòng nào -> in danh sách mốc như cũ.
 */
function cvc_rd_render_exammap( array $c, array $phase, array $sched ): void {
	$rounds = (array) ( $phase['rounds'] ?? array() );
	if ( ! $rounds && ! $sched ) {
		return;
	}
	$fmt  = (array) ( $c['plan']['exam_format'] ?? array() );
	$cur  = (string) ( $phase['current'] ?? '' );
	$open = ! empty( $c['is_open'] );
	$dl   = (string) ( $c['deadline'] ?? '' );
	$days = $c['days_left'] ?? null;
	$steps = array();
	if ( '' !== $dl || $open ) {
		$steps[] = array( 'Nộp hồ sơ', '' !== $dl ? 'Hạn ' . wp_date( 'd/m/Y', strtotime( $dl ) ) : 'Theo thông báo', $open && null !== $days ? ( 0 === (int) $days ? 'Hạn cuối hôm nay' : 'Còn ' . (int) $days . ' ngày' ) : '', $open ? 'is-cur' : 'is-done' );
	}
	foreach ( $rounds as $k => $r ) {
		$sub = '';
		if ( 'r1' === $k ) {
			$bits = array();
			$parts = array_values( array_filter( (array) ( $fmt['parts'] ?? array() ), 'is_array' ) );
			foreach ( $parts as $i => $p ) {
				$bits[] = ( count( $parts ) > 1 ? 'Phần ' . ( $i + 1 ) . ': ' : '' ) . ( ! empty( $p['questions'] ) ? (int) $p['questions'] . ' câu' : (string) ( $p['name'] ?? '' ) ) . ( ! empty( $p['minutes'] ) ? ' / ' . (int) $p['minutes'] . "'" : '' );
			}
			$sub = implode( ' · ', $bits );
		}
		$state = ! empty( $r['past'] ) ? 'is-done' : ( ! $open && $k === $cur ? 'is-cur' : '' );
		$steps[] = array( ucfirst( (string) ( $r['name'] ?? $k ) ), '' !== (string) ( $r['when'] ?? '' ) ? (string) $r['when'] : 'Chưa có ngày', $sub, $state );
	}
	// Vòng có trong lịch nhưng chưa có dữ liệu ôn (vd vòng 2 chưa có danh mục): vẫn hiện trên bản đồ.
	foreach ( array( 'r1' => 1, 'r2' => 2 ) as $rk => $rn ) {
		if ( isset( $rounds[ $rk ] ) ) {
			continue;
		}
		foreach ( $sched as $x ) {
			if ( preg_match( '/^\s*(?:tổ chức\s+)?thi\s+vòng\s*' . $rn . '\b/iu', (string) ( $x['event'] ?? '' ) ) ) {
				$steps[] = array( 'Vòng ' . $rn, (string) ( $x['time'] ?? '' ), cvc_rd_clip( trim( (string) preg_replace( '/^\s*(?:tổ chức\s+)?thi\s+vòng\s*\d+\s*/iu', '', (string) $x['event'] ), ' :,.' ), 60 ), '' );
				break;
			}
		}
	}
	// Kết quả: mốc trúng tuyển cuối cùng (không lấy "công bố kết quả ngay sau khi thi" của một vòng).
	$res = null;
	foreach ( $sched as $x ) {
		$ev = (string) ( $x['event'] ?? '' );
		if ( preg_match( '/trúng tuyển|kết quả tuyển dụng/iu', $ev ) && ! preg_match( '/^\s*(?:tổ chức\s+)?thi\s+vòng/iu', $ev ) ) {
			$res = $x;
		}
	}
	if ( $res ) {
		$steps[] = array( 'Kết quả trúng tuyển', (string) ( $res['time'] ?? '' ), '', '' );
	}
	$notes = array();
	if ( ! empty( $fmt['pass_rule'] ) ) {
		$notes[] = 'Điểm đạt: ' . (string) $fmt['pass_rule'];
	}
	$ex = array_values( array_filter( (array) ( $fmt['exemptions'] ?? array() ), 'is_string' ) );
	if ( $ex ) {
		$notes[] = 'Có ' . count( $ex ) . ' trường hợp được miễn phần ngoại ngữ / tin học – xem thông báo gốc';
	}
	echo '<section class="rd-card rd-map" id="lich-thi" aria-labelledby="rd-map-h"><div class="rd-card-head"><h2 id="rd-map-h"><span class="rd-ico" aria-hidden="true">◷</span>Bản đồ kỳ thi</h2></div><div class="rd-card-body">';
	if ( $steps ) {
		echo '<ol class="rd-map-steps">';
		foreach ( $steps as $i => $st ) {
			echo '<li class="' . esc_attr( $st[3] ) . '"><span class="rd-map-n" aria-hidden="true">' . ( 'is-done' === $st[3] ? '✓' : (int) ( $i + 1 ) ) . '</span><b>' . esc_html( $st[0] ) . '</b><small>' . esc_html( $st[1] ) . '</small>' . ( '' !== $st[2] ? '<em>' . esc_html( $st[2] ) . '</em>' : '' ) . ( 'is-cur' === $st[3] ? '<i class="rd-map-now">Đang ở đây</i>' : '' ) . '</li>';
		}
		echo '</ol>';
	}
	if ( $notes ) {
		echo '<ul class="rd-map-notes">';
		foreach ( $notes as $n ) {
			echo '<li>' . esc_html( $n ) . '</li>';
		}
		echo '</ul>';
	}
	if ( $sched ) {
		echo '<details class="rd-map-full"><summary>Xem đủ ' . count( $sched ) . ' mốc theo kế hoạch trong thông báo</summary><ol class="rd-tl-list">';
		foreach ( $sched as $x ) {
			$ev  = (string) ( $x['event'] ?? '' );
			$hot = (bool) preg_match( '/^\s*(?:tổ chức\s+)?thi\s+vòng/iu', $ev );
			echo '<li' . ( $hot ? ' class="is-exam"' : '' ) . '><b>' . esc_html( (string) ( $x['time'] ?? '' ) ) . '</b><span>' . esc_html( $ev ) . '</span></li>';
		}
		echo '</ol><p class="rd-muted rd-small">Theo kế hoạch trong thông báo tuyển dụng; ngày giờ chính thức theo thông báo của Hội đồng.</p></details>';
	}
	echo '</div></section>';
}

/**
 * 28/12/2026 (anh Nhật "Làm cả hai"): tin xét tuyển (thông báo không có vòng thi trắc nghiệm – thường là trường cao đẳng,
 * đại học, viện, bệnh viện tuyển người có bằng cấp cao) -> tab "Chuẩn bị xét tuyển" thay tab Ôn thi: các vòng theo thông báo,
 * hồ sơ và cách tính điểm, luyện phỏng vấn, giảng thử (vị trí giảng dạy), câu hỏi chuyên môn nên chuẩn bị.
 * Không mời làm đề trắc nghiệm / bảng xếp hạng; đề và sách kiến thức chung thu gọn, ghi rõ chỉ để tham khảo.
 */
function cvc_rd_sel_kind( array $c ): array {
	$txt = mb_strtolower( implode( ' ', array_merge( array( (string) ( $c['title'] ?? '' ), (string) ( $c['agency'] ?? '' ) ), array_map( 'strval', (array) ( $c['pos_names'] ?? array() ) ) ) ) );
	return array(
		'teach'    => (bool) preg_match( '/giảng\s*viên|giáo\s*viên|trợ\s*giảng|giảng\s*dạy/u', $txt ),
		'research' => (bool) preg_match( '/nghiên\s*cứu\s*viên|nghiên\s*cứu|tiến\s*sĩ|giáo\s*sư|visiting/u', $txt ),
		'medical'  => (bool) preg_match( '/bác\s*sĩ|bác\s*sỹ|điều\s*dưỡng|hộ\s*sinh|dược\s*sĩ|y\s*sĩ|kỹ\s*thuật\s*viên|bệnh\s*viện|trung\s*tâm\s*y\s*tế/u', $txt ),
	);
}

function cvc_rd_render_selection( array $c, array $b ): void {
	$g      = static fn ( string $k ): string => (string) ( $b[ $k ] ?? '' );
	$rid    = (int) ( $c['rid'] ?? 0 );
	$rounds = array_values( array_filter( (array) ( $c['sel_rounds'] ?? array() ), static fn ( $r ) => is_array( $r ) && '' !== trim( (string) ( $r['name'] ?? '' ) ) ) );
	$docs   = array_values( array_filter( array_map( 'strval', (array) ( $c['sel_docs'] ?? array() ) ), static fn ( $x ) => '' !== trim( $x ) ) );
	$k      = cvc_rd_sel_kind( $c );
	$txt    = static fn ( string $s ): string => function_exists( 'cvc_notice_text' ) ? (string) cvc_notice_text( $s ) : esc_html( $s );
	$interv = (bool) array_filter( $rounds, static fn ( $r ) => (bool) preg_match( '/phỏng\s*vấn|trao\s*đổi|sát\s*hạch/iu', implode( ' ', array_map( 'strval', array_filter( $r, 'is_string' ) ) ) ) );
	$tp_pre = '' !== trim( $g( 'r2tp' ) ); // kỳ đã cài sẵn ở Phòng tập giảng (khối riêng, giữ nguyên)
	?>
	<span id="chuan-bi-xet-tuyen" class="rd-anchor" aria-hidden="true"></span>
	<section class="rd-card rd-sel" aria-labelledby="rd-sel-h">
		<div class="rd-card-body">
			<p class="rd-sel-lead" id="rd-sel-h"><b>Kỳ này xét tuyển, không thi trắc nghiệm.</b> Hội đồng chấm hồ sơ (văn bằng, kết quả học tập, kinh nghiệm, công trình) và phần kiểm tra, phỏng vấn hoặc giảng thử. Phần dưới giúp bạn chuẩn bị đúng những việc đó.</p>
			<?php if ( $rounds ) : ?>
				<h3 class="rd-sel-h3">Các vòng theo thông báo</h3>
				<ol class="rd-rounds">
					<?php foreach ( $rounds as $r ) : ?>
						<li><b><?php echo esc_html( (string) $r['name'] ); ?></b>
							<?php foreach ( array( 'format' => 'Hình thức', 'content' => 'Nội dung', 'duration' => 'Thời gian', 'scoring' => 'Thang điểm / điều kiện đạt' ) as $f => $lbl ) : ?>
								<?php if ( ! empty( $r[ $f ] ) && is_string( $r[ $f ] ) ) : ?><p><span><?php echo esc_html( $lbl ); ?>:</span> <?php echo $txt( (string) $r[ $f ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
							<?php endforeach; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php else : ?>
				<p class="rd-small rd-muted">Thông báo chưa ghi rõ các vòng xét; đọc văn bản gốc ở tab Thông báo hoặc hỏi đơn vị tuyển dụng.</p>
			<?php endif; ?>

			<h3 class="rd-sel-h3">1. Hồ sơ và cách tính điểm</h3>
			<ul class="rd-list">
				<li>Đối chiếu văn bằng, chuyên ngành đào tạo và trình độ với đúng vị trí trong thông báo; sai chuyên ngành là bị loại từ vòng hồ sơ.</li>
				<li>Chuẩn bị bảng điểm, xếp loại tốt nghiệp và bản sao có chứng thực; nhiều trường, viện tính điểm học tập vào kết quả xét.</li>
				<li>Ngoại ngữ, tin học, chứng chỉ chuyên môn: chỉ nộp loại thông báo yêu cầu, đúng cấp độ.</li>
				<?php if ( $k['teach'] || $k['research'] ) : ?><li>Lập danh mục bài báo, đề tài, sách, giải thưởng (năm, nơi đăng, vai trò của bạn) và mang bản minh chứng.</li><?php endif; ?>
				<?php if ( $k['medical'] ) : ?><li>Kiểm tra chứng chỉ hành nghề, giấy phép hành nghề, chứng nhận đào tạo liên tục còn hạn theo yêu cầu vị trí.</li><?php endif; ?>
				<li>Giấy tờ chứng minh đối tượng ưu tiên (nếu có) để được cộng điểm.</li>
			</ul>
			<?php if ( $docs ) : ?>
				<details class="rd-hdocs"><summary>Giấy tờ thông báo yêu cầu <small>(<?php echo (int) count( $docs ); ?> loại)</small></summary>
					<ol class="rd-list is-num"><?php foreach ( $docs as $line ) : ?><li><?php echo $txt( $line ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endforeach; ?></ol>
				</details>
			<?php endif; ?>
			<?php if ( ! empty( $c['is_open'] ) ) : ?><p><a class="rd-btn is-ghost" href="#chuan-bi-ho-so" data-cvc-go="rd-sel-kit">Phiếu đăng ký, điểm ưu tiên, mẫu hồ sơ →</a></p><?php endif; ?>

			<h3 class="rd-sel-h3">2. Phỏng vấn<?php echo $interv ? '' : ' <small class="rd-muted">(nếu Hội đồng tổ chức)</small>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></h3>
			<p>Câu thường gặp: giới thiệu bản thân và lý do chọn đơn vị, hiểu biết về nhiệm vụ của vị trí, một tình huống trong công việc, định hướng 3–5 năm tới. Tập nói thành tiếng theo đồng hồ để câu trả lời gọn và có ví dụ.</p>
			<p><a class="rd-btn is-gold" href="<?php echo esc_url( function_exists( 'cvc_ir_url' ) ? cvc_ir_url( 'CHUNG', $rid ) : home_url( '/phong-phong-van/' ) ); ?>" data-cvc-go="rd-sel-ir">Luyện phỏng vấn: bốc thăm 3 câu, tự chấm, AI nhận xét</a></p>

			<?php if ( $k['teach'] && ! $tp_pre ) : ?>
				<h3 class="rd-sel-h3">3. Giảng thử</h3>
				<p>Vị trí giảng dạy thường phải giảng thử một bài hoặc một nội dung do Hội đồng chọn. Chuẩn bị sẵn 2–3 bài trong học phần bạn sẽ dạy: mục tiêu, dàn ý, ví dụ, câu hỏi cho người học, và tập trình bày đúng thời gian.</p>
				<?php if ( function_exists( 'cvc_tp_url' ) ) : ?><p><a class="rd-btn is-ghost" href="<?php echo esc_url( cvc_tp_url() ); ?>" data-cvc-go="rd-sel-tp">Tập giảng theo đồng hồ, tự chấm theo phiếu →</a></p><?php endif; ?>
			<?php endif; ?>

			<h3 class="rd-sel-h3"><?php echo $k['teach'] && ! $tp_pre ? '4' : '3'; ?>. Câu hỏi chuyên môn nên chuẩn bị</h3>
			<ul class="rd-list">
				<?php if ( $k['teach'] || $k['research'] ) : ?>
					<li>Hướng nghiên cứu của bạn, kết quả chính và kế hoạch đề tài, công bố trong 2–3 năm tới.</li>
					<li>Học phần bạn có thể đảm nhận, cách bạn thiết kế đề cương và đánh giá người học.</li>
					<li>Bạn đóng góp gì cho khoa, bộ môn: hợp tác, hướng dẫn sinh viên, kết nối doanh nghiệp.</li>
				<?php endif; ?>
				<?php if ( $k['medical'] ) : ?>
					<li>Xử trí một tình huống chuyên môn thường gặp ở khoa bạn dự tuyển, theo quy trình, phác đồ hiện hành.</li>
					<li>Quy định về y đức, giao tiếp với người bệnh, an toàn người bệnh và kiểm soát nhiễm khuẩn.</li>
				<?php endif; ?>
				<li>Chức năng, nhiệm vụ của đơn vị tuyển dụng và của vị trí: đọc trang giới thiệu của đơn vị trước khi đi.</li>
				<li>Quy định cơ bản về viên chức: quyền, nghĩa vụ, những việc viên chức không được làm.</li>
			</ul>
		</div>
	</section>
	<?php
	echo $g( 'r2tp' ); // phpcs:ignore WordPress.Security.EscapeOutput -- kỳ có vòng thực hành giảng dạy đã cài sẵn
}
