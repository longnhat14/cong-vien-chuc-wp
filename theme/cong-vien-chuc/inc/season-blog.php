<?php
/**
 * Blog theo mùa thi (19/12/2026 - PR E, anh Nhật: tự viết, tự đăng, không cần duyệt).
 *
 * 1. Đề tài theo kỳ thi đang mở (tỉnh × lĩnh vực × viên chức/công chức) + 5 bài 2027 - lấy từ GET /api/blog/briefs.
 * 2. Mỗi giờ: nếu bộ viết bài AI (plugin PCTech AI SEO) đang rảnh -> tạo cụm từ khóa + gửi viết 1 bài.
 *    Bài 2027 trước; bài theo mùa tối đa 1 bài / ngày. Plugin tự hẹn giờ đăng, cách nhau 8 giờ (ai_publish_gap).
 * 3. Dữ kiện chính thức (tin, văn bản, Điều luật) đưa vào đề bài qua bộ lọc 'pcseo_brief' (bản vá plugin,
 *    docs/pcseo-0.13.1-cvc-brief-filter.diff).
 * 4. Chốt chặn trước khi đăng: mọi ngày tháng / số hiệu văn bản trong bài phải có trong dữ kiện; sai -> giữ bản nháp + ghi nhật ký.
 * 5. Bài 2026 đang kéo khách hiện hộp trỏ sang bài 2027 khi bài mới đã đăng.
 * Nhóm bài (post meta cvc_blog_cohort = season | y2027) để đo lượt bấm theo tuần (inc/admin - Tình trạng index).
 *
 * @package CongVienChuc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_SB_OPT  = 'cvc_sb_state';
const CVC_SB_HOOK = 'cvc_sb_tick';
const CVC_SB_RUN  = 5; // run_id của cụm "Nhập tay" trong plugin.

function cvc_sb_state(): array {
	$s = get_option( CVC_SB_OPT, array() );

	return is_array( $s ) ? $s + array( 'done' => array(), 'cluster' => array(), 'log' => array(), 'next' => array(), 'last_season' => '' ) : array( 'done' => array(), 'cluster' => array(), 'log' => array(), 'next' => array(), 'last_season' => '' );
}

function cvc_sb_save( array $s ): void {
	$s['log'] = array_slice( (array) $s['log'], -60 );
	update_option( CVC_SB_OPT, $s, false );
}

function cvc_sb_log( array &$s, string $msg ): void {
	$s['log'][] = wp_date( 'd/m H:i' ) . ' ' . $msg;
}

add_action(
	'init',
	static function (): void {
		if ( ! wp_next_scheduled( CVC_SB_HOOK ) ) {
			wp_schedule_event( time() + 300, 'hourly', CVC_SB_HOOK );
		}
	}
);
add_action( CVC_SB_HOOK, 'cvc_sb_tick' );

/** @return array<int, array<string, mixed>> */
function cvc_sb_items( string $set ): array {
	if ( ! function_exists( 'cvc_ci_api' ) ) {
		return array();
	}
	$r = cvc_ci_api( '/api/blog/briefs', array( 'set' => $set ), null, 30, 1800 );

	return $r['ok'] ? (array) ( $r['data']['data']['items'] ?? array() ) : array();
}

/** Bộ viết bài đang có job chưa xong? */
function cvc_sb_busy(): bool {
	global $wpdb;
	$t = PCSEO_Writer::table();

	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status NOT IN ('done','failed','cancelled','error')" ) > 0; // phpcs:ignore
}

/** Đã có bài / cụm cùng từ khóa chính? */
function cvc_sb_exists( string $kw ): bool {
	global $wpdb;
	$ascii = class_exists( 'PCSEO_Text' ) ? PCSEO_Text::ascii( $kw ) : remove_accents( mb_strtolower( $kw ) );

	return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . PCSEO_Cluster::table() . ' WHERE head_ascii = %s AND plan_status IN (%s,%s,%s,%s) LIMIT 1', $ascii, 'writing', 'draft', 'scheduled', 'published' ) ); // phpcs:ignore
}

