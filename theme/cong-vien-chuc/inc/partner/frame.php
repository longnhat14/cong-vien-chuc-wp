<?php
/**
 * 30/12/2026 – Khung chấm một màn hình (giai đoạn 2): /ban-lam-viec/cham/{lượt} và /ban-lam-viec/cham-thu/{bài mẫu}.
 * Trái: bối cảnh + video (Drive / YouTube nhúng) hoặc bài viết, đồng hồ xem, phím M thả mốc.
 * Phải: phiếu dựng sẵn – mô tả "thế nào là Đủ / Chưa" cạnh từng ý, câu nhận xét gợi ý theo mức, AI dựng nháp từ ghi chú,
 * kiểm trước khi gửi, tự lưu lên máy chủ mỗi 10 giây. Giao diện do assets/js/workspace.js dựng từ window.CVC_FRAME.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Đường dẫn nhúng an toàn cho video Google Drive / YouTube ('' nếu không nhúng được). */
function cvc_ws_embed_url( string $url ): string {
	if ( preg_match( '#^https://drive\.google\.com/(?:file/d/|open\?id=|uc\?id=)([A-Za-z0-9_-]{10,})#', $url, $m ) ) {
		return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
	}
	if ( preg_match( '#^https://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{6,15})#', $url, $m ) ) {
		return 'https://www.youtube-nocookie.com/embed/' . $m[1];
	}
	return '';
}

