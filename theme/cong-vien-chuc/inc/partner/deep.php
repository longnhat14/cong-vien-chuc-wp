<?php
/**
 * 27/12/2026 – Gói chuyên sâu: người mua gửi bài cho chuyên gia (mục Gói & tài liệu đã mua),
 * chuyên gia chấm trên phiếu (Không gian cộng tác viên → Việc được giao). AI chỉ dựng NHÁP từ ghi chú của chuyên gia.
 * API: GET /api/me/deep, POST /api/me/deep/slots/{id}/essay, GET /api/me/expert/deep, POST /api/me/expert/deep/slots/{id}/draft|send.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_cvc_deep_essay', 'cvc_deep_handle_essay' );
add_action( 'admin_post_nopriv_cvc_deep_essay', 'cvc_deep_handle_essay' );
add_action( 'admin_post_cvc_deep_rate', 'cvc_deep_handle_rate' );
add_action( 'admin_post_nopriv_cvc_deep_rate', 'cvc_deep_handle_rate' );
add_action( 'admin_post_cvc_pw_deep', 'cvc_pw_deep_handle' );
add_action( 'admin_post_nopriv_cvc_pw_deep', 'cvc_pw_deep_handle' );

function cvc_deep_slot_label( array $s ): string {
	return array( 'essay' => 'Bài viết chấm', 'interview' => 'Phỏng vấn thử 40 phút', 'coach' => 'Buổi hướng dẫn 1-1' )[ $s['kind'] ] . ( 'interview' === $s['kind'] ? '' : ' ' . (int) $s['seq'] );
}

function cvc_deep_handle_essay(): void {
	check_admin_referer( 'cvc_deep_essay' );
	$token = cvc_auth_token();
	$back  = home_url( '/tai-khoan/tai-lieu-da-mua/' ) . '#goi-chuyen-sau';
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$res = ( new CVC_Api_Client( null, 15 ) )->post( '/api/me/deep/slots/' . absint( $_POST['slot'] ?? 0 ) . '/essay', array( 'essay_exam_id' => absint( $_POST['essay_exam_id'] ?? 0 ) ), $token );
	cvc_redirect_with_notice( $back, $res['ok'] ? 'success' : 'error', $res['ok'] ? 'Đã gửi bài cho chuyên gia – hạn trả bài 48 giờ kể từ khi chuyên gia nhận.' : cvc_api_error_message( $res ), null );
}

/** 31/12/2026: người mua chấm sao đơn đã xong (1 lần) – cộng vào điểm chuyên gia, dưới 3,5 sau 5 lượt thì chuyên gia tự tạm dừng nhận đơn mới. */
function cvc_deep_handle_rate(): void {
	check_admin_referer( 'cvc_deep_rate' );
	$token = cvc_auth_token();
	$back  = home_url( '/tai-khoan/tai-lieu-da-mua/' ) . '#goi-chuyen-sau';
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$res = ( new CVC_Api_Client( null, 15 ) )->post( '/api/me/deep/' . absint( $_POST['req'] ?? 0 ) . '/rate', array( 'stars' => max( 1, min( 5, absint( $_POST['stars'] ?? 0 ) ) ) ), $token );
	cvc_redirect_with_notice( $back, $res['ok'] ? 'success' : 'error', $res['ok'] ? 'Cảm ơn bạn đã chấm sao cho chuyên gia.' : cvc_api_error_message( $res ), null );
}

