/* AI Storitve landing: page-local behaviour. The engine stays untouched.
   1. Tab strip: indicator follows the sector in view; tabs are hash links (Back works).
   2. Hero: pointer depth on fine pointers only.
   3. Signature move, "the reserved slot": the library deck opens prompt by prompt,
      collapses onto a shelf, and leaves one dashed slot that becomes the composer.
   4. Thank-you rotator with pause.
   5. Draft keeping + copy buttons. */
(function () {
  'use strict';
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
  var clamp01 = function (x) { return x < 0 ? 0 : x > 1 ? 1 : x; };
  var smooth = function (x) { x = clamp01(x); return x * x * (3 - 2 * x); };
  var lerp = function (a, b, t) { return a + (b - a) * t; };
  var range = function (p, a, b) { return clamp01((p - a) / (b - a)); };

  function actProgress(el) {
    var r = el.getBoundingClientRect();
    var travel = r.height - innerHeight;
    return travel > 1 ? clamp01(-r.top / travel) : (r.top <= 0 ? 1 : 0);
  }

  // ------------------------------------------------------------ 1. tool orbit
  // The marks circle slowly on their own; scrolling turns the ring further.
  // The mark passing the top is the one named in the centre.
  var orbit = document.querySelector('[data-orbit]');
  var orbitTick = function () {};
  if (orbit) {
    var oItems = Array.prototype.slice.call(orbit.querySelectorAll('.orbit__item'));
    var oName = orbit.querySelector('[data-orbit-name]');
    var oLabel = orbit.querySelector('[data-orbit-label]');
    var oSec = document.getElementById('orodja');
    var spinT = 0, last = 0, oVisible = false, oHover = false, front = -1, oRaf = 0;
    var paintOrbit = function () {
      var r = oSec.getBoundingClientRect();
      var scrollTurn = clamp01((innerHeight - r.top) / (innerHeight + r.height)) * 140;
      var spin = spinT + scrollTurn;
      orbit.style.setProperty('--spin', spin.toFixed(2) + 'deg');
      var best = 0, bestD = 999;
      oItems.forEach(function (it, i) {
        // angular distance from the top of the ring (0deg = top)
        var d = Math.abs((((i * 45 + spin) % 360) + 540) % 360 - 180);
        if (d < bestD) { bestD = d; best = i; }
      });
      if (best !== front) {
        if (front > -1) oItems[front].classList.remove('is-front');
        oItems[best].classList.add('is-front');
        oName.textContent = oItems[best].getAttribute('data-name');
        oLabel.textContent = oItems[best].getAttribute('data-label');
        front = best;
      }
    };
    var loop = function (now) {
      oRaf = 0;
      if (!oVisible) return;
      if (last && !oHover) spinT += (now - last) * 0.006; // one turn per minute
      last = now;
      paintOrbit();
      oRaf = requestAnimationFrame(loop);
    };
    orbitTick = paintOrbit;
    paintOrbit();
    if (!reduce) {
      new IntersectionObserver(function (en) {
        oVisible = en[0].isIntersecting; last = 0;
        if (oVisible && !oRaf) oRaf = requestAnimationFrame(loop);
      }).observe(orbit);
      // hold still while the pointer is on a mark, so it can be clicked
      orbit.addEventListener('pointerover', function (e) { if (e.target.closest('.orbit__mark')) oHover = true; });
      orbit.addEventListener('pointerout', function (e) { if (e.target.closest('.orbit__mark')) oHover = false; });
      orbit.addEventListener('focusin', function () { oHover = true; });
      orbit.addEventListener('focusout', function () { oHover = false; });
    }
  }

  // ------------------------------------------------------------ 2. hero pointer depth
  var hero = document.getElementById('zacetek');
  if (fine && !reduce && hero) {
    var tx = 0, ty = 0, cx = 0, cy = 0, raf = 0;
    hero.addEventListener('pointermove', function (e) {
      tx = (e.clientX / innerWidth - 0.5) * 2;
      ty = (e.clientY / innerHeight - 0.5) * 2;
      if (!raf) raf = requestAnimationFrame(stepPointer);
    });
    hero.addEventListener('pointerleave', function () { tx = 0; ty = 0; if (!raf) raf = requestAnimationFrame(stepPointer); });
    function stepPointer() {
      cx = lerp(cx, tx, 0.08); cy = lerp(cy, ty, 0.08);
      hero.style.setProperty('--mx', cx.toFixed(3));
      hero.style.setProperty('--my', cy.toFixed(3));
      raf = (Math.abs(cx - tx) + Math.abs(cy - ty) > 0.002) ? requestAnimationFrame(stepPointer) : 0;
    }
  }

  // ------------------------------------------------------------ 3. the reserved slot
  var lib = document.getElementById('knjiznica');
  var deck = document.querySelector('[data-deck]');
  var cards = deck ? Array.prototype.slice.call(deck.querySelectorAll('[data-card]')) : [];
  var slot = document.querySelector('[data-slot]');
  var N = cards.length;
  var flat = !lib || lib.getAttribute('data-sc-act') !== 'pin'; // the shelf now flows with the page
  if (deck) deck.style.setProperty('--n', String(N));

  var cardH = 0, row = 0, spineH = 0, small = false;
  function measure() {
    var cs = getComputedStyle(document.documentElement);
    var rem = parseFloat(cs.fontSize) || 16;
    cardH = parseFloat(cs.getPropertyValue('--card-h')) * rem;
    row = parseFloat(cs.getPropertyValue('--row')) * rem;
    spineH = row + 1.1 * rem; // the slot's collapsed strip shows its status line and title field
    small = innerWidth <= 860;
  }

  function paintDeck(p) {
    // A: the real prompts settle onto the shelf one by one, each in its own row (nothing overlaps).
    // B: the dashed reserved slot arrives at the end of the shelf.
    // C: the slot opens into the composer.
    var step = N > 1 ? 0.36 / (N - 1) : 0;
    var b = smooth(range(p, 0.46, 0.58));
    var c = smooth(range(p, 0.62, 0.78));
    var sig = [];
    cards.forEach(function (el, i) {
      var t = i === 0 ? 1 : smooth(range(p, 0.02 + (i - 1) * step, 0.02 + (i - 1) * step + 0.14));
      var o = t * (small ? 1 - c : 1 - c * 0.45);
      el.style.transform = 'translate3d(0,' + (i * row + (1 - t) * 28).toFixed(1) + 'px,0)';
      el.style.opacity = o.toFixed(3);
      el.style.visibility = o < 0.01 ? 'hidden' : 'visible';
      sig.push(t.toFixed(2));
    });
    if (slot) {
      var yS = N * row + (small ? -N * row * c : 0) + (1 - b) * 28;
      slot.style.transform = 'translate3d(0,' + yS.toFixed(1) + 'px,0)';
      slot.style.opacity = b.toFixed(3);
      slot.style.clipPath = 'inset(0 0 ' + lerp(cardH - spineH, 0, c).toFixed(1) + 'px 0 round 20px)';
      slot.style.visibility = b < 0.01 ? 'hidden' : 'visible';
    }
    // a compact signature of what actually paints, for the verification harness
    lib.setAttribute('data-sc-verify-state', sig.concat(b.toFixed(2), c.toFixed(2)).join('|'));
  }

  function slotTarget() {
    var top = lib.getBoundingClientRect().top + scrollY;
    return flat ? top + deck.offsetTop + slot.offsetTop - 120 : top + (lib.offsetHeight - innerHeight) * 0.95;
  }
  function focusSlotWhenOpen() {
    var tries = 0;
    (function waitOpen() {
      if (flat || actProgress(lib) >= 0.9 || ++tries > 60) {
        if (!flat) paintDeck(actProgress(lib)); // paint now: a still-hidden slot cannot take focus
        document.getElementById('slotName').focus({ preventScroll: true });
        return;
      }
      setTimeout(waitOpen, 50);
    })();
  }
  function goSlot() { window.scrollTo({ top: slotTarget(), behavior: reduce ? 'auto' : 'smooth' }); }
  if (slot) {
    slot.addEventListener('focusin', function () {
      if (!flat && actProgress(lib) < 0.9) goSlot();
    });
  }

  // ------------------------------------------------------------ tab jumps
  // Tabs and in-page links land straight on their sector (a short fade, no scrolling
  // through every act). Scrolling by hand is untouched. The library lands with its
  // prompts already on the shelf.
  var LAND = {};
  function targetFor(id) {
    if (id === 'predlagaj') return slotTarget();
    var el = document.getElementById(id);
    if (!el) return null;
    var top = el.getBoundingClientRect().top + scrollY;
    var q = reduce ? 0 : (LAND[id] || 0);
    return top + Math.max(el.offsetHeight - innerHeight, 0) * q;
  }
  function jump(id, push) {
    var y = targetFor(id);
    if (y == null) return false;
    if (push) history.pushState(null, '', '#' + id);
    var go = function () {
      window.scrollTo({ top: Math.round(y), behavior: 'instant' });
      if (id === 'predlagaj') focusSlotWhenOpen();
    };
    if (reduce) { go(); return true; }
    var root = document.documentElement;
    root.classList.add('is-jumping');
    setTimeout(function () {
      go();
      requestAnimationFrame(function () { root.classList.remove('is-jumping'); });
    }, 140);
    return true;
  }
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var id = a.getAttribute('href').slice(1);
      if (id && jump(id, true)) e.preventDefault();
    });
  });

  // ------------------------------------------------------------ loop
  var ticking = false;
  function frame() {
    ticking = false;
    if (reduce) orbitTick();
    if (deck && !flat) paintDeck(actProgress(lib));
  }
  function request() { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }
  addEventListener('scroll', request, { passive: true });
  addEventListener('resize', function () { measure(); request(); });
  measure();
  frame();
  if (location.hash.length > 1) setTimeout(function () { jump(location.hash.slice(1), false); }, 80);

  // ------------------------------------------------------------ 4. thanks rotator (rotates on its own)
  var box = document.querySelector('[data-thanks]');
  if (box) {
    var items = box.querySelectorAll('[data-thank]');
    var bars = box.querySelectorAll('.thanks__bars i');
    var k = 0, timer = 0, visible = false;
    var show = function (n) {
      k = (n + items.length) % items.length;
      items.forEach(function (it, j) { it.classList.toggle('is-on', j === k); it.setAttribute('aria-hidden', j === k ? 'false' : 'true'); });
      bars.forEach(function (bar, j) { bar.classList.toggle('is-on', j === k); });
    };
    var schedule = function () {
      clearInterval(timer);
      if (!reduce && visible) timer = setInterval(function () { show(k + 1); }, 5000);
    };
    if (reduce) {
      items.forEach(function (it) { it.classList.add('is-on'); });
    } else {
      show(0);
      new IntersectionObserver(function (en) { visible = en[0].isIntersecting; schedule(); }).observe(box);
    }
  }

  // ------------------------------------------------------------ 5. draft + copy
  var KEY = 'ais-predlog';
  var nameEl = document.getElementById('slotName');
  var textEl = document.getElementById('slotText');
  if (nameEl && textEl) {
    try {
      var saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
      if (saved && !nameEl.value && !textEl.value) { nameEl.value = saved.n || ''; textEl.value = saved.t || ''; }
    } catch (e) {}
    var save = function () { try { sessionStorage.setItem(KEY, JSON.stringify({ n: nameEl.value, t: textEl.value })); } catch (e) {} };
    nameEl.addEventListener('input', save);
    textEl.addEventListener('input', save);
    slot.addEventListener('submit', function () { try { sessionStorage.removeItem(KEY); } catch (e) {} });
    var draftLink = slot.querySelector('[data-save-draft]');
    if (draftLink) draftLink.addEventListener('click', save);
  }

  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var done = function () { btn.textContent = 'Kopirano'; setTimeout(function () { btn.textContent = 'Kopiraj'; }, 1600); };
      if (navigator.clipboard) navigator.clipboard.writeText(btn.getAttribute('data-copy')).then(done, function () {});
    });
  });
})();
