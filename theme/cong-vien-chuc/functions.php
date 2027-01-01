<?php
/**
 * Bootstrap theme Công Viên Chức.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/inc/api/class-cvc-api-client.php';
require_once __DIR__ . '/inc/api/class-cvc-api-service.php';
require_once __DIR__ . '/inc/api-origin.php'; // Gọi API thẳng máy chủ gốc, bỏ CDN (11/12/2026)
require_once __DIR__ . '/inc/services/class-cvc-course-service.php';
require_once __DIR__ . '/inc/services/class-cvc-topic-service.php';
require_once __DIR__ . '/inc/services/class-cvc-knowledge-service.php';
require_once __DIR__ . '/inc/services/class-cvc-recruitment-service.php';
require_once __DIR__ . '/inc/services/class-cvc-exam-service.php';
require_once __DIR__ . '/inc/services/class-cvc-legal-document-service.php';
require_once __DIR__ . '/inc/services/class-cvc-search-service.php';
require_once __DIR__ . '/inc/services/class-cvc-goal-service.php';
require_once __DIR__ . '/inc/services/class-cvc-bookmark-service.php';
require_once __DIR__ . '/inc/services/class-cvc-profile-service.php';
require_once __DIR__ . '/inc/services/class-cvc-learning-path-service.php';
require_once __DIR__ . '/inc/services/class-cvc-recommendation-service.php';
require_once __DIR__ . '/inc/services/class-cvc-recruitment-match-service.php';
require_once __DIR__ . '/inc/services/class-cvc-notification-service.php';
require_once __DIR__ . '/inc/services/class-cvc-newsletter-service.php';
require_once __DIR__ . '/inc/services/class-cvc-exam-attempt-service.php';
require_once __DIR__ . '/inc/services/class-cvc-document-service.php';
require_once __DIR__ . '/inc/services/class-cvc-order-service.php';
require_once __DIR__ . '/inc/services/class-cvc-setting-service.php';
require_once __DIR__ . '/inc/services/class-cvc-certificate-service.php';
require_once __DIR__ . '/inc/services/class-cvc-homepage-service.php';
require_once __DIR__ . '/inc/services/class-cvc-subpage-fixtures.php';
require_once __DIR__ . '/inc/services/class-cvc-question-bank-fixtures.php';
require_once __DIR__ . '/inc/template-tags.php';
require_once __DIR__ . '/inc/listing-components.php';
require_once __DIR__ . '/inc/content-slot.php';
require_once __DIR__ . '/inc/recruitment-study.php';
require_once __DIR__ . '/inc/recruitment-rounds.php';
require_once __DIR__ . '/inc/candidate-tools.php';
require_once __DIR__ . '/inc/admin/admin-resources.php';
require_once __DIR__ . '/inc/admin/admin-engine.php';
require_once __DIR__ . '/inc/admin/ingestion.php';
require_once __DIR__ . '/inc/admin/syllabus.php';
require_once __DIR__ . '/inc/admin/official-domains.php';
require_once __DIR__ . '/inc/admin/rounds.php';
require_once __DIR__ . '/inc/admin/personal-exams.php';
require_once __DIR__ . '/inc/admin/subject-classify.php'; // Phân loại môn thi theo văn bản (11/12/2026)
require_once __DIR__ . '/inc/admin/rec-syllabus.php'; // Tài liệu ôn tập (đợt 2) theo tin (11/12/2026)
require_once __DIR__ . '/inc/admin/rec-files.php'; // Tệp của tin: tải lên chỉ đăng / đăng và phân tích (13/12/2026)
require_once __DIR__ . '/inc/admin/recruitment-imports.php';
require_once __DIR__ . '/inc/admin/question-reports.php';
require_once __DIR__ . '/inc/admin/exam-experiences.php'; // 14/12/2026
require_once __DIR__ . '/inc/admin/instructors.php'; // 14/12/2026 PR5 chuyên gia
require_once __DIR__ . '/inc/admin/mentors.php'; // 23/12/2026 M1 giáo viên góp ý
require_once __DIR__ . '/inc/admin/feature-guide.php'; // 23/12/2026 hướng dẫn & tính năng
require_once __DIR__ . '/inc/admin/featured.php'; // 23/12/2026 V1 tiêu biểu tháng
require_once __DIR__ . '/inc/admin/google-indexing.php'; // Google Indexing API - trang việc làm (12/11/2026)
require_once __DIR__ . '/inc/admin/weekly-metrics.php'; // Chỉ số tuần (19/12/2026)
require_once __DIR__ . '/inc/admin/index-coverage.php'; // Tình trạng index Google - Search Console (12/11/2026)
require_once __DIR__ . '/inc/admin/general-questions.php'; // Câu tư duy & xã hội - văn hóa - lịch sử chờ duyệt (02/11/2026)
require_once __DIR__ . '/inc/admin/exam-pdf.php';
require_once __DIR__ . '/inc/admin/paywall.php'; // Quản trị → Thu phí theo tính năng (03/11/2026)
require_once __DIR__ . '/inc/admin/pricing.php';
require_once __DIR__ . '/inc/admin/packages.php'; // 31/12/2026 Quản trị → Thu phí: chương trình giảm giá hẹn giờ + nội dung gói
require_once __DIR__ . '/inc/partner/deep.php'; // 27/12/2026 Gói chuyên sâu: người mua gửi bài, chuyên gia chấm // Quản trị → Thu phí → Bảng giá + giá riêng theo tin (27/12/2026)
require_once __DIR__ . '/inc/admin/user-insights.php';
require_once __DIR__ . '/inc/admin/sales.php'; // 28/12/2026 Doanh thu & người mua
require_once __DIR__ . '/inc/billing-nudge.php'; // 29/12/2026 nhắc đơn chưa trả / gia hạn ngay trong trang
require_once __DIR__ . '/inc/admin/docgen.php'; // Tài liệu tự sinh (31/10/2026)
require_once __DIR__ . '/inc/admin/docimport.php'; // Xưởng tài liệu - tải tệp sách (01/11/2026)
require_once __DIR__ . '/inc/admin/book-design.php'; // Thiết kế sách: bìa, header/footer, gáy, kiểu 3D (02/11/2026)
require_once __DIR__ . '/inc/track.php';
require_once __DIR__ . '/inc/nav-menu.php';
require_once __DIR__ . '/inc/library.php'; // Thư viện tài liệu 10 mục (31/10/2026)
require_once __DIR__ . '/inc/admin/email-retention.php'; // Email giữ chân (27/10/2026)
require_once __DIR__ . '/inc/recruitment-fulltext.php';
require_once __DIR__ . '/inc/payment-sepay.php';
require_once __DIR__ . '/inc/employer.php';
require_once __DIR__ . '/inc/avatars.php';
require_once __DIR__ . '/inc/leaderboard.php';
require_once __DIR__ . '/inc/admin/employers.php';
require_once __DIR__ . '/inc/paywall-sectors.php'; // 01/01/2027 Gói ôn thi theo ngành (cửa chọn ngành, trang ngành, tìm kỳ thi, đăng ký chờ)
require_once __DIR__ . '/inc/paywall-qlda.php'; // 31/12/2026 khối Ban QLDA + nội dung gói / giảm giá trên /goi-on-thi/
require_once __DIR__ . '/inc/paywall.php'; // Trang Gói ôn thi /goi-on-thi/ (03/11/2026)
require_once __DIR__ . '/inc/paywall-page.php'; // Giao diện trang Gói ôn thi bản cao cấp (24/12/2026)
require_once __DIR__ . '/inc/tin-offer.php'; // 01/01/2027 Khối "Gói ôn thi kỳ này" trên trang tin (phương án A)
require_once __DIR__ . '/inc/quick-pay.php'; // Thanh toán nhanh tại chỗ: hết làm thử -> QR ngay (24/12/2026)
require_once __DIR__ . '/inc/tu-sach.php'; // Tủ sách kỳ thi theo tin (25/12/2026)
require_once __DIR__ . '/inc/mentor-booking.php'; // M2 dịch vụ chuyên gia: đặt lượt, lịch hẹn, việc được giao (24/12/2026)
require_once __DIR__ . '/inc/personal-exams.php';
require_once __DIR__ . '/inc/exam-pdf.php'; // Tải đề trắc nghiệm PDF (26/10/2026)
require_once __DIR__ . '/inc/email-verify.php'; // Xác minh email (27/10/2026)
require_once __DIR__ . '/inc/pdf-sets.php'; // Bộ đề PDF: danh mục, trang đích, đo lượt quay lại (27/10/2026)
require_once __DIR__ . '/inc/search-suggest.php'; // Gợi ý tìm kiếm khi gõ (28/10/2026)
require_once __DIR__ . '/inc/google-login.php'; // Đăng nhập bằng Google (28/10/2026)
require_once __DIR__ . '/inc/auth-ui.php'; // Giao diện đăng nhập / đăng ký (28/10/2026)
require_once __DIR__ . '/inc/ingestion-cron.php';
require_once __DIR__ . '/inc/seo.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/actions.php';
require_once __DIR__ . '/inc/exam.php';
require_once __DIR__ . '/inc/exam-result.php';
require_once __DIR__ . '/inc/career.php';
require_once __DIR__ . '/inc/conquest.php';
require_once __DIR__ . '/inc/recruitment-detail.php';
require_once __DIR__ . '/inc/recruitment-nav.php';
require_once __DIR__ . '/inc/recruitment-hub.php'; // 26/12/2026: giai đoạn ôn, menu dính, chọn vị trí một lần
require_once __DIR__ . '/inc/rec-open-index.php'; // Danh sách gọn tin còn hạn - liên kết nội bộ (19/12/2026)
require_once __DIR__ . '/inc/season-blog.php'; // Blog theo mùa thi - tự viết, tự đăng (19/12/2026)
require_once __DIR__ . '/inc/legal-catalog.php';
require_once __DIR__ . '/inc/legal-autolink.php';
require_once __DIR__ . '/inc/legal-detail.php';
require_once __DIR__ . '/inc/question-bank.php';
require_once __DIR__ . '/inc/account-dashboard.php';
require_once __DIR__ . '/inc/account-shell.php'; // Khung tài khoản dùng chung: băng hội viên + danh mục nhóm (24/12/2026)
require_once __DIR__ . '/inc/catalog.php';
require_once __DIR__ . '/inc/chrome.php';
require_once __DIR__ . '/inc/documents.php';
require_once __DIR__ . '/inc/book3d.php'; // Sách 3D + link ngắn QR (01/11/2026)
require_once __DIR__ . '/inc/doc-reader.php'; // Trình đọc bản gốc / bản chữ (01/11/2026)
require_once __DIR__ . '/inc/doc-popular.php'; // Khối tài liệu được đọc nhiều (01/11/2026)
require_once __DIR__ . '/inc/book-shelf.php'; // Kệ sách / Tủ sách / sách nổi bật (01/11/2026)
require_once __DIR__ . '/inc/recruitment-shelf.php'; // Dải sách & tài liệu dưới hàng tab trang tin (27/12/2026)
require_once __DIR__ . '/inc/draft-preview.php'; // Đường dẫn xem trước bài nháp có mã (27/12/2026)
require_once __DIR__ . '/inc/cache-purge.php'; // Xóa cache LiteSpeed khi deploy (28/12/2026)
require_once __DIR__ . '/inc/study.php'; // Thói quen ôn thi + khách làm thử 5 câu (02/11/2026)
require_once __DIR__ . '/inc/post-blocks.php'; // Khối tự cập nhật trong bài viết: tuyển dụng, ôn thi, sách (02/11/2026)
require_once __DIR__ . '/inc/blog-hub.php'; // Liên kết nội bộ tới bài viết blog: mục lục, bài liên quan, trang chủ (12/11/2026)
require_once __DIR__ . '/inc/law-blog.php'; // Trang Điều luật → bài viết blog theo cụm luật, luyện nhanh theo Điều (12/11/2026)
require_once __DIR__ . '/inc/growth.php'; // Mời bạn bè, thách đấu, nhóm ôn thi (12/11/2026)
require_once __DIR__ . '/inc/exam-experience.php'; // Kinh nghiệm kỳ thi + bảng tôn vinh người đóng góp (14/12/2026)
require_once __DIR__ . '/inc/instructors.php'; // 14/12/2026 PR5 đăng ký chuyên gia + xác minh
require_once __DIR__ . '/inc/side-feed.php'; // Cột phải dùng chung, dải vinh danh chân trang, /moi-cap-nhat/ (12/11/2026)
require_once __DIR__ . '/inc/track-pages.php'; // Ôn thi / Luyện thi / Thi thử theo công chức - viên chức (10/12/2026)
require_once __DIR__ . '/inc/kw-hubs.php'; // Từ khóa chính + liên kết nội bộ, 301 trang lọc, nội dung trang chủ đề (09/12/2026)
require_once __DIR__ . '/inc/pcseo-layouts.php'; // 10 bố cục + giọng văn xoay vòng cho bài AI (12/11/2026)
require_once __DIR__ . '/inc/reports-pages.php'; // Báo cáo tuyển dụng tháng, câu hay sai nhất, khối cập nhật trực tiếp trong bài (12/11/2026)
require_once __DIR__ . '/inc/admin-settings.php';
require_once __DIR__ . '/inc/combo.php';
require_once __DIR__ . '/inc/course-purchase.php';
require_once __DIR__ . '/inc/engagement.php';
require_once __DIR__ . '/inc/homepage-nextgen.php';
require_once __DIR__ . '/inc/home-v17.php';
require_once __DIR__ . '/inc/site-stats.php'; // Số liệu quảng bá câu hỏi / bài kiến thức (04/11/2026)
require_once __DIR__ . '/inc/ai-coach.php';
require_once __DIR__ . '/inc/feedback.php'; // Góp ý & báo lỗi -> Hộp góp ý (26/12/2026)
require_once __DIR__ . '/inc/admin/feedback-inbox.php'; // Quản trị → Hộp góp ý (26/12/2026)
require_once __DIR__ . '/inc/sitemap.php';
require_once __DIR__ . '/inc/sector-pages.php'; // Trang ngành Hải quan / Thuế (10/12/2026)
require_once __DIR__ . '/inc/recruitment-syllabus.php'; // Danh mục ôn tập chính thức + gửi tài liệu (11/12/2026)
require_once __DIR__ . '/inc/essay-sets.php'; // Đề thi thử tự luận - mỗi đề một trang (22/12/2026)
require_once __DIR__ . '/inc/essay-grading.php'; // Viết bài + AI chấm theo hướng dẫn chấm (22/12/2026)
require_once __DIR__ . '/inc/essay-paper.php'; // Tờ đề giống đề thật + xem trước / hướng dẫn chấm (24/12/2026)
require_once __DIR__ . '/inc/device.php'; // Thiết bị đăng nhập (cookie cvc_did, ping, đăng xuất từ xa) (24/12/2026)
require_once __DIR__ . '/inc/study-diff.php'; // Chỉ ôn phần chênh lệch + gợi ý Vé thêm / nâng cấp (24/12/2026)
require_once __DIR__ . '/inc/purchases.php'; // Quyền đã mua: trang thanh toán thành công + tài khoản (24/12/2026)
require_once __DIR__ . '/inc/teaching-practice.php'; // Phòng tập giảng 30 phút (22/12/2026)
require_once __DIR__ . '/inc/interview-room.php'; // Phòng luyện phỏng vấn vòng 2 + máy tính điểm 70/30 (26/12/2026)
require_once __DIR__ . '/inc/mentoring.php'; // Giáo viên góp ý bài tập giảng (23/12/2026, M1)
require_once __DIR__ . '/inc/partner/workspace.php'; // 26/12/2026: Không gian cộng tác viên /tai-khoan/cong-tac-vien/
require_once __DIR__ . '/inc/partner-recruit.php'; // Tin tuyển cộng tác viên CVC (23/12/2026, R1)
require_once __DIR__ . '/inc/featured.php'; // Ứng viên tiêu biểu tháng (23/12/2026, V1)
require_once __DIR__ . '/inc/guest-cache.php'; // Cache trang cho khách ở tầng LiteSpeed (11/12/2026)
require_once __DIR__ . '/inc/routes.php';
require_once __DIR__ . '/inc/dev-tools.php';

add_action( 'wp_enqueue_scripts', 'cvc_enqueue_assets' );

function cvc_enqueue_assets(): void {
	wp_enqueue_style(
		'cvc-style',
		get_stylesheet_uri(),
		array(),
		(string) filemtime( get_stylesheet_directory() . '/style.css' )
	);

	wp_enqueue_script(
		'cvc-nav',
		get_theme_file_uri( '/assets/js/nav.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);

	wp_enqueue_script(
		'cvc-engagement',
		get_theme_file_uri( '/assets/js/engagement.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);

	/*
	 * Scroll reveal - BẬT LẠI 2026-10-03. Nguyên nhân 404 trước đây KHÔNG
	 * phải cache Hostinger: 3 thư mục của theme bị quyền 700 nên web server
	 * không đọc được BẤT KỲ file tĩnh nào (style.css, mọi JS, ảnh) và đẩy
	 * request về WordPress -> 404. Đã chmod thư mục 755 / file 644. Mỗi lần
	 * deploy theme bằng scp từ Windows phải chạy lại bước chmod này.
	 */
	// 16/10/2026: bỏ hiệu ứng hiện dần khi cuộn - giao diện văn bản hiển thị đầy đủ ngay.

	wp_localize_script(
		'cvc-engagement',
		'cvcEngagement',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'cvc_track_event' ),
			'loggedIn'   => cvc_is_logged_in(),
		)
	);
}

