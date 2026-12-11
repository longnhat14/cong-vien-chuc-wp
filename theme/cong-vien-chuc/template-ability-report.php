<?php
/**
 * /bao-cao-nang-luc/?t=… (11/12/2026): hồ sơ năng lực tháng của 1 người (liên kết ký số gửi trong email báo cáo tháng).
 * Chỉ người có liên kết mới xem được; noindex. Ảnh chia sẻ vẽ ở /api/report/ability/card.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_t   = preg_replace( '/[^A-Za-z0-9_.-]/', '', (string) wp_unslash( $_GET['t'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
$cvc_res = '' !== $cvc_t ? cvc_ci_api( '/api/report/ability', array( 't' => $cvc_t ), null, 15, 3600 ) : array( 'ok' => false );
$cvc_r   = ! empty( $cvc_res['ok'] ) ? (array) ( $cvc_res['data']['data'] ?? array() ) : array();
$cvc_url = add_query_arg( 't', rawurlencode( $cvc_t ), home_url( '/bao-cao-nang-luc/' ) );
cvc_seo_set_title( $cvc_r ? 'Hồ sơ năng lực ' . $cvc_r['month_label'] . ' – ' . $cvc_r['name'] : 'Hồ sơ năng lực' );
cvc_seo_set_description( $cvc_r ? number_format( (int) $cvc_r['answered'], 0, ',', '.' ) . ' câu trắc nghiệm, đúng ' . (int) $cvc_r['accuracy'] . '%, ' . (int) $cvc_r['days'] . ' ngày ôn trên Công Viên Chức.' : null );
cvc_seo_set_noindex();
if ( $cvc_r ) {
	cvc_seo_set_og( array( 'image' => (string) $cvc_r['card_url'] ) );
}
get_header();
$cvc_fmt = static fn ( $n ): string => number_format( (int) $n, 0, ',', '.' );
?>
<style>
.cvc-ar{max-width:820px;margin:28px auto 48px;padding:0 16px}
.cvc-ar-card{background:#fff;border:1px solid #e3e8ef;border-radius:16px;padding:22px}
.cvc-ar-k{font-size:12px;letter-spacing:.06em;color:#a5803f;font-weight:bold;text-transform:uppercase;margin:0 0 6px}
.cvc-ar h1{font-size:26px;color:#0f2a4a;margin:0 0 14px;line-height:1.3}
.cvc-ar-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:0 0 14px;padding:0;list-style:none}
.cvc-ar-stats li{padding:14px;border-radius:12px;background:#f8f2e4;border:1px solid #e8dfc9;text-align:center}
.cvc-ar-stats b{display:block;font-size:30px;color:#0f2a4a;font-family:"Times New Roman",Times,Georgia,serif}
.cvc-ar-stats span{font-size:14px;color:#5c6b7a}
.cvc-ar h2{font-size:19px;color:#0f2a4a;margin:20px 0 8px}
.cvc-ar-bars{list-style:none;margin:0;padding:0;display:grid;gap:10px}
.cvc-ar-bars li{display:grid;gap:4px}
.cvc-ar-bars .t{display:flex;justify-content:space-between;gap:10px;font-size:15px}
.cvc-ar-bars .t small{color:#5c6b7a;white-space:nowrap}
.cvc-ar-bar{position:relative;height:10px;border-radius:99px;background:#e9eef4;overflow:hidden}
.cvc-ar-bar i{position:absolute;left:0;top:0;bottom:0;border-radius:99px;background:#1767aa}
.cvc-ar-bar i.ok{background:#2f8a4c}
.cvc-ar-bar em{position:absolute;left:50%;top:-3px;bottom:-3px;width:2px;background:#a5803f}
.cvc-ar-note{font-size:13px;color:#5c6b7a;margin:6px 0 0}
.cvc-ar-img{display:block;width:100%;height:auto;border-radius:12px;margin:16px 0 10px;border:1px solid #e3e8ef}
.cvc-ar-act{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.cvc-ar-act a,.cvc-ar-act button{display:inline-block;padding:10px 16px;border-radius:10px;font-weight:bold;text-decoration:none;background:#f8f2e4;border:1px solid #c9a052;color:#0f2a4a;font-size:15px;cursor:pointer}
.cvc-ar-act .is-primary{background:#0f2a4a;border-color:#0f2a4a;color:#fff}
@media (max-width:560px){.cvc-ar-stats b{font-size:24px}.cvc-ar h1{font-size:22px}}
</style>
<main id="main" class="cvc-ar">
	<div class="cvc-ar-card">
	<?php if ( ! $cvc_r ) : ?>
		<p class="cvc-ar-k">Hồ sơ năng lực</p>
		<h1>Liên kết không còn hiệu lực</h1>
		<p>Hồ sơ năng lực được gửi qua email đầu mỗi tháng cho người ôn từ 30 câu trở lên trong tháng trước.</p>
		<div class="cvc-ar-act"><a class="is-primary" href="<?php echo esc_url( home_url( '/on-hom-nay/' ) ); ?>">Ôn 10 câu hôm nay</a></div>
	<?php else : ?>
		<p class="cvc-ar-k"><?php echo esc_html( 'Hồ sơ năng lực ' . $cvc_r['month_label'] . ' · Công Viên Chức' ); ?></p>
		<h1><?php echo esc_html( (string) $cvc_r['name'] ); ?></h1>
		<ul class="cvc-ar-stats">
			<li><b><?php echo esc_html( $cvc_fmt( $cvc_r['answered'] ) ); ?></b><span>câu đã trả lời</span></li>
			<li><b><?php echo esc_html( (int) $cvc_r['accuracy'] . '%' ); ?></b><span>trả lời đúng</span></li>
			<li><b><?php echo (int) $cvc_r['days']; ?></b><span>ngày ôn</span></li>
		</ul>
		<p><?php
		echo esc_html( ! empty( $cvc_r['percentile'] )
			? 'Tỷ lệ đúng cao hơn ' . (int) $cvc_r['percentile']['better_than'] . '% trong ' . (int) $cvc_r['percentile']['people'] . ' người ôn từ 30 câu trở lên ' . $cvc_r['month_label'] . '.'
			: ( ! empty( $cvc_r['above_threshold'] ) ? 'Tỷ lệ đúng trên ngưỡng 50% của vòng 1 thi tuyển.' : 'Đang tiến tới ngưỡng 50% của vòng 1 thi tuyển.' ) );
		if ( ! empty( $cvc_r['threshold'] ) ) {
			echo ' ' . esc_html( 'Thi thử quy đổi ' . (int) $cvc_r['threshold']['avg'] . '/60 câu (vòng 1 cần 30) – đây là tiến độ ôn, không phải xác suất đỗ.' );
		}
		?></p>
		<?php if ( ! empty( $cvc_r['subjects'] ) ) : ?>
			<h2>Theo phần thi</h2>
			<ul class="cvc-ar-bars">
				<?php foreach ( (array) $cvc_r['subjects'] as $cvc_s ) : ?>
					<li><span class="t"><span><?php echo esc_html( (string) $cvc_s['name'] ); ?></span><small><?php echo esc_html( (int) $cvc_s['acc'] . '% · ' . $cvc_fmt( $cvc_s['n'] ) . ' câu' ); ?></small></span>
						<span class="cvc-ar-bar" role="img" aria-label="<?php echo esc_attr( 'Đúng ' . (int) $cvc_s['acc'] . '%' ); ?>"><i class="<?php echo (int) $cvc_s['acc'] >= 50 ? 'ok' : ''; ?>" style="width:<?php echo (int) $cvc_s['acc']; ?>%"></i><em title="Ngưỡng 50%"></em></span></li>
				<?php endforeach; ?>
			</ul>
			<p class="cvc-ar-note">Vạch vàng: ngưỡng 50% số câu của vòng 1 (Điều 9 Nghị định 170/2025/NĐ-CP).</p>
		<?php endif; ?>
		<?php if ( ! empty( $cvc_r['mastered'] ) ) : ?>
			<h2>Văn bản đã nắm chắc</h2>
			<ul>
				<?php foreach ( (array) $cvc_r['mastered'] as $cvc_m ) : ?><li><a href="<?php echo esc_url( cvc_legal_document_url( (string) $cvc_m['slug'] ) ); ?>"><?php echo esc_html( (string) $cvc_m['number'] ); ?></a> – <?php echo esc_html( wp_trim_words( (string) $cvc_m['title'], 14, '…' ) . ' (đúng ' . (int) $cvc_m['acc'] . '% / ' . (int) $cvc_m['n'] . ' câu)' ); ?></li><?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<h2>Chia sẻ</h2>
		<img class="cvc-ar-img" src="<?php echo esc_url( (string) $cvc_r['card_url'] ); ?>" alt="<?php echo esc_attr( 'Ảnh hồ sơ năng lực ' . $cvc_r['month_label'] ); ?>" width="1200" height="630" loading="lazy">
		<div class="cvc-ar-act">
			<a class="is-primary" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $cvc_url ) ); ?>" target="_blank" rel="noopener">Chia sẻ Facebook</a>
			<button type="button" data-copy="<?php echo esc_attr( $cvc_url ); ?>" onclick="navigator.clipboard&&navigator.clipboard.writeText(this.dataset.copy).then(()=>{this.textContent='Đã sao chép liên kết'})">Sao chép liên kết</button>
			<a href="<?php echo esc_url( (string) $cvc_r['card_url'] ); ?>" target="_blank" rel="noopener">Mở ảnh</a>
			<a href="<?php echo esc_url( home_url( '/on-hom-nay/' ) ); ?>">Ôn tiếp</a>
		</div>
		<p class="cvc-ar-note">Chỉ người có liên kết này mới xem được hồ sơ. Trang không hiện trên Google.</p>
	<?php endif; ?>
	</div>
</main>
<?php
get_footer();
