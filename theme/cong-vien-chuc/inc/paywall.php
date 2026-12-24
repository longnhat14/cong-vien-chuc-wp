<?php
/**
 * Thu phí theo tính năng - phía người dùng (03/11/2026).
 * - /goi-on-thi/?nguon={feature}&tpl={mẫu đề}&back={url}: trang mở khóa chung (gói bộ đề theo tin + gói tháng),
 *   dùng cho mọi hộp "Mở khóa" (học bộ đề PDF, ôn thêm Sổ câu sai, AI Coach...). Không đặt nonce trong trang có cache.
 * - Bật/tắt từng tính năng: Quản trị → Cấu hình → Thu phí (inc/admin/paywall.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CVC_PAYWALL_FEATURES = array( 'exam_practice', 'pdf_learn', 'pdf_download', 'exam_review', 'ai_coach', 'bank_practice', 'essay_grading', 'essay_exam', 'exam_syllabus' );

function cvc_paywall_url( string $feature, string $back = '', int $tpl = 0, int $rid = 0, string $vt = '' ): string {
	return add_query_arg(
		array_filter(
			array(
				'nguon' => $feature,
				'tpl'   => $tpl ?: null,
				'rid'   => $rid ?: null,
				'vt'    => '' !== $vt ? $vt : null, // 24/12/2026: mã vị trí (Vé kỳ thi)
				'back'  => '' !== $back ? rawurlencode( $back ) : null,
			)
		),
		home_url( '/goi-on-thi/' )
	);
}

/** Xóa cache API công khai (trang bộ đề...) sau khi đổi cấu hình thu phí. */
function cvc_paywall_flush(): void {
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cvc\\_ci\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cvc\\_ci\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	do_action( 'litespeed_purge_all' );
}

