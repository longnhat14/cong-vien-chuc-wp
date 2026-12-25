<?php
/**
 * /hop-tac-cung-cong-vien-chuc/ (25/12/2026) – một trang chung cho mọi cách hợp tác, chia theo vai trò.
 * Lý do: người dùng gọi chung là "giảng viên" nhưng site có 3 chương trình tên khác nhau (giáo viên góp ý, thủ khoa hướng dẫn,
 * chuyên gia xác minh) -> đi lạc. Mỗi thẻ: lợi ích của bạn trước, việc cần làm, điều kiện, trạng thái hồ sơ (nếu đã đăng nhập), nút đúng form.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cvc_ht_in  = function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in();
$cvc_ht_mt  = $cvc_ht_in && function_exists( 'cvc_mt_me' ) ? cvc_mt_me() : null;
$cvc_ht_ins = $cvc_ht_in && function_exists( 'cvc_ins_me' ) ? cvc_ins_me() : null;
$cvc_ht_pos = function_exists( 'cvc_pr_positions' ) ? cvc_pr_positions() : array();
$cvc_ht_top = static function ( string $pos ): string {
	if ( ! function_exists( 'cvc_pr_income' ) ) {
		return '';
	}
	$max = 0;
	foreach ( cvc_pr_income( $pos ) as $r ) {
		$max = max( $max, (int) $r[2] );
	}
	return $max > 0 ? 'Nhận đến ' . cvc_pr_money( $max ) . ' mỗi lượt' : '';
};
$cvc_ht_st_mt  = array( 'pending' => 'Hồ sơ đang chờ duyệt', 'active' => 'Đã duyệt – đang nhận lượt', 'paused' => 'Đang tạm dừng', 'rejected' => 'Chưa được duyệt – xem ghi chú và gửi lại' );
$cvc_ht_st_ins = array( 'pending' => 'Hồ sơ đang chờ duyệt', 'approved' => 'Đã duyệt – bạn là chuyên gia xác minh', 'rejected' => 'Chưa được duyệt – bổ sung rồi gửi lại' );
$cvc_ht_cards  = array(
	array(
		'k'     => 'giao-vien',
		'title' => 'Giáo viên góp ý giảng dạy',
		'who'   => 'Viên chức giáo viên mọi cấp, mọi môn',
		'gain'  => array( $cvc_ht_top( 'giao-vien-gop-y' ), 'Làm từ xa, tự chọn giờ nhận lượt', 'Hồ sơ giáo viên công khai, được người ôn đánh giá' ),
		'work'  => (array) ( $cvc_ht_pos['giao-vien-gop-y']['work'] ?? array() ),
		'need'  => array_slice( (array) ( $cvc_ht_pos['giao-vien-gop-y']['need'] ?? array() ), 0, 2 ),
		'url'   => function_exists( 'cvc_mt_url' ) ? add_query_arg( 'vai-tro', 'giao-vien', cvc_mt_url() ) . '#dang-ky' : '',
		'more'  => function_exists( 'cvc_pr_url' ) ? cvc_pr_url( 'giao-vien-gop-y' ) : '',
		'st'    => $cvc_ht_mt && 'giao_vien' === ( $cvc_ht_mt['role'] ?? 'giao_vien' ) ? ( $cvc_ht_st_mt[ $cvc_ht_mt['status'] ] ?? '' ) : '',
	),
	array(
		'k'     => 'thu-khoa',
		'title' => 'Thủ khoa hướng dẫn ôn vòng 1',
		'who'   => 'Người đỗ hạng 1–3 hoặc điểm vòng 1 cao nhất vị trí (24 tháng gần nhất)',
		'gain'  => array( $cvc_ht_top( 'thu-khoa-huong-dan' ), 'Chia sẻ cách ôn đã giúp bạn đỗ', 'Làm từ xa, buổi 60 phút' ),
		'work'  => (array) ( $cvc_ht_pos['thu-khoa-huong-dan']['work'] ?? array() ),
		'need'  => array_slice( (array) ( $cvc_ht_pos['thu-khoa-huong-dan']['need'] ?? array() ), 0, 2 ),
		'url'   => function_exists( 'cvc_mt_url' ) ? add_query_arg( 'vai-tro', 'thu-khoa', cvc_mt_url() ) . '#dang-ky' : '',
		'more'  => function_exists( 'cvc_pr_url' ) ? cvc_pr_url( 'thu-khoa-huong-dan' ) : '',
		'st'    => $cvc_ht_mt && 'thu_khoa' === ( $cvc_ht_mt['role'] ?? '' ) ? ( $cvc_ht_st_mt[ $cvc_ht_mt['status'] ] ?? '' ) : '',
	),
	array(
		'k'     => 'chuyen-gia',
		'title' => 'Chuyên gia xác minh đáp án',
		'who'   => 'Giáo viên, người có chuyên môn pháp luật – nghiệp vụ',
		'gain'  => array( 'Huy hiệu chuyên gia và tên bạn hiện cạnh đáp án đã xác minh', 'Ghi sổ đóng góp cho cộng đồng thí sinh', 'Tự chọn lĩnh vực, làm khi rảnh' ),
		'work'  => array( 'Đối chiếu đáp án các câu thí sinh nhớ lại sau kỳ thi với văn bản pháp luật, ghi căn cứ.' ),
		'need'  => array( 'Có chuyên môn trong lĩnh vực đăng ký; xác minh dựa trên văn bản pháp luật hiện hành.' ),
		'url'   => function_exists( 'cvc_ins_url' ) ? cvc_ins_url() . '#dang-ky' : '',
		'more'  => '',
		'st'    => $cvc_ht_ins ? ( $cvc_ht_st_ins[ $cvc_ht_ins['status'] ] ?? '' ) : '',
	),
);

cvc_seo_set_title( 'Hợp tác cùng Công Viên Chức – giáo viên, thủ khoa, chuyên gia | Công Viên Chức' );
cvc_seo_set_description( 'Ba cách hợp tác cùng Công Viên Chức: giáo viên góp ý giảng dạy, thủ khoa hướng dẫn ôn vòng 1, chuyên gia xác minh đáp án. Làm từ xa, tự chọn giờ.' );
cvc_seo_set_canonical( home_url( '/hop-tac-cung-cong-vien-chuc/' ) );
get_header();
?>
<main id="main" class="dz-main">
<div class="dz-wrap space-y-5">
	<style>
	.ht-hero{background:#fffdf6;border:1px solid #e6d3a3;border-radius:18px;padding:22px 18px;display:grid;gap:8px}
	.ht-hero h1{margin:0;font:700 clamp(22px,3.2vw,30px)/1.3 "Noto Serif","Times New Roman",Georgia,serif;color:#2b2115;text-wrap:balance}
	.ht-hero p{margin:0;color:#4a3d28;line-height:1.6}
	.ht-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:14px}
	.ht-card{background:#fff;border:1px solid #e3e8ee;border-radius:16px;padding:16px;display:flex;flex-direction:column;gap:10px}
	.ht-card h2{margin:0;font-weight:800;font-size:18px;line-height:1.35;color:#0b2238}
	.ht-who{margin:0;font-size:13.5px;color:#5c6672}
	.ht-card h3{margin:4px 0 0;font-size:12.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#7a5a1e}
	.ht-card ul{margin:0;padding-left:18px;list-style:disc;display:grid;gap:4px;font-size:14px;line-height:1.5;color:#33404d}
	.ht-gain{list-style:none;padding:0!important}.ht-gain li::before{content:"✓ ";color:#1d5c3a;font-weight:800}
	.ht-st{margin:0;padding:8px 10px;border-radius:10px;background:#eef7f1;border:1px solid #bfe0cc;font-size:13.5px}
	.ht-act{margin-top:auto;display:flex;flex-wrap:wrap;gap:8px;align-items:center}
	.ht-btn{display:inline-flex;padding:9px 14px;border-radius:10px;background:#b8862b;color:#fff;font-weight:800;font-size:14px;text-decoration:none}
	.ht-btn:focus-visible,.ht-more:focus-visible{outline:2px solid #0b5c8a;outline-offset:2px}
	.ht-more{font-size:13.5px;font-weight:700;color:#0b5c8a}
	.ht-note{font-size:13px;color:#5c6672;margin:0}
	</style>
	<section class="ht-hero" aria-labelledby="ht-h">
		<h1 id="ht-h">Hợp tác cùng Công Viên Chức</h1>
		<p>Bạn là giáo viên, thủ khoa kỳ thi viên chức hay người có chuyên môn pháp luật – nghiệp vụ? Chọn đúng vai trò bên dưới. Một tài khoản dùng cho mọi vai trò; trạng thái hồ sơ hiện ngay trên từng thẻ.</p>
	</section>
	<div class="ht-grid">
		<?php foreach ( $cvc_ht_cards as $c ) : ?>
			<article class="ht-card" id="<?php echo esc_attr( $c['k'] ); ?>">
				<h2><?php echo esc_html( $c['title'] ); ?></h2>
				<p class="ht-who"><?php echo esc_html( $c['who'] ); ?></p>
				<h3>Bạn nhận được</h3>
				<ul class="ht-gain"><?php foreach ( array_filter( $c['gain'] ) as $g ) : ?><li><?php echo esc_html( $g ); ?></li><?php endforeach; ?></ul>
				<?php if ( $c['work'] ) : ?><h3>Việc cần làm</h3><ul><?php foreach ( $c['work'] as $w ) : ?><li><?php echo esc_html( $w ); ?></li><?php endforeach; ?></ul><?php endif; ?>
				<?php if ( $c['need'] ) : ?><h3>Điều kiện</h3><ul><?php foreach ( $c['need'] as $n ) : ?><li><?php echo esc_html( $n ); ?></li><?php endforeach; ?></ul><?php endif; ?>
				<?php if ( '' !== $c['st'] ) : ?><p class="ht-st"><b><?php echo esc_html( $c['st'] ); ?></b></p><?php endif; ?>
				<div class="ht-act">
					<?php if ( '' !== $c['url'] ) : ?>
						<?php if ( $cvc_ht_in ) : ?>
							<a class="ht-btn" href="<?php echo esc_url( $c['url'] ); ?>"><?php echo '' !== $c['st'] ? 'Xem / sửa hồ sơ' : 'Đăng ký vai trò này'; ?></a>
						<?php else : ?>
							<a class="ht-btn" href="<?php echo esc_url( cvc_register_url( $c['url'] ) ); ?>">Tạo tài khoản và đăng ký</a>
							<a class="ht-more" href="<?php echo esc_url( cvc_login_url( $c['url'] ) ); ?>">Đã có tài khoản? Đăng nhập</a>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( '' !== $c['more'] ) : ?><a class="ht-more" href="<?php echo esc_url( $c['more'] ); ?>">Xem chi tiết, thu nhập ›</a><?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
	<p class="ht-note">Cộng tác viên làm từ xa, tự chọn thời gian, ký thỏa thuận hợp tác với Công Viên Chức. Đây không phải tin tuyển dụng viên chức.</p>
</div>
</main>
<?php
get_footer();
