<?php
/**
 * Trang ngành công chức trung ương (10/12/2026): /tuyen-dung-hai-quan/, /tuyen-dung-thue/.
 * Dữ liệu thật từ /api/career/sector (tin khớp tên tin / cơ quan / ngạch; văn bản + câu hỏi theo hồ sơ nghề).
 * Không có tin đang mở -> nói thẳng, không lấp bằng dữ liệu mẫu. Kế hoạch / chỉ tiêu chỉ đưa khi có văn bản gốc.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_sector_pages(): array {
	$y = function_exists( 'cvc_rec_year' ) ? cvc_rec_year() : (int) wp_date( 'Y' );

	return array(
		'hai-quan' => array(
			'path'    => 'tuyen-dung-hai-quan',
			'name'    => 'Hải quan',
			'h1'      => 'Tuyển dụng công chức Hải quan',
			'title'   => 'Tuyển dụng công chức Hải quan ' . $y . ': thông báo, thi tuyển, ôn thi',
			'desc'    => 'Tuyển dụng công chức Hải quan ' . $y . ': thông báo tuyển dụng từ cổng customs.gov.vn, Bộ Tài chính, cách thi tuyển công chức và câu hỏi ôn Luật Hải quan có đáp án, căn cứ.',
			'lead'    => 'Thông báo tuyển dụng công chức, lao động hợp đồng của Cục Hải quan và các Chi cục Hải quan khu vực, lấy trực tiếp từ cổng customs.gov.vn và Bộ Tài chính; kèm câu hỏi ôn Luật Hải quan theo từng Điều.',
			'source'  => 'customs.gov.vn (mục Thông báo) và mof.gov.vn',
			'blog'    => 'hải quan',
			'law'     => 'Luật Hải quan số 54/2014/QH13, theo văn bản hợp nhất số 156/VBHN-VPQH ngày 28/9/2026. Các sửa đổi tại Luật số 11/2026/QH16 có hiệu lực từ 01/3/2027 – khi ôn cho kỳ thi trước ngày này, đối chiếu chú thích sửa đổi trong văn bản.',
			'other'   => 'thue',
		),
		'thue'     => array(
			'path'    => 'tuyen-dung-thue',
			'name'    => 'Thuế',
			'h1'      => 'Tuyển dụng công chức Thuế',
			'title'   => 'Tuyển dụng công chức Thuế ' . $y . ': thông báo, thi tuyển, ôn thi',
			'desc'    => 'Tuyển dụng công chức Thuế ' . $y . ': thông báo tuyển dụng của Cục Thuế, Thuế tỉnh, Bộ Tài chính, cách thi tuyển công chức và câu hỏi ôn Luật Quản lý thuế 2025 có đáp án, căn cứ.',
			'lead'    => 'Thông báo tuyển dụng công chức của Cục Thuế, Thuế tỉnh, thành phố và Bộ Tài chính, lấy từ nguồn chính thức; kèm câu hỏi ôn Luật Quản lý thuế số 108/2025/QH15 theo từng Điều.',
			'source'  => 'gdt.gov.vn và mof.gov.vn',
			'blog'    => 'thuế',
			'law'     => 'Luật Quản lý thuế số 108/2025/QH15, hiệu lực từ 01/7/2026 (một số quy định từ 01/01/2026); Luật Quản lý thuế 2019 hết hiệu lực từ ngày này.',
			'other'   => 'hai-quan',
		),
	);
}

function cvc_sector_url( string $key ): string {
	$p = cvc_sector_pages()[ $key ] ?? null;

	return $p ? home_url( '/' . $p['path'] . '/' ) : home_url( '/tuyen-dung/' );
}

function cvc_sector_render( string $key ): void {
	$cfg = cvc_sector_pages()[ $key ];
	$res = cvc_ci_api( '/api/career/sector', array( 'key' => $key ), null, 15, 900 );
	$d   = ! empty( $res['ok'] ) ? (array) ( $res['data']['data'] ?? array() ) : array();
	$open = (array) ( $d['open'] ?? array() );
	$past = (array) ( $d['past'] ?? array() );
	$min  = (array) ( $d['ministry'] ?? array() );
	$docs = (array) ( $d['documents'] ?? array() );
	$n    = static fn ( $v ): string => number_format_i18n( (int) $v );
	$date = static fn ( ?string $s ): string => $s ? wp_date( 'd/m/Y', strtotime( $s ) ) : 'chưa rõ';
	$name = $cfg['name'];
	$cc   = cvc_rec_preset_url( 'cong-chuc' );
	global $wpdb;
	$ids   = get_transient( 'cvc_sector_posts_' . $key );
	if ( ! is_array( $ids ) ) {
		$like = '%' . $wpdb->esc_like( 'công chức ' . ( 'thuế' === $cfg['blog'] ? 'thuế' : $cfg['blog'] ) ) . '%';
		$alt  = '%' . $wpdb->esc_like( ( 'thuế' === $cfg['blog'] ? 'ngành thuế' : $cfg['blog'] . ' tuyển dụng' ) ) . '%';
		$ids  = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND (post_title LIKE %s OR post_title LIKE %s) ORDER BY post_date DESC LIMIT 6", $like, $alt ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		set_transient( 'cvc_sector_posts_' . $key, $ids, HOUR_IN_SECONDS );
	}
	$posts = $ids ? get_posts( array( 'post__in' => $ids, 'orderby' => 'post__in', 'posts_per_page' => 6, 'no_found_rows' => true ) ) : array();
	if ( function_exists( 'cvc_track_css' ) ) {
		cvc_track_css();
	}
	$item = static function ( array $r, bool $is_open ) use ( $date ): void {
		?>
		<li>
			<a href="<?php echo esc_url( cvc_recruitment_url( (string) $r['slug'] ) ); ?>"><b><?php echo esc_html( (string) $r['title'] ); ?></b></a>
			<small><?php echo esc_html( implode( ' · ', array_filter( array( (string) ( $r['province'] ?? '' ), $is_open ? 'Hạn nộp: ' . $date( $r['deadline'] ?? null ) : ( ! empty( $r['deadline'] ) ? 'Hết hạn ' . $date( $r['deadline'] ) : 'Đã đóng' ), ! empty( $r['positions'] ) ? (int) $r['positions'] . ' chỉ tiêu' : '' ) ) ) ); ?></small>
		</li>
		<?php
	};
	?>
	<style>
	.cvc-sec-list{margin:0;padding:0;list-style:none;display:grid;gap:8px}
	.cvc-sec-list li{padding:10px 12px;border:1px solid #e3e8ef;border-radius:10px}
	.cvc-sec-list a{color:#123a63;text-decoration:none}.cvc-sec-list a:hover b{text-decoration:underline}.cvc-sec-list small{display:block;color:#5c6b7a;margin-top:2px}
	.cvc-sec-empty{padding:14px 16px;border:1px dashed #c9d6e3;border-radius:12px;background:#f8fafc;color:#33475b}
	.cvc-sec-note{font-size:14px;color:#5c6b7a}
	.cvc-trk-qlist{margin:0 0 10px;padding:0;list-style:none;display:grid;gap:8px}
	.cvc-trk-qlist li{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border:1px solid #e3e8ef;border-radius:10px}
	.cvc-trk-qlist li>span{min-width:0}.cvc-trk-qlist b{color:#123a63}.cvc-trk-qlist small{display:block;color:#5c6b7a}
	.cvc-trk-qlist .go{flex:none;font-weight:bold;color:#1767aa;white-space:nowrap}
	@media (max-width:600px){.cvc-trk-qlist li{flex-direction:column;align-items:flex-start}}
	.cvc-trk-faq details{border-top:1px solid #e3e8ef;padding:10px 0}.cvc-trk-faq summary{cursor:pointer;font-weight:bold;color:#123a63}.cvc-trk-faq details p{margin:8px 0 0}
	</style>
	<main id="main" class="ec" data-kind="sector">
		<section class="ec-hero">
			<div class="ec-wrap">
				<?php cvc_render_breadcrumbs( array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Tuyển dụng công chức', 'url' => $cc ), array( 'label' => $cfg['h1'] ) ) ); ?>
				<div class="ec-hero-row">
					<div>
						<div class="ec-eyebrow"><i class="ec-dot"></i><?php echo esc_html( 'Công chức ngành ' . $name . ' · Bộ Tài chính' ); ?></div>
						<h1><?php echo esc_html( $cfg['h1'] ); ?></h1>
						<p><?php echo esc_html( $cfg['lead'] ); ?></p>
						<div class="ec-hero-actions">
							<a class="ec-btn is-primary" href="#tin-tuyen-dung">Xem thông báo tuyển dụng</a>
							<a class="ec-btn" href="#on-thi">✎ <?php echo esc_html( 'Ôn thi công chức ' . $name ); ?></a>
						</div>
					</div>
					<div class="ec-hero-stat"><small>TIN ĐANG NHẬN HỒ SƠ</small><strong><?php echo esc_html( $n( count( $open ) ) ); ?></strong><span><?php echo esc_html( ! empty( $d['questions_total'] ) ? $n( $d['questions_total'] ) . ' câu hỏi ôn luật ngành có đáp án' : 'Theo dõi trực tiếp ' . $cfg['source'] ); ?></span></div>
				</div>
			</div>
		</section>

		<div class="ec-wrap ec-main">
			<section class="cvc-trk-sec" id="tin-tuyen-dung" aria-labelledby="sec-open-h">
				<h2 id="sec-open-h"><?php echo esc_html( 'Thông báo tuyển dụng ' . $name . ' đang nhận hồ sơ' ); ?></h2>
				<?php if ( $open ) : ?>
					<ul class="cvc-sec-list"><?php foreach ( $open as $r ) { $item( (array) $r, true ); } ?></ul>
				<?php else : ?>
					<p class="cvc-sec-empty"><?php echo esc_html( 'Hiện chưa có thông báo tuyển dụng ngành ' . $name . ' còn hạn nộp hồ sơ. Công Viên Chức theo dõi trực tiếp ' . $cfg['source'] . '; thông báo mới sẽ hiện ở đây kèm hạn nộp, chỉ tiêu và văn bản gốc.' ); ?></p>
				<?php endif; ?>
				<?php if ( $past ) : ?>
					<h3><?php echo esc_html( 'Thông báo ' . $name . ' đã đóng' ); ?></h3>
					<ul class="cvc-sec-list"><?php foreach ( $past as $r ) { $item( (array) $r, false ); } ?></ul>
				<?php endif; ?>
			</section>

			<?php if ( $min ) : ?>
				<section class="cvc-trk-sec" aria-labelledby="sec-btc-h">
					<h2 id="sec-btc-h">Tuyển dụng công chức Bộ Tài chính</h2>
					<p>Cục Hải quan và Cục Thuế trực thuộc Bộ Tài chính. Một số đợt tuyển dụng do Bộ tổ chức chung – xem danh sách vị trí trong từng thông báo.</p>
					<ul class="cvc-sec-list"><?php foreach ( $min as $r ) { $item( (array) $r, ! empty( $r['open'] ) ); } ?></ul>
				</section>
			<?php endif; ?>

			<section class="cvc-trk-sec" id="on-thi" aria-labelledby="sec-study-h">
				<h2 id="sec-study-h"><?php echo esc_html( 'Ôn thi công chức ' . $name ); ?></h2>
				<p><?php echo esc_html( 'Vòng 1 thi tuyển công chức là trắc nghiệm trên máy tính 60 câu trong 60 phút, trả lời đúng từ 50% số câu thì vào vòng 2 (Điều 9 Nghị định 170/2025/NĐ-CP); vòng 2 thi chuyên môn theo vị trí, hình thức ghi trong thông báo của cơ quan tuyển dụng.' ); ?> <a href="<?php echo esc_url( cvc_legal_document_url( '1702025nd-cp-2025' ) ); ?>">Xem văn bản</a></p>
				<?php if ( $docs ) : ?>
					<ul class="cvc-trk-qlist">
						<?php foreach ( $docs as $doc ) : ?>
							<li><span><b><?php echo esc_html( (string) $doc['number'] ); ?></b> · <?php echo esc_html( wp_trim_words( (string) $doc['title'], 14, '…' ) ); ?><small><?php echo esc_html( (int) $doc['articles'] . ' điều' . ( ! empty( $doc['questions'] ) ? ' · ' . $n( $doc['questions'] ) . ' câu hỏi có đáp án' : ' · câu hỏi đang được biên soạn' ) ); ?> · <a href="<?php echo esc_url( cvc_legal_document_url( (string) $doc['slug'] ) ); ?>">văn bản gốc</a></small></span><?php if ( ! empty( $doc['questions'] ) ) : ?><a class="go" href="<?php echo esc_url( cvc_question_bank_url( array( 'van-ban' => (int) $doc['id'] ) ) ); ?>" data-cvc-go="sec-q-doc">Ôn câu hỏi →</a><?php endif; ?></li>
						<?php endforeach; ?>
					</ul>
					<p class="cvc-sec-note"><?php echo esc_html( $cfg['law'] ); ?></p>
				<?php endif; ?>
				<div class="cvc-trk-links">
					<a href="<?php echo esc_url( home_url( '/on-thi-trac-nghiem-cong-chuc/' ) ); ?>">Ôn thi trắc nghiệm công chức</a>
					<a href="<?php echo esc_url( home_url( '/luyen-thi-trac-nghiem-cong-chuc/' ) ); ?>">Luyện thi trắc nghiệm công chức</a>
					<a href="<?php echo esc_url( home_url( '/thi-thu-trac-nghiem-cong-chuc/' ) ); ?>">Thi thử trắc nghiệm công chức</a>
					<a href="<?php echo esc_url( home_url( '/tai-lieu/cong-chuc/' ) ); ?>">Tài liệu ôn thi công chức</a>
				</div>
			</section>

			<?php if ( $posts ) : ?>
				<section class="cvc-trk-sec" aria-labelledby="sec-blog-h">
					<h2 id="sec-blog-h"><?php echo esc_html( 'Bài viết về thi công chức ' . $name ); ?></h2>
					<ul class="cvc-sec-list"><?php foreach ( $posts as $p ) : ?><li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><b><?php echo esc_html( get_the_title( $p ) ); ?></b></a></li><?php endforeach; ?></ul>
				</section>
			<?php endif; ?>

			<section class="cvc-trk-sec cvc-trk-faq" aria-labelledby="sec-faq-h">
				<h2 id="sec-faq-h">Câu hỏi thường gặp</h2>
				<details><summary><?php echo esc_html( 'Thông báo tuyển dụng ' . $name . ' lấy từ đâu?' ); ?></summary><p><?php echo esc_html( 'Từ cổng thông tin chính thức: ' . $cfg['source'] . '. Mỗi tin trên Công Viên Chức dẫn link về thông báo gốc; chỉ tiêu, hạn nộp và lịch thi luôn đối chiếu với văn bản của cơ quan tuyển dụng.' ); ?></p></details>
				<details><summary><?php echo esc_html( 'Thi công chức ' . $name . ' có mấy vòng?' ); ?></summary><p>Thi tuyển công chức gồm 2 vòng. Vòng 1 trắc nghiệm trên máy tính 60 câu trong 60 phút, đúng từ 50% số câu thì vào vòng 2; vòng 2 thi chuyên môn, nghiệp vụ theo vị trí việc làm (Điều 9 Nghị định 170/2025/NĐ-CP). Hình thức, nội dung cụ thể từng đợt ghi trong thông báo tuyển dụng.</p></details>
				<details><summary><?php echo esc_html( 'Ôn luật nào cho công chức ' . $name . '?' ); ?></summary><p><?php echo esc_html( 'Phần chuyên ngành: ' . $cfg['law'] . ' Phần kiến thức chung theo danh mục trong thông báo của từng đợt.' ); ?></p></details>
			</section>

			<section class="cvc-trk-sec" aria-labelledby="sec-more-h">
				<h2 id="sec-more-h">Xem thêm</h2>
				<div class="cvc-trk-links">
					<a href="<?php echo esc_url( cvc_sector_url( (string) $cfg['other'] ) ); ?>"><?php echo esc_html( cvc_sector_pages()[ $cfg['other'] ]['h1'] ); ?></a>
					<a href="<?php echo esc_url( $cc ); ?>">Tuyển dụng công chức</a>
					<a href="<?php echo esc_url( home_url( '/on-thi-cong-chuc/' ) ); ?>">Ôn thi công chức</a>
				</div>
			</section>
		</div>
	</main>
	<?php
}