add_action(
	'template_redirect',
	static function (): void {
		$path = untrailingslashit( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore
		if ( '/goi-on-thi' !== $path ) {
			return;
		}
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'cvc: gói ôn thi theo người dùng' );
		status_header( 200 );
		global $wp_query;
		$wp_query->is_404 = false;
		// phpcs:disable WordPress.Security.NonceVerification
		$feature = sanitize_key( wp_unslash( (string) ( $_GET['nguon'] ?? '' ) ) );
		$feature = in_array( $feature, CVC_PAYWALL_FEATURES, true ) ? $feature : 'exam_practice';
		$tpl     = absint( $_GET['tpl'] ?? 0 );
		$rid     = absint( $_GET['rid'] ?? 0 );
		$vt      = preg_replace( '/[^A-Za-z0-9._-]/', '', substr( (string) wp_unslash( $_GET['vt'] ?? '' ), 0, 40 ) );
		$back    = wp_validate_redirect( esc_url_raw( rawurldecode( wp_unslash( (string) ( $_GET['back'] ?? '' ) ) ) ), home_url( '/' ) );
		// phpcs:enable
		$token = cvc_auth_token();
		$res   = ( new CVC_Api_Client( null, 10 ) )->get( '/api/paywall/offer', array_filter( array( 'feature' => $feature, 'tpl' => $tpl ?: null, 'rid' => $rid ?: null ) ), $token );
		$o     = $res['ok'] ? (array) ( $res['data']['data'] ?? array() ) : array();
		$self  = cvc_paywall_url( $feature, $back, $tpl, $rid, $vt );
		// 24/12/2026: Vé kỳ thi của tin / vị trí + các gói N ngày (giá đã trừ tiền Vé nếu nâng cấp) + lượt AI chấm còn lại.
		$api   = new CVC_Api_Client( null, 10 );
		$tkr   = $rid ? $api->get( '/api/exam-tickets/offer', array_filter( array( 'recruitment_id' => $rid, 'target_code' => '' !== $vt ? $vt : null ) ), $token ) : array( 'ok' => false );
		$tkt   = ! empty( $tkr['ok'] ) ? (array) ( $tkr['data']['data'] ?? array() ) : array();
		$plr   = $api->get( '/api/exam-tickets/plans', array(), $token );
		$pl    = ! empty( $plr['ok'] ) ? (array) ( $plr['data']['data'] ?? array() ) : array();
		$ai_bal = isset( $pl['ai_balance'] ) ? (int) $pl['ai_balance'] : null;
		$money = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' ) . ' ₫';
		$pack  = is_array( $o['pack'] ?? null ) ? $o['pack'] : null;
		$days  = (int) ( $o['pass_days'] ?? 30 );
		cvc_seo_set_title( 'Gói ôn thi Công Viên Chức' );
		cvc_seo_set_noindex();
		wp_enqueue_style( 'cvc-paywall', get_template_directory_uri() . '/assets/css/paywall.css', array(), (string) filemtime( get_template_directory() . '/assets/css/paywall.css' ) );
		get_header();
		?>
		<main id="main" class="dz-main">
		<div class="dz-wrap pw" style="max-width:860px">
			<?php cvc_render_notice(); ?>
			<p class="pw-kicker"><i class="fa-solid fa-lock-open" aria-hidden="true"></i> Gói ôn thi</p>
			<h1 class="pw-h1"><?php echo esc_html( ! empty( $o['label'] ) ? 'Mở khóa: ' . $o['label'] : 'Gói ôn thi' ); ?></h1>
			<?php if ( ! empty( $o['desc'] ) ) : ?><p class="pw-lead"><?php echo esc_html( (string) $o['desc'] ); ?></p><?php endif; ?>
			<?php if ( function_exists( 'cvc_trust_strip' ) ) { cvc_trust_strip( 'card', 'Gói ôn thi mở khóa toàn bộ:' ); } // 04/11/2026 ?>

			<?php if ( ! $res['ok'] ) : ?>
				<p class="pw-note is-warn">Không tải được thông tin gói, vui lòng thử lại sau.</p>
			<?php elseif ( ! empty( $o['unlocked'] ) && empty( $o['payment_ready'] ) ) : ?>
				<div class="pw-ok">
					<b><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo esc_html( empty( $o['active'] ) ? 'Tính năng này đang miễn phí' : 'Bạn đã mở khóa tính năng này' ); ?></b>
					<?php if ( ! empty( $o['pass_expires_at'] ) ) : ?><p>Gói tháng còn hạn đến <?php echo esc_html( wp_date( 'd/m/Y', strtotime( (string) $o['pass_expires_at'] ) ) ); ?>.</p><?php endif; ?>
					<a class="pw-btn is-primary" href="<?php echo esc_url( $back ); ?>">Quay lại học tiếp</a>
				</div>
			<?php else : ?>
				<?php if ( ! empty( $o['unlocked'] ) ) : // 24/12/2026: đã mở / đang miễn phí nhưng vẫn cho mua gói, Vé, lượt AI chấm ?>
					<p class="pw-note"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo esc_html( empty( $o['active'] ) ? 'Tính năng này hiện đang miễn phí.' : 'Bạn đã mở khóa tính năng này.' ); ?><?php echo ! empty( $o['pass_expires_at'] ) ? esc_html( ' Gói còn hạn đến ' . wp_date( 'd/m/Y', strtotime( (string) $o['pass_expires_at'] ) ) . '.' ) : ''; ?> Bạn vẫn có thể mua thêm gói, Vé kỳ thi hoặc lượt AI chấm bên dưới.</p>
				<?php endif; ?>
				<?php
				// 24/12/2026: Vé kỳ thi (theo vị trí của tin) + gói 30 ngày / quý / năm (trừ tiền Vé khi nâng cấp) + mua thêm lượt AI chấm.
				$tk = is_array( $tkt['ticket'] ?? null ) ? $tkt['ticket'] : null;
				$plans = (array) ( $pl['plans'] ?? array() );
				if ( ! $plans ) { // API gói lỗi -> vẫn bán gói 30 ngày theo giá cũ
					$pp    = (int) ( $o['prices']['pass'] ?? 0 );
					$plans = $pp > 0 ? array( array( 'days' => 30, 'label' => 'Gói 30 ngày', 'price' => $pp, 'credit' => 0, 'total' => $pp, 'ai_credits' => 30 ) ) : array();
				}
				?>
				<?php if ( null !== $ai_bal ) : ?><p class="pw-note">Bạn đang có <b><?php echo (int) $ai_bal; ?></b> lượt AI chấm bài.</p><?php endif; ?>
				<?php if ( $tk && empty( $tk['ended'] ) && empty( $tk['owned'] ) && empty( $tk['has_pass'] ) ) : ?>
					<section class="pw-card pw-ticket is-best">
						<p class="pw-tag">Chỉ cho kỳ thi của bạn</p>
						<h2>Vé kỳ thi</h2>
						<p class="pw-desc"><?php echo esc_html( (string) $tk['title'] ); ?></p>
						<p class="pw-price"><?php if ( (int) $tk['discount'] > 0 ) : ?><s><?php echo esc_html( $money( $tk['base'] ) ); ?></s> <?php endif; ?><?php echo esc_html( $money( $tk['price'] ) ); ?> <small>dùng đến hết ngày thi</small></p>
						<?php if ( (int) $tk['discount'] > 0 ) : ?><p class="pw-save">Vé thứ 2 – giảm 30%</p><?php endif; ?>
						<ul class="pw-list">
							<li>Đề trắc nghiệm riêng + đề bám sát danh mục ôn tập của tin này</li>
							<li>Phòng thi viết: đủ đề số 1–10 của vị trí, AI chấm từng câu</li>
							<li><?php echo (int) $tk['ai_credits']; ?> lượt AI chấm bài lẻ + tải PDF đề và hướng dẫn chấm</li>
						</ul>
						<p class="pw-steps"><?php foreach ( (array) $tk['tiers'] as $t ) : ?><span class="<?php echo $t['key'] === $tk['tier'] ? 'is-cur' : ''; ?>"><?php echo esc_html( $money( $t['price'] ) . ' · ' . $t['label'] ); ?></span><?php endforeach; ?></p>
						<p class="pw-desc"><?php echo ! empty( $tk['exam_date'] ) ? esc_html( 'Ngày thi: ' . wp_date( 'd/m/Y', strtotime( (string) $tk['exam_date'] ) ) . ( null !== $tk['days_left'] ? ' · còn ' . (int) $tk['days_left'] . ' ngày. Giá tăng dần khi gần ngày thi – mua sớm rẻ hơn.' : '' ) ) : 'Chưa có lịch thi chính thức: đang áp giá mua sớm.'; ?></p>
						<?php cvc_paywall_buy_form( 'exam_ticket', (int) $tk['ticket_id'], $feature, $back, $token, $self, 'Mua Vé ' . $money( $tk['price'] ), true ); ?>
					</section>
				<?php elseif ( $tk && ! empty( $tk['owned'] ) ) : ?>
					<div class="pw-ok"><b><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Bạn đã có Vé kỳ thi này.</b><p>Muốn ôn thêm tin khác: mua Vé thứ 2 (giảm 30%) hoặc nâng cấp gói bên dưới – được trừ tiền Vé đã mua.</p></div>
				<?php endif; ?>
				<div class="pw-grid">
					<?php if ( $pack ) : ?>
						<section class="pw-card">
							<h2><?php echo esc_html( 'Bộ đề theo tin' ); ?></h2>
							<p class="pw-price"><?php echo esc_html( $money( $o['prices']['pack'] ?? 0 ) ); ?> <small>dùng mãi</small></p>
							<p class="pw-desc"><?php echo esc_html( (string) $pack['title'] ); ?></p>
							<ul class="pw-list"><li><?php echo (int) $pack['exams']; ?> đề × <?php echo (int) $pack['questions']; ?> câu, có đáp án, giải thích, căn cứ</li><li>Học trên trang, luyện và thi thử online</li><li>Tin khác dùng cùng bộ đề tự mở</li></ul>
							<?php cvc_paywall_buy_form( 'exam_template', (int) $pack['template_id'], $feature, $back, $token, $self, 'Mua bộ đề', false ); ?>
						</section>
					<?php endif; ?>
					<?php foreach ( $plans as $p ) : ?>
						<?php $best = 90 === (int) $p['days']; ?>
						<section class="pw-card<?php echo $best ? ' is-best' : ''; ?>">
							<?php if ( $best ) : ?><p class="pw-tag">Tiết kiệm nhất</p><?php endif; ?>
							<h2><?php echo esc_html( (string) $p['label'] ); ?></h2>
							<p class="pw-price"><?php if ( (int) $p['credit'] > 0 ) : ?><s><?php echo esc_html( $money( $p['price'] ) ); ?></s> <?php endif; ?><?php echo esc_html( $money( $p['total'] ) ); ?></p>
							<?php if ( (int) $p['credit'] > 0 ) : ?><p class="pw-save">Đã trừ <?php echo esc_html( $money( $p['credit'] ) ); ?> tiền Vé kỳ thi đã mua</p><?php endif; ?>
							<ul class="pw-list"><li>Mở <b>mọi</b> tin tuyển dụng: đề riêng, đề bám danh mục, phòng thi viết</li><li><?php echo (int) $p['ai_credits']; ?> lượt AI chấm bài + tải PDF</li><li>Ôn thêm Sổ câu sai, AI Coach tới 40 câu/ngày</li><li>Hợp người thi nhiều kỳ, nhiều tỉnh</li></ul>
							<?php cvc_paywall_buy_form( 'exam_pass', (int) $p['days'], $feature, $back, $token, $self, 'Mua ' . mb_strtolower( (string) $p['label'] ), $best ); ?>
						</section>
					<?php endforeach; ?>
				</div>
				<?php if ( ! empty( $pl['topup'] ) ) : ?>
					<section class="pw-card pw-topup">
						<h2>Thêm <?php echo (int) $pl['topup']['size']; ?> lượt AI chấm</h2>
						<p class="pw-price"><?php echo esc_html( $money( $pl['topup']['price'] ) ); ?> <small>dùng trong <?php echo (int) $pl['topup']['days']; ?> ngày</small></p>
						<p class="pw-desc">Chấm bài tự luận theo hướng dẫn chấm: điểm từng tiêu chí, ý còn thiếu, gợi ý viết lại.</p>
						<?php cvc_paywall_buy_form( 'ai_credits', (int) $pl['topup']['size'], $feature, $back, $token, $self, 'Mua thêm lượt chấm', false ); ?>
					</section>
				<?php endif; ?>
				<p class="pw-note">Thanh toán chuyển khoản VietQR hoặc VNPay; quyền được kích hoạt ngay khi thanh toán thành công. Vẫn dùng miễn phí được: Ôn nhanh 10 câu, Bài ôn hôm nay, đề 1 của mỗi bộ đề.</p>
			<?php endif; ?>
			<p><a class="pw-back" href="<?php echo esc_url( $back ); ?>">← Quay lại</a></p>
		</div>
		</main>
		<?php
		get_footer();
		exit;
	},
	1
);

function cvc_paywall_buy_form( string $type, int $id, string $feature, string $back, ?string $token, string $self, string $label, bool $primary ): void {
	if ( null === $token ) {
		echo '<a class="pw-btn' . ( $primary ? ' is-primary' : '' ) . '" rel="nofollow" href="' . esc_url( cvc_login_url( $self ) ) . '">Đăng nhập để mua</a>';
		return;
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cvc_exam_buy' ); ?>
		<input type="hidden" name="action" value="cvc_exam_buy">
		<input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
		<input type="hidden" name="source" value="<?php echo esc_attr( $feature ); ?>">
		<input type="hidden" name="back" value="<?php echo esc_attr( $back ); ?>">
		<button type="submit" class="pw-btn<?php echo $primary ? ' is-primary' : ''; ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}
