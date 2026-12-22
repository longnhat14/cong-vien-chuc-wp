<?php
/**
 * Quản trị → Hướng dẫn & tính năng (23/12/2026): tổng hợp mọi tính năng của site, đường dẫn, cách dùng, nơi quản trị,
 * giới hạn / công tắc; đầu trang là trạng thái công tắc lấy trực tiếp từ hệ thống. Nội dung tĩnh – cập nhật file này khi thêm tính năng.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mỗi mục: t = tên, u = đường dẫn công khai (tương đối), who = dành cho ai, use = cách dùng (danh sách bước),
 * adm = quản trị ở đâu, lim = giới hạn / công tắc / lưu ý.
 */
function cvc_guide_sections(): array {
	$a = static fn ( string $k, array $q = array() ) => cvc_admin_url( $k, null, $q );
	$t = static fn ( string $v ) => cvc_admin_url( 'thu-thap', null, array( 'xem' => $v ) );

	return array(
		array(
			'id'    => 'tuyen-dung',
			'title' => 'Tin tuyển dụng',
			'lead'  => 'Nguồn khách chính từ Google. Tin được thu thập tự động từ cổng chính thức, quản trị duyệt rồi đăng.',
			'items' => array(
				array( 't' => 'Danh sách & chi tiết tin tuyển dụng', 'u' => '/tuyen-dung/', 'who' => 'Người tìm việc', 'use' => array( 'Lọc theo tỉnh, loại (công chức / viên chức / hợp đồng), hạn nộp.', 'Trang tin có: vị trí, chỉ tiêu, hạn nộp, tệp gốc của tin, lịch thi, đề ôn riêng cho tin, kinh nghiệm kỳ thi của người đã thi.' ), 'adm' => array( 'Thu thập tin → Hàng chờ' => $t( 'queue' ), 'Tin tuyển dụng' => $a( 'recruitments' ) ), 'lim' => 'Tin còn hạn được gửi Google Indexing API. Đổi tiêu đề tin còn hạn thì đường dẫn tự đổi, đường cũ chuyển 301.' ),
				array( 't' => 'Theo vị trí, theo đợt, theo ngành', 'u' => '/tuyen-dung/vi-tri/', 'who' => 'Người tìm việc', 'use' => array( '/tuyen-dung/vi-tri/{vị trí}/ gom tin cùng vị trí; /tuyen-dung/dot/{đợt}/ gom tin cùng đợt.', 'Trang ngành: /tuyen-dung-hai-quan/, /tuyen-dung-thue/; trang giáo viên / y tế theo tỉnh.' ), 'adm' => array( 'Thu thập tin → Văn bản chưa xác định đợt' => $t( 'dot' ) ), 'lim' => '' ),
				array( 't' => 'Báo cáo tuyển dụng tháng, Mới cập nhật', 'u' => '/bao-cao-tuyen-dung/', 'who' => 'Người tìm việc, báo chí', 'use' => array( 'Số liệu tin theo tháng, tỉnh, loại. /moi-cap-nhat/ là dòng thời gian tin và nội dung mới.' ), 'adm' => array(), 'lim' => 'Tự sinh từ dữ liệu, không cần nhập.' ),
				array( 't' => 'Vị trí việc làm, Tính lương', 'u' => '/vi-tri-viec-lam/', 'who' => 'Người tìm việc', 'use' => array( 'Tra mô tả vị trí việc làm; /tinh-luong/ ước tính lương theo hệ số, bậc.' ), 'adm' => array(), 'lim' => '' ),
				array( 't' => 'Cổng đơn vị tuyển dụng', 'u' => '/don-vi-tuyen-dung/', 'who' => 'Trường, cơ quan tuyển dụng', 'use' => array( 'Đơn vị đăng ký, đăng tin tại /don-vi/, mua gói đẩy tin.' ), 'adm' => array( 'Đơn vị tuyển dụng' => $a( 'don-vi' ) ), 'lim' => 'Gói đẩy tin thanh toán qua đơn hàng.' ),
			),
		),
		array(
			'id'    => 'trac-nghiem',
			'title' => 'Ôn thi trắc nghiệm (vòng 1)',
			'lead'  => 'Đề theo đối tượng, theo tin, theo văn bản; trả lời xong thấy đáp án, giải thích và căn cứ.',
			'items' => array(
				array( 't' => 'Trang ôn theo đối tượng', 'u' => '/on-thi-vien-chuc/', 'who' => 'Người ôn', 'use' => array( '/on-thi-cong-chuc/, /on-thi-vien-chuc/, /on-thi-vien-chuc-giao-vien/, /on-thi-vien-chuc-y-te/.', 'Luyện (không tính giờ): /luyen-thi-trac-nghiem-vien-chuc/ · Thi thử (tính giờ): /thi-thu-trac-nghiem-vien-chuc/ · Ôn theo câu: /on-thi-trac-nghiem-vien-chuc/ (tương tự cho công chức).' ), 'adm' => array( 'Đề thi' => $a( 'exams' ), 'Câu hỏi' => $a( 'questions' ) ), 'lim' => 'Khách làm thử 10 câu đầu của đề không cần đăng nhập.' ),
				array( 't' => 'Đề cá nhân hóa theo tin, đề bám sát danh mục', 'u' => '/tuyen-dung/', 'who' => 'Người ôn một kỳ cụ thể', 'use' => array( 'Trên trang tin: "Ôn đúng kỳ này" tạo đề theo văn bản của kỳ; khi có danh mục ôn tập chính thức thì có đề bám sát danh mục.' ), 'adm' => array( 'Thu thập tin → Ôn tập & văn bản' => $t( 'on-tap' ), 'Thu phí' => $a( 'thu-phi' ) ), 'lim' => 'Công tắc thu phí exam_practice, exam_syllabus (10 câu làm thử).' ),
				array( 't' => 'Ngân hàng câu hỏi, Câu đã lưu, Câu hay sai nhất', 'u' => '/ngan-hang-cau-hoi/', 'who' => 'Người ôn', 'use' => array( 'Tự chọn văn bản / chủ đề / số câu để luyện.', '/cau-hoi-da-luu/ là câu đã đánh dấu; /cau-hay-sai-nhat/ là câu nhiều người làm sai.' ), 'adm' => array( 'Thu thập tin → Báo câu sai' => $t( 'bao-cau-sai' ) ), 'lim' => 'Công tắc thu phí bank_practice (mặc định 2 bài/ngày khi bật).' ),
				array( 't' => 'Sổ câu sai, Bài ôn hôm nay, kế hoạch theo lịch thi', 'u' => '/tai-khoan/', 'who' => 'Người đã đăng nhập', 'use' => array( 'Câu sai tự vào sổ; mỗi ngày có bài ôn ngắn; chọn lịch thi để có kế hoạch ôn đến ngày thi.' ), 'adm' => array(), 'lim' => 'Công tắc thu phí exam_review (1 bài/ngày khi bật).' ),
				array( 't' => 'Bộ đề PDF có đáp án', 'u' => '/bo-de-pdf/', 'who' => 'Người ôn thích in', 'use' => array( 'Học trên trang hoặc tải PDF; mã QR trong PDF dẫn về câu trên site.' ), 'adm' => array( 'Thu thập tin → Tải đề PDF' => $t( 'tai-pdf' ) ), 'lim' => 'Công tắc pdf_learn, pdf_download.' ),
				array( 't' => 'Thách bạn, Nhóm ôn thi, Xếp hạng, Vinh danh', 'u' => '/nhom-on-thi/', 'who' => 'Người ôn', 'use' => array( '"Thách bạn" tạo link /thach/{mã}/ làm cùng đề; nhóm ôn thi có mã mời; /xep-hang/ và /vinh-danh/ ghi nhận người chăm và người đóng góp.' ), 'adm' => array(), 'lim' => '' ),
				array( 't' => 'Hồ sơ năng lực tháng', 'u' => '/bao-cao-nang-luc/', 'who' => 'Người đã đăng nhập', 'use' => array( 'Tổng kết điểm mạnh / yếu theo văn bản, chủ đề trong tháng.' ), 'adm' => array(), 'lim' => '' ),
				array( 't' => 'AI Coach, AI giải thích câu hỏi', 'u' => '/', 'who' => 'Người ôn', 'use' => array( 'Hỏi đáp có căn cứ ở khung AI Coach; câu hỏi có lời giải thích sinh bằng AI kèm căn cứ.' ), 'adm' => array( 'AI giải thích' => cvc_admin_ai_settings_url() ), 'lim' => 'Công tắc thu phí ai_coach (10 câu hỏi/ngày khi bật).' ),
			),
		),
		array(
			'id'    => 'thu-vien',
			'title' => 'Thư viện, kiến thức, khóa học',
			'lead'  => 'Trang công khai luôn miễn phí – nguồn khách từ Google.',
			'items' => array(
				array( 't' => 'Văn bản pháp luật', 'u' => '/van-ban-phap-luat/', 'who' => 'Mọi người', 'use' => array( 'Toàn văn theo Điều, nhãn điều đã sửa / hết hiệu lực, "Ôn nhanh 5 câu" theo văn bản.' ), 'adm' => array( 'Văn bản pháp luật' => $a( 'legal-documents' ), 'Thu thập tin → Nguồn chính thức' => $t( 'ten-mien' ) ), 'lim' => 'Văn bản phải từ nguồn chính thức hoặc đã đối chiếu.' ),
				array( 't' => 'Bài kiến thức, Chủ đề', 'u' => '/kien-thuc/', 'who' => 'Mọi người', 'use' => array( 'Bài học ngắn theo văn bản / chủ đề; /chu-de/ gom theo chủ đề.' ), 'adm' => array( 'Bài kiến thức' => $a( 'knowledge-items' ), 'Chủ đề' => $a( 'topics' ) ), 'lim' => 'Bài tự sinh từ CT GDPT 2018 đang noindex.' ),
				array( 't' => 'Tài liệu, Khóa học, Xác thực chứng chỉ', 'u' => '/tai-lieu/', 'who' => 'Người ôn', 'use' => array( 'Thư viện tài liệu theo công chức / viên chức / ngành / tỉnh; /khoa-hoc/ có bài học; chứng chỉ hoàn thành tra tại /xac-thuc-chung-chi/.' ), 'adm' => array( 'Tài liệu' => $a( 'documents' ), 'Khóa học' => $a( 'courses' ), 'Xưởng tài liệu' => $a( 'tai-lieu-ai' ), 'Thiết kế sách' => $a( 'thiet-ke-sach' ) ), 'lim' => '' ),
				array( 't' => 'Tìm kiếm trên site', 'u' => '/tim-kiem/', 'who' => 'Mọi người', 'use' => array( 'Tìm tin, văn bản, đề, bài kiến thức trong một ô.' ), 'adm' => array(), 'lim' => '' ),
			),
		),
		array(
			'id'    => 'thi-viet',
			'title' => 'Ôn thi viết vòng 2 (giáo viên)',
			'lead'  => 'Đi từ đọc → viết → được chấm → sửa. Yêu cầu cần đạt luôn nguyên văn chương trình đúng lớp.',
			'items' => array(
				array( 't' => 'Đề tự luận mẫu theo tỉnh / năm', 'u' => '/de-thi-thu-tu-luan/', 'who' => 'Người ôn thi viết', 'use' => array( 'Mỗi đề một trang, có hướng dẫn chấm, bảng phân bổ thời gian theo điểm; nút "Viết bài câu này".' ), 'adm' => array(), 'lim' => 'Miễn phí.' ),
				array( 't' => 'Tình huống sư phạm, Khung trả lời nghiệp vụ', 'u' => '/tinh-huong-su-pham/', 'who' => 'Người ôn thi viết', 'use' => array( 'Tình huống theo cấp (mầm non / tiểu học / THCS) và chủ đề, có phân tích và căn cứ; khung trả lời theo dạng câu.' ), 'adm' => array(), 'lim' => 'Miễn phí.' ),
				array( 't' => 'Yêu cầu cần đạt theo môn × lớp', 'u' => '/yeu-cau-can-dat/', 'who' => 'Giáo viên ôn thi', 'use' => array( 'Chọn môn, lớp → trích nguyên văn chương trình (đã ghép sửa đổi).' ), 'adm' => array(), 'lim' => 'Trang theo lớp đang noindex (bật bằng setting curriculum.index_grades=1). HĐTN 3, 4 được tách từ đoạn gộp – có cảnh báo đối chiếu toàn văn.' ),
				array( 't' => 'Thẻ ôn nhớ lại yêu cầu cần đạt', 'u' => '/the-on-yeu-cau-can-dat/', 'who' => 'Người đã đăng nhập', 'use' => array( 'Thẻ lật: nhìn tên nội dung → nhớ yêu cầu → tự đánh giá; lịch ôn lại 1/3/7/14/30 ngày, hiện ở Ôn hôm nay.' ), 'adm' => array(), 'lim' => 'Đủ 92/92 môn-lớp.' ),
				array( 't' => 'AI chấm bài viết (+ chụp bài viết tay)', 'u' => '/cham-bai-viet/', 'who' => 'Người đã đăng nhập, đã xác minh email', 'use' => array( 'Gõ bài hoặc chụp 1–4 trang viết tay để máy chép (soát lại trước khi nộp).', 'Kết quả theo từng tiêu chí của hướng dẫn chấm, ý còn thiếu, câu nên viết lại.' ), 'adm' => array( 'Thu phí' => $a( 'thu-phi' ) ), 'lim' => '3 bài/ngày; chép ảnh 3 lần/ngày (thử nghiệm). Trần chi phí toàn hệ thống tự tăng theo người dùng (1–5 USD/ngày). Công tắc thu phí essay_grading.' ),
				array( 't' => 'Phòng thi viết trọn đề', 'u' => '/phong-thi-viet/', 'who' => 'Người đã đăng nhập', 'use' => array( 'Làm cả đề với đồng hồ 180 phút, tự lưu 30 giây/lần, nộp bấm 2 lần → chấm từng câu, tổng điểm so với ngưỡng 50.' ), 'adm' => array(), 'lim' => '1 lần/ngày.' ),
				array( 't' => 'Xưởng kế hoạch bài dạy', 'u' => '/xuong-ke-hoach-bai-day/', 'who' => 'Giáo viên ôn thi', 'use' => array( 'Chọn môn, lớp, tick yêu cầu cần đạt → soạn theo khung CV 2345 (TH) / CV 5512 (THCS) → AI nhận xét 5 tiêu chí.' ), 'adm' => array(), 'lim' => '2 lần nhận xét/ngày.' ),
				array( 't' => 'Năng lực số', 'u' => '/nang-luc-so/', 'who' => 'Giáo viên ôn thi', 'use' => array( 'Mức theo khối lớp (CV 3456), khung TT 02/2025 cho học sinh, TT 18/2026 cho giáo viên (#giao-vien), 61 ví dụ tích hợp theo môn.' ), 'adm' => array(), 'lim' => 'Ví dụ ghi rõ "CVC biên soạn bằng AI".' ),
				array( 't' => 'Bài mẫu có chú giải', 'u' => '/bai-mau-cham/', 'who' => 'Người ôn thi viết', 'use' => array( 'Bài tốt và bài yếu của cùng câu, chú giải là kết quả chấm thật.' ), 'adm' => array(), 'lim' => '15 câu đã đăng.' ),
				array( 't' => 'Lộ trình 21 ngày qua email', 'u' => '/lo-trinh-on-thi-viet/', 'who' => 'Người đã xác minh email', 'use' => array( 'Tự tham gia, chọn khung giờ; mỗi ngày 1 email một việc; 5 email liên tiếp không hoạt động thì tự dừng.' ), 'adm' => array( 'Thu thập tin → Email' => $t( 'email' ) ), 'lim' => '' ),
			),
		),
		array(
			'id'    => 'tap-giang',
			'title' => 'Thi thực hành giảng dạy (vòng 2)',
			'lead'  => 'Tập như thi thật, tự chấm, AI nhận xét lời giảng; sau này có giáo viên thật góp ý.',
			'items' => array(
				array( 't' => 'Danh sách bài SGK bốc thăm (thi giảng vòng 2)', 'u' => '', 'who' => 'Tự động khi thu thập danh mục vòng 2', 'use' => array( 'Văn bản ôn tập vòng 2 liệt kê sách giáo khoa + bài (VD QĐ 9083 Thượng Cát) được trích theo Cấp học → Vị trí → Sách → Bài, đối chiếu nguyên văn từng tên bài.', 'Trang tin hiện danh sách bài theo vị trí + nút tìm sách trên taphuan.nxbgd.vn; không đăng lại nội dung sách.', 'Phòng tập giảng tự có kỳ "tin-{id}": chọn vị trí → bốc 1 bài đúng danh sách.' ), 'adm' => array( 'Hướng dẫn thí sinh / triệu tập có "thực hành giảng dạy" được đọc tự động (thời gian chuẩn bị, số giám khảo, điểm từng phần).', 'Văn bản không đi qua bộ thu thập: lưu file chữ rồi chạy php artisan practice:apply {id tin} --text=... (thêm --dry để xem trước).' ), 'lim' => 'Văn bản trộn (danh mục văn bản vòng 1 + danh sách bài vòng 2 trong cùng file, VD Nghĩa Đô) vẫn trích theo cách cũ – danh sách bài chưa tách.' ),
				array( 't' => 'Phòng tập giảng 30 phút', 'u' => '/phong-tap-giang/', 'who' => 'Người ôn (không cần đăng nhập)', 'use' => array( 'Chọn kỳ thi (Đông Ngạc cài sẵn), môn, lớp → bốc thăm nội dung đúng lớp → phiếu chuẩn bị (hết giờ tự khóa).', 'Giảng theo đồng hồ từng hoạt động, có thẻ "học sinh giả định"; Kết thúc → bảng chúc mừng.', 'Tự chấm phiếu 100 điểm (phần đo được máy tính) → một việc cần sửa; xem lại video theo mốc.' ), 'adm' => array(), 'lim' => 'Video chỉ lưu trên máy người tập (7 ngày). Đổi kỳ thi cài sẵn: setting teaching_practice.presets.' ),
				array( 't' => 'AI nhận xét bài giảng', 'u' => '/phong-tap-giang/', 'who' => 'Người đã đăng nhập, đã xác minh email', 'use' => array( 'Tick "Ghi lời giảng thành chữ" ở bước thiết lập (hoặc tự gõ tóm tắt sau khi giảng) → "Nhờ AI nhận xét".', 'Nhận: mức đánh giá 7 nhóm có trích dẫn, 3 việc nên sửa, câu nên nói lại.' ), 'adm' => array(), 'lim' => '2 lượt/ngày (teaching_practice.review_per_day), ~$0,003/lượt, chỉ lưu kết quả. Chưa thử trên điện thoại thật.' ),
				array( 't' => 'Lưu video vào Google Drive', 'u' => '/phong-tap-giang/', 'who' => 'Người tập có tài khoản Google', 'use' => array( 'Bấm "Lưu vào Google Drive" ở bảng chúc mừng → video vào thư mục "Công Viên Chức – Tập giảng" của chính họ; danh sách "Video tập giảng của tôi".' ), 'adm' => array(), 'lim' => 'ĐANG TẮT – cần bật Google Drive API + scope drive.file trong Google Cloud Console rồi bật setting teaching_practice.drive_enabled.' ),
				array( 't' => 'Tin tuyển cộng tác viên (giáo viên, thủ khoa)', 'u' => '/tuyen-dung/cong-tac-vien-cong-vien-chuc/', 'who' => 'Giáo viên đang dạy, thủ khoa / điểm cao vòng 1', 'use' => array( 'Bật "Hiện tin tuyển cộng tác viên" ở tab Giáo viên góp ý → trang tin + 2 trang vị trí có dữ liệu việc làm cho Google, thẻ nổi bật ở trang tuyển dụng, tin giáo viên, phòng tập giảng.', 'Người đăng ký chọn vai trò ở /dang-ky-giao-vien-gop-y/, tick 5 cam kết; quản trị đối chiếu minh chứng, gửi thỏa thuận ký rồi mới kích hoạt.' ), 'adm' => array( 'Thu thập tin → Giáo viên góp ý' => $t( 'giao-vien-gop-y' ) ), 'lim' => 'Không phải tin tuyển dụng viên chức – không tính vào số tin, báo cáo, email báo tin. Tắt công tắc → tin hết hạn và báo Google gỡ.' ),
				array( 't' => 'Ứng viên tiêu biểu tháng', 'u' => '/ung-vien-tieu-bieu/', 'who' => 'Người ôn', 'use' => array( 'Điểm tổng hợp = 50% chuyên cần + 50% thi trắc nghiệm; cần đủ số ngày học và 3 đề thi thử trong tháng.', 'Hết tháng: tab Tiêu biểu tháng → kiểm tra tay top 3 → Trao (30 ngày gói ôn + lời mời cộng tác viên 90 ngày).', 'Quảng bá: trang chủ, cột phải tuyển dụng, vinh danh, trang kết quả thi (vị trí cá nhân, còn bao nhiêu điểm vào top 3).' ), 'adm' => array( 'Thu thập tin → Tiêu biểu tháng' => $t( 'tieu-bieu' ) ), 'lim' => 'Số ngày học tối thiểu: setting featured.min_days (mặc định 5).' ),
				array( 't' => 'Giáo viên góp ý (A chấm video, B gọi 1-1)', 'u' => '/dang-ky-giao-vien-gop-y/', 'who' => 'Giáo viên đăng ký; người tập trả theo lượt', 'use' => array( 'Gửi link trang đăng ký cho giáo viên → duyệt hồ sơ, chọn hạng ở tab Giáo viên góp ý.', 'Khi có giáo viên + cổng thanh toán: bật công tắc A / B.' ), 'adm' => array( 'Thu thập tin → Giáo viên góp ý' => $t( 'giao-vien-gop-y' ) ), 'lim' => 'Mới xong bước 1 (hồ sơ, giá, duyệt). Chưa bán được: chưa có đơn hàng, chấm video, đặt lịch (M2–M5).' ),
			),
		),
		array(
			'id'    => 'cong-dong',
			'title' => 'Cộng đồng, chuyên gia, chia sẻ',
			'lead'  => 'Tôn vinh trước, quyền lợi sau.',
			'items' => array(
				array( 't' => 'Kinh nghiệm kỳ thi', 'u' => '/kinh-nghiem-thi/', 'who' => 'Người đã thi', 'use' => array( 'Kể lại cấu trúc đề, câu nhớ được (vòng trắc nghiệm) hoặc câu tự luận + phần thi + điểm (?vong=viet); hiện trên trang tin và trang đề.' ), 'adm' => array( 'Thu thập tin → Kinh nghiệm kỳ thi' => $t( 'kinh-nghiem-thi' ) ), 'lim' => 'Quản trị duyệt trước khi hiện.' ),
				array( 't' => 'Chuyên gia xác minh đáp án', 'u' => '/dang-ky-chuyen-gia/', 'who' => 'Giáo viên, người có chuyên môn', 'use' => array( 'Đăng ký → được duyệt → xác minh đáp án câu thí sinh nhớ lại tại /chuyen-gia/xac-minh/ (bắt buộc ghi căn cứ Điều).' ), 'adm' => array( 'Thu thập tin → Chuyên gia' => $t( 'chuyen-gia' ) ), 'lim' => '' ),
				array( 't' => 'Hồ sơ người đóng góp, Mời bạn bè', 'u' => '/vinh-danh/', 'who' => 'Người dùng', 'use' => array( '/nguoi-dong-gop/{id}/ hiện đóng góp + thẻ tôn vinh; /tai-khoan/moi-ban-be/ tạo link mời, mời thành công được cộng ngày gói.' ), 'adm' => array(), 'lim' => '' ),
			),
		),
		array(
			'id'    => 'tai-khoan',
			'title' => 'Tài khoản người dùng',
			'lead'  => 'Đăng nhập bằng email hoặc Google. Trang /tai-khoan/{mục}/.',
			'items' => array(
				array( 't' => 'Các mục trong tài khoản', 'u' => '/tai-khoan/', 'who' => 'Người đã đăng nhập', 'use' => array( 'Tổng quan, Hồ sơ chinh phục, Hồ sơ, Mục tiêu, Lộ trình, Đánh dấu, Lịch sử thi, Khóa học của tôi, Tài liệu đã mua, Gợi ý, Việc làm phù hợp, Thông báo, Chứng chỉ, Bảo mật, Mời bạn bè.' ), 'adm' => array( 'Người dùng' => $a( 'users' ), 'Người dùng & hoạt động' => $a( 'nguoi-dung' ) ), 'lim' => 'Email phải xác minh mới dùng các tính năng AI, chấm bài.' ),
			),
		),
		array(
			'id'    => 'email',
			'title' => 'Email',
			'lead'  => 'Mọi email đi qua bộ điều phối: tối đa 3 email/tuần/người (lộ trình 21 ngày tính riêng), có hủy đăng ký.',
			'items' => array(
				array( 't' => 'Email giữ chân, nhắc ôn, báo tin, mời quay lại', 'u' => '/hop-thu/', 'who' => 'Người dùng có email', 'use' => array( 'Câu hỏi trong email bấm trả lời được, đáp án hiện ở /hop-thu/.' ), 'adm' => array( 'Thu thập tin → Email' => $t( 'email' ) ), 'lim' => 'Gửi qua AWS SES. Đăng nhập Google cấu hình ở cùng tab.' ),
			),
		),
		array(
			'id'    => 'thu-phi',
			'title' => 'Thu phí & thanh toán',
			'lead'  => 'Không khóa trang lấy khách từ Google. Chỉ khóa khi người dùng có cách mua (cổng thanh toán đã cấu hình).',
			'items' => array(
				array( 't' => 'Cổng thanh toán SePay / VNPay', 'u' => '', 'who' => 'Quản trị', 'use' => array( 'Nhập thông tin tài khoản nhận / khóa VNPay ở Cấu hình → Thanh toán.', 'Kiểm thử bằng chế độ force với tài khoản tmp-*@example.com trước khi bật thật.' ), 'adm' => array( 'Thanh toán' => $a( 'thanh-toan' ), 'Đơn hàng' => $a( 'orders' ) ), 'lim' => 'CHƯA cấu hình – chưa có đơn hàng nào.' ),
				array( 't' => 'Công tắc thu phí theo tính năng', 'u' => '/goi-on-thi/', 'who' => 'Quản trị', 'use' => array( 'Mỗi tính năng có chế độ 0 (tắt) / 1 (bật khi có cổng thanh toán) / force (chỉ kiểm thử) và mức miễn phí.', 'Thứ tự bật đề xuất: cổng thanh toán → exam_syllabus + exam_practice → sau 2–4 tuần xem số lần chạm khóa rồi bật exam_review, bank_practice.' ), 'adm' => array( 'Thu phí' => $a( 'thu-phi' ) ), 'lim' => 'Tắt về 0 là mở lại ngay; người đã mua giữ quyền.' ),
			),
		),
		array(
			'id'    => 'quan-tri',
			'title' => 'Công cụ quản trị khác',
			'lead'  => '',
			'items' => array(
				array( 't' => 'Thu thập tin – các tab', 'u' => '', 'who' => 'Biên tập viên', 'use' => array( 'Hàng chờ (duyệt tin máy thu), Tạo tin từ tệp, Chưa đăng được, Tiêu đề cần sửa, Nguồn & chỉ số, Kiểm tra mẫu, Chỉ số tuần, Google Indexing, Tình trạng index, Câu tư duy & xã hội.' ), 'adm' => array( 'Thu thập tin' => $a( 'thu-thap' ) ), 'lim' => '' ),
				array( 't' => 'Theo dõi việc chạy nền (sinh câu hỏi, OCR)', 'u' => '', 'who' => 'Quản trị', 'use' => array( 'Thu thập tin → Ôn tập & văn bản: dòng đầu trang cho biết số văn bản đang OCR, số lượt sinh nội dung đang chạy (0 = đã xong hết) và số câu chờ duyệt.', 'Bấm vào một văn bản để xem từng lượt sinh: số nhóm xong, câu tự đăng / chờ duyệt / bị loại, lỗi nếu có.', 'Câu chờ duyệt: bấm "Chờ duyệt: N câu hỏi" để duyệt từng câu.' ), 'adm' => array( 'Ôn tập & văn bản' => $t( 'on-tap' ) ), 'lim' => 'Hệ thống xử lý nền mỗi phút; lỗi mạng tạm thời tự thử lại.' ),
				array( 't' => 'Xưởng tài liệu, Thiết kế sách, Tài liệu tải lên', 'u' => '', 'who' => 'Biên tập viên', 'use' => array( 'Sinh tài liệu / sách bằng AI có kiểm chứng; bìa sách tự động; duyệt tài liệu người dùng tải lên.' ), 'adm' => array( 'Xưởng tài liệu' => $a( 'tai-lieu-ai' ), 'Thiết kế sách' => $a( 'thiet-ke-sach' ), 'Tài liệu tải lên' => $a( 'tai-lieu-tai-len' ) ), 'lim' => '' ),
				array( 't' => 'Người dùng & hoạt động', 'u' => '', 'who' => 'Quản trị', 'use' => array( 'Theo dõi người dùng mới, hoạt động, nguồn đến.' ), 'adm' => array( 'Người dùng & hoạt động' => $a( 'nguoi-dung' ) ), 'lim' => '' ),
				array( 't' => 'Nhật ký thay đổi', 'u' => '', 'who' => 'Quản trị', 'use' => array( 'Mọi thay đổi dữ liệu quan trọng (duyệt, xóa, đổi cấu hình, sửa số liệu) ghi vào audit_logs; tiến độ kỹ thuật ở docs/handoff/TIEN-DO.md trong kho backend.' ), 'adm' => array(), 'lim' => '' ),
			),
		),
	);
}

