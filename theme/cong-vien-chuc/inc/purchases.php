<?php
/**
 * Quyền đã mua (24/12/2026): dùng chung cho trang thanh toán thành công, trang kết quả đơn
 * và mục "Gói & tài liệu đã mua" trong tài khoản. Nguồn: GET /api/me/plans.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Vé / gói / lượt AI chấm / đơn đã thanh toán của người đang đăng nhập (null nếu lỗi). */
function cvc_my_plans(): ?array {
	static $cache = false;
	if ( false !== $cache ) {
		return $cache;
	}
	$token = cvc_auth_token();
	if ( ! $token ) {
		return $cache = null;
	}
	$res = ( new CVC_Api_Client( null, 8 ) )->get( '/api/me/plans', array(), $token );

	return $cache = ( $res['ok'] && is_array( $res['data']['data'] ?? null ) ) ? $res['data']['data'] : null;
}

function cvc_purchase_date( ?string $iso ): string {
	return $iso ? wp_date( 'd/m/Y', strtotime( $iso ) ) : '';
}

/**
 * Nút "dùng ngay" theo loại hàng trong đơn.
 *
 * @param string[] $types orderable_type của các dòng trong đơn.
 * @return array<int, array{0:string,1:string,2:string}> [nhãn, url, icon]
 */
function cvc_purchase_actions( array $types, ?array $plans ): array {
	$out = array();
	$add = static function ( string $label, string $url, string $icon ) use ( &$out ) {
		foreach ( $out as $o ) {
			if ( $o[1] === $url ) {
				return;
			}
		}
		$out[] = array( $label, $url, $icon );
	};
	foreach ( array_unique( $types ) as $t ) {
		switch ( $t ) {
			case 'exam_ticket':
				$tk = (array) ( $plans['tickets'][0] ?? array() );
				if ( ! empty( $tk['essay_slug'] ) ) {
					$add( 'Vào phòng thi viết', home_url( '/phong-thi-viet/' . rawurlencode( (string) $tk['essay_slug'] ) . '/' ), 'fa-pen-nib' );
				}
				if ( ! empty( $tk['recruitment_slug'] ) ) {
					$add( 'Ôn theo tin tuyển dụng', cvc_recruitment_url( (string) $tk['recruitment_slug'] ), 'fa-briefcase' );
				}
				break;
			case 'exam_pass':
				$add( 'Đề thi thử tự luận', home_url( '/de-thi-thu-tu-luan/' ), 'fa-pen-nib' );
				$add( 'Đề trắc nghiệm', cvc_exams_url(), 'fa-list-check' );
				break;
			case 'ai_credits':
				$add( 'Viết bài & AI chấm', home_url( '/cham-bai-viet/' ), 'fa-wand-magic-sparkles' );
				$add( 'Đề thi thử tự luận', home_url( '/de-thi-thu-tu-luan/' ), 'fa-pen-nib' );
				break;
			case 'document':
				$add( 'Mở tài liệu đã mua', cvc_account_url( 'my-documents' ), 'fa-file-pdf' );
				break;
			case 'mentor_booking':
				$add( 'Xem lịch hẹn chuyên gia', cvc_account_url( 'my-documents' ) . '#lich-chuyen-gia', 'fa-user-tie' );
				break;
			case 'course':
				$add( 'Vào khóa học', cvc_account_url( 'my-courses' ), 'fa-graduation-cap' );
				break;
			case 'exam_template':
				$add( 'Đề trắc nghiệm', cvc_exams_url(), 'fa-list-check' );
				break;
		}
	}

	return $out;
}

/** Hộp "Quyền đang có": lượt AI chấm, gói N ngày, Vé kỳ thi. */
function cvc_purchase_rights( ?array $plans ): void {
	if ( ! $plans ) {
		return;
	}
	$rows = array();
	if ( ! empty( $plans['pass_expires_at'] ) ) {
		$rows[] = array( 'fa-crown is-pass', 'Gói ôn thi', 'Mở mọi tin tuyển dụng · còn hạn đến <b>' . esc_html( cvc_purchase_date( (string) $plans['pass_expires_at'] ) ) . '</b>' );
	}
	foreach ( (array) ( $plans['tickets'] ?? array() ) as $tk ) {
		$rows[] = array( 'fa-ticket is-ticket', 'Vé kỳ thi', esc_html( (string) $tk['title'] ) . ( ! empty( $tk['expires_at'] ) ? ' · dùng đến <b>' . esc_html( cvc_purchase_date( (string) $tk['expires_at'] ) ) . '</b>' : '' ) );
	}
	$rows[] = array( 'fa-wand-magic-sparkles is-ai', 'Lượt AI chấm bài', '<b>' . (int) ( $plans['ai_balance'] ?? 0 ) . '</b> lượt còn lại' . ( (int) ( $plans['ai_balance'] ?? 0 ) > 0 ? ' · ngoài lượt miễn phí mỗi ngày' : '' ) );
	?>
	<ul class="cvb-rights">
		<?php foreach ( $rows as $r ) : ?>
			<?php list( $ico, $mod ) = explode( ' ', $r[0] . ' ' ); ?>
			<li class="<?php echo esc_attr( $mod ); ?>"><i class="fa-solid <?php echo esc_attr( $ico ); ?>" aria-hidden="true"></i><span><b class="cvb-k"><?php echo esc_html( $r[1] ); ?></b><span><?php echo wp_kses( $r[2], array( 'b' => array() ) ); ?></span></span></li>
		<?php endforeach; ?>
	</ul>
	<?php
}

