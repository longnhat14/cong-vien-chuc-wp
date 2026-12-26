<?php
/**
 * Phòng luyện phỏng vấn vòng 2 tuyển viên chức (26/12/2026, P3 – anh Nhật duyệt "phòng phỏng vấn có AI").
 * Trang /phong-phong-van/ (template-interview-room.php) + JS assets/js/interview-room.js.
 * Bốc thăm 3 câu theo vị trí, chuẩn bị + trả lời theo đồng hồ, ghi giọng nói thành chữ ngay trên trình duyệt, tự chấm theo gợi ý;
 * AI nhận xét theo 8 năng lực (cần đăng nhập): ajax cvc_ir_review → /api/interview-room/review.
 * Kèm máy tính điểm vòng 2 (tỷ lệ điểm viết / phỏng vấn theo thông báo của tin) – dùng chung cho trang tin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_ir_url( string $vt = '', int $rid = 0 ): string {
	$args = array_filter( array( 'vt' => $vt, 'tin' => $rid ?: null ) );
	return $args ? add_query_arg( $args, home_url( '/phong-phong-van/' ) ) : home_url( '/phong-phong-van/' );
}

/** Ngân hàng câu, 8 năng lực, ngành – cache 10 phút. */
function cvc_ir_data(): array {
	$raw = cvc_ci_api( '/api/interview-room', array(), null, 15, 600 );
	return ! empty( $raw['ok'] ) && is_array( $raw['data']['data'] ?? null ) ? (array) $raw['data']['data'] : array();
}

add_action( 'wp_enqueue_scripts', 'cvc_ir_assets', 56 );
function cvc_ir_assets(): void {
	if ( 'interview-room' !== (string) get_query_var( 'cvc_page' ) ) {
		return;
	}
	$js = get_theme_file_path( '/assets/js/interview-room.js' );
	wp_enqueue_script( 'cvc-ir', get_theme_file_uri( '/assets/js/interview-room.js' ), array(), (string) @filemtime( $js ), true );
}

add_action( 'wp_ajax_cvc_ir_review', 'cvc_ir_review' );
add_action( 'wp_ajax_nopriv_cvc_ir_review', 'cvc_ir_review' );
function cvc_ir_review(): void {
	nocache_headers();
	if ( ! check_ajax_referer( 'cvc_ir_review', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn – hãy sao chép lời trả lời, tải lại trang rồi gửi lại.' ) );
	}
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token ) {
		wp_send_json_error( array( 'code' => 'login', 'message' => 'Đăng nhập (miễn phí) để nhờ AI nhận xét phần trả lời phỏng vấn.', 'login' => cvc_login_url( cvc_ir_url() ) ) );
	}
	$in = json_decode( (string) wp_unslash( $_POST['payload'] ?? '' ), true );
	if ( ! is_array( $in ) ) {
		wp_send_json_error( array( 'message' => 'Dữ liệu gửi lên chưa đúng.' ) );
	}
	$items = array();
	foreach ( array_slice( (array) ( $in['items'] ?? array() ), 0, 4 ) as $it ) {
		$items[] = array(
			'id'   => preg_replace( '/[^A-Z0-9]/', '', strtoupper( (string) ( $it['id'] ?? '' ) ) ),
			'text' => mb_substr( sanitize_textarea_field( (string) ( $it['text'] ?? '' ) ), 0, 8000 ),
			'sec'  => min( 4000, absint( $it['sec'] ?? 0 ) ),
		);
	}
	$body = array(
		'sector'         => preg_replace( '/[^A-Z]/', '', strtoupper( (string) ( $in['sector'] ?? '' ) ) ),
		'recruitment_id' => absint( $in['tin'] ?? 0 ) ?: null,
		'prep_min'       => min( 30, absint( $in['prep_min'] ?? 15 ) ),
		'answer_min'     => max( 5, min( 60, absint( $in['answer_min'] ?? 30 ) ) ),
		'items'          => $items,
		'source'         => 'speech' === ( $in['source'] ?? '' ) ? 'speech' : 'typed',
	);
	$res = ( new CVC_Api_Client( null, 170 ) )->post( '/api/interview-room/review', $body, $token );
	if ( empty( $res['ok'] ) ) {
		wp_send_json_error( array( 'message' => cvc_api_error_message( $res ) ) );
	}
	wp_send_json_success( (array) ( $res['data']['data'] ?? array() ) );
}

