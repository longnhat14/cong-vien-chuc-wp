<?php
/**
 * Ôn thi / Luyện thi / Thi thử theo loại công chức – viên chức (10/12/2026, claude/ke-hoach-on-luyen-thi-thu-theo-loai.md).
 *
 *   /on-thi-vien-chuc/                    trang tổng quan (cấu trúc kỳ thi, lộ trình, văn bản cần nắm, đề tiêu biểu, FAQ)
 *   /luyen-thi-trac-nghiem-vien-chuc/     toàn bộ danh sách đề, chế độ luyện tập (xem đáp án ngay)
 *   /thi-thu-trac-nghiem-vien-chuc/       danh sách đề chế độ thi thật + quy chế + bảng xếp hạng thi thử tuần / tháng
 * (tương tự công chức). Trang ôn thi giáo viên / y tế giữ nguyên dạng danh sách.
 *
 * @package CongVienChuc
 */

defined( 'ABSPATH' ) || exit;

/** Cấu hình 2 trang danh sách (luyện thi / thi thử) của mỗi loại. */
function cvc_track_modes(): array {
	return array(
		'vien-chuc' => array(
			'noun' => 'viên chức',
			'api'  => 'public',
			'nd'   => array( 'num' => 'Nghị định 259/2026/NĐ-CP', 'art' => 'Điều 11', 'slug' => 'nghi-dinh-so-2592026nd-cp-ngay-3062026-cua-chinh-phu' ),
			'docs_url' => '/tai-lieu/vien-chuc/',
			'on-tap'   => array(
				'path'  => 'luyen-thi-trac-nghiem-vien-chuc',
				'label' => 'Luyện thi trắc nghiệm viên chức',
				'title' => 'Luyện thi trắc nghiệm viên chức 2026: đề có đáp án, giải thích',
				'desc'  => 'Luyện thi trắc nghiệm viên chức miễn phí: đề theo Luật Viên chức, Nghị định 259/2026, kiến thức chung và chuyên ngành; xem đáp án, giải thích và căn cứ pháp luật ngay sau mỗi câu.',
				'lead'  => 'Toàn bộ đề trắc nghiệm viên chức: đề riêng theo tin tuyển dụng đang nhận hồ sơ, đề theo văn bản và đề tổng hợp. Trả lời xong mỗi câu là thấy đáp án, giải thích và căn cứ. Không tính giờ.',
			),
			'thi-that' => array(
				'path'  => 'thi-thu-trac-nghiem-vien-chuc',
				'label' => 'Thi thử trắc nghiệm viên chức',
				'title' => 'Thi thử trắc nghiệm viên chức 2026: tính giờ như thi thật',
				'desc'  => 'Thi thử trắc nghiệm viên chức tính giờ như phòng thi vòng 1, chấm điểm khi nộp bài, xem đáp án và giải thích từng câu, xếp hạng thí sinh theo tuần và tháng.',
				'lead'  => 'Làm đề viên chức tính giờ như phòng thi, thời gian do máy chủ kiểm soát. Nộp bài là có điểm, đáp án và giải thích; điểm được xếp hạng theo tuần và tháng.',
			),
		),
		'cong-chuc' => array(
			'noun' => 'công chức',
			'api'  => 'civil',
			'nd'   => array( 'num' => 'Nghị định 170/2025/NĐ-CP', 'art' => 'Điều 9', 'slug' => '1702025nd-cp-2025' ),
			'docs_url' => '/tai-lieu/cong-chuc/',
			'on-tap'   => array(
				'path'  => 'luyen-thi-trac-nghiem-cong-chuc',
				'label' => 'Luyện thi trắc nghiệm công chức',
				'title' => 'Luyện thi trắc nghiệm công chức 2026: đề có đáp án, giải thích',
				'desc'  => 'Luyện thi trắc nghiệm công chức miễn phí: đề kiến thức chung, quản lý hành chính nhà nước, Luật Cán bộ, công chức theo Nghị định 170/2025; xem đáp án, giải thích và căn cứ ngay sau mỗi câu.',
				'lead'  => 'Toàn bộ đề trắc nghiệm công chức: đề riêng theo tin tuyển dụng đang nhận hồ sơ, đề kiến thức chung và theo văn bản. Trả lời xong mỗi câu là thấy đáp án, giải thích và căn cứ. Không tính giờ.',
			),
			'thi-that' => array(
				'path'  => 'thi-thu-trac-nghiem-cong-chuc',
				'label' => 'Thi thử trắc nghiệm công chức',
				'title' => 'Thi thử trắc nghiệm công chức 2026: tính giờ như thi thật',
				'desc'  => 'Thi thử trắc nghiệm công chức tính giờ như phòng thi vòng 1, chấm điểm khi nộp bài, xem đáp án và giải thích từng câu, xếp hạng thí sinh theo tuần và tháng.',
				'lead'  => 'Làm đề công chức tính giờ như phòng thi, thời gian do máy chủ kiểm soát. Nộp bài là có điểm, đáp án và giải thích; điểm được xếp hạng theo tuần và tháng.',
			),
		),
	);
}

