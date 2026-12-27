/* 27/12/2026 (Claude) – dải "Sách & tài liệu cho kỳ thi này" dưới hàng tab (inc/recruitment-shelf.php): mũi tên trượt, gợi ý trượt
   một nhịp lần đầu (bỏ khi người dùng tắt hiệu ứng), sách đúng vị trí đã chọn lên đầu, "Xem tất cả" mở tab Tài liệu và sách. */
(function () {
	'use strict';
	var sh = document.querySelector('[data-rd-shelf]');
	if (!sh) { return; }
	var row = sh.querySelector('[data-rds-row]');
	var prev = sh.querySelector('[data-rds-nav="-1"]'), next = sh.querySelector('[data-rds-nav="1"]');
	var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	function arrows() {
		var over = row.scrollWidth - row.clientWidth > 4;
		if (prev) { prev.hidden = !over || row.scrollLeft <= 4; }
		if (next) { next.hidden = !over || row.scrollLeft >= row.scrollWidth - row.clientWidth - 4; }
	}
	sh.addEventListener('click', function (e) {
		var b = e.target.closest('[data-rds-nav]');
		if (b) { row.scrollBy({ left: (+b.getAttribute('data-rds-nav')) * Math.max(240, row.clientWidth * 0.8), behavior: calm ? 'auto' : 'smooth' }); return; }
		var all = e.target.closest('[data-rd-shelf-all]');
		var tab = all && document.querySelector('[data-rd-tab="tai-lieu"]');
		if (tab) { e.preventDefault(); tab.click(); }
	});
	row.addEventListener('scroll', arrows, { passive: true });
	window.addEventListener('resize', arrows);
	arrows();
	// Gợi ý trượt: 1 lần cho mỗi trình duyệt, khi dải lần đầu vào màn hình và có nhiều thẻ hơn khung.
	var seen = false;
	try { seen = !!localStorage.getItem('cvc-rds-hint'); } catch (e) {}
	if (!seen && !calm && 'IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (en) {
			if (!en[0].isIntersecting) { return; }
			io.disconnect();
			if (row.scrollWidth - row.clientWidth < 40 || row.scrollLeft > 0) { return; }
			try { localStorage.setItem('cvc-rds-hint', '1'); } catch (e) {}
			row.style.scrollSnapType = 'none';
			setTimeout(function () { row.scrollTo({ left: 72, behavior: 'smooth' }); }, 500);
			setTimeout(function () { row.scrollTo({ left: 0, behavior: 'smooth' }); }, 1250);
			setTimeout(function () { row.style.scrollSnapType = ''; }, 1900);
		}, { threshold: 0.6 });
		io.observe(row);
	}
	// Sách đúng vị trí / cấp học đã chọn lên đầu (giữ thứ tự cũ trong từng nhóm; tài liệu chung luôn sau sách của tin).
	var cards = Array.prototype.slice.call(row.querySelectorAll('.rds-card'));
	function ascii(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, '-'); }
	window.cvcRdShelfFit = function (lv, name) {
		var pref = { MN: 'mam-non', TH: 'tieu-hoc', THCS: 'thcs', THPT: 'thpt' }[lv] || '';
		var nm = ascii(name);
		var rank = function (c, i) {
			if (!c.classList.contains('is-own')) { return 3000 + i; }
			var sc = c.getAttribute('data-scope') || '';
			if (pref && sc.indexOf(pref + '-') === 0 && nm.indexOf(sc.slice(pref.length + 1)) !== -1) { return i; }
			if (pref && sc === pref) { return 1000 + i; }
			return 2000 + i;
		};
		cards.map(function (c, i) { return [rank(c, i), c]; }).sort(function (a, b) { return a[0] - b[0]; }).forEach(function (x) { row.appendChild(x[1]); });
		row.scrollLeft = 0;
		arrows();
	};
	var chip = document.querySelector('[data-rd-chip].is-on');
	var sel = document.getElementById('rd-pick-sel');
	var opt = sel && sel.selectedIndex > 0 ? sel.options[sel.selectedIndex] : null;
	if (chip) { window.cvcRdShelfFit(chip.getAttribute('data-lv') || '', (chip.querySelector('.rd-chip-t') || chip).textContent); } else if (opt) { window.cvcRdShelfFit(opt.getAttribute('data-lv') || '', opt.textContent); }
})();

/*
 * Chi tiết tuyển dụng v4 (18/10/2026): tab nội dung, lọc bảng vị trí, chọn tệp xem trước,
 * tìm trong văn bản (AJAX cvc_rd_search), đếm ngược hạn nộp, chia sẻ. Không phụ thuộc thư viện.
 */