add_action( 'wp_head', 'cvc_homepage_hero_preload', 2 );

/**
 * Preload ảnh hero (Phase 10A.13) - ảnh luôn nằm trên màn hình đầu tiên
 * (above the fold), fetchpriority="high" trên thẻ <img> không đủ nếu
 * trình duyệt còn phải parse hết CSS/HTML mới thấy tag - preload link
 * trong <head> giúp trình duyệt bắt đầu tải ngay. Chỉ preload bản webp
 * (khớp đúng resource mà <picture><source type="image/webp"> sẽ chọn ở
 * trình duyệt hỗ trợ) - preload nhầm sang .jpg sẽ lãng phí băng thông vì
 * trình duyệt hỗ trợ webp không dùng tới file đó.
 */
function cvc_homepage_hero_preload(): void {
	if ( ! function_exists( 'cvc_is_home17' ) || ! cvc_is_home17() ) {
		return;
	}
	$hero = get_theme_file_uri( '/assets/images/home-v17/lo-trinh-cong-vien-chuc.webp' ); // trang chủ v17
	printf( '<link rel="preload" as="image" href="%s" type="image/webp" fetchpriority="high">' . "\n", esc_url( $hero ) );
}

add_action( 'after_setup_theme', 'cvc_theme_setup' );

function cvc_theme_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ) );
	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'cong-vien-chuc' ),
		)
	);
}
