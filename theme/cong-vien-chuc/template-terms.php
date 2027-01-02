<?php
/**
 * /dieu-khoan-su-dung/ - Điều khoản sử dụng (28/10/2026; 25/12/2026 thêm dịch vụ có phí, thiết bị, dịch vụ chuyên gia – anh Nhật chốt).
 * Mô tả đúng các chức năng đang có (tài khoản email/Google, xác minh email, ôn thi, tải đề PDF, AI Coach,
 * tin tuyển dụng thu thập từ nguồn chính thức, tài khoản đơn vị, đề có phí). Cập nhật khi thay đổi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_tos_updated = '27/12/2026';
cvc_seo_set_title( 'Điều khoản sử dụng' );
cvc_seo_set_description( 'Điều khoản sử dụng congvienchuc.com: tài khoản, nội dung tham khảo, đề thi và AI Coach, quyền sở hữu nội dung, hành vi bị cấm, đơn vị tuyển dụng, dịch vụ có phí và liên hệ.' );
cvc_seo_set_canonical( home_url( '/dieu-khoan-su-dung/' ) );

get_header();
?>
<style>
.pp{background:#f6f5f1;font-family:"Times New Roman",Tinos,Times,serif;color:#1d2733}
.pp-wrap{max-width:860px;margin:0 auto;padding:18px 16px 56px}
.pp-card{background:#fff;border:1px solid #dfe4e8;border-radius:18px;padding:26px 28px;box-shadow:0 10px 30px #0a1d330d}
.pp h1{margin:0 0 6px;color:#0a1d33;font-size:30px;line-height:1.2}
.pp .pp-meta{margin:0 0 18px;color:#55657a;font-size:15px}
.pp h2{margin:26px 0 8px;color:#0a1d33;font-size:21px;border-left:4px solid #c9a052;padding-left:10px}
.pp p,.pp li{font-size:17px;line-height:1.65}
.pp ul{padding-left:22px;margin:6px 0 10px}
.pp li{margin-bottom:5px}
.pp a{color:#204f7c}
.pp-toc{margin:0 0 6px;padding:12px 16px;background:#fbfaf7;border:1px solid #efe7d6;border-radius:12px}
.pp-toc ol{margin:0;padding-left:20px;columns:2;column-gap:28px}
.pp-toc li{font-size:15.5px;margin-bottom:3px}
@media (max-width:600px){.pp-card{padding:18px 16px}.pp h1{font-size:25px}.pp-toc ol{columns:1}}
</style>
<main id="main" class="pp">
	<div class="pp-wrap">
		<?php
		cvc_render_breadcrumbs(
			array(
				array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ),
				array( 'label' => 'Điều khoản sử dụng' ),
			)
		);
		?>
		<article class="pp-card">
			<h1>Điều khoản sử dụng</h1>
			<p class="pp-meta">Cập nhật lần cuối: <?php echo esc_html( $cvc_tos_updated ); ?> · Áp dụng cho congvienchuc.com và api.congvienchuc.com</p>

			<nav class="pp-toc" aria-label="Mục lục">
				<ol>
					<li><a href="#pham-vi">Phạm vi và chấp nhận</a></li>
					<li><a href="#tai-khoan">Tài khoản</a></li>
					<li><a href="#noi-dung">Nội dung mang tính tham khảo</a></li>
					<li><a href="#on-thi">Đề thi, ngân hàng câu hỏi và AI Coach</a></li>
					<li><a href="#so-huu">Quyền đối với nội dung</a></li>
					<li><a href="#cam">Hành vi không được phép</a></li>
					<li><a href="#don-vi">Tài khoản đơn vị tuyển dụng</a></li>
					<li><a href="#co-phi">Dịch vụ có phí</a></li>
					<li><a href="#chuyen-gia">Dịch vụ chuyên gia</a></li>
					<li><a href="#email">Email và thông báo</a></li>
					<li><a href="#cham-dut">Tạm ngừng, chấm dứt</a></li>
					<li><a href="#trach-nhiem">Giới hạn trách nhiệm</a></li>
					<li><a href="#thay-doi">Thay đổi điều khoản</a></li>
					<li><a href="#lien-he">Liên hệ</a></li>
				</ol>
			</nav>

			<h2 id="pham-vi">1. Phạm vi và chấp nhận</h2>
			<p>Công Viên Chức (congvienchuc.com) là nền tảng tra cứu văn bản pháp luật, ôn thi trắc nghiệm, tổng hợp thông tin tuyển dụng công chức, viên chức và các công cụ hỗ trợ ôn tập. Khi tạo tài khoản (bằng email hoặc bằng Google) hoặc sử dụng các chức năng của trang, bạn đồng ý với Điều khoản sử dụng này và <a href="<?php echo esc_url( home_url( '/chinh-sach-bao-mat/' ) ); ?>">Chính sách bảo mật</a>. Nếu không đồng ý, vui lòng không sử dụng dịch vụ.</p>

			<h2 id="tai-khoan">2. Tài khoản</h2>
			<ul>
				<li>Bạn cung cấp họ tên và email chính xác, thuộc quyền sử dụng của bạn. Mỗi tài khoản chỉ dành cho <b>một người</b>; không chia sẻ, cho mượn, cho thuê hoặc mua bán tài khoản, kể cả tài khoản đã mua gói ôn thi, Vé kỳ thi hay lượt AI chấm.</li>
				<li>Tài khoản miễn phí đăng nhập trên <b>1 thiết bị</b> tại một thời điểm. Tài khoản có gói ôn thi hoặc Vé kỳ thi còn hạn dùng đồng thời trên <b>tối đa 2 thiết bị</b>; khi đăng nhập thêm thiết bị mới, thiết bị dùng lâu nhất sẽ bị đăng xuất.</li>
				<li>Bạn xem và đăng xuất từ xa các thiết bị tại Tài khoản → Bảo mật &amp; thiết bị. Để giới hạn này hoạt động, hệ thống ghi nhận loại thiết bị, trình duyệt, địa chỉ IP và thời điểm đăng nhập (xem <a href="<?php echo esc_url( home_url( '/chinh-sach-bao-mat/' ) ); ?>">Chính sách bảo mật</a>).</li>
				<li>Bạn tự bảo mật mật khẩu và chịu trách nhiệm về hoạt động phát sinh từ tài khoản của mình. Khi phát hiện tài khoản bị dùng trái phép, hãy đổi mật khẩu và báo cho chúng tôi.</li>
				<li>Tài khoản đăng ký bằng email cần <b>xác minh email</b> trước khi làm bài thi, dùng ngân hàng câu hỏi, tải đề PDF và nhận bản tin. Tài khoản đăng nhập bằng Google được xác minh qua Google.</li>
				<li>Đăng nhập bằng Google: chúng tôi chỉ nhận họ tên, email và mã định danh tài khoản Google để tạo / đăng nhập tài khoản; không nhận mật khẩu Google của bạn.</li>
			</ul>

			<h2 id="noi-dung">3. Nội dung mang tính tham khảo</h2>
			<ul>
				<li>Văn bản pháp luật, thông báo tuyển dụng và các thông tin khác được thu thập, trích xuất và tóm tắt từ nguồn công khai (ưu tiên cổng thông tin chính thức của cơ quan nhà nước). Quá trình này có thể chậm, thiếu hoặc sai sót.</li>
				<li>Thông tin trên trang <b>chỉ mang tính tham khảo</b>. Trước khi nộp hồ sơ hoặc áp dụng một quy định, bạn cần đối chiếu văn bản, thông báo gốc của cơ quan ban hành (đường dẫn nguồn và tệp gốc được hiển thị tại từng tin, từng văn bản).</li>
				<li>Tin tuyển dụng chưa rõ hạn nộp được ghi rõ "Chưa rõ hạn nộp" và tự ẩn sau một thời gian; số chỉ tiêu, điều kiện, lịch thi luôn căn cứ theo thông báo của cơ quan tuyển dụng.</li>
				<li>Nội dung trên trang không phải là tư vấn pháp lý.</li>
			</ul>

			<h2 id="on-thi">4. Đề thi, ngân hàng câu hỏi và AI Coach</h2>
			<ul>
				<li>Đề luyện tập, đề thi thử và ngân hàng câu hỏi do Công Viên Chức biên soạn để ôn tập, <b>không phải đề thi chính thức</b> của bất kỳ kỳ thi nào. Đáp án và căn cứ có thể có sai sót; bạn có thể dùng chức năng "Báo câu sai" để chúng tôi kiểm tra.</li>
				<li>AI Coach là công cụ hỗ trợ dùng trí tuệ nhân tạo; câu trả lời có thể không chính xác hoặc chưa cập nhật. Hãy kiểm tra lại với văn bản pháp luật gốc.</li>
				<li>Kết quả luyện tập, điểm số, bảng xếp hạng chỉ dùng để tự đánh giá, không có giá trị xác nhận năng lực.</li>
			</ul>

			<h2 id="so-huu">5. Quyền đối với nội dung</h2>
			<ul>
				<li>Văn bản quy phạm pháp luật, văn bản hành chính và thông tin thời sự thuần túy không thuộc đối tượng bảo hộ quyền tác giả theo Luật Sở hữu trí tuệ; chúng tôi trình bày lại để dễ tra cứu và luôn dẫn nguồn.</li>
				<li>Câu hỏi, lời giải, bộ đề, đề PDF, bài tóm tắt, giao diện, logo và các nội dung do Công Viên Chức biên soạn thuộc quyền của Công Viên Chức. Bạn được dùng cho mục đích học tập cá nhân; không sao chép hàng loạt, bán lại, đăng tải lại hoặc phân phối cho mục đích thương mại khi chưa có đồng ý bằng văn bản.</li>
				<li>Đề PDF được hạn chế sao chép, chỉnh sửa và gắn mã tải xuống; không tìm cách gỡ các hạn chế này.</li>
			</ul>

			<h2 id="cam">6. Hành vi không được phép</h2>
			<ul>
				<li>Dùng công cụ tự động (bot, scraper) để thu thập dữ liệu hàng loạt, vượt các giới hạn truy cập, hoặc gây quá tải hệ thống.</li>
				<li>Tấn công, dò quét lỗ hổng, truy cập trái phép vào tài khoản hoặc dữ liệu của người khác.</li>
				<li>Mạo danh cơ quan, tổ chức, cá nhân; đăng thông tin tuyển dụng giả, sai sự thật hoặc thu phí trái quy định.</li>
				<li>Đăng nội dung vi phạm pháp luật, xúc phạm, lừa đảo, quảng cáo trái phép.</li>
			</ul>

			<h2 id="don-vi">7. Tài khoản đơn vị tuyển dụng</h2>
			<ul>
				<li>Tài khoản đơn vị được xác minh bằng email công vụ hoặc giấy giới thiệu / giấy phép có dấu; quyền đăng và cập nhật thông báo phụ thuộc kết quả xác minh.</li>
				<li>Đơn vị chịu trách nhiệm về tính chính xác, hợp pháp của thông báo tuyển dụng, đính chính và cập nhật do mình đăng.</li>
				<li>Công Viên Chức có thể từ chối, chỉnh sửa định dạng, gắn nhãn hoặc gỡ nội dung không phù hợp, trùng lặp hoặc có dấu hiệu sai sự thật.</li>
			</ul>

			<h2 id="co-phi">8. Dịch vụ có phí</h2>
			<p>Giá cụ thể không ghi trong Điều khoản vì có thể thay đổi; trang Gói ôn thi và trang thanh toán luôn hiện giá, phạm vi và thời hạn trước khi bạn trả tiền.</p>
			<p><b>8.1. Các loại dịch vụ</b></p>
			<ul>
				<li><b>Gói ôn thi 30 / 90 / 365 ngày:</b> mở cho các tin tuyển dụng viên chức giáo viên (từ 02/01/2027; tin ngành khác dùng Vé riêng của kỳ thi, trang Gói ôn thi của tin ghi rõ; người đã có gói trước ngày này vẫn dùng như cũ tới hết hạn) – đề riêng theo tin, đề bám danh mục, phòng thi viết, tải PDF đề, ôn Sổ câu sai, AI Coach tới 40 câu/ngày; kèm 30 / 90 / 300 lượt AI chấm, hết hạn cùng gói. Thời hạn tính từ lúc mở quyền.</li>
				<li><b>Vé kỳ thi:</b> một vị trí của một tin tuyển dụng – đề riêng, đề bám danh mục, phòng thi viết đề số 1–10, PDF của đề đó; kèm 30 lượt AI chấm. Dùng đến hết ngày thi; chưa có lịch thi chính thức thì 180 ngày.</li>
				<li><b>Sách ôn thi (Tủ sách):</b> bán riêng từng cuốn hoặc trọn bộ của một vị trí, không đi kèm gói hay Vé; mua một lần, đọc trọn trên web và tải PDF có tên người mua. Người đang có gói hoặc Vé còn hạn được giảm giá khi mua sách. Người đã có gói hoặc Vé trước ngày 26/12/2026 vẫn đọc Tủ sách kỳ thi như trước tới hết hạn gói / Vé đó. Biểu mẫu luôn miễn phí.</li>
				<li><b>Thêm 10 lượt AI chấm:</b> chấm bài tự luận theo hướng dẫn chấm; dùng trong 365 ngày.</li>
				<li><b>Dịch vụ chuyên gia:</b> theo từng lượt (xem Mục 8a).</li>
			</ul>
			<p><b>8.2. Giá Vé và quyền trừ tiền khi nâng cấp</b></p>
			<ul>
				<li>Giá Vé cố định cho mỗi tin; trong 7 ngày cuối trước ngày thi, Vé có giá nước rút thấp hơn vì chỉ còn ít ngày sử dụng. Giá hiện tại hiển thị trên thẻ Vé. Người đã mua trước ngày 27/12/2026 giữ nguyên quyền lợi và thời hạn đã mua.</li>
				<li>Một số tin tuyển dụng có giá Vé riêng (ví dụ tin của Ban Quản lý dự án), hiển thị trên thẻ Vé của tin. Gói ôn thi không mở nội dung riêng của các tin này; người đang có gói còn hạn vào thời điểm tin được đặt giá riêng vẫn dùng được tới hết hạn gói đó. Vé của tin có giá riêng không được tính để trừ tiền khi nâng cấp lên gói.</li>
				<li>Gói chuyên sâu / chuyên sâu 1-1 (chuyên gia thật chấm bài, phỏng vấn thử, hướng dẫn riêng): nội dung, số buổi và giá ghi rõ trước khi thanh toán. Sau khi thanh toán, Vé kỳ thi của tin và lượt AI chấm kèm theo mở ngay; Công Viên Chức liên hệ qua email trong 3 ngày làm việc để xếp chuyên gia và lịch. Nếu không bố trí được chuyên gia trước ngày thi, bạn được hoàn phần chênh lệch giữa giá gói và giá Vé của tin (Vé vẫn giữ).</li>
				<li>Vé thứ hai trở đi được giảm theo tỷ lệ hiển thị tại thời điểm mua.</li>
				<li>Khi nâng cấp từ Vé lên gói ôn thi: trừ 100% tiền Vé nếu nâng cấp trong 14 ngày kể từ ngày mua Vé, sau đó trừ 50%. Số tiền được trừ hiện trên thẻ gói trước khi thanh toán.</li>
			</ul>
			<p><b>8.3. Phần miễn phí</b></p>
			<p>Một số nội dung luôn miễn phí (Ôn nhanh 10 câu, Bài ôn hôm nay, đề 1 của mỗi bộ đề PDF, email báo tin tuyển dụng). Phần làm thử của các tính năng thu phí do Công Viên Chức quy định và có thể thay đổi, gồm cả hạn mức số câu làm thử mỗi ngày tính chung cho mọi đề có phí (từ 27/12/2026); mức đang áp dụng hiện ở bảng so sánh trên trang <a href="<?php echo esc_url( home_url( '/goi-on-thi/' ) ); ?>">Gói ôn thi</a>.</p>
			<p><b>8.4. Thanh toán và mở quyền</b></p>
			<ul>
				<li>Bên nhận tiền và cung cấp các gói, Vé, lượt AI, dịch vụ chuyên gia: cá nhân <b>KHONG VAN NHAT</b>, vận hành Công Viên Chức. Liên hệ: <a href="mailto:info@congvienchuc.com">info@congvienchuc.com</a>.</li>
				<li>Thanh toán bằng chuyển khoản VietQR (qua đơn vị trung gian SePay) hoặc VNPay khi cổng này đang mở. Công Viên Chức không lưu thông tin thẻ, tài khoản ngân hàng hay mật khẩu ngân hàng của bạn.</li>
				<li>Quyền được mở tự động khi hệ thống nhận đủ tiền với đúng nội dung chuyển khoản (mã đơn dạng CVC + 6 ký tự).</li>
				<li>Mã QR của mỗi đơn dùng trong 24 giờ; quá thời hạn, đơn chuyển sang “hết hạn”. Tiền chuyển muộn vào đơn đã hết hạn, đúng nội dung và đủ số tiền, vẫn được ghi nhận và mở quyền.</li>
				<li>Chuyển thiếu: quyền chưa mở; bạn chuyển bổ sung phần còn thiếu với cùng nội dung.</li>
				<li>Ghi sai, thiếu nội dung hoặc đã trả mà chưa được mở quyền: liên hệ <a href="mailto:info@congvienchuc.com">info@congvienchuc.com</a> kèm mã đơn và biên lai để được khớp thủ công.</li>
			</ul>
			<p><b>8.5. Hoàn tiền</b></p>
			<ul>
				<li>Dịch vụ số đã mở quyền sử dụng thì không hoàn tiền, trừ các trường hợp dưới.</li>
				<li>Hoàn lại phần chuyển thừa, hoặc toàn bộ khoản chuyển trùng cho một đơn đã thanh toán, vào đúng tài khoản đã chuyển, trong 7 ngày làm việc kể từ khi bạn liên hệ.</li>
				<li>Đã trả đủ nhưng do lỗi hệ thống không mở được quyền trong 3 ngày: bạn chọn mở quyền thủ công (cộng bù thời hạn đã mất) hoặc hoàn tiền.</li>
				<li>Tài khoản bị thu hồi quyền vì chia sẻ, cho thuê, mua bán tài khoản (Mục 10) thì không hoàn tiền.</li>
			</ul>

			<h2 id="chuyen-gia">8a. Dịch vụ chuyên gia</h2>
			<p>Gồm các dịch vụ trả theo lượt: giáo viên chấm video tập giảng, gọi 1-1 với giáo viên (60 phút), hội đồng thi thử 3 giám khảo, hướng dẫn ôn vòng 1 với thủ khoa.</p>
			<ol>
				<li>Người thực hiện là cộng tác viên độc lập của Công Viên Chức: giáo viên đang dạy, hoặc người đạt thủ khoa / điểm cao vòng 1 trong 24 tháng gần nhất. Công Viên Chức đối chiếu minh chứng và yêu cầu cộng tác viên ký cam kết liêm chính trước khi nhận lượt.</li>
				<li>Nhận xét, điểm của cộng tác viên chỉ để tham khảo khi ôn tập; không phải điểm hay ý kiến của hội đồng thi thật, không bảo đảm kết quả kỳ thi. Cộng tác viên không cung cấp, không hứa hẹn đề thi hay thông tin ngoài phạm vi công khai.</li>
				<li>Giá theo hạng cộng tác viên hiển thị trước khi đặt và được giữ nguyên cho lượt đã đặt.</li>
				<li>Chấm video: bạn gửi đường dẫn video do bạn quản lý quyền chia sẻ; cộng tác viên gửi nhận xét trong 48 giờ kể từ khi nhận lượt. Bạn có thể tắt chia sẻ video sau khi nhận nhận xét.</li>
				<li>Gọi 1-1, hội đồng, thủ khoa: bạn chọn 2–3 khung giờ; cộng tác viên chốt một khung và gửi đường dẫn phòng họp (Google Meet hoặc Zoom). Buổi trao đổi không được ghi hình, trừ khi cả hai bên đồng ý.</li>
				<li>Hủy, đổi lịch: báo trước giờ hẹn ít nhất 12 giờ qua <a href="mailto:info@congvienchuc.com">info@congvienchuc.com</a> thì được đổi lịch hoặc hoàn tiền; báo muộn hơn hoặc vắng mặt không báo thì lượt được tính là đã dùng.</li>
				<li>Cộng tác viên trễ hạn nhận xét, vắng mặt hoặc không có người nhận lượt: bạn được giao lại cho người khác hoặc hoàn toàn bộ tiền, tùy bạn chọn.</li>
				<li>Sau khi hoàn thành, bạn có thể chấm sao cho lượt; cộng tác viên có điểm trung bình thấp có thể bị tạm dừng nhận lượt.</li>
			</ol>

			<h2 id="email">9. Email và thông báo</h2>
			<p>Chúng tôi gửi email cần thiết cho tài khoản (mã xác minh, đặt lại mật khẩu, xác nhận thanh toán) và một số email tùy chọn (chào mừng, bản tin tuần, nhắc ôn, tin tuyển dụng phù hợp). Bạn có thể tắt email tùy chọn tại Tài khoản → Thông báo hoặc bằng liên kết "Hủy nhận" trong mỗi email.</p>
			<ul>
				<li>Email về đơn hàng và quyền đã mua là email giao dịch, gửi cả khi bạn đã tắt email tùy chọn: nhắc đơn đang chờ thanh toán (một lần, khoảng 1 giờ sau khi tạo đơn), xác nhận đã mở quyền, nhắc gói ôn thi còn 7 ngày và còn 1 ngày, lịch hẹn và nhận xét của dịch vụ chuyên gia.</li>
			</ul>

			<h2 id="cham-dut">10. Tạm ngừng, chấm dứt</h2>
			<ul>
				<li>Chúng tôi có thể tạm khóa hoặc chấm dứt tài khoản vi phạm Điều khoản này, sau khi thông báo khi có thể.</li>
				<li>Bạn có thể ngừng sử dụng bất kỳ lúc nào và yêu cầu xóa tài khoản theo hướng dẫn tại Chính sách bảo mật.</li>
				<li>Dịch vụ có thể tạm gián đoạn để bảo trì, nâng cấp hoặc do sự cố ngoài tầm kiểm soát.</li>
				<li>Khi có dấu hiệu tài khoản được chia sẻ, cho thuê hoặc mua bán (ví dụ đăng nhập luân phiên trên nhiều thiết bị khác nhau với tần suất bất thường), Công Viên Chức có thể yêu cầu xác minh, giới hạn thiết bị hoặc thu hồi quyền đã mua; trường hợp thu hồi vì lý do này không hoàn tiền.</li>
				<li>Quyết định thu hồi được báo qua email kèm lý do; bạn có 7 ngày để phản hồi trước khi quyết định có hiệu lực.</li>
			</ul>

			<h2 id="trach-nhiem">11. Giới hạn trách nhiệm</h2>
			<p>Trong phạm vi pháp luật cho phép, Công Viên Chức không chịu trách nhiệm đối với thiệt hại phát sinh từ việc dựa vào thông tin tham khảo trên trang mà không đối chiếu văn bản, thông báo gốc; từ nội dung do đơn vị tuyển dụng hoặc bên thứ ba cung cấp; hoặc từ gián đoạn dịch vụ ngoài tầm kiểm soát hợp lý của chúng tôi.</p>

			<h2 id="thay-doi">12. Thay đổi điều khoản</h2>
			<p>Khi Điều khoản thay đổi, ngày cập nhật ở đầu trang sẽ được thay đổi; thay đổi quan trọng sẽ được thông báo qua email hoặc trên trang. Việc tiếp tục sử dụng sau thời điểm cập nhật đồng nghĩa với việc bạn chấp nhận Điều khoản mới. Điều khoản được hiểu và áp dụng theo pháp luật Việt Nam.</p>

			<h2 id="lien-he">13. Liên hệ</h2>
			<p>Công Viên Chức do cá nhân <b>KHONG VAN NHAT</b> vận hành. Mọi câu hỏi về Điều khoản sử dụng, vui lòng gửi tới <a href="mailto:info@congvienchuc.com">info@congvienchuc.com</a>.</p>
		</article>
	</div>
</main>
<?php
get_footer();
