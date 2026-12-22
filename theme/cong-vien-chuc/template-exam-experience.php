<?php
/**
 * /kinh-nghiem-thi/ – Chia sẻ kinh nghiệm kỳ thi (14/12/2026, PR1). ?tin={id} chọn sẵn kỳ thi và văn bản của danh mục.
 * Tôn vinh trước, quyền lợi sau: phiếu được duyệt → tên lên bảng tôn vinh; đóng góp được ghi sổ để quy đổi khi thu phí.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cvc_xp_rid  = absint( $_GET['tin'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
$cvc_xp_opt  = cvc_xp_api( '/api/exam-experiences/options', $cvc_xp_rid ? array( 'recruitment_id' => $cvc_xp_rid ) : array(), 10 * MINUTE_IN_SECONDS );
$cvc_xp_rec  = (array) ( $cvc_xp_opt['recruitment'] ?? array() );
$cvc_xp_docs = (array) ( $cvc_xp_opt['documents'] ?? array() );
$cvc_xp_rcnt = cvc_xp_api( '/api/exam-experiences/recent', array( 'limit' => 12 ), 5 * MINUTE_IN_SECONDS );
$cvc_xp_in   = function_exists( 'cvc_is_logged_in' ) && cvc_is_logged_in();
$cvc_xp_self = $cvc_xp_rid ? cvc_xp_url( $cvc_xp_rid ) : home_url( '/kinh-nghiem-thi/' );
// PR2 (14/12/2026): ghi nhanh (?nhanh=1, từ email / thông báo nhắc lời hẹn), hủy lời hẹn từ email (?huy-hen=), lời hẹn của tôi.
$cvc_xp_fast = ! empty( $_GET['nhanh'] ); // phpcs:ignore WordPress.Security.NonceVerification
$cvc_xp_tok  = preg_replace( '/[^0-9a-f.]/', '', (string) wp_unslash( $_GET['huy-hen'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
$cvc_xp_me   = $cvc_xp_in ? cvc_xp_me() : array( 'experiences' => array(), 'pledges' => array() );
$cvc_xp_pl   = $cvc_xp_rid && $cvc_xp_in ? cvc_xp_my_pledge( $cvc_xp_rid ) : null;
$cvc_xp_pd   = $cvc_xp_pl && (string) $cvc_xp_pl['exam_date'] <= wp_date( 'Y-m-d' ) ? (string) $cvc_xp_pl['exam_date'] : '';
if ( $cvc_xp_fast || '' !== $cvc_xp_tok ) {
	do_action( 'litespeed_control_set_nocache', 'cvc: phiếu ghi nhanh / hủy lời hẹn' );
}

cvc_seo_set_title( ( $cvc_xp_rec ? 'Chia sẻ kỳ thi: ' . wp_trim_words( (string) $cvc_xp_rec['title'], 14, '…' ) : 'Chia sẻ kinh nghiệm kỳ thi công chức, viên chức' ) . ' | Công Viên Chức' );
cvc_seo_set_description( 'Bạn đã dự thi tuyển công chức, viên chức? Ghi lại chủ đề, câu hỏi bạn nhớ và kinh nghiệm để giúp người thi sau – tên bạn được ghi danh trên bảng tôn vinh của Công Viên Chức.' );
cvc_seo_set_canonical( home_url( '/kinh-nghiem-thi/' ) );
cvc_seo_add_breadcrumb_jsonld( array( array( 'label' => 'Trang chủ', 'url' => home_url( '/' ) ), array( 'label' => 'Kinh nghiệm kỳ thi' ) ) );

get_header();
cvc_honor_css();
?>
<main id="main" class="dz-main">
<div class="dz-wrap space-y-5 cvc-xp">
	<style>
	.xp-form{display:grid;gap:14px;background:#fff;border:1px solid #e3e8ee;border-radius:16px;padding:18px}
	.xp-form fieldset{border:0;margin:0;padding:0;display:grid;gap:8px}.xp-form legend{font-weight:800;font-size:16px;color:#14263b;margin-bottom:4px}
	.xp-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px}
	.xp-form label{display:grid;gap:4px;font-size:14px;color:#33404d}.xp-form input[type=text],.xp-form input[type=number],.xp-form input[type=date],.xp-form select,.xp-form textarea{width:100%;border:1px solid #cdd6df;border-radius:10px;padding:9px 10px;font-size:15px;background:#fff}
	.xp-chips{display:flex;flex-wrap:wrap;gap:6px}.xp-chip{display:inline-flex!important;grid-template-columns:none!important;align-items:center;gap:6px!important;border:1px solid #d8c89c;background:#fffaf0;border-radius:999px;padding:5px 10px;font-size:13.5px!important;cursor:pointer}.xp-chip input{margin:0}
	.xp-radios{display:flex;flex-wrap:wrap;gap:8px 14px}.xp-radios label{display:inline-flex;align-items:center;gap:6px}
	.xp-q{display:grid;gap:6px;border:1px dashed #d8c89c;border-radius:12px;padding:10px;background:#fffdf7}
	.xp-form .xp-essay{display:none}.xp-form.is-essay .xp-essay{display:grid}.xp-form.is-essay p.xp-essay{display:block}.xp-form.is-essay .xp-mcq{display:none!important}
	.xp-hint{font-size:13px;color:#5c6672;margin:0}.xp-rule{background:#fdf3e1;border:1px solid #edd5a3;border-radius:12px;padding:10px 12px;font-size:14px;line-height:1.55}
	.xp-list{list-style:none;margin:0;padding:0;display:grid;gap:10px}.xp-list li{background:#fff;border:1px solid #e3e8ee;border-radius:12px;padding:10px 12px}
	.xp-list small{display:block;color:#5c6672}
	.xp-fast .xp-extra{display:none}.xp-fast.xp-open .xp-extra{display:grid}.xp-fast.xp-open .xp-radios.xp-extra{display:flex}.xp-more{display:none}.xp-fast .xp-more{display:block}.xp-fast.xp-open .xp-more{display:none}
	.xp-guide{background:#fff;border:1px solid #e3e8ee;border-radius:14px;padding:12px 14px}.xp-guide ol{margin:6px 0 0;padding-left:22px;line-height:1.6;list-style:decimal}.xp-guide li{margin:2px 0}
	</style>

	<?php if ( '' !== $cvc_xp_tok ) : ?>
	<div class="xp-rule" data-xp-unpledge>
		<p style="margin:0 0 8px"><b>Dừng nhắc cho kỳ thi này?</b> Bạn sẽ không nhận thêm thông báo / email nhắc theo lịch thi đã chọn.</p>
		<button type="button" class="cvc-honor-btn" style="border:0;cursor:pointer" data-n="<?php echo esc_attr( wp_create_nonce( 'cvc_xp_pledge_token' ) ); ?>" data-token="<?php echo esc_attr( $cvc_xp_tok ); ?>">Không nhắc nữa</button>
		<p class="xp-hint" data-msg aria-live="polite"></p>
		<script>(function(){var w=document.querySelector('[data-xp-unpledge]'),b=w.querySelector('button'),m=w.querySelector('[data-msg]');b.addEventListener('click',function(){b.disabled=true;var fd=new FormData();fd.append('action','cvc_xp_pledge_token');fd.append('n',b.getAttribute('data-n'));fd.append('token',b.getAttribute('data-token'));fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){m.textContent=(j&&j.data&&j.data.message)||'Chưa xử lý được, thử lại sau.';if(!(j&&j.success))b.disabled=false;}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';b.disabled=false;});});})();</script>
	</div>
	<?php endif; ?>

	<?php echo cvc_honor_card( 'lg', 'xp-page', $cvc_xp_rid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<section aria-labelledby="xp-form-h">
		<h1 id="xp-form-h" class="text-2xl font-black"><?php echo $cvc_xp_rec ? ( $cvc_xp_fast ? 'Ghi nhanh kỳ thi: ' : 'Chia sẻ kỳ thi: ' ) . esc_html( (string) $cvc_xp_rec['title'] ) : 'Chia sẻ kinh nghiệm kỳ thi của bạn'; ?></h1>
		<p class="xp-hint"><?php echo $cvc_xp_fast ? '1 phút: chọn các văn bản / chủ đề đã ra và viết 1 dòng kinh nghiệm. Muốn ghi thêm số câu, thời gian, câu hỏi nhớ được – bấm “Thêm chi tiết”.' : '3 phút để giúp những người thi sau. Không cần nhớ nguyên văn – chỉ cần chủ đề, ý chính của câu hỏi và kinh nghiệm của bạn.'; ?></p>
		<p class="xp-hint">Bạn là giáo viên hoặc có chuyên môn pháp luật – nghiệp vụ? <a href="<?php echo esc_url( home_url( '/dang-ky-chuyen-gia/' ) ); ?>"><b>Đăng ký chuyên gia xác minh đáp án →</b></a></p>
		<div class="xp-rule"><b>Quy tắc:</b> chỉ ghi lại <b>sau khi ra khỏi phòng thi</b>; không chụp, không mang đề ra ngoài; không ghi thông tin cá nhân của thí sinh khác. Câu bạn nhớ được đăng kèm nhãn <i>“Tái dựng từ trí nhớ thí sinh”</i>; đáp án chỉ ghi “đã xác minh” khi đối chiếu được với Điều luật.</div>

		<?php if ( ! $cvc_xp_in ) : ?>
			<p style="margin-top:12px"><a class="cvc-honor-btn" href="<?php echo esc_url( cvc_login_url( $cvc_xp_self ) ); ?>">Đăng nhập để chia sẻ và được ghi danh</a></p>
		<?php else : ?>
		<form class="xp-form<?php echo $cvc_xp_fast ? ' xp-fast' : ''; ?>" data-xp-form style="margin-top:12px">
			<input type="hidden" name="action" value="cvc_xp_submit">
			<input type="hidden" name="n" value="<?php echo esc_attr( wp_create_nonce( 'cvc_xp_submit' ) ); ?>">
			<?php if ( $cvc_xp_rec ) : ?>
				<input type="hidden" name="tin" value="<?php echo (int) $cvc_xp_rec['id']; ?>">
			<?php else : ?>
				<label>Kỳ thi bạn đã dự <input type="text" name="exam_label" maxlength="300" required placeholder="VD: Tuyển viên chức giáo dục phường Đông Ngạc 2026"></label>
				<p class="xp-hint">Mẹo: mở trang tin tuyển dụng của kỳ bạn thi và bấm “Chia sẻ kỳ thi này” để chọn đúng văn bản trong danh mục.</p>
			<?php endif; ?>

			<fieldset><legend>Kỳ thi</legend>
				<div class="xp-row">
					<label>Vòng / phần thi
						<?php $cvc_xp_vong = sanitize_key( (string) ( $_GET['vong'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>
						<select name="round" data-xp-round><?php foreach ( (array) ( $cvc_xp_opt['rounds'] ?? array() ) as $k => $l ) : ?><option value="<?php echo esc_attr( (string) $k ); ?>"<?php selected( (string) $k, $cvc_xp_vong ); ?>><?php echo esc_html( (string) $l ); ?></option><?php endforeach; ?></select></label>
					<label>Ngày thi <input type="date" name="exam_date" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $cvc_xp_pd ); ?>"></label>
					<label class="xp-extra">Số câu <input type="number" name="question_count" min="1" max="500" placeholder="VD: 60"></label>
					<label class="xp-extra">Thời gian (phút) <input type="number" name="duration_minutes" min="1" max="600" placeholder="VD: 60"></label>
				</div>
				<div class="xp-radios xp-extra xp-mcq" role="group" aria-label="Hình thức thi"><span class="xp-hint">Hình thức:</span><label><input type="radio" name="exam_mode" value="may"> Thi trên máy</label><label><input type="radio" name="exam_mode" value="giay"> Thi trên giấy</label></div>
				<div class="xp-radios xp-extra" role="group" aria-label="Độ khó"><span class="xp-hint">Độ khó:</span><?php foreach ( (array) ( $cvc_xp_opt['difficulty'] ?? array() ) as $k => $l ) : ?><label><input type="radio" name="difficulty" value="<?php echo (int) $k; ?>"> <?php echo esc_html( (string) $l ); ?></label><?php endforeach; ?></div>
				<label class="xp-extra xp-mcq">Đề thi giống đề ôn trên Công Viên Chức khoảng
					<select name="similarity"><option value="">— Không rõ —</option><option value="0">Gần như không giống</option><option value="25">Khoảng 25%</option><option value="50">Khoảng 50%</option><option value="75">Khoảng 75%</option><option value="100">Rất giống</option></select></label>
			</fieldset>

			<fieldset><legend>Chủ đề đã ra</legend>
				<?php if ( $cvc_xp_docs ) : ?>
					<p class="xp-hint"><?php echo 'syllabus' === ( $cvc_xp_opt['source'] ?? '' ) ? 'Văn bản trong danh mục ôn tập của kỳ thi – bấm chọn những văn bản có câu hỏi:' : 'Văn bản thường gặp trong đề ôn của kỳ thi – bấm chọn những văn bản có câu hỏi:'; ?></p>
					<div class="xp-chips">
						<?php foreach ( $cvc_xp_docs as $doc ) : ?>
							<label class="xp-chip"><input type="checkbox" name="docs[]" value="<?php echo (int) $doc['id']; ?>"> <?php echo esc_html( (string) $doc['number'] ); ?></label>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<label>Chủ đề khác (mỗi dòng một chủ đề) <textarea name="topics_free" rows="3" placeholder="VD: Điều kiện đăng ký dự tuyển viên chức&#10;Quyền của nhà giáo"></textarea></label>
			</fieldset>

			<fieldset class="xp-extra"><legend>Câu hỏi bạn nhớ (không bắt buộc)</legend>
				<p class="xp-hint xp-mcq">Ghi ý chính của câu, không cần đúng từng chữ. Nhớ đáp án thì ghi kèm.</p>
				<p class="xp-hint xp-essay">Ghi đề bài theo ý bạn nhớ (không cần đúng từng chữ), phần thi và số điểm của câu. Không cần ghi bài làm.</p>
				<div data-xp-qs>
					<?php for ( $i = 0; $i < 2; $i++ ) : ?>
						<div class="xp-q">
							<label>Câu hỏi <textarea name="q_text[]" rows="2" maxlength="1500" placeholder="VD: Viên chức được ký hợp đồng làm việc xác định thời hạn tối đa bao nhiêu tháng?"></textarea></label>
							<div class="xp-row xp-essay"><label>Phần thi <select name="q_part[]"><option value="">— Chọn —</option><?php foreach ( (array) ( $cvc_xp_opt['essay_parts'] ?? array() ) as $k => $l ) : ?><option value="<?php echo esc_attr( (string) $k ); ?>"><?php echo esc_html( (string) $l ); ?></option><?php endforeach; ?></select></label>
								<label>Số điểm <input type="text" inputmode="decimal" name="q_points[]" maxlength="5" placeholder="VD: 30"></label></div>
							<div class="xp-row"><label class="xp-mcq">Đáp án bạn nhớ <input type="text" name="q_answer[]" maxlength="500"></label>
								<label>Mức chắc chắn <select name="q_conf[]"><option value="chac">Nhớ chắc</option><option value="kha" selected>Nhớ khá</option><option value="mo">Nhớ mơ hồ</option></select></label></div>
						</div>
					<?php endfor; ?>
				</div>
				<p><button type="button" class="dz-btn" data-xp-add>+ Thêm câu</button></p>
			</fieldset>

			<fieldset><legend>Kinh nghiệm cho người thi sau</legend>
				<label><textarea name="advice" rows="<?php echo $cvc_xp_fast ? 2 : 4; ?>" maxlength="3000" placeholder="Phần nào khó, nên ôn gì, phân bổ thời gian thế nào..."></textarea></label>
				<p class="xp-more"><button type="button" class="dz-btn" data-xp-more>+ Thêm chi tiết (số câu, thời gian, câu hỏi nhớ được)</button></p>
				<label class="xp-extra">Kết quả của bạn (không bắt buộc) <select name="result"><option value="">— Không muốn ghi —</option><?php foreach ( (array) ( $cvc_xp_opt['results'] ?? array() ) as $k => $l ) : ?><option value="<?php echo esc_attr( (string) $k ); ?>"><?php echo esc_html( (string) $l ); ?></option><?php endforeach; ?></select></label>
			</fieldset>

			<p class="xp-hint">Tên bạn hiển thị theo <a href="<?php echo esc_url( ( function_exists( 'cvc_account_url' ) ? cvc_account_url( 'profile' ) : home_url( '/tai-khoan/' ) ) ); ?>">cài đặt hồ sơ</a> (đầy đủ, chữ cái đầu hoặc ẩn danh). Mọi đóng góp được duyệt đều được ghi sổ – khi Công Viên Chức có tính năng trả phí, đóng góp của bạn được quy đổi thành quyền lợi.</p>
			<p><button class="cvc-honor-btn" type="submit" style="border:0;cursor:pointer">Gửi chia sẻ &amp; ghi danh trên bảng tôn vinh</button></p>
			<p class="xp-hint" data-xp-msg aria-live="polite"></p>
		</form>
		<script>
		(function(){var f=document.querySelector('[data-xp-form]');if(!f)return;var m=f.querySelector('[data-xp-msg]'),b=f.querySelector('button[type=submit]'),box=f.querySelector('[data-xp-qs]');
		var mo=f.querySelector('[data-xp-more]');if(mo)mo.addEventListener('click',function(){f.classList.add('xp-open');});
		var rd=f.querySelector('[data-xp-round]');function ess(){var v=rd&&rd.value==='viet';f.classList.toggle('is-essay',v);if(v){f.classList.add('xp-open');}var t=f.querySelectorAll('textarea[name="q_text[]"]');t.forEach(function(x){x.placeholder=v?'VD: Trình bày mục tiêu và yêu cầu cần đạt của nội dung … trong Chương trình môn …; liên hệ thực tiễn dạy học':'VD: Viên chức được ký hợp đồng làm việc xác định thời hạn tối đa bao nhiêu tháng?';});}if(rd){rd.addEventListener('change',ess);ess();}
		f.querySelector('[data-xp-add]').addEventListener('click',function(){if(box.children.length>=30)return;var c=box.children[0].cloneNode(true);c.querySelectorAll('textarea,input').forEach(function(x){x.value='';});c.querySelector('select[name="q_conf[]"]').value='kha';var ps=c.querySelector('select[name="q_part[]"]');if(ps)ps.value='';box.appendChild(c);c.querySelector('textarea').focus();});
		f.addEventListener('submit',function(e){e.preventDefault();b.disabled=true;m.textContent='Đang gửi...';fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:new FormData(f),credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){m.textContent=(j&&j.data&&j.data.message)||(j&&j.success?'Đã gửi.':'Gửi chưa được, thử lại sau.');if(j&&j.success){f.reset();m.scrollIntoView({block:'center'});}}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';}).finally(function(){b.disabled=false;});});})();
		</script>
		<?php endif; ?>
	</section>

	<?php
	$cvc_xp_mx = (array) ( $cvc_xp_me['experiences'] ?? array() );
	if ( $cvc_xp_mx ) :
		$cvc_xp_uid = function_exists( 'cvc_current_user' ) ? (int) ( cvc_current_user()['id'] ?? 0 ) : 0;
		$cvc_xp_lbl = array( 'pending' => 'Chờ duyệt', 'approved' => 'Đã ghi danh', 'rejected' => 'Chưa được đăng' );
		?>
	<section aria-labelledby="xp-mine-h" class="space-y-3">
		<h2 id="xp-mine-h" class="text-xl font-black">Chia sẻ của tôi</h2>
		<ul class="xp-list">
			<?php foreach ( $cvc_xp_mx as $m ) : ?>
				<li><b><?php echo esc_html( (string) $m['exam'] ); ?></b><?php echo ! empty( $m['first'] ) ? ' <span class="cvc-honor-pio">Người mở đường</span>' : ''; ?>
					<small><?php echo esc_html( ( $cvc_xp_lbl[ $m['status'] ] ?? $m['status'] ) . ' · ' . (string) $m['round'] . ' · gửi ' . (string) $m['date'] ); ?><?php echo null !== ( $m['helped'] ?? null ) ? ' · <b>đã đến ' . esc_html( number_format_i18n( (int) $m['helped'] ) ) . ' thí sinh</b>' : ''; ?></small>
					<?php if ( ! empty( $m['note'] ) ) : ?><small>Lý do: <?php echo esc_html( (string) $m['note'] ); ?></small><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $cvc_xp_uid && in_array( 'approved', array_column( $cvc_xp_mx, 'status' ), true ) ) : ?>
			<p class="xp-hint"><a href="<?php echo esc_url( cvc_contributor_url( $cvc_xp_uid ) ); ?>"><b>Xem hồ sơ người đóng góp của bạn →</b></a> (hiển thị theo <a href="<?php echo esc_url( function_exists( 'cvc_account_url' ) ? cvc_account_url( 'profile' ) : home_url( '/tai-khoan/' ) ); ?>">cài đặt hồ sơ</a>)</p>
		<?php endif; ?>
	</section>
	<?php endif; ?>

	<section id="loi-hen" aria-labelledby="xp-pledge-h" class="space-y-3">
		<h2 id="xp-pledge-h" class="text-xl font-black">Sắp thi? Chọn lịch thi của bạn</h2>
		<div class="xp-guide">
			<b>Cách ghi nhớ hợp lệ – không vi phạm nội quy thi</b>
			<ol>
				<li>Trong phòng thi: tập trung làm bài, tuân thủ nội quy – không ghi chép, không chụp, không mang đề ra ngoài.</li>
				<li>Khi làm bài, chỉ cần để ý mỗi câu hỏi thuộc văn bản / chủ đề nào (VD: Luật Viên chức – hợp đồng làm việc).</li>
				<li>Ra khỏi phòng thi, trong 15 phút: mở phiếu ghi nhanh trên điện thoại, chọn 3–5 chủ đề nhớ nhất, viết 1 dòng kinh nghiệm.</li>
				<li>Tối hôm đó, nếu còn nhớ ý chính câu nào thì bổ sung – không cần nguyên văn.</li>
			</ol>
		</div>
		<?php cvc_xp_pledge_box( $cvc_xp_rid, 'xp', $cvc_xp_rec, true ); ?>
		<?php
		$cvc_xp_plist = array_values( array_filter( (array) $cvc_xp_me['pledges'], static fn ( $p ) => 'active' === ( $p['status'] ?? '' ) ) );
		if ( $cvc_xp_plist ) :
			?>
			<h3 class="text-lg font-black">Kỳ thi bạn đang theo dõi</h3>
			<ul class="xp-list">
				<?php foreach ( $cvc_xp_plist as $p ) : ?>
					<li><b><?php echo esc_html( (string) $p['exam'] ); ?></b>
						<?php $dd = null === ( $p['days'] ?? null ) ? null : (int) $p['days']; ?>
						<small><?php if ( null === $dd ) : ?>Chưa có ngày thi – sẽ báo khi hội đồng công bố lịch<?php else : ?>Ngày thi <?php echo esc_html( (string) $p['date'] ); ?> · <?php echo esc_html( $dd > 0 ? 'còn ' . $dd . ' ngày' : ( 0 === $dd ? 'hôm nay' : 'đã qua ' . abs( $dd ) . ' ngày' ) ); ?><?php endif; ?><?php echo ! empty( $p['round'] ) ? ' · ' . esc_html( (string) $p['round'] ) : ''; ?></small>
						<?php if ( ! empty( $p['recruitment_id'] ) ) : ?>
							<small><?php if ( null !== $dd && $dd <= 0 ) : ?><a href="<?php echo esc_url( add_query_arg( 'nhanh', 1, cvc_xp_url( (int) $p['recruitment_id'] ) ) ); ?>">Ghi nhanh chia sẻ</a> · <?php endif; ?><a href="<?php echo esc_url( cvc_xp_url( (int) $p['recruitment_id'] ) . '#loi-hen' ); ?>">Đổi ngày / bỏ theo dõi</a><?php echo ! empty( $p['slug'] ) ? ' · <a href="' . esc_url( cvc_recruitment_url( (string) $p['slug'] ) ) . '">Xem tin</a>' : ''; ?></small>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<?php if ( $cvc_xp_rcnt ) : ?>
	<section aria-labelledby="xp-recent-h">
		<h2 id="xp-recent-h" class="text-xl font-black">Chia sẻ mới được ghi danh</h2>
		<ul class="xp-list">
			<?php foreach ( $cvc_xp_rcnt as $r ) : ?>
				<li><b><?php echo esc_html( (string) ( $r['by']['name'] ?? 'Thí sinh' ) ); ?></b><?php echo ! empty( $r['first'] ) ? ' <span class="cvc-honor-pio">Người mở đường</span>' : ''; ?> –
					<?php if ( ! empty( $r['slug'] ) ) : ?><a href="<?php echo esc_url( cvc_recruitment_url( (string) $r['slug'] ) . '#kinh-nghiem-thi' ); ?>"><?php echo esc_html( (string) $r['exam'] ); ?></a><?php else : ?><?php echo esc_html( (string) $r['exam'] ); ?><?php endif; ?>
					<small><?php echo esc_html( trim( (string) $r['round'] . ' · ' . (int) $r['topics'] . ' chủ đề · ' . (int) $r['questions'] . ' câu · ' . (string) $r['date'], ' ·' ) ); ?></small>
					<?php if ( ! empty( $r['advice'] ) ) : ?><small>“<?php echo esc_html( (string) $r['advice'] ); ?>”</small><?php endif; ?></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php endif; ?>
</div>
</main>
<?php
get_footer();
