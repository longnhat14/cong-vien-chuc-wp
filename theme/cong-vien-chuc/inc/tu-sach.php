<?php
/**
 * Tủ sách kỳ thi (25/12/2026): sách ôn thi riêng của từng tin tuyển dụng.
 * - Trang tin: khối "Tủ sách kỳ thi" (tự hiện khi tin có sách đã xuất bản - không cần bật tay).
 * - Trang tài liệu: sách của Tủ sách mở bằng Vé kỳ thi của tin hoặc gói ôn thi (hộp QR tại chỗ), không bán lẻ.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Nhãn phạm vi vị trí / cấp học. */
function cvc_ts_scope_label( string $scope ): string {
	$map = array(
		'mam-non'            => 'Giáo viên mầm non',
		'tieu-hoc'           => 'Mọi vị trí tiểu học',
		'tieu-hoc-co-ban'    => 'Tiểu học (dạy các môn cơ bản)',
		'tieu-hoc-tieng-anh' => 'Tiếng Anh tiểu học',
		'thcs'               => 'Mọi vị trí THCS',
		'thcs-toan'          => 'Toán THCS',
		'thcs-ngu-van'       => 'Ngữ văn THCS',
	);
	return $map[ $scope ] ?? ucfirst( str_replace( '-', ' ', $scope ) );
}

/** Sách của tin (API, có quyền đọc theo người đang xem). Khách: lưu đệm 10 phút. */
function cvc_ts_books( int $rid ): array {
	if ( $rid <= 0 ) {
		return array();
	}
	$token = cvc_auth_token();
	$key   = 'cvc_ts_books_' . $rid;
	if ( null === $token ) {
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}
	}
	$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/documents/recruitment/' . $rid, array(), $token );
	$out = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	if ( null === $token && $res['ok'] ) {
		set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
	}
	return $out;
}

