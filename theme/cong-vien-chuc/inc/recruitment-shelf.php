<?php
/**
 * DẢI "SÁCH & TÀI LIỆU CHO KỲ THI NÀY" ngay dưới hàng tab trang tin (27/12/2026, anh Nhật chốt phương án A):
 * 1 hàng trượt ngang (máy tính ~3,5 thẻ + mũi tên; điện thoại ~1,3 thẻ vuốt), chỉ hiện ở tab Ôn thi và Tổng quan.
 * Thứ tự: sách viết riêng cho tin (sách đúng vị trí người xem đã chọn lên đầu – JS; sách theo vòng đang tới trước) rồi tài liệu /
 * cẩm nang chung khớp kỳ tuyển (GET /api/documents/popular ctx=recruitment). Tin đã thi xong vẫn hiện bình thường.
 * Giá: giá thật của người đang xem (Vé/gói giảm thì ghi rõ), đã mua ghi "Đã có". Không giá gạch, không "sắp hết".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @param array<string, mixed> $c ngữ cảnh của cvc_rd_print_tabs (rid, slug, phase, has_docs_tab). */
function cvc_rd_shelf( array $c ): void {
	$rid   = (int) ( $c['rid'] ?? 0 );
	$slug  = (string) ( $c['slug'] ?? '' );
	$cur   = (string) ( $c['phase']['current'] ?? '' );
	$own   = function_exists( 'cvc_ts_books' ) ? (array) ( cvc_ts_books( $rid )['books'] ?? array() ) : array();
	$pop   = ( '' !== $slug && function_exists( 'cvc_doc_popular' ) ) ? (array) cvc_doc_popular( 'recruitment', array( 'slug' => $slug ), 8 )['items'] : array();
	// Sách theo vòng đang tới trước: đang ở vòng 2 thì sách vòng 1 xuống cuối nhóm sách của tin.
	if ( 'r2' === $cur ) {
		usort( $own, static fn ( $a, $b ) => (int) ( 'vong-1' === ( $a['scope'] ?? '' ) ) <=> (int) ( 'vong-1' === ( $b['scope'] ?? '' ) ) );
	}
	$seen  = array();
	$cards = array();
	foreach ( $own as $b ) {
		if ( empty( $b['slug'] ) || isset( $seen[ $b['slug'] ] ) ) {
			continue;
		}
		$seen[ $b['slug'] ] = 1;
		$q                  = (array) ( $b['quote'] ?? array() );
		$cards[]            = array(
			'own'   => true,
			'slug'  => (string) $b['slug'],
			'title' => (string) ( $b['title'] ?? '' ),
			'thumb' => (string) ( $b['thumb'] ?? '' ),
			'scope' => (string) ( $b['scope'] ?? '' ),
			'tag'   => function_exists( 'cvc_ts_scope_label' ) ? cvc_ts_scope_label( (string) ( $b['scope'] ?? '' ) ) : '',
			'reads' => (int) ( $b['read_count'] ?? 0 ),
			'pages' => (int) ( $b['page_count'] ?? 0 ),
			'owned' => ! empty( $b['owned'] ),
			'free'  => ! empty( $b['is_free'] ),
			'price' => (int) ( $q['final'] ?? $b['effective_price'] ?? $b['price'] ?? 0 ),
			'pct'   => (int) ( $q['pct'] ?? 0 ),
			'why'   => (string) ( $q['reason'] ?? '' ),
			'hot'   => false,
			'prev'  => true,
		);
	}
	foreach ( $pop as $it ) {
		if ( empty( $it['slug'] ) || isset( $seen[ $it['slug'] ] ) ) {
			continue;
		}
		$seen[ $it['slug'] ] = 1;
		$cards[]             = array(
			'own'   => false,
			'slug'  => (string) $it['slug'],
			'title' => (string) ( $it['title'] ?? '' ),
			'thumb' => (string) ( $it['thumb'] ?? '' ),
			'scope' => '',
			'tag'   => (string) ( $it['reason'] ?? $it['category_label'] ?? '' ),
			'reads' => (int) ( $it['reads'] ?? 0 ),
			'pages' => (int) ( $it['pages'] ?? 0 ),
			'owned' => false,
			'free'  => ! empty( $it['is_free'] ),
			'price' => (int) ( $it['price'] ?? 0 ),
			'pct'   => 0,
			'why'   => '',
			'hot'   => ! empty( $it['hot'] ),
			'prev'  => ! empty( $it['preview'] ),
		);
	}
	if ( ! $cards ) {
		return;
	}
	$n_own = count( $own );
	$more  = ! empty( $c['has_docs_tab'] );
	?>
	<section class="rds" data-rd-shelf aria-labelledby="rds-h">
		<div class="rds-head">
			<h2 id="rds-h">Sách &amp; tài liệu cho kỳ thi này<?php echo $n_own ? ' <small>· ' . (int) $n_own . ' cuốn viết riêng</small>' : ''; ?></h2>
			<?php if ( $more ) : ?><a class="rds-more" href="#tai-lieu-on-thi" data-rd-shelf-all data-cvc-go="rd-shelf-all">Xem tất cả →</a><?php endif; ?>
		</div>
		<div class="rds-wrap">
			<button type="button" class="rds-nav is-prev" data-rds-nav="-1" aria-label="Xem sách trước" hidden>‹</button>
			<div class="rds-row" data-rds-row tabindex="0" aria-label="Danh sách sách và tài liệu, cuộn ngang">
				<?php foreach ( $cards as $k ) : ?>
					<a class="rds-card<?php echo $k['own'] ? ' is-own' : ''; ?>" href="<?php echo esc_url( cvc_document_url( $k['slug'] ) . ( ! $k['owned'] && ! $k['free'] && $k['prev'] ? '#doc-read' : '' ) ); ?>" data-scope="<?php echo esc_attr( $k['scope'] ); ?>" data-cvc-go="<?php echo $k['own'] ? 'rd-shelf-own' : 'rd-shelf-doc'; ?>">
						<span class="rds-cover"><?php if ( '' !== $k['thumb'] ) : ?><img src="<?php echo esc_url( $k['thumb'] ); ?>" alt="" width="58" height="82" loading="lazy" decoding="async"><?php else : ?><span aria-hidden="true">SỔ TAY</span><?php endif; ?></span>
						<span class="rds-body">
							<span class="rds-tags">
								<?php if ( $k['own'] ) : // sách viết riêng: 1 nhãn nền đậm = phạm vi (vị trí / vòng) ?>
									<span class="rds-tag is-own" title="Sách viết riêng cho kỳ thi này"><?php echo esc_html( '' !== $k['tag'] ? $k['tag'] : 'Sách của kỳ thi này' ); ?></span>
								<?php else : ?>
									<?php if ( $k['hot'] ) : ?><span class="rds-tag is-hot">Được đọc nhiều</span><?php endif; ?>
									<?php if ( '' !== $k['tag'] ) : ?><span class="rds-tag"><?php echo esc_html( $k['tag'] ); ?></span><?php endif; ?>
								<?php endif; ?>
							</span>
							<span class="rds-t"><?php echo esc_html( $k['title'] ); ?></span>
							<span class="rds-m"><?php echo esc_html( implode( ' · ', array_filter( array( $k['reads'] >= 5 ? number_format( $k['reads'], 0, ',', '.' ) . ' lượt đọc' : 'Mới', $k['pages'] > 0 ? $k['pages'] . ' trang' : '' ) ) ) ); ?></span>
							<span class="rds-p">
								<?php
								if ( $k['owned'] ) {
									echo '<span class="ok">Đã có</span> · Đọc tiếp →';
								} elseif ( $k['free'] || $k['price'] <= 0 ) {
									echo '<span class="ok">Miễn phí</span> · Đọc ngay →';
								} else {
									echo esc_html( number_format( $k['price'], 0, ',', '.' ) . 'đ' );
									if ( $k['pct'] > 0 ) {
										echo ' <span class="rds-off">−' . (int) $k['pct'] . '%' . ( '' !== $k['why'] ? ' ' . esc_html( $k['why'] ) : '' ) . '</span>';
									}
									echo esc_html( $k['prev'] ? ' · Đọc thử →' : ' · Xem →' );
								}
								?>
							</span>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
			<button type="button" class="rds-nav is-next" data-rds-nav="1" aria-label="Xem sách tiếp theo" hidden>›</button>
		</div>
	</section>
	<style>
	.rds{margin:14px 0 18px;padding:14px 16px 10px;border:1px solid #e6e0d2;border-radius:14px;background:linear-gradient(180deg,#fffdf8,#fff)}
	.rds-head{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:0 0 10px;flex-wrap:wrap}
	.rds-head h2{margin:0;font-size:17px;line-height:1.3;color:#17334f}
	.rds-head h2 small{font-size:13px;font-weight:600;color:#8a6a1f}
	.rds-more{font-size:14px;font-weight:700;color:#17334f;white-space:nowrap;text-decoration:underline;text-underline-offset:3px}
	.rds-wrap{position:relative}
	.rds-row{display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;-webkit-overflow-scrolling:touch;padding:2px 2px 10px;scrollbar-width:thin;min-height:118px}
	.rds-row:focus-visible{outline:2px solid #c9a052;outline-offset:2px;border-radius:10px}
	.rds-card{flex:0 0 calc((100% - 36px) / 3.5);min-width:230px;scroll-snap-align:start;display:flex;gap:12px;padding:12px;border:1px solid #e3e8ee;border-radius:12px;background:#fff;color:#1b2430;text-decoration:none;transition:border-color .15s,box-shadow .15s}
	.rds-card.is-own{border-color:#ead9b0}
	.rds-card:hover{border-color:#c9a052;box-shadow:0 6px 18px rgba(15,42,74,.08)}
	.rds-card:focus-visible{outline:2px solid #c9a052;outline-offset:2px}
	.rds-cover{flex:none;width:58px;height:82px;border-radius:2px 4px 4px 2px;overflow:hidden;background:#0b2238;box-shadow:0 2px 6px rgba(15,42,74,.22);display:flex;align-items:center;justify-content:center;color:#e2c27c;font:800 10px/1.2 "Times New Roman",serif;text-align:center}
	.rds-cover img{width:100%;height:100%;object-fit:cover;display:block}
	.rds-body{min-width:0;display:flex;flex-direction:column;gap:4px}
	.rds-tags{display:flex;flex-wrap:nowrap;gap:4px;overflow:hidden}
	.rds-tag{white-space:nowrap}
	.rds-tag{font-size:11px;font-weight:700;padding:1px 7px;border-radius:999px;background:#eef3f8;color:#2b4a68;line-height:1.6}
	.rds-tag.is-own{background:#17334f;color:#fff}
	.rds-tag.is-hot{background:#fbf0d9;color:#7a5a17}
	.rds-t{font-size:14.5px;font-weight:700;line-height:1.35;color:#17334f;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
	.rds-m{font-size:12.5px;color:#5b6470;font-variant-numeric:tabular-nums}
	.rds-p{margin-top:auto;font-size:13px;font-weight:700;color:#17334f}
	.rds-p .ok{color:#1f7a5c}
	.rds-off{font-weight:600;color:#1f7a5c}
	.rds-nav{position:absolute;top:calc(50% - 22px);z-index:2;width:34px;height:34px;border-radius:50%;border:1px solid #d5dbe2;background:#fff;color:#17334f;font-size:22px;line-height:30px;box-shadow:0 2px 8px rgba(15,42,74,.15);cursor:pointer}
	.rds-nav.is-prev{left:-12px}
	.rds-nav.is-next{right:-12px}
	.rds-nav:focus-visible{outline:2px solid #c9a052;outline-offset:2px}
	@media (max-width:640px){.rds{padding:12px 12px 8px}.rds-card{flex-basis:76%;min-width:0}.rds-nav{display:none}}
	@media (prefers-reduced-motion:reduce){.rds-row{scroll-behavior:auto}}
	</style>
	<?php
}
