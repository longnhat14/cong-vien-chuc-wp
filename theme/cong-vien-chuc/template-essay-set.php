<?php
/**
 * /de-thi-thu-tu-luan/{slug}/ - Một đề thi thử tự luận (22/12/2026). Xem inc/essay-sets.php.
 * Đề + dàn ý + biểu điểm gợi ý (in sẵn trong HTML, dàn ý thu gọn để tự làm trước), bối cảnh kỳ thi, đề cương của vị trí,
 * văn bản cần đọc, đề khác cùng kỳ / cùng môn kỳ khác.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$slug = sanitize_title( (string) get_query_var( 'cvc_essay_slug' ) );
// 26/12/2026: người đăng nhập gửi token (Vé / gói mở dàn ý đề sau) – không dùng bộ nhớ đệm chung; khách dùng bản đã khóa, lưu 10 phút.
$es_tok = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
$raw    = '' !== $slug ? cvc_ci_api( '/api/essay-sets/' . $slug, array(), $es_tok, 15, $es_tok ? 0 : 600 ) : array();
$d    = ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();

if ( empty( $d['slug'] ) ) {
	status_header( 404 );
	cvc_seo_set_title( 'Không tìm thấy đề' );
	cvc_seo_set_noindex();
	get_header();
	echo '<main id="main" class="pds"><div class="pds-wrap"><section class="pds-box"><h1>Không tìm thấy đề</h1><p>Đề có thể đã được cập nhật. <a href="' . esc_url( home_url( '/tuyen-dung/' ) ) . '">Xem tin tuyển dụng</a>.</p></section></div></main>';
	get_footer();
	return;
}

$rec      = (array) ( $d['recruitment'] ?? array() );
// 26/12/2026 thu phí đề tự luận: đề số 1…N miễn phí; đề sau ẩn dàn ý + biểu điểm (đề 2–3) hoặc cả đề bài (đề 4+) nếu chưa có Vé / gói.
$es_acc   = is_array( $d['access'] ?? null ) ? (array) $d['access'] : array( 'answers' => true, 'content' => true );
$es_ans   = ! empty( $es_acc['answers'] );
$es_body  = ! empty( $es_acc['content'] );
$es_free  = max( 1, (int) ( $es_acc['free_variants'] ?? 1 ) );
$es_buy   = function_exists( 'cvc_paywall_url' ) ? cvc_paywall_url( 'essay_exam', (string) wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH ), 0, (int) ( $es_acc['ticket']['rid'] ?? 0 ), (string) ( $es_acc['ticket']['vt'] ?? '' ) ) : home_url( '/goi-on-thi/' );
$syl      = (array) ( $d['syllabus'] ?? array() );
$bp       = (array) ( $d['blueprint'] ?? array() );
$parts    = array_values( array_filter( (array) ( $d['parts'] ?? array() ), 'is_array' ) );
$ctx      = (array) ( $d['context'] ?? array() );
$outline  = (array) ( $ctx['outline'] ?? array() );
$docs     = array_values( array_filter( (array) ( $ctx['documents'] ?? array() ), 'is_array' ) );
$siblings = array_values( array_filter( (array) ( $d['siblings'] ?? array() ), 'is_array' ) );
$same     = array_values( array_filter( (array) ( $d['same_subject'] ?? array() ), 'is_array' ) );
$url      = cvc_essay_set_url( (string) $d['slug'] );
$title    = (string) $d['seo_title'];
$label    = (string) ( $d['position_label'] ?? '' );
$prov     = trim( (string) preg_replace( '/^(Tỉnh|Thành phố)\s+/u', '', (string) ( $rec['province'] ?? '' ) ) );
$minutes  = (int) ( $bp['minutes'] ?? 0 );
$max      = (int) ( $bp['max_score'] ?? 0 );
$bp_parts = array_values( array_filter( (array) ( $bp['parts'] ?? array() ), 'is_array' ) );
$n_q      = array_sum( array_map( static fn ( $p ) => count( (array) ( $p['questions'] ?? array() ) ), $parts ) );
$fmt_date = static fn ( ?string $x ): string => $x ? wp_date( 'd/m/Y', (int) strtotime( $x ) ) : '';
$tc_slug  = array( 'MN' => 'mam-non', 'TH' => 'tieu-hoc', 'THCS' => 'thcs' )[ (string) ( $d['level'] ?? '' ) ] ?? '';
$tc_raw   = '' !== $tc_slug ? cvc_ci_api( '/api/teaching-cases/' . $tc_slug, array(), null, 10, 1800 ) : array();
$tc       = ! empty( $tc_raw['ok'] ) && is_array( $tc_raw['data']['data'] ?? null ) ? (array) $tc_raw['data']['data'] : array();
$quiz_doc = 0;
foreach ( $docs as $doc ) {
	if ( ! empty( $doc['slug'] ) && ! empty( $doc['id'] ) ) {
		$quiz_doc = (int) $doc['id'];
		break;
	}
}
$rec_url  = ! empty( $rec['slug'] ) ? cvc_recruitment_url( (string) $rec['slug'] ) : '';
$num      = trim( (string) preg_replace( '/^số\s+/iu', '', (string) ( $syl['notice_number'] ?? '' ) ) );
$part_txt = implode( ', ', array_map( static fn ( $p ) => (string) ( $p['name'] ?? '' ) . ' ' . cvc_essay_pts( $p['points'] ?? 0 ), $bp_parts ) );
// 25/12/2026: kỳ thi giảng (thực hành giảng dạy, VD Khương Đình TB 31/TB-HĐTD) – không gọi là thi viết, ghi 15 phút chuẩn bị + thời gian thi theo cấp.
$pr       = is_array( $syl['practice'] ?? null ) ? (array) $syl['practice'] : array();
$is_pr    = 'thuc_hanh' === ( $syl['kind'] ?? '' ) && $pr;
$pr_teach = (int) ( $pr['teach_minutes'] ?? 0 );
$pr_prep  = (int) ( $pr['prep_minutes'] ?? 0 );
$kind_lbl = $is_pr ? 'Đề thi giảng' : 'Đề thi thử tự luận';
$desc     = $is_pr
	? 'Đề thi giảng (thực hành giảng dạy) ' . $label . ( '' !== $prov ? ' ' . $prov : '' ) . ( ! empty( $d['year'] ) ? ' ' . (int) $d['year'] : '' ) . ': ' . $n_q . ' câu đúng cấu trúc bài thi'
		. ' (' . ( $pr_prep ? $pr_prep . ' phút chuẩn bị, ' : '' ) . ( $pr_teach ? 'thi tối đa ' . $pr_teach . ' phút, ' : '' ) . ( $max ? $max : 100 ) . ' điểm), có hướng dẫn trả lời và biểu điểm gợi ý, theo phạm vi ôn tập tại ' . ( '' !== $num ? 'Thông báo ' . $num : 'thông báo của Hội đồng' ) . '.'
	: 'Đề thi thử tự luận ' . $label . ( '' !== $prov ? ' ' . $prov : '' ) . ( ! empty( $d['year'] ) ? ' ' . (int) $d['year'] : '' )
	. ': ' . $n_q . ' câu đúng cấu trúc kỳ thi' . ( $minutes ? ' (' . $minutes . ' phút' . ( $max ? ', ' . $max . ' điểm' : '' ) . ')' : '' )
	. ', có dàn ý và biểu điểm gợi ý, ' . ( ! empty( $syl['framework'] ) ? 'theo nội dung thi trong thông báo tuyển dụng.' : 'bám đề cương ôn tập chính thức.' );

$crumbs = array(
	array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
	array( 'label' => 'Đề thi thử tự luận', 'url' => home_url( '/de-thi-thu-tu-luan/' ) ),
);
if ( '' !== $rec_url ) {
	$crumbs[] = array( 'label' => mb_strimwidth( (string) ( $rec['title'] ?? '' ), 0, 60, '…' ), 'url' => $rec_url );
}
$crumbs[] = array( 'label' => $kind_lbl . ' ' . $label );

cvc_seo_set_title( $title . ' (có dàn ý, biểu điểm)' );
cvc_seo_set_description( cvc_seo_trim( $desc, 160 ) );
cvc_seo_set_canonical( ! empty( $d['canonical_slug'] ) ? cvc_essay_set_url( (string) $d['canonical_slug'] ) : $url );
if ( isset( $d['public'] ) && ! $d['public'] ) {
	cvc_seo_set_noindex(); // 23/12/2026: đề số 4 trở đi chỉ dùng trong phòng thi
}
cvc_seo_set_og( array( 'type' => 'article' ) );
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $c ) => $c + array( 'url' => $url ), $crumbs ) );
cvc_seo_add_json_ld(
	array_filter( array(
		'@context'             => 'https://schema.org',
		'@type'                => 'LearningResource',
		'name'                 => $title,
		'description'          => $desc,
		'url'                  => $url,
		'inLanguage'           => 'vi',
		'learningResourceType' => $is_pr ? 'Đề thi giảng có hướng dẫn trả lời, biểu điểm' : 'Đề thi thử tự luận có dàn ý, biểu điểm',
		'educationalLevel'     => 'Thi tuyển viên chức giáo viên',
		'isAccessibleForFree'  => true,
		'timeRequired'         => $minutes ? 'PT' . $minutes . 'M' : ( $is_pr && $pr_teach ? 'PT' . ( $pr_teach + $pr_prep ) . 'M' : null ),
		'dateModified'         => (string) ( $d['updated_at'] ?? '' ),
		'datePublished'        => (string) ( $d['published_at'] ?? '' ),
		'provider'             => array( '@type' => 'Organization', 'name' => 'Công Viên Chức', 'url' => home_url( '/' ) ),
		'about'                => array_values( array_filter( array( $label, $prov ) ) ),
	), static fn ( $v ) => null !== $v && '' !== $v )
);

get_header();
if ( function_exists( 'cvc_tc_styles' ) ) {
	cvc_tc_styles();
}
?>
<main id="main" class="pds es">
	<div class="pds-wrap es-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>

		<header class="es-head">
			<p class="pds-eyebrow"><?php echo $is_pr ? 'ĐỀ THI GIẢNG (THỰC HÀNH GIẢNG DẠY) · CÓ HƯỚNG DẪN, BIỂU ĐIỂM' : 'ĐỀ THI THỬ TỰ LUẬN · CÓ DÀN Ý, BIỂU ĐIỂM'; ?></p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p class="es-lead"><?php echo esc_html( $desc ); ?></p>
			<?php
			// 24/12/2026: dải "Đề số 1…N" của vị trí (đề 1–PUBLIC xem tự do; đề sau làm trong phòng thi, trang để noindex).
			$es_nums = array_values( array_filter( (array) ( $d['position_sets'] ?? array() ), static fn ( $x ) => is_array( $x ) && ! empty( $x['slug'] ) ) );
			$es_room = count( array_filter( $es_nums, static fn ( $x ) => empty( $x['public'] ) ) );
			?>
			<?php if ( count( $es_nums ) > 1 ) : ?>
				<nav class="es-nums" aria-label="Các đề thi thử của vị trí này">
					<span class="es-nums-l">Đề số</span>
					<ol>
						<?php foreach ( $es_nums as $x ) : ?>
							<?php
							$is_cur = (string) $x['slug'] === (string) ( $d['slug'] ?? '' );
							$n      = (int) $x['variant'];
							?>
							<li>
								<?php if ( $is_cur ) : ?>
									<span class="es-num is-cur" aria-current="page" title="Đề số <?php echo $n; ?> (đang xem)"><?php echo $n; ?></span>
								<?php else : ?>
									<a class="es-num<?php echo empty( $x['public'] ) ? ' is-room' : ''; ?>" href="<?php echo esc_url( cvc_essay_set_url( (string) $x['slug'] ) ); ?>"<?php echo empty( $x['public'] ) ? ' rel="nofollow"' : ''; ?> title="<?php echo esc_attr( 'Đề số ' . $n . ( empty( $x['public'] ) ? ( $is_pr ? ' – đề luyện thêm' : ' – làm trong phòng thi viết' ) : '' ) ); ?>"><?php echo $n; ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
					<?php if ( $es_room > 0 ) : ?><span class="es-nums-note"><i class="es-dot" aria-hidden="true"></i> <?php echo $is_pr ? 'đề luyện thêm để tập giảng' : 'làm trong phòng thi viết, AI chấm từng câu'; // 26/12/2026: thi giảng không có phòng thi viết ?></span><?php endif; ?>
				</nav>
			<?php endif; ?>
			<ul class="es-facts">
				<?php if ( $minutes ) : ?><li><b><?php echo (int) $minutes; ?> phút</b><span>Thời gian làm bài</span></li><?php endif; ?>
				<?php if ( $is_pr && $pr_prep ) : ?><li><b><?php echo (int) $pr_prep; ?> phút</b><span>Chuẩn bị (không dùng tài liệu)</span></li><?php endif; ?>
				<?php if ( $is_pr && $pr_teach ) : ?><li><b><?php echo (int) $pr_teach; ?> phút</b><span>Thời gian thi tối đa<?php echo ! empty( $pr['judges'] ) ? ', ' . (int) $pr['judges'] . ' giám khảo' : ''; ?></span></li><?php endif; ?>
				<?php if ( $max ) : ?><li><b><?php echo (int) $max; ?> điểm</b><span>Thang điểm</span></li><?php endif; ?>
				<?php foreach ( $bp_parts as $i => $p ) : ?>
					<li><b><?php echo esc_html( cvc_essay_pts( $p['points'] ?? 0 ) ); ?></b><span><?php echo $is_pr ? 'Câu ' . ( (int) $i + 1 ) : 'Phần ' . esc_html( (string) ( $p['part'] ?? '' ) ); ?>: <?php echo esc_html( (string) ( $p['name'] ?? '' ) ); ?></span></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $is_pr ) : ?>
			<p class="es-note"><b>Đây là đề luyện tập do Công Viên Chức biên soạn, không phải đề của Hội đồng.</b> Đề bám phạm vi ôn tập và cấu trúc bài thi tại <?php echo esc_html( '' !== $num ? 'Thông báo ' . $num : 'thông báo của Hội đồng' ); ?>; Hội đồng không ủy quyền cho tổ chức, cá nhân nào ôn thi hay phát hành đề mẫu. Cách luyện: bấm <?php echo $pr_prep ? (int) $pr_prep : 15; ?> phút chuẩn bị, không mở sách hay tài liệu, rồi trình bày to cả 3 câu trong <?php echo $pr_teach ? (int) $pr_teach . ' phút' : 'đúng thời gian thi'; ?> (nên tự quay video); xong mới mở hướng dẫn để tự chấm theo biểu điểm.</p>
			<?php else : ?>
			<p class="es-note"><b>Đây là đề luyện tập, không phải đề chính thức.</b> Đề do Công Viên Chức biên soạn theo <?php echo ! empty( $syl['sector'] ) ? 'yêu cầu vị trí việc làm trong thông báo tuyển dụng và văn bản pháp luật hiện hành (cơ cấu điểm từng phần là tham khảo)' : ( ! empty( $syl['framework'] ) ? 'khung ôn tập (Hội đồng không ban hành đề cương; cơ cấu điểm từng phần là tham khảo)' : 'đề cương ôn tập của kỳ thi' ); ?> và đã qua kiểm tra. Hãy tự viết bài trong <?php echo $minutes ? (int) $minutes . ' phút' : 'đúng thời gian thi'; ?> rồi mới mở dàn ý để tự chấm theo biểu điểm.</p>
			<?php endif; ?>
		</header>

		<?php if ( function_exists( 'cvc_study_diff_box' ) ) { cvc_study_diff_box( (int) ( $d['recruitment']['id'] ?? 0 ), (string) ( $d['target_code'] ?? '' ), 'essay_exam' ); } // 24/12/2026 ?>
		<div class="es-cols">
			<article class="es-main">
				<section class="pds-box es-paper" aria-labelledby="es-de">
					<h2 id="es-de">Đề bài</h2>
					<?php if ( $is_pr && function_exists( 'cvc_tp_url' ) ) : // 25/12/2026: thi giảng -> tập giảng có bấm giờ, không phải phòng thi viết ?>
						<p class="es-exam-cta"><a class="es-exam-btn" href="<?php echo esc_url( ! empty( $d['recruitment']['id'] ) ? add_query_arg( 'de', rawurlencode( (string) $d['slug'] ), cvc_tp_url( 'tin-' . (int) $d['recruitment']['id'] ) ) : cvc_tp_url() ); // 26/12/2026: mở đúng kỳ thi, vị trí và đề này ?>">🎤 Tập giảng đề này có bấm giờ ở Phòng tập giảng</a> <span class="es-muted">Chuẩn bị <?php echo $pr_prep ? (int) $pr_prep : 15; ?> phút, giảng tối đa <?php echo $pr_teach ? (int) $pr_teach : 45; ?> phút, tự quay video và nhận nhận xét.</span></p>
						<style>.es-exam-cta{margin:4px 0 14px}.es-exam-btn{display:inline-block;padding:11px 16px;border-radius:10px;background:#14365a;color:#fff;text-decoration:none;font:700 15px Arial,sans-serif}.es-exam-btn:hover,.es-exam-btn:focus-visible{background:#0f2a4a;outline:2px solid #c9a05a;outline-offset:2px}</style>
						<?php if ( function_exists( 'cvc_essay_paper_viewer' ) ) : ?>
							<div class="es-pv"><?php echo cvc_essay_paper_viewer( $d, cvc_tp_url(), $es_ans ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="es-muted">Bấm vào tờ đề để xem như phiếu đề thi giảng: khổ A4, có biểu điểm từng câu, có hướng dẫn chấm, in được.</p></div>
							<style>.es-pv{display:flex;gap:14px;align-items:center;margin:0 0 16px}.es-pv .cvp-thumb{flex:0 0 auto;width:220px;height:170px}.es-pv .cvp-thumb .cvp-paper{transform:scale(.26)}.es-pv>p{margin:0}@media (max-width:480px){.es-pv{flex-direction:column;align-items:flex-start}.es-pv .cvp-thumb{width:100%;max-width:none}}</style>
						<?php endif; ?>
					<?php elseif ( function_exists( 'cvc_ee_url' ) ) : // 22/12/2026 PR3 ?>
						<p class="es-exam-cta"><a class="es-exam-btn" href="<?php echo esc_url( cvc_ee_url( (string) ( $d['slug'] ?? $slug ) ) ); ?>">⏱ Vào phòng thi – làm trọn đề có tính giờ và nhận điểm từng câu</a><?php if ( (int) ( $d['position_total'] ?? 0 ) > 1 ) : ?> <span class="es-muted">Phòng thi có <?php echo (int) $d['position_total']; ?> đề cho vị trí này.</span><?php endif; ?></p>
						<style>.es-exam-cta{margin:4px 0 14px}.es-exam-btn{display:inline-block;padding:11px 16px;border-radius:10px;background:#14365a;color:#fff;text-decoration:none;font:700 15px Arial,sans-serif}.es-exam-btn:hover,.es-exam-btn:focus-visible{background:#0f2a4a;outline:2px solid #c9a05a;outline-offset:2px}</style>
						<?php if ( function_exists( 'cvc_essay_paper_viewer' ) ) : // 24/12/2026: tờ đề giống đề thật ?>
							<?php if ( $es_body ) : ?><div class="es-pv"><?php echo cvc_essay_paper_viewer( $d, cvc_ee_url( (string) ( $d['slug'] ?? $slug ) ), $es_ans ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="es-muted">Bấm vào tờ đề để xem như đề thi thật: khổ A4, có biểu điểm từng câu<?php echo $es_ans ? ', có hướng dẫn chấm' : ''; ?>, in được.</p></div><?php endif; ?>
							<style>.es-pv{display:flex;gap:14px;align-items:center;margin:0 0 16px}.es-pv .cvp-thumb{flex:0 0 auto;width:220px;height:170px}.es-pv .cvp-thumb .cvp-paper{transform:scale(.26)}.es-pv>p{margin:0}@media (max-width:480px){.es-pv{flex-direction:column;align-items:flex-start}.es-pv .cvp-thumb{width:100%;max-width:none}}</style>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( ! $es_ans ) : ?>
						<div class="es-lock" role="note"><b>🔒 <?php echo $es_body ? 'Dàn ý, biểu điểm, file PDF và phòng thi của đề số ' . (int) ( $d['variant'] ?? 0 ) . ' cần Vé kỳ thi hoặc gói ôn thi.' : 'Đề số ' . (int) ( $d['variant'] ?? 0 ) . ' dùng trong phòng thi viết – mở bằng Vé kỳ thi hoặc gói ôn thi.'; ?></b>
							<span>Đề số 1<?php echo $es_free > 1 ? '–' . (int) $es_free : ''; ?> của vị trí này miễn phí trọn vẹn: đề, dàn ý, biểu điểm, PDF và phòng thi có AI chấm. Vé kỳ thi mở cả <?php echo (int) ( $d['position_total'] ?? 10 ); ?> đề của vị trí<?php echo empty( $es_acc['logged_in'] ) ? '; đã có Vé thì đăng nhập để xem' : ''; ?>.</span>
							<a class="es-exam-btn" href="<?php echo esc_url( $es_buy ); ?>">Xem Vé kỳ thi của vị trí này</a>
							<?php if ( empty( $es_acc['logged_in'] ) && function_exists( 'cvc_login_url' ) ) : ?> <a class="pds-link" href="<?php echo esc_url( cvc_login_url( home_url( add_query_arg( array() ) ) ) ); ?>">Đăng nhập</a><?php endif; ?>
						</div>
						<style>.es-lock{display:flex;flex-direction:column;gap:8px;align-items:flex-start;margin:0 0 16px;padding:14px 16px;border:1px dashed #c9a05a;border-radius:12px;background:#fffaf0}.es-lock span{color:#5b4a2a;line-height:1.5}</style>
					<?php endif; ?>
					<?php foreach ( ( $es_body ? $parts : array() ) as $p ) : ?>
						<div class="es-part">
							<h3><?php if ( ! $is_pr ) : ?>Phần <?php echo esc_html( (string) $p['part'] ); ?>. <?php endif; ?><?php echo esc_html( (string) ( $p['name'] ?? '' ) ); ?> <span>(<?php echo esc_html( cvc_essay_pts( $p['points'] ?? 0 ) ); ?>)</span></h3>
							<?php foreach ( (array) ( $p['questions'] ?? array() ) as $q ) : ?>
								<div class="es-q">
									<p class="es-q-text"><b><?php echo esc_html( (string) $q['label'] . ' (' . cvc_essay_pts( $q['points'] ?? 0 ) . ').' ); ?></b> <?php echo nl2br( esc_html( cvc_essay_math( (string) ( '' !== (string) ( $q['material'] ?? '' ) && '' !== (string) ( $q['stem'] ?? '' ) ? $q['stem'] : $q['question'] ) ) ) ); ?></p>
									<?php if ( '' !== (string) ( $q['material'] ?? '' ) && '' !== (string) ( $q['stem'] ?? '' ) ) : // 26/12/2026: lời dẫn + ngữ liệu trong khung (ngữ liệu in 1 lần, như tờ đề) ?>
										<div class="es-mat" style="border-left:3px solid #c9a05a;padding:6px 12px;margin:6px 0 10px;background:#fffaf0;overflow-wrap:anywhere"><?php echo nl2br( esc_html( cvc_essay_math( (string) $q['material'] ) ) ); ?><?php if ( '' !== (string) ( $q['material_source'] ?? '' ) && ! str_ends_with( rtrim( (string) $q['material'] ), rtrim( (string) $q['material_source'] ) ) ) : ?><br><i class="es-muted"><?php echo esc_html( (string) $q['material_source'] ); ?></i><?php endif; ?></div>
									<?php endif; ?>
									<?php if ( ! $is_pr && function_exists( 'cvc_eg_url' ) && ! empty( $q['id'] ) ) : // 22/12/2026 PR2 (thi giảng: không có chấm bài viết) ?>
										<p class="es-write"><a class="pds-link" href="<?php echo esc_url( cvc_eg_url( 0, (string) ( $d['slug'] ?? $slug ), (int) $q['id'] ) ); ?>">✍ Viết bài câu này và nhận chấm theo hướng dẫn chấm (<?php echo (int) cvc_eg_minutes( (float) ( $q['points'] ?? 0 ) ); ?> phút)</a></p>
										<?php if ( function_exists( 'cvc_em_ids' ) && in_array( (int) $q['id'], $em_ids ??= cvc_em_ids(), true ) ) : // 22/12/2026 PR6 ?><p class="es-write"><a class="pds-link" href="<?php echo esc_url( cvc_em_url( (int) $q['id'] ) ); ?>">📑 Xem bài mẫu tốt và bài yếu có chú giải chấm của câu này</a></p><?php endif; ?>
									<?php endif; ?>
									<?php if ( $es_ans ) : ?>
									<details class="es-ans">
										<summary><?php echo $is_pr ? 'Xem hướng dẫn trả lời và biểu điểm gợi ý' : 'Xem dàn ý và biểu điểm gợi ý'; ?></summary>
										<?php if ( ! empty( $q['basis'] ) ) : ?><p class="es-basis"><?php echo $is_pr ? 'Mục phạm vi ôn tập / yêu cầu' : ( ! empty( $syl['framework'] ) ? 'Mục khung ôn tập' : 'Mục đề cương' ); ?>: <?php echo esc_html( (string) $q['basis'] ); ?></p><?php endif; ?>
										<h4><?php echo $is_pr ? 'Hướng dẫn trả lời gợi ý' : 'Dàn ý gợi ý'; ?></h4>
										<?php echo cvc_essay_emph_legend(); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML cố định ?>
										<ol class="es-ol es-emph"><?php foreach ( (array) $q['outline'] as $o ) : ?><li><?php echo cvc_essay_emph( (string) $o ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong hàm ?></li><?php endforeach; ?></ol>
										<h4>Biểu điểm</h4>
										<div class="es-rubwrap"><table class="es-rub es-emph">
											<?php foreach ( (array) $q['rubric'] as $r ) : ?>
												<tr><td><?php echo cvc_essay_emph( (string) $r['criterion'], false ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong hàm ?></td><td class="es-pt"><?php echo esc_html( cvc_essay_pts( $r['points'] ?? 0 ) ); ?></td></tr>
											<?php endforeach; ?>
										</table></div>
									</details>
									<?php else : ?><p class="es-muted">🔒 Dàn ý và biểu điểm câu này mở bằng Vé kỳ thi hoặc gói ôn thi.</p><?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
 					<?php if ( ! empty( $d['notes'] ) ) : ?><p class="es-muted"><?php echo $is_pr ? 'Gợi ý phân bổ thời gian: ' : 'Lưu ý khi làm bài: '; ?><?php echo esc_html( (string) $d['notes'] ); ?></p><?php endif; ?>
				</section>

				<?php if ( $outline ) : ?>
					<section class="pds-box" aria-labelledby="es-dc">
						<h2 id="es-dc"><?php echo $is_pr ? 'Phạm vi ôn tập của vị trí này' : ( ! empty( $syl['framework'] ) ? 'Khung ôn tập của vị trí này' : 'Đề cương ôn tập của vị trí này' ); ?></h2>
						<?php if ( $is_pr ) : ?>
						<p class="es-muted">Chép nguyên văn phụ lục <?php echo esc_html( '' !== $num ? 'Thông báo ' . $num : 'thông báo của Hội đồng' ); ?><?php echo ! empty( $syl['issued_date'] ) ? esc_html( ' ngày ' . $fmt_date( (string) $syl['issued_date'] ) ) : ''; ?>. Thứ tự và độ dài từng mục không thể hiện trọng tâm của đề thi.</p>
						<?php elseif ( ! empty( $syl['sector'] ) ) : ?>
						<p class="es-muted">Khung do Công Viên Chức tổng hợp từ yêu cầu vị trí việc làm (phụ lục thông báo tuyển dụng của Ban quản lý dự án, Trung tâm phát triển quỹ đất) và văn bản pháp luật hiện hành – để định hướng ôn. Khi Hội đồng tuyển dụng công bố tài liệu, nội dung ôn tập, hãy ôn theo tài liệu đó.</p>
						<?php elseif ( ! empty( $syl['framework'] ) ) : ?>
						<p class="es-muted">Hội đồng không ban hành đề cương. Khung do Công Viên Chức biên soạn theo nội dung thi tại <?php echo esc_html( '' !== $num ? 'văn bản số ' . $num : 'thông báo tuyển dụng' ); ?><?php echo ! empty( $syl['issued_date'] ) ? esc_html( ' ngày ' . $fmt_date( (string) $syl['issued_date'] ) ) : ''; ?> và chương trình giáo dục hiện hành – để định hướng ôn.</p>
						<?php else : ?>
						<p class="es-muted">Chép nguyên văn từ <?php echo esc_html( '' !== $num ? 'văn bản số ' . $num : 'đề cương của Hội đồng tuyển dụng' ); ?><?php echo ! empty( $syl['issued_date'] ) ? esc_html( ' ngày ' . $fmt_date( (string) $syl['issued_date'] ) ) : ''; ?>. Đề thi thật có thể hỏi bất kỳ mục nào dưới đây.</p>
						<?php endif; ?>
						<?php
						$names = array();
						foreach ( $bp_parts as $p ) {
							$names[ (string) ( $p['part'] ?? '' ) ] = (string) ( $p['name'] ?? '' );
						}
						foreach ( array( 'I', 'II', 'III' ) as $pk ) :
							if ( empty( $outline[ $pk ] ) ) {
								continue;
							}
							?>
							<details class="es-dc"<?php echo 'I' === $pk ? ' open' : ''; ?>>
								<summary><?php echo $is_pr ? 'Câu ' . ( array_search( $pk, array( 'I', 'II', 'III' ), true ) + 1 ) : 'Phần ' . esc_html( $pk ); ?><?php echo ! empty( $names[ $pk ] ) ? '. ' . esc_html( $names[ $pk ] ) : ''; ?></summary>
								<ul><?php foreach ( (array) $outline[ $pk ] as $it ) : ?><li><?php echo esc_html( (string) $it['text'] ); ?></li><?php endforeach; ?></ul>
							</details>
						<?php endforeach; ?>
						<?php if ( ! empty( $syl['source_url'] ) ) : ?><p class="es-muted"><a href="<?php echo esc_url( (string) $syl['source_url'] ); ?>" target="_blank" rel="noopener nofollow">Xem văn bản gốc ↗</a></p><?php endif; ?>
					</section>
				<?php endif; ?>
			</article>

				<?php if ( $quiz_doc && function_exists( 'cvc_tc_quiz' ) ) { cvc_tc_quiz( $quiz_doc, 'văn bản trong đề cương' ); } ?>
			<aside class="es-side">
				<?php if ( ! $is_pr && function_exists( 'cvc_essay_time_block' ) ) { cvc_essay_time_block( $minutes, $parts ); } // 22/12/2026 PR6 ?>
				<?php if ( ! $is_pr && ! empty( $rec['id'] ) && function_exists( 'cvc_xp_api' ) ) : // 22/12/2026: đề thi viết thí sinh chia sẻ
					$xp_es = (array) ( cvc_xp_api( '/api/recruitments/' . (int) $rec['id'] . '/experiences', array(), 600 )['essay_questions'] ?? array() );
					$xp_go = add_query_arg( 'vong', 'viet', cvc_xp_url( (int) $rec['id'] ) ); ?>
					<section class="pds-box es-xp">
						<?php if ( $xp_es ) : ?>
							<h2>Đề thi viết kỳ này – thí sinh chia sẻ</h2>
							<p class="es-muted">Tái dựng từ trí nhớ thí sinh sau khi thi, không phải đề chính thức.</p>
							<ul><?php foreach ( array_slice( $xp_es, 0, 8 ) as $xq ) : ?><li><?php if ( ! empty( $xq['part'] ) ) : ?><b><?php echo esc_html( (string) $xq['part'] . ( ! empty( $xq['points'] ) ? ' · ' . cvc_essay_pts( $xq['points'] ) : '' ) ); ?>:</b> <?php endif; ?><?php echo esc_html( wp_trim_words( (string) $xq['text'], 40, '…' ) ); ?> <small class="es-muted"><?php echo esc_html( trim( (string) $xq['confidence'] . ' · ' . (string) $xq['by'], ' ·' ) ); ?></small></li><?php endforeach; ?></ul>
							<p><a class="pds-link" href="<?php echo esc_url( $xp_go ); ?>">Bạn cũng đã thi? Bổ sung câu bạn nhớ</a></p>
						<?php else : ?>
							<h2>Đã thi viết kỳ này?</h2>
							<p>Ghi lại đề bạn nhớ trong 3 phút: tên bạn được ghi danh trên bảng tôn vinh người đóng góp, và người thi sau ôn đúng trọng tâm hơn.</p>
							<p><a class="pds-link" href="<?php echo esc_url( $xp_go ); ?>">Chia sẻ đề thi viết đã ra</a></p>
						<?php endif; ?>
					</section>
				<?php endif; ?>
				<?php if ( $is_pr ) : ?><section class="pds-box"><h2>Ôn có kế hoạch</h2><p><a class="pds-link" href="<?php echo esc_url( ( '' !== $rec_url ? $rec_url : home_url( '/' ) ) . '#danh-muc-on-tap' ); ?>">Kế hoạch ôn thi giảng 4 chặng và phạm vi từng vị trí</a><?php if ( function_exists( 'cvc_tp_url' ) ) : ?> · <a class="pds-link" href="<?php echo esc_url( cvc_tp_url() ); ?>">Phòng tập giảng</a><?php endif; ?></p></section>
				<?php elseif ( function_exists( 'cvc_roadmap_url' ) ) : ?><section class="pds-box"><h2>Ôn có kế hoạch</h2><p><a class="pds-link" href="<?php echo esc_url( cvc_roadmap_url() ); ?>">Lộ trình 21 ngày ôn thi viết</a> · <a class="pds-link" href="<?php echo esc_url( cvc_em_url() ); ?>">Bài mẫu có chú giải</a></p></section><?php endif; ?>
				<?php if ( $rec ) : ?>
					<section class="pds-box">
						<h2>Kỳ tuyển dụng</h2>
						<p><a class="pds-link" href="<?php echo esc_url( $rec_url ); ?>"><?php echo esc_html( (string) ( $rec['title'] ?? '' ) ); ?></a></p>
						<ul class="es-kv">
							<?php if ( ! empty( $rec['agency'] ) ) : ?><li><span>Đơn vị</span><b><?php echo esc_html( (string) $rec['agency'] ); ?></b></li><?php endif; ?>
							<?php if ( ! empty( $rec['deadline'] ) ) : ?><li><span>Hạn nộp phiếu</span><b><?php echo esc_html( $fmt_date( (string) $rec['deadline'] ) ); ?></b></li><?php endif; ?>
							<?php if ( 'kiem_tra_phieu' === ( $syl['round_1'] ?? '' ) ) : ?><li><span>Vòng 1</span><b>Kiểm tra Phiếu đăng ký (không thi)</b></li><?php endif; ?>
							<?php if ( '' !== $part_txt ) : ?><li><span><?php echo 'kiem_tra_phieu' === ( $syl['round_1'] ?? '' ) ? 'Vòng 2' : 'Bài thi'; ?></span><b><?php echo $is_pr ? 'Thực hành giảng dạy' . ( $pr_teach ? ' tối đa ' . (int) $pr_teach . ' phút' : '' ) : 'Thi viết tự luận' . ( $minutes ? ' ' . (int) $minutes . ' phút' : '' ); ?></b></li><?php endif; ?>
							<?php if ( ! empty( $syl['pass_rule'] ) ) : ?><li><span>Điểm đạt</span><b><?php echo esc_html( (string) $syl['pass_rule'] ); ?></b></li><?php endif; ?>
						</ul>
						<p><a class="pds-btn" href="<?php echo esc_url( $rec_url . '#danh-muc-on-tap' ); ?>">Xem tin và kế hoạch ôn</a></p>
					</section>
				<?php endif; ?>

				<?php if ( $docs ) : ?>
					<section class="pds-box">
						<h2>Văn bản cần đọc</h2>
						<ul class="es-docs">
							<?php foreach ( $docs as $doc ) : ?>
								<li><?php if ( ! empty( $doc['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_legal_document_url( (string) $doc['slug'] ) ); ?>"><b><?php echo esc_html( (string) $doc['number'] ); ?></b></a><?php else : ?><b><?php echo esc_html( (string) $doc['number'] ); ?></b> <small>(chưa có toàn văn)</small><?php endif; ?><br><small><?php echo esc_html( mb_strimwidth( (string) $doc['title'], 0, 120, '…' ) ); ?></small></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $tc['topics'] ) ) : ?>
					<section class="pds-box">
						<h2>Ôn phần tình huống sư phạm</h2>
						<ul class="es-links"><?php foreach ( array_slice( (array) $tc['topics'], 0, 6 ) as $t ) : ?><li><a href="<?php echo esc_url( cvc_tc_url( $tc_slug, (string) $t['slug'] ) ); ?>"><?php echo esc_html( (string) $t['name'] ); ?></a></li><?php endforeach; ?></ul>
						<p><a class="pds-link" href="<?php echo esc_url( cvc_tc_url( $tc_slug ) ); ?>">Tất cả <?php echo (int) ( $tc['count'] ?? 0 ); ?> tình huống ›</a></p>
					</section>
				<?php endif; ?>
				<?php if ( ! empty( $tc['frameworks'] ) ) : ?>
					<section class="pds-box">
						<h2>Khung trả lời phần nghiệp vụ</h2>
						<ul class="es-links"><?php foreach ( (array) $tc['frameworks'] as $f ) : ?><li><a href="<?php echo esc_url( cvc_fw_url( (string) $f['slug'] ) ); ?>"><?php echo esc_html( (string) preg_replace( '/^Khung trả lời:?\s*/u', '', (string) $f['title'] ) ); ?></a></li><?php endforeach; ?></ul>
					</section>
				<?php endif; ?>
				<?php if ( function_exists( 'cvc_gr_url' ) ) : // 22/12/2026 ?>
					<section class="pds-box">
						<h2>Yêu cầu cần đạt theo lớp</h2>
						<p class="es-muted">Mục tiêu kế hoạch bài dạy phải bám đúng yêu cầu cần đạt của lớp. Tra nguyên văn từng môn, lớp 1–9.</p>
						<p><a class="pds-link" href="<?php echo esc_url( cvc_gr_url() ); ?>">Tra yêu cầu cần đạt ›</a></p>
					</section>
				<?php endif; ?>
				<?php if ( $same ) : ?>
					<section class="pds-box">
						<h2>Cùng vị trí, kỳ khác</h2>
						<ul class="es-links"><?php foreach ( $same as $s ) : ?><li><a href="<?php echo esc_url( cvc_essay_set_url( (string) $s['slug'] ) ); ?>"><?php echo esc_html( (string) $s['seo_title'] ); ?></a></li><?php endforeach; ?></ul>
					</section>
				<?php endif; ?>

				<?php if ( $siblings ) : ?>
					<section class="pds-box">
						<h2>Đề khác cùng kỳ thi</h2>
						<ul class="es-links"><?php foreach ( $siblings as $s ) : ?><li><a href="<?php echo esc_url( cvc_essay_set_url( (string) $s['slug'] ) ); ?>"><?php echo esc_html( mb_strtoupper( mb_substr( (string) $s['position_label'], 0, 1 ) ) . mb_substr( (string) $s['position_label'], 1 ) ); ?></a></li><?php endforeach; ?></ul>
					</section>
				<?php endif; ?>
			</aside>
		</div>
	</div>