/** Feedback hiển thị (người mua và chuyên gia dùng chung). */
function cvc_deep_feedback_html( array $s, array $crit ): string {
	$fb  = (array) ( $s['feedback'] ?? array() );
	$sc  = (array) ( $s['scores'] ?? array() );
	$h   = '<div class="dp-fb">';
	if ( isset( $sc['total'] ) ) {
		$h .= '<p class="dp-score">Điểm tham khảo của chuyên gia: <b>' . (int) $sc['total'] . '/100</b></p>';
	} elseif ( $sc ) {
		$h .= '<p class="dp-score">' . implode( ' · ', array_map( static fn ( $k, $v ) => esc_html( ( $crit[ $k ] ?? $k ) . ' ' . (int) $v . '/10' ), array_keys( $sc ), $sc ) ) . '</p>';
	}
	foreach ( array( 'diem_manh' => 'Điểm mạnh nên giữ', 'can_sua' => 'Cần sửa nhất' ) as $k => $l ) {
		if ( ! empty( $fb[ $k ] ) ) {
			$h .= '<p class="dp-h">' . esc_html( $l ) . '</p><ul>' . implode( '', array_map( static fn ( $x ) => '<li>' . esc_html( (string) $x ) . '</li>', (array) $fb[ $k ] ) ) . '</ul>';
		}
	}
	if ( ! empty( $fb['viec_ngay'] ) ) {
		$h .= '<p class="dp-h">Việc làm ngay</p><p>' . esc_html( (string) $fb['viec_ngay'] ) . '</p>';
	}
	if ( ! empty( $fb['loi_nhan'] ) ) {
		$h .= '<p class="dp-note">' . esc_html( (string) $fb['loi_nhan'] ) . '</p>';
	}
	return $h . '<p class="dp-small">Điểm và nhận xét là tham khảo của chuyên gia Công Viên Chức, không phải điểm của Hội đồng tuyển dụng.</p></div>';
}