add_action( 'wp_ajax_cvc_ir_history', 'cvc_ir_history' );
add_action( 'wp_ajax_nopriv_cvc_ir_history', 'cvc_ir_history' );
function cvc_ir_history(): void {
	nocache_headers();
	$token = cvc_is_logged_in() ? cvc_auth_token() : null;
	if ( ! $token || ! check_ajax_referer( 'cvc_ir_review', 'nonce', false ) ) {
		wp_send_json_success( array() );
	}
	$res = ( new CVC_Api_Client( null, 15 ) )->get( '/api/interview-room/history', array(), $token );
	wp_send_json_success( ! empty( $res['ok'] ) ? (array) ( $res['data']['data'] ?? array() ) : array() );
}

/**
 * Máy tính điểm vòng 2 (thi viết + phỏng vấn). $rules từ API (round2.rules): w_written, w_interview, pass, each_half, text.
 * Chỉ hiện khi thông báo ghi rõ tỷ lệ; mọi số lấy từ thông báo của tin.
 */
function cvc_r2_calc_html( array $rules, string $id = 'r2c' ): string {
	$ww = (int) ( $rules['w_written'] ?? 0 );
	$wi = (int) ( $rules['w_interview'] ?? 0 );
	if ( $ww <= 0 || $wi <= 0 ) {
		return '';
	}
	$pass = (int) ( $rules['pass'] ?? 0 );
	$half = ! empty( $rules['each_half'] );
	$id   = sanitize_html_class( $id );
	ob_start();
	?>
	<div class="r2c" id="<?php echo esc_attr( $id ); ?>" data-r2c data-ww="<?php echo esc_attr( (string) $ww ); ?>" data-wi="<?php echo esc_attr( (string) $wi ); ?>" data-pass="<?php echo esc_attr( (string) $pass ); ?>" data-half="<?php echo $half ? '1' : '0'; ?>">
		<p class="r2c-rule">Điểm vòng 2 = <b><?php echo esc_html( (string) $ww ); ?>% điểm viết</b> + <b><?php echo esc_html( (string) $wi ); ?>% điểm phỏng vấn</b> (thang 100, làm tròn 2 chữ số thập phân)<?php echo $pass ? '; đạt khi từ <b>' . esc_html( (string) $pass ) . ' điểm</b>' : ''; ?><?php echo $half ? ' và mỗi bài đạt từ 50% điểm tối đa' : ''; ?> – theo thông báo của tin.</p>
		<div class="r2c-in">
			<label for="<?php echo esc_attr( $id ); ?>-w"><span>Điểm thi viết</span><input id="<?php echo esc_attr( $id ); ?>-w" type="number" inputmode="decimal" min="0" max="100" step="0.25" placeholder="VD 62" data-r2c-w></label>
			<label for="<?php echo esc_attr( $id ); ?>-i"><span>Điểm phỏng vấn</span><input id="<?php echo esc_attr( $id ); ?>-i" type="number" inputmode="decimal" min="0" max="100" step="0.25" placeholder="VD 70" data-r2c-i></label>
			<output class="r2c-out" data-r2c-out aria-live="polite"><span>Điểm vòng 2</span><b>–</b></output>
		</div>
		<p class="r2c-msg" data-r2c-msg>Nhập điểm tự chấm bài viết và phỏng vấn để biết mình đã qua ngưỡng chưa, và cần bao nhiêu điểm phỏng vấn để bù.</p>
	</div>
	<?php
	return (string) ob_get_clean();
}

