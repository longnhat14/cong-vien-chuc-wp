<?php
/**
 * 24/12/2026 (M2): đặt mua dịch vụ chuyên gia – giáo viên chấm video (A), gọi 1-1 (B), hội đồng 3 giám khảo (B3), thủ khoa hướng dẫn (C).
 * - Khối dịch vụ trên /goi-on-thi/ (cvc_mb_services_section), trang đặt /dat-lich-chuyen-gia/?loai=..., thanh toán bằng trang QR có sẵn.
 * - Tài khoản: "Lịch hẹn chuyên gia" (cvc_mb_my_box); cộng tác viên: "Việc được giao" trên /dang-ky-giao-vien-gop-y/ (cvc_mb_jobs_box).
 * API: /api/mentoring/availability, /api/mentoring/bookings, /api/me/mentor-bookings, /api/me/mentor-jobs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_MB_ICONS = array( 'async' => 'fa-video', 'live' => 'fa-chalkboard-user', 'panel' => 'fa-users-viewfinder', 'coach' => 'fa-trophy' );

function cvc_mb_url( string $kind = '' ): string {
	return add_query_arg( array_filter( array( 'loai' => $kind ) ), home_url( '/dat-lich-chuyen-gia/' ) );
}

/** Dịch vụ đang mở (nhân viên đăng nhập xem trước kể cả khi công tắc tắt). Khách: cache 5 phút. */
function cvc_mb_availability(): array {
	$token = cvc_auth_token();
	if ( $token ) {
		$r = ( new CVC_Api_Client( null, 8 ) )->get( '/api/mentoring/availability', array(), $token );
	} else {
		$r = cvc_ci_api( '/api/mentoring/availability', array(), null, 8, 300 );
	}
	return ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? (array) $r['data']['data'] : array();
}

function cvc_mb_money( $n ): string {
	return number_format( (float) $n, 0, ',', '.' ) . ' ₫';
}

/** Khối "Chuyên gia đồng hành" trên trang Gói ôn thi. */
function cvc_mb_services_section( array $only = array() ): void {
	$av = cvc_mb_availability();
	if ( $only && ! empty( $av['kinds'] ) ) { // 01/01/2027: trang ngành chỉ hiện dịch vụ hợp ngành (Gói chung: thủ khoa)
		$av['kinds'] = array_intersect_key( (array) $av['kinds'], array_flip( $only ) );
	}
	if ( empty( $av['kinds'] ) ) {
		return;
	}
	$desc = array(
		'async' => 'Gửi video tập giảng, giáo viên đang dạy nhận xét theo phiếu chấm: điểm từng nhóm, mốc thời gian cần sửa, 3 việc ưu tiên. Hạn ' . (int) ( $av['review_hours'] ?? 48 ) . ' giờ.',
		'live'  => 'Gọi video 60 phút với giáo viên đúng môn: giảng thử, hỏi đáp, sửa ngay tại chỗ. Bạn chọn 2–3 khung giờ, giáo viên chốt.',
		'panel' => 'Thi thử vòng 2 trước ' . (int) ( $av['panel_size'] ?? 3 ) . ' giám khảo như hội đồng thật: mỗi người chấm và nhận xét riêng, trưởng ban tổng hợp.',
		'coach' => 'Buổi hướng dẫn ôn vòng 1 với thủ khoa / người điểm cao vòng 1 đã được đối chiếu kết quả chính thức: cách ôn, phân bổ thời gian, lỗi hay mất điểm.',
	);
	?>
	<section class="gp-sec gp-experts" id="chuyen-gia">
		<div class="gp-wrap">
			<header class="gp-head">
				<p class="gp-kicker">Chuyên gia đồng hành</p>
				<h2><?php echo array( 'coach' ) === $only ? 'Người đã đỗ chỉ đường' : 'Người thật chấm bài,<br>người đã đỗ chỉ đường'; // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
				<p>Trả theo lượt, không cần gói. Cộng tác viên đều được đối chiếu minh chứng và ký cam kết liêm chính trước khi nhận lượt.</p>
			</header>
			<div class="gp-egrid">
				<?php foreach ( (array) $av['kinds'] as $k => $v ) : ?>
					<article class="gp-expert<?php echo ! empty( $v['open'] ) ? '' : ' is-soon'; ?>">
						<span class="gp-bico" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( CVC_MB_ICONS[ $k ] ?? 'fa-user-tie' ); ?>"></i></span>
						<h3><?php echo esc_html( (string) $v['label'] ); ?></h3>
						<p class="gp-eprice"><?php echo (int) $v['price_min'] === (int) $v['price_max'] ? esc_html( cvc_mb_money( $v['price_min'] ) ) : esc_html( cvc_mb_money( $v['price_min'] ) . ' – ' . cvc_mb_money( $v['price_max'] ) ); ?><small>/ lượt</small></p>
						<p class="gp-edesc"><?php echo esc_html( $desc[ $k ] ?? '' ); ?></p>
						<?php if ( 'coach' !== $k ) : ?><p class="gp-etier">Giá theo hạng: giáo viên · đúng bộ môn · cốt cán</p><?php endif; ?>
						<?php if ( ! empty( $v['open'] ) ) : ?>
							<a class="gp-btn is-navy" href="<?php echo esc_url( cvc_mb_url( $k ) ); ?>"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Đặt lượt</a>
						<?php else : ?>
							<span class="gp-btn is-soft is-disabled" aria-disabled="true"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i> Sắp mở – đang tuyển <?php echo 'coach' === $k ? 'thủ khoa' : 'giáo viên'; ?></span>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
			<p class="gp-micro">Bạn là giáo viên đang dạy hoặc thủ khoa kỳ thi gần đây? <a href="<?php echo esc_url( home_url( '/tuyen-dung/cong-tac-vien-cong-vien-chuc/' ) ); ?>">Đăng ký làm cộng tác viên, nhận 70% mỗi lượt</a>.</p>
		</div>
	</section>
	<?php
}

