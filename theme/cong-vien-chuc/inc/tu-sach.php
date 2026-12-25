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
