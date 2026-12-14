<?php
/**
 * /nguoi-dong-gop/{id}/ – Hồ sơ người đóng góp (14/12/2026, PR3 kinh nghiệm kỳ thi).
 * Chỉ hiện khi người đó có chia sẻ được duyệt và không chọn ẩn danh; tên / ảnh theo cài đặt hiển thị của họ.
 * "Đã đến N thí sinh" = số người khác đã xem trang tin hoặc làm đề của kỳ thi sau khi chia sẻ được duyệt.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_ct_id = absint( get_query_var( 'cvc_contributor_id' ) );
$cvc_ct    = $cvc_ct_id ? cvc_xp_api( '/api/contributors/' . $cvc_ct_id, array(), 10 * MINUTE_IN_SECONDS ) : array();
$cvc_ct_ok = ! empty( $cvc_ct['name'] );

cvc_seo_set_title( $cvc_ct_ok ? (string) $cvc_ct['name'] . ' – người đóng góp cho cộng đồng | Công Viên Chức' : 'Không tìm thấy người đóng góp | Công Viên Chức' );
cvc_seo_set_description( $cvc_ct_ok ? (string) $cvc_ct['name'] . ' đã chia sẻ ' . (int) $cvc_ct['contributions'] . ' kỳ thi công chức, viên chức để giúp những người thi sau trên Công Viên Chức.' : 'Bảng tôn vinh những người đã đóng góp cho Công Viên Chức và cộng đồng.' );
cvc_seo_set_noindex();
$cvc_ct_card = rtrim( cvc_api_base_url(), '/' ) . '/api/contributors/' . $cvc_ct_id . '/card.png';
if ( $cvc_ct_ok ) {
	cvc_seo_set_og( array( 'image' => $cvc_ct_card ) ); // ảnh thẻ người đóng góp khi chia sẻ Facebook / Zalo
}
if ( ! $cvc_ct_ok ) {
	status_header( 404 );
}

get_header();
cvc_honor_css();
?>
<main id="main" class="dz-main">
<div class="dz-wrap space-y-5">
	<style>
	.ct-card{background:var(--hn-paper,#fffdf6);border:1px solid var(--hn-line,#e6d3a3);border-radius:18px;padding:22px 18px;text-align:center;display:grid;gap:8px;justify-items:center}
	.ct-av{width:88px;height:88px;border-radius:50%;object-fit:cover;border:3px solid var(--hn-gold,#c9a052);display:grid;place-items:center;font:700 34px "Noto Serif",Georgia,serif;background:#fff;color:var(--hn-ink,#2b2115)}
	.ct-name{margin:0;font:700 clamp(22px,3.4vw,30px)/1.25 "Noto Serif","Times New Roman",Georgia,serif;color:var(--hn-ink,#2b2115)}
	.ct-sub{margin:0;color:var(--hn-mute,#6b5a3a);font-size:14px}
	.ct-badges{display:flex;flex-wrap:wrap;gap:6px;justify-content:center}
	.ct-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;width:100%;max-width:760px;margin-top:6px}
	.ct-stat{background:#fff;border:1px solid var(--hn-line,#e6d3a3);border-radius:12px;padding:10px}
	.ct-stat b{display:block;font:700 24px/1.1 "Noto Serif",Georgia,serif;color:var(--hn-ink,#2b2115);font-variant-numeric:tabular-nums}
	.ct-stat span{font-size:12.5px;color:var(--hn-mute,#6b5a3a)}
	.ct-list{list-style:none;margin:0;padding:0;display:grid;gap:10px}
	.ct-list li{background:#fff;border:1px solid #e3e8ee;border-radius:12px;padding:12px 14px;display:grid;gap:4px}
	.ct-list small{color:#5c6672}
	</style>
	<?php if ( ! $cvc_ct_ok ) : ?>
		<div class="dz-panel"><h1 class="text-xl font-black">Không tìm thấy người đóng góp</h1><p>Người này chưa có chia sẻ được ghi danh hoặc đã chọn ẩn danh. <a class="text-acc font-bold" href="<?php echo esc_url( home_url( '/vinh-danh/#nguoi-dong-gop' ) ); ?>">Xem bảng tôn vinh</a></p></div>
	<?php else : ?>
		<section class="ct-card" aria-labelledby="ct-h">
			<?php echo cvc_honor_crest( 64 ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG tĩnh. ?>
			<p class="cvc-honor-kicker">Người đóng góp cho Công Viên Chức và cộng đồng</p>
			<?php if ( ! empty( $cvc_ct['avatar'] ) ) : ?>
				<img class="ct-av" src="<?php echo esc_url( (string) $cvc_ct['avatar'] ); ?>" alt="" width="88" height="88">
			<?php else : ?>
				<span class="ct-av" aria-hidden="true"><?php echo esc_html( cvc_honor_initial( (string) $cvc_ct['name'] ) ); ?></span>
			<?php endif; ?>
			<h1 class="ct-name" id="ct-h"><?php echo esc_html( (string) $cvc_ct['name'] ); ?></h1>
			<p class="ct-sub"><?php echo esc_html( trim( ( ! empty( $cvc_ct['province'] ) ? (string) $cvc_ct['province'] . ' · ' : '' ) . 'Đóng góp từ ' . (string) $cvc_ct['since'] ) ); ?></p>
			<?php $cvc_ct_ex = (array) ( $cvc_ct['expert'] ?? array() ); ?>
			<?php if ( (int) $cvc_ct['pioneer'] > 0 || $cvc_ct_ex ) : ?>
				<div class="ct-badges"><?php if ( (int) $cvc_ct['pioneer'] > 0 ) : ?><span class="cvc-honor-pio">Người mở đường<?php echo (int) $cvc_ct['pioneer'] > 1 ? ' ×' . (int) $cvc_ct['pioneer'] : ''; ?></span><?php endif; ?><?php if ( $cvc_ct_ex ) : ?><span class="cvc-honor-pio">Chuyên gia đã xác minh</span><?php endif; ?></div>
			<?php endif; ?>
			<?php if ( $cvc_ct_ex ) : ?>
				<p class="ct-sub"><b><?php echo esc_html( (string) $cvc_ct_ex['full_name'] ); ?></b><?php echo esc_html( trim( ' · ' . (string) ( $cvc_ct_ex['title'] ?? '' ) . ' · ' . (string) ( $cvc_ct_ex['organization'] ?? '' ), ' ·' ) ); ?><?php echo null !== ( $cvc_ct_ex['years'] ?? null ) ? ' · ' . (int) $cvc_ct_ex['years'] . ' năm kinh nghiệm' : ''; ?></p>
				<?php if ( ! empty( $cvc_ct_ex['fields'] ) ) : ?><p class="ct-sub">Lĩnh vực: <?php echo esc_html( implode( ', ', (array) $cvc_ct_ex['fields'] ) ); ?></p><?php endif; ?>
				<?php if ( ! empty( $cvc_ct_ex['bio'] ) ) : ?><p style="max-width:62ch;margin:0;line-height:1.6"><?php echo esc_html( (string) $cvc_ct_ex['bio'] ); ?></p><?php endif; ?>
			<?php endif; ?>
			<div class="ct-stats">
				<div class="ct-stat"><b><?php echo esc_html( number_format_i18n( (int) $cvc_ct['contributions'] ) ); ?></b><span>kỳ thi đã chia sẻ</span></div>
				<div class="ct-stat"><b><?php echo esc_html( number_format_i18n( (int) $cvc_ct['topics'] ) ); ?></b><span>chủ đề đã ghi lại</span></div>
				<div class="ct-stat"><b><?php echo esc_html( number_format_i18n( (int) $cvc_ct['questions'] ) ); ?></b><span>câu hỏi nhớ lại</span></div>
				<?php if ( (int) ( $cvc_ct['verified'] ?? 0 ) > 0 || ! empty( $cvc_ct['expert'] ) ) : ?><div class="ct-stat"><b><?php echo esc_html( number_format_i18n( (int) ( $cvc_ct['verified'] ?? 0 ) ) ); ?></b><span>câu đã xác minh đáp án</span></div><?php endif; ?>
				<div class="ct-stat"><b><?php echo esc_html( number_format_i18n( (int) $cvc_ct['helped'] ) ); ?></b><span>thí sinh đã xem / ôn kỳ thi sau chia sẻ</span></div>
			</div>
			<p style="margin:4px 0 0"><img src="<?php echo esc_url( $cvc_ct_card ); ?>" alt="Thẻ tôn vinh <?php echo esc_attr( (string) $cvc_ct['name'] ); ?>" width="600" height="315" loading="lazy" style="max-width:100%;height:auto;border-radius:10px;border:1px solid var(--hn-line,#e6d3a3)"></p>
			<p class="ct-sub"><a href="<?php echo esc_url( $cvc_ct_card ); ?>" target="_blank" rel="noopener">Mở ảnh thẻ để lưu về máy</a> · Chia sẻ trang này lên Facebook / Zalo sẽ hiện ảnh thẻ.</p>
			<?php if ( function_exists( 'cvc_share_buttons' ) ) : ?>
				<?php cvc_share_buttons( cvc_contributor_url( $cvc_ct_id ), (string) $cvc_ct['name'] . ' đã chia sẻ kinh nghiệm ' . (int) $cvc_ct['contributions'] . ' kỳ thi công chức, viên chức để giúp người thi sau – trên bảng tôn vinh Công Viên Chức', 'contributor' ); ?>
			<?php endif; ?>
		</section>

		<?php if ( ! empty( $cvc_ct['items'] ) ) : ?>
		<section aria-labelledby="ct-list-h" class="space-y-3">
			<h2 id="ct-list-h" class="text-xl font-black">Các kỳ thi đã chia sẻ</h2>
			<ul class="ct-list">
				<?php foreach ( (array) $cvc_ct['items'] as $it ) : ?>
					<li>
						<b><?php if ( ! empty( $it['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_recruitment_url( (string) $it['slug'] ) . '#kinh-nghiem-thi' ); ?>"><?php echo esc_html( (string) $it['exam'] ); ?></a><?php else : ?><?php echo esc_html( (string) $it['exam'] ); ?><?php endif; ?></b>
						<?php echo ! empty( $it['first'] ) ? '<span class="cvc-honor-pio">Người mở đường kỳ thi</span>' : ''; ?>
						<small><?php echo esc_html( trim( (string) $it['round'] . ' · ' . (int) $it['topics'] . ' chủ đề · ' . (int) $it['questions'] . ' câu · đã đến ' . number_format_i18n( (int) $it['helped'] ) . ' thí sinh · ' . (string) $it['date'], ' ·' ) ); ?></small>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php endif; ?>
	<?php endif; ?>
	<?php echo cvc_honor_card( 'md', 'contributor' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
</main>
<?php
get_footer();
