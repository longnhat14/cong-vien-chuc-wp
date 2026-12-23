<?php
/**
 * /cham-bai-viet/ (viết bài) và /cham-bai-viet/{id}/ (kết quả) – 22/12/2026, PR2 ôn thi viết Vòng 2. Xem inc/essay-grading.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

nocache_headers();
do_action( 'litespeed_control_set_nocache', 'cvc: trang chấm bài cá nhân' );
cvc_seo_set_noindex();

$sub_id = (int) get_query_var( 'cvc_eg_id' );
$slug   = sanitize_title( (string) ( $_GET['de'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
$qid    = absint( $_GET['cau'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
$token  = cvc_is_logged_in() ? cvc_auth_token() : null;
$self   = $sub_id > 0 ? cvc_eg_url( $sub_id ) : cvc_eg_url( 0, $slug, $qid );
$kinds  = array( 'chuyen_mon' => 'Kiến thức chuyên môn', 'nghiep_vu' => 'Kiến thức nghiệp vụ', 'tinh_huong' => 'Xử lý tình huống sư phạm' );
$verd   = array( 'dat' => array( 'Đạt', 'is-ok' ), 'mot_phan' => array( 'Đạt một phần', 'is-mid' ), 'thieu' => array( 'Chưa có', 'is-no' ) );

// Dữ liệu câu hỏi (khung viết) lấy từ đề công khai.
$set = null;
$q   = null;
if ( 0 === $sub_id && '' !== $slug ) {
	$r   = cvc_ci_api( '/api/essay-sets/' . $slug, array(), null, 15, 600 );
	$set = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? (array) $r['data']['data'] : null;
	foreach ( (array) ( $set['parts'] ?? array() ) as $p ) {
		foreach ( (array) ( $p['questions'] ?? array() ) as $x ) {
			if ( (int) $x['id'] === $qid ) {
				$q = $x + array( 'part_name' => (string) ( $p['name'] ?? '' ) );
			}
		}
	}
}
// 23/12/2026 (VIỆC 3): mở thẳng 1 câu (?cau=) không cần đề – câu theo bài SGK của phòng tập giảng.
if ( 0 === $sub_id && null === $q && $qid > 0 ) {
	$r = cvc_ci_api( '/api/essay-questions/' . $qid, array(), null, 15, 600 );
	$x = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? (array) $r['data']['data'] : null;
	if ( $x ) {
		$lsn = is_array( $x['lesson'] ?? null ) ? $x['lesson'] : null;
		$q   = array(
			'id'        => (int) $x['id'],
			'label'     => 'Câu hỏi',
			'points'    => (float) $x['points'],
			'question'  => (string) $x['question'],
			'part_name' => $kinds[ (string) ( $x['part_kind'] ?? '' ) ] ?? 'Câu tự luận',
			'context'   => $lsn ? trim( (string) ( $x['subject'] ?? '' ) . ' lớp ' . (int) $lsn['grade'] . ' · ' . (string) $lsn['title'] . ( '' !== (string) $lsn['book'] ? ' (' . (string) $lsn['book'] . ')' : '' ) ) : '',
			'note'      => (string) ( $x['label'] ?? '' ),
			'lesson'    => (bool) $lsn,
		);
		$slug = '';
	}
}
$sub  = null;
$hist = array();
if ( $token ) {
	if ( $sub_id > 0 ) {
		$r   = ( new CVC_Api_Client( null, 25 ) )->get( '/api/essay-submissions/' . $sub_id, array(), $token );
		$sub = ! empty( $r['ok'] ) ? (array) ( $r['data']['data'] ?? array() ) : null;
	}
	$h    = ( new CVC_Api_Client( null, 10 ) )->get( '/api/essay-submissions', array(), $token );
	$hist = ! empty( $h['ok'] ) ? (array) ( $h['data']['data'] ?? array() ) : array();
}

$title = $sub_id > 0 ? 'Kết quả chấm bài viết' : 'Viết bài và nhận chấm theo hướng dẫn chấm';
cvc_seo_set_title( $title );
get_header();
cvc_tc_styles();
?>
<style>
.eg-q{padding:12px 14px;border-left:4px solid #c9a05a;background:#fbf7ee;border-radius:0 10px 10px 0;font-size:16.5px;line-height:1.6}
.eg-form textarea{width:100%;min-height:420px;padding:14px;border:1px solid #cfd9e3;border-radius:12px;font:16.5px/1.65 Georgia,serif;resize:vertical;box-sizing:border-box}
.eg-form textarea:focus{outline:2px solid #c9a05a;border-color:#c9a05a}
.eg-ocr{margin:10px 0;padding:10px 12px;border:1px dashed #9fb2c8;border-radius:12px;background:#f7f9fc}
.eg-ocr-btn{display:inline-block;cursor:pointer;font-weight:700;color:#14365a}
.eg-ocr-btn:focus-within,.eg-ocr-btn:hover{text-decoration:underline}
.eg-ocr p{margin:6px 0 0}
.eg-ocr.is-busy .eg-ocr-btn{opacity:.5;pointer-events:none}
.eg-ocr-prev pre{white-space:pre-wrap;max-height:260px;overflow:auto;padding:10px;background:#fff;border-radius:8px;font:15px/1.6 Georgia,serif}
.eg-ocr .is-warn{color:#7a5a1e}
.eg-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin:8px 0}
.eg-btn{padding:11px 18px;border-radius:10px;border:1px solid #14365a;background:#14365a;color:#fff;font:700 15px Arial,sans-serif;cursor:pointer;text-decoration:none;display:inline-block}
.eg-btn.is-ghost{background:#fff;color:#14365a}
.eg-btn:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
.eg-score{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap}
.eg-score b{font-size:40px;color:#0f2a4a;font-variant-numeric:tabular-nums}
.eg-badge{display:inline-block;padding:3px 10px;border-radius:999px;font:700 13px Arial,sans-serif}
.eg-badge.is-ok{background:#e6f4ea;color:#1e6b34}.eg-badge.is-mid{background:#fff4dc;color:#8a5a00}.eg-badge.is-no{background:#fde8e8;color:#9b1c1c}
.eg-crit{border-top:1px solid #efe6d2;padding:12px 0}
.eg-crit h3{margin:0 0 6px;font-size:16px;color:#0f2a4a;display:flex;justify-content:space-between;gap:10px}
.eg-crit h3 span{font-variant-numeric:tabular-nums;white-space:nowrap}
.eg-crit p{margin:4px 0;font-size:15.5px;line-height:1.55}
.eg-quote{color:#4a5a6e;font-style:italic}
.eg-hist li{margin:6px 0;line-height:1.4}
.eg-wait{display:flex;gap:10px;align-items:center}
@media (prefers-reduced-motion:no-preference){.eg-spin{width:18px;height:18px;border:3px solid #e3d6b8;border-top-color:#14365a;border-radius:50%;animation:egs 1s linear infinite}@keyframes egs{to{transform:rotate(360deg)}}}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · LUYỆN VIẾT VÀ CHẤM</p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p>AI chấm theo đúng hướng dẫn chấm của câu hỏi, 2 lượt độc lập để kiểm tra độ ổn định; chỉ ra ý còn thiếu và cách viết lại. Điểm chỉ để tự luyện, không phải điểm thi chính thức.</p>
		</header>
		<div class="tc-cols">
			<div>
				<?php if ( ! $token ) : ?>
					<section class="pds-box"><h2>Đăng nhập để viết bài và nhận chấm</h2><p>Mỗi ngày bạn được chấm miễn phí vài bài. Bài viết và nhận xét được lưu lại để bạn viết lại và so sánh tiến bộ.</p><p><a class="eg-btn" href="<?php echo esc_url( cvc_login_url( $self ) ); ?>">Đăng nhập để viết bài</a></p></section>

				<?php elseif ( $sub_id > 0 ) : ?>
					<?php if ( ! $sub ) : ?>
						<section class="pds-box"><h2>Không tìm thấy bài viết</h2><p>Bài này không tồn tại hoặc thuộc tài khoản khác.</p></section>
					<?php elseif ( in_array( $sub['status'], array( 'queued', 'grading' ), true ) ) : ?>
						<script>try{localStorage.removeItem('cvc_eg_<?php echo (int) ( $sub['question']['id'] ?? 0 ); ?>');}catch(e){}</script>
						<section class="pds-box" aria-live="polite"><div class="eg-wait"><span class="eg-spin" aria-hidden="true"></span><b>Đang chấm bài của bạn…</b></div><p class="es-muted">Thường mất 15–40 giây. Trang tự cập nhật khi có kết quả.</p></section>
						<script>
						(function(){var n=0;function t(){n++;fetch('<?php echo esc_url_raw( admin_url( 'admin-ajax.php' ) ); ?>?action=cvc_eg_status&id=<?php echo (int) $sub_id; ?>',{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var s=j&&j.data&&j.data.status;if(s&&s!=='queued'&&s!=='grading'){location.reload();}else if(n<60){setTimeout(t,4000);}}).catch(function(){if(n<60)setTimeout(t,6000);});}setTimeout(t,5000);})();
						</script>
					<?php elseif ( 'failed' === $sub['status'] ) : ?>
						<section class="pds-box"><h2>Chưa chấm được bài này</h2><p>Hệ thống chấm gặp lỗi. Bài của bạn vẫn được lưu – vui lòng gửi lại sau ít phút.</p></section>
					<?php else : ?>
						<?php $res = (array) ( $sub['result'] ?? array() ); $pct = (float) $sub['max'] > 0 ? (int) round( 100 * (float) $sub['score'] / (float) $sub['max'] ) : 0; ?>
						<section class="pds-box">
							<div class="eg-score"><b><?php echo esc_html( cvc_essay_pts( $sub['score'] ) ); ?></b><span>/ <?php echo esc_html( cvc_essay_pts( $sub['max'] ) ); ?> (<?php echo (int) $pct; ?>%)</span>
								<?php if ( empty( $sub['stable'] ) ) : ?><span class="eg-badge is-mid" title="2 lượt chấm lệch nhau hơn 10% – đã chấm lượt 3 và lấy điểm giữa">Điểm tham khảo</span><?php else : ?><span class="eg-badge is-ok">2 lượt chấm khớp nhau</span><?php endif; ?>
							</div>
							<?php if ( ! empty( $res['comment'] ) ) : ?><p><?php echo esc_html( (string) $res['comment'] ); ?></p><?php endif; ?>
							<?php if ( ! empty( $res['improvements'] ) ) : ?><h2>Làm ngay để tăng điểm</h2><ol><?php foreach ( (array) $res['improvements'] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ol><?php endif; ?>
						</section>
						<section class="pds-box">
							<h2>Chấm theo từng tiêu chí</h2>
							<?php foreach ( (array) ( $res['criteria'] ?? array() ) as $c ) : $v = $verd[ $c['verdict'] ?? 'thieu' ] ?? $verd['thieu']; ?>
								<div class="eg-crit">
									<h3><?php echo esc_html( (string) $c['criterion'] ); ?> <span><?php echo esc_html( cvc_essay_pts( $c['points'] ) . ' / ' . cvc_essay_pts( $c['max'] ) ); ?></span></h3>
									<span class="eg-badge <?php echo esc_attr( $v[1] ); ?>"><?php echo esc_html( $v[0] ); ?></span>
									<?php if ( '' !== (string) ( $c['evidence'] ?? '' ) ) : ?><p class="eg-quote">Bài của bạn: “<?php echo esc_html( (string) $c['evidence'] ); ?>”</p><?php endif; ?>
									<?php if ( '' !== (string) ( $c['missing'] ?? '' ) ) : ?><p><b>Còn thiếu:</b> <?php echo esc_html( (string) $c['missing'] ); ?></p><?php endif; ?>
									<?php if ( '' !== (string) ( $c['fix'] ?? '' ) ) : ?><p><b>Viết lại thế này:</b> <?php echo esc_html( (string) $c['fix'] ); ?></p><?php endif; ?>
								</div>
							<?php endforeach; ?>
						</section>
						<?php if ( ! empty( $res['basis_issues'] ) ) : ?><section class="pds-box"><h2>Căn cứ cần kiểm tra lại</h2><ul><?php foreach ( (array) $res['basis_issues'] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul></section><?php endif; ?>
						<?php if ( ! empty( $res['strengths'] ) ) : ?><section class="pds-box"><h2>Điểm tốt nên giữ</h2><ul><?php foreach ( (array) $res['strengths'] as $x ) : ?><li><?php echo esc_html( (string) $x ); ?></li><?php endforeach; ?></ul></section><?php endif; ?>
						<details class="pds-box"><summary>Xem lại câu hỏi và bài bạn đã viết</summary><p class="eg-q"><?php echo nl2br( esc_html( (string) ( $sub['question']['question'] ?? '' ) ) ); ?></p><div style="white-space:pre-wrap;line-height:1.65"><?php echo esc_html( (string) $sub['answer'] ); ?></div></details>
					<?php endif; ?>

				<?php elseif ( ! $q ) : ?>
					<section class="pds-box"><h2>Chọn câu hỏi để viết</h2><p>Mở một <a href="<?php echo esc_url( cvc_tc_url() ); ?>">đề thi thử tự luận</a> hoặc đề theo vị trí của bạn, rồi bấm "Viết bài và nhận chấm" dưới câu hỏi.</p></section>

				<?php else : ?>
					<?php $mins = ! empty( $q['lesson'] ) ? 7 : cvc_eg_minutes( (float) $q['points'] ); ?>
					<section class="pds-box">
						<p class="es-muted"><?php echo esc_html( (string) ( $set['seo_title'] ?? $set['title'] ?? ( $q['context'] ?? '' ) ) ); ?> · <?php echo esc_html( (string) $q['part_name'] ); ?></p>
						<?php if ( '' !== (string) ( $q['note'] ?? '' ) ) : ?><p class="es-muted"><b><?php echo esc_html( (string) $q['note'] ); ?></b></p><?php endif; ?>
						<p class="eg-q"><b><?php echo esc_html( (string) $q['label'] . ' (' . cvc_essay_pts( $q['points'] ) . ').' ); ?></b> <?php echo nl2br( esc_html( cvc_essay_math( (string) $q['question'] ) ) ); ?></p>
						<form class="eg-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="cvc_eg_submit">
							<input type="hidden" name="de" value="<?php echo esc_attr( $slug ); ?>">
							<input type="hidden" name="cau" value="<?php echo (int) $qid; ?>">
							<input type="hidden" name="set_id" value="<?php echo (int) ( $set['id'] ?? 0 ); ?>">
							<?php wp_nonce_field( 'cvc_eg_submit', 'cvc_eg_nonce' ); ?>
							<div class="eg-bar"><span>Thời gian gợi ý: <b><?php echo (int) $mins; ?> phút</b> <?php echo esc_html( ! empty( $q['lesson'] ) ? '(trả lời trong 5–7 phút như phần hỏi sau khi giảng)' : '(theo tỷ lệ điểm trên đề 180 phút)' ); ?></span><span><button type="button" class="eg-btn is-ghost" data-eg-timer data-min="<?php echo (int) $mins; ?>">Bắt đầu tính giờ</button> <b data-eg-clock aria-live="off"></b></span></div>
							<div class="eg-ocr" data-eg-ocr data-nonce="<?php echo esc_attr( wp_create_nonce( 'cvc_eg_ocr' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
								<?php if ( $token ) : ?>
									<label class="eg-ocr-btn" for="eg-ocr-file">📷 Viết tay trên giấy? Chụp bài (1–4 trang) để chép vào ô bài làm <small>(thử nghiệm)</small></label>
									<input type="file" id="eg-ocr-file" accept="image/*" multiple hidden data-eg-ocr-file>
									<p class="es-muted" data-eg-ocr-msg role="status">Ảnh chỉ dùng để chép chữ, không được lưu lại. Bạn soát và sửa bản chép trước khi nộp – điểm chấm dựa trên chữ trong ô.</p>
									<div class="eg-ocr-prev" data-eg-ocr-prev hidden><p><b>Bản chép từ ảnh</b> – ô bài làm đang có chữ, chọn cách đưa vào:</p><pre data-eg-ocr-text></pre><p><button type="button" class="eg-btn" data-eg-ocr-put="replace">Thay nội dung ô bài làm</button> <button type="button" class="eg-btn is-ghost" data-eg-ocr-put="append">Thêm vào cuối</button></p></div>
								<?php else : ?>
									<p class="es-muted">Viết tay trên giấy? <a href="<?php echo esc_url( cvc_login_url( $self ) ); ?>">Đăng nhập</a> để chụp ảnh bài và chép vào ô bài làm.</p>
								<?php endif; ?>
							</div>
							<label for="eg-answer" class="screen-reader-text">Bài làm</label>
							<textarea id="eg-answer" name="answer" required minlength="200" maxlength="15000" placeholder="Viết bài như trong phòng thi: mở bài nêu vấn đề, thân bài theo từng ý, có căn cứ văn bản, kết luận ngắn…" data-eg-key="<?php echo esc_attr( 'cvc_eg_' . $qid ); ?>"></textarea>
							<div class="eg-bar"><span class="es-muted"><span data-eg-words>0</span> từ · bản nháp tự lưu trên máy này</span><button type="submit" class="eg-btn">Nộp bài và nhận chấm</button></div>
						</form>
						<p class="es-muted">Chưa mở dàn ý khi đang viết để luyện như thi thật. Sau khi chấm, bạn sẽ thấy ý còn thiếu theo từng tiêu chí của hướng dẫn chấm.</p>
					</section>
					<script>
					(function(){var t=document.getElementById('eg-answer');if(!t)return;var k=t.getAttribute('data-eg-key'),w=document.querySelector('[data-eg-words]');function cnt(){var n=(t.value.trim().match(/\S+/g)||[]).length;w.textContent=n;}try{var v=localStorage.getItem(k);if(v&&!t.value){t.value=v;}}catch(e){}cnt();t.addEventListener('input',function(){cnt();try{localStorage.setItem(k,t.value);}catch(e){}});
					(function(){var box=document.querySelector('[data-eg-ocr]'),inp=document.querySelector('[data-eg-ocr-file]'),t=document.getElementById('eg-answer');if(!box||!inp||!t)return;var msg=box.querySelector('[data-eg-ocr-msg]'),prev=box.querySelector('[data-eg-ocr-prev]'),pt=box.querySelector('[data-eg-ocr-text]'),last='';
					function shrink(f){return new Promise(function(ok){var img=new Image(),u=URL.createObjectURL(f);img.onload=function(){var k=Math.min(1,1800/Math.max(img.width,img.height)),c=document.createElement('canvas');c.width=Math.round(img.width*k);c.height=Math.round(img.height*k);c.getContext('2d').drawImage(img,0,0,c.width,c.height);URL.revokeObjectURL(u);c.toBlob(function(b){ok(b);},'image/jpeg',0.85);};img.onerror=function(){URL.revokeObjectURL(u);ok(null);};img.src=u;});}
					function put(mode){t.value=mode==='append'&&t.value.trim()?t.value.replace(/\s+$/,'')+'\n\n'+last:last;t.dispatchEvent(new Event('input'));prev.hidden=true;t.focus();}
					box.querySelectorAll('[data-eg-ocr-put]').forEach(function(b){b.addEventListener('click',function(){put(b.getAttribute('data-eg-ocr-put'));});});
					inp.addEventListener('change',function(){var fs=Array.prototype.slice.call(inp.files||[],0,4);if(!fs.length)return;box.classList.add('is-busy');msg.className='es-muted';msg.textContent='Đang chép '+fs.length+' trang… thường mất 20–60 giây.';
						Promise.all(fs.map(shrink)).then(function(bs){var fd=new FormData();fd.append('action','cvc_eg_transcribe');fd.append('nonce',box.getAttribute('data-nonce'));bs.forEach(function(b,i){if(b)fd.append('images[]',b,'trang-'+(i+1)+'.jpg');});
							return fetch(box.getAttribute('data-ajax'),{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});})
						.then(function(r){box.classList.remove('is-busy');inp.value='';if(!r||!r.success){msg.className='es-muted is-warn';msg.textContent=(r&&r.data&&r.data.message)||'Chưa chép được ảnh, hãy thử lại.';return;}
							last=r.data.text;msg.className='es-muted is-warn';msg.textContent='Đã chép '+r.data.pages+' trang'+(r.data.unclear?(', có '+r.data.unclear+' chỗ [?] chưa đọc được'):'')+'. Hãy soát lại từng câu và sửa chỗ sai trước khi nộp. Còn '+r.data.left_today+' lần chép hôm nay.';
							if(t.value.trim()){pt.textContent=last;prev.hidden=false;}else{put('replace');}})
						.catch(function(){box.classList.remove('is-busy');msg.className='es-muted is-warn';msg.textContent='Mạng chập chờn – chưa chép được, hãy thử lại.';});});})();
					var b=document.querySelector('[data-eg-timer]'),c=document.querySelector('[data-eg-clock]'),h=null;if(b){b.addEventListener('click',function(){var end=Date.now()+parseInt(b.getAttribute('data-min'),10)*60000;b.hidden=true;clearInterval(h);h=setInterval(function(){var s=Math.max(0,Math.round((end-Date.now())/1000));c.textContent=Math.floor(s/60)+':'+('0'+s%60).slice(-2)+' còn lại';if(!s){clearInterval(h);c.textContent='Hết giờ – nộp bài để chấm';}},1000);});}})();
					</script>
				<?php endif; ?>
			</div>
			<aside class="tc-side">
				<?php if ( $token && ! empty( $hist['items'] ) ) : ?>
					<section class="pds-box eg-hist">
						<h2>Bài đã viết</h2>
						<p class="es-muted">Hôm nay: <?php echo (int) ( $hist['used_today'] ?? 0 ); ?>/<?php echo (int) ( $hist['free_per_day'] ?? 0 ); ?> lượt chấm.</p>
						<ul><?php foreach ( array_slice( (array) $hist['items'], 0, 12 ) as $it ) : ?><li><a href="<?php echo esc_url( cvc_eg_url( (int) $it['id'] ) ); ?>"><?php echo esc_html( $kinds[ $it['part_kind'] ?? '' ] ?? 'Bài viết' ); ?></a> – <?php echo 'graded' === $it['status'] ? esc_html( cvc_essay_pts( $it['score'] ) . '/' . cvc_essay_pts( $it['max'] ) ) : esc_html( 'đang chấm' ); ?><br><small class="es-muted"><?php echo esc_html( mb_substr( (string) $it['question'], 0, 80 ) ); ?>…</small></li><?php endforeach; ?></ul>
					</section>
				<?php endif; ?>
				<section class="pds-box"><h2>Ôn tiếp</h2><ul>
					<li><a href="<?php echo esc_url( cvc_gr_url() ); ?>">Yêu cầu cần đạt theo môn và lớp</a></li>
					<li><a href="<?php echo esc_url( cvc_tc_url() ); ?>">Tình huống sư phạm</a></li>
					<li><a href="<?php echo esc_url( cvc_tc_url() . '#khung' ); ?>">Khung trả lời nghiệp vụ</a></li>
				</ul></section>
			</aside>
		</div>
	</div>
</main>
<?php
get_footer();
