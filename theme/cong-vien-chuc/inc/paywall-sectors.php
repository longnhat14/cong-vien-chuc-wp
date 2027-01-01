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
		<section class="gp-sec" id="hoi-dap">
			<div class="gp-wrap">
				<header class="gp-head"><p class="gp-kicker">Giải đáp</p><h2>Vì sao mỗi ngành một gói?</h2></header>
				<div class="gp-faq">
					<details open><summary>Tôi thuộc ngành nào?</summary><p>Gõ tên kỳ thi vào ô tìm ở trên: hệ thống xếp ngành theo tên tin và cơ quan tuyển. Kỳ thi Ban Quản lý dự án vào ngành Ban QLDA; Văn phòng đăng ký đất đai, Trung tâm phát triển quỹ đất, địa chính vào ngành Đất đai; trường học và viên chức giáo dục vào ngành Giáo viên; còn lại dùng Gói chung.</p></details>
					<details><summary>Gói Giáo viên và Gói chung khác nhau thế nào?</summary><p>Cùng một sản phẩm và cùng giá: gói 30 / 90 / 365 ngày mở mọi tin thường. Trang Giáo viên có thêm Phòng tập giảng, giáo viên thật chấm video và lộ trình thi giảng.</p></details>
					<details><summary>Vì sao gói Ban QLDA, Đất đai giá riêng?</summary><p>Các kỳ thi có giá riêng dùng bộ đề và tài liệu chuyên ngành viết riêng (luật xây dựng, đầu tư, đất đai), nên gói 30 / 90 / 365 ngày không mở các tin này. Tin cùng ngành chưa có giá riêng vẫn mở bằng gói hoặc Vé thường.</p></details>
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
	$rows = $stage[ $sec ] ?? array(
		array( 'Vòng 1', 'Kiến thức chung', 'Đề riêng theo tin, đề bám danh mục ôn tập, ngoại ngữ nếu có', 'Vé kỳ thi hoặc gói 30 / 90 / 365 ngày' ),
		array( 'Vòng 2', 'Nghiệp vụ chuyên ngành', 'Phòng thi viết có AI chấm, đề trắc nghiệm vòng 2 theo vị trí', 'Vé kỳ thi hoặc gói' ),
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
	$chung = '<a href="' . esc_url( cvc_pkg_sector_url( 'chung' ) ) . '">Gói chung</a>';
	switch ( $sec ) {
		case 'giao-vien':
			return array(
				array( 'Gói Giáo viên có khác gói 30 / 90 / 365 ngày thường không?', 'Cùng sản phẩm và cùng giá: mở mọi tin thường trong thời hạn (đề riêng, đề bám danh mục, phòng thi viết). Trang này gom thêm phần riêng của ngành giáo viên: Phòng tập giảng, giáo viên thật chấm video tập giảng, gọi 1-1 và hội đồng thi thử (trả theo lượt).' ),
				array( 'Vòng 2 thi giảng ôn thế nào?', 'Dùng <a href="' . esc_url( home_url( '/phong-tap-giang/' ) ) . '">Phòng tập giảng</a> để soạn và tập theo phiếu chấm; khi cần người thật nhận xét, đặt lượt giáo viên chấm video hoặc gọi 1-1 ở mục Chuyên gia đồng hành.' ),
			);
		case 'ban-qlda':
		case 'dat-dai':
			return array(
				array( 'Gói ' . esc_html( (string) $s['name'] ) . ' khác gói 30 / 90 / 365 ngày thế nào?', 'Các kỳ thi ' . esc_html( (string) $s['name'] ) . ' có giá riêng dùng bộ đề và tài liệu chuyên ngành viết riêng, nên gói 30 / 90 / 365 ngày không mở các tin này. Vé mở trọn một kỳ thi đến hết ngày thi. Tin cùng ngành chưa có giá riêng vẫn mở bằng gói hoặc Vé thường ở ' . $chung . '.' ),
				array( 'Đăng ký chờ Gói chuyên sâu là gì?', 'Khi kỳ thi chưa có chuyên gia đã xác minh, bạn ghi danh chờ (không trả tiền). Khi có chuyên gia và mở bán, Công Viên Chức báo bạn qua email để đăng ký.' ),
			);
	}

	return array();
}