/** Trạng thái công tắc lấy trực tiếp từ hệ thống. */
function cvc_guide_status(): array {
	$out = array();
	$pw  = cvc_admin_api_get( '/api/admin/paywall' );
	if ( ! empty( $pw['ok'] ) ) {
		$d     = (array) ( $pw['data']['data'] ?? array() );
		$out[] = array( 'Cổng thanh toán', ! empty( $d['payment_ready'] ), ! empty( $d['payment_ready'] ) ? 'Đã cấu hình' : 'Chưa cấu hình', cvc_admin_url( 'thanh-toan' ) );
		foreach ( (array) ( $d['features'] ?? array() ) as $f ) {
			$mode  = (string) ( $f['mode'] ?? '0' );
			$txt   = 'force' === $mode ? 'Kiểm thử (force)' : ( '1' === $mode ? ( ! empty( $f['active'] ) ? 'Đang thu phí' : 'Bật – chờ cổng thanh toán' ) : 'Miễn phí' );
			$out[] = array( 'Thu phí: ' . (string) $f['label'], ! empty( $f['active'] ), $txt, cvc_admin_url( 'thu-phi' ) );
		}
	}
	$mt = cvc_admin_api_get( '/api/admin/mentors', array( 'status' => 'active' ) );
	if ( ! empty( $mt['ok'] ) ) {
		$c     = (array) ( $mt['data']['data']['config'] ?? array() );
		$n     = (int) ( $mt['data']['data']['counts']['active'] ?? 0 );
		$p     = (int) ( $mt['data']['data']['counts']['pending'] ?? 0 );
		$link  = cvc_admin_url( 'thu-thap', null, array( 'xem' => 'giao-vien-gop-y' ) );
		$out[] = array( 'Giáo viên góp ý – A chấm video', ! empty( $c['async_enabled'] ), ! empty( $c['async_enabled'] ) ? 'Bật' : 'Tắt', $link );
		$out[] = array( 'Giáo viên góp ý – B gọi 1-1', ! empty( $c['live_enabled'] ), ! empty( $c['live_enabled'] ) ? 'Bật' : 'Tắt', $link );
		$out[] = array( 'Giáo viên góp ý – hồ sơ', $n > 0, $n . ' đang nhận lượt · ' . $p . ' chờ duyệt', $link );
	}
	if ( function_exists( 'cvc_tp_data' ) ) {
		$drive = ! empty( cvc_tp_data()['drive'] );
		$out[] = array( 'Phòng tập giảng – lưu video vào Google Drive', $drive, $drive ? 'Bật' : 'Tắt (chờ bật Drive API)', function_exists( 'cvc_tp_url' ) ? cvc_tp_url() : '' );
	}
	return $out;
}

