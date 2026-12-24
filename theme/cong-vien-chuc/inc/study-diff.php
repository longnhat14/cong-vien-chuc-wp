<?php
/**
 * 24/12/2026 - "Chỉ ôn phần chênh lệch" + gợi ý Vé thêm / nâng cấp (kế hoạch claude/ke-hoach-goi-on-thi-va-chong-dung-chung.md).
 * Trên trang tin tuyển dụng và trang đề tự luận (chỉ người đã đăng nhập; trang người đăng nhập không qua cache):
 * - so danh mục văn bản của tin với các văn bản người dùng đã ôn (đã làm >= 5 câu, tỷ lệ đúng);
 * - người đã có Vé tin khác (chưa có gói, chưa có Vé tin này) -> "Vé thêm −30%" hoặc "nâng cấp gói, trừ tiền Vé".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_study_diff_box( int $rid, string $vt = '', string $feature = 'exam_practice' ): void {
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( $rid <= 0 || null === $token ) {
		return;
	}
	$api  = new CVC_Api_Client( null, 6 );
	$dr   = $api->get( '/api/me/study-diff', array( 'recruitment_id' => $rid ), $token );
	$d    = ! empty( $dr['ok'] ) ? (array) ( $dr['data']['data'] ?? array() ) : array();
	$pr   = $api->get( '/api/me/plans', array(), $token );
	$p    = ! empty( $pr['ok'] ) ? (array) ( $pr['data']['data'] ?? array() ) : array();
	$tix  = (array) ( $p['tickets'] ?? array() );
	$here = array_filter( $tix, static fn ( $t ) => (int) ( $t['recruitment_id'] ?? 0 ) === $rid && ( '' === (string) $t['target_code'] || '' === $vt || (string) $t['target_code'] === $vt ) );
	$nudge = $tix && ! $here && empty( $p['pass_expires_at'] ) && ! empty( $p['payment_ready'] );
	$show_diff = ! empty( $d['available'] ) && (int) ( $d['total'] ?? 0 ) > 0 && (int) ( $d['studied_count'] ?? 0 ) > 0;
	if ( ! $show_diff && ! $nudge ) {
		return;
	}
	$back = home_url( add_query_arg( array() ) );
	$doc  = static fn ( array $x ): string => ! empty( $x['slug'] ) && function_exists( 'cvc_legal_document_url' )
		? '<a href="' . esc_url( cvc_legal_document_url( (string) $x['slug'] ) ) . '">' . esc_html( (string) ( $x['number'] ?: $x['title'] ) ) . '</a>'
		: esc_html( (string) ( $x['number'] ?: $x['title'] ) );
	?>
	<section class="sdx" aria-label="Phần cần ôn thêm cho kỳ thi này">
		<?php if ( $show_diff ) : ?>
			<?php
			$weak = array_values( array_filter( (array) $d['studied'], static fn ( $x ) => null !== $x['pct'] && (int) $x['pct'] < 60 ) );
			$new  = array_slice( (array) $d['new'], 0, 8 );
			?>
			<p class="sdx-k">Chỉ ôn phần chênh lệch</p>
			<p class="sdx-h">Danh mục kỳ này có <b><?php echo (int) $d['total']; ?> văn bản</b>: bạn đã ôn <b><?php echo (int) $d['studied_count']; ?></b><?php echo null !== $d['avg_pct'] ? ' (đúng ' . (int) $d['avg_pct'] . '%)' : ''; ?>, còn <b><?php echo (int) $d['new_count']; ?> văn bản mới</b> cần ôn thêm.</p>
			<div class="sdx-bar" role="img" aria-label="<?php echo esc_attr( (int) $d['studied_count'] . '/' . (int) $d['total'] . ' văn bản đã ôn' ); ?>"><span style="width:<?php echo (int) round( 100 * (int) $d['studied_count'] / max( 1, (int) $d['total'] ) ); ?>%"></span></div>
			<?php if ( $new ) : ?><p class="sdx-l"><b>Mới, ôn trước:</b> <?php echo implode( ' · ', array_map( $doc, $new ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo (int) $d['new_count'] > count( $new ) ? ' …' : ''; ?></p><?php endif; ?>
			<?php if ( $weak ) : ?><p class="sdx-l"><b>Đã ôn nhưng còn yếu:</b> <?php echo implode( ' · ', array_map( static fn ( $x ) => $doc( $x ) . ' (' . (int) $x['pct'] . '%)', array_slice( $weak, 0, 4 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
		<?php endif; ?>
		<?php if ( $nudge && function_exists( 'cvc_paywall_url' ) ) : ?>
			<?php $t0 = reset( $tix ); ?>
			<p class="sdx-n">Bạn đã có <b><?php echo esc_html( (string) $t0['title'] ); ?></b>. Ôn thêm kỳ này: <a class="sdx-b" href="<?php echo esc_url( cvc_paywall_url( $feature, $back, 0, $rid, $vt ) ); ?>">Vé thêm, giảm 30%</a> hoặc <a class="sdx-b is-ghost" href="<?php echo esc_url( cvc_paywall_url( $feature, $back, 0, $rid, $vt ) ); ?>#goi">nâng cấp gói, trừ tiền Vé đã mua</a></p>
		<?php endif; ?>
	</section>
	<style>.sdx{margin:0 0 16px;padding:14px 16px;border:1px solid #cfe3d6;border-left:4px solid #23845a;border-radius:12px;background:#f3faf5;color:#1d2733}.sdx-k{margin:0 0 4px;font:700 12px/1 Arial,sans-serif;letter-spacing:.06em;text-transform:uppercase;color:#23845a}.sdx-h{margin:0 0 8px;font-size:15.5px}.sdx-bar{height:6px;border-radius:6px;background:#dbeee2;overflow:hidden;margin:0 0 8px}.sdx-bar span{display:block;height:100%;background:#23845a}.sdx-l{margin:4px 0;font-size:14px;line-height:1.55}.sdx-l a{color:#14365a}.sdx-n{margin:10px 0 0;padding-top:10px;border-top:1px dashed #b9dcc2;font-size:14.5px}.sdx-b{display:inline-block;margin:4px 6px 0 0;padding:6px 12px;border-radius:8px;background:#e66a24;color:#fff!important;font-weight:700;text-decoration:none}.sdx-b.is-ghost{background:#fff;color:#c65316!important;border:1px solid #e66a24}</style>
	<?php
}
