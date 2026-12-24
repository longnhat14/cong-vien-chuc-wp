<?php
/**
 * /bai-mau-cham/ và /bai-mau-cham/{câu}/ (22/12/2026, PR6 ôn thi viết Vòng 2).
 * Bài tốt và bài yếu của cùng một câu, chú giải là kết quả chấm thật theo hướng dẫn chấm (EssayGrader) - không viết tay.
 * Bài do CVC biên soạn bằng AI → trang từng câu noindex; trang danh sách được index.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$qid  = (int) get_query_var( 'cvc_em_id' );
$raw  = cvc_ci_api( $qid > 0 ? '/api/essay-model-answers/' . $qid : '/api/essay-model-answers', array(), null, 15, 1800 );
$d    = ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
$kind = array( 'chuyen_mon' => 'Kiến thức chuyên môn', 'nghiep_vu' => 'Nghiệp vụ sư phạm', 'tinh_huong' => 'Tình huống sư phạm' );
$lvn  = array( 'MN' => 'Mầm non', 'TH' => 'Tiểu học', 'THCS' => 'THCS' );
$pt   = static fn ( $x ): string => rtrim( rtrim( number_format( (float) $x, 2, ',', '' ), '0' ), ',' );

if ( $qid > 0 && ! $d ) {
	status_header( 404 );
	cvc_seo_set_title( 'Chưa có bài mẫu cho câu này' );
	cvc_seo_set_noindex();
	get_header();
	echo '<main id="main" class="pds"><div class="pds-wrap"><section class="pds-box"><h1>Chưa có bài mẫu cho câu này</h1><p><a href="' . esc_url( cvc_em_url() ) . '">Xem các bài mẫu có chú giải</a></p></section></div></main>';
	get_footer();
	return;
}

$crumbs = array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Ôn thi viết giáo viên', 'url' => cvc_tc_url() ) );
if ( $qid > 0 ) {
	$q        = (array) $d['question'];
	$title    = 'Bài mẫu có chú giải: ' . wp_trim_words( (string) $q['text'], 14, '…' );
	$crumbs[] = array( 'label' => 'Bài mẫu có chú giải', 'url' => cvc_em_url() );
	$crumbs[] = array( 'label' => 'Câu ' . $qid );
	cvc_seo_set_noindex();
	cvc_seo_set_canonical( cvc_em_url( $qid ) );
} else {
	$title    = 'Bài mẫu thi viết giáo viên có chú giải chấm – bài tốt và bài yếu';
	$crumbs[] = array( 'label' => 'Bài mẫu có chú giải' );
	cvc_seo_set_canonical( cvc_em_url() );
	cvc_seo_set_description( cvc_seo_trim( 'So sánh bài tốt và bài yếu của cùng một câu hỏi thi viết giáo viên, chú giải từng tiêu chí theo hướng dẫn chấm: được bao nhiêu điểm, thiếu ý gì, sửa thế nào.', 160 ) );
}
cvc_seo_set_title( $title );

$side = static function ( array $a, string $tone, string $label ) use ( $pt ): void {
	$pct = (float) $a['max'] > 0 ? round( 100 * (float) $a['score'] / (float) $a['max'] ) : 0;
	?>
	<section class="pds-box em-col em-<?php echo esc_attr( $tone ); ?>">
		<header class="em-h"><h2><?php echo esc_html( $label ); ?></h2><span class="em-score"><b><?php echo esc_html( $pt( $a['score'] ) ); ?></b>/<?php echo esc_html( $pt( $a['max'] ) ); ?> điểm · <?php echo (int) $pct; ?>%</span></header>
		<details class="em-ans"<?php echo 'good' === $tone ? ' open' : ''; ?>><summary>Đọc bài (<?php echo (int) count( preg_split( '/\s+/u', trim( (string) $a['answer'] ) ) ); ?> từ)</summary><div class="em-text es-emph"><?php echo function_exists( 'cvc_essay_emph_block' ) ? ( 'good' === $tone ? cvc_essay_emph_legend() : '' ) . cvc_essay_emph_block( (string) $a['answer'] ) : wpautop( esc_html( (string) $a['answer'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong hàm ?></div></details>
		<h3>Chấm theo từng tiêu chí</h3>
		<ol class="em-cr">
			<?php foreach ( (array) $a['criteria'] as $c ) : $v = (string) ( $c['verdict'] ?? '' ); ?>
				<li class="em-v-<?php echo esc_attr( $v ); ?>">
					<div class="em-cr-h"><span><?php echo esc_html( (string) $c['criterion'] ); ?></span><b><?php echo esc_html( $pt( $c['points'] ) . '/' . $pt( $c['max'] ) ); ?></b></div>
					<?php if ( '' !== (string) ( $c['evidence'] ?? '' ) ) : ?><p class="em-ev">Bài viết: "<?php echo esc_html( (string) $c['evidence'] ); ?>"</p><?php endif; ?>
					<?php if ( '' !== (string) ( $c['missing'] ?? '' ) ) : ?><p><b>Thiếu:</b> <?php echo esc_html( (string) $c['missing'] ); ?></p><?php endif; ?>
					<?php if ( '' !== (string) ( $c['fix'] ?? '' ) && 'dat' !== $v ) : ?><p><b>Sửa:</b> <?php echo esc_html( (string) $c['fix'] ); ?></p><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php if ( '' !== (string) ( $a['comment'] ?? '' ) ) : ?><p class="em-cm"><b>Nhận xét chung:</b> <?php echo esc_html( (string) $a['comment'] ); ?></p><?php endif; ?>
	</section>
	<?php
};

get_header();
cvc_tc_styles();
?>
<style>
.em-q{font-size:16px;line-height:1.65}
.em-two{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;align-items:start}
@media (max-width:900px){.em-two{grid-template-columns:1fr}}
.em-col{border-top:4px solid #2f7d5b}
.em-weak{border-top-color:#b44a3a}
.em-h{display:flex;flex-wrap:wrap;gap:8px;align-items:baseline;justify-content:space-between}
.em-h h2{margin:0}
.em-score{font-size:14px;color:#3d4b5c;font-variant-numeric:tabular-nums}.em-score b{font-size:22px;color:#0f2a4a}
.em-ans summary{cursor:pointer;color:#14365a;font-weight:600;margin:8px 0}
.em-text{font:16px/1.7 Georgia,serif;padding:10px 14px;background:#fbfaf6;border-radius:10px;margin-bottom:12px}
.em-text p{margin:0 0 10px}
.em-cr{margin:0;padding-left:20px;display:grid;gap:10px}
.em-cr li{font-size:14.5px;line-height:1.55}
.em-cr-h{display:flex;gap:10px;justify-content:space-between;font-weight:600;color:#0f2a4a}
.em-cr-h b{font-variant-numeric:tabular-nums;white-space:nowrap;padding:1px 8px;border-radius:999px;background:#e7f3ec;color:#1f5e42}
.em-v-mot_phan .em-cr-h b{background:#fbf3e2;color:#7a5a1e}
.em-v-thieu .em-cr-h b,.em-v-sai .em-cr-h b{background:#fbe9e6;color:#8a2f22}
.em-cr p{margin:4px 0}
.em-ev{color:#55657a;font-style:italic}
.em-cm{margin-top:12px;padding:10px 12px;background:#f3f6fa;border-radius:10px;font-size:14.5px}
.em-list{display:grid;gap:10px;list-style:none;padding:0;margin:0}
.em-list a{display:flex;gap:12px;justify-content:space-between;align-items:baseline;padding:12px 14px;border:1px solid #e3e8ef;border-radius:12px;text-decoration:none;color:#1d2a3a;background:#fff}
.em-list a:hover,.em-list a:focus-visible{border-color:#14365a;outline:none}
.em-list small{display:block;color:#5a6577;font-size:12.5px;letter-spacing:.03em;text-transform:uppercase;margin-bottom:2px}
.em-list .sc{white-space:nowrap;font-size:13px;font-variant-numeric:tabular-nums;color:#3d4b5c}
.em-note{font-size:14px;color:#5a6577}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<?php if ( $qid > 0 ) : ?>
			<header class="tc-head">
				<p class="pds-eyebrow"><?php echo esc_html( 'BÀI MẪU CÓ CHÚ GIẢI · ' . mb_strtoupper( ( $kind[ $q['part_kind'] ] ?? '' ) . ' · ' . ( $lvn[ $q['level'] ] ?? '' ) ) ); ?></p>
				<h1>So sánh bài tốt và bài yếu cùng một câu</h1>
			</header>
			<section class="pds-box"><h2>Câu hỏi</h2><p class="em-q"><?php echo nl2br( esc_html( (string) $q['text'] ) ); ?></p>
				<p class="em-note">Bài tốt do Công Viên Chức biên soạn theo dàn ý của câu, chỉ đăng khi chấm đạt từ 80% và không sai căn cứ. Bài yếu là bài tốt bị cắt còn khoảng một nửa, thêm câu sáo rỗng ở cuối – lỗi thí sinh hay mắc nhất. Chú giải là kết quả chấm thật theo hướng dẫn chấm, không viết tay.</p>
				<?php if ( ! empty( $q['set_slug'] ) ) : ?><p><a class="pds-link" href="<?php echo esc_url( cvc_eg_url( 0, (string) $q['set_slug'], $qid ) ); ?>">✍ Tự viết bài câu này và nhận chấm như trên</a> · <a class="pds-link" href="<?php echo esc_url( cvc_essay_set_url( (string) $q['set_slug'] ) ); ?>">Xem cả đề</a></p><?php endif; ?>
			</section>
			<div class="em-two">
				<?php $side( (array) $d['good'], 'good', 'Bài tốt' ); ?>
				<?php $side( (array) $d['weak'], 'weak', 'Bài yếu' ); ?>
			</div>
			<section class="pds-box"><h2>Bài yếu mất điểm ở đâu</h2><ul>
				<li>Dừng giữa chừng: thiếu nguyên các ý ở cuối dàn ý (biện pháp tiếp theo, liên hệ quy định) – xem các tiêu chí 0 điểm ở cột bài yếu.</li>
				<li>Câu kết sáo rỗng không mang ý nào, không được cộng điểm.</li>
				<li>Cách khắc phục: lập dàn ý đủ ý trước khi viết, chia thời gian theo điểm để không bỏ dở câu (xem <a href="<?php echo esc_url( cvc_roadmap_url() ); ?>">lộ trình ôn thi viết</a>).</li>
			</ul></section>
		<?php else : ?>
			<header class="tc-head">
				<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN</p>
				<h1>Bài mẫu có chú giải chấm</h1>
				<p>Mỗi câu có một bài tốt và một bài yếu, chấm theo từng tiêu chí của hướng dẫn chấm: được bao nhiêu điểm, bài viết có câu nào làm bằng chứng, thiếu ý gì và sửa thế nào.</p>
			</header>
			<section class="pds-box">
				<p class="em-note">Bài do Công Viên Chức biên soạn và chấm bằng công cụ chấm của CVC – dùng để học cách được điểm, không phải đáp án chính thức.</p>
				<?php if ( $d ) : ?>
					<ul class="em-list"><?php foreach ( $d as $r ) : ?>
						<li><a href="<?php echo esc_url( cvc_em_url( (int) $r['id'] ) ); ?>"><span><small><?php echo esc_html( ( $kind[ $r['part_kind'] ] ?? '' ) . ' · ' . ( $lvn[ $r['level'] ] ?? '' ) ); ?></small><?php echo esc_html( wp_trim_words( (string) $r['question'], 28, '…' ) ); ?></span><span class="sc">Tốt <?php echo esc_html( $pt( $r['good'] ) ); ?> · Yếu <?php echo esc_html( $pt( $r['weak'] ) ); ?> / <?php echo esc_html( $pt( $r['max'] ) ); ?></span></a></li>
					<?php endforeach; ?></ul>
				<?php else : ?>
					<p>Bài mẫu đang được biên soạn.</p>
				<?php endif; ?>
			</section>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
