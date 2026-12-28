<?php
/**
 * Quản trị → Doanh thu & người mua (28/12/2026, anh Nhật: "người dùng nào đã mua gói gì, sách gì, tài liệu gì – thống kê rõ ràng").
 * /quan-tri/doanh-thu/ (tổng quan), ?xem=nguoi-mua, ?xem=bo-do (đơn bỏ dở), ?xem=theo-tin. Thẻ "Đã mua" trong hồ sơ người dùng: cvc_sales_user_block().
 * API: GET /api/admin/sales/* (quyền order.view). Xuất CSV qua admin-post (ghi nhật ký ở Laravel).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_sales_vnd( $n ): string {
	return number_format( (float) $n, 0, ',', '.' ) . 'đ';
}

function cvc_sales_tabs( string $cur ): void {
	$tabs = array(
		''          => 'Tổng quan',
		'nguoi-mua' => 'Người mua',
		'theo-tin'  => 'Theo tin tuyển dụng',
		'bo-do'     => 'Đơn bỏ dở',
	);
	echo '<nav class="flex flex-wrap gap-2" aria-label="Doanh thu">';
	foreach ( $tabs as $k => $l ) {
		$on = $k === $cur;
		echo '<a href="' . esc_url( cvc_admin_url( 'doanh-thu', null, '' === $k ? array() : array( 'xem' => $k ) ) ) . '" class="px-3 py-1.5 rounded-full text-sm font-bold border ' . ( $on ? 'bg-acc text-white border-acc' : 'bg-white text-ink-2 border-slate-300 hover:border-acc' ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( $l ) . '</a>';
	}
	echo '</nav>';
}

function cvc_sales_csv_link( string $type, string $label ): string {
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=cvc_admin_sales_csv&type=' . rawurlencode( $type ) ), 'cvc_admin_sales_csv' );

	return '<a class="inline-flex items-center gap-1 text-sm font-bold text-acc border border-slate-300 rounded-lg px-3 py-1.5 bg-white hover:border-acc" href="' . esc_url( $url ) . '"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> ' . esc_html( $label ) . '</a>';
}

function cvc_admin_render_sales(): void {
	cvc_ui_styles();
	cvc_sales_styles();
	$xem = sanitize_key( wp_unslash( $_GET['xem'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	echo '<header class="space-y-2"><h1 class="text-2xl font-black text-ink">Doanh thu &amp; người mua</h1>';
	echo '<p class="ui-note">Ai đã mua gói, Vé kỳ thi, lượt AI, sách – tài liệu; còn hạn tới khi nào; đơn nào bỏ dở. Không tính tài khoản nội bộ (có vai trò quản trị) và tài khoản thử. Thu phí bắt đầu từ 24/12/2026.</p>';
	cvc_sales_tabs( in_array( $xem, array( 'nguoi-mua', 'bo-do', 'theo-tin' ), true ) ? $xem : '' );
	echo '</header>';
	if ( 'nguoi-mua' === $xem ) {
		cvc_sales_render_buyers();
	} elseif ( 'bo-do' === $xem ) {
		cvc_sales_render_abandoned();
	} elseif ( 'theo-tin' === $xem ) {
		cvc_sales_render_recruitments();
	} else {
		cvc_sales_render_overview();
	}
}

function cvc_sales_styles(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style>
		.sl-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:10px}
		.sl-card{border:1px solid #cbd5e1;border-radius:12px;background:#fff;padding:12px;display:grid;gap:6px;font-size:13.5px}
		.sl-card h3{font-weight:900;font-size:15px;margin:0;line-height:1.3;overflow-wrap:anywhere}
		.sl-card .em{color:#475569;font-size:12.5px;overflow-wrap:anywhere}
		.sl-row{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
		.sl-k{display:grid;grid-template-columns:108px minmax(0,1fr);gap:4px 8px;font-size:13px}
		.sl-k dt{color:#64748b}.sl-k dd{margin:0;overflow-wrap:anywhere}
		.sl-legend{display:flex;flex-wrap:wrap;gap:12px;font-size:12px;color:#475569;margin-top:6px}
		.sl-legend i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:4px;vertical-align:-1px}
		.sl-filter{display:flex;flex-wrap:wrap;gap:8px;align-items:end}
		.sl-filter label{display:grid;gap:2px;font-size:12px;color:#475569;font-weight:700}
		.sl-filter input,.sl-filter select{border:1px solid #94a3b8;border-radius:10px;padding:6px 10px;font-size:14px;background:#fff;color:#0f172a;max-width:100%}
	</style>
	<?php
}

/** Nhãn trạng thái gói. */
function cvc_sales_pass_pill( ?string $state, $exp ): string {
	if ( null === $state || '' === $state ) {
		return '';
	}
	$m = array(
		'active'   => array( 'Gói còn hạn', 'bg-emerald-100 text-emerald-900' ),
		'expiring' => array( 'Gói sắp hết hạn', 'bg-amber-100 text-amber-900' ),
		'expired'  => array( 'Gói đã hết hạn', 'bg-slate-200 text-slate-700' ),
	);
	$x = $m[ $state ] ?? array( $state, 'bg-slate-100 text-slate-700' );

	return '<span class="ui-pill ' . esc_attr( $x[1] ) . '">' . esc_html( $x[0] . ( $exp ? ' · ' . cvc_ui_dt( $exp, 'd/m/Y' ) : '' ) ) . '</span>';
}

