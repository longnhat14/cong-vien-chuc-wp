<?php
/**
 * 01/01/2027 (anh Nhật chọn phương án C – tách Gói ôn thi theo ngành):
 *  - /goi-on-thi/ = cửa chọn ngành (ô "Bạn thi kỳ nào?", 4 cửa ngành); /goi-on-thi/{ngành}/ = trang gói của ngành, chung một mẫu
 *    (cvc_paywall_page với 'sector'). Link cũ ?rid= / ?nguon= tự chuyển sang trang ngành (inc/paywall.php).
 *  - Ngành, màu, biểu tượng, số tin đang mở: /api/packages/catalog → sectors (Quản trị → Thu phí → Ngành gói ôn).
 *  - Ý tưởng anh Nhật đồng ý: ô tìm kỳ thi, lộ trình theo ngày thi, màu riêng từng ngành, thử miễn phí theo ngành, số liệu thật,
 *    hỏi đáp theo ngành, đăng ký chờ Gói chuyên sâu (không thu tiền).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_PKG_SECTOR_COOKIE = 'cvc_nganh';

/** @return array<string, array> ngành công khai theo khóa (từ catalog). */
function cvc_pkg_sectors( array $cat ): array {
	$out = array();
	foreach ( (array) ( $cat['sectors'] ?? array() ) as $s ) {
		if ( is_array( $s ) && ! empty( $s['key'] ) ) {
			$out[ (string) $s['key'] ] = $s;
		}
	}
	if ( ! $out ) { // API lỗi -> vẫn có 4 cửa cơ bản
		foreach ( array(
			'ban-qlda'  => array( 'Ban QLDA', 'fa-helmet-safety', '#c2410c', 'qlda' ),
			'dat-dai'   => array( 'Đất đai', 'fa-map-location-dot', '#92400e', 'vpdk' ),
			'giao-vien' => array( 'Giáo viên', 'fa-chalkboard-user', '#15803d', null ),
			'chung'     => array( 'Gói chung', 'fa-building-columns', '#1e3a8a', null ),
		) as $k => $v ) {
			$out[ $k ] = array( 'key' => $k, 'name' => $v[0], 'title' => $v[0], 'tagline' => '', 'icon' => $v[1], 'color' => $v[2], 'group' => $v[3], 'open_count' => 0, 'sample_tins' => array() );
		}
	}

	return $out;
}

function cvc_pkg_sector_url( string $key, array $args = array() ): string {
	$u = home_url( '/goi-on-thi/' . rawurlencode( $key ) . '/' );

	return $args ? add_query_arg( $args, $u ) : $u;
}

/** Màu ngành -> biến CSS (chỉ nhận #rrggbb). */
function cvc_pkg_sector_style( array $s ): string {
	$col = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) ( $s['color'] ?? '' ) ) ? (string) $s['color'] : '#1e3a8a';

	return '--sec:' . $col . ';';
}

/** Thanh chọn ngành (đầu mọi trang ngành). */
function cvc_paywall_sector_bar( array $sectors, string $cur ): void {
	?>
	<nav class="gs-bar" aria-label="Chọn ngành gói ôn thi">
		<div class="gp-wrap gs-bar-in">
			<span class="gs-bar-l">Bạn thi ngành nào?</span>
			<?php foreach ( $sectors as $k => $s ) : ?>
				<a class="gs-chip<?php echo $k === $cur ? ' is-on' : ''; ?>" style="<?php echo esc_attr( cvc_pkg_sector_style( $s ) ); ?>" href="<?php echo esc_url( cvc_pkg_sector_url( $k ) ); ?>"<?php echo $k === $cur ? ' aria-current="page"' : ''; ?>>
					<i class="fa-solid <?php echo esc_attr( (string) $s['icon'] ); ?>" aria-hidden="true"></i> <?php echo esc_html( (string) $s['name'] ); ?>
				</a>
			<?php endforeach; ?>
			<a class="gs-chip is-all" href="<?php echo esc_url( home_url( '/goi-on-thi/' ) ); ?>"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Tìm kỳ thi của bạn</a>
		</div>
	</nav>
	<?php
}

/** Ô "Bạn thi kỳ nào?": gõ tên xã / trường / đơn vị -> tin + ngành + giá Vé (AJAX cvc_pkg_find). */
function cvc_paywall_finder( string $id = 'gs-find' ): void {
	?>
	<form class="gs-find" id="<?php echo esc_attr( $id ); ?>" role="search" action="<?php echo esc_url( home_url( '/goi-on-thi/' ) ); ?>" method="get" onsubmit="return false">
		<label for="<?php echo esc_attr( $id ); ?>-q" class="gs-find-l"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Bạn thi kỳ nào?</label>
		<div class="gs-find-row">
			<input id="<?php echo esc_attr( $id ); ?>-q" type="search" name="q" autocomplete="off" minlength="2" maxlength="80" placeholder="Gõ tên xã, trường, đơn vị hoặc tỉnh – VD: Thiên Lộc, Đoài Phương, Thanh Hóa">
		</div>
		<p class="gs-find-hint">Chọn đúng tin: trang sẽ mở gói của ngành và Vé của kỳ thi đó.</p>
		<ul class="gs-find-res" aria-live="polite"></ul>
	</form>
	<script>
	(function () {
		var f = document.getElementById(<?php echo wp_json_encode( $id ); ?>); if (!f) { return; }
		var q = f.querySelector('input'), ul = f.querySelector('.gs-find-res'), t = null, last = '';
		var ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, base = <?php echo wp_json_encode( home_url( '/goi-on-thi/' ) ); ?>;
		function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
		function money(n) { return n ? Number(n).toLocaleString('vi-VN') + ' ₫' : ''; }
		function dmy(d) { if (!d) { return ''; } var p = String(d).split('-'); return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : d; }
		function run() {
			var v = q.value.trim(); if (v === last) { return; } last = v;
			if (v.length < 2) { ul.innerHTML = ''; return; }
			ul.innerHTML = '<li class="is-msg">Đang tìm…</li>';
			fetch(ajax + '?action=cvc_pkg_find&q=' + encodeURIComponent(v), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
				if (v !== last) { return; }
				var rows = (j && j.data) || [];
				if (!rows.length) { ul.innerHTML = '<li class="is-msg">Chưa thấy tin khớp. Thử tên xã, trường hoặc tỉnh khác, hoặc chọn ngành bên dưới.</li>'; return; }
				ul.innerHTML = rows.map(function (r) {
					var href = base + encodeURIComponent(r.sector) + '/?rid=' + r.recruitment_id;
					var meta = [r.province, r.deadline ? 'hạn ' + dmy(r.deadline) : '', r.status !== 'published' ? 'đã hết hạn nộp' : ''].filter(Boolean).join(' · ');
					return '<li><a href="' + href + '"><b>' + esc(r.title) + '</b><small>' + esc(meta) + '</small><span class="gs-find-tag">' + esc(r.sector_name) + (r.ticket_from ? ' · Vé ' + (r.own_price ? '' : 'từ ') + esc(money(r.ticket_from)) : '') + '</span></a></li>';
				}).join('');
			}).catch(function () { ul.innerHTML = '<li class="is-msg">Chưa tìm được, thử lại sau ít phút.</li>'; });
		}
		q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(run, 280); });
	})();
	</script>
	<?php
}

