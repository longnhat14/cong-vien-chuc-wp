<?php
/**
 * Khung tài khoản dùng chung (24/12/2026): băng hội viên + thanh danh mục nhóm + tiêu đề mục.
 * Dùng cho /tai-khoan/tong-quan/ (overview-page.php) và mọi mục trong template-account.php,
 * để các trang tài khoản cùng một giao diện. CSS: assets/css/account-dashboard.css + account-premium.css.
 * Gọi cvc_account_shell_begin() TRƯỚC get_header() để nạp CSS.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'cvc_account_shell_assets', 56 );

function cvc_account_shell_begin(): void {
	$GLOBALS['cvc_account_shell'] = true;
}

function cvc_account_shell_assets(): void {
	if ( empty( $GLOBALS['cvc_account_shell'] ) ) {
		return;
	}
	$base = get_theme_file_path( '/assets/css/account-dashboard.css' );
	$prem = get_theme_file_path( '/assets/css/account-premium.css' );
	if ( ! wp_style_is( 'cvc-ad', 'enqueued' ) ) {
		wp_enqueue_style( 'cvc-ad', get_theme_file_uri( '/assets/css/account-dashboard.css' ), array(), (string) filemtime( $base ) );
	}
	wp_enqueue_style( 'cvc-ax', get_theme_file_uri( '/assets/css/account-premium.css' ), array( 'cvc-ad' ), (string) filemtime( $prem ) );
}

/** Danh mục tài khoản theo nhóm: [nhóm => [[khóa, nhãn, icon FA, url, badge]]]. */
function cvc_account_nav(): array {
	$unread = function_exists( 'cvc_chrome_unread' ) ? cvc_chrome_unread() : 0;
	$u      = static fn ( string $k ): string => cvc_account_url( $k );

	$nav = array(
		'Học tập'          => array(
			array( 'overview', 'Tổng quan', 'fa-gauge-high', $u( 'overview' ), 0 ),
			array( 'conquest', 'Hồ sơ chinh phục kỳ thi', 'fa-flag-checkered', $u( 'conquest' ), 0 ),
			array( 'exam-history', 'Lịch sử luyện thi', 'fa-clock-rotate-left', $u( 'exam-history' ), 0 ),
			array( 'saved-questions', 'Câu hỏi đã lưu', 'fa-circle-question', cvc_saved_questions_url(), 0 ),
			array( 'learning-path', 'Kế hoạch & nhắc lịch', 'fa-route', $u( 'learning-path' ), 0 ),
			array( 'recommendations', 'Gợi ý ôn tập', 'fa-wand-magic-sparkles', $u( 'recommendations' ), 0 ),
			array( 'my-courses', 'Khóa học của tôi', 'fa-graduation-cap', $u( 'my-courses' ), 0 ),
		),
		'Tài sản & cơ hội' => array(
			array( 'my-documents', 'Gói & tài liệu đã mua', 'fa-gem', $u( 'my-documents' ), 0 ),
			array( 'bookmarks', 'Tin & nội dung đã lưu', 'fa-bookmark', $u( 'bookmarks' ), 0 ),
			array( 'recruitment-matches', 'Việc làm phù hợp', 'fa-briefcase', $u( 'recruitment-matches' ), 0 ),
			array( 'certificates', 'Chứng chỉ của tôi', 'fa-award', $u( 'certificates' ), 0 ),
		),
		'Tài khoản'        => array(
			array( 'profile', 'Hồ sơ cá nhân', 'fa-id-card', $u( 'profile' ), 0 ),
			array( 'security', 'Bảo mật & thiết bị', 'fa-shield-halved', $u( 'security' ), 0 ),
			array( 'notifications', 'Thông báo', 'fa-bell', $u( 'notifications' ), $unread ),
			array( 'referral', 'Mời bạn bè', 'fa-user-plus', $u( 'referral' ), 0 ),
		),
	);
	// 26/12/2026: giáo viên góp ý / thủ khoa có mục riêng.
	// 30/12/2026: chuyên gia xác minh đáp án (và người vừa chọn vai trò đó khi đăng ký) cũng có mục riêng.
	$hz = array();
	if ( function_exists( 'cvc_pw_is_partner' ) && cvc_pw_is_partner() ) {
		$hz[] = array( 'partner', 'Không gian cộng tác viên', 'fa-feather-pointed', $u( 'partner' ), 0 );
	}
	if ( function_exists( 'cvc_partner_info' ) ) {
		$pi = cvc_partner_info();
		if ( $pi['instructor'] || 'chuyen_gia' === $pi['intent'] ) {
			$ok   = 'approved' === ( $pi['instructor']['status'] ?? '' );
			$hz[] = array( 'expert', $ok ? 'Xác minh đáp án (chuyên gia)' : 'Hồ sơ chuyên gia', 'fa-scale-balanced', $ok ? home_url( '/chuyen-gia/xac-minh/' ) : ( $pi['instructor'] ? home_url( '/hop-tac-cung-cong-vien-chuc/' ) : home_url( cvc_partner_form_path( 'chuyen_gia' ) ) ), 0 );
		}
	}
	if ( $hz ) {
		$nav = array( 'Hợp tác' => $hz ) + $nav;
	}

	return $nav;
}