/* ------------------------------ Tổng quan ------------------------------ */
function cvc_sales_render_overview(): void {
	$res = cvc_admin_api_get( '/api/admin/sales/overview' );
	if ( ! $res['ok'] ) {
		echo '<p class="text-sm text-red-700">' . esc_html( cvc_admin_error_message( $res ) ) . '</p>';
		return;
	}
	$d  = (array) ( $res['data']['data'] ?? array() );
	$t  = (array) ( $d['tiles'] ?? array() );
	$pc = static fn ( $a, $b ) => (int) $b > 0 ? number_format( (int) $a / (int) $b * 100, 1, ',', '.' ) . '%' : '—';
	?>
	<section class="ui-kpis" aria-label="Số liệu chính">
		<?php
		foreach ( array(
			array( 'Doanh thu 30 ngày', cvc_sales_vnd( $t['revenue_30d'] ?? 0 ), 'hôm nay ' . cvc_sales_vnd( $t['revenue_today'] ?? 0 ) . ' · 7 ngày ' . cvc_sales_vnd( $t['revenue_7d'] ?? 0 ) ),
			array( 'Doanh thu từ đầu', cvc_sales_vnd( $t['revenue_all'] ?? 0 ), cvc_ui_n( $t['orders_paid'] ?? 0 ) . ' đơn đã trả' ),
			array( 'Người mua', cvc_ui_n( $t['buyers'] ?? 0 ), $pc( $t['buyers'] ?? 0, $t['accounts'] ?? 0 ) . ' trên ' . cvc_ui_n( $t['accounts'] ?? 0 ) . ' tài khoản · mua lại ' . cvc_ui_n( $t['repeat_buyers'] ?? 0 ) ),
			array( 'Gói đang còn hạn', cvc_ui_n( $t['pass_live'] ?? 0 ), cvc_ui_n( $t['pass_expiring_7d'] ?? 0 ) . ' người hết hạn trong 7 ngày' ),
			array( 'Tỉ lệ đơn được trả', $pc( $t['orders_paid'] ?? 0, $t['orders_created'] ?? 0 ), cvc_ui_n( $t['orders_paid'] ?? 0 ) . '/' . cvc_ui_n( $t['orders_created'] ?? 0 ) . ' đơn đã tạo' ),
			array( 'Đơn bỏ dở', cvc_ui_n( $t['abandoned_orders'] ?? 0 ), cvc_sales_vnd( $t['abandoned_value'] ?? 0 ) . ' · ' . cvc_ui_n( $t['never_paid_users'] ?? 0 ) . ' người chưa từng trả' ),
		) as $c ) :
			?>
			<div class="ui-kpi"><small><?php echo esc_html( $c[0] ); ?></small><b><?php echo esc_html( (string) $c[1] ); ?></b><em><?php echo esc_html( (string) $c[2] ); ?></em></div>
		<?php endforeach; ?>
	</section>
	<?php if ( (int) ( $t['internal_orders'] ?? 0 ) > 0 ) : ?>
		<p class="ui-note">Không tính <?php echo esc_html( cvc_ui_n( $t['internal_orders'] ) ); ?> đơn của tài khoản nội bộ / thử (<?php echo esc_html( cvc_sales_vnd( $t['internal_value'] ?? 0 ) ); ?>).</p>
	<?php endif; ?>

	<section class="ui-card"><h2>Doanh thu theo ngày</h2><?php cvc_sales_chart( (array) ( $d['series'] ?? array() ) ); ?></section>

	<div class="ui-grid2">
		<section class="ui-card">
			<h2>Bán theo sản phẩm</h2>
			<div class="ui-scroll"><table class="ui-tbl"><thead><tr><th>Sản phẩm</th><th class="n">Đã bán</th><th class="n">Người</th><th class="n">Doanh thu</th><th>Gần nhất</th></tr></thead><tbody>
			<?php foreach ( (array) ( $d['products']['rows'] ?? array() ) as $r ) : ?>
				<tr><td><?php echo esc_html( (string) $r['label'] ); ?></td><td class="n"><?php echo esc_html( cvc_ui_n( $r['sold'] ) ); ?></td><td class="n"><?php echo esc_html( cvc_ui_n( $r['buyers'] ) ); ?></td><td class="n"><?php echo esc_html( cvc_sales_vnd( $r['revenue'] ) ); ?></td><td><?php echo esc_html( cvc_ui_dt( $r['last_at'] ?? '', 'd/m H:i' ) ); ?></td></tr>
			<?php endforeach; ?>
			<?php if ( empty( $d['products']['rows'] ) ) : ?><tr><td colspan="5" class="ui-note">Chưa có đơn đã trả.</td></tr><?php endif; ?>
			</tbody></table></div>
			<p class="ui-note mt-2">Đang còn hạn:
				<?php
				$lv = array();
				foreach ( (array) ( $d['products']['live'] ?? array() ) as $l ) {
					$lv[] = $l['label'] . ' ' . cvc_ui_n( $l['users'] ) . ' người' . ( (int) $l['expiring_7d'] > 0 ? ' (' . (int) $l['expiring_7d'] . ' sắp hết hạn)' : '' );
				}
				echo esc_html( $lv ? implode( ' · ', $lv ) : 'chưa có' );
				?>
			. Sách tủ sách hiện đi kèm Gói và Vé (chưa bán lẻ) – xem lượt đọc ở thẻ Người mua và Theo tin.</p>
		</section>
		<section class="ui-card">
			<h2>Tính năng dẫn tới mua</h2>
			<div class="ui-scroll"><table class="ui-tbl"><thead><tr><th>Tính năng (nơi bấm mua)</th><th class="n">Đơn tạo</th><th class="n">Đã trả</th><th class="n">Doanh thu</th></tr></thead><tbody>
			<?php foreach ( (array) ( $d['sources'] ?? array() ) as $r ) : ?>
				<tr><td><?php echo esc_html( (string) $r['label'] ); ?></td><td class="n"><?php echo esc_html( cvc_ui_n( $r['created'] ) ); ?></td><td class="n"><?php echo esc_html( cvc_ui_n( $r['paid'] ) ); ?></td><td class="n"><?php echo esc_html( cvc_sales_vnd( $r['revenue'] ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table></div>
			<h2 class="mt-4">Người mua đến từ đâu (nguồn lúc đăng ký)</h2>
			<div class="ui-scroll"><table class="ui-tbl"><thead><tr><th>Nguồn</th><th class="n">Người mua</th><th class="n">Doanh thu</th></tr></thead><tbody>
			<?php foreach ( (array) ( $d['signup_sources'] ?? array() ) as $r ) : ?>
				<tr><td><?php echo esc_html( (string) $r['source'] ); ?></td><td class="n"><?php echo esc_html( cvc_ui_n( $r['buyers'] ) ); ?></td><td class="n"><?php echo esc_html( cvc_sales_vnd( $r['revenue'] ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table></div>
		</section>
	</div>
	<p class="flex flex-wrap gap-2"><?php echo cvc_sales_csv_link( 'orders', 'Xuất CSV mọi đơn' ) . cvc_sales_csv_link( 'buyers', 'Xuất CSV người mua' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
	<?php
}

/** Cột chồng theo ngày: Gói / Vé / Lượt AI / Khác. */
function cvc_sales_chart( array $series ): void {
	$n = count( $series );
	if ( ! $n ) {
		return;
	}
	$keys = array(
		'pass'   => array( 'Gói ôn thi', '#123a63' ),
		'ticket' => array( 'Vé kỳ thi', '#c2410c' ),
		'ai'     => array( 'Lượt AI', '#0f766e' ),
		'other'  => array( 'Khác', '#94a3b8' ),
	);
	$max = 1;
	foreach ( $series as $d ) {
		$max = max( $max, array_sum( array_map( static fn ( $k ) => max( 0, (int) ( $d[ $k ] ?? 0 ) ), array_keys( $keys ) ) ) );
	}
	$w  = 760;
	$h  = 210;
	$pl = 58;
	$pb = 22;
	$ch = $h - $pb - 10;
	$bw = ( $w - $pl - 6 ) / $n;
	echo '<div class="ui-scroll"><svg viewBox="0 0 ' . (int) $w . ' ' . (int) $h . '" style="width:100%;min-width:520px;height:auto" role="img" aria-label="Doanh thu theo ngày">';
	foreach ( array( 0, 0.5, 1 ) as $f ) {
		$v  = $max * $f;
		$yy = 10 + $ch - $f * $ch;
		echo '<line x1="' . (int) $pl . '" x2="' . (int) $w . '" y1="' . esc_attr( (string) $yy ) . '" y2="' . esc_attr( (string) $yy ) . '" stroke="#e2e8f0"/><text x="' . (int) ( $pl - 6 ) . '" y="' . esc_attr( (string) ( $yy + 4 ) ) . '" font-size="11" text-anchor="end" fill="#64748b">' . esc_html( $v >= 1000 ? number_format( $v / 1000, 0, ',', '.' ) . 'k' : (string) (int) $v ) . '</text>';
	}
	foreach ( $series as $i => $d ) {
		$x   = $pl + $i * $bw;
		$acc = 0;
		$tip = array();
		foreach ( $keys as $k => $meta ) {
			$v = max( 0, (int) ( $d[ $k ] ?? 0 ) );
			if ( $v <= 0 ) {
				continue;
			}
			$hh   = $v / $max * $ch;
			$y0   = 10 + $ch - ( $acc / $max * $ch ) - $hh;
			$acc += $v;
			$tip[] = $meta[0] . ' ' . cvc_sales_vnd( $v );
			echo '<rect x="' . esc_attr( (string) ( $x + 1 ) ) . '" y="' . esc_attr( (string) $y0 ) . '" width="' . esc_attr( (string) max( 1, $bw - 2 ) ) . '" height="' . esc_attr( (string) $hh ) . '" fill="' . esc_attr( $meta[1] ) . '"/>';
		}
		if ( $tip ) {
			echo '<rect x="' . esc_attr( (string) $x ) . '" y="10" width="' . esc_attr( (string) $bw ) . '" height="' . (int) $ch . '" fill="transparent"><title>' . esc_html( wp_date( 'd/m', strtotime( $d['date'] ) ) . ': ' . implode( ', ', $tip ) ) . '</title></rect>';
		}
		if ( 0 === $i % max( 1, (int) ceil( $n / 8 ) ) ) {
			echo '<text x="' . esc_attr( (string) ( $x + $bw / 2 ) ) . '" y="' . (int) ( $h - 6 ) . '" font-size="11" text-anchor="middle" fill="#64748b">' . esc_html( wp_date( 'd/m', strtotime( $d['date'] ) ) ) . '</text>';
		}
	}
	echo '</svg></div><p class="sl-legend">';
	foreach ( $keys as $meta ) {
		echo '<span><i style="background:' . esc_attr( $meta[1] ) . '"></i>' . esc_html( $meta[0] ) . '</span>';
	}
	echo '</p>';
}

/* ------------------------------ Người mua ------------------------------ */
function cvc_sales_render_buyers(): void {
	// phpcs:disable WordPress.Security.NonceVerification
	$f = array(
		'status'         => sanitize_key( wp_unslash( $_GET['tt'] ?? '' ) ),
		'q'              => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ),
		'recruitment_id' => absint( $_GET['tin'] ?? 0 ) ?: null,
		'internal'       => ! empty( $_GET['noi-bo'] ) ? 1 : null,
		'page'           => max( 1, absint( $_GET['trang'] ?? 1 ) ),
		'per_page'       => 60,
	);
	// phpcs:enable
	$res = cvc_admin_api_get( '/api/admin/sales/buyers', $f );
	$st  = array(
		''          => 'Tất cả người có đơn / quyền',
		'active'    => 'Đang còn hạn (gói hoặc Vé)',
		'expiring'  => 'Gói sắp hết hạn (7 ngày)',
		'expired'   => 'Đã hết hạn',
		'pass'      => 'Có gói',
		'ticket'    => 'Có Vé kỳ thi',
		'abandoned' => 'Chỉ bỏ dở đơn, chưa từng trả',
	);
	?>
	<form method="get" action="<?php echo esc_url( cvc_admin_url( 'doanh-thu' ) ); ?>" class="ui-card sl-filter">
		<input type="hidden" name="xem" value="nguoi-mua">
		<label for="sl-tt">Lọc<select id="sl-tt" name="tt"><?php foreach ( $st as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['status'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
		<label for="sl-q">Tên hoặc email<input id="sl-q" type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="vd. nguyen"></label>
		<label for="sl-tin">Vé của tin (id)<input id="sl-tin" type="number" name="tin" value="<?php echo esc_attr( (string) ( $f['recruitment_id'] ?? '' ) ); ?>" style="width:110px"></label>
		<label class="flex-row items-center gap-1" for="sl-nb" style="display:flex"><input id="sl-nb" type="checkbox" name="noi-bo" value="1" <?php checked( ! empty( $f['internal'] ) ); ?>> gồm tài khoản nội bộ</label>
		<button class="px-4 py-2 rounded-xl bg-acc text-white font-bold text-sm" type="submit">Lọc</button>
		<?php echo cvc_sales_csv_link( 'buyers', 'Xuất CSV' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</form>
	<?php
	if ( ! $res['ok'] ) {
		echo '<p class="text-sm text-red-700">' . esc_html( cvc_admin_error_message( $res ) ) . '</p>';
		return;
	}
	$d    = (array) ( $res['data']['data'] ?? array() );
	$rows = (array) ( $d['rows'] ?? array() );
	echo '<p class="ui-note">' . esc_html( cvc_ui_n( $d['total'] ?? 0 ) ) . ' người · sắp theo lần trả / tạo đơn gần nhất.</p>';
	if ( ! $rows ) {
		echo '<p class="ui-card ui-note">Không có ai khớp bộ lọc.</p>';
		return;
	}
	echo '<div class="sl-cards">';
	foreach ( $rows as $b ) {
		$name = '' !== trim( (string) $b['name'] ) ? (string) $b['name'] : '(chưa đặt tên)';
		echo '<article class="sl-card">';
		echo '<div><h3><a class="text-acc" href="' . esc_url( cvc_admin_url( 'nguoi-dung', (int) $b['id'] ) . '#da-mua' ) . '">' . esc_html( $name ) . '</a></h3><p class="em">' . esc_html( (string) $b['email'] ) . '</p></div>';
		echo '<div class="sl-row">' . cvc_sales_pass_pill( $b['pass_state'] ?? null, $b['pass_expires_at'] ?? null ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! empty( $b['internal'] ) ) {
			echo '<span class="ui-pill bg-indigo-100 text-indigo-900">Nội bộ</span>';
		}
		if ( (int) $b['paid_orders'] === 0 && (int) $b['unpaid_orders'] > 0 ) {
			echo '<span class="ui-pill bg-rose-100 text-rose-900">Bỏ dở ' . (int) $b['unpaid_orders'] . ' đơn</span>';
		}
		echo '</div><dl class="sl-k">';
		$tk = array();
		foreach ( (array) $b['tickets'] as $t ) {
			$tk[] = '<a href="' . esc_url( cvc_admin_url( 'recruitments', (int) $t['recruitment_id'] ) ) . '">' . esc_html( (string) $t['title'] ) . '</a>' . ( '' !== (string) $t['target_code'] ? ' <span class="ui-note">[' . esc_html( (string) $t['target_code'] ) . ']</span>' : '' ) . ( empty( $t['live'] ) ? ' <span class="ui-note">(hết hạn)</span>' : '' );
		}
		echo '<dt>Vé kỳ thi</dt><dd>' . ( $tk ? implode( '<br>', $tk ) : '—' ) . '</dd>'; // phpcs:ignore WordPress.Security.EscapeOutput
		$docs = array_map( static fn ( $x ) => (string) $x['title'], (array) $b['documents'] );
		foreach ( (array) $b['other'] as $o ) {
			$docs[] = $o['label'] . ' ×' . (int) $o['count'];
		}
		echo '<dt>Sách, tài liệu</dt><dd>' . esc_html( $docs ? implode( ' · ', $docs ) : '—' ) . ( (int) $b['books_read'] > 0 ? ' <span class="ui-note">· đã mở ' . (int) $b['books_read'] . ' lượt đọc tủ sách</span>' : '' ) . '</dd>';
		echo '<dt>Lượt AI còn</dt><dd>' . esc_html( cvc_ui_n( $b['ai_balance'] ) ) . '</dd>';
		echo '<dt>Đã chi</dt><dd><b>' . esc_html( cvc_sales_vnd( $b['spent'] ) ) . '</b> · ' . (int) $b['paid_orders'] . ' đơn' . ( ! empty( $b['last_paid_at'] ) ? ' · trả gần nhất ' . esc_html( cvc_ui_dt( $b['last_paid_at'], 'd/m/Y H:i' ) ) : '' ) . '</dd>';
		echo '<dt>Đăng ký</dt><dd>' . esc_html( cvc_ui_dt( $b['joined_at'] ?? '', 'd/m/Y' ) . ( '' !== (string) $b['signup_source'] ? ' · ' . $b['signup_source'] : '' ) ) . '</dd>';
		echo '</dl></article>';
	}
	echo '</div>';
	$pages = (int) ceil( (int) ( $d['total'] ?? 0 ) / max( 1, (int) ( $d['per_page'] ?? 60 ) ) );
	if ( $pages > 1 ) {
		echo '<nav class="flex flex-wrap gap-2" aria-label="Trang">';
		for ( $p = 1; $p <= $pages; $p++ ) {
			$args = array_filter( array( 'xem' => 'nguoi-mua', 'tt' => $f['status'], 'q' => $f['q'], 'tin' => $f['recruitment_id'], 'noi-bo' => $f['internal'], 'trang' => $p ) );
			echo '<a class="px-3 py-1 rounded-lg border text-sm ' . ( $p === (int) $f['page'] ? 'bg-acc text-white border-acc' : 'bg-white border-slate-300' ) . '" href="' . esc_url( cvc_admin_url( 'doanh-thu', null, $args ) ) . '">' . (int) $p . '</a>';
		}
		echo '</nav>';
	}
}

/* ------------------------------ Đơn bỏ dở ------------------------------ */
function cvc_sales_render_abandoned(): void {
	$res = cvc_admin_api_get( '/api/admin/sales/abandoned' );
	if ( ! $res['ok'] ) {
		echo '<p class="text-sm text-red-700">' . esc_html( cvc_admin_error_message( $res ) ) . '</p>';
		return;
	}
	$rows  = (array) ( $res['data']['data'] ?? array() );
	$later = count( array_filter( $rows, static fn ( $r ) => ! empty( $r['paid_later'] ) ) );
	$val   = array_sum( array_map( static fn ( $r ) => (int) $r['total'], $rows ) );
	echo '<section class="ui-card"><h2>' . esc_html( cvc_ui_n( count( $rows ) ) . ' đơn chưa trả · ' . cvc_sales_vnd( $val ) ) . '</h2><p class="ui-note">Đơn quá 24 giờ chưa trả tự chuyển "hết hạn" (tiền chuyển muộn vẫn tự khớp). ' . esc_html( cvc_ui_n( $later ) ) . ' đơn của người đã trả bằng đơn khác sau đó (đánh dấu "đã mua sau"). Không gửi email nhắc cho người đã có gói / Vé.</p>';
	echo '<div class="ui-scroll"><table class="ui-tbl"><thead><tr><th>Tạo lúc</th><th>Người</th><th>Sản phẩm</th><th class="n">Số tiền</th><th>Trạng thái</th><th>Tính năng dẫn tới</th></tr></thead><tbody>';
	foreach ( $rows as $o ) {
		$items = implode( ' · ', array_map( static fn ( $i ) => $i['title'], (array) $o['items'] ) );
		$name  = '' !== trim( (string) $o['user']['name'] ) ? (string) $o['user']['name'] : '(chưa đặt tên)';
		echo '<tr><td style="white-space:nowrap">' . esc_html( cvc_ui_dt( $o['created_at'] ?? '', 'd/m H:i' ) ) . '</td><td><a href="' . esc_url( cvc_admin_url( 'nguoi-dung', (int) $o['user']['id'] ) . '#da-mua' ) . '">' . esc_html( $name ) . '</a><br><span class="ui-note">' . esc_html( (string) $o['user']['email'] ) . '</span></td><td>' . esc_html( $items ) . '</td><td class="n">' . esc_html( cvc_sales_vnd( $o['total'] ) ) . '</td><td>' . ( 'pending' === $o['status'] ? '<span class="ui-pill bg-amber-100 text-amber-900">Đang chờ</span>' : '<span class="ui-pill bg-slate-200 text-slate-700">Hết hạn</span>' ) . ( ! empty( $o['paid_later'] ) ? ' <span class="ui-pill bg-emerald-100 text-emerald-900">đã mua sau</span>' : '' ) . '</td><td>' . esc_html( (string) $o['source'] ) . '</td></tr>';
	}
	if ( ! $rows ) {
		echo '<tr><td colspan="6" class="ui-note">Không có đơn bỏ dở.</td></tr>';
	}
	echo '</tbody></table></div></section>';
}

/* ------------------------------ Theo tin ------------------------------ */
function cvc_sales_render_recruitments(): void {
	$res = cvc_admin_api_get( '/api/admin/sales/recruitments' );
	if ( ! $res['ok'] ) {
		echo '<p class="text-sm text-red-700">' . esc_html( cvc_admin_error_message( $res ) ) . '</p>';
		return;
	}
	$d = (array) ( $res['data']['data'] ?? array() );
	echo '<section class="ui-card"><h2>Tin nào có người ôn, có người trả tiền, tốn bao nhiêu AI</h2><p class="ui-note">Người ôn 30 ngày = số người làm đề riêng của tin (RS-, RP-) trong 30 ngày; "có gói/Vé" = trong số đó đang có Gói hoặc Vé của tin. Chi phí AI riêng của tin = đề tự luận + sách (tỉ giá ' . esc_html( number_format( (float) ( $d['rate'] ?? 0 ), 0, ',', '.' ) ) . 'đ/USD); câu hỏi theo văn bản luật dùng chung nhiều tin nên không tính vào đây.</p>';
	echo '<div class="ui-scroll"><table class="ui-tbl"><thead><tr><th>Tin</th><th class="n">Người ôn 30 ngày</th><th class="n">có gói / Vé</th><th class="n">Lượt làm đề</th><th class="n">Vé</th><th class="n">Doanh thu Vé</th><th class="n">Đọc tủ sách</th><th class="n">Chi phí AI</th></tr></thead><tbody>';
	foreach ( (array) ( $d['rows'] ?? array() ) as $r ) {
		echo '<tr><td><a href="' . esc_url( cvc_admin_url( 'recruitments', (int) $r['id'] ) ) . '">' . esc_html( (string) $r['title'] ) . '</a> <span class="ui-note">#' . (int) $r['id'] . ( 'published' !== $r['status'] ? ' · ' . esc_html( array( 'expired' => 'hết hạn nộp', 'draft' => 'nháp', 'closed' => 'đã đóng', 'archived' => 'lưu trữ' )[ $r['status'] ] ?? (string) $r['status'] ) : '' ) . '</span></td>'
			. '<td class="n">' . esc_html( cvc_ui_n( $r['learners_30d'] ) ) . '</td><td class="n">' . esc_html( cvc_ui_n( $r['holders_30d'] ) ) . '</td><td class="n">' . esc_html( cvc_ui_n( $r['attempts_30d'] ) ) . '</td>'
			. '<td class="n">' . ( (int) $r['tickets'] > 0 ? '<a href="' . esc_url( cvc_admin_url( 'doanh-thu', null, array( 'xem' => 'nguoi-mua', 'tin' => (int) $r['id'] ) ) ) . '">' . esc_html( cvc_ui_n( $r['tickets'] ) ) . '</a>' : '0' ) . '</td>'
			. '<td class="n">' . esc_html( cvc_sales_vnd( $r['ticket_revenue'] ) ) . '</td><td class="n">' . esc_html( cvc_ui_n( $r['book_readers'] ) ) . '</td><td class="n">' . esc_html( cvc_sales_vnd( $r['ai_cost'] ) ) . '</td></tr>';
	}
	echo '</tbody></table></div></section>';
}

/* ------------------------------ Thẻ "Đã mua" trong hồ sơ ------------------------------ */
function cvc_sales_user_block( int $id ): void {
	if ( ! cvc_admin_can( 'order.view' ) ) {
		return;
	}
	cvc_sales_styles();
	$res = cvc_admin_api_get( '/api/admin/sales/users/' . $id );
	echo '<section class="ui-card" id="da-mua"><h2>Đã mua</h2>';
	if ( ! $res['ok'] ) {
		echo '<p class="text-sm text-red-700">' . esc_html( cvc_admin_error_message( $res ) ) . '</p></section>';
		return;
	}
	$d = (array) ( $res['data']['data'] ?? array() );
	echo '<p class="ui-note">Đã chi <b>' . esc_html( cvc_sales_vnd( $d['spent'] ?? 0 ) ) . '</b> · lượt AI chấm còn <b>' . esc_html( cvc_ui_n( $d['ai_balance'] ?? 0 ) ) . '</b></p>';
	echo '<h3 class="font-bold text-sm mt-3">Quyền đang có</h3>';
	$ents = (array) ( $d['entitlements'] ?? array() );
	if ( $ents ) {
		echo '<div class="ui-scroll"><table class="ui-tbl"><thead><tr><th>Loại</th><th>Nội dung</th><th>Từ</th><th>Hết hạn</th><th>Nguồn</th></tr></thead><tbody>';
		foreach ( $ents as $e ) {
			$title = esc_html( (string) $e['title'] );
			if ( ! empty( $e['recruitment_id'] ) ) {
				$title = '<a href="' . esc_url( cvc_admin_url( 'recruitments', (int) $e['recruitment_id'] ) ) . '">' . $title . '</a>';
			}
			echo '<tr><td>' . esc_html( (string) $e['label'] ) . '</td><td>' . $title . '</td><td>' . esc_html( cvc_ui_dt( $e['granted_at'] ?? '', 'd/m/Y' ) ) . '</td><td>' . esc_html( empty( $e['expires_at'] ) ? 'không hạn' : cvc_ui_dt( $e['expires_at'], 'd/m/Y' ) ) . ( empty( $e['live'] ) ? ' <span class="ui-pill bg-slate-200 text-slate-700">hết hạn</span>' : '' ) . '</td><td>' . esc_html( 'order' === $e['source'] ? 'mua' : (string) $e['source'] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table></div>';
	} else {
		echo '<p class="ui-note">Chưa có gói, Vé hay tài liệu nào.</p>';
	}
	echo '<h3 class="font-bold text-sm mt-3">Đơn hàng</h3>';
	$orders = (array) ( $d['orders'] ?? array() );
	if ( $orders ) {
		echo '<div class="ui-scroll"><table class="ui-tbl"><thead><tr><th>Mã</th><th>Sản phẩm</th><th class="n">Số tiền</th><th>Trạng thái</th><th>Tạo / trả</th><th>Giao dịch</th></tr></thead><tbody>';
		foreach ( $orders as $o ) {
			$pill = 'paid' === $o['status'] ? 'bg-emerald-100 text-emerald-900' : ( 'pending' === $o['status'] ? 'bg-amber-100 text-amber-900' : 'bg-slate-200 text-slate-700' );
			$lbl  = array( 'paid' => 'Đã trả', 'pending' => 'Đang chờ', 'expired' => 'Hết hạn' )[ $o['status'] ] ?? $o['status'];
			$pays = implode( '<br>', array_map( static fn ( $p ) => esc_html( strtoupper( (string) $p['provider'] ) . ' ' . (string) $p['txn'] . ' · ' . cvc_sales_vnd( $p['amount'] ) . ' · ' . (string) $p['status'] ), (array) $o['payments'] ) );
			echo '<tr><td>' . esc_html( (string) $o['code'] ) . '<br><span class="ui-note">' . esc_html( (string) $o['source'] ) . '</span></td><td>' . esc_html( implode( ' · ', array_map( static fn ( $i ) => $i['title'], (array) $o['items'] ) ) ) . '</td><td class="n">' . esc_html( cvc_sales_vnd( $o['total'] ) ) . '</td><td><span class="ui-pill ' . esc_attr( $pill ) . '">' . esc_html( (string) $lbl ) . '</span></td><td style="white-space:nowrap">' . esc_html( cvc_ui_dt( $o['created_at'] ?? '', 'd/m H:i' ) ) . ( ! empty( $o['paid_at'] ) ? '<br>' . esc_html( cvc_ui_dt( $o['paid_at'], 'd/m H:i' ) ) : '' ) . '</td><td>' . ( '' !== $pays ? $pays : '—' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table></div>';
	} else {
		echo '<p class="ui-note">Chưa tạo đơn nào.</p>';
	}
	$reads = (array) ( $d['reads'] ?? array() );
	if ( $reads ) {
		echo '<h3 class="font-bold text-sm mt-3">Sách, tài liệu đã đọc</h3><ul class="text-sm space-y-1">';
		foreach ( $reads as $r ) {
			echo '<li>' . esc_html( (string) $r['title'] ) . ( ! empty( $r['tu_sach'] ) ? ' <span class="ui-pill bg-amber-50 text-amber-900">Tủ sách</span>' : '' ) . ' <span class="ui-note">· trang ' . (int) $r['page'] . '/' . (int) $r['pages'] . ' · ' . esc_html( cvc_ui_ago( $r['at'] ?? '' ) ) . '</span></li>';
		}
		echo '</ul>';
	}
	$led = (array) ( $d['ai_ledger'] ?? array() );
	if ( $led ) {
		$rs = array( 'pass' => 'kèm gói', 'ticket' => 'kèm Vé', 'topup' => 'mua thêm', 'use' => 'dùng', 'grant' => 'tặng' );
		echo '<details class="mt-3"><summary class="text-sm font-bold cursor-pointer">Lịch sử lượt AI (' . count( $led ) . ' dòng gần nhất)</summary><ul class="text-sm mt-2 space-y-1">';
		foreach ( $led as $c ) {
			echo '<li>' . esc_html( cvc_ui_dt( $c['created_at'] ?? '', 'd/m H:i' ) . ' · ' . ( (int) $c['delta'] > 0 ? '+' : '' ) . (int) $c['delta'] . ' · ' . ( $rs[ $c['reason'] ] ?? (string) $c['reason'] ) . ( ! empty( $c['expires_at'] ) ? ' · hết hạn ' . cvc_ui_dt( $c['expires_at'], 'd/m/Y' ) : '' ) ) . '</li>';
		}
		echo '</ul></details>';
	}
	echo '</section>';
}

/* ------------------------------ Xuất CSV ------------------------------ */
add_action( 'admin_post_cvc_admin_sales_csv', 'cvc_admin_handle_sales_csv' );
add_action( 'admin_post_nopriv_cvc_admin_sales_csv', 'cvc_admin_handle_sales_csv' );
function cvc_admin_handle_sales_csv(): void {
	check_admin_referer( 'cvc_admin_sales_csv' );
	cvc_admin_require_staff();
	$type = 'buyers' === sanitize_key( wp_unslash( $_GET['type'] ?? '' ) ) ? 'buyers' : 'orders';
	if ( ! cvc_admin_can( 'order.view' ) ) {
		wp_die( esc_html__( 'Bạn không có quyền.', 'cvc' ), '', array( 'response' => 403 ) );
	}
	$res = cvc_admin_api_get( '/api/admin/sales/export', array( 'type' => $type ) );
	if ( ! $res['ok'] ) {
		cvc_admin_redirect( cvc_admin_url( 'doanh-thu' ), 'error', cvc_admin_error_message( $res ) );
		return;
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="cvc-' . ( 'buyers' === $type ? 'nguoi-mua' : 'don-hang' ) . '-' . wp_date( 'Ymd-Hi' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	foreach ( (array) ( $res['data']['data']['rows'] ?? array() ) as $row ) {
		fputcsv( $out, array_map( static fn ( $v ) => is_scalar( $v ) || null === $v ? (string) $v : wp_json_encode( $v ), (array) $row ) );
	}
	fclose( $out );
	exit;
}
