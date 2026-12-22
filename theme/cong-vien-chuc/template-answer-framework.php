<?php
/**
 * /khung-tra-loi-nghiep-vu/{slug}/ (22/12/2026). Khung trả lời phần "Kiến thức nghiệp vụ" - bám văn bản trong thư viện.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$slug = sanitize_title( (string) get_query_var( 'cvc_essay_slug' ) );
$raw  = '' !== $slug ? cvc_ci_api( '/api/answer-frameworks/' . $slug, array(), null, 15, 600 ) : array();
$d    = ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
if ( empty( $d['slug'] ) ) {
	status_header( 404 );
	cvc_seo_set_title( 'Không tìm thấy trang' );
	cvc_seo_set_noindex();
	get_header();
	echo '<main id="main" class="pds"><div class="pds-wrap"><section class="pds-box"><h1>Không tìm thấy trang</h1><p><a href="' . esc_url( cvc_tc_url() ) . '">Ôn thi viết giáo viên</a></p></section></div></main>';
	get_footer();
	return;
}
$c     = (array) ( $d['content'] ?? array() );
$url   = cvc_fw_url( (string) $d['slug'] );
$title = (string) $d['title'];
$desc  = trim( (string) ( $c['intro'] ?? '' ) );
$desc  = '' !== $desc ? $desc : $title;

$crumbs = array(
	array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
	array( 'label' => 'Ôn thi viết giáo viên', 'url' => cvc_tc_url() ),
	array( 'label' => preg_replace( '/^Khung trả lời:?\s*/u', '', $title ) ),
);
cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( $desc, 160 ) );
cvc_seo_set_canonical( $url );
cvc_seo_set_og( array( 'type' => 'article' ) );
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $x ) => $x + array( 'url' => $url ), $crumbs ) );
cvc_seo_add_json_ld(
	array(
		'@context'             => 'https://schema.org',
		'@type'                => 'LearningResource',
		'name'                 => $title,
		'description'          => $desc,
		'url'                  => $url,
		'inLanguage'           => 'vi',
		'learningResourceType' => 'Khung trả lời câu hỏi tự luận',
		'educationalLevel'     => 'Thi tuyển viên chức giáo viên',
		'isAccessibleForFree'  => true,
		'dateModified'         => (string) ( $d['updated_at'] ?? '' ),
		'provider'             => array( '@type' => 'Organization', 'name' => 'Công Viên Chức', 'url' => home_url( '/' ) ),
	)
);

