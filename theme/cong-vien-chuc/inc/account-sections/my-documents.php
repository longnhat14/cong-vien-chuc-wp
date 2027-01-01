<?php
/**
 * Tài liệu đã mua (Phase 11) - GET /api/my-documents thật (Entitlement),
 * thay cho 3 thẻ tài liệu hard-code trỏ thẳng assets/downloads/ trước đây
 * (ai cũng tải được link tĩnh đó dù chưa mua - đúng lỗ hổng bảo mật/doanh
 * thu đã phát hiện ở audit kiến trúc 2026). Link tải giờ đi qua
 * cvc_document_download_url() (proxy có kiểm tra quyền sở hữu thật).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$result = ( new CVC_Document_Service() )->mine( $token );

if ( ! $result['ok'] ) {
	cvc_render_error_state( cvc_api_error_message( $result ) );
	return;
}

$documents = $result['data']['data'] ?? array();
// 27/12/2026: Gói chuyên sâu – gửi bài cho chuyên gia, xem phiếu nhận xét.
if ( function_exists( 'cvc_deep_render_buyer' ) ) {
	cvc_deep_render_buyer( $token );
}
// 01/11/2026: tài liệu đang đọc dở (cả tài liệu miễn phí) - "Đọc tiếp".
$reads = ( new CVC_Document_Service() )->reading( $token );
$reads = $reads['ok'] ? (array) ( $reads['data']['data'] ?? array() ) : array();
?>

<div class="ax-docs">
	<?php
	if ( function_exists( 'cvc_purchase_account_box' ) ) {
		cvc_purchase_account_box(); // 24/12/2026: gói / Vé / lượt AI chấm + đơn đã thanh toán
	}
	?>

	<?php
	if ( function_exists( 'cvc_pkg_group_account_box' ) ) {
		cvc_pkg_group_account_box( $token ); // 01/01/2027: mua nhóm – mã từng chỗ + nhập mã
	}
	if ( function_exists( 'cvc_mb_my_box' ) ) {
		cvc_mb_my_box(); // 24/12/2026 M2: lịch hẹn chuyên gia
	}
	?>

	<?php if ( $reads ) : ?>
		<hr class="ax-sep">
		<section aria-labelledby="cvc-reading-h">
			<h2 id="cvc-reading-h" class="ax-h2"><i class="fa-solid fa-book-open-reader" aria-hidden="true"></i>Đang đọc</h2>
			<?php cvc_doc_reading_list( $reads, 6 ); ?>
		</section>
	<?php endif; ?>

	<hr class="ax-sep">
	<h2 class="ax-h2"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i>Tài liệu PDF đã mua<small><a href="<?php echo esc_url( cvc_documents_url() ); ?>">Kho tài liệu</a></small></h2>
	<?php if ( empty( $documents ) ) : ?>
		<?php cvc_render_empty_state( 'Chưa có tài liệu PDF nào. Ghé Kho Tài Liệu để chọn bộ đề hoặc sổ tay phù hợp.' ); ?>
	<?php else : ?>
		<div class="ax-docgrid">
			<?php foreach ( $documents as $doc ) : ?>
				<article class="ax-doc">
					<div class="ax-doc-top">
						<span class="ax-doc-ico" aria-hidden="true"><i class="fa-solid fa-file-pdf"></i></span>
						<div>
							<span class="ax-doc-own"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Đã sở hữu</span>
							<h3><?php echo esc_html( $doc['title'] ?? '' ); ?></h3>
						</div>
					</div>
					<?php if ( ! empty( $doc['description'] ) ) : ?><p><?php echo esc_html( (string) $doc['description'] ); ?></p><?php endif; ?>
					<div class="ax-doc-act">
						<a class="ax-doc-read" href="<?php echo esc_url( cvc_document_url( (string) $doc['slug'] ) . '#doc-read' ); ?>"><?php echo ! empty( $doc['reading_page'] ) ? 'Đọc tiếp trang ' . (int) $doc['reading_page'] : 'Đọc trực tuyến'; ?></a>
						<a class="ax-doc-dl" href="<?php echo esc_url( cvc_document_download_url( $doc['slug'] ) ); ?>"><i class="fa-solid fa-download" aria-hidden="true"></i> Tải về</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