/** Loại có trang tổng quan + 2 trang danh sách riêng. */
function cvc_track_has_modes( string $track ): bool {
	return isset( cvc_track_modes()[ $track ] );
}

/** URL trang danh sách theo chế độ (null nếu loại không có trang riêng cho chế độ đó). */
function cvc_cat_track_list_url( string $track, string $mode, int $page = 1 ): ?string {
	$m = cvc_track_modes()[ $track ][ $mode ] ?? null;

	return $m ? home_url( '/' . $m['path'] . '/' . ( $page > 1 ? 'page/' . $page . '/' : '' ) ) : null;
}

/** Thanh chuyển Ôn thi · Luyện thi · Thi thử của cùng loại. */
function cvc_track_tabs( string $track, string $active ): void {
	$tm = cvc_track_modes()[ $track ] ?? null;
	if ( ! $tm ) {
		return;
	}
	$tabs = array(
		'overview'  => array( 'Ôn thi ' . $tm['noun'], cvc_cat_track_url( $track ) ),
		'questions' => array( 'Ôn thi trắc nghiệm ' . $tm['noun'], home_url( '/on-thi-trac-nghiem-' . $track . '/' ) ), // 10/12/2026
		'on-tap'    => array( $tm['on-tap']['label'], cvc_cat_track_list_url( $track, 'on-tap' ) ),
		'thi-that' => array( $tm['thi-that']['label'], cvc_cat_track_list_url( $track, 'thi-that' ) ),
	);
	echo '<nav class="cvc-trk-tabs" aria-label="' . esc_attr( 'Ôn thi ' . $tm['noun'] ) . '">';
	foreach ( $tabs as $k => $t ) {
		$on = $k === $active;
		echo '<a href="' . esc_url( (string) $t[1] ) . '"' . ( $on ? ' class="is-on" aria-current="page"' : '' ) . ' data-cvc-go="trk-tab">' . esc_html( $t[0] ) . '</a>';
	}
	echo '</nav>';
}