( function () {
	'use strict';
	var root = document.querySelector( 'main.rd' );
	if ( ! root ) {
		return;
	}
	var cfg = window.CVC_RD || {};

	/* ---- Tab nội dung văn bản ---- */
	var tabs = root.querySelectorAll( '[data-rd-tab]' );
	function openTab( id, focus ) {
		var found = false;
		tabs.forEach( function ( b ) {
			var on = b.getAttribute( 'data-rd-tab' ) === id;
			found = found || on;
			b.classList.toggle( 'is-cur', on );
			b.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			b.tabIndex = on ? 0 : -1;
			var p = document.getElementById( b.getAttribute( 'data-rd-tab' ) );
			if ( p ) {
				p.hidden = ! on;
			}
			if ( on && focus ) {
				b.focus();
			}
		} );
		return found;
	}
	tabs.forEach( function ( b, i ) {
		b.addEventListener( 'click', function () {
			openTab( b.getAttribute( 'data-rd-tab' ) );
		} );
		b.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowRight' !== e.key && 'ArrowLeft' !== e.key ) {
				return;
			}
			var n = tabs[ ( i + ( 'ArrowRight' === e.key ? 1 : tabs.length - 1 ) ) % tabs.length ];
			openTab( n.getAttribute( 'data-rd-tab' ), true );
		} );
	} );
	function fromHash() {
		var id = ( location.hash || '' ).slice( 1 );
		if ( id && openTab( id ) ) {
			var el = document.getElementById( 'noi-dung-van-ban' );
			if ( el ) {
				el.scrollIntoView();
			}
		}
	}
	window.addEventListener( 'hashchange', fromHash );
	fromHash();
	root.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( 'a[href^="#"]' );
		if ( ! a ) {
			return;
		}
		var id = a.getAttribute( 'href' ).slice( 1 );
		if ( id && document.querySelector( '[data-rd-tab="' + id + '"]' ) ) {
			e.preventDefault();
			openTab( id );
			document.getElementById( 'noi-dung-van-ban' ).scrollIntoView( { behavior: 'smooth' } );
			history.replaceState( null, '', '#' + id );
		}
	} );

	/* ---- Lọc bảng vị trí ---- */
	var q = document.getElementById( 'rd-pos-q' );
	var g = document.getElementById( 'rd-pos-g' );
	var rows = root.querySelectorAll( '#rd-pos-table tbody tr:not(.rd-pos-lv)' );
	var lvRows = root.querySelectorAll( '#rd-pos-table tbody tr.rd-pos-lv' ); // 26/12/2026: dòng tiêu đề cấp học
	var empty = document.getElementById( 'rd-pos-empty' );
	function norm( s ) {
		return ( s || '' ).toLowerCase().normalize( 'NFC' ).trim();
	}
	function filter() {
		var t = norm( q ? q.value : '' );
		var gv = g ? g.value : '';
		var shown = 0;
		rows.forEach( function ( r ) {
			var ok = ( ! t || -1 !== ( r.getAttribute( 'data-q' ) || '' ).indexOf( t ) ) && ( ! gv || r.getAttribute( 'data-g' ) === gv );
			r.hidden = ! ok;
			shown += ok ? 1 : 0;
		} );
		lvRows.forEach( function ( h ) { h.hidden = !! ( t || gv ); } );
		if ( empty ) {
			empty.hidden = shown > 0;
		}
	}
	if ( q ) {
		q.addEventListener( 'input', filter );
	}
	if ( g ) {
		g.addEventListener( 'change', filter );
	}

	/* ---- Chọn tệp xem trước ---- */
	var files = root.querySelectorAll( '[data-rd-file]' );
	files.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var i = b.getAttribute( 'data-rd-file' );
			files.forEach( function ( x ) {
				var on = x === b;
				x.classList.toggle( 'is-cur', on );
				x.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );
			root.querySelectorAll( '.rd-prev' ).forEach( function ( p ) {
				p.hidden = p.id !== 'rd-prev-' + i;
			} );
			var fr = document.querySelector( '#rd-prev-' + i + ' iframe[data-src]' );
			if ( fr ) {
				fr.src = fr.getAttribute( 'data-src' );
				fr.removeAttribute( 'data-src' );
			}
		} );
	} );

	/* ---- Tìm trong văn bản ---- */
	var form = root.querySelector( '[data-rd-find]' );
	var out = document.getElementById( 'rd-find-res' );
	if ( form && out && cfg.ajax ) {
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var term = ( form.q.value || '' ).trim();
			if ( term.length < 2 ) {
				out.innerHTML = '<p class="rd-note">Nhập ít nhất 2 ký tự.</p>';
				return;
			}
			out.classList.add( 'is-loading' );
			out.innerHTML = '<p class="rd-note">Đang tìm…</p>';
			var url = cfg.ajax + '?action=cvc_rd_search&slug=' + encodeURIComponent( root.getAttribute( 'data-rd-slug' ) || '' ) + '&q=' + encodeURIComponent( term );
			fetch( url, { credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( j ) {
					out.innerHTML = j && j.success ? j.data.html : '<p class="rd-note">' + ( ( j && j.data && j.data.message ) || 'Không tìm được lúc này.' ) + '</p>';
				} )
				.catch( function () {
					out.innerHTML = '<p class="rd-note">Không kết nối được, vui lòng thử lại.</p>';
				} )
				.then( function () {
					out.classList.remove( 'is-loading' );
				} );
		} );
	}

	/* ---- Đếm ngược hạn nộp ---- */
	var cd = root.querySelector( '[data-rd-deadline]' );
	if ( cd ) {
		var end = Date.parse( cd.getAttribute( 'data-rd-deadline' ) );
		var tick = function () {
			var ms = Math.max( 0, end - Date.now() );
			var d = Math.floor( ms / 864e5 );
			var h = Math.floor( ( ms % 864e5 ) / 36e5 );
			var m = Math.floor( ( ms % 36e5 ) / 6e4 );
			cd.querySelector( '[data-u="d"]' ).textContent = d;
			cd.querySelector( '[data-u="h"]' ).textContent = h;
			cd.querySelector( '[data-u="m"]' ).textContent = m;
		};
		if ( ! isNaN( end ) ) {
			tick();
			setInterval( tick, 30000 );
		}
	}

	/* ---- Số người đã xem + tin tuyển dụng gần bạn (18/10/2026) ---- */
	var nearBox = root.querySelector( '[data-rd-near] .rd-near-body' );
	var viewsEl = root.querySelector( '[data-rd-views]' );
	var rid = parseInt( root.getAttribute( 'data-rd-id' ) || '0', 10 );
	function visitorId() {
		try {
			var v = localStorage.getItem( 'cvc_vid' );
			if ( ! v ) {
				v = ( window.crypto && crypto.randomUUID ? crypto.randomUUID().replace( /-/g, '' ) : Math.random().toString( 36 ).slice( 2 ) + Date.now().toString( 36 ) );
				localStorage.setItem( 'cvc_vid', v );
			}
			return v;
		} catch ( e ) {
			return '';
		}
	}
	function chosenProvince() {
		var m = document.cookie.match( /(?:^|;\s*)cvc_tinh=([a-z0-9-]+)/ );
		return m ? m[ 1 ] : '';
	}
	function loadCtx( withView ) {
		if ( ! cfg.ajax || ( ! nearBox && ! ( viewsEl && rid ) ) ) {
			return;
		}
		var fd = new FormData();
		fd.append( 'action', 'cvc_rd_ctx' );
		fd.append( 'id', String( rid || 0 ) );
		fd.append( 'vid', visitorId() );
		fd.append( 'tinh', chosenProvince() );
		if ( withView && rid ) {
			fd.append( 'view', '1' );
		}
		fetch( cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( j ) {
				if ( ! j || ! j.success ) {
					throw new Error( 'ctx' );
				}
				if ( viewsEl && null !== j.data.viewers && j.data.viewers > 0 ) {
					viewsEl.querySelector( 'b' ).textContent = j.data.viewers.toLocaleString( 'vi-VN' );
					viewsEl.hidden = false;
				}
				if ( nearBox && j.data.near_html ) {
					nearBox.innerHTML = j.data.near_html;
				}
			} )
			.catch( function () {
				if ( nearBox ) {
					nearBox.innerHTML = '<p class="rd-small rd-muted">Chưa tải được tin gần bạn.</p>';
				}
			} );
	}
	if ( nearBox ) {
		nearBox.addEventListener( 'change', function ( e ) {
			var sel = e.target.closest( '[data-rd-tinh]' );
			if ( ! sel ) {
				return;
			}
			document.cookie = 'cvc_tinh=' + ( sel.value || '' ) + ';path=/;max-age=' + ( sel.value ? 15552000 : 0 ) + ';SameSite=Lax';
			nearBox.innerHTML = '<p class="rd-small rd-muted">Đang tải…</p>';
			loadCtx( false );
		} );
	}
	loadCtx( true );

	/* ---- Chia sẻ ---- */
	root.querySelectorAll( '[data-rd-share]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var u = b.getAttribute( 'data-url' ) || location.href;
			var t = b.getAttribute( 'data-title' ) || document.title;
			if ( navigator.share ) {
				navigator.share( { title: t, url: u } ).catch( function () {} );
				return;
			}
			var done = function () {
				var old = b.textContent;
				b.textContent = 'Đã chép liên kết ✓';
				setTimeout( function () {
					b.textContent = old;
				}, 2200 );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( u ).then( done, function () {
					window.prompt( 'Chép liên kết:', u );
				} );
			} else {
				window.prompt( 'Chép liên kết:', u );
			}
		} );
	} );
} )();

