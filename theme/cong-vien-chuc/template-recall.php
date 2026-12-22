<?php
/**
 * /the-on-yeu-cau-can-dat/ và /the-on-yeu-cau-can-dat/{mon}/lop-{n}/ (22/12/2026): thẻ ôn nhớ lại yêu cầu cần đạt.
 * Mặt trước: mạch + nội dung; mặt sau: yêu cầu cần đạt nguyên văn chương trình (cấu trúc đã kiểm nguyên văn - GradeTopics).
 * Tự đánh giá Nhớ hết / Một phần / Chưa nhớ -> lịch ôn lại 1/3/7/14/30 ngày (đăng nhập: lưu máy chủ, hiện ở Ôn hôm nay; khách: lưu trình duyệt).
 * Trang công cụ -> noindex.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$subj  = sanitize_title( (string) get_query_var( 'cvc_gr_subject' ) );
$grade = (int) get_query_var( 'cvc_gr_grade' );
cvc_seo_set_noindex();
$token = cvc_is_logged_in() ? cvc_auth_token() : null;

$hub = cvc_ci_api( '/api/grade-requirements', array(), null, 15, 1800 );
$subjects = ! empty( $hub['ok'] ) ? (array) ( $hub['data']['data']['subjects'] ?? array() ) : array();
$d = array();
$prog = array();
if ( '' !== $subj && $grade > 0 ) {
	$raw = cvc_ci_api( '/api/grade-topics/' . $subj . '/' . $grade, array(), null, 15, 1800 );
	$d   = ! empty( $raw['ok'] ) ? (array) ( $raw['data']['data'] ?? array() ) : array();
	if ( $d && $token ) {
		$r    = ( new CVC_Api_Client( null, 10 ) )->get( '/api/recall/progress/' . $subj . '/' . $grade, array(), $token );
		$prog = ! empty( $r['ok'] ) ? (array) ( $r['data']['data'] ?? array() ) : array();
	}
} else {
	$raw = cvc_ci_api( '/api/grade-topics/toan/5', array(), null, 15, 1800 ); // lấy danh sách môn/lớp đã có thẻ
	$d0  = ! empty( $raw['ok'] ) ? (array) ( $raw['data']['data'] ?? array() ) : array();
}
$avail = (array) ( ( $d ?: ( $d0 ?? array() ) )['available'] ?? array() );
$title = $d ? 'Thẻ ôn yêu cầu cần đạt ' . $d['label'] . ' lớp ' . $grade : 'Thẻ ôn nhớ lại yêu cầu cần đạt';
cvc_seo_set_title( $title );
$crumbs = array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Yêu cầu cần đạt', 'url' => cvc_gr_url() ), array( 'label' => 'Thẻ ôn' ) );

$cards = array();
foreach ( (array) ( $d['topics'] ?? array() ) as $t ) {
	$p       = $prog[ (string) $t['id'] ] ?? $prog[ (int) $t['id'] ] ?? null;
	$cards[] = array( 'id' => (int) $t['id'], 'strand' => (string) ( $t['strand'] ?? '' ), 'topic' => (string) $t['topic'], 'reqs' => array_values( (array) $t['requirements'] ), 'box' => $p ? (int) $p['box'] : null, 'due' => $p['due_on'] ?? null );
}

get_header();
cvc_tc_styles();
?>
<style>
.rc-wrap{max-width:760px}
.rc-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;margin-bottom:10px;font-size:14px;color:#3d4b5c;font-variant-numeric:tabular-nums}
.rc-card{padding:20px;border:1px solid #d9e1ea;border-radius:16px;background:#fff;min-height:260px;display:flex;flex-direction:column;gap:12px;box-sizing:border-box}
/* Lật thẻ 3D: 2 mặt chồng trong cùng 1 ô lưới (chiều cao = mặt cao hơn), mặt sau xoay sẵn 180°. */
.rc-stage{perspective:1400px}
.rc-flip{display:grid;transform-style:preserve-3d;transition:transform .65s cubic-bezier(.3,.7,.2,1)}
.rc-flip.is-flipped{transform:rotateY(180deg)}
.rc-face{grid-area:1/1;-webkit-backface-visibility:hidden;backface-visibility:hidden;box-shadow:0 1px 2px rgba(15,42,74,.06),0 6px 18px rgba(15,42,74,.07)}
.rc-face.rc-front{background:linear-gradient(180deg,#fff,#f8fafc)}
.rc-face.rc-backface{transform:rotateY(180deg);background:#fffdf8;border-color:#e6d9b8}
.rc-stage.is-in{animation:rcIn .38s ease-out}
@keyframes rcIn{from{opacity:0;transform:translateX(28px)}to{opacity:1;transform:none}}
.rc-stage.is-out{animation:rcOut .22s ease-in forwards}
@keyframes rcOut{to{opacity:0;transform:translateX(-28px)}}
.rc-turn{display:inline-block;margin-left:6px;transition:transform .3s}.rc-btn:hover .rc-turn{transform:rotate(180deg)}
@media (prefers-reduced-motion:reduce){.rc-flip{transition:opacity .2s}.rc-flip.is-flipped{transform:none}.rc-face.rc-backface{transform:none}.rc-flip .rc-face[inert]{visibility:hidden}.rc-stage.is-in,.rc-stage.is-out{animation:none}}
.rc-strand{font:700 12px Arial,sans-serif;letter-spacing:.06em;text-transform:uppercase;color:#7a5a1e}
.rc-topic{margin:0;font-size:22px;line-height:1.35;color:#0f2a4a;text-wrap:balance}
.rc-hint{color:#55657a;font-size:15px}
.rc-card textarea{width:100%;min-height:90px;padding:10px 12px;border:1px solid #cfd9e3;border-radius:10px;font:15px/1.55 Georgia,serif;box-sizing:border-box}
.rc-back ol{margin:0;padding-left:22px;display:grid;gap:6px;font-size:15.5px;line-height:1.55}
.rc-mine{padding:8px 12px;background:#f7f9fc;border-radius:10px;font-size:14px;color:#3d4b5c;white-space:pre-wrap}
.rc-acts{display:flex;flex-wrap:wrap;gap:8px;margin-top:auto}
.rc-btn{padding:10px 16px;border-radius:10px;border:1px solid #14365a;background:#14365a;color:#fff;font:700 15px Arial,sans-serif;cursor:pointer}
.rc-btn.is-ghost{background:#fff;color:#14365a}
.rc-btn.is-ok{background:#2f7d5b;border-color:#2f7d5b}
.rc-btn.is-mid{background:#fff;color:#7a5a1e;border-color:#c9a05a}
.rc-btn.is-no{background:#fff;color:#8a2f22;border-color:#d79a8f}
.rc-btn:focus-visible,.rc-card textarea:focus-visible,.rc-pick a:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
.rc-pick{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(260px,1fr))}
.rc-pick section{padding:12px 14px;border:1px solid #e3e8ef;border-radius:12px;background:#fff}
.rc-pick h3{margin:0 0 8px;font-size:15px;color:#0f2a4a}
.rc-pick a{display:inline-block;margin:0 4px 4px 0;padding:4px 10px;border-radius:999px;border:1px solid #c9d3e0;color:#14365a;text-decoration:none;font:600 13px Arial,sans-serif}
.rc-done{text-align:center;padding:30px 10px}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<?php cvc_render_breadcrumbs( $crumbs ); ?>
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · PHẦN CHUYÊN MÔN</p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p>Đề thi viết hay hỏi "trình bày yêu cầu cần đạt của nội dung…". Thẻ ôn luyện đúng việc đó: nhìn tên nội dung, tự nhớ lại, rồi lật thẻ xem nguyên văn chương trình. Thẻ chưa nhớ sẽ quay lại sau 1 ngày, thẻ đã nhớ giãn dần 3 → 7 → 14 → 30 ngày.</p>
		</header>

		<?php if ( $d && $cards ) : ?>
			<div class="rc-wrap">
				<div class="rc-bar"><span data-rc-count></span><span><?php echo $token ? 'Tiến độ lưu vào tài khoản · thẻ đến hạn hiện ở Ôn hôm nay' : 'Tiến độ lưu trên trình duyệt này · <a href="' . esc_url( cvc_login_url( home_url( add_query_arg( array() ) ) ) ) . '">đăng nhập</a> để lưu vào tài khoản'; // phpcs:ignore WordPress.Security.EscapeOutput ?></span></div>
				<div class="rc-stage" data-rc-card aria-live="polite"></div>
				<p class="es-muted">Cấu trúc nội dung dựng lại từ văn bản chương trình; tên nội dung và từng yêu cầu đã đối chiếu nguyên văn. Xem <a href="<?php echo esc_url( cvc_gr_url( $subj, $grade ) ); ?>">toàn văn yêu cầu cần đạt <?php echo esc_html( $d['label'] . ' lớp ' . $grade ); ?></a>.</p>
			</div>
			<script>
			(function(){
				var CARDS=<?php echo wp_json_encode( $cards ); ?>,SRV=<?php echo $token ? 'true' : 'false'; ?>,AJAX='<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',NONCE='<?php echo esc_js( wp_create_nonce( 'cvc_recall' ) ); ?>',KEY='cvc_recall_v1',IV=[1,3,7,14,30];
				var el=document.querySelector('[data-rc-card]'),cnt=document.querySelector('[data-rc-count]'),RM=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
				function today(){var d=new Date();return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2);}
				function addDays(n){var d=new Date();d.setDate(d.getDate()+n);return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2);}
				var local={};if(!SRV){try{local=JSON.parse(localStorage.getItem(KEY)||'{}')||{};}catch(e){}CARDS.forEach(function(c){var p=local[c.id];if(p){c.box=p.box;c.due=p.due;}});}
				var t=today(),due=CARDS.filter(function(c){return c.box!==null&&c.box!==undefined&&c.due&&c.due<=t;}),fresh=CARDS.filter(function(c){return c.box===null||c.box===undefined;});
				var queue=due.concat(fresh.slice(0,Math.max(0,10-due.length))),i=0,stat={nho:0,mot_phan:0,quen:0};
				var later=CARDS.length-due.length-fresh.length;
				function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
				function show(){
					if(i>=queue.length){cnt.textContent='';el.innerHTML='<div class="rc-card rc-done"><h2>Xong lượt ôn hôm nay</h2><p>Nhớ hết '+stat.nho+' · một phần '+stat.mot_phan+' · chưa nhớ '+stat.quen+'.</p><p>'+(fresh.length>queue.length-due.length?'Còn '+(fresh.length-(queue.length-due.length))+' thẻ mới – ôn tiếp ngày mai hoặc <a href="#" data-rc-more>ôn thêm 10 thẻ</a>. ':'')+(later>0?later+' thẻ chưa đến hạn.':'')+'</p></div>';var m=el.querySelector('[data-rc-more]');if(m){m.addEventListener('click',function(e){e.preventDefault();var used=queue.length-due.length;queue=queue.concat(fresh.slice(used,used+10));show();});}return;}
					var c=queue[i];cnt.textContent='Thẻ '+(i+1)+'/'+queue.length+(c.box!=null?' · ôn lại':' · thẻ mới');
					var head=(c.strand?'<span class="rc-strand">'+esc(c.strand)+'</span>':'')+'<h2 class="rc-topic">'+esc(c.topic)+'</h2>';
					el.classList.remove('is-out');el.classList.remove('is-in');void el.offsetWidth;el.classList.add('is-in');el.innerHTML='<div class="rc-flip"><div class="rc-card rc-face rc-front">'+head+'<p class="rc-hint">Có '+c.reqs.length+' yêu cầu cần đạt. Tự nhớ lại (nói thầm hoặc ghi nhanh) trước khi lật.</p><label class="screen-reader-text" for="rc-note">Ghi nhanh</label><textarea id="rc-note" placeholder="Ghi nhanh những gì bạn nhớ (không bắt buộc)…"></textarea><div class="rc-acts"><button type="button" class="rc-btn" data-rc-flip>Lật thẻ <span class="rc-turn" aria-hidden="true">↻</span></button></div></div>'
						+'<div class="rc-card rc-face rc-backface" inert aria-hidden="true">'+head+'<div class="rc-back"><ol>'+c.reqs.map(function(r){return '<li>'+esc(r)+'</li>';}).join('')+'</ol></div><div class="rc-mine" data-rc-mine hidden></div><p class="rc-hint">So với nguyên văn, bạn nhớ được bao nhiêu?</p><div class="rc-acts"><button type="button" class="rc-btn is-ok" data-r="nho">Nhớ hết</button><button type="button" class="rc-btn is-mid" data-r="mot_phan">Nhớ một phần</button><button type="button" class="rc-btn is-no" data-r="quen">Chưa nhớ</button></div></div></div>';
					var fl=el.querySelector('.rc-flip'),fr=fl.querySelector('.rc-front'),bk=fl.querySelector('.rc-backface');
					el.addEventListener('animationend',function(){el.classList.remove('is-in');},{once:true});
					fl.querySelector('[data-rc-flip]').addEventListener('click',function(){var note=fr.querySelector('textarea').value.trim(),mine=bk.querySelector('[data-rc-mine]');
						if(note){mine.innerHTML='<b>Bạn ghi:</b> '+esc(note);mine.hidden=false;}
						fl.classList.add('is-flipped');fr.setAttribute('inert','');fr.setAttribute('aria-hidden','true');bk.removeAttribute('inert');bk.removeAttribute('aria-hidden');
						setTimeout(function(){var f1=bk.querySelector('[data-r]');if(f1)f1.focus({preventScroll:true});},RM?0:650);});
					bk.querySelectorAll('[data-r]').forEach(function(b){b.addEventListener('click',function(){var r=b.getAttribute('data-r');bk.querySelectorAll('[data-r]').forEach(function(x){x.disabled=true;});
						if(RM){rate(c,r);return;}el.classList.add('is-out');setTimeout(function(){rate(c,r);},220);});});
				}
				function rate(c,r){stat[r]++;var box=c.box||0;box=r==='nho'?Math.min(5,box+1):(r==='quen'?0:box);var dueOn=r==='nho'?(box>=5?null:addDays(IV[box-1]||1)):addDays(1);c.box=box;c.due=dueOn;
					if(SRV){var fd=new FormData();fd.append('action','cvc_recall_review');fd.append('nonce',NONCE);fd.append('topic_id',c.id);fd.append('result',r);fetch(AJAX,{method:'POST',body:fd,credentials:'same-origin'}).catch(function(){});}
					else{local[c.id]={box:box,due:dueOn};try{localStorage.setItem(KEY,JSON.stringify(local));}catch(e){}}
					i++;show();}
				show();
			})();
			</script>
		<?php elseif ( $d ) : ?>
			<section class="pds-box"><p>Môn/lớp này chưa có thẻ ôn (cấu trúc nội dung chưa qua bước đối chiếu nguyên văn). Bạn vẫn có thể <a href="<?php echo esc_url( cvc_gr_url( $subj, $grade ) ); ?>">đọc toàn văn yêu cầu cần đạt</a>.</p></section>
		<?php endif; ?>

		<?php if ( ! $d && $token ) : $dr = ( new CVC_Api_Client( null, 10 ) )->get( '/api/recall/due', array(), $token ); $due = ! empty( $dr['ok'] ) ? (array) ( $dr['data']['data'] ?? array() ) : array(); ?>
			<?php if ( ! empty( $due['groups'] ) ) : ?>
				<section class="pds-box"><h2>Thẻ đến hạn ôn lại</h2><ul><?php foreach ( (array) $due['groups'] as $g ) : ?><li><a href="<?php echo esc_url( cvc_recall_url( (string) $g['subject'], (int) $g['grade'] ) ); ?>"><?php echo esc_html( (string) $g['label'] . ' lớp ' . (int) $g['grade'] ); ?></a> – <?php echo (int) $g['count']; ?> thẻ</li><?php endforeach; ?></ul></section>
			<?php elseif ( ! empty( $due['stats']['started'] ) ) : ?>
				<section class="pds-box"><p>Hôm nay chưa có thẻ nào đến hạn. Bạn đã ôn <?php echo (int) $due['stats']['started']; ?> thẻ, thuộc <?php echo (int) $due['stats']['mastered']; ?>. Có thể mở thêm môn, lớp mới bên dưới.</p></section>
			<?php endif; ?>
		<?php endif; ?>
		<section class="pds-box">
			<h2><?php echo $d ? 'Chọn môn, lớp khác' : 'Chọn môn và lớp'; ?></h2>
			<div class="rc-pick">
				<?php foreach ( $subjects as $s ) : $gs = (array) ( $avail[ (string) $s['slug'] ] ?? array() ); if ( ! $gs ) { continue; } ?>
					<section><h3><?php echo esc_html( implode( ' / ', array_unique( array_values( (array) ( $s['labels'] ?? array() ) ) ) ) ); ?></h3><?php foreach ( $gs as $g ) : ?><a href="<?php echo esc_url( cvc_recall_url( (string) $s['slug'], (int) $g ) ); ?>">Lớp <?php echo (int) $g; ?></a><?php endforeach; ?></section>
				<?php endforeach; ?>
			</div>
		</section>
	</div>
</main>
<?php
get_footer();
