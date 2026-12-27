<?php
/**
 * CHỈ ĐỌC (27/12/2026): vì sao bản xem trước bài nháp (?p=ID&preview=true) hiện sai giao diện.
 * In: các hàm gắn vào template_include / template_redirect (tệp tương đối + dòng), dòng mã của plugin pctech-ai-seo có
 * template_include / is_preview / post_status / is_singular, trạng thái bài nháp mới nhất có dấu cvc_bai_moi.
 */
global $wp_filter, $wpdb;
$root = wp_normalize_path( ABSPATH );
$rel  = static fn ( $f ) => str_replace( array( $root, wp_normalize_path( WP_CONTENT_DIR ) ), array( '', 'wp-content' ), wp_normalize_path( (string) $f ) );
foreach ( array( 'template_include', 'template_redirect', 'single_template', 'the_content' ) as $h ) {
	echo "== $h ==\n";
	if ( empty( $wp_filter[ $h ] ) ) { echo "  (không có)\n"; continue; }
	foreach ( $wp_filter[ $h ]->callbacks as $prio => $cbs ) {
		foreach ( $cbs as $cb ) {
			$f = $cb['function']; $where = '';
			try {
				if ( is_string( $f ) && function_exists( $f ) ) { $r = new ReflectionFunction( $f ); $name = $f; }
				elseif ( is_array( $f ) ) { $r = new ReflectionMethod( $f[0], $f[1] ); $name = ( is_object( $f[0] ) ? get_class( $f[0] ) : $f[0] ) . '::' . $f[1]; }
				elseif ( $f instanceof Closure ) { $r = new ReflectionFunction( $f ); $name = 'closure'; }
				else { $r = null; $name = '?'; }
				if ( $r ) $where = $rel( $r->getFileName() ) . ':' . $r->getStartLine();
			} catch ( Throwable $e ) { $name = '?'; }
			if ( 'the_content' === $h && false === strpos( $where, 'pctech' ) ) continue;
			echo "  [$prio] $name  $where\n";
		}
	}
}
$pd = WP_PLUGIN_DIR . '/pctech-ai-seo';
echo "== pctech-ai-seo: dòng liên quan ==\n";
if ( is_dir( $pd ) ) {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $pd, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $file ) {
		if ( 'php' !== $file->getExtension() ) continue;
		foreach ( file( $file->getPathname() ) as $n => $line ) {
			if ( preg_match( '/template_include|is_preview|single_template|blog-single|locate_template|pcseo\/|is_singular\(/', $line ) ) {
				echo '  ' . $rel( $file->getPathname() ) . ':' . ( $n + 1 ) . '  ' . trim( mb_substr( $line, 0, 200 ) ) . "\n";
			}
		}
	}
}
$cf = $pd . '/includes/class-pcseo-blog.php';
if ( is_file( $cf ) ) { $L = file( $cf ); echo "== class-pcseo-blog.php 88–160 ==\n"; for ( $i = 87; $i < 160 && $i < count( $L ); $i++ ) echo '  ' . ( $i + 1 ) . ': ' . rtrim( mb_substr( $L[ $i ], 0, 180 ) ) . "\n"; }
$p = $wpdb->get_row( "SELECT p.ID, p.post_status, p.post_name, p.post_type FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'cvc_bai_moi' ORDER BY p.ID DESC LIMIT 1" );
echo '== Bài mới nhất có dấu cvc_bai_moi: ' . ( $p ? "#$p->ID $p->post_type [$p->post_status] slug='$p->post_name'" : 'không có' ) . "\n";
if ( $p && function_exists( 'cvc_draft_preview_url' ) && in_array( $p->post_status, array( 'draft', 'pending', 'future' ), true ) ) {
	echo 'Xem trước (còn hạn 3 ngày): ' . cvc_draft_preview_url( (int) $p->ID ) . "\n";
}