/* 26/12/2026: menu dính (bù chiều cao đầu trang dính, đánh dấu mục đang xem), mở <details> chứa mục được nhảy tới,
   "Ôn theo vị trí của bạn" (chọn một lần, lưu lại, mở đúng phần của vị trí ở các khối bên dưới). */
(function () {
	'use strict';
	var rd = document.querySelector('main.rd');
	if (!rd) { return; }

	// Đầu trang dính của site -> menu dính đứng ngay dưới.
	function stickTop() {
		var h = 0;
		['.site-header', '.dz-masthead', 'header[role="banner"]', 'body > header'].some(function (sel) {
			var el = document.querySelector(sel);
			if (!el) { return false; }
			var cs = window.getComputedStyle(el);
			if (cs.position === 'sticky' || cs.position === 'fixed') { h = el.getBoundingClientRect().height; return true; }
			return false;
		});
		rd.style.setProperty('--rd-stick', Math.round(h) + 'px');
	}
	stickTop();
	window.addEventListener('resize', stickTop);

	// Mở mọi <details> bao quanh mục đích rồi cuộn tới.
	function reveal(id, scroll) {
		if (!id) { return; }
		var el = document.getElementById(id);
		if (!el) { return; }
		if (window.cvcRdOpenFor) { window.cvcRdOpenFor(el); }
		var p = el;
		while (p && p !== rd) {
			if (p.tagName === 'DETAILS' && !p.open) { p.open = true; }
			p = p.parentElement;
		}
		if (el.tagName === 'DETAILS' && !el.open) { el.open = true; }
		if (scroll) { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
	}
	rd.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
		if (!a) { return; }
		var id = decodeURIComponent(a.getAttribute('href').slice(1));
		var t = id && document.getElementById(id);
		if (!t) { return; }
		var hidden = false, p = t.parentElement;
		while (p && p !== rd) { if ((p.tagName === 'DETAILS' && !p.open) || p.hidden) { hidden = true; break; } p = p.parentElement; }
		if (hidden) { e.preventDefault(); reveal(id, true); if (history.replaceState) { history.replaceState(null, '', '#' + id); } }
	});
	if (location.hash.length > 1) { reveal(decodeURIComponent(location.hash.slice(1)), true); }
	window.addEventListener('hashchange', function () { reveal(decodeURIComponent(location.hash.slice(1)), true); });

	// Đánh dấu mục đang xem trên menu dính.
	var jump = rd.querySelector('[data-rd-jump]');
	if (jump && 'IntersectionObserver' in window) {
		var links = Array.prototype.slice.call(jump.querySelectorAll('a'));
		var map = {};
		links.forEach(function (a) { var t = document.getElementById(a.getAttribute('href').slice(1)); if (t) { map[t.id] = a; } });
		var io = new IntersectionObserver(function (ents) {
			ents.forEach(function (en) {
				if (!en.isIntersecting) { return; }
				links.forEach(function (x) { x.classList.remove('is-on'); });
				var a = map[en.target.id];
				if (a) { a.classList.add('is-on'); if (a.scrollIntoView && jump.scrollWidth > jump.clientWidth) { a.parentNode.scrollLeft = a.offsetLeft - 12; } }
			});
		}, { rootMargin: '-35% 0px -60% 0px' });
		Object.keys(map).forEach(function (id) { io.observe(document.getElementById(id)); });
	}

	// "Hôm nay ôn gì": đếm ngược tới ngày thi + việc của hôm nay; đánh dấu đã làm lưu trên máy.
	var doneKey = 'cvc-rd-done-' + (rd.getAttribute('data-rd-id') || location.pathname);
	function loadDone() { try { return JSON.parse(localStorage.getItem(doneKey) || '{}') || {}; } catch (e) { return {}; } }
	function saveDone(d) { try { localStorage.setItem(doneKey, JSON.stringify(d)); } catch (e) {} }
	function ymd(s) { var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(s || ''); return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null; }
	function dmy(s) { return s.slice(8, 10) + '/' + s.slice(5, 7) + '/' + s.slice(0, 4); }
	function esc(t) { var e = document.createElement('span'); e.textContent = t; return e.innerHTML; }
	function pickItems(list, n, done) {
		var todo = list.filter(function (x) { return !done[x.u]; });
		if (todo.length >= n) { return { items: todo.slice(0, n), again: false }; }
		var rest = list.filter(function (x) { return done[x.u]; }).sort(function (a, b) { return done[a.u] - done[b.u]; });
		return { items: todo.concat(rest).slice(0, n), again: !todo.length };
	}
	function renderToday(panel) {
		var box = panel && panel.querySelector('[data-rd-today]');
		if (!box) { return; }
		var d;
		try { d = JSON.parse(box.getAttribute('data-rd-today')); } catch (e) { return; }
		var exam = ymd(d.date), now = new Date();
		now = new Date(now.getFullYear(), now.getMonth(), now.getDate());
		if (!exam) { box.hidden = true; return; }
		var n = Math.round((exam - now) / 86400000);
		var last = ymd(d.last);
		if (n < 0 && !(last && last >= now)) { box.hidden = true; return; }
		var done = loadDone();
		var when = dmy(d.date) + (d.last && d.last !== d.date ? ' – ' + dmy(d.last) : '');
		var html = '';
		if (n <= 0) {
			html += '<p class="rd-today-h"><b>Hôm nay thi ' + esc(d.round) + '</b> · ' + esc(when) + '</p>';
			html += '<p class="rd-small">Xem lại giờ, địa điểm và giấy tờ cần mang trong thông báo của Hội đồng. Chúc bạn làm bài tốt.</p>';
		} else {
			var days = Math.max(n, 1);
			var tn = d.tests.length ? Math.min(n === 1 ? 1 : 3, Math.max(1, Math.ceil(d.tests.filter(function (x) { return !done[x.u]; }).length / days))) : 0;
			var dn = d.docs.length ? Math.min(4, Math.max(1, Math.ceil(d.docs.filter(function (x) { return !done[x.u]; }).length / days))) : 0;
			var t = pickItems(d.tests, tn, done), c = pickItems(d.docs, dn, done);
			html += '<p class="rd-today-h"><b>' + (n === 1 ? 'Ngày mai thi' : 'Còn ' + n + ' ngày') + '</b> ' + (n === 1 ? '' : 'tới ') + esc(d.round) + ' · ' + esc(when) + (d.plan ? ' <small>(ngày theo kế hoạch trong thông báo)</small>' : '') + '</p>';
			html += '<p class="rd-today-sub">Hôm nay ôn gì</p><ul class="rd-today-list">';
			t.items.forEach(function (x) { html += '<li><a href="' + esc(x.u) + '" data-rd-done-u="' + esc(x.u) + '">' + (t.again ? 'Làm lại: ' : 'Làm: ') + esc(x.t) + '</a><button type="button" class="rd-today-ok' + (done[x.u] ? ' is-on' : '') + '" data-rd-done-t="' + esc(x.u) + '" aria-pressed="' + (done[x.u] ? 'true' : 'false') + '">' + (done[x.u] ? '✓ Đã xong' : 'Đánh dấu xong') + '</button></li>'; });
			c.items.forEach(function (x) { html += '<li><a href="' + esc(x.u) + '" data-rd-done-u="' + esc(x.u) + '">' + (c.again ? 'Đọc lại: ' : 'Đọc: ') + esc(x.t) + '</a><button type="button" class="rd-today-ok' + (done[x.u] ? ' is-on' : '') + '" data-rd-done-t="' + esc(x.u) + '" aria-pressed="' + (done[x.u] ? 'true' : 'false') + '">' + (done[x.u] ? '✓ Đã xong' : 'Đánh dấu xong') + '</button></li>'; });
			html += '</ul>';
			if (n === 1) { html += '<p class="rd-small">Ngày cuối nên làm nhẹ: một đề để giữ nhịp, xem lại phần hay sai, rồi nghỉ sớm.</p>'; }
			var tdone = d.tests.filter(function (x) { return done[x.u]; }).length, ddone = d.docs.filter(function (x) { return done[x.u]; }).length;
			var prog = [];
			if (d.tests.length) { prog.push('đã làm ' + tdone + '/' + d.tests.length + ' đề'); }
			if (d.docs.length) { prog.push('đã đọc ' + ddone + '/' + d.docs.length + ' văn bản'); }
			html += '<p class="rd-today-prog rd-muted rd-small">Tiến độ trên máy này: ' + prog.join(' · ') + '.</p>';
		}
		box.innerHTML = html;
		box.hidden = false;
	}
	rd.addEventListener('click', function (e) {
		var a = e.target.closest('[data-rd-done-u]');
		var b = e.target.closest('[data-rd-done-t]');
		if (!a && !b) { return; }
		var u = (a || b).getAttribute(a ? 'data-rd-done-u' : 'data-rd-done-t');
		var done = loadDone();
		if (b && done[u]) { delete done[u]; } else { done[u] = Date.now(); }
		saveDone(done);
		if (b) { renderToday(b.closest('[data-rd-pick-panel],[data-rd-hub-today]')); }
	});

	// 26/12/2026 bản xem trước: 4 tab, chọn vòng, chip vị trí, đếm ngược theo ngày thật.
	var tabs = rd.querySelector('[data-rd-tabs]');
	function openPane(k, push) {
		if (!tabs) { return; }
		rd.querySelectorAll('[data-rd-pane]').forEach(function (p) { p.hidden = p.getAttribute('data-rd-pane') !== k; });
		var shelf = rd.querySelector('[data-rd-shelf]');
		if (shelf) { shelf.hidden = k !== 'on-thi' && k !== 'tong-quan'; }
		tabs.querySelectorAll('[data-rd-tab]').forEach(function (a) { var on = a.getAttribute('data-rd-tab') === k; a.classList.toggle('is-on', on); a.setAttribute('aria-selected', on ? 'true' : 'false'); });
		var ta = tabs.querySelector('[data-rd-tab="' + k + '"]');
		if (push && ta && history.replaceState) { history.replaceState(null, '', location.pathname + location.search + '#' + (ta.getAttribute('data-rd-anchor') || ('tab-' + k))); }
	}
	window.cvcRdOpenFor = function (el) {
		var p = el && el.closest ? el.closest('[data-rd-pane]') : null;
		if (p && p.hidden) { openPane(p.getAttribute('data-rd-pane'), false); }
		var rp = el && el.closest ? el.closest('[data-rd-rpanel]') : null;
		if (rp && rp.hidden && window.cvcRdRound) { window.cvcRdRound(rp.getAttribute('data-rd-rpanel')); }
	};
	if (tabs) {
		var h0 = location.hash.slice(1), t0 = h0 && document.getElementById(decodeURIComponent(h0));
		var first = tabs.getAttribute('data-first') || 'on-thi';
		// Neo cũ #tab-on-thi... (link đã chia sẻ trước 26/12) vẫn mở đúng tab.
		var legacy = /^tab-(on-thi|tong-quan|tai-lieu|thong-bao)$/.exec(h0 || '');
		if (legacy) { openPane(legacy[1], false); } else { openPane(first, false); if (t0) { window.cvcRdOpenFor(t0); } }
		// 27/12/2026: tab dính đầu trang thì thu gọn (thêm bóng, bỏ dòng mô tả).
		var stuck = function () { var t = parseInt(getComputedStyle(tabs).top, 10) || 0; tabs.classList.toggle('is-stuck', tabs.getBoundingClientRect().top <= t + 1 && window.pageYOffset > 200); };
		window.addEventListener('scroll', stuck, { passive: true });
		stuck();
		tabs.addEventListener('click', function (e) {
			var a = e.target.closest('[data-rd-tab]');
			if (!a) { return; }
			e.preventDefault();
			openPane(a.getAttribute('data-rd-tab'), true);
			var top = tabs.getBoundingClientRect().top + window.pageYOffset - (parseInt(getComputedStyle(rd).getPropertyValue('--rd-stick'), 10) || 0);
			if (window.pageYOffset > top) { window.scrollTo({ top: top, behavior: 'smooth' }); }
		});
	}
	function countdown() {
		rd.querySelectorAll('[data-rd-countdown]').forEach(function (el) {
			var d = ymd(el.getAttribute('data-rd-countdown')), l = ymd(el.getAttribute('data-rd-countdown-last'));
			if (!d) { el.hidden = true; return; }
			var now = new Date(); now = new Date(now.getFullYear(), now.getMonth(), now.getDate());
			var n = Math.round((d - now) / 86400000), nm = el.getAttribute('data-name') || 'buổi thi';
			if (n < 0 && !(l && l >= now)) { el.hidden = true; return; }
			el.innerHTML = n > 1 ? '<b>Còn ' + n + ' ngày</b> tới ' + esc(nm) : (n === 1 ? '<b>Ngày mai thi</b> ' + esc(nm) : '<b>Hôm nay thi</b> ' + esc(nm));
			el.hidden = false;
		});
	}
	countdown();
	var hub = rd.querySelector('[data-rd-hub]');
	if (hub) {
		var hkey = 'cvc-rd-pick-' + (rd.getAttribute('data-rd-id') || location.pathname);
		var chips = Array.prototype.slice.call(hub.querySelectorAll('[data-rd-chip]'));
		var curChip = null;
		var setRound = function (r) {
			hub.querySelectorAll('[data-rd-round]').forEach(function (b) { var on = b.getAttribute('data-rd-round') === r; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
			hub.querySelectorAll('[data-rd-rpanel]').forEach(function (p) { p.hidden = p.getAttribute('data-rd-rpanel') !== r; });
			// Chấm số của vòng đang xem tô màu chính, vòng kia màu xám.
			hub.querySelectorAll('[data-rd-round]').forEach(function (b) { var c = b.querySelector('.rd-cnt'); if (c && !c.classList.contains('is-zero')) { c.classList.toggle('is-cur', b.getAttribute('data-rd-round') === r); } });
			hub.querySelectorAll('.rd-chip .rd-cnt').forEach(function (c) { var t = c.querySelector('i'); if (t && !c.classList.contains('is-zero')) { c.classList.toggle('is-cur', t.textContent === (r === 'r1' ? 'V1' : 'V2')); } });
		};
		window.cvcRdRound = setRound;
		hub.addEventListener('click', function (e) {
			var b = e.target.closest('[data-rd-round]');
			if (b) { setRound(b.getAttribute('data-rd-round')); return; }
			var c = e.target.closest('[data-rd-chip]');
			if (c) { choose(c.getAttribute('data-rd-chip'), true); }
		});
		var choose = function (k, save) {
			var c = chips.filter(function (x) { return x.getAttribute('data-rd-chip') === k; })[0] || null;
			curChip = c;
			chips.forEach(function (x) { var on = x === c; x.classList.toggle('is-on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
			var empty = hub.querySelector('[data-rd-hub-empty]');
			if (empty) { empty.hidden = !!c; }
			var lv = c ? c.getAttribute('data-lv') : '', r2 = c ? c.getAttribute('data-r2') : '';
			if (c && window.cvcRdShelfFit) { window.cvcRdShelfFit(lv, (c.querySelector('.rd-chip-t') || c).textContent); }
			hub.querySelectorAll('[data-rd-lv]').forEach(function (p) { if (hub.querySelectorAll('[data-rd-lv]').length > 1) { p.hidden = p.getAttribute('data-rd-lv') !== lv; } });
			hub.querySelectorAll('[data-rd-pos]').forEach(function (p) { if (hub.querySelectorAll('[data-rd-pos]').length > 1) { p.hidden = p.getAttribute('data-rd-pos') !== r2; } });
			hub.querySelectorAll('[data-rd-hub-today]').forEach(function (p) { var on = !!c && p.getAttribute('data-rd-hub-today') === k; p.hidden = !on; if (on) { renderToday(p); } });
			var anyToday = false;
			hub.querySelectorAll('[data-rd-hub-today]').forEach(function (p) { if (!p.hidden && p.querySelector('.rd-today:not([hidden])')) { anyToday = true; } });
			var cd = hub.querySelector('[data-rd-countdown]');
			if (cd) { if (anyToday) { cd.hidden = true; } else { countdown(); } }
			var narrow = window.matchMedia && window.matchMedia('(max-width: 640px)').matches;
			hub.querySelectorAll('[data-rd-chips-g]').forEach(function (g) {
				var has = !!c && g.contains(c);
				var sel = g.querySelector('[data-rd-chips-sel]');
				if (sel) { sel.textContent = has ? ' · ' + (c.querySelector('.rd-chip-t') || c).textContent : ''; }
				if (has) { g.open = true; } else if (c && narrow && save) { g.open = false; }
			});
			if (save) { try { if (c) { localStorage.setItem(hkey, k); } else { localStorage.removeItem(hkey); } } catch (e) {} }
		};
		if (!(window.matchMedia && window.matchMedia('(max-width: 640px)').matches)) { hub.querySelectorAll('[data-rd-chips-g]').forEach(function (g) { g.open = true; }); }
		if (chips.length === 1) { choose(chips[0].getAttribute('data-rd-chip'), false); }
		var saved = null;
		try { saved = localStorage.getItem(hkey); } catch (e) {}
		if (saved) {
			// Ô cũ lưu khóa dạng "r2-<id>" giống chip.
			if (chips.some(function (x) { return x.getAttribute('data-rd-chip') === saved; })) { choose(saved, false); }
		}
		if (!hub.querySelector('[data-rd-chip]')) { hub.querySelectorAll('[data-rd-hub-today]').forEach(function (p, i) { if (i === 0) { p.hidden = false; renderToday(p); } }); }
		// Máy chủ in đủ mọi vòng, cấp học, vị trí; ở đây mới ẩn: vòng không đang xem, và (khi chưa chọn) danh sách theo từng vị trí.
		setRound(hub.getAttribute('data-cur') || 'r1');
		if (!curChip) {
			['[data-rd-lv]', '[data-rd-pos]'].forEach(function (q) { var l = hub.querySelectorAll(q); if (l.length > 1) { l.forEach(function (p) { p.hidden = true; }); } });
		}
		// Link chia sẻ tới một vòng (#on-vong-2, #on-thi-giang...): mở đúng vòng sau khi ô chọn vòng đã sẵn sàng.
		var hh = location.hash.slice(1), ht = hh && document.getElementById(decodeURIComponent(hh));
		if (ht && hub.contains(ht)) { window.cvcRdOpenFor(ht); setTimeout(function () { ht.scrollIntoView({ block: 'start' }); }, 0); }
	}

	// Ôn theo vị trí của bạn.
	var pick = rd.querySelector('[data-rd-pick]');
	if (!pick) { return; }
	var sel = pick.querySelector('#rd-pick-sel');
	var key = 'cvc-rd-pick-' + (rd.getAttribute('data-rd-id') || location.pathname);
	function lvOf(t) {
		t = (t || '').toLowerCase();
		if (/mầm non|mẫu giáo|nhà trẻ/.test(t)) { return 'MN'; }
		if (/trung học cơ sở|\bthcs\b/.test(t)) { return 'THCS'; }
		if (/trung học phổ thông|\bthpt\b/.test(t)) { return 'THPT'; }
		if (/tiểu học/.test(t)) { return 'TH'; }
		return '';
	}
	function openLevel(selector, lv) {
		var list = Array.prototype.slice.call(rd.querySelectorAll(selector));
		var hit = list.filter(function (d) { var s = d.querySelector('summary'); return s && lvOf(s.textContent) === lv; });
		if (!hit.length) { return; }
		list.forEach(function (d) { d.open = hit.indexOf(d) !== -1; });
	}
	var syncing = false;
	function apply(v, save) {
		var opt = v ? sel.querySelector('option[value="' + v + '"]') : null;
		pick.querySelectorAll('[data-rd-pick-panel]').forEach(function (p) { p.hidden = !opt || p.getAttribute('data-rd-pick-panel') !== v; });
		var empty = pick.querySelector('[data-rd-pick-empty]');
		if (empty) { empty.hidden = !!opt; }
		if (save) { try { if (v) { localStorage.setItem(key, v); } else { localStorage.removeItem(key); } } catch (e) {} }
		if (!opt) { return; }
		renderToday(pick.querySelector('[data-rd-pick-panel="' + v + '"]'));
		var lv = opt.getAttribute('data-lv') || '';
		if (window.cvcRdShelfFit) { window.cvcRdShelfFit(lv, opt.textContent); }
		var r2 = opt.getAttribute('data-r2') || '';
		var s2 = document.getElementById('cvc-study-position');
		if (r2 && s2 && s2.querySelector('option[value="' + r2 + '"]') && s2.value !== r2) {
			syncing = true; s2.value = r2; s2.dispatchEvent(new Event('change')); syncing = false;
		}
		if (lv) { openLevel('.rd-syl-posi', lv); openLevel('.rd-essay-lv', lv); }
	}
	sel.addEventListener('change', function () { apply(sel.value, true); });
	var s2 = document.getElementById('cvc-study-position');
	if (s2) {
		s2.addEventListener('change', function () {
			if (syncing) { return; }
			var o = sel.querySelector('option[data-r2="' + s2.value + '"]');
			if (o && sel.value !== o.value) { sel.value = o.value; apply(o.value, true); }
		});
	}
	var saved = null;
	try { saved = localStorage.getItem(key); } catch (e) {}
	if (saved && sel.querySelector('option[value="' + saved + '"]')) { sel.value = saved; apply(saved, false); }
})();

/* 26/12/2026 (Claude) – danh sách dài (đề tự luận, văn bản cần đọc...) chỉ hiện 6 mục đầu + nút "Xem thêm N".
   Mọi mục vẫn có trong HTML (Google đọc được); claude/ke-hoach-sap-xep-trang-tin-tuyen-dung.md nguyên tắc 5. */
(function () {
	'use strict';
	var KEEP = 6;
	document.querySelectorAll('.rd .rd-linkgrid').forEach(function (g) {
		var items = Array.prototype.filter.call(g.children, function (a) { return a.tagName === 'A' || a.classList.contains('rd-eset'); });
		if (items.length <= KEEP + 2) { return; }
		items.slice(KEEP).forEach(function (a) { a.classList.add('rd-clamp-x'); });
		var b = document.createElement('button');
		b.type = 'button'; b.className = 'rd-clamp-more';
		b.textContent = 'Xem thêm ' + (items.length - KEEP) + ' mục ▾';
		b.addEventListener('click', function () { items.forEach(function (a) { a.classList.remove('rd-clamp-x'); }); b.remove(); });
		g.insertAdjacentElement('afterend', b);
	});
})();

/* 26/12/2026 (Claude) – khung "Ôn theo vị trí của bạn" bản mới: chip vị trí theo cấp học điều khiển <select id="rd-pick-sel">
   (giữ nguyên logic apply() của Duet ở trên), chọn xong thu gọn thành dải "Vị trí của bạn", bảng đề hiện ngay có hiệu ứng. */
(function () {
	'use strict';
	var pick = document.querySelector('.rd-pick2[data-rd-pick]');
	if (!pick) { return; }
	var sel = pick.querySelector('#rd-pick-sel');
	var me = pick.querySelector('[data-rd-pick-me]'), meT = pick.querySelector('[data-rd-pick-me-t]');
	var choose = pick.querySelector('[data-rd-pick-choose]');
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	function showLv(lv) {
		pick.querySelectorAll('[data-rd-pick-lv]').forEach(function (b) { var on = b.getAttribute('data-rd-pick-lv') === lv; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
		pick.querySelectorAll('[data-rd-pick-chips]').forEach(function (c) { c.hidden = c.getAttribute('data-rd-pick-chips') !== lv; });
	}
	function sync(fromUser) {
		var v = sel.value, opt = v ? sel.querySelector('option[value="' + v + '"]') : null;
		pick.querySelectorAll('[data-rd-pick-v]').forEach(function (c) { c.classList.toggle('is-on', c.getAttribute('data-rd-pick-v') === v); });
		pick.classList.toggle('is-picked', !!opt);
		if (!opt) { me.hidden = true; choose.hidden = false; return; }
		meT.textContent = opt.textContent;
		me.hidden = false; choose.hidden = true;
		var lv = opt.getAttribute('data-lv') || 'X';
		if (pick.querySelector('[data-rd-pick-lv="' + lv + '"]')) { showLv(lv); }
		var panel = pick.querySelector('[data-rd-pick-panel="' + v + '"]');
		if (panel) {
			panel.classList.remove('is-in'); void panel.offsetWidth; panel.classList.add('is-in');
			if (fromUser) { setTimeout(function () { me.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' }); }, 60); }
		}
	}
	pick.querySelectorAll('[data-rd-pick-lv]').forEach(function (b) { b.addEventListener('click', function () { showLv(b.getAttribute('data-rd-pick-lv')); }); });
	pick.querySelectorAll('[data-rd-pick-v]').forEach(function (c) {
		c.addEventListener('click', function () {
			sel.value = c.getAttribute('data-rd-pick-v');
			sel.dispatchEvent(new Event('change'));
		});
	});
	sel.addEventListener('change', function () { sync(true); });
	pick.querySelector('[data-rd-pick-change]').addEventListener('click', function () { me.hidden = true; choose.hidden = false; var on = choose.querySelector('.rd-pick2-chip.is-on') || choose.querySelector('.rd-pick2-chip'); if (on) { on.focus({ preventScroll: true }); } });
	sync(false);
})();

/* 26/12/2026 (Claude) – khung "Ôn thi theo vị trí" của tin có hub (.rd-hub2): sau khi chọn chip (logic choose() của Duet ở trên)
   -> thu gọn danh sách chip thành dải "Vị trí của bạn · Đổi vị trí", đề của vị trí hiện có hiệu ứng, tự cuộn tới. */
(function () {
	'use strict';
	var hub = document.querySelector('.rd-hub2[data-rd-hub]');
	if (!hub) { return; }
	var me = hub.querySelector('[data-rd-hub-me]');
	if (!me) { return; }
	var meT = hub.querySelector('[data-rd-hub-me-t]');
	var pickers = [hub.querySelector('#rd-hub-pl'), hub.querySelector('.rd-chips')].filter(Boolean);
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	function animate() {
		hub.querySelectorAll('[data-rd-lv],[data-rd-pos],.rd-hshared,.rd-hub-today').forEach(function (p) {
			if (p.hidden) { return; }
			p.classList.remove('is-in'); void p.offsetWidth; p.classList.add('is-in');
		});
	}
	function sync(fromUser) {
		var c = hub.querySelector('[data-rd-chip].is-on');
		if (!c) { me.hidden = true; pickers.forEach(function (x) { x.hidden = false; }); return; }
		var g = c.closest('[data-rd-chips-g]'), h = g ? g.querySelector('.rd-chips-h') : null;
		var lvt = h && h.childNodes.length ? String(h.childNodes[0].textContent || '').trim() : '';
		meT.textContent = (lvt ? lvt + ' · ' : '') + (c.querySelector('.rd-chip-t') || c).textContent.trim();
		me.hidden = false; pickers.forEach(function (x) { x.hidden = true; });
		animate();
		if (fromUser) { setTimeout(function () { me.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' }); }, 60); }
	}
	hub.addEventListener('click', function (e) {
		if (e.target.closest('[data-rd-chip]')) { setTimeout(function () { sync(true); }, 0); }
		if (e.target.closest('[data-rd-round]')) { setTimeout(animate, 0); }
	});
	hub.querySelector('[data-rd-hub-change]').addEventListener('click', function () { me.hidden = true; pickers.forEach(function (x) { x.hidden = false; }); });
	sync(false);
})();

/* 26/12/2026 (Claude) – cả dải "Vị trí của bạn" bấm được (không chỉ nút "Đổi vị trí"). */
(function () {
	'use strict';
	document.querySelectorAll('.rd-pick2-me').forEach(function (bar) {
		var btn = bar.querySelector('.rd-pick2-change');
		if (!btn) { return; }
		bar.setAttribute('role', 'button'); bar.tabIndex = 0;
		bar.addEventListener('click', function (e) { if (!e.target.closest('.rd-pick2-change')) { btn.click(); } });
		bar.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target === bar) { e.preventDefault(); btn.click(); } });
	});
})();

/* 28/12/2026 (Claude) – bảng "Đề thi giảng của tất cả vị trí" ở tab Vòng 2: bấm tên vị trí = chọn vị trí đó như bấm chip. */
(function () {
	'use strict';
	var hub = document.querySelector('[data-rd-hub]');
	if (!hub) { return; }
	hub.addEventListener('click', function (e) {
		var g = e.target.closest('[data-rd-go]');
		if (!g) { return; }
		var c = hub.querySelector('[data-rd-chip="' + g.getAttribute('data-rd-go') + '"]');
		if (c) { c.click(); }
	});
})();