</main>
<style>
.es-head{padding:22px 24px;border-radius:18px;background:linear-gradient(110deg,#0f2a4a,#173c66 65%,#1d4a78);color:#fff;margin-bottom:16px}
.es-head h1{margin:0 0 8px;font-size:28px;line-height:1.25;text-wrap:balance;color:#fff}
.es-head .pds-eyebrow{color:#e5c58b}
.es-lead{margin:0 0 12px;color:#dbe4ef;font-size:16.5px;line-height:1.55;max-width:70ch}
.es-nums{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin:2px 0 14px}
.es-nums-l{font:700 13px/1 Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#e5c58b}
.es-nums ol{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:8px}
.es-num{position:relative;display:inline-grid;place-items:center;width:40px;height:40px;border-radius:50%;border:1.5px solid #c9a05acc;background:#ffffff12;color:#fff;font:700 16px/1 Georgia,"Times New Roman",serif;font-variant-numeric:tabular-nums;text-decoration:none;transition:background .15s,color .15s,transform .15s}
a.es-num:hover,a.es-num:focus-visible{background:#e5c58b;color:#0f2a4a;border-color:#e5c58b;transform:translateY(-1px);outline:none;box-shadow:0 0 0 3px #e5c58b55}
.es-num.is-cur{background:linear-gradient(145deg,#f0cf91,#c9a05a);color:#0f2a4a;border-color:#f0cf91;box-shadow:0 2px 8px #0006}
.es-num.is-room::after,.es-dot{content:"";position:absolute;right:-1px;top:-1px;width:10px;height:10px;border-radius:50%;background:#7fc4a0;border:2px solid #173c66}
.es-dot{position:relative;display:inline-block;right:auto;top:1px;margin-right:2px}
.es-nums-note{font-size:13px;color:#dbe4ef}
@media (max-width:600px){.es-num{width:36px;height:36px;font-size:15px}.es-nums ol{gap:6px}}
@media (prefers-reduced-motion:reduce){.es-num{transition:none}a.es-num:hover{transform:none}}
.es-facts{list-style:none;margin:0 0 12px;padding:0;display:flex;flex-wrap:wrap;gap:8px}
.es-facts li{display:flex;flex-direction:column;padding:8px 12px;border:1px solid #c9a05a88;border-radius:12px;background:#ffffff10;min-width:0}
.es-facts b{color:#f0cf91;font-size:16px}.es-facts span{font-size:13.5px;color:#dbe4ef}
.es-note{margin:0;padding:10px 12px;border-radius:10px;background:#ffffff14;color:#eef3f9;font-size:15px;line-height:1.5}
.es-cols{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:16px;align-items:start}
.es-side{display:flex;flex-direction:column;gap:0;min-width:0}
.es-paper{font-size:17px;line-height:1.65}
.es-part h3{margin:18px 0 8px;font-size:19px;color:#0f2a4a}
.es-part h3 span{font-weight:400;color:#55657a;font-size:16px}
.es-q{margin:0 0 16px}
.es-q-text{margin:0 0 8px}
.es-ans{border:1px solid #e3d6b8;border-radius:10px;background:#fbf7ee;padding:6px 12px}
.es-ans summary{cursor:pointer;color:#14365a;font-weight:700;font-family:Arial,sans-serif;font-size:14.5px;padding:4px 0}
.es-ans h4{margin:10px 0 4px;font-size:15.5px;color:#0f2a4a}
.es-ans ul,.es-dc ul{margin:0;padding-left:20px}
.es-ans li,.es-dc li{margin:4px 0;line-height:1.55}
.es-basis{margin:6px 0 0;color:#55657a;font-size:14.5px}
.es-rubwrap{overflow-x:auto}
.es-rub{border-collapse:collapse;width:100%;font-size:15px}
.es-rub td{border-top:1px solid #e3d6b8;padding:6px;vertical-align:top}
.es-pt{white-space:nowrap;text-align:right;font-variant-numeric:tabular-nums;font-weight:700}
.es-muted{color:#55657a;font-size:15px}
.es-dc{border-top:1px solid #efe6d2;padding:8px 0}
.es-dc summary{cursor:pointer;font-weight:700;color:#0f2a4a}
.es-kv{list-style:none;margin:0 0 12px;padding:0;display:grid;gap:8px}
.es-kv li{display:flex;flex-direction:column}.es-kv span{font-size:13px;color:#55657a}
.es-docs,.es-links{margin:0;padding-left:18px}
.es-docs li,.es-links li{margin:6px 0;line-height:1.45}
.es-links a,.es-docs a{color:#14365a}
.es-ans summary:focus-visible,.es-dc summary:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
@media (max-width:900px){.es-cols{grid-template-columns:1fr}}
@media (max-width:600px){.es-head{padding:16px}.es-head h1{font-size:22px}.es-paper{font-size:16px}}
@media print{.es-side,.es-head .es-note,.cvc-breadcrumbs{display:none}.es-ans{display:none}}
</style>
<?php
get_footer();
