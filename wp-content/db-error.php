<?php
/**
 * Drop-in wp-content/db-error.php (Công Viên Chức, 11/12/2026): mất kết nối CSDL là lỗi TẠM THỜI
 * -> 503 + Retry-After (bot tìm kiếm quay lại sau, không coi là lỗi trang), không lưu cache.
 */
if ( ! headers_sent() ) {
	http_response_code( 503 );
	header( 'Retry-After: 30' );
	header( 'Cache-Control: no-store, no-cache, must-revalidate' );
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
	header( 'Content-Type: text/html; charset=utf-8' );
}
?><!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Hệ thống đang bận - Công Viên Chức</title>
<style>body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f6f4ee;color:#1b2a4a;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:16px;box-sizing:border-box}main{max-width:460px;text-align:center}h1{font-size:22px;margin:0 0 8px}p{margin:0 0 16px;line-height:1.6;color:#44506a}a{display:inline-block;background:#1b2a4a;color:#fff;text-decoration:none;padding:10px 18px;border-radius:8px}</style>
<script>setTimeout(function(){location.reload()},20000)</script>
</head><body><main><h1>Hệ thống đang bận trong giây lát</h1><p>Công Viên Chức đang có nhiều lượt truy cập cùng lúc. Trang sẽ tự tải lại sau ít giây.</p><a href="">Tải lại ngay</a></main></body></html>
