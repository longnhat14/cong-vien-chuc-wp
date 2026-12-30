<?php
/**
 * /ban-lam-viec/… – Bàn làm việc của cộng tác viên (30/12/2026). Trang ĐỘC LẬP: khung riêng, không dùng đầu trang / chân trang
 * và cột menu của tài khoản học viên. Nội dung: inc/partner/shell.php (+ frame.php cho Khung chấm).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

cvc_require_login();
do_action( 'litespeed_control_set_nocache', 'cvc: bàn làm việc cộng tác viên' );
nocache_headers();

$cvc_ws_c    = cvc_ws_ctx();
$cvc_ws_view = sanitize_key( (string) get_query_var( 'cvc_ws_view' ) ) ?: 'hom-nay';
if ( ! $cvc_ws_c['view_as'] && cvc_ws_learner_mode() ) {
	cvc_ws_set_mode( '' ); // vào Bàn làm việc = rời chế độ học viên
}
if ( 'ho-so-dang-ky' === $cvc_ws_view && $cvc_ws_c['me'] ) {
	wp_safe_redirect( cvc_ws_url( 'ho-so' ) );
	exit;
}
$cvc_ws_titles = array( 'hom-nay' => 'Hôm nay', 'viec' => 'Việc được giao', 'cham' => 'Khung chấm', 'cham-thu' => 'Chấm thử bài mẫu', 'lich' => 'Giờ trống', 'so-tay' => 'Sổ tay', 'thu-nhap' => 'Thu nhập', 'ho-so' => 'Hồ sơ', 'ho-so-dang-ky' => 'Hồ sơ đăng ký', 'xac-minh' => 'Xác minh đáp án' );
cvc_seo_set_title( ( $cvc_ws_titles[ $cvc_ws_view ] ?? 'Bàn làm việc' ) . ' · Bàn làm việc | Công Viên Chức' );
cvc_seo_set_noindex( true );
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php wp_head(); ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="ws-page">
<?php cvc_ws_render(); ?>
<?php remove_action( 'wp_footer', 'cvc_aic_render', 5 ); // trợ lý ôn thi của học viên không thuộc Bàn làm việc ?>
<?php wp_footer(); ?>
</body>
</html>