/** Tạo cụm + từ khóa trong plugin rồi gửi viết. @return int|WP_Error cluster id */
function cvc_sb_enqueue( array $it ) {
	global $wpdb;
	$ascii = static fn( string $k ): string => class_exists( 'PCSEO_Text' ) ? PCSEO_Text::ascii( $k ) : remove_accents( mb_strtolower( $k ) );
	$kw    = (string) $it['keyword'];
	$kws   = array_values( array_unique( array_merge( array( $kw ), (array) ( $it['secondary'] ?? array() ) ) ) );
	$wpdb->insert(
		PCSEO_Cluster::table(),
		array(
			'run_id' => CVC_SB_RUN, 'head_keyword' => $kw, 'head_ascii' => $ascii( $kw ), 'tokens' => $ascii( $kw ), 'intent' => 'informational',
			'keywords' => count( $kws ), 'coverage' => 'new', 'score_detail' => 'Theo mùa thi (' . (string) $it['cohort'] . ')', 'status' => 'approved',
			'approved_at' => current_time( 'mysql' ),
		)
	);
	$cid = (int) $wpdb->insert_id;
	if ( $cid <= 0 ) {
		return new WP_Error( 'cvc_sb', 'Không tạo được cụm từ khóa.' );
	}
	foreach ( $kws as $k ) {
		$wpdb->insert(
			PCSEO_Research::kw_table(),
			array( 'run_id' => CVC_SB_RUN, 'keyword' => $k, 'keyword_ascii' => $ascii( $k ), 'seed' => $kw, 'sources' => 'manual', 'intent' => 'informational', 'status' => 'approved', 'cluster_id' => $cid )
		);
	}
	$provider = class_exists( 'PCSEO_Autopilot' ) ? PCSEO_Autopilot::provider() : 'deepseek';
	$n        = PCSEO_Writer::enqueue( array( $cid ), $provider, '', array( 'user' => 1 ) );
	if ( is_wp_error( $n ) || ! $n ) {
		$wpdb->update( PCSEO_Cluster::table(), array( 'status' => 'rejected' ), array( 'id' => $cid ) );

		return is_wp_error( $n ) ? $n : new WP_Error( 'cvc_sb', 'Plugin không nhận job.' );
	}

	return $cid;
}

function cvc_sb_tick( bool $force = false ): string {
	if ( ! class_exists( 'PCSEO_Writer' ) || ! class_exists( 'PCSEO_Cluster' ) ) {
		return 'Thiếu plugin viết bài.';
	}
	if ( cvc_sb_busy() ) {
		return 'Bộ viết bài đang bận.';
	}
	$s     = cvc_sb_state();
	$today = wp_date( 'Y-m-d' );
	$pick  = null;
	foreach ( cvc_sb_items( 'y2027' ) as $it ) {
		if ( empty( $s['done'][ $it['key'] ] ) ) {
			$pick = $it;
			break;
		}
	}
	if ( ! $pick && ( $force || $s['last_season'] !== $today ) ) {
		foreach ( cvc_sb_items( 'season' ) as $it ) {
			$d = $s['done'][ $it['key'] ] ?? null;
			if ( $d && ( time() - (int) $d['at'] ) < 60 * DAY_IN_SECONDS ) {
				continue;
			}
			if ( cvc_sb_exists( (string) $it['keyword'] ) ) {
				$s['done'][ $it['key'] ] = array( 'cid' => 0, 'at' => time() );
				continue;
			}
			$pick = $it;
			break;
		}
	}
	if ( ! $pick ) {
		cvc_sb_save( $s );

		return 'Không có đề tài mới.';
	}
	$cid = cvc_sb_enqueue( $pick );
	if ( is_wp_error( $cid ) ) {
		cvc_sb_log( $s, 'Lỗi gửi viết "' . $pick['keyword'] . '": ' . $cid->get_error_message() );
		cvc_sb_save( $s );

		return $cid->get_error_message();
	}
	$s['done'][ $pick['key'] ] = array( 'cid' => $cid, 'at' => time() );
	$s['cluster'][ $cid ]      = array(
		'key' => (string) $pick['key'], 'cohort' => (string) $pick['cohort'], 'keyword' => (string) $pick['keyword'],
		'angle' => (string) ( $pick['angle'] ?? '' ), 'official' => (string) $pick['official'], 'replaces' => (array) ( $pick['replaces'] ?? array() ),
		'secondary' => (array) ( $pick['secondary'] ?? array() ),
	);
	if ( 'season' === $pick['cohort'] ) {
		$s['last_season'] = $today;
	}
	cvc_sb_log( $s, 'Gửi viết "' . $pick['keyword'] . '" (cụm #' . $cid . ').' );
	cvc_sb_save( $s );

	return 'Gửi viết: ' . $pick['keyword'];
}

