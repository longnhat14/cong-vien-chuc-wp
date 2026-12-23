<?php
/**
 * /tinh-huong-su-pham/ , /tinh-huong-su-pham/{cap}/ , /tinh-huong-su-pham/{cap}/{chu-de}/ (22/12/2026). Xem inc/essay-sets.php.
 * Kho tình huống sư phạm cho phần "Xử lý tình huống" của kỳ thi viết tự luận giáo viên.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lv    = sanitize_title( (string) get_query_var( 'cvc_tc_level' ) );
$tp    = sanitize_title( (string) get_query_var( 'cvc_tc_topic' ) );
$path  = '/api/teaching-cases' . ( '' !== $lv ? '/' . $lv : '' ) . ( '' !== $tp ? '/' . $tp : '' );
$raw   = cvc_ci_api( $path, array(), null, 15, 600 );
$d     = ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
$view  = '' !== $tp ? 'topic' : ( '' !== $lv ? 'level' : 'hub' );
$steps = array( 'identify' => 'Nhận diện vấn đề', 'causes' => 'Nguyên nhân có thể', 'immediate' => 'Xử lý ngay', 'long_term' => 'Biện pháp lâu dài' );

if ( ! $d || ( 'hub' === $view && empty( $d['levels'] ) ) ) {
	status_header( 404 );
	cvc_seo_set_title( 'Không tìm thấy trang' );
	cvc_seo_set_noindex();
	get_header();
	echo '<main id="main" class="pds"><div class="pds-wrap"><section class="pds-box"><h1>Không tìm thấy trang</h1><p><a href="' . esc_url( cvc_tc_url() ) . '">Xem kho tình huống sư phạm</a></p></section></div></main>';
	get_footer();
	return;
}

$crumbs = array(
	array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
	array( 'label' => 'Tình huống sư phạm', 'url' => cvc_tc_url() ),
);

if ( 'hub' === $view ) {
	$n_all = array_sum( array_map( static fn ( $l ) => (int) $l['count'], (array) $d['levels'] ) );
	$title = 'Tình huống sư phạm thi viên chức giáo viên có gợi ý xử lý';
	$desc  = $n_all . ' tình huống sư phạm mầm non, tiểu học, THCS theo chủ đề, có gợi ý xử lý 4 bước, căn cứ Điều luật và biểu điểm 20 điểm – ôn phần Xử lý tình huống của kỳ thi viết tuyển viên chức giáo viên.';
	array_pop( $crumbs );
	$crumbs[] = array( 'label' => 'Tình huống sư phạm' );
	$canon = cvc_tc_url();
} elseif ( 'level' === $view ) {
	$title = 'Tình huống sư phạm ' . mb_strtolower( (string) $d['name'] ) . ' có gợi ý xử lý';
	if ( 'THCS' === $d['code'] ) {
		$title = 'Tình huống sư phạm THCS có gợi ý xử lý';
	}
	$desc     = (int) $d['count'] . ' tình huống sư phạm dành cho ' . $d['who'] . ' theo ' . count( (array) $d['topics'] ) . ' chủ đề, mỗi tình huống có gợi ý xử lý 4 bước, căn cứ Điều luật và biểu điểm.';
	$crumbs[] = array( 'label' => (string) $d['name'] );
	$canon    = cvc_tc_url( $lv );
} else {
	$L     = (array) $d['level'];
	$T     = (array) $d['topic'];
	$title = 'Tình huống sư phạm ' . ( 'THCS' === $L['code'] ? 'THCS' : mb_strtolower( (string) $L['name'] ) ) . ': ' . mb_strtolower( mb_substr( (string) $T['name'], 0, 1 ) ) . mb_substr( (string) $T['name'], 1 );
	$desc  = count( (array) $d['cases'] ) . ' tình huống "' . $T['name'] . '" cho ' . $L['who'] . ': phân tích, cách xử lý 4 bước, căn cứ Điều luật, lỗi hay mất điểm và biểu điểm 20 điểm.';
	$crumbs[] = array( 'label' => (string) $L['name'], 'url' => cvc_tc_url( $lv ) );
	$crumbs[] = array( 'label' => (string) $T['name'] );
	$canon    = cvc_tc_url( $lv, $tp );
}

cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( $desc, 160 ) );
cvc_seo_set_canonical( $canon );
cvc_seo_set_og( array( 'type' => 'article' ) );
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $c ) => $c + array( 'url' => $canon ), $crumbs ) );
cvc_seo_add_json_ld(
	array(
		'@context'             => 'https://schema.org',
		'@type'                => 'LearningResource',
		'name'                 => $title,
		'description'          => $desc,
		'url'                  => $canon,
		'inLanguage'           => 'vi',
		'learningResourceType' => 'Tình huống sư phạm có gợi ý xử lý',
		'educationalLevel'     => 'Thi tuyển viên chức giáo viên',
		'isAccessibleForFree'  => true,
		'provider'             => array( '@type' => 'Organization', 'name' => 'Công Viên Chức', 'url' => home_url( '/' ) ),
	)
);

get_header();
cvc_tc_styles();
?>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · PHẦN XỬ LÝ TÌNH HUỐNG</p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $desc ); ?></p>
		</header>

		<?php if ( 'hub' === $view ) : ?>
			<section class="pds-box">
				<h2>Cách trả lời một tình huống sư phạm</h2>
				<ol class="tc-steps">
					<li><b>Nhận diện vấn đề:</b> chuyện gì đang xảy ra, ai bị ảnh hưởng, vấn đề cốt lõi là gì.</li>
					<li><b>Nguyên nhân:</b> từ phía học sinh/trẻ, gia đình, giáo viên, môi trường lớp.</li>
					<li><b>Xử lý ngay:</b> an toàn trước, bình tĩnh, tôn trọng người học, không xúc phạm hay trách phạt thân thể, báo cáo đúng người khi cần.</li>
					<li><b>Biện pháp lâu dài:</b> giáo dục, phối hợp gia đình – nhà trường, phòng ngừa tái diễn.</li>
					<li><b>Căn cứ:</b> nêu đúng quy định (Quy tắc ứng xử, Điều lệ trường, Luật Nhà giáo, chuẩn nghề nghiệp…).</li>
				</ol>
			</section>
			<?php foreach ( (array) $d['levels'] as $l ) : ?>
				<section class="pds-box">
					<h2><a class="pds-link" href="<?php echo esc_url( cvc_tc_url( (string) $l['slug'] ) ); ?>">Tình huống sư phạm <?php echo esc_html( 'THCS' === $l['code'] ? 'THCS' : mb_strtolower( (string) $l['name'] ) ); ?></a> <small class="es-muted">(<?php echo (int) $l['count']; ?> tình huống)</small></h2>
					<div class="tc-grid">
						<?php foreach ( (array) $l['topics'] as $t ) : ?>
							<a class="tc-card" href="<?php echo esc_url( cvc_tc_url( (string) $l['slug'], (string) $t['slug'] ) ); ?>"><b><?php echo esc_html( (string) $t['name'] ); ?></b><small><?php echo (int) $t['count']; ?> tình huống · <?php echo esc_html( (string) $t['hint'] ); ?></small></a>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endforeach; ?>
			<section class="pds-box">
				<h2><a class="pds-link" href="<?php echo esc_url( cvc_lp_url() ); ?>">Xưởng kế hoạch bài dạy</a> · <a class="pds-link" href="<?php echo esc_url( cvc_gr_url() ); ?>">Yêu cầu cần đạt theo môn và lớp</a> · <a class="pds-link" href="<?php echo esc_url( cvc_nls_url() ); ?>">Tích hợp năng lực số</a> · <a class="pds-link" href="<?php echo esc_url( cvc_em_url() ); ?>">Bài mẫu có chú giải</a> · <a class="pds-link" href="<?php echo esc_url( cvc_roadmap_url() ); ?>">Lộ trình 21 ngày</a></h2>
				<p class="es-muted">Tra nguyên văn yêu cầu cần đạt từng môn, lớp 1–9 (Chương trình GDPT 2018, đã cập nhật sửa đổi) để viết đúng mục tiêu kế hoạch bài dạy.</p>
			</section>
			<?php if ( ! empty( $d['frameworks'] ) ) : ?>
				<section class="pds-box" id="khung">
					<h2>Khung trả lời phần kiến thức nghiệp vụ</h2>
					<div class="tc-grid"><?php foreach ( (array) $d['frameworks'] as $f ) : ?><a class="tc-card" href="<?php echo esc_url( cvc_fw_url( (string) $f['slug'] ) ); ?>"><b><?php echo esc_html( (string) preg_replace( '/^Khung trả lời:?\s*/u', '', (string) $f['title'] ) ); ?></b><small>Dạng câu hỏi, dàn bài, điểm phải nhớ có căn cứ</small></a><?php endforeach; ?></div>
				</section>
			<?php endif; ?>

		<?php elseif ( 'level' === $view ) : ?>
			<div class="tc-cols">
				<div>
					<?php foreach ( (array) $d['topics'] as $t ) : ?>
						<section class="pds-box">
							<h2><a class="pds-link" href="<?php echo esc_url( cvc_tc_url( $lv, (string) $t['slug'] ) ); ?>"><?php echo esc_html( (string) $t['name'] ); ?></a></h2>
							<p class="es-muted"><?php echo esc_html( (string) $t['hint'] ); ?></p>
							<ul><?php foreach ( (array) ( $t['samples'] ?? array() ) as $s ) : ?><li><?php echo esc_html( (string) $s ); ?></li><?php endforeach; ?></ul>
							<a class="pds-link" href="<?php echo esc_url( cvc_tc_url( $lv, (string) $t['slug'] ) ); ?>">Xem <?php echo (int) $t['count']; ?> tình huống và gợi ý xử lý ›</a>
						</section>
					<?php endforeach; ?>
				</div>
				<aside class="tc-side">
					<?php if ( ! empty( $d['frameworks'] ) ) : ?><section class="pds-box"><h2>Khung trả lời nghiệp vụ</h2><ul><?php foreach ( (array) $d['frameworks'] as $f ) : ?><li><a href="<?php echo esc_url( cvc_fw_url( (string) $f['slug'] ) ); ?>"><?php echo esc_html( (string) $f['title'] ); ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
					<?php if ( ! empty( $d['essay_sets'] ) ) : ?><section class="pds-box"><h2>Đề thi thử tự luận</h2><ul><?php foreach ( (array) $d['essay_sets'] as $e ) : ?><li><a href="<?php echo esc_url( cvc_essay_set_url( (string) $e['slug'] ) ); ?>"><?php echo esc_html( (string) $e['title'] ); ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
				</aside>
			</div>

		<?php else : ?>
			<div class="tc-cols">
				<div>
					<p class="es-muted">Hãy tự viết cách xử lý trong khoảng 30–35 phút (phần tình huống thường 20 điểm) rồi mới mở gợi ý để tự chấm. Gợi ý do Công Viên Chức biên soạn từ các Điều luật dẫn bên dưới và đã qua kiểm tra – là tài liệu tham khảo, không phải đáp án chính thức.</p>
					<?php foreach ( (array) $d['cases'] as $i => $c ) : ?>
						<article class="pds-box tc-case" id="tinh-huong-<?php echo (int) $c['id']; ?>">
							<h2>Tình huống <?php echo (int) $i + 1; ?>: <?php echo esc_html( (string) $c['title'] ); ?></h2>
							<p class="tc-sit"><?php echo esc_html( (string) $c['situation'] ); ?></p>
							<p class="tc-task"><?php echo esc_html( (string) $c['task'] ); ?></p>
							<details class="tc-ans">
								<summary>Xem gợi ý xử lý, căn cứ và biểu điểm</summary>
								<?php foreach ( $steps as $k => $lbl ) : ?>
									<?php if ( ! empty( $c['steps'][ $k ] ) ) : ?><h3><?php echo esc_html( $lbl ); ?></h3><ul><?php foreach ( (array) $c['steps'][ $k ] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul><?php endif; ?>
								<?php endforeach; ?>
								<?php if ( ! empty( $c['basis'] ) ) : ?>
									<h3>Căn cứ quy định</h3>
									<ul class="tc-basis"><?php foreach ( (array) $c['basis'] as $b ) : ?><li><?php echo cvc_tc_article_link( (array) $b ); // phpcs:ignore WordPress.Security.EscapeOutput ?><small><?php echo esc_html( (string) $b['point'] ); ?></small></li><?php endforeach; ?></ul>
								<?php endif; ?>
								<?php if ( ! empty( $c['mistakes'] ) ) : ?><h3>Lỗi hay mất điểm</h3><ul><?php foreach ( (array) $c['mistakes'] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul><?php endif; ?>
								<?php if ( ! empty( $c['rubric'] ) ) : ?>
									<h3>Biểu điểm gợi ý (20 điểm)</h3>
									<div class="tc-table-wrap"><table class="tc-table"><?php foreach ( (array) $c['rubric'] as $r ) : ?><tr><td><?php echo esc_html( (string) $r['criterion'] ); ?></td><td class="es-pt"><?php echo esc_html( cvc_essay_pts( $r['points'] ?? 0 ) ); ?></td></tr><?php endforeach; ?></table></div>
								<?php endif; ?>
							</details>
						</article>
					<?php endforeach; ?>
					<?php cvc_tc_quiz( (int) ( $d['quiz_document_id'] ?? 0 ), 'văn bản hay dẫn trong các tình huống trên' ); ?>
				</div>
				<aside class="tc-side">
					<?php if ( ! empty( $d['other_topics'] ) ) : ?><section class="pds-box"><h2>Chủ đề khác</h2><ul><?php foreach ( (array) $d['other_topics'] as $t ) : ?><li><a href="<?php echo esc_url( cvc_tc_url( $lv, (string) $t['slug'] ) ); ?>"><?php echo esc_html( (string) $t['name'] ); ?></a> <small>(<?php echo (int) $t['count']; ?>)</small></li><?php endforeach; ?></ul></section><?php endif; ?>
					<?php if ( ! empty( $d['frameworks'] ) ) : ?><section class="pds-box"><h2>Khung trả lời nghiệp vụ</h2><ul><?php foreach ( (array) $d['frameworks'] as $f ) : ?><li><a href="<?php echo esc_url( cvc_fw_url( (string) $f['slug'] ) ); ?>"><?php echo esc_html( (string) $f['title'] ); ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
					<?php if ( ! empty( $d['essay_sets'] ) ) : ?><section class="pds-box"><h2>Đề thi thử tự luận</h2><ul><?php foreach ( (array) $d['essay_sets'] as $e ) : ?><li><a href="<?php echo esc_url( cvc_essay_set_url( (string) $e['slug'] ) ); ?>"><?php echo esc_html( (string) $e['title'] ); ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
				</aside>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