/** Hạng hội viên từ GET /api/me/plans: [nhãn, mô tả, hạng css]. */
function cvc_account_tier( ?array $plans ): array {
	if ( $plans && ! empty( $plans['pass_expires_at'] ) ) {
		return array( 'Hội viên Gói ôn thi', 'Còn hạn đến ' . wp_date( 'd/m/Y', strtotime( (string) $plans['pass_expires_at'] ) ), 'is-gold' );
	}
	$tk = (array) ( $plans['tickets'] ?? array() );
	if ( $tk ) {
		return array( 'Hội viên Vé kỳ thi', count( $tk ) . ' Vé đang dùng' . ( ! empty( $tk[0]['expires_at'] ) ? ' · đến ' . wp_date( 'd/m/Y', strtotime( (string) $tk[0]['expires_at'] ) ) : '' ), 'is-gold' );
	}

	return array( 'Tài khoản miễn phí', 'Nâng cấp để mở đề riêng, phòng thi viết, AI chấm', 'is-silver' );
}

/** Băng hội viên phía trên mọi trang tài khoản. */
function cvc_account_banner(): void {
	$user  = (array) ( cvc_current_user() ?? array() );
	$plans = function_exists( 'cvc_my_plans' ) ? cvc_my_plans() : null;
	$tier  = cvc_account_tier( $plans );
	$name  = (string) ( $user['name'] ?? '' ) ?: (string) ( $user['email'] ?? 'Học viên' );
	$words = preg_split( '/\s+/u', trim( $name ) ) ?: array( 'U' );
	$init  = mb_strtoupper( mb_substr( (string) $words[0], 0, 1 ) . ( count( $words ) > 1 ? mb_substr( (string) end( $words ), 0, 1 ) : '' ) );
	$days  = ( $plans && ! empty( $plans['pass_expires_at'] ) ) ? max( 0, (int) ceil( ( strtotime( (string) $plans['pass_expires_at'] ) - time() ) / DAY_IN_SECONDS ) ) : null;
	?>
	<section class="ax-banner" aria-label="Thông tin hội viên">
		<div class="ax-banner-id">
			<span class="ax-avatar <?php echo esc_attr( $tier[2] ); ?>" aria-hidden="true"><span><?php echo esc_html( $init ); ?></span></span>
			<div class="ax-who">
				<span class="ax-tier <?php echo esc_attr( $tier[2] ); ?>"><i class="fa-solid <?php echo 'is-gold' === $tier[2] ? 'fa-crown' : 'fa-user'; ?>" aria-hidden="true"></i> <?php echo esc_html( $tier[0] ); ?></span>
				<div class="ax-name"><?php echo esc_html( $name ); ?></div>
				<div class="ax-meta">Mã học viên <b>CVC-<?php echo esc_html( sprintf( '%05d', (int) ( $user['id'] ?? 0 ) ) ); ?></b><?php echo ! empty( $user['email'] ) ? ' · ' . esc_html( (string) $user['email'] ) : ''; ?></div>
				<div class="ax-meta is-tier"><?php echo esc_html( $tier[1] ); ?></div>
			</div>
		</div>
		<div class="ax-banner-kpi">
			<div class="ax-kpi"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i><span><b><?php echo $plans ? (int) ( $plans['ai_balance'] ?? 0 ) : '—'; ?></b><small>Lượt AI chấm</small></span></div>
			<div class="ax-kpi"><i class="fa-solid fa-ticket" aria-hidden="true"></i><span><b><?php echo $plans ? count( (array) ( $plans['tickets'] ?? array() ) ) : '—'; ?></b><small>Vé kỳ thi</small></span></div>
			<div class="ax-kpi"><i class="fa-solid fa-crown" aria-hidden="true"></i><span><b><?php echo null !== $days ? (int) $days : '—'; ?></b><small><?php echo null !== $days ? 'Ngày còn lại của gói' : 'Chưa có gói'; ?></small></span></div>
		</div>
		<div class="ax-banner-act">
			<a class="ax-btn is-gold" href="<?php echo esc_url( home_url( '/goi-on-thi/' ) ); ?>"><i class="fa-solid fa-gem" aria-hidden="true"></i> <?php echo 'is-gold' === $tier[2] ? 'Gia hạn / mua thêm' : 'Nâng cấp hội viên'; ?></a>
			<a class="ax-btn is-ghost" href="<?php echo esc_url( cvc_logout_url() ); ?>"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Đăng xuất</a>
		</div>
	</section>
	<?php
}