add_action( 'wp_ajax_cvc_pkg_find', 'cvc_pkg_find_ajax' );
add_action( 'wp_ajax_nopriv_cvc_pkg_find', 'cvc_pkg_find_ajax' );
function cvc_pkg_find_ajax(): void {
	$q = trim( mb_substr( sanitize_text_field( wp_unslash( (string) ( $_GET['q'] ?? '' ) ) ), 0, 80 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( mb_strlen( $q ) < 2 ) {
		wp_send_json_success( array() );
	}
	$key = 'cvc_pkgf_' . md5( mb_strtolower( $q ) );
	$hit = get_transient( $key );
	if ( is_array( $hit ) ) {
		wp_send_json_success( $hit );
	}
	$r    = ( new CVC_Api_Client( null, 8 ) )->get( '/api/packages/find', array( 'q' => $q ) );
	$rows = ! empty( $r['ok'] ) ? (array) ( $r['data']['data'] ?? array() ) : array();
	if ( ! empty( $r['ok'] ) ) {
		set_transient( $key, $rows, 5 * MINUTE_IN_SECONDS );
	}
	wp_send_json_success( $rows );
}

/** Cửa chọn ngành tại /goi-on-thi/. */
function cvc_paywall_hub( array $c ): void {
	$cat     = (array) ( $c['cat'] ?? array() );
	$sectors = cvc_pkg_sectors( $cat );
	$money   = $c['money'];
	$pl      = (array) ( $c['pl'] ?? array() );
	$plans   = (array) ( $pl['plans'] ?? array() );
	$tiers   = (array) ( $pl['ticket_tiers'] ?? array() );
	$t_min   = $tiers ? min( array_map( static fn ( $t ) => (int) $t['price'], $tiers ) ) : 0;
	$p_min   = $plans ? min( array_map( static fn ( $p ) => (int) ( $p['total'] ?? $p['price'] ), $plans ) ) : 0;
	$groups  = array();
	foreach ( (array) ( $cat['groups'] ?? array() ) as $g ) {
		if ( is_array( $g ) ) {
			$groups[ (string) ( $g['key'] ?? '' ) ] = $g;
		}
	}
	$last    = sanitize_key( (string) ( $_COOKIE[ CVC_PKG_SECTOR_COOKIE ] ?? '' ) );
	$last    = isset( $sectors[ $last ] ) ? $last : '';
	$stats   = function_exists( 'cvc_site_stats' ) ? cvc_site_stats() : array();
	$sl      = static fn ( $n ) => function_exists( 'cvc_stat_label' ) ? cvc_stat_label( (int) $n ) : number_format( (int) $n, 0, ',', '.' );
	?>
	<main id="main" class="gp gs-hub">
		<section class="gs-hero">
			<div class="gp-wrap">
				<p class="gp-eyebrow"><i aria-hidden="true"></i> Gói ôn thi Công Viên Chức</p>
				<h1>Mỗi ngành một gói,<br><em>đúng đề kỳ thi của bạn</em></h1>
				<p class="gp-lead">Chọn ngành bạn thi hoặc gõ tên kỳ thi: trang mở đúng gói, đúng giá và đúng lộ trình ôn của ngành đó.</p>
				<?php cvc_render_notice(); ?>
				<?php cvc_paywall_finder(); ?>
				<?php if ( $last ) : $ls = $sectors[ $last ]; ?>
					<p class="gs-last"><a href="<?php echo esc_url( cvc_pkg_sector_url( $last ) ); ?>" style="<?php echo esc_attr( cvc_pkg_sector_style( $ls ) ); ?>"><i class="fa-solid <?php echo esc_attr( (string) $ls['icon'] ); ?>" aria-hidden="true"></i> Tiếp tục với gói <?php echo esc_html( (string) $ls['name'] ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></p>
				<?php endif; ?>
			</div>
		</section>
		<section class="gp-sec gs-doors-sec" id="chon-nganh">
			<div class="gp-wrap">
				<div class="gs-doors">
					<?php foreach ( $sectors as $k => $s ) : ?>
						<?php
						$g     = ! empty( $s['group'] ) ? ( $groups[ (string) $s['group'] ] ?? null ) : null;
						$price = '';
						if ( $g && ! empty( $g['from']['ticket']['price'] ) ) {
							$price = 'Vé từ ' . $money( $g['from']['ticket']['price'] );
						} elseif ( ! $g ) {
							$price = trim( ( $t_min ? 'Vé từ ' . $money( $t_min ) : '' ) . ( $p_min ? ' · gói từ ' . $money( $p_min ) : '' ), ' ·' );
						} elseif ( $t_min ) {
							$price = 'Vé từ ' . $money( $t_min );
						}
						?>
						<a class="gs-door<?php echo $k === $last ? ' is-last' : ''; ?>" style="<?php echo esc_attr( cvc_pkg_sector_style( $s ) ); ?>" href="<?php echo esc_url( cvc_pkg_sector_url( $k ) ); ?>">
							<span class="gs-door-ico" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( (string) $s['icon'] ); ?>"></i></span>
							<h2><?php echo esc_html( (string) $s['name'] ); ?></h2>
							<p class="gs-door-t"><?php echo esc_html( (string) ( $s['title'] ?? '' ) ); ?></p>
							<p class="gs-door-d"><?php echo esc_html( (string) ( $s['tagline'] ?? '' ) ); ?></p>
							<p class="gs-door-m">
								<?php if ( (int) ( $s['open_count'] ?? 0 ) > 0 ) : ?><span><i class="fa-solid fa-briefcase" aria-hidden="true"></i> <?php echo (int) $s['open_count']; ?> tin đang nhận hồ sơ</span><?php endif; ?>
								<?php if ( '' !== $price ) : ?><span><i class="fa-solid fa-tag" aria-hidden="true"></i> <?php echo esc_html( $price ); ?></span><?php endif; ?>
							</p>
							<span class="gs-door-go">Xem gói <?php echo esc_html( (string) $s['name'] ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
						</a>
					<?php endforeach; ?>
				</div>
				<ul class="px-trust gs-trust">
					<?php if ( ! empty( $stats['questions'] ) ) : ?><li><i class="fa-solid fa-book-bookmark" aria-hidden="true"></i><span><?php echo esc_html( $sl( $stats['questions'] ) ); ?> câu<br>có căn cứ</span></li><?php endif; ?>
					<li><i class="fa-solid fa-bullseye" aria-hidden="true"></i><span>Đề theo đúng<br>tin tuyển dụng</span></li>
					<li><i class="fa-solid fa-microchip" aria-hidden="true"></i><span>AI chấm bài<br>tự luận</span></li>
					<li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>VietQR · tự mở<br>khóa khi tiền về</span></li>
				</ul>
			</div>
		</section>
		<section class="gp-sec gs-redeem-sec">
			<div class="gp-wrap"><?php cvc_pkg_redeem_form( home_url( '/goi-on-thi/' ), $c['token'] ?? null ); ?></div>
		</section>
		<section class="gp-sec" id="hoi-dap">
			<div class="gp-wrap">
				<header class="gp-head"><p class="gp-kicker">Giải đáp</p><h2>Vì sao mỗi ngành một gói?</h2></header>
				<div class="gp-faq">
					<details open><summary>Tôi thuộc ngành nào?</summary><p>Gõ tên kỳ thi vào ô tìm ở trên: hệ thống xếp ngành theo tên tin và cơ quan tuyển. Kỳ thi Ban Quản lý dự án vào ngành Ban QLDA; Văn phòng đăng ký đất đai, Trung tâm phát triển quỹ đất, địa chính vào ngành Đất đai; trường học và viên chức giáo dục vào ngành Giáo viên; còn lại dùng Gói chung.</p></details>
					<details><summary>Gói Giáo viên và Gói chung khác nhau thế nào?</summary><p>Gói 30 / 90 / 365 ngày và Vé kỳ thi giá thường chỉ dành cho tin viên chức giáo viên; trang Giáo viên có thêm Phòng tập giảng, giáo viên thật chấm video và lộ trình thi giảng. Các kỳ thi ở Gói chung (y tế, xã phường, văn hóa, tài chính…) mở bằng Vé riêng của từng kỳ thi.</p></details>
					<?php $gcf = (array) ( $cat['group'] ?? array() ); if ( (int) ( $gcf['pct'] ?? 0 ) > 0 ) : ?>
					<details><summary>Ôn cùng bạn bè có rẻ hơn không?</summary><p>Có. Mua cho nhóm từ <?php echo (int) ( $gcf['min'] ?? 2 ); ?> người trở lên cùng một gói hoặc cùng một Vé kỳ thi thì mỗi người giảm <?php echo (int) $gcf['pct']; ?>%. Một người chuyển khoản cho cả nhóm, mỗi bạn nhận một mã để nhập ở ô "Có mã nhóm?". Nút "Mua cho nhóm" nằm dưới từng gói và từng Vé.</p></details>
					<?php endif; ?>
					<details><summary>Vì sao gói Ban QLDA, Đất đai giá riêng?</summary><p>Các kỳ thi có giá riêng dùng bộ đề và tài liệu chuyên ngành viết riêng (luật xây dựng, đầu tư, đất đai), nên gói 30 / 90 / 365 ngày không mở các tin này. Gói 30 / 90 / 365 ngày chỉ mở tin viên chức giáo viên.</p></details>
				</div>
			</div>
		</section>
	</main>
	<?php
}

/**
 * Lộ trình theo ngày thi: các chặng của ngành + gói nào phủ chặng nào; có ngày thi (Vé của tin đang xem) thì đếm ngược.
 */
function cvc_paywall_roadmap( string $sec, array $c, array $s ): void {
	$tk    = is_array( $c['tk'] ?? null ) ? $c['tk'] : null;
	$stage = array(
		'giao-vien' => array(
			array( 'Vòng 1', 'Kiến thức chung + ngoại ngữ', 'Đề riêng theo tin, đề bám danh mục, Phần II ngoại ngữ đúng bậc', 'Vé kỳ thi hoặc Gói Giáo viên' ),
			array( 'Vòng 2', 'Thi giảng hoặc thi viết', 'Phòng tập giảng, phòng thi viết có AI chấm, giáo viên thật chấm video', 'Gói Giáo viên + lượt chấm theo nhu cầu' ),
			array( 'Trước ngày thi', 'Hội đồng thi thử', 'Thi thử trước 3 giám khảo, sửa bài giảng theo góp ý', 'Đặt lượt riêng, không cần gói' ),
		),
		'ban-qlda'  => array(
			array( 'Vòng 1', 'Trắc nghiệm kiến thức chung', 'Đề riêng của tin + bộ đề ôn phủ luật ngành xây dựng, đầu tư', 'Vé Ban QLDA' ),
			array( 'Vòng 2', 'Thi viết chuyên ngành 180 phút', 'Đề viết chuyên ngành, AI chấm từng câu theo hướng dẫn chấm', 'Vé Ban QLDA' ),
			array( 'Phỏng vấn', 'Hội đồng hỏi trực tiếp', 'Chuyên gia chấm 2 bài viết, 1 buổi phỏng vấn thử', 'Gói chuyên sâu / 1-1' ),
		),
		'dat-dai'   => array(
			array( 'Vòng 1', 'Trắc nghiệm kiến thức chung + ngoại ngữ', 'Đề riêng của tin, bộ đề phủ Luật Đất đai 2024 và văn bản hướng dẫn', 'Vé Đất đai' ),
			array( 'Vòng 2', 'Thi viết hoặc phỏng vấn chuyên ngành', 'Đề viết theo vị trí khi tin có; sách ôn của kỳ thi', 'Vé Đất đai' ),
			array( 'Chuyên gia', 'Người trong nghề kèm', 'Chấm bài viết, phỏng vấn thử – đăng ký chờ, mở khi có chuyên gia', 'Gói chuyên sâu (đăng ký chờ)' ),
		),
	);
	$gv_plan = 'giao-vien' === $sec; // 02/01/2027: gói 30/90/365 chỉ mở tin giáo viên
	$rows = $stage[ $sec ] ?? array(
		array( 'Vòng 1', 'Kiến thức chung', 'Đề riêng theo tin, đề bám danh mục ôn tập, ngoại ngữ nếu có', $gv_plan ? 'Vé kỳ thi hoặc gói 30 / 90 / 365 ngày' : 'Vé kỳ thi' ),
		array( 'Vòng 2', 'Nghiệp vụ chuyên ngành', 'Phòng thi viết có AI chấm, đề trắc nghiệm vòng 2 theo vị trí', $gv_plan ? 'Vé kỳ thi hoặc gói' : 'Vé kỳ thi' ),
	);
	$days = ( $tk && isset( $tk['days_left'] ) && null !== $tk['days_left'] ) ? (int) $tk['days_left'] : null;
	?>
	<section class="gp-sec gs-road" id="lo-trinh" style="<?php echo esc_attr( cvc_pkg_sector_style( $s ) ); ?>">
		<div class="gp-wrap">
			<header class="gp-head">
				<p class="gp-kicker">Lộ trình ôn <?php echo esc_html( (string) $s['name'] ); ?></p>
				<h2>Gói nào lo chặng nào</h2>
				<?php if ( null !== $days && $days >= 0 && ! empty( $tk['exam_date'] ) ) : ?>
					<p class="gs-count"><b><?php echo (int) $days; ?></b> ngày nữa tới ngày thi <?php echo esc_html( wp_date( 'd/m/Y', strtotime( (string) $tk['exam_date'] . ' 12:00:00' ) ) ); ?> · <?php echo esc_html( (string) ( $tk['title'] ?? '' ) ); ?></p>
				<?php else : ?>
					<p>Chọn kỳ thi của bạn để xem đếm ngược tới ngày thi.</p>
				<?php endif; ?>
			</header>
			<ol class="gs-steps">
				<?php foreach ( $rows as $i => $r ) : ?>
					<li>
						<span class="gs-step-n"><?php echo (int) $i + 1; ?></span>
						<p class="gs-step-k"><?php echo esc_html( $r[0] ); ?></p>
						<h3><?php echo esc_html( $r[1] ); ?></h3>
						<p><?php echo esc_html( $r[2] ); ?></p>
						<p class="gs-step-p"><i class="fa-solid fa-box-open" aria-hidden="true"></i> <?php echo esc_html( $r[3] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>
	<?php
}

/** Thử miễn phí theo ngành: vài tin đang mở của ngành (làm thử câu đầu mỗi đề) + Phòng tập giảng cho giáo viên. */
function cvc_paywall_freetry( string $sec, array $s, array $c ): void {
	$tins = array_slice( (array) ( $s['sample_tins'] ?? array() ), 0, 4 );
	$rid  = (int) ( $c['rid'] ?? 0 );
	if ( ! $tins && 'giao-vien' !== $sec ) {
		return;
	}
	$dmy = static fn ( $d ) => $d ? wp_date( 'd/m/Y', strtotime( (string) $d . ' 12:00:00' ) ) : '';
	?>
	<section class="gp-sec gs-try" id="thu-mien-phi" style="<?php echo esc_attr( cvc_pkg_sector_style( $s ) ); ?>">
		<div class="gp-wrap">
			<header class="gp-head">
				<p class="gp-kicker">Thử trước, mua sau</p>
				<h2>Làm thử miễn phí đề <?php echo esc_html( (string) $s['name'] ); ?></h2>
				<p>Mỗi đề có phí cho làm thử phần đầu miễn phí. Mở tab Ôn thi của một kỳ thi đang tuyển để xem đề thật của ngành trước khi chọn gói.</p>
			</header>
			<div class="gs-try-grid">
				<?php foreach ( $tins as $t ) : ?>
					<a class="gs-try-card<?php echo $rid === (int) $t['recruitment_id'] ? ' is-cur' : ''; ?>" href="<?php echo esc_url( home_url( '/tuyen-dung/' . (string) $t['slug'] . '/#on-thi' ) ); ?>">
						<i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
						<b><?php echo esc_html( trim( (string) preg_replace( '/^(Thông báo tuyển dụng|Tuyển dụng|Tuyển)\s+/iu', '', (string) $t['title'] ) ) ); ?></b>
						<small><?php echo esc_html( implode( ' · ', array_filter( array( (string) ( $t['province'] ?? '' ), ! empty( $t['deadline'] ) ? 'hạn ' . $dmy( $t['deadline'] ) : '' ) ) ) ); ?></small>
						<span>Làm thử đề vòng 1 <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
					</a>
				<?php endforeach; ?>
				<?php if ( 'giao-vien' === $sec ) : ?>
					<a class="gs-try-card is-teach" href="<?php echo esc_url( home_url( '/phong-tap-giang/' ) ); ?>">
						<i class="fa-solid fa-person-chalkboard" aria-hidden="true"></i>
						<b>Phòng tập giảng vòng 2</b>
						<small>Chọn môn, cấp học, bài dạy; soạn và tập giảng theo phiếu chấm</small>
						<span>Tập giảng thử <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Đăng ký chờ Gói chuyên sâu / 1-1 (không thu tiền) – form trên khối gói riêng.
 */
function cvc_pkg_waitlist_form( int $rid, string $kind, array $c, bool $primary = false ): void {
	$token = $c['token'] ?? null;
	if ( null === $token ) {
		echo '<a class="pw-btn' . ( $primary ? ' is-primary' : '' ) . '" rel="nofollow" href="' . esc_url( cvc_login_url( (string) $c['self'] ) ) . '">Đăng nhập để đăng ký chờ</a>';
		return;
	}
	$done = in_array( $rid . ':' . $kind, (array) ( $c['cat']['waitlisted'] ?? array() ), true );
	if ( $done ) {
		echo '<span class="qd-own is-wait"><i class="fa-solid fa-bell" aria-hidden="true"></i> Đã đăng ký chờ</span>';
		return;
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cvc_pkg_waitlist' ); ?>
		<input type="hidden" name="action" value="cvc_pkg_waitlist">
		<input type="hidden" name="rid" value="<?php echo (int) $rid; ?>">
		<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="back" value="<?php echo esc_attr( (string) $c['self'] ); ?>">
		<button type="submit" class="pw-btn is-wait<?php echo $primary ? ' is-primary' : ''; ?>"><i class="fa-regular fa-bell" aria-hidden="true"></i> Đăng ký chờ</button>
	</form>
	<?php
}

add_action( 'admin_post_cvc_pkg_waitlist', 'cvc_pkg_waitlist_post' );
add_action( 'admin_post_nopriv_cvc_pkg_waitlist', 'cvc_pkg_waitlist_post' );
function cvc_pkg_waitlist_post(): void {
	$back = wp_validate_redirect( esc_url_raw( wp_unslash( (string) ( $_POST['back'] ?? '' ) ) ), home_url( '/goi-on-thi/' ) );
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cvc_pkg_waitlist' ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Phiên làm việc đã hết hạn, anh/chị bấm lại nút Đăng ký chờ.', null );
	}
	$token = cvc_auth_token();
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$kind = in_array( (string) ( $_POST['kind'] ?? '' ), array( 'deep', 'deep11' ), true ) ? (string) $_POST['kind'] : 'deep';
	$res  = ( new CVC_Api_Client( null, 10 ) )->post( '/api/me/packages/waitlist', array( 'recruitment_id' => absint( $_POST['rid'] ?? 0 ), 'kind' => $kind ), $token );
	$msg  = (string) ( $res['data']['message'] ?? '' );
	cvc_redirect_with_notice( $back, ! empty( $res['ok'] ) ? 'success' : 'error', '' !== $msg ? $msg : ( ! empty( $res['ok'] ) ? 'Đã ghi danh chờ.' : 'Chưa ghi danh được, anh/chị thử lại sau ít phút.' ), null );
}

/** Hỏi đáp riêng của ngành (thêm vào đầu danh sách chung). @return array<int, array{0: string, 1: string}> */
function cvc_paywall_sector_faq( string $sec, array $s ): array {
	switch ( $sec ) {
		case 'giao-vien':
			return array(
				array( 'Gói Giáo viên có khác gói 30 / 90 / 365 ngày thường không?', 'Gói 30 / 90 / 365 ngày mở mọi tin viên chức giáo viên trong thời hạn (đề riêng, đề bám danh mục, phòng thi viết); tin ngành khác dùng Vé riêng của kỳ thi. Trang này gom thêm phần riêng của ngành giáo viên: Phòng tập giảng, giáo viên thật chấm video tập giảng, gọi 1-1 và hội đồng thi thử (trả theo lượt).' ),
				array( 'Vòng 2 thi giảng ôn thế nào?', 'Dùng <a href="' . esc_url( home_url( '/phong-tap-giang/' ) ) . '">Phòng tập giảng</a> để soạn và tập theo phiếu chấm; khi cần người thật nhận xét, đặt lượt giáo viên chấm video hoặc gọi 1-1 ở mục Chuyên gia đồng hành.' ),
			);
		case 'ban-qlda':
		case 'dat-dai':
			return array(
				array( 'Gói ' . esc_html( (string) $s['name'] ) . ' khác gói 30 / 90 / 365 ngày thế nào?', 'Các kỳ thi ' . esc_html( (string) $s['name'] ) . ' có giá riêng dùng bộ đề và tài liệu chuyên ngành viết riêng, nên gói 30 / 90 / 365 ngày không mở các tin này. Vé mở trọn một kỳ thi đến hết ngày thi.' ),
				array( 'Đăng ký chờ Gói chuyên sâu là gì?', 'Khi kỳ thi chưa có chuyên gia đã xác minh, bạn ghi danh chờ (không trả tiền). Khi có chuyên gia và mở bán, Công Viên Chức báo bạn qua email để đăng ký.' ),
			);
	}

	return array();
}

/*
 * 01/01/2027 (anh Nhật): mua nhóm từ 2 người giảm %/người; combo Vé + sách của chính tin đó (sách giảm 20%).
 * Giá cuối tính ở máy chủ (POST /api/payments): trang chỉ hiện giá ước tính theo % giảm.
 */

/** Mã nhóm người xem gửi qua link ?ma-nhom= (chỉ chữ và số). */
function cvc_pkg_group_code_from_url(): string {
	return strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['ma-nhom'] ?? '' ) ), 0, 16 ) ); // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Khối "Mua cho nhóm" (thu gọn) dưới một gói / Vé.
 *
 * @param string $kind  pass | ticket
 * @param int    $id    số ngày gói | mã Vé
 * @param int    $list  giá gốc 1 chỗ (ước tính)
 * @param bool   $me    mặc định "Tính cả tôi"
 */
function cvc_pkg_group_form( string $kind, int $id, int $list, array $c, bool $me = true, bool $compact = false ): void {
	$g   = (array) ( $c['cat']['group'] ?? array() );
	$pct = (int) ( $g['pct'] ?? 0 );
	$min = max( 2, (int) ( $g['min'] ?? 2 ) );
	$max = max( $min, (int) ( $g['max'] ?? 10 ) );
	if ( $pct <= 0 || $list <= 0 || $id <= 0 ) {
		return;
	}
	$unit = (int) ( round( $list * ( 100 - $pct ) / 100 / 1000 ) * 1000 );
	$fmt  = static fn ( $n ) => number_format( (int) $n, 0, ',', '.' ) . ' ₫';
	?>
	<details class="gs-grp<?php echo $compact ? ' is-compact' : ''; ?>">
		<summary><i class="fa-solid fa-user-group" aria-hidden="true"></i> Mua cho nhóm từ <?php echo (int) $min; ?> người · giảm <?php echo (int) $pct; ?>%/người</summary>
		<?php if ( empty( $c['token'] ) ) : ?>
			<p class="gs-grp-n">Một người trả cho cả nhóm, mỗi chỗ <?php echo esc_html( $fmt( $unit ) ); ?> thay vì <?php echo esc_html( $fmt( $list ) ); ?>. Thanh toán xong nhận mỗi bạn một mã.</p>
			<a class="pw-btn" rel="nofollow" href="<?php echo esc_url( cvc_login_url( (string) $c['self'] ) ); ?>">Đăng nhập để mua nhóm</a>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="gs-grp-f" data-unit="<?php echo (int) $unit; ?>" data-list="<?php echo (int) $list; ?>">
				<?php wp_nonce_field( 'cvc_pkg_multi_buy' ); ?>
				<input type="hidden" name="action" value="cvc_pkg_multi_buy">
				<input type="hidden" name="items[0][type]" value="<?php echo esc_attr( 'pass' === $kind ? 'group_pass' : 'group_ticket' ); ?>">
				<input type="hidden" name="items[0][id]" value="<?php echo (int) $id; ?>">
				<input type="hidden" name="source" value="<?php echo esc_attr( (string) ( $c['feature'] ?? 'exam_practice' ) ); ?>">
				<input type="hidden" name="back" value="<?php echo esc_attr( (string) $c['self'] ); ?>">
				<label class="gs-grp-s">Số người
					<select name="items[0][seats]" data-grp-seats>
						<?php for ( $i = $min; $i <= $max; $i++ ) : ?><option value="<?php echo (int) $i; ?>"><?php echo (int) $i; ?> người</option><?php endfor; ?>
					</select>
				</label>
				<label class="gs-grp-me"><input type="checkbox" name="items[0][me]" value="1" <?php checked( $me ); ?>> Tính cả tôi (tôi dùng 1 chỗ)</label>
				<p class="gs-grp-p"><span data-grp-total><?php echo esc_html( $fmt( $unit * $min ) ); ?></span> <small>(<?php echo esc_html( $fmt( $unit ) ); ?>/người, tiết kiệm <span data-grp-save><?php echo esc_html( $fmt( ( $list - $unit ) * $min ) ); ?></span>)</small></p>
				<button type="submit" class="pw-btn is-primary"><i class="fa-solid fa-user-group" aria-hidden="true"></i> Mua cho nhóm</button>
				<p class="gs-grp-n">Một người chuyển khoản cho cả nhóm. Thanh toán xong, mỗi chỗ có một mã để gửi cho từng bạn; bạn nhập mã là có gói. Mã xem lại ở Tài khoản → Tài liệu đã mua.</p>
			</form>
			<?php cvc_pkg_group_js(); ?>
		<?php endif; ?>
	</details>
	<?php
}

/** Script nhỏ tính tổng tiền khi đổi số người (in 1 lần). */
function cvc_pkg_group_js(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<script>
	document.addEventListener('change', function (e) {
		var s = e.target; if (!s || !s.matches || !s.matches('[data-grp-seats]')) { return; }
		var f = s.closest('form'), n = parseInt(s.value, 10) || 0, u = parseInt(f.getAttribute('data-unit'), 10) || 0, l = parseInt(f.getAttribute('data-list'), 10) || 0;
		var fmt = function (v) { return v.toLocaleString('vi-VN') + ' ₫'; };
		f.querySelector('[data-grp-total]').textContent = fmt(u * n); f.querySelector('[data-grp-save]').textContent = fmt((l - u) * n);
	});
	</script>
	<?php
}

/**
 * Combo Vé + sách của chính tin: chọn sách, mua cùng Vé trong một đơn, sách giảm combo_pct.
 *
 * @param array $tk Vé của tin đang xem (ticket_id, price...)
 */
function cvc_pkg_combo_box( array $tk, array $c ): void {
	$cat   = (array) ( $c['cat'] ?? array() );
	$books = array_values( array_filter( (array) ( $cat['books'] ?? array() ), static fn ( $b ) => is_array( $b ) && empty( $b['owned'] ) ) );
	$pct   = (int) ( $cat['combo_pct'] ?? 0 );
	if ( ! $books || $pct <= 0 || empty( $tk['ticket_id'] ) ) {
		return;
	}
	// Từ 2 cuốn cùng kỳ thi: mức "trọn bộ" (cao hơn) thay cho combo – máy chủ lấy mức cao hơn, trang hiện đúng mức đó.
	$bpct = (int) ( $cat['bundle_pct'] ?? 0 );
	$pct  = count( $books ) >= 2 ? max( $pct, $bpct ) : $pct;
	foreach ( $books as $i => $b ) {
		$books[ $i ]['combo'] = (int) ( round( (int) $b['base'] * ( 100 - $pct ) / 100 / 1000 ) * 1000 );
	}
	$fmt  = static fn ( $n ) => number_format( (int) $n, 0, ',', '.' ) . ' ₫';
	$sum  = array_sum( array_map( static fn ( $b ) => (int) $b['combo'], $books ) );
	$base = array_sum( array_map( static fn ( $b ) => (int) $b['base'], $books ) );
	?>
	<article class="gs-combo" id="combo">
		<div class="gs-combo-h">
			<p class="gp-tag"><i class="fa-solid fa-book" aria-hidden="true"></i> Combo Vé + sách · sách giảm <?php echo (int) ( $cat['combo_pct'] ?? 0 ); ?>%<?php echo $bpct > (int) ( $cat['combo_pct'] ?? 0 ) ? esc_html( ', từ 2 cuốn ' . $bpct . '%' ) : ''; ?></p>
			<h3>Mua Vé kèm sách ôn của kỳ thi này</h3>
			<p>Sách viết riêng cho kỳ thi (mỗi vị trí một cuốn), mua cùng Vé trong một lần thanh toán. Chọn cuốn của vị trí bạn thi.</p>
		</div>
		<?php if ( empty( $c['token'] ) ) : ?>
			<ul class="gs-combo-l">
				<?php foreach ( $books as $b ) : ?><li><span><?php echo esc_html( (string) $b['title'] ); ?></span><span><s><?php echo esc_html( $fmt( $b['base'] ) ); ?></s> <b><?php echo esc_html( $fmt( $b['combo'] ) ); ?></b></span></li><?php endforeach; ?>
			</ul>
			<a class="pw-btn is-primary" rel="nofollow" href="<?php echo esc_url( cvc_login_url( (string) $c['self'] ) ); ?>">Đăng nhập để mua combo</a>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-combo data-tk="<?php echo (int) ( $tk['price'] ?? 0 ); ?>" data-p1="<?php echo (int) ( $cat['combo_pct'] ?? 0 ); ?>" data-p2="<?php echo (int) max( (int) ( $cat['combo_pct'] ?? 0 ), $bpct ); ?>">
				<?php wp_nonce_field( 'cvc_pkg_multi_buy' ); ?>
				<input type="hidden" name="action" value="cvc_pkg_multi_buy">
				<input type="hidden" name="items[0][type]" value="exam_ticket">
				<input type="hidden" name="items[0][id]" value="<?php echo (int) $tk['ticket_id']; ?>">
				<input type="hidden" name="source" value="<?php echo esc_attr( (string) ( $c['feature'] ?? 'exam_practice' ) ); ?>">
				<input type="hidden" name="back" value="<?php echo esc_attr( (string) $c['self'] ); ?>">
				<ul class="gs-combo-l">
					<?php foreach ( $books as $i => $b ) : ?>
						<li><label><input type="checkbox" name="books[]" value="<?php echo (int) $b['id']; ?>" data-base="<?php echo (int) $b['base']; ?>" <?php checked( 0 === $i ); ?>> <span><?php echo esc_html( (string) $b['title'] ); ?></span></label><span><s><?php echo esc_html( $fmt( $b['base'] ) ); ?></s> <b><?php echo esc_html( $fmt( (int) ( round( (int) $b['base'] * ( 100 - (int) ( $cat['combo_pct'] ?? 0 ) ) / 100 / 1000 ) * 1000 ) ) ); ?></b></span></li>
					<?php endforeach; ?>
				</ul>
				<p class="gs-combo-t" data-combo-t>Vé <?php echo esc_html( $fmt( $tk['price'] ?? 0 ) ); ?> + 1 sách <?php echo esc_html( $fmt( (int) ( round( (int) $books[0]['base'] * ( 100 - (int) ( $cat['combo_pct'] ?? 0 ) ) / 100 / 1000 ) * 1000 ) ) ); ?></p>
				<script>
				(function () {
					var f = document.currentScript.closest('form'); if (!f) { return; }
					var r = function (v) { return Math.round(v / 1000) * 1000; }, fmt = function (v) { return v.toLocaleString('vi-VN') + ' ₫'; };
					f.addEventListener('change', function () {
						var on = f.querySelectorAll('input[name="books[]"]:checked'), n = on.length, p = n >= 2 ? +f.dataset.p2 : +f.dataset.p1, sum = 0, base = 0;
						on.forEach(function (c) { var b = +c.dataset.base; base += b; sum += r(b * (100 - p) / 100); });
						f.querySelector('[data-combo-t]').textContent = n ? ('Vé ' + fmt(+f.dataset.tk) + ' + ' + n + ' sách ' + fmt(sum) + ' (sách giảm ' + p + '%, giá lẻ ' + fmt(base) + ')') : ('Chỉ Vé ' + fmt(+f.dataset.tk) + ': chọn ít nhất 1 cuốn để có giá combo');
					});
				})();
				</script>
				<button type="submit" class="pw-btn is-primary"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> Mua Vé + sách</button>
				<p class="gs-grp-n">Giá cuối hiện ở bước chuyển khoản.<?php if ( $bpct > (int) ( $cat['combo_pct'] ?? 0 ) ) : ?> Chọn từ 2 cuốn: sách giảm <?php echo (int) $bpct; ?>% (trọn bộ); chỉ 1 cuốn: giảm <?php echo (int) $cat['combo_pct']; ?>%. Không cộng dồn.<?php endif; ?></p>
			</form>
		<?php endif; ?>
	</article>
	<?php
}

add_action( 'admin_post_cvc_pkg_multi_buy', 'cvc_pkg_multi_buy_post' );
add_action( 'admin_post_nopriv_cvc_pkg_multi_buy', 'cvc_pkg_multi_buy_post' );
function cvc_pkg_multi_buy_post(): void {
	$back = wp_validate_redirect( esc_url_raw( wp_unslash( (string) ( $_POST['back'] ?? '' ) ) ), home_url( '/goi-on-thi/' ) );
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cvc_pkg_multi_buy' ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Phiên làm việc đã hết hạn, anh/chị bấm lại nút mua.', null );
	}
	$token = cvc_auth_token();
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$items = array();
	foreach ( (array) wp_unslash( $_POST['items'] ?? array() ) as $it ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$type = sanitize_key( (string) ( $it['type'] ?? '' ) );
		$id   = absint( $it['id'] ?? 0 );
		if ( 0 === $id || ! in_array( $type, array( 'group_pass', 'group_ticket', 'exam_ticket' ), true ) ) {
			continue;
		}
		$row = array( 'type' => $type, 'id' => $id );
		if ( in_array( $type, array( 'group_pass', 'group_ticket' ), true ) ) {
			$row['seats'] = max( 2, min( 30, absint( $it['seats'] ?? 2 ) ) );
			$row['me']    = ! empty( $it['me'] );
		}
		$items[] = $row;
		if ( count( $items ) >= 2 ) {
			break;
		}
	}
	foreach ( array_slice( array_map( 'absint', (array) wp_unslash( $_POST['books'] ?? array() ) ), 0, 12 ) as $bid ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( $bid > 0 ) {
			$items[] = array( 'type' => 'document', 'id' => $bid );
		}
	}
	if ( ! $items ) {
		cvc_redirect_with_notice( $back, 'error', 'Chưa chọn gói cần mua.', null );
	}
	$source = sanitize_key( (string) ( $_POST['source'] ?? '' ) );
	$source = function_exists( 'cvc_order_source_ok' ) && cvc_order_source_ok( $source ) ? $source : 'exam_practice';
	$result = ( new CVC_Order_Service() )->create( $items, $token, $source );
	if ( empty( $result['ok'] ) ) {
		$message = ! empty( $result['error'] ) ? (string) $result['error'] : cvc_api_error_message( $result );
		cvc_redirect_with_notice( $back, 'error', $message, null );
	}
	$pay = cvc_order_pay_url( $result, $back );
	if ( '' === $pay ) {
		cvc_redirect_with_notice( $back, 'error', 'Không khởi tạo được thanh toán. Vui lòng thử lại sau.', null );
	}
	wp_redirect( $pay ); // phpcs:ignore WordPress.Security.SafeRedirect -- cổng VNPay hoặc trang QR nội bộ
	exit;
}