/* ---------------------------------------------------------------- trang đặt lượt */
add_action(
	'template_redirect',
	static function (): void {
		$path = untrailingslashit( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore
		if ( '/dat-lich-chuyen-gia' !== $path ) {
			return;
		}
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'cvc: đặt lượt chuyên gia' );
		status_header( 200 );
		global $wp_query;
		$wp_query->is_404 = false;
		$kind = sanitize_key( (string) ( $_GET['loai'] ?? 'live' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$av   = cvc_mb_availability();
		$k    = (array) ( $av['kinds'][ $kind ] ?? array() );
		cvc_seo_set_title( ( $k['label'] ?? 'Đặt lượt chuyên gia' ) . ' – Công Viên Chức' );
		cvc_seo_set_noindex();
		wp_enqueue_style( 'cvc-goi', get_template_directory_uri() . '/assets/css/goi-on-thi.css', array(), (string) filemtime( get_template_directory() . '/assets/css/goi-on-thi.css' ) );
		get_header();
		$token = cvc_auth_token();
		$self  = cvc_mb_url( $kind );
		$tomorrow = wp_date( 'Y-m-d\TH:i', time() + 2 * DAY_IN_SECONDS );
		?>
		<main id="main" class="gp">
		<section class="gp-sec"><div class="gp-wrap mb">
			<?php cvc_render_notice(); ?>
			<p class="gp-kicker"><a href="<?php echo esc_url( home_url( '/goi-on-thi/#chuyen-gia' ) ); ?>">← Chuyên gia đồng hành</a></p>
			<?php if ( ! $k ) : ?>
				<h1 class="mb-h1">Không tìm thấy dịch vụ</h1>
			<?php elseif ( empty( $k['open'] ) ) : ?>
				<h1 class="mb-h1"><?php echo esc_html( (string) $k['label'] ); ?></h1>
				<p class="gp-alert is-warn">Dịch vụ này sắp mở – chúng tôi đang đối chiếu hồ sơ cộng tác viên. Quay lại sau ít ngày nhé.</p>
			<?php elseif ( null === $token ) : ?>
				<h1 class="mb-h1"><?php echo esc_html( (string) $k['label'] ); ?></h1>
				<p><a class="gp-btn is-gold" href="<?php echo esc_url( cvc_login_url( $self ) ); ?>">Đăng nhập để đặt lượt</a></p>
			<?php else : ?>
				<h1 class="mb-h1"><span class="gp-bico" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( CVC_MB_ICONS[ $kind ] ?? 'fa-user-tie' ); ?>"></i></span> <?php echo esc_html( (string) $k['label'] ); ?></h1>
				<form class="mb-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'cvc_mb_book' ); ?>
					<input type="hidden" name="action" value="cvc_mb_book">
					<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
					<?php if ( 'coach' === $kind ) : ?>
						<label for="mb-part">Phần thi vòng 1 muốn được hướng dẫn
							<select id="mb-part" name="part"><option value="">Chung – cách ôn cả vòng 1</option><?php foreach ( (array) ( $av['v1_parts'] ?? array() ) as $pk => $pl ) : ?><option value="<?php echo esc_attr( $pk ); ?>"><?php echo esc_html( $pl ); ?></option><?php endforeach; ?></select>
						</label>
						<p class="mb-price">Giá: <b><?php echo esc_html( cvc_mb_money( $k['price_min'] ) ); ?></b> / buổi 60 phút</p>
					<?php else : ?>
						<div class="mb-row">
							<label for="mb-subj">Môn <select id="mb-subj" name="subject" required><?php foreach ( (array) ( $av['subjects'] ?? array() ) as $sk => $sl ) : ?><option value="<?php echo esc_attr( $sk ); ?>"><?php echo esc_html( implode( ' / ', array_unique( array_values( (array) $sl ) ) ) ); ?></option><?php endforeach; ?></select></label>
							<label for="mb-grade">Lớp dạy thử <select id="mb-grade" name="grade" required><?php for ( $g = 1; $g <= 9; $g++ ) : ?><option value="<?php echo (int) $g; ?>"<?php selected( 6, $g ); ?>>Lớp <?php echo (int) $g; ?></option><?php endfor; ?></select></label>
						</div>
						<fieldset class="mb-tiers"><legend>Hạng giáo viên</legend>
							<?php $tiers = (array) ( $av['tiers'] ?? array() ); foreach ( array( 'bat_ky', 'bo_mon', 'cot_can' ) as $i => $tk ) : ?>
								<label class="mb-tier"><input type="radio" name="tier" value="<?php echo esc_attr( $tk ); ?>"<?php checked( 'bo_mon', $tk ); ?>><span><b><?php echo esc_html( (string) ( $tiers[ $tk ] ?? $tk ) ); ?></b><em><?php echo esc_html( cvc_mb_money( $k['prices'][ $tk ] ?? 0 ) ); ?></em></span></label>
							<?php endforeach; ?>
						</fieldset>
						<p class="mb-hint">Giáo viên đúng bộ môn và cốt cán phải dạy đúng môn – cấp bạn chọn. Nếu hạng đó chưa có người, hệ thống báo để bạn chọn hạng khác.</p>
					<?php endif; ?>
					<?php if ( 'async' === $kind ) : ?>
						<label for="mb-video">Đường dẫn video tập giảng <input id="mb-video" type="url" name="video_url" required placeholder="https://drive.google.com/…" maxlength="500"></label>
						<p class="mb-hint">Để chế độ chia sẻ "Bất kỳ ai có đường liên kết" hoặc video YouTube không công khai. Chỉ giáo viên nhận lượt thấy đường dẫn này; bạn có thể tắt chia sẻ sau khi nhận nhận xét.</p>
					<?php else : ?>
						<div class="mb-open" data-mb-open data-kind="<?php echo esc_attr( $kind ); ?>" data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" hidden>
							<p class="mb-open-h"><b>Giờ <?php echo 'coach' === $kind ? 'thủ khoa' : 'giáo viên'; ?> đang mở</b> – chọn 1 giờ là đủ (giờ Việt Nam, 14 ngày tới)</p>
							<div class="mb-open-list" data-mb-open-list role="group" aria-label="Giờ đang mở"></div>
						</div>
						<fieldset class="mb-slots" data-mb-own><legend data-mb-own-l>2–3 khung giờ bạn rảnh (giờ Việt Nam)</legend>
							<?php for ( $i = 0; $i < 3; $i++ ) : ?><input type="datetime-local" name="slots[]" min="<?php echo esc_attr( $tomorrow ); ?>" step="1800" <?php echo $i < 2 ? 'required data-mb-req' : ''; ?> aria-label="Khung giờ <?php echo (int) ( $i + 1 ); ?>"><?php endfor; ?>
						</fieldset>
						<p class="mb-hint">Tự nhập giờ: cách hiện tại ít nhất 1 ngày, trong vòng 30 ngày, ít nhất 2 khung. Người nhận chốt 1 khung và gửi đường dẫn phòng họp qua email.</p>
					<?php endif; ?>
					<label for="mb-note">Bạn cần góp ý điều gì? <textarea id="mb-note" name="note" rows="4" required minlength="15" maxlength="2000" placeholder="VD: Bài 'Phép cộng phân số' lớp 6, thi vòng 2 ở Quảng Ngãi tháng 3; muốn được sửa phần mở bài và cách đặt câu hỏi."></textarea></label>
					<button type="submit" class="gp-btn is-gold">Tiếp tục thanh toán bằng mã QR <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
					<p class="mb-hint">Bạn chỉ trả tiền ở bước sau. Sau khi tiền về, hệ thống tự giao cho người phù hợp và gửi email cho bạn.</p>
				</form>
			<?php endif; ?>
		</div></section>
		</main>
		<style>
		.mb{max-width:760px}
		.mb-h1{display:flex;align-items:center;gap:14px;font-size:clamp(26px,3vw,34px);font-weight:normal;color:#0b2238;margin:10px 0 18px}
		.mb-form{display:grid;gap:14px;padding:24px;border-radius:20px;background:#fff;border:1px solid #dfe6ea;box-shadow:0 10px 26px #0b22380d}
		.mb-form label,.mb-form legend{display:grid;gap:6px;font-size:15px;color:#334656}
		.mb-form select,.mb-form input[type=url],.mb-form input[type=datetime-local],.mb-form textarea{width:100%;font:inherit;font-size:15px;padding:10px 12px;border-radius:12px;border:1px solid #cdd6df;background:#fff}
		.mb-form fieldset{border:0;margin:0;padding:0;display:grid;gap:8px}
		.mb-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
		.mb-tiers{grid-template-columns:repeat(3,minmax(0,1fr))}.mb-tiers legend{grid-column:1/-1}
		.mb-tier{position:relative;cursor:pointer}.mb-tier input{position:absolute;opacity:0}
		.mb-tier span{display:grid;gap:2px;padding:12px;border-radius:14px;border:1.5px solid #dfe6ea;text-align:center;transition:border-color .2s,background .2s}
		.mb-tier em{font-style:normal;font-size:18px;color:#0b2238}
		.mb-tier input:checked+span{border-color:#c99c43;background:#fffaf0;box-shadow:0 6px 16px #c99c4326}
		.mb-tier input:focus-visible+span{outline:3px solid #c99c4399}
		.mb-slots{grid-template-columns:repeat(3,minmax(0,1fr))}.mb-slots legend{grid-column:1/-1}
		.mb-hint{margin:-6px 0 0;font-size:13.5px;color:#5a6c79}.mb-price{font-size:16px}
		.mb-open{display:grid;gap:8px;padding:12px;border-radius:14px;background:#f4f8fb;border:1px solid #d6e3ee}.mb-open[hidden]{display:none}.mb-open-h{margin:0;font-size:14.5px}
		.mb-open-list{display:flex;flex-wrap:wrap;gap:8px}.mb-open-list label{position:relative;cursor:pointer}.mb-open-list input{position:absolute;opacity:0}
		.mb-open-list span{display:grid;padding:7px 11px;border-radius:11px;border:1.5px solid #cdd6df;background:#fff;text-align:center;font-size:13px;line-height:1.3}.mb-open-list span b{font-size:15px;color:#0b2238}
		.mb-open-list input:checked+span{border-color:#c99c43;background:#fffaf0;box-shadow:0 4px 12px #c99c4326}.mb-open-list input:focus-visible+span{outline:3px solid #c99c4399}
		@media (max-width:640px){.mb-row,.mb-tiers,.mb-slots{grid-template-columns:1fr}.mb-form{padding:16px}}
		</style>
		<script>
		(function(){
			var box=document.querySelector('[data-mb-open]');if(!box){return;}
			var form=box.closest('form'),list=box.querySelector('[data-mb-open-list]'),own=form.querySelector('[data-mb-own]'),ownL=form.querySelector('[data-mb-own-l]');
			var val=function(n){var el=form.querySelector('[name="'+n+'"]:checked')||form.querySelector('[name="'+n+'"]');return el?el.value:'';};
			function sync(){
				var picked=list.querySelectorAll('input:checked').length;
				form.querySelectorAll('[data-mb-req]').forEach(function(i){i.required=picked===0;});
				if(ownL){ownL.textContent=picked?'Hoặc thêm giờ khác bạn rảnh (không bắt buộc)':'2–3 khung giờ bạn rảnh (giờ Việt Nam)';}
			}
			function load(){
				var q=new URLSearchParams({action:'cvc_mb_open',kind:box.getAttribute('data-kind'),tier:val('tier'),subject:val('subject'),grade:val('grade')});
				fetch(box.getAttribute('data-url')+'?'+q.toString(),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
					var t=(j&&j.data&&j.data.times)||[];list.innerHTML='';
					t.forEach(function(x){var l=document.createElement('label');l.innerHTML='<input type="checkbox" name="slots[]" value=""><span><b></b><em style="font-style:normal"></em></span>';l.querySelector('input').value=x.v;l.querySelector('b').textContent=x.hm;l.querySelector('em').textContent=x.day;list.appendChild(l);});
					box.hidden=t.length===0;sync();
				}).catch(function(){box.hidden=true;sync();});
			}
			list.addEventListener('change',function(e){if(list.querySelectorAll('input:checked').length>3&&e.target.checked){e.target.checked=false;}sync();});
			form.addEventListener('change',function(e){if(e.target.name==='tier'||e.target.name==='subject'||e.target.name==='grade'){load();}});
			load();
		})();
		</script>
		<?php
		get_footer();
		exit;
	},
	2
);

/** 30/12/2026: giờ giáo viên đang mở (14 ngày tới) cho trang đặt lượt – gọi lại khi đổi môn / lớp / hạng. */
foreach ( array( 'wp_ajax_cvc_mb_open', 'wp_ajax_nopriv_cvc_mb_open' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		nocache_headers();
		$kind = sanitize_key( (string) ( $_GET['kind'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $kind, array( 'live', 'panel', 'coach' ), true ) ) {
			wp_send_json_success( array( 'times' => array() ) );
		}
		$q   = array_filter(
			array(
				'kind'    => $kind,
				'tier'    => sanitize_key( (string) ( $_GET['tier'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification
				'subject' => sanitize_key( (string) ( $_GET['subject'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification
				'grade'   => absint( $_GET['grade'] ?? 0 ) ?: null, // phpcs:ignore WordPress.Security.NonceVerification
			)
		);
		$res = ( new CVC_Api_Client( null, 10 ) )->get( '/api/mentoring/open-times', $q, cvc_auth_token() );
		$t   = ! empty( $res['ok'] ) ? (array) ( $res['data']['data']['times'] ?? array() ) : array();
		$out = array();
		foreach ( array_slice( $t, 0, 40 ) as $vn ) {
			$ts = strtotime( (string) $vn . ' +07:00' );
			if ( $ts ) {
				$out[] = array( 'v' => (string) $vn, 'day' => array( 'CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7' )[ (int) wp_date( 'w', $ts ) ] . ' ' . wp_date( 'd/m', $ts ), 'hm' => wp_date( 'H:i', $ts ) );
			}
		}
		wp_send_json_success( array( 'times' => $out ) );
	} );
}

add_action( 'admin_post_cvc_mb_book', 'cvc_mb_handle_book' );
add_action( 'admin_post_nopriv_cvc_mb_book', 'cvc_mb_handle_book' );

function cvc_mb_handle_book(): void {
	check_admin_referer( 'cvc_mb_book' );
	$kind  = sanitize_key( (string) ( $_POST['kind'] ?? '' ) );
	$back  = cvc_mb_url( $kind );
	$token = cvc_auth_token();
	if ( null === $token ) {
		wp_safe_redirect( cvc_login_url( $back ) );
		exit;
	}
	$p     = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$slots = array_values( array_filter( array_map( static fn ( $s ) => str_replace( 'T', ' ', sanitize_text_field( (string) $s ) ), (array) ( $p['slots'] ?? array() ) ) ) );
	$body  = array_filter(
		array(
			'kind'      => $kind,
			'tier'      => sanitize_key( (string) ( $p['tier'] ?? '' ) ),
			'subject'   => sanitize_key( (string) ( $p['subject'] ?? '' ) ),
			'grade'     => absint( $p['grade'] ?? 0 ) ?: null,
			'part'      => sanitize_key( (string) ( $p['part'] ?? '' ) ),
			'note'      => sanitize_textarea_field( (string) ( $p['note'] ?? '' ) ),
			'video_url' => esc_url_raw( (string) ( $p['video_url'] ?? '' ) ),
			'slots'     => $slots,
		),
		static fn ( $v ) => null !== $v && '' !== $v && array() !== $v
	);
	$res = ( new CVC_Api_Client( null, 15 ) )->post( '/api/mentoring/bookings', $body, $token );
	if ( ! $res['ok'] ) {
		cvc_redirect_with_notice( $back, 'error', cvc_api_error_message( $res ), null );
		return;
	}
	$id    = (int) ( $res['data']['data']['id'] ?? 0 );
	$order = ( new CVC_Order_Service() )->create( array( array( 'type' => 'mentor_booking', 'id' => $id ) ), $token );
	if ( ! $order['ok'] ) {
		cvc_redirect_with_notice( $back, 'error', ! empty( $order['error'] ) ? (string) $order['error'] : cvc_api_error_message( $order ), null );
		return;
	}
	$url = cvc_order_pay_url( $order, cvc_account_url( 'my-documents' ) . '#lich-chuyen-gia' );
	if ( '' === $url ) {
		cvc_redirect_with_notice( $back, 'error', 'Không khởi tạo được thanh toán. Vui lòng thử lại sau.', null );
		return;
	}
	wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect -- trang QR nội bộ hoặc cổng VNPay.
	exit;
}

/* ---------------------------------------------------------------- tài khoản: lịch hẹn của tôi */
function cvc_mb_my_box(): void {
	$token = cvc_auth_token();
	if ( null === $token ) {
		return;
	}
	$r    = ( new CVC_Api_Client( null, 8 ) )->get( '/api/me/mentor-bookings', array(), $token );
	$rows = $r['ok'] ? (array) ( $r['data']['data'] ?? array() ) : array();
	if ( ! $rows ) {
		return;
	}
	?>
	<hr class="ax-sep">
	<section id="lich-chuyen-gia" aria-labelledby="mb-my-h">
		<h2 id="mb-my-h" class="ax-h2"><i class="fa-solid fa-user-tie" aria-hidden="true"></i>Lịch hẹn chuyên gia</h2>
		<div class="mbx-list">
			<?php foreach ( $rows as $b ) : ?>
				<article class="mbx">
					<div class="mbx-top"><b><?php echo esc_html( (string) $b['title'] ); ?></b><span class="mbx-st is-<?php echo esc_attr( (string) $b['status'] ); ?>"><?php echo esc_html( (string) $b['status_label'] ); ?></span></div>
					<p class="mbx-meta"><?php echo esc_html( cvc_mb_money( $b['price'] ) ); ?><?php echo ! empty( $b['mentors'] ) ? ' · ' . esc_html( implode( ', ', array_map( static fn ( $m ) => (string) $m['name'], (array) $b['mentors'] ) ) ) : ''; ?><?php echo ! empty( $b['due_at'] ) && 'assigned' === $b['status'] ? ' · hạn nhận xét ' . esc_html( (string) $b['due_at'] ) : ''; ?></p>
					<?php if ( ! empty( $b['scheduled_at'] ) ) : ?>
						<p class="mbx-when"><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?php echo esc_html( (string) $b['scheduled_at'] ); ?><?php if ( ! empty( $b['meeting_url'] ) && 'scheduled' === $b['status'] ) : ?> · <a href="<?php echo esc_url( (string) $b['meeting_url'] ); ?>" target="_blank" rel="noopener">Vào phòng họp</a><?php endif; ?></p>
					<?php elseif ( ! empty( $b['slots'] ) && in_array( $b['status'], array( 'paid', 'assigned' ), true ) ) : ?>
						<p class="mbx-meta">Khung giờ bạn chọn: <?php echo esc_html( implode( ' · ', array_map( static fn ( $s ) => wp_date( 'H:i d/m', strtotime( $s . ' +07:00' ) ), (array) $b['slots'] ) ) ); ?> – đang chờ chốt.</p>
					<?php endif; ?>
					<?php if ( 'done' === $b['status'] ) : ?>
						<?php
						// 26/12/2026: phiếu chấm có cấu trúc (điểm tham khảo, 3 việc cần sửa, mốc thời gian); hội đồng: điểm trung bình 3 giám khảo.
						$cvc_tot = array_values( array_filter( array_map( static fn ( $m ) => isset( $m['review']['total'] ) ? (float) $m['review']['total'] : null, (array) $b['mentors'] ), static fn ( $v ) => null !== $v ) );
						if ( 'panel' === ( $b['kind'] ?? '' ) && count( $cvc_tot ) >= 2 && function_exists( 'cvc_pw_num' ) ) :
							?>
							<p class="mbx-meta"><b>Điểm tham khảo trung bình của hội đồng: <?php echo esc_html( cvc_pw_num( array_sum( $cvc_tot ) / count( $cvc_tot ) ) ); ?>/100</b> (<?php echo esc_html( implode( ' · ', array_map( 'cvc_pw_num', $cvc_tot ) ) ); ?>) – điểm luyện tập, không phải điểm Hội đồng tuyển dụng.</p>
						<?php endif; ?>
						<?php foreach ( (array) $b['mentors'] as $mi => $m ) : ?>
							<?php if ( ! empty( $m['review'] ) && function_exists( 'cvc_pw_review_html' ) ) : ?>
								<details class="mbx-fb"<?php echo 0 === $mi ? ' open' : ''; ?>><summary>Phiếu nhận xét của <?php echo esc_html( (string) $m['name'] ); ?><?php echo 'panel' === ( $b['kind'] ?? '' ) ? ( 'lead' === $m['role'] ? ' (trưởng ban)' : ' (giám khảo)' ) : ''; ?></summary><div class="pw pw-lite"><?php echo cvc_pw_review_html( (array) $m['review'], cvc_pw_rubric() ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape ?></div></details>
							<?php elseif ( ! empty( $m['feedback'] ) ) : ?><details class="mbx-fb"><summary>Nhận xét của <?php echo esc_html( (string) $m['name'] ); ?></summary><div><?php echo nl2br( esc_html( (string) $m['feedback'] ) ); ?></div></details><?php endif; ?>
						<?php endforeach; ?>
						<?php if ( null === $b['rating'] ) : ?>
							<form class="mbx-rate" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'cvc_mb_rate' ); ?><input type="hidden" name="action" value="cvc_mb_rate"><input type="hidden" name="id" value="<?php echo (int) $b['id']; ?>">
								<span>Chấm sao:</span><?php for ( $s = 5; $s >= 1; $s-- ) : ?><button type="submit" name="stars" value="<?php echo (int) $s; ?>" aria-label="<?php echo (int) $s; ?> sao"><?php echo (int) $s; ?>★</button><?php endfor; ?>
							</form>
						<?php else : ?><p class="mbx-meta">Bạn đã chấm <?php echo (int) $b['rating']; ?>★</p><?php endif; ?>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	cvc_mb_css();
}

function cvc_mb_css(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style>
	.mbx-list{display:grid;gap:10px}
	.mbx{padding:14px 16px;border-radius:14px;border:1px solid #e3e9ec;background:#fff}
	.mbx-top{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:flex-start}
	.mbx-st{font-size:12.5px;font-weight:bold;padding:3px 10px;border-radius:99px;background:#eef3f6;color:#334656;white-space:nowrap}
	.mbx-st.is-scheduled,.mbx-st.is-assigned{background:#fff4df;color:#7a5a1e}.mbx-st.is-done{background:#e8f5ef;color:#126f68}
	.mbx-meta,.mbx-when{margin:6px 0 0;font-size:14px;color:#5a6c79}.mbx-when a{color:#126f68;font-weight:bold;text-decoration:underline}
	.mbx-fb{margin-top:8px}.mbx-fb summary{cursor:pointer;font-weight:bold;color:#0b2238}.mbx-fb div{margin-top:6px;font-size:14.5px;line-height:1.6;white-space:normal}
	.mbx-rate{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-top:8px;font-size:14px}
	.mbx-rate button{border:1px solid #e3c98b;background:#fffaf0;border-radius:8px;padding:3px 8px;cursor:pointer;color:#7a5a1e}
	.mbx textarea,.mbx select{width:100%;font:inherit;font-size:14.5px;padding:8px 10px;border-radius:10px;border:1px solid #cdd6df;margin-top:6px}
	.mbx .mt-btn,.mbx button.mbx-go{margin-top:8px;border:0;border-radius:10px;padding:9px 14px;font-weight:bold;background:#0b2238;color:#fff;cursor:pointer}
	</style>
	<?php
}

foreach ( array( 'admin_post_cvc_mb_rate', 'admin_post_nopriv_cvc_mb_rate' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_mb_rate' );
		$token = cvc_auth_token();
		$back  = cvc_account_url( 'my-documents' ) . '#lich-chuyen-gia';
		$res   = $token ? ( new CVC_Api_Client( null, 10 ) )->post( '/api/me/mentor-bookings/' . absint( $_POST['id'] ?? 0 ) . '/rate', array( 'stars' => absint( $_POST['stars'] ?? 0 ) ), $token ) : array( 'ok' => false );
		cvc_redirect_with_notice( $back, $res['ok'] ? 'success' : 'error', $res['ok'] ? 'Cảm ơn bạn đã chấm sao.' : cvc_api_error_message( $res ), null );
	} );
}

/* ---------------------------------------------------------------- cộng tác viên: việc được giao */
function cvc_mb_jobs_box(): void {
	$token = cvc_auth_token();
	if ( null === $token ) {
		return;
	}
	$r    = ( new CVC_Api_Client( null, 8 ) )->get( '/api/me/mentor-jobs', array(), $token );
	$rows = $r['ok'] ? (array) ( $r['data']['data'] ?? array() ) : array();
	// 26/12/2026: việc được giao + phiếu chấm chuyển sang Không gian cộng tác viên (tài khoản).
	if ( function_exists( 'cvc_pw_url' ) ) {
		$cvc_open = count( array_filter( $rows, 'cvc_pw_is_open' ) );
		?>
		<section id="viec-duoc-giao" class="mt-box" aria-labelledby="mb-jobs-h" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;background:linear-gradient(135deg,#0f2f4d,#0b2238);color:#fff;border:0">
			<div><h2 id="mb-jobs-h" class="text-xl font-black" style="color:#fff">Việc được giao & phiếu chấm</h2><p style="margin:4px 0 0;color:#c9d6e2"><?php echo $cvc_open ? (int) $cvc_open . ' việc đang chờ bạn.' : 'Chưa có việc đang chờ.'; ?> Hướng dẫn chấm từng bước, bộ tiêu chí, thu nhập đều ở Không gian cộng tác viên.</p></div>
			<a href="<?php echo esc_url( cvc_pw_url( 'viec' ) ); ?>" style="display:inline-flex;padding:11px 16px;border-radius:12px;background:linear-gradient(135deg,#d8ad55,#b8862b);color:#fff;font-weight:800;text-decoration:none">Mở Không gian cộng tác viên →</a>
		</section>
		<?php
		return;
	}
	?>
	<section id="viec-duoc-giao" class="mt-box" aria-labelledby="mb-jobs-h">
		<h2 id="mb-jobs-h" class="text-xl font-black">Việc được giao</h2>
		<?php
		$er = ( new CVC_Api_Client( null, 8 ) )->get( '/api/me/mentor-earnings', array(), $token );
		$earn = $er['ok'] ? (array) ( $er['data']['data'] ?? array() ) : array();
		if ( $earn ) :
			?>
			<p class="mt-hint"><b>Thu nhập</b> (tính theo lượt hoàn thành, chi ngày 15 tháng sau): <?php echo esc_html( implode( ' · ', array_map( static fn ( $e ) => 'tháng ' . substr( (string) $e['month'], 5, 2 ) . '/' . substr( (string) $e['month'], 0, 4 ) . ': ' . (int) $e['items'] . ' lượt, ' . cvc_mb_money( $e['amount'] ) . ( $e['paid'] ? ' (đã chi)' : '' ), $earn ) ) ); ?></p>
		<?php endif; ?>
		<?php if ( ! $rows ) : ?>
			<p class="mt-hint">Chưa có lượt nào. Khi người ôn thi đặt và thanh toán lượt phù hợp với hạng, môn của bạn, hệ thống giao cho người đang ít việc nhất và gửi email cho bạn.</p>
		<?php endif; ?>
		<div class="mbx-list">
			<?php foreach ( $rows as $b ) : ?>
				<article class="mbx">
					<div class="mbx-top"><b>#<?php echo (int) $b['id']; ?> · <?php echo esc_html( (string) $b['title'] ); ?></b><span class="mbx-st is-<?php echo esc_attr( (string) $b['status'] ); ?>"><?php echo esc_html( (string) $b['status_label'] ); ?></span></div>
					<p class="mbx-meta">Người đặt: <?php echo esc_html( (string) $b['booker'] ); ?> · Vai trò: <?php echo 'lead' === $b['my_role'] ? ( 'panel' === $b['kind'] ? 'trưởng ban' : 'người nhận' ) : 'giám khảo'; ?> · Thù lao: <b><?php echo esc_html( cvc_mb_money( $b['payout'] ) ); ?></b><?php echo ! empty( $b['due_at'] ) && 'assigned' === $b['status'] ? ' · hạn ' . esc_html( (string) $b['due_at'] ) : ''; ?></p>
					<p class="mbx-meta"><b>Yêu cầu:</b> <?php echo esc_html( (string) $b['note'] ); ?></p>
					<?php if ( ! empty( $b['video_url'] ) && 'done' !== $b['status'] ) : ?><p class="mbx-meta"><a href="<?php echo esc_url( (string) $b['video_url'] ); ?>" target="_blank" rel="noopener nofollow">Mở video tập giảng</a> – không tải về, không chia sẻ lại.</p><?php endif; ?>
					<?php if ( ! empty( $b['scheduled_at'] ) ) : ?><p class="mbx-when"><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?php echo esc_html( (string) $b['scheduled_at'] ); ?><?php echo ! empty( $b['meeting_url'] ) ? ' · <a href="' . esc_url( (string) $b['meeting_url'] ) . '" target="_blank" rel="noopener">Phòng họp</a>' : ''; ?></p><?php endif; ?>
					<?php if ( 'assigned' === $b['status'] && 'async' !== $b['kind'] && 'lead' === $b['my_role'] ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'cvc_mb_job' ); ?><input type="hidden" name="action" value="cvc_mb_job"><input type="hidden" name="op" value="schedule"><input type="hidden" name="id" value="<?php echo (int) $b['id']; ?>">
							<label>Chốt khung giờ <select name="slot"><?php foreach ( (array) $b['slots'] as $i => $s ) : ?><option value="<?php echo (int) $i; ?>"><?php echo esc_html( wp_date( 'H:i', strtotime( $s . ' +07:00' ) ) . ' ngày ' . wp_date( 'd/m/Y', strtotime( $s . ' +07:00' ) ) ); ?></option><?php endforeach; ?></select></label>
							<button class="mbx-go" type="submit">Chốt lịch và báo người đặt</button>
						</form>
					<?php endif; ?>
					<?php if ( 'assigned' !== $b['my_status'] ) : ?>
						<p class="mbx-meta">Bạn đã gửi nhận xét.</p>
					<?php elseif ( ( 'async' === $b['kind'] && 'assigned' === $b['status'] ) || 'scheduled' === $b['status'] ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'cvc_mb_job' ); ?><input type="hidden" name="action" value="cvc_mb_job"><input type="hidden" name="op" value="done"><input type="hidden" name="id" value="<?php echo (int) $b['id']; ?>">
							<label>Nhận xét gửi người đặt (điểm mạnh, 3 việc cần sửa nhất, gợi ý cụ thể)<textarea name="feedback" rows="6" required minlength="80" maxlength="6000"></textarea></label>
							<button class="mbx-go" type="submit"><?php echo 'async' === $b['kind'] ? 'Gửi nhận xét' : 'Gửi nhận xét sau buổi'; ?></button>
						</form>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	cvc_mb_css();
}

foreach ( array( 'admin_post_cvc_mb_job', 'admin_post_nopriv_cvc_mb_job' ) as $cvc_hook ) { // đăng nhập site là token riêng, không phải tài khoản WP
	add_action( $cvc_hook, static function (): void {
		check_admin_referer( 'cvc_mb_job' );
		$token = cvc_auth_token();
		$back  = home_url( '/dang-ky-giao-vien-gop-y/#viec-duoc-giao' );
		$id    = absint( $_POST['id'] ?? 0 );
		$op    = 'schedule' === ( $_POST['op'] ?? '' ) ? 'schedule' : 'done';
		$body  = 'schedule' === $op ? array( 'slot' => absint( $_POST['slot'] ?? 0 ) ) : array( 'feedback' => sanitize_textarea_field( wp_unslash( (string) ( $_POST['feedback'] ?? '' ) ) ) );
		$res   = $token ? ( new CVC_Api_Client( null, 15 ) )->post( '/api/me/mentor-jobs/' . $id . '/' . $op, $body, $token ) : array( 'ok' => false );
		cvc_redirect_with_notice( $back, $res['ok'] ? 'success' : 'error', $res['ok'] ? (string) ( $res['data']['message'] ?? 'Đã lưu.' ) : cvc_api_error_message( $res ), null );
	} );
}