/**
 * Thanh danh mục bên trái.
 *
 * @param string $active Khóa mục đang mở.
 * @param string $help   HTML hộp gợi ý dưới danh mục (đã escape), có thể rỗng.
 */
function cvc_account_sidebar( string $active, string $help = '' ): void {
	?>
	<aside class="ax-side" aria-label="Danh mục tài khoản">
		<nav>
			<?php foreach ( cvc_account_nav() as $group => $items ) : ?>
				<div class="ax-group">
					<div class="ax-group-h"><?php echo esc_html( $group ); ?></div>
					<?php foreach ( $items as $it ) : $on = $it[0] === $active; ?>
						<a class="ax-link<?php echo $on ? ' is-active' : ''; ?>" href="<?php echo esc_url( $it[3] ); ?>"<?php echo $on ? ' aria-current="page"' : ''; ?>>
							<span class="ax-ico" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( $it[2] ); ?>"></i></span>
							<span class="ax-label"><?php echo esc_html( $it[1] ); ?></span>
							<?php if ( (int) $it[4] > 0 ) : ?><em class="ax-badge"><?php echo (int) $it[4] > 9 ? '9+' : (int) $it[4]; ?></em><?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</nav>
		<?php echo $help; // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape ở nơi gọi ?>
		<div class="ax-side-foot">
			<i class="fa-solid fa-headset" aria-hidden="true"></i>
			<span>Cần hỗ trợ? <a href="mailto:info@congvienchuc.com">info@congvienchuc.com</a></span>
		</div>
	</aside>
	<?php
}

/** Tiêu đề mục (trang con của tài khoản). */
function cvc_account_section_head( string $title, string $icon, string $desc = '', string $action_html = '' ): void {
	?>
	<header class="ax-head">
		<span class="ax-head-ico" aria-hidden="true"><i class="fa-solid <?php echo esc_attr( $icon ); ?>"></i></span>
		<div class="ax-head-t">
			<div class="ax-eyebrow">Tài khoản của tôi</div>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( '' !== $desc ) : ?><p><?php echo esc_html( $desc ); ?></p><?php endif; ?>
		</div>
		<?php if ( '' !== $action_html ) : ?><div class="ax-head-act"><?php echo $action_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
	</header>
	<?php
}
