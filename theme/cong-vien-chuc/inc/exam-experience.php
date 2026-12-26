<?php
/**
 * Kinh nghiệm kỳ thi do thí sinh chia sẻ + Bảng tôn vinh người đóng góp (14/12/2026, PR1).
 * Kế hoạch: claude/ke-hoach-kinh-nghiem-ky-thi-cong-dong.md – tôn vinh trước, quyền lợi sau.
 *
 *  - cvc_honor_card( 'lg' | 'md' | 'strip', $slot ): thẻ "Tôn vinh những người đã đóng góp cho Công Viên Chức và cộng đồng".
 *  - cvc_rd_render_experiences( $recruitment ): khối "Kỳ thi đã diễn ra thế nào" trên trang tin.
 *  - /kinh-nghiem-thi/ (template-exam-experience.php): phiếu chia sẻ + danh sách mới đăng.
 * API: GET /api/honor, /api/recruitments/{id}/experiences, /api/exam-experiences/options|recent; POST /api/exam-experiences.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_xp_api( string $path, array $q = array(), int $ttl = 300 ): array {
	if ( function_exists( 'cvc_sf_api' ) ) {
		return cvc_sf_api( $path, $q, $ttl );
	}
	$res = ( new CVC_Api_Client( null, 6 ) )->get( $path, $q );

	return ! empty( $res['ok'] ) && is_array( $res['data']['data'] ?? null ) ? $res['data']['data'] : array();
}

function cvc_honor_data(): array {
	return cvc_xp_api( '/api/honor', array(), 5 * MINUTE_IN_SECONDS );
}

function cvc_contributor_url( int $id ): string {
	return home_url( '/nguoi-dong-gop/' . $id . '/' );
}

function cvc_xp_url( int $rid = 0 ): string {
	return $rid ? add_query_arg( 'tin', $rid, home_url( '/kinh-nghiem-thi/' ) ) : home_url( '/kinh-nghiem-thi/' );
}

/** Huy hiệu vòng nguyệt quế + huy chương (SVG vẽ bằng code). */
function cvc_honor_crest( int $size = 64 ): string {
	$leaf = '';
	for ( $i = 0; $i < 7; $i++ ) {
		$a     = 200 - $i * 20;
		$x     = 50 + 34 * cos( deg2rad( $a ) );
		$y     = 52 + 34 * sin( deg2rad( $a ) );
		$x2    = 100 - $x;
		$leaf .= sprintf( '<ellipse cx="%.1f" cy="%.1f" rx="6.2" ry="2.6" transform="rotate(%d %.1f %.1f)"/>', $x, $y, $a + 60, $x, $y );
		$leaf .= sprintf( '<ellipse cx="%.1f" cy="%.1f" rx="6.2" ry="2.6" transform="rotate(%d %.1f %.1f)"/>', $x2, $y, 120 - $a, $x2, $y );
	}

	return '<svg class="cvc-honor-crest" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 100 100" aria-hidden="true" focusable="false">'
		. '<g fill="var(--hn-leaf)">' . $leaf . '</g>'
		. '<circle cx="50" cy="48" r="19" fill="var(--hn-gold)" stroke="var(--hn-gold-dk)" stroke-width="2"/>'
		. '<circle cx="50" cy="48" r="13.5" fill="none" stroke="var(--hn-ivory)" stroke-width="1.4"/>'
		. '<path d="M50 39.5l2.6 5.3 5.8.8-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.2-4.1 5.8-.8z" fill="var(--hn-ivory)"/>'
		. '<path d="M41 66l-4 18 7-4 4 7 2-20zM59 66l4 18-7-4-4 7-2-20z" fill="var(--hn-red)"/></svg>';
}

