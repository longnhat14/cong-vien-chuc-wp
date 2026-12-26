/* 26/12/2026 – Không gian cộng tác viên: tab, lọc việc, đếm ngược, phiếu chấm có cấu trúc (lưu nháp trên máy), xem trước. */
(function () {
	'use strict';
	var root = document.querySelector('[data-pw]');
	if (!root) { return; }
	var $ = function (s, el) { return (el || root).querySelector(s); };
	var $$ = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };
	var RM = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var R = {};
	try { R = JSON.parse(document.getElementById('pw-rubric').textContent || '{}'); } catch (e) { R = {}; }
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var num = function (n) { var s = (Math.round(n * 2) / 2).toString(); return s.replace('.', ','); };
	var LV = { good: 'Tốt', ok: 'Đạt', fix: 'Cần sửa' };
	var level = function (s, max) { var p = max ? s / max : 0; return p >= 0.8 ? 'good' : (p >= 0.5 ? 'ok' : 'fix'); };
	var store = {
		get: function (k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } },
		set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); return true; } catch (e) { return false; } },
		del: function (k) { try { localStorage.removeItem(k); } catch (e) {} }
	};

	/* ---------- tab ---------- */
	var tabs = $$('[data-pw-tab]'), ink = $('.pw-tabs-ink');
	function show(k, focus) {
		if (!$('[data-pw-pane="' + k + '"]')) { k = 'viec'; }
		tabs.forEach(function (t) { var on = t.getAttribute('data-pw-tab') === k; t.setAttribute('aria-selected', on ? 'true' : 'false'); if (on && ink) { ink.style.width = t.offsetWidth + 'px'; ink.style.transform = 'translateX(' + t.offsetLeft + 'px)'; if (t.scrollIntoView && focus) { t.scrollIntoView({ block: 'nearest', inline: 'center', behavior: RM ? 'auto' : 'smooth' }); } } });
		$$('[data-pw-pane]').forEach(function (p) { var on = p.getAttribute('data-pw-pane') === k; p.hidden = !on; if (on) { p.classList.remove('is-in'); void p.offsetWidth; p.classList.add('is-in'); } });
	}
	tabs.forEach(function (t) { t.addEventListener('click', function (e) { e.preventDefault(); var k = t.getAttribute('data-pw-tab'); show(k, true); history.replaceState(null, '', '#' + k); }); });
	$$('[data-pw-go]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); var k = a.getAttribute('data-pw-go'); show(k, true); history.replaceState(null, '', '#' + k); var nav = $('.pw-tabs'); if (nav) { window.scrollTo({ top: nav.getBoundingClientRect().top + window.pageYOffset - 70, behavior: RM ? 'auto' : 'smooth' }); } }); });
	show((location.hash || '#viec').slice(1), false);
	window.addEventListener('resize', function () { var a = $('[data-pw-tab][aria-selected="true"]'); if (a && ink) { ink.style.width = a.offsetWidth + 'px'; ink.style.transform = 'translateX(' + a.offsetLeft + 'px)'; } });

	/* ---------- tab con (hình thức) ---------- */
	$$('[data-pw-sub]').forEach(function (b) {
		b.addEventListener('click', function () {
			var k = b.getAttribute('data-pw-sub');
			$$('[data-pw-sub]').forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
			$$('[data-pw-subpane]').forEach(function (p) { p.hidden = p.getAttribute('data-pw-subpane') !== k; });
		});
	});

	/* ---------- lọc việc ---------- */
	function filter(k) {
		$$('[data-pw-filter]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-pw-filter') === k ? 'true' : 'false'); });
		$$('[data-pw-job]').forEach(function (j) { var s = j.getAttribute('data-pw-job'); j.hidden = !(k === 'all' || s === k); });
	}
	$$('[data-pw-filter]').forEach(function (b) { b.addEventListener('click', function () { filter(b.getAttribute('data-pw-filter')); }); });
	if ($$('[data-pw-job="open"]').length === 0 && $$('[data-pw-job]').length) { filter($$('[data-pw-job="wait"]').length ? 'wait' : 'all'); } else { filter('open'); }

	/* ---------- đếm số, đếm ngược ---------- */
	if (!RM) {
		$$('[data-pw-count]').forEach(function (el) { var to = +el.getAttribute('data-pw-count'), t0 = null; if (!to) { return; } el.textContent = '0'; requestAnimationFrame(function step(ts) { t0 = t0 || ts; var p = Math.min(1, (ts - t0) / 700); el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3))); if (p < 1) { requestAnimationFrame(step); } }); });
	}
	function left(sec) {
		if (sec <= 0) { return 'đã đến giờ'; }
		var d = Math.floor(sec / 86400), h = Math.floor(sec % 86400 / 3600), m = Math.floor(sec % 3600 / 60);
		return 'còn ' + (d ? d + ' ngày ' : '') + (d < 3 && h ? h + ' giờ ' : '') + (!d ? m + ' phút' : '');
	}
	function tick() {
		var now = Date.now() / 1000;
		$$('[data-pw-cd]').forEach(function (el) {
			var s = +el.getAttribute('data-pw-cd') - now, tag = el.querySelector('.pw-left');
			if (!tag) { tag = document.createElement('em'); tag.className = 'pw-left'; el.appendChild(tag); }
			tag.textContent = ' · ' + left(s).trim();
			el.classList.toggle('is-urgent', s > 0 && s < 6 * 3600);
			el.classList.toggle('is-late', s <= 0);
		});
	}
	tick(); setInterval(tick, 30000);

	/* ---------- xem phiếu đã gửi ---------- */
	$$('[data-pw-toggle]').forEach(function (b) { b.addEventListener('click', function () { var el = document.getElementById(b.getAttribute('data-pw-toggle')); if (el) { el.hidden = !el.hidden; b.classList.toggle('is-on', !el.hidden); } }); });

	/* ---------- phiếu chấm ---------- */
	var STATE = [['full', 'Đủ'], ['half', 'Một phần'], ['none', 'Chưa']];
	function lessonForm(host, d) {
		var video = host.getAttribute('data-video') === '1', lead = host.getAttribute('data-lead') === '1';
		var g = (R.groups || []).map(function (gr, gi) {
			return '<section class="pwf-g" data-g="' + esc(gr.k) + '" data-max="' + gr.max + '" style="--i:' + gi + '">'
				+ '<header class="pwf-gh"><span class="pwf-gn">' + (gi + 1) + '</span><b>' + esc(gr.name) + '</b><span class="pwf-gs"><b data-gs>–</b>/' + gr.max + '</span><em class="pwf-lv" data-lv>Chưa chấm</em></header>'
				+ '<i class="pwf-gbar"><i data-gbar></i></i>'
				+ '<ul class="pwf-items">' + gr.items.map(function (it, ii) {
					var key = gr.k + ii, cur = (d.items || {})[key] || '';
					return '<li><span class="pwf-it">' + esc(it.text) + ' <small>' + it.points + 'đ</small></span><span class="pwf-seg" role="radiogroup" aria-label="' + esc(it.text) + '">'
						+ STATE.map(function (s) { return '<label class="is-' + s[0] + '"><input type="radio" name="it-' + key + '-' + host.id + '" value="' + s[0] + '" data-it="' + key + '" data-pts="' + it.points + '"' + (cur === s[0] ? ' checked' : '') + '><span>' + s[1] + '</span></label>'; }).join('')
						+ '</span></li>';
				}).join('') + '</ul>'
				+ '<label class="pwf-note"><span>Nhận xét nhóm <small data-need>(không bắt buộc)</small></span><textarea rows="2" maxlength="700" data-gnote="' + esc(gr.k) + '" placeholder="Quan sát → ảnh hưởng → cách sửa">' + esc((d.notes || {})[gr.k] || '') + '</textarea></label>'
				+ '</section>';
		}).join('');
		var marks = (d.marks && d.marks.length ? d.marks : (video ? [{ t: '', note: '' }] : []));
		return '<div class="pwf-top"><span class="pwf-ring" data-ring style="--p:0"><b data-total>0</b><small>/100</small></span>'
			+ '<div class="pwf-top-t"><b>Phiếu chấm bài giảng · điểm tham khảo</b><small>Chấm từng ý: <i>Đủ</i> = đủ điểm ý, <i>Một phần</i> = một nửa, <i>Chưa</i> = 0. Mức nhóm tự tính: từ 80% Tốt, từ 50% Đạt, dưới 50% Cần sửa.</small>'
			+ '<span class="pwf-prog"><i data-prog></i></span><small data-progt></small></div></div>'
			+ (lead ? '<div class="pwf-lead" data-leadbox><b>Tổng hợp hội đồng</b><span data-spread></span><label class="pwf-note"><span>Kết luận của trưởng ban <small data-leadneed>(bắt buộc khi chênh trên ' + (R.panel_spread || 10) + ' điểm)</small></span><textarea rows="3" maxlength="1500" data-f="lead_note" placeholder="Vì sao điểm các giám khảo chênh, người tập nên ưu tiên sửa gì">' + esc(d.lead_note || '') + '</textarea></label></div>' : '')
			+ '<div class="pwf-groups">' + g + '</div>'
			+ (video ? '<section class="pwf-box"><header><b><i class="fa-regular fa-clock" aria-hidden="true"></i> Mốc thời gian video</b><small>phút:giây – điều quan sát được. Nên từ 5 mốc, gồm cả điểm làm tốt.</small></header><div class="pwf-marks" data-marks>' + marks.map(markRow).join('') + '</div><button type="button" class="pw-btn is-soft is-sm" data-addmark>+ Thêm mốc</button></section>' : '')
			+ '<section class="pwf-box"><label class="pwf-note"><span>Điểm mạnh nên giữ <small>(bắt buộc, từ 30 ký tự)</small></span><textarea rows="3" maxlength="1500" data-f="strengths" placeholder="2–3 điều cụ thể người tập đã làm tốt">' + esc(d.strengths || '') + '</textarea></label></section>'
			+ '<section class="pwf-box"><b class="pwf-h">3 việc cần sửa nhất <small>(xếp theo mức ảnh hưởng tới điểm)</small></b>' + [0, 1, 2].map(function (i) { return '<label class="pwf-fix"><span>' + (i + 1) + '</span><input type="text" maxlength="400" data-fix="' + i + '" value="' + esc((d.fixes || [])[i] || '') + '" placeholder="' + ['Việc quan trọng nhất – hành động cụ thể', 'Việc thứ hai', 'Việc thứ ba'][i] + '"></label>'; }).join('') + '</section>'
			+ '<section class="pwf-box"><label class="pwf-note"><span>Câu nên nói lại <small>(nên có – viết hẳn câu mẫu)</small></span><textarea rows="2" maxlength="1500" data-f="redo" placeholder="Ví dụ câu giới thiệu yêu cầu cần đạt, câu giao nhiệm vụ…">' + esc(d.redo || '') + '</textarea></label></section>';
	}
	function markRow(m) { return '<div class="pwf-mark"><input type="text" inputmode="numeric" placeholder="12:05" maxlength="8" data-mt value="' + esc(m.t || '') + '"><input type="text" maxlength="300" placeholder="Điều quan sát được" data-mn value="' + esc(m.note || '') + '"><button type="button" aria-label="Xóa mốc" data-delmark>×</button></div>'; }
	function coachForm(host, d) {
		return '<div class="pwf-top"><span class="pwf-ring is-coach"><i class="fa-solid fa-route" aria-hidden="true"></i></span><div class="pwf-top-t"><b>Phiếu kế hoạch ôn vòng 1</b><small>Người ôn giữ phiếu làm kế hoạch tự học đến ngày thi.</small></div></div>'
			+ '<section class="pwf-box"><label class="pwf-note"><span>Tình trạng hiện tại <small>(bắt buộc, từ 30 ký tự)</small></span><textarea rows="3" maxlength="1500" data-f="current" placeholder="Đã ôn gì, điểm đề thi thử gần nhất, còn bao nhiêu ngày, mỗi ngày học bao lâu">' + esc(d.current || '') + '</textarea></label></section>'
			+ '<section class="pwf-box"><b class="pwf-h">Phần còn yếu <small>(1–6 phần, Enter để thêm)</small></b><div class="pwf-tags" data-tags>' + (d.weak || []).map(function (w) { return '<span>' + esc(w) + '<button type="button" aria-label="Bỏ">×</button></span>'; }).join('') + '<input type="text" maxlength="200" data-taginp placeholder="Ví dụ: Luật Viên chức – chương tuyển dụng"></div></section>'
			+ '<section class="pwf-box"><label class="pwf-note"><span>Kế hoạch ôn theo tuần <small>(bắt buộc, từ 60 ký tự)</small></span><textarea rows="6" maxlength="3000" data-f="plan" placeholder="Tuần 1: …&#10;Tuần 2: …">' + esc(d.plan || '') + '</textarea></label></section>'
			+ '<section class="pwf-box"><label class="pwf-note"><span>Kinh nghiệm làm bài <small>(kinh nghiệm thật của bạn)</small></span><textarea rows="3" maxlength="1500" data-f="tips">' + esc(d.tips || '') + '</textarea></label>'
			+ '<label class="pwf-note"><span>Tài liệu, đề nên dùng trên Công Viên Chức</span><textarea rows="2" maxlength="1000" data-f="resources">' + esc(d.resources || '') + '</textarea></label></section>'
			+ '<section class="pwf-box"><b class="pwf-h">3 việc làm ngay <small>(bắt đầu được trong 24 giờ)</small></b>' + [0, 1, 2].map(function (i) { return '<label class="pwf-fix"><span>' + (i + 1) + '</span><input type="text" maxlength="400" data-fix="' + i + '" value="' + esc((d.fixes || [])[i] || '') + '"></label>'; }).join('') + '</section>';
	}

	function collect(host) {
		var kind = host.getAttribute('data-kind'), out = { fixes: $$('[data-fix]', host).map(function (i) { return i.value.trim(); }) };
		$$('[data-f]', host).forEach(function (t) { out[t.getAttribute('data-f')] = t.value.trim(); });
		if (kind === 'coach') { out.weak = $$('[data-tags] > span', host).map(function (s) { return s.firstChild.nodeValue.trim(); }); return out; }
		out.items = {}; out.notes = {}; out.groups = {}; var total = 0, rated = 0, all = 0;
		$$('.pwf-g', host).forEach(function (g) {
			var k = g.getAttribute('data-g'), max = +g.getAttribute('data-max'), s = 0, n = 0, c = 0;
			$$('input[data-it]', g).forEach(function (r) { if (r.value === 'full') { c++; } if (r.checked) { out.items[r.getAttribute('data-it')] = r.value; n++; s += r.value === 'full' ? +r.getAttribute('data-pts') : (r.value === 'half' ? r.getAttribute('data-pts') / 2 : 0); } });
			s = Math.round(s * 2) / 2; out.notes[k] = $('[data-gnote]', g).value.trim();
			var done = n === c; all += c; rated += n;
			out.groups[k] = done ? { score: s, note: out.notes[k] } : null; if (done) { total += s; }
			g._s = { s: s, done: done, max: max };
		});
		out.total = total; out._rated = rated; out._all = all;
		out.marks = $$('.pwf-mark', host).map(function (m) { return { t: $('[data-mt]', m).value.trim(), note: $('[data-mn]', m).value.trim() }; }).filter(function (m) { return m.t || m.note; });
		return out;
	}
	function paint(host) {
		var d = collect(host); if (host.getAttribute('data-kind') === 'coach') { return d; }
		$$('.pwf-g', host).forEach(function (g) {
			var x = g._s, lv = x.done ? level(x.s, x.max) : '';
			$('[data-gs]', g).textContent = x.done ? num(x.s) : '–';
			var l = $('[data-lv]', g); l.textContent = x.done ? LV[lv] : 'Chưa chấm'; l.className = 'pwf-lv' + (lv ? ' is-' + lv : '');
			$('[data-gbar]', g).style.width = (x.max ? 100 * x.s / x.max : 0) + '%';
			g.classList.toggle('is-done', x.done); g.setAttribute('data-level', lv);
			var need = $('[data-need]', g); need.textContent = lv === 'fix' ? '(bắt buộc – nhóm Cần sửa, từ 15 ký tự)' : '(không bắt buộc)'; need.classList.toggle('is-req', lv === 'fix');
		});
		var ring = $('[data-ring]', host); ring.style.setProperty('--p', Math.round(d.total)); $('[data-total]', host).textContent = num(d.total);
		$('[data-prog]', host).style.width = (d._all ? 100 * d._rated / d._all : 0) + '%';
		$('[data-progt]', host).textContent = 'Đã chấm ' + d._rated + '/' + d._all + ' ý';
		var lb = $('[data-leadbox]', host);
		if (lb) {
			var host2 = host.closest('.pw-job'), pn = host2 ? host2.querySelector('[data-pw-panel]') : null, others = [];
			try { others = JSON.parse(pn ? pn.getAttribute('data-pw-panel') : '[]').filter(function (v) { return v !== null; }); } catch (e) { others = []; }
			var all = others.concat(d._rated === d._all ? [d.total] : []), spread = all.length >= 2 ? Math.max.apply(null, all) - Math.min.apply(null, all) : 0;
			$('[data-spread]', lb).innerHTML = 'Điểm: ' + (all.length ? all.map(num).join(' · ') : 'chờ giám khảo') + (all.length >= 2 ? ' — chênh <b>' + num(spread) + '</b> điểm' : '');
			lb.classList.toggle('is-warn', spread > (R.panel_spread || 10)); lb._spread = spread;
		}
		return d;
	}
	function problems(host, d) {
		var p = [], kind = host.getAttribute('data-kind'), cf = host.querySelector('[data-confirm]');
		if (cf && !cf.checked) { p.push('Tick ô xác nhận ở cuối phiếu.'); }
		if (d.fixes.filter(function (f) { return f.length >= 8; }).length < 3) { p.push('Ghi đủ 3 việc ' + (kind === 'coach' ? 'làm ngay' : 'cần sửa') + ' (mỗi việc từ 8 ký tự).'); }
		if (kind === 'coach') {
			if ((d.current || '').length < 30) { p.push('Tình trạng hiện tại cần từ 30 ký tự.'); }
			if (!d.weak.length) { p.push('Thêm ít nhất 1 phần còn yếu.'); }
			if ((d.plan || '').length < 60) { p.push('Kế hoạch ôn cần từ 60 ký tự.'); }
			return p;
		}
		if (d._rated < d._all) { p.push('Còn ' + (d._all - d._rated) + ' ý chưa chấm.'); }
		$$('.pwf-g', host).forEach(function (g) { if (g.getAttribute('data-level') === 'fix' && $('[data-gnote]', g).value.trim().length < 15) { p.push('Nhóm "' + $('.pwf-gh b', g).textContent + '" ở mức Cần sửa – cần nhận xét từ 15 ký tự.'); } });
		if ((d.strengths || '').length < 30) { p.push('Điểm mạnh cần từ 30 ký tự.'); }
		var lb = $('[data-leadbox]', host);
		if (lb && lb._spread > (R.panel_spread || 10) && (d.lead_note || '').length < 30) { p.push('Điểm chênh trên ' + (R.panel_spread || 10) + ' – trưởng ban ghi kết luận từ 30 ký tự.'); }
		return p;
	}
	function payload(host, d) {
		if (host.getAttribute('data-kind') === 'coach') { return { current: d.current, weak: d.weak, plan: d.plan, tips: d.tips, resources: d.resources, fixes: d.fixes }; }
		var groups = {}; Object.keys(d.groups).forEach(function (k) { if (d.groups[k]) { groups[k] = d.groups[k]; } });
		return { groups: groups, strengths: d.strengths, fixes: d.fixes, marks: d.marks, redo: d.redo, lead_note: d.lead_note || '' };
	}
	function previewHtml(host, d) {
		var h = '<p class="pw-prev-h"><i class="fa-regular fa-eye" aria-hidden="true"></i> Người tập sẽ thấy</p><div class="pwr">';
		if (host.getAttribute('data-kind') === 'coach') {
			h += '<div class="pwr-blk"><b>Tình trạng hiện tại</b><p>' + esc(d.current) + '</p></div><div class="pwr-blk"><b>Phần còn yếu</b><p class="pwr-tags">' + d.weak.map(function (w) { return '<span>' + esc(w) + '</span>'; }).join('') + '</p></div><div class="pwr-blk"><b>Kế hoạch ôn đề xuất</b><p>' + esc(d.plan).replace(/\n/g, '<br>') + '</p></div>';
		} else {
			h += '<div class="pwr-score"><span class="pwr-ring" style="--p:' + Math.round(d.total) + '"><b>' + num(d.total) + '</b><small>/100</small></span><span><b>Điểm tham khảo</b><small>Điểm luyện tập của Công Viên Chức theo 7 nhóm tiêu chí – không phải điểm Hội đồng.</small></span></div><div class="pwr-blk"><b>Điểm mạnh nên giữ</b><p>' + esc(d.strengths) + '</p></div>';
		}
		h += '<div class="pwr-blk pwr-fix"><b>' + (host.getAttribute('data-kind') === 'coach' ? '3 việc làm ngay' : '3 việc cần sửa nhất') + '</b><ol>' + d.fixes.map(function (f) { return '<li>' + esc(f) + '</li>'; }).join('') + '</ol></div>';
		if (host.getAttribute('data-kind') !== 'coach') {
			h += '<div class="pwr-groups">' + (R.groups || []).map(function (g) { var x = d.groups[g.k]; if (!x) { return ''; } var lv = level(x.score, g.max); return '<div class="pwr-g is-' + lv + '"><div class="pwr-gh"><span>' + esc(g.name) + '</span><em>' + num(x.score) + '/' + g.max + ' · ' + LV[lv] + '</em></div><i class="pwr-bar"><i style="width:' + Math.round(100 * x.score / g.max) + '%"></i></i>' + (x.note ? '<p>' + esc(x.note) + '</p>' : '') + '</div>'; }).join('') + '</div>';
			if (d.marks.length) { h += '<div class="pwr-blk"><b>Ghi chú theo mốc thời gian video</b><ul class="pwr-marks">' + d.marks.map(function (m) { return '<li><time>' + esc(m.t) + '</time><span>' + esc(m.note) + '</span></li>'; }).join('') + '</ul></div>'; }
			if (d.redo) { h += '<div class="pwr-blk"><b>Câu nên nói lại</b><p>' + esc(d.redo) + '</p></div>'; }
			if (d.lead_note) { h += '<div class="pwr-blk"><b>Kết luận của trưởng ban</b><p>' + esc(d.lead_note) + '</p></div>'; }
		} else {
			if (d.tips) { h += '<div class="pwr-blk"><b>Kinh nghiệm làm bài</b><p>' + esc(d.tips) + '</p></div>'; }
			if (d.resources) { h += '<div class="pwr-blk"><b>Tài liệu, đề nên dùng</b><p>' + esc(d.resources) + '</p></div>'; }
		}
		return h + '</div>';
	}

	var openIds = [];
	$$('[data-pw-open]').forEach(function (btn) {
		var id = btn.getAttribute('data-pw-open'), host = document.getElementById('pwf-' + id); openIds.push('cvc-pw-draft-' + id);
		if (!host) { return; }
		var form = $('form', host), body = $('[data-pw-body]', host), key = 'cvc-pw-draft-' + id, built = false, timer = null, saveEl = $('[data-pw-save]', host);
		if (store.get(key)) { btn.innerHTML = '<i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Tiếp tục phiếu nháp'; }
		function build() {
			var d = store.get(key) || {};
			body.innerHTML = host.getAttribute('data-kind') === 'coach' ? coachForm(host, d) : lessonForm(host, d);
			built = true; paint(host);
			host.addEventListener('change', onEdit); host.addEventListener('input', onEdit);
			host.addEventListener('click', function (e) {
				var t = e.target;
				if (t.matches('[data-addmark]')) { var w = $('[data-marks]', host); w.insertAdjacentHTML('beforeend', markRow({})); w.lastElementChild.querySelector('input').focus(); }
				if (t.matches('[data-delmark]')) { t.parentNode.remove(); onEdit(); }
				if (t.matches('[data-tags] button')) { t.parentNode.remove(); onEdit(); }
			});
			var ti = $('[data-taginp]', host);
			if (ti) { ti.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ',') && ti.value.trim()) { e.preventDefault(); if ($$('[data-tags] > span', host).length < 6) { ti.insertAdjacentHTML('beforebegin', '<span>' + esc(ti.value.trim()) + '<button type="button" aria-label="Bỏ">×</button></span>'); } ti.value = ''; onEdit(); } }); }
		}
		function onEdit(e) {
			if (e && e.target && e.target.matches('[data-mt]')) { var v = e.target.value.replace(/[^0-9:]/g, ''); if (/^\d{3,4}$/.test(v)) { v = v.slice(0, -2) + ':' + v.slice(-2); } if (v !== e.target.value && e.type === 'change') { e.target.value = v; } }
			var d = paint(host);
			clearTimeout(timer);
			timer = setTimeout(function () { var x = JSON.parse(JSON.stringify(d)); delete x.groups; if (store.set(key, x)) { saveEl.textContent = 'Đã lưu nháp trên máy lúc ' + new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }); saveEl.classList.remove('is-flash'); void saveEl.offsetWidth; saveEl.classList.add('is-flash'); } }, 500);
			var pv = $('[data-pw-prev]', host); if (pv && !pv.hidden) { pv.innerHTML = previewHtml(host, d); }
		}
		btn.addEventListener('click', function () {
			if (!built) { build(); }
			host.hidden = !host.hidden; btn.classList.toggle('is-on', !host.hidden);
			if (!host.hidden) { host.classList.remove('is-in'); void host.offsetWidth; host.classList.add('is-in'); host.scrollIntoView({ behavior: RM ? 'auto' : 'smooth', block: 'start' }); }
		});
		$('[data-pw-preview]', host).addEventListener('click', function () { var pv = $('[data-pw-prev]', host), d = paint(host); pv.innerHTML = previewHtml(host, d); pv.hidden = !pv.hidden; if (!pv.hidden) { pv.scrollIntoView({ behavior: RM ? 'auto' : 'smooth', block: 'nearest' }); } });
		form.addEventListener('submit', function (e) {
			var d = paint(host), p = problems(host, d), box = $('.pwf-err', host);
			if (!box) { box = document.createElement('div'); box.className = 'pwf-err'; box.setAttribute('role', 'alert'); $('.pw-form-foot', host).insertAdjacentElement('beforebegin', box); }
			if (p.length) { e.preventDefault(); box.innerHTML = '<b>Phiếu chưa đủ:</b><ul>' + p.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>'; box.hidden = false; box.scrollIntoView({ behavior: RM ? 'auto' : 'smooth', block: 'center' }); return; }
			box.hidden = true; form.elements.review_json.value = JSON.stringify(payload(host, d));
			var sb = form.querySelector('button[type="submit"]'); sb.disabled = true; sb.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Đang gửi…';
		});
	});
	// Nháp của lượt đã gửi / đã đóng: dọn khỏi máy.
	try { Object.keys(localStorage).forEach(function (k) { if (k.indexOf('cvc-pw-draft-') === 0 && openIds.indexOf(k) < 0) { store.del(k); } }); } catch (e) {}
})();
