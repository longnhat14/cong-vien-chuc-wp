<?php
/**
 * CÔNG VIÊN CHỨC — TRANG ĐỌC SÁCH TRÊN WEB (29/12/2026, anh Nhật: "Làm bản đọc trên web").
 * URL: /tai-lieu/{slug}/doc/
 *
 * Đọc sách trên điện thoại: chữ tự co theo màn hình, đọc từng chương (mục lục + chương trước / sau), chỉnh cỡ chữ / nền,
 * nhớ chỗ đang đọc. Header / footer giữ nguyên thương hiệu Công Viên Chức (get_header / get_footer).
 *
 * - Nội dung = content_html mà API đã trả cho trang sách (dựng sẵn từ nội dung đã duyệt khi xuất bản): KHÔNG gọi AI.
 * - Quyền đọc do API quyết định (DocAccess::reading): người chưa mua / chưa có Vé chỉ nhận phần đọc thử đã cắt phía máy chủ,
 *   nên trang này không mở thêm gì so với trang sách.
 * - SEO: noindex (tránh trang trùng nội dung với trang sách /tai-lieu/{slug}/ - trang sách vẫn là trang được lập chỉ mục).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$slug = sanitize_text_field( (string) get_query_var( 'cvc_document_slug' ) );
if ( '' === $slug ) {
	status_header( 404 );
	get_header();
	cvc_render_error_state( 'Không tìm thấy sách.' );
	get_footer();
	return;
}

$token  = cvc_auth_token();
$result = ( new CVC_Document_Service() )->find( $slug, $token );
if ( ! $result['ok'] ) {
	status_header( 404 === $result['status'] ? 404 : 500 );
	cvc_seo_set_noindex();
	get_header();
	cvc_render_error_state( 404 === $result['status'] ? 'Không tìm thấy sách này.' : 'Không thể tải sách lúc này, bạn thử lại sau ít phút.' );
	get_footer();
	return;
}

$doc      = (array) ( $result['data']['data'] ?? array() );
$html     = (string) ( $doc['content_html'] ?? '' );
$book_url = cvc_document_url( $slug );
if ( '' === $html ) { // tài liệu không có bản chữ (chỉ tệp tải về / tắt bản đọc) -> về trang sách
	wp_safe_redirect( $book_url, 302 );
	exit;
}

$is_logged_in = cvc_is_logged_in();
$locked       = ! empty( $doc['reading_locked'] );
$title        = (string) ( $doc['title'] ?? 'Sách' );
$is_free      = ! empty( $doc['is_free'] );
$book_sale    = function_exists( 'cvc_book_on_sale' ) && cvc_book_on_sale( $doc );
$price        = (float) ( $doc['effective_price'] ?? 0 );
$price_txt    = $is_free ? 'Miễn phí' : number_format( $book_sale ? cvc_book_final_price( $doc ) : $price, 0, ',', '.' ) . 'đ';
$protect      = ! empty( $doc['copy_protect'] );
$thumb        = (string) ( $doc['thumb'] ?? ( $doc['images']['thumb'] ?? '' ) );
$series       = (string) ( $doc['book']['series']['label'] ?? ( $doc['category_label'] ?? 'Sách' ) );
$pages        = (int) ( $doc['book']['pages'] ?? ( $doc['page_count'] ?? 0 ) );

cvc_seo_set_title( 'Đọc: ' . $title );
cvc_seo_set_description( 'Đọc trên web “' . $title . '” – chữ tự co theo màn hình điện thoại, đọc theo từng chương.' );
cvc_seo_set_noindex();
add_filter( 'cvc_ai_coach_enabled', '__return_false' ); // trang đọc: không che chữ

$cfg = array(
	'slug'    => $slug,
	'pages'   => $pages,
	'locked'  => $locked,
	'logged'  => $is_logged_in,
	'resume'  => (int) ( $doc['reading_progress'] ?? 0 ),
	'ajax'    => admin_url( 'admin-ajax.php' ),
	'nonce'   => $is_logged_in ? wp_create_nonce( 'cvc_doc_read' ) : '',
	'book'    => $book_url,
);

$css = get_theme_file_path( '/assets/css/book-read.css' );
$js  = get_theme_file_path( '/assets/js/book-read.js' );
wp_enqueue_style( 'cvc-library', get_theme_file_uri( '/assets/css/library.css' ), array(), (string) filemtime( get_theme_file_path( '/assets/css/library.css' ) ) );
wp_enqueue_style( 'cvc-book-read', get_theme_file_uri( '/assets/css/book-read.css' ), array( 'cvc-library' ), (string) filemtime( $css ) );
wp_enqueue_script( 'cvc-book-read', get_theme_file_uri( '/assets/js/book-read.js' ), array(), (string) filemtime( $js ), true );
add_filter( 'body_class', static fn ( $c ) => array_merge( (array) $c, array( 'cvc-reading', 'cvc-bkr-page' ) ) );

$buy_url   = $is_logged_in ? $book_url : cvc_login_url( $book_url );
$buy_label = $is_logged_in
	? ( $book_sale || ! empty( $doc['sale'] ) ? 'Mua sách – ' . $price_txt : ( ! empty( $doc['ts'] ) ? 'Mua Vé kỳ thi – đọc trọn' : 'Mua tài liệu – ' . $price_txt ) )
	: 'Đăng nhập để mua – ' . $price_txt;

get_header();
?>
<main id="main" class="bkr<?php echo $protect ? ' cvc-nocopy' : ''; ?>" data-ff="serif" data-bg="white"<?php echo $protect ? ' data-nocopy="1"' : ''; ?>>
	<script type="application/json" class="bkr-cfg"><?php echo wp_json_encode( $cfg, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>

	<div class="bkr-bar" role="toolbar" aria-label="Công cụ đọc sách">
		<a class="bkr-ic bkr-back" href="<?php echo esc_url( $book_url ); ?>" aria-label="Về trang sách"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
		<button type="button" class="bkr-where" data-act="toc" aria-expanded="false" aria-controls="bkr-toc">
			<span class="bkr-where-b"><?php echo esc_html( $title ); ?></span>
			<span class="bkr-where-c">Mục lục</span>
		</button>
		<button type="button" class="bkr-ic" data-act="toc" aria-expanded="false" aria-controls="bkr-toc" aria-label="Mục lục"><i class="fa-solid fa-list-ul" aria-hidden="true"></i></button>
		<button type="button" class="bkr-ic bkr-aa" data-act="type" aria-expanded="false" aria-controls="bkr-type" aria-label="Cỡ chữ, nền, kiểu chữ">Aa</button>
		<div class="bkr-prog" aria-hidden="true"><i></i></div>

		<nav class="bkr-panel bkr-toc" id="bkr-toc" aria-label="Mục lục sách" hidden>
			<p class="bkr-panel-h">Mục lục<?php echo $locked ? ' · <span>phần có khóa có trong bản đầy đủ</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<ol class="bkr-toc-list"></ol>
		</nav>
		<div class="bkr-panel bkr-type" id="bkr-type" hidden>
			<div class="row"><span class="lb">Cỡ chữ</span><div class="ctl"><button type="button" data-act="fs" data-v="-1" aria-label="Chữ nhỏ hơn">A−</button><output class="bkr-fs" aria-live="polite">18</output><button type="button" data-act="fs" data-v="1" aria-label="Chữ to hơn">A+</button></div></div>
			<div class="row"><span class="lb">Giãn dòng</span><div class="ctl" role="group"><button type="button" data-act="lh" data-v="1.5">Hẹp</button><button type="button" data-act="lh" data-v="1.75">Vừa</button><button type="button" data-act="lh" data-v="2">Rộng</button></div></div>
			<div class="row"><span class="lb">Nền</span><div class="ctl" role="group"><button type="button" data-act="bg" data-v="white">Trắng</button><button type="button" data-act="bg" data-v="sepia">Ngà</button><button type="button" data-act="bg" data-v="dark">Tối</button></div></div>
			<div class="row"><span class="lb">Kiểu chữ</span><div class="ctl" role="group"><button type="button" data-act="ff" data-v="serif" class="ff-serif">Có chân</button><button type="button" data-act="ff" data-v="sans" class="ff-sans">Không chân</button></div></div>
			<div class="row"><span class="lb">Cách đọc</span><div class="ctl" role="group"><button type="button" data-act="flow" data-v="ch">Từng chương</button><button type="button" data-act="flow" data-v="all">Cả cuốn</button></div></div>
		</div>
	</div>

	<header class="bkr-head">
		<?php if ( '' !== $thumb ) : ?><img class="bkr-cover" src="<?php echo esc_url( $thumb ); ?>" alt="" width="64" height="90" loading="eager" decoding="async"><?php endif; ?>
		<div>
			<p class="bkr-kicker"><?php echo esc_html( $series ); ?><?php echo $pages > 0 ? ' · ' . (int) $pages . ' trang bản in' : ''; ?></p>
			<h1 class="bkr-title"><?php echo esc_html( $title ); ?></h1>
			<p class="bkr-sub">
				<?php if ( $locked ) : ?>
					Bạn đang đọc thử phần đầu sách. <a href="<?php echo esc_url( $buy_url ); ?>"><?php echo esc_html( $is_logged_in ? 'Mua để đọc trọn' : 'Đăng nhập để mua' ); ?></a>.
				<?php else : ?>
					Bản đọc trên web, chữ tự co theo màn hình. <a href="<?php echo esc_url( $book_url ); ?>">Trang sách và bản PDF</a>.
				<?php endif; ?>
			</p>
		</div>
	</header>

	<div class="bkr-resume" hidden>
		<span>Lần trước bạn đọc đến <b class="bkr-resume-t"></b>.</span>
		<button type="button" class="bkr-btn is-primary" data-act="resume">Đọc tiếp</button>
		<button type="button" class="bkr-x" data-act="resume-hide" aria-label="Ẩn">&times;</button>
	</div>

	<article class="bkr-text cvc-rd-text" aria-label="<?php echo esc_attr( $title ); ?>">
		<?php if ( ! empty( $doc['reference_label'] ) ) : ?><p class="cvc-ref-label"><b><?php echo esc_html( (string) $doc['reference_label'] ); ?></b> – không dùng thay cho quy định hiện hành.</p><?php endif; ?>
		<?php echo wp_kses_post( $html ); ?>
	</article>

	<nav class="bkr-pager" aria-label="Chuyển chương" hidden>
		<a href="#" class="bkr-pg bkr-prev" data-act="prev"><span class="k">← Chương trước</span><span class="t"></span></a>
		<a href="#" class="bkr-pg bkr-next" data-act="next"><span class="k">Chương sau →</span><span class="t"></span></a>
	</nav>

	<?php if ( $locked ) : ?>
		<aside class="bkr-locked" role="note" hidden>
			<p class="k"><i class="fa-solid fa-lock" aria-hidden="true"></i> Phần tiếp theo có trong bản đầy đủ</p>
			<p><?php echo esc_html( ! empty( $doc['ts'] ) && ! $book_sale ? 'Đọc trọn trên web và tải PDF kèm Vé kỳ thi của tin hoặc gói ôn thi.' : 'Mua một lần (' . $price_txt . ') để đọc trọn trên web và tải bản PDF có tên bạn.' ); ?></p>
			<a class="bkr-btn is-primary" href="<?php echo esc_url( $buy_url ); ?>"><?php echo esc_html( $buy_label ); ?></a>
		</aside>
	<?php endif; ?>

	<p class="bkr-foot">
		<a href="<?php echo esc_url( $book_url ); ?>">← Về trang sách</a>
		<?php if ( ! empty( $doc['recruitment']['slug'] ) ) : ?>
			· <a href="<?php echo esc_url( cvc_recruitment_url( (string) $doc['recruitment']['slug'] ) ); ?>">Tin tuyển dụng của sách</a>
		<?php endif; ?>
	</p>
	<div class="bkr-toast" role="status" aria-live="polite"></div>
</main>
<?php
if ( ! ( $token && function_exists( 'cvc_admin_can' ) && cvc_admin_can( 'document.view' ) ) ) {
	cvc_doc_view_beacon( $slug, $is_logged_in ); // lượt đọc (máy chủ chặn trùng 1 thiết bị / tài liệu / ngày)
}
if ( $protect ) :
	?>
	<script>
	(function () {
		var el = document.querySelector('main.bkr');
		if (!el) { return; }
		['copy', 'cut', 'contextmenu', 'dragstart'].forEach(function (ev) { el.addEventListener(ev, function (e) { e.preventDefault(); }); });
	})();
	</script>
	<?php
endif;
get_footer();