function cvc_ws_frame_shell( array $cfg, string $title, string $back, string $back_label ): void {
	?>
	<div class="wf" data-ws-frame>
		<div class="wf-top">
			<a class="wf-back" href="<?php echo esc_url( $back ); ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?php echo esc_html( $back_label ); ?></a>
			<h1><?php echo esc_html( $title ); ?></h1>
			<ol class="wf-flow" data-wf-flow><li>Xem bối cảnh</li><li>Xem bài</li><li>Chấm từng ý</li><li>Viết 3 việc cần sửa</li><li>Kiểm và gửi</li></ol>
			<span class="wf-save" data-wf-save aria-live="polite"></span>
		</div>
		<div class="wf-cols">
			<section class="wf-left" data-wf-left aria-label="Bài cần chấm"></section>
			<section class="wf-right" data-wf-right aria-label="Phiếu chấm"></section>
		</div>
	</div>
	<script type="application/json" id="cvc-frame"><?php echo wp_json_encode( $cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
	<?php
}

function cvc_ws_frame_job( array $c, int $id ): void {
	if ( ! $c['me'] || $c['is_ex'] ) {
		cvc_ws_view_jobs( $c );
		return;
	}
	$job = null;
	foreach ( cvc_ws_jobs() as $j ) {
		if ( (int) $j['id'] === $id ) {
			$job = $j;
			break;
		}
	}
	if ( ! $job ) {
		echo '<div class="ws-empty"><b>Không tìm thấy lượt #' . (int) $id . '</b><p>Lượt có thể đã được giao lại. <a href="' . esc_url( cvc_ws_url( 'viec' ) ) . '">Về Việc được giao</a></p></div>';
		return;
	}
	$kinds = array( 'async' => 'Chấm video tập giảng', 'live' => 'Gọi 1-1 góp ý', 'panel' => 'Hội đồng 3 giám khảo', 'coach' => 'Hướng dẫn ôn vòng 1' );
	$can   = cvc_pw_can_review( $job );
	$done  = 'done' === ( $job['my_status'] ?? '' );
	$vurl  = (string) ( $job['video_url'] ?? '' );
	$due   = cvc_ws_due( $job );
	$cfg   = array(
		'mode'     => 'job',
		'id'       => (int) $job['id'],
		'kind'     => 'coach' === $job['kind'] ? 'coach' : 'lesson',
		'video'    => 'async' === $job['kind'],
		'live'     => 'async' !== $job['kind'],
		'lead'     => 'panel' === $job['kind'] && 'lead' === ( $job['my_role'] ?? '' ),
		'panel'    => array_values( array_filter( array_map( static fn ( $p ) => $p['total'] ?? null, (array) ( $job['panel'] ?? array() ) ), static fn ( $v ) => null !== $v ) ),
		'readonly' => ! $can || $done || ! empty( $c['view_as'] ),
		'why_ro'   => $done ? 'Bạn đã gửi phiếu cho lượt này.' : ( ! empty( $c['view_as'] ) ? 'Chế độ xem như – chỉ đọc.' : ( $can ? '' : ( 'scheduled' === ( $job['status'] ?? '' ) ? 'Phiếu mở sau giờ buổi – bạn có thể xem trước khung.' : 'Lượt chưa ở bước chấm.' ) ) ),
		'draft'    => $done ? ( $job['my_review'] ?? null ) : ( $job['my_draft'] ?? null ),
		'rubric'   => cvc_pw_rubric(),
		'context'  => array(
			'kind'    => $kinds[ $job['kind'] ] ?? 'Lượt',
			'booker'  => (string) ( $job['booker'] ?? '' ),
			'note'    => (string) ( $job['note'] ?? '' ),
			'subject' => (string) ( $job['subject_label'] ?? ( $job['subject'] ?? '' ) ),
			'due'     => $due ? ( 'async' === $job['kind'] ? 'Hạn gửi phiếu ' : 'Buổi lúc ' ) . wp_date( 'H:i d/m/Y', $due ) : '',
			'due_ts'  => $due,
			'payout'  => cvc_pw_money( $job['payout'] ?? 0 ),
			'role'    => 'lead' === ( $job['my_role'] ?? '' ) ? ( 'panel' === $job['kind'] ? 'Trưởng ban' : 'Người nhận chính' ) : 'Giám khảo',
		),
		'video_url' => $vurl,
		'embed'     => '' !== $vurl ? cvc_ws_embed_url( $vurl ) : '',
		'meeting'   => (string) ( $job['meeting_url'] ?? '' ),
		'submit'    => array( 'url' => admin_url( 'admin-post.php' ), 'nonce' => wp_create_nonce( 'cvc_pw_review' ) ),
		'urls'      => array( 'back' => cvc_ws_url( 'viec' ) ),
	);
	cvc_ws_frame_shell( $cfg, ( $kinds[ $job['kind'] ] ?? 'Lượt' ) . ' #' . (int) $job['id'] . ' · ' . (string) ( $job['booker'] ?? '' ), cvc_ws_url( 'viec' ), 'Việc được giao' );
}

function cvc_ws_frame_sample( array $c, int $id ): void {
	$r = ( new CVC_Api_Client( null, 10 ) )->get( '/api/me/partner/samples/' . $id, array(), cvc_auth_token() );
	$s = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? $r['data']['data'] : null;
	if ( ! $s ) {
		echo '<div class="ws-empty"><b>Không mở được bài mẫu</b><p>' . esc_html( function_exists( 'cvc_api_error_message' ) ? cvc_api_error_message( $r ) : '' ) . ' <a href="' . esc_url( cvc_ws_url( 'cham-thu' ) ) . '">Về danh sách bài mẫu</a></p></div>';
		return;
	}
	$a    = (array) ( $s['attempt'] ?? array() );
	$done = 'done' === ( $a['status'] ?? '' );
	$vurl = (string) ( $s['video_url'] ?? '' );
	$cfg  = array(
		'mode'      => 'sample',
		'id'        => (int) $s['id'],
		'kind'      => (string) $s['kind'],
		'video'     => 'lesson' === $s['kind'],
		'live'      => false,
		'lead'      => false,
		'panel'     => array(),
		'readonly'  => $done || ! empty( $c['view_as'] ),
		'why_ro'    => $done ? 'Bạn đã gửi phiếu chấm thử – so với phiếu chuẩn ở dưới.' : ( ! empty( $c['view_as'] ) ? 'Chế độ xem như – chỉ đọc.' : '' ),
		'draft'     => $a['review'] ?? null,
		'reference' => $s['reference'] ?? null,
		'result'    => $done ? array( 'total' => $a['total'] ?? null, 'deviation' => $a['deviation'] ?? null ) : null,
		'rubric'    => cvc_pw_rubric(),
		'context'   => array( 'kind' => 'Bài mẫu chấm thử', 'booker' => (string) $s['title'], 'note' => (string) $s['brief'], 'due' => '', 'due_ts' => 0, 'payout' => '', 'role' => '' ),
		'content'   => (string) ( $s['content'] ?? '' ),
		'video_url' => $vurl,
		'embed'     => '' !== $vurl ? cvc_ws_embed_url( $vurl ) : '',
		'urls'      => array( 'back' => cvc_ws_url( 'cham-thu' ) ),
	);
	cvc_ws_frame_shell( $cfg, 'Chấm thử: ' . (string) $s['title'], cvc_ws_url( 'cham-thu' ), 'Bài mẫu' );
}