function cvc_track_css(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style id="cvc-trk-css">
	.cvc-trk-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:14px 0 4px}
	.cvc-trk-tabs a{padding:8px 14px;border:1px solid #cbd6d2;border-radius:999px;background:#fff;color:#14263b;font-weight:bold;font-size:14.5px;text-decoration:none}
	.cvc-trk-tabs a.is-on{background:#123a63;border-color:#123a63;color:#fff}
	.cvc-trk-sec{margin:22px 0;padding:20px 22px;border:1px solid #dfe4ea;border-radius:14px;background:#fff}
	.cvc-trk-sec h2{margin:0 0 6px;font-size:22px;color:#123a63}
	.cvc-trk-sec>p{margin:0 0 12px;color:#4a5a6b}
	.cvc-trk-steps{margin:0;padding:0;list-style:none;display:grid;grid-template-columns:repeat(4,1fr);gap:12px;counter-reset:s}
	.cvc-trk-steps li{counter-increment:s;padding:14px;border:1px solid #e3e8ef;border-radius:12px;background:#f8fafc}
	.cvc-trk-steps li:before{content:counter(s);display:inline-grid;place-items:center;width:26px;height:26px;border-radius:50%;background:#123a63;color:#fff;font-weight:bold;font-size:14px;margin-bottom:6px}
	.cvc-trk-steps b{display:block;color:#0a1d33;margin-bottom:4px}.cvc-trk-steps span{display:block;font-size:14.5px;color:#4a5a6b}
	.cvc-trk-steps a{display:inline-block;margin-top:6px;font-weight:bold;color:#1767aa;text-decoration:underline;text-underline-offset:3px;font-size:14.5px}
	.cvc-trk-docs{margin:0;padding:0;list-style:none;display:grid;grid-template-columns:repeat(2,1fr);gap:8px}
	.cvc-trk-docs a{display:block;padding:10px 12px;border:1px solid #e3e8ef;border-radius:10px;color:#14263b;text-decoration:none}
	.cvc-trk-docs a:hover{border-color:#1767aa}.cvc-trk-docs b{color:#123a63}
	.cvc-trk-exams{margin:0;padding:0;list-style:none;display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
	.cvc-trk-exams a{display:flex;flex-direction:column;gap:6px;height:100%;padding:12px 14px;border:1px solid #e3e8ef;border-radius:12px;color:#14263b;text-decoration:none;background:#fff}
	.cvc-trk-exams a:hover{border-color:#1767aa}.cvc-trk-exams b{line-height:1.4}.cvc-trk-exams small{color:#5c6b7a}
	.cvc-trk-more{margin:12px 0 0!important}.cvc-trk-more a{font-weight:bold;color:#1767aa}
	.cvc-trk-links{display:flex;flex-wrap:wrap;gap:8px}.cvc-trk-links a{padding:8px 13px;border:1px solid #c9d6e3;border-radius:999px;color:#204f7c;text-decoration:none;background:#fff}
	.cvc-trk-rule{display:grid;grid-template-columns:1.1fr 1fr 1fr;gap:16px}
	.cvc-trk-rule ul{margin:0;padding-left:18px;display:grid;gap:6px;font-size:15px}
	.cvc-trk-lb h3{margin:0 0 8px;font-size:17px;color:#123a63}
	.cvc-trk-lb ol{margin:0;padding:0;list-style:none;display:grid;gap:6px}
	.cvc-trk-lb li{display:flex;align-items:center;gap:8px;font-size:14.5px}
	.cvc-trk-lb .n{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
	.cvc-trk-lb .r{display:inline-grid;place-items:center;min-width:24px;height:24px;border-radius:50%;background:#eef3f8;font-weight:bold;font-size:13px}
	.cvc-trk-lb .empty{color:#5c6b7a;font-size:14.5px}
	@media (max-width:900px){.cvc-trk-steps{grid-template-columns:1fr 1fr}.cvc-trk-exams{grid-template-columns:1fr 1fr}.cvc-trk-rule{grid-template-columns:1fr}}
	@media (max-width:600px){.cvc-trk-steps,.cvc-trk-exams,.cvc-trk-docs{grid-template-columns:1fr}.cvc-trk-sec{padding:16px}}
	</style>
	<?php
}

/** Dữ liệu trang tổng quan (văn bản cần nắm, số đề, đề tiêu biểu). */
function cvc_track_overview_data( string $track ): array {
	$tm  = cvc_track_modes()[ $track ] ?? null;
	$res = $tm ? cvc_ci_api( '/api/catalog/track-overview', array( 'track' => $tm['api'] ), null, 12, 1800 ) : array( 'ok' => false );

	return ! empty( $res['ok'] ) ? (array) ( $res['data']['data'] ?? array() ) : array();
}

/** Trang tổng quan /on-thi-{vien,cong}-chuc/. */
function cvc_track_render_overview( string $track ): void {
	$tm    = cvc_track_modes()[ $track ];
	$cfg   = cvc_cat_tracks()[ $track ];
	$noun  = $tm['noun'];
	$d     = cvc_track_overview_data( $track );
	$token = cvc_auth_token();
	$luyen = (string) cvc_cat_track_list_url( $track, 'on-tap' );
	$thu   = (string) cvc_cat_track_list_url( $track, 'thi-that' );
	$rec   = home_url( 'cong-chuc' === $track ? '/tuyen-dung-cong-chuc/' : '/tuyen-dung-vien-chuc/' );
	$nd    = $tm['nd'];
	$nd_url = cvc_legal_document_url( $nd['slug'] );
	$n     = static fn ( $v ): string => number_format_i18n( (int) $v );
	cvc_track_css();
	?>
	<main id="main" class="ec" data-kind="exams">
		<section class="ec-hero">
			<div class="ec-wrap">
				<?php cvc_render_breadcrumbs( array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Ôn thi', 'url' => cvc_exams_url() ), array( 'label' => $cfg['label'] ) ) ); ?>
				<div class="ec-hero-row">
					<div>
						<div class="ec-eyebrow"><i class="ec-dot"></i><?php echo esc_html( $cfg['label'] ); ?></div>
						<h1><?php echo esc_html( $cfg['h1'] ); ?></h1>
						<p><?php echo esc_html( 'Ôn thi ' . $noun . ' đúng trọng tâm: nắm cấu trúc kỳ thi và văn bản cần học, rồi luyện thi trắc nghiệm có giải thích từng câu và thi thử tính giờ như phòng thi vòng 1.' ); ?></p>
						<div class="ec-hero-actions">
							<a class="ec-btn is-primary" href="<?php echo esc_url( $luyen ); ?>" data-cvc-go="trk-cta">✎ <?php echo esc_html( $tm['on-tap']['label'] ); ?></a>
							<a class="ec-btn" href="<?php echo esc_url( $thu ); ?>" data-cvc-go="trk-cta">◷ <?php echo esc_html( $tm['thi-that']['label'] ); ?></a>
						</div>
					</div>
					<?php if ( ! empty( $d['exams_total'] ) ) : ?>
						<div class="ec-hero-stat"><small><?php echo esc_html( 'ĐỀ TRẮC NGHIỆM ' . mb_strtoupper( $noun ) ); ?></small><strong><?php echo esc_html( $n( $d['exams_total'] ) ); ?></strong><span><?php echo esc_html( $n( $d['questions_total'] ?? 0 ) . ' câu hỏi có đáp án' ); ?></span></div>
					<?php endif; ?>
				</div>
				<?php cvc_track_tabs( $track, 'overview' ); ?>
			</div>
		</section>

		<div class="ec-wrap ec-main">
			<section class="cvc-trk-sec" aria-labelledby="trk-steps-h">
				<h2 id="trk-steps-h"><?php echo esc_html( 'Lộ trình ôn thi ' . $noun . ' 4 bước' ); ?></h2>
				<p><?php echo esc_html( 'Vòng 1 thi tuyển ' . $noun . ' là bài trắc nghiệm trên máy tính 60 câu trong 60 phút; trả lời đúng từ 50% số câu thì vào vòng 2 (' . $nd['art'] . ' ' . $nd['num'] . ').' ); ?> <a href="<?php echo esc_url( $nd_url ); ?>">Xem văn bản</a></p>
				<ol class="cvc-trk-steps">
					<li><b>Chọn tin và vị trí dự tuyển</b><span>Mỗi thông báo quy định phạm vi văn bản, vị trí và hạn nộp riêng.</span><a href="<?php echo esc_url( $rec ); ?>"><?php echo esc_html( 'Tuyển dụng ' . $noun ); ?> →</a></li>
					<li><b>Nắm văn bản cần học</b><span>Luật, nghị định nền của kiến thức chung, đọc theo từng Điều.</span><a href="#van-ban">Văn bản cần nắm →</a></li>
					<li><b>Luyện thi trắc nghiệm</b><span>Trả lời từng câu, xem ngay đáp án, giải thích và căn cứ.</span><a href="<?php echo esc_url( $luyen ); ?>"><?php echo esc_html( 'Luyện thi ' . $noun ); ?> →</a></li>
					<li><b>Thi thử tính giờ</b><span>Làm đề như phòng thi, chấm điểm khi nộp, xếp hạng tuần và tháng.</span><a href="<?php echo esc_url( $thu ); ?>"><?php echo esc_html( 'Thi thử ' . $noun ); ?> →</a></li>
				</ol>
			</section>

			<?php if ( ! empty( $d['documents'] ) ) : ?>
				<section class="cvc-trk-sec" id="van-ban" aria-labelledby="trk-docs-h">
					<h2 id="trk-docs-h"><?php echo esc_html( 'Văn bản cần nắm khi ôn thi ' . $noun ); ?></h2>
					<p>Nhóm văn bản nền của phần kiến thức chung. Luôn đối chiếu danh mục tài liệu trong thông báo tuyển dụng bạn dự.</p>
					<ul class="cvc-trk-docs">
						<?php foreach ( (array) $d['documents'] as $doc ) : ?>
							<li><a href="<?php echo esc_url( cvc_legal_document_url( (string) $doc['slug'] ) ); ?>"><b><?php echo esc_html( (string) $doc['number'] ); ?></b> · <?php echo esc_html( wp_trim_words( (string) $doc['title'], 16, '…' ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php cvc_cat_render_rp( 'on-tap', $token, (array) $cfg['rp'], $track ); ?>

			<?php if ( ! empty( $d['top_exams'] ) ) : ?>
				<section class="cvc-trk-sec" aria-labelledby="trk-top-h">
					<h2 id="trk-top-h"><?php echo esc_html( 'Đề ' . $noun . ' được làm nhiều nhất' ); ?></h2>
					<p>Theo số lượt nộp bài 6 tháng gần đây.</p>
					<ul class="cvc-trk-exams">
						<?php foreach ( (array) $d['top_exams'] as $e ) : ?>
							<li><a href="<?php echo esc_url( add_query_arg( 'che-do', 'on-tap', cvc_exam_url( (string) $e['slug'] ) ) ); ?>"><b><?php echo esc_html( (string) $e['title'] ); ?></b><small><?php echo esc_html( (int) $e['questions'] . ' câu' . ( (int) $e['minutes'] > 0 ? ' · ' . (int) $e['minutes'] . ' phút' : '' ) . ' · ' . $n( $e['attempts'] ) . ' lượt làm' ); ?></small></a></li>
						<?php endforeach; ?>
					</ul>
					<p class="cvc-trk-more"><a href="<?php echo esc_url( $luyen ); ?>"><?php echo esc_html( 'Xem tất cả ' . $n( $d['exams_total'] ?? 0 ) . ' đề luyện thi trắc nghiệm ' . $noun ); ?> →</a></p>
				</section>
			<?php endif; ?>

			<section class="cvc-trk-sec" aria-labelledby="trk-more-h">
				<h2 id="trk-more-h">Học thêm</h2>
				<div class="cvc-trk-links">
					<a href="<?php echo esc_url( home_url( $tm['docs_url'] ) ); ?>"><?php echo esc_html( 'Tài liệu ôn thi ' . $noun ); ?></a>
					<a href="<?php echo esc_url( home_url( '/chu-de/' ) ); ?>">Chủ đề ôn thi</a>
					<a href="<?php echo esc_url( home_url( '/kien-thuc/' ) ); ?>">Kiến thức trọng tâm</a>
					<a href="<?php echo esc_url( cvc_question_bank_url() ); ?>">Ngân hàng câu hỏi</a>
					<a href="<?php echo esc_url( home_url( '/bo-de-pdf/' ) ); ?>">Bộ đề PDF có đáp án</a>
				</div>
			</section>
		</div>
		<?php
		if ( function_exists( 'cvc_kw_hub_section' ) ) {
			$kw_rp = cvc_ci_api( '/api/catalog/recruitment-exams', array( 'page' => 1, 'per_page' => 1 ) + (array) $cfg['rp'], null, 12, 600 );
			cvc_kw_hub_section( 'cong-chuc' === $track ? 'on-cong-chuc' : 'on-vien-chuc', array( 'rp_exams' => $kw_rp['ok'] ? (int) ( $kw_rp['data']['data']['pagination']['total'] ?? 0 ) : 0 ) );
		}
		?>
	</main>
	<?php
}

/** Trang thi thử theo loại: quy chế + bảng xếp hạng tuần / tháng (đặt trên danh sách đề). */
function cvc_track_render_mock_extras( string $track ): void {
	$tm = cvc_track_modes()[ $track ] ?? null;
	if ( ! $tm ) {
		return;
	}
	cvc_track_css();
	$nd    = $tm['nd'];
	$board = static function ( string $ky ) use ( $tm ): array {
		$r = function_exists( 'cvc_leaderboard_get' ) ? cvc_leaderboard_get( array( 'tuyen' => $tm['api'], 'ky' => $ky, 'limit' => 5 ) ) : array();

		return (array) ( $r['data'] ?? array() );
	};
	?>
	<section class="cvc-trk-sec cvc-trk-rule" aria-label="<?php echo esc_attr( 'Quy chế và bảng xếp hạng thi thử ' . $tm['noun'] ); ?>">
		<div>
			<h2><?php echo esc_html( 'Thi thử ' . $tm['noun'] . ' như thi thật' ); ?></h2>
			<ul>
				<li>Đề tính giờ, máy chủ kiểm soát thời gian; hết giờ bài tự nộp.</li>
				<li><?php echo esc_html( 'Vòng 1 thật: trắc nghiệm trên máy tính 60 câu / 60 phút, đúng từ 50% số câu thì vào vòng 2 (' . $nd['art'] . ' ' . $nd['num'] . '). Đề mô phỏng vòng 1 theo đúng cấu trúc này; đề khác ghi rõ số câu, thời gian.' ); ?></li>
				<li>Nộp bài mới hiện đáp án, giải thích và căn cứ từng câu. Đây là đề luyện tập mô phỏng, không phải đề thi chính thức.</li>
				<li>Điểm lượt tốt nhất mỗi đề được xếp hạng theo tuần và tháng.</li>
			</ul>
		</div>
		<?php foreach ( array( 'week' => 'Tuần này', 'month' => 'Tháng này' ) as $ky => $lbl ) : $b = $board( $ky ); ?>
			<div class="cvc-trk-lb">
				<h3><?php echo esc_html( 'Bảng xếp hạng ' . mb_strtolower( $lbl ) ); ?></h3>
				<?php if ( empty( $b['items'] ) ) : ?>
					<p class="empty"><?php echo esc_html( 'Chưa có ai thi thử đề ' . $tm['noun'] . ' trong ' . mb_strtolower( $lbl ) . '. Làm 1 đề để lên bảng.' ); ?></p>
				<?php else : ?>
					<ol>
						<?php foreach ( (array) $b['items'] as $it ) : ?>
							<li><span class="r"><?php echo (int) $it['rank']; ?></span><?php echo function_exists( 'cvc_avatar_html' ) ? cvc_avatar_html( (string) $it['name'], isset( $it['avatar'] ) ? (string) $it['avatar'] : null, 24 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="n"><?php echo esc_html( (string) $it['name'] ); ?></span><b><?php echo esc_html( function_exists( 'cvc_lb_pct' ) ? cvc_lb_pct( $it['score'] ) : (string) $it['score'] ); ?></b></li>
						<?php endforeach; ?>
					</ol>
					<p class="cvc-trk-more"><a href="<?php echo esc_url( cvc_leaderboard_url( array( 'tuyen' => $tm['api'], 'ky' => $ky, 'bang' => 'diem' ) ) ); ?>"><?php echo esc_html( 'Xem đủ ' . (int) ( $b['participants'] ?? 0 ) . ' thí sinh' ); ?> →</a></p>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</section>
	<?php
}

/* ------------------------------ Ôn thi trắc nghiệm (ôn theo câu hỏi) - 10/12/2026 ------------------------------ */

/** URL trang "Ôn thi trắc nghiệm viên chức / công chức". */
function cvc_track_questions_url( string $track ): ?string {
	return cvc_track_has_modes( $track ) ? home_url( '/on-thi-trac-nghiem-' . $track . '/' ) : null;
}

/** Trang /on-thi-trac-nghiem-{vien,cong}-chuc/: giới thiệu ôn trắc nghiệm + ôn theo văn bản / môn + câu hay sai nhất. */
function cvc_track_render_questions( string $track ): void {
	$tm    = cvc_track_modes()[ $track ];
	$cfg   = cvc_cat_tracks()[ $track ];
	$noun  = $tm['noun'];
	$res   = cvc_ci_api( '/api/catalog/track-questions', array( 'track' => $tm['api'] ), null, 15, 1800 );
	$d     = ! empty( $res['ok'] ) ? (array) ( $res['data']['data'] ?? array() ) : array();
	$token = cvc_auth_token();
	$nd    = $tm['nd'];
	$qb    = static fn ( array $a = array() ): string => cvc_question_bank_url( array( 'nhom' => $track ) + $a );
	$n     = static fn ( $v ): string => number_format_i18n( (int) $v );
	$luyen = (string) cvc_cat_track_list_url( $track, 'on-tap' );
	$thu   = (string) cvc_cat_track_list_url( $track, 'thi-that' );
	cvc_track_css();
	?>
	<style>
	.cvc-trk-guide{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin:0;padding:0;list-style:none}
	.cvc-trk-guide li{padding:12px 14px;border:1px solid #e3e8ef;border-radius:12px;background:#f8fafc;font-size:15px}.cvc-trk-guide b{display:block;color:#0a1d33;margin-bottom:3px}
	.cvc-trk-qlist{margin:0;padding:0;list-style:none;display:grid;gap:8px}
	.cvc-trk-qlist li{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border:1px solid #e3e8ef;border-radius:10px}
	.cvc-trk-qlist li>span{min-width:0}.cvc-trk-qlist b{color:#123a63}.cvc-trk-qlist small{display:block;color:#5c6b7a}
	.cvc-trk-qlist .go{flex:none;font-weight:bold;color:#1767aa;white-space:nowrap}
	.cvc-trk-hard{margin:0;padding:0;list-style:none;display:grid;gap:10px}
	.cvc-trk-hard li{padding:12px 14px;border:1px solid #e3e8ef;border-radius:12px}
	.cvc-trk-faq details{border-top:1px solid #e3e8ef;padding:10px 0}.cvc-trk-faq summary{cursor:pointer;font-weight:bold;color:#123a63}.cvc-trk-faq details p{margin:8px 0 0}
	.cvc-trk-hard p{margin:0 0 6px}.cvc-trk-hard small{color:#5c6b7a}.cvc-trk-hard .ok{color:#14733a;font-weight:bold}
	@media (max-width:600px){.cvc-trk-guide{grid-template-columns:1fr}.cvc-trk-qlist li{flex-direction:column;align-items:flex-start}}
	</style>
	<main id="main" class="ec" data-kind="exams">
		<section class="ec-hero">
			<div class="ec-wrap">
				<?php cvc_render_breadcrumbs( array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => $cfg['label'], 'url' => cvc_cat_track_url( $track ) ), array( 'label' => 'Ôn thi trắc nghiệm ' . $noun ) ) ); ?>
				<div class="ec-hero-row">
					<div>
						<div class="ec-eyebrow"><i class="ec-dot"></i><?php echo esc_html( 'Ôn thi trắc nghiệm ' . $noun ); ?></div>
						<h1><?php echo esc_html( 'Ôn thi trắc nghiệm ' . $noun ); ?></h1>
						<p><?php echo esc_html( 'Ôn từng câu hỏi trắc nghiệm ' . $noun . ' theo văn bản, theo môn và theo chủ đề: mỗi câu có đáp án, giải thích và căn cứ Điều – khoản. Phù hợp để học chắc từng phần trước khi luyện cả đề và thi thử.' ); ?></p>
						<div class="ec-hero-actions">
							<a class="ec-btn is-primary" href="<?php echo esc_url( $qb() ); ?>" data-cvc-go="trk-q-cta">▤ <?php echo esc_html( 'Ôn câu hỏi ' . $noun ); ?></a>
							<a class="ec-btn" href="<?php echo esc_url( $luyen ); ?>">✎ <?php echo esc_html( $tm['on-tap']['label'] ); ?></a>
						</div>
					</div>
					<?php if ( ! empty( $d['total'] ) ) : ?>
						<div class="ec-hero-stat"><small><?php echo esc_html( 'CÂU HỎI TRẮC NGHIỆM ' . mb_strtoupper( $noun ) ); ?></small><strong><?php echo esc_html( $n( $d['total'] ) ); ?></strong><span><?php echo esc_html( 'từ ' . $n( $d['documents_total'] ?? 0 ) . ' văn bản, có đáp án và căn cứ' ); ?></span></div>
					<?php endif; ?>
				</div>
				<?php cvc_track_tabs( $track, 'questions' ); ?>
			</div>
		</section>

		<div class="ec-wrap ec-main">
			<section class="cvc-trk-sec" aria-labelledby="trk-guide-h">
				<h2 id="trk-guide-h"><?php echo esc_html( 'Ôn thi trắc nghiệm ' . $noun . ': cần biết gì' ); ?></h2>
				<p><?php echo esc_html( 'Vòng 1 thi tuyển ' . $noun . ' thi trắc nghiệm trên máy tính 60 câu trong 60 phút, đúng từ 50% số câu thì vào vòng 2 (' . $nd['art'] . ' ' . $nd['num'] . ').' ); ?> <a href="<?php echo esc_url( cvc_legal_document_url( $nd['slug'] ) ); ?>">Xem văn bản</a></p>
				<ul class="cvc-trk-guide">
					<li><b>Khoảng 1 phút mỗi câu</b>Câu dài, câu tình huống cần nhiều thời gian hơn: làm câu chắc trước, đánh dấu câu phân vân để quay lại.</li>
					<li><b>Đọc kỹ phần hỏi</b>Chú ý "không", "trừ trường hợp", "tối đa", "ít nhất": nhiều phương án sai chỉ khác đúng một chữ.</li>
					<li><b>Nhóm câu hay gặp</b>Con số (thời hạn, tỷ lệ, độ tuổi), thẩm quyền (ai quyết định), trình tự, quyền và nghĩa vụ, hành vi bị cấm.</li>
					<li><b>Học theo Điều</b>Sai câu nào thì mở đúng Điều – khoản căn cứ của câu đó để đọc lại, thay vì học thuộc đáp án.</li>
				</ul>
			</section>

			<?php if ( ! empty( $d['documents'] ) ) : ?>
				<section class="cvc-trk-sec" aria-labelledby="trk-qdocs-h">
					<h2 id="trk-qdocs-h"><?php echo esc_html( 'Ôn câu hỏi ' . $noun . ' theo văn bản' ); ?></h2>
					<p>Văn bản có nhiều câu hỏi trắc nghiệm nhất trong ngân hàng câu hỏi của loại này.</p>
					<ul class="cvc-trk-qlist">
						<?php foreach ( (array) $d['documents'] as $doc ) : ?>
							<li><span><b><?php echo esc_html( (string) $doc['number'] ); ?></b> · <?php echo esc_html( wp_trim_words( (string) $doc['title'], 14, '…' ) ); ?><small><?php echo esc_html( $n( $doc['count'] ) . ' câu' ); ?> · <a href="<?php echo esc_url( cvc_legal_document_url( (string) $doc['slug'] ) ); ?>">văn bản gốc</a></small></span><a class="go" href="<?php echo esc_url( $qb( array( 'van-ban' => (int) $doc['id'] ) ) ); ?>" data-cvc-go="trk-q-doc">Ôn câu hỏi →</a></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $d['subjects'] ) ) : ?>
				<section class="cvc-trk-sec" aria-labelledby="trk-qsub-h">
					<h2 id="trk-qsub-h"><?php echo esc_html( 'Ôn câu hỏi ' . $noun . ' theo môn' ); ?></h2>
					<div class="cvc-trk-links">
						<?php foreach ( (array) $d['subjects'] as $s ) : ?>
							<a href="<?php echo esc_url( $qb( array( 'mon' => (int) $s['id'] ) ) ); ?>"><?php echo esc_html( (string) $s['name'] . ' (' . $n( $s['count'] ) . ')' ); ?></a>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $d['topics'] ) ) : ?>
				<section class="cvc-trk-sec" aria-labelledby="trk-qtop-h">
					<h2 id="trk-qtop-h"><?php echo esc_html( 'Ôn câu hỏi ' . $noun . ' theo chủ đề' ); ?></h2>
					<div class="cvc-trk-links">
						<?php foreach ( (array) $d['topics'] as $t ) : ?>
							<a href="<?php echo esc_url( $qb( array( 'chu-de' => (int) $t['id'] ) ) ); ?>"><?php echo esc_html( wp_trim_words( (string) $t['name'], 10, '…' ) . ' (' . $n( $t['count'] ) . ')' ); ?></a>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $d['hardest'] ) ) : ?>
				<section class="cvc-trk-sec" aria-labelledby="trk-hard-h">
					<h2 id="trk-hard-h"><?php echo esc_html( 'Câu trắc nghiệm ' . $noun . ' hay sai nhất' ); ?></h2>
					<p>Từ dữ liệu làm bài ẩn danh của thí sinh trên Công Viên Chức (mỗi câu có ít nhất 8 người làm).</p>
					<ul class="cvc-trk-hard">
						<?php foreach ( (array) $d['hardest'] as $h ) : ?>
							<?php $ok = ''; foreach ( (array) ( $h['options'] ?? array() ) as $o ) { if ( ! empty( $o['correct'] ) ) { $ok = (string) $o['key'] . '. ' . (string) $o['text']; } } ?>
							<li>
								<p><?php echo esc_html( wp_trim_words( (string) $h['text'], 90, '…' ) ); ?></p>
								<?php if ( '' !== $ok ) : ?><details><summary>Xem đáp án đúng</summary><p class="ok"><?php echo esc_html( $ok ); ?></p></details><?php endif; ?>
								<small><?php echo esc_html( (int) $h['correct_rate'] . '% trả lời đúng · ' . (int) $h['people'] . ' người làm' ); ?><?php if ( ! empty( $h['doc_slug'] ) ) : ?> · <a href="<?php echo esc_url( cvc_legal_document_url( (string) $h['doc_slug'] ) ); ?>"><?php echo esc_html( (string) ( $h['doc_number'] ?: 'văn bản' ) ); ?></a><?php endif; ?></small>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="cvc-trk-more"><a href="<?php echo esc_url( home_url( '/cau-hay-sai-nhat/' ) ); ?>">Xem thêm câu hay sai nhất →</a></p>
				</section>
			<?php endif; ?>

			<?php if ( function_exists( 'cvc_trial_widget' ) ) { cvc_trial_widget( array( 'source' => 'practice', 'ref' => 'on-trac-nghiem', 'title' => 'Làm thử 5 câu ngay - không cần đăng nhập', 'continue' => $qb() ) ); } ?>

			<?php cvc_cat_render_rp( 'on-tap', $token, (array) $cfg['rp'], $track ); ?>

			<section class="cvc-trk-sec cvc-trk-faq" aria-labelledby="trk-faq-h">
				<h2 id="trk-faq-h">Câu hỏi thường gặp</h2>
				<details><summary><?php echo esc_html( 'Ôn thi trắc nghiệm, luyện thi và thi thử ' . $noun . ' khác nhau thế nào?' ); ?></summary><p>Ôn thi trắc nghiệm là ôn từng câu theo văn bản, môn hoặc chủ đề. Luyện thi là làm cả đề, trả lời câu nào xem ngay đáp án câu đó. Thi thử là làm đề tính giờ như phòng thi, nộp bài mới chấm điểm và được xếp hạng theo tuần, theo tháng.</p></details>
				<details><summary><?php echo esc_html( 'Thi trắc nghiệm vòng 1 ' . $noun . ' có bao nhiêu câu?' ); ?></summary><p><?php echo esc_html( '60 câu trong 60 phút, thi trên máy tính; trả lời đúng từ 50% số câu trở lên thì được thi vòng 2 (' . $nd['art'] . ' ' . $nd['num'] . ').' ); ?></p></details>
				<details><summary>Nên ôn văn bản nào trước?</summary><p>Ôn theo đúng phạm vi văn bản trong thông báo tuyển dụng hoặc danh mục tài liệu ôn tập của đơn vị bạn dự tuyển; danh sách văn bản ở trên chỉ là những văn bản có nhiều câu hỏi nhất trên Công Viên Chức.</p></details>
			</section>

			<section class="cvc-trk-sec" aria-labelledby="trk-next-h">
				<h2 id="trk-next-h">Bước tiếp theo</h2>
				<div class="cvc-trk-links">
					<a href="<?php echo esc_url( $luyen ); ?>"><?php echo esc_html( $tm['on-tap']['label'] ); ?></a>
					<a href="<?php echo esc_url( $thu ); ?>"><?php echo esc_html( $tm['thi-that']['label'] ); ?></a>
					<a href="<?php echo esc_url( cvc_cat_track_url( $track ) ); ?>"><?php echo esc_html( 'Lộ trình ôn thi ' . $noun ); ?></a>
					<a href="<?php echo esc_url( home_url( $tm['docs_url'] ) ); ?>"><?php echo esc_html( 'Tài liệu ôn thi ' . $noun ); ?></a>
				</div>
			</section>
		</div>
	</main>
	<?php
}