/** Ô "Có mã nhóm?" – nhập mã để nhận gói / Vé bạn trong nhóm đã mua. */
function cvc_pkg_redeem_form( string $back, ?string $token, string $anchor = 'ma-nhom' ): void {
	$code = cvc_pkg_group_code_from_url();
	?>
	<div class="gs-redeem" id="<?php echo esc_attr( $anchor ); ?>">
		<h3><i class="fa-solid fa-key" aria-hidden="true"></i> Có mã nhóm?</h3>
		<p>Bạn trong nhóm đã mua gói hoặc Vé cho bạn: nhập mã để nhận ngay, không phải trả thêm.</p>
		<?php if ( null === $token ) : ?>
			<a class="pw-btn is-primary" rel="nofollow" href="<?php echo esc_url( cvc_login_url( add_query_arg( 'ma-nhom', $code, $back ) . '#ma-nhom' ) ); ?>">Đăng nhập để nhập mã</a>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="gs-redeem-f">
				<?php wp_nonce_field( 'cvc_pkg_redeem' ); ?>
				<input type="hidden" name="action" value="cvc_pkg_redeem">
				<input type="hidden" name="back" value="<?php echo esc_attr( $back ); ?>">
				<label class="screen-reader-text" for="gs-redeem-c">Mã nhóm</label>
				<input id="gs-redeem-c" name="code" maxlength="20" autocomplete="off" placeholder="VD: 7KX2QPMA" value="<?php echo esc_attr( $code ); ?>" required>
				<button type="submit" class="pw-btn is-primary">Nhận gói</button>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_cvc_pkg_redeem', 'cvc_pkg_redeem_post' );
add_action( 'admin_post_nopriv_cvc_pkg_redeem', 'cvc_pkg_redeem_post' );
function cvc_pkg_redeem_post(): void {
	$back = wp_validate_redirect( esc_url_raw( wp_unslash( (string) ( $_POST['back'] ?? '' ) ) ), home_url( '/goi-on-thi/' ) );
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cvc_pkg_redeem' ) ) {
		cvc_redirect_with_notice( $back, 'error', 'Phiên làm việc đã hết hạn, anh/chị nhập lại mã.', null );
	}
	$token = cvc_auth_token();
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$code = substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['code'] ?? '' ) ), 0, 20 );
	$res  = ( new CVC_Api_Client( null, 15 ) )->post( '/api/me/group-codes/redeem', array( 'code' => $code ), $token );
	$msg  = (string) ( $res['data']['message'] ?? '' );
	if ( ! empty( $res['ok'] ) ) {
		cvc_redirect_with_notice( cvc_account_url( 'my-documents' ), 'success', '' !== $msg ? $msg : 'Đã nhận gói.', null );
	}
	cvc_redirect_with_notice( add_query_arg( 'ma-nhom', $code, remove_query_arg( 'ma-nhom', $back ) ) . '#ma-nhom', 'error', '' !== $msg ? $msg : 'Chưa nhận được mã, anh/chị thử lại sau ít phút.', null );
}

