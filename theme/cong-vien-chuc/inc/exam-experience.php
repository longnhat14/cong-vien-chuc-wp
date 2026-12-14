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
	.cvc-honor,.cvc-hstrip,.cvc-xp{--hn-ivory:#fbf6e8;--hn-paper:#fffdf7;--hn-gold:#c9a03f;--hn-gold-dk:#8a6a1f;--hn-leaf:#7d8c3a;--hn-red:#9b2226;--hn-ink:#33260f;--hn-mute:#6f5f42;--hn-line:#e3cf98}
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
	.cvc-honor-stats{margin:0 0 12px;font-size:13.5px;color:var(--hn-mute)}.cvc-honor-stats b{color:var(--hn-ink)}
	.cvc-honor-empty{margin:4px auto 14px;max-width:60ch;font-size:15px;line-height:1.6;color:var(--hn-ink);font-family:"Noto Serif","Times New Roman",Georgia,serif;font-style:italic}
	.cvc-honor-cta{display:flex;flex-wrap:wrap;gap:8px 14px;justify-content:center;align-items:center}
	.cvc-honor-btn{display:inline-block;padding:10px 18px;border-radius:999px;background:linear-gradient(180deg,#a8282d,var(--hn-red));color:#fff!important;font-weight:800;text-decoration:none;box-shadow:0 2px 0 rgba(0,0,0,.12)}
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
	if ( ! empty( $p['what'] ) ) {
		$meta[] = wp_trim_words( (string) $p['what'], 12, '…' );
	}
	$pio = ! empty( $p['pioneer'] ) ? '<span class="cvc-honor-pio" title="Người mở đường – người đầu tiên chia sẻ kỳ thi">Người mở đường' . ( (int) $p['pioneer'] > 1 ? ' ×' . (int) $p['pioneer'] : '' ) . '</span>' : '';

	return '<li>' . $av . '<span><span class="cvc-honor-nm' . ( $new ? ' is-new' : '' ) . '">' . esc_html( $name ) . '</span>' . $pio . '<span class="cvc-honor-mt">' . esc_html( implode( ' · ', $meta ) ) . '</span></span></li>';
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
		echo '<ol class="cvc-honor-list">';
		foreach ( $list as $i => $p ) {
			echo cvc_honor_person( (array) $p, $slot, 0 === $i ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong hàm.
		}
		echo '</ol>';
		echo '<p class="cvc-honor-stats"><b>' . esc_html( number_format_i18n( $total ) ) . '</b> người đã đóng góp · <b>' . esc_html( number_format_i18n( (int) ( $d['total_contributions'] ?? 0 ) ) ) . '</b> chia sẻ được ghi danh' . ( $wait ? ' · còn <b>' . esc_html( number_format_i18n( $wait ) ) . '</b> kỳ thi chờ người mở đường' : '' ) . '</p>';
	} else {
		echo '<p class="cvc-honor-empty">Bảng vàng đang chờ những người mở đường đầu tiên.' . ( $wait ? ' ' . esc_html( number_format_i18n( $wait ) ) . ' kỳ thi viên chức đang chờ người chia sẻ – người đầu tiên của mỗi kỳ được ghi danh “Người mở đường”.' : '' ) . '</p>';
	}
	echo '<div class="cvc-honor-cta"><a class="cvc-honor-btn" href="' . esc_url( $cta ) . '" data-cvc-go="' . esc_attr( $go ) . '-cta">Bạn đã thi? Ghi tên mình vào bảng tôn vinh</a>';
	if ( ! $lg ) {
		echo '<a class="cvc-honor-link" href="' . esc_url( home_url( '/vinh-danh/#nguoi-dong-gop' ) ) . '" data-cvc-go="' . esc_attr( $go ) . '">Xem bảng tôn vinh →</a>';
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
							<p><?php if ( ! empty( $q['verified'] ) ) : ?><span class="cvc-xp-lbl ok">Đáp án đã xác minh</span> <?php echo esc_html( (string) $q['answer'] ); ?><?php echo ! empty( $q['basis'] ) ? ' <small>Căn cứ: ' . esc_html( (string) $q['basis'] ) . '</small>' : ''; ?><?php else : ?><span class="cvc-xp-lbl">Chưa xác minh đáp án</span> Thí sinh nhớ: <?php echo esc_html( (string) $q['answer'] ); ?><?php endif; ?></p>
						<?php endif; ?>
						<small>Chia sẻ bởi <?php echo esc_html( (string) $q['by'] ); ?><?php echo ! empty( $q['confidence'] ) ? ' · ' . esc_html( (string) $q['confidence'] ) : ''; ?><?php echo ! empty( $q['round'] ) ? ' · ' . esc_html( (string) $q['round'] ) : ''; ?></small>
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
	$me    = array( 'experiences' => array(), 'pledges' => array() );
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		return $me;
	}
	$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/me/exam-experiences', array(), $token );
	if ( ! empty( $res['ok'] ) ) {
		$me['experiences'] = (array) ( $res['data']['data'] ?? array() );
		$me['pledges']     = (array) ( $res['data']['pledges'] ?? array() );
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
	.cvc-pledge{margin:14px 0 4px;border:1px solid #e6d3a3;background:linear-gradient(180deg,#fffdf6,#fbf4e2);border-radius:14px;padding:12px 14px;display:grid;gap:8px}
	.cvc-pledge p{margin:0;line-height:1.55}.cvc-pledge-h{font-size:15.5px;color:#2b2115}
	.cvc-pledge-stat{font-size:13.5px;color:#6b5a3a}.cvc-pledge-ok{color:#1d5c3a;font-weight:700}
	.cvc-pledge form{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end}
	.cvc-pledge label{display:grid;gap:3px;font-size:13px;color:#4a3f2c}
	.cvc-pledge input[type=date],.cvc-pledge select{border:1px solid #d9c391;border-radius:9px;padding:8px 9px;font-size:15px;background:#fff;max-width:100%}
	.cvc-pledge .cvc-honor-btn{border:0;cursor:pointer;padding:10px 16px;font-size:15px}
	.cvc-pledge-link{background:none;border:0;padding:0;color:#7a2a24;text-decoration:underline;cursor:pointer;font-size:13.5px}
	.cvc-pledge-note{font-size:12.5px;color:#7a6a4a}
	</style>
	<script>
	(function(){var U=<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	function post(fd,msg,cb){msg.textContent='Đang lưu...';fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){msg.textContent=(j&&j.data&&j.data.message)||(j&&j.success?'Đã lưu.':'Chưa lưu được, thử lại sau.');if(j&&j.success&&cb)cb(j);}).catch(function(){msg.textContent='Lỗi mạng, thử lại sau.';});}
	document.addEventListener('submit',function(e){var f=e.target.closest('[data-pledge-form]');if(!f)return;e.preventDefault();var box=f.closest('.cvc-pledge'),m=box.querySelector('[data-pledge-msg]');post(new FormData(f),m,function(){f.hidden=true;var st=box.querySelector('[data-pledge-state]');if(st)st.hidden=true;var ok=box.querySelector('[data-pledge-done]');if(ok)ok.hidden=false;});});
	document.addEventListener('click',function(e){var b=e.target.closest('[data-pledge-cancel]');if(b){var box=b.closest('.cvc-pledge'),fd=new FormData();fd.append('action','cvc_xp_pledge_cancel');fd.append('n',b.getAttribute('data-n'));fd.append('id',b.getAttribute('data-pledge-cancel'));fd.append('tin',b.getAttribute('data-tin')||'');post(fd,box.querySelector('[data-pledge-msg]'),function(){var s=box.querySelector('[data-pledge-state]');if(s)s.hidden=true;var f=box.querySelector('[data-pledge-form]');if(f)f.hidden=false;});return;}
	var c=e.target.closest('[data-pledge-edit]');if(c){var f=c.closest('.cvc-pledge').querySelector('[data-pledge-form]');if(f){f.hidden=!f.hidden;}}});})();
	</script>
	<?php
}

/**
 * Hộp "Sắp thi? Hẹn chia sẻ sau khi thi" (trang tin, /kinh-nghiem-thi/).
 */
function cvc_xp_pledge_box( int $rid, string $slot = 'rec', array $rec = array() ): void {
	if ( ! $rid ) {
		return;
	}
	cvc_xp_pledge_assets();
	$st    = cvc_xp_api( '/api/recruitments/' . $rid . '/pledges', array(), 10 * MINUTE_IN_SECONDS );
	$in    = function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in();
	$mine  = $in ? cvc_xp_my_pledge( $rid ) : null;
	$cnt   = (int) ( $st['count'] ?? 0 );
	$n     = wp_create_nonce( 'cvc_xp_pledge' );
	$min   = wp_date( 'Y-m-d' );
	$back  = 'rec' === $slot ? home_url( strtok( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), '?' ) ) . '#loi-hen' : cvc_xp_url( $rid ) . '#loi-hen'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$login = function_exists( 'cvc_login_url' ) ? cvc_login_url( $back ) : wp_login_url( $back );
	$active = $mine && 'active' === ( $mine['status'] ?? '' );
	?>
	<div class="cvc-pledge"<?php echo 'rec' === $slot ? ' id="loi-hen"' : ''; ?> data-cvc-slot="pledge-<?php echo esc_attr( $slot ); ?>">
		<p class="cvc-pledge-h"><b>Sắp thi kỳ này?</b> Hẹn chia sẻ sau khi thi – 3 phút ghi lại chủ đề giúp những người thi sau, và tên bạn được ghi danh trên bảng tôn vinh.</p>
		<?php if ( ! empty( $rec['title'] ) ) : ?>
			<p class="cvc-pledge-stat">Kỳ thi: <?php if ( ! empty( $rec['slug'] ) && function_exists( 'cvc_recruitment_url' ) ) : ?><a href="<?php echo esc_url( cvc_recruitment_url( (string) $rec['slug'] ) . '#kinh-nghiem-thi' ); ?>"><?php echo esc_html( wp_trim_words( (string) $rec['title'], 22, '…' ) ); ?></a><?php else : ?><?php echo esc_html( (string) $rec['title'] ); ?><?php endif; ?></p>
		<?php endif; ?>
		<?php if ( $cnt > 0 ) : ?>
			<p class="cvc-pledge-stat"><?php echo (int) $cnt; ?> người đã hẹn chia sẻ kỳ này<?php echo ! empty( $st['top_date'] ) ? ' · ngày thi được khai nhiều nhất: <b>' . esc_html( (string) $st['top_date'] ) . '</b> (' . (int) $st['top_date_people'] . ' người)' : ''; ?>.</p>
		<?php endif; ?>
		<?php if ( $mine && 'fulfilled' === ( $mine['status'] ?? '' ) ) : ?>
			<p class="cvc-pledge-ok">✓ Bạn đã gửi phiếu chia sẻ kỳ thi này – trân trọng cảm ơn bạn!</p>
		<?php elseif ( ! $in ) : ?>
			<p><a class="cvc-honor-btn" href="<?php echo esc_url( $login ); ?>" data-cvc-go="pledge-login-<?php echo esc_attr( $slot ); ?>">Đăng nhập để hẹn chia sẻ</a></p>
		<?php else : ?>
			<div data-pledge-state <?php echo $active ? '' : 'hidden'; ?>>
				<p class="cvc-pledge-ok">✓ Bạn đã hẹn chia sẻ<?php echo $active ? ' – ngày thi ' . esc_html( (string) $mine['date'] ) : ''; ?>.</p>
				<p class="cvc-pledge-note">Tối hôm trước chúng tôi chúc bạn thi tốt; tối ngày thi nhắc bạn ghi nhanh 3 chủ đề. <button type="button" class="cvc-pledge-link" data-pledge-edit>Đổi ngày thi</button><?php if ( $active ) : ?> · <button type="button" class="cvc-pledge-link" data-pledge-cancel="<?php echo (int) $mine['id']; ?>" data-tin="<?php echo (int) $rid; ?>" data-n="<?php echo esc_attr( $n ); ?>">Hủy lời hẹn</button><?php endif; ?></p>
			</div>
			<div data-pledge-done hidden><p class="cvc-pledge-ok">✓ Đã ghi lời hẹn. Chúc bạn ôn tốt!</p></div>
			<form data-pledge-form <?php echo $active ? 'hidden' : ''; ?>>
				<input type="hidden" name="action" value="cvc_xp_pledge">
				<input type="hidden" name="n" value="<?php echo esc_attr( $n ); ?>">
				<input type="hidden" name="tin" value="<?php echo (int) $rid; ?>">
				<input type="hidden" name="source" value="<?php echo esc_attr( $slot ); ?>">
				<label>Ngày thi của bạn <input type="date" name="exam_date" required min="<?php echo esc_attr( $min ); ?>" value="<?php echo esc_attr( $active ? (string) $mine['exam_date'] : '' ); ?>"></label>
				<label>Vòng / phần thi <select name="round"><option value="">— Chưa rõ —</option><?php foreach ( array( 'v1' => 'Vòng 1 – Kiến thức chung', 'v2' => 'Vòng 2 – Chuyên ngành', 'phong_van' => 'Phỏng vấn', 'thuc_hanh' => 'Thực hành / giảng dạy' ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $active && $k === ( $mine['round_key'] ?? '' ) ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
				<button class="cvc-honor-btn" type="submit" data-cvc-go="pledge-<?php echo esc_attr( $slot ); ?>"><?php echo $active ? 'Lưu ngày thi' : 'Hẹn chia sẻ sau khi thi'; ?></button>
			</form>
			<p class="cvc-pledge-note">Nhắc qua thông báo và email: tối trước ngày thi, tối ngày thi, sau 1 và 3 ngày – dừng ngay khi bạn gửi phiếu hoặc hủy lời hẹn.</p>
		<?php endif; ?>
		<p class="cvc-pledge-note" data-pledge-msg aria-live="polite"></p>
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
add_action( 'wp_ajax_nopriv_cvc_xp_pledge_token', 'cvc_ajax_xp_pledge_token' );

function cvc_xp_ajax_result( array $res, string $fallback ): void {
	$msg = (string) ( $res['data']['message'] ?? ( $res['error'] ?? '' ) );
	if ( '' === $msg && ! empty( $res['data']['errors'] ) ) {
		$msg = (string) current( (array) current( (array) $res['data']['errors'] ) );
	}
	if ( ! empty( $res['ok'] ) ) {
		wp_send_json_success( array( 'message' => '' !== $msg ? $msg : 'Đã lưu.' ) );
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
	$rid  = absint( $_POST['tin'] ?? 0 );
	$date = sanitize_text_field( wp_unslash( (string) ( $_POST['exam_date'] ?? '' ) ) );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		wp_send_json_error( array( 'message' => 'Hãy chọn ngày thi của bạn.' ), 422 );
	}
	$body = array_filter(
		array(
			'recruitment_id' => $rid ?: null,
			'exam_label'     => sanitize_text_field( wp_unslash( (string) ( $_POST['exam_label'] ?? '' ) ) ),
			'exam_date'      => $date,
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
