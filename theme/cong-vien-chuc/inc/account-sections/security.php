<?php
/**
 * Bảo mật & đăng nhập (Phase 11) - đổi mật khẩu (POST /api/profile/
 * change-password, backend thu hồi mọi token sau khi đổi) + thông tin
 * phiên hiện tại (GET /api/auth/session). Backend chỉ giữ 1 phiên đăng
 * nhập cho mỗi tài khoản (đăng nhập nơi khác -> phiên cũ hết hiệu lực),
 * nên không có danh sách thiết bị để quản lý - trang nói đúng như vậy.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$session_result = ( new CVC_Profile_Service() )->session( $token );
$session        = $session_result['ok'] ? ( $session_result['data']['data'] ?? array() ) : array();

$fmt = static function ( ?string $iso ): string {
	if ( empty( $iso ) ) {
		return '—';
	}
	$ts = strtotime( $iso );
	return false === $ts ? '—' : wp_date( 'H:i d/m/Y', $ts );
};
?>

<section class="cvc-account-section">
	<h2>Phiên đăng nhập hiện tại</h2>
	<?php if ( ! $session_result['ok'] ) : ?>
		<?php cvc_render_error_state( cvc_api_error_message( $session_result ) ); ?>
	<?php else : ?>
		<dl class="cvc-security-list">
			<div><dt>Đăng nhập lúc</dt><dd><?php echo esc_html( $fmt( $session['created_at'] ?? null ) ); ?></dd></div>
			<div><dt>Hoạt động gần nhất</dt><dd><?php echo esc_html( $fmt( $session['last_used_at'] ?? null ) ); ?></dd></div>
			<div><dt>Hết hạn</dt><dd><?php echo empty( $session['expires_at'] ) ? 'Không tự hết hạn - đến khi bạn đăng xuất' : esc_html( $fmt( $session['expires_at'] ) ); ?></dd></div>
		</dl>
		<p class="cvc-form__hint">Tài khoản miễn phí có 1 phiên đăng nhập (tài khoản có gói / Vé: 2 thiết bị): đăng nhập thêm thiết bị thì phiên cũ nhất tự kết thúc. Nếu nghi ngờ ai đó dùng tài khoản của bạn, hãy đổi mật khẩu ngay - mọi phiên sẽ bị đăng xuất.</p>
		<p><a class="cvc-btn cvc-btn--secondary" href="<?php echo esc_url( cvc_logout_url() ); ?>">Đăng xuất khỏi thiết bị này</a></p>
	<?php endif; ?>
</section>

<section class="cvc-account-section">
	<h2>Đổi mật khẩu</h2>
	<form class="cvc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'cvc_profile_change_password' ); ?>
		<input type="hidden" name="action" value="cvc_profile_change_password">

		<div class="cvc-form__field">
			<label for="cvc-current-password">Mật khẩu hiện tại</label>
			<input type="password" id="cvc-current-password" name="current_password" required autocomplete="current-password">
		</div>

		<div class="cvc-form__field">
			<label for="cvc-new-password">Mật khẩu mới (tối thiểu 8 ký tự)</label>
			<input type="password" id="cvc-new-password" name="new_password" required minlength="8" autocomplete="new-password">
		</div>

		<div class="cvc-form__field">
			<label for="cvc-new-password-confirm">Nhập lại mật khẩu mới</label>
			<input type="password" id="cvc-new-password-confirm" name="new_password_confirmation" required minlength="8" autocomplete="new-password">
		</div>

		<p class="cvc-form__hint">Sau khi đổi mật khẩu, mọi phiên đăng nhập bị thu hồi và bạn cần đăng nhập lại.</p>
		<button type="submit" class="cvc-btn cvc-btn--primary">Đổi mật khẩu</button>
	</form>
</section>

<?php
// 24/12/2026: Thiết bị của tôi (tài khoản trả phí tối đa 2 thiết bị cùng đăng nhập; miễn phí 1 phiên).
$dev_res = ( new CVC_Api_Client( null, 10 ) )->get( '/api/me/devices', array(), $token );
$devs    = ! empty( $dev_res['ok'] ) ? (array) ( $dev_res['data']['data'] ?? array() ) : array();
?>
<?php if ( ! empty( $devs['items'] ) ) : ?>
<section class="cvc-account-section">
	<h2>Thiết bị của tôi</h2>
	<p class="cvc-form__hint">
		<?php if ( ! empty( $devs['paid'] ) ) : ?>
			Tài khoản có gói / Vé: tối đa <b><?php echo (int) $devs['max_sessions']; ?> thiết bị</b> đăng nhập cùng lúc (ví dụ điện thoại + máy tính). Ôn ở đâu cũng được – đổi wifi, 4G, phường, tỉnh không tính là thiết bị mới. Thêm thiết bị mới: <?php echo (int) $devs['new_30d']; ?>/<?php echo (int) $devs['new_limit']; ?> trong 30 ngày.
		<?php else : ?>
			Mỗi tài khoản miễn phí có 1 phiên đăng nhập: đăng nhập ở thiết bị khác thì thiết bị cũ tự đăng xuất.
		<?php endif; ?>
	</p>
	<ul class="cvc-dev-list">
		<?php foreach ( (array) $devs['items'] as $dv ) : ?>
			<li class="cvc-dev<?php echo ! empty( $dv['current'] ) ? ' is-cur' : ''; ?>">
				<div>
					<b><?php echo esc_html( (string) $dv['label'] ); ?></b><?php if ( ! empty( $dv['current'] ) ) : ?> <span class="cvc-dev-tag">Thiết bị này</span><?php endif; ?>
					<small><?php echo esc_html( trim( ( $dv['province'] ? $dv['province'] . ' · ' : '' ) . 'dùng gần nhất ' . $fmt( $dv['last_seen_at'] ?? null ) ) ); ?><?php echo empty( $dv['signed_in'] ) ? ' · đã đăng xuất' : ''; ?></small>
				</div>
				<?php if ( ! empty( $dv['signed_in'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'cvc_device_logout' ); ?>
						<input type="hidden" name="action" value="cvc_device_logout"><input type="hidden" name="device_id" value="<?php echo (int) $dv['id']; ?>">
						<?php if ( ! empty( $dv['current'] ) ) : ?><input type="hidden" name="current" value="1"><?php endif; ?>
						<button type="submit" class="cvc-btn cvc-btn--secondary">Đăng xuất</button>
					</form>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="cvc-form__hint">Thấy thiết bị lạ? Bấm "Đăng xuất" ở thiết bị đó rồi đổi mật khẩu. Gói / Vé dùng cho 1 người – không chia sẻ tài khoản.</p>
	<style>.cvc-dev-list{list-style:none;margin:8px 0;padding:0;display:grid;gap:8px}.cvc-dev{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 12px;border:1px solid #e3e7ec;border-radius:10px;background:#fff}.cvc-dev.is-cur{border-color:#9fc9ae;background:#f3faf5}.cvc-dev b{font-size:14px}.cvc-dev small{display:block;color:#667085;font-size:12.5px;margin-top:2px}.cvc-dev-tag{padding:1px 7px;border-radius:10px;background:#23845a;color:#fff;font-size:11px;font-weight:700}.cvc-dev form{margin:0;flex:0 0 auto}</style>
</section>
<?php endif; ?>
