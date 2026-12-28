/* Vuốt ngang để chuyển câu - dùng chung (27/12/2026, anh Nhật): trang làm bài (exam-smart.js) và khung làm thử 5 / 10 câu (trial.js).
   Thẻ câu chạy theo ngón tay, thả ra thì trượt sang câu mới; vuốt chậm cũng nhận (theo quãng đường hoặc tốc độ); hết đường thì kéo nặng tay
   và gọi edge() để nhắc. Bỏ qua: ô nhập, liên kết, [data-noswipe], vùng tự cuộn ngang (bảng), mép màn hình (vuốt quay lại của máy).
   Người tắt hiệu ứng chuyển động: không chạy hiệu ứng, chỉ chuyển câu.

   CVCSwipe.attach({
     area:    phần tử nhận vuốt (vùng bài làm),
     card:    phần tử chạy theo ngón tay (thẻ câu),
     blocked: function (target) -> true nếu lúc này không cho vuốt (ngăn kéo / hộp thoại đang mở…),
     canGo:   function (dir) -> dir = 1 (vuốt trái: câu tiếp) | -1 (vuốt phải: câu trước),
     go:      function (dir) - chuyển câu (gọi giữa hiệu ứng trượt),
     edge:    function (dir) - vuốt mà không đi được (nhắc người dùng),
     swiped:  function (dir) - sau mỗi lần vuốt chuyển câu (đếm, ẩn gợi ý…)
   }) -> { slide(dir), nudge(), reset() } */
(function () {
  'use strict';
  var calm = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  function attach(o) {
    var area = o.area, card = o.card || o.area, sw = null;
    var no = function () { return false; };
    var blocked = o.blocked || no, canGo = o.canGo || function () { return true; }, edge = o.edge || function () {}, swiped = o.swiped || function () {};

    function set(x, anim) {
      card.style.transition = anim ? 'transform .18s ease-out, opacity .18s ease-out' : 'none';
      card.style.transform = x ? 'translate3d(' + x + 'px,0,0)' : '';
      card.style.opacity = x ? String(Math.max(0.35, 1 - Math.abs(x) / (window.innerWidth * 1.2))) : '';
    }
    function settle() { setTimeout(function () { card.style.transition = ''; card.style.opacity = ''; }, 220); }
    function slide(dir) {
      if (calm) { o.go(dir); swiped(dir); return; }
      var W = window.innerWidth;
      set(-dir * W * 0.9, true);
      setTimeout(function () {
        o.go(dir);
        set(dir * W * 0.35, false);
        void card.offsetWidth;
        set(0, true);
        settle();
      }, 170);
      swiped(dir);
    }
    // Gợi ý: thẻ câu nhích nhẹ sang trái rồi về.
    function nudge() {
      if (calm) return;
      set(-28, true);
      setTimeout(function () { set(0, true); settle(); }, 260);
    }
    function isBlocked(t) {
      if (blocked(t)) return true;
      if (t.closest && t.closest('textarea,input,select,a,[contenteditable],[data-noswipe]')) return true;
      for (var el = t; el && el !== area; el = el.parentElement) {
        if (el.scrollWidth > el.clientWidth + 2) { var ox = getComputedStyle(el).overflowX; if (ox === 'auto' || ox === 'scroll') return true; }
      }
      return false;
    }

    area.style.touchAction = 'pan-y pinch-zoom';
    area.addEventListener('touchstart', function (e) {
      sw = null;
      if (e.touches.length !== 1 || isBlocked(e.target)) return;
      var x = e.touches[0].clientX;
      if (x < 18 || x > window.innerWidth - 18) return; // mép màn hình: để thao tác quay lại của trình duyệt / máy
      sw = { x: x, y: e.touches[0].clientY, t: Date.now(), dir: 0, dx: 0 };
    }, { passive: true });
    area.addEventListener('touchmove', function (e) {
      if (!sw) return;
      var dx = e.touches[0].clientX - sw.x, dy = e.touches[0].clientY - sw.y;
      if (!sw.dir) {
        if (Math.abs(dx) < 10 && Math.abs(dy) < 10) return;
        sw.dir = Math.abs(dx) > Math.abs(dy) * 1.2 ? 'h' : 'v';
        if (sw.dir === 'v') { sw = null; return; }
      }
      if (e.cancelable) e.preventDefault();
      var stuck = (dx > 0 && !canGo(-1)) || (dx < 0 && !canGo(1));
      sw.dx = dx;
      if (!calm) set(stuck ? dx * 0.25 : dx * 0.9, false);
    }, { passive: false });
    area.addEventListener('touchend', function () {
      if (!sw) return;
      var s0 = sw; sw = null;
      if (s0.dir !== 'h') { set(0, false); return; }
      var dx = s0.dx, dt = Math.max(1, Date.now() - s0.t), fast = Math.abs(dx) / dt > 0.45;
      var far = Math.abs(dx) > Math.min(110, window.innerWidth * 0.25);
      if (!(far || (fast && Math.abs(dx) > 40))) { set(0, !calm); return; }
      var dir = dx < 0 ? 1 : -1;
      if (canGo(dir)) { slide(dir); return; }
      set(0, !calm); edge(dir);
    });
    area.addEventListener('touchcancel', function () { sw = null; set(0, false); });

    return { slide: slide, nudge: nudge, reset: function () { set(0, false); } };
  }

  window.CVCSwipe = { attach: attach, calm: calm };
}());