/** CSS + JS nhỏ của máy tính (in 1 lần mỗi trang). */
function cvc_r2_calc_assets(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style>
	.r2c{border:1px solid #dde4ec;border-radius:14px;padding:14px;background:#fff}
	.r2c-rule{margin:0 0 10px;font-size:14.5px;line-height:1.55;color:#33404d}
	.r2c-in{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;align-items:end}
	.r2c-in label{display:grid;gap:4px;font:600 14px Arial,sans-serif;color:#33404d}
	.r2c-in input{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #cfd9e3;border-radius:10px;font:600 18px Arial,sans-serif;font-variant-numeric:tabular-nums}
	.r2c-in input:focus{outline:2px solid #c9a05a;border-color:#c9a05a}
	.r2c-out{display:grid;gap:2px;padding:8px 12px;border-radius:10px;background:#f3f6fa;font:600 13px Arial,sans-serif;color:#55657a}
	.r2c-out b{font:800 28px/1.1 Arial,sans-serif;color:#0f2a4a;font-variant-numeric:tabular-nums}
	.r2c-out.is-ok{background:#e7f3ec}.r2c-out.is-ok b{color:#1f5e42}.r2c-out.is-bad{background:#fbe7e3}.r2c-out.is-bad b{color:#8a2a1c}
	.r2c-msg{margin:10px 0 0;font-size:14.5px;line-height:1.55;color:#33404d}
	</style>
	<script>
	(function(){function n(v){v=parseFloat(String(v).replace(',','.'));return isFinite(v)?Math.max(0,Math.min(100,v)):null;}
	function f(x){return (Math.round(x*100)/100).toLocaleString('vi-VN',{maximumFractionDigits:2});}
	document.querySelectorAll('[data-r2c]').forEach(function(b){var ww=+b.dataset.ww/100,wi=+b.dataset.wi/100,pass=+b.dataset.pass||0,half=b.dataset.half==='1';
	var W=b.querySelector('[data-r2c-w]'),I=b.querySelector('[data-r2c-i]'),O=b.querySelector('[data-r2c-out]'),M=b.querySelector('[data-r2c-msg]');
	function run(){var w=n(W.value),i=n(I.value);O.classList.remove('is-ok','is-bad');
	if(w===null){O.querySelector('b').textContent='–';return;}
	if(i===null){var need=pass?(pass-ww*w)/wi:null;need=need===null?null:Math.max(half?50:0,need);
	O.querySelector('b').textContent='–';M.textContent=need===null?'Nhập thêm điểm phỏng vấn.':(need>100?'Với '+f(w)+' điểm viết, dù phỏng vấn 100 điểm vẫn chưa đủ '+pass+' điểm – cần tăng điểm viết.':(half&&w<50?'Bài viết dưới 50 điểm nên chưa đạt dù phỏng vấn cao – cần tăng điểm viết.':'Với '+f(w)+' điểm viết, bạn cần phỏng vấn từ '+f(need)+' điểm để đạt.'));return;}
	var t=Math.round((ww*w+wi*i)*100)/100,ok=(!pass||t>=pass)&&(!half||(w>=50&&i>=50));
	O.querySelector('b').textContent=f(t);O.classList.add(ok?'is-ok':'is-bad');
	M.textContent=ok?'Đạt ngưỡng vòng 2 theo thông báo. Người trúng tuyển còn xếp theo điểm từ cao xuống thấp trong chỉ tiêu, nên hãy tăng điểm thêm.':(half&&(w<50||i<50)?'Chưa đạt: '+(w<50?'bài viết':'phỏng vấn')+' dưới 50% điểm tối đa.':'Chưa đạt: còn thiếu '+f(pass-t)+' điểm.');}
	W.addEventListener('input',run);I.addEventListener('input',run);});})();
	</script>
	<?php
}
