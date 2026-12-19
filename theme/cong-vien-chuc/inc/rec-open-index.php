<?php
/**
 * Danh sách gọn tin đang nhận hồ sơ (19/12/2026 - PR D "tin được Google lập chỉ mục").
 *
 * Mỗi tin còn hạn có liên kết thường trực từ trang đã được Google lập chỉ mục:
 *  - /tuyen-dung/ (trang 1): mọi tin còn hạn, nhóm theo tỉnh/thành;
 *  - /tuyen-dung/{tinh}/ (trang 1): mọi tin còn hạn của tỉnh;
 *  - trang tin: tối đa 8 tin còn hạn khác cùng tỉnh;
 *  - trang chủ: 8 tin mới đăng.
 * Dữ liệu: GET /api/recruitments/open-index (máy chủ đệm 10 phút, WP đệm 10 phút).
 *
 * @package CongVienChuc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @return array<int, array<string, mixed>> */
function cvc_rec_open_items( int $province_id = 0 ): array {
	if ( ! function_exists( 'cvc_ci_api' ) ) {
		return array();
	}
	$res = cvc_ci_api( '/api/recruitments/open-index', $province_id > 0 ? array( 'province_id' => $province_id ) : array(), null, 8, 600 );

	return $res['ok'] ? (array) ( $res['data']['data']['items'] ?? array() ) : array();
}

function cvc_rec_open_short( string $name ): string {
	return trim( (string) preg_replace( '/^(Tỉnh|Thành phố|TP\.?)\s+/u', '', $name ) );
}

