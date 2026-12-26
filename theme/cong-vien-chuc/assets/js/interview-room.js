/* Phòng luyện phỏng vấn vòng 2 (26/12/2026, P3). Chạy hoàn toàn trên trình duyệt; AI nhận xét qua admin-ajax (cần đăng nhập). */
(function () {
	'use strict';
	var C = window.CVC_IR || {}, D = C.data || {}, app = document.querySelector('[data-ir-app]');
	if (!app || !D.questions) { if (app) { app.innerHTML = '<p class="ir-note">Chưa tải được ngân hàng câu hỏi. Hãy tải lại trang sau ít phút.</p>'; } return; }
	var SR = window.SpeechRecognition || window.webkitSpeechRecognition || null;
	var CRIT = {}; (D.criteria || []).forEach(function (c) { CRIT[c.k] = c; });
	var SECT = {}; (D.sectors || []).forEach(function (s) { SECT[s.code] = s.label; });
	var KIND = { mo_dau: 'Câu mở đầu', nghiep_vu: 'Câu nghiệp vụ', tinh_huong: 'Câu tình huống' };
	var LV = { tot: 'Tốt', dat: 'Đạt', can_sua: 'Cần sửa', chua_ro: 'Chưa đủ dữ liệu' };
	var S = { sector: SECT[C.vt] ? C.vt : 'QLDA', prep: 15, ans: [15, 20, 30].indexOf(+C.pv) >= 0 ? +C.pv : 30, speech: !!SR, phase: 'setup', q: [], notes: [], answers: [], secs: [], i: 0, self: {}, ticks: {} };
	var timer = null, sr = null, srStop = false, interim = '', tStart = 0, qStart = 0, deadline = 0;

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function Q(id) { return D.questions.filter(function (x) { return x.id === id; })[0]; }
	function mmss(s) { s = Math.max(0, Math.round(s)); return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); }
	function save() { try { localStorage.setItem('cvc_ir_last', JSON.stringify({ t: Date.now(), S: S })); } catch (e) { /* bỏ qua */ } }
	function pick(a) { return a[Math.floor(Math.random() * a.length)]; }
	function pool(kind, sec) { return D.questions.filter(function (x) { return x.kind === kind && x.sector === sec; }); }
	function tags(q) { return '<div class="ir-tags">' + (q.focus || []).map(function (k) { return '<span>' + esc((CRIT[k] || {}).name || k) + '</span>'; }).join('') + '</div>'; }
	function chars() { return S.answers.reduce(function (a, t) { return a + (t || '').trim().length; }, 0); }

	function draw() {
		var m = pick(pool('mo_dau', '*'));
		var nv = pool('nghiep_vu', S.sector); if (!nv.length) { nv = pool('nghiep_vu', 'CHUNG'); }
		var own = pool('tinh_huong', S.sector), gen = pool('tinh_huong', '*');
		var th = own.length && Math.random() < 0.7 ? pick(own) : pick(gen);
		S.q = [m.id, pick(nv).id, th.id]; S.notes = ['', '', '']; S.answers = ['', '', '']; S.secs = [0, 0, 0]; S.i = 0; S.self = {}; S.ticks = {};
	}
	function stopTimer() { if (timer) { clearInterval(timer); timer = null; } }

	// ---- Bước 1: chọn vị trí
	function setup() {
		stopTimer(); stopSpeech(); S.phase = 'setup';
		var last = null; try { last = JSON.parse(localStorage.getItem('cvc_ir_last') || 'null'); } catch (e) { last = null; }
		var h = '<p class="ir-step">Bước 1 / 4</p><h2>Chọn vị trí dự tuyển</h2><div class="ir-chips" role="group" aria-label="Vị trí">';
		(D.sectors || []).forEach(function (s) { h += '<button type="button" class="ir-chip" data-sec="' + esc(s.code) + '" aria-pressed="' + (s.code === S.sector) + '">' + esc(s.label) + '</button>'; });
		h += '</div><div class="ir-row"><label class="ir-f" for="ir-prep">Thời gian chuẩn bị<select id="ir-prep">' + [10, 15].map(function (m) { return '<option value="' + m + '"' + (m === S.prep ? ' selected' : '') + '>' + m + ' phút</option>'; }).join('') + '</select></label>'
			+ '<label class="ir-f" for="ir-ans">Thời gian trả lời<select id="ir-ans">' + [15, 20, 30].map(function (m) { return '<option value="' + m + '"' + (m === S.ans ? ' selected' : '') + '>' + m + ' phút</option>'; }).join('') + '</select></label></div>'
			+ (SR ? '<label class="ir-f" style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" id="ir-sp"' + (S.speech ? ' checked' : '') + '> Ghi lời nói thành chữ (trình duyệt sẽ xin quyền dùng micro)</label>'
				: '<p class="ir-note">Trình duyệt này chưa hỗ trợ ghi giọng nói thành chữ (nên dùng Chrome hoặc Edge). Bạn vẫn luyện được: nói to trả lời, sau đó gõ lại ý chính để tự chấm.</p>')
			+ '<div class="ir-acts"><button type="button" class="ir-btn is-gold" id="ir-draw">Bốc thăm phiếu 3 câu</button>'
			+ (last && last.S && last.S.phase === 'review' && Date.now() - last.t < 864e5 ? '<button type="button" class="ir-btn is-ghost" id="ir-resume">Mở lại lượt vừa luyện</button>' : '') + '</div>'
			+ (C.li ? '<div id="ir-hist" class="ir-hist"></div>' : '');
		app.innerHTML = h;
		app.querySelectorAll('[data-sec]').forEach(function (b) { b.onclick = function () { S.sector = b.getAttribute('data-sec'); app.querySelectorAll('[data-sec]').forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); }; });
		app.querySelector('#ir-draw').onclick = function () {
			S.prep = +app.querySelector('#ir-prep').value; S.ans = +app.querySelector('#ir-ans').value;
			var sp = app.querySelector('#ir-sp'); S.speech = !!(sp && sp.checked);
			draw(); prep();
		};
		var rs = app.querySelector('#ir-resume'); if (rs) { rs.onclick = function () { S = last.S; review(); }; }
		if (C.li) { history(); }
	}

	// ---- Bước 2: chuẩn bị
	function prep() {
		S.phase = 'prep'; save();
		var h = '<div class="ir-bar" id="ir-bar"><span>Chuẩn bị</span><b id="ir-t">' + mmss(S.prep * 60) + '</b></div><p class="ir-step">Bước 2 / 4 · ' + esc(SECT[S.sector] || '') + '</p>'
			+ '<div class="ir-card"><h3>Phiếu bốc thăm</h3><p class="ir-note">Ghi 3–4 ý chính cho mỗi câu. Khi hết giờ chuẩn bị, phòng tự chuyển sang phần trả lời.</p></div>';
		S.q.forEach(function (id, i) {
			var q = Q(id);
			h += '<div class="ir-q"><h4>Câu ' + (i + 1) + ' · ' + esc(KIND[q.kind]) + '</h4><p class="q">' + esc(q.q) + '</p>' + tags(q)
				+ '<label class="ir-note" for="ir-n' + i + '">Ý chính của bạn</label><textarea class="ir-ta" style="min-height:80px" id="ir-n' + i + '" data-n="' + i + '">' + esc(S.notes[i]) + '</textarea></div>';
		});
		h += '<div class="ir-acts"><button type="button" class="ir-btn is-gold" id="ir-go">Vào trả lời ngay</button><button type="button" class="ir-btn is-ghost" id="ir-re">Bốc lại</button></div>';
		app.innerHTML = h;
		app.querySelectorAll('[data-n]').forEach(function (t) { t.oninput = function () { S.notes[+t.getAttribute('data-n')] = t.value; save(); }; });
		app.querySelector('#ir-go').onclick = answer;
		app.querySelector('#ir-re').onclick = function () { draw(); prep(); };
		deadline = Date.now() + S.prep * 60000; stopTimer();
		timer = setInterval(function () {
			var left = (deadline - Date.now()) / 1000, el = app.querySelector('#ir-t'), bar = app.querySelector('#ir-bar');
			if (!el) { stopTimer(); return; }
			el.textContent = mmss(left); bar.className = 'ir-bar' + (left < 60 ? ' is-bad' : left < 180 ? ' is-warn' : '');
			if (left <= 0) { answer(); }
		}, 500);
		window.scrollTo({ top: app.getBoundingClientRect().top + window.scrollY - 12, behavior: 'smooth' });
	}

	// ---- Bước 3: trả lời
	function answer() {
		stopTimer(); S.phase = 'answer'; S.i = 0; tStart = Date.now(); qStart = Date.now(); deadline = tStart + S.ans * 60000;
		showQ(); startSpeech();
		timer = setInterval(tick, 500);
	}
	function tick() {
		var left = (deadline - Date.now()) / 1000, el = app.querySelector('#ir-t'), bar = app.querySelector('#ir-bar'), qs = app.querySelector('#ir-qs');
		if (el) { el.textContent = mmss(left); bar.className = 'ir-bar' + (left < 60 ? ' is-bad' : left < 300 ? ' is-warn' : ''); }
		if (qs) { qs.textContent = mmss(S.secs[S.i] + (Date.now() - qStart) / 1000); }
		if (left <= 0) { finishAnswer(true); }
	}
	function bank() { S.secs[S.i] += Math.round((Date.now() - qStart) / 1000); qStart = Date.now(); }
	function showQ() {
		var q = Q(S.q[S.i]), last = S.i === S.q.length - 1;
		app.innerHTML = '<div class="ir-bar" id="ir-bar"><span>Trả lời · câu ' + (S.i + 1) + '/' + S.q.length + ' · <span id="ir-qs">0:00</span></span><b id="ir-t">' + mmss((deadline - Date.now()) / 1000) + '</b></div>'
			+ '<p class="ir-step">Bước 3 / 4</p><div class="ir-q"><h4>Câu ' + (S.i + 1) + ' · ' + esc(KIND[q.kind]) + '</h4><p class="q">' + esc(q.q) + '</p>'
			+ (S.notes[S.i] ? '<p class="ir-note"><b>Ý bạn đã chuẩn bị:</b> ' + esc(S.notes[S.i]) + '</p>' : '')
			+ (S.speech ? '<p class="ir-live"><span class="ir-mic">Đang ghi lời nói</span> <span id="ir-int"></span></p>' : '<p class="ir-note">Hãy nói to câu trả lời như trước Hội đồng, sau đó gõ lại ý chính vào ô dưới.</p>')
			+ '<label class="ir-note" for="ir-a">Lời trả lời (sửa được)</label><textarea class="ir-ta" id="ir-a" style="min-height:160px">' + esc(S.answers[S.i]) + '</textarea></div>'
			+ '<div class="ir-acts">' + (S.i > 0 ? '<button type="button" class="ir-btn is-ghost" id="ir-prev">← Câu trước</button>' : '')
			+ '<button type="button" class="ir-btn is-gold" id="ir-next">' + (last ? 'Kết thúc phần trả lời' : 'Câu tiếp theo →') + '</button></div>';
		var ta = app.querySelector('#ir-a'); ta.oninput = function () { S.answers[S.i] = ta.value; save(); };
		app.querySelector('#ir-next').onclick = function () { bank(); if (last) { finishAnswer(false); } else { S.i++; interim = ''; showQ(); } };
		var pv = app.querySelector('#ir-prev'); if (pv) { pv.onclick = function () { bank(); S.i--; interim = ''; showQ(); }; }
	}
	function finishAnswer(timeout) { if (S.phase !== 'answer') { return; } bank(); stopTimer(); stopSpeech(); S.timeout = !!timeout; review(); }

	function startSpeech() {
		if (!S.speech || !SR) { return; }
		try { sr = new SR(); } catch (e) { sr = null; return; }
		srStop = false; sr.lang = 'vi-VN'; sr.continuous = true; sr.interimResults = true; var restarts = 0;
		sr.onresult = function (e) {
			interim = '';
			for (var i = e.resultIndex; i < e.results.length; i++) {
				var x = e.results[i], t = (x[0] && x[0].transcript || '').trim();
				if (x.isFinal) { if (t) { S.answers[S.i] = ((S.answers[S.i] || '') + ' ' + t).trim(); var ta = app.querySelector('#ir-a'); if (ta && document.activeElement !== ta) { ta.value = S.answers[S.i]; } save(); } } else { interim += ' ' + t; }
			}
			var el = app.querySelector('#ir-int'); if (el) { el.textContent = interim.trim().slice(-120); }
		};
		sr.onerror = function (e) { if (e.error === 'not-allowed' || e.error === 'service-not-allowed' || e.error === 'audio-capture') { srStop = true; S.speech = false; var l = app.querySelector('.ir-live'); if (l) { l.innerHTML = 'Trình duyệt chưa cho dùng micro, nên chưa ghi được lời nói. Hãy gõ ý chính vào ô dưới.'; } } };
		sr.onend = function () { if (S.phase === 'answer' && !srStop && restarts < 300) { restarts++; setTimeout(function () { try { sr.start(); } catch (e) { /* đang chạy */ } }, 250); } };
		try { sr.start(); } catch (e) { /* bỏ qua */ }
	}
	function stopSpeech() { srStop = true; if (sr) { try { sr.stop(); } catch (e) { /* bỏ qua */ } } }

	// ---- Bước 4: tự chấm + AI
	function review() {
		S.phase = 'review'; save();
		var used = S.secs.reduce(function (a, b) { return a + b; }, 0);
		var h = '<p class="ir-step">Bước 4 / 4 · ' + esc(SECT[S.sector] || '') + '</p><h2>Tự chấm và xem lại</h2>'
			+ '<p class="ir-note">' + (S.timeout ? 'Hết giờ trả lời. ' : '') + 'Bạn đã trả lời ' + mmss(used) + ' / ' + S.ans + ' phút. Đánh dấu những ý bạn ĐÃ nói, sửa lại chữ nếu máy ghi sai.</p>'
			+ '<div class="ir-row"><div><span class="ir-big" id="ir-cov">0%</span><div class="ir-note">ý gợi ý bạn đã nêu</div></div></div>';
		S.q.forEach(function (id, i) {
			var q = Q(id);
			h += '<div class="ir-q"><h4>Câu ' + (i + 1) + ' · ' + esc(KIND[q.kind]) + ' · ' + mmss(S.secs[i]) + '</h4><p class="q">' + esc(q.q) + '</p>'
				+ '<textarea class="ir-ta" data-a="' + i + '" aria-label="Lời trả lời câu ' + (i + 1) + '">' + esc(S.answers[i]) + '</textarea>'
				+ '<p class="ir-note" style="margin:8px 0 0"><b>Gợi ý hướng trả lời</b> – bạn đã nêu ý nào?</p><ul class="ir-hints">'
				+ q.hints.map(function (t, j) { var k = id + ':' + j; return '<li><label><input type="checkbox" data-tk="' + esc(k) + '"' + (S.ticks[k] ? ' checked' : '') + '> <span>' + esc(t) + '</span></label></li>'; }).join('') + '</ul></div>';
		});
		h += '<h3 style="margin:16px 0 4px">Tự đánh giá 8 năng lực</h3><div class="ir-self">';
		(D.criteria || []).forEach(function (c) {
			h += '<div><b>' + esc(c.name) + '</b><small>' + esc(c.desc) + '</small><select class="ir-f" data-self="' + esc(c.k) + '" aria-label="' + esc(c.name) + '"><option value="">– chọn –</option>'
				+ ['tot', 'dat', 'can_sua'].map(function (v) { return '<option value="' + v + '"' + (S.self[c.k] === v ? ' selected' : '') + '>' + LV[v] + '</option>'; }).join('') + '</select></div>';
		});
		h += '</div><div class="ir-ai" id="ir-ai"><h3>AI nhận xét phần trả lời</h3><p class="ir-note">AI đọc lời trả lời (không lưu lời trả lời), nhận xét theo 8 năng lực, chỉ ra ý còn thiếu từng câu, gợi ý câu nên nói lại. Đây là góp ý để luyện, không phải điểm của Hội đồng.</p><div id="ir-ai-act"></div><div id="ir-ai-res"></div></div>'
			+ '<div class="ir-acts"><button type="button" class="ir-btn is-gold" id="ir-again">Luyện phiếu khác</button><button type="button" class="ir-btn is-ghost" id="ir-same">Trả lời lại phiếu này</button></div>';
		app.innerHTML = h;
		app.querySelectorAll('[data-a]').forEach(function (t) { t.oninput = function () { S.answers[+t.getAttribute('data-a')] = t.value; save(); aiAct(); }; });
		app.querySelectorAll('[data-tk]').forEach(function (c) { c.onchange = function () { S.ticks[c.getAttribute('data-tk')] = c.checked; save(); cov(); }; });
		app.querySelectorAll('[data-self]').forEach(function (s) { s.onchange = function () { S.self[s.getAttribute('data-self')] = s.value; save(); }; });
		app.querySelector('#ir-again').onclick = setup;
		app.querySelector('#ir-same').onclick = function () { S.answers = ['', '', '']; S.secs = [0, 0, 0]; S.ticks = {}; prep(); };
		cov(); aiAct();
		if (S.ai) { showAi(S.ai); }
	}
	function cov() {
		var n = 0, k = 0; S.q.forEach(function (id) { Q(id).hints.forEach(function (_, j) { n++; if (S.ticks[id + ':' + j]) { k++; } }); });
		var el = app.querySelector('#ir-cov'); if (el) { el.textContent = (n ? Math.round(k * 100 / n) : 0) + '%'; }
	}
	function aiAct() {
		var box = app.querySelector('#ir-ai-act'); if (!box) { return; }
		if (!C.li) { box.innerHTML = '<a class="ir-btn" href="' + esc(C.login) + '">Đăng nhập để AI nhận xét</a>'; return; }
		var n = chars();
		box.innerHTML = '<button type="button" class="ir-btn" id="ir-ai-go"' + (n < 300 ? ' disabled' : '') + '>Nhờ AI nhận xét</button> <span class="ir-note">' + (n < 300 ? 'Cần ít nhất 300 ký tự lời trả lời (đang có ' + n + ').' : 'Mỗi ngày có ' + (D.per_day || 2) + ' lượt.') + '</span>';
		var b = box.querySelector('#ir-ai-go'); if (b) { b.onclick = sendAi; }
	}
	function sendAi() {
		var b = app.querySelector('#ir-ai-go'), res = app.querySelector('#ir-ai-res'); b.disabled = true; b.textContent = 'AI đang đọc… (khoảng 30–60 giây)';
		var fd = new FormData(); fd.append('action', 'cvc_ir_review'); fd.append('nonce', C.nonce || '');
		fd.append('payload', JSON.stringify({ sector: S.sector, tin: C.tin || 0, prep_min: S.prep, answer_min: S.ans, source: S.speech ? 'speech' : 'typed',
			items: S.q.map(function (id, i) { return { id: id, text: S.answers[i] || '', sec: S.secs[i] || 0 }; }) }));
		fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			if (j && j.success && j.data && j.data.result) { S.ai = j.data.result; save(); showAi(S.ai); b.textContent = 'Đã nhận xét'; if (typeof j.data.left_today === 'number') { b.insertAdjacentHTML('afterend', ' <span class="ir-note">Còn ' + j.data.left_today + ' lượt hôm nay.</span>'); } }
			else { res.innerHTML = '<p class="ir-note" style="color:#8a2a1c">' + esc((j && j.data && j.data.message) || 'Chưa nhận xét được, hãy thử lại sau.') + '</p>' + (j && j.data && j.data.login ? '<a class="ir-btn" href="' + esc(j.data.login) + '">Đăng nhập</a>' : ''); b.disabled = false; b.textContent = 'Nhờ AI nhận xét'; }
		}).catch(function () { res.innerHTML = '<p class="ir-note" style="color:#8a2a1c">Mạng chập chờn, chưa gửi được. Lời trả lời vẫn còn trên trang – hãy thử lại.</p>'; b.disabled = false; b.textContent = 'Nhờ AI nhận xét'; });
	}
	function aiHtml(r, qs) {
		var h = '<p><b>Tổng quan:</b> ' + esc(r.tong_quan) + '</p>';
		if ((r.diem_manh || []).length) { h += '<p><b>Điểm mạnh</b></p><ul>' + r.diem_manh.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>'; }
		if ((r.uu_tien || []).length) { h += '<p><b>3 việc nên sửa trước</b></p><ol>' + r.uu_tien.map(function (u) { return '<li>' + esc(u.viec) + (u.vi_sao ? ' <span class="ir-note">– ' + esc(u.vi_sao) + '</span>' : '') + '</li>'; }).join('') + '</ol>'; }
		(r.cau || []).forEach(function (c) {
			var q = qs && qs[c.so - 1];
			h += '<div class="ir-g"><h4>Câu ' + c.so + (q ? ' · ' + esc((q.q || '').slice(0, 90)) + '…' : '') + '</h4><p>' + esc(c.nhan_xet) + '</p>'
				+ ((c.thieu || []).length ? '<p class="ir-note"><b>Còn thiếu:</b> ' + c.thieu.map(esc).join('; ') + '</p>' : '')
				+ ((c.dan_y || []).length ? '<p class="ir-note"><b>Dàn ý tốt hơn:</b></p><ul>' + c.dan_y.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : '') + '</div>';
		});
		(r.nang_luc || []).forEach(function (g) {
			h += '<div class="ir-g"><h4>' + esc(g.name) + ' <span class="ir-lv ir-lv-' + esc(g.muc) + '">' + esc(g.muc_label) + '</span></h4><p>' + esc(g.nhan_xet) + '</p>'
				+ (g.dan_chung || []).map(function (d) { return '<p class="ir-qt">“' + esc(d) + '”</p>'; }).join('') + '</div>';
		});
		if ((r.cau_noi || []).length) { h += '<div class="ir-g"><h4>Câu nên nói lại</h4>' + r.cau_noi.map(function (c) { return '<div class="ir-say"><s>' + esc(c.goc) + '</s><b>→ ' + esc(c.nen) + '</b></div>'; }).join('') + '</div>'; }
		return h;
	}
	function showAi(r) { var res = app.querySelector('#ir-ai-res'); if (res) { res.innerHTML = aiHtml(r, S.q.map(Q)); } }

	function history() {
		var box = app.querySelector('#ir-hist'); if (!box) { return; }
		var fd = new FormData(); fd.append('action', 'cvc_ir_history'); fd.append('nonce', C.nonce || '');
		fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			var rows = (j && j.data) || []; if (!rows.length) { return; }
			box.innerHTML = '<h3 style="margin:18px 0 6px">Các lượt AI đã nhận xét</h3><ul>' + rows.map(function (x, i) {
				return '<li><button type="button" class="ir-chip" data-h="' + i + '">' + esc((x.created_at || '').slice(0, 10)) + ' · ' + esc(x.sector_label) + '</button> <span class="ir-note">' + esc((x.result && x.result.tong_quan || '').slice(0, 120)) + '…</span><div data-hb="' + i + '" hidden></div></li>';
			}).join('') + '</ul>';
			box.querySelectorAll('[data-h]').forEach(function (b) { b.onclick = function () { var i = +b.getAttribute('data-h'), d = box.querySelector('[data-hb="' + i + '"]'); if (d.hidden && !d.innerHTML) { d.innerHTML = aiHtml(rows[i].result || {}, rows[i].questions || []); } d.hidden = !d.hidden; }; });
		}).catch(function () { /* bỏ qua */ });
	}

	// Thanh đồng hồ dính ngay dưới đầu trang (đầu trang của site cố định khi cuộn).
	function hdOff() { var h = document.querySelector('.ch-header'), cs = h && getComputedStyle(h); app.style.setProperty('--ir-top', (cs && (cs.position === 'fixed' || cs.position === 'sticky') ? Math.max(0, Math.round(h.getBoundingClientRect().height)) : 0) + 'px'); }
	hdOff(); window.addEventListener('resize', hdOff);
	window.addEventListener('beforeunload', function (e) { if (S.phase === 'answer') { e.preventDefault(); e.returnValue = ''; } });
	setup();
})();
