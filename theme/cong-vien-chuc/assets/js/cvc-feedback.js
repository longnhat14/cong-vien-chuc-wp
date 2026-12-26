/*
 * Công Viên Chức - Góp ý & báo lỗi (26/12/2026).
 *  - Nút "Góp ý" nổi ở mọi trang (trừ trang làm bài / quản trị) + hộp gửi: tự kèm đường dẫn, thiết bị, trình duyệt;
 *    ảnh chụp màn hình chỉ khi người dùng tích chọn (tải html2canvas lúc đó, không tải sẵn).
 *  - Nút [data-fb-open="question|exam|page"] bất kỳ trên trang mở hộp với lý do tương ứng (Báo sai câu / đề).
 *  - Câu hỏi nhanh "Có chỗ nào khó thao tác không?" sau lượt làm: [data-fb-ux] hoặc CVCFeedback.ux({...}); tối đa 1 lần / 7 ngày.
 *  - Tự ghi lỗi JavaScript và bấm nhiều lần không phản hồi (tối đa 3 lỗi / trang).
 * Cấu hình: window.CVC_FB (inc/feedback.php).
 */
(function () {
  'use strict';
  var C = window.CVC_FB || {};
  if (!C.ajax || window.CVCFeedback) return;
  var doc = document, opened = 0, box = null, shot = '', state = {};
  var R = C.reasons || {};

  function el(tag, attrs, html) {
    var e = doc.createElement(tag);
    if (attrs) for (var k in attrs) { if (attrs.hasOwnProperty(k)) e.setAttribute(k, attrs[k]); }
    if (html != null) e.innerHTML = html;
    return e;
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function device() {
    var w = window.innerWidth || 0, ua = navigator.userAgent || '';
    return (/iPad|Tablet/i.test(ua) ? 'tablet' : (/Mobi|Android|iPhone/i.test(ua) || w < 640 ? 'mobile' : 'desktop'));
  }
  function browser() {
    var ua = navigator.userAgent || '', m;
    if ((m = ua.match(/(Zalo|FBAN|FBAV|Instagram|CocCoc|Edg|OPR|SamsungBrowser|Firefox|CriOS|Chrome|Version)\/?\s?([\d.]+)/))) {
      var n = { Version: /Safari/.test(ua) ? 'Safari' : 'Browser', CriOS: 'Chrome iOS', Edg: 'Edge', OPR: 'Opera', FBAN: 'Facebook', FBAV: 'Facebook' }[m[1]] || m[1];
      var os = /Android/.test(ua) ? 'Android' : (/iPhone|iPad|iPod/.test(ua) ? 'iOS' : (/Windows/.test(ua) ? 'Windows' : (/Mac OS/.test(ua) ? 'macOS' : (/Linux/.test(ua) ? 'Linux' : ''))));
      return n + ' ' + String(m[2]).split('.')[0] + (os ? ' / ' + os : '');
    }
    return ua.slice(0, 80);
  }
  function envCtx() {
    return { device: device(), browser: browser(), viewport: (window.innerWidth || 0) + 'x' + (window.innerHeight || 0), screen: (screen.width || 0) + 'x' + (screen.height || 0) };
  }
  function post(fd) {
    return fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { success: false }; }); });
  }

  /* ------------------------------------------------------------ giao diện */
  function css() {
    if (doc.getElementById('cvc-fb-css')) return;
    var s = el('style', { id: 'cvc-fb-css' });
    s.textContent =
      '.cvc-fb-tab{position:fixed;left:0;bottom:120px;z-index:75;border:1px solid #8fb4da;border-left:0;background:#fff;color:#123a63;font:600 13px/1.2 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;padding:9px 8px;border-radius:0 6px 6px 0;writing-mode:vertical-rl;transform:rotate(180deg);cursor:pointer;box-shadow:0 2px 8px rgba(18,58,99,.12);opacity:.92}' +
      '.cvc-fb-tab:hover,.cvc-fb-tab:focus{opacity:1;background:#eaf3fc}' +
      '@media print{.cvc-fb-tab,.cvc-fb-ov,.cvc-fb-ux{display:none!important}}' +
      '.cvc-fb-ov{position:fixed;inset:0;z-index:100001;background:rgba(17,17,17,.45);display:flex;align-items:flex-end;justify-content:center;padding:0}' +
      '@media(min-width:640px){.cvc-fb-ov{align-items:center;padding:16px}}' +
      '.cvc-fb-box{background:#fff;color:#111;width:100%;max-width:460px;max-height:92vh;overflow:auto;border-radius:10px 10px 0 0;padding:16px 16px calc(16px + env(safe-area-inset-bottom,0px));font:15px/1.45 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}' +
      '@media(min-width:640px){.cvc-fb-box{border-radius:6px}}' +
      '.cvc-fb-box h2{font-size:17px;margin:0 0 4px;color:#0b2744}.cvc-fb-sub{color:#5c5c5c;font-size:13px;margin:0 0 10px}' +
      '.cvc-fb-r{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 10px}.cvc-fb-r label{border:1px solid #c9d6e3;border-radius:999px;padding:6px 11px;font-size:14px;cursor:pointer;user-select:none}' +
      '.cvc-fb-r input{position:absolute;opacity:0;width:1px;height:1px}.cvc-fb-r label.on{background:#123a63;border-color:#123a63;color:#fff}' +
      '.cvc-fb-box textarea{width:100%;box-sizing:border-box;border:1px solid #c9d6e3;border-radius:4px;padding:8px;font:inherit;min-height:76px;resize:vertical}' +
      '.cvc-fb-opt{display:flex;align-items:flex-start;gap:8px;font-size:14px;margin:8px 0}.cvc-fb-file{font-size:13px;margin:4px 0 0}' +
      '.cvc-fb-prev{max-width:100%;max-height:140px;border:1px solid #ddd;margin-top:6px;display:block}.cvc-fb-prev[hidden]{display:none}' +
      '.cvc-fb-act{display:flex;gap:8px;justify-content:flex-end;margin-top:12px}.cvc-fb-act button{font:600 14px system-ui,sans-serif;padding:9px 14px;border-radius:4px;border:1px solid #c9d6e3;background:#fff;cursor:pointer}' +
      '.cvc-fb-act .pri{background:#123a63;border-color:#123a63;color:#fff}.cvc-fb-act button[disabled]{opacity:.6}' +
      '.cvc-fb-msg{font-size:14px;margin-top:8px;color:#123a63}.cvc-fb-msg.err{color:#b42318}.cvc-fb-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}' +
      '.cvc-fb-ux{position:fixed;left:12px;right:12px;bottom:calc(12px + env(safe-area-inset-bottom,0px));z-index:76;max-width:420px;background:#fff;border:1px solid #8fb4da;border-radius:6px;box-shadow:0 8px 24px rgba(18,58,99,.18);padding:12px 14px;font:14px/1.4 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:#111}' +
      '.cvc-fb-ux b{display:block;margin:0 22px 6px 0;color:#0b2744}.cvc-fb-ux .x{position:absolute;top:6px;right:8px;border:0;background:none;font-size:20px;line-height:1;cursor:pointer;color:#5c5c5c}' +
      '.cvc-fb-ux .ch{display:flex;flex-wrap:wrap;gap:6px}.cvc-fb-ux .ch button{border:1px solid #c9d6e3;background:#fff;border-radius:999px;padding:6px 10px;font:inherit;cursor:pointer}' +
      '.cvc-fb-ux .ch button:first-child{border-color:#23845a;color:#23845a}';
    doc.head.appendChild(s);
  }

  var TITLES = {
    question: ['Báo sai câu hỏi', 'Câu này có vấn đề gì? Mã câu được gửi kèm tự động.'],
    exam: ['Báo sai đề thi', 'Đề này có vấn đề gì? Mã đề được gửi kèm tự động.'],
    page: ['Góp ý cho Công Viên Chức', 'Gặp lỗi, thấy thông tin sai hay có ý hay, bạn viết vài dòng. Đường dẫn trang, thiết bị và trình duyệt được gửi kèm.']
  };

  function close() {
    if (box) { box.remove(); box = null; }
    shot = '';
    doc.removeEventListener('keydown', onKey);
  }
  function onKey(e) { if (e.key === 'Escape') close(); }

  function open(kind, o) {
    o = o || {};
    if (!TITLES[kind]) kind = 'page';
    close(); css();
    state = { kind: kind, o: o };
    opened = Date.now();
    var reasons = R[kind] || {}, t = TITLES[kind], keys = Object.keys(reasons);
    var html = '<form class="cvc-fb-box" role="dialog" aria-modal="true" aria-labelledby="cvc-fb-h" novalidate>' +
      '<h2 id="cvc-fb-h">' + esc(o.title || t[0]) + '</h2><p class="cvc-fb-sub">' + esc(t[1]) + '</p>' +
      (o.label ? '<p class="cvc-fb-sub"><b>' + esc(o.label) + '</b></p>' : '') +
      (keys.length ? '<div class="cvc-fb-r" role="radiogroup" aria-label="Lý do">' + keys.map(function (k) {
        return '<label><input type="radio" name="reason" value="' + esc(k) + '">' + esc(reasons[k]) + '</label>';
      }).join('') + '</div>' : '') +
      '<label class="cvc-fb-sub" for="cvc-fb-t">' + (kind === 'page' ? 'Mô tả' : 'Ghi chú (không bắt buộc): căn cứ, đáp án bạn cho là đúng…') + '</label>' +
      '<textarea id="cvc-fb-t" name="message" maxlength="3000"></textarea>' +
      (kind === 'page' ? '<label class="cvc-fb-opt"><input type="checkbox" name="shot"> <span>Gửi kèm ảnh chụp màn hình trang này<br><small class="cvc-fb-sub">Chỉ chụp khi bạn tích chọn. Đừng chọn nếu trên màn hình có thông tin riêng tư.</small></span></label>' +
        '<div class="cvc-fb-file">Hoặc chọn ảnh có sẵn: <input type="file" name="file" accept="image/jpeg,image/png,image/webp"></div><img class="cvc-fb-prev" alt="Ảnh sẽ gửi kèm" hidden>' : '') +
      '<div class="cvc-fb-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>' +
      '<div class="cvc-fb-act"><button type="button" class="cc">Hủy</button><button type="submit" class="pri">Gửi</button></div>' +
      '<p class="cvc-fb-msg" aria-live="polite"></p></form>';
    box = el('div', { 'class': 'cvc-fb-ov' }, html);
    box.addEventListener('click', function (e) { if (e.target === box) close(); });
    doc.body.appendChild(box);
    doc.addEventListener('keydown', onKey);
    var f = box.querySelector('form');
    f.querySelector('.cc').onclick = close;
    Array.prototype.forEach.call(f.querySelectorAll('.cvc-fb-r input'), function (i) {
      i.onchange = function () { Array.prototype.forEach.call(f.querySelectorAll('.cvc-fb-r label'), function (l) { l.classList.toggle('on', l.contains(f.querySelector('.cvc-fb-r input:checked'))); }); };
    });
    if (o.reason) { var pre = f.querySelector('.cvc-fb-r input[value="' + o.reason + '"]'); if (pre) { pre.checked = true; pre.onchange(); } }
    var cb = f.querySelector('input[name="shot"]');
    if (cb) cb.onchange = function () { if (cb.checked) capture(f, cb); else { shot = ''; preview(f, ''); } };
    var fi = f.querySelector('input[name="file"]');
    if (fi) fi.onchange = function () { if (fi.files && fi.files[0]) { if (cb) cb.checked = false; shot = ''; var u = URL.createObjectURL(fi.files[0]); preview(f, u); } };
    f.onsubmit = function (e) { e.preventDefault(); send(f); };
    setTimeout(function () { var first = f.querySelector('.cvc-fb-r input') || f.querySelector('textarea'); if (first) first.focus(); }, 30);
  }
  function preview(f, src) { var im = f.querySelector('.cvc-fb-prev'); if (!im) return; if (src) { im.src = src; im.hidden = false; } else { im.hidden = true; im.removeAttribute('src'); } }
  function msg(f, t, err) { var m = f.querySelector('.cvc-fb-msg'); if (m) { m.textContent = t; m.classList.toggle('err', !!err); } }

  function loadH2c() {
    if (window.html2canvas) return Promise.resolve(window.html2canvas);
    return new Promise(function (ok, no) {
      var s = el('script', { src: C.h2c, async: 'async' });
      s.onload = function () { window.html2canvas ? ok(window.html2canvas) : no(); };
      s.onerror = no; doc.head.appendChild(s);
    });
  }
  function capture(f, cb) {
    msg(f, 'Đang chụp màn hình…');
    loadH2c().then(function (h2c) {
      box.style.visibility = 'hidden';
      return h2c(doc.body, {
        x: window.scrollX, y: window.scrollY, width: window.innerWidth, height: window.innerHeight,
        windowWidth: doc.documentElement.clientWidth, scale: Math.min(1, window.devicePixelRatio || 1),
        logging: false, useCORS: true, backgroundColor: '#ffffff',
        ignoreElements: function (n) { return n === box || (n.classList && (n.classList.contains('cvc-fb-tab') || n.classList.contains('cvc-fb-ux'))); }
      });
    }).then(function (canvas) {
      if (box) box.style.visibility = '';
      var max = 1400, c = canvas;
      if (canvas.width > max) {
        c = doc.createElement('canvas'); c.width = max; c.height = Math.round(canvas.height * max / canvas.width);
        c.getContext('2d').drawImage(canvas, 0, 0, c.width, c.height);
      }
      shot = c.toDataURL('image/jpeg', 0.72);
      preview(f, shot); msg(f, 'Đã chụp. Ảnh này sẽ được gửi kèm.');
    }).catch(function () {
      if (box) box.style.visibility = '';
      cb.checked = false; shot = '';
      msg(f, 'Không chụp được màn hình trên thiết bị này. Bạn có thể chọn ảnh có sẵn.', true);
    });
  }

  function send(f) {
    var k = state.kind, o = state.o || {};
    var r = f.querySelector('.cvc-fb-r input:checked');
    var text = (f.message.value || '').trim();
    var fi = f.querySelector('input[name="file"]');
    if ((k === 'question' || k === 'exam') && !r) { msg(f, 'Chọn một lý do.', true); return; }
    if (k === 'page' && !text && !shot && !(fi && fi.files && fi.files[0])) { msg(f, 'Viết vài chữ để ban biên tập hiểu vấn đề.', true); return; }
    var fd = new FormData();
    fd.append('action', 'cvc_fb_submit');
    fd.append('kind', k);
    if (r) fd.append('reason', r.value);
    fd.append('message', text);
    fd.append('page_url', location.href);
    fd.append('website', f.website.value || '');
    fd.append('t', String(Date.now() - opened));
    var ctx = envCtx();
    if (o.fbId && k === 'question') ctx.question_id = o.fbId;
    if (o.fbId && k === 'exam') ctx.exam_id = o.fbId;
    if (o.fbExam) ctx.exam_id = o.fbExam;
    if (o.fbAttempt) ctx.attempt_id = o.fbAttempt;
    if (o.label) ctx[k === 'exam' ? 'exam_title' : 'question_text'] = o.label;
    for (var key in ctx) { if (ctx.hasOwnProperty(key) && ctx[key] != null && ctx[key] !== '') fd.append('ctx[' + key + ']', ctx[key]); }
    if (shot) fd.append('screenshot', shot);
    else if (fi && fi.files && fi.files[0]) fd.append('file', fi.files[0]);
    var btn = f.querySelector('.pri'); btn.disabled = true; msg(f, 'Đang gửi…');
    post(fd).then(function (j) {
      btn.disabled = false;
      var m = (j && j.data && j.data.message) || (j && j.success ? 'Cảm ơn bạn!' : 'Chưa gửi được, bạn thử lại sau.');
      if (j && j.success) {
        f.innerHTML = '<h2>Đã gửi</h2><p>' + esc(m) + '</p><div class="cvc-fb-act"><button type="button" class="pri">Đóng</button></div>';
        f.querySelector('button').onclick = close;
        if (o.onSent) o.onSent();
      } else if (j && j.data && j.data.login) {
        msg(f, m, true);
        var a = el('a', { href: j.data.login }, 'Đăng nhập'); a.style.marginLeft = '6px'; f.querySelector('.cvc-fb-msg').appendChild(a);
      } else msg(f, m, true);
    }).catch(function () { btn.disabled = false; msg(f, 'Lỗi mạng, bạn thử lại sau.', true); });
  }

  /* ------------------------------------------------------------ câu hỏi nhanh */
  var UXK = 'cvc_fb_ux';
  function uxDue() { try { var t = +localStorage.getItem(UXK) || 0; return Date.now() - t > 7 * 864e5; } catch (e) { return false; } }
  function ux(o) {
    o = o || {};
    if (!uxDue() || doc.querySelector('.cvc-fb-ux')) return;
    try { localStorage.setItem(UXK, String(Date.now())); } catch (e) { return; }
    css();
    var rs = R.ux || {}, keys = Object.keys(rs);
    var card = el('div', { 'class': 'cvc-fb-ux', role: 'dialog', 'aria-label': 'Câu hỏi nhanh' },
      '<button type="button" class="x" aria-label="Đóng">×</button><b>' + esc(o.question || 'Lượt vừa rồi có chỗ nào khó thao tác không?') + '</b>' +
      '<div class="ch">' + keys.map(function (k) { return '<button type="button" data-k="' + esc(k) + '">' + esc(rs[k]) + '</button>'; }).join('') + '</div>');
    doc.body.appendChild(card);
    card.querySelector('.x').onclick = function () { card.remove(); };
    Array.prototype.forEach.call(card.querySelectorAll('.ch button'), function (b) {
      b.onclick = function () {
        var k = b.getAttribute('data-k');
        if (k === 'none') { submitUx(k, '', o); card.innerHTML = '<b>Cảm ơn bạn!</b>'; setTimeout(function () { card.remove(); }, 1800); return; }
        card.innerHTML = '<button type="button" class="x" aria-label="Đóng">×</button><b>' + esc(rs[k]) + ' – bạn kể thêm một chút?</b>' +
          '<textarea maxlength="1000" style="width:100%;box-sizing:border-box;min-height:60px;border:1px solid #c9d6e3;border-radius:4px;padding:6px;font:inherit" placeholder="Không bắt buộc"></textarea>' +
          '<div class="ch" style="margin-top:6px;justify-content:flex-end"><button type="button" class="s">Gửi</button></div>';
        card.querySelector('.x').onclick = function () { submitUx(k, '', o); card.remove(); };
        card.querySelector('.s').onclick = function () { submitUx(k, card.querySelector('textarea').value, o); card.innerHTML = '<b>Cảm ơn bạn! Ban biên tập sẽ xem để sửa.</b>'; setTimeout(function () { card.remove(); }, 2200); };
      };
    });
  }
  function submitUx(k, text, o) {
    var fd = new FormData();
    fd.append('action', 'cvc_fb_submit'); fd.append('kind', 'ux'); fd.append('reason', k); fd.append('message', text || '');
    fd.append('page_url', location.href); fd.append('t', '5000');
    var ctx = envCtx(); ctx.where = o.where || ''; if (o.attempt) ctx.attempt_id = o.attempt; if (o.exam) ctx.exam_id = o.exam; if (o.tp) ctx.tp_key = o.tp;
    for (var key in ctx) { if (ctx.hasOwnProperty(key) && ctx[key]) fd.append('ctx[' + key + ']', ctx[key]); }
    post(fd).catch(function () {});
  }

  /* ------------------------------------------------------------ lỗi kỹ thuật */
  var q = [], sent = 0, timer = 0, seen = {};
  var bot = navigator.webdriver || /bot|crawl|spider|headless|lighthouse/i.test(navigator.userAgent || '');
  function report(item) {
    if (bot || sent >= 3) return;
    var key = item.kind + '|' + (item.signature || item.message);
    if (seen[key]) return; seen[key] = 1; sent++;
    item.page_url = location.href; item.context = Object.assign(envCtx(), item.context || {});
    q.push(item);
    clearTimeout(timer); timer = setTimeout(flush, 1500);
  }
  function flush() {
    if (!q.length) return;
    var fd = new FormData(); fd.append('action', 'cvc_fb_errors'); fd.append('items', JSON.stringify(q.splice(0, 5)));
    if (navigator.sendBeacon && navigator.sendBeacon(C.ajax, fd)) return;
    fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }).catch(function () {});
  }
  window.addEventListener('pagehide', flush);
  function ownFile(f) {
    if (!f) return false;
    if (/^(chrome|moz|safari|safari-web)-extension:|^webkit-masked-url:/.test(f)) return false;
    try { return new URL(f, location.href).host === location.host; } catch (e) { return false; }
  }
  window.addEventListener('error', function (e) {
    if (!e || !e.message || e.message === 'Script error.' || /ResizeObserver loop/i.test(e.message)) return;
    if (!ownFile(e.filename)) return;
    var file = String(e.filename).replace(location.origin, '').replace(/\?.*$/, '');
    report({ kind: 'js_error', message: String(e.message).slice(0, 400), signature: e.message + '|' + file + '|' + (e.lineno || 0),
      context: { file: file, line: e.lineno || 0, col: e.colno || 0, stack: e.error && e.error.stack ? String(e.error.stack).slice(0, 1500) : '' } });
  });
  window.addEventListener('unhandledrejection', function (e) {
    var r = e && e.reason, st = r && r.stack ? String(r.stack) : '';
    if (!st || st.indexOf(location.host) < 0) return; // chỉ lỗi từ mã của site
    var m = String((r && r.message) || r).slice(0, 400);
    report({ kind: 'js_error', message: 'Promise: ' + m, signature: 'promise|' + m + '|' + st.split('\n')[1], context: { stack: st.slice(0, 1500) } });
  });
  // Bấm nhiều lần: >= 5 lần trong 2 giây vào cùng một nút / liên kết, trang không đổi.
  var clicks = [];
  function sel(n) {
    var s = n.tagName.toLowerCase();
    if (n.id) return s + '#' + n.id;
    var cls = (typeof n.className === 'string' ? n.className : '').trim().split(/\s+/).filter(function (c) { return c && !/^(on|active|is-|open|show)/.test(c); }).slice(0, 2);
    var p = n.parentElement && n.parentElement.id ? '#' + n.parentElement.id + ' > ' : '';
    return p + s + (cls.length ? '.' + cls.join('.') : '');
  }
  doc.addEventListener('click', function (e) {
    var t = e.target && e.target.closest ? e.target.closest('a,button,[role=button],summary,label,input[type=checkbox],input[type=radio],[onclick]') : null;
    if (!t || t.closest('[data-fb-norage],.cvc-fb-ov,.cvc-fb-ux,input[type=text],textarea')) return;
    var now = Date.now(), href = location.href;
    clicks = clicks.filter(function (c) { return now - c.t < 2000; });
    clicks.push({ t: now, n: t, h: href });
    var same = clicks.filter(function (c) { return c.n === t && c.h === href; });
    if (same.length >= 5) {
      clicks = [];
      report({ kind: 'rage_click', message: 'Bấm ' + same.length + ' lần liên tiếp: ' + ((t.innerText || t.value || t.getAttribute('aria-label') || '').trim().slice(0, 60) || sel(t)),
        context: { selector: sel(t).slice(0, 200), el_text: (t.innerText || '').trim().slice(0, 80) } });
    }
  }, true);

  /* ------------------------------------------------------------ khởi động */
  doc.addEventListener('click', function (e) {
    var b = e.target && e.target.closest ? e.target.closest('[data-fb-open]') : null;
    if (!b) return;
    e.preventDefault();
    var d = b.dataset || {};
    open(d.fbOpen, { fbId: d.fbId, fbExam: d.fbExam, fbAttempt: d.fbAttempt, label: d.fbLabel, title: d.fbTitle,
      onSent: d.fbDone ? function () { b.textContent = d.fbDone; b.disabled = true; } : null });
  });
  function boot() {
    if (C.float) {
      css();
      var tab = el('button', { type: 'button', 'class': 'cvc-fb-tab', 'aria-label': 'Góp ý, báo lỗi', 'data-fb-open': 'page' }, 'Góp ý');
      doc.body.appendChild(tab);
    }
    var u = doc.querySelector('[data-fb-ux]');
    if (u) setTimeout(function () { ux({ where: u.getAttribute('data-fb-ux'), attempt: u.getAttribute('data-fb-attempt'), exam: u.getAttribute('data-fb-exam') }); }, 6000);
  }
  if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', boot); else boot();

  window.CVCFeedback = { open: open, ux: ux, report: report };
})();