function cvc_rec_open_css(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style id="cvc-roi-css">
	.roi{margin:22px 0 0;padding:16px 18px;border:1px solid #e3e7ee;border-radius:12px;background:#fff}
	.roi h2,.roi h3{margin:0 0 4px;font-size:18px;line-height:1.35;color:#14284b;text-wrap:balance}
	.roi-sub{margin:0 0 10px;font-size:13px;color:#5b6577}
	.roi-list{list-style:none;margin:0;padding:0;display:grid;gap:2px}
	.roi-list li{display:flex;gap:10px;align-items:baseline;justify-content:space-between;padding:6px 0;border-top:1px dashed #edf0f5;font-size:14px}
	.roi-list li:first-child{border-top:0}
	.roi-list a{color:#14284b;font-weight:600;text-decoration:none;min-width:0}
	.roi-list a:hover,.roi-list a:focus-visible{color:#b07a12;text-decoration:underline}
	.roi-list small{flex:none;font-size:12px;color:#6b7486;font-variant-numeric:tabular-nums}
	.roi-list small.is-soon{color:#b4232f;font-weight:700}
	.roi-grp{border-top:1px solid #edf0f5}
	.roi-grp:first-of-type{border-top:0}
	.roi-grp summary{cursor:pointer;padding:9px 0;font-weight:700;color:#14284b;font-size:15px;list-style-position:inside}
	.roi-grp summary span{font-weight:500;color:#6b7486;font-size:13px}
	.roi-grp .roi-list{padding:0 0 8px 18px}
	.roi-more{margin:10px 0 0;font-size:14px}
	.roi-more a{color:#b07a12;font-weight:700}
	@media (max-width:600px){.roi{padding:14px}.roi-list li{flex-direction:column;gap:2px}}
	</style>
	<?php
}

/** Một dòng tin: tiêu đề + hạn nộp (còn <= 5 ngày thì tô đỏ). */
function cvc_rec_open_li( array $it ): string {
	$dl   = (string) ( $it['deadline'] ?? '' );
	$note = 'Theo thông báo';
	$soon = false;
	if ( '' !== $dl && false !== strtotime( $dl ) ) {
		$days = (int) floor( ( strtotime( $dl ) - strtotime( wp_date( 'Y-m-d' ) ) ) / DAY_IN_SECONDS );
		$note = 'Hạn ' . wp_date( 'd/m', strtotime( $dl ) ) . ( $days <= 5 ? ' · còn ' . max( 0, $days ) . ' ngày' : '' );
		$soon = $days <= 5;
	}
	$title = (string) ( $it['title'] ?? '' );
	$title = mb_strlen( $title ) > 110 ? mb_substr( $title, 0, 108 ) . '…' : $title;

	return '<li><a href="' . esc_url( cvc_recruitment_url( (string) $it['slug'] ) ) . '">' . esc_html( $title ) . '</a><small' . ( $soon ? ' class="is-soon"' : '' ) . '>' . esc_html( $note ) . '</small></li>';
}

/**
 * /tuyen-dung/ trang 1: mọi tin còn hạn theo tỉnh (tỉnh nhiều tin trước), mỗi tỉnh thu gọn.
 */
function cvc_rec_open_index_all(): void {
	$items = cvc_rec_open_items();
	if ( count( $items ) < 2 ) {
		return;
	}
	$groups = array();
	foreach ( $items as $it ) {
		$pid = (int) ( $it['province']['id'] ?? 0 );
		$groups[ $pid ]['name']    = $pid ? cvc_rec_open_short( (string) $it['province']['name'] ) : 'Chưa rõ địa phương';
		$groups[ $pid ]['items'][] = $it;
	}
	uasort( $groups, static fn( $a, $b ) => count( $b['items'] ) <=> count( $a['items'] ) ?: strcmp( $a['name'], $b['name'] ) );
	cvc_rec_open_css();
	?>
	<section class="roi" id="moi-tin-con-han" aria-labelledby="roi-all-h">
		<h2 id="roi-all-h">Mọi tin đang nhận hồ sơ (<?php echo (int) count( $items ); ?> tin) theo tỉnh / thành</h2>
		<p class="roi-sub">Mở tỉnh bạn muốn dự tuyển để xem đủ danh sách và hạn nộp, không phải lật từng trang.</p>
		<?php foreach ( $groups as $pid => $g ) : ?>
			<details class="roi-grp">
				<summary><?php echo esc_html( $g['name'] ); ?> <span>· <?php echo (int) count( $g['items'] ); ?> tin</span></summary>
				<ul class="roi-list">
					<?php
					foreach ( $g['items'] as $it ) {
						echo cvc_rec_open_li( $it ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</ul>
				<?php if ( $pid > 0 && function_exists( 'cvc_rec_all_url' ) ) : ?>
					<p class="roi-more"><a href="<?php echo esc_url( cvc_rec_all_url( (int) $pid ) ); ?>">Trang tuyển dụng <?php echo esc_html( $g['name'] ); ?> →</a></p>
				<?php endif; ?>
			</details>
		<?php endforeach; ?>
	</section>
	<?php
}

/** /tuyen-dung/{tinh}/ trang 1: mọi tin còn hạn của tỉnh. */
function cvc_rec_open_index_province( int $province_id, string $province_name ): void {
	$items = cvc_rec_open_items( $province_id );
	if ( ! $items ) {
		return;
	}
	$short = cvc_rec_open_short( $province_name );
	cvc_rec_open_css();
	?>
	<section class="roi" id="tin-con-han" aria-labelledby="roi-prov-h">
		<h2 id="roi-prov-h">Tất cả <?php echo (int) count( $items ); ?> tin đang nhận hồ sơ tại <?php echo esc_html( $short ); ?></h2>
		<p class="roi-sub">Mới đăng ở trên; tin sắp hết hạn được tô đỏ để bạn kịp nộp hồ sơ.</p>
		<ul class="roi-list">
			<?php
			foreach ( $items as $it ) {
				echo cvc_rec_open_li( $it ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</ul>
	</section>
	<?php
}

/** Trang tin: tối đa 8 tin còn hạn khác cùng tỉnh (luôn có trong HTML, không phụ thuộc vị trí người xem). */
function cvc_rec_open_siblings( int $recruitment_id, int $province_id, string $province_name ): void {
	if ( $province_id <= 0 ) {
		return;
	}
	$items = array_values( array_filter( cvc_rec_open_items( $province_id ), static fn( $it ) => (int) $it['id'] !== $recruitment_id ) );
	if ( ! $items ) {
		return;
	}
	$short = cvc_rec_open_short( $province_name );
	cvc_rec_open_css();
	?>
	<section class="roi rd-card" aria-labelledby="roi-sib-h">
		<h2 id="roi-sib-h">Tin khác đang nhận hồ sơ tại <?php echo esc_html( $short ); ?></h2>
		<p class="roi-sub">Nộp thêm hồ sơ ở đơn vị khác cùng địa phương để tăng cơ hội trúng tuyển.</p>
		<ul class="roi-list">
			<?php
			foreach ( array_slice( $items, 0, 8 ) as $it ) {
				echo cvc_rec_open_li( $it ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</ul>
		<?php if ( function_exists( 'cvc_rec_all_url' ) ) : ?>
			<p class="roi-more"><a href="<?php echo esc_url( cvc_rec_all_url( $province_id ) ); ?>">Xem đủ <?php echo (int) count( $items ); ?> tin còn hạn tại <?php echo esc_html( $short ); ?> →</a></p>
		<?php endif; ?>
	</section>
	<?php
}

/** Trang chủ: 8 tin mới đăng (cả nước). */
function cvc_rec_open_newest( int $n = 8 ): void {
	$items = cvc_rec_open_items();
	if ( ! $items ) {
		return;
	}
	cvc_rec_open_css();
	?>
	<section class="roi" aria-labelledby="roi-new-h">
		<h3 id="roi-new-h">Tin mới đăng, đang nhận hồ sơ</h3>
		<ul class="roi-list">
			<?php
			foreach ( array_slice( $items, 0, $n ) as $it ) {
				$p = cvc_rec_open_short( (string) ( $it['province']['name'] ?? '' ) );
				if ( '' !== $p ) {
					$it['title'] = (string) $it['title'] . ( false === mb_stripos( (string) $it['title'], $p ) ? ' (' . $p . ')' : '' );
				}
				echo cvc_rec_open_li( $it ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</ul>
		<p class="roi-more"><a href="<?php echo esc_url( home_url( '/tuyen-dung/#moi-tin-con-han' ) ); ?>">Xem mọi <?php echo (int) count( $items ); ?> tin còn hạn theo tỉnh →</a></p>
	</section>
	<?php
}