/** Tài khoản → Tài liệu đã mua: đơn mua nhóm + mã từng chỗ (chép, gửi link). */
function cvc_pkg_group_account_box( string $token ): void {
	$res  = ( new CVC_Api_Client( null, 10 ) )->get( '/api/me/group-codes', array(), $token );
	$rows = ! empty( $res['ok'] ) ? (array) ( $res['data']['data'] ?? array() ) : array();
	?>
	<style>
	.gs-acct-g{margin:10px 0;padding:12px 14px;border:1px solid #e2e8f0;border-radius:12px}
	.gs-acct-c{list-style:none;margin:8px 0 0;padding:0;display:grid;gap:6px}
	.gs-acct-c li{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
	.gs-acct-c code{font-size:16px;letter-spacing:.1em;font-weight:bold}
	.gs-acct-c li.is-used code{text-decoration:line-through;opacity:.6}
	.gs-acct .pw-btn{padding:6px 12px;border-radius:10px;border:1px solid #cbd5e1;background:#f8fafc;font-weight:bold;cursor:pointer}
	.gs-acct .gs-redeem{margin-top:12px;padding:14px;border:1px dashed #cbd5e1;border-radius:12px}
	.gs-acct .gs-redeem-f{display:flex;gap:8px;flex-wrap:wrap}
	.gs-acct .gs-redeem-f input{flex:1;min-width:160px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:10px;text-transform:uppercase;letter-spacing:.1em}
	.gs-acct .pw-btn.is-primary{background:#c99c43;color:#1f1504;border-color:#c99c43}
	</style>
	<section id="ma-nhom" aria-labelledby="gs-grp-h" class="gs-acct">
		<h2 id="gs-grp-h" class="ax-h2"><i class="fa-solid fa-user-group" aria-hidden="true"></i>Mua nhóm</h2>
		<?php foreach ( $rows as $g ) : ?>
			<?php $left = count( array_filter( (array) $g['codes'], static fn ( $x ) => empty( $x['used'] ) ) ); ?>
			<div class="gs-acct-g">
				<p class="gs-acct-t"><b><?php echo esc_html( (string) $g['label'] ); ?></b> · <?php echo (int) $g['seats']; ?> chỗ · còn <?php echo (int) $left; ?> mã chưa dùng</p>
				<ul class="gs-acct-c">
					<?php foreach ( (array) $g['codes'] as $cd ) : ?>
						<?php $link = add_query_arg( 'ma-nhom', (string) $cd['code'], home_url( '/goi-on-thi/' ) ) . '#ma-nhom'; ?>
						<li class="<?php echo ! empty( $cd['used'] ) ? 'is-used' : ''; ?>">
							<code><?php echo esc_html( (string) $cd['code'] ); ?></code>
							<?php if ( ! empty( $cd['mine'] ) ) : ?>
								<span>Bạn đã dùng</span>
							<?php elseif ( ! empty( $cd['used'] ) ) : ?>
								<span>Đã có người dùng</span>
							<?php else : ?>
								<button type="button" class="pw-btn" data-gs-copy="<?php echo esc_attr( 'Mã nhận gói ôn thi Công Viên Chức: ' . $cd['code'] . ' – nhập tại ' . $link ); ?>">Chép mã + link</button>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
		<?php if ( ! $rows ) : ?>
			<p class="text-sm text-ink-muted">Mua gói hoặc Vé cho nhóm từ 2 người ở trang <a href="<?php echo esc_url( home_url( '/goi-on-thi/' ) ); ?>">Gói ôn thi</a>: mỗi người được giảm giá, mỗi bạn nhận một mã.</p>
		<?php endif; ?>
		<?php cvc_pkg_redeem_form( cvc_account_url( 'my-documents' ), $token, 'nhap-ma-nhom' ); ?>
		<script>
		document.addEventListener('click', function (e) {
			var b = e.target.closest && e.target.closest('[data-gs-copy]'); if (!b) { return; }
			var t = b.getAttribute('data-gs-copy'), done = function () { b.textContent = 'Đã chép'; setTimeout(function () { b.textContent = 'Chép mã + link'; }, 1800); };
			if (navigator.clipboard) { navigator.clipboard.writeText(t).then(done, function () { window.prompt('Chép mã:', t); }); } else { window.prompt('Chép mã:', t); }
		});
		</script>
	</section>
	<hr class="ax-sep">
	<?php
}