/** Đưa dữ kiện chính thức + góc độ vào đề bài của job thuộc cụm theo mùa. */
add_filter(
	'pcseo_brief',
	static function ( array $b, $job ): array {
		$c = cvc_sb_state()['cluster'][ (int) ( $job->cluster_id ?? 0 ) ] ?? null;
		if ( ! $c ) {
			return $b;
		}
		$b['official']  = (string) $c['official'];
		$b['angle']     = (string) $c['angle'];
		$b['secondary'] = array_values( array_unique( array_merge( (array) $c['secondary'], (array) ( $b['secondary'] ?? array() ) ) ) );
		$b['year']      = 'y2027' === $c['cohort'] ? 2027 : (int) wp_date( 'Y' );
		// Trang nội bộ có trong dữ kiện (tin, trang tỉnh, trang ngành, văn bản, đề ôn) -> được phép đặt liên kết.
		$seen = array_column( (array) ( $b['links'] ?? array() ), 'url' );
		foreach ( preg_split( '/\n/u', (string) $c['official'] ) as $line ) {
			if ( ! preg_match( '#https://congvienchuc\.com/[^\s;,)]+#u', $line, $m ) || in_array( $m[0], $seen, true ) || count( $seen ) >= 16 ) {
				continue;
			}
			$m[0]  = rtrim( $m[0], ':.' );
			$parts = preg_split( '/\s—\s|;\s|:\shttps/u', $line );
			$title = trim( (string) preg_replace( '/^[-\s]+|^[A-ZÀ-Ỹ ]+:\s*/u', '', (string) ( 0 === strpos( $line, 'QUY ĐỊNH' ) ? ( $parts[1] ?? '' ) : $parts[0] ) ) );
			if ( '' === $title || mb_strlen( $title ) < 6 ) {
				continue;
			}
			$b['links'][] = array( 'title' => mb_substr( $title, 0, 140 ), 'url' => $m[0], 'type' => 'Dữ kiện' );
			$seen[]       = $m[0];
		}

		return $b;
	},
	10,
	2
);

/** Cụm theo mùa của 1 bài (qua job của plugin). */
function cvc_sb_cluster_of_post( int $post_id ): ?array {
	$job = (int) get_post_meta( $post_id, '_pcseo_ai_job', true );
	if ( $job <= 0 || ! class_exists( 'PCSEO_Writer' ) ) {
		return null;
	}
	$j = PCSEO_Writer::get( $job );

	return $j ? ( cvc_sb_state()['cluster'][ (int) $j->cluster_id ] ?? null ) : null;
}

/** Chuẩn hóa để so: bỏ dấu cách, viết thường, ngày dd/mm/yyyy -> d/m/yyyy. */
function cvc_sb_norm( string $x ): string {
	$x = (string) preg_replace_callback( '#(?<!\d)0?(\d{1,2})/0?(\d{1,2})/(\d{4})(?!\d)#', static fn( $m ) => (int) $m[1] . '/' . (int) $m[2] . '/' . $m[3], $x );
	$x = mb_strtolower( (string) preg_replace( '/\s+/u', '', $x ) );

	return str_replace( array( 'đ', 'Đ' ), 'd', $x );
}

/**
 * Ngày tháng + số hiệu văn bản trong bài không có trong dữ kiện. @return string[]
 */
function cvc_sb_unknown_refs( string $html, string $official ): array {
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	$text = (string) preg_replace_callback( '/ngày\s+(\d{1,2})\s+tháng\s+(\d{1,2})\s+năm\s+(\d{4})/u', static fn( $m ) => $m[1] . '/' . $m[2] . '/' . $m[3], $text );
	$ref  = cvc_sb_norm( (string) preg_replace_callback( '/ngày\s+(\d{1,2})\s+tháng\s+(\d{1,2})\s+năm\s+(\d{4})/u', static fn( $m ) => $m[1] . '/' . $m[2] . '/' . $m[3], $official ) );
	$ref .= '|' . cvc_sb_norm( wp_date( 'd/m/Y' ) );
	$bad  = array();
	preg_match_all( '#\b\d{1,2}/\d{1,2}/\d{4}\b#u', $text, $d );
	preg_match_all( '#\b\d{1,4}/(?:\d{4}/)?[A-ZĐ][A-ZĐa-zđ0-9]*(?:-[A-ZĐ][A-ZĐa-zđ0-9]*)+#u', $text, $n );
	foreach ( array_unique( array_merge( $d[0], $n[0] ) ) as $x ) {
		if ( false === strpos( $ref, cvc_sb_norm( $x ) ) ) {
			$bad[] = $x;
		}
	}

	return $bad;
}

