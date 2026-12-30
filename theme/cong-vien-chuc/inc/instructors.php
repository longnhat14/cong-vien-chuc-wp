<?php
/**
 * PR5 (14/12/2026): /dang-ky-chuyen-gia/ (giáo viên, chuyên gia đăng ký công khai) và /chuyen-gia/xac-minh/ (chuyên gia đã duyệt
 * xác minh đáp án câu thí sinh nhớ lại, bắt buộc ghi căn cứ Điều). API: /api/instructors*, /api/me/instructor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cvc_ins_url( string $which = 'apply' ): string {
	return home_url( 'queue' === $which ? '/chuyen-gia/xac-minh/' : '/dang-ky-chuyen-gia/' );
}

function cvc_ins_me(): ?array {
	static $me = false;
	if ( false !== $me ) {
		return $me;
	}
	$me    = null;
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null !== $token ) {
		$res = ( new CVC_Api_Client( null, 6 ) )->get( '/api/me/instructor', array(), $token );
		$me  = ! empty( $res['ok'] ) && is_array( $res['data']['data'] ?? null ) ? $res['data']['data'] : null;
	}

	return $me;
}

add_action( 'wp_ajax_cvc_ins_apply', 'cvc_ajax_ins_apply' );
add_action( 'wp_ajax_nopriv_cvc_ins_apply', 'cvc_ajax_ins_apply' );
add_action( 'wp_ajax_cvc_ins_verify', 'cvc_ajax_ins_verify' );
add_action( 'wp_ajax_nopriv_cvc_ins_verify', 'cvc_ajax_ins_verify' );

function cvc_ajax_ins_apply(): void {
	if ( ! check_ajax_referer( 'cvc_ins_apply', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ), 401 );
	}
	$p      = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$fields = array_map( 'sanitize_key', (array) ( $p['fields'] ?? array() ) );
	foreach ( preg_split( '/[,;\n]/', (string) ( $p['fields_other'] ?? '' ) ) ?: array() as $f ) {
		$f = sanitize_text_field( $f );
		if ( '' !== $f ) {
			$fields[] = mb_substr( $f, 0, 80 );
		}
	}
	$body = array(
		'full_name'    => sanitize_text_field( (string) ( $p['full_name'] ?? '' ) ),
		'title'        => sanitize_text_field( (string) ( $p['title'] ?? '' ) ),
		'organization' => sanitize_text_field( (string) ( $p['organization'] ?? '' ) ),
		'fields'       => array_slice( array_values( array_filter( $fields ) ), 0, 8 ),
		'years'        => '' !== (string) ( $p['years'] ?? '' ) ? absint( $p['years'] ) : null,
		'bio'          => sanitize_textarea_field( (string) ( $p['bio'] ?? '' ) ),
		'evidence'     => sanitize_textarea_field( (string) ( $p['evidence'] ?? '' ) ),
		'phone'        => sanitize_text_field( (string) ( $p['phone'] ?? '' ) ),
		'is_public'    => ! empty( $p['is_public'] ),
	);
	$res = ( new CVC_Api_Client( null, 20 ) )->post( '/api/instructors/apply', array_filter( $body, static fn ( $v ) => null !== $v && '' !== $v ), $token );
	cvc_xp_ajax_result( $res, 'Chưa gửi được hồ sơ, thử lại sau.' );
}

function cvc_ajax_ins_verify(): void {
	if ( ! check_ajax_referer( 'cvc_ins_verify', 'n', false ) ) {
		wp_send_json_error( array( 'message' => 'Phiên làm việc hết hạn, tải lại trang.' ), 403 );
	}
	$token = function_exists( 'cvc_auth_token' ) ? cvc_auth_token() : null;
	if ( null === $token ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ), 401 );
	}
	$res = ( new CVC_Api_Client( null, 20 ) )->post(
		'/api/instructors/verify',
		array(
			'experience_id' => absint( $_POST['experience_id'] ?? 0 ),
			'index'         => absint( $_POST['index'] ?? 0 ),
			'answer'        => sanitize_text_field( wp_unslash( (string) ( $_POST['answer'] ?? '' ) ) ),
			'basis'         => sanitize_text_field( wp_unslash( (string) ( $_POST['basis'] ?? '' ) ) ),
			'note'          => sanitize_textarea_field( wp_unslash( (string) ( $_POST['note'] ?? '' ) ) ),
		),
		$token
	);
	$rid = absint( $_POST['tin'] ?? 0 );
	if ( $rid ) {
		delete_transient( 'cvc_sf_' . md5( '/api/recruitments/' . $rid . '/experiences' . wp_json_encode( array() ) ) );
	}
	delete_transient( 'cvc_sf_' . md5( '/api/honor' . wp_json_encode( array() ) ) );
	cvc_xp_ajax_result( $res, 'Chưa lưu được, thử lại sau.' );
}

/**
 * Hàng câu cần xác minh của chuyên gia đã duyệt (dùng chung /chuyen-gia/xac-minh/ và Bàn làm việc → Xác minh đáp án, 30/12/2026).
 */
