<?php
/**
 * /lo-trinh-on-thi-viet/ (22/12/2026, PR6 ôn thi viết Vòng 2): lộ trình 21 ngày nối các công cụ ôn thi viết giáo viên.
 * Nội dung lấy từ backend (EssayRoadmap::DAYS) - cùng nguồn với email lộ trình (người dùng tự tham gia, mỗi ngày 1 email).
 * Đánh dấu "đã làm" lưu trên trình duyệt người xem (localStorage).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title = 'Lộ trình 21 ngày ôn thi viết giáo viên (Vòng 2)';
cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( 'Kế hoạch ôn thi viết tuyển viên chức giáo viên trong 21 ngày: nắm yêu cầu cần đạt, khung trả lời nghiệp vụ, tình huống sư phạm, kế hoạch bài dạy có tích hợp năng lực số, viết bài nhận chấm và thi thử trọn đề có tính giờ.', 160 ) );
cvc_seo_set_canonical( cvc_roadmap_url() );
$crumbs = array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Ôn thi viết giáo viên', 'url' => cvc_tc_url() ), array( 'label' => 'Lộ trình 21 ngày' ) );
cvc_seo_add_breadcrumb_jsonld( array_map( static fn ( $c ) => $c + array( 'url' => cvc_roadmap_url() ), $crumbs ) );

$raw    = cvc_ci_api( '/api/essay-roadmap', array(), null, 10, 1800 );
$weeks  = ! empty( $raw['ok'] ) ? (array) ( $raw['data']['data']['weeks'] ?? array() ) : array();
$token  = cvc_is_logged_in() ? cvc_auth_token() : null;
$me     = null;
if ( $token ) {
	$r  = ( new CVC_Api_Client( null, 10 ) )->get( '/api/essay-roadmap/me', array(), $token );
	$me = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? (array) $r['data']['data'] : null;
}
$active = $me && 'active' === ( $me['status'] ?? '' );
$lv_now = $active ? ( array( 'MN' => 'mn', 'TH' => 'th', 'THCS' => 'thcs' )[ $me['level'] ] ?? 'th' ) : 'th';
$lv_txt = array( 'MN' => 'mầm non', 'TH' => 'tiểu học', 'THCS' => 'THCS' );

$tool_url = static function ( string $tool, string $lvslug ): string {
	switch ( $tool ) {
		case 'level':
			return cvc_tc_url( $lvslug );
		case 'gr':
			return cvc_gr_url();
		case 'nls':
			return cvc_nls_url();
		case 'nls_band':
			return cvc_nls_url( 'muc-theo-lop' );
		case 'em':
			return cvc_em_url();
		case 'lp':
			return cvc_lp_url();
		case 'eg':
			return cvc_eg_url();
		default:
			return '';
	}
};
// Liên kết đổi theo cấp: href mặc định tiểu học, data-lv-* cho JS.
$a = static function ( string $tool, string $label ) use ( $tool_url ): string {
	$u = array( 'th' => $tool_url( $tool, 'tieu-hoc' ), 'mn' => $tool_url( $tool, 'mam-non' ), 'thcs' => $tool_url( $tool, 'thcs' ) );
	if ( '' === $u['th'] ) {
		return '';
	}
	return ' → <a href="' . esc_url( $u['th'] ) . '" data-lv-th="' . esc_url( $u['th'] ) . '" data-lv-mn="' . esc_url( $u['mn'] ) . '" data-lv-thcs="' . esc_url( $u['thcs'] ) . '">' . esc_html( $label ) . '</a>';
};

get_header();
cvc_tc_styles();
?>
<style>
.rm-lv{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0 0 4px;font-weight:600;color:#0f2a4a}
.rm-lv button{padding:6px 12px;border-radius:999px;border:1px solid #c9d3e0;background:#fff;color:#14365a;font:600 14px Arial,sans-serif;cursor:pointer}
.rm-lv button[aria-pressed="true"]{background:#14365a;border-color:#14365a;color:#fff}
.rm-lv button:focus-visible,.rm-day input:focus-visible,.rm-btn:focus-visible,.rm-join select:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
.rm-week h2{margin-bottom:2px}
.rm-goal{margin:0 0 12px;color:#55657a}
.rm-days{list-style:none;margin:0;padding:0;display:grid;gap:8px}
.rm-day{display:grid;grid-template-columns:auto 64px minmax(0,1fr);gap:10px;align-items:start;padding:10px 12px;border:1px solid #e3e8ef;border-radius:10px;background:#fff}
.rm-day input{width:18px;height:18px;margin-top:3px}
.rm-n{font:700 13px/1.6 Arial,sans-serif;color:#7a5a1e;font-variant-numeric:tabular-nums;white-space:nowrap}
.rm-t{font-size:15px;line-height:1.55}
.rm-t a{font-weight:600;color:#14365a;text-decoration:underline;text-underline-offset:2px}
.rm-only{display:inline-block;margin-left:6px;padding:0 7px;border-radius:6px;background:#f3f6fa;color:#55657a;font-size:12px}
.rm-day.is-done{background:#f4faf6;border-color:#cfe6d8}
.rm-day.is-done .rm-t{color:#55657a}
.rm-prog{font-size:14px;color:#3d4b5c;font-variant-numeric:tabular-nums}
.rm-mail{border-top:4px solid #14365a}
.rm-join{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.rm-join select{padding:8px 10px;border:1px solid #c9d3e0;border-radius:10px;font:15px Arial,sans-serif;background:#fff}
.rm-btn{display:inline-block;padding:10px 16px;border-radius:10px;border:1px solid #14365a;background:#14365a;color:#fff;font:700 15px Arial,sans-serif;text-decoration:none;cursor:pointer}
.rm-btn.is-ghost{background:#fff;color:#14365a}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · VÒNG 2</p>
			<h1>Lộ trình 21 ngày ôn thi viết</h1>
			<p>Mỗi ngày một việc cụ thể, mỗi việc dẫn tới đúng công cụ. Tuần 1 nắm khung, tuần 2 luyện từng dạng câu, tuần 3 thi thử trọn đề có tính giờ.</p>
		</header>

		<section class="pds-box rm-mail" id="nhan-email">
			<?php cvc_render_notice(); ?>
			<?php if ( $active ) : ?>
				<h2>Bạn đang nhận lộ trình qua email</h2>
				<p>Cấp <?php echo esc_html( $lv_txt[ $me['level'] ] ?? '' ); ?> · đã nhận <b><?php echo (int) $me['sent']; ?>/21</b> email. Mỗi ngày một email đúng việc của ngày đó, gửi vào khung giờ bạn hay ôn bài.</p>
				<?php $act = (array) ( $me['activity'] ?? array() ); if ( (int) ( $act['essays'] ?? 0 ) + (int) ( $act['exams'] ?? 0 ) + (int) ( $act['plans'] ?? 0 ) > 0 ) : ?><p>Từ khi tham gia bạn đã nộp <?php echo (int) $act['essays']; ?> bài viết, thi thử <?php echo (int) $act['exams']; ?> đề, soạn <?php echo (int) $act['plans']; ?> kế hoạch bài dạy.</p><?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="cvc_rm_leave"><?php wp_nonce_field( 'cvc_rm_leave', 'cvc_rm_nonce' ); ?><button type="submit" class="rm-btn is-ghost">Dừng nhận email lộ trình</button></form>
			<?php else : ?>
				<h2>Nhận việc mỗi ngày qua email</h2>
				<p>Mỗi ngày một email ghi việc của ngày đó kèm nút mở thẳng công cụ cần dùng, gửi đúng khung giờ bạn hay ôn bài. 21 email, dừng bất cứ lúc nào; 5 email liên tiếp không có hoạt động thì lộ trình tự dừng.</p>
				<?php if ( $token ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rm-join"><input type="hidden" name="action" value="cvc_rm_join"><?php wp_nonce_field( 'cvc_rm_join', 'cvc_rm_nonce' ); ?>
						<label for="rm-level">Cấp dự thi</label>
						<select id="rm-level" name="level" data-rm-level><option value="MN">Mầm non</option><option value="TH" selected>Tiểu học</option><option value="THCS">THCS</option></select>
						<button type="submit" class="rm-btn">Bắt đầu nhận email ngày 1</button>
					</form>
					<?php if ( $me && isset( array( 'done' => 1, 'dropped' => 1, 'left' => 1 )[ $me['status'] ?? '' ] ) ) : ?><p class="es-muted">Lộ trình trước của bạn đã <?php echo esc_html( array( 'done' => 'hoàn thành', 'dropped' => 'tự dừng vì lâu không có hoạt động', 'left' => 'được dừng' )[ $me['status'] ] ); ?>. Bấm để bắt đầu lại từ ngày 1.</p><?php endif; ?>
				<?php else : ?>
					<p><a class="rm-btn" href="<?php echo esc_url( cvc_login_url( cvc_roadmap_url() . '#nhan-email' ) ); ?>">Đăng nhập để nhận việc mỗi ngày</a></p>
				<?php endif; ?>
			<?php endif; ?>
		</section>

		<section class="pds-box">
			<div class="rm-lv" role="group" aria-label="Cấp học dự thi">Cấp dự thi: <button type="button" data-lv="mn" aria-pressed="false">Mầm non</button><button type="button" data-lv="th" aria-pressed="true">Tiểu học</button><button type="button" data-lv="thcs" aria-pressed="false">THCS</button></div>
			<p class="es-muted">Việc và liên kết từng ngày đổi theo cấp bạn chọn; giáo viên mầm non có việc thay thế cho các ngày về yêu cầu cần đạt, kế hoạch bài dạy và năng lực số.</p>
			<p class="rm-prog" role="status"><span data-rm-done>0</span>/21 ngày đã đánh dấu (lưu trên trình duyệt này)</p>
		</section>

		<?php if ( ! $weeks ) : ?>
			<section class="pds-box"><p>Chưa tải được lộ trình. Vui lòng thử lại sau ít phút.</p></section>
		<?php endif; ?>
		<?php foreach ( $weeks as $w ) : ?>
			<section class="pds-box rm-week">
				<h2><?php echo esc_html( (string) $w['name'] ); ?></h2>
				<p class="rm-goal"><?php echo esc_html( (string) $w['goal'] ); ?></p>
				<ol class="rm-days">
					<?php foreach ( (array) $w['days'] as $day ) : $n = (int) $day['day']; ?>
						<li class="rm-day" data-rm="<?php echo (int) $n; ?>">
							<input type="checkbox" id="rm-<?php echo (int) $n; ?>" aria-label="<?php echo esc_attr( 'Đã làm ngày ' . $n ); ?>">
							<label class="rm-n" for="rm-<?php echo (int) $n; ?>">Ngày <?php echo (int) $n; ?></label>
							<div class="rm-t" data-v="std"><?php echo esc_html( (string) $day['text'] ); ?><?php echo $a( (string) $day['tool'], (string) $day['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php if ( ! empty( $day['only'] ) ) : ?><span class="rm-only"><?php echo esc_html( (string) $day['only'] ); ?></span><?php endif; ?></div>
							<?php if ( ! empty( $day['mn'] ) ) : ?><div class="rm-t" data-v="mn" hidden><?php echo esc_html( (string) $day['mn']['text'] ); ?><?php echo $a( (string) $day['mn']['tool'], (string) $day['mn']['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="rm-only">Mầm non</span></div><?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endforeach; ?>

		<section class="pds-box">
			<h2>Mỗi ngày nên làm thế nào</h2>
			<ul>
				<li>Viết tay hoặc gõ trong đúng số phút gợi ý cạnh mỗi câu – thi thật không có thời gian chỉnh sửa nhiều.</li>
				<li>Luôn lập dàn ý trước khi viết: bài mất điểm nhiều nhất thường do thiếu ý ở cuối, không phải do viết dở.</li>
				<li>Chỉ nêu số hiệu văn bản khi chắc chắn đúng; nếu không nhớ chính xác, nêu tên văn bản và nội dung quy định.</li>
				<li>Sau mỗi lần chấm, đọc mục "Sửa" của tiêu chí thấp nhất và viết lại đúng đoạn đó.</li>
			</ul>
		</section>
	</div>
</main>
<script>
(function(){
	var KEY='cvc_roadmap_v2',SRV=<?php echo $active ? 'true' : 'false'; ?>,st={lv:'<?php echo esc_js( $lv_now ); ?>',done:{}};
	try{var x=JSON.parse(localStorage.getItem(KEY)||'{}');if(x&&typeof x==='object'){if(!SRV&&x.lv){st.lv=x.lv;}st.done=x.done||{};}}catch(e){}
	function save(){try{localStorage.setItem(KEY,JSON.stringify(st));}catch(e){}}
	function lv(v){st.lv=v;
		document.querySelectorAll('[data-lv]').forEach(function(b){b.setAttribute('aria-pressed',b.getAttribute('data-lv')===v?'true':'false');});
		document.querySelectorAll('[data-lv-th]').forEach(function(a){a.href=a.getAttribute('data-lv-'+v)||a.getAttribute('data-lv-th');});
		document.querySelectorAll('[data-rm]').forEach(function(li){var mn=li.querySelector('[data-v="mn"]');if(mn){mn.hidden=v!=='mn';li.querySelector('[data-v="std"]').hidden=v==='mn';}});
		var sel=document.querySelector('[data-rm-level]');if(sel){sel.value=v==='mn'?'MN':(v==='thcs'?'THCS':'TH');}}
	function count(){var n=0;document.querySelectorAll('[data-rm]').forEach(function(li){if(st.done[li.getAttribute('data-rm')]){n++;}});var el=document.querySelector('[data-rm-done]');if(el){el.textContent=n;}}
	document.querySelectorAll('[data-lv]').forEach(function(b){b.addEventListener('click',function(){lv(b.getAttribute('data-lv'));save();});});
	var sel=document.querySelector('[data-rm-level]');if(sel){sel.addEventListener('change',function(){lv(sel.value==='MN'?'mn':(sel.value==='THCS'?'thcs':'th'));save();});}
	document.querySelectorAll('[data-rm]').forEach(function(li){var k=li.getAttribute('data-rm'),cb=li.querySelector('input');cb.checked=!!st.done[k];li.classList.toggle('is-done',cb.checked);
		cb.addEventListener('change',function(){if(cb.checked){st.done[k]=1;}else{delete st.done[k];}li.classList.toggle('is-done',cb.checked);count();save();});});
	lv(st.lv);count();
})();
</script>
<?php
get_footer();
