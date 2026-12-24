<?php
/**
 * /phong-thi-viet/{đề}/ (giới thiệu + vào phòng) và /phong-thi-viet/bai/{id}/ (làm bài / kết quả) – 22/12/2026, PR3.
 * Thi viết trọn đề đúng thời gian của đề cương (VD 180 phút / 100 điểm); nộp bài → chấm từng câu theo hướng dẫn chấm (PR2).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

nocache_headers();
do_action( 'litespeed_control_set_nocache', 'cvc: phòng thi viết cá nhân' );
cvc_seo_set_noindex();

$exam_id = (int) get_query_var( 'cvc_ee_id' );
$slug    = sanitize_title( (string) get_query_var( 'cvc_essay_slug' ) );
$token   = cvc_is_logged_in() ? cvc_auth_token() : null;
$ex      = null;
$set     = null;
if ( $exam_id > 0 && $token ) {
	$r  = ( new CVC_Api_Client( null, 25 ) )->get( '/api/essay-exams/' . $exam_id, array(), $token );
	$ex = ! empty( $r['ok'] ) ? (array) ( $r['data']['data'] ?? array() ) : null;
}
if ( '' !== $slug ) {
	$r   = cvc_ci_api( '/api/essay-sets/' . $slug, array(), null, 15, 600 );
	$set = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? (array) $r['data']['data'] : null;
}
// 24/12/2026: trang bài thi cần dữ liệu đề (đầu tờ đề giống đề thật).
if ( ! $set && $ex && 'in_progress' === ( $ex['status'] ?? '' ) && '' !== (string) ( $ex['set']['slug'] ?? '' ) ) {
	$r   = cvc_ci_api( '/api/essay-sets/' . sanitize_title( (string) $ex['set']['slug'] ), array(), null, 15, 600 );
	$set = ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ? (array) $r['data']['data'] : null;
}
// 22/12/2026: lượt vào phòng thi hôm nay — báo trước thay vì để thí sinh bấm rồi mới bị chặn.
// 23/12/2026: lưới "Đề số 1…N" của vị trí (trạng thái từng đề với người dùng + khóa thu phí essay_exam).
$ee_quota = null;
$ee_pos   = null;
if ( $exam_id <= 0 && $set && $token ) {
	$r = ( new CVC_Api_Client( null, 15 ) )->get( '/api/essay-exams/position/' . (int) $set['id'], array(), $token );
	if ( ! empty( $r['ok'] ) && is_array( $r['data']['data'] ?? null ) ) {
		$ee_pos = (array) $r['data']['data'];
		$cur    = array();
		foreach ( (array) ( $ee_pos['items'] ?? array() ) as $it ) {
			if ( (int) ( $it['id'] ?? 0 ) === (int) $set['id'] ) {
				$cur = (array) $it;
			}
		}
		$q        = (array) ( $ee_pos['quota'] ?? array() );
		$ee_quota = array(
			'per_day'   => (int) ( $q['per_day'] ?? 1 ),
			'started'   => (int) ( $q['started_today'] ?? 0 ),
			'unlimited' => ! empty( $q['unlimited'] ),
			'can_start' => ! empty( $q['can_start'] ),
			'resume'    => ! empty( $cur['resume'] ) ? (int) $cur['resume'] : null,
			'done'      => ! empty( $cur['best'] ) ? array( 'score' => $cur['best']['score'], 'max' => $cur['best']['max'] ) : ( 'done' === ( $cur['state'] ?? '' ) ? array( 'score' => null, 'max' => null ) : null ),
			'locked'    => ! empty( $cur['locked'] ),
		);
	}
}
$self  = $exam_id > 0 ? cvc_ee_url( '', $exam_id ) : cvc_ee_url( $slug );
$title = $ex ? ( 'in_progress' === $ex['status'] ? 'Phòng thi viết: ' : 'Kết quả thi viết: ' ) . (string) $ex['set']['title'] : ( $set ? 'Phòng thi viết: ' . (string) ( $set['seo_title'] ?? $set['title'] ) : 'Phòng thi viết' );
cvc_seo_set_title( $title );
get_header();
cvc_tc_styles();
?>
<style>
.ee-top{position:sticky;top:env(safe-area-inset-top,0px);z-index:20;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;padding:10px 14px;margin-bottom:12px;border:1px solid #e3d6b8;border-radius:12px;background:#fffdf8;box-shadow:0 4px 14px rgba(15,42,74,.08)}
.ee-clock{font:700 22px/1 Arial,sans-serif;color:#0f2a4a;font-variant-numeric:tabular-nums}
.ee-clock.is-late{color:#9b1c1c}
.ee-q{border-top:1px solid #efe6d2;padding:14px 0}
.eg-q{padding:12px 14px;border-left:4px solid #c9a05a;background:#fbf7ee;border-radius:0 10px 10px 0;font-size:16.5px;line-height:1.6}
.ee-mat{margin:0 0 10px;padding:10px 12px;border:1px solid #b9c4d1;border-left:3px solid #14365a;background:#f8fafc;border-radius:6px;font:16px/1.6 Georgia,serif}
.ee-q textarea{width:100%;min-height:300px;padding:12px;border:1px solid #cfd9e3;border-radius:12px;font:16.5px/1.65 Georgia,serif;resize:vertical;box-sizing:border-box}
.ee-q textarea:focus{outline:2px solid #c9a05a;border-color:#c9a05a}
.ee-btn{padding:11px 18px;border-radius:10px;border:1px solid #14365a;background:#14365a;color:#fff;font:700 15px Arial,sans-serif;cursor:pointer;text-decoration:none;display:inline-block}
.ee-retake{background:#eef1f6;color:#33465c}
.ee-quota{background:#fff6e5;border:1px solid #ecd3a0;color:#6b4a12;border-radius:10px;padding:10px 13px;margin:0 0 10px}
.ee-btn.is-warn{background:#9b1c1c;border-color:#9b1c1c}
.ee-btn:focus-visible{outline:2px solid #c9a05a;outline-offset:2px}
.ee-total{display:flex;gap:12px;align-items:baseline;flex-wrap:wrap}.ee-total b{font-size:44px;color:#0f2a4a;font-variant-numeric:tabular-nums}
.ee-pass{display:inline-block;padding:4px 12px;border-radius:999px;font:700 14px Arial,sans-serif}.ee-pass.ok{background:#e6f4ea;color:#1e6b34}.ee-pass.no{background:#fde8e8;color:#9b1c1c}
.ee-table td,.ee-table th{font-variant-numeric:tabular-nums}
</style>
<main id="main" class="pds tc">
	<div class="pds-wrap">
		<header class="tc-head">
			<p class="pds-eyebrow">ÔN THI VIẾT GIÁO VIÊN · PHÒNG THI TRỌN ĐỀ</p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p>Làm trọn đề đúng thời gian như thi thật, nộp bài để nhận điểm từng câu theo hướng dẫn chấm. Điểm chỉ để tự luyện, không phải điểm thi chính thức.</p>
		</header>

		<?php if ( ! $token ) : ?>
			<section class="pds-box"><h2>Đăng nhập để vào phòng thi</h2><p>Bài làm được lưu liên tục trong lúc thi; sau khi nộp bạn nhận điểm từng câu và gợi ý viết lại.</p><p><a class="ee-btn" href="<?php echo esc_url( cvc_login_url( $self ) ); ?>">Đăng nhập</a></p></section>

		<?php elseif ( $exam_id > 0 && ! $ex ) : ?>
			<section class="pds-box"><h2>Không tìm thấy bài thi</h2><p>Bài thi không tồn tại hoặc thuộc tài khoản khác.</p></section>

		<?php elseif ( $exam_id <= 0 ) : ?>
			<?php if ( ! $set ) : ?>
				<section class="pds-box"><h2>Không tìm thấy đề</h2><p><a href="<?php echo esc_url( cvc_tc_url() ); ?>">Xem kho ôn thi viết</a></p></section>
			<?php else : ?>
				<?php $n_q = array_sum( array_map( static fn ( $p ) => count( (array) ( $p['questions'] ?? array() ) ), (array) $set['parts'] ) ); $tot = array_sum( array_map( static fn ( $p ) => (float) ( $p['points'] ?? 0 ), (array) $set['parts'] ) ); ?>
				<?php if ( $ee_pos && count( (array) ( $ee_pos['items'] ?? array() ) ) > 1 ) : ?>
					<?php $pw = (array) ( $ee_pos['paywall'] ?? array() ); ?>
					<section class="pds-box ee-pick" aria-labelledby="ee-pick-h">
						<h2 id="ee-pick-h">Chọn đề – <?php echo esc_html( (string) ( $ee_pos['position']['label'] ?? '' ) ); ?></h2>
						<p class="es-muted"><?php echo (int) count( (array) $ee_pos['items'] ); ?> đề cùng cấu trúc kỳ thi, mỗi đề một bộ câu khác nhau. Làm lần lượt để phủ hết đề cương.
							<?php if ( ! empty( $pw['active'] ) && empty( $pw['unlocked'] ) ) : ?>
								Bạn được làm miễn phí <b><?php echo (int) $pw['free']; ?> đề</b> (đã dùng <?php echo (int) min( (int) $pw['used'], (int) $pw['free'] ); ?>); đề đã làm luôn làm lại được.
							<?php endif; ?>
						</p>
						<ol class="ee-grid">
							<?php foreach ( (array) $ee_pos['items'] as $it ) : ?>
								<?php
								$is_cur = (int) $it['id'] === (int) $set['id'];
								$st     = (string) ( $it['state'] ?? 'new' );
								if ( ! empty( $it['locked'] ) ) {
									$txt = '🔒 Cần gói';
									$cls = 'is-locked';
								} elseif ( 'in_progress' === $st ) {
									$txt = 'Đang làm';
									$cls = 'is-open';
								} elseif ( 'done' === $st ) {
									$txt = ! empty( $it['best'] ) ? 'Đã làm · ' . rtrim( rtrim( number_format( (float) $it['best']['score'], 2, ',', '' ), '0' ), ',' ) . '/' . (int) $it['best']['max'] : 'Đã làm';
									$cls = 'is-done';
								} else {
									$txt = 'Chưa làm';
									$cls = 'is-new';
								}
								?>
								<li><a class="ee-cell <?php echo esc_attr( $cls . ( $is_cur ? ' is-cur' : '' ) ); ?>" href="<?php echo esc_url( cvc_ee_url( (string) $it['slug'] ) ); ?>"<?php echo $is_cur ? ' aria-current="page"' : ''; ?>><b>Đề số <?php echo (int) $it['number']; ?></b><span><?php echo esc_html( $txt ); ?></span></a><?php if ( function_exists( 'cvc_essay_set_url' ) ) : // 24/12/2026 ?><a class="ee-pv" href="<?php echo esc_url( cvc_essay_set_url( (string) $it['slug'] ) . '#xem-de' ); ?>">Xem tờ đề</a><?php endif; ?></li>
							<?php endforeach; ?>
						</ol>
					</section>
					<style>
					.ee-grid{list-style:none;margin:10px 0 0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:8px}
					.ee-cell{display:flex;flex-direction:column;gap:2px;padding:10px 12px;border:1px solid #d8dfe8;border-radius:10px;background:#fff;color:#14365a;text-decoration:none;min-height:56px}
					.ee-cell b{font-size:15.5px}.ee-cell span{font-size:13.5px;color:#55657a;font-variant-numeric:tabular-nums}
					.ee-cell.is-done{background:#eef7f0;border-color:#b9dcc2}.ee-cell.is-done span{color:#1e6b34}
					.ee-cell.is-open{background:#fff6e5;border-color:#ecd3a0}.ee-cell.is-open span{color:#6b4a12}
					.ee-cell.is-locked{background:#f4f5f7;color:#6b7686}
					.ee-pv{display:inline-block;margin:4px 0 0 4px;font-size:13px;color:#14365a}
					.ee-cell.is-cur{outline:2px solid #c9a05a;outline-offset:1px;border-color:#c9a05a}
					.ee-cell:hover,.ee-cell:focus-visible{border-color:#14365a;outline:2px solid #c9a05a;outline-offset:1px}
					</style>
				<?php endif; ?>
				<section class="pds-box">
					<h2>Trước khi vào phòng thi</h2>
					<ul>
						<li>Đề gồm <?php echo (int) $n_q; ?> câu, <?php echo esc_html( cvc_essay_pts( $tot ) ); ?>: <?php echo esc_html( implode( '; ', array_map( static fn ( $p ) => 'Phần ' . $p['part'] . ' ' . mb_strtolower( (string) $p['name'] ) . ' ' . cvc_essay_pts( $p['points'] ), (array) $set['parts'] ) ) ); ?>.</li>
						<li>Thời gian làm bài theo đề cương<?php echo ! empty( $set['blueprint']['minutes'] ) ? ' (' . (int) $set['blueprint']['minutes'] . ' phút)' : ' (thường 180 phút)'; ?>. Đồng hồ bắt đầu khi bấm "Vào phòng thi". Xem cách chia thời gian bên dưới.</li>
						<li>Phần III (tình huống sư phạm) được bốc ngẫu nhiên mỗi lần vào phòng, ưu tiên câu bạn chưa làm — không học thuộc trước được.</li>
						<li>Bài được lưu tự động; lỡ đóng trình duyệt vẫn quay lại làm tiếp được.</li>
						<li>Câu bỏ trống hoặc quá ngắn được 0 điểm. Mỗi ngày vào phòng thi <?php echo (int) ( $ee_quota['per_day'] ?? 1 ); ?> lần.</li>
						<li>Không mở dàn ý trong lúc thi để kết quả phản ánh đúng sức mình.</li>
					</ul>
					<?php if ( $ee_quota && $ee_quota['done'] && ! $ee_quota['resume'] ) : ?>
						<p class="ee-quota" role="status"><b>Bạn đã làm đề này<?php echo null !== ( $ee_quota['done']['score'] ?? null ) ? esc_html( ' (tốt nhất ' . cvc_essay_pts( $ee_quota['done']['score'] ) . '/' . cvc_essay_pts( $ee_quota['done']['max'] ) . ')' ) : ''; ?>.</b> Nên chọn một đề chưa làm ở trên. Nếu làm lại đề này, Phần I, II giống lần trước, Phần III đổi sang tình huống mới và điểm được ghi là <b>làm lại</b> (không tính là bài tốt nhất trong lộ trình, vì bạn đã biết trước một phần đề).</p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cvc_ee_start"><input type="hidden" name="de" value="<?php echo esc_attr( $slug ); ?>"><input type="hidden" name="set_id" value="<?php echo (int) $set['id']; ?>"><input type="hidden" name="exact" value="1"><input type="hidden" name="rid" value="<?php echo (int) ( $ee_pos['position']['recruitment_id'] ?? ( $set['recruitment']['id'] ?? 0 ) ); ?>"><input type="hidden" name="vt" value="<?php echo esc_attr( (string) ( $set['target_code'] ?? '' ) ); ?>">
						<?php wp_nonce_field( 'cvc_ee_start', 'cvc_ee_nonce' ); ?>
						<?php if ( $ee_quota && $ee_quota['resume'] ) : ?>
							<a class="ee-btn" href="<?php echo esc_url( cvc_ee_url( '', (int) $ee_quota['resume'] ) ); ?>">Tiếp tục bài đang làm</a>
						<?php elseif ( $ee_quota && ! empty( $ee_quota['locked'] ) ) : ?>
							<p class="ee-quota" role="status"><b>Bạn đã làm hết số đề miễn phí trong phòng thi.</b> Mua gói tháng để làm tiếp đề này và các đề còn lại; đề đã làm vẫn làm lại được miễn phí, trang đề có dàn ý vẫn xem miễn phí.</p>
							<a class="ee-btn" href="<?php echo esc_url( function_exists( 'cvc_paywall_url' ) ? cvc_paywall_url( 'essay_exam', $self, 0, (int) ( $ee_pos['position']['recruitment_id'] ?? ( $set['recruitment']['id'] ?? 0 ) ), (string) ( $set['target_code'] ?? '' ) ) : home_url( '/goi-on-thi/' ) ); ?>">Xem gói ôn thi</a>
						<?php elseif ( $ee_quota && ! $ee_quota['can_start'] ) : ?>
							<p class="ee-quota" role="status"><b>Hôm nay bạn đã dùng <?php echo (int) $ee_quota['started']; ?>/<?php echo (int) $ee_quota['per_day']; ?> lượt vào phòng thi.</b> Lượt mới mở lúc 0h. Trong lúc chờ, hãy luyện từng câu của đề này — mỗi câu vẫn được chấm điểm và gợi ý viết lại.</p>
							<a class="ee-btn" href="<?php echo esc_url( cvc_essay_set_url( $slug ) ); ?>">Luyện từng câu của đề</a>
						<?php else : ?>
							<button type="submit" class="ee-btn">Vào phòng thi – bắt đầu tính giờ</button>
							<?php if ( $ee_quota && ! $ee_quota['unlimited'] ) : ?><span class="es-muted">Còn <?php echo max( 0, (int) $ee_quota['per_day'] - (int) $ee_quota['started'] ); ?>/<?php echo (int) $ee_quota['per_day']; ?> lượt hôm nay</span><?php endif; ?>
							<a class="pds-link" href="<?php echo esc_url( cvc_essay_set_url( $slug ) ); ?>">Quay lại đề</a>
						<?php endif; ?>
					</form>
				</section>
				<?php cvc_essay_time_block( (int) ( $set['blueprint']['minutes'] ?? 0 ), (array) $set['parts'] ); // 22/12/2026 PR6 ?>
			<?php endif; ?>

		<?php elseif ( 'in_progress' === $ex['status'] ) : ?>
			<?php $parts = array(); foreach ( (array) $ex['questions'] as $q ) { $parts[ $q['part'] ][] = $q; } ?>
			<form id="ee-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-exam="<?php echo (int) $ex['id']; ?>" data-deadline="<?php echo esc_attr( (string) $ex['deadline'] ); ?>" data-now="<?php echo esc_attr( (string) $ex['now'] ); ?>" data-save-nonce="<?php echo esc_attr( wp_create_nonce( 'cvc_ee_save_' . (int) $ex['id'] ) ); ?>">
				<input type="hidden" name="action" value="cvc_ee_submit"><input type="hidden" name="exam_id" value="<?php echo (int) $ex['id']; ?>">
				<?php wp_nonce_field( 'cvc_ee_submit_' . (int) $ex['id'], 'cvc_ee_nonce' ); ?>
				<div class="ee-top" role="region" aria-label="Thời gian làm bài">
					<span>Còn lại: <b class="ee-clock" data-ee-clock>--:--:--</b></span>
					<span class="es-muted" data-ee-saved aria-live="polite">Bài được lưu tự động</span>
					<span><?php if ( $set && function_exists( 'cvc_essay_paper_viewer' ) ) : // 24/12/2026 ?><button type="button" class="ee-btn ee-btn-ghost" data-cvp-open>📄 Xem tờ đề</button> <?php endif; ?><button type="button" class="ee-btn" data-ee-submit>Nộp bài</button></span>
				</div>
				<?php if ( $set && function_exists( 'cvc_essay_paper_viewer' ) ) : ?>
					<?php echo cvc_essay_paper_viewer( $set, '', false, (array) $ex['questions'], false ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<style>.ee-btn-ghost{background:#fff!important;color:#14365a!important;border:1px solid #14365a}</style>
				<?php endif; ?>
				<?php foreach ( $parts as $pk => $qs ) : ?>
					<section class="pds-box">
						<h2>Phần <?php echo esc_html( (string) $pk ); ?>. <?php echo esc_html( (string) $qs[0]['part_name'] ); ?></h2>
						<?php foreach ( $qs as $q ) : ?>
							<div class="ee-q">
								<p class="eg-q" style="margin:0 0 8px"><b><?php echo esc_html( (string) $q['label'] . ' (' . cvc_essay_pts( $q['points'] ) . ').' ); ?></b> <?php echo nl2br( esc_html( cvc_essay_math( (string) ( '' !== (string) ( $q['material'] ?? '' ) ? $q['stem'] : $q['question'] ) ) ) ); ?></p>
								<?php if ( '' !== (string) ( $q['material'] ?? '' ) ) : // 24/12/2026: ngữ liệu trong khung như đề thật ?>
									<div class="ee-mat"><?php echo nl2br( esc_html( cvc_essay_math( (string) $q['material'] ) ) ); ?><?php if ( '' !== (string) ( $q['material_source'] ?? '' ) ) : ?><br><i><?php echo esc_html( (string) $q['material_source'] ); ?></i><?php endif; ?></div>
								<?php endif; ?>
								<label class="screen-reader-text" for="ee-a-<?php echo (int) $q['id']; ?>">Bài làm <?php echo esc_html( (string) $q['label'] ); ?></label>
								<textarea id="ee-a-<?php echo (int) $q['id']; ?>" name="answers[<?php echo (int) $q['id']; ?>]" maxlength="15000" data-ee-a="<?php echo (int) $q['id']; ?>"><?php echo esc_textarea( (string) $q['answer'] ); ?></textarea>
								<small class="es-muted"><span data-ee-w="<?php echo (int) $q['id']; ?>">0</span> từ · gợi ý khoảng <?php echo (int) cvc_eg_minutes( (float) $q['points'] ); ?> phút</small>
							</div>
						<?php endforeach; ?>
					</section>
				<?php endforeach; ?>
				<section class="pds-box"><button type="button" class="ee-btn" data-ee-submit>Nộp bài và nhận điểm</button> <span class="es-muted" data-ee-confirm role="status"></span></section>
			</form>
			<script>
			(function(){var f=document.getElementById('ee-form');if(!f)return;var id=f.getAttribute('data-exam'),key='cvc_ee_'+id,dl=Date.parse(f.getAttribute('data-deadline')),skew=Date.now()-Date.parse(f.getAttribute('data-now'));
			var tas=f.querySelectorAll('[data-ee-a]'),clock=f.querySelector('[data-ee-clock]'),saved=f.querySelector('[data-ee-saved]'),dirty=false;
			try{var d=JSON.parse(localStorage.getItem(key)||'{}');tas.forEach(function(t){var k=t.getAttribute('data-ee-a');if(d[k]&&d[k].length>t.value.length){t.value=d[k];}});}catch(e){}
			function words(t){var n=(t.value.trim().match(/\S+/g)||[]).length;var w=f.querySelector('[data-ee-w="'+t.getAttribute('data-ee-a')+'"]');if(w)w.textContent=n;}
			function local(){var o={};tas.forEach(function(t){o[t.getAttribute('data-ee-a')]=t.value;});try{localStorage.setItem(key,JSON.stringify(o));}catch(e){}}
			tas.forEach(function(t){words(t);t.addEventListener('input',function(){words(t);local();dirty=true;});});
			function save(){if(!dirty)return;dirty=false;var fd=new FormData();fd.append('action','cvc_ee_save');fd.append('exam_id',id);fd.append('nonce',f.getAttribute('data-save-nonce'));tas.forEach(function(t){fd.append('answers['+t.getAttribute('data-ee-a')+']',t.value);});
			fetch('<?php echo esc_url_raw( admin_url( 'admin-ajax.php' ) ); ?>',{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){saved.textContent=j&&j.success?('Đã lưu lúc '+j.data.saved_at):((j&&j.data&&j.data.message)||'Chưa lưu được – bản nháp vẫn trên máy');if(!(j&&j.success))dirty=true;}).catch(function(){saved.textContent='Mất kết nối – bản nháp vẫn trên máy';dirty=true;});}
			setInterval(save,30000);
			function tick(){var s=Math.round((dl-(Date.now()-skew))/1000),late=s<0,a=Math.abs(s);clock.textContent=(late?'+':'')+Math.floor(a/3600)+':'+('0'+Math.floor(a%3600/60)).slice(-2)+':'+('0'+a%60).slice(-2);clock.classList.toggle('is-late',late);if(late)clock.title='Đã quá giờ – vẫn nộp được nhưng kết quả ghi quá giờ';}
			tick();setInterval(tick,1000);
			var armed=false;f.querySelectorAll('[data-ee-submit]').forEach(function(b){b.addEventListener('click',function(){var c=f.querySelector('[data-ee-confirm]');if(!armed){armed=true;f.querySelectorAll('[data-ee-submit]').forEach(function(x){x.textContent='Bấm lần nữa để nộp';x.classList.add('is-warn');});if(c)c.textContent='Sau khi nộp sẽ không sửa được bài.';b.scrollIntoView({block:'center'});return;}save();f.submit();});});})();
			</script>

		<?php elseif ( 'submitted' === $ex['status'] ) : ?>
			<script>try{localStorage.removeItem('cvc_ee_<?php echo (int) $ex['id']; ?>');}catch(e){}</script>
			<section class="pds-box" aria-live="polite"><div class="eg-wait"><span class="eg-spin" aria-hidden="true"></span><b>Đã nộp bài – đang chấm từng câu…</b></div><p class="es-muted">Thường mất 1–3 phút cho cả đề. Trang tự cập nhật khi có kết quả.</p></section>
			<script>(function(){var n=0;function t(){n++;fetch('<?php echo esc_url_raw( admin_url( 'admin-ajax.php' ) ); ?>?action=cvc_ee_status&id=<?php echo (int) $ex['id']; ?>',{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){var s=j&&j.data&&j.data.status;if(s==='graded'){location.reload();}else if(n<60){setTimeout(t,6000);}}).catch(function(){if(n<60)setTimeout(t,8000);});}setTimeout(t,8000);})();</script>
			<style>.eg-wait{display:flex;gap:10px;align-items:center}@media (prefers-reduced-motion:no-preference){.eg-spin{width:18px;height:18px;border:3px solid #e3d6b8;border-top-color:#14365a;border-radius:50%;animation:egs 1s linear infinite}@keyframes egs{to{transform:rotate(360deg)}}}</style>

		<?php else : ?>
			<script>try{localStorage.removeItem('cvc_ee_<?php echo (int) $ex['id']; ?>');}catch(e){}</script>
			<?php $pass = (float) $ex['score'] >= (float) $ex['pass_score']; ?>
			<div class="tc-cols">
				<div>
					<section class="pds-box">
						<div class="ee-total"><b><?php echo esc_html( cvc_essay_pts( $ex['score'] ) ); ?></b><span>/ <?php echo esc_html( cvc_essay_pts( $ex['max'] ) ); ?></span>
							<span class="ee-pass <?php echo $pass ? 'ok' : 'no'; ?>"><?php echo $pass ? 'Trên ngưỡng 50 điểm' : 'Dưới ngưỡng 50 điểm'; ?></span><?php if ( ! empty( $ex['is_retake'] ) ) : ?> <span class="ee-pass ee-retake">Làm lại</span><?php endif; ?></div>
						<?php if ( ! empty( $ex['is_retake'] ) ) : ?><p class="es-muted">Bạn đã làm đề này trước đó nên điểm lần này không tính là bài tốt nhất trong lộ trình.</p><?php endif; ?>
						<?php if ( '' !== (string) $ex['pass_rule'] ) : ?><p class="es-muted">Quy định của kỳ thi: <?php echo esc_html( (string) $ex['pass_rule'] ); ?></p><?php endif; ?>
						<p>Thời gian làm bài: <?php echo (int) $ex['minutes_used']; ?>/<?php echo (int) $ex['minutes']; ?> phút<?php echo ! empty( $ex['overtime'] ) ? ' – <b>quá giờ</b>, khi thi thật phần quá giờ không được tính.' : '.'; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					</section>
					<section class="pds-box">
						<h2>Điểm theo phần</h2>
						<div class="tc-table-wrap"><table class="tc-table ee-table"><tr><th>Phần</th><th>Điểm</th></tr>
							<?php foreach ( (array) $ex['parts'] as $pk => $p ) : ?><tr><td>Phần <?php echo esc_html( (string) $pk . '. ' . (string) $p['name'] ); ?></td><td><?php echo esc_html( cvc_essay_pts( $p['score'] ) . ' / ' . cvc_essay_pts( $p['max'] ) ); ?></td></tr><?php endforeach; ?>
						</table></div>
					</section>
					<section class="pds-box">
						<h2>Từng câu – xem nhận xét chi tiết</h2>
						<?php foreach ( (array) $ex['questions'] as $q ) : $s = $q['submission']; ?>
							<div class="ee-q">
								<p style="margin:0 0 4px"><b><?php echo esc_html( (string) $q['label'] ); ?></b> (Phần <?php echo esc_html( (string) $q['part'] ); ?>) – <?php echo $s && 'graded' === $s['status'] ? '<b>' . esc_html( cvc_essay_pts( $s['score'] ) . ' / ' . cvc_essay_pts( $q['points'] ) ) . '</b>' : esc_html( $s ? 'chưa chấm được' : 'bỏ trống – 0 điểm' ); ?></p>
								<p class="es-muted" style="margin:0 0 6px"><?php echo esc_html( mb_substr( (string) $q['question'], 0, 200 ) ); ?>…</p>
								<?php if ( $s && 'graded' === $s['status'] ) : ?><a class="pds-link" href="<?php echo esc_url( cvc_eg_url( (int) $s['id'] ) ); ?>">Xem chấm theo tiêu chí và cách viết lại ›</a><?php else : ?><a class="pds-link" href="<?php echo esc_url( cvc_eg_url( 0, (string) $ex['set']['slug'], (int) $q['id'] ) ); ?>">Luyện viết riêng câu này ›</a><?php endif; ?>
							</div>
						<?php endforeach; ?>
					</section>
				</div>
				<aside class="tc-side">
					<section class="pds-box"><h2>Ôn tiếp</h2><ul>
						<li><a href="<?php echo esc_url( cvc_essay_set_url( (string) $ex['set']['slug'] ) ); ?>">Xem dàn ý và biểu điểm của đề</a></li>
						<li><a href="<?php echo esc_url( cvc_gr_url() ); ?>">Yêu cầu cần đạt theo môn và lớp</a></li>
						<li><a href="<?php echo esc_url( cvc_tc_url() ); ?>">Tình huống sư phạm</a></li>
					</ul></section>
				</aside>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