get_header();
cvc_tc_styles();
$cmp = is_array( $c['compare'] ?? null ) ? $c['compare'] : null;
?>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · PHẦN KIẾN THỨC NGHIỆP VỤ</p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $desc ); ?></p>
		</header>
		<div class="tc-cols">
			<div class="tc-case">
				<?php if ( ! empty( $c['asks'] ) ) : ?>
					<section class="pds-box"><h2>Đề hay hỏi</h2><ul><?php foreach ( (array) $c['asks'] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul></section>
				<?php endif; ?>
				<?php if ( ! empty( $c['outline'] ) ) : ?>
					<section class="pds-box"><h2>Khung dàn bài trả lời</h2>
						<ol class="tc-steps"><?php foreach ( (array) $c['outline'] as $o ) : ?><li><b><?php echo esc_html( (string) ( $o['heading'] ?? '' ) ); ?></b><ul><?php foreach ( (array) ( $o['points'] ?? array() ) as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul></li><?php endforeach; ?></ol>
					</section>
				<?php endif; ?>
				<?php if ( ! empty( $c['keypoints'] ) ) : ?>
					<section class="pds-box"><h2>Điểm phải nhớ (có căn cứ)</h2>
						<ul class="tc-basis"><?php foreach ( (array) $c['keypoints'] as $k ) : ?><li><?php echo esc_html( (string) $k['point'] ); ?><small><?php echo cvc_tc_article_link( (array) $k ); // phpcs:ignore WordPress.Security.EscapeOutput ?></small></li><?php endforeach; ?></ul>
					</section>
				<?php endif; ?>
				<?php if ( $cmp && ! empty( $cmp['rows'] ) ) : ?>
					<section class="pds-box"><h2><?php echo esc_html( (string) ( $cmp['title'] ?? 'So sánh' ) ); ?></h2>
						<div class="tc-table-wrap"><table class="tc-table">
							<?php if ( ! empty( $cmp['columns'] ) ) : ?><tr><?php foreach ( (array) $cmp['columns'] as $h ) : ?><th><?php echo esc_html( (string) $h ); ?></th><?php endforeach; ?></tr><?php endif; ?>
							<?php foreach ( (array) $cmp['rows'] as $row ) : ?><tr><?php foreach ( (array) $row as $cell ) : ?><td><?php echo esc_html( (string) $cell ); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
						</table></div>
					</section>
				<?php endif; ?>
				<?php if ( ! empty( $c['mistakes'] ) ) : ?>
					<section class="pds-box"><h2>Lỗi hay mất điểm</h2><ul><?php foreach ( (array) $c['mistakes'] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul></section>
				<?php endif; ?>
				<?php if ( ! empty( $c['practice']['question'] ) ) : ?>
					<section class="pds-box"><h2>Câu luyện</h2>
						<p class="tc-sit"><?php echo esc_html( (string) $c['practice']['question'] ); ?></p>
						<details class="tc-ans"><summary>Gợi ý ý chính</summary><ul><?php foreach ( (array) ( $c['practice']['hint'] ?? array() ) as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul></details>
					</section>
				<?php endif; ?>
				<?php cvc_tc_quiz( (int) ( $d['quiz_document_id'] ?? 0 ), (string) ( $d['documents'][0]['number'] ?? 'văn bản' ) ); ?>
				<p class="es-muted">Nội dung do AI soạn từ văn bản gốc trong thư viện Công Viên Chức và đã qua kiểm tra độc lập. Khi làm bài, hãy đối chiếu văn bản gốc.</p>
			</div>
			<aside class="tc-side">
				<?php if ( ! empty( $d['documents'] ) ) : ?><section class="pds-box"><h2>Văn bản gốc</h2><ul><?php foreach ( (array) $d['documents'] as $x ) : ?><li><?php if ( ! empty( $x['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_legal_document_url( (string) $x['slug'] ) ); ?>"><?php echo esc_html( (string) $x['number'] ); ?></a><?php else : ?><?php echo esc_html( (string) $x['number'] ); ?><?php endif; ?><br><small><?php echo esc_html( mb_strimwidth( (string) $x['title'], 0, 110, '…' ) ); ?></small></li><?php endforeach; ?></ul></section><?php endif; ?>
				<?php foreach ( (array) ( $d['levels'] ?? array() ) as $l ) : ?><section class="pds-box"><h2>Tình huống sư phạm <?php echo esc_html( 'THCS' === $l['code'] ? 'THCS' : mb_strtolower( (string) $l['name'] ) ); ?></h2><ul><?php foreach ( array_slice( (array) $l['topics'], 0, 8 ) as $t ) : ?><li><a href="<?php echo esc_url( cvc_tc_url( (string) $l['slug'], (string) $t['slug'] ) ); ?>"><?php echo esc_html( (string) $t['name'] ); ?></a></li><?php endforeach; ?></ul></section><?php endforeach; ?>
				<?php if ( ! empty( $d['others'] ) ) : ?><section class="pds-box"><h2>Khung khác</h2><ul><?php foreach ( (array) $d['others'] as $f ) : ?><li><a href="<?php echo esc_url( cvc_fw_url( (string) $f['slug'] ) ); ?>"><?php echo esc_html( (string) $f['title'] ); ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
				<?php if ( ! empty( $d['essay_sets'] ) ) : ?><section class="pds-box"><h2>Đề thi thử tự luận</h2><ul><?php foreach ( (array) $d['essay_sets'] as $e ) : ?><li><a href="<?php echo esc_url( cvc_essay_set_url( (string) $e['slug'] ) ); ?>"><?php echo esc_html( (string) $e['title'] ); ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
			</aside>
		</div>
	</div>
</main>
<?php
get_footer();
