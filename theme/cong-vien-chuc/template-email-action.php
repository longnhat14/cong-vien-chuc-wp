<?php
/**
 * /hop-thu/?t=… (11/12/2026): đáp án câu hỏi / lựa chọn bấm trong email. Dữ liệu từ /api/email-action (mã ký số).
 * Ghi nhận bằng JS (cvc_email_act) - trình quét liên kết email không chạy JS nên không ghi nhầm.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_t   = preg_replace( '/[^A-Za-z0-9_.-]/', '', (string) wp_unslash( $_GET['t'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
$cvc_res = '' !== $cvc_t ? ( new CVC_Api_Client( null, 10 ) )->get( '/api/email-action', array( 't' => $cvc_t ) ) : array( 'ok' => false );
$cvc_d   = ! empty( $cvc_res['ok'] ) ? (array) ( $cvc_res['data']['data'] ?? array() ) : array();
nocache_headers();
header( 'X-LiteSpeed-Cache-Control: no-cache' );
cvc_seo_set_title( 'Hộp thư ôn thi' );
cvc_seo_set_noindex();
get_header();
$cvc_logged = function_exists( 'cvc_auth_token' ) && cvc_auth_token();
$cvc_next   = $cvc_logged ? home_url( '/on-hom-nay/' ) : home_url( '/on-hom-nay/' );
?>
<style>
.cvc-ht{max-width:720px;margin:28px auto 48px;padding:0 16px}
.cvc-ht-card{background:#fff;border:1px solid #e3e8ef;border-radius:16px;padding:22px 22px 18px}
.cvc-ht-k{font-size:12px;letter-spacing:.06em;color:#a5803f;font-weight:bold;text-transform:uppercase;margin:0 0 6px}
.cvc-ht h1{font-size:22px;color:#0f2a4a;margin:0 0 12px;line-height:1.35}
.cvc-ht-q{font-size:17px;line-height:1.6;color:#1d2733;margin:0 0 14px;font-weight:bold}
.cvc-ht-opts{list-style:none;margin:0 0 14px;padding:0;display:grid;gap:8px}
.cvc-ht-opts li{padding:11px 14px;border:1px solid #e3e8ef;border-radius:10px;line-height:1.5}
.cvc-ht-opts li b{color:#a5803f;margin-right:6px}
.cvc-ht-opts li.is-right{border-color:#2f8a4c;background:#eef8f1}
.cvc-ht-opts li.is-wrong{border-color:#c4232f;background:#fdeff0}
.cvc-ht-opts li small{display:block;font-weight:bold;margin-top:2px}
.cvc-ht-res{font-size:18px;font-weight:bold;margin:0 0 10px}.cvc-ht-res.ok{color:#2f8a4c}.cvc-ht-res.no{color:#c4232f}
.cvc-ht-ex{background:#f8fafc;border-radius:10px;padding:12px 14px;line-height:1.6;color:#33475b;margin:0 0 12px}
.cvc-ht-src{font-size:14px;color:#5c6b7a;margin:0 0 14px}
.cvc-ht-act{display:flex;flex-wrap:wrap;gap:8px}
.cvc-ht-act a{display:inline-block;padding:11px 18px;border-radius:10px;font-weight:bold;text-decoration:none;background:#f8f2e4;border:1px solid #c9a052;color:#0f2a4a}
.cvc-ht-act a.is-primary{background:#0f2a4a;border-color:#0f2a4a;color:#fff}
</style>
<main id="main" class="cvc-ht">
	<div class="cvc-ht-card">
	<?php if ( ! $cvc_d ) : ?>
		<p class="cvc-ht-k">Hộp thư ôn thi</p>
		<h1>Liên kết không còn hiệu lực</h1>
		<p>Có thể câu hỏi đã được cập nhật. Bạn vẫn có thể ôn tiếp ngay:</p>
		<div class="cvc-ht-act"><a class="is-primary" href="<?php echo esc_url( $cvc_next ); ?>">Ôn 10 câu hôm nay</a></div>
	<?php elseif ( 'question' === ( $cvc_d['type'] ?? '' ) ) : ?>
		<?php $cvc_pick = (string) ( $cvc_d['picked'] ?? '' ); $cvc_ok = $cvc_pick !== '' && $cvc_pick === (string) ( $cvc_d['correct'] ?? '' ); ?>
		<p class="cvc-ht-k">Câu hỏi trong hộp thư</p>
		<p class="cvc-ht-res <?php echo $cvc_ok ? 'ok' : 'no'; ?>"><?php echo $cvc_ok ? '✓ Chính xác!' : '✗ Chưa đúng – đáp án đúng là ' . esc_html( (string) ( $cvc_d['correct'] ?? '' ) ); ?></p>
		<p class="cvc-ht-q"><?php echo esc_html( wp_strip_all_tags( (string) $cvc_d['text'] ) ); ?></p>
		<ul class="cvc-ht-opts">
			<?php foreach ( (array) ( $cvc_d['options'] ?? array() ) as $cvc_o ) : ?>
				<?php $cvc_cls = ! empty( $cvc_o['correct'] ) ? 'is-right' : ( (string) $cvc_o['key'] === $cvc_pick ? 'is-wrong' : '' ); ?>
				<li class="<?php echo esc_attr( $cvc_cls ); ?>"><b><?php echo esc_html( (string) $cvc_o['key'] ); ?>.</b><?php echo esc_html( wp_strip_all_tags( (string) $cvc_o['text'] ) ); ?>
					<?php if ( (string) $cvc_o['key'] === $cvc_pick ) : ?><small><?php echo ! empty( $cvc_o['correct'] ) ? 'Bạn chọn – đúng' : 'Bạn chọn'; ?></small><?php elseif ( ! empty( $cvc_o['correct'] ) ) : ?><small>Đáp án đúng</small><?php endif; ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( '' !== trim( (string) ( $cvc_d['explanation'] ?? '' ) ) ) : ?><div class="cvc-ht-ex"><b>Giải thích:</b> <?php echo esc_html( wp_strip_all_tags( (string) $cvc_d['explanation'] ) ); ?></div><?php endif; ?>
		<p class="cvc-ht-src">
			<?php if ( ! empty( $cvc_d['doc_slug'] ) ) : ?>Căn cứ: <a href="<?php echo esc_url( cvc_legal_document_url( (string) $cvc_d['doc_slug'] ) ); ?>"><?php echo esc_html( trim( ( ! empty( $cvc_d['article'] ) ? 'Điều ' . $cvc_d['article'] . ' ' : '' ) . (string) ( $cvc_d['doc_number'] ?? '' ) ) ); ?></a><?php elseif ( ! empty( $cvc_d['source'] ) ) : ?>Căn cứ: <?php echo esc_html( (string) $cvc_d['source'] ); ?><?php endif; ?>
			<?php if ( ! empty( $cvc_d['stats'] ) ) : ?> · <?php echo esc_html( (int) $cvc_d['stats']['correct_rate'] . '% trong ' . (int) $cvc_d['stats']['people'] . ' người trả lời qua email chọn đúng' ); ?><?php endif; ?>
		</p>
		<?php if ( ! empty( $cvc_d['challenge'] ) ) : ?>
			<p class="cvc-ht-ex"><b>Thử thách 7 ngày:</b> <?php echo esc_html( 'đã trả lời ' . min( 7, (int) $cvc_d['challenge']['answered'] ) . '/7 câu (ngày ' . (int) $cvc_d['challenge']['day'] . '/7). ' . ( (int) $cvc_d['challenge']['answered'] >= 7 ? 'Hoàn thành! Huy hiệu đã được trao.' : 'Câu tiếp theo đến hộp thư của bạn vào ngày mai.' ) ); ?></p>
		<?php endif; ?>
		<div class="cvc-ht-act">
			<a class="is-primary" href="<?php echo esc_url( $cvc_next ); ?>">Làm tiếp 10 câu (khoảng 8 phút)</a>
			<?php if ( ! empty( $cvc_d['join_token'] ) ) : ?><a href="<?php echo esc_url( add_query_arg( 't', rawurlencode( (string) $cvc_d['join_token'] ), home_url( '/hop-thu/' ) ) ); ?>">Tham gia Thử thách 7 ngày · nhận huy hiệu khi hoàn thành</a><?php endif; ?>
			<?php if ( ! $cvc_logged ) : ?><a href="<?php echo esc_url( cvc_login_url( '/on-hom-nay/' ) ); ?>" rel="nofollow">Đăng nhập để lưu kết quả</a><?php endif; ?>
		</div>
	<?php else : ?>
		<?php
		$cvc_v   = (string) ( $cvc_d['value'] ?? '' );
		$cvc_msg = array(
			'con-on'   => array( 'Tuyệt – cùng tiếp tục nhé!', 'Chúng tôi sẽ gửi đúng nhịp ôn của bạn: câu hỏi trong hộp thư, tin tuyển dụng khớp và đếm ngược khi bạn đặt ngày thi.', 'Ôn 10 câu hôm nay', home_url( '/on-hom-nay/' ) ),
			'tam-dung' => array( 'Đã tạm dừng email 30 ngày', 'Trong 30 ngày tới bạn chỉ nhận email bắt buộc (bảo mật tài khoản). Sau đó email tự bật lại; bạn có thể đổi trong Tùy chọn email bất cứ lúc nào.', 'Tùy chọn email', home_url( '/tai-khoan/thong-bao/#email' ) ),
			'thu-thach' => array( 'Bạn đã tham gia Thử thách 7 ngày!', 'Từ lượt gửi tiếp theo, mỗi ngày bạn nhận 1 câu hỏi qua email vào giờ bạn hay học. Trả lời đủ 7 câu (trả lời bù vẫn tính) để nhận huy hiệu và có tên trên Bảng vinh danh.', 'Ôn 10 câu trong lúc chờ', home_url( '/on-hom-nay/' ) ),
			'da-do'    => array( 'Chúc mừng bạn! 🎉', 'Cảm ơn bạn đã báo tin vui. Bạn có thể lưu lại hành trình trên Bảng vinh danh hoặc mời bạn bè đang ôn thi.', 'Bảng vinh danh', home_url( '/vinh-danh/' ) ),
		)[ $cvc_v ] ?? array( 'Đã ghi nhận', '', 'Về trang chủ', home_url( '/' ) );
		?>
		<p class="cvc-ht-k">Hộp thư ôn thi</p>
		<h1><?php echo esc_html( $cvc_msg[0] ); ?></h1>
		<?php if ( '' !== $cvc_msg[1] ) : ?><p><?php echo esc_html( $cvc_msg[1] ); ?></p><?php endif; ?>
		<div class="cvc-ht-act"><a class="is-primary" href="<?php echo esc_url( $cvc_msg[3] ); ?>"><?php echo esc_html( $cvc_msg[2] ); ?></a></div>
	<?php endif; ?>
	</div>
</main>
<?php if ( $cvc_d && empty( $cvc_d['recorded'] ) ) : ?>
<script>
(function () {
	var fd = new FormData(); fd.append('action', 'cvc_email_act'); fd.append('t', <?php echo wp_json_encode( $cvc_t ); ?>);
	fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () {});
})();
</script>
<?php endif; ?>
<?php
get_footer();