/**
 * Khối "Thanh toán thành công" đầy đủ: đã mua gì, quyền đang có, nút dùng ngay.
 *
 * @param array  $order Dữ liệu GET /api/orders/{code}.
 * @param string $back  Trang người dùng đang xem trước khi mua ('' nếu không có).
 */
function cvc_purchase_success( array $order, string $back = '' ): void {
	$plans   = cvc_my_plans();
	$items   = array_values( array_filter( (array) ( $order['items'] ?? array() ), static fn ( $i ) => 'ticket_credit' !== ( $i['type'] ?? '' ) ) );
	$credits = array_values( array_filter( (array) ( $order['items'] ?? array() ), static fn ( $i ) => 'ticket_credit' === ( $i['type'] ?? '' ) ) );
	$actions = cvc_purchase_actions( array_map( static fn ( $i ) => (string) ( $i['type'] ?? '' ), $items ), $plans );
	$money   = static fn ( $n ) => number_format( (float) $n, 0, ',', '.' ) . ' ₫';
	?>
	<section class="cvb-ok" aria-labelledby="cvb-ok-h">
		<div class="cvb-head">
			<span class="cvb-ico" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
			<div>
				<h1 id="cvb-ok-h">Thanh toán thành công</h1>
				<p>Đơn <b><?php echo esc_html( (string) ( $order['order_code'] ?? '' ) ); ?></b><?php echo ! empty( $order['paid_at'] ) ? ' · ' . esc_html( wp_date( 'H:i d/m/Y', strtotime( (string) $order['paid_at'] ) ) ) : ''; ?> · <?php echo esc_html( $money( $order['total_amount'] ?? 0 ) ); ?>. Quyền đã được kích hoạt vào tài khoản của bạn.</p>
			</div>
		</div>

		<div class="cvb-cols">
			<div>
				<h2>Bạn đã mua</h2>
				<ul class="cvb-items">
					<?php foreach ( $items as $it ) : ?>
						<li><span><?php echo esc_html( (string) $it['title'] ); ?></span><b><?php echo esc_html( $money( $it['price'] ) ); ?></b></li>
					<?php endforeach; ?>
					<?php foreach ( $credits as $it ) : ?>
						<li class="is-credit"><span><?php echo esc_html( (string) $it['title'] ); ?></span><b><?php echo esc_html( $money( $it['price'] ) ); ?></b></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<div>
				<h2>Quyền đang có</h2>
				<?php if ( $plans ) : ?>
					<?php cvc_purchase_rights( $plans ); ?>
				<?php else : ?>
					<p class="cvb-muted">Xem chi tiết ở mục Gói &amp; tài liệu đã mua trong tài khoản.</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="cvb-acts">
			<?php if ( '' !== $back ) : ?>
				<a class="cvb-btn is-primary" href="<?php echo esc_url( $back ); ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại trang đang học</a>
			<?php endif; ?>
			<?php foreach ( $actions as $i => $a ) : ?>
				<a class="cvb-btn <?php echo ( '' === $back && 0 === $i ) ? 'is-primary' : ''; ?>" href="<?php echo esc_url( $a[1] ); ?>"><i class="fa-solid <?php echo esc_attr( $a[2] ); ?>" aria-hidden="true"></i> <?php echo esc_html( $a[0] ); ?></a>
			<?php endforeach; ?>
			<a class="cvb-btn is-ghost" href="<?php echo esc_url( cvc_account_url( 'my-documents' ) ); ?>">Gói &amp; tài liệu đã mua</a>
		</div>
		<p class="cvb-muted">Cần hóa đơn hoặc gặp sự cố? Liên hệ hỗ trợ kèm mã đơn <b><?php echo esc_html( (string) ( $order['order_code'] ?? '' ) ); ?></b>.</p>
	</section>
	<?php
	cvc_purchase_css();
}