function cvc_iq_render( array $cvc_iq_me ): void {
	$cvc_iq_res = ( new CVC_Api_Client( null, 15 ) )->get( '/api/instructors/queue', array(), cvc_auth_token() );
	$cvc_iq     = ! empty( $cvc_iq_res['ok'] ) ? (array) ( $cvc_iq_res['data']['data'] ?? array() ) : array();
	?>
	<style>
	.iq-q{background:#fff;border:1px solid #e3e8ee;border-radius:14px;padding:14px;display:grid;gap:8px}
	.iq-q form{display:grid;gap:8px}.iq-q label{display:grid;gap:3px;font-size:13.5px;color:#33404d}
	.iq-q input[type=text],.iq-q textarea{width:100%;border:1px solid #cdd6df;border-radius:10px;padding:8px 10px;font-size:15px}
	.iq-meta{font-size:13px;color:#5c6672;margin:0}.iq-done{color:#1d5c3a;font-weight:700}
	</style>
	<?php if ( ! $cvc_iq ) : ?>
		<div class="dz-panel"><p>Hiện chưa có câu nào cần xác minh. Khi thí sinh gửi chia sẻ và được duyệt, câu mới sẽ xuất hiện ở đây – bạn sẽ thấy ngay khi mở trang. Đã xác minh: <b><?php echo (int) $cvc_iq_me['verified']; ?></b> câu.</p></div>
	<?php else : ?>
		<p class="iq-meta">Đã xác minh: <b><?php echo (int) $cvc_iq_me['verified']; ?></b> câu · còn <?php echo count( $cvc_iq ); ?> câu trong hàng.</p>
		<?php $cvc_iq_n = wp_create_nonce( 'cvc_ins_verify' ); ?>
		<?php foreach ( $cvc_iq as $q ) : ?>
			<article class="iq-q">
				<p class="iq-meta"><?php if ( ! empty( $q['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_recruitment_url( (string) $q['slug'] ) . '#kinh-nghiem-thi' ); ?>" target="_blank" rel="noopener"><?php echo esc_html( (string) $q['exam'] ); ?></a><?php else : ?><?php echo esc_html( (string) $q['exam'] ); ?><?php endif; ?> · <?php echo esc_html( (string) $q['round'] ); ?><?php echo ! empty( $q['topics'] ) ? ' · chủ đề: ' . esc_html( implode( '; ', array_slice( (array) $q['topics'], 0, 4 ) ) ) : ''; ?></p>
				<p><span class="cvc-xp-lbl">Tái dựng từ trí nhớ</span> <?php echo esc_html( (string) $q['text'] ); ?></p>
				<?php if ( '' !== (string) $q['answer'] ) : ?><p class="iq-meta">Thí sinh nhớ đáp án: <b><?php echo esc_html( (string) $q['answer'] ); ?></b><?php echo ! empty( $q['confidence'] ) ? ' (' . esc_html( (string) $q['confidence'] ) . ')' : ''; ?></p><?php endif; ?>
				<form data-iq-form>
					<input type="hidden" name="action" value="cvc_ins_verify"><input type="hidden" name="n" value="<?php echo esc_attr( $cvc_iq_n ); ?>">
					<input type="hidden" name="experience_id" value="<?php echo (int) $q['experience_id']; ?>"><input type="hidden" name="index" value="<?php echo (int) $q['index']; ?>"><input type="hidden" name="tin" value="<?php echo (int) ( $q['recruitment_id'] ?? 0 ); ?>">
					<label>Đáp án đúng <input type="text" name="answer" required maxlength="500" value="<?php echo esc_attr( (string) $q['answer'] ); ?>"></label>
					<label>Căn cứ (số văn bản + Điều) <input type="text" name="basis" required maxlength="300" placeholder="VD: Khoản 2 Điều 25 Luật Viên chức 2010 (sửa đổi 2019)"></label>
					<label>Ghi chú cho người ôn (không bắt buộc) <textarea name="note" rows="2" maxlength="500"></textarea></label>
					<p><button class="cvc-honor-btn" type="submit" style="border:0;cursor:pointer;padding:9px 16px">Xác minh &amp; ghi tên tôi</button> <span class="iq-meta" data-iq-msg aria-live="polite"></span></p>
				</form>
			</article>
		<?php endforeach; ?>
		<script>
		document.addEventListener('submit',function(e){var f=e.target.closest('[data-iq-form]');if(!f)return;e.preventDefault();var m=f.querySelector('[data-iq-msg]'),b=f.querySelector('button');b.disabled=true;m.textContent='Đang lưu...';
		fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:new FormData(f),credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){if(j&&j.success){f.outerHTML='<p class="iq-done">✓ '+((j.data&&j.data.message)||'Đã xác minh.').replace(/</g,'&lt;')+'</p>';}else{m.textContent=(j&&j.data&&j.data.message)||'Chưa lưu được.';b.disabled=false;}}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';b.disabled=false;});});
		</script>
	<?php endif; ?>
	<?php
}
