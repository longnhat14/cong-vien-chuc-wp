/* 30/12/2026 – Bàn làm việc cộng tác viên: khung chung, hồ sơ 4 bước (lưu trên máy chủ), Khung chấm một màn hình. */
(function () {
	'use strict';
	var W = window.CVC_WS || {};
	var root = document.querySelector('[data-ws]');
	if (!root) { return; }
	var $ = function (s, el) { return (el || document).querySelector(s); };
	var $$ = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var num = function (n) { var s = (Math.round(n * 2) / 2).toString(); return s.replace('.', ','); };
	var VIEW_AS = !!W.view_as;

	function post(data) {
		if (VIEW_AS) { return Promise.resolve({ success: false, data: { message: 'Đang xem như cộng tác viên: chỉ xem, không lưu.' } }); }
		var fd = new FormData();
		fd.append('action', 'cvc_ws'); fd.append('n', W.n || '');
		Object.keys(data).forEach(function (k) { fd.append(k, typeof data[k] === 'object' ? JSON.stringify(data[k]) : data[k]); });
		return fetch(W.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { success: false, data: { message: 'Máy chủ trả lỗi, thử lại.' } }; }); });
	}
	function hhmm(ts) { var d = new Date(ts * 1000); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }

	/* ---------- đếm ngược ---------- */
	function left(sec) {
		if (sec <= 0) { return 'đã đến hạn'; }
		var d = Math.floor(sec / 86400), h = Math.floor(sec % 86400 / 3600), m = Math.floor(sec % 3600 / 60);
		return 'còn ' + (d ? d + ' ngày ' : '') + (d < 3 && h ? h + ' giờ ' : '') + (!d ? m + ' phút' : '');
	}
	function tick() {
		var now = Date.now() / 1000;
		$$('[data-ws-cd]').forEach(function (el) {
			var s = +el.getAttribute('data-ws-cd') - now, tag = el.querySelector('.ws-left');
			if (!tag) { tag = document.createElement('em'); tag.className = 'ws-left'; el.appendChild(tag); }
			tag.textContent = ' · ' + left(s).trim();
			el.classList.toggle('is-urgent', s > 0 && s < 6 * 3600); el.classList.toggle('is-late', s <= 0);
		});
	}
	tick(); setInterval(tick, 30000);

	/* ---------- đường dẫn cũ #tab của Không gian cộng tác viên ---------- */
	var OLD = { viec: 'viec', lich: 'lich', 'huong-dan': 'so-tay', 'tieu-chi': 'so-tay', viet: 'so-tay', 'quy-tac': 'so-tay', 'thu-nhap': 'thu-nhap', 'ho-so': 'ho-so', 'pw-tai-khoan': 'thu-nhap' };
	var h = (location.hash || '').slice(1);
	if (h && OLD[h] && W.urls && W.urls[OLD[h]] && location.pathname.replace(/\/+$/, '') === '/ban-lam-viec') { location.replace(W.urls[OLD[h]]); return; }
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('[data-pw-go]');
		if (a && W.urls) { var k = OLD[a.getAttribute('data-pw-go')]; if (k && W.urls[k]) { e.preventDefault(); e.stopImmediatePropagation(); location.href = W.urls[k]; } }
	}, true);

	/* ---------- chế độ xem như: khóa mọi nút gửi ---------- */
	if (VIEW_AS) {
		$$('.ws-main form').forEach(function (f) { f.addEventListener('submit', function (e) { e.preventDefault(); }, true); $$('input,textarea,select,button', f).forEach(function (i) { i.disabled = true; }); });
	}

	/* ---------- sổ tay: tìm nhanh ---------- */
	var find = $('[data-ws-find]'), book = $('[data-ws-book]');
	if (find && book) {
		var blocks = $$('.pw-card, .pw-steps > li, details, .pw-sec-head', book);
		find.addEventListener('input', function () {
			var q = find.value.trim().toLowerCase();
			blocks.forEach(function (b) { b.classList.toggle('ws-off', q.length > 1 && b.textContent.toLowerCase().indexOf(q) < 0); });
		});
	}

	wizard();
	frame();

	/* ================================================================== Hồ sơ 4 bước */
	function wizard() {
		var box = $('[data-ws-wizard]');
		if (!box) { return; }
		var form = $('[data-mt-form]', box);
		if (!form) { return; }
		var draft = null;
		try { draft = JSON.parse(box.getAttribute('data-draft') || 'null'); } catch (e) { draft = null; }
		var nav = $$('[data-ws-stepnav]'), prev = $('[data-ws-prev]', box), next = $('[data-ws-next]', box), saved = $('[data-ws-saved]', box);
		// Gán bước cho từng khối của biểu mẫu theo thứ tự: 1 vai trò + thông tin, 2 minh chứng / giới thiệu / phòng họp, 3 cam kết, 4 xem lại và gửi.
		var step = 1;
		Array.prototype.slice.call(form.children).forEach(function (el) {
			if (el.tagName === 'INPUT' && el.type === 'hidden') { return; }
			if (el.matches('label[for="mt-ev"]')) { step = 2; }
			if (el.tagName === 'FIELDSET' && el.querySelector('.mt-cmt')) { step = 3; el.setAttribute('data-ws-step', 3); step = 4; return; }
			el.setAttribute('data-ws-step', step);
		});
		var sum = document.createElement('div'); sum.className = 'ws-sum'; sum.setAttribute('data-ws-step', 4);
		var subP = $('button[type=submit]', form); subP = subP ? subP.closest('p') : null;
		form.insertBefore(sum, subP || null);
		var cur = Math.max(1, Math.min(4, draft && draft.step ? +draft.step : 1)), reached = cur;

		// Điền lại bản dở.
		if (draft && draft.data) {
			Object.keys(draft.data).forEach(function (k) {
				var v = draft.data[k], els = $$('[name="' + k.replace(/"/g, '') + '"]', form);
				els.forEach(function (el) {
					if (el.type === 'checkbox' || el.type === 'radio') { el.checked = Array.isArray(v) ? v.indexOf(el.value) >= 0 : String(v) === el.value; }
					else if (el.type !== 'hidden') { el.value = Array.isArray(v) ? v[0] : v; }
				});
			});
			var r = $('input[name=role]:checked', form); if (r) { r.dispatchEvent(new Event('change', { bubbles: true })); }
		} else if (box.getAttribute('data-role')) {
			var rr = $('input[name=role][value="' + box.getAttribute('data-role') + '"]', form); if (rr) { rr.checked = true; rr.dispatchEvent(new Event('change', { bubbles: true })); }
		}

		function data() {
			var o = {}, fd = new FormData(form);
			fd.forEach(function (v, k) { if (k === 'action' || k === 'n') { return; } if (/\[\]$/.test(k)) { (o[k] = o[k] || []).push(v); } else { o[k] = v; } });
			return o;
		}
		function role() { var r = $('input[name=role]:checked', form); return r ? r.value : (box.getAttribute('data-role') || 'giao_vien'); }
		var tSave = null;
		function save(now) {
			if (VIEW_AS) { return Promise.resolve(); }
			clearTimeout(tSave);
			var go = function () {
				saved.textContent = 'Đang lưu…';
				return post({ op: 'wizard', role: role(), step: reached, data: data() }).then(function (j) { saved.textContent = j && j.success ? 'Đã lưu lúc ' + hhmm(Date.now() / 1000) : ((j && j.data && j.data.message) || 'Chưa lưu được'); });
			};
			if (now) { return go(); }
			tSave = setTimeout(go, 1500); return Promise.resolve();
		}
		function summary() {
			var d = data(), lab = function (n) { var el = form.querySelector('[name="' + n + '"]'); var l = el ? el.closest('label') : null; return l ? (l.firstChild.nodeValue || n).trim() : n; };
			var rows = ['full_name', 'google_email', 'organization', 'exam_name', 'position_name', 'years', 'meeting_url'].filter(function (k) { return d[k]; }).map(function (k) { return '<li><b>' + esc(lab(k)) + ':</b> ' + esc(d[k]) + '</li>'; });
			if (d['subjects[]']) { rows.push('<li><b>Môn:</b> ' + d['subjects[]'].length + ' môn</li>'); }
			rows.push('<li><b>Minh chứng:</b> ' + ((d.evidence || '').length) + ' ký tự</li>');
			rows.push('<li><b>Cam kết liêm chính:</b> ' + ((d['commit[]'] || []).length) + '/5 mục</li>');
			sum.innerHTML = '<h3>Xem lại trước khi gửi</h3><ul>' + rows.join('') + '</ul><p>Sau khi gửi: Công Viên Chức đối chiếu minh chứng, bạn chấm thử bài mẫu trong lúc chờ, rồi ký thỏa thuận hợp tác.</p>';
		}
		function show(n) {
			cur = n; reached = Math.max(reached, n);
			$$('[data-ws-step]', form).forEach(function (el) { el.classList.toggle('ws-off', +el.getAttribute('data-ws-step') !== n); });
			nav.forEach(function (li) { var k = +li.getAttribute('data-ws-stepnav'); li.classList.toggle('is-on', k === n); li.classList.toggle('is-done', k < n); li.classList.toggle('is-open', k <= reached); });
			prev.hidden = n === 1; next.hidden = n === 4;
			if (n === 4) { summary(); }
			var t = $('[data-ws-steps]'); if (t && t.getBoundingClientRect().top < 0) { t.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		}
		function valid(n) {
			var bad = $$('input,select,textarea', form).filter(function (i) { var s = i.closest('[data-ws-step]'); return s && +s.getAttribute('data-ws-step') === n && !i.disabled && !i.closest('[hidden]') && !i.checkValidity(); });
			if (bad.length) { bad[0].reportValidity(); return false; }
			return true;
		}
		next.addEventListener('click', function () { if (!valid(cur)) { return; } reached = Math.max(reached, cur + 1); save(true); show(cur + 1); });
		prev.addEventListener('click', function () { show(cur - 1); });
		nav.forEach(function (li) { li.addEventListener('click', function () { var k = +li.getAttribute('data-ws-stepnav'); if (k <= reached) { show(k); } }); });
		form.addEventListener('input', function () { save(false); });
		form.addEventListener('change', function () { save(false); });
		var sb = $('button[type=submit]', form);
		if (sb) {
			sb.addEventListener('click', function (e) {
				for (var k = 1; k <= 4; k++) { show(k); if (!valid(k)) { e.preventDefault(); return; } }
				show(4);
			}, true);
		}
		show(cur);
	}

	/* ================================================================== Khung chấm một màn hình */
	function frame() {
		var host = $('[data-ws-frame]'), cfgEl = document.getElementById('cvc-frame');
		if (!host || !cfgEl) { return; }
		var C = {};
		try { C = JSON.parse(cfgEl.textContent || '{}'); } catch (e) { return; }
		var R = C.rubric || {}, HI = (R.hints || {}), IH = HI.items || {}, SAY = HI.say || {}, CH = HI.coach || {}, BAN = HI.banned || [];
		var LV = { good: 'Tốt', ok: 'Đạt', fix: 'Cần sửa' };
		var level = function (s, max) { var p = max ? s / max : 0; return p >= 0.8 ? 'good' : (p >= 0.5 ? 'ok' : 'fix'); };
		var L = $('[data-wf-left]', host), RT = $('[data-wf-right]', host), saveEl = $('[data-wf-save]', host), flow = $$('[data-wf-flow] li', host);
		var D = C.draft || {}, RO = !!C.readonly, KEY = 'cvc-wf-' + C.mode + '-' + C.id, t0 = Date.now();
		if (!C.draft) { try { var ls = JSON.parse(localStorage.getItem(KEY) || 'null'); if (ls) { D = ls; } } catch (e) {} }
		var finished = RO && D && (D.type === 'lesson' || D.type === 'coach' || D.type === 'essay'); // phiếu đã chuẩn hóa (đã gửi)

		/* ----- cột trái ----- */
		var cx = C.context || {};
		var lh = '<div class="wf-ctx"><p class="wf-eyebrow">' + esc(cx.kind) + (cx.role ? ' · ' + esc(cx.role) : '') + '</p><b>' + esc(cx.booker) + '</b>'
			+ (cx.due ? '<span' + (cx.due_ts ? ' data-ws-cd="' + cx.due_ts + '"' : '') + '><i class="fa-regular fa-clock" aria-hidden="true"></i> ' + esc(cx.due) + '</span>' : '')
			+ (cx.payout ? '<span><i class="fa-solid fa-coins" aria-hidden="true"></i> Thù lao ' + esc(cx.payout) + '</span>' : '')
			+ (cx.note ? '<p class="wf-note"><b>' + (C.mode === 'sample' ? 'Bối cảnh:' : 'Người tập nhờ:') + '</b> ' + esc(cx.note) + '</p>' : '') + '</div>';
		if (C.video) {
			lh += C.embed
				? '<div class="wf-video"><iframe src="' + esc(C.embed) + '" title="Video tập giảng" allow="autoplay; encrypted-media; fullscreen" allowfullscreen loading="lazy" referrerpolicy="no-referrer"></iframe></div>'
				: (C.video_url ? '<p><a class="ws-btn" href="' + esc(C.video_url) + '" target="_blank" rel="noopener nofollow"><i class="fa-solid fa-play" aria-hidden="true"></i> Mở video ở tab mới</a></p>' : '<p class="wf-muted">Chưa có đường dẫn video.</p>');
			lh += '<p class="wf-privacy"><i class="fa-solid fa-lock" aria-hidden="true"></i> Chỉ xem trên trình duyệt: không tải về, không quay màn hình, không chia sẻ lại. Video không mở được thì báo quản trị ngay.</p>';
		}
		if (C.live && C.meeting) { lh += '<p><a class="ws-btn is-main" href="' + esc(C.meeting) + '" target="_blank" rel="noopener"><i class="fa-solid fa-video" aria-hidden="true"></i> Vào phòng họp</a></p>'; }
		if (C.video || C.live) {
			lh += '<div class="wf-clock" data-wf-clock><b data-wf-time>0:00</b><button type="button" class="ws-btn is-sm" data-wf-play><i class="fa-solid fa-play" aria-hidden="true"></i> Bắt đầu</button><button type="button" class="ws-btn is-sm" data-wf-reset title="Đặt lại">↺</button><button type="button" class="ws-btn is-sm is-main" data-wf-mark' + (RO ? ' disabled' : '') + '>Thả mốc <kbd>M</kbd></button>'
				+ '<small>' + (C.video ? 'Bấm Bắt đầu cùng lúc với video; phím M (hoặc nút) thả mốc theo đồng hồ này, sửa được sau.' : 'Bấm Bắt đầu khi vào buổi; thả mốc để ghi nhanh điều quan sát được.') + '</small></div>';
		}
		if (C.kind === 'essay' && C.content) { lh += '<div class="wf-essay" data-wf-essay>' + esc(C.content) + '</div><p class="wf-muted">Bôi đen một đoạn rồi bấm “Ghi chú đoạn này” để trích vào ghi chú.</p>'; }
		else if (C.kind === 'coach' && C.content) { lh += '<div class="wf-essay">' + esc(C.content) + '</div>'; }
		L.innerHTML = lh;
		tick();

		/* ----- cột phải: phiếu ----- */
		var rh = '';
		if (C.why_ro) { rh += '<p class="wf-ro">' + esc(C.why_ro) + '</p>'; }
		if (finished) {
			rh += resultHtml(D);
			if (C.reference) { rh += compareHtml(D, C.reference, C.result); }
			RT.innerHTML = rh;
			return;
		}
		if (C.kind === 'lesson') { rh += lessonHtml(); }
		else if (C.kind === 'coach') { rh += coachHtml(); }
		else { rh += essayHtml(); }
		rh += '<section class="wf-box wf-ai"><button type="button" class="ws-btn" data-wf-ai' + (RO ? ' disabled' : '') + '><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Dựng nháp lời nhận xét từ ghi chú của tôi</button>'
			+ '<small>AI chỉ viết lại từ mức bạn chọn và ghi chú của bạn – không tự chấm điểm, không thêm ý mới. Ô đã có chữ được giữ nguyên. Đọc lại và sửa trước khi gửi.</small><span data-wf-aimsg aria-live="polite"></span></section>';
		rh += '<section class="wf-box wf-checks"><b>Kiểm trước khi gửi</b><ul data-wf-checks></ul></section>';
		if (C.mode === 'job') { rh += '<label class="wf-confirm"><input type="checkbox" data-wf-confirm' + (RO ? ' disabled' : '') + '> Tôi xác nhận phiếu dựa trên bài giảng / buổi trao đổi thực tế; không hứa hẹn kết quả thi; không tiết lộ đề, đáp án, hướng dẫn chấm chưa công bố.</label>'; }
		rh += '<div class="wf-foot"><button type="button" class="ws-btn" data-wf-preview><i class="fa-regular fa-eye" aria-hidden="true"></i> Xem trước bản ' + (C.mode === 'job' ? 'người tập nhận' : 'gửi đi') + '</button>'
			+ '<button type="button" class="ws-btn is-main" data-wf-send' + (RO ? ' disabled' : '') + '><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> ' + (C.mode === 'job' ? 'Gửi phiếu cho người tập' : 'Gửi phiếu chấm thử') + '</button></div>'
			+ '<p class="wf-pace" data-wf-pace></p><div class="wf-modal" data-wf-modal hidden><div class="wf-modal-in"><button type="button" class="wf-x" data-wf-close aria-label="Đóng">×</button><div data-wf-prev></div></div></div>';
		RT.innerHTML = rh;
		if (RO) { $$('input,textarea,select', RT).forEach(function (i) { i.disabled = true; }); }

		function hintLine(key) {
			var h = IH[key]; if (!h) { return ''; }
			return '<small class="wf-hint"><span class="is-full">Đủ: ' + esc(h[0]) + '</span><span class="is-none">Chưa: ' + esc(h[1]) + '</span></small>';
		}
		function lessonHtml() {
			var items = D.items || {}, notes = D.notes || {};
			var g = (R.groups || []).map(function (gr, gi) {
				return '<section class="wf-g" data-g="' + esc(gr.k) + '" data-max="' + gr.max + '"><header><span class="wf-gn">' + (gi + 1) + '</span><b>' + esc(gr.name) + '</b><span class="wf-gs"><b data-gs>–</b>/' + gr.max + '</span><em class="wf-lv" data-lv>Chưa chấm</em></header>'
					+ '<ul>' + gr.items.map(function (it, ii) {
						var key = gr.k + ii, cur = items[key] || '';
						return '<li><div class="wf-it"><span>' + esc(it.text) + ' <small>' + it.points + 'đ</small></span>' + hintLine(key) + '</div><span class="wf-seg" role="radiogroup" aria-label="' + esc(it.text) + '">'
							+ [['full', 'Đủ'], ['half', 'Một phần'], ['none', 'Chưa']].map(function (s) { return '<label class="is-' + s[0] + '"><input type="radio" name="it-' + key + '" value="' + s[0] + '" data-it="' + key + '" data-pts="' + it.points + '"' + (cur === s[0] ? ' checked' : '') + '><span>' + s[1] + '</span></label>'; }).join('')
							+ '</span></li>';
					}).join('') + '</ul>'
					+ '<label class="wf-field"><span>Nhận xét nhóm <small data-need>(không bắt buộc)</small></span><textarea rows="2" maxlength="700" data-gnote="' + esc(gr.k) + '" placeholder="Quan sát → ảnh hưởng → cách sửa">' + esc(notes[gr.k] || '') + '</textarea></label>'
					+ '<div class="wf-say" data-say="' + esc(gr.k) + '"></div></section>';
			}).join('');
			var marks = D.marks && D.marks.length ? D.marks : [];
			return '<div class="wf-score"><span class="wf-ring" data-ring style="--p:0"><b data-total>0</b><small>/100</small></span><div><b>Điểm tham khảo</b><small>Chấm từng ý: Đủ = đủ điểm, Một phần = một nửa, Chưa = 0. Không phải điểm Hội đồng.</small><span class="wf-prog"><i data-prog></i></span><small data-progt></small></div></div>'
				+ (C.lead ? '<section class="wf-box wf-lead" data-leadbox><b>Tổng hợp hội đồng</b><span data-spread></span><label class="wf-field"><span>Kết luận của trưởng ban <small>(bắt buộc khi chênh trên ' + (R.panel_spread || 10) + ' điểm)</small></span><textarea rows="3" maxlength="1500" data-f="lead_note">' + esc(D.lead_note || '') + '</textarea></label></section>' : '')
				+ g
				+ ((C.video || C.live) ? '<section class="wf-box"><b>' + (C.video ? 'Mốc thời gian video' : 'Ghi nhanh trong buổi') + '</b><small>phút:giây – điều quan sát được. Nên từ 3 mốc, gồm cả điểm làm tốt.</small><div class="wf-marks" data-marks>' + marks.map(markRow).join('') + '</div><button type="button" class="ws-btn is-sm" data-addmark>+ Thêm mốc</button></section>' : '')
				+ '<section class="wf-box"><label class="wf-field"><span>Điểm mạnh nên giữ <small>(bắt buộc, từ 30 ký tự)</small></span><textarea rows="3" maxlength="1500" data-f="strengths" placeholder="2–3 điều người tập làm tốt, nói cụ thể">' + esc(D.strengths || '') + '</textarea></label></section>'
				+ fixesHtml('3 việc cần sửa nhất', 'Mỗi việc một câu, làm theo được ngay ở lần tập sau')
				+ '<section class="wf-box"><label class="wf-field"><span>Câu nên nói lại <small>(nên có – viết hẳn câu mẫu)</small></span><textarea rows="2" maxlength="1500" data-f="redo" placeholder="VD: Thay vì “các em hiểu chưa?”, hỏi “Em nào nêu được…?”">' + esc(D.redo || '') + '</textarea></label></section>';
		}
		function fixesHtml(title, sub) {
			return '<section class="wf-box"><b>' + esc(title) + '</b><small>' + esc(sub) + '</small>' + [0, 1, 2].map(function (i) { return '<label class="wf-fix"><span>' + (i + 1) + '</span><input type="text" maxlength="400" data-fix="' + i + '" value="' + esc((D.fixes || [])[i] || '') + '"></label>'; }).join('') + '</section>';
		}
		function coachHtml() {
			var weak = D.weak || [];
			return '<section class="wf-box"><label class="wf-field"><span>Tình trạng hiện tại <small>(bắt buộc, từ 30 ký tự)</small></span><small class="wf-hint">' + esc(CH.current || '') + '</small><textarea rows="3" maxlength="1500" data-f="current">' + esc(D.current || '') + '</textarea></label></section>'
				+ '<section class="wf-box"><b>Phần còn yếu</b><small>Bấm để chọn, hoặc gõ rồi Enter để thêm (1–6 phần).</small><div class="wf-tags" data-tags>' + weak.map(tag).join('') + '</div>'
				+ '<div class="wf-say">' + (CH.weak || []).map(function (w) { return '<button type="button" data-addtag="' + esc(w) + '">' + esc(w) + '</button>'; }).join('') + '</div><input type="text" maxlength="200" data-tagin placeholder="Phần khác…"></section>'
				+ '<section class="wf-box"><label class="wf-field"><span>Kế hoạch ôn theo tuần <small>(bắt buộc, từ 60 ký tự)</small></span><small class="wf-hint">' + esc(CH.plan || '') + '</small><textarea rows="6" maxlength="3000" data-f="plan">' + esc(D.plan || '') + '</textarea></label></section>'
				+ '<section class="wf-box"><label class="wf-field"><span>Kinh nghiệm làm bài</span><small class="wf-hint">' + esc(CH.tips || '') + '</small><textarea rows="3" maxlength="1500" data-f="tips">' + esc(D.tips || '') + '</textarea></label>'
				+ '<label class="wf-field"><span>Tài liệu, đề nên dùng trên Công Viên Chức</span><small class="wf-hint">' + esc(CH.resources || '') + '</small><textarea rows="2" maxlength="1000" data-f="resources">' + esc(D.resources || '') + '</textarea></label></section>'
				+ fixesHtml('3 việc làm ngay', 'Bắt đầu được trong 24 giờ');
		}
		function essayHtml() {
			return '<section class="wf-box"><label class="wf-field"><span>Điểm tham khảo (thang 100)</span><input type="number" min="0" max="100" step="1" data-f="total" value="' + esc(D.total != null ? D.total : '') + '"></label></section>'
				+ '<section class="wf-box"><label class="wf-field"><span>Ghi chú khi đọc bài</span><textarea rows="5" maxlength="4000" data-f="notes" placeholder="Trích đoạn, nêu đúng / sai, căn cứ">' + esc(D.notes || '') + '</textarea></label></section>'
				+ '<section class="wf-box"><label class="wf-field"><span>Điểm mạnh <small>(từ 30 ký tự)</small></span><textarea rows="3" maxlength="1500" data-f="strengths">' + esc(D.strengths || '') + '</textarea></label></section>'
				+ fixesHtml('3 việc cần sửa', 'Mỗi việc một câu, có căn cứ');
		}
		function tag(w) { return '<span>' + esc(w) + '<button type="button" data-deltag aria-label="Bỏ">×</button></span>'; }
		function markRow(m) { return '<div class="wf-mark"><input type="text" inputmode="numeric" placeholder="12:05" maxlength="8" data-mt value="' + esc(m.t || '') + '"><input type="text" maxlength="300" placeholder="Điều quan sát được" data-mn value="' + esc(m.note || '') + '"><button type="button" data-delmark aria-label="Xóa mốc">×</button></div>'; }

		/* ----- thu thập + tô ----- */
		function collect() {
			var out = { fixes: $$('[data-fix]', RT).map(function (i) { return i.value.trim(); }) };
			$$('[data-f]', RT).forEach(function (t) { out[t.getAttribute('data-f')] = t.value.trim(); });
			if (C.kind === 'coach') { out.weak = $$('[data-tags] > span', RT).map(function (s) { return s.firstChild.nodeValue.trim(); }); return out; }
			if (C.kind === 'essay') { out.total = out.total === '' ? null : +out.total; return out; }
			out.items = {}; out.notes = {}; out.groups = {}; var total = 0, rated = 0, all = 0;
			$$('.wf-g', RT).forEach(function (g) {
				var k = g.getAttribute('data-g'), max = +g.getAttribute('data-max'), s = 0, n = 0, c = 0;
				$$('input[data-it]', g).forEach(function (r) { if (r.value === 'full') { c++; } if (r.checked) { out.items[r.getAttribute('data-it')] = r.value; n++; s += r.value === 'full' ? +r.getAttribute('data-pts') : (r.value === 'half' ? r.getAttribute('data-pts') / 2 : 0); } });
				s = Math.round(s * 2) / 2; out.notes[k] = $('[data-gnote]', g).value.trim();
				var done = n === c; all += c; rated += n;
				out.groups[k] = done ? { score: s, note: out.notes[k] } : null; if (done) { total += s; }
				g._s = { s: s, done: done, max: max, n: n };
			});
			out.total = total; out._rated = rated; out._all = all;
			out.marks = $$('.wf-mark', RT).map(function (m) { return { t: $('[data-mt]', m).value.trim(), note: $('[data-mn]', m).value.trim() }; }).filter(function (m) { return m.t || m.note; });
			return out;
		}
		function payload(d) {
			if (C.kind === 'coach') { return { current: d.current, weak: d.weak, plan: d.plan, tips: d.tips, resources: d.resources, fixes: d.fixes }; }
			if (C.kind === 'essay') { return { total: d.total, strengths: d.strengths, fixes: d.fixes, notes: d.notes }; }
			var groups = {}; Object.keys(d.groups).forEach(function (k) { if (d.groups[k]) { groups[k] = d.groups[k]; } });
			return { groups: groups, strengths: d.strengths, fixes: d.fixes, marks: d.marks, redo: d.redo, lead_note: d.lead_note || '' };
		}
		var spread = 0;
		function paint() {
			var d = collect();
			if (C.kind === 'lesson') {
				$$('.wf-g', RT).forEach(function (g) {
					var x = g._s, lv = x.n ? level(x.s / (x.n ? 1 : 1), x.max) : '';
					// mức tạm tính khi chưa chấm hết: theo tỷ lệ trên các ý đã chấm
					if (x.n && !x.done) { var got = 0, mx = 0; $$('input[data-it]:checked', g).forEach(function (r) { var p = +r.getAttribute('data-pts'); mx += p; got += r.value === 'full' ? p : (r.value === 'half' ? p / 2 : 0); }); lv = level(got, mx); }
					$('[data-gs]', g).textContent = x.done ? num(x.s) : '–';
					var l = $('[data-lv]', g); l.textContent = x.done ? LV[lv] : (x.n ? 'tạm ' + LV[lv] : 'Chưa chấm'); l.className = 'wf-lv' + (lv ? ' is-' + lv : '');
					g.classList.toggle('is-done', x.done); g.setAttribute('data-level', x.done ? lv : '');
					var need = $('[data-need]', g); need.textContent = x.done && lv === 'fix' ? '(bắt buộc – mức Cần sửa, từ 15 ký tự)' : '(không bắt buộc)'; need.classList.toggle('is-req', x.done && lv === 'fix');
					var say = $('[data-say]', g), arr = lv && SAY[g.getAttribute('data-g')] ? (SAY[g.getAttribute('data-g')][lv] || []) : [];
					if (say.getAttribute('data-lvl') !== lv) { say.setAttribute('data-lvl', lv); say.innerHTML = arr.length ? '<small>Câu gợi ý (' + LV[lv] + '):</small>' + arr.map(function (t) { return '<button type="button" data-say-add="' + esc(t) + '">' + esc(t) + '</button>'; }).join('') : ''; }
				});
				var ring = $('[data-ring]', RT); ring.style.setProperty('--p', Math.round(d.total)); $('[data-total]', RT).textContent = num(d.total);
				$('[data-prog]', RT).style.width = (d._all ? 100 * d._rated / d._all : 0) + '%';
				$('[data-progt]', RT).textContent = 'Đã chấm ' + d._rated + '/' + d._all + ' ý';
				var lb = $('[data-leadbox]', RT);
				if (lb) {
					var all = (C.panel || []).concat(d._rated === d._all ? [d.total] : []); spread = all.length >= 2 ? Math.max.apply(null, all) - Math.min.apply(null, all) : 0;
					$('[data-spread]', lb).innerHTML = ' Điểm: ' + (all.length ? all.map(num).join(' · ') : 'chờ giám khảo') + (all.length >= 2 ? ' — chênh <b>' + num(spread) + '</b>' : '');
					lb.classList.toggle('is-warn', spread > (R.panel_spread || 10));
				}
			}
			checks(d); flowPaint(d);
			return d;
		}
		function problems(d) {
			var block = [], warn = [];
			var cf = $('[data-wf-confirm]', RT);
			var fx = d.fixes.filter(function (f) { return f.length >= 8; }).length;
			if (C.kind === 'lesson') {
				block.push([d._rated === d._all, 'Chấm đủ ' + d._all + ' ý (còn ' + (d._all - d._rated) + ')']);
				var miss = $$('.wf-g', RT).filter(function (g) { return g.getAttribute('data-level') === 'fix' && $('[data-gnote]', g).value.trim().length < 15; }).map(function (g) { return $('header b', g).textContent; });
				block.push([!miss.length, miss.length ? 'Nhóm Cần sửa cần nhận xét: ' + miss.join(', ') : 'Mọi nhóm Cần sửa đều có nhận xét']);
				block.push([(d.strengths || '').length >= 30, 'Điểm mạnh từ 30 ký tự']);
				block.push([fx >= 3, 'Đủ 3 việc cần sửa (mỗi việc từ 8 ký tự)']);
				if (C.lead) { block.push([spread <= (R.panel_spread || 10) || (d.lead_note || '').length >= 30, 'Trưởng ban ghi kết luận khi điểm chênh trên ' + (R.panel_spread || 10)]); }
				if (C.video) { warn.push([d.marks.filter(function (m) { return m.t && m.note; }).length >= 3, 'Có từ 3 mốc thời gian video']); }
				var clash = $$('.wf-g', RT).filter(function (g) { return g.getAttribute('data-level') === 'good' && /(chưa |cần sửa|không có|thiếu )/i.test($('[data-gnote]', g).value); }).map(function (g) { return $('header b', g).textContent; });
				warn.push([!clash.length, clash.length ? 'Mức Tốt nhưng nhận xét nói chưa đạt: ' + clash.join(', ') + ' – xem lại' : 'Mức chấm và lời nhận xét khớp nhau']);
			} else if (C.kind === 'coach') {
				block.push([(d.current || '').length >= 30, 'Tình trạng hiện tại từ 30 ký tự']);
				block.push([d.weak.length > 0, 'Ít nhất 1 phần còn yếu']);
				block.push([(d.plan || '').length >= 60, 'Kế hoạch ôn từ 60 ký tự']);
				block.push([fx >= 3, 'Đủ 3 việc làm ngay (mỗi việc từ 8 ký tự)']);
			} else {
				block.push([d.total !== null && d.total >= 0 && d.total <= 100, 'Có điểm tham khảo 0–100']);
				block.push([(d.strengths || '').length >= 30, 'Điểm mạnh từ 30 ký tự']);
				block.push([fx >= 3, 'Đủ 3 việc cần sửa']);
			}
			var text = JSON.stringify(payload(d)).toLowerCase(), hit = BAN.filter(function (b) { return text.indexOf(String(b).toLowerCase()) >= 0; });
			hit = hit.concat(/(\b0\d{9}\b|\b\+?84\d{9}\b)/.test(text.replace(/[ .]/g, '')) ? ['số điện thoại'] : []);
			block.push([!hit.length, hit.length ? 'Bỏ cụm không được dùng: ' + hit.join(', ') : 'Không có cam kết đỗ, liên hệ riêng hay đề thật']);
			if (cf) { block.push([cf.checked, 'Tick ô xác nhận']); }
			return { block: block, warn: warn };
		}
		function checks(d) {
			var ul = $('[data-wf-checks]', RT); if (!ul) { return; }
			var p = problems(d);
			ul.innerHTML = p.block.map(function (x) { return '<li class="' + (x[0] ? 'is-ok' : 'is-bad') + '">' + esc(x[1]) + '</li>'; }).join('') + p.warn.map(function (x) { return '<li class="' + (x[0] ? 'is-ok' : 'is-warn') + '">' + esc(x[1]) + '</li>'; }).join('');
		}
		function flowPaint(d) {
			var s = 2;
			if (C.kind === 'lesson') { s = d._rated ? 3 : 2; if (d._rated === d._all) { s = 4; } if (d.fixes.filter(function (f) { return f.length >= 8; }).length >= 3) { s = 5; } }
			else { s = d.fixes.filter(function (f) { return f.length >= 8; }).length >= 3 ? 5 : 3; }
			flow.forEach(function (li, i) { li.classList.toggle('is-done', i + 1 < s); li.classList.toggle('is-on', i + 1 === s); });
		}

		/* ----- lưu dở: máy chủ + trình duyệt ----- */
		var dirty = false, tS = null;
		function save() {
			if (RO || VIEW_AS || !dirty) { return; }
			dirty = false;
			var d = collect();
			try { localStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {}
			saveEl.textContent = 'Đang lưu…';
			post({ op: C.mode === 'job' ? 'job_draft' : 'trial_draft', id: C.id, review: d }).then(function (j) {
				saveEl.textContent = j && j.success ? 'Đã lưu lên máy chủ lúc ' + hhmm(Date.now() / 1000) : ('Chưa lưu được: ' + ((j && j.data && j.data.message) || 'thử lại'));
				if (!(j && j.success)) { dirty = true; }
			}).catch(function () { saveEl.textContent = 'Mất mạng – phiếu vẫn giữ trên máy này'; dirty = true; });
		}
		function touched() { dirty = true; paint(); clearTimeout(tS); tS = setTimeout(save, 2000); }
		setInterval(save, 10000);
		window.addEventListener('beforeunload', function () { if (dirty) { save(); } });
		RT.addEventListener('input', touched);
		RT.addEventListener('change', touched);

		/* ----- thao tác trong phiếu ----- */
		RT.addEventListener('click', function (e) {
			var b = e.target.closest('button'); if (!b) { return; }
			if (b.hasAttribute('data-say-add')) {
				var g = b.closest('.wf-g'), ta = $('[data-gnote]', g); ta.value = (ta.value ? ta.value.replace(/\s+$/, '') + ' ' : '') + b.getAttribute('data-say-add'); touched(); ta.focus();
			} else if (b.hasAttribute('data-addmark')) { addMark('', ''); }
			else if (b.hasAttribute('data-delmark')) { b.closest('.wf-mark').remove(); touched(); }
			else if (b.hasAttribute('data-addtag')) { addTag(b.getAttribute('data-addtag')); }
			else if (b.hasAttribute('data-deltag')) { b.parentNode.remove(); touched(); }
			else if (b.hasAttribute('data-wf-ai')) { ai(b); }
			else if (b.hasAttribute('data-wf-preview')) { preview(); }
			else if (b.hasAttribute('data-wf-close')) { $('[data-wf-modal]', RT).hidden = true; }
			else if (b.hasAttribute('data-wf-send')) { send(b); }
		});
		var tin = $('[data-tagin]', RT);
		if (tin) { tin.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); if (tin.value.trim()) { addTag(tin.value.trim()); tin.value = ''; } } }); }
		function addTag(w) { var t = $('[data-tags]', RT); if (!t || $$('span', t).length >= 6 || $$('span', t).some(function (s) { return s.firstChild.nodeValue.trim() === w; })) { return; } t.insertAdjacentHTML('beforeend', tag(w)); touched(); }
		function addMark(t, note) {
			var box = $('[data-marks]', RT); if (!box) { return; }
			box.insertAdjacentHTML('beforeend', markRow({ t: t, note: note }));
			var last = box.lastElementChild; $('[data-mn]', last).focus(); touched();
		}

		/* ----- đồng hồ + phím M ----- */
		var clock = $('[data-wf-clock]', L), run = false, base = 0, from = 0;
		function secs() { return Math.floor(base + (run ? (Date.now() - from) / 1000 : 0)); }
		function fmt(s) { var hh = Math.floor(s / 3600), mm = Math.floor(s % 3600 / 60), ss = s % 60; return (hh ? hh + ':' + ('0' + mm).slice(-2) : mm) + ':' + ('0' + ss).slice(-2); }
		if (clock) {
			setInterval(function () { $('[data-wf-time]', clock).textContent = fmt(secs()); }, 500);
			$('[data-wf-play]', clock).addEventListener('click', function () { if (run) { base = secs(); run = false; } else { from = Date.now(); run = true; } this.innerHTML = run ? '<i class="fa-solid fa-pause" aria-hidden="true"></i> Dừng' : '<i class="fa-solid fa-play" aria-hidden="true"></i> Tiếp'; });
			$('[data-wf-reset]', clock).addEventListener('click', function () { base = 0; from = Date.now(); });
			$('[data-wf-mark]', clock).addEventListener('click', function () { addMark(fmt(secs()), ''); });
			document.addEventListener('keydown', function (e) {
				if (RO || e.ctrlKey || e.metaKey || e.altKey || (e.key !== 'm' && e.key !== 'M')) { return; }
				var t = e.target; if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) { return; }
				e.preventDefault(); addMark(fmt(secs()), '');
			});
		}

		/* ----- bài viết: trích đoạn vào ghi chú ----- */
		var essayBox = $('[data-wf-essay]', L), qbtn = null;
		if (essayBox && !RO) {
			essayBox.addEventListener('mouseup', function () {
				var sel = window.getSelection(), txt = sel ? String(sel).trim() : '';
				if (qbtn) { qbtn.remove(); qbtn = null; }
				if (txt.length < 4) { return; }
				qbtn = document.createElement('button'); qbtn.type = 'button'; qbtn.className = 'ws-btn is-sm wf-quote'; qbtn.textContent = 'Ghi chú đoạn này';
				qbtn.addEventListener('click', function () { var ta = $('[data-f="notes"]', RT); if (ta) { ta.value += (ta.value ? '\n' : '') + '“' + txt.slice(0, 300) + '” – '; touched(); ta.focus(); } qbtn.remove(); qbtn = null; });
				essayBox.parentNode.insertBefore(qbtn, essayBox.nextSibling);
			});
		}

		/* ----- AI dựng nháp ----- */
		function ai(btn) {
			var msg = $('[data-wf-aimsg]', RT); btn.disabled = true; msg.textContent = 'AI đang viết lại từ ghi chú của bạn (10–40 giây)…';
			post({ op: 'ai', ctx: C.mode === 'sample' ? 'sample' : 'job', id: C.id, review: collect() }).then(function (j) {
				btn.disabled = false;
				if (!(j && j.success)) { msg.textContent = (j && j.data && j.data.message) || 'AI chưa dựng được nháp.'; return; }
				var a = j.data.data || {}, filled = 0;
				var put = function (sel, v) { var el = $(sel, RT); if (el && v && !el.value.trim()) { el.value = v; el.classList.add('is-ai'); filled++; } };
				put('[data-f="strengths"]', a.strengths); put('[data-f="redo"]', a.redo); put('[data-f="current"]', a.current); put('[data-f="plan"]', a.plan); put('[data-f="tips"]', a.tips);
				(a.fixes || []).forEach(function (f, i) { put('[data-fix="' + i + '"]', f); });
				Object.keys(a.notes || {}).forEach(function (k) { put('[data-gnote="' + k + '"]', a.notes[k]); });
				msg.textContent = filled ? 'Đã điền ' + filled + ' ô còn trống (viền tím). Đọc lại và sửa cho đúng giọng của bạn.' + (a.cost_vnd ? ' Lần này tốn khoảng ' + a.cost_vnd + ' đồng.' : '') : 'Các ô đã có chữ nên không thay. Xóa ô muốn AI viết rồi bấm lại.';
				touched();
			}).catch(function () { btn.disabled = false; msg.textContent = 'Lỗi mạng, thử lại.'; });
		}

		/* ----- xem trước + gửi ----- */
		function resultHtml(r) {
			var h = '<div class="wf-result">';
			if ((r.type || C.kind) === 'lesson') {
				h += '<p class="wf-big">' + num(r.total || 0) + '<small>/100 · điểm tham khảo</small></p>';
				(R.groups || []).forEach(function (g) { var x = (r.groups || {})[g.k]; if (x) { h += '<div class="wf-rg"><b>' + esc(g.name) + '</b><span>' + num(x.score) + '/' + g.max + ' · ' + (LV[x.level || level(x.score, g.max)] || '') + '</span>' + (x.note ? '<p>' + esc(x.note) + '</p>' : '') + '</div>'; } });
				if (r.strengths) { h += '<h4>Điểm mạnh nên giữ</h4><p>' + esc(r.strengths) + '</p>'; }
			} else if ((r.type || C.kind) === 'coach') {
				h += '<h4>Tình trạng hiện tại</h4><p>' + esc(r.current) + '</p><h4>Phần còn yếu</h4><p>' + esc((r.weak || []).join(' · ')) + '</p><h4>Kế hoạch ôn</h4><p class="wf-pre">' + esc(r.plan) + '</p>';
			} else {
				h += '<p class="wf-big">' + esc(r.total) + '<small>/100 · điểm tham khảo</small></p>' + (r.strengths ? '<h4>Điểm mạnh</h4><p>' + esc(r.strengths) + '</p>' : '');
			}
			if (r.fixes && r.fixes.length) { h += '<h4>' + ((r.type || C.kind) === 'coach' ? '3 việc làm ngay' : '3 việc cần sửa') + '</h4><ol>' + r.fixes.filter(Boolean).map(function (f) { return '<li>' + esc(f) + '</li>'; }).join('') + '</ol>'; }
			if (r.marks && r.marks.length) { h += '<h4>Mốc thời gian</h4><ul>' + r.marks.map(function (m) { return '<li><b>' + esc(m.t) + '</b> ' + esc(m.note) + '</li>'; }).join('') + '</ul>'; }
			if (r.redo) { h += '<h4>Câu nên nói lại</h4><p>' + esc(r.redo) + '</p>'; }
			if (r.tips) { h += '<h4>Kinh nghiệm làm bài</h4><p>' + esc(r.tips) + '</p>'; }
			if (r.lead_note) { h += '<h4>Kết luận của trưởng ban</h4><p>' + esc(r.lead_note) + '</p>'; }
			return h + '<p class="wf-muted">Điểm luyện tập của Công Viên Chức, không phải điểm của Hội đồng tuyển dụng.</p></div>';
		}
		function compareHtml(mine, ref, res) {
			var h = '<section class="wf-box wf-cmp"><b>So với phiếu chuẩn</b>';
			if (res && res.deviation != null) { h += '<p class="wf-dev">Bạn lệch <b>' + num(res.deviation) + '</b> điểm so với phiếu chuẩn' + (C.kind === 'lesson' ? ' (cộng độ lệch của 7 nhóm, thang 100). Dưới 10 là sát; 10–20 nên xem lại các nhóm lệch nhiều; trên 20 nên đọc lại mô tả từng ý.' : '.') + '</p>'; }
			if (C.kind === 'lesson' && ref.groups) {
				h += '<table><thead><tr><th>Nhóm</th><th>Bạn</th><th>Chuẩn</th></tr></thead><tbody>' + (R.groups || []).map(function (g) { var a = (mine.groups || {})[g.k] || {}, b = ref.groups[g.k] || {}, d = Math.abs((a.score || 0) - (b.score || 0)); return '<tr class="' + (d >= 3 ? 'is-far' : '') + '"><td>' + esc(g.name) + '</td><td>' + num(a.score || 0) + '</td><td>' + num(b.score || 0) + '</td></tr>' + (b.note ? '<tr class="wf-refnote"><td colspan="3">Chuẩn: ' + esc(b.note) + '</td></tr>' : ''); }).join('') + '</tbody></table>';
			}
			h += '<details open><summary>Phiếu chuẩn đầy đủ</summary>' + resultHtml(ref) + '</details></section>';
			return h;
		}
		function preview() {
			var d = paint(), p = payload(d); p.type = C.kind;
			if (C.kind === 'lesson') { Object.keys(p.groups).forEach(function (k) { var g = (R.groups || []).filter(function (x) { return x.k === k; })[0]; p.groups[k].level = level(p.groups[k].score, g ? g.max : 1); }); p.total = d.total; }
			$('[data-wf-prev]', RT).innerHTML = '<h3>' + (C.mode === 'job' ? 'Bản người tập nhận' : 'Bản sẽ gửi') + '</h3>' + resultHtml(p);
			$('[data-wf-modal]', RT).hidden = false;
		}
		function send(btn) {
			var d = paint(), p = problems(d), bad = p.block.filter(function (x) { return !x[0]; });
			if (bad.length) { $('.wf-checks', RT).scrollIntoView({ behavior: 'smooth', block: 'center' }); $('.wf-checks', RT).classList.add('is-shake'); setTimeout(function () { $('.wf-checks', RT).classList.remove('is-shake'); }, 600); return; }
			var w = p.warn.filter(function (x) { return !x[0]; });
			if (w.length && !window.confirm('Còn lưu ý: ' + w.map(function (x) { return x[1]; }).join('; ') + '. Vẫn gửi?')) { return; }
			btn.disabled = true; dirty = false;
			if (C.mode === 'job') {
				var f = document.createElement('form'); f.method = 'post'; f.action = C.submit.url;
				[['action', 'cvc_pw_review'], ['_wpnonce', C.submit.nonce], ['id', C.id], ['confirm', '1'], ['review_json', JSON.stringify(payload(d))]].forEach(function (x) { var i = document.createElement('input'); i.type = 'hidden'; i.name = x[0]; i.value = x[1]; f.appendChild(i); });
				document.body.appendChild(f);
				try { localStorage.removeItem(KEY); } catch (e) {}
				f.submit();
				return;
			}
			saveEl.textContent = 'Đang gửi…';
			post({ op: 'trial_submit', id: C.id, review: payload(d) }).then(function (j) {
				if (j && j.success) { try { localStorage.removeItem(KEY); } catch (e) {} location.reload(); return; }
				btn.disabled = false; saveEl.textContent = (j && j.data && j.data.message) || 'Chưa gửi được.';
			}).catch(function () { btn.disabled = false; saveEl.textContent = 'Lỗi mạng, thử lại.'; });
		}

		/* ----- nhịp chấm ----- */
		var pace = $('[data-wf-pace]', RT);
		if (pace && !RO) { setInterval(function () { var m = Math.floor((Date.now() - t0) / 60000); pace.textContent = 'Bạn đã mở khung chấm ' + m + ' phút' + (C.video ? ' · gợi ý khoảng 25 phút cho video 15 phút' : '') + '.'; }, 15000); }
		paint();
	}
})();