function cvc_purchase_css(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
	<style>
	.cvb-ok{display:grid;gap:18px;padding:22px;border:1px solid #bfe5d9;border-radius:16px;background:#fff}
	.cvb-head{display:flex;gap:14px;align-items:flex-start}
	.cvb-ico{flex:0 0 44px;height:44px;border-radius:50%;background:#0e645d;color:#fff;display:flex;align-items:center;justify-content:center;font-size:20px}
	.cvb-head h1{font-size:22px;font-weight:900;margin:0 0 4px;color:#0e3b37}.cvb-head p{margin:0;font-size:14px;color:#3d4a50}
	.cvb-cols{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px}
	.cvb-cols h2{font-size:13px;font-weight:900;text-transform:uppercase;letter-spacing:.04em;color:#5d6870;margin:0 0 8px}
	.cvb-items{list-style:none;margin:0;padding:0}.cvb-items li{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px dashed #e3e7e9;font-size:14px}
	.cvb-items li b{white-space:nowrap}.cvb-items li.is-credit{color:#0e645d}
	.cvb-rights{list-style:none;margin:0;padding:0;display:grid;gap:8px}
	.cvb-rights li{display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border-radius:12px;background:#f2f8f6;font-size:14px}
	.cvb-rights li>i{color:#0e645d;margin-top:3px;width:16px;text-align:center}
	.cvb-rights li>span{display:grid;gap:1px}.cvb-k{font-size:12px;color:#5d6870;font-weight:800}
	.cvb-acts{display:flex;flex-wrap:wrap;gap:10px}
	.cvb-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:12px;border:1px solid #cfd6da;background:#fff;color:#16323a;font-weight:800;font-size:14px;text-decoration:none}
	.cvb-btn:hover{border-color:#0e645d}.cvb-btn.is-primary{background:#0e645d;border-color:#0e645d;color:#fff}
	.cvb-btn.is-ghost{border-style:dashed}.cvb-btn:focus-visible{outline:2px solid #0e645d;outline-offset:2px}
	.cvb-muted{font-size:12.5px;color:#5d6870;margin:0}
	.cvb-hist{list-style:none;margin:0;padding:0;display:grid;gap:6px}
	.cvb-hist li{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:9px 12px;border:1px solid #e3e7e9;border-radius:10px;font-size:13.5px}
	.cvb-hist small{color:#5d6870}
	@media (max-width:700px){.cvb-cols{grid-template-columns:1fr}.cvb-ok{padding:16px}.cvb-btn{flex:1 1 100%;justify-content:center}}
	</style>
	<?php
}

/** Mục tài khoản: quyền đang có + lịch sử mua gần đây. */
function cvc_purchase_account_box(): void {
	$plans = cvc_my_plans();
	if ( ! $plans ) {
		return;
	}
	$orders = (array) ( $plans['orders'] ?? array() );
	cvc_purchase_css();
	?>
	<section class="space-y-3" aria-labelledby="cvb-acc-h">
		<h2 id="cvb-acc-h" class="ax-h2"><i class="fa-solid fa-gem" aria-hidden="true"></i>Quyền hội viên đang có<small><a href="<?php echo esc_url( home_url( '/goi-on-thi/' ) ); ?>">Bảng giá / mua thêm</a></small></h2>
		<?php cvc_purchase_rights( $plans ); ?>
		<?php
		$types   = array();
		foreach ( $orders as $o ) {
			foreach ( (array) ( $o['items'] ?? array() ) as $it ) {
				$types[] = (string) ( $it['type'] ?? '' );
			}
		}
		$actions = cvc_purchase_actions( $types, $plans );
		if ( $actions ) :
			?>
			<div class="cvb-acts">
				<?php foreach ( $actions as $a ) : ?>
					<a class="cvb-btn" href="<?php echo esc_url( $a[1] ); ?>"><i class="fa-solid <?php echo esc_attr( $a[2] ); ?>" aria-hidden="true"></i> <?php echo esc_html( $a[0] ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php if ( $orders ) : ?>
			<hr class="ax-sep">
			<h2 class="ax-h2"><i class="fa-solid fa-receipt" aria-hidden="true"></i>Đơn đã thanh toán</h2>
			<ul class="cvb-hist">
				<?php foreach ( $orders as $o ) : ?>
					<li>
						<span><?php echo esc_html( implode( ' + ', array_map( static fn ( $i ) => (string) $i['title'], (array) ( $o['items'] ?? array() ) ) ) ); ?><br><small><?php echo esc_html( (string) $o['code'] . ( ! empty( $o['paid_at'] ) ? ' · ' . wp_date( 'H:i d/m/Y', strtotime( (string) $o['paid_at'] ) ) : '' ) ); ?></small></span>
						<b><?php echo esc_html( number_format( (float) $o['total'], 0, ',', '.' ) . ' ₫' ); ?></b>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}
