<?php
/**
 * Đường dẫn xem trước bài nháp có mã (27/12/2026, anh Nhật: xem trước bài Duet lưu nháp bị vỡ giao diện).
 * Nguyên nhân: ?p=ID&preview=true chỉ chạy khi trình duyệt đang đăng nhập quản trị WordPress; không đăng nhập -> 404.
 * Cách làm: ?p=ID&cvc_xem=<mã> – mã HMAC theo ID bài + ngày (khóa wp_salt), còn hạn 3 ngày; chỉ mở bài nháp / chờ duyệt / hẹn giờ
 * đó, không lưu cache, noindex, có dải "Bản xem trước – chưa đăng". Lấy đường dẫn: cvc_draft_preview_url( ID ) (lệnh WordPress tpl-xem).
 */
defined( 'ABSPATH' ) || exit;

function cvc_draft_token( int $id, int $day = 0 ): string {
	$day = $day ?: (int) floor( time() / DAY_IN_SECONDS );
	return substr( hash_hmac( 'sha256', 'cvc-xem|' . $id . '|' . $day, wp_salt( 'auth' ) ), 0, 24 );
}

function cvc_draft_token_ok( int $id, string $token ): bool {
	if ( $id <= 0 || strlen( $token ) !== 24 ) {
		return false;
	}
	$today = (int) floor( time() / DAY_IN_SECONDS );
	for ( $i = 0; $i < 3; $i++ ) {
		if ( hash_equals( cvc_draft_token( $id, $today - $i ), $token ) ) {
			return true;
		}
	}
	return false;
}

function cvc_draft_preview_url( int $id ): string {
	return add_query_arg( array( 'p' => $id, 'cvc_xem' => cvc_draft_token( $id ) ), home_url( '/' ) );
}

/** ID bài đang xem trước hợp lệ (0 nếu không). */
function cvc_draft_preview_id(): int {
	static $id = null;
	if ( null === $id ) {
		$p   = absint( $_GET['p'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		$t   = sanitize_text_field( (string) ( $_GET['cvc_xem'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$id  = ( $p && '' !== $t && cvc_draft_token_ok( $p, $t ) && in_array( get_post_status( $p ), array( 'draft', 'pending', 'future' ), true ) ) ? $p : 0;
	}
	return $id;
}

add_action(
	'pre_get_posts',
	static function ( WP_Query $q ): void {
		if ( is_admin() || ! $q->is_main_query() || ! cvc_draft_preview_id() ) {
			return;
		}
		$q->set( 'post_status', array( 'draft', 'pending', 'future', 'publish' ) );
	}
);

add_action(
	'template_redirect',
	static function (): void {
		if ( ! cvc_draft_preview_id() ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
	},
	0
);

add_filter(
	'wp_robots',
	static function ( array $r ): array {
		return cvc_draft_preview_id() ? array( 'noindex' => true, 'nofollow' => true ) : $r;
	}
);

add_filter(
	'the_content',
	static function ( string $c ): string {
		if ( ! cvc_draft_preview_id() || ! in_the_loop() || ! is_main_query() ) {
			return $c;
		}
		return '<p style="margin:0 0 16px;padding:10px 14px;border-radius:10px;background:#fbf3e2;border:1px solid #e9d3a3;color:#6b4e12;font:600 15px/1.5 system-ui,sans-serif">Bản xem trước – bài chưa đăng. Đường dẫn này chỉ dùng để duyệt bài, hết hạn sau 3 ngày.</p>' . $c;
	},
	5
);
