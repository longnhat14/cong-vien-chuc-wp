<?php
/**
 * /xuong-ke-hoach-bai-day/ (chọn môn, lớp → soạn) và /xuong-ke-hoach-bai-day/{id}/ (nhận xét) – 22/12/2026, PR4. Xem inc/essay-grading.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lp_id = (int) get_query_var( 'cvc_lp_id' );
$subj  = sanitize_title( (string) ( $_GET['mon'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
$grade = absint( $_GET['lop'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
$token = cvc_is_logged_in() ? cvc_auth_token() : null;
if ( $lp_id > 0 || '' !== $subj ) {
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'cvc: xưởng kế hoạch bài dạy cá nhân' );
	cvc_seo_set_noindex();
}
$opt  = cvc_ci_api( '/api/lesson-plan-options', array_filter( array( 'subject' => $subj ?: null, 'grade' => $grade ?: null ) ), null, 15, 1800 );
$o    = ! empty( $opt['ok'] ) ? (array) ( $opt['data']['data'] ?? array() ) : array();
$plan = null;
$hist = array();
if ( $token ) {
	if ( $lp_id > 0 ) {
		$r    = ( new CVC_Api_Client( null, 25 ) )->get( '/api/lesson-plans/' . $lp_id, array(), $token );
		$plan = ! empty( $r['ok'] ) ? (array) ( $r['data']['data'] ?? array() ) : null;
	}
	$h    = ( new CVC_Api_Client( null, 10 ) )->get( '/api/lesson-plans', array(), $token );
	$hist = ! empty( $h['ok'] ) ? (array) ( $h['data']['data'] ?? array() ) : array();
}
$verd  = array( 'dat' => array( 'Đạt', 'is-ok' ), 'mot_phan' => array( 'Đạt một phần', 'is-mid' ), 'thieu' => array( 'Chưa có', 'is-no' ) );
$title = $lp_id > 0 ? 'Nhận xét kế hoạch bài dạy' : ( ! empty( $o['label'] ) ? 'Soạn kế hoạch bài dạy ' . $o['label'] . ' lớp ' . $grade : 'Xưởng kế hoạch bài dạy' );
$desc  = 'Soạn kế hoạch bài dạy đúng khung Công văn 2345 (tiểu học) / 5512 (THCS), mục tiêu lấy nguyên văn yêu cầu cần đạt của đúng lớp, nhận xét theo tiêu chí – luyện phần kiến thức nghiệp vụ thi viết giáo viên.';
cvc_seo_set_title( $title );
cvc_seo_set_description( cvc_seo_trim( $desc, 160 ) );
if ( 0 === $lp_id && '' === $subj ) {
	cvc_seo_set_canonical( cvc_lp_url() );
}
get_header();
cvc_tc_styles();
?>
<style>
.lp-sec{border-top:1px solid #efe6d2;padding:12px 0}.lp-sec label{display:block;font-weight:700;color:#0f2a4a;margin-bottom:4px}
.lp-sec small{display:block;color:#55657a;margin-bottom:6px;line-height:1.45}
.lp-nls{margin:0 0 8px;padding:8px 12px;border-radius:10px;background:#f3f6fa;font-size:14px;line-height:1.5}.lp-nls p{margin:4px 0}.lp-nls-ex small{display:inline;color:#7a5a1e}
.lp-sec textarea,.lp-in{width:100%;padding:10px 12px;border:1px solid #cfd9e3;border-radius:10px;font:16px/1.6 Georgia,serif;box-sizing:border-box}
.lp-sec textarea:focus,.lp-in:focus{outline:2px solid #c9a05a;border-color:#c9a05a}
.lp-req{max-height:360px;overflow:auto;border:1px solid #e3d6b8;border-radius:10px;padding:6px 10px;background:#fff}
.lp-req label{display:flex;gap:8px;align-items:flex-start;padding:5px 0;border-bottom:1px dashed #efe6d2;font-size:15px;line-height:1.45;cursor:pointer}
.lp-req small{color:#8a6a2a;display:block}
.lp-btn{padding:11px 18px;border-radius:10px;border:1px solid #14365a;background:#14365a;color:#fff;font:700 15px Arial,sans-serif;cursor:pointer;text-decoration:none;display:inline-block}
.lp-btn.is-ghost{background:#fff;color:#14365a}
.lp-btn:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
.gr-chips{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 0}.gr-chip{display:inline-block;min-width:40px;text-align:center;padding:6px 10px;border:1px solid #e3d6b8;border-radius:999px;background:#fff;color:#14365a;text-decoration:none;font:600 14px Arial,sans-serif}.gr-chip:hover{border-color:#c9a05a}
.eg-score{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap}.eg-score b{font-size:40px;color:#0f2a4a;font-variant-numeric:tabular-nums}
.eg-badge{display:inline-block;padding:3px 10px;border-radius:999px;font:700 13px Arial,sans-serif}.eg-badge.is-ok{background:#e6f4ea;color:#1e6b34}.eg-badge.is-mid{background:#fff4dc;color:#8a5a00}.eg-badge.is-no{background:#fde8e8;color:#9b1c1c}
.eg-crit{border-top:1px solid #efe6d2;padding:12px 0}.eg-crit h3{margin:0 0 6px;font-size:16px;color:#0f2a4a;display:flex;justify-content:space-between;gap:10px}.eg-crit p{margin:4px 0;font-size:15.5px;line-height:1.55}.eg-quote{color:#4a5a6e;font-style:italic}
.lp-view h3{margin:14px 0 4px;font-size:16px;color:#0f2a4a}.lp-view div{white-space:pre-wrap;line-height:1.6}
@media print{.tc-side,.tc-head,header,footer,nav,.lp-noprint{display:none!important}.tc-cols{display:block}}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · PHẦN KIẾN THỨC NGHIỆP VỤ</p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( $desc ); ?></p>
		</header>
		<div class="tc-cols">
			<div>
			<?php if ( $lp_id > 0 ) : ?>
				<?php if ( ! $token ) : ?>
					<section class="pds-box"><p><a class="lp-btn" href="<?php echo esc_url( cvc_login_url( cvc_lp_url( '', 0, $lp_id ) ) ); ?>">Đăng nhập để xem nhận xét</a></p></section>
				<?php elseif ( ! $plan ) : ?>
					<section class="pds-box"><h2>Không tìm thấy kế hoạch</h2></section>
				<?php elseif ( in_array( $plan['status'], array( 'queued', 'grading' ), true ) ) : ?>
					<script>try{localStorage.removeItem('cvc_lp_<?php echo esc_js( (string) $plan['subject'] . '_' . (int) $plan['grade'] ); ?>');}catch(e){}</script>
					<section class="pds-box" aria-live="polite"><b>Đang nhận xét kế hoạch bài dạy…</b><p class="es-muted">Thường mất 15–40 giây, trang tự cập nhật.</p></section>
					<script>(function(){var n=0;function t(){n++;fetch('<?php echo esc_url_raw( admin_url( 'admin-ajax.php' ) ); ?>?action=cvc_lp_status&id=<?php echo (int) $lp_id; ?>',{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var s=j&&j.data&&j.data.status;if(s&&s!=='queued'&&s!=='grading'){location.reload();}else if(n<60){setTimeout(t,4000);}}).catch(function(){if(n<60)setTimeout(t,6000);});}setTimeout(t,5000);})();</script>
				<?php elseif ( 'failed' === $plan['status'] ) : ?>
					<section class="pds-box"><h2>Chưa nhận xét được</h2><p>Hệ thống gặp lỗi – vui lòng gửi lại sau ít phút.</p></section>
				<?php else : ?>
					<?php $res = (array) ( $plan['result'] ?? array() ); ?>
					<script>try{localStorage.removeItem('cvc_lp_<?php echo esc_js( (string) $plan['subject'] . '_' . (int) $plan['grade'] ); ?>');}catch(e){}</script>
					<section class="pds-box lp-noprint">
						<div class="eg-score"><b><?php echo esc_html( cvc_essay_pts( $plan['score'] ) ); ?></b><span>/ 10</span><?php echo empty( $plan['stable'] ) ? '<span class="eg-badge is-mid">Điểm tham khảo</span>' : '<span class="eg-badge is-ok">2 lượt chấm khớp nhau</span>'; ?></div>
						<?php if ( ! empty( $res['comment'] ) ) : ?><p><?php echo esc_html( (string) $res['comment'] ); ?></p><?php endif; ?>
						<?php if ( ! empty( $res['improvements'] ) ) : ?><h2>Sửa ngay để tốt hơn</h2><ol><?php foreach ( (array) $res['improvements'] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ol><?php endif; ?>
					</section>
					<section class="pds-box lp-noprint">
						<h2>Nhận xét theo tiêu chí (<?php echo esc_html( (string) $plan['basis'] ); ?>)</h2>
						<?php foreach ( (array) ( $res['criteria'] ?? array() ) as $c ) : $v = $verd[ $c['verdict'] ?? 'thieu' ] ?? $verd['thieu']; ?>
							<div class="eg-crit"><h3><?php echo esc_html( (string) $c['criterion'] ); ?> <span><?php echo esc_html( cvc_essay_pts( $c['points'] ) . ' / ' . cvc_essay_pts( $c['max'] ) ); ?></span></h3>
							<span class="eg-badge <?php echo esc_attr( $v[1] ); ?>"><?php echo esc_html( $v[0] ); ?></span>
							<?php if ( '' !== (string) ( $c['missing'] ?? '' ) ) : ?><p><b>Còn thiếu:</b> <?php echo esc_html( (string) $c['missing'] ); ?></p><?php endif; ?>
							<?php if ( '' !== (string) ( $c['fix'] ?? '' ) ) : ?><p><b>Sửa thế này:</b> <?php echo esc_html( (string) $c['fix'] ); ?></p><?php endif; ?></div>
						<?php endforeach; ?>
					</section>
					<section class="pds-box lp-view">
						<h2><?php echo esc_html( 'Kế hoạch bài dạy: ' . (string) $plan['title'] . ' – ' . (string) $plan['label'] . ' lớp ' . (int) $plan['grade'] ); ?></h2>
						<?php if ( ! empty( $plan['requirements'] ) ) : ?><h3>Yêu cầu cần đạt của chương trình đã chọn</h3><ul><?php foreach ( (array) $plan['requirements'] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul><?php endif; ?>
						<?php foreach ( (array) $plan['sections'] as $s ) : if ( '' === trim( (string) $s['value'] ) ) { continue; } ?><h3><?php echo esc_html( (string) $s['label'] ); ?></h3><div><?php echo esc_html( (string) $s['value'] ); ?></div><?php endforeach; ?>
						<p class="lp-noprint"><button type="button" class="lp-btn is-ghost" onclick="window.print()">In / lưu PDF</button> <a class="lp-btn" href="<?php echo esc_url( cvc_lp_url( (string) $plan['subject'], (int) $plan['grade'] ) ); ?>">Soạn bài khác</a></p>
					</section>
				<?php endif; ?>

			<?php elseif ( empty( $o['sections'] ) ) : ?>
				<section class="pds-box">
					<h2>Chọn môn và lớp</h2>
					<p class="es-muted">Tiểu học (lớp 1–5) theo khung Công văn 2345; THCS (lớp 6–9) theo khung Công văn 5512 Phụ lục IV.</p>
					<div class="tc-grid">
						<?php foreach ( (array) ( $o['subjects'] ?? array() ) as $s ) : ?>
							<div class="tc-card"><b><?php echo esc_html( implode( ' / ', array_unique( array_values( (array) $s['labels'] ) ) ) ); ?></b>
								<div class="gr-chips"><?php foreach ( (array) $s['grades'] as $g ) : ?><a class="gr-chip" href="<?php echo esc_url( cvc_lp_url( (string) $s['slug'], (int) $g ) ); ?>"><?php echo (int) $g; ?></a><?php endforeach; ?></div></div>
						<?php endforeach; ?>
					</div>
				</section>

			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="lp-form" data-key="<?php echo esc_attr( 'cvc_lp_' . $subj . '_' . $grade ); ?>">
					<input type="hidden" name="action" value="cvc_lp_submit"><input type="hidden" name="mon" value="<?php echo esc_attr( $subj ); ?>"><input type="hidden" name="lop" value="<?php echo (int) $grade; ?>">
					<?php wp_nonce_field( 'cvc_lp_submit', 'cvc_lp_nonce' ); ?>
					<section class="pds-box">
						<p class="es-muted">Khung: <?php echo esc_html( (string) $o['basis'] ); ?>. <a href="<?php echo esc_url( cvc_lp_url() ); ?>">Đổi môn/lớp</a></p>
						<label for="lp-title"><b>Tên bài dạy</b></label>
						<input id="lp-title" class="lp-in" name="title" required maxlength="300" placeholder="VD: So sánh các số có nhiều chữ số">
					</section>
					<section class="pds-box">
						<h2>Bước 1. Chọn yêu cầu cần đạt của chương trình (lớp <?php echo (int) $grade; ?>)</h2>
						<p class="es-muted">Nguyên văn Chương trình GDPT 2018. Tick những yêu cầu bài dạy hướng tới rồi bấm "Đưa vào mục tiêu".</p>
						<input type="search" class="lp-in" placeholder="Lọc theo từ khoá (VD: phân số, đoạn văn, áp suất)…" data-lp-filter aria-label="Lọc yêu cầu cần đạt">
						<div class="lp-req" data-lp-req><?php foreach ( (array) $o['requirements'] as $i => $r ) : ?><label><input type="checkbox" name="req[]" value="<?php echo esc_attr( (string) $r['text'] ); ?>"><span><?php echo esc_html( (string) $r['text'] ); ?><?php if ( '' !== (string) $r['group'] ) : ?><small><?php echo esc_html( (string) $r['group'] ); ?></small><?php endif; ?></span></label><?php endforeach; ?></div>
						<p><button type="button" class="lp-btn is-ghost" data-lp-push>Đưa yêu cầu đã chọn vào mục tiêu</button></p>
					</section>
					<section class="pds-box">
						<h2>Bước 2. Soạn theo khung</h2>
						<?php foreach ( (array) $o['sections'] as $i => $s ) : ?>
							<div class="lp-sec"><label for="lp-<?php echo esc_attr( (string) $s['key'] ); ?>"><?php echo esc_html( (string) $s['label'] ); ?></label>
								<?php if ( '' !== (string) $s['hint'] ) : ?><small><?php echo esc_html( (string) $s['hint'] ); ?></small><?php endif; ?>
								<?php if ( 'nang_luc_so' === (string) $s['key'] && ! empty( $o['nls'] ) ) : ?>
									<div class="lp-nls"><p><b>Lớp <?php echo (int) $grade; ?> → <?php echo esc_html( (string) $o['nls']['name'] . ' (' . (string) $o['nls']['levels'] . ')' ); ?>:</b> <?php echo esc_html( (string) $o['nls']['task'] . '; ' . mb_strtolower( (string) $o['nls']['autonomy'] ) ); ?> (CV 3456, Phụ lục 1). <a href="<?php echo esc_url( cvc_nls_url( 'khung' ) ); ?>">Xem 24 năng lực thành phần</a></p>
									<?php foreach ( (array) ( $o['nls_examples'] ?? array() ) as $ex ) : ?><p class="lp-nls-ex">Ví dụ lớp <?php echo (int) $ex['grade']; ?>: <?php echo esc_html( (string) $ex['plan_line'] ); ?> <small><?php echo esc_html( implode( ', ', array_map( static fn ( $c ) => (string) $c['code'], (array) $ex['components'] ) ) ); ?></small></p><?php endforeach; ?>
									<?php if ( ! empty( $o['nls_examples'] ) ) : ?><p class="lp-nls-ex"><a href="<?php echo esc_url( cvc_nls_url( 'vi-du' ) ); ?>">Thêm ví dụ theo môn</a> (CVC biên soạn, không phải hướng dẫn của Bộ)</p><?php endif; ?></div>
								<?php endif; ?>
								<textarea id="lp-<?php echo esc_attr( (string) $s['key'] ); ?>" name="sec[<?php echo esc_attr( (string) $s['key'] ); ?>]" rows="<?php echo (int) $s['rows']; ?>" data-lp-sec="<?php echo esc_attr( (string) $s['key'] ); ?>"<?php echo 0 === $i ? ' data-lp-first' : ''; ?>></textarea></div>
						<?php endforeach; ?>
						<?php if ( $token ) : ?>
							<p><button type="submit" class="lp-btn">Gửi để nhận xét theo tiêu chí</button> <span class="es-muted">Nháp tự lưu trên máy này.</span></p>
						<?php else : ?>
							<p><a class="lp-btn" href="<?php echo esc_url( cvc_login_url( cvc_lp_url( $subj, $grade ) ) ); ?>">Đăng nhập để gửi nhận xét</a> <span class="es-muted">Nháp vẫn lưu trên máy này.</span></p>
						<?php endif; ?>
					</section>
				</form>
				<script>
				(function(){var f=document.getElementById('lp-form');if(!f)return;var key=f.getAttribute('data-key');var fields=f.querySelectorAll('[data-lp-sec],#lp-title');
				try{var d=JSON.parse(localStorage.getItem(key)||'{}');fields.forEach(function(x){var k=x.getAttribute('data-lp-sec')||'title';if(d[k]&&!x.value)x.value=d[k];});}catch(e){}
				function save(){var o={};fields.forEach(function(x){o[x.getAttribute('data-lp-sec')||'title']=x.value;});try{localStorage.setItem(key,JSON.stringify(o));}catch(e){}}
				fields.forEach(function(x){x.addEventListener('input',save);});
				var fl=f.querySelector('[data-lp-filter]'),box=f.querySelector('[data-lp-req]');if(fl)fl.addEventListener('input',function(){var q=fl.value.trim().toLowerCase();box.querySelectorAll('label').forEach(function(l){l.hidden=q!==''&&l.textContent.toLowerCase().indexOf(q)<0&&!l.querySelector('input').checked;});});
				var pb=f.querySelector('[data-lp-push]');if(pb)pb.addEventListener('click',function(){var t=f.querySelector('[data-lp-first]');var sel=Array.prototype.map.call(box.querySelectorAll('input:checked'),function(i){return '- '+i.value;});if(!sel.length)return;t.value=(t.value?t.value.replace(/\s+$/,'')+'\n':'')+sel.join('\n');save();t.focus();});})();
				</script>
			<?php endif; ?>
			</div>
			<aside class="tc-side">
				<?php if ( $token && ! empty( $hist['items'] ) ) : ?>
					<section class="pds-box"><h2>Kế hoạch đã soạn</h2><p class="es-muted">Hôm nay: <?php echo (int) ( $hist['used_today'] ?? 0 ); ?>/<?php echo (int) ( $hist['free_per_day'] ?? 0 ); ?> lượt nhận xét.</p>
						<ul><?php foreach ( array_slice( (array) $hist['items'], 0, 10 ) as $it ) : ?><li><a href="<?php echo esc_url( cvc_lp_url( '', 0, (int) $it['id'] ) ); ?>"><?php echo esc_html( (string) $it['title'] ); ?></a> <small>(<?php echo esc_html( (string) $it['label'] . ' ' . (int) $it['grade'] ); ?><?php echo 'graded' === $it['status'] ? ' · ' . esc_html( cvc_essay_pts( $it['score'] ) ) . '/10' : ''; ?>)</small></li><?php endforeach; ?></ul></section>
				<?php endif; ?>
				<section class="pds-box"><h2>Ôn tiếp</h2><ul>
					<li><a href="<?php echo esc_url( cvc_gr_url() ); ?>">Yêu cầu cần đạt theo môn và lớp</a></li>
					<li><a href="<?php echo esc_url( cvc_tc_url() . '#khung' ); ?>">Khung trả lời phần nghiệp vụ</a></li>
					<li><a href="<?php echo esc_url( cvc_tc_url() ); ?>">Tình huống sư phạm</a></li>
				</ul></section>
			</aside>
		</div>
	</div>
</main>
<?php
get_footer();