function cvc_admin_render_guide(): void {
	$secs   = cvc_guide_sections();
	$status = cvc_guide_status();
	$home   = home_url();
	$count  = array_sum( array_map( static fn ( $s ) => count( $s['items'] ), $secs ) );
	?>
	<style>
	.gd-toc{display:flex;flex-wrap:wrap;gap:6px}.gd-toc a{padding:5px 10px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;font-size:13px;font-weight:700;color:#14365a;text-decoration:none}
	.gd-st{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:8px}
	.gd-st a{display:flex;justify-content:space-between;gap:8px;align-items:center;padding:8px 10px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;font-size:13.5px;color:#1e293b;text-decoration:none}
	.gd-pill{font:700 12px/1 Arial,sans-serif;padding:4px 8px;border-radius:999px;white-space:nowrap}.gd-on{background:#e3f1e9;color:#1f5e42}.gd-off{background:#f1f5f9;color:#475569}
	.gd-sec>summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;gap:8px;align-items:baseline}.gd-sec>summary::-webkit-details-marker{display:none}
	.gd-sec>summary h2{margin:0;font-size:18px;font-weight:900;color:#14365a}.gd-sec>summary span{font-size:13px;color:#64748b}
	.gd-items{display:grid;gap:10px;margin-top:10px}
	.gd-it{border-top:1px solid #e2e8f0;padding-top:10px;display:grid;gap:4px;font-size:14px;line-height:1.55}
	.gd-it h3{margin:0;font-size:15.5px;font-weight:800;color:#0f172a;display:flex;flex-wrap:wrap;gap:6px;align-items:baseline}
	.gd-it h3 a{font-size:13px;font-weight:600;color:#1d4ed8;word-break:break-all}
	.gd-it ol{margin:2px 0 0;padding-left:20px;list-style:decimal}.gd-it li{margin:2px 0}
	.gd-meta{font-size:13px;color:#475569}.gd-meta a{color:#1d4ed8;text-decoration:underline}
	.gd-lim{font-size:13px;background:#fdf6e7;border-radius:8px;padding:5px 8px;color:#5b4520}
	.gd-it[hidden],.gd-sec[hidden]{display:none}
	</style>
	<header>
		<h1 class="text-2xl font-black text-ink">Hướng dẫn &amp; tính năng</h1>
		<p class="text-sm text-ink-muted"><?php echo (int) $count; ?> mục tính năng của Công Viên Chức: đường dẫn, người dùng làm gì, quản trị ở đâu, giới hạn và công tắc. Trạng thái công tắc bên dưới lấy trực tiếp từ hệ thống.</p>
	</header>

	<?php if ( $status ) : ?>
	<section class="dz-card space-y-2" aria-labelledby="gd-st-h">
		<h2 id="gd-st-h" class="text-lg font-black text-ink">Trạng thái công tắc</h2>
		<div class="gd-st">
			<?php foreach ( $status as $s ) : ?>
				<a href="<?php echo esc_url( (string) $s[3] ); ?>"><span><?php echo esc_html( (string) $s[0] ); ?></span><span class="gd-pill <?php echo $s[1] ? 'gd-on' : 'gd-off'; ?>"><?php echo esc_html( (string) $s[2] ); ?></span></a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<div class="dz-card space-y-3">
		<label for="gd-q" class="text-sm font-bold text-ink">Tìm tính năng</label>
		<input id="gd-q" type="search" class="<?php echo esc_attr( cvc_admin_input_class() ); ?>" placeholder="VD: chấm bài, Drive, thu phí, email…" autocomplete="off">
		<nav class="gd-toc" aria-label="Các nhóm tính năng">
			<?php foreach ( $secs as $s ) : ?><a href="#gd-<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['title'] ); ?></a><?php endforeach; ?>
		</nav>
	</div>

	<?php foreach ( $secs as $s ) : ?>
		<details class="dz-card gd-sec" id="gd-<?php echo esc_attr( $s['id'] ); ?>" open>
			<summary><h2><?php echo esc_html( $s['title'] ); ?></h2><span><?php echo count( $s['items'] ); ?> mục</span></summary>
			<?php if ( '' !== $s['lead'] ) : ?><p class="text-sm text-ink-muted" style="margin:6px 0 0"><?php echo esc_html( $s['lead'] ); ?></p><?php endif; ?>
			<div class="gd-items">
				<?php foreach ( $s['items'] as $it ) : ?>
					<article class="gd-it">
						<h3><?php echo esc_html( $it['t'] ); ?><?php if ( '' !== $it['u'] ) : ?> <a href="<?php echo esc_url( $home . $it['u'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $it['u'] ); ?> ↗</a><?php endif; ?></h3>
						<p class="gd-meta">Dành cho: <?php echo esc_html( $it['who'] ); ?></p>
						<ol><?php foreach ( $it['use'] as $u ) : ?><li><?php echo esc_html( $u ); ?></li><?php endforeach; ?></ol>
						<?php if ( $it['adm'] ) : ?>
							<p class="gd-meta">Quản trị: <?php echo implode( ' · ', array_map( static fn ( $l, $u ) => '<a href="' . esc_url( $u ) . '">' . esc_html( $l ) . '</a>', array_keys( $it['adm'] ), $it['adm'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
						<?php if ( '' !== $it['lim'] ) : ?><p class="gd-lim"><?php echo esc_html( $it['lim'] ); ?></p><?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
		</details>
	<?php endforeach; ?>
	<p class="text-xs text-ink-muted">Cập nhật 23/12/2026. Thêm tính năng mới thì sửa inc/admin/feature-guide.php.</p>
	<script>
	(function(){var q=document.getElementById('gd-q');if(!q)return;function norm(s){return(s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d');}
	q.addEventListener('input',function(){var v=norm(q.value.trim());document.querySelectorAll('.gd-sec').forEach(function(sec){var any=false;sec.querySelectorAll('.gd-it').forEach(function(it){var ok=!v||norm(it.textContent).indexOf(v)>=0;it.hidden=!ok;if(ok)any=true;});sec.hidden=!any;if(v&&any)sec.open=true;});});})();
	</script>
	<?php
}