/** Khối "Tủ sách kỳ thi" trên trang tin. */
function cvc_ts_render_block( int $rid, string $back = '' ): void {
	$d     = cvc_ts_books( $rid );
	$books = (array) ( $d['books'] ?? array() );
	if ( ! $books ) {
		return;
	}
	$owned_any = (bool) array_filter( $books, static fn ( $b ) => ! empty( $b['owned'] ) );
	$paywall   = ! empty( $d['paywall'] );
	?>
	<section class="rd-card ts-shelf" id="tu-sach" aria-labelledby="rd-ts-h">
		<div class="rd-card-head"><h2 id="rd-ts-h"><span class="rd-ico" aria-hidden="true">▥</span>Tủ sách kỳ thi của tin này <small class="rd-muted">· <?php echo (int) count( $books ); ?> cuốn</small></h2></div>
		<div class="rd-card-body">
			<p class="rd-muted ts-lead">Sổ tay ôn thi viết riêng cho kỳ tuyển này, theo đúng đề cương và từng cấp học, môn dạy.<?php echo $paywall ? ( $owned_any ? ' Bạn đã có quyền đọc trọn và tải PDF có tên bạn.' : ' Đọc thử miễn phí phần đầu; đọc trọn và tải PDF kèm <b>Vé kỳ thi</b> của tin hoặc <b>gói ôn thi</b>.' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<div class="ts-grid">
				<?php foreach ( $books as $b ) : ?>
					<a class="ts-book" href="<?php echo esc_url( cvc_document_url( (string) $b['slug'] ) ); ?>" data-cvc-go="rd-ts-book">
						<?php if ( ! empty( $b['thumb'] ) ) : ?><img src="<?php echo esc_url( (string) $b['thumb'] ); ?>" alt="" loading="lazy" width="120" height="170"><?php else : ?><span class="ts-cover" aria-hidden="true">SỔ TAY<br>ÔN THI</span><?php endif; ?>
						<span class="ts-body">
							<span class="ts-scope"><?php echo esc_html( cvc_ts_scope_label( (string) ( $b['scope'] ?? '' ) ) ); ?></span>
							<b class="ts-title"><?php echo esc_html( (string) $b['title'] ); ?></b>
							<span class="ts-meta"><?php echo (int) ( $b['page_count'] ?? 0 ); ?> trang · <?php echo ! empty( $b['owned'] ) ? 'Đọc trọn' : 'Đọc thử miễn phí'; ?></span>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
			<?php if ( $paywall && ! $owned_any ) : ?>
				<p class="ts-cta">
					<?php if ( cvc_is_logged_in() ) : ?>
						<button type="button" class="rd-btn is-gold" data-qp-open data-cvc-go="rd-ts-buy">Mua Vé kỳ thi – đọc trọn tủ sách</button>
					<?php else : ?>
						<a class="rd-btn is-gold" href="<?php echo esc_url( cvc_login_url( ( '' !== $back ? $back : home_url( '/' ) ) . '#tu-sach' ) ); ?>">Đăng nhập để mua Vé kỳ thi</a>
					<?php endif; ?>
					<small class="rd-muted">Vé kỳ thi của tin gồm cả đề riêng, đề bám danh mục, phòng thi viết và Tủ sách.</small>
				</p>
			<?php endif; ?>
		</div>
		<style>
		.ts-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:12px;margin-top:10px}
		.ts-book{display:grid;grid-template-columns:76px minmax(0,1fr);gap:12px;align-items:center;padding:10px;border:1px solid var(--line,#e3e7e9);border-radius:12px;background:#fff;color:inherit;text-decoration:none;transition:box-shadow .15s,transform .15s}
		.ts-book:hover{box-shadow:0 8px 22px #0a1d3314;transform:translateY(-1px)}
		.ts-book img,.ts-cover{width:76px;height:108px;border-radius:6px;object-fit:cover;box-shadow:0 4px 12px #0a1d3326}
		.ts-cover{display:flex;align-items:center;justify-content:center;text-align:center;background:#0b2238;color:#e2c27c;font:800 11px/1.3 "Times New Roman",serif}
		.ts-body{display:flex;flex-direction:column;gap:3px;min-width:0}
		.ts-scope{font-size:12px;font-weight:700;color:#8a6a1f;text-transform:uppercase;letter-spacing:.03em}
		.ts-title{font-size:15.5px;line-height:1.35;color:#0b2238}
		.ts-meta{font-size:13px;color:#55657a}
		.ts-cta{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:12px}
		</style>
	</section>
	<?php
}

/**
 * Trang tài liệu: hộp mua cho sách Tủ sách kỳ thi (thay nút mua lẻ). Trả true nếu đã in (template bỏ hộp mua mặc định).
 */
function cvc_ts_doc_buybox( array $doc, bool $logged_in ): bool {
	$ts = (array) ( $doc['ts'] ?? array() );
	if ( ! $ts || ! empty( $doc['can_download'] ) ) {
		return false;
	}
	$rid = (int) ( $ts['recruitment_id'] ?? 0 );
	?>
	<div class="ts-buy">
		<p class="text-sm text-ink-2"><b>Sách thuộc Tủ sách kỳ thi</b> (<?php echo esc_html( cvc_ts_scope_label( (string) ( $ts['scope'] ?? '' ) ) ); ?>). Đọc trọn và tải PDF có tên bạn kèm <b>Vé kỳ thi</b> của tin hoặc <b>gói ôn thi</b> – không bán lẻ từng cuốn.</p>
		<?php if ( $logged_in ) : ?>
			<button type="button" data-qp-open class="inline-flex items-center gap-2 px-6 py-3 text-white font-black text-sm rounded-xl bg-acc hover:bg-acc-deep mt-2"><i class="fa-solid fa-lock-open"></i> Mua Vé kỳ thi – đọc trọn</button>
		<?php else : ?>
			<a href="<?php echo esc_url( cvc_login_url( cvc_document_url( (string) ( $doc['slug'] ?? '' ) ) ) ); ?>" class="inline-flex items-center gap-2 px-6 py-3 text-white font-black text-sm rounded-xl bg-acc hover:bg-acc-deep mt-2"><i class="fa-solid fa-right-to-bracket"></i> Đăng nhập để mua Vé kỳ thi</a>
		<?php endif; ?>
		<?php if ( ! empty( $doc['recruitment']['slug'] ) ) : ?>
			<a class="text-sm font-bold text-acc ml-3" href="<?php echo esc_url( cvc_recruitment_url( (string) $doc['recruitment']['slug'] ) . '#tu-sach' ); ?>">Xem cả tủ sách của tin →</a>
		<?php endif; ?>
	</div>
	<?php
	if ( $logged_in && $rid > 0 && function_exists( 'cvc_qp_render' ) ) {
		add_action(
			'wp_footer',
			static function () use ( $rid, $doc ): void {
				cvc_qp_render(
					array(
						'rid'     => $rid,
						'feature' => 'book_read',
						'back'    => cvc_document_url( (string) ( $doc['slug'] ?? '' ) ),
						'title'   => 'Đọc trọn Tủ sách kỳ thi',
						'sub'     => 'Chọn Vé kỳ thi của tin hoặc gói ôn thi, quét mã QR – tiền về là đọc trọn và tải PDF ngay.',
					)
				);
			},
			4
		);
	}
	return true;
}

/**
 * 25/12/2026 – Phần đi kèm mỗi cuốn Tủ sách (tính lúc xem, theo tin): tóm tắt kỳ thi, lịch ôn theo tuần (in được),
 * điểm yếu của riêng người đọc. Người chưa mua thấy tóm tắt + tuần đầu của lịch ôn.
 */
function cvc_ts_companion( string $slug ): array {
	$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/documents/' . rawurlencode( $slug ) . '/companion', array(), cvc_auth_token() );
	return $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
}

function cvc_ts_companion_render( array $doc, bool $logged_in ): void {
	if ( empty( $doc['ts'] ) || empty( $doc['slug'] ) ) {
		return;
	}
	$c = cvc_ts_companion( (string) $doc['slug'] );
	if ( ! $c ) {
		return;
	}
	$sum   = (array) ( $c['summary'] ?? array() );
	$plan  = (array) ( $c['plan'] ?? array() );
	$weak  = (array) ( $c['weak'] ?? array() );
	$owned = ! empty( $doc['ts']['owned'] );
	$read_url = static fn ( string $anchor ): string => '#' . $anchor;
	?>
	<section class="dz-panel ts-kem" id="ts-kem" aria-label="Đi kèm sách: tóm tắt kỳ thi, lịch ôn, điểm yếu">
		<div class="ts-kem-grid">
			<div class="ts-kem-box" id="ts-tomtat">
				<h2 class="ts-kem-h">Tóm tắt kỳ thi</h2>
				<?php if ( ! empty( $sum['slug'] ) ) : ?><p class="ts-kem-sub"><a href="<?php echo esc_url( cvc_recruitment_url( (string) $sum['slug'] ) ); ?>"><?php echo esc_html( (string) ( $sum['title'] ?? '' ) ); ?></a></p><?php endif; ?>
				<dl class="ts-kem-dl">
					<?php foreach ( (array) ( $sum['rows'] ?? array() ) as $row ) : ?>
						<dt><?php echo esc_html( (string) $row['k'] ); ?></dt><dd><?php echo esc_html( (string) $row['v'] ); ?></dd>
					<?php endforeach; ?>
				</dl>
				<p class="ts-kem-note">Lấy từ thông báo và đề cương của tin, tự cập nhật khi có lịch thi mới.</p>
			</div>

			<div class="ts-kem-box" id="ts-yeu">
				<h2 class="ts-kem-h">Điểm yếu của bạn</h2>
				<?php if ( ! empty( $weak['login'] ) ) : ?>
					<p>Đăng nhập để xem chủ đề và điều luật bạn hay sai, tính từ chính các bài thi thử của bạn.</p>
					<a class="ts-kem-btn" href="<?php echo esc_url( cvc_login_url( cvc_document_url( (string) $doc['slug'] ) . '#ts-yeu' ) ); ?>">Đăng nhập</a>
				<?php elseif ( empty( $weak['enough'] ) ) : ?>
					<p>Bạn mới làm <?php echo (int) ( $weak['answered'] ?? 0 ); ?> câu trắc nghiệm – cần ít nhất 10 câu để thấy điểm yếu. Làm một đề thi thử, phần này tự cập nhật.</p>
				<?php else : ?>
					<p class="ts-kem-sub">Từ <?php echo (int) $weak['answered']; ?> câu bạn đã làm<?php echo 'tin' === ( $weak['scope'] ?? '' ) ? ' ở các đề của tin này' : ' trong 4 tháng gần đây'; ?> · đúng <?php echo (int) $weak['acc']; ?>%</p>
					<?php if ( ! empty( $weak['topics'] ) ) : ?>
						<ul class="ts-kem-bars">
							<?php foreach ( (array) $weak['topics'] as $t ) : $acc = max( 0, min( 100, (int) $t['acc'] ) ); ?>
								<li>
									<span class="ts-kem-bar-l"><?php if ( ! empty( $t['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_topic_url( (string) $t['slug'] ) ); ?>"><?php echo esc_html( (string) $t['name'] ); ?></a><?php else : ?><?php echo esc_html( (string) $t['name'] ); ?><?php endif; ?></span>
									<span class="ts-kem-bar" aria-hidden="true"><i class="<?php echo $acc < 60 ? 'is-low' : ( $acc < 80 ? 'is-mid' : 'is-ok' ); ?>" style="width:<?php echo (int) $acc; ?>%"></i></span>
									<b><?php echo (int) $acc; ?>%</b><small><?php echo (int) $t['n']; ?> câu</small>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if ( ! empty( $weak['articles'] ) ) : ?>
						<p class="ts-kem-sub"><b>Điều luật bạn hay sai</b></p>
						<ul class="ts-kem-arts">
							<?php foreach ( (array) $weak['articles'] as $a ) : ?>
								<li><a href="<?php echo esc_url( home_url( (string) $a['url'] ) ); ?>"><?php echo esc_html( (string) $a['label'] ); ?></a> <span><?php echo esc_html( (string) $a['title'] ); ?></span> <small>sai <?php echo (int) $a['misses']; ?> lần</small></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="ts-kem-box ts-plan" id="ts-plan">
			<div class="ts-plan-head">
				<h2 class="ts-kem-h">Lịch ôn <?php echo (int) ( $plan['weeks_total'] ?? 0 ); ?> tuần<?php echo ! empty( $plan['exam_date'] ) ? ' tới ngày thi ' . esc_html( (string) $plan['exam_date'] ) : ''; ?></h2>
				<?php if ( $owned ) : ?><button type="button" class="ts-kem-btn" data-ts-print>In lịch ôn</button><?php endif; ?>
			</div>
			<p class="ts-kem-sub"><?php echo esc_html( (string) ( $doc['title'] ?? '' ) ); ?><?php echo ! empty( $plan['sample'] ) ? ' · Chưa có ngày thi: đây là lịch mẫu 6 tuần, tự chia lại khi tin công bố lịch thi.' : ''; ?></p>
			<ol class="ts-weeks">
				<?php foreach ( (array) ( $plan['weeks'] ?? array() ) as $w ) : ?>
					<li class="ts-week">
						<div class="ts-week-h"><b>Tuần <?php echo (int) $w['n']; ?></b> <span><?php echo esc_html( (string) $w['from'] . ' – ' . (string) $w['to'] ); ?></span></div>
						<p class="ts-week-f"><?php echo esc_html( (string) $w['focus'] ); ?></p>
						<?php if ( ! empty( $w['read'] ) ) : ?>
							<ul>
								<?php foreach ( (array) $w['read'] as $ch ) : ?>
									<li><span class="ts-box" aria-hidden="true"></span> Đọc: <a href="<?php echo esc_url( $read_url( (string) $ch['anchor'] ) ); ?>"><?php echo (int) $ch['idx']; ?>. <?php echo esc_html( (string) $ch['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<?php if ( ! empty( $w['practice'] ) ) : ?>
							<ul>
								<?php foreach ( (array) $w['practice'] as $p ) : $purl = 'essay' === ( $p['type'] ?? '' ) ? cvc_essay_set_url( (string) $p['slug'] ) : cvc_exam_url( (string) $p['slug'] ); ?>
									<li><span class="ts-box" aria-hidden="true"></span> Luyện: <a href="<?php echo esc_url( $purl ); ?>"><?php echo esc_html( (string) $p['title'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( ! empty( $plan['locked'] ) ) : ?>
				<div class="ts-plan-lock">
					<p><b>Xem trọn lịch <?php echo (int) ( $plan['weeks_total'] ?? 0 ); ?> tuần và in ra giấy</b> kèm Vé kỳ thi của tin hoặc gói ôn thi.</p>
					<?php if ( $logged_in ) : ?><button type="button" class="ts-kem-btn is-gold" data-qp-open>Mua Vé kỳ thi</button><?php else : ?><a class="ts-kem-btn is-gold" href="<?php echo esc_url( cvc_login_url( cvc_document_url( (string) $doc['slug'] ) . '#ts-plan' ) ); ?>">Đăng nhập để mua Vé</a><?php endif; ?>
				</div>
			<?php endif; ?>
			<p class="ts-kem-note ts-print-only">congvienchuc.com · In ngày <?php echo esc_html( wp_date( 'd/m/Y' ) ); ?> · Đánh dấu ô vuông khi xong từng việc.</p>
		</div>
		<style>
		.ts-kem{display:flex;flex-direction:column;gap:14px}
		.ts-kem-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:14px}
		.ts-kem-box{border:1px solid var(--line,#e3e7e9);border-radius:12px;padding:14px 16px;background:#fff}
		.ts-kem-h{font-weight:800;font-size:17px;line-height:1.3;color:#0b2238;margin:0 0 6px}
		.ts-kem-sub{font-size:13.5px;color:#55657a;margin:0 0 8px}
		.ts-kem-sub a{color:#0b5c8a;font-weight:700}
		.ts-kem-dl{display:grid;grid-template-columns:minmax(110px,max-content) 1fr;gap:6px 12px;margin:0;font-size:14px}
		.ts-kem-dl dt{color:#55657a}.ts-kem-dl dd{margin:0;color:#0b2238;font-weight:600}
		.ts-kem-note{font-size:12.5px;color:#7a8796;margin:8px 0 0}
		.ts-kem-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:10px;border:1px solid #0b5c8a;color:#0b5c8a;background:#fff;font-weight:800;font-size:13.5px;cursor:pointer;text-decoration:none}
		.ts-kem-btn.is-gold{background:#b8862b;border-color:#b8862b;color:#fff}
		.ts-kem-btn:focus-visible{outline:2px solid #0b5c8a;outline-offset:2px}
		.ts-kem-bars{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:7px}
		.ts-kem-bars li{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(60px,1fr) 42px 52px;gap:8px;align-items:center;font-size:13.5px}
		.ts-kem-bar-l{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
		.ts-kem-bar{height:8px;border-radius:99px;background:#eef1f4;overflow:hidden}.ts-kem-bar i{display:block;height:100%}
		.ts-kem-bar .is-low{background:#c2410c}.ts-kem-bar .is-mid{background:#b8862b}.ts-kem-bar .is-ok{background:#15803d}
		.ts-kem-bars small,.ts-kem-arts small{color:#7a8796}
		.ts-kem-arts{margin:0;padding-left:18px;font-size:13.5px;display:flex;flex-direction:column;gap:4px}.ts-kem-arts span{color:#55657a}
		.ts-plan-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px}
		.ts-weeks{list-style:none;margin:6px 0 0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr));gap:10px}
		.ts-week{border:1px solid #e8ecef;border-radius:10px;padding:10px 12px;break-inside:avoid}
		.ts-week-h{display:flex;justify-content:space-between;font-size:14px;color:#0b2238}.ts-week-h span{color:#7a8796;font-variant-numeric:tabular-nums}
		.ts-week-f{font-size:13px;color:#8a6a1f;font-weight:700;margin:3px 0 6px}
		.ts-week ul{list-style:none;margin:0 0 4px;padding:0;font-size:13.5px;display:flex;flex-direction:column;gap:4px}
		.ts-week a{color:#0b2238}
		.ts-box{display:inline-block;width:11px;height:11px;border:1.5px solid #9aa6b2;border-radius:2px;vertical-align:-1px;margin-right:2px}
		.ts-plan-lock{margin-top:10px;padding:12px;border-radius:10px;background:#fbf6ea;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
		.ts-plan-lock p{margin:0;font-size:14px}
		.ts-print-only{display:none}
		.ts-kem-box p{font-size:14px;line-height:1.55}
		@media (max-width:520px){.ts-kem-dl{grid-template-columns:1fr;gap:2px}.ts-kem-dl dd{margin-bottom:6px}.ts-kem-bars li{grid-template-columns:minmax(0,1fr) 60px 40px}.ts-kem-bars small{display:none}}
		@media print{
			body.ts-printing *{visibility:hidden}
			body.ts-printing #ts-plan,body.ts-printing #ts-plan *{visibility:visible}
			body.ts-printing #ts-plan{position:absolute;left:0;top:0;width:100%;border:0;padding:0}
			body.ts-printing [data-ts-print]{display:none}
			body.ts-printing .ts-print-only{display:block}
			body.ts-printing .ts-weeks{grid-template-columns:1fr 1fr}
			body.ts-printing .ts-week a{text-decoration:none}
		}
		</style>
		<script>
		(function () {
			var b = document.querySelector('[data-ts-print]');
			if (!b) { return; }
			b.addEventListener('click', function () {
				document.body.classList.add('ts-printing');
				window.print();
				setTimeout(function () { document.body.classList.remove('ts-printing'); }, 500);
			});
		})();
		</script>
	</section>
	<?php
}
