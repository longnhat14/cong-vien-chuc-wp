/**
 * Trang đọc sách trên web (29/12/2026, template-document-read.php): đọc theo từng chương, mục lục, chương trước / sau,
 * cỡ chữ / giãn dòng / nền / kiểu chữ (dùng chung lựa chọn với "Đọc dễ" ở trang sách), nhớ chỗ đang đọc.
 * Không gọi API nội dung: chữ đã có sẵn trong trang (máy chủ đã cắt phần đọc thử nếu chưa mua).
 */
(function () {
	'use strict';
	var root = document.querySelector('main.bkr');
	if (!root) { return; }
	var cfg = {};
	try { cfg = JSON.parse(root.querySelector('.bkr-cfg').textContent) || {}; } catch (e) { cfg = {}; }
	var q = function (s, el) { return (el || root).querySelector(s); };
	var qa = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };
	var store = {
		get: function (k) { try { return JSON.parse(window.localStorage.getItem(k)); } catch (e) { return null; } },
		set: function (k, v) { try { window.localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* trình duyệt chặn lưu */ } }
	};
	var KEY = 'cvc-bkr:' + cfg.slug;
	var prefs = store.get('cvc-rd-prefs') || {}; // chung với "Đọc dễ" ở trang sách
	var text = q('.bkr-text');
	var bar = q('.bkr-bar');
	var pager = q('.bkr-pager');
	var lockBox = q('.bkr-locked');
	var tocList = q('.bkr-toc-list');
	var toast = q('.bkr-toast');
	var smooth = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

	function say(msg) {
		if (!toast) { return; }
		toast.textContent = msg;
		toast.classList.add('is-on');
		clearTimeout(say.t);
		say.t = setTimeout(function () { toast.classList.remove('is-on'); }, 2400);
	}
	function clean(s) { return String(s || '').replace(/\s+/g, ' ').trim(); }

	/* ---------- Chia chương ---------- */
	var gen = q('.cvc-gen', text);
	var chapters = []; // {el, id, title, locked}
	if (gen) {
		// Sách tự sinh (DocRenderer): <section id="phan-N"> + phụ lục "can-cu" / "nguon"; mục lục đầy đủ trong nav.cvc-gen-toc.
		var secs = qa(':scope > section[id]', gen);
		var have = {};
		secs.forEach(function (s) { have[s.id] = s; });
		var tocLinks = qa('.cvc-gen-toc a[href^="#"]', gen);
		tocLinks.forEach(function (a) {
			var id = a.getAttribute('href').slice(1);
			chapters.push({ el: have[id] || null, id: id, title: clean(a.textContent), locked: !have[id] });
		});
		secs.forEach(function (s) {
			if (!chapters.some(function (c) { return c.id === s.id; })) {
				var h = q('h2', s);
				chapters.push({ el: s, id: s.id, title: clean(h ? h.textContent : s.id), locked: false });
			}
		});
		// Tiêu đề chương lặp lại ngay dưới (h2 "1. Tên" rồi h3 "Tên"): ẩn dòng lặp.
		secs.forEach(function (s) {
			var h2 = q(':scope > h2', s);
			var nx = h2 && h2.nextElementSibling;
			if (nx && /^H[34]$/.test(nx.tagName) && clean(nx.textContent).toLowerCase() === clean(h2.textContent).replace(/^\d+\.\s*/, '').toLowerCase()) {
				nx.classList.add('bkr-dup');
			}
		});
	} else {
		// Tài liệu tải lên (bản Đọc dễ): chia theo h2.
		var host = text;
		var h2s = qa('h2', text);
		if (h2s.length >= 2) {
			host = h2s[0].parentNode;
			if (h2s.every(function (h) { return h.parentNode === host; })) {
				var cur = null;
				var n = 0;
				Array.prototype.slice.call(host.childNodes).forEach(function (node) {
					if (node.nodeType === 1 && node.tagName === 'H2') {
						n++;
						cur = document.createElement('section');
						cur.id = node.id || ('chuong-' + n);
						if (node.id) { node.removeAttribute('id'); }
						host.insertBefore(cur, node);
						chapters.push({ el: cur, id: cur.id, title: clean(node.textContent), locked: false });
					}
					if (cur && node !== cur) { cur.appendChild(node); }
				});
			}
		}
	}
	// Phần trước chương đầu (dòng phiên bản, lời mở đầu): chỉ hiện ở chương đầu khi đọc từng chương.
	if (chapters.length && chapters[0].el) {
		var first = chapters[0].el;
		Array.prototype.slice.call(first.parentNode.children).some(function (el) {
			if (el === first) { return true; }
			el.classList.add('bkr-pre');
			return false;
		});
	}
	var open = chapters.filter(function (c) { return !c.locked; });
	var paged = open.length >= 2;
	if (!paged) { root.classList.add('is-single'); }

	/* ---------- Mục lục ---------- */
	chapters.forEach(function (c, i) {
		var li = document.createElement('li');
		var a = document.createElement('a');
		a.href = '#' + c.id;
		a.setAttribute('data-ch', c.id);
		a.textContent = c.title;
		if (c.locked) {
			li.className = 'is-locked';
			var lk = document.createElement('i');
			lk.className = 'fa-solid fa-lock';
			lk.setAttribute('aria-hidden', 'true');
			a.appendChild(lk);
		}
		li.appendChild(a);
		tocList.appendChild(li);
		c.li = li;
		c.idx = i;
	});
	if (!chapters.length) { qa('[data-act="toc"]').forEach(function (b) { b.hidden = true; }); }

	/* ---------- Hiển thị chương ---------- */
	var curCh = null;
	var flow = prefs.flow === 'all' ? 'all' : 'ch';
	function hdrH() {
		var h = document.querySelector('header.ch-header') || document.querySelector('header');
		if (!h) { return 0; }
		var cs = window.getComputedStyle(h);
		return (cs.position === 'fixed' || cs.position === 'sticky') ? Math.max(0, (parseFloat(cs.top) || 0) + h.offsetHeight) : 0;
	}
	function syncTop() { root.style.setProperty('--bkr-top', hdrH() + 'px'); }
	function topOffset() { return hdrH() + (bar ? bar.offsetHeight : 0) + 8; }
	function scrollToEl(el, how) {
		if (!el) { return; }
		window.scrollTo({ top: Math.max(0, window.pageYOffset + el.getBoundingClientRect().top - topOffset()), behavior: how || smooth });
	}
	function chOf(id) { for (var i = 0; i < chapters.length; i++) { if (chapters[i].id === id) { return chapters[i]; } } return null; }
	function neighbor(c, d) {
		var i = open.indexOf(c) + d;
		return i >= 0 && i < open.length ? open[i] : null;
	}
	function setLabel(c) {
		var lb = q('.bkr-where-c');
		if (lb) { lb.textContent = c ? c.title : 'Mục lục'; }
		chapters.forEach(function (x) { if (x.li) { x.li.classList.toggle('is-on', x === c); } });
	}
	function lastOpen() { return open[open.length - 1]; }
	function updatePager() {
		if (!paged || flow === 'all') { pager.hidden = true; } else {
			pager.hidden = false;
			[['prev', -1], ['next', 1]].forEach(function (p) {
				var link = q('.bkr-' + p[0], pager);
				var nb = neighbor(curCh, p[1]);
				link.hidden = !nb;
				if (nb) { link.setAttribute('href', '#' + nb.id); q('.t', link).textContent = nb.title; }
			});
		}
		// Hộp mua: sau chương cuối đọc được (đọc thử) - từng chương: chỉ khi đang ở chương đó.
		if (lockBox) { lockBox.hidden = !(flow === 'all' || !paged || curCh === lastOpen()); }
	}
	function show(c, opts) {
		opts = opts || {};
		if (!c) { return; }
		if (c.locked) {
			say('Chương này có trong bản đầy đủ.');
			if (lockBox) { lockBox.hidden = false; scrollToEl(lockBox); }
			return;
		}
		curCh = c;
		if (paged && flow === 'ch') {
			open.forEach(function (x) { x.el.hidden = x !== c; });
			root.classList.add('is-paged');
		} else {
			open.forEach(function (x) { x.el.hidden = false; });
			root.classList.remove('is-paged');
		}
		root.classList.toggle('is-not-first', c !== open[0]);
		setLabel(c);
		updatePager();
		if (!opts.noScroll) {
			if (paged && flow === 'ch' && !opts.anchor) {
				scrollToEl(c.el, 'auto');
			} else {
				scrollToEl(opts.anchor || c.el, opts.how);
			}
		}
		if (!opts.noSave) { save(); }
	}

	/* ---------- Đọc tiếp ---------- */
	function pos() {
		// Vị trí trong chương (tỉ lệ đã cuộn) + trang ước tính của bản in (để "Đang đọc trang N/M" ở tài khoản).
		if (!curCh) { return null; }
		var r = curCh.el.getBoundingClientRect();
		var span = Math.max(1, r.height - (window.innerHeight - topOffset()));
		var f = Math.max(0, Math.min(1, (topOffset() - r.top) / span));
		var i = chapters.indexOf(curCh);
		return { ch: curCh.id, f: Math.round(f * 1000) / 1000, page: cfg.pages > 0 ? Math.max(1, Math.min(cfg.pages, Math.round(cfg.pages * (i + f) / Math.max(1, chapters.length)))) : 0 };
	}
	var sent = 0;
	function save() {
		var p = pos();
		if (!p) { return; }
		store.set(KEY, { ch: p.ch, f: p.f, t: Date.now() });
		if (!cfg.logged || !cfg.nonce || !p.page || !window.fetch) { return; }
		clearTimeout(save.t);
		save.t = setTimeout(function () {
			var pp = pos();
			if (!pp || !pp.page || pp.page === sent) { return; }
			sent = pp.page;
			var fd = new window.FormData();
			fd.append('action', 'cvc_doc_progress');
			fd.append('nonce', cfg.nonce);
			fd.append('slug', cfg.slug);
			fd.append('page', String(pp.page));
			fd.append('total', String(cfg.pages));
			fd.append('mode', 'text');
			window.fetch(cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () { sent = 0; });
		}, 4000);
	}
	function goFraction(c, f) {
		show(c, { noScroll: true, noSave: true });
		var r = c.el.getBoundingClientRect();
		var span = Math.max(0, r.height - (window.innerHeight - topOffset()));
		window.scrollTo({ top: Math.max(0, window.pageYOffset + r.top - topOffset() + span * (f || 0)), behavior: 'auto' });
	}

	/* ---------- Theo dõi cuộn ---------- */
	var prog = q('.bkr-prog i');
	var ticking = false;
	function onScroll() {
		if (ticking) { return; }
		ticking = true;
		window.requestAnimationFrame(function () {
			ticking = false;
			var mid = topOffset() + (window.innerHeight - topOffset()) * 0.25;
			if (!paged || flow === 'all') {
				for (var i = open.length - 1; i >= 0; i--) {
					if (open[i].el.getBoundingClientRect().top <= mid) {
						if (open[i] !== curCh) { curCh = open[i]; setLabel(curCh); }
						break;
					}
				}
			}
			if (prog) {
				var el = (paged && flow === 'ch' && curCh) ? curCh.el : text;
				var r = el.getBoundingClientRect();
				var span = r.height - (window.innerHeight - topOffset());
				var pct = span > 0 ? (topOffset() - r.top) / span : (r.top < topOffset() ? 1 : 0);
				prog.style.width = (Math.max(0, Math.min(1, pct)) * 100).toFixed(1) + '%';
			}
			clearTimeout(onScroll.t);
			onScroll.t = setTimeout(save, 600);
		});
	}
	window.addEventListener('scroll', onScroll, { passive: true });
	window.addEventListener('resize', function () { syncTop(); onScroll(); });

	/* ---------- Bảng (mục lục, chữ) ---------- */
	function closePanels(except) {
		qa('.bkr-panel').forEach(function (p) { if (p !== except) { p.hidden = true; } });
		qa('[data-act="toc"], [data-act="type"]').forEach(function (b) {
			var id = b.getAttribute('aria-controls');
			b.setAttribute('aria-expanded', except && id === except.id ? 'true' : 'false');
		});
	}
	function toggle(id) {
		var p = document.getElementById(id);
		if (!p) { return; }
		if (p.hidden) {
			closePanels(p);
			p.hidden = false;
			var on = q('li.is-on a', p);
			if (on && on.scrollIntoView) { on.scrollIntoView({ block: 'center' }); }
		} else { closePanels(); }
	}

	/* ---------- Cỡ chữ, nền ---------- */
	var FS_MIN = 14;
	var FS_MAX = 28;
	function baseFs() { return window.innerWidth < 700 ? 18 : 19; }
	function applyType() {
		var fs = Math.max(FS_MIN, Math.min(FS_MAX, parseInt(prefs.fs, 10) || baseFs()));
		var lh = parseFloat(prefs.lh) || 1.75;
		text.style.setProperty('--rt-fs', fs + 'px');
		text.style.setProperty('--rt-lh', String(lh));
		root.setAttribute('data-bg', prefs.bg === 'dark' || prefs.bg === 'sepia' ? prefs.bg : 'white');
		root.setAttribute('data-ff', prefs.ff === 'sans' ? 'sans' : 'serif');
		var o = q('.bkr-fs');
		if (o) { o.textContent = fs; }
		qa('.bkr-type [data-act]').forEach(function (b) {
			var a = b.getAttribute('data-act');
			var v = b.getAttribute('data-v');
			if (a === 'lh') { b.setAttribute('aria-pressed', String(parseFloat(v) === lh)); }
			if (a === 'bg') { b.setAttribute('aria-pressed', String(v === root.getAttribute('data-bg'))); }
			if (a === 'ff') { b.setAttribute('aria-pressed', String(v === root.getAttribute('data-ff'))); }
			if (a === 'flow') { b.setAttribute('aria-pressed', String(v === flow)); b.closest('.row').hidden = !paged; }
		});
	}

	root.addEventListener('click', function (e) {
		var t = e.target.closest('[data-act], .bkr-toc a, .bkr-text a[href^="#"]');
		if (!t || !root.contains(t)) { return; }
		if (t.matches('.bkr-toc a, .bkr-pg')) {
			e.preventDefault();
			closePanels();
			var c = chOf((t.getAttribute('href') || '').slice(1));
			show(c, { top: true });
			return;
		}
		if (t.matches('.bkr-text a[href^="#"]')) {
			// Liên kết trong sách (mục lục, chú thích [n] -> "Căn cứ pháp lý"): mở đúng chương chứa đích.
			var id = t.getAttribute('href').slice(1);
			var target = id ? document.getElementById(id) : null;
			if (!target) { return; }
			e.preventDefault();
			var sec = target.closest('.bkr-text section[id]');
			var c2 = sec ? chOf(sec.id) : null;
			if (c2) { show(c2, { anchor: target === sec ? null : target }); } else { scrollToEl(target); }
			return;
		}
		var act = t.getAttribute('data-act');
		var v = t.getAttribute('data-v');
		if (act === 'toc') { e.preventDefault(); toggle('bkr-toc'); return; }
		if (act === 'type') { e.preventDefault(); toggle('bkr-type'); return; }
		if (act === 'fs') { prefs.fs = Math.max(FS_MIN, Math.min(FS_MAX, (parseInt(prefs.fs, 10) || baseFs()) + parseInt(v, 10))); }
		else if (act === 'lh') { prefs.lh = parseFloat(v); }
		else if (act === 'bg') { prefs.bg = v; }
		else if (act === 'ff') { prefs.ff = v; }
		else if (act === 'flow') {
			flow = v === 'all' ? 'all' : 'ch';
			prefs.flow = flow;
			store.set('cvc-rd-prefs', prefs);
			applyType();
			show(curCh || open[0], { anchor: curCh ? curCh.el : null });
			return;
		} else if (act === 'resume') {
			q('.bkr-resume').hidden = true;
			var st = store.get(KEY);
			var rc = st && chOf(st.ch);
			if (rc && !rc.locked) { goFraction(rc, st.f); } else if (resumePage) { goPage(resumePage); }
			return;
		} else if (act === 'resume-hide') { q('.bkr-resume').hidden = true; return; }
		else { return; }
		store.set('cvc-rd-prefs', prefs);
		applyType();
	});
	document.addEventListener('click', function (e) {
		if (!e.target.closest('.bkr-panel, [data-act="toc"], [data-act="type"]')) { closePanels(); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { closePanels(); return; }
		if (e.defaultPrevented || e.altKey || e.ctrlKey || e.metaKey || !paged || flow === 'all') { return; }
		var tg = e.target;
		if (tg && (tg.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(tg.tagName))) { return; }
		var nb = e.key === 'ArrowRight' ? neighbor(curCh, 1) : (e.key === 'ArrowLeft' ? neighbor(curCh, -1) : null);
		if (nb) { e.preventDefault(); show(nb, { top: true }); }
	});
	window.addEventListener('hashchange', function () {
		var c = chOf(window.location.hash.slice(1));
		if (c && c !== curCh) { show(c, { top: true }); }
	});

	/* "Đọc tiếp" từ trang tài khoản (trang N của bản in) -> chương tương ứng. */
	var resumePage = 0;
	function goPage(n) {
		var i = Math.max(0, Math.min(chapters.length - 1, Math.floor((n - 1) * chapters.length / Math.max(1, cfg.pages))));
		var c = chapters[i];
		while (c && c.locked && i > 0) { i--; c = chapters[i]; }
		if (c) { show(c, { top: true }); }
	}

	/* ---------- Khởi động ---------- */
	syncTop();
	applyType();
	var start = chOf(window.location.hash.slice(1));
	if (start && !start.locked) {
		show(start, { top: true, noSave: true });
	} else {
		show(open[0], { noScroll: true, noSave: true });
		var st0 = store.get(KEY);
		var rc0 = st0 && chOf(st0.ch);
		if (rc0 && !rc0.locked && (rc0 !== open[0] || st0.f > 0.05)) {
			q('.bkr-resume-t').textContent = rc0.title;
			q('.bkr-resume').hidden = false;
		} else if (cfg.resume > 1 && cfg.pages > 0 && open.length > 1) {
			resumePage = cfg.resume;
			q('.bkr-resume-t').textContent = 'trang ' + cfg.resume + ' (bản in)';
			q('.bkr-resume').hidden = false;
		}
	}
	onScroll();
	document.documentElement.classList.add('bkr-ready');
})();
