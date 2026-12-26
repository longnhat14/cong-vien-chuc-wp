/* Phòng tập giảng 30 phút (22/12/2026). Tập và tự chấm chạy hoàn toàn trên trình duyệt, không cần đăng nhập.
 * Tuỳ chọn: ghi lời giảng thành chữ (Web Speech API) → sau khi giảng, người đã đăng nhập nhờ AI nhận xét (gửi chữ, không gửi âm thanh/video).
 * Màn hình: setup → draw → prep → teach (toàn màn hình) → score → result. Lịch sử + video lưu trên máy (localStorage / IndexedDB).
 * Nội dung bốc thăm: /api/teaching-practice/material (nội dung → yêu cầu cần đạt nguyên văn chương trình). */
(function () {
	'use strict';
	var C = window.CVC_TP || {}, D = C.data || {}, app = document.querySelector('[data-tp-app]');
	if (!app || !D.subjects) { if (app) { app.innerHTML = '<p class="tp-note">Chưa tải được phòng tập. Vui lòng thử lại sau ít phút.</p>'; } return; }

	// ---------- tiện ích ----------
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function $(sel, root) { return (root || app).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || app).querySelectorAll(sel)); }
	function mmss(sec) { var neg = sec < 0; sec = Math.abs(Math.round(sec)); return (neg ? '+' : '') + Math.floor(sec / 60) + ':' + ('0' + sec % 60).slice(-2); }
	function lsGet(k, def) { try { var v = localStorage.getItem(k); return v ? JSON.parse(v) : def; } catch (e) { return def; } }
	function lsSet(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* bỏ qua */ } }
	function lower1(s) { s = String(s || '').trim(); return s ? s.charAt(0).toLowerCase() + s.slice(1) : s; }
	function stripDot(s) { return String(s || '').trim().replace(/[.;:]+$/, ''); }
	var RM = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var ANON = lsGet('cvc_tp_anon', null);
	if (!ANON) { ANON = (Date.now().toString(36) + Math.random().toString(36).slice(2, 10)).slice(0, 20); lsSet('cvc_tp_anon', ANON); }
	function ev(name, value) {
		try {
			var fd = new FormData(); fd.append('action', 'cvc_tp_event'); fd.append('anon', ANON); fd.append('event', name);
			fd.append('preset', S.preset ? S.preset.key : ''); fd.append('subject', S.subject || ''); fd.append('grade', S.grade || '');
			if (value != null) { fd.append('value', Math.round(value)); }
			fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }).catch(function () {});
		} catch (e) { /* bỏ qua */ }
	}

	// ---------- trạng thái ----------
	var presets = D.presets || [];
	var S = lsGet('cvc_tp_setup', {}) || {};
	var kyRid = /^tin-(\d+)$/.exec(C.ky || ''); // 26/12/2026: link từ trang đề "tin-{id}" -> kỳ cài sẵn của cùng tin (dù khoá khác)
	S.preset = presets.filter(function (p) { return p.key === (C.ky || S.presetKey); })[0] || (kyRid && presets.filter(function (p) { return +p.recruitment_id === +kyRid[1]; })[0]) || presets[0] || { key: 'tu-chon', label: 'Tự đặt', prep: 15, teach: 30 };
	S.prep = S.presetKey === S.preset.key && S.prep ? S.prep : S.preset.prep || 15;
	S.teach = S.presetKey === S.preset.key && S.teach ? S.teach : S.preset.teach || 30;
	S.cards = S.cards !== false; S.video = !!S.video; S.speech = S.speech !== false; S.xung = S.xung || 'cô';
	// 23/12/2026 (B3): kỳ thi có danh sách bài chính thức theo vị trí → bốc thăm đúng danh sách.
	if (C.vt) { S.posId = +C.vt; }
	function posMode() { return !!(S.preset && S.preset.positions && S.preset.positions.length); }
	function POS() { return posMode() ? (S.preset.positions.filter(function (x) { return x.id === +S.posId; })[0] || null) : null; }
	// 26/12/2026 (Khương Đình): kỳ thi bốc 01 đề 3 câu của vị trí (Câu 1 chuyên môn, Câu 2 thiết kế + thực hành giảng dạy, Câu 3 tình huống).
	function setsMode() { var po = POS(); return !!(po && po.sets && po.sets.length); }
	if (C.de && posMode()) { S.preset.positions.forEach(function (x) { (x.sets || []).forEach(function (e) { if (e.slug === C.de) { S.posId = x.id; } }); }); }
	function applyPos() { var po = POS(); if (po && po.sets && po.teach) { S.teach = po.teach; S.prep = S.preset.prep || S.prep; } }
	if (setsMode()) { applyPos(); }
	function ctxLabel() { var po = POS(); if (po && (!S.subject || !S.grade)) { return po.title; } return subjLabel(S.subject, S.grade) + (S.grade ? ' lớp ' + S.grade : ''); }
	var SR = window.SpeechRecognition || window.webkitSpeechRecognition || null;
	var P = null; // phiếu của lượt hiện tại
	var T = null; // dữ liệu lượt giảng

	function level() { var po = POS(); if (po && po.level === 'MN') { return 'mn'; } if (po && po.level === 'TH') { return 'th'; } if (po && po.level === 'THCS') { return 'thcs'; } return S.grade >= 6 ? 'thcs' : 'th'; }
	function isMn() { return level() === 'mn'; }
	function HS() { return isMn() ? 'trẻ' : 'học sinh'; }
	function subjLabel(slug, g) { var s = D.subjects.filter(function (x) { return x.slug === slug; })[0]; if (!s) { return ''; } var l = s.labels || {}; return (g >= 6 ? l.thcs : l.th) || l.th || l.thcs || slug; }
	function saveSetup() { lsSet('cvc_tp_setup', { presetKey: S.preset.key, prep: S.prep, teach: S.teach, subject: S.subject, grade: S.grade, cards: S.cards, video: S.video, speech: S.speech, xung: S.xung, posId: S.posId }); }

	// Chia giờ giảng (30 phút: 1 / 4 / 12 / 8 / 3 / 2), co giãn theo số phút của kỳ thi.
	function r2(x) { return Math.max(0.5, Math.round(x * 2) / 2); }
	function phases() {
		var acts = (D.activities || {})[level()] || ['Mở đầu', 'Hình thành kiến thức mới', 'Luyện tập', 'Vận dụng'];
		if (P && P.set) { // Câu 1 ≈ 30%, Câu 2 ≈ 50% (trình bày thiết kế + 4 hoạt động + chốt), Câu 3 ≈ 20% thời gian thi
			var T0 = S.teach, c1 = r2(T0 * 0.3), c3 = r2(T0 * 0.2), c2 = T0 - c1 - c3, d2 = r2(c2 * 0.2), rest = c2 - d2, w = [4, 12, 8, 3, 2], ws = 29, list = [], used = 0;
			list.push({ k: 'c1', name: isMn() ? 'Câu 1 – Tình huống kiến thức dạy trẻ' : 'Câu 1 – Giải và hướng dẫn học sinh giải bài tập', min: c1 });
			list.push({ k: 'd2', name: 'Câu 2 – Trình bày thiết kế: mục tiêu, phương pháp, phương tiện, đánh giá', min: d2 });
			['a1', 'a2', 'a3', 'a4', 'end'].forEach(function (k, i) { var m = i === 4 ? Math.max(0.5, rest - used) : r2(rest * w[i] / ws); used += m; list.push({ k: k, name: 'Câu 2 · ' + (i < 4 ? acts[i] : 'Chốt nội dung, đánh giá'), min: m }); });
			used = list.reduce(function (a, x) { return a + x.min; }, 0);
			list.push({ k: 'c3', name: 'Câu 3 – Xử lý tình huống sư phạm', min: Math.max(0.5, T0 - used) });
			return list;
		}
		var base = [['intro', 'Chào Hội đồng, nêu bài và yêu cầu cần đạt', 1], ['a1', acts[0], 4], ['a2', acts[1], 12], ['a3', acts[2], 8], ['a4', acts[3], 3], ['end', 'Chốt bài, dặn dò', 2]];
		var k = S.teach / 30, out = [], used = 0;
		base.forEach(function (b, i) {
			var m = i === base.length - 1 ? Math.max(0.5, S.teach - used) : Math.max(0.5, Math.round(b[2] * k * 2) / 2);
			used += m; out.push({ k: b[0], name: b[1], min: m });
		});
		return out;
	}

	// ---------- khung câu nói mẫu (điền từ phiếu của chính người ôn; không AI) ----------
	function slot(v, ph) { v = stripDot(v); return v ? esc(v) : '<i>[' + esc(ph) + ']</i>'; }
	function frames(k) {
		var x = S.xung, X = x.charAt(0).toUpperCase() + x.slice(1), y = P && P.yccd[0] ? lower1(stripDot(P.yccd[0])) : '';
		var bai = P ? P.bai : '', a = P ? P.acts : [{}, {}, {}, {}], em = isMn() ? 'các con' : 'các em', Em = isMn() ? 'Các con' : 'Các em';
		if (P && P.set) { bai = P.topic || P.bai; }
		switch (k) {
			case 'c1': return [isMn() ? 'Thưa Hội đồng, với tình huống ở Câu 1, kiến thức đúng cần giúp trẻ hiểu là …; em sẽ hướng dẫn trẻ bằng …' : 'Thưa Hội đồng, em xin trình bày lời giải Câu 1, sau đó là cách em hướng dẫn học sinh: đọc và tìm hiểu đề → câu hỏi gợi mở từng bước → học sinh tự làm → chốt cách làm, lỗi hay mắc.'];
			case 'd2': return ['Câu 2, em thiết kế ' + (isMn() ? 'hoạt động' : 'nội dung') + ' “' + slot(bai, 'nội dung Câu 2') + '”, ' + esc(ctxLabel()) + '.', 'Mục tiêu: ' + em + ' ' + slot(y, 'mục tiêu') + '. Phương pháp, hình thức: …; phương tiện: ' + slot(P && P.dodung, 'đồ dùng') + '; đánh giá bằng …'];
			case 'c3': return ['Câu 3: em xác định vấn đề là …; trước hết em bảo đảm an toàn và giữ bình tĩnh, xử lý tôn trọng ' + HS() + '; em phối hợp với cha mẹ, đồng nghiệp, nhà trường; và phòng ngừa bằng …'];
			case 'intro': return ['Kính chào Hội đồng. Em xin trình bày bài “' + slot(bai, 'tên bài') + '”, ' + esc(ctxLabel()) + '.', 'Sau bài học, các em ' + slot(y, 'yêu cầu cần đạt') + '.'];
			case 'a1': return [(isMn() ? 'Các con cùng ' : 'Cả lớp cùng ') + slot(a[0].task, 'việc ' + HS() + ' làm') + '.', 'Vì sao lại như vậy? Hôm nay chúng ta cùng tìm hiểu ' + (isMn() ? '' : 'qua bài ') + '“' + slot(bai, 'tên bài') + '”.'];
			case 'a2': return [X + ' giao nhiệm vụ: ' + slot(a[1].task, 'nhiệm vụ của ' + HS()) + '. Sản phẩm là ' + slot(a[1].product, 'sản phẩm') + '.', isMn() ? 'Con nào kể cho cô và các bạn nghe con đã làm thế nào?' : 'Mời đại diện nhóm trình bày; các nhóm khác nhận xét, bổ sung.', 'Qua hoạt động vừa rồi, chúng ta rút ra: …'];
			case 'a3': return ['Bây giờ ' + em + ' vận dụng điều vừa học để ' + slot(lower1(a[2].task), isMn() ? 'trò chơi' : 'bài luyện tập') + '.', isMn() ? 'Con nào có cách khác? Vì sao con làm như vậy?' : 'Em nào có cách làm khác? Vì sao em làm như vậy?'];
			case 'a4': return [isMn() ? 'Các con cùng ' + slot(lower1(a[3].task), 'việc kết thúc') + ' nhé.' : 'Ở nhà / trong cuộc sống, các em hãy ' + slot(lower1(a[3].task), 'việc vận dụng') + '.'];
			case 'end': return ['Qua ' + (isMn() ? 'hoạt động' : 'bài học') + ' hôm nay, ' + em + ' đã ' + slot(y, 'yêu cầu cần đạt') + '.', X + ' khen ' + (isMn() ? 'các con' : 'các bạn') + ' đã … ' + Em + ' …'];
		}
		return [];
	}

	// ---------- thẻ học sinh giả định (CVC biên soạn) ----------
	var CARDS = [
		['Một em trả lời sai kiến thức vừa học.', 'Không chê; hỏi lại em cách nghĩ, mời bạn khác bổ sung, rồi để chính em sửa lại.'],
		['Nhóm 2 làm xong sớm hơn các nhóm khác.', 'Giao thêm một yêu cầu nâng cao ngắn hoặc mời nhóm hỗ trợ nhóm bạn.'],
		['Một em ngồi im, không tham gia thảo luận nhóm.', 'Đến gần, giao cho em một việc cụ thể trong nhóm (ghi chép, trình bày một ý).'],
		['Hai em tranh cãi to tiếng trong nhóm.', 'Bình tĩnh dừng nhóm, nhắc quy tắc thảo luận, để từng em nói ý của mình.'],
		['Một em hỏi một câu ngoài nội dung bài.', 'Ghi nhận câu hỏi hay, hẹn trả lời cuối giờ hoặc giao em tìm hiểu thêm.'],
		['Một em xin phát biểu liên tục, không nhường bạn.', 'Khen sự hăng hái, mời em lắng nghe bạn trước rồi nhận xét câu trả lời của bạn.'],
		['Một em nói: “Bài này khó quá, con không làm được.”', 'Chia nhỏ nhiệm vụ, gợi ý bước đầu tiên, khen ngay khi em làm được.'],
		['Cả lớp im lặng khi ' + 'được hỏi.', 'Đặt lại câu hỏi dễ hơn hoặc gợi mở, cho thảo luận cặp đôi 30 giây.'],
		['Một em làm đúng nhưng không giải thích được cách làm.', 'Hỏi gợi mở từng bước để em tự nói ra cách làm; mời bạn khác diễn đạt lại.'],
		['Thiết bị trình chiếu bất ngờ không hoạt động.', 'Chuyển sang bảng lớp, phiếu học tập hoặc vật thật đã chuẩn bị dự phòng.']
	];

	// ---------- phiếu tự chấm 100 điểm (CVC đề xuất, tham khảo) ----------
	var GROUPS = [
		{ k: 'cm', name: 'Kiến thức chuyên môn, yêu cầu cần đạt', max: 25, fix: 'Mở đầu và kết bài bằng đúng yêu cầu cần đạt nguyên văn; mỗi hoạt động phải trả lời “hoạt động này giúp học sinh đạt yêu cầu nào?”.', q: [['auto_yccd', 'Phiếu có yêu cầu cần đạt của bài', 5], ['Đã nói rõ yêu cầu cần đạt khi giới thiệu bài', 5], ['Kiến thức trình bày chính xác, không sai', 10], ['Mọi hoạt động đều nhắm tới yêu cầu cần đạt đã nêu', 5]] },
		{ k: 'pp', name: 'Phương pháp, tổ chức hoạt động', max: 25, fix: 'Mỗi hoạt động đi đủ 4 bước: giao nhiệm vụ → học sinh làm → báo cáo, thảo luận → kết luận. Đừng tự giảng thay học sinh.', q: [['auto_acts', 'Đi đủ 4 hoạt động (mỗi hoạt động từ 30 giây)', 7], ['Mỗi hoạt động giao nhiệm vụ rõ cho học sinh', 6], ['Có báo cáo, thảo luận và kết luận / chốt kiến thức', 6], ['Học sinh làm nhiều hơn nghe giảng', 6]] },
		{ k: 'tg', name: 'Năng lực sư phạm, quản lý thời gian', max: 15, fix: 'Tập lại với đồng hồ: chuyển hoạt động đúng mốc, phần nào quá giờ thì rút bớt lời giảng của giáo viên.', q: [['auto_total', 'Tổng giờ lệch không quá 1 phút', 5], ['auto_phase', 'Từng hoạt động lệch không quá 1 phút', 5], ['Lời nói mạch lạc, không lan man', 5]] },
		{ k: 'gt', name: 'Giao tiếp, tương tác với học sinh', max: 10, fix: 'Chuẩn bị sẵn 3 câu hỏi mở và cách gọi nhiều đối tượng; khen cụ thể việc học sinh làm được.', q: [['Đặt câu hỏi mở, gọi nhiều đối tượng học sinh', 5], ['Khen, nhận xét cụ thể', 5]] },
		{ k: 'th', name: 'Xử lý tình huống', max: 10, fix: 'Bật thẻ học sinh giả định và tập phản ứng trong 30 giây: bình tĩnh, tôn trọng học sinh, quay lại bài.', q: [['cards', 'Xử lý thẻ học sinh giả định bình tĩnh, đúng mực, quay lại bài kịp', 10]] },
		{ k: 'dd', name: 'Đồ dùng, ứng dụng công nghệ', max: 10, fix: 'Ghi đồ dùng cho từng hoạt động; mỗi đồ dùng phải có lúc dùng và mục đích rõ.', q: [['auto_dd', 'Phiếu có đồ dùng dạy học', 3], ['Đồ dùng, công nghệ dùng đúng lúc, có mục đích', 4], ['Năng lực số (nếu có) đúng mức lớp, không lấn át bài', 3]] },
		{ k: 'pc', name: 'Phẩm chất, tác phong', max: 5, fix: 'Tập trước gương: giọng rõ, nhìn bao quát, tư thế cởi mở.', q: [['Giọng nói rõ, tư thế, thái độ tôn trọng học sinh', 5]] }
	];

	// ---------- màn hình 1: thiết lập ----------
	function renderSetup() {
		var subs = D.subjects.map(function (s) { var l = s.labels || {}; var lab = l.th && l.thcs && l.th !== l.thcs ? l.th + ' / ' + l.thcs : (l.th || l.thcs); return '<option value="' + esc(s.slug) + '"' + (s.slug === S.subject ? ' selected' : '') + '>' + esc(lab) + '</option>'; }).join('');
		var p = S.preset, facts = (p.facts || []).map(function (f) { return '<li>' + esc(f.text) + ' <small>(' + esc(f.source) + ')</small></li>'; }).join('');
		var hist = lsGet('cvc_tp_hist', []);
		app.innerHTML = '<p class="tp-step">Bước 1/5 · Thiết lập</p><h2>Bạn thi kỳ nào, dạy môn gì?</h2>'
			+ '<div class="tp-row"><label class="tp-f" style="flex:1 1 260px"><span>Kỳ thi</span><select class="tp-sel" id="tp-preset">' + presets.map(function (x) { return '<option value="' + esc(x.key) + '"' + (x.key === p.key ? ' selected' : '') + '>' + esc(x.label) + '</option>'; }).join('') + '</select></label>'
			+ '<label class="tp-f" style="width:130px"><span>Chuẩn bị (phút)</span><input class="tp-in" id="tp-prep" type="number" min="0" max="60" value="' + S.prep + '"></label>'
			+ '<label class="tp-f" style="width:130px"><span>Giảng (phút)</span><input class="tp-in" id="tp-teach" type="number" min="5" max="60" value="' + S.teach + '"></label></div>'
			+ (facts || p.unknown ? '<div class="tp-facts">' + (facts ? '<ul style="margin:0 0 6px;padding-left:18px">' + facts + '</ul>' : '') + (p.unknown ? '<div>' + esc(p.unknown) + '</div>' : '') + '</div>' : '')
			+ (posMode()
				? '<div class="tp-row" style="margin-top:10px"><label class="tp-f" style="flex:1 1 320px"><span>Vị trí dự tuyển (' + (p.mode === 'sets' ? 'bốc thăm 01 đề của vị trí' : 'danh sách bài bốc thăm chính thức') + ')</span><select class="tp-sel" id="tp-pos"><option value="">— Chọn vị trí —</option>' + p.positions.map(function (x) { return '<option value="' + x.id + '"' + (x.id === +S.posId ? ' selected' : '') + '>' + esc(x.title) + ' · ' + (x.sets ? x.sets.length + ' đề' : x.lessons.length + ' bài') + '</option>'; }).join('') + '</select></label>'
				: '<div class="tp-row" style="margin-top:10px"><label class="tp-f" style="flex:1 1 240px"><span>Môn</span><select class="tp-sel" id="tp-subj"><option value="">— Chọn môn —</option>' + subs + '</select></label>')
			+ '<label class="tp-f" style="width:120px"><span>Xưng hô</span><select class="tp-sel" id="tp-xung"><option' + (S.xung === 'cô' ? ' selected' : '') + '>cô</option><option' + (S.xung === 'thầy' ? ' selected' : '') + '>thầy</option></select></label></div>'
			+ (posMode() ? '<div class="tp-f" style="margin-top:6px" id="tp-posinfo"></div>' : '<div class="tp-f" style="margin-top:10px"><span>Lớp</span><div class="tp-chips" id="tp-grades"></div></div>')
			+ '<div class="tp-f" style="margin-top:12px"><label><input type="checkbox" id="tp-cards"' + (S.cards ? ' checked' : '') + '> Bật thẻ “học sinh giả định” giữa giờ (tập xử lý tình huống)</label>'
			+ '<label><input type="checkbox" id="tp-video"' + (S.video ? ' checked' : '') + '> Quay video buổi tập để xem lại <small class="tp-note">(thử nghiệm – video chỉ lưu trên máy bạn)</small></label>'
			+ (SR ? '<label><input type="checkbox" id="tp-speech"' + (S.speech ? ' checked' : '') + '> Ghi lời giảng thành chữ để nhờ AI nhận xét sau khi giảng <small class="tp-note">(trình duyệt chuyển giọng nói thành chữ qua dịch vụ nhận dạng của Google/Apple; chữ chỉ gửi cho Công Viên Chức khi bạn bấm “Nhờ AI nhận xét”)</small></label>' : '<p class="tp-note" style="margin:4px 0 0">Trình duyệt này chưa ghi được lời giảng thành chữ. Sau khi giảng, bạn vẫn có thể gõ tóm tắt lời giảng để AI nhận xét.</p>')
			+ '</div>' + pendingBox() + '<div class="tp-vids" id="tp-vids" hidden></div>'
			+ '<p style="margin-top:14px"><button type="button" class="tp-btn" id="tp-go" disabled>' + (p.mode === 'sets' ? 'Bốc đề →' : 'Bốc thăm nội dung →') + '</button> <span class="tp-note" id="tp-msg"></span></p>'
			+ (hist.length ? '<div class="tp-hist"><b>Các lượt đã tập trên máy này</b><ul>' + hist.slice(0, 5).map(function (h) { return '<li>' + esc(h.date) + ' · ' + esc(h.label) + ' · “' + esc(h.bai) + '” · ' + h.score + '/100 · lệch giờ ' + esc(h.dev) + '</li>'; }).join('') + '</ul></div>' : '');
		function grades() {
			if (posMode()) { var po = POS(), inf = $('#tp-posinfo'); if (inf) { inf.innerHTML = po ? '<span class="tp-note">' + (po.sets ? esc((po.grade_label ? po.grade_label + ' · ' : '') + 'chuẩn bị ' + S.prep + ' phút · thi tối đa ' + po.teach + ' phút') + '<br>' : '') + esc((po.parts || []).map(function (x) { return x.name + ' ' + x.points + ' điểm'; }).join(' + ') || 'Thực hành giảng dạy') + '</span>' : ''; } return; }
			var s = D.subjects.filter(function (x) { return x.slug === S.subject; })[0], box = $('#tp-grades');
			box.innerHTML = s ? s.grades.map(function (g) { return '<button type="button" class="tp-chip" data-g="' + g + '" aria-pressed="' + (g === S.grade) + '">' + g + '</button>'; }).join('') : '<span class="tp-note">Chọn môn trước.</span>';
			$$('[data-g]', box).forEach(function (b) { b.addEventListener('click', function () { S.grade = +b.getAttribute('data-g'); grades(); check(); }); });
		}
		function check() { var ok = posMode() ? !!POS() : S.subject && S.grade && D.subjects.some(function (x) { return x.slug === S.subject && x.grades.indexOf(S.grade) >= 0; }); $('#tp-go').disabled = !ok; }
		$('#tp-preset').addEventListener('change', function () { S.preset = presets.filter(function (x) { return x.key === this.value; }, this)[0]; S.prep = S.preset.prep; S.teach = S.preset.teach; saveSetup(); renderSetup(); });
		if ($('#tp-subj')) { $('#tp-subj').addEventListener('change', function () { S.subject = this.value; S.grade = null; grades(); check(); }); }
		if ($('#tp-pos')) { $('#tp-pos').addEventListener('change', function () { S.posId = +this.value || null; if (setsMode()) { applyPos(); $('#tp-teach').value = S.teach; $('#tp-prep').value = S.prep; } grades(); check(); }); }
		$('#tp-xung').addEventListener('change', function () { S.xung = this.value; });
		$('#tp-go').addEventListener('click', function () {
			S.prep = Math.max(0, Math.min(60, +$('#tp-prep').value || 0)); S.teach = Math.max(5, Math.min(60, +$('#tp-teach').value || 30));
			S.cards = $('#tp-cards').checked; S.video = $('#tp-video').checked; if ($('#tp-speech')) { S.speech = $('#tp-speech').checked; } saveSetup(); ev('setup'); if (posMode()) { drawPos(C.de); C.de = ''; } else { loadMaterial(); }
		});
		grades(); check(); bindPending(); loadMyVideos();
	}

	// ---------- màn hình 2: bốc thăm ----------
	var MAT = null;
	function loadMaterial() {
		app.innerHTML = '<p class="tp-note">Đang lấy nội dung chương trình…</p>';
		fetch(C.ajax + '?action=cvc_tp_material&mon=' + encodeURIComponent(S.subject) + '&lop=' + S.grade, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			if (!j || !j.success) { throw new Error((j && j.data && j.data.message) || 'lỗi'); }
			MAT = j.data; if ((MAT.lessons || []).length) { drawBook(); } else { draw(); }
		}).catch(function (e) { app.innerHTML = '<p>Chưa tải được nội dung: ' + esc(e.message) + '</p><p><button type="button" class="tp-btn is-ghost" id="tp-back">← Quay lại</button></p>'; $('#tp-back').addEventListener('click', renderSetup); });
	}
	function pick() {
		var t = MAT.topics || [];
		if (t.length) { var x = t[Math.floor(Math.random() * t.length)]; return { strand: x.strand || '', topic: x.topic, reqs: x.requirements.slice() }; }
		var r = MAT.requirements || []; if (!r.length) { return null; }
		var i = Math.floor(Math.random() * r.length), n = Math.min(r.length, 4), st = Math.max(0, Math.min(i, r.length - n));
		return { strand: '', topic: '', reqs: r.slice(st, st + n) };
	}
	function draw(ctOnly) {
		S.lesson = null;
		if (!ctOnly && MAT && (MAT.lessons || []).length && !(MAT.topics || []).length && !(MAT.requirements || []).length) { drawBook(); return; }
		var d = pick(); ev('draw');
		if (!d) { app.innerHTML = '<p>Môn, lớp này chưa có dữ liệu yêu cầu cần đạt.</p><p><button type="button" class="tp-btn is-ghost" id="tp-back">← Chọn lại</button></p>'; $('#tp-back').addEventListener('click', renderSetup); return; }
		app.innerHTML = '<p class="tp-step">Bước 2/5 · Bốc thăm</p><h2>' + esc(subjLabel(S.subject, S.grade)) + ' lớp ' + S.grade + '</h2>'
			+ '<div class="tp-draw">' + (d.strand ? '<p class="tp-step" style="color:#7a5a1e">' + esc(d.strand) + '</p>' : '') + '<h3>' + (d.topic ? esc(d.topic) : 'Nội dung bốc được') + '</h3>'
			+ '<p class="tp-note">Yêu cầu cần đạt nguyên văn chương trình. Tick 1–3 yêu cầu bài dạy của bạn hướng tới.</p><div class="tp-req">'
			+ d.reqs.map(function (r, i) { return '<label><input type="checkbox" value="' + i + '"' + (i < 2 ? ' checked' : '') + '><span>' + esc(r) + '</span></label>'; }).join('') + '</div>'
			+ '<label class="tp-f"><span>Tên bài (đặt theo bài trong sách giáo khoa bạn dạy)</span><input class="tp-in" id="tp-bai" maxlength="160" value="' + esc(d.topic) + '"></label></div>'
			+ '<p style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="tp-btn" id="tp-start">Bắt đầu ' + S.prep + ' phút chuẩn bị →</button><button type="button" class="tp-btn is-ghost" id="tp-again">Bốc lại</button><button type="button" class="tp-btn is-ghost" id="tp-back">← Thiết lập</button></p>'
			+ '<p class="tp-note">' + (MAT.topics && MAT.topics.length ? 'Bốc ngẫu nhiên trong ' + MAT.topics.length + ' nội dung của lớp.' : 'Môn, lớp này chưa tách nội dung; bốc một nhóm yêu cầu cần đạt liền nhau.') + '</p>';
		$('#tp-again').addEventListener('click', function () { draw(true); }); $('#tp-back').addEventListener('click', renderSetup);
		if ((MAT.lessons || []).length) { var bb = document.createElement('button'); bb.type = 'button'; bb.className = 'tp-btn is-ghost'; bb.textContent = 'Bốc bài trong sách giáo khoa'; bb.addEventListener('click', drawBook); $('#tp-again').parentNode.insertBefore(bb, $('#tp-back')); }
		$('#tp-start').addEventListener('click', function () {
			var ys = $$('.tp-req input:checked').map(function (x) { return d.reqs[+x.value]; });
			if (!ys.length) { alertNote('Tick ít nhất 1 yêu cầu cần đạt.'); return; }
			P = { bai: $('#tp-bai').value.trim() || d.topic || 'Bài dạy', topic: d.topic, yccd: ys.slice(0, 3), pcnl: '', dodung: '', nls: '', acts: [{}, {}, {}, {}] };
			startPrep();
		});
	}
	// ---------- 23/12/2026 (B3): bốc thăm 1 bài trong danh sách chính thức của vị trí ----------
	function drawPos(want) {
		if (setsMode()) { drawSet(POS(), typeof want === 'string' ? want : ''); return; }
		var po = POS(); if (!po || !po.lessons.length) { renderSetup(); return; }
		var L = po.lessons[Math.floor(Math.random() * po.lessons.length)];
		S.subject = L.subject_slug && D.subjects.some(function (x) { return x.slug === L.subject_slug; }) ? L.subject_slug : '';
		S.grade = L.grade || 0;
		drawLesson(L, po.title, po.lessons.length + ' bài / đề tài của vị trí theo danh mục chính thức', drawPos);
	}
	// 23/12/2026: chế độ tự chọn – bốc 1 bài trong mục lục sách giáo khoa (Kết nối tri thức) của môn, lớp.
	function drawBook() {
		var ls = (MAT && MAT.lessons) || []; if (!ls.length) { draw(); return; }
		drawLesson(ls[Math.floor(Math.random() * ls.length)], subjLabel(S.subject, S.grade) + ' lớp ' + S.grade, ls.length + ' bài trong mục lục sách giáo khoa của lớp', drawBook, true);
	}
	// ---------- 26/12/2026: bốc 01 đề thi giảng (3 câu) của vị trí ----------
	function paperHtml(d, open) {
		return '<div class="tp-paper">' + (d.parts || []).map(function (pt, i) {
			return pt.questions.map(function (q) {
				var stem = q.stem || q.question || '', mat = String(q.material || '').trim(), dup = mat && stem.replace(/\s+/g, ' ').indexOf(mat.replace(/\s+/g, ' ')) >= 0;
				return '<div class="tp-act"><h4>' + esc(q.label || ('Câu ' + (i + 1))) + (pt.name ? ' – ' + esc(pt.name) : '') + ' <small class="tp-note">· ' + (q.points || pt.points) + ' điểm</small></h4>'
					+ '<p style="white-space:pre-line;overflow-wrap:anywhere;margin:4px 0">' + esc(stem) + '</p>'
					+ (mat && !dup ? '<div style="white-space:pre-line;overflow-wrap:anywhere;border-left:3px solid #c9a05a;padding:4px 10px;margin:6px 0;background:#fffaf0">' + esc(mat) + (q.source ? '<br><small class="tp-note">' + esc(q.source) + '</small>' : '') + '</div>' : (dup && q.source ? '<p class="tp-note" style="margin:0">' + esc(q.source) + '</p>' : ''))
					+ '</div>';
			}).join('');
		}).join('') + '</div>';
	}
	function setPool(po) { return po.sets.filter(function (e) { return e.public || (C.li && !S.noMore); }); }
	function drawSet(po, want) {
		var pool = setPool(po); if (!pool.length) { pool = po.sets.filter(function (e) { return e.public; }); }
		if (!pool.length) { renderSetup(); return; }
		var cand = want && po.sets.filter(function (e) { return e.slug === want; })[0];
		if (!cand) { var others = pool.filter(function (e) { return !P || !P.set || e.slug !== P.set.slug; }); cand = (others.length ? others : pool)[Math.floor(Math.random() * (others.length ? others : pool).length)]; }
		S.subject = ''; S.grade = po.level === 'TH' ? 5 : (po.level === 'THCS' ? 6 : 0); S.lesson = null;
		app.innerHTML = '<p class="tp-note">Đang bốc đề…</p>';
		fetch(C.ajax + '?action=cvc_tp_set&de=' + encodeURIComponent(cand.slug), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			if (!j || !j.success) { throw new Error((j && j.data && j.data.message) || 'lỗi'); }
			var d = j.data;
			if (!d.content) { S.noMore = true; if (cand.public) { throw new Error('đề chưa mở'); } S.moreNote = 'Đề số ' + d.variant + ' trở đi là đề luyện thêm, chỉ hiện đề bài khi có Vé ôn thi giảng của vị trí. Phòng tập bốc trong các đề công khai.'; drawSet(po, ''); return; }
			ev('draw'); showSet(po, d);
		}).catch(function (e) { app.innerHTML = '<p>Chưa bốc được đề: ' + esc(e.message) + '</p><p><button type="button" class="tp-btn is-ghost" id="tp-back">← Quay lại</button></p>'; $('#tp-back').addEventListener('click', renderSetup); });
	}
	function showSet(po, d) {
		var n = setPool(po).length || po.sets.length, c2 = ((d.parts[1] || {}).questions || [])[0] || {};
		var c2t = String(c2.stem || c2.question || '').replace(/\s+/g, ' ').trim(), subs = po.subjects || [];
		// Môn của Câu 2 (để AI nhận xét lời giảng đúng môn): vị trí nhiều môn (VD Toán + Tiếng Việt lớp 5) thì đoán theo chữ của Câu 2.
		S.subject = subs.length > 1 ? (subs.filter(function (x) { return (x === 'toan' && /toán/i.test(c2t)) || (x === 'tieng-viet-ngu-van' && /tiếng việt|ngữ văn/i.test(c2t)); })[0] || subs[0]) : (subs[0] || '');
		app.innerHTML = '<p class="tp-step">Bước 2/5 · Bốc thăm</p><h2>' + esc(po.title) + '</h2>'
			+ '<div class="tp-draw"><p class="tp-step" style="color:#7a5a1e">Đề bốc được: đề thi giảng số ' + d.variant + '</p>' + paperHtml(d)
			+ '<p class="tp-note">Đề luyện do Công Viên Chức biên soạn theo cấu trúc tại thông báo của Hội đồng, không phải đề của Hội đồng.</p></div>'
			+ (S.moreNote ? '<p class="tp-note">' + esc(S.moreNote) + '</p>' : '')
			+ '<p style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="tp-btn" id="tp-start">Bắt đầu ' + S.prep + ' phút chuẩn bị →</button><button type="button" class="tp-btn is-ghost" id="tp-again">Bốc đề khác</button><button type="button" class="tp-btn is-ghost" id="tp-back">← Thiết lập</button></p>'
			+ '<p class="tp-note">Bốc ngẫu nhiên trong ' + n + ' đề luyện của vị trí. Phòng thi thật không cho mang sách giáo khoa, tài liệu – chuẩn bị trong đúng ' + S.prep + ' phút, rồi trình bày liền 3 câu trong tối đa ' + S.teach + ' phút.</p>';
		$('#tp-again').addEventListener('click', function () { drawSet(po, ''); }); $('#tp-back').addEventListener('click', renderSetup);
		$('#tp-start').addEventListener('click', function () {
			// Nội dung Câu 2 (chữ trong ngoặc sau "nội dung" / "hoạt động"); mục tiêu điền sẵn từ "Yêu cầu cần đạt" / "Kết quả mong đợi" mà đề đã in.
			var mq = /(?:nội dung|hoạt động|chủ đề|bài)[^'"“‘]{0,40}['"“‘]([^'"”’]{3,140})['"”’]/i.exec(c2t), mq2 = !mq && /nội dung[^:.]{0,40}:\s*([^.;(]{3,140}(?:\([^)]{1,80}\))?)/i.exec(c2t), topic = mq ? mq[1] : (mq2 ? mq2[1].trim() : c2t.replace(/^(anh\/chị|thí sinh)\s+hãy\s+/i, '').slice(0, 140));
			var my = /(?:yêu cầu cần đạt|kết quả mong đợi)[^:]{0,40}:\s*(.+?)(?:\.\s*(?:Anh\/chị|Thí sinh|Yêu cầu)|$)/i.exec(c2t);
			var mt = my ? my[1].split(/;\s*/).map(function (x) { x = x.trim().replace(/[.;]+$/, ''); return x ? x.charAt(0).toUpperCase() + x.slice(1) : ''; }).filter(Boolean).slice(0, 3).join('\n') : '';
			P = { set: d, bai: 'Đề thi giảng số ' + d.variant + ' – ' + po.title, topic: topic, yccd: [], muctieu: mt, c1: '', c3: '', pcnl: '', dodung: '', nls: '', acts: [{}, {}, {}, {}] };
			startPrep();
		});
		app.scrollIntoView({ behavior: RM ? 'auto' : 'smooth', block: 'start' });
	}
	function reqList(m) {
		var reqs = [];
		(m && m.topics || []).forEach(function (t) { (t.requirements || []).forEach(function (q) { reqs.push((t.topic ? t.topic + ': ' : '') + q); }); });
		(m && m.requirements || []).forEach(function (q) { reqs.push(q); });
		return reqs;
	}
	function drawLesson(L, heading, poolText, again, bookMode) {
		ev('draw');
		S.lesson = L; // 23/12/2026: bài đã bốc -> câu chuyên môn / tình huống theo đúng bài ở màn kết quả
		var name = (L.label ? L.label + (L.title ? ': ' + L.title : '') : L.title) + (L.volume ? ' (' + L.volume + ')' : '');
		var unit = (L.unit_title ? (L.unit ? L.unit + ' ' : '') + L.unit_title : (L.unit || '')).replace(/\s+/g, ' ').trim();
		if (unit.replace(/[^\p{L}\p{N}]/gu, '').toLowerCase() === ((L.label || '') + (L.title || '')).replace(/[^\p{L}\p{N}]/gu, '').toLowerCase()) { unit = ''; }
		app.innerHTML = '<p class="tp-step">Bước 2/5 · Bốc thăm</p><h2>' + esc(heading) + '</h2>'
			+ '<div class="tp-draw"><p class="tp-step" style="color:#7a5a1e">Bài bốc được</p><h3>' + esc(name) + '</h3>'
			+ '<p class="tp-note">' + esc(L.book || '') + (unit ? ' · ' + esc(unit) : '') + (L.page ? ' · trang ' + esc(L.page) : '') + (L.url ? ' · <a href="' + esc(L.url) + '" target="_blank" rel="noopener nofollow">mở sách trên taphuan.nxbgd.vn ↗</a> (bản điện tử miễn phí của NXB Giáo dục)' : '') + '</p>'
			+ ((L.parts || []).length ? '<p class="tp-note">Các phần trong bài: ' + esc(L.parts.join(' · ')) + '</p>' : '')
			+ '<div id="tp-preq"><p class="tp-note">Đang lấy yêu cầu cần đạt của môn…</p></div>'
			+ '<label class="tp-f"><span>Mục tiêu / yêu cầu cần đạt của bài (tự ghi thêm, mỗi dòng 1 ý – xem trong sách giáo viên hoặc sách giáo khoa)</span><textarea class="tp-ta" id="tp-own" rows="3" placeholder="VD: Học sinh nhận biết được góc nhọn, góc tù, góc bẹt bằng thước đo góc"></textarea></label>'
			+ '<label class="tp-f"><span>Tên bài</span><input class="tp-in" id="tp-bai" maxlength="160" value="' + esc(name + (L.label && L.book ? ' – ' + L.book : '')) + '"></label></div>'
			+ '<p style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="tp-btn" id="tp-start">Bắt đầu ' + S.prep + ' phút chuẩn bị →</button><button type="button" class="tp-btn is-ghost" id="tp-again">Bốc lại</button>'
			+ (bookMode ? '<button type="button" class="tp-btn is-ghost" id="tp-ct">Bốc theo nội dung chương trình</button>' : '') + '<button type="button" class="tp-btn is-ghost" id="tp-back">← Thiết lập</button></p>'
			+ '<p class="tp-note">Bốc ngẫu nhiên trong ' + esc(poolText) + '. Phòng thi thật thường không cho mang tài liệu – hãy chuẩn bị trong đúng ' + S.prep + ' phút.</p>';
		$('#tp-again').addEventListener('click', again); $('#tp-back').addEventListener('click', renderSetup);
		if ($('#tp-ct')) { $('#tp-ct').addEventListener('click', function () { draw(true); }); }
		var reqs = [];
		function paintReqs(m) {
			var box = $('#tp-preq'); if (!box) { return; }
			reqs = reqList(m);
			var hint = (L.yccd || []).slice();
			if (!hint.length && m && m.lessons) { var same = m.lessons.filter(function (x) { return x.label === L.label && (!L.textbook_id || !x.textbook_id || x.textbook_id === L.textbook_id || x.book === L.book); })[0]; if (same) { hint = same.yccd || []; } }
			box.innerHTML = reqs.length ? '<p class="tp-note">Yêu cầu cần đạt của ' + esc(subjLabel(S.subject, S.grade)) + ' lớp ' + S.grade + ' (nguyên văn chương trình 2018) – tick 1–3 yêu cầu khớp với bài' + (hint.length ? '. <b>Đã tick sẵn gợi ý</b> (AI gắn theo tên bài, đã kiểm tra chéo – hãy xem lại)' : '') + ':</p><div class="tp-req" style="max-height:260px;overflow:auto">' + reqs.map(function (q, i) { return '<label><input type="checkbox" value="' + i + '"' + (hint.indexOf(q) >= 0 ? ' checked' : '') + '><span>' + esc(q) + '</span></label>'; }).join('') + '</div>' : '';
			var first = box.querySelector('input:checked'); if (first) { first.closest('label').scrollIntoView({ block: 'nearest' }); }
		}
		if (S.subject && S.grade) {
			if (MAT && MAT.subject === S.subject && +MAT.grade === +S.grade) { paintReqs(MAT); }
			else {
				fetch(C.ajax + '?action=cvc_tp_material&mon=' + encodeURIComponent(S.subject) + '&lop=' + S.grade, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { paintReqs(j && j.success ? j.data : null); }).catch(function () { var box = $('#tp-preq'); if (box) { box.innerHTML = ''; } });
			}
		} else { $('#tp-preq').innerHTML = ''; }
		$('#tp-start').addEventListener('click', function () {
			var ys = $$('#tp-preq input:checked').map(function (x) { return reqs[+x.value]; }).concat(($('#tp-own').value || '').split(/\n+/).map(function (x) { return x.trim(); }).filter(Boolean));
			if (!ys.length) { alertNote('Ghi hoặc tick ít nhất 1 mục tiêu / yêu cầu cần đạt cho bài.'); return; }
			P = { bai: $('#tp-bai').value.trim() || name, topic: name, yccd: ys.slice(0, 3), pcnl: '', dodung: '', nls: '', acts: [{}, {}, {}, {}] };
			startPrep();
		});
	}
	function alertNote(t) { var n = document.createElement('p'); n.className = 'tp-note'; n.setAttribute('role', 'alert'); n.textContent = t; app.appendChild(n); setTimeout(function () { n.remove(); }, 4000); }

	// ---------- màn hình 3: phiếu chuẩn bị (đếm ngược, hết giờ tự khóa) ----------
	var prepTimer = null;
	function startPrep() {
		var acts = phases().filter(function (p) { return /^a/.test(p.k); });
		var band = (D.nls_bands || {})[S.grade];
		app.innerHTML = '<div class="tp-bar" id="tp-pbar"><span>Chuẩn bị</span><span id="tp-pclock">' + mmss(S.prep * 60) + '</span></div>'
			+ '<p class="tp-step">Bước 3/5 · Phiếu chuẩn bị</p><h2>“' + esc(P.bai) + '”</h2>'
			+ (P.set
				? '<details class="tp-facts" open><summary><b>Đề thi (xem lại khi chuẩn bị)</b></summary>' + paperHtml(P.set) + '</details>'
					+ '<div class="tp-act"><h4>' + (isMn() ? 'Câu 1 – Kiến thức đúng và cách hướng dẫn trẻ' : 'Câu 1 – Lời giải và các bước hướng dẫn học sinh') + '</h4><label class="tp-f"><span>Ghi nháp ngắn (đáp án, các câu hỏi gợi mở, lỗi hay gặp)</span><textarea class="tp-ta" data-f="c1" placeholder="' + (isMn() ? 'VD: kiến thức đúng là… · con hãy quan sát… · nếu trẻ nhầm… thì…' : 'VD: đáp số… · bước 1 đọc đề, tóm tắt… · bước 2 gợi ý… · lỗi hay gặp…') + '"></textarea></label></div>'
					+ '<h3 style="margin:14px 0 4px">Câu 2 – Thiết kế và thực hành ' + (isMn() ? 'tổ chức hoạt động' : 'giảng dạy') + '</h3>'
					+ '<label class="tp-f"><span>Mục tiêu (bám ' + (isMn() ? 'kết quả mong đợi' : 'yêu cầu cần đạt') + '), mỗi dòng 1 ý</span><textarea class="tp-ta" data-f="muctieu" rows="3" placeholder="VD: ' + (isMn() ? 'Trẻ nhận biết và gọi đúng tên…' : 'Học sinh nhận biết được…') + '"></textarea></label>'
				: '<div class="tp-facts"><b>Yêu cầu cần đạt:</b><ul style="margin:4px 0 0;padding-left:18px">' + P.yccd.map(function (y) { return '<li>' + esc(y) + '</li>'; }).join('') + '</ul></div>')
			+ '<label class="tp-f"><span>Phẩm chất, năng lực hướng tới</span><textarea class="tp-ta" data-f="pcnl" placeholder="' + (isMn() ? 'VD: mạnh dạn, hứng thú khám phá; biết chia sẻ với bạn' : 'VD: năng lực giải quyết vấn đề toán học; chăm chỉ') + '"></textarea></label>'
			+ acts.map(function (a, i) {
				return '<div class="tp-act"><h4>' + (i + 1) + '. ' + esc(a.name) + ' <small class="tp-note">· ' + String(a.min).replace('.', ',') + ' phút</small></h4>'
					+ '<label class="tp-f"><span>' + (isMn() ? 'Trẻ làm gì' : 'Học sinh làm gì') + '</span><textarea class="tp-ta" data-a="' + i + '" data-k="task" placeholder="Nhiệm vụ cụ thể, cá nhân / nhóm"></textarea></label>'
					+ '<label class="tp-f"><span>Sản phẩm của ' + HS() + '</span><input class="tp-in" data-a="' + i + '" data-k="product" placeholder="VD: phiếu học tập đã điền, câu trả lời, sơ đồ"></label>'
					+ '<div class="tp-frame" data-frame="a' + (i + 1) + '"></div></div>';
			}).join('')
			+ '<label class="tp-f"><span>Đồ dùng, thiết bị</span><input class="tp-in" data-f="dodung" placeholder="VD: phiếu học tập, tranh, máy chiếu"></label>'
			+ (isMn() ? '' : '<label class="tp-f" style="margin-top:8px"><span>Năng lực số (không bắt buộc)' + (band ? ' · lớp ' + S.grade + ': ' + esc(band) : '') + '</span><input class="tp-in" data-f="nls" placeholder="Hoạt động nào, năng lực thành phần nào"></label>')
			+ '<div class="tp-frame" data-frame="' + (P.set ? 'd2' : 'intro') + '" style="margin-top:10px"></div>'
			+ (P.set ? '<div class="tp-act" style="margin-top:12px"><h4>Câu 3 – Xử lý tình huống sư phạm</h4><label class="tp-f"><span>Ghi nháp: vấn đề là gì, xử lý ngay thế nào, phối hợp với ai, phòng ngừa ra sao</span><textarea class="tp-ta" data-f="c3"></textarea></label><div class="tp-frame" data-frame="c3"></div></div>' : '')
			+ '<p style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="tp-btn is-gold" id="tp-teach">Vào giảng ' + S.teach + ' phút →</button><button type="button" class="tp-btn is-ghost" id="tp-cancel">Huỷ lượt này</button></p>'
			+ '<p class="tp-note">Khung câu dưới mỗi hoạt động tự điền từ phiếu của bạn – đọc thử thành tiếng để quen cách nói theo ' + (isMn() ? 'Chương trình giáo dục mầm non' : 'Chương trình 2018') + '.</p>';
		function refresh() {
			$$('[data-a]').forEach(function (el) { P.acts[+el.getAttribute('data-a')][el.getAttribute('data-k')] = el.value; });
			$$('[data-f]').forEach(function (el) { P[el.getAttribute('data-f')] = el.value; });
			if (P.set) { P.yccd = String(P.muctieu || '').split(/\n+/).map(function (x) { return x.trim(); }).filter(Boolean).slice(0, 3); }
			$$('[data-frame]').forEach(function (el) { el.innerHTML = frames(el.getAttribute('data-frame')).join(' '); });
		}
		// Tập lại: điền sẵn phiếu cũ để sửa, không viết lại từ đầu.
		$$('[data-a]').forEach(function (el) { el.value = P.acts[+el.getAttribute('data-a')][el.getAttribute('data-k')] || ''; });
		$$('[data-f]').forEach(function (el) { el.value = P[el.getAttribute('data-f')] || ''; });
		$$('textarea,input', app).forEach(function (el) { el.addEventListener('input', refresh); });
		refresh();
		var end = Date.now() + S.prep * 60000;
		function tick() {
			var left = (end - Date.now()) / 1000, bar = $('#tp-pbar');
			if (!bar) { clearInterval(prepTimer); return; }
			$('#tp-pclock').textContent = mmss(Math.max(0, left));
			bar.classList.toggle('is-warn', left <= 60 && left > 0);
			if (left <= 0) { clearInterval(prepTimer); bar.classList.add('is-bad'); $('#tp-pclock').textContent = 'Hết giờ – phiếu đã khóa'; refresh(); $$('textarea,input', app).forEach(function (el) { el.disabled = true; }); ev('prep_done', S.prep * 60); }
		}
		clearInterval(prepTimer); if (S.prep > 0) { prepTimer = setInterval(tick, 500); } else { $('#tp-pclock').textContent = 'Không giới hạn'; }
		$('#tp-teach').addEventListener('click', function () { refresh(); clearInterval(prepTimer); startTeach(); });
		$('#tp-cancel').addEventListener('click', function () { clearInterval(prepTimer); renderSetup(); });
	}

	// ---------- màn hình 4: giảng (toàn màn hình) ----------
	var wake = null, rec = null, recChunks = [], recStream = null, recMime = '';
	function keepAwake() { try { if (navigator.wakeLock && navigator.wakeLock.request) { navigator.wakeLock.request('screen').then(function (w) { wake = w; }).catch(function () {}); } } catch (e) { /* bỏ qua */ } }
	document.addEventListener('visibilitychange', function () { if (T && T.running && document.visibilityState === 'visible') { keepAwake(); } });
	function inApp() { return /FBAN|FBAV|Zalo|Instagram|Line\//i.test(navigator.userAgent || ''); }

	function startRecording(stage) {
		if (!S.video) { return Promise.resolve(); }
		if (!navigator.mediaDevices || !window.MediaRecorder) { T.videoNote = 'Trình duyệt này chưa hỗ trợ quay video – hãy mở bằng Chrome (Android) hoặc Safari (iPhone).'; return Promise.resolve(); }
		if (inApp()) { T.videoNote = 'Trình duyệt trong Zalo/Facebook thường chặn camera – hãy mở trang bằng Chrome hoặc Safari để quay.'; }
		return navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 854 }, height: { ideal: 480 }, frameRate: { ideal: 24 } }, audio: true }).then(function (stream) {
			recStream = stream; recChunks = [];
			['video/mp4;codecs=avc1', 'video/mp4', 'video/webm;codecs=vp8,opus', 'video/webm'].some(function (m) { if (MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(m)) { recMime = m; return true; } return false; });
			rec = new MediaRecorder(stream, recMime ? { mimeType: recMime, videoBitsPerSecond: 600000, audioBitsPerSecond: 64000 } : {});
			rec.ondataavailable = function (e) { if (e.data && e.data.size) { recChunks.push(e.data); } };
			rec.start(10000); T.recStart = Date.now();
			var v = document.createElement('video'); v.className = 'tp-cam'; v.muted = true; v.playsInline = true; v.setAttribute('playsinline', ''); v.srcObject = stream; v.play().catch(function () {});
			v.title = 'Chạm để ẩn / hiện'; v.addEventListener('click', function () { v.style.opacity = v.style.opacity === '0.05' ? '1' : '0.05'; });
			stage.appendChild(v); T.cam = v; ev('video', 1);
		}).catch(function () { T.videoNote = 'Chưa được cấp quyền camera/micro – lượt này tập không quay.'; });
	}
	function stopRecording() {
		// Có giới hạn chờ: một số máy (nhất là iPhone) không phát sự kiện "stop" → ghép từ các đoạn đã nhận, không bao giờ treo.
		return new Promise(function (ok) {
			if (!rec || rec.state === 'inactive') { ok(null); return; }
			var done = false;
			function finishBlob() {
				if (done) { return; } done = true;
				var blob = recChunks.length ? new Blob(recChunks, { type: recMime || recChunks[0].type || 'video/webm' }) : null; recChunks = [];
				if (recStream) { recStream.getTracks().forEach(function (t) { try { t.stop(); } catch (e) { /* bỏ qua */ } }); }
				rec = null; ok(blob && blob.size > 0 ? blob : null);
			}
			rec.onstop = function () { setTimeout(finishBlob, 50); };
			try { if (rec.requestData) { rec.requestData(); } } catch (e) { /* bỏ qua */ }
			try { rec.stop(); } catch (e) { finishBlob(); }
			setTimeout(finishBlob, 4000);
		});
	}
	// Ghi lời giảng: nhận dạng liên tục, tự khởi động lại khi trình duyệt ngắt (im lặng / hết phiên); gắn chữ vào phần đang giảng.
	function startSpeech(st) {
		if (!S.speech || !SR) { return; }
		var r; try { r = new SR(); } catch (e) { return; }
		r.lang = srLang(T.phases[T.i].k); r.continuous = true; r.interimResults = true; T.srRestarts = 0;
		var live = st.querySelector('#tp-s-live');
		r.onresult = function (e) {
			var interim = '';
			for (var i = e.resultIndex; i < e.results.length; i++) {
				var x = e.results[i], t = (x[0] && x[0].transcript || '').trim();
				if (x.isFinal) { if (t) { T.speech[T.i] += (T.speech[T.i] ? ' ' : '') + t; } } else { interim += ' ' + t; }
			}
			if (live) { var tail = (T.speech[T.i] + interim).trim(); live.textContent = tail ? '🎙 …' + tail.slice(-140) : ''; }
		};
		r.onerror = function (e) {
			if (e.error === 'not-allowed' || e.error === 'service-not-allowed') { T.srStop = true; T.speechNote = 'Trình duyệt chưa cho dùng micro / nhận dạng giọng nói, nên lượt này chưa ghi được lời giảng.'; }
			else if (e.error === 'audio-capture') { T.srStop = true; T.speechNote = 'Máy không cho vừa quay video vừa ghi lời giảng. Lần sau hãy tắt quay video nếu muốn AI nhận xét từ lời nói.'; }
			else if (e.error === 'network') { T.speechNote = 'Mạng chập chờn nên có đoạn lời giảng chưa ghi được.'; }
		};
		r.onend = function () { if (T && T.running && !T.srStop && T.srRestarts < 300) { T.srRestarts++; r.lang = srLang(T.phases[T.i].k); setTimeout(function () { try { r.start(); } catch (e) { /* đang chạy */ } }, 250); } };
		try { r.start(); T.sr = r; if (live) { live.textContent = '🎙 Đang ghi lời giảng…'; } } catch (e) { /* bỏ qua */ }
	}
	// 26/12/2026: vị trí / môn Tiếng Anh – phần thực hành dạy bằng tiếng Anh (các hoạt động), phần còn lại nói tiếng Việt.
	function srLang(k) { return S.subject === 'tieng-anh' && /^(a\d|end)$/.test(k || '') ? 'en-US' : 'vi-VN'; }
	function stopSpeech() { if (T && T.sr) { T.srStop = true; try { T.sr.stop(); } catch (e) { /* bỏ qua */ } } }
	function mark(label) { T.marks.push({ t: Math.max(0, (Date.now() - (T.recStart || T.start)) / 1000), label: label }); }

	function startTeach() {
		var ph = phases(); savedDrive = {};
		T = { phases: ph, i: 0, start: Date.now(), phaseStart: Date.now(), actual: ph.map(function () { return 0; }), speech: ph.map(function () { return ''; }), cards: [], cardsDue: [], marks: [], running: true };
		if (S.cards) { // 1–2 thẻ trong Hình thành kiến thức / Luyện tập, ở 30–80% thời lượng hoạt động
			var n = Math.random() < 0.5 ? 1 : 2, pool = CARDS.slice().sort(function () { return Math.random() - 0.5; });
			var ka = ph.map(function (p) { return p.k; });
			for (var c = 0; c < n; c++) { var pi = ka.indexOf(c === 0 ? 'a2' : 'a3'); if (pi < 0) { continue; } T.cardsDue.push({ phase: pi, at: ph[pi].min * 60 * (0.3 + Math.random() * 0.5), card: pool[c], shown: false }); }
		}
		var st = document.createElement('div'); st.className = 'tp-stage'; st.setAttribute('role', 'dialog'); st.setAttribute('aria-label', 'Đang giảng');
		st.innerHTML = '<div class="tp-s-top"><span id="tp-s-count"></span><span id="tp-s-total"></span></div><div class="tp-s-phase" id="tp-s-phase"></div><div class="tp-s-time" id="tp-s-time" aria-live="off"></div>'
			+ '<div class="tp-s-hint" id="tp-s-hint"></div><div class="tp-s-steps" id="tp-s-steps"></div><div class="tp-live" id="tp-s-live" aria-hidden="true"></div><div class="tp-s-acts"><button type="button" class="tp-s-next" id="tp-s-next">Sang phần tiếp →</button><button type="button" class="tp-s-end" id="tp-s-end">Kết thúc</button></div>';
		document.body.appendChild(st); document.documentElement.style.overflow = 'hidden'; T.stage = st;
		keepAwake(); ev('teach_start');
		startRecording(st).then(function () { startSpeech(st); mark(ph[0].name); if (rec) { $('#tp-s-count', st).innerHTML = '<span class="tp-rec">Đang quay</span> · ' + esc(P.bai); } });
		function showPhase() {
			var p = ph[T.i];
			$('#tp-s-phase', st).textContent = (T.i + 1) + '/' + ph.length + ' · ' + p.name;
			$('#tp-s-count', st).innerHTML = (rec ? '<span class="tp-rec">Đang quay</span> · ' : '') + esc(P.bai);
			var a = /^a(\d)$/.exec(p.k), task = a ? P.acts[+a[1] - 1].task : '';
			var hint = frames(p.k)[0] || ''; $('#tp-s-hint', st).innerHTML = (task ? '<div style="opacity:.8;font-size:.8em">' + (isMn() ? 'Trẻ' : 'Học sinh') + ': ' + esc(task) + '</div>' : '') + ((p.k === 'c1' || p.k === 'c3') && P[p.k] ? '<div style="opacity:.8;font-size:.8em;white-space:pre-line">' + esc(String(P[p.k]).slice(0, 220)) + '</div>' : '') + hint;
			$('#tp-s-steps', st).innerHTML = a && level() === 'thcs' ? ['Giao nhiệm vụ', 'Thực hiện', 'Báo cáo, thảo luận', 'Kết luận, nhận định'].map(function (s) { return '<span>' + s + '</span>'; }).join('') : '';
			$('#tp-s-next', st).textContent = T.i < ph.length - 1 ? 'Sang: ' + ph[T.i + 1].name + ' →' : 'Kết thúc bài giảng ✓';
		}
		function tick() {
			if (!T || !T.running) { return; }
			var now = Date.now(), inPhase = (now - T.phaseStart) / 1000, p = ph[T.i], left = p.min * 60 - inPhase, totalLeft = S.teach * 60 - (now - T.start) / 1000;
			$('#tp-s-time', st).textContent = mmss(left);
			$('#tp-s-total', st).textContent = 'Cả bài còn ' + mmss(totalLeft);
			var warnAt = Math.min(60, p.min * 60 * 0.25); st.classList.toggle('is-warn', left <= warnAt && left > 0); st.classList.toggle('is-bad', left <= 0); // báo sắp hết giờ ở 25% cuối (tối đa 1 phút)
			T.cardsDue.forEach(function (c) { if (!c.shown && c.phase === T.i && inPhase >= c.at && !st.querySelector('.tp-card')) { c.shown = true; showCard(c.card); } });
		}
		function showCard(card) {
			mark('Thẻ: ' + card[0]); T.cards.push(card[0]);
			var el = document.createElement('div'); el.className = 'tp-card'; el.setAttribute('role', 'alertdialog');
			el.innerHTML = '<b>Học sinh giả định</b><p>' + esc(card[0]) + '</p><small>Xử lý bằng lời như trước lớp thật, rồi bấm tiếp. Gợi ý của CVC: ' + esc(card[1]) + '</small><button type="button" class="tp-btn">Đã xử lý – tiếp tục</button>';
			st.appendChild(el); var b = el.querySelector('button'); b.focus(); b.addEventListener('click', function () { el.remove(); });
		}
		function next() {
			var now = Date.now(); T.actual[T.i] += (now - T.phaseStart) / 1000;
			if (T.i < ph.length - 1) { T.i++; T.phaseStart = now; mark(ph[T.i].name); showPhase(); tick(); if (T.sr && T.sr.lang !== srLang(ph[T.i].k)) { try { T.sr.stop(); } catch (e) { /* tự khởi động lại với ngôn ngữ mới */ } } } else { finish(); }
		}
		function finish() {
			if (!T.running) { return; }
			T.running = false; clearInterval(T.timer); var now = Date.now();
			if (T.i < ph.length && T.actual[T.i] === 0) { T.actual[T.i] = (now - T.phaseStart) / 1000; }
			T.total = (now - T.start) / 1000; T.completed = T.i === ph.length - 1;
			try { if (wake) { wake.release(); } } catch (e) { /* bỏ qua */ }
			ev('teach_done', T.total); stopSpeech();
			celebrate(st, ph);
			stopRecording().then(function (blob) {
				T.video = blob; if (blob) { saveVideo(blob); }
				var vs = st.querySelector('[data-cel-video]');
				if (vs) { vs.innerHTML = blob ? 'Video ' + sizeText(blob) + ' đã lưu tạm trên máy. <button type="button" class="tp-btn is-ghost" data-cel-save>Lưu về máy / gửi video</button>' + driveBtn() : (S.video ? 'Lượt này chưa quay được video' + (T.videoNote ? ': ' + esc(T.videoNote) : '.') : ''); var sb = vs.querySelector('[data-cel-save]'); if (sb) { sb.addEventListener('click', function () { shareVideo(blob); }); } bindDrive(vs, blob); }
			});
		}
		function celebrate(st, ph) {
			var dev = T.total - S.teach * 60, done = ph.filter(function (p, i) { return /^a/.test(p.k) && T.actual[i] >= 30; }).length;
			var box = document.createElement('div'); box.className = 'tp-cel'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-label', 'Hoàn thành bài giảng');
			box.innerHTML = '<div class="tp-cel-in">' + (RM ? '' : '<div class="tp-conf" aria-hidden="true">' + new Array(19).join('<i></i>') + '</div>')
				+ '<p class="tp-step" style="color:#7a5a1e">Hoàn thành lượt giảng</p><h2>Chúc mừng bạn đã giảng xong!</h2>'
				+ '<p>Giảng <b>' + mmss(T.total).replace('+', '') + '</b> / ' + S.teach + ' phút kế hoạch (' + (Math.abs(dev) <= 60 ? 'đúng giờ' : (dev > 0 ? 'quá ' : 'sớm ') + mmss(Math.abs(dev)).replace('+', '')) + ') · ' + done + '/4 hoạt động' + (T.cards.length ? ' · ' + T.cards.length + ' tình huống đã xử lý' : '') + '.</p>'
				+ (S.video ? '<p class="tp-note" data-cel-video>Đang hoàn tất video…</p>' : '')
				+ '<p style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px"><button type="button" class="tp-btn" data-cel-go>Tự chấm và xem kết quả →</button></p></div>';
			st.appendChild(box);
			var go = box.querySelector('[data-cel-go]'); go.focus();
			go.addEventListener('click', function () { st.remove(); document.documentElement.style.overflow = ''; renderScore(); app.scrollIntoView({ behavior: RM ? 'auto' : 'smooth', block: 'start' }); });
		}
		$('#tp-s-next', st).addEventListener('click', next);
		$('#tp-s-end', st).addEventListener('click', function () {
			if (T.i >= ph.length - 1) { next(); return; }
			if (st.querySelector('.tp-ask')) { return; }
			var q = document.createElement('div'); q.className = 'tp-card tp-ask'; q.setAttribute('role', 'alertdialog');
			q.innerHTML = '<b>Kết thúc sớm?</b><p>Còn ' + (ph.length - 1 - T.i) + ' phần chưa giảng. Kết thúc bài giảng bây giờ?</p><p style="display:flex;gap:8px;flex-wrap:wrap;margin:0"><button type="button" class="tp-btn" data-y>Kết thúc bài giảng</button><button type="button" class="tp-btn is-ghost" data-n>Giảng tiếp</button></p>';
			st.appendChild(q); q.querySelector('[data-n]').focus();
			q.querySelector('[data-n]').addEventListener('click', function () { q.remove(); });
			q.querySelector('[data-y]').addEventListener('click', function () { q.remove(); var now = Date.now(); T.actual[T.i] += (now - T.phaseStart) / 1000; T.phaseStart = now; finish(); });
		});
		showPhase(); tick(); T.timer = setInterval(tick, 250);
		$('#tp-s-next', st).focus();
	}

	// ---------- video: lưu trên máy (IndexedDB, tự xoá sau 7 ngày) ----------
	function idb(cb) {
		try {
			var r = indexedDB.open('cvc_tp', 1);
			r.onupgradeneeded = function () { r.result.createObjectStore('videos', { keyPath: 'id' }); };
			r.onsuccess = function () { cb(r.result); }; r.onerror = function () { cb(null); };
		} catch (e) { cb(null); }
	}
	function saveVideo(blob) {
		idb(function (db) {
			if (!db) { return; }
			try {
				var tx = db.transaction('videos', 'readwrite'), os = tx.objectStore('videos'), week = Date.now() - 7 * 864e5;
				os.openCursor().onsuccess = function (e) { var c = e.target.result; if (c) { if (c.value.created < week) { c.delete(); } c.continue(); } };
				os.put({ id: 'v' + Date.now(), created: Date.now(), blob: blob, marks: T.marks, bai: P.bai, mime: blob.type });
			} catch (e) { /* hết chỗ: video vẫn xem được trong lượt này */ }
		});
	}

	// ---------- màn hình 5: tự chấm ----------
	function autoVals() {
		var ph = T.phases, dev = ph.map(function (p, i) { return T.actual[i] - p.min * 60; });
		var actsOk = ph.filter(function (p, i) { return /^a/.test(p.k) && T.actual[i] >= 30; }).length;
		var totalDev = T.total - S.teach * 60, phaseOk = dev.filter(function (d) { return Math.abs(d) <= 60; }).length;
		return {
			auto_yccd: P.yccd.length > 0 ? 1 : 0,
			auto_acts: actsOk / 4,
			auto_total: Math.abs(totalDev) <= 60 ? 1 : Math.max(0, 1 - (Math.abs(totalDev) - 60) / 240),
			auto_phase: phaseOk / ph.length,
			auto_dd: (P.dodung || '').trim().length >= 3 ? 1 : 0,
			dev: dev, totalDev: totalDev
		};
	}
	function renderScore() {
		var A = autoVals();
		app.innerHTML = '<p class="tp-step">Bước 4/5 · Tự chấm</p><h2>Chấm lượt vừa giảng</h2>' + (P && P.set ? '<p class="tp-note"><b>Phiếu dưới đây chấm phần thực hành ' + (isMn() ? 'tổ chức hoạt động' : 'giảng dạy') + ' (Câu 2).</b> Câu 1 và Câu 3 tự đối chiếu với hướng dẫn trả lời của đề ở bước sau.</p>' : '') + '<p class="tp-note">Phiếu do Công Viên Chức đề xuất để tự luyện, không phải phiếu chấm của Hội đồng. Phần màu xanh máy đã tự tính; bạn tick phần còn lại (hoặc nhờ người nhà chấm). Thành thật để biết mình cần sửa gì.</p>'
			+ (T.videoNote ? '<div class="tp-fix">' + esc(T.videoNote) + '</div>' : '')
			+ '<div class="tp-score">' + GROUPS.map(function (g) {
				return '<div class="tp-grp"><h4><span>' + esc(g.name) + '</span><span>' + g.max + ' điểm</span></h4>' + g.q.map(function (q, qi) {
					if (/^auto_/.test(q[0])) { var v = A[q[0]]; return '<div class="tp-auto">Máy tính: ' + esc(q[1]) + ' → ' + (Math.round(v * q[2] * 2) / 2) + '/' + q[2] + '</div>'; }
					var text = q[0] === 'cards' ? (S.cards ? q[1] : 'Có lường trước tình huống học sinh trả lời sai / không tham gia và cách xử lý') : q[0];
					var pts = q[0] === 'cards' ? q[2] : q[1];
					return '<label><input type="checkbox" data-g="' + g.k + '" data-q="' + qi + '" data-p="' + pts + '"><span>' + esc(text) + ' <small class="tp-note">(' + pts + ')</small></span></label>';
				}).join('') + '</div>';
			}).join('') + '</div><p style="margin-top:12px"><button type="button" class="tp-btn" id="tp-done">Xem kết quả →</button></p>';
		$('#tp-done').addEventListener('click', function () {
			var by = {}; GROUPS.forEach(function (g) { by[g.k] = 0; g.q.forEach(function (q) { if (/^auto_/.test(q[0])) { by[g.k] += A[q[0]] * q[2]; } }); });
			$$('.tp-score input:checked').forEach(function (x) { by[x.getAttribute('data-g')] += +x.getAttribute('data-p'); });
			renderResult(by, A);
		});
	}

	// ---------- màn hình 6: kết quả ----------
	function renderResult(by, A) {
		var total = Math.round(GROUPS.reduce(function (s, g) { return s + by[g.k]; }, 0) * 2) / 2;
		var weak = GROUPS.slice().sort(function (a, b) { return by[a.k] / a.max - by[b.k] / b.max; })[0];
		ev('scored', total);
		if (window.CVCFeedback) { setTimeout(function () { window.CVCFeedback.ux({ where: 'tap-giang', tp: POS() ? POS().title : (S.subject || '') + ' ' + (S.grade || ''), question: 'Lượt tập giảng vừa rồi có chỗ nào khó thao tác không?' }); }, 4000); } // 26/12/2026
		var hist = lsGet('cvc_tp_hist', []); hist.unshift({ date: new Date().toLocaleDateString('vi-VN'), label: POS() ? POS().title : subjLabel(S.subject, S.grade) + ' ' + S.grade, bai: P.bai, score: total, dev: mmss(A.totalDev) }); lsSet('cvc_tp_hist', hist.slice(0, 10));
		var prev = hist[1] && hist[1].label === hist[0].label ? hist[1].score : null;
		app.innerHTML = '<p class="tp-step">Bước 5/5 · Kết quả</p><h2>“' + esc(P.bai) + '”</h2>'
			+ '<div class="tp-row" style="align-items:center;gap:18px"><div><div class="tp-big">' + total + '</div><div class="tp-note">/100 điểm tự chấm (tham khảo)' + (prev != null ? ' · lần trước ' + prev : '') + '</div></div>'
			+ '<div class="tp-fix" style="flex:1 1 260px"><b>Một việc cần sửa cho lần sau – ' + esc(weak.name) + ':</b> ' + esc(weak.fix) + '</div></div>'
			+ '<h3>Thời gian thực tế so với kế hoạch</h3><div class="tc-table-wrap"><table class="tp-tbl"><thead><tr><th>Phần</th><th>Kế hoạch</th><th>Thực tế</th><th>Lệch</th></tr></thead><tbody>'
			+ T.phases.map(function (p, i) { var d = A.dev[i]; return '<tr><td>' + esc(p.name) + '</td><td>' + mmss(p.min * 60) + '</td><td>' + mmss(T.actual[i]) + '</td><td class="' + (Math.abs(d) <= 60 ? 'tp-dev-ok' : 'tp-dev-bad') + '">' + (d >= 0 ? '+' : '−') + mmss(Math.abs(d)).replace('+', '') + '</td></tr>'; }).join('')
			+ '<tr><td><b>Cả bài</b></td><td>' + mmss(S.teach * 60) + '</td><td>' + mmss(T.total) + '</td><td class="' + (Math.abs(A.totalDev) <= 60 ? 'tp-dev-ok' : 'tp-dev-bad') + '">' + (A.totalDev >= 0 ? '+' : '−') + mmss(Math.abs(A.totalDev)).replace('+', '') + '</td></tr></tbody></table></div>'
			+ '<h3>Điểm theo nhóm</h3><ul>' + GROUPS.map(function (g) { return '<li>' + esc(g.name) + ': <b>' + (Math.round(by[g.k] * 2) / 2) + '</b>/' + g.max + '</li>'; }).join('') + '</ul>'
			+ (T.cards.length ? '<p class="tp-note">Thẻ học sinh giả định lượt này: ' + T.cards.map(esc).join('; ') + '</p>' : '')
			+ '<div id="tp-parts"></div><div class="tp-video" id="tp-video"></div><div class="tp-ai" id="tp-ai"></div>'
			+ '<p style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px"><button type="button" class="tp-btn" id="tp-redo">' + (P.set ? 'Tập lại đề này' : 'Tập lại bài này') + '</button><button type="button" class="tp-btn is-ghost" id="tp-new">' + (P.set ? 'Bốc đề khác' : 'Bốc bài khác') + '</button>'
			+ '<a class="tp-btn is-ghost" href="' + esc(C.lp + (C.lp.indexOf('?') < 0 ? '?' : '&') + 'mon=' + encodeURIComponent(S.subject) + '&lop=' + S.grade) + '">Soạn đủ kế hoạch ở Xưởng (AI nhận xét)</a></p>';
		if (T.video) { renderVideo(T.video, T.marks, $('#tp-video')); }
		renderAi($('#tp-ai')); renderParts($('#tp-parts'), total);
		$('#tp-redo').addEventListener('click', function () { P.acts = P.acts.map(function (a) { return { task: a.task, product: a.product }; }); startPrep(); });
		$('#tp-new').addEventListener('click', function () { if (posMode() && POS()) { drawPos(); } else if (MAT && (MAT.lessons || []).length) { drawBook(); } else if (MAT) { draw(); } else { loadMaterial(); } });
		app.scrollIntoView({ behavior: RM ? 'auto' : 'smooth', block: 'start' });
	}
	// 23/12/2026 (B3): các phần còn lại của bài thi theo hướng dẫn của Hội đồng (kiến thức chuyên môn, tình huống sư phạm).
	// 23/12/2026 (VIỆC 3): chạy cả chế độ tự chọn; ưu tiên câu theo đúng bài đã bốc (Công Viên Chức biên soạn theo YCCĐ),
	// không có thì dùng kho đề thi viết như trước. Chưa biết cấu trúc điểm (tự chọn) thì hiện cả hai phần, không ghi điểm.
	function renderParts(box, total) {
		if (!box) { return; }
		var po = POS(), L = S.lesson || null, parts = po && (po.parts || []).length ? po.parts : null;
		var tp = null, cm = null, th = null;
		if (P && P.set) { renderSetParts(box, total, parts || []); return; }
		if (parts) {
			tp = parts.filter(function (x) { return /giảng dạy/i.test(x.name); })[0];
			cm = parts.filter(function (x) { return /chuyên môn/i.test(x.name); })[0];
			th = parts.filter(function (x) { return /tình huống/i.test(x.name); })[0];
		} else if (S.subject && S.grade) {
			cm = { name: 'Kiểm tra kiến thức chuyên môn' }; th = { name: 'Giải quyết tình huống sư phạm' };
		}
		var head = parts ? '<b>Bài thi của vị trí: ' + esc(parts.map(function (x) { return x.name + ' ' + x.points; }).join(' + ')) + ' điểm.</b>'
			+ (tp ? '<p style="margin:6px 0 0">Phần giảng vừa tập: ' + total + '/100 → quy đổi ≈ <b>' + (Math.round(total * tp.points / 100 * 2) / 2) + '/' + tp.points + '</b> điểm (tự chấm, tham khảo).</p>' : '')
			: '<b>Các phần thi thường đi kèm phần giảng</b><p style="margin:6px 0 0" class="tp-note">Mỗi kỳ thi có cấu trúc điểm riêng (xem hướng dẫn của Hội đồng nơi bạn thi). Nhiều kỳ thi giảng tiểu học, THCS có thêm phần kiểm tra kiến thức chuyên môn và giải quyết tình huống sư phạm – tập luôn cả hai:</p>';
		if (!cm && !th) { if (parts) { box.innerHTML = '<div class="tp-facts" style="margin-top:14px">' + head + '</div>'; } return; }
		box.innerHTML = '<div class="tp-facts" style="margin-top:14px">' + head + '<div id="tp-pq"><p class="tp-note">Đang lấy câu luyện…</p></div></div>';
		function get(url) { return fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { return j && j.success ? j.data : null; }).catch(function () { return null; }); }
		var q1 = (L && L.key) || (S.subject && S.grade) ? get(C.ajax + '?action=cvc_tp_lesson&bai=' + encodeURIComponent((L && L.key) || '') + '&lop=' + (S.grade || '') + '&mon=' + encodeURIComponent(S.subject || '')) : Promise.resolve(null);
		var q2 = po ? get(C.ajax + '?action=cvc_tp_position&vt=' + po.id) : Promise.resolve(null);
		Promise.all([q1, q2]).then(function (r) {
			var ld = r[0] || {}, pd = r[1] || {}, own = ld.lesson || {}, bank = ld.bank || {}, out = $('#tp-pq'); if (!out) { return; }
			function pickList(k) {
				if ((own[k] || []).length) { return { list: own[k], lesson: true }; }
				if (po && (pd[k] || []).length) { return { list: pd[k], lesson: false }; }
				return { list: bank[k] || [], lesson: false };
			}
			function one(part, key) {
				if (!part) { return ''; }
				var src = pickList(key), pts = part.points ? ' · ' + part.points + ' điểm' : '';
				if (!src.list.length) { return '<div class="tp-act"><h4>' + esc(part.name) + pts + '</h4><p class="tp-note">Chưa có câu luyện đúng bài, đúng môn trong kho – ôn mục tiêu, yêu cầu cần đạt và phương pháp dạy học của bài.</p></div>'; }
				var q = src.list[Math.floor(Math.random() * src.list.length)];
				var url = C.eg + (C.eg.indexOf('?') < 0 ? '?' : '&') + (src.lesson || !q.set ? '' : 'de=' + encodeURIComponent(q.set) + '&') + 'cau=' + q.id;
				return '<div class="tp-act" data-pk="' + key + '"><h4>' + esc(part.name) + pts + (src.lesson ? ' <small class="tp-note">· theo bài vừa bốc</small>' : '') + '</h4><p style="white-space:pre-line;overflow-wrap:anywhere">' + esc(q.text) + '</p>'
					+ '<p style="display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 0"><a class="tp-btn is-gold" href="' + esc(url) + '">Viết câu trả lời – AI chấm</a>' + (src.list.length > 1 ? '<button type="button" class="tp-btn is-ghost" data-swap="' + key + '">Đổi câu</button>' : '') + '</p>'
					+ '<p class="tp-note">' + (src.lesson ? esc(ld.label || 'Câu luyện do Công Viên Chức biên soạn theo yêu cầu cần đạt, không phải đề của Hội đồng.') : 'Câu luyện từ kho đề thi viết của Công Viên Chức (cùng cấp học' + (key === 'cm' ? ', cùng môn' : '') + '), không phải câu của Hội đồng.') + '</p></div>';
			}
			function paint() { out.innerHTML = one(cm, 'cm') + one(th, 'th'); $$('[data-swap]', out).forEach(function (b) { b.addEventListener('click', paint); }); }
			paint();
		});
	}
	// 26/12/2026: kết quả của đề thi giảng 3 câu – Câu 2 quy đổi từ phiếu tự chấm; Câu 1, Câu 3 viết câu trả lời để AI chấm, xem hướng dẫn trả lời của đề.
	function renderSetParts(box, total, parts) {
		var d = P.set, tp = parts.filter(function (x) { return /giảng dạy|hoạt động giáo dục/i.test(x.name); })[0] || { points: (d.parts[1] || {}).points || 50 };
		var url = C.esu ? C.esu.replace('__DE__', encodeURIComponent(d.slug)) : '';
		var rows = (d.parts || []).map(function (pt, i) {
			if (i === 1) { return '<div class="tp-act"><h4>' + esc(((pt.questions[0] || {}).label || 'Câu 2')) + ' – ' + esc(pt.name) + ' · ' + pt.points + ' điểm</h4><p style="margin:0">Phiếu tự chấm ' + total + '/100 → quy đổi ≈ <b>' + (Math.round(total * tp.points / 100 * 2) / 2) + '/' + tp.points + '</b> điểm (tham khảo).</p></div>'; }
			return pt.questions.map(function (q) {
				var g = C.eg + (C.eg.indexOf('?') < 0 ? '?' : '&') + 'de=' + encodeURIComponent(d.slug) + '&cau=' + q.id;
				return '<div class="tp-act"><h4>' + esc(q.label || ('Câu ' + (i + 1))) + ' – ' + esc(pt.name) + ' · ' + (q.points || pt.points) + ' điểm</h4>'
					+ (P['c' + (i + 1)] ? '<p class="tp-note" style="white-space:pre-line">Nháp của bạn: ' + esc(P['c' + (i + 1)]) + '</p>' : '')
					+ '<p style="display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 0"><a class="tp-btn is-gold" href="' + esc(g) + '">Viết lại câu trả lời – AI chấm</a></p></div>';
			}).join('');
		}).join('');
		box.innerHTML = '<div class="tp-facts" style="margin-top:14px"><b>Đề thi giảng số ' + d.variant + ': ' + esc(parts.map(function (x) { return x.name + ' ' + x.points; }).join(' + ')) + ' điểm.</b>' + rows
			+ (url ? '<p style="margin:8px 0 0"><a href="' + esc(url) + '">Xem hướng dẫn trả lời và biểu điểm của đề này →</a></p>' : '') + '</div>';
	}
	function sizeText(blob) { return blob.size >= 1048576 ? Math.round(blob.size / 1048576) + ' MB' : Math.max(1, Math.round(blob.size / 1024)) + ' KB'; }
	function shareVideo(blob) {
		var ext = /mp4/.test(blob.type) ? 'mp4' : 'webm', name = 'tap-giang-' + new Date().toISOString().slice(0, 10) + '.' + ext;
		try {
			var file = new File([blob], name, { type: blob.type || 'video/' + ext });
			if (navigator.canShare && navigator.canShare({ files: [file] })) { navigator.share({ files: [file], title: 'Video tập giảng' }).catch(function () {}); return; }
		} catch (e) { /* tải xuống */ }
		var u = URL.createObjectURL(blob), a = document.createElement('a'); a.href = u; a.download = name; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(u); }, 60000);
	}
	function renderVideo(blob, marks, box) {
		var url = URL.createObjectURL(blob), mb = sizeText(blob);
		box.innerHTML = '<h3>Xem lại video buổi tập</h3><video controls playsinline src="' + url + '"></video><div class="tp-marks">' + marks.map(function (m, i) { return '<button type="button" class="tp-chip" data-m="' + i + '">' + mmss(m.t).replace('+', '') + ' · ' + esc(m.label) + '</button>'; }).join('') + '</div>'
			+ '<p class="tp-note">Video ' + mb + ', chỉ lưu trên máy này (tự xoá sau 7 ngày). <button type="button" class="tp-btn is-ghost" id="tp-save">Lưu về máy / gửi</button>' + driveBtn() + '</p>';
		var v = box.querySelector('video');
		$$('[data-m]', box).forEach(function (b) { b.addEventListener('click', function () { v.currentTime = marks[+b.getAttribute('data-m')].t; v.play().catch(function () {}); }); });
		box.querySelector('#tp-save').addEventListener('click', function () { shareVideo(blob); });
		bindDrive(box, blob);
	}

	// ---------- AI nhận xét bài giảng (cần đăng nhập) ----------
	function planText() {
		var acts = T.phases.filter(function (p) { return /^a/.test(p.k); }), out = [];
		if ((P.pcnl || '').trim()) { out.push('Phẩm chất, năng lực: ' + P.pcnl.trim()); }
		acts.forEach(function (a, i) { var x = P.acts[i] || {}; if ((x.task || x.product || '').trim()) { out.push('Hoạt động ' + (i + 1) + ' (' + a.name + '): học sinh ' + (x.task || '…').trim() + (x.product ? '; sản phẩm: ' + x.product.trim() : '')); } });
		if ((P.dodung || '').trim()) { out.push('Đồ dùng: ' + P.dodung.trim()); }
		if ((P.nls || '').trim()) { out.push('Năng lực số: ' + P.nls.trim()); }
		return out.join('\n');
	}
	function renderAi(box) {
		if (!box) { return; }
		if (P && P.set && !isMn() && (!S.subject || !S.grade)) { box.innerHTML = '<p class="tp-note">AI nhận xét lời giảng chưa xác định được môn của vị trí này. Bạn vẫn tự chấm và xem lại video như thường.</p>'; return; }
		var had = T.speech && T.speech.some(function (x) { return x.trim().length > 0; });
		box.innerHTML = '<h3>AI nhận xét bài giảng</h3>'
			+ (T.speechNote ? '<div class="tp-fix">' + esc(T.speechNote) + '</div>' : '')
			+ '<p class="tp-note">' + (had ? 'Dưới đây là lời giảng máy ghi được (có thể sai chữ). Sửa những chỗ sai làm đổi ý, không cần sửa chính tả, rồi bấm nhờ AI nhận xét.' : 'Ghi lại ý chính bạn đã nói ở từng phần – càng sát lời nói thật càng tốt (ít nhất vài câu mỗi phần). AI nhận xét theo 7 nhóm của phiếu và chỉ ra câu nên nói lại.') + '</p>'
			+ T.phases.map(function (p, i) { return '<label class="tp-ai-ph"><span>' + (i + 1) + '. ' + esc(p.name) + '</span><textarea class="tp-ta" data-sp="' + i + '" rows="' + (T.speech[i].length > 300 ? 5 : 3) + '" maxlength="8000">' + esc(T.speech[i]) + '</textarea></label>'; }).join('')
			+ '<p style="display:flex;gap:10px;flex-wrap:wrap;align-items:center"><button type="button" class="tp-btn is-gold" id="tp-ai-go">Nhờ AI nhận xét</button><span class="tp-note" id="tp-ai-count"></span></p>'
			+ '<p class="tp-note">Cần đăng nhập (miễn phí) · tối đa 2 lượt mỗi ngày · Công Viên Chức chỉ lưu kết quả nhận xét, không lưu lời giảng, âm thanh hay video.</p><div id="tp-ai-out" aria-live="polite"></div>';
		function count() { var n = $$('[data-sp]', box).reduce(function (s, t) { return s + t.value.trim().length; }, 0); box.querySelector('#tp-ai-count').textContent = n + ' ký tự' + (n < 300 ? ' (cần ít nhất 300)' : ''); return n; }
		$$('[data-sp]', box).forEach(function (t) { t.addEventListener('input', count); }); count();
		box.querySelector('#tp-ai-go').addEventListener('click', function () {
			if (!P.yccd.length) { box.querySelector('#tp-ai-out').innerHTML = '<p class="tp-fix">Ghi ít nhất 1 mục tiêu của bài ở phiếu chuẩn bị (bấm “Tập lại”) để AI có căn cứ nhận xét.</p>'; return; }
			if (count() < 300) { box.querySelector('#tp-ai-out').innerHTML = '<p class="tp-fix">Lời giảng còn quá ngắn để nhận xét – cần ít nhất 300 ký tự (khoảng 1–2 phút nói).</p>'; return; }
			var payload = { subject: S.subject || (isMn() ? 'mam-non' : ''), grade: isMn() ? 0 : S.grade, age: isMn() && POS() ? POS().grade_label || '' : '', title: P.bai, teach_min: S.teach, yccd: P.yccd, plan: planText(), cards: T.cards,
				source: had ? 'speech' : 'typed', phases: T.phases.map(function (p, i) { return { name: p.name, plan_sec: Math.round(p.min * 60), actual_sec: Math.round(T.actual[i]), text: box.querySelector('[data-sp="' + i + '"]').value.trim() }; }) };
			sendReview(payload, box.querySelector('#tp-ai-out'), this);
		});
	}
	function sendReview(payload, out, btn) {
		btn.disabled = true; var label = btn.textContent; btn.textContent = 'AI đang đọc bài giảng… (khoảng 30–60 giây)';
		out.innerHTML = '';
		var fd = new FormData(); fd.append('action', 'cvc_tp_review'); fd.append('nonce', C.nonce || ''); fd.append('payload', JSON.stringify(payload));
		fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			btn.disabled = false; btn.textContent = label;
			if (j && j.success) { try { localStorage.removeItem('cvc_tp_pending'); } catch (e) { /* bỏ qua */ } ev('ai_review'); renderReview(out, j.data); return; }
			var d = (j && j.data) || {};
			if (d.code === 'login') {
				lsSet('cvc_tp_pending', { at: Date.now(), bai: payload.title, payload: payload });
				out.innerHTML = '<div class="tp-fix">' + esc(d.message) + ' Lời giảng của bạn đã được giữ lại trên máy này – đăng nhập xong, quay lại trang này để gửi tiếp.<p style="margin:8px 0 0"><a class="tp-btn" href="' + esc(d.login) + '">Đăng nhập</a></p></div>';
				return;
			}
			out.innerHTML = '<p class="tp-fix">' + esc(d.message || 'Chưa nhận xét được lúc này, hãy thử lại sau ít phút.') + '</p>';
		}).catch(function () { btn.disabled = false; btn.textContent = label; out.innerHTML = '<p class="tp-fix">Mất kết nối – hãy thử lại (lời giảng vẫn còn trong ô).</p>'; });
	}
	function renderReview(out, d) {
		var r = d.result || {};
		out.innerHTML = '<div class="tp-ai-res">'
			+ '<div class="tp-fix"><b>Tổng quan:</b> ' + esc(r.tong_quan) + '</div>'
			+ ((r.diem_manh || []).length ? '<div><b>Điểm mạnh</b><ul>' + r.diem_manh.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></div>' : '')
			+ ((r.uu_tien || []).length ? '<div><b>3 việc nên sửa cho lần tập sau</b><ol>' + r.uu_tien.map(function (u) { return '<li>' + esc(u.viec) + (u.phan ? ' <small class="tp-note">(' + esc(u.phan) + ')</small>' : '') + (u.vi_sao ? '<br><small class="tp-note">' + esc(u.vi_sao) + '</small>' : '') + '</li>'; }).join('') + '</ol></div>' : '')
			+ (r.nhom || []).map(function (g) { return '<div class="tp-ai-g"><h4><span>' + esc(g.name) + '</span><span class="tp-lv tp-lv-' + esc(g.muc) + '">' + esc(g.muc_label) + '</span></h4><p style="margin:0">' + esc(g.nhan_xet) + '</p>' + (g.dan_chung || []).map(function (q) { return '<p class="tp-q">“' + esc(q) + '”</p>'; }).join('') + '</div>'; }).join('')
			+ ((r.cau_noi || []).length ? '<div><b>Câu nên nói lại</b><div style="display:grid;gap:8px;margin-top:6px">' + r.cau_noi.map(function (c) { return '<div class="tp-say"><span>Bạn nói: <s>' + esc(c.goc) + '</s></span><span>Nên nói: <b>' + esc(c.nen) + '</b></span></div>'; }).join('') + '</div></div>' : '')
			+ '<p class="tp-note">Nhận xét của AI theo phiếu tự luyện do Công Viên Chức đề xuất, để tham khảo – không phải đánh giá của Hội đồng thi. Câu trích dẫn đã được máy đối chiếu với lời giảng bạn gửi.' + (d.left_today != null ? ' Hôm nay còn ' + d.left_today + ' lượt nhận xét.' : '') + '</p></div>';
	}
	// Lượt chờ gửi (người chưa đăng nhập bấm nhận xét → đăng nhập → quay lại).
	function pendingData() { var p = lsGet('cvc_tp_pending', null); return p && p.payload && Date.now() - p.at < 6 * 3600000 ? p : null; }
	function pendingBox() { var p = pendingData(); return p ? '<div class="tp-ai" id="tp-pending"><b>Bạn có lượt giảng “' + esc(p.bai) + '” chưa nhận xét.</b><p style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 0"><button type="button" class="tp-btn is-gold" id="tp-pend-go">Nhờ AI nhận xét ngay</button><button type="button" class="tp-btn is-ghost" id="tp-pend-x">Bỏ lượt này</button></p><div id="tp-pend-out" aria-live="polite"></div></div>' : ''; }
	function bindPending() {
		var go = $('#tp-pend-go'); if (!go) { return; }
		go.addEventListener('click', function () { var p = pendingData(); if (p) { sendReview(p.payload, $('#tp-pend-out'), go); } });
		$('#tp-pend-x').addEventListener('click', function () { try { localStorage.removeItem('cvc_tp_pending'); } catch (e) { /* bỏ qua */ } $('#tp-pending').remove(); });
	}

	// ---------- lưu video vào Google Drive của người ôn (scope drive.file: ứng dụng chỉ thấy file do chính nó tạo) ----------
	var DRIVE_DIR = 'Công Viên Chức – Tập giảng', gisP = null, savedDrive = {};
	function driveOn() { return !!(D.drive && C.gcid); }
	function gisLoad() {
		if (gisP) { return gisP; }
		gisP = new Promise(function (ok, no) { if (window.google && google.accounts && google.accounts.oauth2) { ok(); return; } var sc = document.createElement('script'); sc.src = 'https://accounts.google.com/gsi/client'; sc.async = true; sc.onload = function () { ok(); }; sc.onerror = function () { gisP = null; no(); }; document.head.appendChild(sc); });
		return gisP;
	}
	function driveBtn() { if (!driveOn()) { return ''; } gisLoad().catch(function () {}); return ' <button type="button" class="tp-btn is-ghost" data-drive>Lưu vào Google Drive</button><span data-drive-st></span>'; }
	function bindDrive(root, blob) {
		var b = root.querySelector('[data-drive]'), el = root.querySelector('[data-drive-st]'); if (!b) { return; }
		b.addEventListener('click', function () { driveSave(blob, el, b); });
	}
	function driveSave(blob, el, btn) {
		if (savedDrive.link) { el.innerHTML = ' <a href="' + esc(savedDrive.link) + '" target="_blank" rel="noopener">Đã lưu – mở video trên Drive ↗</a>'; return; }
		if (!(window.google && google.accounts && google.accounts.oauth2)) { el.textContent = ' Đang kết nối Google, bấm lại sau 1–2 giây…'; gisLoad().catch(function () { el.textContent = ' Chưa tải được dịch vụ Google – kiểm tra mạng rồi thử lại.'; }); return; }
		var tc = google.accounts.oauth2.initTokenClient({
			client_id: C.gcid, scope: 'https://www.googleapis.com/auth/drive.file',
			callback: function (r) { if (!r || r.error || !r.access_token) { el.textContent = ' Chưa được cấp quyền lưu vào Google Drive.'; return; } driveUpload(r.access_token, blob, el, btn); },
			error_callback: function () { el.textContent = ' Cửa sổ Google đã đóng – bấm lại nếu muốn lưu.'; }
		});
		tc.requestAccessToken();
	}
	function driveUpload(tok, blob, el, btn) {
		btn.disabled = true;
		el.innerHTML = ' <span class="tp-note">Đang chuẩn bị thư mục “' + esc(DRIVE_DIR) + '”…</span><div class="tp-prog" aria-hidden="true"><i></i></div>';
		var bar = el.querySelector('.tp-prog i'), H = { Authorization: 'Bearer ' + tok };
		var q = "name='" + DRIVE_DIR.replace(/'/g, "\\'") + "' and mimeType='application/vnd.google-apps.folder' and trashed=false";
		function fail(msg) { btn.disabled = false; el.innerHTML = ' <span class="tp-note">' + esc(msg) + '</span>'; ev('drive_fail'); }
		fetch('https://www.googleapis.com/drive/v3/files?pageSize=1&fields=files(id)&q=' + encodeURIComponent(q), { headers: H }).then(function (r) { if (!r.ok) { throw new Error('dir ' + r.status); } return r.json(); }).then(function (j) {
			if (j.files && j.files[0]) { return j.files[0].id; }
			return fetch('https://www.googleapis.com/drive/v3/files?fields=id', { method: 'POST', headers: Object.assign({ 'Content-Type': 'application/json; charset=UTF-8' }, H), body: JSON.stringify({ name: DRIVE_DIR, mimeType: 'application/vnd.google-apps.folder' }) }).then(function (r) { if (!r.ok) { throw new Error('mkdir ' + r.status); } return r.json(); }).then(function (x) { return x.id; });
		}).then(function (dir) {
			var ext = /mp4/.test(blob.type) ? 'mp4' : 'webm', type = blob.type || 'video/' + ext, day = new Date().toLocaleDateString('vi-VN').replace(/\//g, '-');
			var desc = 'Video tập giảng – Công Viên Chức. ' + subjLabel(S.subject, S.grade) + ' lớp ' + S.grade + '.\n' + T.marks.map(function (m) { return mmss(m.t).replace('+', '') + ' ' + m.label; }).join('\n');
			return fetch('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id,webViewLink', { method: 'POST', headers: Object.assign({ 'Content-Type': 'application/json; charset=UTF-8', 'X-Upload-Content-Type': type, 'X-Upload-Content-Length': String(blob.size) }, H),
				body: JSON.stringify({ name: 'Tập giảng – ' + P.bai.slice(0, 80) + ' – ' + day + '.' + ext, parents: [dir], description: desc.slice(0, 4000) }) }).then(function (r) { if (!r.ok) { throw new Error('init ' + r.status); } var loc = r.headers.get('Location'); if (!loc) { throw new Error('no-location'); } return { loc: loc, type: type }; });
		}).then(function (u) {
			el.querySelector('.tp-note').textContent = 'Đang tải lên Google Drive… 0%';
			var CH = 8 * 1024 * 1024, size = blob.size, tries = 0;
			function put(start) {
				var end = Math.min(size, start + CH), x = new XMLHttpRequest();
				x.open('PUT', u.loc); x.setRequestHeader('Content-Range', 'bytes ' + start + '-' + (end - 1) + '/' + size);
				x.upload.onprogress = function (e) { var pct = Math.floor((start + (e.loaded || 0)) / size * 100); bar.style.width = pct + '%'; el.querySelector('.tp-note').textContent = 'Đang tải lên Google Drive… ' + pct + '% (giữ trang này mở)'; };
				x.onload = function () {
					if (x.status === 200 || x.status === 201) { tries = 0; var j = {}; try { j = JSON.parse(x.responseText); } catch (e) { /* bỏ qua */ } done(j); return; }
					if (x.status === 308) { tries = 0; var rg = x.getResponseHeader('Range'), m = rg && /bytes=0-(\d+)/.exec(rg); put(m ? +m[1] + 1 : end); return; }
					retry(start, 'HTTP ' + x.status);
				};
				x.onerror = function () { retry(start, 'mạng'); };
				x.send(blob.slice(start, end, u.type));
			}
			function retry(start, why) { if (++tries > 4) { fail('Tải lên bị gián đoạn (' + why + '). Video vẫn còn trên máy – bấm lại để thử.'); return; } setTimeout(function () { put(start); }, 1500 * tries); }
			put(0);
		}).catch(function (e) {
			var m = String(e && e.message || '');
			fail(/ 403/.test(m) ? 'Google từ chối (chưa bật quyền Drive cho ứng dụng). Bạn dùng tạm nút “Lưu về máy / gửi video”.' : 'Chưa lưu được vào Google Drive. Bạn dùng tạm nút “Lưu về máy / gửi video”.');
		});
		function done(j) {
			btn.disabled = false; bar.style.width = '100%';
			var link = j.webViewLink || (j.id ? 'https://drive.google.com/file/d/' + j.id + '/view' : '');
			savedDrive = { link: link }; ev('drive_saved', blob.size / 1048576);
			el.innerHTML = ' <a href="' + esc(link) + '" target="_blank" rel="noopener">Đã lưu vào Google Drive của bạn – mở video ↗</a> <small class="tp-note">(chỉ bạn xem được, trừ khi bạn tự chia sẻ)</small> <span data-rec></span>';
			if (!j.id) { return; }
			var fd = new FormData(); fd.append('action', 'cvc_tp_videos'); fd.append('op', 'save'); fd.append('nonce', C.nonce || '');
			fd.append('payload', JSON.stringify({ drive_file_id: j.id, web_link: link, title: P.bai, subject: S.subject, grade: S.grade, size_bytes: blob.size, duration_sec: Math.round(T.total || 0), marks: T.marks.slice(0, 40) }));
			fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (k) {
				var rec = el.querySelector('[data-rec]'); if (!rec) { return; }
				rec.innerHTML = k && k.success ? '<small class="tp-note">· đã thêm vào “Video tập giảng của tôi”.</small>' : (k && k.data && k.data.code === 'login' ? '<small class="tp-note">· <a href="' + esc(k.data.login) + '">Đăng nhập</a> để trang này nhớ danh sách video của bạn.</small>' : '');
			}).catch(function () {});
		}
	}
	function loadMyVideos() {
		var box = $('#tp-vids'); if (!box || !C.nonce) { return; }
		var fd = new FormData(); fd.append('action', 'cvc_tp_videos'); fd.append('op', 'list'); fd.append('nonce', C.nonce);
		fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			if (!j || !j.success || !j.data || !j.data.length) { return; }
			box.hidden = false;
			box.innerHTML = '<div class="tp-hist"><b>Video tập giảng của tôi</b> <small class="tp-note">(nằm trong Google Drive của bạn, thư mục “' + esc(DRIVE_DIR) + '”)</small><ul>' + j.data.map(function (v) {
				return '<li><a href="' + esc(v.web_link) + '" target="_blank" rel="noopener">' + esc(v.title) + '</a> · ' + esc((v.label ? v.label + ' ' + (v.grade || '') + ' · ' : '') + new Date(v.created_at.replace(' ', 'T')).toLocaleDateString('vi-VN')) + (v.duration_sec ? ' · ' + mmss(v.duration_sec).replace('+', '') : '') + ' <button type="button" class="tp-chip" data-vdel="' + v.id + '" title="Bỏ khỏi danh sách (file trên Drive vẫn còn)">Bỏ</button></li>';
			}).join('') + '</ul></div>';
			$$('[data-vdel]', box).forEach(function (b) { b.addEventListener('click', function () {
				var f2 = new FormData(); f2.append('action', 'cvc_tp_videos'); f2.append('op', 'del'); f2.append('id', b.getAttribute('data-vdel')); f2.append('nonce', C.nonce);
				fetch(C.ajax, { method: 'POST', body: f2, credentials: 'same-origin' }).then(function () { b.closest('li').remove(); });
			}); });
		}).catch(function () {});
	}

	renderSetup();
	if (C.ky) { app.scrollIntoView({ block: 'start' }); }
})();