/** Chốt chặn: bài theo mùa sắp đăng / hẹn giờ mà có ngày hoặc số hiệu ngoài dữ kiện -> giữ bản nháp. */
add_filter(
	'wp_insert_post_data',
	static function ( array $data, array $postarr ): array {
		$id = (int) ( $postarr['ID'] ?? 0 );
		if ( $id <= 0 || 'post' !== ( $data['post_type'] ?? '' ) || ! in_array( $data['post_status'] ?? '', array( 'publish', 'future' ), true ) ) {
			return $data;
		}
		if ( in_array( get_post_status( $id ), array( 'publish', 'future' ), true ) ) {
			return $data; // đã qua chốt chặn trước đó (sửa tay sau khi đăng).
		}
		$c = cvc_sb_cluster_of_post( $id );
		if ( ! $c ) {
			return $data;
		}
		$bad = cvc_sb_unknown_refs( (string) wp_unslash( $data['post_content'] ), (string) $c['official'] );
		if ( $bad ) {
			$data['post_status'] = 'draft';
			$s                   = cvc_sb_state();
			cvc_sb_log( $s, 'Giữ bản nháp #' . $id . ' "' . $c['keyword'] . '": ngày / số hiệu không có trong dữ kiện: ' . implode( ', ', array_slice( $bad, 0, 8 ) ) );
			cvc_sb_save( $s );
		}

		return $data;
	},
	20,
	2
);

/** Đăng / hẹn giờ xong: gắn nhóm bài + nối bài 2026 -> bài 2027. */
add_action(
	'transition_post_status',
	static function ( string $new, string $old, WP_Post $post ): void {
		if ( 'post' !== $post->post_type || ! in_array( $new, array( 'publish', 'future' ), true ) ) {
			return;
		}
		$c = cvc_sb_cluster_of_post( (int) $post->ID );
		if ( ! $c ) {
			return;
		}
		update_post_meta( $post->ID, 'cvc_blog_cohort', $c['cohort'] );
		update_post_meta( $post->ID, 'cvc_sb_key', $c['key'] );
		if ( ! empty( $c['replaces'] ) ) {
			$s = cvc_sb_state();
			foreach ( (array) $c['replaces'] as $slug ) {
				$s['next'][ (string) $slug ] = (int) $post->ID;
			}
			cvc_sb_log( $s, ( 'future' === $new ? 'Hẹn đăng' : 'Đã đăng' ) . ' #' . $post->ID . ' "' . $post->post_title . '".' );
			cvc_sb_save( $s );
		}
	},
	10,
	3
);

/** Bài 2026 đang kéo khách: hộp trỏ sang bài 2027 (chỉ khi bài 2027 đã đăng). */
add_filter(
	'the_content',
	static function ( string $html ): string {
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $html;
		}
		$next = (int) ( cvc_sb_state()['next'][ (string) get_post_field( 'post_name', get_the_ID() ) ] ?? 0 );
		if ( $next <= 0 || 'publish' !== get_post_status( $next ) ) {
			return $html;
		}
		$box = '<aside class="cvc-next-year" style="margin:0 0 20px;padding:14px 16px;border:1px solid #e8d7a8;border-radius:10px;background:#fff9ea">'
			. '<p style="margin:0 0 4px;font-weight:700;color:#14284b">Đang chuẩn bị cho kỳ thi năm 2027?</p>'
			. '<p style="margin:0"><a href="' . esc_url( get_permalink( $next ) ) . '" style="color:#a46c00;font-weight:700">' . esc_html( get_the_title( $next ) ) . ' →</a></p></aside>';

		return $box . $html;
	},
	9
);

/** Nhóm bài trong REST (Laravel đọc khi đồng bộ ngày đăng để đo theo nhóm). */
add_action(
	'rest_api_init',
	static function (): void {
		register_rest_field(
			'post',
			'cvc_cohort',
			array(
				'get_callback' => static fn( array $p ): string => (string) get_post_meta( (int) $p['id'], 'cvc_blog_cohort', true ),
				'schema'       => array( 'type' => 'string', 'context' => array( 'view' ), 'readonly' => true ),
			)
		);
	}
);
