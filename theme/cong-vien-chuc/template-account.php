<?php
/**
 * CÔNG VIÊN CHỨC — EXECUTIVE ACCOUNT DASHBOARD (3-Column Architecture)
 * URL: /tai-khoan/{section}/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

cvc_require_login();
$token = cvc_auth_token();
$user  = cvc_current_user();

$sections     = cvc_account_sections();
$query_sec    = get_query_var( 'cvc_account_section' ) ?: ( $_GET['section'] ?? '' );
$section_slug = sanitize_key( (string) $query_sec );

if ( 'my-courses' === $section_slug ) {
	$section_slug = 'khoa-hoc-cua-toi';
}
if ( 'my-documents' === $section_slug ) {
	$section_slug = 'tai-lieu-da-mua';
}

if ( 'muc-tieu' === $section_slug || 'goals' === $section_slug ) {
	// 18/10/2026: mục tiêu ôn thi quản lý trong Hồ sơ chinh phục kỳ thi (mỗi mục tiêu = 1 hồ sơ).
	wp_safe_redirect( cvc_account_url( 'conquest' ) );
	exit;
}

$section = $sections[ $section_slug ] ?? null;

if ( null === $section ) {
	$section_slug = 'tong-quan';
	$section      = 'overview';
}

// 30/12/2026: giáo viên / cộng tác viên / chuyên gia vào Bàn làm việc riêng (trừ khi đang ở chế độ học viên).
if ( function_exists( 'cvc_ws_account_gate' ) ) {
	cvc_ws_account_gate( (string) $section );
}

cvc_seo_set_noindex();

$section_titles = array(
	'overview'             => 'Tổng quan cá nhân',
	'conquest'             => 'Hồ sơ chinh phục kỳ thi',
	'bookmarks'            => 'Tin & nội dung đã lưu',
	'my-documents'         => 'Gói & tài liệu đã mua',
	'exam-history'         => 'Lịch sử luyện thi & kết quả',
	'learning-path'        => 'Kế hoạch & nhắc lịch',
	'recruitment-matches'  => 'Việc làm phù hợp',
	'recommendations'      => 'Gợi ý cho bạn',
	'my-courses'           => 'Khóa học của tôi',
	'notifications'        => 'Thông báo',
	'certificates'         => 'Chứng chỉ của tôi',
	'profile'              => 'Hồ sơ cá nhân',
	'security'             => 'Bảo mật & đăng nhập',
	'referral'             => 'Mời bạn bè',
	'partner'              => 'Không gian cộng tác viên',
);

$section_fa_icons = array(
	'overview'             => 'fa-gauge-high',
	'conquest'             => 'fa-flag-checkered',
	'profile'              => 'fa-id-card',
	'goals'                => 'fa-bullseye',
	'learning-path'        => 'fa-route',
	'bookmarks'            => 'fa-bookmark',
	'exam-history'         => 'fa-clock-rotate-left',
	'my-courses'           => 'fa-graduation-cap',
	'my-documents'         => 'fa-gem',
	'recommendations'      => 'fa-wand-magic-sparkles',
	'recruitment-matches'  => 'fa-briefcase',
	'notifications'        => 'fa-bell',
	'certificates'         => 'fa-award',
	'security'             => 'fa-shield-halved',
	'referral'             => 'fa-user-plus',
	'partner'              => 'fa-feather-pointed',
);

cvc_seo_set_title( ( $section_titles[ $section ] ?? 'Tài khoản' ) . ' — Công Viên Chức' );

function cvc_status_label( string $status ): string {
	$map = array(
		'draft'       => 'Nháp',
		'active'      => 'Đang theo đuổi',
		'paused'      => 'Tạm dừng',
		'completed'   => 'Hoàn thành',
		'archived'    => 'Đã lưu trữ',
		'new'         => 'Mới',
		'seen'        => 'Đã xem',
		'dismissed'   => 'Đã bỏ qua',
		'interested'  => 'Quan tâm',
	);

	return $map[ $status ] ?? $status;
}

if ( 'conquest' === $section ) {
	require get_theme_file_path( '/inc/account-sections/conquest-page.php' );
	return;
}

// Tổng quan tài khoản v1 (19/10/2026): trang riêng toàn chiều rộng theo thiết kế congvienchuc-account-dashboard-v1.
if ( 'overview' === $section ) {
	require get_theme_file_path( '/inc/account-sections/overview-page.php' );
	return;
}

$section_desc = array(
	'bookmarks'           => 'Tin tuyển dụng, văn bản và nội dung bạn đã lưu để xem lại.',
	'my-documents'        => 'Gói ôn thi, Vé kỳ thi, lượt AI chấm và tài liệu PDF bạn đã mua.',
	'exam-history'        => 'Các lượt làm đề, điểm số và bài đang làm dở.',
	'learning-path'       => 'Lộ trình học và lịch nhắc ôn tập của bạn.',
	'recruitment-matches' => 'Tin tuyển dụng khớp với hồ sơ và mục tiêu của bạn.',
	'recommendations'     => 'Gợi ý ôn tập từ những chủ đề bạn còn làm sai nhiều.',
	'my-courses'          => 'Các khóa học bạn đang theo học.',
	'notifications'       => 'Thông báo hệ thống, nhắc lịch và tin mới phù hợp.',
	'certificates'        => 'Chứng chỉ hoàn thành khóa học của bạn.',
	'profile'             => 'Thông tin cá nhân và nhu cầu ôn thi.',
	'security'            => 'Mật khẩu, thiết bị đang đăng nhập và phiên làm việc.',
	'referral'            => 'Mời bạn bè cùng ôn thi và theo dõi lượt giới thiệu.',
);
$section_act = 'my-documents' === $section ? '<a class="ax-btn is-gold" href="' . esc_url( home_url( '/goi-on-thi/' ) ) . '"><i class="fa-solid fa-gem" aria-hidden="true"></i> Xem gói ôn thi</a>' : '';

// 24/12/2026: dùng chung khung tài khoản cao cấp với trang Tổng quan (inc/account-shell.php).
cvc_account_shell_begin();
$cvc_intent = function_exists( 'cvc_intent_get' ) ? cvc_intent_get() : ''; // 25/12/2026: hiện 1 lần rồi xóa (trước khi gửi header)
if ( '' !== $cvc_intent ) {
	cvc_intent_forget();
}
get_header();
?>

<main id="main" class="ad">
<div class="ad-wrap">
	<?php
	if ( '' !== $cvc_intent ) : // 25/12/2026: người dùng mới tạo tài khoản nhưng chưa quay lại việc đang làm
		?>
		<div class="ad-intent" role="status" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin:0 0 14px;padding:12px 14px;border-radius:12px;background:#fbf6ea;border:1px solid #e6d3a3">
			<span>Bạn đang dở: <b><?php echo esc_html( cvc_intent_label( $cvc_intent ) ); ?></b>.</span>
			<a href="<?php echo esc_url( home_url( $cvc_intent ) ); ?>" style="display:inline-flex;padding:8px 14px;border-radius:10px;background:#b8862b;color:#fff;font-weight:800;text-decoration:none">Tiếp tục →</a>
		</div>
	<?php endif; ?>
	<?php
	if ( 'overview' === $section ) : // 25/12/2026: trạng thái các vai trò hợp tác (giáo viên góp ý / thủ khoa / chuyên gia)
		$cvc_hz_mt  = function_exists( 'cvc_mt_me' ) ? cvc_mt_me() : null;
		$cvc_hz_ins = function_exists( 'cvc_ins_me' ) ? cvc_ins_me() : null;
		if ( $cvc_hz_mt || $cvc_hz_ins ) :
			$cvc_hz_lab = array( 'pending' => 'đang chờ duyệt', 'active' => 'đã duyệt', 'approved' => 'đã duyệt', 'paused' => 'tạm dừng', 'rejected' => 'chưa được duyệt' );
			?>
			<p class="ad-collab" style="margin:0 0 14px;padding:10px 14px;border-radius:12px;background:#f4f8fb;border:1px solid #d6e3ee;font-size:14px">
				<b>Hợp tác cùng Công Viên Chức:</b>
				<?php if ( $cvc_hz_mt ) : ?> <?php echo 'thu_khoa' === ( $cvc_hz_mt['role'] ?? '' ) ? 'Thủ khoa hướng dẫn' : 'Giáo viên góp ý'; ?> – <?php echo esc_html( $cvc_hz_lab[ $cvc_hz_mt['status'] ] ?? (string) $cvc_hz_mt['status'] ); ?>.<?php endif; ?>
				<?php if ( $cvc_hz_ins ) : ?> Chuyên gia xác minh – <?php echo esc_html( $cvc_hz_lab[ $cvc_hz_ins['status'] ] ?? (string) $cvc_hz_ins['status'] ); ?>.<?php endif; ?>
				<a href="<?php echo esc_url( home_url( '/hop-tac-cung-cong-vien-chuc/' ) ); ?>" style="font-weight:700">Xem hồ sơ ›</a>
			</p>
		<?php endif; ?>
	<?php endif; ?>
	<?php
	cvc_render_breadcrumbs(
		array(
			array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
			array( 'label' => 'Tài khoản', 'url' => cvc_account_url() ),
			array( 'label' => $section_titles[ $section ] ),
		)
	);
	cvc_account_banner();
	?>
	<div class="ad-shell">
		<?php cvc_account_sidebar( $section ); ?>
		<div class="ad-content">
			<?php cvc_render_notice(); ?>
			<?php $cvc_emp = function_exists( 'cvc_employer_of_current_user' ) ? cvc_employer_of_current_user() : null; ?>
			<?php if ( $cvc_emp ) : ?>
				<p class="dz-notice">Bạn đang ở khu <b>học tập</b>. Quản lý tin tuyển dụng của <b><?php echo esc_html( (string) $cvc_emp['name'] ); ?></b>: <a class="font-bold" href="<?php echo esc_url( home_url( '/don-vi/' ) ); ?>">Vào trang đơn vị &rarr;</a></p>
			<?php endif; ?>
			<?php if ( 'partner' === $section ) : // 26/12/2026: Không gian cộng tác viên có đầu trang riêng ?>
				<?php cvc_pw_render(); ?>
			<?php else : ?>
			<?php cvc_account_section_head( (string) $section_titles[ $section ], (string) ( $section_fa_icons[ $section ] ?? 'fa-circle' ), (string) ( $section_desc[ $section ] ?? '' ), $section_act ); ?>
			<div class="ax-panel cvc-account-section-wrapper space-y-4">
				<?php require get_theme_file_path( '/inc/account-sections/' . $section . '.php' ); ?>
			</div>
			<?php endif; ?>
		</div>
	</div>
</div>
</main>

<?php get_footer(); ?>
