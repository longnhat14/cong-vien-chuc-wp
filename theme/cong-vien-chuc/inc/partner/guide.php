<?php
/**
 * 26/12/2026 – Nội dung hướng dẫn của Không gian cộng tác viên.
 * Căn cứ pháp lý chỉ dùng đúng các văn bản đã đối chiếu thư viện cho /phong-tap-giang/ (cvc_tp_data()['docs']):
 * NĐ 93/2026 Đ7, NĐ 259/2026 Đ12 + Đ18 k6, TT 24/2026/TT-BNV Đ19, CV 2345, CV 5512 PL IV, TT 30/2026, CV 3456.
 * Phần còn lại là quy trình làm việc của Công Viên Chức (không phải quy định của Hội đồng).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Link văn bản trong thư viện (nếu có), không có thì chữ thường. */
function cvc_pw_doc( string $k, string $text, string $anchor = '' ): string {
	static $docs = null;
	if ( null === $docs ) {
		$docs = function_exists( 'cvc_tp_data' ) ? (array) ( cvc_tp_data()['docs'] ?? array() ) : array();
	}
	$x = $docs[ $k ] ?? null;
	return ! empty( $x['slug'] ) ? '<a href="' . esc_url( cvc_legal_document_url( (string) $x['slug'] ) . $anchor ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>' : esc_html( $text );
}

/** Một bước: [tiêu đề, thời gian gợi ý, nội dung HTML (đã escape), mẹo]. */
function cvc_pw_steps( array $steps ): void {
	echo '<ol class="pw-steps">';
	foreach ( $steps as $i => $s ) {
		echo '<li class="pw-step" style="--i:' . (int) $i . '"><span class="pw-step-n" aria-hidden="true">' . (int) ( $i + 1 ) . '</span><div class="pw-step-b"><div class="pw-step-h"><b>' . esc_html( $s[0] ) . '</b>' . ( '' !== $s[1] ? '<em><i class="fa-regular fa-clock" aria-hidden="true"></i> ' . esc_html( $s[1] ) . '</em>' : '' ) . '</div>'
			. $s[2] // phpcs:ignore WordPress.Security.EscapeOutput -- nội dung cố định, đã escape khi dựng
			. ( ! empty( $s[3] ) ? '<p class="pw-tip"><i class="fa-solid fa-lightbulb" aria-hidden="true"></i><span>' . $s[3] . '</span></p>' : '' ) . '</div></li>'; // phpcs:ignore
	}
	echo '</ol>';
}

function cvc_pw_guide_steps( array $me, array $terms ): void {
	if ( 'chuyen_gia_qlda' === ( $me['role'] ?? '' ) ) { // 27/12/2026: sổ tay chuyên gia Quản lý dự án
		cvc_pw_guide_expert( $terms );
		return;
	}
	$is_tk = 'thu_khoa' === ( $me['role'] ?? '' );
	$hours = (int) ( $terms['review_hours'] ?? 48 );
	$ul    = static fn ( array $li ): string => '<ul>' . implode( '', array_map( static fn ( $x ) => '<li>' . $x . '</li>', $li ) ) . '</ul>';
	$kinds = $is_tk
		? array( 'c' => array( 'C · Hướng dẫn ôn vòng 1', 'fa-trophy' ) )
		: array( 'a' => array( 'A · Chấm video', 'fa-video' ), 'b' => array( 'B · Gọi 1-1', 'fa-headset' ), 'b3' => array( 'B3 · Hội đồng 3 giám khảo', 'fa-people-group' ) );
	?>
	<div class="pw-sec-head"><div><h2>Hướng dẫn chấm từng bước</h2><p>Quy trình làm việc chuẩn của Công Viên Chức. Làm đúng thứ tự giúp nhận xét nhất quán giữa các cộng tác viên và người tập nhận được góp ý dùng được ngay.</p></div></div>
	<div class="pw-callout">
		<i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
		<div><b>Bối cảnh kỳ thi người tập đang chuẩn bị</b>
			<?php
			echo $ul( // phpcs:ignore WordPress.Security.EscapeOutput
				array(
					'Vòng 2 thi tuyển nhà giáo đánh giá năng lực qua thực hành sư phạm; người đứng đầu cơ quan có thẩm quyền tuyển dụng chọn một trong ba hình thức: vấn đáp, thực hành giảng dạy hoặc thi viết (' . cvc_pw_doc( 'nd93', 'NĐ 93/2026/NĐ-CP', '#dieu-7' ) . ', Điều 7). Thời gian, cách chọn bài, có học sinh thật hay không do thông báo của từng Hội đồng quy định.',
					'Trúng tuyển khi điểm vòng 2 đạt từ 50 điểm trở lên, xét từ cao xuống trong chỉ tiêu (' . cvc_pw_doc( 'nd259', 'NĐ 259/2026/NĐ-CP', '#dieu-12' ) . ', Điều 12). Không phúc khảo bài thi thực hành, vấn đáp (Điều 18 khoản 6) – vì vậy buổi tập trước là cơ hội sửa duy nhất.',
					'Điểm trên phiếu của bạn là <b>điểm tham khảo</b> theo 7 nhóm tiêu chí của Công Viên Chức, không phải điểm hay phiếu chấm của Hội đồng. Không viết "chắc chắn đỗ / trượt".',
				)
			);
			?>
		</div>
	</div>
	<div class="pw-callout">
		<i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
		<div><b>Giờ trống, chấm sao và thù lao</b>
			<?php
			echo $ul( // phpcs:ignore WordPress.Security.EscapeOutput
				array(
					$is_tk ? 'Mở <b>Giờ trống</b> vào những lúc người ôn hay rảnh (tối ngày thường, cuối tuần). Người ôn đặt buổi hướng dẫn đúng giờ bạn mở, và lượt đặt đúng giờ đó được ưu tiên giao cho bạn.' : 'Mở <b>Giờ trống</b> để người tập đặt gọi 1-1 hoặc hội đồng đúng giờ bạn rảnh; lượt đặt đúng giờ bạn mở được ưu tiên giao cho bạn.',
					'Người tập chấm sao sau mỗi ' . ( $is_tk ? 'buổi' : 'lượt' ) . '. Từ 5 lượt chấm, trung bình dưới <b>3,5 sao</b> thì hệ thống tự tạm dừng nhận lượt mới để quản trị xem lại; lượt đang làm vẫn hoàn thành bình thường.',
					'Thù lao chi ngày 15 tháng sau; khai tài khoản nhận ở mục Thu nhập để không lỡ kỳ chi.',
				)
			);
			?>
		</div>
	</div>
	<div class="pw-subtabs" role="tablist" aria-label="Chọn hình thức">
		<?php $first = true; foreach ( $kinds as $k => $t ) : ?>
			<button type="button" role="tab" data-pw-sub="<?php echo esc_attr( $k ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><i class="fa-solid <?php echo esc_attr( $t[1] ); ?>" aria-hidden="true"></i> <?php echo esc_html( $t[0] ); ?></button>
		<?php $first = false; endforeach; ?>
	</div>
	<?php if ( ! $is_tk ) : ?>
	<div class="pw-subpane" data-pw-subpane="a">
		<?php
		cvc_pw_steps(
			array(
				array( 'Nhận lượt và kiểm tra điều kiện', '5 phút', $ul( array( 'Đọc phần <b>"Người tập nhờ"</b>: môn, lớp, kỳ thi, điều họ muốn được góp ý nhất.', 'Bạn có hạn <b>' . $hours . ' giờ</b> kể từ lúc được giao. Quá hạn, hệ thống tự giao lượt cho người khác và bạn không nhận thù lao lượt đó.', 'Nếu bạn đang ở Hội đồng tuyển dụng, ban đề, ban chấm hoặc ban giúp việc của kỳ người tập dự thi: <b>không chấm</b>, báo quản trị để giao lại (cam kết số 3).' ) ), 'Mở phiếu chấm ngay từ đầu – phiếu tự lưu nháp trên máy, bạn có thể chấm dần.' ),
				array( 'Mở video đúng cách', '2 phút', $ul( array( 'Bấm <b>"Mở video tập giảng"</b> trong lượt. Chỉ xem trên trình duyệt bằng đúng email Google đã khai.', 'Không tải về, không quay màn hình, không gửi link cho người khác (cam kết số 4).', 'Video không mở được hoặc bị cắt: báo quản trị ngay, ghi số lượt – đừng chờ sát hạn.' ) ), '' ),
				array( 'Xem trọn một lượt, không dừng', 'đúng thời lượng bài', '<p>Xem như giám khảo ngồi trong phòng thi: không tua, không dừng. Mục đích là cảm nhận tổng thể – nhịp bài, giọng, mức học sinh được làm việc. Ghi nhanh <b>3 ấn tượng lớn nhất</b> (cả tốt và chưa tốt). Chưa chấm điểm ở lượt này.</p>', 'Ấn tượng tổng thể của lượt 1 thường chính là điều giám khảo thật cảm nhận – đừng bỏ qua.' ),
				array( 'Xem lượt 2 và ghi mốc thời gian', '15–25 phút', $ul( array( 'Dừng ở những chỗ đáng chú ý, ghi <b>phút:giây + điều quan sát được</b> vào mục "Mốc thời gian" của phiếu.', 'Nên có từ 5 mốc trở lên, gồm cả điểm làm tốt. Thường có: giới thiệu bài / yêu cầu cần đạt; lúc giao nhiệm vụ đầu tiên; lúc chốt kiến thức; lúc chuyển hoạt động; phần vận dụng; tình huống học sinh (nếu có).', 'Ghi điều <b>nhìn thấy, nghe thấy</b> ("12:05 cô tự giải bài mẫu, học sinh chỉ nghe") – không ghi phán xét chung ("dạy chưa hay").' ) ), 'Người tập bấm vào mốc là nhảy tới đúng đoạn – mốc càng cụ thể, góp ý càng có giá trị.' ),
				array( 'Đối chiếu khung bài dạy của cấp học', '5 phút', $ul( array( '<b>Tiểu học</b> – ' . cvc_pw_doc( 'cv2345', 'Công văn 2345/BGDĐT-GDTH' ) . ': yêu cầu cần đạt, đồ dùng dạy học, các hoạt động dạy học chủ yếu (Mở đầu; Hình thành kiến thức mới; Luyện tập, thực hành; Vận dụng, trải nghiệm).', '<b>THCS</b> – ' . cvc_pw_doc( 'cv5512', 'Công văn 5512/BGDĐT-GDTrH' ) . ', Phụ lục IV: 4 hoạt động (Mở đầu; Hình thành kiến thức mới; Luyện tập; Vận dụng), mỗi hoạt động có mục tiêu, nội dung, sản phẩm, tổ chức thực hiện; tổ chức thực hiện gồm giao nhiệm vụ → thực hiện nhiệm vụ → báo cáo, thảo luận → kết luận, nhận định.', 'Tích hợp năng lực số: không gây quá tải, phù hợp lứa tuổi (' . cvc_pw_doc( 'cv3456', 'Công văn 3456' ) . ').' ) ), '' ),
				array( 'Chấm 7 nhóm theo bộ tiêu chí', '10 phút', $ul( array( 'Chấm <b>từng nhóm</b> dựa trên các ý trong nhóm (tab "Bộ tiêu chí"), không chấm theo cảm giác tổng rồi chia ra.', 'Mức tự tính: từ 80% điểm nhóm là <b>Tốt</b>, từ 50% là <b>Đạt</b>, dưới 50% là <b>Cần sửa</b>. Nhóm Cần sửa bắt buộc ghi nhận xét cụ thể.', 'Sai kiến thức chuyên môn là lỗi nặng nhất của nhóm 1 – nêu rõ chỗ sai và nội dung đúng.' ) ), 'Hai giáo viên chấm cùng một video nên ra điểm chênh không quá 10 – đó là mức hội đồng thật phải xem xét lại (' . cvc_pw_doc( 'tt24', 'TT 24/2026/TT-BNV', '#dieu-19' ) . ', Điều 19).' ),
				array( 'Viết nhận xét', '10 phút', $ul( array( '<b>Điểm mạnh nên giữ</b>: 2–3 điều cụ thể, có dẫn chứng.', '<b>3 việc cần sửa nhất</b>: xếp theo mức ảnh hưởng tới điểm, mỗi việc là một hành động làm được ngay ở lần tập sau.', '<b>Câu nên nói lại</b> (nên có): viết hẳn câu mẫu – ví dụ câu giới thiệu yêu cầu cần đạt hay câu giao nhiệm vụ.' ) ), 'Xem tab "Viết nhận xét" để có công thức và ví dụ.' ),
				array( 'Rà lại và gửi', '3 phút', $ul( array( 'Bấm <b>"Xem trước bản người tập nhận"</b>, đọc với vai người tập: có hiểu ngay phải sửa gì không? giọng văn có tôn trọng không?', 'Tick xác nhận rồi gửi. Người tập nhận email ngay và chấm sao cho lượt.', 'Sau khi gửi, người tập thu hồi quyền xem video – bạn không cần làm gì thêm.' ) ), '' ),
			)
		);
		?>
	</div>
	<div class="pw-subpane" data-pw-subpane="b" hidden>
		<?php
		cvc_pw_steps(
			array(
				array( 'Chốt lịch', 'ngay khi nhận lượt', $ul( array( 'Người nhận chính chọn 1 trong các khung giờ người tập đề xuất, bấm "Chốt lịch". Hệ thống báo người tập kèm đường dẫn phòng họp cố định của bạn.', 'Hệ thống tự nhắc cả hai bên 24 giờ và 1 giờ trước buổi. Chưa chốt sau 12 giờ, hệ thống nhắc bạn; sau 24 giờ báo quản trị.' ) ), '' ),
				array( 'Chuẩn bị trước buổi', '10 phút', $ul( array( 'Đọc lại phần "Người tập nhờ", mở sẵn tab "Bộ tiêu chí" và đồng hồ.', 'Kiểm tra mic, camera, đường dẫn phòng họp.' ) ), '' ),
				array( 'Mở đầu buổi', '5 phút', $ul( array( 'Chào, giới thiệu ngắn, nêu cấu trúc buổi: giảng thử → góp ý → tập lại đoạn khó.', 'Không ghi hình nếu một trong hai bên không đồng ý. Muốn ghi, hỏi và được đồng ý trước.' ) ), '' ),
				array( 'Người tập giảng thử', 'theo thời lượng kỳ thi', $ul( array( 'Bạn tắt mic, ghi mốc theo đồng hồ như khi chấm video.', 'Có thể đóng vai học sinh trả lời sai hoặc không tham gia để người tập tập xử lý tình huống.' ) ), '' ),
				array( 'Góp ý trực tiếp', '15 phút', $ul( array( 'Mở đầu bằng 2 điểm mạnh cụ thể.', 'Nêu 3 việc cần sửa nhất, mỗi việc kèm cách làm; cho người tập hỏi lại.' ) ), 'Nói ít, cụ thể: một việc – một ví dụ – một cách sửa.' ),
				array( 'Tập lại một đoạn khó', '10 phút', '<p>Chọn 1 đoạn ảnh hưởng nhiều nhất (thường là giới thiệu bài hoặc chốt kiến thức), cho người tập làm lại ngay và góp ý lần 2. Đây là phần người tập nhớ lâu nhất.</p>', '' ),
				array( 'Gửi phiếu sau buổi', 'nên trong 24 giờ', $ul( array( 'Phiếu chỉ mở sau giờ buổi đã chốt. Điền như phiếu chấm video (không cần mốc thời gian).', 'Phiếu là bản người tập giữ lại để tự tập – ghi đủ những gì đã nói trong buổi.' ) ), '' ),
			)
		);
		?>
	</div>
	<div class="pw-subpane" data-pw-subpane="b3" hidden>
		<?php
		cvc_pw_steps(
			array(
				array( 'Vai trò trong hội đồng', '', $ul( array( '<b>Trưởng ban</b>: chốt lịch, điều hành buổi, gửi phiếu sau cùng và tổng hợp.', '<b>2 giám khảo</b>: chấm độc lập, gửi phiếu riêng.' ) ), '' ),
				array( 'Trước buổi', '10 phút', '<p>Trưởng ban nhắn thống nhất thứ tự: ai hỏi câu nào sau phần giảng (nếu kỳ thi có hỏi đáp), ai giữ đồng hồ. Không thống nhất điểm trước.</p>', '' ),
				array( 'Trong buổi', 'theo thời lượng kỳ thi', $ul( array( 'Người tập giảng như thi thật. Giám khảo chấm độc lập trên phiếu của mình, không trao đổi điểm trong lúc chấm.', 'Giữ không khí phòng thi: không ngắt lời, không gợi ý khi người tập đang giảng.' ) ), '' ),
				array( 'Sau buổi: từng giám khảo gửi phiếu', 'trong ngày', '<p>Mỗi người gửi phiếu riêng. Trưởng ban chỉ gửi được khi 2 giám khảo đã gửi – trên phiếu trưởng ban hiện điểm của các giám khảo.</p>', '' ),
				array( 'Xử lý chênh lệch điểm', '', '<p>Giám khảo chấm thực hành chênh nhau trên 10 điểm thì báo cáo Trưởng ban xem xét, quyết định (' . cvc_pw_doc( 'tt24', 'TT 24/2026/TT-BNV', '#dieu-19' ) . ', Điều 19). Công Viên Chức mô phỏng đúng quy tắc này: khi điểm cao nhất và thấp nhất chênh trên 10, trưởng ban <b>bắt buộc</b> ghi kết luận giải thích cho người tập.</p>', 'Kết luận nên chỉ rõ vì sao chênh (ví dụ một giám khảo trừ nặng lỗi kiến thức) và người tập nên ưu tiên sửa gì.' ),
				array( 'Người tập nhận kết quả', '', '<p>Người tập thấy đủ 3 phiếu, điểm trung bình và kết luận của trưởng ban.</p>', '' ),
			)
		);
		?>
	</div>
	<?php else : ?>
	<div class="pw-subpane" data-pw-subpane="c">
		<?php
		cvc_pw_steps(
			array(
				array( 'Chốt lịch', 'ngay khi nhận lượt', '<p>Chọn 1 khung giờ người ôn đề xuất. Hệ thống báo người ôn kèm phòng họp và nhắc 24 giờ, 1 giờ trước buổi.</p>', '' ),
				array( 'Chuẩn bị trước buổi', '15 phút', $ul( array( 'Mở tin tuyển dụng người ôn nhắm tới trên Công Viên Chức: cấu trúc vòng 1, số câu, thời gian, điều kiện đạt, các trường hợp miễn.', 'Xem danh mục tài liệu ôn và các đề thi thử của tin đó để gợi ý đúng chỗ.' ) ), '' ),
				array( 'Nắm tình trạng người ôn', '10 phút', $ul( array( 'Đã ôn những phần nào, điểm các đề thi thử gần nhất, còn bao nhiêu ngày đến ngày thi, mỗi ngày học được bao lâu.', 'Phần nào làm sai nhiều – hỏi cụ thể, đừng đoán.' ) ), '' ),
				array( 'Chia sẻ cách ôn và làm bài', '25 phút', $ul( array( 'Kinh nghiệm <b>thật của chính bạn</b>: cách chia văn bản để học, cách nhớ số liệu, cách phân bổ thời gian khi làm bài trên máy.', 'Không tiết lộ, phỏng đoán có chủ đích đề thi, đáp án; không hứa "đảm bảo đỗ" (cam kết số 2).' ) ), '' ),
				array( 'Lập kế hoạch đến ngày thi', '15 phút', '<p>Cùng người ôn chia kế hoạch theo tuần: phần cần ôn, số đề thi thử mỗi tuần, mốc tự kiểm tra. Kế hoạch phải vừa thời gian thật của người ôn.</p>', '' ),
				array( 'Gửi phiếu kế hoạch ôn', 'trong 24 giờ', '<p>Ghi tình trạng hiện tại, các phần còn yếu, kế hoạch theo tuần, kinh nghiệm làm bài, tài liệu / đề nên dùng và 3 việc làm ngay.</p>', '' ),
			)
		);
		?>
	</div>
	<?php endif; ?>
	<?php
}

function cvc_pw_guide_rubric( array $rubric ): void {
	$desc = array(
		'cm' => array( 'Nêu đúng yêu cầu cần đạt của bài; kiến thức chính xác tuyệt đối; mọi hoạt động đều phục vụ yêu cầu cần đạt.', 'Có nêu mục tiêu nhưng chung chung, hoặc một hoạt động lệch mục tiêu; không sai kiến thức cơ bản.', 'Không nêu yêu cầu cần đạt, có lỗi sai kiến thức, hoặc hoạt động không phục vụ mục tiêu bài.' ),
		'pp' => array( 'Đủ hoạt động theo khung; mỗi hoạt động có nhiệm vụ rõ, sản phẩm của học sinh, có báo cáo – thảo luận và chốt kiến thức.', 'Đủ hoạt động nhưng có hoạt động thiếu sản phẩm hoặc chốt kiến thức vội, giáo viên nói thay.', 'Giáo viên giảng giải là chính, học sinh chủ yếu nghe; thiếu hoạt động hoặc bỏ phần vận dụng.' ),
		'tg' => array( 'Đúng tổng thời gian (lệch không quá 1 phút), chuyển hoạt động đúng mốc, lời nói gọn, mạch lạc.', 'Lệch 1–3 phút hoặc một hoạt động bị dồn giờ; đôi chỗ lặp ý.', 'Quá giờ nhiều, phải cắt phần cuối; nói lan man, lặp lại.' ),
		'gt' => array( 'Câu hỏi mở nhiều mức độ, gọi nhiều đối tượng học sinh, khen và nhận xét cụ thể việc học sinh làm được.', 'Chủ yếu câu hỏi đóng, gọi ít học sinh; khen chung chung ("tốt lắm").', 'Gần như độc thoại, không tạo tương tác.' ),
		'th' => array( 'Bình tĩnh, tôn trọng học sinh, xử lý gọn rồi quay lại bài đúng nhịp.', 'Xử lý được nhưng mất nhịp bài hoặc kéo dài.', 'Lúng túng, bỏ qua tình huống, hoặc phản ứng thiếu tôn trọng học sinh.' ),
		'dd' => array( 'Đồ dùng, công nghệ dùng đúng lúc, có mục đích; năng lực số đúng mức lớp, không lấn át bài.', 'Có đồ dùng nhưng chưa khai thác hết, hoặc dùng chưa đúng thời điểm.', 'Không có đồ dùng cần thiết, hoặc công nghệ lấn át bài, quá mức lớp.' ),
		'pc' => array( 'Giọng rõ, truyền cảm; tư thế cởi mở, bao quát lớp; tác phong chuẩn mực.', 'Giọng đều, ít giao tiếp bằng mắt, đôi lúc quay lưng lâu.', 'Giọng nhỏ hoặc quá nhanh; thái độ thiếu tôn trọng học sinh.' ),
	);
	$groups = (array) ( $rubric['groups'] ?? array() );
	?>
	<div class="pw-sec-head"><div><h2>Bộ tiêu chí đánh giá bài giảng · 100 điểm</h2><p>Dùng chung 7 nhóm với phiếu tự chấm của <a href="<?php echo esc_url( function_exists( 'cvc_tp_url' ) ? cvc_tp_url() : home_url( '/phong-tap-giang/' ) ); ?>">Phòng tập giảng</a> để người tập so được lần tự tập với lần bạn chấm. Cột "biểu hiện" là gợi ý của Công Viên Chức để các cộng tác viên chấm cùng một thước đo.</p></div></div>
	<div class="pw-weights" aria-hidden="true">
		<?php foreach ( $groups as $g ) : ?><span style="flex:<?php echo (int) $g['max']; ?>" title="<?php echo esc_attr( $g['name'] ); ?>"><b><?php echo (int) $g['max']; ?></b></span><?php endforeach; ?>
	</div>
	<div class="pw-rub">
		<?php foreach ( $groups as $n => $g ) : $d = $desc[ $g['k'] ] ?? array( '', '', '' ); ?>
			<details class="pw-rub-g" style="--i:<?php echo (int) $n; ?>"<?php echo 0 === $n ? ' open' : ''; ?>>
				<summary><span class="pw-rub-n"><?php echo (int) ( $n + 1 ); ?></span><b><?php echo esc_html( (string) $g['name'] ); ?></b><em><?php echo (int) $g['max']; ?> điểm</em></summary>
				<div class="pw-rub-b">
					<ul class="pw-items"><?php foreach ( (array) $g['items'] as $it ) : ?><li><span><?php echo esc_html( (string) $it['text'] ); ?></span><b><?php echo (int) $it['points']; ?>đ</b></li><?php endforeach; ?></ul>
					<div class="pw-lv3">
						<div class="is-good"><b>Tốt · từ 80%</b><p><?php echo esc_html( $d[0] ); ?></p></div>
						<div class="is-ok"><b>Đạt · từ 50%</b><p><?php echo esc_html( $d[1] ); ?></p></div>
						<div class="is-fix"><b>Cần sửa · dưới 50%</b><p><?php echo esc_html( $d[2] ); ?></p></div>
					</div>
				</div>
			</details>
		<?php endforeach; ?>
	</div>
	<p class="pw-muted">Chuẩn để đánh giá giáo viên phổ thông: <?php echo cvc_pw_doc( 'tt30', 'Thông tư 30/2026/TT-BGDĐT' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> (chuẩn nghề nghiệp). Khung bài dạy: <?php echo cvc_pw_doc( 'cv2345', 'CV 2345' ); // phpcs:ignore ?> (tiểu học), <?php echo cvc_pw_doc( 'cv5512', 'CV 5512 Phụ lục IV' ); // phpcs:ignore ?> (THCS).</p>
	<?php
}

function cvc_pw_guide_coach_frame(): void {
	$parts = array(
		array( 'Tình trạng hiện tại', 'Đã ôn gì, điểm các đề thi thử gần nhất (số thật người ôn cung cấp), số ngày còn lại, thời gian học mỗi ngày.' ),
		array( 'Phần còn yếu', '1–6 phần cụ thể, ví dụ "Luật Viên chức – chương về tuyển dụng", "ngoại ngữ – đọc hiểu", không ghi chung "kiến thức chung".' ),
		array( 'Kế hoạch ôn theo tuần', 'Mỗi tuần: phần cần ôn, số đề thi thử, mốc tự kiểm tra. Vừa thời gian thật của người ôn.' ),
		array( 'Kinh nghiệm làm bài', 'Cách bạn đã phân bổ thời gian, đánh dấu câu khó, kiểm tra lại – kinh nghiệm thật của bạn.' ),
		array( 'Tài liệu, đề nên dùng', 'Ưu tiên văn bản trong danh mục ôn tập của tin và đề thi thử trên Công Viên Chức.' ),
		array( '3 việc làm ngay', 'Ba hành động bắt đầu được trong 24 giờ tới.' ),
	);
	?>
	<div class="pw-sec-head"><div><h2>Khung hướng dẫn ôn vòng 1</h2><p>Phiếu sau buổi gồm 6 phần dưới đây. Người ôn giữ phiếu làm kế hoạch tự học đến ngày thi.</p></div></div>
	<div class="pw-rub">
		<?php foreach ( $parts as $n => $p ) : ?>
			<div class="pw-rub-g is-flat" style="--i:<?php echo (int) $n; ?>"><div class="pw-rub-sum"><span class="pw-rub-n"><?php echo (int) ( $n + 1 ); ?></span><b><?php echo esc_html( $p[0] ); ?></b></div><p class="pw-rub-p"><?php echo esc_html( $p[1] ); ?></p></div>
		<?php endforeach; ?>
	</div>
	<?php
}

function cvc_pw_guide_writing( bool $is_tk ): void {
	?>
	<div class="pw-sec-head"><div><h2>Viết nhận xét chuyên nghiệp</h2><p>Người tập đọc nhận xét của bạn nhiều lần trước ngày thi. Một nhận xét tốt giúp họ biết chính xác phải làm gì ở lần tập sau.</p></div></div>
	<div class="pw-formula">
		<div><span>1</span><b>Quan sát</b><small>Điều nhìn thấy, nghe thấy – kèm mốc thời gian</small></div>
		<i aria-hidden="true">→</i>
		<div><span>2</span><b>Ảnh hưởng</b><small>Điều đó làm bài mất điểm ở tiêu chí nào</small></div>
		<i aria-hidden="true">→</i>
		<div><span>3</span><b>Cách sửa</b><small>Một hành động cụ thể làm được ngay</small></div>
	</div>
	<div class="pw-compare">
		<div class="is-bad"><b><i class="fa-solid fa-xmark" aria-hidden="true"></i> Chưa dùng được</b>
			<p>"Phần hoạt động chưa tốt, cần chú ý phương pháp hơn."</p>
			<p>"Giọng hơi nhỏ, nên tự tin hơn."</p>
			<?php if ( $is_tk ) : ?><p>"Bạn cần ôn kỹ luật hơn."</p><?php endif; ?>
		</div>
		<div class="is-good"><b><i class="fa-solid fa-check" aria-hidden="true"></i> Dùng được ngay</b>
			<p>"12:05 – cô giao bài tập rồi tự giải mẫu luôn, học sinh không có lúc làm. Bài mất điểm ở nhóm Phương pháp (học sinh làm nhiều hơn nghe). Lần sau: giao nhiệm vụ, cho 2 phút làm cặp đôi, gọi 1 cặp trình bày rồi mới chốt."</p>
			<p>"Từ 18:30 giọng nhỏ dần khi quay lên bảng. Đứng chéo 45° với bảng để vừa viết vừa nói hướng về lớp."</p>
			<?php if ( $is_tk ) : ?><p>"Đề thi thử gần nhất sai 7/15 câu chương tuyển dụng của Luật Viên chức. Tuần này: đọc lại chương đó 2 lượt, làm 2 đề bám danh mục, ghi các mốc thời hạn vào một trang."</p><?php endif; ?>
		</div>
	</div>
	<div class="pw-grid2">
		<div class="pw-card"><h3>Nên</h3><ul class="pw-check">
			<li>Bắt đầu bằng điểm mạnh thật, cụ thể.</li>
			<li>Ưu tiên 3 việc ảnh hưởng điểm nhiều nhất – không liệt kê mọi lỗi nhỏ.</li>
			<li>Dẫn mốc thời gian, dẫn đúng tên tiêu chí.</li>
			<li>Viết câu mẫu cho chỗ cần nói lại.</li>
			<li>Xưng hô tôn trọng (thầy/cô – bạn), câu ngắn, rõ.</li>
		</ul></div>
		<div class="pw-card"><h3>Tránh</h3><ul class="pw-check is-no">
			<li>Phán xét con người ("bạn không hợp nghề").</li>
			<li>Dự đoán kết quả ("chắc chắn đỗ / trượt").</li>
			<li>Nhận xét chung chung, sao chép giữa các lượt.</li>
			<li>Nói về đề, đáp án, hướng dẫn chấm chưa công bố của bất kỳ Hội đồng nào.</li>
			<li>Đưa số điện thoại, mời học thêm hay thu tiền ngoài Công Viên Chức.</li>
		</ul></div>
	</div>
	<?php
}

function cvc_pw_guide_rules(): void {
	$cmts = array(
		'Thông tin và minh chứng tôi kê khai là đúng sự thật; tôi báo ngay khi có thay đổi.',
		'Tôi không tiết lộ, phỏng đoán có chủ đích đề thi, đáp án, hướng dẫn chấm chưa công bố; không cam kết “đảm bảo đỗ”.',
		'Tôi không nhận lượt của thí sinh dự kỳ tuyển dụng mà tôi đang ở Hội đồng tuyển dụng, ban đề, ban chấm hoặc ban giúp việc.',
		'Tôi không tải, lưu, chia sẻ video hoặc dữ liệu của người ôn; không thu tiền người ôn ngoài Công Viên Chức.',
		'Nếu là viên chức, tôi tự bảo đảm việc tham gia phù hợp quy định về viên chức và quy chế của đơn vị nơi công tác.',
	);
	?>
	<div class="pw-sec-head"><div><h2>Quy tắc nghề nghiệp & riêng tư</h2><p>5 cam kết bạn đã xác nhận khi đăng ký. Vi phạm có thể bị tạm dừng nhận lượt và chấm dứt hợp tác theo thỏa thuận.</p></div></div>
	<ol class="pw-commit">
		<?php foreach ( $cmts as $i => $c ) : ?><li style="--i:<?php echo (int) $i; ?>"><span><?php echo (int) ( $i + 1 ); ?></span><p><?php echo esc_html( $c ); ?></p></li><?php endforeach; ?>
	</ol>
	<div class="pw-grid2">
		<div class="pw-card"><h3><i class="fa-solid fa-user-lock" aria-hidden="true"></i> Dữ liệu của người tập</h3><ul class="pw-check">
			<li>Video chỉ được chia sẻ cho đúng email Google của bạn, chỉ xem – người tập thu hồi sau khi nhận phiếu.</li>
			<li>Bạn chỉ thấy tên hiển thị của người tập, không thấy email hay số điện thoại.</li>
			<li>Không ghi hình buổi gọi khi một bên không đồng ý.</li>
			<li>Không dùng video, câu nói của người tập làm ví dụ ở nơi khác, kể cả đã che tên.</li>
		</ul></div>
		<div class="pw-card"><h3><i class="fa-solid fa-bell" aria-hidden="true"></i> Khi nào báo quản trị</h3><ul class="pw-check">
			<li>Video không mở được, bị cắt, sai môn.</li>
			<li>Bạn có xung đột lợi ích với kỳ thi của người tập (cam kết số 3).</li>
			<li>Người tập vắng mặt ở buổi đã chốt, hoặc đề nghị trao đổi ngoài nền tảng.</li>
			<li>Bạn bận đột xuất, không kịp hạn – báo sớm để giao lại, người tập không phải chờ.</li>
		</ul><p class="pw-muted">Liên hệ: <a href="mailto:info@congvienchuc.com">info@congvienchuc.com</a> – ghi số lượt (#).</p></div>
	</div>
	<?php
}

/**
 * 27/12/2026 – Sổ tay chuyên gia Quản lý dự án đầu tư xây dựng (Gói chuyên sâu tin Ban QLDA).
 * Quy trình làm việc của Công Viên Chức – không phải quy định hay phiếu chấm của Hội đồng tuyển dụng.
 */
function cvc_pw_guide_expert( array $terms ): void {
	$ul    = static fn ( array $li ): string => '<ul>' . implode( '', array_map( static fn ( $x ) => '<li>' . $x . '</li>', $li ) ) . '</ul>';
	$kinds = array( 'p' => array( 'Phỏng vấn thử 40 phút', 'fa-headset' ), 'w' => array( 'Chấm bài viết chuyên ngành', 'fa-pen-to-square' ), 'k' => array( 'Kỹ năng & mẹo', 'fa-lightbulb' ) );
	?>
	<div class="pw-sec-head"><div><h2>Sổ tay chuyên gia Quản lý dự án</h2><p>Quy trình chuẩn khi phục vụ Gói chuyên sâu (2 bài chấm + 1 buổi phỏng vấn thử; bản 1-1 thêm 2 buổi hướng dẫn). Làm đúng thứ tự để nhận xét nhất quán giữa các chuyên gia.</p></div></div>
	<div class="pw-callout">
		<i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
		<div><b>Nguyên tắc chung</b>
			<?php
			echo $ul( // phpcs:ignore WordPress.Security.EscapeOutput
				array(
					'Điểm và nhận xét của bạn là <b>tham khảo</b> theo tiêu chí của Công Viên Chức, không phải điểm hay phiếu của Hội đồng tuyển dụng. Không viết "chắc chắn đỗ / trượt".',
					'Liên hệ người mua trong <b>3 ngày làm việc</b> kể từ khi nhận đơn; bài viết trả trong <b>' . (int) ( $terms['review_hours'] ?? 48 ) . ' giờ</b>.',
					'Không nhận đơn của thí sinh dự kỳ tuyển dụng mà bạn đang ở Hội đồng tuyển dụng, ban đề, ban chấm hoặc ban giúp việc.',
					'Mở <b>Giờ trống</b> để người mua thấy lúc bạn rảnh khi chốt lịch phỏng vấn thử, và đặt <b>số đơn nhận cùng lúc</b> vừa sức: đủ số đó thì quản trị không giao thêm cho tới khi bạn gửi xong phiếu một đơn.',
					'Người mua chấm sao khi bạn gửi đủ phiếu. Từ 5 lượt chấm, trung bình dưới <b>3,5 sao</b> thì hệ thống tự tạm dừng nhận đơn mới để quản trị xem lại; đơn đang làm vẫn hoàn thành bình thường.',
					'Thù lao mỗi đơn chốt lúc bạn gửi phiếu cuối cùng và vào kỳ chi ngày 15 tháng sau; khai tài khoản nhận ở mục Thu nhập.',
				)
			);
			?>
		</div>
	</div>
	<div class="pw-subtabs" role="tablist" aria-label="Chọn phần">
		<?php $first = true; foreach ( $kinds as $k => $t ) : ?>
			<button type="button" role="tab" data-pw-sub="<?php echo esc_attr( $k ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><i class="fa-solid <?php echo esc_attr( $t[1] ); ?>" aria-hidden="true"></i> <?php echo esc_html( $t[0] ); ?></button>
		<?php $first = false; endforeach; ?>
	</div>
	<div class="pw-subpane" data-pw-subpane="p">
		<?php
		cvc_pw_steps(
			array(
				array( 'Chốt lịch', 'ngay khi nhận đơn', $ul( array( 'Gửi người mua 2–3 khung giờ trong Giờ trống của bạn (người mua cũng thấy các giờ này ở mục Gói chuyên sâu), kèm phòng họp cố định của bạn (Google Meet / Zoom).', 'Nhắc người mua chuẩn bị: vị trí dự tuyển, danh mục vòng 2 của tin, đã làm phòng phỏng vấn AI chưa.' ) ), '' ),
				array( 'Chuẩn bị trước buổi', '15 phút', $ul( array( 'Mở tin tuyển dụng trên Công Viên Chức: vị trí, hình thức và danh mục vòng 2, cách tính điểm.', 'Đọc 2 bài viết người mua đã nộp (nếu đã chấm) và kết quả phòng phỏng vấn AI của họ.', 'Chọn sẵn <b>3 câu về địa phương</b> của tin (dự án đang triển khai, đặc thù giải phóng mặt bằng, cơ cấu bộ máy) – chỉ dùng thông tin công khai.' ) ), '' ),
				array( 'Mở đầu', '3 phút', $ul( array( 'Chào, giới thiệu ngắn, nêu cấu trúc buổi: hỏi – tình huống – nhận xét.', 'Không ghi hình nếu một bên không đồng ý; muốn ghi phải hỏi và được đồng ý rõ ràng.' ) ), '' ),
				array( 'Hỏi theo 8 tiêu chí', '25 phút', $ul( array( 'Mỗi tiêu chí 1–2 câu chính, sau đó <b>hỏi đào sâu</b>: "vì sao?", "căn cứ Điều nào?", "nếu thực tế khác quy định thì anh/chị làm gì?".', 'Ghi điểm và ghi chú ngắn ngay trên phiếu từng tiêu chí – không để tới cuối buổi.', 'Giữ đồng hồ: người mua trả lời quá 3 phút một câu thì nhắc nhẹ, vì phòng thi thật có giới hạn thời gian.' ) ), 'Hỏi câu mở, đừng gợi ý đáp án trong câu hỏi.' ),
				array( 'Hai tình huống áp lực', '7 phút', $ul( array( 'Ví dụ: dự án chậm giải phóng mặt bằng 6 tháng; nhà thầu đề nghị điều chỉnh giá; nghiệm thu thiếu hồ sơ chất lượng; dân phản ánh trên mạng xã hội.', 'Quan sát: nêu đúng thẩm quyền, trình tự, phối hợp các bên, có giải pháp làm được không.' ) ), '' ),
				array( 'Nhận xét ngay', '10 phút', $ul( array( '<b>3 điểm mạnh</b> cụ thể, có dẫn chứng từ câu trả lời.', '<b>3 điểm cần sửa</b>, xếp theo mức ảnh hưởng tới điểm, mỗi điểm kèm cách sửa.', '<b>1 việc làm ngay</b> sau buổi, và 1 câu để người mua tập trả lời lại.' ) ), 'Nói ít, cụ thể: một việc – một cách làm.' ),
				array( 'Gửi phiếu sau buổi', 'trong 24 giờ', '<p>Điền điểm từng tiêu chí, nhận xét, 3 – 3 – 1 như đã nói trong buổi. Phiếu là bản người mua giữ lại để tự luyện.</p>', '' ),
			)
		);
		?>
	</div>
	<div class="pw-subpane" data-pw-subpane="w" hidden>
		<?php
		cvc_pw_steps(
			array(
				array( 'Đọc đề và hướng dẫn chấm', '5 phút', '<p>Mở đề người mua đã làm trên phòng thi viết: câu hỏi, thang điểm từng ý, hướng dẫn chấm gợi ý. Chấm theo ý, không theo cảm giác chung.</p>', '' ),
				array( 'Đọc lượt 1 trọn bài', '10 phút', '<p>Đọc như giám khảo: bố cục, đủ ý, đúng trọng tâm câu hỏi chưa.</p>', '' ),
				array( 'Đọc lượt 2 và chấm từng ý', '20 phút', $ul( array( 'Mỗi ý: đạt / đạt một phần / chưa đạt, kèm điểm.', 'Mỗi nhận xét <b>trích đúng đoạn bài</b> và <b>dẫn Điều luật</b> liên quan (Luật Xây dựng, Luật Đầu tư công, Luật Đấu thầu và nghị định hướng dẫn còn hiệu lực).', 'Phát hiện nêu căn cứ cũ, đã bị sửa hoặc hết hiệu lực thì ghi rõ văn bản đang áp dụng.' ) ), 'AI có thể đọc trước và đánh dấu chỗ thiếu căn cứ – bạn quyết định điểm và lời nhận xét.' ),
				array( 'Viết nhận xét', '10 phút', $ul( array( '<b>Điểm mạnh nên giữ</b>: 2–3 điều.', '<b>3 việc cần sửa nhất</b>, mỗi việc là một hành động cụ thể.', 'Gợi ý dàn ý tốt hơn theo khung <b>Quy định – Thực tế – Giải pháp</b>.' ) ), '' ),
				array( 'Rà lại và gửi', '3 phút', '<p>Đọc lại với vai người mua: có hiểu ngay phải sửa gì không? Giọng văn tôn trọng chưa? Gửi trong hạn.</p>', '' ),
			)
		);
		?>
	</div>
	<div class="pw-subpane" data-pw-subpane="k" hidden>
		<?php
		cvc_pw_steps(
			array(
				array( 'Kỹ năng nói chuyện', '', $ul( array( 'Nghe nhiều hơn nói; để người mua nói hết ý rồi mới hỏi tiếp.', 'Không giảng bài trong lúc hỏi – để phần giảng giải vào lúc nhận xét.', 'Hỏi câu mở ("anh/chị xử lý thế nào…"), tránh câu có/không.', 'Giữ giọng bình tĩnh, tôn trọng; người mua căng thẳng thì cho 10 giây trấn tĩnh.' ) ), '' ),
				array( 'Mẹo truyền cho người ôn', '', $ul( array( 'Trả lời theo khung <b>Quy định – Thực tế – Giải pháp</b>: nêu căn cứ, nêu thực tế hay gặp, đưa giải pháp làm được.', 'Gắn với địa phương của tin: một ví dụ thật làm câu trả lời nổi bật.', 'Lỗi hay gặp: nêu luật cũ, thuộc lòng mà không giải thích được, trả lời lan man, quên vai trò của chủ đầu tư.' ) ), '' ),
				array( 'Mẹo cho chính bạn', '', $ul( array( 'Ghi chú ngay trong buổi, viết phiếu trong ngày khi còn nhớ rõ.', 'Dùng lại bộ câu tình huống của mình nhưng đổi số liệu, địa phương để không lộ đáp án mẫu.', 'Muốn góp tình huống thực tế (đã ẩn tên dự án) vào ngân hàng tình huống: gửi ở mục "Góp tình huống" khi mở – được trả thù lao theo tình huống được duyệt.' ) ), '' ),
				array( 'Điều không làm', '', $ul( array( 'Không hứa đỗ, không nói "đề năm nay sẽ ra…".', 'Không dùng, không tiết lộ đề thi thật, tài liệu mật.', 'Không thu tiền hay kéo người mua ra ngoài Công Viên Chức.', 'Không lưu, chia sẻ bài làm, thông tin cá nhân của người mua.' ) ), '' ),
			)
		);
		?>
	</div>
	<?php
}
