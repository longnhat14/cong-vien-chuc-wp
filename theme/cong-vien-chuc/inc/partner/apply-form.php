<?php
/**
 * Biểu mẫu hồ sơ cộng tác viên (giáo viên góp ý / thủ khoa / chuyên gia QLDA) – dùng chung cho
 * /dang-ky-giao-vien-gop-y/ và Bàn làm việc → Hồ sơ đăng ký (30/12/2026, chia 4 bước bằng JS, lưu dở trên máy chủ).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @param array|null $cvc_mt_me hồ sơ hiện có (GET /api/me/mentor) hoặc null.
 * @param array      $cvc_mt_t  điều khoản (cvc_mt_terms()).
 * @param string     $next      chuyển tới đây sau khi gửi thành công ('' = ở lại).
 */
function cvc_mt_apply_form( ?array $cvc_mt_me, array $cvc_mt_t, string $next = '' ): void {
	$cvc_mt_tiers = (array) ( $cvc_mt_t['tiers'] ?? array() );
	$cvc_mt_subs  = (array) ( $cvc_mt_t['subjects'] ?? array() );
	?>
			<?php $me = (array) $cvc_mt_me; $sel = (array) ( $me['subjects'] ?? array() ); $lv = (array) ( $me['levels'] ?? array() ); ?>
			<?php
			$role = 'thu_khoa' === ( $me['role'] ?? '' ) || ( null === $cvc_mt_me && 'thu-khoa' === sanitize_key( (string) ( $_GET['vai-tro'] ?? '' ) ) ) ? 'thu_khoa' : 'giao_vien'; // phpcs:ignore WordPress.Security.NonceVerification
			if ( 'chuyen_gia_qlda' === ( $me['role'] ?? '' ) || ( null === $cvc_mt_me && 'chuyen-gia-qlda' === sanitize_key( (string) ( $_GET['vai-tro'] ?? '' ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$role = 'chuyen_gia_qlda'; // 27/12/2026
			}
			$ach  = (array) ( $me['achievement'] ?? array() );
			$v1p  = (array) ( $cvc_mt_t['v1_parts'] ?? array( 'kien-thuc-chung' => 'Kiến thức chung', 'chuyen-nganh' => 'Kiến thức chuyên ngành', 'ngoai-ngu' => 'Ngoại ngữ', 'tin-hoc' => 'Tin học' ) );
			$cmts = array(
				'Thông tin và minh chứng tôi kê khai là đúng sự thật; tôi báo ngay khi có thay đổi.',
				'Tôi không tiết lộ, phỏng đoán có chủ đích đề thi, đáp án, hướng dẫn chấm chưa công bố; không cam kết “đảm bảo đỗ”.',
				'Tôi không nhận lượt của thí sinh dự kỳ tuyển dụng mà tôi đang ở Hội đồng tuyển dụng, ban đề, ban chấm hoặc ban giúp việc.',
				'Tôi không tải, lưu, chia sẻ video hoặc dữ liệu của người ôn; không thu tiền người ôn ngoài Công Viên Chức.',
				'Nếu là viên chức, tôi tự bảo đảm việc tham gia phù hợp quy định về viên chức và quy chế của đơn vị nơi công tác.',
			);
			?>
			<form class="mt-form" data-mt-form<?php echo '' !== $next ? ' data-mt-next="' . esc_url( $next ) . '"' : ''; ?>>
				<input type="hidden" name="action" value="cvc_mt_apply">
				<input type="hidden" name="n" value="<?php echo esc_attr( wp_create_nonce( 'cvc_mt_apply' ) ); ?>">
				<fieldset><legend class="mt-hint">Bạn đăng ký vai trò nào?</legend>
					<div class="mt-chips">
						<label class="mt-chip"><input type="radio" name="role" value="giao_vien" <?php checked( 'giao_vien' === $role ); ?>> Giáo viên góp ý giảng dạy</label>
						<label class="mt-chip"><input type="radio" name="role" value="thu_khoa" <?php checked( 'thu_khoa' === $role ); ?>> Thủ khoa / Điểm cao vòng 1 – hướng dẫn ôn vòng 1</label>
						<label class="mt-chip"><input type="radio" name="role" value="chuyen_gia_qlda" <?php checked( 'chuyen_gia_qlda' === $role ); ?>> Chuyên gia Quản lý dự án đầu tư xây dựng – chấm bài, phỏng vấn thử</label>
					</div>
				</fieldset>
				<div class="mt-row">
					<label for="mt-name">Họ và tên <input id="mt-name" type="text" name="full_name" required minlength="4" maxlength="150" value="<?php echo esc_attr( (string) ( $me['full_name'] ?? '' ) ); ?>"></label>
					<label for="mt-mail">Email Google <span data-role-only="giao_vien">(nhận quyền xem video)</span><span data-role-only="thu_khoa">(không bắt buộc)</span><span data-role-only="chuyen_gia_qlda">(không bắt buộc)</span> <input id="mt-mail" type="email" name="google_email" maxlength="190" placeholder="ten@gmail.com" value="<?php echo esc_attr( (string) ( $me['google_email'] ?? '' ) ); ?>" data-req-role="giao_vien"></label>
				</div>

				<div class="mt-role" data-role="giao_vien">
					<label for="mt-org">Trường đang dạy <input id="mt-org" type="text" name="organization" minlength="4" maxlength="255" placeholder="VD: Trường TH Đông Ngạc, Hà Nội" value="<?php echo esc_attr( 'thu_khoa' === $role ? '' : (string) ( $me['organization'] ?? '' ) ); ?>" data-req-role="giao_vien"></label>
					<label for="mt-major">Chuyên ngành đào tạo <input id="mt-major" type="text" name="major" maxlength="190" placeholder="VD: Sư phạm Tiếng Anh, Giáo dục mầm non, Sư phạm Toán" value="<?php echo esc_attr( (string) ( $me['major'] ?? '' ) ); ?>" data-req-role="giao_vien"></label>
					<label for="mt-tier">Hạng đăng ký
						<select id="mt-tier" name="tier_requested" data-req-role="giao_vien">
							<?php foreach ( $cvc_mt_tiers as $k => $tier ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( ( $me['tier_requested'] ?? 'bo_mon' ) === $k ); ?>><?php echo esc_html( $tier['label'] . ' – ' . $tier['need'] ); ?></option><?php endforeach; ?>
						</select>
					</label>
					<?php // 02/01/2027: chọn cấp trước, danh sách môn lọc theo cấp (nhãn môn theo từng cấp từ /api/mentoring/terms). ?>
					<fieldset><legend class="mt-hint">Cấp đang dạy</legend>
						<div class="mt-chips"><?php foreach ( (array) ( $cvc_mt_t['levels'] ?? array( 'mn' => 'Mầm non', 'th' => 'Tiểu học', 'thcs' => 'THCS', 'thpt' => 'THPT' ) ) as $lk => $ll ) : ?><label class="mt-chip"><input type="checkbox" name="levels[]" value="<?php echo esc_attr( $lk ); ?>" data-mt-lv <?php checked( in_array( $lk, $lv, true ) ); ?>> <?php echo esc_html( (string) $ll ); ?></label><?php endforeach; ?></div>
						<p class="mt-hint" data-mt-lvnote hidden>Lượt góp ý hiện có cho bài tập giảng tiểu học và THCS. Hồ sơ mầm non, THPT vẫn được ghi nhận và duyệt; bạn nhận lượt khi Phòng tập giảng mở cấp này.</p>
					</fieldset>
					<fieldset><legend class="mt-hint">Môn bạn đang dạy</legend>
						<p class="mt-hint" data-mt-subnone>Chọn cấp đang dạy để hiện danh sách môn.</p>
						<div class="mt-chips"><?php foreach ( $cvc_mt_subs as $k => $l ) : ?><label class="mt-chip" data-mt-sub="<?php echo esc_attr( implode( ' ', array_keys( (array) $l ) ) ); ?>" data-mt-names="<?php echo esc_attr( (string) wp_json_encode( (array) $l ) ); ?>"><input type="checkbox" name="subjects[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $sel, true ) ); ?>> <span><?php echo esc_html( implode( ' / ', array_unique( array_values( (array) $l ) ) ) ); ?></span></label><?php endforeach; ?></div>
					</fieldset>
					<fieldset><legend class="mt-hint">Hình thức nhận</legend>
						<div class="mt-chips"><label class="mt-chip"><input type="checkbox" name="accepts_async" value="1" <?php checked( null === $cvc_mt_me || ! empty( $me['accepts_async'] ) ); ?>> Chấm video</label><label class="mt-chip"><input type="checkbox" name="accepts_live" value="1" data-mt-live <?php checked( ! empty( $me['accepts_live'] ) ); ?>> Gọi 1-1 và hội đồng 3 giám khảo</label></div>
					</fieldset>
				</div>

				<div class="mt-role" data-role="thu_khoa">
					<div class="mt-row">
						<label for="mt-kind">Danh hiệu
							<select id="mt-kind" name="title_kind" data-req-role="thu_khoa">
								<option value="thu_khoa" <?php selected( 'diem_cao_v1' !== ( $ach['kind'] ?? '' ) ); ?>>Thủ khoa – hạng 1–3 điểm vòng 2 trong vị trí việc làm</option>
								<option value="diem_cao_v1" <?php selected( 'diem_cao_v1' === ( $ach['kind'] ?? '' ) ); ?>>Điểm cao vòng 1 – theo bảng điểm đơn vị công bố</option>
								<option value="tieu_bieu" <?php selected( 'tieu_bieu' === ( $ach['kind'] ?? '' ) || ( null === $cvc_mt_me && 'tieu-bieu' === sanitize_key( (string) ( $_GET['moi'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>>Ứng viên tiêu biểu tháng (top 3 đã được trao – mời thẳng)</option>
							</select>
						</label>
						<label for="mt-exam">Kỳ tuyển dụng <input id="mt-exam" type="text" name="exam_name" minlength="6" maxlength="255" placeholder="VD: Tuyển dụng viên chức giáo dục quận X năm 2026" value="<?php echo esc_attr( (string) ( $ach['exam'] ?? '' ) ); ?>" data-req-role="thu_khoa"></label>
						<label for="mt-year">Năm thi <input id="mt-year" type="number" name="exam_year" min="2020" max="2100" value="<?php echo esc_attr( (string) ( $ach['year'] ?? wp_date( 'Y' ) ) ); ?>" data-req-role="thu_khoa"></label>
						<label for="mt-pos">Vị trí việc làm đã dự tuyển <input id="mt-pos" type="text" name="position_name" minlength="3" maxlength="255" value="<?php echo esc_attr( (string) ( $ach['position'] ?? '' ) ); ?>" data-req-role="thu_khoa"></label>
						<label for="mt-rank">Thứ hạng trong vị trí <input id="mt-rank" type="number" name="rank" min="1" max="999" value="<?php echo esc_attr( (string) ( $ach['rank'] ?? '' ) ); ?>"></label>
						<label for="mt-score">Điểm (thang 100) <input id="mt-score" type="number" name="score" min="0" max="100" step="0.01" value="<?php echo esc_attr( (string) ( $ach['score'] ?? '' ) ); ?>"></label>
						<label for="mt-cand">Số người dự thi vị trí <input id="mt-cand" type="number" name="candidates" min="1" value="<?php echo esc_attr( (string) ( $ach['candidates'] ?? '' ) ); ?>"></label>
						<label for="mt-quota">Chỉ tiêu vị trí <input id="mt-quota" type="number" name="quota" min="1" value="<?php echo esc_attr( (string) ( $ach['quota'] ?? '' ) ); ?>"></label>
					</div>
					<label for="mt-proof">Link thông báo kết quả trên cổng thông tin của cơ quan tuyển dụng <input id="mt-proof" type="url" name="proof_url" maxlength="500" placeholder="https://..." value="<?php echo esc_attr( (string) ( $ach['proof_url'] ?? '' ) ); ?>"></label>
					<fieldset><legend class="mt-hint">Phần thi vòng 1 bạn hướng dẫn được</legend>
						<div class="mt-chips"><?php foreach ( $v1p as $k => $l ) : ?><label class="mt-chip"><input type="checkbox" name="v1_parts[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) ( $ach['v1_parts'] ?? array() ), true ) ); ?>> <?php echo esc_html( $l ); ?></label><?php endforeach; ?></div>
					</fieldset>
					<p class="mt-hint">Thủ khoa xác định theo điểm vòng 2 trong chỉ tiêu của vị trí việc làm (Nghị định 259/2026/NĐ-CP, Điều 12); chỉ nhận kết quả trong 24 tháng gần nhất. Danh hiệu hiển thị kèm kỳ thi, năm, vị trí và số người dự thi.</p>
				</div>

				<div class="mt-role" data-role="chuyen_gia_qlda">
					<?php $cvc_ex_f = array( 'ban_qlda' => 'Ban quản lý dự án', 'tu_van_qlda' => 'Tư vấn quản lý dự án', 'tu_van_giam_sat' => 'Tư vấn giám sát', 'tham_dinh' => 'Thẩm định dự án / dự toán', 'khac' => 'Lĩnh vực đầu tư xây dựng khác' ); ?>
					<div class="mt-row">
						<label for="mt-xorg">Nơi công tác hiện tại hoặc gần nhất <input id="mt-xorg" type="text" name="organization" minlength="4" maxlength="255" placeholder="VD: Ban QLDA đầu tư xây dựng huyện X" value="<?php echo esc_attr( 'chuyen_gia_qlda' === $role ? (string) ( $me['organization'] ?? '' ) : '' ); ?>" data-req-role="chuyen_gia_qlda"></label>
						<label for="mt-xyears">Số năm kinh nghiệm (từ 5) <input id="mt-xyears" type="number" name="years" min="5" max="50" value="<?php echo esc_attr( (string) ( $ach['years'] ?? '' ) ); ?>" data-req-role="chuyen_gia_qlda"></label>
						<label for="mt-xfield">Lĩnh vực chính
							<select id="mt-xfield" name="field" data-req-role="chuyen_gia_qlda"><?php foreach ( $cvc_ex_f as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( ( $ach['field'] ?? 'ban_qlda' ) === $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
						</label>
						<label for="mt-xcert">Chứng chỉ hành nghề (nếu có) <input id="mt-xcert" type="text" name="cert" maxlength="255" placeholder="VD: Quản lý dự án hạng II, số …" value="<?php echo esc_attr( (string) ( $ach['cert'] ?? '' ) ); ?>"></label>
					</div>
					<fieldset><legend class="mt-hint">Việc bạn nhận</legend>
						<div class="mt-chips"><?php foreach ( array( 'cham_bai' => 'Chấm bài viết chuyên ngành', 'phong_van' => 'Phỏng vấn thử', 'mot_mot' => 'Hướng dẫn 1-1' ) as $k => $l ) : ?><label class="mt-chip"><input type="checkbox" name="services[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( null === $cvc_mt_me || in_array( $k, (array) ( $ach['services'] ?? array() ), true ) ); ?>> <?php echo esc_html( $l ); ?></label><?php endforeach; ?></div>
					</fieldset>
					<label for="mt-xreg">Địa phương bạn hiểu rõ (không bắt buộc) <input id="mt-xreg" type="text" name="regions" maxlength="255" placeholder="VD: Hà Nội, Thanh Hóa" value="<?php echo esc_attr( (string) ( $ach['regions'] ?? '' ) ); ?>"></label>
					<label for="mt-xproof">Link hồ sơ năng lực / minh chứng (không bắt buộc) <input id="mt-xproof" type="url" name="proof_url" maxlength="500" placeholder="https://..." value="<?php echo esc_attr( 'chuyen_gia_qlda' === $role ? (string) ( $ach['proof_url'] ?? '' ) : '' ); ?>"></label>
					<p class="mt-hint">Sau khi đối chiếu minh chứng, Công Viên Chức mời bạn chấm thử 2 bài mẫu và 1 buổi phỏng vấn thử, rồi gửi Thỏa thuận hợp tác. Không đang ở Hội đồng tuyển dụng, ban đề, ban chấm của kỳ thi mà người ôn sắp dự.</p>
				</div>

				<label for="mt-ev">Minh chứng (chỉ quản trị xem) <textarea id="mt-ev" name="evidence" rows="4" required minlength="20" maxlength="3000" placeholder="Giáo viên: trường, môn – cấp đang dạy, link trang giới thiệu giáo viên, số quyết định công nhận cốt cán. Thủ khoa: số thông báo kết quả, nơi công bố, ảnh chụp nếu chưa có link."><?php echo esc_textarea( (string) ( $me['evidence'] ?? '' ) ); ?></textarea></label>
				<label for="mt-bio">Giới thiệu ngắn (người ôn thấy khi chọn) <textarea id="mt-bio" name="bio" rows="3" maxlength="2000"><?php echo esc_textarea( (string) ( $me['bio'] ?? '' ) ); ?></textarea></label>
				<label for="mt-url" data-mt-url>Đường dẫn phòng họp cố định (Google Meet / Zoom) <input id="mt-url" type="url" name="meeting_url" maxlength="300" placeholder="https://meet.google.com/xxx-xxxx-xxx" value="<?php echo esc_attr( (string) ( $me['meeting_url'] ?? '' ) ); ?>"><span class="mt-hint">Chỉ người đã đặt lịch mới nhận được đường dẫn này.</span></label>
				<fieldset><legend class="mt-hint">Cam kết liêm chính (bắt buộc tick đủ)</legend>
					<?php foreach ( $cmts as $i => $c ) : ?><label class="mt-cmt"><input type="checkbox" name="commit[]" value="<?php echo (int) $i + 1; ?>" required <?php checked( ! empty( $me['committed_at'] ) ); ?>> <span><?php echo esc_html( $c ); ?></span></label><?php endforeach; ?>
				</fieldset>
				<p class="mt-hint">Sau khi duyệt hồ sơ, Công Viên Chức gửi Thỏa thuận hợp tác cộng tác viên (bản <?php echo esc_html( (string) ( $cvc_mt_t['agreement_version'] ?? '' ) ); ?>) để bạn ký; hồ sơ chỉ bắt đầu nhận lượt khi đã ký.</p>
				<p><button class="mt-btn" type="submit"><?php echo $cvc_mt_me ? 'Lưu hồ sơ' : 'Gửi hồ sơ để quản trị duyệt'; ?></button></p>
				<p class="mt-hint" data-mt-msg aria-live="polite"></p>
			</form>
			<style>.mt-chip[hidden]{display:none!important}</style>
			<script>
			(function(){var f=document.querySelector('[data-mt-form]');if(!f)return;var m=f.querySelector('[data-mt-msg]'),b=f.querySelector('button[type=submit]'),lv=f.querySelector('[data-mt-live]'),u=f.querySelector('[data-mt-url]');
			function role(){var r=f.querySelector('input[name=role]:checked');return r?r.value:'giao_vien';}
			function sync(){var r=role();
				f.querySelectorAll('[data-role]').forEach(function(el){var on=el.getAttribute('data-role')===r;el.hidden=!on;el.querySelectorAll('input,select,textarea').forEach(function(i){i.disabled=!on;});});
				f.querySelectorAll('[data-role-only]').forEach(function(el){el.hidden=el.getAttribute('data-role-only')!==r;});
				f.querySelectorAll('[data-req-role]').forEach(function(i){i.required=i.getAttribute('data-req-role')===r;});
				var needUrl=r==='thu_khoa'||r==='chuyen_gia_qlda'||lv.checked;u.hidden=!needUrl;u.querySelector('input').required=needUrl;
				var k=f.querySelector('#mt-kind'),tb=r==='thu_khoa'&&k&&k.value==='tieu_bieu';['mt-exam','mt-year','mt-pos'].forEach(function(id){var i=f.querySelector('#'+id);if(i){i.required=r==='thu_khoa'&&!tb;i.closest('label').hidden=tb;}});f.querySelector('#mt-ev').required=!tb;}
			// 02/01/2027: môn lọc theo cấp đã chọn; tên môn theo cấp (VD THCS: Ngữ văn, tiểu học: Tiếng Việt). Môn bị ẩn thì bỏ chọn để không gửi nhầm.
			function subs(){var on=[].map.call(f.querySelectorAll('[data-mt-lv]:checked'),function(x){return x.value;}),any=0;
				f.querySelectorAll('[data-mt-sub]').forEach(function(c){var ks=c.getAttribute('data-mt-sub').split(' '),show=ks.some(function(k){return on.indexOf(k)>=0;}),i=c.querySelector('input'),n={};
					try{n=JSON.parse(c.getAttribute('data-mt-names')||'{}');}catch(e){}
					c.hidden=!show;if(!show){i.checked=false;}else{any=1;var seen=[];on.forEach(function(k){if(n[k]&&seen.indexOf(n[k])<0){seen.push(n[k]);}});c.querySelector('span').textContent=seen.join(' / ');}});
				var sn=f.querySelector('[data-mt-subnone]');if(sn){sn.hidden=!!any;}
				var ln=f.querySelector('[data-mt-lvnote]');if(ln){ln.hidden=!(on.indexOf('mn')>=0||on.indexOf('thpt')>=0);}}
			f.querySelectorAll('[data-mt-lv]').forEach(function(x){x.addEventListener('change',subs);});subs();
			var kk=f.querySelector('#mt-kind');if(kk){kk.addEventListener('change',sync);}
			f.querySelectorAll('input[name=role]').forEach(function(x){x.addEventListener('change',sync);});lv.addEventListener('change',sync);sync();
			f.addEventListener('submit',function(e){e.preventDefault();b.disabled=true;m.textContent='Đang gửi…';fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,{method:'POST',body:new FormData(f),credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){m.textContent=(j&&j.data&&j.data.message)||'Chưa gửi được, thử lại sau.';if(j&&j.success&&f.getAttribute('data-mt-next')){location.href=f.getAttribute('data-mt-next');}}).catch(function(){m.textContent='Lỗi mạng, thử lại sau.';}).finally(function(){b.disabled=false;});});})();
			</script>
	<?php
}