/** Khối người mua – đặt đầu mục Gói & tài liệu đã mua. */
function cvc_deep_render_buyer( ?string $token ): void {
	if ( null === $token ) {
		return;
	}
	$res = ( new CVC_Api_Client( null, 10 ) )->get( '/api/me/deep', array(), $token );
	$d   = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	if ( empty( $d['requests'] ) ) {
		return;
	}
	$crit = array( 'tu_duy' => 'Tư duy', 'giao_tiep' => 'Giao tiếp', 'phan_doan' => 'Phán đoán tình huống', 'hoc_hoi' => 'Học hỏi', 'dien_dat' => 'Diễn đạt', 'thai_do' => 'Thái độ', 'tinh_cach' => 'Tính cách', 'chuyen_mon' => 'Năng lực theo vị trí' );
	$st   = array( 'new' => 'Đang xếp chuyên gia', 'contacted' => 'Đã có chuyên gia', 'scheduled' => 'Đã chốt lịch', 'done' => 'Đã hoàn thành', 'refunded' => 'Đã hoàn chênh lệch' );
	?>
	<style>.dp{border:1px solid #e3cf9c;border-radius:16px;background:linear-gradient(180deg,#fffaf0,#fff);padding:16px;display:grid;gap:12px}.dp h2{margin:0;font-size:18px}.dp-req{border-top:1px solid #efe3c4;padding-top:12px;display:grid;gap:8px}.dp-slot{border:1px solid #e5e7eb;border-radius:12px;padding:10px 12px;background:#fff;display:grid;gap:6px;font-size:14px}.dp-slot select{max-width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:6px}.dp-slot button{justify-self:start;padding:6px 12px;border-radius:8px;background:#0e5b52;color:#fff;font-weight:700}.dp-fb ul{margin:0 0 6px 18px}.dp-h{margin:6px 0 2px;font-weight:700}.dp-score{margin:0;font-size:13px}.dp-note{font-style:italic}.dp-small{font-size:12px;color:#64748b;margin:4px 0 0}.dp-st{font-size:12px;font-weight:700;color:#8a5a00}.dp-times{display:flex;flex-wrap:wrap;gap:6px;margin:0;padding:0;list-style:none}.dp-times li{background:#f1ecfb;color:#3f2a78;border-radius:999px;padding:5px 10px;font-size:13px;font-weight:700}.dp-rate{display:flex;flex-wrap:wrap;align-items:center;gap:6px}.dp-rate button{min-width:44px;min-height:44px;border-radius:10px;border:1px solid #e3cf9c;background:#fff;font-size:20px;color:#b8862b;cursor:pointer}.dp-rate button:hover,.dp-rate button:focus-visible{background:#fff3d6}</style>
	<section class="dp" id="goi-chuyen-sau" aria-labelledby="dp-h">
		<h2 id="dp-h">Gói chuyên sâu của bạn</h2>
		<?php foreach ( (array) $d['requests'] as $r ) : ?>
			<div class="dp-req">
				<p style="margin:0"><b><?php echo esc_html( 'deep11' === $r['kind'] ? 'Gói chuyên sâu 1-1' : 'Gói chuyên sâu' ); ?></b> · <?php echo esc_html( (string) $r['tin'] ); ?> <span class="dp-st"><?php echo esc_html( $st[ $r['status'] ] ?? $r['status'] ); ?></span></p>
				<?php if ( ! empty( $r['expert'] ) ) : ?>
					<p style="margin:0;font-size:14px">Chuyên gia: <b><?php echo esc_html( (string) $r['expert']['name'] ); ?></b><?php echo '' !== (string) $r['expert']['org'] ? ' – ' . esc_html( (string) $r['expert']['org'] ) : ''; ?><?php if ( ! empty( $r['expert']['meeting_url'] ) ) : ?> · <a href="<?php echo esc_url( (string) $r['expert']['meeting_url'] ); ?>" target="_blank" rel="noopener nofollow">Phòng họp</a> (vào đúng giờ đã chốt)<?php endif; ?></p>
					<?php if ( ! empty( $r['expert']['open_times'] ) ) : ?>
						<p style="margin:0;font-size:14px">Giờ chuyên gia đang mở trong 14 ngày tới (giờ Việt Nam) – trả lời email của chuyên gia bằng giờ bạn chọn để chốt lịch phỏng vấn thử:</p>
						<ul class="dp-times"><?php foreach ( array_slice( (array) $r['expert']['open_times'], 0, 12 ) as $t ) : $ts = strtotime( (string) $t ); ?><li><?php echo esc_html( $ts ? array( 'CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7' )[ (int) gmdate( 'w', $ts ) ] . ' ' . gmdate( 'd/m H:i', $ts ) : (string) $t ); ?></li><?php endforeach; ?></ul>
					<?php endif; ?>
				<?php else : ?>
					<p style="margin:0;font-size:14px">Công Viên Chức đang xếp chuyên gia và sẽ liên hệ bạn qua email trong 3 ngày làm việc. Bạn có thể gửi trước 2 bài viết cần chấm.</p>
				<?php endif; ?>
				<?php foreach ( (array) $r['slots'] as $s ) : ?>
					<div class="dp-slot">
						<b><?php echo esc_html( cvc_deep_slot_label( $s ) ); ?></b>
						<?php if ( 'reviewed' === $s['status'] ) : ?>
							<?php if ( ! empty( $s['essay_title'] ) ) : ?><span class="dp-small">Bài: <?php echo esc_html( (string) $s['essay_title'] ); ?></span><?php endif; ?>
							<?php echo cvc_deep_feedback_html( $s, $crit ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php elseif ( 'essay' === $s['kind'] && 'submitted' === $s['status'] ) : ?>
							<span>Đã gửi: <?php echo esc_html( (string) ( $s['essay_title'] ?? '' ) ); ?> – chờ chuyên gia chấm.</span>
						<?php elseif ( 'essay' === $s['kind'] ) : ?>
							<?php if ( empty( $d['essays'] ) ) : ?>
								<span>Bạn chưa có bài nào đã nộp. Làm một đề ở <a href="<?php echo esc_url( home_url( '/de-thi-thu-tu-luan/' ) ); ?>">phòng thi viết</a> (đề chuyên ngành của tin), nộp bài rồi quay lại đây gửi cho chuyên gia.</span>
							<?php else : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:grid;gap:6px">
									<?php wp_nonce_field( 'cvc_deep_essay' ); ?>
									<input type="hidden" name="action" value="cvc_deep_essay"><input type="hidden" name="slot" value="<?php echo (int) $s['id']; ?>">
									<label>Chọn bài đã nộp ở phòng thi viết
										<select name="essay_exam_id" required><?php foreach ( (array) $d['essays'] as $e ) : ?><option value="<?php echo (int) $e['id']; ?>"><?php echo esc_html( (string) $e['title'] . ( ! empty( $e['at'] ) ? ' – nộp ' . $e['at'] : '' ) ); ?></option><?php endforeach; ?></select>
									</label>
									<button type="submit">Gửi bài cho chuyên gia chấm</button>
								</form>
							<?php endif; ?>
						<?php else : ?>
							<span><?php echo empty( $r['expert'] ) ? 'Chờ xếp chuyên gia.' : 'Chuyên gia sẽ liên hệ bạn để chốt lịch; phiếu nhận xét hiện ở đây sau buổi.'; ?></span>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
				<?php if ( ! empty( $r['can_rate'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-slot">
						<?php wp_nonce_field( 'cvc_deep_rate' ); ?>
						<input type="hidden" name="action" value="cvc_deep_rate"><input type="hidden" name="req" value="<?php echo (int) $r['id']; ?>">
						<b>Bạn chấm chuyên gia mấy sao?</b>
						<span class="dp-small" style="margin:0">Chấm một lần, giúp Công Viên Chức giữ chất lượng chuyên gia. Chuyên gia chỉ thấy điểm trung bình, không thấy sao của từng đơn.</span>
						<div class="dp-rate" role="group" aria-label="Chấm sao"><?php for ( $i = 1; $i <= 5; $i++ ) : ?><button type="submit" name="stars" value="<?php echo (int) $i; ?>" aria-label="<?php echo (int) $i; ?> sao" title="<?php echo (int) $i; ?> sao"><?php echo esc_html( str_repeat( '★', $i ) ); ?></button><?php endfor; ?></div>
					</form>
				<?php elseif ( null !== ( $r['rating'] ?? null ) ) : ?>
					<p class="dp-small" style="margin:0">Bạn đã chấm chuyên gia <?php echo (int) $r['rating']; ?>/5 sao. Cảm ơn bạn.</p>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</section>
	<?php
}

/* ------------------------------------------------------------------ chuyên gia */

function cvc_pw_deep_handle(): void {
	check_admin_referer( 'cvc_pw_deep' );
	$token = cvc_auth_token();
	$slot  = absint( $_POST['slot'] ?? 0 );
	$back  = home_url( '/tai-khoan/cong-tac-vien/' ) . '#viec';
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$list = static fn ( $v ) => array_values( array_filter( array_map( 'sanitize_textarea_field', (array) $v ) ) );
	$body = array(
		'scores'   => array_map( 'sanitize_text_field', (array) ( $p['scores'] ?? array() ) ),
		'notes'    => sanitize_textarea_field( (string) ( $p['notes'] ?? '' ) ),
		'feedback' => array(
			'diem_manh' => $list( $p['diem_manh'] ?? array() ),
			'can_sua'   => $list( $p['can_sua'] ?? array() ),
			'viec_ngay' => sanitize_textarea_field( (string) ( $p['viec_ngay'] ?? '' ) ),
			'loi_nhan'  => sanitize_textarea_field( (string) ( $p['loi_nhan'] ?? '' ) ),
		),
	);
	$op  = 'send' === sanitize_key( (string) ( $p['op'] ?? '' ) ) ? 'send' : 'draft';
	$res = ( new CVC_Api_Client( null, 'draft' === $op ? 120 : 20 ) )->post( '/api/me/expert/deep/slots/' . $slot . '/' . $op, $body, $token );
	cvc_redirect_with_notice( $back . '-slot-' . $slot, $res['ok'] ? 'success' : 'error', $res['ok'] ? (string) ( $res['data']['message'] ?? 'Đã lưu.' ) : cvc_api_error_message( $res ), null );
}

/** Pane "Việc được giao" của chuyên gia QLDA. */
function cvc_pw_render_deep_jobs(): void {
	$res = ( new CVC_Api_Client( null, 15 ) )->get( '/api/me/expert/deep', array(), cvc_auth_token() );
	$d   = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
	$crit = (array) ( $d['criteria'] ?? array() );
	$desc = (array) ( $d['criteria_desc'] ?? array() );
	?>
	<style>.dpx{display:grid;gap:14px}.dpx-req{border:1px solid #e5e7eb;border-radius:14px;padding:14px;background:#fff;display:grid;gap:10px}.dpx-slot{border-top:1px dashed #d8dfe7;padding-top:10px;display:grid;gap:8px}.dpx-slot textarea,.dpx-slot input[type=number],.dpx-slot input[type=text]{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:6px 8px;font:inherit}.dpx-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px}.dpx-essay{background:#f8fafc;border-radius:10px;padding:10px;font-size:14px;max-height:420px;overflow:auto}.dpx-btns{display:flex;flex-wrap:wrap;gap:8px}.dpx-btns button{padding:7px 12px;border-radius:9px;font-weight:700}.dpx-ai{background:#eef7f4;color:#0e5b52;border:1px solid #bfe5d9}.dpx-send{background:#0e5b52;color:#fff}.dpx-muted{font-size:12.5px;color:#64748b}</style>
	<div class="pw-sec-head"><div><h2>Đơn Gói chuyên sâu được giao</h2><p>Liên hệ người mua trong 3 ngày làm việc để chốt lịch phỏng vấn thử; bài viết trả trong 48 giờ. AI chỉ sắp xếp ghi chú của bạn thành nháp – bạn đọc, sửa rồi mới gửi.</p></div></div>
	<?php if ( ! $res['ok'] ) : ?><p class="pw-empty"><?php echo esc_html( cvc_api_error_message( $res ) ); ?></p><?php return; endif; ?>
	<?php if ( empty( $d['requests'] ) ) : ?>
		<div class="pw-empty"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i><b>Chưa có đơn nào</b><p>Quản trị giao đơn khi có người mua Gói chuyên sâu; bạn nhận thông báo ngay. Trong lúc chờ, hãy đọc <a href="#huong-dan" data-pw-go="huong-dan">sổ tay chuyên gia</a>.</p></div>
	<?php endif; ?>
	<div class="dpx">
	<?php foreach ( (array) ( $d['requests'] ?? array() ) as $r ) : ?>
		<article class="dpx-req">
			<p style="margin:0"><b>Đơn #<?php echo (int) $r['id']; ?> · <?php echo esc_html( 'deep11' === $r['kind'] ? 'Chuyên sâu 1-1' : 'Gói chuyên sâu' ); ?></b> · <a href="<?php echo esc_url( home_url( '/tuyen-dung/' . (string) $r['tin_slug'] . '/' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) $r['tin'] ); ?></a></p>
			<p class="dpx-muted" style="margin:0"><?php echo esc_html( 'Thù lao ' . ( ! empty( $r['pay_final'] ) ? 'đã chốt' : 'khi xong' ) . ': ' . number_format( (int) ( $r['pay'] ?? 0 ), 0, ',', '.' ) . ' ₫' ); ?></p>
			<p class="dpx-muted" style="margin:0">Người mua: <?php echo esc_html( (string) $r['buyer'] ); ?> – <a href="mailto:<?php echo esc_attr( (string) $r['buyer_email'] ); ?>"><?php echo esc_html( (string) $r['buyer_email'] ); ?></a> (chỉ dùng để chốt lịch và gửi phiếu; không lưu, không chia sẻ)</p>
			<?php foreach ( (array) $r['slots'] as $s ) : $sid = (int) $s['id']; $sc = (array) ( $s['scores'] ?? array() ); $dr = (array) ( $s['ai_draft'] ?? array() ); $fb = (array) ( $s['feedback'] ?? array() ); $src = $fb ?: $dr; ?>
				<div class="dpx-slot" id="viec-slot-<?php echo $sid; ?>">
					<b><?php echo esc_html( cvc_deep_slot_label( $s ) ); ?></b>
					<?php if ( 'reviewed' === $s['status'] ) : ?>
						<span class="dpx-muted">Đã gửi phiếu <?php echo esc_html( wp_date( 'H:i d/m/Y', strtotime( (string) $s['reviewed_at'] . ' UTC' ) ) ); ?></span>
						<?php echo cvc_deep_feedback_html( $s, $crit ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php continue; ?>
					<?php endif; ?>
					<?php if ( 'essay' === $s['kind'] && empty( $s['essay'] ) ) : ?>
						<span class="dpx-muted">Chờ người mua gửi bài.</span>
						<?php continue; ?>
					<?php endif; ?>
					<?php if ( ! empty( $s['essay'] ) ) : ?>
						<details class="dpx-essay" open><summary><b><?php echo esc_html( (string) $s['essay']['title'] ); ?></b> – <?php echo esc_html( 'tổng ' . (float) $s['essay']['max'] . ' điểm' . ( null !== $s['essay']['ai_score'] ? ' · AI chấm ' . (float) $s['essay']['ai_score'] : '' ) ); ?></summary>
							<?php foreach ( (array) $s['essay']['questions'] as $q ) : ?>
								<p><b><?php echo esc_html( (string) $q['label'] . ' (' . (float) $q['points'] . ' điểm)' ); ?></b> <?php echo esc_html( (string) $q['question'] ); ?></p>
								<p style="white-space:pre-wrap;border-left:3px solid #c9a05a;padding-left:8px"><?php echo esc_html( '' !== trim( (string) $q['answer'] ) ? (string) $q['answer'] : '(không trả lời)' ); ?></p>
							<?php endforeach; ?>
						</details>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:grid;gap:8px">
						<?php wp_nonce_field( 'cvc_pw_deep' ); ?>
						<input type="hidden" name="action" value="cvc_pw_deep"><input type="hidden" name="slot" value="<?php echo $sid; ?>">
						<?php if ( 'interview' === $s['kind'] ) : ?>
							<div class="dpx-grid"><?php foreach ( $crit as $k => $l ) : ?><label title="<?php echo esc_attr( (string) ( $desc[ $k ] ?? '' ) ); ?>"><?php echo esc_html( $l ); ?> (0–10)<input type="number" min="0" max="10" name="scores[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( (string) ( $sc[ $k ] ?? '' ) ); ?>"></label><?php endforeach; ?></div>
						<?php elseif ( 'essay' === $s['kind'] ) : ?>
							<label style="max-width:220px">Điểm của bạn (thang 100)<input type="number" min="0" max="100" name="scores[total]" value="<?php echo esc_attr( (string) ( $sc['total'] ?? '' ) ); ?>"></label>
						<?php endif; ?>
						<label>Ghi chú của bạn (AI chỉ dựa vào đây – càng cụ thể càng tốt: ý đạt / thiếu, căn cứ Điều nào, câu trả lời nào tốt)<textarea name="notes" rows="5"><?php echo esc_textarea( (string) ( $s['notes'] ?? '' ) ); ?></textarea></label>
						<div class="dpx-grid">
							<?php for ( $i = 0; $i < 3; $i++ ) : ?><label>Điểm mạnh <?php echo $i + 1; ?><input type="text" name="diem_manh[]" maxlength="600" value="<?php echo esc_attr( (string) ( $src['diem_manh'][ $i ] ?? '' ) ); ?>"></label><?php endfor; ?>
							<?php for ( $i = 0; $i < 3; $i++ ) : ?><label>Cần sửa <?php echo $i + 1; ?><input type="text" name="can_sua[]" maxlength="600" value="<?php echo esc_attr( (string) ( $src['can_sua'][ $i ] ?? '' ) ); ?>"></label><?php endfor; ?>
						</div>
						<label>Việc làm ngay<input type="text" name="viec_ngay" maxlength="600" value="<?php echo esc_attr( (string) ( $src['viec_ngay'] ?? '' ) ); ?>"></label>
						<label>Lời nhắn (không bắt buộc)<input type="text" name="loi_nhan" maxlength="400" value="<?php echo esc_attr( (string) ( $src['loi_nhan'] ?? '' ) ); ?>"></label>
						<div class="dpx-btns">
							<button type="submit" name="op" value="draft" class="dpx-ai"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> AI dựng nháp từ ghi chú</button>
							<button type="submit" name="op" value="send" class="dpx-send" onclick="return confirm('Gửi phiếu cho người mua? Sau khi gửi không sửa được.');">Gửi phiếu cho người mua</button>
						</div>
						<?php if ( $dr && ! $fb ) : ?><p class="dpx-muted">Các ô trên đang điền sẵn từ nháp AI – hãy đọc và sửa cho đúng ý bạn trước khi gửi.</p><?php endif; ?>
					</form>
				</div>
			<?php endforeach; ?>
		</article>
	<?php endforeach; ?>
	</div>
	<?php
}