function cvc_honor_css(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style id="cvc-honor-css">
	.cvc-honor,.cvc-hstrip,.cvc-xp,.cvc-pledge{--hn-ivory:#fbf6e8;--hn-paper:#fffdf7;--hn-gold:#c9a03f;--hn-gold-dk:#8a6a1f;--hn-leaf:#7d8c3a;--hn-red:#9b2226;--hn-ink:#33260f;--hn-mute:#6f5f42;--hn-line:#e3cf98}
	.cvc-honor{position:relative;background:linear-gradient(180deg,var(--hn-paper),var(--hn-ivory));border:1px solid var(--hn-line);border-radius:18px;padding:22px 20px 18px;color:var(--hn-ink);box-shadow:inset 0 0 0 4px var(--hn-paper),inset 0 0 0 5px var(--hn-line);text-align:center;overflow:hidden}
	.cvc-honor::before{content:"";position:absolute;inset:0;background:radial-gradient(120% 60% at 50% 0,rgba(201,160,63,.16),transparent 60%);pointer-events:none}
	.cvc-honor-crest{display:block;margin:0 auto 4px}
	.cvc-honor-kicker{margin:0;font-size:12px;letter-spacing:.18em;text-transform:uppercase;font-weight:800;color:var(--hn-red)}
	.cvc-honor h2,.cvc-honor .cvc-honor-title{font-family:"Noto Serif","Times New Roman",Georgia,serif;font-weight:700;font-size:clamp(19px,2.6vw,26px);line-height:1.3;margin:6px auto 6px;max-width:34ch;color:var(--hn-ink);text-wrap:balance}
	.cvc-honor.is-md h2,.cvc-honor.is-md .cvc-honor-title{font-size:18px}
	.cvc-honor-rule{width:120px;height:2px;margin:8px auto 10px;background:linear-gradient(90deg,transparent,var(--hn-gold),transparent)}
	.cvc-honor-sub{margin:0 auto 12px;max-width:62ch;font-size:14.5px;line-height:1.55;color:var(--hn-mute)}
	.cvc-honor-list{list-style:none;margin:0 auto 12px;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px;max-width:980px;text-align:left}
	.cvc-honor.is-md .cvc-honor-list{grid-template-columns:1fr}
	.cvc-honor-list li{display:flex;gap:10px;align-items:center;background:var(--hn-paper);border:1px solid var(--hn-line);border-radius:12px;padding:8px 10px;min-width:0}
	.cvc-honor-av{flex:0 0 40px;width:40px;height:40px;border-radius:50%;border:2px solid var(--hn-gold);object-fit:cover;background:var(--hn-ivory);display:grid;place-items:center;font-weight:800;color:var(--hn-gold-dk);font-family:"Noto Serif","Times New Roman",serif}
	.cvc-honor-nm{display:block;font-weight:800;font-size:15px;color:var(--hn-ink);overflow-wrap:anywhere;font-family:"Noto Serif","Times New Roman",Georgia,serif}
	.cvc-honor-mt{display:block;font-size:12.5px;color:var(--hn-mute)}
	.cvc-honor-pio{display:inline-block;margin-left:4px;padding:0 6px;border-radius:6px;background:var(--hn-red);color:#fff;font-size:11px;font-weight:800;font-family:system-ui,sans-serif;vertical-align:1px}
	.cvc-honor-sec{margin:6px 0 8px;font-size:13px;letter-spacing:.14em;text-transform:uppercase;color:var(--hn-red);font-weight:800}.cvc-honor-nm a{color:inherit;text-decoration:none;border-bottom:1px dotted var(--hn-gold)}
	.cvc-honor-stats{margin:0 0 12px;font-size:13.5px;color:var(--hn-mute)}.cvc-honor-stats b{color:var(--hn-ink)}
	.cvc-honor-empty{margin:4px auto 14px;max-width:60ch;font-size:15px;line-height:1.6;color:var(--hn-ink);font-family:"Noto Serif","Times New Roman",Georgia,serif;font-style:italic}
	.cvc-honor-cta{display:flex;flex-wrap:wrap;gap:8px 14px;justify-content:center;align-items:center}
	.cvc-honor-btn{display:inline-block;padding:10px 18px;border-radius:999px;background-color:#9b2226;background-image:linear-gradient(180deg,#a8282d,var(--hn-red,#9b2226));color:#fff!important;font-weight:800;text-decoration:none;box-shadow:0 2px 0 rgba(0,0,0,.12)}
	.cvc-honor-btn:hover{filter:brightness(1.06)}.cvc-honor-btn:focus-visible,.cvc-honor-link:focus-visible{outline:3px solid var(--hn-gold);outline-offset:2px}
	.cvc-honor-link{font-weight:700;color:var(--hn-gold-dk)!important}
	.cvc-honor-note{margin:10px 0 0;font-size:12px;color:var(--hn-mute)}
	.cvc-hstrip{display:flex;flex-wrap:wrap;gap:4px 10px;align-items:center;justify-content:center;padding:8px 12px;background:var(--hn-ivory);border-top:2px solid var(--hn-gold);border-bottom:1px solid var(--hn-line);color:var(--hn-ink);font-size:13.5px;text-align:center}
	.cvc-hstrip b{font-family:"Noto Serif","Times New Roman",Georgia,serif}.cvc-hstrip a{color:var(--hn-red);font-weight:800}
	@media (prefers-reduced-motion:no-preference){.cvc-honor-nm.is-new{background:linear-gradient(90deg,var(--hn-ink) 40%,var(--hn-gold) 50%,var(--hn-ink) 60%);background-size:300% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:cvcHnShine 4s linear infinite}@keyframes cvcHnShine{from{background-position:100% 0}to{background-position:0 0}}}
	.cvc-xp h2{font-family:"Noto Serif","Times New Roman",Georgia,serif}
	.cvc-xp-tags{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.cvc-xp-tag{padding:3px 9px;border-radius:999px;background:#f4ecd6;border:1px solid var(--hn-line);font-size:13px}.cvc-xp-tag b{color:var(--hn-red)}
	.cvc-xp-q{border-left:3px solid var(--hn-gold);padding:6px 10px;margin:8px 0;background:var(--hn-paper);border-radius:0 8px 8px 0}
	.cvc-xp-q small,.cvc-xp-by{display:block;color:var(--hn-mute);font-size:12.5px}
	.cvc-xp-lbl{display:inline-block;padding:0 6px;border-radius:6px;font-size:11.5px;font-weight:800;background:#fde8e1;color:var(--hn-red)}.cvc-xp-lbl.ok{background:#e7f4ea;color:#1d6b35}
	</style>
	<?php
}

function cvc_honor_initial( string $name ): string {
	$parts = preg_split( '/\s+/u', trim( $name ) ) ?: array();
	$last  = (string) end( $parts );

	return mb_strtoupper( mb_substr( '' !== $last ? $last : 'T', 0, 1 ) );
}

function cvc_honor_person( array $p, string $slot, bool $new = false ): string {
	$name = (string) ( $p['name'] ?? 'Thí sinh' );
	$av   = ! empty( $p['avatar'] ) ? '<img class="cvc-honor-av" src="' . esc_url( (string) $p['avatar'] ) . '" alt="" width="40" height="40" loading="lazy">' : '<span class="cvc-honor-av" aria-hidden="true">' . esc_html( cvc_honor_initial( $name ) ) . '</span>';
	$meta = array();
	if ( ! empty( $p['contributions'] ) ) {
		$meta[] = (int) $p['contributions'] . ' đóng góp';
	}
	if ( ! empty( $p['province'] ) ) {
		$meta[] = (string) $p['province'];
	}
	if ( ! empty( $p['helped'] ) ) {
		$meta[] = 'đã đến ' . number_format_i18n( (int) $p['helped'] ) . ' thí sinh';
	}
	if ( ! empty( $p['what'] ) ) {
		$meta[] = wp_trim_words( (string) $p['what'], 12, '…' );
	}
	$pio = ! empty( $p['pioneer'] ) ? '<span class="cvc-honor-pio" title="Người mở đường – người đầu tiên chia sẻ kỳ thi">Người mở đường' . ( (int) $p['pioneer'] > 1 ? ' ×' . (int) $p['pioneer'] : '' ) . '</span>' : '';
	if ( ! empty( $p['expert'] ) ) {
		$pio .= '<span class="cvc-honor-pio" title="Chuyên gia đã được Công Viên Chức xác minh">Chuyên gia</span>';
	}

	$nm = esc_html( $name );
	if ( ! empty( $p['id'] ) ) {
		$nm = '<a href="' . esc_url( cvc_contributor_url( (int) $p['id'] ) ) . '" data-cvc-go="honor-' . esc_attr( $slot ) . '-profile">' . $nm . '</a>';
	}

	return '<li>' . $av . '<span><span class="cvc-honor-nm' . ( $new ? ' is-new' : '' ) . '">' . $nm . '</span>' . $pio . '<span class="cvc-honor-mt">' . esc_html( implode( ' · ', $meta ) ) . '</span></span></li>';
}

/**
 * Thẻ tôn vinh – trang trọng, xuất hiện khắp nơi (quyết định 8, 14/12/2026).
 */
function cvc_honor_card( string $size = 'md', string $slot = 'x', int $rid = 0 ): string {
	$d     = cvc_honor_data();
	$slot  = preg_replace( '/[^a-z0-9-]/', '', $slot ) ?: 'x';
	$go    = 'honor-' . $slot;
	$cta   = 'xp-page' === $slot ? '#xp-form-h' : cvc_xp_url( $rid );
	$total = (int) ( $d['total_contributors'] ?? 0 );
	$wait  = (int) ( $d['waiting_exams'] ?? 0 );
	ob_start();
	cvc_honor_css();
	if ( 'strip' === $size ) {
		$names = array_map( static fn ( $p ) => (string) $p['name'], array_slice( (array) ( $d['latest'] ?? array() ), 0, 3 ) );
		echo '<div class="cvc-hstrip" role="note">';
		if ( $names ) {
			echo '<span>★ <b>Tôn vinh người đóng góp cho Công Viên Chức và cộng đồng:</b> <a href="' . esc_url( home_url( '/vinh-danh/#nguoi-dong-gop' ) ) . '" data-cvc-go="' . esc_attr( $go ) . '">' . esc_html( implode( ' · ', $names ) ) . '</a></span>';
		} else {
			echo '<span>★ <b>Bảng tôn vinh đang chờ những người mở đường đầu tiên</b>' . ( $wait ? ' – ' . esc_html( number_format_i18n( $wait ) ) . ' kỳ thi viên chức đang chờ người chia sẻ' : '' ) . '.</span>';
		}
		echo ' <a href="' . esc_url( $cta ) . '" data-cvc-go="' . esc_attr( $go ) . '-cta">Bạn đã thi? Ghi tên mình →</a></div>';

		return (string) ob_get_clean();
	}
	$lg    = 'lg' === $size;
	$list  = $lg ? (array) ( $d['all'] ?? array() ) : array_slice( (array) ( ( $d['month'] ?? array() ) ?: ( $d['all'] ?? array() ) ), 0, 5 );
	$hid   = 'cvc-honor-h-' . $slot;
	echo '<section class="cvc-honor is-' . esc_attr( $size ) . '" aria-labelledby="' . esc_attr( $hid ) . '"' . ( $lg ? ' id="nguoi-dong-gop"' : '' ) . '>';
	echo cvc_honor_crest( $lg ? 76 : 56 ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG tĩnh.
	echo '<p class="cvc-honor-kicker">Bảng vàng cộng đồng</p>';
	echo '<' . ( $lg ? 'h2' : 'p' ) . ' class="cvc-honor-title" id="' . esc_attr( $hid ) . '">Tôn vinh những người đã đóng góp cho Công Viên Chức và cộng đồng</' . ( $lg ? 'h2' : 'p' ) . '>';
	echo '<div class="cvc-honor-rule" aria-hidden="true"></div>';
	if ( $list ) {
		if ( $lg ) {
			echo '<p class="cvc-honor-sub">Những thí sinh đã chia sẻ chủ đề, câu hỏi và kinh nghiệm sau kỳ thi – để người thi sau ôn đúng trọng tâm. Công Viên Chức trân trọng ghi danh.</p>';
		}
		$month = (array) ( $d['month'] ?? array() );
		if ( $lg && $month && count( $month ) !== count( $list ) ) {
			// PR3: /vinh-danh/ – Người đóng góp tháng này + mọi thời gian.
			foreach ( array( 'Tháng ' . (string) ( $d['month_label'] ?? '' ) => $month, 'Mọi thời gian' => $list ) as $hd => $ls ) {
				echo '<h3 class="cvc-honor-sec">' . esc_html( $hd ) . '</h3><ol class="cvc-honor-list">';
				foreach ( $ls as $i => $p ) {
					echo cvc_honor_person( (array) $p, $slot, 0 === $i ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong hàm.
				}
				echo '</ol>';
			}
		} else {
			echo '<ol class="cvc-honor-list">';
			foreach ( $list as $i => $p ) {
				echo cvc_honor_person( (array) $p, $slot, 0 === $i ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong hàm.
			}
			echo '</ol>';
		}
		echo '<p class="cvc-honor-stats"><b>' . esc_html( number_format_i18n( $total ) ) . '</b> người đã đóng góp · <b>' . esc_html( number_format_i18n( (int) ( $d['total_contributions'] ?? 0 ) ) ) . '</b> chia sẻ được ghi danh' . ( ! empty( $d['total_helped'] ) ? ' · đã đến <b>' . esc_html( number_format_i18n( (int) $d['total_helped'] ) ) . '</b> thí sinh' : '' ) . ( $wait ? ' · còn <b>' . esc_html( number_format_i18n( $wait ) ) . '</b> kỳ thi chờ người mở đường' : '' ) . '</p>';
	} else {
		echo '<p class="cvc-honor-empty">Bảng vàng đang chờ những người mở đường đầu tiên.' . ( $wait ? ' ' . esc_html( number_format_i18n( $wait ) ) . ' kỳ thi viên chức đang chờ người chia sẻ – người đầu tiên của mỗi kỳ được ghi danh “Người mở đường”.' : '' ) . '</p>';
	}
	echo '<div class="cvc-honor-cta"><a class="cvc-honor-btn" href="' . esc_url( $cta ) . '" data-cvc-go="' . esc_attr( $go ) . '-cta">Bạn đã thi? Ghi tên mình vào bảng tôn vinh</a>';
	if ( ! $lg ) {
		echo '<a class="cvc-honor-link" href="' . esc_url( home_url( '/vinh-danh/#nguoi-dong-gop' ) ) . '" data-cvc-go="' . esc_attr( $go ) . '">Xem bảng tôn vinh →</a>';
	} else {
		echo '<a class="cvc-honor-link" href="' . esc_url( home_url( '/dang-ky-chuyen-gia/' ) ) . '" data-cvc-go="' . esc_attr( $go ) . '-expert">Bạn là giáo viên? Đăng ký chuyên gia xác minh →</a>';
	}
	echo '</div><p class="cvc-honor-note">3 phút ghi lại chủ đề, câu hỏi bạn nhớ sau khi ra khỏi phòng thi – giúp hàng trăm người thi sau.</p></section>';

	return (string) ob_get_clean();
}

/** Khối "Kỳ thi đã diễn ra thế nào" trên trang tin tuyển dụng. */
function cvc_rd_render_experiences( array $recruitment ): void {
	$rid = (int) ( $recruitment['id'] ?? 0 );
	if ( ! $rid ) {
		return;
	}
	$d = cvc_xp_api( '/api/recruitments/' . $rid . '/experiences', array(), 10 * MINUTE_IN_SECONDS );
	cvc_honor_css();
	$n = (int) ( $d['count'] ?? 0 );
	?>
	<section class="rd-card cvc-xp" id="kinh-nghiem-thi" aria-labelledby="rd-xp-h">
		<div class="rd-card-head"><h2 id="rd-xp-h"><span class="rd-ico" aria-hidden="true">★</span>Kỳ thi đã diễn ra thế nào – thí sinh chia sẻ</h2></div>
		<div class="rd-card-body">
		<?php if ( 0 === $n ) : ?>
			<p><b>Chưa có ai chia sẻ kỳ thi này.</b> Nếu bạn đã dự thi, hãy dành 3 phút ghi lại chủ đề, câu hỏi bạn nhớ và kinh nghiệm – người đầu tiên được ghi danh <b>“Người mở đường kỳ thi”</b> trên bảng tôn vinh của Công Viên Chức.</p>
			<p class="rd-small rd-muted">Chỉ ghi lại <b>sau khi ra khỏi phòng thi</b>; không chụp, không mang đề ra ngoài. Câu tái dựng từ trí nhớ được ghi nhãn rõ ràng.</p>
			<p><a class="cvc-honor-btn" href="<?php echo esc_url( cvc_xp_url( $rid ) ); ?>" data-cvc-go="xp-rec-cta">Chia sẻ kỳ thi này</a></p>
			<?php cvc_xp_pledge_box( $rid, 'rec' ); ?>
		<?php else : ?>
			<p class="cvc-xp-by"><?php echo (int) $n; ?> thí sinh đã chia sẻ<?php echo ! empty( $d['rounds'] ) ? ' · ' . esc_html( implode( ', ', (array) $d['rounds'] ) ) : ''; ?><?php echo ! empty( $d['dates'] ) ? ' · ngày thi: ' . esc_html( implode( ', ', (array) $d['dates'] ) ) : ''; ?></p>
			<div class="cvc-xp-tags">
				<?php if ( ! empty( $d['modes'] ) ) : ?><span class="cvc-xp-tag"><?php echo esc_html( implode( ' / ', (array) $d['modes'] ) ); ?></span><?php endif; ?>
				<?php if ( ! empty( $d['questions_count'] ) ) : ?><span class="cvc-xp-tag"><?php echo esc_html( implode( ' / ', array_map( 'intval', (array) $d['questions_count'] ) ) ); ?> câu</span><?php endif; ?>
				<?php if ( ! empty( $d['durations'] ) ) : ?><span class="cvc-xp-tag"><?php echo esc_html( implode( ' / ', array_map( 'intval', (array) $d['durations'] ) ) ); ?> phút</span><?php endif; ?>
				<?php if ( ! empty( $d['difficulty'] ) ) : ?><span class="cvc-xp-tag">Độ khó: <b><?php echo esc_html( (string) $d['difficulty'] ); ?></b></span><?php endif; ?>
				<?php if ( null !== ( $d['similarity'] ?? null ) ) : ?><span class="cvc-xp-tag">Giống đề ôn Công Viên Chức: <b>~<?php echo (int) $d['similarity']; ?>%</b></span><?php endif; ?>
			</div>
			<?php if ( ! empty( $d['topics'] ) ) : ?>
				<h3>Chủ đề đã ra</h3>
				<div class="cvc-xp-tags">
					<?php foreach ( (array) $d['topics'] as $t ) : ?>
						<span class="cvc-xp-tag"><?php echo esc_html( (string) $t['label'] ); ?><?php echo ! empty( $t['note'] ) ? ' – ' . esc_html( (string) $t['note'] ) : ''; ?><?php echo (int) $t['people'] > 1 ? ' · <b>' . (int) $t['people'] . ' người</b>' : ''; ?></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $d['questions'] ) ) : ?>
				<h3>Câu hỏi thí sinh nhớ lại</h3>
				<p class="rd-small rd-muted">Tái dựng từ trí nhớ thí sinh, không phải nguyên văn đề thi. Đáp án chỉ ghi “đã xác minh” khi đối chiếu được với Điều luật.</p>
				<?php foreach ( (array) $d['questions'] as $q ) : ?>
					<div class="cvc-xp-q">
						<p><span class="cvc-xp-lbl">Tái dựng từ trí nhớ</span> <?php echo esc_html( (string) $q['text'] ); ?></p>
						<?php if ( ! empty( $q['answer'] ) ) : ?>
							<p><?php if ( ! empty( $q['verified'] ) ) : ?><span class="cvc-xp-lbl ok">Đáp án đã xác minh<?php echo ! empty( $q['verified_by'] ) ? ' – bởi chuyên gia ' . esc_html( (string) $q['verified_by'] ) : ''; ?></span> <?php echo esc_html( (string) $q['answer'] ); ?><?php echo ! empty( $q['basis'] ) ? ' <small>Căn cứ: ' . esc_html( (string) $q['basis'] ) . '</small>' : ''; ?><?php echo ! empty( $q['expert_note'] ) ? ' <small>Ghi chú: ' . esc_html( (string) $q['expert_note'] ) . '</small>' : ''; ?><?php else : ?><span class="cvc-xp-lbl">Chưa xác minh đáp án</span> Thí sinh nhớ: <?php echo esc_html( (string) $q['answer'] ); ?><?php endif; ?></p>
						<?php endif; ?>
						<small>Chia sẻ bởi <?php echo esc_html( (string) $q['by'] ); ?><?php echo ! empty( $q['confidence'] ) ? ' · ' . esc_html( (string) $q['confidence'] ) : ''; ?><?php echo ! empty( $q['round'] ) ? ' · ' . esc_html( (string) $q['round'] ) : ''; ?></small>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
			<?php if ( ! empty( $d['essay_questions'] ) ) : // 22/12/2026 vòng thi viết ?>
				<h3>Đề thi viết thí sinh nhớ lại</h3>
				<p class="rd-small rd-muted">Tái dựng từ trí nhớ thí sinh, không phải nguyên văn đề thi.</p>
				<?php foreach ( (array) $d['essay_questions'] as $q ) : ?>
					<div class="cvc-xp-q">
						<p><span class="cvc-xp-lbl">Tái dựng từ trí nhớ</span> <?php if ( ! empty( $q['part'] ) ) : ?><b><?php echo esc_html( (string) $q['part'] . ( ! empty( $q['points'] ) ? ' · ' . rtrim( rtrim( number_format( (float) $q['points'], 2, ',', '' ), '0' ), ',' ) . ' điểm' : '' ) ); ?>:</b> <?php endif; ?><?php echo esc_html( (string) $q['text'] ); ?></p>
						<small>Chia sẻ bởi <?php echo esc_html( (string) $q['by'] ); ?><?php echo ! empty( $q['confidence'] ) ? ' · ' . esc_html( (string) $q['confidence'] ) : ''; ?></small>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
			<?php if ( ! empty( $d['advice'] ) ) : ?>
				<h3>Lời khuyên cho người thi sau</h3>
				<?php foreach ( (array) $d['advice'] as $a ) : ?>
					<div class="cvc-xp-q"><p><?php echo esc_html( (string) $a['text'] ); ?></p><small>— <?php echo esc_html( (string) $a['by'] ); ?><?php echo ! empty( $a['round'] ) ? ' · ' . esc_html( (string) $a['round'] ) : ''; ?></small></div>
				<?php endforeach; ?>
			<?php endif; ?>
			<?php if ( ! empty( $d['contributors'] ) ) : ?>
				<p class="cvc-xp-by"><b>Trân trọng cảm ơn:</b> <?php echo esc_html( implode( ' · ', array_map( static fn ( $c ) => (string) $c['name'] . ( ! empty( $c['first'] ) ? ' (Người mở đường)' : '' ), (array) $d['contributors'] ) ) ); ?></p>
			<?php endif; ?>
			<p><a class="cvc-honor-btn" href="<?php echo esc_url( cvc_xp_url( $rid ) ); ?>" data-cvc-go="xp-rec-cta2">Bạn cũng đã thi? Bổ sung chia sẻ</a></p>
			<?php cvc_xp_pledge_box( $rid, 'rec' ); ?>
		<?php endif; ?>
		</div>
	</section>
	<?php
	echo cvc_honor_card( 'md', 'rec', $rid ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/* ---------- Gửi phiếu (AJAX → Laravel) ---------- */
add_action( 'wp_ajax_cvc_xp_submit', 'cvc_ajax_xp_submit' );
add_action( 'wp_ajax_nopriv_cvc_xp_submit', 'cvc_ajax_xp_submit' );

function cvc_ajax_xp_submit(): void {
	if ( ! check_ajax_referer( 'cvc_xp_submit', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để được ghi danh.' ), 401 );
	}
	$p      = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$int    = static fn ( $k ) => isset( $p[ $k ] ) && '' !== $p[ $k ] ? absint( $p[ $k ] ) : null;
	$topics = array();
	foreach ( (array) ( $p['docs'] ?? array() ) as $doc ) {
		$topics[] = array( 'doc_id' => absint( $doc ), 'label' => sanitize_text_field( (string) ( $p['doc_note'][ absint( $doc ) ] ?? '' ) ) );
	}
	foreach ( preg_split( '/\r\n|\r|\n/', (string) ( $p['topics_free'] ?? '' ) ) ?: array() as $line ) {
		$line = sanitize_text_field( $line );
		if ( '' !== $line ) {
			$topics[] = array( 'label' => mb_substr( $line, 0, 200 ) );
		}
	}
	$questions = array();
	foreach ( (array) ( $p['q_text'] ?? array() ) as $i => $text ) {
		$text = sanitize_textarea_field( (string) $text );
		if ( '' === trim( $text ) ) {
			continue;
		}
		$questions[] = array(
			'text'       => $text,
			'answer'     => sanitize_text_field( (string) ( $p['q_answer'][ $i ] ?? '' ) ),
			'confidence' => sanitize_key( (string) ( $p['q_conf'][ $i ] ?? 'kha' ) ),
		);
		// 22/12/2026: vòng thi viết - phần thi + điểm của câu.
		$part = sanitize_key( (string) ( $p['q_part'][ $i ] ?? '' ) );
		if ( in_array( $part, array( 'chuyen_mon', 'nghiep_vu', 'tinh_huong' ), true ) ) {
			$questions[ count( $questions ) - 1 ]['part'] = $part;
		}
		$pts = (string) ( $p['q_points'][ $i ] ?? '' );
		if ( '' !== $pts && is_numeric( str_replace( ',', '.', $pts ) ) ) {
			$questions[ count( $questions ) - 1 ]['points'] = (float) str_replace( ',', '.', $pts );
		}
	}
	$body = array_filter(
		array(
			'recruitment_id'   => $int( 'tin' ),
			'exam_label'       => sanitize_text_field( (string) ( $p['exam_label'] ?? '' ) ),
			'round'            => sanitize_key( (string) ( $p['round'] ?? 'v1' ) ),
			'exam_date'        => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $p['exam_date'] ?? '' ) ) ? (string) $p['exam_date'] : null,
			'exam_mode'        => sanitize_key( (string) ( $p['exam_mode'] ?? '' ) ),
			'question_count'   => $int( 'question_count' ),
			'duration_minutes' => $int( 'duration_minutes' ),
			'difficulty'       => $int( 'difficulty' ),
			'similarity'       => isset( $p['similarity'] ) && '' !== $p['similarity'] ? absint( $p['similarity'] ) : null,
			'topics'           => $topics,
			'questions'        => $questions,
			'advice'           => sanitize_textarea_field( (string) ( $p['advice'] ?? '' ) ),
			'result'           => sanitize_key( (string) ( $p['result'] ?? '' ) ),
		),
		static fn ( $v ) => null !== $v && '' !== $v && array() !== $v
	);
	$res = ( new CVC_Api_Client( null, 30 ) )->post( '/api/exam-experiences', $body, $token );
	$msg = (string) ( $res['data']['message'] ?? ( $res['error'] ?? '' ) );
	if ( $res['ok'] ) {
		wp_send_json_success( array( 'message' => $msg ) );
	}
	if ( '' === $msg && ! empty( $res['data']['errors'] ) ) {
		$msg = (string) current( (array) current( (array) $res['data']['errors'] ) );
	}
	wp_send_json_error( array( 'message' => '' !== $msg ? $msg : 'Gửi chưa được, thử lại sau.' ), (int) ( $res['status'] ?: 500 ) );
}

/* ---------- PR2 (14/12/2026): Lời hẹn chia sẻ sau khi thi ---------- */

/** Phiếu + lời hẹn của người đang đăng nhập (1 lần / request). */
function cvc_xp_me(): array {
	static $me = null;
	if ( null !== $me ) {
		return $me;
	}
	$me    = array( 'experiences' => array(), 'pledges' => array(), 'goals' => array() );
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		return $me;
	}
	$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/me/exam-experiences', array(), $token );
	if ( ! empty( $res['ok'] ) ) {
		$me['experiences'] = (array) ( $res['data']['data'] ?? array() );
		$me['pledges']     = (array) ( $res['data']['pledges'] ?? array() );
		$me['goals']       = (array) ( $res['data']['goals'] ?? array() );
	}

	return $me;
}

function cvc_xp_my_pledge( int $rid ): ?array {
	foreach ( cvc_xp_me()['pledges'] as $p ) {
		if ( (int) ( $p['recruitment_id'] ?? 0 ) === $rid ) {
			return $p;
		}
	}

	return null;
}

function cvc_xp_pledge_assets(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style>
	.cvc-pledge{margin:14px 0 4px;border:1px solid #e6d3a3;background:linear-gradient(180deg,#fffdf6,#fbf4e2);border-radius:14px;padding:14px 16px;display:grid;gap:10px}
	.cvc-pledge p{margin:0;line-height:1.55}.cvc-pledge-h{font-size:16.5px;color:#2b2115}
	.cvc-pledge-gain{list-style:none;margin:0;padding:0;display:grid;gap:6px}
	.cvc-pledge-gain li{display:grid;grid-template-columns:22px 1fr;gap:6px;font-size:14.5px;line-height:1.5;color:#2f2a20}
	.cvc-pledge-gain li::before{content:"✓";display:grid;place-items:center;width:20px;height:20px;margin-top:1px;border-radius:50%;background:#1d5c3a;color:#fff;font-size:12px;font-weight:800}
	.cvc-pledge-gain small{display:block;color:#6b5a3a;font-size:13px}
	.cvc-pledge-stat{font-size:13.5px;color:#6b5a3a}.cvc-pledge-ok{color:#1d5c3a;font-weight:700}
	.cvc-pledge form{display:grid;gap:10px}
	.cvc-pledge-row{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
	.cvc-pledge label{display:grid;gap:3px;font-size:13px;color:#4a3f2c}
	.cvc-pledge label.cvc-pledge-chk{display:flex;align-items:center;gap:6px;font-size:13.5px}
	.cvc-pledge input[type=date],.cvc-pledge select,.cvc-pledge input[type=search]{border:1px solid #d9c391;border-radius:9px;padding:8px 9px;font-size:15px;background:#fff;max-width:100%}
	.cvc-pledge select[name=tin]{width:100%}
	.cvc-pledge .cvc-honor-btn{border:0;cursor:pointer;padding:11px 18px;font-size:15px;justify-self:start}
	.cvc-pledge-link{background:none;border:0;padding:0;color:#7a2a24;text-decoration:underline;cursor:pointer;font-size:13.5px}
	.cvc-pledge-note{font-size:12.5px;color:#7a6a4a}
	.cvc-pledge-res{list-style:none;margin:6px 0 0;padding:0;display:grid;gap:4px;max-height:260px;overflow:auto}
	.cvc-pledge-res button{width:100%;text-align:left;background:#fff;border:1px solid #eadcb8;border-radius:9px;padding:7px 9px;font-size:14px;cursor:pointer}
	.cvc-pledge-exams{margin:4px 0 0;padding-left:18px;font-size:14px;line-height:1.55}
	</style>
	<script>
	(function(){var U=<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,H=<?php echo wp_json_encode( home_url( '/' ) ); ?>,C=<?php echo wp_json_encode( function_exists( 'cvc_conquest_url' ) ? cvc_conquest_url() : home_url( '/tai-khoan/' ) ); ?>;
	function esc(t){var d=document.createElement('div');d.textContent=t==null?'':String(t);return d.innerHTML;}
	function post(fd,msg,cb){msg.textContent='Đang lưu...';fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){msg.textContent=(j&&j.data&&j.data.message)||(j&&j.success?'Đã lưu.':'Chưa lưu được, thử lại sau.');if(j&&j.success&&cb)cb(j.data||{});}).catch(function(){msg.textContent='Lỗi mạng, thử lại sau.';});}
	document.addEventListener('submit',function(e){var f=e.target.closest('[data-pledge-form]');if(!f)return;e.preventDefault();var box=f.closest('.cvc-pledge'),m=box.querySelector('[data-pledge-msg]');
		var sel=f.querySelector('select[name=tin]');if(sel&&!sel.value){m.textContent='Hãy chọn kỳ thi của bạn.';return;}
		post(new FormData(f),m,function(d){f.hidden=true;var st=box.querySelector('[data-pledge-state]');if(st)st.hidden=true;var ok=box.querySelector('[data-pledge-done]');if(!ok)return;ok.hidden=false;
			var pl=d.data&&d.data.plan,pp=ok.querySelector('[data-pledge-plan]');if(pl&&pl.goal_id&&pp){pp.querySelector('a').href=C+(C.indexOf('?')<0?'?':'&')+'ho-so='+pl.goal_id;pp.hidden=false;}
			var ex=(d.data&&d.data.exams)||[],ul=ok.querySelector('[data-pledge-exams]');if(ul&&ex.length){ul.innerHTML=ex.map(function(x){return '<li><a href="'+esc(H+'thi-trac-nghiem/'+encodeURIComponent(x.slug)+'/')+'">'+esc(x.title)+'</a> · '+esc(x.questions)+' câu</li>';}).join('');ul.hidden=false;var h=ok.querySelector('[data-pledge-exh]');if(h)h.hidden=false;}});});
	document.addEventListener('change',function(e){var c=e.target.closest('[data-pledge-unknown]');if(!c)return;var d=c.closest('form').querySelector('input[name=exam_date]');d.disabled=c.checked;d.required=!c.checked;if(c.checked)d.value='';});
	var tm=null;document.addEventListener('input',function(e){var q=e.target.closest('[data-pledge-q]');if(!q)return;clearTimeout(tm);var box=q.closest('.cvc-pledge'),ul=box.querySelector('[data-pledge-res]');
		tm=setTimeout(function(){if(q.value.trim().length<2){ul.innerHTML='';return;}var fd=new FormData();fd.append('action','cvc_xp_rec_search');fd.append('n',q.getAttribute('data-n'));fd.append('q',q.value);
			fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var a=(j&&j.data&&j.data.items)||[];ul.innerHTML=a.length?a.map(function(x){return '<li><button type="button" data-pledge-pick="'+esc(x.id)+'">'+esc(x.title)+'</button></li>';}).join(''):'<li class="cvc-pledge-note">Không tìm thấy – thử gõ tên đơn vị hoặc tỉnh.</li>';});},300);});
	document.addEventListener('click',function(e){var b=e.target.closest('[data-pledge-cancel]');if(b){var box=b.closest('.cvc-pledge'),fd=new FormData();fd.append('action','cvc_xp_pledge_cancel');fd.append('n',b.getAttribute('data-n'));fd.append('id',b.getAttribute('data-pledge-cancel'));fd.append('tin',b.getAttribute('data-tin')||'');post(fd,box.querySelector('[data-pledge-msg]'),function(){var s=box.querySelector('[data-pledge-state]');if(s)s.hidden=true;var f=box.querySelector('[data-pledge-form]');if(f)f.hidden=false;});return;}
		var c=e.target.closest('[data-pledge-edit]');if(c){var f=c.closest('.cvc-pledge').querySelector('[data-pledge-form]');if(f){f.hidden=!f.hidden;}return;}
		var t=e.target.closest('[data-pledge-find]');if(t){var w=t.closest('.cvc-pledge').querySelector('[data-pledge-search]');w.hidden=!w.hidden;if(!w.hidden)w.querySelector('input').focus();return;}
		var p=e.target.closest('[data-pledge-pick]');if(p){var box=p.closest('.cvc-pledge'),sel=box.querySelector('select[name=tin]'),id=p.getAttribute('data-pledge-pick'),o=sel.querySelector('option[value="'+id+'"]');if(!o){o=document.createElement('option');o.value=id;o.textContent=p.textContent;sel.appendChild(o);}sel.value=id;box.querySelector('[data-pledge-search]').hidden=true;}});})();
	</script>
	<?php
}

/**
 * Hộp "Chọn lịch thi của bạn" (14/12/2026 – anh Nhật: mỗi thao tác người dùng phải thấy ngay lợi ích).
 * Lợi ích thật đã nối: đề ôn gắn tin; thông báo văn bản mới của hội đồng (RoundService::notifyFollowers);
 * email danh mục tài liệu (EmailFunnel::syllabusCandidate); đếm ngược 30/14/7/3 (EmailOrchestrator) + nhắc tối trước ngày thi.
 * Đổi lại: hẹn chia sẻ sau khi thi.
 *
 * @param bool $picker hiện ô chọn kỳ thi (mặc định kỳ thi của ngữ cảnh, danh sách tin liên quan, gõ tên).
 */
function cvc_xp_pledge_box( int $rid, string $slot = 'rec', array $rec = array(), bool $picker = false ): void {
	cvc_xp_pledge_assets();
	$st     = $rid ? cvc_xp_api( '/api/recruitments/' . $rid . '/pledges', array(), 10 * MINUTE_IN_SECONDS ) : array();
	$in     = function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in();
	$mine   = $in && $rid ? cvc_xp_my_pledge( $rid ) : null;
	$cnt    = (int) ( $st['count'] ?? 0 );
	$own    = (int) ( $st['exams_own'] ?? 0 );
	$n      = wp_create_nonce( 'cvc_xp_pledge' );
	$back   = 'rec' === $slot ? home_url( strtok( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), '?' ) ) . '#loi-hen' : cvc_xp_url( $rid ) . '#loi-hen'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$login  = function_exists( 'cvc_login_url' ) ? cvc_login_url( $back ) : wp_login_url( $back );
	$active = $mine && 'active' === ( $mine['status'] ?? '' );
	$goal   = $in && $rid ? ( cvc_xp_me()['goals'][ $rid ] ?? null ) : null;
	$pre    = $active ? (string) ( $mine['exam_date'] ?? '' ) : (string) ( $goal['date'] ?? '' );
	$cands  = array();
	if ( $picker && $in ) {
		$res   = ( new CVC_Api_Client( null, 8 ) )->get( '/api/me/exam-candidates', array(), cvc_auth_token() );
		$cands = ! empty( $res['ok'] ) ? (array) ( $res['data']['data'] ?? array() ) : array();
		if ( $rid ) {
			$cands = array_values( array_filter( $cands, static fn ( $c ) => (int) $c['id'] !== $rid ) );
			array_unshift( $cands, array( 'id' => $rid, 'title' => (string) ( $rec['title'] ?? ( $mine['exam'] ?? 'Kỳ thi này' ) ), 'why' => '' ) );
		}
	}
	?>
	<div class="cvc-pledge"<?php echo 'rec' === $slot ? ' id="loi-hen"' : ''; ?> data-cvc-slot="pledge-<?php echo esc_attr( $slot ); ?>">
		<p class="cvc-pledge-h"><b>Chọn lịch thi của bạn</b> – có ngay kế hoạch ôn, đề đúng kỳ thi và không bỏ lỡ thông báo nào</p>
		<?php if ( ! empty( $rec['title'] ) && ! $picker ) : ?>
			<p class="cvc-pledge-stat">Kỳ thi: <?php if ( ! empty( $rec['slug'] ) && function_exists( 'cvc_recruitment_url' ) ) : ?><a href="<?php echo esc_url( cvc_recruitment_url( (string) $rec['slug'] ) . '#kinh-nghiem-thi' ); ?>"><?php echo esc_html( wp_trim_words( (string) $rec['title'], 22, '…' ) ); ?></a><?php else : ?><?php echo esc_html( (string) $rec['title'] ); ?><?php endif; ?></p>
		<?php endif; ?>
		<ul class="cvc-pledge-gain">
			<li><span><b>Kế hoạch ôn cá nhân cho kỳ thi</b><small>Lộ trình theo văn bản của kỳ thi, chia theo số ngày còn lại; theo dõi tiến độ sẵn sàng.</small></span></li>
			<li><span><b>Đề ôn miễn phí theo đúng kỳ thi</b><?php echo $own > 0 ? ' – ' . (int) $own . ' đề riêng của kỳ này' : ''; ?><small>Theo vị trí dự tuyển; khi hội đồng công bố danh mục tài liệu, đề được thay bằng đề bám sát danh mục và bạn được báo.</small></span></li>
			<li><span><b>Báo ngay khi hội đồng tuyển dụng có thông báo mới</b><small>Lịch thi, danh sách đủ điều kiện, kết quả, thay đổi của kỳ thi.</small></span></li>
			<li><span><b>Đếm ngược đến ngày thi</b><small>Gợi ý ôn còn 30 / 14 / 7 / 3 ngày và lời nhắc chuẩn bị tối trước ngày thi.</small></span></li>
		</ul>
		<?php if ( $cnt > 0 ) : ?>
			<p class="cvc-pledge-stat"><?php echo (int) $cnt; ?> thí sinh đã chọn lịch thi kỳ này<?php echo ! empty( $st['top_date'] ) ? ' · ngày thi được khai nhiều nhất: <b>' . esc_html( (string) $st['top_date'] ) . '</b> (' . (int) $st['top_date_people'] . ' người)' : ''; ?>.</p>
		<?php endif; ?>
		<?php if ( $mine && 'fulfilled' === ( $mine['status'] ?? '' ) && ! $picker ) : ?>
			<p class="cvc-pledge-ok">✓ Bạn đã chia sẻ kỳ thi này – trân trọng cảm ơn bạn!</p>
		<?php elseif ( ! $in ) : ?>
			<p><a class="cvc-honor-btn" href="<?php echo esc_url( $login ); ?>" data-cvc-go="pledge-login-<?php echo esc_attr( $slot ); ?>">Đăng nhập để nhận đề ôn &amp; cập nhật theo lịch thi</a></p>
		<?php else : ?>
			<div data-pledge-state <?php echo $active ? '' : 'hidden'; ?>>
				<p class="cvc-pledge-ok">✓ Đang theo dõi kỳ thi này<?php echo $active ? ( ! empty( $mine['date'] ) ? ' – ngày thi của bạn: ' . esc_html( (string) $mine['date'] ) : ' – chưa có ngày thi, sẽ báo khi hội đồng công bố lịch' ) : ''; ?>.</p>
				<p class="cvc-pledge-note"><?php if ( $goal && function_exists( 'cvc_conquest_url' ) ) : ?><a href="<?php echo esc_url( cvc_conquest_url( (int) $goal['goal_id'] ) ); ?>"><b>Mở kế hoạch ôn của bạn</b></a> · <?php endif; ?><button type="button" class="cvc-pledge-link" data-pledge-edit><?php echo $active && empty( $mine['date'] ) ? 'Thêm ngày thi' : 'Đổi ngày thi'; ?></button><?php if ( $active ) : ?> · <button type="button" class="cvc-pledge-link" data-pledge-cancel="<?php echo (int) $mine['id']; ?>" data-tin="<?php echo (int) $rid; ?>" data-n="<?php echo esc_attr( $n ); ?>">Dừng nhắc lịch thi</button><?php endif; ?></p>
			</div>
			<div data-pledge-done hidden>
				<p class="cvc-pledge-ok">✓ Đã lưu lịch thi của bạn.</p>
				<p class="cvc-pledge-note" data-pledge-plan hidden><a href="#"><b>Mở kế hoạch ôn của bạn →</b></a></p>
				<p class="cvc-pledge-note" data-pledge-exh hidden>Đề ôn dành cho kỳ thi của bạn – bắt đầu ngay:</p>
				<ul class="cvc-pledge-exams" data-pledge-exams hidden></ul>
			</div>
			<form data-pledge-form <?php echo $active ? 'hidden' : ''; ?>>
				<input type="hidden" name="action" value="cvc_xp_pledge">
				<input type="hidden" name="n" value="<?php echo esc_attr( $n ); ?>">
				<input type="hidden" name="source" value="<?php echo esc_attr( $slot ); ?>">
				<?php if ( $picker ) : ?>
					<label>Kỳ thi của bạn
						<select name="tin">
							<?php if ( ! $rid ) : ?><option value="">— Chọn kỳ thi —</option><?php endif; ?>
							<?php foreach ( $cands as $c ) : ?>
								<option value="<?php echo (int) $c['id']; ?>"><?php echo esc_html( wp_trim_words( (string) $c['title'], 18, '…' ) . ( ! empty( $c['why'] ) ? ' · ' . $c['why'] : '' ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<p class="cvc-pledge-note"><button type="button" class="cvc-pledge-link" data-pledge-find>Không thấy kỳ thi của bạn? Gõ tên để tìm</button></p>
					<div data-pledge-search hidden>
						<input type="search" data-pledge-q data-n="<?php echo esc_attr( wp_create_nonce( 'cvc_xp_rec_search' ) ); ?>" placeholder="Gõ tên đơn vị, sở, tỉnh… VD: giáo dục Cầu Giấy" aria-label="Tìm kỳ thi theo tên" style="width:100%">
						<ul class="cvc-pledge-res" data-pledge-res></ul>
					</div>
				<?php else : ?>
					<input type="hidden" name="tin" value="<?php echo (int) $rid; ?>">
				<?php endif; ?>
				<div class="cvc-pledge-row">
					<label>Ngày thi của bạn <input type="date" name="exam_date" required min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $pre ); ?>"></label>
					<label>Vòng thi <select name="round"><option value="">— Chưa rõ —</option><?php foreach ( array( 'v1' => 'Vòng 1 – Kiến thức chung', 'v2' => 'Vòng 2 – Chuyên ngành', 'phong_van' => 'Phỏng vấn', 'thuc_hanh' => 'Thực hành / giảng dạy' ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $active && $k === ( $mine['round_key'] ?? '' ) ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
				</div>
				<label class="cvc-pledge-chk"><input type="checkbox" name="unknown" value="1" data-pledge-unknown> Chưa biết ngày thi – báo tôi khi hội đồng công bố lịch</label>
				<button class="cvc-honor-btn" type="submit" data-cvc-go="pledge-<?php echo esc_attr( $slot ); ?>">Lưu lịch thi &amp; lập kế hoạch ôn</button>
			</form>
		<?php endif; ?>
		<p class="cvc-pledge-note" data-pledge-msg aria-live="polite"></p>
		<p class="cvc-pledge-note">Sau khi thi, mời bạn dành 3 phút ghi lại chủ đề đã ra để giúp người thi sau – tên bạn được ghi danh trên bảng tôn vinh của Công Viên Chức. Dừng nhắc bất cứ lúc nào.</p>
	</div>
	<?php
}

function cvc_xp_pledge_clear( int $rid ): void {
	if ( $rid ) {
		delete_transient( 'cvc_sf_' . md5( '/api/recruitments/' . $rid . '/pledges' . wp_json_encode( array() ) ) );
	}
}

add_action( 'wp_ajax_cvc_xp_pledge', 'cvc_ajax_xp_pledge' );
add_action( 'wp_ajax_nopriv_cvc_xp_pledge', 'cvc_ajax_xp_pledge' );
add_action( 'wp_ajax_cvc_xp_pledge_cancel', 'cvc_ajax_xp_pledge_cancel' );
add_action( 'wp_ajax_nopriv_cvc_xp_pledge_cancel', 'cvc_ajax_xp_pledge_cancel' );
add_action( 'wp_ajax_cvc_xp_pledge_token', 'cvc_ajax_xp_pledge_token' );
add_action( 'wp_ajax_cvc_xp_rec_search', 'cvc_ajax_xp_rec_search' );
add_action( 'wp_ajax_nopriv_cvc_xp_rec_search', 'cvc_ajax_xp_rec_search' );

/** Gõ tên tìm kỳ thi trong hộp "Chọn lịch thi của bạn". */
function cvc_ajax_xp_rec_search(): void {
	if ( ! check_ajax_referer( 'cvc_xp_rec_search', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ), 401 );
	}
	$q   = mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['q'] ?? '' ) ) ), 0, 100 );
	$res = ( new CVC_Api_Client( null, 8 ) )->get( '/api/me/exam-candidates', array( 'q' => $q ), $token );
	$out = array();
	foreach ( ! empty( $res['ok'] ) ? (array) ( $res['data']['data'] ?? array() ) : array() as $r ) {
		$out[] = array( 'id' => (int) $r['id'], 'title' => (string) $r['title'] );
	}
	wp_send_json_success( array( 'items' => $out ) );
}
add_action( 'wp_ajax_nopriv_cvc_xp_pledge_token', 'cvc_ajax_xp_pledge_token' );

function cvc_xp_ajax_result( array $res, string $fallback ): void {
	$msg = (string) ( $res['data']['message'] ?? ( $res['error'] ?? '' ) );
	if ( '' === $msg && ! empty( $res['data']['errors'] ) ) {
		$msg = (string) current( (array) current( (array) $res['data']['errors'] ) );
	}
	if ( ! empty( $res['ok'] ) ) {
		wp_send_json_success( array( 'message' => '' !== $msg ? $msg : 'Đã lưu.', 'data' => $res['data']['data'] ?? null ) );
	}
	wp_send_json_error( array( 'message' => '' !== $msg ? $msg : $fallback ), (int) ( $res['status'] ?? 0 ) ?: 500 );
}

function cvc_ajax_xp_pledge(): void {
	if ( ! check_ajax_referer( 'cvc_xp_pledge', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để hẹn chia sẻ.' ), 401 );
	}
	$rid     = absint( $_POST['tin'] ?? 0 );
	$date    = sanitize_text_field( wp_unslash( (string) ( $_POST['exam_date'] ?? '' ) ) );
	$unknown = ! empty( $_POST['unknown'] );
	if ( ! $rid ) {
		wp_send_json_error( array( 'message' => 'Hãy chọn kỳ thi của bạn.' ), 422 );
	}
	if ( ! $unknown && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		wp_send_json_error( array( 'message' => 'Hãy chọn ngày thi, hoặc đánh dấu “Chưa biết ngày thi”.' ), 422 );
	}
	$body = array_filter(
		array(
			'recruitment_id' => $rid ?: null,
			'exam_label'     => sanitize_text_field( wp_unslash( (string) ( $_POST['exam_label'] ?? '' ) ) ),
			'exam_date'      => $unknown ? null : $date,
			'round'          => sanitize_key( (string) ( $_POST['round'] ?? '' ) ),
			'source'         => sanitize_key( (string) ( $_POST['source'] ?? '' ) ),
		),
		static fn ( $v ) => null !== $v && '' !== $v
	);
	$res = ( new CVC_Api_Client( null, 20 ) )->post( '/api/exam-pledges', $body, $token );
	cvc_xp_pledge_clear( $rid );
	cvc_xp_ajax_result( $res, 'Chưa lưu được lời hẹn, thử lại sau.' );
}

function cvc_ajax_xp_pledge_cancel(): void {
	if ( ! check_ajax_referer( 'cvc_xp_pledge', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ), 401 );
	}
	$res = ( new CVC_Api_Client( null, 20 ) )->post( '/api/exam-pledges/' . absint( $_POST['id'] ?? 0 ) . '/cancel', array(), $token );
	cvc_xp_pledge_clear( absint( $_POST['tin'] ?? 0 ) );
	cvc_xp_ajax_result( $res, 'Chưa hủy được, thử lại sau.' );
}

/** Hủy từ liên kết trong email: cần bấm nút trên trang (trình quét email không tự hủy). */
function cvc_ajax_xp_pledge_token(): void {
	if ( ! check_ajax_referer( 'cvc_xp_pledge_token', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$tok = preg_replace( '/[^0-9a-f.]/', '', (string) wp_unslash( $_POST['token'] ?? '' ) );
	$res = ( new CVC_Api_Client( null, 20 ) )->post( '/api/exam-pledges/cancel-token', array( 'token' => $tok ) );
	cvc_xp_ajax_result( $res, 'Liên kết không hợp lệ.' );
}
